<?php
$page_title = 'Fund Management and Allocation'; $active = 'fund';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/functions.php';
$error=''; $success='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    if ($_POST['action']==='add') {
        $source=clean($_POST['source']); $to=clean($_POST['allocated_to']);
        $amount=(float)$_POST['amount']; $date=$_POST['date_allocated'];
        if ($source && $to && $amount>0 && $date) {
            $id = generate_id($pdo,'funds','fund_id','FUND');
            $pdo->prepare("INSERT INTO funds (fund_id, source, allocated_to, amount, date_allocated, status, created_by) VALUES (?,?,?,?,?,?,?)")
                ->execute([$id,$source,$to,$amount,$date,'Allocated',$_SESSION['user_id']]);
            log_action($pdo,'Fund Management',"Added fund $id");
            $success="Fund $id allocated.";
        } else { $error='Please fill all fields correctly.'; }
    } elseif ($_POST['action']==='delete') {
        $id=$_POST['id'];
        $pdo->prepare("DELETE FROM funds WHERE fund_id=?")->execute([$id]);
        log_action($pdo,'Fund Management',"Deleted fund $id");
        $success="$id deleted.";
    }
}
$rows = $pdo->query("SELECT * FROM funds ORDER BY date_allocated DESC")->fetchAll();
?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
<div class="panel">
  <div class="panel-header"><h3>Allocate Fund</h3></div>
  <form method="POST">
    <?php echo csrf_field(); ?><input type="hidden" name="action" value="add">
    <div class="form-row">
      <div class="form-group"><label>Source</label><input type="text" name="source" placeholder=></div>
      <div class="form-group"><label>Allocated To</label><input type="text" name="allocated_to" placeholder= ></div>
      <div class="form-group"><label>Amount (₱)</label><input type="number" step="0.01" name="amount" required></div>
      <div class="form-group"><label>Date</label><input type="date" name="date_allocated" required></div>
    </div>
    <button class="btn" type="submit">+ Allocate Fund</button>
  </form>
</div>
<div class="panel">
  <div class="panel-header"><h3>Funds</h3></div>
  <table>
    <tr><th>Fund ID</th><th>Source</th><th>Allocated To</th><th>Amount</th><th>Date</th><th>Status</th><th>Action</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?php echo htmlspecialchars($r['fund_id']); ?></td>
      <td><?php echo htmlspecialchars($r['source']); ?></td>
      <td><?php echo htmlspecialchars($r['allocated_to']); ?></td>
      <td>₱<?php echo number_format($r['amount'],2); ?></td>
      <td><?php echo htmlspecialchars($r['date_allocated']); ?></td>
      <td><span class="badge badge-<?php echo strtolower($r['status']); ?>"><?php echo htmlspecialchars($r['status']); ?></span></td>
      <td>
        <form method="POST" style="display:inline" onsubmit="return confirm('Delete?');">
          <?php echo csrf_field(); ?><input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?php echo htmlspecialchars($r['fund_id']); ?>">
          <button class="btn btn-danger" type="submit" style="padding:5px 10px;">Delete</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>