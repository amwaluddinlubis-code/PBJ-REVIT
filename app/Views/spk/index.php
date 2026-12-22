<?php /* Register SPK: tabel helper tabel_bantu + modal form_modal
   (partial spk/_modal_form). */ ?>
<div class="tab" role="tablist" aria-label="Tab Register SPK">
  <a href="<?= base_url('spk') ?>"<?= ! empty($tab_belum) ? '' : ' class="aktif" aria-current="page"' ?>>Register SPK</a>
  <a href="<?= base_url('spk?tab=belum') ?>"<?= ! empty($tab_belum) ? ' class="aktif" aria-current="page"' : '' ?>>Belum Bernomor<?= isset($jml_belum) ? ' (' . (int) $jml_belum . ')' : (isset($detail) ? ' (' . count($detail) . ')' : '') ?></a>
</div>
<div class="panel" aria-label="Mulai pembuatan SPK" style="margin-bottom:12px">
  <div style="display:flex;gap:12px;align-items:center;justify-content:space-between;flex-wrap:wrap">
    <div>
      <span class="dashboard-kicker">Satu pintu pembuatan</span>
      <h2 style="margin:0">Buat SPK</h2>
      <p class="kecil-teks" style="margin:2px 0 0">Pilih sumbernya. Semua hasil tetap masuk ke Register SPK dan Detail SPK yang sama.</p>
    </div>
    <button type="button" class="tombol" title="Buat SPK manual" aria-label="Buat SPK manual" onclick="bukaSpkBaru()"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> SPK Manual</button>
  </div>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:8px;margin-top:12px">
    <?php if (($aksesMenu['rencana-belanja'] ?? true) !== false): ?><a class="panel" style="margin:0;text-decoration:none" href="<?= base_url('rencana-belanja') ?>"><strong>Dari Rencana Belanja</strong><span class="kecil-teks" style="display:block;margin-top:3px">Bahan dari kebutuhan terhitung.</span></a><?php endif; ?>
    <?php if (($aksesMenu['rencana-mingguan'] ?? true) !== false): ?><a class="panel" style="margin:0;text-decoration:none" href="<?= base_url('rencana-mingguan') ?>"><strong>Dari Rencana Mingguan</strong><span class="kecil-teks" style="display:block;margin-top:3px">Belanja dari target minggu.</span></a><?php endif; ?>
    <?php if (($aksesMenu['biaya-non-gedung'] ?? true) !== false): ?><a class="panel" style="margin:0;text-decoration:none" href="<?= base_url('biaya-non-gedung') ?>"><strong>Dari Biaya Non-Gedung</strong><span class="kecil-teks" style="display:block;margin-top:3px">Uraian biaya menjadi rincian SPK.</span></a><?php endif; ?>
  </div>
</div>
<?php if (! empty($cadangan)): ?>
<div class="kartu-kpi ringkas" style="margin:0 0 12px">
  <div class="kpi"><?= ikonKpi('uang') ?><div class="label">Total Anggaran</div><div class="nilai"><?= rp($cadangan['anggaran']) ?></div></div>
  <div class="kpi"><?= ikonKpi('centang') ?><div class="label">Sudah Terbayar</div><div class="nilai"><?= rp($cadangan['terbayar']) ?></div></div>
  <div class="kpi"><?= ikonKpi('kunci') ?><div class="label">Pencadangan SPK Belum Terbayar</div><div class="nilai"><?= rp($cadangan['komitmen']) ?></div></div>
  <div class="kpi"><?= ikonKpi('target') ?><div class="label">Pagu Tersedia</div><div class="nilai"><?= rp($cadangan['tersedia']) ?></div></div>
</div>
<?php endif; ?>
<div class="panel" data-bulk-akar x-data="komponenBulk('form-bulk-spk','ids-spk')">
<?php /* Chip saring tahap rantai (Belanja Paket 3): tautan server
   ?tahap= — hitungan dari seluruh register; cari/paginasi/CSV
   bekerja atas baris hasil saring yang dirender. */ ?>
<nav class="chip-saring" aria-label="Saring tahap rantai SPK" style="margin-bottom:10px">
  <a href="<?= base_url('spk') ?>"<?= ($tahap_pilih ?? '') === '' ? ' class="aktif" aria-current="page"' : '' ?>>Semua (<?= (int) ($jml_spk_total ?? count($spk)) ?>)</a>
  <?php foreach (daftarTahapRantaiSpk() as $kunciTahap => $labelTahap): ?>
  <a href="<?= base_url('spk?tahap=' . $kunciTahap) ?>"<?= ($tahap_pilih ?? '') === $kunciTahap ? ' class="aktif" aria-current="page"' : '' ?>><?= esc($labelTahap) ?> (<?= (int) ($hitung_tahap[$kunciTahap] ?? 0) ?>)</a>
  <?php endforeach; ?>
</nav>
<?php
$barisSpk = [];
foreach ($spk as $s) {
    $statusTurunan = statusSpk($s);
    // Tombol khusus pembatalan (ketua/kepsek/admin di server): Batal ->
    // Aktifkan Kembali; belum ada invoice lunas berjurnal -> Batalkan.
    $aksiStatus = '';
    if ($statusTurunan === 'Batal') {
        $aksiStatus = ' <form class="inline" method="post" action="' . base_url('spk/aktifkan/' . (int) $s['id']) . '" data-konfirmasi="Aktifkan kembali SPK ' . fmtSpk($s['nomor']) . '? Statusnya kembali otomatis dari invoice-nya dan pencadangan pagunya berlaku lagi." data-konfirmasi-judul="Aktifkan Kembali SPK" data-konfirmasi-tombol="Ya, Aktifkan">' . csrf_field() . '<input type="hidden" name="balik" value="register"><button type="submit" class="tombol kecil abu" title="Aktifkan Kembali" aria-label="Aktifkan Kembali"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('putar') . '</span> Aktifkan</button></form>';
    } elseif ((int) ($s['inv_lunas'] ?? 0) === 0) {
        $aksiStatus = ' <form class="inline" method="post" action="' . base_url('spk/batalkan/' . (int) $s['id']) . '" data-konfirmasi="Batalkan SPK ' . fmtSpk($s['nomor']) . '? Pencadangan pagunya bebas dan BAP/invoice baru tidak bisa dibuat. SPK bisa diaktifkan kembali." data-konfirmasi-judul="Batalkan SPK" data-konfirmasi-tombol="Ya, Batalkan">' . csrf_field() . '<input type="hidden" name="balik" value="register"><button type="submit" class="tombol kecil bahaya-garis" title="Batalkan SPK" aria-label="Batalkan SPK"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('larang') . '</span> Batalkan</button></form>';
    }
    $barisSpk[] = ['sel' => [
        ['html' => '<input type="checkbox" data-pilih value="' . (int) $s['id'] . '" x-model="terpilih">'],
        ['html' => '<a href="' . base_url('spk/detail/' . $s['id']) . '">' . fmtSpk($s['nomor']) . '</a>'],
        (string) tgl($s['tanggal'] ?? null),
        (string) ($s['penyedia'] ?? '—'),
        (string) ($s['paket'] ?? '—'),
        (string) (tgl($s['tgl_mulai'] ?? null) . ' s.d. ' . tgl($s['tgl_selesai'] ?? null)),
        ['teks' => (string) (int) $s['jumlah'], 'angka' => true],
        ['teks' => rp($s['nilai']), 'angka' => true],
        ['html' => '<span class="lencana ' . kelasStatusSpk($statusTurunan) . '" style="font-weight:700;border:1px solid currentColor">' . esc($statusTurunan) . '</span>'
            . (! empty($s['tahap']) && $s['tahap']['kunci'] !== 'batal' ? ' <span class="lencana ' . ($s['tahap']['kunci'] === 'selesai' ? 'hijau' : 'kuning') . '" title="Tahap kini rantai SPK-BAP-BAST-Invoice-Jurnal">' . esc($s['tahap']['label']) . '</span>' : '')],
        ['html' => '<button type="button" class="tombol kecil abu" onclick="bukaSpkUbah(' . (int) $s['id'] . ')"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('pensil') . '</span> Ubah</button> <a class="tombol kecil abu" href="' . base_url('spk/detail/' . $s['id']) . '"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('mata') . '</span> Detail</a>' . $aksiStatus],
    ]];
}
if ($spk === []) {
    $barisSpk[] = ['sel' => [['teks' => ($tahap_pilih ?? '') !== ''
        ? 'Tidak ada SPK pada tahap ' . daftarTahapRantaiSpk()[$tahap_pilih] . ' — pilih chip Semua untuk melihat seluruh register.'
        : 'Belum ada SPK terdaftar — buat lewat SPK Manual atau salah satu sumber di panel Buat SPK di atas; hasilnya masuk ke register ini.', 'colspan' => 10]]];
}
echo tabel_bantu([
    'cari' => $spk === [] ? false : 'Cari SPK (nomor, penyedia, paket)…',
    'paginasi' => 10,
    'kolom' => [
        ['judul_html' => '<input type="checkbox" title="Pilih semua SPK" @change="pilihSemua($event)">', 'lebar' => '34px'],
        ['judul' => 'No.'],
        ['judul' => 'Tanggal'],
        ['judul' => 'Penyedia'],
        ['judul' => 'Paket'],
        ['judul' => 'Periode'],
        ['judul' => 'Jml Bahan', 'angka' => true],
        ['judul' => 'Nilai SPK', 'angka' => true],
        ['judul' => 'Status'],
        ['judul' => ''],
    ],
    'baris' => $barisSpk,
]);
?>
<?php if ($spk !== []): ?>
<details class="zona-bahaya-lipat"><summary>Zona bahaya — Hapus Terpilih &amp; Kosongkan</summary><div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-top:10px"><form id="form-bulk-spk" method="post" action="<?= base_url('spk/hapus-massal') ?>" data-konfirmasi-judul="Hapus SPK Terpilih" data-konfirmasi-tombol="Ya, Hapus" style="display:inline">
      <?= csrf_field() ?>
      <span id="ids-spk"></span>
      <button type="button" class="tombol bahaya-garis" :disabled="terpilih.length === 0" @click="kirim('Hapus {n} SPK terpilih? Rincian barangnya menjadi belum bernomor.')"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Hapus Terpilih (<span x-text="terpilih.length">0</span>)</button>
    </form><form method="post" action="<?= base_url('spk/kosongkan') ?>" data-konfirmasi="Kosongkan register SPK sekolah ini? Semua <?= (int) ($jml_spk_total ?? count($spk)) ?> SPK aktif akan dihapus (hapus lunak) dan rincian barangnya menjadi belum bernomor." data-konfirmasi-judul="Kosongkan Register SPK" data-konfirmasi-tombol="Ya, Kosongkan" style="display:inline">
      <?= csrf_field() ?>
      <button type="submit" class="tombol kecil bahaya-garis"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Kosongkan Register SPK</button>
    </form></div></details>
<?php endif; ?>
</div>
<?= $this->include('spk/_modal_form') ?>
