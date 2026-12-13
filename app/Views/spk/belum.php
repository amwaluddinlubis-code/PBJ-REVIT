<?php /* Tab Belum Bernomor di Register SPK. */ ?>
<div class="tab" role="tablist" aria-label="Tab Register SPK">
  <a href="<?= base_url('spk') ?>"<?= ! empty($tab_belum) ? '' : ' class="aktif" aria-current="page"' ?>>Register SPK</a>
  <a href="<?= base_url('spk?tab=belum') ?>"<?= ! empty($tab_belum) ? ' class="aktif" aria-current="page"' : '' ?>>Belum Bernomor<?= isset($jml_belum) ? ' (' . (int) $jml_belum . ')' : (isset($detail) ? ' (' . count($detail) . ')' : '') ?></a>
</div>
<?php $tot = 0; ?>
<div class="panel">
<?php if ($detail === []): ?>
  <p style="margin:0"><strong>Tidak ada baris belum bernomor.</strong> Semua rincian barang sudah terhubung ke SPK, jadi tidak ada yang perlu dipasangkan di sini. Baris baru muncul di halaman ini bila rincian barang belum terhubung ke SPK mana pun — saat itu pasangkan ke nomor SPK yang benar sesuai dokumen fisiknya.</p>
  <p class="kecil-teks" style="margin-bottom:0">Periksa daftarnya di <a href="<?= base_url('spk') ?>">Register SPK</a>, atau <a href="<?= base_url('spk/baru') ?>">buat SPK baru</a> bila memang belum ada.</p>
<?php else: ?>
  <p>Baris-baris ini sudah punya barang, qty, dan harga, tetapi <strong>belum terhubung ke SPK mana pun</strong> sehingga tidak terbaca register dan dokumen. Pasangkan ke nomor SPK yang benar sesuai dokumen fisiknya. Bila nomornya belum ada, <a href="<?= base_url('spk/baru') ?>">buat SPK baru</a> dulu, atau periksa daftarnya di <a href="<?= base_url('spk') ?>">Register SPK</a>.</p>
<?php
$barisBelum = [];
foreach ($detail as $d) {
    $tot += (float) $d['total'];
    $opsiSpk = '';
    foreach ($spk as $s) {
        $opsiSpk .= '<option value="' . (int) $s['id'] . '">SPK ' . (int) $s['nomor'] . '</option>';
    }
    $aksiBaris = '<form class="inline" method="post" action="' . base_url('belum-bernomor/pasang/' . $d['id']) . '">'
        . csrf_field()
        . '<select data-select-cari name="spk_id" style="width:110px"><option value="">— pilih —</option>' . $opsiSpk . '</select>'
        . ' <button type="submit" class="tombol kecil"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('centang') . '</span> Pasang</button></form>'
        . ' <form class="inline" method="post" action="' . base_url('spk/detail-hapus/' . $d['id']) . '" data-konfirmasi="Hapus baris belum bernomor ini? Sesudah dihapus, baris tidak bisa dipasangkan ke SPK mana pun.">'
        . csrf_field()
        . '<button type="submit" class="tombol kecil bahaya-garis"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('hapus') . '</span> Hapus</button></form>';
    $barisBelum[] = ['sel' => [
        (string) ($d['kode'] ?: '—'),
        (string) $d['nama'],
        ['teks' => des2((float) $d['qty']), 'angka' => true],
        (string) ($d['satuan'] ?? ''),
        ['teks' => rp($d['harga']), 'angka' => true],
        ['teks' => rp($d['total']), 'angka' => true],
        ['html' => $aksiBaris],
    ]];
}
$barisBelum[] = ['total' => [
    ['html' => '<b>TOTAL BELUM BERNOMOR</b>', 'colspan' => 5, 'gaya' => 'text-align:right'],
    ['html' => '<b>' . rp($tot) . '</b>', 'angka' => true],
    ['teks' => ''],
]];
echo tabel_bantu([
    'cari' => 'Cari baris belum bernomor…',
    'paginasi' => 10,
    'kolom' => [
        ['judul' => 'Kode'],
        ['judul' => 'Nama'],
        ['judul' => 'Qty', 'angka' => true],
        ['judul' => 'Satuan'],
        ['judul' => 'Harga', 'angka' => true],
        ['judul' => 'Total', 'angka' => true],
        ['judul' => 'Pasangkan ke SPK'],
    ],
    'baris' => $barisBelum,
]);
?>
<?php endif; ?>
</div>
