<?php
require_once '../includes/header.php';
require_once '../config/database.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    echo "<script>alert('User tidak ditemukan!'); window.location='index.php';</script>";
    exit;
}
?>

<div class="page-header">
  <h2>Edit Pengguna: <?= htmlspecialchars($user['nama']) ?></h2>
</div>

<div class="card" style="max-width: 600px;">
<form action="update.php" method="POST">
  <input type="hidden" name="id" value="<?= (int)$user['id'] ?>">

  <div class="form-group">
    <label>Nama Lengkap</label>
    <input type="text" name="nama" value="<?= htmlspecialchars($user['nama']) ?>" required class="form-control">
  </div>
  <div class="form-group">
    <label>Username</label>
    <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required class="form-control">
  </div>
  <div class="form-group">
    <label>Email</label>
    <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" class="form-control">
  </div>
  <div class="form-group">
    <label>No. Telepon</label>
    <input type="text" name="telepon" value="<?= htmlspecialchars($user['telepon'] ?? '') ?>" class="form-control">
  </div>
  <div class="form-group">
    <label>Password Baru (Biarkan kosong jika tidak diubah)</label>
    <input type="password" name="password" minlength="6" class="form-control">
  </div>
  <div class="form-group">
    <label>
      <input type="checkbox" name="is_active" value="1" <?= $user['is_active']?'checked':'' ?>>
      Akun Aktif
    </label>
  </div>

  <button type="submit" class="btn btn-primary">Update Pengguna</button>
  <a href="index.php" class="btn btn-secondary">Batal</a>
</form>
</div>

<?php require_once '../includes/footer.php'; ?>
