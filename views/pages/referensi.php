<?php
declare(strict_types=1);

$tabs = [
    ['key' => 'pendidikan',         'label' => 'Pendidikan',         'extraLabel' => 'Urutan (Angka)', 'extraType' => 'number', 'extraHint' => 'Contoh: 1 s.d. 10'],
    ['key' => 'universitas',        'label' => 'Universitas',        'extraLabel' => null],
    ['key' => 'prodi',              'label' => 'Jurusan / Prodi',    'extraLabel' => null],
    ['key' => 'bidang_studi',       'label' => 'Bidang Studi',       'extraLabel' => null],
    ['key' => 'status_kepegawaian', 'label' => 'Status Pegawai',     'extraLabel' => 'Kode Singkat',   'extraType' => 'text',   'extraHint' => 'Contoh: GTT, GTY, PTT, PTY'],
    ['key' => 'tupoksi',            'label' => 'Tupoksi',            'extraLabel' => 'Kategori Guru?', 'extraType' => 'select', 'extraHint' => 'Menentukan usia pensiun (Guru 60 th / Non-Guru 58 th)'],
    ['key' => 'jabatan',            'label' => 'Jabatan',            'extraLabel' => null],
    ['key' => 'bank',               'label' => 'Nama Bank',          'extraLabel' => 'Kode Bank',      'extraType' => 'text',   'extraHint' => 'Contoh: 114 (Bank Jatim)'],
];
?>

<!-- Tab Bar 8 Master Referensi -->
<div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-3 mb-5">
  <div id="ref-tabs" class="flex flex-wrap gap-2">
    <?php foreach ($tabs as $idx => $t): ?>
      <button type="button"
              data-type="<?= e($t['key']) ?>"
              class="ref-tab px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center gap-2 <?= $idx === 0 ? 'bg-blue-900 text-white shadow-sm' : 'bg-blue-50/70 text-blue-900 hover:bg-yellow-100' ?>">
        <span><?= e($t['label']) ?></span>
        <span class="ref-count px-1.5 py-0.5 rounded-md text-[10px] font-extrabold <?= $idx === 0 ? 'bg-yellow-400 text-blue-950' : 'bg-white text-blue-900' ?>" data-count-for="<?= e($t['key']) ?>">0</span>
      </button>
    <?php endforeach; ?>
  </div>
</div>

<!-- Toolbar + Table Card -->
<div class="bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
  <div class="p-5 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-3">
    <div>
      <h2 id="ref-title" class="text-base font-extrabold text-blue-950">Master Pendidikan</h2>
      <p class="text-xs text-slate-500">Kelola data dropdown referensi atau impor sekaligus dari file Excel / CSV.</p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <div class="relative">
        <input type="text" id="ref-search" placeholder="Cari data..."
               class="pl-9 pr-3 py-2 rounded-xl border border-slate-300 focus:border-blue-700 focus:ring-2 focus:ring-blue-100 outline-none text-xs sm:text-sm w-44 sm:w-56">
        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
        </svg>
      </div>

      <button type="button" id="btn-ref-import"
              class="px-3.5 py-2 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-blue-950 font-bold text-xs sm:text-sm shadow-sm transition flex items-center gap-1.5">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
        Import Excel
      </button>

      <button type="button" id="btn-ref-add"
              class="px-3.5 py-2 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold text-xs sm:text-sm shadow-sm transition flex items-center gap-1.5">
        <svg class="w-4 h-4 text-yellow-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        Tambah Data
      </button>
    </div>
  </div>

  <!-- Table -->
  <div class="overflow-x-auto">
    <table class="w-full text-left border-collapse">
      <thead>
        <tr class="bg-blue-50/70 text-blue-950 text-xs font-extrabold uppercase tracking-wider border-b border-blue-100">
          <th class="py-3 px-5 w-14">#</th>
          <th class="py-3 px-5">Nama Referensi</th>
          <th id="th-extra" class="py-3 px-5 hidden">Info Tambahan</th>
          <th class="py-3 px-5 text-right w-36">Aksi</th>
        </tr>
      </thead>
      <tbody id="ref-tbody" class="divide-y divide-slate-100 text-sm">
        <tr><td colspan="4" class="p-6 text-center text-slate-400">Memuat data referensi...</td></tr>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Tambah / Edit Referensi -->
<div id="modal-ref" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
  <div class="fixed inset-0 bg-blue-950/60 backdrop-blur-[2px] modal-ref-close"></div>
  <div class="relative bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 border-t-4 border-yellow-400 z-10">
    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
      <h3 id="modal-ref-title" class="text-base font-extrabold text-blue-950">Tambah Referensi</h3>
      <button type="button" class="modal-ref-close text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
    </div>

    <form id="form-ref" class="mt-4 space-y-4">
      <input type="hidden" name="id" id="ref-id" value="0">
      <input type="hidden" name="type" id="ref-type" value="pendidikan">

      <div>
        <label for="ref-nama" class="block text-xs font-bold uppercase tracking-wider text-blue-950 mb-1.5">Nama Referensi *</label>
        <input type="text" id="ref-nama" name="nama" required placeholder="Masukkan nama referensi"
               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-700 focus:ring-4 focus:ring-blue-100 outline-none text-sm">
      </div>

      <div id="wrap-ref-extra" class="hidden">
        <label id="label-ref-extra" for="ref-extra" class="block text-xs font-bold uppercase tracking-wider text-blue-950 mb-1.5">Info Tambahan</label>
        <input type="text" id="ref-extra-input" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-700 focus:ring-4 focus:ring-blue-100 outline-none text-sm">
        <select id="ref-extra-select" class="hidden w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-700 focus:ring-4 focus:ring-blue-100 outline-none text-sm bg-white">
          <option value="1">Ya — Guru (Pensiun 60 Tahun)</option>
          <option value="0">Tidak — Non-Guru (Pensiun 58 Tahun)</option>
        </select>
        <p id="hint-ref-extra" class="text-[11px] text-slate-400 mt-1"></p>
      </div>

      <div class="pt-3 flex items-center justify-end gap-2">
        <button type="button" class="modal-ref-close px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200">Batal</button>
        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold text-sm border-b-4 border-yellow-400">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Import Excel / CSV Referensi -->
<div id="modal-import" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
  <div class="fixed inset-0 bg-blue-950/60 backdrop-blur-[2px] modal-import-close"></div>
  <div class="relative bg-white rounded-2xl shadow-2xl max-w-lg w-full p-6 border-t-4 border-yellow-400 z-10">
    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
      <h3 id="modal-import-title" class="text-base font-extrabold text-blue-950">Import Excel Referensi</h3>
      <button type="button" class="modal-import-close text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
    </div>

    <div class="mt-4 space-y-4">
      <div class="p-3.5 rounded-xl bg-blue-50 border border-blue-100 text-xs text-blue-950 flex items-center justify-between gap-3">
        <div>
          <div class="font-bold">Gunakan format kolom yang sesuai:</div>
          <div id="import-format-hint" class="text-blue-800/80 mt-0.5">Kolom A: Nama Referensi</div>
        </div>
        <button type="button" id="btn-download-tpl"
                class="shrink-0 px-3 py-1.5 rounded-lg bg-white hover:bg-yellow-100 border border-blue-200 font-bold text-blue-900 transition">
          Unduh Template .xlsx
        </button>
      </div>

      <div>
        <label class="block text-xs font-bold uppercase tracking-wider text-blue-950 mb-1.5">Pilih File Excel (.xlsx / .xls / .csv)</label>
        <input type="file" id="import-file" accept=".xlsx,.xls,.csv"
               class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-900 file:text-white hover:file:bg-blue-800 border border-slate-300 rounded-xl p-1.5">
      </div>

      <div id="import-preview-wrap" class="hidden">
        <div class="flex items-center justify-between text-xs font-bold text-blue-950 mb-1.5">
          <span>Pratinjau Data Siap Impor</span>
          <span id="import-preview-count" class="px-2 py-0.5 rounded-full bg-yellow-200 text-blue-950">0 baris</span>
        </div>
        <div class="max-h-44 overflow-y-auto border border-slate-200 rounded-xl">
          <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 border-b border-slate-200">
              <tr><th class="p-2">#</th><th class="p-2">Nama</th><th class="p-2" id="imp-th-extra">Info</th></tr>
            </thead>
            <tbody id="import-preview-body" class="divide-y divide-slate-100"></tbody>
          </table>
        </div>
      </div>

      <div class="pt-3 flex items-center justify-end gap-2">
        <button type="button" class="modal-import-close px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200">Batal</button>
        <button type="button" id="btn-do-import" disabled
                class="px-5 py-2 rounded-xl bg-blue-900 hover:bg-blue-950 disabled:opacity-50 text-white font-bold text-sm border-b-4 border-yellow-400">
          Mulai Import Data
        </button>
      </div>
    </div>
  </div>
</div>

<?php
$tabsJson = json_encode($tabs, JSON_UNESCAPED_UNICODE);
$pageScript = <<<HTML
<script>
$(function () {
  const TABS = {$tabsJson};
  const TAB_MAP = {};
  TABS.forEach(t => TAB_MAP[t.key] = t);

  let activeType = 'pendidikan';
  let currentItems = [];
  let parsedImportRows = [];
  let searchTimer = null;

  function loadCounts() {
    Simptk.api('referensi.php?action=counts', { silent: true }).done(function (res) {
      if (res.success && res.data) {
        Object.keys(res.data).forEach(k => {
          \$('[data-count-for="' + k + '"]').text(res.data[k]);
        });
      }
    });
  }

  function renderTable(items, extraKey) {
    const \$tb = \$('#ref-tbody');
    const cfg = TAB_MAP[activeType];

    if (cfg.extraLabel) {
      \$('#th-extra').removeClass('hidden').text(cfg.extraLabel);
    } else {
      \$('#th-extra').addClass('hidden');
    }

    if (!items.length) {
      \$tb.html('<tr><td colspan="4" class="p-8 text-center text-slate-400">Belum ada data referensi pada kategori ini.</td></tr>');
      return;
    }

    const html = items.map((item, idx) => {
      let extraCell = '';
      if (cfg.extraLabel) {
        let val = item[extraKey] ?? '-';
        if (extraKey === 'is_guru') {
          val = Number(val) === 1
            ? '<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-900">Guru (60 Thn)</span>'
            : '<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700">Non-Guru (58 Thn)</span>';
        } else {
          val = '<span class="font-semibold text-slate-700">' + Simptk.esc(val) + '</span>';
        }
        extraCell = '<td class="py-3 px-5">' + val + '</td>';
      }

      return \`
        <tr class="hover:bg-blue-50/40 transition">
          <td class="py-3 px-5 text-slate-400 font-semibold">\${idx + 1}</td>
          <td class="py-3 px-5 font-semibold text-blue-950">\${Simptk.esc(item.nama)}</td>
          \${extraCell}
          <td class="py-3 px-5 text-right whitespace-nowrap">
            <button type="button" class="btn-ref-edit px-2.5 py-1.5 rounded-lg bg-yellow-100 hover:bg-yellow-200 text-blue-950 font-bold text-xs mr-1 transition" data-id="\${item.id}">Edit</button>
            <button type="button" class="btn-ref-del px-2.5 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 font-bold text-xs transition" data-id="\${item.id}" data-nama="\${Simptk.esc(item.nama)}">Hapus</button>
          </td>
        </tr>
      \`;
    }).join('');
    \$tb.html(html);
  }

  function loadList() {
    const cfg = TAB_MAP[activeType];
    \$('#ref-title').text('Master ' + cfg.label);
    \$('#ref-tbody').html('<tr><td colspan="4" class="p-6"><div class="skeleton-line w-full mb-2"></div><div class="skeleton-line w-2/3"></div></td></tr>');

    Simptk.api('referensi.php', {
      data: { action: 'list', type: activeType, q: \$('#ref-search').val() },
      loaderText: 'Memuat ' + cfg.label + '...'
    }).done(function (res) {
      if (res.success && res.data) {
        currentItems = res.data.items || [];
        renderTable(currentItems, res.data.extra);
      }
    });
  }

  // Switch Tab
  \$('#ref-tabs').on('click', '.ref-tab', function () {
    activeType = \$(this).data('type');
    \$('.ref-tab').removeClass('bg-blue-900 text-white shadow-sm').addClass('bg-blue-50/70 text-blue-900 hover:bg-yellow-100');
    \$('.ref-tab .ref-count').removeClass('bg-yellow-400 text-blue-950').addClass('bg-white text-blue-900');

    \$(this).addClass('bg-blue-900 text-white shadow-sm').removeClass('bg-blue-50/70 text-blue-900 hover:bg-yellow-100');
    \$(this).find('.ref-count').addClass('bg-yellow-400 text-blue-950').removeClass('bg-white text-blue-900');

    \$('#ref-search').val('');
    loadList();
  });

  // Search debounce
  \$('#ref-search').on('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadList, 260);
  });

  // Buka Modal Tambah / Edit
  function openFormModal(item = null) {
    const cfg = TAB_MAP[activeType];
    \$('#modal-ref-title').text((item ? 'Edit ' : 'Tambah ') + cfg.label);
    \$('#ref-type').val(activeType);
    \$('#ref-id').val(item ? item.id : 0);
    \$('#ref-nama').val(item ? item.nama : '');

    if (cfg.extraLabel) {
      \$('#wrap-ref-extra').removeClass('hidden');
      \$('#label-ref-extra').text(cfg.extraLabel);
      \$('#hint-ref-extra').text(cfg.extraHint || '');
      if (cfg.extraType === 'select') {
        \$('#ref-extra-input').addClass('hidden').removeAttr('name');
        \$('#ref-extra-select').removeClass('hidden').attr('name', 'extra').val(item ? String(item.is_guru) : '1');
      } else {
        \$('#ref-extra-select').addClass('hidden').removeAttr('name');
        const extraVal = item ? (item.urutan ?? item.kode ?? item.kode_bank ?? '') : '';
        \$('#ref-extra-input').removeClass('hidden').attr({ name: 'extra', type: cfg.extraType || 'text' }).val(extraVal);
      }
    } else {
      \$('#wrap-ref-extra').addClass('hidden');
      \$('#ref-extra-input, #ref-extra-select').removeAttr('name');
    }

    \$('#modal-ref').removeClass('hidden').addClass('flex');
    setTimeout(() => \$('#ref-nama').trigger('focus'), 60);
  }

  \$('#btn-ref-add').on('click', () => openFormModal(null));
  \$('.modal-ref-close').on('click', () => \$('#modal-ref').addClass('hidden').removeClass('flex'));

  \$('#ref-tbody').on('click', '.btn-ref-edit', function () {
    const id = Number(\$(this).data('id'));
    const item = currentItems.find(x => Number(x.id) === id);
    if (item) openFormModal(item);
  });

  \$('#form-ref').on('submit', function (e) {
    e.preventDefault();
    Simptk.api('referensi.php?action=save', {
      method: 'POST',
      data: \$(this).serialize(),
      loaderText: 'Menyimpan referensi...'
    }).done(function (res) {
      if (res.success) {
        \$('#modal-ref').addClass('hidden').removeClass('flex');
        Simptk.toast(res.message, 'success');
        loadList();
        loadCounts();
      }
    });
  });

  // Hapus Referensi
  \$('#ref-tbody').on('click', '.btn-ref-del', function () {
    const id = \$(this).data('id');
    const nama = \$(this).data('nama');
    Simptk.confirmDialog({
      title: 'Hapus Data Referensi?',
      message: 'Anda yakin ingin menghapus <strong>' + Simptk.esc(nama) + '</strong>? Data yang sudah terhapus tidak dapat dikembalikan.',
      confirmText: 'Ya, Hapus',
      type: 'danger',
      onConfirm: function () {
        Simptk.api('referensi.php?action=delete', {
          method: 'POST',
          data: { type: activeType, id: id },
          loaderText: 'Menghapus data...'
        }).done(function (res) {
          if (res.success) {
            Simptk.toast(res.message, 'success');
            loadList();
            loadCounts();
          }
        });
      }
    });
  });

  // Modal Import Excel
  \$('#btn-ref-import').on('click', function () {
    const cfg = TAB_MAP[activeType];
    parsedImportRows = [];
    \$('#import-file').val('');
    \$('#import-preview-wrap').addClass('hidden');
    \$('#btn-do-import').prop('disabled', true);
    \$('#modal-import-title').text('Import Excel — ' + cfg.label);
    \$('#import-format-hint').text(cfg.extraLabel
      ? 'Kolom A: Nama Referensi | Kolom B: ' + cfg.extraLabel
      : 'Kolom A: Nama Referensi (baris pertama sebagai header)');
    \$('#modal-import').removeClass('hidden').addClass('flex');
  });

  \$('.modal-import-close').on('click', () => \$('#modal-import').addClass('hidden').removeClass('flex'));

  // Unduh Template .xlsx instan menggunakan SheetJS
  \$('#btn-download-tpl').on('click', function () {
    if (typeof XLSX === 'undefined') {
      Simptk.toast('Library Excel sedang dimuat, coba sesaat lagi.', 'warning');
      return;
    }
    const cfg = TAB_MAP[activeType];
    const header = cfg.extraLabel ? ['Nama', cfg.extraLabel] : ['Nama'];
    const sample = cfg.extraLabel
      ? (cfg.key === 'tupoksi' ? ['Contoh Guru Baru', '1'] : ['Contoh Data 1', 'KODE'])
      : ['Contoh Data 1'];
    const ws = XLSX.utils.aoa_to_sheet([header, sample]);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Referensi');
    XLSX.writeFile(wb, 'template_ref_' + activeType + '.xlsx');
  });

  // Parse File Excel / CSV di browser (hemat resource server!)
  \$('#import-file').on('change', function (e) {
    const file = e.target.files[0];
    if (!file) return;
    if (typeof XLSX === 'undefined') {
      Simptk.toast('Library Excel belum termuat. Periksa koneksi internet.', 'error');
      return;
    }

    const reader = new FileReader();
    reader.onload = function (evt) {
      try {
        const wb = XLSX.read(new Uint8Array(evt.target.result), { type: 'array' });
        const sheet = wb.Sheets[wb.SheetNames[0]];
        const matrix = XLSX.utils.sheet_to_json(sheet, { header: 1, defval: '' });

        parsedImportRows = [];
        for (let i = 1; i < matrix.length; i++) {
          const row = matrix[i];
          const nama = String(row[0] ?? '').trim();
          if (nama !== '') {
            parsedImportRows.push({ nama: nama, extra: String(row[1] ?? '').trim() });
          }
        }

        const cfg = TAB_MAP[activeType];
        \$('#imp-th-extra').toggleClass('hidden', !cfg.extraLabel).text(cfg.extraLabel || '');
        \$('#import-preview-count').text(parsedImportRows.length + ' baris');

        const previewHtml = parsedImportRows.slice(0, 50).map((r, i) => \`
          <tr>
            <td class="p-2 text-slate-400">\${i + 1}</td>
            <td class="p-2 font-semibold text-blue-950">\${Simptk.esc(r.nama)}</td>
            \${cfg.extraLabel ? '<td class="p-2 text-slate-600">' + Simptk.esc(r.extra) + '</td>' : ''}
          </tr>
        \`).join('');

        \$('#import-preview-body').html(previewHtml || '<tr><td colspan="3" class="p-3 text-center text-slate-400">Tidak ada baris valid (mulai dari baris ke-2).</td></tr>');
        \$('#import-preview-wrap').removeClass('hidden');
        \$('#btn-do-import').prop('disabled', parsedImportRows.length === 0);
      } catch (err) {
        Simptk.toast('Gagal membaca file Excel/CSV. Pastikan format file valid.', 'error');
      }
    };
    reader.readAsArrayBuffer(file);
  });

  \$('#btn-do-import').on('click', function () {
    if (!parsedImportRows.length) return;
    Simptk.api('referensi.php?action=import', {
      method: 'POST',
      data: { type: activeType, rows: JSON.stringify(parsedImportRows) },
      loaderText: 'Mengimpor ' + parsedImportRows.length + ' data...'
    }).done(function (res) {
      if (res.success) {
        \$('#modal-import').addClass('hidden').removeClass('flex');
        Simptk.toast(res.message, 'success');
        loadList();
        loadCounts();
      }
    });
  });

  loadCounts();
  loadList();
});
</script>
HTML;
