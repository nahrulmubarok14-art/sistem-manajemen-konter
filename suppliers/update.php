<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id            = (int)$_POST['id'];
$nama          = trim($_POST['nama']);
$kontak_person = trim($_POST['kontak_person']);
$telepon       = trim($_POST['telepon']);
$email         = trim($_POST['email']);
$alamat        = trim($_POST['alamat']);

$stmt = $conn->prepare("UPDATE suppliers SET nama=?, kontak_person=?, telepon=?, email=?, alamat=? WHERE id=?");
$stmt->bind_param("sssssi", $nama, $kontak_person, $telepon, $email, $alamat, $id);

if ($stmt->execute()) {
    header('Location: index.php');
    exit;
} else {
    die("Gagal update: " . $stmt->error);
}