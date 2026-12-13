<div class="panel">
<form method="post" action="<?= base_url('dokumen/bast-simpan/' . $bast['id']) ?>">
  <?= csrf_field() ?>
  <div class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-3">
    <label>Nomor Urut BAST <input type="number" name="nomor_urut" min="1" value="<?= esc($bast['nomor_urut']) ?>" required></label>
    <label>Tanggal Serah Terima <input type="date" name="tanggal" value="<?= esc(! empty($bast['tanggal']) ? $bast['tanggal'] : ($tgl_bawaan ?? '')) ?>" min="<?= esc($buku_min ?? '') ?>" max="<?= esc($buku_max ?? '') ?>"><span class="kecil-teks" style="display:block">Buku terbuka: <?= esc($buku_label ?? '') ?></span></label>
    <?php if (! empty($bap)): ?>
    <label>Tanggal BAP (urut <?= (int) $bap['nomor_urut'] ?>) <input type="date" value="<?= esc($bap['tanggal'] ?? '') ?>" readonly></label>
    <?php endif; ?>
  </div>
  <?php if (! empty($items)): ?>
  <table data-paginasi="25" style="margin-top:14px">
    <tr><th>Nama Barang</th><th class="angka">Jumlah diserahkan</th><th class="angka">Jumlah diterima</th><th>Satuan</th><th>Kondisi</th></tr>
    <?php foreach ($items as $it): ?>
    <tr>
      <td><?= esc($it['nama']) ?></td>
      <td class="angka"><?= des2((float) $it['qty']) ?></td>
      <td><input name="diterima[<?= (int) $it['detail_id'] ?>]" value="<?= esc(number_format((float) $it['diterima'], 2, '.', ''), 'attr') ?>" inputmode="decimal" style="width:110px;text-align:right"></td>
      <td><?= esc($it['satuan'] ?? '') ?></td>
      <td>
        <select data-select-cari name="kondisi_bast[<?= (int) $it['detail_id'] ?>]" style="width:120px">
          <?php foreach (['Baik', 'Rusak'] as $k): ?>
            <option<?= ($it['kondisi'] ?? 'Baik') === $k ? ' selected' : '' ?>><?= $k ?></option>
          <?php endforeach; ?>
        </select>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <p class="kecil-teks">Jumlah diterima terisi sama dengan jumlah diserahkan; ubah bila yang diterima berbeda. Nilai BAST untuk invoice tetap dihitung dari hasil pemeriksaan BAP.</p>
  <?php endif; ?>
  <div class="aksi md:col-span-2"><button type="submit"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('simpan') ?></span> Simpan BAST</button>
  <a class="tombol abu" href="<?= base_url('dokumen') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('kembali') ?></span> Kembali</a>
  <a class="tombol abu" href="<?= base_url('dokumen/cetak-bast/' . $bast['id']) ?>" target="_blank" title="Cetak BAST"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak BAST</a></div>
</form>
</div>
