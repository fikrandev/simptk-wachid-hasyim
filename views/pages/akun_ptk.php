<?php
declare(strict_types=1);
$sekolahList = db()->query("SELECT id, nama_sekolah FROM sekolah ORDER BY nama_sekolah ASC")->fetchAll();
?>

<!-- Ringkasan Statistik Akun -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
  <div class="bg-white rounded-2xl border border-blue-100 p-4 shadow-sm">
    <div class="text-xs font-bold uppercase text-slate-500">Total PTK</div>
    <div id="stat-akun-total" class="mt-1 text-2xl font-extrabold text-blue-950">0</div>
  </div>
  <div class="bg-white rounded-2xl border border-blue-100 p-4 shadow-sm">
    <div class="text-xs font-bold uppercase text-emerald-700">Sudah Punya Akun</div>
    <div id="stat-akun-sudah" class="mt-1 text-2xl font-extrabold text-emerald-700">0</div>
  </div>
  <div class="bg-white rounded-2xl border border-yellow-200 bg-yellow-50/40 p-4 shadow-sm">
    <div class="text-xs font-bold uppercase text-yellow-800">Belum Punya Akun</div>
    <div id="stat-akun-belum" class="mt-1 text-2xl font-extrabold text-blue-950">0</div>
  </div>
</div>

<!-- Toolbar & Table -->
<div class="bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
  <div class="p-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-2">
      <select id="akun-filter-sekolah" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-white min-w-[200px]">
        <option value="0">Semua Unit Sekolah</option>
        <?php foreach ($sekolahList as $s): ?>
          <option value="<?= (int)$s['id'] ?>"><?= e($s['nama_sekolah']) ?></option>
        <?php endforeach; ?>
      </select>
      <select id="akun-filter-status" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-white">
        <option value="">Semua Status Akun</option>
        <option value="belum">Belum Punya Akun</option>
        <option value="sudah">Sudah Punya Akun</option>
      </select>
      <input type="text" id="akun-search" placeholder="Cari Nama / NIK / Username..."
             class="px-3 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm w-52 outline-none focus:border-blue-700">
    </div>

    <button type="button" id="btn-gen-bulk"
            class="px-4 py-2 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold text-xs sm:text-sm border-b-4 border-yellow-400 shadow-sm transition">
      Generate Akun Massal
    </button>
  </div>

  <div class="overflow-x-auto">
    <table class="w-full text-left border-collapse text-xs sm:text-sm">
      <thead>
        <tr class="bg-blue-50/70 text-blue-950 text-[11px] font-extrabold uppercase tracking-wider border-b border-blue-100">
          <th class="py-3 px-4">#</th>
          <th class="py-3 px-4">Nama PTK &amp; Sekolah</th>
          <th class="py-3 px-4">NIK / NIY</th>
          <th class="py-3 px-4">Username &amp; Role</th>
          <th class="py-3 px-4">Status &amp; Login Terakhir</th>
          <th class="py-3 px-4 text-right">Aksi</th>
        </tr>
      </thead>
      <tbody id="akun-tbody" class="divide-y divide-slate-100">
        <tr><td colspan="6" class="p-8 text-center text-slate-400">Memuat data akun PTK...</td></tr>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Generate Akun Massal / Reset Password -->
<div id="modal-akun-pass" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
  <div class="fixed inset-0 bg-blue-950/60 backdrop-blur-[2px] modal-akun-close"></div>
  <div class="relative bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 border-t-4 border-yellow-400 z-10">
    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
      <h3 id="modal-akun-title" class="text-base font-extrabold text-blue-950">Generate Akun</h3>
      <button type="button" class="modal-akun-close text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form id="form-akun-pass" class="mt-4 space-y-4">
      <input type="hidden" id="akun-mode" value="">
      <input type="hidden" id="akun-target-id" value="0">
      <p id="modal-akun-desc" class="text-xs text-slate-600 bg-blue-50 border border-blue-100 p-3 rounded-xl"></p>
      <div>
        <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Password Awal / Baru (Min. 6 karakter)</label>
        <input type="text" id="akun-input-pass" required value="123456" minlength="6"
               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-mono font-bold text-sm">
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" class="modal-akun-close px-4 py-2 rounded-xl text-sm font-semibold bg-slate-100 text-slate-600">Batal</button>
        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold text-sm border-b-4 border-yellow-400">Proses</button>
      </div>
    </form>
  </div>
</div>

<?php
$pageScript = <<<'HTML'
<script>
$(function () {
  function loadAkun() {
    Simptk.api('akun_ptk.php', {
      data: {
        action: 'list',
        sekolah_id: $('#akun-filter-sekolah').val(),
        status_akun: $('#akun-filter-status').val(),
        q: $('#akun-search').val()
      },
      loaderText: 'Memuat data akun PTK...'
    }).done(res => {
      if (!res.success || !res.data) return;
      const items = res.data.items || [];
      const st = res.data.stats || { total: 0, sudah: 0, belum: 0 };
      $('#stat-akun-total').text(st.total);
      $('#stat-akun-sudah').text(st.sudah);
      $('#stat-akun-belum').text(st.belum);

      if (!items.length) {
        $('#akun-tbody').html('<tr><td colspan="6" class="p-8 text-center text-slate-400">Tidak ada data PTK ditemukan.</td></tr>');
        return;
      }

      $('#akun-tbody').html(items.map((r, i) => {
        const namaG = [r.gelar_depan, r.nama_ptk].filter(Boolean).join(' ') + (r.gelar_belakang ? ', ' + r.gelar_belakang : '');
        const hasAcc = !!r.user_id;
        const roleBadge = r.role === 'kepala_sekolah'
          ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-yellow-200 text-blue-950">Kepala Sekolah</span>'
          : '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-900">PTK</span>';

        const aksi = hasAcc ? `
          <button type="button" class="btn-reset-pass px-2.5 py-1.5 rounded-lg bg-yellow-100 hover:bg-yellow-200 text-blue-950 font-bold text-xs" data-uid="${r.user_id}" data-user="${Simptk.esc(r.username)}">Reset Pass</button>
          <button type="button" class="btn-toggle-role px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-900 font-bold text-xs" data-uid="${r.user_id}" data-next="${r.role === 'kepala_sekolah' ? 'ptk' : 'kepala_sekolah'}">Set ${r.role === 'kepala_sekolah' ? 'PTK' : 'Kepsek'}</button>
          <button type="button" class="btn-toggle-active px-2.5 py-1.5 rounded-lg ${Number(r.is_active) === 1 ? 'bg-red-50 text-red-700 hover:bg-red-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100'} font-bold text-xs" data-uid="${r.user_id}" data-next="${Number(r.is_active) === 1 ? 0 : 1}">${Number(r.is_active) === 1 ? 'Nonaktifkan' : 'Aktifkan'}</button>
        ` : `
          <button type="button" class="btn-gen-one px-3 py-1.5 rounded-lg bg-blue-900 hover:bg-blue-950 text-white font-bold text-xs" data-pid="${r.ptk_id}" data-nama="${Simptk.esc(namaG)}">Generate Akun</button>
        `;

        return `
          <tr class="hover:bg-blue-50/40 transition">
            <td class="py-3 px-4 text-slate-400 font-semibold">${i + 1}</td>
            <td class="py-3 px-4">
              <div class="font-extrabold text-blue-950">${Simptk.esc(namaG)}</div>
              <div class="text-[11px] text-slate-500">${Simptk.esc(r.nama_sekolah)}</div>
            </td>
            <td class="py-3 px-4 font-mono text-[11px]">
              <div>${Simptk.esc(r.nik)}</div>
              <div class="text-blue-800 font-bold">${Simptk.esc(r.niy || '-')}</div>
            </td>
            <td class="py-3 px-4">
              ${hasAcc ? `<div class="font-mono font-bold text-blue-950">@${Simptk.esc(r.username)}</div><div class="mt-0.5">${roleBadge}</div>` : '<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-500">Belum Dibuat</span>'}
            </td>
            <td class="py-3 px-4 text-xs">
              ${hasAcc ? `
                <div><span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${Number(r.is_active) === 1 ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700'}">${Number(r.is_active) === 1 ? 'Aktif' : 'Nonaktif'}</span></div>
                <div class="text-[11px] text-slate-400 mt-1">Login: ${Simptk.esc(r.last_login || 'Belum pernah')}</div>
              ` : '<span class="text-slate-400">-</span>'}
            </td>
            <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">${aksi}</td>
          </tr>
        `;
      }).join(''));
    });
  }

  let tSearch = null;
  $('#akun-filter-sekolah, #akun-filter-status').on('change', loadAkun);
  $('#akun-search').on('input', () => { clearTimeout(tSearch); tSearch = setTimeout(loadAkun, 250); });

  function openPassModal(mode, targetId, title, desc) {
    $('#akun-mode').val(mode);
    $('#akun-target-id').val(targetId);
    $('#modal-akun-title').text(title);
    $('#modal-akun-desc').html(desc);
    $('#akun-input-pass').val('123456');
    $('#modal-akun-pass').removeClass('hidden').addClass('flex');
  }
  $('.modal-akun-close').on('click', () => $('#modal-akun-pass').addClass('hidden').removeClass('flex'));

  $('#btn-gen-bulk').on('click', () => {
    const sekLabel = $('#akun-filter-sekolah option:selected').text();
    openPassModal('bulk', $('#akun-filter-sekolah').val(), 'Generate Akun Massal',
      'Sistem akan membuat akun untuk seluruh PTK aktif yang belum memiliki akun pada filter <strong>' + Simptk.esc(sekLabel) + '</strong>. Username otomatis diambil dari <strong>NIK</strong>.');
  });

  $('#akun-tbody').on('click', '.btn-gen-one', function () {
    openPassModal('one', $(this).data('pid'), 'Generate Akun PTK',
      'Buat akun login untuk <strong>' + Simptk.esc($(this).data('nama')) + '</strong> (Username otomatis dari NIK).');
  });

  $('#akun-tbody').on('click', '.btn-reset-pass', function () {
    openPassModal('reset', $(this).data('uid'), 'Reset Password Akun',
      'Reset password untuk akun <strong>@' + Simptk.esc($(this).data('user')) + '</strong> ke password baru di bawah ini.');
  });

  $('#form-akun-pass').on('submit', function (e) {
    e.preventDefault();
    const mode = $('#akun-mode').val();
    const targetId = $('#akun-target-id').val();
    const pass = $('#akun-input-pass').val();

    let action = 'generate_bulk', payload = { sekolah_id: targetId, default_password: pass };
    if (mode === 'one') { action = 'generate_one'; payload = { ptk_id: targetId, default_password: pass }; }
    if (mode === 'reset') { action = 'reset_password'; payload = { user_id: targetId, new_password: pass }; }

    Simptk.api('akun_ptk.php?action=' + action, { method: 'POST', data: payload, loaderText: 'Memproses akun...' })
      .done(res => {
        if (res.success) {
          $('#modal-akun-pass').addClass('hidden').removeClass('flex');
          Simptk.toast(res.message, 'success');
          loadAkun();
        }
      });
  });

  $('#akun-tbody').on('click', '.btn-toggle-role', function () {
    const uid = $(this).data('uid'), next = $(this).data('next');
    Simptk.api('akun_ptk.php?action=update_status', { method: 'POST', data: { user_id: uid, role: next } })
      .done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadAkun(); } });
  });

  $('#akun-tbody').on('click', '.btn-toggle-active', function () {
    const uid = $(this).data('uid'), next = $(this).data('next');
    Simptk.api('akun_ptk.php?action=update_status', { method: 'POST', data: { user_id: uid, is_active: next } })
      .done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadAkun(); } });
  });

  loadAkun();
});
</script>
HTML;
