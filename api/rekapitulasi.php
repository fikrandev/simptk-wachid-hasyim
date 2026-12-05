<?php
declare(strict_types=1);

define('IS_API', true);
require_once dirname(__DIR__) . '/core/bootstrap.php';

Auth::requireRoles(['admin', 'kepala_sekolah'], true);

$user   = Auth::user();
$role   = Auth::role();
$action = $_GET['action'] ?? 'semua_per_sekolah';

$scopedSekolahId = ($role === 'kepala_sekolah')
    ? (int)($user['sekolah_id'] ?? 0)
    : (int)($_GET['sekolah_id'] ?? 0);

function enrichRekapPtk(array $rows): array
{
    foreach ($rows as &$r) {
        $mk = Helpers::hitungMasaKerja($r['tmt'] ?? null);
        $r['masa_kerja'] = $mk['label'];
        $r['niy']        = ($r['niy'] ?? '') ?: Helpers::generateNiy($r['tanggal_lahir'] ?? null, $r['tmt'] ?? null, $r['pegawai_id'] ?? null);
        $isGuru          = ((int)($r['is_guru'] ?? 0)) === 1;
        $r['tanggal_pensiun'] = ($r['tanggal_pensiun'] ?? '') ?: Helpers::hitungTanggalPensiun($r['tanggal_lahir'] ?? null, $isGuru);
        $r['nama_gelar'] = trim(
            (!empty($r['gelar_depan']) ? trim((string)$r['gelar_depan']) . ' ' : '')
            . trim((string)($r['nama_ptk'] ?? ''))
            . (!empty($r['gelar_belakang']) ? ', ' . trim((string)$r['gelar_belakang']) : '')
        );
    }
    return $rows;
}

switch ($action) {
    /**
     * 1. Data PTK Semua / Per Sekolah (+ Ringkasan Statistik per Sekolah)
     */
    case 'semua_per_sekolah':
        $sumSql = "
            SELECT s.id, s.npsn, s.nama_sekolah,
                   COUNT(p.id) AS total_ptk,
                   SUM(CASE WHEN p.status_ptk = 'Aktif' THEN 1 ELSE 0 END) AS aktif,
                   SUM(CASE WHEN rt.is_guru = 1 THEN 1 ELSE 0 END) AS guru,
                   SUM(CASE WHEN COALESCE(rt.is_guru, 0) = 0 AND p.id IS NOT NULL THEN 1 ELSE 0 END) AS non_guru,
                   SUM(CASE WHEN rsk.kode = 'GTY' THEN 1 ELSE 0 END) AS gty,
                   SUM(CASE WHEN rsk.kode = 'GTT' THEN 1 ELSE 0 END) AS gtt,
                   SUM(CASE WHEN rsk.kode = 'PTY' THEN 1 ELSE 0 END) AS pty,
                   SUM(CASE WHEN rsk.kode = 'PTT' THEN 1 ELSE 0 END) AS ptt,
                   SUM(CASE WHEN p.status_ptk = 'Pensiun' THEN 1 ELSE 0 END) AS pensiun,
                   SUM(CASE WHEN p.status_ptk = 'Pengaktifan Kembali' THEN 1 ELSE 0 END) AS aktif_kembali
            FROM sekolah s
            LEFT JOIN ptk p ON p.sekolah_id = s.id
            LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
            LEFT JOIN ref_status_kepegawaian rsk ON rsk.id = p.status_kepegawaian_id
        ";
        $params = [];
        if ($scopedSekolahId > 0) {
            $sumSql .= ' WHERE s.id = :sid';
            $params['sid'] = $scopedSekolahId;
        }
        $sumSql .= ' GROUP BY s.id ORDER BY s.nama_sekolah ASC';
        $sumSt = db()->prepare($sumSql);
        $sumSt->execute($params);

        $detSql = "
            SELECT p.*, s.nama_sekolah, s.npsn,
                   rp.nama AS pendidikan_nama, ru.nama AS universitas_nama, rpr.nama AS prodi_nama,
                   rsk.nama AS status_peg_nama, rsk.kode AS status_peg_kode,
                   rt.nama AS tupoksi_nama, rt.is_guru, rbs.nama AS bidang_studi_nama, rb.nama AS bank_nama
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
        if ($scopedSekolahId > 0) {
            $detSql .= ' WHERE p.sekolah_id = :sid';
        }
        $detSql .= ' ORDER BY s.nama_sekolah ASC, p.nama_ptk ASC';
        $detSt = db()->prepare($detSql);
        $detSt->execute($params);

        Response::success('Rekapitulasi per sekolah dimuat.', [
            'summary' => $sumSt->fetchAll(),
            'items'   => enrichRekapPtk($detSt->fetchAll()),
        ]);

    /**
     * 2. Data PTK Pensiun — Pilih Berdasarkan Rentang Tanggal
     */
    case 'pensiun':
        $dateFrom = trim((string)($_GET['date_from'] ?? ''));
        $dateTo   = trim((string)($_GET['date_to'] ?? ''));

        $sql = "
            SELECT p.*, s.nama_sekolah, s.npsn,
                   rp.nama AS pendidikan_nama, rsk.kode AS status_peg_kode,
                   rt.nama AS tupoksi_nama, rt.is_guru,
                   sk.nomor_sk AS sk_pensiun_nomor, sk.tmt_sk AS sk_pensiun_tmt
            FROM ptk p
            JOIN sekolah s ON s.id = p.sekolah_id
            LEFT JOIN ref_pendidikan rp ON rp.id = p.pendidikan_id
            LEFT JOIN ref_status_kepegawaian rsk ON rsk.id = p.status_kepegawaian_id
            LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
            LEFT JOIN sk_tugas sk ON sk.ptk_id = p.id AND sk.jenis_sk = 'pensiun'
        ";
        $where  = [];
        $params = [];

        if ($scopedSekolahId > 0) {
            $where[] = 'p.sekolah_id = :sid';
            $params['sid'] = $scopedSekolahId;
        }

        if ($dateFrom !== '' && $dateTo !== '') {
            $where[] = '((p.tanggal_pensiun BETWEEN :d1 AND :d2) OR (sk.tmt_sk BETWEEN :d3 AND :d4))';
            $params['d1'] = $dateFrom;
            $params['d2'] = $dateTo;
            $params['d3'] = $dateFrom;
            $params['d4'] = $dateTo;
        } elseif ($dateFrom !== '') {
            $where[] = '(p.tanggal_pensiun >= :d1 OR sk.tmt_sk >= :d2)';
            $params['d1'] = $dateFrom;
            $params['d2'] = $dateFrom;
        } elseif ($dateTo !== '') {
            $where[] = '(p.tanggal_pensiun <= :d1 OR sk.tmt_sk <= :d2)';
            $params['d1'] = $dateTo;
            $params['d2'] = $dateTo;
        } else {
            // Default: tampilkan yang berstatus Pensiun ATAU pensiun dalam 5 tahun ke depan
            $where[] = "(p.status_ptk = 'Pensiun' OR (p.tanggal_pensiun IS NOT NULL AND p.tanggal_pensiun <= DATE_ADD(CURDATE(), INTERVAL 5 YEAR)))";
        }

        if (!empty($where)) $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= ' ORDER BY p.tanggal_pensiun ASC, s.nama_sekolah ASC';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        Response::success('Rekapitulasi PTK Pensiun dimuat.', enrichRekapPtk($stmt->fetchAll()));

    /**
     * 3. Data PTK Aktif Kembali
     */
    case 'aktif_kembali':
        $sql = "
            SELECT p.*, s.nama_sekolah, s.npsn,
                   rp.nama AS pendidikan_nama, rsk.kode AS status_peg_kode,
                   rt.nama AS tupoksi_nama, rt.is_guru,
                   sk.id AS sk_ak_id, sk.nomor_sk AS sk_ak_nomor, sk.tmt_sk AS sk_ak_tmt, sk.tst_sk AS sk_ak_tst
            FROM ptk p
            JOIN sekolah s ON s.id = p.sekolah_id
            LEFT JOIN ref_pendidikan rp ON rp.id = p.pendidikan_id
            LEFT JOIN ref_status_kepegawaian rsk ON rsk.id = p.status_kepegawaian_id
            LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
            LEFT JOIN sk_tugas sk ON sk.ptk_id = p.id AND sk.jenis_sk = 'aktif_kembali'
            WHERE (p.status_ptk = 'Pengaktifan Kembali' OR sk.id IS NOT NULL)
        ";
        $params = [];
        if ($scopedSekolahId > 0) {
            $sql .= ' AND p.sekolah_id = :sid';
            $params['sid'] = $scopedSekolahId;
        }
        $sql .= ' ORDER BY sk.id DESC, s.nama_sekolah ASC, p.nama_ptk ASC';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        Response::success('Rekapitulasi PTK Aktif Kembali dimuat.', enrichRekapPtk($stmt->fetchAll()));

    /**
     * 4. Data PTK Lengkap Multi-Filter
     */
    case 'data_ptk':
        $statusPtk = trim((string)($_GET['status_ptk'] ?? ''));
        $stPegId   = (int)($_GET['status_kepegawaian_id'] ?? 0);
        $tupoksiId = (int)($_GET['tupoksi_id'] ?? 0);
        $pendId    = (int)($_GET['pendidikan_id'] ?? 0);

        $sql = "
            SELECT p.*, s.nama_sekolah, s.npsn,
                   rp.nama AS pendidikan_nama, ru.nama AS universitas_nama, rpr.nama AS prodi_nama,
                   rsk.nama AS status_peg_nama, rsk.kode AS status_peg_kode,
                   rt.nama AS tupoksi_nama, rt.is_guru, rbs.nama AS bidang_studi_nama, rb.nama AS bank_nama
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
        if ($scopedSekolahId > 0) { $where[] = 'p.sekolah_id = :sid'; $params['sid'] = $scopedSekolahId; }
        if ($statusPtk !== '')    { $where[] = 'p.status_ptk = :st';  $params['st']  = $statusPtk; }
        if ($stPegId > 0)         { $where[] = 'p.status_kepegawaian_id = :sp'; $params['sp'] = $stPegId; }
        if ($tupoksiId > 0)       { $where[] = 'p.tupoksi_id = :tp';  $params['tp']  = $tupoksiId; }
        if ($pendId > 0)          { $where[] = 'p.pendidikan_id = :pd'; $params['pd'] = $pendId; }

        if (!empty($where)) $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= ' ORDER BY s.nama_sekolah ASC, p.nama_ptk ASC';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        Response::success('Data PTK multi-filter dimuat.', enrichRekapPtk($stmt->fetchAll()));

    default:
        Response::error('Jenis rekapitulasi tidak dikenali.', 404);
}
