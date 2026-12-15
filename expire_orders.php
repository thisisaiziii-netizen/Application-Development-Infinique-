<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once __DIR__.'/../includes/functions.php';expire_orders($pdo);echo "Expiry sweep finished. Check diagnostics for any errors.\n";
