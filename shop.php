<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Shop the collection';
$search = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$subcategory = trim($_GET['subcategory'] ?? '');
$colour = trim($_GET['colour'] ?? '');
$sql = "SELECT p.*, COALESCE((SELECT SUM(v.stock) FROM product_variants v WHERE v.product_id=p.id),p.stock) AS live_stock FROM products p WHERE p.active=1";
$params=[];
if($search!==''){ $sql.=" AND (p.name LIKE ? OR p.description LIKE ? OR p.product_code LIKE ?)"; $params=["%$search%","%$search%","%$search%"]; }
if($category!==''){ $sql.=" AND p.category=?"; $params[]=$category; }
if($subcategory!==''){ $sql.=" AND p.subcategory=?"; $params[]=$subcategory; }
if($colour!==''){ $sql.=" AND EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id=p.id AND v.colour=?)"; $params[]=$colour; }
if(isset($_GET['in_stock'])) $sql.=" AND COALESCE((SELECT SUM(v.stock) FROM product_variants v WHERE v.product_id=p.id),p.stock)>0";
$sort=$_GET['sort']??'newest'; $sql.=$sort==='price_low'?' ORDER BY p.price ASC':($sort==='price_high'?' ORDER BY p.price DESC':' ORDER BY p.id DESC');
$stmt=$pdo->prepare($sql);$stmt->execute($params);$products=$stmt->fetchAll();
$categories=['Shoes'=>['Heels','Flats','Sandals','Sneakers','Boots','Bridal/Formal'],'Handbags'=>['Tote','Clutch','Shoulder','Crossbody','Backpack'],'Accessories'=>['Wallets','Belts','Sunglasses','Scarves','Jewellery','Shoe care']];
require __DIR__ . '/includes/header.php';
?>
<div class="page-intro"><p class="eyebrow">THE INFINIQUE COLLECTION</p><h1>Considered, timeless pieces.</h1><p>Explore shoes, handbags and accessories designed to become everyday favourites.</p></div>
<div class="catalogue-categories">
<?php foreach($categories as $cat=>$subs): ?><section><h2><?= e($cat) ?></h2><div class="category-pills"><a href="shop.php?category=<?= urlencode($cat) ?>">View all <?= e($cat) ?></a><?php foreach($subs as $sub): ?><a href="shop.php?category=<?= urlencode($cat) ?>&subcategory=<?= urlencode($sub) ?>"><?= e($sub) ?></a><?php endforeach; ?></div></section><?php endforeach; ?>
</div>
<form class="search-bar catalogue-filter" method="get"><input name="q" value="<?= e($search) ?>" placeholder="Search products..."><select name="category"><option value="">All categories</option><?php foreach(array_keys($categories) as $c): ?><option <?= $category===$c?'selected':'' ?>><?= e($c) ?></option><?php endforeach; ?></select><input name="subcategory" value="<?= e($subcategory) ?>" placeholder="Sub-category"><input name="colour" value="<?= e($colour) ?>" placeholder="Colour"><select name="sort"><option value="newest">Newest</option><option value="price_low" <?= $sort==='price_low'?'selected':'' ?>>Price: low to high</option><option value="price_high" <?= $sort==='price_high'?'selected':'' ?>>Price: high to low</option></select><label class="stock-filter"><input type="checkbox" name="in_stock" value="1" <?= isset($_GET['in_stock'])?'checked':'' ?>> In stock only</label><button class="button dark">Filter</button></form>
<div class="product-grid"><?php foreach($products as $p): ?><article class="product-card"><a class="product-image" href="product.php?id=<?= (int)$p['id'] ?>"><img src="<?= e(image_url($p['image']??'')) ?>" alt="<?= e($p['name']) ?>"></a><div class="product-meta"><span><?= e($p['category']) ?> / <?= e($p['subcategory']??'') ?></span><span><?= (int)$p['live_stock']>0?'IN STOCK':'OUT OF STOCK' ?></span></div><a class="product-name" href="product.php?id=<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a><strong><?= money(product_price($p)) ?></strong></article><?php endforeach; ?></div>
<?php if(!$products): ?><div class="empty-state">No matching products found.</div><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
