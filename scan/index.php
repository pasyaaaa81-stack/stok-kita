
<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Scan Barang';
$active = 'scan';

require __DIR__ . '/../includes/header.php';
?>

<div class="page-actions">
    <div>
        <span class="eyebrow">TEKNOLOGI PERSEDIAAN</span>
        <h1>Scan Barcode & QR Code</h1>
        <p>Pindai kode barang untuk menemukan informasi produk secara otomatis.</p>
    </div>
</div>

<section class="panel form-panel">
    <div class="scanner-intro">
        <h2>Scanner Produk</h2>
        <p>Arahkan kamera ke barcode atau QR Code pada produk.</p>
    </div>

    <div id="reader" style="width:100%; max-width:550px; margin:20px auto;"></div>

    <div id="scanStatus" class="stock-hint" style="text-align:center;">
        Tekan tombol mulai untuk mengaktifkan kamera.
    </div>

    <div style="display:flex; justify-content:center; gap:10px; flex-wrap:wrap; margin-top:20px;">
        <button type="button" class="btn btn-primary" id="startScan">Mulai Scan</button>
        <button type="button" class="btn btn-outline" id="stopScan" disabled>Hentikan Kamera</button>
    </div>

    <div style="margin-top:28px;">
        <label for="manualCode">Atau masukkan kode barang secara manual</label>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <input type="text" id="manualCode" placeholder="Contoh: BRG001" style="flex:1; min-width:180px;">
            <button type="button" class="btn btn-outline" id="searchCode">Cari Barang</button>
        </div>
    </div>

    <div id="productResult" style="margin-top:25px;"></div>
</section>

<script src="https://unpkg.com/html5-qrcode"></script>
<script>
const statusElement = document.getElementById('scanStatus');
const startButton = document.getElementById('startScan');
const stopButton = document.getElementById('stopScan');

let scanner = null;
let scannerRunning = false;

startButton.addEventListener('click', async function () {
    if (scannerRunning) return;

    try {
        scanner = new Html5Qrcode('reader');

        await scanner.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 250, height: 180 } },
            function (decodedText) {
                document.getElementById('manualCode').value = decodedText;
                stopScanner();
                searchProduct(decodedText);
            },
            function () {}
        );

        scannerRunning = true;
        startButton.disabled = true;
        stopButton.disabled = false;
        statusElement.textContent = 'Kamera aktif. Arahkan ke barcode atau QR Code.';
    } catch (error) {
        statusElement.textContent = 'Kamera gagal dibuka. Pastikan izin kamera diberikan dan akses menggunakan localhost atau HTTPS.';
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

document.getElementById('searchCode').addEventListener('click', function () {
    const code = document.getElementById('manualCode').value.trim();

    if (!code) {
        statusElement.textContent = 'Masukkan kode barang terlebih dahulu.';
        return;
    }

    searchProduct(code);
});

async function searchProduct(code) {
    const resultElement = document.getElementById('productResult');
    statusElement.textContent = 'Sedang mencari produk...';
    resultElement.replaceChildren();

    try {
        const formData = new FormData();
        formData.append('kode_barang', code);

        const response = await fetch('lookup.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (!data.success) {
            statusElement.textContent = data.message;
            return;
        }

        const product = data.product;
        statusElement.textContent = 'Produk berhasil ditemukan!';

        const card = document.createElement('div');
        card.className = 'panel';

        const title = document.createElement('h2');
        title.textContent = product.nama_barang;

        const details = document.createElement('div');
        details.style.lineHeight = '2';

        const fields = [
            ['Kode Barang', product.kode_barang],
            ['Satuan', product.satuan],
            ['Stok Saat Ini', product.stok],
            ['Stok Minimum', product.stok_minimum],
            ['Deskripsi', product.deskripsi || '-']
        ];

        fields.forEach(([label, value]) => {
            const row = document.createElement('p');
            const strong = document.createElement('strong');
            strong.textContent = label + ': ';
            row.append(strong, document.createTextNode(String(value)));
            details.appendChild(row);
        });

        card.append(title, details);
        resultElement.appendChild(card);

    } catch (error) {
        statusElement.textContent = 'Gagal menghubungi server. Periksa koneksi dan coba lagi.';
        console.error(error);
    }
}
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
