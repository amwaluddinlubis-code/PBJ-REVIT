<?php $label = ['pph22' => 'PPh Pasal 22', 'ppn' => 'PPN dipungut', 'pph21' => 'PPh Pasal 21', 'pph23' => 'PPh Pasal 23', 'pph42' => 'PPh Pasal 4 ayat 2', 'sisa_dana' => 'Pengembalian sisa dana (SIMPONI)']; ?>
<details class="panel panel-lipat" data-lipat-id="setor-kewajiban-pajak-per-masa" open>
  <summary>Buku Pembantu Pajak — Kewajiban vs Setoran per Masa — <?= esc($sekolahAktif['nama_sekolah'] ?? '') ?><?= tombol_info('modal-info-buku-pembantu-pajak', 'Informasi buku pembantu pajak') ?></summary>

  <?php
  $barisWajib = [];
  $totWajib = $totDisetor = $totKurang = 0.0;
  foreach ($baris as $b) {
      $totWajib += (float) $b['wajib'];
      $totDisetor += (float) $b['disetor'];
      $totKurang += max(0, (float) $b['kurang']);
      $barisWajib[] = ['sel' => [
          (string) ($label[$b['jenis']] ?? $b['jenis']),
          (string) $b['masa'],
          ['teks' => rp($b['wajib']), 'angka' => true],
          ['teks' => rp($b['disetor']), 'angka' => true],
          ['teks' => rp(max(0, $b['kurang'])), 'angka' => true],
          (string) $b['status'],
      ]];
  }
  if ($baris === []) {
      $barisWajib[] = ['sel' => [['teks' => 'Belum ada kewajiban pajak dari transaksi yang tercatat.', 'colspan' => 6]]];
  } else {
      $barisWajib[] = ['sel' => [
          ['html' => '<b>Total</b>', 'colspan' => 2],
          ['html' => '<b>' . rp($totWajib) . '</b>', 'angka' => true],
          ['html' => '<b>' . rp($totDisetor) . '</b>', 'angka' => true],
          ['html' => '<b>' . rp($totKurang) . '</b>', 'angka' => true],
          ['html' => '<b>Belum disetor: ' . rp($totKurang) . '</b>'],
      ]];
  }
  echo tabel_bantu([
      'cari' => $baris === [] ? false : 'Cari pajak / masa…',
      'kolom' => [
          ['judul' => 'Jenis Pajak'],
          ['judul' => 'Masa'],
          ['judul' => 'Kewajiban', 'angka' => true],
          ['judul' => 'Sudah Disetor', 'angka' => true],
          ['judul' => 'Belum Disetor', 'angka' => true],
          ['judul' => 'Status'],
      ],
      'baris' => $barisWajib,
  ]);
  ?>
</details>
<?= modal_info('modal-info-buku-pembantu-pajak', 'Informasi Buku Pembantu Pajak', '<p style="margin-top:0;text-align:left">Pajak yang dipungut/dipotong dari pembayaran invoice (PPh 22 &amp; PPN), pembayaran upah (PPh 21), dan biaya non-gedung (PPh 23 / PPh 4 ayat 2 / PPh 21 honor) wajib disetor ke kas negara dengan kode e-billing; bukti sahnya adalah NTPN. Buku pembantu ini membandingkan kewajiban dengan bukti setor yang sudah dicatat; saldo <strong>Belum Disetor</strong> adalah kewajiban yang masih harus disetor.</p>') ?>

<details class="panel panel-lipat" data-lipat-id="setor-sisa-dana-bantuan">
  <summary>Sisa Dana Bantuan</summary>

  <?php /* Tabel ringkasan 2 kolom tanpa kepala kolom — dipertahankan manual
     (bukan tabel daftar; tabel_bantu selalu merender baris kepala). */ ?>
  <table>
    <tr><td style="width:300px">Sisa dana (diterima − digunakan)</td><td class="angka"><?= rp($sisa) ?></td></tr>
    <tr><td>Sudah disetor kembali ke kas negara</td><td class="angka"><?= rp($setor_sisa) ?></td></tr>
    <tr><td><b>Belum disetor</b></td><td class="angka"><b><?= rp(max(0, $sisa - $setor_sisa)) ?></b></td></tr>
  </table>
  <p class="kecil-teks">Menurut Juknis, sisa dana bantuan yang tidak digunakan wajib disetorkan kembali ke kas negara melalui SIMPONI dan bukti setoran dilampirkan pada laporan akhir.</p>
</details>

<details class="panel panel-lipat" data-lipat-id="setor-catat-bukti-setor">
  <summary>Catat Bukti Setor</summary>

  <button type="button" class="tombol" onclick="bukaSetorBaru()"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Catat Bukti Setor</button>
</details>

<?php if ($setor !== []): ?>
<div class="panel" data-bulk-akar x-data="komponenBulk('form-bulk-setor','ids-setor')">
  <h2>Riwayat Bukti Setor</h2>
  <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 10px">
    <form id="form-bulk-setor" method="post" action="<?= base_url('bukti-setor/hapus-massal') ?>" data-konfirmasi-judul="Hapus Bukti Setor Terpilih" data-konfirmasi-tombol="Ya, Hapus" style="display:inline">
      <?= csrf_field() ?>
      <span id="ids-setor"></span>
      <button type="button" class="tombol bahaya-garis" :disabled="terpilih.length === 0" @click="kirim('Hapus {n} bukti setor terpilih?')"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Hapus Terpilih (<span x-text="terpilih.length">0</span>)</button>
    </form>
  </div>
  <?php
  $barisSetor = [];
  foreach ($setor as $s) {
      $barisSetor[] = ['sel' => [
          ['html' => '<input type="checkbox" data-pilih value="' . (int) $s['id'] . '" x-model="terpilih">'],
          (string) tgl($s['tanggal_setor']),
          (string) ($label[$s['jenis']] ?? $s['jenis']),
          (string) ($s['masa'] ?? '—'),
          ['teks' => rp($s['jumlah']), 'angka' => true],
          (string) ($s['kode_billing'] ?? '—'),
          (string) ($s['ntpn'] ?? '—'),
          ['html' => '<form class="inline" method="post" action="' . base_url('bukti-setor/hapus/' . $s['id']) . '" data-konfirmasi="Hapus bukti setor ini?">' . csrf_field() . '<button class="tombol kecil bahaya-garis" type="submit"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('hapus') . '</span> Hapus</button></form>'],
      ]];
  }
  echo tabel_bantu([
      'cari' => 'Cari bukti setor…',
      'paginasi' => 10,
      'kolom' => [
          ['judul_html' => '<input type="checkbox" title="Pilih semua bukti setor" @change="pilihSemua($event)">', 'lebar' => '34px'],
          ['judul' => 'Tanggal'],
          ['judul' => 'Jenis'],
          ['judul' => 'Masa'],
          ['judul' => 'Jumlah', 'angka' => true],
          ['judul' => 'Kode Billing'],
          ['judul' => 'NTPN'],
          ['judul' => ''],
      ],
      'baris' => $barisSetor,
  ]);
  ?>
  <div class="zona-bahaya" style="padding:10px 12px;border-radius:12px"><strong>Zona bahaya</strong>
    <form method="post" action="<?= base_url('bukti-setor/kosongkan') ?>" data-konfirmasi="Kosongkan riwayat bukti setor sekolah ini? Semua <?= count($setor) ?> catatan akan dihapus (hapus lunak)." data-konfirmasi-judul="Kosongkan Bukti Setor" data-konfirmasi-tombol="Ya, Kosongkan" style="display:inline">
      <?= csrf_field() ?>
      <button type="submit" class="tombol bahaya-garis"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Kosongkan Bukti Setor</button>
    </form>
  </div>
</div>
<?php else: ?>
<div class="panel">
  <h2>Riwayat Bukti Setor</h2>
  <p style="margin:0">Belum ada bukti setor tercatat. Sesudah menyetor pajak atau sisa dana ke kas negara (e-billing/SIMPONI), catat buktinya di sini agar kewajiban pada Buku Pembantu Pajak di atas terkurangi dan NTPN-nya tersimpan.</p>
  <p style="margin-bottom:0"><button type="button" class="tombol" onclick="bukaSetorBaru()"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Catat Bukti Setor</button></p>
</div>
<?php endif; ?>

<?php
// Peta kekurangan per jenis+masa untuk isi-otomatis jumlah & saring jenis.
$petaKurang = [];
foreach ($baris as $b) {
    $petaKurang[$b['jenis'] . '|' . $b['masa']] = max(0, (float) $b['kurang']);
}
$petaKurang['sisa_dana|'] = max(0, (float) $sisa - (float) $setor_sisa);
?>
<?= form_modal([
    'id' => 'modal-setor',
    'judul' => 'Catat Bukti Setor',
    'aksi' => base_url('bukti-setor/simpan'),
    'lebar' => 720,
    'kolom' => [
        ['nama' => 'jenis', 'label' => 'Jenis Setoran', 'jenis' => 'pilihan', 'opsi' => $label],
        ['nama' => 'masa', 'label' => 'Masa Pajak', 'jenis' => 'teks', 'placeholder' => 'YYYY-MM', 'petunjuk' => 'Bulan masa pajak, format YYYY-MM (cth. 2026-11). Wajib untuk pajak.'],
        ['nama' => 'tanggal_setor', 'label' => 'Tanggal Setor', 'jenis' => 'tanggal', 'wajib' => true, 'min' => $buku_min ?? '', 'max' => $buku_max ?? '', 'petunjuk' => 'Buku terbuka: ' . ($buku_label ?? '')],
        ['nama' => 'jumlah', 'label' => 'Jumlah Disetor (Rp)', 'jenis' => 'uang', 'wajib' => true, 'petunjuk' => 'Terisi otomatis sebesar kekurangan kewajiban masa terpilih, boleh diubah.'],
        ['nama' => 'kode_billing', 'label' => 'Kode Billing', 'jenis' => 'teks', 'placeholder' => 'dari e-billing / SIMPONI'],
        ['nama' => 'ntpn', 'label' => 'NTPN', 'jenis' => 'teks', 'placeholder' => 'Nomor Transaksi Penerimaan Negara'],
        ['nama' => 'keterangan', 'label' => 'Keterangan', 'jenis' => 'teks', 'penuh' => true, 'placeholder' => 'opsional'],
    ],
    'tombol' => ['hapus' => false, 'simpan_teks' => 'Catat Bukti Setor'],
]) ?>
<script type="application/json" id="data-kurang-setor"><?= json_encode($petaKurang, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script>
// Jembatan modal setor: tanggal bawaan Bulan Terbuka; jumlah terisi
// otomatis sebesar kekurangan kewajiban jenis+masa terpilih dan pilihan
// jenis disaring ke yang berkewajiban pada masa itu (sisa dana bila ada).
(function () {
  var kurang = {};
  try { kurang = JSON.parse(document.getElementById('data-kurang-setor').textContent || '{}'); } catch (e) {}
  function kunci(jenis, masa) { return jenis === 'sisa_dana' ? 'sisa_dana|' : jenis + '|' + (masa || ''); }
  function terapkan() {
    var m = document.getElementById('modal-setor');
    if (!m) return;
    var selJenis = m.querySelector('select[name="jenis"]');
    var inpMasa = m.querySelector('input[name="masa"]');
    var inpJumlah = m.querySelector('input[name="jumlah"]');
    if (!selJenis || !inpMasa || !inpJumlah) return;
    var masa = (inpMasa.value || '').trim();
    Array.prototype.forEach.call(selJenis.options, function (opt) {
      if (!opt.value) return;
      var ada = (kurang[kunci(opt.value, masa)] || 0) > 0;
      opt.disabled = !ada && opt.value !== selJenis.value;
    });
    if (window.perbaruiSelectCari) window.perbaruiSelectCari(selJenis);
    var k = kurang[kunci(selJenis.value, masa)];
    if (k != null && k > 0) {
      inpJumlah.value = Math.round(k);
      inpJumlah.dispatchEvent(new Event('input', { bubbles: true }));
    }
  }
  window.bukaSetorBaru = function () {
    window.bukaFormModal('modal-setor', { tanggal_setor: <?= json_encode($tgl_bayar_default ?? date('Y-m-d')) ?>, masa: <?= json_encode($buku_ym ?? '') ?> });
    var m = document.getElementById('modal-setor');
    if (m && window.perbaruiSelectCari) {
      m.querySelectorAll('select[data-select-cari]').forEach(function (sel) { window.perbaruiSelectCari(sel); });
    }
    terapkan();
  };
  document.addEventListener('change', function (e) {
    if (!e.target || !e.target.closest || !e.target.closest('#modal-setor')) return;
    if (e.target.name === 'jenis' || e.target.name === 'masa') terapkan();
  });
})();
</script>
