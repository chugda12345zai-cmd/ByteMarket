<?php
declare(strict_types=1);
require_once __DIR__ . '/_init.php';

try {
    $adminCount = (int) admin_db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
} catch (PDOException $exception) {
    $adminCount = -1;
}
if ($adminCount === 0) {
    header('Location: setup.php');
    exit;
}
if (admin_is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    try {
        $stmt = admin_db()->prepare('SELECT id, username, password_hash FROM admins WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($password, (string) $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_user'] = ['id' => (int) $admin['id'], 'username' => (string) $admin['username']];
            unset($_SESSION['admin_csrf']);
            header('Location: index.php');
            exit;
        }
        $error = 'Неверный логин или пароль.';
    } catch (PDOException $exception) {
        error_log('ByteMarket admin login error: ' . $exception->getMessage());
        $error = 'Не удалось выполнить вход. Проверь подключение к базе данных.';
    }
}
?>
<!doctype html>
<html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Вход администратора — ByteMarket</title><link rel="stylesheet" href="style.css"></head>
<body class="auth-body"><main class="auth-card">
    <a class="brand auth-brand" href="../index.php"><span class="brand-mark">B</span><span>BYTE<span>MARKET</span><small>ADMIN PANEL</small></span></a>
    <p class="eyebrow">ЗАЩИЩЁННЫЙ ДОСТУП</p><h1>Вход в панель</h1><p class="muted">Войди под учётной записью администратора.</p>
    <?php if ($error !== ''): ?><div class="alert alert-error"><?= admin_e($error) ?></div><?php endif; ?>
    <form method="post" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
        <label>Логин<input name="username" required autocomplete="username" maxlength="60"></label>
        <label>Пароль<input type="password" name="password" required autocomplete="current-password"></label>
        <button class="button button-primary full" type="submit">Войти</button>
    </form>
    <a class="back-link" href="../index.php">← Вернуться в магазин</a>
</main></body></html>
