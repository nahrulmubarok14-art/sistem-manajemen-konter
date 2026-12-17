<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

// Hapus hanya lewat POST (bukan link), agar tidak terhapus tidak sengaja
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id    = (int)($_POST['id'] ?? 0);
$bulan = $_POST['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) $bulan = date('Y-m');

if ($id > 0) {
    $st = $conn->prepare("DELETE FROM expenses WHERE id = ?");
    $st->bind_param("i", $id);
    $st->execute();
}

header('Location: index.php?bulan=' . $bulan . '&hapus=1');
exit;