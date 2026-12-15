<?php
require_once __DIR__ . '/auth/middleware.php';

expire_orders($pdo);

$gameId = isset($_GET['game_id']) ? (int) $_GET['game_id'] : 0;
$q = trim($_GET['q'] ?? '');

$sql = "SELECT a.id, a.kode_akun, a.judul_listing, a.level_rank, a.harga, a.foto, g.nama_game, g.platform
        FROM game_accounts a
        JOIN games g ON g.id = a.game_id
        WHERE a.status = 'tersedia'";
$params = [];
if ($gameId > 0) {
    $sql .= ' AND g.id = :game_id';
    $params[':game_id'] = $gameId;
}
if ($q !== '') {
    $sql .= ' AND (a.judul_listing LIKE :q1 OR a.level_rank LIKE :q2 OR a.deskripsi LIKE :q3)';
    $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
    $params[':q1'] = $params[':q2'] = $params[':q3'] = $like;
}
$sql .= ' ORDER BY a.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$accounts = $stmt->fetchAll();

$games = $pdo->query('SELECT id, nama_game FROM games ORDER BY nama_game')->fetchAll();

$pageTitle = 'Katalog Akun Game';
require __DIR__ . '/includes/header.php';
?>
<div class="p-4 mb-4 bg-dark text-white rounded-3">
    <h2 class="fw-bold">Katalog Akun Game YGGA</h2>
    <p class="mb-0 text-white-50">Yang Gamer Gamer Aja. Akun pilihan, satu akun untuk satu pembeli.</p>
</div>

<form class="row g-2 mb-4" method="get">
    <div class="col-md-4">
        <select name="game_id" class="form-select">
            <option value="0">Semua game</option>
            <?php foreach ($games as $g): ?>
                <option value="<?= (int) $g['id'] ?>" <?= $gameId === (int) $g['id'] ? 'selected' : '' ?>><?= e($g['nama_game']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6">
        <input type="text" name="q" class="form-control" placeholder="Cari judul, rank, atau isi akun" value="<?= e($q) ?>">
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-dark" type="submit">Cari</button></div>
</form>

<?php if (!$accounts): ?>
    <div class="alert alert-info">Tidak ada akun tersedia yang sesuai dengan pencarian Anda.</div>
<?php endif; ?>

<div class="row g-3">
    <?php foreach ($accounts as $a): ?>
        <div class="col-sm-6 col-lg-4">
            <div class="card card-account h-100 shadow-sm">
                <img src="<?= e(upload_url('akun', $a['foto'])) ?>" class="card-img-top" alt="<?= e($a['judul_listing']) ?>">
                <div class="card-body d-flex flex-column">
                    <div class="small text-muted"><?= e($a['kode_akun']) ?> &middot; <?= e($a['nama_game']) ?> (<?= e($a['platform']) ?>)</div>
                    <h5 class="card-title mt-1"><?= e($a['judul_listing']) ?></h5>
                    <p class="mb-2"><span class="badge text-bg-dark"><?= e($a['level_rank'] ?? '-') ?></span></p>
                    <div class="mt-auto d-flex justify-content-between align-items-center">
                        <strong class="text-success"><?= e(rupiah($a['harga'])) ?></strong>
                        <a href="detail.php?id=<?= (int) $a['id'] ?>" class="btn btn-sm btn-warning">Lihat detail</a>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
