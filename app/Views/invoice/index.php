<?php /* Register Invoice: tabel helper tabel_bantu + modal form_modal
   (partial invoice/_modal_form). Baris merah + ⚠ = nilai invoice tidak
   sama dengan total SPK terkait. */ ?>
<?php $ringkas = $ringkas_keuangan ?? ['jumlah_invoice' => count($inv), 'belum_bayar' => 0, 'total' => 0, 'sisa' => 0]; ?>
<div class="panel" aria-label="Workspace keuangan ringkas" style="margin-bottom:12px">
  <div style="display:flex;gap:12px;align-items:center;justify-content:space-between;flex-wrap:wrap">
    <div>
      <span class="dashboard-kicker">Workspace keuangan</span>
      <h2 style="margin:0">Tagihan dan pembayaran</h2>
      <p class="kecil-teks" style="margin:2px 0 0">Invoice dicatat di sini; arus kas keluar dicatat lewat Jurnal Pembayaran.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a class="tombol" href="<?= base_url('invoice/jurnal') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('uang') ?></span> Catat Pembayaran</a>
      <a class="tombol abu" href="<?= base_url('keuangan') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('grid') ?></span> Workspace Keuangan</a>
    </div>
  </div>
  <div class="kartu-kpi ringkas" style="margin-top:10px;grid-template-columns:repeat(auto-fit,minmax(160px,240px));justify-content:start">
    <div class="kpi"><div class="label">Invoice terdaftar</div><div class="nilai"><?= (int) $ringkas['jumlah_invoice'] ?></div></div>
    <div class="kpi"><div class="label">Belum dibayar</div><div class="nilai"><?= (int) $ringkas['belum_bayar'] ?></div></div>
    <div class="kpi"><div class="label">Nilai tagihan (bruto)</div><div class="nilai">Rp <?= rp($ringkas['total']) ?></div></div>
    <?php if ((float) $ringkas['sisa'] !== (float) $ringkas['total']): ?>
    <div class="kpi"><div class="label">Sisa harus dibayar</div><div class="nilai">Rp <?= rp($ringkas['sisa']) ?></div></div>
    <?php endif; ?>
  </div>
</div>
<div class="aksi md:col-span-2" style="margin:0 0 12px"><button type="button" class="tombol" onclick="bukaInvoiceBaru()"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Invoice Baru</button>
<a class="tombol abu" href="<?= base_url('invoice/jurnal') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('jurnal') ?></span> Jurnal Pembayaran</a>
<a class="tombol abu" href="<?= base_url('dokumen') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('kembali') ?></span> Dokumen BAP &amp; BAST</a></div>
<div class="panel" data-bulk-akar x-data="komponenBulk('form-bulk-invoice','ids-invoice')">
<?php
$ikonPensil = '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('pensil') . '</span>';
// Total SPK Terkait duplikat Nilai Invoice pada keadaan normal —
// kolomnya hanya tampil bila ada invoice yang nilainya beda.
$adaBeda = false;
foreach ($inv as $i) {
    $adaBeda = $adaBeda || (float) $i['nilai'] !== (float) $i['total_spk'];
}
$barisInv = [];
foreach ($inv as $i) {
    $beda = (float) $i['nilai'] !== (float) $i['total_spk'];
    $selInv = [
        ['html' => '<input type="checkbox" data-pilih value="' . (int) $i['id'] . '" x-model="terpilih">'],
        fmtInvoice($i['nomor_urut']),
        (string) ($i['no_toko'] ?? '—'),
        (string) tgl($i['tanggal'] ?? null),
        ['html' => '<a href="' . base_url('spk/detail/' . $i['spk_id']) . '">' . fmtSpk($i['spk_nomor']) . '</a>'],
        (string) ($i['penyedia'] ?? '—'),
        ['teks' => rp($i['nilai']), 'angka' => true],
    ];
    if ($adaBeda) {
        $selInv[] = ['teks' => rp($i['total_spk']) . ($beda ? ' ⚠' : ''), 'angka' => true];
    }
    $selInv[] = ['html' => '<span class="lencana ' . ($i['status'] === 'Sudah Bayar' ? 'hijau' : 'kuning') . '" style="font-weight:700;border:1px solid currentColor">' . esc($i['status']) . '</span>'];
    $selInv[] = ['html' => ($i['status'] !== 'Sudah Bayar' ? '<a class="tombol kecil" href="' . base_url('invoice/jurnal?invoice=' . (int) $i['id']) . '">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('uang') . '</span> Bayar</a> ' : '') . '<button type="button" class="tombol kecil abu" onclick="bukaInvoiceUbah(' . (int) $i['id'] . ')">' . $ikonPensil . ' Ubah</button> <a class="tombol kecil abu" href="' . base_url('invoice/cetak/' . $i['id']) . '" target="_blank">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('cetak') . '</span> Cetak</a>'];
    $barisInv[] = ['class' => $beda ? 'negatif' : '', 'sel' => $selInv];
}
$kolomInv = [
    ['judul_html' => '<input type="checkbox" title="Pilih semua invoice" @change="pilihSemua($event)">', 'lebar' => '34px'],
    ['judul' => 'No.'],
    ['judul' => 'No. Invoice Toko'],
    ['judul' => 'Tanggal'],
    ['judul' => 'SPK'],
    ['judul' => 'Penyedia'],
    ['judul' => 'Nilai Tagihan (bruto)', 'angka' => true],
];
if ($adaBeda) {
    $kolomInv[] = ['judul' => 'Total SPK Terkait', 'angka' => true];
}
$kolomInv[] = ['judul' => 'Status'];
$kolomInv[] = ['judul' => ''];
if ($inv === []) {
    $barisInv[] = ['sel' => [['teks' => 'Belum ada invoice — catat tagihan penyedia lewat tombol Invoice Baru di atas sesudah SPK dan BAP/BAST-nya ada.', 'colspan' => count($kolomInv)]]];
}
echo tabel_bantu([
    'cari' => $inv === [] ? false : 'Cari invoice…',
    'paginasi' => 10,
    'kolom' => $kolomInv,
    'baris' => $barisInv,
]);
?>
<?php
$totNilai = array_sum(array_map(static fn ($x) => (float) $x['nilai'], $inv));
$totLunas = array_sum(array_map(static fn ($x) => $x['status'] === 'Sudah Bayar' ? (float) $x['nilai'] : 0.0, $inv));
?>
<p style="margin:10px 0 2px">Total nilai tagihan (bruto): <strong><?= rp($totNilai) ?></strong> · Sudah dibayar: <strong><?= rp($totLunas) ?></strong> · Belum dibayar: <strong><?= rp($totNilai - $totLunas) ?></strong></p>
<?php if ($adaBeda): ?><p class="kecil-teks">Baris merah + tanda ⚠ berarti nilai invoice tidak sama dengan total SPK terkait — periksa dokumen fisiknya sebelum membayar.</p><?php endif; ?>
<?php if ($inv !== []): ?>
<details class="zona-bahaya-lipat"><summary>Zona bahaya — Hapus Terpilih &amp; Kosongkan</summary><div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-top:10px"><form id="form-bulk-invoice" method="post" action="<?= base_url('invoice/hapus-massal') ?>" data-konfirmasi-judul="Hapus Invoice Terpilih" data-konfirmasi-tombol="Ya, Hapus" style="display:inline">
      <?= csrf_field() ?>
      <span id="ids-invoice"></span>
      <button type="button" class="tombol bahaya-garis" :disabled="terpilih.length === 0" @click="kirim('Hapus {n} invoice terpilih?')"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Hapus Terpilih (<span x-text="terpilih.length">0</span>)</button>
    </form><form method="post" action="<?= base_url('invoice/kosongkan') ?>" data-konfirmasi="Kosongkan daftar invoice sekolah ini? Semua <?= count($inv) ?> invoice aktif akan dihapus (hapus lunak)." data-konfirmasi-judul="Kosongkan Daftar Invoice" data-konfirmasi-tombol="Ya, Kosongkan" style="display:inline">
      <?= csrf_field() ?>
      <button type="submit" class="tombol kecil bahaya-garis" title="Kosongkan Daftar Invoice"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Kosongkan</button>
    </form></div></details>
<?php endif; ?>
</div>
<?= $this->include('invoice/_modal_form') ?>
