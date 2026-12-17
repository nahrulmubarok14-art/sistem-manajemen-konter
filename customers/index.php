<?php
require_once '../includes/header.php';
require_once '../config/database.php';

$judul_halaman = 'Manajemen Pelanggan';
$q = trim($_GET['q'] ?? '');

if ($q !== '') {
    $stmt = $conn->prepare("SELECT * FROM customers WHERE nama LIKE ? OR telepon LIKE ? OR email LIKE ? ORDER BY id DESC");
    $like = '%' . $q . '%';
    $stmt->bind_param("sss", $like, $like, $like);
} else {
    $stmt = $conn->prepare("SELECT * FROM customers ORDER BY id DESC");
}
$stmt->execute();
$result = $stmt->get_result();
$jumlah = $result->num_rows;
?>

<div class="page-header">
  <div>
    <h2>Manajemen Pelanggan</h2>
    <div class="page-sub">Data pelanggan untuk transaksi penjualan dan servis</div>
  </div>
  <a href="create.php" class="btn btn-primary">+ Tambah Pelanggan</a>
</div>

<form method="GET" class="toolbar">
  <div class="search-box">
    <?= ikon('search', 16) ?>
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama, telepon, atau email">
  </div>
  <button type="submit" class="btn btn-secondary">Cari</button>
  <?php if ($q !== ''): ?><a href="index.php" class="btn btn-secondary">Reset</a><?php endif; ?>
  <span class="count">Menampilkan <?= $jumlah ?> pelanggan</span>
</form>

<div class="table-wrap">
<table class="table">
  <thead>
    <tr><th>No</th><th>Nama Pelanggan</th><th>No. Telepon</th><th>Email</th><th>Aksi</th></tr>
  </thead>
  <tbody>
    <?php if ($jumlah > 0): $no = 1; while ($row = $result->fetch_assoc()): ?>
      <tr>
        <td><?= $no++ ?></td>
        <td><?= e($row['nama']) ?></td>
        <td><?= e($row['telepon']) ?></td>
        <td><?= e($row['email'] ?? '-') ?></td>
        <td style="white-space:nowrap;">
          <a href="edit.php?id=<?= (int)$row['id'] ?>" class="btn btn-pill">Edit</a>
          <a href="delete.php?id=<?= (int)$row['id'] ?>" onclick="return confirm('Yakin ingin menghapus pelanggan ini?');" class="btn btn-pill">Hapus</a>
        </td>
      </tr>
    <?php endwhile; else: ?>
      <tr><td colspan="5" class="empty">Belum ada data pelanggan<?= $q !== '' ? ' yang cocok dengan pencarian' : '' ?>.</td></tr>
    <?php endif; ?>
  </tbody>
</table>
</div>

<?php require_once '../includes/footer.php'; ?>