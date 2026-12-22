<section class="dashboard-hero">
  <div>
    <span class="dashboard-kicker">Ringkasan aktivitas</span>
    <h1><?= esc($identitas['nama_sekolah'] ?? 'Sekolah') ?></h1>
    <p><?= esc($identitas['paket_pekerjaan'] ?? 'Belum ada paket pekerjaan') ?> · Tahun Anggaran <?= esc($identitas['tahun_anggaran'] ?? '') ?> · NPSN <?= esc($identitas['npsn'] ?? '') ?></p>
  </div>
  <div class="dashboard-aksi">
    <a class="tombol abu hero-sekunder" href="<?= base_url('rencana-belanja') ?>" title="Rencana Belanja" aria-label="Rencana Belanja"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('rencana') ?></span>Rencana</a>
    <a class="tombol hero-utama" href="<?= base_url('impor') ?>" title="Impor Dokumen" aria-label="Impor Dokumen"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('impor') ?></span>Impor</a>
  </div>
</section>
<div class="kartu-kpi dash-kpi<?= ! empty($cadangan) ? ' enam' : ' empat' ?>">
  <div class="kpi"><?= ikonKpi('uang') ?><div class="label">Total RAB</div><div class="nilai"><?= rp($totalRab) ?></div></div>
  <div class="kpi"><?= ikonKpi('spk') ?><div class="label">Total SPK Terdaftar</div><div class="nilai"><?= rp($totalSpk) ?></div></div>
  <div class="kpi"><?= ikonKpi('centang') ?><div class="label">Realisasi Dibayar (bersih PPh 22)</div><div class="nilai"><?= rp($realisasi) ?></div></div>
  <div class="kpi"><?= ikonKpi('sisa') ?><div class="label">Sisa Anggaran</div><div class="nilai"><?= rp($sisa) ?></div></div>
<?php if (! empty($cadangan)): ?>
  <div class="kpi"><?= ikonKpi('kunci') ?><div class="label">Pencadangan SPK Belum Terbayar</div><div class="nilai"><?= rp($cadangan['komitmen']) ?></div><div class="keterangan">Nilai SPK Aktif dan Menunggu Bayar yang belum terbayar — mengurangi pagu yang boleh dipakai SPK baru.</div></div>
  <div class="kpi"><?= ikonKpi('target') ?><div class="label">Pagu Tersedia untuk SPK Baru</div><div class="nilai"><?= rp($cadangan['tersedia']) ?></div><div class="keterangan">Pagu anggaran − sudah terbayar − pencadangan. Berbeda dari Sisa Anggaran di atas, yang dihitung dari Total RAB gedung, bukan pagu.</div></div>
<?php endif; ?>
</div>

<?php if (! empty($tindakLanjut)): ?>
<?php /* Satu tempat saja: panel "Langkah berikutnya" yang mengulang baris
   pertama tabel ini dihapus (audit Dashboard 12 Des 2026) — daftar
   Perlu Tindak Lanjut di bawah adalah satu-satunya penampilnya. */ ?>
<details class="panel panel-lipat" data-lipat-id="dash-tindak-lanjut" open>
  <summary>Perlu Tindak Lanjut (<?= count($tindakLanjut) ?>)</summary>
  <?php
  $barisTl = [];
  foreach ($tindakLanjut as $t) {
      $umurTl = (int) $t['umur'];
      $kelasUmur = $umurTl >= 90 ? 'merah' : ($umurTl >= 30 ? 'kuning' : 'abu');
      $barisTl[] = ['sel' => [
          (string) $t['jenis'],
          (string) $t['uraian'],
          ['html' => '<span class="lencana ' . $kelasUmur . '">' . $umurTl . ' hari</span>', 'angka' => true],
          ['html' => '<a class="tombol kecil abu" href="' . base_url($t['tautan']) . '">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('mata') . '</span> Buka Modul</a>'],
      ]];
  }
  echo tabel_bantu([
      'cari' => false, 'paginasi' => false,
      'kolom' => [
          ['judul' => 'Jenis', 'lebar' => '220px'],
          ['judul' => 'Uraian'],
          ['judul' => 'Umur', 'angka' => true, 'lebar' => '130px'],
          ['judul' => '', 'lebar' => '150px'],
      ],
      'baris' => $barisTl,
  ]);
  ?>
</details>
<?php endif; ?>

<?php if ($tanpaSpk->j > 0 || $invoiceCek || $sisaNegatif || ! empty($tahap2JatuhTempo) || ! empty($pecahCek) || ! empty($masterKonflik) || ($tanpaHarga ?? 0) > 0 || ($tanpaTarif ?? 0) > 0): ?>
<div class="peringatan">
  <?php $jmlPerhatian = (! empty($tahap2JatuhTempo) ? 1 : 0) + ($tanpaSpk->j > 0 ? 1 : 0) + count($invoiceCek) + count($sisaNegatif) + count($pecahCek ?? []) + (($tanpaHarga ?? 0) > 0 ? 1 : 0) + (($tanpaTarif ?? 0) > 0 ? 1 : 0) + count($masterKonflik ?? []); ?>
  <h2 class="judul-perhatian"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('peringatan') ?></span> Perlu Perhatian (<?= $jmlPerhatian ?>)</h2>
  <ul>
    <?php if (! empty($tahap2JatuhTempo)): ?>
      <li>Kemajuan fisik rata-rata sudah <strong><?= persen((float) $fisikRata) ?>%</strong> (≥ 50%) tetapi <strong>dana tahap 2 (30%) belum diterima</strong> —
        siapkan Laporan Kemajuan dan ajukan pencairan tahap 2 lewat menu <a href="<?= base_url('penerimaan-dana') ?>">Penerimaan Dana</a>.</li>
    <?php endif; ?>
    <?php if ($tanpaSpk->j > 0): ?>
      <li><strong><?= (int) $tanpaSpk->j ?> baris detail</strong> senilai <strong><?= rp($tanpaSpk->t) ?></strong> belum bernomor SPK —
        <a href="<?= base_url('spk?tab=belum') ?>">pasangkan nomornya</a>.</li>
    <?php endif; ?>
    <?php foreach ($invoiceCek as $c): ?>
      <li>Invoice No. <?= fmtInvoice($c['nomor_urut'], $c['tanggal'] ?? null) ?>: nilai <?= rp($c['nilai']) ?> tidak sama dengan total SPK <?= fmtSpk($c['spk_nomor']) ?> (<?= rp($c['total_spk']) ?>) — <a href="<?= base_url('invoice') ?>">periksa di Register Invoice</a>.</li>
    <?php endforeach; ?>
    <?php foreach ($sisaNegatif as $n): ?>
      <li>Sisa bahan negatif: <strong><?= esc($n['kode']) ?> <?= esc($n['nama']) ?></strong> — terpakai <?= vol((float) $n['terpakai'], 2) ?> dari RAB <?= vol((float) $n['qty_rab'], 2) ?> (kelebihan <?= vol((float) $n['terpakai'] - (float) $n['qty_rab'], 2) ?>) — <a href="<?= base_url('material?tab=sisa') ?>">lihat di Sisa Bahan</a>.</li>
    <?php endforeach; ?>
    <?php foreach ($pecahCek ?? [] as $p): ?>
      <li><?= esc($p) ?></li>
    <?php endforeach; ?>
    <?php if (($tanpaHarga ?? 0) > 0): ?>
      <li><strong><?= (int) $tanpaHarga ?> bahan</strong> belum punya harga acuan sehingga terhitung 0 di kebutuhan &amp; rencana belanja —
        <a href="<?= base_url('bahan') ?>">isi lewat panel Kelengkapan Harga &amp; Tarif</a>.</li>
    <?php endif; ?>
    <?php if (($tanpaTarif ?? 0) > 0): ?>
      <li><strong><?= (int) $tanpaTarif ?> jenis upah</strong> belum punya tarif sehingga terhitung 0 di kebutuhan upah —
        <a href="<?= base_url('bahan') ?>">isi lewat panel Kelengkapan Harga &amp; Tarif</a>.</li>
    <?php endif; ?>
    <?php foreach ($masterKonflik ?? [] as $k): ?>
      <li><strong>ALERT MASTER:</strong> <?= esc($k) ?> <a href="<?= base_url('bahan') ?>">Buka Master Bahan &amp; Upah</a></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<?php if (! empty($panelGedung)): ?>
<details class="panel panel-lipat" data-lipat-id="dash-gedung" open>
  <summary>Pembangunan Gedung — Dari Dokumen Perencana</summary>
  <?php
  $selPerubahan = static function ($nilai, $dasar = null) {
      if (abs($nilai) < 0.5) {
          return '<span class="kecil-teks">—</span>';
      }
      $h = '<span class="' . ($nilai > 0 ? 'perubahan-buruk' : 'perubahan-baik') . '">' . ($nilai > 0 ? '+' : '−') . rp(abs($nilai)) . '</span>';
      if ($dasar !== null && $dasar > 0) {
          $h .= ' <span class="kecil-teks">(' . persenPerubahan($nilai, $dasar) . '%)</span>';
      }
      return $h;
  };
  $barisPanelGedung = [];
  foreach ($panelGedung as $gd) {
      $barisPanelGedung[] = ['sel' => [
          ['html' => '<b>' . esc($gd['nama']) . '</b>'],
          ['teks' => rp($gd['boq_asli']), 'angka' => true],
          ['teks' => rp($gd['nilai_analisa']), 'angka' => true],
          ['html' => $selPerubahan($gd['perubahan'], $gd['boq_asli']), 'angka' => true],
          ['html' => '<div class="bar' . ($gd['persen_fisik'] >= 99.5 ? ' hijau' : '') . '"><div style="width:' . min(100, $gd['persen_fisik']) . '%"></div></div><span class="kecil-teks">' . persen($gd['persen_fisik']) . '%</span>'],
          ['html' => '<a class="tombol kecil abu" href="' . base_url('gedung/' . $gd['id']) . '">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('mata') . '</span> Buka</a>'],
      ]];
  }
  $barisPanelGedung[] = ['total' => [
      ['html' => '<b>Total ' . count($panelGedung) . ' gedung</b>'],
      ['html' => '<b>' . rp($panelTotal['asli']) . '</b>', 'angka' => true],
      ['html' => '<b>' . rp($panelTotal['analisa']) . '</b>', 'angka' => true],
      ['html' => '<b>' . (abs($panelTotal['perubahan']) < 0.5 ? '—' : $selPerubahan($panelTotal['perubahan'])) . '</b>', 'angka' => true],
      '',
      '',
  ], 'class' => 'total'];
  echo tabel_bantu([
      'cari' => 'Cari gedung…',
      'paginasi' => 10,
      'kolom' => [
          ['judul' => 'Gedung'],
          ['judul' => 'Nilai BOQ Asli', 'angka' => true],
          ['judul' => 'Nilai Analisa', 'angka' => true],
          ['judul' => 'Perubahan', 'angka' => true],
          ['judul' => 'Fisik'],
          ['judul' => 'Aksi'],
      ],
      'baris' => $barisPanelGedung,
  ]);
  ?>
  <?php if (isset($verifikasi)): ?>
  <p class="kecil-teks" style="margin-bottom:0">Total BOQ <b><?= (int) $verifikasi['gedung'] ?> gedung aktif</b>: <b><?= rp($verifikasi['total_boq']) ?></b> + biaya non-gedung <b><?= rp($verifikasi['biaya_lain']) ?></b> = <b><?= rp($verifikasi['total_semua']) ?></b> · Pagu anggaran: <b><?= rp($verifikasi['pagu']) ?></b> · Selisih: <b><?= rp($verifikasi['selisih']) ?></b><?php if ($verifikasi['pagu'] > 0 && $verifikasi['selisih'] < 0): ?> <span class="perubahan-buruk"><b>(melebihi pagu)</b></span><?php elseif ($verifikasi['pagu'] > 0 && $verifikasi['selisih'] == 0): ?> <span class="perubahan-baik"><b>(sesuai pagu)</b></span><?php endif; ?> — pantau pemakaiannya di <a href="<?= base_url('rencana-belanja') ?>">Rencana Belanja</a> dan <a href="<?= base_url('lpj') ?>">LPJ &amp; Realisasi</a>.</p>
  <?php endif; ?>
</details>
<?php endif; ?>

<details class="panel panel-lipat" data-lipat-id="dash-biaya-lain" open>
  <summary>Biaya Non-Gedung</summary>
  <?php if (! empty($panelBiayaLain)): ?>
  <?php
  $barisBiayaLain = [];
  foreach ($panelBiayaLain as $bl) {
      $barisBiayaLain[] = ['sel' => [
          (string) $bl['kelompok'],
          (string) $bl['uraian'],
          ['teks' => rp((float) $bl['jumlah']), 'angka' => true],
      ]];
  }
  $barisBiayaLain[] = ['total' => [
      ['html' => '<b>Total Biaya Non-Gedung</b>', 'colspan' => 2],
      ['html' => '<b>' . rp($biayaNonGedung ?? 0) . '</b>', 'angka' => true],
  ], 'class' => 'total'];
  echo tabel_bantu([
      'cari' => 'Cari biaya non-gedung…',
      'kolom' => [
          ['judul' => 'Kelompok'],
          ['judul' => 'Uraian'],
          ['judul' => 'Jumlah', 'angka' => true],
      ],
      'baris' => $barisBiayaLain,
  ]);
  ?>
  <p class="kecil-teks" style="margin-bottom:0">Kelola rinciannya di <a href="<?= base_url('biaya-non-gedung') ?>">Biaya Non-Gedung</a>.</p>
  <?php else: ?>
  <p class="kecil-teks" style="margin:0">Belum ada biaya non-gedung. Tambahkan di <a href="<?= base_url('biaya-non-gedung') ?>">Biaya Non-Gedung</a>.</p>
  <?php endif; ?>
</details>

<details class="panel panel-lipat" data-lipat-id="dash-spk" open>
  <summary>Ringkasan per SPK</summary>
  <?php
  $barisPerSpkDash = [];
  foreach ($perSpk as $s) {
      $barisPerSpkDash[] = ['sel' => [
          ['html' => '<a href="' . base_url('spk') . '">' . fmtSpk($s['nomor']) . '</a>'],
          (string) tgl($s['tanggal'] ?? null),
          (string) ($s['penyedia'] ?? '—'),
          (string) ($s['paket'] ?? '—'),
          ['teks' => (string) (int) $s['jumlah'], 'angka' => true],
          ['teks' => rp($s['nilai']), 'angka' => true],
          ['html' => '<span class="lencana ' . kelasStatusSpk(statusSpk($s)) . '">' . esc(statusSpk($s)) . '</span>'],
      ]];
  }
  echo tabel_bantu([
      'cari' => 'Cari SPK…',
      'paginasi' => 10,
      'kolom' => [
          ['judul' => 'No. SPK'],
          ['judul' => 'Tanggal'],
          ['judul' => 'Penyedia'],
          ['judul' => 'Paket'],
          ['judul' => 'Jml Bahan', 'angka' => true],
          ['judul' => 'Nilai', 'angka' => true],
          ['judul' => 'Status'],
      ],
      'baris' => $barisPerSpkDash,
  ]);
  ?>
</details>
