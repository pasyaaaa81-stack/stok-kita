<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$uid = current_user_id();
$search = trim($_GET['q'] ?? '');
$catFilter = (int)($_GET['category'] ?? 0);
$statusFilter = $_GET['status'] ?? '';
$hasPrice = products_has_price_column($pdo);

$catStmt = $pdo->prepare('SELECT id, nama_kategori FROM categories WHERE user_id = ? ORDER BY nama_kategori');
$catStmt->execute([$uid]);
$categories = $catStmt->fetchAll();

$sql = "SELECT p.*, c.nama_kategori
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id AND c.user_id = p.user_id
        WHERE p.user_id = ?";
$args = [$uid];

if ($search !== '') {
    $sql .= " AND (p.nama_barang LIKE ? OR p.kode_barang LIKE ? OR COALESCE(c.nama_kategori, '') LIKE ?)";
    $args[] = "%{$search}%";
    $args[] = "%{$search}%";
    $args[] = "%{$search}%";
}

if ($catFilter > 0) {
    $sql .= " AND p.category_id = ?";
    $args[] = $catFilter;
}

if ($statusFilter === 'empty') {
    $sql .= " AND p.stok = 0";
} elseif ($statusFilter === 'low') {
    $sql .= " AND p.stok > 0 AND p.stok <= p.stok_minimum";
} elseif ($statusFilter === 'safe') {
    $sql .= " AND p.stok > p.stok_minimum";
}

$sql .= " ORDER BY p.kode_barang ASC, p.created_at DESC";
$st = $pdo->prepare($sql);
$st->execute($args);
$items = $st->fetchAll();

$pageTitle = 'Katalog Barang';
$active = 'products';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-actions">
    <div>
        <span class="eyebrow">PENGELOLAAN PERSEDIAAN</span>
        <h1>Master katalog barang</h1>
        <p>Kelola daftar produk UMKM, kategori, satuan, dan pantau ketersediaan stok.</p>
    </div>
    <div class="split-actions">
        <a class="btn btn-outline" href="../scan/index.php">
            <i data-lucide="scan-line"></i>
            Scan Barang
        </a>
        <a class="btn btn-primary" href="create.php">
            <i data-lucide="plus"></i>
            Tambah barang
        </a>
    </div>
</div>

<section class="panel">
    <form class="toolbar" method="get">
        <div class="search-box">
            <i data-lucide="search"></i>
            <input name="q" value="<?= e($search) ?>" placeholder="Cari nama, kode, atau kategori barang...">
        </div>

        <select name="category" aria-label="Filter kategori">
            <option value="">Semua kategori</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" <?= $catFilter === (int)$cat['id'] ? 'selected' : '' ?>>
                    <?= e($cat['nama_kategori']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="status" aria-label="Filter status stok">
            <option value="">Semua status</option>
            <option value="safe" <?= $statusFilter === 'safe' ? 'selected' : '' ?>>Stok Aman</option>
            <option value="low" <?= $statusFilter === 'low' ? 'selected' : '' ?>>Stok Menipis</option>
            <option value="empty" <?= $statusFilter === 'empty' ? 'selected' : '' ?>>Stok Habis</option>
        </select>

        <button class="btn btn-outline" type="submit">
            <i data-lucide="filter"></i>
            Terapkan
        </button>

        <?php if ($search !== '' || $catFilter > 0 || $statusFilter !== ''): ?>
            <a class="btn btn-outline" href="index.php">Reset</a>
        <?php endif; ?>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th>Satuan</th>
                    <?php if ($hasPrice): ?>
                        <th>Harga</th>
                    <?php endif; ?>
                    <th>Stok</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $it): ?>
                    <?php $info = stock_status_info((int)$it['stok'], (int)$it['stok_minimum']); ?>
                    <tr>
                        <td><span class="code-chip"><?= e($it['kode_barang']) ?></span></td>
                        <td>
                            <div class="product-cell">
                                <img class="product-thumb" src="<?= e(product_thumbnail_url($it, $baseUrl)) ?>" onerror="this.onerror=null;this.src='<?= e(product_fallback_url($baseUrl)) ?>';" alt="<?= e($it['nama_barang']) ?>">
                                <div>
                                    <b><?= e($it['nama_barang']) ?></b>
                                    <?php if (!empty($it['deskripsi'])): ?>
                                        <small class="sub-cell"><?= e(mb_strimwidth((string)$it['deskripsi'], 0, 46, '...')) ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><span class="cat-pill"><?= e($it['nama_kategori'] ?? 'Umum') ?></span></td>
                        <td><?= e($it['satuan']) ?></td>
                        <?php if ($hasPrice): ?>
                            <td><?= isset($it['harga']) && $it['harga'] !== null ? e(rupiah((float)$it['harga'])) : '-' ?></td>
                        <?php endif; ?>
                        <td>
                            <b><?= (int)$it['stok'] ?> <?= e($it['satuan']) ?></b>
                            <small class="sub-cell">Min: <?= (int)$it['stok_minimum'] ?> <?= e($it['satuan']) ?></small>
                        </td>
                        <td>
                            <span class="badge <?= e($info['badge']) ?>"><?= e($info['short']) ?></span>
                        </td>
                        <td>
                            <div class="actions">
                                <a href="../transactions/create.php?type=in&product_id=<?= (int)$it['id'] ?>" title="Catat Barang Masuk">
                                    <i data-lucide="package-plus"></i>
                                </a>
                                <a href="edit.php?id=<?= (int)$it['id'] ?>" title="Edit Barang">
                                    <i data-lucide="pencil"></i>
                                </a>
                                <form method="post" action="delete.php" onsubmit="return confirm('Hapus barang ini dari katalog?')">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                                    <button type="submit" title="Hapus Barang">
                                        <i data-lucide="trash-2"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$items): ?>
                    <tr>
                        <td colspan="<?= $hasPrice ? 8 : 7 ?>">
                            <div class="empty-state compact">
                                <div class="empty-state-icon"><i data-lucide="package-open"></i></div>
                                <b><?= ($search !== '' || $catFilter > 0 || $statusFilter !== '') ? 'Tidak ada barang yang sesuai filter' : 'Katalog barang masih kosong' ?></b>
                                <span>
                                    <?= ($search !== '' || $catFilter > 0 || $statusFilter !== '') ? 'Coba ubah kata kunci pencarian atau reset filter.' : 'Tambahkan barang pertamamu untuk mulai mencatat stok.' ?>
                                </span>
                                <div class="split-actions">
                                    <a class="btn btn-primary btn-sm" href="<?= ($search !== '' || $catFilter > 0 || $statusFilter !== '') ? 'index.php' : 'create.php' ?>">
                                        <?= ($search !== '' || $catFilter > 0 || $statusFilter !== '') ? 'Tampilkan Semua' : 'Tambah Barang' ?>
                                    </a>
                                    <?php if ($search === '' && $catFilter === 0 && $statusFilter === ''): ?>
                                        <form method="post" action="../auth/seed_current_user.php">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="redirect_to" value="products/index.php">
                                            <button class="btn btn-outline btn-sm" type="submit">Muat 10 Produk Contoh</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
