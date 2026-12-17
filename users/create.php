<?php
require_once '../includes/header.php';
?>

<div class="page-header">
  <h2>Tambah Pengguna Baru</h2>
</div>

<div class="card" style="max-width: 600px;">
<form action="store.php" method="POST">
  <div class="form-group">
    <label>Nama Lengkap</label>
    <input type="text" name="nama" required class="form-control">
  </div>
  <div class="form-group">
    <label>Username (untuk login)</label>
    <input type="text" name="username" required class="form-control">
  </div>
  <div class="form-group">
    <label>Email</label>
    <input type="email" name="email" class="form-control">
  </div>
  <div class="form-group">
    <label>No. Telepon</label>
    <input type="text" name="telepon" class="form-control">
  </div>
  <div class="form-group">
    <label>Password</label>
    <input type="password" name="password" required minlength="6" class="form-control">
    <small style="color: var(--text-muted);">Minimal 6 karakter.</small>
  </div>
  <div class="form-group">
    <label>
      <input type="checkbox" name="is_active" value="1" checked>
      Aktifkan akun ini
    </label>
  </div>

  <button type="submit" class="btn btn-primary">Simpan Pengguna</button>
  <a href="index.php" class="btn btn-secondary">Batal</a>
</form>
</div>

<?php require_once '../includes/footer.php'; ?>
