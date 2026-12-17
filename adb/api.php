<?php
// adb/api.php — di server web: memberi izin bertanda tangan (authorize) dan mencatat hasil (finish).
// Perintah ADB TIDAK dijalankan di sini.
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/adb_handler.php';
require_once __DIR__ . '/../includes/adb_web.php';

if (!isset($_SESSION['user_id']))              adb_json(['ok' => false, 'pesan' => 'Sesi login berakhir. Muat ulang halaman.'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST')     adb_json(['ok' => false, 'pesan' => 'Metode tidak diizinkan.'], 405);
if (!adb_cek_csrf())                           adb_json(['ok' => false, 'pesan' => 'Token keamanan tidak valid. Muat ulang halaman.'], 403);
if (ADB_MODE === 'off')                        adb_json(['ok' => false, 'pesan' => 'Fitur ADB dimatikan (config/adb.php).'], 403);
if (!adb_secret_valid())                       adb_json(['ok' => false, 'pesan' => 'ADB_SECRET belum diganti di config/adb.php.'], 500);

$uid = (int)$_SESSION['user_id'];
$st = $conn->prepare("SELECT is_active FROM users WHERE id = ?");
$st->bind_param("i", $uid);
$st->execute();
$u = $st->get_result()->fetch_assoc();
if (!$u || !$u['is_active'])                   adb_json(['ok' => false, 'pesan' => 'Akun tidak aktif.'], 403);

$in = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($in)) adb_json(['ok' => false, 'pesan' => 'Permintaan tidak valid.'], 400);
$op = $in['op'] ?? '';

// ---------------- Beri izin ----------------
if ($op === 'authorize') {
    $aksi   = (string)($in['aksi'] ?? '');
    $serial = isset($in['serial']) && $in['serial'] !== '' ? (string)$in['serial'] : null;
    $params = is_array($in['params'] ?? null) ? $in['params'] : [];
    $meta   = adb_aksi_daftar()[$aksi] ?? null;

    if (!$meta) adb_json(['ok' => false, 'pesan' => 'Aksi tidak dikenal.'], 422);
    [$ok, $pesan] = adb_validasi_aksi($aksi, $params, $serial);
    if (!$ok) adb_json(['ok' => false, 'pesan' => $pesan], 422);
    if ($meta['destruktif'] && ($in['konfirmasi'] ?? false) !== true) {
        adb_json(['ok' => false, 'pesan' => 'Aksi ini memerlukan konfirmasi eksplisit.'], 422);
    }

    $logId = 0;
    if ($meta['log']) {
        $paramLog = $params;
if (isset($paramLog['kode'])) $paramLog['kode'] = '******';   // kode pairing tidak disimpan
$paramJson = json_encode($paramLog, JSON_UNESCAPED_UNICODE);
        $destruktif = $meta['destruktif'] ? 1 : 0;
        $mode = ADB_MODE;
        $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
        $st = $conn->prepare("INSERT INTO adb_logs (user_id, aksi, serial, parameter, destruktif, mode, ip) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $st->bind_param("isssiss", $uid, $aksi, $serial, $paramJson, $destruktif, $mode, $ip);
        $st->execute();
        $logId = (int)$conn->insert_id;
    }

    [$payload, $sig] = adb_buat_izin($logId, $aksi, $serial, $params, $uid);
    adb_json([
        'ok' => true, 'log_id' => $logId, 'payload' => $payload, 'sig' => $sig,
        'url' => ADB_MODE === 'agent' ? rtrim(ADB_AGENT_URL, '/') . '/run' : BASE_URL . '/adb/exec.php',
    ]);
}

// ---------------- Catat hasil ----------------
if ($op === 'finish') {
    $logId  = (int)($in['log_id'] ?? 0);
    $status = !empty($in['ok']) ? 'berhasil' : 'gagal';
    $hasil  = mb_substr((string)($in['ringkasan'] ?? ''), 0, 500);
    if ($logId > 0) {
        $st = $conn->prepare("UPDATE adb_logs SET status = ?, hasil = ?, selesai_at = NOW() WHERE id = ? AND user_id = ? AND status = 'diminta'");
        $st->bind_param("ssii", $status, $hasil, $logId, $uid);
        $st->execute();
    }
    adb_json(['ok' => true]);
}

adb_json(['ok' => false, 'pesan' => 'Operasi tidak dikenal.'], 400);