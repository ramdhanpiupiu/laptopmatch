-- =====================================================================
-- Database Schema & Seed Data
-- Sistem Rekomendasi Pemilihan Laptop Berbasis Website Menggunakan Metode TOPSIS
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `laptop_topsis` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `laptop_topsis`;

-- Drop child tables first so the script can be safely re-imported.
DROP TABLE IF EXISTS `recommendation_details`;
DROP TABLE IF EXISTS `recommendations`;
DROP TABLE IF EXISTS `criteria`;
DROP TABLE IF EXISTS `laptops`;
DROP TABLE IF EXISTS `admins`;

-- 1. Tabel Admin
CREATE TABLE `admins` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `nama_lengkap` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Password hash default: 'admin123'
INSERT INTO `admins` (`username`, `password`, `nama_lengkap`, `email`) VALUES
('admin', '$2y$10$D7OQ4QERGpG1deHoRizZeuRhKhRHDayCY9Gr3F/taArDBjisLYZLK', 'Administrator LaptopMatch', 'admin@laptop.test');

-- 2. Tabel Laptop (Alternatif)
DROP TABLE IF EXISTS `laptops`;
CREATE TABLE `laptops` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `kode` VARCHAR(10) NOT NULL UNIQUE,
    `nama` VARCHAR(150) NOT NULL,
    `brand` VARCHAR(50) NOT NULL,
    `harga` DECIMAL(15,2) NOT NULL,
    `ram` INT NOT NULL COMMENT 'dalam GB',
    `storage` INT NOT NULL COMMENT 'dalam GB SSD/NVMe',
    `processor` VARCHAR(100) NOT NULL,
    `gpu` VARCHAR(100) NOT NULL,
    `layar` DECIMAL(4,1) NOT NULL COMMENT 'dalam Inch',
    `processor_score` INT NOT NULL COMMENT 'Skor performa prosesor skala 1-100',
    `gpu_score` INT NOT NULL COMMENT 'Skor performa grafis skala 1-100',
    `deskripsi` TEXT NULL,
    `gambar_url` VARCHAR(255) NULL,
    `unggulan` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Kriteria
DROP TABLE IF EXISTS `criteria`;
CREATE TABLE `criteria` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `kode` VARCHAR(10) NOT NULL UNIQUE,
    `field` VARCHAR(50) NOT NULL DEFAULT '',
    `nama` VARCHAR(100) NOT NULL,
    `atribut` ENUM('cost', 'benefit') NOT NULL,
    `bobot_default` DECIMAL(5,2) NOT NULL DEFAULT 1.00,
    `urutan` INT NOT NULL DEFAULT 0,
    `keterangan` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Hasil Rekomendasi (Riwayat Sesi Pengguna)
DROP TABLE IF EXISTS `recommendations`;
CREATE TABLE `recommendations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `kode_sesi` VARCHAR(64) NOT NULL,
    `nama_pengguna` VARCHAR(100) DEFAULT 'Pengunjung',
    `keperluan` VARCHAR(100) DEFAULT 'Umum',
    `total_alternatif` INT NOT NULL,
    `bobot_c1_harga` DECIMAL(6,4) NOT NULL,
    `bobot_c2_ram` DECIMAL(6,4) NOT NULL,
    `bobot_c3_storage` DECIMAL(6,4) NOT NULL,
    `bobot_c4_processor` DECIMAL(6,4) NOT NULL,
    `bobot_c5_gpu` DECIMAL(6,4) NOT NULL,
    `bobot_json` TEXT NULL,
    `top_laptop_id` INT NULL,
    `top_laptop_nama` VARCHAR(150) NULL,
    `top_score` DECIMAL(7,6) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_sesi` (`kode_sesi`),
    FOREIGN KEY (`top_laptop_id`) REFERENCES `laptops`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Detail Hasil Rekomendasi (Ranking tiap Laptop)
DROP TABLE IF EXISTS `recommendation_details`;
CREATE TABLE `recommendation_details` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `recommendation_id` INT NOT NULL,
    `laptop_id` INT NOT NULL,
    `jarak_positif` DECIMAL(10,6) NOT NULL,
    `jarak_negatif` DECIMAL(10,6) NOT NULL,
    `nilai_preferensi` DECIMAL(8,6) NOT NULL,
    `ranking` INT NOT NULL,
    `catatan_rekomendasi` TEXT NULL,
    FOREIGN KEY (`recommendation_id`) REFERENCES `recommendations`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`laptop_id`) REFERENCES `laptops`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- SEED DATA AWAL
-- =====================================================================

-- 5 Kriteria Dasar TOPSIS
INSERT INTO `criteria` (`kode`, `field`, `nama`, `atribut`, `bobot_default`, `urutan`, `keterangan`) VALUES
('C1', 'harga', 'Harga Laptop', 'cost', 25.00, 1, 'Biaya pembelian laptop dalam Rupiah (Cost: semakin murah nilai relatif semakin baik)'),
('C2', 'ram', 'Kapasitas RAM', 'benefit', 20.00, 2, 'Kapasitas memory RAM dalam Gigabyte (Benefit: semakin besar semakin baik)'),
('C3', 'storage', 'Kapasitas Penyimpanan', 'benefit', 15.00, 3, 'Kapasitas SSD berkecepatan tinggi dalam Gigabyte (Benefit)'),
('C4', 'processor_score', 'Performa Prosesor', 'benefit', 25.00, 4, 'Tolak ukur skor komputasi multi-thread dan single-core prosesor (Benefit: 1-100)'),
('C5', 'gpu_score', 'Kapasitas & Performa GPU', 'benefit', 15.00, 5, 'Tolak ukur kapabilitas grafis diskrit/terintegrasi (Benefit: 1-100)');

-- 12 Data Contoh Laptop Nyata & Terkini (C1: Harga, C2: RAM, C3: Storage, C4: Proc Score, C5: GPU Score)
INSERT INTO `laptops` 
(`kode`, `nama`, `brand`, `harga`, `ram`, `storage`, `processor`, `gpu`, `layar`, `processor_score`, `gpu_score`, `deskripsi`, `gambar_url`, `unggulan`) 
VALUES
('A01', 'ASUS Vivobook 14 A1404ZA', 'ASUS', 7299000.00, 8, 512, 'Intel Core i3-1215U', 'Intel UHD Graphics', 14.0, 55, 30, 'Laptop harian andalan mahasiswa dan pekerja kantoran, bodi ringkas dengan layar IPS FHD.', 'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?w=600&auto=format&fit=crop&q=80', 1),
('A02', 'Lenovo IdeaPad Slim 3 14IAH8', 'Lenovo', 8999000.00, 16, 512, 'Intel Core i5-12450H', 'Intel UHD Graphics', 14.0, 72, 35, 'Performa kencang berkat prosesor seri H dengan RAM 16GB dual-channel bawaan.', 'https://images.unsplash.com/photo-1588872657578-7efd1f1555ed?w=600&auto=format&fit=crop&q=80', 1),
('A03', 'Acer Aspire 5 Slim A515', 'Acer', 9499000.00, 16, 512, 'AMD Ryzen 5 7530U', 'AMD Radeon Graphics', 15.6, 70, 40, 'Layar lega 15.6 inci dengan baterai tahan lama dan pendinginan efisien.', 'https://images.unsplash.com/photo-1541807084-5c52b6b3adef?w=600&auto=format&fit=crop&q=80', 0),
('A04', 'HP Pavilion Aero 13-be2000', 'HP', 12499000.00, 16, 512, 'AMD Ryzen 7 7735U', 'AMD Radeon 680M', 13.3, 82, 58, 'Laptop ultra-ringan di bawah 1 kg dengan panel sRGB 100% dan GPU terintegrasi bertenaga.', 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?w=600&auto=format&fit=crop&q=80', 1),
('A05', 'ASUS TUF Gaming A15 FA506NF', 'ASUS', 10899000.00, 16, 512, 'AMD Ryzen 5 7535HS', 'NVIDIA GeForce RTX 2050 4GB', 15.6, 75, 68, 'Laptop gaming entry-level tangguh berstandar militer dengan layar refresh rate 144Hz.', 'https://images.unsplash.com/photo-1603302576837-37561b2e2302?w=600&auto=format&fit=crop&q=80', 1),
('A06', 'Lenovo LOQ 15IAX9', 'Lenovo', 14299000.00, 16, 512, 'Intel Core i5-12450HX', 'NVIDIA GeForce RTX 3050 6GB', 15.6, 78, 75, 'Gaming & kreasi konten seimbang dengan arsitektur pendingin ganda dan layar cerah.', 'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?w=600&auto=format&fit=crop&q=80', 1),
('A07', 'Acer Nitro V 15 ANV15-51', 'Acer', 14799000.00, 16, 512, 'Intel Core i5-13420H', 'NVIDIA GeForce RTX 4050 6GB', 15.6, 80, 84, 'Dilengkapi GPU arsitektur Ada Lovelace RTX 4050 berfitur DLSS 3 untuk render grafis dan gaming modern.', 'https://images.unsplash.com/photo-1525547719571-a2d4ac8945e2?w=600&auto=format&fit=crop&q=80', 1),
('A08', 'Apple MacBook Air M2 2022', 'Apple', 15999000.00, 8, 256, 'Apple Silicon M2 (8-Core CPU)', 'Apple 8-Core GPU', 13.6, 85, 65, 'Desain unibody aluminium ultra-tipis, efisiensi baterai hingga 18 jam dan Liquid Retina display.', 'https://images.unsplash.com/photo-1611186871348-b1ce696e52c9?w=600&auto=format&fit=crop&q=80', 1),
('A09', 'ASUS ROG Zephyrus G16 GU603VV', 'ASUS', 24999000.00, 16, 1024, 'Intel Core i7-13620H', 'NVIDIA GeForce RTX 4060 8GB', 16.0, 90, 92, 'Laptop tipis kelas flagship untuk profesional 3D rendering, video editing 4K, dan gaming kompetitif.', 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=600&auto=format&fit=crop&q=80', 1),
('A10', 'Lenovo Legion Slim 5 16APH8', 'Lenovo', 22499000.00, 16, 1024, 'AMD Ryzen 7 7840HS', 'NVIDIA GeForce RTX 4060 8GB', 16.0, 92, 92, 'Layar WQXGA 165Hz dengan performa prosesor Ryzen 7 bertenaga AI engine terintegrasi.', 'https://images.unsplash.com/photo-1588872657578-7efd1f1555ed?w=600&auto=format&fit=crop&q=80', 0),
('A11', 'MSI Modern 14 C12MO', 'MSI', 6899000.00, 8, 512, 'Intel Core i3-1215U', 'Intel UHD Graphics', 14.0, 54, 28, 'Opsi terjangkau dengan keyboard ergonomis backlit putih dan engsel 180 derajat.', 'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?w=600&auto=format&fit=crop&q=80', 0),
('A12', 'Axioo Hype 5 AMD X5', 'Axioo', 5299000.00, 8, 256, 'AMD Ryzen 5 5500U', 'AMD Radeon Vega 7', 14.0, 62, 38, 'Laptop karya anak bangsa dengan harga ramah kantong dan prosesor 6-core 12-thread responsif.', 'https://images.unsplash.com/photo-1588872657578-7efd1f1555ed?w=600&auto=format&fit=crop&q=80', 0);
