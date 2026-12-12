<?php
/* Modal Kebutuhan Gedung per bahan (baca-saja, keputusan AMWAL
   12 Des 2026): dibuka dari sel SPK pada rincian "Masuk dari BAST"
   Buku Material, menggantikan tautan cetak pengingat SPK di rincian
   itu. Isinya hanya bahan terpilih: per gedung yang membutuhkannya
   — Kebutuhan (BOQ x koefisien AHSP, sumber sama panel Kebutuhan
   Bahan per Gedung), Distribusi (bahan keluar tercatat ke gedung
   itu), Sisa = Kebutuhan − Distribusi (negatif merah berketerangan
   kelebihan) — ditutup baris total. Data $kebutuhan_per_bahan dari
   Material::index(); tutup lewat Mengerti/klik latar/Escape
   (data-form-modal, perilaku bersama form-modal.js). */
$qtyModal = static fn ($n) => des2((float) $n);
foreach ($kebutuhan_per_bahan ?? [] as $bidModal => $infoModal):
    $idModal = 'modal-kebutuhan-gedung-' . (int) $bidModal;
    $labelModal = $infoModal['kode'] . ' ' . $infoModal['nama']
        . (trim((string) ($infoModal['satuan'] ?? '')) !== '' ? ' (' . $infoModal['satuan'] . ')' : '');
    $totButuh = 0.0;
    $totDistribusi = 0.0;
    foreach ($infoModal['baris'] as $rModal) {
        $totButuh += (float) $rModal['butuh'];
        $totDistribusi += (float) $rModal['distribusi'];
    }
?>
<div id="<?= $idModal ?>" class="mk-lapik" hidden data-form-modal>
  <div class="mk-kartu fm-kartu" role="dialog" aria-modal="true" aria-labelledby="<?= $idModal ?>-judul" style="max-width:640px;width:94vw;text-align:left">
    <div class="fm-kepala">
      <h3 id="<?= $idModal ?>-judul">Kebutuhan Gedung — <?= esc($labelModal) ?></h3>
    </div>
    <div class="fm-isi">
      <?php if ($infoModal['baris'] === []): ?>
      <p class="kecil-teks" style="margin:0">Belum ada gedung yang membutuhkan bahan ini menurut BOQ — kebutuhan berasal dari BOQ pada halaman <a href="<?= base_url('gedung') ?>">Gedung</a>. Bahan ini mungkin untuk pemakaian non-gedung/gudang bersama.</p>
      <?php else: ?>
      <div class="bungkus-tabel"><table class="satu-baris">
        <tr><th>Gedung</th><th class="angka">Kebutuhan</th><th class="angka">Distribusi</th><th class="angka">Sisa</th></tr>
        <?php foreach ($infoModal['baris'] as $rModal): ?>
        <tr<?= (float) $rModal['sisa'] < -0.0005 ? ' class="negatif"' : '' ?>>
          <td><?= esc($rModal['gedung']) ?></td>
          <td class="angka"><?= esc($qtyModal($rModal['butuh'])) ?></td>
          <td class="angka"><?= esc($qtyModal($rModal['distribusi'])) ?></td>
          <td class="angka"><?php if ((float) $rModal['sisa'] < -0.0005): ?><span class="sisa-negatif"><?= esc($qtyModal($rModal['sisa'])) ?></span> <span class="kecil-teks">(kelebihan <?= esc($qtyModal(abs((float) $rModal['sisa']))) ?>)</span><?php else: ?><?= esc($qtyModal($rModal['sisa'])) ?><?php endif; ?></td>
        </tr>
        <?php endforeach; ?>
        <tr class="total">
          <td>Total</td>
          <td class="angka"><?= esc($qtyModal($totButuh)) ?></td>
          <td class="angka"><?= esc($qtyModal($totDistribusi)) ?></td>
          <td class="angka"><?php if ($totButuh - $totDistribusi < -0.0005): ?><span class="sisa-negatif"><?= esc($qtyModal($totButuh - $totDistribusi)) ?></span> <span class="kecil-teks">(kelebihan <?= esc($qtyModal(abs($totButuh - $totDistribusi))) ?>)</span><?php else: ?><?= esc($qtyModal($totButuh - $totDistribusi)) ?><?php endif; ?></td>
        </tr>
      </table></div>
      <p class="kecil-teks" style="margin:10px 0 0">Kebutuhan dari BOQ tiap gedung (volume × koefisien analisa)<?= trim((string) ($infoModal['satuan'] ?? '')) !== '' ? ' dalam ' . esc($infoModal['satuan']) : '' ?>. Distribusi = bahan keluar tercatat ke gedung itu; Sisa = Kebutuhan − Distribusi.</p>
      <?php endif; ?>
    </div>
    <div class="fm-kaki"><button type="button" data-fm-tutup>Mengerti</button></div>
  </div>
</div>
<?php endforeach; ?>
