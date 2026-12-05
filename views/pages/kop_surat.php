<?php
declare(strict_types=1);
$curYear = (int)date('Y');
?>

<div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-5 mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
  <div>
    <h2 class="text-base font-extrabold text-blue-950">Format Kop Surat Yayasan</h2>
    <p class="text-xs text-slate-500 mt-0.5">Unggah format Kop Surat per periode tahun (Tahun Awal – Tahun Akhir) untuk digunakan otomatis pada Penerbitan &amp; Perbaikan SK.</p>
  </div>
  <button type="button" id="btn-kop-add"
          class="px-4 py-2.5 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold text-xs sm:text-sm border-b-4 border-yellow-400 shadow-sm transition flex items-center gap-2 shrink-0">
    <svg class="w-4 h-4 text-yellow-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
    Tambah Format Kop
  </button>
</div>

<!-- Grid Daftar Kop Surat -->
<div id="kop-grid" class="grid grid-cols-1 md:grid-cols-2 gap-5">
  <div class="bg-white rounded-2xl border border-blue-100 p-6">
    <div class="skeleton-line w-1/2 mb-3"></div>
    <div class="skeleton-line w-full h-24"></div>
  </div>
</div>

<!-- Modal Tambah / Edit Kop Surat -->
<div id="modal-kop" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
  <div class="fixed inset-0 bg-blue-950/60 backdrop-blur-[2px] modal-kop-close"></div>
  <div class="relative bg-white rounded-2xl shadow-2xl max-w-lg w-full p-6 border-t-4 border-yellow-400 z-10 max-h-[92vh] overflow-y-auto">
    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
      <h3 id="modal-kop-title" class="text-base font-extrabold text-blue-950">Tambah Format Kop Surat</h3>
      <button type="button" class="modal-kop-close text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
    </div>

    <form id="form-kop" class="mt-4 space-y-4" enctype="multipart/form-data">
      <input type="hidden" name="id" id="kop-id" value="0">

      <div>
        <label for="kop-nama" class="block text-xs font-bold uppercase tracking-wider text-blue-950 mb-1.5">Nama / Judul Format Kop *</label>
        <input type="text" id="kop-nama" name="nama_kop" required placeholder="Contoh: Kop Resmi Yayasan Wachid Hasyim 2026-2027"
               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-700 focus:ring-4 focus:ring-blue-100 outline-none text-sm">
      </div>

      <div class="grid grid-cols-2 gap-4">
        <div>
          <label for="kop-tahun-awal" class="block text-xs font-bold uppercase tracking-wider text-blue-950 mb-1.5">Tahun Awal *</label>
          <input type="number" id="kop-tahun-awal" name="tahun_awal" required min="1990" max="2100" value="<?= $curYear ?>"
                 class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-700 focus:ring-4 focus:ring-blue-100 outline-none text-sm font-bold">
        </div>
        <div>
          <label for="kop-tahun-akhir" class="block text-xs font-bold uppercase tracking-wider text-blue-950 mb-1.5">Tahun Akhir *</label>
          <input type="number" id="kop-tahun-akhir" name="tahun_akhir" required min="1990" max="2100" value="<?= $curYear + 1 ?>"
                 class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-700 focus:ring-4 focus:ring-blue-100 outline-none text-sm font-bold">
        </div>
      </div>

      <div>
        <label for="kop-file" class="block text-xs font-bold uppercase tracking-wider text-blue-950 mb-1.5">
          Upload Format KOP (PNG / JPG / WEBP, maks. 2 MB) <span id="kop-file-req" class="text-red-500">*</span>
        </label>
        <input type="file" id="kop-file" name="file_kop" accept=".png,.jpg,.jpeg,.webp"
               class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-900 file:text-white hover:file:bg-blue-800 border border-slate-300 rounded-xl p-1.5">
        <div id="kop-preview-box" class="hidden mt-3 p-2.5 rounded-xl border border-dashed border-blue-200 bg-blue-50/40">
          <div class="text-[11px] font-bold text-blue-900 mb-1.5">Pratinjau Kop Surat:</div>
          <img id="kop-preview-img" src="" alt="Preview Kop" class="w-full max-h-36 object-contain rounded-lg bg-white border border-slate-200">
        </div>
      </div>

      <div>
        <label for="kop-ket" class="block text-xs font-bold uppercase tracking-wider text-blue-950 mb-1.5">Keterangan (Opsional)</label>
        <textarea id="kop-ket" name="keterangan" rows="2" placeholder="Catatan model surat / periode penggunaan..."
                  class="w-full px-3.5 py-2 rounded-xl border border-slate-300 focus:border-blue-700 focus:ring-4 focus:ring-blue-100 outline-none text-sm"></textarea>
      </div>

      <div class="flex items-center gap-2">
        <input type="checkbox" id="kop-active" name="is_active" value="1" checked class="w-4 h-4 accent-blue-900 rounded">
        <label for="kop-active" class="text-xs font-semibold text-slate-700">Aktif (tersedia saat generate SK)</label>
      </div>

      <div class="pt-3 flex items-center justify-end gap-2">
        <button type="button" class="modal-kop-close px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200">Batal</button>
        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold text-sm border-b-4 border-yellow-400">Simpan Kop</button>
      </div>
    </form>
  </div>
</div>

<?php
$pageScript = <<<'HTML'
<script>
$(function () {
  let kopList = [];

  function loadKop() {
    Simptk.api('kop_surat.php?action=list', { loaderText: 'Memuat Kop Surat...' }).done(function (res) {
      if (!res.success) return;
      kopList = res.data || [];
      const $grid = $('#kop-grid');

      if (!kopList.length) {
        $grid.html(`
          <div class="md:col-span-2 bg-white rounded-2xl border border-dashed border-blue-200 p-10 text-center">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-yellow-100 text-blue-900 flex items-center justify-center mb-3">
              <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <h3 class="text-sm font-extrabold text-blue-950">Belum Ada Format Kop Surat</h3>
            <p class="text-xs text-slate-500 mt-1">Klik tombol <strong>Tambah Format Kop</strong> untuk mengunggah kop surat periode tahun tertentu.</p>
          </div>
        `);
        return;
      }

      const html = kopList.map(k => `
        <div class="bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden flex flex-col">
          <div class="px-5 py-3.5 bg-blue-50/70 border-b border-blue-100 flex items-center justify-between gap-2">
            <div>
              <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-black bg-yellow-400 text-blue-950">
                Periode ${Simptk.esc(k.tahun_awal)} – ${Simptk.esc(k.tahun_akhir)}
              </span>
              <h3 class="mt-1 font-extrabold text-sm text-blue-950">${Simptk.esc(k.nama_kop)}</h3>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold ${Number(k.is_active) === 1 ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'}">
              ${Number(k.is_active) === 1 ? 'Aktif' : 'Nonaktif'}
            </span>
          </div>

          <div class="p-4 bg-slate-50/60 flex-1 flex items-center justify-center">
            <img src="${Simptk.esc(k.file_url)}" alt="${Simptk.esc(k.nama_kop)}"
                 class="w-full max-h-40 object-contain rounded-xl bg-white border border-slate-200 p-2 shadow-sm">
          </div>

          <div class="px-5 py-3 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
            <span class="text-slate-500 truncate">${Simptk.esc(k.keterangan || 'Siap digunakan untuk dokumen SK')}</span>
            <div class="flex items-center gap-1.5 shrink-0">
              <button type="button" class="btn-kop-edit px-3 py-1.5 rounded-lg bg-yellow-100 hover:bg-yellow-200 text-blue-950 font-bold" data-id="${k.id}">Edit</button>
              <button type="button" class="btn-kop-del px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 font-bold" data-id="${k.id}" data-nama="${Simptk.esc(k.nama_kop)}">Hapus</button>
            </div>
          </div>
        </div>
      `).join('');

      $grid.html(html);
    });
  }

  function openKopModal(item = null) {
    $('#form-kop')[0].reset();
    $('#kop-id').val(item ? item.id : 0);
    $('#modal-kop-title').text(item ? 'Edit Format Kop Surat' : 'Tambah Format Kop Surat');
    $('#kop-file-req').toggleClass('hidden', !!item);

    if (item) {
      $('#kop-nama').val(item.nama_kop);
      $('#kop-tahun-awal').val(item.tahun_awal);
      $('#kop-tahun-akhir').val(item.tahun_akhir);
      $('#kop-ket').val(item.keterangan || '');
      $('#kop-active').prop('checked', Number(item.is_active) === 1);
      $('#kop-preview-img').attr('src', item.file_url);
      $('#kop-preview-box').removeClass('hidden');
    } else {
      $('#kop-preview-box').addClass('hidden');
      $('#kop-preview-img').attr('src', '');
    }

    $('#modal-kop').removeClass('hidden').addClass('flex');
  }

  $('#btn-kop-add').on('click', () => openKopModal(null));
  $('.modal-kop-close').on('click', () => $('#modal-kop').addClass('hidden').removeClass('flex'));

  $('#kop-file').on('change', function (e) {
    const file = e.target.files[0];
    if (!file) return;
    if (file.size > 2 * 1024 * 1024) {
      Simptk.toast('Ukuran gambar melebihi 2 MB.', 'warning');
      $(this).val('');
      return;
    }
    const url = URL.createObjectURL(file);
    $('#kop-preview-img').attr('src', url);
    $('#kop-preview-box').removeClass('hidden');
  });

  $('#kop-grid').on('click', '.btn-kop-edit', function () {
    const id = Number($(this).data('id'));
    const item = kopList.find(x => Number(x.id) === id);
    if (item) openKopModal(item);
  });

  $('#form-kop').on('submit', function (e) {
    e.preventDefault();
    const fd = new FormData(this);
    if (!$('#kop-active').is(':checked')) {
      fd.set('is_active', '0');
    }

    Simptk.api('kop_surat.php?action=save', {
      method: 'POST',
      data: fd,
      loaderText: 'Mengunggah & menyimpan Kop Surat...'
    }).done(function (res) {
      if (res.success) {
        $('#modal-kop').addClass('hidden').removeClass('flex');
        Simptk.toast(res.message, 'success');
        loadKop();
      }
    });
  });

  $('#kop-grid').on('click', '.btn-kop-del', function () {
    const id = $(this).data('id');
    const nama = $(this).data('nama');
    Simptk.confirmDialog({
      title: 'Hapus Format Kop Surat?',
      message: 'Hapus format kop <strong>' + Simptk.esc(nama) + '</strong> beserta berkas gambarnya?',
      confirmText: 'Ya, Hapus',
      type: 'danger',
      onConfirm: function () {
        Simptk.api('kop_surat.php?action=delete', {
          method: 'POST',
          data: { id: id },
          loaderText: 'Menghapus Kop Surat...'
        }).done(function (res) {
          if (res.success) {
            Simptk.toast(res.message, 'success');
            loadKop();
          }
        });
      }
    });
  });

  loadKop();
});
</script>
HTML;
