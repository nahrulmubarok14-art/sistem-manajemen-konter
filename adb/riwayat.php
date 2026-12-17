<?php
require_once '../includes/header.php';
require_once '../config/database.php';
require_once '../includes/adb.php';

$judul_halaman = 'Riwayat ADB';
$aksiDaftar = adb_aksi_daftar();

$f = $_GET['aksi'] ?? '';
if ($f !== '' && !isset($aksiDaftar[$f])) $f = '';
$s = $_GET['status'] ?? '';
if (!in_array($s, ['', 'diminta', 'berhasil', 'gagal'], true)) $s = '';

$sql = "SELECT l.*, u.nama AS nama_user FROM adb_logs l JOIN users u ON u.id = l.user_id WHERE 1=1";
$tipe = ''; $par = [];
if ($f !== '') { $sql .= " AND l.aksi = ?";   $tipe .= 's'; $par[] = $f; }
if ($s !== '') { $sql .= " AND l.status = ?"; $tipe .= 's'; $par[] = $s; }
$sql .= " ORDER BY l.id DESC LIMIT 200";
$st = $conn->prepare($sql);
if ($par) $st->bind_param($tipe, ...$par);
$st->execute();
$baris = $st->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<div class="page-header">
  <div>
    <div class="breadcrumb"><a href="index.php">ADB Tools</a> / <strong>Riwayat</strong></div>
    <h2>Riwayat Aktivitas ADB</h2>
    <div class="page-sub">200 aktivitas terakhir. Aksi berisiko ditandai.</div>
  </div>
  <a href="index.php" class="btn btn-secondary">&larr; Kembali</a>
</div>

<form method="GET" class="toolbar">
  <select name="aksi" onchange="this.form.submit()">
    <option value="">Semua aksi</option>
    <?php foreach ($aksiDaftar as $k => $m): if (!$m['log']) continue; ?>
      <option value="<?= e($k) ?>" <?= $f === $k ? 'selected' : '' ?>><?= e($m['label']) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="status" onchange="this.form.submit()">
    <option value="">Semua status</option>
    <option value="berhasil" <?= $s === 'berhasil' ? 'selected' : '' ?>>Berhasil</option>
    <option value="gagal"    <?= $s === 'gagal' ? 'selected' : '' ?>>Gagal</option>
    <option value="diminta"  <?= $s === 'diminta' ? 'selected' : '' ?>>Tidak selesai</option>
  </select>
  <span class="count"><?= count($baris) ?> catatan</span>
</form>

<div class="table-wrap">
<table class="table">
  <thead><tr><th>Waktu</th><th>Petugas</th><th>Aksi</th><th>Perangkat</th><th>Parameter</th><th>Status</th><th>Hasil</th></tr></thead>
  <tbody>
    <?php if ($baris): foreach ($baris as $b): ?>
      <tr>
        <td style="white-space:nowrap;"><?= e(tgl_indo($b['created_at'], true)) ?></td>
        <td><?= e($b['nama_user']) ?><br><small><?= e($b['ip']) ?></small></td>
        <td><?= e($aksiDaftar[$b['aksi']]['label'] ?? $b['aksi']) ?> <?php if ($b['destruktif']): ?><span class="badge badge-warning">berisiko</span><?php endif; ?></td>
        <td><?= e($b['serial'] ?: '-') ?></td>
        <td style="max-width:240px; word-break:break-all;"><small><?= e($b['parameter']) ?></small></td>
        <td><span class="badge <?= $b['status'] === 'berhasil' ? 'badge-success' : ($b['status'] === 'gagal' ? 'badge-danger' : 'badge-secondary') ?>"><?= $b['status'] === 'diminta' ? 'tidak selesai' : e($b['status']) ?></span></td>
        <td style="max-width:260px;"><small><?= e($b['hasil'] ?? '') ?></small></td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="7" class="empty">Belum ada aktivitas ADB.</td></tr>
    <?php endif; ?>
  </tbody>
</table>
</div>

<?php require_once '../includes/footer.php'; ?>