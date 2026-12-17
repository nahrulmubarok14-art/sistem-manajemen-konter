<?php
require_once '../includes/header.php';
require_once '../config/database.php';

$dari   = $_GET['dari']   ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');

$stmt = $conn->prepare("
  SELECT p.*, s.nama AS nama_supplier, u.nama AS nama_user
  FROM purchases p
  JOIN suppliers s ON p.supplier_id = s.id
  JOIN users u ON p.user_id = u.id
  WHERE DATE(p.created_at) BETWEEN ? AND ?
  ORDER BY p.created_at DESC
");
$stmt->bind_param("ss", $dari, $sampai);
$stmt->execute();
$purchases = $stmt->get_result();

$stmtS = $conn->prepare("
  SELECT COUNT(*) AS total_po, COALESCE(SUM(total), 0) AS total_belanja
  FROM purchases WHERE DATE(created_at) BETWEEN ? AND ?
");
$stmtS->bind_param("ss", $dari, $sampai);
$stmtS->execute();
$stats = $stmtS->get_result()->fetch_assoc();
?>

<div class="page-header">
  <h2>Laporan Pembelian</h2>
  <div>
    <button onclick="window.print()" class="btn btn-primary">🖨️ Cetak</button>
    <a href="export_csv.php?jenis=pembelian&dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>" class="btn btn-success">📥 Export CSV</a>
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="label">Total PO</div>
    <div class="value"><?= $stats['total_po'] ?></div>
  </div>
  <div class="stat-card red">
    <div class="label">Total Belanja</div>
    <div class="value" style="font-size:20px;">Rp <?= number_format($stats['total_belanja'],0,',','.') ?></div>
  </div>
</div>

<div class="card">
  <form method="GET" style="display:flex; gap:15px; align-items:flex-end; flex-wrap:wrap;">
    <div class="form-group" style="margin:0;">
      <label>Dari Tanggal</label>
      <input type="date" name="dari" value="<?= htmlspecialchars($dari) ?>" class="form-control">
    </div>
    <div class="form-group" style="margin:0;">
      <label>Sampai Tanggal</label>
      <input type="date" name="sampai" value="<?= htmlspecialchars($sampai) ?>" class="form-control">
    </div>
    <button type="submit" class="btn btn-primary">Filter</button>
    <a href="pembelian.php" class="btn btn-secondary">Reset</a>
  </form>
</div>

<div class="card">
  <table class="table">
    <thead>
      <tr>
        <th>No</th>
        <th>No. PO</th>
        <th>Tanggal</th>
        <th>Supplier</th>
        <th>Total</th>
        <th>Dicatat Oleh</th>
        <th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($purchases->num_rows > 0): ?>
        <?php $no = 1; while($p = $purchases->fetch_assoc()): ?>
          <tr>
            <td><?= $no++ ?></td>
            <td><?= htmlspecialchars($p['purchase_no']) ?></td>
            <td><?= date('d/m/Y', strtotime($p['created_at'])) ?></td>
            <td><?= htmlspecialchars($p['nama_supplier']) ?></td>
            <td>Rp <?= number_format($p['total'],0,',','.') ?></td>
            <td><?= htmlspecialchars($p['nama_user']) ?></td>
            <td><a href="../purchases/detail.php?id=<?= $p['id'] ?>" class="btn btn-secondary btn-sm">Detail</a></td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr><td colspan="7" style="text-align:center;">Tidak ada data.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require_once '../includes/footer.php'; ?>