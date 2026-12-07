<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Translator;
use App\Integration\ModuleBridge;
use App\Services\AdminService;
use App\Services\AuthService;
use App\Services\NotificationService;
use App\Services\ReviewService;
use Tests\TestCase;

final class AdminServiceTest extends TestCase
{
    private AdminService $admin;
    /** @var array<string, int> */
    private array $ids = [];

    public function setUp(): void
    {
        parent::setUp();
        $this->ids = $this->seedBasicUsers();
        $tr = new Translator($this->basePath . '/lang', 'ru');
        $notif = new NotificationService($this->notifications, $this->users, $tr);
        $auth = new AuthService($this->users, $this->session, $this->rateLimiter, $notif, $tr);
        $rev = new ReviewService($this->reviews, $this->bookingGateway, $this->venueGateway, $notif, $this->users, $this->rateLimiter, $tr);
        $bridge = new ModuleBridge($auth, $notif, $rev, $tr);

        $this->admin = new AdminService(
            $this->users,
            $this->reviews,
            $this->notifications,
            $this->logs,
            $this->venueGateway,
            $this->bookingGateway,
            $notif,
            $bridge,
            'database',
            $tr
        );
    }

    public function testVenueModerationLogsAndNotifiesOwner(): void
    {
        $badReject = $this->admin->moderateVenue($this->ids['admin'], 3, 'reject', 'нет', '127.0.0.1', 'Test');
        $this->assertFalse($badReject['ok']);

        $ok = $this->admin->moderateVenue($this->ids['admin'], 3, 'approve', null, '127.0.0.1', 'Test');
        $this->assertTrue($ok['ok']);

        $v3 = $this->venueGateway->findById(3);
        $this->assertSame('approved', $v3['status']);
        $this->assertTrue($this->notifications->countUnread($this->ids['owner1']) >= 1);

        $logs = $this->logs->findFiltered('venue_approved');
        $this->assertSame(1, $logs['total']);
    }

    public function testUserManagementAndLastAdminProtection(): void
    {
        $selfDemote = $this->admin->changeUserRole($this->ids['admin'], $this->ids['admin'], 'client', '127.0.0.1', 'Test');
        $this->assertFalse($selfDemote['ok']);

        $selfBlock = $this->admin->changeUserStatus($this->ids['admin'], $this->ids['admin'], 'blocked', 'test', '127.0.0.1', 'Test');
        $this->assertFalse($selfBlock['ok']);

        $block = $this->admin->changeUserStatus($this->ids['admin'], $this->ids['client2'], 'blocked', 'Спам заявками', '127.0.0.1', 'Test');
        $this->assertTrue($block['ok']);
        $this->assertSame('blocked', $this->users->findById($this->ids['client2'])['status']);

        $promote = $this->admin->changeUserRole($this->ids['admin'], $this->ids['client1'], 'admin', '127.0.0.1', 'Test');
        $this->assertTrue($promote['ok']);
        $this->assertSame('admin', $this->users->findById($this->ids['client1'])['role']);
    }

    public function testReviewModeration(): void
    {
        $reviewId = $this->reviews->create([
            'user_id' => $this->ids['client1'],
            'venue_id' => 1,
            'booking_id' => 104,
            'rating' => 2,
            'comment' => 'Тестовый отзыв для модерации администратором.',
            'status' => 'published',
        ]);

        $hide = $this->admin->moderateReview($this->ids['admin'], $reviewId, 'hide', 'Нецензурная лексика', '127.0.0.1', 'Test');
        $this->assertTrue($hide['ok']);
        $this->assertSame('hidden', $this->reviews->findById($reviewId)['status']);
        $this->assertTrue($this->notifications->countUnread($this->ids['client1']) >= 1);

        $del = $this->admin->moderateReview($this->ids['admin'], $reviewId, 'delete', null, '127.0.0.1', 'Test');
        $this->assertTrue($del['ok']);
        $this->assertSame(null, $this->reviews->findById($reviewId));
    }
}
