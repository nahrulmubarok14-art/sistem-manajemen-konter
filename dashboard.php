<?php
require_once 'includes/header.php';
require_once 'config/database.php';

$judul_halaman = 'Dashboard';

// ---------- Fungsi bantu ----------
function statHari(mysqli $conn, string $tgl): array {
    $st = $conn->prepare("SELECT COUNT(*) AS trx, COALESCE(SUM(total),0) AS total FROM sales WHERE DATE(created_at) = ?");
    $st->bind_param("s", $tgl);
    $st->execute();
    return $st->get_result()->fetch_assoc();
}
function persen(float $baru, float $lama): ?float {
    if ($lama <= 0) return null;
    return ($baru - $lama) / $lama * 100;
}
function teks_persen(?float $p): string {
    if ($p === null) return '';
    return ($p >= 0 ? '+' : '−') . number_format(abs($p), 1, ',', '.') . '%';
}

// ---------- Statistik hari ini vs kemarin ----------
$hariIni  = statHari($conn, date('Y-m-d'));
$kemarin  = statHari($conn, date('Y-m-d', strtotime('-1 day')));
$pPenjualan = persen((float)$hariIni['total'], (float)$kemarin['total']);
$pTransaksi = persen((float)$hariIni['trx'], (float)$kemarin['trx']);

// Servis yang menunggu diagnosa
$st = $conn->prepare("SELECT COUNT(*) AS n FROM repairs WHERE status = 'masuk'");
$st->execute();
$menungguDiagnosa = (int)$st->get_result()->fetch_assoc()['n'];

// ---------- Data grafik 7 hari ----------
$chartLabels = [];
$chartData   = [];
$totalMinggu = 0.0;
$stHari = $conn->prepare("SELECT COALESCE(SUM(total),0) AS total FROM sales WHERE DATE(created_at) = ?");
for ($i = 6; $i >= 0; $i--) {
    $ts  = strtotime("-$i days");
    $tgl = date('Y-m-d', $ts);
    $stHari->bind_param("s", $tgl);
    $stHari->execute();
    $nilai = (float)$stHari->get_result()->fetch_assoc()['total'];
    $chartLabels[] = substr(nama_hari((int)date('w', $ts)), 0, 3);
    $chartData[]   = $nilai;
    $totalMinggu  += $nilai;
}

// ---------- Top 5 produk terlaris ----------
$st = $conn->prepare("
  SELECT nama_produk, SUM(qty) AS total_qty
  FROM sale_items
  GROUP BY nama_produk
  ORDER BY total_qty DESC
  LIMIT 5
");
$st->execute();
$topProduk = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$maksQty = 0;
foreach ($topProduk as $t) { $maksQty = max($maksQty, (int)$t['total_qty']); }

// ---------- Aktivitas terbaru (penjualan + servis) ----------
$aktivitas = [];

$st = $conn->prepare("
  SELECT s.invoice_no, s.total, s.created_at,
         (SELECT nama_produk FROM sale_items WHERE sale_id = s.id ORDER BY id LIMIT 1) AS item_pertama,
         (SELECT COUNT(*) FROM sale_items WHERE sale_id = s.id) AS jml_item
  FROM sales s
  ORDER BY s.created_at DESC, s.id DESC
  LIMIT 5
");
$st->execute();
foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
    $judul = 'Penjualan ' . ($r['item_pertama'] ?? '-');
    if ((int)$r['jml_item'] > 1) $judul .= ' +' . ((int)$r['jml_item'] - 1) . ' lainnya';
    $aktivitas[] = [
        'waktu' => strtotime($r['created_at']), 'ikon' => 'phone', 'judul' => $judul,
        'sub' => 'Transaksi #' . $r['invoice_no'] . ' · ' . date('H.i', strtotime($r['created_at'])),
        'nilai' => (float)$r['total'], 'badge' => 'Selesai', 'kelas' => 'badge-success',
    ];
}

$labelStatus = [
    'masuk' => 'Masuk', 'diagnosa' => 'Diagnosa', 'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
    'dikerjakan' => 'Dikerjakan', 'selesai' => 'Selesai', 'diambil' => 'Diambil', 'batal' => 'Batal',
];
$st = $conn->prepare("
  SELECT ticket_no, device_brand, device_model, status, estimasi_biaya, biaya_akhir, updated_at
  FROM repairs
  ORDER BY updated_at DESC, id DESC
  LIMIT 5
");
$st->execute();
foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
    $kelas = in_array($r['status'], ['selesai', 'diambil'], true) ? 'badge-success' : ($r['status'] === 'batal' ? 'badge-danger' : '');
    $nilai = (float)$r['biaya_akhir'] > 0 ? (float)$r['biaya_akhir'] : (float)$r['estimasi_biaya'];
    $aktivitas[] = [
        'waktu' => strtotime($r['updated_at']), 'ikon' => 'wrench',
        'judul' => 'Servis ' . trim($r['device_brand'] . ' ' . $r['device_model']),
        'sub' => '#' . $r['ticket_no'] . ' · ' . ($labelStatus[$r['status']] ?? $r['status']),
        'nilai' => $nilai, 'badge' => $labelStatus[$r['status']] ?? $r['status'], 'kelas' => $kelas,
    ];
}
usort($aktivitas, function ($a, $b) { return $b['waktu'] <=> $a['waktu']; });
$aktivitas = array_slice($aktivitas, 0, 5);

$namaDepan = explode(' ', trim($_SESSION['nama'] ?? 'Petugas'))[0];
?>

<div class="page-header">
  <div>
    <div class="eyebrow">Ringkasan toko</div>
    <h2><?= e(salam_waktu()) ?>, <?= e($namaDepan) ?></h2>
    <div class="page-sub">Pantau performa konter dan aktivitas operasional hari ini.</div>
  </div>
  <span class="date-chip"><?= ikon('receipt', 16) ?> Hari ini, <?= e(tgl_indo(time())) ?></span>
</div>

<!-- Kartu statistik -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-top"><span class="label">Penjualan hari ini</span><?= ikon('wallet', 18) ?></div>
    <div class="value"><?= e(rupiah($hariIni['total'])) ?></div>
    <div class="stat-foot">
      <span>Dibanding kemarin</span>
      <?php if ($pPenjualan !== null): ?>
        <span class="trend <?= $pPenjualan >= 0 ? 'up' : 'down' ?>"><?= ikon('trend', 13) ?> <?= e(teks_persen($pPenjualan)) ?></span>
      <?php else: ?><span>—</span><?php endif; ?>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-top"><span class="label">Transaksi</span><?= ikon('receipt', 18) ?></div>
    <div class="value"><?= (int)$hariIni['trx'] ?></div>
    <div class="stat-foot">
      <span>Transaksi hari ini</span>
      <?php if ($pTransaksi !== null): ?>
        <span class="trend <?= $pTransaksi >= 0 ? 'up' : 'down' ?>"><?= ikon('trend', 13) ?> <?= e(teks_persen($pTransaksi)) ?></span>
      <?php else: ?><span>—</span><?php endif; ?>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-top"><span class="label">Stok menipis</span><?= ikon('box', 18) ?></div>
    <div class="value"><?= $notif_stok ?> produk</div>
    <div class="stat-foot">
      <span>Stok ≤ 3 unit</span>
      <?php if ($notif_stok > 0): ?>
        <a class="trend warn stat-link" href="products/index.php?urut=stok_asc"><?= ikon('alert', 13) ?> Perhatian</a>
      <?php else: ?><span class="trend up">Aman</span><?php endif; ?>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-top"><span class="label">Servis aktif</span><?= ikon('wrench', 18) ?></div>
    <div class="value"><?= $notif_servis ?> perangkat</div>
    <div class="stat-foot">
      <span><?= $menungguDiagnosa ?> menunggu diagnostik</span>
      <a class="stat-link" href="repairs/index.php"><?= ikon('arrow-up', 12) ?> Lihat servis</a>
    </div>
  </div>
</div>

<div class="dash-grid">
  <div>
    <!-- Ringkasan penjualan -->
    <div class="card">
      <div class="card-head">
        <div>
          <div class="card-title">Ringkasan penjualan</div>
          <div class="card-sub">Performa penjualan selama 7 hari terakhir</div>
        </div>
        <span class="badge">7 hari terakhir</span>
      </div>
      <div class="chart-box"><canvas id="chartPenjualan"></canvas></div>
      <div class="chart-foot">
        <span>Total penjualan 7 hari terakhir</span>
        <strong><?= e(rupiah($totalMinggu)) ?></strong>
      </div>
    </div>

    <!-- Aktivitas terbaru -->
    <div class="card">
      <div class="card-head">
        <div>
          <div class="card-title">Aktivitas terbaru</div>
          <div class="card-sub">Transaksi dan layanan yang baru diperbarui</div>
        </div>
        <a class="stat-link" href="reports/penjualan.php">Lihat semua <?= ikon('arrow-right', 14) ?></a>
      </div>
      <?php if (!$aktivitas): ?>
        <div class="empty">Belum ada aktivitas.</div>
      <?php else: foreach ($aktivitas as $a): ?>
        <div class="list-row">
          <div class="list-ico"><?= ikon($a['ikon'], 18) ?></div>
          <div class="list-main"><strong><?= e($a['judul']) ?></strong><small><?= e($a['sub']) ?></small></div>
          <div class="list-end">
            <span><?= e(rupiah($a['nilai'])) ?></span>
            <span class="badge <?= e($a['kelas']) ?>"><?= e($a['badge']) ?></span>
          </div>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

  <div>
    <!-- Akses cepat -->
    <div class="card">
      <div class="card-title">Akses cepat</div>
      <div class="card-sub" style="margin-bottom:14px;">Fitur yang sering digunakan</div>
      <a class="quick-link" href="pos/pos.php">
        <span class="list-ico"><?= ikon('cart', 18) ?></span>
        <span class="list-main"><strong>Transaksi baru</strong><small>Buka kasir / POS</small></span><?= ikon('arrow-up', 14) ?>
      </a>
      <a class="quick-link" href="repairs/create.php">
        <span class="list-ico"><?= ikon('stetho', 18) ?></span>
        <span class="list-main"><strong>Diagnostik perangkat</strong><small>Buat tiket &amp; periksa kondisi HP</small></span><?= ikon('arrow-up', 14) ?>
      </a>
      <a class="quick-link" href="products/create.php">
        <span class="list-ico"><?= ikon('plus-box', 18) ?></span>
        <span class="list-main"><strong>Tambah produk</strong><small>Kelola inventaris toko</small></span><?= ikon('arrow-up', 14) ?>
      </a>
      <a class="quick-link" href="purchases/create.php">
        <span class="list-ico"><?= ikon('box', 18) ?></span>
        <span class="list-main"><strong>Pembelian baru</strong><small>Catat stok dari supplier</small></span><?= ikon('arrow-up', 14) ?>
      </a>
    </div>

    <!-- Top 5 produk -->
    <div class="card">
      <div class="card-title">Top 5 produk terlaris</div>
      <div class="card-sub" style="margin-bottom:16px;">Berdasarkan jumlah terjual</div>
      <?php if (!$topProduk): ?>
        <div class="empty">Belum ada penjualan.</div>
      <?php else: foreach ($topProduk as $t):
          $lebar = $maksQty > 0 ? round($t['total_qty'] / $maksQty * 100) : 0; ?>
        <div class="bar-row">
          <div class="bar-label"><span><?= e($t['nama_produk']) ?></span><strong><?= (int)$t['total_qty'] ?></strong></div>
          <div class="bar-track"><div class="bar-fill" style="width: <?= (int)$lebar ?>%;"></div></div>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function () {
  var kanvas = document.getElementById('chartPenjualan');
  if (typeof Chart === 'undefined') {
    kanvas.parentNode.innerHTML = '<div class="empty">Grafik tidak dapat dimuat (butuh koneksi internet untuk Chart.js).</div>';
    return;
  }
  var data = <?= json_encode($chartData) ?>;
  var warna = data.map(function (_, i) { return i === data.length - 1 ? 'rgba(255,255,255,.92)' : 'rgba(255,255,255,.38)'; });
  Chart.defaults.color = '#d4d4d8';
  Chart.defaults.font.family = "'Plus Jakarta Sans','Segoe UI',sans-serif";
  new Chart(kanvas, {
    type: 'bar',
    data: {
      labels: <?= json_encode($chartLabels) ?>,
      datasets: [{ data: data, backgroundColor: warna, borderRadius: 10, borderSkipped: false, maxBarThickness: 46 }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: function (c) { return 'Rp ' + c.parsed.y.toLocaleString('id-ID'); } } }
      },
      scales: {
        x: { grid: { display: false }, border: { display: false } },
        y: { display: false, beginAtZero: true }
      }
    }
  });
})();
</script>

<?php require_once 'includes/footer.php'; ?>
