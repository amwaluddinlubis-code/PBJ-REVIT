<div class="panel">
  <h2 style="margin-top:0">Gabungkan Rencana Mingguan Jadi 1 SPK<?= tombol_info('modal-info-gabung-rencana-mingguan', 'Informasi gabung rencana mingguan') ?></h2>
  <?= modal_info('modal-info-gabung-rencana-mingguan', 'Informasi Gabung Rencana Mingguan', '<p style="margin-top:0;text-align:left">Centang dua rencana atau lebih — boleh beda gedung — lalu lanjut ke pratinjau. Kolom <strong>Pemenuhan Bahan</strong> menunjukkan bagian kebutuhan yang sudah terpenuhi bahan keluar; rencana yang sudah 100% tidak ditawarkan lagi. Yang dijumlahkan hanya <strong>sisa kebutuhan</strong> (kebutuhan − bahan keluar), lalu stok tersedia &amp; pesanan berjalan dikurangkan <strong>satu kali</strong> dari gabungan dan jumlah belinya dibagi ke tiap gedung menurut porsi sisa kebutuhannya. SPK yang terbentuk berisi rincian terpisah per gedung, jadi kebutuhan tiap gedung tetap terbaca di SPK, cetakan, dan Buku Material.</p>') ?>
  <?php if ($daftar === []): ?>
  <p class="kecil-teks">Belum ada rencana mingguan yang punya target. Buat dan isi target dulu dari halaman <a href="<?= base_url('rencana-mingguan') ?>">Rencana Mingguan</a>.</p>
  <?php else: ?>
  <form method="post" action="<?= base_url('rencana-mingguan/gabung-pratinjau') ?>">
    <?= csrf_field() ?>
    <?php /* Tabel pilihan dipertahankan manual: centang per baris adalah inti kiriman ke pratinjau gabungan (ids[]). */ ?>
    <div class="bungkus-tabel"><table class="satu-baris" data-paginasi="25" data-cari="Cari rencana…">
      <tr><th style="width:34px" data-tanpa-urut>Pilih</th><th>Gedung</th><th>Minggu</th><th>Keterangan</th><th class="angka">Pekerjaan Ditargetkan</th><th>Pemenuhan Bahan</th></tr>
      <?php foreach ($daftar as $r): ?>
      <tr>
        <td><input type="checkbox" name="ids[]" value="<?= (int) $r['id'] ?>" aria-label="Pilih rencana <?= esc($r['gedung_nama']) ?>"></td>
        <td><strong><?= esc($r['gedung_nama']) ?></strong></td>
        <td><?= esc(tgl($r['minggu_mulai'])) ?> – <?= esc(tgl(date('Y-m-d', strtotime($r['minggu_mulai'] . ' +6 days')))) ?></td>
        <td><?= esc($r['keterangan'] ?? '-') ?></td>
        <td class="angka"><?= (int) $r['jml_target'] ?></td>
        <?php $label = labelPemenuhanRencana($r['pemenuhan'] ?? null); ?>
        <td style="white-space:nowrap"><span class="lencana <?= $label['kelas'] ?>"><?= esc($label['teks']) ?></span>
          <button type="button" class="tombol kecil abu" onclick="bukaInfoPanel(event,'modal-rincian-pemenuhan-<?= (int) $r['id'] ?>')">Rincian Bahan</button></td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <p style="margin:10px 0 0"><button type="submit" class="tombol">Lihat Pratinjau Gabungan</button>
    <a class="tombol abu" href="<?= base_url('rencana-mingguan') ?>">Kembali</a></p>
  </form>
  <?php endif; ?>
</div>
<?= $this->include('rencana_mingguan/_modal_rincian_pemenuhan') ?>
