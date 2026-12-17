<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Ambil data dari form
$sku         = trim($_POST['sku']);
$nama        = trim($_POST['nama']);
$brand       = trim($_POST['brand']);
$harga_beli  = (float)$_POST['harga_beli'];
$harga_jual  = (float)$_POST['harga_jual'];
$stok        = (int)$_POST['stok'];

if ($sku === '' || $nama === '' || $brand === '' || $harga_beli < 0 || $harga_jual < 0 || $stok < 0) {
    echo "<script>alert('Data tidak valid. Periksa kembali isian Anda.'); window.history.back();</script>";
    exit;
}

// Simpan ke database menggunakan prepared statement
$stmt = $conn->prepare("INSERT INTO products (sku, nama, brand, harga_beli, harga_jual, stok) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("sssddi", $sku, $nama, $brand, $harga_beli, $harga_jual, $stok);

try {
    $stmt->execute();
} catch (mysqli_sql_exception $ex) {
    if ((int)$ex->getCode() === 1062) {
        echo "<script>alert('SKU sudah dipakai produk lain. Gunakan kode yang berbeda.'); window.history.back();</script>";
        exit;
    }
    die("Gagal menyimpan data: " . $ex->getMessage());
}

header('Location: index.php');
exit;
