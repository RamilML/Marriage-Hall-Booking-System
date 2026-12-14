<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Mail\ArrayMailer;
use Tests\TestCase;

/**
 * Сквозной HTTP-сценарий: «Забыли пароль?» → письмо → новая пароль → вход,
 * регистрация → письмо подтверждения → переход по ссылке.
 */
final class AccountRecoveryFlowTest extends TestCase
{
    public function testForgotPasswordAndEmailVerificationOverHttp(): void
    {
        $this->seedBasicUsers();
        $app = $this->createApp();
        $mailer = $app->mailer();
        $this->assertTrue($mailer instanceof ArrayMailer);

        // Ссылка «Забыли пароль?» на странице входа
        $loginPage = $this->httpGet($app, '/auth/login.php');
        $this->assertContainsString('/auth/forgot.php', $loginPage->body());

        $forgotPage = $this->httpGet($app, '/auth/forgot.php');
        $this->assertSame(200, $forgotPage->status());

        // Без CSRF-токена запрос отклоняется
        $noCsrf = $this->httpPost($app, '/auth/forgot.php', ['email' => 'client1@toizal.kg'], false);
        $this->assertSame(403, $noCsrf->status());

        $sent = $this->httpPost($app, '/auth/forgot.php', ['email' => 'client1@toizal.kg']);
        $this->assertSame(302, $sent->status());
        $mail = $mailer->last();
        $this->assertTrue($mail !== null);
        $this->assertContainsString('http://toizal.test/auth/reset.php?token=', $mail['body']);
        preg_match('~/auth/reset\.php\?token=([^\s]+)~', $mail['body'], $m);
        $token = rawurldecode($m[1]);

        // Битая ссылка уводит обратно на форму запроса
        $bad = $this->httpGet($app, '/auth/reset.php', ['token' => 'broken']);
        $this->assertSame(302, $bad->status());
        $this->assertContainsString('/auth/forgot.php', (string) $bad->header('Location'));

        $resetPage = $this->httpGet($app, '/auth/reset.php', ['token' => $token]);
        $this->assertSame(200, $resetPage->status());
        $this->assertContainsString('name="token"', $resetPage->body());

        $done = $this->httpPost($app, '/auth/reset.php', [
            'token' => $token,
            'password' => 'Fresh12345!',
            'password_confirmation' => 'Fresh12345!',
        ]);
        $this->assertSame(302, $done->status());
        $this->assertContainsString('/auth/login.php', (string) $done->header('Location'));

        // Повторно та же ссылка не работает
        $again = $this->httpGet($app, '/auth/reset.php', ['token' => $token]);
        $this->assertContainsString('/auth/forgot.php', (string) $again->header('Location'));

        $login = $this->httpPost($app, '/auth/login.php', ['email' => 'client1@toizal.kg', 'password' => 'Fresh12345!']);
        $this->assertContainsString('/client/profile.php', (string) $login->header('Location'));
        $this->httpPost($app, '/auth/logout.php');

        // Регистрация → письмо подтверждения → баннер в кабинете → переход по ссылке
        $mailer->clear();
        $this->httpPost($app, '/auth/register.php', [
            'full_name' => 'Эрмек Жумабаев',
            'email' => 'ermek@example.kg',
            'password' => 'Ermek12345!',
            'password_confirmation' => 'Ermek12345!',
            'hp_extra' => '',
        ]);
        $verifyMail = $mailer->last();
        $this->assertSame('ermek@example.kg', $verifyMail['to']);

        $cabinet = $this->httpGet($app, '/client/profile.php');
        $this->assertContainsString('не подтверждён', $cabinet->body());

        preg_match('~/auth/verify\.php\?token=([^\s]+)~', $verifyMail['body'], $vm);
        $verified = $this->httpGet($app, '/auth/verify.php', ['token' => rawurldecode($vm[1])]);
        $this->assertSame(302, $verified->status());

        $cabinetAfter = $this->httpGet($app, '/client/profile.php');
        $this->assertNotContainsString('не подтверждён', $cabinetAfter->body());
        $this->assertTrue(!empty($this->users->findByEmail('ermek@example.kg')['email_verified_at']));
    }
}
