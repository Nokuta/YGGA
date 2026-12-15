<?php
require_once __DIR__ . '/../auth/middleware.php';
require_role('owner');
expire_orders($pdo);

$bulan = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
    $bulan = date('Y-m');
}

$recap = $pdo->query("SELECT DATE_FORMAT(p.verified_at, '%Y-%m') AS bulan, COUNT(*) AS jumlah_transaksi, SUM(p.nominal) AS total_pendapatan
                      FROM payments p
                      JOIN orders o ON o.id = p.order_id
                      WHERE p.status_bayar = 'lunas' AND o.status_order IN ('lunas','selesai')
                      GROUP BY DATE_FORMAT(p.verified_at, '%Y-%m')
                      ORDER BY bulan DESC")->fetchAll();

$sum = $pdo->prepare("SELECT COUNT(*) AS jumlah, COALESCE(SUM(p.nominal), 0) AS total
                      FROM payments p JOIN orders o ON o.id = p.order_id
                      WHERE p.status_bayar = 'lunas' AND o.status_order IN ('lunas','selesai')
                        AND DATE_FORMAT(p.verified_at, '%Y-%m') = :b");
$sum->execute([':b' => $bulan]);
$summary = $sum->fetch();

$detail = $pdo->prepare("SELECT p.verified_at, p.nominal, p.metode, o.kode_order, u.nama_lengkap, a.kode_akun, g.nama_game, s.nama_lengkap AS petugas
                         FROM payments p
                         JOIN orders o ON o.id = p.order_id
                         JOIN users u ON u.id = o.user_id
                         JOIN game_accounts a ON a.id = o.account_id
                         JOIN games g ON g.id = a.game_id
                         LEFT JOIN users s ON s.id = p.verified_by
                         WHERE p.status_bayar = 'lunas' AND o.status_order IN ('lunas','selesai')
                           AND DATE_FORMAT(p.verified_at, '%Y-%m') = :b
                         ORDER BY p.verified_at DESC");
$detail->execute([':b' => $bulan]);
$rows = $detail->fetchAll();

$stock = $pdo->query("SELECT status, COUNT(*) AS jumlah FROM game_accounts GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$unpaid = $pdo->query("SELECT o.kode_order, o.harga_saat_beli, o.batas_bayar, u.nama_lengkap, a.kode_akun
                       FROM orders o
                       JOIN users u ON u.id = o.user_id
                       JOIN game_accounts a ON a.id = o.account_id
                       WHERE o.status_order = 'pending'
                       ORDER BY o.batas_bayar ASC")->fetchAll();

$pageTitle = 'Laporan';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
    <h3 class="mb-0">Laporan Bisnis</h3>
    <form method="get" class="d-flex gap-2">
        <input type="month" name="bulan" class="form-control" value="<?= e($bulan) ?>">
        <button class="btn btn-dark" type="submit">Tampilkan</button>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted">Pendapatan <?= e($bulan) ?></div><div class="h4"><?= e(rupiah($summary['total'])) ?></div></div></div></div>
    <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted">Akun terjual <?= e($bulan) ?></div><div class="display-6"><?= (int) $summary['jumlah'] ?></div></div></div></div>
    <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted">Stok tersedia</div><div class="display-6"><?= (int) ($stock['tersedia'] ?? 0) ?></div></div></div></div>
    <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted">Order belum dibayar</div><div class="display-6"><?= count($unpaid) ?></div></div></div></div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header">Transaksi lunas bulan <?= e($bulan) ?></div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>Diverifikasi</th><th>Order</th><th>Pembeli</th><th>Akun</th><th>Metode</th><th>Petugas</th><th class="text-end">Nominal</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e(format_tanggal($r['verified_at'])) ?></td>
                    <td><?= e($r['kode_order']) ?></td>
                    <td><?= e($r['nama_lengkap']) ?></td>
                    <td><?= e($r['kode_akun']) ?> &middot; <?= e($r['nama_game']) ?></td>
                    <td><?= e(str_replace('_', ' ', $r['metode'])) ?></td>
                    <td><?= e($r['petugas'] ?? '-') ?></td>
                    <td class="text-end"><?= e(rupiah($r['nominal'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted">Tidak ada transaksi pada bulan ini.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header">Rekap pendapatan bulanan</div>
            <table class="table mb-0">
                <thead><tr><th>Bulan</th><th>Transaksi</th><th class="text-end">Pendapatan</th></tr></thead>
                <tbody>
                <?php foreach ($recap as $m): ?>
                    <tr><td><a href="?bulan=<?= e($m['bulan']) ?>"><?= e($m['bulan']) ?></a></td><td><?= (int) $m['jumlah_transaksi'] ?></td><td class="text-end"><?= e(rupiah($m['total_pendapatan'])) ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$recap): ?><tr><td colspan="3" class="text-center text-muted">Belum ada data.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header">Order belum dibayar</div>
            <table class="table mb-0">
                <thead><tr><th>Order</th><th>Pembeli</th><th>Batas bayar</th><th class="text-end">Nilai</th></tr></thead>
                <tbody>
                <?php foreach ($unpaid as $u): ?>
                    <tr><td><?= e($u['kode_order']) ?></td><td><?= e($u['nama_lengkap']) ?></td><td><?= e(format_tanggal($u['batas_bayar'])) ?></td><td class="text-end"><?= e(rupiah($u['harga_saat_beli'])) ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$unpaid): ?><tr><td colspan="4" class="text-center text-muted">Tidak ada order tertunggak.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
