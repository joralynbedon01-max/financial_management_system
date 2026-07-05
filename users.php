<?php

$page_title = 'User Management';
$active = 'users';

require_once __DIR__ . '/includes/header.php';

require_role(['Admin']);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    if ($_POST['action'] === 'add') {

        $name     = trim($_POST['full_name']);
        $username = trim($_POST['username']);
        $email    = trim($_POST['email']);
        $password = $_POST['password'];
        $role     = $_POST['role'];

        if (empty($name) || empty($username) || empty($email) || empty($password)) {

            $error = "Please fill in all fields.";

        }

        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            $error = "Invalid email address.";

        }

        elseif (!preg_match('/^[a-zA-Z0-9_]{4,50}$/', $username)) {

            $error = "Username must contain only letters, numbers, and underscores.";

        }

        elseif (strlen($password) < 10) {

            $error = "Password must be at least 10 characters.";

        }

        else {

            $check = $pdo->prepare("SELECT user_id FROM users WHERE username=? OR email=?");
            $check->execute([$username, $email]);

            if ($check->fetch()) {

                $error = "Username or email already exists.";

            }

            else {

                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("
                    INSERT INTO users
                    (full_name, username, email, password_hash, role, status, failed_attempts)
                    VALUES
                    (?, ?, ?, ?, ?, 'Active', 0)
                ");

                $stmt->execute([
                    $name,
                    $username,
                    $email,
                    $hash,
                    $role
                ]);

                log_action($pdo, "User Management", "Created user: ".$username);

                $success = "User account created successfully.";

            }

        }

    }

    if ($_POST['action'] === 'toggle_status') {

        $id = (int)$_POST['id'];

        $stmt = $pdo->prepare("SELECT status FROM users WHERE user_id=?");
        $stmt->execute([$id]);

        $current = $stmt->fetchColumn();

        if ($current == "Active") {

            $new = "Inactive";

        } else {

            $new = "Active";

        }

        $stmt = $pdo->prepare("
            UPDATE users
            SET status=?, failed_attempts=0
            WHERE user_id=?
        ");

        $stmt->execute([$new, $id]);

        log_action($pdo, "User Management", "Changed account status");

        $success = "User status updated.";

    }

}

$users = $pdo->query("
SELECT *
FROM users
ORDER BY user_id DESC
")->fetchAll();

?>

<?php if($error): ?>

<div class="alert alert-error">

    <?php echo htmlspecialchars($error); ?>

</div>

<?php endif; ?>


<?php if($success): ?>

<div class="alert alert-success">

    <?php echo htmlspecialchars($success); ?>

</div>

<?php endif; ?>


<div class="panel">

    <div class="panel-header">

        <h3>Create User</h3>

    </div>

    <form method="POST">

        <?php echo csrf_field(); ?>

        <input
            type="hidden"
            name="action"
            value="add">

        <div class="form-row">

            <div class="form-group">

                <label>Full Name</label>

                <input
                    type="text"
                    name="full_name"
                    required>

            </div>

            <div class="form-group">

                <label>Username</label>

                <input
                    type="text"
                    name="username"
                    required>

            </div>

            <div class="form-group">

                <label>Email</label>

                <input
                    type="email"
                    name="email"
                    required>

            </div>

            <div class="form-group">

                <label>Password</label>

                <input
                    type="password"
                    name="password"
                    required>

            </div>

            <div class="form-group">

                <label>Role</label>

                <select name="role">

                    <option>Viewer</option>

                    <option>Approver</option>

                    <option>Finance Officer</option>

                    <option>Admin</option>

                </select>

            </div>

        </div>

        <button
            class="btn"
            type="submit">

            + Create User

        </button>

    </form>

</div>


<div class="panel">

    <div class="panel-header">

        <h3>Registered Users</h3>

    </div>

    <table>

        <tr>

            <th>Name</th>

            <th>Username</th>

            <th>Email</th>

            <th>Role</th>

            <th>Status</th>

            <th>Last Login</th>

            <th>Action</th>

        </tr>

        <?php foreach($users as $u): ?>

        <tr>

            <td><?php echo htmlspecialchars($u['full_name']); ?></td>

            <td><?php echo htmlspecialchars($u['username']); ?></td>

            <td><?php echo htmlspecialchars($u['email']); ?></td>

            <td><?php echo htmlspecialchars($u['role']); ?></td>

            <td>

                <span class="badge badge-<?php echo strtolower($u['status']); ?>">

                    <?php echo htmlspecialchars($u['status']); ?>

                </span>

            </td>

            <td>

                <?php echo $u['last_login'] ? $u['last_login'] : "Never"; ?>

            </td>

            <td>

                <form method="POST">

                    <?php echo csrf_field(); ?>

                    <input
                        type="hidden"
                        name="action"
                        value="toggle_status">

                    <input
                        type="hidden"
                        name="id"
                        value="<?php echo $u['user_id']; ?>">

                    <button
                        class="btn btn-secondary"
                        type="submit">

                        <?php

                        if($u['status']=="Active"){

                            echo "Deactivate";

                        }else{

                            echo "Activate";

                        }

                        ?>

                    </button>

                </form>

            </td>

        </tr>

        <?php endforeach; ?>

    </table>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>