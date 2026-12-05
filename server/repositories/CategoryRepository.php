<?php

declare(strict_types=1);

class CategoryRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function all(?string $type = null): array
    {
        if ($type !== null) {
            $stmt = $this->pdo->prepare(
                'SELECT id, name, type, is_default, created_at
                 FROM categories
                 WHERE type = :type
                 ORDER BY is_default DESC, name ASC'
            );
            $stmt->execute(['type' => $type]);
        } else {
            $stmt = $this->pdo->query(
                'SELECT id, name, type, is_default, created_at
                 FROM categories
                 ORDER BY type ASC, is_default DESC, name ASC'
            );
        }

        return array_map([$this, 'format'], $stmt->fetchAll());
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, type, is_default, created_at FROM categories WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $this->format($row);
    }

    public function exists(string $name, string $type): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM categories WHERE LOWER(name) = LOWER(:name) AND type = :type LIMIT 1'
        );
        $stmt->execute(['name' => $name, 'type' => $type]);

        return $stmt->fetchColumn() !== false;
    }

    public function create(string $name, string $type): array
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO categories (name, type, is_default) VALUES (:name, :type, 0)'
        );
        $stmt->execute(['name' => $name, 'type' => $type]);

        return $this->find((int) $this->pdo->lastInsertId());
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM categories WHERE id = :id AND is_default = 0');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    private function format(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'type' => (string) $row['type'],
            'is_default' => (bool) $row['is_default'],
            'created_at' => $row['created_at'],
        ];
    }
}
