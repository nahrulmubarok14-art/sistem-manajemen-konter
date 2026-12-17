<?php
// includes/adb.php — pustaka ADB. TANPA database/session.
// Dipakai oleh server (mode 'local') dan oleh Agen ADB di PC kasir (mode 'agent').
require_once __DIR__ . '/../config/adb.php';
if (!defined('ADB_MAX_FILE_MB')) define('ADB_MAX_FILE_MB', 200);   // batas ukuran berkas push/pull

// ------------------------------------------------------------
// Dasar
// ------------------------------------------------------------
function adb_secret_valid(): bool {
    return is_string(ADB_SECRET) && strlen(ADB_SECRET) >= 32 && strpos(ADB_SECRET, 'GANTI-') !== 0;
}

function adb_path(): ?string {
    if (ADB_PATH !== '' && is_file(ADB_PATH)) return ADB_PATH;
    foreach ([__DIR__ . '/../tools/platform-tools/adb.exe', __DIR__ . '/../tools/platform-tools/adb'] as $p) {
        if (is_file($p)) return realpath($p);
    }
    return null;
}

function adb_s(?string $serial): array {
    return $serial ? ['-s', $serial] : [];
}

// Menjalankan adb TANPA shell (argumen berupa array, tidak ada penyambungan string).
// Keluaran ditulis ke berkas sementara agar timeout bekerja di Windows maupun Linux.
function adb_jalankan(array $args, int $timeout = 20): array {
    $adb = adb_path();
    if ($adb === null) return ['ok' => false, 'kode' => -1, 'output' => 'adb tidak ditemukan di folder tools/platform-tools.'];
    if (!function_exists('proc_open')) return ['ok' => false, 'kode' => -1, 'output' => 'Fungsi proc_open dinonaktifkan di PHP ini.'];

    $cmd  = array_merge([$adb], array_map('strval', $args));
    $tmp  = tempnam(sys_get_temp_dir(), 'adb');
    $desc = [0 => ['pipe', 'r'], 1 => ['file', $tmp, 'w'], 2 => ['file', $tmp, 'a']];
    $proc = @proc_open($cmd, $desc, $pipes, null, null, ['bypass_shell' => true]);
    if (!is_resource($proc)) {
        @unlink($tmp);
        return ['ok' => false, 'kode' => -1, 'output' => 'Gagal menjalankan adb.'];
    }
    fclose($pipes[0]);

    $kode = -1; $habis = false; $mulai = microtime(true);
    while (true) {
        $st = proc_get_status($proc);
        if (!$st['running']) { $kode = (int)$st['exitcode']; break; }
        if (microtime(true) - $mulai > $timeout) { $habis = true; proc_terminate($proc); break; }
        usleep(50000);
    }
    proc_close($proc);

    $out = (string)@file_get_contents($tmp, false, null, 0, 3000000);
    @unlink($tmp);
    $out = str_replace("\r\n", "\n", $out);
    if ($habis) $out .= "\n[Waktu habis setelah {$timeout} detik]";
    return ['ok' => (!$habis && $kode === 0), 'kode' => $kode, 'output' => $out];
}

function adb_potong(string $teks, int $maks = 4000): string {
    return mb_strlen($teks) > $maks ? mb_substr($teks, 0, $maks) . '…' : $teks;
}

// ------------------------------------------------------------
// Validasi masukan
// ------------------------------------------------------------
function adb_valid_serial(string $s): bool {
    return (bool)preg_match('/^[A-Za-z0-9._:\-]{3,64}$/', $s);
}

function adb_valid_paket(string $p): bool {
    return strlen($p) <= 150 && (bool)preg_match('/^[A-Za-z][A-Za-z0-9_]*(\.[A-Za-z0-9_]+)+$/', $p);
}

function adb_valid_path(string $p): bool {
    // Hanya di bawah /sdcard; tanpa tanda kutip/metakarakter shell; tanpa segmen '.' atau '..'
    if (strlen($p) > 300 || !preg_match('#^/sdcard(/[A-Za-z0-9._ \-()+,@]+)*/?$#', $p)) return false;
    foreach (explode('/', trim($p, '/')) as $seg) { if ($seg === '.' || $seg === '..') return false; }
    return true;
}

function adb_norm_path(string $p): string {
    $p = rtrim($p, '/');
    return $p === '' ? '/sdcard' : $p;
}

function adb_valid_nama_berkas(string $n): bool {
    return (bool)preg_match('/^[A-Za-z0-9._ \-()+,@]{1,120}$/', $n) && !preg_match('/^\.+$/', $n);
}

function adb_ip_privat(string $ip): bool {
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) return false;
    $n = ip2long($ip);
    return ($n & 0xFF000000) === 0x0A000000        // 10.0.0.0/8
        || ($n & 0xFFF00000) === 0xAC100000        // 172.16.0.0/12
        || ($n & 0xFFFF0000) === 0xC0A80000;       // 192.168.0.0/16
}

// "192.168.1.20:5555" — hanya jaringan lokal (privat), port 1024-65535
function adb_valid_hostport(string $hp): bool {
    if (!preg_match('/^(\d{1,3}(?:\.\d{1,3}){3}):(\d{4,5})$/', $hp, $m)) return false;
    return adb_ip_privat($m[1]) && (int)$m[2] >= 1024 && (int)$m[2] <= 65535;
}

// Daftar perintah shell yang diizinkan (pola atas perintah yang sudah dinormalkan)
function adb_shell_allowlist(): array {
    return [
        '#^getprop( [A-Za-z0-9._\-]{1,80})?$#',
        '#^dumpsys (battery|meminfo|cpuinfo|display|thermalservice)$#',
        '#^df( -h)?$#',
        '#^uptime$#',
        '#^date$#',
        '#^wm (size|density)$#',
        '#^pm list packages( -3| -s)?$#',
        '#^cat /proc/(cpuinfo|meminfo|version)$#',
        '#^ls( -l| -la)?( /sdcard(/[A-Za-z0-9._\-]+)*)?$#',
    ];
}

// Mengembalikan [bool lolos, string perintah-ternormalisasi]
function adb_shell_valid(string $perintah): array {
    $p = trim(preg_replace('/\s+/', ' ', $perintah));
    if ($p === '' || strlen($p) > 120 || !preg_match('#^[A-Za-z0-9._\-/ ]+$#', $p) || strpos($p, '..') !== false) return [false, ''];
    foreach (adb_shell_allowlist() as $re) {
        if (preg_match($re, $p)) return [true, $p];
    }
    return [false, ''];
}

// Seperti adb_jalankan, tetapi stdout (biner) ditulis ke $berkasOut; stderr dipisah.
function adb_jalankan_ke_berkas(array $args, string $berkasOut, int $timeout = 30): array {
    $adb = adb_path();
    if ($adb === null || !function_exists('proc_open')) return ['ok' => false, 'err' => 'adb/proc_open tidak tersedia.'];
    $err  = tempnam(sys_get_temp_dir(), 'adbe');
    $desc = [0 => ['pipe', 'r'], 1 => ['file', $berkasOut, 'w'], 2 => ['file', $err, 'w']];
    $proc = @proc_open(array_merge([$adb], array_map('strval', $args)), $desc, $pipes, null, null, ['bypass_shell' => true]);
    if (!is_resource($proc)) { @unlink($err); return ['ok' => false, 'err' => 'Gagal menjalankan adb.']; }
    fclose($pipes[0]);
    $kode = -1; $habis = false; $mulai = microtime(true);
    while (true) {
        $st = proc_get_status($proc);
        if (!$st['running']) { $kode = (int)$st['exitcode']; break; }
        if (microtime(true) - $mulai > $timeout) { $habis = true; proc_terminate($proc); break; }
        usleep(50000);
    }
    proc_close($proc);
    $pesan = trim((string)@file_get_contents($err, false, null, 0, 2000));
    @unlink($err);
    return ['ok' => (!$habis && $kode === 0), 'err' => $habis ? 'Waktu habis.' : $pesan];
}

function adb_bersihkan(string $p): void {
    if (is_dir($p)) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($p, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) { $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname()); }
        @rmdir($p);
    } else {
        @unlink($p);
    }
}

// ------------------------------------------------------------
// Perangkat & informasi
// ------------------------------------------------------------
function adb_perangkat(): array {
    $r = adb_jalankan(['devices', '-l'], 15);
    $daftar = [];
    foreach (explode("\n", $r['output']) as $baris) {
        $baris = trim($baris);
        if ($baris === '' || stripos($baris, 'List of devices') === 0 || $baris[0] === '*') continue;
        if (preg_match('/^(\S+)\s+(device|unauthorized|offline|recovery|bootloader|sideload|no permissions)\b(.*)$/i', $baris, $m)) {
            $model = preg_match('/model:(\S+)/', $m[3], $mm) ? str_replace('_', ' ', $mm[1]) : '';
            $daftar[] = ['serial' => $m[1], 'status' => strtolower($m[2]), 'model' => $model];
        }
    }
    return $daftar;
}

function adb_prop(string $serial, string $prop): string {
    $r = adb_jalankan(array_merge(adb_s($serial), ['shell', 'getprop', $prop]), 10);
    return trim($r['output']);
}

function adb_info(string $serial): array {
    $props = [
        'Merek'            => 'ro.product.brand',
        'Model'            => 'ro.product.model',
        'Versi Android'    => 'ro.build.version.release',
        'Level API (SDK)'  => 'ro.build.version.sdk',
        'Arsitektur CPU'   => 'ro.product.cpu.abi',
        'Build'            => 'ro.build.display.id',
        'Patch Keamanan'   => 'ro.build.version.security_patch',
    ];
    $info = ['Serial' => $serial];
    foreach ($props as $label => $p) { $info[$label] = adb_prop($serial, $p) ?: '-'; }

    $b = adb_jalankan(array_merge(adb_s($serial), ['shell', 'dumpsys', 'battery']), 15)['output'];
    if (preg_match('/level:\s*(\d+)/', $b, $m))       $info['Baterai'] = $m[1] . '%';
    if (preg_match('/temperature:\s*(\d+)/', $b, $m)) $info['Suhu baterai'] = number_format($m[1] / 10, 1) . ' °C';
    if (preg_match('/status:\s*(\d+)/', $b, $m)) {
        $s = [2 => 'Mengisi daya', 3 => 'Tidak mengisi', 4 => 'Tidak mengisi', 5 => 'Penuh'];
        $info['Status daya'] = $s[(int)$m[1]] ?? 'Tidak diketahui';
    }
    return $info;
}

function adb_daftar_paket(string $serial, string $filter = 'user'): array {
    $args = array_merge(adb_s($serial), ['shell', 'pm', 'list', 'packages']);
    if ($filter === 'user') $args[] = '-3';
    $r = adb_jalankan($args, 30);
    $hasil = [];
    foreach (explode("\n", $r['output']) as $baris) {
        if (preg_match('/^package:(\S+)$/', trim($baris), $m) && adb_valid_paket($m[1])) $hasil[] = $m[1];
    }
    sort($hasil);
    return $hasil;
}

// ------------------------------------------------------------
// Berkas, shell, logcat, nirkabel, layar
// ------------------------------------------------------------
function adb_ls(string $serial, string $path): array {
    $path = adb_norm_path($path);
    // $path sudah lolos adb_valid_path(): tidak memuat tanda kutip/metakarakter, jadi aman dalam tanda kutip tunggal
    $r = adb_jalankan(array_merge(adb_s($serial), ['shell', "ls -l '" . $path . "'"]), 20);
    $item = [];
    foreach (explode("\n", $r['output']) as $baris) {
        $baris = rtrim($baris);
        if (preg_match('/^([\-dl])[rwxsStT\-]{9}\.?\s+\d+\s+\S+\s+\S+\s+(?:(\d+)\s+)?\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}\s+(.+)$/', $baris, $m)) {
            $nama = preg_replace('/ -> .*$/', '', $m[3]);
            $item[] = ['nama' => $nama, 'tipe' => $m[1] === 'd' ? 'dir' : ($m[1] === 'l' ? 'link' : 'file'), 'ukuran' => (int)($m[2] ?? 0)];
        }
    }
    usort($item, function ($a, $b) {
        if ($a['tipe'] === 'dir' && $b['tipe'] !== 'dir') return -1;
        if ($a['tipe'] !== 'dir' && $b['tipe'] === 'dir') return 1;
        return strcasecmp($a['nama'], $b['nama']);
    });
    $ok = $r['ok'] || $item;
    return ['ok' => (bool)$ok, 'pesan' => $ok ? 'OK' : 'Folder tidak dapat dibuka.',
            'data' => ['path' => $path, 'item' => $item, 'mentah' => $item ? '' : adb_potong(trim($r['output']), 500)]];
}

function adb_tarik(string $serial, string $path): array {
    $nama = basename($path);
    if (!adb_valid_nama_berkas($nama)) return ['ok' => false, 'pesan' => 'Nama berkas tidak valid.', 'data' => null];
    $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'konter_' . bin2hex(random_bytes(8)) . '.bin';
    $r = adb_jalankan(array_merge(adb_s($serial), ['pull', $path, $tmp]), 300);
    if (!$r['ok'] || !is_file($tmp)) {
        adb_bersihkan($tmp);
        return ['ok' => false, 'pesan' => 'Gagal mengambil berkas (hanya berkas, bukan folder).', 'data' => ['output' => adb_potong(trim($r['output']), 500)]];
    }
    if (filesize($tmp) > ADB_MAX_FILE_MB * 1048576) {
        @unlink($tmp);
        return ['ok' => false, 'pesan' => 'Berkas melebihi batas ' . ADB_MAX_FILE_MB . ' MB.', 'data' => null];
    }
    return ['ok' => true, 'pesan' => 'Berkas siap diunduh.', 'data' => ['nama' => $nama],
            'berkas' => ['path' => $tmp, 'nama' => $nama, 'tipe' => 'application/octet-stream']];
}

function adb_dorong(string $serial, string $tmp, string $tujuan, string $nama): array {
    $remote = adb_norm_path($tujuan) . '/' . $nama;
    $r = adb_jalankan(array_merge(adb_s($serial), ['push', $tmp, $remote]), 300);
    $ok = $r['ok'] && stripos($r['output'], 'pushed') !== false;
    return ['ok' => $ok, 'pesan' => $ok ? "Berkas dikirim ke $remote" : 'Pengiriman gagal.', 'data' => ['output' => adb_potong(trim($r['output']), 500)]];
}

function adb_logcat(string $serial, int $baris, string $level, string $buffer, string $cari): array {
    $r = adb_jalankan(array_merge(adb_s($serial), ['logcat', '-d', '-v', 'threadtime', '-b', $buffer, '-t', (string)$baris, '*:' . $level]), 40);
    $teks = $r['output'];
    if ($cari !== '') {
        $baru = [];
        foreach (explode("\n", $teks) as $b) { if (stripos($b, $cari) !== false) $baru[] = $b; }
        $teks = implode("\n", $baru);
    }
    return ['ok' => $r['ok'], 'pesan' => $r['ok'] ? 'OK' : 'Logcat gagal.', 'data' => ['teks' => adb_potong($teks, 200000), 'baris' => substr_count($teks, "\n") + ($teks !== '' ? 1 : 0)]];
}

function adb_screenshot(string $serial): array {
    $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'konter_' . bin2hex(random_bytes(8)) . '.png';
    $r = adb_jalankan_ke_berkas(array_merge(adb_s($serial), ['exec-out', 'screencap', '-p']), $tmp, 30);
    if (!$r['ok'] || !is_file($tmp) || @file_get_contents($tmp, false, null, 0, 4) !== "\x89PNG") {
        adb_bersihkan($tmp);
        return ['ok' => false, 'pesan' => 'Screenshot gagal. ' . adb_potong($r['err'] ?? '', 200), 'data' => null];
    }
    $nama = 'screenshot-' . date('Ymd-His') . '.png';
    return ['ok' => true, 'pesan' => 'Screenshot diambil.', 'data' => ['nama' => $nama],
            'berkas' => ['path' => $tmp, 'nama' => $nama, 'tipe' => 'image/png']];
}

function adb_nirkabel_ip(string $serial): array {
    $r = adb_jalankan(array_merge(adb_s($serial), ['shell', 'ip', '-f', 'inet', 'addr', 'show', 'wlan0']), 15);
    $ip = preg_match('/inet\s+(\d{1,3}(?:\.\d{1,3}){3})/', $r['output'], $m) ? $m[1] : '';
    return ['ok' => $ip !== '', 'pesan' => $ip !== '' ? "IP Wi-Fi HP: $ip" : 'IP tidak ditemukan (HP belum tersambung Wi-Fi?).', 'data' => ['ip' => $ip]];
}

// ------------------------------------------------------------
// Daftar aksi (dipakai server untuk memberi izin DAN agen untuk memeriksa ulang)
// ------------------------------------------------------------
function adb_aksi_daftar(): array {
    return [
        'devices'   => ['label' => 'Daftar perangkat',        'destruktif' => false, 'log' => false, 'serial' => false],
        'info'      => ['label' => 'Info perangkat',          'destruktif' => false, 'log' => false, 'serial' => true],
        'packages'  => ['label' => 'Daftar aplikasi',         'destruktif' => false, 'log' => false, 'serial' => true],
        'install'   => ['label' => 'Pasang aplikasi (APK)',   'destruktif' => false, 'log' => true,  'serial' => true],
        'uninstall' => ['label' => 'Hapus aplikasi',          'destruktif' => true,  'log' => true,  'serial' => true],
        'reboot'    => ['label' => 'Reboot / mode khusus',    'destruktif' => true,  'log' => true,  'serial' => true],
        'scan'      => ['label' => 'Scan diagnostik',         'destruktif' => false, 'log' => true,  'serial' => false],
        'ls'             => ['label' => 'Lihat isi folder',        'destruktif' => false, 'log' => false, 'serial' => true],
        'pull'           => ['label' => 'Ambil berkas dari HP',    'destruktif' => true,  'log' => true,  'serial' => true],
        'push'           => ['label' => 'Kirim berkas ke HP',      'destruktif' => true,  'log' => true,  'serial' => true],
        'shell'          => ['label' => 'ADB shell terbatas',      'destruktif' => false, 'log' => true,  'serial' => true],
        'logcat'         => ['label' => 'Logcat',                  'destruktif' => false, 'log' => true,  'serial' => true],
        'wifi_ip'        => ['label' => 'Lihat IP Wi-Fi HP',       'destruktif' => false, 'log' => false, 'serial' => true],
        'wifi_pair'      => ['label' => 'Pairing nirkabel',        'destruktif' => false, 'log' => true,  'serial' => false],
        'wifi_connect'   => ['label' => 'Sambung nirkabel',        'destruktif' => false, 'log' => true,  'serial' => false],
        'wifi_disconnect'=> ['label' => 'Putus nirkabel',          'destruktif' => false, 'log' => true,  'serial' => false],
        'wifi_tcpip'     => ['label' => 'Aktifkan TCP/IP 5555',    'destruktif' => true,  'log' => true,  'serial' => true],
        'screenshot'     => ['label' => 'Screenshot layar',        'destruktif' => false, 'log' => true,  'serial' => true],
        'force_stop'     => ['label' => 'Hentikan aplikasi',       'destruktif' => false, 'log' => true,  'serial' => true],
    ];
}

// Mengembalikan [bool lolos, string pesan]
function adb_validasi_aksi(string $aksi, array $p, ?string $serial): array {
    $meta = adb_aksi_daftar()[$aksi] ?? null;
    if (!$meta) return [false, 'Aksi tidak dikenal.'];
    if ($meta['serial'] && (!$serial || !adb_valid_serial($serial))) return [false, 'Pilih perangkat yang valid.'];

    switch ($aksi) {
        case 'packages':
            if (!in_array($p['filter'] ?? 'user', ['user', 'semua'], true)) return [false, 'Filter tidak valid.'];
            break;
        case 'install':
            $nama = (string)($p['nama_file'] ?? '');
            $uk   = (int)($p['ukuran'] ?? 0);
            if (!preg_match('/^[\w .()\-]{1,120}\.apk$/i', $nama)) return [false, 'Nama berkas harus berekstensi .apk.'];
            if ($uk < 1 || $uk > ADB_MAX_APK_MB * 1048576)           return [false, 'Ukuran APK tidak valid (maks ' . ADB_MAX_APK_MB . ' MB).'];
            if (!preg_match('/^[a-f0-9]{64}$/', (string)($p['sha256'] ?? ''))) return [false, 'Sidik jari berkas tidak valid.'];
            break;
        case 'uninstall':
            if (!adb_valid_paket((string)($p['paket'] ?? ''))) return [false, 'Nama paket tidak valid.'];
            break;
        case 'reboot':
            if (!in_array($p['mode'] ?? 'normal', ['normal', 'recovery', 'bootloader', 'fastboot'], true)) return [false, 'Mode reboot tidak valid.'];
            break;
        case 'ls':
            if (!adb_valid_path((string)($p['path'] ?? ''))) return [false, 'Lokasi tidak valid (hanya di bawah /sdcard).'];
            break;
        case 'pull':
            $path = (string)($p['path'] ?? '');
            if (!adb_valid_path($path) || !adb_valid_nama_berkas(basename($path))) return [false, 'Lokasi berkas tidak valid (hanya di bawah /sdcard).'];
            break;
        case 'push':
            $uk = (int)($p['ukuran'] ?? 0);
            if (!adb_valid_nama_berkas((string)($p['nama_file'] ?? ''))) return [false, 'Nama berkas tidak valid (huruf, angka, spasi, . - _ ( ) + , @).'];
            if ($uk < 1 || $uk > ADB_MAX_FILE_MB * 1048576)               return [false, 'Ukuran berkas tidak valid (maks ' . ADB_MAX_FILE_MB . ' MB).'];
            if (!preg_match('/^[a-f0-9]{64}$/', (string)($p['sha256'] ?? ''))) return [false, 'Sidik jari berkas tidak valid.'];
            if (!adb_valid_path((string)($p['tujuan'] ?? '')))             return [false, 'Folder tujuan tidak valid (hanya di bawah /sdcard).'];
            break;
        case 'shell':
            if (!adb_shell_valid((string)($p['perintah'] ?? ''))[0]) return [false, 'Perintah tidak ada di daftar yang diizinkan.'];
            break;
        case 'logcat':
            $n = (int)($p['baris'] ?? 0);
            if ($n < 20 || $n > 2000)                                                  return [false, 'Jumlah baris harus 20–2000.'];
            if (!in_array($p['level'] ?? '', ['V', 'D', 'I', 'W', 'E', 'F'], true))    return [false, 'Level log tidak valid.'];
            if (!in_array($p['buffer'] ?? '', ['main', 'system', 'crash'], true))      return [false, 'Buffer log tidak valid.'];
            if (mb_strlen((string)($p['cari'] ?? '')) > 60)                            return [false, 'Kata pencarian terlalu panjang.'];
            break;
        case 'wifi_pair':
            if (!adb_valid_hostport((string)($p['host'] ?? '')))          return [false, 'Alamat harus IP lokal:port (mis. 192.168.1.20:37123).'];
            if (!preg_match('/^\d{6}$/', (string)($p['kode'] ?? '')))     return [false, 'Kode pairing harus 6 angka.'];
            break;
        case 'wifi_connect':
        case 'wifi_disconnect':
            if (!adb_valid_hostport((string)($p['host'] ?? ''))) return [false, 'Alamat harus IP lokal:port (mis. 192.168.1.20:5555).'];
            break;
        case 'force_stop':
            if (!adb_valid_paket((string)($p['paket'] ?? ''))) return [false, 'Nama paket tidak valid.'];
            break;
    }
    return [true, ''];
}

// ------------------------------------------------------------
// Eksekusi aksi (sudah divalidasi). Mengembalikan ['ok','pesan','data']
// ------------------------------------------------------------
function adb_eksekusi(string $aksi, array $p, ?string $serial, ?string $berkasTemp = null): array {
    switch ($aksi) {
        case 'devices':
            return ['ok' => true, 'pesan' => 'OK', 'data' => adb_perangkat()];

        case 'info':
            return ['ok' => true, 'pesan' => 'OK', 'data' => adb_info($serial)];

        case 'packages':
            return ['ok' => true, 'pesan' => 'OK', 'data' => adb_daftar_paket($serial, $p['filter'] ?? 'user')];

        case 'install':
            if ($berkasTemp === null) return ['ok' => false, 'pesan' => 'Berkas APK tidak ada.', 'data' => null];
            $r = adb_jalankan(array_merge(adb_s($serial), ['install', '-r', $berkasTemp]), 300);
            $ok = $r['ok'] && stripos($r['output'], 'Success') !== false;
            return ['ok' => $ok, 'pesan' => $ok ? 'Aplikasi berhasil dipasang.' : 'Pemasangan gagal.', 'data' => ['output' => adb_potong(trim($r['output']))]];

        case 'uninstall':
            $paket = (string)$p['paket'];
            // Hanya aplikasi pengguna (non-sistem) yang boleh dihapus
            if (!in_array($paket, adb_daftar_paket($serial, 'user'), true)) {
                return ['ok' => false, 'pesan' => 'Hanya aplikasi pengguna (non-sistem) yang boleh dihapus.', 'data' => null];
            }
            $args = array_merge(adb_s($serial), ['uninstall'], !empty($p['simpan_data']) ? ['-k'] : [], [$paket]);
            $r = adb_jalankan($args, 60);
            $ok = $r['ok'] && stripos($r['output'], 'Success') !== false;
            return ['ok' => $ok, 'pesan' => $ok ? "Aplikasi $paket dihapus." : 'Penghapusan gagal.', 'data' => ['output' => adb_potong(trim($r['output']))]];

        case 'reboot':
            $mode = $p['mode'] ?? 'normal';
            $args = array_merge(adb_s($serial), ['reboot'], $mode === 'normal' ? [] : [$mode]);
            $r = adb_jalankan($args, 20);
            return ['ok' => $r['ok'], 'pesan' => $r['ok'] ? 'Perintah reboot dikirim (' . $mode . ').' : 'Reboot gagal.', 'data' => ['output' => adb_potong(trim($r['output']))]];

        case 'ls':
            return adb_ls($serial, (string)$p['path']);

        case 'pull':
            return adb_tarik($serial, (string)$p['path']);

        case 'push':
            if ($berkasTemp === null) return ['ok' => false, 'pesan' => 'Berkas tidak ada.', 'data' => null];
            return adb_dorong($serial, $berkasTemp, (string)$p['tujuan'], (string)$p['nama_file']);

        case 'shell':
            [, $perintah] = adb_shell_valid((string)$p['perintah']);
            $r = adb_jalankan(array_merge(adb_s($serial), ['shell'], explode(' ', $perintah)), 25);
            return ['ok' => $r['ok'], 'pesan' => $r['ok'] ? 'OK' : 'Perintah selesai dengan kode ' . $r['kode'], 'data' => ['output' => adb_potong(trim($r['output']), 20000)]];

        case 'logcat':
            return adb_logcat($serial, (int)$p['baris'], (string)$p['level'], (string)$p['buffer'], trim((string)($p['cari'] ?? '')));

        case 'wifi_ip':
            return adb_nirkabel_ip($serial);

        case 'wifi_pair':
            $r = adb_jalankan(['pair', (string)$p['host'], (string)$p['kode']], 30);
            $ok = stripos($r['output'], 'Successfully paired') !== false;
            return ['ok' => $ok, 'pesan' => $ok ? 'Pairing berhasil. Lanjutkan dengan Sambung.' : 'Pairing gagal.', 'data' => ['output' => adb_potong(trim($r['output']), 500)]];

        case 'wifi_connect':
            $r = adb_jalankan(['connect', (string)$p['host']], 20);
            $ok = preg_match('/(connected to|already connected)/i', $r['output']) && !preg_match('/(failed|cannot|unable|refused)/i', $r['output']);
            return ['ok' => (bool)$ok, 'pesan' => $ok ? 'Tersambung ke ' . $p['host'] : 'Gagal tersambung.', 'data' => ['output' => adb_potong(trim($r['output']), 500)]];

        case 'wifi_disconnect':
            $r = adb_jalankan(['disconnect', (string)$p['host']], 15);
            return ['ok' => $r['ok'], 'pesan' => $r['ok'] ? 'Koneksi diputus.' : 'Gagal memutus koneksi.', 'data' => ['output' => adb_potong(trim($r['output']), 500)]];

        case 'wifi_tcpip':
            $r = adb_jalankan(array_merge(adb_s($serial), ['tcpip', '5555']), 20);
            $ok = stripos($r['output'], 'restarting in TCP mode') !== false;
            return ['ok' => $ok, 'pesan' => $ok ? 'Mode TCP/IP aktif di port 5555. Cabut USB lalu Sambung ke IP HP.' : 'Gagal mengaktifkan TCP/IP.', 'data' => ['output' => adb_potong(trim($r['output']), 500)]];

        case 'screenshot':
            return adb_screenshot($serial);

        case 'force_stop':
            $paket = (string)$p['paket'];
            if (!in_array($paket, adb_daftar_paket($serial, 'user'), true)) {
                return ['ok' => false, 'pesan' => 'Hanya aplikasi pengguna (non-sistem) yang boleh dihentikan.', 'data' => null];
            }
            $r = adb_jalankan(array_merge(adb_s($serial), ['shell', 'am', 'force-stop', $paket]), 15);
            return ['ok' => $r['ok'], 'pesan' => $r['ok'] ? "Aplikasi $paket dihentikan." : 'Gagal menghentikan aplikasi.', 'data' => ['output' => adb_potong(trim($r['output']), 300)]];
    }
    return ['ok' => false, 'pesan' => 'Aksi tidak dikenal.', 'data' => null];
}