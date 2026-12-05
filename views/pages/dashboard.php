<?php
declare(strict_types=1);

$user = Auth::user();
$role = Auth::role();
$pdo  = db();

// Statistik ringan & terindeks sesuai role
$stats = [
    'sekolah'   => (int)$pdo->query("SELECT COUNT(*) FROM sekolah")->fetchColumn(),
    'ptk_aktif' => (int)$pdo->query("SELECT COUNT(*) FROM ptk WHERE status_ptk = 'Aktif'")->fetchColumn(),
    'kop_surat' => (int)$pdo->query("SELECT COUNT(*) FROM kop_surat")->fetchColumn(),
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

if ($role === 'kepala_sekolah' && !empty($user['sekolah_id'])) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM ptk WHERE sekolah_id = :sid AND status_ptk = 'Aktif'");
    $st->execute(['sid' => $user['sekolah_id']]);
    $stats['ptk_sekolah'] = (int)$st->fetchColumn();
}

$periodeAktif = $pdo->query("SELECT nama_periode, tanggal_mulai, tanggal_selesai FROM periode_registrasi WHERE is_active = 1 ORDER BY id DESC LIMIT 1")->fetch();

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
        <?= e(Auth::roleLabel($role)) ?> • Sistem Aktif Penuh
      </div>
      <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight">
        Assalamu'alaikum, <?= e($user['nama_lengkap']) ?>
      </h2>
      <p class="mt-1 text-sm text-blue-100/90 max-w-2xl">
        Selamat datang di <strong class="text-yellow-300">SIMPTK Yayasan Wachid Hasyim Surabaya</strong>.
        <?php if ($periodeAktif): ?>
          Periode registrasi aktif: <span class="underline decoration-yellow-400 font-semibold"><?= e($periodeAktif['nama_periode']) ?></span>.
        <?php endif; ?>
      </p>
    </div>
    <div class="flex flex-wrap gap-2.5 shrink-0">
      <a href="<?= e(BASE_URL) ?>/index.php?page=profil" data-nav="true"
         class="px-4 py-2.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-blue-950 font-bold text-xs sm:text-sm shadow transition">
        Ganti Username / Password
      </a>
      <?php if ($role === 'admin'): ?>
      <a href="<?= e(BASE_URL) ?>/index.php?page=referensi" data-nav="true"
         class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/25 font-bold text-xs sm:text-sm transition">
        Kelola Referensi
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
    <div class="mt-1 text-xs text-slate-500">Pendidik &amp; Tenaga Kependidikan</div>
  </div>

  <div class="bg-white rounded-2xl p-5 border border-blue-100 shadow-sm hover:shadow-md transition">
    <div class="flex items-center justify-between">
      <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Master Referensi</span>
      <span class="w-10 h-10 rounded-xl bg-blue-50 text-blue-800 flex items-center justify-center">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"/></svg>
      </span>
    </div>
    <div class="mt-3 text-3xl font-extrabold text-blue-950"><?= number_format($stats['referensi']) ?></div>
    <div class="mt-1 text-xs text-slate-500">8 Kategori Siap Pakai</div>
  </div>

  <div class="bg-white rounded-2xl p-5 border border-blue-100 shadow-sm hover:shadow-md transition">
    <div class="flex items-center justify-between">
      <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Format Kop Surat</span>
      <span class="w-10 h-10 rounded-xl bg-yellow-100 text-yellow-700 flex items-center justify-center">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
      </span>
    </div>
    <div class="mt-3 text-3xl font-extrabold text-blue-950"><?= number_format($stats['kop_surat']) ?></div>
    <div class="mt-1 text-xs text-slate-500">Tersimpan per periode tahun</div>
  </div>
</div>

<!-- Info Ringkas PTK (untuk Kepsek & PTK) -->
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

<!-- Progres 5 Tahap Pengembangan -->
<div class="mt-6 bg-white rounded-2xl border border-blue-100 shadow-sm p-6">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5">
    <div>
      <h3 class="text-base font-extrabold text-blue-950">Roadmap Pengembangan Terstruktur (5 Tahap)</h3>
      <p class="text-xs text-slate-500">Setiap tahap dibangun modular agar sistem cepat, aman, mudah diuji, dan scalable.</p>
    </div>
    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-600 text-white">
      ✓ 5 / 5 Tahap Selesai (Produksi)
    </span>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
    <?php
    $phases = [
      ['no' => 'Tahap 1', 'status' => 'done', 'title' => 'Fondasi, Auth & Master', 'desc' => 'DB lengkap, Keamanan, Tema Kuning-Biru-Putih, Login/Profil, 8 Referensi + Import Excel, Kop Surat.'],
      ['no' => 'Tahap 2', 'status' => 'done', 'title' => 'Sekolah, PTK & Akun', 'desc' => 'CRUD + Import Excel, Auto-NIY/Masa Kerja/Pensiun, Lock Submit + Dialog Warning, Perubahan Data & Akun PTK.'],
      ['no' => 'Tahap 3', 'status' => 'done', 'title' => 'Registrasi Periodik', 'desc' => 'Aktivasi Periode, Pengajuan PTK, Approval Kepsek (Cetak Surat), Approval Admin Checkbox All & Progress.'],
      ['no' => 'Tahap 4', 'status' => 'done', 'title' => 'Penerbitan 5 Jenis SK', 'desc' => 'Periodik SK (TST pensiun otomatis), SK 0 Tahun, Aktif Kembali, Pensiun, Struktural + Watermark SPECIMEN.'],
      ['no' => 'Tahap 5', 'status' => 'done', 'title' => 'Pengajuan & Rekapitulasi', 'desc' => 'Tambah PTK, Verval DAPODIK (SKPBM max 1MB), Perbaikan SK, Rekapitulasi Export Excel/PDF & Hardening.'],
    ];
    foreach ($phases as $ph):
      $isDone = $ph['status'] === 'done';
      $isNext = $ph['status'] === 'next';
      $cardCls = $isDone
        ? 'bg-gradient-to-b from-blue-900 to-blue-800 text-white border-yellow-400 border-2 shadow-md'
        : ($isNext ? 'bg-yellow-50/70 border-yellow-300 border text-blue-950' : 'bg-slate-50 border-slate-200 border text-slate-700');
    ?>
    <div class="rounded-2xl p-4 flex flex-col justify-between <?= $cardCls ?>">
      <div>
        <div class="flex items-center justify-between gap-2">
          <span class="text-xs font-extrabold uppercase tracking-wider <?= $isDone ? 'text-yellow-300' : 'text-blue-800' ?>"><?= e($ph['no']) ?></span>
          <?php if ($isDone): ?>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-yellow-400 text-blue-950">AKTIF</span>
          <?php elseif ($isNext): ?>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-900 text-white">BERIKUTNYA</span>
          <?php else: ?>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-200 text-slate-600">TERJADWAL</span>
          <?php endif; ?>
        </div>
        <h4 class="mt-2 font-extrabold text-sm"><?= e($ph['title']) ?></h4>
        <p class="mt-1.5 text-xs leading-relaxed <?= $isDone ? 'text-blue-100' : 'text-slate-600' ?>"><?= e($ph['desc']) ?></p>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
