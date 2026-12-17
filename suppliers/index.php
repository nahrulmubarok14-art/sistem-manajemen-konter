<?php
require_once '../includes/header.php';
require_once '../config/database.php';

$judul_halaman = 'Manajemen Supplier';
$q = trim($_GET['q'] ?? '');

if ($q !== '') {
    $stmt = $conn->prepare("SELECT * FROM suppliers WHERE nama LIKE ? OR kontak_person LIKE ? OR telepon LIKE ? OR email LIKE ? ORDER BY id DESC");
    $like = '%' . $q . '%';
    $stmt->bind_param("ssss", $like, $like, $like, $like);
} else {
    $stmt = $conn->prepare("SELECT * FROM suppliers ORDER BY id DESC");
}
$stmt->execute();
$result = $stmt->get_result();
$jumlah = $result->num_rows;
?>

<div class="page-header">
  <div>
    <h2>Manajemen Supplier</h2>
    <div class="page-sub">Pemasok barang untuk pembelian stok</div>
  </div>
  <a href="create.php" class="btn btn-primary">+ Tambah Supplier</a>
</div>

<form method="GET" class="toolbar">
  <div class="search-box">
    <?= ikon('search', 16) ?>
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama, kontak, telepon, atau email">
  </div>
  <button type="submit" class="btn btn-secondary">Cari</button>
  <?php if ($q !== ''): ?><a href="index.php" class="btn btn-secondary">Reset</a><?php endif; ?>
  <span class="count">Menampilkan <?= $jumlah ?> supplier</span>
</form>

<div class="table-wrap">
<table class="table">
  <thead>
    <tr><th>No</th><th>Nama Supplier</th><th>Kontak Person</th><th>Telepon</th><th>Email</th><th>Aksi</th></tr>
  </thead>
  <tbody>
    <?php if ($jumlah > 0): $no = 1; while ($s = $result->fetch_assoc()): ?>
      <tr>
        <td><?= $no++ ?></td>
        <td><?= e($s['nama']) ?></td>
        <td><?= e($s['kontak_person'] ?? '-') ?></td>
        <td><?= e($s['telepon']) ?></td>
        <td><?= e($s['email'] ?? '-') ?></td>
        <td style="white-space:nowrap;">
          <a href="edit.php?id=<?= (int)$s['id'] ?>" class="btn btn-pill">Edit</a>
          <a href="delete.php?id=<?= (int)$s['id'] ?>" onclick="return confirm('Yakin hapus supplier ini?');" class="btn btn-pill">Hapus</a>
        </td>
      </tr>
    <?php endwhile; else: ?>
      <tr><td colspan="6" class="empty">Belum ada data supplier<?= $q !== '' ? ' yang cocok dengan pencarian' : '' ?>.</td></tr>
    <?php endif; ?>
  </tbody>
</table>
</div>

<?php require_once '../includes/footer.php'; ?>