<?php
require_once __DIR__ . '/../includes/functions.php'; require_admin();
$products = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$active = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE active = 1")->fetchColumn();
$orders = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
expire_orders($pdo);
$revenue = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status NOT IN ('Cancelled','Returned') AND currency='PKR'")->fetchColumn();
$gbp = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status NOT IN ('Cancelled','Returned') AND currency='GBP'")->fetchColumn();
$adminPage = 'Dashboard'; require __DIR__ . '/_layout.php';
?>
<section class="admin-hero"><p class="eyebrow">Infinique / THE COLLECTION STUDIO</p><h1>Curate your collection.<br><em>Manage every detail.</em></h1><p>Manage products, customer orders and store inventory from one workspace.</p><a class="button gold" href="products.php">＋ Add or manage products</a><a class="button admin-outline" href="<?= BASE_URL ?>/index.php">View store ↗</a></section>
<div class="stat-grid"><div class="stat-card"><span>Total products</span><strong><?= $products ?></strong></div><div class="stat-card"><span>Active products</span><strong><?= $active ?></strong></div><div class="stat-card"><span>Total orders</span><strong><?= $orders ?></strong></div><div class="stat-card"><span>Recorded sales</span><strong><?= money($revenue) ?> / £<?=number_format($gbp,2)?></strong></div></div>
<div class="admin-panel"><h2>Quick actions</h2><div class="quick-links"><a href="products.php">Manage products →</a><a href="orders.php">Process orders →</a><a href="inventory.php">Check low stock →</a><a href="customers.php">View customers →</a></div></div>
<a href="/Infinique/logout.php">
    Sign Out
</a>
<?php require __DIR__ . '/_footer.php'; ?>
