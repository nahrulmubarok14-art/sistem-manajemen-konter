<?php
require_once '../includes/header.php';
require_once '../config/database.php';

// Default: bulan ini
$dari   = $_GET['dari']   ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');

// Ambil data penjualan dalam rentang tanggal
$stmt = $conn->prepare("
    SELECT s.*, c.nama AS nama_pelanggan, u.nama AS nama_kasir
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.id
    LEFT JOIN users u ON s.user_id = u.id
    WHERE DATE(s.created_at) BETWEEN ? AND ?
    ORDER BY s.created_at DESC
");
$stmt->bind_param("ss", $dari, $sampai);
$stmt->execute();
$sales = $stmt->get_result();

// Hitung ringkasan total
$stmtTotal = $conn->prepare("
    SELECT COUNT(*) AS jumlah_transaksi, COALESCE(SUM(total), 0) AS total_pendapatan
    FROM sales
    WHERE DATE(created_at) BETWEEN ? AND ?
");
$stmtTotal->bind_param("ss", $dari, $sampai);
$stmtTotal->execute();
$ringkasan = $stmtTotal->get_result()->fetch_assoc();
?>

<div class="page-header">
  <h2>Laporan Penjualan</h2>
  <div>
    <button onclick="window.print()" class="btn btn-primary">🖨️ Cetak</button>
    <a href="export_csv.php?jenis=penjualan&dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>" class="btn btn-success">📥 Export CSV</a>
  </div>
</div>

<!-- Filter Tanggal -->
<form method="GET" style="margin-top: 20px; background: var(--glass); padding: 15px; border-radius: 8px; display: flex; gap: 15px; align-items: flex-end;">
  <div>
    <label>Dari Tanggal</label><br>
    <input type="date" name="dari" value="<?= htmlspecialchars($dari) ?>" style="padding: 8px;">
  </div>
  <div>
    <label>Sampai Tanggal</label><br>
    <input type="date" name="sampai" value="<?= htmlspecialchars($sampai) ?>" style="padding: 8px;">
  </div>
  <div>
    <button type="submit" style="padding: 9px 15px; background: var(--btn); color:white; border:0; border-radius:5px; cursor:pointer;">Filter</button>
    <a href="penjualan.php" style="margin-left: 10px;">Reset</a>
  </div>
</form>

<!-- Ringkasan -->
<div style="display: flex; gap: 20px; margin-top: 20px;">
  <div style="flex:1; background: var(--glass); padding: 20px; border-radius: 8px; border-left: 5px solid #2563eb;">
    <div style="color: var(--text-muted); font-size: 14px;">Jumlah Transaksi</div>
    <div style="font-size: 28px; font-weight: bold;"><?= number_format($ringkasan['jumlah_transaksi'], 0, ',', '.') ?></div>
  </div>
  <div style="flex:1; background: var(--glass); padding: 20px; border-radius: 8px; border-left: 5px solid #16a34a;">
    <div style="color: var(--text-muted); font-size: 14px;">Total Pendapatan</div>
    <div style="font-size: 28px; font-weight: bold; color: #4ade80;">Rp <?= number_format($ringkasan['total_pendapatan'], 0, ',', '.') ?></div>
  </div>
</div>

<!-- Tabel Detail -->
<table border="1" cellpadding="10" cellspacing="0" style="width: 100%; margin-top: 20px; border-collapse: collapse; background: var(--glass);">
  <thead style="background: var(--surface-2);">
    <tr>
      <th>No</th>
      <th>No. Invoice</th>
      <th>Tanggal</th>
      <th>Pelanggan</th>
      <th>Kasir</th>
      <th>Total</th>
      <th>Aksi</th>
    </tr>
  </thead>
  <tbody>
    <?php if ($sales->num_rows > 0): ?>
      <?php $no = 1; while($row = $sales->fetch_assoc()): ?>
        <tr>
          <td><?= $no++ ?></td>
          <td><?= htmlspecialchars($row['invoice_no']) ?></td>
          <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
          <td><?= htmlspecialchars($row['nama_pelanggan'] ?? 'Umum') ?></td>
          <td><?= htmlspecialchars($row['nama_kasir']) ?></td>
          <td>Rp <?= number_format($row['total'], 0, ',', '.') ?></td>
          <td style="text-align: center;">
            <a href="detail.php?id=<?= $row['id'] ?>" style="color: var(--accent-link); text-decoration: none;">Lihat Detail</a>
          </td>
        </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="7" style="text-align: center;">Tidak ada transaksi pada periode ini.</td></tr>
    <?php endif; ?>
  </tbody>
</table>

<?php require_once '../includes/footer.php'; ?>