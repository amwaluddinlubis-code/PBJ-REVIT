<?php
/* Partial spk/detail: panel baris barang SPK (register detail).
   Tindak lanjut analisis kerapian 13 Des 2026: baris tampil ringkas,
   ubah qty/harga/PPN lewat mode edit per baris (tombol Ubah membuka
   input di baris itu + Simpan/Batal; kontrak POST spk/detail-ubah
   dan nama field sama persis), kolom Kode hanya tampil bila ada
   baris berkode, Hapus merah garis tepi, dan tambah baris lewat
   modal (_panel_tambah, dirender di detail.php) dari tombol
   + Tambah Baris. */
$adaKode = false;
foreach ($detail as $dCek) {
    if (trim((string) ($dCek['kode'] ?? '')) !== '') {
        $adaKode = true;
        break;
    }
}
$kolomSebelumTotal = ($adaKode ? 1 : 0) + 1 + (! empty($gabungan) ? 1 : 0) + 3; // Kode? Nama Gedung? Qty Satuan Harga
?>
<details class="panel panel-lipat" data-lipat-id="spk-detail-baris-barang-spk" id="panel-barang" open>
  <summary>Baris Barang SPK<?= tombol_info('modal-info-baris-barang', 'Informasi baris barang SPK') ?></summary>
<?php if ($detail === []): ?>
  <p style="margin-top:0"><strong>SPK ini belum mempunyai rincian.</strong> Tambahkan lewat tombol <strong>Tambah Baris</strong> di bawah tabel ini, atau buat SPK-nya dari <a href="<?= base_url('rencana-belanja') ?>">Rencana Belanja</a> / <a href="<?= base_url('rencana-mingguan') ?>">Rencana Mingguan</a> agar rinciannya terisi otomatis. Tanpa rincian, BAP belum bisa dibuat dari halaman <a href="<?= base_url('dokumen') ?>">Dokumen</a>.</p>
<?php endif; ?>
<?php if (! empty($rincian_terkunci)): ?>
  <p style="margin-top:0"><strong>Rincian terkunci.</strong> <?= esc($rincian_terkunci) ?></p>
<?php endif; ?>
<table data-paginasi="10">
  <tr><?php if ($adaKode): ?><th>Kode</th><?php endif; ?><th>Nama Bahan</th><?php if (! empty($gabungan)): ?><th>Gedung Tujuan</th><?php endif; ?><th class="angka">Qty</th><th>Satuan</th><th class="angka">Harga</th><th class="angka">Total</th><th class="angka">PPN</th><th></th></tr>
  <?php $grand = 0; $grandPpn = 0; foreach ($detail as $d): $grand += (float) $d['total']; $grandPpn += (float) $d['ppn']; ?>
  <tr data-baris-detail>
    <?php if ($adaKode): ?><td><?= esc($d['kode']) ?></td><?php endif; ?>
    <td><?= esc($d['nama']) ?></td>
    <?php if (! empty($gabungan)): ?><td><?= esc($d['gedung_rincian'] ?? '—') ?></td><?php endif; ?>
    <td class="angka">
      <span class="tampil-saja"><?= des2((float) $d['qty']) ?></span>
      <span class="edit-saja"><input form="form-ubah-detail-<?= (int) $d['id'] ?>" type="text" inputmode="decimal" name="qty" value="<?= esc(number_format((float) $d['qty'], 2, ',', '')) ?>" style="width:80px;text-align:right" aria-label="Qty"></span>
    </td>
    <td><?= esc($d['satuan'] ?? '') ?></td>
    <td class="angka">
      <span class="tampil-saja"><?= rp($d['harga']) ?></span>
      <span class="edit-saja"><input form="form-ubah-detail-<?= (int) $d['id'] ?>" type="text" inputmode="numeric" data-uang name="harga" step="1" value="<?= esc($d['harga']) ?>" style="width:110px" aria-label="Harga"></span>
    </td>
    <td class="angka"><?= rp($d['total']) ?></td>
    <td class="angka">
      <span class="tampil-saja"><?= $d['ppn'] ? rp($d['ppn']) : '—' ?></span>
      <span class="edit-saja"><label class="kecil-teks"><input form="form-ubah-detail-<?= (int) $d['id'] ?>" type="checkbox" name="pajak" value="1" style="width:auto"<?= $d['pajak'] ? ' checked' : '' ?>> kena PPN</label></span>
    </td>
    <td style="white-space:nowrap;text-align:right">
      <?php if (empty($rincian_terkunci)): ?>
      <form class="inline" id="form-ubah-detail-<?= (int) $d['id'] ?>" method="post" action="<?= base_url('spk/detail-ubah/' . $d['id']) ?>"><?= csrf_field() ?></form>
      <span class="tampil-saja">
        <button type="button" class="tombol kecil abu" data-ubah-baris><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('pensil') ?></span> Ubah</button>
        <form class="inline" method="post" action="<?= base_url('spk/detail-hapus/' . $d['id']) ?>" data-konfirmasi="Hapus baris ini?">
          <?= csrf_field() ?>
          <button type="submit" class="tombol kecil bahaya-garis"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Hapus</button>
        </form>
      </span>
      <span class="edit-saja">
        <button type="submit" form="form-ubah-detail-<?= (int) $d['id'] ?>" class="tombol kecil"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('simpan') ?></span> Simpan</button>
        <button type="button" class="tombol kecil abu" data-batal-ubah><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('silang') ?></span> Batal</button>
      </span>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
  <tr class="baris-total"><th colspan="<?= $kolomSebelumTotal ?>" style="text-align:right">TOTAL</th><th class="angka"><?= rp($grand) ?></th><th class="angka"><?= rp($grandPpn) ?></th><th></th></tr>
</table>
<?php if (empty($rincian_terkunci)): ?>
  <p style="margin:12px 0 0"><button type="button" class="tombol" onclick="bukaTambahBaris()"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Tambah Baris</button></p>
<?php endif; ?>
</details>
<?= modal_info('modal-info-baris-barang', 'Informasi Baris Barang SPK', '<p style="margin-top:0;text-align:left">Rincian bahan yang dipesan pada SPK ini. Tambah baris lewat tombol <strong>Tambah Baris</strong> (formulir modal; bahan dapat dicari dengan mengetik, qty terisi sisa kebutuhan, harga kosong berarti harga acuan). Ubah qty/harga/PPN per baris lewat tombol <strong>Ubah</strong> pada barisnya. Bahan yang sama digabungkan ke baris yang ada bila harga dan pajaknya sama.</p>') ?>
