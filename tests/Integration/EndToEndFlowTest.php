<?php

declare(strict_types=1);

namespace Tests\Integration;

use Tests\TestCase;

final class EndToEndFlowTest extends TestCase
{
    public function testFullClientAndAdminAndAjaxIntegrationFlow(): void
    {
        $ids = $this->seedBasicUsers();
        $app = $this->createApp();

        // 1. Register new client
        $reg = $this->httpPost($app, '/auth/register.php', [
            'full_name' => 'Динара Токторова',
            'email' => 'dinara@toizal.kg',
            'phone' => '+996555778899',
            'password' => 'Dinara123!',
            'password_confirmation' => 'Dinara123!',
        ]);
        $this->assertSame(302, $reg->status());

        // 2. View settings page and edit profile
        $settingsPage = $this->httpGet($app, '/client/settings.php');
        $this->assertSame(200, $settingsPage->status());

        $prof = $this->httpPost($app, '/client/settings.php', [
            'action' => 'profile',
            'full_name' => 'Динара Токторова-Ким',
            'email' => 'dinara@toizal.kg',
            'phone' => '+996555778800',
        ]);
        $this->assertSame(302, $prof->status());
        $this->assertContainsString('/client/settings.php', (string) $prof->header('Location'));
        $this->assertSame('Динара Токторова-Ким', $this->users->findByEmail('dinara@toizal.kg')['full_name']);

        // 3. Logout (POST with CSRF)
        $logout = $this->httpPost($app, '/auth/logout.php');
        $this->assertSame(302, $logout->status());

        // 4. Login as client1
        $login1 = $this->httpPost($app, '/auth/login.php', [
            'email' => 'client1@toizal.kg',
            'password' => 'Client1234!',
        ]);
        $this->assertSame(302, $login1->status());

        // 5. View bookings & cancel booking #101 via AJAX API
        $bookingsPage = $this->httpGet($app, '/booking/my_bookings.php');
        $this->assertSame(200, $bookingsPage->status());
        $this->assertContainsString('Ала-Тоо Гранд Холл', $bookingsPage->body());

        $cancelApi = $this->httpPost($app, '/api/bookings.php', [
            'action' => 'cancel',
            'booking_id' => 101,
            'reason' => 'Изменение даты семейного торжества',
        ], true, ['x-csrf-token' => $this->csrfToken()]);
        $this->assertSame(200, $cancelApi->status());
        $this->assertSame('cancelled', $this->bookingGateway->findById(101)['status']);

        // 6. Check notifications via AJAX API & mark all read
        $notifApi = $this->httpPost($app, '/api/notifications.php', [
            'action' => 'mark_all_read',
        ], true, ['x-csrf-token' => $this->csrfToken()]);
        $this->assertSame(200, $notifApi->status());
        $this->assertSame(0, $this->notifications->countUnread($ids['client1']));

        // 7. Submit review for completed booking #105 (venue 2)
        $rev = $this->httpPost($app, '/client/reviews.php', [
            'action' => 'create',
            'booking_id' => 105,
            'rating' => 5,
            'title' => 'Восточный зал супер',
            'comment' => 'Прекрасный банкетный зал, всё прошло на высшем уровне.',
            'redirect_to' => '/client/reviews.php?venue_id=2',
        ]);
        $this->assertSame(302, $rev->status());

        $apiRev = $this->httpGet($app, '/api/reviews.php', ['venue_id' => 2]);
        $this->assertSame(200, $apiRev->status());
        $revJson = json_decode($apiRev->body(), true);
        $this->assertSame(1, $revJson['summary']['count']);

        // 8. Switch to admin
        $this->httpPost($app, '/auth/logout.php');
        $adminLogin = $this->httpPost($app, '/auth/login.php', [
            'email' => 'admin@toizal.kg',
            'password' => 'Admin1234!',
        ]);
        $this->assertSame(302, $adminLogin->status());

        // Admin sees admin navigation without client bookings/cabinet links and redirects away from /client/profile.php
        $adminDash = $this->httpGet($app, '/admin/dashboard.php');
        $this->assertSame(200, $adminDash->status());
        $this->assertNotContainsString('/booking/my_bookings.php', $adminDash->body());
        $adminRedirect = $this->httpGet($app, '/client/profile.php');
        $this->assertSame(302, $adminRedirect->status());
        $this->assertContainsString('/admin/dashboard.php', (string) $adminRedirect->header('Location'));

        // 9. Approve pending venue #3
        $modVenue = $this->httpPost($app, '/admin/venues.php', [
            'venue_id' => 3,
            'decision' => 'approve',
        ]);
        $this->assertSame(302, $modVenue->status());
        $this->assertSame('approved', $this->venueGateway->findById(3)['status']);

        // 10. Block client2
        $blockUser = $this->httpPost($app, '/admin/users.php', [
            'action' => 'status',
            'user_id' => $ids['client2'],
            'status' => 'blocked',
            'reason' => 'Тестовая блокировка в интеграционном тесте',
        ]);
        $this->assertSame(302, $blockUser->status());
        $this->assertSame('blocked', $this->users->findById($ids['client2'])['status']);

        // 11. Simulate booking #102 status change -> client1 receives notification
        $sim = $this->httpPost($app, '/admin/integration.php', [
            'booking_id' => 102,
            'status' => 'confirmed',
            'reason' => 'Подтверждено менеджером',
        ]);
        $this->assertSame(302, $sim->status());
        $this->assertSame('confirmed', $this->bookingGateway->findById(102)['status']);
        $this->assertTrue($this->notifications->countUnread($ids['client1']) >= 1);

        // 12. Verify admin logs rendered
        $logsPage = $this->httpGet($app, '/admin/logs.php');
        $this->assertSame(200, $logsPage->status());
        $this->assertContainsString('venue_approved', $logsPage->body());
        $this->assertContainsString('user_blocked', $logsPage->body());
        $this->assertContainsString('integration_booking_status_simulated', $logsPage->body());
    }
}
