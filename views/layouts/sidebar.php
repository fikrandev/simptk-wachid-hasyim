<?php
declare(strict_types=1);

$role = Auth::role();

/**
 * Helper render item menu sidebar
 */
$navLink = function (string $page, string $label, string $svgPath, ?string $badge = null) use ($activePage): string {
    $isActive = ($activePage === $page);
    $cls = $isActive
        ? 'nav-item-active font-bold'
        : 'text-blue-100/90 hover:bg-white/10 hover:text-white font-medium';

    $badgeHtml = '';
    if ($badge !== null) {
        $badgeHtml = '<span class="ml-auto text-[10px] font-bold px-1.5 py-0.5 rounded bg-yellow-400/20 text-yellow-200 border border-yellow-400/30">' . e($badge) . '</span>';
    }

    return '<a href="' . e(BASE_URL) . '/index.php?page=' . e($page) . '" data-nav="true" '
        . 'class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[13px] transition-all ' . $cls . '">'
        . '<svg class="w-[18px] h-[18px] shrink-0 ' . ($isActive ? 'text-yellow-300' : 'text-blue-300') . '" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">' . $svgPath . '</svg>'
        . '<span class="truncate">' . e($label) . '</span>'
        . $badgeHtml
        . '</a>';
};
?>
<!-- Mobile Backdrop -->
<div id="sidebar-backdrop" class="fixed inset-0 z-40 bg-blue-950/50 backdrop-blur-[1px] hidden lg:hidden no-print"></div>

<!-- Sidebar Biru Navy + Aksen Kuning Emas -->
<aside id="app-sidebar"
       class="fixed inset-y-0 left-0 z-50 w-64 bg-gradient-to-b from-[#13296B] via-[#1E3A8A] to-[#172554] text-white flex flex-col shadow-xl transform -translate-x-full lg:translate-x-0 transition-transform duration-200 no-print">

  <!-- Brand Header menggunakan Logo Aplikasi -->
  <div class="h-16 px-4 flex items-center justify-between border-b border-white/10 shrink-0">
    <a href="<?= e(BASE_URL) ?>/index.php?page=dashboard" data-nav="true" class="flex items-center gap-3 min-w-0">
      <div class="w-10 h-10 rounded-xl bg-white/10 border border-yellow-400/50 flex items-center justify-center p-1.5 shadow-inner shrink-0">
        <img src="<?= e(Settings::logoUrl()) ?>" alt="<?= e(Settings::get('app_name', APP_NAME)) ?>" class="w-full h-full object-contain">
      </div>
      <div class="leading-tight min-w-0">
        <div class="font-extrabold text-sm tracking-wide text-white flex items-center gap-1.5">
          <?= e(Settings::get('app_name', APP_NAME)) ?>
          <span class="px-1.5 py-0.5 text-[9px] rounded bg-yellow-400 text-blue-950 font-black">YWH</span>
        </div>
        <div class="text-[10px] text-blue-200 truncate"><?= e(Settings::get('app_subtitle', 'Wachid Hasyim Surabaya')) ?></div>
      </div>
    </a>
    <button id="btn-sidebar-close" type="button" class="lg:hidden p-1.5 rounded-lg text-blue-200 hover:bg-white/10">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
      </svg>
    </button>
  </div>

  <!-- Navigation Scroll Area -->
  <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
    <!-- Utama -->
    <div class="space-y-1">
      <div class="px-3 text-[10px] font-bold uppercase tracking-wider text-yellow-300/80 mb-1.5">Menu Utama</div>
      <?= $navLink('dashboard', 'Dashboard', '<path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>') ?>
      <?= $navLink('profil', 'Profil & Password', '<path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>') ?>
    </div>

    <!-- Master Data (Admin - Tahap 1 Aktif) -->
    <?php if ($role === 'admin'): ?>
    <div class="space-y-1">
      <div class="px-3 text-[10px] font-bold uppercase tracking-wider text-yellow-300/80 mb-1.5">Master & Konfigurasi</div>
      <?= $navLink('referensi', 'Referensi & Import', '<path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/>') ?>
      <?= $navLink('kop_surat', 'Kop Surat', '<path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>') ?>
      <?= $navLink('pengaturan', 'Pengaturan', '<path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>') ?>
    </div>
    <?php endif; ?>

    <!-- Modul Inti Kepegawaian (Tahap 2 Aktif) -->
    <div class="space-y-1">
      <div class="px-3 text-[10px] font-bold uppercase tracking-wider text-yellow-300/80 mb-1.5">Kepegawaian</div>
      <?= $navLink('sekolah', 'Data Sekolah', '<path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>') ?>
      <?= $navLink('ptk', 'Data PTK', '<path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>') ?>
      <?php if ($role === 'admin'): ?>
        <?= $navLink('akun_ptk', 'Akun PTK', '<path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>') ?>
      <?php endif; ?>
    </div>

    <!-- Layanan Registrasi & SK (Tahap 3 & 4 Aktif) -->
    <div class="space-y-1">
      <div class="px-3 text-[10px] font-bold uppercase tracking-wider text-yellow-300/80 mb-1.5">Registrasi & SK</div>
      <?= $navLink('registrasi', 'Registrasi Periodik', '<path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>') ?>
      <?= $navLink('sk_tugas', 'Penerbitan SK Tugas', '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>') ?>
    </div>

    <!-- Pengajuan & Rekapitulasi (Aktif) -->
    <div class="space-y-1">
      <div class="px-3 text-[10px] font-bold uppercase tracking-wider text-yellow-300/80 mb-1.5">Pengajuan & Laporan</div>
      <?= $navLink('pengajuan', 'Pengajuan Layanan', '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/>') ?>
      <?php if ($role !== 'ptk'): ?>
        <?= $navLink('rekapitulasi', 'Rekapitulasi', '<path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>') ?>
      <?php endif; ?>
    </div>
  </nav>

  <!-- Sidebar Footer -->
  <div class="p-3.5 border-t border-white/10 bg-blue-950/40 shrink-0">
    <div class="flex items-center justify-between text-[11px] text-blue-200">
      <span class="truncate"><?= e(Settings::get('app_name', APP_NAME)) ?> YWH</span>
      <span class="inline-flex items-center gap-1 text-yellow-300 font-semibold shrink-0">
        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Online
      </span>
    </div>
  </div>
</aside>
