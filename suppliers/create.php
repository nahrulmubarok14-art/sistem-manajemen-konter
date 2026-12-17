<?php
require_once '../includes/header.php';
?>

<div class="page-header">
  <h2>Tambah Supplier Baru</h2>
</div>

<div class="card" style="max-width: 600px;">
<form action="store.php" method="POST">
  <div class="form-group">
    <label>Nama Supplier / Perusahaan</label>
    <input type="text" name="nama" required class="form-control">
  </div>
  <div class="form-group">
    <label>Kontak Person</label>
    <input type="text" name="kontak_person" class="form-control">
  </div>
  <div class="form-group">
    <label>No. Telepon</label>
    <input type="text" name="telepon" required class="form-control">
  </div>
  <div class="form-group">
    <label>Email</label>
    <input type="email" name="email" class="form-control">
  </div>
  <div class="form-group">
    <label>Alamat</label>
    <textarea name="alamat" rows="3" class="form-control"></textarea>
  </div>

  <button type="submit" class="btn btn-primary">Simpan Supplier</button>
  <a href="index.php" class="btn btn-secondary">Batal</a>
</form>
</div>

<?php require_once '../includes/footer.php'; ?>