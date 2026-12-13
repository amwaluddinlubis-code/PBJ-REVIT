<?php

$qty = static fn ($n) => vol((float) $n, 2);
?>
<p style="margin:0 0 10px"><a href="<?= base_url('rencana-mingguan') ?>">← Semua Rencana Mingguan</a></p>
<div class="panel">
  <h2 style="margin-top:0">Rencana Mingguan — <?= esc($gedung['nama'] ?? '') ?></h2>
  <p class="kecil-teks" style="margin-top:0">Minggu <?= esc(tgl($r['minggu_mulai'])) ?> – <?= esc(tgl($r['minggu_mulai'] . ' +6 days')) ?><?= ! empty($r['keterangan']) ? ' · ' . esc($r['keterangan']) : '' ?>. Isi volume yang ditargetkan selesai minggu ini, lalu daftar belanja bersih terhitung di bawah.</p>

  <?php if (! empty($adaKurva)): ?>
  <form method="post" action="<?= base_url('rencana-mingguan/' . $r['id'] . '/target-kurva') ?>" data-konfirmasi="Isi target otomatis dari rencana Kurva S resmi? Target per bab dihitung dari rencana kumulatif dokumen s.d. minggu kalender tanggal mulai rencana ini, dikurangi realisasi yang sudah tercatat (mengejar ketertinggalan), lalu dibagi ke pekerjaan menurut sisa nilainya. Target yang sudah terisi pada pekerjaan di bab terpetakan akan diganti; pekerjaan lain tidak diubah." data-konfirmasi-judul="Ambil Target dari Kurva S" data-konfirmasi-tombol="Ya, Isi Target" style="margin:0 0 12px">
    <?= csrf_field() ?>
    <button type="submit" class="tombol abu" title="Ambil Target dari Kurva S" aria-label="Ambil Target dari Kurva S"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('unduh') ?></span> Ambil Kurva S</button>
    <span class="kecil-teks">Mengisi target dari jadwal resmi perencana untuk minggu kalender yang memuat tanggal mulai di atas.</span>
  </form>
  <?php endif; ?>

  <form method="post" action="<?= base_url('rencana-mingguan/' . $r['id'] . '/target') ?>">
    <?= csrf_field() ?>
    <?php /* Tabel target dipertahankan manual: isian target per baris adalah inti simpan target mingguan. */ ?>
    <div class="bungkus-tabel"><table class="satu-baris" data-paginasi="25" data-cari="Cari pekerjaan…">
      <tr><th>Pekerjaan</th><th>Analisa</th><th class="angka">Volume Berjalan</th><th class="angka">Sudah Realisasi</th><th class="angka">Sisa</th><th class="angka" data-tanpa-urut>Target Minggu Ini</th></tr>
      <?php foreach ($pekerjaan as $p): $sisa = max(0, (float) $p['vol_berjalan'] - (float) $p['terealisasi']); ?>
      <tr>
        <td class="potong" title="<?= esc($p['nama']) ?>"><?= esc($p['bab'] ? $p['bab'] . ' — ' : '') ?><?= esc($p['nama']) ?></td>
        <td><?= esc($p['kode_analisa'] ?? '-') ?></td>
        <td class="angka"><?= $qty($p['vol_berjalan']) ?> <?= esc($p['satuan'] ?? '') ?></td>
        <td class="angka"><?= $qty($p['terealisasi']) ?></td>
        <td class="angka"><?= $qty($sisa) ?></td>
        <td class="angka"><input type="text" name="target[<?= (int) $p['id'] ?>]" value="<?= $p['target'] !== null ? esc(polos($p['target'], 4)) : '' ?>" placeholder="0" style="width:100px;margin:0;text-align:right"></td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <p style="margin-top:10px"><button type="submit" class="tombol" title="Simpan Target &amp; Hitung Belanja" aria-label="Simpan Target &amp; Hitung Belanja"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('simpan') ?></span> Simpan Target</button></p>
  </form>
</div>

<?= $this->include('rencana_mingguan/_panel_pemenuhan') ?>
<?= $this->include('rencana_mingguan/_modal_rincian_pemenuhan') ?>

<?php if ($bahan !== []): ?>
<div class="panel">
  <h2 style="margin-top:0">Daftar Belanja Bersih Minggu Ini<?= tombol_info('modal-info-daftar-belanja-bersih', 'Informasi daftar belanja bersih') ?></h2>
  <?= modal_info('modal-info-daftar-belanja-bersih', 'Informasi Daftar Belanja Bersih', '<p style="margin-top:0;text-align:left">Perlu Beli = sisa kebutuhan (kebutuhan dari target − bahan keluar yang sudah dialokasikan ke rencana ini) − stok tersedia (sudah di-BAST dikurangi yang sudah keluar) − pesanan berjalan (SPK yang belum di-BAST), agar bahan yang sudah keluar tidak dipesan dobel. Jumlah beli boleh diubah sebelum dibuatkan SPK. Estimasi total belanja bersih: <strong>' . rp($total_bersih) . '</strong> · sisa pagu sekolah saat ini: <strong>' . rp($sisa_pagu) . '</strong>.</p>') ?>
  <form method="post" action="<?= base_url('rencana-mingguan/' . $r['id'] . '/buat-spk') ?>">
    <?= csrf_field() ?>
    <p class="kecil-teks" style="margin-top:0">Satu SPK dibuat per penyedia (bahan sejenis tergabung satu baris per SPK); peruntukan per pekerjaan tercatat otomatis di setiap SPK dan kebutuhan tenaga kerja di SPK pertama. Pilih penyedia per baris bahan; pilihan &quot;Penyedia untuk semua&quot; mengisi semua baris sekaligus.</p>
    <p style="margin:0 0 10px;display:flex;gap:14px;flex-wrap:wrap;align-items:center">
      <label>Penyedia untuk semua baris
        <select data-select-cari id="penyedia-semua-rm" style="margin:0">
          <option value="">— Belum dipilih —</option>
          <?php foreach ($penyedia as $p): ?><option value="<?= (int) $p['id'] ?>"><?= esc($p['nama']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Hari kerja target <input type="text" name="hari" value="6" style="width:60px;margin:0;text-align:right"></label>
    </p>
    <?php /* Tabel belanja bersih dipertahankan manual: centang + isian jumlah beli per baris adalah inti simpan buat-spk. */ ?>
    <div class="bungkus-tabel"><table class="satu-baris" data-paginasi="25" data-cari="Cari bahan…">
      <tr><th data-tanpa-urut>Beli</th><th>Bahan</th><th>Satuan</th><th class="angka">Kebutuhan</th><th class="angka">Sudah Keluar</th><th class="angka">Sisa Kebutuhan</th><th class="angka">Stok Tersedia</th><th class="angka">Dalam Pesanan</th><th class="angka" data-tanpa-urut>Jumlah Beli</th><th class="angka">Harga Acuan</th><th class="angka">Nilai</th><th data-tanpa-urut>Penyedia</th></tr>
      <?php foreach ($bahan as $b): ?>
      <tr>
        <td><input type="checkbox" name="pilih[]" value="<?= (int) $b['bahan_id'] ?>"<?= $b['bersih'] > 0 ? ' checked' : '' ?>></td>
        <td class="potong" title="<?= esc($b['nama']) ?>"><strong><?= esc($b['kode']) ?></strong> <?= esc($b['nama']) ?><?php if (($b['analisa_pertama'] ?? 0) > 0): ?> <a class="tombol kecil abu" href="<?= base_url('analisa/' . (int) $b['analisa_pertama']) ?>" title="Buka analisa sumber bahan ini"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('mata') ?></span> Analisa</a><?php endif; ?></td>
        <td><?= esc($b['satuan'] ?? '') ?></td>
        <td class="angka"><?= $qty($b['kotor']) ?></td>
        <td class="angka"><?= $qty($b['terpenuhi'] ?? 0) ?></td>
        <td class="angka"><?= $qty($b['sisa'] ?? $b['kotor']) ?></td>
        <td class="angka"><?= $qty($b['stok']) ?></td>
        <td class="angka"><?= $qty($b['berjalan']) ?></td>
        <td class="angka"><input type="text" name="qty[<?= (int) $b['bahan_id'] ?>]" value="<?= esc(polos($b['bersih'], 4)) ?>" style="width:100px;margin:0;text-align:right"></td>
        <td class="angka"><?= rp($b['harga']) ?></td>
        <td class="angka"><?= rp($b['nilai']) ?></td>
        <td><select data-select-cari class="penyedia-baris-rm" name="penyedia[<?= (int) $b['bahan_id'] ?>]" style="margin:0">
          <option value="">— Belum dipilih —</option>
          <?php foreach ($penyedia as $p): ?><option value="<?= (int) $p['id'] ?>"><?= esc($p['nama']) ?></option><?php endforeach; ?>
        </select></td>
      </tr>
      <?php endforeach; ?>
      <tr class="baris-total"><td colspan="10"><strong>Total estimasi belanja bersih</strong></td><td class="angka"><strong><?= rp($total_bersih) ?></strong></td><td></td></tr>
    </table></div>
    <p style="margin-top:10px"><button type="submit" class="tombol" title="Buat SPK dari Daftar Ini" aria-label="Buat SPK dari Daftar Ini"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Buat SPK</button></p>
  </form>
  <script>
  (function () {
    var master = document.getElementById('penyedia-semua-rm');
    if (!master) return;
    master.addEventListener('change', function () {
      document.querySelectorAll('select.penyedia-baris-rm').forEach(function (s) {
        s.value = master.value;
        s.dispatchEvent(new Event('change', { bubbles: true }));
        if (typeof window.perbaruiSelectCari === 'function') window.perbaruiSelectCari(s);
      });
    });
  })();
  </script>
</div>
<?php endif; ?>

<?php if ($upah !== []): ?>
<div class="panel">
  <h2 style="margin-top:0">Kebutuhan Upah Minggu Ini</h2>
  <div class="bungkus-tabel"><?php
  $barisUpahRm = [];
  foreach ($upah as $u) {
      $barisUpahRm[] = ['sel' => [
          (string) $u['nama'],
          ['teks' => $qty($u['oh']), 'angka' => true],
          ['teks' => rp($u['nilai']), 'angka' => true],
      ]];
  }
  $barisUpahRm[] = ['total' => [
      ['html' => '<strong>Total perkiraan upah</strong>'],
      '',
      ['html' => '<strong>' . rp($total_upah) . '</strong>', 'angka' => true],
  ]];
  echo tabel_bantu([
      'class' => 'satu-baris',
      'kolom' => [
          ['judul' => 'Jenis Tenaga'],
          ['judul' => 'Kebutuhan (Oh)', 'angka' => true],
          ['judul' => 'Perkiraan Nilai', 'angka' => true],
      ],
      'baris' => $barisUpahRm,
  ]);
  ?></div>
  <p class="kecil-teks">Oh = orang-hari. Bagi kebutuhan Oh dengan jumlah hari kerja untuk memperkirakan jumlah tukang/pekerja yang perlu hadir setiap hari. Kebutuhan ini otomatis tercatat sebagai catatan tenaga kerja pada SPK pertama saat SPK dibuat dari daftar belanja di atas (target hari kerja diisi pada form Buat SPK).</p>
</div>
<?php endif; ?>
