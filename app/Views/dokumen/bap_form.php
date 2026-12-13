<div class="panel">
<form method="post" action="<?= base_url('dokumen/bap-simpan/' . $bap['id']) ?>">
  <?= csrf_field() ?>
  <div class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-3">
    <label>Nomor Urut BAP <input type="number" name="nomor_urut" min="1" value="<?= esc($bap['nomor_urut']) ?>" required></label>
    <label>Tanggal Pemeriksaan <input type="date" name="tanggal" value="<?= esc(! empty($bap['tanggal']) ? $bap['tanggal'] : ($tgl_bawaan ?? '')) ?>" min="<?= esc($buku_min ?? '') ?>" max="<?= esc($buku_max ?? '') ?>"><span class="kecil-teks" style="display:block">Buku terbuka: <?= esc($buku_label ?? '') ?></span></label>
    <label>Pemeriksa Barang
      <select data-select-cari name="pemeriksa_barang">
        <option value="">(Pemeriksa pertama di Pengaturan)</option>
        <?php $pilihPemeriksa = trim((string) ($bap['pemeriksa_barang'] ?? '')); ?>
        <?php foreach ($pemeriksa_opsi ?? [] as $np): ?>
          <option value="<?= esc($np, 'attr') ?>"<?= $pilihPemeriksa === $np ? ' selected' : '' ?>><?= esc($np) ?></option>
        <?php endforeach; ?>
        <?php if ($pilihPemeriksa !== '' && ! in_array($pilihPemeriksa, $pemeriksa_opsi ?? [], true)): ?>
          <option value="<?= esc($pilihPemeriksa, 'attr') ?>" selected><?= esc($pilihPemeriksa) ?></option>
        <?php endif; ?>
      </select>
      <span class="kecil-teks" style="display:block">Satu orang pemeriksa untuk BAP ini (dari Pengaturan).</span>
    </label>
    <label>Tanggal SPK <input type="date" value="<?= esc($spk['tanggal'] ?? '') ?>" readonly></label>
    <label>Tanggal Mulai SPK <input type="date" value="<?= esc($spk['tgl_mulai'] ?? '') ?>" readonly></label>
    <label>Tanggal Selesai SPK <input type="date" value="<?= esc($spk['tgl_selesai'] ?? '') ?>" readonly></label>
  </div>
  <table data-paginasi="25" style="margin-top:14px">
    <tr><th>Nama Barang</th><th class="angka">Jumlah</th><th>Satuan</th><th>Spesifikasi</th><th>Kondisi</th><th>Keterangan</th></tr>
    <?php foreach ($items as $it): ?>
    <tr>
      <td><?= esc($it['nama']) ?></td>
      <td class="angka"><?= des2((float) $it['qty']) ?></td>
      <td><?= esc($it['satuan'] ?? '') ?></td>
      <td>
        <select data-select-cari name="spesifikasi[<?= (int) $it['bd_id'] ?>]" style="width:150px">
          <?php foreach (['Sesuai', 'Belum Sesuai'] as $sp): ?>
            <option<?= ($it['spesifikasi'] ?? 'Sesuai') === $sp ? ' selected' : '' ?>><?= $sp ?></option>
          <?php endforeach; ?>
        </select>
      </td>
      <td>
        <select data-select-cari name="kondisi[<?= (int) $it['bd_id'] ?>]" style="width:140px">
          <?php foreach (['Baik', 'Cukup', 'Kurang', 'Tidak Sesuai'] as $k): ?>
            <option<?= $it['kondisi'] === $k ? ' selected' : '' ?>><?= $k ?></option>
          <?php endforeach; ?>
        </select>
      </td>
      <td><input name="keterangan[<?= (int) $it['bd_id'] ?>]" value="<?= esc($it['keterangan'] ?? '') ?>"></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <div class="aksi md:col-span-2"><button type="submit"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('simpan') ?></span> Simpan BAP</button>
  <a class="tombol abu" href="<?= base_url('dokumen') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('kembali') ?></span> Kembali</a>
  <a class="tombol abu" href="<?= base_url('dokumen/cetak-bap/' . $bap['id']) ?>" target="_blank" title="Cetak BAP"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak BAP</a></div>
</form>
</div>
