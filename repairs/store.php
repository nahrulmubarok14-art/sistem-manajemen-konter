<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$customer_id  = (int)$_POST['customer_id'];
$device_brand = trim($_POST['device_brand']);
$device_model = trim($_POST['device_model']);
$imei         = trim($_POST['imei']);
$keluhan      = trim($_POST['keluhan']);

// Generate nomor tiket: SVC-YYYYMMDD-XXX
$ticket_no = 'SVC-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));

$stmt = $conn->prepare("INSERT INTO repairs (ticket_no, customer_id, device_brand, device_model, imei, keluhan) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("sissss", $ticket_no, $customer_id, $device_brand, $device_model, $imei, $keluhan);

if ($stmt->execute()) {
    $new_id = $conn->insert_id;
    header("Location: detail.php?id=$new_id");
    exit;
} else {
    die("Gagal menyimpan tiket: " . $stmt->error);
}