<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: pos.php');
    exit;
}

function gagal(string $pesan): void {
    echo "<script>alert(" . json_encode($pesan) . "); window.history.back();</script>";
    exit;
}

$customer_id = $_POST['customer_id'] ?? '';
$customer_id = ($customer_id === '') ? null : (int)$customer_id;

$cart   = json_decode($_POST['cart'] ?? '[]', true);
$bayar  = (float)($_POST['bayar'] ?? 0);
$metode = ($_POST['metode_bayar'] ?? 'cash') === 'qris' ? 'qris' : 'cash';

if (empty($cart) || !is_array($cart)) {
    gagal('Keranjang kosong.');
}

// Gabungkan item yang sama dan validasi qty
$qtyPerProduk = [];
foreach ($cart as $item) {
    $pid = (int)($item['id'] ?? 0);
    $qty = (int)($item['qty'] ?? 0);
    if ($pid <= 0 || $qty < 1) gagal('Data keranjang tidak valid.');
    $qtyPerProduk[$pid] = ($qtyPerProduk[$pid] ?? 0) + $qty;
}

$user_id    = (int)$_SESSION['user_id'];
$invoice_no = 'INV-' . date('YmdHis') . '-' . rand(100, 999);

// === MULAI TRANSAKSI DATABASE ===
$conn->begin_transaction();

try {
    // 1. Ambil harga & stok dari database (jangan percaya data dari klien) dan kunci barisnya
    $stmtProd = $conn->prepare("SELECT id, nama, harga_jual, stok FROM products WHERE id = ? FOR UPDATE");
    $baris = [];
    $total = 0.0;
    foreach ($qtyPerProduk as $pid => $qty) {
        $stmtProd->bind_param("i", $pid);
        $stmtProd->execute();
        $p = $stmtProd->get_result()->fetch_assoc();
        if (!$p) throw new Exception('Produk tidak ditemukan.');
        if ((int)$p['stok'] < $qty) throw new Exception('Stok "' . $p['nama'] . '" tidak cukup (tersisa ' . (int)$p['stok'] . ').');
        $subtotal = (float)$p['harga_jual'] * $qty;
        $total += $subtotal;
        $baris[] = ['id' => (int)$p['id'], 'nama' => $p['nama'], 'harga' => (float)$p['harga_jual'], 'qty' => $qty, 'subtotal' => $subtotal];
    }

    // 2. Pembayaran
    if ($metode === 'qris') {
        $bayar = $total;                 // QRIS dibayar pas
    } elseif ($bayar < $total) {
        throw new Exception('Jumlah bayar kurang.');
    }
    $kembalian = $bayar - $total;

    // 3. Simpan ke tabel sales
    if ($customer_id === null) {
        $stmt = $conn->prepare("INSERT INTO sales (invoice_no, customer_id, user_id, total, bayar, kembalian, metode_bayar) VALUES (?, NULL, ?, ?, ?, ?, ?)");
        $stmt->bind_param("siddds", $invoice_no, $user_id, $total, $bayar, $kembalian, $metode);
    } else {
        $stmt = $conn->prepare("INSERT INTO sales (invoice_no, customer_id, user_id, total, bayar, kembalian, metode_bayar) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("siiddds", $invoice_no, $customer_id, $user_id, $total, $bayar, $kembalian, $metode);
    }
    $stmt->execute();
    $sale_id = $conn->insert_id;

    // 4. Simpan tiap item & kurangi stok
    $stmtItem = $conn->prepare("INSERT INTO sale_items (sale_id, product_id, nama_produk, harga, qty, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
    $stmtStok = $conn->prepare("UPDATE products SET stok = stok - ? WHERE id = ?");
    foreach ($baris as $b) {
        $stmtItem->bind_param("iisdid", $sale_id, $b['id'], $b['nama'], $b['harga'], $b['qty'], $b['subtotal']);
        $stmtItem->execute();
        $stmtStok->bind_param("ii", $b['qty'], $b['id']);
        $stmtStok->execute();
    }

    $conn->commit();
    header("Location: struk.php?id=$sale_id");
    exit;

} catch (Throwable $e) {
    $conn->rollback();
    gagal('Transaksi gagal: ' . $e->getMessage());
}