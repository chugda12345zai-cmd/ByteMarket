<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'ByteMarket — магазин компьютерных комплектующих';
$products = get_catalog_products();
require __DIR__ . '/includes/header.php';
?>
<section class="hero-section">
    <div class="container hero-grid">
        <div class="hero-copy">
            <div class="eyebrow"><span class="eyebrow-dot"></span> КОМПЛЕКТУЮЩИЕ ДЛЯ ТВОЕЙ СБОРКИ</div>
            <h1>Собери мощность.<br><span>Создай своё.</span></h1>
            <p>Подбирай комплектующие для игр, работы и творчества. Всё необходимое для идеальной сборки — в одном месте.</p>
            <div class="hero-buttons"><a class="btn btn-primary" href="#catalog">Перейти в каталог <span>↗</span></a><a class="btn btn-ghost" href="#advantages">Почему ByteMarket?</a></div>
            <div class="hero-stats"><div><strong>8+</strong><span>категорий</span></div><div><strong>24/7</strong><span>онлайн-каталог</span></div><div><strong>100%</strong><span>фокус на PC</span></div></div>
        </div>
        <div class="hero-art" aria-label="Иллюстрация компьютерных комплектующих">
            <div class="art-glow"></div><div class="art-chip"><span>BM</span><small>PERFORMANCE<br>COMPONENTS</small></div>
            <div class="art-card"><div class="gpu-fans"><i></i><i></i><i></i></div><div class="gpu-line"></div><span class="gpu-label">GEFORCE RTX</span></div>
            <div class="art-cpu"><span>BYTE<br>CORE</span><small>PROCESSOR</small></div>
            <div class="art-orbit orbit-one"></div><div class="art-orbit orbit-two"></div>
            <span class="art-caption">BUILD YOUR NEXT LEVEL <b>↗</b></span>
        </div>
    </div>
</section>
<section class="trust-strip"><div class="container trust-grid"><div><span class="trust-icon">◇</span><span><b>Подбор комплектующих</b><small>Для разных задач и бюджетов</small></span></div><div><span class="trust-icon">⌕</span><span><b>Удобный каталог</b><small>Поиск и фильтрация товаров</small></span></div><div><span class="trust-icon">▣</span><span><b>Прозрачная корзина</b><small>Контроль состава и стоимости</small></span></div></div></section>
<section class="catalog-section" id="catalog">
    <div class="container">
        <div class="section-heading"><div><div class="eyebrow">ВЫБИРАЙ СВОЁ</div><h2>Каталог <span>комплектующих</span></h2><p>Популярные компоненты для твоего следующего апгрейда.</p></div><div class="catalog-count"><b><?= count($products) ?></b><span>товаров из MySQL</span></div></div>
        <div class="catalog-toolbar"><label class="search-box"><span>⌕</span><input id="productSearch" type="search" placeholder="Найти комплектующую..." autocomplete="off"><kbd>Поиск</kbd></label><div class="sort-wrap"><label for="sortProducts">Сортировка</label><select id="sortProducts"><option value="default">По популярности</option><option value="asc">Сначала дешевле</option><option value="desc">Сначала дороже</option></select></div></div>
        <div class="category-chips" id="categoryFilters"><?php foreach (product_categories() as $index => $category): ?><button class="chip <?= $index === 0 ? 'selected' : '' ?>" type="button" data-category="<?= e($category) ?>"><?= e($category) ?></button><?php endforeach; ?></div>
        <div class="product-grid" id="productGrid">
            <?php foreach ($products as $product): ?>
                <article class="product-card" data-name="<?= e(mb_strtolower($product['name'])) ?>" data-category="<?= e($product['category']) ?>" data-price="<?= (int) $product['price'] ?>">
                    <a class="product-visual visual-<?= e(strtolower($product['visual'])) ?>" href="product.php?id=<?= (int) $product['id'] ?>">
                        <?php if (!empty($product['image_path'])): ?>
                            <img class="product-real-image" src="<?= e($product['image_path']) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
                        <?php else: ?>
                            <span class="visual-code"><?= e($product['visual']) ?></span><span class="visual-caption"><?= e($product['brand']) ?></span>
                        <?php endif; ?>
                        <?php if ($product['tag'] !== ''): ?><span class="product-tag"><?= e($product['tag']) ?></span><?php endif; ?>
                    </a>
                    <div class="product-info"><span class="product-category"><?= e($product['category']) ?></span><a class="product-name" href="product.php?id=<?= (int) $product['id'] ?>"><?= e($product['name']) ?></a><div class="product-bottom"><div class="price-stack"><strong><?= money($product['price']) ?></strong><?php if ($product['old_price']): ?><del><?= money($product['old_price']) ?></del><?php endif; ?></div><form action="add_to_cart.php" method="post"><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><button class="add-button" type="submit" aria-label="Добавить <?= e($product['name']) ?> в корзину">+</button></form></div></div>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="empty-state" id="emptyState" hidden>Ничего не найдено. Попробуй изменить запрос или категорию.</p>
        <p class="demo-note">Каталог загружается из базы данных MySQL. Товары и цены приведены для учебного проекта.</p>
    </div>
</section>
<section class="advantages-section" id="advantages"><div class="container"><div class="eyebrow">ПОЧЕМУ BYTEMARKET</div><h2>Технологии — <span>без лишнего шума</span></h2><div class="advantages-grid"><article><b>01</b><h3>Всё по категориям</h3><p>Комплектующие распределены по понятным разделам каталога.</p></article><article><b>02</b><h3>Быстрый поиск</h3><p>Находи нужный компонент по названию и фильтруй список.</p></article><article><b>03</b><h3>Контроль покупки</h3><p>Добавляй товары в корзину и проверяй итоговую сумму.</p></article></div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
