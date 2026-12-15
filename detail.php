<?php
require_once __DIR__ . '/auth/middleware.php';

expire_orders($pdo);

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT a.*, g.nama_game, g.platform, g.genre
                       FROM game_accounts a JOIN games g ON g.id = a.game_id
                       WHERE a.id = :id');
$stmt->execute([':id' => $id]);
$a = $stmt->fetch();

$pageTitle = $a ? $a['judul_listing'] : 'Akun tidak ditemukan';
require __DIR__ . '/includes/header.php';

if (!$a) {
    http_response_code(404);
    echo '<div class="alert alert-warning">Akun tidak ditemukan. <a href="index.php">Kembali ke katalog</a></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
?>
<a href="index.php" class="btn btn-link px-0">&laquo; Kembali ke katalog</a>
<div class="card shadow-sm">
    <div class="row g-0">
        <div class="col-md-5">
            <img src="<?= e(upload_url('akun', $a['foto'])) ?>" class="img-fluid rounded-start w-100" alt="<?= e($a['judul_listing']) ?>">
        </div>
        <div class="col-md-7">
            <div class="card-body p-4">
                <div class="text-muted small"><?= e($a['kode_akun']) ?> &middot; <?= e($a['nama_game']) ?> &middot; <?= e($a['platform']) ?></div>
                <h3 class="mt-1"><?= e($a['judul_listing']) ?></h3>
                <p><span class="badge text-bg-dark"><?= e($a['level_rank'] ?? '-') ?></span> <?= status_badge($a['status']) ?></p>
                <h4 class="text-success"><?= e(rupiah($a['harga'])) ?></h4>
                <h6 class="mt-4">Deskripsi isi akun</h6>
                <p style="white-space: pre-line;"><?= e($a['deskripsi'] ?? '-') ?></p>

                <?php if ($a['status'] === 'tersedia'): ?>
                    <?php if (!is_logged_in()): ?>
                        <a href="auth/login.php" class="btn btn-warning">Login untuk membeli</a>
                    <?php elseif (current_role() === 'customer'): ?>
                        <form method="post" action="customer/booking.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="account_id" value="<?= (int) $a['id'] ?>">
                            <button class="btn btn-warning btn-lg" type="submit">Beli</button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-secondary mb-0">Hanya akun customer yang dapat membeli.</div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="alert alert-secondary mb-0">Akun ini sedang tidak tersedia.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
