<div class="kartu-kpi">
  <div class="kpi"><?= ikonKpi('uang') ?><div class="label">Total RAB (Rp)</div><div class="nilai"><?= rp($totalRab) ?></div></div>
  <div class="kpi"><?= ikonKpi('spk') ?><div class="label">Total SPK (bernomor) (Rp)</div><div class="nilai"><?= rp($totalSpk) ?></div></div>
  <div class="kpi"><?= ikonKpi('inv') ?><div class="label">Total Invoice (Rp)</div><div class="nilai"><?= rp($totalInvoice) ?></div></div>
  <div class="kpi"><?= ikonKpi('centang') ?><div class="label">Realisasi Bersih (stl. PPh 22) (Rp)</div><div class="nilai"><?= rp($realisasi) ?></div></div>
  <div class="kpi"><?= ikonKpi('sisa') ?><div class="label">Sisa Anggaran (Rp)</div><div class="nilai<?= $sisa < 0 ? ' teks-turun' : '' ?>"><?= rp($sisa) ?></div><?php if ($sisa < 0): ?><div class="kecil-teks teks-turun">Realisasi melebihi Total RAB.</div><?php endif; ?></div>
</div>

<div class="panel">
  <h2>Anggaran per Gedung (dari RAB)</h2>
  <?php if ($totalRab <= 0): ?>
  <p class="kecil-teks" style="margin-bottom:0">Anggaran RAB per gedung belum terisi (semua 0), sehingga tabelnya tidak ditampilkan. Angka ini berasal dari qty RAB warisan pada Master Bahan; nilai BOQ gedung yang berjalan dapat dilihat di Dashboard dan LPJ &amp; Realisasi.</p>
  <?php else: ?>
  <?php
  $barisAnggaran = [];
  foreach ($gedung as $g) {
      $barisAnggaran[] = ['sel' => [
          (string) $g['label'],
          ['teks' => rp($g['anggaran']), 'angka' => true],
          ['teks' => persen($g['persen']) . '%', 'angka' => true],
      ]];
  }
  $barisAnggaran[] = ['total' => [
      ['teks' => 'TOTAL', 'gaya' => 'text-align:right'],
      ['teks' => rp($totalRab), 'angka' => true],
      '',
  ], 'class' => 'total'];
  echo tabel_bantu([
      'cari' => 'Cari gedung…',
      'kolom' => [
          ['judul' => 'Gedung'],
          ['judul' => 'Anggaran RAB (Rp)', 'angka' => true],
          ['judul' => 'Porsi', 'angka' => true],
      ],
      'baris' => $barisAnggaran,
  ]);
  ?>
  <?php endif; ?>
</div>

<div class="panel">
  <h2>Rekap per SPK</h2>
  <?php
  $barisPerSpk = [];
  foreach ($perSpk as $s) {
      $barisPerSpk[] = ['sel' => [
          fmtSpk($s['nomor']),
          (string) ($s['paket'] ?? '—'),
          (string) ($s['penyedia'] ?? '—'),
          ['html' => '<span class="lencana ' . kelasStatusSpk(statusSpk($s)) . '">' . esc(statusSpk($s)) . '</span>'],
          ['teks' => rp($s['nilai_spk']), 'angka' => true],
          ['teks' => rp($s['nilai_invoice']), 'angka' => true],
          ['teks' => (string) (int) $s['jumlah_bayar'], 'angka' => true],
      ]];
  }
  echo tabel_bantu([
      'cari' => 'Cari SPK…',
      'paginasi' => 25,
      'kolom' => [
          ['judul' => 'SPK'],
          ['judul' => 'Paket'],
          ['judul' => 'Penyedia'],
          ['judul' => 'Status'],
          ['judul' => 'Nilai SPK (Rp)', 'angka' => true],
          ['judul' => 'Nilai Invoice (Rp)', 'angka' => true],
          ['judul' => 'Sudah Dibayar (kali)', 'angka' => true],
      ],
      'baris' => $barisPerSpk,
  ]);
  ?>
</div>

<div class="panel">
  <h2>Cetak &amp; Unduh</h2>
  <div class="aksi md:col-span-2" style="margin:0">
    <a class="tombol abu" href="<?= base_url('laporan/cetak') ?>" target="_blank"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak Laporan</a>
    <a class="tombol ekspor" href="<?= base_url('laporan/ekspor-spk') ?>" title="Unduh Excel: Rekap SPK"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('unduh') ?></span> Excel Rekap SPK</a>
    <a class="tombol ekspor" href="<?= base_url('laporan/ekspor-material') ?>" title="Unduh Excel: Buku Material"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('unduh') ?></span> Excel Buku Material</a>
    <a class="tombol ekspor" href="<?= base_url('laporan/ekspor-sisa') ?>" title="Unduh Excel: Sisa Bahan"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('unduh') ?></span> Excel Sisa Bahan</a>
  </div>
  <p class="kecil-teks">Semua angka dan unduhan mengikuti sekolah aktif: <?= esc($sekolahAktif['nama_sekolah'] ?? '') ?>.</p>
</div>
