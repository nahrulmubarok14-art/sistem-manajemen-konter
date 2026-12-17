<?php
// includes/keuangan.php — bantuan untuk Catatan Pengeluaran dan Rekap Keuangan

function kategori_pengeluaran(): array {
    return [
        'operasional'      => 'Operasional',
        'gaji'             => 'Gaji / Upah',
        'sewa'             => 'Sewa Tempat',
        'listrik_internet' => 'Listrik & Internet',
        'peralatan'        => 'Peralatan & Perlengkapan',
        'lainnya'          => 'Lainnya',
    ];
}

function label_kategori(string $k): string {
    return kategori_pengeluaran()[$k] ?? $k;
}

// Mengembalikan tanggal (Y-m-d) jika valid, selain itu null
function tanggal_valid(?string $t): ?string {
    if ($t === null || $t === '') return null;
    $d = DateTime::createFromFormat('Y-m-d', $t);
    return ($d && $d->format('Y-m-d') === $t) ? $t : null;
}