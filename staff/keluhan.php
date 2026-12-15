<?php
require_once __DIR__ . '/../auth/middleware.php';
require_role('staff');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int) ($_POST['complaint_id'] ?? 0);
    $status = $_POST['status_keluhan'] ?? '';
    $tanggapan = trim($_POST['tanggapan'] ?? '');

    if (!in_array($status, ['diproses', 'selesai'], true)) {
        flash_set('danger', 'Status tidak valid.');
    } elseif ($tanggapan === '') {
        flash_set('danger', 'Tanggapan wajib diisi.');
    } else {
        $stmt = $pdo->prepare("UPDATE complaints SET status_keluhan = :st, tanggapan = :tg, handled_by = :sid
                               WHERE id = :id AND status_keluhan <> 'selesai'");
        $stmt->execute([':st' => $status, ':tg' => $tanggapan, ':sid' => current_user_id(), ':id' => $id]);
        flash_set($stmt->rowCount() ? 'success' : 'warning', $stmt->rowCount() ? 'Komplain diperbarui.' : 'Komplain tidak ditemukan atau sudah selesai.');
    }
    redirect(BASE_URL . '/staff/keluhan.php');
}

$complaints = $pdo->query("SELECT c.id, c.judul_keluhan, c.deskripsi, c.status_keluhan, c.tanggapan, c.created_at,
                                  u.nama_lengkap AS pelapor, u.no_hp, o.kode_order, a.kode_akun,
                                  s.nama_lengkap AS ditangani_oleh
                           FROM complaints c
                           JOIN users u ON u.id = c.user_id
                           JOIN orders o ON o.id = c.order_id
                           JOIN game_accounts a ON a.id = o.account_id
                           LEFT JOIN users s ON s.id = c.handled_by
                           ORDER BY (c.status_keluhan = 'selesai') ASC, c.created_at ASC")->fetchAll();

$pageTitle = 'Penanganan Komplain';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Penanganan Komplain</h3>
<?php if (!$complaints): ?><div class="alert alert-info">Belum ada komplain.</div><?php endif; ?>

<?php foreach ($complaints as $c): ?>
    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between">
                <h5 class="mb-0"><?= e($c['judul_keluhan']) ?></h5><?= status_badge($c['status_keluhan']) ?>
            </div>
            <div class="small text-muted mb-2">
                <?= e($c['pelapor']) ?> (<?= e($c['no_hp']) ?>) &middot; <?= e($c['kode_order']) ?> &middot; <?= e($c['kode_akun']) ?> &middot; <?= e(format_tanggal($c['created_at'])) ?>
            </div>
            <p><?= e($c['deskripsi']) ?></p>
            <?php if ($c['tanggapan']): ?>
                <div class="alert alert-light border py-2"><strong>Tanggapan<?= $c['ditangani_oleh'] ? ' (' . e($c['ditangani_oleh']) . ')' : '' ?>:</strong> <?= e($c['tanggapan']) ?></div>
            <?php endif; ?>
            <?php if ($c['status_keluhan'] !== 'selesai'): ?>
                <form method="post" class="row g-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="complaint_id" value="<?= (int) $c['id'] ?>">
                    <div class="col-md-3">
                        <select name="status_keluhan" class="form-select">
                            <option value="diproses" <?= $c['status_keluhan'] === 'diproses' ? 'selected' : '' ?>>Diproses</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                    <div class="col-md-7"><input type="text" name="tanggapan" class="form-control" placeholder="Tanggapan untuk pembeli" value="<?= e($c['tanggapan'] ?? '') ?>" required></div>
                    <div class="col-md-2 d-grid"><button class="btn btn-dark" type="submit">Simpan</button></div>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
