<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Exceptions\NotFoundException;
use App\Core\Translator;
use App\Repositories\OwnerRepository;
use App\Security\RateLimiter;
use App\Security\Sanitizer;
use DateTimeImmutable;

/**
 * Залы владельца: добавление, редактирование, календарь доступности.
 */
final class OwnerVenueService
{
    private const MAX_DAYS_AHEAD = 730;
    private const MAX_DAYS_PER_REQUEST = 62;

    public function __construct(
        private readonly OwnerRepository $repository,
        private readonly NotificationService $notifications,
        private readonly RateLimiter $rateLimiter,
        private readonly Translator $translator,
    ) {
    }

    // ------------------------------------------------------------------
    // Чтение
    // ------------------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    public function requireOwnedVenue(array $owner, int $venueId): array
    {
        $venue = $venueId > 0 ? $this->repository->findOwnedVenue($venueId, (int) ($owner['id'] ?? 0)) : null;
        if ($venue === null) {
            // 404, а не 403: не раскрываем существование чужих залов.
            throw new NotFoundException($this->t('owner.err_venue_not_found'));
        }
        return $venue;
    }

    // ------------------------------------------------------------------
    // Создание и редактирование
    // ------------------------------------------------------------------

    /**
     * @return array{ok: bool, venue_id?: int, errors?: array<string, string>, message?: string}
     */
    public function create(array $owner, array $input, string $ip): array
    {
        $ownerId = (int) ($owner['id'] ?? 0);
        $rateKey = 'venue_create:' . $ownerId;
        if ($this->rateLimiter->tooManyAttempts($rateKey, 10, 3600)) {
            $msg = $this->t('owner.err_rate');
            return ['ok' => false, 'errors' => ['name_ru' => $msg], 'message' => $msg];
        }

        [$data, $errors] = $this->validate($input);
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'message' => (string) reset($errors)];
        }

        $this->rateLimiter->hit($rateKey, 3600);
        $venueId = $this->repository->insertVenue($data, $ownerId);
        $this->notifyAdmins($venueId, $data, false);

        return ['ok' => true, 'venue_id' => $venueId, 'message' => $this->t('owner.venue_created')];
    }

    /**
     * @return array{ok: bool, venue_id?: int, errors?: array<string, string>, message?: string, resubmitted?: bool}
     */
    public function update(array $owner, int $venueId, array $input): array
    {
        $venue = $this->requireOwnedVenue($owner, $venueId);

        [$data, $errors] = $this->validate($input);
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'message' => (string) reset($errors)];
        }

        $resubmit = ($venue['status'] ?? '') === 'rejected';
        $this->repository->updateVenue($venueId, $data, $resubmit);

        if ($resubmit) {
            $this->notifyAdmins($venueId, $data, true);
        }

        return [
            'ok' => true,
            'venue_id' => $venueId,
            'resubmitted' => $resubmit,
            'message' => $this->t($resubmit ? 'owner.venue_resubmitted' : 'owner.venue_updated'),
        ];
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    public function validate(array $input): array
    {
        $errors = [];

        $nameRu = Sanitizer::cleanString((string) ($input['name_ru'] ?? ''));
        $nameKg = Sanitizer::cleanString((string) ($input['name_kg'] ?? ''));
        $descRu = Sanitizer::cleanMultiline((string) ($input['description_ru'] ?? ''));
        $descKg = Sanitizer::cleanMultiline((string) ($input['description_kg'] ?? ''));
        $city = Sanitizer::cleanString((string) ($input['city'] ?? ''));
        $district = Sanitizer::cleanString((string) ($input['district'] ?? ''));
        $address = Sanitizer::cleanString((string) ($input['address'] ?? ''));
        $phone = Sanitizer::normalizePhone((string) ($input['phone'] ?? ''));
        $instagramRaw = Sanitizer::cleanString((string) ($input['instagram'] ?? ''));
        $websiteRaw = Sanitizer::cleanString((string) ($input['website'] ?? ''));

        if (mb_strlen($nameRu, 'UTF-8') < 2 || mb_strlen($nameRu, 'UTF-8') > 180) {
            $errors['name_ru'] = $this->t('owner.err_name_ru');
        }
        if ($nameKg === '') {
            $nameKg = $nameRu; // нет кыргызского названия — показываем русское
        } elseif (mb_strlen($nameKg, 'UTF-8') > 180) {
            $errors['name_kg'] = $this->t('owner.err_text_len', ['max' => 180]);
        }

        if (mb_strlen($descRu, 'UTF-8') > 5000) {
            $errors['description_ru'] = $this->t('owner.err_text_len', ['max' => 5000]);
        }
        if (mb_strlen($descKg, 'UTF-8') > 5000) {
            $errors['description_kg'] = $this->t('owner.err_text_len', ['max' => 5000]);
        }

        if ($city === '' || mb_strlen($city, 'UTF-8') > 100) {
            $errors['city'] = $this->t('owner.err_city');
        }
        if (mb_strlen($district, 'UTF-8') > 120) {
            $errors['district'] = $this->t('owner.err_text_len', ['max' => 120]);
        }
        if ($address === '' || mb_strlen($address, 'UTF-8') > 255) {
            $errors['address'] = $this->t('owner.err_address');
        }

        if ($phone !== '' && preg_match('/^\+?\d{9,15}$/', $phone) !== 1) {
            $errors['phone'] = $this->t('owner.err_phone');
        }

        $instagram = null;
        if ($instagramRaw !== '') {
            $instagram = $this->normalizeInstagram($instagramRaw);
            if ($instagram === null) {
                $errors['instagram'] = $this->t('owner.err_instagram');
            }
        }

        $website = null;
        if ($websiteRaw !== '') {
            $website = $this->normalizeWebsite($websiteRaw);
            if ($website === null) {
                $errors['website'] = $this->t('owner.err_website');
            }
        }

        $min = $this->toInt($input['capacity_min'] ?? '');
        $max = $this->toInt($input['capacity_max'] ?? '');
        if ($min === null || $max === null || $min < 1 || $max > 10000 || $min > $max) {
            $errors['capacity_min'] = $this->t('owner.err_capacity');
        }

        $price = $this->toMoney($input['price_per_person'] ?? '');
        if ($price === null || $price <= 0 || $price > 1000000) {
            $errors['price_per_person'] = $this->t('owner.err_price');
        }

        $deposit = $this->toMoney($input['deposit_amount'] ?? '0');
        if ($deposit === null || $deposit < 0) {
            $errors['deposit_amount'] = $this->t('owner.err_deposit');
        } elseif ($price !== null && $min !== null && $price > 0 && $deposit > $price * $min) {
            $errors['deposit_amount'] = $this->t('owner.err_deposit_max', [
                'max' => number_format($price * $min, 0, '.', ' '),
            ]);
        }

        $categoryId = null;
        $categoryRaw = trim((string) ($input['category_id'] ?? ''));
        if ($categoryRaw !== '') {
            $categoryId = $this->toInt($categoryRaw);
            if ($categoryId === null || !$this->repository->categoryExists($categoryId)) {
                $errors['category_id'] = $this->t('owner.err_category');
            }
        }

        $data = [
            'category_id' => $categoryId,
            'name_ru' => $nameRu,
            'name_kg' => $nameKg,
            'description_ru' => $descRu !== '' ? $descRu : null,
            'description_kg' => $descKg !== '' ? $descKg : null,
            'city' => $city,
            'district' => $district !== '' ? $district : null,
            'address' => $address,
            'phone' => $phone !== '' ? $phone : null,
            'instagram' => $instagram,
            'website' => $website,
            'capacity_min' => $min ?? 0,
            'capacity_max' => $max ?? 0,
            'price_per_person' => $price ?? 0.0,
            'deposit_amount' => $deposit ?? 0.0,
        ];

        return [$data, $errors];
    }

    // ------------------------------------------------------------------
    // Календарь доступности
    // ------------------------------------------------------------------

    /**
     * @return array{
     *   venue: array<string, mixed>, month: string, prev: ?string, next: ?string,
     *   first: DateTimeImmutable, offset: int,
     *   days: array<string, array{state: string, is_past: bool, note: ?string, booking_id: ?int}>
     * }
     */
    public function monthView(array $owner, int $venueId, ?string $month, ?DateTimeImmutable $now = null): array
    {
        $venue = $this->requireOwnedVenue($owner, $venueId);
        $now ??= new DateTimeImmutable('now');
        $today = $now->setTime(0, 0);

        $first = $month !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01')
            : false;
        if ($first === false) {
            $first = $today->modify('first day of this month');
        }

        $thisMonth = $today->modify('first day of this month');
        $lastAllowed = $thisMonth->modify('+24 months');
        if ($first < $thisMonth) {
            $first = $thisMonth;
        } elseif ($first > $lastAllowed) {
            $first = $lastAllowed;
        }

        $next = $first->modify('first day of next month');
        $last = $first->modify('last day of this month');

        $days = [];
        for ($d = $first; $d <= $last; $d = $d->modify('+1 day')) {
            $days[$d->format('Y-m-d')] = [
                'state' => $d <= $today ? 'past' : 'free',
                'is_past' => $d <= $today,
                'note' => null,
                'booking_id' => null,
            ];
        }

        foreach ($this->repository->availabilityRows($venueId, $first->format('Y-m-d'), $next->format('Y-m-d')) as $day => $row) {
            if (!isset($days[$day]) || $days[$day]['state'] === 'past') {
                continue;
            }
            $days[$day]['state'] = $row['status'] === 'blocked' ? 'blocked' : 'confirmed';
            $days[$day]['note'] = $row['note'];
        }

        foreach ($this->repository->activeBookingDays($venueId, $first->format('Y-m-d'), $next->format('Y-m-d')) as $row) {
            $day = $row['day'];
            if (!isset($days[$day])) {
                continue;
            }
            // Заявки видны владельцу даже на уже прошедших датах (для истории).
            $days[$day]['state'] = $row['status'] === 'confirmed' ? 'confirmed' : 'pending';
            $days[$day]['booking_id'] = $row['booking_id'];
        }

        return [
            'venue' => $venue,
            'month' => $first->format('Y-m'),
            'prev' => $first > $thisMonth ? $first->modify('-1 month')->format('Y-m') : null,
            'next' => $first < $lastAllowed ? $first->modify('+1 month')->format('Y-m') : null,
            'first' => $first,
            'offset' => (int) $first->format('N') - 1,
            'days' => $days,
        ];
    }

    /**
     * Закрыть ($block = true) или открыть ($block = false) выбранные даты.
     *
     * @param array<int, mixed> $days
     * @return array{ok: bool, changed: int, skipped: int, invalid: int, message: string}
     */
    public function setBlocked(array $owner, int $venueId, array $days, bool $block, ?string $note, ?DateTimeImmutable $now = null): array
    {
        $this->requireOwnedVenue($owner, $venueId);
        $now ??= new DateTimeImmutable('now');
        $today = $now->setTime(0, 0);
        $limit = $today->modify('+' . self::MAX_DAYS_AHEAD . ' days');

        $note = $note !== null ? mb_substr(Sanitizer::cleanString($note), 0, 255, 'UTF-8') : null;
        if ($note === '') {
            $note = null;
        }

        $valid = [];
        $invalid = 0;
        foreach (array_slice($days, 0, self::MAX_DAYS_PER_REQUEST) as $raw) {
            $day = is_string($raw) ? DateTimeImmutable::createFromFormat('!Y-m-d', $raw) : false;
            if ($day === false || $day->format('Y-m-d') !== $raw || $day <= $today || $day > $limit) {
                $invalid++;
                continue;
            }
            $valid[$day->format('Y-m-d')] = true;
        }

        if ($valid === []) {
            return [
                'ok' => false,
                'changed' => 0,
                'skipped' => 0,
                'invalid' => $invalid,
                'message' => $this->t('owner.cal_err_none'),
            ];
        }

        $changed = 0;
        $skipped = 0;
        foreach (array_keys($valid) as $day) {
            if ($block) {
                if ($this->repository->hasActiveBookingOnDay($venueId, $day)) {
                    $skipped++; // на дату уже есть заявка — блокировать нельзя
                    continue;
                }
                $this->repository->blockDay($venueId, $day, $note);
                $changed++;
            } elseif ($this->repository->unblockDay($venueId, $day)) {
                $changed++;
            } else {
                $skipped++;
            }
        }

        $key = $block ? 'owner.cal_blocked_ok' : 'owner.cal_opened_ok';
        $message = $this->t($key, ['count' => $changed]);
        if ($skipped > 0) {
            $message .= ' ' . $this->t('owner.cal_skipped', ['count' => $skipped]);
        }

        return [
            'ok' => $changed > 0,
            'changed' => $changed,
            'skipped' => $skipped,
            'invalid' => $invalid,
            'message' => $message,
        ];
    }

    // ------------------------------------------------------------------
    // Внутреннее
    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $data
     */
    private function notifyAdmins(int $venueId, array $data, bool $resubmitted): void
    {
        $params = ['id' => $venueId, 'venue' => (string) $data['name_ru']];
        foreach ($this->repository->activeAdminIds() as $adminId) {
            $this->notifications->notify(
                $adminId,
                'venue_submitted',
                $this->t($resubmitted ? 'owner.notify_admin_resubmit_title' : 'owner.notify_admin_new_title', $params),
                $this->t($resubmitted ? 'owner.notify_admin_resubmit_msg' : 'owner.notify_admin_new_msg', $params),
                'venue',
                $venueId,
                '/admin/venues.php'
            );
        }
    }

    private function normalizeInstagram(string $raw): ?string
    {
        $value = trim($raw);
        if (preg_match('~^(?:https?://)?(?:www\.)?instagram\.com/([A-Za-z0-9._]{1,30})/?(?:\?.*)?$~i', $value, $m) === 1) {
            $value = $m[1];
        }
        $value = ltrim($value, '@');

        return preg_match('/^[A-Za-z0-9._]{1,30}$/', $value) === 1 ? '@' . $value : null;
    }

    private function normalizeWebsite(string $raw): ?string
    {
        $value = trim($raw);
        if (!preg_match('~^https?://~i', $value)) {
            $value = 'https://' . $value;
        }
        if (mb_strlen($value, 'UTF-8') > 255) {
            return null;
        }
        $parts = parse_url($value);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');
        if (!in_array($scheme, ['http', 'https'], true) || $host === '' || !str_contains($host, '.')) {
            return null;
        }
        return filter_var($value, FILTER_VALIDATE_URL) !== false ? $value : null;
    }

    private function toInt(mixed $value): ?int
    {
        $clean = preg_replace('/\s+/', '', (string) $value) ?? '';
        $int = filter_var($clean, FILTER_VALIDATE_INT);
        return $int === false ? null : (int) $int;
    }

    private function toMoney(mixed $value): ?float
    {
        $clean = str_replace(',', '.', preg_replace('/\s+/', '', (string) $value) ?? '');
        if ($clean === '' || preg_match('/^\d+(\.\d{1,2})?$/', $clean) !== 1) {
            return null;
        }
        return (float) $clean;
    }

    private function t(string $key, array $params = []): string
    {
        return $this->translator->t($key, $params);
    }
}