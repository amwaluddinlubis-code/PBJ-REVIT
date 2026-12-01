<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>BAST <?= esc($nomor) ?></title></head><body>
<?= view('cetak/_gaya') ?>
<?= view('cetak/_kop', ['idn' => $idn]) ?>
<?php /* Cetakan BAST mengikuti struktur format resmi 2.7 Berita Acara Serah Terima persis (keputusan Wilda 1 Des 2026): judul + nomor, pembuka "Pada hari ini …, sesuai dengan:", rujukan No Surat Pemesanan/Tanggal/Nama Pekerjaan/Tahun, identitas PIHAK PERTAMA (penyedia, menyerahkan) dan PIHAK KEDUA (satuan pendidikan, menerima), tabel No | Nama Barang/Jasa | Jumlah diserahkan | Jumlah diterima | Kondisi (tanpa kolom Satuan), kalimat pencatatan buku penerimaan, penutup resmi, tanda tangan PIHAK KEDUA + PIHAK PERTAMA + PEMERIKSA BARANG + Mengetahui Kepala Sekolah (tanpa blok Mengetahui Ketua Panitia P2SP). Pemeriksa Barang cukup SATU orang mengikuti pilihan pada BAP tertautnya (`bap.pemeriksa_barang`; belum dipilih/BAP tidak tertaut = pemeriksa pertama dari Pengaturan). Field tanpa sumber data (jabatan & no. telepon penyedia, no. telepon satuan pendidikan) tampil "—". */ ?>
<?php
$namaPemeriksa = trim((string) ($pemeriksa ?? '')) ?: trim((string) ($idn['pemeriksa1'] ?? ''));
$alamatSekolah = trim(implode(', ', array_filter(array_map(static fn ($k) => trim((string) ($idn[$k] ?? '')), ['alamat', 'desa', 'kecamatan', 'kabupaten']))));
$namaPekerjaan = trim((string) ($s['paket'] ?? '')) ?: trim((string) ($idn['paket_pekerjaan'] ?? ''));
$tahun = trim((string) ($idn['tahun_anggaran'] ?? '')) ?: (! empty($s['tanggal']) ? date('Y', strtotime((string) $s['tanggal'])) : '');
?>
<h1>Berita Acara Serah Terima</h1>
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
  <tr><td style="width:200px">Nama</td><td>: <?= esc($s['ttd_penyedia'] ?? '') !== '' ? esc($s['ttd_penyedia']) : '—' ?></td></tr>
  <tr><td>Jabatan</td><td>: —</td></tr>
  <tr><td>Nama Penyedia</td><td>: <?= esc($s['penyedia'] ?? '') !== '' ? esc($s['penyedia']) : '—' ?></td></tr>
  <tr><td>Alamat Penyedia</td><td>: <?= esc($s['penyedia_alamat'] ?? '') !== '' ? esc($s['penyedia_alamat']) : '—' ?></td></tr>
  <tr><td>No. Telepon</td><td>: —</td></tr>
</table>
<p>Sebagai pihak yang menyerahkan, selanjutnya disebut <strong>PIHAK PERTAMA</strong></p>
<table class="identitas">
  <tr><td style="width:200px">Nama</td><td>: <?= esc($idn['pelaksana_nama'] ?? '') !== '' ? esc($idn['pelaksana_nama']) : '—' ?></td></tr>
  <tr><td>Jabatan</td><td>: Kepala Pelaksana</td></tr>
  <tr><td>Nama Satuan Pendidikan</td><td>: <?= esc($idn['nama_sekolah'] ?? '') ?></td></tr>
  <tr><td>Alamat Satuan Pendidikan</td><td>: <?= esc($alamatSekolah !== '' ? $alamatSekolah : '—') ?></td></tr>
  <tr><td>No. Telepon</td><td>: —</td></tr>
</table>
<p>Sebagai pihak yang menerima, selanjutnya disebut <strong>PIHAK KEDUA</strong></p>
<p>PIHAK PERTAMA menyerahkan hasil pekerjaan<?= $namaPekerjaan !== '' ? ' ' . esc($namaPekerjaan) : '' ?> kepada PIHAK KEDUA, dan PIHAK KEDUA telah menerima hasil pekerjaan tersebut dalam jumlah yang lengkap dan kondisi yang baik sesuai dengan rincian berikut :</p>
<table class="baris">
  <thead>
  <tr><th>No</th><th>Nama Barang/Jasa</th><th class="angka">Jumlah diserahkan</th><th class="angka">Jumlah diterima</th><th>Kondisi</th></tr>
  </thead>
  <tbody>
  <?php $no = 1; foreach ($items as $it): ?>
  <tr><td><?= $no++ ?></td><td><?= esc($it['nama']) ?></td><td class="angka"><?= number_format((float) $it['qty'], 2, ',', '.') ?></td><td class="angka"><?= number_format((float) ($it['diterima'] ?? $it['qty']), 2, ',', '.') ?></td><td><?= esc($it['kondisi'] ?? 'Baik') ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<p>Berita Acara Serah Terima ini berfungsi sebagai bukti serah terima hasil pekerjaan kepada PIHAK KEDUA, untuk selanjutnya dicatat pada buku penerimaan barang Satuan Pendidikan.</p>
<p>Demikian Berita Acara Serah Terima ini dibuat dengan sebenarnya untuk digunakan sebagaimana seharusnya.</p>
<div class="ttd">
  <div class="kol tengah">PIHAK KEDUA<br>Kepala Pelaksana<div class="ruang"></div><strong><?= esc($idn['pelaksana_nama'] ?? '') ?></strong></div>
  <div class="kol tengah">PIHAK PERTAMA<br><?= esc($s['penyedia'] ?? '') ?><div class="ruang"></div><strong><?= esc($s['ttd_penyedia'] ?? '') ?></strong></div>
</div>
<div style="margin-top:34px">PEMERIKSA BARANG
  <div style="margin-top:30px"><?= esc($namaPemeriksa !== '' ? $namaPemeriksa : '—') ?><br><span style="border-top:1px dotted #000; display:inline-block; width:260px; margin-top:44px">&nbsp;</span></div>
</div>
<div class="ttd"><div class="kol tengah" style="margin:0 auto">Mengetahui,<br>Kepala Sekolah<div class="ruang"></div><strong><?= esc($idn['kepsek_nama'] ?? '') ?></strong><br>NIP. <?= esc($idn['kepsek_nip'] ?? '') ?></div></div>
</body></html>
