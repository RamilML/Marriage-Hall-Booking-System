<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Translator;
use App\Repositories\BookingRepository;
use App\Services\BookingService;
use App\Services\NotificationService;
use DateTimeImmutable;
use Tests\TestCase;
use App\Core\Exceptions\ForbiddenException;
use App\Core\Exceptions\NotFoundException;


final class BookingServiceTest extends TestCase
{
    private BookingRepository $repository;
    private BookingService $service;
    private array $ids = [];
    private array $client = [];
    private DateTimeImmutable $now;

    public function setUp(): void
    {
        parent::setUp();

        $this->ids = $this->seedBasicUsers();
        $this->now = new DateTimeImmutable('2030-06-01 10:00:00');
        $this->client = ['id' => $this->ids['client1'], 'role' => 'client', 'full_name' => 'Айгерим Асанова'];

        $translator = new Translator($this->basePath . '/lang', 'ru');
        $this->repository = new BookingRepository($this->pdo);
        $this->service = new BookingService(
            $this->repository,
            new NotificationService($this->notifications, $this->users, $translator),
            $this->rateLimiter,
            $translator
        );
    }

    public function tearDown(): void
    {
        unset($this->service, $this->repository);
        parent::tearDown();
    }

    private function input(string $day, ?int $guests = null, string $time = '18:00'): array
    {
        $venue = $this->repository->findVenue(1);
        return [
            'event_date' => $day,
            'event_time' => $time,
            'guests_count' => $guests ?? (int) $venue['capacity_min'],
            'notes' => '',
        ];
    }

    private function countBookingsOn(int $venueId, string $day): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM bookings WHERE venue_id = :v AND DATE(event_date) = :d AND status IN ('pending', 'confirmed')"
        );
        $stmt->execute([':v' => $venueId, ':d' => $day]);
        return (int) $stmt->fetchColumn();
    }

    private function insertBooking(int $venueId, string $day, string $status): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO bookings (user_id, venue_id, event_date, guests_count, total_price, status)
             VALUES (:u, :v, :d, 100, 100000, :s)'
        );
        $stmt->execute([':u' => $this->ids['client2'], ':v' => $venueId, ':d' => $day . ' 18:00:00', ':s' => $status]);
        return (int) $this->pdo->lastInsertId();
    }

    public function testCalendarShowsPastFreePendingBusyAndBlockedDays(): void
    {
        $this->insertBooking(1, '2030-06-20', 'confirmed');
        $this->insertBooking(1, '2030-06-21', 'pending');
        $this->insertBooking(1, '2030-06-23', 'cancelled');
        $this->pdo->exec("INSERT INTO venue_availability (venue_id, available_date, status) VALUES (1, '2030-06-22', 'blocked')");

        $days = $this->service->monthAvailability(1, 2030, 6, $this->now);

        $this->assertSame(30, count($days));
        $this->assertSame('past', $days['2030-06-01']);
        $this->assertSame('free', $days['2030-06-10']);
        $this->assertSame('busy', $days['2030-06-20']);
        $this->assertSame('pending', $days['2030-06-21']);
        $this->assertSame('busy', $days['2030-06-22']);
        $this->assertSame('free', $days['2030-06-23']);
        $this->assertSame([], $this->service->monthAvailability(1, 2030, 13, $this->now));
    }

    public function testSuccessfulBookingCalculatesPriceAndNotifiesClientAndOwner(): void
    {
        $venue = $this->repository->findVenue(1);
        $guests = (int) $venue['capacity_min'] + 10;

        $result = $this->service->createBooking($this->client, 1, $this->input('2030-06-15', $guests), '127.0.0.1', $this->now);

        $this->assertTrue($result['ok'], 'Booking should be created');

        $row = $this->bookingGateway->findById((int) $result['booking_id']);
        $this->assertSame('pending', $row['status']);
        $this->assertEquals($guests * (float) $venue['price_per_person'], (float) $row['total_price']);
        $this->assertSame('2030-06-15 18:00:00', (string) $row['event_date']);

        $this->assertEquals(1, $this->notifications->countUnread($this->ids['client1']));
        $this->assertEquals(1, $this->notifications->countUnread((int) $venue['owner_id']));
    }

    public function testSecondBookingOnSameVenueAndDayIsRejectedEvenAtOtherTime(): void
    {
        $first = $this->service->createBooking($this->client, 1, $this->input('2030-06-15'), '127.0.0.1', $this->now);
        $this->assertTrue($first['ok']);

        $other = ['id' => $this->ids['client2'], 'role' => 'client', 'full_name' => 'Нурбек Токтогулов'];
        $second = $this->service->createBooking($other, 1, $this->input('2030-06-15', null, '12:00'), '127.0.0.1', $this->now);

        $this->assertFalse($second['ok']);
        $this->assertTrue(isset($second['errors']['event_date']));
        $this->assertSame(1, $this->countBookingsOn(1, '2030-06-15'));
    }

    public function testSameDayInAnotherVenueAndCancelledBookingDoNotBlock(): void
    {
        $this->assertTrue($this->service->createBooking($this->client, 1, $this->input('2030-06-15'), '127.0.0.1', $this->now)['ok']);

        $venue2 = $this->repository->findVenue(2);
        $input2 = $this->input('2030-06-15', (int) $venue2['capacity_min']);
        $this->assertTrue($this->service->createBooking($this->client, 2, $input2, '127.0.0.1', $this->now)['ok']);

        $cancelledId = $this->insertBooking(1, '2030-06-25', 'cancelled');
        $this->assertTrue($cancelledId > 0);
        $this->assertTrue($this->service->createBooking($this->client, 1, $this->input('2030-06-25'), '127.0.0.1', $this->now)['ok']);
    }

    public function testBlockedDayIsRejected(): void
    {
        $this->pdo->exec("INSERT INTO venue_availability (venue_id, available_date, status) VALUES (1, '2030-06-18', 'blocked')");

        $result = $this->service->createBooking($this->client, 1, $this->input('2030-06-18'), '127.0.0.1', $this->now);

        $this->assertFalse($result['ok']);
        $this->assertSame(0, $this->countBookingsOn(1, '2030-06-18'));
    }

    public function testInvalidInputIsRejected(): void
    {
        $venue = $this->repository->findVenue(1);
        $tooMany = (int) $venue['capacity_max'] + 1;
        $tooFew = (int) $venue['capacity_min'] - 1;

        $past = $this->service->createBooking($this->client, 1, $this->input('2030-05-20'), '127.0.0.1', $this->now);
        $today = $this->service->createBooking($this->client, 1, $this->input('2030-06-01'), '127.0.0.1', $this->now);
        $badFormat = $this->service->createBooking($this->client, 1, $this->input('15.06.2030'), '127.0.0.1', $this->now);
        $badDate = $this->service->createBooking($this->client, 1, $this->input('2030-02-31'), '127.0.0.1', $this->now);
        $tooFar = $this->service->createBooking($this->client, 1, $this->input('2035-01-01'), '127.0.0.1', $this->now);
        $badTime = $this->service->createBooking($this->client, 1, $this->input('2030-06-15', null, '25:99'), '127.0.0.1', $this->now);
        $many = $this->service->createBooking($this->client, 1, $this->input('2030-06-15', $tooMany), '127.0.0.1', $this->now);
        $few = $this->service->createBooking($this->client, 1, $this->input('2030-06-15', $tooFew), '127.0.0.1', $this->now);

        $this->assertTrue(isset($past['errors']['event_date']));
        $this->assertTrue(isset($today['errors']['event_date']));
        $this->assertTrue(isset($badFormat['errors']['event_date']));
        $this->assertTrue(isset($badDate['errors']['event_date']));
        $this->assertTrue(isset($tooFar['errors']['event_date']));
        $this->assertTrue(isset($badTime['errors']['event_time']));
        $this->assertTrue(isset($many['errors']['guests_count']));
        $this->assertTrue(isset($few['errors']['guests_count']));
        $this->assertSame(0, $this->countBookingsOn(1, '2030-06-15'));
    }

    public function testOnlyClientsCanBookAndOnlyApprovedVenues(): void
    {
        $owner = ['id' => $this->ids['owner1'], 'role' => 'restaurant_owner', 'full_name' => 'Тимур Бектуров'];
        $admin = ['id' => $this->ids['admin'], 'role' => 'admin', 'full_name' => 'Админ'];

        $this->assertFalse($this->service->createBooking($owner, 1, $this->input('2030-06-15'), '127.0.0.1', $this->now)['ok']);
        $this->assertFalse($this->service->createBooking($admin, 1, $this->input('2030-06-15'), '127.0.0.1', $this->now)['ok']);
        $this->assertFalse($this->service->createBooking([], 1, $this->input('2030-06-15'), '127.0.0.1', $this->now)['ok']);
        $this->assertFalse($this->service->createBooking($this->client, 3, $this->input('2030-06-15'), '127.0.0.1', $this->now)['ok']);
        $this->assertFalse($this->service->createBooking($this->client, 5, $this->input('2030-06-15'), '127.0.0.1', $this->now)['ok']);
        $this->assertFalse($this->service->createBooking($this->client, 999, $this->input('2030-06-15'), '127.0.0.1', $this->now)['ok']);
        $this->assertSame(0, $this->countBookingsOn(1, '2030-06-15'));
    }

    public function testMaliciousTextIsStoredAsPlainDataAndRateLimitStopsFlood(): void
    {
        $input = $this->input('2030-06-15');
        $input['notes'] = "'; DROP TABLE bookings; --";
        $result = $this->service->createBooking($this->client, 1, $input, '127.0.0.1', $this->now);
        $this->assertTrue($result['ok']);

        $row = $this->bookingGateway->findById((int) $result['booking_id']);
        $this->assertSame("'; DROP TABLE bookings; --", (string) $row['notes']);

        $blocked = false;
        for ($i = 0; $i < 12; $i++) {
            $day = (new DateTimeImmutable('2030-07-01'))->modify('+' . $i . ' days')->format('Y-m-d');
            $try = $this->service->createBooking($this->client, 1, $this->input($day), '127.0.0.1', $this->now);
            if (!$try['ok'] && isset($try['errors']['event_date']) && $try['message'] === (new Translator($this->basePath . '/lang', 'ru'))->t('booking.err_rate')) {
                $blocked = true;
                break;
            }
        }
        $this->assertTrue($blocked, 'Rate limiter should stop more than 10 requests in 10 minutes');
    }
        private function insertBookingWithDates(int $venueId, string $eventDate, string $status, string $createdAt): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO bookings (user_id, venue_id, event_date, guests_count, total_price, status, created_at)
             VALUES (:u, :v, :d, 100, 100000, :s, :c)'
        );
        $stmt->execute([
            ':u' => $this->ids['client2'],
            ':v' => $venueId,
            ':d' => $eventDate,
            ':s' => $status,
            ':c' => $createdAt,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function testStalePendingBookingsAreReleasedAndClientIsNotified(): void
    {
        $this->pdo->exec('DELETE FROM bookings');
        $before = $this->notifications->countUnread($this->ids['client2']);

        $stale = $this->insertBookingWithDates(1, '2030-07-10 18:00:00', 'pending', '2030-05-28 10:00:00');
        $fresh = $this->insertBookingWithDates(1, '2030-07-11 18:00:00', 'pending', '2030-05-31 12:00:00');
        $confirmed = $this->insertBookingWithDates(1, '2030-07-12 18:00:00', 'confirmed', '2030-05-01 10:00:00');
        $pastEvent = $this->insertBookingWithDates(2, '2030-05-30 18:00:00', 'pending', '2030-05-31 09:00:00');

        $this->assertSame(2, $this->service->expireStale($this->now));

        $this->assertSame('cancelled', $this->bookingGateway->findById($stale)['status']);
        $this->assertSame('pending', $this->bookingGateway->findById($fresh)['status']);
        $this->assertSame('confirmed', $this->bookingGateway->findById($confirmed)['status']);
        $this->assertSame('cancelled', $this->bookingGateway->findById($pastEvent)['status']);
        $this->assertTrue(trim((string) $this->bookingGateway->findById($stale)['cancellation_reason']) !== '');

        $this->assertEquals($before + 2, $this->notifications->countUnread($this->ids['client2']));
        $this->assertSame(0, $this->service->expireStale($this->now));

        $retry = $this->service->createBooking($this->client, 1, $this->input('2030-07-10'), '127.0.0.1', $this->now);
        $this->assertTrue($retry['ok'], 'Released date must be bookable again');
    }

    public function testExpiredReasonAndMessagesExistInBothLanguages(): void
    {
        foreach (['ru', 'kg'] as $lang) {
            $translator = new Translator($this->basePath . '/lang', $lang);
            foreach (['booking.expired_reason', 'booking.expired_title', 'booking.expired_msg'] as $key) {
                $this->assertTrue($translator->t($key) !== $key, "{$key} missing in {$lang}");
            }
        }
    }
        private function confirmedBookingWithDeposit(float $deposit = 30000.0): int
    {
        $id = $this->insertBooking(1, '2030-08-10', 'confirmed');
        $stmt = $this->pdo->prepare('UPDATE bookings SET deposit_amount = :a WHERE id = :id');
        $stmt->execute([':a' => $deposit, ':id' => $id]);
        return $id;
    }

    private function bookingOwnerUser(): array
    {
        return ['id' => $this->ids['client2'], 'role' => 'client', 'full_name' => 'Нурбек Токтогулов'];
    }

    private function paidDepositCount(int $bookingId): int
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM payments WHERE booking_id = :id AND payment_type = 'deposit' AND status = 'paid'");
        $stmt->execute([':id' => $bookingId]);
        return (int) $stmt->fetchColumn();
    }

    public function testDepositIsPaidOnceAndBothSidesAreNotified(): void
    {
        $id = $this->confirmedBookingWithDeposit();
        $payer = $this->bookingOwnerUser();
        $ownerId = (int) $this->repository->findVenue(1)['owner_id'];
        $clientBefore = $this->notifications->countUnread($this->ids['client2']);
        $ownerBefore = $this->notifications->countUnread($ownerId);

        $first = $this->service->payDeposit($payer, $id, '127.0.0.1', $this->now);
        $this->assertTrue($first['ok'], 'Deposit should be accepted');

        $stmt = $this->pdo->prepare('SELECT amount, status, payment_type, transaction_ref FROM payments WHERE booking_id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        $this->assertEquals(30000, (float) $row['amount']);
        $this->assertSame('paid', $row['status']);
        $this->assertSame('deposit', $row['payment_type']);
        $this->assertTrue(str_starts_with((string) $row['transaction_ref'], 'DEMO-'));

        $this->assertEquals($clientBefore + 1, $this->notifications->countUnread($this->ids['client2']));
        $this->assertEquals($ownerBefore + 1, $this->notifications->countUnread($ownerId));

        $second = $this->service->payDeposit($payer, $id, '127.0.0.1', $this->now);
        $this->assertFalse($second['ok']);
        $this->assertSame(1, $this->paidDepositCount($id));
    }

    public function testDepositRequiresConfirmedBookingAndNonZeroAmount(): void
    {
        $payer = $this->bookingOwnerUser();

        $pendingId = $this->insertBooking(1, '2030-08-11', 'pending');
        $this->pdo->exec('UPDATE bookings SET deposit_amount = 30000 WHERE id = ' . $pendingId);
        $this->assertFalse($this->service->payDeposit($payer, $pendingId, '127.0.0.1', $this->now)['ok']);

        $cancelledId = $this->insertBooking(1, '2030-08-12', 'cancelled');
        $this->pdo->exec('UPDATE bookings SET deposit_amount = 30000 WHERE id = ' . $cancelledId);
        $this->assertFalse($this->service->payDeposit($payer, $cancelledId, '127.0.0.1', $this->now)['ok']);

        $freeId = $this->confirmedBookingWithDeposit(0.0);
        $this->assertFalse($this->service->payDeposit($payer, $freeId, '127.0.0.1', $this->now)['ok']);

        $this->assertSame(0, $this->paidDepositCount($pendingId));
        $this->assertSame(0, $this->paidDepositCount($cancelledId));
        $this->assertSame(0, $this->paidDepositCount($freeId));
    }

    public function testDepositCannotBePaidForForeignOrMissingBooking(): void
    {
        $id = $this->confirmedBookingWithDeposit();

        $this->assertThrows(ForbiddenException::class, function () use ($id): void {
            $this->service->payDeposit($this->client, $id, '127.0.0.1', $this->now);
        });

        $this->assertThrows(NotFoundException::class, function (): void {
            $this->service->payDeposit($this->bookingOwnerUser(), 999999, '127.0.0.1', $this->now);
        });

        $this->assertSame(0, $this->paidDepositCount($id));
    }
        private function ownerActor(string $key = 'owner1'): array
    {
        return ['id' => $this->ids[$key], 'role' => 'restaurant_owner', 'full_name' => 'Владелец'];
    }

    private function statusOf(int $bookingId): string
    {
        return (string) $this->bookingGateway->findById($bookingId)['status'];
    }

    public function testOwnerConfirmsAndRejectsPendingBookingsAndClientIsNotified(): void
    {
        $confirmId = $this->insertBooking(1, '2030-09-10', 'pending');
        $rejectId = $this->insertBooking(1, '2030-09-11', 'pending');
        $this->pdo->exec("UPDATE bookings SET notes = 'Нужна сцена и диджей' WHERE id = " . $rejectId);
        $before = $this->notifications->countUnread($this->ids['client2']);

        $confirmed = $this->service->confirm($this->ownerActor(), $confirmId, $this->now);
        $this->assertTrue($confirmed['ok'], 'Owner should confirm');
        $this->assertSame('confirmed', $this->statusOf($confirmId));

        $rejected = $this->service->reject($this->ownerActor(), $rejectId, 'Зал занят на этот день', $this->now);
        $this->assertTrue($rejected['ok'], 'Owner should reject');
        $row = $this->bookingGateway->findById($rejectId);
        $this->assertSame('rejected', $row['status']);
        $this->assertSame('Зал занят на этот день', (string) $row['cancellation_reason']);
        $this->assertSame('Нужна сцена и диджей', (string) $row['notes']);

        $this->assertEquals($before + 2, $this->notifications->countUnread($this->ids['client2']));

        $again = $this->service->confirm($this->ownerActor(), $confirmId, $this->now);
        $this->assertFalse($again['ok']);
        $this->assertSame('confirmed', $this->statusOf($confirmId));
    }

    public function testOnlyTheVenueOwnerOrAdminCanDecide(): void
    {
        $id = $this->insertBooking(1, '2030-09-12', 'pending');
        $before = $this->notifications->countUnread($this->ids['client2']);

        $this->assertThrows(ForbiddenException::class, function () use ($id): void {
            $this->service->confirm($this->ownerActor('owner2'), $id, $this->now);
        });
        $this->assertThrows(ForbiddenException::class, function () use ($id): void {
            $this->service->confirm($this->client, $id, $this->now);
        });
        $this->assertThrows(ForbiddenException::class, function () use ($id): void {
            $this->service->reject($this->bookingOwnerUser(), $id, 'Причина отказа', $this->now);
        });
        $this->assertThrows(NotFoundException::class, function (): void {
            $this->service->confirm($this->ownerActor(), 999999, $this->now);
        });

        $this->assertSame('pending', $this->statusOf($id));
        $this->assertEquals($before, $this->notifications->countUnread($this->ids['client2']));

        $admin = ['id' => $this->ids['admin'], 'role' => 'admin', 'full_name' => 'Админ'];
        $this->assertTrue($this->service->confirm($admin, $id, $this->now)['ok']);
        $this->assertSame('confirmed', $this->statusOf($id));
    }

    public function testCancelledPastAndInvalidDecisionsAreRejected(): void
    {
        $cancelledId = $this->insertBooking(1, '2030-09-13', 'cancelled');
        $pastId = $this->insertBooking(1, '2029-05-01', 'pending');
        $freshId = $this->insertBooking(1, '2030-09-14', 'pending');

        $this->assertFalse($this->service->confirm($this->ownerActor(), $cancelledId, $this->now)['ok']);
        $this->assertSame('cancelled', $this->statusOf($cancelledId));

        $this->assertFalse($this->service->confirm($this->ownerActor(), $pastId, $this->now)['ok']);
        $this->assertSame('pending', $this->statusOf($pastId));

        $this->assertFalse($this->service->reject($this->ownerActor(), $freshId, 'нет', $this->now)['ok']);
        $this->assertFalse($this->service->reject($this->ownerActor(), $freshId, str_repeat('а', 501), $this->now)['ok']);
        $this->assertSame('pending', $this->statusOf($freshId));
    }
}