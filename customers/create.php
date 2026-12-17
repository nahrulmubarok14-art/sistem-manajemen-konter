<?php require_once '../includes/header.php'; ?>

<div class="page-header">
  <h2>Tambah Pelanggan Baru</h2>
</div>

<div class="card" style="max-width: 600px;">
<form action="store.php" method="POST">
  <div class="form-group">
    <label>Nama Lengkap</label>
    <input type="text" name="nama" required class="form-control">
  </div>
  <div class="form-group">
    <label>No. Telepon / WhatsApp</label>
    <input type="text" name="telepon" required class="form-control">
  </div>
  <div class="form-group">
    <label>Email (Opsional)</label>
    <input type="email" name="email" class="form-control">
  </div>
  <div class="form-group">
    <label>Alamat (Opsional)</label>
    <textarea name="alamat" rows="3" class="form-control"></textarea>
  </div>

  <button type="submit" class="btn btn-primary">Simpan Pelanggan</button>
  <a href="index.php" class="btn btn-secondary">Batal</a>
</form>
</div>

<?php require_once '../includes/footer.php'; ?>
