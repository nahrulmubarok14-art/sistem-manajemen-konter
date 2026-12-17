<?php
require_once '../includes/header.php';
require_once '../config/database.php';

$id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$pesan = $_GET['pesan'] ?? '';
?>

<div class="page-header">
  <h2>Profil Saya</h2>
</div>

<?php if ($pesan === 'sukses'): ?>
  <div style="background: rgba(74,222,128,.14); padding:12px; border-radius:6px; color: var(--ok); margin-bottom:15px;">
    ✅ Password berhasil diubah.
  </div>
<?php elseif ($pesan === 'gagal'): ?>
  <div style="background: rgba(248,113,113,.16); padding:12px; border-radius:6px; color: var(--bad); margin-bottom:15px;">
    ❌ Password lama salah atau password baru tidak cocok.
  </div>
<?php endif; ?>

<div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px;">
  <!-- Info Akun -->
  <div class="card">
    <h3>Informasi Akun</h3>
    <table style="width:100%;">
      <tr><td style="padding:6px; width:120px;"><strong>Nama</strong></td><td>: <?= htmlspecialchars($user['nama']) ?></td></tr>
      <tr><td style="padding:6px;"><strong>Username</strong></td><td>: <?= htmlspecialchars($user['username']) ?></td></tr>
      <tr><td style="padding:6px;"><strong>Email</strong></td><td>: <?= htmlspecialchars($user['email'] ?? '-') ?></td></tr>
      <tr><td style="padding:6px;"><strong>Telepon</strong></td><td>: <?= htmlspecialchars($user['telepon'] ?? '-') ?></td></tr>
      <tr><td style="padding:6px;"><strong>Jabatan</strong></td><td>: Petugas Toko</td></tr>
    </table>
  </div>

  <!-- Ganti Password -->
  <div class="card">
    <h3>Ganti Password</h3>
    <form action="ganti_password.php" method="POST">
      <div class="form-group">
        <label>Password Lama</label>
        <input type="password" name="password_lama" required class="form-control">
      </div>
      <div class="form-group">
        <label>Password Baru</label>
        <input type="password" name="password_baru" required minlength="6" class="form-control">
      </div>
      <div class="form-group">
        <label>Konfirmasi Password Baru</label>
        <input type="password" name="password_konfirm" required minlength="6" class="form-control">
      </div>
      <button type="submit" class="btn btn-primary">Simpan Password Baru</button>
    </form>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>