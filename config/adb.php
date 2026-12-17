<?php
// config/adb.php — pengaturan ADB.
// FILE INI HARUS SAMA di server hosting dan di PC kasir (tempat agen berjalan).
//
// ADB_MODE:
//   'agent' = web di hosting online; ADB dijalankan oleh Agen ADB di PC kasir (disarankan untuk hosting)
//   'local' = web dan HP berada di satu PC (XAMPP lokal); ADB dijalankan langsung oleh server
//   'off'   = fitur ADB dimatikan
//define('ADB_MODE', 'agent');

// Kunci rahasia bersama (min. 32 karakter acak). WAJIB diganti, lalu samakan di server dan PC kasir.
//define('ADB_SECRET', 'GANTI-DENGAN-KODE-ACAK-PANJANG-MINIMAL-32-KARAKTER');
   define('ADB_MODE', 'local');
   define('ADB_SECRET', 'b69645aacc3043a7839ba5f6717744116d44b5e3e5db3a1f');
// Alamat agen di PC kasir (mode 'agent')
define('ADB_AGENT_URL', 'http://127.0.0.1:8765');

// Alamat web hosting yang boleh memanggil agen (tanpa garis miring di akhir)
define('ADB_AGENT_ORIGINS', ['https://namadomain-anda.com', 'http://localhost']);

define('ADB_TOKEN_TTL', 300);     // masa berlaku izin (detik); jam server & PC kasir harus sinkron
define('ADB_MAX_APK_MB', 300);    // batas ukuran APK
define('ADB_MAX_FILE_MB', 200);   // batas ukuran berkas kirim/ambil (push/pull)
define('ADB_PATH', '');           // kosong = tools/platform-tools/adb.exe