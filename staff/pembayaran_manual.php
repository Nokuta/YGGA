<?php
require_once __DIR__ . '/../auth/middleware.php';
require_role('staff');
expire_orders($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $metode = $_POST['metode'] ?? '';
    $nominal = (float) str_replace(['.', ','], ['', '.'], trim($_POST['nominal'] ?? '0'));

    try {
        $pdo->beginTransaction();
        $sel = $pdo->prepare("SELECT o.id, o.account_id, o.harga_saat_beli, o.status_order, o.batas_bayar
                              FROM orders o WHERE o.id = :id FOR UPDATE");
        $sel->execute([':id' => $orderId]);
        $order = $sel->fetch();

        $waiting = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE order_id = :id AND status_bayar = 'menunggu_verifikasi'");
        $waiting->execute([':id' => $orderId]);

        if (!$order || $order['status_order'] !== 'pending') {
            $pdo->rollBack();
            flash_set('danger', 'Order tidak ditemukan atau tidak berstatus pending.');
        } elseif ((int) $waiting->fetchColumn() > 0) {
            $pdo->rollBack();
            flash_set('warning', 'Order ini memiliki bukti yang menunggu verifikasi. Proses melalui halaman verifikasi.');
        } elseif (!in_array($metode, ['transfer_bank', 'qris', 'ewallet'], true)) {
            $pdo->rollBack();
            flash_set('danger', 'Metode pembayaran tidak valid.');
        } elseif (abs($nominal - (float) $order['harga_saat_beli']) > 0.001) {
            $pdo->rollBack();
            flash_set('danger', 'Nominal harus sama dengan total order (' . rupiah($order['harga_saat_beli']) . ').');
        } else {
            $ins = $pdo->prepare("INSERT INTO payments (order_id, tanggal_bayar, metode, nominal, bukti_transfer, status_bayar, catatan_verifikasi, verified_by, verified_at)
                                  VALUES (:oid, NOW(), :metode, :nominal, NULL, 'lunas', 'Pembayaran manual dicatat staff', :sid, NOW())");
            $ins->execute([':oid' => $orderId, ':metode' => $metode, ':nominal' => $order['harga_saat_beli'], ':sid' => current_user_id()]);
            $paymentId = (int) $pdo->lastInsertId();
            $pdo->prepare("UPDATE orders SET status_order = 'lunas' WHERE id = :id")->execute([':id' => $orderId]);
            $pdo->prepare("UPDATE game_accounts SET status = 'terjual' WHERE id = :id")->execute([':id' => $order['account_id']]);
            $pdo->commit();
            flash_set('success', 'Pembayaran manual dicatat. Order lunas dan akun terjual.');
            redirect(BASE_URL . '/staff/kuitansi.php?payment_id=' . $paymentId);
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash_set('danger', 'Pembayaran manual gagal dicatat.');
    }
    redirect(BASE_URL . '/staff/pembayaran_manual.php');
}

$orders = $pdo->query("SELECT o.id, o.kode_order, o.harga_saat_beli, o.batas_bayar, u.nama_lengkap, a.kode_akun, a.judul_listing
                       FROM orders o
                       JOIN users u ON u.id = o.user_id
                       JOIN game_accounts a ON a.id = o.account_id
                       WHERE o.status_order = 'pending'
                         AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.order_id = o.id AND p.status_bayar = 'menunggu_verifikasi')
                       ORDER BY o.batas_bayar ASC")->fetchAll();

$pageTitle = 'Pembayaran Manual';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Pembayaran Manual</h3>
<div class="card shadow-sm">
    <div class="card-body">
        <?php if (!$orders): ?>
            <div class="alert alert-info mb-0">Tidak ada order pending yang dapat dibayar manual.</div>
        <?php else: ?>
            <form method="post" class="row g-3">
                <?= csrf_field() ?>
                <div class="col-md-6">
                    <label class="form-label" for="order_id">Order pending</label>
                    <select class="form-select" name="order_id" id="order_id" required>
                        <?php foreach ($orders as $o): ?>
                            <option value="<?= (int) $o['id'] ?>" data-harga="<?= e((int) $o['harga_saat_beli']) ?>">
                                <?= e($o['kode_order']) ?> &middot; <?= e($o['nama_lengkap']) ?> &middot; <?= e($o['kode_akun']) ?> (<?= e(rupiah($o['harga_saat_beli'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="metode">Metode</label>
                    <select class="form-select" name="metode" id="metode" required>
                        <option value="transfer_bank">Transfer bank</option>
                        <option value="qris">QRIS</option>
                        <option value="ewallet">E-wallet</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="nominal">Nominal (Rp)</label>
                    <input class="form-control" type="number" min="1" step="1" name="nominal" id="nominal" required>
                </div>
                <div class="col-12"><button class="btn btn-success" type="submit">Catat pembayaran dan buat kuitansi</button></div>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php
$extraScript = <<<'JS'
var sel = document.getElementById('order_id'), nom = document.getElementById('nominal');
if (sel && nom) {
    var fill = function () { nom.value = sel.options[sel.selectedIndex].getAttribute('data-harga'); };
    sel.addEventListener('change', fill);
    fill();
}
JS;
require __DIR__ . '/../includes/footer.php';
