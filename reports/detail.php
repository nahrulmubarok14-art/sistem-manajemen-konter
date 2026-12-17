<?php
require_once '../includes/header.php';
require_once '../config/database.php';

$id = $_GET['id'] ?? 0;

// Ambil data transaksi
$stmt = $conn->prepare("
    SELECT s.*, c.nama AS nama_pelanggan, c.telepon, u.nama AS nama_kasir
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.id
    LEFT JOIN users u ON s.user_id = u.id
    WHERE s.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$sale = $stmt->get_result()->fetch_assoc();

if (!$sale) {
    echo "<script>alert('Transaksi tidak ditemukan!'); window.location='penjualan.php';</script>";
    exit;
}

// Ambil item
$stmtItem = $conn->prepare("SELECT * FROM sale_items WHERE sale_id = ?");
$stmtItem->bind_param("i", $id);
$stmtItem->execute();
$items = $stmtItem->get_result();
?>

<h2>Detail Transaksi: <?= htmlspecialchars($sale['invoice_no']) ?></h2>
<a href="penjualan.php" style="display:inline-block; margin-bottom: 15px;">&larr; Kembali ke Laporan</a>

<div style="background: var(--glass); padding: 20px; border-radius: 8px;">
  <table style="width: 100%; margin-bottom: 20px;">
    <tr>
      <td style="padding: 5px;"><strong>Tanggal</strong></td>
      <td style="padding: 5px;">: <?= date('d/m/Y H:i', strtotime($sale['created_at'])) ?></td>
    </tr>
    <tr>
      <td style="padding: 5px;"><strong>Pelanggan</strong></td>
      <td style="padding: 5px;">: <?= htmlspecialchars($sale['nama_pelanggan'] ?? 'Umum') ?> (<?= htmlspecialchars($sale['telepon'] ?? '-') ?>)</td>
    </tr>
    <tr>
      <td style="padding: 5px;"><strong>Kasir</strong></td>
      <td style="padding: 5px;">: <?= htmlspecialchars($sale['nama_kasir']) ?></td>
    </tr>
  </table>

  <table border="1" cellpadding="10" cellspacing="0" style="width: 100%; border-collapse: collapse;">
    <thead style="background: var(--surface-2);">
      <tr>
        <th>No</th>
        <th>Nama Produk</th>
        <th>Harga</th>
        <th>Qty</th>
        <th>Subtotal</th>
      </tr>
    </thead>
    <tbody>
      <?php $no = 1; while($item = $items->fetch_assoc()): ?>
        <tr>
          <td><?= $no++ ?></td>
          <td><?= htmlspecialchars($item['nama_produk']) ?></td>
          <td>Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
          <td><?= $item['qty'] ?></td>
          <td>Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
    <tfoot style="background: var(--surface-2); font-weight: bold;">
      <tr><td colspan="4" style="text-align: right;">Total:</td><td>Rp <?= number_format($sale['total'], 0, ',', '.') ?></td></tr>
      <tr><td colspan="4" style="text-align: right;">Bayar:</td><td>Rp <?= number_format($sale['bayar'], 0, ',', '.') ?></td></tr>
      <tr><td colspan="4" style="text-align: right;">Kembalian:</td><td>Rp <?= number_format($sale['kembalian'], 0, ',', '.') ?></td></tr>
    </tfoot>
  </table>
</div>

<?php require_once '../includes/footer.php'; ?>