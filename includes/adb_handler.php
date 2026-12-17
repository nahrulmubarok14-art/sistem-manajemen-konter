<?php
// includes/adb_handler.php — verifikasi izin bertanda tangan + pemrosesan permintaan.
// Dipakai oleh adb-agent/router.php (mode agent) dan adb/exec.php (mode local).
require_once __DIR__ . '/adb.php';

// Satu nonce hanya boleh dipakai sekali (mencegah permintaan diulang)
function adb_nonce_pakai(string $nonce, int $exp): bool {
    $f  = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'konter_adb_nonce.json';
    $fp = @fopen($f, 'c+');
    if (!$fp) return false;
    flock($fp, LOCK_EX);
    $data = json_decode((string)stream_get_contents($fp), true);
    if (!is_array($data)) $data = [];
    $now = time();
    foreach ($data as $n => $e) { if ($e < $now) unset($data[$n]); }
    if (isset($data[$nonce])) { flock($fp, LOCK_UN); fclose($fp); return false; }
    $data[$nonce] = $exp;
    ftruncate($fp, 0); rewind($fp); fwrite($fp, json_encode($data)); fflush($fp);
    flock($fp, LOCK_UN); fclose($fp);
    return true;
}

// Mengembalikan [bool ok, array payload | string pesan]
function adb_verifikasi(string $payloadJson, string $sig): array {
    if (!adb_secret_valid()) return [false, 'ADB_SECRET belum diganti di config/adb.php.'];
    if ($payloadJson === '' || $sig === '') return [false, 'Izin tidak lengkap.'];
    if (!hash_equals(hash_hmac('sha256', $payloadJson, ADB_SECRET), $sig)) return [false, 'Tanda tangan izin tidak valid.'];

    $p = json_decode($payloadJson, true);
    if (!is_array($p) || ($p['v'] ?? 0) !== 1) return [false, 'Format izin tidak dikenal.'];
    $exp = (int)($p['exp'] ?? 0);
    if ($exp < time())                          return [false, 'Izin kedaluwarsa. Periksa jam komputer (harus sinkron dengan server) lalu coba lagi.'];
    if ($exp > time() + ADB_TOKEN_TTL + 120)    return [false, 'Izin tidak wajar.'];
    if (!adb_nonce_pakai((string)($p['nonce'] ?? ''), $exp)) return [false, 'Izin sudah pernah dipakai.'];
    return [true, $p];
}

// Mengembalikan [payloadJson, sig, file|null] dari permintaan JSON atau multipart
function adb_baca_permintaan(): array {
    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($ct, 'multipart/form-data') === 0) {
        return [(string)($_POST['payload'] ?? ''), (string)($_POST['sig'] ?? ''), $_FILES['file'] ?? null];
    }
    $in = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($in)) $in = [];
    return [(string)($in['payload'] ?? ''), (string)($in['sig'] ?? ''), null];
}

// Menyimpan unggahan ke berkas sementara setelah diperiksa. Mengembalikan [bool ok, string path|pesan]
function adb_simpan_unggahan(?array $file, array $p, int $batasMB, bool $wajibApk): array {
    if (!$file || ($file['error'] ?? 1) !== UPLOAD_ERR_OK) {
        return [false, 'Berkas gagal diunggah (periksa batas upload_max_filesize/post_max_size PHP).'];
    }
    if ((int)$file['size'] !== (int)$p['ukuran'])                    return [false, 'Ukuran berkas tidak sesuai izin.'];
    if ((int)$file['size'] > $batasMB * 1048576)                      return [false, 'Berkas melebihi batas ' . $batasMB . ' MB.'];
    if ($wajibApk && @file_get_contents($file['tmp_name'], false, null, 0, 4) !== "PK\x03\x04") return [false, 'Berkas bukan APK yang valid.'];
    if (!hash_equals((string)$p['sha256'], (string)hash_file('sha256', $file['tmp_name']))) return [false, 'Berkas tidak sama dengan yang disetujui.'];

    $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'konter_' . bin2hex(random_bytes(8)) . ($wajibApk ? '.apk' : '.bin');
    if (!move_uploaded_file($file['tmp_name'], $tmp)) return [false, 'Gagal menyimpan berkas sementara.'];
    return [true, $tmp];
}

// Memproses payload yang sudah terverifikasi (selain 'scan', ditangani pemanggil)
function adb_proses(array $payload, ?array $file): array {
    $aksi   = (string)($payload['aksi'] ?? '');
    $serial = isset($payload['serial']) ? (string)$payload['serial'] : null;
    $p      = is_array($payload['params'] ?? null) ? $payload['params'] : [];

    [$ok, $pesan] = adb_validasi_aksi($aksi, $p, $serial);
    if (!$ok) return ['ok' => false, 'pesan' => $pesan, 'data' => null];

    if ($aksi === 'install' || $aksi === 'push') {
        [$sukses, $hasil] = adb_simpan_unggahan($file, $p, $aksi === 'install' ? ADB_MAX_APK_MB : ADB_MAX_FILE_MB, $aksi === 'install');
        if (!$sukses) return ['ok' => false, 'pesan' => $hasil, 'data' => null];
        try {
            return adb_eksekusi($aksi, $p, $serial, $hasil);
        } finally {
            @unlink($hasil);
        }
    }
    return adb_eksekusi($aksi, $p, $serial);
}

// Mengirim hasil: JSON biasa, atau berkas biner bila hasil memuat 'berkas' (pull, screenshot)
function adb_kirim_hasil(array $hasil): void {
    if (isset($hasil['berkas'])) {
        $b = $hasil['berkas'];
        if (is_file($b['path'])) {
            header('Content-Type: ' . $b['tipe']);
            header('Content-Length: ' . filesize($b['path']));
            header('Content-Disposition: attachment; filename="' . rawurlencode($b['nama']) . '"');
            header('X-Content-Type-Options: nosniff');
            readfile($b['path']);
            @unlink($b['path']);
            exit;
        }
        $hasil = ['ok' => false, 'pesan' => 'Berkas hasil tidak ditemukan.', 'data' => null];
    }
    adb_json($hasil);
}

function adb_json(array $data, int $kode = 200): void {
    http_response_code($kode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}