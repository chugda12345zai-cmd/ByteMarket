<?php
declare(strict_types=1);
require_once __DIR__ . '/_init.php';
admin_require_login();
$db = admin_db();

$query = trim((string) ($_GET['q'] ?? ''));
$categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT) ?: 0;
$categories = $db->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

$sql = 'SELECT p.id, p.name, p.brand, p.price, p.old_price, p.stock, p.image_path, c.name AS category_name
        FROM products p INNER JOIN categories c ON c.id = p.category_id';
$where = [];
$params = [];
if ($query !== '') {
    $where[] = '(p.name LIKE :name_search OR p.brand LIKE :brand_search)';
    $params['name_search'] = '%' . $query . '%';
    $params['brand_search'] = '%' . $query . '%';
}
if ($categoryId > 0) {
    $where[] = 'p.category_id = :category_id';
    $params['category_id'] = $categoryId;
}
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY p.id DESC LIMIT 300';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$messages = [
    'created' => 'Товар успешно добавлен.',
    'updated' => 'Изменения товара сохранены.',
    'deleted' => 'Товар удалён из каталога.',
];
$notice = $messages[(string) ($_GET['notice'] ?? '')] ?? '';

admin_render_header('Товары');
?>
<section class="page-heading">
    <div><p class="eyebrow">УПРАВЛЕНИЕ КАТАЛОГОМ</p><h1>Товары <span>магазина</span></h1><p class="muted">Добавляй комплектующие, меняй характеристики и загружай изображения.</p></div>
    <a class="button button-primary" href="product_form.php">+ Добавить товар</a>
</section>
<?php if ($notice !== ''): ?><div class="alert alert-success"><?= admin_e($notice) ?></div><?php endif; ?>
<section class="panel">
    <form method="get" class="filters">
        <label>Поиск по названию или бренду<input type="search" name="q" value="<?= admin_e($query) ?>" placeholder="Например, GeForce или AMD"></label>
        <label>Категория<select name="category"><option value="0">Все категории</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= admin_e($category['name']) ?></option><?php endforeach; ?></select></label>
        <button class="button button-primary" type="submit">Найти</button>
        <a class="button button-quiet" href="products.php">Сбросить</a>
    </form>
    <div class="panel-heading"><h2>Найдено товаров: <?= count($products) ?></h2><span class="muted small">Показаны до 300 позиций</span></div>
    <?php if (!$products): ?>
        <div class="empty-state">Товары не найдены. Измени условия поиска или добавь новую позицию.</div>
    <?php else: ?>
    <div class="table-scroll"><table class="products-table"><thead><tr><th>Изображение</th><th>Товар</th><th>Категория</th><th>Цена</th><th>Остаток</th><th>Действия</th></tr></thead><tbody>
    <?php foreach ($products as $product): $imageUrl = admin_product_image_url($product['image_path'] !== null ? (string) $product['image_path'] : null); ?>
        <tr>
            <td><?php if ($imageUrl): ?><img class="product-thumb" src="<?= admin_e($imageUrl) ?>" alt="<?= admin_e($product['name']) ?>"><?php else: ?><span class="product-thumb product-thumb-empty">IMG</span><?php endif; ?></td>
            <td><strong><?= admin_e($product['name']) ?></strong><small><?= admin_e($product['brand']) ?> · ID <?= (int) $product['id'] ?></small></td>
            <td><?= admin_e($product['category_name']) ?></td>
            <td class="price-cell"><?= admin_money($product['price']) ?><?php if ($product['old_price'] !== null): ?><small><s><?= admin_money($product['old_price']) ?></s></small><?php endif; ?></td>
            <td><?= (int) $product['stock'] ?> шт.</td>
            <td><div class="row-actions"><a class="button button-small" href="product_form.php?id=<?= (int) $product['id'] ?>">Изменить</a><form method="post" action="product_delete.php" onsubmit="return confirm('Удалить выбранный товар? История заказов сохранит название и цену позиции.');"><input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int) $product['id'] ?>"><button class="button button-small button-danger" type="submit">Удалить</button></form></div></td>
        </tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
</section>
<?php admin_render_footer(); ?>
