<?php
declare(strict_types=1);

define('IS_API', true);
require_once dirname(__DIR__) . '/core/bootstrap.php';

Auth::requireLogin(true);

$user   = Auth::user();
$role   = Auth::role();
$action = $_GET['action'] ?? $_POST['action'] ?? 'init';

function pickDefaultKopId(?int $year = null): ?int
{
    $y = $year ?: (int)date('Y');
    $st = db()->prepare("SELECT id FROM kop_surat WHERE is_active = 1 AND :y1 >= tahun_awal AND :y2 <= tahun_akhir ORDER BY id DESC LIMIT 1");
    $st->execute(['y1' => $y, 'y2' => $y]);
    $id = (int)$st->fetchColumn();
    if ($id > 0) return $id;
    $any = (int)db()->query("SELECT id FROM kop_surat WHERE is_active = 1 ORDER BY tahun_akhir DESC, id DESC LIMIT 1")->fetchColumn();
    return $any > 0 ? $any : null;
}

function formatNamaGelar(array $r): string
{
    return trim(
        (!empty($r['gelar_depan']) ? trim((string)$r['gelar_depan']) . ' ' : '')
        . trim((string)($r['nama_ptk'] ?? ''))
        . (!empty($r['gelar_belakang']) ? ', ' . trim((string)$r['gelar_belakang']) : '')
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    switch ($action) {
        case 'init':
            $pdo = db();
            $periodes = $pdo->query("SELECT id, nama_periode, tanggal_mulai, tanggal_selesai, is_active FROM periode_registrasi ORDER BY is_active DESC, tanggal_mulai DESC")->fetchAll();
            $sekolah  = ($role === 'admin')
                ? $pdo->query("SELECT id, npsn, nama_sekolah FROM sekolah ORDER BY nama_sekolah ASC")->fetchAll()
                : [];
            $kop      = $pdo->query("SELECT id, nama_kop, tahun_awal, tahun_akhir FROM kop_surat WHERE is_active = 1 ORDER BY tahun_akhir DESC, id DESC")->fetchAll();
            $jabatan  = $pdo->query("SELECT id, nama FROM ref_jabatan ORDER BY id ASC")->fetchAll();
            $customTypes = $pdo->query("SELECT * FROM ref_jenis_sk ORDER BY id ASC")->fetchAll();

            Response::success('Data inisialisasi SK dimuat.', [
                'periodes'     => $periodes,
                'sekolah'      => $sekolah,
                'kop'          => $kop,
                'jabatan'      => $jabatan,
                'custom_types' => $customTypes,
            ]);

        /**
         * 1. ADMIN: Antrean & Daftar Terbit Periodik SK
         */
        case 'periodik_queue':
            Auth::requireRoles(['admin'], true);
            $periodeId = (int)($_GET['periode_id'] ?? 0);
            $sekolahId = (int)($_GET['sekolah_id'] ?? 0);

            if ($periodeId <= 0) {
                $periodeId = (int)db()->query("SELECT id FROM periode_registrasi WHERE is_active = 1 ORDER BY id DESC LIMIT 1")->fetchColumn();
            }

            $pSt = db()->prepare("SELECT * FROM periode_registrasi WHERE id = :id LIMIT 1");
            $pSt->execute(['id' => $periodeId]);
            $periode = $pSt->fetch();
            if (!$periode) {
                Response::success('Belum ada periode registrasi.', ['periode' => null, 'queue' => [], 'issued' => []]);
            }

            // Antrean: approved_admin dan belum sk_terbit
            $qSql = "
                SELECT r.id AS reg_id, r.ptk_id, r.sekolah_id, r.approved_admin_at,
                       p.nik, p.niy, p.pegawai_id, p.nama_ptk, p.gelar_depan, p.gelar_belakang,
                       p.tanggal_lahir, p.tmt,
                       s.nama_sekolah, rt.nama AS tupoksi_nama, rt.is_guru, rsk.kode AS status_peg_kode
                FROM registrasi_ptk r
                JOIN ptk p ON p.id = r.ptk_id
                JOIN sekolah s ON s.id = r.sekolah_id
                LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
                LEFT JOIN ref_status_kepegawaian rsk ON rsk.id = p.status_kepegawaian_id
                WHERE r.periode_id = :per AND r.status = 'approved_admin'
            ";
            $qParams = ['per' => $periodeId];
            if ($sekolahId > 0) {
                $qSql .= ' AND r.sekolah_id = :sid';
                $qParams['sid'] = $sekolahId;
            }
            $qSql .= ' ORDER BY s.nama_sekolah ASC, p.nama_ptk ASC';
            $qStmt = db()->prepare($qSql);
            $qStmt->execute($qParams);
            $queue = $qStmt->fetchAll();

            foreach ($queue as &$q) {
                $q['nama_gelar'] = formatNamaGelar($q);
                $tstCalc = Helpers::hitungTstPeriodik(
                    $q['tanggal_lahir'],
                    ((int)($q['is_guru'] ?? 0)) === 1,
                    $periode['tanggal_mulai'],
                    $periode['tanggal_selesai']
                );
                $q['tmt_sk']              = $periode['tanggal_mulai'];
                $q['tst_sk']              = $tstCalc['tst'];
                $q['is_pensiun_adjusted'] = $tstCalc['is_pensiun_adjusted'];
            }

            // Daftar SK Periodik yang sudah diterbitkan
            $iSql = "
                SELECT sk.*, p.nik, p.niy, p.nama_ptk, p.gelar_depan, p.gelar_belakang,
                       s.nama_sekolah, rt.nama AS tupoksi_nama
                FROM sk_tugas sk
                JOIN ptk p ON p.id = sk.ptk_id
                JOIN sekolah s ON s.id = sk.sekolah_id
                LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
                WHERE sk.jenis_sk = 'periodik' AND sk.periode_id = :per
            ";
            $iParams = ['per' => $periodeId];
            if ($sekolahId > 0) {
                $iSql .= ' AND sk.sekolah_id = :sid';
                $iParams['sid'] = $sekolahId;
            }
            $iSql .= ' ORDER BY sk.nomor_urut ASC, sk.id DESC';
            $iStmt = db()->prepare($iSql);
            $iStmt->execute($iParams);
            $issued = $iStmt->fetchAll();
            foreach ($issued as &$is) {
                $is['nama_gelar'] = formatNamaGelar($is);
            }

            // Saran nomor awal otomatis berikutnya
            $nextNo = (int)db()->query("SELECT COALESCE(MAX(nomor_urut), 0) + 1 FROM sk_tugas WHERE jenis_sk = 'periodik' AND periode_id = " . (int)$periodeId)->fetchColumn();

            Response::success('Data Periodik SK dimuat.', [
                'periode'     => $periode,
                'queue'       => $queue,
                'issued'      => $issued,
                'next_number' => max(1, $nextNo),
            ]);

        /**
         * 2. ADMIN: Antrean & Daftar Terbit SK 0 Tahun
         */
        case 'sk0_queue':
            Auth::requireRoles(['admin'], true);
            $sekolahId = (int)($_GET['sekolah_id'] ?? 0);

            // Antrean 1: Dari Pengajuan Tambah PTK yang disetujui & belum punya SK 0 Tahun
            // Antrean 2: PTK Aktif masa kerja < 1 Tahun yang belum punya SK 0 Tahun
            $qSql = "
                SELECT p.id AS ptk_id, p.sekolah_id, p.nik, p.nama_ptk, p.gelar_depan, p.gelar_belakang,
                       p.tmt, p.tanggal_lahir, s.nama_sekolah, rt.nama AS tupoksi_nama,
                       ptp.id AS pengajuan_id
                FROM ptk p
                JOIN sekolah s ON s.id = p.sekolah_id
                LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
                LEFT JOIN pengajuan_tambah_ptk ptp ON ptp.ptk_created_id = p.id AND ptp.status = 'disetujui'
                LEFT JOIN sk_tugas sk ON sk.ptk_id = p.id AND sk.jenis_sk = 'sk_0_tahun'
                WHERE sk.id IS NULL
                  AND (ptp.id IS NOT NULL OR (p.tmt IS NOT NULL AND TIMESTAMPDIFF(YEAR, p.tmt, CURDATE()) < 1))
            ";
            $params = [];
            if ($sekolahId > 0) {
                $qSql .= ' AND p.sekolah_id = :sid';
                $params['sid'] = $sekolahId;
            }
            $qSql .= ' ORDER BY ptp.id DESC, p.created_at DESC';
            $qSt = db()->prepare($qSql);
            $qSt->execute($params);
            $queue = $qSt->fetchAll();
            foreach ($queue as &$q) {
                $q['nama_gelar'] = formatNamaGelar($q);
                $q['masa_kerja'] = Helpers::hitungMasaKerja($q['tmt'])['label'];
                $q['sumber']     = !empty($q['pengajuan_id']) ? 'Pengajuan Tambah PTK' : 'PTK Baru (< 1 Thn)';
            }

            // Daftar SK 0 Tahun terbit
            $iSql = "
                SELECT sk.*, p.nik, p.nama_ptk, p.gelar_depan, p.gelar_belakang, s.nama_sekolah, rt.nama AS tupoksi_nama
                FROM sk_tugas sk
                JOIN ptk p ON p.id = sk.ptk_id
                JOIN sekolah s ON s.id = sk.sekolah_id
                LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
                WHERE sk.jenis_sk = 'sk_0_tahun'
            ";
            $iParams = [];
            if ($sekolahId > 0) {
                $iSql .= ' AND sk.sekolah_id = :sid';
                $iParams['sid'] = $sekolahId;
            }
            $iSql .= ' ORDER BY sk.id DESC';
            $iSt = db()->prepare($iSql);
            $iSt->execute($iParams);
            $issued = $iSt->fetchAll();
            foreach ($issued as &$is) $is['nama_gelar'] = formatNamaGelar($is);

            Response::success('Data SK 0 Tahun dimuat.', ['queue' => $queue, 'issued' => $issued]);

        /**
         * 3. ADMIN: SK Aktif Kembali (PTK status = 'Pengaktifan Kembali')
         */
        case 'aktif_kembali_list':
            Auth::requireRoles(['admin'], true);
            $candidates = db()->query("
                SELECT p.id AS ptk_id, p.sekolah_id, p.nik, p.niy, p.nama_ptk, p.gelar_depan, p.gelar_belakang,
                       p.tmt, s.nama_sekolah, rt.nama AS tupoksi_nama
                FROM ptk p
                JOIN sekolah s ON s.id = p.sekolah_id
                LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
                WHERE p.status_ptk = 'Pengaktifan Kembali'
                ORDER BY s.nama_sekolah ASC, p.nama_ptk ASC
            ")->fetchAll();
            foreach ($candidates as &$c) $c['nama_gelar'] = formatNamaGelar($c);

            $issued = db()->query("
                SELECT sk.*, p.nik, p.niy, p.nama_ptk, p.gelar_depan, p.gelar_belakang, s.nama_sekolah, rt.nama AS tupoksi_nama
                FROM sk_tugas sk
                JOIN ptk p ON p.id = sk.ptk_id
                JOIN sekolah s ON s.id = sk.sekolah_id
                LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
                WHERE sk.jenis_sk = 'aktif_kembali'
                ORDER BY sk.id DESC
            ")->fetchAll();
            foreach ($issued as &$is) $is['nama_gelar'] = formatNamaGelar($is);

            Response::success('Data SK Aktif Kembali dimuat.', ['candidates' => $candidates, 'issued' => $issued]);

        /**
         * 4. ADMIN: SK Pensiun (PTK status = 'Pensiun')
         */
        case 'pensiun_list':
            Auth::requireRoles(['admin'], true);
            $candidates = db()->query("
                SELECT p.id AS ptk_id, p.sekolah_id, p.nik, p.niy, p.nama_ptk, p.gelar_depan, p.gelar_belakang,
                       p.tanggal_lahir, p.tanggal_pensiun, p.tmt, s.nama_sekolah, rt.nama AS tupoksi_nama, rt.is_guru
                FROM ptk p
                JOIN sekolah s ON s.id = p.sekolah_id
                LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
                WHERE p.status_ptk = 'Pensiun'
                ORDER BY s.nama_sekolah ASC, p.nama_ptk ASC
            ")->fetchAll();
            foreach ($candidates as &$c) {
                $c['nama_gelar'] = formatNamaGelar($c);
                $c['tmt_pensiun_saran'] = $c['tanggal_pensiun'] ?: Helpers::hitungTanggalPensiun($c['tanggal_lahir'], ((int)($c['is_guru'] ?? 0)) === 1);
            }

            $issued = db()->query("
                SELECT sk.*, p.nik, p.niy, p.nama_ptk, p.gelar_depan, p.gelar_belakang, s.nama_sekolah, rt.nama AS tupoksi_nama
                FROM sk_tugas sk
                JOIN ptk p ON p.id = sk.ptk_id
                JOIN sekolah s ON s.id = sk.sekolah_id
                LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
                WHERE sk.jenis_sk = 'pensiun'
                ORDER BY sk.id DESC
            ")->fetchAll();
            foreach ($issued as &$is) $is['nama_gelar'] = formatNamaGelar($is);

            Response::success('Data SK Pensiun dimuat.', ['candidates' => $candidates, 'issued' => $issued]);

        /**
         * 5. ADMIN: SK Struktural (PTK per sekolah + SK Struktural terbit)
         */
        case 'struktural_list':
            Auth::requireRoles(['admin'], true);
            $sekolahId = (int)($_GET['sekolah_id'] ?? 0);

            $ptks = [];
            if ($sekolahId > 0) {
                $pSt = db()->prepare("
                    SELECT id, nik, niy, nama_ptk, gelar_depan, gelar_belakang
                    FROM ptk WHERE sekolah_id = :sid AND status_ptk IN ('Aktif','Pengaktifan Kembali')
                    ORDER BY nama_ptk ASC
                ");
                $pSt->execute(['sid' => $sekolahId]);
                $ptks = $pSt->fetchAll();
                foreach ($ptks as &$pt) $pt['nama_gelar'] = formatNamaGelar($pt);
            }

            $iSql = "
                SELECT sk.*, p.nik, p.niy, p.nama_ptk, p.gelar_depan, p.gelar_belakang,
                       s.nama_sekolah, j.nama AS jabatan_nama, pr.nama_periode
                FROM sk_tugas sk
                JOIN ptk p ON p.id = sk.ptk_id
                JOIN sekolah s ON s.id = sk.sekolah_id
                LEFT JOIN ref_jabatan j ON j.id = sk.jabatan_id
                LEFT JOIN periode_registrasi pr ON pr.id = sk.periode_id
                WHERE sk.jenis_sk = 'struktural'
            ";
            $iParams = [];
            if ($sekolahId > 0) {
                $iSql .= ' AND sk.sekolah_id = :sid';
                $iParams['sid'] = $sekolahId;
            }
            $iSql .= ' ORDER BY sk.id DESC';
            $iSt = db()->prepare($iSql);
            $iSt->execute($iParams);
            $issued = $iSt->fetchAll();
            foreach ($issued as &$is) $is['nama_gelar'] = formatNamaGelar($is);

            Response::success('Data SK Struktural dimuat.', ['ptks' => $ptks, 'issued' => $issued]);

        /**
         * 6. ADMIN: Daftar PTK & SK Terbit untuk Jenis SK Custom
         */
        case 'custom_sk_list':
            Auth::requireRoles(['admin'], true);
            $customId  = (int)($_GET['custom_type_id'] ?? 0);
            $sekolahId = (int)($_GET['sekolah_id'] ?? 0);
            if ($customId <= 0) Response::error('Jenis SK Custom tidak valid.', 422);

            $tSt = db()->prepare("SELECT * FROM ref_jenis_sk WHERE id = :id LIMIT 1");
            $tSt->execute(['id' => $customId]);
            $ctype = $tSt->fetch();
            if (!$ctype) Response::error('Jenis SK Custom tidak ditemukan.', 404);

            $pSql = "
                SELECT p.id, p.sekolah_id, p.nik, p.niy, p.nama_ptk, p.gelar_depan, p.gelar_belakang,
                       s.nama_sekolah, rt.nama AS tupoksi_nama
                FROM ptk p
                JOIN sekolah s ON s.id = p.sekolah_id
                LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
                WHERE p.status_ptk IN ('Aktif','Pengaktifan Kembali')
            ";
            $pParams = [];
            if ($sekolahId > 0) {
                $pSql .= ' AND p.sekolah_id = :sid';
                $pParams['sid'] = $sekolahId;
            }
            $pSql .= ' ORDER BY s.nama_sekolah ASC, p.nama_ptk ASC';
            $pSt = db()->prepare($pSql);
            $pSt->execute($pParams);
            $ptks = $pSt->fetchAll();
            foreach ($ptks as &$pt) $pt['nama_gelar'] = formatNamaGelar($pt);

            $iSql = "
                SELECT sk.*, p.nik, p.niy, p.nama_ptk, p.gelar_depan, p.gelar_belakang,
                       s.nama_sekolah, j.nama AS jabatan_nama
                FROM sk_tugas sk
                JOIN ptk p ON p.id = sk.ptk_id
                JOIN sekolah s ON s.id = sk.sekolah_id
                LEFT JOIN ref_jabatan j ON j.id = sk.jabatan_id
                WHERE sk.jenis_sk_custom_id = :cid
            ";
            $iParams = ['cid' => $customId];
            if ($sekolahId > 0) {
                $iSql .= ' AND sk.sekolah_id = :sid';
                $iParams['sid'] = $sekolahId;
            }
            $iSql .= ' ORDER BY sk.nomor_urut DESC, sk.id DESC';
            $iSt = db()->prepare($iSql);
            $iSt->execute($iParams);
            $issued = $iSt->fetchAll();
            foreach ($issued as &$is) $is['nama_gelar'] = formatNamaGelar($is);

            $nSt = db()->prepare("SELECT COALESCE(MAX(nomor_urut), 0) + 1 FROM sk_tugas WHERE jenis_sk_custom_id = :cid");
            $nSt->execute(['cid' => $customId]);
            $nextNo = max(1, (int)$nSt->fetchColumn());

            Response::success('Data SK Custom dimuat.', [
                'type'        => $ctype,
                'ptks'        => $ptks,
                'issued'      => $issued,
                'next_number' => $nextNo,
            ]);

        /**
         * KEPALA SEKOLAH & PTK: Status SK Periodik, SK 0 Tahun, SK Struktural (SPECIMEN)
         */
        case 'my_sk_status':
            Auth::requireRoles(['kepala_sekolah', 'ptk'], true);
            $periodeId = (int)($_GET['periode_id'] ?? 0);
            if ($periodeId <= 0) {
                $periodeId = (int)db()->query("SELECT id FROM periode_registrasi WHERE is_active = 1 ORDER BY id DESC LIMIT 1")->fetchColumn();
            }

            $ptkId     = (int)($user['ptk_id'] ?? 0);
            $sekolahId = (int)($user['sekolah_id'] ?? 0);

            // 1. Periodik SK status
            $perSql = "
                SELECT p.id AS ptk_id, p.nik, p.niy, p.nama_ptk, p.gelar_depan, p.gelar_belakang,
                       s.nama_sekolah, r.status AS reg_status, r.catatan_admin,
                       sk.id AS sk_id, sk.nomor_sk, sk.tmt_sk, sk.tst_sk, sk.generated_at
                FROM ptk p
                JOIN sekolah s ON s.id = p.sekolah_id
                LEFT JOIN registrasi_ptk r ON r.ptk_id = p.id AND r.periode_id = :per1
                LEFT JOIN sk_tugas sk ON sk.ptk_id = p.id AND sk.periode_id = :per2 AND sk.jenis_sk = 'periodik'
                WHERE " . ($role === 'kepala_sekolah' ? 'p.sekolah_id = :scope_id' : 'p.id = :scope_id') . "
                ORDER BY (p.id = :self_id) DESC, p.nama_ptk ASC
            ";
            $st1 = db()->prepare($perSql);
            $st1->execute([
                'per1'     => $periodeId,
                'per2'     => $periodeId,
                'scope_id' => $role === 'kepala_sekolah' ? $sekolahId : $ptkId,
                'self_id'  => $ptkId,
            ]);
            $periodik = $st1->fetchAll();
            foreach ($periodik as &$r) $r['nama_gelar'] = formatNamaGelar($r);

            // 2. SK 0 Tahun status
            $sk0Sql = "
                SELECT sk.*, p.nik, p.nama_ptk, p.gelar_depan, p.gelar_belakang, s.nama_sekolah
                FROM sk_tugas sk
                JOIN ptk p ON p.id = sk.ptk_id
                JOIN sekolah s ON s.id = sk.sekolah_id
                WHERE sk.jenis_sk = 'sk_0_tahun'
                  AND " . ($role === 'kepala_sekolah' ? 'sk.sekolah_id = :scope_id' : 'sk.ptk_id = :scope_id') . "
                ORDER BY sk.id DESC
            ";
            $st2 = db()->prepare($sk0Sql);
            $st2->execute(['scope_id' => $role === 'kepala_sekolah' ? $sekolahId : $ptkId]);
            $sk0 = $st2->fetchAll();
            foreach ($sk0 as &$r) $r['nama_gelar'] = formatNamaGelar($r);

            // 3. SK Struktural (Pejabat)
            $strSql = "
                SELECT sk.*, p.nik, p.niy, p.nama_ptk, p.gelar_depan, p.gelar_belakang,
                       s.nama_sekolah, j.nama AS jabatan_nama, pr.nama_periode
                FROM sk_tugas sk
                JOIN ptk p ON p.id = sk.ptk_id
                JOIN sekolah s ON s.id = sk.sekolah_id
                LEFT JOIN ref_jabatan j ON j.id = sk.jabatan_id
                LEFT JOIN periode_registrasi pr ON pr.id = sk.periode_id
                WHERE sk.jenis_sk = 'struktural'
                  AND " . ($role === 'kepala_sekolah' ? 'sk.sekolah_id = :scope_id' : 'sk.ptk_id = :scope_id') . "
                ORDER BY sk.id DESC
            ";
            $st3 = db()->prepare($strSql);
            $st3->execute(['scope_id' => $role === 'kepala_sekolah' ? $sekolahId : $ptkId]);
            $struktural = $st3->fetchAll();
            foreach ($struktural as &$r) $r['nama_gelar'] = formatNamaGelar($r);

            // 4. SK Lainnya & SK Custom (Aktif Kembali / Pensiun / Perbaikan / Custom)
            $st4 = db()->prepare("
                SELECT sk.*, p.nama_ptk, p.gelar_depan, p.gelar_belakang, s.nama_sekolah,
                       j.nama AS jabatan_nama, rjs.nama AS custom_nama
                FROM sk_tugas sk
                JOIN ptk p ON p.id = sk.ptk_id
                JOIN sekolah s ON s.id = sk.sekolah_id
                LEFT JOIN ref_jabatan j ON j.id = sk.jabatan_id
                LEFT JOIN ref_jenis_sk rjs ON rjs.id = sk.jenis_sk_custom_id
                WHERE (sk.jenis_sk_custom_id IS NOT NULL OR sk.jenis_sk IN ('aktif_kembali','pensiun','perbaikan'))
                  AND " . ($role === 'kepala_sekolah' ? 'sk.sekolah_id = :scope_id' : 'sk.ptk_id = :scope_id') . "
                ORDER BY sk.id DESC
            ");
            $st4->execute(['scope_id' => $role === 'kepala_sekolah' ? $sekolahId : $ptkId]);
            $lainnya = $st4->fetchAll();
            foreach ($lainnya as &$r) $r['nama_gelar'] = formatNamaGelar($r);

            Response::success('Status SK dimuat.', [
                'periode_id' => $periodeId,
                'periodik'   => $periodik,
                'sk_0_tahun' => $sk0,
                'struktural' => $struktural,
                'lainnya'    => $lainnya,
            ]);

        default:
            Response::error('Aksi GET tidak dikenali.', 404);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Metode tidak diizinkan.', 405);
}

Security::requireCsrf();
Auth::requireRoles(['admin'], true);

switch ($action) {
    /**
     * 1. Generate Periodik SK (Bulk + Auto TST Pensiun + Auto-Increment Nomor SK)
     */
    case 'generate_periodik':
        $periodeId = (int)($_POST['periode_id'] ?? 0);
        $regIds    = json_decode((string)($_POST['reg_ids'] ?? '[]'), true);
        $formatNo  = Security::cleanString($_POST['format_nomor'] ?? '', 120);
        $nomorAwal = max(1, (int)($_POST['nomor_awal'] ?? 1));
        $kopId     = (int)($_POST['kop_surat_id'] ?? 0) ?: null;

        if ($periodeId <= 0 || !is_array($regIds) || empty($regIds) || $formatNo === '') {
            Response::error('Periode, daftar PTK terpilih, dan Format Nomor SK wajib diisi.', 422);
        }

        $pSt = db()->prepare("SELECT * FROM periode_registrasi WHERE id = :id LIMIT 1");
        $pSt->execute(['id' => $periodeId]);
        $periode = $pSt->fetch();
        if (!$periode) Response::error('Periode registrasi tidak ditemukan.', 404);

        if (!$kopId) {
            $kopId = pickDefaultKopId((int)date('Y', strtotime($periode['tanggal_mulai'])));
        }

        $pdo = db();
        $pdo->beginTransaction();
        $generated = 0;
        $curNo = $nomorAwal;
        try {
            $sel = $pdo->prepare("
                SELECT r.id AS reg_id, r.ptk_id, r.sekolah_id, r.status,
                       p.tanggal_lahir, rt.is_guru
                FROM registrasi_ptk r
                JOIN ptk p ON p.id = r.ptk_id
                LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
                WHERE r.id = :rid AND r.periode_id = :per LIMIT 1
            ");
            $ins = $pdo->prepare("
                INSERT INTO sk_tugas (
                    jenis_sk, periode_id, kop_surat_id, sekolah_id, ptk_id, registrasi_id,
                    format_nomor, nomor_urut, nomor_sk, tmt_sk, tst_sk, keterangan, status_ttd, generated_by
                ) VALUES (
                    'periodik', :per, :kop, :sid, :pid, :rid,
                    :fmt, :urut, :nosk, :tmt, :tst, :ket, 'specimen', :uid
                )
            ");
            $updReg = $pdo->prepare("UPDATE registrasi_ptk SET status = 'sk_terbit' WHERE id = :rid");

            foreach ($regIds as $rid) {
                $sel->execute(['rid' => (int)$rid, 'per' => $periodeId]);
                $row = $sel->fetch();
                if (!$row || $row['status'] !== 'approved_admin') continue;

                $tstCalc = Helpers::hitungTstPeriodik(
                    $row['tanggal_lahir'],
                    ((int)($row['is_guru'] ?? 0)) === 1,
                    $periode['tanggal_mulai'],
                    $periode['tanggal_selesai']
                );
                $nomorSk = Helpers::formatNomorSk($formatNo, $curNo);
                $ket = $tstCalc['is_pensiun_adjusted']
                    ? 'TST disesuaikan tanggal lahir pensiun (' . Helpers::tanggalIndo($tstCalc['tst']) . ')'
                    : 'SK Tugas Periodik ' . $periode['nama_periode'];

                $ins->execute([
                    'per'  => $periodeId,
                    'kop'  => $kopId,
                    'sid'  => $row['sekolah_id'],
                    'pid'  => $row['ptk_id'],
                    'rid'  => $row['reg_id'],
                    'fmt'  => $formatNo,
                    'urut' => $curNo,
                    'nosk' => $nomorSk,
                    'tmt'  => $periode['tanggal_mulai'],
                    'tst'  => $tstCalc['tst'],
                    'ket'  => $ket,
                    'uid'  => $user['id'],
                ]);
                $updReg->execute(['rid' => $row['reg_id']]);
                $curNo++;
                $generated++;
            }

            if ($generated === 0) {
                $pdo->rollBack();
                Response::error('Tidak ada registrasi berstatus Disetujui Admin yang dapat diterbitkan SK.', 422);
            }

            $pdo->commit();
            Auth::log('generate_periodik', 'sk_tugas', "Terbitkan {$generated} Periodik SK (periode {$periode['nama_periode']})");
            Response::success("Berhasil menerbitkan {$generated} SK Tugas Periodik! PTK kini dapat melihat SK (SPECIMEN).");
        } catch (Throwable $e) {
            $pdo->rollBack();
            Response::error('Gagal menerbitkan Periodik SK: ' . $e->getMessage(), 500);
        }

    /**
     * 2. Generate SK 0 Tahun
     */
    case 'generate_sk0':
        $ptkId       = (int)($_POST['ptk_id'] ?? 0);
        $pengajuanId = (int)($_POST['pengajuan_id'] ?? 0) ?: null;
        $formatNo    = Security::cleanString($_POST['format_nomor'] ?? '', 120);
        $nomorUrut   = max(1, (int)($_POST['nomor_surat'] ?? 1));
        $tmtSk       = trim((string)($_POST['tmt_sk'] ?? date('Y-m-d')));
        $tstSk       = trim((string)($_POST['tst_sk'] ?? '')) ?: date('Y-m-d', strtotime($tmtSk . ' +1 year -1 day'));
        $kopId       = (int)($_POST['kop_surat_id'] ?? 0) ?: pickDefaultKopId();

        if ($ptkId <= 0 || $formatNo === '') {
            Response::error('PTK dan Format Nomor SK wajib diisi.', 422);
        }

        $pSt = db()->prepare("SELECT id, sekolah_id, nama_ptk FROM ptk WHERE id = :id LIMIT 1");
        $pSt->execute(['id' => $ptkId]);
        $ptk = $pSt->fetch();
        if (!$ptk) Response::error('Data PTK tidak ditemukan.', 404);

        $nomorSk = Helpers::formatNomorSk($formatNo, $nomorUrut);
        $ins = db()->prepare("
            INSERT INTO sk_tugas (
                jenis_sk, kop_surat_id, sekolah_id, ptk_id, pengajuan_tambah_ptk_id,
                format_nomor, nomor_urut, nomor_sk, tmt_sk, tst_sk, keterangan, status_ttd, generated_by
            ) VALUES (
                'sk_0_tahun', :kop, :sid, :pid, :ptpid,
                :fmt, :urut, :nosk, :tmt, :tst, 'SK Tugas 0 Tahun (Masa Percobaan / Awal)', 'specimen', :uid
            )
        ");
        $ins->execute([
            'kop'   => $kopId,
            'sid'   => $ptk['sekolah_id'],
            'pid'   => $ptk['id'],
            'ptpid' => $pengajuanId,
            'fmt'   => $formatNo,
            'urut'  => $nomorUrut,
            'nosk'  => $nomorSk,
            'tmt'   => $tmtSk,
            'tst'   => $tstSk,
            'uid'   => $user['id'],
        ]);
        Auth::log('generate_sk0', 'sk_tugas', "Terbitkan SK 0 Tahun {$nomorSk} untuk {$ptk['nama_ptk']}");
        Response::success("SK 0 Tahun ({$nomorSk}) berhasil diterbitkan!");

    /**
     * 3. Generate SK Aktif Kembali
     */
    case 'generate_aktif_kembali':
        $ptkId     = (int)($_POST['ptk_id'] ?? 0);
        $formatNo  = Security::cleanString($_POST['format_nomor'] ?? '', 120);
        $nomorUrut = max(1, (int)($_POST['nomor_urut'] ?? 1));
        $tmtSk     = trim((string)($_POST['tmt_sk'] ?? ''));
        $tstSk     = trim((string)($_POST['tst_sk'] ?? ''));
        $kopId     = (int)($_POST['kop_surat_id'] ?? 0) ?: pickDefaultKopId();

        if ($ptkId <= 0 || $formatNo === '' || $tmtSk === '' || $tstSk === '') {
            Response::error('PTK, Format SK, TMT Aktif Kembali, dan TST Aktif Kembali wajib diisi.', 422);
        }

        $pSt = db()->prepare("SELECT id, sekolah_id, nama_ptk FROM ptk WHERE id = :id LIMIT 1");
        $pSt->execute(['id' => $ptkId]);
        $ptk = $pSt->fetch();
        if (!$ptk) Response::error('Data PTK tidak ditemukan.', 404);

        $nomorSk = Helpers::formatNomorSk($formatNo, $nomorUrut);
        db()->prepare("
            INSERT INTO sk_tugas (
                jenis_sk, kop_surat_id, sekolah_id, ptk_id, format_nomor, nomor_urut, nomor_sk,
                tmt_sk, tst_sk, keterangan, status_ttd, generated_by
            ) VALUES (
                'aktif_kembali', :kop, :sid, :pid, :fmt, :urut, :nosk,
                :tmt, :tst, 'SK Pengaktifan Kembali PTK', 'specimen', :uid
            )
        ")->execute([
            'kop' => $kopId, 'sid' => $ptk['sekolah_id'], 'pid' => $ptk['id'],
            'fmt' => $formatNo, 'urut' => $nomorUrut, 'nosk' => $nomorSk,
            'tmt' => $tmtSk, 'tst' => $tstSk, 'uid' => $user['id'],
        ]);
        Auth::log('generate_aktif_kembali', 'sk_tugas', "Terbitkan SK Aktif Kembali {$nomorSk} untuk {$ptk['nama_ptk']}");
        Response::success("SK Aktif Kembali ({$nomorSk}) berhasil diterbitkan!");

    /**
     * 4. Generate SK Pensiun
     */
    case 'generate_pensiun':
        $ptkId     = (int)($_POST['ptk_id'] ?? 0);
        $formatNo  = Security::cleanString($_POST['format_nomor'] ?? '', 120);
        $nomorUrut = max(1, (int)($_POST['nomor_urut'] ?? 1));
        $tmtPens   = trim((string)($_POST['tmt_sk'] ?? ''));
        $kopId     = (int)($_POST['kop_surat_id'] ?? 0) ?: pickDefaultKopId();

        if ($ptkId <= 0 || $formatNo === '' || $tmtPens === '') {
            Response::error('PTK, Format SK, dan TMT Pensiun wajib diisi.', 422);
        }

        $pSt = db()->prepare("SELECT id, sekolah_id, nama_ptk FROM ptk WHERE id = :id LIMIT 1");
        $pSt->execute(['id' => $ptkId]);
        $ptk = $pSt->fetch();
        if (!$ptk) Response::error('Data PTK tidak ditemukan.', 404);

        $nomorSk = Helpers::formatNomorSk($formatNo, $nomorUrut);
        db()->prepare("
            INSERT INTO sk_tugas (
                jenis_sk, kop_surat_id, sekolah_id, ptk_id, format_nomor, nomor_urut, nomor_sk,
                tmt_sk, tst_sk, keterangan, status_ttd, generated_by
            ) VALUES (
                'pensiun', :kop, :sid, :pid, :fmt, :urut, :nosk,
                :tmt, NULL, 'SK Pemberhentian dengan Hormat karena Memasuki Masa Pensiun', 'specimen', :uid
            )
        ")->execute([
            'kop' => $kopId, 'sid' => $ptk['sekolah_id'], 'pid' => $ptk['id'],
            'fmt' => $formatNo, 'urut' => $nomorUrut, 'nosk' => $nomorSk,
            'tmt' => $tmtPens, 'uid' => $user['id'],
        ]);
        Auth::log('generate_pensiun', 'sk_tugas', "Terbitkan SK Pensiun {$nomorSk} untuk {$ptk['nama_ptk']}");
        Response::success("SK Pensiun ({$nomorSk}) berhasil diterbitkan!");

    /**
     * 5. Generate SK Struktural (Multi-Pejabat per Sekolah)
     */
    case 'generate_struktural':
        $sekolahId = (int)($_POST['sekolah_id'] ?? 0);
        $formatNo  = Security::cleanString($_POST['format_nomor'] ?? '', 120);
        $nomorAwal = max(1, (int)($_POST['nomor_awal'] ?? 1));
        $kopId     = (int)($_POST['kop_surat_id'] ?? 0) ?: pickDefaultKopId();
        $rows      = json_decode((string)($_POST['pejabat_rows'] ?? '[]'), true);

        if ($sekolahId <= 0 || $formatNo === '' || !is_array($rows) || empty($rows)) {
            Response::error('Sekolah, Format Nomor SK, dan minimal satu baris Pejabat wajib diisi.', 422);
        }

        $pdo = db();
        $perMap = [];
        foreach ($pdo->query("SELECT id, nama_periode, tanggal_mulai, tanggal_selesai FROM periode_registrasi")->fetchAll() as $pr) {
            $perMap[(int)$pr['id']] = $pr;
        }

        $pdo->beginTransaction();
        $generated = 0;
        $curNo = $nomorAwal;
        try {
            $ins = $pdo->prepare("
                INSERT INTO sk_tugas (
                    jenis_sk, periode_id, kop_surat_id, sekolah_id, ptk_id, jabatan_id,
                    format_nomor, nomor_urut, nomor_sk, tmt_sk, tst_sk, keterangan, status_ttd, generated_by
                ) VALUES (
                    'struktural', :per, :kop, :sid, :pid, :jid,
                    :fmt, :urut, :nosk, :tmt, :tst, :ket, 'specimen', :uid
                )
            ");
            foreach ($rows as $r) {
                $pid = (int)($r['ptk_id'] ?? 0);
                $jid = (int)($r['jabatan_id'] ?? 0);
                $perId = (int)($r['periode_id'] ?? 0) ?: null;
                if ($pid <= 0 || $jid <= 0) continue;

                $tmt = $perId && isset($perMap[$perId]) ? $perMap[$perId]['tanggal_mulai'] : (trim((string)($r['tmt_sk'] ?? '')) ?: date('Y-m-d'));
                $tst = $perId && isset($perMap[$perId]) ? $perMap[$perId]['tanggal_selesai'] : (trim((string)($r['tst_sk'] ?? '')) ?: date('Y-m-d', strtotime('+1 year')));
                $nomorSk = Helpers::formatNomorSk($formatNo, $curNo);

                $ins->execute([
                    'per'  => $perId,
                    'kop'  => $kopId,
                    'sid'  => $sekolahId,
                    'pid'  => $pid,
                    'jid'  => $jid,
                    'fmt'  => $formatNo,
                    'urut' => $curNo,
                    'nosk' => $nomorSk,
                    'tmt'  => $tmt,
                    'tst'  => $tst,
                    'ket'  => 'SK Pengangkatan Jabatan Struktural',
                    'uid'  => $user['id'],
                ]);
                $curNo++;
                $generated++;
            }
            if ($generated === 0) {
                $pdo->rollBack();
                Response::error('Lengkapi pilihan PTK dan Jabatan pada baris pejabat.', 422);
            }
            $pdo->commit();
            Auth::log('generate_struktural', 'sk_tugas', "Terbitkan {$generated} SK Struktural sekolah ID {$sekolahId}");
            Response::success("Berhasil menerbitkan {$generated} SK Struktural! Pejabat terpilih kini dapat melihat SK-nya (SPECIMEN).");
        } catch (Throwable $e) {
            $pdo->rollBack();
            Response::error('Gagal menerbitkan SK Struktural: ' . $e->getMessage(), 500);
        }

    /**
     * 6. CRUD Jenis SK Custom (Admin)
     */
    case 'custom_type_save':
        $id          = (int)($_POST['id'] ?? 0);
        $nama        = Security::cleanString($_POST['nama'] ?? '', 120);
        $judulSk     = Security::cleanString($_POST['judul_sk'] ?? '', 220);
        $redaksi     = Security::cleanString($_POST['redaksi_pertama'] ?? '', 1000);
        $fmtDefault  = Security::cleanString($_POST['format_nomor_default'] ?? '', 120);
        $pakaiTst    = ((int)($_POST['pakai_tst'] ?? 1)) === 1 ? 1 : 0;
        $pakaiJab    = ((int)($_POST['pakai_jabatan'] ?? 0)) === 1 ? 1 : 0;

        if ($nama === '' || $judulSk === '') {
            Response::error('Nama Jenis SK dan Judul SK (TENTANG) wajib diisi.', 422);
        }

        $slug = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '_', $nama), '_'));
        if ($slug === '') $slug = 'custom_' . time();
        $reserved = ['periodik', 'sk_0_tahun', 'aktif_kembali', 'pensiun', 'struktural', 'perbaikan'];
        if (in_array($slug, $reserved, true)) {
            $slug = 'custom_' . $slug;
        }
        $slug = substr($slug, 0, 48);

        try {
            if ($id > 0) {
                db()->prepare("
                    UPDATE ref_jenis_sk
                    SET nama = :n, judul_sk = :j, redaksi_pertama = :r,
                        format_nomor_default = :f, pakai_tst = :pt, pakai_jabatan = :pj
                    WHERE id = :id
                ")->execute([
                    'n' => $nama, 'j' => $judulSk, 'r' => $redaksi ?: null,
                    'f' => $fmtDefault ?: null, 'pt' => $pakaiTst, 'pj' => $pakaiJab, 'id' => $id,
                ]);
                Auth::log('update', 'ref_jenis_sk', "Update jenis SK custom ID {$id}: {$nama}");
                Response::success("Jenis SK '{$nama}' berhasil diperbarui.");
            } else {
                // Pastikan kode unik
                $baseKode = $slug;
                $suf = 1;
                $chk = db()->prepare("SELECT id FROM ref_jenis_sk WHERE kode = :k LIMIT 1");
                while (true) {
                    $chk->execute(['k' => $slug]);
                    if (!$chk->fetch()) break;
                    $slug = substr($baseKode, 0, 44) . '_' . $suf++;
                }

                db()->prepare("
                    INSERT INTO ref_jenis_sk (kode, nama, judul_sk, redaksi_pertama, format_nomor_default, pakai_tst, pakai_jabatan)
                    VALUES (:k, :n, :j, :r, :f, :pt, :pj)
                ")->execute([
                    'k' => $slug, 'n' => $nama, 'j' => $judulSk, 'r' => $redaksi ?: null,
                    'f' => $fmtDefault ?: null, 'pt' => $pakaiTst, 'pj' => $pakaiJab,
                ]);
                $newId = (int)db()->lastInsertId();
                Auth::log('create', 'ref_jenis_sk', "Tambah jenis SK custom: {$nama}");
                Response::success("Jenis SK Custom '{$nama}' berhasil ditambahkan!", ['id' => $newId]);
            }
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                Response::error("Nama Jenis SK '{$nama}' sudah ada.", 422);
            }
            Response::error('Gagal menyimpan Jenis SK Custom.', 500);
        }

    case 'custom_type_delete':
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) Response::error('ID Jenis SK tidak valid.', 422);

        $chk = db()->prepare("SELECT COUNT(*) FROM sk_tugas WHERE jenis_sk_custom_id = :id");
        $chk->execute(['id' => $id]);
        if ((int)$chk->fetchColumn() > 0) {
            Response::error('Jenis SK ini tidak dapat dihapus karena sudah memiliki dokumen SK terbit.', 422);
        }
        db()->prepare("DELETE FROM ref_jenis_sk WHERE id = :id")->execute(['id' => $id]);
        Auth::log('delete', 'ref_jenis_sk', "Hapus jenis SK custom ID {$id}");
        Response::success('Jenis SK Custom berhasil dihapus.');

    /**
     * 7. Generate SK Custom (Massal / Satuan via Checkbox)
     */
    case 'generate_custom':
        $customId  = (int)($_POST['custom_type_id'] ?? 0);
        $ptkIds    = json_decode((string)($_POST['ptk_ids'] ?? '[]'), true);
        $formatNo  = Security::cleanString($_POST['format_nomor'] ?? '', 120);
        $nomorAwal = max(1, (int)($_POST['nomor_awal'] ?? 1));
        $tmtSk     = trim((string)($_POST['tmt_sk'] ?? date('Y-m-d')));
        $tstSk     = trim((string)($_POST['tst_sk'] ?? '')) ?: null;
        $jabatanId = (int)($_POST['jabatan_id'] ?? 0) ?: null;
        $ket       = Security::cleanString($_POST['keterangan'] ?? '', 500);
        $kopId     = (int)($_POST['kop_surat_id'] ?? 0) ?: pickDefaultKopId();

        if ($customId <= 0 || !is_array($ptkIds) || empty($ptkIds) || $formatNo === '' || $tmtSk === '') {
            Response::error('Jenis SK, minimal 1 PTK terpilih, Format Nomor SK, dan TMT wajib diisi.', 422);
        }

        $tSt = db()->prepare("SELECT * FROM ref_jenis_sk WHERE id = :id LIMIT 1");
        $tSt->execute(['id' => $customId]);
        $ctype = $tSt->fetch();
        if (!$ctype) Response::error('Jenis SK Custom tidak ditemukan.', 404);

        if ((int)$ctype['pakai_tst'] !== 1) $tstSk = null;
        if ((int)$ctype['pakai_jabatan'] !== 1) $jabatanId = null;

        $pdo = db();
        $pdo->beginTransaction();
        $generated = 0;
        $curNo = $nomorAwal;
        try {
            $pSel = $pdo->prepare("SELECT id, sekolah_id FROM ptk WHERE id = :pid LIMIT 1");
            $ins  = $pdo->prepare("
                INSERT INTO sk_tugas (
                    jenis_sk, jenis_sk_custom_id, kop_surat_id, sekolah_id, ptk_id, jabatan_id,
                    format_nomor, nomor_urut, nomor_sk, tmt_sk, tst_sk, keterangan, status_ttd, generated_by
                ) VALUES (
                    :jsk, :cid, :kop, :sid, :pid, :jid,
                    :fmt, :urut, :nosk, :tmt, :tst, :ket, 'specimen', :uid
                )
            ");
            foreach ($ptkIds as $rawPid) {
                $pSel->execute(['pid' => (int)$rawPid]);
                $ptk = $pSel->fetch();
                if (!$ptk) continue;

                $nomorSk = Helpers::formatNomorSk($formatNo, $curNo);
                $ins->execute([
                    'jsk'  => $ctype['kode'],
                    'cid'  => $ctype['id'],
                    'kop'  => $kopId,
                    'sid'  => $ptk['sekolah_id'],
                    'pid'  => $ptk['id'],
                    'jid'  => $jabatanId,
                    'fmt'  => $formatNo,
                    'urut' => $curNo,
                    'nosk' => $nomorSk,
                    'tmt'  => $tmtSk,
                    'tst'  => $tstSk,
                    'ket'  => $ket ?: $ctype['nama'],
                    'uid'  => $user['id'],
                ]);
                $curNo++;
                $generated++;
            }
            if ($generated === 0) {
                $pdo->rollBack();
                Response::error('Tidak ada PTK valid untuk diterbitkan SK.', 422);
            }
            $pdo->commit();
            Auth::log('generate_custom', 'sk_tugas', "Terbitkan {$generated} {$ctype['nama']}");
            Response::success("Berhasil menerbitkan {$generated} {$ctype['nama']}!");
        } catch (Throwable $e) {
            $pdo->rollBack();
            Response::error('Gagal menerbitkan SK Custom: ' . $e->getMessage(), 500);
        }

    case 'delete_sk':
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) Response::error('ID SK tidak valid.', 422);

        $st = db()->prepare("SELECT id, jenis_sk, nomor_sk, registrasi_id FROM sk_tugas WHERE id = :id LIMIT 1");
        $st->execute(['id' => $id]);
        $sk = $st->fetch();
        if (!$sk) Response::error('Data SK tidak ditemukan.', 404);

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare("DELETE FROM sk_tugas WHERE id = :id")->execute(['id' => $id]);
            if ($sk['jenis_sk'] === 'periodik' && !empty($sk['registrasi_id'])) {
                $pdo->prepare("UPDATE registrasi_ptk SET status = 'approved_admin' WHERE id = :rid")
                    ->execute(['rid' => $sk['registrasi_id']]);
            }
            $pdo->commit();
            Auth::log('delete_sk', 'sk_tugas', "Hapus SK {$sk['nomor_sk']}");
            Response::success("SK {$sk['nomor_sk']} berhasil dihapus.");
        } catch (Throwable $e) {
            $pdo->rollBack();
            Response::error('Gagal menghapus SK.', 500);
        }

    default:
        Response::error('Aksi tidak dikenali.', 404);
}
