
<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Metode permintaan tidak diizinkan.'
    ]);
    exit;
}

$code = trim($_POST['kode_barang'] ?? '');

if ($code === '') {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Kode barang tidak boleh kosong.'
    ]);
    exit;
}

try {
    $uid = current_user_id();

    $stmt = $pdo->prepare(
        'SELECT id, kode_barang, nama_barang, satuan, stok, stok_minimum, deskripsi
         FROM products
         WHERE user_id = ? AND kode_barang = ?
         LIMIT 1'
    );

    $stmt->execute([$uid, $code]);
    $product = $stmt->fetch();

    if (!$product) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Produk dengan kode tersebut tidak ditemukan.'
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Produk berhasil ditemukan.',
        'product' => $product
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan saat mencari produk.'
    ]);
}
