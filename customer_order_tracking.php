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
    header('Location: customer_order_tracking.php');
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
    header('Location: customer_dashboard.php');
    exit();
}

// fetch recent orders and status counts for this user
$recent_orders = [];
$status_counts = [];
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
    <style>
    /* Inline CSS for order-tracking layout */
    .cust_dash{margin:18px 0}
    .cust_dash .field-group{display:flex;gap:8px;align-items:center}
    .cust_dash label{min-width:60px;color:#666}
    .cust_dash input[type="text"]{padding:8px;border:1px solid #ddd;border-radius:4px;width:320px}
    .order_stat, .rec_order{margin:18px 0}
    .order_stat ul, .rec_order ul{list-style:none;padding:0;margin:0}
    .order_stat li:first-child, .rec_order li:first-child{font-weight:700;margin-bottom:8px}
    .ordered_items{margin-top:12px}
    .items-grid{display:flex;flex-wrap:wrap;gap:12px}
    .item-card{width:140px;border:1px solid #e9e9e9;padding:8px;border-radius:6px;background:#fff}
    .prod-img{width:100%;height:80px;object-fit:cover;background:#f0f0f0}
    .prod-img.placeholder{display:flex;align-items:center;justify-content:center;height:80px;color:#999}
    .prod-meta{padding-top:6px}
    .prod-name{font-size:13px;font-weight:600}
    .prod-price{font-size:13px;color:#333}
    .btn{display:inline-block;padding:6px 10px;background:#2196F3;color:#fff;text-decoration:none;border-radius:4px;font-size:12px}
    @media(max-width:720px){.cust_dash .field-group{flex-direction:column;align-items:flex-start}.cust_dash input[type="text"]{width:100%}}
    </style>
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
                    <li><a href="customer_order.php">Order</a></li>
                    <li><a href="customer_ordertracking.php">Order Tracking</a></li>
                    <li><a href="customer_report.php">Report</a></li>
                    <li><a href="customer_profile.php">Profile</a></li>
                    <li><a href="customer_setting.php">Settings</a></li>
                </ul>
            </div>
            <div class="cust_dash">
                <form action="#" method="post" name="user_form">
                    <div class="field-group">
                        <label for="address">Address</label>
                        <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($address_value); ?>">
                    </div>
                    <button type="submit" name="change_address" class="btn">change address</button>
                </form>
            </div>

            <div class="order_stat">
                <h3>Order Status</h3>
                <?php if (!empty($status_counts)): ?>
                    <ul>
                        <?php foreach ($status_counts as $st => $cnt): ?>
                            <li><?php echo htmlspecialchars($st); ?> : <?php echo (int)$cnt; ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>No orders yet.</p>
                <?php endif; ?>
            </div>

            <div class="rec_order">
                <h3>Recent Orders</h3>
                <?php if (!empty($recent_orders)): ?>
                    <?php foreach ($recent_orders as $ro): ?>
                        <div class="recent-order-item">
                            <strong>Order #<?php echo (int)$ro['order_id']; ?></strong>
                            <div>Status: <?php echo htmlspecialchars($ro['status']); ?></div>
                            <div>Total: <?php echo htmlspecialchars($ro['total_amount']); ?></div>
                            <div>Date: <?php echo htmlspecialchars($ro['created_at']); ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No recent orders.</p>
                <?php endif; ?>
            </div>

            <div class="ordered_items">
                <h3>Items in Recent Orders</h3>
                <?php if (!empty($recent_orders)): ?>
                    <?php foreach ($recent_orders as $o): ?>
                        <div class="order-block">
                            <h4>Items for Order <?php echo htmlspecialchars($o['order_id']); ?></h4>
                            <?php $items = $ordered_items[$o['order_id']] ?? []; ?>
                            <?php if (!empty($items)): ?>
                                <div class="items-grid">
                                    <?php foreach ($items as $it): ?>
                                        <div class="item-card">
                                            <?php $img = $it['img_path'] ?? ''; ?>
                                            <?php if (!empty($img)): ?>
                                                <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($it['pname'] ?? $it['pid']); ?>" class="prod-img">
                                            <?php else: ?>
                                                <div class="prod-img placeholder">No image</div>
                                            <?php endif; ?>
                                            <div class="prod-meta">
                                                <div class="prod-id">ID: <?php echo htmlspecialchars($it['pid']); ?></div>
                                                <div class="prod-name"><?php echo htmlspecialchars($it['pname'] ?? $it['pid']); ?></div>
                                                <div class="prod-price">Price: <?php echo htmlspecialchars($it['price']); ?></div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p>No items found for this order.</p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No recent orders to show items for.</p>
                <?php endif; ?>
            </div>
    </main>
</body>

</html>