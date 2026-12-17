<?php
require_once '../includes/header.php';
require_once '../config/database.php';

$judul_halaman = 'Tambah Produk';

// Saran merek: yang sudah ada di database + merek umum (mengurangi salah ketik seperti "Xiomi")
$brandUmum = ['Samsung', 'Xiaomi', 'OPPO', 'Vivo', 'Realme', 'Apple', 'Infinix', 'Tecno', 'Itel', 'Asus', 'Huawei', 'Nokia'];
$st = $conn->prepare("SELECT DISTINCT brand FROM products ORDER BY brand ASC");
$st->execute();
foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $b) { $brandUmum[] = $b['brand']; }
$saranBrand = array_values(array_unique($brandUmum));
?>

<div class="page-header">
  <div>
    <div class="breadcrumb"><a href="index.php">Produk</a> / <strong>Tambah</strong></div>
    <h2>Tambah Produk Baru</h2>
    <div class="page-sub">Tambah kode, harga dan stok produk</div>
  </div>
</div>

<div class="card">
<form action="store.php" method="POST">
  <div class="form-grid">
    <div class="form-group">
      <label>SKU / Kode Barang</label>
      <input type="text" name="sku" required class="form-control" placeholder="contoh: 13-120">
    </div>
    <div class="form-group">
      <label>Nama Produk</label>
      <input type="text" name="nama" required class="form-control" placeholder="contoh: IC Charger">
    </div>
    <div class="form-group span-2">
      <label>Brand / Merek</label>
      <input type="text" name="brand" required class="form-control" list="saranBrand" placeholder="Pilih atau ketik merek">
      <datalist id="saranBrand">
        <?php foreach ($saranBrand as $b): ?><option value="<?= e($b) ?>"><?php endforeach; ?>
      </datalist>
    </div>
    <div class="form-group">
      <label>Harga Beli (Rp)</label>
      <input type="number" name="harga_beli" required min="0" step="1" class="form-control" placeholder="400000">
    </div>
    <div class="form-group">
      <label>Harga Jual (Rp)</label>
      <input type="number" name="harga_jual" required min="0" step="1" class="form-control" placeholder="450000">
    </div>
    <div class="form-group">
      <label>Stok Awal</label>
      <input type="number" name="stok" required min="0" step="1" class="form-control" placeholder="0">
    </div>
  </div>

  <div class="form-actions">
    <button type="submit" class="btn btn-primary">Tambah Produk</button>
    <a href="index.php" class="btn btn-secondary">Batal</a>
  </div>
</form>
</div>

<?php require_once '../includes/footer.php'; ?>
