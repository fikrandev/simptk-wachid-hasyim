<?php
declare(strict_types=1);

$role = Auth::role();
$user = Auth::user();
?>

<?php if ($role === 'admin'): ?>
<!-- ========================== ADMIN VIEW ========================== -->
<div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-3 mb-5 flex flex-wrap items-center justify-between gap-3">
  <div class="flex gap-2">
    <button type="button" data-tab="list" class="sek-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-900 text-white shadow-sm transition">
      Daftar Unit Sekolah
    </button>
    <button type="button" data-tab="changes" class="sek-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-50 text-blue-900 hover:bg-yellow-100 transition flex items-center gap-2">
      <span>Approval Perubahan Data</span>
      <span id="sek-pending-badge" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-yellow-400 text-blue-950">0</span>
    </button>
  </div>
  <div class="flex flex-wrap gap-2">
    <button type="button" id="btn-sek-import"
            class="px-3.5 py-2 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-blue-950 font-bold text-xs sm:text-sm shadow-sm transition flex items-center gap-1.5">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
      Import Excel
    </button>
    <button type="button" id="btn-sek-add"
            class="px-3.5 py-2 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold text-xs sm:text-sm shadow-sm transition flex items-center gap-1.5">
      <svg class="w-4 h-4 text-yellow-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
      Tambah Sekolah
    </button>
  </div>
</div>

<!-- Panel 1: Tabel Sekolah -->
<div id="panel-sek-list" class="bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
  <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div class="text-sm font-extrabold text-blue-950">Data Sekolah Naungan Yayasan</div>
    <div class="relative">
      <input type="text" id="sek-search" placeholder="Cari NPSN / Nama Sekolah..."
             class="pl-9 pr-3 py-2 rounded-xl border border-slate-300 focus:border-blue-700 focus:ring-2 focus:ring-blue-100 outline-none text-xs sm:text-sm w-60">
      <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
      </svg>
    </div>
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-left border-collapse text-sm">
      <thead>
        <tr class="bg-blue-50/70 text-blue-950 text-xs font-extrabold uppercase tracking-wider border-b border-blue-100">
          <th class="py-3 px-4">#</th>
          <th class="py-3 px-4">NPSN / NSS</th>
          <th class="py-3 px-4">Nama Sekolah &amp; Kepala Sekolah</th>
          <th class="py-3 px-4">Akreditasi &amp; Ijin Ops</th>
          <th class="py-3 px-4">Dokumen</th>
          <th class="py-3 px-4 text-center">Status Submit</th>
          <th class="py-3 px-4 text-right">Aksi</th>
        </tr>
      </thead>
      <tbody id="sek-tbody" class="divide-y divide-slate-100">
        <tr><td colspan="7" class="p-6 text-center text-slate-400">Memuat data sekolah...</td></tr>
      </tbody>
    </table>
  </div>
</div>

<!-- Panel 2: Approval Perubahan Sekolah -->
<div id="panel-sek-changes" class="hidden space-y-4">
  <div id="sek-changes-container" class="space-y-3"></div>
</div>

<!-- Modal Tambah / Edit Sekolah (Admin) -->
<div id="modal-sek" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
  <div class="fixed inset-0 bg-blue-950/60 backdrop-blur-[2px] modal-sek-close"></div>
  <div class="relative bg-white rounded-2xl shadow-2xl max-w-3xl w-full p-6 border-t-4 border-yellow-400 z-10 max-h-[92vh] overflow-y-auto">
    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
      <h3 id="modal-sek-title" class="text-base font-extrabold text-blue-950">Tambah Data Sekolah</h3>
      <button type="button" class="modal-sek-close text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form id="form-sek-admin" class="mt-4 space-y-4" enctype="multipart/form-data">
      <input type="hidden" name="id" id="sek-id" value="0">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-xs font-bold uppercase text-blue-950 mb-1">NPSN *</label>
          <input type="text" name="npsn" id="sek-npsn" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:border-blue-700 outline-none">
        </div>
        <div>
          <label class="block text-xs font-bold uppercase text-blue-950 mb-1">NSS</label>
          <input type="text" name="nss" id="sek-nss" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:border-blue-700 outline-none">
        </div>
        <div class="sm:col-span-2">
          <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Nama Sekolah (Sesuai Piagam NPSN) *</label>
          <input type="text" name="nama_sekolah" id="sek-nama" required class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:border-blue-700 outline-none">
        </div>
        <div>
          <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Akreditasi</label>
          <select name="akreditasi" id="sek-akred" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
            <option value="">-- Pilih Akreditasi --</option>
            <option value="A">A (Unggul)</option>
            <option value="B">B (Baik Sekali)</option>
            <option value="C">C (Baik)</option>
            <option value="Belum Terakreditasi">Belum Terakreditasi</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Tanggal Berlaku Akreditasi</label>
          <input type="date" name="tgl_berlaku_akreditasi" id="sek-tgl-akred" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Nomor Ijin Operasional</label>
          <input type="text" name="no_ijin_operasional" id="sek-no-ijin" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Tanggal Berlaku Ijin Operasional</label>
          <input type="date" name="tgl_berlaku_ijin_operasional" id="sek-tgl-ijin" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold uppercase text-blue-950 mb-1">No. Telepon</label>
          <input type="text" name="no_telepon" id="sek-telp" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div>
          <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Nama Kepala Sekolah (Link Data PTK)</label>
          <select name="kepala_sekolah_ptk_id" id="sek-kepsek" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm bg-white">
            <option value="">-- Pilih dari Data PTK --</option>
          </select>
        </div>
        <div class="sm:col-span-2">
          <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Alamat Sekolah</label>
          <textarea name="alamat" id="sek-alamat" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm"></textarea>
        </div>
        <div>
          <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Upload Dokumen Akreditasi (PDF/Gambar, maks 5 MB)</label>
          <input type="file" name="dokumen_akreditasi" accept=".pdf,.jpg,.jpeg,.png,.webp" class="w-full text-xs border border-slate-300 rounded-xl p-1.5">
        </div>
        <div>
          <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Upload Dokumen Ijin Operasional (PDF/Gambar, maks 5 MB)</label>
          <input type="file" name="dokumen_ijin_operasional" accept=".pdf,.jpg,.jpeg,.png,.webp" class="w-full text-xs border border-slate-300 rounded-xl p-1.5">
        </div>
      </div>
      <div class="pt-3 flex justify-end gap-2 border-t border-slate-100">
        <button type="button" class="modal-sek-close px-4 py-2 rounded-xl text-sm font-semibold bg-slate-100 text-slate-600">Batal</button>
        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold text-sm border-b-4 border-yellow-400">Simpan Sekolah</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Import Excel Sekolah -->
<div id="modal-sek-import" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
  <div class="fixed inset-0 bg-blue-950/60 backdrop-blur-[2px] modal-sek-imp-close"></div>
  <div class="relative bg-white rounded-2xl shadow-2xl max-w-xl w-full p-6 border-t-4 border-yellow-400 z-10">
    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
      <h3 class="text-base font-extrabold text-blue-950">Import Excel Data Sekolah</h3>
      <button type="button" class="modal-sek-imp-close text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <div class="mt-4 space-y-4">
      <div class="p-3.5 rounded-xl bg-blue-50 border border-blue-100 text-xs flex items-center justify-between gap-2">
        <div>
          <div class="font-bold text-blue-950">Format Kolom Template:</div>
          <div class="text-blue-800/80">NPSN | NSS | Nama Sekolah | Akreditasi | Tgl Berlaku Akreditasi (YYYY-MM-DD) | No Ijin | Tgl Ijin | Alamat | No Telepon</div>
        </div>
        <button type="button" id="btn-sek-tpl" class="shrink-0 px-3 py-1.5 rounded-lg bg-white hover:bg-yellow-100 border border-blue-200 font-bold text-blue-900">Unduh Template</button>
      </div>
      <input type="file" id="sek-import-file" accept=".xlsx,.xls,.csv" class="block w-full text-xs border border-slate-300 rounded-xl p-2">
      <div id="sek-import-info" class="hidden text-xs font-bold text-blue-900 bg-yellow-50 border border-yellow-200 p-3 rounded-xl"></div>
      <div class="flex justify-end gap-2">
        <button type="button" class="modal-sek-imp-close px-4 py-2 rounded-xl text-sm font-semibold bg-slate-100 text-slate-600">Batal</button>
        <button type="button" id="btn-sek-do-import" disabled class="px-5 py-2 rounded-xl bg-blue-900 disabled:opacity-50 text-white font-bold text-sm border-b-4 border-yellow-400">Mulai Import</button>
      </div>
    </div>
  </div>
</div>

<?php elseif ($role === 'kepala_sekolah'): ?>
<!-- ========================== KEPALA SEKOLAH VIEW ========================== -->
<div id="ks-status-banner" class="mb-5"></div>

<div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-6">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
    <div>
      <h2 class="text-base font-extrabold text-blue-950">Profil &amp; Legalitas Sekolah</h2>
      <p class="text-xs text-slate-500">Lengkapi data sekolah Anda, simpan draft, lalu klik <strong>Submit</strong> jika semua data sudah benar.</p>
    </div>
    <div id="ks-action-top" class="flex flex-wrap gap-2"></div>
  </div>

  <form id="form-sek-ks" class="mt-5 space-y-4" enctype="multipart/form-data">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-xs font-bold uppercase text-blue-950 mb-1">NPSN *</label>
        <input type="text" name="npsn" id="ks-npsn" required class="ks-field w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
      </div>
      <div>
        <label class="block text-xs font-bold uppercase text-blue-950 mb-1">NSS</label>
        <input type="text" name="nss" id="ks-nss" class="ks-field w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
      </div>
      <div class="sm:col-span-2">
        <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Nama Sekolah (Sesuai Piagam NPSN) *</label>
        <input type="text" name="nama_sekolah" id="ks-nama" required class="ks-field w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
      </div>
      <div>
        <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Akreditasi</label>
        <select name="akreditasi" id="ks-akred" class="ks-field w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white">
          <option value="">-- Pilih Akreditasi --</option>
          <option value="A">A (Unggul)</option>
          <option value="B">B (Baik Sekali)</option>
          <option value="C">C (Baik)</option>
          <option value="Belum Terakreditasi">Belum Terakreditasi</option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Tanggal Berlaku Akreditasi</label>
        <input type="date" name="tgl_berlaku_akreditasi" id="ks-tgl-akred" class="ks-field w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
      </div>
      <div>
        <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Nomor Ijin Operasional</label>
        <input type="text" name="no_ijin_operasional" id="ks-no-ijin" class="ks-field w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
      </div>
      <div>
        <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Tanggal Berlaku Ijin Operasional</label>
        <input type="date" name="tgl_berlaku_ijin_operasional" id="ks-tgl-ijin" class="ks-field w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
      </div>
      <div>
        <label class="block text-xs font-bold uppercase text-blue-950 mb-1">No. Telepon</label>
        <input type="text" name="no_telepon" id="ks-telp" class="ks-field w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm">
      </div>
      <div>
        <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Nama Kepala Sekolah (Link Data PTK)</label>
        <select name="kepala_sekolah_ptk_id" id="ks-kepsek" class="ks-field w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white"></select>
      </div>
      <div class="sm:col-span-2">
        <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Alamat</label>
        <textarea name="alamat" id="ks-alamat" rows="2" class="ks-field w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm"></textarea>
      </div>
      <div>
        <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Dokumen Akreditasi</label>
        <div id="ks-dok-akred-link" class="mb-1.5 text-xs"></div>
        <input type="file" name="dokumen_akreditasi" accept=".pdf,.jpg,.jpeg,.png,.webp" class="ks-field w-full text-xs border border-slate-300 rounded-xl p-1.5">
      </div>
      <div>
        <label class="block text-xs font-bold uppercase text-blue-950 mb-1">Dokumen Ijin Operasional</label>
        <div id="ks-dok-ijin-link" class="mb-1.5 text-xs"></div>
        <input type="file" name="dokumen_ijin_operasional" accept=".pdf,.jpg,.jpeg,.png,.webp" class="ks-field w-full text-xs border border-slate-300 rounded-xl p-1.5">
      </div>
    </div>

    <div id="ks-draft-buttons" class="pt-4 border-t border-slate-100 flex flex-wrap justify-end gap-2.5">
      <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold text-sm shadow transition">
        Simpan Draft (Save)
      </button>
      <button type="button" id="btn-ks-submit-lock" class="px-5 py-2.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-blue-950 font-extrabold text-sm border-b-4 border-blue-900 shadow transition">
        Submit &amp; Kunci Data
      </button>
    </div>
  </form>
</div>

<!-- Riwayat Pengajuan Perubahan Sekolah (Kepsek) -->
<div class="mt-6 bg-white rounded-2xl border border-blue-100 shadow-sm p-6">
  <h3 class="text-base font-extrabold text-blue-950 mb-3">Riwayat Pengajuan Perubahan Data Sekolah</h3>
  <div id="ks-changes-list" class="space-y-3 text-sm text-slate-500">Memuat riwayat...</div>
</div>

<!-- Modal Ajukan Perubahan Data Sekolah (Kepsek) -->
<div id="modal-ks-change" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
  <div class="fixed inset-0 bg-blue-950/60 backdrop-blur-[2px] modal-ks-chg-close"></div>
  <div class="relative bg-white rounded-2xl shadow-2xl max-w-2xl w-full p-6 border-t-4 border-yellow-400 z-10 max-h-[92vh] overflow-y-auto">
    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
      <h3 class="text-base font-extrabold text-blue-950">Ajukan Perubahan Data Sekolah</h3>
      <button type="button" class="modal-ks-chg-close text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form id="form-ks-change" class="mt-4 space-y-3" enctype="multipart/form-data">
      <p class="text-xs text-slate-500 bg-yellow-50 border border-yellow-200 p-3 rounded-xl">Ubah hanya kolom yang perlu diperbaiki, lalu tuliskan alasan pengajuan perubahan untuk persetujuan Admin Yayasan.</p>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div><label class="block text-xs font-bold text-blue-950 mb-1">NPSN</label><input type="text" name="npsn" id="chg-npsn" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></div>
        <div><label class="block text-xs font-bold text-blue-950 mb-1">NSS</label><input type="text" name="nss" id="chg-nss" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></div>
        <div class="sm:col-span-2"><label class="block text-xs font-bold text-blue-950 mb-1">Nama Sekolah</label><input type="text" name="nama_sekolah" id="chg-nama" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></div>
        <div><label class="block text-xs font-bold text-blue-950 mb-1">Akreditasi</label><input type="text" name="akreditasi" id="chg-akred" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></div>
        <div><label class="block text-xs font-bold text-blue-950 mb-1">Tgl Berlaku Akreditasi</label><input type="date" name="tgl_berlaku_akreditasi" id="chg-tgl-akred" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></div>
        <div><label class="block text-xs font-bold text-blue-950 mb-1">No. Ijin Operasional</label><input type="text" name="no_ijin_operasional" id="chg-no-ijin" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></div>
        <div><label class="block text-xs font-bold text-blue-950 mb-1">Tgl Berlaku Ijin Ops</label><input type="date" name="tgl_berlaku_ijin_operasional" id="chg-tgl-ijin" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></div>
        <div><label class="block text-xs font-bold text-blue-950 mb-1">No. Telepon</label><input type="text" name="no_telepon" id="chg-telp" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></div>
        <div><label class="block text-xs font-bold text-blue-950 mb-1">Kepala Sekolah (PTK)</label><select name="kepala_sekolah_ptk_id" id="chg-kepsek" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm bg-white"></select></div>
        <div class="sm:col-span-2"><label class="block text-xs font-bold text-blue-950 mb-1">Alamat</label><textarea name="alamat" id="chg-alamat" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></textarea></div>
        <div><label class="block text-xs font-bold text-blue-950 mb-1">Dokumen Akreditasi Baru (Opsional)</label><input type="file" name="dokumen_akreditasi" accept=".pdf,.jpg,.jpeg,.png,.webp" class="w-full text-xs border border-slate-300 rounded-xl p-1.5"></div>
        <div><label class="block text-xs font-bold text-blue-950 mb-1">Dokumen Ijin Ops Baru (Opsional)</label><input type="file" name="dokumen_ijin_operasional" accept=".pdf,.jpg,.jpeg,.png,.webp" class="w-full text-xs border border-slate-300 rounded-xl p-1.5"></div>
        <div class="sm:col-span-2">
          <label class="block text-xs font-bold uppercase text-red-700 mb-1">Alasan Pengajuan Perubahan *</label>
          <textarea name="alasan" id="chg-alasan" required rows="2" placeholder="Jelaskan alasan perubahan data sekolah..." class="w-full px-3 py-2 rounded-xl border border-red-300 focus:border-blue-700 text-sm"></textarea>
        </div>
      </div>
      <div class="pt-3 flex justify-end gap-2">
        <button type="button" class="modal-ks-chg-close px-4 py-2 rounded-xl text-sm font-semibold bg-slate-100 text-slate-600">Batal</button>
        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-900 text-white font-bold text-sm border-b-4 border-yellow-400">Kirim Pengajuan</button>
      </div>
    </form>
  </div>
</div>

<?php else: ?>
<!-- ========================== PTK READ-ONLY VIEW ========================== -->
<div id="ptk-sekolah-view" class="bg-white rounded-2xl border border-blue-100 shadow-sm p-6">
  <div class="skeleton-line w-1/3 mb-4"></div>
  <div class="skeleton-line w-full mb-2"></div>
  <div class="skeleton-line w-2/3"></div>
</div>
<?php endif; ?>

<?php
$roleJs = json_encode($role);
$pageScript = <<<HTML
<script>
$(function () {
  const ROLE = {$roleJs};
  const LABEL_MAP = {
    npsn: 'NPSN', nss: 'NSS', nama_sekolah: 'Nama Sekolah', akreditasi: 'Akreditasi',
    tgl_berlaku_akreditasi: 'Tgl Berlaku Akreditasi', no_ijin_operasional: 'No. Ijin Operasional',
    tgl_berlaku_ijin_operasional: 'Tgl Berlaku Ijin Ops', alamat: 'Alamat',
    no_telepon: 'No. Telepon', kepala_sekolah_ptk_id: 'ID Kepala Sekolah',
    dokumen_akreditasi: 'Dokumen Akreditasi', dokumen_ijin_operasional: 'Dokumen Ijin Ops'
  };

  function renderChangeCard(c, isAdmin) {
    const statusBadge = c.status === 'pending'
      ? '<span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-yellow-200 text-blue-950">MENUNGGU APPROVAL</span>'
      : (c.status === 'disetujui'
          ? '<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">DISETUJUI</span>'
          : '<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-700">DITOLAK</span>');

    const diffs = Object.keys(c.data_usulan || {}).map(k => \`
      <div class="grid grid-cols-12 gap-2 py-1.5 border-b border-slate-100 text-xs">
        <div class="col-span-4 font-bold text-blue-950">\${Simptk.esc(LABEL_MAP[k] || k)}</div>
        <div class="col-span-4 text-slate-500 line-through">\${Simptk.esc(c.data_sebelum[k] ?? '-')}</div>
        <div class="col-span-4 font-bold text-emerald-700">\${Simptk.esc(c.data_usulan[k] ?? '-')}</div>
      </div>
    \`).join('');

    const actions = (isAdmin && c.status === 'pending') ? \`
      <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
        <input type="text" class="chg-note flex-1 min-w-[200px] px-3 py-1.5 rounded-xl border border-slate-300 text-xs" placeholder="Catatan admin (opsional)...">
        <button type="button" class="btn-chg-act px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs" data-id="\${c.id}" data-dec="disetujui">Setujui &amp; Terapkan</button>
        <button type="button" class="btn-chg-act px-3.5 py-1.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold text-xs" data-id="\${c.id}" data-dec="ditolak">Tolak</button>
      </div>
    \` : (c.catatan_admin ? \`<div class="mt-2 text-xs text-slate-600 bg-slate-50 p-2 rounded-lg"><strong>Catatan Admin:</strong> \${Simptk.esc(c.catatan_admin)}</div>\` : '');

    return \`
      <div class="bg-white rounded-2xl border border-blue-100 p-4 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <div class="font-extrabold text-sm text-blue-950">\${Simptk.esc(c.nama_sekolah)} <span class="text-xs font-normal text-slate-500">(NPSN: \${Simptk.esc(c.npsn)})</span></div>
            <div class="text-[11px] text-slate-500">Diajukan oleh \${Simptk.esc(c.pengaju_nama)} • \${Simptk.esc(c.created_at)}</div>
          </div>
          \${statusBadge}
        </div>
        <div class="mt-2.5 p-2.5 rounded-xl bg-yellow-50/70 border border-yellow-200 text-xs text-blue-950">
          <strong>Alasan:</strong> \${Simptk.esc(c.alasan)}
        </div>
        <div class="mt-2">\${diffs}</div>
        \${actions}
      </div>
    \`;
  }

  // ===================== ADMIN LOGIC =====================
  if (ROLE === 'admin') {
    let sekList = [];
    let importedRows = [];

    function loadPtkOptions(selectedId = '', sekolahId = 0) {
      Simptk.api('sekolah.php', { data: { action: 'ptk_options', sekolah_id: sekolahId }, silent: true }).done(res => {
        const opts = ['<option value="">-- Pilih Kepala Sekolah (Link Data PTK) --</option>'];
        (res.data || []).forEach(p => {
          opts.push(\`<option value="\${p.id}" \${String(p.id) === String(selectedId) ? 'selected' : ''}>\${Simptk.esc(p.nama_lengkap)} (\${Simptk.esc(p.nik)})</option>\`);
        });
        \$('#sek-kepsek').html(opts.join(''));
      });
    }

    function loadSekolah() {
      Simptk.api('sekolah.php', { data: { action: 'list', q: \$('#sek-search').val() }, loaderText: 'Memuat Data Sekolah...' }).done(res => {
        sekList = res.data || [];
        if (!sekList.length) {
          \$('#sek-tbody').html('<tr><td colspan="7" class="p-8 text-center text-slate-400">Belum ada data sekolah.</td></tr>');
          return;
        }
        \$('#sek-tbody').html(sekList.map((s, i) => \`
          <tr class="hover:bg-blue-50/40 transition">
            <td class="py-3 px-4 text-slate-400 font-semibold">\${i + 1}</td>
            <td class="py-3 px-4 font-mono text-xs">
              <div class="font-bold text-blue-950">\${Simptk.esc(s.npsn)}</div>
              <div class="text-slate-400">\${Simptk.esc(s.nss || '-')}</div>
            </td>
            <td class="py-3 px-4">
              <div class="font-extrabold text-blue-950">\${Simptk.esc(s.nama_sekolah)}</div>
              <div class="text-xs text-slate-500">Kepsek: \${Simptk.esc(s.nama_kepala_sekolah || 'Belum ditautkan')} • \${s.jumlah_ptk} PTK Aktif</div>
            </td>
            <td class="py-3 px-4 text-xs">
              <div><span class="px-2 py-0.5 rounded bg-yellow-100 text-blue-950 font-bold">Akred: \${Simptk.esc(s.akreditasi || '-')}</span></div>
              <div class="text-slate-500 mt-1 truncate max-w-[180px]" title="\${Simptk.esc(s.no_ijin_operasional || '')}">Ijin: \${Simptk.esc(s.no_ijin_operasional || '-')}</div>
            </td>
            <td class="py-3 px-4 text-xs space-y-1">
              \${s.dokumen_akreditasi_url ? \`<div><a href="\${Simptk.esc(s.dokumen_akreditasi_url)}" target="_blank" class="text-blue-700 font-bold hover:underline">Dok. Akreditasi ↗</a></div>\` : '<div class="text-slate-400">Akred: -</div>'}
              \${s.dokumen_ijin_operasional_url ? \`<div><a href="\${Simptk.esc(s.dokumen_ijin_operasional_url)}" target="_blank" class="text-blue-700 font-bold hover:underline">Dok. Ijin Ops ↗</a></div>\` : '<div class="text-slate-400">Ijin: -</div>'}
            </td>
            <td class="py-3 px-4 text-center">
              \${Number(s.is_submitted) === 1
                ? '<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-100 text-blue-900">Terkunci (Submitted)</span>'
                : '<span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600">Draft</span>'}
            </td>
            <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
              <button type="button" class="btn-sek-edit px-2.5 py-1.5 rounded-lg bg-yellow-100 hover:bg-yellow-200 text-blue-950 font-bold text-xs" data-id="\${s.id}">Edit</button>
              \${Number(s.is_submitted) === 1 ? \`<button type="button" class="btn-sek-unlock px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-800 font-bold text-xs" data-id="\${s.id}">Buka Kunci</button>\` : ''}
              <button type="button" class="btn-sek-del px-2.5 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 font-bold text-xs" data-id="\${s.id}" data-nama="\${Simptk.esc(s.nama_sekolah)}">Hapus</button>
            </td>
          </tr>
        \`).join(''));
      });
    }

    function loadChanges() {
      Simptk.api('sekolah.php?action=changes_list', { silent: true }).done(res => {
        const items = res.data || [];
        const pendingCount = items.filter(x => x.status === 'pending').length;
        \$('#sek-pending-badge').text(pendingCount);
        if (!items.length) {
          \$('#sek-changes-container').html('<div class="bg-white rounded-2xl border border-blue-100 p-8 text-center text-sm text-slate-400">Belum ada pengajuan perubahan data sekolah.</div>');
          return;
        }
        \$('#sek-changes-container').html(items.map(c => renderChangeCard(c, true)).join(''));
      });
    }

    \$('.sek-tab').on('click', function () {
      const tab = \$(this).data('tab');
      \$('.sek-tab').removeClass('bg-blue-900 text-white shadow-sm').addClass('bg-blue-50 text-blue-900 hover:bg-yellow-100');
      \$(this).addClass('bg-blue-900 text-white shadow-sm').removeClass('bg-blue-50 text-blue-900 hover:bg-yellow-100');
      \$('#panel-sek-list').toggleClass('hidden', tab !== 'list');
      \$('#panel-sek-changes').toggleClass('hidden', tab !== 'changes');
      if (tab === 'changes') loadChanges();
    });

    let tSearch = null;
    \$('#sek-search').on('input', () => { clearTimeout(tSearch); tSearch = setTimeout(loadSekolah, 250); });

    function openSekModal(item = null) {
      \$('#form-sek-admin')[0].reset();
      \$('#sek-id').val(item ? item.id : 0);
      \$('#modal-sek-title').text(item ? 'Edit Data Sekolah' : 'Tambah Data Sekolah');
      if (item) {
        \$('#sek-npsn').val(item.npsn || '');
        \$('#sek-nss').val(item.nss || '');
        \$('#sek-nama').val(item.nama_sekolah || '');
        \$('#sek-akred').val(item.akreditasi || '');
        \$('#sek-tgl-akred').val(item.tgl_berlaku_akreditasi || '');
        \$('#sek-no-ijin').val(item.no_ijin_operasional || '');
        \$('#sek-tgl-ijin').val(item.tgl_berlaku_ijin_operasional || '');
        \$('#sek-telp').val(item.no_telepon || '');
        \$('#sek-alamat').val(item.alamat || '');
      }
      loadPtkOptions(item ? (item.kepala_sekolah_ptk_id || '') : '', item ? item.id : 0);
      \$('#modal-sek').removeClass('hidden').addClass('flex');
    }

    \$('#btn-sek-add').on('click', () => openSekModal(null));
    \$('.modal-sek-close').on('click', () => \$('#modal-sek').addClass('hidden').removeClass('flex'));
    \$('#sek-tbody').on('click', '.btn-sek-edit', function () {
      const s = sekList.find(x => Number(x.id) === Number(\$(this).data('id')));
      if (s) openSekModal(s);
    });

    \$('#form-sek-admin').on('submit', function (e) {
      e.preventDefault();
      Simptk.api('sekolah.php?action=save', {
        method: 'POST', data: new FormData(this), loaderText: 'Menyimpan Data Sekolah...'
      }).done(res => {
        if (res.success) {
          \$('#modal-sek').addClass('hidden').removeClass('flex');
          Simptk.toast(res.message, 'success');
          loadSekolah();
        }
      });
    });

    \$('#sek-tbody').on('click', '.btn-sek-unlock', function () {
      const id = \$(this).data('id');
      Simptk.confirmDialog({
        title: 'Buka Kunci Data Sekolah?',
        message: 'Kepala Sekolah akan dapat mengubah data dan melakukan Submit ulang.',
        confirmText: 'Ya, Buka Kunci',
        onConfirm: () => {
          Simptk.api('sekolah.php?action=toggle_lock', { method: 'POST', data: { id, is_submitted: 0 } })
            .done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadSekolah(); } });
        }
      });
    });

    \$('#sek-tbody').on('click', '.btn-sek-del', function () {
      const id = \$(this).data('id'), nama = \$(this).data('nama');
      Simptk.confirmDialog({
        title: 'Hapus Sekolah?',
        message: 'Hapus <strong>' + Simptk.esc(nama) + '</strong>? Pastikan sudah tidak ada PTK pada sekolah ini.',
        confirmText: 'Ya, Hapus', type: 'danger',
        onConfirm: () => {
          Simptk.api('sekolah.php?action=delete', { method: 'POST', data: { id } })
            .done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadSekolah(); } });
        }
      });
    });

    \$('#sek-changes-container').on('click', '.btn-chg-act', function () {
      const id = \$(this).data('id'), dec = \$(this).data('dec');
      const note = \$(this).closest('.bg-white').find('.chg-note').val();
      Simptk.confirmDialog({
        title: dec === 'disetujui' ? 'Setujui Perubahan Data Sekolah?' : 'Tolak Pengajuan Perubahan?',
        message: dec === 'disetujui' ? 'Data usulan akan langsung diterapkan ke profil sekolah.' : 'Pengajuan akan ditandai ditolak.',
        confirmText: dec === 'disetujui' ? 'Ya, Setujui' : 'Ya, Tolak',
        type: dec === 'disetujui' ? 'info' : 'danger',
        onConfirm: () => {
          Simptk.api('sekolah.php?action=approve_change', {
            method: 'POST', data: { change_id: id, decision: dec, catatan_admin: note }
          }).done(res => {
            if (res.success) { Simptk.toast(res.message, 'success'); loadChanges(); loadSekolah(); }
          });
        }
      });
    });

    // Import Excel Sekolah
    \$('#btn-sek-import').on('click', () => {
      importedRows = [];
      \$('#sek-import-file').val('');
      \$('#sek-import-info').addClass('hidden');
      \$('#btn-sek-do-import').prop('disabled', true);
      \$('#modal-sek-import').removeClass('hidden').addClass('flex');
    });
    \$('.modal-sek-imp-close').on('click', () => \$('#modal-sek-import').addClass('hidden').removeClass('flex'));
    \$('#btn-sek-tpl').on('click', () => {
      const ws = XLSX.utils.aoa_to_sheet([
        ['NPSN', 'NSS', 'Nama Sekolah', 'Akreditasi', 'Tgl Berlaku Akreditasi', 'No Ijin Operasional', 'Tgl Berlaku Ijin', 'Alamat', 'No Telepon'],
        ['20532203', '202056003003', 'SMP Wachid Hasyim Surabaya', 'A', '2029-12-31', '421.3/100/2024', '2029-12-31', 'Jl. Sidotopo Wetan, Surabaya', '(031) 3760001']
      ]);
      const wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, ws, 'Sekolah');
      XLSX.writeFile(wb, 'template_data_sekolah.xlsx');
    });
    \$('#sek-import-file').on('change', function (e) {
      const file = e.target.files[0]; if (!file) return;
      const reader = new FileReader();
      reader.onload = ev => {
        const wb = XLSX.read(new Uint8Array(ev.target.result), { type: 'array' });
        const m = XLSX.utils.sheet_to_json(wb.Sheets[wb.SheetNames[0]], { header: 1, defval: '' });
        importedRows = [];
        for (let i = 1; i < m.length; i++) {
          const r = m[i];
          if (String(r[0] || '').trim() && String(r[2] || '').trim()) {
            importedRows.push({
              npsn: String(r[0]).trim(), nss: String(r[1] || '').trim(), nama_sekolah: String(r[2]).trim(),
              akreditasi: String(r[3] || '').trim(), tgl_berlaku_akreditasi: String(r[4] || '').trim(),
              no_ijin_operasional: String(r[5] || '').trim(), tgl_berlaku_ijin_operasional: String(r[6] || '').trim(),
              alamat: String(r[7] || '').trim(), no_telepon: String(r[8] || '').trim()
            });
          }
        }
        \$('#sek-import-info').removeClass('hidden').text('Terdeteksi ' + importedRows.length + ' baris data sekolah siap diimpor.');
        \$('#btn-sek-do-import').prop('disabled', importedRows.length === 0);
      };
      reader.readAsArrayBuffer(file);
    });
    \$('#btn-sek-do-import').on('click', () => {
      Simptk.api('sekolah.php?action=import', {
        method: 'POST', data: { rows: JSON.stringify(importedRows) }, loaderText: 'Mengimpor data sekolah...'
      }).done(res => {
        if (res.success) {
          \$('#modal-sek-import').addClass('hidden').removeClass('flex');
          Simptk.toast(res.message, 'success');
          loadSekolah();
        }
      });
    });

    loadSekolah();
    loadChanges();
  }

  // ===================== KEPALA SEKOLAH LOGIC =====================
  if (ROLE === 'kepala_sekolah') {
    let curSekolah = null;
    let ptkOpts = [];

    function loadKsData() {
      $.when(
        Simptk.api('sekolah.php?action=detail', { loaderText: 'Memuat Data Sekolah...' }),
        Simptk.api('sekolah.php?action=ptk_options', { silent: true })
      ).done(function (r1, r2) {
        const s = r1[0].data;
        ptkOpts = r2[0].data || [];
        curSekolah = s;

        const optsHtml = ['<option value="">-- Pilih dari Data PTK --</option>']
          .concat(ptkOpts.map(p => \`<option value="\${p.id}">\${Simptk.esc(p.nama_lengkap)} (\${Simptk.esc(p.nik)})</option>\`)).join('');
        \$('#ks-kepsek, #chg-kepsek').html(optsHtml);

        \$('#ks-npsn').val(s.npsn || '');
        \$('#ks-nss').val(s.nss || '');
        \$('#ks-nama').val(s.nama_sekolah || '');
        \$('#ks-akred').val(s.akreditasi || '');
        \$('#ks-tgl-akred').val(s.tgl_berlaku_akreditasi || '');
        \$('#ks-no-ijin').val(s.no_ijin_operasional || '');
        \$('#ks-tgl-ijin').val(s.tgl_berlaku_ijin_operasional || '');
        \$('#ks-telp').val(s.no_telepon || '');
        \$('#ks-kepsek').val(s.kepala_sekolah_ptk_id || '');
        \$('#ks-alamat').val(s.alamat || '');

        \$('#ks-dok-akred-link').html(s.dokumen_akreditasi_url
          ? \`<a href="\${Simptk.esc(s.dokumen_akreditasi_url)}" target="_blank" class="text-blue-700 font-bold hover:underline">Lihat Dokumen Akreditasi Tersimpan ↗</a>\`
          : '<span class="text-slate-400">Belum diunggah</span>');
        \$('#ks-dok-ijin-link').html(s.dokumen_ijin_operasional_url
          ? \`<a href="\${Simptk.esc(s.dokumen_ijin_operasional_url)}" target="_blank" class="text-blue-700 font-bold hover:underline">Lihat Dokumen Ijin Operasional Tersimpan ↗</a>\`
          : '<span class="text-slate-400">Belum diunggah</span>');

        const locked = Number(s.is_submitted) === 1;
        \$('.ks-field').prop('disabled', locked).toggleClass('bg-slate-100 cursor-not-allowed', locked);
        \$('#ks-draft-buttons').toggleClass('hidden', locked);

        if (locked) {
          \$('#ks-status-banner').html(\`
            <div class="p-4 rounded-2xl bg-blue-900 text-white border-l-4 border-yellow-400 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div>
                <div class="font-extrabold text-sm text-yellow-300">Data Sekolah Sudah Di-Submit &amp; Terkunci</div>
                <div class="text-xs text-blue-100 mt-0.5">Perubahan tidak dapat dilakukan langsung. Gunakan tombol Ajukan Perubahan beserta alasannya untuk disetujui Admin Yayasan.</div>
              </div>
              <button type="button" id="btn-open-ks-change" class="shrink-0 px-4 py-2 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-blue-950 font-extrabold text-xs shadow">
                Ajukan Perubahan Data
              </button>
            </div>
          \`);
        } else {
          \$('#ks-status-banner').html(\`
            <div class="p-4 rounded-2xl bg-yellow-50 border border-yellow-300 text-blue-950 text-xs sm:text-sm">
              <strong>Status: Draft (Belum Submit).</strong> Silakan lengkapi data sekolah, klik <strong>Simpan Draft</strong>, lalu tekan <strong>Submit &amp; Kunci Data</strong> jika seluruh data sudah benar.
            </div>
          \`);
        }
      });
    }

    function loadKsChanges() {
      Simptk.api('sekolah.php?action=changes_list', { silent: true }).done(res => {
        const items = res.data || [];
        \$('#ks-changes-list').html(items.length
          ? items.map(c => renderChangeCard(c, false)).join('')
          : '<div class="text-xs text-slate-400">Belum ada pengajuan perubahan data sekolah.</div>');
      });
    }

    \$('#form-sek-ks').on('submit', function (e) {
      e.preventDefault();
      Simptk.api('sekolah.php?action=save', {
        method: 'POST', data: new FormData(this), loaderText: 'Menyimpan draft sekolah...'
      }).done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadKsData(); } });
    });

    // Dialog Box Warning saat Submit! (Sesuai guideline hal. 1)
    \$('#btn-ks-submit-lock').on('click', function () {
      Simptk.confirmDialog({
        title: 'PERINGATAN — Kunci Data Sekolah?',
        message: 'Apakah Anda yakin ingin melakukan <strong>SUBMIT</strong> data sekolah? <br><br><span class="text-red-600 font-bold">Setelah di-submit, data tidak bisa dilakukan perubahan secara langsung.</span> Jika ingin mengubah di kemudian hari, Anda harus mengajukan perubahan data dengan alasannya ke Admin Yayasan.',
        confirmText: 'Ya, Saya Yakin & Submit',
        type: 'warning',
        onConfirm: () => {
          // Simpan dulu perubahan draft terakhir, baru submit lock
          Simptk.api('sekolah.php?action=save', { method: 'POST', data: new FormData(\$('#form-sek-ks')[0]), silent: true })
            .done(() => {
              Simptk.api('sekolah.php?action=submit_lock', { method: 'POST', loaderText: 'Mengunci data sekolah...' })
                .done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadKsData(); } });
            });
        }
      });
    });

    \$(document).on('click', '#btn-open-ks-change', function () {
      if (!curSekolah) return;
      \$('#form-ks-change')[0].reset();
      \$('#chg-npsn').val(curSekolah.npsn || '');
      \$('#chg-nss').val(curSekolah.nss || '');
      \$('#chg-nama').val(curSekolah.nama_sekolah || '');
      \$('#chg-akred').val(curSekolah.akreditasi || '');
      \$('#chg-tgl-akred').val(curSekolah.tgl_berlaku_akreditasi || '');
      \$('#chg-no-ijin').val(curSekolah.no_ijin_operasional || '');
      \$('#chg-tgl-ijin').val(curSekolah.tgl_berlaku_ijin_operasional || '');
      \$('#chg-telp').val(curSekolah.no_telepon || '');
      \$('#chg-kepsek').val(curSekolah.kepala_sekolah_ptk_id || '');
      \$('#chg-alamat').val(curSekolah.alamat || '');
      \$('#modal-ks-change').removeClass('hidden').addClass('flex');
    });
    \$('.modal-ks-chg-close').on('click', () => \$('#modal-ks-change').addClass('hidden').removeClass('flex'));

    \$('#form-ks-change').on('submit', function (e) {
      e.preventDefault();
      Simptk.api('sekolah.php?action=request_change', {
        method: 'POST', data: new FormData(this), loaderText: 'Mengirim pengajuan perubahan...'
      }).done(res => {
        if (res.success) {
          \$('#modal-ks-change').addClass('hidden').removeClass('flex');
          Simptk.toast(res.message, 'success');
          loadKsChanges();
        }
      });
    });

    loadKsData();
    loadKsChanges();
  }

  // ===================== PTK READ-ONLY LOGIC =====================
  if (ROLE === 'ptk') {
    Simptk.api('sekolah.php?action=detail', { loaderText: 'Memuat data sekolah...' }).done(res => {
      const s = res.data;
      if (!s) return;
      const rows = [
        ['NPSN', s.npsn], ['NSS', s.nss || '-'], ['Nama Sekolah', s.nama_sekolah],
        ['Akreditasi', (s.akreditasi || '-') + (s.tgl_berlaku_akreditasi ? ' (Berlaku s.d. ' + s.tgl_berlaku_akreditasi + ')' : '')],
        ['Nomor Ijin Operasional', (s.no_ijin_operasional || '-') + (s.tgl_berlaku_ijin_operasional ? ' (Berlaku s.d. ' + s.tgl_berlaku_ijin_operasional + ')' : '')],
        ['Kepala Sekolah', s.nama_kepala_sekolah || '-'],
        ['No. Telepon', s.no_telepon || '-'], ['Alamat', s.alamat || '-']
      ];
      \$('#ptk-sekolah-view').html(\`
        <div class="pb-4 border-b border-slate-100 flex items-center justify-between">
          <div>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-yellow-100 text-blue-950">Data Sekolah Naungan</span>
            <h2 class="mt-1.5 text-xl font-extrabold text-blue-950">\${Simptk.esc(s.nama_sekolah)}</h2>
          </div>
        </div>
        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
          \${rows.map(([k, v]) => \`
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
              <div class="text-[11px] font-bold uppercase text-slate-500">\${Simptk.esc(k)}</div>
              <div class="mt-1 font-bold text-blue-950">\${Simptk.esc(v)}</div>
            </div>
          \`).join('')}
        </div>
        <div class="mt-4 flex flex-wrap gap-2">
          \${s.dokumen_akreditasi_url ? \`<a href="\${Simptk.esc(s.dokumen_akreditasi_url)}" target="_blank" class="px-4 py-2 rounded-xl bg-blue-900 text-white font-bold text-xs">Unduh Dokumen Akreditasi ↗</a>\` : ''}
          \${s.dokumen_ijin_operasional_url ? \`<a href="\${Simptk.esc(s.dokumen_ijin_operasional_url)}" target="_blank" class="px-4 py-2 rounded-xl bg-yellow-400 text-blue-950 font-bold text-xs">Unduh Dokumen Ijin Operasional ↗</a>\` : ''}
        </div>
      \`);
    });
  }
});
</script>
HTML;
