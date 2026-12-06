<?php

declare(strict_types=1);

namespace App\Security;

use App\Core\Translator;

final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    public function __construct(private readonly ?Translator $translator = null)
    {
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, array<int, string>> $rules
     * @param array<string, string> $labels
     */
    public function validate(array $data, array $rules, array $labels = []): bool
    {
        $this->errors = [];

        foreach ($rules as $field => $fieldRules) {
            $label = $labels[$field] ?? $field;
            $rawValue = $data[$field] ?? null;
            $value = is_string($rawValue) ? trim($rawValue) : $rawValue;
            $isEmpty = $value === null || $value === '';

            foreach ($fieldRules as $rule) {
                if ($rule === 'nullable') {
                    if ($isEmpty) {
                        break;
                    }
                    continue;
                }

                if ($rule === 'required') {
                    if ($isEmpty) {
                        $this->errors[$field] = $this->msg('val.required', "Поле «{$label}» обязательно для заполнения.", ['label' => $label]);
                        break;
                    }
                    continue;
                }

                if ($rule === 'honeypot') {
                    if (!$isEmpty) {
                        $this->errors[$field] = $this->msg('val.honeypot', 'Обнаружена подозрительная автоматическая отправка формы.');
                        break;
                    }
                    continue;
                }

                if ($isEmpty) {
                    continue;
                }

                if ($rule === 'email') {
                    if (!is_string($value) || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                        $this->errors[$field] = $this->msg('val.email', "Поле «{$label}» должно содержать корректный email.", ['label' => $label]);
                        break;
                    }
                    continue;
                }

                if ($rule === 'phone') {
                    $normalized = Sanitizer::normalizePhone((string) $value);
                    if (preg_match('/^\+?[0-9]{10,15}$/', $normalized) !== 1) {
                        $this->errors[$field] = $this->msg('val.phone', "Поле «{$label}» должно содержать корректный номер телефона (10–15 цифр).", ['label' => $label]);
                        break;
                    }
                    continue;
                }

                if (str_starts_with($rule, 'min:')) {
                    $min = (int) substr($rule, 4);
                    if (mb_strlen((string) $value, 'UTF-8') < $min) {
                        $this->errors[$field] = $this->msg('val.min', "Поле «{$label}» должно содержать минимум {$min} символов.", ['label' => $label, 'min' => $min]);
                        break;
                    }
                    continue;
                }

                if (str_starts_with($rule, 'max:')) {
                    $max = (int) substr($rule, 4);
                    if (mb_strlen((string) $value, 'UTF-8') > $max) {
                        $this->errors[$field] = $this->msg('val.max', "Поле «{$label}» не должно превышать {$max} символов.", ['label' => $label, 'max' => $max]);
                        break;
                    }
                    continue;
                }

                if ($rule === 'strong_password') {
                    $str = (string) $value;
                    $hasLetter = preg_match('/\p{L}/u', $str) === 1;
                    $hasDigit = preg_match('/\d/', $str) === 1;
                    if (mb_strlen($str, 'UTF-8') < 8 || !$hasLetter || !$hasDigit) {
                        $this->errors[$field] = $this->msg('val.strong_password', "Поле «{$label}» должно быть длиной от 8 символов и содержать буквы и цифры.", ['label' => $label]);
                        break;
                    }
                    continue;
                }

                if (str_starts_with($rule, 'same:')) {
                    $otherField = substr($rule, 5);
                    $otherVal = isset($data[$otherField]) ? trim((string) $data[$otherField]) : '';
                    if ((string) $value !== $otherVal) {
                        $this->errors[$field] = $this->msg('val.same', "Поле «{$label}» не совпадает с подтверждением.", ['label' => $label]);
                        break;
                    }
                    continue;
                }

                if (str_starts_with($rule, 'int_range:')) {
                    [$min, $max] = array_map('intval', explode(',', substr($rule, 10)));
                    if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                        $this->errors[$field] = $this->msg('val.int', "Поле «{$label}» должно быть целым числом.", ['label' => $label]);
                        break;
                    }
                    $intVal = (int) $value;
                    if ($intVal < $min || $intVal > $max) {
                        $this->errors[$field] = $this->msg('val.int_range', "Поле «{$label}» должно быть в диапазоне от {$min} до {$max}.", ['label' => $label, 'min' => $min, 'max' => $max]);
                        break;
                    }
                    continue;
                }

                if (str_starts_with($rule, 'in:')) {
                    $allowed = explode(',', substr($rule, 3));
                    if (!in_array((string) $value, $allowed, true)) {
                        $this->errors[$field] = $this->msg('val.in', "Поле «{$label}» содержит недопустимое значение.", ['label' => $label]);
                        break;
                    }
                }
            }
        }

        return $this->errors === [];
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        foreach ($this->errors as $error) {
            return $error;
        }
        return null;
    }

    /**
     * @param array<string, string|int|float> $params
     */
    private function msg(string $key, string $fallback, array $params = []): string
    {
        if ($this->translator !== null) {
            return $this->translator->t($key, $params);
        }
        return $fallback;
    }
}
