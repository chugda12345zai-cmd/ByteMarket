<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$cart = $_SESSION['cart'] ?? [];
if (!$cart) {
    header('Location: cart.php');
    exit;
}

$errors = [];
$successOrder = null;
$name = '';
$email = '';

// Токен защищает форму от случайной отправки с другого сайта.
if (empty($_SESSION['checkout_csrf'])) {
    $_SESSION['checkout_csrf'] = bin2hex(random_bytes(32));
}

/** Формирует актуальный состав корзины по данным MySQL. */
function build_checkout_items(array $cart): array
{
    $items = [];
    $total = 0.0;

    foreach ($cart as $productId => $quantity) {
        $productId = (int) $productId;
        $quantity = max(1, min(99, (int) $quantity));
        $product = find_product($productId);

        if (!$product) {
            throw new RuntimeException('Один из товаров больше недоступен. Обнови корзину.');
        }

        $stock = (int) ($product['stock'] ?? 0);
        if ($stock < $quantity) {
            throw new RuntimeException('Недостаточно товара «' . (string) $product['name'] . '» на складе.');
        }

        $product['quantity'] = $quantity;
        $product['line_total'] = (float) $product['price'] * $quantity;
        $items[] = $product;
        $total += $product['line_total'];
    }

    if (!$items) {
        throw new RuntimeException('Корзина пуста. Добавь товары перед оформлением.');
    }

    return [$items, $total];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $submittedToken = (string) ($_POST['csrf_token'] ?? '');

    if (!hash_equals((string) $_SESSION['checkout_csrf'], $submittedToken)) {
        $errors[] = 'Не удалось проверить форму. Обнови страницу и попробуй ещё раз.';
    }

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors[] = 'Укажи имя длиной от 2 до 100 символов.';
    }

    if (mb_strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Укажи корректный адрес электронной почты длиной не более 190 символов.';
    }

    if (!$errors) {
        $pdo = null;

        try {
            [$items, $total] = build_checkout_items($cart);
            $pdo = get_database_connection();
            $pdo->beginTransaction();

            $orderStatement = $pdo->prepare(
                'INSERT INTO orders (user_id, customer_name, customer_email, total, status)
                 VALUES (NULL, :customer_name, :customer_email, :total, \'new\')'
            );
            $orderStatement->execute([
                'customer_name' => $name,
                'customer_email' => $email,
                'total' => number_format($total, 2, '.', ''),
            ]);

            $orderId = (int) $pdo->lastInsertId();
            $itemStatement = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price)
                 VALUES (:order_id, :product_id, :product_name, :quantity, :unit_price)'
            );

            foreach ($items as $item) {
                $itemStatement->execute([
                    'order_id' => $orderId,
                    'product_id' => (int) $item['id'],
                    'product_name' => (string) $item['name'],
                    'quantity' => (int) $item['quantity'],
                    'unit_price' => number_format((float) $item['price'], 2, '.', ''),
                ]);
            }

            $pdo->commit();

            $_SESSION['cart'] = [];
            $_SESSION['checkout_csrf'] = bin2hex(random_bytes(32));
            $successOrder = [
                'id' => $orderId,
                'name' => $name,
                'items_count' => array_sum(array_map(static fn(array $item): int => (int) $item['quantity'], $items)),
                'total' => $total,
            ];
        } catch (Throwable $exception) {
            if ($pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            // Подробности остаются в логах сервера, посетителю показываем безопасное сообщение.
            error_log('ByteMarket checkout error: ' . $exception->getMessage());
            $errors[] = $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Не удалось сохранить заказ. Проверь подключение к базе данных и попробуй ещё раз.';
        }
    }
}

$pageTitle = 'Оформление заказа — ByteMarket';
require __DIR__ . '/includes/header.php';
?>
<section class="simple-page container">
    <div class="eyebrow">ПОСЛЕДНИЙ ШАГ</div>
    <h1>Оформление <span class="muted-title">заказа</span></h1>

    <?php if ($successOrder !== null): ?>
        <div class="success-panel">
            <span class="success-mark">✓</span>
            <h2>Учебный заказ сохранён</h2>
            <p>Спасибо, <?= e($successOrder['name']) ?>! Заказ №<?= (int) $successOrder['id'] ?> записан в базу данных MySQL.</p>
            <p>Количество товаров: <?= (int) $successOrder['items_count'] ?>.</p>
            <p>Сумма заказа: <strong><?= money($successOrder['total']) ?></strong>.</p>
            <p class="demo-note">Это учебный проект: оплата не подключена, реальные платежи не выполняются.</p>
            <a class="btn btn-primary" href="index.php">Вернуться на главную</a>
        </div>
    <?php else: ?>
        <div class="checkout-panel">
            <div class="notice-box">Это учебная форма. Не вводи реальные платёжные данные: оплата на сайте не подключена. Для проверки используй тестовые имя и электронную почту.</div>

            <?php if ($errors): ?>
                <div class="error-box" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <p><?= e($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" class="checkout-form">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['checkout_csrf']) ?>">
                <label>Имя
                    <input name="name" value="<?= e($name) ?>" required minlength="2" maxlength="100" autocomplete="name" placeholder="Например, Иван Тест">
                </label>
                <label>Электронная почта
                    <input type="email" name="email" value="<?= e($email) ?>" required maxlength="190" autocomplete="email" placeholder="test@example.com">
                </label>
                <button class="btn btn-primary" type="submit">Подтвердить учебный заказ</button>
            </form>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
