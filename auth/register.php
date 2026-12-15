<?php
require_once __DIR__ . '/middleware.php';

if (is_logged_in()) {
    redirect(BASE_URL . '/index.php');
}

$errors = [];
$old = ['nama_lengkap' => '', 'email' => '', 'no_hp' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $old['nama_lengkap'] = trim($_POST['nama_lengkap'] ?? '');
    $old['email'] = trim($_POST['email'] ?? '');
    $old['no_hp'] = trim($_POST['no_hp'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';

    if ($old['nama_lengkap'] === '' || mb_strlen($old['nama_lengkap']) > 100) {
        $errors[] = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 100) {
        $errors[] = 'Format email tidak valid.';
    }
    if (!preg_match('/^[0-9+][0-9\s\-]{7,18}$/', $old['no_hp'])) {
        $errors[] = 'Nomor HP tidak valid (8 sampai 20 digit).';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password minimal 8 karakter.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Konfirmasi password tidak sama.';
    }

    if (!$errors) {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $check->execute([':email' => $old['email']]);
        if ($check->fetch()) {
            $errors[] = 'Email sudah digunakan. Gunakan email lain atau login.';
        }
    }

    if (!$errors) {
        $insert = $pdo->prepare("INSERT INTO users (nama_lengkap, email, no_hp, password, role, status_akun)
                                 VALUES (:nama, :email, :hp, :pass, 'customer', 'aktif')");
        $insert->execute([
            ':nama'  => $old['nama_lengkap'],
            ':email' => $old['email'],
            ':hp'    => $old['no_hp'],
            ':pass'  => password_hash($password, PASSWORD_DEFAULT),
        ]);
        flash_set('success', 'Registrasi berhasil. Silakan login.');
        redirect(BASE_URL . '/auth/login.php');
    }
}

$pageTitle = 'Registrasi';
$extraScript = <<<'JS'
document.getElementById('formRegister').addEventListener('submit', function (ev) {
    var msgs = [];
    var f = ev.target;
    if (f.nama_lengkap.value.trim() === '') msgs.push('Nama lengkap wajib diisi.');
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(f.email.value.trim())) msgs.push('Format email tidak valid.');
    if (!/^[0-9+][0-9\s\-]{7,18}$/.test(f.no_hp.value.trim())) msgs.push('Nomor HP tidak valid.');
    if (f.password.value.length < 8) msgs.push('Password minimal 8 karakter.');
    if (f.password.value !== f.password_confirm.value) msgs.push('Konfirmasi password tidak sama.');
    var box = document.getElementById('jsErrors');
    if (msgs.length) {
        ev.preventDefault();
        box.innerHTML = msgs.map(function (m) { return '<li>' + m + '</li>'; }).join('');
        box.parentElement.classList.remove('d-none');
    }
});
JS;
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h4 class="mb-3">Registrasi Pembeli</h4>
                <div class="alert alert-danger <?= $errors ? '' : 'd-none' ?>">
                    <ul class="mb-0" id="jsErrors"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
                </div>
                <form method="post" id="formRegister" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="nama_lengkap">Nama lengkap</label>
                        <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" maxlength="100" value="<?= e($old['nama_lengkap']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" class="form-control" id="email" name="email" maxlength="100" value="<?= e($old['email']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="no_hp">Nomor HP / WhatsApp</label>
                        <input type="text" class="form-control" id="no_hp" name="no_hp" maxlength="20" value="<?= e($old['no_hp']) ?>">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="password">Password (min. 8 karakter)</label>
                            <input type="password" class="form-control" id="password" name="password">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="password_confirm">Konfirmasi password</label>
                            <input type="password" class="form-control" id="password_confirm" name="password_confirm">
                        </div>
                    </div>
                    <button class="btn btn-warning w-100" type="submit">Daftar</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
