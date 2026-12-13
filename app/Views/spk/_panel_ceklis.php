<?php
/* Partial spk/detail: panel Ceklis Kelengkapan Dokumen Bukti Belanja.
   Tabel dirender helper tabel_bantu(). Judul panel membawa progres
   x/y agar kelengkapan terlihat saat terlipat (audit GUI 13 Des 2026);
   item surat pemesanan (SPK ini) terpenuhi turunan dari controller. */
$ceklisAda = 0;
foreach ($ceklis as $cHitung) {
    if (! empty($cHitung['ada'])) {
        $ceklisAda++;
    }
}
?><details class="panel panel-lipat" data-lipat-id="spk-detail-ceklis-kelengkapan-dokumen-bukti-belanja">
  <summary>Ceklis Kelengkapan Dokumen Bukti Belanja (<?= $ceklisAda ?>/<?= count($ceklis) ?>)<?= tombol_info('modal-info-ceklis-dokumen', 'Informasi ceklis kelengkapan dokumen') ?></summary>
<?php
$barisCeklis = [];
foreach ($ceklis as $c) {
    if ($c['manual']) {
        $penanda = '<form class="inline" method="post" action="' . base_url('spk/ceklis/' . $s['id']) . '">'
            . csrf_field()
            . '<input type="hidden" name="item" value="' . esc($c['kunci']) . '">'
            . '<label style="display:inline-flex;gap:6px;align-items:center"><input type="checkbox" name="ada" value="1" ' . ($c['ada'] ? 'checked' : '') . ' onchange="this.form.submit()"> Sudah ada (fisik)</label>'
            . '</form>';
    } elseif (! empty($c['jangkar'])) {
        $penanda = '<a class="kecil-teks" href="' . esc($c['jangkar'], 'attr') . '">' . esc($c['label_tautan'] ?? 'Isi di panel') . ' ↑</a>';
    } elseif (! empty($c['tautan'])) {
        $penanda = '<a class="kecil-teks" href="' . base_url($c['tautan']) . '">' . esc($c['label_tautan'] ?? 'Buka modulnya') . ' →</a>';
    } else {
        $penanda = '<span class="kecil-teks">otomatis dari modul</span>';
    }
    $barisCeklis[] = ['sel' => [
        $c['ada'] ? '✓ Ada' : '✗ Belum',
        (string) $c['label'],
        ['html' => $penanda],
    ]];
}
echo tabel_bantu([
    // Tabel ceklis pendek (9 baris): tanpa kotak cari/Ekspor CSV
    // dan tanpa paginasi, kolom proporsional (tabel-ceklis-spk).
    'cari' => false,
    'paginasi' => false,
    'class' => 'tabel-ceklis-spk',
    'kolom' => [
        ['judul' => 'Status', 'lebar' => '110px'],
        ['judul' => 'Dokumen'],
        ['judul' => 'Penanda', 'lebar' => '200px'],
    ],
    'baris' => $barisCeklis,
]);
?>
</details>
<?= modal_info('modal-info-ceklis-dokumen', 'Informasi Ceklis Kelengkapan Dokumen', '<p style="margin-top:0;text-align:left">Menurut Juknis (Petunjuk Teknis), pengadaan di luar SIPLah dibuktikan dengan dokumen perencanaan, hasil pembandingan, hasil negosiasi, surat pemesanan, hasil pemeriksaan barang, dan BAST. Status modul terisi otomatis; dokumen fisik ditandai manual.</p>') ?>
