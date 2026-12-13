<?php
/* Partial spk/detail: stepper Progres SPK (audit GUI 13 Des 2026).
   Lima tahap alur SPK dengan status visual selesai/kini/menunggu,
   diturunkan dari data $alur yang sama seperti sebelumnya; tautan
   tiap tahap melompat ke panelnya. Tahap kini = tahap pertama yang
   belum selesai. Gaya .stepper-spk di app.css (token --ui-*). */
$jumlahRincian = (int) ($alur['rincian'] ?? 0);
$jumlahBap = (int) ($alur['bap']['jumlah'] ?? 0);
$jumlahTerbap = (int) ($alur['bap']['terbap'] ?? 0);
$jumlahBast = (int) ($alur['bast']['jumlah'] ?? 0);
$bapBelumBast = (int) ($alur['bast']['bap_belum_bast'] ?? 0);
$jumlahInvoice = (int) ($alur['invoice']['jumlah'] ?? 0);
$invoiceBelumBayar = (int) ($alur['invoice']['belum_bayar'] ?? 0);
$invoiceSudahBayar = (int) ($alur['invoice']['sudah_bayar'] ?? 0);
$invoiceBelumBayarId = (int) ($alur['invoice']['invoice_belum_bayar_id'] ?? 0);
$adaBast = $jumlahBast > 0;
$tautanInvoice = $invoiceBelumBayarId > 0
    ? 'invoice/jurnal?invoice=' . $invoiceBelumBayarId
    : ($jumlahInvoice === 0 && $adaBast ? 'invoice/baru?spk=' . (int) $s['id'] : 'invoice');
$tahapSpk = [
    [
        'nama' => 'Rincian',
        'selesai' => $jumlahRincian > 0,
        'keterangan' => $jumlahRincian > 0 ? $jumlahRincian . ' baris barang' : 'Belum ada rincian',
        'tautan' => '#panel-barang',
        'label_tautan' => 'Lihat rincian',
    ],
    [
        'nama' => 'Pemeriksaan (BAP)',
        'selesai' => $jumlahRincian > 0 && $jumlahTerbap >= $jumlahRincian,
        'keterangan' => $jumlahTerbap . ' dari ' . $jumlahRincian . ' rincian ter-BAP',
        'tautan' => '#panel-bap-bast',
        'label_tautan' => 'Lihat BAP',
    ],
    [
        'nama' => 'Serah terima (BAST)',
        'selesai' => $adaBast && $bapBelumBast === 0,
        'keterangan' => $jumlahBast . ' BAST' . ($jumlahBap > 0 ? ' · ' . $bapBelumBast . ' BAP belum ada BAST' : ' · menunggu BAP'),
        'tautan' => '#panel-bap-bast',
        'label_tautan' => 'Lihat BAST',
    ],
    [
        'nama' => 'Invoice',
        'selesai' => $jumlahInvoice > 0,
        'keterangan' => $jumlahInvoice === 0
            ? ($adaBast ? 'Belum dibuat' : 'Menunggu BAST')
            : $jumlahInvoice . ' invoice · ' . $invoiceBelumBayar . ' belum dibayar',
        'tautan' => base_url($tautanInvoice),
        'label_tautan' => $invoiceBelumBayarId > 0 ? 'Buka invoice untuk dibayar' : ($jumlahInvoice === 0 && $adaBast ? 'Buat invoice' : 'Lihat invoice'),
    ],
    [
        'nama' => 'Pembayaran',
        'selesai' => $jumlahInvoice > 0 && $invoiceBelumBayar === 0,
        'keterangan' => $jumlahInvoice === 0
            ? 'Menunggu invoice'
            : ($invoiceBelumBayar > 0 ? $invoiceBelumBayar . ' invoice menunggu pembayaran' : $invoiceSudahBayar . ' invoice sudah dibayar'),
        'tautan' => base_url($invoiceBelumBayarId > 0 ? 'invoice/jurnal?invoice=' . $invoiceBelumBayarId : 'invoice/jurnal'),
        'label_tautan' => 'Buka Jurnal Pembayaran',
    ],
];
$indeksKini = null;
foreach ($tahapSpk as $i => $t) {
    if (! $t['selesai']) {
        $indeksKini = $i;
        break;
    }
}
?>
<section class="panel" aria-labelledby="alur-spk-judul">
  <h2 id="alur-spk-judul" style="margin-top:0">Progres SPK</h2>
  <ol class="stepper-spk">
    <?php foreach ($tahapSpk as $i => $t): ?>
    <?php $keadaan = $t['selesai'] ? 'selesai' : ($i === $indeksKini ? 'kini' : 'menunggu'); ?>
    <li class="stepper-tahap <?= $keadaan ?>"<?= $keadaan === 'kini' ? ' aria-current="step"' : '' ?>>
      <span class="stepper-bulat" aria-hidden="true"><?= $t['selesai'] ? '✓' : (string) ($i + 1) ?></span>
      <span class="stepper-isi">
        <strong><?= esc($t['nama']) ?></strong>
        <span class="kecil-teks"><?= esc($t['keterangan']) ?></span>
        <a href="<?= esc($t['tautan'], 'attr') ?>"><?= esc($t['label_tautan']) ?></a>
      </span>
    </li>
    <?php endforeach; ?>
  </ol>
</section>
