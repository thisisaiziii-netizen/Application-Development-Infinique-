<?php
function log_failure(string $event, ?PDO $pdo=null): string {
    $ref=bin2hex(random_bytes(8));
    $line=json_encode(['time'=>gmdate('c'),'event'=>$event,'reference'=>$ref]).PHP_EOL;
    $dir=__DIR__.'/../storage';
    if (!is_dir($dir)) @mkdir($dir,0700,true);
    if (@file_put_contents($dir.'/diagnostics.log',$line,FILE_APPEND|LOCK_EX)===false) error_log(trim($line));
    if($pdo) {try {$pdo->prepare('INSERT INTO diagnostic_logs(event,reference_id) VALUES (?,?)')->execute([$event,$ref]);}catch(Throwable $ignored){}}
    return $ref;
}
