<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}

// Pastikan akun masih aktif
$stmt = $conn->prepare("SELECT is_active FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$cek = $stmt->get_result()->fetch_assoc();

if (!$cek || !$cek['is_active']) {
    session_destroy();
    header('Location: ' . BASE_URL . '/auth/login.php?error=inactive');
    exit;
}

// Sistem hanya punya satu aktor (Petugas Toko): login saja sudah cukup.
