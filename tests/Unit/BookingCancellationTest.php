<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Exceptions\ForbiddenException;
use App\Services\BookingCancellationService;
use App\Services\NotificationService;
use Tests\TestCase;

final class BookingCancellationTest extends TestCase
{
    private BookingCancellationService $service;

    public function setUp(): void
    {
        parent::setUp();
        $notif = new NotificationService($this->notifications, $this->users);
        $this->service = new BookingCancellationService(
            $this->bookingGateway,
            $this->venueGateway,
            $notif,
            $this->rateLimiter,
            72
        );
    }

    public function testCancellationRulesAndNotifications(): void
    {
        $ids = $this->seedBasicUsers();

        $tooLate = $this->service->cancelBooking(103, $ids['client1'], 'Передумали проводить', '127.0.0.1');
        $this->assertFalse($tooLate['ok']);
        $this->assertContainsString('72', (string) $tooLate['message']);

        $completed = $this->service->cancelBooking(104, $ids['client1'], 'Хотим отменить', '127.0.0.1');
        $this->assertFalse($completed['ok']);

        $this->assertThrows(ForbiddenException::class, function () use ($ids): void {
            $this->service->cancelBooking(201, $ids['client1'], 'Чужая бронь', '127.0.0.1');
        });

        $shortReason = $this->service->cancelBooking(101, $ids['client1'], 'нет', '127.0.0.1');
        $this->assertFalse($shortReason['ok']);

        $ok = $this->service->cancelBooking(101, $ids['client1'], 'Перенос даты свадьбы на осень', '127.0.0.1');
        $this->assertTrue($ok['ok']);
        $this->assertSame('cancelled', $ok['booking']['status']);

        $this->assertTrue($this->notifications->countUnread($ids['client1']) >= 1);
        $this->assertTrue($this->notifications->countUnread($ids['owner1']) >= 1);
    }
}
