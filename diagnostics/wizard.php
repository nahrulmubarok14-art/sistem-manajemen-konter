<?php
require_once '../includes/header.php';
require_once '../config/database.php';

$repair_id = $_GET['repair_id'] ?? 0;

$stmt = $conn->prepare("SELECT r.*, c.nama AS nama_pelanggan 
                        FROM repairs r 
                        JOIN customers c ON r.customer_id = c.id 
                        WHERE r.id = ?");
$stmt->bind_param("i", $repair_id);
$stmt->execute();
$repair = $stmt->get_result()->fetch_assoc();

if (!$repair) {
    echo "<script>alert('Tiket tidak ditemukan!'); window.location='../repairs/index.php';</script>";
    exit;
}

// ============================================================
// DETEKSI MEREK & AMBIL PRESET
// ============================================================
$brandInput = strtolower($repair['device_brand'] ?? '');
$brandKey = 'generic';

$brandKeywords = [
    'samsung' => 'samsung',
    'xiaomi'  => 'xiaomi', 'redmi' => 'xiaomi', 'poco' => 'xiaomi',
    'oppo'    => 'oppo',
    'vivo'    => 'vivo',
    'realme'  => 'realme',
    'apple'   => 'iphone', 'iphone' => 'iphone',
    'huawei'  => 'huawei', 'honor' => 'huawei',
    'asus'    => 'asus',
    'infinix' => 'infinix',
];

foreach ($brandKeywords as $keyword => $key) {
    if (strpos($brandInput, $keyword) !== false) {
        $brandKey = $key;
        break;
    }
}

// Ambil preset merek
$stmt = $conn->prepare("SELECT * FROM brand_presets WHERE brand_key = ? AND is_active = 1");
$stmt->bind_param("s", $brandKey);
$stmt->execute();
$brandPreset = $stmt->get_result()->fetch_assoc();

// Ambil template tes dari merek ini
$tesOtomatis = [];
$tesManual = [];

if ($brandPreset) {
    $stmtT = $conn->prepare("SELECT * FROM brand_test_templates WHERE brand_id = ? AND is_active = 1 ORDER BY urutan");
    $stmtT->bind_param("i", $brandPreset['id']);
    $stmtT->execute();
    $templates = $stmtT->get_result();
    
    while ($t = $templates->fetch_assoc()) {
        $item = [
            'nama' => $t['nama_tes'],
            'bobot' => (int)$t['bobot'],
            'keterangan' => $t['keterangan'] ?? '',
        ];
        if ($t['kategori'] === 'otomatis') $tesOtomatis[] = $item;
        else $tesManual[] = $item;
    }
}

// FALLBACK: Kalau merek tidak punya preset, pakai default
if (empty($tesOtomatis) && empty($tesManual)) {
    $tesOtomatis = [
        ['nama' => 'Layar Sentuh (Touchscreen)', 'bobot' => 5, 'keterangan' => ''],
        ['nama' => 'Tampilan / Dead Pixel', 'bobot' => 4, 'keterangan' => ''],
        ['nama' => 'Kamera Depan', 'bobot' => 3, 'keterangan' => ''],
        ['nama' => 'Kamera Belakang', 'bobot' => 3, 'keterangan' => ''],
        ['nama' => 'Mikrofon', 'bobot' => 3, 'keterangan' => ''],
        ['nama' => 'Speaker / Suara', 'bobot' => 3, 'keterangan' => ''],
        ['nama' => 'Wi-Fi', 'bobot' => 3, 'keterangan' => ''],
        ['nama' => 'Bluetooth', 'bobot' => 2, 'keterangan' => ''],
        ['nama' => 'Sensor (Accel/Gyro)', 'bobot' => 2, 'keterangan' => ''],
        ['nama' => 'GPS / Lokasi', 'bobot' => 2, 'keterangan' => ''],
        ['nama' => 'Baterai (Status)', 'bobot' => 4, 'keterangan' => ''],
    ];
    $tesManual = [
        ['nama' => 'Port Charging / USB', 'bobot' => 5, 'keterangan' => ''],
        ['nama' => 'SIM & Sinyal Seluler', 'bobot' => 5, 'keterangan' => ''],
        ['nama' => 'Fingerprint / Face Unlock', 'bobot' => 4, 'keterangan' => ''],
        ['nama' => 'Jack Audio 3.5mm', 'bobot' => 2, 'keterangan' => ''],
        ['nama' => 'Tombol Fisik (Power/Volume)', 'bobot' => 2, 'keterangan' => ''],
        ['nama' => 'Kondisi Fisik (Bodi/Layar)', 'bobot' => 3, 'keterangan' => ''],
        ['nama' => 'Suhu / Overheat', 'bobot' => 3, 'keterangan' => ''],
    ];
}
?>

<div class="page-header">
  <h2>Wizard Diagnostik</h2>
</div>

<div class="card" style="background: var(--glass); border-left:5px solid rgba(255,255,255,.5);">
  <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
    <div>
      <strong>Tiket:</strong> <?= htmlspecialchars($repair['ticket_no']) ?> — 
      <strong>Perangkat:</strong> <?= htmlspecialchars($repair['device_brand'] . ' ' . $repair['device_model']) ?> — 
      <strong>Pelanggan:</strong> <?= htmlspecialchars($repair['nama_pelanggan']) ?>
    </div>
    <?php if ($brandPreset): ?>
      <div style="background: rgba(255,255,255,.14); color: var(--text); border:1px solid var(--line); padding:6px 14px; border-radius:20px; font-size:12px; font-weight:bold;">
        <?= $brandPreset['icon'] ?> Preset: <?= htmlspecialchars($brandPreset['brand_label']) ?>
      </div>
    <?php else: ?>
      <div style="background:#94a3b8; color:#fff; padding:6px 14px; border-radius:20px; font-size:12px;">
        📱 Preset: Umum
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- ===== TOMBOL SCAN OTOMATIS ===== -->
<div class="card" style="background: var(--glass); border-left:5px solid rgba(255,255,255,.5);">
  <h3 style="margin-top:0; color: var(--accent-link);">🔌 Scan Otomatis via Kabel USB</h3>
  <p style="color: var(--text); font-size:14px; margin-bottom:12px;">
    Hubungkan HP ke komputer dengan kabel USB, aktifkan <strong>USB Debugging</strong>, 
    lalu klik tombol di bawah untuk membaca info perangkat secara otomatis.
  </p>
  
  <button type="button" id="btnScan" class="btn btn-primary" onclick="jalankanScanADB()">
    🔍 Scan Sekarang
  </button>
  
  <!-- Area hasil scan -->
  <div id="hasilScan" style="margin-top:15px; display:none;"></div>
</div>

<form action="store.php" method="POST" id="formDiagnostik">
  <input type="hidden" name="repair_id" value="<?= $repair['id'] ?>">

  <div class="card">
    <h3>🔵 Tes Otomatis</h3>
    <p style="color: var(--text-muted); font-size:13px; margin-bottom:15px;">Pilih hasil untuk setiap tes. Bobot menentukan seberapa penting tes tersebut.</p>
    
    <table class="table">
      <thead>
        <tr>
          <th>Nama Tes</th>
          <th style="width:70px;">Bobot</th>
          <th style="width:80px;">Lulus</th>
          <th style="width:90px;">Peringatan</th>
          <th style="width:80px;">Gagal</th>
          <th>Catatan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($tesOtomatis as $i => $t): ?>
          <tr>
            <td>
    <?= htmlspecialchars($t['nama']) ?>
    <?php if (!empty($t['keterangan'])): ?>
        <br><small style="color: var(--text-muted); font-size:11px;">💡 <?= htmlspecialchars($t['keterangan']) ?></small>
    <?php endif; ?>
</td>
            <td style="text-align:center;"><?= $t['bobot'] ?></td>
            <td style="text-align:center;"><input type="radio" name="otomatis[<?= $i ?>][hasil]" value="lulus" checked></td>
            <td style="text-align:center;"><input type="radio" name="otomatis[<?= $i ?>][hasil]" value="peringatan"></td>
            <td style="text-align:center;"><input type="radio" name="otomatis[<?= $i ?>][hasil]" value="gagal"></td>
            <td><input type="text" name="otomatis[<?= $i ?>][catatan]" class="form-control" placeholder="opsional"></td>
            <input type="hidden" name="otomatis[<?= $i ?>][nama]" value="<?= htmlspecialchars($t['nama']) ?>">
            <input type="hidden" name="otomatis[<?= $i ?>][bobot]" value="<?= $t['bobot'] ?>">
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <h3>🟠 Tes Manual (Oleh Petugas)</h3>
    <table class="table">
      <thead>
        <tr>
          <th>Nama Tes</th>
          <th style="width:70px;">Bobot</th>
          <th style="width:80px;">Lulus</th>
          <th style="width:90px;">Peringatan</th>
          <th style="width:80px;">Gagal</th>
          <th>Catatan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($tesManual as $i => $t): ?>
          <tr>
           <td>
    <?= htmlspecialchars($t['nama']) ?>
    <?php if (!empty($t['keterangan'])): ?>
        <br><small style="color: var(--text-muted); font-size:11px;">💡 <?= htmlspecialchars($t['keterangan']) ?></small>
    <?php endif; ?>
</td>
            <td style="text-align:center;"><?= $t['bobot'] ?></td>
            <td style="text-align:center;"><input type="radio" name="manual[<?= $i ?>][hasil]" value="lulus" checked></td>
            <td style="text-align:center;"><input type="radio" name="manual[<?= $i ?>][hasil]" value="peringatan"></td>
            <td style="text-align:center;"><input type="radio" name="manual[<?= $i ?>][hasil]" value="gagal"></td>
            <td><input type="text" name="manual[<?= $i ?>][catatan]" class="form-control" placeholder="opsional"></td>
            <input type="hidden" name="manual[<?= $i ?>][nama]" value="<?= htmlspecialchars($t['nama']) ?>">
            <input type="hidden" name="manual[<?= $i ?>][bobot]" value="<?= $t['bobot'] ?>">
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <h3>📝 Catatan Tambahan Petugas</h3>
    <textarea name="catatan_tambahan" rows="4" class="form-control" placeholder="Catatan tambahan, temuan khusus, atau rekomendasi..."></textarea>
  </div>

  <div class="card" style="background: rgba(250,204,21,.14); color: var(--warn);">
    <strong>ℹ️ Info:</strong> Skor kesehatan dan rekomendasi akan dihitung otomatis setelah form disimpan.
    <button type="button" onclick="simulasiAcak()" class="btn btn-warning btn-sm" style="margin-left:10px;">
      🎲 Simulasi Acak (Demo)
    </button>
  </div>

  <button type="submit" class="btn btn-success" style="font-size:16px; padding:14px 25px;">💾 Simpan Diagnostik</button>
  <a href="../repairs/detail.php?id=<?= $repair['id'] ?>" class="btn btn-secondary">Batal</a>
</form>

<?php require_once '../includes/adb_js.php'; ?>

<script>
    // ===== FUNGSI SCAN OTOMATIS =====
async function jalankanScanADB() {
    const btn = document.getElementById('btnScan');
    const div = document.getElementById('hasilScan');
    
    btn.disabled = true;
    btn.textContent = '⏳ Memindai...';
    div.style.display = 'block';
    div.innerHTML = '<div style="padding:20px; background: rgba(255,255,255,.08); border-radius:8px; text-align:center;">⏳ Sedang memindai perangkat...</div>';

    try {
    const result = await adbClient.scan();   // lewat Agen ADB (hosting) atau server lokal
        
        if (result.mode !== 'nyata') {
            div.innerHTML = `<div style="padding:15px; background: rgba(250,204,21,.14); border-radius:8px; color: var(--warn);">⚠️ ${result.pesan}</div>`;
            return;
        }
        
        const d = result.data;
        
        // ===== Helper =====
        const info = (label, value, badge = null) => {
            if (value === null || value === undefined || value === '' || value === 'Tidak tersedia') return '';
            const badgeHtml = badge ? ` <span class="badge badge-${badge.color}">${badge.text}</span>` : '';
            return `<div style="display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid var(--line);">
                        <span style="color: var(--text-muted); font-size:14px;">${label}</span>
                        <span style="font-weight:600; font-size:14px; text-align:right;">${value}${badgeHtml}</span>
                    </div>`;
        };
        
        const section = (icon, title, content) => `
            <div style="background: var(--glass); border-radius:10px; padding:18px; margin-bottom:15px; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
                <h3 style="margin:0 0 12px; font-size:16px; color: var(--text); display:flex; align-items:center; gap:8px;">
                    <span style="font-size:20px;">${icon}</span> ${title}
                </h3>
                ${content}
            </div>`;
        
        // Progress bar
        const progressBar = (label, used, total, percent) => {
            const color = percent > 85 ? '#dc2626' : percent > 70 ? '#f59e0b' : '#16a34a';
            return `
                <div style="padding:12px 0; border-bottom:1px solid var(--line);">
                    <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
                        <span style="color: var(--text-muted); font-size:14px;">${label}</span>
                        <span style="font-weight:600; font-size:14px;">${used} / ${total}</span>
                    </div>
                    <div style="background: rgba(255,255,255,.08); border-radius:10px; height:8px; overflow:hidden;">
                        <div style="background:${color}; height:100%; width:${percent}%;"></div>
                    </div>
                    <div style="text-align:right; font-size:12px; color:${color}; margin-top:4px; font-weight:600;">${percent}% terpakai</div>
                </div>`;
        };
        
        // Battery status badge
        const battHealthBadge = () => {
            if (d.battery_health_pct !== null) {
                if (d.battery_health_pct >= 85) return { color: 'success', text: `${d.battery_health_pct}% - Baik` };
                if (d.battery_health_pct >= 70) return { color: 'warning', text: `${d.battery_health_pct}% - Cukup` };
                return { color: 'danger', text: `${d.battery_health_pct}% - Perlu Ganti` };
            }
            if (d.battery_health.includes('Baik')) return { color: 'success', text: 'Baik' };
            if (d.battery_health.includes('Overheat')) return { color: 'danger', text: 'Overheat' };
            return null;
        };
        
        // ===== Bangun HTML =====
        let html = `<div style="padding:12px; background: rgba(74,222,128,.14); border-radius:8px; color: var(--ok); margin-bottom:15px; text-align:center; font-weight:600;">
                        ✅ Perangkat terdeteksi & berhasil dipindai
                    </div>`;
        
        // === IDENTITAS ===
        html += section('📱', 'Informasi Perangkat', 
            info('Merek & Model', `${d.brand} ${d.model}`) +
            info('Nama Perangkat', d.product_name) +
            info('Sistem Operasi', `Android ${d.android_version}`) +
            info('Update Keamanan', d.security_patch) +
            info('Serial Number', d.serial) +
            info('Nomor IMEI', d.imei)
        );
        
        // === BATERAI ===
        let batteryContent = '';
        batteryContent += info('Level Baterai', `${d.battery_level}%`);
        batteryContent += info('Status', d.battery_status);
        const bh = battHealthBadge();
        if (bh) batteryContent += info('Kesehatan Baterai', '', bh);
        if (d.battery_health_pct !== null) {
            batteryContent += progressBar('Kapasitas Baterai', 
                `${d.battery_current_mah} mAh`, 
                `${d.battery_design_mah} mAh`, 
                d.battery_health_pct);
        }
        if (d.battery_cycle_count !== null) {
            const cycleBadge = d.battery_cycle_count > 800 ? 'danger' : d.battery_cycle_count > 500 ? 'warning' : 'success';
            batteryContent += info('Siklus Pengisian', `${d.battery_cycle_count} kali`, { color: cycleBadge, text: cycleBadge === 'success' ? 'Normal' : cycleBadge === 'warning' ? 'Cukup' : 'Tinggi' });
        }
        batteryContent += info('Suhu Baterai', d.battery_temp_c !== null ? `${d.battery_temp_c} °C` : null);
        batteryContent += info('Tegangan', d.battery_voltage_mv > 0 ? `${d.battery_voltage_mv} mV` : null);
        batteryContent += info('Teknologi', d.battery_tech);
        html += section('🔋', 'Baterai', batteryContent);

    // === CHARGING ===
let chargingContent = '';
const isCharging = d.is_charging == 1 
    || d.battery_status_code == 2 
    || d.battery_status_code == 5;
const quality = d.charging_quality || 'Tidak Mengisi';
const source = d.charging_source || 'Tidak Diketahui';
const statusClass = d.charging_status_class || 'off';
const bmsV = d.bms_voltage_mv || 0;
const bmsA = d.bms_current_ma || 0;
const watt = d.charging_power_w || 0;
const maxA = d.charger_max_current_ma || 0;
const maxV = d.charger_max_voltage_mv || 0;

const cc = {
    off:    { bg: 'rgba(255,255,255,.08)', color: '#b9b9bf', icon: '🔌' },
    slow:   { bg: 'rgba(250,204,21,.16)',  color: '#fde68a', icon: '🐢' },
   normal: { bg: 'rgba(255,255,255,.14)', color: '#e7e7ea', icon: '⚡' },
    fast:   { bg: 'rgba(74,222,128,.16)',  color: '#86efac', icon: '⚡⚡' },
    super:  { bg: 'rgba(255,255,255,.22)', color: '#ffffff', icon: '⚡⚡⚡' }
}[statusClass] || { bg: 'rgba(255,255,255,.08)', color: '#b9b9bf', icon: '🔌' };

if (isCharging) {
    // Header
    chargingContent += `
        <div style="background:${cc.bg}; color:${cc.color}; padding:18px; border-radius:8px; text-align:center; margin-bottom:15px;">
            <div style="font-size:36px; line-height:1;">${cc.icon}</div>
            <div style="font-size:17px; font-weight:bold; margin-top:8px;">${quality}</div>
           <div style="font-size:12px; opacity:0.8; margin-top:3px;">
    Sumber: ${d.charging_source || 'USB'}
    ${d.charging_source && d.charging_source.includes('Laptop') 
        ? ' <span style="background:rgba(255,255,255,0.3); padding:2px 6px; border-radius:8px; font-size:10px;">⚡ Daya terbatas</span>' 
        : ''}
</div>
        </div>`;
    
       
    // Daya aktual (paling penting!)
    if (watt > 0) {
        const wattColor = watt >= 15 ? '#16a34a' : watt >= 5 ? '#f59e0b' : '#dc2626';
        chargingContent += `
            <div style="background: rgba(255,255,255,.08); padding:20px; border-radius:8px; text-align:center; margin-bottom:12px;">
                <div style="font-size:13px; color: var(--text-muted);">Daya Pengisian Saat Ini</div>
                <div style="font-size:42px; font-weight:bold; color:${wattColor}; line-height:1.2;">${watt} W</div>
            </div>`;
    }
    
    // Data aktual baterai
    if (bmsV > 0) chargingContent += info('Tegangan Baterai', `${bmsV} mV (${(bmsV/1000).toFixed(2)} V)`);
    if (bmsA > 0) chargingContent += info('Arus Pengisian', `${bmsA} mA`);
    else chargingContent += info('Arus Pengisian', 'Tidak terdeteksi');
    
    // Max capability
    if (maxA > 0) chargingContent += info('Max Charger Current', `${maxA} mA`);
    if (maxV > 0) chargingContent += info('Max Charger Voltage', `${maxV} mV`);
    
    // Fastcharge mode
    if (d.fastcharge_mode !== null) {
        const fcmText = d.fastcharge_mode > 0 ? 'Aktif' : 'Tidak Aktif';
        const fcmColor = d.fastcharge_mode > 0 ? 'success' : 'warning';
        chargingContent += info('Fast Charging Mode', '', { color: fcmColor, text: fcmText });
    }
    
    // Status kabel
    if (d.charging_cable_status) {
        chargingContent += info('Kualitas Kabel', '', { 
            color: d.charging_cable_class || 'success', 
            text: d.charging_cable_status 
        });
    }
    
} else {
    chargingContent = `
        <div style="background: rgba(255,255,255,.08); color: var(--text-muted); padding:20px; border-radius:8px; text-align:center;">
            <div style="font-size:32px;">🔌</div>
            <div style="font-weight:bold; margin-top:8px;">Tidak Sedang Mengisi</div>
            <div style="font-size:12px; margin-top:5px; opacity:0.8;">
                Colokkan charger ke HP untuk melihat data pengisian
            </div>
        </div>`;
}

html += section('⚡', 'Pengisian Baterai (Charging)', chargingContent);
        // === PENYIMPANAN & RAM ===
        let memContent = '';
        if (d.storage_total_gb) {
            memContent += progressBar('Penyimpanan Internal', 
                `${d.storage_used_gb} GB`, 
                `${d.storage_total_gb} GB`, 
                d.storage_percent);
            memContent += info('Sisa Penyimpanan', `${d.storage_free_gb} GB`);
        }
        if (d.ram_total_gb) {
            memContent += progressBar('Memori (RAM)', 
                `${d.ram_used_gb} GB`, 
                `${d.ram_total_gb} GB`, 
                d.ram_percent);
            memContent += info('RAM Tersedia', `${d.ram_free_gb} GB`);
        }
        html += section('💾', 'Penyimpanan & Memori', memContent);
        
        // === LAYAR & KAMERA ===
        let displayContent = '';
        displayContent += info('Resolusi Layar', d.screen_resolution);
        displayContent += info('Kerapatan Layar', d.screen_density ? `${d.screen_density} dpi` : null);
        displayContent += info('Ukuran Layar', d.screen_size_inch ? `${d.screen_size_inch} inci` : null);
        displayContent += info('Refresh Rate', d.screen_refresh_hz ? `${d.screen_refresh_hz} Hz` : null);
        displayContent += info('Jumlah Kamera', d.camera_count > 0 ? `${d.camera_count} kamera` : 'Tidak terdeteksi');
        html += section('📸', 'Layar & Kamera', displayContent);
        
        // === PROSESOR ===
        let cpuContent = '';
        cpuContent += info('Prosesor', d.cpu_abi);
        cpuContent += info('Jumlah Core', d.cpu_cores ? `${d.cpu_cores} core` : null);
        cpuContent += info('Kecepatan Maksimal', d.cpu_max_mhz ? `${d.cpu_max_mhz} MHz` : null);
        cpuContent += info('Chipset', d.hardware);
        cpuContent += info('GPU', d.gpu_gles);
        html += section('⚙️', 'Prosesor & Grafis', cpuContent);
        
        // === SENSOR ===
        let sensorContent = '';
        if (d.sensors_count_real > 0) {
            const sensorList = d.sensors_list.map(s => 
                `<span style="display:inline-block; background: rgba(255,255,255,.12); color: var(--accent-link); padding:4px 10px; border-radius:12px; font-size:12px; margin:3px;">${s}</span>`
            ).join('');
            sensorContent = `<div style="padding:10px 0;">${sensorList}</div>`;
        } else {
            sensorContent = `<div style="padding:15px; text-align:center; color: var(--text-muted); font-size:14px;">Sensor tidak dapat dibaca di perangkat ini</div>`;
        }
        html += section('🎯', `Sensor Terdeteksi`, sensorContent);
        
        // === SUHU ===
        let thermalContent = '';
        if (d.thermal_max_c) {
            const tempColor = d.thermal_max_c > 45 ? '#dc2626' : d.thermal_max_c > 40 ? '#f59e0b' : '#16a34a';
            const tempStatus = d.thermal_max_c > 45 ? 'Panas' : d.thermal_max_c > 40 ? 'Hangat' : 'Normal';
            thermalContent = `
                <div style="text-align:center; padding:15px 0;">
                    <div style="font-size:13px; color: var(--text-muted);">Suhu Tertinggi Saat Ini</div>
                    <div style="font-size:42px; font-weight:bold; color:${tempColor}; line-height:1.2;">${d.thermal_max_c}°C</div>
                    <div class="badge badge-${tempColor === '#dc2626' ? 'danger' : tempColor === '#f59e0b' ? 'warning' : 'success'}" style="margin-top:8px;">${tempStatus}</div>
                </div>`;
        }
        html += section('🌡️', 'Suhu Perangkat', thermalContent || '<div style="text-align:center; padding:15px; color: var(--text-muted);">Tidak tersedia</div>');
        
        // === JARINGAN ===
        let netContent = '';
        netContent += info('Operator', d.operator);
        netContent += info('Tipe Jaringan', d.network_type);
        netContent += info('Negara', d.country);
        html += section('📡', 'Jaringan Seluler', netContent);
        
        // === SISTEM ===
        let sysContent = '';
        if (d.apps_user !== undefined) {
            sysContent += info('Aplikasi Terinstall', `${d.apps_user} aplikasi`);
        }
        sysContent += info('Uptime', d.uptime);
        sysContent += info('Kernel', `<span style="font-size:11px;">${d.kernel}</span>`);
        html += section('ℹ️', 'Informasi Sistem', sysContent);
        
        // Tombol aksi
        html += `<button type="button" onclick="isiOtomatis()" class="btn btn-success" style="width:100%; padding:14px; font-size:15px;">
                    📝 Isi Otomatis ke Form Diagnostik
                </button>`;
        
        window._scanData = d;
        div.innerHTML = html;
        
    } catch (error) {
        div.innerHTML = `<div style="padding:15px; background: rgba(248,113,113,.16); border-radius:8px; color: var(--bad);">❌ <strong>Error:</strong> ${error.message}</div>`;
    } finally {
        btn.disabled = false;
        btn.textContent = '🔍 Scan Sekarang';
    }
}
// ============================================================
// ISI OTOMATIS: Isi form + Tambah baris tes baru dari hasil scan
// ============================================================
function isiOtomatis() {
    if (!window._scanData) return;
    const d = window._scanData;
    
    // STEP 1: Isi catatan pada tes default yang cocok
    const rows = document.querySelectorAll('#formDiagnostik tbody tr');
    rows.forEach(row => {
        const namaTes = row.querySelector('td')?.textContent.trim() || '';
        const inputCatatan = row.querySelector('input[type="text"]');
        if (!inputCatatan) return;
        
        if (namaTes.includes('Baterai')) {
            inputCatatan.value = `Level: ${d.battery_level}% | Health: ${d.battery_health} | Suhu: ${d.battery_temp}°C`;
        } else if (namaTes.includes('Layar Sentuh')) {
            inputCatatan.value = `Resolusi: ${d.screen_resolution} | Density: ${d.screen_density}`;
        } else if (namaTes.includes('Sensor')) {
            inputCatatan.value = `Terdeteksi ${d.sensors_count} sensor`;
        } else if (namaTes.includes('Wi-Fi')) {
            inputCatatan.value = `Operator: ${d.operator}`;
        } else if (namaTes.includes('Tampilan')) {
            inputCatatan.value = `Ukuran: ${d.screen_size} | Resolusi: ${d.screen_resolution}`;
        }
    });
    
    // STEP 2: Tambahkan baris tes BARU dari hasil scan (jika belum ada)
    tambahTesBaruDariScan(d);
    
    alert('✅ Data hasil scan berhasil diisikan ke form!');
}

// ============================================================
// TAMBAH BARIS TES BARU BERDASARKAN HASIL SCAN
// ============================================================
function tambahTesBaruDariScan(d) {
    const tbody = document.querySelector('#formDiagnostik table tbody');
    if (!tbody) return;
    
    // Daftar tes baru yang akan ditambahkan (hanya yang belum ada)
    const tesBaru = [
        { nama: 'Detail Baterai (Cycle Count & Capacity)', bobot: 4, hasil: 
            (parseInt(d.battery_cycle_count) > 500) ? 'peringatan' : 'lulus',
          catatan: `Cycle: ${d.battery_cycle_count} | Design: ${d.battery_design_cap} | Current: ${d.battery_current_cap}` },
        
        { nama: 'Kesehatan Penyimpanan (Storage)', bobot: 3, hasil: 'lulus',
          catatan: `${d.storage_total} total | ${d.storage_free} free | Health: ${d.storage_health}` },
        
        { nama: 'Status Memori (RAM)', bobot: 3, 
          hasil: (d.ram_percent > 85) ? 'peringatan' : 'lulus',
          catatan: `${d.ram_used} / ${d.ram_total} (${d.ram_percent}% used)` },
        
        { nama: 'Layar Original? (Part Status)', bobot: 4,
          hasil: (String(d.screen_is_replaced).toLowerCase().includes('true')) ? 'peringatan' : 'lulus',
          catatan: `Screen replaced: ${d.screen_is_replaced}` },
        
        { nama: 'Baterai Original? (Part Status)', bobot: 4,
          hasil: (String(d.battery_is_replaced).toLowerCase().includes('true')) ? 'peringatan' : 'lulus',
          catatan: `Battery replaced: ${d.battery_is_replaced}` },
        
        { nama: 'Kamera Original? (Part Status)', bobot: 3,
          hasil: 'lulus', catatan: `Camera replaced: ${d.camera_is_replaced}` },
        
        { nama: 'Deteksi Kerusakan Air (Moisture)', bobot: 5,
          hasil: (String(d.moisture_detected).toLowerCase().includes('true')) ? 'gagal' : 'lulus',
          catatan: `Moisture detected: ${d.moisture_detected}` },
        
        { nama: 'Suhu CPU / Thermal', bobot: 3,
          hasil: (parseFloat(d.thermal_cpu) > 45) ? 'peringatan' : 'lulus',
          catatan: `Suhu CPU: ${d.thermal_cpu}` },
        
        { nama: 'Security Patch / Update', bobot: 2, hasil: 'lulus',
          catatan: `Security patch: ${d.security_patch}` },
        
        { nama: 'Status FRP / Keamanan', bobot: 2, hasil: 'lulus',
          catatan: `FRP: ${d.frp_status}` }
    ];
    
    // Ambil daftar nama tes yang sudah ada di form
    const namaTesExisting = [];
    tbody.querySelectorAll('tr').forEach(row => {
        const nama = row.querySelector('td')?.textContent.trim() || '';
        if (nama) namaTesExisting.push(nama);
    });
    
    // Tambahkan hanya yang belum ada
    let no = namaTesExisting.length;
    tesBaru.forEach(tes => {
        if (namaTesExisting.includes(tes.nama)) return;
        
        const tr = document.createElement('tr');
        tr.style.background = 'rgba(74,222,128,.14)'; // hijau transparan sebagai penanda "dari scan"
        tr.innerHTML = `
            <td>${tes.nama} <span style="font-size:11px; background:#16a34a; color:#fff; padding:2px 6px; border-radius:8px;">AUTO</span></td>
            <td style="text-align:center;">${tes.bobot}</td>
            <td style="text-align:center;"><input type="radio" name="otomatis[${no}][hasil]" value="lulus" ${tes.hasil==='lulus'?'checked':''}></td>
            <td style="text-align:center;"><input type="radio" name="otomatis[${no}][hasil]" value="peringatan" ${tes.hasil==='peringatan'?'checked':''}></td>
            <td style="text-align:center;"><input type="radio" name="otomatis[${no}][hasil]" value="gagal" ${tes.hasil==='gagal'?'checked':''}></td>
            <td><input type="text" name="otomatis[${no}][catatan]" class="form-control" value="${tes.catatan}"></td>
            <input type="hidden" name="otomatis[${no}][nama]" value="${tes.nama}">
            <input type="hidden" name="otomatis[${no}][bobot]" value="${tes.bobot}">
        `;
        tbody.appendChild(tr);
        no++;
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>