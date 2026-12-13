<?php
/* Halaman utama gabung ber-2 tab rencana: Belum Terpenuhi (kandidat
   gabungan, ber-checkbox + pratinjau) | Sudah Terpenuhi (terpenuhi >= 95%, hanya dilihat tanpa checkbox, tidak bisa jadi kandidat).
   Rencana tanpa target tidak ditampilkan (isi target dulu). Modal
   Rincian Bahan per bahan tetap ada di kedua tab. Tab ditangani
   form-modal.js ([data-tab-tombol] terlingkup [data-tab-grup] agar
   tidak mengganggu tab di dalam modal); pencarian/ekspor CSV per
   tabel mengikuti tab yang sedang tampil. */
$barisRencana = static function (array $r, bool $kandidat): void {
    $label = labelPemenuhanRencana($r['pemenuhan'] ?? null);
    ?>
      <tr>
        <?php if ($kandidat): ?>
        <td><input type="checkbox" name="ids[]" value="<?= (int) $r['id'] ?>" aria-label="Pilih rencana <?= esc($r['gedung_nama']) ?>"></td>
        <?php endif; ?>
        <td><strong><?= esc($r['gedung_nama']) ?></strong></td>
        <td><?= esc(tgl($r['minggu_mulai'])) ?> – <?= esc(tgl(date('Y-m-d', strtotime($r['minggu_mulai'] . ' +6 days')))) ?></td>
        <td><?= esc($r['keterangan'] ?? '-') ?></td>
        <td class="angka"><?= (int) $r['jml_target'] ?></td>
        <td style="white-space:nowrap"><span class="lencana <?= $label['kelas'] ?>"><?= esc($label['teks']) ?></span>
          <button type="button" class="tombol kecil abu" title="Rincian Bahan" aria-label="Rincian Bahan" onclick="bukaInfoPanel(event,'modal-rincian-pemenuhan-<?= (int) $r['id'] ?>')"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('mata') ?></span> Rincian</button></td>
      </tr>
    <?php
};
?>
<div class="panel">
  <h2 style="margin-top:0">Gabungkan Rencana Mingguan Jadi 1 SPK<?= tombol_info('modal-info-gabung-rencana-mingguan', 'Informasi gabung rencana mingguan') ?></h2>
  <?= modal_info('modal-info-gabung-rencana-mingguan', 'Informasi Gabung Rencana Mingguan', '<p style="margin-top:0;text-align:left">Halaman ini berdua tab. Tab <strong>Belum Terpenuhi</strong> berisi rencana yang masih bisa digabung: centang dua rencana atau lebih — boleh beda gedung — lalu lanjut ke pratinjau. Tab <strong>Sudah Terpenuhi</strong> berisi rencana yang kebutuhan bahannya sudah terpenuhi 95% atau lebih dari bahan keluar (tertimbang nilai kebutuhan); rencana itu hanya untuk dilihat (tanpa centang) dan tidak bisa jadi kandidat gabungan. Kolom <strong>Pemenuhan Bahan</strong> menunjukkan bagian kebutuhan yang sudah terpenuhi bahan keluar, dan tombol <strong>Rincian</strong> (ikon mata) memperlihatkan rincian per bahannya. Yang dijumlahkan hanya <strong>sisa kebutuhan</strong> (kebutuhan − bahan keluar), lalu stok tersedia &amp; pesanan berjalan dikurangkan <strong>satu kali</strong> dari gabungan dan jumlah belinya dibagi ke tiap gedung menurut porsi sisa kebutuhannya. SPK yang terbentuk berisi rincian terpisah per gedung, jadi kebutuhan tiap gedung tetap terbaca di SPK, cetakan, dan Buku Material.</p>') ?>
  <?php if ($daftarBelum === [] && $daftarSudah === []): ?>
  <p class="kecil-teks">Belum ada rencana mingguan yang punya target. Buat dan isi target dulu dari halaman <a href="<?= base_url('rencana-mingguan') ?>">Rencana Mingguan</a>.</p>
  <?php else: ?>
  <div data-tab-grup>
    <div class="tab-rincian" role="tablist" aria-label="Tab rencana gabungan">
      <button type="button" role="tab" data-tab-tombol="belum" aria-selected="true" class="tab-rincian-tombol aktif">Belum Terpenuhi (<?= count($daftarBelum) ?>)</button>
      <button type="button" role="tab" data-tab-tombol="sudah" aria-selected="false" class="tab-rincian-tombol">Sudah Terpenuhi (<?= count($daftarSudah) ?>)</button>
    </div>
    <div data-tab-panel="belum" role="tabpanel">
      <?php if ($daftarBelum === []): ?>
      <p class="kecil-teks">Tidak ada rencana yang belum terpenuhi — semua rencana bertarget sudah selesai bahannya. Lihat tab Sudah Terpenuhi.</p>
      <?php else: ?>
      <form method="post" action="<?= base_url('rencana-mingguan/gabung-pratinjau') ?>">
        <?= csrf_field() ?>
        <?php /* Tabel pilihan dipertahankan manual: centang per baris adalah inti kiriman ke pratinjau gabungan (ids[]). */ ?>
        <div class="bungkus-tabel"><table class="satu-baris" data-paginasi="25" data-cari="Cari rencana…">
          <tr><th style="width:34px" data-tanpa-urut>Pilih</th><th>Gedung</th><th>Minggu</th><th>Keterangan</th><th class="angka">Pekerjaan Ditargetkan</th><th>Pemenuhan Bahan</th></tr>
          <?php foreach ($daftarBelum as $r) { $barisRencana($r, true); } ?>
        </table></div>
        <p style="margin:10px 0 0"><button type="submit" class="tombol abu" title="Lihat Pratinjau Gabungan" aria-label="Lihat Pratinjau Gabungan"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('lup') ?></span> Pratinjau</button></p>
      </form>
      <?php endif; ?>
    </div>
    <div data-tab-panel="sudah" role="tabpanel" hidden>
      <?php if ($daftarSudah === []): ?>
      <p class="kecil-teks">Belum ada rencana yang sudah terpenuhi 95% atau lebih bahannya.</p>
      <?php else: ?>
      <p class="kecil-teks" style="margin-top:0">Rencana berikut kebutuhan bahannya sudah terpenuhi 95% atau lebih dari bahan keluar, jadi tidak bisa jadi kandidat gabungan. Gunakan tombol Rincian untuk melihat rincian per bahannya.</p>
      <div class="bungkus-tabel"><table class="satu-baris" data-paginasi="25" data-cari="Cari rencana…">
        <tr><th>Gedung</th><th>Minggu</th><th>Keterangan</th><th class="angka">Pekerjaan Ditargetkan</th><th>Pemenuhan Bahan</th></tr>
        <?php foreach ($daftarSudah as $r) { $barisRencana($r, false); } ?>
      </table></div>
      <?php endif; ?>
    </div>
  </div>
  <p style="margin:10px 0 0"><a class="tombol abu" href="<?= base_url('rencana-mingguan') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('kembali') ?></span> Kembali</a></p>
  <?php endif; ?>
</div>
<?= $this->include('rencana_mingguan/_modal_rincian_pemenuhan') ?>
