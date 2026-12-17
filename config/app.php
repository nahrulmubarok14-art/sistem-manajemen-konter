<?php
// config/app.php — pengaturan umum aplikasi, dimuat otomatis oleh config/database.php
date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'Samawi Phone');
define('APP_SUBTITLE', 'Sistem Manajemen Konter');
define('APP_ALAMAT', 'Jl. Contoh No. 123, Kediri');   // tampil di struk & nota
define('APP_TELP', '0812-3456-7890');

// ---- BASE_URL otomatis: aplikasi boleh ditaruh di folder dengan nama apa saja ----
$__docRoot = rtrim(str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$__appRoot = rtrim(str_replace('\\', '/', (string)realpath(__DIR__ . '/..')), '/');
$__rel = '';
if ($__docRoot !== '' && stripos($__appRoot, $__docRoot) === 0) {
    $__rel = substr($__appRoot, strlen($__docRoot));      // contoh: /sistem-manajemen-konter
}
define('APP_BASE_RAW', $__rel);                                                   // tanpa encoding
define('BASE_URL', implode('/', array_map('rawurlencode', explode('/', $__rel)))); // aman untuk href/Location
unset($__docRoot, $__appRoot, $__rel);

// ---- Fungsi bantu tampilan ----
function e($teks): string {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka): string {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function nama_bulan(int $m): string {
    $b = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return $b[$m] ?? '';
}

function nama_hari(int $w): string {   // 0 = Minggu
    $h = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    return $h[$w] ?? '';
}

// 22 Oktober 2026 (opsional + jam)
function tgl_indo($tanggal, bool $denganJam = false): string {
    $t = is_numeric($tanggal) ? (int)$tanggal : strtotime((string)$tanggal);
    if (!$t) return '-';
    $s = (int)date('j', $t) . ' ' . nama_bulan((int)date('n', $t)) . ' ' . date('Y', $t);
    return $denganJam ? $s . ' ' . date('H.i', $t) : $s;
}

function salam_waktu(): string {
    $j = (int)date('G');
    if ($j < 11) return 'Selamat pagi';
    if ($j < 15) return 'Selamat siang';
    if ($j < 18) return 'Selamat sore';
    return 'Selamat malam';
}

// Status stok: [label, kelas badge]
function status_stok(int $stok): array {
    if ($stok <= 0) return ['Habis', 'badge-danger'];
    if ($stok <= 3) return ['Menipis', 'badge-warning'];
    return ['Tersedia', 'badge-success'];
}

// Ikon garis (SVG inline, 24x24)
function ikon(string $nama, int $ukuran = 18): string {
    $p = [
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'cart'      => '<circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/><path d="M2 3h3l2.7 12.4a1 1 0 0 0 1 .8h8.9a1 1 0 0 0 1-.8L20 7H6"/>',
        'box'       => '<path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>',
        'wrench'    => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
        'bell'      => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'menu'      => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'chevron'   => '<path d="m6 9 6 6 6-6"/>',
        'phone'     => '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>',
        'arrow-up'  => '<path d="M7 17 17 7M8 7h9v9"/>',
        'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'wallet'    => '<path d="M3 7a2 2 0 0 1 2-2h13v4"/><path d="M3 7v11a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-8a1 1 0 0 0-1-1H5a2 2 0 0 1-2-2z"/><circle cx="16.5" cy="14" r="1"/>',
        'receipt'   => '<path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
        'trend'     => '<path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'alert'     => '<path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/>',
        'stetho'    => '<path d="M6 3v6a4 4 0 0 0 8 0V3"/><path d="M10 13v2a5 5 0 0 0 10 0v-2"/><circle cx="20" cy="11" r="2"/>',
        'plus-box'  => '<path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="M12 9v6M9 12h6"/>',
        'search'    => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
    ];
    $d = $p[$nama] ?? '';
    return '<svg class="ikon" width="'.$ukuran.'" height="'.$ukuran.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>';
}
