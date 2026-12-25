<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('bytemarket_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/ByteMarket/admin',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function admin_db(): PDO
{
    return get_database_connection();
}

function admin_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function admin_money(mixed $amount): string
{
    return number_format((float) $amount, 0, ',', ' ') . ' ₽';
}

function admin_csrf_token(): string
{
    if (empty($_SESSION['admin_csrf'])) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['admin_csrf'];
}

function admin_verify_csrf(): void
{
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    $known = (string) ($_SESSION['admin_csrf'] ?? '');
    if ($known === '' || !hash_equals($known, $submitted)) {
        http_response_code(400);
        exit('Не удалось проверить запрос. Обновите страницу и повторите действие.');
    }
}

function admin_is_logged_in(): bool
{
    return isset($_SESSION['admin_user']['id']) && (int) $_SESSION['admin_user']['id'] > 0;
}

function admin_require_login(): void
{
    if (!admin_is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function admin_status_label(string $status): string
{
    return [
        'new' => 'Новый',
        'processing' => 'В обработке',
        'completed' => 'Завершён',
        'cancelled' => 'Отменён',
    ][$status] ?? $status;
}

/** Возвращает URL изображения товара только для файлов из каталога загрузок. */
function admin_product_image_url(?string $path): ?string
{
    if (!$path || !str_starts_with($path, 'uploads/products/')) {
        return null;
    }
    $name = basename($path);
    if ($name === '' || $name === '.' || $name === '..') {
        return null;
    }
    return '../uploads/products/' . rawurlencode($name);
}

/** Удаляет только файл внутри uploads/products, не позволяя выйти за пределы каталога. */
function admin_delete_product_image(?string $relativePath): void
{
    if (!$relativePath || !str_starts_with($relativePath, 'uploads/products/')) {
        return;
    }
    $name = basename($relativePath);
    if ($name === '' || $name === '.' || $name === '..') {
        return;
    }
    $target = dirname(__DIR__) . '/uploads/products/' . $name;
    if (is_file($target)) {
        @unlink($target);
    }
}

function admin_render_header(string $title): void
{
    $adminName = admin_e($_SESSION['admin_user']['username'] ?? 'Администратор');
    $token = admin_e(admin_csrf_token());
    echo '<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . admin_e($title) . ' — ByteMarket Admin</title><link rel="stylesheet" href="style.css"></head><body>';
    echo '<header class="topbar"><a class="brand" href="index.php"><span class="brand-mark">B</span><span>BYTE<span>MARKET</span><small>ADMIN</small></span></a>';
    echo '<nav><a href="index.php">Обзор</a><a href="orders.php">Заказы</a><a href="products.php">Товары</a><a href="../index.php" target="_blank" rel="noopener">Открыть магазин ↗</a></nav>';
    echo '<div class="user-area"><span>' . $adminName . '</span><form method="post" action="logout.php"><input type="hidden" name="csrf_token" value="' . $token . '"><button class="button button-quiet" type="submit">Выйти</button></form></div></header>';
    echo '<main class="wrap">';
}

function admin_render_footer(): void
{
    echo '</main><footer class="footer">ByteMarket · Учебная административная панель ПМ.09</footer></body></html>';
}
