<?php
/**
 * Halaman Panduan Penggunaan: daftar bab (jangkar) + isi panduan yang
 * dirender dari docs/Panduan_Penggunaan.md oleh MarkdownMini.
 */
// Isi panduan memuat seksi "Daftar Isi" sendiri; panel Daftar Bab
// berjangkar di bawah menggantikannya agar daftar bab tidak dobel.
$bab = array_values(array_filter($bab ?? [], static fn ($b) => ($b['slug'] ?? '') !== 'daftar-isi'));
$isi = preg_replace('#<h2 id="daftar-isi">.*?(?=<h2 )#s', '', (string) ($isi ?? '')) ?? ($isi ?? '');
?>
<?php if ($bab !== []): ?>
<details class="panel panel-lipat" data-lipat-id="panduan-daftar-bab" open>
  <summary>Daftar Bab</summary>
  <ol class="panduan-bab">
    <?php foreach ($bab as $b): ?>
    <li><a href="#<?= esc($b['slug']) ?>"><?= esc($b['judul']) ?></a></li>
    <?php endforeach; ?>
  </ol>
</details>
<?php endif; ?>
<div class="panel panduan-isi">
<?= $isi ?>
</div>
