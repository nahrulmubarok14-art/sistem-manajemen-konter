<?php
require_once '../includes/header.php';
require_once '../config/database.php';

$customers = $conn->query("SELECT id, nama, telepon FROM customers ORDER BY nama ASC");
?>

<div class="page-header">
  <h2>Tiket Servis Baru</h2>
</div>

<div class="card" style="max-width: 700px;">
<form action="store.php" method="POST">

  <h3 style="margin-bottom:15px; color: var(--text);">Data Pelanggan</h3>
  <div class="form-group">
    <label>Pelanggan</label>
    <select name="customer_id" required class="form-control">
      <option value="">-- Pilih Pelanggan --</option>
      <?php while($c = $customers->fetch_assoc()): ?>
        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nama']) ?> (<?= htmlspecialchars($c['telepon']) ?>)</option>
      <?php endwhile; ?>
    </select>
    <small style="color: var(--text-muted);">Jika pelanggan belum terdaftar, <a href="../customers/create.php" target="_blank">tambah dulu di sini</a>.</small>
  </div>

  <h3 style="margin: 20px 0 15px; color: var(--text);">Data Perangkat</h3>
  <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
    <div class="form-group">
      <label>Brand / Merek</label>
      <input type="text" name="device_brand" required class="form-control" placeholder="cth: Samsung">
    </div>
    <div class="form-group">
      <label>Model</label>
      <input type="text" name="device_model" required class="form-control" placeholder="cth: Galaxy A54">
    </div>
  </div>
  <div class="form-group">
    <label>IMEI / Serial Number (Opsional)</label>
    <input type="text" name="imei" class="form-control">
  </div>

  <h3 style="margin: 20px 0 15px; color: var(--text);">Keluhan Pelanggan</h3>
  <div class="form-group">
    <textarea name="keluhan" rows="4" required class="form-control" placeholder="cth: HP sering restart sendiri, kamera belakang tidak bisa dibuka..."></textarea>
  </div>

  <button type="submit" class="btn btn-primary">Simpan Tiket</button>
  <a href="index.php" class="btn btn-secondary">Batal</a>
</form>
</div>

<?php require_once '../includes/footer.php'; ?>
