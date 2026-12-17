<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

$id = (int)($_GET['id'] ?? 0);

// Tidak bisa hapus diri sendiri
if ($id == $_SESSION['user_id']) {
    echo "<script>alert('Anda tidak bisa menghapus akun Anda sendiri!'); window.location='index.php';</script>";
    exit;
}

try {
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
} catch (mysqli_sql_exception $ex) {
    echo "<script>alert('Akun tidak bisa dihapus karena sudah tercatat pada transaksi/servis. Nonaktifkan saja akunnya.'); window.location='index.php';</script>";
    exit;
}

header('Location: index.php');
exit;
