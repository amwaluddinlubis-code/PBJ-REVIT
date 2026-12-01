<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Surat Pemeriksaan <?= esc($nomor) ?></title></head><body>
<?= view('cetak/_gaya') ?>
<?= view('cetak/_kop', ['idn' => $idn]) ?>
<?php /* Cetakan BAP mengikuti struktur format resmi 2.6 Surat Pemeriksaan persis (keputusan Wilda 1 Des 2026): judul + nomor, pembuka "Pada hari ini …, sesuai dengan:", rujukan No Surat Pemesanan/Tanggal/Nama Pekerjaan/Tahun, identitas pemeriksa, tabel No | Nama Barang/Jasa | Jumlah | Spesifikasi | Kondisi (tanpa kolom Satuan/Keterangan), penutup resmi, tanda tangan PIHAK KEDUA + PIHAK PERTAMA + PEMERIKSA BARANG + Mengetahui Kepala Sekolah. Pemeriksa Barang cukup SATU orang terpilih per BAP (`bap.pemeriksa_barang`, dipilih di formulir BAP; belum dipilih = pemeriksa pertama dari Pengaturan) — identitas dan tanda tangan menampilkan orang itu saja. Field tanpa sumber data (jabatan & no. telepon pemeriksa) tampil "—". */ ?>
<?php
$namaPemeriksa = trim((string) ($pemeriksa ?? '')) ?: trim((string) ($idn['pemeriksa1'] ?? ''));
$alamatSekolah = trim(implode(', ', array_filter(array_map(static fn ($k) => trim((string) ($idn[$k] ?? '')), ['alamat', 'desa', 'kecamatan', 'kabupaten']))));
$namaPekerjaan = trim((string) ($s['paket'] ?? '')) ?: trim((string) ($idn['paket_pekerjaan'] ?? ''));
$tahun = trim((string) ($idn['tahun_anggaran'] ?? '')) ?: (! empty($s['tanggal']) ? date('Y', strtotime((string) $s['tanggal'])) : '');
?>
<h1>Surat Pemeriksaan</h1>
<div class="nomor">No. <?= esc($nomor) ?></div>
<p>Pada hari ini <?= esc($hariTanggalResmi ?? $hariTanggal) ?>, sesuai dengan :</p>
<table class="identitas">
  <tr><td style="width:200px">No Surat Pemesanan</td><td>: <?= esc($nomorSpk) ?></td></tr>
  <tr><td>Tanggal</td><td>: <?= esc(tgl($s['tanggal'] ?? null)) ?></td></tr>
  <tr><td>Nama Pekerjaan</td><td>: <?= esc($namaPekerjaan !== '' ? $namaPekerjaan : '—') ?></td></tr>
  <tr><td>Tahun</td><td>: <?= esc($tahun !== '' ? $tahun : '—') ?></td></tr>
</table>
<p>Yang bertandatangan dibawah ini :</p>
<table class="identitas">
  <tr><td style="width:200px">Nama</td><td>: <?= esc($namaPemeriksa !== '' ? $namaPemeriksa : '—') ?></td></tr>
  <tr><td>Jabatan</td><td>: —</td></tr>
  <tr><td>Nama Satuan Pendidikan</td><td>: <?= esc($idn['nama_sekolah'] ?? '') ?></td></tr>
  <tr><td>Alamat Satuan Pendidikan</td><td>: <?= esc($alamatSekolah !== '' ? $alamatSekolah : '—') ?></td></tr>
  <tr><td>No. Telepon</td><td>: —</td></tr>
</table>
<p>Telah melakukan pemeriksaan hasil pekerjaan terhadap hasil pekerjaan sesuai surat pemesanan dimaksud dengan rincian berikut :</p>
<table class="baris">
  <thead>
  <tr><th>No</th><th>Nama Barang/Jasa</th><th class="angka">Jumlah</th><th>Spesifikasi</th><th>Kondisi</th></tr>
  </thead>
  <tbody>
  <?php $no = 1; foreach ($items as $it): ?>
  <tr><td><?= $no++ ?></td><td><?= esc($it['nama']) ?></td><td class="angka"><?= number_format((float) $it['qty'], 2, ',', '.') ?></td><td><?= esc($it['spesifikasi'] ?? 'Sesuai') ?></td><td><?= esc($it['kondisi']) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<p>Demikian Surat Pemeriksaan Hasil Pekerjaan ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana seharusnya.</p>
<div class="ttd">
  <div class="kol tengah">PIHAK KEDUA<br>Kepala Pelaksana<div class="ruang"></div><strong><?= esc($idn['pelaksana_nama'] ?? '') ?></strong></div>
  <div class="kol tengah">PIHAK PERTAMA<br><?= esc($s['penyedia'] ?? '') ?><div class="ruang"></div><strong><?= esc($s['ttd_penyedia'] ?? '') ?></strong></div>
</div>
<div style="margin-top:34px">PEMERIKSA BARANG
  <div style="margin-top:30px"><?= esc($namaPemeriksa !== '' ? $namaPemeriksa : '—') ?><br><span style="border-top:1px dotted #000; display:inline-block; width:260px; margin-top:44px">&nbsp;</span></div>
</div>
<div class="ttd"><div class="kol tengah" style="margin:0 auto">Mengetahui,<br>Kepala Sekolah<div class="ruang"></div><strong><?= esc($idn['kepsek_nama'] ?? '') ?></strong><br>NIP. <?= esc($idn['kepsek_nip'] ?? '') ?></div></div>
</body></html>
