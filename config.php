
<?php

// ==========================================
// DATABASE CONFIGURATION
// ==========================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'infinique_db_v2');
define('DB_USER', 'root');
define('DB_PASS', '');

define('SITE_NAME', 'Infinique');
define('BASE_URL', '/Infinique');

// ==========================================
// SESSION
// ==========================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ==========================================
// PDO DATABASE CONNECTION
// ==========================================

require_once __DIR__.'/../includes/diagnostics.php';
ini_set('display_errors','0');
try {

    $dsn = "mysql:host=" . DB_HOST .
           ";dbname=" . DB_NAME .
           ";charset=utf8mb4";

    $pdo = new PDO(
        $dsn,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {

    log_failure('database_connection');
    http_response_code(503);

    die("Database connection failed. Check your XAMPP MySQL server and database.");

}

set_exception_handler(function(Throwable $ex) use ($pdo) {
 if ($pdo->inTransaction()) $pdo->rollBack();
 $ref=log_failure('unhandled_application_error',$pdo);
 http_response_code(500); echo 'Something went wrong. Reference: '.htmlspecialchars($ref);
});
