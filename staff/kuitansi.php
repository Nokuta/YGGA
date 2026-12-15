<?php
require_once __DIR__ . '/../auth/middleware.php';
require_role('staff');

$paymentId = (int) ($_GET['payment_id'] ?? 0);
$stmt = $pdo->prepare("SELECT p.id, p.tanggal_bayar, p.metode, p.nominal, p.verified_at,
                              o.kode_order, u.nama_lengkap AS pembeli, u.no_hp,
                              a.kode_akun, a.judul_listing, g.nama_game, s.nama_lengkap AS petugas
                       FROM payments p
                       JOIN orders o ON o.id = p.order_id
                       JOIN users u ON u.id = o.user_id
                       JOIN game_accounts a ON a.id = o.account_id
                       JOIN games g ON g.id = a.game_id
                       LEFT JOIN users s ON s.id = p.verified_by
                       WHERE p.id = :id AND p.status_bayar = 'lunas'");
$stmt->execute([':id' => $paymentId]);
$k = $stmt->fetch();

$pageTitle = 'Kuitansi';
require __DIR__ . '/../includes/header.php';

if (!$k) {
    echo '<div class="alert alert-warning">Kuitansi tidak ditemukan atau pembayaran belum lunas.</div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}
?>
<div class="card shadow-sm mx-auto" style="max-width: 640px;">
    <div class="card-body p-4">
        <div class="text-center border-bottom pb-3 mb-3">
            <h4 class="mb-0">YGGA</h4>
            <div class="small text-muted">Yang Gamer Gamer Aja &middot; Jual beli akun game</div>
            <h5 class="mt-3 mb-0">KUITANSI PEMBAYARAN</h5>
            <div class="small">No. KWT-<?= str_pad((string) $k['id'], 6, '0', STR_PAD_LEFT) ?></div>
        </div>
        <dl class="row mb-0">
            <dt class="col-sm-4">Kode order</dt><dd class="col-sm-8"><?= e($k['kode_order']) ?></dd>
            <dt class="col-sm-4">Diterima dari</dt><dd class="col-sm-8"><?= e($k['pembeli']) ?> (<?= e($k['no_hp']) ?>)</dd>
            <dt class="col-sm-4">Untuk pembelian</dt><dd class="col-sm-8"><?= e($k['kode_akun']) ?> &middot; <?= e($k['nama_game']) ?><br><?= e($k['judul_listing']) ?></dd>
            <dt class="col-sm-4">Metode</dt><dd class="col-sm-8"><?= e(str_replace('_', ' ', $k['metode'])) ?></dd>
            <dt class="col-sm-4">Tanggal bayar</dt><dd class="col-sm-8"><?= e(format_tanggal($k['tanggal_bayar'])) ?></dd>
            <dt class="col-sm-4">Jumlah</dt><dd class="col-sm-8 fs-4 fw-bold"><?= e(rupiah($k['nominal'])) ?></dd>
            <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><?= status_badge('lunas') ?></dd>
            <dt class="col-sm-4">Petugas</dt><dd class="col-sm-8"><?= e($k['petugas'] ?? '-') ?></dd>
        </dl>
    </div>
</div>
<div class="text-center mt-3 no-print">
    <button class="btn btn-dark" onclick="window.print()">Cetak kuitansi</button>
    <a class="btn btn-outline-secondary" href="verifikasi_bayar.php">Kembali</a>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
