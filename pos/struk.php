<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

$id = $_GET['id'] ?? 0;

$stmt = $conn->prepare("SELECT s.*, c.nama AS nama_pelanggan, u.nama AS nama_kasir 
                        FROM sales s 
                        LEFT JOIN customers c ON s.customer_id = c.id 
                        LEFT JOIN users u ON s.user_id = u.id 
                        WHERE s.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$sale = $stmt->get_result()->fetch_assoc();

if (!$sale) {
    die('Transaksi tidak ditemukan.');
}

$stmtItems = $conn->prepare("SELECT * FROM sale_items WHERE sale_id = ?");
$stmtItems->bind_param("i", $id);
$stmtItems->execute();
$items = $stmtItems->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Struk <?= htmlspecialchars($sale['invoice_no']) ?></title>
  <style>
    body { font-family: 'Courier New', monospace; max-width: 380px; margin: 20px auto; color: #000; }
    table { width: 100%; border-collapse: collapse; }
    td { padding: 3px 0; vertical-align: top; }
    .right { text-align: right; }
    .center { text-align: center; }
    hr { border: 0; border-top: 1px dashed #000; margin: 8px 0; }
    .no-print { text-align: center; margin-top: 25px; }
    .no-print a, .no-print button {
      padding: 10px 15px; margin: 5px; text-decoration: none;
      background: #2563eb; color: white; border: 0; border-radius: 5px; cursor: pointer;
    }
    @media print { .no-print { display: none; } }
  </style>
</head>
<body>
  <div class="center">
    <h2 style="margin:5px 0;">SAMAWI PHONE</h2>
    <div><?= htmlspecialchars(APP_ALAMAT) ?></div>
    <div>Telp: <?= htmlspecialchars(APP_TELP) ?></div>
  </div>
  <hr>
  <table>
    <tr><td>No. Invoice</td><td class="right"><?= htmlspecialchars($sale['invoice_no']) ?></td></tr>
    <tr><td>Tanggal</td><td class="right"><?= date('d/m/Y H:i', strtotime($sale['created_at'])) ?></td></tr>
    <tr><td>Kasir</td><td class="right"><?= htmlspecialchars($sale['nama_kasir']) ?></td></tr>
    <tr><td>Pelanggan</td><td class="right"><?= htmlspecialchars($sale['nama_pelanggan'] ?? 'Umum') ?></td></tr>
  </table>
  <hr>
  <table>
    <?php while($item = $items->fetch_assoc()): ?>
      <tr><td colspan="2"><?= htmlspecialchars($item['nama_produk']) ?></td></tr>
      <tr>
        <td><?= $item['qty'] ?> x <?= number_format($item['harga'],0,',','.') ?></td>
        <td class="right"><?= number_format($item['subtotal'],0,',','.') ?></td>
      </tr>
    <?php endwhile; ?>
  </table>
  <hr>
  <table>
    <tr><td>Total</td><td class="right">Rp <?= number_format($sale['total'],0,',','.') ?></td></tr>
    <tr><td>Bayar</td><td class="right">Rp <?= number_format($sale['bayar'],0,',','.') ?></td></tr>
    // tambahkan satu baris tepat sebelum baris "Kembalian"
    <tr><td>Metode</td><td class="right"><?= ($sale['metode_bayar'] ?? 'cash') === 'qris' ? 'QRIS' : 'Cash' ?></td></tr>
    <tr><td>Kembalian</td><td class="right">Rp <?= number_format($sale['kembalian'],0,',','.') ?></td></tr>
  </table>
  <hr>
  <div class="center">
    <p>Terima kasih atas kunjungan Anda!<br>Barang yang sudah dibeli tidak dapat ditukar.</p>
  </div>
  
  <div class="no-print">
    <button onclick="window.print()">Cetak Struk</button>
    <a href="pos.php">Transaksi Baru</a>
    <a href="../dashboard.php">Dashboard</a>
  </div>
</body>
</html>