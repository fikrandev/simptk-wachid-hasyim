<?php
declare(strict_types=1);

define('IS_API', true);
require_once dirname(__DIR__) . '/core/bootstrap.php';

Auth::requireRoles(['admin'], true);

$action = $_GET['action'] ?? $_POST['action'] ?? 'get';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'get') {
    $all = Settings::all();
    Response::success('Pengaturan dimuat.', [
        'app_name'     => $all['app_name'],
        'app_subtitle' => $all['app_subtitle'],
        'org_name'     => $all['org_name'],
        'org_address'  => $all['org_address'],
        'has_logo'     => $all['logo_path'] !== '',
        'has_favicon'  => $all['favicon_path'] !== '',
        'logo_url'     => Settings::logoUrl(),
        'favicon_url'  => Settings::faviconUrl(),
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Metode tidak diizinkan.', 405);
}

Security::requireCsrf();

function upsertSetting(string $key, string $val): void
{
    $stmt = db()->prepare("
        INSERT INTO app_settings (key_name, key_value)
        VALUES (:k, :v)
        ON DUPLICATE KEY UPDATE key_value = VALUES(key_value)
    ");
    $stmt->execute(['k' => $key, 'v' => $val]);
}

switch ($action) {
    case 'save':
        $appName     = Security::cleanString($_POST['app_name'] ?? 'SIMPTK', 60);
        $appSubtitle = Security::cleanString($_POST['app_subtitle'] ?? 'Wachid Hasyim Surabaya', 100);
        $orgName     = Security::cleanString($_POST['org_name'] ?? 'Yayasan Wachid Hasyim Surabaya', 150);
        $orgAddress  = Security::cleanString($_POST['org_address'] ?? '', 300);

        if ($appName === '' || $orgName === '') {
            Response::error('Nama Aplikasi dan Nama Yayasan wajib diisi.', 422);
        }

        $oldLogo    = Settings::get('logo_path');
        $oldFavicon = Settings::get('favicon_path');
        $newLogo    = null;
        $newFavicon = null;

        // Upload Logo Aplikasi (PNG, JPG, WEBP, maks 2 MB)
        if (isset($_FILES['logo_file']) && ($_FILES['logo_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = Security::handleUpload(
                $_FILES['logo_file'],
                'branding',
                ['png', 'jpg', 'jpeg', 'webp'],
                ['image/png', 'image/jpeg', 'image/webp'],
                MAX_UPLOAD_IMAGE
            );
            if (!$up['ok']) {
                Response::error('Logo Aplikasi: ' . $up['error'], 422);
            }
            $newLogo = $up['path'];
        }

        // Upload Favicon (PNG, ICO, WEBP, JPG, maks 1 MB)
        if (isset($_FILES['favicon_file']) && ($_FILES['favicon_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = Security::handleUpload(
                $_FILES['favicon_file'],
                'branding',
                ['png', 'ico', 'webp', 'jpg', 'jpeg'],
                ['image/png', 'image/x-icon', 'image/vnd.microsoft.icon', 'image/webp', 'image/jpeg'],
                MAX_UPLOAD_DOC_1MB
            );
            if (!$up['ok']) {
                if ($newLogo) Security::deleteUpload($newLogo);
                Response::error('Favicon: ' . $up['error'], 422);
            }
            $newFavicon = $up['path'];
        }

        upsertSetting('app_name', $appName);
        upsertSetting('app_subtitle', $appSubtitle);
        upsertSetting('org_name', $orgName);
        upsertSetting('org_address', $orgAddress);

        if ($newLogo !== null) {
            upsertSetting('logo_path', $newLogo);
            if ($oldLogo !== '') Security::deleteUpload($oldLogo);
        }
        if ($newFavicon !== null) {
            upsertSetting('favicon_path', $newFavicon);
            if ($oldFavicon !== '') Security::deleteUpload($oldFavicon);
        }

        Settings::clearCache();
        Auth::log('update', 'pengaturan', 'Memperbarui pengaturan identitas, logo & favicon aplikasi');

        Response::success('Pengaturan aplikasi berhasil disimpan!', [
            'logo_url'    => Settings::logoUrl(),
            'favicon_url' => Settings::faviconUrl(),
        ]);

    case 'reset_asset':
        $target = $_POST['target'] ?? '';
        if (!in_array($target, ['logo', 'favicon'], true)) {
            Response::error('Target reset tidak valid.', 422);
        }
        $key = $target === 'logo' ? 'logo_path' : 'favicon_path';
        $old = Settings::get($key);
        upsertSetting($key, '');
        if ($old !== '') Security::deleteUpload($old);

        Settings::clearCache();
        Auth::log('reset_' . $target, 'pengaturan', "Reset {$target} ke bawaan");

        Response::success(($target === 'logo' ? 'Logo aplikasi' : 'Favicon') . ' dikembalikan ke bawaan.', [
            'logo_url'    => Settings::logoUrl(),
            'favicon_url' => Settings::faviconUrl(),
        ]);

    default:
        Response::error('Aksi tidak dikenali.', 404);
}
