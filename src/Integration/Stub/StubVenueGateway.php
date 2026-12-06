<?php

declare(strict_types=1);

namespace App\Integration\Stub;

use App\Contracts\VenueGatewayInterface;

final class StubVenueGateway implements VenueGatewayInterface
{
    public function __construct(private readonly StubStore $store)
    {
    }

    public function findAll(?string $status = null, ?string $search = null, ?int $minGuests = null): array
    {
        $venues = $this->store->read()['venues'];

        if ($status !== null && $status !== '') {
            $venues = array_values(array_filter(
                $venues,
                static fn(array $v): bool => ($v['status'] ?? '') === $status
            ));
        }

        if ($search !== null && trim($search) !== '') {
            $needle = mb_strtolower(trim($search), 'UTF-8');
            $venues = array_values(array_filter(
                $venues,
                static function (array $v) use ($needle): bool {
                    $haystack = mb_strtolower(
                        ($v['name_ru'] ?? '') . ' ' .
                        ($v['name_kg'] ?? '') . ' ' .
                        ($v['city'] ?? '') . ' ' .
                        ($v['district'] ?? '') . ' ' .
                        ($v['address'] ?? ''),
                        'UTF-8'
                    );
                    return str_contains($haystack, $needle);
                }
            ));
        }

        if ($minGuests !== null && $minGuests > 0) {
            $venues = array_values(array_filter(
                $venues,
                static fn(array $v): bool => (int) ($v['capacity_max'] ?? 0) >= $minGuests
            ));
        }

        usort($venues, static fn(array $a, array $b): int => (int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0));
        return $venues;
    }

    public function findById(int $id): ?array
    {
        foreach ($this->store->read()['venues'] as $venue) {
            if ((int) ($venue['id'] ?? 0) === $id) {
                return $venue;
            }
        }
        return null;
    }

    public function updateModerationStatus(int $id, string $status, ?string $reason = null, ?int $moderatorId = null): bool
    {
        $updated = false;
        $now = date('Y-m-d H:i:s');

        $this->store->update(static function (array $data) use ($id, $status, $reason, $moderatorId, $now, &$updated): array {
            foreach ($data['venues'] as &$venue) {
                if ((int) ($venue['id'] ?? 0) === $id) {
                    $venue['status'] = $status;
                    $venue['rejection_reason'] = $status === 'rejected' ? $reason : null;
                    $venue['moderated_by'] = $moderatorId;
                    $venue['moderated_at'] = $now;
                    $venue['updated_at'] = $now;
                    $updated = true;
                    break;
                }
            }
            unset($venue);
            return $data;
        });

        return $updated;
    }

    public function countByStatus(): array
    {
        $venues = $this->store->read()['venues'];
        $counts = ['total' => count($venues), 'pending' => 0, 'approved' => 0, 'rejected' => 0];

        foreach ($venues as $venue) {
            $status = (string) ($venue['status'] ?? '');
            if (isset($counts[$status])) {
                $counts[$status]++;
            }
        }

        return $counts;
    }
}
