<?php
declare(strict_types=1);

$role = Auth::role();
$user = Auth::user();
?>

<?php if ($role === 'admin' || $role === 'kepala_sekolah'): ?>
<!-- Tab Navigasi Atas -->
<div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-3 mb-5 flex flex-wrap items-center justify-between gap-3">
  <div class="flex flex-wrap gap-2">
    <button type="button" data-tab="list" class="ptk-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-900 text-white shadow-sm transition">
      <?= $role === 'admin' ? 'Daftar Semua PTK' : 'Data PTK Sekolah (Sebagai Kepsek)' ?>
    </button>
    <?php if ($role === 'admin'): ?>
    <button type="button" data-tab="changes" class="ptk-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-50 text-blue-900 hover:bg-yellow-100 transition flex items-center gap-2">
      <span>Approval Perubahan Data PTK</span>
      <span id="ptk-pending-badge" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-yellow-400 text-blue-950">0</span>
    </button>
    <?php else: ?>
    <button type="button" data-tab="self" class="ptk-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-50 text-blue-900 hover:bg-yellow-100 transition">
      Data Pribadi Saya (Sebagai PTK)
    </button>
    <?php endif; ?>
  </div>

  <div class="flex flex-wrap gap-2">
    <button type="button" id="btn-ptk-export-xlsx"
            class="px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition">
      Export Excel
    </button>
    <button type="button" id="btn-ptk-print-rekap"
            class="px-3 py-2 rounded-xl bg-white hover:bg-blue-50 text-blue-900 border border-blue-200 font-bold text-xs shadow-sm transition">
      Cetak / PDF Rekap
    </button>
    <?php if ($role === 'admin'): ?>
    <button type="button" id="btn-ptk-import"
            class="px-3.5 py-2 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-blue-950 font-bold text-xs shadow-sm transition">
      Import Excel
    </button>
    <button type="button" id="btn-ptk-add"
            class="px-3.5 py-2 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold text-xs shadow-sm transition">
      + Tambah PTK
    </button>
    <?php endif; ?>
  </div>
</div>

<!-- Panel Tabel Daftar PTK (Admin & Kepsek) -->
<div id="panel-ptk-list" class="bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
  <div class="p-4 border-b border-slate-100 flex flex-wrap items-center gap-2.5 justify-between">
    <div class="flex flex-wrap items-center gap-2">
      <?php if ($role === 'admin'): ?>
      <select id="filter-ptk-sekolah" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-white min-w-[200px]">
        <option value="0">Semua Unit Sekolah</option>
      </select>
      <?php endif; ?>
      <select id="filter-ptk-status" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-white">
        <option value="">Semua Status PTK</option>
        <option value="Aktif">Aktif</option>
        <option value="Mengundurkan Diri">Mengundurkan Diri</option>
        <option value="Pensiun">Pensiun</option>
        <option value="Pengaktifan Kembali">Pengaktifan Kembali</option>
      </select>
    </div>
    <div class="relative">
      <input type="text" id="filter-ptk-search" placeholder="Cari NIK / NIY / Nama PTK..."
             class="pl-9 pr-3 py-2 rounded-xl border border-slate-300 focus:border-blue-700 text-xs sm:text-sm w-60 outline-none">
      <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
      </svg>
    </div>
  </div>

  <div class="overflow-x-auto">
    <table class="w-full text-left border-collapse text-xs sm:text-sm">
      <thead>
        <tr class="bg-blue-50/70 text-blue-950 text-[11px] font-extrabold uppercase tracking-wider border-b border-blue-100">
          <th class="py-3 px-3">#</th>
          <th class="py-3 px-3">PTK &amp; Unit Sekolah</th>
          <th class="py-3 px-3">NIK / Pegawai ID / NIY</th>
          <th class="py-3 px-3">Tupoksi &amp; Kepegawaian</th>
          <th class="py-3 px-3">TMT &amp; Masa Kerja</th>
          <th class="py-3 px-3">Pensiun &amp; Status</th>
          <th class="py-3 px-3 text-right">Aksi</th>
        </tr>
      </thead>
      <tbody id="ptk-tbody" class="divide-y divide-slate-100">
        <tr><td colspan="7" class="p-8 text-center text-slate-400">Memuat data PTK...</td></tr>
      </tbody>
    </table>
  </div>
</div>

<!-- Panel Approval Perubahan Data PTK (Admin Only) -->
<?php if ($role === 'admin'): ?>
<div id="panel-ptk-changes" class="hidden space-y-3">
  <div id="ptk-changes-container" class="space-y-3"></div>
</div>
<?php endif; ?>
<?php endif; ?>

<!-- ========================== PANEL DATA PRIBADI PTK (PTK & KEPSEK) ========================== -->
<?php if ($role === 'ptk' || $role === 'kepala_sekolah'): ?>
<div id="panel-ptk-self" class="<?= $role === 'kepala_sekolah' ? 'hidden' : '' ?> space-y-5">
  <div id="self-status-banner"></div>

  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
      <div>
        <h2 class="text-base font-extrabold text-blue-950">Biodata Personal PTK</h2>
        <p class="text-xs text-slate-500">Data kepegawaian (TMT, Tupoksi, Status, NIY) dikelola Admin Yayasan. Anda dapat melengkapi data pribadi berikut.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <a id="btn-self-print" href="<?= e(BASE_URL) ?>/print.php?type=ptk_personal" target="_blank"
           class="px-4 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-900 border border-blue-200 font-bold text-xs transition">
          Cetak Data Personal
        </a>
        <button type="button" id="btn-open-self-change"
                class="hidden px-4 py-2 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-blue-950 font-extrabold text-xs shadow transition">
          Ajukan Perubahan Data
        </button>
      </div>
    </div>

    <!-- Info Read-Only Kepegawaian (Auto NIY, Masa Kerja, Pensiun) -->
    <div id="self-readonly-cards" class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs"></div>

    <form id="form-ptk-self" class="mt-5 space-y-4" enctype="multipart/form-data">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">NIK *</label>
          <input type="text" name="nik" id="self-nik" required class="self-field w-full px-3 py-2 rounded-xl border border-slate-300 text-sm font-mono">
        </div>
        <div class="sm:col-span-2">
          <label class="block text-xs font-bold text-blue-950 mb-1">Nama PTK *</label>
          <input type="text" name="nama_ptk" id="self-nama" required class="self-field w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Tempat Lahir</label>
          <input type="text" name="tempat_lahir" id="self-tmp-lahir" class="self-field w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Tanggal Lahir</label>
          <input type="date" name="tanggal_lahir" id="self-tgl-lahir" class="self-field w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Pendidikan Terakhir</label>
          <select name="pendidikan_id" id="self-pendidikan" class="self-field w-full px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white"></select>
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Nama Sekolah / Universitas</label>
          <select name="universitas_id" id="self-universitas" class="self-field w-full px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white"></select>
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Jurusan / Prodi</label>
          <select name="prodi_id" id="self-prodi" class="self-field w-full px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white"></select>
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Nama Bank</label>
          <select name="bank_id" id="self-bank" class="self-field w-full px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white"></select>
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Nomor Rekening</label>
          <input type="text" name="no_rekening" id="self-norek" class="self-field w-full px-3 py-2 rounded-xl border border-slate-300 text-sm font-mono">
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Nomor HP Aktif</label>
          <input type="text" name="no_hp_aktif" id="self-hp-aktif" class="self-field w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Nomor HP WA</label>
          <input type="text" name="no_hp_wa" id="self-hp-wa" class="self-field w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div class="sm:col-span-2 lg:col-span-3 grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-bold text-blue-950 mb-1">Alamat Rumah Sesuai KK</label>
            <textarea name="alamat_kk" id="self-alamat-kk" rows="2" class="self-field w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></textarea>
          </div>
          <div>
            <label class="block text-xs font-bold text-blue-950 mb-1">Alamat Domisili (Jika ada)</label>
            <textarea name="alamat_domisili" id="self-alamat-dom" rows="2" class="self-field w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></textarea>
          </div>
        </div>
        <div class="sm:col-span-2 lg:col-span-3 flex flex-wrap items-center gap-4 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
          <img id="self-foto-preview" src="<?= e(BASE_URL) ?>/assets/img/favicon.svg" alt="Foto PTK" class="w-16 h-20 object-cover rounded-xl border border-blue-200 bg-white">
          <div class="flex-1 min-w-[200px]">
            <label class="block text-xs font-bold text-blue-950 mb-1">Ganti Foto (JPG/PNG/WEBP, maks. 2 MB)</label>
            <input type="file" name="foto" id="self-foto-input" accept=".jpg,.jpeg,.png,.webp" class="self-field w-full text-xs">
          </div>
        </div>
      </div>

      <div id="self-draft-buttons" class="pt-4 border-t border-slate-100 flex flex-wrap justify-end gap-2.5">
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold text-sm shadow">
          Simpan Draft (Save)
        </button>
        <button type="button" id="btn-self-submit-lock" class="px-5 py-2.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-blue-950 font-extrabold text-sm border-b-4 border-blue-900 shadow">
          Submit &amp; Kunci Data
        </button>
      </div>
    </form>
  </div>

  <!-- Riwayat Pengajuan Perubahan Data Pribadi -->
  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-6">
    <h3 class="text-base font-extrabold text-blue-950 mb-3">Riwayat Pengajuan Perubahan Data Anda</h3>
    <div id="self-changes-list" class="space-y-3 text-sm text-slate-500">Memuat riwayat...</div>
  </div>
</div>

<!-- Modal Ajukan Perubahan Data Pribadi PTK -->
<div id="modal-self-change" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
  <div class="fixed inset-0 bg-blue-950/60 backdrop-blur-[2px] modal-self-chg-close"></div>
  <div class="relative bg-white rounded-2xl shadow-2xl max-w-3xl w-full p-6 border-t-4 border-yellow-400 z-10 max-h-[92vh] overflow-y-auto">
    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
      <h3 class="text-base font-extrabold text-blue-950">Ajukan Perubahan Data PTK</h3>
      <button type="button" class="modal-self-chg-close text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form id="form-self-change" class="mt-4 space-y-3" enctype="multipart/form-data">
      <p class="text-xs bg-yellow-50 border border-yellow-200 text-blue-950 p-3 rounded-xl">Ubah kolom yang ingin diperbaiki (NIK, Nama, TTL, Pendidikan, Alamat, Rekening, HP/WA, atau Foto), lalu tuliskan alasan pengajuan perubahan untuk disetujui Admin.</p>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
        <div><label class="block text-xs font-bold text-blue-950 mb-1">NIK</label><input type="text" name="nik" id="sc-nik" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></div>
        <div class="sm:col-span-2"><label class="block text-xs font-bold text-blue-950 mb-1">Nama PTK</label><input type="text" name="nama_ptk" id="sc-nama" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></div>
        <div><label class="block text-xs font-bold text-blue-950 mb-1">Tempat Lahir</label><input type="text" name="tempat_lahir" id="sc-tmp" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></div>
        <div><label class="block text-xs font-bold text-blue-950 mb-1">Tanggal Lahir</label><input type="date" name="tanggal_lahir" id="sc-tgl" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></div>
        <div><label class="block text-xs font-bold text-blue-950 mb-1">Pendidikan</label><select name="pendidikan_id" id="sc-pend" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white"></select></div>
        <div><label class="block text-xs font-bold text-blue-950 mb-1">Universitas</label><select name="universitas_id" id="sc-univ" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white"></select></div>
        <div><label class="block text-xs font-bold text-blue-950 mb-1">Jurusan / Prodi</label><select name="prodi_id" id="sc-prodi" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white"></select></div>
        <div><label class="block text-xs font-bold text-blue-950 mb-1">Nama Bank</label><select name="bank_id" id="sc-bank" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white"></select></div>
        <div><label class="block text-xs font-bold text-blue-950 mb-1">No. Rekening</label><input type="text" name="no_rekening" id="sc-rek" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></div>
        <div><label class="block text-xs font-bold text-blue-950 mb-1">No. HP Aktif</label><input type="text" name="no_hp_aktif" id="sc-hpa" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></div>
        <div><label class="block text-xs font-bold text-blue-950 mb-1">No. HP WA</label><input type="text" name="no_hp_wa" id="sc-hpw" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></div>
        <div class="sm:col-span-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div><label class="block text-xs font-bold text-blue-950 mb-1">Alamat KK</label><textarea name="alamat_kk" id="sc-akk" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></textarea></div>
          <div><label class="block text-xs font-bold text-blue-950 mb-1">Alamat Domisili</label><textarea name="alamat_domisili" id="sc-adom" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></textarea></div>
        </div>
        <div class="sm:col-span-3"><label class="block text-xs font-bold text-blue-950 mb-1">Ganti Foto (Opsional, maks 2 MB)</label><input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs border border-slate-300 rounded-xl p-1.5"></div>
        <div class="sm:col-span-3"><label class="block text-xs font-bold uppercase text-red-700 mb-1">Alasan Perubahan *</label><textarea name="alasan" id="sc-alasan" required rows="2" placeholder="Tuliskan alasan perubahan data..." class="w-full px-3 py-2 rounded-xl border border-red-300 text-sm"></textarea></div>
      </div>
      <div class="pt-3 flex justify-end gap-2">
        <button type="button" class="modal-self-chg-close px-4 py-2 rounded-xl text-sm font-semibold bg-slate-100 text-slate-600">Batal</button>
        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-900 text-white font-bold text-sm border-b-4 border-yellow-400">Kirim Pengajuan</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- ========================== MODAL ADMIN TAMBAH/EDIT PTK ========================== -->
<?php if ($role === 'admin'): ?>
<div id="modal-ptk-admin" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
  <div class="fixed inset-0 bg-blue-950/60 backdrop-blur-[2px] modal-ptk-close"></div>
  <div class="relative bg-white rounded-2xl shadow-2xl max-w-4xl w-full p-6 border-t-4 border-yellow-400 z-10 max-h-[93vh] overflow-y-auto">
    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
      <h3 id="modal-ptk-title" class="text-base font-extrabold text-blue-950">Tambah Data PTK</h3>
      <button type="button" class="modal-ptk-close text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>

    <!-- Live Auto-Calculation Banner -->
    <div class="mt-3 p-3 rounded-xl bg-blue-50 border border-blue-200 grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
      <div><span class="text-slate-500 font-semibold">Masa Kerja (Auto):</span> <strong id="calc-mk" class="text-blue-950">0 Tahun 0 Bulan</strong></div>
      <div><span class="text-slate-500 font-semibold">NIY Otomatis:</span> <strong id="calc-niy" class="font-mono text-blue-900">-</strong></div>
      <div><span class="text-slate-500 font-semibold">Tgl Pensiun (Auto):</span> <strong id="calc-pens" class="text-blue-950">-</strong></div>
    </div>

    <form id="form-ptk-admin" class="mt-4 space-y-4" enctype="multipart/form-data">
      <input type="hidden" name="id" id="p-id" value="0">

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 text-sm">
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Unit Sekolah *</label>
          <select name="sekolah_id" id="p-sekolah" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select>
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">NIK *</label>
          <input type="text" name="nik" id="p-nik" required class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono">
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Pegawai ID (4 Digit Urut NIY)</label>
          <input type="text" name="pegawai_id" id="p-pegawai-id" maxlength="10" placeholder="Contoh: 0003" class="calc-trigger w-full px-3 py-2 rounded-xl border border-slate-300 font-mono">
        </div>

        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Gelar Depan</label>
          <input type="text" name="gelar_depan" id="p-gdepan" placeholder="Drs. / H." class="w-full px-3 py-2 rounded-xl border border-slate-300">
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Nama PTK *</label>
          <input type="text" name="nama_ptk" id="p-nama" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Gelar Belakang</label>
          <input type="text" name="gelar_belakang" id="p-gbelak" placeholder="S.Pd., M.Pd." class="w-full px-3 py-2 rounded-xl border border-slate-300">
        </div>

        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Tempat Lahir</label>
          <input type="text" name="tempat_lahir" id="p-tmplahir" class="w-full px-3 py-2 rounded-xl border border-slate-300">
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Tanggal Lahir</label>
          <input type="date" name="tanggal_lahir" id="p-tgllahir" class="calc-trigger w-full px-3 py-2 rounded-xl border border-slate-300">
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Status PTK</label>
          <select name="status_ptk" id="p-status" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white font-semibold">
            <option value="Aktif">Aktif</option>
            <option value="Mengundurkan Diri">Mengundurkan Diri</option>
            <option value="Pensiun">Pensiun</option>
            <option value="Pengaktifan Kembali">Pengaktifan Kembali</option>
          </select>
        </div>

        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Pendidikan Terakhir</label>
          <select name="pendidikan_id" id="p-pend" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select>
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Nama Sekolah / Universitas</label>
          <select name="universitas_id" id="p-univ" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select>
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Jurusan / Prodi</label>
          <select name="prodi_id" id="p-prodi" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select>
        </div>

        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Status Kepegawaian</label>
          <select name="status_kepegawaian_id" id="p-stpeg" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select>
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Tupoksi</label>
          <select name="tupoksi_id" id="p-tupoksi" class="calc-trigger w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select>
        </div>
        <div id="wrap-p-bidang">
          <label class="block text-xs font-bold text-blue-950 mb-1">Bidang Studi (Khusus Guru)</label>
          <select name="bidang_studi_id" id="p-bidang" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select>
        </div>

        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Tanggal Mulai Tugas (TMT)</label>
          <input type="date" name="tmt" id="p-tmt" class="calc-trigger w-full px-3 py-2 rounded-xl border border-slate-300">
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">TMT (GTY / PTY)</label>
          <input type="date" name="tmt_gty_pty" id="p-tmt-gty" class="w-full px-3 py-2 rounded-xl border border-slate-300">
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Nama Bank</label>
          <select name="bank_id" id="p-bank" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select>
        </div>

        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Nomor Rekening</label>
          <input type="text" name="no_rekening" id="p-norek" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono">
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">No. HP Aktif</label>
          <input type="text" name="no_hp_aktif" id="p-hpa" class="w-full px-3 py-2 rounded-xl border border-slate-300">
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">No. HP WA</label>
          <input type="text" name="no_hp_wa" id="p-hpw" class="w-full px-3 py-2 rounded-xl border border-slate-300">
        </div>

        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Email Akun Belajar</label>
          <input type="email" name="email_belajar" id="p-embel" class="w-full px-3 py-2 rounded-xl border border-slate-300">
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Email Pribadi</label>
          <input type="email" name="email_pribadi" id="p-empri" class="w-full px-3 py-2 rounded-xl border border-slate-300">
        </div>
        <div>
          <label class="block text-xs font-bold text-blue-950 mb-1">Upload Foto (maks 2 MB)</label>
          <input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp" class="w-full text-xs border border-slate-300 rounded-xl p-1.5">
        </div>

        <div class="sm:col-span-2 lg:col-span-3 grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div><label class="block text-xs font-bold text-blue-950 mb-1">Alamat Rumah Sesuai KK</label><textarea name="alamat_kk" id="p-akk" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-300"></textarea></div>
          <div><label class="block text-xs font-bold text-blue-950 mb-1">Alamat Domisili</label><textarea name="alamat_domisili" id="p-adom" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-300"></textarea></div>
        </div>
      </div>

      <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
        <button type="button" class="modal-ptk-close px-4 py-2 rounded-xl text-sm font-semibold bg-slate-100 text-slate-600">Batal</button>
        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold text-sm border-b-4 border-yellow-400">Simpan Data PTK</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Import Excel PTK -->
<div id="modal-ptk-import" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
  <div class="fixed inset-0 bg-blue-950/60 backdrop-blur-[2px] modal-ptk-imp-close"></div>
  <div class="relative bg-white rounded-2xl shadow-2xl max-w-xl w-full p-6 border-t-4 border-yellow-400 z-10">
    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
      <h3 class="text-base font-extrabold text-blue-950">Import Excel Data PTK</h3>
      <button type="button" class="modal-ptk-imp-close text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <div class="mt-4 space-y-4">
      <div class="p-3.5 rounded-xl bg-blue-50 border border-blue-100 text-xs flex items-center justify-between gap-2">
        <div>
          <div class="font-bold text-blue-950">NIY, Masa Kerja &amp; Tanggal Pensiun dihitung otomatis!</div>
          <div class="text-blue-800/80 mt-0.5">Gunakan NPSN atau Nama Sekolah yang sesuai. Format tanggal: YYYY-MM-DD.</div>
        </div>
        <button type="button" id="btn-ptk-tpl" class="shrink-0 px-3 py-1.5 rounded-lg bg-white hover:bg-yellow-100 border border-blue-200 font-bold text-blue-900">Unduh Template</button>
      </div>
      <input type="file" id="ptk-import-file" accept=".xlsx,.xls,.csv" class="block w-full text-xs border border-slate-300 rounded-xl p-2">
      <div id="ptk-import-info" class="hidden text-xs font-bold text-blue-900 bg-yellow-50 border border-yellow-200 p-3 rounded-xl"></div>
      <div class="flex justify-end gap-2">
        <button type="button" class="modal-ptk-imp-close px-4 py-2 rounded-xl text-sm font-semibold bg-slate-100 text-slate-600">Batal</button>
        <button type="button" id="btn-ptk-do-import" disabled class="px-5 py-2 rounded-xl bg-blue-900 disabled:opacity-50 text-white font-bold text-sm border-b-4 border-yellow-400">Mulai Import PTK</button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php
$roleJs = json_encode($role);
$pageScript = <<<HTML
<script>
$(function () {
  const ROLE = {$roleJs};
  let REFS = {};
  let ptkList = [];
  let myPtk = null;
  let importedPtkRows = [];

  function fillSelect(\$el, items, placeholder, labelKey = 'nama') {
    const opts = ['<option value="">' + placeholder + '</option>'];
    (items || []).forEach(it => {
      const extraAttr = it.is_guru !== undefined ? ' data-is-guru="' + it.is_guru + '"' : '';
      opts.push(\`<option value="\${it.id}"\${extraAttr}>\${Simptk.esc(it[labelKey])}</option>\`);
    });
    \$el.html(opts.join(''));
  }

  function loadReferences(cb) {
    Simptk.api('ptk.php?action=references', { silent: true }).done(res => {
      REFS = res.data || {};
      if (ROLE === 'admin') {
        fillSelect(\$('#filter-ptk-sekolah'), REFS.sekolah, 'Semua Unit Sekolah', 'nama_sekolah');
        \$('#filter-ptk-sekolah option:first').val('0');
        fillSelect(\$('#p-sekolah'), REFS.sekolah, '-- Pilih Unit Sekolah --', 'nama_sekolah');
        fillSelect(\$('#p-pend'), REFS.pendidikan, '-- Pendidikan --');
        fillSelect(\$('#p-univ'), REFS.universitas, '-- Universitas --');
        fillSelect(\$('#p-prodi'), REFS.prodi, '-- Prodi --');
        fillSelect(\$('#p-stpeg'), REFS.status_kepegawaian, '-- Status Kepegawaian --');
        fillSelect(\$('#p-tupoksi'), REFS.tupoksi, '-- Pilih Tupoksi --');
        fillSelect(\$('#p-bidang'), REFS.bidang_studi, '-- Bidang Studi --');
        fillSelect(\$('#p-bank'), REFS.bank, '-- Pilih Bank --');
      }
      if (ROLE === 'ptk' || ROLE === 'kepala_sekolah') {
        fillSelect(\$('#self-pendidikan, #sc-pend'), REFS.pendidikan, '-- Pendidikan --');
        fillSelect(\$('#self-universitas, #sc-univ'), REFS.universitas, '-- Universitas --');
        fillSelect(\$('#self-prodi, #sc-prodi'), REFS.prodi, '-- Prodi --');
        fillSelect(\$('#self-bank, #sc-bank'), REFS.bank, '-- Pilih Bank --');
      }
      if (typeof cb === 'function') cb();
    });
  }

  // Live Preview Kalkulasi Masa Kerja, NIY & Tanggal Pensiun (Admin Form)
  function recalcPreview() {
    const tglLahir = \$('#p-tgllahir').val();
    const tmt = \$('#p-tmt').val();
    const pegId = \$('#p-pegawai-id').val().replace(/\D/g, '');
    const isGuru = Number(\$('#p-tupoksi option:selected').data('is-guru') || 0) === 1;

    \$('#wrap-p-bidang').toggleClass('opacity-40 pointer-events-none', !isGuru);
    if (!isGuru) \$('#p-bidang').val('');

    let mkYears = 0, mkMonths = 0;
    if (tmt) {
      const s = new Date(tmt + 'T00:00:00');
      const now = new Date();
      if (now >= s) {
        mkYears = now.getFullYear() - s.getFullYear();
        mkMonths = now.getMonth() - s.getMonth();
        if (now.getDate() < s.getDate()) mkMonths--;
        if (mkMonths < 0) { mkYears--; mkMonths += 12; }
      }
    }
    \$('#calc-mk').text(mkYears + ' Tahun ' + mkMonths + ' Bulan');

    if (tglLahir && tmt && pegId && mkYears >= 1) {
      const [ly, lm, ld] = tglLahir.split('-');
      const [ty, tm] = tmt.split('-');
      const urut = pegId.padStart(4, '0').slice(-4);
      \$('#calc-niy').text(ly + lm + ld + ty + tm + urut);
    } else {
      \$('#calc-niy').text(mkYears < 1 ? 'Belum 1 Tahun (Kosong)' : 'Lengkapi Tgl Lahir, TMT & Pegawai ID');
    }

    if (tglLahir) {
      const [ly, lm, ld] = tglLahir.split('-');
      const pensYear = Number(ly) + (isGuru ? 60 : 58);
      \$('#calc-pens').text(pensYear + '-' + lm + '-' + ld + (isGuru ? ' (60 Thn)' : ' (58 Thn)'));
    } else {
      \$('#calc-pens').text('-');
    }
  }

  // Render List PTK (Admin & Kepsek)
  function loadPtkList() {
    Simptk.api('ptk.php', {
      data: {
        action: 'list',
        sekolah_id: \$('#filter-ptk-sekolah').val() || 0,
        status_ptk: \$('#filter-ptk-status').val() || '',
        q: \$('#filter-ptk-search').val() || ''
      },
      loaderText: 'Memuat Data PTK...'
    }).done(res => {
      ptkList = res.data || [];
      const \$tb = \$('#ptk-tbody');
      if (!ptkList.length) {
        \$tb.html('<tr><td colspan="7" class="p-8 text-center text-slate-400">Tidak ada data PTK ditemukan.</td></tr>');
        return;
      }

      \$tb.html(ptkList.map((p, i) => {
        const stColor = p.status_ptk === 'Aktif'
          ? 'bg-emerald-100 text-emerald-800'
          : (p.status_ptk === 'Pengaktifan Kembali' ? 'bg-blue-100 text-blue-900' : 'bg-slate-200 text-slate-700');

        const adminBtns = ROLE === 'admin' ? \`
          <button type="button" class="btn-ptk-edit px-2 py-1 rounded-lg bg-yellow-100 hover:bg-yellow-200 text-blue-950 font-bold text-[11px]" data-id="\${p.id}">Edit</button>
          \${Number(p.is_submitted) === 1 ? \`<button type="button" class="btn-ptk-unlock px-2 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-800 font-bold text-[11px]" data-id="\${p.id}">Buka Kunci</button>\` : ''}
          <button type="button" class="btn-ptk-del px-2 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 font-bold text-[11px]" data-id="\${p.id}" data-nama="\${Simptk.esc(p.nama_ptk)}">Hapus</button>
        \` : '';

        return \`
          <tr class="hover:bg-blue-50/40 transition">
            <td class="py-3 px-3 text-slate-400 font-semibold">\${i + 1}</td>
            <td class="py-3 px-3">
              <div class="flex items-center gap-2.5">
                <img src="\${Simptk.esc(p.foto_url || (Simptk.baseUrl + '/assets/img/favicon.svg'))}" class="w-9 h-9 rounded-xl object-cover border border-blue-100 bg-white shrink-0">
                <div class="min-w-0">
                  <div class="font-extrabold text-blue-950 truncate">\${Simptk.esc(p.nama_gelar)}</div>
                  <div class="text-[11px] text-slate-500 truncate">\${Simptk.esc(p.nama_sekolah)}</div>
                </div>
              </div>
            </td>
            <td class="py-3 px-3 font-mono text-[11px]">
              <div class="text-slate-700">NIK: \${Simptk.esc(p.nik)}</div>
              <div class="text-slate-500">ID: \${Simptk.esc(p.pegawai_id || '-')}</div>
              <div class="font-bold text-blue-900">NIY: \${Simptk.esc(p.niy || 'Belum 1 Thn')}</div>
            </td>
            <td class="py-3 px-3 text-xs">
              <div class="font-bold text-blue-950">\${Simptk.esc(p.tupoksi_nama || '-')}</div>
              <div class="text-[11px] text-slate-500">\${Simptk.esc(p.status_kepegawaian_kode || p.status_kepegawaian_nama || '-')}\${p.bidang_studi_nama ? ' • ' + Simptk.esc(p.bidang_studi_nama) : ''}</div>
            </td>
            <td class="py-3 px-3 text-xs">
              <div>TMT: \${Simptk.esc(p.tmt || '-')}</div>
              <div class="font-bold text-blue-800">\${Simptk.esc(p.masa_kerja_label)}</div>
            </td>
            <td class="py-3 px-3 text-xs">
              <div class="text-slate-600 mb-1">Pens: \${Simptk.esc(p.tanggal_pensiun || '-')}</div>
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold \${stColor}">\${Simptk.esc(p.status_ptk)}</span>
            </td>
            <td class="py-3 px-3 text-right whitespace-nowrap space-x-1">
              <a href="\${Simptk.baseUrl}/print.php?type=ptk_personal&id=\${p.id}" target="_blank"
                 class="inline-block px-2 py-1 rounded-lg bg-blue-900 hover:bg-blue-950 text-white font-bold text-[11px]">Cetak</a>
              \${adminBtns}
            </td>
          </tr>
        \`;
      }).join(''));
    });
  }

  // Render Perubahan Data PTK Card
  const PTK_LABEL = {
    nik: 'NIK', nama_ptk: 'Nama PTK', tempat_lahir: 'Tempat Lahir', tanggal_lahir: 'Tanggal Lahir',
    pendidikan_id: 'Pendidikan ID', universitas_id: 'Universitas ID', prodi_id: 'Prodi ID',
    alamat_kk: 'Alamat KK', alamat_domisili: 'Alamat Domisili', bank_id: 'Bank ID',
    no_rekening: 'No. Rekening', no_hp_aktif: 'No. HP Aktif', no_hp_wa: 'No. HP WA', foto: 'Foto Profil'
  };

  function renderPtkChangeCard(c, isAdmin) {
    const badge = c.status === 'pending'
      ? '<span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-yellow-200 text-blue-950">MENUNGGU</span>'
      : (c.status === 'disetujui'
          ? '<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">DISETUJUI</span>'
          : '<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-700">DITOLAK</span>');

    const diffs = Object.keys(c.data_usulan || {}).map(k => \`
      <div class="grid grid-cols-12 gap-2 py-1.5 border-b border-slate-100 text-xs">
        <div class="col-span-4 font-bold text-blue-950">\${Simptk.esc(PTK_LABEL[k] || k)}</div>
        <div class="col-span-4 text-slate-500 line-through">\${Simptk.esc(c.data_sebelum[k] ?? '-')}</div>
        <div class="col-span-4 font-bold text-emerald-700">\${Simptk.esc(c.data_usulan[k] ?? '-')}</div>
      </div>
    \`).join('');

    const actions = (isAdmin && c.status === 'pending') ? \`
      <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
        <input type="text" class="ptk-chg-note flex-1 min-w-[200px] px-3 py-1.5 rounded-xl border border-slate-300 text-xs" placeholder="Catatan admin (opsional)...">
        <button type="button" class="btn-ptk-chg-act px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs" data-id="\${c.id}" data-dec="disetujui">Setujui &amp; Terapkan</button>
        <button type="button" class="btn-ptk-chg-act px-3.5 py-1.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold text-xs" data-id="\${c.id}" data-dec="ditolak">Tolak</button>
      </div>
    \` : (c.catatan_admin ? \`<div class="mt-2 text-xs text-slate-600 bg-slate-50 p-2 rounded-lg"><strong>Catatan Admin:</strong> \${Simptk.esc(c.catatan_admin)}</div>\` : '');

    return \`
      <div class="bg-white rounded-2xl border border-blue-100 p-4 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <div class="font-extrabold text-sm text-blue-950">\${Simptk.esc(c.nama_ptk)} <span class="text-xs font-normal text-slate-500">(\${Simptk.esc(c.nama_sekolah)})</span></div>
            <div class="text-[11px] text-slate-500">NIK: \${Simptk.esc(c.nik)} • \${Simptk.esc(c.created_at)}</div>
          </div>
          \${badge}
        </div>
        <div class="mt-2 p-2.5 rounded-xl bg-yellow-50 border border-yellow-200 text-xs text-blue-950"><strong>Alasan:</strong> \${Simptk.esc(c.alasan || '-')}</div>
        <div class="mt-2">\${diffs}</div>
        \${actions}
      </div>
    \`;
  }

  function loadPtkChanges() {
    Simptk.api('ptk.php?action=changes_list', { silent: true }).done(res => {
      const items = res.data || [];
      if (ROLE === 'admin') {
        \$('#ptk-pending-badge').text(items.filter(x => x.status === 'pending').length);
        \$('#ptk-changes-container').html(items.length
          ? items.map(c => renderPtkChangeCard(c, true)).join('')
          : '<div class="bg-white rounded-2xl border border-blue-100 p-8 text-center text-sm text-slate-400">Belum ada pengajuan perubahan data PTK.</div>');
      } else {
        \$('#self-changes-list').html(items.length
          ? items.map(c => renderPtkChangeCard(c, false)).join('')
          : '<div class="text-xs text-slate-400">Belum ada pengajuan perubahan data pribadi.</div>');
      }
    });
  }

  // Load Data Pribadi PTK (PTK & Kepsek Sebagai PTK)
  function loadSelfPtk() {
    Simptk.api('ptk.php?action=detail', { loaderText: 'Memuat data pribadi Anda...' }).done(res => {
      const p = res.data;
      if (!p) return;
      myPtk = p;

      \$('#btn-self-print').attr('href', Simptk.baseUrl + '/print.php?type=ptk_personal&id=' + p.id);
      \$('#self-readonly-cards').html(\`
        <div class="p-3 rounded-xl bg-blue-50 border border-blue-100"><div class="text-[10px] font-bold uppercase text-blue-800">NIY Otomatis</div><div class="mt-0.5 font-mono font-extrabold text-blue-950">\${Simptk.esc(p.niy || 'Belum 1 Tahun')}</div></div>
        <div class="p-3 rounded-xl bg-yellow-50 border border-yellow-200"><div class="text-[10px] font-bold uppercase text-yellow-800">Masa Kerja (TMT \${Simptk.esc(p.tmt || '-')})</div><div class="mt-0.5 font-extrabold text-blue-950">\${Simptk.esc(p.masa_kerja_label)}</div></div>
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200"><div class="text-[10px] font-bold uppercase text-slate-500">Tupoksi &amp; Kepegawaian</div><div class="mt-0.5 font-bold text-slate-800">\${Simptk.esc(p.tupoksi_nama || '-')} (\${Simptk.esc(p.status_kepegawaian_nama || '-')})</div></div>
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200"><div class="text-[10px] font-bold uppercase text-slate-500">Estimasi Pensiun &amp; Status</div><div class="mt-0.5 font-bold text-slate-800">\${Simptk.esc(p.tanggal_pensiun || '-')} • \${Simptk.esc(p.status_ptk)}</div></div>
      \`);

      \$('#self-nik').val(p.nik || '');
      \$('#self-nama').val(p.nama_ptk || '');
      \$('#self-tmp-lahir').val(p.tempat_lahir || '');
      \$('#self-tgl-lahir').val(p.tanggal_lahir || '');
      \$('#self-pendidikan').val(p.pendidikan_id || '');
      \$('#self-universitas').val(p.universitas_id || '');
      \$('#self-prodi').val(p.prodi_id || '');
      \$('#self-bank').val(p.bank_id || '');
      \$('#self-norek').val(p.no_rekening || '');
      \$('#self-hp-aktif').val(p.no_hp_aktif || '');
      \$('#self-hp-wa').val(p.no_hp_wa || '');
      \$('#self-alamat-kk').val(p.alamat_kk || '');
      \$('#self-alamat-dom').val(p.alamat_domisili || '');
      \$('#self-foto-preview').attr('src', p.foto_url || (Simptk.baseUrl + '/assets/img/favicon.svg'));

      const locked = Number(p.is_submitted) === 1;
      \$('.self-field').prop('disabled', locked).toggleClass('bg-slate-100 cursor-not-allowed', locked);
      \$('#self-draft-buttons').toggleClass('hidden', locked);
      \$('#btn-open-self-change').toggleClass('hidden', !locked);

      if (locked) {
        \$('#self-status-banner').html(\`
          <div class="p-4 rounded-2xl bg-blue-900 text-white border-l-4 border-yellow-400 text-xs sm:text-sm">
            <strong class="text-yellow-300">Data Pribadi Sudah Di-Submit &amp; Terkunci.</strong> Untuk mengganti data, silakan klik tombol <strong>Ajukan Perubahan Data</strong> di kanan atas agar diverifikasi Admin Yayasan.
          </div>
        \`);
      } else {
        \$('#self-status-banner').html(\`
          <div class="p-4 rounded-2xl bg-yellow-50 border border-yellow-300 text-blue-950 text-xs sm:text-sm">
            <strong>Status: Draft (Belum Submit).</strong> Lengkapi data pribadi Anda yang masih kosong, klik <strong>Simpan Draft</strong>, lalu tekan <strong>Submit &amp; Kunci Data</strong> jika seluruh data sudah benar.
          </div>
        \`);
      }
    });
  }

  // Event Handlers Tab & Export/Print
  \$('.ptk-tab').on('click', function () {
    const tab = \$(this).data('tab');
    \$('.ptk-tab').removeClass('bg-blue-900 text-white shadow-sm').addClass('bg-blue-50 text-blue-900 hover:bg-yellow-100');
    \$(this).addClass('bg-blue-900 text-white shadow-sm').removeClass('bg-blue-50 text-blue-900 hover:bg-yellow-100');
    \$('#panel-ptk-list').toggleClass('hidden', tab !== 'list');
    \$('#panel-ptk-changes').toggleClass('hidden', tab !== 'changes');
    \$('#panel-ptk-self').toggleClass('hidden', tab !== 'self');
    if (tab === 'changes') loadPtkChanges();
    if (tab === 'self') { loadSelfPtk(); loadPtkChanges(); }
  });

  \$('#btn-ptk-export-xlsx').on('click', function () {
    if (!ptkList.length) { Simptk.toast('Tidak ada data untuk diekspor.', 'warning'); return; }
    const rows = ptkList.map((p, i) => ({
      No: i + 1, Sekolah: p.nama_sekolah, NIK: p.nik, 'Pegawai ID': p.pegawai_id || '',
      NIY: p.niy || '', 'Nama Lengkap': p.nama_gelar, 'Tempat Lahir': p.tempat_lahir || '',
      'Tanggal Lahir': p.tanggal_lahir || '', Pendidikan: p.pendidikan_nama || '',
      Universitas: p.universitas_nama || '', Prodi: p.prodi_nama || '',
      'Status Kepegawaian': p.status_kepegawaian_nama || '', Tupoksi: p.tupoksi_nama || '',
      'Bidang Studi': p.bidang_studi_nama || '', TMT: p.tmt || '', 'Masa Kerja': p.masa_kerja_label,
      'Tanggal Pensiun': p.tanggal_pensiun || '', Bank: p.bank_nama || '', 'No Rekening': p.no_rekening || '',
      'HP Aktif': p.no_hp_aktif || '', 'HP WA': p.no_hp_wa || '', Status: p.status_ptk
    }));
    const ws = XLSX.utils.json_to_sheet(rows);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Rekap PTK');
    XLSX.writeFile(wb, 'rekapitulasi_ptk_ywh.xlsx');
  });

  \$('#btn-ptk-print-rekap').on('click', function () {
    const sid = \$('#filter-ptk-sekolah').val() || 0;
    const st  = \$('#filter-ptk-status').val() || '';
    window.open(Simptk.baseUrl + '/print.php?type=ptk_rekap&sekolah_id=' + encodeURIComponent(sid) + '&status_ptk=' + encodeURIComponent(st), '_blank');
  });

  // Filter events
  let tPtkSearch = null;
  \$('#filter-ptk-sekolah, #filter-ptk-status').on('change', loadPtkList);
  \$('#filter-ptk-search').on('input', () => { clearTimeout(tPtkSearch); tPtkSearch = setTimeout(loadPtkList, 250); });

  // Admin CRUD + Import + Approval
  if (ROLE === 'admin') {
    \$('.calc-trigger').on('change input', recalcPreview);

    function openPtkModal(item = null) {
      \$('#form-ptk-admin')[0].reset();
      \$('#p-id').val(item ? item.id : 0);
      \$('#modal-ptk-title').text(item ? 'Edit Data PTK' : 'Tambah Data PTK Baru');
      if (item) {
        \$('#p-sekolah').val(item.sekolah_id || '');
        \$('#p-nik').val(item.nik || '');
        \$('#p-pegawai-id').val(item.pegawai_id || '');
        \$('#p-gdepan').val(item.gelar_depan || '');
        \$('#p-nama').val(item.nama_ptk || '');
        \$('#p-gbelak').val(item.gelar_belakang || '');
        \$('#p-tmplahir').val(item.tempat_lahir || '');
        \$('#p-tgllahir').val(item.tanggal_lahir || '');
        \$('#p-status').val(item.status_ptk || 'Aktif');
        \$('#p-pend').val(item.pendidikan_id || '');
        \$('#p-univ').val(item.universitas_id || '');
        \$('#p-prodi').val(item.prodi_id || '');
        \$('#p-stpeg').val(item.status_kepegawaian_id || '');
        \$('#p-tupoksi').val(item.tupoksi_id || '');
        \$('#p-bidang').val(item.bidang_studi_id || '');
        \$('#p-tmt').val(item.tmt || '');
        \$('#p-tmt-gty').val(item.tmt_gty_pty || '');
        \$('#p-bank').val(item.bank_id || '');
        \$('#p-norek').val(item.no_rekening || '');
        \$('#p-hpa').val(item.no_hp_aktif || '');
        \$('#p-hpw').val(item.no_hp_wa || '');
        \$('#p-embel').val(item.email_belajar || '');
        \$('#p-empri').val(item.email_pribadi || '');
        \$('#p-akk').val(item.alamat_kk || '');
        \$('#p-adom').val(item.alamat_domisili || '');
      }
      recalcPreview();
      \$('#modal-ptk-admin').removeClass('hidden').addClass('flex');
    }

    \$('#btn-ptk-add').on('click', () => openPtkModal(null));
    \$('.modal-ptk-close').on('click', () => \$('#modal-ptk-admin').addClass('hidden').removeClass('flex'));
    \$('#ptk-tbody').on('click', '.btn-ptk-edit', function () {
      const p = ptkList.find(x => Number(x.id) === Number(\$(this).data('id')));
      if (p) openPtkModal(p);
    });

    \$('#form-ptk-admin').on('submit', function (e) {
      e.preventDefault();
      Simptk.api('ptk.php?action=save', { method: 'POST', data: new FormData(this), loaderText: 'Menyimpan Data PTK...' })
        .done(res => {
          if (res.success) {
            \$('#modal-ptk-admin').addClass('hidden').removeClass('flex');
            Simptk.toast(res.message, 'success');
            loadPtkList();
          }
        });
    });

    \$('#ptk-tbody').on('click', '.btn-ptk-unlock', function () {
      const id = \$(this).data('id');
      Simptk.confirmDialog({
        title: 'Buka Kunci Data PTK?', message: 'PTK akan dapat mengedit draft data pribadinya kembali.',
        confirmText: 'Ya, Buka Kunci',
        onConfirm: () => Simptk.api('ptk.php?action=toggle_lock', { method: 'POST', data: { id, is_submitted: 0 } })
          .done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadPtkList(); } })
      });
    });

    \$('#ptk-tbody').on('click', '.btn-ptk-del', function () {
      const id = \$(this).data('id'), nama = \$(this).data('nama');
      Simptk.confirmDialog({
        title: 'Hapus Data PTK?', message: 'Hapus data <strong>' + Simptk.esc(nama) + '</strong> secara permanen?',
        confirmText: 'Ya, Hapus', type: 'danger',
        onConfirm: () => Simptk.api('ptk.php?action=delete', { method: 'POST', data: { id } })
          .done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadPtkList(); } })
      });
    });

    \$('#ptk-changes-container').on('click', '.btn-ptk-chg-act', function () {
      const id = \$(this).data('id'), dec = \$(this).data('dec');
      const note = \$(this).closest('.bg-white').find('.ptk-chg-note').val();
      Simptk.confirmDialog({
        title: dec === 'disetujui' ? 'Setujui Perubahan Data PTK?' : 'Tolak Pengajuan?',
        message: dec === 'disetujui' ? 'Data usulan PTK akan langsung diterapkan & NIY/Pensiun dihitung ulang.' : 'Pengajuan perubahan akan ditolak.',
        confirmText: dec === 'disetujui' ? 'Ya, Setujui' : 'Ya, Tolak',
        type: dec === 'disetujui' ? 'info' : 'danger',
        onConfirm: () => Simptk.api('ptk.php?action=approve_change', {
          method: 'POST', data: { change_id: id, decision: dec, catatan_admin: note }
        }).done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadPtkChanges(); loadPtkList(); } })
      });
    });

    // Import Excel PTK
    \$('#btn-ptk-import').on('click', () => {
      importedPtkRows = [];
      \$('#ptk-import-file').val('');
      \$('#ptk-import-info').addClass('hidden');
      \$('#btn-ptk-do-import').prop('disabled', true);
      \$('#modal-ptk-import').removeClass('hidden').addClass('flex');
    });
    \$('.modal-ptk-imp-close').on('click', () => \$('#modal-ptk-import').addClass('hidden').removeClass('flex'));
    \$('#btn-ptk-tpl').on('click', () => {
      const ws = XLSX.utils.aoa_to_sheet([
        ['NPSN atau Nama Sekolah', 'NIK', 'Pegawai ID', 'Nama PTK', 'Gelar Depan', 'Gelar Belakang', 'Tempat Lahir', 'Tanggal Lahir', 'Pendidikan', 'Universitas', 'Prodi', 'Status Kepegawaian', 'Tupoksi', 'Bidang Studi', 'TMT', 'TMT GTY/PTY', 'Alamat KK', 'Alamat Domisili', 'Bank', 'No Rekening', 'HP Aktif', 'HP WA', 'Email Belajar', 'Email Pribadi', 'Status PTK'],
        ['20532201', '3578031004950003', '0003', 'Budi Santoso', '', 'S.Kom.', 'Surabaya', '1995-04-10', 'S1', 'Universitas Negeri Surabaya', 'Pendidikan Bahasa Indonesia', 'GTY', 'Guru TIK', 'Produktif DKV', '2022-07-01', '2024-07-01', 'Jl. Kenjeran 10, Surabaya', '', 'Bank Jatim', '0011223344', '081330001122', '081330001122', 'budi@guru.sma.belajar.id', 'budi@gmail.com', 'Aktif']
      ]);
      const wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, ws, 'Template PTK');
      XLSX.writeFile(wb, 'template_data_ptk.xlsx');
    });
    \$('#ptk-import-file').on('change', function (e) {
      const file = e.target.files[0]; if (!file) return;
      const reader = new FileReader();
      reader.onload = ev => {
        const wb = XLSX.read(new Uint8Array(ev.target.result), { type: 'array' });
        const m = XLSX.utils.sheet_to_json(wb.Sheets[wb.SheetNames[0]], { header: 1, defval: '' });
        importedPtkRows = [];
        for (let i = 1; i < m.length; i++) {
          const r = m[i];
          if (String(r[1] || '').trim() && String(r[3] || '').trim()) {
            importedPtkRows.push({
              npsn_atau_sekolah: String(r[0] || '').trim(), nik: String(r[1]).trim(), pegawai_id: String(r[2] || '').trim(),
              nama_ptk: String(r[3]).trim(), gelar_depan: String(r[4] || '').trim(), gelar_belakang: String(r[5] || '').trim(),
              tempat_lahir: String(r[6] || '').trim(), tanggal_lahir: String(r[7] || '').trim(),
              pendidikan: String(r[8] || '').trim(), universitas: String(r[9] || '').trim(), prodi: String(r[10] || '').trim(),
              status_kepegawaian: String(r[11] || '').trim(), tupoksi: String(r[12] || '').trim(), bidang_studi: String(r[13] || '').trim(),
              tmt: String(r[14] || '').trim(), tmt_gty_pty: String(r[15] || '').trim(),
              alamat_kk: String(r[16] || '').trim(), alamat_domisili: String(r[17] || '').trim(),
              bank: String(r[18] || '').trim(), no_rekening: String(r[19] || '').trim(),
              no_hp_aktif: String(r[20] || '').trim(), no_hp_wa: String(r[21] || '').trim(),
              email_belajar: String(r[22] || '').trim(), email_pribadi: String(r[23] || '').trim(),
              status_ptk: String(r[24] || 'Aktif').trim()
            });
          }
        }
        \$('#ptk-import-info').removeClass('hidden').text('Terdeteksi ' + importedPtkRows.length + ' baris data PTK siap diimpor.');
        \$('#btn-ptk-do-import').prop('disabled', importedPtkRows.length === 0);
      };
      reader.readAsArrayBuffer(file);
    });
    \$('#btn-ptk-do-import').on('click', () => {
      Simptk.api('ptk.php?action=import', {
        method: 'POST', data: { rows: JSON.stringify(importedPtkRows) }, loaderText: 'Mengimpor data PTK...'
      }).done(res => {
        if (res.success) {
          \$('#modal-ptk-import').addClass('hidden').removeClass('flex');
          Simptk.toast(res.message, 'success');
          loadPtkList();
        }
      });
    });
  }

  // Self PTK Handlers (PTK & Kepsek)
  if (ROLE === 'ptk' || ROLE === 'kepala_sekolah') {
    \$('#form-ptk-self').on('submit', function (e) {
      e.preventDefault();
      Simptk.api('ptk.php?action=save_self', { method: 'POST', data: new FormData(this), loaderText: 'Menyimpan draft pribadi...' })
        .done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadSelfPtk(); } });
    });

    \$('#btn-self-submit-lock').on('click', () => {
      Simptk.confirmDialog({
        title: 'PERINGATAN — Kunci Data Pribadi?',
        message: 'Setelah dilakukan <strong>SAVE &amp; SUBMIT</strong>, data pribadi Anda tidak bisa diganti secara langsung. Jika ingin mengganti di kemudian hari, Anda harus mengajukan perubahan data ke Admin Yayasan.',
        confirmText: 'Ya, Submit & Kunci', type: 'warning',
        onConfirm: () => {
          Simptk.api('ptk.php?action=save_self', { method: 'POST', data: new FormData(\$('#form-ptk-self')[0]), silent: true })
            .done(() => {
              Simptk.api('ptk.php?action=submit_self', { method: 'POST', loaderText: 'Mengunci data pribadi...' })
                .done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadSelfPtk(); } });
            });
        }
      });
    });

    \$('#btn-open-self-change').on('click', () => {
      if (!myPtk) return;
      \$('#form-self-change')[0].reset();
      \$('#sc-nik').val(myPtk.nik || '');
      \$('#sc-nama').val(myPtk.nama_ptk || '');
      \$('#sc-tmp').val(myPtk.tempat_lahir || '');
      \$('#sc-tgl').val(myPtk.tanggal_lahir || '');
      \$('#sc-pend').val(myPtk.pendidikan_id || '');
      \$('#sc-univ').val(myPtk.universitas_id || '');
      \$('#sc-prodi').val(myPtk.prodi_id || '');
      \$('#sc-bank').val(myPtk.bank_id || '');
      \$('#sc-rek').val(myPtk.no_rekening || '');
      \$('#sc-hpa').val(myPtk.no_hp_aktif || '');
      \$('#sc-hpw').val(myPtk.no_hp_wa || '');
      \$('#sc-akk').val(myPtk.alamat_kk || '');
      \$('#sc-adom').val(myPtk.alamat_domisili || '');
      \$('#modal-self-change').removeClass('hidden').addClass('flex');
    });
    \$('.modal-self-chg-close').on('click', () => \$('#modal-self-change').addClass('hidden').removeClass('flex'));

    \$('#form-self-change').on('submit', function (e) {
      e.preventDefault();
      Simptk.api('ptk.php?action=request_change', { method: 'POST', data: new FormData(this), loaderText: 'Mengirim pengajuan...' })
        .done(res => {
          if (res.success) {
            \$('#modal-self-change').addClass('hidden').removeClass('flex');
            Simptk.toast(res.message, 'success');
            loadPtkChanges();
          }
        });
    });
  }

  // Bootstrap initial load
  loadReferences(function () {
    if (ROLE === 'admin') {
      loadPtkList();
      loadPtkChanges();
    } else if (ROLE === 'kepala_sekolah') {
      loadPtkList();
    } else {
      loadSelfPtk();
      loadPtkChanges();
    }
  });
});
</script>
HTML;
