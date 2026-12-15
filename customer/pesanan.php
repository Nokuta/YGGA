<?php
require_once __DIR__ . '/../auth/middleware.php';
require_role('customer');

expire_orders($pdo);
$userId = current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'selesai') {
        $stmt = $pdo->prepare("UPDATE orders SET status_order = 'selesai'
                               WHERE id = :id AND user_id = :uid AND status_order = 'lunas'");
        $stmt->execute([':id' => $orderId, ':uid' => $userId]);
        flash_set($stmt->rowCount() ? 'success' : 'danger', $stmt->rowCount() ? 'Pesanan dikonfirmasi selesai.' : 'Pesanan tidak dapat dikonfirmasi.');
    } elseif ($action === 'batal') {
        $pdo->beginTransaction();
        $sel = $pdo->prepare("SELECT o.id, o.account_id FROM orders o
                              WHERE o.id = :id AND o.user_id = :uid AND o.status_order = 'pending'
                              AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.order_id = o.id AND p.status_bayar = 'menunggu_verifikasi')
                              FOR UPDATE");
        $sel->execute([':id' => $orderId, ':uid' => $userId]);
        $row = $sel->fetch();
        if ($row) {
            $pdo->prepare("UPDATE orders SET status_order = 'batal' WHERE id = :id")->execute([':id' => $row['id']]);
            $pdo->prepare("UPDATE game_accounts SET status = 'tersedia' WHERE id = :id AND status = 'dipesan'")->execute([':id' => $row['account_id']]);
            $pdo->commit();
            flash_set('success', 'Order dibatalkan dan akun dikembalikan ke katalog.');
        } else {
            $pdo->rollBack();
            flash_set('danger', 'Order tidak dapat dibatalkan.');
        }
    }
    redirect(BASE_URL . '/customer/pesanan.php');
}

$filterId = (int) ($_GET['id'] ?? 0);
$sql = "SELECT o.id, o.kode_order, o.harga_saat_beli, o.tanggal_order, o.batas_bayar, o.status_order,
               a.kode_akun, a.judul_listing, a.kredensial_enc, g.nama_game,
               (SELECT p.status_bayar FROM payments p WHERE p.order_id = o.id ORDER BY p.id DESC LIMIT 1) AS status_bayar,
               (SELECT p.catatan_verifikasi FROM payments p WHERE p.order_id = o.id ORDER BY p.id DESC LIMIT 1) AS catatan
        FROM orders o
        JOIN game_accounts a ON a.id = o.account_id
        JOIN games g ON g.id = a.game_id
        WHERE o.user_id = :uid";
$params = [':uid' => $userId];
if ($filterId > 0) {
    $sql .= ' AND o.id = :id';
    $params[':id'] = $filterId;
}
$sql .= ' ORDER BY o.tanggal_order DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$pageTitle = 'Pesanan Saya';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Pesanan Saya</h3>

<?php if (!$orders): ?>
    <div class="alert alert-info"><?= $filterId ? 'Pesanan tidak ditemukan.' : 'Anda belum memiliki pesanan.' ?>
        <a href="<?= BASE_URL ?>/index.php">Lihat katalog</a></div>
<?php endif; ?>

<?php foreach ($orders as $o): ?>
    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between flex-wrap">
                <div>
                    <h5 class="mb-0"><?= e($o['kode_order']) ?> <?= status_badge($o['status_order']) ?></h5>
                    <div class="text-muted small"><?= e($o['nama_game']) ?> &middot; <?= e($o['kode_akun']) ?> &middot; <?= e($o['judul_listing']) ?></div>
                </div>
                <div class="text-end">
                    <strong><?= e(rupiah($o['harga_saat_beli'])) ?></strong>
                    <div class="small text-muted"><?= e(format_tanggal($o['tanggal_order'])) ?></div>
                </div>
            </div>

            <?php if ($o['status_order'] === 'pending'): ?>
                <p class="small text-danger mt-2 mb-1">Batas bayar: <?= e(format_tanggal($o['batas_bayar'])) ?></p>
                <?php if ($o['status_bayar'] === 'menunggu_verifikasi'): ?>
                    <p class="mb-1"><?= status_badge('menunggu_verifikasi') ?> Bukti Anda sedang diperiksa staff.</p>
                <?php elseif ($o['status_bayar'] === 'ditolak'): ?>
                    <div class="alert alert-danger py-2 my-2">Pembayaran ditolak. Catatan: <?= e($o['catatan'] ?? '-') ?></div>
                <?php endif; ?>
                <div class="d-flex gap-2 mt-2">
                    <?php if ($o['status_bayar'] !== 'menunggu_verifikasi'): ?>
                        <a class="btn btn-sm btn-success" href="pembayaran.php?order_id=<?= (int) $o['id'] ?>">Bayar / unggah bukti</a>
                        <form method="post" onsubmit="return confirm('Batalkan order ini?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
                            <input type="hidden" name="action" value="batal">
                            <button class="btn btn-sm btn-outline-danger" type="submit">Batalkan</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php elseif (in_array($o['status_order'], ['lunas', 'selesai'], true)): ?>
                <?php $cred = decrypt_credentials($o['kredensial_enc']); ?>
                <div class="alert alert-success mt-3 mb-2">
                    <strong>Kredensial akun game</strong><br>
                    <?php if ($cred): ?>
                        Username: <code><?= e($cred['username']) ?></code><br>
                        Password: <code><?= e($cred['password']) ?></code>
                    <?php else: ?>
                        Kredensial tidak dapat dibaca. Hubungi staff.
                    <?php endif; ?>
                </div>
                <div class="d-flex gap-2">
                    <?php if ($o['status_order'] === 'lunas'): ?>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
                            <input type="hidden" name="action" value="selesai">
                            <button class="btn btn-sm btn-primary" type="submit">Konfirmasi pesanan selesai</button>
                        </form>
                    <?php endif; ?>
                    <a class="btn btn-sm btn-outline-secondary" href="komplain.php?order_id=<?= (int) $o['id'] ?>">Ajukan komplain</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
