<?php
$page_title = 'Procurement and Financial Requests'; $active = 'procurement';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/functions.php';
$error=''; $success='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    if ($_POST['action']==='add') {
        $purpose=clean($_POST['purpose']); $amount=(float)$_POST['amount']; $date=$_POST['request_date'];
        if ($purpose && $amount>0 && $date) {
            $id = generate_id($pdo,'procurement_requests','pr_id','PR');
            $pdo->prepare("INSERT INTO procurement_requests (pr_id, requestor_id, purpose, amount, request_date, status) VALUES (?,?,?,?,?,?)")
                ->execute([$id,$_SESSION['user_id'],$purpose,$amount,$date,'Pending']);
            log_action($pdo,'Procurement Requests',"Added request $id");
            $success="Request $id submitted.";
        } else { $error='Please fill all fields correctly.'; }
    } elseif ($_POST['action']==='approve') {
        $id=$_POST['id'];
        $pdo->prepare("UPDATE procurement_requests SET status='Approved', approved_by=? WHERE pr_id=?")->execute([$_SESSION['user_id'],$id]);
        log_action($pdo,'Procurement Requests',"Approved request $id");
        $success="$id approved.";
    } elseif ($_POST['action']==='delete') {
        $id=$_POST['id'];
        $pdo->prepare("DELETE FROM procurement_requests WHERE pr_id=?")->execute([$id]);
        log_action($pdo,'Procurement Requests',"Deleted request $id");
        $success="$id deleted.";
    }
}
$rows = $pdo->query("
    SELECT p.*, u.full_name AS requestor_name FROM procurement_requests p
    JOIN users u ON p.requestor_id = u.user_id ORDER BY p.request_date DESC
")->fetchAll();
?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
<div class="panel">
  <div class="panel-header"><h3>New Request</h3></div>
  <form method="POST">
    <?php echo csrf_field(); ?><input type="hidden" name="action" value="add">
    <div class="form-row">
      <div class="form-group"><label>Purpose</label><input type="text" name="purpose" required></div>
      <div class="form-group"><label>Amount (₱)</label><input type="number" step="0.01" name="amount" required></div>
      <div class="form-group"><label>Date</label><input type="date" name="request_date" required></div>
    </div>
    <button class="btn" type="submit">+ Submit Request</button>
  </form>
</div>
<div class="panel">
  <div class="panel-header"><h3>Requests</h3></div>
  <table>
    <tr><th>PR ID</th><th>Requestor</th><th>Purpose</th><th>Amount</th><th>Date</th><th>Status</th><th>Action</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?php echo htmlspecialchars($r['pr_id']); ?></td>
      <td><?php echo htmlspecialchars($r['requestor_name']); ?></td>
      <td><?php echo htmlspecialchars($r['purpose']); ?></td>
      <td>₱<?php echo number_format($r['amount'],2); ?></td>
      <td><?php echo htmlspecialchars($r['request_date']); ?></td>
      <td><span class="badge badge-<?php echo strtolower($r['status']); ?>"><?php echo htmlspecialchars($r['status']); ?></span></td>
      <td>
        <?php if ($r['status']==='Pending' && $_SESSION['role'] !== 'Viewer'): ?>
        <form method="POST" style="display:inline">
          <?php echo csrf_field(); ?><input type="hidden" name="action" value="approve">
          <input type="hidden" name="id" value="<?php echo htmlspecialchars($r['pr_id']); ?>">
          <button class="btn" type="submit" style="padding:5px 10px;">Approve</button>
        </form>
        <?php endif; ?>
        <form method="POST" style="display:inline" onsubmit="return confirm('Delete?');">
          <?php echo csrf_field(); ?><input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?php echo htmlspecialchars($r['pr_id']); ?>">
          <button class="btn btn-danger" type="submit" style="padding:5px 10px;">Delete</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>