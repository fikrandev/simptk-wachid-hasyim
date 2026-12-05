<?php
declare(strict_types=1);

$user = Auth::user();
?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
  <!-- Kartu Identitas Akun -->
  <div class="lg:col-span-4">
    <div class="bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
      <div class="h-24 bg-gradient-to-r from-[#13296B] to-[#1D4ED8] relative">
        <div class="absolute -bottom-8 left-6 w-16 h-16 rounded-2xl bg-yellow-400 text-blue-950 font-black text-2xl flex items-center justify-center border-4 border-white shadow-md">
          <?= e(mb_strtoupper(mb_substr($user['nama_lengkap'] ?? 'U', 0, 1))) ?>
        </div>
      </div>
      <div class="pt-11 p-6">
        <h2 class="text-lg font-extrabold text-blue-950"><?= e($user['nama_lengkap']) ?></h2>
        <p class="text-xs font-semibold text-blue-700 mt-0.5">@<span id="profil-display-username"><?= e($user['username']) ?></span></p>

        <div class="mt-5 space-y-3 text-sm border-t border-slate-100 pt-4">
          <div class="flex justify-between">
            <span class="text-slate-500">Peran (Role)</span>
            <span class="font-bold text-blue-950"><?= e(Auth::roleLabel($user['role'])) ?></span>
          </div>
          <div class="flex justify-between">
            <span class="text-slate-500">Unit Sekolah</span>
            <span class="font-semibold text-slate-800 text-right"><?= e($user['nama_sekolah'] ?? 'Yayasan (Pusat)') ?></span>
          </div>
          <div class="flex justify-between">
            <span class="text-slate-500">Status Akun</span>
            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700">Aktif</span>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Form Ganti Username & Password (Sesuai Guideline Semua Role) -->
  <div class="lg:col-span-8">
    <div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-6">
      <div class="pb-4 border-b border-slate-100">
        <h3 class="text-base font-extrabold text-blue-950">Ganti Username &amp; Password</h3>
        <p class="text-xs text-slate-500 mt-0.5">Kosongkan kolom password baru apabila Anda hanya ingin mengubah username.</p>
      </div>

      <form id="form-credentials" class="mt-5 space-y-4">
        <?= Security::csrfField() ?>

        <div>
          <label for="cred-username" class="block text-xs font-bold uppercase tracking-wider text-blue-950 mb-1.5">Username Baru / Saat Ini</label>
          <input type="text" id="cred-username" name="username" required value="<?= e($user['username']) ?>"
                 class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:border-blue-700 focus:ring-4 focus:ring-blue-100 outline-none text-sm font-medium">
          <p class="text-[11px] text-slate-400 mt-1">3–60 karakter (huruf, angka, titik, garis bawah, atau strip).</p>
        </div>

        <div>
          <label for="cred-current-pass" class="block text-xs font-bold uppercase tracking-wider text-blue-950 mb-1.5">
            Password Saat Ini <span class="text-red-500">*</span>
          </label>
          <input type="password" id="cred-current-pass" name="current_password" required placeholder="Masukkan password saat ini untuk verifikasi"
                 class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:border-blue-700 focus:ring-4 focus:ring-blue-100 outline-none text-sm font-medium">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
          <div>
            <label for="cred-new-pass" class="block text-xs font-bold uppercase tracking-wider text-blue-950 mb-1.5">Password Baru (Opsional)</label>
            <input type="password" id="cred-new-pass" name="new_password" placeholder="Minimal 6 karakter"
                   class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:border-blue-700 focus:ring-4 focus:ring-blue-100 outline-none text-sm font-medium">
          </div>
          <div>
            <label for="cred-confirm-pass" class="block text-xs font-bold uppercase tracking-wider text-blue-950 mb-1.5">Konfirmasi Password Baru</label>
            <input type="password" id="cred-confirm-pass" name="confirm_password" placeholder="Ulangi password baru"
                   class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:border-blue-700 focus:ring-4 focus:ring-blue-100 outline-none text-sm font-medium">
          </div>
        </div>

        <div class="pt-3 flex items-center justify-end gap-3">
          <button type="reset" class="px-4 py-2.5 rounded-xl text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">
            Reset
          </button>
          <button type="submit" id="btn-save-cred"
                  class="px-5 py-2.5 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold text-sm border-b-4 border-yellow-400 shadow transition">
            Simpan Perubahan Akun
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$pageScript = <<<'HTML'
<script>
$(function () {
  $('#form-credentials').on('submit', function (e) {
    e.preventDefault();
    const newPass = $('#cred-new-pass').val();
    const cfmPass = $('#cred-confirm-pass').val();
    if (newPass && newPass !== cfmPass) {
      Simptk.toast('Konfirmasi password baru tidak cocok.', 'warning');
      return;
    }

    const $btn = $('#btn-save-cred').prop('disabled', true).addClass('opacity-75');
    Simptk.api('auth.php?action=update_credentials', {
      method: 'POST',
      data: $(this).serialize(),
      loaderText: 'Menyimpan perubahan akun...'
    }).done(function (res) {
      if (res.success) {
        Simptk.toast(res.message, 'success');
        if (res.data && res.data.username) {
          $('#profil-display-username').text(res.data.username);
        }
        $('#cred-current-pass, #cred-new-pass, #cred-confirm-pass').val('');
      }
    }).always(function () {
      $btn.prop('disabled', false).removeClass('opacity-75');
    });
  });
});
</script>
HTML;
