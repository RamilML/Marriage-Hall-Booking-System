<?php

declare(strict_types=1);

use App\Core\Translator;

if (!function_exists('toizal_translator')) {
    function toizal_translator(?Translator $set = null): Translator
    {
        static $instance = null;
        if ($set !== null) {
            $instance = $set;
        }
        if ($instance === null) {
            $instance = new Translator(dirname(__DIR__) . '/lang', 'ru');
        }
        return $instance;
    }
}

if (!function_exists('current_lang')) {
    function current_lang(): string
    {
        return toizal_translator()->locale();
    }
}

if (!function_exists('t')) {
    /**
     * @param array<string, string|int|float> $params
     */
    function t(string $key, array $params = []): string
    {
        return toizal_translator()->t($key, $params);
    }
}

if (!function_exists('localized')) {
    function localized(array $row, string $baseField, string $fallback = ''): string
    {
        return toizal_translator()->localized($row, $baseField, $fallback);
    }
}
