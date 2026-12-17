<?php
require_once '../includes/header.php';
require_once '../config/database.php';
require_once '../includes/keuangan.php';

$id = (int)($_GET['id'] ?? 0);
$bulanKembali = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulanKembali)) $bulanKembali = date('Y-m');

$data = ['tanggal' => date('Y-m-d'), 'kategori' => 'operasional', 'keterangan' => '', 'jumlah' => ''];
if ($id > 0) {
    $st = $conn->prepare("SELECT * FROM expenses WHERE id = ?");
    $st->bind_param("i", $id);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    if (!$row) {
        echo "<script>alert('Catatan tidak ditemukan!'); window.location='index.php';</script>";
        exit;
    }
    $data = $row;
}
$judul_halaman = $id > 0 ? 'Edit Pengeluaran' : 'Catat Pengeluaran';
?>

<div class="page-header">
  <div>
    <div class="breadcrumb"><a href="index.php?bulan=<?= e($bulanKembali) ?>">Pengeluaran</a> / <strong><?= $id > 0 ? 'Edit' : 'Baru' ?></strong></div>
    <h2><?= $id > 0 ? 'Edit Pengeluaran' : 'Catat Pengeluaran' ?></h2>
    <div class="page-sub">Catat biaya operasional agar rekap keuangan akurat.</div>
  </div>
</div>

<div class="card" style="max-width:640px;">
<form action="simpan.php" method="POST">
  <input type="hidden" name="id" value="<?= $id ?>">
  <div class="form-grid">
    <div class="form-group">
      <label>Tanggal</label>
      <input type="date" name="tanggal" class="form-control" required value="<?= e($data['tanggal']) ?>">
    </div>
    <div class="form-group">
      <label>Kategori</label>
      <select name="kategori" class="form-control">
        <?php foreach (kategori_pengeluaran() as $k => $lbl): ?>
          <option value="<?= e($k) ?>" <?= $data['kategori'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group span-2">
      <label>Keterangan</label>
      <input type="text" name="keterangan" class="form-control" required maxlength="255" value="<?= e($data['keterangan']) ?>" placeholder="contoh: Bayar listrik bulan Oktober">
    </div>
    <div class="form-group">
      <label>Jumlah (Rp)</label>
      <input type="number" name="jumlah" class="form-control" required min="1" step="1" value="<?= $data['jumlah'] === '' ? '' : (int)$data['jumlah'] ?>" placeholder="150000">
    </div>
  </div>

  <div class="form-actions">
    <button type="submit" class="btn btn-primary">Simpan</button>
    <a href="index.php?bulan=<?= e($bulanKembali) ?>" class="btn btn-secondary">Batal</a>
  </div>
</form>
</div>

<?php require_once '../includes/footer.php'; ?>