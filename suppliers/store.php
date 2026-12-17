<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$nama          = trim($_POST['nama']);
$kontak_person = trim($_POST['kontak_person']);
$telepon       = trim($_POST['telepon']);
$email         = trim($_POST['email']);
$alamat        = trim($_POST['alamat']);

$stmt = $conn->prepare("INSERT INTO suppliers (nama, kontak_person, telepon, email, alamat) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $nama, $kontak_person, $telepon, $email, $alamat);

if ($stmt->execute()) {
    header('Location: index.php');
    exit;
} else {
    die("Gagal menyimpan: " . $stmt->error);
}