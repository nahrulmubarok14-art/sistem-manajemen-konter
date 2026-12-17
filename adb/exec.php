<?php
// adb/exec.php — MODE 'local' saja: server menjalankan ADB langsung (server dan HP di satu PC).
// Di hosting online gunakan mode 'agent' (lihat config/adb.php).
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/adb_handler.php';
require_once __DIR__ . '/../includes/adb_web.php';

if (ADB_MODE !== 'local')       adb_json(['ok' => false, 'pesan' => 'Mode lokal tidak aktif.'], 403);
if (!adb_cek_csrf())            adb_json(['ok' => false, 'pesan' => 'Token keamanan tidak valid.'], 403);
set_time_limit(320);

[$payloadJson, $sig, $file] = adb_baca_permintaan();
[$ok, $payload] = adb_verifikasi($payloadJson, $sig);
if (!$ok) adb_json(['ok' => false, 'pesan' => $payload], 403);

// Scan diagnostik memakai skrip yang sudah ada
if (($payload['aksi'] ?? '') === 'scan') {
    require __DIR__ . '/../diagnostics/scan_adb.php';
    exit;
}

adb_kirim_hasil(adb_proses($payload, $file));