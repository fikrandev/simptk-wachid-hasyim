<?php
declare(strict_types=1);

/**
 * Konfigurasi Utama Aplikasi SIMPTK Yayasan Wachid Hasyim Surabaya
 */

date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'SIMPTK');
define('APP_FULL_NAME', 'SIMPTK Yayasan Wachid Hasyim Surabaya');
define('APP_ORG', 'Yayasan Wachid Hasyim Surabaya');
define('APP_VERSION', '1.0');

// Base URL otomatis mendukung subfolder XAMPP (/simptk)
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/simptk/index.php'));
// Normalisasi jika dipanggil dari /api/...
$basePath = preg_replace('#/(api|pages|views)(/.*)?$#', '', rtrim($scriptDir, '/'));
define('BASE_URL', $basePath === '' ? '' : $basePath);

define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads');
define('UPLOAD_URL', BASE_URL . '/uploads');

// Konfigurasi Database MySQL
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'simptk_ywh');
define('DB_USER', 'root');
define('DB_PASS', '');

// Pengaturan Keamanan & Sesi
define('SESSION_NAME', 'SIMPTK_YWH_SESSID');
define('SESSION_LIFETIME', 7200); // 2 jam

// Batas upload default (byte)
define('MAX_UPLOAD_IMAGE', 2 * 1024 * 1024); // 2 MB (Kop Surat / Foto)
define('MAX_UPLOAD_DOC_1MB', 1 * 1024 * 1024); // 1 MB (SKPBM / Perbaikan SK)
define('MAX_UPLOAD_DOC_5MB', 5 * 1024 * 1024); // 5 MB (Dokumen Akreditasi / Ijin Ops)
