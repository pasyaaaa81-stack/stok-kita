-- Data Demo Promosi STOK KITA (10 Produk UMKM + Transaksi Konsisten)
-- Terisolasi pada akun demo_umkm. Untuk akun aktif lain, gunakan includes/demo_data.php
-- atau tombol "Muat 10 Produk Contoh UMKM" saat katalog kosong.

USE stok_kita;

INSERT INTO users (nama_lengkap, username, password)
SELECT 'Toko Sembako Berkah (Demo)', 'demo_umkm', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'demo_umkm');

SET @demo_uid = (SELECT id FROM users WHERE username = 'demo_umkm' LIMIT 1);

INSERT IGNORE INTO categories (user_id, nama_kategori) VALUES
(@demo_uid, 'Bahan Pokok'),
(@demo_uid, 'Minyak & Bumbu'),
(@demo_uid, 'Protein & Segar'),
(@demo_uid, 'Makanan Instan'),
(@demo_uid, 'Minuman & Seduhan');

SET @cat_pokok   = (SELECT id FROM categories WHERE user_id = @demo_uid AND nama_kategori = 'Bahan Pokok' LIMIT 1);
SET @cat_minyak  = (SELECT id FROM categories WHERE user_id = @demo_uid AND nama_kategori = 'Minyak & Bumbu' LIMIT 1);
SET @cat_segar   = (SELECT id FROM categories WHERE user_id = @demo_uid AND nama_kategori = 'Protein & Segar' LIMIT 1);
SET @cat_instan  = (SELECT id FROM categories WHERE user_id = @demo_uid AND nama_kategori = 'Makanan Instan' LIMIT 1);
SET @cat_minuman = (SELECT id FROM categories WHERE user_id = @demo_uid AND nama_kategori = 'Minuman & Seduhan' LIMIT 1);

INSERT IGNORE INTO products (user_id, category_id, kode_barang, nama_barang, satuan, stok, stok_minimum, deskripsi) VALUES
(@demo_uid, @cat_pokok,   'BRG001', 'Beras Premium 5 kg',    'karung',  25, 8,  'Beras pulen kemasan 5 kg kualitas pilihan untuk kebutuhan rumah tangga.'),
(@demo_uid, @cat_minyak,  'BRG002', 'Minyak Goreng 1 Liter', 'botol',    3, 10, 'Minyak goreng kelapa sawit kemasan 1 liter jernih dan higienis.'),
(@demo_uid, @cat_pokok,   'BRG003', 'Gula Pasir 1 kg',       'bungkus', 15, 6,  'Gula pasir putih kristal bersih kemasan praktis 1 kg.'),
(@demo_uid, @cat_segar,   'BRG004', 'Telur Ayam 1 kg',       'kg',       0, 5,  'Telur ayam negeri segar langsung dari peternak lokal.'),
(@demo_uid, @cat_instan,  'BRG005', 'Mi Instan',             'pcs',     40, 15, 'Mi instan kemasan satuan siap jual untuk stok warung dan toko kelontong.'),
(@demo_uid, @cat_pokok,   'BRG006', 'Tepung Terigu 1 kg',    'bungkus', 12, 5,  'Tepung terigu serbaguna kemasan 1 kg untuk gorengan dan kue.'),
(@demo_uid, @cat_minuman, 'BRG007', 'Kopi Bubuk',            'bungkus',  4, 8,  'Kopi bubuk robusta aroma khas kemasan 165 gram siap seduh.'),
(@demo_uid, @cat_minuman, 'BRG008', 'Susu UHT',              'kotak',   18, 6,  'Susu UHT full cream kemasan kotak higienis siap konsumsi.'),
(@demo_uid, @cat_minyak,  'BRG009', 'Garam Dapur',           'bungkus', 20, 5,  'Garam dapur halus beryodium kemasan 250 gram untuk kebutuhan dapur.'),
(@demo_uid, @cat_minuman, 'BRG010', 'Air Mineral 600 ml',    'botol',    6, 12, 'Air mineral pegunungan kemasan botol praktis 600 ml.');
