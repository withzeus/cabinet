<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class TransactionRepository
{
    public function __construct(private PDO $db)
    {
    }
    public function create(array $data): int
    {
        $s = $this->db->prepare(
            'INSERT INTO transactions (public_id, user_id, product_id, product_name, quantity, unit_price, total_amount, request_key) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        );
        $data['public_id'] = \App\Domain\ReceiptId::generate();
        $s->execute(
            array_map(fn ($key) => $data[$key], [
                'public_id',
                'user_id',
                'product_id',
                'product_name',
                'quantity',
                'unit_price',
                'total_amount',
                'request_key',
            ]),
        );

        return (int) $this->db->lastInsertId();
    }
    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM transactions WHERE id = ?');
        $s->execute([$id]);

        return $s->fetch() ?: null;
    }
    public function byRequest(int $userId, string $key): ?array
    {
        $s = $this->db->prepare('SELECT * FROM transactions WHERE user_id = ? AND request_key = ?');
        $s->execute([$userId, $key]);

        return $s->fetch() ?: null;
    }
    public function findForUser(string $uuid, int $userId): ?array
    {
        $s = $this->db->prepare('SELECT * FROM transactions WHERE public_id = ? AND user_id = ?');
        $s->execute([$uuid, $userId]);

        return $s->fetch() ?: null;
    }
    public function forUser(int $userId, int $page = 1): array
    {
        $offset = (max(1, $page) - 1) * 20;
        $s = $this->db->prepare(
            "SELECT * FROM transactions WHERE user_id = ? ORDER BY id DESC LIMIT 20 OFFSET $offset",
        );
        $s->execute([$userId]);

        return $s->fetchAll();
    }
    // Maintenance-only CRUD. Never exposed as public sale-editing endpoints.
    public function updateNote(int $id, string $note): void
    {
        if (mb_strlen($note) > 255) {
            throw new \InvalidArgumentException('Note too long.');
        }
        $s = $this->db->prepare('UPDATE transactions SET note = ? WHERE id = ?');
        $s->execute([$note, $id]);
    }
    public function delete(int $id): void
    {
        $s = $this->db->prepare('DELETE FROM transactions WHERE id = ?');
        $s->execute([$id]);
    }
}
