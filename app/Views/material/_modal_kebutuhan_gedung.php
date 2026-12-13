<?php
/* Modal Kebutuhan Gedung per bahan (keputusan AMWAL 12 Des 2026):
   dibuka dari sel SPK pada rincian "Masuk dari BAST" Buku
   Material, menggantikan tautan cetak pengingat SPK di rincian
   itu. Isinya hanya bahan terpilih: per gedung yang membutuhkannya
   — Kebutuhan (BOQ x koefisien AHSP, sumber sama panel Kebutuhan
   Bahan per Gedung), Distribusi (bahan keluar tercatat ke gedung
   itu), Sisa = Kebutuhan − Distribusi (negatif merah berketerangan
   kelebihan) — ditutup baris total. Baris gedung yang sisa
   kebutuhannya masih > 0 mendapat tombol Keluar Sisa (13 Des 2026)
   yang menutup modal ini lalu membuka modal Catat Barang Keluar
   yang sama terisi bahan + gedung tujuan + jumlah sebesar yang
   lebih kecil antara sisa kebutuhan gedung itu dan stok tersedia
   (tanggal rekomendasi + penjaga peruntukan mengikuti form Catat)
   — hanya bila bahan berstok dan modal Catat ada; kolom aksi hanya
   dirender bila ada baris yang memenuhi syarat. Data $kebutuhan_per_bahan dari
   Material::index(); tutup lewat Mengerti/Escape (klik latar tidak menutup)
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
    // Tombol Keluar Sisa per baris gedung: hanya bila modal Catat
    // ada, bahan masih berstok, dan sisa kebutuhan gedung itu > 0.
    // Jumlah terisi = min(sisa kebutuhan, stok tersedia).
    $stokModal = (float) ($stok_bahan[(int) $bidModal] ?? 0);
    $bisaCatatModal = ! empty($bahan_pilih) && $stokModal > 0.0005;
    $bolehKeluarModal = static fn ($r) => $bisaCatatModal
        && (float) $r['butuh'] > 0.0005
        && (float) $r['sisa'] > 0.0005;
    $qtyKeluarSisa = static fn ($r) => polos(min((float) $r['sisa'], $stokModal), 3);
    $adaKolomAksi = false;
    foreach ($infoModal['baris'] as $rModal) {
        if ($bolehKeluarModal($rModal)) {
            $adaKolomAksi = true;
            break;
        }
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
      <?php if ($bisaCatatModal): ?><p class="kecil-teks" style="margin:0 0 8px">Stok tersedia: <strong><?= esc($qtyModal($stokModal)) ?><?= trim((string) ($infoModal['satuan'] ?? '')) !== '' ? ' ' . esc($infoModal['satuan']) : '' ?></strong> — tombol Keluar Sisa mengisi jumlah sebesar yang lebih kecil antara sisa kebutuhan gedung itu dan stok ini.</p><?php endif; ?>
      <div class="bungkus-tabel"><table class="satu-baris tabel-kebutuhan">
        <tr><th>Gedung</th><th class="angka">Kebutuhan</th><th class="angka">Distribusi</th><th class="angka">Sisa</th><?php if ($adaKolomAksi): ?><th>Aksi</th><?php endif; ?></tr>
        <?php foreach ($infoModal['baris'] as $rModal): ?>
        <tr<?= (float) $rModal['sisa'] < -0.0005 ? ' class="negatif"' : '' ?>>
          <td><?= esc($rModal['gedung']) ?></td>
          <td class="angka"><?= esc($qtyModal($rModal['butuh'])) ?></td>
          <td class="angka"><?= esc($qtyModal($rModal['distribusi'])) ?></td>
          <td class="angka"><?php if ((float) $rModal['sisa'] < -0.0005): ?><span class="sisa-negatif"><?= esc($qtyModal($rModal['sisa'])) ?></span> <span class="kecil-teks">(kelebihan <?= esc($qtyModal(abs((float) $rModal['sisa']))) ?>)</span><?php else: ?><?= esc($qtyModal($rModal['sisa'])) ?><?php endif; ?></td>
          <?php if ($adaKolomAksi): ?><td><?php if ($bolehKeluarModal($rModal)): ?><button type="button" class="kecil" title="Keluar sesuai sisa kebutuhan <?= esc($rModal['gedung'], 'attr') ?> (<?= esc($qtyModal(min((float) $rModal['sisa'], $stokModal)), 'attr') ?>)" aria-label="Keluar sesuai sisa kebutuhan <?= esc($rModal['gedung'], 'attr') ?>" onclick="tutupFormModal('<?= $idModal ?>');bukaCatatKeluar(<?= (int) $bidModal ?>,<?= (int) $rModal['gedung_id'] ?>,<?= esc($qtyKeluarSisa($rModal), 'attr') ?>)"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('keluar') ?></span> Keluar Sisa · <?= esc($qtyModal(min((float) $rModal['sisa'], $stokModal))) ?></button><?php endif; ?></td><?php endif; ?>
        </tr>
        <?php endforeach; ?>
        <tr class="total">
          <td>Total</td>
          <td class="angka"><?= esc($qtyModal($totButuh)) ?></td>
          <td class="angka"><?= esc($qtyModal($totDistribusi)) ?></td>
          <td class="angka"><?php if ($totButuh - $totDistribusi < -0.0005): ?><span class="sisa-negatif"><?= esc($qtyModal($totButuh - $totDistribusi)) ?></span> <span class="kecil-teks">(kelebihan <?= esc($qtyModal(abs($totButuh - $totDistribusi))) ?>)</span><?php else: ?><?= esc($qtyModal($totButuh - $totDistribusi)) ?><?php endif; ?></td>
          <?php if ($adaKolomAksi): ?><td></td><?php endif; ?>
        </tr>
      </table></div>
      <p class="kecil-teks" style="margin:10px 0 0">Kebutuhan dari BOQ tiap gedung (volume × koefisien analisa)<?= trim((string) ($infoModal['satuan'] ?? '')) !== '' ? ' dalam ' . esc($infoModal['satuan']) : '' ?>. Distribusi = bahan keluar tercatat ke gedung itu; Sisa = Kebutuhan − Distribusi.</p>
      <?php endif; ?>
    </div>
    <div class="fm-kaki"><button type="button" class="tombol abu" data-fm-tutup><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('centang') ?></span> Mengerti</button></div>
  </div>
</div>
<?php endforeach; ?>
