<?php $num = static fn ($n) => des2((float) $n); ?>
<div class="panel">
  <h2 style="margin-top:0">Pratinjau SPK Gabungan<?= tombol_info('modal-info-pratinjau-spk-gabungan', 'Informasi pratinjau SPK gabungan') ?></h2>
  <p class="kecil-teks">Dari <?= count($rencana) ?> rencana mingguan:
    <?= implode('; ', array_map(static function ($r) { $label = labelPemenuhanRencana($r['pemenuhan'] ?? null); return '<strong>' . esc($r['gedung_nama']) . '</strong> (' . esc(tgl($r['minggu_mulai'])) . ') <span class="lencana ' . $label['kelas'] . '">' . esc($label['teks']) . '</span>'; }, $rencana)) ?>.
    Jumlah beli dihitung dari <strong>sisa kebutuhan</strong> (kebutuhan − bahan keluar yang sudah dialokasikan), jadi bahan yang sudah keluar tidak dipesan dobel. Jumlah beli boleh disesuaikan per baris. Baris dengan jumlah 0 tidak ikut dibuatkan SPK.</p>
  <?= modal_info('modal-info-pratinjau-spk-gabungan', 'Informasi Pratinjau SPK Gabungan', '<p style="margin-top:0;text-align:left">Centang bahan yang akan dibuatkan SPK (satu centang berlaku untuk semua gedung bahan itu). Terbentuk <strong>satu SPK</strong> berisi bahan tercentang (bahan yang sama tergabung lintas gedung menjadi satu baris), <strong>tanpa penyedia</strong> — penyedia bisa berbeda-beda, jadi dilengkapi belakangan di rincian SPK. Peruntukan per pekerjaan dan kebutuhan tenaga gabungan tercatat otomatis di SPK itu.</p>') ?>
  <form method="post" action="<?= base_url('rencana-mingguan/gabung-buat') ?>">
    <?= csrf_field() ?>
    <?php foreach ($rencana as $r): ?><input type="hidden" name="ids[]" value="<?= (int) $r['id'] ?>"><?php endforeach; ?>
    <p style="margin:0 0 10px">
      <label>Hari kerja target <input type="text" name="hari" value="6" style="width:60px;margin:0;text-align:right"></label>
    </p>
    <?php /* Tabel pratinjau dipertahankan manual: isian jumlah beli per baris (bahan x gedung) adalah inti simpan gabung-buat. */ ?>
    <div class="bungkus-tabel"><table class="satu-baris" data-paginasi="25" data-cari="Cari bahan…">
      <tr><th data-tanpa-urut>Pilih</th><th>Bahan</th><th>Gedung Tujuan</th><th class="angka">Kebutuhan Gedung Ini</th><th class="angka">Sudah Keluar</th><th class="angka">Sisa Kebutuhan</th><th class="angka">Stok + Berjalan (se-sekolah)</th><th class="angka">Jumlah Beli</th><th class="angka">Harga Acuan</th><th class="angka">Nilai</th></tr>
      <?php $sudahPilih = []; foreach ($baris as $b): ?>
      <tr data-bahan="<?= (int) $b['bahan_id'] ?>" data-harga="<?= esc(number_format((float) $b['harga'], 2, '.', '')) ?>">
        <td><?php if (! isset($sudahPilih[(int) $b['bahan_id']])): $sudahPilih[(int) $b['bahan_id']] = true; ?>
          <input type="checkbox" class="pilih-bahan-gabung" name="bahan_terpilih[<?= (int) $b['bahan_id'] ?>]" value="1" checked aria-label="Pilih bahan <?= esc($b['nama']) ?> untuk SPK">
        <?php else: ?><span class="kecil-teks">↳ sama dengan baris di atas</span><?php endif; ?></td>
        <td><strong><?= esc($b['kode']) ?></strong> — <?= esc($b['nama']) ?> (<?= esc($b['satuan'] ?? '') ?>)</td>
        <td><?= esc($gedung_nama[$b['gedung_id']] ?? '') ?></td>
        <td class="angka"><?= $num($b['kotor']) ?></td>
        <td class="angka"><?= $num($b['terpenuhi'] ?? 0) ?></td>
        <td class="angka"><?= $num($b['sisa'] ?? $b['kotor']) ?></td>
        <td class="angka"><?= $num($b['stok'] + $b['berjalan']) ?></td>
        <td class="angka"><input type="text" class="qty-baris-gabung" name="qty[<?= (int) $b['bahan_id'] ?>][<?= (int) $b['gedung_id'] ?>]" value="<?= esc(number_format((float) $b['qty'], 2, '.', '')) ?>" style="width:100px;text-align:right" inputmode="decimal" aria-label="Jumlah beli <?= esc($b['nama']) ?> untuk <?= esc($gedung_nama[$b['gedung_id']] ?? '') ?>"></td>
        <td class="angka"><?= rp($b['harga']) ?></td>
        <td class="angka nilai-baris-gabung"><?= rp($b['nilai']) ?></td>
      </tr>
      <?php endforeach; ?>
      <tr class="total"><td colspan="9"><strong>Total nilai SPK gabungan</strong></td><td class="angka"><strong id="total-gabung"><?= rp($total) ?></strong></td></tr>
    </table></div>
    <p style="margin:10px 0 0"><button type="submit" class="tombol" id="buat-spk-gabung" title="Buat SPK dari Gabungan Ini" aria-label="Buat SPK dari Gabungan Ini"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Buat SPK</button>
    <a class="tombol abu" href="<?= base_url('rencana-mingguan/gabung') ?>" title="Ubah Pilihan Rencana" aria-label="Ubah Pilihan Rencana"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('pensil') ?></span> Ubah Pilihan</a></p>
  </form>
  <script>
  (function () {
    var tombol = document.getElementById('buat-spk-gabung');
    var totalEl = document.getElementById('total-gabung');
    if (!tombol || !totalEl) return;
    function rupiah(n) {
      return Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }
    function hitungUlang() {
      var tercentang = {};
      document.querySelectorAll('input.pilih-bahan-gabung').forEach(function (c) {
        tercentang[c.name.match(/\[(\d+)\]/)[1]] = c.checked;
      });
      var total = 0;
      var adaTerpilih = false;
      document.querySelectorAll('tr[data-bahan]').forEach(function (tr) {
        var qtyEl = tr.querySelector('input.qty-baris-gabung');
        var nilaiEl = tr.querySelector('.nilai-baris-gabung');
        var qty = parseFloat(String(qtyEl.value).replace(',', '.')) || 0;
        var nilai = qty * (parseFloat(tr.getAttribute('data-harga')) || 0);
        if (nilaiEl) nilaiEl.textContent = rupiah(nilai);
        if (tercentang[tr.getAttribute('data-bahan')]) {
          total += nilai;
          adaTerpilih = true;
        }
      });
      totalEl.textContent = rupiah(total);
      tombol.disabled = !adaTerpilih;
    }
    document.querySelectorAll('input.pilih-bahan-gabung').forEach(function (c) {
      c.addEventListener('change', hitungUlang);
    });
    document.querySelectorAll('input.qty-baris-gabung').forEach(function (q) {
      q.addEventListener('input', hitungUlang);
    });
    hitungUlang();
  })();
  </script>
  <p class="kecil-teks">Bahan yang sama dari beberapa gedung digabungkan menjadi satu baris rincian di SPK; peruntukan per pekerjaan/gedungnya tetap tercatat di SPK untuk audit dan keluar-masuk material. SPK terbentuk tanpa gedung tunggal (gabungan) bila mencakup lebih dari satu gedung.</p>
</div>
