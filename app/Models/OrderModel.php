<?php

class OrderModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function all(): array
    {
        return $this->db->query(
            "SELECT o.*, t.table_number, u.username AS waiter_name
             FROM `orders` o
             INNER JOIN `tables` t ON t.table_id = o.table_id
             INNER JOIN users u ON u.user_id = o.waiter_user_id
             ORDER BY o.order_time DESC, o.order_id DESC"
        )->fetchAll();
    }

    public function forWaiter(int $waiterId): array
    {
        $stmt = $this->db->prepare(
            "SELECT o.*, t.table_number, u.username AS waiter_name
             FROM `orders` o
             INNER JOIN `tables` t ON t.table_id = o.table_id
             INNER JOIN users u ON u.user_id = o.waiter_user_id
             WHERE o.waiter_user_id = :waiter_id
             ORDER BY o.order_time DESC, o.order_id DESC"
        );
        $stmt->execute([':waiter_id' => $waiterId]);
        return $stmt->fetchAll();
    }

    public function forPreparation(): array
    {
        $stmt = $this->db->query(
            "SELECT o.*, t.table_number, u.username AS waiter_name
             FROM `orders` o
             INNER JOIN `tables` t ON t.table_id = o.table_id
             INNER JOIN users u ON u.user_id = o.waiter_user_id
             WHERE o.status IN ('new', 'preparing', 'ready')
             ORDER BY o.order_time ASC, o.order_id ASC"
        );
        return $stmt->fetchAll();
    }

    public function search(string $search, ?int $waiterId = null, bool $preparationOnly = false): array
    {
        $sql = "SELECT o.*, t.table_number, u.username AS waiter_name
                FROM `orders` o
                INNER JOIN `tables` t ON t.table_id = o.table_id
                INNER JOIN users u ON u.user_id = o.waiter_user_id
                WHERE (
                    CAST(o.order_id AS CHAR) LIKE :order_id
                    OR t.table_number LIKE :table_number
                    OR u.username LIKE :waiter_name
                    OR o.status LIKE :status
                    OR CAST(o.total_amount AS CHAR) LIKE :total_amount
                )";
        $params = [
            ':order_id' => '%' . $search . '%',
            ':table_number' => '%' . $search . '%',
            ':waiter_name' => '%' . $search . '%',
            ':status' => '%' . $search . '%',
            ':total_amount' => '%' . $search . '%',
        ];

        if ($waiterId !== null) {
            $sql .= ' AND o.waiter_user_id = :waiter_id';
            $params[':waiter_id'] = $waiterId;
        }
        if ($preparationOnly) {
            $sql .= " AND o.status IN ('new', 'preparing', 'ready')";
        }

        $sql .= ' ORDER BY o.order_time DESC, o.order_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM `orders` WHERE order_id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function todaySales(): string
    {
        return (string)$this->db->query(
            "SELECT COALESCE(SUM(total_amount), 0.00)
             FROM `orders` WHERE DATE(order_time) = CURDATE() AND status <> 'cancelled'"
        )->fetchColumn();
    }

    public function countByStatus(): array
    {
        return $this->db->query(
            'SELECT status, COUNT(*) AS order_count FROM `orders` GROUP BY status ORDER BY status'
        )->fetchAll();
    }

    public function create(int $tableId, int $waiterId, string $orderTime, string $status, string $total): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO `orders` (table_id, waiter_user_id, order_time, status, total_amount)
             VALUES (:table_id, :waiter_id, :order_time, :status, :total)'
        );
        $stmt->execute([
            ':table_id' => $tableId,
            ':waiter_id' => $waiterId,
            ':order_time' => $orderTime,
            ':status' => $status,
            ':total' => $total,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, int $tableId, int $waiterId, string $orderTime, string $status, string $total): void
    {
        $stmt = $this->db->prepare(
            'UPDATE `orders` SET table_id = :table_id, waiter_user_id = :waiter_id,
             order_time = :order_time, status = :status, total_amount = :total
             WHERE order_id = :id'
        );
        $stmt->execute([
            ':table_id' => $tableId,
            ':waiter_id' => $waiterId,
            ':order_time' => $orderTime,
            ':status' => $status,
            ':total' => $total,
            ':id' => $id,
        ]);
    }

    public function updatePreparationStatus(int $id, string $expectedStatus, string $status): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE `orders` SET status = :status
             WHERE order_id = :id AND status = :expected_status'
        );
        $stmt->execute([
            ':status' => $status,
            ':id' => $id,
            ':expected_status' => $expectedStatus,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): int
    {
        $stmt = $this->db->prepare('DELETE FROM `orders` WHERE order_id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount();
    }
}
