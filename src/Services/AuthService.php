<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Translator;
use App\Repositories\UserRepository;
use App\Security\RateLimiter;
use App\Security\Sanitizer;
use App\Security\SessionInterface;
use App\Security\Validator;

final class AuthService
{
    private const SESSION_USER_ID = '_auth_user_id';
    private const LOGIN_MAX_ATTEMPTS = 5;
    private const LOGIN_WINDOW_SEC = 900;
    private const REGISTER_MAX_ATTEMPTS = 10;
    private const REGISTER_WINDOW_SEC = 3600;

    public function __construct(
        private readonly UserRepository $users,
        private readonly SessionInterface $session,
        private readonly RateLimiter $rateLimiter,
        private readonly NotificationService $notifications,
        private readonly ?Translator $translator = null,
    ) {
    }

    /**
     * @return array{ok: bool, user?: array<string, mixed>, errors?: array<string, string>, message?: string}
     */
        public function registerClient(array $input, string $ip, string $role = 'client'): array
    {
        $rateKey = 'register:' . $ip;
        if ($this->rateLimiter->tooManyAttempts($rateKey, self::REGISTER_MAX_ATTEMPTS, self::REGISTER_WINDOW_SEC)) {
            $wait = $this->rateLimiter->availableIn($rateKey, self::REGISTER_WINDOW_SEC);
            $msg = $this->tr('auth.rate_limit_register', "Слишком много попыток регистрации. Попробуйте снова через {$wait} сек.", ['sec' => $wait]);
            return [
                'ok' => false,
                'errors' => ['email' => $msg],
                'message' => $msg,
            ];
        }

        $clean = [
            'full_name' => Sanitizer::cleanString($input['full_name'] ?? ''),
            'email' => mb_strtolower(Sanitizer::cleanString($input['email'] ?? ''), 'UTF-8'),
            'phone' => Sanitizer::normalizePhone($input['phone'] ?? ''),
            'password' => (string) ($input['password'] ?? ''),
            'password_confirmation' => (string) ($input['password_confirmation'] ?? ''),
            'hp_extra' => (string) ($input['hp_extra'] ?? ''),
        ];

        $validator = new Validator($this->translator);
        $valid = $validator->validate($clean, [
            'hp_extra' => ['honeypot'],
            'full_name' => ['required', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'phone'],
            'password' => ['required', 'strong_password', 'max:128'],
            'password_confirmation' => ['required', 'same:password'],
        ], [
            'hp_extra' => 'Honeypot',
            'full_name' => $this->tr('auth.full_name', 'ФИО'),
            'email' => $this->tr('auth.email', 'Email'),
            'phone' => $this->tr('auth.phone', 'Телефон'),
            'password' => $this->tr('auth.password', 'Пароль'),
            'password_confirmation' => $this->tr('auth.password_confirm', 'Подтверждение пароля'),
        ]);

        if (!$valid) {
            return [
                'ok' => false,
                'errors' => $validator->errors(),
                'message' => $validator->firstError() ?? 'Проверьте корректность заполнения формы.',
            ];
        }

        if ($this->users->findByEmail($clean['email']) !== null) {
            $msg = $this->tr('auth.email_taken', 'Пользователь с таким email уже зарегистрирован.');
            return [
                'ok' => false,
                'errors' => ['email' => $msg],
                'message' => $msg,
            ];
        }

        $this->rateLimiter->hit($rateKey, self::REGISTER_WINDOW_SEC);

        $userId = $this->users->create([
            'full_name' => $clean['full_name'],
            'email' => $clean['email'],
            'phone' => $clean['phone'] !== '' ? $clean['phone'] : null,
            'password_hash' => password_hash($clean['password'], PASSWORD_DEFAULT),
                        // Публичная регистрация создаёт только клиента или владельца заведения (admin — никогда).
            'role' => $role === 'restaurant_owner' ? 'restaurant_owner' : 'client', // Hardcoded: public registration always creates a client
            'status' => 'active',
        ]);

        $this->notifications->notify(
            $userId,
            'welcome',
            'Добро пожаловать в ТойЗал!',
                        $role === 'restaurant_owner'
                ? 'Ваш аккаунт владельца заведения создан. Добавьте зал в кабинете владельца — после проверки администратором он появится в каталоге.'
                : 'Ваш аккаунт клиента успешно создан. В личном кабинете вы можете отслеживать бронирования, управлять профилем и оставлять отзывы.',
            'user',
            $userId,
            $role === 'restaurant_owner' ? '/owner/dashboard.php' : '/client/profile.php'
        );

        $this->session->regenerate();
        $this->session->set(self::SESSION_USER_ID, $userId);
        $this->users->updateLastLogin($userId);

        return [
            'ok' => true,
            'user' => $this->users->findById($userId) ?? [],
        ];
    }

    /**
     * @return array{ok: bool, user?: array<string, mixed>, errors?: array<string, string>, message?: string}
     */
    public function login(string $email, string $password, string $ip): array
    {
        $cleanEmail = mb_strtolower(Sanitizer::cleanString($email), 'UTF-8');

        $validator = new Validator($this->translator);
        $valid = $validator->validate([
            'email' => $cleanEmail,
            'password' => $password,
        ], [
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email' => $this->tr('auth.email', 'Email'),
            'password' => $this->tr('auth.password', 'Пароль'),
        ]);

        if (!$valid) {
            return [
                'ok' => false,
                'errors' => $validator->errors(),
                'message' => $validator->firstError() ?? 'Некорректные данные для входа.',
            ];
        }

        $rateKey = 'login:' . $ip . ':' . $cleanEmail;
        if ($this->rateLimiter->tooManyAttempts($rateKey, self::LOGIN_MAX_ATTEMPTS, self::LOGIN_WINDOW_SEC)) {
            $wait = $this->rateLimiter->availableIn($rateKey, self::LOGIN_WINDOW_SEC);
            $msg = $this->tr('auth.rate_limit_login', "Слишком много неудачных попыток входа. Повторите через {$wait} сек.", ['sec' => $wait]);
            return [
                'ok' => false,
                'errors' => ['email' => $msg],
                'message' => $msg,
            ];
        }

        $user = $this->users->findByEmail($cleanEmail);
        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            $this->rateLimiter->hit($rateKey, self::LOGIN_WINDOW_SEC);
            $msg = $this->tr('auth.invalid_credentials', 'Неверный email или пароль.');
            return [
                'ok' => false,
                'errors' => ['email' => $msg],
                'message' => $msg,
            ];
        }

        if (($user['status'] ?? 'active') === 'blocked') {
            $reason = trim((string) ($user['blocked_reason'] ?? ''));
            $prefix = $this->tr('auth.blocked_prefix', 'Ваш аккаунт заблокирован.');
            $rLabel = $this->tr('auth.blocked_reason', 'Причина');
            $msg = $prefix . ($reason !== '' ? " {$rLabel}: {$reason}" : '');
            return [
                'ok' => false,
                'errors' => ['email' => $msg],
                'message' => $msg,
            ];
        }

        $this->rateLimiter->clear($rateKey);
        $this->session->regenerate();
        $this->session->set(self::SESSION_USER_ID, (int) $user['id']);
        $this->users->updateLastLogin((int) $user['id']);

        return [
            'ok' => true,
            'user' => $this->users->findById((int) $user['id']) ?? $user,
        ];
    }

    public function logout(): void
    {
        $this->session->remove(self::SESSION_USER_ID);
        $this->session->destroy();
    }

    public function currentUser(): ?array
    {
        $id = $this->session->get(self::SESSION_USER_ID);
        if (!is_int($id) && !is_string($id)) {
            return null;
        }

        $userId = (int) $id;
        if ($userId <= 0) {
            return null;
        }

        $user = $this->users->findById($userId);
        if ($user === null || ($user['status'] ?? '') === 'blocked') {
            $this->session->remove(self::SESSION_USER_ID);
            return null;
        }

        return $user;
    }

    /**
     * @return array{ok: bool, user?: array<string, mixed>, errors?: array<string, string>, message?: string}
     */
    public function updateProfile(int $userId, array $input): array
    {
        $clean = [
            'full_name' => Sanitizer::cleanString($input['full_name'] ?? ''),
            'email' => mb_strtolower(Sanitizer::cleanString($input['email'] ?? ''), 'UTF-8'),
            'phone' => Sanitizer::normalizePhone($input['phone'] ?? ''),
        ];

        $validator = new Validator($this->translator);
        $valid = $validator->validate($clean, [
            'full_name' => ['required', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'phone'],
        ], [
            'full_name' => $this->tr('auth.full_name', 'ФИО'),
            'email' => $this->tr('auth.email', 'Email'),
            'phone' => $this->tr('auth.phone', 'Телефон'),
        ]);

        if (!$valid) {
            return [
                'ok' => false,
                'errors' => $validator->errors(),
                'message' => $validator->firstError() ?? 'Ошибка валидации профиля.',
            ];
        }

        $existing = $this->users->findByEmail($clean['email']);
        if ($existing !== null && (int) $existing['id'] !== $userId) {
            return [
                'ok' => false,
                'errors' => ['email' => 'Этот email уже используется другим пользователем.'],
                'message' => 'Этот email уже используется другим пользователем.',
            ];
        }

        $this->users->updateProfile($userId, $clean['full_name'], $clean['email'], $clean['phone']);

        return [
            'ok' => true,
            'user' => $this->users->findById($userId) ?? [],
        ];
    }

    /**
     * @return array{ok: bool, errors?: array<string, string>, message?: string}
     */
    public function changePassword(int $userId, string $currentPassword, string $newPassword, string $confirmPassword): array
    {
        $user = $this->users->findById($userId);
        if ($user === null) {
            return ['ok' => false, 'message' => 'Пользователь не найден.'];
        }

        $validator = new Validator($this->translator);
        $valid = $validator->validate([
            'current_password' => $currentPassword,
            'new_password' => $newPassword,
            'new_password_confirmation' => $confirmPassword,
        ], [
            'current_password' => ['required'],
            'new_password' => ['required', 'strong_password', 'max:128'],
            'new_password_confirmation' => ['required', 'same:new_password'],
        ], [
            'current_password' => $this->tr('cabinet.current_password', 'Текущий пароль'),
            'new_password' => $this->tr('cabinet.new_password', 'Новый пароль'),
            'new_password_confirmation' => $this->tr('cabinet.confirm_new_password', 'Подтверждение нового пароля'),
        ]);

        if (!$valid) {
            return [
                'ok' => false,
                'errors' => $validator->errors(),
                'message' => $validator->firstError() ?? 'Проверьте поля смены пароля.',
            ];
        }

        if (!password_verify($currentPassword, (string) $user['password_hash'])) {
            $msg = $this->tr('cabinet.wrong_current_password', 'Текущий пароль указан неверно.');
            return [
                'ok' => false,
                'errors' => ['current_password' => $msg],
                'message' => $msg,
            ];
        }

        $this->users->updatePassword($userId, password_hash($newPassword, PASSWORD_DEFAULT));
        $this->session->regenerate();
        $this->notifications->notifyAccountChange(
            $userId,
            'Пароль обновлён',
            'Пароль вашей учётной записи был успешно изменён.'
        );

        return ['ok' => true];
    }

    /**
     * @param array<string, string|int|float> $params
     */
    private function tr(string $key, string $fallback, array $params = []): string
    {
        return $this->translator !== null ? $this->translator->t($key, $params) : $fallback;
    }
}
