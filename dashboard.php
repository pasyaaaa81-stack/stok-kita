<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/database.php';

$uid = current_user_id();

// Statistik persediaan dari database
$q = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(stok), 0) AS units,
        SUM(CASE WHEN stok > 0 AND stok <= stok_minimum THEN 1 ELSE 0 END) AS low_count,
        SUM(CASE WHEN stok = 0 THEN 1 ELSE 0 END) AS empty_count,
        SUM(CASE WHEN stok > stok_minimum THEN 1 ELSE 0 END) AS safe_count
    FROM products
    WHERE user_id = ?
");
$q->execute([$uid]);
$stats = $q->fetch();

$totalJenis = (int)($stats['total'] ?? 0);
$totalStok  = (int)($stats['units'] ?? 0);
$safeCount  = (int)($stats['safe_count'] ?? 0);
$lowCount   = (int)($stats['low_count'] ?? 0);
$emptyCount = (int)($stats['empty_count'] ?? 0);
$totalPeringatan = $lowCount + $emptyCount;

$safePct  = $totalJenis > 0 ? round(($safeCount / $totalJenis) * 100) : 0;
$lowPct   = $totalJenis > 0 ? round(($lowCount / $totalJenis) * 100) : 0;
$emptyPct = $totalJenis > 0 ? max(0, 100 - $safePct - $lowPct) : 0;
if ($emptyCount === 0) {
    $emptyPct = 0;
}

// Ringkasan aktivitas transaksi dari database
$txQ = $pdo->prepare("
    SELECT
        COUNT(*) AS total_tx,
        SUM(CASE WHEN jenis = 'masuk' THEN 1 ELSE 0 END) AS in_count,
        SUM(CASE WHEN jenis = 'keluar' THEN 1 ELSE 0 END) AS out_count
    FROM stock_transactions
    WHERE user_id = ?
");
$txQ->execute([$uid]);
$txStats = $txQ->fetch();

// Barang yang perlu diperhatikan (prioritas habis -> menipis -> aman)
$q = $pdo->prepare("
    SELECT
        p.id,
        p.nama_barang,
        p.kode_barang,
        p.stok,
        p.satuan,
        p.stok_minimum,
        c.nama_kategori
    FROM products p
    LEFT JOIN categories c
        ON c.id = p.category_id
        AND c.user_id = p.user_id
    WHERE p.user_id = ?
    ORDER BY
        (p.stok = 0) DESC,
        (p.stok <= p.stok_minimum) DESC,
        p.stok ASC,
        p.nama_barang ASC
    LIMIT 6
");
$q->execute([$uid]);
$lowItems = $q->fetchAll();

// Transaksi terbaru
$q = $pdo->prepare("
    SELECT
        t.*,
        p.nama_barang,
        p.kode_barang,
        p.satuan
    FROM stock_transactions t
    JOIN products p
        ON p.id = t.product_id
        AND p.user_id = t.user_id
    WHERE t.user_id = ?
    ORDER BY t.created_at DESC, t.id DESC
    LIMIT 6
");
$q->execute([$uid]);
$recent = $q->fetchAll();

$pageTitle = 'Dashboard';
$active = 'dashboard';

require __DIR__ . '/includes/header.php';
?>

<div class="welcome-row">
    <div>
        <span class="eyebrow">RINGKASAN USAHA</span>
        <h1>Halo, <?= e(explode(' ', $_SESSION['nama_lengkap'] ?? 'Pengguna')[0]) ?> 👋</h1>
        <p>Pantau kondisi persediaan, mutasi barang masuk/keluar, dan status stok usaha secara real-time.</p>
    </div>

    <div class="split-actions">
        <?php if (is_demo_user()): ?>
            <form method="post" action="auth/demo_reset.php" onsubmit="return confirm('Kembalikan data demo ke kondisi awal?')">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <button class="btn btn-outline" type="submit">
                    <i data-lucide="rotate-ccw"></i>
                    Reset Data Demo
                </button>
            </form>
        <?php endif; ?>
        <a class="btn btn-primary" href="products/create.php">
            <i data-lucide="plus"></i>
            Tambah barang
        </a>
    </div>
</div>

<?php if ($totalPeringatan > 0): ?>
    <div class="stock-alert-box">
        <div class="stock-alert-header">
            <div class="stock-alert-icon">
                <i data-lucide="bell-ring"></i>
            </div>
            <div>
                <h3>Peringatan Persediaan Barang</h3>
                <p>
                    Terdapat <strong><?= $lowCount ?> barang menipis</strong> dan
                    <strong><?= $emptyCount ?> barang habis</strong>. Segera lakukan restock agar operasional tetap lancar.
                </p>
            </div>
            <a href="alerts/index.php" class="stock-alert-link">Lihat Semua →</a>
        </div>

        <div class="stock-alert-list">
            <?php foreach ($lowItems as $barang): ?>
                <?php
                $stok = (int)$barang['stok'];
                $minimum = (int)$barang['stok_minimum'];
                if ($stok > $minimum) {
                    continue;
                }
                $info = stock_status_info($stok, $minimum);
                ?>
                <div class="stock-alert-item">
                    <img class="product-thumb" src="<?= e(product_thumbnail_url($barang, $baseUrl)) ?>" onerror="this.onerror=null;this.src='<?= e(product_fallback_url($baseUrl)) ?>';" alt="<?= e($barang['nama_barang']) ?>">
                    <div class="stock-alert-product">
                        <strong><?= e($barang['nama_barang']) ?></strong>
                        <small><?= e($barang['kode_barang']) ?> · <?= e($barang['nama_kategori'] ?? 'Umum') ?></small>
                    </div>
                    <div class="stock-alert-info">
                        <span class="stock-alert-quantity"><?= $stok ?> <?= e($barang['satuan']) ?></span>
                        <span class="stock-alert-minimum">Min: <?= $minimum ?> <?= e($barang['satuan']) ?></span>
                    </div>
                    <span class="badge <?= e($info['badge']) ?>"><?= e($info['label']) ?></span>
                    <a class="btn btn-outline btn-sm" href="transactions/create.php?type=in&product_id=<?= (int)$barang['id'] ?>">Restock</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<!-- KARTU STATISTIK -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-top">
            <span>Total jenis barang</span>
            <span class="stat-icon blue"><i data-lucide="package"></i></span>
        </div>
        <strong><?= $totalJenis ?></strong>
        <small>Produk aktif dalam katalog</small>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span>Total stok tersedia</span>
            <span class="stat-icon green"><i data-lucide="boxes"></i></span>
        </div>
        <strong><?= number_format($totalStok) ?></strong>
        <small>Akumulasi seluruh satuan barang</small>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span>Stok menipis</span>
            <span class="stat-icon amber"><i data-lucide="alert-triangle"></i></span>
        </div>
        <strong><?= $lowCount ?></strong>
        <small>Berada di batas minimum</small>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span>Stok habis</span>
            <span class="stat-icon red"><i data-lucide="package-x"></i></span>
        </div>
        <strong><?= $emptyCount ?></strong>
        <small>Perlu segera diisi ulang</small>
    </div>
</div>

<!-- RINGKASAN KONDISI PERSEDIAAN -->
<section class="panel">
    <div class="panel-heading">
        <div>
            <h3>Ringkasan kondisi persediaan</h3>
            <p>Distribusi kesehatan stok berdasarkan <?= $totalJenis ?> jenis barang dan <?= (int)($txStats['total_tx'] ?? 0) ?> catatan mutasi</p>
        </div>
        <a class="text-link" href="alerts/index.php">Detail peringatan →</a>
    </div>

    <div class="inventory-summary">
        <div class="condition-bar" aria-label="Proporsi status persediaan">
            <?php if ($totalJenis > 0): ?>
                <?php if ($safeCount > 0): ?>
                    <div class="condition-seg safe" style="width: <?= $safePct ?>%" title="Aman: <?= $safeCount ?> barang"></div>
                <?php endif; ?>
                <?php if ($lowCount > 0): ?>
                    <div class="condition-seg low" style="width: <?= $lowPct ?>%" title="Menipis: <?= $lowCount ?> barang"></div>
                <?php endif; ?>
                <?php if ($emptyCount > 0): ?>
                    <div class="condition-seg empty" style="width: <?= $emptyPct ?>%" title="Habis: <?= $emptyCount ?> barang"></div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="condition-legend">
            <div class="condition-item">
                <span class="condition-label"><span class="dot safe"></span>Stok Aman</span>
                <span class="condition-val">
                    <strong><?= $safeCount ?> barang</strong>
                    <small><?= $safePct ?>% dari katalog</small>
                </span>
            </div>
            <div class="condition-item">
                <span class="condition-label"><span class="dot low"></span>Stok Menipis</span>
                <span class="condition-val">
                    <strong><?= $lowCount ?> barang</strong>
                    <small><?= $lowPct ?>% dari katalog</small>
                </span>
            </div>
            <div class="condition-item">
                <span class="condition-label"><span class="dot empty"></span>Stok Habis</span>
                <span class="condition-val">
                    <strong><?= $emptyCount ?> barang</strong>
                    <small><?= (int)($txStats['in_count'] ?? 0) ?> masuk · <?= (int)($txStats['out_count'] ?? 0) ?> keluar</small>
                </span>
            </div>
        </div>
    </div>
</section>

<!-- BARANG & TRANSAKSI TERBARU -->
<div class="dashboard-grid">
    <section class="panel">
        <div class="panel-heading">
            <div>
                <h3>Barang yang perlu diperhatikan</h3>
                <p>Prioritas stok habis, menipis, dan terendah</p>
            </div>
            <a class="text-link" href="products/index.php">Lihat katalog →</a>
        </div>

        <?php if (!$lowItems): ?>
            <div class="empty-state">
                <div class="empty-state-icon"><i data-lucide="package-check"></i></div>
                <b>Belum ada data barang</b>
                <span>Tambahkan barang pertama atau muat 10 produk contoh UMKM untuk mencoba seluruh fitur.</span>
                <div class="split-actions">
                    <a href="products/create.php" class="btn btn-primary btn-sm">Tambah barang</a>
                    <form method="post" action="auth/seed_current_user.php">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="redirect_to" value="dashboard.php">
                        <button class="btn btn-outline btn-sm" type="submit">Muat 10 Produk Contoh</button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Kategori</th>
                            <th>Stok</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lowItems as $item): ?>
                            <?php $info = stock_status_info((int)$item['stok'], (int)$item['stok_minimum']); ?>
                            <tr>
                                <td>
                                    <div class="product-cell">
                                        <img class="product-thumb" src="<?= e(product_thumbnail_url($item, $baseUrl)) ?>" onerror="this.onerror=null;this.src='<?= e(product_fallback_url($baseUrl)) ?>';" alt="<?= e($item['nama_barang']) ?>">
                                        <div>
                                            <b><?= e($item['nama_barang']) ?></b>
                                            <small class="sub-cell"><?= e($item['kode_barang']) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="cat-pill"><?= e($item['nama_kategori'] ?? 'Umum') ?></span></td>
                                <td><b><?= (int)$item['stok'] ?></b> <?= e($item['satuan']) ?></td>
                                <td><span class="badge <?= e($info['badge']) ?>"><?= e($info['short']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h3>Aktivitas transaksi terbaru</h3>
                <p>Mutasi barang masuk dan keluar terakhir</p>
            </div>
            <a class="text-link" href="history/index.php">Lihat riwayat →</a>
        </div>

        <?php if (!$recent): ?>
            <div class="empty-state compact">
                <div class="empty-state-icon"><i data-lucide="clipboard-list"></i></div>
                <b>Belum ada transaksi</b>
                <span>Transaksi barang masuk dan keluar akan tampil di sini.</span>
            </div>
        <?php else: ?>
            <div class="activity-list">
                <?php foreach ($recent as $r): ?>
                    <?php $isMasuk = $r['jenis'] === 'masuk'; ?>
                    <div class="activity-item">
                        <span class="activity-icon <?= $isMasuk ? 'green' : 'red' ?>">
                            <i data-lucide="<?= $isMasuk ? 'arrow-down-left' : 'arrow-up-right' ?>"></i>
                        </span>
                        <div class="activity-info">
                            <b><?= e($r['nama_barang']) ?></b>
                            <small>
                                <?= e($r['kode_barang']) ?> · <?= date('d M Y, H:i', strtotime($r['created_at'])) ?>
                            </small>
                        </div>
                        <span class="badge <?= $isMasuk ? 'badge-green' : 'badge-red' ?>">
                            <?= $isMasuk ? 'Masuk' : 'Keluar' ?>
                        </span>
                        <strong class="<?= $isMasuk ? 'positive' : 'negative' ?>">
                            <?= $isMasuk ? '+' : '-' ?><?= (int)$r['jumlah'] ?> <?= e($r['satuan']) ?>
                        </strong>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<!-- AKSI CEPAT -->
<div class="quick-actions">
    <a href="transactions/create.php?type=in">
        <span class="quick-icon green"><i data-lucide="package-plus"></i></span>
        <span>
            <b>Catat barang masuk</b>
            <small>Tambah jumlah persediaan</small>
        </span>
        <i data-lucide="arrow-up-right"></i>
    </a>

    <a href="transactions/create.php?type=out">
        <span class="quick-icon blue"><i data-lucide="package-minus"></i></span>
        <span>
            <b>Catat barang keluar</b>
            <small>Kurangi jumlah persediaan</small>
        </span>
        <i data-lucide="arrow-up-right"></i>
    </a>

    <a href="scan/index.php">
        <span class="quick-icon blue"><i data-lucide="scan-line"></i></span>
        <span>
            <b>Scan barcode produk</b>
            <small>Cek stok barang dengan cepat</small>
        </span>
        <i data-lucide="arrow-up-right"></i>
    </a>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
