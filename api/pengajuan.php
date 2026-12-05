<?php
declare(strict_types=1);

define('IS_API', true);
require_once dirname(__DIR__) . '/core/bootstrap.php';

Auth::requireLogin(true);

$user   = Auth::user();
$role   = Auth::role();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

$allowedDocExt  = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
$allowedDocMime = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
$allowedImgExt  = ['jpg', 'jpeg', 'png', 'webp'];
$allowedImgMime = ['image/jpeg', 'image/png', 'image/webp'];

function fileUrlOrNull(?string $path): ?string
{
    return !empty($path) ? UPLOAD_URL . '/' . ltrim((string)$path, '/') : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    switch ($action) {
        case 'init':
            $pdo = db();
            $data = [
                'sekolah'            => $role === 'admin' ? $pdo->query("SELECT id, npsn, nama_sekolah FROM sekolah ORDER BY nama_sekolah ASC")->fetchAll() : [],
                'pendidikan'         => $pdo->query("SELECT id, nama FROM ref_pendidikan ORDER BY urutan ASC, nama ASC")->fetchAll(),
                'universitas'        => $pdo->query("SELECT id, nama FROM ref_universitas ORDER BY nama ASC")->fetchAll(),
                'prodi'              => $pdo->query("SELECT id, nama FROM ref_prodi ORDER BY nama ASC")->fetchAll(),
                'bank'               => $pdo->query("SELECT id, nama FROM ref_bank ORDER BY nama ASC")->fetchAll(),
                'tupoksi'            => $pdo->query("SELECT id, nama, is_guru FROM ref_tupoksi ORDER BY is_guru DESC, nama ASC")->fetchAll(),
                'status_kepegawaian' => $pdo->query("SELECT id, nama, kode FROM ref_status_kepegawaian ORDER BY id ASC")->fetchAll(),
                'kop_surat'          => $pdo->query("SELECT id, nama_kop, tahun_awal, tahun_akhir FROM kop_surat ORDER BY tahun_akhir DESC, id DESC")->fetchAll(),
                'my_sks'             => [],
                'school_ptks'        => [],
            ];
            if (!empty($user['ptk_id'])) {
                $st = $pdo->prepare("SELECT id, jenis_sk, nomor_sk, tmt_sk, tst_sk FROM sk_tugas WHERE ptk_id = :pid ORDER BY id DESC");
                $st->execute(['pid' => $user['ptk_id']]);
                $data['my_sks'] = $st->fetchAll();
            }
            if ($role === 'kepala_sekolah' && !empty($user['sekolah_id'])) {
                $st = $pdo->prepare("SELECT id, nik, nama_ptk, tempat_lahir, tanggal_lahir, alamat_kk, no_hp_aktif, email_pribadi, tmt FROM ptk WHERE sekolah_id = :sid ORDER BY nama_ptk ASC");
                $st->execute(['sid' => $user['sekolah_id']]);
                $data['school_ptks'] = $st->fetchAll();
            }
            Response::success('Init pengajuan dimuat.', $data);

        /**
         * A. Daftar Pengajuan Tambah PTK
         */
        case 'tambah_ptk_list':
            Auth::requireRoles(['admin', 'kepala_sekolah'], true);
            $sid = (int)($_GET['sekolah_id'] ?? 0);
            $stf = trim((string)($_GET['status'] ?? ''));

            $sql = "
                SELECT p.*, s.nama_sekolah, u.nama_lengkap AS pengaju_nama,
                       sk.id AS sk0_id, sk.nomor_sk AS sk0_nomor
                FROM pengajuan_tambah_ptk p
                JOIN sekolah s ON s.id = p.sekolah_id
                JOIN users u ON u.id = p.diajukan_oleh
                LEFT JOIN sk_tugas sk ON sk.ptk_id = p.ptk_created_id AND sk.jenis_sk = 'sk_0_tahun'
            ";
            $where = [];
            $params = [];
            if ($role === 'kepala_sekolah') {
                $where[] = 'p.sekolah_id = :sid';
                $params['sid'] = (int)($user['sekolah_id'] ?? 0);
            } else {
                $where[] = "p.status <> 'draft'";
                if ($sid > 0) {
                    $where[] = 'p.sekolah_id = :sid';
                    $params['sid'] = $sid;
                }
            }
            if ($stf !== '') {
                $where[] = 'p.status = :st';
                $params['st'] = $stf;
            }
            if (!empty($where)) $sql .= ' WHERE ' . implode(' AND ', $where);
            $sql .= ' ORDER BY FIELD(p.status, "submitted", "draft", "ditolak", "disetujui"), p.id DESC';

            $stmt = db()->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();
            foreach ($rows as &$r) {
                $r['data_ptk']  = json_decode((string)$r['data_ptk_json'], true) ?: [];
                $r['foto_url']  = fileUrlOrNull($r['foto_path']);
                $r['surat_url'] = fileUrlOrNull($r['surat_pengajuan_path']);
            }
            Response::success('Daftar pengajuan Tambah PTK dimuat.', $rows);

        /**
         * B. Daftar Pengajuan Tambah PTK ke DAPODIK
         */
        case 'dapodik_list':
            Auth::requireRoles(['admin', 'kepala_sekolah'], true);
            $sid = (int)($_GET['sekolah_id'] ?? 0);

            $sql = "
                SELECT d.*, s.nama_sekolah, s.npsn, u.nama_lengkap AS pengaju_nama
                FROM pengajuan_dapodik d
                JOIN sekolah s ON s.id = d.sekolah_id
                JOIN users u ON u.id = d.diajukan_oleh
            ";
            $where = [];
            $params = [];
            if ($role === 'kepala_sekolah') {
                $where[] = 'd.sekolah_id = :sid';
                $params['sid'] = (int)($user['sekolah_id'] ?? 0);
            } else {
                $where[] = "d.status <> 'draft'";
                if ($sid > 0) {
                    $where[] = 'd.sekolah_id = :sid';
                    $params['sid'] = $sid;
                }
            }
            if (!empty($where)) $sql .= ' WHERE ' . implode(' AND ', $where);
            $sql .= ' ORDER BY FIELD(d.status, "submitted", "diproses", "draft", "ditolak", "selesai"), d.id DESC';

            $stmt = db()->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();
            foreach ($rows as &$r) {
                $r['verval']    = json_decode((string)$r['data_verval_json'], true) ?: [];
                $r['surat_url'] = fileUrlOrNull($r['surat_permohonan_path']);
                $r['skpbm_url'] = fileUrlOrNull($r['skpbm_path']);
            }
            Response::success('Daftar pengajuan DAPODIK dimuat.', $rows);

        /**
         * C. Daftar Pengajuan Perbaikan SK
         */
        case 'perbaikan_list':
            $sid = (int)($_GET['sekolah_id'] ?? 0);
            $sql = "
                SELECT pb.*, p.nik, p.niy, p.nama_ptk, p.gelar_depan, p.gelar_belakang,
                       s.nama_sekolah,
                       sk1.nomor_sk AS sk_asal_nomor,
                       sk2.nomor_sk AS sk_baru_nomor
                FROM pengajuan_perbaikan_sk pb
                JOIN ptk p ON p.id = pb.ptk_id
                JOIN sekolah s ON s.id = pb.sekolah_id
                LEFT JOIN sk_tugas sk1 ON sk1.id = pb.sk_asal_id
                LEFT JOIN sk_tugas sk2 ON sk2.id = pb.sk_baru_id
            ";
            $where = [];
            $params = [];
            if ($role === 'ptk') {
                $where[] = 'pb.ptk_id = :pid';
                $params['pid'] = (int)($user['ptk_id'] ?? 0);
            } elseif ($role === 'kepala_sekolah') {
                $where[] = 'pb.sekolah_id = :sid';
                $params['sid'] = (int)($user['sekolah_id'] ?? 0);
            } elseif ($sid > 0) {
                $where[] = 'pb.sekolah_id = :sid';
                $params['sid'] = $sid;
            }
            if (!empty($where)) $sql .= ' WHERE ' . implode(' AND ', $where);
            $sql .= ' ORDER BY FIELD(pb.status, "submitted_ptk", "approved_kepsek", "sk_terbit", "rejected_kepsek", "rejected_admin"), pb.id DESC';

            $stmt = db()->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();
            foreach ($rows as &$r) {
                $r['nama_gelar'] = trim(($r['gelar_depan'] ? $r['gelar_depan'] . ' ' : '') . $r['nama_ptk'] . ($r['gelar_belakang'] ? ', ' . $r['gelar_belakang'] : ''));
                $r['file_sk_salah_url'] = fileUrlOrNull($r['file_sk_salah_path']);
            }
            Response::success('Daftar pengajuan Perbaikan SK dimuat.', $rows);

        default:
            Response::error('Aksi GET tidak dikenali.', 404);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Metode tidak diizinkan.', 405);
}

Security::requireCsrf();

switch ($action) {
    /**
     * A1. Kepala Sekolah: Save / Submit Pengajuan Tambah PTK (bisa edit ulang jika ditolak!)
     */
    case 'tambah_ptk_save':
        Auth::requireRoles(['kepala_sekolah'], true);
        $sid = (int)($user['sekolah_id'] ?? 0);
        if ($sid <= 0) Response::error('Akun belum terhubung ke unit sekolah.', 422);

        $id     = (int)($_POST['id'] ?? 0);
        $submit = ((int)($_POST['do_submit'] ?? 0)) === 1;

        $old = null;
        if ($id > 0) {
            $st = db()->prepare("SELECT * FROM pengajuan_tambah_ptk WHERE id = :id AND sekolah_id = :sid LIMIT 1");
            $st->execute(['id' => $id, 'sid' => $sid]);
            $old = $st->fetch();
            if (!$old) Response::error('Pengajuan tidak ditemukan.', 404);
            if (!in_array($old['status'], ['draft', 'ditolak'], true)) {
                Response::error('Pengajuan yang sudah disubmit/disetujui tidak dapat diedit.', 422);
            }
        }

        $nik  = Security::cleanString($_POST['nik'] ?? '', 20);
        $nama = Security::cleanString($_POST['nama_ptk'] ?? '', 150);
        if ($nik === '' || $nama === '') {
            Response::error('NIK dan Nama PTK wajib diisi.', 422);
        }

        $dataPtk = [
            'nik'                   => $nik,
            'nama_ptk'              => $nama,
            'tempat_lahir'          => Security::cleanString($_POST['tempat_lahir'] ?? '', 100),
            'tanggal_lahir'         => trim((string)($_POST['tanggal_lahir'] ?? '')) ?: null,
            'pendidikan_id'         => (int)($_POST['pendidikan_id'] ?? 0) ?: null,
            'universitas_id'        => (int)($_POST['universitas_id'] ?? 0) ?: null,
            'prodi_id'              => (int)($_POST['prodi_id'] ?? 0) ?: null,
            'tupoksi_id'            => (int)($_POST['tupoksi_id'] ?? 0) ?: null,
            'status_kepegawaian_id' => (int)($_POST['status_kepegawaian_id'] ?? 0) ?: null,
            'tmt'                   => trim((string)($_POST['tmt'] ?? '')) ?: date('Y-m-d'),
            'alamat_kk'             => Security::cleanString($_POST['alamat_kk'] ?? '', 500),
            'alamat_domisili'       => Security::cleanString($_POST['alamat_domisili'] ?? '', 500),
            'bank_id'               => (int)($_POST['bank_id'] ?? 0) ?: null,
            'no_rekening'           => Security::cleanString($_POST['no_rekening'] ?? '', 50),
            'no_hp_aktif'           => Security::cleanString($_POST['no_hp_aktif'] ?? '', 25),
            'no_hp_wa'              => Security::cleanString($_POST['no_hp_wa'] ?? '', 25),
        ];

        $fotoPath  = $old['foto_path'] ?? null;
        $suratPath = $old['surat_pengajuan_path'] ?? null;
        $newFoto = null;
        $newSurat = null;

        if (isset($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = Security::handleUpload($_FILES['foto'], 'foto_ptk', $allowedImgExt, $allowedImgMime, MAX_UPLOAD_IMAGE);
            if (!$up['ok']) Response::error('Foto PTK: ' . $up['error'], 422);
            $newFoto  = $up['path'];
            $fotoPath = $newFoto;
        }
        if (isset($_FILES['surat_pengajuan']) && ($_FILES['surat_pengajuan']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = Security::handleUpload($_FILES['surat_pengajuan'], 'pengajuan', $allowedDocExt, $allowedDocMime, MAX_UPLOAD_IMAGE);
            if (!$up['ok']) {
                if ($newFoto) Security::deleteUpload($newFoto);
                Response::error('Surat Pengajuan: ' . $up['error'], 422);
            }
            $newSurat  = $up['path'];
            $suratPath = $newSurat;
        }

        if ($submit && empty($suratPath)) {
            Response::error('Surat Pengajuan wajib diunggah sebelum Submit.', 422);
        }

        $status = $submit ? 'submitted' : 'draft';
        $json = json_encode($dataPtk, JSON_UNESCAPED_UNICODE);

        if ($id > 0) {
            db()->prepare("
                UPDATE pengajuan_tambah_ptk
                SET data_ptk_json = :j, foto_path = :fp, surat_pengajuan_path = :sp, status = :st
                WHERE id = :id
            ")->execute(['j' => $json, 'fp' => $fotoPath, 'sp' => $suratPath, 'st' => $status, 'id' => $id]);
            if ($newFoto && !empty($old['foto_path'])) Security::deleteUpload($old['foto_path']);
            if ($newSurat && !empty($old['surat_pengajuan_path'])) Security::deleteUpload($old['surat_pengajuan_path']);
        } else {
            db()->prepare("
                INSERT INTO pengajuan_tambah_ptk (sekolah_id, diajukan_oleh, data_ptk_json, foto_path, surat_pengajuan_path, status)
                VALUES (:sid, :uid, :j, :fp, :sp, :st)
            ")->execute(['sid' => $sid, 'uid' => $user['id'], 'j' => $json, 'fp' => $fotoPath, 'sp' => $suratPath, 'st' => $status]);
        }

        Auth::log('tambah_ptk_' . $status, 'pengajuan', "Pengajuan Tambah PTK: {$nama}");
        Response::success($submit
            ? 'Pengajuan Tambah PTK berhasil di-submit ke Admin Yayasan.'
            : 'Draft Pengajuan Tambah PTK berhasil disimpan.');

    /**
     * A2. Admin: Approval Pengajuan Tambah PTK (Checkbox) -> Jika diterima auto masuk Data PTK & antrean SK 0 Tahun!
     */
    case 'tambah_ptk_approve':
        Auth::requireRoles(['admin'], true);
        $ids      = json_decode((string)($_POST['ids'] ?? '[]'), true);
        $decision = $_POST['decision'] ?? '';
        $catatan  = Security::cleanString($_POST['catatan_admin'] ?? '', 500);

        if (!is_array($ids) || empty($ids) || !in_array($decision, ['disetujui', 'ditolak'], true)) {
            Response::error('Pilih pengajuan dan keputusan yang valid.', 422);
        }

        $pdo = db();
        $pdo->beginTransaction();
        $processed = 0;
        try {
            $sel = $pdo->prepare("SELECT * FROM pengajuan_tambah_ptk WHERE id = :id LIMIT 1");
            $tupSt = $pdo->prepare("SELECT is_guru FROM ref_tupoksi WHERE id = :id LIMIT 1");
            $insPtk = $pdo->prepare("
                INSERT INTO ptk (
                    sekolah_id, nik, nama_ptk, tempat_lahir, tanggal_lahir,
                    pendidikan_id, universitas_id, prodi_id, tupoksi_id, status_kepegawaian_id,
                    tmt, tanggal_pensiun, alamat_kk, alamat_domisili, bank_id, no_rekening,
                    no_hp_aktif, no_hp_wa, foto, status_ptk
                ) VALUES (
                    :sid, :nik, :nama, :tmp, :tgl,
                    :pend, :univ, :prodi, :tup, :stpeg,
                    :tmt, :pens, :akk, :adom, :bank, :rek,
                    :hpa, :hpw, :foto, 'Aktif'
                )
            ");

            foreach ($ids as $rawId) {
                $sel->execute(['id' => (int)$rawId]);
                $req = $sel->fetch();
                if (!$req || $req['status'] !== 'submitted') continue;

                $createdPtkId = null;
                if ($decision === 'disetujui') {
                    $d = json_decode((string)$req['data_ptk_json'], true) ?: [];
                    $isGuru = false;
                    if (!empty($d['tupoksi_id'])) {
                        $tupSt->execute(['id' => (int)$d['tupoksi_id']]);
                        $isGuru = ((int)$tupSt->fetchColumn()) === 1;
                    }
                    $tglPens = Helpers::hitungTanggalPensiun($d['tanggal_lahir'] ?? null, $isGuru);

                    // Pastikan NIK belum ada
                    $chkNik = $pdo->prepare("SELECT id FROM ptk WHERE nik = :nik LIMIT 1");
                    $chkNik->execute(['nik' => $d['nik'] ?? '']);
                    if ($chkNik->fetch()) {
                        $pdo->rollBack();
                        Response::error("NIK {$d['nik']} ({$d['nama_ptk']}) sudah terdaftar di Data PTK.", 422);
                    }

                    $insPtk->execute([
                        'sid'   => $req['sekolah_id'],
                        'nik'   => $d['nik'] ?? '',
                        'nama'  => $d['nama_ptk'] ?? '',
                        'tmp'   => ($d['tempat_lahir'] ?? '') ?: null,
                        'tgl'   => $d['tanggal_lahir'] ?? null,
                        'pend'  => $d['pendidikan_id'] ?? null,
                        'univ'  => $d['universitas_id'] ?? null,
                        'prodi' => $d['prodi_id'] ?? null,
                        'tup'   => $d['tupoksi_id'] ?? null,
                        'stpeg' => $d['status_kepegawaian_id'] ?? null,
                        'tmt'   => $d['tmt'] ?? date('Y-m-d'),
                        'pens'  => $tglPens,
                        'akk'   => ($d['alamat_kk'] ?? '') ?: null,
                        'adom'  => ($d['alamat_domisili'] ?? '') ?: null,
                        'bank'  => $d['bank_id'] ?? null,
                        'rek'   => ($d['no_rekening'] ?? '') ?: null,
                        'hpa'   => ($d['no_hp_aktif'] ?? '') ?: null,
                        'hpw'   => ($d['no_hp_wa'] ?? '') ?: null,
                        'foto'  => $req['foto_path'],
                    ]);
                    $createdPtkId = (int)$pdo->lastInsertId();
                }

                $pdo->prepare("
                    UPDATE pengajuan_tambah_ptk
                    SET status = :st, catatan_admin = :cat, ptk_created_id = :pid, diproses_oleh = :uid, diproses_at = NOW()
                    WHERE id = :id
                ")->execute([
                    'st'  => $decision,
                    'cat' => $catatan ?: null,
                    'pid' => $createdPtkId,
                    'uid' => $user['id'],
                    'id'  => $req['id'],
                ]);
                $processed++;
            }

            $pdo->commit();
            Auth::log('tambah_ptk_' . $decision, 'pengajuan', "Admin memproses {$processed} pengajuan Tambah PTK -> {$decision}");
            Response::success($decision === 'disetujui'
                ? "{$processed} pengajuan DISETUJUI! PTK otomatis masuk ke Data PTK & antrean Penerbitan SK 0 Tahun."
                : "{$processed} pengajuan DITOLAK. Kepala Sekolah dapat mengedit & mengajukan ulang.");
        } catch (Throwable $e) {
            $pdo->rollBack();
            Response::error('Gagal memproses pengajuan Tambah PTK: ' . $e->getMessage(), 500);
        }

    /**
     * B1. Kepala Sekolah: Save / Submit Pengajuan Tambah PTK ke DAPODIK (Format Verval PTK + SKPBM maks 1 MB)
     */
    case 'dapodik_save':
        Auth::requireRoles(['kepala_sekolah'], true);
        $sid = (int)($user['sekolah_id'] ?? 0);
        if ($sid <= 0) Response::error('Unit sekolah tidak ditemukan.', 422);

        $id     = (int)($_POST['id'] ?? 0);
        $submit = ((int)($_POST['do_submit'] ?? 0)) === 1;

        $old = null;
        if ($id > 0) {
            $st = db()->prepare("SELECT * FROM pengajuan_dapodik WHERE id = :id AND sekolah_id = :sid LIMIT 1");
            $st->execute(['id' => $id, 'sid' => $sid]);
            $old = $st->fetch();
            if (!$old) Response::error('Data pengajuan DAPODIK tidak ditemukan.', 404);
            if (!in_array($old['status'], ['draft', 'ditolak'], true)) {
                Response::error('Pengajuan yang sudah dikirim tidak dapat diedit.', 422);
            }
        }

        $vervalFields = [
            'nik', 'nama_ptk', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'nama_ibu_kandung',
            'agama', 'kewarganegaraan', 'status_perkawinan', 'alamat_jalan', 'rt_rw',
            'desa_kelurahan', 'kecamatan', 'kabupaten_kota', 'kode_pos', 'no_hp', 'email',
            'jenis_ptk', 'status_kepegawaian', 'sk_pengangkatan', 'tmt_pengangkatan',
            'lembaga_pengangkat', 'sumber_gaji', 'nuptk'
        ];
        $verval = [];
        foreach ($vervalFields as $f) {
            $verval[$f] = Security::cleanString($_POST[$f] ?? '', 200);
        }
        if ($verval['nik'] === '' || $verval['nama_ptk'] === '' || $verval['nama_ibu_kandung'] === '') {
            Response::error('NIK, Nama PTK, dan Nama Ibu Kandung wajib diisi sesuai format Verval PTK.', 422);
        }

        $suratPath = $old['surat_permohonan_path'] ?? null;
        $skpbmPath = $old['skpbm_path'] ?? null;
        $newSurat = null;
        $newSkpbm = null;

        if (isset($_FILES['surat_permohonan']) && ($_FILES['surat_permohonan']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = Security::handleUpload($_FILES['surat_permohonan'], 'pengajuan', $allowedDocExt, $allowedDocMime, MAX_UPLOAD_IMAGE);
            if (!$up['ok']) Response::error('Surat Permohonan: ' . $up['error'], 422);
            $newSurat  = $up['path'];
            $suratPath = $newSurat;
        }
        if (isset($_FILES['skpbm']) && ($_FILES['skpbm']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            // Ketat maksimal 1 MB sesuai guideline!
            $up = Security::handleUpload($_FILES['skpbm'], 'pengajuan', $allowedDocExt, $allowedDocMime, MAX_UPLOAD_DOC_1MB);
            if (!$up['ok']) {
                if ($newSurat) Security::deleteUpload($newSurat);
                Response::error('SKPBM 3 Tahun Terakhir (maks. 1 MB): ' . $up['error'], 422);
            }
            $newSkpbm  = $up['path'];
            $skpbmPath = $newSkpbm;
        }

        if ($submit && (empty($suratPath) || empty($skpbmPath))) {
            Response::error('Surat Permohonan dan SKPBM 3 Tahun Terakhir (maks. 1 MB) wajib diunggah sebelum Submit.', 422);
        }

        $status = $submit ? 'submitted' : 'draft';
        $ptkId  = (int)($_POST['ptk_id'] ?? 0) ?: null;
        $json   = json_encode($verval, JSON_UNESCAPED_UNICODE);

        if ($id > 0) {
            db()->prepare("
                UPDATE pengajuan_dapodik
                SET ptk_id = :pid, data_verval_json = :j, surat_permohonan_path = :sp, skpbm_path = :sk, status = :st
                WHERE id = :id
            ")->execute(['pid' => $ptkId, 'j' => $json, 'sp' => $suratPath, 'sk' => $skpbmPath, 'st' => $status, 'id' => $id]);
            if ($newSurat && !empty($old['surat_permohonan_path'])) Security::deleteUpload($old['surat_permohonan_path']);
            if ($newSkpbm && !empty($old['skpbm_path'])) Security::deleteUpload($old['skpbm_path']);
        } else {
            db()->prepare("
                INSERT INTO pengajuan_dapodik (sekolah_id, diajukan_oleh, ptk_id, data_verval_json, surat_permohonan_path, skpbm_path, status)
                VALUES (:sid, :uid, :pid, :j, :sp, :sk, :st)
            ")->execute(['sid' => $sid, 'uid' => $user['id'], 'pid' => $ptkId, 'j' => $json, 'sp' => $suratPath, 'sk' => $skpbmPath, 'st' => $status]);
        }

        Auth::log('dapodik_' . $status, 'pengajuan', "Pengajuan Verval DAPODIK: {$verval['nama_ptk']}");
        Response::success($submit
            ? 'Pengajuan Tambah PTK ke DAPODIK berhasil di-submit ke Admin Yayasan.'
            : 'Draft pengajuan DAPODIK berhasil disimpan.');

    /**
     * B2. Admin: Update Status Pengajuan DAPODIK
     */
    case 'dapodik_status':
        Auth::requireRoles(['admin'], true);
        $id     = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        $catatan = Security::cleanString($_POST['catatan_admin'] ?? '', 500);
        if ($id <= 0 || !in_array($status, ['diproses', 'selesai', 'ditolak'], true)) {
            Response::error('Status tidak valid.', 422);
        }
        db()->prepare("UPDATE pengajuan_dapodik SET status = :st, catatan_admin = :cat WHERE id = :id")
            ->execute(['st' => $status, 'cat' => $catatan ?: null, 'id' => $id]);
        Response::success('Status pengajuan DAPODIK diperbarui menjadi ' . strtoupper($status) . '.');

    /**
     * C1. PTK (dan Kepsek Sebagai PTK): Ajukan Permohonan Perbaikan SK (upload SK salah maks 1 MB)
     */
    case 'perbaikan_submit':
        Auth::requireRoles(['ptk', 'kepala_sekolah'], true);
        $ptkId = (int)($user['ptk_id'] ?? 0);
        $sid   = (int)($user['sekolah_id'] ?? 0);
        if ($ptkId <= 0 || $sid <= 0) Response::error('Akun belum terhubung ke data PTK.', 422);

        $skAsalId = (int)($_POST['sk_asal_id'] ?? 0) ?: null;
        $alasan   = Security::cleanString($_POST['alasan_perbaikan'] ?? '', 1000);
        if ($alasan === '') Response::error('Alasan perbaikan SK wajib diisi.', 422);

        $filePath = null;
        if (!isset($_FILES['file_sk_salah']) || ($_FILES['file_sk_salah']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            Response::error('Berkas SK yang salah (maksimal 1 MB) wajib diunggah.', 422);
        }
        $up = Security::handleUpload($_FILES['file_sk_salah'], 'pengajuan', $allowedDocExt, $allowedDocMime, MAX_UPLOAD_DOC_1MB);
        if (!$up['ok']) Response::error('File SK Salah (maks. 1 MB): ' . $up['error'], 422);
        $filePath = $up['path'];

        $initStatus = ($role === 'kepala_sekolah') ? 'approved_kepsek' : 'submitted_ptk';
        db()->prepare("
            INSERT INTO pengajuan_perbaikan_sk (ptk_id, sekolah_id, sk_asal_id, alasan_perbaikan, file_sk_salah_path, status)
            VALUES (:pid, :sid, :skid, :als, :fp, :st)
        ")->execute([
            'pid' => $ptkId, 'sid' => $sid, 'skid' => $skAsalId,
            'als' => $alasan, 'fp' => $filePath, 'st' => $initStatus,
        ]);

        Auth::log('perbaikan_submit', 'pengajuan', "PTK ID {$ptkId} mengajukan perbaikan SK");
        Response::success($role === 'kepala_sekolah'
            ? 'Pengajuan perbaikan SK berhasil dikirim ke Admin Yayasan.'
            : 'Pengajuan perbaikan SK berhasil dikirim ke Kepala Sekolah untuk persetujuan.');

    /**
     * C2. Kepala Sekolah: Approval Perbaikan SK
     */
    case 'perbaikan_kepsek_approve':
        Auth::requireRoles(['kepala_sekolah'], true);
        $id       = (int)($_POST['id'] ?? 0);
        $decision = $_POST['decision'] ?? '';
        $catatan  = Security::cleanString($_POST['catatan_kepsek'] ?? '', 500);
        if ($id <= 0 || !in_array($decision, ['approved_kepsek', 'rejected_kepsek'], true)) {
            Response::error('Keputusan tidak valid.', 422);
        }

        $upd = db()->prepare("
            UPDATE pengajuan_perbaikan_sk
            SET status = :st, catatan_kepsek = :cat
            WHERE id = :id AND sekolah_id = :sid AND status = 'submitted_ptk'
        ");
        $upd->execute(['st' => $decision, 'cat' => $catatan ?: null, 'id' => $id, 'sid' => (int)$user['sekolah_id']]);
        if ($upd->rowCount() === 0) Response::error('Pengajuan tidak ditemukan atau sudah diproses.', 404);

        Response::success($decision === 'approved_kepsek'
            ? 'Pengajuan perbaikan SK disetujui dan diteruskan ke Admin Yayasan.'
            : 'Pengajuan perbaikan SK ditolak.');

    /**
     * C3. Admin: Generate SK Perbaikan (Pilih Tahun Kop Surat -> Ambil data terbaru dari PTK -> Generate SK!)
     */
    case 'perbaikan_admin_generate':
        Auth::requireRoles(['admin'], true);
        $id        = (int)($_POST['id'] ?? 0);
        $kopId     = (int)($_POST['kop_surat_id'] ?? 0) ?: null;
        $tahunKop  = (int)($_POST['tahun_kop'] ?? date('Y'));
        $formatNo  = Security::cleanString($_POST['format_nomor'] ?? '', 120);
        $nomorUrut = max(1, (int)($_POST['nomor_urut'] ?? 1));
        $tmtSk     = trim((string)($_POST['tmt_sk'] ?? date('Y-m-d')));
        $tstSk     = trim((string)($_POST['tst_sk'] ?? '')) ?: null;
        $catatan   = Security::cleanString($_POST['catatan_admin'] ?? '', 500);

        if ($id <= 0 || $formatNo === '') {
            Response::error('Data pengajuan dan Format Nomor SK wajib diisi.', 422);
        }

        $st = db()->prepare("SELECT * FROM pengajuan_perbaikan_sk WHERE id = :id LIMIT 1");
        $st->execute(['id' => $id]);
        $req = $st->fetch();
        if (!$req) Response::error('Pengajuan perbaikan SK tidak ditemukan.', 404);

        // Jika kop_surat_id tidak dipilih manual, cari Kop Surat berdasarkan tahun_kop!
        if (!$kopId && $tahunKop > 0) {
            $kSt = db()->prepare("SELECT id FROM kop_surat WHERE :y1 >= tahun_awal AND :y2 <= tahun_akhir ORDER BY id DESC LIMIT 1");
            $kSt->execute(['y1' => $tahunKop, 'y2' => $tahunKop]);
            $kopId = (int)$kSt->fetchColumn() ?: null;
        }

        $nomorSk = Helpers::formatNomorSk($formatNo, $nomorUrut);
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $ins = $pdo->prepare("
                INSERT INTO sk_tugas (
                    jenis_sk, kop_surat_id, sekolah_id, ptk_id, pengajuan_perbaikan_id,
                    format_nomor, nomor_urut, nomor_sk, tmt_sk, tst_sk, keterangan, status_ttd, generated_by
                ) VALUES (
                    'perbaikan', :kop, :sid, :pid, :pbid,
                    :fmt, :urut, :nosk, :tmt, :tst, :ket, 'specimen', :uid
                )
            ");
            $ins->execute([
                'kop'  => $kopId,
                'sid'  => $req['sekolah_id'],
                'pid'  => $req['ptk_id'],
                'pbid' => $req['id'],
                'fmt'  => $formatNo,
                'urut' => $nomorUrut,
                'nosk' => $nomorSk,
                'tmt'  => $tmtSk,
                'tst'  => $tstSk,
                'ket'  => 'SK Perbaikan (Tahun Kop ' . $tahunKop . '): ' . $req['alasan_perbaikan'],
                'uid'  => $user['id'],
            ]);
            $newSkId = (int)$pdo->lastInsertId();

            $pdo->prepare("
                UPDATE pengajuan_perbaikan_sk
                SET status = 'sk_terbit', tahun_kop_dipilih = :yk, sk_baru_id = :skid, catatan_admin = :cat
                WHERE id = :id
            ")->execute([
                'yk'   => $tahunKop,
                'skid' => $newSkId,
                'cat'  => $catatan ?: null,
                'id'   => $req['id'],
            ]);

            $pdo->commit();
            Auth::log('perbaikan_generate', 'pengajuan', "Terbitkan SK Perbaikan {$nomorSk} (Pengajuan #{$id})");
            Response::success("SK Perbaikan ({$nomorSk}) berhasil di-generate menggunakan data terbaru PTK!", ['sk_id' => $newSkId]);
        } catch (Throwable $e) {
            $pdo->rollBack();
            Response::error('Gagal menerbitkan SK Perbaikan.', 500);
        }

    case 'perbaikan_admin_reject':
        Auth::requireRoles(['admin'], true);
        $id = (int)($_POST['id'] ?? 0);
        $cat = Security::cleanString($_POST['catatan_admin'] ?? '', 500);
        db()->prepare("UPDATE pengajuan_perbaikan_sk SET status = 'rejected_admin', catatan_admin = :cat WHERE id = :id")
            ->execute(['cat' => $cat ?: null, 'id' => $id]);
        Response::success('Pengajuan perbaikan SK ditolak.');

    default:
        Response::error('Aksi tidak dikenali.', 404);
}
