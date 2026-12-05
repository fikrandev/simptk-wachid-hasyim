<?php
declare(strict_types=1);

$role = Auth::role();
$pdo  = db();
$sekolahList = ($role === 'admin') ? $pdo->query("SELECT id, nama_sekolah FROM sekolah ORDER BY nama_sekolah ASC")->fetchAll() : [];
$stPegList   = $pdo->query("SELECT id, nama FROM ref_status_kepegawaian ORDER BY id ASC")->fetchAll();
$tupList     = $pdo->query("SELECT id, nama FROM ref_tupoksi ORDER BY is_guru DESC, nama ASC")->fetchAll();
$pendList    = $pdo->query("SELECT id, nama FROM ref_pendidikan ORDER BY urutan ASC, nama ASC")->fetchAll();
?>

<!-- Tab Bar 4 Kategori Rekapitulasi (Sesuai Guideline Hal. 7) -->
<div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-3 mb-5 flex flex-wrap items-center justify-between gap-2">
  <div class="flex flex-wrap gap-2">
    <button type="button" data-sub="semua" class="rek-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-900 text-white shadow-sm transition">1. PTK Semua / Per Sekolah</button>
    <button type="button" data-sub="pensiun" class="rek-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-50 text-blue-900 hover:bg-yellow-100 transition">2. PTK Pensiun (Per Tanggal)</button>
    <button type="button" data-sub="aktif_kembali" class="rek-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-50 text-blue-900 hover:bg-yellow-100 transition">3. PTK Aktif Kembali</button>
    <button type="button" data-sub="data_ptk" class="rek-tab px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-50 text-blue-900 hover:bg-yellow-100 transition">4. Data PTK Multi-Filter</button>
  </div>
  <div class="flex flex-wrap gap-2">
    <button type="button" id="btn-rek-excel" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm">Export Excel .xlsx</button>
    <button type="button" id="btn-rek-print" class="px-3.5 py-2 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-blue-950 font-extrabold text-xs shadow-sm">Cetak / PDF</button>
  </div>
</div>

<!-- Filter Bar Dinamis -->
<div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-4 mb-5 flex flex-wrap items-end gap-3 text-xs">
  <?php if ($role === 'admin'): ?>
  <div>
    <label class="block font-bold text-blue-950 mb-1">Unit Sekolah</label>
    <select id="rek-sekolah" class="px-3 py-2 rounded-xl border border-slate-300 bg-white min-w-[200px] font-semibold">
      <option value="0">Semua Unit Sekolah</option>
      <?php foreach ($sekolahList as $s): ?>
        <option value="<?= (int)$s['id'] ?>"><?= e($s['nama_sekolah']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <?php endif; ?>

  <!-- Filter Tanggal (Khusus Tab 2: PTK Pensiun) -->
  <div id="rek-filter-dates" class="hidden flex flex-wrap items-end gap-3">
    <div>
      <label class="block font-bold text-blue-950 mb-1">Pensiun Dari Tanggal</label>
      <input type="date" id="rek-date-from" class="px-3 py-2 rounded-xl border border-slate-300">
    </div>
    <div>
      <label class="block font-bold text-blue-950 mb-1">Sampai Tanggal</label>
      <input type="date" id="rek-date-to" class="px-3 py-2 rounded-xl border border-slate-300">
    </div>
  </div>

  <!-- Filter Multi (Khusus Tab 4: Data PTK) -->
  <div id="rek-filter-multi" class="hidden flex flex-wrap items-end gap-3">
    <div>
      <label class="block font-bold text-blue-950 mb-1">Status PTK</label>
      <select id="rek-status-ptk" class="px-3 py-2 rounded-xl border border-slate-300 bg-white">
        <option value="">Semua Status</option>
        <option value="Aktif">Aktif</option>
        <option value="Mengundurkan Diri">Mengundurkan Diri</option>
        <option value="Pensiun">Pensiun</option>
        <option value="Pengaktifan Kembali">Pengaktifan Kembali</option>
      </select>
    </div>
    <div>
      <label class="block font-bold text-blue-950 mb-1">Status Kepegawaian</label>
      <select id="rek-st-peg" class="px-3 py-2 rounded-xl border border-slate-300 bg-white">
        <option value="0">Semua</option>
        <?php foreach ($stPegList as $sp): ?><option value="<?= (int)$sp['id'] ?>"><?= e($sp['nama']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="block font-bold text-blue-950 mb-1">Tupoksi</label>
      <select id="rek-tupoksi" class="px-3 py-2 rounded-xl border border-slate-300 bg-white">
        <option value="0">Semua</option>
        <?php foreach ($tupList as $tp): ?><option value="<?= (int)$tp['id'] ?>"><?= e($tp['nama']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="block font-bold text-blue-950 mb-1">Pendidikan</label>
      <select id="rek-pend" class="px-3 py-2 rounded-xl border border-slate-300 bg-white">
        <option value="0">Semua</option>
        <?php foreach ($pendList as $pd): ?><option value="<?= (int)$pd['id'] ?>"><?= e($pd['nama']) ?></option><?php endforeach; ?>
      </select>
    </div>
  </div>

  <button type="button" id="btn-rek-apply" class="px-4 py-2 rounded-xl bg-blue-900 hover:bg-blue-950 text-white font-bold shadow-sm">
    Tampilkan Rekap
  </button>
</div>

<!-- Ringkasan Agregat Per Sekolah (Tab 1) -->
<div id="rek-summary-wrap" class="bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden mb-5">
  <div class="px-5 py-3 bg-blue-50/70 border-b border-blue-100 font-extrabold text-xs uppercase text-blue-950">
    Ringkasan Jumlah PTK per Unit Sekolah
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-left text-xs border-collapse">
      <thead>
        <tr class="bg-slate-50 text-blue-950 font-extrabold uppercase border-b border-slate-200">
          <th class="p-3">Nama Sekolah</th>
          <th class="p-3 text-center">Total</th>
          <th class="p-3 text-center">Aktif</th>
          <th class="p-3 text-center">Guru</th>
          <th class="p-3 text-center">Non-Guru</th>
          <th class="p-3 text-center">GTY / GTT</th>
          <th class="p-3 text-center">PTY / PTT</th>
          <th class="p-3 text-center">Pensiun</th>
          <th class="p-3 text-center">Aktif Kembali</th>
        </tr>
      </thead>
      <tbody id="rek-sum-tbody" class="divide-y divide-slate-100"></tbody>
    </table>
  </div>
</div>

<!-- Tabel Detail Rekapitulasi -->
<div class="bg-white rounded-2xl border border-blue-100 shadow-sm overflow-hidden">
  <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
    <h3 id="rek-detail-title" class="text-sm font-extrabold text-blue-950">Rincian Data PTK</h3>
    <span id="rek-total-pill" class="px-2.5 py-0.5 rounded-full text-xs font-black bg-yellow-200 text-blue-950">0 PTK</span>
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-left text-xs border-collapse">
      <thead>
        <tr class="bg-blue-50/70 text-blue-950 font-extrabold uppercase border-b border-blue-100">
          <th class="p-3">#</th>
          <th class="p-3">Nama PTK &amp; Sekolah</th>
          <th class="p-3">NIK / NIY</th>
          <th class="p-3">Pendidikan</th>
          <th class="p-3">Tupoksi &amp; Kepegawaian</th>
          <th class="p-3">TMT &amp; Masa Kerja</th>
          <th class="p-3" id="rek-col-extra">Tanggal Pensiun</th>
          <th class="p-3">Status</th>
        </tr>
      </thead>
      <tbody id="rek-det-tbody" class="divide-y divide-slate-100"></tbody>
    </table>
  </div>
</div>

<?php
$pageScript = <<<'HTML'
<script>
$(function () {
  let activeSub = 'semua';
  let lastRows  = [];

  function loadRekap() {
    const sid = $('#rek-sekolah').val() || 0;
    $('#rek-summary-wrap').toggleClass('hidden', activeSub !== 'semua');
    $('#rek-filter-dates').toggleClass('hidden', activeSub !== 'pensiun');
    $('#rek-filter-multi').toggleClass('hidden', activeSub !== 'data_ptk');

    const titleMap = {
      semua: 'Rincian Data PTK (Semua / Per Sekolah)',
      pensiun: 'Data PTK Pensiun (Berdasarkan Rentang Tanggal)',
      aktif_kembali: 'Data PTK Aktif Kembali',
      data_ptk: 'Data PTK Lengkap (Multi-Filter)'
    };
    $('#rek-detail-title').text(titleMap[activeSub]);
    $('#rek-col-extra').text(activeSub === 'aktif_kembali' ? 'SK & TMT Aktif Kembali' : 'Tanggal Pensiun');

    let params = { action: activeSub === 'semua' ? 'semua_per_sekolah' : activeSub, sekolah_id: sid };
    if (activeSub === 'pensiun') {
      params.date_from = $('#rek-date-from').val();
      params.date_to   = $('#rek-date-to').val();
    } else if (activeSub === 'data_ptk') {
      params.status_ptk = $('#rek-status-ptk').val();
      params.status_kepegawaian_id = $('#rek-st-peg').val();
      params.tupoksi_id = $('#rek-tupoksi').val();
      params.pendidikan_id = $('#rek-pend').val();
    }

    Simptk.api('rekapitulasi.php', { data: params, loaderText: 'Menyusun rekapitulasi...' }).done(res => {
      if (!res.success) return;
      if (activeSub === 'semua') {
        const sum = res.data.summary || [];
        lastRows  = res.data.items || [];
        $('#rek-sum-tbody').html(sum.map(s => `
          <tr class="hover:bg-blue-50/40">
            <td class="p-3 font-extrabold text-blue-950">${Simptk.esc(s.nama_sekolah)} <span class="text-[10px] font-mono text-slate-400">(${Simptk.esc(s.npsn)})</span></td>
            <td class="p-3 text-center font-black text-blue-950">${s.total_ptk}</td>
            <td class="p-3 text-center text-emerald-700 font-bold">${s.aktif || 0}</td>
            <td class="p-3 text-center">${s.guru || 0}</td>
            <td class="p-3 text-center">${s.non_guru || 0}</td>
            <td class="p-3 text-center">${s.gty || 0} / ${s.gtt || 0}</td>
            <td class="p-3 text-center">${s.pty || 0} / ${s.ptt || 0}</td>
            <td class="p-3 text-center">${s.pensiun || 0}</td>
            <td class="p-3 text-center">${s.aktif_kembali || 0}</td>
          </tr>
        `).join(''));
      } else {
        lastRows = res.data || [];
      }

      $('#rek-total-pill').text(lastRows.length + ' PTK');
      $('#rek-det-tbody').html(lastRows.length ? lastRows.map((p, i) => {
        const extra = activeSub === 'aktif_kembali'
          ? (p.sk_ak_nomor ? `<div class="font-mono font-bold text-blue-900">${Simptk.esc(p.sk_ak_nomor)}</div><div class="text-[10px]">${Simptk.esc(p.sk_ak_tmt)} s.d ${Simptk.esc(p.sk_ak_tst || '-')}</div>` : '<span class="text-slate-400">Belum terbit SK</span>')
          : `<div class="font-mono font-bold text-blue-950">${Simptk.esc(p.tanggal_pensiun || '-')}</div>${p.sk_pensiun_nomor ? '<div class="text-[10px] text-emerald-700">SK: ' + Simptk.esc(p.sk_pensiun_nomor) + '</div>' : ''}`;

        return `
          <tr class="hover:bg-blue-50/40">
            <td class="p-3 text-slate-400">${i + 1}</td>
            <td class="p-3"><div class="font-extrabold text-blue-950">${Simptk.esc(p.nama_gelar)}</div><div class="text-[11px] text-slate-500">${Simptk.esc(p.nama_sekolah)}</div></td>
            <td class="p-3 font-mono text-[11px]"><div>${Simptk.esc(p.nik)}</div><div class="font-bold text-blue-900">${Simptk.esc(p.niy || '-')}</div></td>
            <td class="p-3">${Simptk.esc(p.pendidikan_nama || '-')}</td>
            <td class="p-3"><div>${Simptk.esc(p.tupoksi_nama || '-')}</div><div class="text-[10px] text-slate-500">${Simptk.esc(p.status_peg_kode || '-')}</div></td>
            <td class="p-3 font-mono text-[11px]"><div>${Simptk.esc(p.tmt || '-')}</div><div class="font-bold text-blue-800">${Simptk.esc(p.masa_kerja)}</div></td>
            <td class="p-3">${extra}</td>
            <td class="p-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-900">${Simptk.esc(p.status_ptk)}</span></td>
          </tr>
        `;
      }).join('') : '<tr><td colspan="8" class="p-8 text-center text-slate-400">Tidak ada data PTK sesuai filter terpilih.</td></tr>');
    });
  }

  $('.rek-tab').on('click', function () {
    activeSub = $(this).data('sub');
    $('.rek-tab').removeClass('bg-blue-900 text-white shadow-sm').addClass('bg-blue-50 text-blue-900 hover:bg-yellow-100');
    $(this).addClass('bg-blue-900 text-white shadow-sm').removeClass('bg-blue-50 text-blue-900 hover:bg-yellow-100');
    loadRekap();
  });

  $('#btn-rek-apply, #rek-sekolah').on('click change', function (e) {
    if (e.type === 'click' && this.id === 'rek-sekolah') return;
    loadRekap();
  });

  $('#btn-rek-excel').on('click', function () {
    if (!lastRows.length) { Simptk.toast('Tidak ada data untuk diekspor.', 'warning'); return; }
    const rows = lastRows.map((p, i) => ({
      No: i + 1, Sekolah: p.nama_sekolah, NIK: p.nik, NIY: p.niy || '',
      'Nama Lengkap': p.nama_gelar, Pendidikan: p.pendidikan_nama || '',
      Tupoksi: p.tupoksi_nama || '', 'Status Pegawai': p.status_peg_kode || '',
      TMT: p.tmt || '', 'Masa Kerja': p.masa_kerja, 'Tanggal Pensiun': p.tanggal_pensiun || '',
      'Status PTK': p.status_ptk
    }));
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, XLSX.utils.json_to_sheet(rows), 'Rekapitulasi');
    XLSX.writeFile(wb, 'rekapitulasi_' + activeSub + '_ywh.xlsx');
  });

  $('#btn-rek-print').on('click', function () {
    const sid = $('#rek-sekolah').val() || 0;
    const st  = activeSub === 'aktif_kembali' ? 'Pengaktifan Kembali' : (activeSub === 'pensiun' ? 'Pensiun' : ($('#rek-status-ptk').val() || ''));
    window.open(Simptk.baseUrl + '/print.php?type=ptk_rekap&sekolah_id=' + sid + '&status_ptk=' + encodeURIComponent(st), '_blank');
  });

  loadRekap();
});
</script>
HTML;
