<?php
require_once __DIR__.'/../includes/functions.php';require_admin();
header('Content-Type: application/json');header('Cache-Control: no-store');
echo json_encode(['unread'=>(int)$pdo->query('SELECT COUNT(*) FROM notifications WHERE read_at IS NULL')->fetchColumn()]);
