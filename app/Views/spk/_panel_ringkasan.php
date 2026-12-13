<?php
/* Partial spk/detail: panel ringkasan SPK (desain ulang 26 Nov 2026) — fakta kepala SPK dalam kisi + Ubah SPK lewat modal helper form_modal (_modal_ubah_spk). Keterangan status = tahap kini turunan $alur (audit GUI 13 Des 2026), selaras stepper Progres. Tindak lanjut analisis kerapian 13 Des 2026: informasi dua kolom label : nilai, status satu lencana utuh, satu penunjuk langkah berikutnya, sublabel beda Cetak Penyedia/Pengingat, Cetak Penyedia nonaktif bila penyedia belum diisi. */
$statusSpkKini = statusSpk($s);
$penyediaKosong = trim((string) ($s['penyedia'] ?? '')) === '' && trim((string) ($s['penerima_manual'] ?? '')) === '';
if ($statusSpkKini === 'Batal') {
    $keteranganStatus = 'pencadangan pagu bebas';
} elseif ((int) ($alur['rincian'] ?? 0) === 0) {
    $keteranganStatus = 'belum ada rincian';
} elseif ((int) ($alur['bap']['terbap'] ?? 0) < (int) ($alur['rincian'] ?? 0)) {
    $keteranganStatus = 'menunggu BAP';
} elseif ((int) ($alur['bast']['jumlah'] ?? 0) === 0 || (int) ($alur['bast']['bap_belum_bast'] ?? 0) > 0) {
    $keteranganStatus = 'menunggu BAST';
} elseif ((int) ($alur['invoice']['jumlah'] ?? 0) === 0) {
    $keteranganStatus = 'menunggu invoice';
} elseif ((int) ($alur['invoice']['belum_bayar'] ?? 0) > 0) {
    $keteranganStatus = 'menunggu pembayaran';
} else {
    $keteranganStatus = 'selesai';
}
// Satu langkah berikutnya yang ditonjolkan (turunan keadaan yang sama
// dengan stepper): teks + satu tombol menuju tempat mengerjakannya.
$langkahBerikutnya = null;
if ($statusSpkKini === 'Batal') {
    $langkahBerikutnya = ['teks' => 'SPK ini dibatalkan — pencadangan pagunya bebas. Aktifkan kembali bila akan dilanjutkan.', 'tombol' => null];
} elseif ($penyediaKosong) {
    $langkahBerikutnya = ['teks' => 'Berikutnya: lengkapi penyedia SPK ini.', 'tombol' => 'ubah'];
} elseif ((int) ($alur['rincian'] ?? 0) === 0) {
    $langkahBerikutnya = ['teks' => 'Berikutnya: tambah baris barang pada SPK ini.', 'tombol' => ['label' => 'Ke Baris Barang', 'href' => '#panel-barang']];
} elseif ((int) ($alur['bap']['terbap'] ?? 0) < (int) ($alur['rincian'] ?? 0)) {
    $langkahBerikutnya = ['teks' => 'Berikutnya: buat BAP (pemeriksaan barang) untuk SPK ini.', 'tombol' => ['label' => 'Ke Panel BAP', 'href' => '#panel-bap-bast']];
} elseif ((int) ($alur['bast']['jumlah'] ?? 0) === 0 || (int) ($alur['bast']['bap_belum_bast'] ?? 0) > 0) {
    $langkahBerikutnya = ['teks' => 'Berikutnya: buat BAST (serah terima) dari BAP yang sudah ada.', 'tombol' => ['label' => 'Ke Panel BAST', 'href' => '#panel-bap-bast']];
} elseif ((int) ($alur['invoice']['jumlah'] ?? 0) === 0) {
    $langkahBerikutnya = ['teks' => 'Berikutnya: buat invoice untuk SPK ini.', 'tombol' => ['label' => 'Ke Panel Invoice', 'href' => '#panel-bap-bast']];
} elseif ((int) ($alur['invoice']['belum_bayar'] ?? 0) > 0) {
    $idInvBelumBayar = (int) ($alur['invoice']['invoice_belum_bayar_id'] ?? 0);
    $langkahBerikutnya = ['teks' => 'Berikutnya: catat pembayaran invoice di Jurnal Pembayaran.', 'tombol' => ['label' => 'Catat Pembayaran', 'href' => base_url('invoice/jurnal' . ($idInvBelumBayar > 0 ? '?invoice=' . $idInvBelumBayar : ''))]];
} else {
    $langkahBerikutnya = ['teks' => 'Rantai SPK ini selesai: BAP, BAST, Invoice, dan pembayaran tercatat — tinggal cetak berkasnya.', 'tombol' => null];
}
$dataUbahSpk = esc(json_encode([
    'id' => (int) $s['id'], 'nomor' => (int) $s['nomor'], 'paket' => (string) ($s['paket'] ?? ''),
    'penyedia_id' => $s['penyedia_id'] !== null ? (int) $s['penyedia_id'] : '', 'penerima_manual' => (string) ($s['penerima_manual'] ?? ''),
    'ttd_penyedia' => (string) ($s['ttd_asli'] ?? ''), 'tanggal' => (string) ($s['tanggal'] ?? ''),
    'tgl_mulai' => (string) ($s['tgl_mulai'] ?? ''), 'tgl_selesai' => (string) ($s['tgl_selesai'] ?? ''),
    'gedung_id' => $s['gedung_id'] !== null ? (int) $s['gedung_id'] : '',
], JSON_UNESCAPED_UNICODE), 'attr');
?>
<details class="panel panel-lipat" data-lipat-id="spk-detail-spk-nomor" open>
  <summary>SPK Nomor <?= fmtSpk($s['nomor']) ?> — <?= esc($s['paket'] ?? '') ?></summary>

  <div class="info-spk">
    <div class="info-baris"><span class="info-label">Tanggal SPK</span><strong><?= esc(tgl($s['tanggal'] ?? null)) ?></strong></div>
    <div class="info-baris"><span class="info-label">Periode Pelaksanaan</span><strong><?= esc(tgl($s['tgl_mulai'] ?? null)) ?> s.d. <?= esc(tgl($s['tgl_selesai'] ?? null)) ?></strong></div>
    <div class="info-baris"><span class="info-label">Status</span><span><span class="lencana <?= kelasStatusSpk($statusSpkKini) ?>"><?= esc($statusSpkKini) ?> · <?= esc($keteranganStatus) ?></span></span></div>
    <div class="info-baris"><span class="info-label">Penyedia</span><span><?php if (trim((string) ($s['penyedia'] ?? '')) !== ''): ?><strong><?= esc($s['penyedia']) ?></strong><?php if (! empty($s['penerima_manual'])): ?> <span class="lencana abu">penyedia Masyarakat</span><?php endif; ?><span class="kecil-teks info-sub">Tanda tangan: <?= esc($s['ttd_penyedia'] ?? '—') ?></span><?php else: ?><strong>— belum diisi</strong><span class="kecil-teks info-sub">Klik Ubah SPK untuk melengkapi penyedia.</span><?php endif; ?></span></div>
    <div class="info-baris"><span class="info-label">Gedung Tujuan</span><strong><?= ! empty($gabungan) ? 'Gabungan beberapa gedung' : esc(($gedung_spk ?? null) ?: '—') ?></strong></div>
    <div class="info-baris"><span class="info-label">Nilai Paket</span><span><strong><?= rp($nilai_paket) ?></strong> <span class="kecil-teks">(<?= count($detail) ?> rincian)</span></span></div>
  </div>
  <div class="langkah-berikutnya">
    <span><?= esc($langkahBerikutnya['teks']) ?></span>
    <?php if ($langkahBerikutnya['tombol'] === 'ubah'): ?>
    <button type="button" class="tombol kecil abu" onclick="bukaFormModal('modal-ubah-spk', <?= $dataUbahSpk ?>)"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('pensil') ?></span> Lengkapi Penyedia</button>
    <?php elseif (is_array($langkahBerikutnya['tombol'])): ?>
    <a class="tombol kecil<?= $langkahBerikutnya['tombol']['label'] === 'Catat Pembayaran' ? '' : ' abu' ?>" href="<?= esc($langkahBerikutnya['tombol']['href'], 'attr') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg($langkahBerikutnya['tombol']['label'] === 'Catat Pembayaran' ? 'uang' : 'panah') ?></span> <?= esc($langkahBerikutnya['tombol']['label']) ?></a>
    <?php endif; ?>
  </div>
  <p style="margin:12px 0 0;display:flex;gap:8px;flex-wrap:wrap;align-items:flex-start">
    <button type="button" class="tombol abu" onclick="bukaFormModal('modal-ubah-spk', <?= $dataUbahSpk ?>)"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('pensil') ?></span> Ubah SPK</button>
    <span class="tombol-berlabel">
      <?php if ($penyediaKosong): ?>
      <button type="button" class="tombol abu" disabled title="Cetak Penyedia tersedia sesudah penyedia diisi"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak Penyedia</button>
      <small>isi penyedia dulu</small>
      <?php else: ?>
      <a class="tombol abu" href="<?= base_url('dokumen/cetak-spk/' . $s['id']) ?>" target="_blank" title="Halaman cetak untuk penyedia: baris bahan tergabung saja, tanpa informasi pekerja dan peruntukan"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak Penyedia</a>
      <small>tanpa pekerja &amp; peruntukan</small>
      <?php endif; ?>
    </span>
    <span class="tombol-berlabel">
      <a class="tombol abu" href="<?= base_url('dokumen/cetak-spk/' . $s['id'] . '?cetak=pengingat') ?>" target="_blank" title="Halaman cetak internal lengkap: baris bahan + peruntukan per pekerjaan/gedung + kebutuhan tenaga kerja"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak Pengingat</a>
      <small>lengkap, untuk internal</small>
    </span>
    <a class="tombol abu" href="<?= base_url('spk') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('spk') ?></span> Register SPK</a>
    <?php if ($statusSpkKini === 'Batal'): ?>
    <form class="inline" method="post" action="<?= base_url('spk/aktifkan/' . (int) $s['id']) ?>" data-konfirmasi="Aktifkan kembali SPK <?= fmtSpk($s['nomor']) ?>? Statusnya kembali otomatis dari invoice-nya dan pencadangan pagunya berlaku lagi." data-konfirmasi-judul="Aktifkan Kembali SPK" data-konfirmasi-tombol="Ya, Aktifkan"><?= csrf_field() ?><button type="submit" class="tombol abu" title="Aktifkan Kembali SPK" aria-label="Aktifkan Kembali SPK"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('putar') ?></span> Aktifkan</button></form>
    <?php endif; ?>
  </p>
</details>
