<?php
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) { 
    header('Location: /fms/dashboard.php'); 
    exit; 
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user) {
        $error = 'Invalid username or password.';
    } elseif ($user['status'] === 'Locked') {
        $error = 'This account is locked due to too many failed attempts. Contact an administrator.';
    } elseif ($user['status'] === 'Inactive') {
        $error = 'This account is inactive.';
    } elseif (!password_verify($password, $user['password_hash'])) {
        $attempts = $user['failed_attempts'] + 1;
        $newStatus = $attempts >= 5 ? 'Locked' : $user['status'];

        $upd = $pdo->prepare('UPDATE users SET failed_attempts = ?, status = ? WHERE user_id = ?');
        $upd->execute([$attempts, $newStatus, $user['user_id']]);

        $error = $newStatus === 'Locked'
            ? 'Too many failed attempts. Account has been locked.'
            : 'Invalid username or password.';
    } else {

        // Successful login
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];

        $upd = $pdo->prepare('UPDATE users SET failed_attempts = 0, last_login = NOW() WHERE user_id = ?');
        $upd->execute([$user['user_id']]);

        log_action($pdo, 'Authentication', 'User logged in: ' . $user['username']);

        header('Location: /fms/dashboard.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<title>FMS - Login</title>

<link rel="stylesheet" href="/fms/assets/css/style.css">

<style>

body{
    display:flex;
    align-items:center;
    justify-content:center;
    min-height:100vh;
    background:#0f1c3f;
}

.login-card{
    background:#fff;
    padding:40px;
    border-radius:10px;
    width:360px;
    box-shadow:0 10px 30px rgba(0,0,0,.3);
    text-align:center;
}

/* NEW LOGO STYLE */
.login-logo{
    width:100px;
    height:100px;
    object-fit:contain;
    margin-bottom:15px;
}

.login-card h1{
    font-size:20px;
    margin-bottom:20px;
    color:#0f1c3f;
}

.form-group{
    margin-bottom:14px;
    text-align:left;
}

.form-group label{
    display:block;
    font-size:13px;
    margin-bottom:5px;
}

.form-group input{
    width:100%;
    padding:10px;
    border:1px solid #ccc;
    border-radius:6px;
    box-sizing:border-box;
}

button{
    width:100%;
    padding:12px;
    background:#1565d8;
    color:#fff;
    border:none;
    border-radius:6px;
    font-size:15px;
    cursor:pointer;
}

button:hover{
    background:#0f4fb0;
}

</style>

</head>

<body>

<div class="login-card">

    <!-- LOGO -->
    <img src="/fms/assets/images/logo.png"
         alt="System Logo"
         class="login-logo">

    <h1>FINANCIAL MANAGEMENT SYSTEM</h1>

    <?php if ($error): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <?php echo csrf_field(); ?>

        <div class="form-group">
            <label>Username</label>
            <input type="text"
                   name="username"
                   required
                   autofocus>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password"
                   name="password"
                   required>
        </div>

        <button type="submit">Login</button>

    </form>

</div>

</body>

</html>