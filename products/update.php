<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id          = (int)$_POST['id'];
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

$stmt = $conn->prepare("UPDATE products SET sku=?, nama=?, brand=?, harga_beli=?, harga_jual=?, stok=? WHERE id=?");
// Tipe data: s=string, d=decimal, i=integer
$stmt->bind_param("sssddii", $sku, $nama, $brand, $harga_beli, $harga_jual, $stok, $id);

try {
    $stmt->execute();
} catch (mysqli_sql_exception $ex) {
    if ((int)$ex->getCode() === 1062) {
        echo "<script>alert('SKU sudah dipakai produk lain. Gunakan kode yang berbeda.'); window.history.back();</script>";
        exit;
    }
    die("Gagal mengupdate data: " . $ex->getMessage());
}

header('Location: index.php');
exit;
