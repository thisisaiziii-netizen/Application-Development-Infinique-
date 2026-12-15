
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear the logged-in user's session
$_SESSION = [];
session_destroy();

// Return to login/register page
header('Location: /Infinique/login_register.php');
exit;
