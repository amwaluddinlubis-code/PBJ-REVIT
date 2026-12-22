<?php // Ringkasan sisa upah tingkat sekolah (keputusan Wilda 1 Des 2026): kebutuhan dari analisa seluruh gedung didanai, pembayaran tercatat, dan sisanya. ?>
<div class="kartu-kpi ringkas">
  <div class="kpi"><?= ikonKpi('upah') ?><div class="label">Total Kebutuhan Upah</div><div class="nilai"><?= rp($total_kebutuhan_upah ?? 0) ?></div></div>
  <div class="kpi"><?= ikonKpi('centang') ?><div class="label">Sudah Dibayar</div><div class="nilai"><?= rp($total ?? 0) ?></div></div>
  <div class="kpi"><?= ikonKpi('sisa') ?><div class="label">Sisa Upah</div><div class="nilai"><?= rp($sisa_upah ?? 0) ?></div></div>
</div>
<div class="panel" style="display:flex;gap:8px;align-items:end;flex-wrap:wrap">
  <form method="get" action="<?= base_url('upah/cetak-daftar') ?>" target="_blank" style="display:flex;gap:8px;align-items:end">
    <label>Bulan daftar upah <input type="month" name="bulan" value="<?= esc($buku_ym ?? date('Y-m')) ?>"></label>
    <button type="submit" class="tombol kecil abu" title="Cetak Daftar Pembayaran Upah"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak Daftar Upah</button>
  </form>
  <span class="kecil-teks">Format dokumen pembayaran upah Juknis — lengkap dengan kolom tanda tangan penerima.</span>
</div>
<details class="panel panel-lipat" data-lipat-id="upah-catat-pembayaran-upah" open>
  <summary>Catat Pembayaran Upah<?= tombol_info('modal-info-catat-upah', 'Informasi catat pembayaran upah') ?></summary>

  <button type="button" class="tombol" onclick="bukaUpahBaru()"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('uang') ?></span> Catat Pembayaran</button>
</details>
<?= modal_info('modal-info-catat-upah', 'Informasi Catat Pembayaran Upah', '<p style="margin-top:0;text-align:left">Isi baris Pekerja dan/atau Tukang (orang-hari × tarif); total per baris dan total keseluruhan terhitung otomatis. Pembayaran upah ikut terhitung dalam kontrol pagu total anggaran. PPh 21 mengikuti Juknis Revitalisasi: upah harian sampai dengan 450.000 per hari tidak dipotong; di atasnya dipotong 5% dari kelebihan per hari (batas kumulatif 4.500.000 dalam 22 hari kerja per bulan perlu dicek manual).</p>') ?>

<?php if ($transaksi === []): ?>
<div class="panel">
  <h2>Riwayat Pembayaran Upah</h2>
  <p style="margin:0">Belum ada pembayaran upah tercatat — catat lewat tombol <strong>Catat Pembayaran</strong> di atas; riwayat, PPh 21, dan bersih keluar kas tampil di sini sesudahnya.</p>
</div>
<?php else: ?>
<div class="panel" data-bulk-akar x-data="komponenBulk('form-bulk-upah','ids-upahbayar')">
  <h2>Riwayat Pembayaran Upah — Total (bruto) <?= rp($total) ?> · PPh 21 dipungut <?= rp($total_pph21) ?> · Bersih keluar kas <?= rp($total - $total_pph21) ?></h2>
  <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 10px">
    <form id="form-bulk-upah" method="post" action="<?= base_url('upah/hapus-massal') ?>" data-konfirmasi-judul="Hapus Catatan Upah Terpilih" data-konfirmasi-tombol="Ya, Hapus" style="display:inline">
      <?= csrf_field() ?>
      <span id="ids-upahbayar"></span>
      <button type="button" class="tombol bahaya-garis" :disabled="terpilih.length === 0" @click="kirim('Hapus {n} transaksi pembayaran upah terpilih? Total bayar dan kontrol pagu akan berubah.')"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Hapus Terpilih (<span x-text="terpilih.length">0</span>)</button>
    </form>
  </div>
  <?php
  // Satu transaksi pembayaran = satu baris (keputusan Wilda 30 Nov
  // 2026): kolom Pekerja (OH) dan Tukang (OH) memperlihatkan rincian
  // per jenis (OH × Tarif = Total sebagai subteks); angka tampil
  // polos tanpa awalan Rp seperti sebelumnya. Catatan lama yang
  // memuat gedung/pekerjaan/penerima menampilkannya sebagai subteks
  // keterangan agar tidak ada informasi yang hilang.
  $selJenis = static function ($r): array {
      if ($r === null) {
          return ['teks' => '—', 'angka' => true];
      }
      return ['html' => '<span style="display:block;text-align:right">' . des2((float) $r['orang_hari'])
          . '<br><span class="kecil-teks">× ' . rp((float) $r['tarif']) . ' = ' . rp((float) $r['jumlah']) . '</span></span>'];
  };
  $barisUpah = [];
  foreach ($transaksi as $t) {
      $sub = [];
      foreach ($t['baris'] as $u) {
          if (! empty($u['nama_gedung'])) {
              $sub[] = $u['nama_gedung'] . (! empty($u['nama_pekerjaan']) ? ' — ' . $u['nama_pekerjaan'] : '');
              break;
          }
      }
      $penerima = array_filter(array_map(static fn ($u) => trim((string) ($u['penerima'] ?? '')), $t['baris']));
      if ($penerima !== []) {
          $sub[] = implode(', ', array_unique($penerima));
      }
      foreach ($t['lain'] as $u) {
          $sub[] = $u['jenis_tenaga'] . ' ' . des2((float) $u['orang_hari']) . ' OH';
      }
      $ketHtml = esc($t['keterangan'] ?? '—')
          . ($sub !== [] ? '<br><span class="kecil-teks">' . esc(implode(' · ', $sub)) . '</span>' : '');
      $barisUpah[] = ['sel' => [
          ['html' => '<input type="checkbox" data-pilih value="' . (int) $t['kunci'] . '" x-model="terpilih">'],
          (string) tgl($t['tanggal']),
          ['html' => $ketHtml],
          $selJenis($t['pekerja']),
          $selJenis($t['tukang']),
          ['teks' => rp((float) $t['jumlah']), 'angka' => true],
          ['teks' => (float) $t['pph21'] > 0 ? rp((float) $t['pph21']) : '—', 'angka' => true],
          ['teks' => rp((float) $t['bersih']), 'angka' => true],
          ['html' => '<button type="button" class="tombol kecil abu" onclick="bukaDetailUpah(' . (int) $t['kunci'] . ')"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('pensil') . '</span> Ubah</button> '
              . tombol_hapus(base_url('upah/' . $t['kunci'] . '/hapus'), 'Hapus transaksi pembayaran upah ini?')],
      ]];
  }
  echo tabel_bantu([
      'cari' => 'Cari pembayaran upah…',
      'paginasi' => 25,
      'kolom' => [
          ['judul_html' => '<input type="checkbox" title="Pilih semua transaksi" @change="pilihSemua($event)">', 'lebar' => '34px'],
          ['judul' => 'Tanggal'],
          ['judul' => 'Keterangan'],
          ['judul' => 'Pekerja (OH)', 'angka' => true],
          ['judul' => 'Tukang (OH)', 'angka' => true],
          ['judul' => 'Jumlah (bruto)', 'angka' => true],
          ['judul' => 'PPh 21 dipungut', 'angka' => true],
          ['judul' => 'Bersih keluar kas', 'angka' => true],
          ['judul' => 'Aksi'],
      ],
      'baris' => $barisUpah,
  ]);
  ?>
  <details class="zona-bahaya-lipat"><summary>Zona bahaya — Kosongkan</summary><div style="margin-top:10px">
    <form method="post" action="<?= base_url('upah/kosongkan') ?>" data-konfirmasi="Kosongkan riwayat pembayaran upah sekolah ini? Semua <?= (int) ($total_baris ?? 0) ?> catatan akan dihapus (hapus lunak)." data-konfirmasi-judul="Kosongkan Riwayat Upah" data-konfirmasi-tombol="Ya, Kosongkan" style="display:inline">
      <?= csrf_field() ?>
      <button type="submit" class="tombol bahaya-garis"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Kosongkan Riwayat Upah</button>
    </form>
  </div></details>
</div>
<?php endif; ?>

<details class="panel panel-lipat" data-lipat-id="upah-master-tarif-upah-per-oh">
  <summary>Master Tarif Upah (per OH)</summary>

  <?php
  // Form ubah tarif tetap sebaris per baris (aksi per id upah/tarif/{id});
  // tabelnya saja yang memakai helper.
  $barisMaster = [];
  foreach ($master as $m) {
      $barisMaster[] = ['sel' => [
          (string) $m['jenis'],
          ['html' => '<form method="post" action="' . base_url('upah/tarif/' . $m['id']) . '" style="display:flex;gap:6px">'
              . csrf_field()
              . '<input type="text" inputmode="numeric" data-uang name="tarif" value="' . (int) round((float) $m['tarif']) . '" style="margin:0">'
              . '<button class="tombol kecil" type="submit"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('simpan') . '</span> Simpan</button></form>'],
      ]];
  }
  echo tabel_bantu([
      'cari' => 'Cari jenis tenaga…',
      'kolom' => [
          ['judul' => 'Jenis Tenaga'],
          ['judul' => 'Tarif (Rp)', 'lebar' => '300px'],
      ],
      'baris' => $barisMaster,
  ]);
  ?>
  <?php
  $jenisMaster = array_map(static fn ($m) => (string) $m['jenis'], $master);
  $kanonKurang = array_values(array_filter(['Pekerja', 'Tukang'], static fn ($k) => ! in_array($k, $jenisMaster, true)));
  $bukanKanon  = array_values(array_filter($master, static fn ($m) => ! in_array((string) $m['jenis'], ['Pekerja', 'Tukang'], true)));
  ?>
  <?php if ($kanonKurang !== []): ?>
  <div style="margin-top:12px"><button type="button" class="tombol" onclick="bukaMasterBaru()"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Tambah ke Master</button></div>
  <?php endif; ?>
  <?php if ($bukanKanon !== []): ?>
  <p class="kecil-teks">Master upah hanya mengenal <strong>Pekerja</strong> dan <strong>Tukang</strong>. Masih ada <?= count($bukanKanon) ?> jenis lain (<?= esc(implode(', ', array_column($bukanKanon, 'jenis'))) ?>) — rapikan lewat tombol <strong>Rapikan ke 2 Jenis</strong> di <a href="<?= base_url('bahan') ?>">Master Bahan &amp; Upah</a>.</p>
  <?php else: ?>
  <p class="kecil-teks">Master upah hanya mengenal dua jenis kanonik: <strong>Pekerja</strong> dan <strong>Tukang</strong>, dengan tarif per OH. Tarif bawaan berasal dari daftar upah dokumen perencana (berbasis UMK); ubah pada kolom Tarif di tabel atau lewat tombol <strong>Rapikan ke 2 Jenis</strong> di <a href="<?= base_url('bahan') ?>">Master Bahan &amp; Upah</a> bila masih ada varian lain.</p>
  <?php endif; ?>
</details>

<?php
// Formulir pencatatan sederhana (keputusan Wilda 30 Nov 2026): hanya
// tanggal bayar, keterangan, dan dua baris jenis tenaga (Pekerja &
// Tukang: OH, Tarif, Total) + total keseluruhan terhitung otomatis.
// Tarif terisi tarif master (tetap bisa diubah; kosong = tarif master).
$tarifMaster = [];
foreach ($master as $m) {
    $tarifMaster[(string) $m['jenis']] = (int) round((float) $m['tarif']);
}
$buatGridUpah = static function (string $prefix, string $catatan) use ($tarifMaster): string {
    $barisJenis = '';
    foreach (['Pekerja' => 'pekerja', 'Tukang' => 'tukang'] as $jenisUpah => $kunciUpah) {
        $barisJenis .= '<tr><td style="padding:4px 8px 4px 0;white-space:nowrap"><strong>' . $jenisUpah . '</strong></td>'
            . '<td style="padding:4px 8px 4px 0"><input type="text" inputmode="decimal" name="oh_' . $kunciUpah . '" placeholder="mis. 12,5" style="width:110px" aria-label="Orang-hari ' . $jenisUpah . '"></td>'
            . '<td style="padding:4px 8px 4px 0"><input type="text" inputmode="numeric" data-uang name="tarif_' . $kunciUpah . '" value="' . ($tarifMaster[$jenisUpah] ?? 0) . '" style="width:150px" aria-label="Tarif ' . $jenisUpah . '"></td>'
            . '<td style="padding:4px 0;text-align:right;white-space:nowrap"><span id="' . $prefix . '-' . $kunciUpah . '">0</span></td></tr>';
    }
    return '<div style="margin-top:4px"><table style="border-collapse:collapse;width:100%"><thead><tr>'
        . '<th style="text-align:left;padding:0 8px 4px 0">Jenis Tenaga</th><th style="text-align:left;padding:0 8px 4px 0">Orang-Hari (OH)</th>'
        . '<th style="text-align:left;padding:0 8px 4px 0">Tarif</th><th style="text-align:right;padding:0 0 4px">Total</th></tr></thead><tbody>'
        . $barisJenis
        . '<tr><td colspan="3" style="padding:6px 8px 0 0;text-align:right"><strong>Total Keseluruhan (bruto)</strong></td>'
        . '<td style="padding:6px 0 0;text-align:right;white-space:nowrap"><strong id="' . $prefix . '-semua">0</strong></td></tr>'
        . '</tbody></table><p class="kecil-teks" style="margin:6px 0 0">' . $catatan . '</p>'
        . '<div id="pratinjau-' . $prefix . '" class="pratinjau-uang" hidden></div></div>';
};
$gridUpah = $buatGridUpah('total-upah', 'Baris dengan orang-hari kosong dilewati; total per baris = OH × Tarif.');
$gridDetailUpah = $buatGridUpah('total-detail-upah', 'Ubah OH/tarif per jenis lalu simpan; kosongkan OH untuk menghapus baris jenis itu dari transaksi, isi OH pada jenis yang belum ada untuk menambahkannya.');
?>
<?= form_modal([
    'id' => 'modal-upah',
    'judul' => 'Catat Pembayaran Upah',
    'aksi' => base_url('upah/simpan'),
    'lebar' => 720,
    'kolom' => [
        ['nama' => 'tanggal', 'label' => 'Tanggal Bayar', 'jenis' => 'tanggal', 'wajib' => true, 'min' => $tgl_min_bayar ?? ($buku_min ?? ''), 'max' => $tgl_max_bayar ?? ($buku_max ?? ''), 'petunjuk' => 'Bawaan: ' . ($tgl_bayar_asal ?? '') . ' · tidak sebelum pencatatan terakhir ' . tgl($tgl_lantai_bayar ?? null) . ' · Buku terbuka: ' . ($buku_label ?? '')],
        ['nama' => 'keterangan', 'label' => 'Keterangan', 'jenis' => 'teks', 'placeholder' => 'mis. Upah pasang pondasi minggu ke-3'],
    ],
    'catatan_html' => $gridUpah,
    'tombol' => ['hapus' => false, 'simpan_teks' => 'Catat Pembayaran'],
]) ?>
<?php
// Detail satu transaksi pembayaran upah (CRUD per jenis — keputusan
// Wilda 30 Nov 2026): modal yang sama bentuknya dengan formulir
// pencatatan, terisi rincian Pekerja & Tukang transaksi itu; simpan
// memperbarui/menambah/menghapus baris jenis dalam satu transaksi.
$dataDetailUpah = [];
foreach ($transaksi as $t) {
    $d = [
        'id' => (int) $t['kunci'], 'tanggal' => (string) $t['tanggal'],
        'keterangan' => (string) ($t['keterangan'] ?? ''),
        'lantai' => (string) ($t['lantai'] ?? ''),
        'bersih_lama' => (float) ($t['bersih'] ?? 0),
    ];
    foreach (['pekerja' => 'Pekerja', 'tukang' => 'Tukang'] as $kunci => $jenis) {
        $r = $t[$kunci];
        $d['oh_' . $kunci] = $r !== null ? vol((float) $r['orang_hari'], 2) : '';
        $d['tarif_' . $kunci] = $r !== null ? (string) (int) round((float) $r['tarif']) : (string) ($tarifMaster[$jenis] ?? 0);
    }
    $dataDetailUpah[(int) $t['kunci']] = $d;
}
?>
<?= form_modal([
    'id' => 'modal-upah-detail',
    'judul' => 'Ubah Pembayaran Upah',
    'aksi' => base_url('upah/perbarui-grup'),
    'lebar' => 720,
    'kolom' => [
        ['nama' => 'tanggal', 'label' => 'Tanggal Bayar', 'jenis' => 'tanggal', 'wajib' => true, 'min' => $buku_min ?? '', 'max' => $buku_max ?? '', 'petunjuk' => 'Buku terbuka: ' . ($buku_label ?? '') . ' · tanggal yang diubah tidak boleh sebelum pencatatan terakhir'],
        ['nama' => 'keterangan', 'label' => 'Keterangan', 'jenis' => 'teks', 'placeholder' => 'mis. Upah pasang pondasi minggu ke-3'],
    ],
    'catatan_html' => $gridDetailUpah,
    'tombol' => ['hapus' => false, 'simpan_teks' => 'Simpan', 'simpan_teks_ubah' => 'Simpan'],
]) ?>
<?php if ($kanonKurang !== []): ?>
<?= form_modal([
    'id' => 'modal-upah-master',
    'judul' => 'Tambah ke Master Upah',
    'aksi' => base_url('upah/master'),
    'kolom' => [
        ['nama' => 'jenis', 'label' => 'Jenis tenaga', 'jenis' => 'pilihan', 'wajib' => true, 'opsi' => array_combine($kanonKurang, $kanonKurang)],
        ['nama' => 'tarif', 'label' => 'Tarif per OH (Rp)', 'jenis' => 'uang', 'placeholder' => 'mis. 93578'],
    ],
    'tombol' => ['hapus' => false, 'simpan_teks' => 'Tambah ke Master'],
]) ?>
<?php endif; ?>
<script>
// Jembatan modal upah sederhana: total per baris (OH x Tarif) dan
// total keseluruhan terhitung otomatis saat mengetik; tanggal bawaan
// mengikuti pencatatan terakhir (dijepit Bulan Terbuka). Server
// menghitung ulang saat simpan — tampilan ini hanya pemberitahuan.
function rpUpah(n) { return Math.round(n).toLocaleString('id-ID'); }
function angkaOh(v) { return parseFloat(String(v || '').replace(',', '.')) || 0; }
function angkaTarif(v) { return parseFloat(String(v || '').replace(/[^\d]/g, '')) || 0; }
// Pratinjau bruto/pungut/bersih + saldo tunai (Paket 2 Keuangan):
// PPh 21 cermin pph21UpahHarian server (tarif > 450.000/hari dipotong
// 5% dari kelebihan per hari, dibulatkan per baris jenis); bersih
// keluar kas tunai. Modal Ubah: saldo sesudah = saldo pada tanggal +
// bersih lama - bersih baru. Server menghitung ulang saat simpan.
var saldoTunaiUpah = <?= json_encode($saldo_tunai_per_tanggal ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
function saldoTunaiDari(iso) { var s = 0; for (var i = 0; i < saldoTunaiUpah.length; i++) { if (saldoTunaiUpah[i].tanggal <= iso) s = saldoTunaiUpah[i].saldo; else break; } return s; }
function pph21Baris(tarif, oh) { return tarif > 450000 ? Math.round((tarif - 450000) * 0.05 * oh) : 0; }
function segarkanPratinjauUpah(modalId, kotakId, bersihLama) {
  var m = document.getElementById(modalId);
  var kotak = document.getElementById(kotakId);
  if (!m || !kotak) return;
  var bruto = 0, pph = 0;
  ['pekerja', 'tukang'].forEach(function (k) {
    var ohEl = m.querySelector('input[name="oh_' + k + '"]');
    var tfEl = m.querySelector('input[name="tarif_' + k + '"]');
    var oh = angkaOh(ohEl ? ohEl.value : ''), tarif = angkaTarif(tfEl ? tfEl.value : '');
    bruto += oh * tarif; pph += pph21Baris(tarif, oh);
  });
  if (bruto <= 0) { kotak.hidden = true; kotak.innerHTML = ''; return; }
  var bersih = bruto - pph;
  var inpTgl = m.querySelector('input[name="tanggal"]');
  var iso = inpTgl ? inpTgl.value : '';
  var awal = iso ? saldoTunaiDari(iso) : 0;
  var sesudah = awal + (bersihLama || 0) - bersih;
  function baris(label, nilai, kelas) { return '<div class="baris-uang' + (kelas ? ' ' + kelas : '') + '"><span>' + label + '</span><strong>' + rpUpah(nilai) + '</strong></div>'; }
  kotak.innerHTML = baris('Total upah (bruto)', bruto)
    + baris('PPh 21 dipungut', pph)
    + baris('Bersih keluar kas tunai', bersih)
    + baris('Saldo kas tunai pada tanggal bayar', awal)
    + baris('Saldo kas tunai sesudah bayar', sesudah, 'neto' + (sesudah < 0 ? ' minus' : ''))
    + (sesudah < 0 ? '<p class="peringatan-pratinjau">Saldo kas tunai menjadi minus — server akan menolak pembayaran ini; tarik tunai dari bank lebih dulu.</p>' : '');
  kotak.hidden = false;
}
function hitungTotalUpah() {
  var m = document.getElementById('modal-upah');
  if (!m) return;
  var semua = 0;
  ['pekerja', 'tukang'].forEach(function (k) {
    var oh = m.querySelector('input[name="oh_' + k + '"]');
    var tf = m.querySelector('input[name="tarif_' + k + '"]');
    var tot = angkaOh(oh ? oh.value : '') * angkaTarif(tf ? tf.value : '');
    semua += tot;
    var sel = document.getElementById('total-upah-' + k);
    if (sel) sel.textContent = rpUpah(tot);
  });
  var selSemua = document.getElementById('total-upah-semua');
  if (selSemua) selSemua.textContent = rpUpah(semua);
  segarkanPratinjauUpah('modal-upah', 'pratinjau-total-upah', 0);
}
function sinkronSelectUpah(idModal) {
  var m = document.getElementById(idModal);
  if (m && window.perbaruiSelectCari) {
    m.querySelectorAll('select[data-select-cari]').forEach(function (sel) { window.perbaruiSelectCari(sel); });
  }
}
function bukaUpahBaru() {
  window.bukaFormModal('modal-upah', { tanggal: <?= json_encode($tgl_bayar_default ?? date('Y-m-d')) ?> });
  sinkronSelectUpah('modal-upah');
  hitungTotalUpah();
}
function bukaMasterBaru() {
  window.bukaFormModal('modal-upah-master');
  sinkronSelectUpah('modal-upah-master');
}
// Jembatan modal Detail transaksi upah: data per transaksi dioper
// sebagai peta JSON; lantai tanggal per transaksi dipasang pada
// pemilih tanggal (server tetap menegakkannya saat simpan).
const dataDetailUpah = <?= json_encode($dataDetailUpah, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
function hitungTotalDetailUpah() {
  var m = document.getElementById('modal-upah-detail');
  if (!m) return;
  var semua = 0;
  ['pekerja', 'tukang'].forEach(function (k) {
    var oh = m.querySelector('input[name="oh_' + k + '"]');
    var tf = m.querySelector('input[name="tarif_' + k + '"]');
    var tot = angkaOh(oh ? oh.value : '') * angkaTarif(tf ? tf.value : '');
    semua += tot;
    var sel = document.getElementById('total-detail-upah-' + k);
    if (sel) sel.textContent = rpUpah(tot);
  });
  var selSemua = document.getElementById('total-detail-upah-semua');
  if (selSemua) selSemua.textContent = rpUpah(semua);
  var bersihLama = window.__bersihLamaUpah || 0;
  segarkanPratinjauUpah('modal-upah-detail', 'pratinjau-total-detail-upah', bersihLama);
}
function bukaDetailUpah(kunci) {
  var d = dataDetailUpah[kunci];
  if (!d) return;
  window.__bersihLamaUpah = d.bersih_lama || 0;
  window.bukaFormModal('modal-upah-detail', d);
  var m = document.getElementById('modal-upah-detail');
  if (m && d.lantai) {
    var inpTgl = m.querySelector('input[name="tanggal"]');
    if (inpTgl) {
      // Lantai tanggal dibaca kalender tanggal.js dari min ini;
      // dijepit max Bulan Terbuka agar rentang tidak mustahil.
      inpTgl.min = (inpTgl.max && d.lantai > inpTgl.max) ? inpTgl.max : d.lantai;
    }
  }
  sinkronSelectUpah('modal-upah-detail');
  hitungTotalDetailUpah();
}
document.addEventListener('input', function (e) {
  if (!e.target || !e.target.closest || !/^(oh_|tarif_|tanggal$)/.test(e.target.name || '')) return;
  if (e.target.closest('#modal-upah')) hitungTotalUpah();
  if (e.target.closest('#modal-upah-detail')) hitungTotalDetailUpah();
});
document.addEventListener('change', function (e) {
  if (!e.target || e.target.name !== 'tanggal' || !e.target.closest) return;
  if (e.target.closest('#modal-upah')) hitungTotalUpah();
  if (e.target.closest('#modal-upah-detail')) hitungTotalDetailUpah();
});
</script>
