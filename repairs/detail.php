<?php
require_once '../includes/header.php';
require_once '../config/database.php';
require_once '../includes/servis.php';

$id = (int)($_GET['id'] ?? 0);
$repair = nota_servis_data($conn, $id);   // tiket + pelanggan + pembayaran + garansi

if (!$repair) {
    echo "<script>alert('Tiket tidak ditemukan!'); window.location='index.php';</script>";
    exit;
}

// Alamat & email pelanggan
$stmtC = $conn->prepare("SELECT email, alamat FROM customers WHERE id = ?");
$stmtC->bind_param("i", $repair['customer_id']);
$stmtC->execute();
$cust = $stmtC->get_result()->fetch_assoc() ?: ['email' => null, 'alamat' => null];

// Sesi diagnostik terakhir
$stmtS = $conn->prepare("SELECT * FROM diagnostic_sessions WHERE repair_id = ? ORDER BY id DESC LIMIT 1");
$stmtS->bind_param("i", $id);
$stmtS->execute();
$session = $stmtS->get_result()->fetch_assoc();

$sudahBayar = !empty($repair['payment_id']);
$bisaBayar  = ($repair['status'] === 'selesai') && !$sudahBayar;
$terkunci   = servis_terkunci($repair['status']);
$judul_halaman = 'Detail Tiket';
?>

<div class="page-header">
  <div>
    <div class="breadcrumb"><a href="index.php">Servis</a> / <strong>Tiket</strong></div>
    <h2>Tiket: <?= e($repair['ticket_no']) ?></h2>
  </div>
  <div style="display:flex; gap:10px; flex-wrap:wrap;">
    <?php if ($bisaBayar): ?>
      <a href="bayar.php?id=<?= $id ?>" class="btn btn-success">Terima Pembayaran</a>
    <?php endif; ?>
    <?php if ($sudahBayar): ?>
      <a href="nota.php?id=<?= $id ?>" target="_blank" class="btn btn-primary">Cetak Nota Servis</a>
    <?php endif; ?>
    <?php if (!$terkunci): ?>
      <a href="edit.php?id=<?= $id ?>" class="btn btn-warning">Edit Status</a>
    <?php endif; ?>
    <a href="index.php" class="btn btn-secondary">&larr; Kembali</a>
  </div>
</div>

<div class="split">
  <!-- Kiri: info servis -->
  <div>
    <div class="card">
      <div class="card-title" style="margin-bottom:8px;">Info Servis</div>
      <div class="summary-row"><span>Status</span><span class="badge <?= e(servis_badge_kelas($repair['status'])) ?>"><?= e(servis_label($repair['status'])) ?></span></div>
      <div class="summary-row"><span>Petugas</span><strong><?= e($repair['nama_teknisi'] ?? 'Belum ditugaskan') ?></strong></div>
      <div class="summary-row"><span>Tanggal masuk</span><strong><?= e(date('d/m/Y H:i', strtotime($repair['created_at']))) ?></strong></div>
      <div class="summary-row"><span>Estimasi biaya</span><strong><?= e(rupiah($repair['estimasi_biaya'])) ?></strong></div>
      <div class="summary-row"><span>Biaya akhir</span><strong><?= e(rupiah($repair['biaya_akhir'])) ?></strong></div>

      <div style="margin-top:16px;">
        <div class="muted" style="margin-bottom:6px;">Keluhan pelanggan</div>
        <div style="background:var(--surface-2); padding:12px; border-radius:12px;"><?= nl2br(e($repair['keluhan'])) ?></div>
      </div>
      <?php if (!empty($repair['catatan_teknisi'])): ?>
        <div style="margin-top:14px;">
          <div class="muted" style="margin-bottom:6px;">Catatan petugas</div>
          <div style="background:rgba(250,204,21,.14); padding:12px; border-radius:12px;"><?= nl2br(e($repair['catatan_teknisi'])) ?></div>
        </div>
      <?php endif; ?>
    </div>

    <!-- Diagnostik -->
    <div class="card">
      <div class="card-title" style="margin-bottom:12px;">Diagnostik Smartphone</div>
      <?php if ($session): ?>
        <?php $skor = (int)$session['health_score'];
              $warnaSkor = $skor >= 75 ? 'var(--ok)' : ($skor >= 50 ? 'var(--warn)' : '#fca5a5'); ?>
        <div style="margin-bottom:12px;">
          Skor Kesehatan:
          <strong style="font-size:24px; color:<?= $warnaSkor ?>;"><?= $skor ?>/100</strong>
          — Grade: <strong><?= e($session['grade']) ?></strong>
        </div>
        <div style="margin-bottom:10px;"><strong>Kesimpulan:</strong><br><?= nl2br(e($session['kesimpulan'])) ?></div>
        <div style="margin-bottom:16px;"><strong>Rekomendasi:</strong><br><?= nl2br(e($session['rekomendasi'])) ?></div>
        <a href="../diagnostics/report.php?id=<?= (int)$session['id'] ?>" target="_blank" class="btn btn-primary">Lihat Laporan Diagnostik</a>
        <?php if (!$terkunci): ?>
          <a href="../diagnostics/wizard.php?repair_id=<?= $id ?>" class="btn btn-warning">Ulangi Diagnostik</a>
        <?php endif; ?>
      <?php else: ?>
        <p style="margin-bottom:14px;">Belum ada sesi diagnostik untuk tiket ini.</p>
        <?php if (!$terkunci): ?>
          <a href="../diagnostics/wizard.php?repair_id=<?= $id ?>" class="btn btn-success">Mulai Diagnostik Sekarang</a>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Kanan: perangkat, pelanggan, pembayaran, garansi -->
  <div>
    <div class="card">
      <div class="card-title" style="margin-bottom:8px;">Data Perangkat</div>
      <div class="summary-row"><span>Brand</span><strong><?= e($repair['device_brand']) ?></strong></div>
      <div class="summary-row"><span>Model</span><strong><?= e($repair['device_model']) ?></strong></div>
      <div class="summary-row"><span>IMEI</span><strong><?= e($repair['imei'] ?: '-') ?></strong></div>
    </div>

    <div class="card">
      <div class="card-title" style="margin-bottom:8px;">Pelanggan</div>
      <div class="summary-row"><span>Nama</span><strong><?= e($repair['nama_pelanggan']) ?></strong></div>
      <div class="summary-row"><span>Telepon</span><strong><?= e($repair['telepon_pelanggan']) ?></strong></div>
      <div class="summary-row"><span>Email</span><strong><?= e($cust['email'] ?: '-') ?></strong></div>
      <div class="summary-row"><span>Alamat</span><strong><?= e($cust['alamat'] ?: '-') ?></strong></div>
    </div>

    <div class="card">
      <div class="card-title" style="margin-bottom:8px;">Pembayaran &amp; Garansi</div>
      <?php if ($sudahBayar): ?>
        <div class="summary-row"><span>No. Nota</span><strong><?= e($repair['nota_no']) ?></strong></div>
        <div class="summary-row"><span>Dibayar</span><strong><?= e(rupiah($repair['total_bayar'])) ?> · <?= e(label_metode($repair['metode_bayar'])) ?></strong></div>
        <div class="summary-row"><span>Tanggal bayar</span><strong><?= e(tgl_indo($repair['tgl_bayar'], true)) ?></strong></div>
        <?php if (!empty($repair['warranty_id'])):
              $aktif = $repair['tanggal_berakhir'] >= date('Y-m-d'); ?>
          <div class="summary-row"><span>Garansi</span><strong><?= e($repair['garansi_no']) ?> · <?= (int)$repair['lama_hari'] ?> hari</strong></div>
          <div class="summary-row"><span>Berlaku s/d</span>
            <span><?= e(tgl_indo($repair['tanggal_berakhir'])) ?> <span class="badge <?= $aktif ? 'badge-success' : 'badge-danger' ?>"><?= $aktif ? 'Aktif' : 'Kedaluwarsa' ?></span></span></div>
          <div class="summary-row"><span>Klaim</span><span class="badge"><?= e(label_klaim($repair['status_klaim'])) ?></span></div>
          <div style="margin-top:14px;"><a href="garansi_detail.php?id=<?= (int)$repair['warranty_id'] ?>" class="btn btn-secondary btn-sm">Kelola Garansi</a></div>
        <?php else: ?>
          <div class="summary-row"><span>Garansi</span><strong>Tanpa garansi</strong></div>
        <?php endif; ?>
      <?php elseif ($bisaBayar): ?>
        <p class="muted">Servis selesai. Terima pembayaran untuk mencetak nota dan mencatat garansi.</p>
      <?php else: ?>
        <p class="muted">Belum ada pembayaran. Pembayaran dapat diterima setelah status servis <strong>Selesai</strong>.</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>