<?php
$page_title = 'Accounts Receivable Management'; $active = 'receivable';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/functions.php';
$error=''; $success='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    if ($_POST['action']==='add') {
        $cust=clean($_POST['customer']); $inv=clean($_POST['invoice_no']);
        $due=$_POST['due_date']; $amount=(float)$_POST['amount'];
        if ($cust && $inv && $due && $amount>0) {
            $id = generate_id($pdo,'accounts_receivable','ar_id','AR');
            $pdo->prepare("INSERT INTO accounts_receivable (ar_id, customer, invoice_no, due_date, amount, status, created_by) VALUES (?,?,?,?,?,?,?)")
                ->execute([$id,$cust,$inv,$due,$amount,'Unpaid',$_SESSION['user_id']]);
            log_action($pdo,'Accounts Receivable',"Added receivable $id");
            $success="Receivable $id added.";
        } else { $error='Please fill all fields correctly.'; }
    } elseif ($_POST['action']==='mark_paid') {
        $id=$_POST['id'];
        $pdo->prepare("UPDATE accounts_receivable SET status='Paid' WHERE ar_id=?")->execute([$id]);
        log_action($pdo,'Accounts Receivable',"Marked $id as Paid");
        $success="$id marked as Paid.";
    } elseif ($_POST['action']==='delete') {
        $id=$_POST['id'];
        $pdo->prepare("DELETE FROM accounts_receivable WHERE ar_id=?")->execute([$id]);
        log_action($pdo,'Accounts Receivable',"Deleted receivable $id");
        $success="$id deleted.";
    }
}
$rows = $pdo->query("SELECT * FROM accounts_receivable ORDER BY due_date ASC")->fetchAll();
?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
<div class="panel">
  <div class="panel-header"><h3>Add Receivable</h3></div>
  <form method="POST">
    <?php echo csrf_field(); ?><input type="hidden" name="action" value="add">
    <div class="form-row">
      <div class="form-group"><label>Customer</label><input type="text" name="customer" required></div>
      <div class="form-group"><label>Invoice No.</label><input type="text" name="invoice_no" required></div>
      <div class="form-group"><label>Due Date</label><input type="date" name="due_date" required></div>
      <div class="form-group"><label>Amount (₱)</label><input type="number" step="0.01" name="amount" required></div>
    </div>
    <button class="btn" type="submit">+ Add Receivable</button>
  </form>
</div>
<div class="panel">
  <div class="panel-header"><h3>Receivables</h3></div>
  <table>
    <tr><th>AR ID</th><th>Customer</th><th>Invoice No.</th><th>Due Date</th><th>Amount</th><th>Status</th><th>Action</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?php echo htmlspecialchars($r['ar_id']); ?></td>
      <td><?php echo htmlspecialchars($r['customer']); ?></td>
      <td><?php echo htmlspecialchars($r['invoice_no']); ?></td>
      <td><?php echo htmlspecialchars($r['due_date']); ?></td>
      <td>₱<?php echo number_format($r['amount'],2); ?></td>
      <td><span class="badge badge-<?php echo strtolower($r['status']); ?>"><?php echo htmlspecialchars($r['status']); ?></span></td>
      <td>
        <?php if ($r['status']!=='Paid'): ?>
        <form method="POST" style="display:inline">
          <?php echo csrf_field(); ?><input type="hidden" name="action" value="mark_paid">
          <input type="hidden" name="id" value="<?php echo htmlspecialchars($r['ar_id']); ?>">
          <button class="btn" type="submit" style="padding:5px 10px;">Mark Paid</button>
        </form>
        <?php endif; ?>
        <form method="POST" style="display:inline" onsubmit="return confirm('Delete?');">
          <?php echo csrf_field(); ?><input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?php echo htmlspecialchars($r['ar_id']); ?>">
          <button class="btn btn-danger" type="submit" style="padding:5px 10px;">Delete</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>