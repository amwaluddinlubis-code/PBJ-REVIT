<span aria-hidden="true">/</span> <span>SPK Nomor <?= (int) $s['nomor'] ?></span></nav>
<?= $this->include('spk/_panel_ringkasan') ?>
<?= $this->include('spk/_panel_barang') ?>
<?php if (($jenis_spk ?? 'penyedia') === 'pengingat'): ?>
<?= $this->include('spk/_panel_peruntukan') ?>
<?php endif; ?>
<?php if (empty($rincian_terkunci)): ?>
<?= $this->include('spk/_panel_tambah') ?>
<?php endif; ?>
<?php if (($jenis_spk ?? 'penyedia') === 'pengingat'): ?>
<div class="panel">
  <p style="margin:0"><strong>SPK Pengingat bersifat internal.</strong> Panel BAP, BAST &amp; Invoice serta ceklis bukti belanja tidak ditampilkan karena dokumen-dokumen itu dibuat pada SPK Penyedia pasangannya. SPK ini juga tidak dihitung sebagai pesanan/stok agar tidak menggandakan SPK Penyedia-nya.</p>
</div>
<?php else: ?>
<?= $this->include('spk/_panel_bap_bast') ?>
<?php endif; ?>
<?= $this->include('spk/_panel_tenaga') ?>
<?php if (($jenis_spk ?? 'penyedia') !== 'pengingat'): ?>
<?= $this->include('spk/_panel_ceklis') ?>
<?php endif; ?>
<?= $this->include('spk/_panel_ketentuan') ?>
<?php if (($jenis_spk ?? 'penyedia') !== 'pengingat'): ?>
<?= $this->include('invoice/_modal_form') ?>
<?php endif; ?>
<?= $this->include('spk/_modal_ubah_spk') ?>
<?= $this->include('spk/_skrip') ?>
