<?php
require_once '../includes/header.php';
require_once '../config/database.php';
require_once '../includes/adb.php';

$judul_halaman = 'ADB Tools';
?>

<div class="page-header">
  <div>
    <div class="breadcrumb"><a href="../repairs/index.php">Servis &amp; Diagnostik</a> / <strong>ADB Tools</strong></div>
    <h2>ADB Tools</h2>
    <div class="page-sub">Kelola perangkat yang terhubung lewat USB: aplikasi, informasi, dan reboot.</div>
  </div>
  <a href="riwayat.php" class="btn btn-secondary">Riwayat Aktivitas ADB</a>
</div>

<?php if (ADB_MODE === 'off'): ?>
  <div class="card">Fitur ADB dimatikan. Ubah <code>ADB_MODE</code> di <code>config/adb.php</code> untuk mengaktifkannya.</div>
<?php elseif (!adb_secret_valid()): ?>
  <div class="card" style="border-color:rgba(250,204,21,.5);">
    <strong>ADB_SECRET belum diganti.</strong> Buka <code>config/adb.php</code>, isi <code>ADB_SECRET</code> dengan kode acak minimal 32 karakter,
    lalu samakan di server dan di komputer kasir.
  </div>
<?php else: ?>

<div class="card" style="padding:16px 22px;">
  <div style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
    <strong>Agen ADB:</strong> <span id="statusAgen" class="badge">…</span>
    <button type="button" class="btn btn-sm btn-secondary" id="btnAgen">Periksa</button>
    <span style="flex:1;"></span>
    <label for="selPerangkat" style="color:var(--text);">Perangkat</label>
    <select id="selPerangkat" style="min-width:300px;"><option value="">—</option></select>
    <button type="button" class="btn btn-sm btn-secondary" id="btnPerangkat">Segarkan</button>
  </div>
  <?php if (ADB_MODE === 'agent'): ?>
    <small style="display:block; margin-top:10px;">
      Mode hosting: perintah ADB dijalankan oleh Agen ADB di komputer ini (jalankan <code>adb-agent\mulai-agent.bat</code>), bukan oleh server.
      HP harus tercolok ke komputer yang sama dengan browser ini.
    </small>
  <?php endif; ?>
</div>

<div style="display:flex; gap:10px; margin-bottom:16px; flex-wrap:wrap;">
  <button type="button" class="btn btn-primary"   data-tab="info">Info Perangkat</button>
  <button type="button" class="btn btn-secondary" data-tab="apps">Aplikasi</button>
  <button type="button" class="btn btn-secondary" data-tab="daya">Reboot &amp; Mode Khusus</button>
    <button type="button" class="btn btn-secondary" data-tab="berkas">Berkas</button>
  <button type="button" class="btn btn-secondary" data-tab="shell">Shell &amp; Log</button>
  <button type="button" class="btn btn-secondary" data-tab="nirkabel">Nirkabel</button>
  <button type="button" class="btn btn-secondary" data-tab="layar">Layar &amp; Aplikasi</button>
</div>

<!-- Info -->
<div id="tab-info" class="card">
  <div class="card-head"><div class="card-title">Informasi Perangkat</div>
    <button type="button" class="btn btn-sm btn-primary" id="btnInfo">Muat Info Perangkat</button></div>
  <div id="hasilInfo"><div class="empty">Pilih perangkat lalu klik “Muat Info Perangkat”.</div></div>
</div>

<!-- Aplikasi -->
<div id="tab-apps" style="display:none;">
  <div class="card">
    <div class="card-head"><div class="card-title">Pasang Aplikasi (APK)</div></div>
    <div style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
      <input type="file" id="berkasApk" accept=".apk" style="max-width:360px;">
      <button type="button" class="btn btn-success" id="btnPasang">Pasang APK</button>
    </div>
    <small style="display:block; margin-top:8px;">Maksimal <?= (int)ADB_MAX_APK_MB ?> MB. Berkas diperiksa (format APK dan sidik jari SHA-256) sebelum dipasang.</small>
  </div>

  <div class="card">
    <div class="card-head"><div class="card-title">Daftar Aplikasi</div><span class="badge" id="jmlPaket">0 aplikasi</span></div>
    <div class="toolbar" style="margin-bottom:10px;">
      <select id="filterPaket">
        <option value="user">Aplikasi pengguna (bisa dihapus)</option>
        <option value="semua">Semua aplikasi (hanya lihat)</option>
      </select>
      <div class="search-box"><?= ikon('search', 16) ?><input type="text" id="cariPaket" placeholder="Cari nama paket"></div>
      <button type="button" class="btn btn-primary" id="btnPaket">Muat Daftar</button>
    </div>
    <div id="daftarPaket"><div class="empty">Klik “Muat Daftar”.</div></div>
    <small style="display:block; margin-top:8px;">Aplikasi sistem tidak dapat dihapus lewat menu ini.</small>
  </div>
</div>

<!-- Reboot -->
<div id="tab-daya" class="card" style="display:none;">
  <div class="card-head"><div class="card-title">Reboot &amp; Mode Khusus</div></div>
  <p class="muted" style="margin-bottom:14px;">Setiap tindakan meminta konfirmasi dan dicatat di riwayat.</p>
  <div style="display:flex; gap:10px; flex-wrap:wrap;">
    <button type="button" class="btn btn-secondary" id="rbNormal">Reboot Normal</button>
    <button type="button" class="btn btn-secondary" id="rbRecovery">Mode Recovery</button>
    <button type="button" class="btn btn-secondary" id="rbBootloader">Mode Bootloader</button>
    <button type="button" class="btn btn-secondary" id="rbFastboot">Mode Fastboot</button>
  </div>
</div>

<!-- Berkas -->
<div id="tab-berkas" class="card" style="display:none;">
  <div class="card-head"><div class="card-title">Berkas di HP (memori internal /sdcard)</div></div>
  <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:12px;">
    <input type="text" id="pathBerkas" value="/sdcard" style="flex:1; min-width:240px;">
    <button type="button" class="btn btn-primary" id="btnLs">Buka Folder</button>
    <button type="button" class="btn btn-secondary" id="btnNaik">Naik</button>
  </div>
  <div id="daftarBerkas" style="max-height:320px; overflow-y:auto;"><div class="empty">Klik “Buka Folder”.</div></div>
  <hr>
  <div style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
    <input type="file" id="berkasPush" style="max-width:360px;">
    <button type="button" class="btn btn-warning" id="btnPush">Kirim ke Folder Ini</button>
  </div>
  <small style="display:block; margin-top:8px;">Maksimal <?= (int)ADB_MAX_FILE_MB ?> MB. Mengirim dan mengambil berkas meminta konfirmasi dan dicatat di log. Hanya folder di bawah /sdcard.</small>
</div>

<!-- Shell & Log -->
<div id="tab-shell" style="display:none;">
  <div class="card">
    <div class="card-head"><div class="card-title">ADB Shell Terbatas</div></div>
    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:10px;">
      <input type="text" id="perintahShell" placeholder="contoh: getprop ro.product.model" style="flex:1; min-width:260px;" autocomplete="off">
      <button type="button" class="btn btn-primary" id="btnShell">Jalankan</button>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:10px;">
      <button type="button" class="btn btn-pill" data-cmd="getprop ro.product.model">model</button>
      <button type="button" class="btn btn-pill" data-cmd="dumpsys battery">baterai</button>
      <button type="button" class="btn btn-pill" data-cmd="df -h">penyimpanan</button>
      <button type="button" class="btn btn-pill" data-cmd="dumpsys meminfo">memori</button>
      <button type="button" class="btn btn-pill" data-cmd="wm size">resolusi</button>
      <button type="button" class="btn btn-pill" data-cmd="uptime">uptime</button>
      <button type="button" class="btn btn-pill" data-cmd="pm list packages -3">aplikasi pengguna</button>
    </div>
    <pre id="hasilShell" style="font-family:Consolas,monospace; font-size:12.5px; max-height:280px; overflow:auto; background:rgba(0,0,0,.25); border-radius:12px; padding:12px; min-height:50px; white-space:pre-wrap;"></pre>
    <small style="display:block; margin-top:8px;">Hanya perintah baca yang diizinkan: getprop, dumpsys (battery, meminfo, cpuinfo, display, thermalservice), df, uptime, date, wm size/density, pm list packages, cat /proc/(cpuinfo|meminfo|version), ls /sdcard/…</small>
  </div>
  <div class="card">
    <div class="card-head"><div class="card-title">Logcat</div><span class="badge" id="infoLog">0 baris</span></div>
    <div class="toolbar" style="margin-bottom:10px;">
      <select id="logLevel"><option value="V">Verbose</option><option value="D">Debug</option><option value="I">Info</option><option value="W" selected>Warning</option><option value="E">Error</option><option value="F">Fatal</option></select>
      <select id="logBuffer"><option value="main">main</option><option value="system">system</option><option value="crash">crash</option></select>
      <input type="number" id="logBaris" value="300" min="20" max="2000" style="width:110px;">
      <input type="text" id="logCari" placeholder="Cari kata (opsional)" style="min-width:180px;">
      <button type="button" class="btn btn-primary" id="btnLog">Ambil Log</button>
      <button type="button" class="btn btn-secondary" id="btnSimpanLog">Unduh .txt</button>
    </div>
    <pre id="hasilLog" style="font-family:Consolas,monospace; font-size:12px; max-height:340px; overflow:auto; background:rgba(0,0,0,.25); border-radius:12px; padding:12px; min-height:50px; white-space:pre;"></pre>
    <small style="display:block; margin-top:8px;">Log berisi aktivitas HP pelanggan dan bisa memuat data pribadi. Gunakan seperlunya.</small>
  </div>
</div>

<!-- Nirkabel -->
<div id="tab-nirkabel" class="card" style="display:none;">
  <div class="card-head"><div class="card-title">Debugging Nirkabel (Wi-Fi)</div></div>
  <p class="muted" style="margin-bottom:14px;">HP dan komputer ini harus berada di jaringan Wi-Fi yang sama. Hanya alamat jaringan lokal (192.168.x.x, 10.x.x.x, 172.16–31.x.x) yang diizinkan.</p>

  <div class="card-title" style="font-size:15px; margin-bottom:8px;">Android 11 ke atas</div>
  <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:6px;">
    <input type="text" id="wfPair" placeholder="IP:port pairing (mis. 192.168.1.20:37123)" style="min-width:280px;">
    <input type="text" id="wfKode" placeholder="Kode 6 angka" maxlength="6" style="width:150px;" autocomplete="off">
    <button type="button" class="btn btn-secondary" id="btnPair">Pair</button>
  </div>
  <small style="display:block; margin-bottom:16px;">Di HP: Opsi pengembang → Debugging nirkabel → “Pairing dengan kode pairing”.</small>

  <div class="card-title" style="font-size:15px; margin-bottom:8px;">Sambung / putus</div>
  <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:16px;">
    <input type="text" id="wfHost" placeholder="IP:port (mis. 192.168.1.20:5555)" style="min-width:280px;">
    <button type="button" class="btn btn-primary" id="btnConnect">Sambung</button>
    <button type="button" class="btn btn-secondary" id="btnDisconnect">Putus</button>
  </div>

  <div class="card-title" style="font-size:15px; margin-bottom:8px;">Android 10 ke bawah (lewat USB dulu)</div>
  <div style="display:flex; gap:10px; flex-wrap:wrap;">
    <button type="button" class="btn btn-secondary" id="btnWfIp">Lihat IP Wi-Fi HP</button>
    <button type="button" class="btn btn-warning" id="btnTcpip">Aktifkan TCP/IP 5555</button>
  </div>
  <small style="display:block; margin-top:8px;">Pilih perangkat USB dulu, aktifkan TCP/IP, cabut kabel, lalu Sambung ke IP HP.</small>
</div>

<!-- Layar & Aplikasi -->
<div id="tab-layar" style="display:none;">
  <div class="card">
    <div class="card-head"><div class="card-title">Screenshot Layar HP</div>
      <button type="button" class="btn btn-sm btn-primary" id="btnLayar">Ambil Screenshot</button></div>
    <img id="imgLayar" alt="Screenshot" style="display:none; max-width:320px; max-height:560px; border-radius:12px; border:1px solid var(--line);">
    <div style="margin-top:10px;"><a id="lnkLayar" download="screenshot.png" class="btn btn-sm btn-secondary" style="display:none;">Simpan gambar</a></div>
  </div>
  <div class="card">
    <div class="card-head"><div class="card-title">Hentikan Aplikasi</div></div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <input type="text" id="fsPaket" placeholder="nama paket (mis. com.whatsapp)" style="min-width:280px;">
      <button type="button" class="btn btn-secondary" id="btnFs">Hentikan (force stop)</button>
    </div>
    <small style="display:block; margin-top:8px;">Hanya aplikasi pengguna (non-sistem).</small>
  </div>
</div>
<div class="card">
  <div class="card-head"><div class="card-title">Konsol</div><button type="button" class="btn btn-sm btn-secondary" id="btnBersih">Bersihkan</button></div>
  <div id="konsol" style="font-family:Consolas,monospace; font-size:12.5px; max-height:220px; overflow-y:auto; background:rgba(0,0,0,.25); border-radius:12px; padding:12px; min-height:60px;"></div>
</div>

<?php require_once '../includes/adb_js.php'; ?>
<script src="<?= BASE_URL ?>/assets/js/adb-tools.js"></script>
<script src="<?= BASE_URL ?>/assets/js/adb-tools-lanjut.js"></script>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>