<h1><?= esc($judul_buku ?? 'BUKU KAS UMUM') ?></h1>
<div class="nomor">PROGRAM REVITALISASI <?= esc(strtoupper((string) ($idn['nama_sekolah'] ?? ''))) ?><br>BULAN <?= esc(strtoupper(bulanTahun($bulan))) ?></div>
<?php
$fmtQty = static fn ($n) => rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ',');
$daftarRincian = static function (array $e) use ($fmtQty): array {
    $daftar = [];
    foreach (($e['rincian_belanja'] ?? []) as $r) {
        $daftar[] = [
            'uraian' => '<span class="rincian-buku">- ' . esc($fmtQty($r['qty'])) . ' ' . esc($r['satuan']) . ' ' . esc($r['nama']) . ' @' . rp($r['harga']) . '</span>',
            'jumlah' => '<span class="rincian-buku">' . rp($r['total']) . '</span>',
        ];
    }
    foreach (($e['rincian_upah'] ?? []) as $r) {
        $daftar[] = [
            'uraian' => '<span class="rincian-buku">- Upah ' . esc($r['jenis']) . ' ' . esc($fmtQty($r['orang_hari'])) . ' OH @' . rp($r['tarif']) . '</span>',
            'jumlah' => '<span class="rincian-buku">' . rp($r['total']) . '</span>',
        ];
    }
    return $daftar;
};
$sisiMasuk = array_values(array_filter($baris, static fn ($e) => (float) $e['masuk'] > 0));
$sisiKeluar = array_values(array_filter($baris, static fn ($e) => (float) $e['keluar'] > 0));
array_unshift($sisiMasuk, [
    'tanggal' => $tgl_saldo_awal ?? null,
    'uraian' => $label_saldo_awal ?? 'Saldo awal bulan',
    'nomor' => '',
    'masuk' => $saldo_awal,
    'saldo_awal' => true,
]);
$jumlahBaris = max(count($sisiMasuk), count($sisiKeluar));
$totalPenerimaan = (float) $saldo_awal + (float) ($total_masuk ?? 0);
?>
<table class="baris buku-dua-sisi buku-kas">
  <thead>
  <tr><th colspan="4">PENERIMAAN</th><th colspan="6">PENGELUARAN</th></tr>
  <tr>
    <th style="width:6%">Tanggal</th>
    <th style="width:15%">Uraian</th>
    <th class="tengah" style="width:4%">No Bukti</th>
    <th class="angka" style="width:10%">Jumlah (Rp)</th>
    <th style="width:6%">Tanggal</th>
    <th style="width:22%">Uraian</th>
    <th class="angka" style="width:8%">Jml (Rp)</th>
    <th class="tengah" style="width:4%">No Bukti</th>
    <th style="width:4%">Jenis Biaya</th>
    <th class="angka" style="width:9%">Jumlah (Rp)</th>
  </tr>
  </thead>
  <tbody>
  <?php for ($i = 0; $i < $jumlahBaris; $i++): ?>
    <?php $m = $sisiMasuk[$i] ?? null; ?>
    <?php $k = $sisiKeluar[$i] ?? null; ?>
    <?php $rincianK = $k !== null ? $daftarRincian($k) : []; ?>
    <?php /* Bila uraian penerimaan tidak kosong, sel sisi Penerimaan
             direntangkan (rowspan) menutupi baris utama + baris-baris
             rincian pengeluaran di bawahnya agar tidak ada baris
             kosong/jeda di sisi Penerimaan. */ ?>
    <?php $rentangMasuk = ($m !== null && trim((string) ($m['uraian'] ?? '')) !== '' && $rincianK !== []) ? 1 + count($rincianK) : 1; ?>
    <?php $attrRentang = $rentangMasuk > 1 ? ' rowspan="' . $rentangMasuk . '"' : ''; ?>
    <tr>
      <?php if ($m !== null): ?>
        <td<?= $attrRentang ?>><?= ! empty($m['saldo_awal']) ? '<strong>' . esc(tgl($m['tanggal'] ?? null)) . '</strong>' : esc(tgl($m['tanggal'] ?? null)) ?></td>
        <td<?= $attrRentang ?>><?= ! empty($m['saldo_awal']) ? '<strong>' . esc($m['uraian']) . '</strong>' : esc($m['uraian']) ?></td>
        <td class="tengah"<?= $attrRentang ?>><?= esc((string) ($m['nomor'] ?? '')) ?></td>
        <td class="angka"<?= $attrRentang ?>><?= ! empty($m['saldo_awal']) ? '<strong>' . rp($m['masuk']) . '</strong>' : rp($m['masuk']) ?></td>
      <?php else: ?>
        <td></td><td></td><td></td><td></td>
      <?php endif; ?>
      <?php if ($k !== null): ?>
        <td><?= esc(tgl($k['tanggal'] ?? null)) ?></td>
        <td><?= esc($k['uraian']) ?></td>
        <td class="angka"><?= rp($k['keluar']) ?></td>
        <td class="tengah"><?= esc((string) ($k['nomor'] ?? '')) ?></td>
        <td><?= esc($k['jenis_biaya'] ?? '—') ?></td>
        <td class="angka"><?= rp($k['keluar']) ?></td>
      <?php else: ?>
        <td></td><td></td><td></td><td></td><td></td><td></td>
      <?php endif; ?>
    </tr>
    <?php foreach ($rincianK as $r): ?>
      <tr>
        <?php if ($rentangMasuk === 1): ?><td></td><td></td><td></td><td></td><?php endif; ?>
        <td></td><td><?= $r['uraian'] ?></td>
        <td class="angka"><?= $r['jumlah'] ?></td>
        <td></td><td></td><td></td>
      </tr>
    <?php endforeach; ?>
  <?php endfor; ?>
  <tr><th colspan="4"></th><th colspan="5" style="text-align:left">Total Pengeluaran</th><th class="angka"><?= rp($total_keluar ?? 0) ?></th></tr>
  <tr><th colspan="4"></th><th colspan="5" style="text-align:left">Saldo Kas Umum</th><th class="angka"><?= rp($saldo_akhir) ?></th></tr>
  <tr><th colspan="3" style="text-align:left">Total Penerimaan</th><th class="angka"><?= rp($totalPenerimaan) ?></th><th colspan="5" style="text-align:left">Total Penerimaan</th><th class="angka"><?= rp($totalPenerimaan) ?></th></tr>
  </tbody>
</table>
<?php if (! empty($tutup)): ?>
<div class="pernyataan">
  <p>Pada hari ini, tanggal <?= esc(tgl($tgl_tutup ?? null)) ?>, Buku Kas Umum ditutup dengan keadaan/posisi buku sebagai berikut:</p>
  <table class="identitas">
    <tr><td>Saldo Buku Kas Umum</td><td>: <?= rp($saldo_akhir) ?></td></tr>
    <tr><td>Terdiri dari:</td><td></td></tr>
    <tr><td>1. Saldo Bank</td><td>: <?= rp($saldo_bank_akhir ?? 0) ?></td></tr>
    <tr><td>2. Saldo Kas Tunai</td><td>: <?= rp($saldo_tunai_akhir ?? 0) ?></td></tr>
    <tr><td>Perbedaan</td><td>: <?= rp((float) $saldo_akhir - (float) ($saldo_bank_akhir ?? 0) - (float) ($saldo_tunai_akhir ?? 0)) ?></td></tr>
  </table>
</div>
<?php endif; ?>
