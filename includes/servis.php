<?php
// includes/servis.php — aturan status servis, nomor nota, dan pembuatan Nota Servis (PDF/HTML)

const GARANSI_SYARAT_DEFAULT = "1. Garansi hanya berlaku untuk kerusakan yang sama dengan yang diperbaiki.\n2. Garansi gugur bila perangkat terkena air, jatuh/terbentur, atau dibuka/diperbaiki oleh pihak lain.\n3. Label/segel garansi tidak boleh rusak atau dilepas.\n4. Klaim wajib membawa nota servis ini.";
// Cadangan bila konstanta belum ditambahkan di config/app.php
if (!defined('APP_ALAMAT')) define('APP_ALAMAT', '-');
if (!defined('APP_TELP'))   define('APP_TELP', '-');

function servis_label(string $status): string {
    return ucwords(str_replace('_', ' ', $status));
}

// Status berikutnya yang boleh dipilih dari setiap status.
// 'diambil' tidak ada di sini: hanya terjadi lewat Terima Pembayaran (repairs/bayar_proses.php).
function servis_transisi(): array {
    return [
        'masuk'               => ['diagnosa', 'menunggu_konfirmasi', 'batal'],
        'diagnosa'            => ['menunggu_konfirmasi', 'batal'],
        'menunggu_konfirmasi' => ['diagnosa', 'dikerjakan', 'batal'],
        'dikerjakan'          => ['selesai', 'batal'],
        'selesai'             => ['dikerjakan'],
        'diambil'             => [],
        'batal'               => [],
    ];
}

function servis_terkunci(string $status): bool {
    return in_array($status, ['diambil', 'batal'], true);
}

function servis_badge_kelas(string $status): string {
    if (in_array($status, ['selesai', 'diambil'], true)) return 'badge-success';
    if ($status === 'batal') return 'badge-danger';
    if ($status === 'menunggu_konfirmasi') return 'badge-warning';
    if (in_array($status, ['diagnosa', 'dikerjakan'], true)) return 'badge-info';
    return '';
}

function label_klaim(string $s): string {
    $m = ['belum_diklaim' => 'Belum diklaim', 'diproses' => 'Diproses', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'selesai' => 'Selesai'];
    return $m[$s] ?? $s;
}

function label_metode(string $m): string {
    return $m === 'qris' ? 'QRIS' : 'Cash';
}

// [nomor nota, nomor garansi] dengan akhiran yang sama
function buat_nomor_nota(): array {
    $suf = strtoupper(substr(uniqid(), -4));
    $tgl = date('Ymd');
    return ['NS-' . $tgl . '-' . $suf, 'GR-' . $tgl . '-' . $suf];
}

// Muat Dompdf bila ada (tools/dompdf atau vendor). Mengembalikan true jika siap dipakai.
function dompdf_muat(): bool {
    if (class_exists('Dompdf\Dompdf')) return true;
    $kandidat = [
        __DIR__ . '/../tools/dompdf/autoload.inc.php',
        __DIR__ . '/../tools/dompdf/dompdf/autoload.inc.php',
        __DIR__ . '/../tools/dompdf/vendor/autoload.php',
        __DIR__ . '/../vendor/autoload.php',
    ];
    foreach ($kandidat as $f) {
        if (is_file($f)) {
            require_once $f;
            if (class_exists('Dompdf\Dompdf')) return true;
        }
    }
    return false;
}

// Data lengkap tiket + pembayaran + garansi (null bila tiket tidak ada)
function nota_servis_data(mysqli $conn, int $repairId): ?array {
    $st = $conn->prepare("
        SELECT r.*, c.nama AS nama_pelanggan, c.telepon AS telepon_pelanggan,
               t.nama AS nama_teknisi,
               p.id AS payment_id, p.nota_no, p.metode_bayar, p.total AS total_bayar, p.bayar, p.kembalian,
               p.created_at AS tgl_bayar, up.nama AS nama_petugas_bayar,
               w.id AS warranty_id, w.garansi_no, w.lama_hari, w.tanggal_mulai, w.tanggal_berakhir,
               w.syarat, w.status_klaim
        FROM repairs r
        JOIN customers c ON c.id = r.customer_id
        LEFT JOIN users t ON t.id = r.technician_id
        LEFT JOIN service_payments p ON p.repair_id = r.id
        LEFT JOIN users up ON up.id = p.user_id
        LEFT JOIN service_warranties w ON w.repair_id = r.id
        WHERE r.id = ?
    ");
    $st->bind_param("i", $repairId);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    return $row ?: null;
}

// HTML Nota Servis. $pdf=true: untuk Dompdf (tanpa tombol, tata letak tabel).
function nota_servis_html(array $d, bool $pdf, string $info = ''): string {
    ob_start(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Nota Servis <?= e($d['nota_no']) ?></title>
<style>
  @page { margin: 12mm; }
  body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 11px; color: #111; <?= $pdf ? '' : 'max-width: 560px; margin: 20px auto; padding: 0 12px;' ?> }
  h1 { font-size: 18px; margin: 0; }
  h2 { font-size: 13px; margin: 14px 0 6px; border-bottom: 1px solid #999; padding-bottom: 3px; }
  table { width: 100%; border-collapse: collapse; }
  td, th { padding: 3px 0; vertical-align: top; text-align: left; }
  .r { text-align: right; }
  .c { text-align: center; }
  .muted { color: #555; }
  .box { border: 1px solid #333; padding: 8px 10px; margin-top: 6px; }
  .total td { font-weight: bold; font-size: 13px; border-top: 1px solid #333; padding-top: 6px; }
  .toolbar { text-align: center; margin: 16px 0; }
  .toolbar a, .toolbar button { padding: 8px 14px; margin: 3px; border: 0; border-radius: 4px; background: #333; color: #fff; text-decoration: none; cursor: pointer; font-size: 12px; }
  .info { background: #fff7d6; border: 1px solid #e0c44f; padding: 6px 10px; margin-bottom: 10px; font-size: 11px; }
  @media print { .toolbar, .info { display: none; } }
</style>
</head>
<body>
<?php if (!$pdf && $info !== ''): ?><div class="info"><?= e($info) ?></div><?php endif; ?>

<table>
  <tr>
    <td>
      <h1><?= e(APP_NAME) ?></h1>
      <div class="muted"><?= e(APP_SUBTITLE) ?></div>
      <div class="muted"><?= e(APP_ALAMAT) ?> · Telp <?= e(APP_TELP) ?></div>
    </td>
    <td class="r">
      <div style="font-size:15px; font-weight:bold;">NOTA SERVIS</div>
      <div><?= e($d['nota_no']) ?></div>
      <div class="muted"><?= e(tgl_indo($d['tgl_bayar'], true)) ?></div>
    </td>
  </tr>
</table>

<h2>Data Servis</h2>
<table>
  <tr><td style="width:28%;">No. Tiket</td><td>: <?= e($d['ticket_no']) ?></td></tr>
  <tr><td>Pelanggan</td><td>: <?= e($d['nama_pelanggan']) ?> (<?= e($d['telepon_pelanggan']) ?>)</td></tr>
  <tr><td>Perangkat</td><td>: <?= e(trim($d['device_brand'] . ' ' . $d['device_model'])) ?></td></tr>
  <tr><td>IMEI</td><td>: <?= e($d['imei'] ?: '-') ?></td></tr>
  <tr><td>Tanggal masuk</td><td>: <?= e(tgl_indo($d['created_at'])) ?></td></tr>
  <tr><td>Keluhan</td><td>: <?= e($d['keluhan']) ?></td></tr>
  <?php if (!empty($d['catatan_teknisi'])): ?>
  <tr><td>Hasil pengerjaan</td><td>: <?= nl2br(e($d['catatan_teknisi'])) ?></td></tr>
  <?php endif; ?>
</table>

<h2>Pembayaran</h2>
<table>
  <tr><td>Biaya servis</td><td class="r"><?= e(rupiah($d['total_bayar'])) ?></td></tr>
  <tr><td>Metode</td><td class="r"><?= e(label_metode($d['metode_bayar'])) ?></td></tr>
  <tr><td>Dibayar</td><td class="r"><?= e(rupiah($d['bayar'])) ?></td></tr>
  <tr><td>Kembalian</td><td class="r"><?= e(rupiah($d['kembalian'])) ?></td></tr>
  <tr class="total"><td>TOTAL</td><td class="r"><?= e(rupiah($d['total_bayar'])) ?></td></tr>
</table>

<h2>Garansi Servis</h2>
<?php if (!empty($d['warranty_id'])): ?>
  <div class="box">
    <table>
      <tr><td style="width:28%;">No. Garansi</td><td>: <?= e($d['garansi_no']) ?></td></tr>
      <tr><td>Lama garansi</td><td>: <?= (int)$d['lama_hari'] ?> hari</td></tr>
      <tr><td>Berlaku</td><td>: <?= e(tgl_indo($d['tanggal_mulai'])) ?> s/d <?= e(tgl_indo($d['tanggal_berakhir'])) ?></td></tr>
    </table>
    <div style="margin-top:6px;"><strong>Syarat &amp; ketentuan:</strong><br><?= nl2br(e($d['syarat'] ?? '')) ?></div>
  </div>
<?php else: ?>
  <div class="muted">Tanpa garansi.</div>
<?php endif; ?>

<table style="margin-top:26px;">
  <tr>
    <td class="c" style="width:50%;">Pelanggan<br><br><br><br>( <?= e($d['nama_pelanggan']) ?> )</td>
    <td class="c">Petugas<br><br><br><br>( <?= e($d['nama_petugas_bayar'] ?? '-') ?> )</td>
  </tr>
</table>
<p class="c muted" style="margin-top:16px;">Terima kasih atas kepercayaan Anda.</p>

<?php if (!$pdf): ?>
<div class="toolbar">
  <button onclick="window.print()">Cetak</button>
  <a href="detail.php?id=<?= (int)$d['id'] ?>">Kembali ke tiket</a>
</div>
<?php endif; ?>
</body>
</html>
<?php
    return ob_get_clean();
}