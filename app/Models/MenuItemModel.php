<?php

class MenuItemModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function all(): array
    {
        return $this->db->query('SELECT * FROM menu_items ORDER BY category, name')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM menu_items WHERE item_id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function search(string $search): array
    {
        $stmt = $this->db->prepare(
            'SELECT item_id, name, category, price, available FROM menu_items
             WHERE name LIKE :name_search OR category LIKE :category_search
             ORDER BY category, name'
        );
        $wildcardSearch = '%' . $search . '%';
        $stmt->execute([':name_search' => $wildcardSearch, ':category_search' => $wildcardSearch]);
        return $stmt->fetchAll();
    }

    public function create(string $name, string $category, string $price, int $available): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO menu_items (name, category, price, available)
             VALUES (:name, :category, :price, :available)'
        );
        $stmt->execute([
            ':name' => $name,
            ':category' => $category,
            ':price' => $price,
            ':available' => $available,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, string $name, string $category, string $price, int $available): void
    {
        $stmt = $this->db->prepare(
            'UPDATE menu_items SET name = :name, category = :category, price = :price, available = :available
             WHERE item_id = :id'
        );
        $stmt->execute([
            ':name' => $name,
            ':category' => $category,
            ':price' => $price,
            ':available' => $available,
            ':id' => $id,
        ]);
    }

    public function delete(int $id): int
    {
        $stmt = $this->db->prepare('DELETE FROM menu_items WHERE item_id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount();
    }
}
