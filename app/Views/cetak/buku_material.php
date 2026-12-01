<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Buku Material</title></head><body>
<?= view('cetak/_gaya') ?>
<?= view('cetak/_kop', ['idn' => $idn]) ?>
<h1>Buku Material</h1>
<table class="baris">
  <thead>
  <tr>
    <th rowspan="2">No</th><th rowspan="2">Tanggal</th><th rowspan="2">No Urut BPB *)</th>
    <th colspan="6" style="text-align:center">Material</th><th rowspan="2">Keterangan</th>
  </tr>
  <tr>
    <th class="angka">Masuk</th><th>Sat</th><th class="angka">Keluar</th><th>Sat</th><th class="angka">Sisa</th><th>Sat</th>
  </tr>
  </thead>
  <tbody>
  <?php $fmt = static fn ($n) => number_format((float) $n, 2, ',', '.'); ?>
  <?php if (! $perBahan): ?>
  <tr><td colspan="10">Belum ada catatan — catatan masuk muncul otomatis sesudah ada BAST, catatan keluar dicatat di halaman Buku Material.</td></tr>
  <?php endif; ?>
  <?php foreach ($perBahan as $grup): ?>
  <tr><td colspan="10" style="font-weight:bold;background:#f3f4f6"><?= esc($grup['bahan']['kode']) ?> — <?= esc($grup['bahan']['nama']) ?> (<?= esc($grup['bahan']['satuan'] ?? '') ?>)</td></tr>
  <?php $no = 1; foreach ($grup['baris'] as $r): ?>
  <tr>
    <td><?= $no++ ?></td>
    <td><?= esc(tgl($r['tanggal'] ?? null)) ?></td>
    <td><?= esc($r['no_bpb'] ?? '') ?></td>
    <td class="angka"><?= (float) $r['masuk'] > 0 ? $fmt($r['masuk']) : '' ?></td><td><?= esc($r['satuan'] ?? '') ?></td>
    <td class="angka"><?= (float) $r['keluar'] > 0 ? $fmt($r['keluar']) : '' ?></td><td><?= esc($r['satuan'] ?? '') ?></td>
    <td class="angka"><?= $fmt($r['sisa']) ?></td><td><?= esc($r['satuan'] ?? '') ?></td>
    <td><?= esc($r['keterangan'] ?? '') ?><?= ! empty($r['gedung_nama']) ? ' — untuk ' . esc($r['gedung_nama']) : '' ?></td>
  </tr>
  <?php endforeach; ?>
  <?php endforeach; ?>
  </tbody>
</table>
<p style="text-align:left">Catatan :<br>*) BPB : Buku Penerimaan Barang</p>
<div class="ttd">
  <div class="kol tengah">Mengetahui,<br>Ketua P2SP<div class="ruang"></div><strong><?= esc($idn['ketua_nama'] ?? '') ?></strong></div>
  <div class="kol tengah">Kepala Pelaksana<div class="ruang"></div><strong><?= esc($idn['pelaksana_nama'] ?? '') ?></strong></div>
  <div class="kol tengah">Sekretaris/Logistik<div class="ruang"></div><strong><?= esc($idn['sekretaris_nama'] ?? '') ?></strong></div>
</div>
</body></html>
