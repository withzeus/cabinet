<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Products;
use App\Domain\ProductSlug;
use PDO;

final class ProductRepository implements Products
{
    public function __construct(private PDO $db)
    {
    }

    public function paginate(
        int $page,
        int $perPage,
        string $sort,
        string $direction,
        string $search = '',
    ): array {
        $sort = in_array($sort, ['name', 'price', 'quantity_available', 'id'], true)
            ? $sort
            : 'name';
        $direction = $direction === 'desc' ? 'DESC' : 'ASC';
        $perPage = max(1, min(48, $perPage));
        $where = 'active = 1';
        $params = [];
        if ($search !== '') {
            $where .= ' AND name LIKE ?';
            $params[] = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';
            $where .= " ESCAPE '!'";
        }
        $count = $this->db->prepare("SELECT COUNT(*) FROM products WHERE $where");
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare(
            "SELECT * FROM products WHERE $where ORDER BY $sort $direction, id ASC LIMIT $perPage OFFSET $offset",
        );
        $stmt->execute($params);

        return [
            'items' => $stmt->fetchAll(),
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'pages' => $pages,
        ];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE id = ? AND active = 1');
        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE slug = ? AND active = 1');
        $stmt->execute([$slug]);

        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO products (name, slug, price, quantity_available) VALUES (?, ?, ?, ?)',
        );
        $base = ProductSlug::base($data['name']);
        for ($attempt = 0; $attempt < 1000; $attempt++) {
            try {
                $stmt->execute([
                    $data['name'],
                    ProductSlug::candidate($base, $attempt),
                    $data['price'],
                    $data['quantity_available'],
                ]);

                return (int) $this->db->lastInsertId();
            } catch (\PDOException $exception) {
                // A unique constraint also handles two Admins creating the same name concurrently.
                if (($exception->errorInfo[1] ?? null) !== 1062) {
                    throw $exception;
                }
            }
        }
        throw new \RuntimeException('Could not allocate a unique product slug.');
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE products SET name = ?, price = ?, quantity_available = ? WHERE id = ? AND active = 1',
        );
        $stmt->execute([$data['name'], $data['price'], $data['quantity_available'], $id]);

        return $stmt->rowCount() > 0 || $this->find($id) !== null;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE products SET active = 0 WHERE id = ? AND active = 1');
        $stmt->execute([$id]);

        return $stmt->rowCount() > 0;
    }
}
