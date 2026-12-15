<?php
require_once __DIR__ . '/../auth/middleware.php';
require_role('staff');
expire_orders($pdo);

$waiting = (int) $pdo->query("SELECT COUNT(*) FROM payments WHERE status_bayar = 'menunggu_verifikasi'")->fetchColumn();
$openComplaints = (int) $pdo->query("SELECT COUNT(*) FROM complaints WHERE status_keluhan <> 'selesai'")->fetchColumn();
$stock = $pdo->query("SELECT status, COUNT(*) AS jumlah FROM game_accounts GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

$queue = $pdo->query("SELECT p.id, p.tanggal_bayar, p.nominal, o.kode_order, u.nama_lengkap, a.kode_akun
                      FROM payments p
                      JOIN orders o ON o.id = p.order_id
                      JOIN users u ON u.id = o.user_id
                      JOIN game_accounts a ON a.id = o.account_id
                      WHERE p.status_bayar = 'menunggu_verifikasi'
                      ORDER BY p.tanggal_bayar ASC LIMIT 5")->fetchAll();

$pageTitle = 'Dashboard Staff';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Dashboard Staff</h3>
<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card stat-card shadow-sm"><div class="card-body"><div class="text-muted">Menunggu verifikasi</div><div class="display-6"><?= $waiting ?></div></div></div></div>
    <div class="col-md-3"><div class="card stat-card shadow-sm"><div class="card-body"><div class="text-muted">Komplain terbuka</div><div class="display-6"><?= $openComplaints ?></div></div></div></div>
    <div class="col-md-3"><div class="card stat-card shadow-sm"><div class="card-body"><div class="text-muted">Akun tersedia</div><div class="display-6"><?= (int) ($stock['tersedia'] ?? 0) ?></div></div></div></div>
    <div class="col-md-3"><div class="card stat-card shadow-sm"><div class="card-body"><div class="text-muted">Akun dipesan</div><div class="display-6"><?= (int) ($stock['dipesan'] ?? 0) ?></div></div></div></div>
</div>

<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between">
        <span>Antrian verifikasi terlama</span>
        <a href="verifikasi_bayar.php" class="btn btn-sm btn-dark">Buka antrian</a>
    </div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>Waktu</th><th>Order</th><th>Pembeli</th><th>Akun</th><th>Nominal</th></tr></thead>
            <tbody>
            <?php foreach ($queue as $q): ?>
                <tr>
                    <td><?= e(format_tanggal($q['tanggal_bayar'])) ?></td>
                    <td><?= e($q['kode_order']) ?></td>
                    <td><?= e($q['nama_lengkap']) ?></td>
                    <td><?= e($q['kode_akun']) ?></td>
                    <td><?= e(rupiah($q['nominal'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$queue): ?><tr><td colspan="5" class="text-center text-muted">Antrian kosong.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
