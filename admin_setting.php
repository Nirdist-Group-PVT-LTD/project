<?php
session_start();
// simple protection: only allow admin role
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="./main.css">
</head>

<body>
    <main class="container">
        <div class="logout">
            <a href="index.php">Go to Site</a>
            <div class="logou">
                <a href="logout.php" class="text-link">Logout &rarr;</a>
            </div>
            <div class="option_admin">
                <h1>Admin Dashboard</h1>
                <ul>
                    <li><a href="admin_dashboard.php">Dashboard</a></li>
                    <li><a href="admin_delivery.php">Delivery</a></li>
                    <li><a href="admin_product.php">Product</a></li>
                    <li><a href="admin_report.php">Report</a></li>
                    <li><a href="admin_customers.php">Customers</a></li>
                    <li><a href="admin_setting.php">Settings</a></li>
                </ul>
            </div>
    </main>
</body>

</html>