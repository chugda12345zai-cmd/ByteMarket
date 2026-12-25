<?php
declare(strict_types=1);
require_once __DIR__ . '/_init.php';

$db = admin_db();
$db->exec("CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(60) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$adminCount = (int) $db->query('SELECT COUNT(*) FROM admins')->fetchColumn();
$errors = [];
if ($adminCount === 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if (!preg_match('/^[a-zA-Z0-9_.-]{4,60}$/', $username)) {
        $errors[] = 'Логин должен содержать 4–60 символов: латинские буквы, цифры, точку, дефис или подчёркивание.';
    }
    if (strlen($password) < 12) {
        $errors[] = 'Пароль должен содержать не менее 12 символов.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Пароли не совпадают.';
    }

    if (!$errors) {
        try {
            $stmt = $db->prepare('INSERT INTO admins (username, password_hash) VALUES (:username, :password_hash)');
            $stmt->execute([
                'username' => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            session_regenerate_id(true);
            $_SESSION['admin_user'] = ['id' => (int) $db->lastInsertId(), 'username' => $username];
            unset($_SESSION['admin_csrf']);
            header('Location: index.php');
            exit;
        } catch (PDOException $exception) {
            error_log('ByteMarket admin setup error: ' . $exception->getMessage());
            $errors[] = 'Не удалось создать администратора. Возможно, такой логин уже существует.';
        }
    }
}
?>
<!doctype html>
<html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Первичная настройка — ByteMarket</title><link rel="stylesheet" href="style.css"></head>
<body class="auth-body"><main class="auth-card">
    <a class="brand auth-brand" href="../index.php"><span class="brand-mark">B</span><span>BYTE<span>MARKET</span><small>ADMIN SETUP</small></span></a>
    <?php if ($adminCount > 0): ?>
        <div class="notice">Администратор уже создан. Повторная регистрация через эту страницу отключена.</div>
        <a class="button button-primary full" href="login.php">Перейти ко входу</a>
    <?php else: ?>
        <p class="eyebrow">ПЕРВЫЙ ЗАПУСК</p><h1>Создание администратора</h1>
        <p class="muted">Создай собственный логин и пароль. Пароль будет сохранён в виде хеша, а не обычного текста.</p>
        <?php if ($errors): ?><div class="alert alert-error"><?php foreach ($errors as $error): ?><p><?= admin_e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
        <form method="post" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
            <label>Логин<input name="username" minlength="4" maxlength="60" required autocomplete="username" value="<?= admin_e($_POST['username'] ?? '') ?>"></label>
            <label>Пароль<input type="password" name="password" minlength="12" required autocomplete="new-password"></label>
            <label>Повтор пароля<input type="password" name="confirm_password" minlength="12" required autocomplete="new-password"></label>
            <button class="button button-primary full" type="submit">Создать администратора</button>
        </form>
        <p class="hint">Используй уникальный пароль длиной от 12 символов. Не используй пароль от почты или других аккаунтов.</p>
    <?php endif; ?>
</main></body></html>
