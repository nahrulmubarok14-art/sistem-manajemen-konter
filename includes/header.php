<?php
require_once __DIR__ . '/auth.php';

// ---------- Deteksi halaman aktif ----------
$__script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$__rel    = ltrim(substr($__script, strlen(APP_BASE_RAW)), '/');          // contoh: products/index.php
$__seg    = (strpos($__rel, '/') !== false) ? strtok($__rel, '/') : $__rel; // contoh: products

// Menu utama (bar atas) — setiap kelompok mencakup beberapa folder
$nav_utama = [
    ['label' => 'Dashboard',           'ikon' => 'dashboard', 'href' => 'dashboard.php',        'segs' => ['dashboard.php']],
    ['label' => 'Kasir / POS',         'ikon' => 'cart',      'href' => 'pos/pos.php',          'segs' => ['pos', 'customers', 'expenses']],
    ['label' => 'Produk',              'ikon' => 'box',       'href' => 'products/index.php',   'segs' => ['products', 'purchases', 'suppliers']],
    ['label' => 'Servis & Diagnostik', 'ikon' => 'stetho',    'href' => 'repairs/index.php',    'segs' => ['repairs', 'diagnostics', 'adb']]
];
// Sub-menu (baris pil di bawah bar atas): [label, href, awalan path yang dianggap aktif]
$subnav_map = [
    'pos'    => [['Kasir / POS', 'pos/pos.php', ['pos/']], ['Pelanggan', 'customers/index.php', ['customers/']], ['Pengeluaran', 'expenses/index.php', ['expenses/']]],
    'produk' => [['Produk', 'products/index.php', ['products/']], ['Pembelian', 'purchases/index.php', ['purchases/']], ['Supplier', 'suppliers/index.php', ['suppliers/']]],
    'servis' => [['Daftar Servis', 'repairs/index.php', ['repairs/', 'diagnostics/wizard', 'diagnostics/report']], ['Garansi', 'repairs/garansi.php', ['repairs/garansi']], ['Preset Diagnostik', 'diagnostics/presets/index.php', ['diagnostics/presets/']], ['ADB Tools', 'adb/index.php', ['adb/']]],
];
$__kunci = [0 => 'dashboard', 1 => 'pos', 2 => 'produk', 3 => 'servis'];
$grup_aktif = null;
foreach ($nav_utama as $i => $n) {
    if (in_array($__seg, $n['segs'], true)) { $grup_aktif = $__kunci[$i]; break; }
}
$subnav = $grup_aktif && isset($subnav_map[$grup_aktif]) ? $subnav_map[$grup_aktif] : [];

// ---------- Notifikasi (lonceng) ----------
$__batas = 3;
$__st = $conn->prepare("SELECT COUNT(*) AS n FROM products WHERE stok <= ?");
$__st->bind_param("i", $__batas);
$__st->execute();
$notif_stok = (int)$__st->get_result()->fetch_assoc()['n'];

$__st = $conn->prepare("SELECT COUNT(*) AS n FROM repairs WHERE status IN ('masuk','diagnosa','menunggu_konfirmasi','dikerjakan')");
$__st->execute();
$notif_servis = (int)$__st->get_result()->fetch_assoc()['n'];
$notif_total = ($notif_stok > 0 ? 1 : 0) + ($notif_servis > 0 ? 1 : 0);

$__url = function (string $path): string { return BASE_URL . '/' . $path; };
$__nama = $_SESSION['nama'] ?? 'Petugas';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($judul_halaman ?? APP_SUBTITLE) ?> — <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<div class="topbar-wrap no-print">
  <div class="topbar">
    <a class="brand" href="<?= $__url('dashboard.php') ?>">
      <span class="brand-icon"><?= ikon('phone', 18) ?></span>
      <span class="brand-text"><strong><?= e(APP_NAME) ?></strong><small><?= e(APP_SUBTITLE) ?></small></span>
    </a>

    <nav class="topnav">
      <?php foreach ($nav_utama as $i => $n): ?>
        <a class="nav-pill <?= $grup_aktif === $__kunci[$i] ? 'active' : '' ?>" href="<?= $__url($n['href']) ?>">
          <?= ikon($n['ikon'], 16) ?> <?= e($n['label']) ?>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="top-actions">
      <!-- Notifikasi -->
      <div class="dropdown">
        <button type="button" class="icon-btn" data-dropdown aria-label="Notifikasi">
          <?= ikon('bell', 18) ?>
          <?php if ($notif_total > 0): ?><span class="dot-badge"><?= $notif_total ?></span><?php endif; ?>
        </button>
        <div class="dropdown-menu">
          <div class="dm-title">Pemberitahuan</div>
          <a href="<?= $__url('products/index.php') ?>">
            <span>Stok menipis (≤ 3)</span>
            <span class="badge <?= $notif_stok > 0 ? 'badge-warning' : 'badge-success' ?>"><?= $notif_stok ?> produk</span>
          </a>
          <a href="<?= $__url('repairs/index.php') ?>">
            <span>Servis aktif</span>
            <span class="badge"><?= $notif_servis ?> perangkat</span>
          </a>
        </div>
      </div>

      <!-- Akun -->
      <div class="dropdown">
        <button type="button" class="user-btn" data-dropdown>
          <span class="avatar"><?= ikon('user', 14) ?></span>
          <span class="uname"><?= e($__nama) ?></span>
          <?= ikon('chevron', 14) ?>
        </button>
        <div class="dropdown-menu">
          <div class="dm-user"><strong><?= e($__nama) ?></strong><small>Petugas Toko</small></div>
          <a href="<?= $__url('users/profile.php') ?>">Profil Saya</a>
          <a href="<?= $__url('auth/logout.php') ?>">Keluar <?= ikon('logout', 15) ?></a>
        </div>
      </div>

      <!-- Menu lengkap -->
      <div class="dropdown">
        <button type="button" class="icon-btn" data-dropdown aria-label="Menu"><?= ikon('menu', 18) ?></button>
        <div class="dropdown-menu">
          <div class="only-small">
            <div class="dm-title">Menu utama</div>
            <?php foreach ($nav_utama as $i => $n): ?>
              <a class="<?= $grup_aktif === $__kunci[$i] ? 'active' : '' ?>" href="<?= $__url($n['href']) ?>"><?= e($n['label']) ?></a>
            <?php endforeach; ?>
            <div class="dm-sep"></div>
          </div>
          <div class="dm-title">Laporan</div>
           <a class="<?= basename($__rel) === 'rekap.php' ? 'active' : '' ?>" href="<?= $__url('reports/rekap.php') ?>">Rekap Keuangan</a>
          <a class="<?= basename($__rel) === 'penjualan.php' && $__seg === 'reports' ? 'active' : '' ?>" href="<?= $__url('reports/penjualan.php') ?>">Laporan Penjualan</a>
          <a class="<?= basename($__rel) === 'stok.php' ? 'active' : '' ?>" href="<?= $__url('reports/stok.php') ?>">Laporan Stok</a>
          <a class="<?= basename($__rel) === 'pembelian.php' ? 'active' : '' ?>" href="<?= $__url('reports/pembelian.php') ?>">Laporan Pembelian</a>
          <a class="<?= basename($__rel) === 'servis.php' ? 'active' : '' ?>" href="<?= $__url('reports/servis.php') ?>">Laporan Servis</a>
          <div class="dm-sep"></div>
          <div class="dm-title">Pengaturan</div>
          <a class="<?= $__seg === 'users' && basename($__rel) !== 'profile.php' ? 'active' : '' ?>" href="<?= $__url('users/index.php') ?>">Akun Petugas</a>
          <a class="<?= basename($__rel) === 'profile.php' ? 'active' : '' ?>" href="<?= $__url('users/profile.php') ?>">Profil Saya</a>
          <div class="dm-sep"></div>
          <a href="<?= $__url('auth/logout.php') ?>">Keluar <?= ikon('logout', 15) ?></a>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if ($subnav):
    // Satu item aktif saja: yang awalan path-nya paling panjang cocok
    $__terbaik = -1; $__panjang = 0;
    foreach ($subnav as $i => $s) {
        foreach ($s[2] as $awalan) {
            if (strpos($__rel, $awalan) === 0 && strlen($awalan) > $__panjang) { $__terbaik = $i; $__panjang = strlen($awalan); }
        }
    }
?>
<div class="subnav no-print">
  <?php foreach ($subnav as $i => $s): ?>
    <a class="<?= $i === $__terbaik ? 'active' : '' ?>" href="<?= $__url($s[1]) ?>"><?= e($s[0]) ?></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<main class="page">
