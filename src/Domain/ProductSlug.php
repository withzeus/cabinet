<?php

declare(strict_types=1);

namespace App\Domain;

final class ProductSlug
{
    public static function base(string $name): string
    {
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
        $slug = rtrim(substr($slug, 0, 100), '-') ?: 'drink';

        // Numeric-only names must not collide with legacy ID routes.
        return preg_match('/^\d+$/D', $slug) ? 'drink-' . $slug : $slug;
    }

    public static function candidate(string $base, int $attempt): string
    {
        return $base . ($attempt === 0 ? '' : '-' . ($attempt + 1));
    }
}
