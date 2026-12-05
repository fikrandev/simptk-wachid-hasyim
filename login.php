<?php
declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';

if (Auth::check()) {
    Response::redirect('index.php?page=dashboard');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(Security::csrfToken()) ?>">
  <meta name="base-url" content="<?= e(BASE_URL) ?>">
  <title>Masuk — <?= e(Settings::get('app_name', APP_NAME)) ?> <?= e(Settings::get('org_name', APP_ORG)) ?></title>
  <link rel="icon" type="<?= e(Settings::faviconMime()) ?>" href="<?= e(Settings::faviconUrl()) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/app.css">
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-[#0F2563] via-[#1E3A8A] to-[#1D4ED8] flex items-center justify-center p-4 relative overflow-x-hidden">

  <!-- Custom Preloader -->
  <div id="simptk-preloader">
    <div class="loader-emblem-wrap">
      <div class="loader-ring-outer"></div>
      <div class="loader-ring-inner"></div>
      <img src="<?= e(Settings::logoUrl()) ?>" alt="Logo" class="loader-emblem-icon object-contain">
    </div>
    <p class="mt-4 text-white font-bold tracking-wide text-sm"><?= e(mb_strtoupper(Settings::get('app_name', APP_NAME) . ' ' . Settings::get('org_name', APP_ORG))) ?></p>
    <div class="loader-bar-track"><div class="loader-bar-fill"></div></div>
  </div>

  <div id="simptk-top-progress"></div>
  <div id="simptk-ajax-overlay"><div class="mini-spinner"></div><span id="simptk-ajax-text">Memverifikasi...</span></div>
  <div id="simptk-toast-container" class="fixed top-4 right-4 z-[9995] flex flex-col gap-2 pointer-events-none"></div>

  <!-- Decorative subtle accents -->
  <div class="pointer-events-none fixed -top-24 -left-24 w-96 h-96 rounded-full bg-yellow-400/15 blur-3xl"></div>
  <div class="pointer-events-none fixed -bottom-24 -right-24 w-96 h-96 rounded-full bg-blue-300/15 blur-3xl"></div>

  <div class="relative z-10 w-full max-w-4xl grid grid-cols-1 md:grid-cols-12 bg-white rounded-3xl shadow-2xl overflow-hidden border border-white/20">

    <!-- Left Brand Panel (Biru + Kuning) -->
    <div class="md:col-span-5 bg-gradient-to-br from-[#13296B] via-[#1E3A8A] to-[#1D4ED8] text-white p-8 flex flex-col justify-between relative overflow-hidden">
      <div class="absolute -right-12 -bottom-12 w-48 h-48 rounded-full border-[18px] border-yellow-400/15"></div>
      <div>
        <div class="inline-flex items-center gap-3 bg-white/10 border border-yellow-400/40 rounded-2xl px-3.5 py-2.5 backdrop-blur-sm">
          <img src="<?= e(Settings::logoUrl()) ?>" alt="Logo" class="w-10 h-10 object-contain">
          <div class="leading-tight">
            <div class="text-sm font-extrabold tracking-wide"><?= e(Settings::get('app_name', APP_NAME)) ?></div>
            <div class="text-[11px] text-yellow-300 font-semibold"><?= e(Settings::get('app_subtitle', 'YWH Surabaya')) ?></div>
          </div>
        </div>

        <h1 class="mt-8 text-2xl font-extrabold leading-snug">
          Sistem Informasi Manajemen <span class="text-yellow-300">PTK</span>
        </h1>
        <p class="mt-2.5 text-sm text-blue-100/90 leading-relaxed">
          Portal terpadu pengelolaan data sekolah, pendidik &amp; tenaga kependidikan, registrasi periodik, dan penerbitan SK Yayasan Wachid Hasyim Surabaya.
        </p>
      </div>

      <div class="mt-8 pt-5 border-t border-white/15 space-y-2 text-xs text-blue-100">
        <div class="flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-yellow-400"></span>
          <span>Cepat, Ringan &amp; Hemat Resource</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-yellow-400"></span>
          <span>Akses Role: Admin, Kepala Sekolah &amp; PTK</span>
        </div>
      </div>
    </div>

    <!-- Right Login Form (Putih Bersih) -->
    <div class="md:col-span-7 p-8 sm:p-10 bg-white flex flex-col justify-center">
      <div>
        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-yellow-100 text-blue-950 border border-yellow-300">
          Portal Masuk Akun
        </span>
        <h2 class="mt-3 text-2xl font-extrabold text-blue-950">Selamat Datang Kembali</h2>
        <p class="mt-1 text-sm text-slate-500">Masukkan username dan password akun SIMPTK Anda.</p>
      </div>

      <div id="login-alert" class="hidden mt-5 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium"></div>

      <form id="form-login" class="mt-6 space-y-4" autocomplete="on">
        <?= Security::csrfField() ?>

        <div>
          <label for="username" class="block text-xs font-bold uppercase tracking-wider text-blue-950 mb-1.5">Username</label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
              </svg>
            </span>
            <input type="text" id="username" name="username" required autofocus
                   placeholder="Masukkan username Anda"
                   class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-300 focus:border-blue-700 focus:ring-4 focus:ring-blue-100 outline-none text-sm font-medium transition">
          </div>
        </div>

        <div>
          <label for="password" class="block text-xs font-bold uppercase tracking-wider text-blue-950 mb-1.5">Password</label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
              </svg>
            </span>
            <input type="password" id="password" name="password" required
                   placeholder="Masukkan password Anda"
                   class="w-full pl-11 pr-11 py-3 rounded-xl border border-slate-300 focus:border-blue-700 focus:ring-4 focus:ring-blue-100 outline-none text-sm font-medium transition">
            <button type="button" id="toggle-pass" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-blue-800" aria-label="Lihat password">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
              </svg>
            </button>
          </div>
        </div>

        <button type="submit" id="btn-login"
                class="w-full py-3 px-5 rounded-xl bg-gradient-to-r from-blue-900 to-blue-700 hover:from-blue-950 hover:to-blue-800 text-white font-bold text-sm shadow-lg shadow-blue-900/25 border-b-4 border-yellow-400 transition active:scale-[0.99] flex items-center justify-center gap-2">
          <span>Masuk ke SIMPTK</span>
          <svg class="w-4 h-4 text-yellow-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
          </svg>
        </button>
      </form>

      <!-- Demo Account Quick-Fill (untuk mempermudah pengujian Tahap 1) -->
      <div class="mt-6 p-3.5 rounded-2xl bg-blue-50/80 border border-blue-100">
        <div class="text-[11px] font-bold text-blue-900 uppercase tracking-wider mb-2">Akun Uji Coba (Password: admin123)</div>
        <div class="grid grid-cols-3 gap-2">
          <button type="button" data-demo="admin" class="btn-demo px-2.5 py-1.5 rounded-lg bg-white hover:bg-yellow-100 border border-blue-200 text-xs font-bold text-blue-900 transition">Admin</button>
          <button type="button" data-demo="kepsek" class="btn-demo px-2.5 py-1.5 rounded-lg bg-white hover:bg-yellow-100 border border-blue-200 text-xs font-bold text-blue-900 transition">Kepsek</button>
          <button type="button" data-demo="ptk" class="btn-demo px-2.5 py-1.5 rounded-lg bg-white hover:bg-yellow-100 border border-blue-200 text-xs font-bold text-blue-900 transition">PTK</button>
        </div>
      </div>
    </div>
  </div>

  <script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
  <script>
    $(function () {
      $('#toggle-pass').on('click', function () {
        const $p = $('#password');
        $p.attr('type', $p.attr('type') === 'password' ? 'text' : 'password');
      });

      $('.btn-demo').on('click', function () {
        $('#username').val($(this).data('demo'));
        $('#password').val('admin123');
        $('#form-login').trigger('submit');
      });

      $('#form-login').on('submit', function (e) {
        e.preventDefault();
        const $btn = $('#btn-login');
        const $alert = $('#login-alert').addClass('hidden').text('');
        $btn.prop('disabled', true).addClass('opacity-75');

        Simptk.api('auth.php?action=login', {
          method: 'POST',
          data: $(this).serialize(),
          loaderText: 'Memverifikasi akun...',
          suppressErrorToast: true
        }).done(function (res) {
          if (res.success) {
            Simptk.toast(res.message, 'success');
            setTimeout(() => {
              window.location.href = Simptk.baseUrl + '/index.php?page=dashboard';
            }, 350);
          } else {
            $alert.removeClass('hidden').text(res.message || 'Login gagal.');
            $btn.prop('disabled', false).removeClass('opacity-75');
          }
        }).fail(function (xhr) {
          const msg = xhr.responseJSON?.message || 'Gagal menghubungi server.';
          $alert.removeClass('hidden').text(msg);
          $btn.prop('disabled', false).removeClass('opacity-75');
        });
      });
    });
  </script>
</body>
</html>
