<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>SPK <?= esc($nomor) ?></title></head><body>
<?= view('cetak/_gaya') ?>
<?= view('cetak/_kop', ['idn' => $idn]) ?>
<?php /* Dua jenis halaman cetak untuk SPK yang sama (keputusan Wilda 30 Nov 2026): 'penyedia' = bersih untuk penyedia (baris bahan tergabung saja, tanpa informasi pekerja/tenaga dan tanpa peruntukan gedung); 'pengingat' = internal lengkap (baris bahan + peruntukan per pekerjaan/gedung + kebutuhan tenaga kerja). Sejak 1 Des 2026 varian Penyedia mengikuti struktur format resmi 2.5 Surat Perintah Kerja (kepala isian + RINCIAN PEKERJAAN + PPN/Pengiriman/Asuransi/Total Pembayaran + INSTRUKSI KE PENYEDIA + tanda tangan Penyedia/Pelaksana + Mengetahui Kepala Sekolah), dan tata letaknya disamakan persis contoh resmi yang diunggah Wilda (1 Des 2026): satu tabel berbingkai menyatu + tanda tangan tiga kolom (Mengetahui kiri, Dibuat Oleh Pelaksana tengah, Penyedia kanan); varian Pengingat tidak berubah. */ ?>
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
  <thead>
  <tr><th>No</th><th>Nama Bahan</th><th class="angka">Qty</th><th>Satuan</th><th class="angka">Harga Satuan</th><th class="angka">Jumlah</th></tr>
  </thead>
  <tbody>
  <?php $no = 1; $multiGedung = $pengingat && count(array_unique(array_filter(array_map(static fn ($x) => $x['gedung_rincian'] ?? null, $detail)))) > 1; $gedungLalu = null; foreach ($detail as $d): ?>
  <?php if ($multiGedung && ($d['gedung_rincian'] ?? null) !== $gedungLalu): $gedungLalu = $d['gedung_rincian'] ?? null; ?>
  <tr><th colspan="6" style="text-align:left">Untuk Gedung: <?= esc($gedungLalu ?? '—') ?></th></tr>
  <?php endif; ?>
  <tr><td><?= $no++ ?></td><td><?= esc($d['nama']) ?></td><td class="angka"><?= number_format((float) $d['qty'], 2, ',', '.') ?></td><td><?= esc($d['satuan'] ?? '') ?></td><td class="angka"><?= rp($d['harga']) ?></td><td class="angka"><?= rp($d['total']) ?></td></tr>
  <?php endforeach; ?>
  <tr><th colspan="5" style="text-align:right">Nilai Kontrak</th><th class="angka"><?= rp($total) ?></th></tr>
  </tbody>
</table>
<?php if ($pengingat && ! empty($peruntukan)): ?>
<p style="margin-bottom:4px">Peruntukan bahan per pekerjaan/gedung:</p>
<table class="baris">
  <thead>
  <tr><th style="width:40px">No</th><th>Nama Bahan</th><th>Pekerjaan</th><th>Gedung</th><th class="angka">Qty Peruntukan</th><th>Satuan</th></tr>
  </thead>
  <tbody>
  <?php $noP = 1; foreach ($detail as $d): foreach ($peruntukan[(int) ($d['detail_id'] ?? 0)] ?? [] as $pu): ?>
  <tr><td><?= $noP++ ?></td><td><?= esc($d['nama']) ?></td><td><?= esc($pu['pekerjaan'] ?? '— (gedung saja)') ?></td><td><?= esc($pu['gedung'] ?? '—') ?></td><td class="angka"><?= number_format((float) $pu['qty'], 3, ',', '.') ?></td><td><?= esc($d['satuan'] ?? '') ?></td></tr>
  <?php endforeach; endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<?php if ($pengingat && ! empty($tenaga)): ?>
<p style="margin-bottom:4px">Perkiraan kebutuhan tenaga kerja untuk paket ini:</p>
<table class="baris">
  <thead>
  <tr><th style="width:40px">No</th><th>Jenis Tenaga</th><th>Keahlian</th><th class="angka">Kebutuhan (OH)</th><th class="angka">Perkiraan Orang</th></tr>
  </thead>
  <tbody>
  <?php $noT = 1; $totOhT = 0; $totOrangT = 0; foreach ($tenaga as $t): $totOhT += (float) $t['oh']; $totOrangT += (int) ($t['jumlah_orang'] ?? 0); ?>
  <tr><td><?= $noT++ ?></td><td><?= esc($t['jenis']) ?></td><td><?= esc($t['keahlian'] ?? '—') ?></td><td class="angka"><?= number_format((float) $t['oh'], 2, ',', '.') ?></td><td class="angka"><?= $t['jumlah_orang'] === null ? '—' : (int) $t['jumlah_orang'] ?></td></tr>
  <?php endforeach; ?>
  <tr><th colspan="3" style="text-align:right">Total</th><th class="angka"><?= number_format($totOhT, 2, ',', '.') ?></th><th class="angka"><?= $totOrangT ?></th></tr>
  </tbody>
</table>
<?php endif; ?>
<p>Nilai kontrak sebesar <strong><?= rp($total) ?></strong> (terbilang: <em><?= esc(trim($terbilang)) ?> Rupiah</em>). Jangka waktu pelaksanaan: <?= esc(tgl($s['tgl_mulai'] ?? null)) ?> s.d. <?= esc(tgl($s['tgl_selesai'] ?? null)) ?>. Pembayaran dilakukan setelah barang diterima dan dituangkan dalam Berita Acara Serah Terima.</p>
<div class="ttd">
  <div class="kol tengah">PIHAK KEDUA<br><?= esc($s['penyedia'] ?? '') ?><div class="ruang"></div><strong><?= esc($s['ttd_penyedia'] ?? '') ?></strong></div>
  <div class="kol tengah">PIHAK KESATU<br>Ketua Panitia P2SP<div class="ruang"></div><strong><?= esc($idn['ketua_nama'] ?? '') ?></strong></div>
</div>
<div class="ttd"><div class="kol tengah" style="margin:0 auto">Mengetahui,<br>Kepala Sekolah<div class="ruang"></div><strong><?= esc($idn['kepsek_nama'] ?? '') ?></strong><br>NIP. <?= esc($idn['kepsek_nip'] ?? '') ?></div></div>
<?php else: ?>
<?php /* Cetak untuk Penyedia — satu tabel berbingkai menyatu persis contoh resmi yang diunggah Wilda (1 Des 2026), mengikuti struktur format resmi 2.5 Surat Perintah Kerja; tanda tangan tiga kolom di luar tabel (Mengetahui Kepala Sekolah kiri, Dibuat Oleh Pelaksana tengah, Penyedia kanan). Harga rincian sudah termasuk PPN (konvensi aplikasi, sama dengan invoice): baris PPN menampilkan PPN yang terkandung di harga baris bertanda pajak, Biaya Pengiriman/Asuransi Rp 0 (tidak ada datanya), Total Pembayaran = jumlah TOTAL HARGA = nilai SPK seperti sebelumnya. */ ?>
<?php $kecamatan = trim((string) ($idn['kecamatan'] ?? '')); $tempat = $kecamatan !== '' ? 'Kec. ' . $kecamatan : trim((string) ($idn['kabupaten'] ?? '')); ?>
<table class="baris spk-resmi">
  <tr>
    <td class="judul-spk" rowspan="3" colspan="3">SURAT PERINTAH KERJA (SPK)</td>
    <td colspan="3"><span class="label-isi">Nama Satuan Pendidikan</span>: <?= esc($idn['nama_sekolah'] ?? '') ?></td>
  </tr>
  <tr><td colspan="3"><span class="label-isi">No SPK</span>: <?= esc($nomor) ?></td></tr>
  <tr><td colspan="3"><span class="label-isi">Tanggal SPK</span>: <?= esc(tgl($s['tanggal'] ?? null)) ?></td></tr>
  <tr>
    <td rowspan="2" colspan="3"><?= esc($s['paket'] ?? '') ?></td>
    <td colspan="3"><span class="label-isi">Tanggal Negosiasi</span>: <?= esc($tanggalNegosiasi ?? '—') ?></td>
  </tr>
  <tr><td colspan="3">SPK ini mulai berlaku efektif terhitung sejak tanggal ditetapkan dan penyelesaian keseluruhan pekerjaan sebagaimana dimaksud dalam SPK ini.</td></tr>
  <tr>
    <td colspan="3"><strong>WAKTU PELAKSANAAN PEKERJAAN</strong><br><strong>WAKTU PENYELESAIAN PEKERJAAN</strong></td>
    <td colspan="3">: <?= esc(tgl($s['tgl_mulai'] ?? null)) ?><br>: <?= esc(tgl($s['tgl_selesai'] ?? null)) ?></td>
  </tr>
  <tr><td class="judul-rincian" colspan="6">RINCIAN PEKERJAAN</td></tr>
  <tr><th style="width:4%">No</th><th style="width:27%">Uraian Barang/jasa</th><th class="angka" style="width:11%">Jumlah (qty)</th><th style="width:17%">Spesifikasi / Satuan Ukuran</th><th class="angka" style="width:16%">Harga Satuan</th><th class="angka" style="width:25%">Total Harga</th></tr>
  <?php $no = 1; foreach ($detail as $d): ?>
  <tr><td><?= $no++ ?></td><td><?= esc($d['nama']) ?></td><td class="angka"><?= number_format((float) $d['qty'], 2, ',', '.') ?></td><td><?= esc($d['satuan'] ?? '') ?></td><td class="angka"><?= rp($d['harga']) ?></td><td class="angka"><?= rp($d['total']) ?></td></tr>
  <?php endforeach; ?>
  <tr><td rowspan="4" colspan="3"></td><td colspan="2">PPN</td><td class="angka"><?= rp($ppnTotal ?? 0) ?></td></tr>
  <tr><td colspan="2">Biaya Pengiriman</td><td class="angka"><?= rp(0) ?></td></tr>
  <tr><td colspan="2">Asuransi</td><td class="angka"><?= rp(0) ?></td></tr>
  <tr><th colspan="2" style="text-align:left">Total Pembayaran</th><th class="angka"><?= rp($total) ?></th></tr>
  <tr><td colspan="6">Terbilang : <em><?= esc(trim($terbilang)) ?> Rupiah</em></td></tr>
  <tr><td colspan="6"><strong>INSTRUKSI KE PENYEDIA :</strong><br><em>Penagihan hanya dapat dilakukan setelah penyelesaian pekerjaan yang diperintahkan dalam SPK ini dan dibuktikan dengan Surat Hasil Pemeriksaan dan Berita Acara Serah Terima</em></td></tr>
</table>
<div class="ttd">
  <div class="kol3"><?= $tempat !== '' ? esc($tempat) . ', ' : '' ?><?= esc(tglPanjang($s['tanggal'] ?? null)) ?><br>Mengetahui<br>Kepala Sekolah<div class="ruang"></div><strong><?= esc($idn['kepsek_nama'] ?? '') ?></strong><br>NIP. <?= esc($idn['kepsek_nip'] ?? '') ?></div>
  <div class="kol3"><br>Dibuat Oleh<br>Pelaksana<div class="ruang"></div><strong><?= esc($idn['pelaksana_nama'] ?? '') ?></strong></div>
  <div class="kol3"><br>Penyedia<br><?= esc($s['penyedia'] ?? '') ?><div class="ruang"></div><strong><?= esc($s['ttd_penyedia'] ?? '') ?></strong></div>
</div>
<?php endif; ?>
</body></html>
