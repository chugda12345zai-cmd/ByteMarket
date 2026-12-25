<?php
declare(strict_types=1);
require_once __DIR__ . '/_init.php';
admin_require_login();
$db = admin_db();
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$orderId || $orderId < 1) {
    http_response_code(400);
    exit('Некорректный номер заказа.');
}
$allowedStatuses = ['new', 'processing', 'completed', 'cancelled'];
$notice = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $newStatus = (string) ($_POST['status'] ?? '');
    if (!in_array($newStatus, $allowedStatuses, true)) {
        $error = 'Выбран недопустимый статус.';
    } else {
        $update = $db->prepare('UPDATE orders SET status = :status WHERE id = :id');
        $update->execute(['status' => $newStatus, 'id' => $orderId]);
        $notice = 'Статус заказа обновлён.';
    }
}
$orderStmt = $db->prepare('SELECT id, customer_name, customer_email, total, status, created_at FROM orders WHERE id = :id LIMIT 1');
$orderStmt->execute(['id' => $orderId]);
$order = $orderStmt->fetch();
if (!$order) {
    http_response_code(404);
    exit('Заказ не найден.');
}
$itemStmt = $db->prepare('SELECT product_id, product_name, quantity, unit_price FROM order_items WHERE order_id = :id ORDER BY id ASC');
$itemStmt->execute(['id' => $orderId]);
$items = $itemStmt->fetchAll();
admin_render_header('Заказ #' . $orderId);
?>
<section class="page-heading"><div><p class="eyebrow">ЗАКАЗ №<?= (int) $order['id'] ?></p><h1>Детали <span>заказа</span></h1><p class="muted">Покупатель, состав заказа и изменение статуса.</p></div><a class="button button-quiet" href="orders.php">← Ко всем заказам</a></section>
<?php if ($notice !== ''): ?><div class="alert alert-success"><?= admin_e($notice) ?></div><?php endif; ?>
<?php if ($error !== ''): ?><div class="alert alert-error"><?= admin_e($error) ?></div><?php endif; ?>
<div class="detail-grid"><section class="panel"><div class="panel-heading"><div><p class="eyebrow">ПОКУПАТЕЛЬ</p><h2><?= admin_e($order['customer_name']) ?></h2></div><span class="status status-<?= admin_e($order['status']) ?>"><?= admin_e(admin_status_label((string) $order['status'])) ?></span></div>
<dl class="info-list"><div><dt>Электронная почта</dt><dd><?= admin_e($order['customer_email']) ?></dd></div><div><dt>Дата создания</dt><dd><?= admin_e($order['created_at']) ?></dd></div><div><dt>Итоговая сумма</dt><dd class="price-cell"><?= admin_money($order['total']) ?></dd></div></dl>
<form method="post" class="status-form"><input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><label>Изменить статус<select name="status"><?php foreach ($allowedStatuses as $item): ?><option value="<?= admin_e($item) ?>" <?= $order['status'] === $item ? 'selected' : '' ?>><?= admin_e(admin_status_label($item)) ?></option><?php endforeach; ?></select></label><button class="button button-primary" type="submit">Сохранить статус</button></form></section>
<section class="panel"><div class="panel-heading"><div><p class="eyebrow">СОСТАВ ПОКУПКИ</p><h2>Товары в заказе</h2></div></div>
<?php if (!$items): ?><div class="empty-state">Для этого заказа состав не найден.</div><?php else: ?><div class="table-scroll"><table><thead><tr><th>Товар</th><th>Кол-во</th><th>Цена</th><th>Сумма</th></tr></thead><tbody><?php $calculated = 0.0; foreach ($items as $item): $line = (float) $item['unit_price'] * (int) $item['quantity']; $calculated += $line; ?><tr><td><?= admin_e($item['product_name']) ?><small>ID товара: <?= $item['product_id'] === null ? 'удалён' : (int) $item['product_id'] ?></small></td><td><?= (int) $item['quantity'] ?></td><td><?= admin_money($item['unit_price']) ?></td><td><?= admin_money($line) ?></td></tr><?php endforeach; ?></tbody><tfoot><tr><th colspan="3">Итого</th><th><?= admin_money($calculated) ?></th></tr></tfoot></table></div><?php endif; ?></section></div>
<?php admin_render_footer(); ?>
