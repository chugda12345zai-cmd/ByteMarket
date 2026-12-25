<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
$id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
if (!$id || !find_product((int) $id)) {
    header('Location: index.php?message=invalid');
    exit;
}
$_SESSION['cart'] ??= [];
$_SESSION['cart'][(int) $id] = min(99, (int) ($_SESSION['cart'][(int) $id] ?? 0) + 1);
header('Location: cart.php?added=1');
exit;
