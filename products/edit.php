<?php
require_once '../includes/header.php';
require_once '../config/database.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    echo "<script>alert('Produk tidak ditemukan!'); window.location='index.php';</script>";
    exit;
}

$judul_halaman = 'Edit Produk';
[$labelStok, $kelasStok] = status_stok((int)$product['stok']);
$margin = (float)$product['harga_jual'] - (float)$product['harga_beli'];

$brandUmum = ['Samsung', 'Xiaomi', 'OPPO', 'Vivo', 'Realme', 'Apple', 'Infinix', 'Tecno', 'Itel', 'Asus', 'Huawei', 'Nokia'];
$st = $conn->prepare("SELECT DISTINCT brand FROM products ORDER BY brand ASC");
$st->execute();
foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $b) { $brandUmum[] = $b['brand']; }
$saranBrand = array_values(array_unique($brandUmum));
?>

<div class="page-header">
  <div>
    <div class="breadcrumb"><a href="index.php">Produk</a> / <strong>Edit</strong></div>
    <h2>Edit Produk: <?= e($product['nama']) ?></h2>
    <div class="page-sub">Perbarui kode, harga dan stok produk. Perubahan tersimpan setelah menekan Update Produk.</div>
  </div>
</div>

<div class="split">
  <div class="card">
    <form action="update.php" method="POST">
      <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
      <div class="form-grid">
        <div class="form-group">
          <label>SKU / Kode Barang</label>
          <input type="text" name="sku" value="<?= e($product['sku']) ?>" required class="form-control">
        </div>
        <div class="form-group">
          <label>Nama Produk</label>
          <input type="text" name="nama" value="<?= e($product['nama']) ?>" required class="form-control">
        </div>
        <div class="form-group span-2">
          <label>Brand / Merek</label>
          <input type="text" name="brand" value="<?= e($product['brand']) ?>" required class="form-control" list="saranBrand">
          <datalist id="saranBrand">
            <?php foreach ($saranBrand as $b): ?><option value="<?= e($b) ?>"><?php endforeach; ?>
          </datalist>
        </div>
        <div class="form-group">
          <label>Harga Beli (Rp)</label>
          <input type="number" name="harga_beli" value="<?= e((float)$product['harga_beli']) ?>" required min="0" step="1" class="form-control">
        </div>
        <div class="form-group">
          <label>Harga Jual (Rp)</label>
          <input type="number" name="harga_jual" value="<?= e((float)$product['harga_jual']) ?>" required min="0" step="1" class="form-control">
        </div>
        <div class="form-group">
          <label>Stok</label>
          <input type="number" name="stok" value="<?= (int)$product['stok'] ?>" required min="0" step="1" class="form-control">
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Update Produk</button>
        <a href="index.php" class="btn btn-secondary">Batal</a>
      </div>
    </form>
  </div>

  <div class="card">
    <div class="card-title" style="margin-bottom:8px;">Ringkasan Produk</div>
    <div class="summary-row"><span>SKU</span><span class="chip"><?= e($product['sku']) ?></span></div>
    <div class="summary-row"><span>Brand</span><strong><?= e($product['brand']) ?></strong></div>
    <div class="summary-row"><span>Status stok</span><span class="badge <?= $kelasStok ?>"><?= (int)$product['stok'] ?> · <?= e($labelStok) ?></span></div>
    <div class="summary-row"><span>Margin per unit</span><strong><?= e(($margin < 0 ? '− ' : '') . rupiah(abs($margin))) ?></strong></div>
  </div>
</div>

<?php require_once '../includes/footer.php'; ?>
