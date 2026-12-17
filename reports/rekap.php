<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/keuangan.php';

// ---------- Rentang tanggal ----------
$dari   = tanggal_valid($_GET['dari'] ?? null)   ?? date('Y-m-01');
$sampai = tanggal_valid($_GET['sampai'] ?? null) ?? date('Y-m-d');
if ($dari > $sampai) { [$dari, $sampai] = [$sampai, $dari]; }

// ---------- Kumpulkan data ----------
$harian = [];   // tanggal => [penjualan, servis, pengeluaran, pembelian]
$tambah = function (string $tgl, string $kunci, float $nilai) use (&$harian) {
    if (!isset($harian[$tgl])) $harian[$tgl] = ['penjualan' => 0.0, 'servis' => 0.0, 'pengeluaran' => 0.0, 'pembelian' => 0.0];
    $harian[$tgl][$kunci] += $nilai;
};
$ringkas = [
    'penjualan' => ['trx' => 0, 'cash' => 0.0, 'qris' => 0.0],
    'servis'    => ['trx' => 0, 'cash' => 0.0, 'qris' => 0.0],
];

// Penjualan (POS)
$st = $conn->prepare("
    SELECT DATE(created_at) AS tgl, metode_bayar, COUNT(*) AS n, COALESCE(SUM(total),0) AS total
    FROM sales WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY DATE(created_at), metode_bayar
");
$st->bind_param("ss", $dari, $sampai);
$st->execute();
foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
    $tambah($r['tgl'], 'penjualan', (float)$r['total']);
    $ringkas['penjualan']['trx'] += (int)$r['n'];
    $ringkas['penjualan'][$r['metode_bayar'] === 'qris' ? 'qris' : 'cash'] += (float)$r['total'];
}

// Pembayaran servis
$st = $conn->prepare("
    SELECT DATE(created_at) AS tgl, metode_bayar, COUNT(*) AS n, COALESCE(SUM(total),0) AS total
    FROM service_payments WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY DATE(created_at), metode_bayar
");
$st->bind_param("ss", $dari, $sampai);
$st->execute();
foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
    $tambah($r['tgl'], 'servis', (float)$r['total']);
    $ringkas['servis']['trx'] += (int)$r['n'];
    $ringkas['servis'][$r['metode_bayar'] === 'qris' ? 'qris' : 'cash'] += (float)$r['total'];
}

// Pengeluaran (per hari dan per kategori)
$st = $conn->prepare("SELECT tanggal AS tgl, COALESCE(SUM(jumlah),0) AS total FROM expenses WHERE tanggal BETWEEN ? AND ? GROUP BY tanggal");
$st->bind_param("ss", $dari, $sampai);
$st->execute();
foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) { $tambah($r['tgl'], 'pengeluaran', (float)$r['total']); }

$st = $conn->prepare("SELECT kategori, COUNT(*) AS n, COALESCE(SUM(jumlah),0) AS total FROM expenses WHERE tanggal BETWEEN ? AND ? GROUP BY kategori ORDER BY total DESC");
$st->bind_param("ss", $dari, $sampai);
$st->execute();
$perKategori = $st->get_result()->fetch_all(MYSQLI_ASSOC);

// Pembelian stok dari supplier
$st = $conn->prepare("SELECT DATE(created_at) AS tgl, COUNT(*) AS n, COALESCE(SUM(total),0) AS total FROM purchases WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY DATE(created_at)");
$st->bind_param("ss", $dari, $sampai);
$st->execute();
$trxPembelian = 0;
foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
    $tambah($r['tgl'], 'pembelian', (float)$r['total']);
    $trxPembelian += (int)$r['n'];
}

ksort($harian);

$totPenjualan   = $ringkas['penjualan']['cash'] + $ringkas['penjualan']['qris'];
$totServis      = $ringkas['servis']['cash'] + $ringkas['servis']['qris'];
$totPemasukan   = $totPenjualan + $totServis;
$totPengeluaran = 0.0;
foreach ($perKategori as $k) { $totPengeluaran += (float)$k['total']; }
$totPembelian   = 0.0;
foreach ($harian as $h) { $totPembelian += $h['pembelian']; }
$kasBersih = $totPemasukan - $totPengeluaran - $totPembelian;

// ---------- Ekspor CSV ----------
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="rekap-keuangan-' . $dari . '_sd_' . $sampai . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Tanggal', 'Penjualan', 'Servis', 'Total Pemasukan', 'Pengeluaran', 'Pembelian Stok', 'Arus Kas Bersih']);
    foreach ($harian as $tgl => $h) {
        $masuk = $h['penjualan'] + $h['servis'];
        fputcsv($out, [$tgl, $h['penjualan'], $h['servis'], $masuk, $h['pengeluaran'], $h['pembelian'], $masuk - $h['pengeluaran'] - $h['pembelian']]);
    }
    fputcsv($out, ['TOTAL', $totPenjualan, $totServis, $totPemasukan, $totPengeluaran, $totPembelian, $kasBersih]);
    fclose($out);
    exit;
}

$judul_halaman = 'Rekap Keuangan';
require_once '../includes/header.php';
$qs = 'dari=' . urlencode($dari) . '&sampai=' . urlencode($sampai);
?>

<div class="page-header">
  <div>
    <h2>Rekap Keuangan</h2>
    <div class="page-sub">Periode <?= e(tgl_indo($dari)) ?> – <?= e(tgl_indo($sampai)) ?></div>
  </div>
  <div class="no-print" style="display:flex; gap:10px; flex-wrap:wrap;">
    <button type="button" class="btn btn-secondary" onclick="window.print()">Cetak</button>
    <a href="rekap.php?<?= $qs ?>&export=csv" class="btn btn-primary">Unduh CSV</a>
  </div>
</div>

<form method="GET" class="toolbar no-print">
  <label for="dari">Dari</label>
  <input type="date" id="dari" name="dari" value="<?= e($dari) ?>">
  <label for="sampai">Sampai</label>
  <input type="date" id="sampai" name="sampai" value="<?= e($sampai) ?>">
  <button type="submit" class="btn btn-secondary">Tampilkan</button>
  <a href="rekap.php" class="btn btn-secondary">Bulan ini</a>
</form>

<div class="stats-grid">
  <div class="stat-card green"><div class="stat-top"><span class="label">Total Pemasukan</span><?= ikon('wallet', 18) ?></div><div class="value"><?= e(rupiah($totPemasukan)) ?></div><div class="stat-foot"><span>Penjualan + servis</span></div></div>
  <div class="stat-card orange"><div class="stat-top"><span class="label">Pengeluaran</span><?= ikon('receipt', 18) ?></div><div class="value"><?= e(rupiah($totPengeluaran)) ?></div><div class="stat-foot"><span>Dari catatan pengeluaran</span></div></div>
  <div class="stat-card"><div class="stat-top"><span class="label">Pembelian Stok</span><?= ikon('box', 18) ?></div><div class="value"><?= e(rupiah($totPembelian)) ?></div><div class="stat-foot"><span><?= $trxPembelian ?> transaksi supplier</span></div></div>
  <div class="stat-card <?= $kasBersih >= 0 ? 'green' : 'red' ?>"><div class="stat-top"><span class="label">Arus Kas Bersih</span><?= ikon('trend', 18) ?></div><div class="value"><?= e(($kasBersih < 0 ? '− ' : '') . rupiah(abs($kasBersih))) ?></div><div class="stat-foot"><span>Pemasukan − pengeluaran − pembelian</span></div></div>
</div>

<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:20px; align-items:start;">
  <div class="card">
    <div class="card-title" style="margin-bottom:8px;">Penjualan (Kasir / POS)</div>
    <div class="summary-row"><span>Jumlah transaksi</span><strong><?= $ringkas['penjualan']['trx'] ?></strong></div>
    <div class="summary-row"><span>Cash</span><strong><?= e(rupiah($ringkas['penjualan']['cash'])) ?></strong></div>
    <div class="summary-row"><span>QRIS</span><strong><?= e(rupiah($ringkas['penjualan']['qris'])) ?></strong></div>
    <div class="summary-row"><span>Total</span><strong><?= e(rupiah($totPenjualan)) ?></strong></div>
  </div>

  <div class="card">
    <div class="card-title" style="margin-bottom:8px;">Servis</div>
    <div class="summary-row"><span>Jumlah nota</span><strong><?= $ringkas['servis']['trx'] ?></strong></div>
    <div class="summary-row"><span>Cash</span><strong><?= e(rupiah($ringkas['servis']['cash'])) ?></strong></div>
    <div class="summary-row"><span>QRIS</span><strong><?= e(rupiah($ringkas['servis']['qris'])) ?></strong></div>
    <div class="summary-row"><span>Total</span><strong><?= e(rupiah($totServis)) ?></strong></div>
  </div>

  <div class="card">
    <div class="card-title" style="margin-bottom:8px;">Pengeluaran per Kategori</div>
    <?php if ($perKategori): foreach ($perKategori as $k): ?>
      <div class="summary-row"><span><?= e(label_kategori($k['kategori'])) ?> <small>(<?= (int)$k['n'] ?>)</small></span><strong><?= e(rupiah($k['total'])) ?></strong></div>
    <?php endforeach; else: ?>
      <div class="empty">Tidak ada pengeluaran pada periode ini.</div>
    <?php endif; ?>
  </div>
</div>

<div class="card-title" style="margin:8px 0 12px; color:#fff;">Rekap Harian</div>
<div class="table-wrap">
<table class="table">
  <thead>
    <tr>
      <th>Tanggal</th><th class="text-right">Penjualan</th><th class="text-right">Servis</th>
      <th class="text-right">Pemasukan</th><th class="text-right">Pengeluaran</th>
      <th class="text-right">Pembelian Stok</th><th class="text-right">Arus Kas</th>
    </tr>
  </thead>
  <tbody>
    <?php if ($harian): foreach ($harian as $tgl => $h):
        $masuk = $h['penjualan'] + $h['servis'];
        $kas = $masuk - $h['pengeluaran'] - $h['pembelian']; ?>
      <tr>
        <td><?= e(tgl_indo($tgl)) ?></td>
        <td class="text-right"><?= e(rupiah($h['penjualan'])) ?></td>
        <td class="text-right"><?= e(rupiah($h['servis'])) ?></td>
        <td class="text-right"><strong><?= e(rupiah($masuk)) ?></strong></td>
        <td class="text-right"><?= e(rupiah($h['pengeluaran'])) ?></td>
        <td class="text-right"><?= e(rupiah($h['pembelian'])) ?></td>
        <td class="text-right" style="color:<?= $kas >= 0 ? 'var(--ok)' : '#fca5a5' ?>;"><strong><?= e(($kas < 0 ? '− ' : '') . rupiah(abs($kas))) ?></strong></td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="7" class="empty">Tidak ada transaksi pada periode ini.</td></tr>
    <?php endif; ?>
  </tbody>
  <?php if ($harian): ?>
  <tfoot>
    <tr>
      <td style="font-weight:700;">TOTAL</td>
      <td class="text-right"><strong><?= e(rupiah($totPenjualan)) ?></strong></td>
      <td class="text-right"><strong><?= e(rupiah($totServis)) ?></strong></td>
      <td class="text-right"><strong><?= e(rupiah($totPemasukan)) ?></strong></td>
      <td class="text-right"><strong><?= e(rupiah($totPengeluaran)) ?></strong></td>
      <td class="text-right"><strong><?= e(rupiah($totPembelian)) ?></strong></td>
      <td class="text-right"><strong><?= e(($kasBersih < 0 ? '− ' : '') . rupiah(abs($kasBersih))) ?></strong></td>
    </tr>
  </tfoot>
  <?php endif; ?>
</table>
</div>
<p class="muted" style="margin-top:12px; font-size:12px;">Catatan: ini rekap arus kas sederhana, bukan laporan laba rugi. Pembelian stok dihitung sebagai kas keluar pada tanggal pembelian.</p>

<?php require_once '../includes/footer.php'; ?>