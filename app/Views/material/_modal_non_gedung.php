<?php
/* Modal daftar catatan keluar non-gedung per bahan (keputusan
   AMWAL 13 Des 2026): dibuka dari tombol Ubah pada Rekap Pemakaian
   Non-Gedung. Isinya hanya catatan keluar tanpa gedung bahan itu —
   Tanggal | Qty | Keterangan | Aksi — dan tiap catatan diubah lewat
   form Ubah Catatan Keluar yang sudah ada (bukaUbahMaterial, jalur
   material/perbarui yang sama: bahan, gedung tujuan termasuk
   menjadi gedung tertentu, qty, tanggal ber-rekomendasi bulan
   masuk, keterangan, validasi stok yang sama). Satu catatan pun
   tetap lewat modal daftar ini agar konsisten. Tanpa hapus.
   Data $rekap_non_gedung[].catatan dari Material::index(); tutup
   lewat Mengerti/Escape (klik latar tidak menutup) (data-form-modal, perilaku
   bersama form-modal.js). */
$qtyNonGedung = static fn ($n) => des2((float) $n);
foreach ($rekap_non_gedung ?? [] as $rNonGedung):
    $idModalNonGedung = 'modal-non-gedung-' . (int) $rNonGedung['bahan_id'];
    $labelNonGedung = $rNonGedung['kode'] . ' ' . $rNonGedung['nama']
        . (trim((string) ($rNonGedung['satuan'] ?? '')) !== '' ? ' (' . $rNonGedung['satuan'] . ')' : '');
?>
<div id="<?= $idModalNonGedung ?>" class="mk-lapik" hidden data-form-modal>
  <div class="mk-kartu fm-kartu" role="dialog" aria-modal="true" aria-labelledby="<?= $idModalNonGedung ?>-judul" style="max-width:640px;width:94vw;text-align:left">
    <div class="fm-kepala">
      <h3 id="<?= $idModalNonGedung ?>-judul">Catatan Keluar Non-Gedung — <?= esc($labelNonGedung) ?></h3>
    </div>
    <div class="fm-isi">
      <?php if (($rNonGedung['catatan'] ?? []) === []): ?>
      <p class="kecil-teks" style="margin:0">Belum ada catatan keluar non-gedung untuk bahan ini.</p>
      <?php else: ?>
      <div class="bungkus-tabel"><table class="satu-baris">
        <tr><th>Tanggal</th><th class="angka">Qty</th><th>Keterangan</th><th>Aksi</th></tr>
        <?php foreach ($rNonGedung['catatan'] as $rkNonGedung): ?>
        <tr>
          <td><?= esc(tgl($rkNonGedung['tanggal'] ?? null)) ?></td>
          <td class="angka"><?= esc($qtyNonGedung($rkNonGedung['keluar'])) ?></td>
          <td><?= esc((string) ($rkNonGedung['keterangan'] ?? '')) ?></td>
          <td><button type="button" class="tombol kecil abu" onclick="tutupFormModal('<?= $idModalNonGedung ?>');bukaUbahMaterial(this)"
            data-id="<?= (int) $rkNonGedung['id'] ?>"
            data-tanggal="<?= esc((string) ($rkNonGedung['tanggal'] ?? ''), 'attr') ?>"
            data-no_bpb="<?= esc((string) ($rkNonGedung['no_bpb'] ?? ''), 'attr') ?>"
            data-gedung_id="<?= esc((string) ($rkNonGedung['gedung_id'] ?? ''), 'attr') ?>"
            data-bahan_id="<?= (int) $rkNonGedung['bahan_id'] ?>"
            data-keluar="<?= esc(polos($rkNonGedung['keluar'], 3), 'attr') ?>"
            data-keterangan="<?= esc((string) ($rkNonGedung['keterangan'] ?? ''), 'attr') ?>"
            title="Ubah catatan keluar ini" aria-label="Ubah catatan keluar <?= esc($labelNonGedung, 'attr') ?> tanggal <?= esc(tgl($rkNonGedung['tanggal'] ?? null), 'attr') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('pensil') ?></span> Ubah</button></td>
        </tr>
        <?php endforeach; ?>
      </table></div>
      <p class="kecil-teks" style="margin:10px 0 0">Ubah membuka form Ubah Catatan Keluar yang sama — gedung tujuan boleh diisi menjadi gedung tertentu, sesudah disimpan angka rekap terhitung ulang.</p>
      <?php endif; ?>
    </div>
    <div class="fm-kaki"><button type="button" class="tombol abu" data-fm-tutup><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('centang') ?></span> Mengerti</button></div>
  </div>
</div>
<?php endforeach; ?>
