<?php

declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function money(string $value): string
{
    return \App\Domain\Money::display($value);
}
function csrf(): string
{
    return '<input type="hidden" name="_csrf" value="' . e($_SESSION['csrf'] ?? '') . '">';
}
function productArt(string $name): string
{
    return match (strtolower($name)) {
        'coke' => 'cola',
        'pepsi' => 'pepsi',
        'water' => 'water',
        default => 'original',
    };
}
