<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$uid = current_user_id();
$type = ($_GET['type'] ?? 'in') === 'out' ? 'out' : 'in';
$selectedId = (int)($_GET['product_id'] ?? 0);

$s = $pdo->prepare(
    'SELECT p.id, p.kode_barang, p.nama_barang, p.stok, p.stok_minimum, p.satuan, c.nama_kategori
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id AND c.user_id = p.user_id
     WHERE p.user_id = ?
     ORDER BY p.nama_barang ASC'
);
$s->execute([$uid]);
$items = $s->fetchAll();

$isOut = $type === 'out';
$pageTitle = $isOut ? 'Barang Keluar' : 'Barang Masuk';
$active = $type;

require __DIR__ . '/../includes/header.php';

$notePresets = $isOut
    ? ['Penjualan harian', 'Pesanan pelanggan', 'Pemakaian operasional', 'Barang rusak / kedaluwarsa']
    : ['Restock dari supplier', 'Pembelian stok mingguan', 'Tambahan stok awal', 'Retur barang masuk'];
?>

<div class="page-actions">
    <div>
        <span class="eyebrow">PENCATATAN PERSEDIAAN</span>
        <h1>Transaksi barang <?= $isOut ? 'keluar' : 'masuk' ?></h1>
        <p><?= $isOut ? 'Catat pengurangan stok dengan validasi ketersediaan otomatis.' : 'Catat penambahan persediaan barang dari pemasok atau pembelian.' ?></p>
    </div>

    <div class="filter-tabs" style="margin:0;">
        <a class="filter-tab <?= !$isOut ? 'active' : '' ?>" href="create.php?type=in<?= $selectedId ? '&product_id=' . $selectedId : '' ?>">
            Barang Masuk
        </a>
        <a class="filter-tab <?= $isOut ? 'active' : '' ?>" href="create.php?type=out<?= $selectedId ? '&product_id=' . $selectedId : '' ?>">
            Barang Keluar
        </a>
    </div>
</div>

<?php if (!$items): ?>
    <section class="panel">
        <div class="empty-state">
            <div class="empty-state-icon"><i data-lucide="package-plus"></i></div>
            <b>Belum ada barang di katalog</b>
            <span>Tambahkan barang terlebih dahulu sebelum mencatat transaksi masuk atau keluar.</span>
            <a class="btn btn-primary" href="../products/create.php">Tambah Barang</a>
        </div>
    </section>
<?php else: ?>
    <div class="tx-layout">
        <section class="panel">
            <div class="panel-heading">
                <div>
                    <h3>Formulir <?= $isOut ? 'Pengeluaran' : 'Pemasukan' ?> Barang</h3>
                    <p>Pilih barang dari database dan masukkan jumlah transaksi</p>
                </div>
                <span class="badge <?= $isOut ? 'badge-red' : 'badge-green' ?>">
                    <?= $isOut ? 'Stok Keluar (-)' : 'Stok Masuk (+)' ?>
                </span>
            </div>

            <form method="post" action="save.php" class="data-form" id="txForm" data-tx-type="<?= $type ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="jenis" value="<?= $type ?>">

                <label>
                    Pilih barang
                    <select name="product_id" id="productSelect" required>
                        <option value="">-- Pilih barang dari katalog --</option>
                        <?php foreach ($items as $it): ?>
                            <?php $thumb = product_thumbnail_url($it, $baseUrl); ?>
                            <option
                                value="<?= (int)$it['id'] ?>"
                                data-code="<?= e($it['kode_barang']) ?>"
                                data-name="<?= e($it['nama_barang']) ?>"
                                data-category="<?= e($it['nama_kategori'] ?? 'Umum') ?>"
                                data-stock="<?= (int)$it['stok'] ?>"
                                data-min="<?= (int)$it['stok_minimum'] ?>"
                                data-unit="<?= e($it['satuan']) ?>"
                                data-thumb="<?= e($thumb) ?>"
                                <?= $selectedId === (int)$it['id'] ? 'selected' : '' ?>
                            >
                                <?= e($it['kode_barang']) ?> — <?= e($it['nama_barang']) ?> (Stok: <?= (int)$it['stok'] . ' ' . e($it['satuan']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <div class="stock-hint" id="stockHint">
                    Pilih barang untuk melihat stok tersedia saat ini.
                </div>

                <div class="form-grid">
                    <label>
                        Jumlah <?= $isOut ? 'keluar' : 'masuk' ?>
                        <input type="number" name="jumlah" id="qtyInput" min="1" step="1" placeholder="Masukkan jumlah" required>
                        <small class="field-hint" id="qtyHint">Masukkan angka minimal 1.</small>
                    </label>

                    <label>
                        Tanggal transaksi
                        <input type="datetime-local" name="tanggal" value="<?= date('Y-m-d\TH:i') ?>" required>
                    </label>

                    <label class="full">
                        Keterangan (opsional)
                        <textarea name="keterangan" id="noteInput" rows="3" placeholder="Contoh: pembelian dari pemasok / penjualan harian"></textarea>
                    </label>
                </div>

                <div>
                    <small class="field-hint">Isi keterangan cepat:</small>
                    <div class="chip-row">
                        <?php foreach ($notePresets as $preset): ?>
                            <button type="button" class="quick-chip" data-note-preset="<?= e($preset) ?>"><?= e($preset) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-actions">
                    <a class="btn btn-outline" href="../dashboard.php">Batal</a>
                    <button class="btn btn-primary" id="txSubmitBtn" type="submit">
                        <i data-lucide="check"></i>
                        Simpan transaksi <?= $isOut ? 'keluar' : 'masuk' ?>
                    </button>
                </div>
            </form>
        </section>

        <aside class="tx-preview-card" id="txPreview">
            <div class="panel-heading">
                <div>
                    <h3>Ringkasan Transaksi</h3>
                    <p>Simulasi perubahan stok sebelum disimpan</p>
                </div>
            </div>

            <div id="previewEmpty" class="empty-state compact">
                <div class="empty-state-icon"><i data-lucide="calculator"></i></div>
                <b>Menunggu pilihan barang</b>
                <span>Pilih barang di sebelah kiri untuk melihat stok tersedia dan proyeksi saldo akhir.</span>
            </div>

            <div id="previewActive" style="display:none;">
                <div class="tx-preview-product">
                    <img id="prevThumb" class="product-thumb" src="<?= e(product_fallback_url($baseUrl)) ?>" onerror="this.onerror=null;this.src='<?= e(product_fallback_url($baseUrl)) ?>';" alt="Produk">
                    <div>
                        <span id="prevCode" class="code-chip">-</span>
                        <b id="prevName" style="display:block; margin-top:4px; color:#0f2744;">-</b>
                        <small id="prevCat" style="color:#64748b;">-</small>
                    </div>
                </div>

                <div class="tx-calc-row">
                    <span>Stok saat ini</span>
                    <strong id="prevCurrent">-</strong>
                </div>
                <div class="tx-calc-row">
                    <span>Jenis transaksi</span>
                    <span class="badge <?= $isOut ? 'badge-red' : 'badge-green' ?>"><?= $isOut ? 'Barang Keluar (−)' : 'Barang Masuk (+)' ?></span>
                </div>
                <div class="tx-calc-row">
                    <span>Jumlah mutasi</span>
                    <strong id="prevDelta" class="<?= $isOut ? 'negative' : 'positive' ?>">-</strong>
                </div>
                <div class="tx-calc-row">
                    <span>Proyeksi stok sesudah</span>
                    <strong id="prevAfter" style="font-size:15px; color:#0f2744;">-</strong>
                </div>
            </div>
        </aside>
    </div>

    <script>
    (function () {
        const form = document.getElementById('txForm');
        const select = document.getElementById('productSelect');
        const qtyInput = document.getElementById('qtyInput');
        const stockHint = document.getElementById('stockHint');
        const qtyHint = document.getElementById('qtyHint');
        const submitBtn = document.getElementById('txSubmitBtn');
        const noteInput = document.getElementById('noteInput');

        const previewEmpty = document.getElementById('previewEmpty');
        const previewActive = document.getElementById('previewActive');
        const prevThumb = document.getElementById('prevThumb');
        const prevCode = document.getElementById('prevCode');
        const prevName = document.getElementById('prevName');
        const prevCat = document.getElementById('prevCat');
        const prevCurrent = document.getElementById('prevCurrent');
        const prevDelta = document.getElementById('prevDelta');
        const prevAfter = document.getElementById('prevAfter');

        const isOut = form.dataset.txType === 'out';

        function updatePreview() {
            const opt = select.selectedOptions[0];
            if (!opt || !opt.value) {
                stockHint.className = 'stock-hint';
                stockHint.textContent = 'Pilih barang untuk melihat stok tersedia saat ini.';
                qtyInput.removeAttribute('max');
                qtyHint.textContent = 'Masukkan angka minimal 1.';
                submitBtn.disabled = false;
                previewEmpty.style.display = 'flex';
                previewActive.style.display = 'none';
                return;
            }

            const current = parseInt(opt.dataset.stock || '0', 10);
            const min = parseInt(opt.dataset.min || '0', 10);
            const unit = opt.dataset.unit || 'pcs';
            const qty = parseInt(qtyInput.value || '0', 10);

            previewEmpty.style.display = 'none';
            previewActive.style.display = 'block';

            prevThumb.src = opt.dataset.thumb || '';
            prevCode.textContent = opt.dataset.code || '';
            prevName.textContent = opt.dataset.name || '';
            prevCat.textContent = opt.dataset.category || 'Umum';
            prevCurrent.textContent = current + ' ' + unit;

            if (isOut) {
                qtyInput.max = String(current);
                qtyHint.textContent = current > 0
                    ? 'Maksimal pengeluaran saat ini: ' + current + ' ' + unit + '.'
                    : 'Stok barang ini sedang habis (0 ' + unit + ').';
            } else {
                qtyInput.removeAttribute('max');
                qtyHint.textContent = 'Batas minimum barang ini adalah ' + min + ' ' + unit + '.';
            }

            let valid = true;
            if (isOut && current === 0) {
                stockHint.className = 'stock-hint danger';
                stockHint.textContent = 'Stok ' + opt.dataset.name + ' habis (0 ' + unit + '). Lakukan Barang Masuk terlebih dahulu.';
                valid = false;
            } else if (isOut && qty > current) {
                stockHint.className = 'stock-hint danger';
                stockHint.textContent = 'Jumlah keluar (' + qty + ' ' + unit + ') melebihi stok tersedia (' + current + ' ' + unit + ')!';
                valid = false;
            } else if (current <= min) {
                stockHint.className = 'stock-hint warning';
                stockHint.textContent = 'Stok saat ini: ' + current + ' ' + unit + ' (di bawah/sama dengan batas minimum ' + min + ' ' + unit + ').';
            } else {
                stockHint.className = 'stock-hint';
                stockHint.textContent = 'Stok tersedia saat ini: ' + current + ' ' + unit + '.';
            }

            const validQty = Number.isFinite(qty) && qty > 0 ? qty : 0;
            prevDelta.textContent = (isOut ? '−' : '+') + validQty + ' ' + unit;

            const projected = isOut ? current - validQty : current + validQty;
            if (isOut && validQty > current) {
                prevAfter.textContent = 'Tidak mencukupi';
                prevAfter.style.color = '#dc4545';
            } else {
                prevAfter.textContent = projected + ' ' + unit;
                prevAfter.style.color = '#0f2744';
            }

            submitBtn.disabled = !valid;
        }

        select.addEventListener('change', updatePreview);
        qtyInput.addEventListener('input', updatePreview);

        form.addEventListener('submit', function (e) {
            const opt = select.selectedOptions[0];
            if (!opt || !opt.value) return;
            const current = parseInt(opt.dataset.stock || '0', 10);
            const qty = parseInt(qtyInput.value || '0', 10);
            if (isOut && qty > current) {
                e.preventDefault();
                updatePreview();
                qtyInput.focus();
            }
        });

        document.querySelectorAll('[data-note-preset]').forEach(function (chip) {
            chip.addEventListener('click', function () {
                noteInput.value = chip.dataset.notePreset || '';
                noteInput.focus();
            });
        });

        updatePreview();
    })();
    </script>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
