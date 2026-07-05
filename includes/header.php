<?php
require_once __DIR__ . '/auth.php';
require_login();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?php echo $page_title ?? 'FMS'; ?></title>

<link rel="stylesheet" href="/fms/assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

/* ===========================
   Sidebar Logo Area
=========================== */

.sidebar .brand{

    padding:25px 15px;

    text-align:center;

    border-bottom:1px solid rgba(255,255,255,.12);

    background:#162349;

}

.sidebar .brand img{

    width:80px;

    height:80px;

    object-fit:contain;

    margin-bottom:12px;

}

.sidebar .brand h2{

    color:#ffffff;

    font-size:26px;

    margin:0;

    font-weight:700;

    letter-spacing:1px;

}

.sidebar .brand p{

    color:#d6d6d6;

    font-size:13px;

    margin-top:6px;

    line-height:20px;

}

.sidebar nav a{

    transition:.25s;

}

.sidebar nav a i{

    width:22px;

    margin-right:10px;

}

</style>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>

<div class="app">

    <aside class="sidebar">

        <div class="brand">

            <img src="/fms/assets/images/logo.png" alt="FMS Logo">

            <h2>FMS</h2>

            <p>Financial Management System</p>

        </div>

        <nav>

            <a href="dashboard.php" class="<?php echo ($active=='dashboard')?'active':''; ?>">
                <i class="fas fa-chart-line"></i> Dashboard
            </a>

            <a href="budget.php" class="<?php echo ($active=='budget')?'active':''; ?>">
                <i class="fas fa-wallet"></i> Budget Planning
            </a>

            <a href="revenue.php" class="<?php echo ($active=='revenue')?'active':''; ?>">
                <i class="fas fa-coins"></i> Revenue Management
            </a>

            <a href="expense.php" class="<?php echo ($active=='expense')?'active':''; ?>">
                <i class="fas fa-money-bill-wave"></i> Expense Tracking
            </a>

            <a href="payable.php" class="<?php echo ($active=='payable')?'active':''; ?>">
                <i class="fas fa-file-invoice-dollar"></i> Accounts Payable
            </a>

            <a href="receivable.php" class="<?php echo ($active=='receivable')?'active':''; ?>">
                <i class="fas fa-hand-holding-usd"></i> Accounts Receivable
            </a>

            <a href="fund.php" class="<?php echo ($active=='fund')?'active':''; ?>">
                <i class="fas fa-piggy-bank"></i> Fund Management
            </a>

            <a href="procurement.php" class="<?php echo ($active=='procurement')?'active':''; ?>">
                <i class="fas fa-cart-shopping"></i> Procurement Requests
            </a>

            <a href="asset.php" class="<?php echo ($active=='asset')?'active':''; ?>">
                <i class="fas fa-building"></i> Asset Management
            </a>

            <a href="reports.php" class="<?php echo ($active=='reports')?'active':''; ?>">
                <i class="fas fa-chart-pie"></i> Financial Reports
            </a>

            <a href="audit.php" class="<?php echo ($active=='audit')?'active':''; ?>">
                <i class="fas fa-clipboard-list"></i> Audit Trail
            </a>

            <a href="users.php" class="<?php echo ($active=='users')?'active':''; ?>">
                <i class="fas fa-users"></i> User Management
            </a>

            <a href="settings.php" class="<?php echo ($active=='settings')?'active':''; ?>">
                <i class="fas fa-gear"></i> Settings
            </a>

        </nav>

        <div class="logout">

            <a href="logout.php">

                <i class="fas fa-right-from-bracket"></i>

                Logout

            </a>

        </div>

    </aside>

    <div class="main">

        <div class="topbar">

            <h2><?php echo $page_title ?? ''; ?></h2>

            <div>

                <?php echo htmlspecialchars($_SESSION['full_name']); ?>

                ·

                <?php echo htmlspecialchars($_SESSION['role']); ?>

            </div>

        </div>

        <div class="content">