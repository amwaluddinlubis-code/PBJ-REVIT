<div class="panel">
<form class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-3" method="post" action="<?= base_url($aksi) ?>">
  <?= csrf_field() ?>
  <label>Nomor SPK <input type="number" name="nomor" min="1" value="<?= esc(old('nomor', $s['nomor'] ?? '')) ?>" required></label>
  <label>Tanggal <input type="date" name="tanggal" value="<?= esc(old('tanggal', $s['tanggal'] ?? '')) ?>" min="<?= esc($buku_min ?? '') ?>" max="<?= esc($buku_max ?? '') ?>"><span class="kecil-teks" style="display:block">Buku terbuka: <?= esc($buku_label ?? '') ?></span></label>
  <label>Penyedia
    <select name="penyedia_id" data-select-cari data-placeholder="— pilih / isi baru di kanan —">
      <option value="">— pilih / isi baru di kanan —</option>
      <?php foreach ($penyedia as $p): ?>
        <option value="<?= (int) $p['id'] ?>"<?= (old('penyedia_id', $s['penyedia_id'] ?? '') == $p['id']) ? ' selected' : '' ?>><?= esc($p['nama']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Penyedia Baru (bila belum ada) <input name="penyedia_baru" value=""></label>
  <label>Nama Penerima (khusus penyedia "Masyarakat") <input name="penerima_manual" value="<?= esc(old('penerima_manual', $s['penerima_manual'] ?? '')) ?>" placeholder="mis. nama warga penjual pasir/batu/kayu">
    <span class="kecil-teks">Bila penyedia dipilih "Masyarakat", isi nama orangnya di sini — nama ini yang tampil menggantikan nama penyedia di SPK, BAP, BAST, invoice, dan cetakan turunannya.</span>
  </label>
  <label>Nama Penandatangan Penyedia <input name="ttd_penyedia" value="<?= esc(old('ttd_penyedia', $s['ttd_penyedia'] ?? '')) ?>" placeholder="kosongkan = memakai Nama Penerima"></label>
  <label>Gedung Tujuan
    <select data-select-cari name="gedung_id">
      <option value="">— umum / belum ditentukan —</option>
      <?php foreach ($semuaGedung ?? [] as $gd): ?>
        <option value="<?= (int) $gd['id'] ?>"<?= (old('gedung_id', $s['gedung_id'] ?? '') == $gd['id']) ? ' selected' : '' ?>><?= esc($gd['nama']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Paket Pekerjaan <input name="paket" value="<?= esc(old('paket', $s['paket'] ?? '')) ?>"></label>
  <label>Tanggal Mulai <input type="date" name="tgl_mulai" value="<?= esc(old('tgl_mulai', $s['tgl_mulai'] ?? '')) ?>"></label>
  <label>Tanggal Selesai <input type="date" name="tgl_selesai" value="<?= esc(old('tgl_selesai', $s['tgl_selesai'] ?? '')) ?>"></label>
  <p class="kecil-teks" style="margin:0;align-self:end">Status SPK otomatis dari invoice-nya (Aktif → Menunggu Bayar → Selesai); pembatalan lewat tombol Batalkan SPK di Register/Detail.</p>
  <div class="aksi md:col-span-2">
    <button type="submit" class="tombol"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('simpan') ?></span> Simpan</button>
    <a class="tombol abu" href="<?= base_url('spk') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('silang') ?></span> Batal</a>
  </div>
</form>
<?php if (! empty($s['id'])): ?>
<form method="post" action="<?= base_url('spk/hapus/' . $s['id']) ?>" data-konfirmasi="Hapus SPK ini? Rincian barangnya menjadi belum bernomor." style="margin-top:14px">
  <?= csrf_field() ?>
  <button type="submit" class="tombol kecil bahaya-garis"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Hapus SPK</button>
</form>
<?php endif; ?>
</div>
