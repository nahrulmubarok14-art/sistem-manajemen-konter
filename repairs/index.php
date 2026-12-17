<?php
require_once '../includes/header.php';
require_once '../config/database.php';
require_once '../includes/servis.php';

$judul_halaman = 'Servis & Diagnostik';

$statusList = ['masuk', 'diagnosa', 'menunggu_konfirmasi', 'dikerjakan', 'selesai', 'diambil', 'batal'];
$filter = $_GET['status'] ?? '';
if ($filter !== '' && !in_array($filter, $statusList, true)) $filter = '';
$q = trim($_GET['q'] ?? '');

// ---------- Daftar tiket ----------
$sql = "SELECT r.*, c.nama AS nama_pelanggan, c.telepon, u.nama AS nama_petugas
        FROM repairs r
        JOIN customers c ON r.customer_id = c.id
        LEFT JOIN users u ON r.technician_id = u.id
        WHERE 1=1";
$tipe = ''; $par = [];
if ($filter !== '') { $sql .= " AND r.status = ?"; $tipe .= 's'; $par[] = $filter; }
if ($q !== '') {
    $sql .= " AND (r.ticket_no LIKE ? OR c.nama LIKE ? OR r.device_brand LIKE ? OR r.device_model LIKE ? OR r.imei LIKE ?)";
    $like = '%' . $q . '%';
    $tipe .= 'sssss'; array_push($par, $like, $like, $like, $like, $like);
}
$sql .= " ORDER BY r.id DESC";
$stmt = $conn->prepare($sql);
if ($par) $stmt->bind_param($tipe, ...$par);
$stmt->execute();
$result = $stmt->get_result();
$jumlah = $result->num_rows;

// ---------- Statistik ----------
$st = $conn->prepare("SELECT status, COUNT(*) AS n FROM repairs GROUP BY status");
$st->execute();
$hitung = array_fill_keys($statusList, 0);
foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) { $hitung[$r['status']] = (int)$r['n']; }
$total = array_sum($hitung);
$aktif = $hitung['masuk'] + $hitung['diagnosa'] + $hitung['menunggu_konfirmasi'] + $hitung['dikerjakan'];
?>

<div class="page-header">
  <div>
    <h2>Servis &amp; Diagnostik</h2>
    <div class="page-sub">Kelola tiket servis, diagnostik perangkat, pembayaran, dan garansi</div>
  </div>
  <a href="create.php" class="btn btn-primary">+ Tiket Servis Baru</a>
</div>

<div class="stats-grid">
  <div class="stat-card"><div class="stat-top"><span class="label">Total Tiket</span><?= ikon('receipt', 18) ?></div><div class="value"><?= $total ?></div></div>
  <div class="stat-card orange"><div class="stat-top"><span class="label">Servis Aktif</span><?= ikon('wrench', 18) ?></div><div class="value"><?= $aktif ?></div></div>
  <div class="stat-card green"><div class="stat-top"><span class="label">Siap Dibayar</span><?= ikon('wallet', 18) ?></div><div class="value"><?= $hitung['selesai'] ?></div><div class="stat-foot"><span>Status Selesai</span></div></div>
  <div class="stat-card"><div class="stat-top"><span class="label">Sudah Diambil</span><?= ikon('box', 18) ?></div><div class="value"><?= $hitung['diambil'] ?></div></div>
</div>

<form method="GET" class="toolbar">
  <div class="search-box">
    <?= ikon('search', 16) ?>
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari tiket, pelanggan, perangkat, atau IMEI">
  </div>
  <select name="status" onchange="this.form.submit()">
    <option value="">Semua status</option>
    <?php foreach ($statusList as $s): ?>
      <option value="<?= e($s) ?>" <?= $filter === $s ? 'selected' : '' ?>><?= e(servis_label($s)) ?> (<?= $hitung[$s] ?>)</option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-secondary">Cari</button>
  <?php if ($q !== '' || $filter !== ''): ?><a href="index.php" class="btn btn-secondary">Reset</a><?php endif; ?>
  <span class="count">Menampilkan <?= $jumlah ?> tiket</span>
</form>

<div class="table-wrap">
<table class="table">
  <thead>
    <tr>
      <th>No. Tiket</th>
      <th>Pelanggan</th>
      <th>Perangkat</th>
      <th>Status</th>
      <th>Petugas</th>
      <th>Tgl Masuk</th>
      <th>Aksi</th>
    </tr>
  </thead>
  <tbody>
    <?php if ($jumlah > 0): while ($r = $result->fetch_assoc()): ?>
      <tr>
        <td><strong><?= e($r['ticket_no']) ?></strong></td>
        <td><?= e($r['nama_pelanggan']) ?><br><small><?= e($r['telepon']) ?></small></td>
        <td><?= e(trim($r['device_brand'] . ' ' . $r['device_model'])) ?></td>
        <td><span class="badge <?= e(servis_badge_kelas($r['status'])) ?>"><?= e(servis_label($r['status'])) ?></span></td>
        <td><?= e($r['nama_petugas'] ?? '-') ?></td>
        <td><?= e(date('d/m/Y', strtotime($r['created_at']))) ?></td>
        <td style="white-space:nowrap;">
          <a href="detail.php?id=<?= (int)$r['id'] ?>" class="btn btn-pill">Detail</a>
          <?php if ($r['status'] === 'selesai'): ?>
            <a href="bayar.php?id=<?= (int)$r['id'] ?>" class="btn btn-pill">Bayar</a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endwhile; else: ?>
      <tr><td colspan="7" class="empty">Belum ada tiket servis<?= ($q !== '' || $filter !== '') ? ' yang cocok dengan pencarian' : '' ?>.</td></tr>
    <?php endif; ?>
  </tbody>
</table>
</div>

<?php require_once '../includes/footer.php'; ?>