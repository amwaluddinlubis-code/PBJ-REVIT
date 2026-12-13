<?php /* Partial invoice/index: modal form Invoice (baru & ubah) memakai
   helper form_modal — simpan AJAX ke invoice/simpan (id tersembunyi
   membedakan baru/ubah; invoice/perbarui/{id} tetap ada untuk halaman
   form mandiri invoice/form.php sebagai cadangan). Hapus lewat
   aksi_hapus form_modal (konfirmasi standar). Data baris dioper
   sebagai JSON di halaman (#data-invoice). */ ?>
<?php
$opsiSpk = ['' => '— pilih SPK —'];
foreach ($spk['list'] ?? [] as $s) {
    $w = $spk['warisan'][(int) $s['id']] ?? [];
    $opsiSpk[(int) $s['id']] = [
        'label' => 'SPK ' . fmtSpk($s['nomor']) . ' — ' . ($s['paket'] ?? '') . ' (sisa belum ter-invoice ' . rp((float) ($w['sisa'] ?? 0)) . ')'
            . (! empty($w['alasan']) ? ' — tidak bisa: ' . $w['alasan'] : ''),
        'data' => [
            'total' => (int) $s['total'],
            'sisa' => (int) ($w['sisa'] ?? 0),
            'bast-tanggal' => (string) ($w['bast']['tanggal'] ?? ''),
            'status' => (string) ($s['status'] ?? 'Aktif'),
            'alasan' => (string) ($w['alasan'] ?? ''),
        ],
    ];
}
?>
<?= form_modal([
    'id' => 'modal-invoice',
    'judul' => 'Invoice Baru',
    'judul_ubah' => 'Ubah Invoice',
    'aksi' => base_url('invoice/simpan'),
    'aksi_hapus' => base_url('invoice/hapus/__ID__'),
    'konfirmasi_hapus' => 'Hapus invoice ini?',
    'lebar' => 720,
    'kolom' => [
        ['nama' => 'spk_id', 'label' => 'SPK', 'jenis' => 'pilihan', 'wajib' => true, 'penuh' => true, 'opsi' => $opsiSpk, 'petunjuk' => 'Hanya SPK layak yang bisa dipilih; alasan SPK lain tampil di daftar bawah. BAP & BAST diwarisi otomatis dari SPK.'],
        ['nama' => 'nomor_chip', 'label' => 'Nomor Invoice', 'jenis' => 'chip',
         'nilai' => 'Invoice berikutnya: ' . sprintf('%04d', (int) ($nomor_baru ?? 1)) . ' · otomatis dari server'],
        ['nama' => 'tanggal', 'label' => 'Tanggal Invoice', 'jenis' => 'tanggal', 'min' => $buku_min ?? '', 'max' => $buku_max ?? '', 'petunjuk' => 'Bawaan sah sesudah SPK dipilih (tidak sebelum BAST) · Buku terbuka: ' . ($buku_label ?? '')],
        ['nama' => 'no_toko', 'label' => 'No. Invoice Toko', 'jenis' => 'teks'],
        ['nama' => 'nilai', 'label' => 'Nilai Tagihan (bruto)', 'jenis' => 'uang', 'petunjuk' => 'Bruto sebelum potong PPN/PPh · otomatis = sisa nilai BAST, boleh diubah'],
        ['nama' => 'status_chip', 'label' => 'Status', 'jenis' => 'chip', 'nilai' => 'Belum Bayar — berubah sesudah pembayaran di Jurnal'],
        ['nama' => 'nomor_urut', 'label' => 'Nomor Urut (koreksi dokumen fisik, mode Ubah)', 'jenis' => 'angka', 'lipat' => 'Lanjutan — koreksi nomor urut'],
    ],
    'catatan_html' => '<div id="info-warisan-invoice" class="kecil-teks" style="margin-top:10px">Pilih SPK untuk melihat tanggal SPK, BAP, dan BAST yang diwarisi.</div>'
        . '<details class="fm-lipat" style="margin-top:10px"><summary id="judul-tidak-layak">Tidak bisa di-invoice</summary><ul id="daftar-tidak-layak" class="kecil-teks" style="margin:8px 0 0;padding-left:18px"></ul></details>',
    'tombol' => ['simpan_teks' => 'Simpan', 'hapus_teks' => 'Hapus', 'kedua_teks' => 'Simpan & Catat Bayar', 'kedua_nama' => 'lanjut', 'kedua_nilai' => 'bayar'],
]) ?>
<script type="application/json" id="data-invoice"><?= json_encode(array_column($inv ?? [], null, 'id'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script type="application/json" id="data-warisan-spk"><?= json_encode($spk['warisan'] ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script>
// Jembatan modal Invoice: mengoper data baris ke bukaFormModal,
// menyinkronkan widget select-cari, dan menampilkan warisan SPK
// (tanggal SPK + BAP/BAST terakhir beserta tanggalnya) — BAP/BAST
// tidak lagi dipilih pengguna; server mewarisinya dari SPK.
(function () {
  var dataInv = {};
  try { dataInv = JSON.parse(document.getElementById('data-invoice').textContent || '{}'); } catch (e) {}
  var warisan = {};
  try { warisan = JSON.parse(document.getElementById('data-warisan-spk').textContent || '{}'); } catch (e) {}
  function tglIndo(iso) {
    if (!iso) return '—';
    var p = String(iso).split('-');
    return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : iso;
  }
  var sedangUbah = null;
  function rpIndo(n) { return Number(n || 0).toLocaleString('id-ID'); }
  function sisaEfektif(spkId) {
    var w = warisan[spkId];
    if (!w) return 0;
    var sisa = Number(w.sisa || 0);
    if (sedangUbah && String(sedangUbah.spk_id) === String(spkId)) sisa += Number(sedangUbah.nilai || 0);
    return sisa;
  }
  function isoDariInput(inp) {
    // Nilai input asli selalu ISO yyyy-mm-dd (tanggal.js; tampilan
    // dd/mm/yyyy adalah pendamping tanpa name) — pola yang sama
    // dengan isoDariInput Jurnal Pembayaran. Nilai tampilan
    // dd/mm/yyyy atau dd-mm-yyyy tetap dikonversi dulu agar
    // perbandingan dengan data-bast-tanggal (ISO) tidak meleset.
    var v = inp && inp.value ? String(inp.value).trim() : '';
    var m = /^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$/.exec(v);
    if (m) return m[3] + '-' + ('0' + m[2]).slice(-2) + '-' + ('0' + m[1]).slice(-2);
    return v;
  }
  function saringSpk() {
    var m = document.getElementById('modal-invoice');
    if (!m) return;
    var sel = m.querySelector('select[name="spk_id"]');
    if (!sel) return;
    var daftar = document.getElementById('daftar-tidak-layak');
    var judul = document.getElementById('judul-tidak-layak');
    var tidakLayak = [];
    Array.prototype.forEach.call(sel.options, function (opt) {
      if (!opt.value) return;
      var alasan = opt.getAttribute('data-alasan') || '';
      // SPK invoice yang sedang diubah tetap bisa dipilih walau kini
      // tercatat tidak layak untuk invoice baru.
      var layak = !alasan || (sedangUbah && String(sedangUbah.spk_id) === String(opt.value));
      opt.disabled = !layak;
      if (!layak) tidakLayak.push(opt.textContent.replace(/ — tidak bisa:.*$/, '') + ' — ' + alasan);
    });
    if (daftar) {
      daftar.innerHTML = '';
      tidakLayak.forEach(function (t) {
        var li = document.createElement('li');
        li.textContent = t;
        daftar.appendChild(li);
      });
      if (!tidakLayak.length) daftar.innerHTML = '<li>Semua SPK layak di-invoice.</li>';
    }
    if (judul) judul.textContent = 'Tidak bisa di-invoice (' + tidakLayak.length + ')';
    if (window.perbaruiSelectCari) window.perbaruiSelectCari(sel);
  }
  function tampilWarisan(isiNilai) {
    var m = document.getElementById('modal-invoice');
    var kotak = document.getElementById('info-warisan-invoice');
    if (!m || !kotak) return;
    var sel = m.querySelector('select[name="spk_id"]');
    var w = sel ? warisan[sel.value] : null;
    if (!w) {
      kotak.textContent = 'Pilih SPK untuk melihat tanggal SPK, BAP, dan BAST yang diwarisi.';
      return;
    }
    var bap = w.bap ? 'BAP urut ' + w.bap.nomor_urut + ' tgl ' + tglIndo(w.bap.tanggal) + ' (' + rpIndo(w.nilai_bap) + ')' : 'BAP belum ada';
    var bast = w.bast ? 'BAST urut ' + w.bast.nomor_urut + ' tgl ' + tglIndo(w.bast.tanggal) + ' (' + rpIndo(w.nilai_bast) + ')' : 'BAST belum ada';
    kotak.textContent = 'Diwarisi dari SPK: tgl SPK ' + tglIndo(w.tanggal) + ' · ' + bap + ' · ' + bast + ' · sisa belum ter-invoice (bruto) ' + rpIndo(sisaEfektif(sel.value)) + (w.tanggal_asal ? ' · tanggal bawaan ' + w.tanggal_asal : '') + '.';
    if (isiNilai && w.tanggal_sah) {
      var tglInp = m.querySelector('input[name="tanggal"]');
      if (tglInp) {
        tglInp.value = w.tanggal_sah;
        tglInp.dispatchEvent(new Event('input', { bubbles: true }));
        tglInp.dispatchEvent(new Event('change', { bubbles: true }));
      }
    }
    if (isiNilai) {
      var nilai = m.querySelector('input[name="nilai"]');
      if (nilai) {
        nilai.value = sisaEfektif(sel.value);
        nilai.dispatchEvent(new Event('input', { bubbles: true }));
      }
    }
  }
  function sinkronSelect() {
    var m = document.getElementById('modal-invoice');
    if (m && window.perbaruiSelectCari) {
      m.querySelectorAll('select[data-select-cari]').forEach(function (sel) { window.perbaruiSelectCari(sel); });
    }
    saringSpk();
    tampilWarisan(false);
  }
  document.addEventListener('change', function (e) {
    if (!e.target || !e.target.closest || !e.target.closest('#modal-invoice')) return;
    if (e.target.name === 'spk_id') tampilWarisan(true);
    if (e.target.name === 'tanggal') saringSpk();
  });
  window.bukaInvoiceBaru = function () {
    sedangUbah = null;
    window.bukaFormModal('modal-invoice', { nomor_urut: <?= (int) ($nomor_baru ?? 1) ?>, nomor_chip: 'Invoice berikutnya: <?= sprintf('%04d', (int) ($nomor_baru ?? 1)) ?> · otomatis dari server', status_chip: 'Belum Bayar — berubah sesudah pembayaran di Jurnal', tanggal: <?= json_encode($tgl_bayar_default ?? date('Y-m-d')) ?> });
    sinkronSelect();
  };
  window.bukaInvoiceUbah = function (id) {
    var i = dataInv[id];
    if (!i) return;
    sedangUbah = i;
    window.bukaFormModal('modal-invoice', {
      id: i.id,
      nomor_urut: i.nomor_urut,
      no_toko: i.no_toko || '',
      tanggal: i.tanggal || '',
      spk_id: i.spk_id || '',
      nilai: i.nilai == null ? '' : i.nilai,
      nomor_chip: 'Invoice ' + String(i.nomor_urut).padStart(4, '0') + ' · koreksi nomor di lipatan Lanjutan',
      status_chip: (i.status || 'Belum Bayar') + ' — berubah sesudah pembayaran di Jurnal'
    });
    sinkronSelect();
  };
})();
</script>
