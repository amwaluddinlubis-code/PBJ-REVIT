<div class="panel">
  <h2>Pembersihan Hasil Impor — Langkah 2 dari 3: Analisa yang Menjadi Tak Terpakai<?= tombol_info('modal-info-bersih-langkah2', 'Informasi langkah 2 pembersihan') ?></h2>
  <?= modal_info('modal-info-bersih-langkah2', 'Informasi Langkah 2 — Analisa Tak Terpakai', '<p style="margin-top:0;text-align:left">' . (int) $jumlahPekerjaan . ' pekerjaan ditandai tidak terpakai. Analisa di bawah ini hanya dirujuk oleh pekerjaan-pekerjaan itu — tidak ada pekerjaan aktif lain yang memakainya — sehingga analisanya ikut tidak terpakai. Centang analisa yang setuju dibuang; bahan yang hanya dipakai analisa terpilih akan ditawarkan untuk dihapus pada langkah berikutnya. Analisa yang tidak dicentang tetap tersimpan dan bahannya tetap terlindungi.</p>') ?>
  <ol class="langkah-progres" aria-label="Progres pembersihan"><li class="selesai">1. Pekerjaan</li><li class="aktif" aria-current="step">2. Analisa</li><li class="">3. Bahan & Eksekusi</li></ol>
  </div>

<form method="post" action="<?= base_url('bersih/langkah3') ?>">
  <?= csrf_field() ?>
  <div class="panel">
    <?php if ($kandidat === []): ?>
    <p>Tidak ada analisa yang menjadi tak terpakai — pekerjaan terpilih tidak menaut analisa apa pun secara eksklusif. Lanjut saja ke langkah 3.</p>
    <?php else: ?>
    <table data-paginasi="25" data-cari="Cari analisa…">
      <tr><th style="width:36px">Buang</th><th>Kode</th><th>Nama Analisa</th><th>Satuan</th><th class="angka">Harga Satuan</th><th class="angka">Komponen</th></tr>
      <?php foreach ($kandidat as $a): ?>
      <tr>
        <td><input type="checkbox" name="analisa[]" value="<?= (int) $a['id'] ?>" checked></td>
        <td><?= esc($a['kode']) ?></td>
        <td><?= esc($a['nama']) ?></td>
        <td><?= esc($a['satuan'] ?? '') ?></td>
        <td class="angka"><?= rp((float) $a['harga_satuan']) ?></td>
        <td class="angka"><?= (int) $a['jumlah_komponen'] ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <?php endif; ?>
    <div class="aksi" style="justify-content:flex-start;margin-top:10px">
      <button type="submit" title="Lanjut ke Langkah 3: Bahan Yatim"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('keluar') ?></span> Lanjut Langkah 3</button>
    </div>
  </div>
</form>
<div class="panel zona-bahaya"><strong>Berhenti di sini?</strong> <span class="kecil-teks">Membatalkan tidak menghapus apa pun.</span> <form method="post" action="<?= base_url('bersih/batal') ?>" style="display:inline"><?= csrf_field() ?><button class="kecil bahaya-garis" type="submit"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('larang') ?></span> Batalkan Pembersihan</button></form></div>
