<?php
require_once '../../includes/auth.php';
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$brand_id   = (int)$_POST['brand_id'];
$nama_tes   = trim($_POST['nama_tes']);
$kategori   = $_POST['kategori'];
$bobot      = (int)$_POST['bobot'];
$keterangan = trim($_POST['keterangan'] ?? '');

// Ambil urutan tertinggi
$stmt = $conn->prepare("SELECT COALESCE(MAX(urutan), 0) + 1 AS next_urut FROM brand_test_templates WHERE brand_id = ? AND kategori = ?");
$stmt->bind_param("is", $brand_id, $kategori);
$stmt->execute();
$urutan = $stmt->get_result()->fetch_assoc()['next_urut'];

// Insert
$stmt = $conn->prepare("INSERT INTO brand_test_templates (brand_id, kategori, nama_tes, bobot, keterangan, urutan) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("issisi", $brand_id, $kategori, $nama_tes, $bobot, $keterangan, $urutan);

if ($stmt->execute()) {
    header("Location: manage.php?id=$brand_id");
    exit;
} else {
    die("Gagal menyimpan: " . $stmt->error);
}