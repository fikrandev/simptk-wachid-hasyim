<?php
declare(strict_types=1);

define('IS_API', true);
require_once dirname(__DIR__) . '/core/bootstrap.php';

Auth::requireRoles(['admin'], true);

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'list') {
    $q         = trim((string)($_GET['q'] ?? ''));
    $sekolahId = (int)($_GET['sekolah_id'] ?? 0);
    $statusAkun = trim((string)($_GET['status_akun'] ?? ''));

    $sql = "
        SELECT p.id AS ptk_id, p.nik, p.niy, p.pegawai_id, p.nama_ptk, p.gelar_depan, p.gelar_belakang,
               p.status_ptk, p.sekolah_id, s.nama_sekolah, s.kepala_sekolah_ptk_id,
               u.id AS user_id, u.username, u.role, u.is_active, u.last_login
        FROM ptk p
        JOIN sekolah s ON s.id = p.sekolah_id
        LEFT JOIN users u ON u.ptk_id = p.id
    ";
    $where  = [];
    $params = [];

    if ($sekolahId > 0) {
        $where[] = 'p.sekolah_id = :sid';
        $params['sid'] = $sekolahId;
    }
    if ($statusAkun === 'sudah') {
        $where[] = 'u.id IS NOT NULL';
    } elseif ($statusAkun === 'belum') {
        $where[] = 'u.id IS NULL';
    }
    if ($q !== '') {
        $where[] = '(p.nama_ptk LIKE :q1 OR p.nik LIKE :q2 OR u.username LIKE :q3)';
        $params['q1'] = "%{$q}%";
        $params['q2'] = "%{$q}%";
        $params['q3'] = "%{$q}%";
    }
    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY s.nama_sekolah ASC, p.nama_ptk ASC';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Hitung ringkasan
    $totalPtk = count($rows);
    $sudah    = 0;
    foreach ($rows as $r) {
        if (!empty($r['user_id'])) $sudah++;
    }

    Response::success('Data akun PTK dimuat.', [
        'items' => $rows,
        'stats' => [
            'total' => $totalPtk,
            'sudah' => $sudah,
            'belum' => $totalPtk - $sudah,
        ],
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Metode tidak diizinkan.', 405);
}

Security::requireCsrf();

switch ($action) {
    /**
     * Generate akun untuk 1 PTK tertentu
     */
    case 'generate_one':
        $ptkId       = (int)($_POST['ptk_id'] ?? 0);
        $defaultPass = trim((string)($_POST['default_password'] ?? '123456'));
        if ($ptkId <= 0) Response::error('PTK tidak valid.', 422);
        if (strlen($defaultPass) < 6) Response::error('Password awal minimal 6 karakter.', 422);

        $st = db()->prepare("
            SELECT p.id, p.nik, p.nama_ptk, p.gelar_depan, p.gelar_belakang, p.sekolah_id,
                   s.kepala_sekolah_ptk_id, u.id AS existing_user_id
            FROM ptk p
            JOIN sekolah s ON s.id = p.sekolah_id
            LEFT JOIN users u ON u.ptk_id = p.id
            WHERE p.id = :pid LIMIT 1
        ");
        $st->execute(['pid' => $ptkId]);
        $row = $st->fetch();
        if (!$row) Response::error('Data PTK tidak ditemukan.', 404);
        if (!empty($row['existing_user_id'])) {
            Response::error('PTK ini sudah memiliki akun. Gunakan Reset Password jika lupa sandi.', 422);
        }

        $baseUsername = preg_replace('/[^a-zA-Z0-9._-]/', '', (string)$row['nik']);
        if ($baseUsername === '') $baseUsername = 'ptk' . $row['id'];

        $username = $baseUsername;
        $chk = db()->prepare("SELECT id FROM users WHERE username = :u LIMIT 1");
        $suffix = 1;
        while (true) {
            $chk->execute(['u' => $username]);
            if (!$chk->fetch()) break;
            $username = $baseUsername . '_' . $suffix++;
        }

        $role = ((int)$row['kepala_sekolah_ptk_id'] === (int)$row['id']) ? 'kepala_sekolah' : 'ptk';
        $nama = trim(($row['gelar_depan'] ? $row['gelar_depan'] . ' ' : '') . $row['nama_ptk'] . ($row['gelar_belakang'] ? ', ' . $row['gelar_belakang'] : ''));

        $ins = db()->prepare("
            INSERT INTO users (username, password_hash, role, nama_lengkap, ptk_id, sekolah_id, is_active)
            VALUES (:u, :ph, :r, :nl, :pid, :sid, 1)
        ");
        $ins->execute([
            'u'   => $username,
            'ph'  => password_hash($defaultPass, PASSWORD_BCRYPT),
            'r'   => $role,
            'nl'  => $nama,
            'pid' => $row['id'],
            'sid' => $row['sekolah_id'],
        ]);

        Auth::log('generate_account', 'akun_ptk', "Generate akun {$username} ({$role}) untuk PTK ID {$ptkId}");
        Response::success("Akun berhasil dibuat! Username: {$username} | Password: {$defaultPass}", [
            'username' => $username,
            'password' => $defaultPass,
            'role'     => $role,
        ]);

    /**
     * Generate akun massal untuk seluruh PTK (atau per sekolah) yang belum punya akun
     */
    case 'generate_bulk':
        $sekolahId   = (int)($_POST['sekolah_id'] ?? 0);
        $defaultPass = trim((string)($_POST['default_password'] ?? '123456'));
        if (strlen($defaultPass) < 6) Response::error('Password default minimal 6 karakter.', 422);

        $sql = "
            SELECT p.id, p.nik, p.nama_ptk, p.gelar_depan, p.gelar_belakang, p.sekolah_id,
                   s.kepala_sekolah_ptk_id
            FROM ptk p
            JOIN sekolah s ON s.id = p.sekolah_id
            LEFT JOIN users u ON u.ptk_id = p.id
            WHERE u.id IS NULL AND p.status_ptk IN ('Aktif','Pengaktifan Kembali')
        ";
        $params = [];
        if ($sekolahId > 0) {
            $sql .= ' AND p.sekolah_id = :sid';
            $params['sid'] = $sekolahId;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $targets = $stmt->fetchAll();

        if (empty($targets)) {
            Response::error('Semua PTK aktif pada filter terpilih sudah memiliki akun.', 422);
        }

        $pdo = db();
        $hash = password_hash($defaultPass, PASSWORD_BCRYPT); // Hitung bcrypt sekali saja agar super cepat & hemat CPU!
        $chk  = $pdo->prepare("SELECT id FROM users WHERE username = :u LIMIT 1");
        $ins  = $pdo->prepare("
            INSERT INTO users (username, password_hash, role, nama_lengkap, ptk_id, sekolah_id, is_active)
            VALUES (:u, :ph, :r, :nl, :pid, :sid, 1)
        ");

        $created = 0;
        $pdo->beginTransaction();
        try {
            foreach ($targets as $row) {
                $base = preg_replace('/[^a-zA-Z0-9._-]/', '', (string)$row['nik']);
                if ($base === '') $base = 'ptk' . $row['id'];
                $username = $base;
                $s = 1;
                while (true) {
                    $chk->execute(['u' => $username]);
                    if (!$chk->fetch()) break;
                    $username = $base . '_' . $s++;
                }

                $role = ((int)$row['kepala_sekolah_ptk_id'] === (int)$row['id']) ? 'kepala_sekolah' : 'ptk';
                $nama = trim(($row['gelar_depan'] ? $row['gelar_depan'] . ' ' : '') . $row['nama_ptk'] . ($row['gelar_belakang'] ? ', ' . $row['gelar_belakang'] : ''));

                $ins->execute([
                    'u'   => $username,
                    'ph'  => $hash,
                    'r'   => $role,
                    'nl'  => $nama,
                    'pid' => $row['id'],
                    'sid' => $row['sekolah_id'],
                ]);
                $created++;
            }
            $pdo->commit();
            Auth::log('generate_bulk', 'akun_ptk', "Generate massal {$created} akun PTK");
            Response::success("Berhasil membuat {$created} akun PTK baru (Username: NIK, Password awal: {$defaultPass}).", [
                'created' => $created,
            ]);
        } catch (Throwable $e) {
            $pdo->rollBack();
            Response::error('Gagal generate akun massal.', 500);
        }

    /**
     * Reset Password akun PTK/Kepsek
     */
    case 'reset_password':
        $userId  = (int)($_POST['user_id'] ?? 0);
        $newPass = trim((string)($_POST['new_password'] ?? '123456'));
        if ($userId <= 0) Response::error('Akun tidak valid.', 422);
        if (strlen($newPass) < 6) Response::error('Password baru minimal 6 karakter.', 422);

        $st = db()->prepare("SELECT id, username, role FROM users WHERE id = :id LIMIT 1");
        $st->execute(['id' => $userId]);
        $acc = $st->fetch();
        if (!$acc || $acc['role'] === 'admin') {
            Response::error('Akun PTK tidak ditemukan.', 404);
        }

        db()->prepare("UPDATE users SET password_hash = :ph WHERE id = :id")
            ->execute(['ph' => password_hash($newPass, PASSWORD_BCRYPT), 'id' => $userId]);

        Auth::log('reset_password', 'akun_ptk', "Reset password akun {$acc['username']}");
        Response::success("Password akun @{$acc['username']} berhasil direset menjadi: {$newPass}");

    /**
     * Ubah Role (PTK <-> Kepala Sekolah) atau Aktif/Nonaktif akun
     */
    case 'update_status':
        $userId   = (int)($_POST['user_id'] ?? 0);
        $newRole  = $_POST['role'] ?? null;
        $isActive = isset($_POST['is_active']) ? (((int)$_POST['is_active']) === 1 ? 1 : 0) : null;

        if ($userId <= 0) Response::error('Akun tidak valid.', 422);

        $st = db()->prepare("SELECT id, username, role FROM users WHERE id = :id LIMIT 1");
        $st->execute(['id' => $userId]);
        $acc = $st->fetch();
        if (!$acc || $acc['role'] === 'admin') Response::error('Akun tidak ditemukan.', 404);

        if ($newRole !== null && in_array($newRole, ['ptk', 'kepala_sekolah'], true)) {
            db()->prepare("UPDATE users SET role = :r WHERE id = :id")->execute(['r' => $newRole, 'id' => $userId]);
        }
        if ($isActive !== null) {
            db()->prepare("UPDATE users SET is_active = :a WHERE id = :id")->execute(['a' => $isActive, 'id' => $userId]);
        }

        Auth::log('update_account', 'akun_ptk', "Update status/role akun {$acc['username']}");
        Response::success("Pengaturan akun @{$acc['username']} berhasil diperbarui.");

    default:
        Response::error('Aksi tidak dikenali.', 404);
}
