<?php

$num = static fn ($n) => des2((float) $n);
$pct = static function ($n) {
    $s = polos($n, 4);
    return $s === '' || $s === '-0' ? '0' : str_replace('.', ',', $s);
};
?>
<?php if (($belum ?? null) !== null): ?>
<details class="panel panel-lipat" data-lipat-id="simulasi-simulasi-mingguan" open>
  <summary>Simulasi Mingguan</summary>

  <?php if ($belum === 'migrasi'): ?>
  <p>Tabel Kurva S belum tersedia. Jalankan lebih dulu <code>php spark migrate</code> di komputer server (migrasi Kurva S &amp; Simulasi), lalu buka lagi halaman ini.</p>
  <?php else: ?>
  <p>Rencana Kurva S resmi belum diimpor untuk sekolah ini, jadi simulasi belum dapat dihitung. Impor dulu berkas JSON Time Schedule perencana di halaman <a href="<?= base_url('kurva-s') ?>">Kurva S</a>, lalu kembali ke sini.</p>
  <?php endif; ?>
</details>
<?php else: ?>
<details class="panel panel-lipat" data-lipat-id="simulasi-simulasi-mingguan-cara-kerja">
  <summary>Simulasi Mingguan — Cara Kerja<?= tombol_info('modal-info-simulasi-cara-kerja', 'Cara kerja simulasi mingguan') ?></summary>
</details>
<?= modal_info('modal-info-simulasi-cara-kerja', 'Cara Kerja Simulasi Mingguan', '<p style="margin-top:0;text-align:left">Isi <strong>bobot realisasi tiap minggu per gedung</strong> (persen terhadap total proyek ' . rp($total_proyek) . ', satuan yang sama dengan Kurva S), simpan, dan simulasi di bawah terhitung ulang: realisasi disebar ke bab mengikuti pola Kurva S minggu itu, sisa volume tiap bab dijadwalkan ulang ke minggu berikutnya mengikuti pola babnya, lalu kebutuhan bahan &amp; pekerja dihitung dengan mesin <a href="' . base_url('rencana-belanja') . '">Rencana Belanja</a>. Minggu terakhir yang terisi dianggap minggu berjalan (sekarang minggu ke-<strong>' . (int) $berjalan . '</strong>). Kosongkan sel untuk menganggap minggu itu belum ada realisasi.</p>') ?>

<details class="panel panel-lipat" data-lipat-id="simulasi-1-realisasi-mingguan-masukan">
  <summary>1. Realisasi Mingguan (Masukan)</summary>

  <form method="post" action="<?= base_url('simulasi/simpan') ?>">
    <?= csrf_field() ?>
    <?php /* Grid realisasi dipertahankan manual: matriks isian minggu x gedung adalah inti simpan simulasi. */ ?>
    <div class="bungkus-tabel"><table data-paginasi="25">
      <tr><th>Minggu</th><th>Tanggal</th>
      <?php foreach ($gedung as $g): ?><th class="angka"><?= esc($g['nama']) ?> (%)</th><?php endforeach; ?>
      </tr>
      <?php foreach ($kalender as $km): $ke = (int) $km['minggu_ke']; ?>
      <tr>
        <td><strong><?= $ke ?></strong></td>
        <td><?= esc(tgl($km['tanggal_mulai'])) ?> – <?= esc(tgl($km['tanggal_selesai'])) ?></td>
        <?php foreach ($gedung as $gid => $g): ?>
        <td class="angka"><span class="isian-persen"><input type="text" name="realisasi[<?= $ke ?>][<?= (int) $gid ?>]" value="<?= isset($input[$ke][(int) $gid]) ? esc($pct($input[$ke][(int) $gid])) : '' ?>" placeholder="0" inputmode="decimal" aria-label="Realisasi persen minggu <?= $ke ?> <?= esc($g['nama']) ?>"><span aria-hidden="true">%</span></span></td>
        <?php endforeach; ?>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <p style="margin:10px 0 0"><button type="submit" class="tombol" title="Simpan &amp; Generate Ulang Simulasi"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('putar') ?></span> Simpan &amp; Ulangi</button></p>
  </form>
</details>

<details class="panel panel-lipat" data-lipat-id="simulasi-2-kedudukan-per-gedung-s-d-minggu-berjalan">
  <summary>2. Kedudukan per Gedung s.d. Minggu Berjalan (ke-<?= (int) $berjalan ?>)</summary>

  <div class="bungkus-tabel"><?php
  $barisKedudukan = [];
  foreach ($ringkas as $r) {
      $sel = $r['realisasi_kum'] - $r['rencana_kum'];
      $barisKedudukan[] = ['sel' => [
          ['html' => '<strong>' . esc($r['nama']) . '</strong>'],
          ['teks' => $pct($r['bobot_total']) . '%', 'angka' => true],
          ['teks' => $pct($r['rencana_kum']) . '%', 'angka' => true],
          ['teks' => $pct($r['realisasi_kum']) . '%', 'angka' => true],
          ['teks' => ($sel >= 0 ? '+' : '') . $pct($sel) . '%', 'angka' => true],
          $berjalan === 0 ? 'Belum ada realisasi dimasukkan' : ($sel >= 0.005 ? 'Lebih cepat dari rencana' : ($sel <= -0.005 ? 'Tertinggal dari rencana — sisa pekerjaan digeser & dikejar pada minggu berikutnya' : 'Sesuai rencana')),
      ]];
  }
  echo tabel_bantu([
      'kolom' => [
          ['judul' => 'Gedung'],
          ['judul' => 'Bobot Gedung', 'angka' => true],
          ['judul' => 'Rencana Kumulatif', 'angka' => true],
          ['judul' => 'Realisasi Kumulatif', 'angka' => true],
          ['judul' => 'Selisih', 'angka' => true],
          ['judul' => 'Keterangan'],
      ],
      'baris' => $barisKedudukan,
  ]);
  ?></div>
</details>

<?php $totalBobot = array_sum(array_column($ringkas, 'bobot_total')); if (abs($totalBobot - 100) > 0.05): ?>
<div class="panel peringatan-kuning" role="alert"><strong>Bobot gedung total <?= $pct($totalBobot) ?>%, bukan 100%.</strong> Selisih <?= $pct(abs(100 - $totalBobot)) ?>% kemungkinan biaya non-BOQ (persiapan/manajemen/perabot) atau bobot Kurva S belum lengkap — periksa impor Kurva S sebelum memakai simulasi untuk keputusan belanja.</div>
<?php endif; ?>

<details class="panel panel-lipat" data-lipat-id="simulasi-3-ringkasan-mingguan">
  <summary>3. Ringkasan Mingguan</summary>

  <div class="bungkus-tabel"><?php
  $barisRingkas = [];
  foreach ($hasil as $h) {
      $nb = array_sum(array_column($h['bahan'], 'nilai'));
      $nu = array_sum(array_map(static fn ($u) => (float) $u['nilai'], $h['upah']));
      $org = array_sum(array_map(static fn ($u) => (int) $u['jumlah_pekerja'], $h['upah']));
      $barisRingkas[] = ['sel' => [
          ['html' => '<strong>' . (int) $h['ke'] . '</strong>'],
          tgl($h['mulai']) . ' – ' . tgl($h['selesai']),
          $h['lewat'] ? 'Sudah lewat (dari realisasi)' : 'Rencana sisa',
          ['teks' => $pct($h['bobot_rencana']) . '%', 'angka' => true],
          ['teks' => rp($nb), 'angka' => true],
          ['teks' => rp($nu), 'angka' => true],
          ['teks' => (string) $org, 'angka' => true],
          ['html' => '<a class="tombol kecil abu" href="#minggu-' . (int) $h['ke'] . '"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('mata') . '</span> Lihat</a>'],
      ]];
  }
  echo tabel_bantu([
      'class' => 'satu-baris',
      'cari' => 'Cari minggu…',
      'kolom' => [
          ['judul' => 'Minggu'],
          ['judul' => 'Tanggal'],
          ['judul' => 'Status'],
          ['judul' => 'Bobot Rencana', 'angka' => true],
          ['judul' => 'Belanja Bahan', 'angka' => true],
          ['judul' => 'Nilai Upah', 'angka' => true],
          ['judul' => 'Perkiraan Orang', 'angka' => true],
          ['judul' => 'Rincian', 'atribut' => 'data-tanpa-urut'],
      ],
      'baris' => $barisRingkas,
  ]);
  ?></div>
  <p class="kecil-teks">Belanja bahan adalah kebutuhan kotor minggu itu pada harga acuan aplikasi — saat pelaksanaan kurangi stok tersedia &amp; SPK berjalan (gunakan <a href="<?= base_url('rencana-mingguan') ?>">Rencana Mingguan</a> untuk daftar belanja bersihnya). Perkiraan orang = kebutuhan OH ÷ 6 hari kerja.</p>
</details>

<?php foreach ($hasil as $h): ?>
<details class="panel" id="minggu-<?= (int) $h['ke'] ?>" <?= ((int) $h['ke'] === (int) $berjalan + 1) ? 'open' : '' ?>>
  <summary><strong>Minggu <?= (int) $h['ke'] ?></strong> — <?= esc(tgl($h['mulai'])) ?> s.d. <?= esc(tgl($h['selesai'])) ?> · <?= $h['lewat'] ? 'sudah lewat (porsi dari realisasi yang dimasukkan)' : 'rencana sisa pekerjaan' ?> · belanja <?= rp(array_sum(array_column($h['bahan'], 'nilai'))) ?><?= array_sum(array_column($h['bahan'], 'nilai')) <= 0 ? ' <span class="lencana abu">belum ada belanja</span>' : '' ?></summary>

  <h3>Jenis Pekerjaan <?= $h['lewat'] ? 'yang Terealisasi' : 'yang Berjalan' ?></h3>
  <?php if ($h['aktif'] === []): ?>
  <p class="kecil-teks">Tidak ada pekerjaan BOQ pada minggu ini.</p>
  <?php else: ?>
  <?php
    $grupAktif = [];
    foreach ($h['aktif'] as $a) {
        $grupAktif[$a['gedung_id'] . '|' . $a['bab']][] = $a;
    }
  ?>
  <ul>
    <?php foreach ($grupAktif as $kunci => $items): [$gidAktif, $babAktif] = explode('|', $kunci, 2); ?>
    <li><strong><?= esc($gedung[(int) $gidAktif]['nama'] ?? '') ?> — <?= esc(ucwords(strtolower(str_ireplace('managemen', 'manajemen', $babAktif)))) ?></strong>: <?= implode('; ', array_map(static fn ($a) => esc($a['nama']) . ' (' . des2((float) $a['volume']) . ' ' . esc($a['satuan']) . ')', $items)) ?></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>

  <h3>Rencana Belanja Bahan</h3>
  <?php if ($h['bahan'] === []): ?>
  <p class="kecil-teks">Tidak ada kebutuhan bahan dari pekerjaan BOQ minggu ini.</p>
  <?php else: ?>
  <div class="bungkus-tabel"><?php
  $barisBahanSim = [];
  foreach ($h['bahan'] as $b) {
      $barisBahanSim[] = ['sel' => [
          (string) $b['kode'],
          (string) $b['nama'],
          ['teks' => $num($b['qty']), 'angka' => true],
          (string) $b['satuan'],
          ['teks' => rp($b['harga']), 'angka' => true],
          ['teks' => rp($b['nilai']), 'angka' => true],
      ]];
  }
  $barisBahanSim[] = ['total' => [
      ['html' => '<strong>Total belanja minggu ini</strong>', 'colspan' => 5],
      ['html' => '<strong>' . rp(array_sum(array_column($h['bahan'], 'nilai'))) . '</strong>', 'angka' => true],
  ], 'class' => 'total'];
  echo tabel_bantu([
      'class' => 'satu-baris',
      'cari' => 'Cari bahan…',
      'paginasi' => 25,
      'kolom' => [
          ['judul' => 'Kode'],
          ['judul' => 'Bahan'],
          ['judul' => 'Qty', 'angka' => true],
          ['judul' => 'Satuan'],
          ['judul' => 'Harga Acuan', 'angka' => true],
          ['judul' => 'Nilai', 'angka' => true],
      ],
      'baris' => $barisBahanSim,
  ]);
  ?></div>
  <?php endif; ?>

  <h3>Kebutuhan Pekerja</h3>
  <?php if ($h['upah'] === []): ?>
  <p class="kecil-teks">Tidak ada kebutuhan upah dari pekerjaan BOQ minggu ini.</p>
  <?php else: ?>
  <div class="bungkus-tabel"><?php
  $barisUpahSim = [];
  foreach ($h['upah'] as $u) {
      $barisUpahSim[] = ['sel' => [
          (string) $u['jenis'],
          ['teks' => $num($u['orang_hari']), 'angka' => true],
          ['teks' => (string) (int) $u['jumlah_pekerja'], 'angka' => true],
          ['teks' => rp($u['nilai']), 'angka' => true],
      ]];
  }
  echo tabel_bantu([
      'kolom' => [
          ['judul' => 'Jenis Tenaga'],
          ['judul' => 'Kebutuhan (OH)', 'angka' => true],
          ['judul' => 'Perkiraan Orang (6 hari)', 'angka' => true],
          ['judul' => 'Nilai Upah', 'angka' => true],
      ],
      'baris' => $barisUpahSim,
  ]);
  ?></div>
  <?php endif; ?>

  <?php if ($h['non_boq'] !== []): ?>
  <h3>Biaya &amp; Belanja Non-BOQ Terjadwal (dari Kurva S)</h3>
  <ul>
    <?php foreach ($h['non_boq'] as $x): ?><li><?= esc(str_ireplace('MANAGEMEN', 'MANAJEMEN', $x['label'])) ?>: <?= rp($x['nilai']) ?></li><?php endforeach; ?>
  </ul>
  <?php endif; ?>
</details>
<?php endforeach; ?>

<details class="panel panel-lipat" data-lipat-id="simulasi-catatan">
  <summary>Catatan</summary>

  <ul class="kecil-teks" style="margin:0">
    <li>Simulasi ini memakai realisasi mingguan yang diisi di halaman ini — terpisah dari catatan Realisasi per pekerjaan di modul Gedung. Mengubah masukan lalu menyimpan akan menghitung ulang seluruh minggu.</li>
    <li>Penyebaran realisasi ke bab mengikuti porsi bobot rencana minggu itu; bab yang jatahnya sudah habis berhenti menerima, kelebihannya pindah ke bab terjadwal berikutnya pada gedung yang sama.</li>
    <li>Bab BOQ tanpa baris sendiri di Kurva S mengikuti bab induknya: Tangga Beton → Struktur; Arsitektur &amp; Rampa → Lain-lain. Baris Perabot, Persiapan umum, dan Biaya Manajemen tampil sebagai biaya non-BOQ terjadwal (bukan pekerjaan BOQ).</li>
    <li>Tarif upah memakai tarif efektif analisa (terbesar antara tarif komponen dan Master Upah); jenis upah hanya Pekerja &amp; Tukang.</li>
  </ul>
</details>
<?php endif; ?>
