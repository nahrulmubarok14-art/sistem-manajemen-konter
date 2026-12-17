-- =====================================================================
-- Samawi Phone — Sistem Manajemen Konter
-- Database : db_samawi_konter
-- Cara pakai: phpMyAdmin -> tab Import -> pilih file ini -> Kirim.
--             (Jalankan SEKALI pada database baru. Jika ingin mengulang,
--              hapus dulu database db_samawi_konter.)
-- Isi      : struktur 13 tabel + data awal (akun admin, preset merek,
--            template tes diagnostik). Tidak ada data contoh transaksi.
-- Aktor    : satu peran saja (Petugas Toko) -> users.role = 'petugas'
-- Login awal: username `admin` (password sama seperti pada database lama)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `db_samawi_konter` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `db_samawi_konter`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;

--
-- Database: `db_samawi_konter`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `brand_presets`
--

CREATE TABLE `brand_presets` (
  `id` int(11) NOT NULL,
  `brand_key` varchar(50) NOT NULL,
  `brand_label` varchar(100) NOT NULL,
  `icon` varchar(10) DEFAULT '?',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `brand_presets`
--

INSERT INTO `brand_presets` (`id`, `brand_key`, `brand_label`, `icon`, `is_active`, `created_at`) VALUES
(1, 'samsung', 'Samsung', '📱', 1, '2026-10-13 19:31:20'),
(2, 'xiaomi', 'Xiaomi / Redmi / POCO', '📱', 1, '2026-10-13 19:31:20'),
(3, 'oppo', 'OPPO', '📱', 1, '2026-10-13 19:31:20'),
(4, 'vivo', 'Vivo', '📱', 1, '2026-10-13 19:31:20'),
(5, 'realme', 'Realme', '📱', 1, '2026-10-13 19:31:20'),
(6, 'iphone', 'Apple iPhone', '📱', 1, '2026-10-13 19:31:20'),
(7, 'huawei', 'Huawei', '📱', 1, '2026-10-13 19:31:20'),
(8, 'asus', 'ASUS', '📱', 1, '2026-10-13 19:31:20'),
(9, 'infinix', 'Infinix', '📱', 1, '2026-10-13 19:31:20'),
(10, 'generic', 'Merek Lain / Umum', '📱', 1, '2026-10-13 19:31:20');

-- --------------------------------------------------------

--
-- Struktur dari tabel `brand_test_templates`
--

CREATE TABLE `brand_test_templates` (
  `id` int(11) NOT NULL,
  `brand_id` int(11) NOT NULL,
  `kategori` enum('otomatis','manual') DEFAULT 'manual',
  `nama_tes` varchar(150) NOT NULL,
  `bobot` int(11) DEFAULT 3,
  `keterangan` text DEFAULT NULL,
  `urutan` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `brand_test_templates`
--

INSERT INTO `brand_test_templates` (`id`, `brand_id`, `kategori`, `nama_tes`, `bobot`, `keterangan`, `urutan`, `is_active`) VALUES
(1, 8, 'otomatis', 'Layar Sentuh (Touchscreen)', 5, NULL, 1, 1),
(2, 10, 'otomatis', 'Layar Sentuh (Touchscreen)', 5, NULL, 1, 1),
(3, 7, 'otomatis', 'Layar Sentuh (Touchscreen)', 5, NULL, 1, 1),
(4, 9, 'otomatis', 'Layar Sentuh (Touchscreen)', 5, NULL, 1, 1),
(5, 6, 'otomatis', 'Layar Sentuh (Touchscreen)', 5, NULL, 1, 1),
(6, 3, 'otomatis', 'Layar Sentuh (Touchscreen)', 5, NULL, 1, 1),
(7, 5, 'otomatis', 'Layar Sentuh (Touchscreen)', 5, NULL, 1, 1),
(8, 1, 'otomatis', 'Layar Sentuh (Touchscreen)', 5, NULL, 1, 1),
(9, 4, 'otomatis', 'Layar Sentuh (Touchscreen)', 5, NULL, 1, 1),
(10, 2, 'otomatis', 'Layar Sentuh (Touchscreen)', 5, NULL, 1, 1),
(11, 8, 'otomatis', 'Tampilan / Dead Pixel', 4, NULL, 2, 1),
(12, 10, 'otomatis', 'Tampilan / Dead Pixel', 4, NULL, 2, 1),
(13, 7, 'otomatis', 'Tampilan / Dead Pixel', 4, NULL, 2, 1),
(14, 9, 'otomatis', 'Tampilan / Dead Pixel', 4, NULL, 2, 1),
(15, 6, 'otomatis', 'Tampilan / Dead Pixel', 4, NULL, 2, 1),
(16, 3, 'otomatis', 'Tampilan / Dead Pixel', 4, NULL, 2, 1),
(17, 5, 'otomatis', 'Tampilan / Dead Pixel', 4, NULL, 2, 1),
(18, 1, 'otomatis', 'Tampilan / Dead Pixel', 4, NULL, 2, 1),
(19, 4, 'otomatis', 'Tampilan / Dead Pixel', 4, NULL, 2, 1),
(20, 2, 'otomatis', 'Tampilan / Dead Pixel', 4, NULL, 2, 1),
(21, 8, 'otomatis', 'Kamera Depan', 3, NULL, 3, 1),
(22, 10, 'otomatis', 'Kamera Depan', 3, NULL, 3, 1),
(23, 7, 'otomatis', 'Kamera Depan', 3, NULL, 3, 1),
(24, 9, 'otomatis', 'Kamera Depan', 3, NULL, 3, 1),
(25, 6, 'otomatis', 'Kamera Depan', 3, NULL, 3, 1),
(26, 3, 'otomatis', 'Kamera Depan', 3, NULL, 3, 1),
(27, 5, 'otomatis', 'Kamera Depan', 3, NULL, 3, 1),
(28, 1, 'otomatis', 'Kamera Depan', 3, NULL, 3, 1),
(29, 4, 'otomatis', 'Kamera Depan', 3, NULL, 3, 1),
(30, 2, 'otomatis', 'Kamera Depan', 3, NULL, 3, 1),
(31, 8, 'otomatis', 'Kamera Belakang', 3, NULL, 4, 1),
(32, 10, 'otomatis', 'Kamera Belakang', 3, NULL, 4, 1),
(33, 7, 'otomatis', 'Kamera Belakang', 3, NULL, 4, 1),
(34, 9, 'otomatis', 'Kamera Belakang', 3, NULL, 4, 1),
(35, 6, 'otomatis', 'Kamera Belakang', 3, NULL, 4, 1),
(36, 3, 'otomatis', 'Kamera Belakang', 3, NULL, 4, 1),
(37, 5, 'otomatis', 'Kamera Belakang', 3, NULL, 4, 1),
(38, 1, 'otomatis', 'Kamera Belakang', 3, NULL, 4, 1),
(39, 4, 'otomatis', 'Kamera Belakang', 3, NULL, 4, 1),
(40, 2, 'otomatis', 'Kamera Belakang', 3, NULL, 4, 1),
(41, 8, 'otomatis', 'Mikrofon', 3, NULL, 5, 1),
(42, 10, 'otomatis', 'Mikrofon', 3, NULL, 5, 1),
(43, 7, 'otomatis', 'Mikrofon', 3, NULL, 5, 1),
(44, 9, 'otomatis', 'Mikrofon', 3, NULL, 5, 1),
(45, 6, 'otomatis', 'Mikrofon', 3, NULL, 5, 1),
(46, 3, 'otomatis', 'Mikrofon', 3, NULL, 5, 1),
(47, 5, 'otomatis', 'Mikrofon', 3, NULL, 5, 1),
(48, 1, 'otomatis', 'Mikrofon', 3, NULL, 5, 1),
(49, 4, 'otomatis', 'Mikrofon', 3, NULL, 5, 1),
(50, 2, 'otomatis', 'Mikrofon', 3, NULL, 5, 1),
(51, 8, 'otomatis', 'Speaker / Suara', 3, NULL, 6, 1),
(52, 10, 'otomatis', 'Speaker / Suara', 3, NULL, 6, 1),
(53, 7, 'otomatis', 'Speaker / Suara', 3, NULL, 6, 1),
(54, 9, 'otomatis', 'Speaker / Suara', 3, NULL, 6, 1),
(55, 6, 'otomatis', 'Speaker / Suara', 3, NULL, 6, 1),
(56, 3, 'otomatis', 'Speaker / Suara', 3, NULL, 6, 1),
(57, 5, 'otomatis', 'Speaker / Suara', 3, NULL, 6, 1),
(58, 1, 'otomatis', 'Speaker / Suara', 3, NULL, 6, 1),
(59, 4, 'otomatis', 'Speaker / Suara', 3, NULL, 6, 1),
(60, 2, 'otomatis', 'Speaker / Suara', 3, NULL, 6, 1),
(61, 8, 'otomatis', 'Wi-Fi', 3, NULL, 7, 1),
(62, 10, 'otomatis', 'Wi-Fi', 3, NULL, 7, 1),
(63, 7, 'otomatis', 'Wi-Fi', 3, NULL, 7, 1),
(64, 9, 'otomatis', 'Wi-Fi', 3, NULL, 7, 1),
(65, 6, 'otomatis', 'Wi-Fi', 3, NULL, 7, 1),
(66, 3, 'otomatis', 'Wi-Fi', 3, NULL, 7, 1),
(67, 5, 'otomatis', 'Wi-Fi', 3, NULL, 7, 1),
(68, 1, 'otomatis', 'Wi-Fi', 3, NULL, 7, 1),
(69, 4, 'otomatis', 'Wi-Fi', 3, NULL, 7, 1),
(70, 2, 'otomatis', 'Wi-Fi', 3, NULL, 7, 1),
(71, 8, 'otomatis', 'Bluetooth', 2, NULL, 8, 1),
(72, 10, 'otomatis', 'Bluetooth', 2, NULL, 8, 1),
(73, 7, 'otomatis', 'Bluetooth', 2, NULL, 8, 1),
(74, 9, 'otomatis', 'Bluetooth', 2, NULL, 8, 1),
(75, 6, 'otomatis', 'Bluetooth', 2, NULL, 8, 1),
(76, 3, 'otomatis', 'Bluetooth', 2, NULL, 8, 1),
(77, 5, 'otomatis', 'Bluetooth', 2, NULL, 8, 1),
(78, 1, 'otomatis', 'Bluetooth', 2, NULL, 8, 1),
(79, 4, 'otomatis', 'Bluetooth', 2, NULL, 8, 1),
(80, 2, 'otomatis', 'Bluetooth', 2, NULL, 8, 1),
(81, 8, 'otomatis', 'Sensor (Accel/Gyro)', 2, NULL, 9, 1),
(82, 10, 'otomatis', 'Sensor (Accel/Gyro)', 2, NULL, 9, 1),
(83, 7, 'otomatis', 'Sensor (Accel/Gyro)', 2, NULL, 9, 1),
(84, 9, 'otomatis', 'Sensor (Accel/Gyro)', 2, NULL, 9, 1),
(85, 6, 'otomatis', 'Sensor (Accel/Gyro)', 2, NULL, 9, 1),
(86, 3, 'otomatis', 'Sensor (Accel/Gyro)', 2, NULL, 9, 1),
(87, 5, 'otomatis', 'Sensor (Accel/Gyro)', 2, NULL, 9, 1),
(88, 1, 'otomatis', 'Sensor (Accel/Gyro)', 2, NULL, 9, 1),
(89, 4, 'otomatis', 'Sensor (Accel/Gyro)', 2, NULL, 9, 1),
(90, 2, 'otomatis', 'Sensor (Accel/Gyro)', 2, NULL, 9, 1),
(91, 8, 'otomatis', 'GPS / Lokasi', 2, NULL, 10, 1),
(92, 10, 'otomatis', 'GPS / Lokasi', 2, NULL, 10, 1),
(93, 7, 'otomatis', 'GPS / Lokasi', 2, NULL, 10, 1),
(94, 9, 'otomatis', 'GPS / Lokasi', 2, NULL, 10, 1),
(95, 6, 'otomatis', 'GPS / Lokasi', 2, NULL, 10, 1),
(96, 3, 'otomatis', 'GPS / Lokasi', 2, NULL, 10, 1),
(97, 5, 'otomatis', 'GPS / Lokasi', 2, NULL, 10, 1),
(98, 1, 'otomatis', 'GPS / Lokasi', 2, NULL, 10, 1),
(99, 4, 'otomatis', 'GPS / Lokasi', 2, NULL, 10, 1),
(100, 2, 'otomatis', 'GPS / Lokasi', 2, NULL, 10, 1),
(101, 8, 'otomatis', 'Baterai (Status)', 4, NULL, 11, 1),
(102, 10, 'otomatis', 'Baterai (Status)', 4, NULL, 11, 1),
(103, 7, 'otomatis', 'Baterai (Status)', 4, NULL, 11, 1),
(104, 9, 'otomatis', 'Baterai (Status)', 4, NULL, 11, 1),
(105, 6, 'otomatis', 'Baterai (Status)', 4, NULL, 11, 1),
(106, 3, 'otomatis', 'Baterai (Status)', 4, NULL, 11, 1),
(107, 5, 'otomatis', 'Baterai (Status)', 4, NULL, 11, 1),
(108, 1, 'otomatis', 'Baterai (Status)', 4, NULL, 11, 1),
(109, 4, 'otomatis', 'Baterai (Status)', 4, NULL, 11, 1),
(110, 2, 'otomatis', 'Baterai (Status)', 4, NULL, 11, 1),
(128, 8, 'manual', 'Port Charging / USB', 5, NULL, 1, 1),
(129, 10, 'manual', 'Port Charging / USB', 5, NULL, 1, 1),
(130, 7, 'manual', 'Port Charging / USB', 5, NULL, 1, 1),
(131, 9, 'manual', 'Port Charging / USB', 5, NULL, 1, 1),
(132, 6, 'manual', 'Port Charging / USB', 5, NULL, 1, 1),
(133, 3, 'manual', 'Port Charging / USB', 5, NULL, 1, 1),
(134, 5, 'manual', 'Port Charging / USB', 5, NULL, 1, 1),
(135, 1, 'manual', 'Port Charging / USB', 5, NULL, 1, 1),
(136, 4, 'manual', 'Port Charging / USB', 5, NULL, 1, 1),
(137, 2, 'manual', 'Port Charging / USB', 5, NULL, 1, 1),
(138, 8, 'manual', 'SIM & Sinyal Seluler', 5, NULL, 2, 1),
(139, 10, 'manual', 'SIM & Sinyal Seluler', 5, NULL, 2, 1),
(140, 7, 'manual', 'SIM & Sinyal Seluler', 5, NULL, 2, 1),
(141, 9, 'manual', 'SIM & Sinyal Seluler', 5, NULL, 2, 1),
(142, 6, 'manual', 'SIM & Sinyal Seluler', 5, NULL, 2, 1),
(143, 3, 'manual', 'SIM & Sinyal Seluler', 5, NULL, 2, 1),
(144, 5, 'manual', 'SIM & Sinyal Seluler', 5, NULL, 2, 1),
(145, 1, 'manual', 'SIM & Sinyal Seluler', 5, NULL, 2, 1),
(146, 4, 'manual', 'SIM & Sinyal Seluler', 5, NULL, 2, 1),
(147, 2, 'manual', 'SIM & Sinyal Seluler', 5, NULL, 2, 1),
(148, 8, 'manual', 'Fingerprint / Face Unlock', 4, NULL, 3, 1),
(149, 10, 'manual', 'Fingerprint / Face Unlock', 4, NULL, 3, 1),
(150, 7, 'manual', 'Fingerprint / Face Unlock', 4, NULL, 3, 1),
(151, 9, 'manual', 'Fingerprint / Face Unlock', 4, NULL, 3, 1),
(152, 6, 'manual', 'Fingerprint / Face Unlock', 4, NULL, 3, 1),
(153, 3, 'manual', 'Fingerprint / Face Unlock', 4, NULL, 3, 1),
(154, 5, 'manual', 'Fingerprint / Face Unlock', 4, NULL, 3, 1),
(155, 1, 'manual', 'Fingerprint / Face Unlock', 4, NULL, 3, 1),
(156, 4, 'manual', 'Fingerprint / Face Unlock', 4, NULL, 3, 1),
(157, 2, 'manual', 'Fingerprint / Face Unlock', 4, NULL, 3, 1),
(158, 8, 'manual', 'Jack Audio 3.5mm', 2, NULL, 4, 1),
(159, 10, 'manual', 'Jack Audio 3.5mm', 2, NULL, 4, 1),
(160, 7, 'manual', 'Jack Audio 3.5mm', 2, NULL, 4, 1),
(161, 9, 'manual', 'Jack Audio 3.5mm', 2, NULL, 4, 1),
(162, 6, 'manual', 'Jack Audio 3.5mm', 2, NULL, 4, 1),
(163, 3, 'manual', 'Jack Audio 3.5mm', 2, NULL, 4, 1),
(164, 5, 'manual', 'Jack Audio 3.5mm', 2, NULL, 4, 1),
(165, 1, 'manual', 'Jack Audio 3.5mm', 2, NULL, 4, 1),
(166, 4, 'manual', 'Jack Audio 3.5mm', 2, NULL, 4, 1),
(167, 2, 'manual', 'Jack Audio 3.5mm', 2, NULL, 4, 1),
(168, 8, 'manual', 'Tombol Fisik (Power/Volume)', 2, NULL, 5, 1),
(169, 10, 'manual', 'Tombol Fisik (Power/Volume)', 2, NULL, 5, 1),
(170, 7, 'manual', 'Tombol Fisik (Power/Volume)', 2, NULL, 5, 1),
(171, 9, 'manual', 'Tombol Fisik (Power/Volume)', 2, NULL, 5, 1),
(172, 6, 'manual', 'Tombol Fisik (Power/Volume)', 2, NULL, 5, 1),
(173, 3, 'manual', 'Tombol Fisik (Power/Volume)', 2, NULL, 5, 1),
(174, 5, 'manual', 'Tombol Fisik (Power/Volume)', 2, NULL, 5, 1),
(175, 1, 'manual', 'Tombol Fisik (Power/Volume)', 2, NULL, 5, 1),
(176, 4, 'manual', 'Tombol Fisik (Power/Volume)', 2, NULL, 5, 1),
(177, 2, 'manual', 'Tombol Fisik (Power/Volume)', 2, NULL, 5, 1),
(178, 8, 'manual', 'Kondisi Fisik (Bodi/Layar)', 3, NULL, 6, 1),
(179, 10, 'manual', 'Kondisi Fisik (Bodi/Layar)', 3, NULL, 6, 1),
(180, 7, 'manual', 'Kondisi Fisik (Bodi/Layar)', 3, NULL, 6, 1),
(181, 9, 'manual', 'Kondisi Fisik (Bodi/Layar)', 3, NULL, 6, 1),
(182, 6, 'manual', 'Kondisi Fisik (Bodi/Layar)', 3, NULL, 6, 1),
(183, 3, 'manual', 'Kondisi Fisik (Bodi/Layar)', 3, NULL, 6, 1),
(184, 5, 'manual', 'Kondisi Fisik (Bodi/Layar)', 3, NULL, 6, 1),
(185, 1, 'manual', 'Kondisi Fisik (Bodi/Layar)', 3, NULL, 6, 1),
(186, 4, 'manual', 'Kondisi Fisik (Bodi/Layar)', 3, NULL, 6, 1),
(187, 2, 'manual', 'Kondisi Fisik (Bodi/Layar)', 3, NULL, 6, 1),
(188, 8, 'manual', 'Suhu / Overheat', 3, NULL, 7, 1),
(189, 10, 'manual', 'Suhu / Overheat', 3, NULL, 7, 1),
(190, 7, 'manual', 'Suhu / Overheat', 3, NULL, 7, 1),
(191, 9, 'manual', 'Suhu / Overheat', 3, NULL, 7, 1),
(192, 6, 'manual', 'Suhu / Overheat', 3, NULL, 7, 1),
(193, 3, 'manual', 'Suhu / Overheat', 3, NULL, 7, 1),
(194, 5, 'manual', 'Suhu / Overheat', 3, NULL, 7, 1),
(195, 1, 'manual', 'Suhu / Overheat', 3, NULL, 7, 1),
(196, 4, 'manual', 'Suhu / Overheat', 3, NULL, 7, 1),
(197, 2, 'manual', 'Suhu / Overheat', 3, NULL, 7, 1),
(255, 1, 'manual', 'Knox Warranty Status', 5, 'Cek: Settings > About Phone > Status. Pastikan \"Knox Warranty Void: 0x0\" (belum pernah root)', 20, 1),
(256, 1, 'manual', 'Binary Counter / Root Check', 4, 'Volume Down + Power > Download Mode. Binary: Official (tidak di-root)', 21, 1),
(257, 1, 'manual', 'IMEI Sesuai Bodi', 5, 'Cek IMEI di dial *06 dan bandingkan dengan stiker di belakang', 22, 1),
(258, 1, 'manual', 'Samsung Account Lock', 4, 'Setting > Accounts. Pastikan tidak terkunci oleh Samsung Account sebelumnya', 23, 1),
(262, 2, 'manual', 'Bootloader Locked / Unlocked', 5, 'Cek: Setting > About Phone > Status > MIUI Version klik 7x. Fastboot mode cek \"Bootloader Locked\"', 20, 1),
(263, 2, 'manual', 'MIUI Region Check', 3, 'Cek region: biasanya CN (China) atau Global. CN tidak bisa update via OTA', 21, 1),
(264, 2, 'manual', 'Mi Account Lock / FRP', 4, 'Pastikan tidak terkunci Mi Account dari pemilik sebelumnya', 22, 1),
(265, 2, 'manual', 'Anti-Rollback Version', 3, 'Cek versi ARB. Downgrade di bawah ARB akan brick perangkat', 23, 1),
(269, 6, 'manual', 'iCloud Activation Lock', 5, 'Cek: Settings > [Nama] > iCloud. Jika ter-lock = tidak bisa dipakai', 20, 1),
(270, 6, 'manual', 'Battery Health (%)', 5, 'Cek: Settings > Battery > Battery Health. Minimum 80% untuk normal', 21, 1),
(271, 6, 'manual', 'IMEI Sesuai Bodi', 5, 'Cek IMEI di dial *#06# dan bandingkan dengan SIM tray', 22, 1),
(272, 6, 'manual', 'Parts & Service History', 4, 'Cek: Settings > General > About > Parts and Service History. Deteksi part bukan original', 23, 1),
(273, 6, 'manual', 'True Tone / Face ID', 4, 'Cek True Tone dan Face ID berfungsi. Kalau mati = pernah ganti LCD', 24, 1),
(276, 3, 'manual', 'ColorOS/Funtouch Version', 3, 'Cek versi ColorOS (Oppo/Realme) atau Funtouch (Vivo)', 20, 1),
(277, 5, 'manual', 'ColorOS/Funtouch Version', 3, 'Cek versi ColorOS (Oppo/Realme) atau Funtouch (Vivo)', 20, 1),
(278, 4, 'manual', 'ColorOS/Funtouch Version', 3, 'Cek versi ColorOS (Oppo/Realme) atau Funtouch (Vivo)', 20, 1),
(279, 3, 'manual', 'HeyTap Account Lock', 4, 'Cek akun HeyTap/Oppo Account tidak mengunci perangkat', 21, 1),
(280, 5, 'manual', 'HeyTap Account Lock', 4, 'Cek akun HeyTap/Oppo Account tidak mengunci perangkat', 21, 1),
(281, 4, 'manual', 'HeyTap Account Lock', 4, 'Cek akun HeyTap/Oppo Account tidak mengunci perangkat', 21, 1),
(282, 3, 'manual', 'IMEI Sesuai Bodi', 5, 'Cek IMEI *#06# vs stiker belakang', 22, 1),
(283, 5, 'manual', 'IMEI Sesuai Bodi', 5, 'Cek IMEI *#06# vs stiker belakang', 22, 1),
(284, 4, 'manual', 'IMEI Sesuai Bodi', 5, 'Cek IMEI *#06# vs stiker belakang', 22, 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `telepon` varchar(20) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `diagnostic_sessions`
--

CREATE TABLE `diagnostic_sessions` (
  `id` int(11) NOT NULL,
  `repair_id` int(11) NOT NULL,
  `technician_id` int(11) NOT NULL,
  `health_score` int(11) DEFAULT 0,
  `grade` varchar(20) DEFAULT NULL,
  `kesimpulan` text DEFAULT NULL,
  `rekomendasi` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `diagnostic_tests`
--

CREATE TABLE `diagnostic_tests` (
  `id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `kategori` enum('otomatis','manual') NOT NULL DEFAULT 'manual',
  `nama_tes` varchar(100) NOT NULL,
  `hasil` enum('lulus','peringatan','gagal') NOT NULL DEFAULT 'lulus',
  `bobot` int(11) NOT NULL DEFAULT 1,
  `catatan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `sku` varchar(50) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `brand` varchar(100) NOT NULL,
  `harga_beli` decimal(12,2) NOT NULL DEFAULT 0.00,
  `harga_jual` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stok` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `purchases`
--

CREATE TABLE `purchases` (
  `id` int(11) NOT NULL,
  `purchase_no` varchar(30) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `purchase_items`
--

CREATE TABLE `purchase_items` (
  `id` int(11) NOT NULL,
  `purchase_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `nama_produk` varchar(150) NOT NULL,
  `harga_beli` decimal(12,2) NOT NULL,
  `qty` int(11) NOT NULL,
  `subtotal` decimal(14,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `repairs`
--

CREATE TABLE `repairs` (
  `id` int(11) NOT NULL,
  `ticket_no` varchar(30) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `technician_id` int(11) DEFAULT NULL,
  `device_brand` varchar(100) NOT NULL,
  `device_model` varchar(100) NOT NULL,
  `imei` varchar(30) DEFAULT NULL,
  `keluhan` text NOT NULL,
  `status` enum('masuk','diagnosa','menunggu_konfirmasi','dikerjakan','selesai','diambil','batal') NOT NULL DEFAULT 'masuk',
  `estimasi_biaya` decimal(12,2) DEFAULT 0.00,
  `biaya_akhir` decimal(12,2) DEFAULT 0.00,
  `catatan_teknisi` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `sales`
--

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `invoice_no` varchar(30) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `bayar` decimal(14,2) NOT NULL DEFAULT 0.00,
  `kembalian` decimal(14,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `sale_items`
--

CREATE TABLE `sale_items` (
  `id` int(11) NOT NULL,
  `sale_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `nama_produk` varchar(150) NOT NULL,
  `harga` decimal(12,2) NOT NULL,
  `qty` int(11) NOT NULL,
  `subtotal` decimal(14,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `kontak_person` varchar(100) DEFAULT NULL,
  `telepon` varchar(20) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `telepon` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('petugas') NOT NULL DEFAULT 'petugas',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `nama`, `username`, `email`, `telepon`, `password`, `role`, `is_active`, `created_at`) VALUES
(1, 'Administrator', 'admin', NULL, NULL, '$2y$10$4X4gCWHsfJpl54DIDX4FIuZfCxfqKKfSO912TwBQU/H4/GlqTSnV.', 'petugas', 1, NOW());

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `brand_presets`
--
ALTER TABLE `brand_presets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `brand_key` (`brand_key`);

--
-- Indeks untuk tabel `brand_test_templates`
--
ALTER TABLE `brand_test_templates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `brand_id` (`brand_id`);

--
-- Indeks untuk tabel `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `diagnostic_sessions`
--
ALTER TABLE `diagnostic_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `repair_id` (`repair_id`),
  ADD KEY `technician_id` (`technician_id`);

--
-- Indeks untuk tabel `diagnostic_tests`
--
ALTER TABLE `diagnostic_tests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `session_id` (`session_id`);

--
-- Indeks untuk tabel `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`);

--
-- Indeks untuk tabel `purchases`
--
ALTER TABLE `purchases`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `purchase_no` (`purchase_no`),
  ADD KEY `supplier_id` (`supplier_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `purchase_items`
--
ALTER TABLE `purchase_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchase_id` (`purchase_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indeks untuk tabel `repairs`
--
ALTER TABLE `repairs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ticket_no` (`ticket_no`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `technician_id` (`technician_id`);

--
-- Indeks untuk tabel `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_no` (`invoice_no`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `sale_items`
--
ALTER TABLE `sale_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indeks untuk tabel `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `brand_presets`
--
ALTER TABLE `brand_presets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `brand_test_templates`
--
ALTER TABLE `brand_test_templates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `diagnostic_sessions`
--
ALTER TABLE `diagnostic_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `diagnostic_tests`
--
ALTER TABLE `diagnostic_tests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `purchases`
--
ALTER TABLE `purchases`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `purchase_items`
--
ALTER TABLE `purchase_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `repairs`
--
ALTER TABLE `repairs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `sale_items`
--
ALTER TABLE `sale_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `brand_test_templates`
--
ALTER TABLE `brand_test_templates`
  ADD CONSTRAINT `brand_test_templates_ibfk_1` FOREIGN KEY (`brand_id`) REFERENCES `brand_presets` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `diagnostic_sessions`
--
ALTER TABLE `diagnostic_sessions`
  ADD CONSTRAINT `diagnostic_sessions_ibfk_1` FOREIGN KEY (`repair_id`) REFERENCES `repairs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `diagnostic_sessions_ibfk_2` FOREIGN KEY (`technician_id`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `diagnostic_tests`
--
ALTER TABLE `diagnostic_tests`
  ADD CONSTRAINT `diagnostic_tests_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `diagnostic_sessions` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `purchases`
--
ALTER TABLE `purchases`
  ADD CONSTRAINT `purchases_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  ADD CONSTRAINT `purchases_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `purchase_items`
--
ALTER TABLE `purchase_items`
  ADD CONSTRAINT `purchase_items_ibfk_1` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `purchase_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Ketidakleluasaan untuk tabel `repairs`
--
ALTER TABLE `repairs`
  ADD CONSTRAINT `repairs_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `repairs_ibfk_2` FOREIGN KEY (`technician_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sales_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `sale_items`
--
ALTER TABLE `sale_items`
  ADD CONSTRAINT `sale_items_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sale_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

COMMIT;
SET FOREIGN_KEY_CHECKS = 1;
