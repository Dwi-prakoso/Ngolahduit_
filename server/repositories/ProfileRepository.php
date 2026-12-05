<?php

declare(strict_types=1);

class ProfileRepository
{
    private PDO $pdo;
    private int $userId;

    public function __construct(PDO $pdo, int $userId = 1)
    {
        $this->pdo = $pdo;
        $this->userId = $userId;
    }

    public function find(): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM user_profiles WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $this->userId]);
        $row = $stmt->fetch();

        if ($row !== false) {
            return $this->format($row);
        }

        $insert = $this->pdo->prepare(
            'INSERT INTO user_profiles (id, name, status, goal, opening_balance, monthly_target, weekly_target, safe_percentage, warning_threshold, onboarding_completed)
             VALUES (:id, "", "Mahasiswa + Freelance", "", 0, 0, 0, 10, 300000, 0)'
        );
        $insert->execute(['id' => $this->userId]);

        return $this->find();
    }

    public function saveOnboarding(array $profile, array $fixedItems, array $installments): array
    {
        $this->find();
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                'UPDATE user_profiles
                 SET name = :name,
                     status = :status,
                     goal = :goal,
                     opening_balance = :opening_balance,
                     monthly_target = :monthly_target,
                     weekly_target = :weekly_target,
                     safe_percentage = :safe_percentage,
                     onboarding_completed = 1
                 WHERE id = :id'
            );
            $stmt->execute([
                'name' => $profile['name'],
                'status' => $profile['status'],
                'goal' => $profile['goal'],
                'opening_balance' => $profile['opening_balance'],
                'monthly_target' => $profile['monthly_target'],
                'weekly_target' => $profile['weekly_target'],
                'safe_percentage' => $profile['safe_percentage'],
                'id' => $this->userId,
            ]);

            $this->pdo->prepare('DELETE FROM fixed_expenses WHERE user_id = :user_id')
                ->execute(['user_id' => $this->userId]);
            $this->pdo->prepare('DELETE FROM installments WHERE user_id = :user_id')
                ->execute(['user_id' => $this->userId]);

            if ($fixedItems !== []) {
                $fixedStmt = $this->pdo->prepare(
                    'INSERT INTO fixed_expenses (user_id, name, amount, is_active) VALUES (:user_id, :name, :amount, 1)'
                );
                foreach ($fixedItems as $item) {
                    $fixedStmt->execute([
                        'user_id' => $this->userId,
                        'name' => $item['name'],
                        'amount' => $item['amount'],
                    ]);
                }
            }

            if ($installments !== []) {
                $instStmt = $this->pdo->prepare(
                    'INSERT INTO installments (user_id, name, amount, remaining_months, due_date)
                     VALUES (:user_id, :name, :amount, :remaining_months, :due_date)'
                );
                foreach ($installments as $item) {
                    $instStmt->execute([
                        'user_id' => $this->userId,
                        'name' => $item['name'],
                        'amount' => $item['amount'],
                        'remaining_months' => $item['months'],
                        'due_date' => $item['due'],
                    ]);
                }
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return $this->find();
    }

    public function updateSettings(array $data): array
    {
        $this->find();

        $allowed = [
            'name',
            'status',
            'goal',
            'opening_balance',
            'monthly_target',
            'weekly_target',
            'safe_percentage',
            'warning_threshold',
        ];

        $sets = [];
        $params = ['id' => $this->userId];

        foreach ($allowed as $column) {
            if (array_key_exists($column, $data)) {
                $sets[] = "`{$column}` = :{$column}";
                $params[$column] = $data[$column];
            }
        }

        if ($sets !== []) {
            $sql = 'UPDATE user_profiles SET ' . implode(', ', $sets) . ' WHERE id = :id';
            $this->pdo->prepare($sql)->execute($params);
        }

        return $this->find();
    }

    public function resetAll(): array
    {
        $this->find();
        $this->pdo->beginTransaction();

        try {
            $tables = ['transactions', 'fixed_expenses', 'installments', 'wishlists'];
            foreach ($tables as $table) {
                $this->pdo->prepare("DELETE FROM `{$table}` WHERE user_id = :user_id")
                    ->execute(['user_id' => $this->userId]);
            }

            $this->pdo->exec('DELETE FROM categories WHERE is_default = 0');

            $this->pdo->prepare(
                'UPDATE user_profiles
                 SET name = "",
                     status = "Mahasiswa + Freelance",
                     goal = "",
                     opening_balance = 0,
                     monthly_target = 0,
                     weekly_target = 0,
                     safe_percentage = 10,
                     warning_threshold = 300000,
                     onboarding_completed = 0
                 WHERE id = :id'
            )->execute(['id' => $this->userId]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return $this->find();
    }

    private function format(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'status' => (string) $row['status'],
            'goal' => (string) $row['goal'],
            'opening_balance' => (int) $row['opening_balance'],
            'monthly_target' => (int) $row['monthly_target'],
            'weekly_target' => (int) $row['weekly_target'],
            'safe_percentage' => (int) $row['safe_percentage'],
            'warning_threshold' => (int) $row['warning_threshold'],
            'onboarding_completed' => (bool) $row['onboarding_completed'],
            'updated_at' => $row['updated_at'],
        ];
    }
}
