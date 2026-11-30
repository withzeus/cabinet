<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Purchases;
use App\Domain\Money;
use App\Http\HttpException;
use App\Repositories\TransactionRepository;
use PDO;

final class PurchaseService implements Purchases
{
    public function __construct(private PDO $db, private TransactionRepository $transactions)
    {
    }

    public function purchase(
        int $userId,
        int $productId,
        mixed $quantity,
        string $requestKey,
    ): array {
        if (
            (!is_int($quantity) && !is_string($quantity)) ||
            !preg_match('/^[1-9]\d{0,4}$/D', (string) $quantity) ||
            (int) $quantity > 10000
        ) {
            throw new HttpException(422, 'Enter a quantity between 1 and 10,000.', [
                'quantity' => 'Quantity must be a positive whole number, up to 10,000.',
            ]);
        }
        if (!preg_match('/^[A-Za-z0-9_-]{16,64}$/D', $requestKey)) {
            throw new HttpException(422, 'A valid purchase request key is required.');
        }
        $quantity = (int) $quantity;
        $existing = $this->transactions->byRequest($userId, $requestKey);
        if ($existing) {
            return $this->replay($existing, $productId, $quantity);
        }
        $this->db->beginTransaction();
        try {
            $s = $this->db->prepare(
                'SELECT * FROM products WHERE id = ? AND active = 1 FOR UPDATE',
            );
            $s->execute([$productId]);
            $product = $s->fetch();
            if (!$product) {
                throw new HttpException(404, 'This product is no longer available.');
            }
            $existing = $this->transactions->byRequest($userId, $requestKey);
            if ($existing) {
                $result = $this->replay($existing, $productId, $quantity);
                $this->db->commit();

                return $result;
            }
            if ((int) $product['quantity_available'] < $quantity) {
                throw new HttpException(
                    409,
                    'There is not enough stock for this purchase. Please choose a smaller quantity.',
                );
            }
            $s = $this->db->prepare(
                'UPDATE products SET quantity_available = quantity_available - ? WHERE id = ?',
            );
            $s->execute([$quantity, $productId]);
            $id = $this->transactions->create([
                'user_id' => $userId,
                'product_id' => $productId,
                'product_name' => $product['name'],
                'quantity' => $quantity,
                'unit_price' => $product['price'],
                'total_amount' => Money::decimal(Money::mills($product['price']) * $quantity),
                'request_key' => $requestKey,
            ]);
            $result = $this->transactions->find($id);
            $this->db->commit();

            return $result + ['replayed' => false];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($e instanceof \PDOException && $e->getCode() === '23000') {
                $existing = $this->transactions->byRequest($userId, $requestKey);
                if ($existing) {
                    return $this->replay($existing, $productId, $quantity);
                }
            }
            throw $e;
        }
    }

    private function replay(array $record, int $productId, int $quantity): array
    {
        if ((int) $record['product_id'] !== $productId || (int) $record['quantity'] !== $quantity) {
            throw new HttpException(
                409,
                'This request key was already used for a different purchase.',
            );
        }

        return $record + ['replayed' => true];
    }
}
