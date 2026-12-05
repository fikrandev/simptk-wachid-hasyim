<?php
declare(strict_types=1);

/**
 * Autentikasi, Session Hardening, RBAC & Audit Log
 */
final class Auth
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? null) == 443);

        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => BASE_URL !== '' ? BASE_URL : '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();

        // Timeout sesi idle
        if (isset($_SESSION['_last_activity']) && (time() - (int)$_SESSION['_last_activity']) > SESSION_LIFETIME) {
            self::logout();
            return;
        }
        $_SESSION['_last_activity'] = time();
    }

    public static function check(): bool
    {
        return !empty($_SESSION['user']['id']);
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function role(): string
    {
        return (string)($_SESSION['user']['role'] ?? '');
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    public static function isKepsek(): bool
    {
        return self::role() === 'kepala_sekolah';
    }

    public static function isPtk(): bool
    {
        return self::role() === 'ptk';
    }

    public static function requireLogin(bool $isApi = false): void
    {
        if (!self::check()) {
            if ($isApi) {
                Response::error('Sesi berakhir atau Anda belum masuk. Silakan login kembali.', 401);
            }
            Response::redirect('login.php');
        }
    }

    public static function requireRoles(array $roles, bool $isApi = false): void
    {
        self::requireLogin($isApi);
        if (!in_array(self::role(), $roles, true)) {
            if ($isApi) {
                Response::error('Anda tidak memiliki hak akses untuk tindakan ini.', 403);
            }
            http_response_code(403);
            Response::redirect('index.php?page=dashboard&denied=1');
        }
    }

    public static function attempt(string $username, string $password): array
    {
        $username = trim($username);
        if ($username === '' || $password === '') {
            return ['ok' => false, 'message' => 'Username dan password wajib diisi.'];
        }

        $stmt = db()->prepare("
            SELECT u.id, u.username, u.password_hash, u.role, u.nama_lengkap,
                   u.ptk_id, u.sekolah_id, u.is_active,
                   s.nama_sekolah
            FROM users u
            LEFT JOIN sekolah s ON s.id = u.sekolah_id
            WHERE u.username = :username
            LIMIT 1
        ");
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return ['ok' => false, 'message' => 'Username atau password salah.'];
        }

        if ((int)$user['is_active'] !== 1) {
            return ['ok' => false, 'message' => 'Akun Anda sedang dinonaktifkan. Hubungi Admin Yayasan.'];
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'           => (int)$user['id'],
            'username'     => $user['username'],
            'role'         => $user['role'],
            'nama_lengkap' => $user['nama_lengkap'],
            'ptk_id'       => $user['ptk_id'] ? (int)$user['ptk_id'] : null,
            'sekolah_id'   => $user['sekolah_id'] ? (int)$user['sekolah_id'] : null,
            'nama_sekolah' => $user['nama_sekolah'] ?? null,
        ];
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['_last_activity'] = time();

        $upd = db()->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
        $upd->execute(['id' => $user['id']]);

        self::log('login', 'auth', 'Login berhasil sebagai ' . $user['role']);

        return ['ok' => true, 'user' => $_SESSION['user']];
    }

    public static function logout(): void
    {
        if (self::check()) {
            self::log('logout', 'auth', 'Logout dari sistem');
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool)$params['secure'],
                (bool)$params['httponly']
            );
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function log(string $action, string $module, string $detail = ''): void
    {
        try {
            $stmt = db()->prepare("
                INSERT INTO audit_logs (user_id, action, module, detail, ip_address)
                VALUES (:uid, :act, :mod, :det, :ip)
            ");
            $stmt->execute([
                'uid' => $_SESSION['user']['id'] ?? null,
                'act' => mb_substr($action, 0, 60),
                'mod' => mb_substr($module, 0, 60),
                'det' => $detail,
                'ip'  => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            // Jangan gagalkan transaksi utama hanya karena log gagal
        }
    }

    public static function roleLabel(string $role): string
    {
        return match ($role) {
            'admin'          => 'Admin Yayasan',
            'kepala_sekolah' => 'Kepala Sekolah',
            'ptk'            => 'PTK',
            default          => ucfirst($role),
        };
    }
}
