<?php

declare(strict_types=1);

namespace App\Domain;

final class ProductValidator
{
    public function validate(array $input): array
    {
        $errors = [];
        $name = is_string($input['name'] ?? null) ? trim($input['name']) : '';
        $price =
            is_string($input['price'] ?? null) ||
            is_int($input['price'] ?? null) ||
            is_float($input['price'] ?? null)
                ? trim((string) $input['price'])
                : '';
        $quantity =
            is_string($input['quantity_available'] ?? null) ||
            is_int($input['quantity_available'] ?? null)
                ? (string) $input['quantity_available']
                : '';
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['name'] = 'Enter a product name between 1 and 100 characters.';
        }
        try {
            $mills = Money::mills($price);
            if ($mills <= 0) {
                throw new \InvalidArgumentException();
            }
        } catch (\InvalidArgumentException) {
            $errors['price'] =
                'Enter a price from 0.001 to 999999.999, with at most 3 decimal places.';
        }
        if (!preg_match('/^\d{1,7}$/D', $quantity) || (int) $quantity > 1000000) {
            $errors['quantity_available'] =
                'Enter a whole-number stock quantity from 0 to 1,000,000.';
        }

        return [
            $errors,
            [
                'name' => $name,
                'price' => isset($errors['price']) ? $price : Money::decimal($mills),
                'quantity_available' => (int) $quantity,
            ],
        ];
    }
}
