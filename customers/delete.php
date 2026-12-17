<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    try {
        $stmt = $conn->prepare("DELETE FROM customers WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    } catch (mysqli_sql_exception $ex) {
        echo "<script>alert('Pelanggan tidak bisa dihapus karena masih memiliki riwayat servis.'); window.location='index.php';</script>";
        exit;
    }
}

header('Location: index.php');
exit;
