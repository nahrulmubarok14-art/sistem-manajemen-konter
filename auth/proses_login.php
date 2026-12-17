<?php
session_start();
require_once '../config/database.php';

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    header('Location: login.php?error=1');
    exit;
}

$stmt = $conn->prepare('SELECT id, nama, username, password, is_active FROM users WHERE username = ? LIMIT 1');
$stmt->bind_param('s', $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user || !password_verify($password, $user['password'])) {
    header('Location: login.php?error=1');
    exit;
}

if (!$user['is_active']) {
    header('Location: login.php?error=inactive');
    exit;
}

$_SESSION['user_id']  = $user['id'];
$_SESSION['nama']     = $user['nama'];

header('Location: ../dashboard.php');
exit;
