<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Translator;
use App\Repositories\BookingRepository;
use App\Security\RateLimiter;
use App\Security\Sanitizer;
use DateTimeImmutable;
use PDOException;
use App\Core\Exceptions\ForbiddenException;
use App\Core\Exceptions\NotFoundException;

final class BookingService
{
    private const TIME_PATTERN = '/^([01]\d|2[0-3]):[0-5]\d$/';
    private const MAX_DAYS_AHEAD = 730;
    private const PENDING_HOURS = 48;

    public function __construct(
        private readonly BookingRepository $repository,
        private readonly NotificationService $notifications,
        private readonly RateLimiter $rateLimiter,
        private readonly Translator $translator,
    ) {
    }

    public function monthAvailability(int $venueId, int $year, int $month, ?DateTimeImmutable $now = null): array
    {
        $now ??= new DateTimeImmutable('now');
        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
            return [];
        }

        $first = DateTimeImmutable::createFromFormat('!Y-n-j', $year . '-' . $month . '-1');
        if ($first === false) {
            return [];
        }

        $last = $first->modify('last day of this month');
        $next = $first->modify('first day of next month');
        $today = $now->setTime(0, 0);

        $days = [];
        for ($d = $first; $d <= $last; $d = $d->modify('+1 day')) {
            $days[$d->format('Y-m-d')] = $d <= $today ? 'past' : 'free';
        }

        foreach ($this->repository->activeBookingDays($venueId, $first->format('Y-m-d'), $next->format('Y-m-d')) as $row) {
            $key = (string) $row['booked_day'];
            if (!isset($days[$key]) || $days[$key] === 'past') {
                continue;
            }
            if ($row['status'] === 'confirmed') {
                $days[$key] = 'busy';
            } elseif ($days[$key] !== 'busy') {
                $days[$key] = 'pending';
            }
        }

        foreach ($this->repository->blockedDays($venueId, $first->format('Y-m-d'), $next->format('Y-m-d')) as $key) {
            if (isset($days[$key]) && $days[$key] !== 'past') {
                $days[$key] = 'busy';
            }
        }

        return $days;
    }

    public function createBooking(array $user, int $venueId, array $input, string $ip, ?DateTimeImmutable $now = null): array
    {
        $now ??= new DateTimeImmutable('now');
        $userId = (int) ($user['id'] ?? 0);

        if (($user['role'] ?? '') !== 'client') {
            return $this->fail('venue_id', 'booking.err_role');
        }

        $rateKey = 'booking:' . $userId . ':' . $ip;
        if ($this->rateLimiter->tooManyAttempts($rateKey, 10, 600)) {
            return $this->fail('event_date', 'booking.err_rate');
        }

        $venue = $this->repository->findVenue($venueId);
        if ($venue === null || ($venue['status'] ?? '') !== 'approved') {
            return $this->fail('venue_id', 'booking.err_venue');
        }

        $errors = [];
        $dayRaw = Sanitizer::cleanString((string) ($input['event_date'] ?? ''));
        $timeRaw = Sanitizer::cleanString((string) ($input['event_time'] ?? ''));
        $notes = Sanitizer::cleanMultiline((string) ($input['notes'] ?? ''));
        $min = (int) $venue['capacity_min'];
        $max = (int) $venue['capacity_max'];

        $day = $this->parseDay($dayRaw);
        if ($day === null) {
            $errors['event_date'] = $this->t('booking.err_date_format');
        } else {
            $today = $now->setTime(0, 0);
            if ($day <= $today) {
                $errors['event_date'] = $this->t('booking.err_date_past');
            } elseif ($day > $today->modify('+' . self::MAX_DAYS_AHEAD . ' days')) {
                $errors['event_date'] = $this->t('booking.err_date_far');
            }
        }

        if (preg_match(self::TIME_PATTERN, $timeRaw) !== 1) {
            $errors['event_time'] = $this->t('booking.err_time');
        }

        $guests = filter_var($input['guests_count'] ?? '', FILTER_VALIDATE_INT);
        if ($guests === false || $guests < $min || $guests > $max) {
            $errors['guests_count'] = $this->t('booking.err_guests', ['min' => $min, 'max' => $max]);
        }

        if (mb_strlen($notes, 'UTF-8') > 500) {
            $errors['notes'] = $this->t('booking.err_notes');
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'message' => (string) reset($errors)];
        }

        $this->rateLimiter->hit($rateKey, 600);

        $dayKey = $day->format('Y-m-d');
        $total = round($guests * (float) $venue['price_per_person'], 2);
        $stamp = $now->format('Y-m-d H:i:s');

        $this->repository->begin();
        try {
            if ($this->repository->isDayBlocked($venueId, $dayKey)) {
                $this->repository->rollBack();
                return $this->fail('event_date', 'booking.err_blocked');
            }

            if ($this->repository->isDayTaken($venueId, $dayKey)) {
                $this->repository->rollBack();
                return $this->fail('event_date', 'booking.err_taken');
            }

            $bookingId = $this->repository->insert([
                'user_id' => $userId,
                'venue_id' => $venueId,
                'venue_name_ru' => $venue['name_ru'],
                'venue_name_kg' => $venue['name_kg'],
                'event_date' => $dayKey . ' ' . $timeRaw . ':00',
                'guests_count' => $guests,
                'total_price' => $total,
                'deposit_amount' => (float) $venue['deposit_amount'],
                'status' => 'pending',
                'notes' => $notes !== '' ? $notes : null,
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ]);

            $this->repository->commit();
        } catch (PDOException $e) {
            $this->repository->rollBack();
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return $this->fail('event_date', 'booking.err_taken');
            }
            throw $e;
        }

        $this->notifyParties($user, $venue, $bookingId, $dayKey . ' ' . $timeRaw, $guests);

        return [
            'ok' => true,
            'booking_id' => $bookingId,
            'message' => $this->t('booking.created', ['id' => $bookingId]),
        ];
    }
     public function payDeposit(array $user, int $bookingId, string $ip, ?DateTimeImmutable $now = null): array
    {
        $now ??= new DateTimeImmutable('now');
        $userId = (int) ($user['id'] ?? 0);

        $booking = $this->repository->findBookingForPayment($bookingId);
        if ($booking === null) {
            throw new NotFoundException($this->t('booking.dep_err_missing'));
        }
        if ((int) $booking['user_id'] !== $userId) {
            throw new ForbiddenException($this->t('booking.dep_err_forbidden'));
        }

        $rateKey = 'deposit:' . $userId . ':' . $ip;
        if ($this->rateLimiter->tooManyAttempts($rateKey, 10, 600)) {
            return $this->fail('deposit', 'booking.err_rate');
        }

        if (($booking['status'] ?? '') !== 'confirmed') {
            return $this->fail('deposit', 'booking.dep_err_status');
        }

        $amount = (float) $booking['deposit_amount'];
        if ($amount <= 0) {
            return $this->fail('deposit', 'booking.dep_err_none');
        }

        $this->rateLimiter->hit($rateKey, 600);

        $stamp = $now->format('Y-m-d H:i:s');
        $reference = 'DEMO-' . strtoupper(bin2hex(random_bytes(6)));

        $this->repository->begin();
        try {
            if ($this->repository->hasPaidDeposit($bookingId)) {
                $this->repository->rollBack();
                return $this->fail('deposit', 'booking.dep_err_paid');
            }

            $this->repository->insertPayment([
                'booking_id' => $bookingId,
                'user_id' => $userId,
                'amount' => $amount,
                'currency' => 'KGS',
                'payment_type' => 'deposit',
                'payment_method' => 'demo',
                'status' => 'paid',
                'transaction_ref' => $reference,
                'paid_at' => $stamp,
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ]);

            $this->repository->commit();
        } catch (PDOException $e) {
            $this->repository->rollBack();
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return $this->fail('deposit', 'booking.dep_err_paid');
            }
            throw $e;
        }

        $params = [
            'id' => $bookingId,
            'venue' => $this->translator->localized($booking, 'venue_name'),
            'amount' => number_format($amount, 0, '.', ' '),
            'ref' => $reference,
        ];

        $this->notifications->notify(
            $userId,
            'deposit_paid',
            $this->t('booking.dep_notify_client_title', $params),
            $this->t('booking.dep_notify_client_msg', $params),
            'booking',
            $bookingId,
            '/booking/deposit.php?id=' . $bookingId
        );

        $ownerId = (int) ($booking['owner_id'] ?? 0);
        if ($ownerId > 0 && $ownerId !== $userId) {
            $this->notifications->notify(
                $ownerId,
                'deposit_paid_owner',
                $this->t('booking.dep_notify_owner_title', $params),
                $this->t('booking.dep_notify_owner_msg', $params),
                'booking',
                $bookingId,
                '/client/notifications.php'
            );
        }

        return [
            'ok' => true,
            'reference' => $reference,
            'message' => $this->t('booking.dep_paid_ok', $params),
        ];
    }
    
    public function confirm(array $actor, int $bookingId, ?DateTimeImmutable $now = null): array
    {
        return $this->decide($actor, $bookingId, 'confirmed', null, $now);
    }

    public function reject(array $actor, int $bookingId, string $reason, ?DateTimeImmutable $now = null): array
    {
        return $this->decide($actor, $bookingId, 'rejected', $reason, $now);
    }

    private function decide(array $actor, int $bookingId, string $newStatus, ?string $reason, ?DateTimeImmutable $now): array
    {
        $now ??= new DateTimeImmutable('now');
        $actorId = (int) ($actor['id'] ?? 0);
        $role = (string) ($actor['role'] ?? '');

        if (!in_array($role, ['restaurant_owner', 'admin'], true)) {
            throw new ForbiddenException($this->t('booking.dec_err_forbidden'));
        }

        $booking = $this->repository->findBookingForDecision($bookingId);
        if ($booking === null) {
            throw new NotFoundException($this->t('booking.dep_err_missing'));
        }

        if ($role !== 'admin' && !$this->repository->isVenueOwner((int) $booking['venue_id'], $actorId)) {
            throw new ForbiddenException($this->t('booking.dec_err_forbidden'));
        }

        if (($booking['status'] ?? '') !== 'pending') {
            return $this->fail('status', 'booking.dec_err_status');
        }

        $cleanReason = null;
        if ($newStatus === 'rejected') {
            $cleanReason = Sanitizer::cleanMultiline((string) $reason);
            $length = mb_strlen($cleanReason, 'UTF-8');
            if ($length < 5 || $length > 500) {
                return $this->fail('reason', 'booking.dec_err_reason');
            }
        }

        if ($newStatus === 'confirmed') {
            try {
                $eventDate = new DateTimeImmutable((string) $booking['event_date']);
            } catch (\Throwable) {
                return $this->fail('status', 'booking.dec_err_past');
            }
            if ($eventDate <= $now) {
                return $this->fail('status', 'booking.dec_err_past');
            }
        }

        try {
            $updated = $this->repository->updateDecision($bookingId, $newStatus, $cleanReason, $now->format('Y-m-d H:i:s'));
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return $this->fail('status', 'booking.dec_err_taken');
            }
            throw $e;
        }

        if (!$updated) {
            return $this->fail('status', 'booking.dec_err_status');
        }

        $this->notifications->notifyBookingStatusChanged(
            (int) $booking['user_id'],
            $bookingId,
            'pending',
            $newStatus,
            $this->translator->localized($booking, 'venue_name'),
            $cleanReason
        );

        $key = $newStatus === 'confirmed' ? 'booking.dec_confirmed_ok' : 'booking.dec_rejected_ok';

        return [
            'ok' => true,
            'status' => $newStatus,
            'message' => $this->t($key, ['id' => $bookingId]),
        ];
    }

    public function expireStale(?DateTimeImmutable $now = null): int
    {
        $now ??= new DateTimeImmutable('now');
        $before = $now->modify('-' . self::PENDING_HOURS . ' hours')->format('Y-m-d H:i:s');
        $stamp = $now->format('Y-m-d H:i:s');
        $released = 0;

        foreach ($this->repository->findStalePending($before, $stamp) as $row) {
            $id = (int) $row['id'];
            if (!$this->repository->markExpired($id, $this->t('booking.expired_reason'), $stamp)) {
                continue;
            }
            $released++;

            $params = [
                'id' => $id,
                'venue' => $this->translator->localized($row, 'venue_name'),
                'date' => (string) $row['event_date'],
            ];
            $this->notifications->notify(
                (int) $row['user_id'],
                'booking_expired',
                $this->t('booking.expired_title', $params),
                $this->t('booking.expired_msg', $params),
                'booking',
                $id,
                '/booking/my_bookings.php?id=' . $id
            );
        }

        return $released;
    }

    private function notifyParties(array $user, array $venue, int $bookingId, string $when, int $guests): void
    {
        $userId = (int) $user['id'];
        $params = [
            'id' => $bookingId,
            'venue' => $this->translator->localized($venue, 'name'),
            'date' => $when,
            'guests' => $guests,
            'client' => (string) ($user['full_name'] ?? ''),
        ];

        $this->notifications->notify(
            $userId,
            'booking_created',
            $this->t('booking.notify_client_title', $params),
            $this->t('booking.notify_client_msg', $params),
            'booking',
            $bookingId,
            '/booking/my_bookings.php?id=' . $bookingId
        );

        $ownerId = (int) ($venue['owner_id'] ?? 0);
        if ($ownerId > 0 && $ownerId !== $userId) {
            $this->notifications->notify(
                $ownerId,
                'booking_new',
                $this->t('booking.notify_owner_title', $params),
                $this->t('booking.notify_owner_msg', $params),
                'booking',
                $bookingId,
                '/client/notifications.php'
            );
        }
    }

    private function parseDay(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            return null;
        }
        return $date;
    }

    private function fail(string $field, string $key, array $params = []): array
    {
        $message = $this->t($key, $params);
        return ['ok' => false, 'errors' => [$field => $message], 'message' => $message];
    }

    private function t(string $key, array $params = []): string
    {
        return $this->translator->t($key, $params);
    }
}