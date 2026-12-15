<?php
require_once __DIR__ . '/../auth/middleware.php';
require_role('owner');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'simpan') {
        $nama = trim($_POST['nama_lengkap'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $hp = trim($_POST['no_hp'] ?? '');
        $pass = $_POST['password'] ?? '';

        if ($nama === '' || mb_strlen($nama) > 100) $errors[] = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) $errors[] = 'Format email tidak valid.';
        if (!preg_match('/^[0-9+][0-9\s\-]{7,18}$/', $hp)) $errors[] = 'Nomor HP tidak valid.';
        if ($id === 0 && strlen($pass) < 8) $errors[] = 'Password staff baru minimal 8 karakter.';
        if ($id > 0 && $pass !== '' && strlen($pass) < 8) $errors[] = 'Password baru minimal 8 karakter.';

        if (!$errors) {
            $dup = $pdo->prepare('SELECT id FROM users WHERE email = :e AND id <> :id');
            $dup->execute([':e' => $email, ':id' => $id]);
            if ($dup->fetch()) $errors[] = 'Email sudah digunakan.';
        }
        if (!$errors && $id > 0) {
            $chk = $pdo->prepare("SELECT role FROM users WHERE id = :id");
            $chk->execute([':id' => $id]);
            if ($chk->fetchColumn() !== 'staff') $errors[] = 'Hanya akun staff yang dapat diubah dari form ini.';
        }

        if (!$errors) {
            if ($id > 0) {
                $sql = 'UPDATE users SET nama_lengkap = :n, email = :e, no_hp = :h';
                $params = [':n' => $nama, ':e' => $email, ':h' => $hp, ':id' => $id];
                if ($pass !== '') {
                    $sql .= ', password = :p';
                    $params[':p'] = password_hash($pass, PASSWORD_DEFAULT);
                }
                $pdo->prepare($sql . " WHERE id = :id AND role = 'staff'")->execute($params);
                flash_set('success', 'Akun staff diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO users (nama_lengkap, email, no_hp, password, role, status_akun) VALUES (:n, :e, :h, :p, 'staff', 'aktif')")
                    ->execute([':n' => $nama, ':e' => $email, ':h' => $hp, ':p' => password_hash($pass, PASSWORD_DEFAULT)]);
                flash_set('success', 'Akun staff dibuat.');
            }
            redirect(BASE_URL . '/owner/kelola_staff.php');
        }
    } elseif ($action === 'status') {
        $target = $_POST['target'] ?? '';
        if (in_array($target, ['aktif', 'nonaktif'], true)) {
            $stmt = $pdo->prepare("UPDATE users SET status_akun = :s WHERE id = :id AND role <> 'owner'");
            $stmt->execute([':s' => $target, ':id' => $id]);
            flash_set($stmt->rowCount() ? 'success' : 'danger', $stmt->rowCount() ? 'Status akun diperbarui.' : 'Akun owner tidak dapat dinonaktifkan.');
        }
        redirect(BASE_URL . '/owner/kelola_staff.php');
    } elseif ($action === 'hapus') {
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id AND role = 'staff'");
            $stmt->execute([':id' => $id]);
            flash_set($stmt->rowCount() ? 'success' : 'danger', $stmt->rowCount() ? 'Akun staff dihapus.' : 'Hanya akun staff yang dapat dihapus.');
        } catch (PDOException $ex) {
            flash_set('danger', 'Staff ini memiliki riwayat transaksi. Nonaktifkan akun, jangan dihapus.');
        }
        redirect(BASE_URL . '/owner/kelola_staff.php');
    }
}

$users = $pdo->query("SELECT id, nama_lengkap, email, no_hp, role, status_akun, created_at FROM users
                      ORDER BY FIELD(role, 'owner', 'staff', 'customer'), nama_lengkap")->fetchAll();

$edit = ['id' => 0, 'nama_lengkap' => '', 'email' => '', 'no_hp' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errors) {
    $edit = ['id' => (int) ($_POST['id'] ?? 0), 'nama_lengkap' => $_POST['nama_lengkap'] ?? '', 'email' => $_POST['email'] ?? '', 'no_hp' => $_POST['no_hp'] ?? ''];
} elseif (isset($_GET['edit'])) {
    $st = $pdo->prepare("SELECT id, nama_lengkap, email, no_hp FROM users WHERE id = :id AND role = 'staff'");
    $st->execute([':id' => (int) $_GET['edit']]);
    if ($row = $st->fetch()) $edit = $row;
}

$pageTitle = 'Kelola Staff dan Pengguna';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Kelola Staff dan Pengguna</h3>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h5><?= $edit['id'] ? 'Ubah staff' : 'Tambah staff' ?></h5>
                <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="simpan">
                    <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
                    <div class="mb-2"><label class="form-label">Nama lengkap</label><input class="form-control" name="nama_lengkap" maxlength="100" value="<?= e($edit['nama_lengkap']) ?>" required></div>
                    <div class="mb-2"><label class="form-label">Email</label><input class="form-control" type="email" name="email" maxlength="100" value="<?= e($edit['email']) ?>" required></div>
                    <div class="mb-2"><label class="form-label">Nomor HP</label><input class="form-control" name="no_hp" maxlength="20" value="<?= e($edit['no_hp']) ?>" required></div>
                    <div class="mb-3"><label class="form-label">Password<?= $edit['id'] ? ' baru (opsional)' : '' ?></label><input class="form-control" type="password" name="password" autocomplete="new-password" <?= $edit['id'] ? '' : 'required' ?>></div>
                    <button class="btn btn-dark" type="submit">Simpan</button>
                    <?php if ($edit['id']): ?><a class="btn btn-outline-secondary" href="kelola_staff.php">Batal</a><?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead><tr><th>Nama</th><th>Role</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><strong><?= e($u['nama_lengkap']) ?></strong><br><span class="small text-muted"><?= e($u['email']) ?> &middot; <?= e($u['no_hp']) ?></span></td>
                            <td><?= status_badge($u['role']) ?></td>
                            <td><?= status_badge($u['status_akun']) ?></td>
                            <td class="text-end text-nowrap">
                                <?php if ($u['role'] === 'staff'): ?>
                                    <a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int) $u['id'] ?>">Ubah</a>
                                <?php endif; ?>
                                <?php if ($u['role'] !== 'owner'): ?>
                                    <form method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="status">
                                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                        <input type="hidden" name="target" value="<?= $u['status_akun'] === 'aktif' ? 'nonaktif' : 'aktif' ?>">
                                        <button class="btn btn-sm <?= $u['status_akun'] === 'aktif' ? 'btn-outline-warning' : 'btn-outline-success' ?>" type="submit">
                                            <?= $u['status_akun'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($u['role'] === 'staff'): ?>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Hapus akun staff ini?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="hapus">
                                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
