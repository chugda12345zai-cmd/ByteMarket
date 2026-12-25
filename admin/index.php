<?php
declare(strict_types=1);
require_once __DIR__ . '/_init.php';
admin_require_login();
$db = admin_db();

$stats = [
    'orders' => (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'new' => (int) $db->query("SELECT COUNT(*) FROM orders WHERE status = 'new'")->fetchColumn(),
    'products' => (int) $db->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'revenue' => (float) $db->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status IN ('processing','completed')")->fetchColumn(),
];
$recent = $db->query('SELECT id, customer_name, customer_email, total, status, created_at FROM orders ORDER BY created_at DESC, id DESC LIMIT 8')->fetchAll();
admin_render_header('Обзор');
?>
<section class="page-heading"><div><p class="eyebrow">УПРАВЛЕНИЕ МАГАЗИНОМ</p><h1>Панель <span>управления</span></h1><p class="muted">Краткая статистика и последние заказы ByteMarket.</p></div><a class="button button-primary" href="orders.php">Все заказы →</a></section>
<section class="stat-grid">
    <article class="stat-card"><span>Всего заказов</span><strong><?= $stats['orders'] ?></strong><small>Все записи в MySQL</small></article>
    <article class="stat-card"><span>Новые заказы</span><strong><?= $stats['new'] ?></strong><small>Ожидают обработки</small></article>
    <article class="stat-card"><span>Товары в каталоге</span><strong><?= $stats['products'] ?></strong><small>Записи таблицы products</small></article>
    <article class="stat-card"><span>Сумма активных заказов</span><strong><?= admin_money($stats['revenue']) ?></strong><small>В обработке и завершённые</small></article>
</section>
<section class="panel"><div class="panel-heading"><div><p class="eyebrow">ПОСЛЕДНИЕ ПОКУПКИ</p><h2>Недавние заказы</h2></div><a class="text-link" href="orders.php">Открыть все →</a></div>
<?php if (!$recent): ?><div class="empty-state">Пока заказов нет. Оформленные через магазин заказы появятся здесь.</div><?php else: ?>
<div class="table-scroll"><table><thead><tr><th>Заказ</th><th>Покупатель</th><th>Сумма</th><th>Статус</th><th>Дата</th><th></th></tr></thead><tbody>
<?php foreach ($recent as $order): ?><tr><td>#<?= (int) $order['id'] ?></td><td><strong><?= admin_e($order['customer_name']) ?></strong><small><?= admin_e($order['customer_email']) ?></small></td><td><?= admin_money($order['total']) ?></td><td><span class="status status-<?= admin_e($order['status']) ?>"><?= admin_e(admin_status_label((string) $order['status'])) ?></span></td><td><?= admin_e($order['created_at']) ?></td><td><a class="text-link" href="order.php?id=<?= (int) $order['id'] ?>">Открыть</a></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section>
<div class="quick-links"><a class="quick-card" href="orders.php"><b>Заказы</b><span>Просмотр заказов, состава покупок и изменение статусов →</span></a><a class="quick-card" href="products.php"><b>Товары</b><span>Добавление, редактирование, удаление и загрузка изображений →</span></a></div>
<?php admin_render_footer(); ?>
