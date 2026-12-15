<?php
require_once __DIR__.'/includes/functions.php';require_login();expire_orders($pdo);
if(!($_SESSION['bag']??[])){set_flash('Your bag is empty.','warning');redirect('cart.php');}
$uid=(int)current_user()['id'];$options=$_SESSION['checkout_options']??['currency'=>'PKR','promo'=>'','payment'=>'card','address'=>'','phone'=>''];$quote=null;$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();foreach($options as $k=>$v)$options[$k]=trim((string)($_POST[$k]??''));$_SESSION['checkout_options']=$options;
 $place=($_POST['action']??'')==='place';
 if (!$place && $options['currency']!=='GBP') unset($_SESSION['rate_lock']);
 try {
  if(!in_array($options['currency'],['PKR','GBP'],true))throw new DomainException('Invalid currency.');
  if($place)$pdo->beginTransaction();
  $rate=$options['currency']==='GBP'?current_rate($pdo,true):375;
  $rows=bag_rows($pdo,$place);if(!$rows)throw new DomainException('No available items.');
  $promo=active_promo($pdo,$options['promo'],$place);
  $quote=quote_order($rows,$options['currency'],$rate,loyalty_rate($pdo,$uid),(float)($promo['discount_percent']??0),$options['payment']);validate_order_limits($quote);
  $fingerprint=hash('sha256',json_encode([$options,$rows,$quote]));
  // Only allow a purchase after a matching server-generated review, with a 30 minute expiry.
  if($place){
   $review=$_SESSION['checkout_review']??[];
   if(($review['hash']??'')!==$fingerprint || ($review['until']??0)<time())throw new DomainException('Price, stock or options changed. Review your total again before placing the order.');
   if(strlen($options['address'])<5 || strlen($options['address'])>500 || strlen($options['phone'])<5 || strlen($options['phone'])>60)throw new DomainException('Enter a valid delivery address and contact phone.');
   $s=$pdo->prepare("INSERT INTO orders(user_id,total,status,currency,exchange_rate,quote_json,delivery_address,contact_phone) VALUES (?,?,'Awaiting confirmation',?,?,?,?,?)");$s->execute([$uid,$quote['total']/100,$options['currency'],$options['currency']==='GBP'?$rate:null,json_encode($quote),$options['address'],$options['phone']]);$id=(int)$pdo->lastInsertId();$ref='MS-'.date('Ymd').'-'.str_pad((string)$id,4,'0',STR_PAD_LEFT);$pdo->prepare('UPDATE orders SET public_ref=? WHERE id=?')->execute([$ref,$id]);
   foreach($rows as $j=>$r){$v=(int)$r['variant_id'];$q=$r['qty'];$pdo->prepare('INSERT INTO order_items(order_id,product_id,variant_id,quantity,price) VALUES (?,?,?,?,?)')->execute([$id,$r['id'],$v,$q,$quote['lines'][$j]['unit']/100]);$s=$pdo->prepare('UPDATE product_variants SET stock=stock-?,reserved=reserved+? WHERE id=? AND stock>=?');$s->execute([$q,$q,$v,$q]);if($s->rowCount()!==1)throw new DomainException('Stock changed.');sync_stock($pdo,(int)$r['id']);movement($pdo,$v,$id,'reserved',$q);}
   if($promo)$pdo->prepare('UPDATE promotions SET used_count=used_count+1 WHERE id=?')->execute([$promo['id']]);
   $pdo->prepare('INSERT INTO payments(order_id,method,status,amount,currency) VALUES (?,?,?,?,?)')->execute([$id,$options['payment'],'Demo pending',$quote['total']/100,$options['currency']]);history($pdo,$id,$uid,null,'Awaiting confirmation','Customer placed order');$pdo->prepare('INSERT INTO notifications(order_id,message) VALUES (?,?)')->execute([$id,'New order '.$ref.' requires confirmation']);
   $pdo->prepare('DELETE FROM saved_carts WHERE user_id=?')->execute([$uid]);$pdo->commit();unset($_SESSION['bag'],$_SESSION['checkout_options'],$_SESSION['checkout_review'],$_SESSION['rate_lock']);set_flash('Order '.$ref.' placed. Awaiting staff confirmation.');redirect('orders.php');
  }
  $_SESSION['checkout_review']=['hash'=>$fingerprint,'until'=>time()+1800];
 }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();unset($_SESSION['checkout_review']);$error=$ex instanceof DomainException?$ex->getMessage():'Checkout failed. Reference: '.log_failure('checkout_failure',$pdo);$quote=null;}
}
$pageTitle='Checkout';require __DIR__.'/includes/header.php';?>
<div class="form-wrap wide"><p class="eyebrow">ONE LAST STEP</p><h1>Checkout</h1><p>Choose a market, delivery details and payment. Review the server-calculated total before placing your order.</p>
<?php if($error):?><p class="flash warning"><?=e($error)?></p><?php endif;?>
<form method="post" class="admin-form"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<label>Currency / market<select name="currency"><?php foreach(['PKR','GBP'] as $c):?><option <?=$options['currency']===$c?'selected':''?>><?=$c?></option><?php endforeach;?></select></label>
<label>Promo code<input name="promo" maxlength="40" value="<?=e($options['promo'])?>" placeholder="WELCOME10"></label>
<label>Payment<select name="payment"><?php foreach(['card'=>'Demo card','cod'=>'Cash on delivery (PK only)','bank'=>'Demo bank transfer (PK only)'] as $v=>$l):?><option value="<?=$v?>" <?=$options['payment']===$v?'selected':''?>><?=e($l)?></option><?php endforeach;?></select></label>
<label>Contact phone<input name="phone" maxlength="60" required value="<?=e($options['phone'])?>"></label><label class="full">Delivery address (include city/postcode and country)<textarea name="address" maxlength="500" required><?=e($options['address'])?></textarea></label>
<button class="button outline" name="action" value="review">Review total</button>
<?php if($quote):?><div class="full"><h2>Price breakdown</h2><table><?php foreach(['full'=>'Full-price goods','sale'=>'Sale goods','bundle'=>'Bundle discount','loyal'=>'Loyalty discount','discount'=>'Promo discount','goods'=>'Discounted goods','delivery'=>'Delivery','fee'=>'Payment fee','total'=>'Total payable','tax'=>'Included tax (not added again)'] as $k=>$l):?><tr><th><?=e($l)?></th><td><?=in_array($k,['bundle','loyal','discount'],true)?'−':''?><?=display_minor($quote[$k],$quote['currency'])?></td></tr><?php endforeach;?></table><?php if($quote['currency']==='GBP'):?><p>Rate: Rs <?=e($quote['rate'])?> per GBP; 2% margin included. Stored rate, 30 minute review lock.</p><?php endif;?></div><button class="button dark" name="action" value="place">Place demo order</button><?php endif;?>
</form><p class="notice">No real card or bank payment is processed. No card details are collected.</p></div><?php require __DIR__.'/includes/footer.php';?>
