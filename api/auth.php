<?php
declare(strict_types=1);

define('IS_API', true);
require_once dirname(__DIR__) . '/core/bootstrap.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Metode request tidak diizinkan.', 405);
}

Security::requireCsrf();

switch ($action) {
    case 'login':
        $username = Security::cleanString($_POST['username'] ?? '', 60);
        $password = (string)($_POST['password'] ?? '');
        $result = Auth::attempt($username, $password);
        if (!$result['ok']) {
            Response::error($result['message'], 401);
        }
        Response::success('Berhasil masuk ke SIMPTK.', ['user' => $result['user']]);

    case 'update_credentials':
        Auth::requireLogin(true);
        $user = Auth::user();
        $newUsername = Security::cleanString($_POST['username'] ?? '', 60);
        $currentPass = (string)($_POST['current_password'] ?? '');
        $newPass     = (string)($_POST['new_password'] ?? '');
        $confirmPass = (string)($_POST['confirm_password'] ?? '');

        if ($newUsername === '' || !preg_match('/^[a-zA-Z0-9._-]{3,60}$/', $newUsername)) {
            Response::error('Username harus 3–60 karakter (huruf, angka, titik, garis bawah, atau strip).', 422);
        }
        if ($currentPass === '') {
            Response::error('Password saat ini wajib diisi untuk verifikasi.', 422);
        }

        $stmt = db()->prepare("SELECT id, username, password_hash FROM users WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $user['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($currentPass, $row['password_hash'])) {
            Response::error('Password saat ini tidak sesuai.', 422);
        }

        // Cek duplikasi username jika berubah
        if ($newUsername !== $row['username']) {
            $chk = db()->prepare("SELECT id FROM users WHERE username = :u AND id <> :id LIMIT 1");
            $chk->execute(['u' => $newUsername, 'id' => $user['id']]);
            if ($chk->fetch()) {
                Response::error('Username tersebut sudah digunakan akun lain.', 422);
            }
        }

        $newHash = $row['password_hash'];
        $passChanged = false;
        if ($newPass !== '') {
            if (strlen($newPass) < 6) {
                Response::error('Password baru minimal 6 karakter.', 422);
            }
            if ($newPass !== $confirmPass) {
                Response::error('Konfirmasi password baru tidak cocok.', 422);
            }
            $newHash = password_hash($newPass, PASSWORD_BCRYPT);
            $passChanged = true;
        }

        $upd = db()->prepare("UPDATE users SET username = :u, password_hash = :p WHERE id = :id");
        $upd->execute([
            'u'  => $newUsername,
            'p'  => $newHash,
            'id' => $user['id'],
        ]);

        $_SESSION['user']['username'] = $newUsername;
        Auth::log('update_credentials', 'profil', 'Memperbarui username' . ($passChanged ? ' & password' : ''));

        Response::success('Username' . ($passChanged ? ' dan password' : '') . ' berhasil diperbarui.', [
            'username' => $newUsername,
        ]);

    default:
        Response::error('Aksi tidak dikenali.', 404);
}
