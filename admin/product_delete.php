<?php
declare(strict_types=1);
require_once __DIR__ . '/_init.php';
admin_require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Метод не поддерживается.');
}
admin_verify_csrf();
$productId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$productId || $productId < 1) {
    http_response_code(400);
    exit('Некорректный ID товара.');
}

$db = admin_db();
$stmt = $db->prepare('SELECT image_path FROM products WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $productId]);
$product = $stmt->fetch();
if (!$product) {
    header('Location: products.php');
    exit;
}

try {
    $delete = $db->prepare('DELETE FROM products WHERE id = :id');
    $delete->execute(['id' => $productId]);
    admin_delete_product_image($product['image_path'] !== null ? (string) $product['image_path'] : null);
    header('Location: products.php?notice=deleted');
    exit;
} catch (Throwable $exception) {
    error_log('ByteMarket product delete error: ' . $exception->getMessage());
    http_response_code(500);
    exit('Не удалось удалить товар. Проверь подключение к базе данных.');
}
