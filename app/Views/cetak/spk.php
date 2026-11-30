<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>SPK <?= esc($nomor) ?></title></head><body>
<?= view('cetak/_gaya') ?>
<?= view('cetak/_kop', ['idn' => $idn]) ?>
<?php /* Dua jenis halaman cetak untuk SPK yang sama (keputusan Wilda 30 Nov 2026): 'penyedia' = bersih untuk penyedia (baris bahan tergabung saja, tanpa informasi pekerja/tenaga dan tanpa peruntukan gedung); 'pengingat' = internal lengkap (baris bahan + peruntukan per pekerjaan/gedung + kebutuhan tenaga kerja). Sejak 1 Des 2026 varian Penyedia mengikuti struktur format resmi 2.5 Surat Perintah Kerja (kepala isian + RINCIAN PEKERJAAN + PPN/Pengiriman/Asuransi/Total Pembayaran + INSTRUKSI KE PENYEDIA + tanda tangan Penyedia/Pelaksana + Mengetahui Kepala Sekolah); varian Pengingat tidak berubah. */ ?>
<?php $pengingat = ($varian_cetak ?? 'penyedia') === 'pengingat'; ?>
<?php if ($pengingat): ?>
<h1><?= $pengingat ? 'SPK Pengingat (Internal)' : 'Surat Perintah Kerja (SPK)' ?></h1>
<div class="nomor">Nomor : <?= esc($nomor) ?></div>
<?php if ($pengingat): ?>
<p><em>Dokumen internal panitia — salinan lengkap SPK ini beserta peruntukan bahan per pekerjaan/gedung dan perkiraan kebutuhan tenaga kerja. Halaman ini tidak diserahkan kepada penyedia.</em></p>
<?php endif; ?>
<p>Pada hari ini, <?= esc($hariTanggal) ?>, kami yang bertanda tangan di bawah ini:</p>
<table>
  <tr><td style="width:170px">Nama</td><td>: <strong><?= esc($idn['ketua_nama'] ?? '') ?></strong></td></tr>
  <tr><td>Jabatan</td><td>: Ketua Panitia P2SP <?= esc($idn['nama_sekolah'] ?? '') ?></td></tr>
  <tr><td>Alamat</td><td>: <?= esc($idn['alamat'] ?? '') ?>, <?= esc($idn['kecamatan'] ?? '') ?></td></tr>
</table>
<p style="text-align:center">Selanjutnya disebut <strong>PIHAK KESATU</strong></p>
<table>
  <tr><td style="width:170px">Nama Perusahaan</td><td>: <strong><?= esc($s['penyedia'] ?? '') ?></strong></td></tr>
  <tr><td>Nama Penandatangan</td><td>: <?= esc($s['ttd_penyedia'] ?? '') ?></td></tr>
  <tr><td>Alamat</td><td>: <?= esc($s['penyedia_alamat'] ?? '') ?></td></tr>
</table>
<p style="text-align:center">Selanjutnya disebut <strong>PIHAK KEDUA</strong></p>
<p>PIHAK KESATU memerintahkan PIHAK KEDUA untuk melaksanakan pekerjaan <strong><?= esc($s['paket'] ?? '') ?></strong> pada paket <?= esc($idn['paket_pekerjaan'] ?? '') ?> Tahun Anggaran <?= esc($idn['tahun_anggaran'] ?? '') ?>, dengan rincian:</p>
<table class="baris">
  <tr><th>No</th><th>Nama Bahan</th><th class="angka">Qty</th><th>Satuan</th><th class="angka">Harga Satuan</th><th class="angka">Jumlah</th></tr>
  <?php $no = 1; $multiGedung = $pengingat && count(array_unique(array_filter(array_map(static fn ($x) => $x['gedung_rincian'] ?? null, $detail)))) > 1; $gedungLalu = null; foreach ($detail as $d): ?>
  <?php if ($multiGedung && ($d['gedung_rincian'] ?? null) !== $gedungLalu): $gedungLalu = $d['gedung_rincian'] ?? null; ?>
  <tr><th colspan="6" style="text-align:left">Untuk Gedung: <?= esc($gedungLalu ?? '—') ?></th></tr>
  <?php endif; ?>
  <tr><td><?= $no++ ?></td><td><?= esc($d['nama']) ?></td><td class="angka"><?= number_format((float) $d['qty'], 2, ',', '.') ?></td><td><?= esc($d['satuan'] ?? '') ?></td><td class="angka"><?= rp($d['harga']) ?></td><td class="angka"><?= rp($d['total']) ?></td></tr>
  <?php endforeach; ?>
  <tr><th colspan="5" style="text-align:right">Nilai Kontrak</th><th class="angka"><?= rp($total) ?></th></tr>
</table>
<?php if ($pengingat && ! empty($peruntukan)): ?>
<p style="margin-bottom:4px">Peruntukan bahan per pekerjaan/gedung:</p>
<table class="baris">
  <tr><th style="width:40px">No</th><th>Nama Bahan</th><th>Pekerjaan</th><th>Gedung</th><th class="angka">Qty Peruntukan</th><th>Satuan</th></tr>
  <?php $noP = 1; foreach ($detail as $d): foreach ($peruntukan[(int) ($d['detail_id'] ?? 0)] ?? [] as $pu): ?>
  <tr><td><?= $noP++ ?></td><td><?= esc($d['nama']) ?></td><td><?= esc($pu['pekerjaan'] ?? '— (gedung saja)') ?></td><td><?= esc($pu['gedung'] ?? '—') ?></td><td class="angka"><?= number_format((float) $pu['qty'], 3, ',', '.') ?></td><td><?= esc($d['satuan'] ?? '') ?></td></tr>
  <?php endforeach; endforeach; ?>
</table>
<?php endif; ?>
<?php if ($pengingat && ! empty($tenaga)): ?>
<p style="margin-bottom:4px">Perkiraan kebutuhan tenaga kerja untuk paket ini:</p>
<table class="baris">
  <tr><th style="width:40px">No</th><th>Jenis Tenaga</th><th>Keahlian</th><th class="angka">Kebutuhan (OH)</th><th class="angka">Perkiraan Orang</th></tr>
  <?php $noT = 1; $totOhT = 0; $totOrangT = 0; foreach ($tenaga as $t): $totOhT += (float) $t['oh']; $totOrangT += (int) ($t['jumlah_orang'] ?? 0); ?>
  <tr><td><?= $noT++ ?></td><td><?= esc($t['jenis']) ?></td><td><?= esc($t['keahlian'] ?? '—') ?></td><td class="angka"><?= number_format((float) $t['oh'], 2, ',', '.') ?></td><td class="angka"><?= $t['jumlah_orang'] === null ? '—' : (int) $t['jumlah_orang'] ?></td></tr>
  <?php endforeach; ?>
  <tr><th colspan="3" style="text-align:right">Total</th><th class="angka"><?= number_format($totOhT, 2, ',', '.') ?></th><th class="angka"><?= $totOrangT ?></th></tr>
</table>
<?php endif; ?>
<p>Nilai kontrak sebesar <strong><?= rp($total) ?></strong> (terbilang: <em><?= esc(trim($terbilang)) ?> Rupiah</em>). Jangka waktu pelaksanaan: <?= esc(tgl($s['tgl_mulai'] ?? null)) ?> s.d. <?= esc(tgl($s['tgl_selesai'] ?? null)) ?>. Pembayaran dilakukan setelah barang diterima dan dituangkan dalam Berita Acara Serah Terima.</p>
<div class="ttd">
  <div class="kol tengah">PIHAK KEDUA<br><?= esc($s['penyedia'] ?? '') ?><div class="ruang"></div><strong><?= esc($s['ttd_penyedia'] ?? '') ?></strong></div>
  <div class="kol tengah">PIHAK KESATU<br>Ketua Panitia P2SP<div class="ruang"></div><strong><?= esc($idn['ketua_nama'] ?? '') ?></strong></div>
</div>
<div class="ttd"><div class="kol tengah" style="margin:0 auto">Mengetahui,<br>Kepala Sekolah<div class="ruang"></div><strong><?= esc($idn['kepsek_nama'] ?? '') ?></strong><br>NIP. <?= esc($idn['kepsek_nip'] ?? '') ?></div></div>
<?php else: ?>
<?php /* Cetak untuk Penyedia — struktur format resmi 2.5 Surat Perintah Kerja. Harga rincian sudah termasuk PPN (konvensi aplikasi, sama dengan invoice): baris PPN menampilkan PPN yang terkandung di harga baris bertanda pajak, Biaya Pengiriman/Asuransi Rp 0 (tidak ada datanya), Total Pembayaran = jumlah TOTAL HARGA = nilai SPK seperti sebelumnya. */ ?>
<?php $tempat = trim((string) ($idn['kabupaten'] ?? '')) ?: trim((string) ($idn['kecamatan'] ?? '')); ?>
<div style="display:flex; justify-content:space-between; gap:30px; align-items:flex-start">
  <div>
    <h1 style="text-align:left; margin-bottom:10px">Surat Perintah Kerja (SPK)</h1>
    <table class="identitas" style="margin:0">
      <tr><td>Paket Pekerjaan</td><td>: <?= esc($s['paket'] ?? '') ?></td></tr>
    </table>
  </div>
  <table class="identitas" style="margin:0">
    <tr><td>Nama Satuan Pendidikan</td><td>: <?= esc($idn['nama_sekolah'] ?? '') ?></td></tr>
    <tr><td>No SPK</td><td>: <?= esc($nomor) ?></td></tr>
    <tr><td>Tanggal SPK</td><td>: <?= esc(tgl($s['tanggal'] ?? null)) ?></td></tr>
    <tr><td>Tanggal Negosiasi</td><td>: <?= esc($tanggalNegosiasi ?? '—') ?></td></tr>
  </table>
</div>
<p>SPK ini mulai berlaku efektif terhitung sejak tanggal ditetapkan dan penyelesaian keseluruhan pekerjaan sebagaimana dimaksud dalam SPK ini.</p>
<table>
  <tr><td style="width:300px"><strong>WAKTU PELAKSANAAN PEKERJAAN</strong></td><td>: <?= esc(tgl($s['tgl_mulai'] ?? null)) ?></td></tr>
  <tr><td><strong>WAKTU PENYELESAIAN PEKERJAAN</strong></td><td>: <?= esc(tgl($s['tgl_selesai'] ?? null)) ?></td></tr>
</table>
<p style="margin-bottom:4px"><strong>RINCIAN PEKERJAAN</strong></p>
<table class="baris">
  <tr><th>No</th><th>URAIAN BARANG/JASA</th><th class="angka">JUMLAH (QTY)</th><th>SPESIFIKASI/SATUAN UKURAN</th><th class="angka">HARGA SATUAN</th><th class="angka">TOTAL HARGA</th></tr>
  <?php $no = 1; foreach ($detail as $d): ?>
  <tr><td><?= $no++ ?></td><td><?= esc($d['nama']) ?></td><td class="angka"><?= number_format((float) $d['qty'], 2, ',', '.') ?></td><td><?= esc($d['satuan'] ?? '') ?></td><td class="angka"><?= rp($d['harga']) ?></td><td class="angka"><?= rp($d['total']) ?></td></tr>
  <?php endforeach; ?>
  <tr><td colspan="5" style="text-align:right">PPN</td><td class="angka"><?= rp($ppnTotal ?? 0) ?></td></tr>
  <tr><td colspan="5" style="text-align:right">Biaya Pengiriman</td><td class="angka"><?= rp(0) ?></td></tr>
  <tr><td colspan="5" style="text-align:right">Asuransi</td><td class="angka"><?= rp(0) ?></td></tr>
  <tr><th colspan="5" style="text-align:right">Total Pembayaran</th><th class="angka"><?= rp($total) ?></th></tr>
</table>
<p>Terbilang : <em><?= esc(trim($terbilang)) ?> Rupiah</em></p>
<p><strong>INSTRUKSI KE PENYEDIA :</strong><br>Penagihan hanya dapat dilakukan setelah penyelesaian pekerjaan yang diperintahkan dalam SPK ini dan dibuktikan dengan Surat Hasil Pemeriksaan dan Berita Acara Serah Terima</p>
<div class="ttd">
  <div class="kol tengah">Penyedia<br><?= esc($s['penyedia'] ?? '') ?><div class="ruang"></div><strong><?= esc($s['ttd_penyedia'] ?? '') ?></strong></div>
  <div class="kol tengah"><?= $tempat !== '' ? esc($tempat) . ', ' : '' ?><?= esc(tgl($s['tanggal'] ?? null)) ?><br>Pelaksana<div class="ruang"></div><strong><?= esc($idn['pelaksana_nama'] ?? '') ?></strong></div>
</div>
<div class="ttd"><div class="kol tengah" style="margin:0 auto">Mengetahui,<br>Kepala Sekolah<div class="ruang"></div><strong><?= esc($idn['kepsek_nama'] ?? '') ?></strong><br>NIP. <?= esc($idn['kepsek_nip'] ?? '') ?></div></div>
<?php endif; ?>
</body></html>
