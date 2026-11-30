<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title><?= esc($nama_buku) ?> <?= esc($bulan) ?></title></head><body>
<?= view('cetak/_gaya') ?>
<style>
  /* Khusus keempat buku kas (keputusan Wilda 1 Des 2026): tanpa kop
     surat dan orientasi A4 landscape. Aturan @page ini menimpa aturan
     bersama di _gaya.php hanya untuk dokumen cetak buku kas. */
  @page { size: A4 landscape; margin: 14mm 12mm; }
  @media screen { body { max-width: 273mm; } }
</style>
<?php /* Cetakan buku kas selaras format resmi Program Revitalisasi SMP 2026 (1 Des 2026):
         BKU mengikuti format 4.1 (tata letak dua sisi Penerimaan | Pengeluaran + pernyataan
         penutupan resmi); Buku Bank (4.3), Buku Pembantu Kas Tunai (4.2), dan Buku Pajak
         (tanpa format resmi — mengikuti pola 4.2/4.3) memakai tabel satu dengan kepala
         isian identitas. Tanpa kop surat, orientasi landscape. Baris pembayaran invoice
         menampilkan rincian barang yang dibeli sebagai baris rincian keterangan tersendiri
         di bawah baris utamanya (sub-jumlah sebaris persis dengan sub-uraiannya) — angka
         terhitung tetap baris jurnal pembayaran. Baris pembayaran upah menampilkan
         rincian upah per jenis tenaga dengan pola yang sama (sub-jumlah bruto OH × tarif;
         baris pungut PPh 21 di Buku Pajak tidak diberi rincian). Angka, urutan baris, dan
         snapshot bulan tertutup tidak berubah. */ ?>
<?php
// Format qty rincian belanja: desimal Indonesia tanpa nol ekor (1, 0,5, 1,25).
$fmtQty = static fn ($n) => rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ',');
// Daftar rincian keterangan satu baris buku (belanja + upah): pasangan
// sub-uraian & sub-jumlah yang dirender sebagai baris tabel tersendiri
// di bawah baris utamanya, agar sub-jumlah selalu sebaris persis dengan
// sub-uraiannya (keputusan Wilda 1 Des 2026) — kesejajaran dijamin
// struktur tabel, bukan perkiraan tinggi baris di dalam sel.
$daftarRincian = static function (array $e) use ($fmtQty): array {
    $daftar = [];
    foreach (($e['rincian_belanja'] ?? []) as $r) {
        $daftar[] = [
            'uraian' => '<span class="rincian-buku">Membeli ' . esc($fmtQty($r['qty'])) . ' ' . esc($r['satuan']) . ' ' . esc($r['nama']) . ' @' . rp($r['harga']) . '</span>',
            'jumlah' => '<span class="rincian-buku">' . rp($r['total']) . '</span>',
        ];
    }
    foreach (($e['rincian_upah'] ?? []) as $r) {
        $daftar[] = [
            'uraian' => '<span class="rincian-buku">Membayar Upah ' . esc($r['jenis']) . ' ' . esc($fmtQty($r['orang_hari'])) . ' OH @' . rp($r['tarif']) . '</span>',
            'jumlah' => '<span class="rincian-buku">' . rp($r['total']) . '</span>',
        ];
    }
    return $daftar;
};
?>
<?php if (($buku ?? 'bku') === 'bku'): ?>
<h1><?= esc($judul_buku ?? 'BUKU KAS UMUM') ?></h1>
<div class="nomor">PROGRAM REVITALISASI <?= esc(strtoupper((string) ($idn['nama_sekolah'] ?? ''))) ?><br>BULAN <?= esc(strtoupper(bulanTahun($bulan))) ?></div>
<?php
$sisiMasuk = array_values(array_filter($baris, static fn ($e) => (float) $e['masuk'] > 0));
$sisiKeluar = array_values(array_filter($baris, static fn ($e) => (float) $e['keluar'] > 0));
// Baris saldo awal bulan (bertanggal 1) menjadi baris pertama sisi penerimaan,
// seperti baris "Saldo Awal" pada format resmi.
array_unshift($sisiMasuk, ['tanggal' => $tgl_saldo_awal ?? null, 'uraian' => $label_saldo_awal ?? 'Saldo awal bulan', 'nomor' => '', 'masuk' => $saldo_awal, 'saldo_awal' => true]);
$jumlahBaris = max(count($sisiMasuk), count($sisiKeluar));
$totalPenerimaan = (float) $saldo_awal + (float) ($total_masuk ?? 0);
?>
<table class="baris buku-dua-sisi buku-kas">
  <tr><th colspan="4">PENERIMAAN</th><th colspan="6">PENGELUARAN</th></tr>
  <tr>
    <th style="width:8%">Tanggal</th><th style="width:15%">Uraian</th><th style="width:7%">No Bukti</th><th class="angka" style="width:10%">Jumlah (Rp)</th>
    <th style="width:8%">Tanggal</th><th style="width:13%">Uraian</th><th class="angka" style="width:9%">Jml (Rp)</th><th style="width:7%">No Bukti</th><th style="width:12%">Jenis Biaya</th><th class="angka" style="width:11%">Jumlah (Rp)</th>
  </tr>
  <?php for ($i = 0; $i < $jumlahBaris; $i++): $m = $sisiMasuk[$i] ?? null; $k = $sisiKeluar[$i] ?? null; ?>
  <tr>
    <?php if ($m !== null): ?>
    <td><?= ! empty($m['saldo_awal']) ? '<strong>' . esc(tgl($m['tanggal'] ?? null)) . '</strong>' : esc(tgl($m['tanggal'] ?? null)) ?></td>
    <td><?= ! empty($m['saldo_awal']) ? '<strong>' . esc($m['uraian']) . '</strong>' : esc($m['uraian']) ?></td>
    <td><?= esc((string) ($m['nomor'] ?? '')) ?></td>
    <td class="angka"><?= ! empty($m['saldo_awal']) ? '<strong>' . rp($m['masuk']) . '</strong>' : rp($m['masuk']) ?></td>
    <?php else: ?>
    <td></td><td></td><td></td><td></td>
    <?php endif; ?>
    <?php if ($k !== null): ?>
    <td><?= esc(tgl($k['tanggal'] ?? null)) ?></td>
    <td><?= esc($k['uraian']) ?></td>
    <td class="angka"><?= rp($k['keluar']) ?></td>
    <td><?= esc((string) ($k['nomor'] ?? '')) ?></td>
    <td><?= esc($k['jenis_biaya'] ?? '—') ?></td>
    <td class="angka"><?= rp($k['keluar']) ?></td>
    <?php else: ?>
    <td></td><td></td><td></td><td></td><td></td><td></td>
    <?php endif; ?>
  </tr>
  <?php /* Baris rincian sisi pengeluaran: satu baris tabel per item agar
           sub-jumlah sebaris persis dengan sub-uraiannya; sisi penerimaan
           kosong dan pemasangan baris dua sisi tidak berubah. */ ?>
  <?php if ($k !== null): foreach ($daftarRincian($k) as $r): ?>
  <tr>
    <td></td><td></td><td></td><td></td>
    <td></td><td><?= $r['uraian'] ?></td><td></td><td></td><td></td><td class="angka"><?= $r['jumlah'] ?></td>
  </tr>
  <?php endforeach; endif; ?>
  <?php endfor; ?>
  <tr><th colspan="4"></th><th colspan="5" style="text-align:left">Total Pengeluaran</th><th class="angka"><?= rp($total_keluar ?? 0) ?></th></tr>
  <tr><th colspan="4"></th><th colspan="5" style="text-align:left">Saldo Kas Umum</th><th class="angka"><?= rp($saldo_akhir) ?></th></tr>
  <tr><th colspan="3" style="text-align:left">Total Penerimaan</th><th class="angka"><?= rp($totalPenerimaan) ?></th><th colspan="5" style="text-align:left">Total Penerimaan</th><th class="angka"><?= rp($totalPenerimaan) ?></th></tr>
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
<?php else: ?>
<h1><?= esc($judul_buku ?? strtoupper($nama_buku)) ?></h1>
<table class="identitas">
  <tr><td>Bulan</td><td>: <?= esc(bulanTahun($bulan)) ?></td></tr>
  <tr><td>Nama Sekolah</td><td>: <?= esc($idn['nama_sekolah'] ?? '') ?></td></tr>
  <tr><td>NPSN</td><td>: <?= esc($idn['npsn'] ?? '') ?></td></tr>
  <tr><td>Kabupaten</td><td>: <?= esc(($idn['kabupaten'] ?? '') !== '' ? $idn['kabupaten'] : '—') ?></td></tr>
  <tr><td>Provinsi</td><td>: <?= esc(($idn['provinsi'] ?? '') !== '' ? $idn['provinsi'] : '—') ?></td></tr>
</table>
<table class="baris buku-kas">
  <tr><th style="width:36px">No</th><th style="width:100px">Tanggal</th><th>Uraian</th><th style="width:70px">No Bukti</th><th class="angka">Debet/Penerimaan (Rp.)</th><th class="angka">Kredit/Pengeluaran (Rp.)</th><th class="angka">Saldo (Rp.)</th></tr>
  <tr><td></td><td><strong><?= esc(tgl($tgl_saldo_awal ?? null)) ?></strong></td><td><strong><?= esc($label_saldo_awal ?? 'Saldo awal bulan') ?></strong></td><td></td><td></td><td></td><td class="angka"><strong><?= rp($saldo_awal) ?></strong></td></tr>
  <?php foreach ($baris as $i => $e): ?>
  <tr>
    <td><?= $i + 1 ?></td>
    <td><?= esc(tgl($e['tanggal'] ?? null)) ?></td>
    <td><?= esc($e['uraian']) ?></td>
    <td><?= esc((string) ($e['nomor'] ?? '')) ?></td>
    <td class="angka"><?= $e['masuk'] > 0 ? rp($e['masuk']) : '—' ?></td>
    <td class="angka"><?= $e['keluar'] > 0 ? rp($e['keluar']) : '—' ?></td>
    <td class="angka"><?= rp($e['saldo']) ?></td>
  </tr>
  <?php /* Baris rincian: satu baris tabel per item agar sub-jumlah
           sebaris persis dengan sub-uraiannya; sel lain kosong. */ ?>
  <?php foreach ($daftarRincian($e) as $r): ?>
  <tr><td></td><td></td><td><?= $r['uraian'] ?></td><td></td><td></td><td class="angka"><?= $r['jumlah'] ?></td><td></td></tr>
  <?php endforeach; ?>
  <?php endforeach; ?>
  <tr><th colspan="4" style="text-align:left">Jumlah</th><th class="angka"><?= rp($total_masuk ?? 0) ?></th><th class="angka"><?= rp($total_keluar ?? 0) ?></th><th></th></tr>
  <tr><th colspan="6" style="text-align:left">Saldo akhir bulan (penutupan buku)</th><th class="angka"><?= rp($saldo_akhir) ?></th></tr>
</table>
<?php endif; ?>
<?php if (! empty($tutup) && ($tutup['saldo_koran'] ?? null) !== null): ?>
<p><strong>Rekonsiliasi akhir bulan</strong> — saldo rekening koran bank: <?= rp($tutup['saldo_koran']) ?> · selisih bank: <?= rp($tutup['selisih_bank'] ?? 0) ?> · kas fisik hasil opname: <?= rp($tutup['kas_fisik'] ?? 0) ?> · selisih tunai: <?= rp($tutup['selisih_tunai'] ?? 0) ?><?= (float) ($tutup['bunga_bank'] ?? 0) > 0 ? ' · bunga bank: ' . rp($tutup['bunga_bank']) : '' ?><?= (float) ($tutup['biaya_bank'] ?? 0) > 0 ? ' · biaya bank: ' . rp($tutup['biaya_bank']) : '' ?><?= ! empty($tutup['penjelasan_rekon']) ? '<br>Penjelasan: ' . esc($tutup['penjelasan_rekon']) : '' ?></p>
<?php endif; ?>
<div style="text-align:right;margin-top:18px"><?= esc($tempat_ttd ?? '') ?><?= ($tempat_ttd ?? '') !== '' ? ', ' : '' ?><?= esc(tgl($tgl_tutup ?? null)) ?></div>
<div class="ttd">
  <div class="kol">Mengetahui,<br>Kepala Satuan Pendidikan<div class="ruang"></div><strong><?= esc($idn['kepsek_nama'] ?? '') ?></strong><?= ! empty($idn['kepsek_nip']) ? '<br>NIP ' . esc($idn['kepsek_nip']) : '' ?></div>
  <div class="kol">Ketua P2SP<div class="ruang"></div><strong><?= esc($idn['ketua_nama'] ?? '') ?></strong></div>
  <div class="kol">Bendahara<div class="ruang"></div><strong><?= esc(($idn['bendahara_nama'] ?? '') !== '' ? $idn['bendahara_nama'] : ($idn['sekretaris_nama'] ?? '')) ?></strong></div>
</div>
</body></html>
