<?php

declare(strict_types=1);

class InstallmentRepository
{
    private PDO $pdo;
    private int $userId;

    public function __construct(PDO $pdo, int $userId = 1)
    {
        $this->pdo = $pdo;
        $this->userId = $userId;
    }

    public function all(?string $month = null): array
    {
        $targetMonth = $month ?? date('Y-m');

        $stmt = $this->pdo->prepare(
            'SELECT i.id, i.name, i.amount, i.remaining_months, i.due_date, i.created_at, i.updated_at,
                    EXISTS(
                        SELECT 1
                        FROM transactions t
                        WHERE t.user_id = i.user_id
                          AND t.type = "expense"
                          AND t.obligation_type = "installment"
                          AND t.obligation_id = i.id
                          AND t.transaction_date LIKE :month_prefix
                    ) AS is_paid_this_month
             FROM installments i
             WHERE i.user_id = :user_id
             ORDER BY i.remaining_months DESC, i.due_date ASC, i.id ASC'
        );
        $stmt->execute([
            'month_prefix' => $targetMonth . '%',
            'user_id' => $this->userId,
        ]);

        return array_map([$this, 'format'], $stmt->fetchAll());
    }

    public function find(int $id, ?string $month = null): ?array
    {
        $targetMonth = $month ?? date('Y-m');

        $stmt = $this->pdo->prepare(
            'SELECT i.id, i.name, i.amount, i.remaining_months, i.due_date, i.created_at, i.updated_at,
                    EXISTS(
                        SELECT 1
                        FROM transactions t
                        WHERE t.user_id = i.user_id
                          AND t.type = "expense"
                          AND t.obligation_type = "installment"
                          AND t.obligation_id = i.id
                          AND t.transaction_date LIKE :month_prefix
                    ) AS is_paid_this_month
             FROM installments i
             WHERE i.id = :id AND i.user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute([
            'month_prefix' => $targetMonth . '%',
            'id' => $id,
            'user_id' => $this->userId,
        ]);

        $row = $stmt->fetch();
        return $row === false ? null : $this->format($row);
    }

    public function isPaidInMonth(int $id, string $month): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1
             FROM transactions
             WHERE user_id = :user_id
               AND type = "expense"
               AND obligation_type = "installment"
               AND obligation_id = :id
               AND transaction_date LIKE :month_prefix
             LIMIT 1'
        );
        $stmt->execute([
            'user_id' => $this->userId,
            'id' => $id,
            'month_prefix' => $month . '%',
        ]);

        return $stmt->fetchColumn() !== false;
    }

    public function create(string $name, int $amount, int $remainingMonths, string $dueDate): array
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO installments (user_id, name, amount, remaining_months, due_date)
             VALUES (:user_id, :name, :amount, :remaining_months, :due_date)'
        );
        $stmt->execute([
            'user_id' => $this->userId,
            'name' => $name,
            'amount' => $amount,
            'remaining_months' => $remainingMonths,
            'due_date' => $dueDate,
        ]);

        return $this->find((int) $this->pdo->lastInsertId());
    }

    public function update(int $id, string $name, int $amount, int $remainingMonths, string $dueDate): ?array
    {
        $stmt = $this->pdo->prepare(
            'UPDATE installments
             SET name = :name,
                 amount = :amount,
                 remaining_months = :remaining_months,
                 due_date = :due_date
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'name' => $name,
            'amount' => $amount,
            'remaining_months' => $remainingMonths,
            'due_date' => $dueDate,
            'id' => $id,
            'user_id' => $this->userId,
        ]);

        return $this->find($id);
    }

    public function recordPayment(int $id, string $nextDueDate): ?array
    {
        $stmt = $this->pdo->prepare(
            'UPDATE installments
             SET remaining_months = GREATEST(0, remaining_months - 1),
                 due_date = :due_date
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'due_date' => $nextDueDate,
            'id' => $id,
            'user_id' => $this->userId,
        ]);

        return $this->find($id);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM installments WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'id' => $id,
            'user_id' => $this->userId,
        ]);

        return $stmt->rowCount() > 0;
    }

    private function format(array $row): array
    {
        $amount = (int) $row['amount'];
        $remainingMonths = (int) $row['remaining_months'];

        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'amount' => $amount,
            'remaining_months' => $remainingMonths,
            'months' => $remainingMonths,
            'total_remaining' => $amount * $remainingMonths,
            'due_date' => (string) $row['due_date'],
            'due' => (string) $row['due_date'],
            'is_paid_this_month' => (bool) ($row['is_paid_this_month'] ?? false),
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
        ];
    }
}
