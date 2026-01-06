<?php
session_start();
// simple protection: only allow admin role
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit();
}
include './connection.php';
$hasCategory = false;
$colCheck = $conn->query("SHOW COLUMNS FROM tbl_products LIKE 'category_id'");
if ($colCheck && $colCheck->num_rows) $hasCategory = true;

// render first page on server (3 items)
$limit = 3;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

$countStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM tbl_products");
$countStmt->execute();
$countRes = $countStmt->get_result()->fetch_assoc();
$total = (int)($countRes['cnt'] ?? 0);
$selectCols = "pid, pname, price, quantity, (SELECT img_path FROM tbl_product_images WHERE pid = tbl_products.pid LIMIT 1) AS img_path";
// if category_id exists, fetch the category name via subquery
if ($hasCategory) $selectCols .= ", (SELECT category_name FROM tbl_categories WHERE category_id = tbl_products.category_id LIMIT 1) AS category_name";

$sql = "SELECT $selectCols FROM tbl_products ORDER BY created_at DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $limit, $offset);
$stmt->execute();
$res = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Admin Dashboard - Products</title>
    <link rel="stylesheet" href="./main.css">
    <style>
        .layout { display:flex; gap:24px; }
        .sidebar { width:220px; }
        .content { flex:1; }
        table.products-table { width:100%; border-collapse:collapse; }
        table.products-table th, table.products-table td { border:1px solid #ddd; padding:8px; }
        .product-form { margin-top:16px; max-width:480px; display:flex; flex-direction:column; gap:8px }
        .load-more { margin-top:12px; }
    </style>
</head>

<body>
    <main class="container">
        <div class="logout">
            <a href="index.php">Go to Site</a>
            <div class="logou">
                <a href="logout.php" class="text-link">Logout &rarr;</a>
            </div>
        </div>

        <div class="layout">
            <aside class="sidebar">
                <h1>Admin</h1>
                <ul>
                    <li><a href="admin_dashboard.php">Dashboard</a></li>
                    <li><a href="admin_delivery.php">Delivery</a></li>
                    <li><a href="admin_product.php">Product</a></li>
                    <li><a href="admin_report.php">Report</a></li>
                    <li><a href="admin_customers.php">Customers</a></li>
                    <li><a href="admin_setting.php">Settings</a></li>
                </ul>
            </aside>

            <section class="content">
                <h1>Products</h1>

                <table class="products-table" id="products-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Photo</th>
                            <th>Name</th>
                            <?php if ($hasCategory): ?><th>Category</th><?php endif; ?>
                            <th>Quantity</th>
                            <th>Price</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="products-body">
                        <?php
                        $rowIndex = $offset; // used to build serial numbers
                        while ($row = $res->fetch_assoc()):
                            $rowIndex++;
                            $displayPid = 'p' . str_pad((string)$rowIndex, 5, '0', STR_PAD_LEFT);
                            $imgPath = $row['img_path'] ?? '';
                            $imgPath = preg_replace('#^\./#', '', $imgPath);
                            $isRemote = preg_match('#^https?://#i', $imgPath);
                            if ($isRemote) {
                                $hasImg = true;
                                $imgUrl = $imgPath;
                                $imgNote = '';
                            } else {
                                $fsPath = $imgPath ? __DIR__ . DIRECTORY_SEPARATOR . ltrim($imgPath, '/\\') : '';
                                $hasImg = $imgPath && file_exists($fsPath) && is_readable($fsPath);
                                $imgUrl = $imgPath;
                                $imgNote = '';
                                if ($imgPath && file_exists($fsPath) && !is_readable($fsPath)) $imgNote = ' (no read permission)';
                            }
                            $priceFmt = number_format((float)($row['price'] ?? 0), 2, '.', '');
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($displayPid); ?></td>
                                <td>
                                    <?php if ($hasImg): ?>
                                        <img src="<?php echo htmlspecialchars($imgUrl); ?>" alt="photo" style="max-width:80px;max-height:80px">
                                    <?php elseif ($imgPath): ?>
                                        <span>Uploaded<?php echo htmlspecialchars($imgNote); ?></span>
                                    <?php else: ?>
                                        <span>No photo</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($row['pname']); ?></td>
                                <?php if ($hasCategory): ?>
                                                <td><?php echo htmlspecialchars($row['category_name'] ?? ''); ?></td>
                                            <?php endif; ?>
                                <td><?php echo htmlspecialchars($row['quantity'] ?? 0); ?></td>
                                <td><?php echo htmlspecialchars($priceFmt); ?></td>
                                <td>
                                    <a href="admin_product.php?edit=<?php echo urlencode($row['pid']); ?>">Edit</a>
                                    <a href="product_action.php?delete=<?php echo urlencode($row['pid']); ?>" onclick="return confirm('Delete this product?')">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>

                <button id="load-more" class="load-more">Load more</button>

                <hr>

                <!-- Add/Edit form (kept simple) -->
                <?php
                // load edit product if requested
                $editing = false;
                $edit_product = null;
                $edit_images = [];
                    if (!empty($_GET['edit'])) {
                    $pid = $_GET['edit'];
                    $editSelect = "pid, pname, pdis, price, quantity";
                    if ($hasCategory) $editSelect .= ", category_id";
                    $s = $conn->prepare("SELECT $editSelect FROM tbl_products WHERE pid = ? LIMIT 1");
                    $s->bind_param('s', $pid);
                    $s->execute();
                    $r = $s->get_result();
                    $edit_product = $r->fetch_assoc();
                    if ($edit_product) {
                        $editing = true;
                        $imgStmt = $conn->prepare("SELECT img_id, img_path FROM tbl_product_images WHERE pid = ?");
                        $imgStmt->bind_param('s', $pid);
                        $imgStmt->execute();
                        $imgRes = $imgStmt->get_result();
                        while ($ir = $imgRes->fetch_assoc()) $edit_images[] = $ir;
                    }
                }
                ?>

                <div class="add_items">
                    <h2><?php echo $editing ? 'Edit Product' : 'Add Product'; ?></h2>
                    <form action="product_action.php" method="post" enctype="multipart/form-data" class="product-form">
                        <input type="hidden" name="pid" value="<?php echo htmlspecialchars($edit_product['pid'] ?? ''); ?>">
                        <label>Product Name</label>
                        <input type="text" name="pname" required value="<?php echo htmlspecialchars($edit_product['pname'] ?? ''); ?>">
                        <label>Price</label>
                        <input type="number" step="0.01" name="price" required value="<?php echo htmlspecialchars($edit_product['price'] ?? ''); ?>">
                        <?php if ($hasCategory):
                            $cats = [];
                            $cq = $conn->query("SELECT category_id, category_name FROM tbl_categories WHERE status = 1 ORDER BY category_name ASC");
                            if ($cq) while ($c = $cq->fetch_assoc()) $cats[] = $c;
                        ?>
                        <label>Category</label>
                        <select name="category">
                            <option value="">-- none --</option>
                            <?php foreach ($cats as $c): ?>
                                <option value="<?php echo htmlspecialchars($c['category_id']); ?>" <?php echo ($editing && isset($edit_product['category_id']) && $edit_product['category_id'] == $c['category_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['category_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php endif; ?>
                        <label>Quantity</label>
                        <input type="number" name="quantity" min="0" required value="<?php echo htmlspecialchars($edit_product['quantity'] ?? 0); ?>">
                        <label>Description</label>
                        <textarea name="pdis" required><?php echo htmlspecialchars($edit_product['pdis'] ?? ''); ?></textarea>
                        <label>Photo</label>
                        <input type="file" name="image[]" accept="image/*" multiple>

                        <?php if ($editing && count($edit_images)): ?>
                            <div class="existing-images">
                                <p>Existing Images:</p>
                                <?php foreach ($edit_images as $img): ?>
                                    <div style="display:inline-block;margin-right:8px;text-align:center;">
                                        <img src="<?php echo htmlspecialchars($img['img_path']); ?>" alt="img" style="max-width:100px;max-height:100px;display:block;margin-bottom:4px">
                                        <a href="product_action.php?delete_image=<?php echo urlencode($img['img_id']); ?>&pid=<?php echo urlencode($edit_product['pid']); ?>" onclick="return confirm('Delete this image?')">Delete</a>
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

            </section>
        </div>

    </main>

    <script>
        let currentPage = 1;
        const limit = <?php echo $limit; ?>;
        const total = <?php echo $total; ?>;
        const loadMoreBtn = document.getElementById('load-more');
        const productsBody = document.getElementById('products-body');

        function updateButton() {
            if ((currentPage * limit) >= total) {
                loadMoreBtn.style.display = 'none';
            } else {
                loadMoreBtn.style.display = 'inline-block';
            }
        }

        updateButton();

        loadMoreBtn.addEventListener('click', function () {
            currentPage++;
            fetch('admin_product_list.php?page=' + currentPage)
                .then(r => r.json())
                .then(data => {
                    productsBody.insertAdjacentHTML('beforeend', data.html);
                    if (!data.more) loadMoreBtn.style.display = 'none';
                }).catch(err => {
                    console.error(err);
                });
        });
    </script>

</body>

</html>