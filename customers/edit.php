<?php
require_once '../includes/header.php';
require_once '../config/database.php';

$id = $_GET['id'] ?? 0;
$stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();

if (!$customer) {
    echo "<script>alert('Pelanggan tidak ditemukan!'); window.location='index.php';</script>";
    exit;
}
?>

<div class="page-header">
  <h2>Edit Pelanggan: <?= htmlspecialchars($customer['nama']) ?></h2>
</div>

<div class="card" style="max-width: 600px;">
<form action="update.php" method="POST">
  <input type="hidden" name="id" value="<?= $customer['id'] ?>">

  <div class="form-group">
    <label>Nama Lengkap</label>
    <input type="text" name="nama" value="<?= htmlspecialchars($customer['nama']) ?>" required class="form-control">
  </div>
  <div class="form-group">
    <label>No. Telepon / WhatsApp</label>
    <input type="text" name="telepon" value="<?= htmlspecialchars($customer['telepon']) ?>" required class="form-control">
  </div>
  <div class="form-group">
    <label>Email (Opsional)</label>
    <input type="email" name="email" value="<?= htmlspecialchars($customer['email'] ?? '') ?>" class="form-control">
  </div>
  <div class="form-group">
    <label>Alamat (Opsional)</label>
    <textarea name="alamat" rows="3" class="form-control"><?= htmlspecialchars($customer['alamat'] ?? '') ?></textarea>
  </div>

  <button type="submit" class="btn btn-primary">Update Pelanggan</button>
  <a href="index.php" class="btn btn-secondary">Batal</a>
</form>
</div>

<?php require_once '../includes/footer.php'; ?>
