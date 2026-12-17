<?php
require_once '../includes/header.php';
require_once '../config/database.php';

$products  = $conn->query("SELECT * FROM products WHERE stok > 0 ORDER BY nama ASC");
$customers = $conn->query("SELECT id, nama FROM customers ORDER BY nama ASC");
?>

<h2>Kasir / POS</h2>

<div class="card" style="padding:16px 22px;">
  <label style="color:var(--text); font-size:15px;"><strong>Pelanggan:</strong></label>
  <select id="customer_id" style="padding: 8px; margin-left: 10px;">
    <option value="">-- Pelanggan Umum --</option>
    <?php while($c = $customers->fetch_assoc()): ?>
      <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nama']) ?></option>
    <?php endwhile; ?>
  </select>
</div>

<div style="display: flex; gap: 20px; align-items: flex-start;">
  <!-- Kiri: Daftar Produk -->
  <div class="card" style="flex: 1; max-height: 640px; overflow-y: auto; margin-bottom:0;">
    <h3>Daftar Produk</h3>
    <table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse:collapse;">
      <thead style="background: var(--surface-2);">
        <tr><th>Nama</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr>
      </thead>
      <tbody>
        <?php while($p = $products->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($p['nama']) ?></td>
            <td>Rp <?= number_format($p['harga_jual'],0,',','.') ?></td>
            <td><?= $p['stok'] ?></td>
            <td>
              <button type="button" 
                onclick='tambahItem(<?= htmlspecialchars(json_encode([
                "id" => (int)$p["id"],
                "nama" => $p["nama"],
                "harga" => (float)$p["harga_jual"],
                "stok" => (int)$p["stok"]
                ]), ENT_QUOTES) ?>)'
                style="padding: 5px 10px; cursor: pointer;">
                + Tambah
              </button>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>

  <!-- Kanan: Keranjang -->
  <div class="card" style="width: 420px; margin-bottom:0;">
    <h3>Keranjang</h3>
    <table id="cartTable" border="1" cellpadding="6" cellspacing="0" style="width:100%; border-collapse:collapse;">
      <thead style="background: var(--surface-2);">
        <tr><th>Nama</th><th>Qty</th><th>Subtotal</th><th></th></tr>
      </thead>
      <tbody id="cartBody">
        <tr><td colspan="4" style="text-align:center;">Belum ada item</td></tr>
      </tbody>
    </table>

    <div style="margin-top: 15px; font-size: 18px;">
      Total: <strong id="totalText">Rp 0</strong>
    </div>
       <div style="margin-top: 10px;">
      <label for="metodeBayar">Metode Pembayaran</label>
      <select id="metodeBayar" style="width:100%;">
        <option value="cash">Cash (tunai)</option>
        <option value="qris">QRIS</option>
      </select>
    </div>
    <div style="margin-top: 10px;">
      <label>Jumlah Bayar (Rp)</label>
      <input type="number" id="bayarInput" value="0" style="width:100%; padding:8px; font-size:16px;">
    </div>
    <div style="margin-top: 10px; font-size: 18px;">
      Kembalian: <strong id="kembalianText">Rp 0</strong>
    </div>

    <form id="posForm" action="pos_proses.php" method="POST" style="margin-top:15px;">
      <input type="hidden" name="customer_id" id="formCustomerId">
      <input type="hidden" name="cart" id="formCart">
      <input type="hidden" name="bayar" id="formBayar">
      <input type="hidden" name="metode_bayar" id="formMetode">
      <button type="submit" style="width:100%; padding:14px; background:#16a34a; color:white; border:none; border-radius:5px; font-size:16px; cursor:pointer;">
        Proses Transaksi
      </button>
    </form>
  </div>
</div>

<script>
let cart = [];

function tambahItem(produk) {
  const existing = cart.find(item => parseInt(item.id) === parseInt(produk.id));
  if (existing) {
    if (existing.qty + 1 > produk.stok) {
      alert('Stok tidak cukup!');
      return;
    }
    existing.qty++;
  } else {
    cart.push({ 
      id: parseInt(produk.id), 
      nama: produk.nama, 
      harga: parseFloat(produk.harga), 
      qty: 1, 
      stok: parseInt(produk.stok) 
    });
  }
  renderCart();
}

function hapusItem(id) {
  id = parseInt(id);
  cart = cart.filter(item => parseInt(item.id) !== id);
  renderCart();
}

function ubahQty(id, qty) {
  id = parseInt(id);
  const item = cart.find(i => parseInt(i.id) === id);
  if (!item) return;
  qty = parseInt(qty);
  if (qty < 1) qty = 1;
  if (qty > item.stok) { alert('Melebihi stok!'); qty = item.stok; }
  item.qty = qty;
  renderCart();
}

function formatRupiah(angka) {
  return 'Rp ' + angka.toLocaleString('id-ID');
}

function hitungTotal() {
  return cart.reduce((sum, item) => sum + item.harga * item.qty, 0);
}

function renderCart() {
  const tbody = document.getElementById('cartBody');
  if (cart.length === 0) {
    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;">Belum ada item</td></tr>';
  } else {
    tbody.innerHTML = cart.map(item => `
      <tr>
        <td>${item.nama}</td>
        <td><input type="number" value="${item.qty}" min="1" style="width:60px;" onchange="ubahQty(${item.id}, this.value)"></td>
        <td>${formatRupiah(item.harga * item.qty)}</td>
        <td><button type="button" onclick="hapusItem(${item.id})" style="color:red; cursor:pointer;">X</button></td>
      </tr>
    `).join('');
  }
  document.getElementById('totalText').textContent = formatRupiah(hitungTotal());
  updateKembalian();
}

function updateKembalian() {
  const total = hitungTotal();
  const input = document.getElementById('bayarInput');
  if (document.getElementById('metodeBayar').value === 'qris') {
    input.value = Math.ceil(total);     // QRIS: dibayar pas
    input.readOnly = true;
  } else {
    input.readOnly = false;
  }
  const bayar = parseInt(input.value) || 0;
  const kembalian = bayar - total;
  document.getElementById('kembalianText').textContent = formatRupiah(kembalian < 0 ? 0 : kembalian);
}

document.getElementById('bayarInput').addEventListener('input', updateKembalian);
document.getElementById('metodeBayar').addEventListener('change', function () {
  if (this.value === 'cash') document.getElementById('bayarInput').value = 0;
  updateKembalian();
});
document.getElementById('posForm').addEventListener('submit', function(e) {
  if (cart.length === 0) {
    e.preventDefault();
    alert('Keranjang masih kosong!');
    return;
  }
  const total = hitungTotal();
  const bayar = parseInt(document.getElementById('bayarInput').value) || 0;
  if (bayar < total) {
    e.preventDefault();
    alert('Jumlah bayar kurang dari total!');
    return;
  }
  document.getElementById('formCustomerId').value = document.getElementById('customer_id').value;
  document.getElementById('formCart').value = JSON.stringify(cart);
  document.getElementById('formBayar').value = bayar;
  document.getElementById('formMetode').value = document.getElementById('metodeBayar').value;
});
</script>
<?php require_once '../includes/footer.php'; ?>