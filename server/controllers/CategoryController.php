<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/helpers/response.php';
require_once dirname(__DIR__) . '/repositories/CategoryRepository.php';

class CategoryController
{
    private CategoryRepository $categories;

    public function __construct(PDO $pdo)
    {
        $this->categories = new CategoryRepository($pdo);
    }

    public function index(): void
    {
        $type = isset($_GET['type']) && $_GET['type'] !== '' ? strtolower(trim((string) $_GET['type'])) : null;

        if ($type !== null && !in_array($type, ['income', 'expense'], true)) {
            jsonError('Parameter type harus income atau expense.', 422);
        }

        jsonSuccess($this->categories->all($type));
    }

    public function store(): void
    {
        $input = getJsonInput();
        $errors = [];

        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['name'] = 'Nama kategori wajib diisi (maksimal 100 karakter).';
        }

        $type = strtolower(trim((string) ($input['type'] ?? '')));
        if (!in_array($type, ['income', 'expense'], true)) {
            $errors['type'] = 'Tipe kategori harus income atau expense.';
        }

        if ($errors !== []) {
            jsonError('Validasi kategori gagal.', 422, $errors);
        }

        if ($this->categories->exists($name, $type)) {
            jsonError('Kategori dengan nama dan tipe tersebut sudah ada.', 409);
        }

        $created = $this->categories->create($name, $type);
        jsonSuccess($created, 'Kategori berhasil ditambahkan.', 201);
    }

    public function destroy(int $id): void
    {
        $category = $this->categories->find($id);
        if ($category === null) {
            jsonError('Kategori tidak ditemukan.', 404);
        }

        if ($category['is_default']) {
            jsonError('Kategori bawaan tidak dapat dihapus.', 403);
        }

        $this->categories->delete($id);
        jsonSuccess(null, 'Kategori berhasil dihapus.');
    }
}
