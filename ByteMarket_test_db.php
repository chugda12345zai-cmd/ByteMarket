<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

header('Content-Type: text/plain; charset=utf-8');

try {
    $pdo = get_database_connection();
    $productsCount = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    $categoriesCount = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();

    echo "ByteMarket: connection successful!\n";
    echo "Database: bytemarket\n";
    echo "Products: {$productsCount}\n";
    echo "Categories: {$categoriesCount}\n";
} catch (Throwable $error) {
    http_response_code(500);
    echo "Database connection failed.\n";
    echo "Check config/database.php and make sure MySQL is running.\n";
    echo "Technical details: " . $error->getMessage() . "\n";
}
