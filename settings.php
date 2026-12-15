<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/database.php';

$uid = current_user_id();
$s = $pdo->prepare('SELECT nama_lengkap, username, created_at FROM users WHERE id = ?');
$s->execute([$uid]);
$user = $s->fetch();

if (!$user) {
    redirect('auth/logout.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $new = $_POST['password_baru'] ?? '';
    $confirm = $_POST['konfirmasi_password'] ?? '';

    if ($name === '' || mb_strlen($name) > 100 || !preg_match('/^[a-zA-Z0-9_.-]{4,30}$/', $username)) {
        flash('error', 'Nama lengkap dan format username (4–30 karakter huruf/angka/._-) wajib valid.');
        redirect('settings.php');
    }

    $check = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id <> ?');
    $check->execute([$username, $uid]);
    if ($check->fetch()) {
        flash('error', 'Username sudah digunakan oleh akun lain.');
        redirect('settings.php');
    }

    if ($new !== '' && strlen($new) < 8) {
        flash('error', 'Password baru minimal 8 karakter.');
        redirect('settings.php');
    }

    if ($new !== $confirm) {
        flash('error', 'Konfirmasi password baru tidak sama.');
        redirect('settings.php');
    }

    if ($new !== '') {
        $u = $pdo->prepare('UPDATE users SET nama_lengkap = ?, username = ?, password = ? WHERE id = ?');
        $u->execute([$name, $username, password_hash($new, PASSWORD_DEFAULT), $uid]);
    } else {
        $u = $pdo->prepare('UPDATE users SET nama_lengkap = ?, username = ? WHERE id = ?');
        $u->execute([$name, $username, $uid]);
    }

    $_SESSION['nama_lengkap'] = $name;
    $_SESSION['username'] = $username;

    flash('success', 'Pengaturan akun berhasil diperbarui dan disimpan ke database.');
    redirect('settings.php');
}

$pageTitle = 'Pengaturan Akun';
$active = 'settings';
require __DIR__ . '/includes/header.php';

$initial = strtoupper(mb_substr((string)$user['nama_lengkap'], 0, 1));
$joinedDate = !empty($user['created_at']) ? date('d M Y', strtotime($user['created_at'])) : '-';
?>

<div class="page-actions">
    <div>
        <span class="eyebrow">PREFERENSI AKUN</span>
        <h1>Pengaturan akun</h1>
        <p>Kelola informasi profil pengguna dan keamanan kata sandi akun STOK KITA.</p>
    </div>
</div>

<section class="panel form-panel narrow">
    <div class="profile-banner">
        <div class="profile-identity">
            <div class="avatar large"><?= e($initial) ?></div>
            <div>
                <h2><?= e($user['nama_lengkap']) ?></h2>
                <p>@<?= e($user['username']) ?> · Bergabung sejak <?= e($joinedDate) ?></p>
            </div>
        </div>
        <span class="badge badge-blue">
            <i data-lucide="shield-check"></i>
            <?= is_demo_user() ? 'Akun Demo Aktif' : 'Akun Terverifikasi' ?>
        </span>
    </div>

    <div id="settingsClientError" class="alert error" style="display:none;">
        <i data-lucide="alert-circle"></i>
        <span id="settingsClientErrorMsg"></span>
    </div>

    <form method="post" class="data-form" id="settingsForm">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <div class="section-title">
            <h3>Informasi profil</h3>
            <p>Nama lengkap dan username ini ditampilkan di aplikasi STOK KITA.</p>
        </div>

        <div class="form-grid">
            <label>
                Nama lengkap
                <input name="nama_lengkap" value="<?= e($user['nama_lengkap']) ?>" maxlength="100" required>
            </label>

            <label>
                Username
                <input name="username" value="<?= e($user['username']) ?>" minlength="4" maxlength="30" pattern="[A-Za-z0-9_.-]+" required>
                <small class="field-hint">4–30 karakter (huruf, angka, titik, garis bawah, atau tanda hubung).</small>
            </label>
        </div>

        <div class="section-title separated">
            <h3>Ubah password</h3>
            <p>Kosongkan kedua kolom di bawah jika tidak ingin mengganti password saat ini.</p>
        </div>

        <div class="form-grid">
            <label>
                Password baru
                <div class="password-wrap">
                    <input id="newPassword" type="password" name="password_baru" minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter">
                    <button type="button" class="toggle-pass" data-toggle="newPassword">Lihat</button>
                </div>
            </label>

            <label>
                Konfirmasi password baru
                <div class="password-wrap">
                    <input id="confirmNewPassword" type="password" name="konfirmasi_password" minlength="8" autocomplete="new-password" placeholder="Ulangi password baru">
                    <button type="button" class="toggle-pass" data-toggle="confirmNewPassword">Lihat</button>
                </div>
            </label>
        </div>

        <div class="form-actions">
            <a class="btn btn-outline" href="dashboard.php">Kembali</a>
            <button class="btn btn-primary" type="submit">
                <i data-lucide="save"></i>
                Simpan perubahan
            </button>
        </div>
    </form>
</section>

<script>
(function () {
    const form = document.getElementById('settingsForm');
    const newPass = document.getElementById('newPassword');
    const confirmPass = document.getElementById('confirmNewPassword');
    const errBox = document.getElementById('settingsClientError');
    const errMsg = document.getElementById('settingsClientErrorMsg');

    function showErr(msg) {
        errMsg.textContent = msg;
        errBox.style.display = 'flex';
    }

    form.addEventListener('submit', function (e) {
        errBox.style.display = 'none';
        const p = newPass.value;
        const c = confirmPass.value;

        if (p !== '' && p.length < 8) {
            e.preventDefault();
            showErr('Password baru minimal harus 8 karakter.');
            newPass.focus();
            return;
        }
        if (p !== c) {
            e.preventDefault();
            showErr('Konfirmasi password baru tidak sama dengan password baru.');
            confirmPass.focus();
        }
    });
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
