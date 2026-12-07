<?php

declare(strict_types=1);

namespace App\Integration\Pdo;

use App\Contracts\BookingGatewayInterface;
use InvalidArgumentException;
use PDO;

final class PdoBookingGateway implements BookingGatewayInterface
{
    private string $table;
    private string $venuesTable;
    /** @var array<string, string> */
    private array $cols;

    /**
     * @param array{table?: string, venues_table?: string, columns?: array<string, string>} $mapping
     */
    public function __construct(private readonly PDO $pdo, array $mapping = [])
    {
        $this->table = $this->ident($mapping['table'] ?? 'bookings');
        $this->venuesTable = $this->ident($mapping['venues_table'] ?? 'venues');
        $defaults = [
            'id' => 'id',
            'user_id' => 'user_id',
            'venue_id' => 'venue_id',
            'venue_name_ru' => 'venue_name_ru',
            'venue_name_kg' => 'venue_name_kg',
            'hall_name' => 'hall_name',
            'event_date' => 'event_date',
            'guests_count' => 'guests_count',
            'total_price' => 'total_price',
            'status' => 'status',
            'notes' => 'notes',
            'cancellation_reason' => 'cancellation_reason',
            'cancelled_at' => 'cancelled_at',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
        ];
        $this->cols = [];
        foreach ($defaults as $alias => $defaultCol) {
            $this->cols[$alias] = $this->ident($mapping['columns'][$alias] ?? $defaultCol);
        }
    }

    public function findByUserId(int $userId, ?string $status = null): array
    {
        $select = $this->selectColumns('b');
        $sql = "SELECT {$select}
                FROM {$this->table} b
                LEFT JOIN {$this->venuesTable} v ON v.id = b.{$this->cols['venue_id']}
                WHERE b.{$this->cols['user_id']} = :user_id";
        $params = [':user_id' => $userId];

        if ($status !== null && $status !== '') {
            $sql .= " AND b.{$this->cols['status']} = :status";
            $params[':status'] = $status;
        }

        $sql .= " ORDER BY b.{$this->cols['event_date']} DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $select = $this->selectColumns('b');
        $stmt = $this->pdo->prepare(
            "SELECT {$select}
             FROM {$this->table} b
             LEFT JOIN {$this->venuesTable} v ON v.id = b.{$this->cols['venue_id']}
             WHERE b.{$this->cols['id']} = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findAll(?string $status = null): array
    {
        $select = $this->selectColumns('b');
        $sql = "SELECT {$select}
                FROM {$this->table} b
                LEFT JOIN {$this->venuesTable} v ON v.id = b.{$this->cols['venue_id']}";
        $params = [];

        if ($status !== null && $status !== '') {
            $sql .= " WHERE b.{$this->cols['status']} = :status";
            $params[':status'] = $status;
        }

        $sql .= " ORDER BY b.{$this->cols['id']} DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function cancel(int $id, string $reason, string $cancelledAt): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE {$this->table}
             SET {$this->cols['status']} = 'cancelled',
                 {$this->cols['cancellation_reason']} = :reason,
                 {$this->cols['cancelled_at']} = :cancelled_at,
                 {$this->cols['updated_at']} = :updated_at
             WHERE {$this->cols['id']} = :id"
        );
        $stmt->execute([
            ':reason' => $reason,
            ':cancelled_at' => $cancelledAt,
            ':updated_at' => $cancelledAt,
            ':id' => $id,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function updateStatus(int $id, string $status, ?string $note = null): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE {$this->table}
             SET {$this->cols['status']} = :status,
                 {$this->cols['notes']} = COALESCE(:note, {$this->cols['notes']}),
                 {$this->cols['updated_at']} = :updated_at
             WHERE {$this->cols['id']} = :id"
        );
        $stmt->execute([
            ':status' => $status,
            ':note' => $note,
            ':updated_at' => date('Y-m-d H:i:s'),
            ':id' => $id,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function countByUserId(int $userId): array
    {
        $statusCol = $this->cols['status'];
        $stmt = $this->pdo->prepare(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN {$statusCol} = 'pending' THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN {$statusCol} = 'confirmed' THEN 1 ELSE 0 END) AS confirmed,
                SUM(CASE WHEN {$statusCol} = 'completed' THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN {$statusCol} = 'cancelled' THEN 1 ELSE 0 END) AS cancelled,
                SUM(CASE WHEN {$statusCol} = 'rejected' THEN 1 ELSE 0 END) AS rejected
             FROM {$this->table}
             WHERE {$this->cols['user_id']} = :user_id"
        );
        $stmt->execute([':user_id' => $userId]);
        $row = $stmt->fetch() ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'pending' => (int) ($row['pending'] ?? 0),
            'confirmed' => (int) ($row['confirmed'] ?? 0),
            'completed' => (int) ($row['completed'] ?? 0),
            'cancelled' => (int) ($row['cancelled'] ?? 0),
            'rejected' => (int) ($row['rejected'] ?? 0),
        ];
    }

    private function selectColumns(string $prefix = 'b'): string
    {
        $parts = [];
        foreach ($this->cols as $alias => $col) {
            if ($alias === 'venue_name_ru') {
                $parts[] = "COALESCE({$prefix}.{$col}, v.name_ru) AS {$alias}";
                continue;
            }
            if ($alias === 'venue_name_kg') {
                $parts[] = "COALESCE({$prefix}.{$col}, v.name_kg) AS {$alias}";
                continue;
            }
            $parts[] = "{$prefix}.{$col} AS {$alias}";
        }
        return implode(', ', $parts);
    }

    private function ident(string $identifier): string
    {
        if (preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $identifier) !== 1) {
            throw new InvalidArgumentException('Invalid SQL identifier: ' . $identifier);
        }
        return $identifier;
    }
}
