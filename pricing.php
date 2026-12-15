<?php
// All calculations use integer minor units, with half-up rounding.
function cents(float $n): int { return (int)round($n * 100, 0, PHP_ROUND_HALF_UP); }
function percent(int $n, float $p): int { return (int)round($n * $p / 100, 0, PHP_ROUND_HALF_UP); }
function converted(float $pkr, string $currency, float $rate): int {
    if (!in_array($currency,['PKR','GBP'],true) || ($currency==='GBP' && $rate<=0)) throw new DomainException('Invalid currency or exchange rate.');
    return cents($currency==='GBP' ? $pkr/$rate*1.02 : $pkr);
}
function quote_order(array $rows, string $currency='PKR', float $rate=375, int $loyalty=0, float $promo=0, string $payment='card'): array {
    if (!in_array($loyalty,[0,5,10],true) || $promo<0 || $promo>30 || !in_array($payment,['card','cod','bank'],true)) throw new DomainException('Invalid pricing options.');
    if ($currency==='GBP' && $payment!=='card') throw new DomainException('UK orders use demo card payment.');
    $full=0; $sale=0; $hasShoe=false; $cheapest=null; $lines=[];
    foreach($rows as $r) {
        $q=(int)$r['qty']; if($q<1 || $q>5) throw new DomainException('Quantity must be between 1 and 5 per variant.');
        $onSale=isset($r['sale_price']) && (float)$r['sale_price']>0 && (float)$r['sale_price']<(float)$r['price'];
        $unit=converted((float)($onSale?$r['sale_price']:$r['price']),$currency,$rate);
        if($onSale) $sale+=$unit*$q; else { $full+=$unit*$q; if($r['category']==='Shoes') $hasShoe=true; if($r['category']==='Handbags') $cheapest=$cheapest===null?$unit:min($unit,$cheapest); }
        $lines[]=['unit'=>$unit,'qty'=>$q,'sale'=>$onSale];
    }
    $bundle=$hasShoe && $cheapest!==null?percent($cheapest,10):0;
    $cap=percent($full,30); $loyal=min(percent($full-$bundle,$loyalty),$cap-$bundle);
    $discount=min(percent($full-$bundle-$loyal,$promo),$cap-$bundle-$loyal);
    $goods=$full+$sale-$bundle-$loyal-$discount;
    // UK tier thresholds not reproduced in supplied report; configurable working assumption.
    $delivery=$currency==='PKR'?($goods<500000?25000:($goods<1000000?15000:0)):($goods<5000?499:($goods<10000?299:0));
    if($payment==='cod' && $goods+$delivery>5000000) throw new DomainException('Cash on delivery is limited to Rs 50,000.');
    $fee=$payment==='cod'?10000:0; $total=$goods+$delivery+$fee;
    $taxRate=$currency==='PKR'?18:20;
    $tax=(int)round($total*$taxRate/(100+$taxRate),0,PHP_ROUND_HALF_UP);
    return compact('currency','rate','full','sale','bundle','loyal','discount','goods','delivery','fee','total','tax','lines');
}
function validate_order_limits(array $q): void {
    [$min,$max]=$q['currency']==='GBP'?[1000,200000]:[150000,50000000];
    if($q['goods']<$min || $q['total']>$max) throw new DomainException('Order is outside the permitted value range.');
}
function display_minor(int $n,string $currency): string {return ($currency==='GBP'?'£':'Rs ').number_format($n/100,2);}
