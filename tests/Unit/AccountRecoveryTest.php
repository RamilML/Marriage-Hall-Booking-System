<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Translator;
use App\Integration\ModuleBridge;
use App\Mail\ArrayMailer;
use App\Security\SignedToken;
use App\Services\AdminService;
use App\Services\AuthService;
use App\Services\NotificationService;
use App\Services\ReviewService;
use Tests\TestCase;

/**
 * Восстановление пароля, подтверждение email, дублирование уведомлений на почту
 * и уведомление о блокировке аккаунта.
 */
final class AccountRecoveryTest extends TestCase
{
    private const KEY = 'unit-test-secret-key-0123456789';

    private ArrayMailer $mailer;
    private SignedToken $tokens;
    private NotificationService $notif;
    private AuthService $auth;

    public function setUp(): void
    {
        parent::setUp();
        $tr = new Translator($this->basePath . '/lang', 'ru');
        $this->mailer = new ArrayMailer();
        $this->tokens = new SignedToken(self::KEY);
        $this->notif = new NotificationService($this->notifications, $this->users, $tr, $this->mailer, 'http://toizal.test');
        $this->auth = new AuthService(
            $this->users,
            $this->session,
            $this->rateLimiter,
            $this->notif,
            $tr,
            $this->mailer,
            $this->tokens,
            'http://toizal.test'
        );
    }

    public function testSignedTokenRejectsTamperingExpiryAndWrongPurpose(): void
    {
        $token = $this->tokens->issue(SignedToken::PURPOSE_PASSWORD_RESET, 7, 'hash-A', 3600, 1000);

        $this->assertSame(7, $this->tokens->verify($token, SignedToken::PURPOSE_PASSWORD_RESET, 'hash-A', 1500));
        $this->assertSame(null, $this->tokens->verify($token, SignedToken::PURPOSE_PASSWORD_RESET, 'hash-A', 5000), 'expired');
        $this->assertSame(null, $this->tokens->verify($token, SignedToken::PURPOSE_PASSWORD_RESET, 'hash-B', 1500), 'fingerprint changed');
        $this->assertSame(null, $this->tokens->verify($token, SignedToken::PURPOSE_EMAIL_VERIFY, 'hash-A', 1500), 'wrong purpose');

        $tampered = '8' . substr($token, 1);
        $this->assertSame(null, $this->tokens->verify($tampered, SignedToken::PURPOSE_PASSWORD_RESET, 'hash-A', 1500), 'tampered user id');
        $this->assertSame(null, $this->tokens->verify('garbage', SignedToken::PURPOSE_PASSWORD_RESET, 'hash-A', 1500));

        $otherKey = new SignedToken('another-secret-key-987654321');
        $this->assertSame(null, $otherKey->verify($token, SignedToken::PURPOSE_PASSWORD_RESET, 'hash-A', 1500), 'foreign key');
    }

    public function testRegistrationSendsVerificationAndLinkConfirmsEmail(): void
    {
        $res = $this->auth->registerClient([
            'full_name' => 'Сауле Ахметова',
            'email' => 'saule@example.kg',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ], '127.0.0.1');
        $this->assertTrue($res['ok']);
        $userId = (int) $res['user']['id'];
        $this->assertSame(null, $res['user']['email_verified_at']);

        $mail = $this->mailer->last();
        $this->assertTrue($mail !== null, 'verification e-mail must be sent');
        $this->assertSame('saule@example.kg', $mail['to']);
        $token = $this->extractToken($mail['body'], '/auth/verify.php');

        $this->assertFalse($this->auth->verifyEmail($token . 'x')['ok']);
        $this->assertTrue($this->auth->verifyEmail($token)['ok']);
        $this->assertTrue(!empty($this->users->findById($userId)['email_verified_at']));

        // Повторная отправка для подтверждённого email не нужна
        $this->mailer->clear();
        $this->assertTrue($this->auth->resendVerification($userId, '127.0.0.1')['ok']);
        $this->assertSame([], $this->mailer->sent());
    }

    public function testChangingEmailRequiresNewVerificationAndOldLinkDies(): void
    {
        $ids = $this->seedBasicUsers();
        $userId = $ids['client1'];
        $this->auth->sendVerificationEmail($userId);
        $oldToken = $this->extractToken($this->mailer->last()['body'], '/auth/verify.php');
        $this->auth->verifyEmail($oldToken);
        $this->assertTrue(!empty($this->users->findById($userId)['email_verified_at']));

        $this->mailer->clear();
        $res = $this->auth->updateProfile($userId, [
            'full_name' => 'Айгерим Асанова',
            'email' => 'new-address@toizal.kg',
            'phone' => '',
        ]);
        $this->assertTrue($res['ok']);
        $this->assertTrue($res['email_changed']);
        $this->assertSame(null, $this->users->findById($userId)['email_verified_at']);
        $this->assertSame('new-address@toizal.kg', $this->mailer->last()['to']);

        // Ссылка, выданная на старый адрес, больше не подтверждает новый
        $this->assertFalse($this->auth->verifyEmail($oldToken)['ok']);
        $newToken = $this->extractToken($this->mailer->last()['body'], '/auth/verify.php');
        $this->assertTrue($this->auth->verifyEmail($newToken)['ok']);
    }

    public function testResendVerificationIsRateLimited(): void
    {
        $ids = $this->seedBasicUsers();
        for ($i = 0; $i < 3; $i++) {
            $this->assertTrue($this->auth->resendVerification($ids['client2'], '10.0.0.5')['ok']);
        }
        $limited = $this->auth->resendVerification($ids['client2'], '10.0.0.5');
        $this->assertFalse($limited['ok']);
        $this->assertSame(3, count($this->mailer->sent()));
    }

    public function testPasswordResetDoesNotRevealAccountsAndLinkIsSingleUse(): void
    {
        $ids = $this->seedBasicUsers();

        $unknown = $this->auth->requestPasswordReset('nobody@toizal.kg', '10.1.1.1');
        $blocked = $this->auth->requestPasswordReset('blocked@toizal.kg', '10.1.1.1');
        $this->assertSame([], $this->mailer->sent(), 'no mail for unknown or blocked accounts');

        $known = $this->auth->requestPasswordReset('Client1@TOIZAL.kg', '10.1.1.1');
        $this->assertTrue($known['ok']);
        $this->assertSame($unknown['message'], $known['message'], 'same answer for any e-mail');
        $this->assertSame($blocked['message'], $known['message']);

        $mail = $this->mailer->last();
        $this->assertSame('client1@toizal.kg', $mail['to']);
        $token = $this->extractToken($mail['body'], '/auth/reset.php');
        $this->assertTrue($this->auth->findUserByResetToken($token) !== null);

        $weak = $this->auth->resetPassword($token, 'short', 'short');
        $this->assertFalse($weak['ok']);
        $mismatch = $this->auth->resetPassword($token, 'NewSecret123!', 'Other123!');
        $this->assertFalse($mismatch['ok']);

        $ok = $this->auth->resetPassword($token, 'NewSecret123!', 'NewSecret123!');
        $this->assertTrue($ok['ok']);
        $this->assertTrue(!empty($this->users->findById($ids['client1'])['email_verified_at']), 'reset proves e-mail ownership');

        // Ссылка одноразовая: после смены пароля она недействительна
        $this->assertSame(null, $this->auth->findUserByResetToken($token));
        $this->assertFalse($this->auth->resetPassword($token, 'Another123!', 'Another123!')['ok']);

        $this->assertFalse($this->auth->login('client1@toizal.kg', 'Client1234!', '10.2.2.2')['ok']);
        $this->assertTrue($this->auth->login('client1@toizal.kg', 'NewSecret123!', '10.2.2.2')['ok']);

        $titles = array_column($this->notifications->findByUser($ids['client1']), 'title');
        $this->assertTrue(in_array('Пароль восстановлен', $titles, true));
    }

    public function testExpiredResetLinkIsRejected(): void
    {
        $ids = $this->seedBasicUsers();
        $user = $this->users->findById($ids['client1']);
        $expired = $this->tokens->issue(SignedToken::PURPOSE_PASSWORD_RESET, $ids['client1'], (string) $user['password_hash'], 3600, time() - 7200);

        $this->assertSame(null, $this->auth->findUserByResetToken($expired));
        $this->assertFalse($this->auth->resetPassword($expired, 'NewSecret123!', 'NewSecret123!')['ok']);
    }

    public function testPasswordResetRequestsAreRateLimited(): void
    {
        $this->seedBasicUsers();
        for ($i = 0; $i < 3; $i++) {
            $this->assertTrue($this->auth->requestPasswordReset('client1@toizal.kg', '10.3.3.' . $i)['ok']);
        }
        $limited = $this->auth->requestPasswordReset('client1@toizal.kg', '10.3.3.9');
        $this->assertFalse($limited['ok']);
        $this->assertContainsString('Слишком много', $limited['message']);
        $this->assertSame(3, count($this->mailer->sent()));
    }

    public function testNotificationsAreEmailedOnlyToVerifiedAddresses(): void
    {
        $ids = $this->seedBasicUsers();

        $this->notif->notify($ids['client1'], 'test', 'Без подтверждения', 'Письмо не должно уйти.');
        $this->assertSame([], $this->mailer->sent());
        $this->assertSame(1, $this->notif->countUnread($ids['client1']), 'in-app notification is still stored');

        $this->users->markEmailVerified($ids['client1']);
        $this->notif->notify($ids['client1'], 'test', 'Заголовок', 'Текст уведомления', 'booking', 101, '/booking/my_bookings.php?id=101');
        $mail = $this->mailer->last();
        $this->assertSame('client1@toizal.kg', $mail['to']);
        $this->assertContainsString('Заголовок', $mail['subject']);
        $this->assertContainsString('Текст уведомления', $mail['body']);
        $this->assertContainsString('http://toizal.test/booking/my_bookings.php?id=101', $mail['body']);
    }

    public function testBlockingUserCreatesNotificationAndEmail(): void
    {
        $ids = $this->seedBasicUsers();
        $this->users->markEmailVerified($ids['client2']);

        $tr = new Translator($this->basePath . '/lang', 'ru');
        $rev = new ReviewService($this->reviews, $this->bookingGateway, $this->venueGateway, $this->notif, $this->users, $this->rateLimiter, $tr);
        $admin = new AdminService(
            $this->users,
            $this->reviews,
            $this->notifications,
            $this->logs,
            $this->venueGateway,
            $this->bookingGateway,
            $this->notif,
            new ModuleBridge($this->auth, $this->notif, $rev, $tr),
            'database',
            $tr
        );

        $res = $admin->changeUserStatus($ids['admin'], $ids['client2'], 'blocked', 'Спам заявками', '127.0.0.1', 'Test');
        $this->assertTrue($res['ok']);

        $list = $this->notifications->findByUser($ids['client2']);
        $this->assertSame('account_blocked', $list[0]['type']);
        $this->assertContainsString('Спам заявками', (string) $list[0]['message']);

        $mail = $this->mailer->last();
        $this->assertSame('client2@toizal.kg', $mail['to']);
        $this->assertContainsString('заблокирова', $mail['subject']);
        $this->assertContainsString('Спам заявками', $mail['body']);
    }

    private function extractToken(string $body, string $path): string
    {
        $found = preg_match('~' . preg_quote($path, '~') . '\?token=([^\s]+)~', $body, $m);
        $this->assertSame(1, $found, "link {$path} not found in e-mail");
        return rawurldecode($m[1]);
    }
}
