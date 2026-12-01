<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title><?= esc($nama_buku) ?> <?= esc($bulan) ?></title>
</head>
<body>
<?= view('cetak/_gaya') ?>
<style>
  @page { size: A4 landscape; margin: 14mm 12mm; }
  @media screen { body { max-width: 273mm; } }
</style>
<?php if (($buku ?? 'bku') === 'bku'): ?>
  <?= $this->include('cetak/_buku_kas_bku') ?>
<?php else: ?>
  <?= $this->include('cetak/_buku_kas_satu_sisi') ?>
<?php endif; ?>

<?= $this->include('cetak/_buku_kas_tanda_tangan') ?>
</body>
</html>
