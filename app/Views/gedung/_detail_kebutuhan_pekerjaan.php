<?php
/* Isi modal Detail Kebutuhan satu pekerjaan BOQ (tombol mata, 22 Des
   2026): fragmen HTML dari Gedung::detailKebutuhanSemua() /
   detailKebutuhan(), dimuat AJAX ke _modal_detail_pekerjaan.php.
   Hanya-baca: kepala gedung/bab/pekerjaan/kode analisa/volume
   berjalan, tab Bahan | Tenaga Kerja (| Alat bila ada komponennya),
   kebutuhan total = volume berjalan x koefisien AHSP, total bahan /
   upah / analisa, dan kecocokan total analisa per satuan dengan harga
   berjalan (selisih dinyatakan). Tab ditangani form-modal.js
   ([data-tab-tombol]); tabel memakai tabel-kebutuhan agar terbaca
   tema gelap. */
$p = $d['pekerjaan'];
$tabDetail = [
    'bahan' => ['judul' => 'Bahan', 'baris' => $d['bahan'], 'total' => $d['total']['bahan'],
                'kosong' => 'Tidak ada komponen bahan pada analisa pekerjaan ini.'],
    'upah'  => ['judul' => 'Tenaga Kerja', 'baris' => $d['upah'], 'total' => $d['total']['upah'],
                'kosong' => 'Tidak ada komponen tenaga kerja pada analisa pekerjaan ini.'],
];
if ($d['alat'] !== []) {
    $tabDetail['alat'] = ['judul' => 'Alat', 'baris' => $d['alat'], 'total' => $d['total']['alat'],
                          'kosong' => 'Tidak ada komponen alat pada analisa pekerjaan ini.'];
}
?>
<div class="detail-kepala-pekerjaan" style="margin-bottom:12px">
  <p style="margin:0 0 4px"><strong><?= esc($p['nama']) ?></strong></p>
  <p class="kecil-teks" style="margin:0">
    <?php if (! empty($d['gabungan'])): ?>
    Gabungan <?= count($d['kontribusi']) ?> gedung:
    <?php foreach ($d['kontribusi'] as $i => $kb): ?><?= $i > 0 ? ' · ' : '' ?><a href="<?= base_url('gedung/' . (int) $kb['gedung_id'] . '/boq') ?>"><?= esc($kb['nama_gedung']) ?></a> <?= vol($kb['vol_berjalan']) ?><?= trim($p['satuan']) !== '' ? ' ' . esc($p['satuan']) : '' ?><?php endforeach; ?>
    <?php else: ?>
    Gedung: <a href="<?= base_url('gedung/' . (int) $p['gedung_id'] . '/boq') ?>"><?= esc($p['nama_gedung']) ?></a>
    <?php endif; ?>
    <?php if (trim($p['bab']) !== ''): ?> · Bab: <?= esc(ltrim($p['bab'], '/ ')) ?><?php endif; ?>
    · Kode Analisa:
    <?php if ($p['analisa_id'] !== null): ?>
    <a href="<?= base_url('analisa/' . (int) $p['analisa_id']) ?>" title="Buka halaman analisa <?= esc($p['kode_analisa'], 'attr') ?>"><?= esc($p['kode_analisa'] !== '' ? $p['kode_analisa'] : '—') ?></a><?php if ($p['nama_analisa'] !== ''): ?> — <?= esc($p['nama_analisa']) ?><?php endif; ?>
    <?php else: ?>
    <?= esc($p['kode_analisa'] !== '' ? $p['kode_analisa'] : 'belum tertaut') ?>
    <?php endif; ?>
  </p>
  <p class="kecil-teks" style="margin:4px 0 0">
    Volume Berjalan: <strong><?= vol($p['vol_berjalan']) ?><?= trim($p['satuan']) !== '' ? ' ' . esc($p['satuan']) : '' ?></strong>
    · Harga Berjalan: <strong><?= isset($p['harga_min'], $p['harga_max']) && $p['harga_min'] !== $p['harga_max'] ? rp($p['harga_min']) . '–' . rp($p['harga_max']) . ' (beda per gedung)' : rp($p['harga_berjalan']) ?></strong>
    · Jumlah Berjalan: <strong><?= rp($p['jumlah_berjalan']) ?></strong>
  </p>
</div>

<?php if (! $d['ada_komponen']): ?>
<p class="kecil-teks" style="margin:0"><?= esc($d['catatan']) ?></p>
<?php else: ?>
<div class="tab-rincian" role="tablist" aria-label="Tab kebutuhan bahan dan tenaga kerja">
  <?php $pertama = true; foreach ($tabDetail as $kunci => $tab): ?>
  <button type="button" role="tab" data-tab-tombol="<?= $kunci ?>"
          aria-selected="<?= $pertama ? 'true' : 'false' ?>"
          class="tab-rincian-tombol<?= $pertama ? ' aktif' : '' ?>"><?= $tab['judul'] ?> (<?= count($tab['baris']) ?>)</button>
  <?php $pertama = false; endforeach; ?>
</div>
<?php $pertama = true; foreach ($tabDetail as $kunci => $tab): ?>
<div data-tab-panel="<?= $kunci ?>" role="tabpanel"<?= $pertama ? '' : ' hidden' ?>>
  <?php if ($tab['baris'] === []): ?>
  <p class="kecil-teks" style="margin:0 0 4px"><?= esc($tab['kosong']) ?></p>
  <?php else: ?>
  <div class="bungkus-tabel tab-rincian-gulir"><table class="satu-baris tabel-kebutuhan">
    <tr>
      <th>Nama</th><th class="angka">Koefisien AHSP</th><th class="angka">Kebutuhan Total</th>
      <th>Satuan</th><th class="angka">Harga Satuan (Rp)</th><th class="angka">Jumlah (Rp)</th>
    </tr>
    <?php foreach ($tab['baris'] as $k): ?>
    <tr>
      <td class="nama-bungkus"><?= esc($k['nama']) ?><?php if ($k['kode'] !== ''): ?> <span class="kecil-teks">(<?= esc($k['kode']) ?>)</span><?php endif; ?><?php if (! empty($k['master_terhapus'])): ?> <span class="lencana abu" title="Bahan/upah master komponen ini sudah dihapus; komponen tetap dihitung pada harga analisa">master terhapus</span><?php endif; ?></td>
      <td class="angka"><?= vol($k['koefisien'], 6) ?><?php if (! empty($k['koefisien_beda'])): ?> <span class="lencana kuning" title="Koefisien berbeda antar gedung; ditampilkan koefisien efektif gabungan">beda</span><?php endif; ?></td>
      <td class="angka"><?= des2($k['kebutuhan']) ?><?php if (($k['faktor'] ?? 1) != 1 && $k['satuan_master'] !== ''): ?> <span class="kecil-teks">&asymp; <?= des2($k['kebutuhan'] * (float) $k['faktor']) ?> <?= esc($k['satuan_master']) ?></span><?php endif; ?></td>
      <td><?= esc($k['satuan']) ?></td>
      <td class="angka"><?= rp($k['harga_satuan']) ?><?php if (! empty($k['harga_beda'])): ?> <span class="lencana kuning" title="Harga satuan berbeda antar gedung; ditampilkan rata-rata tertimbang">beda</span><?php endif; ?></td>
      <td class="angka"><?= rp($k['jumlah']) ?></td>
    </tr>
    <?php endforeach; ?>
    <tr class="total">
      <td colspan="5">Total <?= $tab['judul'] ?> (volume berjalan <?= vol($p['vol_berjalan']) ?><?= trim($p['satuan']) !== '' ? ' ' . esc($p['satuan']) : '' ?>)</td>
      <td class="angka"><?= rp($tab['total']) ?></td>
    </tr>
  </table></div>
  <?php endif; ?>
</div>
<?php $pertama = false; endforeach; ?>

<div class="bungkus-tabel" style="margin-top:12px"><table class="satu-baris tabel-kebutuhan">
  <tr><td>Total Bahan</td><td class="angka"><?= rp($d['total']['bahan']) ?></td></tr>
  <tr><td>Total Tenaga Kerja</td><td class="angka"><?= rp($d['total']['upah']) ?></td></tr>
  <?php if ($d['alat'] !== []): ?>
  <tr><td>Total Alat</td><td class="angka"><?= rp($d['total']['alat']) ?></td></tr>
  <?php endif; ?>
  <tr class="total"><td>Total Analisa (volume berjalan)</td><td class="angka"><?= rp($d['total']['analisa']) ?></td></tr>
  <tr><td>Total Analisa per Satuan Pekerjaan</td><td class="angka"><?= rp($d['total']['analisa_per_satuan']) ?></td></tr>
  <tr><td>Harga Berjalan per Satuan Pekerjaan</td><td class="angka"><?= rp($p['harga_berjalan']) ?></td></tr>
</table></div>
<p class="kecil-teks" style="margin:10px 0 0">Kebutuhan total = volume berjalan &times; koefisien AHSP; jumlah = kebutuhan total &times; harga satuan komponen. <?= esc($d['catatan']) ?></p>
<?php endif; ?>
