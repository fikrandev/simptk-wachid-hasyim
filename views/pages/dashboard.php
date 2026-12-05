<?php
declare(strict_types=1);

$user = Auth::user();
$role = Auth::role();
$pdo  = db();

$scopedSekolahId = ($role === 'kepala_sekolah') ? (int)($user['sekolah_id'] ?? 0) : 0;

// 1. KPI Ringkasan Utama
$stats = [
    'sekolah'   => (int)$pdo->query("SELECT COUNT(*) FROM sekolah")->fetchColumn(),
    'ptk_aktif' => (int)$pdo->query("SELECT COUNT(*) FROM ptk WHERE status_ptk = 'Aktif'")->fetchColumn(),
    'sk_terbit' => (int)$pdo->query("SELECT COUNT(*) FROM sk_tugas")->fetchColumn(),
    'referensi' => (int)$pdo->query("
        SELECT (SELECT COUNT(*) FROM ref_pendidikan)
             + (SELECT COUNT(*) FROM ref_universitas)
             + (SELECT COUNT(*) FROM ref_prodi)
             + (SELECT COUNT(*) FROM ref_bidang_studi)
             + (SELECT COUNT(*) FROM ref_status_kepegawaian)
             + (SELECT COUNT(*) FROM ref_tupoksi)
             + (SELECT COUNT(*) FROM ref_jabatan)
             + (SELECT COUNT(*) FROM ref_bank)
    ")->fetchColumn(),
];

if ($role === 'kepala_sekolah' && $scopedSekolahId > 0) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM ptk WHERE sekolah_id = :sid AND status_ptk = 'Aktif'");
    $st->execute(['sid' => $scopedSekolahId]);
    $stats['ptk_sekolah'] = (int)$st->fetchColumn();

    $stSk = $pdo->prepare("SELECT COUNT(*) FROM sk_tugas WHERE sekolah_id = :sid");
    $stSk->execute(['sid' => $scopedSekolahId]);
    $stats['sk_terbit'] = (int)$stSk->fetchColumn();
}

$periodeAktif = $pdo->query("SELECT id, nama_periode, tanggal_mulai, tanggal_selesai FROM periode_registrasi WHERE is_active = 1 ORDER BY id DESC LIMIT 1")->fetch();

// 2. Data Grafik 1: Distribusi PTK per Sekolah (Admin) atau per Tupoksi (Kepsek/PTK)
$chartPrimaryLabels = [];
$chartPrimaryAktif  = [];
$chartPrimaryTotal  = [];
$chartPrimaryTitle  = 'Distribusi PTK per Unit Sekolah';

if ($role === 'admin') {
    $rows = $pdo->query("
        SELECT s.nama_sekolah,
               COUNT(p.id) AS total,
               SUM(CASE WHEN p.status_ptk = 'Aktif' THEN 1 ELSE 0 END) AS aktif
        FROM sekolah s
        LEFT JOIN ptk p ON p.sekolah_id = s.id
        GROUP BY s.id
        ORDER BY total DESC, s.nama_sekolah ASC
        LIMIT 12
    ")->fetchAll();
    foreach ($rows as $r) {
        $chartPrimaryLabels[] = $r['nama_sekolah'];
        $chartPrimaryAktif[]  = (int)($r['aktif'] ?? 0);
        $chartPrimaryTotal[]  = (int)($r['total'] ?? 0);
    }
} else {
    $chartPrimaryTitle = 'Sebaran PTK Berdasarkan Tupoksi';
    $sql = "
        SELECT COALESCE(rt.nama, 'Belum Diisi') AS label, COUNT(p.id) AS total
        FROM ptk p
        LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
    ";
    $params = [];
    if ($scopedSekolahId > 0) {
        $sql .= ' WHERE p.sekolah_id = :sid';
        $params['sid'] = $scopedSekolahId;
    }
    $sql .= ' GROUP BY label ORDER BY total DESC LIMIT 10';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    foreach ($st->fetchAll() as $r) {
        $chartPrimaryLabels[] = $r['label'];
        $chartPrimaryAktif[]  = (int)$r['total'];
    }
}

// 3. Data Grafik 2: Komposisi Status Kepegawaian (GTY/GTT/PTY/PTT)
$stPegSql = "
    SELECT COALESCE(rsk.kode, rsk.nama, 'Belum Diisi') AS label, COUNT(p.id) AS total
    FROM ptk p
    LEFT JOIN ref_status_kepegawaian rsk ON rsk.id = p.status_kepegawaian_id
";
$stPegParams = [];
if ($scopedSekolahId > 0) {
    $stPegSql .= ' WHERE p.sekolah_id = :sid';
    $stPegParams['sid'] = $scopedSekolahId;
}
$stPegSql .= ' GROUP BY label ORDER BY total DESC';
$stPegStmt = $pdo->prepare($stPegSql);
$stPegStmt->execute($stPegParams);
$chartKepegLabels = [];
$chartKepegValues = [];
foreach ($stPegStmt->fetchAll() as $r) {
    $chartKepegLabels[] = $r['label'];
    $chartKepegValues[] = (int)$r['total'];
}

// 4. Data Grafik 3: Sebaran Pendidikan Terakhir
$pendSql = "
    SELECT COALESCE(rp.nama, 'Belum Diisi') AS label, COUNT(p.id) AS total
    FROM ptk p
    LEFT JOIN ref_pendidikan rp ON rp.id = p.pendidikan_id
";
if ($scopedSekolahId > 0) {
    $pendSql .= ' WHERE p.sekolah_id = :sid';
}
$pendSql .= ' GROUP BY rp.id, label ORDER BY COALESCE(rp.urutan, 99) ASC';
$pendStmt = $pdo->prepare($pendSql);
$pendStmt->execute($stPegParams);
$chartPendLabels = [];
$chartPendValues = [];
foreach ($pendStmt->fetchAll() as $r) {
    $chartPendLabels[] = $r['label'];
    $chartPendValues[] = (int)$r['total'];
}

// 5. Komposisi Guru vs Non-Guru & Status PTK
$compSql = "
    SELECT
        SUM(CASE WHEN rt.is_guru = 1 THEN 1 ELSE 0 END) AS jml_guru,
        SUM(CASE WHEN COALESCE(rt.is_guru, 0) = 0 THEN 1 ELSE 0 END) AS jml_nonguru,
        SUM(CASE WHEN p.status_ptk = 'Aktif' THEN 1 ELSE 0 END) AS st_aktif,
        SUM(CASE WHEN p.status_ptk = 'Pensiun' THEN 1 ELSE 0 END) AS st_pensiun,
        SUM(CASE WHEN p.status_ptk = 'Pengaktifan Kembali' THEN 1 ELSE 0 END) AS st_aktif_kembali,
        SUM(CASE WHEN p.status_ptk = 'Mengundurkan Diri' THEN 1 ELSE 0 END) AS st_resign
    FROM ptk p
    LEFT JOIN ref_tupoksi rt ON rt.id = p.tupoksi_id
";
if ($scopedSekolahId > 0) {
    $compSql .= ' WHERE p.sekolah_id = :sid';
}
$compStmt = $pdo->prepare($compSql);
$compStmt->execute($stPegParams);
$comp = $compStmt->fetch() ?: [];

// 6. Antrean Menunggu Tindakan (Admin & Kepsek)
$pendingItems = [];
if ($role === 'admin') {
    $pendingItems = [
        ['label' => 'Perubahan Data Sekolah', 'count' => (int)$pdo->query("SELECT COUNT(*) FROM pengajuan_perubahan_sekolah WHERE status = 'pending'")->fetchColumn(), 'url' => 'sekolah'],
        ['label' => 'Perubahan Data PTK',     'count' => (int)$pdo->query("SELECT COUNT(*) FROM pengajuan_perubahan_ptk WHERE status = 'pending'")->fetchColumn(),     'url' => 'ptk'],
        ['label' => 'Approval Registrasi',    'count' => (int)$pdo->query("SELECT COUNT(*) FROM registrasi_ptk WHERE status = 'approved_kepsek'")->fetchColumn(),        'url' => 'registrasi'],
        ['label' => 'Siap Terbit SK Periodik','count' => (int)$pdo->query("SELECT COUNT(*) FROM registrasi_ptk WHERE status = 'approved_admin'")->fetchColumn(),         'url' => 'sk_tugas'],
        ['label' => 'Pengajuan Tambah PTK',   'count' => (int)$pdo->query("SELECT COUNT(*) FROM pengajuan_tambah_ptk WHERE status = 'submitted'")->fetchColumn(),        'url' => 'pengajuan'],
        ['label' => 'Pengajuan Perbaikan SK', 'count' => (int)$pdo->query("SELECT COUNT(*) FROM pengajuan_perbaikan_sk WHERE status = 'approved_kepsek'")->fetchColumn(),'url' => 'pengajuan'],
    ];
} elseif ($role === 'kepala_sekolah' && $scopedSekolahId > 0) {
    $cReg = $pdo->prepare("SELECT COUNT(*) FROM registrasi_ptk WHERE sekolah_id = :sid AND status = 'submitted_ptk'");
    $cReg->execute(['sid' => $scopedSekolahId]);
    $cPb = $pdo->prepare("SELECT COUNT(*) FROM pengajuan_perbaikan_sk WHERE sekolah_id = :sid AND status = 'submitted_ptk'");
    $cPb->execute(['sid' => $scopedSekolahId]);
    $pendingItems = [
        ['label' => 'Registrasi Menunggu Approval Anda', 'count' => (int)$cReg->fetchColumn(), 'url' => 'registrasi'],
        ['label' => 'Perbaikan SK Menunggu Approval',    'count' => (int)$cPb->fetchColumn(),  'url' => 'pengajuan'],
    ];
}

// Detail PTK pribadi jika role PTK atau Kepala Sekolah
$myPtk = null;
if (!empty($user['ptk_id'])) {
    $st = $pdo->prepare("
        SELECT p.*, s.nama_sekolah, t.nama AS tupoksi_nama, t.is_guru
        FROM ptk p
        LEFT JOIN sekolah s ON s.id = p.sekolah_id
        LEFT JOIN ref_tupoksi t ON t.id = p.tupoksi_id
        WHERE p.id = :pid LIMIT 1
    ");
    $st->execute(['pid' => $user['ptk_id']]);
    $myPtk = $st->fetch();
}

$chartPayload = json_encode([
    'role'         => $role,
    'primaryTitle' => $chartPrimaryTitle,
    'primary'      => ['labels' => $chartPrimaryLabels, 'aktif' => $chartPrimaryAktif, 'total' => $chartPrimaryTotal],
    'kepegawaian'  => ['labels' => $chartKepegLabels, 'values' => $chartKepegValues],
    'pendidikan'   => ['labels' => $chartPendLabels, 'values' => $chartPendValues],
], JSON_UNESCAPED_UNICODE);
?>

<?php if (isset($_GET['denied'])): ?>
<div class="mb-5 p-4 rounded-2xl bg-yellow-50 border border-yellow-300 text-blue-950 text-sm font-semibold flex items-center gap-3">
  <span class="w-8 h-8 rounded-lg bg-yellow-400 text-blue-950 flex items-center justify-center font-black">!</span>
  <span>Anda tidak memiliki hak akses untuk membuka halaman tersebut.</span>
</div>
<?php endif; ?>

<!-- Hero Welcome Banner (Biru Navy + Aksen Kuning) -->
<div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-[#13296B] via-[#1E3A8A] to-[#1D4ED8] text-white p-6 sm:p-7 shadow-lg border-b-4 border-yellow-400">
  <div class="absolute right-0 top-0 bottom-0 w-64 bg-yellow-400/10 rounded-l-full pointer-events-none hidden md:block"></div>
  <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
      <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-yellow-400/40 text-xs font-bold text-yellow-300 mb-3">
        <span class="w-2 h-2 rounded-full bg-yellow-400 animate-pulse"></span>
        <?= e(Auth::roleLabel($role)) ?>
      </div>
      <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight">
        Assalamu'alaikum, <?= e($user['nama_lengkap']) ?>
      </h2>
      <p class="mt-1 text-sm text-blue-100/90 max-w-2xl">
        Selamat datang di <strong class="text-yellow-300"><?= e(Settings::get('app_name', APP_NAME)) ?> <?= e(Settings::get('org_name', APP_ORG)) ?></strong>.
        <?php if ($periodeAktif): ?>
          Periode registrasi aktif: <span class="underline decoration-yellow-400 font-semibold"><?= e($periodeAktif['nama_periode']) ?></span>.
        <?php else: ?>
          Belum ada periode registrasi aktif saat ini.
        <?php endif; ?>
      </p>
    </div>
    <div class="flex flex-wrap gap-2.5 shrink-0">
      <a href="<?= e(BASE_URL) ?>/index.php?page=profil" data-nav="true"
         class="px-4 py-2.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-blue-950 font-bold text-xs sm:text-sm shadow transition">
        Ganti Username / Password
      </a>
      <?php if ($role === 'admin'): ?>
      <a href="<?= e(BASE_URL) ?>/index.php?page=rekapitulasi" data-nav="true"
         class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/25 font-bold text-xs sm:text-sm transition">
        Buka Rekapitulasi
      </a>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- KPI Summary Cards -->
<div class="mt-6 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
  <div class="bg-white rounded-2xl p-5 border border-blue-100 shadow-sm hover:shadow-md transition">
    <div class="flex items-center justify-between">
      <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Unit Sekolah</span>
      <span class="w-10 h-10 rounded-xl bg-blue-50 text-blue-800 flex items-center justify-center">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/></svg>
      </span>
    </div>
    <div class="mt-3 text-3xl font-extrabold text-blue-950"><?= number_format($stats['sekolah']) ?></div>
    <div class="mt-1 text-xs text-slate-500">Terdaftar di Yayasan</div>
  </div>

  <div class="bg-white rounded-2xl p-5 border border-blue-100 shadow-sm hover:shadow-md transition">
    <div class="flex items-center justify-between">
      <span class="text-xs font-bold uppercase tracking-wider text-slate-500">
        <?= $role === 'kepala_sekolah' ? 'PTK Sekolah Anda' : 'PTK Aktif' ?>
      </span>
      <span class="w-10 h-10 rounded-xl bg-yellow-100 text-yellow-700 flex items-center justify-center">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
      </span>
    </div>
    <div class="mt-3 text-3xl font-extrabold text-blue-950">
      <?= number_format($role === 'kepala_sekolah' ? ($stats['ptk_sekolah'] ?? 0) : $stats['ptk_aktif']) ?>
    </div>
    <div class="mt-1 text-xs text-slate-500">
      Guru: <strong><?= (int)($comp['jml_guru'] ?? 0) ?></strong> • Non-Guru: <strong><?= (int)($comp['jml_nonguru'] ?? 0) ?></strong>
    </div>
  </div>

  <div class="bg-white rounded-2xl p-5 border border-blue-100 shadow-sm hover:shadow-md transition">
    <div class="flex items-center justify-between">
      <span class="text-xs font-bold uppercase tracking-wider text-slate-500">SK Tugas Terbit</span>
      <span class="w-10 h-10 rounded-xl bg-blue-50 text-blue-800 flex items-center justify-center">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
      </span>
    </div>
    <div class="mt-3 text-3xl font-extrabold text-blue-950"><?= number_format($stats['sk_terbit']) ?></div>
    <div class="mt-1 text-xs text-slate-500">Total dokumen SK diterbitkan</div>
  </div>

  <div class="bg-white rounded-2xl p-5 border border-blue-100 shadow-sm hover:shadow-md transition">
    <div class="flex items-center justify-between">
      <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Master Referensi</span>
      <span class="w-10 h-10 rounded-xl bg-yellow-100 text-yellow-700 flex items-center justify-center">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"/></svg>
      </span>
    </div>
    <div class="mt-3 text-3xl font-extrabold text-blue-950"><?= number_format($stats['referensi']) ?></div>
    <div class="mt-1 text-xs text-slate-500">8 kategori referensi master</div>
  </div>
</div>

<!-- Info Ringkas PTK (untuk Kepsek & PTK jika tertaut PTK) -->
<?php if ($myPtk):
  $mk = Helpers::hitungMasaKerja($myPtk['tmt']);
  $autoNiy = Helpers::generateNiy($myPtk['tanggal_lahir'], $myPtk['tmt'], $myPtk['pegawai_id']);
  $tglPensiun = Helpers::hitungTanggalPensiun($myPtk['tanggal_lahir'], (int)($myPtk['is_guru'] ?? 0) === 1);
?>
<div class="mt-6 bg-white rounded-2xl border border-blue-100 shadow-sm p-6">
  <div class="flex items-center justify-between flex-wrap gap-2 pb-4 border-b border-slate-100">
    <div>
      <h3 class="text-base font-extrabold text-blue-950">Ringkasan Kepegawaian Anda</h3>
      <p class="text-xs text-slate-500">Perhitungan otomatis Masa Kerja, NIY, dan Tanggal Pensiun sesuai aturan Yayasan</p>
    </div>
    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
      Status: <?= e($myPtk['status_ptk']) ?>
    </span>
  </div>
  <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
    <div class="p-3.5 rounded-xl bg-blue-50/70 border border-blue-100">
      <div class="text-[11px] font-bold uppercase text-blue-800">NIY Otomatis</div>
      <div class="mt-1 font-mono font-extrabold text-blue-950"><?= e($autoNiy ?? 'Belum memenuhi 1 Thn') ?></div>
    </div>
    <div class="p-3.5 rounded-xl bg-yellow-50 border border-yellow-200">
      <div class="text-[11px] font-bold uppercase text-yellow-800">Masa Kerja (dari TMT)</div>
      <div class="mt-1 font-extrabold text-blue-950"><?= e($mk['label']) ?></div>
    </div>
    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
      <div class="text-[11px] font-bold uppercase text-slate-500">Tupoksi</div>
      <div class="mt-1 font-bold text-slate-800"><?= e($myPtk['tupoksi_nama'] ?? '-') ?></div>
    </div>
    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
      <div class="text-[11px] font-bold uppercase text-slate-500">Estimasi Pensiun</div>
      <div class="mt-1 font-bold text-slate-800"><?= e(Helpers::tanggalIndo($tglPensiun)) ?></div>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- ========================== INFOGRAFIS & GRAFIK DATA ========================== -->
<div class="mt-6 grid grid-cols-1 lg:grid-cols-12 gap-5">
  <!-- Grafik 1: Distribusi PTK per Sekolah / Tupoksi -->
  <div class="lg:col-span-7 bg-white rounded-2xl border border-blue-100 shadow-sm p-5">
    <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
      <div>
        <h3 class="text-sm sm:text-base font-extrabold text-blue-950"><?= e($chartPrimaryTitle) ?></h3>
        <p class="text-xs text-slate-500">Visualisasi real-time berdasarkan database aktif</p>
      </div>
      <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-blue-50 text-blue-900 border border-blue-100">GRAFIK BATANG</span>
    </div>
    <div class="mt-4 relative h-64">
      <canvas id="chart-primary"></canvas>
      <div id="empty-primary" class="hidden absolute inset-0 flex flex-col items-center justify-center text-center p-4">
        <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-800 flex items-center justify-center mb-2">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
        </div>
        <div class="text-xs font-bold text-blue-950">Belum Ada Data untuk Ditampilkan</div>
        <div class="text-[11px] text-slate-400 mt-0.5">Grafik otomatis terisi setelah Data Sekolah &amp; PTK ditambahkan.</div>
      </div>
    </div>
  </div>

  <!-- Grafik 2: Komposisi Status Kepegawaian (Donut) -->
  <div class="lg:col-span-5 bg-white rounded-2xl border border-blue-100 shadow-sm p-5">
    <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
      <div>
        <h3 class="text-sm sm:text-base font-extrabold text-blue-950">Komposisi Status Kepegawaian</h3>
        <p class="text-xs text-slate-500">Proporsi GTY, GTT, PTY &amp; PTT</p>
      </div>
      <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-yellow-100 text-blue-950 border border-yellow-300">DONUT</span>
    </div>
    <div class="mt-4 relative h-64">
      <canvas id="chart-kepegawaian"></canvas>
      <div id="empty-kepeg" class="hidden absolute inset-0 flex flex-col items-center justify-center text-center p-4">
        <div class="w-12 h-12 rounded-2xl bg-yellow-50 text-yellow-700 flex items-center justify-center mb-2">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" stroke-linejoin="round" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>
        </div>
        <div class="text-xs font-bold text-blue-950">Belum Ada Data Status Kepegawaian</div>
        <div class="text-[11px] text-slate-400 mt-0.5">Tambahkan data PTK untuk melihat proporsi kepegawaian.</div>
      </div>
    </div>
  </div>
</div>

<!-- Baris Infografis Bawah: Sebaran Pendidikan + Panel Antrean / Status PTK -->
<div class="mt-5 grid grid-cols-1 lg:grid-cols-12 gap-5">
  <!-- Grafik 3: Sebaran Pendidikan Terakhir -->
  <div class="lg:col-span-7 bg-white rounded-2xl border border-blue-100 shadow-sm p-5">
    <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
      <div>
        <h3 class="text-sm sm:text-base font-extrabold text-blue-950">Sebaran Kualifikasi Pendidikan PTK</h3>
        <p class="text-xs text-slate-500">Distribusi jenjang pendidikan terakhir (SMP s.d. S3)</p>
      </div>
      <div class="flex items-center gap-2 text-[11px] font-bold">
        <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700">Aktif: <?= (int)($comp['st_aktif'] ?? 0) ?></span>
        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600">Pensiun: <?= (int)($comp['st_pensiun'] ?? 0) ?></span>
      </div>
    </div>
    <div class="mt-4 relative h-56">
      <canvas id="chart-pendidikan"></canvas>
      <div id="empty-pend" class="hidden absolute inset-0 flex flex-col items-center justify-center text-center p-4">
        <div class="text-xs font-bold text-blue-950">Belum Ada Data Pendidikan PTK</div>
        <div class="text-[11px] text-slate-400 mt-0.5">Grafik jenjang pendidikan akan muncul otomatis saat data PTK terisi.</div>
      </div>
    </div>
  </div>

  <!-- Panel Kanan: Infografis Antrean Approval / Akses Cepat -->
  <div class="lg:col-span-5 bg-white rounded-2xl border border-blue-100 shadow-sm p-5 flex flex-col justify-between">
    <div>
      <div class="pb-3 border-b border-slate-100 flex items-center justify-between">
        <div>
          <h3 class="text-sm sm:text-base font-extrabold text-blue-950">
            <?= $role === 'ptk' ? 'Akses Cepat Layanan PTK' : 'Ringkasan Antrean & Approval' ?>
          </h3>
          <p class="text-xs text-slate-500">
            <?= $role === 'ptk' ? 'Pintasan modul utama akun Anda' : 'Pantau pengajuan yang menunggu tindakan' ?>
          </p>
        </div>
        <span class="w-2.5 h-2.5 rounded-full bg-yellow-400 ring-4 ring-yellow-100"></span>
      </div>

      <?php if ($role !== 'ptk'): ?>
      <div class="mt-3 space-y-2">
        <?php foreach ($pendingItems as $pi): ?>
        <a href="<?= e(BASE_URL) ?>/index.php?page=<?= e($pi['url']) ?>" data-nav="true"
           class="flex items-center justify-between p-3 rounded-xl border border-slate-100 hover:border-blue-200 hover:bg-blue-50/50 transition group">
          <span class="text-xs font-bold text-slate-700 group-hover:text-blue-950"><?= e($pi['label']) ?></span>
          <span class="px-2.5 py-0.5 rounded-full text-xs font-black <?= $pi['count'] > 0 ? 'bg-yellow-400 text-blue-950' : 'bg-slate-100 text-slate-500' ?>">
            <?= $pi['count'] ?>
          </span>
        </a>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div class="mt-4 grid grid-cols-1 gap-2.5">
        <a href="<?= e(BASE_URL) ?>/index.php?page=ptk" data-nav="true" class="p-3.5 rounded-xl bg-blue-50/70 hover:bg-blue-100/70 border border-blue-100 flex items-center justify-between transition">
          <div><div class="text-xs font-extrabold text-blue-950">Biodata &amp; Cetak Personal</div><div class="text-[11px] text-slate-500">Lengkapi data pribadi atau ajukan perubahan</div></div>
          <span class="text-blue-800 font-black">→</span>
        </a>
        <a href="<?= e(BASE_URL) ?>/index.php?page=registrasi" data-nav="true" class="p-3.5 rounded-xl bg-yellow-50 hover:bg-yellow-100 border border-yellow-200 flex items-center justify-between transition">
          <div><div class="text-xs font-extrabold text-blue-950">Registrasi Periodik</div><div class="text-[11px] text-slate-600">Ajukan registrasi &amp; cetak Format Registrasi</div></div>
          <span class="text-blue-950 font-black">→</span>
        </a>
        <a href="<?= e(BASE_URL) ?>/index.php?page=sk_tugas" data-nav="true" class="p-3.5 rounded-xl bg-slate-50 hover:bg-blue-50 border border-slate-200 flex items-center justify-between transition">
          <div><div class="text-xs font-extrabold text-blue-950">Lihat SK Tugas (SPECIMEN)</div><div class="text-[11px] text-slate-500">Pantau status penerbitan SK Periodik &amp; Pejabat</div></div>
          <span class="text-blue-800 font-black">→</span>
        </a>
        <a href="<?= e(BASE_URL) ?>/index.php?page=pengajuan" data-nav="true" class="p-3.5 rounded-xl bg-slate-50 hover:bg-blue-50 border border-slate-200 flex items-center justify-between transition">
          <div><div class="text-xs font-extrabold text-blue-950">Ajukan Perbaikan SK</div><div class="text-[11px] text-slate-500">Laporkan perbaikan data pada SK Anda</div></div>
          <span class="text-blue-800 font-black">→</span>
        </a>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php
$pageScript = "<script src=\"https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js\"></script>\n"
    . "<script>window.__DASH_DATA = {$chartPayload};</script>\n"
    . <<<'HTML'
<script>
$(function () {
  const D = window.__DASH_DATA || {};
  if (typeof Chart === 'undefined') return;

  Chart.defaults.font.family = "'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif";
  Chart.defaults.color = '#475569';

  const PALETTE = ['#1E3A8A', '#FACC15', '#2563EB', '#EAB308', '#3B82F6', '#0EA5E9', '#64748B', '#F59E0B'];

  // 1. Grafik Utama (Bar)
  const pLabels = (D.primary && D.primary.labels) || [];
  const pAktif  = (D.primary && D.primary.aktif) || [];
  const pTotal  = (D.primary && D.primary.total) || [];

  if (!pLabels.length || pAktif.every(v => v === 0) && pTotal.every(v => v === 0)) {
    $('#empty-primary').removeClass('hidden');
  } else {
    const datasets = D.role === 'admin'
      ? [
          { label: 'PTK Aktif', data: pAktif, backgroundColor: '#1E3A8A', borderRadius: 8, maxBarThickness: 36 },
          { label: 'Total PTK', data: pTotal, backgroundColor: '#FACC15', borderRadius: 8, maxBarThickness: 36 }
        ]
      : [
          { label: 'Jumlah PTK', data: pAktif, backgroundColor: '#1E3A8A', borderRadius: 8, maxBarThickness: 36 }
        ];

    new Chart(document.getElementById('chart-primary'), {
      type: 'bar',
      data: { labels: pLabels, datasets: datasets },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'top', labels: { boxWidth: 12, usePointStyle: true } } },
        scales: {
          y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#F1F5F9' } },
          x: { grid: { display: false } }
        }
      }
    });
  }

  // 2. Grafik Status Kepegawaian (Doughnut)
  const kLabels = (D.kepegawaian && D.kepegawaian.labels) || [];
  const kValues = (D.kepegawaian && D.kepegawaian.values) || [];
  if (!kLabels.length || kValues.every(v => v === 0)) {
    $('#empty-kepeg').removeClass('hidden');
  } else {
    new Chart(document.getElementById('chart-kepegawaian'), {
      type: 'doughnut',
      data: {
        labels: kLabels,
        datasets: [{ data: kValues, backgroundColor: PALETTE, borderWidth: 2, borderColor: '#FFFFFF' }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '62%',
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 14, usePointStyle: true } } }
      }
    });
  }

  // 3. Grafik Pendidikan (Horizontal Bar)
  const eLabels = (D.pendidikan && D.pendidikan.labels) || [];
  const eValues = (D.pendidikan && D.pendidikan.values) || [];
  if (!eLabels.length || eValues.every(v => v === 0)) {
    $('#empty-pend').removeClass('hidden');
  } else {
    new Chart(document.getElementById('chart-pendidikan'), {
      type: 'bar',
      data: {
        labels: eLabels,
        datasets: [{
          label: 'Jumlah PTK',
          data: eValues,
          backgroundColor: '#2563EB',
          hoverBackgroundColor: '#FACC15',
          borderRadius: 6,
          maxBarThickness: 24
        }]
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#F1F5F9' } },
          y: { grid: { display: false } }
        }
      }
    });
  }
});
</script>
HTML;
