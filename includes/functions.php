<?php

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_render(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $html = '';
    foreach ($_SESSION['flash'] as $f) {
        $html .= '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show" role="alert">'
              . e($f['message'])
              . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

function rupiah($amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function format_tanggal(?string $datetime, bool $withTime = true): string
{
    if (!$datetime) {
        return '-';
    }
    $ts = strtotime($datetime);
    return date($withTime ? 'd M Y H:i' : 'd M Y', $ts);
}

function status_badge(string $status): string
{
    $map = [
        'tersedia' => 'success', 'dipesan' => 'warning', 'terjual' => 'secondary', 'ditangguhkan' => 'dark',
        'pending' => 'warning', 'lunas' => 'success', 'selesai' => 'primary', 'batal' => 'danger',
        'menunggu_verifikasi' => 'warning', 'ditolak' => 'danger',
        'menunggu' => 'warning', 'diproses' => 'info',
        'aktif' => 'success', 'nonaktif' => 'danger',
        'owner' => 'danger', 'staff' => 'info', 'customer' => 'secondary',
    ];
    $color = $map[$status] ?? 'secondary';
    return '<span class="badge text-bg-' . $color . '">' . e(str_replace('_', ' ', $status)) . '</span>';
}

function expire_orders(PDO $pdo): int
{
    $pdo->beginTransaction();
    try {
        $select = "SELECT o.id, o.account_id FROM orders o
                   WHERE o.status_order = 'pending' AND o.batas_bayar < NOW()
                   AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.order_id = o.id AND p.status_bayar = 'menunggu_verifikasi')
                   FOR UPDATE";
        $rows = $pdo->query($select)->fetchAll();
        $cancelOrder = $pdo->prepare("UPDATE orders SET status_order = 'batal' WHERE id = :id AND status_order = 'pending'");
        $releaseAccount = $pdo->prepare("UPDATE game_accounts SET status = 'tersedia' WHERE id = :id AND status = 'dipesan'");
        foreach ($rows as $row) {
            $cancelOrder->execute([':id' => $row['id']]);
            $releaseAccount->execute([':id' => $row['account_id']]);
        }
        $pdo->commit();
        return count($rows);
    } catch (Throwable $ex) {
        $pdo->rollBack();
        return 0;
    }
}

function next_code(PDO $pdo, string $table, string $column, string $prefix): string
{
    $stmt = $pdo->prepare("SELECT MAX($column) FROM $table WHERE $column LIKE :p");
    $stmt->execute([':p' => $prefix . '%']);
    $max = $stmt->fetchColumn();
    $number = $max ? ((int) substr($max, strlen($prefix))) + 1 : 1;
    return $prefix . str_pad((string) $number, 4, '0', STR_PAD_LEFT);
}

function upload_url(string $folder, ?string $file): string
{
    if (!$file) {
        return BASE_URL . '/uploads/placeholder.svg';
    }
    return BASE_URL . '/uploads/' . $folder . '/' . rawurlencode($file);
}
