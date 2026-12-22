<?php
// Workspace Keuangan Paket 3: strip saldo (neto kas) + bruto yang
// belum bergerak, daftar Perlu Tindak Lanjut beraksi langsung
// terwarisi, KPI, kartu pekerjaan berstatus. Pencatatan tetap di
// modul pemiliknya — tombol di sini pintu masuk terisi awal.
$tautanJurnal = 'invoice?tab=jurnal' . (! empty($invoice_terpilih) ? '&invoice=' . (int) $invoice_terpilih : '');
$boleh = static fn (string $kunci): bool => ($aksesMenu[$kunci] ?? true) !== false;
$tindak = [];
if (! empty($invoice_belum) && $boleh('invoice')) {
    $tindak[] = [
        'jenis' => 'Invoice belum dibayar',
        'uraian' => (int) $invoice['belum'] . ' invoice belum dibayar senilai bruto ' . rp($invoice['sisa'])
            . ' — tertua Invoice ' . fmtInvoice($invoice_belum['nomor_urut'], $invoice_belum['tanggal'] ?? null)
            . ' (SPK ' . fmtSpk($invoice_belum['spk_nomor']) . (! empty($invoice_belum['penyedia']) ? ' — ' . $invoice_belum['penyedia'] : '')
            . ') bruto ' . rp($invoice_belum['nilai']) . '; neto ke penyedia sesudah pungut PPN/PPh 22 tampil di modal bayar.',
        'aksi' => '<a class="tombol kecil" href="' . base_url($tautanJurnal) . '" title="Catat Bayar invoice tertua yang belum dibayar"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('uang') . '</span> Catat Bayar</a>',
    ];
}
if ($boleh('bukti-setor')) {
    foreach ($kewajiban_kurang ?? [] as $k) {
        $tindak[] = [
            'jenis' => 'Pajak belum disetor',
            'uraian' => $k['label'] . ' masa ' . bulanTahun($k['masa']) . ' belum disetor ' . rp($k['kurang'])
                . ' (pungutan yang masih di kas — keluar dari Buku Bank saat disetor).',
            'aksi' => '<a class="tombol kecil" href="' . base_url('bukti-setor?setor=' . urlencode($k['jenis'] . '|' . $k['masa'])) . '" title="Setor ' . esc($k['label'], 'attr') . ' masa ' . esc(bulanTahun($k['masa']), 'attr') . ' sebesar kekurangan ' . rp($k['kurang']) . '"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('uang') . '</span> Setor</a>',
        ];
    }
}
if (! empty($tahap_kurang) && $boleh('penerimaan-dana')) {
    $tindak[] = [
        'jenis' => 'Dana tahap ' . (int) $tahap_kurang['tahap'] . ' kurang',
        'uraian' => 'Penerimaan Tahap ' . (int) $tahap_kurang['tahap'] . ' baru ' . rp($tahap_kurang['terima'])
            . ' dari target ' . rp($tahap_kurang['target']) . ' — kurang ' . rp($tahap_kurang['kurang'])
            . ($tahap_kurang['tahap'] === 2 ? ' (syarat Juknis: kemajuan fisik minimal 50%)' : '') . '.',
        'aksi' => '<a class="tombol kecil" href="' . base_url('penerimaan-dana?tahap=' . (int) $tahap_kurang['tahap']) . '" title="Catat Penerimaan Tahap ' . (int) $tahap_kurang['tahap'] . ' sebesar kekurangan ' . rp($tahap_kurang['kurang']) . '"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('tambah') . '</span> Catat Penerimaan</a>',
    ];
}
if (! empty($tutup_terlambat) && $boleh('buku-kas')) {
    $tindak[] = [
        'jenis' => 'Buku belum ditutup',
        'uraian' => 'Bulan Terbuka ' . ($bulan_terbuka['label'] ?? '') . ' sudah lewat bulan kalender berjalan tetapi bukunya belum ditutup — pencatatan masih masuk bulan itu sampai ditutup berurutan.',
        'aksi' => '<a class="tombol kecil abu" href="' . base_url('buku-kas#panel-tutup-buku') . '" title="Tutup Buku ' . esc($bulan_terbuka['label'] ?? '', 'attr') . '"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('kunci') . '</span> Tutup Buku</a>',
    ];
}
?>
<div class="panel" aria-label="Strip saldo keuangan">
  <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;justify-content:space-between">
    <strong>Keuangan<?= ! empty($bulan_terbuka) ? ' · Bulan Terbuka ' . esc($bulan_terbuka['label']) : ' · semua bulan sudah ditutup' ?></strong>
    <?php if ($boleh('buku-kas')): ?><a class="tombol kecil abu" href="<?= base_url('buku-kas') ?>" title="Buka Buku Kas"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('buku') ?></span> Buku Kas</a><?php endif; ?>
  </div>
  <div class="kartu-kpi ringkas" style="margin-top:10px">
    <div class="kpi"><?= ikonKpi('bank') ?><div class="label">Saldo Bank (neto kas)</div><div class="nilai"><?= rp($saldo_bank) ?></div><div class="keterangan">Uang nyata di bank sesudah pungut/setor tercatat.</div></div>
    <div class="kpi"><?= ikonKpi('uang') ?><div class="label">Kas Tunai (neto kas)</div><div class="nilai"><?= rp($saldo_tunai) ?></div><div class="keterangan">Uang nyata di kas tunai bendahara.</div></div>
    <div class="kpi"><?= ikonKpi('jurnal') ?><div class="label">Total Kas (neto)</div><div class="nilai"><?= rp($saldo_total) ?></div><div class="keterangan">Bank + tunai — bukan pagu, bukan bruto tagihan.</div></div>
    <div class="kpi"><?= ikonKpi('kalender') ?><div class="label">Belum Bergerak (bruto)</div><div class="nilai"><?= rp($invoice['sisa'] + $pajak_belum_setor) ?></div><div class="keterangan">Invoice belum dibayar bruto <?= rp($invoice['sisa']) ?> + pajak dipungut belum disetor <?= rp($pajak_belum_setor) ?>.</div></div>
  </div>
  <p class="kecil-teks" style="margin-bottom:0">Bruto vs neto: tagihan invoice dan upah tercatat <strong>bruto</strong>; pajak yang dipungut (PPN/PPh 22/PPh 21) baris tersendiri, jadi yang keluar kas ke penyedia/pekerja adalah <strong>neto/bersih</strong> (bruto − pungut). Upah tercatat bruto <?= rp($upah) ?> · PPh 21 dipungut <?= rp($upah_pph21) ?> · bersih keluar kas tunai <?= rp($upah_bersih) ?>. Saldo di atas neto kas dari Buku Kas yang sama.</p>
</div>

<details class="panel panel-lipat" data-lipat-id="keuangan-tindak-lanjut" open>
  <summary>Perlu Tindak Lanjut (<?= count($tindak) ?>)</summary>
  <?php if ($tindak === []): ?>
  <p style="margin:0">Semua beres — tidak ada invoice belum dibayar, kewajiban pajak belum disetor, kekurangan tahap dana, atau buku bulan lalu yang belum ditutup.</p>
  <?php else: ?>
  <?php
  $barisTl = [];
  foreach ($tindak as $t) {
      $barisTl[] = ['sel' => [
          (string) $t['jenis'],
          (string) $t['uraian'],
          ['html' => $t['aksi']],
      ]];
  }
  echo tabel_bantu([
      'cari' => false, 'paginasi' => false,
      'kolom' => [
          ['judul' => 'Jenis', 'lebar' => '210px'],
          ['judul' => 'Uraian'],
          ['judul' => 'Aksi', 'lebar' => '190px'],
      ],
      'baris' => $barisTl,
  ]);
  ?>
  <?php endif; ?>
</details>

<div class="kartu-kpi ringkas">
  <div class="kpi"><?= ikonKpi('inv') ?><div class="label">Invoice Belum Dibayar (bruto)</div><div class="nilai"><?= rp($invoice['sisa']) ?></div><div class="keterangan"><?= (int) $invoice['belum'] ?> dari <?= (int) $invoice['jumlah'] ?> invoice · sudah dibayar bruto <?= rp($invoice['terbayar']) ?>.</div></div>
  <div class="kpi"><?= ikonKpi('masuk') ?><div class="label">Dana Diterima</div><div class="nilai"><?= rp($penerimaan) ?></div><div class="keterangan"><?= $pagu > 0 ? 'dari pagu ' . rp($pagu) . ' (' . persen($pagu > 0 ? $penerimaan / $pagu * 100 : 0) . '%)' : 'pagu belum diisi di Pengaturan' ?>.</div></div>
  <div class="kpi"><?= ikonKpi('dok') ?><div class="label">Pajak Belum Disetor (pungut)</div><div class="nilai"><?= rp($pajak_belum_setor) ?></div><div class="keterangan"><?= count($kewajiban_kurang ?? []) ?> kewajiban jenis+masa berkekurangan.</div></div>
  <div class="kpi"><?= ikonKpi('upah') ?><div class="label">Upah Bersih Keluar Kas</div><div class="nilai"><?= rp($upah_bersih) ?></div><div class="keterangan">Bruto <?= rp($upah) ?> − PPh 21 <?= rp($upah_pph21) ?>.</div></div>
</div>

<div class="panel" aria-label="Jalur pencatatan keuangan">
  <h2 style="margin-top:0">Pilih pekerjaan</h2>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:8px">
    <?php if ($boleh('invoice')): ?><a class="panel" style="margin:0;text-decoration:none" href="<?= base_url('invoice') ?>"><strong>Invoice &amp; Pembayaran</strong><span class="kecil-teks" style="display:block;margin-top:4px"><?= (int) $invoice['belum'] ?> belum dibayar (bruto <?= rp($invoice['sisa']) ?>) — catat tagihan, lalu bayar melalui satu Jurnal Pembayaran.</span></a><?php endif; ?>
    <?php if ($boleh('penerimaan-dana')): ?><a class="panel" style="margin:0;text-decoration:none" href="<?= base_url('penerimaan-dana') ?>"><strong>Penerimaan Dana</strong><span class="kecil-teks" style="display:block;margin-top:4px"><?= ! empty($tahap_kurang) ? 'Tahap ' . (int) $tahap_kurang['tahap'] . ' kurang ' . rp($tahap_kurang['kurang']) . '.' : 'Kedua tahap lengkap diterima.' ?> Catat pencairan tahap 1 atau tahap 2.</span></a><?php endif; ?>
    <?php if ($boleh('upah')): ?><a class="panel" style="margin:0;text-decoration:none" href="<?= base_url('upah') ?>"><strong>Pembayaran Upah</strong><span class="kecil-teks" style="display:block;margin-top:4px">Bruto <?= rp($upah) ?> · bersih <?= rp($upah_bersih) ?> — catat Pekerja dan Tukang dalam satu transaksi.</span></a><?php endif; ?>
    <?php if ($boleh('bukti-setor')): ?><a class="panel" style="margin:0;text-decoration:none" href="<?= base_url('bukti-setor') ?>"><strong>Bukti Setor &amp; Pajak</strong><span class="kecil-teks" style="display:block;margin-top:4px"><?= count($kewajiban_kurang ?? []) ?> kewajiban belum disetor <?= rp($pajak_belum_setor) ?> — setor per kewajiban atau multi-jenis sekali jalan.</span></a><?php endif; ?>
    <?php if ($boleh('buku-kas')): ?><a class="panel" style="margin:0;text-decoration:none" href="<?= base_url('buku-kas') ?>"><strong>Buku Kas &amp; Tutup Buku</strong><span class="kecil-teks" style="display:block;margin-top:4px">Total kas neto <?= rp($saldo_total) ?><?= ! empty($bulan_terbuka) ? ' · Bulan Terbuka ' . esc($bulan_terbuka['label']) : ' · semua bulan tertutup' ?>.</span></a><?php endif; ?>
  </div>
</div>
