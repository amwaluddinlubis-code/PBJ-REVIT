<?php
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
?>
<section class="panel" aria-labelledby="alur-spk-judul">
  <h2 id="alur-spk-judul" style="margin-top:0">Progres SPK</h2>
  <ol class="grid grid-cols-1 md:grid-cols-5 gap-2" style="margin:0;padding-left:22px">
    <li>
      <strong>Rincian</strong><br>
      <span class="kecil-teks"><?= $jumlahRincian > 0 ? $jumlahRincian . ' baris barang' : 'Belum ada rincian' ?></span><br>
      <a href="#panel-barang">Lihat rincian</a>
    </li>
    <li>
      <strong>Pemeriksaan (BAP)</strong><br>
      <span class="kecil-teks"><?= $jumlahTerbap ?> dari <?= $jumlahRincian ?> rincian ter-BAP</span><br>
      <a href="#panel-bap-bast">Lihat BAP</a>
    </li>
    <li>
      <strong>Serah terima (BAST)</strong><br>
      <span class="kecil-teks">
        <?= $jumlahBast ?> BAST<?= $jumlahBap > 0 ? ' · ' . $bapBelumBast . ' BAP belum ada BAST' : ' · menunggu BAP' ?>
      </span><br>
      <a href="#panel-bap-bast">Lihat BAST</a>
    </li>
    <li>
      <strong>Invoice</strong><br>
      <span class="kecil-teks">
        <?php if ($jumlahInvoice === 0): ?><?= $adaBast ? 'Belum dibuat' : 'Menunggu BAST' ?>
        <?php else: ?><?= $jumlahInvoice ?> invoice · <?= $invoiceBelumBayar ?> belum dibayar<?php endif; ?>
      </span><br>
      <a href="<?= base_url($tautanInvoice) ?>"><?= $invoiceBelumBayarId > 0 ? 'Buka invoice untuk dibayar' : ($jumlahInvoice === 0 && $adaBast ? 'Buat invoice' : 'Lihat invoice') ?></a>
    </li>
    <li>
      <strong>Pembayaran</strong><br>
      <span class="kecil-teks">
        <?php if ($jumlahInvoice === 0): ?>Menunggu invoice
        <?php elseif ($invoiceBelumBayar > 0): ?><?= $invoiceBelumBayar ?> invoice menunggu pembayaran
        <?php else: ?><?= $invoiceSudahBayar ?> invoice sudah dibayar<?php endif; ?>
      </span><br>
      <a href="<?= base_url($invoiceBelumBayarId > 0 ? 'invoice/jurnal?invoice=' . $invoiceBelumBayarId : 'invoice/jurnal') ?>">Buka Jurnal Pembayaran</a>
    </li>
  </ol>
</section>
