<?php
declare(strict_types=1);
require_once __DIR__ . '/_init.php';
admin_require_login();
$db = admin_db();

$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$isEdit = $productId > 0;
$product = [
    'category_id' => '', 'name' => '', 'brand' => '', 'description' => '',
    'price' => '', 'old_price' => '', 'stock' => '0', 'image_path' => null,
];
if ($isEdit) {
    $stmt = $db->prepare('SELECT id, category_id, name, brand, description, price, old_price, stock, image_path FROM products WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $productId]);
    $found = $stmt->fetch();
    if (!$found) {
        http_response_code(404);
        exit('Товар не найден.');
    }
    $product = $found;
}
$categories = $db->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $product['category_id'] = (string) ($_POST['category_id'] ?? '');
    $product['name'] = trim((string) ($_POST['name'] ?? ''));
    $product['brand'] = trim((string) ($_POST['brand'] ?? ''));
    $product['description'] = trim((string) ($_POST['description'] ?? ''));
    $product['price'] = trim((string) ($_POST['price'] ?? ''));
    $product['old_price'] = trim((string) ($_POST['old_price'] ?? ''));
    $product['stock'] = trim((string) ($_POST['stock'] ?? '0'));

    $categoryId = filter_var($product['category_id'], FILTER_VALIDATE_INT);
    if (!$categoryId || $categoryId < 1) {
        $errors[] = 'Выбери категорию товара.';
    } else {
        $checkCategory = $db->prepare('SELECT COUNT(*) FROM categories WHERE id = :id');
        $checkCategory->execute(['id' => $categoryId]);
        if ((int) $checkCategory->fetchColumn() === 0) $errors[] = 'Выбранная категория не существует.';
    }
    if ($product['name'] === '' || mb_strlen($product['name']) > 180) $errors[] = 'Название обязательно и должно содержать не более 180 символов.';
    if ($product['brand'] === '' || mb_strlen($product['brand']) > 100) $errors[] = 'Укажи бренд (до 100 символов).';
    if (!is_numeric($product['price']) || (float) $product['price'] <= 0 || (float) $product['price'] > 99999999) $errors[] = 'Укажи корректную цену больше нуля.';
    if ($product['old_price'] !== '' && (!is_numeric($product['old_price']) || (float) $product['old_price'] <= 0 || (float) $product['old_price'] > 99999999)) $errors[] = 'Старая цена должна быть пустой или положительным числом.';
    if (filter_var($product['stock'], FILTER_VALIDATE_INT) === false || (int) $product['stock'] < 0 || (int) $product['stock'] > 1000000) $errors[] = 'Остаток должен быть целым числом от 0 до 1 000 000.';

    $upload = $_FILES['image'] ?? null;
    if (is_array($upload) && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $errorCode = (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode !== UPLOAD_ERR_OK) {
            $errors[] = 'Не удалось загрузить изображение. Проверь размер файла и повтори попытку.';
        } elseif ((int) ($upload['size'] ?? 0) > 4 * 1024 * 1024) {
            $errors[] = 'Изображение должно быть не больше 4 МБ.';
        } else {
            $tmpName = (string) ($upload['tmp_name'] ?? '');
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $tmpName !== '' ? $finfo->file($tmpName) : false;
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!is_string($mime) || !isset($allowed[$mime]) || @getimagesize($tmpName) === false) {
                $errors[] = 'Разрешены только настоящие изображения JPG, PNG или WEBP.';
            }
        }
    }

    if (!$errors) {
        $currentImage = $product['image_path'] !== null ? (string) $product['image_path'] : null;
        $newImage = $currentImage;
        $removeOldImage = isset($_POST['remove_image']) && $_POST['remove_image'] === '1';
        if ($removeOldImage) $newImage = null;
        $uploadedRelativePath = null;

        if (is_array($upload) && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $uploadDir = dirname(__DIR__) . '/uploads/products';
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                $errors[] = 'Не удалось подготовить папку для изображений.';
            } else {
                $extension = $allowed[$mime];
                $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
                $destination = $uploadDir . '/' . $fileName;
                if (!move_uploaded_file((string) $upload['tmp_name'], $destination)) {
                    $errors[] = 'Не удалось сохранить файл изображения.';
                } else {
                    $uploadedRelativePath = 'uploads/products/' . $fileName;
                    $newImage = $uploadedRelativePath;
                }
            }
        }

        if (!$errors) {
            try {
                $values = [
                    'category_id' => (int) $categoryId,
                    'name' => $product['name'],
                    'brand' => $product['brand'],
                    'description' => $product['description'] !== '' ? $product['description'] : null,
                    'price' => number_format((float) $product['price'], 2, '.', ''),
                    'old_price' => $product['old_price'] !== '' ? number_format((float) $product['old_price'], 2, '.', '') : null,
                    'image_path' => $newImage,
                    'stock' => (int) $product['stock'],
                ];
                if ($isEdit) {
                    $values['id'] = $productId;
                    $sql = 'UPDATE products SET category_id=:category_id, name=:name, brand=:brand, description=:description, price=:price, old_price=:old_price, image_path=:image_path, stock=:stock WHERE id=:id';
                    $db->prepare($sql)->execute($values);
                } else {
                    $sql = 'INSERT INTO products (category_id, name, brand, description, price, old_price, image_path, stock) VALUES (:category_id, :name, :brand, :description, :price, :old_price, :image_path, :stock)';
                    $db->prepare($sql)->execute($values);
                }
                if ($currentImage && ($removeOldImage || $uploadedRelativePath !== null) && $currentImage !== $newImage) {
                    admin_delete_product_image($currentImage);
                }
                header('Location: products.php?notice=' . ($isEdit ? 'updated' : 'created'));
                exit;
            } catch (Throwable $exception) {
                if ($uploadedRelativePath !== null) admin_delete_product_image($uploadedRelativePath);
                error_log('ByteMarket product save error: ' . $exception->getMessage());
                $errors[] = 'Не удалось сохранить товар. Проверь данные и подключение к базе.';
            }
        } elseif ($uploadedRelativePath !== null) {
            admin_delete_product_image($uploadedRelativePath);
        }
    }
}

$currentImageUrl = admin_product_image_url($product['image_path'] !== null ? (string) $product['image_path'] : null);
admin_render_header($isEdit ? 'Редактирование товара' : 'Добавление товара');
?>
<section class="page-heading"><div><p class="eyebrow">КАТАЛОГ BYTEMARKET</p><h1><?= $isEdit ? 'Изменить' : 'Добавить' ?> <span>товар</span></h1><p class="muted">Заполни характеристики. Обязательные поля отмечены звёздочкой.</p></div><a class="button button-quiet" href="products.php">← К товарам</a></section>
<?php if ($errors): ?><div class="alert alert-error"><?php foreach ($errors as $error): ?><p><?= admin_e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
<section class="panel product-form-panel">
<form method="post" enctype="multipart/form-data" class="form-stack product-form">
    <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
    <input type="hidden" name="MAX_FILE_SIZE" value="4194304">
    <div class="form-grid">
        <label>Название товара *<input name="name" maxlength="180" required value="<?= admin_e($product['name']) ?>" placeholder="Например, GeForce RTX 4070 SUPER"></label>
        <label>Бренд *<input name="brand" maxlength="100" required value="<?= admin_e($product['brand']) ?>" placeholder="NVIDIA, AMD, Kingston..."></label>
        <label>Категория *<select name="category_id" required><option value="">Выбери категорию</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (string) $product['category_id'] === (string) $category['id'] ? 'selected' : '' ?>><?= admin_e($category['name']) ?></option><?php endforeach; ?></select></label>
        <label>Цена, ₽ *<input type="number" name="price" min="0.01" max="99999999" step="0.01" required value="<?= admin_e($product['price']) ?>" placeholder="68990"></label>
        <label>Старая цена, ₽<input type="number" name="old_price" min="0.01" max="99999999" step="0.01" value="<?= admin_e($product['old_price']) ?>" placeholder="Можно оставить пустой"></label>
        <label>Остаток на складе *<input type="number" name="stock" min="0" max="1000000" step="1" required value="<?= admin_e($product['stock']) ?>"></label>
        <label class="field-full">Описание<textarea name="description" rows="4" maxlength="5000" placeholder="Кратко опиши характеристики товара"><?= admin_e($product['description']) ?></textarea></label>
        <label class="field-full">Изображение товара (JPG, PNG или WEBP, до 4 МБ)<input class="file-input" type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
    </div>
    <?php if ($currentImageUrl): ?><div class="current-image"><img src="<?= admin_e($currentImageUrl) ?>" alt="Текущее изображение"><label class="checkbox-label"><input type="checkbox" name="remove_image" value="1"> Удалить текущее изображение</label></div><?php endif; ?>
    <div class="form-actions"><button class="button button-primary" type="submit"><?= $isEdit ? 'Сохранить изменения' : 'Добавить товар' ?></button><a class="button button-quiet" href="products.php">Отмена</a></div>
</form>
</section>
<?php admin_render_footer(); ?>
