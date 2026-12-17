<?php
// includes/adb_js.php — menyisipkan konfigurasi & klien JS ADB ke halaman (butuh session login)
require_once __DIR__ . '/../config/adb.php';
require_once __DIR__ . '/adb_web.php';
$__adbCfg = [
    'mode'  => ADB_MODE,
    'agent' => ADB_AGENT_URL,
    'api'   => BASE_URL . '/adb/api.php',
    'csrf'  => adb_csrf(),
];
?>
<script>window.ADB_CFG = <?= json_encode($__adbCfg, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= BASE_URL ?>/assets/js/adb-client.js"></script>