<?php
require_once '../includes/header.php';
require_once '../config/database.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT p.*, s.nama AS nama_supplier, s.telepon, s.alamat, u.nama AS nama_user
    FROM purchases p
    JOIN suppliers s ON p.supplier_id = s.id
    JOIN users u ON p.user_id = u.id
    WHERE p.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$purchase = $stmt->get_result()->fetch_assoc();

if (!$purchase) {
    echo "<script>alert('Pembelian tidak ditemukan!'); window.location='index.php';</script>";
    exit;
}

$stmtItem = $conn->prepare("SELECT * FROM purchase_items WHERE purchase_id = ? ORDER BY id ASC");
$stmtItem->bind_param("i", $id);
$stmtItem->execute();
$items = $stmtItem->get_result();

$judul_halaman = 'Detail Pembelian';
?>

<div class="page-header">
  <div>
    <div class="breadcrumb"><a href="index.php">Pembelian</a> / <strong>Detail</strong></div>
    <h2>Detail Pembelian: <?= e($purchase['purchase_no']) ?></h2>
  </div>
  <a href="index.php" class="btn btn-primary">&larr; Kembali</a>
</div>

<div class="info-bar">
  <div><div class="k">Tanggal</div><div class="v"><?= e(date('d/m/Y H:i', strtotime($purchase['created_at']))) ?></div></div>
  <div><div class="k">Supplier</div><div class="v"><?= e($purchase['nama_supplier']) ?></div></div>
  <div><div class="k">Telepon Supplier</div><div class="v"><?= e($purchase['telepon']) ?></div></div>
  <div><div class="k">Dicatat Oleh</div><div class="v"><?= e($purchase['nama_user']) ?></div></div>
</div>

<?php if (!empty($purchase['catatan'])): ?>
  <div class="card" style="padding:16px 22px;">
    <div class="k muted" style="font-size:13px;">Catatan</div>
    <div><?= nl2br(e($purchase['catatan'])) ?></div>
  </div>
<?php endif; ?>

<div class="table-wrap">
<table class="table">
  <thead>
    <tr>
      <th>No</th>
      <th>Nama Produk</th>
      <th>Harga Beli</th>
      <th>Qty</th>
      <th>Subtotal</th>
    </tr>
  </thead>
  <tbody>
    <?php $no = 1; $jumlahSubtotal = 0.0; while ($item = $items->fetch_assoc()): $jumlahSubtotal += (float)$item['subtotal']; ?>
      <tr>
        <td><?= $no++ ?></td>
        <td><?= e($item['nama_produk']) ?></td>
        <td><?= e(rupiah($item['harga_beli'])) ?></td>
        <td><?= (int)$item['qty'] ?></td>
        <td><?= e(rupiah($item['subtotal'])) ?></td>
      </tr>
    <?php endwhile; ?>
  </tbody>
  <tfoot>
    <tr>
      <td colspan="4" class="text-right" style="font-weight:600;">Total</td>
      <td style="font-size:18px; font-weight:700;"><?= e(rupiah($purchase['total'])) ?></td>
    </tr>
  </tfoot>
</table>
</div>

<?php require_once '../includes/footer.php'; ?>
