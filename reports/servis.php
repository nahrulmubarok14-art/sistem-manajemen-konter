<?php
require_once '../includes/header.php';
require_once '../config/database.php';

$dari   = $_GET['dari']   ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');

$stmt = $conn->prepare("
  SELECT r.*, c.nama AS nama_pelanggan, u.nama AS nama_teknisi
  FROM repairs r
  JOIN customers c ON r.customer_id = c.id
  LEFT JOIN users u ON r.technician_id = u.id
  WHERE DATE(r.created_at) BETWEEN ? AND ?
  ORDER BY r.created_at DESC
");
$stmt->bind_param("ss", $dari, $sampai);
$stmt->execute();
$repairs = $stmt->get_result();

// Statistik
$stmtS = $conn->prepare("
  SELECT 
    COUNT(*) AS total_tiket,
    SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS selesai,
    SUM(CASE WHEN status = 'diambil' THEN 1 ELSE 0 END) AS diambil,
    SUM(CASE WHEN status IN ('masuk','diagnosa','menunggu_konfirmasi','dikerjakan') THEN 1 ELSE 0 END) AS proses,
    COALESCE(SUM(CASE WHEN status IN ('selesai','diambil') THEN biaya_akhir ELSE 0 END), 0) AS total_pendapatan
  FROM repairs
  WHERE DATE(created_at) BETWEEN ? AND ?
");
$stmtS->bind_param("ss", $dari, $sampai);
$stmtS->execute();
$stats = $stmtS->get_result()->fetch_assoc();
?>

<div class="page-header">
  <h2>Laporan Servis</h2>
  <div>
    <button onclick="window.print()" class="btn btn-primary">🖨️ Cetak</button>
    <a href="export_csv.php?jenis=servis&dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>" class="btn btn-success">📥 Export CSV</a>
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="label">Total Tiket</div>
    <div class="value"><?= $stats['total_tiket'] ?></div>
  </div>
  <div class="stat-card green">
    <div class="label">Selesai/Diambil</div>
    <div class="value"><?= (int)$stats['selesai'] + (int)$stats['diambil'] ?></div>
  </div>
  <div class="stat-card orange">
    <div class="label">Sedang Proses</div>
    <div class="value"><?= $stats['proses'] ?></div>
  </div>
  <div class="stat-card">
    <div class="label">Pendapatan Servis</div>
    <div class="value" style="font-size:20px;">Rp <?= number_format($stats['total_pendapatan'],0,',','.') ?></div>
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
    <a href="servis.php" class="btn btn-secondary">Reset</a>
  </form>
</div>

<div class="card">
  <table class="table">
    <thead>
      <tr>
        <th>No</th>
        <th>No. Tiket</th>
        <th>Tanggal</th>
        <th>Pelanggan</th>
        <th>Perangkat</th>
        <th>Petugas</th>
        <th>Status</th>
        <th>Biaya</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($repairs->num_rows > 0): ?>
        <?php $no = 1; while($r = $repairs->fetch_assoc()): ?>
          <tr>
            <td><?= $no++ ?></td>
            <td><?= htmlspecialchars($r['ticket_no']) ?></td>
            <td><?= date('d/m/Y', strtotime($r['created_at'])) ?></td>
            <td><?= htmlspecialchars($r['nama_pelanggan']) ?></td>
            <td><?= htmlspecialchars($r['device_brand'].' '.$r['device_model']) ?></td>
            <td><?= htmlspecialchars($r['nama_teknisi'] ?? '-') ?></td>
            <td><?= ucwords(str_replace('_',' ',$r['status'])) ?></td>
            <td>Rp <?= number_format($r['biaya_akhir'],0,',','.') ?></td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr><td colspan="8" style="text-align:center;">Tidak ada data.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require_once '../includes/footer.php'; ?>