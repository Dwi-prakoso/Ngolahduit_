<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/helpers/response.php';
require_once dirname(__DIR__) . '/services/TransactionService.php';

class TransactionController
{
    private TransactionService $service;

    public function __construct(PDO $pdo)
    {
        $this->service = new TransactionService($pdo);
    }

    public function index(): void
    {
        $type = isset($_GET['type']) && $_GET['type'] !== '' ? strtolower(trim((string) $_GET['type'])) : null;
        if ($type !== null && !in_array($type, ['income', 'expense'], true)) {
            jsonError('Parameter type harus income atau expense.', 422);
        }

        $period = isset($_GET['period']) && $_GET['period'] !== '' ? strtolower(trim((string) $_GET['period'])) : 'all';
        if (!in_array($period, ['current', 'all'], true)) {
            jsonError('Parameter period harus current atau all.', 422);
        }

        $month = isset($_GET['month']) && $_GET['month'] !== '' ? trim((string) $_GET['month']) : null;
        if ($month !== null && preg_match('/^\d{4}-\d{2}$/', $month) !== 1) {
            jsonError('Format parameter month harus YYYY-MM.', 422);
        }

        $limit = isset($_GET['limit']) && $_GET['limit'] !== '' ? filter_var($_GET['limit'], FILTER_VALIDATE_INT) : null;
        if ($limit !== null && ($limit === false || $limit < 1)) {
            jsonError('Parameter limit harus angka bulat positif.', 422);
        }

        $rows = $this->service->listTransactions([
            'type' => $type,
            'period' => $period,
            'month' => $month,
            'category' => isset($_GET['category']) ? trim((string) $_GET['category']) : null,
            'search' => isset($_GET['search']) ? (string) $_GET['search'] : '',
            'limit' => $limit,
        ]);

        jsonSuccess($rows);
    }

    public function show(int $id): void
    {
        try {
            jsonSuccess($this->service->getTransaction($id));
        } catch (TransactionException $e) {
            jsonError($e->getMessage(), $e->getStatusCode(), $e->getErrors());
        }
    }

    public function store(): void
    {
        try {
            $created = $this->service->createTransaction(getJsonInput());
            jsonSuccess($created, 'Transaksi berhasil ditambahkan.', 201);
        } catch (TransactionException $e) {
            jsonError($e->getMessage(), $e->getStatusCode(), $e->getErrors());
        }
    }

    public function update(int $id): void
    {
        try {
            $updated = $this->service->updateTransaction($id, getJsonInput());
            jsonSuccess($updated, 'Transaksi berhasil diperbarui.');
        } catch (TransactionException $e) {
            jsonError($e->getMessage(), $e->getStatusCode(), $e->getErrors());
        }
    }

    public function destroy(int $id): void
    {
        try {
            $this->service->deleteTransaction($id);
            jsonSuccess(null, 'Transaksi berhasil dihapus.');
        } catch (TransactionException $e) {
            jsonError($e->getMessage(), $e->getStatusCode(), $e->getErrors());
        }
    }

    public function summary(): void
    {
        $month = isset($_GET['month']) && $_GET['month'] !== '' ? trim((string) $_GET['month']) : null;
        if ($month !== null && preg_match('/^\d{4}-\d{2}$/', $month) !== 1) {
            jsonError('Format parameter month harus YYYY-MM.', 422);
        }

        jsonSuccess($this->service->getSummary($month));
    }

    public function charts(): void
    {
        $type = isset($_GET['type']) && $_GET['type'] !== '' ? strtolower(trim((string) $_GET['type'])) : null;
        if ($type !== null && !in_array($type, ['income', 'expense'], true)) {
            jsonError('Parameter type harus income atau expense.', 422);
        }

        $month = isset($_GET['month']) && $_GET['month'] !== '' ? trim((string) $_GET['month']) : null;
        if ($month !== null && preg_match('/^\d{4}-\d{2}$/', $month) !== 1) {
            jsonError('Format parameter month harus YYYY-MM.', 422);
        }

        jsonSuccess($this->service->getChartData($type, $month));
    }
}
