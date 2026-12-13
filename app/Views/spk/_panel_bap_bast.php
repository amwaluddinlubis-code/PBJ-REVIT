<?php /* Partial spk/detail: panel BAP & BAST — pengisian lengkap di halaman ini (desain ulang 26 Nov 2026). Buat BAP/BAST memakai endpoint Dokumen dengan balik=spk; Ubah BAP/BAST lewat modal helper form_modal (simpan AJAX ke Dokumen::bapSimpan/bastSimpan). Aturan: satu BAP hanya satu BAST. Tindak lanjut analisis kerapian 13 Des 2026: dua jalur terpisah berjudul jelas — Jalur bertahap dan Jalur sekaligus (formulir sekaligus tidak lagi di subkartu Invoice); subkartu Invoice hanya tampil pada tahapnya (ada BAST/invoice); tanggal terima bawaan tidak lebih awal dari tanggal SPK. */ ?>
<details class="panel panel-lipat" data-lipat-id="spk-detail-bap-bast" id="panel-bap-bast" open>
  <summary>BAP, BAST &amp; Invoice — Pemeriksaan, Serah Terima &amp; Penagihan<?= tombol_info('modal-info-bap-bast', 'Informasi BAP, BAST & invoice') ?></summary>

  <?php if ($detail === []): ?>
  <p><strong>SPK ini belum mempunyai rincian</strong> — BAP belum bisa dibuat. Tambahkan rincian lebih dulu lewat tombol Tambah Baris di panel Baris Barang halaman ini.</p>
  <?php else: ?>
    <?php
    // Hierarki tahap: primernya Buat BAP+BAST+Invoice Sekaligus di
    // bawah; Buat BAP/Buat BAST jalur bertahap tetap abu (sekunder).
    $adaBapTanpaBast = false;
    foreach ($daftar_bap ?? [] as $bCek) {
        if (empty($bast_per_bap[(int) $bCek['id']])) {
            $adaBapTanpaBast = true;
            break;
        }
    }
    $bapPrimer = ($daftar_bap ?? []) !== [] && ! $adaBapTanpaBast;
    $bastPrimerDipakai = false;
    ?>
    <div class="subkartu-spk">
      <h3>Jalur bertahap</h3>
      <p class="kecil-teks" style="margin-top:0">Dipakai bila pemeriksaan (BAP), serah terima (BAST), dan penagihan (Invoice) <strong>tidak bersamaan</strong> — buat satu per satu mengikuti kejadiannya.</p>
    <?php if (($jml_terbap ?? 0) < count($detail)): ?>
    <p style="margin-bottom:12px">
      <button type="button" class="tombol abu" onclick="bukaBuatDokumen('modal-buat-bap-<?= (int) $s['id'] ?>')"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Buat BAP</button>
      <span class="kecil-teks">Membuka modal terisi awal dari rincian SPK (<?= (int) ($jml_terbap ?? 0) ?> dari <?= count($detail) ?> rincian sudah ter-BAP) — dokumen tercipta saat modal disimpan.</span>
    </p>
    <?php endif; ?>

    <?php if (($daftar_bap ?? []) === [] && ($bast_umum ?? []) === []): ?>
    <p class="kecil-teks">Belum ada BAP untuk SPK ini. <?php if (($jml_terbap ?? 0) >= count($detail)): ?>Semua rincian sudah ter-BAP.<?php endif; ?></p>
    <?php endif; ?>

    <?php foreach ($daftar_bap ?? [] as $b): $itemsB = $items_per_bap[(int) $b['id']] ?? []; ?>
    <div class="subkartu-spk" style="margin-bottom:10px">
      <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
        <span class="lencana biru">Pemeriksaan (BAP)</span>
        <strong>BAP urut <?= (int) $b['nomor_urut'] ?></strong>
        <span class="kecil-teks"><?= esc($b['surat']) ?></span>
        <?php if (! empty($b['tanggal'])): ?><span><?= esc(tgl($b['tanggal'])) ?></span><?php else: ?><span style="background:#fef3c7;color:#92400e;padding:1px 8px;border-radius:99px;font-size:11px">tanggal belum diisi</span><?php endif; ?>
        <span class="kecil-teks"><?= count($itemsB) ?> item diperiksa</span>
        <span style="margin-left:auto">
          <button type="button" class="tombol kecil abu" style="min-width:124px" onclick="bukaModalBap('modal-bap-<?= (int) $b['id'] ?>', <?= esc(json_encode(['id' => (int) $b['id'], 'nomor_urut' => (int) $b['nomor_urut'], 'tanggal' => (string) (! empty($b['tanggal']) ? $b['tanggal'] : ($b['tanggal_bawaan'] ?? '')), 'pemeriksa_barang' => (string) ($b['pemeriksa_barang'] ?? '')], JSON_UNESCAPED_UNICODE), 'attr') ?>)"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('pensil') ?></span> Ubah BAP</button>
          <a class="tombol kecil abu" style="min-width:124px" href="<?= base_url('dokumen/cetak-bap/' . $b['id']) ?>" target="_blank"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak BAP</a>
          <?php if (empty($bast_per_bap[(int) $b['id']]) && empty($invoice_per_bap[(int) $b['id']])): ?><?= tombol_hapus(base_url('dokumen/bap-hapus/' . $b['id']), 'Hapus BAP urut ' . (int) $b['nomor_urut'] . '? Dokumen ini belum tertaut invoice; nomor urutnya tidak dipakai ulang.', ['kelas' => 'tombol kecil bahaya-garis', 'tersembunyi' => ['balik' => 'spk']]) ?><?php endif; ?>
        </span>
      </div>
      <?php foreach ($bast_per_bap[(int) $b['id']] ?? [] as $bs): ?>
      <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-top:10px;padding-top:10px;border-top:1px dashed var(--ta-garis)">
        <span class="lencana hijau">Serah Terima (BAST)</span>
        <strong>BAST urut <?= (int) $bs['nomor_urut'] ?></strong>
        <span class="kecil-teks"><?= esc($bs['surat']) ?></span>
        <?php if (! empty($bs['tanggal'])): ?><span><?= esc(tgl($bs['tanggal'])) ?></span><?php else: ?><span style="background:#fef3c7;color:#92400e;padding:1px 8px;border-radius:99px;font-size:11px">tanggal belum diisi</span><?php endif; ?>
        <span style="margin-left:auto">
          <button type="button" class="tombol kecil abu" style="min-width:124px" onclick="bukaModalBap('modal-bast-<?= (int) $bs['id'] ?>', <?= esc(json_encode(['id' => (int) $bs['id'], 'nomor_urut' => (int) $bs['nomor_urut'], 'tanggal' => (string) (! empty($bs['tanggal']) ? $bs['tanggal'] : ($bs['tanggal_bawaan'] ?? ''))], JSON_UNESCAPED_UNICODE), 'attr') ?>)"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('pensil') ?></span> Ubah BAST</button>
          <a class="tombol kecil abu" style="min-width:124px" href="<?= base_url('dokumen/cetak-bast/' . $bs['id']) ?>" target="_blank"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak BAST</a>
          <?php if (empty($invoice_per_bast[(int) $bs['id']])): ?><?= tombol_hapus(base_url('dokumen/bast-hapus/' . $bs['id']), 'Hapus BAST urut ' . (int) $bs['nomor_urut'] . '? Dokumen ini belum tertaut invoice; nomor urutnya tidak dipakai ulang.', ['kelas' => 'tombol kecil bahaya-garis', 'tersembunyi' => ['balik' => 'spk']]) ?><?php endif; ?>
        </span>
      </div>
      <?php endforeach; ?>
      <?php if (empty($bast_per_bap[(int) $b['id']])): ?>
      <p style="margin-top:10px">
        <?php $bastPrimer = ! $bastPrimerDipakai; $bastPrimerDipakai = true; ?>
        <button type="button" class="tombol kecil abu" title="Buat BAST untuk BAP ini" onclick="bukaBuatDokumen('modal-buat-bast-<?= (int) $b['id'] ?>')"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Buat BAST</button>
        <span class="kecil-teks">Membuka modal terisi awal tertaut ke BAP urut <?= (int) $b['nomor_urut'] ?> — dokumen tercipta saat modal disimpan.</span>
      </p>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <?php foreach ($bast_umum ?? [] as $bs): ?>
    <div class="subkartu-spk" style="margin-bottom:10px">
      <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
        <span class="lencana hijau">Serah Terima (BAST)</span>
        <strong>BAST urut <?= (int) $bs['nomor_urut'] ?></strong>
        <span class="kecil-teks"><?= esc($bs['surat']) ?> · belum tertaut BAP</span>
        <?php if (! empty($bs['tanggal'])): ?><span><?= esc(tgl($bs['tanggal'])) ?></span><?php else: ?><span style="background:#fef3c7;color:#92400e;padding:1px 8px;border-radius:99px;font-size:11px">tanggal belum diisi</span><?php endif; ?>
        <span style="margin-left:auto">
          <button type="button" class="tombol kecil abu" style="min-width:124px" onclick="bukaModalBap('modal-bast-<?= (int) $bs['id'] ?>', <?= esc(json_encode(['id' => (int) $bs['id'], 'nomor_urut' => (int) $bs['nomor_urut'], 'tanggal' => (string) (! empty($bs['tanggal']) ? $bs['tanggal'] : ($bs['tanggal_bawaan'] ?? ''))], JSON_UNESCAPED_UNICODE), 'attr') ?>)"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('pensil') ?></span> Ubah BAST</button>
          <a class="tombol kecil abu" style="min-width:124px" href="<?= base_url('dokumen/cetak-bast/' . $bs['id']) ?>" target="_blank"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak BAST</a>
          <?php if (empty($invoice_per_bast[(int) $bs['id']])): ?><?= tombol_hapus(base_url('dokumen/bast-hapus/' . $bs['id']), 'Hapus BAST urut ' . (int) $bs['nomor_urut'] . '? Dokumen ini belum tertaut invoice; nomor urutnya tidak dipakai ulang.', ['kelas' => 'tombol kecil bahaya-garis', 'tersembunyi' => ['balik' => 'spk']]) ?><?php endif; ?>
        </span>
      </div>
    </div>
    <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (($tuntas['jml_bap'] ?? 0) === 0 && $detail !== []): ?>
  <?php
  // Tanggal terima bawaan: tanggal SPK bila berada di dalam Bulan
  // Terbuka, selain itu awal Bulan Terbuka (dijepit akhir bulan) —
  // tidak pernah lebih awal dari tanggal SPK, jadi peringatan
  // kuning tidak tampil sebelum pengguna memilih tanggal sendiri.
  $tglTerimaBawaan = (string) ($tuntas['tgl_terima'] ?? '');
  if (! empty($s['tanggal'])) {
      $tglTerimaBawaan = max((string) ($buku_min ?? ''), (string) $s['tanggal']);
      if (! empty($buku_max) && $tglTerimaBawaan > $buku_max) {
          $tglTerimaBawaan = (string) $buku_max;
      }
  }
  ?>
  <div class="subkartu-spk">
    <h3>Jalur sekaligus</h3>
    <p class="kecil-teks" style="margin-top:0">Dipakai bila barang diterima, diperiksa, dan ditagih <strong>pada hari yang sama</strong> — BAP, BAST, dan Invoice dibuat satu klik bertanggal terima yang sama.</p>
      <form method="post" action="<?= base_url('spk/tuntaskan/' . $s['id']) ?>" style="margin-top:10px">
        <?= csrf_field() ?>
        <div class="baris-tanggal-aksi">
          <label><span>Tanggal terima barang (untuk BAP, BAST &amp; Invoice)</span><input type="date" name="tanggal_terima" id="tanggal-terima-spk" value="<?= esc($tglTerimaBawaan) ?>" min="<?= esc($buku_min ?? '') ?>" max="<?= esc($buku_max ?? '') ?>" required></label>
          <button class="tombol" type="submit" title="Buat BAP + BAST + Invoice Sekaligus" aria-label="Buat BAP + BAST + Invoice Sekaligus"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Buat BAP+BAST+Invoice Sekaligus</button>
        </div>
        <p class="kecil-teks" style="margin:6px 0 0">Buku terbuka: <?= esc($buku_label ?? '') ?></p>
        <p class="peringatan-kuning" id="awas-tanggal-terima"<?= (! empty($s['tanggal']) && ! empty($tglTerimaBawaan) && $tglTerimaBawaan < $s['tanggal']) ? '' : ' hidden' ?> style="margin:10px 0 0">Tanggal terima barang lebih awal dari tanggal SPK (<?= esc(tgl($s['tanggal'] ?? null)) ?>) — tetap boleh disimpan bila memang begitu kejadiannya.</p>
        <p class="kecil-teks">Satu klik membuat BAP (semua rincian, kondisi Cukup), BAST yang tertaut ke BAP itu, dan Invoice senilai total SPK <?= rp($nilai_paket) ?> — ketiganya bertanggal terima yang sama. Tanggal dan kondisi tetap bisa diubah belakangan dari halaman Dokumen.</p>
      </form>
  </div>
  <?php endif; ?>

  <?php $adaBast = ! empty($bast_per_bap) || ! empty($bast_umum); ?>
  <?php if ($adaBast || ! empty($tuntas['invoice'])): ?>
  <div class="subkartu-spk">
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
      <strong>Invoice</strong>
      <?php if (! empty($tuntas['invoice'])): ?>
        <span class="kecil-teks">urut <?= fmtInvoice($tuntas['invoice']['nomor_urut'], $tuntas['invoice']['tanggal'] ?? null) ?></span>
        <span><?= rp($tuntas['invoice']['nilai']) ?></span>
        <span class="lencana <?= $tuntas['invoice']['status'] === 'Sudah Bayar' ? 'hijau' : 'abu' ?>"><?= esc($tuntas['invoice']['status']) ?></span>
        <span style="margin-left:auto"><a class="tombol kecil abu" style="min-width:124px" href="<?= base_url('invoice') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('mata') ?></span> Lihat Invoice</a></span>
      <?php elseif ($adaBast): ?>
        <span class="kecil-teks">belum dibuat — nilai terisi otomatis sebesar sisa nilai BAST</span>
        <span style="margin-left:auto"><button type="button" class="tombol kecil" style="min-width:124px" onclick="bukaInvoiceSpkIni()"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Buat Invoice</button></span>
      <?php endif; ?>
    </div>
    <?php if (! empty($tuntas['invoice']) && $tuntas['invoice']['status'] === 'Sudah Bayar'): ?>
      <p class="kecil-teks" style="margin:10px 0 0">Rantai SPK ini <strong>sudah selesai</strong>: BAP, BAST, Invoice, dan pembayaran tercatat. Tinggal cetak berkasnya.</p>
    <?php elseif (! empty($tuntas['invoice'])): ?>
      <p style="margin:10px 0 0">Invoice menunggu pembayaran.<?php if (! empty($tuntas['pajak'])): ?> DPP <?= rp($tuntas['pajak']['dpp']) ?> · PPN <?= rp($tuntas['pajak']['ppn']) ?> · PPh 22 <?= rp($tuntas['pajak']['pph22']) ?> · bersih diterima penyedia <strong><?= rp($tuntas['pajak']['dibayar']) ?></strong>.<?php endif; ?></p>
      <p style="margin-top:10px"><a class="tombol" href="<?= base_url('invoice?tab=jurnal&invoice=' . (int) $tuntas['invoice']['id']) ?>" title="Catat Pembayaran di Jurnal" aria-label="Catat Pembayaran di Jurnal"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('uang') ?></span> Catat Bayar</a></p>
      <p class="kecil-teks">Semua pembayaran invoice dicatat di satu tempat: Jurnal Pembayaran. Di sana tersedia pilihan kanal, pemeriksaan saldo, pajak, pagu, dan tarik tunai otomatis.</p>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <p style="margin-bottom:0"><?php if (($tuntas['jml_bap'] ?? 0) > 0): ?><a class="tombol abu" href="<?= base_url('dokumen/cetak-spj/' . $s['id']) ?>" target="_blank" title="Cetak SPJ (Surat Pertanggungjawaban) Lengkap (SPK + BAP + BAST + Invoice)"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak SPJ Lengkap</a><?php else: ?><button type="button" class="tombol abu" disabled title="Cetak SPJ Lengkap tersedia sesudah BAP dibuat"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak SPJ Lengkap</button> <span class="kecil-teks">tersedia sesudah BAP dibuat</span><?php endif; ?>
  <?php foreach ($template_spk ?? [] as $tpl): ?>
    <a class="tombol ekspor" href="<?= base_url('template-laporan/render/' . $tpl['id'] . '?spk=' . $s['id']) ?>" title="Render SPK ini dari Template Laporan (.xlsx): <?= esc($tpl['nama']) ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('unduh') ?></span> Unduh Template</a>
  <?php endforeach; ?></p>
</details>
<?= modal_info('modal-info-bap-bast', 'Informasi BAP, BAST & Invoice', '<p style="margin-top:0;text-align:left">BAP dibuat dari rincian SPK; lengkapi tanggal pemeriksaan dan kondisi setiap barang lewat tombol Ubah BAP. <strong>Satu BAP hanya mempunyai satu BAST.</strong> Nomor surat mengikuti pola 422/&lt;JENIS&gt;/&lt;urut&gt;/&lt;tahun&gt;. Pengelolaan yang sama juga tersedia di halaman <a href="' . base_url('dokumen') . '">Dokumen</a>.</p>') ?>

<?php foreach ($daftar_bap ?? [] as $b): $itemsB = $items_per_bap[(int) $b['id']] ?? []; ?>
<?php
$tabelItem = '<div class="bungkus-tabel"><table><tr><th>Nama Barang</th><th class="angka">Jumlah</th><th>Satuan</th><th>Spesifikasi</th><th>Kondisi</th><th>Keterangan</th></tr>';
foreach ($itemsB as $it) {
    $selSpek = '<select data-select-cari name="spesifikasi[' . (int) $it['bd_id'] . ']" style="width:150px">';
    foreach (['Sesuai', 'Belum Sesuai'] as $sp) {
        $selSpek .= '<option' . (($it['spesifikasi'] ?? 'Sesuai') === $sp ? ' selected' : '') . '>' . $sp . '</option>';
    }
    $selSpek .= '</select>';
    $selKondisi = '<select data-select-cari name="kondisi[' . (int) $it['bd_id'] . ']" style="width:140px">';
    foreach (['Baik', 'Cukup', 'Kurang', 'Tidak Sesuai'] as $k) {
        $selKondisi .= '<option' . ($it['kondisi'] === $k ? ' selected' : '') . '>' . $k . '</option>';
    }
    $selKondisi .= '</select>';
    $tabelItem .= '<tr><td>' . esc($it['nama']) . '</td>'
        . '<td class="angka">' . des2((float) $it['qty']) . '</td>'
        . '<td>' . esc($it['satuan'] ?? '') . '</td>'
        . '<td>' . $selSpek . '</td>'
        . '<td>' . $selKondisi . '</td>'
        . '<td><input name="keterangan[' . (int) $it['bd_id'] . ']" value="' . esc($it['keterangan'] ?? '', 'attr') . '" style="width:100%"></td></tr>';
}
$tabelItem .= '</table></div>';
// Opsi select Pemeriksa Barang: nama pemeriksa panitia terisi dari
// Pengaturan; kosong = belum dipilih (cetakan memakai pemeriksa
// pertama). Nilai tersimpan yang sudah tidak ada di daftar tetap
// ditampilkan sebagai opsi agar tidak hilang diam-diam.
$opsiPemeriksa = ['' => '(Pemeriksa pertama di Pengaturan)'];
foreach ($pemeriksa_opsi ?? [] as $np) {
    $opsiPemeriksa[$np] = $np;
}
$pilihPemeriksa = trim((string) ($b['pemeriksa_barang'] ?? ''));
if ($pilihPemeriksa !== '' && ! isset($opsiPemeriksa[$pilihPemeriksa])) {
    $opsiPemeriksa[$pilihPemeriksa] = $pilihPemeriksa;
}
?>
<?= form_modal([
    'id' => 'modal-bap-' . (int) $b['id'],
    'judul' => 'Ubah BAP',
    'judul_ubah' => 'Ubah BAP urut ' . (int) $b['nomor_urut'] . ' — SPK Nomor ' . fmtSpk($s['nomor']),
    'aksi' => base_url('dokumen/bap-simpan/' . $b['id']),
    'lebar' => 860,
    'info_html' => '<p class="kecil-teks" style="margin:0 0 12px">Nomor surat: <strong>' . esc($b['surat']) . '</strong> · SPK tanggal <strong>' . esc(tgl($s['tanggal'] ?? null)) . '</strong> · periode <strong>' . esc(tgl($s['tgl_mulai'] ?? null)) . ' s.d. ' . esc(tgl($s['tgl_selesai'] ?? null)) . '</strong></p>',
    'kolom' => [
        ['nama' => 'nomor_urut', 'label' => 'Nomor Urut BAP (koreksi dokumen fisik)', 'jenis' => 'angka', 'wajib' => true, 'lipat' => 'Lanjutan — koreksi nomor surat'],
        ['nama' => 'tanggal', 'label' => 'Tanggal Pemeriksaan', 'jenis' => 'tanggal', 'min' => $buku_min ?? '', 'max' => $buku_max ?? '', 'petunjuk' => 'Bawaan: ' . ($b['tanggal_asal'] ?? 'satu aturan tanggal Belanja') . ' · Buku terbuka: ' . ($buku_label ?? '')],
        ['nama' => 'pemeriksa_barang', 'label' => 'Pemeriksa Barang', 'jenis' => 'pilihan', 'opsi' => $opsiPemeriksa, 'petunjuk' => 'Satu orang pemeriksa untuk BAP ini (dari Pengaturan).'],
    ],
    'catatan_html' => $tabelItem,
    'tombol' => ['simpan_teks' => 'Simpan', 'hapus' => false],
]) ?>
<?php endforeach; ?>

<?php
$semuaBast = $bast_umum ?? [];
foreach ($bast_per_bap ?? [] as $daftarBs) {
    foreach ($daftarBs as $bs) {
        $semuaBast[] = $bs;
    }
}
?>
<?php foreach ($semuaBast as $bs): ?>
<?php
$tabelBast = '<div class="bungkus-tabel"><table><tr><th>Nama Barang</th><th class="angka">Jumlah diserahkan</th><th class="angka">Jumlah diterima</th><th>Satuan</th><th>Kondisi</th></tr>';
foreach ($items_per_bast[(int) $bs['id']] ?? [] as $it) {
    $selKondisiBast = '<select data-select-cari name="kondisi_bast[' . (int) $it['detail_id'] . ']" style="width:120px">';
    foreach (['Baik', 'Rusak'] as $k) {
        $selKondisiBast .= '<option' . (($it['kondisi'] ?? 'Baik') === $k ? ' selected' : '') . '>' . $k . '</option>';
    }
    $selKondisiBast .= '</select>';
    $tabelBast .= '<tr><td>' . esc($it['nama']) . '</td>'
        . '<td class="angka">' . des2((float) $it['qty']) . '</td>'
        . '<td><input name="diterima[' . (int) $it['detail_id'] . ']" value="' . esc(number_format((float) $it['diterima'], 2, '.', ''), 'attr') . '" inputmode="decimal" style="width:110px;text-align:right"></td>'
        . '<td>' . esc($it['satuan'] ?? '') . '</td>'
        . '<td>' . $selKondisiBast . '</td></tr>';
}
$tabelBast .= '</table></div><p class="kecil-teks" style="margin:8px 0 0">Jumlah diterima terisi sama dengan jumlah diserahkan; ubah bila yang diterima berbeda. Nilai BAST untuk invoice tetap dihitung dari hasil pemeriksaan BAP.</p>';
?>
<?= form_modal([
    'id' => 'modal-bast-' . (int) $bs['id'],
    'judul' => 'Ubah BAST',
    'judul_ubah' => 'Ubah BAST urut ' . (int) $bs['nomor_urut'] . ' — SPK Nomor ' . fmtSpk($s['nomor']),
    'aksi' => base_url('dokumen/bast-simpan/' . $bs['id']),
    'lebar' => 860,
    'info_html' => '<p class="kecil-teks" style="margin:0 0 12px">Nomor surat: <strong>' . esc($bs['surat']) . '</strong>' . (! empty($bs['bap_id']) ? ' · BAP urut ' . (int) ($bs['bap_nomor_urut'] ?? 0) . ' tanggal <strong>' . esc(tgl($bs['bap_tanggal'] ?? null, '(tanggal belum diisi)')) . '</strong>' : ' · <em>belum tertaut BAP</em>') . '</p>',
    'kolom' => [
        ['nama' => 'nomor_urut', 'label' => 'Nomor Urut BAST (koreksi dokumen fisik)', 'jenis' => 'angka', 'wajib' => true, 'lipat' => 'Lanjutan — koreksi nomor surat'],
        ['nama' => 'tanggal', 'label' => 'Tanggal Serah Terima', 'jenis' => 'tanggal', 'min' => $buku_min ?? '', 'max' => $buku_max ?? '', 'petunjuk' => 'Buku terbuka: ' . ($buku_label ?? '')],
    ],
    'catatan_html' => $tabelBast,
    'tombol' => ['simpan_teks' => 'Simpan', 'hapus' => false],
]) ?>
<?php endforeach; ?>

<script>
// Peringatan kuning (tidak memblokir) bila tanggal terima barang
// form sekaligus lebih awal dari tanggal SPK.
(function () {
  var inp = document.getElementById('tanggal-terima-spk');
  var awas = document.getElementById('awas-tanggal-terima');
  if (!inp || !awas) return;
  var tglSpk = <?= json_encode((string) ($s['tanggal'] ?? '')) ?>;
  function periksa() { awas.hidden = !(tglSpk && inp.value && inp.value < tglSpk); }
  inp.addEventListener('input', periksa);
  inp.addEventListener('change', periksa);
  // Halaman yang dipulihkan browser dari cache (bfcache) tidak
  // menjalankan skrip ini lagi, tetapi nilai input bisa sudah
  // berubah — periksa ulang agar peringatan tidak tersisa keliru.
  window.addEventListener('pageshow', periksa);
  periksa();
})();
// Jembatan modal BAP/BAST: sesudah form_modal membuka (form.reset
// mengembalikan pilihan kondisi/spesifikasi ke nilai tersimpan),
// sinkronkan ulang widget select-cari.
function bukaModalBap(id, data) {
  window.bukaFormModal(id, data);
  var m = document.getElementById(id);
  if (m && window.perbaruiSelectCari) {
    m.querySelectorAll('select[data-select-cari]').forEach(function (sel) { window.perbaruiSelectCari(sel); });
  }
}
// Tombol + Buat Invoice: membuka modal form Invoice yang sama seperti
// di Register Invoice (invoice/_modal_form), dengan SPK ini langsung
// terpilih — warisan BAP/BAST dan nilai sisa terisi otomatis.
function bukaInvoiceSpkIni() {
  if (!window.bukaInvoiceBaru) return;
  window.bukaInvoiceBaru();
  var m = document.getElementById('modal-invoice');
  var sel = m ? m.querySelector('select[name="spk_id"]') : null;
  if (sel) {
    sel.value = <?= json_encode((string) $s['id']) ?>;
    sel.dispatchEvent(new Event('change', { bubbles: true }));
    if (window.perbaruiSelectCari) window.perbaruiSelectCari(sel);
  }
}
</script>
