<?php
$page_title = 'Financial Reporting and Compliance'; $active = 'reports';
require_once __DIR__ . '/includes/header.php';

$from = $_GET['from'] ?? date('Y-01-01');
$to   = $_GET['to'] ?? date('Y-m-d');

$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM revenues WHERE status='Received' AND date_received BETWEEN ? AND ?");
$stmt->execute([$from,$to]); $totalRevenue = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE status='Approved' AND expense_date BETWEEN ? AND ?");
$stmt->execute([$from,$to]); $totalExpense = $stmt->fetchColumn();

$netIncome = $totalRevenue - $totalExpense;

$stmt = $pdo->prepare("SELECT category, SUM(amount) total FROM expenses WHERE expense_date BETWEEN ? AND ? GROUP BY category");
$stmt->execute([$from,$to]); $byCategory = $stmt->fetchAll();
?>
<div class="panel">
  <form method="GET" class="form-row" style="align-items:flex-end;">
    <div class="form-group"><label>From</label><input type="date" name="from" value="<?php echo htmlspecialchars($from); ?>"></div>
    <div class="form-group"><label>To</label><input type="date" name="to" value="<?php echo htmlspecialchars($to); ?>"></div>
    <div class="form-group"><button class="btn" type="submit">Generate Report</button></div>
  </form>
</div>
<div class="cards">
  <div class="card"><div class="label">Total Revenue</div><div class="value">₱<?php echo number_format($totalRevenue,2); ?></div></div>
  <div class="card"><div class="label">Total Expenses</div><div class="value">₱<?php echo number_format($totalExpense,2); ?></div></div>
  <div class="card"><div class="label">Net Income</div><div class="value">₱<?php echo number_format($netIncome,2); ?></div></div>
</div>
<div class="panel">
  <div class="panel-header"><h3>Expenses by Category</h3></div>
  <canvas id="repChart" style="max-height:320px;"></canvas>
</div>
<script>
new Chart(document.getElementById('repChart'), {
  type: 'pie',
  data: { labels: <?php echo json_encode(array_column($byCategory,'category')); ?>,
          datasets: [{ data: <?php echo json_encode(array_column($byCategory,'total')); ?>,
          backgroundColor:['#1565d8','#f2994a','#27ae60','#eb5757','#9b51e0','#56ccf2'] }] }
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>