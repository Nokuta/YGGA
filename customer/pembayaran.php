<?php
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../includes/upload.php';
require_role('customer');

expire_orders($pdo);
$userId = current_user_id();
$orderId = (int) ($_GET['order_id'] ?? $_POST['order_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $metode = $_POST['metode'] ?? '';
    $stmt = $pdo->prepare("SELECT o.*, a.kode_akun FROM orders o JOIN game_accounts a ON a.id = o.account_id
                           WHERE o.id = :id AND o.user_id = :uid");
    $stmt->execute([':id' => $orderId, ':uid' => $userId]);
    $order = $stmt->fetch();

    $waiting = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE order_id = :id AND status_bayar = 'menunggu_verifikasi'");
    $waiting->execute([':id' => $orderId]);

    if (!$order) {
        flash_set('danger', 'Pesanan tidak ditemukan.');
    } elseif ($order['status_order'] !== 'pending' || strtotime($order['batas_bayar']) < time()) {
        flash_set('danger', 'Order ini tidak dapat dibayar lagi (sudah lunas, dibatalkan, atau melewati batas bayar).');
    } elseif ((int) $waiting->fetchColumn() > 0) {
        flash_set('warning', 'Bukti pembayaran Anda sedang menunggu verifikasi staff.');
    } elseif (!in_array($metode, ['transfer_bank', 'qris', 'ewallet'], true)) {
        flash_set('danger', 'Metode pembayaran tidak valid.');
    } else {
        $up = handle_image_upload($_FILES['bukti'] ?? [], 'bukti');
        if (!$up['ok']) {
            flash_set('danger', $up['error']);
        } else {
            $ins = $pdo->prepare("INSERT INTO payments (order_id, tanggal_bayar, metode, nominal, bukti_transfer, status_bayar)
                                  VALUES (:oid, NOW(), :metode, :nominal, :bukti, 'menunggu_verifikasi')");
            $ins->execute([
                ':oid' => $orderId, ':metode' => $metode,
                ':nominal' => $order['harga_saat_beli'], ':bukti' => $up['file'],
            ]);
            flash_set('success', 'Bukti pembayaran berhasil diunggah dan menunggu verifikasi staff.');
            redirect(BASE_URL . '/customer/pesanan.php');
        }
    }
    redirect(BASE_URL . '/customer/pembayaran.php?order_id=' . $orderId);
}

$list = $pdo->prepare("SELECT o.id, o.kode_order, o.harga_saat_beli, o.batas_bayar, a.kode_akun, a.judul_listing,
                              (SELECT COUNT(*) FROM payments p WHERE p.order_id = o.id AND p.status_bayar = 'menunggu_verifikasi') AS menunggu
                       FROM orders o JOIN game_accounts a ON a.id = o.account_id
                       WHERE o.user_id = :uid AND o.status_order = 'pending'
                       ORDER BY o.batas_bayar ASC");
$list->execute([':uid' => $userId]);
$pending = $list->fetchAll();

$selected = null;
$lastRejected = null;
if ($orderId > 0) {
    foreach ($pending as $p) {
        if ((int) $p['id'] === $orderId) {
            $selected = $p;
        }
    }
    if ($selected) {
        $rej = $pdo->prepare("SELECT catatan_verifikasi, tanggal_bayar FROM payments
                              WHERE order_id = :id AND status_bayar = 'ditolak' ORDER BY id DESC LIMIT 1");
        $rej->execute([':id' => $orderId]);
        $lastRejected = $rej->fetch();
    }
}

$pageTitle = 'Pembayaran';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Pembayaran</h3>

<?php if (!$pending): ?>
    <div class="alert alert-info">Tidak ada order yang menunggu pembayaran. <a href="<?= BASE_URL ?>/index.php">Lihat katalog</a></div>
<?php endif; ?>

<?php if ($selected): ?>
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h5><?= e($selected['kode_order']) ?> &middot; <?= e($selected['judul_listing']) ?></h5>
            <p class="mb-1">Total bayar: <strong><?= e(rupiah($selected['harga_saat_beli'])) ?></strong></p>
            <p class="text-danger">Batas bayar: <?= e(format_tanggal($selected['batas_bayar'])) ?></p>
            <p class="small text-muted">Transfer ke rekening BCA 123-456-7890 a.n. YGGA, atau QRIS / e-wallet 0812-0000-0001, lalu unggah buktinya di bawah.</p>

            <?php if ($lastRejected): ?>
                <div class="alert alert-danger">Bukti sebelumnya ditolak. Catatan staff: <?= e($lastRejected['catatan_verifikasi'] ?? '-') ?>. Silakan unggah ulang.</div>
            <?php endif; ?>

            <?php if ((int) $selected['menunggu'] > 0): ?>
                <div class="alert alert-warning mb-0">Bukti pembayaran Anda sedang menunggu verifikasi staff.</div>
            <?php else: ?>
                <form method="post" enctype="multipart/form-data" id="formBayar">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_id" value="<?= (int) $selected['id'] ?>">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="metode">Metode pembayaran</label>
                            <select name="metode" id="metode" class="form-select" required>
                                <option value="transfer_bank">Transfer bank</option>
                                <option value="qris">QRIS</option>
                                <option value="ewallet">E-wallet</option>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label" for="bukti">Bukti transfer (JPG, PNG, WEBP, maks. 2 MB)</label>
                            <input type="file" name="bukti" id="bukti" class="form-control" accept=".jpg,.jpeg,.png,.webp" required>
                        </div>
                    </div>
                    <button class="btn btn-success mt-3" type="submit">Unggah bukti</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($pending): ?>
    <div class="card shadow-sm">
        <div class="card-header">Order menunggu pembayaran</div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead><tr><th>Order</th><th>Akun</th><th>Total</th><th>Batas bayar</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($pending as $p): ?>
                    <tr>
                        <td><?= e($p['kode_order']) ?></td>
                        <td><?= e($p['kode_akun']) ?> &middot; <?= e($p['judul_listing']) ?></td>
                        <td><?= e(rupiah($p['harga_saat_beli'])) ?></td>
                        <td><?= e(format_tanggal($p['batas_bayar'])) ?></td>
                        <td><?= (int) $p['menunggu'] > 0 ? status_badge('menunggu_verifikasi') : status_badge('pending') ?></td>
                        <td><a class="btn btn-sm btn-outline-dark" href="?order_id=<?= (int) $p['id'] ?>">Bayar</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
