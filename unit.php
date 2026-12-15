<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/../includes/pricing.php';require __DIR__.'/../includes/commerce.php';
$pass=0;$fail=0;
function check($name,$actual,$expected){global $pass,$fail;if($actual===$expected){echo "PASS $name: ".json_encode($actual)."\n";$pass++;}else{echo "FAIL $name: actual=".json_encode($actual)." expected=".json_encode($expected)."\n";$fail++;}}
function item($price,$cat,$sale=null,$qty=1){return ['price'=>$price,'category'=>$cat,'sale_price'=>$sale,'qty'=>$qty];}
$a=quote_order([item(8500,'Shoes'),item(12000,'Handbags'),item(2000,'Accessories',1200)],'PKR',375,5);check('A16 PKR total',$a['total'],1953500);check('A16 PKR included tax',$a['tax'],297992);check('A16 bundle',$a['bundle'],120000);check('A16 loyalty',$a['loyal'],96500);
$b=quote_order([item(15000,'Shoes'),item(9000,'Handbags')],'GBP',375);check('A16 GBP total',$b['total'],6582);check('A16 GBP included VAT',$b['tax'],1097);check('A16 GBP delivery',$b['delivery'],299);check('A16 GBP bundle',$b['bundle'],245);
$c=quote_order([item(10000,'Shoes'),item(10000,'Handbags'),item(5000,'Accessories',3000)],'PKR',375,10,30);check('30 percent combined discount cap',$c['bundle']+$c['loyal']+$c['discount'],600000);check('Sale excluded from extra discounts',$c['sale'],300000);
check('PK delivery below 5000',quote_order([item(4999,'Shoes')])['delivery'],25000);check('PK delivery at 5000',quote_order([item(5000,'Shoes')])['delivery'],15000);check('PK free delivery at 10000',quote_order([item(10000,'Shoes')])['delivery'],0);check('COD fee',quote_order([item(3000,'Shoes')],'PKR',375,0,0,'cod')['fee'],10000);
check('Illegal awaiting-to-delivered transition',in_array('Delivered',next_stages('Awaiting confirmation'),true),false);check('Confirmed to packing',in_array('Picking/Packing',next_stages('Confirmed'),true),true);check('Cancelled terminal',next_stages('Cancelled'),[]);
try{quote_order([item(1000,'Shoes',null,6)]);check('Quantity limit',false,true);}catch(DomainException $e){check('Quantity limit',true,true);}
try{validate_order_limits(quote_order([item(100,'Shoes')]));check('Minimum order limit',false,true);}catch(DomainException $e){check('Minimum order limit',true,true);}
try{quote_order([item(60000,'Shoes')],'PKR',375,0,0,'cod');check('COD upper limit',false,true);}catch(DomainException $e){check('COD upper limit',true,true);}
echo "TOTAL $pass passed, $fail failed\n";exit($fail?1:0);
