<?php
declare(strict_types=1);

/**
 * Definisi 10 produk UMKM dan transaksi demonstrasi yang konsisten.
 */
function demo_catalog_definitions(): array {
    $categories = [
        'Bahan Pokok',
        'Minyak & Bumbu',
        'Protein & Segar',
        'Makanan Instan',
        'Minuman & Seduhan',
    ];

    $products = [
        [
            'kode' => 'BRG001',
            'nama' => 'Beras Premium 5 kg',
            'kategori' => 'Bahan Pokok',
            'satuan' => 'karung',
            'stok' => 25,
            'min' => 8,
            'deskripsi' => 'Beras pulen kemasan 5 kg kualitas pilihan untuk kebutuhan rumah tangga.',
        ],
        [
            'kode' => 'BRG002',
            'nama' => 'Minyak Goreng 1 Liter',
            'kategori' => 'Minyak & Bumbu',
            'satuan' => 'botol',
            'stok' => 3,
            'min' => 10,
            'deskripsi' => 'Minyak goreng kelapa sawit kemasan 1 liter jernih dan higienis.',
        ],
        [
            'kode' => 'BRG003',
            'nama' => 'Gula Pasir 1 kg',
            'kategori' => 'Bahan Pokok',
            'satuan' => 'bungkus',
            'stok' => 15,
            'min' => 6,
            'deskripsi' => 'Gula pasir putih kristal bersih kemasan praktis 1 kg.',
        ],
        [
            'kode' => 'BRG004',
            'nama' => 'Telur Ayam 1 kg',
            'kategori' => 'Protein & Segar',
            'satuan' => 'kg',
            'stok' => 0,
            'min' => 5,
            'deskripsi' => 'Telur ayam negeri segar langsung dari peternak lokal.',
        ],
        [
            'kode' => 'BRG005',
            'nama' => 'Mi Instan',
            'kategori' => 'Makanan Instan',
            'satuan' => 'pcs',
            'stok' => 40,
            'min' => 15,
            'deskripsi' => 'Mi instan kemasan satuan siap jual untuk stok warung dan toko kelontong.',
        ],
        [
            'kode' => 'BRG006',
            'nama' => 'Tepung Terigu 1 kg',
            'kategori' => 'Bahan Pokok',
            'satuan' => 'bungkus',
            'stok' => 12,
            'min' => 5,
            'deskripsi' => 'Tepung terigu serbaguna kemasan 1 kg untuk gorengan dan kue.',
        ],
        [
            'kode' => 'BRG007',
            'nama' => 'Kopi Bubuk',
            'kategori' => 'Minuman & Seduhan',
            'satuan' => 'bungkus',
            'stok' => 4,
            'min' => 8,
            'deskripsi' => 'Kopi bubuk robusta aroma khas kemasan 165 gram siap seduh.',
        ],
        [
            'kode' => 'BRG008',
            'nama' => 'Susu UHT',
            'kategori' => 'Minuman & Seduhan',
            'satuan' => 'kotak',
            'stok' => 18,
            'min' => 6,
            'deskripsi' => 'Susu UHT full cream kemasan kotak higienis siap konsumsi.',
        ],
        [
            'kode' => 'BRG009',
            'nama' => 'Garam Dapur',
            'kategori' => 'Minyak & Bumbu',
            'satuan' => 'bungkus',
            'stok' => 20,
            'min' => 5,
            'deskripsi' => 'Garam dapur halus beryodium kemasan 250 gram untuk kebutuhan dapur.',
        ],
        [
            'kode' => 'BRG010',
            'nama' => 'Air Mineral 600 ml',
            'kategori' => 'Minuman & Seduhan',
            'satuan' => 'botol',
            'stok' => 6,
            'min' => 12,
            'deskripsi' => 'Air mineral pegunungan kemasan botol praktis 600 ml.',
        ],
    ];

    $transactions = [
        ['kode' => 'BRG001', 'jenis' => 'masuk',  'jumlah' => 30, 'sebelum' => 0,  'sesudah' => 30, 'ket' => 'Pembelian stok awal dari distributor beras', 'offset' => '-5 days 09:15:00'],
        ['kode' => 'BRG002', 'jenis' => 'masuk',  'jumlah' => 15, 'sebelum' => 0,  'sesudah' => 15, 'ket' => 'Restock minyak goreng 1 liter',              'offset' => '-4 days 10:30:00'],
        ['kode' => 'BRG003', 'jenis' => 'masuk',  'jumlah' => 20, 'sebelum' => 0,  'sesudah' => 20, 'ket' => 'Pasokan gula pasir mingguan',                'offset' => '-4 days 14:20:00'],
        ['kode' => 'BRG004', 'jenis' => 'masuk',  'jumlah' => 10, 'sebelum' => 0,  'sesudah' => 10, 'ket' => 'Pengiriman telur segar pagi hari',           'offset' => '-3 days 07:45:00'],
        ['kode' => 'BRG005', 'jenis' => 'masuk',  'jumlah' => 40, 'sebelum' => 0,  'sesudah' => 40, 'ket' => 'Pembelian 1 dus mi instan siap pajang',      'offset' => '-3 days 11:00:00'],
        ['kode' => 'BRG006', 'jenis' => 'masuk',  'jumlah' => 12, 'sebelum' => 0,  'sesudah' => 12, 'ket' => 'Pembelian tepung terigu kemasan 1 kg',       'offset' => '-2 days 09:00:00'],
        ['kode' => 'BRG007', 'jenis' => 'masuk',  'jumlah' => 10, 'sebelum' => 0,  'sesudah' => 10, 'ket' => 'Restock kopi bubuk kemasan',                 'offset' => '-2 days 13:10:00'],
        ['kode' => 'BRG008', 'jenis' => 'masuk',  'jumlah' => 24, 'sebelum' => 0,  'sesudah' => 24, 'ket' => 'Pengadaan 1 karton susu UHT',                'offset' => '-2 days 15:30:00'],
        ['kode' => 'BRG009', 'jenis' => 'masuk',  'jumlah' => 20, 'sebelum' => 0,  'sesudah' => 20, 'ket' => 'Pembelian stok garam dapur beryodium',       'offset' => '-1 days 08:30:00'],
        ['kode' => 'BRG010', 'jenis' => 'masuk',  'jumlah' => 24, 'sebelum' => 0,  'sesudah' => 24, 'ket' => 'Pembelian 1 dus air mineral 600 ml',         'offset' => '-1 days 10:15:00'],
        ['kode' => 'BRG001', 'jenis' => 'keluar', 'jumlah' => 5,  'sebelum' => 30, 'sesudah' => 25, 'ket' => 'Penjualan pelanggan toko harian',            'offset' => '-1 days 16:40:00'],
        ['kode' => 'BRG003', 'jenis' => 'keluar', 'jumlah' => 5,  'sebelum' => 20, 'sesudah' => 15, 'ket' => 'Penjualan eceran sembako',                   'offset' => '-1 days 17:15:00'],
        ['kode' => 'BRG007', 'jenis' => 'keluar', 'jumlah' => 6,  'sebelum' => 10, 'sesudah' => 4,  'ket' => 'Penjualan warung & pelanggan sekitar',       'offset' => '-16 hours'],
        ['kode' => 'BRG008', 'jenis' => 'keluar', 'jumlah' => 6,  'sebelum' => 24, 'sesudah' => 18, 'ket' => 'Penjualan minuman harian',                   'offset' => '-12 hours'],
        ['kode' => 'BRG010', 'jenis' => 'keluar', 'jumlah' => 18, 'sebelum' => 24, 'sesudah' => 6,  'ket' => 'Pesanan acara & penjualan harian',           'offset' => '-8 hours'],
        ['kode' => 'BRG002', 'jenis' => 'keluar', 'jumlah' => 12, 'sebelum' => 15, 'sesudah' => 3,  'ket' => 'Pesanan paket sembako warga',                'offset' => '-5 hours'],
        ['kode' => 'BRG004', 'jenis' => 'keluar', 'jumlah' => 10, 'sebelum' => 10, 'sesudah' => 0,  'ket' => 'Terjual habis pada penjualan pagi',          'offset' => '-2 hours'],
    ];

    return [
        'categories' => $categories,
        'products' => $products,
        'transactions' => $transactions,
    ];
}

/**
 * Mengisi data demonstrasi secara aman & idempoten untuk user_id tertentu.
 * - Tidak menghapus data lama (kecuali $forceReset = true pada akun demo_umkm).
 * - Tidak menggandakan produk jika kode_barang sudah ada.
 * - Tidak menyentuh data milik user_id lain.
 */
function seed_demo_for_user(PDO $pdo, int $uid, bool $forceReset = false): array {
    $defs = demo_catalog_definitions();
    $insertedProducts = 0;
    $insertedTransactions = 0;

    $pdo->beginTransaction();
    try {
        $uCheck = $pdo->prepare('SELECT id FROM users WHERE id = ? LIMIT 1');
        $uCheck->execute([$uid]);
        if (!$uCheck->fetch()) {
            throw new RuntimeException('Pengguna target tidak ditemukan.');
        }

        if ($forceReset) {
            $pdo->prepare('DELETE FROM stock_transactions WHERE user_id = ?')->execute([$uid]);
            $pdo->prepare('DELETE FROM products WHERE user_id = ?')->execute([$uid]);
            $pdo->prepare('DELETE FROM categories WHERE user_id = ?')->execute([$uid]);
        }

        $catMap = [];
        $findCat = $pdo->prepare('SELECT id FROM categories WHERE user_id = ? AND nama_kategori = ? LIMIT 1');
        $insCat = $pdo->prepare('INSERT INTO categories (user_id, nama_kategori) VALUES (?, ?)');

        foreach ($defs['categories'] as $catName) {
            $findCat->execute([$uid, $catName]);
            $catRow = $findCat->fetch();
            if ($catRow) {
                $catMap[$catName] = (int)$catRow['id'];
            } else {
                $insCat->execute([$uid, $catName]);
                $catMap[$catName] = (int)$pdo->lastInsertId();
            }
        }

        $findProd = $pdo->prepare('SELECT id FROM products WHERE user_id = ? AND kode_barang = ? LIMIT 1');
        $insProd = $pdo->prepare(
            'INSERT INTO products (user_id, category_id, kode_barang, nama_barang, satuan, stok, stok_minimum, deskripsi)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $newlySeededProductIds = [];
        foreach ($defs['products'] as $item) {
            $findProd->execute([$uid, $item['kode']]);
            $existingProd = $findProd->fetch();
            if ($existingProd) {
                continue;
            }
            $insProd->execute([
                $uid,
                $catMap[$item['kategori']] ?? null,
                $item['kode'],
                $item['nama'],
                $item['satuan'],
                $item['stok'],
                $item['min'],
                $item['deskripsi'],
            ]);
            $newlySeededProductIds[$item['kode']] = (int)$pdo->lastInsertId();
            $insertedProducts++;
        }

        if ($newlySeededProductIds) {
            $insTx = $pdo->prepare(
                'INSERT INTO stock_transactions (user_id, product_id, jenis, jumlah, stok_sebelum, stok_sesudah, keterangan, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );

            foreach ($defs['transactions'] as $tx) {
                $pid = $newlySeededProductIds[$tx['kode']] ?? 0;
                if ($pid <= 0) {
                    continue;
                }
                $createdAt = date('Y-m-d H:i:s', strtotime($tx['offset']));
                $insTx->execute([
                    $uid,
                    $pid,
                    $tx['jenis'],
                    $tx['jumlah'],
                    $tx['sebelum'],
                    $tx['sesudah'],
                    $tx['ket'],
                    $createdAt,
                ]);
                $insertedTransactions++;
            }
        }

        $pdo->commit();
        return [
            'inserted_products' => $insertedProducts,
            'inserted_transactions' => $insertedTransactions,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Mengelola akun demo terisolasi (username: demo_umkm).
 */
function seed_demo_account(PDO $pdo, bool $forceReset = false): int {
    $demoUsername = 'demo_umkm';
    $demoName = 'Toko Sembako Berkah (Demo)';

    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$demoUsername]);
    $existing = $stmt->fetch();

    if ($existing) {
        $uid = (int)$existing['id'];
    } else {
        $demoPasswordHash = password_hash('demo12345', PASSWORD_DEFAULT);
        $insUser = $pdo->prepare('INSERT INTO users (nama_lengkap, username, password) VALUES (?, ?, ?)');
        $insUser->execute([$demoName, $demoUsername, $demoPasswordHash]);
        $uid = (int)$pdo->lastInsertId();
    }

    seed_demo_for_user($pdo, $uid, $forceReset);
    return $uid;
}
