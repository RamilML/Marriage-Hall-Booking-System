<?php

declare(strict_types=1);

namespace App\Contracts;

interface BookingGatewayInterface
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function findByUserId(int $userId, ?string $status = null): array;

    public function findById(int $id): ?array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findAll(?string $status = null): array;

    public function cancel(int $id, string $reason, string $cancelledAt): bool;

    public function updateStatus(int $id, string $status, ?string $note = null): bool;

    /**
     * @return array{total: int, pending: int, confirmed: int, completed: int, cancelled: int, rejected: int}
     */
    public function countByUserId(int $userId): array;
}
