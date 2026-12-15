
<?php
// Start session if it has not already started.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/functions.php';

// ======================================
// 1. CHECK LOGIN
// ======================================

// ======================================
// 2. CHECK ADMIN ROLE
// ======================================

// If admin is logged in, open admin dashboard.
if (($_SESSION['user']['role'] ?? '') === 'admin') {
    header("Location: admin/index.php");
    exit();
}

// ======================================
// 3. CUSTOMER STOREFRONT
// ======================================

$pageTitle = 'Timeless style, thoughtfully chosen';

// Fetch featured products.
$stmt = $pdo->query("
    SELECT *
    FROM products
    WHERE active = 1
    ORDER BY id DESC
    LIMIT 8
");

$products = $stmt->fetchAll();

// Load header.
require __DIR__ . '/includes/header.php';
?>

<!-- HERO SECTION -->
<section class="hero">

    <div class="hero-copy">

        <p class="eyebrow">THE Infinique EDIT</p>

        <h1>
            Find your <em>next favourite.</em>
        </h1>

        <p>
            Timeless shoes, considered handbags and finishing accessories.
        </p>

        <a class="button dark" href="<?= BASE_URL ?>/shop.php">
            Shop the collection
        </a>

    </div>

    <div class="hero-art">

        <div class="hero-mark">I.</div>

        <span>STEP INTO YOUR STYLE</span>

    </div>

</section>


<!-- FEATURED PRODUCTS HEADING -->
<section class="section-heading">

    <div>

        <p class="eyebrow">CURATED FOR YOU</p>

        <h2>The Infinique edit</h2>

    </div>

    <a href="<?= BASE_URL ?>/shop.php">
        View all products →
    </a>

</section>


<!-- PRODUCTS SECTION -->
<?php if (empty($products)): ?>

    <div class="empty-state">
        No products have been added yet. Please check back soon.
    </div>

<?php else: ?>

    <div class="product-grid">

        <?php foreach ($products as $p): ?>

            <article class="product-card">

                <!-- Product Image -->
                <a
                    class="product-image"
                    href="<?= BASE_URL ?>/product.php?id=<?= (int)$p['id'] ?>"
                >

                    <img
                        src="<?= e(image_url($p['image'] ?? '')) ?>"
                        alt="<?= e($p['name']) ?>"
                    >

                </a>

                <!-- Product Category and Stock -->
                <div class="product-meta">

                    <span>
                        <?= e($p['category'] ?? 'Footwear') ?>
                    </span>

                    <span>
                        <?= (int)$p['stock'] > 0
                            ? 'IN STOCK'
                            : 'OUT OF STOCK' ?>
                    </span>

                </div>

                <!-- Product Name -->
                <a
                    class="product-name"
                    href="<?= BASE_URL ?>/product.php?id=<?= (int)$p['id'] ?>"
                >
                    <?= e($p['name']) ?>
                </a>

                <!-- Product Price -->
                <strong>
                    <?= money(product_price($p)) ?>
                </strong>

            </article>

        <?php endforeach; ?>

    </div>

<?php endif; ?>


<!-- BOTTOM STATEMENT -->
<section class="statement">

    <p class="eyebrow">YOUR STYLE, YOUR PACE</p>

    <h2>Good shoes. Better days.</h2>

    <a class="button light-button" href="<?= BASE_URL ?>/shop.php">
        Explore Infinique
    </a>

</section>


<?php
// Load footer.
require __DIR__ . '/includes/footer.php';
?>
