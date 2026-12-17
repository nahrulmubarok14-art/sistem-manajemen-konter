<?php
require_once '../includes/header.php';
require_once '../config/database.php';

$judul_halaman = 'Manajemen Konter';

// ---------- Filter, pencarian, urutan ----------
$q      = trim($_GET['q'] ?? '');
$brand  = trim($_GET['brand'] ?? '');
$urut   = $_GET['urut'] ?? 'terbaru';
$opsiUrut = [
    'terbaru'    => ['Urutkan: Terbaru',          'id DESC'],
    'nama'       => ['Urutkan: Nama A–Z',         'nama ASC'],
    'harga_asc'  => ['Urutkan: Harga terendah',   'harga_jual ASC'],
    'harga_desc' => ['Urutkan: Harga tertinggi',  'harga_jual DESC'],
    'stok_asc'   => ['Urutkan: Stok tersedikit',  'stok ASC'],
];
if (!isset($opsiUrut[$urut])) $urut = 'terbaru';

$sql    = "SELECT * FROM products WHERE 1=1";
$tipe   = '';
$param  = [];
if ($q !== '') {
    $sql .= " AND (sku LIKE ? OR nama LIKE ?)";
    $like = '%' . $q . '%';
    $tipe .= 'ss'; $param[] = $like; $param[] = $like;
}
if ($brand !== '') {
    $sql .= " AND brand = ?";
    $tipe .= 's'; $param[] = $brand;
}
$sql .= " ORDER BY " . $opsiUrut[$urut][1];   // nilai dari daftar tetap di atas, bukan input pengguna

$stmt = $conn->prepare($sql);
if ($param) $stmt->bind_param($tipe, ...$param);
$stmt->execute();
$result = $stmt->get_result();
$jumlahTampil = $result->num_rows;

// ---------- Statistik (seluruh produk) ----------
$st = $conn->prepare("
  SELECT COUNT(*) AS total_produk,
         COALESCE(SUM(stok),0) AS total_stok,
         COALESCE(SUM(CASE WHEN stok <= 3 THEN 1 ELSE 0 END),0) AS menipis,
         COUNT(DISTINCT brand) AS jml_brand
  FROM products
");
$st->execute();
$stat = $st->get_result()->fetch_assoc();

$st = $conn->prepare("SELECT DISTINCT brand FROM products ORDER BY brand ASC");
$st->execute();
$daftarBrand = $st->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<div class="page-header">
  <div>
    <h2>Manajemen Konter</h2>
    <div class="page-sub">Kelola data produk, harga jual, dan ketersediaan stok konter HP</div>
  </div>
  <a href="create.php" class="btn btn-primary">+ Tambah Produk</a>
</div>

<div class="stats-grid">
  <div class="stat-card"><div class="stat-top"><span class="label">Total Produk</span><?= ikon('box', 18) ?></div><div class="value"><?= (int)$stat['total_produk'] ?></div></div>
  <div class="stat-card"><div class="stat-top"><span class="label">Total Stok</span><?= ikon('plus-box', 18) ?></div><div class="value"><?= (int)$stat['total_stok'] ?></div></div>
  <div class="stat-card"><div class="stat-top"><span class="label">Stok Menipis</span><?= ikon('alert', 18) ?></div><div class="value"><?= (int)$stat['menipis'] ?></div></div>
  <div class="stat-card"><div class="stat-top"><span class="label">Jumlah Brand</span><?= ikon('phone', 18) ?></div><div class="value"><?= (int)$stat['jml_brand'] ?></div></div>
</div>

<form method="GET" class="toolbar">
  <div class="search-box">
    <?= ikon('search', 16) ?>
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari SKU atau nama produk">
  </div>
  <select name="brand" onchange="this.form.submit()">
    <option value="">Semua Brand</option>
    <?php foreach ($daftarBrand as $b): ?>
      <option value="<?= e($b['brand']) ?>" <?= $brand === $b['brand'] ? 'selected' : '' ?>><?= e($b['brand']) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="urut" onchange="this.form.submit()">
    <?php foreach ($opsiUrut as $k => $o): ?>
      <option value="<?= e($k) ?>" <?= $urut === $k ? 'selected' : '' ?>><?= e($o[0]) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-secondary">Cari</button>
  <?php if ($q !== '' || $brand !== ''): ?><a href="index.php" class="btn btn-secondary">Reset</a><?php endif; ?>
  <span class="count">Menampilkan <?= $jumlahTampil ?> produk</span>
</form>

<div class="table-wrap">
<table class="table">
  <thead>
    <tr>
      <th>No</th>
      <th>SKU</th>
      <th>Nama Produk</th>
      <th>Brand</th>
      <th>Harga Jual</th>
      <th>Stok</th>
      <th>Aksi</th>
    </tr>
  </thead>
  <tbody>
    <?php if ($jumlahTampil > 0): ?>
      <?php $no = 1; while ($row = $result->fetch_assoc()):
          [$labelStok, $kelasStok] = status_stok((int)$row['stok']); ?>
        <tr>
          <td><?= $no++ ?></td>
          <td><span class="chip"><?= e($row['sku']) ?></span></td>
          <td><?= e($row['nama']) ?></td>
          <td><?= e($row['brand']) ?></td>
          <td><?= e(rupiah($row['harga_jual'])) ?></td>
          <td><strong><?= (int)$row['stok'] ?></strong> <span class="badge <?= $kelasStok ?>"><?= e($labelStok) ?></span></td>
          <td>
            <a href="edit.php?id=<?= (int)$row['id'] ?>" class="btn btn-pill">Edit</a>
            <a href="delete.php?id=<?= (int)$row['id'] ?>" onclick="return confirm('Yakin hapus produk ini?');" class="btn btn-pill">Hapus</a>
          </td>
        </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="7" class="empty">Belum ada data produk<?= ($q !== '' || $brand !== '') ? ' yang cocok dengan pencarian' : '' ?>.</td></tr>
    <?php endif; ?>
  </tbody>
</table>
</div>

<?php require_once '../includes/footer.php'; ?>
