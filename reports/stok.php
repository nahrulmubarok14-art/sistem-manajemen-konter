<?php
require_once '../includes/header.php';
require_once '../config/database.php';

$filterStok = $_GET['filter'] ?? '';

if ($filterStok === 'menipis') {
    $result = $conn->query("SELECT * FROM products WHERE stok <= 3 ORDER BY stok ASC, nama ASC");
} elseif ($filterStok === 'habis') {
    $result = $conn->query("SELECT * FROM products WHERE stok = 0 ORDER BY nama ASC");
} else {
    $result = $conn->query("SELECT * FROM products ORDER BY stok ASC, nama ASC");
}

// Statistik ringkasan
$q = $conn->query("
  SELECT 
    COUNT(*) AS total_produk,
    COALESCE(SUM(stok), 0) AS total_stok,
    COALESCE(SUM(stok * harga_beli), 0) AS nilai_modal,
    COALESCE(SUM(stok * harga_jual), 0) AS nilai_jual
  FROM products
");
$ringkasan = $q->fetch_assoc();
?>

<div class="page-header">
  <h2>Laporan Stok Produk</h2>
  <div>
    <button onclick="window.print()" class="btn btn-primary">🖨️ Cetak</button>
    <a href="export_csv.php?jenis=stok" class="btn btn-success">📥 Export CSV</a>
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="label">Total Produk</div>
    <div class="value"><?= number_format($ringkasan['total_produk'],0,',','.') ?></div>
  </div>
  <div class="stat-card orange">
    <div class="label">Total Unit Stok</div>
    <div class="value"><?= number_format($ringkasan['total_stok'],0,',','.') ?></div>
  </div>
  <div class="stat-card green">
    <div class="label">Nilai Modal</div>
    <div class="value" style="font-size:20px;">Rp <?= number_format($ringkasan['nilai_modal'],0,',','.') ?></div>
  </div>
  <div class="stat-card">
    <div class="label">Potensi Nilai Jual</div>
    <div class="value" style="font-size:20px;">Rp <?= number_format($ringkasan['nilai_jual'],0,',','.') ?></div>
  </div>
</div>

<div class="card">
  <div style="display:flex; gap:10px; margin-bottom:15px;">
    <a href="?filter=" class="btn <?= $filterStok===''?'btn-primary':'btn-secondary' ?>">Semua</a>
    <a href="?filter=menipis" class="btn <?= $filterStok==='menipis'?'btn-primary':'btn-secondary' ?>">Stok Menipis (≤3)</a>
    <a href="?filter=habis" class="btn <?= $filterStok==='habis'?'btn-primary':'btn-secondary' ?>">Stok Habis</a>
  </div>

  <table class="table">
    <thead>
      <tr>
        <th>No</th>
        <th>SKU</th>
        <th>Nama Produk</th>
        <th>Brand</th>
        <th>Harga Beli</th>
        <th>Harga Jual</th>
        <th>Stok</th>
        <th>Nilai Modal</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($result->num_rows > 0): ?>
        <?php $no = 1; while($r = $result->fetch_assoc()): ?>
          <tr>
            <td><?= $no++ ?></td>
            <td><small><?= htmlspecialchars($r['sku']) ?></small></td>
            <td><?= htmlspecialchars($r['nama']) ?></td>
            <td><?= htmlspecialchars($r['brand']) ?></td>
            <td>Rp <?= number_format($r['harga_beli'],0,',','.') ?></td>
            <td>Rp <?= number_format($r['harga_jual'],0,',','.') ?></td>
            <td><?= $r['stok'] ?></td>
            <td>Rp <?= number_format($r['stok'] * $r['harga_beli'],0,',','.') ?></td>
            <td>
              <?php if ($r['stok'] == 0): ?>
                <span class="badge badge-danger">Habis</span>
              <?php elseif ($r['stok'] <= 3): ?>
                <span class="badge badge-warning">Menipis</span>
              <?php else: ?>
                <span class="badge badge-success">Tersedia</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr><td colspan="9" style="text-align:center;">Tidak ada data.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require_once '../includes/footer.php'; ?>