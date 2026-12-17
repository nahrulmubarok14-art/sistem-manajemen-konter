<?php
require_once '../includes/header.php';
require_once '../config/database.php';

$judul_halaman = 'Pembelian Baru';

$st = $conn->prepare("SELECT id, nama FROM suppliers ORDER BY nama ASC");
$st->execute();
$suppliers = $st->get_result();

$st = $conn->prepare("SELECT id, sku, nama, brand, harga_beli, stok FROM products ORDER BY nama ASC");
$st->execute();
$products = $st->get_result();
?>

<div class="page-header">
  <div>
    <div class="breadcrumb"><a href="index.php">Pembelian</a> / <strong>Baru</strong></div>
    <h2>Pembelian Baru</h2>
    <div class="page-sub">Pilih supplier, tambahkan produk, lalu simpan pembelian.</div>
  </div>
</div>

<div class="card" style="display:flex; align-items:center; gap:14px; flex-wrap:wrap; padding:16px 22px;">
  <label for="supplier_id" style="font-size:15px; color:var(--text);">Supplier</label>
  <select id="supplier_id" style="min-width:300px;">
    <option value="">-- Pilih Supplier --</option>
    <?php while ($s = $suppliers->fetch_assoc()): ?>
      <option value="<?= (int)$s['id'] ?>"><?= e($s['nama']) ?></option>
    <?php endwhile; ?>
  </select>
  <a href="../suppliers/create.php" class="btn btn-secondary btn-sm">+ Supplier baru</a>
</div>

<div class="split">
  <!-- Kiri: daftar produk -->
  <div class="card">
    <div class="card-title" style="margin-bottom:12px;">Pilih Produk</div>
    <div class="toolbar" style="margin-bottom:14px;">
      <div class="search-box">
        <?= ikon('search', 16) ?>
        <input type="text" id="cariProduk" placeholder="Cari SKU atau nama produk" autocomplete="off">
      </div>
    </div>
    <div class="table-wrap" style="max-height:520px; overflow-y:auto;">
      <table class="table" id="tabelProduk">
        <thead>
          <tr><th>SKU</th><th>Nama</th><th>Stok</th><th>Aksi</th></tr>
        </thead>
        <tbody>
          <?php while ($p = $products->fetch_assoc()): ?>
            <tr data-cari="<?= e(strtolower($p['sku'] . ' ' . $p['nama'] . ' ' . $p['brand'])) ?>">
              <td><span class="chip"><?= e($p['sku']) ?></span></td>
              <td><?= e($p['nama']) ?><br><small><?= e($p['brand']) ?></small></td>
              <td><?= (int)$p['stok'] ?></td>
              <td>
                <button type="button" class="btn btn-sm"
                  onclick='tambahItem(<?= htmlspecialchars(json_encode([
                    "id"    => (int)$p["id"],
                    "nama"  => $p["nama"],
                    "harga" => (float)$p["harga_beli"]
                  ]), ENT_QUOTES) ?>)'>+ Tambah</button>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Kanan: item pembelian -->
  <div class="card">
    <div class="card-title" style="margin-bottom:12px;">Item Pembelian</div>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th>Nama</th><th>Harga Beli</th><th>Qty</th><th>Subtotal</th><th></th></tr>
        </thead>
        <tbody id="cartBody">
          <tr><td colspan="5" class="empty">Belum ada item</td></tr>
        </tbody>
      </table>
    </div>

    <div class="total-line"><span>Total</span><strong id="totalText">Rp 0</strong></div>

    <div class="form-group">
      <label for="catatan">Catatan (Opsional)</label>
      <textarea id="catatan" rows="3" class="form-control" placeholder="cth: Nomor surat jalan, dll."></textarea>
    </div>

    <button type="button" onclick="submitPembelian()" class="btn btn-success" style="width:100%; padding:14px; font-size:15px;">
      Simpan Pembelian
    </button>
  </div>
</div>

<form id="purchaseForm" action="store.php" method="POST" style="display:none;">
  <input type="hidden" name="supplier_id" id="formSupplierId">
  <input type="hidden" name="cart" id="formCart">
  <input type="hidden" name="catatan" id="formCatatan">
</form>

<script>
let cart = [];

function formatRupiah(angka) {
  return 'Rp ' + Number(angka).toLocaleString('id-ID');
}

function esc(teks) {
  return String(teks).replace(/[&<>"']/g, function (c) {
    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
  });
}

function tambahItem(produk) {
  const existing = cart.find(item => parseInt(item.id) === parseInt(produk.id));
  if (existing) {
    existing.qty++;
  } else {
    cart.push({
      id: parseInt(produk.id),
      nama: produk.nama,
      harga: parseFloat(produk.harga),
      qty: 1
    });
  }
  renderCart();
}

function hapusItem(id) {
  id = parseInt(id);
  cart = cart.filter(item => parseInt(item.id) !== id);
  renderCart();
}

function ubahHarga(id, harga) {
  id = parseInt(id);
  const item = cart.find(i => parseInt(i.id) === id);
  if (item) item.harga = parseFloat(harga) || 0;
  renderCart();
}

function ubahQty(id, qty) {
  id = parseInt(id);
  const item = cart.find(i => parseInt(i.id) === id);
  if (!item) return;
  qty = parseInt(qty);
  if (!qty || qty < 1) qty = 1;
  item.qty = qty;
  renderCart();
}

function hitungTotal() {
  return cart.reduce((sum, item) => sum + item.harga * item.qty, 0);
}

function renderCart() {
  const tbody = document.getElementById('cartBody');
  if (cart.length === 0) {
    tbody.innerHTML = '<tr><td colspan="5" class="empty">Belum ada item</td></tr>';
  } else {
    tbody.innerHTML = cart.map(item => `
      <tr>
        <td>${esc(item.nama)}</td>
        <td><input type="number" class="mini-input" value="${item.harga}" min="0" onchange="ubahHarga(${item.id}, this.value)"></td>
        <td><input type="number" class="mini-input qty" value="${item.qty}" min="1" onchange="ubahQty(${item.id}, this.value)"></td>
        <td>${formatRupiah(item.harga * item.qty)}</td>
        <td><button type="button" class="btn btn-sm btn-danger" onclick="hapusItem(${item.id})" aria-label="Hapus item">×</button></td>
      </tr>
    `).join('');
  }
  document.getElementById('totalText').textContent = formatRupiah(hitungTotal());
}

function submitPembelian() {
  const supplier = document.getElementById('supplier_id').value;
  if (!supplier) { alert('Pilih supplier dulu!'); return; }
  if (cart.length === 0) { alert('Belum ada item!'); return; }

  document.getElementById('formSupplierId').value = supplier;
  document.getElementById('formCart').value = JSON.stringify(cart);
  document.getElementById('formCatatan').value = document.getElementById('catatan').value;
  document.getElementById('purchaseForm').submit();
}

// Pencarian produk (di sisi browser)
document.getElementById('cariProduk').addEventListener('input', function () {
  const kata = this.value.trim().toLowerCase();
  document.querySelectorAll('#tabelProduk tbody tr').forEach(function (tr) {
    tr.style.display = (kata === '' || tr.dataset.cari.indexOf(kata) !== -1) ? '' : 'none';
  });
});
</script>

<?php require_once '../includes/footer.php'; ?>
