<div class="panel">
<form class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-3" method="post" action="<?= base_url($aksi) ?>">
  <?= csrf_field() ?>
  <div><span class="chip-nomor">Kode <?= esc(old('kode', $b['kode'] ?? '')) ?> · otomatis</span><input type="hidden" name="kode" value="<?= esc(old('kode', $b['kode'] ?? '')) ?>"></div>
  <label>Nama Bahan <input name="nama" value="<?= esc(old('nama', $b['nama'] ?? '')) ?>" required></label>
  <label>Satuan <input name="satuan" value="<?= esc(old('satuan', $b['satuan'] ?? '')) ?>"></label>
  <label>Harga RAB (Rp) <input type="text" inputmode="numeric" data-uang name="harga_rab" value="<?= esc(old('harga_rab', $b['harga_rab'] ?? '')) ?>" required></label>
  <div class="aksi md:col-span-2">
    <button type="submit"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('simpan') ?></span> Simpan</button>
    <a class="tombol abu" href="<?= base_url('bahan') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('silang') ?></span> Batal</a>
  </div>
</form>
<?php if (! empty($b['id'])): ?>
<form method="post" action="<?= base_url('bahan/hapus/' . $b['id']) ?>" data-konfirmasi="Hapus bahan ini?" style="margin-top:14px">
  <?= csrf_field() ?>
  <button type="submit" class="bahaya-garis kecil"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Hapus Bahan</button>
</form>
<?php endif; ?>
</div>
