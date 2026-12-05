<?php

declare(strict_types=1);

class FixedExpenseRepository
{
    private PDO $pdo;
    private int $userId;

    public function __construct(PDO $pdo, int $userId = 1)
    {
        $this->pdo = $pdo;
        $this->userId = $userId;
    }

    public function all(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, amount, is_active, created_at, updated_at
             FROM fixed_expenses
             WHERE user_id = :user_id
             ORDER BY id ASC'
        );
        $stmt->execute(['user_id' => $this->userId]);

        return array_map([$this, 'format'], $stmt->fetchAll());
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, amount, is_active, created_at, updated_at
             FROM fixed_expenses
             WHERE id = :id AND user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'user_id' => $this->userId]);
        $row = $stmt->fetch();

        return $row === false ? null : $this->format($row);
    }

    public function create(string $name, int $amount): array
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO fixed_expenses (user_id, name, amount, is_active)
             VALUES (:user_id, :name, :amount, 1)'
        );
        $stmt->execute([
            'user_id' => $this->userId,
            'name' => $name,
            'amount' => $amount,
        ]);

        return $this->find((int) $this->pdo->lastInsertId());
    }

    public function update(int $id, string $name, int $amount, bool $isActive = true): ?array
    {
        $stmt = $this->pdo->prepare(
            'UPDATE fixed_expenses
             SET name = :name, amount = :amount, is_active = :is_active
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'name' => $name,
            'amount' => $amount,
            'is_active' => $isActive ? 1 : 0,
            'id' => $id,
            'user_id' => $this->userId,
        ]);

        return $this->find($id);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM fixed_expenses WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute(['id' => $id, 'user_id' => $this->userId]);

        return $stmt->rowCount() > 0;
    }

    private function format(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'amount' => (int) $row['amount'],
            'is_active' => (bool) $row['is_active'],
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
        ];
    }
}
