<?php
declare(strict_types=1);

/**
 * Встроенные SVG-иконки дизайна (логотип, праздники, соцсети, мелкие значки).
 * Цвет задаётся через currentColor, поэтому иконку красит CSS-свойство color.
 * Только атрибуты SVG, без style="" — так их не блокирует Content-Security-Policy.
 */
if (!function_exists('tz_icon')) {
    function tz_icon(string $name, string $class = 'tz-icon'): string
    {
        static $paths = null;
        if ($paths === null) {
            $paths = [
                // Логотип: четыре переплетённых ромба вокруг центрального «тумара»
                'logo' => ['0 0 64 64', '<g fill="none" stroke="currentColor" stroke-width="3.4" stroke-linejoin="round">'
                    . '<rect x="23" y="6" width="18" height="18" rx="5" transform="rotate(45 32 15)"/>'
                    . '<rect x="40" y="23" width="18" height="18" rx="5" transform="rotate(45 49 32)"/>'
                    . '<rect x="23" y="40" width="18" height="18" rx="5" transform="rotate(45 32 49)"/>'
                    . '<rect x="6" y="23" width="18" height="18" rx="5" transform="rotate(45 15 32)"/></g>'
                    . '<path d="M32 25.5 38.5 32 32 38.5 25.5 32Z" fill="currentColor"/>'
                    . '<g fill="currentColor"><circle cx="32" cy="15" r="2.4"/><circle cx="49" cy="32" r="2.4"/>'
                    . '<circle cx="32" cy="49" r="2.4"/><circle cx="15" cy="32" r="2.4"/></g>'],

                // Праздники (линейные иконки 48×48)
                'wedding' => ['0 0 48 48', '<g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
                    . '<circle cx="18" cy="28" r="11"/><circle cx="30" cy="28" r="11"/>'
                    . '<path d="M14 11l4-5 4 5-4 4z"/><path d="M18 15v2"/></g>'],
                'kyz_uzatuu' => ['0 0 48 48', '<g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
                    . '<path d="M24 24c0-6-5-11-10-9s-3 9 2 9c-5 0-12 2-9 7s9 3 9-2"/>'
                    . '<path d="M24 24c0-6 5-11 10-9s3 9-2 9c5 0 12 2 9 7s-9 3-9-2"/>'
                    . '<path d="M24 24c-4 4-7 10-3 13s3-6 3-6 1 9 3 6-1-9-3-13"/>'
                    . '<path d="M24 20l3 4-3 4-3-4z"/><path d="M24 8v6M21 10l3-2 3 2"/></g>'],
                'beshik' => ['0 0 48 48', '<g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
                    . '<path d="M8 34c6 5 26 5 32 0"/><path d="M11 33V22h26v11"/><path d="M11 22c0-5 4-9 8-9h10c4 0 8 4 8 9"/>'
                    . '<path d="M15 22v11M20 22v11M28 22v11M33 22v11"/><path d="M24 13V9M21 9h6"/>'
                    . '<path d="M14 39l-2 3M34 39l2 3"/></g>'],
                'tushoo' => ['0 0 48 48', '<g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
                    . '<path d="M6 25c4-8 11-13 18-13s14 5 18 13"/><path d="M21 12.5 24 8l3 4.5"/>'
                    . '<path d="M8 25v14h32V25"/><path d="M6 25h36"/>'
                    . '<path d="M8 30l6 6 6-6 6 6 6-6 6 6 2-2"/><path d="M20 39v-8h8v8"/>'
                    . '<path d="M14 18l3 7M34 18l-3 7M24 12v13"/></g>'],
                'sunnot' => ['0 0 48 48', '<g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
                    . '<circle cx="24" cy="26" r="14"/><path d="M24 12c-3-4 1-7 4-5"/>'
                    . '<circle cx="19" cy="25" r="1.2" fill="currentColor"/><circle cx="29" cy="25" r="1.2" fill="currentColor"/>'
                    . '<path d="M19 31c3 3 7 3 10 0"/><path d="M10 26H8M40 26h-2"/></g>'],
                'jubilee' => ['0 0 48 48', '<g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
                    . '<path d="M8 40h32"/><path d="M10 40V28h28v12"/><path d="M13 28v-6h22v6"/>'
                    . '<path d="M10 33c3 2 5 2 7 0s5-2 7 0 5 2 7 0 5-2 7 0"/>'
                    . '<path d="M18 22v-5M24 22v-5M30 22v-5"/>'
                    . '<path d="M18 13c-1-1 0-3 0-3s1 2 0 3zM24 13c-1-1 0-3 0-3s1 2 0 3zM30 13c-1-1 0-3 0-3s1 2 0 3z"/></g>'],
                'other' => ['0 0 48 48', '<path d="M24 7l5 10.6 11.6 1.5-8.5 8 2.1 11.5L24 33l-10.2 5.6 2.1-11.5-8.5-8 11.6-1.5z" '
                    . 'fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>'],

                // Мелкие значки 24×24
                'calendar' => ['0 0 24 24', '<g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'
                    . '<rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/>'
                    . '<path d="M7.5 13.5h2M11 13.5h2M14.5 13.5h2M7.5 17h2M11 17h2"/></g>'],
                'guests' => ['0 0 24 24', '<g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'
                    . '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/>'
                    . '<path d="M15.5 4.8a3.5 3.5 0 0 1 0 6.4M18 14.4c2 .8 3.5 2.8 3.5 5.6"/></g>'],
                'pin' => ['0 0 24 24', '<g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'
                    . '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></g>'],
                'building' => ['0 0 24 24', '<g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'
                    . '<path d="M3 20.5h18M5 20.5V10M19 20.5V10M3.5 10 12 4l8.5 6z"/><path d="M9.5 20.5v-6h5v6"/></g>'],
                'search' => ['0 0 24 24', '<g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">'
                    . '<circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5 21 21"/></g>'],
                'user' => ['0 0 24 24', '<g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'
                    . '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></g>'],
                'arrow' => ['0 0 24 24', '<path d="M4 12h15M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>'],
                'star' => ['0 0 24 24', '<path d="M12 2.8l2.8 5.9 6.4.8-4.7 4.4 1.2 6.4L12 17.2l-5.7 3.1 1.2-6.4-4.7-4.4 6.4-.8z" fill="currentColor"/>'],
                'mail' => ['0 0 24 24', '<g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round">'
                    . '<rect x="3" y="5.5" width="18" height="13" rx="2"/><path d="M3.5 7l8.5 6 8.5-6"/></g>'],

                // Соцсети
                'instagram' => ['0 0 24 24', '<g fill="none" stroke="currentColor" stroke-width="1.8">'
                    . '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/></g>'
                    . '<circle cx="17.2" cy="6.8" r="1.2" fill="currentColor"/>'],
                'telegram' => ['0 0 24 24', '<path d="M21 4.5 2.8 11.4c-.9.4-.9 1.6.1 1.9l4.5 1.4 1.7 5.3c.3.8 1.3 1 1.9.4l2.5-2.4 4.6 3.4c.7.5 1.7.1 1.9-.8L23 5.9c.2-1-.9-1.8-2-1.4zM9.6 14.3l8.3-6.6-6.6 7.6-.4 3.2z" fill="currentColor"/>'],
                'youtube' => ['0 0 24 24', '<path d="M22 8.2c-.2-1.6-1.4-2.8-3-3C16.8 5 12 5 12 5s-4.8 0-7 .2c-1.6.2-2.8 1.4-3 3C1.8 9.7 1.8 12 1.8 12s0 2.3.2 3.8c.2 1.6 1.4 2.8 3 3 2.2.2 7 .2 7 .2s4.8 0 7-.2c1.6-.2 2.8-1.4 3-3 .2-1.5.2-3.8.2-3.8s0-2.3-.2-3.8zM10 15.2V8.8l5.6 3.2z" fill="currentColor"/>'],
            ];
        }

        if (!isset($paths[$name])) {
            return '';
        }

        [$viewBox, $body] = $paths[$name];
        return '<svg class="' . htmlspecialchars($class, ENT_QUOTES) . '" viewBox="' . $viewBox
            . '" aria-hidden="true" focusable="false">' . $body . '</svg>';
    }
}
