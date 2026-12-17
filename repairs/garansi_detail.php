<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/servis.php';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$st = $conn->prepare("
    SELECT w.*, r.id AS repair_id, r.ticket_no, r.device_brand, r.device_model, r.imei,
           c.nama AS nama_pelanggan, c.telepon, p.nota_no
    FROM service_warranties w
    JOIN repairs r ON r.id = w.repair_id
    JOIN customers c ON c.id = r.customer_id
    LEFT JOIN service_payments p ON p.repair_id = r.id
    WHERE w.id = ?
");
$st->bind_param("i", $id);
$st->execute();
$w = $st->get_result()->fetch_assoc();

if (!$w) {
    echo "<script>alert('Garansi tidak ditemukan!'); window.location='garansi.php';</script>";
    exit;
}

$galat = '';
$daftarKlaim = ['belum_diklaim', 'diproses', 'disetujui', 'ditolak', 'selesai'];

// ---- Simpan pembaruan klaim ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status  = $_POST['status_klaim'] ?? '';
    $tglRaw  = trim($_POST['tanggal_klaim'] ?? '');
    $catatan = trim($_POST['catatan_klaim'] ?? '');

    $tgl = null;
    if ($status !== 'belum_diklaim') {
        $dt = DateTime::createFromFormat('Y-m-d', $tglRaw);
        $tgl = ($dt && $dt->format('Y-m-d') === $tglRaw) ? $tglRaw : null;
    }

    if (!in_array($status, $daftarKlaim, true)) {
        $galat = 'Status klaim tidak valid.';
    } elseif ($status !== 'belum_diklaim' && $tgl === null) {
        $galat = 'Tanggal klaim wajib diisi.';
    } elseif (in_array($status, ['diproses', 'disetujui', 'selesai'], true)
              && ($tgl < $w['tanggal_mulai'] || $tgl > $w['tanggal_berakhir'])) {
        $galat = 'Tanggal klaim berada di luar masa garansi (' . tgl_indo($w['tanggal_mulai']) . ' – ' . tgl_indo($w['tanggal_berakhir']) . '). Pilih status "Ditolak" bila klaim tidak dapat diterima.';
    } else {
        if ($status === 'belum_diklaim') $catatan = '';
        $up = $conn->prepare("UPDATE service_warranties SET status_klaim = ?, tanggal_klaim = ?, catatan_klaim = ? WHERE id = ?");
        $up->bind_param("sssi", $status, $tgl, $catatan, $id);
        $up->execute();
        header("Location: garansi_detail.php?id={$id}&ok=1");
        exit;
    }
    // tampilkan kembali isian yang salah
    $w['status_klaim']  = $status;
    $w['tanggal_klaim'] = $tglRaw;
    $w['catatan_klaim'] = $catatan;
}
require_once '../includes/header.php';

$hariIni = date('Y-m-d');
$hariIni = date('Y-m-d');
$aktif = $w['tanggal_berakhir'] >= $hariIni;
$sisaHari = (int)floor((strtotime($w['tanggal_berakhir']) - strtotime($hariIni)) / 86400);
$judul_halaman = 'Detail Garansi';
?>

<div class="page-header">
  <div>
    <div class="breadcrumb"><a href="garansi.php">Garansi</a> / <strong>Detail</strong></div>
    <h2>Garansi: <?= e($w['garansi_no']) ?></h2>
  </div>
  <div style="display:flex; gap:10px;">
    <a href="nota.php?id=<?= (int)$w['repair_id'] ?>" target="_blank" class="btn btn-primary">Cetak Nota Servis</a>
    <a href="detail.php?id=<?= (int)$w['repair_id'] ?>" class="btn btn-secondary">Lihat Tiket</a>
  </div>
</div>

<?php if (isset($_GET['ok'])): ?>
  <div class="card" style="padding:12px 18px; border-color:rgba(74,222,128,.4);">Status klaim berhasil disimpan.</div>
<?php endif; ?>

<div class="split">
  <div class="card">
    <div class="card-title" style="margin-bottom:8px;">Data Garansi</div>
    <div class="summary-row"><span>No. Nota</span><strong><?= e($w['nota_no'] ?? '-') ?></strong></div>
    <div class="summary-row"><span>No. Tiket</span><strong><?= e($w['ticket_no']) ?></strong></div>
    <div class="summary-row"><span>Pelanggan</span><strong><?= e($w['nama_pelanggan']) ?> (<?= e($w['telepon']) ?>)</strong></div>
    <div class="summary-row"><span>Perangkat</span><strong><?= e(trim($w['device_brand'] . ' ' . $w['device_model'])) ?></strong></div>
    <div class="summary-row"><span>Lama garansi</span><strong><?= (int)$w['lama_hari'] ?> hari</strong></div>
    <div class="summary-row"><span>Tanggal mulai</span><strong><?= e(tgl_indo($w['tanggal_mulai'])) ?></strong></div>
    <div class="summary-row"><span>Tanggal berakhir</span><strong><?= e(tgl_indo($w['tanggal_berakhir'])) ?></strong></div>
    <div class="summary-row"><span>Masa garansi</span>
      <span class="badge <?= $aktif ? 'badge-success' : 'badge-danger' ?>"><?= $aktif ? 'Aktif · sisa ' . $sisaHari . ' hari' : 'Kedaluwarsa' ?></span>
    </div>
    <div style="margin-top:16px;">
      <div class="muted" style="margin-bottom:6px;">Syarat &amp; ketentuan</div>
      <div style="background:var(--surface-2); padding:12px; border-radius:12px;"><?= nl2br(e($w['syarat'] ?? '-')) ?></div>
    </div>
  </div>

  <div class="card">
    <div class="card-title" style="margin-bottom:14px;">Status Klaim</div>
    <?php if ($galat !== ''): ?>
      <div class="error" style="color:var(--bad); background:rgba(248,113,113,.15); border:1px solid rgba(248,113,113,.3); border-radius:12px; padding:10px 12px; margin-bottom:14px;"><?= e($galat) ?></div>
    <?php endif; ?>
    <form method="POST">
      <input type="hidden" name="id" value="<?= (int)$w['id'] ?>">
      <div class="form-group">
        <label>Status</label>
        <select name="status_klaim" class="form-control">
          <?php foreach ($daftarKlaim as $k): ?>
            <option value="<?= e($k) ?>" <?= $w['status_klaim'] === $k ? 'selected' : '' ?>><?= e(label_klaim($k)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Tanggal Klaim</label>
        <input type="date" name="tanggal_klaim" class="form-control" value="<?= e($w['tanggal_klaim'] ?: $hariIni) ?>">
      </div>
      <div class="form-group">
        <label>Catatan Klaim</label>
        <textarea name="catatan_klaim" rows="4" class="form-control" placeholder="Keluhan klaim, tindakan, atau alasan penolakan"><?= e($w['catatan_klaim'] ?? '') ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary">Simpan Status Klaim</button>
    </form>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>