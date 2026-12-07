<?php

declare(strict_types=1);

namespace App\Integration\Pdo;

use App\Contracts\VenueGatewayInterface;
use InvalidArgumentException;
use PDO;

final class PdoVenueGateway implements VenueGatewayInterface
{
    private string $table;
    private string $ownersTable;
    /** @var array<string, string> */
    private array $cols;

    /**
     * @param array{table?: string, owners_table?: string, columns?: array<string, string>} $mapping
     */
    public function __construct(private readonly PDO $pdo, array $mapping = [])
    {
        $this->table = $this->ident($mapping['table'] ?? 'venues');
        $this->ownersTable = $this->ident($mapping['owners_table'] ?? 'venue_owners');
        $defaults = [
            'id' => 'id',
            'owner_id' => 'owner_id',
            'name_ru' => 'name_ru',
            'name_kg' => 'name_kg',
            'description_ru' => 'description_ru',
            'description_kg' => 'description_kg',
            'city' => 'city',
            'district' => 'district',
            'address' => 'address',
            'capacity_min' => 'capacity_min',
            'capacity_max' => 'capacity_max',
            'price_per_person' => 'price_per_person',
            'status' => 'status',
            'rejection_reason' => 'rejection_reason',
            'moderated_by' => 'moderated_by',
            'moderated_at' => 'moderated_at',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
        ];
        $this->cols = [];
        foreach ($defaults as $alias => $defaultCol) {
            $this->cols[$alias] = $this->ident($mapping['columns'][$alias] ?? $defaultCol);
        }
    }

    public function findAll(?string $status = null, ?string $search = null, ?int $minGuests = null): array
    {
        $select = $this->selectColumns('v');
        $where = [];
        $params = [];

        if ($status !== null && $status !== '') {
            $where[] = "v.{$this->cols['status']} = :status";
            $params[':status'] = $status;
        }

        if ($search !== null && trim($search) !== '') {
            $needle = '%' . mb_strtolower(trim($search), 'UTF-8') . '%';
            $where[] = "(LOWER(v.{$this->cols['name_ru']}) LIKE :q1 OR LOWER(v.{$this->cols['name_kg']}) LIKE :q2 OR LOWER(v.{$this->cols['city']}) LIKE :q3 OR LOWER(COALESCE(v.{$this->cols['district']}, '')) LIKE :q4 OR LOWER(v.{$this->cols['address']}) LIKE :q5)";
            $params[':q1'] = $needle;
            $params[':q2'] = $needle;
            $params[':q3'] = $needle;
            $params[':q4'] = $needle;
            $params[':q5'] = $needle;
        }

        if ($minGuests !== null && $minGuests > 0) {
            $where[] = "v.{$this->cols['capacity_max']} >= :min_guests";
            $params[':min_guests'] = $minGuests;
        }

        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);
        $sql = "SELECT {$select},
                       COALESCE(
                           (SELECT vo.user_id FROM {$this->ownersTable} vo WHERE vo.venue_id = v.{$this->cols['id']} ORDER BY vo.is_primary DESC, vo.id ASC LIMIT 1),
                           v.{$this->cols['owner_id']}
                       ) AS owner_id
                FROM {$this->table} v
                {$whereSql}
                ORDER BY v.{$this->cols['id']} ASC";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $select = $this->selectColumns('v');
        $stmt = $this->pdo->prepare(
            "SELECT {$select},
                    COALESCE(
                        (SELECT vo.user_id FROM {$this->ownersTable} vo WHERE vo.venue_id = v.{$this->cols['id']} ORDER BY vo.is_primary DESC, vo.id ASC LIMIT 1),
                        v.{$this->cols['owner_id']}
                    ) AS owner_id
             FROM {$this->table} v
             WHERE v.{$this->cols['id']} = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function updateModerationStatus(int $id, string $status, ?string $reason = null, ?int $moderatorId = null): bool
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            "UPDATE {$this->table}
             SET {$this->cols['status']} = :status,
                 {$this->cols['rejection_reason']} = :reason,
                 {$this->cols['moderated_by']} = :moderated_by,
                 {$this->cols['moderated_at']} = :moderated_at,
                 {$this->cols['updated_at']} = :updated_at
             WHERE {$this->cols['id']} = :id"
        );
        $stmt->execute([
            ':status' => $status,
            ':reason' => $status === 'rejected' ? $reason : null,
            ':moderated_by' => $moderatorId,
            ':moderated_at' => $now,
            ':updated_at' => $now,
            ':id' => $id,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function countByStatus(): array
    {
        $statusCol = $this->cols['status'];
        $row = $this->pdo->query(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN {$statusCol} = 'pending' THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN {$statusCol} = 'approved' THEN 1 ELSE 0 END) AS approved,
                SUM(CASE WHEN {$statusCol} = 'rejected' THEN 1 ELSE 0 END) AS rejected
             FROM {$this->table}"
        )->fetch();

        return [
            'total' => (int) ($row['total'] ?? 0),
            'pending' => (int) ($row['pending'] ?? 0),
            'approved' => (int) ($row['approved'] ?? 0),
            'rejected' => (int) ($row['rejected'] ?? 0),
        ];
    }

    private function selectColumns(string $prefix): string
    {
        $parts = [];
        foreach ($this->cols as $alias => $col) {
            if ($alias === 'owner_id') {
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
