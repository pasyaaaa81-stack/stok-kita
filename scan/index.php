<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$uid = current_user_id();
$stmt = $pdo->prepare('SELECT kode_barang, nama_barang FROM products WHERE user_id = ? ORDER BY kode_barang ASC LIMIT 6');
$stmt->execute([$uid]);
$quickCodes = $stmt->fetchAll();

$pageTitle = 'Scan Barang';
$active = 'scan';

require __DIR__ . '/../includes/header.php';
?>

<div class="page-actions">
    <div>
        <span class="eyebrow">PEMINDAI PERSEDIAAN</span>
        <h1>Scan Barcode & QR Code</h1>
        <p>Pindai barcode kemasan atau ketik kode barang untuk memeriksa stok dan mencatat transaksi lebih cepat.</p>
    </div>
    <a class="btn btn-outline" href="../products/index.php">
        <i data-lucide="package"></i>
        Lihat Katalog
    </a>
</div>

<div class="scanner-steps">
    <div class="scanner-step">
        <span class="step-num">1</span>
        <div>
            <b>Aktifkan Kamera</b>
            <span>Tekan tombol Mulai Scan lalu izinkan akses kamera pada browser Anda.</span>
        </div>
    </div>
    <div class="scanner-step">
        <span class="step-num">2</span>
        <div>
            <b>Arahkan ke Barcode</b>
            <span>Posisikan barcode atau QR code tepat di tengah kotak pemindai.</span>
        </div>
    </div>
    <div class="scanner-step">
        <span class="step-num">3</span>
        <div>
            <b>Lihat Hasil & Aksi</b>
            <span>Detail produk dari database langsung tampil dengan tombol Barang Masuk & Keluar.</span>
        </div>
    </div>
</div>

<div class="scanner-grid">
    <section class="panel">
        <div class="panel-heading">
            <div>
                <h3>Kamera Pemindai & Input Manual</h3>
                <p>Gunakan kamera perangkat atau masukkan kode barang secara langsung</p>
            </div>
        </div>

        <div class="scanner-box">
            <div id="reader" style="width:100%; max-width:480px; margin:0 auto;"></div>
            <div id="scanStatus" class="stock-hint" style="margin-top:14px; text-align:center;">
                Tekan tombol <strong>Mulai Scan</strong> untuk mengaktifkan kamera.
            </div>
            <div style="display:flex; justify-content:center; gap:10px; flex-wrap:wrap; margin-top:16px;">
                <button type="button" class="btn btn-primary" id="startScan">
                    <i data-lucide="camera"></i>
                    Mulai Scan
                </button>
                <button type="button" class="btn btn-outline" id="stopScan" disabled>
                    <i data-lucide="camera-off"></i>
                    Hentikan Kamera
                </button>
            </div>
        </div>

        <div class="data-form" style="margin-top:20px;">
            <label for="manualCode">
                Cari kode barang secara manual
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <input type="text" id="manualCode" placeholder="Ketik kode barang, contoh: BRG001" style="flex:1; min-width:180px;">
                    <button type="button" class="btn btn-primary" id="searchCode">
                        <i data-lucide="search"></i>
                        Cari Barang
                    </button>
                </div>
            </label>

            <?php if ($quickCodes): ?>
                <div>
                    <small class="field-hint">Klik kode terdaftar di database untuk uji cepat:</small>
                    <div class="chip-row">
                        <?php foreach ($quickCodes as $qc): ?>
                            <button type="button" class="quick-chip" data-quick-code="<?= e($qc['kode_barang']) ?>">
                                <?= e($qc['kode_barang']) ?> · <?= e($qc['nama_barang']) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h3>Hasil Pemindaian</h3>
                <p>Informasi produk langsung dari database akun Anda</p>
            </div>
        </div>

        <div id="productResult">
            <div class="empty-state compact">
                <div class="empty-state-icon"><i data-lucide="scan-barcode"></i></div>
                <b>Belum ada kode dipindai</b>
                <span>Arahkan kamera ke barcode atau masukkan kode barang untuk menampilkan detail produk.</span>
            </div>
        </div>
    </section>
</div>

<script src="https://unpkg.com/html5-qrcode"></script>
<script>
const statusElement = document.getElementById('scanStatus');
const startButton = document.getElementById('startScan');
const stopButton = document.getElementById('stopScan');
const manualInput = document.getElementById('manualCode');
const resultElement = document.getElementById('productResult');

let scanner = null;
let scannerRunning = false;

function setStatus(message, variant = 'info') {
    statusElement.textContent = message;
    statusElement.className = 'stock-hint';
    if (variant === 'danger') {
        statusElement.classList.add('danger');
    } else if (variant === 'warning') {
        statusElement.classList.add('warning');
    }
}

function renderEmptyResult(titleText, descText) {
    resultElement.replaceChildren();
    const box = document.createElement('div');
    box.className = 'empty-state compact';

    const title = document.createElement('b');
    title.textContent = titleText;

    const span = document.createElement('span');
    span.textContent = descText;

    box.append(title, span);
    resultElement.appendChild(box);
}

startButton.addEventListener('click', async function () {
    if (scannerRunning) return;

    try {
        scanner = new Html5Qrcode('reader');

        await scanner.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 250, height: 180 } },
            function (decodedText) {
                manualInput.value = decodedText;
                stopScanner();
                searchProduct(decodedText);
            },
            function () {}
        );

        scannerRunning = true;
        startButton.disabled = true;
        stopButton.disabled = false;
        setStatus('Kamera aktif. Arahkan ke barcode atau QR Code produk.');
    } catch (error) {
        setStatus('Kamera gagal dibuka. Pastikan izin kamera diberikan dan akses melalui localhost atau HTTPS.', 'warning');
    }
});

async function stopScanner() {
    if (!scanner || !scannerRunning) return;

    try {
        await scanner.stop();
        scanner.clear();
    } catch (error) {
        console.error(error);
    }

    scannerRunning = false;
    startButton.disabled = false;
    stopButton.disabled = true;
}

stopButton.addEventListener('click', stopScanner);

function triggerManualSearch() {
    const code = manualInput.value.trim();
    if (!code) {
        setStatus('Masukkan kode barang terlebih dahulu.', 'warning');
        manualInput.focus();
        return;
    }
    searchProduct(code);
}

document.getElementById('searchCode').addEventListener('click', triggerManualSearch);
manualInput.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        triggerManualSearch();
    }
});

document.querySelectorAll('[data-quick-code]').forEach(function (chip) {
    chip.addEventListener('click', function () {
        const code = chip.dataset.quickCode || '';
        manualInput.value = code;
        searchProduct(code);
    });
});

async function searchProduct(code) {
    setStatus('Sedang mencari produk di database...');
    renderEmptyResult('Mencari produk...', 'Mohon tunggu sebentar.');

    try {
        const formData = new FormData();
        formData.append('kode_barang', code);

        const response = await fetch('lookup.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (!data.success) {
            setStatus(data.message, 'danger');
            renderEmptyResult('Barang tidak ditemukan', data.message);
            return;
        }

        const product = data.product;
        setStatus('Produk ditemukan: ' + product.nama_barang);

        resultElement.replaceChildren();

        const card = document.createElement('div');
        card.className = 'scan-result-card';

        const top = document.createElement('div');
        top.className = 'scan-result-top';

        const img = document.createElement('img');
        img.className = 'product-thumb-lg';
        const fallbackSrc = product.fallback_url || '../assets/images/products/default.svg';
        img.src = product.thumbnail_url || fallbackSrc;
        img.alt = product.nama_barang;
        img.onerror = function () {
            img.onerror = null;
            img.src = fallbackSrc;
        };

        const headingWrap = document.createElement('div');
        headingWrap.style.flex = '1';

        const codeChip = document.createElement('span');
        codeChip.className = 'code-chip';
        codeChip.textContent = product.kode_barang;

        const title = document.createElement('h3');
        title.style.margin = '6px 0 4px';
        title.style.fontSize = '17px';
        title.style.color = '#0f2744';
        title.textContent = product.nama_barang;

        const catBadgeRow = document.createElement('div');
        catBadgeRow.style.display = 'flex';
        catBadgeRow.style.gap = '8px';
        catBadgeRow.style.flexWrap = 'wrap';
        catBadgeRow.style.alignItems = 'center';

        const catPill = document.createElement('span');
        catPill.className = 'cat-pill';
        catPill.textContent = product.nama_kategori || 'Umum';

        const statusBadge = document.createElement('span');
        statusBadge.className = 'badge ' + (product.status_badge || 'badge-blue');
        statusBadge.textContent = product.status_label || 'Tersedia';

        catBadgeRow.append(catPill, statusBadge);
        headingWrap.append(codeChip, title, catBadgeRow);
        top.append(img, headingWrap);

        const metaGrid = document.createElement('div');
        metaGrid.className = 'scan-meta-grid';

        const metrics = [
            ['Stok Saat Ini', product.stok + ' ' + product.satuan],
            ['Batas Minimum', product.stok_minimum + ' ' + product.satuan],
            ['Satuan', product.satuan],
            [product.harga_formatted ? 'Harga Satuan' : 'Status Stok', product.harga_formatted || product.status_label]
        ];

        metrics.forEach(function ([label, value]) {
            const item = document.createElement('div');
            item.className = 'scan-meta-item';
            const sm = document.createElement('small');
            sm.textContent = label;
            const st = document.createElement('strong');
            st.textContent = String(value);
            item.append(sm, st);
            metaGrid.appendChild(item);
        });

        const descBox = document.createElement('p');
        descBox.style.margin = '0 0 16px';
        descBox.style.fontSize = '12.5px';
        descBox.style.color = '#64748b';
        descBox.textContent = product.deskripsi ? product.deskripsi : 'Tidak ada deskripsi tambahan untuk barang ini.';

        const actionRow = document.createElement('div');
        actionRow.className = 'split-actions';

        const inLink = document.createElement('a');
        inLink.className = 'btn btn-success btn-sm';
        inLink.href = '../transactions/create.php?type=in&product_id=' + encodeURIComponent(product.id);
        inLink.textContent = '+ Barang Masuk';

        const outLink = document.createElement('a');
        outLink.className = 'btn btn-primary btn-sm';
        outLink.href = '../transactions/create.php?type=out&product_id=' + encodeURIComponent(product.id);
        outLink.textContent = '− Barang Keluar';

        const editLink = document.createElement('a');
        editLink.className = 'btn btn-outline btn-sm';
        editLink.href = '../products/edit.php?id=' + encodeURIComponent(product.id);
        editLink.textContent = 'Edit Barang';

        actionRow.append(inLink, outLink, editLink);
        card.append(top, metaGrid, descBox, actionRow);
        resultElement.appendChild(card);
    } catch (error) {
        setStatus('Gagal menghubungi server. Periksa koneksi dan coba lagi.', 'danger');
        renderEmptyResult('Koneksi bermasalah', 'Tidak dapat mengambil data dari server.');
        console.error(error);
    }
}
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
