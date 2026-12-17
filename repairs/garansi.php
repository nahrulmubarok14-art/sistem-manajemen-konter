<?php
require_once '../includes/header.php';
require_once '../config/database.php';
require_once '../includes/servis.php';

$judul_halaman = 'Garansi Servis';
$q = trim($_GET['q'] ?? '');
$f = $_GET['f'] ?? 'semua';
if (!in_array($f, ['semua', 'aktif', 'kadaluarsa', 'klaim'], true)) $f = 'semua';
$hariIni = date('Y-m-d');

// Statistik
$st = $conn->prepare("
    SELECT COUNT(*) AS total,
           COALESCE(SUM(CASE WHEN tanggal_berakhir >= ? THEN 1 ELSE 0 END), 0) AS aktif,
           COALESCE(SUM(CASE WHEN tanggal_berakhir < ? THEN 1 ELSE 0 END), 0) AS kadaluarsa,
           COALESCE(SUM(CASE WHEN status_klaim <> 'belum_diklaim' THEN 1 ELSE 0 END), 0) AS klaim
    FROM service_warranties
");
$st->bind_param("ss", $hariIni, $hariIni);
$st->execute();
$stat = $st->get_result()->fetch_assoc();

// Daftar
$sql = "SELECT w.*, r.ticket_no, r.device_brand, r.device_model, c.nama AS nama_pelanggan
        FROM service_warranties w
        JOIN repairs r ON r.id = w.repair_id
        JOIN customers c ON c.id = r.customer_id
        WHERE 1=1";
$tipe = ''; $par = [];
if ($f === 'aktif')      { $sql .= " AND w.tanggal_berakhir >= ?"; $tipe .= 's'; $par[] = $hariIni; }
if ($f === 'kadaluarsa') { $sql .= " AND w.tanggal_berakhir < ?";  $tipe .= 's'; $par[] = $hariIni; }
if ($f === 'klaim')      { $sql .= " AND w.status_klaim <> 'belum_diklaim'"; }
if ($q !== '') {
    $sql .= " AND (w.garansi_no LIKE ? OR r.ticket_no LIKE ? OR c.nama LIKE ?)";
    $like = '%' . $q . '%';
    $tipe .= 'sss'; $par[] = $like; $par[] = $like; $par[] = $like;
}
$sql .= " ORDER BY w.id DESC";
$st = $conn->prepare($sql);
if ($par) $st->bind_param($tipe, ...$par);
$st->execute();
$result = $st->get_result();
$jumlah = $result->num_rows;
?>

<div class="page-header">
  <div>
    <h2>Garansi Servis</h2>
    <div class="page-sub">Daftar garansi, masa berlaku, dan status klaim</div>
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card"><div class="stat-top"><span class="label">Total Garansi</span><?= ikon('receipt', 18) ?></div><div class="value"><?= (int)$stat['total'] ?></div></div>
  <div class="stat-card green"><div class="stat-top"><span class="label">Masih Aktif</span><?= ikon('wrench', 18) ?></div><div class="value"><?= (int)$stat['aktif'] ?></div></div>
  <div class="stat-card"><div class="stat-top"><span class="label">Kedaluwarsa</span><?= ikon('alert', 18) ?></div><div class="value"><?= (int)$stat['kadaluarsa'] ?></div></div>
  <div class="stat-card orange"><div class="stat-top"><span class="label">Pernah Diklaim</span><?= ikon('box', 18) ?></div><div class="value"><?= (int)$stat['klaim'] ?></div></div>
</div>

<form method="GET" class="toolbar">
  <div class="search-box">
    <?= ikon('search', 16) ?>
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari no. garansi, no. tiket, atau pelanggan">
  </div>
  <select name="f" onchange="this.form.submit()">
    <option value="semua"      <?= $f === 'semua' ? 'selected' : '' ?>>Semua garansi</option>
    <option value="aktif"      <?= $f === 'aktif' ? 'selected' : '' ?>>Masih aktif</option>
    <option value="kadaluarsa" <?= $f === 'kadaluarsa' ? 'selected' : '' ?>>Kedaluwarsa</option>
    <option value="klaim"      <?= $f === 'klaim' ? 'selected' : '' ?>>Pernah diklaim</option>
  </select>
  <button type="submit" class="btn btn-secondary">Cari</button>
  <?php if ($q !== '' || $f !== 'semua'): ?><a href="garansi.php" class="btn btn-secondary">Reset</a><?php endif; ?>
  <span class="count">Menampilkan <?= $jumlah ?> garansi</span>
</form>

<div class="table-wrap">
<table class="table">
  <thead>
    <tr>
      <th>No. Garansi</th><th>Tiket</th><th>Pelanggan</th><th>Perangkat</th>
      <th>Berlaku s/d</th><th>Masa Garansi</th><th>Klaim</th><th>Aksi</th>
    </tr>
  </thead>
  <tbody>
    <?php if ($jumlah > 0): while ($w = $result->fetch_assoc()):
        $aktif = $w['tanggal_berakhir'] >= $hariIni; ?>
      <tr>
        <td><strong><?= e($w['garansi_no']) ?></strong></td>
        <td><?= e($w['ticket_no']) ?></td>
        <td><?= e($w['nama_pelanggan']) ?></td>
        <td><?= e(trim($w['device_brand'] . ' ' . $w['device_model'])) ?></td>
        <td><?= e(tgl_indo($w['tanggal_berakhir'])) ?><br><small><?= (int)$w['lama_hari'] ?> hari</small></td>
        <td><span class="badge <?= $aktif ? 'badge-success' : 'badge-danger' ?>"><?= $aktif ? 'Aktif' : 'Kedaluwarsa' ?></span></td>
        <td><span class="badge <?= $w['status_klaim'] === 'belum_diklaim' ? 'badge-secondary' : 'badge-info' ?>"><?= e(label_klaim($w['status_klaim'])) ?></span></td>
        <td><a href="garansi_detail.php?id=<?= (int)$w['id'] ?>" class="btn btn-pill">Detail</a></td>
      </tr>
    <?php endwhile; else: ?>
      <tr><td colspan="8" class="empty">Belum ada data garansi.</td></tr>
    <?php endif; ?>
  </tbody>
</table>
</div>

<?php require_once '../includes/footer.php'; ?>