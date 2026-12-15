<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$uid = current_user_id();
$id = (int)($_GET['id'] ?? 0);
$editing = $id > 0;
$hasPrice = products_has_price_column($pdo);

$item = [
    'kode_barang' => '',
    'nama_barang' => '',
    'category_id' => '',
    'satuan' => 'pcs',
    'stok' => 0,
    'stok_minimum' => 5,
    'deskripsi' => '',
    'harga' => '',
];

if ($editing) {
    $s = $pdo->prepare('SELECT * FROM products WHERE id = ? AND user_id = ?');
    $s->execute([$id, $uid]);
    $item = $s->fetch();
    if (!$item) {
        flash('error', 'Barang tidak ditemukan.');
        redirect('index.php');
    }
}

$c = $pdo->prepare('SELECT id, nama_kategori FROM categories WHERE user_id = ? ORDER BY nama_kategori');
$c->execute([$uid]);
$cats = $c->fetchAll();

$pageTitle = $editing ? 'Edit Barang' : 'Tambah Barang';
$active = 'products';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-actions">
    <div>
        <span class="eyebrow">KATALOG BARANG</span>
        <h1><?= $editing ? 'Edit data barang' : 'Tambah barang baru' ?></h1>
        <p>Lengkapi detail produk, kategori, dan batas minimum stok untuk pemantauan otomatis.</p>
    </div>
    <a class="btn btn-outline" href="index.php">
        <i data-lucide="arrow-left"></i>
        Kembali ke Katalog
    </a>
</div>

<section class="panel form-panel">
    <form method="post" action="save.php" class="data-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= $id ?>">

        <div class="form-grid">
            <label>
                Kode barang
                <input name="kode_barang" value="<?= e($item['kode_barang']) ?>" placeholder="Contoh: BRG001" required maxlength="40">
            </label>

            <label>
                Nama barang
                <input name="nama_barang" value="<?= e($item['nama_barang']) ?>" placeholder="Contoh: Beras Premium 5 kg" required maxlength="120">
            </label>

            <label>
                Kategori
                <select name="category_id">
                    <option value="">Tanpa kategori</option>
                    <?php foreach ($cats as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= (string)$item['category_id'] === (string)$cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                Kategori baru (opsional)
                <input name="new_category" placeholder="Isi jika ingin membuat kategori baru" maxlength="80">
            </label>

            <label>
                Satuan
                <input name="satuan" value="<?= e($item['satuan']) ?>" placeholder="pcs, kg, botol, karung, bungkus" required maxlength="30">
            </label>

            <?php if ($hasPrice): ?>
                <label>
                    Harga satuan (opsional)
                    <input type="number" name="harga" min="0" step="100" value="<?= e((string)($item['harga'] ?? '')) ?>" placeholder="Contoh: 15000">
                </label>
            <?php endif; ?>

            <label>
                Stok awal / saat ini
                <input type="number" name="stok" min="0" value="<?= (int)$item['stok'] ?>" required>
            </label>

            <label>
                Batas minimum stok
                <input type="number" name="stok_minimum" min="0" value="<?= (int)$item['stok_minimum'] ?>" required>
                <small class="field-hint">Aplikasi akan memberi peringatan saat stok mencapai atau di bawah angka ini.</small>
            </label>

            <label class="full">
                Deskripsi (opsional)
                <textarea name="deskripsi" rows="3" placeholder="Keterangan singkat produk atau catatan supplier..."><?= e($item['deskripsi']) ?></textarea>
            </label>
        </div>

        <div class="form-actions">
            <a class="btn btn-outline" href="index.php">Batal</a>
            <button class="btn btn-primary" type="submit">
                <i data-lucide="save"></i>
                Simpan barang
            </button>
        </div>
    </form>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
