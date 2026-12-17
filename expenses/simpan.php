<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/keuangan.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

function gagal(string $pesan): void {
    echo "<script>alert(" . json_encode($pesan) . "); window.history.back();</script>";
    exit;
}

$id         = (int)($_POST['id'] ?? 0);
$tanggal    = tanggal_valid(trim($_POST['tanggal'] ?? ''));
$kategori   = $_POST['kategori'] ?? '';
$keterangan = trim($_POST['keterangan'] ?? '');
$jumlah     = (float)($_POST['jumlah'] ?? 0);
$user_id    = (int)$_SESSION['user_id'];

if ($tanggal === null)                                  gagal('Tanggal tidak valid.');
if (!isset(kategori_pengeluaran()[$kategori]))          gagal('Kategori tidak valid.');
if ($keterangan === '' || mb_strlen($keterangan) > 255) gagal('Keterangan wajib diisi (maksimal 255 karakter).');
if ($jumlah <= 0)                                       gagal('Jumlah harus lebih dari 0.');

if ($id > 0) {
    $st = $conn->prepare("UPDATE expenses SET tanggal = ?, kategori = ?, keterangan = ?, jumlah = ? WHERE id = ?");
    $st->bind_param("sssdi", $tanggal, $kategori, $keterangan, $jumlah, $id);
} else {
    $st = $conn->prepare("INSERT INTO expenses (tanggal, kategori, keterangan, jumlah, user_id) VALUES (?, ?, ?, ?, ?)");
    $st->bind_param("sssdi", $tanggal, $kategori, $keterangan, $jumlah, $user_id);
}
$st->execute();

header('Location: index.php?bulan=' . substr($tanggal, 0, 7) . '&ok=1');
exit;