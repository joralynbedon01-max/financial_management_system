<?php
$page_title = 'Settings';
$active = 'settings';
require_once __DIR__ . '/includes/header.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE user_id=?");
    $stmt->execute([$_SESSION['user_id']]);
    $hash = $stmt->fetchColumn();

    if (!password_verify($current, $hash)) {

        $error = 'Current password is incorrect.';

    } elseif (strlen($new) < 10) {

        $error = 'New password must be at least 10 characters.';

    } elseif ($new !== $confirm) {

        $error = 'New passwords do not match.';

    } else {

        $newHash = password_hash($new, PASSWORD_DEFAULT);

        $pdo->prepare("UPDATE users SET password_hash=? WHERE user_id=?")
            ->execute([$newHash, $_SESSION['user_id']]);

        log_action($pdo, 'Settings', 'Changed own password');

        $success = 'Password updated successfully.';
    }
}
?>

<style>

.settings-container{
    display:flex;
    justify-content:center;
    align-items:center;
    min-height:75vh;
}

.settings-panel{
    width:100%;
    max-width:480px;
    padding:30px;
}

.settings-panel .panel-header{
    justify-content:center;
    margin-bottom:25px;
}

.settings-panel h3{
    font-size:24px;
    color:#0f1c3f;
}

.settings-panel .form-group{
    margin-bottom:18px;
}

.settings-panel label{
    display:block;
    margin-bottom:8px;
    font-weight:600;
}

.settings-panel input{
    width:100%;
    padding:12px;
    border:1px solid #ccc;
    border-radius:8px;
    font-size:14px;
    transition:.3s;
}

.settings-panel input:focus{
    outline:none;
    border-color:#1565d8;
    box-shadow:0 0 8px rgba(21,101,216,.25);
}

.update-btn{
    width:100%;
    margin-top:10px;
    padding:12px;
    font-size:15px;
}

</style>

<?php if ($error): ?>

<div class="alert alert-error">
    <?php echo htmlspecialchars($error); ?>
</div>

<?php endif; ?>

<?php if ($success): ?>

<div class="alert alert-success">
    <?php echo htmlspecialchars($success); ?>
</div>

<?php endif; ?>

<div class="settings-container">

    <div class="panel settings-panel">

        <div class="panel-header">

            <h3>Change Password</h3>

        </div>

        <form method="POST">

            <?php echo csrf_field(); ?>

            <div class="form-group">

                <label>Current Password</label>

                <input
                    type="password"
                    name="current_password"
                    required>

            </div>

            <div class="form-group">

                <label>New Password</label>

                <input
                    type="password"
                    name="new_password"
                    required>

            </div>

            <div class="form-group">

                <label>Confirm New Password</label>

                <input
                    type="password"
                    name="confirm_password"
                    required>

            </div>

            <button
                class="btn update-btn"
                type="submit">

                Update Password

            </button>

        </form>

    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>