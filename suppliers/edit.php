<?php
require_once '../includes/header.php';
require_once '../config/database.php';

$id = $_GET['id'] ?? 0;
$stmt = $conn->prepare("SELECT * FROM suppliers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$supplier = $stmt->get_result()->fetch_assoc();

if (!$supplier) {
    echo "<script>alert('Supplier tidak ditemukan!'); window.location='index.php';</script>";
    exit;
}
?>

<div class="page-header">
  <h2>Edit Supplier</h2>
</div>

<div class="card" style="max-width: 600px;">
<form action="update.php" method="POST">
  <input type="hidden" name="id" value="<?= $supplier['id'] ?>">

  <div class="form-group">
    <label>Nama Supplier</label>
    <input type="text" name="nama" value="<?= htmlspecialchars($supplier['nama']) ?>" required class="form-control">
  </div>
  <div class="form-group">
    <label>Kontak Person</label>
    <input type="text" name="kontak_person" value="<?= htmlspecialchars($supplier['kontak_person'] ?? '') ?>" class="form-control">
  </div>
  <div class="form-group">
    <label>No. Telepon</label>
    <input type="text" name="telepon" value="<?= htmlspecialchars($supplier['telepon']) ?>" required class="form-control">
  </div>
  <div class="form-group">
    <label>Email</label>
    <input type="email" name="email" value="<?= htmlspecialchars($supplier['email'] ?? '') ?>" class="form-control">
  </div>
  <div class="form-group">
    <label>Alamat</label>
    <textarea name="alamat" rows="3" class="form-control"><?= htmlspecialchars($supplier['alamat'] ?? '') ?></textarea>
  </div>

  <button type="submit" class="btn btn-primary">Update Supplier</button>
  <a href="index.php" class="btn btn-secondary">Batal</a>
</form>
</div>

<?php require_once '../includes/footer.php'; ?>