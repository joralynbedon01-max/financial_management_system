<?php
$page_title = 'Asset and Depreciation Management'; $active = 'asset';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/functions.php';
$error=''; $success='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    if ($_POST['action']==='add') {
        $name=clean($_POST['asset_name']); $cat=clean($_POST['category']);
        $date=$_POST['date_acquired']; $cost=(float)$_POST['cost']; $rate=(float)$_POST['depreciation_rate'];
        if ($name && $cat && $date && $cost>0) {
            $id = generate_id($pdo,'assets','asset_id','AST');
            $pdo->prepare("INSERT INTO assets (asset_id, asset_name, category, date_acquired, cost, depreciation_rate, status, created_by) VALUES (?,?,?,?,?,?,?,?)")
                ->execute([$id,$name,$cat,$date,$cost,$rate,'Active',$_SESSION['user_id']]);
            log_action($pdo,'Asset Management',"Added asset $id");
            $success="Asset $id added.";
        } else { $error='Please fill all fields correctly.'; }
    } elseif ($_POST['action']==='delete') {
        $id=$_POST['id'];
        $pdo->prepare("DELETE FROM assets WHERE asset_id=?")->execute([$id]);
        log_action($pdo,'Asset Management',"Deleted asset $id");
        $success="$id deleted.";
    }
}
$rows = $pdo->query("SELECT * FROM assets ORDER BY date_acquired DESC")->fetchAll();
?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
<div class="panel">
  <div class="panel-header"><h3>Add Asset</h3></div>
  <form method="POST">
    <?php echo csrf_field(); ?><input type="hidden" name="action" value="add">
    <div class="form-row">
      <div class="form-group"><label>Asset Name</label><input type="text" name="asset_name" required></div>
      <div class="form-group"><label>Category</label><input type="text" name="category" placeholder=></div>
      <div class="form-group"><label>Date Acquired</label><input type="date" name="date_acquired" required></div>
      <div class="form-group"><label>Cost (₱)</label><input type="number" step="0.01" name="cost" required></div>
      <div class="form-group"><label>Depreciation Rate (%/yr)</label><input type="number" step="0.01" name="depreciation_rate" value="0"></div>
    </div>
    <button class="btn" type="submit">+ Add Asset</button>
  </form>
</div>
<div class="panel">
  <div class="panel-header"><h3>Assets</h3></div>
  <table>
    <tr><th>Asset ID</th><th>Name</th><th>Category</th><th>Date Acquired</th><th>Cost</th><th>Status</th><th>Action</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?php echo htmlspecialchars($r['asset_id']); ?></td>
      <td><?php echo htmlspecialchars($r['asset_name']); ?></td>
      <td><?php echo htmlspecialchars($r['category']); ?></td>
      <td><?php echo htmlspecialchars($r['date_acquired']); ?></td>
      <td>₱<?php echo number_format($r['cost'],2); ?></td>
      <td><span class="badge badge-<?php echo strtolower($r['status']); ?>"><?php echo htmlspecialchars($r['status']); ?></span></td>
      <td>
        <form method="POST" style="display:inline" onsubmit="return confirm('Delete?');">
          <?php echo csrf_field(); ?><input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?php echo htmlspecialchars($r['asset_id']); ?>">
          <button class="btn btn-danger" type="submit" style="padding:5px 10px;">Delete</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>