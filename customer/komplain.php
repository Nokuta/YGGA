<?php
require_once __DIR__ . '/../auth/middleware.php';
require_role('customer');

$userId = current_user_id();

function eligible_orders(PDO $pdo, int $userId): array
{
    $sql = "SELECT o.id, o.kode_order, a.kode_akun, a.judul_listing
            FROM orders o
            JOIN game_accounts a ON a.id = o.account_id
            WHERE o.user_id = :uid AND o.status_order IN ('lunas','selesai')
              AND EXISTS (SELECT 1 FROM payments p WHERE p.order_id = o.id AND p.status_bayar = 'lunas'
                          AND p.verified_at >= DATE_SUB(NOW(), INTERVAL " . (int) COMPLAINT_WINDOW_DAYS . " DAY))
            ORDER BY o.tanggal_order DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':uid' => $userId]);
    return $stmt->fetchAll();
}

$errors = [];
$old = ['order_id' => (int) ($_GET['order_id'] ?? 0), 'judul' => '', 'deskripsi' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $old['order_id'] = (int) ($_POST['order_id'] ?? 0);
    $old['judul'] = trim($_POST['judul_keluhan'] ?? '');
    $old['deskripsi'] = trim($_POST['deskripsi'] ?? '');

    $allowedIds = array_map(fn($r) => (int) $r['id'], eligible_orders($pdo, $userId));
    if (!in_array($old['order_id'], $allowedIds, true)) {
        $errors[] = 'Komplain hanya dapat diajukan pada order lunas atau selesai, paling lambat ' . COMPLAINT_WINDOW_DAYS . ' hari sejak pembayaran diverifikasi.';
    }
    if ($old['judul'] === '' || mb_strlen($old['judul']) > 150) {
        $errors[] = 'Judul komplain wajib diisi (maksimal 150 karakter).';
    }
    if (mb_strlen($old['deskripsi']) < 10) {
        $errors[] = 'Deskripsi komplain minimal 10 karakter.';
    }

    if (!$errors) {
        $ins = $pdo->prepare("INSERT INTO complaints (user_id, order_id, judul_keluhan, deskripsi, status_keluhan)
                              VALUES (:uid, :oid, :judul, :desk, 'menunggu')");
        $ins->execute([':uid' => $userId, ':oid' => $old['order_id'], ':judul' => $old['judul'], ':desk' => $old['deskripsi']]);
        flash_set('success', 'Komplain berhasil dikirim dan menunggu penanganan staff.');
        redirect(BASE_URL . '/customer/komplain.php');
    }
}

$eligible = eligible_orders($pdo, $userId);

$stmt = $pdo->prepare("SELECT c.id, c.judul_keluhan, c.deskripsi, c.status_keluhan, c.tanggapan, c.created_at,
                              o.kode_order, a.kode_akun, s.nama_lengkap AS ditangani_oleh
                       FROM complaints c
                       JOIN orders o ON o.id = c.order_id
                       JOIN game_accounts a ON a.id = o.account_id
                       LEFT JOIN users s ON s.id = c.handled_by
                       WHERE c.user_id = :uid
                       ORDER BY c.created_at DESC");
$stmt->execute([':uid' => $userId]);
$complaints = $stmt->fetchAll();

$pageTitle = 'Komplain';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Komplain Akun</h3>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h5>Kirim komplain</h5>
                <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
                <?php if (!$eligible): ?>
                    <div class="alert alert-info mb-0">Belum ada order yang dapat dikomplain. Komplain hanya untuk order lunas atau selesai dalam <?= COMPLAINT_WINDOW_DAYS ?> hari sejak pembayaran diverifikasi.</div>
                <?php else: ?>
                    <form method="post">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="order_id">Order</label>
                            <select class="form-select" name="order_id" id="order_id" required>
                                <?php foreach ($eligible as $o): ?>
                                    <option value="<?= (int) $o['id'] ?>" <?= $old['order_id'] === (int) $o['id'] ? 'selected' : '' ?>>
                                        <?= e($o['kode_order']) ?> &middot; <?= e($o['kode_akun']) ?> &middot; <?= e($o['judul_listing']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="judul_keluhan">Judul</label>
                            <input class="form-control" type="text" name="judul_keluhan" id="judul_keluhan" maxlength="150" value="<?= e($old['judul']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="deskripsi">Deskripsi masalah</label>
                            <textarea class="form-control" name="deskripsi" id="deskripsi" rows="4" required><?= e($old['deskripsi']) ?></textarea>
                        </div>
                        <button class="btn btn-warning" type="submit">Kirim komplain</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <h5>Status komplain saya</h5>
        <?php if (!$complaints): ?><div class="alert alert-secondary">Belum ada komplain.</div><?php endif; ?>
        <?php foreach ($complaints as $c): ?>
            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <strong><?= e($c['judul_keluhan']) ?></strong><?= status_badge($c['status_keluhan']) ?>
                    </div>
                    <div class="small text-muted"><?= e($c['kode_order']) ?> &middot; <?= e($c['kode_akun']) ?> &middot; <?= e(format_tanggal($c['created_at'])) ?></div>
                    <p class="mt-2 mb-2"><?= e($c['deskripsi']) ?></p>
                    <?php if ($c['tanggapan']): ?>
                        <div class="alert alert-light border mb-0 py-2"><strong>Tanggapan staff<?= $c['ditangani_oleh'] ? ' (' . e($c['ditangani_oleh']) . ')' : '' ?>:</strong> <?= e($c['tanggapan']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
