<?php
require_once '../includes/header.php';
require_once '../config/database.php';
require_once '../includes/servis.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM repairs WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$repair = $stmt->get_result()->fetch_assoc();

if (!$repair) {
    echo "<script>alert('Tiket tidak ditemukan!'); window.location='index.php';</script>";
    exit;
}
if (servis_terkunci($repair['status'])) {
    echo "<script>alert('Tiket berstatus " . e(servis_label($repair['status'])) . " sudah ditutup dan tidak bisa diubah.'); window.location='detail.php?id={$id}';</script>";
    exit;
}

// Semua petugas aktif boleh menangani servis (sekaligus petugas yang sudah tercatat, walau kini nonaktif)
$tid = (int)($repair['technician_id'] ?? 0);
$stmtT = $conn->prepare("SELECT id, nama FROM users WHERE is_active = 1 OR id = ? ORDER BY nama ASC");
$stmtT->bind_param("i", $tid);
$stmtT->execute();
$teknisi = $stmtT->get_result();

// Pilihan status: status sekarang + status berikutnya yang diizinkan
$statuses = array_merge([$repair['status']], servis_transisi()[$repair['status']] ?? []);
$judul_halaman = 'Edit Tiket';
?>

<div class="page-header">
  <div>
    <div class="breadcrumb"><a href="index.php">Servis</a> / <a href="detail.php?id=<?= $id ?>"><?= e($repair['ticket_no']) ?></a> / <strong>Edit</strong></div>
    <h2>Edit Tiket: <?= e($repair['ticket_no']) ?></h2>
  </div>
</div>

<div class="card" style="max-width: 640px;">
<form action="update.php" method="POST">
  <input type="hidden" name="id" value="<?= (int)$repair['id'] ?>">

  <div class="form-group">
    <label>Status</label>
    <select name="status" required class="form-control">
      <?php foreach ($statuses as $s): ?>
        <option value="<?= e($s) ?>" <?= $repair['status'] === $s ? 'selected' : '' ?>><?= e(servis_label($s)) ?></option>
      <?php endforeach; ?>
    </select>
    <small>Status "Diambil" terisi otomatis saat pembayaran diterima (tombol Terima Pembayaran di halaman tiket).</small>
  </div>

  <div class="form-group">
    <label>Petugas yang Menangani</label>
    <select name="technician_id" class="form-control">
      <option value="">-- Belum Ditugaskan --</option>
      <?php while ($t = $teknisi->fetch_assoc()): ?>
        <option value="<?= (int)$t['id'] ?>" <?= (int)$repair['technician_id'] === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['nama']) ?></option>
      <?php endwhile; ?>
    </select>
  </div>

  <div class="form-grid">
    <div class="form-group">
      <label>Estimasi Biaya (Rp)</label>
      <input type="number" name="estimasi_biaya" value="<?= (int)$repair['estimasi_biaya'] ?>" min="0" class="form-control">
    </div>
    <div class="form-group">
      <label>Biaya Akhir (Rp)</label>
      <input type="number" name="biaya_akhir" value="<?= (int)$repair['biaya_akhir'] ?>" min="0" class="form-control">
    </div>
  </div>

  <div class="form-group">
    <label>Catatan Petugas</label>
    <textarea name="catatan_teknisi" rows="4" class="form-control"><?= e($repair['catatan_teknisi'] ?? '') ?></textarea>
  </div>

  <div class="form-actions">
    <button type="submit" class="btn btn-primary">Update Tiket</button>
    <a href="detail.php?id=<?= (int)$repair['id'] ?>" class="btn btn-secondary">Batal</a>
  </div>
</form>
</div>

<?php require_once '../includes/footer.php'; ?>