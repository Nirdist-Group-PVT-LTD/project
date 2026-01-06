<?php
session_start();
// simple protection: only allow admin role
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit();
}
include './connection.php';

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
            <div class="product-list">
                <h2>Search Products</h2>
                <?php $q = trim($_GET['q'] ?? ''); ?>
                <form method="get" action="admin_product.php">
                    <input type="text" name="q" placeholder="Search by name" value="<?php echo htmlspecialchars($q); ?>">
                    <button type="submit">Search</button>
                </form>

                <h3>Most Recent</h3>
                <div class="recent">
                    <?php
                    $recentStmt = $conn->prepare("SELECT pid, pname, price, quantity FROM tbl_products ORDER BY created_at DESC LIMIT 5");
                    $recentStmt->execute();
                    $recentRes = $recentStmt->get_result();
                    while ($r = $recentRes->fetch_assoc()):
                    ?>
                        <div class="recent-item">
                            <strong><?php echo htmlspecialchars($r['pname']); ?></strong>
                            <span>PHP <?php echo htmlspecialchars($r['price']); ?></span>
                            <a href="admin_product.php?edit=<?php echo urlencode($r['pid']); ?>">Edit</a>
                        </div>
                    <?php endwhile; ?>
                </div>

                <h3>All Products</h3>
                <table class="products-table">
                    <thead>
                        <tr><th>Product</th><th>Price</th><th>Quantity</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php
                    if ($q !== '') {
                        $like = "%" . $q . "%";
                        $stmt = $conn->prepare("SELECT pid, pname, price, quantity FROM tbl_products WHERE pname LIKE ? ORDER BY created_at DESC");
                        $stmt->bind_param('s', $like);
                    } else {
                        $stmt = $conn->prepare("SELECT pid, pname, price, quantity FROM tbl_products ORDER BY created_at DESC");
                    }
                    $stmt->execute();
                    $res = $stmt->get_result();
                    while ($row = $res->fetch_assoc()):
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['pname']); ?></td>
                            <td>PHP <?php echo htmlspecialchars($row['price']); ?></td>
                            <td><?php echo htmlspecialchars($row['quantity'] ?? 0); ?></td>
                            <td>
                                <a href="admin_product.php?edit=<?php echo urlencode($row['pid']); ?>">Edit</a>
                                <a href="product_action.php?delete=<?php echo urlencode($row['pid']); ?>" onclick="return confirm('Delete this product?')">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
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
        <div class="containts">
            <div class="product">
                <h2>Product</h2>
            </div>
            <div class="add_items">
                <h2>Add / Edit Item</h2>
                <?php
                // load categories if needed in future
                // handle edit prefill
                $editing = false;
                $edit_product = null;
                $edit_images = [];
                if (!empty($_GET['edit'])) {
                    $pid = $_GET['edit'];
                    $stmt = $conn->prepare("SELECT pid, pname, pdis, price, quantity FROM tbl_products WHERE pid = ? LIMIT 1");
                    $stmt->bind_param('s', $pid);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    $edit_product = $res->fetch_assoc();
                    if ($edit_product) {
                        $editing = true;
                        $imgStmt = $conn->prepare("SELECT img_id, img_path FROM tbl_product_images WHERE pid = ?");
                        $imgStmt->bind_param('s', $pid);
                        $imgStmt->execute();
                        $imgRes = $imgStmt->get_result();
                        while ($row = $imgRes->fetch_assoc()) $edit_images[] = $row;
                    }
                }
                ?>

                <form action="product_action.php" method="post" enctype="multipart/form-data" class="product-form">
                    <input type="hidden" name="pid" value="<?php echo htmlspecialchars($edit_product['pid'] ?? ''); ?>">
                    <label>Product Name</label>
                    <input type="text" name="pname" required value="<?php echo htmlspecialchars($edit_product['pname'] ?? ''); ?>">
                    <label>Price</label>
                    <input type="number" step="0.01" name="price" required value="<?php echo htmlspecialchars($edit_product['price'] ?? ''); ?>">
                    <label>Quantity</label>
                    <input type="number" name="quantity" min="0" value="<?php echo htmlspecialchars($edit_product['quantity'] ?? 0); ?>" <?php echo $editing ? '' : 'disabled'; ?>>
                    <label>Description</label>
                    <textarea name="pdis" required><?php echo htmlspecialchars($edit_product['pdis'] ?? ''); ?></textarea>
                    <label>Image (choose to add additional images)</label>
                    <input type="file" name="image[]" accept="image/*" multiple>
                    <?php if ($editing && count($edit_images)): ?>
                        <div class="existing-images">
                            <p>Existing Images:</p>
                            <?php foreach ($edit_images as $im): ?>
                                <div class="thumb">
                                    <img src="<?php echo htmlspecialchars($im['img_path']); ?>" alt="img" style="max-width:120px;display:block">
                                    <label><input type="checkbox" name="remove_images[]" value="<?php echo htmlspecialchars($im['img_id']); ?>"> Remove</label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="form-actions">
                        <button type="submit" name="action" value="save"><?php echo $editing ? 'Update' : 'Save'; ?></button>
                        <button type="submit" name="action" value="discard">Discard</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>

</html>