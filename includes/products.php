<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/** Возвращает короткий код визуального оформления по категории товара. */
function product_visual_code(string $category): string
{
    $visuals = [
        'Видеокарты' => 'GPU',
        'Процессоры' => 'CPU',
        'Оперативная память' => 'RAM',
        'Накопители' => 'SSD',
        'Материнские платы' => 'MB',
        'Охлаждение' => 'COOL',
        'Блоки питания' => 'PSU',
        'Корпуса' => 'CASE',
    ];

    return $visuals[$category] ?? 'PC';
}

/** Преобразует строку MySQL в формат, используемый шаблонами сайта. */
function normalize_product(array $row): array
{
    $category = (string) ($row['category'] ?? 'Комплектующие');

    return [
        'id' => (int) $row['id'],
        'name' => (string) $row['name'],
        'category' => $category,
        'brand' => (string) $row['brand'],
        'price' => (float) $row['price'],
        'old_price' => $row['old_price'] !== null ? (float) $row['old_price'] : null,
        'tag' => '',
        'visual' => product_visual_code($category),
        'description' => (string) ($row['description'] ?? ''),
        'image_path' => $row['image_path'] !== null ? (string) $row['image_path'] : null,
        'stock' => (int) ($row['stock'] ?? 0),
    ];
}

/** Получает все товары из MySQL для главной страницы и каталога. */
function get_catalog_products(): array
{
    $sql = <<<'SQL'
        SELECT
            p.id,
            p.name,
            c.name AS category,
            p.brand,
            p.price,
            p.old_price,
            p.description,
            p.image_path,
            p.stock
        FROM products AS p
        INNER JOIN categories AS c ON c.id = p.category_id
        ORDER BY p.id ASC
    SQL;

    $rows = get_database_connection()->query($sql)->fetchAll();
    return array_map('normalize_product', $rows);
}

/** Получает один товар по ID. */
function get_catalog_product(int $id): ?array
{
    $sql = <<<'SQL'
        SELECT
            p.id,
            p.name,
            c.name AS category,
            p.brand,
            p.price,
            p.old_price,
            p.description,
            p.image_path,
            p.stock
        FROM products AS p
        INNER JOIN categories AS c ON c.id = p.category_id
        WHERE p.id = :id
        LIMIT 1
    SQL;

    $statement = get_database_connection()->prepare($sql);
    $statement->execute(['id' => $id]);
    $row = $statement->fetch();

    return $row ? normalize_product($row) : null;
}

/** Получает категории из MySQL для фильтра каталога. */
function product_categories(): array
{
    $rows = get_database_connection()
        ->query('SELECT name FROM categories ORDER BY id ASC')
        ->fetchAll(PDO::FETCH_COLUMN);

    return array_merge(['Все комплектующие'], $rows);
}
