<?php
declare(strict_types=1);

define('IS_API', true);
require_once dirname(__DIR__) . '/core/bootstrap.php';

Auth::requireLogin(true);

$user   = Auth::user();
$role   = Auth::role();
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

/**
 * Helper hitung ulang NIY & Tanggal Pensiun berdasarkan tupoksi.is_guru
 */
function computePtkDerived(?string $tanggalLahir, ?string $tmt, ?string $pegawaiId, ?int $tupoksiId): array
{
    $isGuru = false;
    if ($tupoksiId) {
        $st = db()->prepare("SELECT is_guru FROM ref_tupoksi WHERE id = :id LIMIT 1");
        $st->execute(['id' => $tupoksiId]);
        $isGuru = ((int)$st->fetchColumn()) === 1;
    }

    $niy        = Helpers::generateNiy($tanggalLahir, $tmt, $pegawaiId);
    $tglPensiun = Helpers::hitungTanggalPensiun($tanggalLahir, $isGuru);
    return [
        'is_guru'         => $isGuru,
        'niy'             => $niy,
        'tanggal_pensiun' => $tglPensiun,
    ];
}

/**
 * Lengkapi baris PTK dengan Masa Kerja real-time, NIY otomatis, nama gelar, dan URL foto
 */
function enrichPtkRow(array $row): array
{
    $mk = Helpers::hitungMasaKerja($row['tmt'] ?? null);
    $row['masa_kerja_label']  = $mk['label'];
    $row['masa_kerja_years']  = $mk['years'];
    $row['masa_kerja_months'] = $mk['months'];

    $autoNiy = Helpers::generateNiy($row['tanggal_lahir'] ?? null, $row['tmt'] ?? null, $row['pegawai_id'] ?? null);
    $row['niy_computed'] = $autoNiy;
    if (empty($row['niy']) && $autoNiy !== null) {
        $row['niy'] = $autoNiy;
    }

    $isGuru = ((int)($row['is_guru'] ?? 0)) === 1;
    $row['tanggal_pensiun_computed'] = Helpers::hitungTanggalPensiun($row['tanggal_lahir'] ?? null, $isGuru);
    if (empty($row['tanggal_pensiun']) && $row['tanggal_pensiun_computed']) {
        $row['tanggal_pensiun'] = $row['tanggal_pensiun_computed'];
    }

    $parts = array_filter([
        trim((string)($row['gelar_depan'] ?? '')),
        trim((string)($row['nama_ptk'] ?? '')),
    ]);
    $full = implode(' ', $parts);
    if (!empty($row['gelar_belakang'])) {
        $full .= ', ' . trim((string)$row['gelar_belakang']);
    }
    $row['nama_gelar'] = $full;
    $row['foto_url']   = !empty($row['foto']) ? UPLOAD_URL . '/' . ltrim((string)$row['foto'], '/') : null;

    return $row;
}

/**
 * Field yang diizinkan diubah oleh PTK / Kepala Sekolah (Sebagai PTK) sesuai guideline hal. 1-2
 */
$PTK_SELF_FIELDS = [
    'nik', 'nama_ptk', 'tempat_lahir', 'tanggal_lahir',
    'pendidikan_id', 'universitas_id', 'prodi_id',
    'alamat_kk', 'alamat_domisili', 'bank_id', 'no_rekening',
    'no_hp_aktif', 'no_hp_wa'
];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    switch ($action) {
        case 'references':
            $pdo = db();
            $data = [
                'sekolah'            => $pdo->query("SELECT id, npsn, nama_sekolah FROM sekolah ORDER BY nama_sekolah ASC")->fetchAll(),
                'pendidikan'         => $pdo->query("SELECT id, nama FROM ref_pendidikan ORDER BY urutan ASC, nama ASC")->fetchAll(),
                'universitas'        => $pdo->query("SELECT id, nama FROM ref_universitas ORDER BY nama ASC")->fetchAll(),
                'prodi'              => $pdo->query("SELECT id, nama FROM ref_prodi ORDER BY nama ASC")->fetchAll(),
                'bidang_studi'       => $pdo->query("SELECT id, nama FROM ref_bidang_studi ORDER BY nama ASC")->fetchAll(),
                'status_kepegawaian' => $pdo->query("SELECT id, nama, kode FROM ref_status_kepegawaian ORDER BY id ASC")->fetchAll(),
                'tupoksi'            => $pdo->query("SELECT id, nama, is_guru FROM ref_tupoksi ORDER BY is_guru DESC, nama ASC")->fetchAll(),
                'bank'               => $pdo->query("SELECT id, nama, kode_bank FROM ref_bank ORDER BY nama ASC")->fetchAll(),
            ];
            Response::success('Referensi PTK dimuat.', $data);

        case 'list':
            $q         = trim((string)($_GET['q'] ?? ''));
            $sekolahId = (int)($_GET['sekolah_id'] ?? 0);
            $statusPtk = trim((string)($_GET['status_ptk'] ?? ''));

            $sql = "
                SELECT p.*,
                       s.nama_sekolah, s.npsn,
                       rp.nama AS pendidikan_nama,
                       ru.nama AS universitas_nama,
                       rpr.nama AS prodi_nama,
                       rsk.nama AS status_kepegawaian_nama, rsk.kode AS status_kepegawaian_kode,
                       rt.nama AS tupoksi_nama, rt.is_guru,
                       rbs.nama AS bidang_studi_nama,
                       rb.nama AS bank_nama
                FROM ptk p
                JOIN sekolah s ON s.id = p.sekolah_id
                LEFT JOIN ref_pendidikan rp ON rp.id = p.pendidikan_id
                LEFT JOIN ref_universitas ru ON ru.id = p.universitas_id
                LEFT JOIN ref_prodi rpr ON rpr.id = p.prodi_id
                LEFT JOIN ref_status_kepegawaian rsk ON rsk.id = p.status_kepegawaian_id
                LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
                LEFT JOIN ref_bidang_studi rbs ON rbs.id = p.bidang_studi_id
                LEFT JOIN ref_bank rb ON rb.id = p.bank_id
            ";

            $where  = [];
            $params = [];

            if ($role === 'kepala_sekolah') {
                $where[] = 'p.sekolah_id = :sid_role';
                $params['sid_role'] = (int)($user['sekolah_id'] ?? 0);
            } elseif ($role === 'ptk') {
                $where[] = 'p.id = :pid_role';
                $params['pid_role'] = (int)($user['ptk_id'] ?? 0);
            } elseif ($sekolahId > 0) {
                $where[] = 'p.sekolah_id = :sid';
                $params['sid'] = $sekolahId;
            }

            if ($statusPtk !== '') {
                $where[] = 'p.status_ptk = :st';
                $params['st'] = $statusPtk;
            }

            if ($q !== '') {
                $where[] = '(p.nama_ptk LIKE :q1 OR p.nik LIKE :q2 OR p.niy LIKE :q3 OR p.pegawai_id LIKE :q4)';
                $params['q1'] = "%{$q}%";
                $params['q2'] = "%{$q}%";
                $params['q3'] = "%{$q}%";
                $params['q4'] = "%{$q}%";
            }

            if (!empty($where)) {
                $sql .= ' WHERE ' . implode(' AND ', $where);
            }
            $sql .= ' ORDER BY s.nama_sekolah ASC, p.nama_ptk ASC';

            $stmt = db()->prepare($sql);
            $stmt->execute($params);
            $rows = array_map('enrichPtkRow', $stmt->fetchAll());
            Response::success('Data PTK dimuat.', $rows);

        case 'detail':
            $id = (int)($_GET['id'] ?? 0);
            if ($id === 0 && !empty($user['ptk_id'])) {
                $id = (int)$user['ptk_id'];
            }
            if ($id <= 0) {
                Response::error('Data PTK tidak ditemukan untuk akun Anda.', 404);
            }

            $stmt = db()->prepare("
                SELECT p.*,
                       s.nama_sekolah, s.npsn,
                       rp.nama AS pendidikan_nama,
                       ru.nama AS universitas_nama,
                       rpr.nama AS prodi_nama,
                       rsk.nama AS status_kepegawaian_nama,
                       rt.nama AS tupoksi_nama, rt.is_guru,
                       rbs.nama AS bidang_studi_nama,
                       rb.nama AS bank_nama
                FROM ptk p
                JOIN sekolah s ON s.id = p.sekolah_id
                LEFT JOIN ref_pendidikan rp ON rp.id = p.pendidikan_id
                LEFT JOIN ref_universitas ru ON ru.id = p.universitas_id
                LEFT JOIN ref_prodi rpr ON rpr.id = p.prodi_id
                LEFT JOIN ref_status_kepegawaian rsk ON rsk.id = p.status_kepegawaian_id
                LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
                LEFT JOIN ref_bidang_studi rbs ON rbs.id = p.bidang_studi_id
                LEFT JOIN ref_bank rb ON rb.id = p.bank_id
                WHERE p.id = :id LIMIT 1
            ");
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            if (!$row) {
                Response::error('Data PTK tidak ditemukan.', 404);
            }

            // Otorisasi akses detail
            if ($role === 'ptk' && (int)$row['id'] !== (int)($user['ptk_id'] ?? 0)) {
                Response::error('Anda hanya dapat melihat data pribadi Anda.', 403);
            }
            if ($role === 'kepala_sekolah' && (int)$row['sekolah_id'] !== (int)($user['sekolah_id'] ?? 0) && (int)$row['id'] !== (int)($user['ptk_id'] ?? 0)) {
                Response::error('Anda hanya dapat melihat data PTK di sekolah Anda.', 403);
            }

            Response::success('Detail PTK dimuat.', enrichPtkRow($row));

        case 'changes_list':
            $sql = "
                SELECT c.*, p.nama_ptk, p.nik, s.nama_sekolah,
                       u.nama_lengkap AS pengaju_nama, ua.nama_lengkap AS pemroses_nama
                FROM pengajuan_perubahan_ptk c
                JOIN ptk p ON p.id = c.ptk_id
                JOIN sekolah s ON s.id = p.sekolah_id
                JOIN users u ON u.id = c.diajukan_oleh
                LEFT JOIN users ua ON ua.id = c.diproses_oleh
            ";
            $params = [];
            if ($role !== 'admin') {
                $sql .= ' WHERE c.ptk_id = :pid';
                $params['pid'] = (int)($user['ptk_id'] ?? 0);
            }
            $sql .= ' ORDER BY FIELD(c.status, "pending", "disetujui", "ditolak"), c.created_at DESC';
            $stmt = db()->prepare($sql);
            $stmt->execute($params);
            $items = $stmt->fetchAll();
            foreach ($items as &$it) {
                $it['data_sebelum'] = json_decode((string)$it['data_sebelum'], true) ?: [];
                $it['data_usulan']  = json_decode((string)$it['data_usulan'], true) ?: [];
            }
            Response::success('Riwayat pengajuan perubahan PTK dimuat.', $items);

        default:
            Response::error('Aksi GET tidak dikenali.', 404);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Metode tidak diizinkan.', 405);
}

Security::requireCsrf();

$allowedPhotoExt  = ['jpg', 'jpeg', 'png', 'webp'];
$allowedPhotoMime = ['image/jpeg', 'image/png', 'image/webp'];

switch ($action) {
    /**
     * Admin: Tambah / Edit Data PTK secara penuh
     */
    case 'save':
        Auth::requireRoles(['admin'], true);

        $id          = (int)($_POST['id'] ?? 0);
        $sekolahId   = (int)($_POST['sekolah_id'] ?? 0);
        $nik         = Security::cleanString($_POST['nik'] ?? '', 20);
        $pegawaiId   = Security::cleanString($_POST['pegawai_id'] ?? '', 10);
        $namaPtk     = Security::cleanString($_POST['nama_ptk'] ?? '', 150);
        $gelarDepan  = Security::cleanString($_POST['gelar_depan'] ?? '', 40);
        $gelarBelak  = Security::cleanString($_POST['gelar_belakang'] ?? '', 60);
        $tempatLahir = Security::cleanString($_POST['tempat_lahir'] ?? '', 100);
        $tglLahir    = trim((string)($_POST['tanggal_lahir'] ?? '')) ?: null;

        $pendidikanId = (int)($_POST['pendidikan_id'] ?? 0) ?: null;
        $univId       = (int)($_POST['universitas_id'] ?? 0) ?: null;
        $prodiId      = (int)($_POST['prodi_id'] ?? 0) ?: null;
        $statusPegId  = (int)($_POST['status_kepegawaian_id'] ?? 0) ?: null;
        $tupoksiId    = (int)($_POST['tupoksi_id'] ?? 0) ?: null;
        $bidangId     = (int)($_POST['bidang_studi_id'] ?? 0) ?: null;

        $tmt          = trim((string)($_POST['tmt'] ?? '')) ?: null;
        $tmtGtyPty    = trim((string)($_POST['tmt_gty_pty'] ?? '')) ?: null;
        $alamatKk     = Security::cleanString($_POST['alamat_kk'] ?? '', 500);
        $alamatDom    = Security::cleanString($_POST['alamat_domisili'] ?? '', 500);
        $bankId       = (int)($_POST['bank_id'] ?? 0) ?: null;
        $noRek        = Security::cleanString($_POST['no_rekening'] ?? '', 50);
        $hpAktif      = Security::cleanString($_POST['no_hp_aktif'] ?? '', 25);
        $hpWa         = Security::cleanString($_POST['no_hp_wa'] ?? '', 25);
        $emailBelajar = Security::cleanString($_POST['email_belajar'] ?? '', 150);
        $emailPribadi = Security::cleanString($_POST['email_pribadi'] ?? '', 150);
        $statusPtk    = $_POST['status_ptk'] ?? 'Aktif';

        if (!in_array($statusPtk, ['Aktif', 'Mengundurkan Diri', 'Pensiun', 'Pengaktifan Kembali'], true)) {
            $statusPtk = 'Aktif';
        }
        if ($sekolahId <= 0 || $nik === '' || $namaPtk === '') {
            Response::error('Unit Sekolah, NIK, dan Nama PTK wajib diisi.', 422);
        }

        // Hitung otomatis NIY & Tanggal Pensiun
        $derived = computePtkDerived($tglLahir, $tmt, $pegawaiId ?: null, $tupoksiId);
        // Jika bukan guru, kosongkan bidang studi
        if (!$derived['is_guru']) {
            $bidangId = null;
        }

        $old = null;
        if ($id > 0) {
            $st = db()->prepare("SELECT * FROM ptk WHERE id = :id LIMIT 1");
            $st->execute(['id' => $id]);
            $old = $st->fetch();
            if (!$old) Response::error('Data PTK tidak ditemukan.', 404);
        }

        $fotoPath = $old['foto'] ?? null;
        $newFoto  = null;
        if (isset($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = Security::handleUpload($_FILES['foto'], 'foto_ptk', $allowedPhotoExt, $allowedPhotoMime, MAX_UPLOAD_IMAGE);
            if (!$up['ok']) Response::error('Foto PTK: ' . $up['error'], 422);
            $newFoto  = $up['path'];
            $fotoPath = $newFoto;
        }

        $params = [
            'sekolah_id' => $sekolahId,
            'nik'        => $nik,
            'pegawai_id' => $pegawaiId ?: null,
            'niy'        => $derived['niy'],
            'nama_ptk'   => $namaPtk,
            'g_depan'    => $gelarDepan ?: null,
            'g_belak'    => $gelarBelak ?: null,
            'tmp_lahir'  => $tempatLahir ?: null,
            'tgl_lahir'  => $tglLahir,
            'pend_id'    => $pendidikanId,
            'univ_id'    => $univId,
            'prodi_id'   => $prodiId,
            'st_peg_id'  => $statusPegId,
            'tupoksi_id' => $tupoksiId,
            'bidang_id'  => $bidangId,
            'tmt'        => $tmt,
            'tmt_gty'    => $tmtGtyPty,
            'tgl_pens'   => $derived['tanggal_pensiun'],
            'alamat_kk'  => $alamatKk ?: null,
            'alamat_dom' => $alamatDom ?: null,
            'bank_id'    => $bankId,
            'no_rek'     => $noRek ?: null,
            'hp_aktif'   => $hpAktif ?: null,
            'hp_wa'      => $hpWa ?: null,
            'em_belajar' => $emailBelajar ?: null,
            'em_pribadi' => $emailPribadi ?: null,
            'foto'       => $fotoPath,
            'status_ptk' => $statusPtk,
        ];

        try {
            if ($id > 0) {
                $params['id'] = $id;
                $stmt = db()->prepare("
                    UPDATE ptk SET
                        sekolah_id = :sekolah_id, nik = :nik, pegawai_id = :pegawai_id, niy = :niy,
                        nama_ptk = :nama_ptk, gelar_depan = :g_depan, gelar_belakang = :g_belak,
                        tempat_lahir = :tmp_lahir, tanggal_lahir = :tgl_lahir,
                        pendidikan_id = :pend_id, universitas_id = :univ_id, prodi_id = :prodi_id,
                        status_kepegawaian_id = :st_peg_id, tupoksi_id = :tupoksi_id, bidang_studi_id = :bidang_id,
                        tmt = :tmt, tmt_gty_pty = :tmt_gty, tanggal_pensiun = :tgl_pens,
                        alamat_kk = :alamat_kk, alamat_domisili = :alamat_dom,
                        bank_id = :bank_id, no_rekening = :no_rek,
                        no_hp_aktif = :hp_aktif, no_hp_wa = :hp_wa,
                        email_belajar = :em_belajar, email_pribadi = :em_pribadi,
                        foto = :foto, status_ptk = :status_ptk
                    WHERE id = :id
                ");
                $stmt->execute($params);
                if ($newFoto && !empty($old['foto'])) Security::deleteUpload($old['foto']);

                // Sinkronkan sekolah_id di tabel users bila PTK sudah punya akun
                db()->prepare("UPDATE users SET sekolah_id = :sid, nama_lengkap = :nl WHERE ptk_id = :pid")
                    ->execute(['sid' => $sekolahId, 'nl' => $namaPtk, 'pid' => $id]);

                Auth::log('update', 'ptk', "Update PTK ID {$id}: {$namaPtk}");
                Response::success('Data PTK berhasil diperbarui.', ['niy' => $derived['niy'], 'tanggal_pensiun' => $derived['tanggal_pensiun']]);
            } else {
                $stmt = db()->prepare("
                    INSERT INTO ptk (
                        sekolah_id, nik, pegawai_id, niy, nama_ptk, gelar_depan, gelar_belakang,
                        tempat_lahir, tanggal_lahir, pendidikan_id, universitas_id, prodi_id,
                        status_kepegawaian_id, tupoksi_id, bidang_studi_id, tmt, tmt_gty_pty, tanggal_pensiun,
                        alamat_kk, alamat_domisili, bank_id, no_rekening, no_hp_aktif, no_hp_wa,
                        email_belajar, email_pribadi, foto, status_ptk
                    ) VALUES (
                        :sekolah_id, :nik, :pegawai_id, :niy, :nama_ptk, :g_depan, :g_belak,
                        :tmp_lahir, :tgl_lahir, :pend_id, :univ_id, :prodi_id,
                        :st_peg_id, :tupoksi_id, :bidang_id, :tmt, :tmt_gty, :tgl_pens,
                        :alamat_kk, :alamat_dom, :bank_id, :no_rek, :hp_aktif, :hp_wa,
                        :em_belajar, :em_pribadi, :foto, :status_ptk
                    )
                ");
                $stmt->execute($params);
                Auth::log('create', 'ptk', "Tambah PTK: {$namaPtk} (NIK {$nik})");
                Response::success('Data PTK baru berhasil ditambahkan.', ['niy' => $derived['niy'], 'tanggal_pensiun' => $derived['tanggal_pensiun']]);
            }
        } catch (PDOException $e) {
            if ($newFoto) Security::deleteUpload($newFoto);
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                Response::error('NIK atau NIY sudah terdaftar pada PTK lain.', 422);
            }
            Response::error('Gagal menyimpan data PTK.', 500);
        }

    /**
     * PTK & Kepala Sekolah (Sebagai PTK): Simpan Draft data pribadi (hanya field yg diizinkan, sebelum submit)
     */
    case 'save_self':
        Auth::requireRoles(['ptk', 'kepala_sekolah'], true);
        $pid = (int)($user['ptk_id'] ?? 0);
        if ($pid <= 0) Response::error('Akun Anda belum tertaut ke data PTK.', 422);

        $st = db()->prepare("SELECT * FROM ptk WHERE id = :id LIMIT 1");
        $st->execute(['id' => $pid]);
        $current = $st->fetch();
        if (!$current) Response::error('Data PTK tidak ditemukan.', 404);
        if ((int)$current['is_submitted'] === 1) {
            Response::error('Data pribadi Anda sudah di-submit dan terkunci. Silakan gunakan tombol Ajukan Perubahan Data.', 403);
        }

        $nik = Security::cleanString($_POST['nik'] ?? $current['nik'], 20);
        $namaPtk = Security::cleanString($_POST['nama_ptk'] ?? $current['nama_ptk'], 150);
        if ($nik === '' || $namaPtk === '') {
            Response::error('NIK dan Nama PTK wajib diisi.', 422);
        }

        $tglLahir = trim((string)($_POST['tanggal_lahir'] ?? '')) ?: null;
        $fotoPath = $current['foto'];
        $newFoto  = null;
        if (isset($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = Security::handleUpload($_FILES['foto'], 'foto_ptk', $allowedPhotoExt, $allowedPhotoMime, MAX_UPLOAD_IMAGE);
            if (!$up['ok']) Response::error('Foto: ' . $up['error'], 422);
            $newFoto  = $up['path'];
            $fotoPath = $newFoto;
        }

        $derived = computePtkDerived($tglLahir, $current['tmt'], $current['pegawai_id'], $current['tupoksi_id'] ? (int)$current['tupoksi_id'] : null);

        try {
            $upd = db()->prepare("
                UPDATE ptk SET
                    nik = :nik, nama_ptk = :nama, tempat_lahir = :tmp, tanggal_lahir = :tgl,
                    pendidikan_id = :pend, universitas_id = :univ, prodi_id = :prodi,
                    alamat_kk = :akk, alamat_domisili = :adom,
                    bank_id = :bank, no_rekening = :rek,
                    no_hp_aktif = :hpa, no_hp_wa = :hpw,
                    foto = :foto, niy = :niy, tanggal_pensiun = :pens
                WHERE id = :id
            ");
            $upd->execute([
                'nik'   => $nik,
                'nama'  => $namaPtk,
                'tmp'   => Security::cleanString($_POST['tempat_lahir'] ?? '', 100) ?: null,
                'tgl'   => $tglLahir,
                'pend'  => (int)($_POST['pendidikan_id'] ?? 0) ?: null,
                'univ'  => (int)($_POST['universitas_id'] ?? 0) ?: null,
                'prodi' => (int)($_POST['prodi_id'] ?? 0) ?: null,
                'akk'   => Security::cleanString($_POST['alamat_kk'] ?? '', 500) ?: null,
                'adom'  => Security::cleanString($_POST['alamat_domisili'] ?? '', 500) ?: null,
                'bank'  => (int)($_POST['bank_id'] ?? 0) ?: null,
                'rek'   => Security::cleanString($_POST['no_rekening'] ?? '', 50) ?: null,
                'hpa'   => Security::cleanString($_POST['no_hp_aktif'] ?? '', 25) ?: null,
                'hpw'   => Security::cleanString($_POST['no_hp_wa'] ?? '', 25) ?: null,
                'foto'  => $fotoPath,
                'niy'   => $derived['niy'],
                'pens'  => $derived['tanggal_pensiun'],
                'id'    => $pid,
            ]);
            if ($newFoto && !empty($current['foto'])) Security::deleteUpload($current['foto']);
            Auth::log('save_self', 'ptk', "PTK ID {$pid} menyimpan draft data pribadi");
            Response::success('Draft data pribadi Anda berhasil disimpan.');
        } catch (PDOException $e) {
            if ($newFoto) Security::deleteUpload($newFoto);
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                Response::error('NIK sudah digunakan oleh PTK lain.', 422);
            }
            Response::error('Gagal menyimpan data pribadi.', 500);
        }

    /**
     * PTK & Kepala Sekolah (Sebagai PTK): Submit & Kunci data pribadi
     */
    case 'submit_self':
        Auth::requireRoles(['ptk', 'kepala_sekolah'], true);
        $pid = (int)($user['ptk_id'] ?? 0);
        if ($pid <= 0) Response::error('Akun belum terhubung ke data PTK.', 422);

        db()->prepare("UPDATE ptk SET is_submitted = 1, submitted_at = NOW() WHERE id = :id")->execute(['id' => $pid]);
        Auth::log('submit_self', 'ptk', "PTK ID {$pid} melakukan submit & kunci data pribadi");
        Response::success('Data pribadi berhasil di-submit dan sekarang terkunci. Untuk perubahan selanjutnya silakan ajukan perubahan data ke Admin.');

    /**
     * PTK & Kepala Sekolah (Sebagai PTK): Ajukan Perubahan Data (untuk field yg diizinkan)
     */
    case 'request_change':
        Auth::requireRoles(['ptk', 'kepala_sekolah'], true);
        $pid = (int)($user['ptk_id'] ?? 0);
        if ($pid <= 0) Response::error('Akun belum terhubung ke data PTK.', 422);

        $st = db()->prepare("SELECT * FROM ptk WHERE id = :id LIMIT 1");
        $st->execute(['id' => $pid]);
        $current = $st->fetch();
        if (!$current) Response::error('Data PTK tidak ditemukan.', 404);

        $alasan = Security::cleanString($_POST['alasan'] ?? '', 1000);
        if ($alasan === '') {
            Response::error('Alasan pengajuan perubahan data wajib diisi.', 422);
        }

        $before = [];
        $usulan = [];
        $intCols = ['pendidikan_id', 'universitas_id', 'prodi_id', 'bank_id'];

        foreach ($PTK_SELF_FIELDS as $f) {
            if (!array_key_exists($f, $_POST)) continue;
            $oldVal = $current[$f] ?? null;
            $newVal = trim((string)$_POST[$f]);
            $newVal = ($newVal === '') ? null : $newVal;
            if (in_array($f, $intCols, true)) {
                $oldVal = $oldVal ? (int)$oldVal : null;
                $newVal = $newVal ? (int)$newVal : null;
            }
            if ((string)$oldVal !== (string)$newVal) {
                $before[$f] = $oldVal;
                $usulan[$f] = $newVal;
            }
        }

        if (isset($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = Security::handleUpload($_FILES['foto'], 'foto_ptk', $allowedPhotoExt, $allowedPhotoMime, MAX_UPLOAD_IMAGE);
            if (!$up['ok']) Response::error('Foto: ' . $up['error'], 422);
            $before['foto'] = $current['foto'];
            $usulan['foto'] = $up['path'];
        }

        if (empty($usulan)) {
            Response::error('Tidak ada perubahan data yang terdeteksi. Ubah minimal satu data yang ingin diperbaiki.', 422);
        }

        $ins = db()->prepare("
            INSERT INTO pengajuan_perubahan_ptk (ptk_id, diajukan_oleh, data_sebelum, data_usulan, alasan, status)
            VALUES (:pid, :uid, :bef, :usu, :als, 'pending')
        ");
        $ins->execute([
            'pid' => $pid,
            'uid' => $user['id'],
            'bef' => json_encode($before, JSON_UNESCAPED_UNICODE),
            'usu' => json_encode($usulan, JSON_UNESCAPED_UNICODE),
            'als' => $alasan,
        ]);

        Auth::log('request_change', 'ptk', "PTK ID {$pid} mengajukan perubahan data");
        Response::success('Pengajuan perubahan data pribadi berhasil dikirim ke Admin Yayasan.');

    /**
     * Admin: Approval Pengajuan Perubahan Data PTK
     */
    case 'approve_change':
        Auth::requireRoles(['admin'], true);
        $changeId = (int)($_POST['change_id'] ?? 0);
        $decision = $_POST['decision'] ?? '';
        $catatan  = Security::cleanString($_POST['catatan_admin'] ?? '', 500);

        if ($changeId <= 0 || !in_array($decision, ['disetujui', 'ditolak'], true)) {
            Response::error('Parameter persetujuan tidak valid.', 422);
        }

        $st = db()->prepare("SELECT * FROM pengajuan_perubahan_ptk WHERE id = :id LIMIT 1");
        $st->execute(['id' => $changeId]);
        $req = $st->fetch();
        if (!$req) Response::error('Pengajuan tidak ditemukan.', 404);
        if ($req['status'] !== 'pending') Response::error('Pengajuan ini sudah diproses.', 422);

        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($decision === 'disetujui') {
                $usulan = json_decode((string)$req['data_usulan'], true) ?: [];
                $allowed = array_merge($PTK_SELF_FIELDS, ['foto']);
                $sets = [];
                $params = ['pid' => $req['ptk_id']];
                foreach ($usulan as $col => $val) {
                    if (in_array($col, $allowed, true)) {
                        $sets[] = "`{$col}` = :{$col}";
                        $params[$col] = $val;
                    }
                }
                if (!empty($sets)) {
                    $pdo->prepare("UPDATE ptk SET " . implode(', ', $sets) . " WHERE id = :pid")->execute($params);

                    // Hitung ulang NIY & Tanggal Pensiun setelah perubahan diterapkan
                    $curSt = $pdo->prepare("SELECT tanggal_lahir, tmt, pegawai_id, tupoksi_id, nama_ptk FROM ptk WHERE id = :pid");
                    $curSt->execute(['pid' => $req['ptk_id']]);
                    $curPtk = $curSt->fetch();
                    if ($curPtk) {
                        $derived = computePtkDerived($curPtk['tanggal_lahir'], $curPtk['tmt'], $curPtk['pegawai_id'], $curPtk['tupoksi_id'] ? (int)$curPtk['tupoksi_id'] : null);
                        $pdo->prepare("UPDATE ptk SET niy = :niy, tanggal_pensiun = :pens WHERE id = :pid")
                            ->execute(['niy' => $derived['niy'], 'pens' => $derived['tanggal_pensiun'], 'pid' => $req['ptk_id']]);
                        $pdo->prepare("UPDATE users SET nama_lengkap = :nl WHERE ptk_id = :pid")
                            ->execute(['nl' => $curPtk['nama_ptk'], 'pid' => $req['ptk_id']]);
                    }
                }
            }

            $pdo->prepare("
                UPDATE pengajuan_perubahan_ptk
                SET status = :st, catatan_admin = :cat, diproses_oleh = :uid, diproses_at = NOW()
                WHERE id = :id
            ")->execute([
                'st'  => $decision,
                'cat' => $catatan ?: null,
                'uid' => $user['id'],
                'id'  => $changeId,
            ]);

            $pdo->commit();
            Auth::log('approve_change_' . $decision, 'ptk', "Pengajuan perubahan PTK #{$changeId} {$decision}");
            Response::success($decision === 'disetujui'
                ? 'Perubahan data PTK disetujui dan otomatis diterapkan.'
                : 'Pengajuan perubahan data PTK ditolak.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            Response::error('Gagal memproses persetujuan: ' . $e->getMessage(), 500);
        }

    case 'toggle_lock':
        Auth::requireRoles(['admin'], true);
        $id   = (int)($_POST['id'] ?? 0);
        $lock = ((int)($_POST['is_submitted'] ?? 0)) === 1 ? 1 : 0;
        db()->prepare("UPDATE ptk SET is_submitted = :l, submitted_at = IF(:l2 = 1, NOW(), NULL) WHERE id = :id")
            ->execute(['l' => $lock, 'l2' => $lock, 'id' => $id]);
        Response::success($lock ? 'Data PTK dikunci.' : 'Kunci data PTK dibuka.');

    case 'delete':
        Auth::requireRoles(['admin'], true);
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) Response::error('ID tidak valid.', 422);
        $old = db()->prepare("SELECT nama_ptk, foto FROM ptk WHERE id = :id LIMIT 1");
        $old->execute(['id' => $id]);
        $row = $old->fetch();
        if (!$row) Response::error('Data PTK tidak ditemukan.', 404);

        db()->prepare("DELETE FROM ptk WHERE id = :id")->execute(['id' => $id]);
        Security::deleteUpload($row['foto']);
        Auth::log('delete', 'ptk', "Hapus PTK: {$row['nama_ptk']}");
        Response::success('Data PTK berhasil dihapus.');

    /**
     * Admin: Import Excel Massal Data PTK
     */
    case 'import':
        Auth::requireRoles(['admin'], true);
        $rows = json_decode((string)($_POST['rows'] ?? '[]'), true);
        if (!is_array($rows) || empty($rows)) {
            Response::error('Tidak ada data PTK valid untuk diimpor.', 422);
        }

        $pdo = db();
        // Cache lookup map untuk performa sangat cepat (zero N+1 query!)
        $mapLookup = function (string $sql, string $keyCol = 'nama') use ($pdo): array {
            $out = [];
            foreach ($pdo->query($sql)->fetchAll() as $r) {
                $out[mb_strtolower(trim((string)$r[$keyCol]))] = (int)$r['id'];
            }
            return $out;
        };

        $sekByNpsn = $mapLookup("SELECT id, npsn FROM sekolah", 'npsn');
        $sekByName = $mapLookup("SELECT id, nama_sekolah FROM sekolah", 'nama_sekolah');
        $pendMap   = $mapLookup("SELECT id, nama FROM ref_pendidikan");
        $univMap   = $mapLookup("SELECT id, nama FROM ref_universitas");
        $prodiMap  = $mapLookup("SELECT id, nama FROM ref_prodi");
        $stPegMap  = $mapLookup("SELECT id, nama FROM ref_status_kepegawaian");
        $stKodMap  = $mapLookup("SELECT id, kode FROM ref_status_kepegawaian WHERE kode IS NOT NULL", 'kode');
        $tupMap    = $mapLookup("SELECT id, nama FROM ref_tupoksi");
        $bidMap    = $mapLookup("SELECT id, nama FROM ref_bidang_studi");
        $bankMap   = $mapLookup("SELECT id, nama FROM ref_bank");

        $tupIsGuru = [];
        foreach ($pdo->query("SELECT id, is_guru FROM ref_tupoksi")->fetchAll() as $t) {
            $tupIsGuru[(int)$t['id']] = ((int)$t['is_guru']) === 1;
        }

        $pdo->beginTransaction();
        $inserted = 0;
        $skipped  = 0;
        try {
            $stmt = $pdo->prepare("
                INSERT IGNORE INTO ptk (
                    sekolah_id, nik, pegawai_id, niy, nama_ptk, gelar_depan, gelar_belakang,
                    tempat_lahir, tanggal_lahir, pendidikan_id, universitas_id, prodi_id,
                    status_kepegawaian_id, tupoksi_id, bidang_studi_id, tmt, tmt_gty_pty, tanggal_pensiun,
                    alamat_kk, alamat_domisili, bank_id, no_rekening, no_hp_aktif, no_hp_wa,
                    email_belajar, email_pribadi, status_ptk
                ) VALUES (
                    :sekolah_id, :nik, :pegawai_id, :niy, :nama_ptk, :g_depan, :g_belak,
                    :tmp_lahir, :tgl_lahir, :pend_id, :univ_id, :prodi_id,
                    :st_peg_id, :tupoksi_id, :bidang_id, :tmt, :tmt_gty, :tgl_pens,
                    :alamat_kk, :alamat_dom, :bank_id, :no_rek, :hp_aktif, :hp_wa,
                    :em_belajar, :em_pribadi, :status_ptk
                )
            ");

            $cleanDate = static fn($v) => ($v && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string)$v))) ? trim((string)$v) : null;

            foreach ($rows as $r) {
                $nik     = Security::cleanString($r['nik'] ?? '', 20);
                $namaPtk = Security::cleanString($r['nama_ptk'] ?? '', 150);
                $sekKey  = mb_strtolower(trim((string)($r['npsn_atau_sekolah'] ?? '')));
                $sid     = $sekByNpsn[$sekKey] ?? $sekByName[$sekKey] ?? 0;

                if ($nik === '' || $namaPtk === '' || $sid <= 0) {
                    $skipped++;
                    continue;
                }

                $pegId    = Security::cleanString($r['pegawai_id'] ?? '', 10) ?: null;
                $tglLahir = $cleanDate($r['tanggal_lahir'] ?? null);
                $tmt      = $cleanDate($r['tmt'] ?? null);
                $tmtGty   = $cleanDate($r['tmt_gty_pty'] ?? null);

                $tupId    = $tupMap[mb_strtolower(trim((string)($r['tupoksi'] ?? '')))] ?? null;
                $isGuru   = $tupId ? ($tupIsGuru[$tupId] ?? false) : false;
                $niy      = Helpers::generateNiy($tglLahir, $tmt, $pegId);
                $tglPens  = Helpers::hitungTanggalPensiun($tglLahir, $isGuru);

                $stKey = mb_strtolower(trim((string)($r['status_kepegawaian'] ?? '')));
                $stPegId = $stPegMap[$stKey] ?? $stKodMap[$stKey] ?? null;

                $statusPtk = trim((string)($r['status_ptk'] ?? 'Aktif'));
                if (!in_array($statusPtk, ['Aktif', 'Mengundurkan Diri', 'Pensiun', 'Pengaktifan Kembali'], true)) {
                    $statusPtk = 'Aktif';
                }

                $stmt->execute([
                    'sekolah_id' => $sid,
                    'nik'        => $nik,
                    'pegawai_id' => $pegId,
                    'niy'        => $niy,
                    'nama_ptk'   => $namaPtk,
                    'g_depan'    => Security::cleanString($r['gelar_depan'] ?? '', 40) ?: null,
                    'g_belak'    => Security::cleanString($r['gelar_belakang'] ?? '', 60) ?: null,
                    'tmp_lahir'  => Security::cleanString($r['tempat_lahir'] ?? '', 100) ?: null,
                    'tgl_lahir'  => $tglLahir,
                    'pend_id'    => $pendMap[mb_strtolower(trim((string)($r['pendidikan'] ?? '')))] ?? null,
                    'univ_id'    => $univMap[mb_strtolower(trim((string)($r['universitas'] ?? '')))] ?? null,
                    'prodi_id'   => $prodiMap[mb_strtolower(trim((string)($r['prodi'] ?? '')))] ?? null,
                    'st_peg_id'  => $stPegId,
                    'tupoksi_id' => $tupId,
                    'bidang_id'  => $isGuru ? ($bidMap[mb_strtolower(trim((string)($r['bidang_studi'] ?? '')))] ?? null) : null,
                    'tmt'        => $tmt,
                    'tmt_gty'    => $tmtGty,
                    'tgl_pens'   => $tglPens,
                    'alamat_kk'  => Security::cleanString($r['alamat_kk'] ?? '', 500) ?: null,
                    'alamat_dom' => Security::cleanString($r['alamat_domisili'] ?? '', 500) ?: null,
                    'bank_id'    => $bankMap[mb_strtolower(trim((string)($r['bank'] ?? '')))] ?? null,
                    'no_rek'     => Security::cleanString($r['no_rekening'] ?? '', 50) ?: null,
                    'hp_aktif'   => Security::cleanString($r['no_hp_aktif'] ?? '', 25) ?: null,
                    'hp_wa'      => Security::cleanString($r['no_hp_wa'] ?? '', 25) ?: null,
                    'em_belajar' => Security::cleanString($r['email_belajar'] ?? '', 150) ?: null,
                    'em_pribadi' => Security::cleanString($r['email_pribadi'] ?? '', 150) ?: null,
                    'status_ptk' => $statusPtk,
                ]);
                if ($stmt->rowCount() > 0) $inserted++; else $skipped++;
            }

            $pdo->commit();
            Auth::log('import', 'ptk', "Impor {$inserted} PTK baru, {$skipped} dilewati");
            Response::success("Impor PTK selesai: {$inserted} data baru ditambahkan, {$skipped} dilewati (duplikat / sekolah tidak ditemukan).");
        } catch (Throwable $e) {
            $pdo->rollBack();
            Response::error('Gagal melakukan impor data PTK: ' . $e->getMessage(), 500);
        }

    default:
        Response::error('Aksi tidak dikenali.', 404);
}
