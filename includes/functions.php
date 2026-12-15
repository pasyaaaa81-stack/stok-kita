<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never {
    header("Location: {$url}");
    exit;
}

function flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba kembali.');
    }
}

function current_user_id(): int {
    return (int)($_SESSION['user_id'] ?? 0);
}

function rupiah(int|float $amount): string {
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function app_base_url(): string {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $scriptDir = rtrim($scriptDir, '/');
    $appBase = preg_replace('~/(products|transactions|history|alerts|scan|auth)$~', '', $scriptDir);
    if ($appBase === '.' || $appBase === '/') {
        $appBase = '';
    }
    return rtrim($appBase, '/') . '/';
}

function is_demo_user(): bool {
    return (($_SESSION['username'] ?? '') === 'demo_umkm');
}

function stock_status_info(int $stock, int $minimum): array {
    if ($stock <= 0) {
        return [
            'key' => 'empty',
            'label' => 'Stok Habis',
            'short' => 'Habis',
            'badge' => 'badge-red',
        ];
    }
    if ($stock <= $minimum) {
        return [
            'key' => 'low',
            'label' => 'Stok Menipis',
            'short' => 'Menipis',
            'badge' => 'badge-amber',
        ];
    }
    return [
        'key' => 'safe',
        'label' => 'Stok Aman',
        'short' => 'Aman',
        'badge' => 'badge-green',
    ];
}

function products_has_price_column(PDO $pdo): bool {
    static $hasPrice = null;
    if ($hasPrice !== null) {
        return $hasPrice;
    }
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM products LIKE 'harga'");
        $hasPrice = (bool)$stmt->fetch();
    } catch (Throwable $e) {
        $hasPrice = false;
    }
    return $hasPrice;
}

function product_fallback_url(string $baseUrl = ''): string {
    $prefix = rtrim($baseUrl, '/') . '/assets/images/products/';
    if ($baseUrl === '' || $baseUrl === '/') {
        $prefix = ($baseUrl === '/' ? '/' : '') . 'assets/images/products/';
    }
    return $prefix . 'default.svg';
}

function product_thumbnail_url(array $product, string $baseUrl = ''): string {
    $baseDir = dirname(__DIR__) . '/assets/images/products/';
    $prefix = rtrim($baseUrl, '/') . '/assets/images/products/';
    if ($baseUrl === '' || $baseUrl === '/') {
        $prefix = ($baseUrl === '/' ? '/' : '') . 'assets/images/products/';
    }

    $code = strtoupper(trim((string)($product['kode_barang'] ?? '')));
    $name = strtolower(trim((string)($product['nama_barang'] ?? '')));

    $codeMap = [
        'BRG001' => 'beras',
        'BRG002' => 'minyak',
        'BRG003' => 'gula',
        'BRG004' => 'telur',
        'BRG005' => 'mi-instan',
        'BRG006' => 'tepung',
        'BRG007' => 'kopi',
        'BRG008' => 'susu',
        'BRG009' => 'garam',
        'BRG010' => 'air-mineral',
    ];

    $stem = $codeMap[$code] ?? '';
    if ($stem === '') {
        if (str_contains($name, 'beras')) {
            $stem = 'beras';
        } elseif (str_contains($name, 'minyak')) {
            $stem = 'minyak';
        } elseif (str_contains($name, 'gula')) {
            $stem = 'gula';
        } elseif (str_contains($name, 'telur')) {
            $stem = 'telur';
        } elseif (str_contains($name, 'mi ') || str_contains($name, 'mie') || str_contains($name, 'instan')) {
            $stem = 'mi-instan';
        } elseif (str_contains($name, 'tepung')) {
            $stem = 'tepung';
        } elseif (str_contains($name, 'kopi')) {
            $stem = 'kopi';
        } elseif (str_contains($name, 'susu')) {
            $stem = 'susu';
        } elseif (str_contains($name, 'garam')) {
            $stem = 'garam';
        } elseif (str_contains($name, 'air') || str_contains($name, 'mineral')) {
            $stem = 'air-mineral';
        }
    }

    if ($stem !== '') {
        foreach (['jpg', 'png', 'webp', 'svg'] as $ext) {
            $file = $stem . '.' . $ext;
            if (is_file($baseDir . $file)) {
                return $prefix . $file;
            }
        }
    }

    return $prefix . 'default.svg';
}
