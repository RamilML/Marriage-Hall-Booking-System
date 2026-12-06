<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class NotificationRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM notifications WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findByUser(int $userId, bool $unreadOnly = false, int $limit = 50): array
    {
        $sql = 'SELECT * FROM notifications WHERE user_id = :user_id';
        if ($unreadOnly) {
            $sql .= ' AND is_read = 0';
        }
        $sql .= ' ORDER BY is_read ASC, created_at DESC, id DESC LIMIT :limit';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, min(200, $limit)), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function countUnread(int $userId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0');
        $stmt->execute([':user_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO notifications (user_id, type, title, message, related_entity_type, related_entity_id, action_url, is_read, read_at, created_at)
             VALUES (:user_id, :type, :title, :message, :related_entity_type, :related_entity_id, :action_url, :is_read, :read_at, :created_at)'
        );
        $stmt->execute([
            ':user_id' => (int) $data['user_id'],
            ':type' => $data['type'],
            ':title' => $data['title'],
            ':message' => $data['message'],
            ':related_entity_type' => $data['related_entity_type'] ?? null,
            ':related_entity_id' => isset($data['related_entity_id']) ? (int) $data['related_entity_id'] : null,
            ':action_url' => $data['action_url'] ?? null,
            ':is_read' => (int) ($data['is_read'] ?? 0),
            ':read_at' => $data['read_at'] ?? null,
            ':created_at' => $data['created_at'] ?? date('Y-m-d H:i:s'),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function markAsRead(int $id, int $userId, string $readAt): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE notifications
             SET is_read = 1, read_at = :read_at
             WHERE id = :id AND user_id = :user_id AND is_read = 0'
        );
        $stmt->execute([
            ':read_at' => $readAt,
            ':id' => $id,
            ':user_id' => $userId,
        ]);
    }

    public function markAllAsRead(int $userId, string $readAt): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE notifications
             SET is_read = 1, read_at = :read_at
             WHERE user_id = :user_id AND is_read = 0'
        );
        $stmt->execute([
            ':read_at' => $readAt,
            ':user_id' => $userId,
        ]);
    }

    public function delete(int $id, int $userId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM notifications WHERE id = :id AND user_id = :user_id');
        $stmt->execute([
            ':id' => $id,
            ':user_id' => $userId,
        ]);
    }

    public function countAll(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM notifications')->fetchColumn();
    }
}
