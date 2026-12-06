<?php

declare(strict_types=1);

namespace App\Core;

use App\Security\SessionInterface;

final class Flash
{
    private const ALERTS_KEY = '_flash_alerts';
    private const ERRORS_KEY = '_flash_errors';
    private const OLD_KEY = '_flash_old';

    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'new_password_confirmation',
        '_csrf',
    ];

    public function __construct(private readonly SessionInterface $session)
    {
    }

    public function add(string $type, string $message): void
    {
        $alerts = $this->session->get(self::ALERTS_KEY, []);
        if (!is_array($alerts)) {
            $alerts = [];
        }
        $alerts[] = ['type' => $type, 'message' => $message];
        $this->session->set(self::ALERTS_KEY, $alerts);
    }

    public function success(string $message): void
    {
        $this->add('success', $message);
    }

    public function error(string $message): void
    {
        $this->add('error', $message);
    }

    public function warning(string $message): void
    {
        $this->add('warning', $message);
    }

    public function info(string $message): void
    {
        $this->add('info', $message);
    }

    /**
     * @return array<int, array{type: string, message: string}>
     */
    public function pullAlerts(): array
    {
        $alerts = $this->session->get(self::ALERTS_KEY, []);
        $this->session->remove(self::ALERTS_KEY);
        return is_array($alerts) ? $alerts : [];
    }

    /**
     * @param array<string, string> $errors
     */
    public function setErrors(array $errors): void
    {
        $this->session->set(self::ERRORS_KEY, $errors);
    }

    /**
     * @return array<string, string>
     */
    public function pullErrors(): array
    {
        $errors = $this->session->get(self::ERRORS_KEY, []);
        $this->session->remove(self::ERRORS_KEY);
        return is_array($errors) ? $errors : [];
    }

    /**
     * @param array<string, mixed> $input
     */
    public function setOld(array $input): void
    {
        $filtered = [];
        foreach ($input as $key => $value) {
            if (in_array((string) $key, self::SENSITIVE_KEYS, true)) {
                continue;
            }
            if (is_scalar($value) || $value === null) {
                $filtered[(string) $key] = (string) ($value ?? '');
            }
        }
        $this->session->set(self::OLD_KEY, $filtered);
    }

    /**
     * @return array<string, string>
     */
    public function pullOld(): array
    {
        $old = $this->session->get(self::OLD_KEY, []);
        $this->session->remove(self::OLD_KEY);
        return is_array($old) ? $old : [];
    }
}
