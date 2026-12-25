<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    if ($id) {
        unset($_SESSION['cart'][(int) $id]);
    }
}
header('Location: cart.php');
exit;
