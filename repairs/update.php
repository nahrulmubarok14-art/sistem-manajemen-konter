<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/servis.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

function tolak(string $pesan): void {
    echo "<script>alert(" . json_encode($pesan) . "); window.history.back();</script>";
    exit;
}

$id             = (int)$_POST['id'];
$status         = $_POST['status'] ?? '';
$technician_id  = ($_POST['technician_id'] ?? '') !== '' ? (int)$_POST['technician_id'] : null;
$estimasi_biaya = max(0, (float)($_POST['estimasi_biaya'] ?? 0));
$biaya_akhir    = max(0, (float)($_POST['biaya_akhir'] ?? 0));
$catatan        = trim($_POST['catatan_teknisi'] ?? '');

// Status saat ini
$st = $conn->prepare("SELECT status FROM repairs WHERE id = ?");
$st->bind_param("i", $id);
$st->execute();
$lama = $st->get_result()->fetch_assoc();
if (!$lama) tolak('Tiket tidak ditemukan.');

$statusLama = $lama['status'];
if (servis_terkunci($statusLama)) {
    tolak('Tiket berstatus ' . servis_label($statusLama) . ' sudah ditutup dan tidak bisa diubah.');
}
if ($status !== $statusLama && !in_array($status, servis_transisi()[$statusLama] ?? [], true)) {
    tolak('Perubahan status dari ' . servis_label($statusLama) . ' ke ' . servis_label($status) . ' tidak diperbolehkan.');
}

$stmt = $conn->prepare("UPDATE repairs SET status=?, technician_id=?, estimasi_biaya=?, biaya_akhir=?, catatan_teknisi=? WHERE id=?");
$stmt->bind_param("siddsi", $status, $technician_id, $estimasi_biaya, $biaya_akhir, $catatan, $id);
$stmt->execute();

header("Location: detail.php?id=$id");
exit;