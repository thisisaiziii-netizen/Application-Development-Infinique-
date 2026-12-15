<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) {
    redirect((current_user()['role'] ?? '') === 'admin' ? 'admin/index.php' : 'index.php');
}
$_SESSION['active_form'] = 'register';
redirect('login_register.php');
