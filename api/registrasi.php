<?php
declare(strict_types=1);

define('IS_API', true);
require_once dirname(__DIR__) . '/core/bootstrap.php';

Auth::requireLogin(true);

$user   = Auth::user();
$role   = Auth::role();
$action = $_GET['action'] ?? $_POST['action'] ?? 'periode_list';

$DEFAULT_PERNYATAAN = [
    'Seluruh data pribadi, pendidikan, alamat, rekening, dan kontak saya di SIMPTK sudah saya periksa dan benar.',
    'Saya bersedia melaksanakan tugas sebagai Pendidik / Tenaga Kependidikan di bawah naungan Yayasan Wachid Hasyim Surabaya sesuai peraturan yang berlaku.',
    'Saya siap menerima keputusan penempatan dan penerbitan SK Tugas dari Yayasan Wachid Hasyim Surabaya.',
];

function decodePernyataan(?string $json, array $fallback): array
{
    $arr = json_decode((string)$json, true);
    if (!is_array($arr) || empty($arr)) {
        return $fallback;
    }
    return array_values(array_filter(array_map('trim', $arr)));
}

function getActivePeriodeId(): int
{
    $id = (int)db()->query("SELECT id FROM periode_registrasi WHERE is_active = 1 ORDER BY id DESC LIMIT 1")->fetchColumn();
    if ($id > 0) return $id;
    return (int)db()->query("SELECT id FROM periode_registrasi ORDER BY id DESC LIMIT 1")->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    switch ($action) {
        case 'periode_list':
            $stmt = db()->query("
                SELECT pr.*,
                       (SELECT COUNT(*) FROM registrasi_ptk r WHERE r.periode_id = pr.id) AS total_reg,
                       (SELECT COUNT(*) FROM registrasi_ptk r WHERE r.periode_id = pr.id AND r.status = 'approved_kepsek') AS menunggu_admin,
                       (SELECT COUNT(*) FROM registrasi_ptk r WHERE r.periode_id = pr.id AND r.status IN ('approved_admin','sk_terbit')) AS disetujui_admin
                FROM periode_registrasi pr
                ORDER BY pr.is_active DESC, pr.tanggal_mulai DESC, pr.id DESC
            ");
            $rows = $stmt->fetchAll();
            foreach ($rows as &$r) {
                $r['pernyataan'] = decodePernyataan($r['pernyataan_json'] ?? null, $DEFAULT_PERNYATAAN);
            }
            Response::success('Daftar periode registrasi dimuat.', $rows);

        /**
         * PTK & Kepala Sekolah (Sebagai PTK): Status registrasi diri sendiri + biodata untuk pengecekan
         */
        case 'my_status':
            Auth::requireRoles(['ptk', 'kepala_sekolah'], true);
            $ptkId = (int)($user['ptk_id'] ?? 0);
            if ($ptkId <= 0) {
                Response::error('Akun Anda belum tertaut dengan data PTK.', 422);
            }
            $periodeId = (int)($_GET['periode_id'] ?? 0) ?: getActivePeriodeId();

            $pStmt = db()->prepare("SELECT * FROM periode_registrasi WHERE id = :id LIMIT 1");
            $pStmt->execute(['id' => $periodeId]);
            $periode = $pStmt->fetch();
            if ($periode) {
                $periode['pernyataan'] = decodePernyataan($periode['pernyataan_json'] ?? null, $DEFAULT_PERNYATAAN);
            }

            $ptkStmt = db()->prepare("
                SELECT p.*, s.nama_sekolah, s.npsn,
                       rp.nama AS pendidikan_nama, ru.nama AS universitas_nama, rpr.nama AS prodi_nama,
                       rsk.nama AS status_kepegawaian_nama, rt.nama AS tupoksi_nama, rt.is_guru,
                       rbs.nama AS bidang_studi_nama, rb.nama AS bank_nama
                FROM ptk p
                JOIN sekolah s ON s.id = p.sekolah_id
                LEFT JOIN ref_pendidikan rp ON rp.id = p.pendidikan_id
                LEFT JOIN ref_universitas ru ON ru.id = p.universitas_id
                LEFT JOIN ref_prodi rpr ON rpr.id = p.prodi_id
                LEFT JOIN ref_status_kepegawaian rsk ON rsk.id = p.status_kepegawaian_id
                LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
                LEFT JOIN ref_bidang_studi rbs ON rbs.id = p.bidang_studi_id
                LEFT JOIN ref_bank rb ON rb.id = p.bank_id
                WHERE p.id = :pid LIMIT 1
            ");
            $ptkStmt->execute(['pid' => $ptkId]);
            $ptk = $ptkStmt->fetch();
            if ($ptk) {
                $mk = Helpers::hitungMasaKerja($ptk['tmt'] ?? null);
                $ptk['masa_kerja_label'] = $mk['label'];
                $ptk['niy'] = $ptk['niy'] ?: Helpers::generateNiy($ptk['tanggal_lahir'], $ptk['tmt'], $ptk['pegawai_id']);
            }

            $reg = null;
            $sk  = null;
            if ($periode) {
                $rStmt = db()->prepare("SELECT * FROM registrasi_ptk WHERE periode_id = :per AND ptk_id = :pid LIMIT 1");
                $rStmt->execute(['per' => $periode['id'], 'pid' => $ptkId]);
                $reg = $rStmt->fetch() ?: null;

                $skStmt = db()->prepare("
                    SELECT id, nomor_sk, tmt_sk, tst_sk, status_ttd, generated_at
                    FROM sk_tugas
                    WHERE periode_id = :per AND ptk_id = :pid AND jenis_sk = 'periodik'
                    ORDER BY id DESC LIMIT 1
                ");
                $skStmt->execute(['per' => $periode['id'], 'pid' => $ptkId]);
                $sk = $skStmt->fetch() ?: null;
            }

            Response::success('Status registrasi pribadi dimuat.', [
                'periode'    => $periode,
                'ptk'        => $ptk,
                'registrasi' => $reg,
                'sk'         => $sk,
            ]);

        /**
         * Kepala Sekolah: Daftar registrasi & progress seluruh PTK di sekolahnya pada periode terpilih
         */
        case 'kepsek_list':
            Auth::requireRoles(['kepala_sekolah'], true);
            $sekolahId = (int)($user['sekolah_id'] ?? 0);
            if ($sekolahId <= 0) Response::error('Akun Kepala Sekolah belum terhubung ke sekolah.', 422);

            $periodeId = (int)($_GET['periode_id'] ?? 0) ?: getActivePeriodeId();

            $stmt = db()->prepare("
                SELECT p.id AS ptk_id, p.nik, p.niy, p.pegawai_id, p.nama_ptk, p.gelar_depan, p.gelar_belakang,
                       p.tmt, p.tanggal_lahir, rt.nama AS tupoksi_nama, rsk.kode AS status_peg_kode,
                       r.id AS reg_id, r.status AS reg_status, r.pernyataan_checked,
                       r.catatan_kepsek, r.kepsek_draft_status, r.kepsek_saved_at, r.catatan_admin,
                       r.submitted_ptk_at, r.approved_kepsek_at, r.approved_admin_at,
                       sk.id AS sk_id, sk.nomor_sk
                FROM ptk p
                LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
                LEFT JOIN ref_status_kepegawaian rsk ON rsk.id = p.status_kepegawaian_id
                LEFT JOIN registrasi_ptk r ON r.ptk_id = p.id AND r.periode_id = :per
                LEFT JOIN sk_tugas sk ON sk.ptk_id = p.id AND sk.periode_id = :per2 AND sk.jenis_sk = 'periodik'
                WHERE p.sekolah_id = :sid AND p.status_ptk IN ('Aktif','Pengaktifan Kembali')
                ORDER BY FIELD(COALESCE(r.status,'belum'), 'submitted_ptk','approved_kepsek','approved_admin','sk_terbit','rejected_admin','rejected_kepsek','draft','belum'), p.nama_ptk ASC
            ");
            $stmt->execute(['per' => $periodeId, 'per2' => $periodeId, 'sid' => $sekolahId]);
            $rows = $stmt->fetchAll();

            $stats = [
                'total_ptk'       => count($rows),
                'menunggu_kepsek' => 0,
                'masuk_admin'     => 0,
                'disetujui_admin' => 0,
                'ditolak_admin'   => 0,
                'sk_terbit'       => 0,
            ];
            foreach ($rows as &$r) {
                $r['nama_gelar'] = trim(($r['gelar_depan'] ? $r['gelar_depan'] . ' ' : '') . $r['nama_ptk'] . ($r['gelar_belakang'] ? ', ' . $r['gelar_belakang'] : ''));
                $r['masa_kerja'] = Helpers::hitungMasaKerja($r['tmt'])['label'];
                $st = $r['reg_status'] ?? 'belum';
                if ($st === 'submitted_ptk') $stats['menunggu_kepsek']++;
                if ($st === 'approved_kepsek') $stats['masuk_admin']++;
                if ($st === 'approved_admin') $stats['disetujui_admin']++;
                if ($st === 'rejected_admin') $stats['ditolak_admin']++;
                if ($st === 'sk_terbit' || !empty($r['sk_id'])) $stats['sk_terbit']++;
            }

            Response::success('Daftar registrasi sekolah dimuat.', [
                'periode_id' => $periodeId,
                'sekolah_id' => $sekolahId,
                'stats'      => $stats,
                'items'      => $rows,
            ]);

        /**
         * Admin: Lihat & Approval pengajuan registrasi per Sekolah
         */
        case 'admin_list':
            Auth::requireRoles(['admin'], true);
            $periodeId = (int)($_GET['periode_id'] ?? 0) ?: getActivePeriodeId();
            $sekolahId = (int)($_GET['sekolah_id'] ?? 0);
            $statusFil = trim((string)($_GET['status'] ?? ''));

            $sql = "
                SELECT r.*, p.nik, p.niy, p.pegawai_id, p.nama_ptk, p.gelar_depan, p.gelar_belakang,
                       p.tmt, p.tanggal_lahir,
                       s.nama_sekolah, s.npsn,
                       rt.nama AS tupoksi_nama, rsk.kode AS status_peg_kode,
                       sk.id AS sk_id, sk.nomor_sk
                FROM registrasi_ptk r
                JOIN ptk p ON p.id = r.ptk_id
                JOIN sekolah s ON s.id = r.sekolah_id
                LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
                LEFT JOIN ref_status_kepegawaian rsk ON rsk.id = p.status_kepegawaian_id
                LEFT JOIN sk_tugas sk ON sk.registrasi_id = r.id
                WHERE r.periode_id = :per
                  AND r.status IN ('approved_kepsek', 'approved_admin', 'rejected_admin', 'sk_terbit')
            ";
            $params = ['per' => $periodeId];
            if ($sekolahId > 0) {
                $sql .= ' AND r.sekolah_id = :sid';
                $params['sid'] = $sekolahId;
            }
            if ($statusFil !== '') {
                $sql .= ' AND r.status = :st';
                $params['st'] = $statusFil;
            }
            $sql .= ' ORDER BY FIELD(r.status, "approved_kepsek", "approved_admin", "sk_terbit", "rejected_admin"), s.nama_sekolah ASC, p.nama_ptk ASC';

            $stmt = db()->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            $stats = ['menunggu' => 0, 'disetujui' => 0, 'ditolak' => 0, 'sk_terbit' => 0];
            foreach ($rows as &$r) {
                $r['nama_gelar'] = trim(($r['gelar_depan'] ? $r['gelar_depan'] . ' ' : '') . $r['nama_ptk'] . ($r['gelar_belakang'] ? ', ' . $r['gelar_belakang'] : ''));
                $r['masa_kerja'] = Helpers::hitungMasaKerja($r['tmt'])['label'];
                if ($r['status'] === 'approved_kepsek') $stats['menunggu']++;
                if ($r['status'] === 'approved_admin') $stats['disetujui']++;
                if ($r['status'] === 'rejected_admin') $stats['ditolak']++;
                if ($r['status'] === 'sk_terbit') $stats['sk_terbit']++;
            }

            Response::success('Daftar approval registrasi admin dimuat.', [
                'periode_id' => $periodeId,
                'stats'      => $stats,
                'items'      => $rows,
            ]);

        default:
            Response::error('Aksi GET tidak dikenali.', 404);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Metode request tidak diizinkan.', 405);
}

Security::requireCsrf();

switch ($action) {
    /**
     * Admin: Tambah / Edit Periode Registrasi & Format Registrasi
     */
    case 'periode_save':
        Auth::requireRoles(['admin'], true);
        $id        = (int)($_POST['id'] ?? 0);
        $nama      = Security::cleanString($_POST['nama_periode'] ?? '', 120);
        $tglMulai  = trim((string)($_POST['tanggal_mulai'] ?? ''));
        $tglSel    = trim((string)($_POST['tanggal_selesai'] ?? ''));
        $formatReg = Security::cleanString($_POST['format_registrasi'] ?? '', 2000);
        $pernyRaw  = trim((string)($_POST['pernyataan_lines'] ?? ''));
        $isActive  = ((int)($_POST['is_active'] ?? 0)) === 1 ? 1 : 0;

        if ($nama === '' || $tglMulai === '' || $tglSel === '') {
            Response::error('Nama Periode, Tanggal Mulai, dan Tanggal Selesai wajib diisi.', 422);
        }
        if ($tglSel < $tglMulai) {
            Response::error('Tanggal Selesai tidak boleh sebelum Tanggal Mulai.', 422);
        }

        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $pernyRaw))));
        if (empty($lines)) {
            $lines = $DEFAULT_PERNYATAAN;
        }
        $pernyJson = json_encode($lines, JSON_UNESCAPED_UNICODE);

        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($isActive === 1) {
                $pdo->exec("UPDATE periode_registrasi SET is_active = 0");
            }
            if ($id > 0) {
                $stmt = $pdo->prepare("
                    UPDATE periode_registrasi
                    SET nama_periode = :n, tanggal_mulai = :tm, tanggal_selesai = :ts,
                        format_registrasi = :fr, pernyataan_json = :pj, is_active = :act
                    WHERE id = :id
                ");
                $stmt->execute([
                    'n' => $nama, 'tm' => $tglMulai, 'ts' => $tglSel,
                    'fr' => $formatReg ?: null, 'pj' => $pernyJson, 'act' => $isActive, 'id' => $id
                ]);
                Auth::log('update', 'periode_registrasi', "Update periode ID {$id}: {$nama}");
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO periode_registrasi (nama_periode, tanggal_mulai, tanggal_selesai, format_registrasi, pernyataan_json, is_active, created_by)
                    VALUES (:n, :tm, :ts, :fr, :pj, :act, :uid)
                ");
                $stmt->execute([
                    'n' => $nama, 'tm' => $tglMulai, 'ts' => $tglSel,
                    'fr' => $formatReg ?: null, 'pj' => $pernyJson, 'act' => $isActive, 'uid' => $user['id']
                ]);
                Auth::log('create', 'periode_registrasi', "Tambah periode: {$nama}");
            }
            $pdo->commit();
            Response::success('Periode registrasi berhasil disimpan.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            Response::error('Gagal menyimpan periode registrasi.', 500);
        }

    case 'periode_activate':
        Auth::requireRoles(['admin'], true);
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) Response::error('Periode tidak valid.', 422);
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->exec("UPDATE periode_registrasi SET is_active = 0");
            $pdo->prepare("UPDATE periode_registrasi SET is_active = 1 WHERE id = :id")->execute(['id' => $id]);
            $pdo->commit();
            Auth::log('activate', 'periode_registrasi', "Aktifkan periode ID {$id}");
            Response::success('Periode registrasi berhasil diaktifkan.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            Response::error('Gagal mengaktifkan periode.', 500);
        }

    case 'periode_delete':
        Auth::requireRoles(['admin'], true);
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) Response::error('ID tidak valid.', 422);
        $chk = db()->prepare("SELECT COUNT(*) FROM registrasi_ptk WHERE periode_id = :id");
        $chk->execute(['id' => $id]);
        if ((int)$chk->fetchColumn() > 0) {
            Response::error('Periode tidak dapat dihapus karena sudah terdapat data pengajuan registrasi PTK.', 422);
        }
        db()->prepare("DELETE FROM periode_registrasi WHERE id = :id")->execute(['id' => $id]);
        Response::success('Periode registrasi berhasil dihapus.');

    /**
     * PTK & Kepala Sekolah (Sebagai PTK): Save Draft atau Submit Pengajuan Registrasi
     */
    case 'ptk_save':
    case 'ptk_submit':
        Auth::requireRoles(['ptk', 'kepala_sekolah'], true);
        $ptkId     = (int)($user['ptk_id'] ?? 0);
        $sekolahId = (int)($user['sekolah_id'] ?? 0);
        $periodeId = (int)($_POST['periode_id'] ?? 0);
        $checked   = ((int)($_POST['pernyataan_checked'] ?? 0)) === 1 ? 1 : 0;

        if ($ptkId <= 0 || $sekolahId <= 0) {
            Response::error('Akun Anda belum terhubung dengan data PTK & Sekolah.', 422);
        }
        if ($periodeId <= 0) {
            Response::error('Periode registrasi tidak valid.', 422);
        }

        // Pastikan periode aktif
        $pSt = db()->prepare("SELECT id, is_active, nama_periode FROM periode_registrasi WHERE id = :id LIMIT 1");
        $pSt->execute(['id' => $periodeId]);
        $per = $pSt->fetch();
        if (!$per || (int)$per['is_active'] !== 1) {
            Response::error('Periode registrasi ini tidak aktif / sudah ditutup.', 422);
        }

        if ($action === 'ptk_submit' && $checked !== 1) {
            Response::error('Anda wajib mencentang seluruh pernyataan sebelum melakukan Submit registrasi.', 422);
        }

        // Cek apakah sudah ada record
        $exSt = db()->prepare("SELECT * FROM registrasi_ptk WHERE periode_id = :per AND ptk_id = :pid LIMIT 1");
        $exSt->execute(['per' => $periodeId, 'pid' => $ptkId]);
        $existing = $exSt->fetch();

        if ($existing && !in_array($existing['status'], ['draft', 'rejected_kepsek', 'rejected_admin'], true)) {
            Response::error('Pengajuan registrasi Anda sudah dikirim dan tidak dapat diubah lagi.', 422);
        }

        $targetStatus = ($action === 'ptk_submit') ? 'submitted_ptk' : 'draft';

        if ($existing) {
            $upd = db()->prepare("
                UPDATE registrasi_ptk
                SET pernyataan_checked = :chk,
                    status = :st,
                    submitted_ptk_at = IF(:st2 = 'submitted_ptk', NOW(), submitted_ptk_at),
                    kepsek_draft_status = NULL
                WHERE id = :id
            ");
            $upd->execute([
                'chk' => $checked,
                'st'  => $targetStatus,
                'st2' => $targetStatus,
                'id'  => $existing['id'],
            ]);
        } else {
            $ins = db()->prepare("
                INSERT INTO registrasi_ptk (periode_id, ptk_id, sekolah_id, pernyataan_checked, status, submitted_ptk_at)
                VALUES (:per, :pid, :sid, :chk, :st, IF(:st2 = 'submitted_ptk', NOW(), NULL))
            ");
            $ins->execute([
                'per' => $periodeId,
                'pid' => $ptkId,
                'sid' => $sekolahId,
                'chk' => $checked,
                'st'  => $targetStatus,
                'st2' => $targetStatus,
            ]);
        }

        Auth::log($action, 'registrasi', "PTK ID {$ptkId} {$action} periode {$per['nama_periode']}");
        Response::success($action === 'ptk_submit'
            ? 'Pengajuan registrasi berhasil di-submit dan dikirim kepada Kepala Sekolah!'
            : 'Draft registrasi berhasil disimpan (Save). Klik Submit jika siap dikirim ke Kepala Sekolah.');

    /**
     * Kepala Sekolah: Save Draft Keputusan (Terima/Tolak + Keterangan) atau Submit ke Admin Yayasan
     */
    case 'kepsek_save_draft':
    case 'kepsek_submit':
        Auth::requireRoles(['kepala_sekolah'], true);
        $sekolahId = (int)($user['sekolah_id'] ?? 0);
        $itemsJson = (string)($_POST['items'] ?? '[]');
        $items     = json_decode($itemsJson, true);

        if (!is_array($items) || empty($items)) {
            Response::error('Pilih minimal satu PTK dengan mencentang checkbox terlebih dahulu.', 422);
        }

        $pdo = db();
        $pdo->beginTransaction();
        $processed = 0;
        try {
            $chk = $pdo->prepare("SELECT id, status FROM registrasi_ptk WHERE id = :id AND sekolah_id = :sid LIMIT 1");

            foreach ($items as $it) {
                $regId    = (int)($it['reg_id'] ?? 0);
                $decision = ($it['decision'] ?? 'approved') === 'rejected' ? 'rejected' : 'approved';
                $catatan  = Security::cleanString($it['catatan'] ?? '', 500);

                if ($regId <= 0) continue;
                $chk->execute(['id' => $regId, 'sid' => $sekolahId]);
                $row = $chk->fetch();
                if (!$row || $row['status'] !== 'submitted_ptk') continue;

                if ($action === 'kepsek_save_draft') {
                    $pdo->prepare("
                        UPDATE registrasi_ptk
                        SET kepsek_draft_status = :ds, catatan_kepsek = :cat, kepsek_saved_at = NOW()
                        WHERE id = :id
                    ")->execute(['ds' => $decision, 'cat' => $catatan ?: null, 'id' => $regId]);
                } else {
                    $newStatus = ($decision === 'approved') ? 'approved_kepsek' : 'rejected_kepsek';
                    $pdo->prepare("
                        UPDATE registrasi_ptk
                        SET status = :st, kepsek_draft_status = :ds, catatan_kepsek = :cat, approved_kepsek_at = NOW()
                        WHERE id = :id
                    ")->execute(['st' => $newStatus, 'ds' => $decision, 'cat' => $catatan ?: null, 'id' => $regId]);
                }
                $processed++;
            }

            if ($processed === 0) {
                $pdo->rollBack();
                Response::error('Tidak ada pengajuan berstatus Menunggu Kepsek yang dapat diproses.', 422);
            }

            $pdo->commit();
            Auth::log($action, 'registrasi', "Kepsek memproses {$processed} pengajuan registrasi");
            Response::success($action === 'kepsek_save_draft'
                ? "Draft persetujuan {$processed} PTK berhasil disimpan (Save). Klik Submit untuk mengirim ke Admin Yayasan."
                : "{$processed} pengajuan registrasi berhasil di-submit! Permohonan yang diterima telah dikirim ke Admin Yayasan.");
        } catch (Throwable $e) {
            $pdo->rollBack();
            Response::error('Gagal memproses persetujuan Kepala Sekolah.', 500);
        }

    /**
     * Admin: Approval Massal (Diterima / Ditolak) via Checkbox / Checkbox All
     */
    case 'admin_approve':
        Auth::requireRoles(['admin'], true);
        $regIds   = json_decode((string)($_POST['reg_ids'] ?? '[]'), true);
        $decision = $_POST['decision'] ?? '';
        $catatan  = Security::cleanString($_POST['catatan_admin'] ?? '', 500);

        if (!is_array($regIds) || empty($regIds)) {
            Response::error('Pilih minimal satu PTK dengan mencentang checkbox terlebih dahulu.', 422);
        }
        if (!in_array($decision, ['approved_admin', 'rejected_admin'], true)) {
            Response::error('Keputusan approval tidak valid.', 422);
        }

        $pdo = db();
        $pdo->beginTransaction();
        $processed = 0;
        try {
            $upd = $pdo->prepare("
                UPDATE registrasi_ptk
                SET status = :st, catatan_admin = :cat, approved_admin_at = NOW()
                WHERE id = :id AND status IN ('approved_kepsek', 'rejected_admin', 'approved_admin')
            ");
            foreach ($regIds as $rid) {
                $id = (int)$rid;
                if ($id <= 0) continue;
                $upd->execute(['st' => $decision, 'cat' => $catatan ?: null, 'id' => $id]);
                if ($upd->rowCount() > 0) $processed++;
            }
            $pdo->commit();
            Auth::log('admin_' . $decision, 'registrasi', "Admin memproses {$processed} registrasi -> {$decision}");
            Response::success($decision === 'approved_admin'
                ? "{$processed} pengajuan registrasi DISETUJUI dan siap untuk Penerbitan SK Tugas!"
                : "{$processed} pengajuan registrasi DITOLAK.");
        } catch (Throwable $e) {
            $pdo->rollBack();
            Response::error('Gagal memproses approval Admin.', 500);
        }

    default:
        Response::error('Aksi tidak dikenali.', 404);
}
