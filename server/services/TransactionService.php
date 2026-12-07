<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/repositories/TransactionRepository.php';
require_once dirname(__DIR__) . '/repositories/ProfileRepository.php';

class TransactionException extends RuntimeException
{
    private int $statusCode;
    private ?array $errors;

    public function __construct(string $message, int $statusCode = 400, ?array $errors = null)
    {
        parent::__construct($message);
        $this->statusCode = $statusCode;
        $this->errors = $errors;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getErrors(): ?array
    {
        return $this->errors;
    }
}

class TransactionService
{
    private TransactionRepository $transactions;
    private ProfileRepository $profiles;

    public function __construct(PDO $pdo, int $userId = 1)
    {
        $this->transactions = new TransactionRepository($pdo, $userId);
        $this->profiles = new ProfileRepository($pdo, $userId);
    }

    public function listTransactions(array $filters = []): array
    {
        return $this->transactions->all($filters);
    }

    public function getTransaction(int $id): array
    {
        $transaction = $this->transactions->find($id);
        if ($transaction === null) {
            throw new TransactionException('Transaksi tidak ditemukan.', 404);
        }

        return $transaction;
    }

    /**
     * Helper bersama: membuat transaksi baru setelah validasi nominal dan proyeksi saldo.
     * Dapat dipanggil langsung oleh controller transaksi maupun modul PayLater & Wishlist.
     */
    public function createTransaction(array $input): array
    {
        $data = $this->validateAndNormalize($input);
        $currentBalance = $this->calculateBalance();
        $delta = $data['type'] === 'income' ? $data['amount'] : -$data['amount'];

        if (($currentBalance + $delta) < 0) {
            throw new TransactionException(
                'Saldo tidak boleh kurang dari Rp0. Catat saldo awal atau pemasukan terlebih dahulu.',
                422,
                ['amount' => 'Saldo tidak mencukupi untuk pengeluaran ini.']
            );
        }

        return $this->transactions->create($data);
    }

    public function updateTransaction(int $id, array $input): array
    {
        $existing = $this->getTransaction($id);
        $merged = array_merge($existing, $input);
        $data = $this->validateAndNormalize($merged);

        $currentBalance = $this->calculateBalance();
        $oldDelta = $existing['type'] === 'income' ? $existing['amount'] : -$existing['amount'];
        $newDelta = $data['type'] === 'income' ? $data['amount'] : -$data['amount'];
        $projectedBalance = $currentBalance - $oldDelta + $newDelta;

        if ($projectedBalance < 0) {
            throw new TransactionException(
                'Perubahan ini membuat saldo kurang dari Rp0.',
                422,
                ['amount' => 'Saldo tidak mencukupi setelah perubahan transaksi.']
            );
        }

        $updated = $this->transactions->update($id, $data);
        if ($updated === null) {
            throw new TransactionException('Transaksi tidak ditemukan.', 404);
        }

        return $updated;
    }

    public function deleteTransaction(int $id): void
    {
        $existing = $this->getTransaction($id);

        if ($existing['type'] === 'income') {
            $projectedBalance = $this->calculateBalance() - $existing['amount'];
            if ($projectedBalance < 0) {
                throw new TransactionException(
                    'Income ini masih dipakai untuk pengeluaran. Ubah atau hapus pengeluarannya terlebih dahulu.',
                    422
                );
            }
        }

        $this->transactions->delete($id);
    }

    /**
     * Helper bersama: menghitung ringkasan saldo, safe money, available spending, dan progres target.
     * Dapat dipanggil langsung oleh Dashboard maupun modul Wishlist untuk cek dampak pembelian.
     */
    public function getSummary(?string $month = null): array
    {
        $targetMonth = $month ?? date('Y-m');
        $profile = $this->profiles->find();
        $balance = $this->calculateBalance($profile);
        $monthlyTotals = $this->transactions->sumMonthByType($targetMonth);

        $installment = $this->transactions->getUnpaidInstallmentTotal($targetMonth);
        $fixed = $this->transactions->getUnpaidFixedTotal($targetMonth);

        $safePercentage = (int) $profile['safe_percentage'];
        $safe = (int) round($balance * ($safePercentage / 100));
        $available = $balance - $installment - $fixed - $safe;

        $today = new DateTimeImmutable('today');
        $dayOfWeek = (int) $today->format('N'); // 1 (Senin) - 7 (Minggu)
        $weekStart = $today->modify('-' . ($dayOfWeek - 1) . ' days')->format('Y-m-d');
        $weekEnd = $today->modify('+' . (8 - $dayOfWeek) . ' days')->format('Y-m-d');
        $weeklyIncome = $this->transactions->sumWeeklyIncome($weekStart, $weekEnd);

        $warningThreshold = (int) $profile['warning_threshold'];
        $status = $available < 0 ? 'Risk' : ($available <= $warningThreshold ? 'Caution' : 'Safe');

        $monthlyTarget = (int) $profile['monthly_target'];
        $targetProgress = $monthlyTarget > 0
            ? min(100, (int) round(($monthlyTotals['income'] / $monthlyTarget) * 100))
            : 0;

        return [
            'month' => $targetMonth,
            'balance' => $balance,
            'income' => $monthlyTotals['income'],
            'expense' => $monthlyTotals['expense'],
            'installment' => $installment,
            'fixed' => $fixed,
            'safe' => $safe,
            'available' => $available,
            'weekly' => $weeklyIncome,
            'status' => $status,
            'monthly_target' => $monthlyTarget,
            'weekly_target' => (int) $profile['weekly_target'],
            'target_progress' => $targetProgress,
            'safe_percentage' => $safePercentage,
            'warning_threshold' => $warningThreshold,
        ];
    }

    public function getChartData(?string $type = null, ?string $month = null): array
    {
        $targetMonth = $month ?? date('Y-m');
        if ($type !== null) {
            return [
                'month' => $targetMonth,
                'type' => $type,
                'items' => $this->transactions->getCategoryBreakdown($type, $targetMonth),
            ];
        }

        return [
            'month' => $targetMonth,
            'income' => $this->transactions->getCategoryBreakdown('income', $targetMonth),
            'expense' => $this->transactions->getCategoryBreakdown('expense', $targetMonth),
        ];
    }

    private function calculateBalance(?array $profile = null): int
    {
        $profileData = $profile ?? $this->profiles->find();
        $totals = $this->transactions->sumAllByType();

        return (int) $profileData['opening_balance'] + $totals['income'] - $totals['expense'];
    }

    private function validateAndNormalize(array $input): array
    {
        $errors = [];

        $type = strtolower(trim((string) ($input['type'] ?? '')));
        if (!in_array($type, ['income', 'expense'], true)) {
            $errors['type'] = 'Tipe transaksi harus income atau expense.';
        }

        $amount = filter_var($input['amount'] ?? null, FILTER_VALIDATE_INT);
        if ($amount === false || $amount < 1 || $amount > 999999999999) {
            $errors['amount'] = 'Nominal harus angka bulat antara 1 dan 999999999999.';
        }

        $category = trim((string) ($input['category'] ?? ''));
        if ($category === '' || mb_strlen($category) > 100) {
            $errors['category'] = 'Kategori wajib diisi (maksimal 100 karakter).';
        }

        $subcategoryRaw = isset($input['subcategory']) ? trim((string) $input['subcategory']) : '';
        if (mb_strlen($subcategoryRaw) > 100) {
            $errors['subcategory'] = 'Subkategori maksimal 100 karakter.';
        }
        $subcategory = $subcategoryRaw === '' ? null : $subcategoryRaw;

        $paymentRaw = trim((string) ($input['payment_method'] ?? $input['payment'] ?? 'Bank'));
        if ($paymentRaw === '') {
            $paymentRaw = 'Bank';
        }
        if (mb_strlen($paymentRaw) > 50) {
            $errors['payment_method'] = 'Metode pembayaran maksimal 50 karakter.';
        }

        $noteRaw = isset($input['note']) ? trim((string) $input['note']) : '';
        if (mb_strlen($noteRaw) > 255) {
            $errors['note'] = 'Catatan maksimal 255 karakter.';
        }
        $note = $noteRaw === '' ? null : $noteRaw;

        $dateRaw = trim((string) ($input['transaction_date'] ?? $input['date'] ?? date('Y-m-d')));
        if (!$this->isValidDate($dateRaw)) {
            $errors['transaction_date'] = 'Format tanggal harus YYYY-MM-DD yang valid.';
        }

        $obligationType = isset($input['obligation_type']) && $input['obligation_type'] !== ''
            ? strtolower(trim((string) $input['obligation_type']))
            : null;
        if ($obligationType !== null && !in_array($obligationType, ['fixed', 'installment', 'wishlist'], true)) {
            $errors['obligation_type'] = 'Tipe kewajiban harus fixed, installment, atau wishlist.';
        }

        $obligationId = null;
        if (isset($input['obligation_id']) && $input['obligation_id'] !== '' && $input['obligation_id'] !== null) {
            $parsedObligationId = filter_var($input['obligation_id'], FILTER_VALIDATE_INT);
            if ($parsedObligationId === false || $parsedObligationId < 1) {
                $errors['obligation_id'] = 'ID kewajiban tidak valid.';
            } else {
                $obligationId = $parsedObligationId;
            }
        }

        if ($errors !== []) {
            throw new TransactionException('Validasi transaksi gagal.', 422, $errors);
        }

        return [
            'type' => $type,
            'amount' => $amount,
            'category' => $category,
            'subcategory' => $subcategory,
            'payment_method' => $paymentRaw,
            'note' => $note,
            'transaction_date' => $dateRaw,
            'obligation_type' => $obligationType,
            'obligation_id' => $obligationId,
        ];
    }

    private function isValidDate(string $date): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return false;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $date));
        return checkdate($month, $day, $year);
    }
}
