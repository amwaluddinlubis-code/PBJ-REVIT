<?php $angka = static fn ($n) => vol((float) $n); ?>
<div class="panel">
  <h2>Pembersihan Hasil Impor — Langkah 1 dari 3: Pekerjaan Volume &lt; 1<?= tombol_info('modal-info-bersih-langkah1', 'Informasi langkah 1 pembersihan') ?></h2>
  <?= modal_info('modal-info-bersih-langkah1', 'Informasi Langkah 1 — Pekerjaan Volume < 1', '<p style="margin-top:0;text-align:left">Pekerjaan bervolume kurang dari 1 hampir selalu sisa baris template dari dokumen perencana — analisanya tidak akan terpakai. Tandai pekerjaan yang benar-benar tidak terpakai untuk dibuang. <strong>Volume 0 tercentang bawaan</strong>; volume pecahan (0 &lt; volume &lt; 1) tidak tercentang karena sebagian pekerjaan sah memang bervolume pecahan — periksa dulu sebelum mencentang. Pekerjaan yang sudah punya realisasi diberi tanda dan tidak tercentang.</p>') ?>
  <ol class="langkah-progres" aria-label="Progres pembersihan"><li class="aktif" aria-current="step">1. Pekerjaan</li><li class="">2. Analisa</li><li class="">3. Bahan & Eksekusi</li></ol>
  <p>Dari <strong><?= number_format($totalAktif) ?> pekerjaan aktif</strong>, ada <strong><?= number_format($totalKecil) ?> pekerjaan bervolume &lt; 1</strong>.</p>
  <?php if ($totalKecil > 0): ?>
  <h3>Pembersihan Massal (disarankan untuk hasil impor)</h3>
  <p style="color:var(--ta-teks-2)">Pilih semua pekerjaan sekaligus tanpa mencentang satu per satu — pekerjaan yang sudah punya realisasi selalu dikecualikan. Sesudah memilih, Anda tetap meninjau analisa dan bahan pada langkah 2–3 sebelum apa pun dihapus.</p>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <form method="post" action="<?= base_url('bersih/langkah2') ?>"><?= csrf_field() ?><input type="hidden" name="mode" value="volume_nol"><button type="submit"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('centang') ?></span> Pilih Semua Volume 0</button></form>
    <form method="post" action="<?= base_url('bersih/langkah2') ?>"><?= csrf_field() ?><input type="hidden" name="mode" value="volume_kecil"><button type="submit" class="abu" title="Pilih Semua Volume &lt; 1 (termasuk pecahan)"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('centang') ?></span> Pilih Semua Volume &lt; 1</button></form>
  </div>
  <p class="kecil-teks" style="margin-top:10px">Atau centang manual per gedung pada daftar di bawah (cocok untuk pilihan terbatas; formulir web membatasi jumlah centang yang terkirim).</p>
  <?php endif; ?>
</div>

<?php if ($totalKecil === 0): ?>
<div class="panel kosong"><p>Tidak ada pekerjaan bervolume &lt; 1 — data pekerjaan sudah bersih.</p><a class="tombol abu" href="<?= base_url('impor') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('kembali') ?></span> Kembali ke Impor</a></div>
<?php else: ?>
<form method="post" action="<?= base_url('bersih/langkah2') ?>">
  <?= csrf_field() ?>
  <?php foreach ($grupGedung as $g): $gid = (int) $g['gedung_id']; $terbuka = $buka === $gid; ?>
  <details class="panel panel-lipat" data-grup="<?= $gid ?>" <?= $terbuka ? 'open' : '' ?>>
    <summary><?= esc($g['gedung_nama']) ?> <span class="kecil-teks">(<?= (int) $g['jumlah'] ?> pekerjaan volume &lt; 1 · <?= rp($g['total']) ?>)</span></summary>
    <div class="isi-grup">
      <?php if ($terbuka): ?>
      <?= view('bersih/_grup_tabel', ['rows' => $barisBuka]) ?>
      <?php else: ?>
      <p class="kecil-teks" style="margin:0">Daftar pekerjaan dimuat saat panel dibuka. <a href="<?= base_url('bersih?buka=' . $gid) ?>">Muat langsung sebagai halaman biasa</a></p>
      <?php endif; ?>
    </div>
  </details>
  <?php endforeach; ?>
  <script>
  document.querySelectorAll('details[data-grup]').forEach(function (d) {
    d.addEventListener('toggle', function () {
      if (!d.open || d.dataset.termuat) return;
      d.dataset.termuat = '1';
      const wadah = d.querySelector('.isi-grup');
      fetch('<?= base_url('bersih/grup') ?>/' + d.dataset.grup, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.text(); })
        .then(function (html) {
          wadah.innerHTML = html;
          if (window.inisiasiPaginasi) window.inisiasiPaginasi(wadah);
        })
        .catch(function () {
          wadah.innerHTML = '<p class="kecil-teks">Gagal memuat daftar. <a href="<?= base_url('bersih') ?>?buka=' + d.dataset.grup + '">Coba muat sebagai halaman biasa</a>.</p>';
        });
    });
  });
  </script>
  <div class="aksi" style="justify-content:flex-start;gap:8px">
    <button type="submit" id="lanjut-bersih" disabled title="Centang dulu pekerjaan yang akan dibuang"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('keluar') ?></span> Lanjut Langkah 2</button>
    <a class="tombol abu" href="<?= base_url('impor') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('kembali') ?></span> Kembali ke Impor</a>
  </div>
</form>
<div class="panel zona-bahaya"><strong>Berhenti di sini?</strong> <span class="kecil-teks">Membatalkan tidak menghapus apa pun.</span> <form method="post" action="<?= base_url('bersih/batal') ?>" style="display:inline"><?= csrf_field() ?><button class="kecil bahaya-garis" type="submit"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('larang') ?></span> Batalkan Pembersihan</button></form></div>
<script>
(function(){var b=document.getElementById('lanjut-bersih');function cek(){b.disabled=!document.querySelector('input[name="pekerjaan[]"]:checked,input[name="pilih[]"]:checked,input[type="checkbox"][name$="[]"]:checked');b.title=b.disabled?'Centang dulu pekerjaan yang akan dibuang':'';}document.addEventListener('change',cek);cek();})();
</script>
<?php endif; ?>
