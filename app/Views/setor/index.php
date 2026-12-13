<?php $label = ['pph22' => 'PPh Pasal 22', 'ppn' => 'PPN dipungut', 'pph21' => 'PPh Pasal 21', 'pph23' => 'PPh Pasal 23', 'pph42' => 'PPh Pasal 4 ayat 2', 'sisa_dana' => 'Pengembalian sisa dana (SIMPONI)']; ?>
<details class="panel panel-lipat" data-lipat-id="setor-kewajiban-pajak-per-masa-v2" open>
  <summary>Buku Pembantu Pajak — Kewajiban vs Setoran per Masa — <?= esc($sekolahAktif['nama_sekolah'] ?? '') ?><?= tombol_info('modal-info-buku-pembantu-pajak', 'Informasi buku pembantu pajak') ?></summary>

  <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 10px">
    <button type="button" class="tombol" onclick="bukaSetorBaru()"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Catat Bukti Setor</button>
    <button type="button" class="tombol" onclick="bukaSetorMulti()" title="Setor beberapa jenis/masa sekaligus dalam satu form"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('uang') ?></span> Setor Multi-Jenis</button>
    <span class="kecil-teks">Tombol <strong>Setor</strong> per baris membuka modal terisi jenis, masa, dan jumlah kekurangannya — tinggal isi Kode Billing/NTPN. <strong>Setor Multi-Jenis</strong> menyetor beberapa jenis/masa sekaligus satu tanggal (NTPN per baris, boleh sama); satu baris gagal = semua batal. Setoran keluar dari Buku Bank.</span>
  </div>
  <?php
  // Paket 1 Keuangan: satu tabel kewajiban (pajak per masa + sisa dana)
  // berkolom Aksi; masa berlabel bulan-tahun, status berlencana.
  $lencanaStatus = static function (string $status): array {
      $kelas = $status === 'Lunas' ? 'hijau' : ($status === 'Sebagian' ? 'kuning' : 'merah');
      return ['html' => '<span class="lencana ' . $kelas . '">' . esc($status) . '</span>'];
  };
  $tombolSetor = static function (string $jenis, string $masa, float $kurang): string {
      if ($kurang <= 0) {
          return '<span class="kecil-teks">—</span>';
      }
      return '<button type="button" class="tombol kecil" onclick="bukaSetorKewajiban(' . esc(json_encode($jenis), 'attr') . ', ' . esc(json_encode($masa), 'attr') . ')" title="Setor kekurangan ' . rp($kurang) . '">'
          . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('uang') . '</span> Setor</button>';
  };
  $barisWajib = [];
  $totWajib = $totDisetor = $totKurang = 0.0;
  foreach ($baris as $b) {
      $totWajib += (float) $b['wajib'];
      $totDisetor += (float) $b['disetor'];
      $totKurang += max(0, (float) $b['kurang']);
      $barisWajib[] = ['sel' => [
          (string) ($label[$b['jenis']] ?? $b['jenis']),
          (string) bulanTahun($b['masa']),
          ['teks' => rp($b['wajib']), 'angka' => true],
          ['teks' => rp($b['disetor']), 'angka' => true],
          ['teks' => rp(max(0, $b['kurang'])), 'angka' => true],
          $lencanaStatus((string) $b['status']),
          ['html' => $tombolSetor((string) $b['jenis'], (string) $b['masa'], (float) $b['kurang'])],
      ]];
  }
  $kurangSisa = max(0, (float) $sisa - (float) $setor_sisa);
  if ((float) $sisa > 0 || (float) $setor_sisa > 0) {
      $statusSisa = $kurangSisa <= 0 ? 'Lunas' : ((float) $setor_sisa > 0 ? 'Sebagian' : 'Belum disetor');
      $barisWajib[] = ['sel' => [
          (string) $label['sisa_dana'],
          '—',
          ['teks' => rp(max(0, (float) $sisa)), 'angka' => true],
          ['teks' => rp($setor_sisa), 'angka' => true],
          ['teks' => rp($kurangSisa), 'angka' => true],
          $lencanaStatus($statusSisa),
          ['html' => $tombolSetor('sisa_dana', '', $kurangSisa)],
      ]];
  }
  if ($barisWajib === []) {
      $barisWajib[] = ['sel' => [['teks' => 'Belum ada kewajiban pajak dari transaksi yang tercatat.', 'colspan' => 7]]];
  } elseif ($baris !== []) {
      $barisWajib[] = ['sel' => [
          ['html' => '<b>Total pajak</b>', 'colspan' => 2],
          ['html' => '<b>' . rp($totWajib) . '</b>', 'angka' => true],
          ['html' => '<b>' . rp($totDisetor) . '</b>', 'angka' => true],
          ['html' => '<b>' . rp($totKurang) . '</b>', 'angka' => true],
          ['html' => '<b>Belum disetor: ' . rp($totKurang) . '</b>'],
          '',
      ]];
  }
  echo tabel_bantu([
      'cari' => $barisWajib === [] ? false : 'Cari pajak / masa…',
      'kolom' => [
          ['judul' => 'Jenis Pajak'],
          ['judul' => 'Masa'],
          ['judul' => 'Kewajiban', 'angka' => true],
          ['judul' => 'Sudah Disetor', 'angka' => true],
          ['judul' => 'Belum Disetor', 'angka' => true],
          ['judul' => 'Status'],
          ['judul' => 'Aksi'],
      ],
      'baris' => $barisWajib,
  ]);
  ?>
  <p class="kecil-teks">Sisa dana bantuan yang tidak digunakan wajib disetorkan kembali ke kas negara melalui SIMPONI dan bukti setoran dilampirkan pada laporan akhir.</p>
</details>
<?= modal_info('modal-info-buku-pembantu-pajak', 'Informasi Buku Pembantu Pajak', '<p style="margin-top:0;text-align:left">Pajak yang dipungut/dipotong dari pembayaran invoice (PPh 22 &amp; PPN), pembayaran upah (PPh 21), dan biaya non-gedung (PPh 23 / PPh 4 ayat 2 / PPh 21 honor) wajib disetor ke kas negara dengan kode e-billing; bukti sahnya adalah NTPN. Buku pembantu ini membandingkan kewajiban dengan bukti setor yang sudah dicatat; saldo <strong>Belum Disetor</strong> adalah kewajiban yang masih harus disetor.</p>') ?>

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
          ! empty($s['masa']) ? (string) bulanTahun($s['masa']) : '—',
          ['teks' => rp($s['jumlah']), 'angka' => true],
          (string) ($s['kode_billing'] ?? '—'),
          ! empty($s['ntpn']) ? (string) $s['ntpn'] : ['html' => '<span class="lencana kuning">NTPN belum diisi</span>'],
          ['html' => tombol_hapus(base_url('bukti-setor/hapus/' . $s['id']), 'Hapus bukti setor ini?')],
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
  <details class="zona-bahaya-lipat"><summary>Zona bahaya — Kosongkan</summary><div style="margin-top:10px">
    <form method="post" action="<?= base_url('bukti-setor/kosongkan') ?>" data-konfirmasi="Kosongkan riwayat bukti setor sekolah ini? Semua <?= count($setor) ?> catatan akan dihapus (hapus lunak)." data-konfirmasi-judul="Kosongkan Bukti Setor" data-konfirmasi-tombol="Ya, Kosongkan" style="display:inline">
      <?= csrf_field() ?>
      <button type="submit" class="tombol bahaya-garis"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Kosongkan Bukti Setor</button>
    </form>
  </div></details>
</div>
<?php else: ?>
<div class="panel">
  <h2>Riwayat Bukti Setor</h2>
  <p style="margin:0">Belum ada bukti setor tercatat. Sesudah menyetor pajak atau sisa dana ke kas negara (e-billing/SIMPONI), catat buktinya lewat tombol <strong>Setor</strong> pada baris kewajibannya agar kewajiban terkurangi dan NTPN-nya tersimpan.</p>
</div>
<?php endif; ?>

<?php
// Pemilih kewajiban modal Setor (Paket 1): masa bukan teks bebas —
// pilihan jenis+masa+kurang dari daftar kewajiban server; sisa dana
// pilihan tanpa masa. Setoran di luar daftar (kelebihan/gabungan masa
// lain) tetap bisa lewat lipatan Lanjutan (jenis + pemilih bulan),
// server tetap memvalidasi masa + saldo bank + Bulan Terbuka.
$opsiKewajiban = [];
foreach ($baris as $b) {
    $opsiKewajiban[$b['jenis'] . '|' . $b['masa']] = [
        'label' => ($label[$b['jenis']] ?? $b['jenis']) . ' — ' . bulanTahun($b['masa'])
            . ((float) $b['kurang'] > 0 ? ' · kurang ' . rp($b['kurang']) : ' · lunas'),
        'data' => ['kurang' => (int) round(max(0, (float) $b['kurang']))],
    ];
}
if ($kurangSisa > 0 || (float) $setor_sisa > 0) {
    $opsiKewajiban['sisa_dana|'] = [
        'label' => $label['sisa_dana'] . ' · kurang ' . rp($kurangSisa),
        'data' => ['kurang' => (int) round($kurangSisa)],
    ];
}
if ($opsiKewajiban === []) {
    $opsiKewajiban[''] = 'Belum ada kewajiban — pakai Lanjutan di bawah';
}
$opsiJenisLanjutan = '';
foreach ($label as $nilaiJenis => $labelJenis) {
    $opsiJenisLanjutan .= '<option value="' . esc($nilaiJenis, 'attr') . '">' . esc($labelJenis) . '</option>';
}
$catatanSetor = '<div id="pratinjau-setor" class="pratinjau-uang" hidden></div>'
    . '<details class="fm-lipat" style="margin-top:12px"><summary>Setoran di luar daftar kewajiban (Lanjutan)</summary>'
    . '<p class="kecil-teks" style="margin:8px 0">Hanya bila menyetor masa/jenis yang belum ada di daftar kewajiban (mis. kelebihan setor). Isi keduanya untuk menggantikan pilihan kewajiban di atas; kosongkan untuk kembali memakai pilihan kewajiban.</p>'
    . '<div style="display:flex;gap:8px;flex-wrap:wrap">'
    . '<label class="kecil-teks">Jenis setoran<br><select name="jenis_lanjutan" data-select-cari>' . $opsiJenisLanjutan . '</select></label>'
    . '<label class="kecil-teks">Masa pajak<br><input type="month" name="masa_lanjutan"></label>'
    . '</div></details>';
?>
<?= form_modal([
    'id' => 'modal-setor',
    'judul' => 'Catat Bukti Setor',
    'aksi' => base_url('bukti-setor/simpan'),
    'lebar' => 720,
    'tersembunyi' => ['jenis', 'masa'],
    'kolom' => [
        ['nama' => 'kewajiban', 'label' => 'Kewajiban yang Disetor', 'jenis' => 'pilihan', 'opsi' => $opsiKewajiban, 'penuh' => true, 'petunjuk' => 'Jenis + masa + kekurangan terwarisi dari daftar kewajiban; setoran keluar dari Buku Bank.'],
        ['nama' => 'tanggal_setor', 'label' => 'Tanggal Setor', 'jenis' => 'tanggal', 'wajib' => true, 'min' => $buku_min ?? '', 'max' => $buku_max ?? '', 'petunjuk' => 'Bawaan: ' . ($tgl_bayar_asal ?? '') . ' · Buku terbuka: ' . ($buku_label ?? '')],
        ['nama' => 'jumlah', 'label' => 'Jumlah Disetor (Rp)', 'jenis' => 'uang', 'wajib' => true, 'petunjuk' => 'Terisi otomatis sebesar kekurangan kewajiban terpilih, boleh diubah.'],
        ['nama' => 'kode_billing', 'label' => 'Kode Billing', 'jenis' => 'teks', 'placeholder' => 'dari e-billing / SIMPONI'],
        ['nama' => 'ntpn', 'label' => 'NTPN', 'jenis' => 'teks', 'placeholder' => 'Nomor Transaksi Penerimaan Negara'],
        ['nama' => 'keterangan', 'label' => 'Keterangan', 'jenis' => 'teks', 'penuh' => true, 'placeholder' => 'opsional'],
    ],
    'catatan_html' => $catatanSetor,
    'tombol' => ['hapus' => false, 'simpan_teks' => 'Catat Bukti Setor'],
]) ?>
<script>
// Jembatan modal setor (Paket 1+2 Keuangan): tombol Setor per baris
// mewarisi jenis+masa+jumlah kekurangan; tombol umum memilih
// kewajiban berkekurangan pertama; tanggal satu aturan Keuangan;
// pratinjau sisa kewajiban + saldo bank sesudah setor. Server tetap
// memvalidasi masa, Bulan Terbuka, dan saldo bank tidak minus.
(function () {
  var saldoBank = <?= json_encode($saldo_bank_per_tanggal ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  function saldoDari(daftar, iso) { var s = 0; for (var i = 0; i < daftar.length; i++) { if (daftar[i].tanggal <= iso) s = daftar[i].saldo; else break; } return s; }
  function rpJs(n) { return Math.round(n).toLocaleString('id-ID'); }
  function modal() { return document.getElementById('modal-setor'); }
  function sinkron() {
    var m = modal(); if (!m) return;
    var sel = m.querySelector('select[name="kewajiban"]');
    var hidJenis = m.querySelector('input[name="jenis"]');
    var hidMasa = m.querySelector('input[name="masa"]');
    var selLanjut = m.querySelector('select[name="jenis_lanjutan"]');
    var inpMasaLanjut = m.querySelector('input[name="masa_lanjutan"]');
    var inpJumlah = m.querySelector('input[name="jumlah"]');
    var pakaiLanjutan = inpMasaLanjut && inpMasaLanjut.value !== '';
    if (pakaiLanjutan) {
      if (hidJenis) hidJenis.value = selLanjut ? selLanjut.value : '';
      if (hidMasa) hidMasa.value = inpMasaLanjut.value;
    } else if (sel && sel.value) {
      var bagian = sel.value.split('|');
      if (hidJenis) hidJenis.value = bagian[0] || '';
      if (hidMasa) hidMasa.value = bagian[1] || '';
      var opt = sel.options[sel.selectedIndex];
      var kurang = opt ? parseInt(opt.getAttribute('data-kurang') || '0', 10) : 0;
      if (inpJumlah && kurang > 0 && !inpJumlah.dataset.disentuh) {
        inpJumlah.value = kurang;
        inpJumlah.dispatchEvent(new Event('input', { bubbles: true }));
      }
    }
    segarkanPratinjau();
  }
  function segarkanPratinjau() {
    var m = modal();
    var kotak = document.getElementById('pratinjau-setor');
    if (!m || !kotak) return;
    var sel = m.querySelector('select[name="kewajiban"]');
    var inpTgl = m.querySelector('input[name="tanggal_setor"]');
    var inpJumlah = m.querySelector('input[name="jumlah"]');
    var inpMasaLanjut = m.querySelector('input[name="masa_lanjutan"]');
    var jumlah = parseFloat(String(inpJumlah ? inpJumlah.value : '').replace(/[^\d]/g, '')) || 0;
    if (jumlah <= 0) { kotak.hidden = true; kotak.innerHTML = ''; return; }
    var opt = sel ? sel.options[sel.selectedIndex] : null;
    var kurang = opt && sel.value ? parseInt(opt.getAttribute('data-kurang') || '0', 10) : 0;
    var iso = inpTgl ? inpTgl.value : '';
    var awal = iso ? saldoDari(saldoBank, iso) : 0;
    var sesudah = awal - jumlah;
    function baris(label, nilai, kelas) { return '<div class="baris-uang' + (kelas ? ' ' + kelas : '') + '"><span>' + label + '</span><strong>' + rpJs(nilai) + '</strong></div>'; }
    var html = '';
    if (!(inpMasaLanjut && inpMasaLanjut.value !== '')) {
      html += baris('Kekurangan kewajiban terpilih', kurang)
        + baris('Disetor sekarang (keluar Buku Bank)', jumlah)
        + baris(kurang - jumlah >= 0 ? 'Sisa kewajiban sesudah setor' : 'Kelebihan setor (tidak mengurangi masa lain)', Math.abs(kurang - jumlah));
    } else {
      html += baris('Disetor sekarang (keluar Buku Bank)', jumlah);
    }
    html += baris('Saldo bank pada tanggal setor', awal)
      + baris('Saldo bank sesudah setor', sesudah, 'neto' + (sesudah < 0 ? ' minus' : ''))
      + (sesudah < 0 ? '<p class="peringatan-pratinjau">Saldo bank menjadi minus — server akan menolak setoran ini pada tanggal tersebut.</p>' : '');
    kotak.innerHTML = html;
    kotak.hidden = false;
  }
  function buka(kunci) {
    window.bukaFormModal('modal-setor', { tanggal_setor: <?= json_encode($tgl_bayar_default ?? '') ?> });
    var m = modal();
    if (!m) return;
    var sel = m.querySelector('select[name="kewajiban"]');
    var inpJumlah = m.querySelector('input[name="jumlah"]');
    if (inpJumlah) delete inpJumlah.dataset.disentuh;
    if (sel) {
      var tujuan = kunci;
      if (!tujuan) {
        for (var i = 0; i < sel.options.length; i++) {
          if (parseInt(sel.options[i].getAttribute('data-kurang') || '0', 10) > 0) { tujuan = sel.options[i].value; break; }
        }
      }
      if (tujuan) sel.value = tujuan;
    }
    var inpMasaLanjut = m.querySelector('input[name="masa_lanjutan"]');
    if (inpMasaLanjut) inpMasaLanjut.value = '';
    if (window.perbaruiSelectCari) m.querySelectorAll('select[data-select-cari]').forEach(function (s) { window.perbaruiSelectCari(s); });
    sinkron();
  }
  window.bukaSetorBaru = function () { buka(''); };
  window.bukaSetorKewajiban = function (jenis, masa) { buka(jenis + '|' + masa); };
  document.addEventListener('change', function (e) {
    if (!e.target || !e.target.closest || !e.target.closest('#modal-setor')) return;
    if (e.target.name === 'kewajiban') {
      var inpJumlah = modal().querySelector('input[name="jumlah"]');
      if (inpJumlah) delete inpJumlah.dataset.disentuh;
    }
    sinkron();
  });
  document.addEventListener('input', function (e) {
    if (!e.target || !e.target.closest || !e.target.closest('#modal-setor')) return;
    if (e.target.name === 'jumlah' && e.isTrusted) e.target.dataset.disentuh = '1';
    segarkanPratinjau();
  });
})();
</script>

<?php
// Modal Setor Multi-Jenis (Paket 3 Keuangan): satu tanggal setor,
// beberapa baris kewajiban (jenis+masa terwarisi daftar kewajiban,
// jumlah terisi kekurangan) + Kode Billing/NTPN per baris (NTPN
// sama antarbaris boleh). Simpan transaksional ke
// bukti-setor/simpan-multi — semua baris atau tidak sama sekali.
$opsiMulti = [];
foreach ($baris as $b) {
    if ((float) $b['kurang'] > 0) {
        $opsiMulti[$b['jenis'] . '|' . $b['masa']] = [
            'label' => ($label[$b['jenis']] ?? $b['jenis']) . ' — ' . bulanTahun($b['masa']) . ' · kurang ' . rp($b['kurang']),
            'kurang' => (int) round((float) $b['kurang']),
        ];
    }
}
if ($kurangSisa > 0) {
    $opsiMulti['sisa_dana|'] = ['label' => $label['sisa_dana'] . ' · kurang ' . rp($kurangSisa), 'kurang' => (int) round($kurangSisa)];
}
?>
<div id="modal-setor-multi" class="mk-lapik" hidden data-form-modal>
  <div class="mk-kartu fm-kartu" role="dialog" aria-modal="true" aria-labelledby="modal-setor-multi-judul" style="max-width:880px;width:96vw;max-height:92vh;overflow-y:auto;text-align:left">
    <div class="fm-kepala"><h3 id="modal-setor-multi-judul" data-fm-judul>Setor Pajak Multi-Jenis</h3></div>
    <form method="post" novalidate data-fm-form action="<?= base_url('bukti-setor/simpan-multi') ?>">
      <?= csrf_field() ?>
      <div class="fm-isi">
        <div class="galat" data-fm-galat hidden style="margin-bottom:12px"></div>
        <p class="kecil-teks" style="margin:0 0 12px">Tanggal setor diisi <strong>sekali</strong> untuk semua baris; tiap baris satu jenis+masa dengan Kode Billing/NTPN sendiri (NTPN yang sama antarbaris boleh). Satu baris gagal berarti <strong>semua baris batal</strong> — tidak ada yang tersimpan sebagian. Setoran keluar dari Buku Bank.</p>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;margin-bottom:12px">
          <label class="kecil-teks">Tanggal Setor<br><input type="date" name="tanggal_setor" required min="<?= esc($buku_min ?? '', 'attr') ?>" max="<?= esc($buku_max ?? '', 'attr') ?>"></label>
          <span class="kecil-teks">Bawaan: <?= esc($tgl_bayar_asal ?? '') ?> · Buku terbuka: <?= esc($buku_label ?? '') ?></span>
        </div>
        <div id="baris-setor-multi"></div>
        <?php if ($opsiMulti === []): ?><p class="kecil-teks">Tidak ada kewajiban berkekurangan saat ini — setoran di luar daftar memakai tombol Catat Bukti Setor (Lanjutan).</p><?php endif; ?>
        <button type="button" class="tombol kecil abu" id="tambah-baris-setor" title="Tambah baris jenis/masa"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Tambah Baris</button>
        <div style="margin-top:12px"><label class="kecil-teks">Keterangan (semua baris)<br><input type="text" name="keterangan" placeholder="opsional" style="max-width:420px"></label></div>
        <div id="pratinjau-setor-multi" class="pratinjau-uang" hidden></div>
      </div>
      <div class="fm-kaki">
        <button type="button" class="tombol abu" data-fm-tutup><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('silang') ?></span> Batal</button>
        <button type="submit" class="tombol" data-fm-simpan><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('uang') ?></span> <span data-fm-simpan-teks>Setor Semua</span></button>
      </div>
    </form>
    <template id="templat-baris-setor">
      <div class="baris-setor-multi" style="border:1px solid var(--ui-border, #d9dee6);border-radius:12px;padding:10px 12px;margin:0 0 10px">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:8px;align-items:end">
          <label class="kecil-teks" style="grid-column:span 2">Kewajiban (jenis + masa)<br>
            <select name="kewajiban[]" class="multi-kewajiban" style="width:100%">
              <?php foreach ($opsiMulti as $nilaiMulti => $opsiBaris): ?>
              <option value="<?= esc($nilaiMulti, 'attr') ?>" data-kurang="<?= (int) $opsiBaris['kurang'] ?>"><?= esc($opsiBaris['label']) ?></option>
              <?php endforeach; ?>
            </select></label>
          <label class="kecil-teks">Jumlah (Rp)<br><input type="text" inputmode="numeric" data-uang name="jumlah[]" class="multi-jumlah" required style="width:100%"></label>
          <label class="kecil-teks">Kode Billing<br><input type="text" name="kode_billing[]" placeholder="e-billing / SIMPONI" style="width:100%"></label>
          <label class="kecil-teks">NTPN<br><input type="text" name="ntpn[]" placeholder="boleh sama antarbaris" style="width:100%"></label>
        </div>
        <div style="margin-top:8px;text-align:right">
          <button type="button" class="tombol kecil bahaya-garis multi-hapus-baris" title="Hapus baris ini"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Hapus Baris</button>
        </div>
      </div>
    </template>
  </div>
</div>
<script>
// Jembatan modal Setor Multi-Jenis: baris terisi awal dari kewajiban
// berkekurangan, tambah/hapus baris, pratinjau total + saldo bank
// sesudah setor semua. Klik latar tidak menutup modal (perilaku
// bersama data-form-modal); server memvalidasi ulang transaksional.
(function () {
  var saldoBankMulti = <?= json_encode($saldo_bank_per_tanggal ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  var kunciAwal = <?= json_encode(array_keys($opsiMulti), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  function saldoDariMulti(iso) { var s = 0; for (var i = 0; i < saldoBankMulti.length; i++) { if (saldoBankMulti[i].tanggal <= iso) s = saldoBankMulti[i].saldo; else break; } return s; }
  function rpMulti(n) { return Math.round(n).toLocaleString('id-ID'); }
  function wadah() { return document.getElementById('baris-setor-multi'); }
  function segarkanPratinjauMulti() {
    var m = document.getElementById('modal-setor-multi');
    var kotak = document.getElementById('pratinjau-setor-multi');
    if (!m || !kotak) return;
    var total = 0;
    m.querySelectorAll('.multi-jumlah').forEach(function (inp) {
      total += parseFloat(String(inp.value || '').replace(/[^\d]/g, '')) || 0;
    });
    if (total <= 0) { kotak.hidden = true; kotak.innerHTML = ''; return; }
    var inpTgl = m.querySelector('input[name="tanggal_setor"]');
    var awal = inpTgl && inpTgl.value ? saldoDariMulti(inpTgl.value) : 0;
    var sesudah = awal - total;
    function baris(label, nilai, kelas) { return '<div class="baris-uang' + (kelas ? ' ' + kelas : '') + '"><span>' + label + '</span><strong>' + rpMulti(nilai) + '</strong></div>'; }
    kotak.innerHTML = baris('Total disetor semua baris (keluar Buku Bank)', total)
      + baris('Saldo bank pada tanggal setor', awal)
      + baris('Saldo bank sesudah setor semua', sesudah, 'neto' + (sesudah < 0 ? ' minus' : ''))
      + (sesudah < 0 ? '<p class="peringatan-pratinjau">Saldo bank menjadi minus — server akan menolak seluruh setoran ini pada tanggal tersebut.</p>' : '');
    kotak.hidden = false;
  }
  function tambahBaris(kunci) {
    var templat = document.getElementById('templat-baris-setor');
    var w = wadah();
    if (!templat || !w) return;
    var frag = templat.content.cloneNode(true);
    var barisEl = frag.querySelector('.baris-setor-multi');
    var sel = frag.querySelector('.multi-kewajiban');
    var inp = frag.querySelector('.multi-jumlah');
    if (sel && kunci) sel.value = kunci;
    if (sel && inp) {
      var opt = sel.options[sel.selectedIndex];
      var kurang = opt ? parseInt(opt.getAttribute('data-kurang') || '0', 10) : 0;
      if (kurang > 0) inp.value = kurang;
    }
    w.appendChild(frag);
    if (window.inisiasiUang) window.inisiasiUang(barisEl);
    segarkanPratinjauMulti();
  }
  window.bukaSetorMulti = function () {
    window.bukaFormModal('modal-setor-multi', { tanggal_setor: <?= json_encode($tgl_bayar_default ?? '') ?> });
    var w = wadah();
    if (w) w.innerHTML = '';
    if (kunciAwal.length) kunciAwal.forEach(function (k) { tambahBaris(k); });
    else tambahBaris('');
    segarkanPratinjauMulti();
  };
  document.addEventListener('click', function (e) {
    if (!e.target.closest) return;
    if (e.target.closest('#tambah-baris-setor')) { tambahBaris(''); return; }
    var hapus = e.target.closest('.multi-hapus-baris');
    if (hapus) {
      var barisEl = hapus.closest('.baris-setor-multi');
      if (barisEl) barisEl.remove();
      segarkanPratinjauMulti();
    }
  });
  document.addEventListener('change', function (e) {
    if (!e.target.closest || !e.target.closest('#modal-setor-multi')) return;
    if (e.target.classList && e.target.classList.contains('multi-kewajiban')) {
      var barisEl = e.target.closest('.baris-setor-multi');
      var inp = barisEl ? barisEl.querySelector('.multi-jumlah') : null;
      var opt = e.target.options[e.target.selectedIndex];
      var kurang = opt ? parseInt(opt.getAttribute('data-kurang') || '0', 10) : 0;
      if (inp && kurang > 0) { inp.value = kurang; inp.dispatchEvent(new Event('input', { bubbles: true })); }
    }
    segarkanPratinjauMulti();
  });
  document.addEventListener('input', function (e) {
    if (!e.target.closest || !e.target.closest('#modal-setor-multi')) return;
    segarkanPratinjauMulti();
  });
})();
<?php if (! empty($setor_buka)): ?>
// Pintu terwarisi ?setor=jenis|masa (Workspace Keuangan/Buku Pajak).
document.addEventListener('DOMContentLoaded', function () {
  var bagian = <?= json_encode($setor_buka) ?>.split('|');
  window.bukaSetorKewajiban(bagian[0] || '', bagian[1] || '');
});
<?php endif; ?>
</script>
