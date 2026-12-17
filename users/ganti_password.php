<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: profile.php');
    exit;
}

$id     = $_SESSION['user_id'];
$lama   = $_POST['password_lama'];
$baru   = $_POST['password_baru'];
$konfirm = $_POST['password_konfirm'];

if ($baru !== $konfirm) {
    header('Location: profile.php?pesan=gagal');
    exit;
}

// Ambil hash lama
$stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!password_verify($lama, $user['password'])) {
    header('Location: profile.php?pesan=gagal');
    exit;
}

// Update dengan hash baru
$hash = password_hash($baru, PASSWORD_DEFAULT);
$stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
$stmt->bind_param("si", $hash, $id);
$stmt->execute();

header('Location: profile.php?pesan=sukses');
exit;