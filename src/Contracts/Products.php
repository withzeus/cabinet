<?php

declare(strict_types=1);

namespace App\Contracts;

interface Products
{
    public function paginate(
        int $page,
        int $perPage,
        string $sort,
        string $direction,
        string $search = '',
    ): array;
    public function find(int $id): ?array;
    public function findBySlug(string $slug): ?array;
    public function create(array $data): int;
    public function update(int $id, array $data): bool;
    public function delete(int $id): bool;
}
