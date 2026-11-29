<?php $num = static fn ($n) => number_format((float) $n, 2, ',', '.'); ?>
<div class="panel">
  <h2 style="margin-top:0">Pratinjau SPK Gabungan</h2>
  <p class="kecil-teks">Dari <?= count($rencana) ?> rencana mingguan:
    <?= implode('; ', array_map(static fn ($r) => '<strong>' . esc($r['gedung_nama']) . '</strong> (' . esc(tgl($r['minggu_mulai'])) . ')', $rencana)) ?>.
    Jumlah beli boleh disesuaikan per baris. Baris dengan jumlah 0 tidak ikut dibuatkan SPK.</p>
  <p class="kecil-teks">Dua jenis SPK (keputusan 29 Nov 2026): satu <strong>SPK Pengingat</strong> internal berisi bahan yang sama tergabung lintas gedung + peruntukan per pekerjaan + kebutuhan tenaga gabungan, dan satu <strong>SPK Penyedia</strong> per penyedia (baris bahan tergabung bersih, tanpa peruntukan gedung). Penyedia dipilih per bahan (satu pilihan berlaku untuk semua gedung bahan itu); &quot;Penyedia untuk semua&quot; mengisi semua bahan sekaligus.</p>
  <form method="post" action="<?= base_url('rencana-mingguan/gabung-buat') ?>">
    <?= csrf_field() ?>
    <?php foreach ($rencana as $r): ?><input type="hidden" name="ids[]" value="<?= (int) $r['id'] ?>"><?php endforeach; ?>
    <p style="margin:0 0 10px;display:flex;gap:14px;flex-wrap:wrap;align-items:center">
      <label>Penyedia untuk semua bahan
        <select data-select-cari id="penyedia-semua-gabung" style="margin:0">
          <option value="">— Belum dipilih —</option>
          <?php foreach ($penyedia as $p): ?><option value="<?= (int) $p['id'] ?>"><?= esc($p['nama']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label><input type="checkbox" name="buat_pengingat" value="1" checked> Buat juga SPK Pengingat</label>
      <label>Hari kerja target <input type="text" name="hari" value="6" style="width:60px;margin:0;text-align:right"></label>
    </p>
    <?php /* Tabel pratinjau dipertahankan manual: isian jumlah beli per baris (bahan x gedung) adalah inti simpan gabung-buat. */ ?>
    <div class="bungkus-tabel"><table class="satu-baris" data-cari="Cari bahan…">
      <tr><th>Bahan</th><th>Gedung Tujuan</th><th class="angka">Kebutuhan Gedung Ini</th><th class="angka">Stok + Berjalan (se-sekolah)</th><th class="angka">Jumlah Beli</th><th class="angka">Harga Acuan</th><th class="angka">Nilai</th><th data-tanpa-urut>Penyedia</th></tr>
      <?php $sudahPenyedia = []; foreach ($baris as $b): ?>
      <tr>
        <td><strong><?= esc($b['kode']) ?></strong> — <?= esc($b['nama']) ?> (<?= esc($b['satuan'] ?? '') ?>)</td>
        <td><?= esc($gedung_nama[$b['gedung_id']] ?? '') ?></td>
        <td class="angka"><?= $num($b['kotor']) ?></td>
        <td class="angka"><?= $num($b['stok'] + $b['berjalan']) ?></td>
        <td class="angka"><input type="text" name="qty[<?= (int) $b['bahan_id'] ?>][<?= (int) $b['gedung_id'] ?>]" value="<?= esc(number_format((float) $b['qty'], 2, '.', '')) ?>" style="width:100px;text-align:right" inputmode="decimal" aria-label="Jumlah beli <?= esc($b['nama']) ?> untuk <?= esc($gedung_nama[$b['gedung_id']] ?? '') ?>"></td>
        <td class="angka"><?= rp($b['harga']) ?></td>
        <td class="angka"><?= rp($b['nilai']) ?></td>
        <td><?php if (! isset($sudahPenyedia[(int) $b['bahan_id']])): $sudahPenyedia[(int) $b['bahan_id']] = true; ?>
          <select data-select-cari class="penyedia-baris-gabung" name="penyedia[<?= (int) $b['bahan_id'] ?>]" style="margin:0">
            <option value="">— Belum dipilih —</option>
            <?php foreach ($penyedia as $p): ?><option value="<?= (int) $p['id'] ?>"><?= esc($p['nama']) ?></option><?php endforeach; ?>
          </select>
        <?php else: ?><span class="kecil-teks">↳ sama dengan baris di atas</span><?php endif; ?></td>
      </tr>
      <?php endforeach; ?>
      <tr class="total"><td colspan="6"><strong>Total nilai SPK gabungan</strong></td><td class="angka"><strong><?= rp($total) ?></strong></td><td></td></tr>
    </table></div>
    <p style="margin:10px 0 0"><button type="submit" class="tombol">Buat SPK dari Gabungan Ini</button>
    <a class="tombol abu" href="<?= base_url('rencana-mingguan/gabung') ?>">Ubah Pilihan Rencana</a></p>
  </form>
  <script>
  (function () {
    var master = document.getElementById('penyedia-semua-gabung');
    if (!master) return;
    master.addEventListener('change', function () {
      document.querySelectorAll('select.penyedia-baris-gabung').forEach(function (s) {
        s.value = master.value;
        s.dispatchEvent(new Event('change', { bubbles: true }));
        if (typeof window.perbaruiSelectCari === 'function') window.perbaruiSelectCari(s);
      });
    });
  })();
  </script>
  <p class="kecil-teks">Bahan yang sama dari beberapa gedung digabungkan menjadi satu baris rincian di setiap SPK; peruntukan per pekerjaan/gedungnya tetap tercatat di SPK Pengingat untuk audit dan keluar-masuk material. SPK terbentuk tanpa gedung tunggal (gabungan) bila mencakup lebih dari satu gedung.</p>
</div>
