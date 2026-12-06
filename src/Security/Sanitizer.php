<?php

declare(strict_types=1);

namespace App\Security;

final class Sanitizer
{
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function cleanString(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        $cleaned = preg_replace('/[\x00-\x1F\x7F]/u', '', $value) ?? '';
        return trim($cleaned);
    }

    public static function cleanMultiline(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        $normalized = str_replace(["\r\n", "\r"], "\n", $value);
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $normalized) ?? '';
        return trim($cleaned);
    }

    public static function normalizePhone(?string $value): string
    {
        $cleaned = self::cleanString($value);
        if ($cleaned === '') {
            return '';
        }

        $hasPlus = str_starts_with($cleaned, '+');
        $digits = preg_replace('/\D+/', '', $cleaned) ?? '';

        return ($hasPlus ? '+' : '') . $digits;
    }

    public static function safeRedirect(?string $url, string $default = '/cabinet'): string
    {
        if ($url === null) {
            return $default;
        }

        $url = trim($url);
        if ($url === '' || preg_match('/[\r\n\x00]/', $url) === 1) {
            return $default;
        }

        if (!str_starts_with($url, '/') || str_starts_with($url, '//') || str_starts_with($url, '/\\')) {
            return $default;
        }

        $parsed = parse_url($url);
        if ($parsed === false || isset($parsed['scheme']) || isset($parsed['host'])) {
            return $default;
        }

        return $url;
    }

    public static function safeActionUrl(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $safe = self::safeRedirect($url, '');
        return $safe === '' ? null : $safe;
    }
}
