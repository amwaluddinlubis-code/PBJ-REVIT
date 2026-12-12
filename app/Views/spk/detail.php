<span aria-hidden="true">/</span> <span>SPK Nomor <?= fmtSpk($s['nomor']) ?></span></nav>
<?= $this->include('spk/_panel_ringkasan') ?>
<?= $this->include('spk/_panel_alur') ?>
<?= $this->include('spk/_panel_barang') ?>
<?= $this->include('spk/_panel_peruntukan') ?>
<?php if (empty($rincian_terkunci)): ?>
<?= $this->include('spk/_panel_tambah') ?>
<?php endif; ?>
<?= $this->include('spk/_panel_bap_bast') ?>
<?= $this->include('spk/_panel_tenaga') ?>
<?= $this->include('spk/_panel_ceklis') ?>
<?= $this->include('spk/_panel_ketentuan') ?>
<?= $this->include('invoice/_modal_form') ?>
<?= $this->include('spk/_modal_ubah_spk') ?>
<?= $this->include('spk/_skrip') ?>
