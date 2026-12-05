<?php
declare(strict_types=1);

$role = Auth::role();
?>

<!-- Tab Bar 3 Sub-Modul Pengajuan -->
<div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-3 mb-5 flex flex-wrap items-center justify-between gap-2">
  <div class="flex flex-wrap gap-2">
    <?php if ($role !== 'ptk'): ?>
      <button type="button" data-sub="tambah_ptk" class="pgj-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-900 text-white shadow-sm transition">
        1. Tambah PTK
      </button>
      <button type="button" data-sub="dapodik" class="pgj-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-50 text-blue-900 hover:bg-yellow-100 transition">
        2. Tambah PTK ke DAPODIK
      </button>
    <?php endif; ?>
    <button type="button" data-sub="perbaikan" class="pgj-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold <?= $role === 'ptk' ? 'bg-blue-900 text-white shadow-sm' : 'bg-blue-50 text-blue-900 hover:bg-yellow-100' ?> transition">
      <?= $role === 'ptk' ? 'Pengajuan Perbaikan SK' : '3. Perbaikan SK' ?>
    </button>
  </div>

  <?php if ($role === 'admin'): ?>
    <select id="pgj-admin-sekolah" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold bg-white min-w-[200px]">
      <option value="0">-- Semua Sekolah --</option>
    </select>
  <?php endif; ?>
</div>

<?php if ($role !== 'ptk'): ?>
<!-- ==================== SUB 1: PENGAJUAN TAMBAH PTK ==================== -->
<div id="pgj-sub-tambah_ptk" class="pgj-panel space-y-4">
  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
    <div class="p-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="text-base font-extrabold text-blue-950">Pengajuan Tambah PTK Baru</h2>
        <p class="text-xs text-slate-500">
          <?= $role === 'admin'
            ? 'Centang pengajuan untuk Disetujui (otomatis masuk Data PTK & antrean SK 0 Tahun) atau Ditolak (sekolah dapat mengedit ulang).'
            : 'Ajukan PTK baru beserta surat pengajuan. Jika ditolak Admin, Anda dapat mengedit lalu mengajukan ulang.' ?>
        </p>
      </div>
      <?php if ($role === 'kepala_sekolah'): ?>
        <button type="button" id="btn-add-tptk" class="px-4 py-2 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold text-xs border-b-4 border-yellow-400 shadow">
          + Ajukan Tambah PTK
        </button>
      <?php else: ?>
        <div class="flex flex-wrap items-center gap-2">
          <input type="text" id="tptk-admin-note" placeholder="Catatan admin (opsional)..." class="px-3 py-1.5 rounded-xl border border-slate-300 text-xs w-52">
          <button type="button" id="btn-tptk-approve" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs">✓ Setujui Terpilih</button>
          <button type="button" id="btn-tptk-reject" class="px-3.5 py-1.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold text-xs">✕ Tolak Terpilih</button>
        </div>
      <?php endif; ?>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs border-collapse">
        <thead>
          <tr class="bg-blue-50/70 text-blue-950 font-extrabold uppercase border-b border-blue-100">
            <?php if ($role === 'admin'): ?>
              <th class="p-3 w-10 text-center"><input type="checkbox" id="tptk-chk-all" class="w-4 h-4 accent-blue-900"></th>
            <?php endif; ?>
            <th class="p-3">Calon PTK &amp; Sekolah</th>
            <th class="p-3">NIK / TTL / HP</th>
            <th class="p-3">Berkas</th>
            <th class="p-3">Status &amp; Catatan</th>
            <th class="p-3 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody id="tptk-tbody" class="divide-y divide-slate-100"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- ==================== SUB 2: TAMBAH PTK KE DAPODIK ==================== -->
<div id="pgj-sub-dapodik" class="pgj-panel hidden space-y-4">
  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
    <div class="p-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="text-base font-extrabold text-blue-950">Pengajuan Tambah PTK ke DAPODIK (Format Verval PTK)</h2>
        <p class="text-xs text-slate-500">
          <?= $role === 'admin'
            ? 'Tampilan kolom-kolom lengkap siap salin / ekspor Excel untuk input Verval PTK DAPODIK.'
            : 'Isi format Verval PTK, unggah Surat Permohonan dan SKPBM 3 tahun terakhir (compress maksimal 1 MB).' ?>
        </p>
      </div>
      <div class="flex flex-wrap gap-2">
        <?php if ($role === 'admin'): ?>
          <button type="button" id="btn-exp-dapodik" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow">
            Export Excel Verval PTK
          </button>
        <?php else: ?>
          <button type="button" id="btn-add-dapodik" class="px-4 py-2 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold text-xs border-b-4 border-yellow-400 shadow">
            + Ajukan ke DAPODIK
          </button>
        <?php endif; ?>
      </div>
    </div>

    <!-- Tabel Kolom-Kolom Verval PTK -->
    <div class="overflow-x-auto">
      <table class="w-full text-left text-[11px] border-collapse whitespace-nowrap">
        <thead>
          <tr class="bg-blue-50/70 text-blue-950 font-extrabold uppercase border-b border-blue-100">
            <th class="p-2.5">#</th>
            <th class="p-2.5">Sekolah</th>
            <th class="p-2.5">NIK</th>
            <th class="p-2.5">Nama PTK</th>
            <th class="p-2.5">L/P</th>
            <th class="p-2.5">TTL</th>
            <th class="p-2.5">Ibu Kandung</th>
            <th class="p-2.5">Agama</th>
            <th class="p-2.5">Alamat Lengkap</th>
            <th class="p-2.5">HP / Email</th>
            <th class="p-2.5">Jenis PTK / Kepegawaian</th>
            <th class="p-2.5">SK &amp; TMT Pengangkatan</th>
            <th class="p-2.5">Berkas (Surat &amp; SKPBM)</th>
            <th class="p-2.5">Status</th>
            <th class="p-2.5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody id="dapodik-tbody" class="divide-y divide-slate-100"></tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- ==================== SUB 3: PERBAIKAN SK (SEMUA ROLE) ==================== -->
<div id="pgj-sub-perbaikan" class="pgj-panel <?= $role !== 'ptk' ? 'hidden' : '' ?> space-y-5">
  <?php if ($role === 'ptk' || $role === 'kepala_sekolah'): ?>
  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-5">
    <h2 class="text-base font-extrabold text-blue-950">Ajukan Permohonan Perbaikan SK</h2>
    <p class="text-xs text-slate-500 mt-0.5">Unggah berkas SK yang salah (maksimal <strong>1 MB</strong>) beserta alasan perbaikannya.</p>

    <form id="form-perbaikan-sk" class="mt-4 grid grid-cols-1 md:grid-cols-12 gap-4 items-end" enctype="multipart/form-data">
      <div class="md:col-span-4">
        <label class="block text-xs font-bold text-blue-950 mb-1">Pilih SK yang Salah (Opsional)</label>
        <select name="sk_asal_id" id="pb-sk-asal" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white"></select>
      </div>
      <div class="md:col-span-4">
        <label class="block text-xs font-bold text-blue-950 mb-1">Upload SK Salah (PDF/Gambar, maks. 1 MB) *</label>
        <input type="file" name="file_sk_salah" id="pb-file" required accept=".pdf,.jpg,.jpeg,.png,.webp"
               class="w-full text-xs border border-slate-300 rounded-xl p-1.5">
      </div>
      <div class="md:col-span-4">
        <label class="block text-xs font-bold text-blue-950 mb-1">Alasan Perbaikan *</label>
        <input type="text" name="alasan_perbaikan" id="pb-alasan" required placeholder="Contoh: Salah ejaan gelar / tanggal lahir..."
               class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
      </div>
      <div class="md:col-span-12 flex justify-end">
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold text-xs border-b-4 border-yellow-400 shadow">
          Kirim Permohonan Perbaikan SK
        </button>
      </div>
    </form>
  </div>
  <?php endif; ?>

  <div class="bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 font-extrabold text-sm text-blue-950">
      <?= $role === 'admin' ? 'Daftar Pengajuan Perbaikan SK Masuk' : ($role === 'kepala_sekolah' ? 'Approval & Riwayat Perbaikan SK Sekolah' : 'Riwayat Permohonan Perbaikan SK Anda') ?>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs border-collapse">
        <thead>
          <tr class="bg-blue-50/70 text-blue-950 font-extrabold uppercase border-b border-blue-100">
            <th class="p-3">PTK &amp; Sekolah</th>
            <th class="p-3">Alasan Perbaikan</th>
            <th class="p-3">File SK Salah</th>
            <th class="p-3">Status &amp; SK Baru</th>
            <th class="p-3 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody id="perbaikan-tbody" class="divide-y divide-slate-100"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- ==================== MODAL KEPSEK: TAMBAH PTK ==================== -->
<?php if ($role === 'kepala_sekolah'): ?>
<div id="modal-tptk" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
  <div class="fixed inset-0 bg-blue-950/60 backdrop-blur-[2px] modal-tptk-close"></div>
  <div class="relative bg-white rounded-2xl shadow-2xl max-w-3xl w-full p-6 border-t-4 border-yellow-400 z-10 max-h-[92vh] overflow-y-auto">
    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
      <h3 id="modal-tptk-title" class="text-base font-extrabold text-blue-950">Form Pengajuan Tambah PTK</h3>
      <button type="button" class="modal-tptk-close text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form id="form-tptk" class="mt-4 space-y-3 text-xs" enctype="multipart/form-data">
      <input type="hidden" name="id" id="tp-id" value="0">
      <input type="hidden" name="do_submit" id="tp-do-submit" value="0">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
        <div><label class="block font-bold text-blue-950 mb-1">NIK *</label><input type="text" name="nik" id="tp-nik" required class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono"></div>
        <div class="sm:col-span-2"><label class="block font-bold text-blue-950 mb-1">Nama PTK *</label><input type="text" name="nama_ptk" id="tp-nama" required class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">Tempat Lahir</label><input type="text" name="tempat_lahir" id="tp-tmp" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">Tanggal Lahir</label><input type="date" name="tanggal_lahir" id="tp-tgl" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">TMT Usulan</label><input type="date" name="tmt" id="tp-tmt" value="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">Pendidikan</label><select name="pendidikan_id" id="tp-pend" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select></div>
        <div><label class="block font-bold text-blue-950 mb-1">Universitas</label><select name="universitas_id" id="tp-univ" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select></div>
        <div><label class="block font-bold text-blue-950 mb-1">Prodi</label><select name="prodi_id" id="tp-prodi" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select></div>
        <div><label class="block font-bold text-blue-950 mb-1">Tupoksi</label><select name="tupoksi_id" id="tp-tup" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select></div>
        <div><label class="block font-bold text-blue-950 mb-1">Status Kepegawaian</label><select name="status_kepegawaian_id" id="tp-stpeg" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select></div>
        <div><label class="block font-bold text-blue-950 mb-1">Nama Bank</label><select name="bank_id" id="tp-bank" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select></div>
        <div><label class="block font-bold text-blue-950 mb-1">No. Rekening</label><input type="text" name="no_rekening" id="tp-rek" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono"></div>
        <div><label class="block font-bold text-blue-950 mb-1">No. HP Aktif</label><input type="text" name="no_hp_aktif" id="tp-hpa" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">No. HP WA</label><input type="text" name="no_hp_wa" id="tp-hpw" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div class="sm:col-span-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div><label class="block font-bold text-blue-950 mb-1">Alamat Rumah</label><textarea name="alamat_kk" id="tp-akk" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-300"></textarea></div>
          <div><label class="block font-bold text-blue-950 mb-1">Alamat Domisili</label><textarea name="alamat_domisili" id="tp-adom" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-300"></textarea></div>
        </div>
        <div><label class="block font-bold text-blue-950 mb-1">Upload Foto (maks 2 MB)</label><input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp" class="w-full border border-slate-300 rounded-xl p-1.5"></div>
        <div class="sm:col-span-2"><label class="block font-bold text-blue-950 mb-1">Upload Surat Pengajuan (PDF/Gambar, maks 2 MB) *</label><input type="file" name="surat_pengajuan" accept=".pdf,.jpg,.jpeg,.png,.webp" class="w-full border border-slate-300 rounded-xl p-1.5"></div>
      </div>
      <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
        <button type="button" class="modal-tptk-close px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-semibold">Batal</button>
        <button type="button" id="btn-tp-save" class="px-4 py-2 rounded-xl bg-blue-900 text-white font-bold">Save Draft</button>
        <button type="button" id="btn-tp-submit" class="px-5 py-2 rounded-xl bg-yellow-400 text-blue-950 font-extrabold border-b-4 border-blue-900">Save &amp; Submit</button>
      </div>
    </form>
  </div>
</div>

<!-- ==================== MODAL KEPSEK: TAMBAH PTK KE DAPODIK ==================== -->
<div id="modal-dapodik" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
  <div class="fixed inset-0 bg-blue-950/60 backdrop-blur-[2px] modal-dp-close"></div>
  <div class="relative bg-white rounded-2xl shadow-2xl max-w-4xl w-full p-6 border-t-4 border-yellow-400 z-10 max-h-[92vh] overflow-y-auto">
    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
      <h3 class="text-base font-extrabold text-blue-950">Form Verval PTK — Tambah PTK ke DAPODIK</h3>
      <button type="button" class="modal-dp-close text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form id="form-dapodik" class="mt-4 space-y-3 text-xs" enctype="multipart/form-data">
      <input type="hidden" name="id" id="dp-id" value="0">
      <input type="hidden" name="do_submit" id="dp-do-submit" value="0">

      <div class="p-3 rounded-xl bg-blue-50 border border-blue-100">
        <label class="block font-bold text-blue-950 mb-1">Isi Otomatis dari Data PTK Sekolah (Opsional):</label>
        <select name="ptk_id" id="dp-pick-ptk" class="w-full px-3 py-2 rounded-xl border border-blue-200 bg-white"></select>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
        <div><label class="block font-bold text-blue-950 mb-1">NIK *</label><input type="text" name="nik" id="dp-nik" required class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono"></div>
        <div><label class="block font-bold text-blue-950 mb-1">Nama PTK *</label><input type="text" name="nama_ptk" id="dp-nama" required class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">Jenis Kelamin</label><select name="jenis_kelamin" id="dp-jk" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"><option value="L">Laki-laki (L)</option><option value="P">Perempuan (P)</option></select></div>
        <div><label class="block font-bold text-blue-950 mb-1">Tempat Lahir</label><input type="text" name="tempat_lahir" id="dp-tmp" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">Tanggal Lahir</label><input type="date" name="tanggal_lahir" id="dp-tgl" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">Nama Ibu Kandung *</label><input type="text" name="nama_ibu_kandung" id="dp-ibu" required class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">Agama</label><input type="text" name="agama" id="dp-agama" value="Islam" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">Kewarganegaraan</label><input type="text" name="kewarganegaraan" id="dp-wn" value="Indonesia" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">Status Perkawinan</label><select name="status_perkawinan" id="dp-kawin" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"><option>Kawin</option><option>Belum Kawin</option><option>Cerai Hidup</option><option>Cerai Mati</option></select></div>
        <div class="sm:col-span-2"><label class="block font-bold text-blue-950 mb-1">Alamat Jalan</label><input type="text" name="alamat_jalan" id="dp-alamat" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">RT / RW</label><input type="text" name="rt_rw" id="dp-rtrw" placeholder="001/002" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">Desa / Kelurahan</label><input type="text" name="desa_kelurahan" id="dp-desa" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">Kecamatan</label><input type="text" name="kecamatan" id="dp-kec" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">Kabupaten / Kota</label><input type="text" name="kabupaten_kota" id="dp-kab" value="Kota Surabaya" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">Kode Pos</label><input type="text" name="kode_pos" id="dp-pos" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">No. HP</label><input type="text" name="no_hp" id="dp-hp" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">Email</label><input type="email" name="email" id="dp-email" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">Jenis PTK</label><input type="text" name="jenis_ptk" id="dp-jptk" placeholder="Guru Mapel / Tenaga Adm" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">Status Kepegawaian</label><input type="text" name="status_kepegawaian" id="dp-stpeg" placeholder="GTY / PTY / Honor Sekolah" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">No. SK Pengangkatan</label><input type="text" name="sk_pengangkatan" id="dp-sk" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">TMT Pengangkatan</label><input type="date" name="tmt_pengangkatan" id="dp-tmt" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">Lembaga Pengangkat</label><input type="text" name="lembaga_pengangkat" id="dp-lemb" value="Yayasan Wachid Hasyim Surabaya" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">Sumber Gaji</label><input type="text" name="sumber_gaji" id="dp-gaji" value="Yayasan" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div class="sm:col-span-3 grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-100">
          <div><label class="block font-bold text-blue-950 mb-1">Upload Surat Permohonan (maks 2 MB) *</label><input type="file" name="surat_permohonan" accept=".pdf,.jpg,.jpeg,.png,.webp" class="w-full border border-slate-300 rounded-xl p-1.5"></div>
          <div><label class="block font-bold text-red-700 mb-1">Upload SKPBM 3 Tahun Terakhir — Compress Maksimal 1 MB *</label><input type="file" name="skpbm" id="dp-skpbm-file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="w-full border border-red-300 rounded-xl p-1.5"></div>
        </div>
      </div>

      <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
        <button type="button" class="modal-dp-close px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-semibold">Batal</button>
        <button type="button" id="btn-dp-save" class="px-4 py-2 rounded-xl bg-blue-900 text-white font-bold">Save Draft</button>
        <button type="button" id="btn-dp-submit" class="px-5 py-2 rounded-xl bg-yellow-400 text-blue-950 font-extrabold border-b-4 border-blue-900">Save &amp; Submit</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- ==================== MODAL ADMIN: GENERATE SK PERBAIKAN ==================== -->
<?php if ($role === 'admin'): ?>
<div id="modal-pb-gen" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
  <div class="fixed inset-0 bg-blue-950/60 backdrop-blur-[2px] modal-pb-close"></div>
  <div class="relative bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 border-t-4 border-yellow-400 z-10">
    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
      <h3 class="text-base font-extrabold text-blue-950">Generate SK Perbaikan</h3>
      <button type="button" class="modal-pb-close text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form id="form-pb-gen" class="mt-4 space-y-3 text-xs">
      <input type="hidden" name="id" id="pbg-id" value="0">
      <div id="pbg-info" class="p-3 rounded-xl bg-blue-50 border border-blue-100 text-blue-950 font-bold"></div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-bold text-blue-950 mb-1">Pilih Tahun Kop *</label>
          <input type="number" name="tahun_kop" id="pbg-tahun" value="<?= date('Y') ?>" min="1990" max="2100" required class="w-full px-3 py-2 rounded-xl border border-slate-300 font-bold">
        </div>
        <div>
          <label class="block font-bold text-blue-950 mb-1">Format Kop Surat</label>
          <select name="kop_surat_id" id="pbg-kop" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white"></select>
        </div>
      </div>
      <div class="grid grid-cols-3 gap-2">
        <div class="col-span-2"><label class="block font-bold text-blue-950 mb-1">Format Nomor SK *</label><input type="text" name="format_nomor" value="{NO}/SK-REV/YWH/<?= date('Y') ?>" required class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono"></div>
        <div><label class="block font-bold text-blue-950 mb-1">Nomor Urut</label><input type="number" name="nomor_urut" value="1" min="1" required class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono font-bold"></div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="block font-bold text-blue-950 mb-1">TMT SK *</label><input type="date" name="tmt_sk" value="<?= date('Y-m-d') ?>" required class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
        <div><label class="block font-bold text-blue-950 mb-1">TST SK</label><input type="date" name="tst_sk" class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
      </div>
      <div><label class="block font-bold text-blue-950 mb-1">Catatan Admin</label><input type="text" name="catatan_admin" placeholder="SK perbaikan telah diterbitkan..." class="w-full px-3 py-2 rounded-xl border border-slate-300"></div>
      <div class="pt-2 flex justify-end gap-2">
        <button type="button" class="modal-pb-close px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-semibold">Batal</button>
        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-900 text-white font-bold border-b-4 border-yellow-400">Generate SK Baru</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php
$roleJs = json_encode($role);
$pageScript = <<<HTML
<script>
$(function () {
  const ROLE = {$roleJs};
  let INIT = {};
  let tptkList = [];
  let dapodikList = [];

  function fillSel(\$el, list, ph, key = 'nama') {
    \$el.html(['<option value="">' + ph + '</option>'].concat((list || []).map(x => \`<option value="\${x.id}">\${Simptk.esc(x[key])}</option>\`)).join(''));
  }

  function loadInit(cb) {
    Simptk.api('pengajuan.php?action=init', { silent: true }).done(res => {
      INIT = res.data || {};
      if (ROLE === 'admin') {
        fillSel(\$('#pgj-admin-sekolah'), INIT.sekolah, '-- Semua Sekolah --', 'nama_sekolah');
        \$('#pgj-admin-sekolah option:first').val('0');
        const kopOpts = ['<option value="0">-- Otomatis sesuai Tahun --</option>']
          .concat((INIT.kop_surat || []).map(k => \`<option value="\${k.id}">\${Simptk.esc(k.nama_kop)} (\${k.tahun_awal}-\${k.tahun_akhir})</option>\`)).join('');
        \$('#pbg-kop').html(kopOpts);
      }
      if (ROLE === 'kepala_sekolah') {
        fillSel(\$('#tp-pend'), INIT.pendidikan, '-- Pendidikan --');
        fillSel(\$('#tp-univ'), INIT.universitas, '-- Universitas --');
        fillSel(\$('#tp-prodi'), INIT.prodi, '-- Prodi --');
        fillSel(\$('#tp-tup'), INIT.tupoksi, '-- Tupoksi --');
        fillSel(\$('#tp-stpeg'), INIT.status_kepegawaian, '-- Status Pegawai --');
        fillSel(\$('#tp-bank'), INIT.bank, '-- Bank --');
        const pOpts = ['<option value="">-- Isi manual atau pilih PTK sekolah --</option>']
          .concat((INIT.school_ptks || []).map(p => \`<option value="\${p.id}">\${Simptk.esc(p.nama_ptk)} (\${Simptk.esc(p.nik)})</option>\`)).join('');
        \$('#dp-pick-ptk').html(pOpts);
      }
      if (ROLE === 'ptk' || ROLE === 'kepala_sekolah') {
        const skOpts = ['<option value="">-- Pilih SK (opsional) --</option>']
          .concat((INIT.my_sks || []).map(s => \`<option value="\${s.id}">\${Simptk.esc(s.nomor_sk)} (\${Simptk.esc(s.jenis_sk)})</option>\`)).join('');
        \$('#pb-sk-asal').html(skOpts);
      }
      if (typeof cb === 'function') cb();
    });
  }

  function badgeSt(st) {
    const map = {
      draft: 'bg-slate-200 text-slate-700', submitted: 'bg-yellow-100 text-yellow-800',
      submitted_ptk: 'bg-yellow-100 text-yellow-800', approved_kepsek: 'bg-blue-100 text-blue-900',
      diproses: 'bg-blue-100 text-blue-900', disetujui: 'bg-emerald-100 text-emerald-800',
      selesai: 'bg-emerald-100 text-emerald-800', sk_terbit: 'bg-blue-900 text-yellow-300',
      ditolak: 'bg-red-100 text-red-700', rejected_kepsek: 'bg-red-100 text-red-700', rejected_admin: 'bg-red-100 text-red-700'
    };
    return \`<span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase \${map[st] || 'bg-slate-100'}">\${Simptk.esc(st.replace(/_/g, ' '))}</span>\`;
  }

  // -------- LOADERS --------
  function loadTambahPtk() {
    if (ROLE === 'ptk') return;
    Simptk.api('pengajuan.php', { data: { action: 'tambah_ptk_list', sekolah_id: \$('#pgj-admin-sekolah').val() || 0 }, loaderText: 'Memuat pengajuan Tambah PTK...' })
      .done(res => {
        tptkList = res.data || [];
        \$('#tptk-tbody').html(tptkList.length ? tptkList.map(r => {
          const d = r.data_ptk || {};
          const canEdit = ROLE === 'kepala_sekolah' && (r.status === 'draft' || r.status === 'ditolak');
          const adminChk = ROLE === 'admin'
            ? \`<td class="p-3 text-center">\${r.status === 'submitted' ? \`<input type="checkbox" class="tptk-chk w-4 h-4 accent-blue-900" value="\${r.id}">\` : '—'}</td>\`
            : '';

          let aksi = '';
          if (canEdit) {
            aksi = \`<button type="button" class="btn-tptk-edit px-3 py-1 rounded-lg bg-yellow-100 hover:bg-yellow-200 text-blue-950 font-bold" data-id="\${r.id}">Edit / Ajukan Ulang</button>\`;
          } else if (r.status === 'disetujui') {
            aksi = r.sk0_id
              ? \`<a href="\${Simptk.baseUrl}/print.php?type=sk_tugas&id=\${r.sk0_id}" target="_blank" class="px-3 py-1 rounded-lg bg-blue-900 text-yellow-300 font-bold">Lihat SK 0 Thn ↗</a>\`
              : \`<a href="\${Simptk.baseUrl}/index.php?page=sk_tugas" class="px-3 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 font-bold">Cek di SK 0 Tahun →</a>\`;
          } else {
            aksi = '<span class="text-slate-400">Menunggu proses</span>';
          }

          return \`
            <tr class="hover:bg-blue-50/40">
              \${adminChk}
              <td class="p-3"><div class="font-extrabold text-blue-950">\${Simptk.esc(d.nama_ptk || '-')}</div><div class="text-[11px] text-slate-500">\${Simptk.esc(r.nama_sekolah)}</div></td>
              <td class="p-3 font-mono text-[11px]"><div>\${Simptk.esc(d.nik || '-')}</div><div class="text-slate-500">\${Simptk.esc(d.tempat_lahir || '-')}, \${Simptk.esc(d.tanggal_lahir || '-')} • \${Simptk.esc(d.no_hp_aktif || '-')}</div></td>
              <td class="p-3 space-y-1">
                \${r.surat_url ? \`<div><a href="\${Simptk.esc(r.surat_url)}" target="_blank" class="text-blue-700 font-bold hover:underline">Surat Pengajuan ↗</a></div>\` : '<span class="text-slate-400">Belum ada surat</span>'}
                \${r.foto_url ? \`<div><a href="\${Simptk.esc(r.foto_url)}" target="_blank" class="text-blue-700 hover:underline">Lihat Foto ↗</a></div>\` : ''}
              </td>
              <td class="p-3">\${badgeSt(r.status)}\${r.catatan_admin ? '<div class="text-[10px] text-red-600 mt-1">' + Simptk.esc(r.catatan_admin) + '</div>' : ''}</td>
              <td class="p-3 text-right">\${aksi}</td>
            </tr>
          \`;
        }).join('') : '<tr><td colspan="6" class="p-8 text-center text-slate-400">Belum ada pengajuan Tambah PTK.</td></tr>');
      });
  }

  function loadDapodik() {
    if (ROLE === 'ptk') return;
    Simptk.api('pengajuan.php', { data: { action: 'dapodik_list', sekolah_id: \$('#pgj-admin-sekolah').val() || 0 }, loaderText: 'Memuat pengajuan DAPODIK...' })
      .done(res => {
        dapodikList = res.data || [];
        \$('#dapodik-tbody').html(dapodikList.length ? dapodikList.map((r, i) => {
          const v = r.verval || {};
          const aksi = ROLE === 'admin' ? \`
            <select class="dp-admin-st px-2 py-1 rounded border border-slate-300 bg-white text-[11px] font-bold" data-id="\${r.id}">
              <option value="">Ubah Status...</option>
              <option value="diproses">Diproses</option>
              <option value="selesai">Selesai (Masuk DAPODIK)</option>
              <option value="ditolak">Tolak</option>
            </select>
          \` : ((r.status === 'draft' || r.status === 'ditolak')
                ? \`<button type="button" class="btn-dp-edit px-2.5 py-1 rounded bg-yellow-100 text-blue-950 font-bold" data-id="\${r.id}">Edit</button>\`
                : '<span class="text-slate-400">Terkirim</span>');

          return \`
            <tr class="hover:bg-blue-50/40">
              <td class="p-2.5">\${i + 1}</td>
              <td class="p-2.5 font-bold text-blue-950">\${Simptk.esc(r.nama_sekolah)}</td>
              <td class="p-2.5 font-mono">\${Simptk.esc(v.nik || '-')}</td>
              <td class="p-2.5 font-bold">\${Simptk.esc(v.nama_ptk || '-')}</td>
              <td class="p-2.5">\${Simptk.esc(v.jenis_kelamin || '-')}</td>
              <td class="p-2.5">\${Simptk.esc((v.tempat_lahir || '-') + ', ' + (v.tanggal_lahir || '-'))}</td>
              <td class="p-2.5">\${Simptk.esc(v.nama_ibu_kandung || '-')}</td>
              <td class="p-2.5">\${Simptk.esc(v.agama || '-')}</td>
              <td class="p-2.5">\${Simptk.esc([v.alamat_jalan, v.rt_rw, v.desa_kelurahan, v.kecamatan, v.kabupaten_kota].filter(Boolean).join(', ') || '-')}</td>
              <td class="p-2.5">\${Simptk.esc((v.no_hp || '-') + ' / ' + (v.email || '-'))}</td>
              <td class="p-2.5">\${Simptk.esc((v.jenis_ptk || '-') + ' / ' + (v.status_kepegawaian || '-'))}</td>
              <td class="p-2.5">\${Simptk.esc((v.sk_pengangkatan || '-') + ' (' + (v.tmt_pengangkatan || '-') + ')')}</td>
              <td class="p-2.5 space-x-2">
                \${r.surat_url ? \`<a href="\${Simptk.esc(r.surat_url)}" target="_blank" class="text-blue-700 font-bold underline">Surat ↗</a>\` : '-'}
                \${r.skpbm_url ? \`<a href="\${Simptk.esc(r.skpbm_url)}" target="_blank" class="text-emerald-700 font-bold underline">SKPBM ↗</a>\` : ''}
              </td>
              <td class="p-2.5">\${badgeSt(r.status)}</td>
              <td class="p-2.5 text-right">\${aksi}</td>
            </tr>
          \`;
        }).join('') : '<tr><td colspan="15" class="p-8 text-center text-slate-400">Belum ada pengajuan Tambah PTK ke DAPODIK.</td></tr>');
      });
  }

  function loadPerbaikan() {
    Simptk.api('pengajuan.php', { data: { action: 'perbaikan_list', sekolah_id: \$('#pgj-admin-sekolah').val() || 0 }, loaderText: 'Memuat Perbaikan SK...' })
      .done(res => {
        const items = res.data || [];
        \$('#perbaikan-tbody').html(items.length ? items.map(r => {
          let aksi = '';
          if (ROLE === 'kepala_sekolah' && r.status === 'submitted_ptk') {
            aksi = \`
              <button type="button" class="btn-pb-ks px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-bold" data-id="\${r.id}" data-dec="approved_kepsek">Approve</button>
              <button type="button" class="btn-pb-ks px-2.5 py-1 rounded-lg bg-red-600 text-white font-bold" data-id="\${r.id}" data-dec="rejected_kepsek">Tolak</button>
            \`;
          } else if (ROLE === 'admin' && r.status === 'approved_kepsek') {
            aksi = \`
              <button type="button" class="btn-pb-gen px-3 py-1 rounded-lg bg-blue-900 text-yellow-300 font-bold" data-id="\${r.id}" data-nama="\${Simptk.esc(r.nama_gelar)}" data-als="\${Simptk.esc(r.alasan_perbaikan)}">Generate SK</button>
              <button type="button" class="btn-pb-rej px-2.5 py-1 rounded-lg bg-red-50 text-red-700 font-bold" data-id="\${r.id}">Tolak</button>
            \`;
          } else if (r.sk_baru_id) {
            aksi = \`<a href="\${Simptk.baseUrl}/print.php?type=sk_tugas&id=\${r.sk_baru_id}" target="_blank" class="px-3 py-1 rounded-lg bg-yellow-400 text-blue-950 font-extrabold">\${ROLE === 'admin' ? 'Cetak SK Resmi ↗' : 'Lihat SK Baru (SPECIMEN) ↗'}</a>\`;
          } else {
            aksi = '<span class="text-slate-400">—</span>';
          }

          return \`
            <tr class="hover:bg-blue-50/40">
              <td class="p-3"><div class="font-extrabold text-blue-950">\${Simptk.esc(r.nama_gelar)}</div><div class="text-[11px] text-slate-500">\${Simptk.esc(r.nama_sekolah)}</div></td>
              <td class="p-3">\${Simptk.esc(r.alasan_perbaikan)}\${r.sk_asal_nomor ? '<div class="text-[10px] font-mono text-slate-500">SK Asal: ' + Simptk.esc(r.sk_asal_nomor) + '</div>' : ''}</td>
              <td class="p-3">\${r.file_sk_salah_url ? \`<a href="\${Simptk.esc(r.file_sk_salah_url)}" target="_blank" class="text-blue-700 font-bold hover:underline">Lihat SK Salah ↗</a>\` : '-'}</td>
              <td class="p-3">\${badgeSt(r.status)}\${r.sk_baru_nomor ? '<div class="text-[10px] font-mono font-bold text-blue-900 mt-1">' + Simptk.esc(r.sk_baru_nomor) + '</div>' : ''}</td>
              <td class="p-3 text-right whitespace-nowrap space-x-1">\${aksi}</td>
            </tr>
          \`;
        }).join('') : '<tr><td colspan="5" class="p-8 text-center text-slate-400">Belum ada pengajuan Perbaikan SK.</td></tr>');
      });
  }

  // Tab switch
  let activeSub = ROLE === 'ptk' ? 'perbaikan' : 'tambah_ptk';
  \$('.pgj-tab').on('click', function () {
    activeSub = \$(this).data('sub');
    \$('.pgj-tab').removeClass('bg-blue-900 text-white shadow-sm').addClass('bg-blue-50 text-blue-900 hover:bg-yellow-100');
    \$(this).addClass('bg-blue-900 text-white shadow-sm').removeClass('bg-blue-50 text-blue-900 hover:bg-yellow-100');
    \$('.pgj-panel').addClass('hidden');
    \$('#pgj-sub-' + activeSub).removeClass('hidden');
    if (activeSub === 'tambah_ptk') loadTambahPtk();
    if (activeSub === 'dapodik') loadDapodik();
    if (activeSub === 'perbaikan') loadPerbaikan();
  });

  \$('#pgj-admin-sekolah').on('change', () => {
    if (activeSub === 'tambah_ptk') loadTambahPtk();
    if (activeSub === 'dapodik') loadDapodik();
    if (activeSub === 'perbaikan') loadPerbaikan();
  });

  // -------- KEPSEK HANDLERS --------
  if (ROLE === 'kepala_sekolah') {
    \$('#btn-add-tptk').on('click', () => {
      \$('#form-tptk')[0].reset();
      \$('#tp-id').val(0);
      \$('#modal-tptk-title').text('Form Pengajuan Tambah PTK Baru');
      \$('#modal-tptk').removeClass('hidden').addClass('flex');
    });
    \$('.modal-tptk-close').on('click', () => \$('#modal-tptk').addClass('hidden').removeClass('flex'));

    \$('#tptk-tbody').on('click', '.btn-tptk-edit', function () {
      const r = tptkList.find(x => Number(x.id) === Number(\$(this).data('id')));
      if (!r) return;
      const d = r.data_ptk || {};
      \$('#form-tptk')[0].reset();
      \$('#tp-id').val(r.id);
      \$('#tp-nik').val(d.nik || ''); \$('#tp-nama').val(d.nama_ptk || '');
      \$('#tp-tmp').val(d.tempat_lahir || ''); \$('#tp-tgl').val(d.tanggal_lahir || '');
      \$('#tp-tmt').val(d.tmt || ''); \$('#tp-pend').val(d.pendidikan_id || '');
      \$('#tp-univ').val(d.universitas_id || ''); \$('#tp-prodi').val(d.prodi_id || '');
      \$('#tp-tup').val(d.tupoksi_id || ''); \$('#tp-stpeg').val(d.status_kepegawaian_id || '');
      \$('#tp-bank').val(d.bank_id || ''); \$('#tp-rek').val(d.no_rekening || '');
      \$('#tp-hpa').val(d.no_hp_aktif || ''); \$('#tp-hpw').val(d.no_hp_wa || '');
      \$('#tp-akk').val(d.alamat_kk || ''); \$('#tp-adom').val(d.alamat_domisili || '');
      \$('#modal-tptk-title').text('Edit / Perbaiki Pengajuan Tambah PTK');
      \$('#modal-tptk').removeClass('hidden').addClass('flex');
    });

    function saveTambahPtk(doSubmit) {
      \$('#tp-do-submit').val(doSubmit ? 1 : 0);
      Simptk.api('pengajuan.php?action=tambah_ptk_save', { method: 'POST', data: new FormData(\$('#form-tptk')[0]), loaderText: 'Menyimpan pengajuan...' })
        .done(res => { if (res.success) { \$('#modal-tptk').addClass('hidden').removeClass('flex'); Simptk.toast(res.message, 'success'); loadTambahPtk(); } });
    }
    \$('#btn-tp-save').on('click', () => saveTambahPtk(false));
    \$('#btn-tp-submit').on('click', () => saveTambahPtk(true));

    // DAPODIK
    \$('#btn-add-dapodik').on('click', () => { \$('#form-dapodik')[0].reset(); \$('#dp-id').val(0); \$('#modal-dapodik').removeClass('hidden').addClass('flex'); });
    \$('.modal-dp-close').on('click', () => \$('#modal-dapodik').addClass('hidden').removeClass('flex'));
    \$('#dp-pick-ptk').on('change', function () {
      const p = (INIT.school_ptks || []).find(x => Number(x.id) === Number(\$(this).val()));
      if (!p) return;
      \$('#dp-nik').val(p.nik || ''); \$('#dp-nama').val(p.nama_ptk || '');
      \$('#dp-tmp').val(p.tempat_lahir || ''); \$('#dp-tgl').val(p.tanggal_lahir || '');
      \$('#dp-alamat').val(p.alamat_kk || ''); \$('#dp-hp').val(p.no_hp_aktif || '');
      \$('#dp-email').val(p.email_pribadi || ''); \$('#dp-tmt').val(p.tmt || '');
    });
    \$('#dp-skpbm-file').on('change', function (e) {
      if (e.target.files[0] && e.target.files[0].size > 1024 * 1024) {
        Simptk.toast('Ukuran file SKPBM melebihi batas maksimal 1 MB! Silakan compress terlebih dahulu.', 'error');
        \$(this).val('');
      }
    });
    function saveDapodik(doSubmit) {
      \$('#dp-do-submit').val(doSubmit ? 1 : 0);
      Simptk.api('pengajuan.php?action=dapodik_save', { method: 'POST', data: new FormData(\$('#form-dapodik')[0]), loaderText: 'Mengirim pengajuan DAPODIK...' })
        .done(res => { if (res.success) { \$('#modal-dapodik').addClass('hidden').removeClass('flex'); Simptk.toast(res.message, 'success'); loadDapodik(); } });
    }
    \$('#btn-dp-save').on('click', () => saveDapodik(false));
    \$('#btn-dp-submit').on('click', () => saveDapodik(true));
    \$('#dapodik-tbody').on('click', '.btn-dp-edit', function () {
      const r = dapodikList.find(x => Number(x.id) === Number(\$(this).data('id')));
      if (!r) return;
      const v = r.verval || {};
      \$('#form-dapodik')[0].reset();
      \$('#dp-id').val(r.id);
      Object.keys(v).forEach(k => \$('#form-dapodik [name="' + k + '"]').val(v[k]));
      \$('#modal-dapodik').removeClass('hidden').addClass('flex');
    });

    // Kepsek Approve Perbaikan SK
    \$('#perbaikan-tbody').on('click', '.btn-pb-ks', function () {
      const id = \$(this).data('id'), dec = \$(this).data('dec');
      Simptk.api('pengajuan.php?action=perbaikan_kepsek_approve', { method: 'POST', data: { id, decision: dec } })
        .done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadPerbaikan(); } });
    });
  }

  // -------- PTK & KEPSEK: SUBMIT PERBAIKAN SK --------
  if (ROLE === 'ptk' || ROLE === 'kepala_sekolah') {
    \$('#pb-file').on('change', function (e) {
      if (e.target.files[0] && e.target.files[0].size > 1024 * 1024) {
        Simptk.toast('Ukuran file SK salah melebihi batas maksimal 1 MB!', 'error');
        \$(this).val('');
      }
    });
    \$('#form-perbaikan-sk').on('submit', function (e) {
      e.preventDefault();
      Simptk.api('pengajuan.php?action=perbaikan_submit', { method: 'POST', data: new FormData(this), loaderText: 'Mengirim permohonan perbaikan SK...' })
        .done(res => { if (res.success) { this.reset(); Simptk.toast(res.message, 'success'); loadPerbaikan(); } });
    });
  }

  // -------- ADMIN HANDLERS --------
  if (ROLE === 'admin') {
    \$('#tptk-chk-all').on('change', function () { \$('.tptk-chk').prop('checked', \$(this).is(':checked')); });
    function runTptkDecision(dec) {
      const ids = \$('.tptk-chk:checked').map(function () { return Number(\$(this).val()); }).get();
      if (!ids.length) { Simptk.toast('Centang minimal satu pengajuan.', 'warning'); return; }
      Simptk.api('pengajuan.php?action=tambah_ptk_approve', {
        method: 'POST', data: { ids: JSON.stringify(ids), decision: dec, catatan_admin: \$('#tptk-admin-note').val() }
      }).done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadTambahPtk(); } });
    }
    \$('#btn-tptk-approve').on('click', () => runTptkDecision('disetujui'));
    \$('#btn-tptk-reject').on('click', () => runTptkDecision('ditolak'));

    \$('#dapodik-tbody').on('change', '.dp-admin-st', function () {
      const st = \$(this).val(), id = \$(this).data('id');
      if (!st) return;
      Simptk.api('pengajuan.php?action=dapodik_status', { method: 'POST', data: { id, status: st } })
        .done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadDapodik(); } });
    });

    \$('#btn-exp-dapodik').on('click', () => {
      if (!dapodikList.length) { Simptk.toast('Belum ada data DAPODIK.', 'warning'); return; }
      const rows = dapodikList.map((r, i) => Object.assign({ No: i + 1, Sekolah: r.nama_sekolah, NPSN: r.npsn, Status: r.status }, r.verval || {}));
      const wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, XLSX.utils.json_to_sheet(rows), 'Verval PTK');
      XLSX.writeFile(wb, 'pengajuan_verval_dapodik.xlsx');
    });

    \$('#perbaikan-tbody').on('click', '.btn-pb-gen', function () {
      \$('#pbg-id').val(\$(this).data('id'));
      \$('#pbg-info').html('PTK: ' + Simptk.esc(\$(this).data('nama')) + '<br><span class="font-normal">Alasan: ' + Simptk.esc(\$(this).data('als')) + '</span>');
      \$('#modal-pb-gen').removeClass('hidden').addClass('flex');
    });
    \$('.modal-pb-close').on('click', () => \$('#modal-pb-gen').addClass('hidden').removeClass('flex'));
    \$('#form-pb-gen').on('submit', function (e) {
      e.preventDefault();
      Simptk.api('pengajuan.php?action=perbaikan_admin_generate', { method: 'POST', data: \$(this).serialize(), loaderText: 'Menerbitkan SK Perbaikan...' })
        .done(res => { if (res.success) { \$('#modal-pb-gen').addClass('hidden').removeClass('flex'); Simptk.toast(res.message, 'success'); loadPerbaikan(); } });
    });
    \$('#perbaikan-tbody').on('click', '.btn-pb-rej', function () {
      Simptk.api('pengajuan.php?action=perbaikan_admin_reject', { method: 'POST', data: { id: \$(this).data('id') } })
        .done(res => { if (res.success) { Simptk.toast(res.message, 'success'); loadPerbaikan(); } });
    });
  }

  loadInit(() => {
    if (ROLE === 'ptk') loadPerbaikan();
    else loadTambahPtk();
  });
});
</script>
HTML;
