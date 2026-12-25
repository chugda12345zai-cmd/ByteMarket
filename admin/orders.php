<?php
declare(strict_types=1);
require_once __DIR__ . '/_init.php';
admin_require_login();
$db = admin_db();
$status = trim((string) ($_GET['status'] ?? ''));
$search = trim((string) ($_GET['q'] ?? ''));
$allowedStatuses = ['new', 'processing', 'completed', 'cancelled'];
$where = [];
$params = [];
if ($status !== '' && in_array($status, $allowedStatuses, true)) {
    $where[] = 'status = :status';
    $params['status'] = $status;
}
if ($search !== '') {
    $where[] = '(CAST(id AS CHAR) = :order_id OR customer_name LIKE :search_name OR customer_email LIKE :search_email)';
    $params['order_id'] = $search;
    $params['search_name'] = '%' . $search . '%';
    $params['search_email'] = '%' . $search . '%';
}
$sql = 'SELECT id, customer_name, customer_email, total, status, created_at FROM orders';
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY created_at DESC, id DESC LIMIT 200';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();
admin_render_header('Заказы');
?>
<section class="page-heading"><div><p class="eyebrow">ОБРАБОТКА ПОКУПОК</p><h1>Все <span>заказы</span></h1><p class="muted">Данные загружаются напрямую из таблицы MySQL <code>orders</code>.</p></div><a class="button button-quiet" href="index.php">← Обзор</a></section>
<section class="panel">
<form method="get" class="filters"><label>Поиск<input type="search" name="q" value="<?= admin_e($search) ?>" placeholder="Номер, имя или email"></label><label>Статус<select name="status"><option value="">Все статусы</option><?php foreach ($allowedStatuses as $item): ?><option value="<?= admin_e($item) ?>" <?= $status === $item ? 'selected' : '' ?>><?= admin_e(admin_status_label($item)) ?></option><?php endforeach; ?></select></label><button class="button button-primary" type="submit">Применить</button><a class="button button-quiet" href="orders.php">Сбросить</a></form>
<div class="panel-heading"><h2>Найдено заказов: <?= count($orders) ?></h2><span class="muted small">Показаны последние 200 записей</span></div>
<?php if (!$orders): ?><div class="empty-state">По заданным условиям заказов не найдено.</div><?php else: ?>
<div class="table-scroll"><table><thead><tr><th>№</th><th>Покупатель</th><th>Сумма</th><th>Статус</th><th>Создан</th><th>Действие</th></tr></thead><tbody>
<?php foreach ($orders as $order): ?><tr><td><strong>#<?= (int) $order['id'] ?></strong></td><td><strong><?= admin_e($order['customer_name']) ?></strong><small><?= admin_e($order['customer_email']) ?></small></td><td class="price-cell"><?= admin_money($order['total']) ?></td><td><span class="status status-<?= admin_e($order['status']) ?>"><?= admin_e(admin_status_label((string) $order['status'])) ?></span></td><td><?= admin_e($order['created_at']) ?></td><td><a class="button button-small" href="order.php?id=<?= (int) $order['id'] ?>">Подробнее</a></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section>
<?php admin_render_footer(); ?>
