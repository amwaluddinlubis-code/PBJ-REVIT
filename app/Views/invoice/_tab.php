<?php /* Tab Invoice & Pembayaran (Belanja Paket 3): Register Invoice |
   Jurnal Pembayaran satu halaman; rute lama /invoice/jurnal redirect
   ke ?tab=jurnal. $tab_jurnal diisi view pemanggil. */ ?>
<div class="tab" role="tablist" aria-label="Tab Invoice dan Pembayaran">
  <a href="<?= base_url('invoice') ?>"<?= empty($tab_jurnal) ? ' class="aktif" aria-current="page"' : '' ?>>Register Invoice</a>
  <a href="<?= base_url('invoice?tab=jurnal') ?>"<?= ! empty($tab_jurnal) ? ' class="aktif" aria-current="page"' : '' ?>>Jurnal Pembayaran</a>
</div>
