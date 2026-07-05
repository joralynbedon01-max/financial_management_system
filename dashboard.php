<?php
$page_title = 'Dashboard';
$active = 'dashboard';

require_once __DIR__ . '/includes/header.php';

/* ===========================
   Dashboard Statistics
=========================== */

$totalBudget = $pdo->query("
SELECT COALESCE(SUM(total_allocation),0)
FROM budgets
")->fetchColumn();

$totalRevenue = $pdo->query("
SELECT COALESCE(SUM(amount),0)
FROM revenues
WHERE status='Received'
")->fetchColumn();

$totalExpense = $pdo->query("
SELECT COALESCE(SUM(amount),0)
FROM expenses
WHERE status='Approved'
")->fetchColumn();

$available = $totalBudget - $totalExpense;

/* ===========================
   Expense by Category
=========================== */

$expenseByCat = $pdo->query("
SELECT category,
SUM(amount) AS total
FROM expenses
GROUP BY category
")->fetchAll(PDO::FETCH_ASSOC);

/* ===========================
   Recent Transactions
=========================== */

$recent = $pdo->query("
(
SELECT
'Revenue' AS type,
source AS description,
amount,
status,
date_received AS tdate
FROM revenues
ORDER BY date_received DESC
LIMIT 5
)

UNION ALL

(
SELECT
'Expense' AS type,
description,
amount,
status,
expense_date AS tdate
FROM expenses
ORDER BY expense_date DESC
LIMIT 5
)

ORDER BY tdate DESC
LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!-- ===========================
     KPI Cards
=========================== -->

<div class="cards">

    <div class="card">
        <div class="label">Total Budget</div>
        <div class="value">₱<?php echo number_format($totalBudget,2); ?></div>
    </div>

    <div class="card">
        <div class="label">Total Revenue</div>
        <div class="value">₱<?php echo number_format($totalRevenue,2); ?></div>
    </div>

    <div class="card">
        <div class="label">Total Expenses</div>
        <div class="value">₱<?php echo number_format($totalExpense,2); ?></div>
    </div>

    <div class="card">
        <div class="label">Available Funds</div>
        <div class="value">₱<?php echo number_format($available,2); ?></div>
    </div>

</div>

<div style="display:flex;gap:20px;flex-wrap:wrap;">

    <!-- Recent Transactions -->

    <div class="panel" style="flex:2;min-width:350px;">

        <div class="panel-header">
            <h3>Recent Transactions</h3>
        </div>

        <table>

            <tr>

                <th>Type</th>
                <th>Description</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Date</th>

            </tr>

            <?php foreach($recent as $r): ?>

            <tr>

                <td><?php echo htmlspecialchars($r['type']); ?></td>

                <td><?php echo htmlspecialchars($r['description']); ?></td>

                <td>
                    ₱<?php echo number_format($r['amount'],2); ?>
                </td>

                <td>

                    <span class="badge badge-<?php echo strtolower($r['status']); ?>">

                        <?php echo htmlspecialchars($r['status']); ?>

                    </span>

                </td>

                <td>

                    <?php echo htmlspecialchars($r['tdate']); ?>

                </td>

            </tr>

            <?php endforeach; ?>

        </table>

    </div>

    <!-- Expense Chart -->

    <div class="panel" style="flex:1;min-width:300px;">

        <div class="panel-header">

            <h3>Expense by Category</h3>

        </div>

        <div style="height:320px;">

            <canvas id="expenseChart"></canvas>

        </div>

    </div>

</div>

<script>

const labels =
<?php echo json_encode(array_column($expenseByCat,'category')); ?>;

const values =
<?php echo json_encode(array_column($expenseByCat,'total')); ?>;

if(labels.length > 0){

    new Chart(document.getElementById("expenseChart"),{

        type:"pie",

        data:{

            labels:labels,

            datasets:[{

                data:values,

                backgroundColor:[

                    "#1565d8",
                    "#27ae60",
                    "#f2994a",
                    "#eb5757",
                    "#9b51e0",
                    "#56ccf2",
                    "#f2c94c",
                    "#6fcf97"

                ],

                borderWidth:2

            }]

        },

        options:{

            responsive:true,

            maintainAspectRatio:false,

            plugins:{

                legend:{
                    position:"bottom"
                }

            }

        }

    });

}else{

    document.getElementById("expenseChart").parentElement.innerHTML =

    "<div style='display:flex;justify-content:center;align-items:center;height:100%;color:#777;font-size:15px;'>No expense data available.</div>";

}

</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>