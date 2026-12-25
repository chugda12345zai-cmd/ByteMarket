<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$product = find_product((int) ($_GET['id'] ?? 0));
if (!$product) {
    http_response_code(404);
    $pageTitle = 'Товар не найден — ByteMarket';
    require __DIR__ . '/includes/header.php';
    echo '<section class="simple-page container"><h1>Товар не найден</h1><p>В каталоге нет такой позиции.</p><a class="btn btn-primary" href="index.php#catalog">Вернуться в каталог</a></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
$pageTitle = $product['name'] . ' — ByteMarket';
require __DIR__ . '/includes/header.php';
?>
<section class="simple-page container">
    <a class="back-link" href="index.php#catalog">← Назад в каталог</a>
    <div class="product-detail">
        <div class="product-visual detail-visual visual-<?= e(strtolower($product['visual'])) ?>">
            <?php if (!empty($product['image_path'])): ?>
                <img class="product-real-image product-real-image-detail" src="<?= e($product['image_path']) ?>" alt="<?= e($product['name']) ?>">
            <?php else: ?>
                <span class="visual-code"><?= e($product['visual']) ?></span><span class="visual-caption"><?= e($product['brand']) ?></span>
            <?php endif; ?>
        </div>
        <div class="detail-copy">
            <div class="eyebrow"><?= e($product['category']) ?></div>
            <h1><?= e($product['name']) ?></h1>
            <p><?= e($product['description']) ?></p>
            <div class="detail-price"><?= money($product['price']) ?></div>
            <p class="demo-note">Бренд: <?= e($product['brand']) ?> · В наличии: <?= (int) $product['stock'] ?> шт.</p>
            <form action="add_to_cart.php" method="post"><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><button class="btn btn-primary" type="submit">Добавить в корзину <span>＋</span></button></form>
            <p class="demo-note">Учебная демонстрационная карточка товара.</p>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
