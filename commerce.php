<?php
function bag_save(PDO $pdo): void {
    if(current_user()) {
        try {$pdo->prepare('INSERT INTO saved_carts(user_id,cart_json) VALUES (?,?) ON DUPLICATE KEY UPDATE cart_json=VALUES(cart_json),updated_at=CURRENT_TIMESTAMP')->execute([current_user()['id'],json_encode($_SESSION['bag']??[])]);}catch(Throwable $e){log_failure('cart_cache_write',$pdo);}
    }
}
function bag_rows(PDO $pdo,bool $lock=false): array {
    $bag=$_SESSION['bag']??[]; ksort($bag); $rows=[];
    foreach($bag as $id=>$q) {
        $s=$pdo->prepare('SELECT v.id AS variant_id,v.sku,v.size_label,v.colour,v.stock AS variant_stock,p.* FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.id=? AND p.active=1'.($lock?' FOR UPDATE':''));$s->execute([(int)$id]);$r=$s->fetch();
        if(!$r || $q<1 || $q>5 || $q>(int)$r['variant_stock']) {if($lock)throw new DomainException('A variant is unavailable. Update your bag.'); if(!$r || (int)$r['variant_stock']<1) {unset($_SESSION['bag'][$id]);continue;} $q=max(1,min(5,(int)$r['variant_stock'],(int)$q));$_SESSION['bag'][$id]=$q;}
        $r['qty']=(int)$q; $rows[]=$r;
    }
    return $rows;
}
function current_rate(PDO $pdo,bool $lock=false): float {
    $r=$_SESSION['rate_lock']??null;
    if($r && $r['until']>=time() && $r['source']+259200>=time()) return (float)$r['rate'];
    $r=$pdo->query('SELECT rate,UNIX_TIMESTAMP(recorded_at) AS recorded FROM exchange_rates ORDER BY recorded_at DESC,id DESC LIMIT 1')->fetch();
    if(!$r || (float)$r['rate']<=0 || (int)$r['recorded']+259200<time()) throw new DomainException('GBP rate is older than 72 hours. Ask the administrator to refresh it.');
    if($lock) $_SESSION['rate_lock']=['rate'=>(float)$r['rate'],'until'=>time()+1800,'source'=>(int)$r['recorded']];
    return (float)$r['rate'];
}
function active_promo(PDO $pdo,string $code,bool $lock=false): ?array {
    if($code==='')return null;
    $s=$pdo->prepare('SELECT * FROM promotions WHERE code=? AND active=1 AND starts_at<=NOW() AND ends_at>=NOW() AND used_count<usage_limit'.($lock?' FOR UPDATE':''));$s->execute([strtoupper(trim($code))]);$r=$s->fetch();
    if(!$r)throw new DomainException('Promo code is invalid, expired or exhausted.');return $r;
}
function loyalty_rate(PDO $pdo,int $user): int { $s=$pdo->prepare('SELECT loyalty_tier FROM users WHERE id=?');$s->execute([$user]);return ['Bronze'=>0,'Silver'=>5,'Gold'=>10][$s->fetchColumn()]??0; }
function sync_stock(PDO $pdo,int $product): void { $pdo->prepare('UPDATE products SET stock=(SELECT COALESCE(SUM(stock),0) FROM product_variants WHERE product_id=?) WHERE id=?')->execute([$product,$product]); }
function movement(PDO $pdo,int $variant,int $order,string $action,int $qty): void {$pdo->prepare('INSERT INTO stock_movements(variant_id,order_id,action,quantity) VALUES (?,?,?,?)')->execute([$variant,$order,$action,$qty]);}
function history(PDO $pdo,int $order,int $actor,?string $from,string $to,string $note=''): void {$pdo->prepare('INSERT INTO order_status_history(order_id,actor_id,from_status,to_status,note) VALUES (?,?,?,?,?)')->execute([$order,$actor,$from,$to,$note]);}
function next_stages(string $status): array {return match($status){'Awaiting confirmation'=>['Confirmed','Cancelled'],'Confirmed'=>['Picking/Packing','Cancelled'],'Picking/Packing'=>['Dispatched','Cancelled'],'Dispatched'=>['Out for Delivery'],'Out for Delivery'=>['Delivered','Not Delivered'],'Not Delivered'=>['Out for Delivery','Cancelled'],default=>[]};}
function order_lock(PDO $pdo,int $id): array {$s=$pdo->prepare('SELECT * FROM orders WHERE id=? FOR UPDATE');$s->execute([$id]);$o=$s->fetch();if(!$o)throw new DomainException('Order not found.');return $o;}
function transition(PDO $pdo,array $o,string $next,int $actor,string $note='',string $courier='',string $tracking=''): void {
    $id=(int)$o['id'];$from=$o['status'];
    if(!in_array($next,next_stages($from),true))throw new DomainException('That status transition is not permitted.');
    if($next==='Confirmed') {$s=$pdo->prepare("SELECT COUNT(*) FROM confirmation_logs WHERE order_id=? AND outcome='Confirmed'");$s->execute([$id]);if(!$s->fetchColumn())throw new DomainException('Log a successful customer contact before confirmation.');}
    if($next==='Dispatched' && ($courier==='' || $tracking===''))throw new DomainException('Courier and tracking number are required.');
    $state=$o['stock_state'];
    if($next==='Confirmed' || $next==='Cancelled') {
        $s=$pdo->prepare('SELECT * FROM order_items WHERE order_id=? ORDER BY variant_id');$s->execute([$id]);
        foreach($s->fetchAll() as $i) {
            $v=(int)$i['variant_id'];$q=(int)$i['quantity'];
            if($next==='Confirmed' && $state==='reserved') {$u=$pdo->prepare('UPDATE product_variants SET reserved=reserved-? WHERE id=? AND reserved>=?');$u->execute([$q,$v,$q]);if($u->rowCount()!==1)throw new DomainException('Reservation mismatch.');movement($pdo,$v,$id,'confirmed',$q);}
            if($next==='Cancelled' && $state!=='released') {if($state==='reserved'){$u=$pdo->prepare('UPDATE product_variants SET stock=stock+?,reserved=reserved-? WHERE id=? AND reserved>=?');$u->execute([$q,$q,$v,$q]);if($u->rowCount()!==1)throw new DomainException('Reservation mismatch.');}else{$pdo->prepare('UPDATE product_variants SET stock=stock+? WHERE id=?')->execute([$q,$v]);}sync_stock($pdo,(int)$i['product_id']);movement($pdo,$v,$id,'cancel_release',$q);}
        }
        $state=$next==='Confirmed'?'deducted':'released';
    }
    $pdo->prepare('UPDATE orders SET status=?,stock_state=?,confirmed_at=IF(?=\'Confirmed\',NOW(),confirmed_at),delivered_at=IF(?=\'Delivered\',NOW(),delivered_at),courier=IF(?=\'Dispatched\',?,courier),tracking_number=IF(?=\'Dispatched\',?,tracking_number) WHERE id=?')->execute([$next,$state,$next,$next,$next,$courier,$next,$tracking,$id]);
    if($next==='Cancelled')$pdo->prepare("UPDATE payments SET status='Cancelled' WHERE order_id=?")->execute([$id]);
    history($pdo,$id,$actor,$from,$next,$note);
}
function expire_orders(PDO $pdo): void {
    $ids=$pdo->query("SELECT id FROM orders WHERE status='Awaiting confirmation' AND created_at<DATE_SUB(NOW(),INTERVAL 24 HOUR) ORDER BY id LIMIT 100")->fetchAll(PDO::FETCH_COLUMN);
    foreach($ids as $id){try{$pdo->beginTransaction();$o=order_lock($pdo,(int)$id);if($o['status']==='Awaiting confirmation' && strtotime($o['created_at'])<time()-86400)transition($pdo,$o,'Cancelled',(int)$o['user_id'],'Automatic expiry after 24 hours; system action');$pdo->commit();}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();log_failure('order_expiry',$pdo);}}
}
