<div class="panel">
  <h2>Laporan Kemajuan &amp; Laporan Akhir — <?= esc($sekolahAktif['nama_sekolah'] ?? '') ?><?= tombol_info('modal-info-laporan-kemajuan', 'Informasi laporan kemajuan & akhir') ?></h2>
  <?= modal_info('modal-info-laporan-kemajuan', 'Informasi Laporan Kemajuan & Akhir', '<p style="margin-top:0;text-align:left">Mengikuti format dokumen Juknis Revitalisasi SMP 2026. <b>Laporan Kemajuan</b> dipakai untuk pengajuan pencairan dana tahap 2 (syarat: kemajuan penyelesaian pekerjaan minimal 50%, dilampiri foto). <b>Laporan Akhir</b> dibuat setelah pekerjaan selesai 100%, memuat dana awal, dana yang digunakan, dan sisa dana. Nomor SK PPK dan nomor PKS pada format resmi diisi manual pada hasil cetak karena tidak tersimpan di aplikasi.</p>') ?>
  <div class="kartu-kpi">
    <div class="kpi"><?= ikonKpi('lpj') ?><div class="label">Kemajuan Fisik Keseluruhan</div><div class="nilai"><?= persen($fisik) ?>%</div></div>
    <div class="kpi"><?= ikonKpi('masuk') ?><div class="label">Dana Diterima (Rp)</div><div class="nilai"><?= rp($diterima) ?></div></div>
    <div class="kpi"><?= ikonKpi('centang') ?><div class="label">Dana Digunakan (terbayar) (Rp)</div><div class="nilai"><?= rp($digunakan) ?></div></div>
    <div class="kpi"><?= ikonKpi('sisa') ?><div class="label">Sisa Dana (Rp)</div><div class="nilai"><?= rp($sisa) ?></div></div>
  </div>
  <div class="aksi" style="justify-content:flex-start;gap:8px">
    <a class="tombol abu" href="<?= base_url('laporan-kemajuan/cetak-kemajuan') ?>" target="_blank"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak Laporan Kemajuan</a>
    <a class="tombol abu" href="<?= base_url('laporan-kemajuan/cetak-akhir') ?>" target="_blank" title="Cetak Laporan Akhir 100%"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak Akhir 100%</a>
  </div>
  <?php if ($fisik < 50): ?><p class="kecil-teks">Kemajuan fisik saat ini <?= persen($fisik) ?>% — belum mencapai syarat 50% untuk pengajuan tahap 2.</p><?php endif; ?>
  <?php if ($setor_sisa > 0): ?><p class="kecil-teks">Sisa dana yang sudah disetor kembali ke kas negara: <?= rp($setor_sisa) ?> (lihat menu Bukti Setor &amp; Pajak).</p><?php endif; ?>
  <p class="kecil-teks">Dokumentasi foto terlampir: sebelum <?= (int) ($foto['sebelum'] ?? 0) ?> · proses <?= (int) ($foto['proses'] ?? 0) ?> · akhir <?= (int) ($foto['akhir'] ?? 0) ?> — kelola di menu <a href="<?= base_url('foto-progres') ?>">Foto Progres</a>.</p>
</div>

<div class="panel">
  <h2>Kemajuan per Gedung</h2>
  <?php
  $barisKemajuan = [];
  foreach ($gedung as $g) {
      $barisKemajuan[] = ['sel' => [
          ['html' => '<a href="' . base_url('gedung/' . (int) ($g['id'] ?? 0) . '/realisasi') . '">' . esc($g['nama']) . '</a>'],
          ['teks' => rp($g['nilai_boq']), 'angka' => true],
          ['teks' => rp($g['nilai_realisasi']), 'angka' => true],
          ['teks' => persen((float) $g['persen_fisik']) . '%', 'angka' => true],
      ]];
  }
  if ($gedung === []) {
      $barisKemajuan[] = ['sel' => [['teks' => 'Belum ada gedung dari dokumen perencana.', 'colspan' => 4]]];
  }
  $barisKemajuan[] = ['sel' => [
      ['html' => '<b>Total</b>'],
      ['html' => '<b>' . rp($total_boq) . '</b>', 'angka' => true],
      ['html' => '<b>' . rp($total_realisasi) . '</b>', 'angka' => true],
      ['html' => '<b>' . persen($fisik) . '%</b>', 'angka' => true],
  ]];
  echo tabel_bantu([
      'kolom' => [
          ['judul' => 'Gedung / Paket'],
          ['judul' => 'Nilai BOQ (Rp)', 'angka' => true],
          ['judul' => 'Nilai Realisasi (Rp)', 'angka' => true],
          ['judul' => 'Kemajuan Fisik', 'angka' => true],
      ],
      'baris' => $barisKemajuan,
  ]);
  ?>
</div>
