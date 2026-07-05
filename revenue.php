<?php
$page_title = 'Revenue Management'; $active = 'revenue';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/functions.php';
$error=''; $success='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    if ($_POST['action']==='add') {
        $source = clean($_POST['source']); $method = $_POST['payment_method'];
        $amount = (float)$_POST['amount']; $date = $_POST['date_received'];
        if ($source && $amount>0 && $date) {
            $id = generate_id($pdo,'revenues','revenue_id','REV');
            $stmt = $pdo->prepare("INSERT INTO revenues (revenue_id, source, payment_method, amount, date_received, status, recorded_by) VALUES (?,?,?,?,?,?,?)");
            $stmt->execute([$id,$source,$method,$amount,$date,'Received',$_SESSION['user_id']]);
            log_action($pdo,'Revenue Management',"Added revenue $id");
            $success = "Revenue $id recorded.";
        } else { $error='Please fill all fields correctly.'; }
    } elseif ($_POST['action']==='delete') {
        $id=$_POST['id'];
        $pdo->prepare("DELETE FROM revenues WHERE revenue_id=?")->execute([$id]);
        log_action($pdo,'Revenue Management',"Deleted revenue $id");
        $success="Revenue $id deleted.";
    }
}
$revenues = $pdo->query("SELECT * FROM revenues ORDER BY date_received DESC")->fetchAll();
?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
<div class="panel">
  <div class="panel-header"><h3>Add Revenue</h3></div>
  <form method="POST">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="add">
    <div class="form-row">
      <div class="form-group"><label>Source</label><input type="text" name="source" required></div>
      <div class="form-group"><label>Payment Method</label>
        <select name="payment_method"><option>Bank Transfer</option><option>Cash</option><option>Cheque</option><option>Online</option></select>
      </div>
      <div class="form-group"><label>Amount (₱)</label><input type="number" step="0.01" name="amount" required></div>
      <div class="form-group"><label>Date Received</label><input type="date" name="date_received" required></div>
    </div>
    <button class="btn" type="submit">+ Add Revenue</button>
  </form>
</div>
<div class="panel">
  <div class="panel-header"><h3>Revenue Records</h3></div>
  <table>
    <tr><th>Revenue ID</th><th>Source</th><th>Method</th><th>Amount</th><th>Date</th><th>Status</th><th>Action</th></tr>
    <?php foreach ($revenues as $r): ?>
    <tr>
      <td><?php echo htmlspecialchars($r['revenue_id']); ?></td>
      <td><?php echo htmlspecialchars($r['source']); ?></td>
      <td><?php echo htmlspecialchars($r['payment_method']); ?></td>
      <td>₱<?php echo number_format($r['amount'],2); ?></td>
      <td><?php echo htmlspecialchars($r['date_received']); ?></td>
      <td><span class="badge badge-<?php echo strtolower($r['status']); ?>"><?php echo htmlspecialchars($r['status']); ?></span></td>
      <td>
        <form method="POST" style="display:inline" onsubmit="return confirm('Delete this record?');">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?php echo htmlspecialchars($r['revenue_id']); ?>">
          <button class="btn btn-danger" type="submit" style="padding:5px 10px;">Delete</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>