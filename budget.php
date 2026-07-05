<?php
$page_title = 'Budget Planning and Allocation'; $active = 'budget';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/functions.php';

$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if ($_POST['action'] === 'add') {
        $fiscal_year = (int)$_POST['fiscal_year'];
        $department_id = (int)$_POST['department_id'];
        $total = (float)$_POST['total_allocation'];
        if ($fiscal_year && $department_id && $total > 0) {
            $id = generate_id($pdo, 'budgets', 'budget_id', 'BUD');
            $stmt = $pdo->prepare("INSERT INTO budgets (budget_id, fiscal_year, department_id, total_allocation, status, created_by) VALUES (?,?,?,?,?,?)");
            $stmt->execute([$id, $fiscal_year, $department_id, $total, 'Active', $_SESSION['user_id']]);
            log_action($pdo, 'Budget Planning', "Added budget $id");
            $success = "Budget $id created.";
        } else { $error = 'Please fill all fields with valid values.'; }
    } elseif ($_POST['action'] === 'delete') {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM budgets WHERE budget_id = ?");
        $stmt->execute([$id]);
        log_action($pdo, 'Budget Planning', "Deleted budget $id");
        $success = "Budget $id deleted.";
    }
}

$departments = $pdo->query("SELECT * FROM departments WHERE status='Active'")->fetchAll();
$budgets = $pdo->query("
    SELECT b.*, d.name AS department_name, (b.total_allocation - b.used_amount) AS available
    FROM budgets b JOIN departments d ON b.department_id = d.department_id
    ORDER BY b.created_at DESC
")->fetchAll();
?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

<div class="panel">
  <div class="panel-header"><h3>Create Budget</h3></div>
  <form method="POST">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="add">
    <div class="form-row">
      <div class="form-group"><label>Fiscal Year</label><input type="number" name="fiscal_year" value="<?php echo date('Y'); ?>" required></div>
      <div class="form-group"><label>Department</label>
        <select name="department_id" required>
          <?php foreach ($departments as $d): ?>
          <option value="<?php echo $d['department_id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>Total Allocation (₱)</label><input type="number" step="0.01" name="total_allocation" required></div>
    </div>
    <button class="btn" type="submit">+ Create Budget</button>
  </form>
</div>

<div class="panel">
  <div class="panel-header"><h3>Budgets</h3></div>
  <table>
    <tr><th>Budget ID</th><th>Department</th><th>Fiscal Year</th><th>Total</th><th>Used</th><th>Available</th><th>Status</th><th>Action</th></tr>
    <?php foreach ($budgets as $b): ?>
    <tr>
      <td><?php echo htmlspecialchars($b['budget_id']); ?></td>
      <td><?php echo htmlspecialchars($b['department_name']); ?></td>
      <td><?php echo htmlspecialchars($b['fiscal_year']); ?></td>
      <td>₱<?php echo number_format($b['total_allocation'],2); ?></td>
      <td>₱<?php echo number_format($b['used_amount'],2); ?></td>
      <td>₱<?php echo number_format($b['available'],2); ?></td>
      <td><span class="badge badge-<?php echo strtolower($b['status']); ?>"><?php echo htmlspecialchars($b['status']); ?></span></td>
      <td>
        <form method="POST" style="display:inline" onsubmit="return confirm('Delete this budget?');">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?php echo htmlspecialchars($b['budget_id']); ?>">
          <button class="btn btn-danger" type="submit" style="padding:5px 10px;">Delete</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>