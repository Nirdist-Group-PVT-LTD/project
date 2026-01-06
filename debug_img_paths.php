<?php
include __DIR__ . '/connection.php';
$qr = $conn->query("SELECT p.pid, (SELECT img_path FROM tbl_product_images WHERE pid = p.pid LIMIT 1) AS img FROM tbl_products p LIMIT 50");
if (!$qr) { echo "Query failed\n"; exit; }
while ($r = $qr->fetch_assoc()) {
    echo "pid=" . $r['pid'] . " img_path=" . ($r['img'] ?? '(null)') . "\n";
}
?>