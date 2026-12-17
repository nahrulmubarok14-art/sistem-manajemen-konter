<?php
require_once '../../includes/auth.php';
require_once '../../config/database.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("UPDATE brand_presets SET is_active = NOT is_active WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

header('Location: index.php');
exit;