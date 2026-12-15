<?php
require_once __DIR__ . '/includes/functions.php';
$id=(int)($_GET['id']??0);
$stmt=$pdo->prepare("SELECT * FROM products WHERE id=? AND active=1"); $stmt->execute([$id]); $product=$stmt->fetch();
if(!$product){http_response_code(404);exit('Product not found.');}
$vstmt=$pdo->prepare("SELECT * FROM product_variants WHERE product_id=? ORDER BY id"); $vstmt->execute([$id]); $variants=$vstmt->fetchAll();
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf(); if(($_POST['action']??'')==='wishlist'){require_login();$pdo->prepare('INSERT IGNORE INTO wishlist(user_id,product_id) VALUES (?,?)')->execute([current_user()['id'],$id]);set_flash('Saved to wishlist.');redirect('product.php?id='.$id);}
    $variantId=(int)($_POST['variant_id']??0); $qty=max(1,min(5,(int)($_POST['quantity']??1))); $variant=null;
    foreach($variants as $v){if((int)$v['id']===$variantId){$variant=$v;break;}}
    if(!$variant || (int)$variant['stock']<$qty+(int)($_SESSION['bag'][$variantId]??0) || $qty+(int)($_SESSION['bag'][$variantId]??0)>5){set_flash('Please select an available variant and quantity.','warning');}
    else {$_SESSION['bag'][$variantId]=(int)($_SESSION['bag'][$variantId]??0)+$qty;bag_save($pdo);set_flash('Added to your bag.');}
    redirect('cart.php');
}
$pageTitle=$product['name']; require __DIR__ . '/includes/header.php';
?>
<div class="product-detail">
 <div class="detail-image"><img src="<?= e(image_url($product['image']??'')) ?>" alt="<?= e($product['name']) ?>"></div>
 <div class="detail-copy">
  <p class="eyebrow"><?= e($product['category']) ?> / <?= e($product['subcategory']??'') ?></p>
  <h1><?= e($product['name']) ?></h1><div class="detail-price"><?= money(product_price($product)) ?></div>
  <p><?= nl2br(e($product['description']??'A timeless Infinique essential.')) ?></p>
  <p>Product code: <?= e($product['product_code']??'—') ?></p>
  <?php if($variants): ?>
  <form method="post" class="variant-form">
   <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
   <label>Choose size / option<select name="variant_id" required><option value="">Select an option</option>
   <?php foreach($variants as $v): ?><option value="<?= (int)$v['id'] ?>" <?= (int)$v['stock']<1?'disabled':'' ?>><?= e(trim(($v['size_label']??'') . ' · ' . ($v['colour']??'') . ' · ' . ($v['material']??''))) ?> — <?= (int)$v['stock']>0?((int)$v['stock'].' available'):'Out of stock' ?> (<?= e($v['sku']) ?>)</option><?php endforeach; ?>
   </select></label>
   <label>Quantity<input type="number" name="quantity" min="1" max="5" value="1"></label>
   <button class="button dark">Add to bag</button>
  </form>
  <?php else: ?><p>Variant options will be available soon.</p><?php endif; ?>
 <form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><button class="button outline" name="action" value="wishlist">Save to wishlist</button></form>
 </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
