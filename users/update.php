<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id       = (int)$_POST['id'];
$nama     = trim($_POST['nama']);
$username = trim($_POST['username']);
$email    = trim($_POST['email']);
$telepon  = trim($_POST['telepon']);
$password = $_POST['password'] ?? '';
$is_active = isset($_POST['is_active']) ? 1 : 0;

// Cek username unik (selain dirinya sendiri)
$cek = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
$cek->bind_param("si", $username, $id);
$cek->execute();
if ($cek->get_result()->num_rows > 0) {
    echo "<script>alert('Username sudah dipakai user lain!'); window.history.back();</script>";
    exit;
}

// Cegah petugas menonaktifkan dirinya sendiri
if ($id == $_SESSION['user_id'] && !$is_active) {
    echo "<script>alert('Anda tidak bisa menonaktifkan akun Anda sendiri!'); window.history.back();</script>";
    exit;
}

if ($password !== '') {
    // Update dengan password baru
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE users SET nama=?, username=?, email=?, telepon=?, password=?, is_active=? WHERE id=?");
    $stmt->bind_param("sssssii", $nama, $username, $email, $telepon, $hash, $is_active, $id);
} else {
    // Tanpa ganti password
    $stmt = $conn->prepare("UPDATE users SET nama=?, username=?, email=?, telepon=?, is_active=? WHERE id=?");
    $stmt->bind_param("ssssii", $nama, $username, $email, $telepon, $is_active, $id);
}

if ($stmt->execute()) {
    header('Location: index.php');
    exit;
} else {
    die("Gagal update: " . $stmt->error);
}
