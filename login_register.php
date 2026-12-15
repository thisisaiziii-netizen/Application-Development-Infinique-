<?php
// ==========================================
// Infinique LOGIN AND REGISTRATION
// ==========================================

error_reporting(E_ALL);
ini_set('display_errors', 0);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/functions.php';

// Make sure database connection exists.
if (!isset($pdo)) {
    die('Database connection error: PDO connection $pdo was not found in config/config.php.');
}

// ==========================================
// HELPER FUNCTION
// ==========================================

function authRedirect($page)
{
    header("Location: " . $page);
    exit();
}

// ==========================================
// SELECT ACTIVE FORM
// ==========================================

if ($_SERVER['REQUEST_METHOD']==='POST') verify_csrf();
$activeForm = $_SESSION['active_form'] ?? 'login';
unset($_SESSION['active_form']);

// ==========================================
// REGISTER CUSTOMER
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {

    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (
        $name === '' || strlen($name)>100 || strlen($email)>150 || strlen($password)>72 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($password) < 8 || !preg_match('/[A-Z]/',$password) || !preg_match('/[a-z]/',$password) || !preg_match('/[0-9]/',$password)
    ) {
        $_SESSION['register_error'] =
            'Please enter a valid name, email and password of at least 8 characters with upper/lowercase and a number.';

        $_SESSION['active_form'] = 'register';

        authRedirect('login_register.php');
    }

    try {

        // Check whether email already exists.
        $checkEmail = $pdo->prepare(
            "SELECT id FROM users WHERE email = ? LIMIT 1"
        );

        $checkEmail->execute([$email]);

        if ($checkEmail->fetch()) {

            $_SESSION['register_error'] =
                'Email is already registered!';

            $_SESSION['active_form'] = 'register';

            authRedirect('login_register.php');
        }

        // Hash password.
        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        // Public registration always creates a customer.
        $role = 'customer';

        // Insert new customer.
        $insertUser = $pdo->prepare(
            "INSERT INTO users (name, email, password, role)
             VALUES (?, ?, ?, ?)"
        );

        $insertUser->execute([
            $name,
            $email,
            $hashedPassword,
            $role
        ]);

        // Registration successful.
        $_SESSION['register_success'] =
            'Registration successful! Please login with your new account.';

        $_SESSION['active_form'] = 'login';

        authRedirect('login_register.php');

    } catch (PDOException $e) {

        // Duplicate email or database error.
        if ($e->getCode() == '23000') {
            $_SESSION['register_error'] =
                'This email address is already registered.';
        } else {
            log_failure('authentication_database_error',$pdo);

            $_SESSION['register_error'] =
                'Registration failed. Please check your database configuration.';
        }

        $_SESSION['active_form'] = 'register';

        authRedirect('login_register.php');
    }
}

// ==========================================
// LOGIN EXISTING USER
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    try {

        // Find account.
        $stmt = $pdo->prepare(
            "SELECT id, name, email, password, role,failed_logins,locked_until
             FROM users
             WHERE email = ?
             LIMIT 1"
        );

        $stmt->execute([$email]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verify password.
        if ($user && $user['locked_until'] && strtotime($user['locked_until'])>time()) {
            $_SESSION['login_error']='Too many attempts. Try again in 15 minutes.';$_SESSION['active_form']='login';authRedirect('login_register.php');
        }
        if ($user && password_verify($password, $user['password'])) {

            $pdo->prepare('UPDATE users SET failed_logins=0,locked_until=NULL WHERE id=?')->execute([$user['id']]);
            // Regenerate session ID.
            session_regenerate_id(true);

            // Save logged-in user.
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role']
            ];

            // Restore recent saved bag and merge with guest bag.
            $q=$pdo->prepare('SELECT cart_json FROM saved_carts WHERE user_id=? AND updated_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)');$q->execute([$user['id']]);
            $saved=json_decode((string)$q->fetchColumn(),true)?:[];
            foreach($saved as $v=>$n) $_SESSION['bag'][$v]=min(5,(int)$n+(int)($_SESSION['bag'][$v]??0));
            bag_rows($pdo);bag_save($pdo);
            // Redirect according to role.
            if ($user['role'] === 'admin') {
                authRedirect('admin/index.php');
            } else {
                authRedirect('index.php');
            }

        } else {

            $_SESSION['login_error'] =
                'Incorrect email or password.';
            if($user){$attempts=($user['locked_until'] && strtotime($user['locked_until'])<=time())?1:(int)$user['failed_logins']+1;$pdo->prepare('UPDATE users SET failed_logins=?,locked_until=? WHERE id=?')->execute([$attempts,$attempts>=5?date('Y-m-d H:i:s',time()+900):null,$user['id']]);}

            $_SESSION['active_form'] = 'login';

            authRedirect('login_register.php');
        }

    } catch (PDOException $e) {

        log_failure('authentication_database_error',$pdo);

        $_SESSION['login_error'] =
            'Login failed. Please try again.';

        $_SESSION['active_form'] = 'login';

        authRedirect('login_register.php');
    }
}

// ==========================================
// GET MESSAGES
// ==========================================

$loginError = $_SESSION['login_error'] ?? '';
$registerError = $_SESSION['register_error'] ?? '';
$registerSuccess = $_SESSION['register_success'] ?? '';

unset(
    $_SESSION['login_error'],
    $_SESSION['register_error'],
    $_SESSION['register_success']
);

// Escape output safely.
function authEscape($value)
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Infinique | Login & Register</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f2f2f2;
            padding: 20px;
        }

        .auth-container {
            width: 100%;
            max-width: 420px;
            background: #fff;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.10);
        }

        .brand {
            text-align: center;
            font-size: 32px;
            font-weight: bold;
            letter-spacing: 3px;
            margin-bottom: 25px;
        }

        .brand span {
            color: #d49b45;
        }

        .form-box {
            display: none;
        }

        .form-box.active {
            display: block;
        }

        h2 {
            text-align: center;
            margin-bottom: 25px;
            color: #222;
        }

        input {
            width: 100%;
            padding: 13px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            outline: none;
            font-size: 15px;
        }

        input:focus {
            border-color: #222;
        }

        button {
            width: 100%;
            padding: 13px;
            background: #222;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover {
            background: #444;
        }

        .switch-text {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
            color: #555;
        }

        .switch-text a {
            color: #b47b2b;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
        }

        .message {
            padding: 12px;
            margin-bottom: 18px;
            border-radius: 6px;
            text-align: center;
            font-size: 14px;
        }

        .error {
            background: #ffe5e5;
            color: #b00020;
        }

        .success {
            background: #e3f8e8;
            color: #176b2c;
        }

        .note {
            text-align: center;
            color: #777;
            font-size: 12px;
            margin-top: 15px;
        }
    </style>

</head>

<body>

<div class="auth-container">

    <div class="brand">
        Infinique<span>.</span>
    </div>

    <?php if ($registerSuccess): ?>
        <div class="message success">
            <?= authEscape($registerSuccess) ?>
        </div>
    <?php endif; ?>


    <!-- LOGIN FORM -->

    <div
        class="form-box <?= $activeForm === 'login' ? 'active' : '' ?>"
        id="login-form"
    >

        <h2>Welcome Back</h2>

        <?php if ($loginError): ?>
            <div class="message error">
                <?= authEscape($loginError) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login_register.php"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>">

            <input
                type="email"
                name="email"
                placeholder="Email Address"
                autocomplete="email"
                required
            >

            <input
                type="password"
                name="password"
                placeholder="Password"
                autocomplete="current-password"
                required
            >

            <button type="submit" name="login">
                Login
            </button>

        </form>

        <p class="switch-text">
            Don't have an account?
            <a onclick="showForm('register-form')">
                Register
            </a>
        </p>

    </div>


    <!-- REGISTER FORM -->

    <div
        class="form-box <?= $activeForm === 'register' ? 'active' : '' ?>"
        id="register-form"
    >

        <h2>Create Account</h2>

        <?php if ($registerError): ?>
            <div class="message error">
                <?= authEscape($registerError) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login_register.php"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>">

            <input
                type="text"
                name="name"
                placeholder="Full Name"
                autocomplete="name"
                required
            >

            <input
                type="email"
                name="email"
                placeholder="Email Address"
                autocomplete="email"
                required
            >

            <input
                type="password"
                name="password"
                placeholder="Password (minimum 8 characters)"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <button type="submit" name="register">
                Create Account
            </button>

        </form>

        <p class="switch-text">
            Already have an account?
            <a onclick="showForm('login-form')">
                Login
            </a>
        </p>

        <p class="note">
            New accounts are registered as customers.
        </p>

    </div>

</div>


<script>

function showForm(formId) {

    document.querySelectorAll('.form-box').forEach(function(form) {
        form.classList.remove('active');
    });

    document.getElementById(formId).classList.add('active');

}

</script>

</body>
</html>
