<?php /* Partial spk/detail: formulir Tambah Baris Barang, menyatu di
   dalam panel Baris Barang di bawah tabelnya (audit GUI 13 Des 2026;
   sebelumnya panel lipat terpisah). Di-include _panel_barang hanya
   bila rincian tidak terkunci. */ ?>
  <h3 style="margin:16px 0 8px">Tambah Baris Barang</h3>
  <form class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-3" method="post" action="<?= base_url('spk/detail-tambah/' . $s['id']) ?>">
    <?= csrf_field() ?>
    <label>Bahan
      <select name="bahan_id" id="pilihBahan" required data-select-cari data-placeholder="— pilih bahan —">
        <option value="">— pilih bahan —</option>
        <?php foreach ($bahan as $b): ?>
          <option value="<?= (int) $b['id'] ?>" data-harga="<?= (int) $b['harga_acuan'] ?>" data-sisa="<?= $b['sisa_butuh'] === null ? '' : esc(polos($b['sisa_butuh'], 3)) ?>"><?= esc($b['kode']) ?> — <?= esc($b['nama']) ?> (<?= esc($b['satuan'] ?? '') ?>)<?= $b['sisa_butuh'] !== null ? ' · sisa kebutuhan ' . esc(des2((float) $b['sisa_butuh'])) : '' ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Qty <input type="text" inputmode="decimal" name="qty" id="qtyIsi" placeholder="0,00" required></label>
    <label>Harga Satuan (kosongkan = harga acuan) <input type="text" inputmode="numeric" data-uang name="harga" step="1" id="hargaIsi" placeholder="otomatis"></label>
    <label>Kena PPN
      <select data-select-cari name="pajak"><option value="0">Tidak</option><option value="1">Ya</option></select>
    </label>
    <div class="aksi md:col-span-2"><button type="submit">Tambah Baris</button></div>
  </form>
  <p class="kecil-teks">Harga acuan diambil berjenjang: harga negosiasi → harga penawaran → harga RAB.</p>
