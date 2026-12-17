<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../repairs/index.php');
    exit;
}

$repair_id        = (int)$_POST['repair_id'];
$catatan_tambahan = trim($_POST['catatan_tambahan'] ?? '');
$technician_id    = $_SESSION['user_id'];

// Gabungkan tes otomatis + manual
$semuaTes = [];
foreach (($_POST['otomatis'] ?? []) as $t) $semuaTes[] = ['kategori' => 'otomatis'] + $t;
foreach (($_POST['manual']   ?? []) as $t) $semuaTes[] = ['kategori' => 'manual']   + $t;

if (empty($semuaTes)) {
    die('Tidak ada tes yang diisi.');
}

// === HITUNG SKOR BERBOBOT ===
// lulus = 100%, peringatan = 50%, gagal = 0%
$bobotTotal = 0;
$skorDapat  = 0;
$masalah    = []; // daftar masalah untuk rekomendasi

foreach ($semuaTes as $t) {
    $bobot = (int)$t['bobot'];
    $bobotTotal += $bobot;

    switch ($t['hasil']) {
        case 'lulus':      $skorDapat += $bobot * 100; break;
        case 'peringatan': $skorDapat += $bobot * 50;  break;
        case 'gagal':      $skorDapat += 0;            break;
    }

    if ($t['hasil'] !== 'lulus') {
        $masalah[] = $t['nama'] . ' (' . $t['hasil'] . ')';
    }
}

$health_score = $bobotTotal > 0 ? round($skorDapat / $bobotTotal) : 0;

// === TENTUKAN GRADE ===
if ($health_score >= 90)      { $grade = 'Sangat Baik'; }
elseif ($health_score >= 75)  { $grade = 'Baik'; }
elseif ($health_score >= 50)  { $grade = 'Cukup'; }
else                          { $grade = 'Buruk'; }

// === KESIMPULAN OTOMATIS ===
if (empty($masalah)) {
    $kesimpulan = "Semua tes berjalan normal. Perangkat dalam kondisi baik.";
} else {
    $kesimpulan = "Ditemukan " . count($masalah) . " masalah pada perangkat:\n- " . implode("\n- ", $masalah);
}
if ($catatan_tambahan !== '') {
    $kesimpulan .= "\n\nCatatan Petugas: " . $catatan_tambahan;
}

// === REKOMENDASI OTOMATIS ===
$rekomendasi = "";
if ($health_score >= 90) {
    $rekomendasi = "Tidak diperlukan perbaikan. Perangkat siap digunakan.";
} elseif ($health_score >= 75) {
    $rekomendasi = "Perangkat masih layak digunakan. Disarankan pemeliharaan ringan (pembersihan, update software).";
} elseif ($health_score >= 50) {
    $rekomendasi = "Diperlukan perbaikan pada komponen yang bermasalah. Estimasi biaya sedang.";
} else {
    $rekomendasi = "Perangkat memerlukan perbaikan menyeluruh atau penggantian komponen utama. Disarankan konsultasi lanjutan.";
}

if (!empty($masalah)) {
    $rekomendasi .= "\n\nKomponen yang perlu ditindaklanjuti:\n- " . implode("\n- ", $masalah);
}

// === SIMPAN KE DATABASE ===
$conn->begin_transaction();

try {
    // 1. Simpan sesi diagnostik
    $stmt = $conn->prepare("INSERT INTO diagnostic_sessions 
                            (repair_id, technician_id, health_score, grade, kesimpulan, rekomendasi) 
                            VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiisss", $repair_id, $technician_id, $health_score, $grade, $kesimpulan, $rekomendasi);
    $stmt->execute();
    $session_id = $conn->insert_id;

    // 2. Simpan semua hasil tes
    $stmtTes = $conn->prepare("INSERT INTO diagnostic_tests 
                               (session_id, kategori, nama_tes, hasil, bobot, catatan) 
                               VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($semuaTes as $t) {
        $catatan = $t['catatan'] ?? '';
        $stmtTes->bind_param("isssis", $session_id, $t['kategori'], $t['nama'], $t['hasil'], $t['bobot'], $catatan);
        $stmtTes->execute();
    }

    // 3. Update status repair ke 'menunggu_konfirmasi' & isi estimasi otomatis (opsional)
    $stmtR = $conn->prepare("UPDATE repairs SET status='menunggu_konfirmasi' WHERE id=?");
    $stmtR->bind_param("i", $repair_id);
    $stmtR->execute();

    $conn->commit();

    header("Location: report.php?id=$session_id");
    exit;

} catch (Exception $e) {
    $conn->rollback();
    die('Diagnostik gagal disimpan: ' . $e->getMessage());
}