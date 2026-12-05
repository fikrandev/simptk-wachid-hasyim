<?php
declare(strict_types=1);

/**
 * Pengaturan Aplikasi Dinamis (Logo, Favicon, Identitas Yayasan)
 * Di-cache sekali per request agar hemat resource & super cepat.
 */
final class Settings
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [
                'app_name'     => APP_NAME,
                'app_subtitle' => 'Wachid Hasyim Surabaya',
                'org_name'     => APP_ORG,
                'org_address'  => 'Jl. Sidotopo Wetan Baru No. 37, Surabaya — Jawa Timur',
                'logo_path'    => '',
                'favicon_path' => '',
            ];
            try {
                $rows = db()->query("SELECT key_name, key_value FROM app_settings")->fetchAll();
                foreach ($rows as $r) {
                    if ($r['key_value'] !== null && $r['key_value'] !== '') {
                        self::$cache[$r['key_name']] = (string)$r['key_value'];
                    } elseif (isset(self::$cache[$r['key_name']]) && in_array($r['key_name'], ['logo_path', 'favicon_path'], true)) {
                        self::$cache[$r['key_name']] = '';
                    }
                }
            } catch (Throwable $e) {
                // Fallback ke default jika tabel belum dibuat
            }
        }
        return self::$cache;
    }

    public static function get(string $key, string $default = ''): string
    {
        $all = self::all();
        return isset($all[$key]) && $all[$key] !== '' ? (string)$all[$key] : $default;
    }

    public static function clearCache(): void
    {
        self::$cache = null;
    }

    public static function logoUrl(): string
    {
        $path = self::get('logo_path');
        if ($path !== '') {
            $full = UPLOAD_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($path, '/'));
            if (is_file($full)) {
                return UPLOAD_URL . '/' . ltrim($path, '/') . '?v=' . filemtime($full);
            }
        }
        return BASE_URL . '/assets/img/favicon.svg';
    }

    public static function faviconUrl(): string
    {
        $path = self::get('favicon_path');
        if ($path !== '') {
            $full = UPLOAD_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($path, '/'));
            if (is_file($full)) {
                return UPLOAD_URL . '/' . ltrim($path, '/') . '?v=' . filemtime($full);
            }
        }
        return BASE_URL . '/assets/img/favicon.svg';
    }

    public static function faviconMime(): string
    {
        $path = strtolower(self::get('favicon_path'));
        if (str_ends_with($path, '.ico')) return 'image/x-icon';
        if (str_ends_with($path, '.png')) return 'image/png';
        if (str_ends_with($path, '.webp')) return 'image/webp';
        if (str_ends_with($path, '.jpg') || str_ends_with($path, '.jpeg')) return 'image/jpeg';
        return 'image/svg+xml';
    }
}
