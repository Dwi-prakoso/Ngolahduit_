<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/helpers/response.php';
require_once dirname(__DIR__) . '/repositories/WishlistRepository.php';
require_once dirname(__DIR__) . '/services/TransactionService.php';

class WishlistController
{
    private const PRIORITIES = ['High', 'Medium', 'Low'];
    private const STATUSES = ['Wishlist', 'Purchased'];

    private PDO $pdo;
    private WishlistRepository $wishlists;
    private TransactionService $transactions;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->wishlists = new WishlistRepository($pdo);
        $this->transactions = new TransactionService($pdo);
    }

    public function index(): void
    {
        $priority = $this->resolveFilter($_GET['priority'] ?? null, self::PRIORITIES, 'priority');
        $status = $this->resolveFilter($_GET['status'] ?? null, self::STATUSES, 'status');

        $summary = $this->transactions->getSummary();
        $rows = $this->wishlists->all($priority, $status);

        $totalWishlistAmount = 0;
        $wishlistCount = 0;
        $purchasedCount = 0;
        $items = [];

        foreach ($rows as $row) {
            if ($row['status'] === 'Purchased') {
                $purchasedCount++;
            } else {
                $wishlistCount++;
                $totalWishlistAmount += $row['amount'];
            }

            $items[] = $this->withImpact($row, $summary);
        }

        jsonSuccess([
            'items' => $items,
            'summary' => [
                'available' => $summary['available'],
                'safe_percentage' => $summary['safe_percentage'],
                'warning_threshold' => $summary['warning_threshold'],
                'total_wishlist_amount' => $totalWishlistAmount,
                'wishlist_count' => $wishlistCount,
                'purchased_count' => $purchasedCount,
            ],
        ]);
    }

    public function show(int $id): void
    {
        $item = $this->wishlists->find($id);
        if ($item === null) {
            jsonError('Wishlist tidak ditemukan.', 404);
        }

        $summary = $this->transactions->getSummary();
        jsonSuccess($this->withImpact($item, $summary));
    }

    public function store(): void
    {
        $validated = $this->validateInput(getJsonInput());

        $created = $this->wishlists->create(
            $validated['name'],
            $validated['amount'],
            $validated['priority'],
            $validated['emoji'],
            $validated['status']
        );

        $summary = $this->transactions->getSummary();
        jsonSuccess($this->withImpact($created, $summary), 'Wishlist berhasil ditambahkan.', 201);
    }

    public function update(int $id): void
    {
        $existing = $this->wishlists->find($id);
        if ($existing === null) {
            jsonError('Wishlist tidak ditemukan.', 404);
        }

        $merged = array_merge($existing, getJsonInput());
        $validated = $this->validateInput($merged);

        $updated = $this->wishlists->update(
            $id,
            $validated['name'],
            $validated['amount'],
            $validated['priority'],
            $validated['emoji'],
            $validated['status']
        );

        $summary = $this->transactions->getSummary();
        jsonSuccess($this->withImpact($updated, $summary), 'Wishlist berhasil diperbarui.');
    }

    public function destroy(int $id): void
    {
        if (!$this->wishlists->delete($id)) {
            jsonError('Wishlist tidak ditemukan.', 404);
        }

        jsonSuccess(null, 'Wishlist berhasil dihapus.');
    }

    public function purchase(int $id): void
    {
        $existing = $this->wishlists->find($id);
        if ($existing === null) {
            jsonError('Wishlist tidak ditemukan.', 404);
        }

        if ($existing['status'] === 'Purchased') {
            jsonError('Wishlist ini sudah berstatus Purchased.', 409);
        }

        $input = getJsonInput();
        $date = trim((string) ($input['transaction_date'] ?? $input['date'] ?? date('Y-m-d')));
        if (!$this->isValidDate($date)) {
            jsonError('Format tanggal pembelian harus YYYY-MM-DD yang valid.', 422);
        }

        $category = trim((string) ($input['category'] ?? 'Shopping'));
        if ($category === '') {
            $category = 'Shopping';
        }

        $paymentMethod = trim((string) ($input['payment_method'] ?? $input['payment'] ?? 'Bank'));
        if ($paymentMethod === '') {
            $paymentMethod = 'Bank';
        }

        $note = trim((string) ($input['note'] ?? "Pembelian wishlist: {$existing['name']}"));

        $this->pdo->beginTransaction();

        try {
            $transaction = $this->transactions->createTransaction([
                'type' => 'expense',
                'amount' => $existing['amount'],
                'category' => $category,
                'payment_method' => $paymentMethod,
                'note' => $note,
                'transaction_date' => $date,
                'obligation_type' => 'wishlist',
                'obligation_id' => $id,
            ]);

            $updated = $this->wishlists->markPurchased($id);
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

        $month = substr($date, 0, 7);
        $summary = $this->transactions->getSummary($month);

        jsonSuccess([
            'wishlist' => $this->withImpact($updated, $summary),
            'transaction' => $transaction,
            'summary' => $summary,
        ], 'Pembelian wishlist berhasil dicatat.');
    }

    private function withImpact(array $item, array $summary): array
    {
        $availableBefore = (int) $summary['available'];
        $safePercentage = (int) $summary['safe_percentage'];
        $warningThreshold = (int) $summary['warning_threshold'];

        $availableAfter = (int) round($availableBefore - $item['amount'] * (1 - $safePercentage / 100));
        $statusAfter = $availableAfter < 0
            ? 'Risk'
            : ($availableAfter <= $warningThreshold ? 'Caution' : 'Safe');

        $item['impact'] = [
            'available_before' => $availableBefore,
            'available_after' => $availableAfter,
            'status_after' => $statusAfter,
        ];

        return $item;
    }

    private function validateInput(array $input): array
    {
        $errors = [];

        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['name'] = 'Nama wishlist wajib diisi (maksimal 100 karakter).';
        }

        $amount = filter_var($input['amount'] ?? null, FILTER_VALIDATE_INT);
        if ($amount === false || $amount < 1 || $amount > 999999999999) {
            $errors['amount'] = 'Harga wishlist harus angka bulat minimal 1.';
        }

        $priority = $this->normalizeChoice((string) ($input['priority'] ?? 'Medium'), self::PRIORITIES);
        if ($priority === null) {
            $errors['priority'] = 'Prioritas harus High, Medium, atau Low.';
        }

        $emoji = trim((string) ($input['emoji'] ?? '🎯'));
        if ($emoji === '' || mb_strlen($emoji) > 16) {
            $errors['emoji'] = 'Icon/emoji tidak valid.';
        }

        $status = $this->normalizeChoice((string) ($input['status'] ?? 'Wishlist'), self::STATUSES);
        if ($status === null) {
            $errors['status'] = 'Status harus Wishlist atau Purchased.';
        }

        if ($errors !== []) {
            jsonError('Validasi data wishlist gagal.', 422, $errors);
        }

        return [
            'name' => $name,
            'amount' => (int) $amount,
            'priority' => $priority,
            'emoji' => $emoji,
            'status' => $status,
        ];
    }

    private function resolveFilter($value, array $allowed, string $field): ?string
    {
        if ($value === null || trim((string) $value) === '' || strtolower(trim((string) $value)) === 'all') {
            return null;
        }

        $normalized = $this->normalizeChoice((string) $value, $allowed);
        if ($normalized === null) {
            jsonError("Parameter {$field} harus salah satu dari: " . implode(', ', $allowed) . '.', 422);
        }

        return $normalized;
    }

    private function normalizeChoice(string $value, array $allowed): ?string
    {
        $needle = strtolower(trim($value));
        foreach ($allowed as $choice) {
            if (strtolower($choice) === $needle) {
                return $choice;
            }
        }

        return null;
    }

    private function isValidDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
