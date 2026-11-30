<div class="kop">
<?php if (! empty($idn['logo_pemda'])): ?>
  <div class="baris">
    <img class="logo-pemda" src="<?= base_url($idn['logo_pemda']) ?>" alt="">
    <div class="teks">
<?php endif; ?>
  <div class="pemerintah"><?= esc($idn['kop_pemerintah'] ?? '') ?></div>
  <div class="dinas"><?= esc($idn['kop_dinas'] ?? '') ?></div>
  <div class="sekolah"><?= esc($idn['nama_sekolah'] ?? '') ?></div>
  <div class="kecil"><?= esc($idn['alamat_kop'] ?? '') ?></div>
  <div class="kecil">NPSN : <?= esc($idn['npsn'] ?? '') ?>, Email : <?= esc($idn['email'] ?? '') ?>, Kode Pos. <?= esc($idn['kode_pos'] ?? '') ?></div>
<?php if (! empty($idn['logo_pemda'])): ?>
    </div>
  </div>
<?php endif; ?>
</div>
