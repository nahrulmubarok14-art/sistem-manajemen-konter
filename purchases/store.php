<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$supplier_id = (int)$_POST['supplier_id'];
$catatan     = trim($_POST['catatan'] ?? '');
$cart        = json_decode($_POST['cart'] ?? '[]', true);
$user_id     = $_SESSION['user_id'];

if ($supplier_id <= 0 || empty($cart)) {
    die('Data tidak lengkap.');
}

// Hitung total di server
$total = 0;
foreach ($cart as $item) {
    $total += $item['harga'] * $item['qty'];
}

$purchase_no = 'PO-' . date('YmdHis') . '-' . rand(100, 999);

$conn->begin_transaction();

try {
    // 1. Simpan header pembelian
    $stmt = $conn->prepare("INSERT INTO purchases (purchase_no, supplier_id, user_id, total, catatan) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("siids", $purchase_no, $supplier_id, $user_id, $total, $catatan);
    $stmt->execute();
    $purchase_id = $conn->insert_id;

    // 2. Simpan item & tambah stok produk
    $stmtItem = $conn->prepare("INSERT INTO purchase_items (purchase_id, product_id, nama_produk, harga_beli, qty, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
    $stmtStok = $conn->prepare("UPDATE products SET stok = stok + ?, harga_beli = ? WHERE id = ?");

    foreach ($cart as $item) {
        $subtotal = $item['harga'] * $item['qty'];

        $stmtItem->bind_param("iisdid", $purchase_id, $item['id'], $item['nama'], $item['harga'], $item['qty'], $subtotal);
        $stmtItem->execute();

        $stmtStok->bind_param("idi", $item['qty'], $item['harga'], $item['id']);
        $stmtStok->execute();
    }

    $conn->commit();
    header("Location: detail.php?id=$purchase_id");
    exit;

} catch (Exception $e) {
    $conn->rollback();
    die('Pembelian gagal: ' . $e->getMessage());
}