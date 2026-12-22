<?php $namaBulan = static fn ($ym) => bulanTahun($ym); ?>
<div class="tab" role="tablist" aria-label="Tab Buku Kas">
  <?php foreach (['bku' => 'Buku Kas Umum', 'bank' => 'Buku Bank', 'tunai' => 'Buku Kas Tunai', 'pajak' => 'Buku Pajak', 'spj' => 'SPJ Bulanan'] as $k => $label): ?>
    <a href="<?= base_url('buku-kas?buku=' . $k . '&bulan=' . $bulan) ?>"<?= $k === 'spj' ? ' class="aktif" aria-current="page"' : '' ?>><?= $label ?></a>
  <?php endforeach; ?>
</div>
<details class="panel panel-lipat" data-lipat-id="spj-panel" open>
  <summary>SPJ Bulanan — <?= esc($sekolahAktif['nama_sekolah'] ?? '') ?><?= tombol_info('modal-info-spj-bulanan', 'Informasi SPJ bulanan') ?></summary>

  <?php if ($daftar_tutup !== []): ?>
  <form method="get" action="<?= base_url('buku-kas') ?>" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">
    <input type="hidden" name="buku" value="spj">
    <select name="bulan" data-select-cari style="text-align:left">
      <?php foreach ($daftar_tutup as $b => $t): $ym = sprintf('%04d-%02d', (int) $t['tahun'], (int) $b); ?>
        <option value="<?= esc($ym) ?>"<?= $ym === $bulan ? ' selected' : '' ?>><?= esc($namaBulan($ym)) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="kecil abu"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('mata') ?></span> Tampilkan</button>
    <a class="tombol abu" href="<?= base_url('buku-kas/cetak?buku=bku&bulan=' . $bulan) ?>" target="_blank" title="Cetak BKU <?= esc($namaBulan($bulan), 'attr') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak BKU <?= esc($namaBulan($bulan)) ?></a>
  </form>
  <?php else: ?>
  <p style="margin:0">Belum ada bulan yang ditutup, jadi belum ada SPJ. Tutup dulu buku bulan berjalan di tab <a href="<?= base_url('buku-kas') ?>">Buku Kas Umum</a> (panel Tutup Buku Bulanan) — SPJ bulan itu terbentuk dari snapshot buktinya dan tampil di sini.</p>
  <?php endif; ?>
</details>
<?= modal_info('modal-info-spj-bulanan', 'Informasi SPJ Bulanan', '<p style="margin-top:0;text-align:left">Surat Pertanggungjawaban (SPJ) per bulan tertutup: daftar bukti dari snapshot beku Buku Kas Umum beserta rujukan dokumen asalnya. Bulan yang ditutup sebelum snapshot diterapkan ditandai belum lengkap — buka kembali &amp; tutup ulang bulan itu (admin) agar snapshotnya terbentuk.</p>') ?>

<?php if (empty($kpi_spj)): ?>
<div class="kartu-kpi ringkas" aria-label="KPI SPJ Bulanan">
  <div class="kpi"><?= ikonKpi('kalender') ?><div class="label">Saldo Awal SPJ</div><div class="nilai">—</div></div>
  <div class="kpi"><?= ikonKpi('masuk') ?><div class="label">Masuk (bruto penerimaan)</div><div class="nilai">—</div></div>
  <div class="kpi"><?= ikonKpi('keluar-uang') ?><div class="label">Keluar (bruto pengeluaran)</div><div class="nilai">—</div></div>
  <div class="kpi"><?= ikonKpi('sisa') ?><div class="label">Saldo Akhir (neto)</div><div class="nilai">—</div><div class="keterangan">Belum ada bulan tertutup — KPI terisi dari snapshot beku sesudah Tutup Buku pertama.</div></div>
</div>
<?php endif; ?>
<?php if ($daftar_tutup === []): ?>
<?php elseif ($tutup === null): ?>
<div class="panel"><p style="margin:0"><strong>Belum ada SPJ untuk bulan <?= esc($namaBulan($bulan)) ?>.</strong> SPJ terbentuk dari snapshot Buku Kas Umum saat buku bulan itu ditutup. Tutup dulu bukunya di menu <a href="<?= base_url('buku-kas') ?>">Buku Kas</a> (panel Tutup Buku Bulanan), lalu kembali ke halaman ini dan pilih bulan tersebut di atas.</p></div>
<?php elseif (! $snapshot_ada): ?>
<div class="panel peringatan-kuning" role="alert"><p style="margin:0"><strong>SPJ <?= esc($namaBulan($bulan)) ?> belum lengkap:</strong> bulan ini ditutup sebelum snapshot diterapkan sehingga daftar buktinya belum beku. Buka kembali buku bulan ini (admin) lalu tutup ulang agar snapshot &amp; nomor buktinya terbentuk.</p></div>
<?php else: ?>
<?php if (! empty($kpi_spj)): ?>
<div class="kartu-kpi ringkas" aria-label="KPI SPJ <?= esc($namaBulan($bulan), 'attr') ?>">
  <div class="kpi"><?= ikonKpi('kalender') ?><div class="label">Saldo Awal <?= esc($namaBulan($bulan)) ?></div><div class="nilai"><?= rp($kpi_spj['saldo_awal']) ?></div></div>
  <div class="kpi"><?= ikonKpi('masuk') ?><div class="label">Masuk (bruto penerimaan)</div><div class="nilai"><?= rp($kpi_spj['masuk']) ?></div></div>
  <div class="kpi"><?= ikonKpi('keluar-uang') ?><div class="label">Keluar (bruto pengeluaran)</div><div class="nilai"><?= rp($kpi_spj['keluar']) ?></div></div>
  <div class="kpi"><?= ikonKpi('sisa') ?><div class="label">Saldo Akhir (neto)</div><div class="nilai"><?= rp($kpi_spj['saldo_akhir']) ?></div><div class="keterangan"><?= (int) $kpi_spj['jumlah_bukti'] ?> bukti snapshot beku.</div></div>
</div>
<?php endif; ?>
<details class="panel panel-lipat" data-lipat-id="spj-bulan" open>
  <summary>Daftar Bukti SPJ — <?= esc($namaBulan($bulan)) ?></summary>
  <?php
  $tautanSumber = [
      'invoice' => ['label' => 'Jurnal Pembayaran', 'url' => 'invoice?tab=jurnal'],
      'upah' => ['label' => 'Pembayaran Upah', 'url' => 'upah'],
      'setor' => ['label' => 'Bukti Setor', 'url' => 'bukti-setor'],
      'manual' => ['label' => 'Buku Kas', 'url' => 'buku-kas'],
  ];
  $barisSpj = [];
  foreach ($baris as $e) {
      $ts = $tautanSumber[$e['sumber']] ?? $tautanSumber['manual'];
      $barisSpj[] = ['sel' => [
          (string) $e['nomor'],
          (string) tgl($e['tanggal'] ?? null),
          (string) $e['uraian'],
          (string) ($e['kanal'] === 'tunai' ? 'Tunai' : 'Bank'),
          ['teks' => $e['masuk'] > 0 ? rp($e['masuk']) : '—', 'angka' => true],
          ['teks' => $e['keluar'] > 0 ? rp($e['keluar']) : '—', 'angka' => true],
          ['html' => '<a href="' . base_url($ts['url']) . '">' . esc($ts['label']) . '</a>'],
      ]];
  }
  if ($baris === []) {
      $barisSpj[] = ['sel' => [['teks' => 'Tidak ada transaksi pada bulan ini — tidak ada bukti yang perlu dipertanggungjawabkan. Periksa bulan lain di pemilih di atas, atau isi bukunya di menu Buku Kas.', 'colspan' => 7]]];
  }
  echo tabel_bantu([
      'cari' => $baris === [] ? false : 'Cari bukti…', 'paginasi' => 25,
      'kolom' => [
          ['judul' => 'No. Bukti'],
          ['judul' => 'Tanggal'],
          ['judul' => 'Uraian'],
          ['judul' => 'Kanal'],
          ['judul' => 'Penerimaan', 'angka' => true],
          ['judul' => 'Pengeluaran', 'angka' => true],
          ['judul' => 'Dokumen Asal'],
      ],
      'baris' => $barisSpj,
  ]);
  ?>
  <p class="kecil-teks">Saldo awal <?= rp($tutup['saldo_awal']) ?> · total masuk <?= rp($tutup['total_masuk']) ?> · total keluar <?= rp($tutup['total_keluar']) ?> · saldo akhir <?= rp($tutup['saldo_akhir']) ?> — ditutup oleh <?= esc($tutup['ditutup_oleh'] ?? '—') ?> pada <?= esc((string) tglWaktu($tutup['ditutup_pada'] ?? null)) ?>.</p>
</details>
<?php endif; ?>
