<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit();
}
include './connection.php';

$uploads_dir = 'uploads';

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
        if (!empty($r['img_path']) && file_exists($r['img_path'])) unlink($r['img_path']);
    }
    // delete product (images rows are FK cascade)
    $del = $conn->prepare("DELETE FROM tbl_products WHERE pid = ?");
    $del->bind_param('s', $pid);
    $del->execute();
    redirect_back('deleted');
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
        $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : null;
        $user = $_SESSION['user_id'];

        if ($pid === '') {
            // insert
            $pid = uniqid('p', true);
            // new products start with quantity 0 by default
            $quantity = 0;
            $stmt = $conn->prepare("INSERT INTO tbl_products (pid, pname, pdis, price, quantity, created_by, status) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->bind_param('sssdii', $pid, $pname, $pdis, $price, $quantity, $user);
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
            $stmt = $conn->prepare("UPDATE tbl_products SET pname = ?, pdis = ?, price = ?, updated_by = ?, quantity = ? WHERE pid = ?");
            $stmt->bind_param('ssdiis', $pname, $pdis, $price, $user, $quantity, $pid);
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
                    if ($r && !empty($r['img_path']) && file_exists($r['img_path'])) unlink($r['img_path']);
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
                $newName = $uploads_dir . '/' . uniqid('img_', true) . '.' . $ext;
                if (move_uploaded_file($tmp, $newName)) {
                    $imgid = uniqid('img', true);
                    $ins = $conn->prepare("INSERT INTO tbl_product_images (img_id, pid, img_path) VALUES (?, ?, ?)");
                    $ins->bind_param('sss', $imgid, $pid, $newName);
                    $ins->execute();
                }
            }
        }

        redirect_back('saved');
    }
}

redirect_back();

?>
