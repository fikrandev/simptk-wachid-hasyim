<?php
declare(strict_types=1);

$role = Auth::role();
?>

<?php if ($role === 'admin'): ?>
<!-- ========================== ADMIN: 5 SUB-MODUL DEFAULT + JENIS SK CUSTOM ========================== -->
<div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-3 mb-5 flex flex-wrap items-center justify-between gap-2">
  <div id="sk-tabs-wrap" class="flex flex-wrap gap-2">
    <button type="button" data-sub="periodik" class="sk-sub-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-900 text-white shadow-sm transition">1. Periodik SK</button>
    <button type="button" data-sub="sk0" class="sk-sub-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-50 text-blue-900 hover:bg-yellow-100 transition">2. SK 0 Tahun</button>
    <button type="button" data-sub="aktif_kembali" class="sk-sub-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-50 text-blue-900 hover:bg-yellow-100 transition">3. SK Aktif Kembali</button>
    <button type="button" data-sub="pensiun" class="sk-sub-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-50 text-blue-900 hover:bg-yellow-100 transition">4. SK Pensiun</button>
    <button type="button" data-sub="struktural" class="sk-sub-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-50 text-blue-900 hover:bg-yellow-100 transition">5. SK Struktural</button>
    <!-- Tab Jenis SK Custom dirender otomatis di sini -->
    <span id="sk-custom-tabs-slot" class="contents"></span>
  </div>
  <button type="button" id="btn-add-custom-sk-type"
          class="px-3.5 py-2 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-blue-950 font-extrabold text-xs shadow-sm border border-yellow-500/40 transition shrink-0">
    + Tambah Jenis SK Custom
  </button>
</div>

<!-- ==================== SUB 1: PERIODIK SK ==================== -->
<div id="sub-periodik" class="sk-panel space-y-5">
  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-5">
    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
      <div>
        <h2 class="text-base font-extrabold text-blue-950">Penerbitan Periodik SK</h2>
        <p class="text-xs text-slate-500">Aturan otomatis: Jika PTK memasuki usia pensiun (Guru 60 th / Non-Guru 58 th) di periode berjalan, <strong>TST otomatis disesuaikan dengan tanggal lahirnya</strong>.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <select id="per-sk-periode" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold bg-white min-w-[210px]"></select>
        <select id="per-sk-sekolah" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-white min-w-[190px]"></select>
      </div>
    </div>

    <!-- Form Generate Massal Periodik SK -->
    <div class="mt-4 p-4 rounded-2xl bg-blue-50/70 border border-blue-100 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
      <div class="md:col-span-4">
        <label class="block text-[11px] font-bold uppercase text-blue-950 mb-1">Format Nomor SK (gunakan {NO}) *</label>
        <input type="text" id="per-sk-format" value="{NO}/SK-PTK/YWH/VII/<?= date('Y') ?>"
               class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono bg-white">
      </div>
      <div class="md:col-span-2">
        <label class="block text-[11px] font-bold uppercase text-blue-950 mb-1">Nomor Awal SK *</label>
        <input type="number" id="per-sk-awal" min="1" value="1"
               class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono font-bold bg-white">
      </div>
      <div class="md:col-span-3">
        <label class="block text-[11px] font-bold uppercase text-blue-950 mb-1">Kop Surat</label>
        <select id="per-sk-kop" class="sk-kop-select w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white"></select>
      </div>
      <div class="md:col-span-3">
        <button type="button" id="btn-gen-periodik"
                class="w-full py-2.5 px-4 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-extrabold text-xs border-b-4 border-yellow-400 shadow transition">
          Generate SK Terpilih
        </button>
      </div>
    </div>

    <!-- Antrean Siap Terbit -->
    <div class="mt-4">
      <div class="text-xs font-extrabold uppercase text-blue-900 mb-2">Antrean Pengajuan Disetujui Admin (Siap Generate SK)</div>
      <div class="overflow-x-auto border border-slate-200 rounded-xl">
        <table class="w-full text-left text-xs border-collapse">
          <thead>
            <tr class="bg-slate-50 text-blue-950 font-extrabold uppercase border-b border-slate-200">
              <th class="p-2.5 w-10 text-center"><input type="checkbox" id="per-q-all" checked class="w-4 h-4 accent-blue-900"></th>
              <th class="p-2.5">Nama PTK &amp; Sekolah</th>
              <th class="p-2.5">Tupoksi</th>
              <th class="p-2.5">TMT SK</th>
              <th class="p-2.5">TST SK (Auto-Pensiun)</th>
            </tr>
          </thead>
          <tbody id="per-q-tbody" class="divide-y divide-slate-100"></tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Daftar Periodik SK Terbit -->
  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
      <div class="font-extrabold text-sm text-blue-950">Daftar Periodik SK Sudah Terbit</div>
      <button type="button" id="btn-print-batch-periodik"
              class="px-3.5 py-1.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-blue-950 font-extrabold text-xs shadow-sm">
        Cetak Massal Semua SK Terbit ↗
      </button>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs border-collapse">
        <thead>
          <tr class="bg-blue-50/70 text-blue-950 font-extrabold uppercase border-b border-blue-100">
            <th class="p-3">#</th>
            <th class="p-3">Nomor SK</th>
            <th class="p-3">Nama PTK &amp; Sekolah</th>
            <th class="p-3">TMT s.d TST</th>
            <th class="p-3">Keterangan</th>
            <th class="p-3 text-right">Cetak / Aksi</th>
          </tr>
        </thead>
        <tbody id="per-issued-tbody" class="divide-y divide-slate-100"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- ==================== SUB 2: SK 0 TAHUN ==================== -->
<div id="sub-sk0" class="sk-panel hidden space-y-5">
  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-5">
    <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100">
      <div>
        <h2 class="text-base font-extrabold text-blue-950">Penerbitan SK 0 Tahun</h2>
        <p class="text-xs text-slate-500">Diterbitkan setelah approval pengajuan Tambah PTK atau untuk PTK baru bermasa kerja &lt; 1 Tahun.</p>
      </div>
      <select id="sk0-filter-sekolah" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-white min-w-[200px]"></select>
    </div>

    <div class="mt-4 overflow-x-auto border border-slate-200 rounded-xl">
      <table class="w-full text-left text-xs border-collapse">
        <thead>
          <tr class="bg-slate-50 text-blue-950 font-extrabold uppercase border-b border-slate-200">
            <th class="p-3">Nama PTK &amp; Sekolah</th>
            <th class="p-3">NIK / Sumber</th>
            <th class="p-3">TMT &amp; Masa Kerja</th>
            <th class="p-3 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody id="sk0-q-tbody" class="divide-y divide-slate-100"></tbody>
      </table>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 font-extrabold text-sm text-blue-950">Daftar SK 0 Tahun Sudah Terbit</div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs border-collapse">
        <thead>
          <tr class="bg-blue-50/70 text-blue-950 font-extrabold uppercase border-b border-blue-100">
            <th class="p-3">Nomor SK</th>
            <th class="p-3">Nama PTK &amp; Sekolah</th>
            <th class="p-3">Berlaku</th>
            <th class="p-3 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody id="sk0-issued-tbody" class="divide-y divide-slate-100"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- ==================== SUB 3: SK AKTIF KEMBALI ==================== -->
<div id="sub-aktif_kembali" class="sk-panel hidden space-y-5">
  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-5">
    <h2 class="text-base font-extrabold text-blue-950">Penerbitan SK Aktif Kembali</h2>
    <p class="text-xs text-slate-500 mb-4">Menampilkan otomatis PTK berstatus <strong>Pengaktifan Kembali</strong> pada Data PTK.</p>
    <div class="overflow-x-auto border border-slate-200 rounded-xl">
      <table class="w-full text-left text-xs border-collapse">
        <thead>
          <tr class="bg-slate-50 text-blue-950 font-extrabold uppercase border-b border-slate-200">
            <th class="p-3">Nama PTK &amp; Sekolah</th>
            <th class="p-3">NIK / NIY</th>
            <th class="p-3">Tupoksi</th>
            <th class="p-3 text-right">Terbitkan SK</th>
          </tr>
        </thead>
        <tbody id="ak-cand-tbody" class="divide-y divide-slate-100"></tbody>
      </table>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
      <div class="font-extrabold text-sm text-blue-950">Rekapitulasi SK Aktif Kembali</div>
      <button type="button" id="btn-exp-ak" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-bold text-xs">Export Excel</button>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs border-collapse">
        <thead>
          <tr class="bg-blue-50/70 text-blue-950 font-extrabold uppercase border-b border-blue-100">
            <th class="p-3">Nomor SK</th>
            <th class="p-3">Nama PTK &amp; Sekolah</th>
            <th class="p-3">TMT s.d TST Aktif Kembali</th>
            <th class="p-3 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody id="ak-issued-tbody" class="divide-y divide-slate-100"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- ==================== SUB 4: SK PENSIUN ==================== -->
<div id="sub-pensiun" class="sk-panel hidden space-y-5">
  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-5">
    <h2 class="text-base font-extrabold text-blue-950">Penerbitan SK Pensiun</h2>
    <p class="text-xs text-slate-500 mb-4">Menampilkan otomatis PTK berstatus <strong>Pensiun</strong> pada Data PTK.</p>
    <div class="overflow-x-auto border border-slate-200 rounded-xl">
      <table class="w-full text-left text-xs border-collapse">
        <thead>
          <tr class="bg-slate-50 text-blue-950 font-extrabold uppercase border-b border-slate-200">
            <th class="p-3">Nama PTK &amp; Sekolah</th>
            <th class="p-3">NIK / NIY</th>
            <th class="p-3">Saran TMT Pensiun</th>
            <th class="p-3 text-right">Terbitkan SK</th>
          </tr>
        </thead>
        <tbody id="pen-cand-tbody" class="divide-y divide-slate-100"></tbody>
      </table>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
      <div class="font-extrabold text-sm text-blue-950">Rekapitulasi SK Pensiun</div>
      <button type="button" id="btn-exp-pen" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-bold text-xs">Export Excel</button>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs border-collapse">
        <thead>
          <tr class="bg-blue-50/70 text-blue-950 font-extrabold uppercase border-b border-blue-100">
            <th class="p-3">Nomor SK</th>
            <th class="p-3">Nama PTK &amp; Sekolah</th>
            <th class="p-3">TMT Pensiun</th>
            <th class="p-3 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody id="pen-issued-tbody" class="divide-y divide-slate-100"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- ==================== SUB 5: SK STRUKTURAL ==================== -->
<div id="sub-struktural" class="sk-panel hidden space-y-5">
  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-5">
    <h2 class="text-base font-extrabold text-blue-950">Penerbitan SK Struktural (Pejabat Sekolah)</h2>
    <p class="text-xs text-slate-500 mb-4">Pilih Sekolah, susun daftar Pejabat (PTK, Jabatan, Periode), lalu Generate SK per Sekolah.</p>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-4">
      <div>
        <label class="block text-[11px] font-bold uppercase text-blue-950 mb-1">Pilih Sekolah *</label>
        <select id="str-sekolah" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold bg-white"></select>
      </div>
      <div>
        <label class="block text-[11px] font-bold uppercase text-blue-950 mb-1">Format Nomor SK *</label>
        <input type="text" id="str-format" value="{NO}/SK-STR/YWH/VII/<?= date('Y') ?>" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono">
      </div>
      <div>
        <label class="block text-[11px] font-bold uppercase text-blue-950 mb-1">Nomor Awal SK *</label>
        <input type="number" id="str-awal" min="1" value="1" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono font-bold">
      </div>
      <div>
        <label class="block text-[11px] font-bold uppercase text-blue-950 mb-1">Kop Surat</label>
        <select id="str-kop" class="sk-kop-select w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white"></select>
      </div>
    </div>

    <!-- Baris Dinamis Pejabat 1, 2, 3, dst -->
    <div id="str-rows-wrap" class="space-y-2.5"></div>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100">
      <button type="button" id="btn-str-add-row" class="px-3.5 py-2 rounded-xl bg-yellow-100 hover:bg-yellow-200 text-blue-950 font-bold text-xs">
        + Tambah Baris Pejabat
      </button>
      <button type="button" id="btn-gen-struktural" class="px-5 py-2.5 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-extrabold text-xs border-b-4 border-yellow-400 shadow">
        Generate SK Struktural / Sekolah
      </button>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 font-extrabold text-sm text-blue-950">Daftar SK Struktural Sudah Terbit</div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs border-collapse">
        <thead>
          <tr class="bg-blue-50/70 text-blue-950 font-extrabold uppercase border-b border-blue-100">
            <th class="p-3">Nomor SK</th>
            <th class="p-3">Pejabat &amp; Sekolah</th>
            <th class="p-3">Jabatan</th>
            <th class="p-3">Periode / TMT–TST</th>
            <th class="p-3 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody id="str-issued-tbody" class="divide-y divide-slate-100"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- ==================== SUB 6+: PANEL DINAMIS JENIS SK CUSTOM ==================== -->
<div id="sub-custom" class="sk-panel hidden space-y-5">
  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-5">
    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
      <div>
        <div class="flex items-center gap-2">
          <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-yellow-200 text-blue-950">JENIS SK CUSTOM</span>
          <h2 id="cust-title" class="text-base font-extrabold text-blue-950">SK Custom</h2>
        </div>
        <p id="cust-judul-desc" class="text-xs text-slate-500 mt-0.5"></p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <select id="cust-filter-sekolah" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-white min-w-[190px]"></select>
        <button type="button" id="btn-edit-custom-type" class="px-3 py-2 rounded-xl bg-yellow-100 hover:bg-yellow-200 text-blue-950 font-bold text-xs">Edit Jenis SK</button>
        <button type="button" id="btn-del-custom-type" class="px-3 py-2 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 font-bold text-xs">Hapus Jenis SK</button>
      </div>
    </div>

    <!-- Form Generate Massal / Satuan SK Custom -->
    <div class="mt-4 p-4 rounded-2xl bg-blue-50/70 border border-blue-100 grid grid-cols-1 md:grid-cols-12 gap-3 items-end text-xs">
      <div class="md:col-span-4">
        <label class="block text-[11px] font-bold uppercase text-blue-950 mb-1">Format Nomor SK *</label>
        <input type="text" id="cust-format" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono bg-white">
      </div>
      <div class="md:col-span-2">
        <label class="block text-[11px] font-bold uppercase text-blue-950 mb-1">Nomor Awal *</label>
        <input type="number" id="cust-awal" min="1" value="1" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono font-bold bg-white">
      </div>
      <div class="md:col-span-3">
        <label class="block text-[11px] font-bold uppercase text-blue-950 mb-1">TMT SK *</label>
        <input type="date" id="cust-tmt" value="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
      </div>
      <div id="cust-tst-wrap" class="md:col-span-3">
        <label class="block text-[11px] font-bold uppercase text-blue-950 mb-1">TST SK</label>
        <input type="date" id="cust-tst" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
      </div>
      <div id="cust-jab-wrap" class="md:col-span-4 hidden">
        <label class="block text-[11px] font-bold uppercase text-blue-950 mb-1">Jabatan (Opsional)</label>
        <select id="cust-jabatan" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select>
      </div>
      <div class="md:col-span-4">
        <label class="block text-[11px] font-bold uppercase text-blue-950 mb-1">Kop Surat</label>
        <select id="cust-kop" class="sk-kop-select w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select>
      </div>
      <div class="md:col-span-5">
        <label class="block text-[11px] font-bold uppercase text-blue-950 mb-1">Uraian Tugas / Keterangan (Tercetak di SK)</label>
        <input type="text" id="cust-ket" placeholder="Contoh: Ditugaskan sebagai Wali Kelas XII / Mutasi ke SMK..." class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
      </div>
      <div class="md:col-span-3">
        <button type="button" id="btn-gen-custom"
                class="w-full py-2.5 px-4 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-extrabold text-xs border-b-4 border-yellow-400 shadow transition">
          Generate SK Terpilih
        </button>
      </div>
    </div>

    <!-- Tabel Pilih PTK (Checkbox All) -->
    <div class="mt-4">
      <div class="text-xs font-extrabold uppercase text-blue-900 mb-2">Pilih PTK Penerima SK (Centang 1 atau Banyak)</div>
      <div class="max-h-64 overflow-y-auto border border-slate-200 rounded-xl">
        <table class="w-full text-left text-xs border-collapse">
          <thead class="sticky top-0 bg-slate-50">
            <tr class="text-blue-950 font-extrabold uppercase border-b border-slate-200">
              <th class="p-2.5 w-10 text-center"><input type="checkbox" id="cust-ptk-all" class="w-4 h-4 accent-blue-900"></th>
              <th class="p-2.5">Nama PTK &amp; Sekolah</th>
              <th class="p-2.5">NIK / NIY</th>
              <th class="p-2.5">Tupoksi</th>
            </tr>
          </thead>
          <tbody id="cust-ptk-tbody" class="divide-y divide-slate-100"></tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Daftar SK Custom Sudah Terbit -->
  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
      <div id="cust-issued-title" class="font-extrabold text-sm text-blue-950">Daftar SK Terbit</div>
      <div class="flex gap-2">
        <button type="button" id="btn-exp-custom" class="px-3 py-1.5 rounded-xl bg-emerald-600 text-white font-bold text-xs">Export Excel</button>
        <button type="button" id="btn-print-batch-custom" class="px-3.5 py-1.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-blue-950 font-extrabold text-xs shadow-sm">Cetak Massal ↗</button>
      </div>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs border-collapse">
        <thead>
          <tr class="bg-blue-50/70 text-blue-950 font-extrabold uppercase border-b border-blue-100">
            <th class="p-3">Nomor SK</th>
            <th class="p-3">Nama PTK &amp; Sekolah</th>
            <th class="p-3">Berlaku (TMT / TST)</th>
            <th class="p-3">Keterangan / Jabatan</th>
            <th class="p-3 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody id="cust-issued-tbody" class="divide-y divide-slate-100"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Tambah / Edit Jenis SK Custom -->
<div id="modal-custom-type" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
  <div class="fixed inset-0 bg-blue-950/60 backdrop-blur-[2px] modal-ct-close"></div>
  <div class="relative bg-white rounded-2xl shadow-2xl max-w-lg w-full p-6 border-t-4 border-yellow-400 z-10 max-h-[92vh] overflow-y-auto">
    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
      <h3 id="modal-ct-title" class="text-base font-extrabold text-blue-950">Tambah Jenis SK Custom</h3>
      <button type="button" class="modal-ct-close text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form id="form-custom-type" class="mt-4 space-y-3.5 text-xs">
      <input type="hidden" name="id" id="ct-id" value="0">
      <div>
        <label class="block font-bold uppercase text-blue-950 mb-1">Nama Jenis SK (Tampil di Tab) *</label>
        <input type="text" name="nama" id="ct-nama" required placeholder="Contoh: SK Mutasi / SK Wali Kelas / SK Pengangkatan GTY"
               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold">
      </div>
      <div>
        <label class="block font-bold uppercase text-blue-950 mb-1">Judul SK — TENTANG (Tercetak di Dokumen SK) *</label>
        <input type="text" name="judul_sk" id="ct-judul" required placeholder="Contoh: PENGANGKATAN WALI KELAS DAN TUGAS TAMBAHAN PTK"
               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
      </div>
      <div>
        <label class="block font-bold uppercase text-blue-950 mb-1">Redaksi Diktum PERTAMA (Opsional)</label>
        <textarea name="redaksi_pertama" id="ct-redaksi" rows="2" placeholder="Contoh: Menugaskan dan menetapkan Pendidik/Tenaga Kependidikan di bawah naungan Yayasan Wachid Hasyim Surabaya kepada:"
                  class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs"></textarea>
      </div>
      <div>
        <label class="block font-bold uppercase text-blue-950 mb-1">Format Nomor SK Default</label>
        <input type="text" name="format_nomor_default" id="ct-fmt" placeholder="{NO}/SK-TGS/YWH/<?= date('Y') ?>"
               class="w-full px-3.5 py-2 rounded-xl border border-slate-300 font-mono text-xs">
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
        <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
          <input type="checkbox" name="pakai_tst" id="ct-tst" value="1" checked class="w-4 h-4 accent-blue-900 rounded">
          <span class="font-bold text-blue-950">Gunakan Tanggal Selesai (TST)</span>
        </label>
        <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
          <input type="checkbox" name="pakai_jabatan" id="ct-jab" value="1" class="w-4 h-4 accent-blue-900 rounded">
          <span class="font-bold text-blue-950">Sertakan Pilihan Jabatan</span>
        </label>
      </div>
      <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
        <button type="button" class="modal-ct-close px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-semibold">Batal</button>
        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-900 text-white font-bold border-b-4 border-yellow-400">Simpan Jenis SK</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Penerbitan Single SK (untuk SK 0 Tahun, Aktif Kembali, Pensiun) -->
<div id="modal-gen-single" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
  <div class="fixed inset-0 bg-blue-950/60 backdrop-blur-[2px] modal-sg-close"></div>
  <div class="relative bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 border-t-4 border-yellow-400 z-10">
    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
      <h3 id="modal-sg-title" class="text-base font-extrabold text-blue-950">Terbitkan SK</h3>
      <button type="button" class="modal-sg-close text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form id="form-gen-single" class="mt-4 space-y-3.5 text-sm">
      <input type="hidden" id="sg-mode" value="">
      <input type="hidden" name="ptk_id" id="sg-ptk-id" value="0">
      <input type="hidden" name="pengajuan_id" id="sg-pengajuan-id" value="0">
      <div id="sg-ptk-label" class="p-3 rounded-xl bg-blue-50 border border-blue-100 font-bold text-xs text-blue-950"></div>
      <div>
        <label class="block text-xs font-bold text-blue-950 mb-1">Format Nomor SK *</label>
        <input type="text" name="format_nomor" id="sg-format" required class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono text-xs">
      </div>
      <div>
        <label class="block text-xs font-bold text-blue-950 mb-1">Nomor Urut / Nomor Surat *</label>
        <input type="number" name="nomor_urut" id="sg-urut" min="1" value="1" required class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono text-xs font-bold">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label id="sg-tmt-label" class="block text-xs font-bold text-blue-950 mb-1">TMT SK *</label>
          <input type="date" name="tmt_sk" id="sg-tmt" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
        </div>
        <div id="sg-tst-wrap">
          <label class="block text-xs font-bold text-blue-950 mb-1">TST SK</label>
          <input type="date" name="tst_sk" id="sg-tst" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold text-blue-950 mb-1">Kop Surat</label>
        <select name="kop_surat_id" id="sg-kop" class="sk-kop-select w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white"></select>
      </div>
      <div class="pt-2 flex justify-end gap-2">
        <button type="button" class="modal-sg-close px-4 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-600">Batal</button>
        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-900 text-white font-bold text-xs border-b-4 border-yellow-400">Generate SK</button>
      </div>
    </form>
  </div>
</div>

<?php else: ?>
<!-- ========================== KEPALA SEKOLAH & PTK VIEW (STATUS & SPECIMEN) ========================== -->
<div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-3 mb-5 flex flex-wrap items-center justify-between gap-3">
  <div class="flex flex-wrap gap-2">
    <button type="button" data-sub="u_periodik" class="u-sk-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-900 text-white shadow-sm transition">Periodik SK</button>
    <button type="button" data-sub="u_sk0" class="u-sk-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-50 text-blue-900 hover:bg-yellow-100 transition">SK 0 Tahun</button>
    <button type="button" data-sub="u_struktural" class="u-sk-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-50 text-blue-900 hover:bg-yellow-100 transition">SK Pejabat (Struktural)</button>
    <button type="button" data-sub="u_lainnya" class="u-sk-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-50 text-blue-900 hover:bg-yellow-100 transition">SK Lainnya / Custom</button>
  </div>
  <select id="u-sk-periode" class="px-3.5 py-2 rounded-xl border border-slate-300 text-xs font-bold bg-white min-w-[230px]"></select>
</div>

<div id="u-panel-periodik" class="u-sk-panel bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
  <div class="px-5 py-3.5 bg-blue-50/70 border-b border-blue-100 text-xs text-blue-950 font-semibold">
    Status Penerbitan Periodik SK (SK yang sudah terbit dilengkapi tanda air <strong>SPECIMEN</strong> sebelum ditandatangani resmi).
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-left text-xs sm:text-sm border-collapse">
      <thead>
        <tr class="bg-slate-50 text-blue-950 text-[11px] font-extrabold uppercase border-b border-slate-200">
          <th class="p-3">#</th>
          <th class="p-3">Nama PTK</th>
          <th class="p-3">Status Pengajuan &amp; SK</th>
          <th class="p-3">Nomor &amp; Masa Berlaku SK</th>
          <th class="p-3 text-right">Dokumen SK</th>
        </tr>
      </thead>
      <tbody id="u-per-tbody" class="divide-y divide-slate-100"></tbody>
    </table>
  </div>
</div>

<div id="u-panel-sk0" class="u-sk-panel hidden bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
  <div class="px-5 py-3.5 bg-blue-50/70 border-b border-blue-100 text-xs text-blue-950 font-semibold">
    Daftar SK 0 Tahun Terbit (tanda air <strong>SPECIMEN</strong>).
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-left text-xs sm:text-sm border-collapse">
      <thead>
        <tr class="bg-slate-50 text-blue-950 text-[11px] font-extrabold uppercase border-b border-slate-200">
          <th class="p-3">Nomor SK</th>
          <th class="p-3">Nama PTK</th>
          <th class="p-3">Berlaku (TMT s.d TST)</th>
          <th class="p-3 text-right">Dokumen</th>
        </tr>
      </thead>
      <tbody id="u-sk0-tbody" class="divide-y divide-slate-100"></tbody>
    </table>
  </div>
</div>

<div id="u-panel-struktural" class="u-sk-panel hidden bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
  <div class="px-5 py-3.5 bg-blue-50/70 border-b border-blue-100 text-xs text-blue-950 font-semibold">
    Daftar SK Pejabat Struktural (tanda air <strong>SPECIMEN</strong>).
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-left text-xs sm:text-sm border-collapse">
      <thead>
        <tr class="bg-slate-50 text-blue-950 text-[11px] font-extrabold uppercase border-b border-slate-200">
          <th class="p-3">Nomor SK</th>
          <th class="p-3">Nama Pejabat</th>
          <th class="p-3">Jabatan Struktural</th>
          <th class="p-3">Periode / Berlaku</th>
          <th class="p-3 text-right">Dokumen</th>
        </tr>
      </thead>
      <tbody id="u-str-tbody" class="divide-y divide-slate-100"></tbody>
    </table>
  </div>
</div>
<div id="u-panel-lainnya" class="u-sk-panel hidden bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
  <div class="px-5 py-3.5 bg-blue-50/70 border-b border-blue-100 text-xs text-blue-950 font-semibold">
    Daftar SK Custom &amp; SK Lainnya (Aktif Kembali, Pensiun, Perbaikan — bertanda air <strong>SPECIMEN</strong>).
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-left text-xs sm:text-sm border-collapse">
      <thead>
        <tr class="bg-slate-50 text-blue-950 text-[11px] font-extrabold uppercase border-b border-slate-200">
          <th class="p-3">Jenis SK &amp; Nomor</th>
          <th class="p-3">Nama PTK</th>
          <th class="p-3">Berlaku / Keterangan</th>
          <th class="p-3 text-right">Dokumen</th>
        </tr>
      </thead>
      <tbody id="u-lainnya-tbody" class="divide-y divide-slate-100"></tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php
$roleJs = json_encode($role);
$pageScript = "<script>window.__ROLE = {$roleJs};</script>\n" . <<<'HTML'
<script>
$(function () {
  const ROLE = window.__ROLE;
  let INIT = { periodes: [], sekolah: [], kop: [], jabatan: [], custom_types: [] };
  let periodikIssued = [];
  let akIssued = [];
  let penIssued = [];
  let customIssued = [];
  let activeCustomType = null;
  let strPtks = [];

  function renderCustomTabs() {
    if (ROLE !== 'admin') return;
    const list = INIT.custom_types || [];
    const html = list.map((ct, idx) => `
      <button type="button" data-sub="custom" data-custom-id="${ct.id}"
              class="sk-sub-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-50 text-blue-900 hover:bg-yellow-100 transition">
        ${6 + idx}. ${Simptk.esc(ct.nama)}
      </button>
    `).join('');
    $('#sk-custom-tabs-slot').html(html);
  }

  function initData(cb) {
    Simptk.api('sk_tugas.php?action=init', { silent: true }).done(res => {
      INIT = res.data || INIT;
      const perOpts = (INIT.periodes || []).map(p => `<option value="${p.id}">${Simptk.esc(p.nama_periode)}${Number(p.is_active) === 1 ? ' (AKTIF)' : ''}</option>`).join('');
      $('#per-sk-periode, #u-sk-periode').html(perOpts || '<option value="0">Belum ada periode</option>');

      const kopOpts = ['<option value="0">-- Otomatis Kop Aktif --</option>']
        .concat((INIT.kop || []).map(k => `<option value="${k.id}">${Simptk.esc(k.nama_kop)} (${k.tahun_awal}-${k.tahun_akhir})</option>`)).join('');
      $('.sk-kop-select').html(kopOpts);

      if (ROLE === 'admin') {
        const sekOptsAll = ['<option value="0">-- Semua Sekolah --</option>']
          .concat((INIT.sekolah || []).map(s => `<option value="${s.id}">${Simptk.esc(s.nama_sekolah)}</option>`)).join('');
        $('#per-sk-sekolah, #sk0-filter-sekolah, #cust-filter-sekolah').html(sekOptsAll);

        const sekOptsReq = (INIT.sekolah || []).map(s => `<option value="${s.id}">${Simptk.esc(s.nama_sekolah)}</option>`).join('');
        $('#str-sekolah').html(sekOptsReq);

        const jabOpts = ['<option value="0">-- Pilih Jabatan (Opsional) --</option>']
          .concat((INIT.jabatan || []).map(j => `<option value="${j.id}">${Simptk.esc(j.nama)}</option>`)).join('');
        $('#cust-jabatan').html(jabOpts);

        renderCustomTabs();
      }
      if (typeof cb === 'function') cb();
    });
  }

  function skPrintButtons(skId) {
    return `
      <a href="${Simptk.baseUrl}/print.php?type=sk_tugas&id=${skId}" target="_blank" class="px-2.5 py-1 rounded-lg bg-blue-900 hover:bg-blue-950 text-white font-bold text-[11px]">Cetak Resmi</a>
      <a href="${Simptk.baseUrl}/print.php?type=sk_tugas&id=${skId}&mode=specimen" target="_blank" class="px-2 py-1 rounded-lg bg-yellow-100 hover:bg-yellow-200 text-blue-950 font-bold text-[11px]">Specimen</a>
      <button type="button" class="btn-del-sk px-2 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 font-bold text-[11px]" data-id="${skId}">Hapus</button>
    `;
  }

  // ===================== ADMIN LOGIC =====================
  if (ROLE === 'admin') {
    function loadPeriodik() {
      Simptk.api('sk_tugas.php', {
        data: { action: 'periodik_queue', periode_id: $('#per-sk-periode').val(), sekolah_id: $('#per-sk-sekolah').val() },
        loaderText: 'Memuat Periodik SK...'
      }).done(res => {
        const d = res.data || { queue: [], issued: [], next_number: 1 };
        $('#per-sk-awal').val(d.next_number || 1);
        periodikIssued = d.issued || [];

        const q = d.queue || [];
        $('#per-q-tbody').html(q.length ? q.map(r => `
          <tr class="hover:bg-blue-50/40">
            <td class="p-2.5 text-center"><input type="checkbox" class="per-q-chk w-4 h-4 accent-blue-900" value="${r.reg_id}" checked></td>
            <td class="p-2.5"><div class="font-extrabold text-blue-950">${Simptk.esc(r.nama_gelar)}</div><div class="text-[11px] text-slate-500">${Simptk.esc(r.nama_sekolah)}</div></td>
            <td class="p-2.5">${Simptk.esc(r.tupoksi_nama || '-')}</td>
            <td class="p-2.5 font-mono">${Simptk.esc(r.tmt_sk)}</td>
            <td class="p-2.5 font-mono">
              <div class="font-bold ${r.is_pensiun_adjusted ? 'text-red-700' : 'text-blue-950'}">${Simptk.esc(r.tst_sk)}</div>
              ${r.is_pensiun_adjusted ? '<span class="px-1.5 py-0.5 rounded bg-yellow-200 text-blue-950 text-[10px] font-black">TST = Tgl Lahir Pensiun</span>' : ''}
            </td>
          </tr>
        `).join('') : '<tr><td colspan="5" class="p-6 text-center text-slate-400">Tidak ada antrean PTK (pastikan registrasi sudah di-approve Admin di menu Registrasi Periodik).</td></tr>');

        $('#per-issued-tbody').html(periodikIssued.length ? periodikIssued.map((s, i) => `
          <tr class="hover:bg-blue-50/40">
            <td class="p-3 text-slate-400">${i + 1}</td>
            <td class="p-3 font-mono font-bold text-blue-950">${Simptk.esc(s.nomor_sk)}</td>
            <td class="p-3"><div class="font-extrabold text-blue-950">${Simptk.esc(s.nama_gelar)}</div><div class="text-[11px] text-slate-500">${Simptk.esc(s.nama_sekolah)}</div></td>
            <td class="p-3 font-mono">${Simptk.esc(s.tmt_sk)} s.d ${Simptk.esc(s.tst_sk || '-')}</td>
            <td class="p-3 text-slate-600">${Simptk.esc(s.keterangan || '-')}</td>
            <td class="p-3 text-right whitespace-nowrap space-x-1">${skPrintButtons(s.id)}</td>
          </tr>
        `).join('') : '<tr><td colspan="6" class="p-6 text-center text-slate-400">Belum ada Periodik SK terbit pada filter ini.</td></tr>');
      });
    }

    function loadSk0() {
      Simptk.api('sk_tugas.php', { data: { action: 'sk0_queue', sekolah_id: $('#sk0-filter-sekolah').val() }, loaderText: 'Memuat SK 0 Tahun...' })
        .done(res => {
          const d = res.data || { queue: [], issued: [] };
          $('#sk0-q-tbody').html(d.queue.length ? d.queue.map(r => `
            <tr>
              <td class="p-3"><div class="font-extrabold text-blue-950">${Simptk.esc(r.nama_gelar)}</div><div class="text-[11px] text-slate-500">${Simptk.esc(r.nama_sekolah)}</div></td>
              <td class="p-3"><div class="font-mono">${Simptk.esc(r.nik)}</div><span class="px-2 py-0.5 rounded bg-yellow-100 text-blue-950 text-[10px] font-bold">${Simptk.esc(r.sumber)}</span></td>
              <td class="p-3">${Simptk.esc(r.tmt || '-')} (${Simptk.esc(r.masa_kerja)})</td>
              <td class="p-3 text-right"><button type="button" class="btn-open-sg px-3 py-1.5 rounded-lg bg-blue-900 text-white font-bold text-xs" data-mode="sk0" data-pid="${r.ptk_id}" data-peng="${r.pengajuan_id || 0}" data-nama="${Simptk.esc(r.nama_gelar)}" data-tmt="${Simptk.esc(r.tmt || '')}">Generate SK 0 Thn</button></td>
            </tr>
          `).join('') : '<tr><td colspan="4" class="p-6 text-center text-slate-400">Belum ada antrean SK 0 Tahun.</td></tr>');

          $('#sk0-issued-tbody').html(d.issued.length ? d.issued.map(s => `
            <tr>
              <td class="p-3 font-mono font-bold text-blue-950">${Simptk.esc(s.nomor_sk)}</td>
              <td class="p-3"><div class="font-extrabold text-blue-950">${Simptk.esc(s.nama_gelar)}</div><div class="text-[11px] text-slate-500">${Simptk.esc(s.nama_sekolah)}</div></td>
              <td class="p-3 font-mono">${Simptk.esc(s.tmt_sk)} s.d ${Simptk.esc(s.tst_sk || '-')}</td>
              <td class="p-3 text-right whitespace-nowrap space-x-1">${skPrintButtons(s.id)}</td>
            </tr>
          `).join('') : '<tr><td colspan="4" class="p-6 text-center text-slate-400">Belum ada SK 0 Tahun terbit.</td></tr>');
        });
    }

    function loadAktifKembali() {
      Simptk.api('sk_tugas.php?action=aktif_kembali_list', { loaderText: 'Memuat SK Aktif Kembali...' }).done(res => {
        const d = res.data || { candidates: [], issued: [] };
        akIssued = d.issued || [];
        $('#ak-cand-tbody').html(d.candidates.length ? d.candidates.map(r => `
          <tr>
            <td class="p-3"><div class="font-extrabold text-blue-950">${Simptk.esc(r.nama_gelar)}</div><div class="text-[11px] text-slate-500">${Simptk.esc(r.nama_sekolah)}</div></td>
            <td class="p-3 font-mono">${Simptk.esc(r.nik)}<br><span class="text-blue-800">${Simptk.esc(r.niy || '-')}</span></td>
            <td class="p-3">${Simptk.esc(r.tupoksi_nama || '-')}</td>
            <td class="p-3 text-right"><button type="button" class="btn-open-sg px-3 py-1.5 rounded-lg bg-blue-900 text-white font-bold text-xs" data-mode="aktif_kembali" data-pid="${r.ptk_id}" data-nama="${Simptk.esc(r.nama_gelar)}" data-tmt="">Terbitkan SK</button></td>
          </tr>
        `).join('') : '<tr><td colspan="4" class="p-6 text-center text-slate-400">Tidak ada PTK dengan status "Pengaktifan Kembali". Ubah status di Data PTK jika diperlukan.</td></tr>');

        $('#ak-issued-tbody').html(akIssued.length ? akIssued.map(s => `
          <tr>
            <td class="p-3 font-mono font-bold text-blue-950">${Simptk.esc(s.nomor_sk)}</td>
            <td class="p-3"><div class="font-extrabold text-blue-950">${Simptk.esc(s.nama_gelar)}</div><div class="text-[11px] text-slate-500">${Simptk.esc(s.nama_sekolah)}</div></td>
            <td class="p-3 font-mono">${Simptk.esc(s.tmt_sk)} s.d ${Simptk.esc(s.tst_sk || '-')}</td>
            <td class="p-3 text-right whitespace-nowrap space-x-1">${skPrintButtons(s.id)}</td>
          </tr>
        `).join('') : '<tr><td colspan="4" class="p-6 text-center text-slate-400">Belum ada SK Aktif Kembali terbit.</td></tr>');
      });
    }

    function loadPensiun() {
      Simptk.api('sk_tugas.php?action=pensiun_list', { loaderText: 'Memuat SK Pensiun...' }).done(res => {
        const d = res.data || { candidates: [], issued: [] };
        penIssued = d.issued || [];
        $('#pen-cand-tbody').html(d.candidates.length ? d.candidates.map(r => `
          <tr>
            <td class="p-3"><div class="font-extrabold text-blue-950">${Simptk.esc(r.nama_gelar)}</div><div class="text-[11px] text-slate-500">${Simptk.esc(r.nama_sekolah)}</div></td>
            <td class="p-3 font-mono">${Simptk.esc(r.nik)}<br><span class="text-blue-800">${Simptk.esc(r.niy || '-')}</span></td>
            <td class="p-3 font-mono font-bold text-blue-900">${Simptk.esc(r.tmt_pensiun_saran || '-')}</td>
            <td class="p-3 text-right"><button type="button" class="btn-open-sg px-3 py-1.5 rounded-lg bg-blue-900 text-white font-bold text-xs" data-mode="pensiun" data-pid="${r.ptk_id}" data-nama="${Simptk.esc(r.nama_gelar)}" data-tmt="${Simptk.esc(r.tmt_pensiun_saran || '')}">Terbitkan SK Pensiun</button></td>
          </tr>
        `).join('') : '<tr><td colspan="4" class="p-6 text-center text-slate-400">Tidak ada PTK dengan status "Pensiun".</td></tr>');

        $('#pen-issued-tbody').html(penIssued.length ? penIssued.map(s => `
          <tr>
            <td class="p-3 font-mono font-bold text-blue-950">${Simptk.esc(s.nomor_sk)}</td>
            <td class="p-3"><div class="font-extrabold text-blue-950">${Simptk.esc(s.nama_gelar)}</div><div class="text-[11px] text-slate-500">${Simptk.esc(s.nama_sekolah)}</div></td>
            <td class="p-3 font-mono">${Simptk.esc(s.tmt_sk || '-')}</td>
            <td class="p-3 text-right whitespace-nowrap space-x-1">${skPrintButtons(s.id)}</td>
          </tr>
        `).join('') : '<tr><td colspan="4" class="p-6 text-center text-slate-400">Belum ada SK Pensiun terbit.</td></tr>');
      });
    }

    function addStrukturalRow() {
      const idx = $('.str-row').length + 1;
      const ptkOpts = ['<option value="">-- Pilih PTK ' + idx + ' --</option>']
        .concat(strPtks.map(p => `<option value="${p.id}">${Simptk.esc(p.nama_gelar)} (${Simptk.esc(p.nik)})</option>`)).join('');
      const jabOpts = ['<option value="">-- Pilih Jabatan ' + idx + ' --</option>']
        .concat((INIT.jabatan || []).map(j => `<option value="${j.id}">${Simptk.esc(j.nama)}</option>`)).join('');
      const perOpts = (INIT.periodes || []).map(p => `<option value="${p.id}">${Simptk.esc(p.nama_periode)}</option>`).join('');

      $('#str-rows-wrap').append(`
        <div class="str-row grid grid-cols-1 md:grid-cols-12 gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200 items-center">
          <div class="md:col-span-4"><select class="str-ptk w-full px-3 py-2 rounded-lg border border-slate-300 text-xs bg-white">${ptkOpts}</select></div>
          <div class="md:col-span-4"><select class="str-jab w-full px-3 py-2 rounded-lg border border-slate-300 text-xs bg-white">${jabOpts}</select></div>
          <div class="md:col-span-3"><select class="str-per w-full px-3 py-2 rounded-lg border border-slate-300 text-xs bg-white">${perOpts}</select></div>
          <div class="md:col-span-1 text-right"><button type="button" class="btn-str-rm px-2.5 py-1.5 rounded-lg bg-red-50 text-red-700 font-bold text-xs">✕</button></div>
        </div>
      `);
    }

    function loadStruktural() {
      const sid = $('#str-sekolah').val() || 0;
      Simptk.api('sk_tugas.php', { data: { action: 'struktural_list', sekolah_id: sid }, loaderText: 'Memuat SK Struktural...' })
        .done(res => {
          const d = res.data || { ptks: [], issued: [] };
          strPtks = d.ptks || [];
          $('#str-rows-wrap').empty();
          addStrukturalRow();

          $('#str-issued-tbody').html(d.issued.length ? d.issued.map(s => `
            <tr>
              <td class="p-3 font-mono font-bold text-blue-950">${Simptk.esc(s.nomor_sk)}</td>
              <td class="p-3"><div class="font-extrabold text-blue-950">${Simptk.esc(s.nama_gelar)}</div><div class="text-[11px] text-slate-500">${Simptk.esc(s.nama_sekolah)}</div></td>
              <td class="p-3 font-bold text-blue-900">${Simptk.esc(s.jabatan_nama || '-')}</td>
              <td class="p-3 text-xs">${Simptk.esc(s.nama_periode || (s.tmt_sk + ' s.d ' + (s.tst_sk || '-')))}</td>
              <td class="p-3 text-right whitespace-nowrap space-x-1">${skPrintButtons(s.id)}</td>
            </tr>
          `).join('') : '<tr><td colspan="5" class="p-6 text-center text-slate-400">Belum ada SK Struktural terbit pada sekolah ini.</td></tr>');
        });
    }

    // Load SK Custom Panel
    function loadCustomSk(customId) {
      if (!customId) return;
      $('#cust-ptk-all').prop('checked', false);
      Simptk.api('sk_tugas.php', {
        data: { action: 'custom_sk_list', custom_type_id: customId, sekolah_id: $('#cust-filter-sekolah').val() || 0 },
        loaderText: 'Memuat data SK Custom...'
      }).done(res => {
        const d = res.data || {};
        const ct = d.type;
        if (!ct) return;
        activeCustomType = ct;
        customIssued = d.issued || [];

        $('#cust-title').text(ct.nama);
        $('#cust-judul-desc').text('Tentang: ' + ct.judul_sk);
        $('#cust-issued-title').text('Daftar ' + ct.nama + ' Sudah Terbit');
        $('#cust-format').val(ct.format_nomor_default || ('{NO}/SK-' + ct.kode.toUpperCase().slice(0, 6) + '/YWH/' + new Date().getFullYear()));
        $('#cust-awal').val(d.next_number || 1);
        $('#cust-tst-wrap').toggleClass('hidden', Number(ct.pakai_tst) !== 1);
        $('#cust-jab-wrap').toggleClass('hidden', Number(ct.pakai_jabatan) !== 1);

        const ptks = d.ptks || [];
        $('#cust-ptk-tbody').html(ptks.length ? ptks.map(p => `
          <tr class="hover:bg-blue-50/40">
            <td class="p-2.5 text-center"><input type="checkbox" class="cust-ptk-chk w-4 h-4 accent-blue-900" value="${p.id}"></td>
            <td class="p-2.5"><div class="font-extrabold text-blue-950">${Simptk.esc(p.nama_gelar)}</div><div class="text-[11px] text-slate-500">${Simptk.esc(p.nama_sekolah)}</div></td>
            <td class="p-2.5 font-mono text-[11px]">${Simptk.esc(p.nik)}<br><span class="text-blue-800">${Simptk.esc(p.niy || '-')}</span></td>
            <td class="p-2.5">${Simptk.esc(p.tupoksi_nama || '-')}</td>
          </tr>
        `).join('') : '<tr><td colspan="4" class="p-6 text-center text-slate-400">Belum ada data PTK aktif pada filter sekolah ini.</td></tr>');

        $('#cust-issued-tbody').html(customIssued.length ? customIssued.map(s => `
          <tr class="hover:bg-blue-50/40">
            <td class="p-3 font-mono font-bold text-blue-950">${Simptk.esc(s.nomor_sk)}</td>
            <td class="p-3"><div class="font-extrabold text-blue-950">${Simptk.esc(s.nama_gelar)}</div><div class="text-[11px] text-slate-500">${Simptk.esc(s.nama_sekolah)}</div></td>
            <td class="p-3 font-mono">${Simptk.esc(s.tmt_sk || '-')}${s.tst_sk ? ' s.d ' + Simptk.esc(s.tst_sk) : ''}</td>
            <td class="p-3 text-slate-600">${s.jabatan_nama ? '<strong>' + Simptk.esc(s.jabatan_nama) + '</strong> • ' : ''}${Simptk.esc(s.keterangan || '-')}</td>
            <td class="p-3 text-right whitespace-nowrap space-x-1">${skPrintButtons(s.id)}</td>
          </tr>
        `).join('') : '<tr><td colspan="5" class="p-6 text-center text-slate-400">Belum ada SK terbit untuk jenis ini.</td></tr>');
      });
    }

    // Tab switching (delegated agar mendukung tab Jenis SK Custom dinamis)
    let activeSub = 'periodik';
    let activeCustomId = 0;

    function activateTabBtn($btn) {
      $('.sk-sub-tab').removeClass('bg-blue-900 text-white shadow-sm').addClass('bg-blue-50 text-blue-900 hover:bg-yellow-100');
      $btn.addClass('bg-blue-900 text-white shadow-sm').removeClass('bg-blue-50 text-blue-900 hover:bg-yellow-100');
    }

    $('#sk-tabs-wrap').on('click', '.sk-sub-tab', function () {
      activeSub = $(this).data('sub');
      activeCustomId = Number($(this).data('custom-id') || 0);
      activateTabBtn($(this));
      $('.sk-panel').addClass('hidden');
      $('#sub-' + activeSub).removeClass('hidden');
      if (activeSub === 'periodik') loadPeriodik();
      if (activeSub === 'sk0') loadSk0();
      if (activeSub === 'aktif_kembali') loadAktifKembali();
      if (activeSub === 'pensiun') loadPensiun();
      if (activeSub === 'struktural') loadStruktural();
      if (activeSub === 'custom') loadCustomSk(activeCustomId);
    });

    $('#cust-filter-sekolah').on('change', () => { if (activeCustomId) loadCustomSk(activeCustomId); });
    $('#cust-ptk-all').on('change', function () { $('.cust-ptk-chk').prop('checked', $(this).is(':checked')); });

    // Modal Tambah / Edit Jenis SK Custom
    function openCustomTypeModal(ct = null) {
      $('#form-custom-type')[0].reset();
      $('#ct-id').val(ct ? ct.id : 0);
      $('#modal-ct-title').text(ct ? 'Edit Jenis SK Custom' : 'Tambah Jenis SK Custom Baru');
      if (ct) {
        $('#ct-nama').val(ct.nama || '');
        $('#ct-judul').val(ct.judul_sk || '');
        $('#ct-redaksi').val(ct.redaksi_pertama || '');
        $('#ct-fmt').val(ct.format_nomor_default || '');
        $('#ct-tst').prop('checked', Number(ct.pakai_tst) === 1);
        $('#ct-jab').prop('checked', Number(ct.pakai_jabatan) === 1);
      } else {
        $('#ct-tst').prop('checked', true);
        $('#ct-jab').prop('checked', false);
      }
      $('#modal-custom-type').removeClass('hidden').addClass('flex');
    }

    $('#btn-add-custom-sk-type').on('click', () => openCustomTypeModal(null));
    $('#btn-edit-custom-type').on('click', () => { if (activeCustomType) openCustomTypeModal(activeCustomType); });
    $('.modal-ct-close').on('click', () => $('#modal-custom-type').addClass('hidden').removeClass('flex'));

    $('#form-custom-type').on('submit', function (e) {
      e.preventDefault();
      const payload = {
        id: $('#ct-id').val(),
        nama: $('#ct-nama').val(),
        judul_sk: $('#ct-judul').val(),
        redaksi_pertama: $('#ct-redaksi').val(),
        format_nomor_default: $('#ct-fmt').val(),
        pakai_tst: $('#ct-tst').is(':checked') ? 1 : 0,
        pakai_jabatan: $('#ct-jab').is(':checked') ? 1 : 0
      };
      Simptk.api('sk_tugas.php?action=custom_type_save', { method: 'POST', data: payload, loaderText: 'Menyimpan Jenis SK...' })
        .done(res => {
          if (res.success) {
            $('#modal-custom-type').addClass('hidden').removeClass('flex');
            Simptk.toast(res.message, 'success');
            const targetId = (res.data && res.data.id) ? Number(res.data.id) : activeCustomId;
            initData(() => {
              if (targetId > 0) {
                const $tBtn = $('.sk-sub-tab[data-custom-id="' + targetId + '"]');
                if ($tBtn.length) $tBtn.trigger('click');
              }
            });
          }
        });
    });

    $('#btn-del-custom-type').on('click', () => {
      if (!activeCustomType) return;
      Simptk.confirmDialog({
        title: 'Hapus Jenis SK Custom?',
        message: 'Hapus jenis SK <strong>' + Simptk.esc(activeCustomType.nama) + '</strong>? (Hanya bisa dihapus jika belum ada SK terbit).',
        confirmText: 'Ya, Hapus', type: 'danger',
        onConfirm: () => Simptk.api('sk_tugas.php?action=custom_type_delete', { method: 'POST', data: { id: activeCustomType.id } })
          .done(res => {
            if (res.success) {
              Simptk.toast(res.message, 'success');
              initData(() => $('.sk-sub-tab[data-sub="periodik"]').trigger('click'));
            }
          })
      });
    });

    $('#btn-gen-custom').on('click', () => {
      const ids = $('.cust-ptk-chk:checked').map(function () { return Number($(this).val()); }).get();
      if (!ids.length) { Simptk.toast('Centang minimal satu PTK terlebih dahulu.', 'warning'); return; }
      Simptk.api('sk_tugas.php?action=generate_custom', {
        method: 'POST',
        data: {
          custom_type_id: activeCustomId,
          ptk_ids: JSON.stringify(ids),
          format_nomor: $('#cust-format').val(),
          nomor_awal: $('#cust-awal').val(),
          tmt_sk: $('#cust-tmt').val(),
          tst_sk: $('#cust-tst').val(),
          jabatan_id: $('#cust-jabatan').val(),
          keterangan: $('#cust-ket').val(),
          kop_surat_id: $('#cust-kop').val()
        },
        loaderText: 'Menerbitkan SK Custom...'
      }).done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadCustomSk(activeCustomId); } });
    });

    $('#btn-print-batch-custom').on('click', () => {
      if (!customIssued.length) { Simptk.toast('Belum ada SK terbit untuk dicetak massal.', 'warning'); return; }
      window.open(Simptk.baseUrl + '/print.php?type=sk_batch&ids=' + customIssued.map(x => x.id).join(','), '_blank');
    });
    $('#btn-exp-custom').on('click', () => exportSimple(customIssued, 'rekap_sk_' + (activeCustomType ? activeCustomType.kode : 'custom') + '.xlsx'));

    $('#per-sk-periode, #per-sk-sekolah').on('change', loadPeriodik);
    $('#sk0-filter-sekolah').on('change', loadSk0);
    $('#str-sekolah').on('change', loadStruktural);
    $('#per-q-all').on('change', function () { $('.per-q-chk').prop('checked', $(this).is(':checked')); });

    // Generate Periodik SK
    $('#btn-gen-periodik').on('click', () => {
      const ids = $('.per-q-chk:checked').map(function () { return Number($(this).val()); }).get();
      if (!ids.length) { Simptk.toast('Pilih minimal satu PTK dari antrean.', 'warning'); return; }
      Simptk.confirmDialog({
        title: 'Generate Periodik SK?',
        message: 'Terbitkan <strong>' + ids.length + ' SK Tugas Periodik</strong> mulai nomor urut <strong>' + Simptk.esc($('#per-sk-awal').val()) + '</strong>?',
        confirmText: 'Ya, Generate SK', type: 'warning',
        onConfirm: () => {
          Simptk.api('sk_tugas.php?action=generate_periodik', {
            method: 'POST',
            data: {
              periode_id: $('#per-sk-periode').val(),
              reg_ids: JSON.stringify(ids),
              format_nomor: $('#per-sk-format').val(),
              nomor_awal: $('#per-sk-awal').val(),
              kop_surat_id: $('#per-sk-kop').val()
            },
            loaderText: 'Menerbitkan Periodik SK...'
          }).done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadPeriodik(); } });
        }
      });
    });

    $('#btn-print-batch-periodik').on('click', () => {
      if (!periodikIssued.length) { Simptk.toast('Belum ada SK terbit untuk dicetak massal.', 'warning'); return; }
      const ids = periodikIssued.map(x => x.id).join(',');
      window.open(Simptk.baseUrl + '/print.php?type=sk_batch&ids=' + ids, '_blank');
    });

    // Single SK Modal (SK 0 Tahun / Aktif Kembali / Pensiun)
    $(document).on('click', '.btn-open-sg', function () {
      const mode = $(this).data('mode');
      const pid  = $(this).data('pid');
      const peng = $(this).data('peng') || 0;
      const nama = $(this).data('nama');
      const tmt  = $(this).data('tmt') || new Date().toISOString().slice(0, 10);
      const yr   = new Date().getFullYear();

      $('#sg-mode').val(mode);
      $('#sg-ptk-id').val(pid);
      $('#sg-pengajuan-id').val(peng);
      $('#sg-ptk-label').text('PTK: ' + nama);
      $('#sg-tmt').val(tmt);
      $('#sg-urut').val(1);

      if (mode === 'sk0') {
        $('#modal-sg-title').text('Generate SK 0 Tahun');
        $('#sg-format').val('{NO}/SK-0TH/YWH/' + yr);
        $('#sg-tmt-label').text('TMT SK 0 Tahun *');
        $('#sg-tst-wrap').removeClass('hidden');
        $('#sg-tst').val('');
      } else if (mode === 'aktif_kembali') {
        $('#modal-sg-title').text('Generate SK Aktif Kembali');
        $('#sg-format').val('{NO}/SK-AKTIF/YWH/' + yr);
        $('#sg-tmt-label').text('TMT Aktif Kembali *');
        $('#sg-tst-wrap').removeClass('hidden');
        $('#sg-tst').val('');
      } else {
        $('#modal-sg-title').text('Generate SK Pensiun');
        $('#sg-format').val('{NO}/SK-PENSIUN/YWH/' + yr);
        $('#sg-tmt-label').text('TMT Pensiun *');
        $('#sg-tst-wrap').addClass('hidden');
      }
      $('#modal-gen-single').removeClass('hidden').addClass('flex');
    });
    $('.modal-sg-close').on('click', () => $('#modal-gen-single').addClass('hidden').removeClass('flex'));

    $('#form-gen-single').on('submit', function (e) {
      e.preventDefault();
      const mode = $('#sg-mode').val();
      const actMap = { sk0: 'generate_sk0', aktif_kembali: 'generate_aktif_kembali', pensiun: 'generate_pensiun' };
      const payload = {
        ptk_id: $('#sg-ptk-id').val(),
        pengajuan_id: $('#sg-pengajuan-id').val(),
        format_nomor: $('#sg-format').val(),
        nomor_urut: $('#sg-urut').val(),
        nomor_surat: $('#sg-urut').val(),
        tmt_sk: $('#sg-tmt').val(),
        tst_sk: $('#sg-tst').val(),
        kop_surat_id: $('#sg-kop').val()
      };
      Simptk.api('sk_tugas.php?action=' + actMap[mode], { method: 'POST', data: payload, loaderText: 'Menerbitkan SK...' })
        .done(res => {
          if (res.success) {
            $('#modal-gen-single').addClass('hidden').removeClass('flex');
            Simptk.toast(res.message, 'success');
            if (mode === 'sk0') loadSk0();
            if (mode === 'aktif_kembali') loadAktifKembali();
            if (mode === 'pensiun') loadPensiun();
          }
        });
    });

    // SK Struktural dynamic rows
    $('#btn-str-add-row').on('click', addStrukturalRow);
    $('#str-rows-wrap').on('click', '.btn-str-rm', function () {
      if ($('.str-row').length > 1) $(this).closest('.str-row').remove();
    });
    $('#btn-gen-struktural').on('click', () => {
      const rows = [];
      $('.str-row').each(function () {
        const pid = $(this).find('.str-ptk').val(), jid = $(this).find('.str-jab').val(), per = $(this).find('.str-per').val();
        if (pid && jid) rows.push({ ptk_id: Number(pid), jabatan_id: Number(jid), periode_id: Number(per || 0) });
      });
      if (!rows.length) { Simptk.toast('Pilih PTK dan Jabatan minimal 1 baris pejabat.', 'warning'); return; }
      Simptk.api('sk_tugas.php?action=generate_struktural', {
        method: 'POST',
        data: {
          sekolah_id: $('#str-sekolah').val(),
          format_nomor: $('#str-format').val(),
          nomor_awal: $('#str-awal').val(),
          kop_surat_id: $('#str-kop').val(),
          pejabat_rows: JSON.stringify(rows)
        },
        loaderText: 'Menerbitkan SK Struktural...'
      }).done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadStruktural(); } });
    });

    // Delete SK
    $(document).on('click', '.btn-del-sk', function () {
      const id = $(this).data('id');
      Simptk.confirmDialog({
        title: 'Hapus Dokumen SK?', message: 'Hapus SK ini? Jika SK Periodik, status registrasi akan dikembalikan ke antrean siap terbit.',
        confirmText: 'Ya, Hapus', type: 'danger',
        onConfirm: () => Simptk.api('sk_tugas.php?action=delete_sk', { method: 'POST', data: { id } })
          .done(res => {
            if (res.success) {
              Simptk.toast(res.message, 'success');
              if (activeSub === 'periodik') loadPeriodik();
              if (activeSub === 'sk0') loadSk0();
              if (activeSub === 'aktif_kembali') loadAktifKembali();
              if (activeSub === 'pensiun') loadPensiun();
              if (activeSub === 'struktural') loadStruktural();
              if (activeSub === 'custom') loadCustomSk(activeCustomId);
            }
          })
      });
    });

    // Export Rekap Aktif Kembali & Pensiun
    function exportSimple(list, filename) {
      if (!list.length) { Simptk.toast('Belum ada data rekap untuk diekspor.', 'warning'); return; }
      const rows = list.map((s, i) => ({ No: i + 1, 'Nomor SK': s.nomor_sk, 'Nama PTK': s.nama_gelar, Sekolah: s.nama_sekolah, TMT: s.tmt_sk || '', TST: s.tst_sk || '' }));
      const wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, XLSX.utils.json_to_sheet(rows), 'Rekap SK');
      XLSX.writeFile(wb, filename);
    }
    $('#btn-exp-ak').on('click', () => exportSimple(akIssued, 'rekap_sk_aktif_kembali.xlsx'));
    $('#btn-exp-pen').on('click', () => exportSimple(penIssued, 'rekap_sk_pensiun.xlsx'));

    initData(loadPeriodik);
  } else {
    // ===================== KEPALA SEKOLAH & PTK VIEW =====================
    function loadUserSk() {
      Simptk.api('sk_tugas.php', { data: { action: 'my_sk_status', periode_id: $('#u-sk-periode').val() }, loaderText: 'Memuat status SK...' })
        .done(res => {
          const d = res.data || { periodik: [], sk_0_tahun: [], struktural: [] };

          // 1. Periodik SK
          $('#u-per-tbody').html(d.periodik.length ? d.periodik.map((r, i) => {
            let stBadge = '<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-500">Belum Diajukan</span>';
            if (r.sk_id) stBadge = '<span class="px-2.5 py-1 rounded-full text-[11px] font-black bg-blue-900 text-yellow-300">SK Terbit (SPECIMEN)</span>';
            else if (r.reg_status === 'approved_admin') stBadge = '<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">Disetujui Admin (Menunggu Terbit SK)</span>';
            else if (r.reg_status === 'rejected_admin') stBadge = '<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-red-100 text-red-700">Ditolak Admin</span>';
            else if (r.reg_status === 'approved_kepsek') stBadge = '<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-100 text-blue-900">Pengajuan Sudah Masuk ke Admin</span>';
            else if (r.reg_status === 'submitted_ptk') stBadge = '<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-yellow-100 text-yellow-800">Menunggu Kepala Sekolah</span>';

            return `
              <tr class="hover:bg-blue-50/40">
                <td class="p-3 text-slate-400">${i + 1}</td>
                <td class="p-3"><div class="font-extrabold text-blue-950">${Simptk.esc(r.nama_gelar)}</div><div class="text-[11px] text-slate-500">${Simptk.esc(r.nama_sekolah)}</div></td>
                <td class="p-3">${stBadge}${r.catatan_admin ? '<div class="text-[10px] text-slate-500 mt-1">' + Simptk.esc(r.catatan_admin) + '</div>' : ''}</td>
                <td class="p-3 font-mono text-xs">${r.nomor_sk ? '<div class="font-bold text-blue-950">' + Simptk.esc(r.nomor_sk) + '</div><div class="text-[10px] text-slate-500">' + Simptk.esc(r.tmt_sk) + ' s.d ' + Simptk.esc(r.tst_sk || '-') + '</div>' : '-'}</td>
                <td class="p-3 text-right">${r.sk_id ? `<a href="${Simptk.baseUrl}/print.php?type=sk_tugas&id=${r.sk_id}" target="_blank" class="px-3 py-1.5 rounded-lg bg-yellow-400 hover:bg-yellow-300 text-blue-950 font-extrabold text-xs">Lihat SK (SPECIMEN) ↗</a>` : '<span class="text-xs text-slate-400">Belum terbit</span>'}</td>
              </tr>
            `;
          }).join('') : '<tr><td colspan="5" class="p-8 text-center text-slate-400">Tidak ada data pada periode ini.</td></tr>');

          // 2. SK 0 Tahun
          $('#u-sk0-tbody').html(d.sk_0_tahun.length ? d.sk_0_tahun.map(s => `
            <tr>
              <td class="p-3 font-mono font-bold text-blue-950">${Simptk.esc(s.nomor_sk)}</td>
              <td class="p-3 font-bold">${Simptk.esc(s.nama_gelar)}</td>
              <td class="p-3 font-mono text-xs">${Simptk.esc(s.tmt_sk)} s.d ${Simptk.esc(s.tst_sk || '-')}</td>
              <td class="p-3 text-right"><a href="${Simptk.baseUrl}/print.php?type=sk_tugas&id=${s.id}" target="_blank" class="px-3 py-1.5 rounded-lg bg-yellow-400 text-blue-950 font-extrabold text-xs">Lihat SK (SPECIMEN) ↗</a></td>
            </tr>
          `).join('') : '<tr><td colspan="4" class="p-8 text-center text-slate-400">Belum ada SK 0 Tahun terbit.</td></tr>');

          // 3. SK Struktural
          $('#u-str-tbody').html(d.struktural.length ? d.struktural.map(s => `
            <tr>
              <td class="p-3 font-mono font-bold text-blue-950">${Simptk.esc(s.nomor_sk)}</td>
              <td class="p-3 font-bold">${Simptk.esc(s.nama_gelar)}</td>
              <td class="p-3 font-extrabold text-blue-900">${Simptk.esc(s.jabatan_nama || '-')}</td>
              <td class="p-3 text-xs">${Simptk.esc(s.nama_periode || (s.tmt_sk + ' s.d ' + (s.tst_sk || '-')))}</td>
              <td class="p-3 text-right"><a href="${Simptk.baseUrl}/print.php?type=sk_tugas&id=${s.id}" target="_blank" class="px-3 py-1.5 rounded-lg bg-yellow-400 text-blue-950 font-extrabold text-xs">Lihat SK Pejabat (SPECIMEN) ↗</a></td>
            </tr>
          `).join('') : '<tr><td colspan="5" class="p-8 text-center text-slate-400">Belum ada SK Pejabat Struktural terbit.</td></tr>');

          // 4. SK Lainnya / Custom
          const lain = d.lainnya || [];
          $('#u-lainnya-tbody').html(lain.length ? lain.map(s => `
            <tr>
              <td class="p-3"><span class="px-2 py-0.5 rounded bg-blue-100 text-blue-900 text-[10px] font-extrabold uppercase">${Simptk.esc(s.custom_nama || s.jenis_sk.replace(/_/g, ' '))}</span><div class="font-mono font-bold text-blue-950 mt-1">${Simptk.esc(s.nomor_sk)}</div></td>
              <td class="p-3 font-bold">${Simptk.esc(s.nama_gelar)}</td>
              <td class="p-3 text-xs"><div class="font-mono">${Simptk.esc(s.tmt_sk || '-')}${s.tst_sk ? ' s.d ' + Simptk.esc(s.tst_sk) : ''}</div><div class="text-slate-500">${Simptk.esc(s.keterangan || '-')}</div></td>
              <td class="p-3 text-right"><a href="${Simptk.baseUrl}/print.php?type=sk_tugas&id=${s.id}" target="_blank" class="px-3 py-1.5 rounded-lg bg-yellow-400 text-blue-950 font-extrabold text-xs">Lihat SK (SPECIMEN) ↗</a></td>
            </tr>
          `).join('') : '<tr><td colspan="4" class="p-8 text-center text-slate-400">Belum ada SK Custom / SK Lainnya terbit.</td></tr>');
        });
    }

    $('.u-sk-tab').on('click', function () {
      const sub = $(this).data('sub');
      $('.u-sk-tab').removeClass('bg-blue-900 text-white shadow-sm').addClass('bg-blue-50 text-blue-900 hover:bg-yellow-100');
      $(this).addClass('bg-blue-900 text-white shadow-sm').removeClass('bg-blue-50 text-blue-900 hover:bg-yellow-100');
      $('.u-sk-panel').addClass('hidden');
      $('#u-panel-' + sub.replace('u_', '')).removeClass('hidden');
    });
    $('#u-sk-periode').on('change', loadUserSk);

    initData(loadUserSk);
  }
});
</script>
HTML;
