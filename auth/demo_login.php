<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/demo_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../login.php');
}

verify_csrf();

try {
    $demoUid = seed_demo_account($pdo, false);
    $stmt = $pdo->prepare('SELECT id, nama_lengkap, username FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$demoUid]);
    $user = $stmt->fetch();

    if (!$user) {
        flash('error', 'Akun demo gagal disiapkan.');
        redirect('../login.php');
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
    $_SESSION['username'] = $user['username'];

    flash('success', 'Masuk ke Mode Demo Promosi dengan 6 contoh produk UMKM.');
    redirect('../dashboard.php');
} catch (Throwable $e) {
    flash('error', 'Gagal menyiapkan akun demo. Pastikan tabel database stok_kita sudah tersedia.');
    redirect('../login.php');
}
