<?php /* Jurnal Pembayaran: form catat pembayaran memakai helper form_modal
   (simpan AJAX ke Invoice::jurnalTambah; penjaga bendahara, Bulan
   Bekerja, dan kontrol pagu tetap di controller). Tombol Ubah per
   baris membuka form_modal yang sama dengan Buku Kas ke endpoint
   Invoice::jurnalUbah (tanggal/kanal/keterangan; jumlah tidak diubah;
   penjaga Bulan Terbuka, peran, audit, dan saldo sesudah ubah tetap
   di controller). Form hapus baris jurnal tetap POST biasa. Tabel
   dirender tabel_bantu. */ ?>
<?= $this->include('invoice/_tab') ?>
<?php if (! empty($pesan_pilih)): ?><div class="peringatan-kuning" style="margin-bottom:12px"><?= esc($pesan_pilih) ?></div><?php endif; ?>
<div class="panel">
  <h2>Catat Pembayaran</h2>
  <button type="button" class="tombol" onclick="bukaJurnalBaru()"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('uang') ?></span> Catat Pembayaran</button>
  <span class="kecil-teks">Ini satu-satunya tempat mencatat pembayaran invoice. Tanggal, kanal, saldo, pajak, pagu, dan tarik tunai otomatis diperiksa di sini.</span>
</div>
<?php
$opsiBelum = ['' => '— pilih invoice —'];
foreach ($belum as $b) {
    $opsiBelum[(int) $b['id']] = [
        'label' => 'Invoice ' . fmtInvoice($b['nomor_urut'], $b['tanggal'] ?? null) . ' (SPK ' . fmtSpk($b['spk_nomor']) . ') — ' . rp($b['nilai']),
        'data' => ['tanggal' => (string) ($b['tanggal'] ?? ''), 'dibayar' => (string) (int) ($b['dibayar'] ?? 0), 'isi' => (string) ($b['isi'] ?? ''),
            'bruto' => (string) (int) $b['nilai'], 'dpp' => (string) (int) ($b['pajak']['dpp'] ?? 0),
            'ppn' => (string) (int) ($b['pajak']['ppn'] ?? 0), 'pph' => (string) (int) ($b['pajak']['pph22'] ?? 0)],
    ];
}
?>
<?= form_modal([
    'id' => 'modal-jurnal',
    'judul' => 'Catat Pembayaran',
    'aksi' => base_url('invoice/jurnal-tambah'),
    'kolom' => [
        ['nama' => 'invoice_id', 'label' => 'Invoice Belum Bayar', 'jenis' => 'pilihan', 'wajib' => true, 'opsi' => $opsiBelum],
        ['nama' => 'tanggal', 'label' => 'Tanggal Bayar', 'jenis' => 'tanggal', 'min' => $tgl_lantai_bayar ?? ($buku_min ?? ''), 'max' => $buku_max ?? '', 'petunjuk' => 'Mulai pencatatan terakhir ' . tgl($tgl_lantai_bayar ?? null) . ' · Buku terbuka: ' . ($buku_label ?? '')],
        ['nama' => 'kanal', 'label' => 'Kanal Pembayaran', 'jenis' => 'pilihan', 'opsi' => ['tunai' => 'Tunai (Buku Kas Tunai)', 'bank' => 'Bank / Non-Tunai (Buku Bank)'], 'petunjuk' => 'Bawaan tunai — hanya pembayaran non-tunai yang masuk Buku Bank'],
        ['nama' => 'keterangan', 'label' => 'Keterangan', 'jenis' => 'teks'],
    ],
    'catatan_html' => '<div id="pratinjau-jurnal" class="pratinjau-uang" hidden></div>'
        . '<div id="info-kurang-jurnal" hidden style="margin-top:12px">'
        . '<p class="kecil-teks" style="margin:0 0 6px" data-teks-kurang></p>'
        . '<label style="display:flex;gap:8px;align-items:flex-start"><input type="checkbox" name="tarik_otomatis" value="1" style="margin-top:2px">'
        . '<span>Tarik tunai dari bank otomatis sebesar kekurangan<span class="kecil-teks" style="display:block">Pasangan bank keluar + tunai masuk tercatat pada tanggal bayar yang sama; tanpa centang ini pembayaran tunai yang kurang saldo ditolak seperti semula.</span></span></label></div>',
    'tombol' => ['simpan_teks' => 'Catat Bayar', 'hapus' => false],
]) ?>
<script>
// Jembatan modal Jurnal: tanggal bayar direkomendasikan dari lantai
// pencatatan terakhir — MAX(pencatatan terakhir di pembukuan, tanggal
// invoice terpilih), dijepit ke Bulan Terbuka; tanpa pencatatan sama
// sekali memakai bawaan Bulan Terbuka. Server tetap menegakkan
// penjaganya (lantai tanggal + saldo).
(function () {
  var invoicePilih = <?= (int) ($invoice_pilih ?? 0) ?>;
  var tglLantai = '<?= esc($tgl_lantai_bayar ?? '', 'js') ?>';
  var tglBawaan = '<?= esc($tgl_bayar_default ?? date('Y-m-d'), 'js') ?>';
  var bukuMin = '<?= esc($buku_min ?? '', 'js') ?>';
  var bukuMax = '<?= esc($buku_max ?? '', 'js') ?>';
  function rekomendasi(tglInvoice) {
    var calon = tglLantai || '';
    if (tglInvoice && tglInvoice > calon) calon = tglInvoice;
    if (!calon) return tglBawaan;
    if (bukuMin && calon < bukuMin) return bukuMin;
    if (bukuMax && calon > bukuMax) return bukuMax;
    return calon;
  }
  function isiTanggal(iso) {
    var m = document.getElementById('modal-jurnal');
    if (!m || !iso) return;
    var inp = m.querySelector('input[name="tanggal"]');
    if (!inp) return;
    // Nilai input tanggal selalu ISO; tampilan dd/mm/yyyy
    // disinkronkan tanggal.js dari peristiwa di bawah.
    inp.value = iso;
    inp.dispatchEvent(new Event('input', { bubbles: true }));
    inp.dispatchEvent(new Event('change', { bubbles: true }));
  }
  window.bukaJurnalBaru = function () {
    window.bukaFormModal('modal-jurnal', { tanggal: rekomendasi('') });
    var m = document.getElementById('modal-jurnal');
    if (invoicePilih && m) {
      var selInvoice = m.querySelector('select[name="invoice_id"]');
      if (selInvoice) {
        selInvoice.value = String(invoicePilih);
        selInvoice.dispatchEvent(new Event('change', { bubbles: true }));
        if (window.perbaruiSelectCari) window.perbaruiSelectCari(selInvoice);
      }
    }
    if (m && window.perbaruiSelectCari) {
      m.querySelectorAll('select[data-select-cari]').forEach(function (sel) { window.perbaruiSelectCari(sel); });
    }
    segarkanKurang();
    segarkanPratinjau();
  };
  // Keterangan terisi otomatis ringkasan isi invoice terpilih
  // (keputusan Wilda 1 Des 2026) selama isian masih kosong atau
  // masih berisi ringkasan otomatis sebelumnya — ketikan pengguna
  // tidak ditimpa. Server mengisi bawaan yang sama bila keterangan
  // dikosongkan saat simpan.
  var isiOtomatisTerakhir = '';
  function isiKeteranganDariInvoice(opt) {
    var m = document.getElementById('modal-jurnal');
    if (!m) return;
    var inp = m.querySelector('input[name="keterangan"]');
    if (!inp) return;
    var isi = opt ? (opt.getAttribute('data-isi') || '') : '';
    if (inp.value === '' || inp.value === isiOtomatisTerakhir) {
      inp.value = isi;
      inp.dispatchEvent(new Event('input', { bubbles: true }));
    }
    isiOtomatisTerakhir = isi;
  }
  document.addEventListener('change', function (e) {
    if (!e.target || e.target.name !== 'invoice_id' || !e.target.closest || !e.target.closest('#modal-jurnal')) return;
    var opt = e.target.options[e.target.selectedIndex];
    isiTanggal(rekomendasi(opt ? (opt.getAttribute('data-tanggal') || '') : ''));
    isiKeteranganDariInvoice(opt);
    segarkanKurang();
    segarkanPratinjau();
  });
  // Kekurangan tunai & opsi tarik otomatis: saldo akhir hari tunai per
  // tanggal dari server; kekurangan = nilai bersih invoice terpilih
  // dikurangi saldo pada tanggal bayar. Server menghitung ulang saat
  // simpan — tampilan ini hanya pemberitahuan.
  var saldoTunai = <?= json_encode($saldo_tunai_per_tanggal ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  var saldoBank = <?= json_encode($saldo_bank_per_tanggal ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  function saldoDari(daftar, iso) {
    var s = 0;
    for (var i = 0; i < daftar.length; i++) {
      if (daftar[i].tanggal <= iso) s = daftar[i].saldo; else break;
    }
    return s;
  }
  function saldoPada(iso) { return saldoDari(saldoTunai, iso); }
  // Pratinjau uang berlabel (Paket 1): bruto -> DPP/PPN/PPh -> neto,
  // dari angka server yang sama dengan pencatatan (pajakPembelian).
  function segarkanPratinjau() {
    var m = document.getElementById('modal-jurnal');
    var kotak = document.getElementById('pratinjau-jurnal');
    if (!m || !kotak) return;
    var selInv = m.querySelector('select[name="invoice_id"]');
    var selKanal = m.querySelector('select[name="kanal"]');
    var inpTgl = m.querySelector('input[name="tanggal"]');
    var opt = selInv ? selInv.options[selInv.selectedIndex] : null;
    if (!opt || !opt.value) { kotak.hidden = true; kotak.innerHTML = ''; return; }
    var bruto = parseFloat(opt.getAttribute('data-bruto') || '0');
    var dpp = parseFloat(opt.getAttribute('data-dpp') || '0');
    var ppn = parseFloat(opt.getAttribute('data-ppn') || '0');
    var pph = parseFloat(opt.getAttribute('data-pph') || '0');
    var neto = parseFloat(opt.getAttribute('data-dibayar') || '0');
    var kanal = selKanal ? selKanal.value : 'tunai';
    var iso = inpTgl ? inpTgl.value : '';
    var saldoAwal = iso ? saldoDari(kanal === 'bank' ? saldoBank : saldoTunai, iso) : 0;
    function baris(label, nilai, kelas) {
      return '<div class="baris-uang' + (kelas ? ' ' + kelas : '') + '"><span>' + label + '</span><strong>' + rpJs(nilai) + '</strong></div>';
    }
    kotak.innerHTML = baris('Tagihan (bruto)', bruto)
      + baris('DPP (di luar PPN)', dpp)
      + baris('PPN dipungut', ppn)
      + baris('PPh 22 (1,5% dari DPP)', pph)
      + baris('Neto dibayar ke penyedia', neto, 'neto')
      + baris('Saldo ' + (kanal === 'bank' ? 'bank' : 'tunai') + ' pada tanggal bayar', saldoAwal)
      + baris('Saldo ' + (kanal === 'bank' ? 'bank' : 'tunai') + ' sesudah bayar', saldoAwal - neto)
      + (bruto >= 5000000 ? '<p class="kecil-teks" style="margin:6px 0 0">Kuitansi ≥ 5 jt: materai 10.000.</p>' : '');
    kotak.hidden = false;
  }
  function isoDariInput(inp) {
    // Nilai input tanggal selalu ISO yyyy-mm-dd (tanggal.js).
    return inp && inp.value ? inp.value : '';
  }
  function rpJs(n) { return Math.round(n).toLocaleString('id-ID'); }
  function segarkanKurang() {
    var m = document.getElementById('modal-jurnal');
    var blok = document.getElementById('info-kurang-jurnal');
    if (!m || !blok) return;
    var selInv = m.querySelector('select[name="invoice_id"]');
    var selKanal = m.querySelector('select[name="kanal"]');
    var inpTgl = m.querySelector('input[name="tanggal"]');
    var centang = blok.querySelector('input[name="tarik_otomatis"]');
    var opt = selInv ? selInv.options[selInv.selectedIndex] : null;
    var dibayar = opt ? parseFloat(opt.getAttribute('data-dibayar') || '0') : 0;
    var iso = isoDariInput(inpTgl);
    var kurang = 0;
    if (selKanal && selKanal.value === 'tunai' && dibayar > 0 && iso) {
      kurang = dibayar - saldoPada(iso);
    }
    if (kurang > 0) {
      blok.hidden = false;
      var teks = blok.querySelector('[data-teks-kurang]');
      if (teks) teks.textContent = 'Saldo kas tunai pada tanggal bayar ' + rpJs(saldoPada(iso)) + ' — kurang ' + rpJs(kurang) + ' dari nilai bersih pembayaran ' + rpJs(dibayar) + '.';
    } else {
      blok.hidden = true;
      if (centang) centang.checked = false;
    }
  }
  document.addEventListener('change', function (e) {
    if (!e.target || !e.target.closest || !e.target.closest('#modal-jurnal')) return;
    if (e.target.name === 'kanal' || e.target.name === 'tanggal') { segarkanKurang(); segarkanPratinjau(); }
  });
  document.addEventListener('input', function (e) {
    if (!e.target || e.target.name !== 'tanggal' || !e.target.closest || !e.target.closest('#modal-jurnal')) return;
    segarkanKurang();
    segarkanPratinjau();
  });
  if (invoicePilih) window.bukaJurnalBaru();
})();
</script>
<div class="panel">
  <h2>Jurnal Pembayaran</h2>
  <?php
  $tot = 0;
  $barisJurnal = [];
  foreach ($baris as $r) {
      $tot += (float) $r['dibayar'];
      $selNilai = rp($r['nilai']) . ((float) $r['nilai'] >= 5000000 ? '<br><span class="kecil-teks">kuitansi ≥ 5 jt: materai 10.000</span>' : '');
      $selPph = rp($r['pph22']) . ((float) $r['pph22'] <= 0 && (float) $r['dpp'] > 0 ? '<br><span class="kecil-teks">bebas: DPP ≤ 2 jt</span>' : '');
      // Tombol Ubah hanya pada baris Bulan Terbuka (pola Buku Kas);
      // penjaga server di Invoice::jurnalUbah tetap menegakkan semuanya.
      // Hapus baris di luar Bulan Terbuka / peran selain bendahara-admin
      // tampil nonaktif berketerangan alasan (server tetap menolak) agar
      // tidak terasa rusak saat diklik.
      $tglEfektifJurnal = (string) (($r['tanggal'] ?? '') ?: ($r['tgl_inv'] ?? ''));
      $diBulanTerbuka = substr($tglEfektifJurnal, 0, 7) === ($buku_ym ?? '');
      $bolehHapusJurnal = in_array((string) ($pengguna['peran'] ?? ''), ['admin', 'bendahara'], true);
      $alasanHapus = ! $bolehHapusJurnal
          ? 'Hanya bendahara/admin yang bisa menghapus jurnal pembayaran'
          : (! $diBulanTerbuka
              ? 'Bulan ' . tgl($tglEfektifJurnal) . ' bukan Bulan Terbuka (' . ($buku_label ?? '') . ') — buka kembali buku lewat Buku Kas bila perlu koreksi'
              : '');
      $aksiJurnal = (substr((string) ($r['tanggal'] ?? ''), 0, 7) === ($buku_ym ?? '')
          ? '<button type="button" class="tombol kecil abu" onclick="bukaUbahJurnal(' . (int) $r['id'] . ')">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('pensil') . '</span> Ubah</button> ' : '')
          . tombol_hapus(
              base_url('invoice/jurnal-hapus/' . $r['id']),
              'Hapus baris jurnal ini? Invoice kembali Belum Bayar.',
              $alasanHapus !== '' ? ['nonaktif' => true, 'alasan' => $alasanHapus] : []
          );
      $barisJurnal[] = ['sel' => [
          (string) tgl($r['tanggal'] ?? null, '— (belum diisi)'),
          // Tooltip isi invoice (keputusan Wilda 1 Des 2026): rincian
          // barang SPK invoice itu, disiapkan server dari helper
          // bersama rincianBelanjaPerInvoice().
          ['teks' => fmtInvoice($r['nomor_urut'], $r['tgl_inv'] ?? null), 'title' => (string) ($r['isi_invoice'] ?? '')],
          fmtSpk($r['spk_nomor']),
          ['html' => $selNilai, 'angka' => true],
          ['teks' => rp($r['ppn']), 'angka' => true],
          ['teks' => rp($r['dpp']), 'angka' => true],
          ['html' => $selPph, 'angka' => true],
          ['teks' => rp($r['dibayar']), 'angka' => true],
          ['html' => '<span class="lencana ' . (($r['kanal'] ?? 'tunai') === 'bank' ? 'biru' : 'abu') . '">' . (($r['kanal'] ?? 'tunai') === 'bank' ? 'Bank' : 'Tunai') . '</span>'],
          (string) ($r['keterangan'] ?? ''),
          ['html' => $aksiJurnal],
      ]];
  }
  $barisJurnal[] = ['total' => [
      ['teks' => 'TOTAL NETO DIBAYAR', 'colspan' => 7, 'gaya' => 'text-align:right'],
      ['teks' => rp($tot), 'angka' => true],
      ['teks' => '', 'colspan' => 3],
  ], 'class' => 'total'];
  echo tabel_bantu([
      'cari' => 'Cari jurnal…',
      'paginasi' => 10,
      'kolom' => [
          ['judul' => 'Tanggal'],
          ['judul' => 'Invoice'],
          ['judul' => 'SPK'],
          ['judul' => 'Nilai Tagihan (bruto)', 'angka' => true],
          ['judul' => 'PPN Dipungut', 'angka' => true],
          ['judul' => 'DPP', 'angka' => true],
          ['judul' => 'PPh 22 (1,5% dari DPP)', 'angka' => true],
          ['judul' => 'Neto Dibayar', 'angka' => true],
          ['judul' => 'Kanal'],
          ['judul' => 'Keterangan'],
          ['judul' => ''],
      ],
      'baris' => $barisJurnal,
  ]);
  ?>
  <p class="kecil-teks">Menurut Juknis Revitalisasi SMP 2026: PPh 22 sebesar 1,5% dihitung dari DPP (nilai di luar PPN) dan tidak dipungut untuk pembelian sampai dengan 2.000.000; PPN 11% dipungut bendahara dari bagian harga yang kena PPN; nilai dibayar = nilai tagihan − PPN dipungut − PPh 22.</p>
</div>

<?= form_modal([
    'id' => 'modal-bayar-ubah',
    'judul' => 'Ubah Jurnal Pembayaran',
    'aksi' => base_url('invoice/jurnal-ubah'),
    'info_html' => '<div id="info-bayar-ubah" class="kecil-teks" style="margin-bottom:10px"></div>',
    'kolom' => [
        ['nama' => 'tanggal', 'label' => 'Tanggal Bayar', 'jenis' => 'tanggal', 'min' => $buku_min ?? '', 'max' => $buku_max ?? '', 'petunjuk' => 'Buku terbuka: ' . ($buku_label ?? '') . ' · tanggal yang diubah tidak boleh sebelum pencatatan terakhir'],
        ['nama' => 'kanal', 'label' => 'Kanal Pembayaran', 'jenis' => 'pilihan', 'opsi' => ['tunai' => 'Tunai (Buku Kas Tunai)', 'bank' => 'Bank / Non-Tunai (Buku Bank)'], 'petunjuk' => 'Baris pungut pajak mengikuti kanal yang sama'],
        ['nama' => 'keterangan', 'label' => 'Keterangan', 'jenis' => 'teks'],
    ],
    'catatan' => 'Jumlah pembayaran mengikuti nilai invoice dan tidak diubah di sini; PPN/PPh 22 serta baris pungutnya terhitung otomatis.',
    'tombol' => ['hapus' => false, 'simpan_teks' => 'Simpan', 'simpan_teks_ubah' => 'Simpan'],
]) ?>

<?php
// Peta data baris untuk form Ubah (dioper ke bukaFormModal menurut nama field).
$dataUbahJurnal = [];
foreach ($baris as $r) {
    $dataUbahJurnal[(int) $r['id']] = [
        'id' => (int) $r['id'], 'tanggal' => (string) ($r['tanggal'] ?? ''),
        'kanal' => (string) ($r['kanal'] ?? 'tunai'), 'keterangan' => (string) ($r['keterangan'] ?? ''),
        'lantai' => (string) ($r['lantai'] ?? ''),
        'info' => 'Invoice ' . fmtInvoice($r['nomor_urut'], $r['tgl_inv'] ?? null) . ' (SPK ' . fmtSpk($r['spk_nomor']) . ') — ' . rp($r['nilai']),
    ];
}
?>
<script>
// Jembatan form Ubah Jurnal Pembayaran: tombol Ubah membuka modal
// dengan data baris itu; perilaku modal (isi, kirim AJAX ke
// invoice/jurnal-ubah, validasi) sepenuhnya milik form-modal.js dan
// penjaga server — termasuk validasi saldo kanal sesudah ubah.
const dataUbahJurnal = <?= json_encode($dataUbahJurnal, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
function bukaUbahJurnal(id) {
  var d = dataUbahJurnal[id];
  if (!d) return;
  var info = document.getElementById('info-bayar-ubah');
  if (info) info.textContent = d.info || '';
  window.bukaFormModal('modal-bayar-ubah', d);
  var m = document.getElementById('modal-bayar-ubah');
  // Lantai tanggal per baris: pemilih tanggal tidak menawarkan
  // tanggal sebelum pencatatan terakhir selain baris ini sendiri
  // (server tetap menegakkan penjaganya saat simpan).
  if (m && d.lantai) {
    var inpTgl = m.querySelector('input[name="tanggal"]');
    if (inpTgl) {
      // Lantai tanggal dibaca kalender tanggal.js dari min ini.
      inpTgl.min = d.lantai;
    }
  }
  if (m && window.perbaruiSelectCari) {
    m.querySelectorAll('select[data-select-cari]').forEach(function (sel) { window.perbaruiSelectCari(sel); });
  }
}
</script>
