<?php
// diagnostics/scan_adb.php — VERSI FIXED (v3.1)
ini_set('display_errors', 0);      // matikan tampilan error ke output JSON
error_reporting(E_ALL);
header('Content-Type: application/json');
set_time_limit(90);

// Wajib login; session dilepas agar halaman lain tidak terblokir selama scan berjalan
if (!defined('ADB_AGENT')) {
    require_once __DIR__ . '/../includes/auth.php';
    session_write_close();
}

// ============================================================
// HELPER
// ============================================================
function adb($command) {
    $adbPath = realpath(__DIR__ . '/../tools/platform-tools/adb.exe');
    $fullCommand = 'cmd.exe /c "' . $adbPath . '" ' . $command . ' 2>&1';
    $output = [];
    $return_var = 0;
    @exec($fullCommand, $output, $return_var);
    return is_array($output) ? implode("\n", $output) : '';
}

function adbProp($prop) { 
    $v = trim(adb("shell getprop $prop")); 
    return $v !== '' ? $v : null;
}

function adbRead($path) {
    $out = trim(adb("shell cat $path"));
    if ($out === '' || stripos($out, 'No such file') !== false 
        || stripos($out, 'Permission denied') !== false 
        || stripos($out, 'error') !== false
        || stripos($out, 'not found') !== false) {
        return null;
    }
    return $out;
}

function toGB($bytes) {
    if (!is_numeric($bytes) || $bytes <= 0) return null;
    return round($bytes / 1073741824, 2);
}

// Ambil nilai aman dari array (hindari undefined index)
function arr($arr, $key, $default = null) {
    return (is_array($arr) && isset($arr[$key])) ? $arr[$key] : $default;
}

// ============================================================
// 1. CEK PERANGKAT
// ============================================================
$devicesOutput = adb('devices');
if (strpos($devicesOutput, "\tdevice") === false) {
    echo json_encode([
        'mode'  => 'simulasi',
        'pesan' => 'Tidak ada perangkat terdeteksi. Mode simulasi aktif.',
        'data'  => ['brand' => 'MOCK', 'model' => 'Simulasi']
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

$data = [];

// ============================================================
// 2. IDENTITAS
// ============================================================
$data['brand']            = adbProp('ro.product.brand');
$data['manufacturer']     = adbProp('ro.product.manufacturer');
$data['model']            = adbProp('ro.product.model');
$data['device']           = adbProp('ro.product.device');
$data['product_name']     = adbProp('ro.product.name');
$data['android_version']  = adbProp('ro.build.version.release');
$data['android_codename'] = adbProp('ro.build.version.codename');
$data['sdk']              = adbProp('ro.build.version.sdk');
$data['build_id']         = adbProp('ro.build.id');
$data['build_display']    = adbProp('ro.build.display.id');
$data['build_type']       = adbProp('ro.build.type');
$data['build_tags']       = adbProp('ro.build.tags');
$data['fingerprint']      = adbProp('ro.build.fingerprint');
$data['security_patch']   = adbProp('ro.build.version.security_patch');
$data['bootloader']       = adbProp('ro.bootloader');
$data['hardware']         = adbProp('ro.hardware');
$data['board']            = adbProp('ro.product.board');
$data['serial']           = adbProp('ro.serialno');
$data['cpu_abi']          = adbProp('ro.product.cpu.abi');
$data['cpu_abilist']      = adbProp('ro.product.cpu.abilist');
$data['timezone']         = adbProp('persist.sys.timezone');
$data['locale']           = adbProp('persist.sys.locale');

$kernelOut = trim(adb('shell uname -r'));
$data['kernel'] = $kernelOut !== '' ? $kernelOut : null;

$uptimeOut = trim(adb('shell uptime'));
$data['uptime'] = $uptimeOut !== '' ? $uptimeOut : null;

// CPU cores
$cpuInfo = adb('shell cat /proc/cpuinfo');
preg_match_all('/processor\s*:\s*(\d+)/', $cpuInfo, $cpuCores);
$data['cpu_cores'] = isset($cpuCores[1]) ? count($cpuCores[1]) : 0;

// CPU freq
$cpuMaxFreq = adbRead('/sys/devices/system/cpu/cpu0/cpufreq/cpuinfo_max_freq');
$data['cpu_max_mhz'] = ($cpuMaxFreq && is_numeric($cpuMaxFreq)) ? round((int)$cpuMaxFreq / 1000) : null;

// ============================================================
// 3. BATERAI
// ============================================================
$battPath = '/sys/class/power_supply/battery';
$battDump = adb('shell dumpsys battery');

// Level
$data['battery_level'] = 0;
if (preg_match('/level:\s*(\d+)/', $battDump, $mm)) $data['battery_level'] = (int)$mm[1];

// Tegangan — fix otomatis
$data['battery_voltage_mv'] = 0;
if (preg_match('/voltage:\s*(\d+)/', $battDump, $mm)) {
    $v = (int)$mm[1];
    // Redmi/Xiaomi laporkan dalam µV
    while ($v > 10000) $v = round($v / 1000);
    $data['battery_voltage_mv'] = $v;
}

// Suhu
$data['battery_temp_c'] = null;
if (preg_match('/temperature:\s*(\d+)/', $battDump, $mm)) {
    $t = (int)$mm[1];
    if ($t > 1000) $t = $t / 10;
    if ($t > 0 && $t < 100) $data['battery_temp_c'] = round($t, 1);
}

// Health
$data['battery_health'] = 'Unknown';
if (preg_match('/health:\s*(\d+)/', $battDump, $mm)) {
    $hMap = [1=>'Unknown', 2=>'Baik (Good)', 3=>'Overheat', 4=>'Mati (Dead)', 5=>'Over Voltage', 6=>'Gagal', 7=>'Dingin'];
    $data['battery_health'] = $hMap[(int)$mm[1]] ?? 'Unknown';
}

// Status
$data['battery_status'] = 'Unknown';
if (preg_match('/status:\s*(\d+)/', $battDump, $mm)) {
    $sMap = [1=>'Unknown', 2=>'Mengisi', 3=>'Menguras', 4=>'Tidak Mengisi', 5=>'Penuh'];
    $data['battery_status'] = $sMap[(int)$mm[1]] ?? 'Unknown';
}

// ---- Cycle count & Kapasitas ----
$data['battery_cycle_count'] = null;
$data['battery_current_mah'] = null;
$data['battery_design_mah']  = null;
$data['battery_health_pct']  = null;

// Baca uevent
$uevent = adbRead("$battPath/uevent");
if ($uevent) {
    foreach (explode("\n", $uevent) as $line) {
        if (strpos($line, '=') === false) continue;
        list($k, $v) = explode('=', $line, 2);
        $k = trim($k); $v = trim($v);
        
        if ($k === 'POWER_SUPPLY_CYCLE_COUNT' && is_numeric($v)) {
            $data['battery_cycle_count'] = (int)$v;
        }
        if (($k === 'POWER_SUPPLY_CHARGE_FULL' || $k === 'POWER_SUPPLY_ENERGY_FULL') && is_numeric($v)) {
            $data['battery_current_mah'] = (int)($v > 100000 ? $v / 1000 : $v);
        }
        if (($k === 'POWER_SUPPLY_CHARGE_FULL_DESIGN' || $k === 'POWER_SUPPLY_ENERGY_FULL_DESIGN') && is_numeric($v)) {
            $data['battery_design_mah'] = (int)($v > 100000 ? $v / 1000 : $v);
        }
    }
}

// Kalau tidak ada, coba dari file /sys
if ($data['battery_cycle_count'] === null) {
    foreach (["$battPath/cycle_count", '/sys/class/power_supply/bms/cycle_count'] as $p) {
        $v = adbRead($p);
        if ($v !== null && is_numeric($v)) { $data['battery_cycle_count'] = (int)$v; break; }
    }
}
if ($data['battery_current_mah'] === null) {
    foreach (["$battPath/charge_full", "$battPath/energy_full"] as $p) {
        $v = adbRead($p);
        if ($v !== null && is_numeric($v)) { $data['battery_current_mah'] = (int)($v > 100000 ? $v / 1000 : $v); break; }
    }
}
if ($data['battery_design_mah'] === null) {
    foreach (["$battPath/charge_full_design", "$battPath/energy_full_design"] as $p) {
        $v = adbRead($p);
        if ($v !== null && is_numeric($v)) { $data['battery_design_mah'] = (int)($v > 100000 ? $v / 1000 : $v); break; }
    }
}

// Hitung health %
if ($data['battery_current_mah'] && $data['battery_design_mah'] && $data['battery_design_mah'] > 0) {
    $data['battery_health_pct'] = round(($data['battery_current_mah'] / $data['battery_design_mah']) * 100);
}

// Teknologi
$tech = adbRead("$battPath/technology");
$data['battery_tech'] = $tech ?: 'Li-ion';

// ============================================================
// 3B. CHARGING & BATERAI DETAIL (Path: bms untuk Redmi)
// ============================================================
$bmsPath = '/sys/class/power_supply/bms';

// Fungsi konversi yang benar (hanya 1x bagi)
function normalizeValue($val, $unitType = 'auto') {
    $num = abs((int)$val);
    if ($num === 0) return 0;
    
    // Deteksi skala berdasarkan besarannya
    if ($num > 100000000) return round($num / 1000000); // nA/nV → A/V
    if ($num > 100000)    return round($num / 1000);    // µA/µV → mA/mV
    return $num;                                          // sudah mA/mV
}

// ---- Voltage baterai ----
$data['bms_voltage_mv'] = 0;
$bmsV = adbRead("$bmsPath/voltage_now");
if ($bmsV && is_numeric($bmsV)) {
    $v = normalizeValue($bmsV);
    // Voltage baterai biasanya 3000-5000 mV
    if ($v > 10000) $v = round($v / 1000);
    $data['bms_voltage_mv'] = $v;
}

// ---- Current dari bms (fallback ke berbagai field) ----
$data['bms_current_ma'] = 0;
$currentFields = ['current_now', 'av_current', 'fcc'];
foreach ($currentFields as $field) {
    $raw = adbRead("$bmsPath/$field");
    if ($raw !== null && is_numeric($raw)) {
        $a = abs((int)$raw);
        if ($a > 0) {
            // Normalisasi
            if ($a > 100000) $a = round($a / 1000);
            if ($a > 10000)  $a = round($a / 1000);
            $data['bms_current_ma'] = $a;
            break;
        }
    }
}

// ---- SOH (State of Health) ----
$data['battery_soh'] = null;
$soh = adbRead("$bmsPath/soh");
if ($soh && is_numeric($soh)) {
    $s = (int)$soh;
    if ($s > 0 && $s <= 100) {
        $data['battery_soh'] = $s;
        $data['battery_health_pct'] = $s;
    }
}

// ---- Cycle Count ----
$data['battery_cycle_count'] = null;
$cycle = adbRead("$bmsPath/cycle_count");
if ($cycle && is_numeric($cycle)) {
    $data['battery_cycle_count'] = (int)$cycle;
}

// ---- Kapasitas ----
$chargeFull = adbRead("$bmsPath/charge_full");
$chargeDesign = adbRead("$bmsPath/charge_full_design");

if ($chargeFull && is_numeric($chargeFull)) {
    $v = (int)$chargeFull;
    if ($v > 100000) $v = $v / 1000;
    $data['battery_current_mah'] = (int)$v;
}
if ($chargeDesign && is_numeric($chargeDesign)) {
    $v = (int)$chargeDesign;
    if ($v > 100000) $v = $v / 1000;
    $data['battery_design_mah'] = (int)$v;
}

// Health % dari kapasitas (kalau SOH tidak ada)
if ($data['battery_health_pct'] === null 
    && !empty($data['battery_current_mah']) 
    && !empty($data['battery_design_mah']) 
    && $data['battery_design_mah'] > 0) {
    $data['battery_health_pct'] = round(($data['battery_current_mah'] / $data['battery_design_mah']) * 100);
}

// ---- Suhu ----
$data['battery_temp_c'] = null;
$temp = adbRead("$bmsPath/temp");
if ($temp && is_numeric($temp)) {
    $t = (int)$temp;
    if ($t > 1000) $t = $t / 10;
    if ($t > 0 && $t < 100) $data['battery_temp_c'] = round($t, 1);
}

// ---- Teknologi ----
$techBms = adbRead("$bmsPath/technology");
if ($techBms) $data['battery_tech'] = $techBms;

// ---- Fast Charging Mode ----
$data['fastcharge_mode'] = null;
$fcm = adbRead("$bmsPath/fastcharge_mode");
if ($fcm !== null && is_numeric($fcm)) {
    $data['fastcharge_mode'] = (int)$fcm;
}

// ============================================================
// 3C. CHARGING (DETEKSI & KLASIFIKASI)
// ============================================================

// ---- Flag boolean untuk JS ----
$data['is_charging'] = (
    stripos($battDump, 'USB powered: true') !== false ||
    stripos($battDump, 'AC powered: true') !== false ||
    stripos($battDump, 'Wireless powered: true') !== false
) ? 1 : 0;

$data['battery_status_code'] = 0;
if (preg_match('/status:\s*(\d+)/', $battDump, $mm)) {
    $data['battery_status_code'] = (int)$mm[1];
}

// ---- Sumber charging ----
$data['charging_source'] = 'Tidak Mengisi';
if (stripos($battDump, 'AC powered: true') !== false) {
    $data['charging_source'] = 'AC Charger (Charger Asli)';
} elseif (stripos($battDump, 'USB powered: true') !== false) {
    $data['charging_source'] = 'USB Port (Laptop/Komputer)';
} elseif (stripos($battDump, 'Wireless powered: true') !== false) {
    $data['charging_source'] = 'Wireless Charging';
}

// ---- Max capability dari dumpsys (FIX konversi!) ----
$data['charger_max_current_ma'] = null;
$data['charger_max_voltage_mv'] = null;

if (preg_match('/Max charging current:\s*(\d+)/', $battDump, $mm)) {
    $v = (int)$mm[1];
    // 12400000 µA → 12400 mA (bagi 1000 SEKALI saja)
    if ($v > 100000) $v = round($v / 1000);
    $data['charger_max_current_ma'] = $v;
}
if (preg_match('/Max charging voltage:\s*(\d+)/', $battDump, $mm)) {
    $v = (int)$mm[1];
    // 11000000 µV → 11000 mV (bagi 1000 SEKALI saja)
    if ($v > 100000) $v = round($v / 1000);
    $data['charger_max_voltage_mv'] = $v;
}

// ---- Set charging current & voltage ----
$data['charging_current_ma'] = $data['bms_current_ma'];
$data['charging_voltage_mv'] = $data['bms_voltage_mv'];

// ---- Hitung daya (Watt) ----
$data['charging_power_w'] = null;
if ($data['charging_voltage_mv'] > 0 && $data['charging_current_ma'] > 0) {
    $watt = ($data['charging_voltage_mv'] * $data['charging_current_ma']) / 1000000;
    $data['charging_power_w'] = round($watt, 2);
}

// ---- Klasifikasi (FIX: cek status_code, bukan string) ----
$data['charging_quality'] = 'Tidak Mengisi';
$data['charging_status_class'] = 'off';
$data['charging_cable_status'] = null;
$data['charging_cable_class'] = null;

$isCurrentlyCharging = ($data['battery_status_code'] == 2 || $data['battery_status_code'] == 5);

if ($isCurrentlyCharging) {
    $amp = $data['charging_current_ma'];
    
    if ($amp == 0) {
        // Arus tidak terbaca, tapi HP charging
        $data['charging_quality'] = 'Sedang Mengisi';
        $data['charging_status_class'] = 'normal';
    } elseif ($amp < 500) {
        $data['charging_quality'] = 'Charging Lambat (Slow)';
        $data['charging_status_class'] = 'slow';
    } elseif ($amp < 1500) {
        $data['charging_quality'] = 'Charging Normal';
        $data['charging_status_class'] = 'normal';
    } elseif ($amp < 3000) {
        $data['charging_quality'] = 'Fast Charging';
        $data['charging_status_class'] = 'fast';
    } else {
        $data['charging_quality'] = 'Super Fast Charging';
        $data['charging_status_class'] = 'super';
    }
    
    // Kualitas kabel
    if ($data['charging_voltage_mv'] > 0) {
        if ($data['charging_voltage_mv'] < 3800 && $amp < 500) {
            $data['charging_cable_status'] = 'Kabel/Charger Lemah';
            $data['charging_cable_class'] = 'danger';
        } elseif ($amp >= 1500) {
            $data['charging_cable_status'] = 'Bagus (Fast Charging)';
            $data['charging_cable_class'] = 'success';
        } else {
            $data['charging_cable_status'] = 'Normal';
            $data['charging_cable_class'] = 'warning';
        }
    }
}

// ============================================================
// FLAG BOOLEAN (untuk menghindari mismatch string)
// ============================================================
$data['is_charging'] = (
    stripos($battDump, 'USB powered: true') !== false ||
    stripos($battDump, 'AC powered: true') !== false ||
    stripos($battDump, 'Wireless powered: true') !== false
) ? 1 : 0;

$data['battery_status_code'] = 0;
if (preg_match('/status:\s*(\d+)/', $battDump, $mm)) {
    $data['battery_status_code'] = (int)$mm[1];
}
// Kode: 1=Unknown, 2=Charging, 3=Discharging, 4=NotCharging, 5=Full
// ============================================================
// 4. PENYIMPANAN
// ============================================================
$diskstats = adb('shell dumpsys diskstats');

$data['storage_free_gb'] = null;
$data['storage_used_gb'] = null;
$data['storage_total_gb'] = null;
$data['storage_percent'] = 0;

if (preg_match('/Data-Free:\s*([\d,]+)\s*KB/', $diskstats, $mm)) {
    $data['storage_free_gb'] = round((int)str_replace(',', '', $mm[1]) / 1048576, 2);
}
if (preg_match('/Data-Used:\s*([\d,]+)\s*KB/', $diskstats, $mm)) {
    $data['storage_used_gb'] = round((int)str_replace(',', '', $mm[1]) / 1048576, 2);
}

if ($data['storage_free_gb'] !== null && $data['storage_used_gb'] !== null) {
    $data['storage_total_gb'] = round($data['storage_free_gb'] + $data['storage_used_gb'], 2);
    $data['storage_percent']  = $data['storage_total_gb'] > 0 
        ? round(($data['storage_used_gb'] / $data['storage_total_gb']) * 100) : 0;
} else {
    // Fallback: df /data
    $df = adb('shell df /data');
    foreach (explode("\n", $df) as $line) {
        if (strpos($line, '/data') !== false && stripos($line, 'Filesystem') === false) {
            $parts = preg_split('/\s+/', trim($line));
            if (count($parts) >= 4) {
                $totalKB = (int)str_replace(',', '', $parts[1]);
                $usedKB  = (int)str_replace(',', '', $parts[2]);
                $freeKB  = (int)str_replace(',', '', $parts[3]);
                $data['storage_total_gb'] = toGB($totalKB * 1024);
                $data['storage_used_gb']  = toGB($usedKB * 1024);
                $data['storage_free_gb']  = toGB($freeKB * 1024);
                $data['storage_percent']  = $totalKB > 0 ? round(($usedKB / $totalKB) * 100) : 0;
                break;
            }
        }
    }
}

// ============================================================
// 5. RAM
// ============================================================
$meminfo = adb('shell cat /proc/meminfo');
$totalKB = 0; $availKB = 0; $swapT = 0; $swapF = 0;

if (preg_match('/MemTotal:\s+(\d+)\s+kB/', $meminfo, $mm))     $totalKB = (int)$mm[1];
if (preg_match('/MemAvailable:\s+(\d+)\s+kB/', $meminfo, $mm)) $availKB = (int)$mm[1];
if (preg_match('/SwapTotal:\s+(\d+)\s+kB/', $meminfo, $mm))    $swapT = (int)$mm[1];
if (preg_match('/SwapFree:\s+(\d+)\s+kB/', $meminfo, $mm))     $swapF = (int)$mm[1];

$usedKB = $totalKB - $availKB;
$data['ram_total_gb'] = round($totalKB / 1048576, 2);
$data['ram_used_gb']  = round($usedKB / 1048576, 2);
$data['ram_free_gb']  = round($availKB / 1048576, 2);
$data['ram_percent']  = $totalKB > 0 ? round(($usedKB / $totalKB) * 100) : 0;
$data['swap_total_gb'] = round($swapT / 1048576, 2);
$data['swap_used_gb']  = round(($swapT - $swapF) / 1048576, 2);

// ============================================================
// 6. LAYAR
// ============================================================
$wmSize = adb('shell wm size');
$wmDensity = adb('shell wm density');

$data['screen_resolution'] = null;
$data['screen_density'] = 0;
$data['screen_size_inch'] = null;
$data['screen_refresh_hz'] = null;

if (preg_match('/Physical size:\s*(\d+x\d+)/', $wmSize, $mm))  $data['screen_resolution'] = $mm[1];
if (preg_match('/Physical density:\s*(\d+)/', $wmDensity, $mm)) $data['screen_density'] = (int)$mm[1];

if ($data['screen_resolution'] && $data['screen_density'] > 0) {
    $wh = explode('x', $data['screen_resolution']);
    if (count($wh) === 2) {
        $w = (int)$wh[0]; $h = (int)$wh[1];
        $data['screen_size_inch'] = round(sqrt($w*$w + $h*$h) / $data['screen_density'], 2);
    }
}

$displayDump = adb('shell dumpsys display');
if (preg_match('/mRefreshRate=([\d.]+)/', $displayDump, $mm)) {
    $data['screen_refresh_hz'] = round((float)$mm[1]);
}

// ============================================================
// 7. KAMERA
// ============================================================
// Coba cmd media.camera dulu (cara modern)
// Deteksi kamera dengan berbagai cara
$camCount = 0;
$cameraIds = [];

// Cara 1: cmd get-num-cameras
$camCountStr = trim(adb('shell cmd media.camera get-num-cameras 2>/dev/null'));
if (is_numeric($camCountStr) && (int)$camCountStr > 0) {
    $camCount = (int)$camCountStr;
    for ($i = 0; $i < $camCount; $i++) $cameraIds[] = $i;
} else {
    // Cara 2: parse dumpsys
    $camDump = adb('shell dumpsys media.camera');
    // Cari pola "Device 0" atau "Camera 0"
    if (preg_match_all('/Device\s+(\d+)/i', $camDump, $mm)) {
        $cameraIds = array_unique($mm[1]);
    } elseif (preg_match_all('/Camera\s+(\d+)/i', $camDump, $mm)) {
        $cameraIds = array_unique($mm[1]);
    }
    $camCount = count($cameraIds);
}

$data['camera_count'] = $camCount;
$data['camera_ids']   = !empty($cameraIds) ? implode(', ', $cameraIds) : '-';

// Fallback: dumpsys media.camera
if (!is_numeric($camCount) || (int)$camCount === 0) {
    $camDump = adb('shell dumpsys media.camera');
    $cameraIds = [];
    
    // Coba berbagai pola
    if (preg_match_all('/Camera\s+(\d+)\s+information/i', $camDump, $cameraMatches)) {
        $cameraIds = array_unique((array)$cameraMatches[1]);
    } elseif (preg_match_all('/Camera ID[:\s]+(\d+)/i', $camDump, $cameraMatches)) {
        $cameraIds = array_unique((array)$cameraMatches[1]);
    } elseif (preg_match_all('/id[:\s]+(\d+)\s+.*?facing/i', $camDump, $cameraMatches)) {
        $cameraIds = array_unique((array)$cameraMatches[1]);
    }
    
    $camCount = count($cameraIds);
    $data['camera_ids'] = !empty($cameraIds) ? implode(', ', $cameraIds) : '-';
} else {
    // Kalau dapat dari cmd, buat ids 0..N-1
    $ids = [];
    for ($i = 0; $i < (int)$camCount; $i++) $ids[] = $i;
    $data['camera_ids'] = implode(', ', $ids);
}

$data['camera_count'] = (int)$camCount;
// ============================================================
// 8. SENSOR
// ============================================================
$sensorDump = adb('shell dumpsys sensorservice');

// Total sensor
$data['sensors_total'] = 0;
if (preg_match('/Total\s+(\d+)\s+sensors/i', $sensorDump, $mm)) {
    $data['sensors_total'] = (int)$mm[1];
}

// Nama sensor — cari berbagai pola
$sensorNames = [];

// Coba pola 1: baris dengan "|" dan nama sensor
foreach (explode("\n", $sensorDump) as $line) {
    // Format umum: "0x00000001) NAMA_SENSOR | vendor"
    if (preg_match('/0x[0-9a-f]+\)\s+([A-Za-z][A-Za-z0-9\s_\-\.\(\)]{2,40}?)\s*\|/i', $line, $sm)) {
        $name = trim($sm[1]);
        if (!preg_match('/^(wakeup|non-?wakeup|connections?)$/i', $name)) {
            $sensorNames[] = $name;
        }
    }
}

// Kalau masih kosong, coba cara lain: baris "handle=0x..."
if (empty($sensorNames)) {
    foreach (explode("\n", $sensorDump) as $line) {
        if (preg_match('/\d+\s+0x[0-9a-f]+\s+([A-Za-z][A-Za-z0-9_\-\s]{2,40})/i', $line, $sm)) {
            $name = trim($sm[1]);
            if (!preg_match('/^(wakeup|non-?wakeup)$/i', $name)) {
                $sensorNames[] = $name;
            }
        }
    }
}

$data['sensors_list'] = array_slice(array_values(array_unique($sensorNames)), 0, 15);
$data['sensors_count_real'] = count($data['sensors_list']);

// Kalau tidak ada sensor terdeteksi, tampilkan "-"
if ($data['sensors_count_real'] === 0) {
    $data['sensors_list'] = [];
}
// ============================================================
// 9. THERMAL
// ============================================================
$thermalList = adb('shell ls /sys/class/thermal/ 2>/dev/null');
$thermalZones = [];
$maxTemp = 0;

if (preg_match_all('/thermal_zone(\d+)/', $thermalList, $mm)) {
    foreach (array_slice($mm[1], 0, 12) as $zoneNum) {
        $type = adbRead("/sys/class/thermal/thermal_zone$zoneNum/type");
        $temp = adbRead("/sys/class/thermal/thermal_zone$zoneNum/temp");
        if ($temp !== null && is_numeric($temp)) {
            $t = (int)$temp;
            if ($t > 1000) $t = round($t / 1000, 1);
            if ($t > 0 && $t < 120) {
                $thermalZones[] = ['zone' => $type ?: "zone$zoneNum", 'temp' => $t];
                if ($t > $maxTemp) $maxTemp = $t;
            }
        }
    }
}
$data['thermal_max_c'] = $maxTemp > 0 ? round($maxTemp, 1) : null;
$data['thermal_zones'] = $thermalZones;

// ============================================================
// 10. GPU
// ============================================================
$sfDump = adb('shell dumpsys SurfaceFlinger');
$data['gpu_gles']     = null;
$data['gpu_vendor']   = null;
$data['gpu_renderer'] = null;
$data['gpu_version']  = null;

if (preg_match('/GLES:\s*([^\n]+)/', $sfDump, $mm)) {
    $data['gpu_gles'] = trim($mm[1]);
}
if (preg_match('/Vendor\s*:\s*([^\n]+)/', $sfDump, $mm)) {
    $data['gpu_vendor'] = trim($mm[1]);
}
if (preg_match('/Renderer\s*:\s*([^\n]+)/', $sfDump, $mm)) {
    $data['gpu_renderer'] = trim($mm[1]);
}
if (preg_match('/Version\s*:\s*([^\n]+)/', $sfDump, $mm)) {
    $data['gpu_version'] = trim($mm[1]);
}

// ============================================================
// 11. JARINGAN
// ============================================================
$data['operator']      = adbProp('gsm.sim.operator.alpha') ?: 'Tidak ada SIM';
$data['operator_code'] = adbProp('gsm.sim.operator.numeric');
$data['country']       = adbProp('gsm.sim.operator.iso-country');
$data['network_type']  = adbProp('gsm.network.type');
$data['bt_mac']        = adbProp('ro.boot.btmacaddr');

// ============================================================
// 12. APPS
// ============================================================
// Aplikasi user (bukan sistem)
$pmUser = adb('shell pm list packages -3');
$data['apps_user'] = substr_count($pmUser, 'package:');

// Total semua (untuk info)
$pmAll = adb('shell pm list packages');
$data['apps_total'] = substr_count($pmAll, 'package:');
// ============================================================
// OUTPUT
// ============================================================
// Bersihkan nilai null dari JSON agar tidak error
echo json_encode([
    'mode'  => 'nyata',
    'pesan' => 'Perangkat berhasil discan dengan detail.',
    'data'  => $data
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
exit;