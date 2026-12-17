<?php
require_once '../../includes/auth.php';
require_once '../../config/database.php';

$id      = (int)($_GET['id'] ?? 0);
$brand_id = (int)($_GET['brand'] ?? 0);

if ($id > 0) {
    $stmt = $conn->prepare("DELETE FROM brand_test_templates WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

header("Location: manage.php?id=$brand_id");
exit;