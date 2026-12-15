<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$uid = current_user_id();
$statusFilter = $_GET['status'] ?? 'attention';
if (!in_array($statusFilter, ['attention', 'all', 'safe', 'low', 'empty'], true)) {
    $statusFilter = 'attention';
}

// Ringkasan kondisi stok dari database
$sumStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN stok > stok_minimum THEN 1 ELSE 0 END) AS safe_count,
        SUM(CASE WHEN stok > 0 AND stok <= stok_minimum THEN 1 ELSE 0 END) AS low_count,
        SUM(CASE WHEN stok = 0 THEN 1 ELSE 0 END) AS empty_count
     FROM products
     WHERE user_id = ?"
);
$sumStmt->execute([$uid]);
$summary = $sumStmt->fetch();

$totalCount = (int)($summary['total'] ?? 0);
$safeCount  = (int)($summary['safe_count'] ?? 0);
$lowCount   = (int)($summary['low_count'] ?? 0);
$emptyCount = (int)($summary['empty_count'] ?? 0);

$sql = "SELECT p.*, c.nama_kategori
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id AND c.user_id = p.user_id
        WHERE p.user_id = ?";

if ($statusFilter === 'attention') {
    $sql .= " AND (p.stok = 0 OR p.stok <= p.stok_minimum)";
} elseif ($statusFilter === 'safe') {
    $sql .= " AND p.stok > p.stok_minimum";
} elseif ($statusFilter === 'low') {
    $sql .= " AND p.stok > 0 AND p.stok <= p.stok_minimum";
} elseif ($statusFilter === 'empty') {
    $sql .= " AND p.stok = 0";
}

$sql .= " ORDER BY (p.stok = 0) DESC, (p.stok <= p.stok_minimum) DESC, p.stok ASC, p.nama_barang ASC";

$s = $pdo->prepare($sql);
$s->execute([$uid]);
$rows = $s->fetchAll();

$pageTitle = 'Peringatan Stok';
$active = 'alerts';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-actions">
    <div>
        <span class="eyebrow">PEMANTAUAN STOK MINIMUM</span>
        <h1>Peringatan & status stok</h1>
        <p>Pantau kondisi persediaan aman, menipis, dan habis agar proses restock tepat waktu.</p>
    </div>
    <a class="btn btn-primary" href="../transactions/create.php?type=in">
        <i data-lucide="package-plus"></i>
        Catat Barang Masuk
    </a>
</div>

<div class="notice-banner">
    <span class="notice-symbol"><i data-lucide="bell-ring"></i></span>
    <div>
        <b>Aturan Pemantauan Otomatis STOK KITA</b>
        <p>Barang berstatus <b>Menipis</b> saat stok sama dengan atau di bawah batas minimum, dan <b>Habis</b> saat stok bernilai 0.</p>
    </div>
</div>

<!-- KARTU RINGKASAN AMAN, MENIPIS, HABIS -->
<div class="summary-grid-3">
    <a class="stat-card clickable <?= $statusFilter === 'safe' ? 'is-active' : '' ?>" href="index.php?status=safe">
        <div class="stat-top">
            <span>Stok aman</span>
            <span class="stat-icon green"><i data-lucide="shield-check"></i></span>
        </div>
        <strong><?= $safeCount ?></strong>
        <small>Berada di atas batas minimum</small>
    </a>

    <a class="stat-card clickable <?= $statusFilter === 'low' ? 'is-active' : '' ?>" href="index.php?status=low">
        <div class="stat-top">
            <span>Stok menipis</span>
            <span class="stat-icon amber"><i data-lucide="alert-triangle"></i></span>
        </div>
        <strong><?= $lowCount ?></strong>
        <small>Perlu segera dijadwalkan restock</small>
    </a>

    <a class="stat-card clickable <?= $statusFilter === 'empty' ? 'is-active' : '' ?>" href="index.php?status=empty">
        <div class="stat-top">
            <span>Stok habis</span>
            <span class="stat-icon red"><i data-lucide="package-x"></i></span>
        </div>
        <strong><?= $emptyCount ?></strong>
        <small>Prioritas pengadaan ulang</small>
    </a>
</div>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h3>Daftar pemantauan stok barang</h3>
            <p>Menampilkan <?= count($rows) ?> dari <?= $totalCount ?> barang terdaftar</p>
        </div>
    </div>

    <div class="filter-tabs">
        <a class="filter-tab <?= $statusFilter === 'attention' ? 'active' : '' ?>" href="index.php?status=attention">
            Perlu Perhatian (<?= $lowCount + $emptyCount ?>)
        </a>
        <a class="filter-tab <?= $statusFilter === 'all' ? 'active' : '' ?>" href="index.php?status=all">
            Semua Barang (<?= $totalCount ?>)
        </a>
        <a class="filter-tab <?= $statusFilter === 'safe' ? 'active' : '' ?>" href="index.php?status=safe">
            Aman (<?= $safeCount ?>)
        </a>
        <a class="filter-tab <?= $statusFilter === 'low' ? 'active' : '' ?>" href="index.php?status=low">
            Menipis (<?= $lowCount ?>)
        </a>
        <a class="filter-tab <?= $statusFilter === 'empty' ? 'active' : '' ?>" href="index.php?status=empty">
            Habis (<?= $emptyCount ?>)
        </a>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nama barang</th>
                    <th>Kategori</th>
                    <th>Stok sekarang</th>
                    <th>Batas minimum</th>
                    <th>Status</th>
                    <th>Tindakan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                    <?php
                    $info = stock_status_info((int)$r['stok'], (int)$r['stok_minimum']);
                    $thumb = product_thumbnail_url($r, $baseUrl);
                    ?>
                    <tr>
                        <td>
                            <div class="product-cell">
                                <img class="product-thumb" src="<?= e($thumb) ?>" onerror="this.onerror=null;this.src='<?= e(product_fallback_url($baseUrl)) ?>';" alt="<?= e($r['nama_barang']) ?>">
                                <div>
                                    <b><?= e($r['nama_barang']) ?></b>
                                    <small class="sub-cell"><span class="code-chip"><?= e($r['kode_barang']) ?></span></small>
                                </div>
                            </div>
                        </td>
                        <td><span class="cat-pill"><?= e($r['nama_kategori'] ?? 'Umum') ?></span></td>
                        <td><b><?= (int)$r['stok'] . ' ' . e($r['satuan']) ?></b></td>
                        <td><?= (int)$r['stok_minimum'] . ' ' . e($r['satuan']) ?></td>
                        <td>
                            <span class="badge <?= e($info['badge']) ?>">
                                <?= e($info['short']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="split-actions">
                                <button
                                    type="button"
                                    class="btn btn-outline btn-sm js-detail-btn"
                                    data-id="<?= (int)$r['id'] ?>"
                                    data-code="<?= e($r['kode_barang']) ?>"
                                    data-name="<?= e($r['nama_barang']) ?>"
                                    data-category="<?= e($r['nama_kategori'] ?? 'Umum') ?>"
                                    data-stock="<?= (int)$r['stok'] . ' ' . e($r['satuan']) ?>"
                                    data-min="<?= (int)$r['stok_minimum'] . ' ' . e($r['satuan']) ?>"
                                    data-status="<?= e($info['label']) ?>"
                                    data-badge="<?= e($info['badge']) ?>"
                                    data-desc="<?= e($r['deskripsi'] ?: 'Belum ada deskripsi barang.') ?>"
                                    data-thumb="<?= e($thumb) ?>"
                                >
                                    Detail
                                </button>
                                <a class="btn btn-primary btn-sm" href="../transactions/create.php?type=in&product_id=<?= (int)$r['id'] ?>">
                                    Barang Masuk →
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <div class="empty-state-icon green">
                                    <i data-lucide="<?= $totalCount === 0 ? 'package-plus' : 'check-circle-2' ?>"></i>
                                </div>
                                <b>
                                    <?php if ($totalCount === 0): ?>
                                        Belum ada barang di katalog
                                    <?php elseif ($statusFilter === 'attention'): ?>
                                        Semua stok dalam kondisi aman!
                                    <?php else: ?>
                                        Tidak ada barang pada kategori status ini
                                    <?php endif; ?>
                                </b>
                                <span>
                                    <?php if ($totalCount === 0): ?>
                                        Tambahkan produk terlebih dahulu agar sistem dapat memantau batas minimum stok.
                                    <?php elseif ($statusFilter === 'attention'): ?>
                                        Tidak ada barang yang menipis atau habis saat ini. Seluruh persediaan berada di atas batas minimum.
                                    <?php else: ?>
                                        Pilih tab status lain atau lihat seluruh barang yang terdaftar di katalog.
                                    <?php endif; ?>
                                </span>
                                <div class="split-actions" style="margin-top:6px;">
                                    <?php if ($totalCount === 0): ?>
                                        <a class="btn btn-primary btn-sm" href="../products/create.php">Tambah Barang</a>
                                    <?php else: ?>
                                        <a class="btn btn-outline btn-sm" href="index.php?status=all">Lihat Semua Barang</a>
                                        <a class="btn btn-primary btn-sm" href="../products/index.php">Buka Katalog</a>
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

<!-- MODAL DETAIL BARANG -->
<div class="modal-backdrop" id="detailModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="modal-card">
        <div class="modal-header">
            <h3 id="modalTitle">Detail Barang</h3>
            <button type="button" class="modal-close" id="closeModal" aria-label="Tutup">
                <i data-lucide="x"></i>
            </button>
        </div>

        <div class="scan-result-top">
            <img id="mThumb" class="product-thumb-lg" src="<?= e(product_fallback_url($baseUrl)) ?>" onerror="this.onerror=null;this.src='<?= e(product_fallback_url($baseUrl)) ?>';" alt="Produk">
            <div>
                <span id="mCode" class="code-chip">-</span>
                <h3 id="mName" style="margin:6px 0 4px; font-size:17px; color:#0f2744;">-</h3>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <span id="mCat" class="cat-pill">-</span>
                    <span id="mBadge" class="badge badge-blue">-</span>
                </div>
            </div>
        </div>

        <div class="scan-meta-grid">
            <div class="scan-meta-item">
                <small>Stok Sekarang</small>
                <strong id="mStock">-</strong>
            </div>
            <div class="scan-meta-item">
                <small>Batas Minimum</small>
                <strong id="mMin">-</strong>
            </div>
        </div>

        <p id="mDesc" style="margin:0 0 18px; font-size:13px; color:#64748b; line-height:1.6;">-</p>

        <div class="split-actions" style="justify-content:flex-end;">
            <a id="mEditLink" class="btn btn-outline btn-sm" href="#">Edit Barang</a>
            <a id="mRestockLink" class="btn btn-primary btn-sm" href="#">Catat Barang Masuk →</a>
        </div>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('detailModal');
    const closeBtn = document.getElementById('closeModal');

    function closeModal() {
        modal.classList.remove('open');
    }

    document.querySelectorAll('.js-detail-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('mThumb').src = btn.dataset.thumb || '';
            document.getElementById('mCode').textContent = btn.dataset.code || '';
            document.getElementById('mName').textContent = btn.dataset.name || '';
            document.getElementById('mCat').textContent = btn.dataset.category || 'Umum';

            const badge = document.getElementById('mBadge');
            badge.textContent = btn.dataset.status || '';
            badge.className = 'badge ' + (btn.dataset.badge || 'badge-blue');

            document.getElementById('mStock').textContent = btn.dataset.stock || '';
            document.getElementById('mMin').textContent = btn.dataset.min || '';
            document.getElementById('mDesc').textContent = btn.dataset.desc || '';
            document.getElementById('mEditLink').href = '../products/edit.php?id=' + encodeURIComponent(btn.dataset.id);
            document.getElementById('mRestockLink').href = '../transactions/create.php?type=in&product_id=' + encodeURIComponent(btn.dataset.id);

            modal.classList.add('open');
        });
    });

    closeBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeModal();
    });
})();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
