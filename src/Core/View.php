<?php

declare(strict_types=1);

namespace App\Core;

use App\Security\Csrf;
use App\Security\Sanitizer;
use RuntimeException;

final class View
{
    private array $shared = [];

    public function __construct(
        private readonly string $viewsPath,
        private readonly Csrf $csrf,
        private readonly Flash $flash,
        private readonly Translator $translator,
        private readonly string $baseUrl = '',
    ) {
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    public function render(string $template, array $data = [], ?string $layout = 'layouts/app'): string
    {
        $templateFile = $this->resolve($template);
        $alerts = $this->flash->pullAlerts();
        $errors = $this->flash->pullErrors();
        $old = $this->flash->pullOld();

        $e = static fn(mixed $val): string => Sanitizer::e($val);
        $csrfField = $this->csrf->field();
        $csrfToken = $this->csrf->token();
        $oldVal = static fn(string $key, string $default = ''): string => $old[$key] ?? $default;
        $fieldError = static fn(string $key): ?string => $errors[$key] ?? null;

        $translator = $this->translator;
        $baseUrl = rtrim($this->baseUrl, '/');
        $t = static fn(string $key, array $params = []): string => $translator->t($key, $params);
        $localized = static fn(array $row, string $baseField, string $fallback = ''): string => $translator->localized($row, $baseField, $fallback);
        $url = static fn(string $path = '/'): string => $baseUrl . '/' . ltrim($path, '/');

        $vars = array_merge(
            $this->shared,
            $data,
            [
                'alerts' => $alerts,
                'errors' => $errors,
                'old' => $old,
                'oldVal' => $oldVal,
                'fieldError' => $fieldError,
                'e' => $e,
                'csrfField' => $csrfField,
                'csrfToken' => $csrfToken,
                't' => $t,
                'localized' => $localized,
                'currentLang' => $translator->locale(),
                'translator' => $translator,
                'baseUrl' => $baseUrl,
                'url' => $url,
            ]
        );

        $content = $this->evaluate($templateFile, $vars);

        if ($layout === null) {
            return $content;
        }

        $layoutFile = $this->resolve($layout);
        $vars['content'] = $content;
        return $this->evaluate($layoutFile, $vars);
    }

    private function resolve(string $template): string
    {
        $clean = ltrim(str_replace(['..', '\\'], ['', '/'], $template), '/');
        $file = rtrim($this->viewsPath, '/\\') . DIRECTORY_SEPARATOR . $clean . '.php';
        if (!is_file($file)) {
            throw new RuntimeException('View not found: ' . $file);
        }
        return $file;
    }

    private function evaluate(string $file, array $vars): string
    {
        extract($vars, EXTR_SKIP);
        ob_start();
        try {
            require $file;
            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
