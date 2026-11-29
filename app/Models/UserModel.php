<?php

class UserModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function all(): array
    {
        return $this->db->query(
            'SELECT user_id, username, email, role, created_at FROM users ORDER BY username'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT user_id, username, email, role, created_at FROM users WHERE user_id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function passwordHash(int $id): ?string
    {
        $stmt = $this->db->prepare('SELECT password_hash FROM users WHERE user_id = :id');
        $stmt->execute([':id' => $id]);
        $hash = $stmt->fetchColumn();
        return $hash === false ? null : (string)$hash;
    }

    public function findForLogin(string $login): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE username = :username OR email = :email LIMIT 1');
        $stmt->execute([':username' => $login, ':email' => $login]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function isTaken(string $field, string $value, int $excludeId = 0): bool
    {
        if (!in_array($field, ['username', 'email'], true)) {
            throw new InvalidArgumentException('Invalid user field.');
        }

        $sql = 'SELECT COUNT(*) FROM users WHERE ' . $field . ' = :value';
        $params = [':value' => $value];
        if ($excludeId > 0) {
            $sql .= ' AND user_id <> :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function managerCount(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM users WHERE role = 'manager'")->fetchColumn();
    }

    public function create(string $username, string $email, string $passwordHash, string $role): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, password_hash, role) VALUES (:username, :email, :password_hash, :role)'
        );
        $stmt->execute([
            ':username' => $username,
            ':email' => $email,
            ':password_hash' => $passwordHash,
            ':role' => $role,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, string $username, string $email, string $role, ?string $passwordHash): void
    {
        $sql = 'UPDATE users SET username = :username, email = :email, role = :role';
        $params = [':username' => $username, ':email' => $email, ':role' => $role, ':id' => $id];
        if ($passwordHash !== null) {
            $sql .= ', password_hash = :password_hash';
            $params[':password_hash'] = $passwordHash;
        }
        $sql .= ' WHERE user_id = :id';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
    }

    public function updateProfile(int $id, string $username, string $email, ?string $passwordHash): void
    {
        $sql = 'UPDATE users SET username = :username, email = :email';
        $params = [':username' => $username, ':email' => $email, ':id' => $id];
        if ($passwordHash !== null) {
            $sql .= ', password_hash = :password_hash';
            $params[':password_hash'] = $passwordHash;
        }
        $sql .= ' WHERE user_id = :id';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
    }

    public function delete(int $id): int
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE user_id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount();
    }
}
