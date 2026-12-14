<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class UserRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findByEmail(string $email): ?array
    {
        $normalized = mb_strtolower(trim($email), 'UTF-8');
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE LOWER(email) = :email LIMIT 1');
        $stmt->execute([':email' => $normalized]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function create(array $data): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (full_name, email, phone, password_hash, role, status, blocked_reason, email_verified_at, created_at, updated_at)
             VALUES (:full_name, :email, :phone, :password_hash, :role, :status, :blocked_reason, :email_verified_at, :created_at, :updated_at)'
        );
        $stmt->execute([
            ':full_name' => $data['full_name'],
            ':email' => mb_strtolower(trim((string) $data['email']), 'UTF-8'),
            ':phone' => $data['phone'] ?? null,
            ':password_hash' => $data['password_hash'],
            ':role' => $data['role'] ?? 'client',
            ':status' => $data['status'] ?? 'active',
            ':blocked_reason' => $data['blocked_reason'] ?? null,
            ':email_verified_at' => $data['email_verified_at'] ?? null,
            ':created_at' => $data['created_at'] ?? $now,
            ':updated_at' => $data['updated_at'] ?? $now,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateProfile(int $id, string $fullName, string $email, ?string $phone): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET full_name = :full_name,
                 email = :email,
                 phone = :phone,
                 updated_at = :updated_at
             WHERE id = :id'
        );
        $stmt->execute([
            ':full_name' => $fullName,
            ':email' => mb_strtolower(trim($email), 'UTF-8'),
            ':phone' => $phone !== '' ? $phone : null,
            ':updated_at' => date('Y-m-d H:i:s'),
            ':id' => $id,
        ]);
    }

    public function updatePassword(int $id, string $passwordHash): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET password_hash = :password_hash, updated_at = :updated_at WHERE id = :id'
        );
        $stmt->execute([
            ':password_hash' => $passwordHash,
            ':updated_at' => date('Y-m-d H:i:s'),
            ':id' => $id,
        ]);
    }

    public function markEmailVerified(int $id): void
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            'UPDATE users SET email_verified_at = :verified_at, updated_at = :updated_at WHERE id = :id'
        );
        $stmt->execute([
            ':verified_at' => $now,
            ':updated_at' => $now,
            ':id' => $id,
        ]);
    }

    public function clearEmailVerification(int $id): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET email_verified_at = NULL, updated_at = :updated_at WHERE id = :id'
        );
        $stmt->execute([
            ':updated_at' => date('Y-m-d H:i:s'),
            ':id' => $id,
        ]);
    }

    public function updateLastLogin(int $id): void
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            'UPDATE users SET last_login_at = :last_login_at, updated_at = :updated_at WHERE id = :id'
        );
        $stmt->execute([
            ':last_login_at' => $now,
            ':updated_at' => $now,
            ':id' => $id,
        ]);
    }

    public function updateRole(int $id, string $role): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET role = :role, updated_at = :updated_at WHERE id = :id'
        );
        $stmt->execute([
            ':role' => $role,
            ':updated_at' => date('Y-m-d H:i:s'),
            ':id' => $id,
        ]);
    }

    public function updateStatus(int $id, string $status, ?string $blockedReason): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET status = :status,
                 blocked_reason = :blocked_reason,
                 updated_at = :updated_at
             WHERE id = :id'
        );
        $stmt->execute([
            ':status' => $status,
            ':blocked_reason' => $blockedReason,
            ':updated_at' => date('Y-m-d H:i:s'),
            ':id' => $id,
        ]);
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int}
     */
    public function searchPaginated(?string $q = null, ?string $role = null, ?string $status = null, int $page = 1, int $perPage = 20): array
    {
        $where = [];
        $params = [];

        if ($q !== null && trim($q) !== '') {
            $needle = '%' . mb_strtolower(trim($q), 'UTF-8') . '%';
            $where[] = '(LOWER(full_name) LIKE :q1 OR LOWER(email) LIKE :q2 OR LOWER(COALESCE(phone, \'\')) LIKE :q3)';
            $params[':q1'] = $needle;
            $params[':q2'] = $needle;
            $params[':q3'] = $needle;
        }

        if ($role !== null && $role !== '') {
            $where[] = 'role = :role';
            $params[':role'] = $role;
        }

        if ($status !== null && $status !== '') {
            $where[] = 'status = :status';
            $params[':status'] = $status;
        }

        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM users {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT * FROM users {$whereSql} ORDER BY id DESC LIMIT :limit OFFSET :offset";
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
     * @return array{total: int, active: int, blocked: int, clients: int, owners: int, admins: int}
     */
    public function countByStatusAndRole(): array
    {
        $row = $this->pdo->query(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active,
                SUM(CASE WHEN status = 'blocked' THEN 1 ELSE 0 END) AS blocked,
                SUM(CASE WHEN role = 'client' THEN 1 ELSE 0 END) AS clients,
                SUM(CASE WHEN role = 'restaurant_owner' THEN 1 ELSE 0 END) AS owners,
                SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) AS admins
             FROM users"
        )->fetch();

        return [
            'total' => (int) ($row['total'] ?? 0),
            'active' => (int) ($row['active'] ?? 0),
            'blocked' => (int) ($row['blocked'] ?? 0),
            'clients' => (int) ($row['clients'] ?? 0),
            'owners' => (int) ($row['owners'] ?? 0),
            'admins' => (int) ($row['admins'] ?? 0),
        ];
    }

    public function countActiveAdmins(): int
    {
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active'");
        return (int) $stmt->fetchColumn();
    }
}
