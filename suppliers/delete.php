<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

$id = $_GET['id'] ?? 0;

if ($id > 0) {
    // Cek apakah supplier masih dipakai di pembelian
    $cek = $conn->prepare("SELECT COUNT(*) as jml FROM purchases WHERE supplier_id = ?");
    $cek->bind_param("i", $id);
    $cek->execute();
    $jml = $cek->get_result()->fetch_assoc()['jml'];

    if ($jml > 0) {
        echo "<script>alert('Supplier tidak bisa dihapus karena masih memiliki riwayat pembelian.'); window.location='index.php';</script>";
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM suppliers WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

header('Location: index.php');
exit;