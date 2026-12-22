<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Buku Material</title>
<style>
  @page { @bottom-center { content: "Buku Material — halaman " counter(page) " dari " counter(pages); font-size: 9pt; color: #555; } }
  .subjudul { text-align: center; margin: 2px 0 14px; font-size: 11pt; }
  h2.bagian { font-size: 12pt; margin: 18px 0 4px; text-transform: uppercase; }
  .kepala-grup { font-weight: bold; background: #e4e4e4; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
  tr.subtotal td { font-weight: bold; background: #f3f4f6; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
  .habis { font-weight: bold; }
  .catatan { font-size: 10pt; text-align: left; }
  .ttd-buku { display: flex; justify-content: space-between; gap: 30px; margin-top: 8px; }
  .ttd-buku .kol { flex: 1; text-align: center; display: flex; flex-direction: column; }
  .ttd-buku .peran { min-height: 2.3em; }
  .ttd-buku .ruang { height: 70px; }
  .tempat-tanggal { text-align: right; margin-top: 26px; }
  /* Lebar kolom tetap (A4 potret, isi ±178mm): No sempit, Tanggal/Dokumen
     pas satu baris, Masuk/Keluar/Sisa sama lebar untuk angka terbesar,
     Keterangan paling lebar dan membungkus. */
  table.tabel-mutasi, table.tabel-ringkasan-saldo { table-layout: fixed; }
  table.tabel-mutasi td, table.tabel-ringkasan-saldo td { overflow-wrap: break-word; }
  table.tabel-mutasi td.tanggal, table.tabel-mutasi td.dokumen,
  table.tabel-mutasi td.angka, table.tabel-ringkasan-saldo td.angka { white-space: nowrap; }
  @media print { .grup-bahan { break-inside: auto; } .kepala-grup { break-after: avoid; } }
</style></head><body>
<?= view('cetak/_gaya') ?>
<?= view('cetak/_kop', ['idn' => $idn]) ?>
<?php $fmt = static fn ($n) => des2((float) $n); ?>
<h1>Buku Material</h1>
<div class="subjudul">
  <?= esc($idn['nama_sekolah'] ?? '') ?><br>
  <?php if (! empty($periode_awal)): ?>
  Periode transaksi: <?= esc(tglPanjang($periode_awal)) ?> – <?= esc(tglPanjang($periode_akhir)) ?> ·
  <?php endif; ?>
  Dicetak: <?= esc(tglPanjang($tanggal_cetak ?? date('Y-m-d'))) ?>
</div>

<?php if (! $perBahan): ?>
<p>Belum ada catatan — catatan masuk muncul otomatis sesudah ada BAST, catatan keluar dicatat di halaman Buku Material.</p>
<?php else: ?>

<h2 class="bagian">Ringkasan Saldo Akhir per Bahan</h2>
<table class="baris tabel-ringkasan-saldo">
  <colgroup><col style="width:5%"><col style="width:10%"><col style="width:22%"><col style="width:10%"><col style="width:13%"><col style="width:13%"><col style="width:13%"><col style="width:14%"></colgroup>
  <thead><tr>
    <th>No</th><th>Kode</th><th>Bahan</th><th>Satuan</th>
    <th class="angka">Total Masuk</th><th class="angka">Total Keluar</th><th class="angka">Sisa Akhir</th><th>Keterangan</th>
  </tr></thead>
  <tbody>
  <?php foreach ($perBahan as $i => $grup): ?>
  <tr>
    <td class="tengah"><?= $i + 1 ?></td>
    <td><?= esc($grup['bahan']['kode']) ?></td>
    <td><?= esc($grup['bahan']['nama']) ?></td>
    <td class="tengah"><?= esc($grup['bahan']['satuan'] ?? '') ?></td>
    <td class="angka"><?= $fmt($grup['total_masuk']) ?></td>
    <td class="angka"><?= $fmt($grup['total_keluar']) ?></td>
    <td class="angka"><?= $fmt($grup['sisa_akhir']) ?></td>
    <td><?= abs((float) $grup['sisa_akhir']) < 0.005 ? '<span class="habis">Habis</span>' : ((float) $grup['sisa_akhir'] < 0 ? '<span class="habis">Minus — keluar melebihi masuk</span>' : 'Masih ada stok') ?></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<h2 class="bagian">Rincian Mutasi per Bahan</h2>
<?php foreach ($perBahan as $grup): ?>
<div class="grup-bahan">
<table class="baris tabel-mutasi">
  <colgroup><col style="width:5%"><col style="width:12%"><col style="width:13%"><col style="width:13%"><col style="width:13%"><col style="width:13%"><col style="width:31%"></colgroup>
  <thead>
  <tr><th colspan="7" class="kepala-grup" style="text-align:left"><?= esc($grup['bahan']['kode']) ?> — <?= esc($grup['bahan']['nama']) ?> (satuan: <?= esc($grup['bahan']['satuan'] ?? '') ?>)</th></tr>
  <tr>
    <th>No</th><th>Tanggal</th><th>Dokumen</th>
    <th class="angka">Masuk</th><th class="angka">Keluar</th><th class="angka">Sisa</th><th>Keterangan</th>
  </tr>
  </thead>
  <tbody>
  <?php $no = 1; foreach ($grup['baris'] as $r): ?>
  <?php
    $masuk = (float) $r['masuk'] > 0;
    if ($masuk) {
        $dokumen = 'BAST ' . ($r['bast_urut'] ?? '');
        $ket = 'SPK No. ' . fmtSpk($r['spk_nomor'] ?? null)
            . (! empty($r['penyedia']) ? ' — ' . $r['penyedia'] : '');
    } else {
        $dokumen = ! empty($r['no_bpb']) ? 'BPB ' . $r['no_bpb'] : 'BPB —';
        $ket = trim((string) ($r['keterangan'] ?? ''));
        if (! empty($r['gedung_nama'])) {
            $ket = ($ket !== '' ? $ket . ' — ' : '') . 'untuk ' . $r['gedung_nama'];
        }
        if ($ket === '') {
            $ket = '—';
        }
    }
  ?>
  <tr>
    <td class="tengah"><?= $no++ ?></td>
    <td class="tanggal"><?= esc(tgl($r['tanggal'] ?? null)) ?></td>
    <td class="dokumen"><?= esc($dokumen) ?></td>
    <td class="angka"><?= $masuk ? $fmt($r['masuk']) : '—' ?></td>
    <td class="angka"><?= (float) $r['keluar'] > 0 ? $fmt($r['keluar']) : '—' ?></td>
    <td class="angka"><?= $fmt($r['sisa']) ?></td>
    <td><?= esc($ket) ?></td>
  </tr>
  <?php endforeach; ?>
  <tr class="subtotal">
    <td colspan="3">Total <?= esc($grup['bahan']['nama']) ?></td>
    <td class="angka"><?= $fmt($grup['total_masuk']) ?></td>
    <td class="angka"><?= $fmt($grup['total_keluar']) ?></td>
    <td class="angka"><?= $fmt($grup['sisa_akhir']) ?></td>
    <td>Sisa akhir<?= abs((float) $grup['sisa_akhir']) < 0.005 ? ' (habis)' : ((float) $grup['sisa_akhir'] < 0 ? ' (minus)' : '') ?></td>
  </tr>
  </tbody>
</table>
</div>
<?php endforeach; ?>
<?php endif; ?>

<p class="catatan">Catatan:<br>
BAST = Berita Acara Serah Terima (bukti bahan diterima dari penyedia); BPB = Bukti Pengeluaran Barang (bukti bahan keluar dari gudang); SPK = Surat Perintah Kerja pemesanan bahan. Kolom Sisa adalah stok berjalan sesudah transaksi pada baris itu; satuan bahan tertulis sekali pada kepala kelompoknya.</p>
<div class="tempat-tanggal"><?= esc($idn['kota'] ?? $idn['kabupaten'] ?? '') ?><?= ! empty($idn['kota'] ?? $idn['kabupaten'] ?? '') ? ', ' : '' ?><?= esc(tglPanjang($tanggal_cetak ?? date('Y-m-d'))) ?></div>
<div class="ttd-buku">
  <div class="kol"><div class="peran">Mengetahui,<br>Ketua P2SP</div><div class="ruang"></div><strong><?= esc($idn['ketua_nama'] ?? '') ?></strong></div>
  <div class="kol"><div class="peran">Kepala Pelaksana</div><div class="ruang"></div><strong><?= esc($idn['pelaksana_nama'] ?? '') ?></strong></div>
  <div class="kol"><div class="peran">Sekretaris/Logistik</div><div class="ruang"></div><strong><?= esc($idn['sekretaris_nama'] ?? '') ?></strong></div>
</div>
</body></html>
