<?php

declare(strict_types=1);

namespace App\Security;

/**
 * Подписанные одноразовые ссылки для писем (сброс пароля, подтверждение email).
 *
 * Токен имеет вид «{user_id}.{expires}.{подпись}», где подпись = HMAC-SHA256 секретным ключом от
 * назначения токена, пользователя, срока действия и «отпечатка» (fingerprint) — значения, которое
 * меняется после использования ссылки:
 *   - для сброса пароля отпечаток = текущий хэш пароля, поэтому после смены пароля ссылка перестаёт работать;
 *   - для подтверждения email отпечаток = сам email, поэтому после смены почты старая ссылка недействительна.
 * В базе ничего не хранится, подделать токен без ключа невозможно.
 */
final class SignedToken
{
    public const PURPOSE_PASSWORD_RESET = 'password_reset';
    public const PURPOSE_EMAIL_VERIFY = 'email_verify';

    public function __construct(private readonly string $key)
    {
        if (strlen($key) < 16) {
            throw new \InvalidArgumentException('Секретный ключ APP_KEY слишком короткий.');
        }
    }

    public function issue(string $purpose, int $userId, string $fingerprint, int $ttlSeconds, ?int $now = null): string
    {
        $expires = ($now ?? time()) + $ttlSeconds;
        return $userId . '.' . $expires . '.' . $this->sign($purpose, $userId, $expires, $fingerprint);
    }

    /**
     * Достаёт user_id из токена, не проверяя подпись (чтобы загрузить пользователя и его отпечаток).
     */
    public function peekUserId(string $token): ?int
    {
        $parts = $this->split($token);
        return $parts === null ? null : $parts[0];
    }

    /**
     * Возвращает user_id, если токен подлинный, предназначен для $purpose и не истёк; иначе null.
     */
    public function verify(string $token, string $purpose, string $fingerprint, ?int $now = null): ?int
    {
        $parts = $this->split($token);
        if ($parts === null) {
            return null;
        }

        [$userId, $expires, $signature] = $parts;
        if ($expires < ($now ?? time())) {
            return null;
        }

        $expected = $this->sign($purpose, $userId, $expires, $fingerprint);
        return hash_equals($expected, $signature) ? $userId : null;
    }

    private function sign(string $purpose, int $userId, int $expires, string $fingerprint): string
    {
        return hash_hmac('sha256', $purpose . '|' . $userId . '|' . $expires . '|' . $fingerprint, $this->key);
    }

    /**
     * @return array{0: int, 1: int, 2: string}|null
     */
    private function split(string $token): ?array
    {
        if (preg_match('/^([1-9][0-9]{0,18})\.([0-9]{1,12})\.([a-f0-9]{64})$/', trim($token), $m) !== 1) {
            return null;
        }

        return [(int) $m[1], (int) $m[2], $m[3]];
    }
}
