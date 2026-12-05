<?php
declare(strict_types=1);

define('IS_API', true);
require_once dirname(__DIR__) . '/core/bootstrap.php';

Auth::requireRoles(['admin'], true);

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'list') {
    $stmt = db()->query("
        SELECT k.*, u.nama_lengkap AS created_by_name
        FROM kop_surat k
        LEFT JOIN users u ON u.id = k.created_by
        ORDER BY k.tahun_awal DESC, k.tahun_akhir DESC, k.id DESC
    ");
    $items = $stmt->fetchAll();
    foreach ($items as &$item) {
        $item['file_url'] = UPLOAD_URL . '/' . ltrim((string)$item['file_path'], '/');
    }
    Response::success('Data Kop Surat dimuat.', $items);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Metode tidak diizinkan.', 405);
}

Security::requireCsrf();

switch ($action) {
    case 'save':
        $id         = (int)($_POST['id'] ?? 0);
        $namaKop    = Security::cleanString($_POST['nama_kop'] ?? '', 150);
        $tahunAwal  = (int)($_POST['tahun_awal'] ?? 0);
        $tahunAkhir = (int)($_POST['tahun_akhir'] ?? 0);
        $keterangan = Security::cleanString($_POST['keterangan'] ?? '', 500);
        $isActive   = ((int)($_POST['is_active'] ?? 1)) === 1 ? 1 : 0;

        if ($namaKop === '') {
            Response::error('Nama / judul format Kop Surat wajib diisi.', 422);
        }
        if ($tahunAwal < 1990 || $tahunAwal > 2100 || $tahunAkhir < 1990 || $tahunAkhir > 2100) {
            Response::error('Rentang tahun harus berada di antara 1990 s.d. 2100.', 422);
        }
        if ($tahunAkhir < $tahunAwal) {
            Response::error('Tahun Akhir tidak boleh lebih kecil dari Tahun Awal.', 422);
        }

        $allowedExt  = ['png', 'jpg', 'jpeg', 'webp'];
        $allowedMime = ['image/png', 'image/jpeg', 'image/webp'];

        $uploadedPath = null;
        $hasFile = isset($_FILES['file_kop']) && ($_FILES['file_kop']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if ($id === 0 && !$hasFile) {
            Response::error('File gambar Format Kop Surat wajib diunggah (PNG/JPG/WEBP, maks. 2 MB).', 422);
        }

        if ($hasFile) {
            $up = Security::handleUpload($_FILES['file_kop'], 'kop_surat', $allowedExt, $allowedMime, MAX_UPLOAD_IMAGE);
            if (!$up['ok']) {
                Response::error($up['error'] ?? 'Upload gagal.', 422);
            }
            $uploadedPath = $up['path'];
        }

        if ($id > 0) {
            $oldStmt = db()->prepare("SELECT file_path FROM kop_surat WHERE id = :id LIMIT 1");
            $oldStmt->execute(['id' => $id]);
            $old = $oldStmt->fetch();
            if (!$old) {
                if ($uploadedPath) Security::deleteUpload($uploadedPath);
                Response::error('Data Kop Surat tidak ditemukan.', 404);
            }

            $finalPath = $uploadedPath ?? $old['file_path'];
            $upd = db()->prepare("
                UPDATE kop_surat
                SET nama_kop = :nama, tahun_awal = :ta, tahun_akhir = :tk,
                    file_path = :fp, keterangan = :ket, is_active = :act
                WHERE id = :id
            ");
            $upd->execute([
                'nama' => $namaKop,
                'ta'   => $tahunAwal,
                'tk'   => $tahunAkhir,
                'fp'   => $finalPath,
                'ket'  => $keterangan ?: null,
                'act'  => $isActive,
                'id'   => $id,
            ]);

            if ($uploadedPath && $old['file_path']) {
                Security::deleteUpload($old['file_path']);
            }
            Auth::log('update', 'kop_surat', "Update Kop ID {$id} ({$tahunAwal}-{$tahunAkhir})");
            Response::success('Format Kop Surat berhasil diperbarui.');
        } else {
            $ins = db()->prepare("
                INSERT INTO kop_surat (nama_kop, tahun_awal, tahun_akhir, file_path, keterangan, is_active, created_by)
                VALUES (:nama, :ta, :tk, :fp, :ket, :act, :uid)
            ");
            $ins->execute([
                'nama' => $namaKop,
                'ta'   => $tahunAwal,
                'tk'   => $tahunAkhir,
                'fp'   => $uploadedPath,
                'ket'  => $keterangan ?: null,
                'act'  => $isActive,
                'uid'  => Auth::user()['id'],
            ]);
            Auth::log('create', 'kop_surat', "Tambah Kop {$namaKop} ({$tahunAwal}-{$tahunAkhir})");
            Response::success('Format Kop Surat berhasil ditambahkan.');
        }

    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Response::error('ID tidak valid.', 422);
        }
        $oldStmt = db()->prepare("SELECT file_path, nama_kop FROM kop_surat WHERE id = :id LIMIT 1");
        $oldStmt->execute(['id' => $id]);
        $old = $oldStmt->fetch();
        if (!$old) {
            Response::error('Data tidak ditemukan.', 404);
        }

        $del = db()->prepare("DELETE FROM kop_surat WHERE id = :id");
        $del->execute(['id' => $id]);
        Security::deleteUpload($old['file_path']);
        Auth::log('delete', 'kop_surat', "Hapus Kop: {$old['nama_kop']}");
        Response::success('Format Kop Surat berhasil dihapus.');

    default:
        Response::error('Aksi tidak dikenali.', 404);
}
