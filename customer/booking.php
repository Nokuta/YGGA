<?php
require_once __DIR__ . '/../auth/middleware.php';
require_role('customer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/index.php');
}
csrf_verify();
expire_orders($pdo);

$accountId = (int) ($_POST['account_id'] ?? 0);
$userId = current_user_id();

try {
    $pdo->beginTransaction();

    $lock = $pdo->prepare('SELECT id, harga, status FROM game_accounts WHERE id = :id FOR UPDATE');
    $lock->execute([':id' => $accountId]);
    $account = $lock->fetch();

    if (!$account || $account['status'] !== 'tersedia') {
        $pdo->rollBack();
        flash_set('danger', 'Pesanan ditolak: akun sudah tidak tersedia.');
        redirect(BASE_URL . '/index.php');
    }

    $prefix = 'ORD-' . date('Ymd') . '-';
    $orderId = 0;
    for ($try = 0; $try < 5 && !$orderId; $try++) {
        $code = next_code($pdo, 'orders', 'kode_order', $prefix);
        try {
            $insert = $pdo->prepare("INSERT INTO orders (kode_order, user_id, account_id, harga_saat_beli, tanggal_order, batas_bayar, status_order)
                                     VALUES (:kode, :uid, :aid, :harga, NOW(), DATE_ADD(NOW(), INTERVAL :jam HOUR), 'pending')");
            $insert->bindValue(':kode', $code);
            $insert->bindValue(':uid', $userId, PDO::PARAM_INT);
            $insert->bindValue(':aid', $accountId, PDO::PARAM_INT);
            $insert->bindValue(':harga', $account['harga']);
            $insert->bindValue(':jam', ORDER_PAYMENT_HOURS, PDO::PARAM_INT);
            $insert->execute();
            $orderId = (int) $pdo->lastInsertId();
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
        }
    }
    if (!$orderId) {
        throw new RuntimeException('Kode order gagal dibuat.');
    }

    $pdo->prepare("UPDATE game_accounts SET status = 'dipesan' WHERE id = :id")->execute([':id' => $accountId]);
    $pdo->commit();

    flash_set('success', 'Order berhasil dibuat. Selesaikan pembayaran dalam ' . ORDER_PAYMENT_HOURS . ' jam.');
    redirect(BASE_URL . '/customer/pembayaran.php?order_id=' . $orderId);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('danger', 'Order gagal dibuat. Silakan coba lagi.');
    redirect(BASE_URL . '/index.php');
}
