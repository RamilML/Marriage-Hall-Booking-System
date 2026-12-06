<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\BookingGatewayInterface;
use App\Contracts\VenueGatewayInterface;
use App\Core\Exceptions\ForbiddenException;
use App\Core\Exceptions\NotFoundException;
use App\Core\Translator;
use App\Repositories\ReviewRepository;
use App\Repositories\UserRepository;
use App\Security\RateLimiter;
use App\Security\Sanitizer;
use App\Security\Validator;

final class ReviewService
{
    public function __construct(
        private readonly ReviewRepository $reviews,
        private readonly BookingGatewayInterface $bookings,
        private readonly VenueGatewayInterface $venues,
        private readonly NotificationService $notifications,
        private readonly UserRepository $users,
        private readonly RateLimiter $rateLimiter,
        private readonly ?Translator $translator = null,
    ) {
    }

    /**
     * @return array{allowed: bool, reason: string}
     */
    public function canReviewBooking(int $userId, array $booking): array
    {
        if ((int) ($booking['user_id'] ?? 0) !== $userId) {
            return ['allowed' => false, 'reason' => 'Нельзя оставить отзыв на чужое бронирование.'];
        }

        if (($booking['status'] ?? '') !== 'completed') {
            return ['allowed' => false, 'reason' => 'Отзыв можно оставить только после завершения мероприятия (статус «Завершено»).'];
        }

        $bookingId = (int) ($booking['id'] ?? 0);
        if ($this->reviews->findByUserAndBooking($userId, $bookingId) !== null) {
            return ['allowed' => false, 'reason' => 'Вы уже оставили отзыв по этому бронированию.'];
        }

        return ['allowed' => true, 'reason' => ''];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getEligibleBookingsForVenue(int $userId, int $venueId): array
    {
        $reviewedIds = $this->reviews->getReviewedBookingIdsForUser($userId);
        $bookings = $this->bookings->findByUserId($userId, 'completed');

        return array_values(array_filter(
            $bookings,
            static fn(array $b): bool => (int) ($b['venue_id'] ?? 0) === $venueId
                && !in_array((int) ($b['id'] ?? 0), $reviewedIds, true)
        ));
    }

    /**
     * @return array{ok: bool, review?: array<string, mixed>, errors?: array<string, string>, message?: string}
     */
    public function createReview(int $userId, array $input, string $ip): array
    {
        $rateKey = 'review:' . $userId . ':' . $ip;
        if ($this->rateLimiter->tooManyAttempts($rateKey, 10, 3600)) {
            return [
                'ok' => false,
                'errors' => ['comment' => 'Слишком много отзывов за последний час.'],
                'message' => 'Превышен лимит публикации отзывов.',
            ];
        }

        $bookingId = (int) ($input['booking_id'] ?? 0);
        $clean = [
            'booking_id' => $bookingId,
            'rating' => $input['rating'] ?? '',
            'title' => Sanitizer::cleanString($input['title'] ?? ''),
            'comment' => Sanitizer::cleanMultiline($input['comment'] ?? ''),
        ];

        $validator = new Validator($this->translator);
        $valid = $validator->validate($clean, [
            'booking_id' => ['required', 'int_range:1,999999999'],
            'rating' => ['required', 'int_range:1,5'],
            'title' => ['nullable', 'max:150'],
            'comment' => ['required', 'min:10', 'max:2000'],
        ], [
            'booking_id' => 'Бронирование',
            'rating' => 'Оценка',
            'title' => 'Заголовок',
            'comment' => 'Комментарий',
        ]);

        if (!$valid) {
            return [
                'ok' => false,
                'errors' => $validator->errors(),
                'message' => $validator->firstError() ?? 'Проверьте корректность полей отзыва.',
            ];
        }

        $booking = $this->bookings->findById($bookingId);
        if ($booking === null) {
            throw new NotFoundException('Бронирование не найдено.');
        }

        if ((int) ($booking['user_id'] ?? 0) !== $userId) {
            throw new ForbiddenException('Нельзя оставить отзыв на чужое бронирование.');
        }

        $eligibility = $this->canReviewBooking($userId, $booking);
        if (!$eligibility['allowed']) {
            return [
                'ok' => false,
                'errors' => ['booking_id' => $eligibility['reason']],
                'message' => $eligibility['reason'],
            ];
        }

        $venueId = (int) ($booking['venue_id'] ?? 0);
        $venue = $this->venues->findById($venueId);
        if ($venue === null) {
            throw new NotFoundException('Ресторан не найден.');
        }

        $this->rateLimiter->hit($rateKey, 3600);

        $reviewId = $this->reviews->create([
            'user_id' => $userId,
            'venue_id' => $venueId,
            'booking_id' => $bookingId,
            'rating' => (int) $clean['rating'],
            'title' => $clean['title'] !== '' ? $clean['title'] : null,
            'comment' => $clean['comment'],
            'status' => 'published',
        ]);

        $author = $this->users->findById($userId);
        $authorName = (string) ($author['full_name'] ?? 'Клиент');
        $ownerId = (int) ($venue['owner_id'] ?? 0);
        if ($ownerId > 0) {
            $this->notifications->notifyNewReview($ownerId, $venue, (int) $clean['rating'], $authorName);
        }

        return [
            'ok' => true,
            'review' => $this->reviews->findById($reviewId) ?? [],
        ];
    }

    /**
     * @return array{ok: bool, review?: array<string, mixed>, errors?: array<string, string>, message?: string}
     */
    public function updateOwnReview(int $reviewId, int $userId, array $input): array
    {
        $review = $this->reviews->findById($reviewId);
        if ($review === null) {
            throw new NotFoundException('Отзыв не найден.');
        }

        if ((int) $review['user_id'] !== $userId) {
            throw new ForbiddenException('Вы можете редактировать только свои отзывы.');
        }

        $clean = [
            'rating' => $input['rating'] ?? '',
            'title' => Sanitizer::cleanString($input['title'] ?? ''),
            'comment' => Sanitizer::cleanMultiline($input['comment'] ?? ''),
        ];

        $validator = new Validator($this->translator);
        if (!$validator->validate($clean, [
            'rating' => ['required', 'int_range:1,5'],
            'title' => ['nullable', 'max:150'],
            'comment' => ['required', 'min:10', 'max:2000'],
        ], [
            'rating' => 'Оценка',
            'title' => 'Заголовок',
            'comment' => 'Комментарий',
        ])) {
            return [
                'ok' => false,
                'errors' => $validator->errors(),
                'message' => $validator->firstError() ?? 'Проверьте поля отзыва.',
            ];
        }

        $this->reviews->update($reviewId, (int) $clean['rating'], $clean['title'], $clean['comment']);

        return [
            'ok' => true,
            'review' => $this->reviews->findById($reviewId) ?? [],
        ];
    }

    public function deleteOwnReview(int $reviewId, int $userId): void
    {
        $review = $this->reviews->findById($reviewId);
        if ($review === null) {
            throw new NotFoundException('Отзыв не найден.');
        }

        if ((int) $review['user_id'] !== $userId) {
            throw new ForbiddenException('Вы можете удалить только свой отзыв.');
        }

        $this->reviews->delete($reviewId);
    }

    /**
     * @return array{average: float, count: int, distribution: array<int, int>}
     */
    public function getVenueRatingSummary(int $venueId): array
    {
        return $this->reviews->getVenueRatingSummary($venueId);
    }

    /**
     * @param array<int, int> $venueIds
     * @return array<int, array{average: float, count: int}>
     */
    public function getRatingsForVenues(array $venueIds): array
    {
        return $this->reviews->getRatingsForVenues($venueIds);
    }
}
