<?php
/* Partial spk/detail: modal Tambah Baris Barang (keputusan Wilda
   13 Des 2026, menggantikan formulir di bawah tabel). Pola modal
   mk-lapik + data-form-modal yang sama dengan modal lain (tutup
   lewat Batal/Escape (klik latar tidak menutup) — form-modal.js), tetapi form
   POST biasa (tanpa data-fm-form) ke endpoint yang sama
   spk/detail-tambah dengan nama field yang sama, sehingga perilaku
   simpan (redirect + pesan) tidak berubah. Dirender di detail.php
   di luar panel agar tetap tampil; dibuka bukaTambahBaris()
   (_skrip.php) dari tombol + Tambah Baris di panel Baris Barang,
   hanya dirender bila rincian tidak terkunci. */
?>
<div id="modal-tambah-baris" class="mk-lapik" hidden data-form-modal>
  <div class="mk-kartu fm-kartu" role="dialog" aria-modal="true" aria-labelledby="modal-tambah-baris-judul" style="max-width:640px;width:94vw">
    <div class="fm-kepala"><h3 id="modal-tambah-baris-judul">Tambah Baris Barang</h3></div>
    <form id="form-tambah-baris" method="post" action="<?= base_url('spk/detail-tambah/' . $s['id']) ?>" data-tanpa-peringatan>
      <?= csrf_field() ?>
      <div class="fm-isi">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-4">
          <div class="fm-field md:col-span-2"><div class="fm-kotak-field">
            <select name="bahan_id" id="pilihBahan" required data-select-cari data-placeholder="Ketik untuk mencari bahan…">
              <option value="">— pilih bahan —</option>
              <?php foreach ($bahan as $b): ?>
                <option value="<?= (int) $b['id'] ?>" data-harga="<?= (int) $b['harga_acuan'] ?>" data-sisa="<?= $b['sisa_butuh'] === null ? '' : esc(polos($b['sisa_butuh'], 3)) ?>" data-satuan="<?= esc((string) ($b['satuan'] ?? ''), 'attr') ?>" data-sumber="<?= esc((string) ($b['sumber_acuan'] ?? 'RAB'), 'attr') ?>"><?= esc($b['kode']) ?> — <?= esc($b['nama']) ?> (<?= esc($b['satuan'] ?? '') ?>)<?= $b['sisa_butuh'] !== null ? ' · sisa kebutuhan ' . esc(des2((float) $b['sisa_butuh'])) : '' ?></option>
              <?php endforeach; ?>
            </select>
            <label class="fm-label" for="pilihBahan">Bahan <span class="fm-wajib" aria-hidden="true">*</span></label>
          </div></div>
          <div class="fm-field"><div class="fm-kotak-field">
            <input type="text" inputmode="decimal" name="qty" id="qtyIsi" placeholder="0,00" required style="text-align:right">
            <label class="fm-label" for="qtyIsi">Qty <span class="fm-wajib" aria-hidden="true">*</span></label>
          </div></div>
          <div class="fm-field"><div class="fm-kotak-field">
            <input type="text" inputmode="numeric" data-uang name="harga" step="1" id="hargaIsi" placeholder="otomatis">
            <label class="fm-label" for="hargaIsi">Harga Satuan (kosongkan = harga acuan)</label>
          </div></div>
          <div class="fm-field md:col-span-2">
            <span class="chip-nomor" id="chip-acuan-baris" hidden></span>
          </div>
          <div class="fm-field md:col-span-2" style="display:flex;justify-content:space-between;align-items:center;gap:12px">
            <label style="display:inline-flex;gap:6px;align-items:center"><input type="checkbox" name="pajak" value="1" id="pajakIsi" style="width:auto"> Kena PPN</label>
            <strong id="total-baris-hidup">Total baris: Rp 0</strong>
          </div>
        </div>
        <p class="kecil-teks" style="margin:12px 0 2px">Harga acuan diambil berjenjang: harga negosiasi → harga penawaran → harga RAB.</p>
      </div>
      <div class="fm-kaki">
        <button type="button" class="tombol abu" data-fm-tutup><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('silang') ?></span> Batal</button>
        <button type="submit" name="lagi" value="1" class="tombol abu"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Simpan &amp; Tambah Lagi</button>
        <button type="submit" class="tombol"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('simpan') ?></span> Simpan</button>
      </div>
    </form>
  </div>
</div>
