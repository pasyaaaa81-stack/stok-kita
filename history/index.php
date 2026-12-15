<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$uid = current_user_id();
$type = $_GET['type'] ?? '';
$q = trim($_GET['q'] ?? '');

$sumStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_tx,
        SUM(CASE WHEN jenis = 'masuk' THEN 1 ELSE 0 END) AS total_in,
        SUM(CASE WHEN jenis = 'keluar' THEN 1 ELSE 0 END) AS total_out
     FROM stock_transactions
     WHERE user_id = ?"
);
$sumStmt->execute([$uid]);
$summary = $sumStmt->fetch();

$sql = "SELECT t.*, p.nama_barang, p.kode_barang, p.satuan
        FROM stock_transactions t
        JOIN products p ON p.id = t.product_id AND p.user_id = t.user_id
        WHERE t.user_id = ?";
$args = [$uid];

if (in_array($type, ['masuk', 'keluar'], true)) {
    $sql .= " AND t.jenis = ?";
    $args[] = $type;
}
if ($q !== '') {
    $sql .= " AND (p.nama_barang LIKE ? OR p.kode_barang LIKE ? OR COALESCE(t.keterangan, '') LIKE ?)";
    $args[] = "%{$q}%";
    $args[] = "%{$q}%";
    $args[] = "%{$q}%";
}

$sql .= " ORDER BY t.created_at DESC, t.id DESC";
$s = $pdo->prepare($sql);
$s->execute($args);
$rows = $s->fetchAll();

$pageTitle = 'Riwayat Transaksi';
$active = 'history';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-actions">
    <div>
        <span class="eyebrow">MUTASI PERSEDIAAN</span>
        <h1>Riwayat transaksi</h1>
        <p>Catatan kronologis barang masuk dan barang keluar yang tercatat di database.</p>
    </div>
    <div class="split-actions">
        <a class="btn btn-success" href="../transactions/create.php?type=in">
            <i data-lucide="package-plus"></i>
            Barang masuk
        </a>
        <a class="btn btn-primary" href="../transactions/create.php?type=out">
            <i data-lucide="package-minus"></i>
            Barang keluar
        </a>
    </div>
</div>

<div class="summary-grid-3">
    <a class="stat-card clickable <?= $type === '' ? 'is-active' : '' ?>" href="index.php<?= $q !== '' ? '?q=' . urlencode($q) : '' ?>">
        <div class="stat-top">
            <span>Total transaksi</span>
            <span class="stat-icon blue"><i data-lucide="arrow-left-right"></i></span>
        </div>
        <strong><?= (int)($summary['total_tx'] ?? 0) ?></strong>
        <small>Seluruh catatan mutasi stok</small>
    </a>

    <a class="stat-card clickable <?= $type === 'masuk' ? 'is-active' : '' ?>" href="index.php?type=masuk<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>">
        <div class="stat-top">
            <span>Barang masuk</span>
            <span class="stat-icon green"><i data-lucide="arrow-down-left"></i></span>
        </div>
        <strong><?= (int)($summary['total_in'] ?? 0) ?></strong>
        <small>Transaksi penambahan stok</small>
    </a>

    <a class="stat-card clickable <?= $type === 'keluar' ? 'is-active' : '' ?>" href="index.php?type=keluar<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>">
        <div class="stat-top">
            <span>Barang keluar</span>
            <span class="stat-icon red"><i data-lucide="arrow-up-right"></i></span>
        </div>
        <strong><?= (int)($summary['total_out'] ?? 0) ?></strong>
        <small>Transaksi pengurangan stok</small>
    </a>
</div>

<section class="panel">
    <form class="toolbar" method="get">
        <div class="search-box">
            <i data-lucide="search"></i>
            <input name="q" value="<?= e($q) ?>" placeholder="Cari nama barang, kode, atau keterangan...">
        </div>
        <select name="type" aria-label="Filter jenis transaksi">
            <option value="">Semua transaksi</option>
            <option value="masuk" <?= $type === 'masuk' ? 'selected' : '' ?>>Barang masuk</option>
            <option value="keluar" <?= $type === 'keluar' ? 'selected' : '' ?>>Barang keluar</option>
        </select>
        <button class="btn btn-outline" type="submit">
            <i data-lucide="filter"></i>
            Filter
        </button>
        <?php if ($type !== '' || $q !== ''): ?>
            <a class="btn btn-outline" href="index.php">Reset</a>
        <?php endif; ?>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Barang</th>
                    <th>Jenis</th>
                    <th>Jumlah</th>
                    <th>Mutasi stok</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                    <?php $isMasuk = $r['jenis'] === 'masuk'; ?>
                    <tr>
                        <td>
                            <b><?= date('d M Y', strtotime($r['created_at'])) ?></b>
                            <small class="sub-cell"><?= date('H:i', strtotime($r['created_at'])) ?> WIB</small>
                        </td>
                        <td>
                            <div class="product-cell">
                                <img class="product-thumb" src="<?= e(product_thumbnail_url($r, $baseUrl)) ?>" onerror="this.onerror=null;this.src='<?= e(product_fallback_url($baseUrl)) ?>';" alt="<?= e($r['nama_barang']) ?>">
                                <div>
                                    <b><?= e($r['nama_barang']) ?></b>
                                    <small class="sub-cell"><span class="code-chip"><?= e($r['kode_barang']) ?></span></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge <?= $isMasuk ? 'badge-green' : 'badge-red' ?>">
                                <i data-lucide="<?= $isMasuk ? 'arrow-down-left' : 'arrow-up-right' ?>"></i>
                                <?= $isMasuk ? 'Barang Masuk' : 'Barang Keluar' ?>
                            </span>
                        </td>
                        <td class="<?= $isMasuk ? 'positive' : 'negative' ?>">
                            <?= $isMasuk ? '+' : '−' ?><?= (int)$r['jumlah'] . ' ' . e($r['satuan']) ?>
                        </td>
                        <td>
                            <span><?= (int)$r['stok_sebelum'] ?> → <b><?= (int)$r['stok_sesudah'] ?></b> <?= e($r['satuan']) ?></span>
                        </td>
                        <td><?= e($r['keterangan'] ?: '-') ?></td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="6">
                            <div class="empty-state compact">
                                <div class="empty-state-icon"><i data-lucide="history"></i></div>
                                <b>Belum ada riwayat transaksi</b>
                                <span>Catat transaksi barang masuk atau keluar untuk melihat mutasi persediaan di sini.</span>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
