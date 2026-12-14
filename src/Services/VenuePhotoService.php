<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Exceptions\NotFoundException;
use App\Core\Translator;
use App\Repositories\OwnerRepository;
use App\Security\Sanitizer;

/**
 * Загрузка и управление фотографиями зала (таблица venue_photos).
 *
 * Безопасность загрузки:
 *  - тип определяется по содержимому (finfo + getimagesize), а не по имени/заголовку;
 *  - разрешены только JPEG / PNG / WebP, расширение выставляется сервером;
 *  - имя файла случайное, исходное имя не используется (нет path traversal);
 *  - размер ограничен, количество фото на зал ограничено.
 */
final class VenuePhotoService
{
    public const MAX_BYTES = 5 * 1024 * 1024;
    public const MAX_PER_VENUE = 20;
    private const MAX_DIMENSION = 8000;

    private const MIME_TO_EXT = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * @param string $uploadDir     абсолютный путь к папке загрузок (…/assets/uploads/venues)
     * @param string $publicPrefix  путь, который пишется в БД и открывается в браузере
     * @param bool   $strictUploads true — только настоящие HTTP-загрузки (is_uploaded_file); false — для тестов
     */
    public function __construct(
        private readonly OwnerRepository $repository,
        private readonly OwnerVenueService $venues,
        private readonly Translator $translator,
        private readonly string $uploadDir,
        private readonly string $publicPrefix = 'assets/uploads/venues',
        private readonly bool $strictUploads = true,
    ) {
    }

    /**
     * Реальный лимит размера одного файла: наш (5 МБ) или меньший лимит из php.ini
     * (в MAMP/XAMPP по умолчанию upload_max_filesize бывает всего 2M).
     */
    public static function effectiveMaxBytes(): int
    {
        $limits = [self::MAX_BYTES];
        foreach (['upload_max_filesize', 'post_max_size'] as $key) {
            $bytes = self::iniBytes((string) ini_get($key));
            if ($bytes > 0) {
                $limits[] = $bytes;
            }
        }
        return min($limits);
    }

    public static function effectiveMaxMb(): int
    {
        return max(1, (int) floor(self::effectiveMaxBytes() / 1048576));
    }

    private static function iniBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return 0;
        }
        $number = (int) $value;
        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1073741824,
            'm' => $number * 1048576,
            'k' => $number * 1024,
            default => $number,
        };
    }

    /**
     * @param array<int, array<string, mixed>> $files записи из $_FILES
     * @return array{ok: bool, added: int, errors: array<int, string>, message: string}
     */
    public function addPhotos(array $owner, int $venueId, array $files, ?string $captionRu = null, ?string $captionKg = null): array
    {
        $this->venues->requireOwnedVenue($owner, $venueId);

        $files = array_values(array_filter(
            $files,
            static fn(array $f): bool => (int) ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
        ));
        if ($files === []) {
            return $this->result(0, [$this->t('owner.photo_err_none')]);
        }

        $captionRu = $this->caption($captionRu);
        $captionKg = $this->caption($captionKg);

        $added = 0;
        $errors = [];
        $count = $this->repository->countPhotos($venueId);

        foreach ($files as $file) {
            $name = Sanitizer::cleanString(mb_substr((string) ($file['name'] ?? ''), 0, 80, 'UTF-8'));
            if ($count >= self::MAX_PER_VENUE) {
                $errors[] = $this->t('owner.photo_err_limit', ['max' => self::MAX_PER_VENUE]);
                break;
            }

            $ext = $this->validate($file, $name, $error);
            if ($ext === null) {
                $errors[] = $error;
                continue;
            }

            $relative = $this->store($venueId, (string) $file['tmp_name'], $ext);
            if ($relative === null) {
                $errors[] = $this->t('owner.photo_err_save', ['name' => $name]);
                continue;
            }

            $this->repository->insertPhoto($venueId, $relative, $captionRu, $captionKg, $count === 0);
            $count++;
            $added++;
        }

        return $this->result($added, $errors);
    }

    public function setMain(array $owner, int $venueId, int $photoId): void
    {
        $this->venues->requireOwnedVenue($owner, $venueId);
        if ($this->repository->findPhoto($photoId, $venueId) === null) {
            throw new NotFoundException($this->t('owner.photo_err_missing'));
        }
        $this->repository->setMainPhoto($photoId, $venueId);
    }

    public function delete(array $owner, int $venueId, int $photoId): void
    {
        $this->venues->requireOwnedVenue($owner, $venueId);
        $photo = $this->repository->findPhoto($photoId, $venueId);
        if ($photo === null) {
            throw new NotFoundException($this->t('owner.photo_err_missing'));
        }

        $this->repository->deletePhoto($photoId, $venueId);
        $this->removeFile((string) $photo['file_path']);

        if ((int) ($photo['is_main'] ?? 0) === 1) {
            $next = $this->repository->firstPhotoId($venueId);
            if ($next !== null) {
                $this->repository->setMainPhoto($next, $venueId);
            }
        }
    }

    // ------------------------------------------------------------------

    /**
     * @return string|null расширение или null (причина в $error)
     */
    private function validate(array $file, string $name, ?string &$error): ?string
    {
        $error = '';
        $code = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
            $error = $this->t('owner.photo_err_size', ['name' => $name, 'mb' => self::effectiveMaxMb()]);
            return null;
        }
        if ($code !== UPLOAD_ERR_OK) {
            $error = $this->t('owner.photo_err_upload', ['name' => $name]);
            return null;
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $isUploaded = $this->strictUploads ? is_uploaded_file($tmp) : is_file($tmp);
        if ($tmp === '' || !$isUploaded) {
            $error = $this->t('owner.photo_err_upload', ['name' => $name]);
            return null;
        }

        $size = (int) filesize($tmp);
        if ($size <= 0 || $size > self::effectiveMaxBytes()) {
            $error = $this->t('owner.photo_err_size', ['name' => $name, 'mb' => self::effectiveMaxMb()]);
            return null;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmp);
        $info = @getimagesize($tmp);
        if (!isset(self::MIME_TO_EXT[$mime]) || $info === false || ($info['mime'] ?? '') !== $mime) {
            $error = $this->t('owner.photo_err_type', ['name' => $name]);
            return null;
        }
        if ((int) $info[0] > self::MAX_DIMENSION || (int) $info[1] > self::MAX_DIMENSION) {
            $error = $this->t('owner.photo_err_dimensions', ['name' => $name, 'max' => self::MAX_DIMENSION]);
            return null;
        }

        return self::MIME_TO_EXT[$mime];
    }

    private function store(int $venueId, string $tmp, string $ext): ?string
    {
        $dir = rtrim($this->uploadDir, '/\\') . DIRECTORY_SEPARATOR . $venueId;
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return null;
        }

        $fileName = bin2hex(random_bytes(12)) . '.' . $ext;
        $target = $dir . DIRECTORY_SEPARATOR . $fileName;

        $ok = $this->strictUploads ? @move_uploaded_file($tmp, $target) : @copy($tmp, $target);
        if (!$ok) {
            return null;
        }
        @chmod($target, 0644);

        return trim($this->publicPrefix, '/') . '/' . $venueId . '/' . $fileName;
    }

    private function removeFile(string $relativePath): void
    {
        $base = realpath($this->uploadDir);
        if ($base === false) {
            return;
        }

        $prefix = trim($this->publicPrefix, '/') . '/';
        if (!str_starts_with($relativePath, $prefix)) {
            return; // не наш файл — не трогаем
        }

        $full = realpath($base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, substr($relativePath, strlen($prefix))));
        if ($full !== false && str_starts_with($full, $base . DIRECTORY_SEPARATOR) && is_file($full)) {
            @unlink($full);
        }
    }

    private function caption(?string $value): ?string
    {
        $clean = mb_substr(Sanitizer::cleanString((string) $value), 0, 180, 'UTF-8');
        return $clean !== '' ? $clean : null;
    }

    /**
     * @param array<int, string> $errors
     * @return array{ok: bool, added: int, errors: array<int, string>, message: string}
     */
    private function result(int $added, array $errors): array
    {
        $message = $added > 0 ? $this->t('owner.photo_added', ['count' => $added]) : '';
        return ['ok' => $added > 0, 'added' => $added, 'errors' => $errors, 'message' => $message];
    }

    private function t(string $key, array $params = []): string
    {
        return $this->translator->t($key, $params);
    }
}