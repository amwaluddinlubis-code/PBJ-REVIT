<?php $namaBulan = static fn ($ym) => bulanTahun($ym); ?>
<details class="panel panel-lipat" data-lipat-id="bukukas-panel" open>
  <summary><?= esc($nama_buku) ?> — <?= esc($sekolahAktif['nama_sekolah'] ?? '') ?><?= tombol_info('modal-info-bukukas', 'Informasi pembukuan') ?></summary>

  <div style="display:grid;grid-template-columns:auto 1fr;gap:12px;align-items:center">
    <div class="tab">
      <?php foreach (['bku' => 'Buku Kas Umum', 'bank' => 'Buku Bank', 'tunai' => 'Buku Kas Tunai', 'pajak' => 'Buku Pajak', 'spj' => 'SPJ Bulanan'] as $k => $label): ?>
        <a href="<?= base_url('buku-kas?buku=' . $k . '&bulan=' . $bulan) ?>"<?= $buku === $k ? ' class="aktif"' : '' ?>><?= $label ?></a>
      <?php endforeach; ?>
    </div>
    <div class="aksi" style="justify-content:flex-end;gap:8px;flex-wrap:wrap">
      <form method="get" action="<?= base_url('buku-kas') ?>" style="display:flex;gap:6px;align-items:center">
        <input type="hidden" name="buku" value="<?= esc($buku) ?>">
        <input type="month" name="bulan" value="<?= esc($bulan) ?>">
        <button type="submit" class="kecil abu"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('mata') ?></span> Tampilkan</button>
      </form>
      <a class="tombol abu" href="<?= base_url('buku-kas/cetak?buku=' . $buku . '&bulan=' . $bulan) ?>" target="_blank"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak <?= esc($namaBulan($bulan)) ?></a>
    </div>
  </div>
</details>

<!-- Modal informasi pembukuan (baca-saja): dibuka tombol "?" di judul
     panel di atas; ditutup lewat tombol Tutup atau Escape (klik latar tidak menutup)
     (perilaku tutup bersama form-modal.js lewat data-form-modal). -->
<?= modal_info('modal-info-bukukas', 'Informasi Pembukuan', '<p style="margin-top:0;text-align:left">Pembukuan menurut Juknis Revitalisasi SMP 2026. Isi buku tergabung otomatis dari pembayaran invoice (sesuai kanal pembayarannya — tunai atau bank), pembayaran upah (tunai), bukti setor ke kas negara, dan transaksi manual (dicatat di tab Buku Kas Umum). Baris pembayaran dan baris pungut/setor pajak dicatat terpisah — pungutan pajak tampil sebagai baris penerimaan tersendiri dan dirangkum di Buku Pajak (saldo = pajak belum disetor). Buku ditutup setiap akhir bulan. Baris pada bulan terbuka dapat diubah lewat tombol <strong>Ubah</strong> (transaksi manual, jurnal pembayaran, pembayaran upah); baris pungut pajak adalah turunan pembayaran dan mengikuti perubahan pembayarannya.</p>') ?>

<?php // KPI ringkas per tab (Paket 3 Keuangan): angka bulan yang
// dilihat dari susunBulan yang sama dengan tabel di bawahnya;
// label bruto masuk/keluar vs neto saldo akhir dinyatakan eksplisit. ?>
<div class="kartu-kpi ringkas" aria-label="KPI <?= esc($nama_buku, 'attr') ?> <?= esc($namaBulan($bulan), 'attr') ?>">
  <div class="kpi"><?= ikonKpi('kalender') ?><div class="label">Saldo Awal <?= esc($namaBulan($bulan)) ?></div><div class="nilai"><?= rp($kpi_buku['saldo_awal']) ?></div></div>
  <div class="kpi"><?= ikonKpi('masuk') ?><div class="label">Masuk (bruto penerimaan)</div><div class="nilai"><?= rp($kpi_buku['masuk']) ?></div></div>
  <div class="kpi"><?= ikonKpi('keluar-uang') ?><div class="label">Keluar (bruto pengeluaran)</div><div class="nilai"><?= rp($kpi_buku['keluar']) ?></div></div>
  <div class="kpi"><?= ikonKpi('sisa') ?><div class="label">Saldo Akhir (neto)</div><div class="nilai"><?= rp($kpi_buku['saldo_akhir']) ?></div>
    <div class="keterangan"><?= (int) $kpi_buku['jumlah_baris'] ?> baris<?php if ($buku === 'bku'): ?> · Bank <?= rp($kpi_buku['bank_akhir']) ?> + Tunai <?= rp($kpi_buku['tunai_akhir']) ?><?php elseif ($buku === 'pajak'): ?> · kewajiban belum disetor <?= rp($kpi_buku['pajak_kurang'] ?? 0) ?><?php endif; ?></div></div>
</div>
<?php if ($buku === 'bank'): ?>
<p style="margin:0 0 10px"><a class="tombol kecil" href="<?= base_url('buku-kas?buku=bku&bulan=' . $bulan . '&aksi=tarik') ?>" title="Tarik Tunai dari Bank (modal di tab Buku Kas Umum)"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('uang') ?></span> Tarik Tunai</a>
<span class="kecil-teks">Saldo bank akhir <?= esc($namaBulan($bulan)) ?> (neto) <?= rp($kpi_buku['saldo_akhir']) ?>.</span></p>
<?php elseif ($buku === 'tunai'): ?>
<p style="margin:0 0 10px"><a class="tombol kecil" href="<?= base_url('buku-kas?buku=bku&bulan=' . $bulan . '&aksi=kas&kanal=tunai') ?>" title="Catat Transaksi kas tunai (modal di tab Buku Kas Umum, kanal terisi tunai)"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Catat Transaksi</a>
<span class="kecil-teks">Saldo kas tunai akhir <?= esc($namaBulan($bulan)) ?> (neto) <?= rp($kpi_buku['saldo_akhir']) ?>.</span></p>
<?php elseif ($buku === 'pajak'): ?>
<p style="margin:0 0 10px"><?php if (! empty($kpi_buku['pajak_tertua'])): ?><a class="tombol kecil" href="<?= base_url('bukti-setor?setor=' . urlencode($kpi_buku['pajak_tertua']['jenis'] . '|' . $kpi_buku['pajak_tertua']['masa'])) ?>" title="Setor <?= esc($kpi_buku['pajak_tertua']['label'], 'attr') ?> masa <?= esc($namaBulan($kpi_buku['pajak_tertua']['masa']), 'attr') ?> sebesar kekurangan <?= rp($kpi_buku['pajak_tertua']['kurang']) ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('uang') ?></span> Setor</a>
<span class="kecil-teks">Kewajiban tertua: <?= esc($kpi_buku['pajak_tertua']['label']) ?> masa <?= esc($namaBulan($kpi_buku['pajak_tertua']['masa'])) ?> kurang <?= rp($kpi_buku['pajak_tertua']['kurang']) ?> · total belum disetor <?= rp($kpi_buku['pajak_kurang']) ?>.</span><?php else: ?><span class="kecil-teks">Tidak ada kewajiban pajak yang belum disetor.</span><?php endif; ?></p>
<?php endif; ?>

<details class="panel panel-lipat" data-lipat-id="bukukas-bulan-v2" open>
  <summary><?= esc($nama_buku) ?> — Bulan <?= esc($namaBulan($bulan)) ?><?= ! empty($nomor_sementara) ? ' <span class="lencana kuning">No. Bukti sementara</span>' : '' ?></summary>
  <?php if (! empty($nomor_sementara)): ?><p class="kecil-teks" style="margin-top:0">Nomor bukti bulan ini masih <strong>sementara</strong> (urut tanggal, seri urutan pencatatan) dan baru beku sesudah Tutup Buku — jangan dirujuk sebagai nomor resmi.</p><?php endif; ?>

  <?php
  // Tabel buku bulan ini: saldo awal, mutasi dengan saldo berjalan, saldo akhir.
  // Kolom Aksi berisi tombol Ubah per baris pada bulan terbuka:
  // manual -> form transaksi kas, invoice -> form jurnal pembayaran,
  // upah -> form pembayaran upah. Baris pungut/setor adalah turunan
  // (pungut mengikuti pembayarannya; setor dikelola di Bukti Setor)
  // sehingga tidak diberi tombol Ubah.
  $labelSumber = ['manual' => 'manual', 'invoice' => 'jurnal pembayaran', 'upah' => 'upah', 'pungut' => 'pungut pajak'];
  $manualById = [];
  foreach ($manual as $m) {
      $manualById[(int) $m['id']] = $m;
  }
  // Baris saldo awal: baris tampilan bertanggal 1 bulan ini dengan
  // label mengikuti buku (mis. "Saldo Bank Bulan Mei 2026") — bukan
  // transaksi yang dicatat. Baris mutasi di bawahnya sudah diurutkan
  // server menurut waktu pencatatan (created_at).
  $barisBuku = [
      ['sel' => [
          '',
          ['html' => '<b>' . tgl($tgl_saldo_awal ?? null) . '</b>'],
          ['html' => '<b>' . esc($label_saldo_awal ?? 'Saldo awal bulan') . '</b>'],
          '',
          '',
          ['html' => '<b>' . rp($saldo_awal) . '</b>', 'angka' => true],
          '',
      ]],
  ];
  foreach ($baris as $e) {
      $aksi = '—';
      if ($boleh_ubah) {
          if (($e['sumber'] ?? '') === 'manual' && isset($manualById[(int) $e['ref_id']])) {
              $aksi = '<button type="button" class="kecil abu" onclick="bukaUbahKas(\'manual\', ' . (int) $e['ref_id'] . ')">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('pensil') . '</span> Ubah</button>';
          } elseif (($e['sumber'] ?? '') === 'invoice' && isset($peta_bayar[(int) $e['ref_id']])) {
              $aksi = '<button type="button" class="kecil abu" onclick="bukaUbahKas(\'bayar\', ' . (int) $peta_bayar[(int) $e['ref_id']]['id'] . ')">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('pensil') . '</span> Ubah</button>';
          } elseif (($e['sumber'] ?? '') === 'upah' && isset($peta_upah[(int) $e['ref_id']])) {
              $aksi = '<button type="button" class="kecil abu" onclick="bukaUbahKas(\'upah\', ' . (int) $e['ref_id'] . ')">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('pensil') . '</span> Ubah</button>';
          }
      }
      $barisBuku[] = ['sel' => [
          ! empty($nomor_sementara)
              ? ['html' => esc((string) ($e['nomor'] ?? '')) . ' <span class="kecil-teks">(sementara)</span>']
              : (string) ($e['nomor'] ?? ''),
          (string) tgl($e['tanggal'] ?? null),
          ['html' => esc($e['uraian']) . ' <span class="kecil-teks">(' . ($labelSumber[$e['sumber']] ?? 'bukti setor') . ')</span>'],
          ['teks' => $e['masuk'] > 0 ? rp($e['masuk']) : '—', 'angka' => true],
          ['teks' => $e['keluar'] > 0 ? rp($e['keluar']) : '—', 'angka' => true],
          ['teks' => rp($e['saldo']), 'angka' => true],
          ['html' => $aksi],
      ]];
  }
  if ($baris === []) {
      $barisBuku[] = ['sel' => [['teks' => 'Tidak ada transaksi pada bulan ini.', 'colspan' => 7]]];
  }
  $barisBuku[] = ['sel' => [
      ['html' => '<b>Saldo akhir bulan (penutupan buku)</b>', 'colspan' => 3],
      '',
      '',
      ['html' => '<b>' . rp($saldo_akhir) . '</b>', 'angka' => true],
      '',
  ]];
  echo tabel_bantu([
      'cari' => 'Cari transaksi…',
      'paginasi' => 25,
      'kolom' => [
          ['judul' => ! empty($nomor_sementara) ? 'No. Bukti (sementara)' : 'No. Bukti'],
          ['judul' => 'Tanggal'],
          ['judul' => 'Uraian'],
          ['judul' => 'Penerimaan', 'angka' => true],
          ['judul' => 'Pengeluaran', 'angka' => true],
          ['judul' => 'Saldo', 'angka' => true],
          ['judul' => 'Aksi'],
      ],
      'baris' => $barisBuku,
  ]);
  ?>
</details>

<?php if ($buku === 'bku'): ?>
<?php // Panel pencatatan + Tutup Buku hanya di tab Buku Kas Umum (satu fitur satu rumah); tab lain menampilkan bukunya saja. ?>
<details class="panel panel-lipat" data-lipat-id="bukukas-catat-transaksi-manual-v2" open data-bulk-akar x-data="komponenBulk('form-bulk-kas','ids-kas')">
  <summary>Catat Transaksi Kas Manual</summary>

  <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 10px">
    <button type="button" class="tombol" onclick="bukaKasBaru()"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Catat Transaksi</button>
    <button type="button" class="tombol" onclick="bukaTarikTunai()" title="Tarik Tunai dari Bank"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('uang') ?></span> Tarik Tunai</button>
    <?php if ($manual_panel !== []): ?>
    <form id="form-bulk-kas" method="post" action="<?= base_url('buku-kas/hapus-massal') ?>" data-konfirmasi-judul="Hapus Transaksi Kas Terpilih" data-konfirmasi-tombol="Ya, Hapus" style="display:inline">
      <?= csrf_field() ?>
      <span id="ids-kas"></span>
      <button type="button" class="bahaya-garis" :disabled="terpilih.length === 0" @click="kirim('Hapus {n} transaksi kas terpilih dari buku?')"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Hapus Terpilih (<span x-text="terpilih.length">0</span>)</button>
    </form>
    <?php endif; ?>
  </div>
  <p class="kecil-teks">Pembayaran invoice, pembayaran upah, penerimaan dana, dan penyetoran pajak/sisa dana tidak dicatat di sini — sudah masuk buku secara otomatis dari modulnya masing-masing: <a href="<?= base_url('penerimaan-dana') ?>">Penerimaan Dana</a> · <a href="<?= base_url('bukti-setor') ?>">Bukti Setor &amp; Pajak</a> · <a href="<?= base_url('invoice?tab=jurnal') ?>">Jurnal Pembayaran</a> · <a href="<?= base_url('upah') ?>">Pembayaran Upah</a>. Panel ini hanya untuk transaksi kas lain-lain di luar modul tersebut.</p>

  <?php if ($manual_panel !== []): ?>
  <?php
  $barisManual = [];
  foreach ($manual_panel as $m) {
      $barisManual[] = ['sel' => [
          ['html' => '<input type="checkbox" data-pilih value="' . (int) $m['id'] . '" x-model="terpilih">'],
          (string) tgl($m['tanggal']),
          (string) $m['uraian'],
          (string) $m['kategori'] . ($m['tahap'] ? ' · tahap ' . (int) $m['tahap'] : ''),
          (string) $m['kanal'] . ' · ' . (string) $m['jenis'],
          ['teks' => rp($m['jumlah']), 'angka' => true],
          ['html' => (substr((string) $m['tanggal'], 0, 7) === ($buku_ym ?? '') ? '<button type="button" class="kecil abu" onclick="bukaUbahKas(\'manual\', ' . (int) $m['id'] . ')">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('pensil') . '</span> Ubah</button> ' : '')
              . tombol_hapus(base_url('buku-kas/hapus/' . $m['id']), 'Hapus transaksi kas ini?')],
      ]];
  }
  echo tabel_bantu([
      'cari' => 'Cari transaksi…',
      'paginasi' => 10,
      'kolom' => [
          ['judul_html' => '<input type="checkbox" title="Pilih semua transaksi" @change="pilihSemua($event)">', 'lebar' => '34px'],
          ['judul' => 'Tanggal'],
          ['judul' => 'Uraian'],
          ['judul' => 'Kategori'],
          ['judul' => 'Kanal'],
          ['judul' => 'Jumlah', 'angka' => true],
          ['judul' => ''],
      ],
      'baris' => $barisManual,
  ]);
  ?>
  <details class="zona-bahaya-lipat"><summary>Zona bahaya — Kosongkan</summary><div style="margin-top:10px">
    <form method="post" action="<?= base_url('buku-kas/kosongkan') ?>" data-konfirmasi="Kosongkan transaksi kas manual sekolah ini? Semua <?= count($manual_panel) ?> transaksi kas yang dicatat manual akan dihapus (hapus lunak). Baris buku dari jurnal pembayaran, upah, bukti setor, dan penerimaan dana tidak ikut terhapus — dikelola di modul masing-masing." data-konfirmasi-judul="Kosongkan Transaksi Kas Manual" data-konfirmasi-tombol="Ya, Kosongkan">
      <?= csrf_field() ?>
      <button type="submit" class="bahaya-garis" title="Kosongkan Transaksi Manual"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Kosongkan Transaksi</button>
    </form>
  </div></details>
  <?php endif; ?>
</details>

<details class="panel panel-lipat" data-lipat-id="bukukas-tutup-buku-v2" id="panel-tutup-buku">
  <summary>Tutup Buku Bulanan</summary>

  <?php if ($buku_terbuka !== null): ?>
  <p style="margin-top:0">Buku terbuka: <strong><?= esc($buku_terbuka['label']) ?></strong> — semua pencatatan uang masuk bulan ini. Sesudah ditutup, pencatatan berikutnya langsung masuk bulan berikutnya dan bulan ini tidak bisa diubah lagi.</p>
  <div class="kartu-kpi ringkas">
    <div class="kpi"><?= ikonKpi('kalender') ?><div class="label">Saldo Awal</div><div class="nilai"><?= rp($ringkas_terbuka['saldo_awal']) ?></div></div>
    <div class="kpi"><?= ikonKpi('masuk') ?><div class="label">Total Masuk</div><div class="nilai"><?= rp($ringkas_terbuka['total_masuk']) ?></div></div>
    <div class="kpi"><?= ikonKpi('keluar-uang') ?><div class="label">Total Keluar</div><div class="nilai"><?= rp($ringkas_terbuka['total_keluar']) ?></div></div>
    <div class="kpi"><?= ikonKpi('sisa') ?><div class="label">Saldo Akhir</div><div class="nilai"><?= rp($ringkas_terbuka['saldo_akhir']) ?></div></div>
    <div class="kpi"><?= ikonKpi('jurnal') ?><div class="label">Baris BKU</div><div class="nilai"><?= (int) $ringkas_terbuka['jumlah_baris'] ?></div></div>
  </div>
  <?php if ($belum_bayar_bulan > 0): ?>
  <p class="kecil-teks">Perhatian: masih ada <?= (int) $belum_bayar_bulan ?> invoice belum dibayar bertanggal bulan ini. Periksa juga kewajiban pajak masa ini di menu Bukti Setor &amp; Pajak sebelum menutup buku.</p>
  <?php else: ?>
  <p class="kecil-teks">Periksa kewajiban pajak masa ini di menu Bukti Setor &amp; Pajak sebelum menutup buku.</p>
  <?php endif; ?>
  <?php if (! empty($spj_belum_lengkap)): ?>
  <p class="kecil-teks">Perhatian: SPJ bulan <?= esc(implode(', ', array_map(static fn ($ym) => bulanTahun($ym), $spj_belum_lengkap))) ?> belum lengkap (belum ada snapshot bukti) — lihat menu <a href="<?= base_url('buku-kas?buku=spj') ?>">SPJ Bulanan</a>.</p>
  <?php endif; ?>
  <form id="form-tutup-buku" method="post" action="<?= base_url('buku-kas/tutup') ?>" data-konfirmasi="Tutup buku <?= esc($buku_terbuka['label'], 'attr') ?> dengan saldo akhir <?= rp($ringkas_terbuka['saldo_akhir']) ?> (sebelum bunga/biaya otomatis)? Sesudah ditutup, transaksi bulan ini tidak bisa dicatat/diubah/dihapus lagi dan pencatatan berikutnya masuk bulan berikutnya." data-konfirmasi-judul="Tutup Buku <?= esc($buku_terbuka['label'], 'attr') ?>" data-konfirmasi-tombol="Ya, Tutup Buku">
    <?= csrf_field() ?>
    <p class="kecil-teks" style="margin:8px 0 6px"><strong>Tutup buku terpandu:</strong> 1) isi saldo koran &amp; kas fisik, 2) isi bunga/pajak bunga/biaya bank bulan ini (0 bila tidak ada — dicatat otomatis bertanggal akhir bulan bila belum tercatat), 3) periksa selisih langsung + saldo akhir sesudah pencatatan otomatis di bawah, jelaskan selisih bila ada, lalu tutup.</p>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
      <label class="kecil-teks">1 · Saldo rekening koran bank (Rp)<br><input type="text" name="saldo_koran" data-uang inputmode="numeric" required placeholder="0" style="max-width:190px"></label>
      <label class="kecil-teks">1 · Kas fisik hasil opname (Rp)<br><input type="text" name="kas_fisik" data-uang inputmode="numeric" required placeholder="0" style="max-width:190px"></label>
      <label class="kecil-teks">2 · Bunga bank bulan ini (Rp)<?= ! empty($otomatis_tercatat['bunga_bank']) ? ' — sudah tercatat' : '' ?><br><input type="text" name="bunga_bank" data-uang inputmode="numeric" required placeholder="0" style="max-width:170px"></label>
      <label class="kecil-teks">2 · Pajak bunga bank bulan ini (Rp)<?= ! empty($otomatis_tercatat['pajak_bunga']) ? ' — sudah tercatat' : '' ?><br><input type="text" name="pajak_bunga" data-uang inputmode="numeric" placeholder="0" style="max-width:190px"></label>
      <label class="kecil-teks">2 · Biaya bank bulan ini (Rp)<?= ! empty($otomatis_tercatat['biaya_bank']) ? ' — sudah tercatat' : '' ?><br><input type="text" name="biaya_bank" data-uang inputmode="numeric" required placeholder="0" style="max-width:170px"></label>
      <label class="kecil-teks">3 · Penjelasan selisih (wajib bila ada selisih)<br><input type="text" name="penjelasan_rekon" placeholder="cth. setoran dalam perjalanan" style="max-width:240px"></label>
      <button type="submit" title="Tutup Buku <?= esc($buku_terbuka['label'], 'attr') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('kunci') ?></span> Tutup Buku</button>
    </div>
    <div id="pratinjau-tutup-buku" class="pratinjau-uang" aria-live="polite"></div>
  </form>
  <script>
  // Pratinjau Tutup Buku terpandu (Paket 2 Keuangan): selisih
  // rekonsiliasi langsung + saldo akhir SESUDAH bunga/pajak
  // bunga/biaya otomatis (yang sudah tercatat tidak dihitung dua
  // kali, cermin pratinjauTutupBukuDari server); teks konfirmasi
  // diperbarui memakai saldo akhir sesudah itu. Server menghitung
  // ulang + membekukan snapshot saat tutup.
  (function () {
    var form = document.getElementById('form-tutup-buku');
    var kotak = document.getElementById('pratinjau-tutup-buku');
    if (!form || !kotak) return;
    var dasar = {
      saldoAkhir: <?= json_encode((float) $ringkas_terbuka['saldo_akhir']) ?>,
      saldoBank: <?= json_encode((float) ($saldo_bank_terbuka ?? 0)) ?>,
      saldoTunai: <?= json_encode((float) ($saldo_tunai_terbuka ?? 0)) ?>,
      sudah: <?= json_encode($otomatis_tercatat ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
      label: <?= json_encode($buku_terbuka['label'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>
    };
    function angka(nama) {
      var el = form.querySelector('input[name="' + nama + '"]');
      return { nilai: parseFloat(String(el ? el.value : '').replace(/[^\d]/g, '')) || 0, terisi: !!(el && String(el.value).trim() !== '') };
    }
    function rpJs(n) { return Math.round(n).toLocaleString('id-ID'); }
    function baris(label, nilai, kelas) { return '<div class="baris-uang' + (kelas ? ' ' + kelas : '') + '"><span>' + label + '</span><strong>' + nilai + '</strong></div>'; }
    function segarkan() {
      var koran = angka('saldo_koran'), fisik = angka('kas_fisik');
      var bunga = angka('bunga_bank').nilai, pajak = angka('pajak_bunga').nilai, biaya = angka('biaya_bank').nilai;
      var tambahan = (dasar.sudah.bunga_bank ? 0 : bunga) + (dasar.sudah.pajak_bunga ? 0 : pajak) - (dasar.sudah.biaya_bank ? 0 : biaya);
      var saldoAkhirSesudah = dasar.saldoAkhir + tambahan;
      var saldoBankSesudah = dasar.saldoBank + tambahan;
      var selisihBank = koran.terisi ? koran.nilai - saldoBankSesudah : null;
      var selisihTunai = fisik.terisi ? fisik.nilai - dasar.saldoTunai : null;
      kotak.innerHTML = baris('Saldo akhir sebelum bunga/biaya otomatis', rpJs(dasar.saldoAkhir))
        + baris('Bunga + pajak bunga − biaya bank otomatis' + (tambahan === 0 ? ' (tidak ada tambahan baru)' : ''), rpJs(tambahan))
        + baris('Saldo akhir sesudah bunga/biaya otomatis', rpJs(saldoAkhirSesudah), 'neto')
        + baris('Selisih bank (koran − saldo bank sesudah otomatis)', selisihBank === null ? 'isi saldo koran dulu' : rpJs(selisihBank), selisihBank !== null && selisihBank !== 0 ? 'minus' : '')
        + baris('Selisih tunai (kas fisik − saldo kas tunai)', selisihTunai === null ? 'isi kas fisik dulu' : rpJs(selisihTunai), selisihTunai !== null && selisihTunai !== 0 ? 'minus' : '')
        + ((selisihBank !== null && selisihBank !== 0) || (selisihTunai !== null && selisihTunai !== 0)
          ? '<p class="peringatan-pratinjau">Ada selisih rekonsiliasi — isi penjelasan selisih sebelum menutup buku.</p>' : '');
      var penjelasan = form.querySelector('input[name="penjelasan_rekon"]');
      if (penjelasan) penjelasan.required = (selisihBank !== null && selisihBank !== 0) || (selisihTunai !== null && selisihTunai !== 0);
      form.setAttribute('data-konfirmasi', 'Tutup buku ' + dasar.label + ' dengan saldo akhir ' + rpJs(saldoAkhirSesudah)
        + ' (sesudah bunga/pajak bunga/biaya bank otomatis dicatat'
        + (selisihBank !== null ? '; selisih bank ' + rpJs(selisihBank) : '')
        + (selisihTunai !== null ? '; selisih tunai ' + rpJs(selisihTunai) : '')
        + ')? Sesudah ditutup, transaksi bulan ini tidak bisa dicatat/diubah/dihapus lagi dan pencatatan berikutnya masuk bulan berikutnya.');
    }
    form.addEventListener('input', segarkan);
    segarkan();
  })();
  </script>
  <?php else: ?>
  <p style="margin-top:0">Seluruh bulan tahun anggaran ini sudah ditutup. Pencatatan uang tidak diterima lagi; buka kembali buku (admin) bila memang perlu koreksi.</p>
  <?php endif; ?>

  <?php if ($daftar_tutup !== []): ?>
  <h3 style="margin:16px 0 8px">Bulan yang Sudah Ditutup</h3>
  <?php
  $barisTutup = [];
  foreach ($daftar_tutup as $b => $t) {
      $rekon = '—';
      if (($t['saldo_koran'] ?? null) !== null) {
          $rekon = 'koran ' . rp($t['saldo_koran']) . ' · selisih bank ' . rp($t['selisih_bank'] ?? 0)
              . ' · kas fisik ' . rp($t['kas_fisik'] ?? 0) . ' · selisih tunai ' . rp($t['selisih_tunai'] ?? 0)
              . ((float) ($t['bunga_bank'] ?? 0) > 0 ? ' · bunga ' . rp($t['bunga_bank']) : '')
              . ((float) ($t['biaya_bank'] ?? 0) > 0 ? ' · biaya ' . rp($t['biaya_bank']) : '')
              . (! empty($t['penjelasan_rekon']) ? ' — ' . $t['penjelasan_rekon'] : '');
      }
      $barisTutup[] = ['sel' => [
          $namaBulan(sprintf('%04d-%02d', (int) $t['tahun'], (int) $b)),
          ['teks' => rp($t['saldo_awal']), 'angka' => true],
          ['teks' => rp($t['total_masuk']), 'angka' => true],
          ['teks' => rp($t['total_keluar']), 'angka' => true],
          ['teks' => rp($t['saldo_akhir']), 'angka' => true],
          $rekon,
          (string) ($t['ditutup_oleh'] ?? '—') . ' · ' . (string) tglWaktu($t['ditutup_pada'] ?? null),
      ]];
  }
  echo tabel_bantu([
      'cari' => false,
      'paginasi' => false,
      'kolom' => [
          ['judul' => 'Bulan'],
          ['judul' => 'Saldo Awal', 'angka' => true],
          ['judul' => 'Masuk', 'angka' => true],
          ['judul' => 'Keluar', 'angka' => true],
          ['judul' => 'Saldo Akhir', 'angka' => true],
          ['judul' => 'Rekonsiliasi'],
          ['judul' => 'Ditutup Oleh'],
      ],
      'baris' => $barisTutup,
  ]);
  ?>
  <?php if ($saya_admin): ?>
  <details class="zona-bahaya-lipat"><summary>Zona bahaya — Buka Kembali Buku (admin, wajib alasan)</summary>
    <p class="kecil-teks">Membuka kembali satu bulan membuka bulan itu dan bulan-bulan sesudahnya; semuanya harus ditutup ulang berurutan dan snapshot SPJ-nya dibatalkan.</p>
    <?php foreach ($daftar_tutup as $b => $t): ?>
    <form method="post" action="<?= base_url('buku-kas/buka-kembali/' . $t['id']) ?>" data-konfirmasi="Buka kembali buku <?= esc($namaBulan(sprintf('%04d-%02d', (int) $t['tahun'], (int) $b)), 'attr') ?>? Bulan ini dan bulan-bulan sesudahnya kembali terbuka dan harus ditutup ulang berurutan." data-konfirmasi-judul="Buka Kembali Buku" data-konfirmasi-tombol="Ya, Buka Kembali" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 8px">
      <?= csrf_field() ?>
      <strong><?= esc($namaBulan(sprintf('%04d-%02d', (int) $t['tahun'], (int) $b))) ?></strong>
      <input type="text" name="alasan" placeholder="Alasan (wajib)" required style="max-width:260px">
      <button class="kecil abu" type="submit"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('putar') ?></span> Buka Kembali</button>
    </form>
    <?php endforeach; ?>
  </details>
  <?php endif; ?>
  <?php endif; ?>
</details>
<?php else: ?>
<p class="kecil-teks">Tab ini menampilkan <?= esc($nama_buku) ?>; tombol aksi di atas membuka modal pencatatannya terisi awal. Pencatatan transaksi manual, Tarik Tunai dari Bank, dan Tutup Buku tetap satu rumah di tab <a href="<?= base_url('buku-kas?buku=bku&bulan=' . $bulan) ?>">Buku Kas Umum</a>.</p>
<?php endif; ?>

<?php if ($buku === 'bku'): ?>
<?= form_modal([
    'id' => 'modal-kas',
    'judul' => 'Catat Transaksi Kas Manual',
    'aksi' => base_url('buku-kas/simpan'),
    'lebar' => 720,
    'kolom' => [
        ['nama' => 'tanggal', 'label' => 'Tanggal', 'jenis' => 'tanggal', 'wajib' => true, 'min' => $buku_min ?? '', 'max' => $buku_max ?? '', 'petunjuk' => 'Bawaan: ' . ($tgl_bayar_asal ?? '') . ' · Buku terbuka: ' . ($buku_label ?? '')],
        ['nama' => 'uraian', 'label' => 'Uraian', 'jenis' => 'teks', 'wajib' => true, 'penuh' => true, 'placeholder' => 'cth. Pengembalian kelebihan bayar toko'],
        ['nama' => 'kategori', 'label' => 'Kategori', 'jenis' => 'pilihan', 'opsi' => [
            'lainnya' => 'Lainnya',
            'koreksi' => 'Koreksi bulan tertutup (jurnal balik)',
        ], 'petunjuk' => 'Penerimaan dana dicatat di modul Penerimaan Dana; pajak & sisa dana di Bukti Setor & Pajak. Koreksi hanya untuk membalik transaksi bulan yang sudah ditutup.'],
        ['nama' => 'koreksi_ref', 'label' => 'Transaksi Asal (bulan tertutup)', 'jenis' => 'pilihan', 'opsi' => $pilihan_koreksi ?? [], 'penuh' => true, 'petunjuk' => 'Wajib untuk kategori Koreksi — jurnal balik tercatat sebagai lawan transaksi asal di bulan terbuka.'],
        ['nama' => 'jenis', 'label' => 'Jenis', 'jenis' => 'pilihan', 'opsi' => ['masuk' => 'Uang masuk', 'keluar' => 'Uang keluar']],
        ['nama' => 'kanal', 'label' => 'Kanal', 'jenis' => 'pilihan', 'opsi' => ['bank' => 'Bank', 'tunai' => 'Tunai']],
        ['nama' => 'jumlah', 'label' => 'Jumlah (Rp)', 'jenis' => 'uang', 'wajib' => true, 'placeholder' => 'cth. 5.000.000'],
        ['nama' => 'keterangan', 'label' => 'Keterangan', 'jenis' => 'teks', 'placeholder' => 'opsional'],
    ],
    'catatan_html' => '<div id="pratinjau-kas" class="pratinjau-uang" hidden></div>',
    'tombol' => ['hapus' => false, 'simpan_teks' => 'Catat Transaksi'],
]) ?>

<?= form_modal([
    'id' => 'modal-tarik-tunai',
    'judul' => 'Tarik Tunai dari Bank',
    'aksi' => base_url('buku-kas/tarik-tunai'),
    'kolom' => [
        ['nama' => 'tanggal', 'label' => 'Tanggal', 'jenis' => 'tanggal', 'wajib' => true, 'min' => $buku_min ?? '', 'max' => $buku_max ?? '', 'petunjuk' => 'Bawaan: ' . ($tgl_bayar_asal ?? '') . ' · Buku terbuka: ' . ($buku_label ?? '')],
        ['nama' => 'jumlah', 'label' => 'Jumlah (Rp)', 'jenis' => 'uang', 'wajib' => true, 'placeholder' => 'cth. 10.000.000'],
        ['nama' => 'keterangan', 'label' => 'Keterangan', 'jenis' => 'teks', 'penuh' => true, 'placeholder' => 'opsional'],
    ],
    'catatan' => 'Satu kali simpan mencatat kedua sisi sekaligus: bank keluar dan tunai masuk sebesar jumlah yang sama pada tanggal yang sama — tidak perlu lagi mencatat dua transaksi manual.',
    'catatan_html' => '<div id="pratinjau-tarik" class="pratinjau-uang" hidden></div>',
    'tombol' => ['hapus' => false, 'simpan_teks' => 'Tarik Tunai'],
]) ?>
<?php endif; ?>
<script>
<?php if ($buku === 'bku'): ?>
// Jembatan modal kas: tanggal bawaan mengikuti Bulan Terbuka, lalu
// sinkronkan widget select-cari sesudah modal dibuka.
function bukaKasBaru(kanal) {
  window.bukaFormModal('modal-kas', { tanggal: <?= json_encode($tgl_bayar_default ?? '') ?>, kanal: kanal || 'bank' });
  var m = document.getElementById('modal-kas');
  if (m && window.perbaruiSelectCari) {
    m.querySelectorAll('select[data-select-cari]').forEach(function (sel) { window.perbaruiSelectCari(sel); });
  }
  segarkanKoreksiKas();
  segarkanPratinjauKas();
}
// Jembatan modal Tarik Tunai dari Bank: tanggal bawaan Bulan Terbuka.
function bukaTarikTunai() {
  window.bukaFormModal('modal-tarik-tunai', { tanggal: <?= json_encode($tgl_bayar_default ?? '') ?> });
  segarkanPratinjauTarik();
}
<?php endif; ?>
// Pratinjau saldo kanal modal Kas + Tarik Tunai (Paket 2 Keuangan):
// saldo kanal pada tanggal terpilih dan sesudah transaksi; minus
// ditandai merah sebelum simpan (server tetap menolak saldo minus).
var saldoBankKas = <?= json_encode($saldo_bank_per_tanggal ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
var saldoTunaiKas = <?= json_encode($saldo_tunai_per_tanggal ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
function saldoKanalDari(daftar, iso) { var s = 0; for (var i = 0; i < daftar.length; i++) { if (daftar[i].tanggal <= iso) s = daftar[i].saldo; else break; } return s; }
function rpKasJs(n) { return Math.round(n).toLocaleString('id-ID'); }
function barisUangKas(label, nilai, kelas) { return '<div class="baris-uang' + (kelas ? ' ' + kelas : '') + '"><span>' + label + '</span><strong>' + rpKasJs(nilai) + '</strong></div>'; }
function segarkanPratinjauKas() {
  var m = document.getElementById('modal-kas');
  var kotak = document.getElementById('pratinjau-kas');
  if (!m || !kotak) return;
  var inpJml = m.querySelector('input[name="jumlah"]');
  var jumlah = parseFloat(String(inpJml ? inpJml.value : '').replace(/[^\d]/g, '')) || 0;
  if (jumlah <= 0) { kotak.hidden = true; kotak.innerHTML = ''; return; }
  var selJenis = m.querySelector('select[name="jenis"]');
  var selKanal = m.querySelector('select[name="kanal"]');
  var inpTgl = m.querySelector('input[name="tanggal"]');
  var jenis = selJenis ? selJenis.value : 'masuk';
  var kanal = selKanal ? selKanal.value : 'bank';
  var namaKanal = kanal === 'tunai' ? 'kas tunai' : 'bank';
  var awal = inpTgl && inpTgl.value ? saldoKanalDari(kanal === 'tunai' ? saldoTunaiKas : saldoBankKas, inpTgl.value) : 0;
  var sesudah = awal + (jenis === 'keluar' ? -jumlah : jumlah);
  kotak.innerHTML = barisUangKas((jenis === 'keluar' ? 'Keluar dari ' : 'Masuk ke ') + namaKanal, jumlah)
    + barisUangKas('Saldo ' + namaKanal + ' pada tanggal transaksi', awal)
    + barisUangKas('Saldo ' + namaKanal + ' sesudah transaksi', sesudah, 'neto' + (sesudah < 0 ? ' minus' : ''))
    + (sesudah < 0 ? '<p class="peringatan-pratinjau">Saldo ' + namaKanal + ' menjadi minus — server akan menolak transaksi ini pada tanggal tersebut.</p>' : '');
  kotak.hidden = false;
}
function segarkanPratinjauTarik() {
  var m = document.getElementById('modal-tarik-tunai');
  var kotak = document.getElementById('pratinjau-tarik');
  if (!m || !kotak) return;
  var inpJml = m.querySelector('input[name="jumlah"]');
  var jumlah = parseFloat(String(inpJml ? inpJml.value : '').replace(/[^\d]/g, '')) || 0;
  if (jumlah <= 0) { kotak.hidden = true; kotak.innerHTML = ''; return; }
  var inpTgl = m.querySelector('input[name="tanggal"]');
  var iso = inpTgl ? inpTgl.value : '';
  var bankAwal = iso ? saldoKanalDari(saldoBankKas, iso) : 0;
  var tunaiAwal = iso ? saldoKanalDari(saldoTunaiKas, iso) : 0;
  var bankSesudah = bankAwal - jumlah;
  kotak.innerHTML = barisUangKas('Ditarik dari bank ke kas tunai', jumlah)
    + barisUangKas('Saldo bank sesudah tarik', bankSesudah, bankSesudah < 0 ? 'minus' : '')
    + barisUangKas('Saldo kas tunai sesudah tarik', tunaiAwal + jumlah, 'neto')
    + (bankSesudah < 0 ? '<p class="peringatan-pratinjau">Saldo bank menjadi minus — server akan menolak penarikan ini pada tanggal tersebut.</p>' : '');
  kotak.hidden = false;
}
document.addEventListener('input', function (e) {
  if (!e.target || !e.target.closest) return;
  if (e.target.closest('#modal-kas')) segarkanPratinjauKas();
  if (e.target.closest('#modal-tarik-tunai')) segarkanPratinjauTarik();
});
document.addEventListener('change', function (e) {
  if (!e.target || !e.target.closest) return;
  if (e.target.closest('#modal-kas')) segarkanPratinjauKas();
  if (e.target.closest('#modal-tarik-tunai')) segarkanPratinjauTarik();
});
// Kategori Koreksi: tampilkan pemilih transaksi asal; memilih asal
// mengisi jumlah & arah lawan (server tetap menentukan arah akhir).
// Berlaku untuk modal Catat maupun modal Ubah transaksi kas.
function segarkanKoreksiKas(m) {
  m = m || document.getElementById('modal-kas');
  if (!m) return;
  var kat = m.querySelector('select[name="kategori"]');
  var ref = m.querySelector('select[name="koreksi_ref"]');
  if (!kat || !ref) return;
  var bungkus = ref.closest('.fm-field');
  if (bungkus) bungkus.style.display = kat.value === 'koreksi' ? '' : 'none';
  ref.disabled = kat.value !== 'koreksi';
}
document.addEventListener('change', function (ev) {
  var m = ev.target.closest ? ev.target.closest('[data-form-modal]') : null;
  if (!m || (m.id !== 'modal-kas' && m.id !== 'modal-kas-ubah')) return;
  if (ev.target.name === 'kategori') { segarkanKoreksiKas(m); return; }
  if (ev.target.name === 'koreksi_ref') {
    var opt = ev.target.options[ev.target.selectedIndex];
    if (!opt) return;
    var jml = m.querySelector('input[name="jumlah"]');
    if (jml && opt.dataset.jumlah) { jml.value = opt.dataset.jumlah; jml.dispatchEvent(new Event('input', { bubbles: true })); }
    var jenis = m.querySelector('select[name="jenis"]');
    if (jenis && opt.dataset.jenisAsal) { jenis.value = opt.dataset.jenisAsal === 'masuk' ? 'keluar' : 'masuk'; jenis.dispatchEvent(new Event('change', { bubbles: true })); }
  }
});
<?php if ($buku === 'bku' && ! empty($aksi_buka)): ?>
// Aksi kontekstual dari tab Bank/Tunai (?aksi=tarik|kas): modal
// pencatatan yang sama dibuka terisi awal (kanal tunai bila diminta).
document.addEventListener('DOMContentLoaded', function () {
  <?php if ($aksi_buka === 'tarik'): ?>bukaTarikTunai();<?php else: ?>bukaKasBaru(<?= json_encode($kanal_buka ?? 'bank') ?>);<?php endif; ?>
});
<?php endif; ?>
</script>

<?= form_modal([
    'id' => 'modal-kas-ubah',
    'judul' => 'Ubah Transaksi Kas Manual',
    'aksi' => base_url('buku-kas/perbarui'),
    'lebar' => 720,
    'kolom' => [
        ['nama' => 'tanggal', 'label' => 'Tanggal', 'jenis' => 'tanggal', 'wajib' => true, 'min' => $buku_min ?? '', 'max' => $buku_max ?? '', 'petunjuk' => 'Buku terbuka: ' . ($buku_label ?? '')],
        ['nama' => 'uraian', 'label' => 'Uraian', 'jenis' => 'teks', 'wajib' => true, 'penuh' => true],
        ['nama' => 'kategori', 'label' => 'Kategori', 'jenis' => 'pilihan', 'opsi' => [
            'lainnya' => 'Lainnya',
            'koreksi' => 'Koreksi bulan tertutup (jurnal balik)',
            'bunga_bank' => 'Bunga bank (otomatis tutup buku)',
            'pajak_bunga' => 'Pajak bunga bank (otomatis tutup buku)',
            'biaya_bank' => 'Biaya bank (otomatis tutup buku)',
            'penerimaan' => 'Penerimaan dana (modul Penerimaan Dana)',
        ], 'petunjuk' => 'Bunga/pajak bunga/biaya bank hanya untuk baris otomatis daftar periksa tutup buku; penerimaan dana dicatat di modul Penerimaan Dana, pajak & sisa dana di Bukti Setor & Pajak. Kategori baris otomatis dan baris penerimaan tidak berubah saat diubah.'],
        ['nama' => 'koreksi_ref', 'label' => 'Transaksi Asal (bulan tertutup)', 'jenis' => 'pilihan', 'opsi' => $pilihan_koreksi ?? [], 'penuh' => true, 'petunjuk' => 'Wajib untuk kategori Koreksi — jurnal balik tercatat sebagai lawan transaksi asal di bulan terbuka.'],
        ['nama' => 'jenis', 'label' => 'Jenis', 'jenis' => 'pilihan', 'opsi' => ['masuk' => 'Uang masuk', 'keluar' => 'Uang keluar']],
        ['nama' => 'kanal', 'label' => 'Kanal', 'jenis' => 'pilihan', 'opsi' => ['bank' => 'Bank', 'tunai' => 'Tunai']],
        ['nama' => 'jumlah', 'label' => 'Jumlah (Rp)', 'jenis' => 'uang', 'wajib' => true],
        ['nama' => 'keterangan', 'label' => 'Keterangan', 'jenis' => 'teks', 'placeholder' => 'opsional'],
    ],
    'tombol' => ['hapus' => false, 'simpan_teks' => 'Simpan', 'simpan_teks_ubah' => 'Simpan'],
]) ?>

<?= form_modal([
    'id' => 'modal-bayar-ubah',
    'judul' => 'Ubah Jurnal Pembayaran',
    'aksi' => base_url('invoice/jurnal-ubah'),
    'info_html' => '<div id="info-bayar-ubah" class="kecil-teks" style="margin-bottom:10px"></div>',
    'kolom' => [
        ['nama' => 'tanggal', 'label' => 'Tanggal Bayar', 'jenis' => 'tanggal', 'min' => $buku_min ?? '', 'max' => $buku_max ?? '', 'petunjuk' => 'Buku terbuka: ' . ($buku_label ?? '') . ' · tanggal yang diubah tidak boleh sebelum pencatatan terakhir'],
        ['nama' => 'kanal', 'label' => 'Kanal Pembayaran', 'jenis' => 'pilihan', 'opsi' => ['tunai' => 'Tunai (Buku Kas Tunai)', 'bank' => 'Bank / Non-Tunai (Buku Bank)'], 'petunjuk' => 'Baris pungut pajak mengikuti kanal yang sama'],
        ['nama' => 'keterangan', 'label' => 'Keterangan', 'jenis' => 'teks'],
    ],
    'catatan' => 'Jumlah pembayaran mengikuti nilai invoice dan tidak diubah di sini; PPN/PPh 22 serta baris pungutnya terhitung otomatis.',
    'tombol' => ['hapus' => false, 'simpan_teks' => 'Simpan', 'simpan_teks_ubah' => 'Simpan'],
]) ?>

<?php
// Grid dua baris jenis tenaga yang sama dengan formulir pencatatan
// (keputusan Wilda 30 Nov 2026): form Ubah mengedit satu transaksi
// utuh — kedua baris jenis (Pekerja & Tukang) aktif; kosongkan OH
// untuk menghapus baris jenis itu, isi OH untuk menambahkannya.
$barisJenisUbah = '';
foreach (['Pekerja' => 'pekerja', 'Tukang' => 'tukang'] as $jenisUpah => $kunciUpah) {
    $barisJenisUbah .= '<tr data-baris-jenis="' . $kunciUpah . '"><td style="padding:4px 8px 4px 0;white-space:nowrap"><strong>' . $jenisUpah . '</strong></td>'
        . '<td style="padding:4px 8px 4px 0"><input type="text" inputmode="decimal" name="oh_' . $kunciUpah . '" placeholder="mis. 12,5" style="width:110px" aria-label="Orang-hari ' . $jenisUpah . '"></td>'
        . '<td style="padding:4px 8px 4px 0"><input type="text" inputmode="numeric" data-uang name="tarif_' . $kunciUpah . '" style="width:150px" aria-label="Tarif ' . $jenisUpah . '"></td>'
        . '<td style="padding:4px 0;text-align:right;white-space:nowrap"><span id="total-ubah-upah-' . $kunciUpah . '">0</span></td></tr>';
}
$gridUpahUbah = '<div style="margin-top:4px"><table style="border-collapse:collapse;width:100%"><thead><tr>'
    . '<th style="text-align:left;padding:0 8px 4px 0">Jenis Tenaga</th><th style="text-align:left;padding:0 8px 4px 0">Orang-Hari (OH)</th>'
    . '<th style="text-align:left;padding:0 8px 4px 0">Tarif</th><th style="text-align:right;padding:0 0 4px">Total</th></tr></thead><tbody>'
    . $barisJenisUbah
    . '<tr><td colspan="3" style="padding:6px 8px 0 0;text-align:right"><strong>Total Keseluruhan (bruto)</strong></td>'
    . '<td style="padding:6px 0 0;text-align:right;white-space:nowrap"><strong id="total-ubah-upah-semua">0</strong></td></tr>'
    . '</tbody></table><p class="kecil-teks" style="margin:6px 0 0">Ubah OH/tarif per jenis lalu simpan; kosongkan OH untuk menghapus baris jenis itu dari transaksi. Total = OH × Tarif.</p>'
    . '<div id="pratinjau-ubah-upah" class="pratinjau-uang" hidden></div></div>';
?>
<?= form_modal([
    'id' => 'modal-upah-ubah',
    'judul' => 'Ubah Pembayaran Upah',
    'aksi' => base_url('upah/perbarui-grup'),
    'lebar' => 720,
    'kolom' => [
        ['nama' => 'tanggal', 'label' => 'Tanggal Bayar', 'jenis' => 'tanggal', 'wajib' => true, 'min' => $buku_min ?? '', 'max' => $buku_max ?? '', 'petunjuk' => 'Buku terbuka: ' . ($buku_label ?? '') . ' · tanggal yang diubah tidak boleh sebelum pencatatan terakhir'],
        ['nama' => 'keterangan', 'label' => 'Keterangan', 'jenis' => 'teks', 'placeholder' => 'mis. Upah pasang pondasi minggu ke-3'],
    ],
    'catatan_html' => $gridUpahUbah,
    'tombol' => ['hapus' => false, 'simpan_teks' => 'Simpan', 'simpan_teks_ubah' => 'Simpan'],
]) ?>

<?php
// Peta data baris untuk form Ubah (dioper ke bukaFormModal menurut nama field).
$dataUbahManual = [];
foreach ($manual as $m) {
    $dataUbahManual[(int) $m['id']] = [
        'id' => (int) $m['id'], 'tanggal' => (string) $m['tanggal'], 'uraian' => (string) $m['uraian'],
        'kategori' => (string) $m['kategori'], 'koreksi_ref' => (string) ($m['koreksi_ref'] ?? ''),
        'jenis' => (string) $m['jenis'], 'kanal' => (string) $m['kanal'],
        'jumlah' => (string) (int) $m['jumlah'], 'keterangan' => (string) ($m['keterangan'] ?? ''),
    ];
}
$dataUbahBayar = [];
foreach ($peta_bayar as $p) {
    $dataUbahBayar[(int) $p['id']] = [
        'id' => (int) $p['id'], 'tanggal' => (string) ($p['tanggal'] ?? ''),
        'kanal' => (string) ($p['kanal'] ?? 'tunai'), 'keterangan' => (string) ($p['keterangan'] ?? ''),
        'lantai' => (string) ($p['lantai'] ?? ''),
        'info' => 'Invoice ' . fmtInvoice($p['nomor_urut'], $p['tgl_inv'] ?? null) . ' (SPK ' . fmtSpk($p['spk_nomor']) . ') — ' . rp($p['nilai']),
    ];
}
$dataUbahUpah = [];
foreach ($peta_upah as $g) {
    $d = [
        'id' => (int) $g['kunci'], 'tanggal' => (string) $g['tanggal'],
        'lantai' => (string) ($g['lantai'] ?? ''),
        'keterangan' => (string) ($g['keterangan'] ?? ''),
    ];
    $bersihLama = 0.0;
    foreach ($g['baris'] ?? [] as $u) {
        $tarifLama = (float) $u['tarif'];
        $bersihLama += (float) $u['jumlah'] - ($tarifLama > 450000 ? round(($tarifLama - 450000) * 0.05 * (float) $u['orang_hari']) : 0);
    }
    $d['bersih_lama'] = $bersihLama;
    foreach (['pekerja', 'tukang'] as $kunciJenis) {
        $r = $g[$kunciJenis] ?? null;
        $d['oh_' . $kunciJenis] = $r !== null ? vol((float) $r['orang_hari'], 2) : '';
        $d['tarif_' . $kunciJenis] = $r !== null ? (string) (int) round((float) $r['tarif']) : '';
    }
    $dataUbahUpah[(int) $g['kunci']] = $d;
}
?>
<script>
// Jembatan form Ubah per baris buku: tombol Ubah membuka modal yang
// sesuai jenis baris dengan data baris itu; perilaku modal (isi,
// kirim AJAX, validasi) sepenuhnya milik form-modal.js.
const dataUbahKas = {
  manual: <?= json_encode($dataUbahManual, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
  bayar: <?= json_encode($dataUbahBayar, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
  upah: <?= json_encode($dataUbahUpah, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>
};
function bukaUbahKas(jenis, id) {
  var d = (dataUbahKas[jenis] || {})[id];
  if (!d) return;
  var modalId = jenis === 'manual' ? 'modal-kas-ubah' : (jenis === 'bayar' ? 'modal-bayar-ubah' : 'modal-upah-ubah');
  if (jenis === 'bayar') {
    var info = document.getElementById('info-bayar-ubah');
    if (info) info.textContent = d.info || '';
  }
  if (jenis === 'upah') window.__bersihLamaUbahUpah = d.bersih_lama || 0;
  window.bukaFormModal(modalId, d);
  var m = document.getElementById(modalId);
  // Lantai tanggal per baris untuk form Ubah pembayaran/upah: pemilih
  // tanggal tidak menawarkan tanggal sebelum pencatatan terakhir
  // selain baris ini sendiri (server tetap menegakkannya saat simpan).
  if (m && d.lantai) {
    var inpTgl = m.querySelector('input[name="tanggal"]');
    if (inpTgl) {
      // Lantai tanggal dibaca kalender tanggal.js dari min ini;
      // dijepit max Bulan Terbuka agar rentang tidak mustahil.
      inpTgl.min = (inpTgl.max && d.lantai > inpTgl.max) ? inpTgl.max : d.lantai;
    }
  }
  if (m && window.perbaruiSelectCari) {
    m.querySelectorAll('select[data-select-cari]').forEach(function (sel) { window.perbaruiSelectCari(sel); });
  }
  if (jenis === 'manual') segarkanKoreksiKas(m);
  if (jenis === 'upah') hitungTotalUpahUbah();
}
// Form Ubah upah mengedit satu transaksi utuh (kedua baris jenis
// aktif); total per baris (OH x Tarif) dan total keseluruhan
// terhitung otomatis. Server menghitung ulang saat simpan.
function rpUpahUbah(n) { return Math.round(n).toLocaleString('id-ID'); }
function hitungTotalUpahUbah() {
  var m = document.getElementById('modal-upah-ubah');
  if (!m) return;
  var semua = 0;
  ['pekerja', 'tukang'].forEach(function (k) {
    var oh = m.querySelector('input[name="oh_' + k + '"]');
    var tf = m.querySelector('input[name="tarif_' + k + '"]');
    var tot = (oh && !oh.disabled ? (parseFloat(String(oh.value || '').replace(',', '.')) || 0) : 0)
      * (tf && !tf.disabled ? (parseFloat(String(tf.value || '').replace(/[^\d]/g, '')) || 0) : 0);
    semua += tot;
    var sel = document.getElementById('total-ubah-upah-' + k);
    if (sel) sel.textContent = rpUpahUbah(tot);
  });
  var selSemua = document.getElementById('total-ubah-upah-semua');
  if (selSemua) selSemua.textContent = rpUpahUbah(semua);
  // Pratinjau bruto/PPh 21/bersih + saldo tunai sesudah ubah
  // (saldo pada tanggal + bersih lama - bersih baru).
  var kotak = document.getElementById('pratinjau-ubah-upah');
  if (kotak) {
    if (semua <= 0) { kotak.hidden = true; kotak.innerHTML = ''; }
    else {
      var pph = 0;
      ['pekerja', 'tukang'].forEach(function (k) {
        var ohEl = m.querySelector('input[name="oh_' + k + '"]');
        var tfEl = m.querySelector('input[name="tarif_' + k + '"]');
        var oh = parseFloat(String(ohEl ? ohEl.value : '').replace(',', '.')) || 0;
        var tarif = parseFloat(String(tfEl ? tfEl.value : '').replace(/[^\d]/g, '')) || 0;
        if (tarif > 450000) pph += Math.round((tarif - 450000) * 0.05 * oh);
      });
      var bersih = semua - pph;
      var inpTgl = m.querySelector('input[name="tanggal"]');
      var awal = inpTgl && inpTgl.value ? saldoKanalDari(saldoTunaiKas, inpTgl.value) : 0;
      var sesudah = awal + (window.__bersihLamaUbahUpah || 0) - bersih;
      kotak.innerHTML = barisUangKas('Total upah (bruto)', semua)
        + barisUangKas('PPh 21 dipungut', pph)
        + barisUangKas('Bersih keluar kas tunai', bersih)
        + barisUangKas('Saldo kas tunai sesudah ubah', sesudah, 'neto' + (sesudah < 0 ? ' minus' : ''))
        + (sesudah < 0 ? '<p class="peringatan-pratinjau">Saldo kas tunai menjadi minus — server akan menolak perubahan ini.</p>' : '');
      kotak.hidden = false;
    }
  }
}
document.addEventListener('input', function (e) {
  if (!e.target || !e.target.closest || !e.target.closest('#modal-upah-ubah')) return;
  if (/^(oh_|tarif_|tanggal$)/.test(e.target.name || '')) hitungTotalUpahUbah();
});
</script>
