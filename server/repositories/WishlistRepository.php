<?php

declare(strict_types=1);

class WishlistRepository
{
    private PDO $pdo;
    private int $userId;

    public function __construct(PDO $pdo, int $userId = 1)
    {
        $this->pdo = $pdo;
        $this->userId = $userId;
    }

    public function all(?string $priority = null, ?string $status = null): array
    {
        $conditions = ['user_id = :user_id'];
        $params = ['user_id' => $this->userId];

        if ($priority !== null) {
            $conditions[] = 'priority = :priority';
            $params['priority'] = $priority;
        }

        if ($status !== null) {
            $conditions[] = 'status = :status';
            $params['status'] = $status;
        }

        $sql = 'SELECT id, name, amount, priority, emoji, status, created_at, updated_at
                FROM wishlists
                WHERE ' . implode(' AND ', $conditions) . '
                ORDER BY FIELD(status, "Wishlist", "Purchased"), FIELD(priority, "High", "Medium", "Low"), id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map([$this, 'format'], $stmt->fetchAll());
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, amount, priority, emoji, status, created_at, updated_at
             FROM wishlists
             WHERE id = :id AND user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute([
            'id' => $id,
            'user_id' => $this->userId,
        ]);

        $row = $stmt->fetch();
        return $row === false ? null : $this->format($row);
    }

    public function create(string $name, int $amount, string $priority, string $emoji, string $status): array
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO wishlists (user_id, name, amount, priority, emoji, status)
             VALUES (:user_id, :name, :amount, :priority, :emoji, :status)'
        );
        $stmt->execute([
            'user_id' => $this->userId,
            'name' => $name,
            'amount' => $amount,
            'priority' => $priority,
            'emoji' => $emoji,
            'status' => $status,
        ]);

        return $this->find((int) $this->pdo->lastInsertId());
    }

    public function update(int $id, string $name, int $amount, string $priority, string $emoji, string $status): ?array
    {
        $stmt = $this->pdo->prepare(
            'UPDATE wishlists
             SET name = :name,
                 amount = :amount,
                 priority = :priority,
                 emoji = :emoji,
                 status = :status
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'name' => $name,
            'amount' => $amount,
            'priority' => $priority,
            'emoji' => $emoji,
            'status' => $status,
            'id' => $id,
            'user_id' => $this->userId,
        ]);

        return $this->find($id);
    }

    public function markPurchased(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'UPDATE wishlists
             SET status = "Purchased"
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'id' => $id,
            'user_id' => $this->userId,
        ]);

        return $this->find($id);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM wishlists WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'id' => $id,
            'user_id' => $this->userId,
        ]);

        return $stmt->rowCount() > 0;
    }

    private function format(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'amount' => (int) $row['amount'],
            'priority' => (string) $row['priority'],
            'emoji' => (string) $row['emoji'],
            'status' => (string) $row['status'],
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
        ];
    }
}
