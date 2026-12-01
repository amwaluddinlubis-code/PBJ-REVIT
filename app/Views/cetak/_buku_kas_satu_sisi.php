<h1><?= esc($judul_buku ?? strtoupper($nama_buku)) ?></h1>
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
?>
<table class="identitas">
  <tr><td>Bulan</td><td>: <?= esc(bulanTahun($bulan)) ?></td></tr>
  <tr><td>Nama Sekolah</td><td>: <?= esc($idn['nama_sekolah'] ?? '') ?></td></tr>
  <tr><td>NPSN</td><td>: <?= esc($idn['npsn'] ?? '') ?></td></tr>
  <tr><td>Kabupaten</td><td>: <?= esc(($idn['kabupaten'] ?? '') !== '' ? $idn['kabupaten'] : '—') ?></td></tr>
  <tr><td>Provinsi</td><td>: <?= esc(($idn['provinsi'] ?? '') !== '' ? $idn['provinsi'] : '—') ?></td></tr>
</table>
<table class="baris buku-kas">
  <thead>
  <tr>
    <th style="width:36px">No</th>
    <th style="width:100px">Tanggal</th>
    <th>Uraian</th>
    <th class="tengah" style="width:70px">No Bukti</th>
    <th class="angka">Debet/Penerimaan (Rp.)</th>
    <th class="angka">Kredit/Pengeluaran (Rp.)</th>
    <th class="angka">Saldo (Rp.)</th>
  </tr>
  </thead>
  <tbody>
  <tr>
    <td></td>
    <td><strong><?= esc(tgl($tgl_saldo_awal ?? null)) ?></strong></td>
    <td><strong><?= esc($label_saldo_awal ?? 'Saldo awal bulan') ?></strong></td>
    <td></td><td></td><td></td>
    <td class="angka"><strong><?= rp($saldo_awal) ?></strong></td>
  </tr>
  <?php foreach ($baris as $i => $e): ?>
    <tr>
      <td><?= $i + 1 ?></td>
      <td><?= esc(tgl($e['tanggal'] ?? null)) ?></td>
      <td><?= esc($e['uraian']) ?></td>
      <td class="tengah"><?= esc((string) ($e['nomor'] ?? '')) ?></td>
      <td class="angka"><?= $e['masuk'] > 0 ? rp($e['masuk']) : '—' ?></td>
      <td class="angka"><?= $e['keluar'] > 0 ? rp($e['keluar']) : '—' ?></td>
      <td class="angka"><?= rp($e['saldo']) ?></td>
    </tr>
    <?php foreach ($daftarRincian($e) as $r): ?>
      <tr>
        <td></td><td></td>
        <td><?= $r['uraian'] ?></td>
        <td></td><td></td>
        <td class="angka"><?= $r['jumlah'] ?></td>
        <td></td>
      </tr>
    <?php endforeach; ?>
  <?php endforeach; ?>
  <tr>
    <th colspan="4" style="text-align:left">Jumlah</th>
    <th class="angka"><?= rp($total_masuk ?? 0) ?></th>
    <th class="angka"><?= rp($total_keluar ?? 0) ?></th>
    <th></th>
  </tr>
  <tr>
    <th colspan="6" style="text-align:left">Saldo akhir bulan (penutupan buku)</th>
    <th class="angka"><?= rp($saldo_akhir) ?></th>
  </tr>
  </tbody>
</table>
