<?php
/* Partial spk/detail: panel ringkasan SPK (desain ulang 26 Nov 2026) — fakta kepala SPK dalam kisi + Ubah SPK lewat modal helper form_modal (_modal_ubah_spk). Keterangan status = tahap kini turunan $alur (audit GUI 13 Des 2026), selaras stepper Progres. */
$statusSpkKini = statusSpk($s);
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
?>
<details class="panel panel-lipat" data-lipat-id="spk-detail-spk-nomor" open>
  <summary>SPK Nomor <?= fmtSpk($s['nomor']) ?> — <?= esc($s['paket'] ?? '') ?></summary>

  <div class="grid grid-cols-1 md:grid-cols-2 gap-x-5 gap-y-2" style="margin-top:4px">
    <div><span class="kecil-teks">Tanggal SPK</span><br><strong><?= esc(tgl($s['tanggal'] ?? null)) ?></strong></div>
    <div><span class="kecil-teks">Periode Pelaksanaan</span><br><strong><?= esc(tgl($s['tgl_mulai'] ?? null)) ?> s.d. <?= esc(tgl($s['tgl_selesai'] ?? null)) ?></strong></div>
    <div><span class="kecil-teks">Status</span><br><span class="lencana <?= kelasStatusSpk($statusSpkKini) ?>"><?= esc($statusSpkKini) ?></span> <span class="kecil-teks">(<?= esc($keteranganStatus) ?>)</span></div>
    <div><span class="kecil-teks">Penyedia</span><br><?php if (trim((string) ($s['penyedia'] ?? '')) !== ''): ?><strong><?= esc($s['penyedia']) ?></strong><?php if (! empty($s['penerima_manual'])): ?> <span class="lencana abu">penyedia Masyarakat</span><?php endif; ?><br><span class="kecil-teks">Tanda tangan: <?= esc($s['ttd_penyedia'] ?? '—') ?></span><?php else: ?><strong>— belum diisi</strong><br><span class="kecil-teks">Klik Ubah SPK untuk melengkapi penyedia.</span><?php endif; ?></div>
    <div><span class="kecil-teks">Gedung Tujuan</span><br><strong><?= ! empty($gabungan) ? 'Gabungan beberapa gedung' : esc(($gedung_spk ?? null) ?: '—') ?></strong></div>
    <div><span class="kecil-teks">Nilai Paket</span><br><strong><?= rp($nilai_paket) ?></strong> <span class="kecil-teks">(<?= count($detail) ?> rincian)</span></div>
  </div>
  <p style="margin:12px 0 0">
    <button type="button" class="tombol" onclick="bukaFormModal('modal-ubah-spk', <?= esc(json_encode([
        'id' => (int) $s['id'], 'nomor' => (int) $s['nomor'], 'paket' => (string) ($s['paket'] ?? ''),
        'penyedia_id' => $s['penyedia_id'] !== null ? (int) $s['penyedia_id'] : '', 'penerima_manual' => (string) ($s['penerima_manual'] ?? ''),
        'ttd_penyedia' => (string) ($s['ttd_asli'] ?? ''), 'tanggal' => (string) ($s['tanggal'] ?? ''),
        'tgl_mulai' => (string) ($s['tgl_mulai'] ?? ''), 'tgl_selesai' => (string) ($s['tgl_selesai'] ?? ''),
        'gedung_id' => $s['gedung_id'] !== null ? (int) $s['gedung_id'] : '',
    ], JSON_UNESCAPED_UNICODE), 'attr') ?>)">Ubah SPK</button>
    <a class="tombol abu" href="<?= base_url('dokumen/cetak-spk/' . $s['id']) ?>" target="_blank" title="Halaman cetak untuk penyedia: baris bahan tergabung saja, tanpa informasi pekerja dan peruntukan"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak Penyedia</a>
    <a class="tombol abu" href="<?= base_url('dokumen/cetak-spk/' . $s['id'] . '?cetak=pengingat') ?>" target="_blank" title="Halaman cetak internal lengkap: baris bahan + peruntukan per pekerjaan/gedung + kebutuhan tenaga kerja"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak Pengingat</a>
    <a class="tombol abu" href="<?= base_url('spk') ?>">Register SPK</a>
    <?php if ($statusSpkKini === 'Batal'): ?>
    <form class="inline" method="post" action="<?= base_url('spk/aktifkan/' . (int) $s['id']) ?>" data-konfirmasi="Aktifkan kembali SPK <?= fmtSpk($s['nomor']) ?>? Statusnya kembali otomatis dari invoice-nya dan pencadangan pagunya berlaku lagi." data-konfirmasi-judul="Aktifkan Kembali SPK" data-konfirmasi-tombol="Ya, Aktifkan"><?= csrf_field() ?><button type="submit" class="tombol abu" title="Aktifkan Kembali SPK" aria-label="Aktifkan Kembali SPK"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('putar') ?></span> Aktifkan</button></form>
    <?php endif; ?>
  </p>
</details>
