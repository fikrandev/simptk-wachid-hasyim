<?php
declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';

Auth::requireLogin(false);

$user = Auth::user();
$role = Auth::role();
$type = preg_replace('/[^a-z0-9_]/', '', strtolower($_GET['type'] ?? ''));

// Ambil Kop Surat aktif terbaru (jika sudah diunggah Admin di Tahap 1)
$kop = db()->query("SELECT * FROM kop_surat WHERE is_active = 1 ORDER BY tahun_akhir DESC, id DESC LIMIT 1")->fetch();
$kopUrl = ($kop && !empty($kop['file_path'])) ? UPLOAD_URL . '/' . ltrim((string)$kop['file_path'], '/') : null;

$renderKopHeader = function () use ($kopUrl): void {
    if ($kopUrl) {
        echo '<div class="mb-4 text-center border-b-2 border-blue-950 pb-3">'
            . '<img src="' . e($kopUrl) . '" alt="Kop Surat Yayasan" class="mx-auto max-h-28 object-contain">'
            . '</div>';
    } else {
        echo '<div class="mb-4 flex items-center justify-center gap-4 border-b-[3px] border-double border-blue-950 pb-3">'
            . '<img src="' . e(Settings::logoUrl()) . '" alt="Logo" class="w-14 h-14 object-contain">'
            . '<div class="text-center">'
            . '<div class="text-xs font-bold tracking-widest uppercase text-blue-900">' . e(mb_strtoupper(Settings::get('org_name', APP_ORG))) . '</div>'
            . '<div class="text-lg font-black text-blue-950 tracking-tight">SISTEM INFORMASI MANAJEMEN PTK (' . e(Settings::get('app_name', APP_NAME)) . ')</div>'
            . '<div class="text-[11px] text-slate-600">' . e(Settings::get('org_address', 'Jl. Sidotopo Wetan Baru No. 37, Surabaya — Jawa Timur')) . '</div>'
            . '</div></div>';
    }
};

$title = 'Cetak Dokumen SIMPTK';
$landscape = false;
$ptk = null;
$rekapRows = [];
$sekolahInfo = null;
$regFormat = null;
$suratRegRows = [];
$suratPeriode = null;
$skDocs = [];
$isSpecimen = false;

if ($type === 'ptk_personal') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id === 0 && !empty($user['ptk_id'])) {
        $id = (int)$user['ptk_id'];
    }
    $stmt = db()->prepare("
        SELECT p.*, s.nama_sekolah, s.npsn, s.alamat AS alamat_sekolah,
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
        WHERE p.id = :id LIMIT 1
    ");
    $stmt->execute(['id' => $id]);
    $ptk = $stmt->fetch();
    if (!$ptk) {
        http_response_code(404);
        exit('Data PTK tidak ditemukan.');
    }
    if ($role === 'ptk' && (int)$ptk['id'] !== (int)($user['ptk_id'] ?? 0)) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
    if ($role === 'kepala_sekolah' && (int)$ptk['sekolah_id'] !== (int)($user['sekolah_id'] ?? 0) && (int)$ptk['id'] !== (int)($user['ptk_id'] ?? 0)) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
    $title = 'Data Personal PTK — ' . $ptk['nama_ptk'];
} elseif ($type === 'ptk_rekap') {
    Auth::requireRoles(['admin', 'kepala_sekolah'], false);
    $landscape = true;
    $sid = $role === 'admin' ? (int)($_GET['sekolah_id'] ?? 0) : (int)($user['sekolah_id'] ?? 0);
    $statusPtk = trim((string)($_GET['status_ptk'] ?? ''));

    if ($sid > 0) {
        $st = db()->prepare("SELECT * FROM sekolah WHERE id = :id LIMIT 1");
        $st->execute(['id' => $sid]);
        $sekolahInfo = $st->fetch();
    }

    $sql = "
        SELECT p.*, s.nama_sekolah, rp.nama AS pendidikan_nama,
               rsk.kode AS status_peg_kode, rsk.nama AS status_peg_nama,
               rt.nama AS tupoksi_nama, rt.is_guru, rbs.nama AS bidang_studi_nama
        FROM ptk p
        JOIN sekolah s ON s.id = p.sekolah_id
        LEFT JOIN ref_pendidikan rp ON rp.id = p.pendidikan_id
        LEFT JOIN ref_status_kepegawaian rsk ON rsk.id = p.status_kepegawaian_id
        LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
        LEFT JOIN ref_bidang_studi rbs ON rbs.id = p.bidang_studi_id
    ";
    $where = [];
    $params = [];
    if ($sid > 0) {
        $where[] = 'p.sekolah_id = :sid';
        $params['sid'] = $sid;
    }
    if ($statusPtk !== '') {
        $where[] = 'p.status_ptk = :st';
        $params['st'] = $statusPtk;
    }
    if (!empty($where)) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY s.nama_sekolah ASC, p.nama_ptk ASC';

    $st = db()->prepare($sql);
    $st->execute($params);
    $rekapRows = $st->fetchAll();
    $title = 'Rekapitulasi Data PTK' . ($sekolahInfo ? ' — ' . $sekolahInfo['nama_sekolah'] : ' — Semua Sekolah');
} elseif ($type === 'format_registrasi') {
    $regId = (int)($_GET['id'] ?? 0);
    $st = db()->prepare("
        SELECT r.*, pr.nama_periode, pr.tanggal_mulai, pr.tanggal_selesai, pr.format_registrasi, pr.pernyataan_json,
               p.nik, p.niy, p.pegawai_id, p.nama_ptk, p.gelar_depan, p.gelar_belakang,
               p.tempat_lahir, p.tanggal_lahir, p.tmt, p.alamat_kk, p.no_hp_aktif,
               s.nama_sekolah, s.npsn, s.alamat AS alamat_sekolah,
               TRIM(CONCAT_WS(' ', NULLIF(ks.gelar_depan,''), ks.nama_ptk, NULLIF(ks.gelar_belakang,''))) AS nama_kepsek,
               rp.nama AS pendidikan_nama, rsk.nama AS status_peg_nama, rt.nama AS tupoksi_nama
        FROM registrasi_ptk r
        JOIN periode_registrasi pr ON pr.id = r.periode_id
        JOIN ptk p ON p.id = r.ptk_id
        JOIN sekolah s ON s.id = r.sekolah_id
        LEFT JOIN ptk ks ON ks.id = s.kepala_sekolah_ptk_id
        LEFT JOIN ref_pendidikan rp ON rp.id = p.pendidikan_id
        LEFT JOIN ref_status_kepegawaian rsk ON rsk.id = p.status_kepegawaian_id
        LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
        WHERE r.id = :id LIMIT 1
    ");
    $st->execute(['id' => $regId]);
    $regFormat = $st->fetch();
    if (!$regFormat) {
        http_response_code(404);
        exit('Data registrasi tidak ditemukan.');
    }
    if (!in_array($regFormat['status'], ['approved_kepsek', 'approved_admin', 'sk_terbit'], true)) {
        http_response_code(403);
        exit('Format Registrasi hanya dapat dicetak setelah disetujui & di-submit oleh Kepala Sekolah.');
    }
    if ($role === 'ptk' && (int)$regFormat['ptk_id'] !== (int)($user['ptk_id'] ?? 0)) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
    if ($role === 'kepala_sekolah' && (int)$regFormat['sekolah_id'] !== (int)($user['sekolah_id'] ?? 0)) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
    $title = 'Format Registrasi PTK — ' . $regFormat['nama_ptk'];
} elseif ($type === 'surat_permohonan_registrasi') {
    Auth::requireRoles(['admin', 'kepala_sekolah'], false);
    $periodeId = (int)($_GET['periode_id'] ?? 0);
    $sid = $role === 'admin' ? (int)($_GET['sekolah_id'] ?? 0) : (int)($user['sekolah_id'] ?? 0);
    if ($periodeId <= 0 || $sid <= 0) {
        http_response_code(400);
        exit('Periode dan Sekolah harus dipilih.');
    }
    $pSt = db()->prepare("SELECT * FROM periode_registrasi WHERE id = :id LIMIT 1");
    $pSt->execute(['id' => $periodeId]);
    $suratPeriode = $pSt->fetch();

    $sSt = db()->prepare("
        SELECT s.*,
               TRIM(CONCAT_WS(' ', NULLIF(ks.gelar_depan,''), ks.nama_ptk, NULLIF(ks.gelar_belakang,''))) AS nama_kepsek,
               ks.niy AS niy_kepsek
        FROM sekolah s
        LEFT JOIN ptk ks ON ks.id = s.kepala_sekolah_ptk_id
        WHERE s.id = :id LIMIT 1
    ");
    $sSt->execute(['id' => $sid]);
    $sekolahInfo = $sSt->fetch();
    if (!$suratPeriode || !$sekolahInfo) {
        http_response_code(404);
        exit('Periode atau sekolah tidak ditemukan.');
    }

    $rSt = db()->prepare("
        SELECT r.*, p.nik, p.niy, p.pegawai_id, p.nama_ptk, p.gelar_depan, p.gelar_belakang,
               p.tmt, p.tanggal_lahir, rt.nama AS tupoksi_nama, rsk.kode AS status_peg_kode
        FROM registrasi_ptk r
        JOIN ptk p ON p.id = r.ptk_id
        LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
        LEFT JOIN ref_status_kepegawaian rsk ON rsk.id = p.status_kepegawaian_id
        WHERE r.periode_id = :per AND r.sekolah_id = :sid
          AND r.status IN ('approved_kepsek', 'approved_admin', 'sk_terbit')
        ORDER BY p.nama_ptk ASC
    ");
    $rSt->execute(['per' => $periodeId, 'sid' => $sid]);
    $suratRegRows = $rSt->fetchAll();
    $title = 'Surat Permohonan Registrasi — ' . $sekolahInfo['nama_sekolah'];
} elseif ($type === 'sk_tugas' || $type === 'sk_batch') {
    $ids = [];
    if ($type === 'sk_tugas') {
        $one = (int)($_GET['id'] ?? 0);
        if ($one > 0) $ids = [$one];
    } else {
        Auth::requireRoles(['admin'], false);
        $raw = explode(',', (string)($_GET['ids'] ?? ''));
        foreach ($raw as $v) {
            $n = (int)trim($v);
            if ($n > 0) $ids[] = $n;
        }
        $ids = array_values(array_unique($ids));
    }

    if (empty($ids)) {
        http_response_code(400);
        exit('ID SK tidak valid.');
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $skSt = db()->prepare("
        SELECT sk.*,
               p.nik, p.niy, p.pegawai_id, p.nama_ptk, p.gelar_depan, p.gelar_belakang,
               p.tempat_lahir, p.tanggal_lahir, p.tmt, p.alamat_kk,
               s.nama_sekolah, s.npsn, s.alamat AS alamat_sekolah,
               rp.nama AS pendidikan_nama, ru.nama AS universitas_nama, rpr.nama AS prodi_nama,
               rsk.nama AS status_peg_nama, rt.nama AS tupoksi_nama, rbs.nama AS bidang_studi_nama,
               rj.nama AS jabatan_nama,
               rjs.nama AS custom_nama, rjs.judul_sk AS custom_judul, rjs.redaksi_pertama AS custom_redaksi, rjs.pakai_tst AS custom_pakai_tst,
               pr.nama_periode,
               ks.file_path AS sk_kop_path
        FROM sk_tugas sk
        JOIN ptk p ON p.id = sk.ptk_id
        JOIN sekolah s ON s.id = sk.sekolah_id
        LEFT JOIN ref_pendidikan rp ON rp.id = p.pendidikan_id
        LEFT JOIN ref_universitas ru ON ru.id = p.universitas_id
        LEFT JOIN ref_prodi rpr ON rpr.id = p.prodi_id
        LEFT JOIN ref_status_kepegawaian rsk ON rsk.id = p.status_kepegawaian_id
        LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
        LEFT JOIN ref_bidang_studi rbs ON rbs.id = p.bidang_studi_id
        LEFT JOIN ref_jabatan rj ON rj.id = sk.jabatan_id
        LEFT JOIN ref_jenis_sk rjs ON rjs.id = sk.jenis_sk_custom_id
        LEFT JOIN periode_registrasi pr ON pr.id = sk.periode_id
        LEFT JOIN kop_surat ks ON ks.id = sk.kop_surat_id
        WHERE sk.id IN ({$placeholders})
        ORDER BY sk.nomor_urut ASC, sk.id ASC
    ");
    $skSt->execute($ids);
    $skDocs = $skSt->fetchAll();

    if (empty($skDocs)) {
        http_response_code(404);
        exit('Dokumen SK tidak ditemukan.');
    }

    // Otorisasi & penentuan Watermark SPECIMEN
    if ($role === 'ptk') {
        $isSpecimen = true;
        foreach ($skDocs as $d) {
            if ((int)$d['ptk_id'] !== (int)($user['ptk_id'] ?? 0)) {
                http_response_code(403);
                exit('Anda hanya dapat melihat SK milik Anda sendiri.');
            }
        }
    } elseif ($role === 'kepala_sekolah') {
        $isSpecimen = true;
        foreach ($skDocs as $d) {
            if ((int)$d['sekolah_id'] !== (int)($user['sekolah_id'] ?? 0) && (int)$d['ptk_id'] !== (int)($user['ptk_id'] ?? 0)) {
                http_response_code(403);
                exit('Akses SK di luar unit sekolah Anda ditolak.');
            }
        }
    } else {
        // Admin: versi resmi bersih secara default, atau specimen bila diminta ?mode=specimen
        $isSpecimen = (($_GET['mode'] ?? '') === 'specimen');
    }

    $title = count($skDocs) === 1
        ? 'SK ' . $skDocs[0]['nomor_sk'] . ' — ' . $skDocs[0]['nama_ptk']
        : 'Cetak Massal ' . count($skDocs) . ' SK Tugas';
} else {
    http_response_code(400);
    exit('Jenis dokumen cetak tidak dikenali.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title><?= e($title) ?></title>
  <link rel="icon" type="<?= e(Settings::faviconMime()) ?>" href="<?= e(Settings::faviconUrl()) ?>">
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    @page {
      size: A4 <?= $landscape ? 'landscape' : 'portrait' ?>;
      margin: 12mm;
    }
    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: #0F172A; }
    .sk-page { position: relative; overflow: hidden; }
    .sk-page + .sk-page { margin-top: 24px; }
    .sk-specimen-overlay {
      position: absolute;
      inset: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      pointer-events: none;
      z-index: 20;
    }
    .sk-specimen-text {
      transform: rotate(-34deg);
      font-size: 5.5rem;
      font-weight: 900;
      letter-spacing: 0.22em;
      color: rgba(220, 38, 38, 0.16);
      border: 8px solid rgba(220, 38, 38, 0.16);
      padding: 8px 32px;
      border-radius: 16px;
      text-transform: uppercase;
      user-select: none;
    }
    @media print {
      .no-print { display: none !important; }
      body { background: #FFF !important; margin: 0; padding: 0; }
      .sheet { box-shadow: none !important; margin: 0 !important; max-width: 100% !important; padding: 0 !important; border: none !important; }
      .sk-page { page-break-after: always; margin: 0 !important; box-shadow: none !important; border: none !important; }
      .sk-page:last-child { page-break-after: auto; }
    }
  </style>
</head>
<body class="bg-slate-200 py-6 px-4">

  <!-- Print Toolbar -->
  <div class="no-print max-w-4xl mx-auto mb-4 flex items-center justify-between bg-blue-950 text-white px-5 py-3 rounded-2xl shadow-lg border-b-4 border-yellow-400">
    <div class="text-sm font-bold truncate"><?= e($title) ?></div>
    <div class="flex items-center gap-2 shrink-0">
      <button type="button" onclick="window.print()"
              class="px-4 py-2 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-blue-950 font-extrabold text-xs shadow">
        Cetak / Simpan PDF
      </button>
      <button type="button" onclick="window.close()"
              class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white font-semibold text-xs">
        Tutup
      </button>
    </div>
  </div>

  <!-- Document Sheet -->
  <?php if ($type === 'sk_tugas' || $type === 'sk_batch'): ?>
    <?php
    $skTitleMap = [
        'periodik'      => 'PENGANGKATAN / PENUGASAN PERIODIK PENDIDIK DAN TENAGA KEPENDIDIKAN',
        'sk_0_tahun'    => 'PENGANGKATAN PENDIDIK / TENAGA KEPENDIDIKAN BARU (SK 0 TAHUN)',
        'aktif_kembali' => 'PENGAKTIFAN KEMBALI PENDIDIK / TENAGA KEPENDIDIKAN',
        'pensiun'       => 'PEMBERHENTIAN DENGAN HORMAT KARENA MEMASUKI MASA PENSIUN',
        'struktural'    => 'PENGANGKATAN PEJABAT STRUKTURAL SATUAN PENDIDIKAN',
        'perbaikan'     => 'PERBAIKAN SURAT KEPUTUSAN PENGANGKATAN / PENUGASAN PTK',
    ];
    foreach ($skDocs as $doc):
      $docKopUrl = !empty($doc['sk_kop_path']) ? UPLOAD_URL . '/' . ltrim((string)$doc['sk_kop_path'], '/') : $kopUrl;
      $nmGelar = trim(($doc['gelar_depan'] ? $doc['gelar_depan'] . ' ' : '') . $doc['nama_ptk'] . ($doc['gelar_belakang'] ? ', ' . $doc['gelar_belakang'] : ''));
      $niyDisp = $doc['niy'] ?: Helpers::generateNiy($doc['tanggal_lahir'], $doc['tmt'], $doc['pegawai_id']);
      $mkDoc   = Helpers::hitungMasaKerja($doc['tmt']);
      $tentang = !empty($doc['custom_judul']) ? $doc['custom_judul'] : ($skTitleMap[$doc['jenis_sk']] ?? 'SURAT KEPUTUSAN PENGURUS YAYASAN');
    ?>
    <div class="sheet sk-page bg-white mx-auto max-w-[210mm] p-8 rounded-xl shadow-xl border border-slate-200">
      <?php if ($isSpecimen): ?>
        <div class="sk-specimen-overlay">
          <div class="sk-specimen-text">SPECIMEN</div>
        </div>
      <?php endif; ?>

      <div class="relative z-10 text-xs leading-relaxed">
        <!-- Kop Surat Dinamis -->
        <?php if ($docKopUrl): ?>
          <div class="mb-4 text-center border-b-2 border-blue-950 pb-3">
            <img src="<?= e($docKopUrl) ?>" alt="Kop Surat Yayasan" class="mx-auto max-h-28 object-contain">
          </div>
        <?php else: ?>
          <?php $renderKopHeader(); ?>
        <?php endif; ?>

        <div class="text-center mb-4">
          <div class="text-sm font-extrabold uppercase tracking-wide text-blue-950">SURAT KEPUTUSAN</div>
          <div class="text-xs font-extrabold uppercase text-blue-950">PENGURUS YAYASAN WACHID HASYIM SURABAYA</div>
          <div class="text-xs font-mono font-bold mt-1">Nomor: <?= e($doc['nomor_sk']) ?></div>
          <div class="mt-2 font-bold uppercase text-[11px] text-slate-700">TENTANG</div>
          <div class="font-extrabold uppercase text-xs text-blue-950 mt-0.5"><?= e($tentang) ?></div>
          <?php if (!empty($doc['nama_periode'])): ?>
            <div class="text-[11px] font-semibold text-slate-600">Periode <?= e($doc['nama_periode']) ?></div>
          <?php endif; ?>
        </div>

        <p class="text-center italic font-semibold mb-3">Bismillahirrahmanirrahim</p>
        <p class="mb-2 font-bold">Pengurus Yayasan Wachid Hasyim Surabaya:</p>

        <table class="w-full text-xs border-collapse mb-3">
          <tr>
            <td class="align-top font-bold w-28 py-1">Menimbang</td>
            <td class="align-top w-4 py-1">:</td>
            <td class="align-top py-1 text-justify">
              Bahwa untuk kelancaran penyelenggaraan pendidikan dan tata kelola kepegawaian pada <strong><?= e($doc['nama_sekolah']) ?></strong> di bawah naungan Yayasan Wachid Hasyim Surabaya, dipandang perlu menetapkan Surat Keputusan ini.
            </td>
          </tr>
          <tr>
            <td class="align-top font-bold py-1">Mengingat</td>
            <td class="align-top py-1">:</td>
            <td class="align-top py-1">
              1. Anggaran Dasar dan Anggaran Rumah Tangga Yayasan Wachid Hasyim Surabaya;<br>
              2. Peraturan Kepegawaian Pendidik dan Tenaga Kependidikan Yayasan Wachid Hasyim Surabaya;<br>
              3. Hasil verifikasi dan persetujuan registrasi/pengajuan kepegawaian SIMPTK Yayasan.
            </td>
          </tr>
        </table>

        <div class="text-center font-extrabold uppercase tracking-wider my-3 text-blue-950">MEMUTUSKAN</div>

        <table class="w-full text-xs border-collapse mb-3">
          <tr>
            <td class="align-top font-bold w-28 py-1">Menetapkan</td>
            <td class="align-top w-4 py-1">:</td>
            <td class="align-top py-1"></td>
          </tr>
          <tr>
            <td class="align-top font-bold py-1">PERTAMA</td>
            <td class="align-top py-1">:</td>
            <td class="align-top py-1">
              <?php if (!empty($doc['custom_redaksi'])): ?>
                <?= e($doc['custom_redaksi']) ?>
              <?php elseif ($doc['jenis_sk'] === 'pensiun'): ?>
                Memberhentikan dengan hormat karena memasuki masa pensiun dengan ucapan terima kasih atas pengabdiannya kepada:
              <?php elseif ($doc['jenis_sk'] === 'struktural'): ?>
                Mengangkat dan menetapkan sebagai <strong><?= e($doc['jabatan_nama'] ?? 'Pejabat Struktural') ?></strong> pada <strong><?= e($doc['nama_sekolah']) ?></strong> kepada:
              <?php elseif ($doc['jenis_sk'] === 'aktif_kembali'): ?>
                Mengaktifkan kembali sebagai Pendidik / Tenaga Kependidikan di lingkungan Yayasan Wachid Hasyim Surabaya kepada:
              <?php else: ?>
                Mengangkat / menugaskan Pendidik / Tenaga Kependidikan di bawah naungan Yayasan Wachid Hasyim Surabaya kepada:
              <?php endif; ?>

              <table class="w-full mt-2 mb-2 border border-slate-300 border-collapse">
                <tbody class="divide-y divide-slate-200">
                  <tr><td class="py-1.5 px-3 bg-slate-50 font-bold w-48">Nama Lengkap</td><td class="py-1.5 px-3 font-extrabold text-blue-950"><?= e($nmGelar) ?></td></tr>
                  <tr><td class="py-1.5 px-3 bg-slate-50 font-bold">NIK / NIY</td><td class="py-1.5 px-3 font-mono"><?= e($doc['nik']) ?> / <strong><?= e($niyDisp ?: '-') ?></strong></td></tr>
                  <tr><td class="py-1.5 px-3 bg-slate-50 font-bold">Tempat, Tanggal Lahir</td><td class="py-1.5 px-3"><?= e(($doc['tempat_lahir'] ?? '-') . ', ' . Helpers::tanggalIndo($doc['tanggal_lahir'])) ?></td></tr>
                  <tr><td class="py-1.5 px-3 bg-slate-50 font-bold">Pendidikan Terakhir</td><td class="py-1.5 px-3"><?= e(trim(($doc['pendidikan_nama'] ?? '-') . ($doc['prodi_nama'] ? ' — ' . $doc['prodi_nama'] : ''))) ?></td></tr>
                  <tr><td class="py-1.5 px-3 bg-slate-50 font-bold">Unit Tugas / Sekolah</td><td class="py-1.5 px-3 font-bold"><?= e($doc['nama_sekolah']) ?> (NPSN: <?= e($doc['npsn']) ?>)</td></tr>
                  <?php if (!empty($doc['jabatan_nama'])): ?>
                    <tr><td class="py-1.5 px-3 bg-yellow-50 font-bold">Jabatan</td><td class="py-1.5 px-3 font-extrabold text-blue-950"><?= e($doc['jabatan_nama']) ?></td></tr>
                  <?php endif; ?>
                  <?php if ($doc['jenis_sk'] !== 'struktural'): ?>
                    <tr><td class="py-1.5 px-3 bg-slate-50 font-bold">Status / Tupoksi</td><td class="py-1.5 px-3"><?= e(($doc['status_peg_nama'] ?? '-') . ' / ' . ($doc['tupoksi_nama'] ?? '-')) ?><?= !empty($doc['bidang_studi_nama']) ? ' (' . e($doc['bidang_studi_nama']) . ')' : '' ?></td></tr>
                  <?php endif; ?>
                  <?php if (!empty($doc['jenis_sk_custom_id']) && !empty($doc['keterangan'])): ?>
                    <tr><td class="py-1.5 px-3 bg-yellow-50/70 font-bold">Uraian / Keterangan</td><td class="py-1.5 px-3 font-semibold text-blue-950"><?= e($doc['keterangan']) ?></td></tr>
                  <?php endif; ?>
                  <tr><td class="py-1.5 px-3 bg-slate-50 font-bold">Masa Kerja</td><td class="py-1.5 px-3"><?= e($mkDoc['label']) ?></td></tr>
                  <tr>
                    <td class="py-1.5 px-3 bg-slate-50 font-bold"><?= $doc['jenis_sk'] === 'pensiun' ? 'TMT Pensiun' : (!empty($doc['tst_sk']) ? 'Berlaku (TMT s.d TST)' : 'Mulai Berlaku (TMT)') ?></td>
                    <td class="py-1.5 px-3 font-bold text-blue-900">
                      <?= e(Helpers::tanggalIndo($doc['tmt_sk'])) ?>
                      <?php if ($doc['jenis_sk'] !== 'pensiun' && !empty($doc['tst_sk'])): ?>
                        s.d. <?= e(Helpers::tanggalIndo($doc['tst_sk'])) ?>
                      <?php endif; ?>
                    </td>
                  </tr>
                </tbody>
              </table>
            </td>
          </tr>
          <tr>
            <td class="align-top font-bold py-1">KEDUA</td>
            <td class="align-top py-1">:</td>
            <td class="align-top py-1 text-justify">
              Keputusan ini berlaku sejak tanggal ditetapkan dan apabila di kemudian hari terdapat kekeliruan dalam penetapannya akan diadakan perbaikan sebagaimana mestinya.
            </td>
          </tr>
        </table>

        <div class="mt-6 flex justify-between items-end">
          <div class="text-[10px] text-slate-500 max-w-xs">
            <?php if ($isSpecimen): ?>
              <div class="px-2.5 py-1 rounded bg-red-50 border border-red-200 text-red-700 font-bold inline-block mb-1">
                DOKUMEN SPECIMEN — BELUM DITANDATANGANI
              </div>
              <div>Tampilan pratinjau resmi SIMPTK Yayasan Wachid Hasyim Surabaya.</div>
            <?php else: ?>
              <div>Tembusan:<br>1. Kepala <?= e($doc['nama_sekolah']) ?><br>2. Yang Bersangkutan<br>3. Arsip Yayasan</div>
            <?php endif; ?>
          </div>
          <div class="w-64 text-center">
            <div>Ditetapkan di : Surabaya</div>
            <div>Pada tanggal : <?= e(Helpers::tanggalIndo(substr((string)$doc['generated_at'], 0, 10))) ?></div>
            <div class="font-bold mt-1">Ketua Pengurus Yayasan<br>Wachid Hasyim Surabaya,</div>
            <div class="h-16"></div>
            <div class="font-extrabold underline">H. Ketua Pengurus Yayasan</div>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  <?php else: ?>
  <div class="sheet bg-white mx-auto <?= $landscape ? 'max-w-[297mm]' : 'max-w-[210mm]' ?> p-8 rounded-xl shadow-xl border border-slate-200">
    <?php $renderKopHeader(); ?>

    <?php if ($type === 'ptk_personal' && $ptk):
      $mk = Helpers::hitungMasaKerja($ptk['tmt']);
      $niy = $ptk['niy'] ?: Helpers::generateNiy($ptk['tanggal_lahir'], $ptk['tmt'], $ptk['pegawai_id']);
      $tglPens = $ptk['tanggal_pensiun'] ?: Helpers::hitungTanggalPensiun($ptk['tanggal_lahir'], (int)($ptk['is_guru'] ?? 0) === 1);
      $namaGelar = trim(($ptk['gelar_depan'] ? $ptk['gelar_depan'] . ' ' : '') . $ptk['nama_ptk'] . ($ptk['gelar_belakang'] ? ', ' . $ptk['gelar_belakang'] : ''));
      $fotoUrl = !empty($ptk['foto']) ? UPLOAD_URL . '/' . ltrim((string)$ptk['foto'], '/') : null;
    ?>
      <div class="text-center mb-5">
        <h1 class="text-base font-extrabold uppercase tracking-wide text-blue-950 underline">BIODATA PERSONAL PENDIDIK &amp; TENAGA KEPENDIDIKAN</h1>
        <p class="text-xs text-slate-500 mt-0.5">Unit Sekolah: <strong><?= e($ptk['nama_sekolah']) ?></strong> (NPSN: <?= e($ptk['npsn']) ?>)</p>
      </div>

      <div class="flex items-start gap-6 mb-5">
        <div class="w-28 h-36 rounded-lg border-2 border-blue-900 overflow-hidden bg-slate-100 shrink-0 flex items-center justify-center">
          <?php if ($fotoUrl): ?>
            <img src="<?= e($fotoUrl) ?>" alt="Foto PTK" class="w-full h-full object-cover">
          <?php else: ?>
            <span class="text-xs text-slate-400 text-center px-2">Belum Ada Foto</span>
          <?php endif; ?>
        </div>
        <div class="flex-1 text-xs">
          <table class="w-full border-collapse">
            <tr><td class="py-1 w-40 font-bold text-slate-600">Nama Lengkap</td><td class="py-1 font-extrabold text-sm text-blue-950">: <?= e($namaGelar) ?></td></tr>
            <tr><td class="py-1 font-bold text-slate-600">NIK</td><td class="py-1 font-mono">: <?= e($ptk['nik']) ?></td></tr>
            <tr><td class="py-1 font-bold text-slate-600">Pegawai ID</td><td class="py-1 font-mono">: <?= e($ptk['pegawai_id'] ?? '-') ?></td></tr>
            <tr><td class="py-1 font-bold text-slate-600">NIY</td><td class="py-1 font-mono font-bold text-blue-900">: <?= e($niy ?: 'Belum memenuhi masa kerja 1 Tahun') ?></td></tr>
            <tr><td class="py-1 font-bold text-slate-600">Status PTK</td><td class="py-1">: <strong><?= e($ptk['status_ptk']) ?></strong></td></tr>
          </table>
        </div>
      </div>

      <table class="w-full text-xs border border-slate-300 border-collapse">
        <tbody class="divide-y divide-slate-200">
          <?php
          $rows = [
            ['Tempat, Tanggal Lahir', trim(($ptk['tempat_lahir'] ?? '-') . ', ' . Helpers::tanggalIndo($ptk['tanggal_lahir']))],
            ['Pendidikan Terakhir', $ptk['pendidikan_nama'] ?? '-'],
            ['Nama Sekolah / Universitas', $ptk['universitas_nama'] ?? '-'],
            ['Jurusan / Program Studi', $ptk['prodi_nama'] ?? '-'],
            ['Status Kepegawaian', $ptk['status_kepegawaian_nama'] ?? '-'],
            ['Tupoksi', $ptk['tupoksi_nama'] ?? '-'],
            ['Bidang Studi', $ptk['bidang_studi_nama'] ?? '-'],
            ['Tanggal Mulai Tugas (TMT)', Helpers::tanggalIndo($ptk['tmt'])],
            ['TMT GTY / PTY', Helpers::tanggalIndo($ptk['tmt_gty_pty'])],
            ['Masa Kerja', $mk['label']],
            ['Tanggal Pensiun', Helpers::tanggalIndo($tglPens) . ' (' . ((int)($ptk['is_guru'] ?? 0) === 1 ? 'Usia 60 Thn - Guru' : 'Usia 58 Thn - Non-Guru') . ')'],
            ['Alamat Rumah Sesuai KK', $ptk['alamat_kk'] ?? '-'],
            ['Alamat Domisili', $ptk['alamat_domisili'] ?? '-'],
            ['Rekening Bank', trim(($ptk['bank_nama'] ?? '-') . ' — ' . ($ptk['no_rekening'] ?? '-'))],
            ['No. HP Aktif / WhatsApp', ($ptk['no_hp_aktif'] ?? '-') . ' / ' . ($ptk['no_hp_wa'] ?? '-')],
            ['Email Akun Belajar', $ptk['email_belajar'] ?? '-'],
            ['Email Pribadi', $ptk['email_pribadi'] ?? '-'],
          ];
          foreach ($rows as [$k, $v]): ?>
          <tr>
            <td class="py-2 px-3 bg-slate-50 font-bold text-slate-700 w-56 border-r border-slate-200"><?= e($k) ?></td>
            <td class="py-2 px-3 text-slate-900"><?= e((string)$v) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <div class="mt-8 flex justify-between text-xs">
        <div class="text-slate-500">Dicetak melalui SIMPTK pada <?= e(Helpers::tanggalIndo(date('Y-m-d'))) ?></div>
        <div class="text-center w-56">
          <div>Surabaya, <?= e(Helpers::tanggalIndo(date('Y-m-d'))) ?></div>
          <div class="font-bold mt-1">Yang Bersangkutan,</div>
          <div class="h-16"></div>
          <div class="font-bold underline"><?= e($namaGelar) ?></div>
        </div>
      </div>

    <?php elseif ($type === 'ptk_rekap'): ?>
      <div class="text-center mb-4">
        <h1 class="text-base font-extrabold uppercase tracking-wide text-blue-950">REKAPITULASI DATA PENDIDIK &amp; TENAGA KEPENDIDIKAN</h1>
        <p class="text-xs text-slate-600 mt-0.5">
          <?= $sekolahInfo ? e($sekolahInfo['nama_sekolah']) . ' (NPSN: ' . e($sekolahInfo['npsn']) . ')' : 'Seluruh Unit Sekolah Yayasan Wachid Hasyim Surabaya' ?>
          • Total: <strong><?= count($rekapRows) ?> PTK</strong>
        </p>
      </div>

      <table class="w-full text-[11px] border border-slate-300 border-collapse">
        <thead>
          <tr class="bg-blue-900 text-white">
            <th class="p-2 border border-blue-800 text-center w-8">No</th>
            <th class="p-2 border border-blue-800 text-left">NIK / NIY</th>
            <th class="p-2 border border-blue-800 text-left">Nama PTK</th>
            <th class="p-2 border border-blue-800 text-left">Sekolah</th>
            <th class="p-2 border border-blue-800 text-left">Pendidikan</th>
            <th class="p-2 border border-blue-800 text-left">Status / Tupoksi</th>
            <th class="p-2 border border-blue-800 text-left">TMT &amp; Masa Kerja</th>
            <th class="p-2 border border-blue-800 text-left">Tgl Pensiun</th>
            <th class="p-2 border border-blue-800 text-center">Status</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
          <?php if (empty($rekapRows)): ?>
            <tr><td colspan="9" class="p-6 text-center text-slate-400">Tidak ada data PTK untuk ditampilkan.</td></tr>
          <?php else: foreach ($rekapRows as $i => $r):
            $mk = Helpers::hitungMasaKerja($r['tmt']);
            $niy = $r['niy'] ?: Helpers::generateNiy($r['tanggal_lahir'], $r['tmt'], $r['pegawai_id']);
            $pens = $r['tanggal_pensiun'] ?: Helpers::hitungTanggalPensiun($r['tanggal_lahir'], (int)($r['is_guru'] ?? 0) === 1);
            $namaG = trim(($r['gelar_depan'] ? $r['gelar_depan'] . ' ' : '') . $r['nama_ptk'] . ($r['gelar_belakang'] ? ', ' . $r['gelar_belakang'] : ''));
          ?>
            <tr>
              <td class="p-2 border border-slate-200 text-center"><?= $i + 1 ?></td>
              <td class="p-2 border border-slate-200 font-mono text-[10px]">
                <div><?= e($r['nik']) ?></div>
                <div class="text-blue-900 font-bold"><?= e($niy ?: '-') ?></div>
              </td>
              <td class="p-2 border border-slate-200 font-bold text-blue-950"><?= e($namaG) ?></td>
              <td class="p-2 border border-slate-200"><?= e($r['nama_sekolah']) ?></td>
              <td class="p-2 border border-slate-200"><?= e($r['pendidikan_nama'] ?? '-') ?></td>
              <td class="p-2 border border-slate-200">
                <div class="font-semibold"><?= e($r['status_peg_kode'] ?? $r['status_peg_nama'] ?? '-') ?></div>
                <div class="text-[10px] text-slate-500"><?= e($r['tupoksi_nama'] ?? '-') ?></div>
              </td>
              <td class="p-2 border border-slate-200">
                <div><?= e(Helpers::tanggalIndo($r['tmt'])) ?></div>
                <div class="text-[10px] font-bold text-blue-800"><?= e($mk['label']) ?></div>
              </td>
              <td class="p-2 border border-slate-200"><?= e(Helpers::tanggalIndo($pens)) ?></td>
              <td class="p-2 border border-slate-200 text-center font-bold"><?= e($r['status_ptk']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>

      <div class="mt-6 flex justify-between text-xs text-slate-500">
        <span>Dicetak dari SIMPTK Yayasan Wachid Hasyim Surabaya</span>
        <span>Tanggal Cetak: <?= e(Helpers::tanggalIndo(date('Y-m-d'))) ?></span>
      </div>

    <?php elseif ($type === 'format_registrasi' && $regFormat):
      $mk = Helpers::hitungMasaKerja($regFormat['tmt']);
      $niy = $regFormat['niy'] ?: Helpers::generateNiy($regFormat['tanggal_lahir'], $regFormat['tmt'], $regFormat['pegawai_id']);
      $namaG = trim(($regFormat['gelar_depan'] ? $regFormat['gelar_depan'] . ' ' : '') . $regFormat['nama_ptk'] . ($regFormat['gelar_belakang'] ? ', ' . $regFormat['gelar_belakang'] : ''));
      $pernyList = json_decode((string)$regFormat['pernyataan_json'], true) ?: [];
    ?>
      <div class="text-center mb-5">
        <h1 class="text-base font-extrabold uppercase tracking-wide text-blue-950 underline">FORMAT REGISTRASI PTK</h1>
        <p class="text-xs font-bold text-blue-900 mt-1">Periode: <?= e($regFormat['nama_periode']) ?></p>
        <?php if (!empty($regFormat['format_registrasi'])): ?>
          <p class="text-xs text-slate-600 mt-0.5"><?= e($regFormat['format_registrasi']) ?></p>
        <?php endif; ?>
      </div>

      <table class="w-full text-xs border border-slate-300 border-collapse mb-5">
        <tbody class="divide-y divide-slate-200">
          <tr><td class="py-2 px-3 bg-slate-50 font-bold w-52 border-r border-slate-200">Nama Lengkap PTK</td><td class="py-2 px-3 font-extrabold text-blue-950"><?= e($namaG) ?></td></tr>
          <tr><td class="py-2 px-3 bg-slate-50 font-bold border-r border-slate-200">NIK / NIY</td><td class="py-2 px-3 font-mono"><?= e($regFormat['nik']) ?> / <strong><?= e($niy ?: '-') ?></strong></td></tr>
          <tr><td class="py-2 px-3 bg-slate-50 font-bold border-r border-slate-200">Unit Sekolah</td><td class="py-2 px-3"><?= e($regFormat['nama_sekolah']) ?> (NPSN: <?= e($regFormat['npsn']) ?>)</td></tr>
          <tr><td class="py-2 px-3 bg-slate-50 font-bold border-r border-slate-200">Tempat, Tanggal Lahir</td><td class="py-2 px-3"><?= e(($regFormat['tempat_lahir'] ?? '-') . ', ' . Helpers::tanggalIndo($regFormat['tanggal_lahir'])) ?></td></tr>
          <tr><td class="py-2 px-3 bg-slate-50 font-bold border-r border-slate-200">Pendidikan Terakhir</td><td class="py-2 px-3"><?= e($regFormat['pendidikan_nama'] ?? '-') ?></td></tr>
          <tr><td class="py-2 px-3 bg-slate-50 font-bold border-r border-slate-200">Status Kepegawaian / Tupoksi</td><td class="py-2 px-3"><?= e(($regFormat['status_peg_nama'] ?? '-') . ' — ' . ($regFormat['tupoksi_nama'] ?? '-')) ?></td></tr>
          <tr><td class="py-2 px-3 bg-slate-50 font-bold border-r border-slate-200">TMT &amp; Masa Kerja</td><td class="py-2 px-3"><?= e(Helpers::tanggalIndo($regFormat['tmt'])) ?> (<strong><?= e($mk['label']) ?></strong>)</td></tr>
          <tr><td class="py-2 px-3 bg-slate-50 font-bold border-r border-slate-200">Alamat / No. HP</td><td class="py-2 px-3"><?= e($regFormat['alamat_kk'] ?? '-') ?> • HP: <?= e($regFormat['no_hp_aktif'] ?? '-') ?></td></tr>
        </tbody>
      </table>

      <div class="mb-6 p-4 rounded-xl border border-slate-300 bg-slate-50/70 text-xs">
        <div class="font-extrabold text-blue-950 uppercase mb-2">Pernyataan Registrasi PTK (Telah Disetujui):</div>
        <ol class="list-decimal ml-5 space-y-1.5 text-slate-800">
          <?php foreach ($pernyList as $poin): ?>
            <li>[✓] <?= e($poin) ?></li>
          <?php endforeach; ?>
        </ol>
      </div>

      <div class="grid grid-cols-2 gap-8 mt-8 text-xs text-center">
        <div>
          <div>Mengetahui &amp; Menyetujui,</div>
          <div class="font-bold">Kepala <?= e($regFormat['nama_sekolah']) ?></div>
          <div class="h-16"></div>
          <div class="font-bold underline"><?= e($regFormat['nama_kepsek'] ?: '........................................') ?></div>
        </div>
        <div>
          <div>Surabaya, <?= e(Helpers::tanggalIndo(date('Y-m-d'))) ?></div>
          <div class="font-bold">PTK Yang Mengajukan,</div>
          <div class="h-16"></div>
          <div class="font-bold underline"><?= e($namaG) ?></div>
        </div>
      </div>

    <?php elseif ($type === 'surat_permohonan_registrasi' && $suratPeriode && $sekolahInfo): ?>
      <div class="text-xs leading-relaxed">
        <div class="flex justify-between mb-4">
          <table class="border-collapse">
            <tr><td class="pr-4 font-semibold">Nomor</td><td>: ....... / YWH-<?= e($sekolahInfo['npsn']) ?> / <?= date('Y') ?></td></tr>
            <tr><td class="pr-4 font-semibold">Lampiran</td><td>: 1 (satu) berkas</td></tr>
            <tr><td class="pr-4 font-semibold">Perihal</td><td>: <strong>Surat Permohonan Registrasi PTK Periode <?= e($suratPeriode['nama_periode']) ?></strong></td></tr>
          </table>
          <div class="text-right">Surabaya, <?= e(Helpers::tanggalIndo(date('Y-m-d'))) ?></div>
        </div>

        <div class="mb-4">
          <div>Kepada Yth.</div>
          <div class="font-bold">Ketua Pengurus Yayasan Wachid Hasyim Surabaya</div>
          <div>Di Tempat</div>
        </div>

        <p class="mb-3"><em>Assalamu'alaikum Warahmatullahi Wabarakatuh,</em></p>
        <p class="mb-3 text-justify">
          Dengan hormat, bersama surat ini kami selaku Kepala <strong><?= e($sekolahInfo['nama_sekolah']) ?></strong> (NPSN: <?= e($sekolahInfo['npsn']) ?>) mengajukan permohonan persetujuan registrasi Pendidik dan Tenaga Kependidikan (PTK) untuk periode <strong><?= e($suratPeriode['nama_periode']) ?></strong> sekaligus penerbitan SK Tugas bagi nama-nama PTK sebagaimana tercantum pada tabel berikut:
        </p>

        <table class="w-full text-[11px] border border-slate-400 border-collapse my-4">
          <thead>
            <tr class="bg-blue-900 text-white">
              <th class="p-2 border border-blue-800 text-center w-8">No</th>
              <th class="p-2 border border-blue-800 text-left">NIK / NIY</th>
              <th class="p-2 border border-blue-800 text-left">Nama Lengkap PTK</th>
              <th class="p-2 border border-blue-800 text-left">Tupoksi / Status</th>
              <th class="p-2 border border-blue-800 text-left">TMT &amp; Masa Kerja</th>
              <th class="p-2 border border-blue-800 text-left">Keterangan</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <?php if (empty($suratRegRows)): ?>
              <tr><td colspan="6" class="p-6 text-center text-slate-400">Belum ada PTK yang disetujui &amp; di-submit Kepala Sekolah pada periode ini.</td></tr>
            <?php else: foreach ($suratRegRows as $idx => $sr):
              $mk = Helpers::hitungMasaKerja($sr['tmt']);
              $niy = $sr['niy'] ?: Helpers::generateNiy($sr['tanggal_lahir'], $sr['tmt'], $sr['pegawai_id']);
              $nm = trim(($sr['gelar_depan'] ? $sr['gelar_depan'] . ' ' : '') . $sr['nama_ptk'] . ($sr['gelar_belakang'] ? ', ' . $sr['gelar_belakang'] : ''));
            ?>
              <tr>
                <td class="p-2 border border-slate-300 text-center"><?= $idx + 1 ?></td>
                <td class="p-2 border border-slate-300 font-mono text-[10px]"><?= e($sr['nik']) ?><br><strong><?= e($niy ?: '-') ?></strong></td>
                <td class="p-2 border border-slate-300 font-bold"><?= e($nm) ?></td>
                <td class="p-2 border border-slate-300"><?= e(($sr['tupoksi_nama'] ?? '-') . ' (' . ($sr['status_peg_kode'] ?? '-') . ')') ?></td>
                <td class="p-2 border border-slate-300"><?= e(Helpers::tanggalIndo($sr['tmt'])) ?><br><?= e($mk['label']) ?></td>
                <td class="p-2 border border-slate-300"><?= e($sr['catatan_kepsek'] ?? 'Memenuhi syarat') ?></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>

        <p class="mb-3 text-justify">
          Demikian surat permohonan registrasi ini kami sampaikan. Atas perhatian dan persetujuan Bapak/Ibu Pengurus Yayasan, kami ucapkan terima kasih.
        </p>
        <p class="mb-6"><em>Wassalamu'alaikum Warahmatullahi Wabarakatuh.</em></p>

        <div class="flex justify-end">
          <div class="text-center w-64">
            <div>Kepala <?= e($sekolahInfo['nama_sekolah']) ?>,</div>
            <div class="h-16"></div>
            <div class="font-bold underline"><?= e($sekolahInfo['nama_kepsek'] ?: '........................................') ?></div>
            <?php if (!empty($sekolahInfo['niy_kepsek'])): ?>
              <div class="font-mono text-[10px]">NIY. <?= e($sekolahInfo['niy_kepsek']) ?></div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</body>
</html>
