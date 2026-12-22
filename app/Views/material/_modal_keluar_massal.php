<?php
/* Modal Keluar Massal Buku Material (keputusan AMWAL 13 Des 2026):
   gedung tujuan + tanggal (+ No. BPB) + keterangan diisi sekali
   untuk semua baris (22 Des 2026), baris bahan dinamis satu baris
   sejajar (bahan + jumlah keluar + hapus), simpan semua sekaligus transaksional ke
   material/simpan-massal (satu baris gagal = semua batal). Penjaga
   sumber/peruntukan per baris dirender JS halaman (sumber BAST/SPK
   FIFO + peruntukan gedung; peringatan merah wajib konfirmasi
   eksplisit modal #mk-ya sebelum simpan, server mencatat audit).
   Opsi dibangun dari data controller ($gedung/$bahan_pilih) —
   partial tidak mewarisi variabel lokal material/index. */
$opsiGedung = ['' => '— gudang bersama / belum ditentukan —'];
foreach ($gedung ?? [] as $gMassal) {
    $opsiGedung[(int) $gMassal['id']] = (string) $gMassal['nama'];
}
$opsiBahan = ['' => '— pilih bahan —'];
foreach ($bahan_pilih ?? [] as $bMassal) {
    $opsiBahan[(int) $bMassal['id']] = [
        'label' => $bMassal['kode'] . ' — ' . $bMassal['nama'] . ' — sisa ' . des2((float) $bMassal['stok']) . ' ' . ($bMassal['satuan'] ?? ''),
        'data' => ['stok' => (float) $bMassal['stok'], 'satuan' => (string) ($bMassal['satuan'] ?? '')],
    ];
}
?>
<div id="modal-keluar-massal" class="mk-lapik" hidden data-form-modal>
  <div class="mk-kartu fm-kartu" role="dialog" aria-modal="true" aria-labelledby="modal-keluar-massal-judul" style="max-width:880px;width:96vw;max-height:92vh;overflow-y:auto;text-align:left">
    <div class="fm-kepala">
      <h3 id="modal-keluar-massal-judul">Catat Keluar Massal</h3>
    </div>
    <form id="form-keluar-massal" method="post" novalidate action="<?= base_url('material/simpan-massal') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="konfirmasi_penjaga" value="">
      <div class="fm-isi">
        <div class="galat" id="galat-keluar-massal" hidden style="margin-bottom:12px"></div>
        <p class="kecil-teks" style="margin:0 0 12px">Gedung tujuan, tanggal, dan keterangan diisi <strong>sekali</strong> untuk semua baris; satu baris gagal berarti <strong>semua baris batal</strong>.<?= tombol_info('modal-info-keluar-massal', 'Informasi keluar massal') ?></p>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-x-4 gap-y-4">
          <div class="fm-field"><div class="fm-kotak-field">
            <label for="massal-tanggal">Tanggal</label>
            <input type="date" id="massal-tanggal" name="tanggal" value="<?= esc(date('Y-m-d')) ?>">
          </div></div>
          <div class="fm-field"><div class="fm-kotak-field">
            <label for="massal-no-bpb">No. BPB</label>
            <input type="text" id="massal-no-bpb" name="no_bpb" value="<?= esc($no_bpb_baru ?? '1') ?>">
          </div></div>
          <div class="fm-field"><div class="fm-kotak-field">
            <label for="massal-gedung">Gedung Tujuan</label>
            <select id="massal-gedung" name="gedung_id">
              <?php foreach ($opsiGedung as $nilaiGedung => $labelGedung): ?>
              <option value="<?= esc((string) $nilaiGedung, 'attr') ?>"><?= esc((string) $labelGedung) ?></option>
              <?php endforeach; ?>
            </select>
          </div></div>
        </div>
        <div id="rek-massal" style="margin:10px 0 0"><span class="kecil-teks" id="rek-massal-teks"></span> <button type="button" class="kecil" id="rek-massal-pakai" hidden><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('centang') ?></span> Pakai Rekomendasi</button></div>
        <div id="baris-keluar-massal" style="margin-top:14px"></div>
        <div class="fm-field" style="margin:4px 0 12px"><div class="fm-kotak-field">
          <label for="massal-keterangan">Keterangan (untuk semua baris)</label>
          <input type="text" id="massal-keterangan" name="keterangan_bersama" value="">
        </div></div>
        <button type="button" class="tombol kecil abu" id="tambah-baris-massal" title="Tambah baris bahan"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Tambah Baris</button>
      </div>
      <div class="fm-kaki">
        <button type="button" data-fm-tutup><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('silang') ?></span> Batal</button>
        <button type="submit" class="tombol" id="simpan-keluar-massal"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('keluar') ?></span> Catat Semua</button>
      </div>
    </form>
    <template id="templat-baris-massal">
      <div class="baris-massal" style="margin:0 0 10px">
        <div style="display:flex;gap:8px;align-items:flex-end;flex-wrap:wrap">
          <div class="fm-field" style="flex:1 1 260px;min-width:0"><div class="fm-kotak-field">
            <label>Bahan</label>
            <select name="bahan_id[]" class="massal-bahan">
              <?php foreach ($opsiBahan as $nilaiBahan => $labelBahan): ?>
              <?php if (is_array($labelBahan)): ?>
              <option value="<?= esc((string) $nilaiBahan, 'attr') ?>" data-stok="<?= esc((string) ($labelBahan['data']['stok'] ?? 0), 'attr') ?>" data-satuan="<?= esc((string) ($labelBahan['data']['satuan'] ?? ''), 'attr') ?>"><?= esc((string) $labelBahan['label']) ?></option>
              <?php else: ?>
              <option value="<?= esc((string) $nilaiBahan, 'attr') ?>"><?= esc((string) $labelBahan) ?></option>
              <?php endif; ?>
              <?php endforeach; ?>
            </select>
          </div></div>
          <div class="fm-field" style="flex:0 1 150px"><div class="fm-kotak-field">
            <label>Jumlah Keluar</label>
            <input type="text" inputmode="decimal" name="keluar[]" class="massal-qty" value="">
          </div></div>
          <span class="massal-satuan kecil-teks" style="flex:0 0 auto;min-width:34px;padding-bottom:10px"></span>
          <button type="button" class="tombol kecil bahaya-garis massal-hapus-baris" title="Hapus baris ini" aria-label="Hapus baris ini" style="flex:0 0 auto;margin-bottom:2px"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span></button>
        </div>
        <div class="penjaga-baris" hidden style="margin-top:8px"></div>
      </div>
    </template>
  </div>
</div>
<?= modal_info('modal-info-keluar-massal', 'Informasi Keluar Massal', '<p style="margin-top:0;text-align:left">Baris yang bermasalah menampilkan kotak penjaga ringkas di bawahnya: <strong>sumber</strong> bahan (BAST/SPK masuk tertua yang stoknya tersisa), <strong>peruntukan gedungnya</strong> (daftar lengkap di lipatan), dan stok. Baris yang gedung tujuannya bukan peruntukan bahan itu atau jumlahnya melebihi sisa kebutuhan gedung itu diberi <strong>peringatan merah</strong> dan hanya tersimpan sesudah Bapak/Ibu mengonfirmasikannya — keputusan tercatat di Jejak Audit. Tanggal mengikuti rekomendasi bulan masuk bahan pertama yang dipilih (label asal di bawah isian tanggal); ubahan manual tidak ditimpa.</p>') ?>
