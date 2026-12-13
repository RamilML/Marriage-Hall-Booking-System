<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Security\Sanitizer;
use Tests\TestCase;

final class FormSecurityTest extends TestCase
{
    public function testCsrfIsEnforcedOnAllPostRequestsIncludingApi(): void
    {
        $this->seedBasicUsers();
        $app = $this->createApp();

        $noCsrf = $this->httpPost($app, '/auth/login.php', [
            'email' => 'client1@toizal.kg',
            'password' => 'Client1234!',
        ], false);
        $this->assertSame(403, $noCsrf->status());

        $badCsrf = $this->httpPost($app, '/auth/login.php', [
            '_csrf' => 'invalid-token',
            'email' => 'client1@toizal.kg',
            'password' => 'Client1234!',
        ], false);
        $this->assertSame(403, $badCsrf->status());

        // API POST without CSRF returns 403 JSON
        $apiNoCsrf = $this->httpPost($app, '/api/notifications.php', ['action' => 'mark_all_read'], false);
        $this->assertSame(403, $apiNoCsrf->status());
    }

    public function testXssPayloadsAreEscapedInRenderedViews(): void
    {
        $this->seedBasicUsers();
        $app = $this->createApp();

        $xssName = '<script>alert("xss")</script>Азамат';
        $reg = $this->httpPost($app, '/auth/register.php', [
            'full_name' => $xssName,
            'email' => 'xss@toizal.kg',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ]);
        $this->assertSame(302, $reg->status());

        $cabinet = $this->httpGet($app, '/client/profile.php');
        $this->assertSame(200, $cabinet->status());
        $this->assertNotContainsString('<script>alert("xss")</script>', $cabinet->body());
        $this->assertContainsString('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', $cabinet->body());
    }

    public function testSqlInjectionPayloadsCannotBypassLoginOrSearch(): void
    {
        $this->seedBasicUsers();
        $app = $this->createApp();

        $sqli = $this->httpPost($app, '/auth/login.php', [
            'email' => "' OR 1=1 --",
            'password' => 'anything',
        ]);
        $this->assertSame(302, $sqli->status());
        $this->assertContainsString('/auth/login.php', (string) $sqli->header('Location'));

        $search = $this->users->searchPaginated("' OR '1'='1");
        $this->assertSame(0, $search['total']);
    }

    public function testHoneypotAndOpenRedirectAndSecurityHeaders(): void
    {
        $this->seedBasicUsers();
        $app = $this->createApp();

        $loginPage = $this->httpGet($app, '/auth/login.php');
        $this->assertSame('DENY', $loginPage->header('X-Frame-Options'));
        $this->assertSame('nosniff', $loginPage->header('X-Content-Type-Options'));
        $this->assertContainsString("default-src 'self'", (string) $loginPage->header('Content-Security-Policy'));

        $this->assertSame('/cabinet', Sanitizer::safeRedirect('https://evil.com/phish'));
        $this->assertSame('/cabinet', Sanitizer::safeRedirect('//evil.com'));
        $this->assertSame('/booking/my_bookings.php', Sanitizer::safeRedirect('/booking/my_bookings.php'));

        $botReg = $this->httpPost($app, '/auth/register.php', [
            'hp_extra' => 'https://spam.example',
            'full_name' => 'Bot User',
            'email' => 'bot@toizal.kg',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ]);
        $this->assertSame(302, $botReg->status());
        $this->assertSame(null, $this->users->findByEmail('bot@toizal.kg'));
    }

    public function testAccessControlGuardsEnforceAuthAndAdminRole(): void
    {
        $this->seedBasicUsers();
        $app = $this->createApp();

        $guestCabinet = $this->httpGet($app, '/client/profile.php');
        $this->assertSame(302, $guestCabinet->status());
        $this->assertContainsString('/auth/login.php', (string) $guestCabinet->header('Location'));

        $guestApi = $this->httpGet($app, '/api/notifications.php');
        $this->assertSame(401, $guestApi->status());

        $this->httpPost($app, '/auth/login.php', [
            'email' => 'client1@toizal.kg',
            'password' => 'Client1234!',
        ]);
        $clientAdmin = $this->httpGet($app, '/admin/dashboard.php');
        $this->assertSame(403, $clientAdmin->status());
    }
}
