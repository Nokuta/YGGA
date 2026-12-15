<?php
require_once __DIR__ . '/../auth/middleware.php';
require_role('owner');
expire_orders($pdo);

$stock = $pdo->query("SELECT status, COUNT(*) AS jumlah FROM game_accounts GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$totalAccounts = array_sum($stock);

$revenueTotal = (float) $pdo->query("SELECT COALESCE(SUM(p.nominal), 0) FROM payments p
                                     JOIN orders o ON o.id = p.order_id
                                     WHERE p.status_bayar = 'lunas' AND o.status_order IN ('lunas','selesai')")->fetchColumn();
$revenueMonth = (float) $pdo->query("SELECT COALESCE(SUM(p.nominal), 0) FROM payments p
                                     JOIN orders o ON o.id = p.order_id
                                     WHERE p.status_bayar = 'lunas' AND o.status_order IN ('lunas','selesai')
                                       AND DATE_FORMAT(p.verified_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')")->fetchColumn();
$unpaid = $pdo->query("SELECT COUNT(*) AS jumlah, COALESCE(SUM(harga_saat_beli), 0) AS nilai FROM orders WHERE status_order = 'pending'")->fetch();

$monthly = $pdo->query("SELECT DATE_FORMAT(p.verified_at, '%Y-%m') AS bulan, COUNT(*) AS jumlah_transaksi, SUM(p.nominal) AS total_pendapatan
                        FROM payments p
                        JOIN orders o ON o.id = p.order_id
                        WHERE p.status_bayar = 'lunas' AND o.status_order IN ('lunas','selesai')
                        GROUP BY DATE_FORMAT(p.verified_at, '%Y-%m')
                        ORDER BY bulan DESC LIMIT 6")->fetchAll();

$pageTitle = 'Dashboard Owner';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Dashboard Owner</h3>
<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card stat-card shadow-sm"><div class="card-body"><div class="text-muted">Pendapatan bulan ini</div><div class="h3"><?= e(rupiah($revenueMonth)) ?></div></div></div></div>
    <div class="col-md-3"><div class="card stat-card shadow-sm"><div class="card-body"><div class="text-muted">Total pendapatan</div><div class="h3"><?= e(rupiah($revenueTotal)) ?></div></div></div></div>
    <div class="col-md-3"><div class="card stat-card shadow-sm"><div class="card-body"><div class="text-muted">Akun terjual</div><div class="display-6"><?= (int) ($stock['terjual'] ?? 0) ?></div><div class="small text-muted">dari <?= (int) $totalAccounts ?> akun</div></div></div></div>
    <div class="col-md-3"><div class="card stat-card shadow-sm"><div class="card-body"><div class="text-muted">Order belum dibayar</div><div class="display-6"><?= (int) $unpaid['jumlah'] ?></div><div class="small text-muted"><?= e(rupiah($unpaid['nilai'])) ?></div></div></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header">Stok akun per status</div>
            <ul class="list-group list-group-flush">
                <?php foreach (['tersedia', 'dipesan', 'terjual', 'ditangguhkan'] as $st): ?>
                    <li class="list-group-item d-flex justify-content-between"><span><?= status_badge($st) ?></span><strong><?= (int) ($stock[$st] ?? 0) ?></strong></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between"><span>Pendapatan per bulan</span><a href="laporan.php" class="btn btn-sm btn-dark">Laporan lengkap</a></div>
            <table class="table mb-0">
                <thead><tr><th>Bulan</th><th>Transaksi</th><th class="text-end">Pendapatan</th></tr></thead>
                <tbody>
                <?php foreach ($monthly as $m): ?>
                    <tr><td><?= e($m['bulan']) ?></td><td><?= (int) $m['jumlah_transaksi'] ?></td><td class="text-end"><?= e(rupiah($m['total_pendapatan'])) ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$monthly): ?><tr><td colspan="3" class="text-center text-muted">Belum ada pendapatan.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
