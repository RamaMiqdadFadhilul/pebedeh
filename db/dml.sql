-- =============================================
-- 1. ROLE (5 DATA)
-- =============================================
INSERT INTO role (nama_role) VALUES
('Administrator'),
('Petugas Gudang'),
('Kasir'),
('Supervisor'),
('Purchasing');

-- =============================================
-- 2. USER (5 DATA)
-- =============================================
-- Catatan: nilai password berupa contoh hash (gunakan bcrypt/argon2 dari backend/aplikasi)
INSERT INTO user (username, password, idrole) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('gudang1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2),
('kasir1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3),
('kasir2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3),
('purchasing1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 5);

-- =============================================
-- 3. SATUAN (5 DATA)
-- =============================================
INSERT INTO satuan (nama_satuan, status) VALUES
('Pcs', 1),
('Box', 1),
('Pack', 1),
('Botol', 1),
('Kg', 1);

-- =============================================
-- 4. VENDOR (5 DATA)
-- =============================================
-- Catatan: badan_hukum CHAR(1) (mis. 'P' = PT, 'C' = CV, 'U' = UD), status CHAR(1) (mis. '1' = Aktif, '0' = Nonaktif)
INSERT INTO vendor (nama_vendor, badan_hukum, status) VALUES
('PT Sumber Makmur Jaya', 'P', '1'),
('CV Berkah Abadi Sentosa', 'C', '1'),
('UD Mitra Sejahtera', 'U', '1'),
('PT Nusantara Distribusi', 'P', '1'),
('CV Karya Mandiri Utama', 'C', '1');

-- =============================================
-- 5. BARANG (5 DATA)
-- =============================================
-- Catatan: jenis CHAR(1) (mis. 'F' = Food/Makanan, 'B' = Beverage/Minuman, 'H' = Household/Kebutuhan Rumah Tangga)
INSERT INTO barang (jenis, nama, idsatuan, status, harga) VALUES
('F', 'Beras Premium 5kg', 5, 1, 68000),
('B', 'Air Mineral Botol 600ml', 4, 1, 3500),
('F', 'Mie Instan Goreng', 2, 1, 115000),
('H', 'Sabun Cuci Piring 750ml', 4, 1, 16000),
('H', 'Tisu Wajah 250 Sheets', 3, 1, 14000);

-- =============================================
-- 6. MARGIN_PENJUALAN (5 DATA)
-- =============================================
INSERT INTO margin_penjualan (persen, status, iduser) VALUES
(10.0, 1, 1),
(15.0, 1, 1),
(20.0, 1, 1),
(5.0, 0, 1),
(12.5, 1, 1);