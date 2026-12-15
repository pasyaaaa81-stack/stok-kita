<?php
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
    $baseUrl = app_base_url();

    $stmt = $pdo->prepare(
        'SELECT p.*, c.nama_kategori
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id AND c.user_id = p.user_id
         WHERE p.user_id = ? AND p.kode_barang = ?
         LIMIT 1'
    );

    $stmt->execute([$uid, $code]);
    $product = $stmt->fetch();

    if (!$product) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Produk dengan kode "' . $code . '" tidak ditemukan di katalog Anda.'
        ]);
        exit;
    }

    $statusInfo = stock_status_info((int)$product['stok'], (int)$product['stok_minimum']);
    $product['status_key'] = $statusInfo['key'];
    $product['status_label'] = $statusInfo['label'];
    $product['status_badge'] = $statusInfo['badge'];
    $product['thumbnail_url'] = product_thumbnail_url($product, $baseUrl);
    $product['fallback_url'] = product_fallback_url($baseUrl);
    if (isset($product['harga']) && $product['harga'] !== null) {
        $product['harga_formatted'] = rupiah((float)$product['harga']);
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
