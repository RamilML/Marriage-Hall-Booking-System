<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Exceptions\ForbiddenException;
use App\Services\NotificationService;
use App\Services\ReviewService;
use Tests\TestCase;

final class ReviewServiceTest extends TestCase
{
    private ReviewService $service;

    public function setUp(): void
    {
        parent::setUp();
        $notif = new NotificationService($this->notifications, $this->users);
        $this->service = new ReviewService(
            $this->reviews,
            $this->bookingGateway,
            $this->venueGateway,
            $notif,
            $this->users,
            $this->rateLimiter
        );
    }

    public function testCreateUpdateDeleteAndRatingSummary(): void
    {
        $ids = $this->seedBasicUsers();

        // #105 belongs to client1 and is completed for venue 2
        $res = $this->service->createReview($ids['client1'], [
            'booking_id' => 105,
            'rating' => 5,
            'title' => 'Отличный зал!',
            'comment' => 'Очень понравилась организация банкета и обслуживание гостей.',
        ], '127.0.0.1');

        $this->assertTrue($res['ok']);
        $reviewId = (int) $res['review']['id'];

        // Duplicate review on same booking blocked
        $dup = $this->service->createReview($ids['client1'], [
            'booking_id' => 105,
            'rating' => 4,
            'comment' => 'Повторный отзыв на то же бронирование.',
        ], '127.0.0.1');
        $this->assertFalse($dup['ok']);

        // Non-completed booking #101 blocked
        $nonCompleted = $this->service->createReview($ids['client1'], [
            'booking_id' => 101,
            'rating' => 5,
            'comment' => 'Мероприятие ещё не состоялось.',
        ], '127.0.0.1');
        $this->assertFalse($nonCompleted['ok']);

        // Cross-user booking #202 throws ForbiddenException
        $this->assertThrows(ForbiddenException::class, function () use ($ids): void {
            $this->service->createReview($ids['client1'], [
                'booking_id' => 202,
                'rating' => 5,
                'comment' => 'Попытка оставить отзыв на чужую бронь.',
            ], '127.0.0.1');
        });

        $summary = $this->service->getVenueRatingSummary(2);
        $this->assertSame(1, $summary['count']);
        $this->assertSame(5.0, $summary['average']);

        $upd = $this->service->updateOwnReview($reviewId, $ids['client1'], [
            'rating' => 4,
            'title' => 'Обновлённый отзыв',
            'comment' => 'Обновлённый комментарий длиной более десяти символов.',
        ]);
        $this->assertTrue($upd['ok']);
        $this->assertSame(4.0, $this->service->getVenueRatingSummary(2)['average']);

        $this->assertThrows(ForbiddenException::class, function () use ($reviewId, $ids): void {
            $this->service->deleteOwnReview($reviewId, $ids['client2']);
        });

        $this->service->deleteOwnReview($reviewId, $ids['client1']);
        $this->assertSame(0, $this->service->getVenueRatingSummary(2)['count']);
    }
}
