<?php

function handle_image_upload(array $file, string $subfolder, int $maxBytes = 2097152): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'Unggahan tidak valid.'];
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Berkas belum dipilih.'];
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => 'Ukuran berkas melebihi batas maksimum 2 MB.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Unggahan gagal, silakan coba lagi.'];
    }
    if ($file['size'] > $maxBytes) {
        return ['ok' => false, 'error' => 'Ukuran berkas melebihi batas maksimum 2 MB.'];
    }

    $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!isset($allowed[$ext])) {
        return ['ok' => false, 'error' => 'Tipe berkas tidak diizinkan. Gunakan JPG, PNG, atau WEBP.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if ($mime !== $allowed[$ext]) {
        return ['ok' => false, 'error' => 'Tipe berkas tidak diizinkan. Isi berkas tidak sesuai dengan ekstensinya.'];
    }
    if (@getimagesize($file['tmp_name']) === false) {
        return ['ok' => false, 'error' => 'Tipe berkas tidak diizinkan. Berkas bukan gambar yang valid.'];
    }

    $dir = UPLOAD_PATH . DIRECTORY_SEPARATOR . $subfolder;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return ['ok' => false, 'error' => 'Folder penyimpanan tidak dapat dibuat.'];
    }

    $newName = bin2hex(random_bytes(16)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
    if (!move_uploaded_file($file['tmp_name'], $dir . DIRECTORY_SEPARATOR . $newName)) {
        return ['ok' => false, 'error' => 'Berkas tidak dapat disimpan.'];
    }
    return ['ok' => true, 'file' => $newName];
}

function delete_upload(string $subfolder, ?string $file): void
{
    if (!$file) {
        return;
    }
    $path = UPLOAD_PATH . DIRECTORY_SEPARATOR . $subfolder . DIRECTORY_SEPARATOR . basename($file);
    if (is_file($path)) {
        @unlink($path);
    }
}
