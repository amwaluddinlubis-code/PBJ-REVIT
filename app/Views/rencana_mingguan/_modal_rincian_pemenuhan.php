<?php
/* Modal Rincian Bahan (baca-saja) per rencana mingguan: nama bahan,
   kebutuhan, terpenuhi (alokasi bahan keluar FIFO), dan kekurangan,
   dalam 2 tab "Belum Terpenuhi" | "Sudah Terpenuhi"
   (rincianPemenuhanRencana()). Dipakai bersama halaman gabung, daftar
   Rencana Mingguan (data $daftar, tiap baris ber-'pemenuhan'), dan
   detail rencana (data $r + $gedung + $pemenuhan). Dibuka tombol
   "Rincian Bahan" lewat bukaInfoPanel(); tab ditangani form-modal.js
   ([data-tab-tombol]); tutup lewat Tutup/Escape (klik latar tidak menutup)
   (data-form-modal). */
$daftarModal = [];
if (! empty($daftar) && is_array($daftar)) {
    $daftarModal = $daftar;
} elseif (! empty($r) && is_array($r)) {
    $satu = $r;
    $satu['gedung_nama'] = $gedung['nama'] ?? ($r['gedung_nama'] ?? '');
    $satu['pemenuhan'] = $pemenuhan ?? null;
    $daftarModal = [$satu];
}
$qtyM = static fn ($n) => vol((float) $n, 2);
foreach ($daftarModal as $rm):
    $idModal = 'modal-rincian-pemenuhan-' . (int) $rm['id'];
    $labelM = labelPemenuhanRencana($rm['pemenuhan'] ?? null);
    $rincian = rincianPemenuhanRencana($rm['pemenuhan'] ?? null);
    $tabModal = [
        'belum' => ['judul' => 'Belum Terpenuhi', 'baris' => $rincian['belum'],
                    'kosong' => 'Semua bahan rencana ini sudah terpenuhi.'],
        'sudah' => ['judul' => 'Sudah Terpenuhi', 'baris' => $rincian['sudah'],
                    'kosong' => 'Belum ada bahan yang terpenuhi untuk rencana ini.'],
    ];
?>
<div id="<?= $idModal ?>" class="mk-lapik" hidden data-form-modal>
  <div class="mk-kartu fm-kartu" role="dialog" aria-modal="true" aria-labelledby="<?= $idModal ?>-judul" style="max-width:760px;width:94vw;text-align:left">
    <div class="fm-kepala">
      <h3 id="<?= $idModal ?>-judul">Rincian Bahan — <?= esc($rm['gedung_nama'] ?? '') ?></h3>
      <p class="kecil-teks" style="margin:4px 0 0">
        Minggu <?= esc(tgl($rm['minggu_mulai'])) ?> – <?= esc(tgl($rm['minggu_mulai'] . ' +6 days')) ?><?php if (trim((string) ($rm['keterangan'] ?? '')) !== ''): ?> · <?= esc($rm['keterangan']) ?><?php endif; ?>
        <span class="lencana <?= $labelM['kelas'] ?>"><?= esc($labelM['teks']) ?></span>
      </p>
    </div>
    <div class="fm-isi">
      <div class="tab-rincian" role="tablist" aria-label="Tab rincian bahan">
        <?php foreach ($tabModal as $kunci => $tab): ?>
        <button type="button" role="tab" data-tab-tombol="<?= $kunci ?>"
                aria-selected="<?= $kunci === 'belum' ? 'true' : 'false' ?>"
                class="tab-rincian-tombol<?= $kunci === 'belum' ? ' aktif' : '' ?>"><?= $tab['judul'] ?> (<?= count($tab['baris']) ?>)</button>
        <?php endforeach; ?>
      </div>
      <?php foreach ($tabModal as $kunci => $tab): ?>
      <div data-tab-panel="<?= $kunci ?>" role="tabpanel"<?= $kunci === 'belum' ? '' : ' hidden' ?>>
        <?php if ($tab['baris'] === []): ?>
        <p class="kecil-teks" style="margin:12px 0 4px"><?= esc($tab['kosong']) ?></p>
        <?php else: ?>
        <div class="bungkus-tabel tab-rincian-gulir"><table class="satu-baris">
          <tr><th>Nama Bahan</th><th class="angka">Kebutuhan</th><th class="angka">Terpenuhi</th><th class="angka">Kekurangan</th></tr>
          <?php foreach ($tab['baris'] as $b): ?>
          <tr>
            <td><strong><?= esc($b['kode'] ?? '') ?></strong> <?= esc($b['nama'] ?? '') ?><?php if (trim((string) ($b['satuan'] ?? '')) !== ''): ?> <span class="kecil-teks">(<?= esc($b['satuan']) ?>)</span><?php endif; ?></td>
            <td class="angka"><?= esc($qtyM($b['kebutuhan'] ?? 0)) ?></td>
            <td class="angka"><?= esc($qtyM($b['terpenuhi'] ?? 0)) ?></td>
            <td class="angka"><?php if (($b['kekurangan'] ?? 0) > 0.001): ?><strong><?= esc($qtyM($b['kekurangan'])) ?></strong><?php else: ?><span class="lencana hijau">Terpenuhi</span><?php endif; ?></td>
          </tr>
          <?php endforeach; ?>
        </table></div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
      <p class="kecil-teks" style="margin:10px 0 0">Terpenuhi = alokasi bahan <strong>keluar</strong> Buku Material gedung ini (minggu paling awal dulu). Kekurangan = kebutuhan − terpenuhi.</p>
    </div>
    <div class="fm-kaki"><button type="button" class="tombol abu" data-fm-tutup><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('silang') ?></span> Tutup</button></div>
  </div>
</div>
<?php endforeach; ?>
