<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Exceptions\NotFoundException;
use App\Core\Translator;
use App\Repositories\OwnerRepository;
use App\Security\Sanitizer;
use DateTimeImmutable;

/**
 * Обработка заявок владельцем: подтвердить, отклонить, завершить.
 *
 * Жизненный цикл (общий для команды):
 *   pending --(владелец)--> confirmed --(клиент вносит депозит, модуль № 2)
 *   pending --(владелец)--> rejected  (дата освобождается)
 *   confirmed --(после даты события, владелец)--> completed (клиент может оставить отзыв)
 */
final class OwnerBookingService
{
    public function __construct(
        private readonly OwnerRepository $repository,
        private readonly NotificationService $notifications,
        private readonly Translator $translator,
    ) {
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function confirm(array $owner, int $bookingId, ?DateTimeImmutable $now = null): array
    {
        $now ??= new DateTimeImmutable('now');
        $booking = $this->requireOwnedBooking($owner, $bookingId);

        if (($booking['status'] ?? '') !== 'pending') {
            return $this->fail('owner.bk_err_state');
        }
        if ($this->eventAt($booking) <= $now) {
            return $this->fail('owner.bk_err_past');
        }
        if (!$this->repository->transitionBooking($bookingId, 'pending', 'confirmed')) {
            return $this->fail('owner.bk_err_state');
        }

        $deposit = (float) ($booking['deposit_amount'] ?? 0);
        $params = $this->params($booking) + ['amount' => number_format($deposit, 0, '.', ' ')];

        $this->notifications->notify(
            (int) $booking['user_id'],
            'booking_status',
            $this->t('owner.notify_confirmed_title', $params),
            $this->t($deposit > 0 ? 'owner.notify_confirmed_msg_deposit' : 'owner.notify_confirmed_msg', $params),
            'booking',
            $bookingId,
            $deposit > 0 ? '/booking/deposit.php?id=' . $bookingId : '/booking/my_bookings.php?id=' . $bookingId
        );

        return ['ok' => true, 'message' => $this->t('owner.bk_confirmed_ok', ['id' => $bookingId])];
    }

    /**
     * @return array{ok: bool, message: string, errors?: array<string, string>}
     */
    public function reject(array $owner, int $bookingId, string $reason): array
    {
        $booking = $this->requireOwnedBooking($owner, $bookingId);

        $reason = Sanitizer::cleanMultiline($reason);
        $len = mb_strlen($reason, 'UTF-8');
        if ($len < 5 || $len > 500) {
            $msg = $this->t('owner.bk_err_reason');
            return ['ok' => false, 'message' => $msg, 'errors' => ['reason' => $msg]];
        }

        if (($booking['status'] ?? '') !== 'pending') {
            return $this->fail('owner.bk_err_state');
        }
        if (!$this->repository->transitionBooking($bookingId, 'pending', 'rejected', $reason)) {
            return $this->fail('owner.bk_err_state');
        }

        $params = $this->params($booking) + ['reason' => $reason];
        $this->notifications->notify(
            (int) $booking['user_id'],
            'booking_status',
            $this->t('owner.notify_rejected_title', $params),
            $this->t('owner.notify_rejected_msg', $params),
            'booking',
            $bookingId,
            '/booking/my_bookings.php?id=' . $bookingId
        );

        return ['ok' => true, 'message' => $this->t('owner.bk_rejected_ok', ['id' => $bookingId])];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function complete(array $owner, int $bookingId, ?DateTimeImmutable $now = null): array
    {
        $now ??= new DateTimeImmutable('now');
        $booking = $this->requireOwnedBooking($owner, $bookingId);

        if (($booking['status'] ?? '') !== 'confirmed') {
            return $this->fail('owner.bk_err_state');
        }
        if ($this->eventAt($booking) > $now) {
            return $this->fail('owner.bk_err_not_yet');
        }
        if (!$this->repository->transitionBooking($bookingId, 'confirmed', 'completed')) {
            return $this->fail('owner.bk_err_state');
        }

        $params = $this->params($booking);
        $this->notifications->notify(
            (int) $booking['user_id'],
            'booking_status',
            $this->t('owner.notify_completed_title', $params),
            $this->t('owner.notify_completed_msg', $params),
            'booking',
            $bookingId,
            '/booking/my_bookings.php?id=' . $bookingId
        );

        return ['ok' => true, 'message' => $this->t('owner.bk_completed_ok', ['id' => $bookingId])];
    }

    // ------------------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    private function requireOwnedBooking(array $owner, int $bookingId): array
    {
        $booking = $bookingId > 0 ? $this->repository->findOwnedBooking($bookingId, (int) ($owner['id'] ?? 0)) : null;
        if ($booking === null) {
            throw new NotFoundException($this->t('owner.bk_err_missing'));
        }
        return $booking;
    }

    private function eventAt(array $booking): DateTimeImmutable
    {
        return new DateTimeImmutable((string) $booking['event_date']);
    }

    /**
     * @return array<string, string|int>
     */
    private function params(array $booking): array
    {
        return [
            'id' => (int) $booking['id'],
            'venue' => $this->translator->localized($booking, 'venue_name'),
            'date' => substr((string) $booking['event_date'], 0, 16),
        ];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    private function fail(string $key): array
    {
        return ['ok' => false, 'message' => $this->t($key)];
    }

    private function t(string $key, array $params = []): string
    {
        return $this->translator->t($key, $params);
    }
}