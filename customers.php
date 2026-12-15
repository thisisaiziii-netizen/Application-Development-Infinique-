<?php
require_once __DIR__ . '/../includes/functions.php'; require_admin();
$customers=$pdo->query("SELECT id,name,email,role,created_at FROM users ORDER BY id DESC")->fetchAll();
$adminPage='Customers'; require __DIR__ . '/_layout.php';
?>
<div class="admin-heading"><p class="eyebrow">Infinique / COMMUNITY</p><h1>Customers</h1><p>Registered accounts in your Infinique store.</p></div><div class="admin-panel"><div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Account type</th><th>Joined</th></tr></thead><tbody><?php foreach($customers as $c): ?><tr><td><?= e($c['name']) ?></td><td><?= e($c['email']) ?></td><td><?= e($c['role']) ?></td><td><?= e($c['created_at']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php require __DIR__ . '/_footer.php'; ?>
