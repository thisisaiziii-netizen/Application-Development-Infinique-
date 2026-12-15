<?php
require_once __DIR__.'/includes/functions.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); if(isset($_POST['remove']))unset($_SESSION['bag'][(int)$_POST['remove']]);
 if(isset($_POST['update']) && is_array($_POST['qty']??null))foreach($_POST['qty'] as $v=>$q){$v=(int)$v;if(!isset($_SESSION['bag'][$v]))continue;$q=max(0,min(5,(int)$q));if($q)$_SESSION['bag'][$v]=$q;else unset($_SESSION['bag'][$v]);}
 bag_rows($pdo);bag_save($pdo);set_flash('Bag updated.');redirect('cart.php');
}
$items=bag_rows($pdo);bag_save($pdo);$total=0;
$pageTitle='Shopping bag';require __DIR__.'/includes/header.php';?>
<div class="page-intro"><p class="eyebrow">YOUR SELECTION</p><h1>Shopping bag</h1></div>
<?php if(!$items):?><div class="empty-state">Your bag is empty. <a href="shop.php">Explore the collection</a></div><?php else:?>
<form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><div class="cart-list">
<?php foreach($items as $r):$line=product_price($r)*$r['qty'];$total+=$line;?><div class="cart-row"><img src="<?=e(image_url($r['image']))?>" alt="<?=e($r['name'])?>"><div class="cart-info"><strong><?=e($r['name'])?></strong><span><?=e($r['size_label'].' / '.$r['colour'].' / '.$r['sku'])?></span><span><?=money(product_price($r))?></span><label>Quantity <input type="number" min="0" max="<?=min(5,(int)$r['variant_stock'])?>" name="qty[<?=(int)$r['variant_id']?>]" value="<?=(int)$r['qty']?>"></label></div><strong><?=money($line)?></strong><button class="text-button" name="remove" value="<?=(int)$r['variant_id']?>">Remove</button></div><?php endforeach;?></div><div class="cart-summary"><button class="button outline" name="update" value="1">Update bag</button><h2>Before discounts: <?=money($total)?></h2><a class="button dark" href="checkout.php">Continue to checkout</a></div></form><?php endif;?>
<?php require __DIR__.'/includes/footer.php';?>
