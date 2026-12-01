<?php if (! empty($tutup) && ($tutup['saldo_koran'] ?? null) !== null): ?>
<p>
  <strong>Rekonsiliasi akhir bulan</strong>
  — saldo rekening koran bank: <?= rp($tutup['saldo_koran']) ?>
  · selisih bank: <?= rp($tutup['selisih_bank'] ?? 0) ?>
  · kas fisik hasil opname: <?= rp($tutup['kas_fisik'] ?? 0) ?>
  · selisih tunai: <?= rp($tutup['selisih_tunai'] ?? 0) ?>
  <?= (float) ($tutup['bunga_bank'] ?? 0) > 0 ? ' · bunga bank: ' . rp($tutup['bunga_bank']) : '' ?>
  <?= (float) ($tutup['biaya_bank'] ?? 0) > 0 ? ' · biaya bank: ' . rp($tutup['biaya_bank']) : '' ?>
  <?= ! empty($tutup['penjelasan_rekon']) ? '<br>Penjelasan: ' . esc($tutup['penjelasan_rekon']) : '' ?>
</p>
<?php endif; ?>
<div style="text-align:right;margin-top:18px"><?= esc($tempat_ttd ?? '') ?><?= ($tempat_ttd ?? '') !== '' ? ', ' : '' ?><?= esc(tgl($tgl_tutup ?? null)) ?></div>
<div class="ttd">
  <div class="kol">
    Mengetahui,<br>Kepala Satuan Pendidikan
    <div class="ruang"></div>
    <strong><?= esc($idn['kepsek_nama'] ?? '') ?></strong>
    <?= ! empty($idn['kepsek_nip']) ? '<br>NIP ' . esc($idn['kepsek_nip']) : '' ?>
  </div>
  <div class="kol">
    Ketua P2SP
    <div class="ruang"></div>
    <strong><?= esc($idn['ketua_nama'] ?? '') ?></strong>
  </div>
  <div class="kol">
    Bendahara
    <div class="ruang"></div>
    <strong><?= esc(($idn['bendahara_nama'] ?? '') !== '' ? $idn['bendahara_nama'] : ($idn['sekretaris_nama'] ?? '')) ?></strong>
  </div>
</div>
