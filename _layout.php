<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$adminPage = $adminPage ?? 'Dashboard';
$flash = get_flash();
$unread=(int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE read_at IS NULL")->fetchColumn();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($adminPage) ?> | Infinique Admin</title><link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css"></head><body class="admin-body">
<aside class="admin-sidebar"><a class="admin-brand" href="<?= BASE_URL ?>/admin/index.php">Infinique<span>.</span><small>MANAGEMENT STUDIO</small></a><div class="admin-profile"><?= e(current_user()['name']) ?><small>Administrator</small></div><p class="side-label">WORKSPACE</p><a href="<?= BASE_URL ?>/admin/index.php">▦ &nbsp; Dashboard</a><a href="<?= BASE_URL ?>/admin/orders.php">▣ &nbsp; Manage Orders (<span id="notification-count"><?=$unread?></span> new)</a><a href="<?= BASE_URL ?>/admin/products.php">◇ &nbsp; Manage Products</a><a href="<?= BASE_URL ?>/admin/inventory.php">▤ &nbsp; Inventory</a><p class="side-label">BUSINESS</p><a href="<?= BASE_URL ?>/admin/promotions.php">✧ &nbsp; Promotions</a><a href="<?= BASE_URL ?>/admin/customers.php">♙ &nbsp; Customers</a><p class="side-label">ADMINISTRATION</p><a href="<?= BASE_URL ?>/index.php">↗ &nbsp; View Store</a><a href="<?= BASE_URL ?>/logout.php">⇥ &nbsp; Sign Out</a></aside>
<div class="admin-main"><header class="admin-topbar"><strong><?= e($adminPage) ?></strong><span><?= e(current_user()['email']) ?></span></header><main class="admin-content"><div id="notification-banner" class="flash warning" role="status" <?=$unread?'':'hidden'?>><a href="<?=BASE_URL?>/admin/orders.php">You have <span id="notification-banner-count"><?=$unread?></span> unread order notifications.</a></div><?php if ($flash): ?><div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
