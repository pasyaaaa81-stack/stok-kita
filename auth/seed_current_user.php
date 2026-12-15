<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/demo_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../dashboard.php');
}

verify_csrf();

try {
    $res = seed_demo_for_user($pdo, current_user_id(), false);
    if ($res['inserted_products'] > 0) {
        flash('success', $res['inserted_products'] . ' produk demo UMKM dan ' . $res['inserted_transactions'] . ' transaksi berhasil ditambahkan.');
    } else {
        flash('info', 'Produk contoh UMKM sudah tersedia di akun Anda.');
    }
} catch (Throwable $e) {
    flash('error', 'Gagal menyiapkan data demo untuk akun ini.');
}

$back = $_POST['redirect_to'] ?? 'dashboard.php';
if (!in_array($back, ['dashboard.php', 'products/index.php'], true)) {
    $back = 'dashboard.php';
}
redirect('../' . $back);
