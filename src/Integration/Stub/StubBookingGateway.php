<?php

declare(strict_types=1);

namespace App\Integration\Stub;

use App\Contracts\BookingGatewayInterface;

final class StubBookingGateway implements BookingGatewayInterface
{
    public function __construct(private readonly StubStore $store)
    {
    }

    public function findByUserId(int $userId, ?string $status = null): array
    {
        $bookings = array_values(array_filter(
            $this->store->read()['bookings'],
            static function (array $b) use ($userId, $status): bool {
                if ((int) ($b['user_id'] ?? 0) !== $userId) {
                    return false;
                }
                if ($status !== null && $status !== '' && ($b['status'] ?? '') !== $status) {
                    return false;
                }
                return true;
            }
        ));

        usort($bookings, static fn(array $a, array $b): int => strcmp((string) ($b['event_date'] ?? ''), (string) ($a['event_date'] ?? '')));
        return $bookings;
    }

    public function findById(int $id): ?array
    {
        foreach ($this->store->read()['bookings'] as $booking) {
            if ((int) ($booking['id'] ?? 0) === $id) {
                return $booking;
            }
        }
        return null;
    }

    public function findAll(?string $status = null): array
    {
        $bookings = $this->store->read()['bookings'];
        if ($status !== null && $status !== '') {
            $bookings = array_values(array_filter(
                $bookings,
                static fn(array $b): bool => ($b['status'] ?? '') === $status
            ));
        }

        usort($bookings, static fn(array $a, array $b): int => (int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0));
        return $bookings;
    }

    public function cancel(int $id, string $reason, string $cancelledAt): bool
    {
        $updated = false;
        $this->store->update(static function (array $data) use ($id, $reason, $cancelledAt, &$updated): array {
            foreach ($data['bookings'] as &$booking) {
                if ((int) ($booking['id'] ?? 0) === $id) {
                    $booking['status'] = 'cancelled';
                    $booking['cancellation_reason'] = $reason;
                    $booking['cancelled_at'] = $cancelledAt;
                    $booking['updated_at'] = $cancelledAt;
                    $updated = true;
                    break;
                }
            }
            unset($booking);
            return $data;
        });

        return $updated;
    }

    public function updateStatus(int $id, string $status, ?string $note = null): bool
    {
        $updated = false;
        $now = date('Y-m-d H:i:s');
        $this->store->update(static function (array $data) use ($id, $status, $note, $now, &$updated): array {
            foreach ($data['bookings'] as &$booking) {
                if ((int) ($booking['id'] ?? 0) === $id) {
                    $booking['status'] = $status;
                    $booking['updated_at'] = $now;
                    if ($status === 'cancelled') {
                        $booking['cancellation_reason'] = $note ?? $booking['cancellation_reason'];
                        $booking['cancelled_at'] = $now;
                    } elseif ($note !== null && $note !== '') {
                        $booking['notes'] = $note;
                    }
                    $updated = true;
                    break;
                }
            }
            unset($booking);
            return $data;
        });

        return $updated;
    }

    public function countByUserId(int $userId): array
    {
        $counts = [
            'total' => 0,
            'pending' => 0,
            'confirmed' => 0,
            'completed' => 0,
            'cancelled' => 0,
            'rejected' => 0,
        ];

        foreach ($this->findByUserId($userId) as $booking) {
            $counts['total']++;
            $status = (string) ($booking['status'] ?? '');
            if (isset($counts[$status])) {
                $counts[$status]++;
            }
        }

        return $counts;
    }
}
