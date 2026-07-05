<?php
$page_title = 'Security, Access, and Audit Trail'; $active = 'audit';
require_once __DIR__ . '/includes/header.php';
require_role(['Admin','Finance Officer']);

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to'] ?? date('Y-m-d');

$stmt = $pdo->prepare("
    SELECT a.*, u.full_name FROM audit_trail a
    LEFT JOIN users u ON a.user_id = u.user_id
    WHERE DATE(a.created_at) BETWEEN ? AND ?
    ORDER BY a.created_at DESC
");
$stmt->execute([$from,$to]);
$logs = $stmt->fetchAll();
?>
<div class="panel">
  <form method="GET" class="form-row" style="align-items:flex-end;">
    <div class="form-group"><label>From</label><input type="date" name="from" value="<?php echo htmlspecialchars($from); ?>"></div>
    <div class="form-group"><label>To</label><input type="date" name="to" value="<?php echo htmlspecialchars($to); ?>"></div>
    <div class="form-group"><button class="btn" type="submit">Filter</button></div>
  </form>
</div>
<div class="panel">
  <table>
    <tr><th>Log ID</th><th>User</th><th>Module</th><th>Action</th><th>Date/Time</th><th>IP Address</th></tr>
    <?php foreach ($logs as $l): ?>
    <tr>
      <td><?php echo $l['log_id']; ?></td>
      <td><?php echo htmlspecialchars($l['full_name'] ?? 'System'); ?></td>
      <td><?php echo htmlspecialchars($l['module']); ?></td>
      <td><?php echo htmlspecialchars($l['action']); ?></td>
      <td><?php echo htmlspecialchars($l['created_at']); ?></td>
      <td><?php echo htmlspecialchars($l['ip_address']); ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>