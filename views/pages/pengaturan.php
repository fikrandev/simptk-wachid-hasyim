<?php
declare(strict_types=1);

$cfg = Settings::all();
$logoUrl = Settings::logoUrl();
$faviconUrl = Settings::faviconUrl();
?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
  <!-- Kolom Kiri: Form Pengaturan Logo, Favicon & Identitas -->
  <div class="lg:col-span-7">
    <div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-6">
      <div class="pb-4 border-b border-slate-100">
        <h2 class="text-base font-extrabold text-blue-950">Pengaturan Aplikasi, Logo &amp; Favicon</h2>
        <p class="text-xs text-slate-500 mt-0.5">Ubah Logo Aplikasi (tampil di Sidebar, Login &amp; Preloader), Favicon tab browser, dan identitas Yayasan.</p>
      </div>

      <form id="form-pengaturan" class="mt-5 space-y-5" enctype="multipart/form-data">
        <?= Security::csrfField() ?>

        <!-- Upload Logo Aplikasi -->
        <div class="p-4 rounded-2xl bg-blue-50/60 border border-blue-100">
          <div class="flex items-start justify-between gap-3">
            <div>
              <label for="set-logo-file" class="block text-xs font-extrabold uppercase tracking-wider text-blue-950">Logo Aplikasi</label>
              <p class="text-[11px] text-slate-500 mt-0.5">Format PNG / JPG / WEBP (transparan PNG disarankan, maks. 2 MB).</p>
            </div>
            <?php if ($cfg['logo_path'] !== ''): ?>
              <button type="button" class="btn-reset-asset px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 font-bold text-[11px]" data-target="logo">Reset Bawaan</button>
            <?php endif; ?>
          </div>
          <div class="mt-3 flex flex-col sm:flex-row items-center gap-4">
            <div class="w-16 h-16 rounded-2xl bg-[#1E3A8A] border-2 border-yellow-400 p-2 flex items-center justify-center shrink-0 shadow">
              <img id="preview-logo-img" src="<?= e($logoUrl) ?>" alt="Logo" class="w-full h-full object-contain">
            </div>
            <input type="file" id="set-logo-file" name="logo_file" accept=".png,.jpg,.jpeg,.webp"
                   class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-900 file:text-white hover:file:bg-blue-800 bg-white border border-slate-300 rounded-xl p-1.5">
          </div>
        </div>

        <!-- Upload Favicon -->
        <div class="p-4 rounded-2xl bg-yellow-50/70 border border-yellow-200">
          <div class="flex items-start justify-between gap-3">
            <div>
              <label for="set-fav-file" class="block text-xs font-extrabold uppercase tracking-wider text-blue-950">Favicon (Ikon Tab Browser)</label>
              <p class="text-[11px] text-slate-600 mt-0.5">Format PNG / ICO / WEBP ukuran persegi (mis. 64×64 atau 128×128 px, maks. 1 MB).</p>
            </div>
            <?php if ($cfg['favicon_path'] !== ''): ?>
              <button type="button" class="btn-reset-asset px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 font-bold text-[11px]" data-target="favicon">Reset Bawaan</button>
            <?php endif; ?>
          </div>
          <div class="mt-3 flex flex-col sm:flex-row items-center gap-4">
            <div class="w-14 h-14 rounded-xl bg-white border border-yellow-300 p-2 flex items-center justify-center shrink-0 shadow-sm">
              <img id="preview-fav-img" src="<?= e($faviconUrl) ?>" alt="Favicon" class="w-8 h-8 object-contain">
            </div>
            <input type="file" id="set-fav-file" name="favicon_file" accept=".png,.ico,.webp,.jpg,.jpeg"
                   class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-yellow-400 file:text-blue-950 hover:file:bg-yellow-300 bg-white border border-slate-300 rounded-xl p-1.5">
          </div>
        </div>

        <!-- Identitas Aplikasi & Yayasan -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
          <div>
            <label for="set-app-name" class="block text-xs font-bold uppercase text-blue-950 mb-1">Nama Singkat Aplikasi *</label>
            <input type="text" id="set-app-name" name="app_name" required value="<?= e($cfg['app_name']) ?>"
                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-700 text-sm font-bold">
          </div>
          <div>
            <label for="set-app-sub" class="block text-xs font-bold uppercase text-blue-950 mb-1">Subjudul Sidebar</label>
            <input type="text" id="set-app-sub" name="app_subtitle" value="<?= e($cfg['app_subtitle']) ?>"
                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-700 text-sm">
          </div>
          <div class="sm:col-span-2">
            <label for="set-org-name" class="block text-xs font-bold uppercase text-blue-950 mb-1">Nama Lengkap Yayasan / Instansi *</label>
            <input type="text" id="set-org-name" name="org_name" required value="<?= e($cfg['org_name']) ?>"
                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-700 text-sm">
          </div>
          <div class="sm:col-span-2">
            <label for="set-org-addr" class="block text-xs font-bold uppercase text-blue-950 mb-1">Alamat Instansi (Default Header Cetak)</label>
            <textarea id="set-org-addr" name="org_address" rows="2"
                      class="w-full px-3.5 py-2 rounded-xl border border-slate-300 focus:border-blue-700 text-sm"><?= e($cfg['org_address']) ?></textarea>
          </div>
        </div>

        <div class="pt-3 flex justify-end">
          <button type="submit" id="btn-save-settings"
                  class="px-6 py-2.5 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold text-sm border-b-4 border-yellow-400 shadow transition">
            Simpan Pengaturan
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Kolom Kanan: Live Preview Branding -->
  <div class="lg:col-span-5 space-y-5">
    <!-- Preview Tab Browser (Favicon) -->
    <div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-5">
      <div class="text-xs font-extrabold uppercase tracking-wider text-blue-900 mb-3">Pratinjau Tab Browser (Favicon)</div>
      <div class="rounded-xl bg-slate-200 p-2 pb-0">
        <div class="inline-flex items-center gap-2 bg-white px-3.5 py-2 rounded-t-xl shadow-sm max-w-full">
          <img id="mock-tab-fav" src="<?= e($faviconUrl) ?>" alt="Tab Icon" class="w-4 h-4 object-contain shrink-0">
          <span id="mock-tab-title" class="text-xs font-semibold text-slate-700 truncate">Dashboard — <?= e($cfg['app_name']) ?> <?= e($cfg['org_name']) ?></span>
          <span class="text-slate-400 text-xs ml-2">&times;</span>
        </div>
      </div>
    </div>

    <!-- Preview Header Sidebar (Logo) -->
    <div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-5">
      <div class="text-xs font-extrabold uppercase tracking-wider text-blue-900 mb-3">Pratinjau Sidebar (Logo Aplikasi)</div>
      <div class="rounded-2xl bg-gradient-to-r from-[#13296B] to-[#1E3A8A] p-4 text-white flex items-center gap-3 shadow-md">
        <div class="w-11 h-11 rounded-xl bg-white/10 border border-yellow-400/50 p-1.5 flex items-center justify-center shrink-0">
          <img id="mock-side-logo" src="<?= e($logoUrl) ?>" alt="Sidebar Logo" class="w-full h-full object-contain">
        </div>
        <div class="leading-tight min-w-0">
          <div class="font-extrabold text-sm flex items-center gap-1.5">
            <span id="mock-side-name"><?= e($cfg['app_name']) ?></span>
            <span class="px-1.5 py-0.5 text-[9px] rounded bg-yellow-400 text-blue-950 font-black">YWH</span>
          </div>
          <div id="mock-side-sub" class="text-[11px] text-blue-200 truncate"><?= e($cfg['app_subtitle']) ?></div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
$pageScript = <<<'HTML'
<script>
$(function () {
  $('#set-logo-file').on('change', function (e) {
    const f = e.target.files[0];
    if (!f) return;
    if (f.size > 2 * 1024 * 1024) {
      Simptk.toast('Ukuran Logo maksimal 2 MB.', 'warning');
      $(this).val('');
      return;
    }
    const url = URL.createObjectURL(f);
    $('#preview-logo-img, #mock-side-logo').attr('src', url);
  });

  $('#set-fav-file').on('change', function (e) {
    const f = e.target.files[0];
    if (!f) return;
    if (f.size > 1 * 1024 * 1024) {
      Simptk.toast('Ukuran Favicon maksimal 1 MB.', 'warning');
      $(this).val('');
      return;
    }
    const url = URL.createObjectURL(f);
    $('#preview-fav-img, #mock-tab-fav').attr('src', url);
  });

  $('#set-app-name, #set-app-sub, #set-org-name').on('input', function () {
    const n = $('#set-app-name').val() || 'SIMPTK';
    const s = $('#set-app-sub').val() || '';
    const o = $('#set-org-name').val() || '';
    $('#mock-side-name').text(n);
    $('#mock-side-sub').text(s);
    $('#mock-tab-title').text('Dashboard — ' + n + ' ' + o);
  });

  $('#form-pengaturan').on('submit', function (e) {
    e.preventDefault();
    const $btn = $('#btn-save-settings').prop('disabled', true).addClass('opacity-75');
    Simptk.api('pengaturan.php?action=save', {
      method: 'POST',
      data: new FormData(this),
      loaderText: 'Menyimpan pengaturan aplikasi...'
    }).done(res => {
      if (res.success) {
        Simptk.toast(res.message, 'success');
        setTimeout(() => window.location.reload(), 650);
      }
    }).always(() => $btn.prop('disabled', false).removeClass('opacity-75'));
  });

  $('.btn-reset-asset').on('click', function () {
    const target = $(this).data('target');
    Simptk.confirmDialog({
      title: 'Reset ' + (target === 'logo' ? 'Logo Aplikasi' : 'Favicon') + '?',
      message: 'Kembalikan ke ikon bawaan sistem?',
      confirmText: 'Ya, Reset',
      type: 'warning',
      onConfirm: () => {
        Simptk.api('pengaturan.php?action=reset_asset', { method: 'POST', data: { target } })
          .done(res => {
            if (res.success) {
              Simptk.toast(res.message, 'success');
              setTimeout(() => window.location.reload(), 500);
            }
          });
      }
    });
  });
});
</script>
HTML;
