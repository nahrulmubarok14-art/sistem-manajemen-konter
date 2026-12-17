<?php
require_once '../includes/header.php';
require_once '../config/database.php';

$judul_halaman = 'Riwayat Pembelian';
$q = trim($_GET['q'] ?? '');

$sql = "
  SELECT p.*, s.nama AS nama_supplier, u.nama AS nama_user
  FROM purchases p
  JOIN suppliers s ON p.supplier_id = s.id
  JOIN users u ON p.user_id = u.id
";
if ($q !== '') {
    $sql .= " WHERE p.purchase_no LIKE ? OR s.nama LIKE ?";
}
$sql .= " ORDER BY p.id DESC";
$stmt = $conn->prepare($sql);
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt->bind_param("ss", $like, $like);
}
$stmt->execute();
$result = $stmt->get_result();
$jumlahTampil = $result->num_rows;

// Statistik keseluruhan
$st = $conn->prepare("SELECT COUNT(*) AS jml, COALESCE(SUM(total),0) AS nilai FROM purchases");
$st->execute();
$stat = $st->get_result()->fetch_assoc();
$st = $conn->prepare("SELECT COUNT(*) AS jml FROM suppliers");
$st->execute();
$jmlSupplier = (int)$st->get_result()->fetch_assoc()['jml'];
?>

<div class="page-header">
  <div>
    <h2>Riwayat Pembelian</h2>
    <div class="page-sub">Daftar transaksi pembelian stok dari supplier</div>
  </div>
  <a href="create.php" class="btn btn-primary">+ Pembelian Baru</a>
</div>

<div class="stats-grid">
  <div class="stat-card"><div class="stat-top"><span class="label">Total Transaksi</span><?= ikon('receipt', 18) ?></div><div class="value"><?= (int)$stat['jml'] ?></div></div>
  <div class="stat-card"><div class="stat-top"><span class="label">Total Nilai Pembelian</span><?= ikon('wallet', 18) ?></div><div class="value"><?= e(rupiah($stat['nilai'])) ?></div></div>
  <div class="stat-card"><div class="stat-top"><span class="label">Jumlah Supplier</span><?= ikon('box', 18) ?></div><div class="value"><?= $jmlSupplier ?></div></div>
</div>

<form method="GET" class="toolbar">
  <div class="search-box">
    <?= ikon('search', 16) ?>
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari no. pembelian atau supplier">
  </div>
  <button type="submit" class="btn btn-secondary">Cari</button>
  <?php if ($q !== ''): ?><a href="index.php" class="btn btn-secondary">Reset</a><?php endif; ?>
  <span class="count">Menampilkan <?= $jumlahTampil ?> pembelian</span>
</form>

<div class="table-wrap">
<table class="table">
  <thead>
    <tr>
      <th>No</th>
      <th>No. Pembelian</th>
      <th>Tanggal</th>
      <th>Supplier</th>
      <th>Total</th>
      <th>Dicatat Oleh</th>
      <th>Aksi</th>
    </tr>
  </thead>
  <tbody>
    <?php if ($jumlahTampil > 0): ?>
      <?php $no = 1; while ($r = $result->fetch_assoc()): ?>
        <tr>
          <td><?= $no++ ?></td>
          <td><strong><?= e($r['purchase_no']) ?></strong></td>
          <td><?= e(date('d/m/Y H:i', strtotime($r['created_at']))) ?></td>
          <td><?= e($r['nama_supplier']) ?></td>
          <td><?= e(rupiah($r['total'])) ?></td>
          <td><?= e($r['nama_user']) ?></td>
          <td><a href="detail.php?id=<?= (int)$r['id'] ?>" class="btn btn-pill">Detail</a></td>
        </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="7" class="empty">Belum ada data pembelian<?= $q !== '' ? ' yang cocok dengan pencarian' : '' ?>.</td></tr>
    <?php endif; ?>
  </tbody>
</table>
</div>

<?php require_once '../includes/footer.php'; ?>
