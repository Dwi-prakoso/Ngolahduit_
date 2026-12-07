<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/helpers/response.php';
require_once dirname(__DIR__) . '/repositories/InstallmentRepository.php';
require_once dirname(__DIR__) . '/services/TransactionService.php';

class InstallmentController
{
    private PDO $pdo;
    private InstallmentRepository $installments;
    private TransactionService $transactions;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->installments = new InstallmentRepository($pdo);
        $this->transactions = new TransactionService($pdo);
    }

    public function index(): void
    {
        $month = $this->resolveMonth($_GET['month'] ?? null);
        $items = $this->installments->all($month);

        $monthlyTotal = 0;
        $unpaidMonthlyTotal = 0;
        $remainingTotal = 0;

        foreach ($items as $item) {
            if ($item['remaining_months'] > 0) {
                $monthlyTotal += $item['amount'];
                $remainingTotal += $item['total_remaining'];
                if (!$item['is_paid_this_month']) {
                    $unpaidMonthlyTotal += $item['amount'];
                }
            }
        }

        jsonSuccess([
            'month' => $month,
            'items' => $items,
            'summary' => [
                'monthly_total' => $monthlyTotal,
                'unpaid_monthly_total' => $unpaidMonthlyTotal,
                'total_remaining' => $remainingTotal,
            ],
        ]);
    }

    public function show(int $id): void
    {
        $month = $this->resolveMonth($_GET['month'] ?? null);
        $item = $this->installments->find($id, $month);

        if ($item === null) {
            jsonError('Cicilan tidak ditemukan.', 404);
        }

        jsonSuccess($item);
    }

    public function store(): void
    {
        $validated = $this->validateInput(getJsonInput());

        $created = $this->installments->create(
            $validated['name'],
            $validated['amount'],
            $validated['remaining_months'],
            $validated['due_date']
        );

        jsonSuccess($created, 'Cicilan berhasil ditambahkan.', 201);
    }

    public function update(int $id): void
    {
        $existing = $this->installments->find($id);
        if ($existing === null) {
            jsonError('Cicilan tidak ditemukan.', 404);
        }

        $merged = array_merge($existing, getJsonInput());
        $validated = $this->validateInput($merged, 0);

        $updated = $this->installments->update(
            $id,
            $validated['name'],
            $validated['amount'],
            $validated['remaining_months'],
            $validated['due_date']
        );

        jsonSuccess($updated, 'Cicilan berhasil diperbarui.');
    }

    public function destroy(int $id): void
    {
        if (!$this->installments->delete($id)) {
            jsonError('Cicilan tidak ditemukan.', 404);
        }

        jsonSuccess(null, 'Cicilan berhasil dihapus.');
    }

    public function pay(int $id): void
    {
        $existing = $this->installments->find($id);
        if ($existing === null) {
            jsonError('Cicilan tidak ditemukan.', 404);
        }

        if ($existing['remaining_months'] <= 0) {
            jsonError('Cicilan ini sudah lunas.', 422);
        }

        $input = getJsonInput();
        $date = trim((string) ($input['transaction_date'] ?? $input['date'] ?? date('Y-m-d')));
        if (!$this->isValidDate($date)) {
            jsonError('Format tanggal pembayaran harus YYYY-MM-DD yang valid.', 422);
        }

        $month = substr($date, 0, 7);
        if ($this->installments->isPaidInMonth($id, $month)) {
            jsonError('Cicilan ini sudah dibayar pada bulan tersebut.', 409);
        }

        $paymentMethod = trim((string) ($input['payment_method'] ?? $input['payment'] ?? 'Bank'));
        if ($paymentMethod === '') {
            $paymentMethod = 'Bank';
        }

        $note = trim((string) ($input['note'] ?? "Pembayaran {$existing['name']}"));
        $nextDueDate = $this->computeNextDueDate($existing['due_date'], $existing['remaining_months']);

        $this->pdo->beginTransaction();

        try {
            $transaction = $this->transactions->createTransaction([
                'type' => 'expense',
                'amount' => $existing['amount'],
                'category' => 'PayLater',
                'payment_method' => $paymentMethod,
                'note' => $note,
                'transaction_date' => $date,
                'obligation_type' => 'installment',
                'obligation_id' => $id,
            ]);

            $updated = $this->installments->recordPayment($id, $nextDueDate);
            $this->pdo->commit();
        } catch (TransactionException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            jsonError($e->getMessage(), $e->getStatusCode(), $e->getErrors());
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        jsonSuccess([
            'installment' => $updated,
            'transaction' => $transaction,
            'summary' => $this->transactions->getSummary($month),
        ], 'Pembayaran cicilan berhasil dicatat.');
    }

    private function validateInput(array $input, int $minMonths = 1): array
    {
        $errors = [];

        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['name'] = 'Nama cicilan wajib diisi (maksimal 100 karakter).';
        }

        $amount = filter_var($input['amount'] ?? null, FILTER_VALIDATE_INT);
        if ($amount === false || $amount < 1 || $amount > 999999999999) {
            $errors['amount'] = 'Nominal cicilan harus angka bulat minimal 1.';
        }

        $monthsRaw = $input['remaining_months'] ?? $input['months'] ?? null;
        $months = filter_var($monthsRaw, FILTER_VALIDATE_INT);
        if ($months === false || $months < $minMonths || $months > 120) {
            $errors['remaining_months'] = "Sisa bulan harus angka bulat antara {$minMonths} dan 120.";
        }

        $dueDate = trim((string) ($input['due_date'] ?? $input['due'] ?? ''));
        if (!$this->isValidDate($dueDate)) {
            $errors['due_date'] = 'Tanggal jatuh tempo harus berformat YYYY-MM-DD.';
        }

        if ($errors !== []) {
            jsonError('Validasi data cicilan gagal.', 422, $errors);
        }

        return [
            'name' => $name,
            'amount' => (int) $amount,
            'remaining_months' => (int) $months,
            'due_date' => $dueDate,
        ];
    }

    private function resolveMonth($value): string
    {
        if ($value === null || $value === '') {
            return date('Y-m');
        }

        $month = trim((string) $value);
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) !== 1) {
            jsonError('Format parameter month harus YYYY-MM.', 422);
        }

        return $month;
    }

    private function computeNextDueDate(string $dueDate, int $currentRemaining): string
    {
        if ($currentRemaining <= 1) {
            return $dueDate;
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d', $dueDate);
        if ($date === false) {
            return $dueDate;
        }

        return $date->modify('+1 month')->format('Y-m-d');
    }

    private function isValidDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
