<?php
/* Modal Detail Rekap Keluar per Gedung (keputusan AMWAL 23 Des
   2026): dibuka dari tombol Detail ikon mata tiap baris panel
   Rekap Keluar per Gedung. Isinya catatan keluar bahan itu ke
   gedung itu — No. Urut | Tanggal | Jlh Keluar | Keterangan —
   urut tanggal lalu urutan catat (buku besar yang sama), ditutup
   baris Total yang sama dengan angka Sudah Keluar pada rekap.
   Hanya-baca; tutup lewat Mengerti/Escape (klik latar tidak
   menutup) (data-form-modal, perilaku bersama form-modal.js).
   Data $rekap_gedung[].catatan dari Material::index(). */
foreach ($rekap_gedung ?? [] as $rRekapGedung):
    $idModalRekap = 'modal-rekap-gedung-' . (int) $rRekapGedung['gedung_id'] . '-' . (int) $rRekapGedung['bahan_id'];
    $labelRekap = $rRekapGedung['kode'] . ' ' . $rRekapGedung['nama']
        . (trim((string) ($rRekapGedung['satuan'] ?? '')) !== '' ? ' (' . $rRekapGedung['satuan'] . ')' : '');
?>
<div id="<?= $idModalRekap ?>" class="mk-lapik" hidden data-form-modal>
  <div class="mk-kartu fm-kartu" role="dialog" aria-modal="true" aria-labelledby="<?= $idModalRekap ?>-judul" style="max-width:640px;width:94vw;text-align:left">
    <div class="fm-kepala">
      <h3 id="<?= $idModalRekap ?>-judul">Detail Keluar — <?= esc($labelRekap) ?> ke <?= esc($rRekapGedung['gedung_nama']) ?></h3>
    </div>
    <div class="fm-isi">
      <?php if (($rRekapGedung['catatan'] ?? []) === []): ?>
      <p class="kecil-teks" style="margin:0">Belum ada catatan keluar bahan ini ke gedung tersebut.</p>
      <?php else: ?>
      <div class="bungkus-tabel"><table class="satu-baris">
        <tr><th class="angka">No. Urut</th><th>Tanggal</th><th class="angka">Jlh Keluar</th><th>Keterangan</th></tr>
        <?php $noUrutRekap = 0; foreach ($rRekapGedung['catatan'] as $rkRekap): $noUrutRekap++; ?>
        <tr>
          <td class="angka"><?= $noUrutRekap ?></td>
          <td><?= esc(tgl($rkRekap['tanggal'] ?? null)) ?></td>
          <td class="angka"><?= esc(des2((float) $rkRekap['keluar'])) ?></td>
          <td><?= esc((string) ($rkRekap['keterangan'] ?? '')) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr>
          <td colspan="2"><strong>Total</strong></td>
          <td class="angka"><strong><?= esc(des2((float) $rRekapGedung['keluar'])) ?><?= trim((string) ($rRekapGedung['satuan'] ?? '')) !== '' ? ' ' . esc($rRekapGedung['satuan']) : '' ?></strong></td>
          <td></td>
        </tr>
      </table></div>
      <?php endif; ?>
    </div>
    <div class="fm-kaki"><button type="button" class="tombol abu" data-fm-tutup><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('centang') ?></span> Mengerti</button></div>
  </div>
</div>
<?php endforeach; ?>
