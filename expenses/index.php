<?php
require_once '../includes/header.php';
require_once '../config/database.php';
require_once '../includes/keuangan.php';

$judul_halaman = 'Catatan Pengeluaran';

$bulan = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) $bulan = date('Y-m');
$kat = $_GET['kategori'] ?? '';
if ($kat !== '' && !isset(kategori_pengeluaran()[$kat])) $kat = '';
$q = trim($_GET['q'] ?? '');

$awal  = $bulan . '-01';
$akhir = date('Y-m-t', strtotime($awal));

$sql  = "SELECT x.*, u.nama AS nama_user FROM expenses x JOIN users u ON u.id = x.user_id WHERE x.tanggal BETWEEN ? AND ?";
$tipe = 'ss';
$par  = [$awal, $akhir];
if ($kat !== '') { $sql .= " AND x.kategori = ?"; $tipe .= 's'; $par[] = $kat; }
if ($q !== '')   { $sql .= " AND x.keterangan LIKE ?"; $tipe .= 's'; $par[] = '%' . $q . '%'; }
$sql .= " ORDER BY x.tanggal DESC, x.id DESC";

$st = $conn->prepare($sql);
$st->bind_param($tipe, ...$par);
$st->execute();
$baris = $st->get_result()->fetch_all(MYSQLI_ASSOC);

$total = 0.0;
$perKategori = [];
foreach ($baris as $b) {
    $total += (float)$b['jumlah'];
    $perKategori[$b['kategori']] = ($perKategori[$b['kategori']] ?? 0) + (float)$b['jumlah'];
}
arsort($perKategori);
$kategoriTerbesar = $perKategori ? label_kategori((string)array_key_first($perKategori)) : '-';
$labelBulan = nama_bulan((int)substr($bulan, 5, 2)) . ' ' . substr($bulan, 0, 4);
?>

<div class="page-header">
  <div>
    <h2>Catatan Pengeluaran</h2>
    <div class="page-sub">Biaya operasional konter selama <?= e($labelBulan) ?></div>
  </div>
  <a href="form.php?bulan=<?= e($bulan) ?>" class="btn btn-primary">+ Catat Pengeluaran</a>
</div>

<?php if (isset($_GET['ok'])): ?>
  <div class="card" style="padding:12px 18px; border-color:rgba(74,222,128,.4);">Catatan pengeluaran berhasil disimpan.</div>
<?php endif; ?>
<?php if (isset($_GET['hapus'])): ?>
  <div class="card" style="padding:12px 18px; border-color:rgba(250,204,21,.4);">Catatan pengeluaran dihapus.</div>
<?php endif; ?>

<div class="stats-grid">
  <div class="stat-card"><div class="stat-top"><span class="label">Total Pengeluaran</span><?= ikon('wallet', 18) ?></div><div class="value"><?= e(rupiah($total)) ?></div></div>
  <div class="stat-card"><div class="stat-top"><span class="label">Jumlah Catatan</span><?= ikon('receipt', 18) ?></div><div class="value"><?= count($baris) ?></div></div>
  <div class="stat-card"><div class="stat-top"><span class="label">Kategori Terbesar</span><?= ikon('box', 18) ?></div><div class="value" style="font-size:22px;"><?= e($kategoriTerbesar) ?></div></div>
</div>

<form method="GET" class="toolbar">
  <input type="month" name="bulan" value="<?= e($bulan) ?>" onchange="this.form.submit()">
  <select name="kategori" onchange="this.form.submit()">
    <option value="">Semua kategori</option>
    <?php foreach (kategori_pengeluaran() as $k => $lbl): ?>
      <option value="<?= e($k) ?>" <?= $kat === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
    <?php endforeach; ?>
  </select>
  <div class="search-box">
    <?= ikon('search', 16) ?>
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari keterangan">
  </div>
  <button type="submit" class="btn btn-secondary">Cari</button>
</form>

<div class="table-wrap">
<table class="table">
  <thead>
    <tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th class="text-right">Jumlah</th><th>Dicatat Oleh</th><th>Aksi</th></tr>
  </thead>
  <tbody>
    <?php if ($baris): foreach ($baris as $b): ?>
      <tr>
        <td><?= e(tgl_indo($b['tanggal'])) ?></td>
        <td><span class="badge"><?= e(label_kategori($b['kategori'])) ?></span></td>
        <td><?= e($b['keterangan']) ?></td>
        <td class="text-right"><strong><?= e(rupiah($b['jumlah'])) ?></strong></td>
        <td><?= e($b['nama_user']) ?></td>
        <td style="white-space:nowrap;">
          <a href="form.php?id=<?= (int)$b['id'] ?>&bulan=<?= e($bulan) ?>" class="btn btn-pill">Edit</a>
          <form method="POST" action="delete.php" style="display:inline;" onsubmit="return confirm('Hapus catatan pengeluaran ini?');">
            <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
            <input type="hidden" name="bulan" value="<?= e($bulan) ?>">
            <button type="submit" class="btn btn-pill">Hapus</button>
          </form>
        </td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="6" class="empty">Belum ada catatan pengeluaran pada filter ini.</td></tr>
    <?php endif; ?>
  </tbody>
  <?php if ($baris): ?>
  <tfoot>
    <tr><td colspan="3" class="text-right" style="font-weight:600;">Total</td><td class="text-right" style="font-size:17px; font-weight:700;"><?= e(rupiah($total)) ?></td><td colspan="2"></td></tr>
  </tfoot>
  <?php endif; ?>
</table>
</div>

<?php require_once '../includes/footer.php'; ?>