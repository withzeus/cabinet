<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class UserRepository
{
    public function __construct(private PDO $db)
    {
    }
    public function find(int $id): ?array
    {
        $s = $this->db->prepare(
            'SELECT id, name, email, role FROM users WHERE id = ? AND active = 1',
        );
        $s->execute([$id]);

        return $s->fetch() ?: null;
    }
    public function findByEmail(string $email): ?array
    {
        $s = $this->db->prepare('SELECT * FROM users WHERE email = ? AND active = 1');
        $s->execute([$email]);

        return $s->fetch() ?: null;
    }
    public function create(
        string $name,
        string $email,
        string $password,
        string $role = 'User',
    ): int {
        $this->validateRole($role);
        $s = $this->db->prepare(
            'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)',
        );
        $s->execute([
            $name,
            strtolower(trim($email)),
            password_hash($password, PASSWORD_DEFAULT),
            $role,
        ]);

        return (int) $this->db->lastInsertId();
    }
    public function update(int $id, string $name, string $email, string $role): void
    {
        $this->validateRole($role);
        $s = $this->db->prepare('UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?');
        $s->execute([$name, strtolower(trim($email)), $role, $id]);
    }
    public function delete(int $id): void
    {
        $s = $this->db->prepare('UPDATE users SET active = 0 WHERE id = ?');
        $s->execute([$id]);
    }
    private function validateRole(string $role): void
    {
        if (!in_array($role, ['Admin', 'User'], true)) {
            throw new \InvalidArgumentException('Invalid role.');
        }
    }
}
