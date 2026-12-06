<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class AdminLogRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function create(array $data): int
    {
        $details = $data['details'] ?? null;
        if (is_array($details)) {
            $details = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO admin_logs (admin_id, action, target_type, target_id, details, ip_address, user_agent, created_at)
             VALUES (:admin_id, :action, :target_type, :target_id, :details, :ip_address, :user_agent, :created_at)'
        );
        $stmt->execute([
            ':admin_id' => (int) $data['admin_id'],
            ':action' => $data['action'],
            ':target_type' => $data['target_type'],
            ':target_id' => isset($data['target_id']) ? (int) $data['target_id'] : null,
            ':details' => $details,
            ':ip_address' => $data['ip_address'] ?? null,
            ':user_agent' => $data['user_agent'] ?? null,
            ':created_at' => $data['created_at'] ?? date('Y-m-d H:i:s'),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int}
     */
    public function findFiltered(?string $action = null, ?string $targetType = null, ?int $adminId = null, int $page = 1, int $perPage = 30): array
    {
        $where = [];
        $params = [];

        if ($action !== null && $action !== '') {
            $where[] = 'l.action = :action';
            $params[':action'] = $action;
        }

        if ($targetType !== null && $targetType !== '') {
            $where[] = 'l.target_type = :target_type';
            $params[':target_type'] = $targetType;
        }

        if ($adminId !== null && $adminId > 0) {
            $where[] = 'l.admin_id = :admin_id';
            $params[':admin_id'] = $adminId;
        }

        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM admin_logs l {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT l.*, u.full_name AS admin_name, u.email AS admin_email
                FROM admin_logs l
                INNER JOIN users u ON u.id = l.admin_id
                {$whereSql}
                ORDER BY l.created_at DESC, l.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findRecent(int $limit = 10): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT l.*, u.full_name AS admin_name
             FROM admin_logs l
             INNER JOIN users u ON u.id = l.admin_id
             ORDER BY l.created_at DESC, l.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', max(1, min(50, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, string>
     */
    public function getDistinctActions(): array
    {
        $rows = $this->pdo->query('SELECT DISTINCT action FROM admin_logs ORDER BY action ASC')->fetchAll();
        return array_map(static fn(array $r): string => (string) $r['action'], $rows);
    }
}
