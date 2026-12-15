<?php
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../includes/upload.php';
require_role('owner');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'hapus') {
        $cnt = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE account_id = :id');
        $cnt->execute([':id' => $id]);
        if ((int) $cnt->fetchColumn() > 0) {
            flash_set('danger', 'Akun tidak dapat dihapus karena sudah dipakai transaksi.');
        } else {
            $f = $pdo->prepare('SELECT foto FROM game_accounts WHERE id = :id');
            $f->execute([':id' => $id]);
            $foto = $f->fetchColumn();
            try {
                $pdo->prepare('DELETE FROM game_accounts WHERE id = :id')->execute([':id' => $id]);
                delete_upload('akun', $foto ?: null);
                flash_set('success', 'Akun dihapus.');
            } catch (PDOException $ex) {
                flash_set('danger', 'Akun tidak dapat dihapus karena masih dipakai data lain.');
            }
        }
        redirect(BASE_URL . '/owner/kelola_akun.php');
    }

    if ($action === 'simpan') {
        $gameId = (int) ($_POST['game_id'] ?? 0);
        $judul = trim($_POST['judul_listing'] ?? '');
        $rank = trim($_POST['level_rank'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $harga = (float) ($_POST['harga'] ?? 0);
        $cUser = trim($_POST['cred_username'] ?? '');
        $cPass = trim($_POST['cred_password'] ?? '');

        $gameCheck = $pdo->prepare('SELECT COUNT(*) FROM games WHERE id = :id');
        $gameCheck->execute([':id' => $gameId]);
        if (!(int) $gameCheck->fetchColumn()) {
            $errors[] = 'Game wajib dipilih.';
        }
        if ($judul === '' || mb_strlen($judul) > 150) {
            $errors[] = 'Judul listing wajib diisi (maksimal 150 karakter).';
        }
        if (mb_strlen($rank) > 60) {
            $errors[] = 'Level atau rank maksimal 60 karakter.';
        }
        if ($harga <= 0) {
            $errors[] = 'Harga harus lebih dari 0.';
        }
        if ($id === 0 && ($cUser === '' || $cPass === '')) {
            $errors[] = 'Username dan password akun game wajib diisi untuk akun baru.';
        }
        if (($cUser === '') !== ($cPass === '')) {
            $errors[] = 'Isi username dan password akun game sekaligus, atau kosongkan keduanya.';
        }

        $newPhoto = null;
        $hasFile = isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE;
        if (!$errors && $hasFile) {
            $up = handle_image_upload($_FILES['foto'], 'akun');
            if ($up['ok']) {
                $newPhoto = $up['file'];
            } else {
                $errors[] = $up['error'];
            }
        }

        if (!$errors) {
            if ($id > 0) {
                $old = $pdo->prepare('SELECT foto FROM game_accounts WHERE id = :id');
                $old->execute([':id' => $id]);
                $oldPhoto = $old->fetchColumn();

                $sql = 'UPDATE game_accounts SET game_id = :g, judul_listing = :j, level_rank = :r, deskripsi = :d, harga = :h';
                $params = [':g' => $gameId, ':j' => $judul, ':r' => $rank !== '' ? $rank : null, ':d' => $deskripsi, ':h' => $harga, ':id' => $id];
                if ($newPhoto) {
                    $sql .= ', foto = :f';
                    $params[':f'] = $newPhoto;
                }
                if ($cUser !== '' && $cPass !== '') {
                    $sql .= ', kredensial_enc = :k';
                    $params[':k'] = encrypt_credentials($cUser, $cPass);
                }
                $pdo->prepare($sql . ' WHERE id = :id')->execute($params);
                if ($newPhoto && $oldPhoto) {
                    delete_upload('akun', $oldPhoto);
                }
                flash_set('success', 'Akun game diperbarui.');
            } else {
                $kode = next_code($pdo, 'game_accounts', 'kode_akun', 'YGGA-');
                $pdo->prepare("INSERT INTO game_accounts (kode_akun, game_id, judul_listing, level_rank, deskripsi, harga, foto, kredensial_enc, status)
                               VALUES (:k, :g, :j, :r, :d, :h, :f, :c, 'tersedia')")
                    ->execute([':k' => $kode, ':g' => $gameId, ':j' => $judul, ':r' => $rank !== '' ? $rank : null, ':d' => $deskripsi,
                               ':h' => $harga, ':f' => $newPhoto, ':c' => encrypt_credentials($cUser, $cPass)]);
                flash_set('success', 'Akun game ' . $kode . ' ditambahkan.');
            }
            redirect(BASE_URL . '/owner/kelola_akun.php');
        }
    }
}

$games = $pdo->query('SELECT id, nama_game FROM games ORDER BY nama_game')->fetchAll();
$accounts = $pdo->query("SELECT a.id, a.kode_akun, a.judul_listing, a.harga, a.status, a.foto, g.nama_game
                         FROM game_accounts a JOIN games g ON g.id = a.game_id
                         ORDER BY a.kode_akun")->fetchAll();

$edit = ['id' => 0, 'game_id' => 0, 'judul_listing' => '', 'level_rank' => '', 'deskripsi' => '', 'harga' => '', 'foto' => null];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errors) {
    $edit = ['id' => (int) ($_POST['id'] ?? 0), 'game_id' => (int) ($_POST['game_id'] ?? 0), 'judul_listing' => $_POST['judul_listing'] ?? '',
             'level_rank' => $_POST['level_rank'] ?? '', 'deskripsi' => $_POST['deskripsi'] ?? '', 'harga' => $_POST['harga'] ?? '', 'foto' => null];
} elseif (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT id, game_id, judul_listing, level_rank, deskripsi, harga, foto FROM game_accounts WHERE id = :id');
    $st->execute([':id' => (int) $_GET['edit']]);
    if ($row = $st->fetch()) {
        $edit = $row;
        $edit['level_rank'] = $row['level_rank'] ?? '';
        $edit['deskripsi'] = $row['deskripsi'] ?? '';
        $edit['harga'] = (int) $row['harga'];
    }
}

$pageTitle = 'Kelola Akun Game';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Kelola Akun Game</h3>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h5><?= $edit['id'] ? 'Ubah akun' : 'Tambah akun' ?></h5>
                <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
                <form method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="simpan">
                    <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
                    <div class="mb-2">
                        <label class="form-label">Game</label>
                        <select name="game_id" class="form-select" required>
                            <option value="">Pilih game</option>
                            <?php foreach ($games as $g): ?>
                                <option value="<?= (int) $g['id'] ?>" <?= (int) $edit['game_id'] === (int) $g['id'] ? 'selected' : '' ?>><?= e($g['nama_game']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2"><label class="form-label">Judul listing</label><input class="form-control" name="judul_listing" maxlength="150" value="<?= e($edit['judul_listing']) ?>" required></div>
                    <div class="row">
                        <div class="col-6 mb-2"><label class="form-label">Level / rank</label><input class="form-control" name="level_rank" maxlength="60" value="<?= e($edit['level_rank']) ?>"></div>
                        <div class="col-6 mb-2"><label class="form-label">Harga (Rp)</label><input class="form-control" type="number" min="1" step="1" name="harga" value="<?= e($edit['harga']) ?>" required></div>
                    </div>
                    <div class="mb-2"><label class="form-label">Deskripsi isi akun</label><textarea class="form-control" name="deskripsi" rows="4"><?= e($edit['deskripsi']) ?></textarea></div>
                    <div class="mb-2">
                        <label class="form-label">Foto (JPG, PNG, WEBP, maks. 2 MB)</label>
                        <input type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        <?php if ($edit['foto']): ?><img class="img-thumbnail mt-2" style="max-height:90px" src="<?= e(upload_url('akun', $edit['foto'])) ?>" alt="Foto saat ini"><?php endif; ?>
                    </div>
                    <div class="border rounded p-2 mb-3 bg-light">
                        <div class="small fw-semibold mb-1">Kredensial akun game (disimpan terenkripsi)<?= $edit['id'] ? '. Kosongkan untuk mempertahankan yang lama.' : '' ?></div>
                        <div class="row g-2">
                            <div class="col-6"><input class="form-control" name="cred_username" placeholder="Username" autocomplete="off"></div>
                            <div class="col-6"><input class="form-control" name="cred_password" placeholder="Password" autocomplete="off"></div>
                        </div>
                    </div>
                    <button class="btn btn-dark" type="submit">Simpan</button>
                    <?php if ($edit['id']): ?><a class="btn btn-outline-secondary" href="kelola_akun.php">Batal</a><?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead><tr><th>Foto</th><th>Akun</th><th>Harga</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($accounts as $a): ?>
                        <tr>
                            <td><img src="<?= e(upload_url('akun', $a['foto'])) ?>" alt="" style="width:64px;height:44px;object-fit:cover" class="rounded"></td>
                            <td><strong><?= e($a['kode_akun']) ?></strong><br><span class="small"><?= e($a['nama_game']) ?> &middot; <?= e($a['judul_listing']) ?></span></td>
                            <td><?= e(rupiah($a['harga'])) ?></td>
                            <td><?= status_badge($a['status']) ?></td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int) $a['id'] ?>">Ubah</a>
                                <form method="post" class="d-inline" onsubmit="return confirm('Hapus akun ini?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="hapus">
                                    <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                </form>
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
