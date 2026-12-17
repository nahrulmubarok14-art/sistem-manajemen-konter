# Samawi Phone — Sistem Manajemen Konter

Sistem Informasi Manajemen Toko HP Berbasis Web dengan Fitur Diagnostik Smartphone.
PHP Native + MySQL (XAMPP). Aktor tunggal: **Petugas Toko**.

## Pasang (XAMPP, Windows)
1. Aktifkan **Apache** dan **MySQL** di XAMPP Control Panel.
2. Salin folder ini ke `C:\xampp\htdocs\` (nama folder bebas; alamat otomatis menyesuaikan).
3. Buka `http://localhost/phpmyadmin` → tab **Import** → pilih `database/db_samawi_konter.sql` → **Kirim**.
   (Database baru `db_samawi_konter`; database lama `db_toko_hp` tidak disentuh.)
4. Buka `http://localhost/<nama-folder>/` → login `admin` (kata sandi sama seperti di database lama).
   Lupa kata sandi? Di CMD: `C:\xampp\php\php.exe -r "echo password_hash('admin123', PASSWORD_DEFAULT);"`
   lalu di phpMyAdmin ubah kolom `password` pada tabel `users` dengan hasilnya.

## Catatan teknis
- Koneksi DB: `config/database.php` (host localhost, user root, tanpa kata sandi).
- Alamat dasar (`BASE_URL`) dan fungsi bantu (`e()`, `rupiah()`, `tgl_indo()`, `ikon()`): `config/app.php`.
- ADB: `tools/platform-tools/adb.exe` dicari relatif terhadap folder proyek. Colokkan HP, aktifkan USB debugging.
- Grafik dashboard memakai Chart.js dari CDN (butuh internet); font memakai Google Fonts dengan cadangan font sistem.
- Zona waktu aplikasi dan koneksi MySQL: Asia/Jakarta (WIB).
