<?php

declare(strict_types=1);

namespace App\Contracts;

interface Purchases
{
    public function purchase(
        int $userId,
        int $productId,
        mixed $quantity,
        string $requestKey,
    ): array;
}
