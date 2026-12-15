<?php
require_once __DIR__ . '/../auth/middleware.php';
require_role('staff');
expire_orders($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int) ($_POST['account_id'] ?? 0);
    $target = $_POST['target'] ?? '';
    $map = ['ditangguhkan' => 'tersedia', 'tersedia' => 'ditangguhkan'];

    if (!isset($map[$target])) {
        flash_set('danger', 'Status tujuan tidak valid.');
    } else {
        $stmt = $pdo->prepare('UPDATE game_accounts SET status = :target WHERE id = :id AND status = :current');
        $stmt->execute([':target' => $target, ':id' => $id, ':current' => $map[$target]]);
        if ($stmt->rowCount()) {
            flash_set('success', 'Status akun diperbarui menjadi ' . $target . '.');
        } else {
            flash_set('danger', 'Akun yang dipesan atau terjual tidak dapat diubah statusnya.');
        }
    }
    redirect(BASE_URL . '/staff/status_akun.php');
}

$accounts = $pdo->query("SELECT a.id, a.kode_akun, a.judul_listing, a.status, g.nama_game
                         FROM game_accounts a JOIN games g ON g.id = a.game_id
                         ORDER BY a.kode_akun")->fetchAll();

$pageTitle = 'Status Akun';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Status Akun Game</h3>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>Kode</th><th>Game</th><th>Judul</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($accounts as $a): ?>
                <tr>
                    <td><?= e($a['kode_akun']) ?></td>
                    <td><?= e($a['nama_game']) ?></td>
                    <td><?= e($a['judul_listing']) ?></td>
                    <td><?= status_badge($a['status']) ?></td>
                    <td>
                        <?php if ($a['status'] === 'tersedia' || $a['status'] === 'ditangguhkan'): ?>
                            <form method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="account_id" value="<?= (int) $a['id'] ?>">
                                <input type="hidden" name="target" value="<?= $a['status'] === 'tersedia' ? 'ditangguhkan' : 'tersedia' ?>">
                                <button class="btn btn-sm <?= $a['status'] === 'tersedia' ? 'btn-outline-danger' : 'btn-outline-success' ?>" type="submit">
                                    <?= $a['status'] === 'tersedia' ? 'Tangguhkan' : 'Aktifkan kembali' ?>
                                </button>
                            </form>
                        <?php else: ?><span class="text-muted small">Terkunci oleh transaksi</span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
