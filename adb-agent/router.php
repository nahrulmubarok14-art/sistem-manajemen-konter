<?php
// adb-agent/router.php — AGEN ADB di PC kasir.
// Jalankan lewat adb-agent/mulai-agent.bat (php -S 127.0.0.1:8765 adb-agent/router.php).
// Hanya melayani 127.0.0.1; setiap perintah wajib membawa izin bertanda tangan dari server web.
require_once __DIR__ . '/../includes/adb_handler.php';

set_time_limit(320);
ini_set('display_errors', '0');

// ---- CORS: hanya alamat web yang terdaftar ----
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$boleh  = $origin !== '' && in_array($origin, ADB_AGENT_ORIGINS, true);
if ($origin !== '' && !$boleh) {
    adb_json(['ok' => false, 'pesan' => 'Asal permintaan tidak diizinkan: ' . $origin], 403);
}
if ($boleh) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Access-Control-Allow-Private-Network: true');   // Chrome: halaman HTTPS -> localhost
    header('Access-Control-Max-Age: 600');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($path === '/ping') {
    adb_json(['ok' => true, 'agen' => true, 'adb' => adb_path() !== null, 'kunci_valid' => adb_secret_valid(), 'waktu' => time()]);
}

if ($path === '/run' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    [$payloadJson, $sig, $file] = adb_baca_permintaan();
    [$ok, $payload] = adb_verifikasi($payloadJson, $sig);
    if (!$ok) adb_json(['ok' => false, 'pesan' => $payload], 403);

    if (($payload['aksi'] ?? '') === 'scan') {
        define('ADB_AGENT', true);          // melewati cek login (izin sudah diverifikasi di atas)
        require __DIR__ . '/../diagnostics/scan_adb.php';
        exit;
    }
   adb_kirim_hasil(adb_proses($payload, $file));
}

adb_json(['ok' => false, 'pesan' => 'Tidak ditemukan.'], 404);