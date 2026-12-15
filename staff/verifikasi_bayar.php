<?php
require_once __DIR__ . '/../auth/middleware.php';
require_role('staff');
expire_orders($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $paymentId = (int) ($_POST['payment_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $staffId = current_user_id();

    try {
        $pdo->beginTransaction();
        $lock = $pdo->prepare('SELECT id, order_id, status_bayar FROM payments WHERE id = :id FOR UPDATE');
        $lock->execute([':id' => $paymentId]);
        $pay = $lock->fetch();

        if (!$pay || $pay['status_bayar'] !== 'menunggu_verifikasi') {
            $pdo->rollBack();
            flash_set('warning', 'Pembayaran tidak ditemukan atau sudah diproses.');
        } else {
            $ord = $pdo->prepare('SELECT id, account_id, status_order FROM orders WHERE id = :id FOR UPDATE');
            $ord->execute([':id' => $pay['order_id']]);
            $order = $ord->fetch();

            if ($action === 'setujui') {
                if (!$order || $order['status_order'] !== 'pending') {
                    $pdo->rollBack();
                    flash_set('danger', 'Order sudah tidak berstatus pending, pembayaran tidak dapat disetujui.');
                } else {
                    $pdo->prepare("UPDATE payments SET status_bayar = 'lunas', verified_by = :sid, verified_at = NOW(), catatan_verifikasi = 'Bukti sesuai'
                                   WHERE id = :id AND status_bayar = 'menunggu_verifikasi'")
                        ->execute([':sid' => $staffId, ':id' => $paymentId]);
                    $pdo->prepare("UPDATE orders SET status_order = 'lunas' WHERE id = :id")->execute([':id' => $order['id']]);
                    $pdo->prepare("UPDATE game_accounts SET status = 'terjual' WHERE id = :id")->execute([':id' => $order['account_id']]);
                    $pdo->commit();
                    flash_set('success', 'Pembayaran disetujui. Order lunas dan akun berstatus terjual.');
                }
            } elseif ($action === 'tolak') {
                $note = trim($_POST['catatan'] ?? '');
                if ($note === '') {
                    $pdo->rollBack();
                    flash_set('danger', 'Catatan penolakan wajib diisi.');
                } else {
                    $pdo->prepare("UPDATE payments SET status_bayar = 'ditolak', catatan_verifikasi = :note, verified_by = :sid, verified_at = NOW()
                                   WHERE id = :id AND status_bayar = 'menunggu_verifikasi'")
                        ->execute([':note' => $note, ':sid' => $staffId, ':id' => $paymentId]);
                    $pdo->commit();
                    flash_set('success', 'Pembayaran ditolak. Customer dapat mengunggah ulang bukti.');
                }
            } else {
                $pdo->rollBack();
                flash_set('danger', 'Aksi tidak dikenal.');
            }
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash_set('danger', 'Terjadi kesalahan saat memproses pembayaran.');
    }
    redirect(BASE_URL . '/staff/verifikasi_bayar.php');
}

$queue = $pdo->query("SELECT p.id, p.tanggal_bayar, p.metode, p.nominal, p.bukti_transfer,
                             o.kode_order, u.nama_lengkap, a.kode_akun, a.judul_listing
                      FROM payments p
                      JOIN orders o ON o.id = p.order_id
                      JOIN users u ON u.id = o.user_id
                      JOIN game_accounts a ON a.id = o.account_id
                      WHERE p.status_bayar = 'menunggu_verifikasi'
                      ORDER BY p.tanggal_bayar ASC")->fetchAll();

$recent = $pdo->query("SELECT p.id, p.verified_at, p.nominal, o.kode_order, u.nama_lengkap
                       FROM payments p
                       JOIN orders o ON o.id = p.order_id
                       JOIN users u ON u.id = o.user_id
                       WHERE p.status_bayar = 'lunas'
                       ORDER BY p.verified_at DESC LIMIT 10")->fetchAll();

$pageTitle = 'Verifikasi Pembayaran';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Verifikasi Pembayaran</h3>
<?php if (!$queue): ?><div class="alert alert-info">Tidak ada pembayaran yang menunggu verifikasi.</div><?php endif; ?>

<?php foreach ($queue as $q): ?>
    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4 text-center">
                    <?php if ($q['bukti_transfer']): ?>
                        <a href="<?= e(upload_url('bukti', $q['bukti_transfer'])) ?>" target="_blank" rel="noopener">
                            <img class="img-fluid proof-img border rounded" src="<?= e(upload_url('bukti', $q['bukti_transfer'])) ?>" alt="Bukti transfer">
                        </a>
                    <?php else: ?><span class="text-muted">Tanpa bukti</span><?php endif; ?>
                </div>
                <div class="col-md-8">
                    <h5 class="mb-1"><?= e($q['kode_order']) ?> &middot; <?= e($q['kode_akun']) ?></h5>
                    <div class="text-muted"><?= e($q['judul_listing']) ?></div>
                    <dl class="row mt-2 mb-3">
                        <dt class="col-sm-3">Pembeli</dt><dd class="col-sm-9"><?= e($q['nama_lengkap']) ?></dd>
                        <dt class="col-sm-3">Nominal</dt><dd class="col-sm-9"><?= e(rupiah($q['nominal'])) ?> (<?= e(str_replace('_', ' ', $q['metode'])) ?>)</dd>
                        <dt class="col-sm-3">Diunggah</dt><dd class="col-sm-9"><?= e(format_tanggal($q['tanggal_bayar'])) ?></dd>
                    </dl>
                    <div class="d-flex flex-wrap gap-2">
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="payment_id" value="<?= (int) $q['id'] ?>">
                            <input type="hidden" name="action" value="setujui">
                            <button class="btn btn-success" type="submit">Setujui</button>
                        </form>
                        <form method="post" class="d-flex gap-2 flex-grow-1">
                            <?= csrf_field() ?>
                            <input type="hidden" name="payment_id" value="<?= (int) $q['id'] ?>">
                            <input type="hidden" name="action" value="tolak">
                            <input type="text" name="catatan" class="form-control" placeholder="Alasan penolakan" required>
                            <button class="btn btn-outline-danger" type="submit">Tolak</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<div class="card shadow-sm mt-4">
    <div class="card-header">Pembayaran lunas terbaru</div>
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Diverifikasi</th><th>Order</th><th>Pembeli</th><th>Nominal</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($recent as $r): ?>
                <tr>
                    <td><?= e(format_tanggal($r['verified_at'])) ?></td>
                    <td><?= e($r['kode_order']) ?></td>
                    <td><?= e($r['nama_lengkap']) ?></td>
                    <td><?= e(rupiah($r['nominal'])) ?></td>
                    <td><a class="btn btn-sm btn-outline-dark" href="kuitansi.php?payment_id=<?= (int) $r['id'] ?>" target="_blank">Kuitansi</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$recent): ?><tr><td colspan="5" class="text-center text-muted">Belum ada data.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
