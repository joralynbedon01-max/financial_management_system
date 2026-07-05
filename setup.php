<?php

require_once __DIR__ . '/includes/auth.php'; 

$count = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($count > 0) {
    http_response_code(403);
    die('Setup has already been completed. Delete setup.php for security.');
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $full_name = trim($_POST['full_name'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    // ---- Validation ----
    if ($full_name === '' || $username === '' || $email === '' || $password === '') {
        $errors[] = 'All fields are required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{4,50}$/', $username)) {
        $errors[] = 'Username must be 4-50 characters (letters, numbers, underscore only).';
    }
    if (strlen($password) < 10) {
        $errors[] = 'Password must be at least 10 characters long.';
    }
    if (!preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must include at least one uppercase letter and one number.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    // ---- Create the account ----
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT); // bcrypt, auto-salted
        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, username, email, password_hash, role, status)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$full_name, $username, $email, $hash, 'Admin', 'Active']);
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>FMS - Initial Setup</title>
<style>
    body { font-family: 'Segoe UI', Arial, sans-serif; background:#0f1c3f; margin:0;
           display:flex; align-items:center; justify-content:center; min-height:100vh; }
    .card { background:#fff; padding:40px; border-radius:10px; width:380px; box-shadow:0 10px 30px rgba(0,0,0,.3); }
    h1 { font-size:20px; color:#0f1c3f; margin-bottom:4px; }
    p.sub { color:#666; font-size:13px; margin-top:0; margin-bottom:20px; }
    label { display:block; font-size:13px; color:#333; margin:12px 0 4px; }
    input { width:100%; padding:10px; border:1px solid #ccc; border-radius:6px; box-sizing:border-box; font-size:14px; }
    button { width:100%; margin-top:20px; padding:12px; background:#1565d8; color:#fff; border:none;
             border-radius:6px; font-size:15px; cursor:pointer; }
    button:hover { background:#0f4fb0; }
    .error { background:#fdeaea; color:#b02a2a; padding:10px; border-radius:6px; font-size:13px; margin-bottom:10px; }
    .success { background:#e6f7ee; color:#1a7a45; padding:15px; border-radius:6px; font-size:14px; }
</style>
</head>
<body>
<div class="card">
    <h1>Financial Management System</h1>
    <p class="sub">One-time setup &mdash; create your Administrator account</p>

    <?php if ($success): ?>
        <div class="success">
            Admin account created successfully.<br><br>
            <strong>Important:</strong> delete <code>setup.php</code> from your project now,
            then go to <a href="login.php">login.php</a> to sign in.
        </div>
    <?php else: ?>
        <?php foreach ($errors as $err): ?>
            <div class="error"><?php echo htmlspecialchars($err); ?></div>
        <?php endforeach; ?>

        <form method="POST" autocomplete="off">
            <?php echo csrf_field(); ?>
            <label>Full Name</label>
            <input type="text" name="full_name" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" required>

            <label>Username</label>
            <input type="text" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>

            <label>Email</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>

            <label>Password</label>
            <input type="password" name="password" required>

            <label>Confirm Password</label>
            <input type="password" name="confirm_password" required>

            <button type="submit">Create Admin Account</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
