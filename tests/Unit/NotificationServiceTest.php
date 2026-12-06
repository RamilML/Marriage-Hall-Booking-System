<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Exceptions\ForbiddenException;
use App\Services\NotificationService;
use Tests\TestCase;

final class NotificationServiceTest extends TestCase
{
    public function testNotificationsLifecycleAndOwnership(): void
    {
        $ids = $this->seedBasicUsers();
        $service = new NotificationService($this->notifications, $this->users);

        $n1 = $service->notifyBookingStatusChanged($ids['client1'], 101, 'pending', 'confirmed', 'Ала-Тоо Гранд Холл');
        $n2 = $service->notify($ids['client1'], 'info', 'Тест', 'Сообщение');

        $this->assertSame(2, $service->countUnread($ids['client1']));

        $this->assertThrows(ForbiddenException::class, function () use ($service, $n1, $ids): void {
            $service->markRead($n1, $ids['client2']);
        });

        $service->markRead($n1, $ids['client1']);
        $this->assertSame(1, $service->countUnread($ids['client1']));

        $service->markAllRead($ids['client1']);
        $this->assertSame(0, $service->countUnread($ids['client1']));

        $service->delete($n2, $ids['client1']);
        $this->assertSame(1, count($service->getUserNotifications($ids['client1'])));
    }
}
