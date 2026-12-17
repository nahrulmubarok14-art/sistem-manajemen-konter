<?php
require_once '../includes/header.php';
require_once '../config/database.php';
require_once '../includes/servis.php';

$id = (int)($_GET['id'] ?? 0);
$d = nota_servis_data($conn, $id);

if (!$d) {
    echo "<script>alert('Tiket tidak ditemukan!'); window.location='index.php';</script>";
    exit;
}
if (!empty($d['payment_id'])) {
    echo "<script>alert('Tiket ini sudah dibayar. Nota dapat dicetak dari halaman tiket.'); window.location='detail.php?id={$id}';</script>";
    exit;
}
if ($d['status'] !== 'selesai') {
    echo "<script>alert('Pembayaran hanya bisa diterima setelah status servis Selesai.'); window.location='detail.php?id={$id}';</script>";
    exit;
}

$judul_halaman = 'Terima Pembayaran Servis';
$biayaAwal = (float)$d['biaya_akhir'] > 0 ? (float)$d['biaya_akhir'] : (float)$d['estimasi_biaya'];
?>

<div class="page-header">
  <div>
    <div class="breadcrumb"><a href="index.php">Servis</a> / <a href="detail.php?id=<?= $id ?>"><?= e($d['ticket_no']) ?></a> / <strong>Pembayaran</strong></div>
    <h2>Terima Pembayaran Servis</h2>
    <div class="page-sub"><?= e(trim($d['device_brand'] . ' ' . $d['device_model'])) ?> · <?= e($d['nama_pelanggan']) ?></div>
  </div>
</div>

<form action="bayar_proses.php" method="POST" id="formBayar">
  <input type="hidden" name="repair_id" value="<?= $id ?>">

  <div class="split">
    <div class="card">
      <div class="card-title" style="margin-bottom:14px;">Pembayaran</div>

      <div class="form-group">
        <label>Biaya Servis (Rp)</label>
        <input type="number" name="biaya" id="biaya" class="form-control" min="0" step="1" required value="<?= (int)$biayaAwal ?>">
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label>Metode Pembayaran</label>
          <select name="metode_bayar" id="metode" class="form-control">
            <option value="cash">Cash (tunai)</option>
            <option value="qris">QRIS</option>
          </select>
        </div>
        <div class="form-group">
          <label>Jumlah Dibayar (Rp)</label>
          <input type="number" name="bayar" id="bayar" class="form-control" min="0" step="1" value="0">
        </div>
      </div>

      <div class="total-line"><span>Kembalian</span><strong id="kembalianText">Rp 0</strong></div>
    </div>

    <div class="card">
      <div class="card-title" style="margin-bottom:14px;">Garansi Servis</div>

      <div class="form-group">
        <label>Lama Garansi</label>
        <select name="lama_garansi" id="lama" class="form-control">
          <option value="0">Tanpa garansi</option>
          <option value="7">7 hari</option>
          <option value="14">14 hari</option>
          <option value="30" selected>30 hari</option>
          <option value="60">60 hari</option>
          <option value="90">90 hari</option>
          <option value="180">180 hari</option>
        </select>
      </div>

      <div class="form-group" id="boxSyarat">
        <label>Syarat &amp; Ketentuan</label>
        <textarea name="syarat" rows="7" class="form-control"><?= e(GARANSI_SYARAT_DEFAULT) ?></textarea>
        <small>Garansi berlaku mulai hari ini sampai sesuai lama garansi.</small>
      </div>
    </div>
  </div>

  <div class="form-actions" style="border-top:0;">
    <button type="submit" class="btn btn-success">Simpan &amp; Cetak Nota</button>
    <a href="detail.php?id=<?= $id ?>" class="btn btn-secondary">Batal</a>
  </div>
</form>

<script>
function rp(n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); }
const biaya = document.getElementById('biaya');
const metode = document.getElementById('metode');
const bayar = document.getElementById('bayar');

function hitung() {
  const total = parseInt(biaya.value) || 0;
  if (metode.value === 'qris') {
    bayar.value = total;
    bayar.readOnly = true;
  } else {
    bayar.readOnly = false;
  }
  const sisa = (parseInt(bayar.value) || 0) - total;
  document.getElementById('kembalianText').textContent = rp(sisa < 0 ? 0 : sisa);
}
biaya.addEventListener('input', hitung);
bayar.addEventListener('input', hitung);
metode.addEventListener('change', function () { if (metode.value === 'cash') bayar.value = 0; hitung(); });
document.getElementById('lama').addEventListener('change', function () {
  document.getElementById('boxSyarat').style.display = this.value === '0' ? 'none' : '';
});

document.getElementById('formBayar').addEventListener('submit', function (ev) {
  const total = parseInt(biaya.value) || 0;
  if (metode.value === 'cash' && (parseInt(bayar.value) || 0) < total) {
    ev.preventDefault();
    alert('Jumlah dibayar kurang dari biaya servis!');
    return;
  }
  if (!confirm('Simpan pembayaran? Status tiket akan menjadi "Diambil" dan tidak bisa diubah lagi.')) {
    ev.preventDefault();
  }
});
hitung();
</script>

<?php require_once '../includes/footer.php'; ?>