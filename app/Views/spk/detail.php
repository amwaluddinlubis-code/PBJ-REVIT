<?php /* Halaman detail SPK: susunan panel mengikuti alur kerja
   (audit GUI 13 Des 2026) — Ringkasan, stepper Progres, Baris Barang
   (tambah baris lewat modal), Peruntukan, Tenaga
   Kerja, BAP/BAST/Invoice, Ceklis, Ketentuan Juknis (terlipat),
   lalu zona bahaya Batalkan SPK di paling bawah. */ ?>
<?= $this->include('spk/_panel_ringkasan') ?>
<?= $this->include('spk/_panel_alur') ?>
<?= $this->include('spk/_panel_barang') ?>
<?= $this->include('spk/_panel_peruntukan') ?>
<?= $this->include('spk/_panel_tenaga') ?>
<?= $this->include('spk/_panel_bap_bast') ?>
<?= $this->include('spk/_panel_ceklis') ?>
<?= $this->include('spk/_panel_ketentuan') ?>
<?php if (statusSpk($s) !== 'Batal' && (int) ($s['inv_lunas'] ?? 0) === 0): ?>
<div class="zona-bahaya"><strong>Zona bahaya</strong>
  <span class="kecil-teks">Membatalkan SPK membebaskan pencadangan pagu (plafon anggaran) dan BAP/invoice baru tidak bisa dibuat; SPK bisa diaktifkan kembali.</span>
  <form class="inline" method="post" action="<?= base_url('spk/batalkan/' . (int) $s['id']) ?>" data-konfirmasi="Batalkan SPK <?= fmtSpk($s['nomor']) ?>? Pencadangan pagunya bebas dan BAP/invoice baru tidak bisa dibuat. SPK bisa diaktifkan kembali." data-konfirmasi-judul="Batalkan SPK" data-konfirmasi-tombol="Ya, Batalkan"><?= csrf_field() ?><button type="submit" class="tombol bahaya-garis" title="Batalkan SPK" aria-label="Batalkan SPK"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('larang') ?></span> Batalkan SPK</button></form>
</div>
<?php endif; ?>
<?php if (empty($rincian_terkunci)): ?>
<?= $this->include('spk/_panel_tambah') ?>
<?php endif; ?>
<?= $this->include('dokumen/_modal_buat') ?>
<?= $this->include('invoice/_modal_form') ?>
<?= $this->include('spk/_modal_ubah_spk') ?>
<?= $this->include('spk/_skrip') ?>
