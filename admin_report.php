<?php
session_start();
// simple protection: only allow admin role
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit();
}
?>
<?php
include './connection.php';

// compute metrics
$totalOrders = 0;
$totalRevenue = 0.0;
$completedOrders = 0;
$cancelledOrders = 0;

$r = $conn->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount),0) AS revenue FROM tbl_orders");
if ($r) {
    $row = $r->fetch_assoc();
    $totalOrders = (int)($row['cnt'] ?? 0);
    $totalRevenue = (float)($row['revenue'] ?? 0);
}

$r = $conn->prepare("SELECT COUNT(*) AS cnt FROM tbl_orders WHERE LOWER(status) LIKE ?");
$likeCompleted = '%completed%';
$r->bind_param('s', $likeCompleted);
$r->execute();
$cr = $r->get_result()->fetch_assoc();
$completedOrders = (int)($cr['cnt'] ?? 0);

$r = $conn->prepare("SELECT COUNT(*) AS cnt FROM tbl_orders WHERE LOWER(status) LIKE ?");
$likeCancelled = '%cancel%';
$r->bind_param('s', $likeCancelled);
$r->execute();
$cr = $r->get_result()->fetch_assoc();
$cancelledOrders = (int)($cr['cnt'] ?? 0);

// simple profit/loss placeholders (adjust as needed)
$profitAmount = $totalRevenue * 0.20; // assume 20% profit
$lossAmount = $totalRevenue * 0.05; // assume 5% loss

// fetch top 3 most sold products
$topItems = [];
$q = $conn->prepare("SELECT oi.pid, p.pname, COALESCE((SELECT img_path FROM tbl_product_images WHERE pid = p.pid LIMIT 1),'') AS img_path, SUM(oi.quantity) AS sold_qty FROM tbl_order_items oi JOIN tbl_products p ON p.pid = oi.pid GROUP BY oi.pid ORDER BY sold_qty DESC LIMIT 3");
if ($q) {
    $q->execute();
    $res = $q->get_result();
    while ($it = $res->fetch_assoc()) $topItems[] = $it;
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="./main.css">
    <style>
        .reports { display:flex; gap:16px; flex-wrap:wrap; margin-bottom:24px }
        .report-card { background:#fff; border:1px solid #e1e1e1; padding:12px; width:180px; border-radius:6px; box-shadow:0 1px 0 rgba(0,0,0,.02) }
        .report-card .label { font-size:13px; color:#666; }
        .report-card .value { font-size:18px; font-weight:700; margin-top:6px }
        .favorites { display:flex; gap:20px; margin-top:12px }
        .fav-item { width:30%; background:#fff; border:1px solid #eee; padding:12px; border-radius:8px; text-align:center }
        .fav-item img { width:100%; height:220px; object-fit:cover; border-radius:8px; background:#f2f2f2 }
        .btn { display:inline-block; padding:8px 12px; background:#1e90ff; color:#fff; border-radius:4px; text-decoration:none }
        .section-title { color:#2b8ae2; font-weight:700; margin-bottom:12px }
    </style>
</head>

<body>
    <main class="container">
        <div class="logout">
            <a href="index.php">Go to Site</a>
            <div class="logou">
                <a href="logout.php" class="text-link">Logout →</a>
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

        <section class="content">
            <h2 class="section-title">Report</h2>

            <div class="reports">
                <div class="report-card">
                    <div class="label">Total orders</div>
                    <div class="value"><?php echo htmlspecialchars($totalOrders); ?></div>
                </div>
                <div class="report-card">
                    <div class="label">Total Revenue</div>
                    <div class="value">PHP <?php echo number_format($totalRevenue,2); ?></div>
                </div>
                <div class="report-card">
                    <div class="label">Profit</div>
                    <div class="value">PHP <?php echo number_format($profitAmount,2); ?> <small style="display:block;font-weight:400">(20%)</small></div>
                </div>
                <div class="report-card">
                    <div class="label">Loss</div>
                    <div class="value">PHP <?php echo number_format($lossAmount,2); ?> <small style="display:block;font-weight:400">(5%)</small></div>
                </div>
                <div class="report-card">
                    <div class="label">Completed Orders</div>
                    <div class="value"><?php echo htmlspecialchars($completedOrders); ?></div>
                </div>
                <div class="report-card">
                    <div class="label">Cancelled orders</div>
                    <div class="value"><?php echo htmlspecialchars($cancelledOrders); ?></div>
                </div>
            </div>

            <h3 class="section-title">Most Favourite Items</h3>
            <div class="favorites">
                <?php if (count($topItems) === 0): ?>
                    <div>No top items yet.</div>
                <?php endif; ?>
                <?php foreach ($topItems as $it):
                    $img = $it['img_path'] ?? '';
                    $img = preg_replace('#^\./#','',$img);
                    $fs = $img ? __DIR__ . DIRECTORY_SEPARATOR . ltrim($img,'/\\') : '';
                    $imgUrl = '';
                    if ($img && (preg_match('#^https?://#i',$img) || (file_exists($fs) && is_readable($fs)))) $imgUrl = $img;
                ?>
                    <div class="fav-item">
                        <?php if ($imgUrl): ?>
                            <img src="<?php echo htmlspecialchars($imgUrl); ?>" alt="<?php echo htmlspecialchars($it['pname']); ?>">
                        <?php else: ?>
                            <div style="width:100%;height:220px;border-radius:8px;background:#eee;display:flex;align-items:center;justify-content:center;color:#999">No Image</div>
                        <?php endif; ?>
                        <h4 style="margin:10px 0 6px"><?php echo htmlspecialchars($it['pname']); ?></h4>
                        <p style="margin:0 0 8px;color:#666">Sold: <?php echo htmlspecialchars($it['sold_qty']); ?></p>
                        <a class="btn" href="admin_product.php?edit=<?php echo urlencode($it['pid']); ?>">View Details</a>
                    </div>
                <?php endforeach; ?>
            </div>

        </section>

    </main>
</body>

</html>