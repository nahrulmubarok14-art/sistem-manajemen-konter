<?php
ob_start();   // tampung keluaran tak sengaja (peringatan/notice) agar PDF tidak rusak
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/servis.php';

$id = (int)($_GET['id'] ?? 0);
$d = nota_servis_data($conn, $id);

if (!$d) {
    die('Tiket tidak ditemukan.');
}
if (empty($d['payment_id'])) {
    echo "<script>alert('Tiket ini belum dibayar, nota belum tersedia.'); window.location='detail.php?id={$id}';</script>";
    exit;
}

$format = $_GET['format'] ?? 'pdf';
$info = '';

if ($format !== 'html') {
    if (dompdf_muat()) {
        $pdf = null;
        try {
            error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);   // Dompdf lama sering memicu peringatan di PHP 8
            $opsi = new Dompdf\Options();
            $opsi->set('isRemoteEnabled', false);
            $opsi->set('defaultFont', 'DejaVu Sans');

            $dompdf = new Dompdf\Dompdf($opsi);
            $dompdf->loadHtml(nota_servis_html($d, true), 'UTF-8');
            $dompdf->setPaper('A5', 'portrait');
            $dompdf->render();
            $pdf = $dompdf->output();
        } catch (Throwable $ex) {
            $info = 'Pembuatan PDF gagal (' . $ex->getMessage() . '). Menampilkan halaman cetak.';
        }

        if ($pdf !== null) {
            $namaFile = 'Nota-Servis-' . preg_replace('/[^A-Za-z0-9_-]/', '', $d['nota_no']) . '.pdf';
            while (ob_get_level() > 0) ob_end_clean();
            header('Content-Type: application/pdf');
            header('Content-Disposition: ' . (isset($_GET['unduh']) ? 'attachment' : 'inline') . '; filename="' . $namaFile . '"');
            header('Content-Length: ' . strlen($pdf));
            echo $pdf;
            exit;
        }
    } else {
        $info = 'Dompdf tidak ditemukan atau versinya tidak didukung (butuh Dompdf 1.x/2.x/3.x di tools/dompdf). Nota ditampilkan sebagai halaman cetak (Cetak > Simpan sebagai PDF).';
    }
}

// Cadangan: halaman cetak browser
$html = nota_servis_html($d, false, $info);
while (ob_get_level() > 0) ob_end_clean();
echo $html;