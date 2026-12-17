<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$nama     = trim($_POST['nama']);
$username = trim($_POST['username']);
$email    = trim($_POST['email']);
$telepon  = trim($_POST['telepon']);
$password = $_POST['password'];
$is_active = isset($_POST['is_active']) ? 1 : 0;

// Cek username unik
$cek = $conn->prepare("SELECT id FROM users WHERE username = ?");
$cek->bind_param("s", $username);
$cek->execute();
if ($cek->get_result()->num_rows > 0) {
    echo "<script>alert('Username sudah dipakai!'); window.history.back();</script>";
    exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);

// Kolom role tidak diisi: default database = 'petugas'
$stmt = $conn->prepare("INSERT INTO users (nama, username, email, telepon, password, is_active) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("sssssi", $nama, $username, $email, $telepon, $hash, $is_active);

if ($stmt->execute()) {
    header('Location: index.php');
    exit;
} else {
    die("Gagal menyimpan: " . $stmt->error);
}
