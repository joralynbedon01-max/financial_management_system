<?php
$page_title = 'Expense and Disbursement Tracking'; $active = 'expense';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/functions.php';
$error=''; $success='';
$departments = $pdo->query("SELECT * FROM departments WHERE status='Active'")->fetchAll();
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    if ($_POST['action']==='add') {
        $desc=clean($_POST['description']); $cat=clean($_POST['category']);
        $dept=(int)$_POST['department_id']; $amount=(float)$_POST['amount']; $date=$_POST['expense_date'];
        if ($desc && $cat && $amount>0 && $date) {
            $id = generate_id($pdo,'expenses','expense_id','EXP');
            $stmt=$pdo->prepare("INSERT INTO expenses (expense_id, description, category, department_id, amount, expense_date, status, recorded_by) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->execute([$id,$desc,$cat,$dept,$amount,$date,'Pending',$_SESSION['user_id']]);
            log_action($pdo,'Expense Tracking',"Added expense $id");
            $success="Expense $id recorded.";
        } else { $error='Please fill all fields correctly.'; }
    } elseif ($_POST['action']==='approve') {
        $id=$_POST['id'];
        $pdo->prepare("UPDATE expenses SET status='Approved', approved_by=? WHERE expense_id=?")->execute([$_SESSION['user_id'],$id]);
        log_action($pdo,'Expense Tracking',"Approved expense $id");
        $success="Expense $id approved.";
    } elseif ($_POST['action']==='delete') {
        $id=$_POST['id'];
        $pdo->prepare("DELETE FROM expenses WHERE expense_id=?")->execute([$id]);
        log_action($pdo,'Expense Tracking',"Deleted expense $id");
        $success="Expense $id deleted.";
    }
}
$expenses = $pdo->query("SELECT e.*, d.name department_name FROM expenses e LEFT JOIN departments d ON e.department_id=d.department_id ORDER BY expense_date DESC")->fetchAll();
?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
<div class="panel">
  <div class="panel-header"><h3>Add Expense</h3></div>
  <form method="POST">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="add">
    <div class="form-row">
      <div class="form-group"><label>Description</label><input type="text" name="description" required></div>
      <div class="form-group"><label>Category</label><input type="text" name="category" required></div>
      <div class="form-group"><label>Department</label>
        <select name="department_id"><?php foreach($departments as $d): ?><option value="<?php echo $d['department_id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option><?php endforeach; ?></select>
      </div>
      <div class="form-group"><label>Amount (₱)</label><input type="number" step="0.01" name="amount" required></div>
      <div class="form-group"><label>Date</label><input type="date" name="expense_date" required></div>
    </div>
    <button class="btn" type="submit">+ Add Expense</button>
  </form>
</div>
<div class="panel">
  <div class="panel-header"><h3>Expense Records</h3></div>
  <table>
    <tr><th>ID</th><th>Description</th><th>Category</th><th>Department</th><th>Amount</th><th>Date</th><th>Status</th><th>Action</th></tr>
    <?php foreach ($expenses as $e): ?>
    <tr>
      <td><?php echo htmlspecialchars($e['expense_id']); ?></td>
      <td><?php echo htmlspecialchars($e['description']); ?></td>
      <td><?php echo htmlspecialchars($e['category']); ?></td>
      <td><?php echo htmlspecialchars($e['department_name'] ?? ''); ?></td>
      <td>₱<?php echo number_format($e['amount'],2); ?></td>
      <td><?php echo htmlspecialchars($e['expense_date']); ?></td>
      <td><span class="badge badge-<?php echo strtolower($e['status']); ?>"><?php echo htmlspecialchars($e['status']); ?></span></td>
      <td>
        <?php if ($e['status']==='Pending'): ?>
        <form method="POST" style="display:inline">
          <?php echo csrf_field(); ?><input type="hidden" name="action" value="approve">
          <input type="hidden" name="id" value="<?php echo htmlspecialchars($e['expense_id']); ?>">
          <button class="btn" type="submit" style="padding:5px 10px;">Approve</button>
        </form>
        <?php endif; ?>
        <form method="POST" style="display:inline" onsubmit="return confirm('Delete this record?');">
          <?php echo csrf_field(); ?><input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?php echo htmlspecialchars($e['expense_id']); ?>">
          <button class="btn btn-danger" type="submit" style="padding:5px 10px;">Delete</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>