<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

$jenis = $_GET['jenis'] ?? '';
$dari   = $_GET['dari']   ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="laporan-' . $jenis . '-' . date('Ymd') . '.csv"');

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM agar Excel baca UTF-8

if ($jenis === 'penjualan') {
    fputcsv($output, ['No Invoice','Tanggal','Pelanggan','Kasir','Total']);
    $stmt = $conn->prepare("
      SELECT s.invoice_no, s.created_at, c.nama AS pelanggan, u.nama AS kasir, s.total
      FROM sales s
      LEFT JOIN customers c ON s.customer_id = c.id
      JOIN users u ON s.user_id = u.id
      WHERE DATE(s.created_at) BETWEEN ? AND ?
      ORDER BY s.created_at DESC
    ");
    $stmt->bind_param("ss", $dari, $sampai);
    $stmt->execute();
    $r = $stmt->get_result();
    while ($row = $r->fetch_assoc()) {
        fputcsv($output, [
          $row['invoice_no'],
          date('d/m/Y H:i', strtotime($row['created_at'])),
          $row['pelanggan'] ?? 'Umum',
          $row['kasir'],
          $row['total']
        ]);
    }
} elseif ($jenis === 'stok') {
    fputcsv($output, ['SKU','Nama','Brand','Harga Beli','Harga Jual','Stok','Nilai Modal']);
    $r = $conn->query("SELECT * FROM products ORDER BY nama ASC");
    while ($row = $r->fetch_assoc()) {
        fputcsv($output, [
          $row['sku'], $row['nama'], $row['brand'],
          $row['harga_beli'], $row['harga_jual'], $row['stok'],
          $row['stok'] * $row['harga_beli']
        ]);
    }
} elseif ($jenis === 'servis') {
    fputcsv($output, ['No Tiket','Tanggal','Pelanggan','Perangkat','Status','Biaya Akhir','Petugas']);
    $stmt = $conn->prepare("
      SELECT r.ticket_no, r.created_at, c.nama AS pelanggan, r.device_brand, r.device_model, r.status, r.biaya_akhir, u.nama AS teknisi
      FROM repairs r
      JOIN customers c ON r.customer_id = c.id
      LEFT JOIN users u ON r.technician_id = u.id
      WHERE DATE(r.created_at) BETWEEN ? AND ?
      ORDER BY r.created_at DESC
    ");
    $stmt->bind_param("ss", $dari, $sampai);
    $stmt->execute();
    $r = $stmt->get_result();
    while ($row = $r->fetch_assoc()) {
        fputcsv($output, [
          $row['ticket_no'],
          date('d/m/Y', strtotime($row['created_at'])),
          $row['pelanggan'],
          $row['device_brand'].' '.$row['device_model'],
          $row['status'],
          $row['biaya_akhir'],
          $row['teknisi'] ?? '-'
        ]);
    }
} elseif ($jenis === 'pembelian') {
    fputcsv($output, ['No PO','Tanggal','Supplier','Total','Dicatat Oleh']);
    $stmt = $conn->prepare("
      SELECT p.purchase_no, p.created_at, s.nama AS supplier, p.total, u.nama AS user
      FROM purchases p
      JOIN suppliers s ON p.supplier_id = s.id
      JOIN users u ON p.user_id = u.id
      WHERE DATE(p.created_at) BETWEEN ? AND ?
      ORDER BY p.created_at DESC
    ");
    $stmt->bind_param("ss", $dari, $sampai);
    $stmt->execute();
    $r = $stmt->get_result();
    while ($row = $r->fetch_assoc()) {
        fputcsv($output, [
          $row['purchase_no'],
          date('d/m/Y', strtotime($row['created_at'])),
          $row['supplier'],
          $row['total'],
          $row['user']
        ]);
    }
}

fclose($output);
exit;