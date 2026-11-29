<?php

class TableModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function all(): array
    {
        return $this->db->query('SELECT * FROM `tables` ORDER BY table_number')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM `tables` WHERE table_id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function isTaken(string $number, int $excludeId = 0): bool
    {
        $sql = 'SELECT COUNT(*) FROM `tables` WHERE table_number = :number';
        $params = [':number' => $number];
        if ($excludeId > 0) {
            $sql .= ' AND table_id <> :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function create(string $number, int $capacity, string $status): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO `tables` (table_number, capacity, status) VALUES (:number, :capacity, :status)'
        );
        $stmt->execute([':number' => $number, ':capacity' => $capacity, ':status' => $status]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, string $number, int $capacity, string $status): void
    {
        $stmt = $this->db->prepare(
            'UPDATE `tables` SET table_number = :number, capacity = :capacity, status = :status
             WHERE table_id = :id'
        );
        $stmt->execute([
            ':number' => $number,
            ':capacity' => $capacity,
            ':status' => $status,
            ':id' => $id,
        ]);
    }

    public function delete(int $id): int
    {
        $stmt = $this->db->prepare('DELETE FROM `tables` WHERE table_id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount();
    }
}
