<?php
// includes/adb_web.php — bantuan sisi server web (butuh session): CSRF, tanda tangan izin, log.
require_once __DIR__ . '/adb.php';

function adb_csrf(): string {
    if (empty($_SESSION['adb_csrf'])) $_SESSION['adb_csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['adb_csrf'];
}

function adb_cek_csrf(): bool {
    $t = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return $t !== '' && !empty($_SESSION['adb_csrf']) && hash_equals($_SESSION['adb_csrf'], $t);
}

// Membuat izin: [payloadJson, sig]
function adb_buat_izin(int $logId, string $aksi, ?string $serial, array $params, int $uid): array {
    $payload = json_encode([
        'v' => 1, 'log_id' => $logId, 'aksi' => $aksi, 'serial' => $serial, 'params' => $params,
        'exp' => time() + ADB_TOKEN_TTL, 'nonce' => bin2hex(random_bytes(12)), 'uid' => $uid,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return [$payload, hash_hmac('sha256', $payload, ADB_SECRET)];
}