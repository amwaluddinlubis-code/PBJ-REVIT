<?php
/**
 * Semua Gedung: akumulasi hanya-baca gedung DIDANAI sekolah aktif.
 * Tab sejajar detail gedung; rincian per gedung tetap terlihat dan
 * tertaut ke gedung asal. Tidak ada form ubah data di halaman ini.
 */
$tabAktif = $tab ?? 'ringkasan';
$tabs = [
    'ringkasan' => 'Ringkasan',
    'boq'       => 'BOQ Pekerjaan',
    'bahan'     => 'Kebutuhan Bahan',
    'upah'      => 'Kebutuhan Upah',
    'realisasi' => 'Realisasi',
    'lpj'       => 'LPJ Gabungan',
];
$tautGedung = static fn (array $g, string $sub = ''): string =>
    '<a class="taut-gedung" href="' . base_url('gedung/' . (int) $g['id'] . $sub) . '" title="Lihat detail gedung ' . esc($g['nama'], 'attr') . '">' . esc($g['nama']) . '</a>';
// Rincian per gedung rapi: tiap gedung satu baris kecil sejajar —
// nama (tautan) kiri, jumlah kanan tabular; lencana jumlah di atas
// bila lebih dari satu gedung (pola sama kolom Gedung BOQ).
$rincianPerGedung = static function (array $perGedung, string $sub = '') use ($nama_gedung): string {
    $bagian = [];
    foreach ($perGedung as $gid => $qty) {
        $nama = $nama_gedung[$gid] ?? ('Gedung #' . $gid);
        $bagian[] = '<div class="gedung-baris"><a class="taut-gedung" href="' . base_url('gedung/' . (int) $gid . $sub) . '" title="Lihat detail gedung ' . esc($nama, 'attr') . '">' . esc($nama) . '</a><span class="gedung-vol">' . des2((float) $qty) . '</span></div>';
    }
    $lencana = count($bagian) > 1
        ? '<div class="gedung-lencana"><span class="lencana biru">' . count($bagian) . ' gedung</span></div>'
        : '';
    return '<div class="gedung-rincian">' . $lencana . implode('', $bagian) . '</div>';
};
?>
<div style="margin-bottom:12px">
  <span class="lencana biru"><?= (int) $total['jml_gedung'] ?> gedung didanai</span>
  <span class="lencana biru">Nilai BOQ Gabungan <b>&nbsp;<?= rp($total['boq_asli']) ?></b></span>
  <span class="lencana hijau">Realisasi <b>&nbsp;<?= rp($total['nilai_realisasi']) ?> (<?= persen($total['persen_fisik']) ?>%)</b></span>
  <span class="lencana abu">Hanya gedung didanai sekolah aktif · hanya-baca</span>
  <a class="tombol kecil abu" style="float:right" href="<?= base_url('kurva-s') ?>" title="Kurva S gabungan sekolah"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('mata') ?></span> Kurva S</a>
  <a class="tombol kecil abu" style="float:right;margin-right:6px" href="<?= base_url('foto-progres') ?>" title="Foto progres per gedung"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('mata') ?></span> Foto Progres</a>
</div>
<div class="tab">
  <?php foreach ($tabs as $kunci => $label): ?>
  <a href="<?= base_url('gedung/semua' . ($kunci === 'ringkasan' ? '' : '/' . $kunci)) ?>"<?= $tabAktif === $kunci ? ' class="aktif"' : '' ?>><?= esc($label) ?></a>
  <?php endforeach; ?>
</div>

<?php if ($gedung === []): ?>
<div class="panel">
  <h2>Belum Ada Gedung Didanai</h2>
  <p>Akumulasi Semua Gedung hanya menghitung gedung yang ditandai <b>didanai</b> pada sekolah aktif. Tandai gedung yang didanai paket di <a href="<?= base_url('gedung') ?>">Kelola Gedung</a>, lalu kembali ke halaman ini — BOQ, kebutuhan bahan dan upah, realisasi, dan LPJ gabungannya akan tampil di sini.</p>
</div>

<?php elseif ($tabAktif === 'ringkasan' || $tabAktif === 'lpj'): ?>
<div class="panel">
  <h2><?= $tabAktif === 'lpj' ? 'LPJ Gabungan Gedung Didanai' : 'Ringkasan Gedung Didanai' ?></h2>
  <div class="bungkus-tabel"><?php
  $baris = [];
  foreach ($gedung as $g) {
      $baris[] = ['sel' => [
          ['html' => $tautGedung($g), 'class' => 'nama-bungkus'],
          ['teks' => (string) (int) $g['jml_pekerjaan'], 'angka' => true],
          ['teks' => rp($g['boq_asli']), 'angka' => true],
          ['teks' => rp($g['nilai_analisa']), 'angka' => true],
          ['teks' => rp($g['perubahan']), 'angka' => true],
          ['teks' => rp($g['nilai_realisasi']), 'angka' => true],
          ['teks' => persen($g['persen_fisik']) . '%', 'angka' => true],
          ['teks' => rp($g['nilai_kebutuhan_bahan'] ?? 0), 'angka' => true],
          ['teks' => rp($g['nilai_kebutuhan_upah'] ?? 0), 'angka' => true],
          ['teks' => rp($g['nilai_spk'] ?? 0), 'angka' => true],
          ['teks' => rp($g['invoice_terbayar'] ?? 0), 'angka' => true],
          ['teks' => rp($g['upah_dibayar'] ?? 0), 'angka' => true],
          ['html' => '<a class="tombol kecil abu" href="' . base_url('lpj/gedung/' . (int) $g['id']) . '" title="LPJ gedung ini"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('mata') . '</span> LPJ</a> '
              . '<a class="tombol kecil abu" href="' . base_url('lpj/cetak/gedung/' . (int) $g['id']) . '" target="_blank" rel="noopener" title="Cetak LPJ gedung ini"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('cetak') . '</span> Cetak</a>'],
      ]];
  }
  $baris[] = ['total' => [
      ['teks' => 'TOTAL SEMUA GEDUNG DIDANAI'],
      ['teks' => (string) (int) $total['jml_pekerjaan'], 'angka' => true],
      ['teks' => rp($total['boq_asli']), 'angka' => true],
      ['teks' => rp($total['nilai_analisa']), 'angka' => true],
      ['teks' => rp($total['perubahan']), 'angka' => true],
      ['teks' => rp($total['nilai_realisasi']), 'angka' => true],
      ['teks' => persen($total['persen_fisik']) . '%', 'angka' => true],
      ['teks' => rp($total['nilai_kebutuhan_bahan']), 'angka' => true],
      ['teks' => rp($total['nilai_kebutuhan_upah']), 'angka' => true],
      ['teks' => rp($total['nilai_spk']), 'angka' => true],
      ['teks' => rp($total['invoice_terbayar']), 'angka' => true],
      ['teks' => rp($total['upah_dibayar']), 'angka' => true],
      ['teks' => ''],
  ], 'class' => 'total'];
  echo tabel_bantu([
      'cari' => 'Cari gedung…',
      'class' => 'satu-baris',
      'kolom' => [
          ['judul' => 'Gedung'],
          ['judul' => 'Pekerjaan', 'angka' => true],
          ['judul' => 'Nilai BOQ (Rp)', 'angka' => true],
          ['judul' => 'Nilai Analisa (Rp)', 'angka' => true],
          ['judul' => 'Perubahan (Rp)', 'angka' => true],
          ['judul' => 'Realisasi (Rp)', 'angka' => true],
          ['judul' => '% Fisik', 'angka' => true],
          ['judul' => 'Kebutuhan Bahan (Rp)', 'angka' => true],
          ['judul' => 'Kebutuhan Upah (Rp)', 'angka' => true],
          ['judul' => 'Nilai SPK (Rp)', 'angka' => true],
          ['judul' => 'Invoice Terbayar (Rp)', 'angka' => true],
          ['judul' => 'Upah Dibayar (Rp)', 'angka' => true],
          ['judul' => 'Aksi'],
      ],
      'baris' => $baris,
  ]);
  ?></div>
  <p class="kecil-teks">Nilai BOQ = <code>gedung.nilai_boq</code> dokumen perencana yang beku, dijumlahkan dari gedung didanai. Persen fisik gabungan = realisasi gabungan ÷ nilai BOQ gabungan. Nama gedung tertaut ke detail gedung asal.</p>
  <?php if ($tabAktif === 'lpj'): ?>
  <?php $queryGedung = implode('&', array_map(static fn ($g) => 'gedung[]=' . (int) $g['id'], $gedung)); ?>
  <p>
    <a class="tombol kecil abu" href="<?= base_url('lpj/rab-gabungan?' . $queryGedung) ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('mata') ?></span> RAB Gabungan Gedung Didanai</a>
    <a class="tombol kecil ekspor" href="<?= base_url('lpj/cetak/rab-gabungan?' . $queryGedung) ?>" target="_blank" rel="noopener"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak RAB Gabungan</a>
  </p>
  <?php endif; ?>
</div>

<?php elseif ($tabAktif === 'boq'): ?>
<div class="panel">
  <h2>BOQ Pekerjaan — Semua Gedung Didanai</h2>
  <div class="bungkus-tabel"><?php
  $baris = [];
  $totalJumlah = 0.0;
  foreach ($pekerjaan ?? [] as $p) {
      $totalJumlah += (float) $p['jumlah_berjalan'];
      $gabungan = ! empty($p['gabungan']);
      // Kolom Gedung rapi: lencana jumlah di atas, tiap gedung satu
      // baris kecil sejajar (nama tautan kiri, volume kanan tabular).
      $selGedung = $gabungan
          ? '<div class="gedung-rincian"><div class="gedung-lencana"><span class="lencana biru" title="' . esc(implode(', ', array_column($p['gedung_list'], 'nama')), 'attr') . '">' . (int) $p['jml_gedung'] . ' gedung</span></div>'
              . implode('', array_map(static fn ($gl) => '<div class="gedung-baris"><a class="taut-gedung" href="' . base_url('gedung/' . (int) $gl['id'] . '/boq') . '#pekerjaan-' . (int) ($gl['pekerjaan_id'] ?? 0) . '" title="Detail kebutuhan pekerjaan ini untuk gedung ' . esc($gl['nama'], 'attr') . '" onclick="bukaDetailPekerjaan(' . (int) ($gl['pekerjaan_id'] ?? 0) . ', this); return false;">' . esc($gl['nama']) . '</a><span class="gedung-vol">' . vol((float) $gl['vol_berjalan']) . '</span></div>', $p['gedung_list']))
              . '</div>'
          : '<div class="gedung-rincian"><div class="gedung-baris"><a class="taut-gedung" href="' . base_url('gedung/' . (int) $p['gedung_id'] . '/boq') . '#pekerjaan-' . (int) $p['id'] . '" title="Detail kebutuhan pekerjaan ini untuk gedung ' . esc($p['nama_gedung'], 'attr') . '" onclick="bukaDetailPekerjaan(' . (int) $p['id'] . ', this); return false;">' . esc($p['nama_gedung']) . '</a></div></div>';
      $selHarga = ($p['harga_min'] ?? $p['harga_berjalan']) !== ($p['harga_max'] ?? $p['harga_berjalan'])
          ? rp((float) $p['harga_min']) . '–' . rp((float) $p['harga_max']) . ' <span class="kecil-teks">(beda per gedung)</span>'
          : rp((float) $p['harga_berjalan']);
      $idDetail = $gabungan ? "'" . implode('-', $p['ids']) . "'" : (string) (int) $p['id'];
      $baris[] = ['sel' => [
          ['html' => $selGedung, 'class' => 'nama-bungkus'],
          ['teks' => (string) ($p['bab'] ?? ''), 'class' => 'nama-bungkus'],
          ['teks' => (string) $p['nama'], 'class' => 'nama-bungkus'],
          (string) ($p['kode_analisa'] ?? ''),
          ['teks' => vol((float) $p['vol_berjalan']), 'angka' => true],
          (string) ($p['satuan'] ?? ''),
          ['html' => $selHarga, 'angka' => true],
          ['teks' => rp((float) $p['jumlah_berjalan']), 'angka' => true],
          ['html' => '<button type="button" class="tombol kecil abu" title="Detail kebutuhan bahan dan tenaga kerja' . ($gabungan ? ' gabungan ' . (int) $p['jml_gedung'] . ' gedung' : '') . '" aria-label="Detail kebutuhan bahan dan tenaga kerja — ' . esc($p['nama'], 'attr') . '" onclick="bukaDetailPekerjaan(' . $idDetail . ', this)"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('mata') . '</span> Detail</button>'],
      ]];
  }
  $baris[] = ['total' => [
      ['teks' => 'TOTAL BOQ BERJALAN SEMUA GEDUNG DIDANAI', 'colspan' => 8],
      ['teks' => rp($totalJumlah), 'angka' => true],
  ], 'class' => 'total'];
  echo tabel_bantu([
      'cari' => 'Cari pekerjaan…',
      'paginasi' => 25,
      'class' => 'satu-baris',
      'kolom' => [
          ['judul' => 'Gedung', 'lebar' => '240px'], ['judul' => 'Bab'], ['judul' => 'Pekerjaan'], ['judul' => 'Kode Analisa'],
          ['judul' => 'Volume Berjalan', 'angka' => true], ['judul' => 'Satuan'],
          ['judul' => 'Harga Berjalan (Rp)', 'angka' => true], ['judul' => 'Jumlah Berjalan (Rp)', 'angka' => true],
          ['judul' => 'Aksi'],
      ],
      'baris' => $baris,
  ]);
  ?></div>
  <p class="kecil-teks">Hanya-baca. Pekerjaan dengan Bab, nama, kode analisa, dan satuan yang sama di beberapa gedung digabung menjadi satu baris (volume dan jumlah dijumlahkan, rincian volume per gedung tetap terlihat); tombol <strong>Detail</strong> membuka kebutuhan bahan dan tenaga kerja gabungannya. Mengubah volume atau pekerjaan dilakukan di BOQ gedung asal; klik nama gedung untuk melihat detail kebutuhan pekerjaan itu pada gedung tersebut saja (modal sama seperti tombol Detail gabungan).</p>
</div>
<?= $this->include('gedung/_modal_detail_pekerjaan') ?>

<?php elseif ($tabAktif === 'bahan'): ?>
<div class="panel">
  <h2>Kebutuhan Bahan — Semua Gedung Didanai (BOQ × Koefisien AHSP)</h2>
  <div class="bungkus-tabel"><?php
  $baris = [];
  $totalNilai = 0.0;
  $adaDipesan = false;
  foreach ($kebutuhan['tertaut'] as $bx) { if ((float) $bx['dipesan'] > 0) { $adaDipesan = true; break; } }
  foreach ($kebutuhan['tertaut'] as $b) {
      $nilai = (float) $b['qty_butuh'] * (float) $b['harga'];
      $totalNilai += $nilai;
      $baris[] = ['sel' => [
          (string) $b['kode'],
          ['html' => esc($b['nama'])
              . (! empty($b['dikonversi']) ? ' <span class="lencana kuning" title="Dikonversi dari satuan AHSP ke satuan beli">dikonversi</span>' : '')
              . (! empty($b['satuan_beda']) ? ' <span class="lencana abu" title="Satuan komponen AHSP berbeda dari satuan bahan master">satuan beda</span>' : ''),
              'class' => 'nama-bungkus', 'title' => (string) $b['nama']],
          ['teks' => des2((float) $b['qty_butuh']), 'angka' => true],
          (string) $b['satuan'],
          ['html' => $rincianPerGedung($b['per_gedung'] ?? [], '/bahan'), 'class' => 'nama-bungkus'],
          ['teks' => rp((float) $b['harga']), 'angka' => true],
          ['teks' => rp($nilai), 'angka' => true],
          ...($adaDipesan ? [
              ['teks' => des2((float) $b['dipesan']), 'angka' => true],
              ['teks' => des2((float) $b['qty_butuh'] - (float) $b['dipesan']), 'angka' => true],
          ] : []),
      ]];
  }
  $baris[] = ['total' => [
      ['teks' => 'Total Nilai Kebutuhan Bahan Tertaut', 'colspan' => 6],
      ['teks' => rp($totalNilai), 'angka' => true],
      ...($adaDipesan ? [['teks' => '', 'colspan' => 2]] : []),
  ], 'class' => 'total'];
  echo tabel_bantu([
      'cari' => 'Cari…',
      'paginasi' => 25,
      'class' => 'satu-baris',
      'kolom' => [
          ['judul' => 'Kode'], ['judul' => 'Bahan'], ['judul' => 'Kebutuhan', 'angka' => true],
          ['judul' => 'Satuan'], ['judul' => 'Rincian per Gedung', 'lebar' => '240px'],
          ['judul' => 'Harga Acuan (Rp)', 'angka' => true], ['judul' => 'Nilai Kebutuhan (Rp)', 'angka' => true],
          ...($adaDipesan ? [['judul' => 'Sudah Dipesan*', 'angka' => true], ['judul' => 'Sisa', 'angka' => true]] : []),
      ],
      'baris' => $baris,
  ]);
  ?></div>
  <p class="kecil-teks">Kebutuhan gabungan = jumlah kebutuhan tiap gedung didanai; rincian per gedung menunjukkan asal jumlahnya. *Sudah dipesan = jumlah pada SPK yang tertaut ke gedung didanai.</p>
  <?php if (($kebutuhan['tak_tertaut'] ?? []) !== []): ?>
  <p class="kecil-teks">Komponen belum tertaut ke master bahan:
    <?php foreach ($kebutuhan['tak_tertaut'] as $nama => $qty): ?><?= esc($nama) ?> (<?= des2((float) $qty) ?>) · <?php endforeach; ?>
    tautkan dari tab Kebutuhan Bahan gedung asal.</p>
  <?php endif; ?>
</div>

<?php elseif ($tabAktif === 'upah'): ?>
<div class="panel">
  <h2>Kebutuhan Upah — Semua Gedung Didanai (BOQ × Koefisien Tenaga)</h2>
  <div class="bungkus-tabel"><?php
  $baris = [];
  $totalU = 0.0;
  foreach ($kebutuhan_upah as $u) {
      $nilai = (float) $u['orang_hari'] * (float) $u['tarif'];
      $totalU += $nilai;
      $byr = $upah_dibayar[$u['jenis']] ?? null;
      $baris[] = ['sel' => [
          (string) $u['jenis'],
          ['teks' => des2((float) $u['orang_hari']), 'angka' => true],
          ['html' => $rincianPerGedung($u['per_gedung'] ?? [], '/upah'), 'class' => 'nama-bungkus'],
          ['teks' => rp((float) $u['tarif']), 'angka' => true],
          ['teks' => rp($nilai), 'angka' => true],
          ['teks' => $byr ? des2((float) $byr['oh']) : '—', 'angka' => true],
          ['teks' => $byr ? rp((float) $byr['jml']) : '—', 'angka' => true],
      ]];
  }
  $baris[] = ['total' => [
      ['teks' => 'Total Nilai Kebutuhan Upah', 'colspan' => 4],
      ['teks' => rp($totalU), 'angka' => true],
      ['teks' => '', 'colspan' => 2],
  ], 'class' => 'total'];
  echo tabel_bantu([
      'cari' => 'Cari jenis tenaga…',
      'paginasi' => 25,
      'class' => 'satu-baris',
      'kolom' => [
          ['judul' => 'Jenis Tenaga'], ['judul' => 'Kebutuhan (OH)', 'angka' => true],
          ['judul' => 'Rincian per Gedung (OH)', 'lebar' => '240px'], ['judul' => 'Tarif / OH (Rp)', 'angka' => true],
          ['judul' => 'Nilai Kebutuhan (Rp)', 'angka' => true],
          ['judul' => 'Sudah Dibayar (OH)', 'angka' => true], ['judul' => 'Sudah Dibayar (Rp)', 'angka' => true],
      ],
      'baris' => $baris,
  ]);
  ?></div>
  <p class="kecil-teks">OH = orang-hari. Sudah dibayar hanya pembayaran upah yang tertaut ke gedung didanai.</p>
</div>

<?php elseif ($tabAktif === 'realisasi'): ?>
<div class="panel">
  <h2>Kemajuan per Pekerjaan — Semua Gedung Didanai</h2>
  <div class="bungkus-tabel"><?php
  $baris = [];
  foreach ($pekerjaan ?? [] as $p) {
      $persen = (float) $p['vol_berjalan'] > 0 ? min(100, (float) $p['volume_terealisasi'] / (float) $p['vol_berjalan'] * 100) : 0;
      $baris[] = ['sel' => [
          ['html' => '<a class="taut-gedung" href="' . base_url('gedung/' . (int) $p['gedung_id'] . '/realisasi') . '" title="Lihat realisasi gedung ' . esc($p['nama_gedung'], 'attr') . '">' . esc($p['nama_gedung']) . '</a>', 'class' => 'nama-bungkus'],
          ['html' => esc($p['nama']) . (! empty($p['bab']) ? ' <span class="kecil-teks">(' . esc($p['bab']) . ')</span>' : ''), 'class' => 'nama-bungkus', 'title' => (string) $p['nama']],
          ['teks' => vol((float) $p['vol_berjalan']) . ' ' . ($p['satuan'] ?? ''), 'angka' => true],
          ['teks' => vol((float) $p['volume_terealisasi']), 'angka' => true],
          ['html' => '<div class="sel-fisik"><div class="bar' . ($persen >= 99.5 ? ' hijau' : '') . '"><div style="width:' . $persen . '%"></div></div><span class="kecil-teks">' . persen($persen) . '%</span></div>'],
      ]];
  }
  echo tabel_bantu([
      'cari' => 'Cari…',
      'paginasi' => 25,
      'class' => 'satu-baris',
      'kolom' => [
          ['judul' => 'Gedung'], ['judul' => 'Pekerjaan'],
          ['judul' => 'Volume Berjalan', 'angka' => true], ['judul' => 'Terealisasi', 'angka' => true],
          ['judul' => '% Fisik'],
      ],
      'baris' => $baris,
  ]);
  ?></div>
  <p class="kecil-teks">Hanya-baca. Mencatat kemajuan dilakukan di tab Realisasi gedung asal lewat tautan nama gedung.</p>
</div>
<div class="panel">
  <h2>Riwayat Pencatatan Terakhir — Semua Gedung Didanai</h2>
  <div class="bungkus-tabel"><?php
  $barisRiwayat = [];
  foreach ($riwayat ?? [] as $r) {
      $barisRiwayat[] = ['sel' => [
          (string) tgl($r['tanggal']),
          ['html' => '<a class="taut-gedung" href="' . base_url('gedung/' . (int) $r['gedung_id'] . '/realisasi') . '" title="Lihat realisasi gedung ' . esc($r['nama_gedung'], 'attr') . '">' . esc($r['nama_gedung']) . '</a>', 'class' => 'nama-bungkus'],
          (string) $r['nama_pekerjaan'],
          ['teks' => vol((float) $r['volume']), 'angka' => true],
          (string) ($r['keterangan'] ?? ''),
      ]];
  }
  if ($barisRiwayat === []) {
      $barisRiwayat[] = ['sel' => [['teks' => 'Belum ada pencatatan kemajuan pada gedung didanai.', 'colspan' => 5]]];
  }
  echo tabel_bantu([
      'cari' => 'Cari riwayat…',
      'class' => 'satu-baris',
      'kolom' => [
          ['judul' => 'Tanggal'], ['judul' => 'Gedung'], ['judul' => 'Pekerjaan'],
          ['judul' => 'Volume', 'angka' => true], ['judul' => 'Keterangan'],
      ],
      'baris' => $barisRiwayat,
  ]);
  ?></div>
</div>
<?php endif; ?>
