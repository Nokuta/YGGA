<?php
require_once __DIR__ . '/../auth/middleware.php';
require_role('owner');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    try {
        if ($action === 'simpan') {
            $nama = trim($_POST['nama_game'] ?? '');
            $genre = trim($_POST['genre'] ?? '');
            $platform = trim($_POST['platform'] ?? '');
            if ($nama === '' || mb_strlen($nama) > 100 || $platform === '' || mb_strlen($platform) > 50 || mb_strlen($genre) > 50) {
                flash_set('danger', 'Nama game dan platform wajib diisi (nama maks. 100, genre dan platform maks. 50 karakter).');
            } elseif ($id > 0) {
                $pdo->prepare('UPDATE games SET nama_game = :n, genre = :g, platform = :p WHERE id = :id')
                    ->execute([':n' => $nama, ':g' => $genre !== '' ? $genre : null, ':p' => $platform, ':id' => $id]);
                flash_set('success', 'Data game diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO games (nama_game, genre, platform) VALUES (:n, :g, :p)')
                    ->execute([':n' => $nama, ':g' => $genre !== '' ? $genre : null, ':p' => $platform]);
                flash_set('success', 'Game ditambahkan.');
            }
        } elseif ($action === 'hapus') {
            $cnt = $pdo->prepare('SELECT COUNT(*) FROM game_accounts WHERE game_id = :id');
            $cnt->execute([':id' => $id]);
            if ((int) $cnt->fetchColumn() > 0) {
                flash_set('danger', 'Game tidak dapat dihapus karena sudah memiliki akun.');
            } else {
                $pdo->prepare('DELETE FROM games WHERE id = :id')->execute([':id' => $id]);
                flash_set('success', 'Game dihapus.');
            }
        }
    } catch (PDOException $ex) {
        if ($ex->getCode() === '23000') {
            flash_set('danger', 'Operasi ditolak: nama game sudah ada atau data masih dipakai.');
        } else {
            flash_set('danger', 'Terjadi kesalahan basis data.');
        }
    }
    redirect(BASE_URL . '/owner/kelola_game.php');
}

$games = $pdo->query("SELECT g.id, g.nama_game, g.genre, g.platform, COUNT(a.id) AS jumlah_akun
                      FROM games g LEFT JOIN game_accounts a ON a.game_id = g.id
                      GROUP BY g.id, g.nama_game, g.genre, g.platform
                      ORDER BY g.nama_game")->fetchAll();

$edit = ['id' => 0, 'nama_game' => '', 'genre' => '', 'platform' => ''];
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT id, nama_game, genre, platform FROM games WHERE id = :id');
    $st->execute([':id' => (int) $_GET['edit']]);
    $found = $st->fetch();
    if ($found) {
        $edit = $found;
        $edit['genre'] = $found['genre'] ?? '';
    }
}

$pageTitle = 'Kelola Game';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Kelola Data Game</h3>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h5><?= $edit['id'] ? 'Ubah game' : 'Tambah game' ?></h5>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="simpan">
                    <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
                    <div class="mb-3"><label class="form-label">Nama game</label><input class="form-control" name="nama_game" maxlength="100" value="<?= e($edit['nama_game']) ?>" required></div>
                    <div class="mb-3"><label class="form-label">Genre</label><input class="form-control" name="genre" maxlength="50" value="<?= e($edit['genre']) ?>"></div>
                    <div class="mb-3"><label class="form-label">Platform</label><input class="form-control" name="platform" maxlength="50" placeholder="Mobile / PC" value="<?= e($edit['platform']) ?>" required></div>
                    <button class="btn btn-dark" type="submit">Simpan</button>
                    <?php if ($edit['id']): ?><a class="btn btn-outline-secondary" href="kelola_game.php">Batal</a><?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <table class="table table-hover mb-0 align-middle">
                <thead><tr><th>Game</th><th>Genre</th><th>Platform</th><th>Akun</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($games as $g): ?>
                    <tr>
                        <td><?= e($g['nama_game']) ?></td>
                        <td><?= e($g['genre'] ?? '-') ?></td>
                        <td><?= e($g['platform']) ?></td>
                        <td><?= (int) $g['jumlah_akun'] ?></td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int) $g['id'] ?>">Ubah</a>
                            <form method="post" class="d-inline" onsubmit="return confirm('Hapus game ini?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="hapus">
                                <input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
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
<?php require __DIR__ . '/../includes/footer.php'; ?>
