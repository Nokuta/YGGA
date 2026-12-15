<?php

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'db_ygga');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('APP_SECRET', 'ganti-dengan-kunci-rahasia-yang-panjang-dan-acak-YGGA-2026');
define('ORDER_PAYMENT_HOURS', 24);
define('COMPLAINT_WINDOW_DAYS', 3);

define('ROOT_PATH', realpath(__DIR__ . '/..'));
define('UPLOAD_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads');

$docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$baseUrl = '';
if ($docRoot !== false && strpos(ROOT_PATH, $docRoot) === 0) {
    $baseUrl = str_replace('\\', '/', substr(ROOT_PATH, strlen($docRoot)));
}
define('BASE_URL', rtrim($baseUrl, '/'));

date_default_timezone_set('Asia/Jakarta');

$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    $pdo->exec("SET time_zone = '+07:00'");
} catch (PDOException $ex) {
    http_response_code(500);
    exit('Koneksi basis data gagal. Periksa konfigurasi pada config/database.php.');
}

function encryption_key(): string
{
    return hash('sha256', APP_SECRET, true);
}

function encrypt_credentials(string $username, string $password): string
{
    $plain = json_encode(['username' => $username, 'password' => $password], JSON_UNESCAPED_UNICODE);
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', encryption_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $cipher);
}

function decrypt_credentials(string $stored): ?array
{
    $raw = base64_decode($stored, true);
    if ($raw === false || strlen($raw) < 29) {
        return null;
    }
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $cipher = substr($raw, 28);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', encryption_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($plain === false) {
        return null;
    }
    $data = json_decode($plain, true);
    return is_array($data) ? $data : null;
}
