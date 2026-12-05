<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/helpers/response.php';
require_once dirname(__DIR__) . '/repositories/ProfileRepository.php';
require_once dirname(__DIR__) . '/repositories/FixedExpenseRepository.php';

class OnboardingController
{
    private ProfileRepository $profiles;
    private FixedExpenseRepository $fixedExpenses;

    public function __construct(PDO $pdo)
    {
        $this->profiles = new ProfileRepository($pdo);
        $this->fixedExpenses = new FixedExpenseRepository($pdo);
    }

    public function status(): void
    {
        $profile = $this->profiles->find();

        jsonSuccess([
            'onboarding_completed' => $profile['onboarding_completed'],
            'profile' => $profile,
            'fixed_expenses' => $this->fixedExpenses->all(),
        ]);
    }

    public function complete(): void
    {
        $input = getJsonInput();
        $errors = [];

        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['name'] = 'Nama wajib diisi (maksimal 100 karakter).';
        }

        $status = trim((string) ($input['status'] ?? 'Mahasiswa + Freelance'));
        if ($status === '' || mb_strlen($status) > 100) {
            $errors['status'] = 'Status tidak valid.';
        }

        $goal = trim((string) ($input['goal'] ?? ''));
        if (mb_strlen($goal) > 255) {
            $errors['goal'] = 'Target maksimal 255 karakter.';
        }

        $openingBalance = $this->parseInt($input['opening_balance'] ?? null, 0, 999999999999);
        if ($openingBalance === null) {
            $errors['opening_balance'] = 'Saldo awal harus berupa angka bulat minimal 0.';
        }

        $monthlyTarget = $this->parseInt($input['monthly_target'] ?? 0, 0, 999999999999);
        if ($monthlyTarget === null) {
            $errors['monthly_target'] = 'Target bulanan harus berupa angka bulat minimal 0.';
        }

        $weeklyTarget = $this->parseInt($input['weekly_target'] ?? null, 0, 999999999999);
        if ($weeklyTarget === null && $monthlyTarget !== null) {
            $weeklyTarget = (int) round($monthlyTarget / 4);
        }

        $safePercentage = $this->parseInt($input['safe_percentage'] ?? 10, 0, 100);
        if ($safePercentage === null) {
            $errors['safe_percentage'] = 'Persentase dana aman harus antara 0 sampai 100.';
        }

        $fixedItems = $this->parseFixedItems($input['fixed'] ?? [], $errors);
        $installments = $this->parseInstallments($input['installments'] ?? [], $errors);

        if ($errors !== []) {
            jsonError('Validasi data onboarding gagal.', 422, $errors);
        }

        $savedProfile = $this->profiles->saveOnboarding([
            'name' => $name,
            'status' => $status,
            'goal' => $goal,
            'opening_balance' => $openingBalance,
            'monthly_target' => $monthlyTarget,
            'weekly_target' => $weeklyTarget ?? 0,
            'safe_percentage' => $safePercentage,
        ], $fixedItems, $installments);

        jsonSuccess([
            'profile' => $savedProfile,
            'fixed_expenses' => $this->fixedExpenses->all(),
        ], 'Onboarding berhasil disimpan.', 201);
    }

    private function parseInt($value, int $min, int $max): ?int
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }

        $number = filter_var($value, FILTER_VALIDATE_INT);
        if ($number === false || $number < $min || $number > $max) {
            return null;
        }

        return $number;
    }

    private function parseFixedItems($items, array &$errors): array
    {
        if (!is_array($items)) {
            $errors['fixed'] = 'Format kebutuhan rutin harus berupa daftar.';
            return [];
        }

        $result = [];
        foreach ($items as $index => $item) {
            if (!is_array($item)) {
                $errors["fixed.{$index}"] = 'Item kebutuhan rutin tidak valid.';
                continue;
            }

            $name = trim((string) ($item['name'] ?? ''));
            $amount = $this->parseInt($item['amount'] ?? null, 1, 999999999999);

            if ($name === '' || mb_strlen($name) > 100 || $amount === null) {
                $errors["fixed.{$index}"] = 'Nama dan nominal kebutuhan rutin wajib valid.';
                continue;
            }

            $result[] = ['name' => $name, 'amount' => $amount];
        }

        return $result;
    }

    private function parseInstallments($items, array &$errors): array
    {
        if (!is_array($items)) {
            $errors['installments'] = 'Format cicilan harus berupa daftar.';
            return [];
        }

        $result = [];
        foreach ($items as $index => $item) {
            if (!is_array($item)) {
                $errors["installments.{$index}"] = 'Item cicilan tidak valid.';
                continue;
            }

            $name = trim((string) ($item['name'] ?? ''));
            $amount = $this->parseInt($item['amount'] ?? null, 1, 999999999999);
            $months = $this->parseInt($item['months'] ?? $item['remaining_months'] ?? null, 1, 120);
            $due = trim((string) ($item['due'] ?? $item['due_date'] ?? ''));

            if ($name === '' || mb_strlen($name) > 100 || $amount === null || $months === null || !$this->isValidDate($due)) {
                $errors["installments.{$index}"] = 'Data cicilan (nama, nominal, sisa bulan, jatuh tempo) wajib valid.';
                continue;
            }

            $result[] = [
                'name' => $name,
                'amount' => $amount,
                'months' => $months,
                'due' => $due,
            ];
        }

        return $result;
    }

    private function isValidDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
