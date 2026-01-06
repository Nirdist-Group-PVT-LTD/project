<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['html' => '', 'more' => false]);
    exit();
}
include './connection.php';

$limit = 3;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

// fetch rows
$hasCategory = false;
$colCheck = $conn->query("SHOW COLUMNS FROM tbl_products LIKE 'category_id'");
if ($colCheck && $colCheck->num_rows) $hasCategory = true;

$selectCols = "pid, pname, price, quantity, (SELECT img_path FROM tbl_product_images WHERE pid = tbl_products.pid LIMIT 1) AS img_path";
if ($hasCategory) $selectCols .= ", (SELECT category_name FROM tbl_categories WHERE category_id = tbl_products.category_id LIMIT 1) AS category_name";

$stmt = $conn->prepare("SELECT $selectCols FROM tbl_products ORDER BY created_at DESC LIMIT ? OFFSET ?");
$stmt->bind_param('ii', $limit, $offset);
$stmt->execute();
$res = $stmt->get_result();

// count total
$countStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM tbl_products");
$countStmt->execute();
$countRes = $countStmt->get_result()->fetch_assoc();
$total = (int)($countRes['cnt'] ?? 0);

$html = '';
$start = ($page - 1) * $limit;
$index = 0;
while ($row = $res->fetch_assoc()) {
    $serial = $start + $index + 1;
    $displayPid = 'p' . str_pad((string)$serial, 5, '0', STR_PAD_LEFT);
    $pname = htmlspecialchars($row['pname']);
    $category = htmlspecialchars($row['category_name'] ?? '');
    $price = number_format((float)($row['price'] ?? 0), 2, '.', '');
    $qty = htmlspecialchars($row['quantity'] ?? 0);
    $imgPath = $row['img_path'] ?? '';
    $imgPath = preg_replace('#^\./#', '', $imgPath);
    $isRemote = preg_match('#^https?://#i', $imgPath);
    if ($isRemote) {
        $photoHtml = '<img src="' . htmlspecialchars($imgPath) . '" alt="photo" style="max-width:80px;max-height:80px">';
    } else {
        $fsPath = $imgPath ? __DIR__ . DIRECTORY_SEPARATOR . ltrim($imgPath, '/\\') : '';
        if ($imgPath && file_exists($fsPath) && is_readable($fsPath)) {
            $photoHtml = '<img src="' . htmlspecialchars($imgPath) . '" alt="photo" style="max-width:80px;max-height:80px">';
        } elseif ($imgPath) {
            $photoHtml = '<span>Uploaded (no read permission)</span>';
        } else {
            $photoHtml = '<span>No photo</span>';
        }
    }

    $pidRaw = (string)($row['pid'] ?? '');
    $html .= "<tr>" .
             "<td>" . htmlspecialchars($displayPid) . "</td>" .
             "<td>$photoHtml</td>" .
             "<td>$pname</td>" .
             ($hasCategory ? "<td>" . $category . "</td>" : "") .
             "<td>$qty</td>" .
             "<td>$price</td>" .
             "<td><a href=\"admin_product.php?edit=" . urlencode($pidRaw) . "\">Edit</a> <a href=\"product_action.php?delete=" . urlencode($pidRaw) . "\" onclick=\"return confirm('Delete this product?')\">Delete</a></td>" .
             "</tr>";
    $index++;
}

$more = ($page * $limit) < $total;
header('Content-Type: application/json');
echo json_encode(['html' => $html, 'more' => $more]);
