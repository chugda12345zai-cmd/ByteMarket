<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/products.php';

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(int|float $amount): string
{
    return number_format((float) $amount, 0, ',', ' ') . ' ₽';
}

function cart_count(): int
{
    $count = 0;
    foreach ($_SESSION['cart'] ?? [] as $quantity) {
        $count += (int) $quantity;
    }
    return $count;
}

function find_product(int $id): ?array
{
    if ($id < 1) {
        return null;
    }

    return get_catalog_product($id);
}
