<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\AuthService;
use App\Services\NotificationService;
use Tests\TestCase;

final class AuthServiceTest extends TestCase
{
    private AuthService $auth;

    public function setUp(): void
    {
        parent::setUp();
        $notif = new NotificationService($this->notifications, $this->users);
        $this->auth = new AuthService($this->users, $this->session, $this->rateLimiter, $notif);
    }

    public function testRegisterForcesClientRoleAndPreventsDuplicates(): void
    {
        $res = $this->auth->registerClient([
            'full_name' => 'Сауле Ахметова',
            'email' => 'Saule@Example.KG',
            'phone' => '+996 (555) 55-66-77',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
            'role' => 'admin',
        ], '127.0.0.1');

        $this->assertTrue($res['ok']);
        $this->assertSame('client', $res['user']['role']);
        $this->assertSame('saule@example.kg', $res['user']['email']);
        $this->assertTrue($this->auth->currentUser() !== null);

        $dup = $this->auth->registerClient([
            'full_name' => 'Другая',
            'email' => 'saule@example.kg',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ], '127.0.0.1');
        $this->assertFalse($dup['ok']);
    }

    public function testBlockedUserCannotLoginAndRateLimitTriggers(): void
    {
        $this->seedBasicUsers();

        $blocked = $this->auth->login('blocked@toizal.kg', 'Blocked1234!', '127.0.0.1');
        $this->assertFalse($blocked['ok']);
        $this->assertContainsString('заблокирован', (string) $blocked['message']);

        for ($i = 0; $i < 5; $i++) {
            $bad = $this->auth->login('client1@toizal.kg', 'WrongPass1', '10.0.0.1');
            $this->assertFalse($bad['ok']);
        }

        $locked = $this->auth->login('client1@toizal.kg', 'Client1234!', '10.0.0.1');
        $this->assertFalse($locked['ok']);
        $this->assertContainsString('Слишком много', (string) $locked['message']);

        $ok = $this->auth->login('client1@toizal.kg', 'Client1234!', '10.0.0.2');
        $this->assertTrue($ok['ok']);
    }

    public function testProfileAndPasswordUpdate(): void
    {
        $ids = $this->seedBasicUsers();
        $prof = $this->auth->updateProfile($ids['client1'], [
            'full_name' => 'Айгерим Новая',
            'email' => 'client1@toizal.kg',
            'phone' => '+996555998877',
        ]);
        $this->assertTrue($prof['ok']);
        $this->assertSame('Айгерим Новая', $prof['user']['full_name']);

        $badPass = $this->auth->changePassword($ids['client1'], 'Wrong1234!', 'NewPass123!', 'NewPass123!');
        $this->assertFalse($badPass['ok']);

        $goodPass = $this->auth->changePassword($ids['client1'], 'Client1234!', 'NewPass123!', 'NewPass123!');
        $this->assertTrue($goodPass['ok']);
    }
}
