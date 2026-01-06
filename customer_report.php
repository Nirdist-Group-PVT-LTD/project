<?php
session_start();
// simple protection: only allow customer role
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'customer') {
    header("Location: login.php");
    exit();
}
include './connection.php';

// preload user's address for the form
$address_value = '';
try {
    if (!empty($_SESSION['user_id'])) {
        $uid = (int) $_SESSION['user_id'];
        $res = mysqli_query($conn, "SELECT address FROM tbl_users WHERE id=$uid LIMIT 1");
        if ($res) {
            $row = mysqli_fetch_assoc($res);
            $address_value = $row['address'] ?? '';
        }
    }
} catch (Exception $e) {
    error_log('DB error loading customer address: ' . $e->getMessage());
}

// handle address change submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_address'])) {
    try {
        $new = mysqli_real_escape_string($conn, $_POST['address'] ?? '');
        $uid = (int) $_SESSION['user_id'];
        $upd = mysqli_query($conn, "UPDATE tbl_users SET address='$new' WHERE id=$uid");
        if ($upd) {
            $_SESSION['message'] = 'Address updated';
            $address_value = $new;
        } else {
            $_SESSION['message'] = 'Error updating address';
        }
    } catch (Exception $e) {
        error_log('DB error updating customer address: ' . $e->getMessage());
        $_SESSION['message'] = 'Error updating address';
    }
    header('Location: customer_report.php');
    exit();
}

// handle updating order status (ensure the order belongs to this user)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    try {
        $order_id = (int) ($_POST['order_id'] ?? 0);
        $new_status = mysqli_real_escape_string($conn, $_POST['status'] ?? '');
        $uid = (int) $_SESSION['user_id'];

        // confirm ownership
        $chk = mysqli_query($conn, "SELECT user_id FROM tbl_orders WHERE order_id=$order_id LIMIT 1");
        $ok = false;
        if ($chk) {
            $rw = mysqli_fetch_assoc($chk);
            if ($rw && (int)$rw['user_id'] === $uid) $ok = true;
        }

        if ($ok) {
            $upd = mysqli_query($conn, "UPDATE tbl_orders SET status='$new_status' WHERE order_id=$order_id");
            $_SESSION['message'] = $upd ? 'Order status updated' : 'Error updating order status';
        } else {
            $_SESSION['message'] = 'Invalid order';
        }
    } catch (Exception $e) {
        error_log('DB error updating order status: ' . $e->getMessage());
        $_SESSION['message'] = 'Error updating order status';
    }
    header('Location: customer_report.php');
    exit();
}

// fetch recent orders and status counts for this user
$recent_orders = [];
$status_counts = [];
$total_orders_count = 0;
$total_spend = 0;
try {
    if (!empty($_SESSION['user_id'])) {
        $uid = (int) $_SESSION['user_id'];
        $q = "SELECT order_id, total_amount, status, created_at FROM tbl_orders WHERE user_id=$uid ORDER BY created_at DESC LIMIT 5";
        $res = mysqli_query($conn, $q);
        if ($res) {
            while ($r = mysqli_fetch_assoc($res)) {
                $recent_orders[] = $r;
            }
        }

        $q2 = "SELECT status, COUNT(*) AS cnt FROM tbl_orders WHERE user_id=$uid GROUP BY status";
        $res2 = mysqli_query($conn, $q2);
        if ($res2) {
            while ($r = mysqli_fetch_assoc($res2)) {
                $status_counts[$r['status']] = $r['cnt'];
            }
        }

        // totals: count and sum for this user
        $qtot = "SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount),0) AS sum_total FROM tbl_orders WHERE user_id=$uid";
        $restot = mysqli_query($conn, $qtot);
        if ($restot) {
            $rt = mysqli_fetch_assoc($restot);
            $total_orders_count = (int) ($rt['cnt'] ?? 0);
            $total_spend = $rt['sum_total'] ?? 0;
        }
    }
} catch (Exception $e) {
    error_log('DB error fetching orders: ' . $e->getMessage());
}

// fetch order items for the recent orders
$ordered_items = []; // map order_id => array of items
if (!empty($recent_orders)) {
    $ids = array_map(function($o){ return (int)$o['order_id']; }, $recent_orders);
    $in = implode(',', $ids);
    try {
        $q3 = "SELECT oi.order_id, oi.pid, oi.price, p.pname, pi.img_path FROM tbl_order_items oi LEFT JOIN tbl_products p ON oi.pid = p.pid LEFT JOIN tbl_product_images pi ON oi.pid = pi.pid WHERE oi.order_id IN ($in) ORDER BY oi.item_id";
        $res3 = mysqli_query($conn, $q3);
        if ($res3) {
            while ($it = mysqli_fetch_assoc($res3)) {
                $oid = $it['order_id'];
                if (!isset($ordered_items[$oid])) $ordered_items[$oid] = [];
                $ordered_items[$oid][] = $it;
            }
        }
    } catch (Exception $e) {
        error_log('DB error fetching order items: ' . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Customer Dashboard</title>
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
                <h1>User Dashboard</h1>
                <ul>
                    <li><a href="customer_dashboard.php">Dashboard</a></li>
                    <li><a href="customer_order.php">Delivery</a></li>
                    <li><a href="customer_ordertracking.php">Product</a></li>
                    <li><a href="customer_report.php">Report</a></li>
                    <li><a href="customer_profile.php">Profile</a></li>
                    <li><a href="customer_setting.php">Settings</a></li>
                </ul>
            </div>
            <!-- Report section (cards) -->
            <section class="report">
                <h2>Customer Dashboard</h2>
                <nav class="tabs">
                    <a href="customer_dashboard.php">Dashboard</a>
                    <a href="customer_order.php">Order</a>
                    <a href="customer_ordertracking.php">Order Tracking</a>
                    <a class="active" href="customer_report.php">Report</a>
                    <a href="customer_profile.php">Profile</a>
                    <a href="customer_setting.php">Settings</a>
                </nav>

                <div class="report-cards">
                    <div class="report-card">
                        <div class="thumb"></div>
                        <div class="meta">
                            <h4>Total Orders</h4>
                            <div class="value"><?php echo (int)$total_orders_count; ?></div>
                            <a class="btn small" href="customer_order.php">VIEW DETAILS</a>
                        </div>
                    </div>
                    <div class="report-card">
                        <div class="thumb"></div>
                        <div class="meta">
                            <h4>Total Spend</h4>
                            <div class="value"><?php echo htmlspecialchars(number_format((float)$total_spend,2)); ?></div>
                            <a class="btn small" href="customer_order.php">VIEW DETAILS</a>
                        </div>
                    </div>
                    <div class="report-card">
                        <div class="thumb"></div>
                        <div class="meta">
                            <h4>Offer</h4>
                            <div class="value">10%</div>
                            <a class="btn small" href="#">VIEW DETAILS</a>
                        </div>
                    </div>
                </div>
            </section>
    </main>
</body>

</html>