<?php

declare(strict_types=1);

namespace App\Contracts;

interface VenueGatewayInterface
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function findAll(?string $status = null, ?string $search = null, ?int $minGuests = null): array;

    public function findById(int $id): ?array;

    public function updateModerationStatus(int $id, string $status, ?string $reason = null, ?int $moderatorId = null): bool;

    /**
     * @return array{total: int, pending: int, approved: int, rejected: int}
     */
    public function countByStatus(): array;
}
