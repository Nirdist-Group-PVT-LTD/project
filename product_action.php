<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit();
}
include './connection.php';

// public uploads directory (web path)
$uploads_dir = 'uploads';
$uploads_fs = __DIR__ . DIRECTORY_SEPARATOR . $uploads_dir;
if (!is_dir($uploads_fs)) {
    @mkdir($uploads_fs, 0755, true);
}

function redirect_back($msg = '') {
    $loc = 'admin_product.php';
    if ($msg) $loc .= '?m=' . urlencode($msg);
    header('Location: ' . $loc);
    exit();
}

// Delete flow
if (!empty($_GET['delete'])) {
    $pid = $_GET['delete'];
    // remove files
    $imgStmt = $conn->prepare("SELECT img_path FROM tbl_product_images WHERE pid = ?");
    $imgStmt->bind_param('s', $pid);
    $imgStmt->execute();
    $imgRes = $imgStmt->get_result();
    while ($r = $imgRes->fetch_assoc()) {
        if (!empty($r['img_path'])) {
            $fs = __DIR__ . DIRECTORY_SEPARATOR . ltrim($r['img_path'], '/\\');
            if (file_exists($fs)) @unlink($fs);
        }
    }
    // delete product (images rows are FK cascade)
    $del = $conn->prepare("DELETE FROM tbl_products WHERE pid = ?");
    $del->bind_param('s', $pid);
    $del->execute();
    redirect_back('deleted');
}

// Delete single image (from edit view)
if (!empty($_GET['delete_image'])) {
    $imgid = $_GET['delete_image'];
    $pid = $_GET['pid'] ?? '';
    $f = $conn->prepare("SELECT img_path FROM tbl_product_images WHERE img_id = ? LIMIT 1");
    $f->bind_param('s', $imgid);
    $f->execute();
    $r = $f->get_result()->fetch_assoc();
    if ($r && !empty($r['img_path'])) {
        $fs = __DIR__ . DIRECTORY_SEPARATOR . ltrim($r['img_path'], '/\\');
        if (file_exists($fs)) @unlink($fs);
    }
    $d = $conn->prepare("DELETE FROM tbl_product_images WHERE img_id = ?");
    $d->bind_param('s', $imgid);
    $d->execute();
    // redirect back to edit view for the product
    $loc = 'admin_product.php';
    if ($pid) $loc .= '?edit=' . urlencode($pid) . '&m=' . urlencode('image_deleted');
    header('Location: ' . $loc);
    exit();
}

// POST actions: save or discard
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'discard') {
        redirect_back('discarded');
    }
    if ($action === 'save') {
        $pid = trim($_POST['pid'] ?? '');
        $pname = trim($_POST['pname'] ?? '');
        $pdis = trim($_POST['pdis'] ?? '');
        $price = trim($_POST['price'] ?? '0');
        $category_id = isset($_POST['category']) && $_POST['category'] !== '' ? intval($_POST['category']) : null;
        $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : null;
        $user = $_SESSION['user_id'];

        if ($pid === '') {
            // insert
            $pid = uniqid('p', true);
            // new products start with quantity 0 by default
            $quantity = 0;
            // ensure category column exists? assume schema updated elsewhere
            // insert using category_id column (if present in schema)
            $stmt = $conn->prepare("INSERT INTO tbl_products (pid, pname, pdis, price, quantity, created_by, status, category_id) VALUES (?, ?, ?, ?, ?, ?, 1, ?)");
            $priceVal = (float)$price;
            $createdBy = intval($user);
            $catVal = $category_id === null ? null : intval($category_id);
            $stmt->bind_param('sssdiii', $pid, $pname, $pdis, $priceVal, $quantity, $createdBy, $catVal);
            $stmt->execute();
        } else {
            // update
            // if quantity not sent (disabled on create), preserve existing
            if ($quantity === null) {
                $qf = $conn->prepare("SELECT quantity FROM tbl_products WHERE pid = ? LIMIT 1");
                $qf->bind_param('s', $pid);
                $qf->execute();
                $qrow = $qf->get_result()->fetch_assoc();
                $quantity = $qrow['quantity'] ?? 0;
            }
            $stmt = $conn->prepare("UPDATE tbl_products SET pname = ?, pdis = ?, price = ?, updated_by = ?, quantity = ?, category_id = ? WHERE pid = ?");
            $priceVal = (float)$price;
            $updatedBy = intval($user);
            $catVal = $category_id === null ? null : intval($category_id);
            $stmt->bind_param('ssdiiis', $pname, $pdis, $priceVal, $updatedBy, $quantity, $catVal, $pid);
            $stmt->execute();
            // handle removed images
            if (!empty($_POST['remove_images']) && is_array($_POST['remove_images'])) {
                foreach ($_POST['remove_images'] as $imgid) {
                    $imgid = trim($imgid);
                    if ($imgid === '') continue;
                    $f = $conn->prepare("SELECT img_path FROM tbl_product_images WHERE img_id = ? LIMIT 1");
                    $f->bind_param('s', $imgid);
                    $f->execute();
                    $r = $f->get_result()->fetch_assoc();
                    if ($r && !empty($r['img_path'])) {
                        $fs = __DIR__ . DIRECTORY_SEPARATOR . ltrim($r['img_path'], '/\\');
                        if (file_exists($fs)) @unlink($fs);
                    }
                    $d = $conn->prepare("DELETE FROM tbl_product_images WHERE img_id = ?");
                    $d->bind_param('s', $imgid);
                    $d->execute();
                }
            }
        }

        // handle uploaded images
        if (!empty($_FILES['image']) && is_array($_FILES['image']['tmp_name'])) {
            foreach ($_FILES['image']['tmp_name'] as $idx => $tmp) {
                if (empty($tmp)) continue;
                $origName = basename($_FILES['image']['name'][$idx]);
                $ext = pathinfo($origName, PATHINFO_EXTENSION);
                $fileBase = uniqid('img_', true) . ($ext ? '.' . $ext : '');
                $destFs = $uploads_fs . DIRECTORY_SEPARATOR . $fileBase;
                $publicPath = $uploads_dir . '/' . $fileBase;
                if (move_uploaded_file($tmp, $destFs)) {
                    // try to set permissive read for webserver
                    @chmod($destFs, 0644);
                    $imgid = uniqid('img', true);
                    $ins = $conn->prepare("INSERT INTO tbl_product_images (img_id, pid, img_path) VALUES (?, ?, ?)");
                    $ins->bind_param('sss', $imgid, $pid, $publicPath);
                    $ins->execute();
                } else {
                    error_log("Failed to move uploaded file to $destFs");
                }
            }
        }

        redirect_back('saved');
    }
}

redirect_back();

?>
