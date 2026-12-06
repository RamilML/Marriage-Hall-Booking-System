<?php

declare(strict_types=1);

namespace App\Core;

final class Translator
{
    public const SUPPORTED = ['ru', 'kg'];

    private string $locale;
    /** @var array<string, array<string, string>> */
    private array $messages = [];

    public function __construct(
        private readonly string $langDir,
        string $defaultLocale = 'ru',
    ) {
        $this->locale = self::normalize($defaultLocale);
    }

    public static function normalize(?string $lang, string $fallback = 'ru'): string
    {
        $clean = strtolower(trim((string) $lang));
        return in_array($clean, self::SUPPORTED, true) ? $clean : $fallback;
    }

    public function setLocale(string $lang): void
    {
        $this->locale = self::normalize($lang, $this->locale);
    }

    public function locale(): string
    {
        return $this->locale;
    }

    /**
     * @param array<string, string|int|float> $params
     */
    public function t(string $key, array $params = []): string
    {
        $dict = $this->load($this->locale);
        $text = $dict[$key] ?? null;

        if ($text === null && $this->locale !== 'ru') {
            $fallback = $this->load('ru');
            $text = $fallback[$key] ?? $key;
        }

        $result = $text ?? $key;
        foreach ($params as $name => $val) {
            $result = str_replace(':' . $name, (string) $val, $result);
        }

        return $result;
    }

    public function localized(array $row, string $baseField, string $fallback = ''): string
    {
        $langKey = $baseField . '_' . $this->locale;
        if (isset($row[$langKey]) && trim((string) $row[$langKey]) !== '') {
            return (string) $row[$langKey];
        }

        $ruKey = $baseField . '_ru';
        if (isset($row[$ruKey]) && trim((string) $row[$ruKey]) !== '') {
            return (string) $row[$ruKey];
        }

        if (isset($row[$baseField]) && trim((string) $row[$baseField]) !== '') {
            return (string) $row[$baseField];
        }

        return $fallback;
    }

    public function switchUrl(string $currentPath, array $query, string $targetLang, string $baseUrl = ''): string
    {
        $lang = self::normalize($targetLang);
        $query['lang'] = $lang;
        $qs = http_build_query($query);
        $prefix = rtrim($baseUrl, '/');
        $path = '/' . ltrim($currentPath, '/');
        if ($path === '//') {
            $path = '/';
        }

        return $prefix . $path . ($qs !== '' ? '?' . $qs : '');
    }

    /**
     * @return array<string, string>
     */
    private function load(string $locale): array
    {
        $safe = self::normalize($locale);
        if (isset($this->messages[$safe])) {
            return $this->messages[$safe];
        }

        $file = rtrim($this->langDir, '/\\') . DIRECTORY_SEPARATOR . $safe . '.php';
        $loaded = is_file($file) ? require $file : [];
        $this->messages[$safe] = is_array($loaded) ? $loaded : [];
        return $this->messages[$safe];
    }
}
