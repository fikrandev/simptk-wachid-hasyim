<?php
declare(strict_types=1);

/**
 * Modul Keamanan: CSRF, XSS Escaping, Validasi Upload File & Sanitasi
 */
final class Security
{
    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="_csrf" value="' . self::e(self::csrfToken()) . '">';
    }

    public static function verifyCsrf(?string $token = null): bool
    {
        $sessionToken = $_SESSION['_csrf_token'] ?? '';
        if ($sessionToken === '') {
            return false;
        }
        $provided = $token
            ?? ($_POST['_csrf'] ?? null)
            ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)
            ?? '';

        return is_string($provided) && hash_equals($sessionToken, $provided);
    }

    public static function requireCsrf(): void
    {
        if (!self::verifyCsrf()) {
            Response::error('Token keamanan (CSRF) tidak valid atau sesi kedaluwarsa. Muat ulang halaman.', 419);
        }
    }

    public static function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function cleanString(?string $value, int $maxLength = 255): string
    {
        $v = trim((string)$value);
        if ($maxLength > 0 && mb_strlen($v, 'UTF-8') > $maxLength) {
            $v = mb_substr($v, 0, $maxLength, 'UTF-8');
        }
        return $v;
    }

    /**
     * Validasi & simpan upload file secara aman (finfo MIME + whitelist ekstensi + batas ukuran).
     *
     * @param array  $file       Elemen $_FILES['...']
     * @param string $subDir     Subfolder dalam /uploads (mis. 'kop_surat')
     * @param array  $allowedExt Daftar ekstensi yg diizinkan (lowercase)
     * @param array  $allowedMime Daftar MIME yg diizinkan
     * @param int    $maxBytes   Ukuran maksimum dalam byte
     * @return array{ok:bool, path?:string, error?:string}
     */
    public static function handleUpload(
        array $file,
        string $subDir,
        array $allowedExt,
        array $allowedMime,
        int $maxBytes
    ): array {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Gagal mengunggah berkas (kode error: ' . ($file['error'] ?? -1) . ').'];
        }

        if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
            $mb = round($maxBytes / (1024 * 1024), 2);
            return ['ok' => false, 'error' => "Ukuran berkas melebihi batas maksimal ({$mb} MB)."];
        }

        $origName = (string)($file['name'] ?? '');
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExt, true)) {
            return ['ok' => false, 'error' => 'Format berkas tidak diizinkan. Gunakan: ' . strtoupper(implode(', ', $allowedExt))];
        }

        $mime = false;
        if (class_exists('finfo')) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
        } elseif (function_exists('mime_content_type')) {
            $mime = @mime_content_type($file['tmp_name']);
        } else {
            // Fallback aman berbasis magic bytes bila ekstensi fileinfo belum aktif di server
            $head = @file_get_contents($file['tmp_name'], false, null, 0, 12);
            if ($head !== false) {
                if (str_starts_with($head, '%PDF-')) {
                    $mime = 'application/pdf';
                } elseif (str_starts_with($head, "\x89PNG\r\n\x1a\n")) {
                    $mime = 'image/png';
                } elseif (str_starts_with($head, "\xFF\xD8\xFF")) {
                    $mime = 'image/jpeg';
                } elseif (str_starts_with($head, 'RIFF') && substr($head, 8, 4) === 'WEBP') {
                    $mime = 'image/webp';
                } elseif (str_starts_with($head, "\x00\x00\x01\x00")) {
                    $mime = 'image/x-icon';
                }
            }
        }
        if ($mime === false || !in_array($mime, $allowedMime, true)) {
            return ['ok' => false, 'error' => 'Tipe konten berkas tidak valid atau rusak.'];
        }

        $safeSubDir = preg_replace('/[^a-zA-Z0-9_-]/', '', $subDir);
        $targetDir = UPLOAD_PATH . DIRECTORY_SEPARATOR . $safeSubDir;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
            return ['ok' => false, 'error' => 'Direktori penyimpanan gagal dibuat.'];
        }

        $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $fullPath = $targetDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
            return ['ok' => false, 'error' => 'Gagal memindahkan berkas ke server.'];
        }

        return [
            'ok'   => true,
            'path' => $safeSubDir . '/' . $filename,
        ];
    }

    public static function deleteUpload(?string $relativePath): void
    {
        if (empty($relativePath)) {
            return;
        }
        $clean = str_replace(['..', '\\'], ['', '/'], ltrim($relativePath, '/'));
        $fullPath = realpath(UPLOAD_PATH . DIRECTORY_SEPARATOR . $clean);
        $uploadRoot = realpath(UPLOAD_PATH);
        if ($fullPath && $uploadRoot && str_starts_with($fullPath, $uploadRoot) && is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}

function e(?string $value): string
{
    return Security::e($value);
}
