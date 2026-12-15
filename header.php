<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? 'Timeless style';
$flash = get_flash();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | Infinique</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="announcement">PREMIUM FINDS. EVERYDAY COMFORT. &nbsp; | &nbsp; MOVE FASTER. STEP STRONGER.</div>
<header class="site-header">
  <a class="brand" href="<?= BASE_URL ?>/index.php">Infinique<span>.</span></a>
  <nav class="main-nav">
    <a href="<?= BASE_URL ?>/index.php">Home</a>
    <a href="<?= BASE_URL ?>/shop.php">Shop</a>
    <a href="<?= BASE_URL ?>/shop.php?category=Shoes">Shoes</a>
    <a href="<?= BASE_URL ?>/shop.php?category=Handbags">Handbags</a>
    <a href="<?= BASE_URL ?>/shop.php?category=Accessories">Accessories</a>
  </nav>
  <div class="header-actions">
    <a href="<?= BASE_URL ?>/cart.php">Bag (<?= cart_count() ?>)</a>
    <?php if (current_user()): ?>
      <a href="<?= BASE_URL ?>/account.php">Account</a><a href="<?= BASE_URL ?>/orders.php">My orders</a>
      <?php if (current_user()['role'] === 'admin'): ?><a href="<?= BASE_URL ?>/admin/index.php">Admin</a><?php endif; ?>
      <a href="<?= BASE_URL ?>/logout.php">Sign out</a>
    <?php else: ?>
      <a href="<?= BASE_URL ?>/login_register.php">Sign in</a>
      <a class="small-button" href="<?= BASE_URL ?>/login_register.php#register-form">Join Infinique</a>
    <?php endif; ?>
  </div>
</header>
<main class="container">
<?php if ($flash): ?><div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
