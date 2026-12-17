<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id      = $_POST['id'];
$nama    = trim($_POST['nama']);
$telepon = trim($_POST['telepon']);
$email   = trim($_POST['email']);
$alamat  = trim($_POST['alamat']);

$stmt = $conn->prepare("UPDATE customers SET nama=?, telepon=?, email=?, alamat=? WHERE id=?");
$stmt->bind_param("ssssi", $nama, $telepon, $email, $alamat, $id);

if ($stmt->execute()) {
    header('Location: index.php');
    exit;
} else {
    die("Gagal mengupdate data: " . $stmt->error);
}