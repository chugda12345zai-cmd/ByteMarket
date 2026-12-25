<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Корзина — ByteMarket';
$cart = $_SESSION['cart'] ?? [];
$items = [];
$total = 0;
foreach ($cart as $id => $quantity) {
    $product = find_product((int) $id);
    if (!$product) continue;
    $quantity = max(1, (int) $quantity);
    $product['quantity'] = $quantity;
    $product['line_total'] = $quantity * (int) $product['price'];
    $items[] = $product;
    $total += $product['line_total'];
}
require __DIR__ . '/includes/header.php';
?>
<section class="simple-page container"><div class="eyebrow">ТВОЙ ВЫБОР</div><h1>Корзина <span class="muted-title">покупок</span></h1>
<?php if (!$items): ?><div class="empty-cart"><div class="empty-cart-icon">▣</div><h2>Корзина пока пуста</h2><p>Добавь комплектующие из каталога, и они появятся здесь.</p><a class="btn btn-primary" href="index.php#catalog">Перейти в каталог</a></div>
<?php else: ?><div class="cart-layout"><div class="cart-items"><?php foreach ($items as $item): ?><article class="cart-item"><div class="cart-item-visual visual-<?= e(strtolower($item['visual'])) ?>"><?= e($item['visual']) ?></div><div class="cart-item-main"><span class="product-category"><?= e($item['category']) ?></span><h3><?= e($item['name']) ?></h3><span><?= $item['quantity'] ?> шт. × <?= money($item['price']) ?></span></div><strong><?= money($item['line_total']) ?></strong><form method="post" action="remove_from_cart.php"><input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>"><button class="remove-button" type="submit" aria-label="Удалить товар">×</button></form></article><?php endforeach; ?></div><aside class="cart-summary"><h2>Ваш заказ</h2><div><span>Товаров</span><b><?= cart_count() ?> шт.</b></div><div class="summary-total"><span>Итого</span><strong><?= money($total) ?></strong></div><a class="btn btn-primary btn-full" href="checkout.php">Перейти к оформлению</a><p class="demo-note">Демонстрационная корзина, без оплаты.</p></aside></div><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
