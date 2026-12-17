<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    try {
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    } catch (mysqli_sql_exception $ex) {
        echo "<script>alert('Produk tidak bisa dihapus karena sudah tercatat pada transaksi penjualan/pembelian.'); window.location='index.php';</script>";
        exit;
    }
}

header('Location: index.php');
exit;
