<?php
require_once __DIR__ . '/app.php';

$host = 'localhost';
$user = 'root';
$pass = '';           // default XAMPP kosong
$db   = 'db_samawi_konter';

// Error MySQL dilempar sebagai exception (perilaku sama di semua versi PHP)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($host, $user, $pass, $db);
} catch (mysqli_sql_exception $e) {
    die('<p style="font-family:sans-serif;padding:20px">Koneksi database gagal: ' . htmlspecialchars($e->getMessage())
      . '<br><br>Pastikan MySQL di XAMPP sudah aktif dan database <b>' . htmlspecialchars($db)
      . '</b> sudah di-import dari <code>database/db_samawi_konter.sql</code>.</p>');
}

$conn->set_charset('utf8mb4');
$conn->query("SET time_zone = '+07:00'");
