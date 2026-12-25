<?php
$pageTitle = $pageTitle ?? 'ByteMarket — комплектующие для твоей сборки';
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="ByteMarket — учебный интернет-магазин компьютерных комплектующих.">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/app.js" defer></script>
</head>
<body>
<div class="topline"><div class="container topline-inner"><span>Технологии для твоей сборки</span><span>Учебный проект ПМ.09 · ByteMarket</span></div></div>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="index.php" aria-label="ByteMarket — главная"><span class="brand-mark">B</span><span>BYTE<span class="brand-accent">MARKET</span></span></a>
        <nav class="main-nav" aria-label="Основная навигация">
            <a class="<?= $currentPage === 'index.php' ? 'active' : '' ?>" href="index.php">Главная</a>
            <a href="index.php#catalog">Каталог</a>
            <a href="index.php#advantages">Преимущества</a>
        </nav>
        <div class="header-actions">
            <a class="cart-link" href="cart.php"><span class="cart-icon">▣</span><span>Корзина</span><b class="cart-count"><?= cart_count() ?></b></a>
        </div>
    </div>
</header>
<main>
