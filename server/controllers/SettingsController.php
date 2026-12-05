<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/helpers/response.php';
require_once dirname(__DIR__) . '/repositories/ProfileRepository.php';
require_once dirname(__DIR__) . '/repositories/FixedExpenseRepository.php';

class SettingsController
{
    private ProfileRepository $profiles;
    private FixedExpenseRepository $fixedExpenses;

    public function __construct(PDO $pdo)
    {
        $this->profiles = new ProfileRepository($pdo);
        $this->fixedExpenses = new FixedExpenseRepository($pdo);
    }

    public function index(): void
    {
        jsonSuccess([
            'profile' => $this->profiles->find(),
            'fixed_expenses' => $this->fixedExpenses->all(),
        ]);
    }

    public function update(): void
    {
        $input = getJsonInput();
        $errors = [];
        $payload = [];

        if (array_key_exists('name', $input)) {
            $name = trim((string) $input['name']);
            if ($name === '' || mb_strlen($name) > 100) {
                $errors['name'] = 'Nama wajib diisi (maksimal 100 karakter).';
            } else {
                $payload['name'] = $name;
            }
        }

        if (array_key_exists('status', $input)) {
            $status = trim((string) $input['status']);
            if ($status === '' || mb_strlen($status) > 100) {
                $errors['status'] = 'Status tidak valid.';
            } else {
                $payload['status'] = $status;
            }
        }

        if (array_key_exists('goal', $input)) {
            $goal = trim((string) $input['goal']);
            if (mb_strlen($goal) > 255) {
                $errors['goal'] = 'Target maksimal 255 karakter.';
            } else {
                $payload['goal'] = $goal;
            }
        }

        $intRanges = [
            'opening_balance' => [0, 999999999999],
            'monthly_target' => [0, 999999999999],
            'weekly_target' => [0, 999999999999],
            'safe_percentage' => [0, 100],
            'warning_threshold' => [0, 999999999999],
        ];

        foreach ($intRanges as $field => $range) {
            if (!array_key_exists($field, $input)) {
                continue;
            }

            $value = filter_var($input[$field], FILTER_VALIDATE_INT);
            if ($value === false || $value < $range[0] || $value > $range[1]) {
                $errors[$field] = "Nilai {$field} harus angka bulat antara {$range[0]} dan {$range[1]}.";
                continue;
            }

            $payload[$field] = $value;
        }

        if ($errors !== []) {
            jsonError('Validasi pengaturan gagal.', 422, $errors);
        }

        if ($payload === []) {
            jsonError('Tidak ada data yang diubah.', 400);
        }

        $updated = $this->profiles->updateSettings($payload);
        jsonSuccess($updated, 'Pengaturan berhasil diperbarui.');
    }

    public function reset(): void
    {
        $profile = $this->profiles->resetAll();
        jsonSuccess($profile, 'Seluruh data berhasil direset.');
    }

    public function indexFixed(): void
    {
        jsonSuccess($this->fixedExpenses->all());
    }

    public function storeFixed(): void
    {
        $input = getJsonInput();
        $validated = $this->validateFixedInput($input);

        $created = $this->fixedExpenses->create($validated['name'], $validated['amount']);
        jsonSuccess($created, 'Kebutuhan rutin berhasil ditambahkan.', 201);
    }

    public function updateFixed(int $id): void
    {
        $existing = $this->fixedExpenses->find($id);
        if ($existing === null) {
            jsonError('Kebutuhan rutin tidak ditemukan.', 404);
        }

        $input = getJsonInput();
        $validated = $this->validateFixedInput($input);
        $isActive = array_key_exists('is_active', $input) ? (bool) $input['is_active'] : $existing['is_active'];

        $updated = $this->fixedExpenses->update($id, $validated['name'], $validated['amount'], $isActive);
        jsonSuccess($updated, 'Kebutuhan rutin berhasil diperbarui.');
    }

    public function deleteFixed(int $id): void
    {
        if (!$this->fixedExpenses->delete($id)) {
            jsonError('Kebutuhan rutin tidak ditemukan.', 404);
        }

        jsonSuccess(null, 'Kebutuhan rutin berhasil dihapus.');
    }

    private function validateFixedInput(array $input): array
    {
        $errors = [];

        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['name'] = 'Nama kebutuhan rutin wajib diisi (maksimal 100 karakter).';
        }

        $amount = filter_var($input['amount'] ?? null, FILTER_VALIDATE_INT);
        if ($amount === false || $amount < 1 || $amount > 999999999999) {
            $errors['amount'] = 'Nominal harus angka bulat minimal 1.';
        }

        if ($errors !== []) {
            jsonError('Validasi kebutuhan rutin gagal.', 422, $errors);
        }

        return ['name' => $name, 'amount' => (int) $amount];
    }
}
