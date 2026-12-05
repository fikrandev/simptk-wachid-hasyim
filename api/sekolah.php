<?php
declare(strict_types=1);

define('IS_API', true);
require_once dirname(__DIR__) . '/core/bootstrap.php';

Auth::requireLogin(true);

$user   = Auth::user();
$role   = Auth::role();
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

/**
 * Helper melengkapi URL dokumen upload sekolah
 */
function enrichSekolahRow(array $row): array
{
    $row['dokumen_akreditasi_url'] = !empty($row['dokumen_akreditasi'])
        ? UPLOAD_URL . '/' . ltrim((string)$row['dokumen_akreditasi'], '/')
        : null;
    $row['dokumen_ijin_operasional_url'] = !empty($row['dokumen_ijin_operasional'])
        ? UPLOAD_URL . '/' . ltrim((string)$row['dokumen_ijin_operasional'], '/')
        : null;
    return $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    switch ($action) {
        case 'list':
            $q = trim((string)($_GET['q'] ?? ''));
            $sql = "
                SELECT s.*,
                       TRIM(CONCAT_WS(' ', NULLIF(p.gelar_depan,''), p.nama_ptk, NULLIF(p.gelar_belakang,''))) AS nama_kepala_sekolah,
                       (SELECT COUNT(*) FROM ptk px WHERE px.sekolah_id = s.id AND px.status_ptk = 'Aktif') AS jumlah_ptk,
                       (SELECT COUNT(*) FROM pengajuan_perubahan_sekolah pps WHERE pps.sekolah_id = s.id AND pps.status = 'pending') AS pending_changes
                FROM sekolah s
                LEFT JOIN ptk p ON p.id = s.kepala_sekolah_ptk_id
            ";
            $params = [];
            $where  = [];

            if ($role !== 'admin') {
                if (empty($user['sekolah_id'])) {
                    Response::success('OK', []);
                }
                $where[] = 's.id = :sid';
                $params['sid'] = $user['sekolah_id'];
            }
            if ($q !== '') {
                $where[] = '(s.nama_sekolah LIKE :q1 OR s.npsn LIKE :q2 OR s.nss LIKE :q3)';
                $params['q1'] = "%{$q}%";
                $params['q2'] = "%{$q}%";
                $params['q3'] = "%{$q}%";
            }
            if (!empty($where)) {
                $sql .= ' WHERE ' . implode(' AND ', $where);
            }
            $sql .= ' ORDER BY s.nama_sekolah ASC';

            $stmt = db()->prepare($sql);
            $stmt->execute($params);
            $rows = array_map('enrichSekolahRow', $stmt->fetchAll());
            Response::success('Data sekolah dimuat.', $rows);

        case 'detail':
            $id = $role === 'admin' ? (int)($_GET['id'] ?? 0) : (int)($user['sekolah_id'] ?? 0);
            if ($id <= 0) {
                Response::error('ID sekolah tidak valid.', 422);
            }
            $stmt = db()->prepare("
                SELECT s.*,
                       TRIM(CONCAT_WS(' ', NULLIF(p.gelar_depan,''), p.nama_ptk, NULLIF(p.gelar_belakang,''))) AS nama_kepala_sekolah
                FROM sekolah s
                LEFT JOIN ptk p ON p.id = s.kepala_sekolah_ptk_id
                WHERE s.id = :id LIMIT 1
            ");
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            if (!$row) {
                Response::error('Data sekolah tidak ditemukan.', 404);
            }
            Response::success('Detail sekolah dimuat.', enrichSekolahRow($row));

        case 'ptk_options':
            $sid = $role === 'admin' ? (int)($_GET['sekolah_id'] ?? 0) : (int)($user['sekolah_id'] ?? 0);
            if ($sid > 0) {
                $stmt = db()->prepare("
                    SELECT id, nik,
                           TRIM(CONCAT_WS(' ', NULLIF(gelar_depan,''), nama_ptk, NULLIF(gelar_belakang,''))) AS nama_lengkap
                    FROM ptk WHERE sekolah_id = :sid AND status_ptk IN ('Aktif','Pengaktifan Kembali')
                    ORDER BY nama_ptk ASC
                ");
                $stmt->execute(['sid' => $sid]);
            } else {
                $stmt = db()->query("
                    SELECT p.id, p.nik,
                           CONCAT(TRIM(CONCAT_WS(' ', NULLIF(p.gelar_depan,''), p.nama_ptk, NULLIF(p.gelar_belakang,''))), ' — ', s.nama_sekolah) AS nama_lengkap
                    FROM ptk p
                    JOIN sekolah s ON s.id = p.sekolah_id
                    WHERE p.status_ptk IN ('Aktif','Pengaktifan Kembali')
                    ORDER BY p.nama_ptk ASC
                ");
            }
            Response::success('Daftar PTK dimuat.', $stmt->fetchAll());

        case 'changes_list':
            Auth::requireRoles(['admin', 'kepala_sekolah'], true);
            $sql = "
                SELECT c.*, s.nama_sekolah, s.npsn, u.nama_lengkap AS pengaju_nama,
                       ua.nama_lengkap AS pemroses_nama
                FROM pengajuan_perubahan_sekolah c
                JOIN sekolah s ON s.id = c.sekolah_id
                JOIN users u ON u.id = c.diajukan_oleh
                LEFT JOIN users ua ON ua.id = c.diproses_oleh
            ";
            $params = [];
            if ($role === 'kepala_sekolah') {
                $sql .= ' WHERE c.sekolah_id = :sid';
                $params['sid'] = (int)($user['sekolah_id'] ?? 0);
            }
            $sql .= ' ORDER BY FIELD(c.status, "pending", "disetujui", "ditolak"), c.created_at DESC';
            $stmt = db()->prepare($sql);
            $stmt->execute($params);
            $items = $stmt->fetchAll();
            foreach ($items as &$it) {
                $it['data_sebelum'] = json_decode((string)$it['data_sebelum'], true) ?: [];
                $it['data_usulan']  = json_decode((string)$it['data_usulan'], true) ?: [];
            }
            Response::success('Daftar pengajuan perubahan sekolah dimuat.', $items);

        default:
            Response::error('Aksi GET tidak dikenali.', 404);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Metode request tidak diizinkan.', 405);
}

Security::requireCsrf();

$allowedDocExt  = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
$allowedDocMime = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

switch ($action) {
    /**
     * Admin: Tambah / Edit Data Sekolah langsung
     * Kepala Sekolah: Save Draft Data Sekolah miliknya (selama is_submitted = 0)
     */
    case 'save':
        Auth::requireRoles(['admin', 'kepala_sekolah'], true);

        $id = $role === 'admin' ? (int)($_POST['id'] ?? 0) : (int)($user['sekolah_id'] ?? 0);
        if ($role === 'kepala_sekolah' && $id <= 0) {
            Response::error('Akun Kepala Sekolah belum terhubung ke unit sekolah.', 422);
        }

        $old = null;
        if ($id > 0) {
            $st = db()->prepare("SELECT * FROM sekolah WHERE id = :id LIMIT 1");
            $st->execute(['id' => $id]);
            $old = $st->fetch();
            if (!$old) {
                Response::error('Data sekolah tidak ditemukan.', 404);
            }
            if ($role === 'kepala_sekolah' && (int)$old['is_submitted'] === 1) {
                Response::error('Data sekolah sudah di-submit dan terkunci. Gunakan fitur Pengajuan Perubahan Data Sekolah.', 403);
            }
        }

        $npsn      = Security::cleanString($_POST['npsn'] ?? '', 20);
        $nss       = Security::cleanString($_POST['nss'] ?? '', 30);
        $nama      = Security::cleanString($_POST['nama_sekolah'] ?? '', 180);
        $akred     = Security::cleanString($_POST['akreditasi'] ?? '', 20);
        $tglAkred  = trim((string)($_POST['tgl_berlaku_akreditasi'] ?? '')) ?: null;
        $noIjin    = Security::cleanString($_POST['no_ijin_operasional'] ?? '', 100);
        $tglIjin   = trim((string)($_POST['tgl_berlaku_ijin_operasional'] ?? '')) ?: null;
        $alamat    = Security::cleanString($_POST['alamat'] ?? '', 500);
        $telp      = Security::cleanString($_POST['no_telepon'] ?? '', 30);
        $kepsekId  = (int)($_POST['kepala_sekolah_ptk_id'] ?? 0) ?: null;

        if ($npsn === '' || $nama === '') {
            Response::error('NPSN dan Nama Sekolah wajib diisi.', 422);
        }

        $dokAkred = $old['dokumen_akreditasi'] ?? null;
        $dokIjin  = $old['dokumen_ijin_operasional'] ?? null;
        $newDokAkred = null;
        $newDokIjin  = null;

        if (isset($_FILES['dokumen_akreditasi']) && ($_FILES['dokumen_akreditasi']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = Security::handleUpload($_FILES['dokumen_akreditasi'], 'dokumen_sekolah', $allowedDocExt, $allowedDocMime, MAX_UPLOAD_DOC_5MB);
            if (!$up['ok']) Response::error('Dokumen Akreditasi: ' . $up['error'], 422);
            $newDokAkred = $up['path'];
            $dokAkred    = $newDokAkred;
        }
        if (isset($_FILES['dokumen_ijin_operasional']) && ($_FILES['dokumen_ijin_operasional']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = Security::handleUpload($_FILES['dokumen_ijin_operasional'], 'dokumen_sekolah', $allowedDocExt, $allowedDocMime, MAX_UPLOAD_DOC_5MB);
            if (!$up['ok']) {
                if ($newDokAkred) Security::deleteUpload($newDokAkred);
                Response::error('Dokumen Ijin Operasional: ' . $up['error'], 422);
            }
            $newDokIjin = $up['path'];
            $dokIjin    = $newDokIjin;
        }

        try {
            if ($id > 0) {
                $stmt = db()->prepare("
                    UPDATE sekolah SET
                        npsn = :npsn, nss = :nss, nama_sekolah = :nama, akreditasi = :akred,
                        tgl_berlaku_akreditasi = :tgl_akred, no_ijin_operasional = :no_ijin,
                        tgl_berlaku_ijin_operasional = :tgl_ijin, alamat = :alamat,
                        no_telepon = :telp, kepala_sekolah_ptk_id = :kepsek_id,
                        dokumen_akreditasi = :dok_akred, dokumen_ijin_operasional = :dok_ijin
                    WHERE id = :id
                ");
                $stmt->execute([
                    'npsn'      => $npsn,
                    'nss'       => $nss ?: null,
                    'nama'      => $nama,
                    'akred'     => $akred ?: null,
                    'tgl_akred' => $tglAkred,
                    'no_ijin'   => $noIjin ?: null,
                    'tgl_ijin'  => $tglIjin,
                    'alamat'    => $alamat ?: null,
                    'telp'      => $telp ?: null,
                    'kepsek_id' => $kepsekId,
                    'dok_akred' => $dokAkred,
                    'dok_ijin'  => $dokIjin,
                    'id'        => $id,
                ]);
                if ($newDokAkred && !empty($old['dokumen_akreditasi'])) Security::deleteUpload($old['dokumen_akreditasi']);
                if ($newDokIjin && !empty($old['dokumen_ijin_operasional'])) Security::deleteUpload($old['dokumen_ijin_operasional']);

                Auth::log('update', 'sekolah', "Simpan data sekolah ID {$id}: {$nama}");
                Response::success('Data sekolah berhasil disimpan.');
            } else {
                Auth::requireRoles(['admin'], true);
                $stmt = db()->prepare("
                    INSERT INTO sekolah (
                        npsn, nss, nama_sekolah, akreditasi, tgl_berlaku_akreditasi,
                        no_ijin_operasional, tgl_berlaku_ijin_operasional, alamat,
                        no_telepon, kepala_sekolah_ptk_id, dokumen_akreditasi, dokumen_ijin_operasional
                    ) VALUES (
                        :npsn, :nss, :nama, :akred, :tgl_akred,
                        :no_ijin, :tgl_ijin, :alamat,
                        :telp, :kepsek_id, :dok_akred, :dok_ijin
                    )
                ");
                $stmt->execute([
                    'npsn'      => $npsn,
                    'nss'       => $nss ?: null,
                    'nama'      => $nama,
                    'akred'     => $akred ?: null,
                    'tgl_akred' => $tglAkred,
                    'no_ijin'   => $noIjin ?: null,
                    'tgl_ijin'  => $tglIjin,
                    'alamat'    => $alamat ?: null,
                    'telp'      => $telp ?: null,
                    'kepsek_id' => $kepsekId,
                    'dok_akred' => $dokAkred,
                    'dok_ijin'  => $dokIjin,
                ]);
                Auth::log('create', 'sekolah', "Tambah sekolah baru: {$nama} ({$npsn})");
                Response::success('Data sekolah baru berhasil ditambahkan.');
            }
        } catch (PDOException $e) {
            if ($newDokAkred) Security::deleteUpload($newDokAkred);
            if ($newDokIjin) Security::deleteUpload($newDokIjin);
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                Response::error("NPSN '{$npsn}' sudah terdaftar di sistem.", 422);
            }
            Response::error('Gagal menyimpan data sekolah.', 500);
        }

    /**
     * Kepala Sekolah: Submit & Kunci Data Sekolah secara permanen
     */
    case 'submit_lock':
        Auth::requireRoles(['kepala_sekolah'], true);
        $sid = (int)($user['sekolah_id'] ?? 0);
        if ($sid <= 0) Response::error('Unit sekolah tidak ditemukan.', 422);

        $st = db()->prepare("SELECT id, is_submitted, nama_sekolah FROM sekolah WHERE id = :id LIMIT 1");
        $st->execute(['id' => $sid]);
        $s = $st->fetch();
        if (!$s) Response::error('Data sekolah tidak ditemukan.', 404);
        if ((int)$s['is_submitted'] === 1) {
            Response::error('Data sekolah sudah pernah di-submit.', 422);
        }

        $upd = db()->prepare("UPDATE sekolah SET is_submitted = 1, submitted_at = NOW() WHERE id = :id");
        $upd->execute(['id' => $sid]);
        Auth::log('submit_lock', 'sekolah', "Submit & kunci data sekolah: {$s['nama_sekolah']}");
        Response::success('Data sekolah berhasil di-submit dan sekarang terkunci. Untuk perubahan selanjutnya silakan ajukan perubahan ke Admin Yayasan.');

    /**
     * Admin: Buka kunci sekolah (opsional bantu admin)
     */
    case 'toggle_lock':
        Auth::requireRoles(['admin'], true);
        $id = (int)($_POST['id'] ?? 0);
        $lock = ((int)($_POST['is_submitted'] ?? 0)) === 1 ? 1 : 0;
        $upd = db()->prepare("UPDATE sekolah SET is_submitted = :l, submitted_at = IF(:l2 = 1, NOW(), NULL) WHERE id = :id");
        $upd->execute(['l' => $lock, 'l2' => $lock, 'id' => $id]);
        Auth::log('toggle_lock', 'sekolah', "Set lock={$lock} sekolah ID {$id}");
        Response::success($lock ? 'Data sekolah dikunci.' : 'Kunci data sekolah dibuka.');

    /**
     * Kepala Sekolah: Ajukan Perubahan Data Sekolah dengan alasan (saat terkunci)
     */
    case 'request_change':
        Auth::requireRoles(['kepala_sekolah'], true);
        $sid = (int)($user['sekolah_id'] ?? 0);
        if ($sid <= 0) Response::error('Unit sekolah tidak ditemukan.', 422);

        $alasan = Security::cleanString($_POST['alasan'] ?? '', 1000);
        if ($alasan === '') {
            Response::error('Alasan pengajuan perubahan data sekolah wajib diisi.', 422);
        }

        $st = db()->prepare("SELECT * FROM sekolah WHERE id = :id LIMIT 1");
        $st->execute(['id' => $sid]);
        $current = $st->fetch();
        if (!$current) Response::error('Data sekolah tidak ditemukan.', 404);

        $fields = [
            'npsn', 'nss', 'nama_sekolah', 'akreditasi', 'tgl_berlaku_akreditasi',
            'no_ijin_operasional', 'tgl_berlaku_ijin_operasional', 'alamat', 'no_telepon', 'kepala_sekolah_ptk_id'
        ];
        $before = [];
        $usulan = [];
        foreach ($fields as $f) {
            $oldVal = $current[$f] ?? null;
            $newVal = isset($_POST[$f]) ? trim((string)$_POST[$f]) : null;
            if ($newVal === '') $newVal = null;
            if ($f === 'kepala_sekolah_ptk_id') {
                $newVal = $newVal ? (int)$newVal : null;
                $oldVal = $oldVal ? (int)$oldVal : null;
            }
            if ((string)$oldVal !== (string)$newVal) {
                $before[$f] = $oldVal;
                $usulan[$f] = $newVal;
            }
        }

        // Upload dokumen baru jika ada
        if (isset($_FILES['dokumen_akreditasi']) && ($_FILES['dokumen_akreditasi']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = Security::handleUpload($_FILES['dokumen_akreditasi'], 'dokumen_sekolah', $allowedDocExt, $allowedDocMime, MAX_UPLOAD_DOC_5MB);
            if (!$up['ok']) Response::error('Dokumen Akreditasi: ' . $up['error'], 422);
            $before['dokumen_akreditasi'] = $current['dokumen_akreditasi'];
            $usulan['dokumen_akreditasi'] = $up['path'];
        }
        if (isset($_FILES['dokumen_ijin_operasional']) && ($_FILES['dokumen_ijin_operasional']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = Security::handleUpload($_FILES['dokumen_ijin_operasional'], 'dokumen_sekolah', $allowedDocExt, $allowedDocMime, MAX_UPLOAD_DOC_5MB);
            if (!$up['ok']) Response::error('Dokumen Ijin Operasional: ' . $up['error'], 422);
            $before['dokumen_ijin_operasional'] = $current['dokumen_ijin_operasional'];
            $usulan['dokumen_ijin_operasional'] = $up['path'];
        }

        if (empty($usulan)) {
            Response::error('Tidak ada perubahan data yang terdeteksi. Ubah minimal satu kolom data terlebih dahulu.', 422);
        }

        $ins = db()->prepare("
            INSERT INTO pengajuan_perubahan_sekolah (sekolah_id, diajukan_oleh, data_sebelum, data_usulan, alasan, status)
            VALUES (:sid, :uid, :bef, :usu, :als, 'pending')
        ");
        $ins->execute([
            'sid' => $sid,
            'uid' => $user['id'],
            'bef' => json_encode($before, JSON_UNESCAPED_UNICODE),
            'usu' => json_encode($usulan, JSON_UNESCAPED_UNICODE),
            'als' => $alasan,
        ]);

        Auth::log('request_change', 'sekolah', "Pengajuan perubahan sekolah ID {$sid}: {$alasan}");
        Response::success('Pengajuan perubahan data sekolah berhasil dikirim ke Admin Yayasan.');

    /**
     * Admin: Approval (Setujui / Tolak) Pengajuan Perubahan Data Sekolah
     */
    case 'approve_change':
        Auth::requireRoles(['admin'], true);
        $changeId = (int)($_POST['change_id'] ?? 0);
        $decision = $_POST['decision'] ?? '';
        $catatan  = Security::cleanString($_POST['catatan_admin'] ?? '', 500);

        if ($changeId <= 0 || !in_array($decision, ['disetujui', 'ditolak'], true)) {
            Response::error('Parameter persetujuan tidak valid.', 422);
        }

        $st = db()->prepare("SELECT * FROM pengajuan_perubahan_sekolah WHERE id = :id LIMIT 1");
        $st->execute(['id' => $changeId]);
        $req = $st->fetch();
        if (!$req) Response::error('Data pengajuan tidak ditemukan.', 404);
        if ($req['status'] !== 'pending') Response::error('Pengajuan ini sudah diproses sebelumnya.', 422);

        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($decision === 'disetujui') {
                $usulan = json_decode((string)$req['data_usulan'], true) ?: [];
                $allowedCols = [
                    'npsn', 'nss', 'nama_sekolah', 'akreditasi', 'tgl_berlaku_akreditasi',
                    'no_ijin_operasional', 'tgl_berlaku_ijin_operasional', 'alamat',
                    'no_telepon', 'kepala_sekolah_ptk_id', 'dokumen_akreditasi', 'dokumen_ijin_operasional'
                ];
                $sets = [];
                $params = ['sid' => $req['sekolah_id']];
                foreach ($usulan as $col => $val) {
                    if (in_array($col, $allowedCols, true)) {
                        $sets[] = "`{$col}` = :{$col}";
                        $params[$col] = $val;
                    }
                }
                if (!empty($sets)) {
                    $updSek = $pdo->prepare("UPDATE sekolah SET " . implode(', ', $sets) . " WHERE id = :sid");
                    $updSek->execute($params);
                }
            }

            $updReq = $pdo->prepare("
                UPDATE pengajuan_perubahan_sekolah
                SET status = :st, catatan_admin = :cat, diproses_oleh = :uid, diproses_at = NOW()
                WHERE id = :id
            ");
            $updReq->execute([
                'st'  => $decision,
                'cat' => $catatan ?: null,
                'uid' => $user['id'],
                'id'  => $changeId,
            ]);

            $pdo->commit();
            Auth::log('approve_change_' . $decision, 'sekolah', "Pengajuan #{$changeId} {$decision}");
            Response::success($decision === 'disetujui'
                ? 'Pengajuan perubahan disetujui dan data sekolah telah diperbarui.'
                : 'Pengajuan perubahan ditolak.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            Response::error('Gagal memproses persetujuan: ' . $e->getMessage(), 500);
        }

    case 'delete':
        Auth::requireRoles(['admin'], true);
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) Response::error('ID tidak valid.', 422);

        $chk = db()->prepare("SELECT COUNT(*) FROM ptk WHERE sekolah_id = :id");
        $chk->execute(['id' => $id]);
        if ((int)$chk->fetchColumn() > 0) {
            Response::error('Sekolah tidak dapat dihapus karena masih memiliki data PTK terdaftar.', 422);
        }

        $old = db()->prepare("SELECT nama_sekolah, dokumen_akreditasi, dokumen_ijin_operasional FROM sekolah WHERE id = :id");
        $old->execute(['id' => $id]);
        $row = $old->fetch();
        if (!$row) Response::error('Sekolah tidak ditemukan.', 404);

        db()->prepare("DELETE FROM sekolah WHERE id = :id")->execute(['id' => $id]);
        Security::deleteUpload($row['dokumen_akreditasi']);
        Security::deleteUpload($row['dokumen_ijin_operasional']);
        Auth::log('delete', 'sekolah', "Hapus sekolah: {$row['nama_sekolah']}");
        Response::success('Data sekolah berhasil dihapus.');

    case 'import':
        Auth::requireRoles(['admin'], true);
        $rows = json_decode((string)($_POST['rows'] ?? '[]'), true);
        if (!is_array($rows) || empty($rows)) {
            Response::error('Tidak ada data sekolah untuk diimpor.', 422);
        }

        $pdo = db();
        $pdo->beginTransaction();
        $inserted = 0;
        $skipped  = 0;
        try {
            $stmt = $pdo->prepare("
                INSERT IGNORE INTO sekolah (
                    npsn, nss, nama_sekolah, akreditasi, tgl_berlaku_akreditasi,
                    no_ijin_operasional, tgl_berlaku_ijin_operasional, alamat, no_telepon
                ) VALUES (
                    :npsn, :nss, :nama, :akred, :tgl_akred,
                    :no_ijin, :tgl_ijin, :alamat, :telp
                )
            ");
            foreach ($rows as $r) {
                $npsn = Security::cleanString($r['npsn'] ?? '', 20);
                $nama = Security::cleanString($r['nama_sekolah'] ?? '', 180);
                if ($npsn === '' || $nama === '') continue;

                $tglA = trim((string)($r['tgl_berlaku_akreditasi'] ?? '')) ?: null;
                $tglI = trim((string)($r['tgl_berlaku_ijin_operasional'] ?? '')) ?: null;
                $stmt->execute([
                    'npsn'      => $npsn,
                    'nss'       => Security::cleanString($r['nss'] ?? '', 30) ?: null,
                    'nama'      => $nama,
                    'akred'     => Security::cleanString($r['akreditasi'] ?? '', 20) ?: null,
                    'tgl_akred' => ($tglA && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglA)) ? $tglA : null,
                    'no_ijin'   => Security::cleanString($r['no_ijin_operasional'] ?? '', 100) ?: null,
                    'tgl_ijin'  => ($tglI && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglI)) ? $tglI : null,
                    'alamat'    => Security::cleanString($r['alamat'] ?? '', 500) ?: null,
                    'telp'      => Security::cleanString($r['no_telepon'] ?? '', 30) ?: null,
                ]);
                if ($stmt->rowCount() > 0) $inserted++; else $skipped++;
            }
            $pdo->commit();
            Auth::log('import', 'sekolah', "Impor {$inserted} sekolah baru, {$skipped} duplikat dilewati");
            Response::success("Impor sekolah selesai: {$inserted} baru ditambahkan, {$skipped} duplikat dilewati.");
        } catch (Throwable $e) {
            $pdo->rollBack();
            Response::error('Gagal melakukan impor data sekolah.', 500);
        }

    default:
        Response::error('Aksi tidak dikenali.', 404);
}
