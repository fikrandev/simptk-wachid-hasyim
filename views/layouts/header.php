<?php
declare(strict_types=1);

$currentUser = Auth::user();
$pageTitle   = $pageTitle ?? 'Dashboard';
$activePage  = $activePage ?? 'dashboard';
$loadXlsx    = $loadXlsx ?? false;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(Security::csrfToken()) ?>">
  <meta name="base-url" content="<?= e(BASE_URL) ?>">
  <title><?= e($pageTitle) ?> — <?= e(Settings::get('app_name', APP_NAME)) ?> <?= e(Settings::get('org_name', APP_ORG)) ?></title>
  <link rel="icon" type="<?= e(Settings::faviconMime()) ?>" href="<?= e(Settings::faviconUrl()) ?>">
  <link rel="shortcut icon" href="<?= e(Settings::faviconUrl()) ?>">

  <!-- Google Fonts ringan dengan fallback system -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            ywh: {
              navy: '#1E3A8A',
              blue: '#1D4ED8',
              sky: '#EFF6FF',
              yellow: '#FACC15',
              gold: '#EAB308',
              cream: '#FEFCE8'
            }
          }
        }
      }
    };
  </script>

  <!-- Custom CSS (Theme + Custom Loading) -->
  <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/app.css">

  <!-- jQuery 3.7.1 -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <?php if ($loadXlsx): ?>
  <!-- SheetJS hanya dimuat pada halaman Import/Export Excel -->
  <script src="https://cdn.sheetjs.com/xlsx-0.20.3/package/dist/xlsx.full.min.js"></script>
  <?php endif; ?>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen">

  <!-- Custom Branded Page Preloader -->
  <div id="simptk-preloader" aria-label="Memuat aplikasi">
    <div class="loader-emblem-wrap">
      <div class="loader-ring-outer"></div>
      <div class="loader-ring-inner"></div>
      <img src="<?= e(Settings::logoUrl()) ?>" alt="<?= e(Settings::get('app_name', APP_NAME)) ?>" class="loader-emblem-icon object-contain">
    </div>
    <p class="mt-4 text-white font-bold tracking-wide text-sm"><?= e(mb_strtoupper(Settings::get('app_name', APP_NAME) . ' ' . Settings::get('org_name', APP_ORG))) ?></p>
    <p class="text-yellow-300 text-xs mt-0.5 font-medium">Menyiapkan ruang kerja Anda...</p>
    <div class="loader-bar-track">
      <div class="loader-bar-fill"></div>
    </div>
  </div>

  <!-- Slim Top Progress Bar & Floating AJAX Loader -->
  <div id="simptk-top-progress"></div>
  <div id="simptk-ajax-overlay" role="status" aria-live="polite">
    <div class="mini-spinner"></div>
    <span id="simptk-ajax-text">Memproses data...</span>
  </div>

  <!-- Toast Container -->
  <div id="simptk-toast-container" class="fixed top-4 right-4 z-[9995] flex flex-col gap-2 pointer-events-none"></div>

  <!-- App Shell -->
  <div class="flex min-h-screen">
    <?php require __DIR__ . '/sidebar.php'; ?>

    <!-- Main Content Column -->
    <div class="flex-1 flex flex-col min-w-0 lg:pl-64">
      <!-- Topbar -->
      <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-blue-100 shadow-sm no-print">
        <div class="flex items-center justify-between h-16 px-4 sm:px-6">
          <div class="flex items-center gap-3 min-w-0">
            <button id="btn-sidebar-open" type="button" class="lg:hidden p-2 rounded-lg text-blue-900 hover:bg-blue-50 focus:outline-none" aria-label="Buka menu">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
              </svg>
            </button>
            <div class="min-w-0">
              <h1 class="text-base sm:text-lg font-extrabold text-blue-950 truncate"><?= e($pageTitle) ?></h1>
              <p class="text-xs text-slate-500 hidden sm:block truncate">
                <?= e(Settings::get('org_name', APP_ORG)) ?><?= !empty($currentUser['nama_sekolah']) ? ' • ' . e($currentUser['nama_sekolah']) : '' ?>
              </p>
            </div>
          </div>

          <div class="flex items-center gap-3">
            <!-- Role Badge -->
            <span class="hidden md:inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-yellow-100 text-blue-950 border border-yellow-300">
              <span class="w-2 h-2 rounded-full bg-blue-700"></span>
              <?= e(Auth::roleLabel($currentUser['role'] ?? '')) ?>
            </span>

            <!-- User Profile Dropdown / Quick Link -->
            <a href="<?= e(BASE_URL) ?>/index.php?page=profil" data-nav="true"
               class="flex items-center gap-2.5 pl-2 pr-3 py-1.5 rounded-xl hover:bg-blue-50 transition border border-transparent hover:border-blue-100">
              <div class="w-8 h-8 rounded-full bg-gradient-to-br from-blue-800 to-blue-600 text-yellow-300 font-extrabold text-xs flex items-center justify-center shadow-sm">
                <?= e(mb_strtoupper(mb_substr($currentUser['nama_lengkap'] ?? 'U', 0, 1))) ?>
              </div>
              <div class="hidden sm:block text-left leading-tight">
                <div class="text-xs font-bold text-blue-950 max-w-[140px] truncate"><?= e($currentUser['nama_lengkap'] ?? '') ?></div>
                <div class="text-[11px] text-slate-500">@<?= e($currentUser['username'] ?? '') ?></div>
              </div>
            </a>

            <!-- Logout -->
            <form method="POST" action="<?= e(BASE_URL) ?>/logout.php" class="inline">
              <?= Security::csrfField() ?>
              <button type="submit" title="Keluar"
                      class="p-2 rounded-xl text-slate-500 hover:text-red-600 hover:bg-red-50 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
              </button>
            </form>
          </div>
        </div>
      </header>

      <!-- Main Workspace -->
      <main class="flex-1 p-4 sm:p-6 max-w-[1440px] w-full mx-auto">
