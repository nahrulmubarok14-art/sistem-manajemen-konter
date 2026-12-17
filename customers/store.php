<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$nama    = trim($_POST['nama']);
$telepon = trim($_POST['telepon']);
$email   = trim($_POST['email']);
$alamat  = trim($_POST['alamat']);

$stmt = $conn->prepare("INSERT INTO customers (nama, telepon, email, alamat) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $nama, $telepon, $email, $alamat);

if ($stmt->execute()) {
    header('Location: index.php');
    exit;
} else {
    die("Gagal menyimpan data: " . $stmt->error);
}