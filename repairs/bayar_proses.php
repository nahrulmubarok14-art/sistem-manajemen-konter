<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/servis.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

function gagal(string $pesan): void {
    echo "<script>alert(" . json_encode($pesan) . "); window.history.back();</script>";
    exit;
}

$repair_id = (int)($_POST['repair_id'] ?? 0);
$biaya     = (float)($_POST['biaya'] ?? 0);
$metode    = ($_POST['metode_bayar'] ?? 'cash') === 'qris' ? 'qris' : 'cash';
$bayar     = (float)($_POST['bayar'] ?? 0);
$lama      = (int)($_POST['lama_garansi'] ?? 0);
$syarat    = trim($_POST['syarat'] ?? '');
$user_id   = (int)$_SESSION['user_id'];

if ($repair_id <= 0)  gagal('Tiket tidak valid.');
if ($biaya < 0)       gagal('Biaya servis tidak boleh negatif.');
if ($lama < 0 || $lama > 365) gagal('Lama garansi tidak valid.');

if ($metode === 'qris') {
    $bayar = $biaya;            // QRIS: dibayar pas
} elseif ($bayar < $biaya) {
    gagal('Jumlah dibayar kurang dari biaya servis.');
}
$kembalian = $bayar - $biaya;

[$nota_no, $garansi_no] = buat_nomor_nota();
$mulai    = date('Y-m-d');
$berakhir = date('Y-m-d', strtotime("+{$lama} days"));
if ($syarat === '') $syarat = GARANSI_SYARAT_DEFAULT;

$conn->begin_transaction();
try {
    // Kunci baris tiket agar tidak terbayar ganda
    $st = $conn->prepare("SELECT status FROM repairs WHERE id = ? FOR UPDATE");
    $st->bind_param("i", $repair_id);
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
    if (!$r) throw new Exception('Tiket tidak ditemukan.');
    if ($r['status'] !== 'selesai') throw new Exception('Pembayaran hanya bisa diterima saat status servis Selesai.');

    $st = $conn->prepare("SELECT id FROM service_payments WHERE repair_id = ?");
    $st->bind_param("i", $repair_id);
    $st->execute();
    if ($st->get_result()->num_rows > 0) throw new Exception('Tiket ini sudah dibayar.');

    // 1. Biaya akhir + status Diambil
    $st = $conn->prepare("UPDATE repairs SET biaya_akhir = ?, status = 'diambil' WHERE id = ?");
    $st->bind_param("di", $biaya, $repair_id);
    $st->execute();

    // 2. Pembayaran
    $st = $conn->prepare("INSERT INTO service_payments (nota_no, repair_id, user_id, metode_bayar, total, bayar, kembalian) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $st->bind_param("siisddd", $nota_no, $repair_id, $user_id, $metode, $biaya, $bayar, $kembalian);
    $st->execute();

    // 3. Garansi (jika ada)
    if ($lama > 0) {
        $st = $conn->prepare("INSERT INTO service_warranties (garansi_no, repair_id, lama_hari, tanggal_mulai, tanggal_berakhir, syarat) VALUES (?, ?, ?, ?, ?, ?)");
        $st->bind_param("siisss", $garansi_no, $repair_id, $lama, $mulai, $berakhir, $syarat);
        $st->execute();
    }

    $conn->commit();
} catch (Throwable $ex) {
    $conn->rollback();
    gagal('Pembayaran gagal: ' . $ex->getMessage());
}

header("Location: nota.php?id={$repair_id}");
exit;