<div class="panel">
  <h2>Penerimaan Dana Bantuan Revitalisasi — <?= esc($sekolahAktif['nama_sekolah'] ?? '') ?><?= tombol_info('modal-info-penerimaan-dana', 'Informasi penerimaan dana bantuan') ?></h2>
  <?= modal_info('modal-info-penerimaan-dana', 'Informasi Penerimaan Dana Bantuan', '<p style="margin-top:0;text-align:left">Menurut Juknis Revitalisasi SMP 2026, dana bantuan dicairkan bertahap: <b>Tahap 1 sebesar 70%</b> dan <b>Tahap 2 sebesar 30%</b> setelah kemajuan penyelesaian pekerjaan mencapai minimal 50% (dibuktikan Laporan Kemajuan + kuitansi penerimaan uang). Setiap penerimaan tercatat di sini dan otomatis masuk Buku Kas.</p>') ?>
  <?php
  $statusTahap2 = $terima2 >= $target2 && $pagu > 0 ? 'Lengkap' : ($terima2 > 0 ? 'Sebagian' : ($fisik >= 50 ? 'Dapat diajukan — kemajuan fisik ' . persen($fisik) . '% sudah ≥ 50%' : 'Belum dapat diajukan — kemajuan fisik ' . persen($fisik) . '% (syarat ≥ 50%)'));
  // Paket 1 Keuangan: tombol Catat per baris tahap mewarisi tahap +
  // kekurangan tahap itu; tahap lengkap nonaktif berketerangan,
  // Tahap 2 fisik < 50% tetap aktif (peringatan, bukan blokir).
  $tombolTahap = static function (int $tahap, float $kurang, bool $lengkap): string {
      if ($lengkap) {
          return '<button type="button" class="tombol kecil abu" disabled title="Tahap ' . $tahap . ' sudah lengkap diterima">'
              . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('tambah') . '</span> Catat Tahap ' . $tahap . '</button>';
      }
      return '<button type="button" class="tombol kecil" onclick="bukaTerimaTahap(' . $tahap . ')" title="Catat penerimaan Tahap ' . $tahap . ' sebesar kekurangan ' . rp($kurang) . '">'
          . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('tambah') . '</span> Catat Tahap ' . $tahap . '</button>';
  };
  $lencanaTahap = static fn (string $teks, string $kelas): array => ['html' => '<span class="lencana ' . $kelas . '">' . esc($teks) . '</span>'];
  $barisTahap = [
      ['sel' => [
          'Tahap 1 (70%)',
          ['teks' => rp($target1), 'angka' => true],
          ['teks' => rp($terima1), 'angka' => true],
          ['teks' => rp(max(0, $target1 - $terima1)), 'angka' => true],
          $terima1 >= $target1 && $pagu > 0 ? $lencanaTahap('Lengkap', 'hijau') : ($terima1 > 0 ? $lencanaTahap('Sebagian', 'kuning') : $lencanaTahap('Belum diterima', 'abu')),
          ['html' => $tombolTahap(1, max(0, $target1 - $terima1), $terima1 >= $target1 && $pagu > 0)],
      ]],
      ['sel' => [
          'Tahap 2 (30%)',
          ['teks' => rp($target2), 'angka' => true],
          ['teks' => rp($terima2), 'angka' => true],
          ['teks' => rp(max(0, $target2 - $terima2)), 'angka' => true],
          $terima2 >= $target2 && $pagu > 0 ? $lencanaTahap('Lengkap', 'hijau') : ($terima2 > 0 ? $lencanaTahap('Sebagian', 'kuning') : ($fisik >= 50 ? $lencanaTahap($statusTahap2, 'biru') : $lencanaTahap($statusTahap2, 'kuning'))),
          ['html' => $tombolTahap(2, max(0, $target2 - $terima2), $terima2 >= $target2 && $pagu > 0)],
      ]],
  ];
  if ($terimaLain > 0) {
      $barisTahap[] = ['sel' => [
          'Penerimaan lain (tanpa tahap)',
          ['teks' => '—', 'angka' => true],
          ['teks' => rp($terimaLain), 'angka' => true],
          '',
          '',
          '',
      ]];
  }
  $barisTahap[] = ['sel' => [
      ['html' => '<b>Total bantuan (pagu)</b>'],
      ['html' => '<b>' . rp($pagu) . '</b>', 'angka' => true],
      ['html' => '<b>' . rp($terima1 + $terima2 + $terimaLain) . '</b>', 'angka' => true],
      ['html' => '<b>' . rp(max(0, $pagu - $terima1 - $terima2 - $terimaLain)) . '</b>', 'angka' => true],
      '',
      '',
  ]];
  echo tabel_bantu([
      'kolom' => [
          ['judul' => 'Tahap'],
          ['judul' => 'Target', 'angka' => true],
          ['judul' => 'Sudah Diterima', 'angka' => true],
          ['judul' => 'Kekurangan', 'angka' => true],
          ['judul' => 'Status'],
          ['judul' => 'Aksi'],
      ],
      'baris' => $barisTahap,
  ]);
  ?>
  <?php if ($pagu <= 0): ?><p class="kecil-teks">Pagu (total anggaran) belum diisi — atur di Identitas &amp; Pengaturan agar target per tahap terhitung.</p><?php endif; ?>
</div>

<div class="panel">
  <h2>Catat Penerimaan Dana</h2>
  <p class="kecil-teks" style="margin-top:0">Catat setiap pencairan yang benar-benar masuk — tombol per tahap di tabel atas terisi tahap + kekurangannya, atau tombol ini membuka tahap tersisa (Tahap <?= (int) ($tahap_tersisa ?? 1) ?>). Catatan yang tersimpan otomatis masuk Buku Kas.</p>
  <button type="button" class="tombol" onclick="bukaTerimaBaru()"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Catat Penerimaan</button>
</div>

<?php if ($daftar !== []): ?>
<div class="panel" data-bulk-akar x-data="komponenBulk('form-bulk-terima','ids-terima')">
  <h2>Riwayat Penerimaan</h2>
  <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 10px">
    <form id="form-bulk-terima" method="post" action="<?= base_url('penerimaan-dana/hapus-massal') ?>" data-konfirmasi-judul="Hapus Catatan Penerimaan Terpilih" data-konfirmasi-tombol="Ya, Hapus" style="display:inline">
      <?= csrf_field() ?>
      <span id="ids-terima"></span>
      <button type="button" class="tombol bahaya-garis" :disabled="terpilih.length === 0" @click="kirim('Hapus {n} catatan penerimaan terpilih? Catatan itu ikut hilang dari Buku Kas.')"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Hapus Terpilih (<span x-text="terpilih.length">0</span>)</button>
    </form>
  </div>
  <?php
  $barisTerima = [];
  foreach ($daftar as $d) {
      $barisTerima[] = ['sel' => [
          ['html' => '<input type="checkbox" data-pilih value="' . (int) $d['id'] . '" x-model="terpilih">'],
          (string) tgl($d['tanggal']),
          $d['tahap'] ? 'Tahap ' . (int) $d['tahap'] : '—',
          ($d['kanal'] ?? 'bank') === 'tunai' ? 'Tunai' : 'Bank',
          ['teks' => rp($d['jumlah']), 'angka' => true],
          (string) ($d['keterangan'] ?? ''),
          ['html' => '<a class="tombol kecil abu" href="' . base_url('penerimaan-dana/kuitansi/' . $d['id']) . '" target="_blank">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('cetak') . '</span> Cetak Kuitansi</a>'],
      ]];
  }
  echo tabel_bantu([
      'cari' => 'Cari penerimaan…',
      'paginasi' => 25,
      'kolom' => [
          ['judul_html' => '<input type="checkbox" title="Pilih semua catatan" @change="pilihSemua($event)">', 'lebar' => '34px'],
          ['judul' => 'Tanggal'],
          ['judul' => 'Tahap'],
          ['judul' => 'Kanal'],
          ['judul' => 'Jumlah', 'angka' => true],
          ['judul' => 'Keterangan'],
          ['judul' => ''],
      ],
      'baris' => $barisTerima,
  ]);
  ?>
  <details class="zona-bahaya-lipat"><summary>Zona bahaya — Kosongkan</summary><div style="margin-top:10px">
    <form method="post" action="<?= base_url('penerimaan-dana/kosongkan') ?>" data-konfirmasi="Kosongkan catatan penerimaan sekolah ini? Semua <?= count($daftar) ?> catatan penerimaan akan dihapus (hapus lunak) dan ikut hilang dari Buku Kas." data-konfirmasi-judul="Kosongkan Catatan Penerimaan" data-konfirmasi-tombol="Ya, Kosongkan" style="display:inline">
      <?= csrf_field() ?>
      <button type="submit" class="tombol bahaya-garis" title="Kosongkan Catatan Penerimaan"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Kosongkan</button>
    </form>
  </div></details>
</div>
<?php else: ?>
<div class="panel">
  <h2>Riwayat Penerimaan</h2>
  <p style="margin:0">Belum ada penerimaan tercatat — riwayat tampil di sini sesudah pencairan pertama dicatat lewat tombol <strong>Catat Penerimaan</strong> di atas.</p>
</div>
<?php endif; ?>

<?= form_modal([
    'id' => 'modal-terima',
    'judul' => 'Catat Penerimaan Dana',
    'aksi' => base_url('penerimaan-dana/simpan'),
    'lebar' => 720,
    'kolom' => [
        ['nama' => 'tanggal', 'label' => 'Tanggal Terima', 'jenis' => 'tanggal', 'wajib' => true, 'min' => $buku_min ?? '', 'max' => $buku_max ?? '', 'petunjuk' => 'Bawaan: ' . ($tgl_bayar_asal ?? '') . ' · Buku terbuka: ' . ($buku_label ?? '')],
        ['nama' => 'tahap', 'label' => 'Tahap', 'jenis' => 'pilihan', 'opsi' => [
            '1' => ['label' => 'Tahap 1 (70%)', 'data' => ['kurang' => (int) max(0, ($target1 ?? 0) - ($terima1 ?? 0))]],
            '2' => ['label' => 'Tahap 2 (30%)', 'data' => ['kurang' => (int) max(0, ($target2 ?? 0) - ($terima2 ?? 0))]],
        ]],
        ['nama' => 'jumlah', 'label' => 'Jumlah Diterima (Rp)', 'jenis' => 'uang', 'wajib' => true, 'placeholder' => '437500000', 'petunjuk' => 'Terisi otomatis sebesar kekurangan target tahap terpilih, boleh diubah.'],
        ['nama' => 'kanal', 'label' => 'Kanal', 'jenis' => 'pilihan', 'opsi' => ['bank' => 'Bank (rekening sekolah)', 'tunai' => 'Tunai']],
        ['nama' => 'keterangan', 'label' => 'Keterangan', 'jenis' => 'teks', 'penuh' => true, 'placeholder' => 'cth. Transfer dari KPPN, SP2D No. ...'],
    ],
    'catatan_html' => '<div id="pratinjau-terima" class="pratinjau-uang" hidden></div>',
    'tombol' => ['hapus' => false, 'simpan_teks' => 'Catat Penerimaan'],
]) ?>
<script>
// Jembatan modal penerimaan (Paket 1+2 Keuangan): tanggal bawaan satu
// aturan Keuangan + asal, tahap dari tombol per tahap / tahap tersisa,
// jumlah = kekurangan tahap, kanal penerimaan terakhir, pratinjau
// saldo kanal sesudah terima. Server menghitung ulang saat simpan.
(function () {
  var saldoBank = <?= json_encode($saldo_bank_per_tanggal ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  var saldoTunai = <?= json_encode($saldo_tunai_per_tanggal ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  function saldoDari(daftar, iso) { var s = 0; for (var i = 0; i < daftar.length; i++) { if (daftar[i].tanggal <= iso) s = daftar[i].saldo; else break; } return s; }
  function rpJs(n) { return Math.round(n).toLocaleString('id-ID'); }
  function isiJumlah() {
    var m = document.getElementById('modal-terima');
    if (!m) return;
    var sel = m.querySelector('select[name="tahap"]');
    var inp = m.querySelector('input[name="jumlah"]');
    if (!sel || !inp) return;
    var opt = sel.options[sel.selectedIndex];
    var kurang = opt ? parseInt(opt.getAttribute('data-kurang') || '0', 10) : 0;
    if (kurang > 0) { inp.value = kurang; inp.dispatchEvent(new Event('input', { bubbles: true })); }
  }
  function segarkanPratinjau() {
    var m = document.getElementById('modal-terima');
    var kotak = document.getElementById('pratinjau-terima');
    if (!m || !kotak) return;
    var inpTgl = m.querySelector('input[name="tanggal"]');
    var selKanal = m.querySelector('select[name="kanal"]');
    var inpJml = m.querySelector('input[name="jumlah"]');
    var jumlah = parseFloat(String(inpJml ? inpJml.value : '').replace(/[^\d]/g, '')) || 0;
    if (jumlah <= 0) { kotak.hidden = true; kotak.innerHTML = ''; return; }
    var kanal = selKanal ? selKanal.value : 'bank';
    var iso = inpTgl ? inpTgl.value : '';
    var awal = iso ? saldoDari(kanal === 'tunai' ? saldoTunai : saldoBank, iso) : 0;
    function baris(label, nilai, kelas) { return '<div class="baris-uang' + (kelas ? ' ' + kelas : '') + '"><span>' + label + '</span><strong>' + rpJs(nilai) + '</strong></div>'; }
    kotak.innerHTML = baris('Diterima masuk ' + (kanal === 'tunai' ? 'kas tunai' : 'bank'), jumlah)
      + baris('Saldo ' + (kanal === 'tunai' ? 'kas tunai' : 'bank') + ' pada tanggal terima', awal)
      + baris('Saldo ' + (kanal === 'tunai' ? 'kas tunai' : 'bank') + ' sesudah terima', awal + jumlah, 'neto');
    kotak.hidden = false;
  }
  function buka(tahap) {
    window.bukaFormModal('modal-terima', {
      tanggal: <?= json_encode($tgl_bayar_default ?? '') ?>,
      tahap: String(tahap), kanal: <?= json_encode($kanal_terakhir ?? 'bank') ?>
    });
    var m = document.getElementById('modal-terima');
    if (m && window.perbaruiSelectCari) m.querySelectorAll('select[data-select-cari]').forEach(function (sel) { window.perbaruiSelectCari(sel); });
    isiJumlah(); segarkanPratinjau();
  }
  window.bukaTerimaBaru = function () { buka(<?= (int) ($tahap_tersisa ?? 1) ?>); };
  window.bukaTerimaTahap = function (tahap) { buka(tahap); };
  document.addEventListener('change', function (e) {
    if (!e.target || !e.target.closest || !e.target.closest('#modal-terima')) return;
    if (e.target.name === 'tahap') isiJumlah();
    segarkanPratinjau();
  });
  document.addEventListener('input', function (e) {
    if (!e.target || !e.target.closest || !e.target.closest('#modal-terima')) return;
    segarkanPratinjau();
  });
})();
</script>
<?php if (! empty($tahap_buka)): ?>
<script>
// Pintu terwarisi ?tahap= (Workspace Keuangan): modal Catat
// Penerimaan tahap itu terbuka terisi kekurangannya.
document.addEventListener('DOMContentLoaded', function () { window.bukaTerimaTahap(<?= (int) $tahap_buka ?>); });
</script>
<?php endif; ?>
