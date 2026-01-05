<?php
session_start();
// simple protection: only allow admin role
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit();
}
include './connection.php';

// fetch counts for dashboard data
$customers_count = 0;
$orders_count = 0;
$products_count = 0;

try {
    $res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM tbl_users WHERE role='customer'");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $customers_count = $row['cnt'] ?? 0;
    }

    $res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM tbl_orders");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $orders_count = $row['cnt'] ?? 0;
    }

    $res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM tbl_products");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        $products_count = $row['cnt'] ?? 0;
    }
} catch (Exception $e) {
    error_log('DB error in admin_customers.php: ' . $e->getMessage());
    $customers_count = $orders_count = $products_count = 0;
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
        <div class="data">
            <div class="stat">
                <h2><?php echo (int) $customers_count; ?></h2>
                <p>Customers</p>
            </div>
            <div class="stat">
                <h2><?php echo (int) $orders_count; ?></h2>
                <p>Orders</p>
            </div>
            <div class="stat">
                <h2><?php echo (int) $products_count; ?></h2>
                <p>Products</p>
            </div>
        </div>
    </main>
</body>

</html>