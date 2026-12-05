<?php
declare(strict_types=1);

$role = Auth::role();
$user = Auth::user();
$sekolahList = ($role === 'admin')
    ? db()->query("SELECT id, nama_sekolah, npsn FROM sekolah ORDER BY nama_sekolah ASC")->fetchAll()
    : [];
?>

<?php if ($role === 'admin'): ?>
<!-- ========================== ADMIN VIEW ========================== -->
<div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-3 mb-5 flex flex-wrap items-center justify-between gap-3">
  <div class="flex flex-wrap gap-2">
    <button type="button" data-tab="approval" class="reg-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-900 text-white shadow-sm transition">
      Approval Pengajuan Registrasi
    </button>
    <button type="button" data-tab="periode" class="reg-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-50 text-blue-900 hover:bg-yellow-100 transition">
      Aktivasi &amp; Format Periode
    </button>
  </div>
  <button type="button" id="btn-add-periode"
          class="px-4 py-2 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold text-xs sm:text-sm border-b-4 border-yellow-400 shadow-sm transition">
    + Tambah Periode Registrasi
  </button>
</div>

<!-- Panel 1: Admin Approval Registrasi -->
<div id="panel-adm-approval" class="space-y-4">
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="bg-white rounded-2xl border border-yellow-200 bg-yellow-50/40 p-4"><div class="text-[11px] font-bold uppercase text-yellow-800">Menunggu Approval</div><div id="adm-st-wait" class="text-2xl font-extrabold text-blue-950 mt-1">0</div></div>
    <div class="bg-white rounded-2xl border border-emerald-200 p-4"><div class="text-[11px] font-bold uppercase text-emerald-700">Disetujui (Siap SK)</div><div id="adm-st-ok" class="text-2xl font-extrabold text-emerald-700 mt-1">0</div></div>
    <div class="bg-white rounded-2xl border border-red-200 p-4"><div class="text-[11px] font-bold uppercase text-red-700">Ditolak Admin</div><div id="adm-st-rej" class="text-2xl font-extrabold text-red-700 mt-1">0</div></div>
    <div class="bg-white rounded-2xl border border-blue-200 p-4"><div class="text-[11px] font-bold uppercase text-blue-800">SK Sudah Terbit</div><div id="adm-st-sk" class="text-2xl font-extrabold text-blue-900 mt-1">0</div></div>
  </div>

  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
    <div class="p-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap items-center gap-2">
        <select id="adm-filter-periode" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold bg-white min-w-[220px]"></select>
        <select id="adm-filter-sekolah" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-white min-w-[200px]">
          <option value="0">-- Semua Nama Sekolah --</option>
          <?php foreach ($sekolahList as $s): ?>
            <option value="<?= (int)$s['id'] ?>"><?= e($s['nama_sekolah']) ?></option>
          <?php endforeach; ?>
        </select>
        <select id="adm-filter-status" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-white">
          <option value="">Semua Status</option>
          <option value="approved_kepsek">Menunggu Approval Admin</option>
          <option value="approved_admin">Disetujui Admin (Siap SK)</option>
          <option value="rejected_admin">Ditolak Admin</option>
          <option value="sk_terbit">SK Terbit</option>
        </select>
      </div>
      <button type="button" id="btn-adm-print-surat" class="hidden px-3 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-900 border border-blue-200 font-bold text-xs">
        Lihat Surat Permohonan Sekolah ↗
      </button>
    </div>

    <!-- Bulk Action Bar dengan Checkbox All -->
    <div class="px-4 py-3 bg-blue-50/70 border-b border-blue-100 flex flex-wrap items-center justify-between gap-2">
      <div class="text-xs font-bold text-blue-950">
        Terpilih: <span id="adm-checked-count" class="px-2 py-0.5 rounded-full bg-yellow-400 text-blue-950 font-black">0</span> PTK
        <span class="text-slate-500 font-normal ml-1">(Approval berdasarkan surat permohonan sekolah)</span>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <input type="text" id="adm-bulk-note" placeholder="Catatan approval admin (opsional)..."
               class="px-3 py-1.5 rounded-xl border border-slate-300 text-xs w-56 bg-white">
        <button type="button" id="btn-adm-approve" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm">
          ✓ Terima Terpilih
        </button>
        <button type="button" id="btn-adm-reject" class="px-3.5 py-1.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold text-xs shadow-sm">
          ✕ Tolak Terpilih
        </button>
      </div>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse text-xs sm:text-sm">
        <thead>
          <tr class="bg-slate-50 text-blue-950 text-[11px] font-extrabold uppercase tracking-wider border-b border-slate-200">
            <th class="py-3 px-4 w-10 text-center">
              <input type="checkbox" id="adm-check-all" title="Pilih Semua" class="w-4 h-4 accent-blue-900 rounded cursor-pointer">
            </th>
            <th class="py-3 px-3">Nama PTK &amp; Sekolah</th>
            <th class="py-3 px-3">NIK / NIY</th>
            <th class="py-3 px-3">Tupoksi &amp; Masa Kerja</th>
            <th class="py-3 px-3">Keterangan Kepsek</th>
            <th class="py-3 px-3">Status Approval</th>
            <th class="py-3 px-3 text-right">Format</th>
          </tr>
        </thead>
        <tbody id="adm-reg-tbody" class="divide-y divide-slate-100">
          <tr><td colspan="7" class="p-8 text-center text-slate-400">Memuat daftar pengajuan...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Panel 2: Aktivasi & Kelola Periode Registrasi -->
<div id="panel-adm-periode" class="hidden space-y-4">
  <div id="periode-cards" class="grid grid-cols-1 md:grid-cols-2 gap-4"></div>
</div>

<!-- Modal Tambah / Edit Periode -->
<div id="modal-periode" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
  <div class="fixed inset-0 bg-blue-950/60 backdrop-blur-[2px] modal-per-close"></div>
  <div class="relative bg-white rounded-2xl shadow-2xl max-w-xl w-full p-6 border-t-4 border-yellow-400 z-10 max-h-[92vh] overflow-y-auto">
    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
      <h3 id="modal-per-title" class="text-base font-extrabold text-blue-950">Tambah Periode Registrasi</h3>
      <button type="button" class="modal-per-close text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form id="form-periode" class="mt-4 space-y-4">
      <input type="hidden" name="id" id="per-id" value="0">
      <div>
        <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Nama Periode Registrasi *</label>
        <input type="text" name="nama_periode" id="per-nama" required placeholder="Contoh: 01 Juli 2026 s.d 30 Juni 2027"
               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold">
      </div>
      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Tanggal Mulai *</label>
          <input type="date" name="tanggal_mulai" id="per-mulai" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Tanggal Selesai *</label>
          <input type="date" name="tanggal_selesai" id="per-selesai" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
      </div>
      <div>
        <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Format / Keterangan Registrasi</label>
        <textarea name="format_registrasi" id="per-format" rows="2" placeholder="Judul atau keterangan yang tampil pada Format Registrasi cetak..."
                  class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm"></textarea>
      </div>
      <div>
        <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Daftar Poin Pernyataan (1 Baris = 1 Poin Checklist)</label>
        <textarea name="pernyataan_lines" id="per-pernyataan" rows="4"
                  class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs leading-relaxed"></textarea>
      </div>
      <label class="flex items-center gap-2 text-xs font-bold text-blue-950">
        <input type="checkbox" name="is_active" id="per-active" value="1" class="w-4 h-4 accent-blue-900 rounded">
        <span>Langsung aktifkan sebagai periode registrasi berjalan</span>
      </label>
      <div class="pt-2 flex justify-end gap-2 border-t border-slate-100">
        <button type="button" class="modal-per-close px-4 py-2 rounded-xl text-sm font-semibold bg-slate-100 text-slate-600">Batal</button>
        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-900 text-white font-bold text-sm border-b-4 border-yellow-400">Simpan Periode</button>
      </div>
    </form>
  </div>
</div>

<?php elseif ($role === 'kepala_sekolah'): ?>
<!-- ========================== KEPALA SEKOLAH VIEW (PERAN GANDA) ========================== -->
<div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-3 mb-5 flex flex-wrap items-center justify-between gap-3">
  <div class="flex flex-wrap gap-2">
    <button type="button" data-tab="ks_approval" class="ks-reg-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-900 text-white shadow-sm transition">
      Approval Registrasi PTK
    </button>
    <button type="button" data-tab="ks_progress" class="ks-reg-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-50 text-blue-900 hover:bg-yellow-100 transition">
      Progress per-PTK
    </button>
    <button type="button" data-tab="self" class="ks-reg-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-50 text-blue-900 hover:bg-yellow-100 transition">
      Registrasi Saya (Sebagai PTK)
    </button>
  </div>
  <div class="flex flex-wrap items-center gap-2">
    <select id="ks-periode-select" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold bg-white min-w-[220px]"></select>
    <button type="button" id="btn-ks-print-surat"
            class="px-3.5 py-2 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-blue-950 font-extrabold text-xs shadow-sm transition">
      Cetak Surat Permohonan Registrasi
    </button>
  </div>
</div>

<!-- Panel KS 1: Approval Registrasi -->
<div id="panel-ks-approval" class="space-y-4">
  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 bg-blue-50/70 border-b border-blue-100 flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="text-sm font-extrabold text-blue-950">Persetujuan Pengajuan Registrasi PTK</div>
        <div class="text-xs text-slate-500">Centang PTK, tentukan Diterima / Ditolak &amp; keterangan, lalu klik <strong>Save</strong> (draft) atau <strong>Submit ke Admin Yayasan</strong>.</div>
      </div>
      <div class="flex flex-wrap gap-2">
        <button type="button" id="btn-ks-save-draft" class="px-4 py-2 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold text-xs shadow">
          Save (Simpan Draft)
        </button>
        <button type="button" id="btn-ks-submit-admin" class="px-4 py-2 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-blue-950 font-extrabold text-xs border-b-4 border-blue-900 shadow">
          Submit ke Admin Yayasan
        </button>
      </div>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse text-xs sm:text-sm">
        <thead>
          <tr class="bg-slate-50 text-blue-950 text-[11px] font-extrabold uppercase tracking-wider border-b border-slate-200">
            <th class="py-3 px-4 w-10 text-center">
              <input type="checkbox" id="ks-check-all" class="w-4 h-4 accent-blue-900 rounded cursor-pointer">
            </th>
            <th class="py-3 px-3">Nama PTK</th>
            <th class="py-3 px-3">Tupoksi &amp; Masa Kerja</th>
            <th class="py-3 px-3">Keputusan Kepsek</th>
            <th class="py-3 px-3">Keterangan / Catatan</th>
            <th class="py-3 px-3 text-right">Status</th>
          </tr>
        </thead>
        <tbody id="ks-approval-tbody" class="divide-y divide-slate-100">
          <tr><td colspan="6" class="p-8 text-center text-slate-400">Memuat pengajuan PTK...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Panel KS 2: Progress Pengajuan per-PTK -->
<div id="panel-ks-progress" class="hidden space-y-4">
  <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
    <div class="bg-white rounded-2xl border border-blue-100 p-3.5"><div class="text-[10px] font-bold uppercase text-slate-500">Total PTK Aktif</div><div id="ks-p-total" class="text-xl font-extrabold text-blue-950 mt-0.5">0</div></div>
    <div class="bg-white rounded-2xl border border-yellow-200 p-3.5"><div class="text-[10px] font-bold uppercase text-yellow-800">Menunggu Kepsek</div><div id="ks-p-wait" class="text-xl font-extrabold text-yellow-700 mt-0.5">0</div></div>
    <div class="bg-white rounded-2xl border border-blue-200 p-3.5"><div class="text-[10px] font-bold uppercase text-blue-800">Masuk ke Admin</div><div id="ks-p-admin" class="text-xl font-extrabold text-blue-900 mt-0.5">0</div></div>
    <div class="bg-white rounded-2xl border border-emerald-200 p-3.5"><div class="text-[10px] font-bold uppercase text-emerald-700">Disetujui Admin</div><div id="ks-p-ok" class="text-xl font-extrabold text-emerald-700 mt-0.5">0</div></div>
    <div class="bg-white rounded-2xl border border-indigo-200 p-3.5"><div class="text-[10px] font-bold uppercase text-indigo-700">SK Terbit</div><div id="ks-p-sk" class="text-xl font-extrabold text-indigo-800 mt-0.5">0</div></div>
  </div>

  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse text-xs sm:text-sm">
        <thead>
          <tr class="bg-blue-50/70 text-blue-950 text-[11px] font-extrabold uppercase tracking-wider border-b border-blue-100">
            <th class="py-3 px-4">#</th>
            <th class="py-3 px-4">Nama PTK</th>
            <th class="py-3 px-4">Progress Pengajuan</th>
            <th class="py-3 px-4">Catatan Admin / Kepsek</th>
            <th class="py-3 px-4 text-right">Cetak Format</th>
          </tr>
        </thead>
        <tbody id="ks-progress-tbody" class="divide-y divide-slate-100"></tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($role === 'ptk' || $role === 'kepala_sekolah'): ?>
<!-- ========================== PANEL REGISTRASI PRIBADI (PTK & KEPSEK) ========================== -->
<div id="panel-reg-self" class="<?= $role === 'kepala_sekolah' ? 'hidden' : '' ?> space-y-5">
  <?php if ($role === 'ptk'): ?>
  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-4 flex flex-wrap items-center justify-between gap-3">
    <div>
      <div class="text-xs font-bold uppercase text-blue-800">Periode Registrasi</div>
      <div class="text-sm font-extrabold text-blue-950">Pilih periode untuk mengajukan atau memantau registrasi Anda</div>
    </div>
    <select id="ptk-periode-select" class="px-3.5 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm font-bold bg-white min-w-[240px]"></select>
  </div>
  <?php endif; ?>

  <!-- Banner Status Registrasi Pribadi -->
  <div id="self-reg-banner"></div>

  <!-- Step 1: Pengecekan Data Pribadi -->
  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
      <div>
        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-blue-100 text-blue-900">LANGKAH 1</span>
        <h3 class="mt-1 text-base font-extrabold text-blue-950">Pengecekan Data Diri PTK</h3>
        <p class="text-xs text-slate-500">Pastikan seluruh data Anda di bawah ini sudah benar sebelum mengajukan registrasi.</p>
      </div>
      <a href="<?= e(BASE_URL) ?>/index.php?page=ptk" data-nav="true"
         class="px-4 py-2 rounded-xl bg-yellow-100 hover:bg-yellow-200 text-blue-950 border border-yellow-300 font-bold text-xs transition">
        Ada Data Salah? Ajukan Perubahan Data →
      </a>
    </div>
    <div id="self-reg-biodata" class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs"></div>
  </div>

  <!-- Step 2: Checklist Pernyataan & Save/Submit -->
  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-6">
    <div class="pb-4 border-b border-slate-100">
      <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-yellow-200 text-blue-950">LANGKAH 2</span>
      <h3 class="mt-1 text-base font-extrabold text-blue-950">Checklist Pernyataan Registrasi</h3>
      <p id="self-reg-format-desc" class="text-xs text-slate-500 mt-0.5"></p>
    </div>

    <div id="self-reg-pernyataan-list" class="mt-4 space-y-3"></div>

    <div id="self-reg-actions" class="mt-6 pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
      <div id="self-reg-print-wrap"></div>
      <div id="self-reg-submit-btns" class="flex flex-wrap gap-2.5">
        <button type="button" id="btn-ptk-reg-save"
                class="px-5 py-2.5 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold text-sm shadow transition">
          Save (Simpan Draft)
        </button>
        <button type="button" id="btn-ptk-reg-submit"
                class="px-5 py-2.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-blue-950 font-extrabold text-sm border-b-4 border-blue-900 shadow transition">
          Submit Pengajuan ke Kepala Sekolah
        </button>
      </div>
    </div>
  </div>

  <!-- Kartu Info SK jika sudah terbit -->
  <div id="self-reg-sk-card" class="hidden bg-gradient-to-r from-blue-900 to-blue-800 text-white rounded-2xl p-5 border-b-4 border-yellow-400 shadow-md"></div>
</div>
<?php endif; ?>

<?php
$roleJs = json_encode($role);
$sekolahIdJs = (int)($user['sekolah_id'] ?? 0);
$pageScript = <<<HTML
<script>
$(function () {
  const ROLE = {$roleJs};
  const USER_SEKOLAH_ID = {$sekolahIdJs};
  let periodes = [];

  const STATUS_META = {
    belum:           { label: 'Belum Mengajukan',                cls: 'bg-slate-100 text-slate-500' },
    draft:           { label: 'Draft PTK (Belum Submit)',        cls: 'bg-slate-200 text-slate-700' },
    submitted_ptk:   { label: 'Menunggu Approval Kepsek',        cls: 'bg-yellow-100 text-yellow-800 border border-yellow-300' },
    rejected_kepsek: { label: 'Ditolak Kepala Sekolah',          cls: 'bg-red-100 text-red-700' },
    approved_kepsek: { label: 'Pengajuan Sudah Masuk ke Admin',  cls: 'bg-blue-100 text-blue-900 border border-blue-200' },
    approved_admin:  { label: 'Disetujui Admin (Siap SK)',       cls: 'bg-emerald-100 text-emerald-800 border border-emerald-200' },
    rejected_admin:  { label: 'Ditolak Admin Yayasan',           cls: 'bg-red-100 text-red-700 border border-red-200' },
    sk_terbit:       { label: 'SK Terbit',                       cls: 'bg-blue-900 text-yellow-300 font-black' }
  };

  function statusBadge(st) {
    const m = STATUS_META[st || 'belum'] || STATUS_META.belum;
    return \`<span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-bold \${m.cls}">\${Simptk.esc(m.label)}</span>\`;
  }

  function loadPeriodes(cb) {
    Simptk.api('registrasi.php?action=periode_list', { silent: true }).done(res => {
      periodes = res.data || [];
      const opts = periodes.map(p => \`<option value="\${p.id}">\${Simptk.esc(p.nama_periode)}\${Number(p.is_active) === 1 ? ' (AKTIF)' : ''}</option>\`).join('');
      \$('#adm-filter-periode, #ks-periode-select, #ptk-periode-select').html(opts || '<option value="0">Belum ada periode</option>');

      if (ROLE === 'admin') renderPeriodeCards();
      if (typeof cb === 'function') cb();
    });
  }

  // ===================== ADMIN LOGIC =====================
  function renderPeriodeCards() {
    if (!periodes.length) {
      \$('#periode-cards').html('<div class="md:col-span-2 bg-white rounded-2xl border p-8 text-center text-slate-400">Belum ada periode registrasi.</div>');
      return;
    }
    \$('#periode-cards').html(periodes.map(p => {
      const aktif = Number(p.is_active) === 1;
      return \`
        <div class="bg-white rounded-2xl border \${aktif ? 'border-yellow-400 ring-2 ring-yellow-200' : 'border-blue-100'} p-5 shadow-sm flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between gap-2">
              <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black \${aktif ? 'bg-yellow-400 text-blue-950' : 'bg-slate-100 text-slate-500'}">
                \${aktif ? 'PERIODE AKTIF' : 'NONAKTIF'}
              </span>
              <span class="text-xs text-slate-500 font-mono">\${Simptk.esc(p.tanggal_mulai)} s.d \${Simptk.esc(p.tanggal_selesai)}</span>
            </div>
            <h3 class="mt-2.5 text-base font-extrabold text-blue-950">\${Simptk.esc(p.nama_periode)}</h3>
            <p class="mt-1 text-xs text-slate-600">\${Simptk.esc(p.format_registrasi || '-')}</p>
            <div class="mt-3 flex flex-wrap gap-2 text-[11px]">
              <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-900 font-bold">Total: \${p.total_reg} PTK</span>
              <span class="px-2 py-0.5 rounded bg-yellow-50 text-yellow-800 font-bold">Menunggu Admin: \${p.menunggu_admin}</span>
              <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 font-bold">Disetujui: \${p.disetujui_admin}</span>
            </div>
          </div>
          <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap justify-end gap-2">
            \${!aktif ? \`<button type="button" class="btn-per-act px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs" data-id="\${p.id}">Aktifkan Periode</button>\` : ''}
            <button type="button" class="btn-per-edit px-3 py-1.5 rounded-lg bg-yellow-100 hover:bg-yellow-200 text-blue-950 font-bold text-xs" data-id="\${p.id}">Edit</button>
            <button type="button" class="btn-per-del px-3 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 font-bold text-xs" data-id="\${p.id}">Hapus</button>
          </div>
        </div>
      \`;
    }).join(''));
  }

  function loadAdminApproval() {
    const pid = \$('#adm-filter-periode').val() || 0;
    const sid = \$('#adm-filter-sekolah').val() || 0;
    const st  = \$('#adm-filter-status').val() || '';

    \$('#btn-adm-print-surat').toggleClass('hidden', Number(sid) <= 0);
    \$('#adm-check-all').prop('checked', false);
    \$('#adm-checked-count').text('0');

    Simptk.api('registrasi.php', {
      data: { action: 'admin_list', periode_id: pid, sekolah_id: sid, status: st },
      loaderText: 'Memuat pengajuan registrasi...'
    }).done(res => {
      if (!res.success || !res.data) return;
      const d = res.data;
      \$('#adm-st-wait').text(d.stats.menunggu);
      \$('#adm-st-ok').text(d.stats.disetujui);
      \$('#adm-st-rej').text(d.stats.ditolak);
      \$('#adm-st-sk').text(d.stats.sk_terbit);

      const items = d.items || [];
      if (!items.length) {
        \$('#adm-reg-tbody').html('<tr><td colspan="7" class="p-8 text-center text-slate-400">Belum ada pengajuan registrasi dari Kepala Sekolah pada filter ini.</td></tr>');
        return;
      }

      \$('#adm-reg-tbody').html(items.map(r => {
        const canCheck = r.status !== 'sk_terbit';
        return \`
          <tr class="hover:bg-blue-50/40 transition">
            <td class="py-3 px-4 text-center">
              \${canCheck ? \`<input type="checkbox" class="adm-row-chk w-4 h-4 accent-blue-900 rounded cursor-pointer" value="\${r.id}">\` : '<span class="text-slate-300">—</span>'}
            </td>
            <td class="py-3 px-3">
              <div class="font-extrabold text-blue-950">\${Simptk.esc(r.nama_gelar)}</div>
              <div class="text-[11px] text-slate-500">\${Simptk.esc(r.nama_sekolah)}</div>
            </td>
            <td class="py-3 px-3 font-mono text-[11px]">
              <div>\${Simptk.esc(r.nik)}</div>
              <div class="font-bold text-blue-900">\${Simptk.esc(r.niy || 'Belum 1 Thn')}</div>
            </td>
            <td class="py-3 px-3 text-xs">
              <div class="font-semibold">\${Simptk.esc(r.tupoksi_nama || '-')} (\${Simptk.esc(r.status_peg_kode || '-')})</div>
              <div class="text-[11px] text-blue-800 font-bold">\${Simptk.esc(r.masa_kerja)}</div>
            </td>
            <td class="py-3 px-3 text-xs text-slate-600">\${Simptk.esc(r.catatan_kepsek || '-')}</td>
            <td class="py-3 px-3">
              <div>\${statusBadge(r.status)}</div>
              \${r.catatan_admin ? \`<div class="text-[10px] text-slate-500 mt-1">Catatan: \${Simptk.esc(r.catatan_admin)}</div>\` : ''}
            </td>
            <td class="py-3 px-3 text-right">
              <a href="\${Simptk.baseUrl}/print.php?type=format_registrasi&id=\${r.id}" target="_blank"
                 class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-900 font-bold text-[11px]">Format ↗</a>
            </td>
          </tr>
        \`;
      }).join(''));
    });
  }

  if (ROLE === 'admin') {
    \$('.reg-tab').on('click', function () {
      const tab = \$(this).data('tab');
      \$('.reg-tab').removeClass('bg-blue-900 text-white shadow-sm').addClass('bg-blue-50 text-blue-900 hover:bg-yellow-100');
      \$(this).addClass('bg-blue-900 text-white shadow-sm').removeClass('bg-blue-50 text-blue-900 hover:bg-yellow-100');
      \$('#panel-adm-approval').toggleClass('hidden', tab !== 'approval');
      \$('#panel-adm-periode').toggleClass('hidden', tab !== 'periode');
    });

    \$('#adm-filter-periode, #adm-filter-sekolah, #adm-filter-status').on('change', loadAdminApproval);
    \$('#btn-adm-print-surat').on('click', () => {
      const pid = \$('#adm-filter-periode').val(), sid = \$('#adm-filter-sekolah').val();
      window.open(Simptk.baseUrl + '/print.php?type=surat_permohonan_registrasi&periode_id=' + pid + '&sekolah_id=' + sid, '_blank');
    });

    function updateAdmCheckCount() {
      \$('#adm-checked-count').text(\$('.adm-row-chk:checked').length);
    }
    \$('#adm-check-all').on('change', function () {
      \$('.adm-row-chk').prop('checked', \$(this).is(':checked'));
      updateAdmCheckCount();
    });
    \$('#adm-reg-tbody').on('change', '.adm-row-chk', updateAdmCheckCount);

    function runAdminApprove(decision) {
      const ids = \$('.adm-row-chk:checked').map(function () { return Number(\$(this).val()); }).get();
      if (!ids.length) {
        Simptk.toast('Centang minimal satu PTK (atau Checkbox All) terlebih dahulu.', 'warning');
        return;
      }
      Simptk.confirmDialog({
        title: decision === 'approved_admin' ? 'Setujui Pengajuan Registrasi?' : 'Tolak Pengajuan Registrasi?',
        message: 'Anda akan memproses <strong>' + ids.length + ' PTK</strong> dengan status <strong>' + (decision === 'approved_admin' ? 'DITERIMA (Siap Penerbitan SK)' : 'DITOLAK') + '</strong>.',
        confirmText: decision === 'approved_admin' ? 'Ya, Setujui' : 'Ya, Tolak',
        type: decision === 'approved_admin' ? 'info' : 'danger',
        onConfirm: () => {
          Simptk.api('registrasi.php?action=admin_approve', {
            method: 'POST',
            data: { reg_ids: JSON.stringify(ids), decision: decision, catatan_admin: \$('#adm-bulk-note').val() },
            loaderText: 'Memproses approval Admin...'
          }).done(res => {
            if (res.success) {
              Simptk.toast(res.message, 'success');
              \$('#adm-bulk-note').val('');
              loadAdminApproval();
              loadPeriodes();
            }
          });
        }
      });
    }

    \$('#btn-adm-approve').on('click', () => runAdminApprove('approved_admin'));
    \$('#btn-adm-reject').on('click', () => runAdminApprove('rejected_admin'));

    // Modal Periode
    function openPeriodeModal(item = null) {
      \$('#form-periode')[0].reset();
      \$('#per-id').val(item ? item.id : 0);
      \$('#modal-per-title').text(item ? 'Edit Periode Registrasi' : 'Tambah Periode Registrasi');
      if (item) {
        \$('#per-nama').val(item.nama_periode);
        \$('#per-mulai').val(item.tanggal_mulai);
        \$('#per-selesai').val(item.tanggal_selesai);
        \$('#per-format').val(item.format_registrasi || '');
        \$('#per-pernyataan').val((item.pernyataan || []).join('\\n'));
        \$('#per-active').prop('checked', Number(item.is_active) === 1);
      } else {
        \$('#per-pernyataan').val(
          'Seluruh data pribadi, pendidikan, alamat, rekening, dan kontak saya di SIMPTK sudah saya periksa dan benar.\\n' +
          'Saya bersedia melaksanakan tugas sebagai Pendidik / Tenaga Kependidikan di bawah naungan Yayasan Wachid Hasyim Surabaya sesuai peraturan yang berlaku.\\n' +
          'Saya siap menerima keputusan penempatan dan penerbitan SK Tugas dari Yayasan Wachid Hasyim Surabaya.'
        );
      }
      \$('#modal-periode').removeClass('hidden').addClass('flex');
    }
    \$('#btn-add-periode').on('click', () => openPeriodeModal(null));
    \$('.modal-per-close').on('click', () => \$('#modal-periode').addClass('hidden').removeClass('flex'));
    \$('#periode-cards').on('click', '.btn-per-edit', function () {
      const p = periodes.find(x => Number(x.id) === Number(\$(this).data('id')));
      if (p) openPeriodeModal(p);
    });
    \$('#form-periode').on('submit', function (e) {
      e.preventDefault();
      Simptk.api('registrasi.php?action=periode_save', { method: 'POST', data: \$(this).serialize(), loaderText: 'Menyimpan periode...' })
        .done(res => {
          if (res.success) {
            \$('#modal-periode').addClass('hidden').removeClass('flex');
            Simptk.toast(res.message, 'success');
            loadPeriodes(() => loadAdminApproval());
          }
        });
    });
    \$('#periode-cards').on('click', '.btn-per-act', function () {
      Simptk.api('registrasi.php?action=periode_activate', { method: 'POST', data: { id: \$(this).data('id') } })
        .done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadPeriodes(() => loadAdminApproval()); } });
    });
    \$('#periode-cards').on('click', '.btn-per-del', function () {
      const id = \$(this).data('id');
      Simptk.confirmDialog({
        title: 'Hapus Periode Registrasi?', message: 'Periode hanya dapat dihapus bila belum ada pengajuan PTK.',
        confirmText: 'Ya, Hapus', type: 'danger',
        onConfirm: () => Simptk.api('registrasi.php?action=periode_delete', { method: 'POST', data: { id } })
          .done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadPeriodes(); } })
      });
    });
  }

  // ===================== KEPALA SEKOLAH LOGIC =====================
  function loadKepsekData() {
    const pid = \$('#ks-periode-select').val() || 0;
    \$('#ks-check-all').prop('checked', false);

    Simptk.api('registrasi.php', { data: { action: 'kepsek_list', periode_id: pid }, loaderText: 'Memuat data registrasi sekolah...' })
      .done(res => {
        if (!res.success || !res.data) return;
        const d = res.data;
        \$('#ks-p-total').text(d.stats.total_ptk);
        \$('#ks-p-wait').text(d.stats.menunggu_kepsek);
        \$('#ks-p-admin').text(d.stats.masuk_admin);
        \$('#ks-p-ok').text(d.stats.disetujui_admin);
        \$('#ks-p-sk').text(d.stats.sk_terbit);

        const items = d.items || [];
        // Tab Approval: fokus tampilkan PTK yang sudah mengajukan ke kepsek (submitted_ptk) + yg baru saja diproses
        const actionable = items.filter(x => x.reg_status && x.reg_status !== 'draft');
        if (!actionable.length) {
          \$('#ks-approval-tbody').html('<tr><td colspan="6" class="p-8 text-center text-slate-400">Belum ada pengajuan registrasi masuk dari PTK pada periode ini.</td></tr>');
        } else {
          \$('#ks-approval-tbody').html(actionable.map(r => {
            const isPendingKs = r.reg_status === 'submitted_ptk';
            const draftVal = r.kepsek_draft_status || 'approved';
            return \`
              <tr class="hover:bg-blue-50/40 transition" data-reg-id="\${r.reg_id}">
                <td class="py-3 px-4 text-center">
                  \${isPendingKs ? \`<input type="checkbox" class="ks-row-chk w-4 h-4 accent-blue-900 rounded cursor-pointer" value="\${r.reg_id}" \${r.kepsek_saved_at ? 'checked' : ''}>\` : '<span class="text-slate-300">✓</span>'}
                </td>
                <td class="py-3 px-3">
                  <div class="font-extrabold text-blue-950">\${Simptk.esc(r.nama_gelar)}</div>
                  <div class="text-[11px] font-mono text-slate-500">\${Simptk.esc(r.nik)}</div>
                </td>
                <td class="py-3 px-3 text-xs">
                  <div>\${Simptk.esc(r.tupoksi_nama || '-')}</div>
                  <div class="font-bold text-blue-800">\${Simptk.esc(r.masa_kerja)}</div>
                </td>
                <td class="py-3 px-3">
                  \${isPendingKs ? \`
                    <select class="ks-row-dec px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs font-bold bg-white">
                      <option value="approved" \${draftVal === 'approved' ? 'selected' : ''}>✓ Diterima</option>
                      <option value="rejected" \${draftVal === 'rejected' ? 'selected' : ''}>✕ Ditolak</option>
                    </select>
                  \` : statusBadge(r.reg_status)}
                </td>
                <td class="py-3 px-3">
                  \${isPendingKs ? \`
                    <input type="text" class="ks-row-note w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs" placeholder="Tambahkan keterangan..." value="\${Simptk.esc(r.catatan_kepsek || '')}">
                  \` : \`<span class="text-xs text-slate-600">\${Simptk.esc(r.catatan_kepsek || '-')}</span>\`}
                </td>
                <td class="py-3 px-3 text-right">
                  \${isPendingKs && r.kepsek_saved_at ? '<span class="px-2 py-0.5 rounded bg-yellow-100 text-blue-950 text-[10px] font-bold">Draft Tersimpan</span>' : statusBadge(r.reg_status)}
                </td>
              </tr>
            \`;
          }).join(''));
        }

        // Tab Progress per-PTK (semua PTK sekolah)
        \$('#ks-progress-tbody').html(items.map((r, i) => {
          const canPrintFmt = ['approved_kepsek', 'approved_admin', 'sk_terbit'].includes(r.reg_status);
          return \`
            <tr class="hover:bg-blue-50/40">
              <td class="py-3 px-4 text-slate-400 font-semibold">\${i + 1}</td>
              <td class="py-3 px-4">
                <div class="font-extrabold text-blue-950">\${Simptk.esc(r.nama_gelar)}</div>
                <div class="text-[11px] text-slate-500">\${Simptk.esc(r.tupoksi_nama || '-')} • \${Simptk.esc(r.masa_kerja)}</div>
              </td>
              <td class="py-3 px-4">
                \${statusBadge(r.reg_status || 'belum')}
                \${r.nomor_sk ? \`<div class="text-[10px] font-mono text-blue-900 font-bold mt-1">SK: \${Simptk.esc(r.nomor_sk)}</div>\` : ''}
              </td>
              <td class="py-3 px-4 text-xs text-slate-600">
                \${r.catatan_admin ? '<div><strong>Admin:</strong> ' + Simptk.esc(r.catatan_admin) + '</div>' : ''}
                \${r.catatan_kepsek ? '<div><strong>Kepsek:</strong> ' + Simptk.esc(r.catatan_kepsek) + '</div>' : (!r.catatan_admin ? '-' : '')}
              </td>
              <td class="py-3 px-4 text-right">
                \${canPrintFmt ? \`<a href="\${Simptk.baseUrl}/print.php?type=format_registrasi&id=\${r.reg_id}" target="_blank" class="px-2.5 py-1 rounded-lg bg-blue-900 text-white font-bold text-[11px]">Format ↗</a>\` : '<span class="text-xs text-slate-400">-</span>'}
              </td>
            </tr>
          \`;
        }).join(''));
      });
  }

  if (ROLE === 'kepala_sekolah') {
    \$('.ks-reg-tab').on('click', function () {
      const tab = \$(this).data('tab');
      \$('.ks-reg-tab').removeClass('bg-blue-900 text-white shadow-sm').addClass('bg-blue-50 text-blue-900 hover:bg-yellow-100');
      \$(this).addClass('bg-blue-900 text-white shadow-sm').removeClass('bg-blue-50 text-blue-900 hover:bg-yellow-100');
      \$('#panel-ks-approval').toggleClass('hidden', tab !== 'ks_approval');
      \$('#panel-ks-progress').toggleClass('hidden', tab !== 'ks_progress');
      \$('#panel-reg-self').toggleClass('hidden', tab !== 'self');
      if (tab === 'self') loadSelfReg();
    });

    \$('#ks-periode-select').on('change', () => {
      loadKepsekData();
      if (!\$('#panel-reg-self').hasClass('hidden')) loadSelfReg();
    });

    \$('#ks-check-all').on('change', function () {
      \$('.ks-row-chk').prop('checked', \$(this).is(':checked'));
    });

    function collectKepsekChecked() {
      const list = [];
      \$('.ks-row-chk:checked').each(function () {
        const \$tr = \$(this).closest('tr');
        list.push({
          reg_id: Number(\$(this).val()),
          decision: \$tr.find('.ks-row-dec').val(),
          catatan: \$tr.find('.ks-row-note').val()
        });
      });
      return list;
    }

    \$('#btn-ks-save-draft').on('click', () => {
      const items = collectKepsekChecked();
      if (!items.length) { Simptk.toast('Centang minimal satu PTK terlebih dahulu.', 'warning'); return; }
      Simptk.api('registrasi.php?action=kepsek_save_draft', {
        method: 'POST', data: { items: JSON.stringify(items) }, loaderText: 'Menyimpan draft keputusan...'
      }).done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadKepsekData(); } });
    });

    \$('#btn-ks-submit-admin').on('click', () => {
      const items = collectKepsekChecked();
      if (!items.length) { Simptk.toast('Centang minimal satu PTK yang akan di-submit.', 'warning'); return; }
      Simptk.confirmDialog({
        title: 'Submit Pengajuan ke Admin Yayasan?',
        message: 'Anda akan melakukan <strong>SUBMIT</strong> untuk <strong>' + items.length + ' PTK</strong>. Pengajuan yang Diterima akan langsung dikirim ke Admin Yayasan dan Anda dapat mencetak <strong>Surat Permohonan Registrasi</strong>.',
        confirmText: 'Ya, Submit ke Admin', type: 'warning',
        onConfirm: () => {
          Simptk.api('registrasi.php?action=kepsek_submit', {
            method: 'POST', data: { items: JSON.stringify(items) }, loaderText: 'Mengirim pengajuan ke Admin...'
          }).done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadKepsekData(); } });
        }
      });
    });

    \$('#btn-ks-print-surat').on('click', () => {
      const pid = \$('#ks-periode-select').val();
      window.open(Simptk.baseUrl + '/print.php?type=surat_permohonan_registrasi&periode_id=' + pid + '&sekolah_id=' + USER_SEKOLAH_ID, '_blank');
    });
  }

  // ===================== SELF REGISTRASI (PTK & KEPSEK SEBAGAI PTK) =====================
  function getSelfPeriodeId() {
    return ROLE === 'kepala_sekolah' ? (\$('#ks-periode-select').val() || 0) : (\$('#ptk-periode-select').val() || 0);
  }

  function loadSelfReg() {
    const pid = getSelfPeriodeId();
    Simptk.api('registrasi.php', { data: { action: 'my_status', periode_id: pid }, loaderText: 'Memuat status registrasi Anda...' })
      .done(res => {
        if (!res.success || !res.data) return;
        const { periode, ptk, registrasi, sk } = res.data;
        if (!periode || !ptk) {
          \$('#self-reg-banner').html('<div class="p-4 rounded-2xl bg-yellow-50 border border-yellow-300 text-sm">Belum ada periode registrasi aktif.</div>');
          return;
        }

        const st = registrasi ? registrasi.status : 'belum';
        const isEditable = Number(periode.is_active) === 1 && ['belum', 'draft', 'rejected_kepsek', 'rejected_admin'].includes(st);
        const canPrintFormat = registrasi && ['approved_kepsek', 'approved_admin', 'sk_terbit'].includes(st);

        // Banner status
        let noteHtml = '';
        if (registrasi && registrasi.catatan_kepsek) noteHtml += '<div><strong>Catatan Kepala Sekolah:</strong> ' + Simptk.esc(registrasi.catatan_kepsek) + '</div>';
        if (registrasi && registrasi.catatan_admin) noteHtml += '<div><strong>Catatan Admin Yayasan:</strong> ' + Simptk.esc(registrasi.catatan_admin) + '</div>';

        \$('#self-reg-banner').html(\`
          <div class="p-4 rounded-2xl bg-white border border-blue-100 shadow-sm flex flex-wrap items-center justify-between gap-3">
            <div>
              <div class="text-xs font-bold text-slate-500">Status Registrasi Periode \${Simptk.esc(periode.nama_periode)}</div>
              <div class="mt-1">\${statusBadge(st)}</div>
              \${noteHtml ? '<div class="mt-2 text-xs text-slate-600">' + noteHtml + '</div>' : ''}
            </div>
            \${Number(periode.is_active) !== 1 ? '<span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-200 text-slate-600">Periode Nonaktif</span>' : ''}
          </div>
        \`);

        // Biodata Pengecekan
        const bio = [
          ['Nama Lengkap', [ptk.gelar_depan, ptk.nama_ptk].filter(Boolean).join(' ') + (ptk.gelar_belakang ? ', ' + ptk.gelar_belakang : '')],
          ['NIK / NIY', (ptk.nik || '-') + ' / ' + (ptk.niy || 'Belum 1 Thn')],
          ['Unit Sekolah', ptk.nama_sekolah],
          ['Tempat, Tgl Lahir', (ptk.tempat_lahir || '-') + ', ' + (ptk.tanggal_lahir || '-')],
          ['Pendidikan', [ptk.pendidikan_nama, ptk.universitas_nama, ptk.prodi_nama].filter(Boolean).join(' • ') || '-'],
          ['Tupoksi & Kepegawaian', (ptk.tupoksi_nama || '-') + ' (' + (ptk.status_kepegawaian_nama || '-') + ')'],
          ['TMT & Masa Kerja', (ptk.tmt || '-') + ' (' + ptk.masa_kerja_label + ')'],
          ['Rekening Bank', (ptk.bank_nama || '-') + ' — ' + (ptk.no_rekening || '-')],
          ['HP Aktif / WA', (ptk.no_hp_aktif || '-') + ' / ' + (ptk.no_hp_wa || '-')]
        ];
        \$('#self-reg-biodata').html(bio.map(([k, v]) => \`
          <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
            <div class="text-[10px] font-bold uppercase text-slate-500">\${Simptk.esc(k)}</div>
            <div class="mt-0.5 font-bold text-blue-950">\${Simptk.esc(v)}</div>
          </div>
        \`).join(''));

        // Checklist pernyataan
        \$('#self-reg-format-desc').text(periode.format_registrasi || 'Centang seluruh pernyataan berikut untuk mengajukan registrasi.');
        const isChecked = registrasi && Number(registrasi.pernyataan_checked) === 1;
        \$('#self-reg-pernyataan-list').html((periode.pernyataan || []).map((p, idx) => \`
          <label class="flex items-start gap-3 p-3.5 rounded-xl border \${isEditable ? 'border-blue-100 hover:bg-blue-50/50 cursor-pointer' : 'border-slate-100 bg-slate-50'} transition">
            <input type="checkbox" class="self-perny-chk mt-0.5 w-4 h-4 accent-blue-900 rounded" \${isChecked ? 'checked' : ''} \${isEditable ? '' : 'disabled'}>
            <span class="text-xs sm:text-sm text-slate-700 leading-relaxed">\${Simptk.esc(p)}</span>
          </label>
        \`).join(''));

        \$('#self-reg-submit-btns').toggleClass('hidden', !isEditable);
        \$('#self-reg-print-wrap').html(canPrintFormat
          ? \`<a href="\${Simptk.baseUrl}/print.php?type=format_registrasi&id=\${registrasi.id}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm shadow">Cetak Format Registrasi ↗</a>\`
          : '<span class="text-xs text-slate-400">Tombol Cetak Format Registrasi akan muncul setelah Kepala Sekolah approve &amp; submit.</span>');

        // Info SK jika sudah terbit
        if (sk) {
          \$('#self-reg-sk-card').removeClass('hidden').html(\`
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div>
                <div class="text-xs font-bold uppercase text-yellow-300">SK Tugas Periodik Sudah Terbit</div>
                <div class="text-lg font-extrabold mt-0.5">Nomor SK: \${Simptk.esc(sk.nomor_sk)}</div>
                <div class="text-xs text-blue-100 mt-0.5">Berlaku: \${Simptk.esc(sk.tmt_sk || '-')} s.d \${Simptk.esc(sk.tst_sk || '-')}</div>
              </div>
              <a href="\${Simptk.baseUrl}/index.php?page=sk_tugas" class="px-4 py-2 rounded-xl bg-yellow-400 text-blue-950 font-extrabold text-xs">Lihat SK Tugas (SPECIMEN) →</a>
            </div>
          \`);
        } else {
          \$('#self-reg-sk-card').addClass('hidden');
        }
      });
  }

  if (ROLE === 'ptk' || ROLE === 'kepala_sekolah') {
    \$('#ptk-periode-select').on('change', loadSelfReg);

    function allPernyataanChecked() {
      const total = \$('.self-perny-chk').length;
      return total > 0 && \$('.self-perny-chk:checked').length === total;
    }

    \$('#btn-ptk-reg-save').on('click', () => {
      Simptk.api('registrasi.php?action=ptk_save', {
        method: 'POST',
        data: { periode_id: getSelfPeriodeId(), pernyataan_checked: allPernyataanChecked() ? 1 : 0 },
        loaderText: 'Menyimpan draft registrasi...'
      }).done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadSelfReg(); } });
    });

    \$('#btn-ptk-reg-submit').on('click', () => {
      if (!allPernyataanChecked()) {
        Simptk.toast('Anda wajib mencentang seluruh pernyataan registrasi sebelum melakukan Submit.', 'warning');
        return;
      }
      Simptk.confirmDialog({
        title: 'Submit Pengajuan Registrasi?',
        message: 'Pengajuan registrasi Anda akan dikirim kepada <strong>Kepala Sekolah</strong> untuk disetujui. Pastikan seluruh biodata Anda sudah benar.',
        confirmText: 'Ya, Kirim Pengajuan', type: 'warning',
        onConfirm: () => {
          Simptk.api('registrasi.php?action=ptk_submit', {
            method: 'POST',
            data: { periode_id: getSelfPeriodeId(), pernyataan_checked: 1 },
            loaderText: 'Mengirim pengajuan registrasi...'
          }).done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadSelfReg(); } });
        }
      });
    });
  }

  // Initial load
  loadPeriodes(function () {
    if (ROLE === 'admin') loadAdminApproval();
    else if (ROLE === 'kepala_sekolah') loadKepsekData();
    else loadSelfReg();
  });
});
</script>
HTML;
