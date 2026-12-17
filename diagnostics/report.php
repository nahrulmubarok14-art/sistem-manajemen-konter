<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

$id = $_GET['id'] ?? 0;

$stmt = $conn->prepare("
    SELECT ds.*, r.ticket_no, r.device_brand, r.device_model, r.imei, r.keluhan,
           c.nama AS nama_pelanggan, c.telepon, 
           COALESCE(u_repair.nama, u_diag.nama) AS nama_teknisi,
           u_diag.nama AS nama_diagnostik
    FROM diagnostic_sessions ds
    JOIN repairs r ON ds.repair_id = r.id
    JOIN customers c ON r.customer_id = c.id
    LEFT JOIN users u_repair ON r.technician_id = u_repair.id
    LEFT JOIN users u_diag   ON ds.technician_id = u_diag.id
    WHERE ds.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$session = $stmt->get_result()->fetch_assoc();

if (!$session) {
    die('Sesi diagnostik tidak ditemukan.');
}

$stmtTes = $conn->prepare("SELECT * FROM diagnostic_tests WHERE session_id = ? ORDER BY kategori DESC, id ASC");
$stmtTes->bind_param("i", $id);
$stmtTes->execute();
$tests = $stmtTes->get_result();

// Warna berdasarkan grade
$gradeColor = '#16a34a';
if ($session['health_score'] < 75) $gradeColor = '#f59e0b';
if ($session['health_score'] < 50) $gradeColor = '#dc2626';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Laporan Diagnostik <?= htmlspecialchars($session['ticket_no']) ?></title>
  <style>
    body { font-family: 'Segoe UI', Arial, sans-serif; max-width: 800px; margin: 20px auto; color: #111; padding: 20px; }
    h1 { margin: 0; font-size: 22px; }
    h2 { font-size: 16px; border-bottom: 2px solid #2563eb; padding-bottom: 4px; margin-top: 25px; }
    table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    th, td { padding: 8px; border: 1px solid #ddd; font-size: 13px; text-align: left; }
    th { background: #f3f4f6; }
    .header { display:flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #2563eb; padding-bottom: 15px; }
    .logo { font-size: 24px; font-weight: bold; color:#2563eb; }
    .badge { padding: 6px 14px; border-radius: 20px; color: white; font-weight: bold; display: inline-block; }
    .score-box { text-align: center; padding: 25px; background: #f9fafb; border-radius: 10px; margin-top: 15px; }
    .score-value { font-size: 56px; font-weight: bold; color: <?= $gradeColor ?>; line-height: 1; }
    .hasil-lulus { color: #16a34a; font-weight: bold; }
    .hasil-peringatan { color: #f59e0b; font-weight: bold; }
    .hasil-gagal { color: #dc2626; font-weight: bold; }
    .no-print { text-align:center; margin-top: 30px; }
    .no-print a, .no-print button {
      padding: 12px 20px; margin: 5px; text-decoration: none;
      background: #2563eb; color: white; border: 0; border-radius: 5px; cursor: pointer; font-size: 14px;
    }
    pre { font-family: inherit; white-space: pre-wrap; margin: 0; font-size: 13px; }
    @media print { .no-print { display: none; } body { margin: 0; max-width: none; } }
  </style>
</head>
<body>

  <div class="header">
    <div>
      <div class="logo">SAMAWI PHONE</div>
      <div style="font-size: 13px; color:#666;">Laporan Diagnostik Smartphone</div>
    </div>
    <div style="text-align: right; font-size: 13px;">
      <div><strong>No. Tiket:</strong> <?= htmlspecialchars($session['ticket_no']) ?></div>
      <div><strong>Tanggal:</strong> <?= date('d/m/Y H:i', strtotime($session['created_at'])) ?></div>
      <div><strong>Teknisi:</strong> <?= htmlspecialchars($session['nama_teknisi']) ?></div>
    </div>
  </div>

  <!-- Info Perangkat & Pelanggan -->
  <h2>Informasi Perangkat & Pelanggan</h2>
  <table>
    <tr><th style="width: 180px;">Brand / Model</th><td><?= htmlspecialchars($session['device_brand'] . ' ' . $session['device_model']) ?></td></tr>
    <tr><th>IMEI / Serial</th><td><?= htmlspecialchars($session['imei'] ?: '-') ?></td></tr>
    <tr><th>Pelanggan</th><td><?= htmlspecialchars($session['nama_pelanggan']) ?> (<?= htmlspecialchars($session['telepon']) ?>)</td></tr>
    <tr><th>Keluhan</th><td><?= nl2br(htmlspecialchars($session['keluhan'])) ?></td></tr>
  </table>

  <!-- Skor Kesehatan -->
  <h2>Hasil Diagnostik</h2>
  <div class="score-box">
    <div style="font-size: 14px; color:#666;">Skor Kesehatan Perangkat</div>
    <div class="score-value"><?= $session['health_score'] ?></div>
    <div style="font-size: 14px; color:#666; margin-top: 5px;">dari 100</div>
    <div style="margin-top: 15px;">
      <span class="badge" style="background: <?= $gradeColor ?>;"><?= htmlspecialchars($session['grade']) ?></span>
    </div>
  </div>

  <!-- Detail Tes -->
  <h2>Detail Tes</h2>
  <table>
    <thead>
      <tr>
        <th style="width:40px;">No</th>
        <th>Nama Tes</th>
        <th style="width:90px;">Kategori</th>
        <th style="width:60px;">Bobot</th>
        <th style="width:100px;">Hasil</th>
        <th>Catatan</th>
      </tr>
    </thead>
    <tbody>
      <?php $no = 1; while($t = $tests->fetch_assoc()): ?>
        <tr>
          <td><?= $no++ ?></td>
          <td><?= htmlspecialchars($t['nama_tes']) ?></td>
          <td><?= ucfirst($t['kategori']) ?></td>
          <td style="text-align:center;"><?= $t['bobot'] ?></td>
          <td class="hasil-<?= $t['hasil'] ?>"><?= ucfirst($t['hasil']) ?></td>
          <td><?= htmlspecialchars($t['catatan'] ?: '-') ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>

  <!-- Kesimpulan & Rekomendasi -->
  <h2>Kesimpulan</h2>
  <pre><?= htmlspecialchars($session['kesimpulan']) ?></pre>

  <h2>Rekomendasi</h2>
  <pre><?= htmlspecialchars($session['rekomendasi']) ?></pre>

  <div style="margin-top: 40px; display: flex; justify-content: space-between;">
    <div style="text-align:center;">
      <div>Tanda Tangan Pelanggan</div>
      <div style="margin-top: 70px; border-top: 1px solid #333; width: 200px;"></div>
    </div>
    <div style="text-align:center;">
      <div>Tanda Tangan Petugas</div>
      <div style="margin-top: 70px; border-top: 1px solid #333; width: 200px;">
        <?= htmlspecialchars($session['nama_teknisi']) ?>
      </div>
    </div>
  </div>

  <div class="no-print">
    <button onclick="window.print()">🖨️ Cetak Laporan</button>
    <a href="../repairs/detail.php?id=<?= $session['repair_id'] ?>">Kembali ke Tiket</a>
  </div>

</body>
</html>