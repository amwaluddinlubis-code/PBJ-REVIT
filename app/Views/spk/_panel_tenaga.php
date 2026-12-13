<?php /* Partial spk/detail: panel Kebutuhan Tenaga Kerja dari baris upah SPK. */ ?><details class="panel panel-lipat" data-lipat-id="spk-detail-kebutuhan-tenaga-kerja">
  <summary>Kebutuhan Tenaga Kerja<?= tombol_info('modal-info-kebutuhan-tenaga', 'Informasi kebutuhan tenaga kerja') ?></summary>

  <?php if ($tenaga): ?>
<?php
$barisTenaga = [];
$totOh = 0; $totOrang = 0;
// Keterangan identik di semua baris ditampilkan sekali sebagai
// catatan di bawah tabel, bukan berulang per baris.
$ketSemua = array_values(array_unique(array_filter(array_map(
    static fn ($t) => trim((string) ($t['keterangan'] ?? '')),
    $tenaga
))));
$ketSeragam = count($tenaga) > 1 && count($ketSemua) === 1
    && count(array_filter($tenaga, static fn ($t) => trim((string) ($t['keterangan'] ?? '')) !== '')) === count($tenaga)
    ? $ketSemua[0] : null;
foreach ($tenaga as $t) {
    $totOh += (float) $t['oh'];
    $totOrang += (int) ($t['jumlah_orang'] ?? 0);
    $barisTenaga[] = ['sel' => [
        (string) $t['jenis'],
        (string) ($t['keahlian'] ?? '—'),
        ['teks' => des2((float) $t['oh']), 'angka' => true],
        ['teks' => $t['jumlah_orang'] === null ? '—' : (string) (int) $t['jumlah_orang'], 'angka' => true],
        $ketSeragam !== null ? '—' : (string) ($t['keterangan'] ?? '—'),
        ['html' => '<form class="inline" method="post" action="' . base_url('spk/tenaga-hapus/' . $t['id']) . '" data-konfirmasi="Hapus baris kebutuhan tenaga ini?">'
            . csrf_field()
            . '<button type="submit" class="tombol kecil bahaya-garis"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('hapus') . '</span> Hapus</button></form>'],
    ]];
}
$barisTenaga[] = ['total' => [
    ['html' => '<b>TOTAL</b>', 'colspan' => 2, 'gaya' => 'text-align:right'],
    ['html' => '<b>' . des2($totOh) . '</b>', 'angka' => true],
    ['html' => '<b>' . $totOrang . '</b>', 'angka' => true],
    ['teks' => '', 'colspan' => 2],
]];
echo tabel_bantu([
    // Kotak cari + Ekspor CSV (dipasang paginasi.js bersama data-cari)
    // hanya untuk tabel panjang; baris sedikit cukup dibaca langsung.
    'cari' => count($tenaga) > 10 ? 'Cari tenaga…' : false,
    'kolom' => [
        ['judul' => 'Jenis Tenaga'],
        ['judul' => 'Keahlian'],
        ['judul' => 'Kebutuhan (OH = orang-hari)', 'angka' => true],
        ['judul' => 'Perkiraan Orang', 'angka' => true],
        ['judul' => 'Keterangan'],
        ['judul' => ''],
    ],
    'baris' => $barisTenaga,
]);
?>
  <?php if ($ketSeragam !== null): ?>
  <p class="kecil-teks" style="margin:8px 0 0">Keterangan semua baris: <?= esc($ketSeragam) ?></p>
  <?php endif; ?>
  <?php endif; ?>
  <form method="post" action="<?= base_url('spk/tenaga-tambah/' . $s['id']) ?>" style="margin-top:10px">
    <?= csrf_field() ?>
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:end">
      <label>Jenis<br>
        <select name="jenis" style="width:130px"><option value="Pekerja">Pekerja</option><option value="Tukang">Tukang</option></select>
      </label>
      <label>Keahlian (untuk Tukang)<br><input type="text" name="keahlian" placeholder="mis. Batu, Kayu, Besi, Cat" style="width:190px"></label>
      <label>Kebutuhan (OH = orang-hari)<br><input type="text" name="oh" inputmode="decimal" placeholder="0,00" style="width:110px"></label>
      <label>Perkiraan orang<br><input type="number" name="jumlah_orang" min="0" placeholder="—" style="width:110px"></label>
      <label>Keterangan<br><input type="text" name="keterangan" style="width:200px"></label>
      <button class="tombol kecil" type="submit"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Tambah Baris</button>
    </div>
  </form>
</details>
<?= modal_info('modal-info-kebutuhan-tenaga', 'Informasi Kebutuhan Tenaga Kerja', '<p style="margin-top:0;text-align:left">Catatan perkiraan tenaga kerja untuk paket ini — jenis tenaga, keahliannya, kebutuhan OH (orang-hari), dan perkiraan jumlah orang yang harus disediakan panitia. Terisi otomatis pada SPK pertama bila dibuat dari Rencana Belanja/Rencana Mingguan; dapat ditambah atau diubah manual di sini, dan ikut tercetak pada Cetak Pengingat (Internal).</p>') ?>
