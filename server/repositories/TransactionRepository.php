<?php

declare(strict_types=1);

class TransactionRepository
{
    private PDO $pdo;
    private int $userId;

    public function __construct(PDO $pdo, int $userId = 1)
    {
        $this->pdo = $pdo;
        $this->userId = $userId;
    }

    public function all(array $filters = []): array
    {
        $conditions = ['user_id = :user_id'];
        $params = ['user_id' => $this->userId];

        if (!empty($filters['type'])) {
            $conditions[] = 'type = :type';
            $params['type'] = $filters['type'];
        }

        if (!empty($filters['category'])) {
            $conditions[] = 'category = :category';
            $params['category'] = $filters['category'];
        }

        $period = $filters['period'] ?? 'all';
        $month = $filters['month'] ?? date('Y-m');
        if ($period === 'current' || !empty($filters['month'])) {
            $conditions[] = 'transaction_date LIKE :month_prefix';
            $params['month_prefix'] = $month . '-%';
        }

        if (isset($filters['search']) && trim((string) $filters['search']) !== '') {
            $conditions[] = '(note LIKE :q1 OR category LIKE :q2 OR COALESCE(subcategory, "") LIKE :q3 OR COALESCE(payment_method, "") LIKE :q4 OR CAST(amount AS CHAR) LIKE :q5)';
            $like = '%' . trim((string) $filters['search']) . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
            $params['q5'] = $like;
        }

        $sql = 'SELECT id, user_id, type, amount, category, subcategory, payment_method, note, transaction_date, obligation_type, obligation_id, created_at, updated_at
                FROM transactions
                WHERE ' . implode(' AND ', $conditions) . '
                ORDER BY transaction_date DESC, id DESC';

        if (!empty($filters['limit']) && (int) $filters['limit'] > 0) {
            $sql .= ' LIMIT ' . (int) $filters['limit'];
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map([$this, 'format'], $stmt->fetchAll());
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, type, amount, category, subcategory, payment_method, note, transaction_date, obligation_type, obligation_id, created_at, updated_at
             FROM transactions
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

    public function create(array $data): array
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO transactions (user_id, type, amount, category, subcategory, payment_method, note, transaction_date, obligation_type, obligation_id)
             VALUES (:user_id, :type, :amount, :category, :subcategory, :payment_method, :note, :transaction_date, :obligation_type, :obligation_id)'
        );
        $stmt->execute([
            'user_id' => $this->userId,
            'type' => $data['type'],
            'amount' => $data['amount'],
            'category' => $data['category'],
            'subcategory' => $data['subcategory'] ?? null,
            'payment_method' => $data['payment_method'] ?? null,
            'note' => $data['note'] ?? null,
            'transaction_date' => $data['transaction_date'],
            'obligation_type' => $data['obligation_type'] ?? null,
            'obligation_id' => $data['obligation_id'] ?? null,
        ]);

        return $this->find((int) $this->pdo->lastInsertId());
    }

    public function update(int $id, array $data): ?array
    {
        $stmt = $this->pdo->prepare(
            'UPDATE transactions
             SET type = :type,
                 amount = :amount,
                 category = :category,
                 subcategory = :subcategory,
                 payment_method = :payment_method,
                 note = :note,
                 transaction_date = :transaction_date,
                 obligation_type = :obligation_type,
                 obligation_id = :obligation_id
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'type' => $data['type'],
            'amount' => $data['amount'],
            'category' => $data['category'],
            'subcategory' => $data['subcategory'] ?? null,
            'payment_method' => $data['payment_method'] ?? null,
            'note' => $data['note'] ?? null,
            'transaction_date' => $data['transaction_date'],
            'obligation_type' => $data['obligation_type'] ?? null,
            'obligation_id' => $data['obligation_id'] ?? null,
            'id' => $id,
            'user_id' => $this->userId,
        ]);

        return $this->find($id);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM transactions WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'id' => $id,
            'user_id' => $this->userId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function sumAllByType(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT type, COALESCE(SUM(amount), 0) AS total
             FROM transactions
             WHERE user_id = :user_id
             GROUP BY type'
        );
        $stmt->execute(['user_id' => $this->userId]);

        $totals = ['income' => 0, 'expense' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $totals[$row['type']] = (int) $row['total'];
        }

        return $totals;
    }

    public function sumMonthByType(string $month): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT type, COALESCE(SUM(amount), 0) AS total
             FROM transactions
             WHERE user_id = :user_id AND transaction_date LIKE :month_prefix
             GROUP BY type'
        );
        $stmt->execute([
            'user_id' => $this->userId,
            'month_prefix' => $month . '-%',
        ]);

        $totals = ['income' => 0, 'expense' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $totals[$row['type']] = (int) $row['total'];
        }

        return $totals;
    }

    public function sumWeeklyIncome(string $startDate, string $endDate): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(SUM(amount), 0) AS total
             FROM transactions
             WHERE user_id = :user_id
               AND type = "income"
               AND transaction_date >= :start_date
               AND transaction_date < :end_date'
        );
        $stmt->execute([
            'user_id' => $this->userId,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function getUnpaidInstallmentTotal(string $month): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(SUM(i.amount), 0) AS total
             FROM installments i
             WHERE i.user_id = :user_id
               AND i.remaining_months > 0
               AND NOT EXISTS (
                   SELECT 1 FROM transactions t
                   WHERE t.user_id = i.user_id
                     AND t.obligation_type = "installment"
                     AND t.obligation_id = i.id
                     AND t.type = "expense"
                     AND t.transaction_date LIKE :month_prefix
               )'
        );
        $stmt->execute([
            'user_id' => $this->userId,
            'month_prefix' => $month . '-%',
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function getUnpaidFixedTotal(string $month): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(SUM(f.amount), 0) AS total
             FROM fixed_expenses f
             WHERE f.user_id = :user_id
               AND f.is_active = 1
               AND NOT EXISTS (
                   SELECT 1 FROM transactions t
                   WHERE t.user_id = f.user_id
                     AND t.obligation_type = "fixed"
                     AND t.obligation_id = f.id
                     AND t.type = "expense"
                     AND t.transaction_date LIKE :month_prefix
               )'
        );
        $stmt->execute([
            'user_id' => $this->userId,
            'month_prefix' => $month . '-%',
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function getCategoryBreakdown(string $type, string $month): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT category, COALESCE(SUM(amount), 0) AS total
             FROM transactions
             WHERE user_id = :user_id
               AND type = :type
               AND transaction_date LIKE :month_prefix
             GROUP BY category
             ORDER BY total DESC, category ASC'
        );
        $stmt->execute([
            'user_id' => $this->userId,
            'type' => $type,
            'month_prefix' => $month . '-%',
        ]);

        return array_map(static function (array $row): array {
            return [
                'category' => (string) $row['category'],
                'total' => (int) $row['total'],
            ];
        }, $stmt->fetchAll());
    }

    private function format(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'user_id' => (int) $row['user_id'],
            'type' => (string) $row['type'],
            'amount' => (int) $row['amount'],
            'category' => (string) $row['category'],
            'subcategory' => $row['subcategory'] !== null ? (string) $row['subcategory'] : null,
            'payment_method' => $row['payment_method'] !== null ? (string) $row['payment_method'] : null,
            'note' => $row['note'] !== null ? (string) $row['note'] : null,
            'transaction_date' => (string) $row['transaction_date'],
            'obligation_type' => $row['obligation_type'] !== null ? (string) $row['obligation_type'] : null,
            'obligation_id' => $row['obligation_id'] !== null ? (int) $row['obligation_id'] : null,
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
        ];
    }
}
