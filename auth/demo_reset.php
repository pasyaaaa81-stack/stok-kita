<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/demo_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../dashboard.php');
}

verify_csrf();

if (!is_demo_user()) {
    flash('error', 'Reset data demo hanya tersedia pada akun demo.');
    redirect('../dashboard.php');
}

try {
    seed_demo_account($pdo, true);
    flash('success', 'Data demo UMKM berhasil dikembalikan ke kondisi awal.');
} catch (Throwable $e) {
    flash('error', 'Gagal mereset data demo.');
}

redirect('../dashboard.php');
