<?php
require_once __DIR__ . '/middleware.php';

if (is_logged_in()) {
    $dest = ['owner' => '/owner/dashboard.php', 'staff' => '/staff/dashboard.php'][current_role()] ?? '/index.php';
    redirect(BASE_URL . $dest);
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare('SELECT id, nama_lengkap, password, role, status_akun FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Email atau password salah.';
        } elseif ($user['status_akun'] !== 'aktif') {
            $error = 'Akun Anda nonaktif. Hubungi pemilik untuk mengaktifkan kembali.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['nama'] = $user['nama_lengkap'];
            unset($_SESSION['csrf_token']);
            $dest = ['owner' => '/owner/dashboard.php', 'staff' => '/staff/dashboard.php'][$user['role']] ?? '/index.php';
            redirect(BASE_URL . $dest);
        }
    }
}

$pageTitle = 'Login';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h4 class="mb-3">Login</h4>
                <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
                <form method="post" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input type="text" class="form-control" id="email" name="email" value="<?= e($email) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <button class="btn btn-dark w-100" type="submit">Masuk</button>
                </form>
                <p class="small text-muted mt-3 mb-0">Belum punya akun? <a href="register.php">Daftar sebagai pembeli</a></p>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
