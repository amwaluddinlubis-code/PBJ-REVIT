<?php
/* Partial rencana_mingguan/detail: pemenuhan kebutuhan bahan rencana ini
   oleh bahan keluar Buku Material (alokasi FIFO antar rencana gedung
   sama). Data: $pemenuhan dari RencanaMingguan::pemenuhanRencana(). */
$qtyP = static fn ($n) => vol((float) $n, 2);
$labelP = labelPemenuhanRencana($pemenuhan ?? null);
?>
<?php if (! empty($pemenuhan['bahan'])): ?>
<div class="panel">
  <h2 style="margin-top:0">Pemenuhan Bahan dari Buku Material <span class="lencana <?= $labelP['kelas'] ?>"><?= esc($labelP['teks']) ?></span>
    <button type="button" class="tombol kecil abu" title="Rincian Bahan" aria-label="Rincian Bahan" onclick="bukaInfoPanel(event,'modal-rincian-pemenuhan-<?= (int) $r['id'] ?>')"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('mata') ?></span> Rincian</button></h2>
  <p class="kecil-teks" style="margin-top:0">Kebutuhan bahan rencana ini (target × koefisien analisa, upah tidak ikut) dibandingkan dengan bahan <strong>keluar</strong> Buku Material untuk gedung ini. Bahan keluar dialokasikan ke rencana minggu paling awal dulu, sisanya mengalir ke minggu berikutnya — rencana berstatus <strong>Selesai</strong> otomatis dan disembunyikan dari daftar bila pemenuhan bahannya mencapai <strong>95% atau lebih</strong> (tertimbang nilai kebutuhan, walau ada bahan kecil yang belum penuh). Catatan keluar tanpa gedung tujuan tidak dialokasikan. Catat bahan keluar di <a href="<?= base_url('material') ?>">Buku Material</a>.</p>
  <div class="bungkus-tabel"><?php
  $barisP = [];
  foreach ($pemenuhan['bahan'] as $b) {
      $barisP[] = ['sel' => [
          ['html' => '<strong>' . esc($b['kode']) . '</strong> ' . esc($b['nama'])],
          (string) ($b['satuan'] ?? ''),
          ['teks' => $qtyP($b['kebutuhan']), 'angka' => true],
          ['teks' => $qtyP($b['terpenuhi']), 'angka' => true],
          ['html' => $b['sisa'] > 0.001
              ? '<strong>' . esc($qtyP($b['sisa'])) . '</strong>'
              : '<span class="lencana hijau">Terpenuhi</span>', 'angka' => true],
      ]];
  }
  echo tabel_bantu([
      'class' => 'satu-baris',
      'cari' => 'Cari bahan…',
      'paginasi' => 25,
      'kolom' => [
          ['judul' => 'Bahan'],
          ['judul' => 'Satuan'],
          ['judul' => 'Kebutuhan', 'angka' => true],
          ['judul' => 'Terpenuhi (Keluar)', 'angka' => true],
          ['judul' => 'Sisa Kebutuhan', 'angka' => true],
      ],
      'baris' => $barisP,
  ]);
  ?></div>
</div>
<?php endif; ?>
