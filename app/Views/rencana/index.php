<div class="kartu-kpi">
  <div class="kpi"><?= ikonKpi('uang') ?><div class="label">Total Anggaran / Pagu (Rp)</div><div class="nilai"><?= $anggaran > 0 ? rp($anggaran) : 'Belum diatur' ?></div></div>
  <div class="kpi"><?= ikonKpi('centang') ?><div class="label">Belanja Terbayar (Rp)</div><div class="nilai"><?= rp($terbayar) ?></div></div>
  <div class="kpi"><?= ikonKpi('sisa') ?><div class="label">Sisa Pagu (Rp)</div><div class="nilai"><?= $sisa_pagu !== null ? rp($sisa_pagu) : '—' ?></div></div>
  <div class="kpi"><?= ikonKpi('gedung') ?><div class="label">Gedung Tercakup</div><div class="nilai"><?= count($semuaGedung ?? []) ?> gedung</div></div>
</div>
<div class="panel" aria-label="Alur rencana belanja">
  <strong>Alur kerja:</strong>
  <span class="lencana biru">1 Pilih pekerjaan</span> →
  <span class="lencana biru">2 Hitung kebutuhan</span> →
  <span class="lencana biru">3 Pilih bahan &amp; penyedia</span> →
  <span class="lencana hijau">4 Buat SPK</span>
</div>
<?php if ($anggaran > 0): $persen = min(100, $terbayar / $anggaran * 100); ?>
<details class="panel panel-lipat" data-lipat-id="rencana-kontrol-pagu-total-belanja-total-anggaran" open>
  <summary>Kontrol Pagu (Total Belanja ≤ Total Anggaran)</summary>

  <div class="bar<?= $persen > 90 ? '' : ' hijau' ?>" style="height:10px"><div style="width:<?= $persen ?>%;<?= $persen > 90 ? 'background:var(--ina-red-500,#f02d2d)' : '' ?>"></div></div>
  <p class="kecil-teks" style="margin-bottom:0">Terpakai <?= persen($persen) ?>%. Harga satuan belanja boleh melebihi harga dokumen perencana (selisihnya tampil di laporan); yang dikunci hanya total keseluruhan. Pembayaran yang menembus pagu akan ditahan aplikasi.</p>
</details>
<?php endif; ?>

<details class="panel panel-lipat" data-lipat-id="rencana-langkah-1-pilih-pekerjaan" open>
  <summary>Langkah 1 — Pilih Pekerjaan<?= tombol_info('modal-info-rencana-langkah1', 'Informasi langkah 1 — pilih pekerjaan') ?></summary>

  <form method="get" action="<?= base_url('rencana-belanja') ?>">
    <label style="display:inline-block;margin-bottom:10px">Tampilkan pekerjaan:
      <select data-select-cari name="gedung" onchange="this.form.submit()" style="width:auto;display:inline-block;margin-left:6px">
        <option value="0">Seluruh sekolah (gabungan gedung)</option>
        <?php foreach ($semuaGedung ?? [] as $gd): ?>
          <option value="<?= (int) $gd['id'] ?>"<?= $gedung_filter === (int) $gd['id'] ? ' selected' : '' ?>><?= esc($gd['nama']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <?php /* Tabel Langkah 1 dipertahankan manual: centang + isian volume per baris adalah inti alur hitung (form GET). */ ?>
    <?php $adaRealisasi = array_filter($daftar_pekerjaan, static fn ($x) => (float) ($x['realisasi'] ?? 0) > 0) !== []; ?>
    <table data-paginasi="25" data-cari="Cari pekerjaan…">
      <tr>
        <th style="width:34px"><input type="checkbox" id="centang-semua-pekerjaan" style="width:auto;margin:0" title="Centang semua pekerjaan"></th>
        <th>Gedung</th><th>Pekerjaan</th><th>Analisa</th>
        <th class="angka">Volume Berjalan</th><?php if ($adaRealisasi): ?><th class="angka">Realisasi</th><?php endif; ?><th class="angka">Sisa Volume</th>
        <th style="width:130px">Volume Rencana</th>
      </tr>
      <?php foreach ($daftar_pekerjaan as $p): $pid = (int) $p['id']; $terpilih = in_array($pid, $pilihan_ids ?? [], true); $bisa = ! empty($p['bisa_dipilih']); ?>
      <tr<?= $bisa ? '' : ' style="opacity:.55"' ?>>
        <td><input type="checkbox" name="pilih_pekerjaan[]" value="<?= $pid ?>"<?= $terpilih && $bisa ? ' checked' : '' ?><?= $bisa ? '' : ' disabled title="Realisasi sudah ' . persen((float) ($p['persen_realisasi'] ?? 100)) . '% (≥ 95%) — tidak bisa dipilih"' ?> style="width:auto;margin:0"></td>
        <td><?= esc($p['gedung_nama']) ?></td>
        <td><?= esc($p['nama']) ?><?php if (! $bisa): ?> <span class="lencana hijau" title="Sisa volume ≤ 5% — pekerjaan dianggap selesai dan diurutkan ke belakang">Selesai <?= persen((float) ($p['persen_realisasi'] ?? 100)) ?>%</span><?php endif; ?><?php if (! empty($p['bab'])): ?><br><span class="kecil-teks"><?= esc($p['bab']) ?></span><?php endif; ?></td>
        <td><?= esc($p['kode_analisa'] ?? '') ?><?php if (! empty($p['nama_analisa'])): ?><br><span class="kecil-teks"><?= esc($p['nama_analisa']) ?></span><?php endif; ?></td>
        <td class="angka"><?= des2((float) $p['volume_berjalan']) ?> <?= esc($p['satuan'] ?? '') ?></td>
        <?php if ($adaRealisasi): ?><td class="angka"><?= des2((float) $p['realisasi']) ?></td><?php endif; ?>
        <td class="angka"><b><?= des2((float) $p['sisa_volume']) ?></b></td>
        <td><input type="text" name="vol[<?= $pid ?>]" value="<?= esc(str_replace('.', ',', polos($terpilih ? ($vol_rencana[$pid] ?? $p['sisa_volume']) : $p['sisa_volume'], 4))) ?>" inputmode="decimal" style="margin:0"<?= $bisa ? '' : ' disabled' ?> aria-label="Volume rencana <?= esc($p['nama'], 'attr') ?>"></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:end;margin-top:12px">
      <label>Target hari kerja (untuk hitungan jumlah pekerja di Langkah 4)
        <input type="number" name="hari" min="1" value="<?= (int) $hari_kerja ?>" style="width:90px">
      </label>
      <div class="aksi"><button type="submit" class="tombol" name="hitung" value="1" title="Hitung Kebutuhan (Langkah 2–4)"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('putar') ?></span> Hitung Kebutuhan</button></div>
    </div>
  </form>
  <script>
  document.getElementById('centang-semua-pekerjaan').addEventListener('change', function () {
    document.querySelectorAll('input[name="pilih_pekerjaan[]"]:not(:disabled)').forEach(function (c) { c.checked = document.getElementById('centang-semua-pekerjaan').checked; });
  });
  </script>
</details>
<?= modal_info('modal-info-rencana-langkah1', 'Informasi Langkah 1 — Pilih Pekerjaan', '<p style="margin-top:0;text-align:left">Centang pekerjaan yang mau direncanakan belanjanya — boleh dari satu gedung atau gabungan beberapa gedung. Volume Rencana bawaan = sisa volume (volume berjalan − realisasi tercatat); silakan diubah bila belanja direncanakan bertahap. Hanya pekerjaan yang sisa volumenya masih lebih dari 5% yang bisa dipilih; pekerjaan yang realisasinya sudah 95% atau lebih dianggap selesai, tidak bisa dicentang, dan ditampilkan di urutan belakang.</p>') ?>

<?php if (empty($hasil)): ?>
<div class="panel">
  <p style="margin:0">Sesudah pekerjaan dicentang dan tombol <b>Hitung Kebutuhan</b> ditekan, di bawah ini akan muncul berturut-turut: <b>Langkah 2</b> analisa yang dipakai pekerjaan terpilih, <b>Langkah 3</b> kebutuhan bahannya, dan <b>Langkah 4</b> kebutuhan pekerja/tukangnya.</p>
</div>
<?php else: ?>

<details class="panel panel-lipat" data-lipat-id="rencana-langkah-2-analisa-dari-pekerjaan-terpilih">
  <summary>Langkah 2 — Analisa dari <?= (int) $hasil['jumlah_pekerjaan'] ?> Pekerjaan Terpilih</summary>

  <?php
  $barisAnalisa = [];
  $totalNilaiAnalisa = 0;
  foreach ($hasil['analisa'] as $a) {
      $totalNilaiAnalisa += (float) $a['nilai'];
      $barisAnalisa[] = ['sel' => [
          ['html' => '<a class="lencana abu" style="text-decoration:none" href="' . base_url('analisa/' . (int) $a['id']) . '">' . esc($a['kode']) . '</a>'],
          (string) $a['nama'],
          ['teks' => (string) (int) $a['pekerjaan'], 'angka' => true],
          ['teks' => des2((float) $a['volume']) . ' ' . ($a['satuan'] ?? ''), 'angka' => true],
          ['teks' => rp((float) $a['harga']), 'angka' => true],
          ['teks' => rp((float) $a['nilai']), 'angka' => true],
      ]];
  }
  $barisAnalisa[] = ['total' => [
      ['teks' => 'Total Nilai Analisa Pekerjaan Terpilih', 'colspan' => 5],
      ['teks' => rp($totalNilaiAnalisa), 'angka' => true],
  ], 'class' => 'total'];
  echo tabel_bantu([
      'cari' => 'Cari analisa…',
      'paginasi' => 25,
      'kolom' => [
          ['judul' => 'Kode'],
          ['judul' => 'Analisa'],
          ['judul' => 'Dipakai Pekerjaan', 'angka' => true],
          ['judul' => 'Total Volume Rencana', 'angka' => true],
          ['judul' => 'Harga AHSP', 'angka' => true],
          ['judul' => 'Nilai', 'angka' => true],
      ],
      'baris' => $barisAnalisa,
  ]);
  ?>
</details>

<details class="panel panel-lipat" data-lipat-id="rencana-langkah-3-kebutuhan-bahan-dari-pekerjaan-t">
  <summary>Langkah 3 — Kebutuhan Bahan dari Pekerjaan Terpilih<?= tombol_info('modal-info-rencana-langkah3', 'Informasi langkah 3 — kebutuhan bahan') ?></summary>

  <form method="post" action="<?= base_url('rencana-belanja/buat-spk') ?>">
    <?= csrf_field() ?>
    <?php foreach ($vol_rencana ?? [] as $pidK => $vK): ?>
    <input type="hidden" name="kerja[<?= (int) $pidK ?>]" value="<?= esc(polos($vK, 4)) ?>">
    <?php endforeach; ?>
    <input type="hidden" name="hari" value="<?= (int) ($hari_kerja ?? 6) ?>">
    <p style="margin:0 0 10px;display:flex;gap:14px;flex-wrap:wrap;align-items:center">
      <label>Penyedia untuk semua baris
        <select data-select-cari id="penyedia-semua-rb" style="margin:0">
          <option value="">— Belum dipilih —</option>
          <?php foreach ($penyedia ?? [] as $p): ?><option value="<?= (int) $p['id'] ?>"><?= esc($p['nama']) ?></option><?php endforeach; ?>
        </select>
      </label>
    </p>
    <?php /* Tabel Langkah 3 dipertahankan manual: centang + isian qty per baris adalah inti simpan buat-spk. */ ?>
    <table data-paginasi="25" data-cari="Cari bahan…">
      <tr><th style="width:34px"></th><th>Bahan</th><th class="angka">Kebutuhan</th><th class="angka">Sudah Dipesan</th><th class="angka">Sisa Kebutuhan</th><th class="angka">Harga Acuan</th><th class="angka">Nilai Sisa</th><th style="width:130px">Qty Rencana</th><th data-tanpa-urut style="width:165px">Aksi</th><th data-tanpa-urut>Penyedia</th></tr>
      <?php $totalSisa = 0; foreach ($hasil['kebutuhan']['tertaut'] as $b): $nilaiSisa = (float) $b['sisa'] * (float) $b['harga']; $totalSisa += $nilaiSisa; ?>
      <tr>
        <td><input type="checkbox" name="pilih[]" value="<?= (int) $b['bahan_id'] ?>"<?= $b['sisa'] > 0 ? ' checked' : '' ?> style="width:auto;margin:0"></td>
        <td><?= esc($b['kode']) ?> — <?= esc($b['nama']) ?><?= ! empty($b['dikonversi']) ? ' <span class="lencana kuning">dikonversi</span>' : '' ?><?= ! empty($b['satuan_beda']) ? ' <span class="lencana abu">satuan beda</span>' : '' ?><br><span class="kecil-teks">satuan: <?= esc($b['satuan']) ?></span></td>
        <td class="angka"><?= des2((float) $b['qty_butuh']) ?></td>
        <td class="angka"><?= des2((float) $b['dipesan']) ?></td>
        <td class="angka"><b><?= des2((float) $b['sisa']) ?></b></td>
        <td class="angka"><?= rp((float) $b['harga']) ?></td>
        <td class="angka"><?= rp($nilaiSisa) ?></td>
        <td><input type="text" name="qty[<?= (int) $b['bahan_id'] ?>]" value="<?= esc(str_replace('.', ',', polos($b['sisa'], 4))) ?>" inputmode="decimal" style="margin:0" aria-label="Qty rencana <?= esc($b['nama'], 'attr') ?>"></td>
        <td>
          <?php if (($b['analisa_pertama'] ?? 0) > 0): ?><a class="tombol kecil abu" href="<?= base_url('analisa/' . (int) $b['analisa_pertama']) ?>" title="Buka analisa sumber bahan ini"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('mata') ?></span> Analisa</a> <?php endif; ?>
          <button type="submit" class="tombol kecil bahaya-garis" form="hapus-rencana-bahan-<?= (int) $b['bahan_id'] ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Hapus</button>
        </td>
        <td><select data-select-cari class="penyedia-baris-rb" name="penyedia[<?= (int) $b['bahan_id'] ?>]" style="margin:0">
          <option value="">— Belum dipilih —</option>
          <?php foreach ($penyedia ?? [] as $p): ?><option value="<?= (int) $p['id'] ?>"><?= esc($p['nama']) ?></option><?php endforeach; ?>
        </select></td>
      </tr>
      <?php endforeach; ?>
      <tr class="total"><td colspan="6">Total Nilai Sisa Kebutuhan</td><td class="angka"><?= rp($totalSisa) ?></td><td></td><td></td><td></td></tr>
    </table>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-3" style="margin-top:14px">
      <label>Gedung tujuan SPK
        <select data-select-cari name="gedung_id">
          <option value="">— umum —</option>
          <?php foreach ($semuaGedung ?? [] as $gd): ?>
            <option value="<?= (int) $gd['id'] ?>"<?= $gedung_filter === (int) $gd['id'] ? ' selected' : '' ?>><?= esc($gd['nama']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <div class="aksi"><button type="submit" title="Buat SPK dari Pilihan" aria-label="Buat SPK dari Pilihan"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Buat SPK</button></div>
    </div>
    <p class="kecil-teks">SPK dibuat dengan nomor berikutnya (berurutan bila lebih dari satu), tanggal hari ini, dan harga acuan saat ini. Jumlah rencana bawaan = sisa kebutuhan; silakan sesuaikan (mis. dibeli bertahap).</p>
  </form>
  <script>
  (function () {
    var master = document.getElementById('penyedia-semua-rb');
    if (!master) return;
    master.addEventListener('change', function () {
      document.querySelectorAll('select.penyedia-baris-rb').forEach(function (s) {
        s.value = master.value;
        s.dispatchEvent(new Event('change', { bubbles: true }));
        if (typeof window.perbaruiSelectCari === 'function') window.perbaruiSelectCari(s);
      });
    });
  })();
  </script>
  <?php foreach ($hasil['kebutuhan']['tertaut'] as $b): ?>
  <form id="hapus-rencana-bahan-<?= (int) $b['bahan_id'] ?>" method="post" action="<?= base_url('rencana-belanja/hapus-bahan/' . (int) $b['bahan_id']) ?>" data-konfirmasi="Hapus bahan <?= esc($b['nama']) ?> dari rencana belanja? Bahan ini berasal dari <?= (int) ($b['komponen_dari'] ?? 0) ?> komponen di <?= (int) ($b['analisa_dari'] ?? 0) ?> analisa — komponennya akan dihapus dari modul Analisa sehingga bahan hilang dari kebutuhan SEMUA gedung. SPK yang sudah terlanjur memakai bahan ini tidak berubah, dan penghapusan dapat dipulihkan lewat Pemeliharaan Database (Sampah)." hidden>
    <?= csrf_field() ?>
  </form>
  <?php endforeach; ?>
  <?php if (! empty($hasil['kebutuhan']['tak_tertaut'])): ?>
  <p class="kecil-teks" style="margin-bottom:0">Komponen bahan yang belum tertaut ke master bahan (belum bisa direncanakan belanjanya): <?php $tt = []; foreach ($hasil['kebutuhan']['tak_tertaut'] as $nama => $q) { $tt[] = esc($nama) . ' (' . des2((float) $q) . ')'; } echo implode(', ', $tt); ?>. Tautkan dari tab Kebutuhan Bahan pada halaman <a href="<?= base_url('gedung') ?>">Gedung</a> — panel Komponen Belum Tertaut ada di sana.</p>
  <?php endif; ?>
</details>
<?= modal_info('modal-info-rencana-langkah3', 'Informasi Langkah 3 — Kebutuhan Bahan', '<p style="margin-top:0;text-align:left">Satu SPK dibuat per penyedia (bahan sejenis tergabung satu baris per SPK); peruntukan per pekerjaan tercatat otomatis di setiap SPK dan catatan tenaga Langkah 4 di SPK pertama. Pilih penyedia per baris bahan; &quot;Penyedia untuk semua&quot; mengisi semua baris sekaligus.</p>') ?>

<details class="panel panel-lipat" data-lipat-id="rencana-langkah-4-kebutuhan-pekerja-dari-pekerjaan">
  <summary>Langkah 4 — Kebutuhan Pekerja dari Pekerjaan Terpilih</summary>

  <?php
  $barisUpah = [];
  $totalUpah = 0;
  $totalPekerja = 0;
  foreach ($hasil['upah'] as $u) {
      $totalUpah += (float) $u['nilai'];
      $totalPekerja += (int) $u['jumlah_pekerja'];
      $barisUpah[] = ['sel' => [
          (string) $u['jenis'],
          ['teks' => des2((float) $u['orang_hari']), 'angka' => true],
          ['teks' => rp((float) $u['tarif']), 'angka' => true],
          ['teks' => rp((float) $u['nilai']), 'angka' => true],
          ['html' => '<b>' . (int) $u['jumlah_pekerja'] . ' orang</b>', 'angka' => true],
      ]];
  }
  $barisUpah[] = ['total' => [
      ['teks' => 'Total Nilai Kebutuhan Upah', 'colspan' => 3],
      ['teks' => rp($totalUpah), 'angka' => true],
      ['teks' => $totalPekerja . ' orang', 'angka' => true],
  ], 'class' => 'total'];
  echo tabel_bantu([
      'cari' => 'Cari jenis tenaga…',
      'paginasi' => 25,
      'kolom' => [
          ['judul' => 'Jenis Tenaga'],
          ['judul' => 'Kebutuhan (OH)', 'angka' => true],
          ['judul' => 'Tarif / OH', 'angka' => true],
          ['judul' => 'Nilai Kebutuhan', 'angka' => true],
          ['judul' => 'Jumlah Pekerja Dibutuhkan', 'angka' => true],
      ],
      'baris' => $barisUpah,
  ]);
  ?>
  <p class="kecil-teks">Jumlah pekerja dihitung dari kebutuhan OH dibagi target hari kerja (<?= (int) $hari_kerja ?> hari, diatur di Langkah 1) dan dibulatkan ke atas — itulah jumlah orang per jenis tenaga yang perlu disiapkan bila pekerjaan terpilih mau diselesaikan dalam target hari itu. Pembayaran upah dicatat per gedung di menu <a href="<?= base_url('upah') ?>">Pembayaran Upah</a> dan ikut terhitung dalam kontrol pagu.</p>
</details>
<?php endif; ?>
