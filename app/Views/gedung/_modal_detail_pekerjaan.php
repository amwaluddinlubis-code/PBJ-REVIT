<?php
/* Modal Detail Kebutuhan Bahan & Tenaga Kerja satu pekerjaan BOQ
   (tombol mata per baris, keputusan AMWAL 22 Des 2026): dipakai
   bersama tab BOQ Semua Gedung dan BOQ gedung asal. Isi dimuat AJAX
   sebagai fragmen HTML (_detail_kebutuhan_pekerjaan.php) dari pola
   URL $url_detail_pekerjaan ('__ID__' diganti id pekerjaan) yang
   disiapkan controller — pola Semua Gedung menegakkan gedung
   didanai, pola gedung asal cukup sekolah aktif. Hanya-baca; tutup
   lewat Tutup/Escape (klik latar tidak menutup, data-form-modal). */
?>
<div id="modal-detail-pekerjaan" class="mk-lapik" hidden data-form-modal
     data-url-pola="<?= esc($url_detail_pekerjaan ?? '', 'attr') ?>">
  <div class="mk-kartu fm-kartu" role="dialog" aria-modal="true" aria-labelledby="modal-detail-pekerjaan-judul" style="max-width:860px;width:94vw;text-align:left">
    <div class="fm-kepala">
      <h3 id="modal-detail-pekerjaan-judul">Detail Kebutuhan Bahan dan Tenaga Kerja</h3>
    </div>
    <div class="fm-isi" id="isi-detail-pekerjaan">
      <p class="kecil-teks" style="margin:0">Memuat detail…</p>
    </div>
    <div class="fm-kaki"><button type="button" class="tombol abu" data-fm-tutup><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('silang') ?></span> Tutup</button></div>
  </div>
</div>
<script>
// Buka modal detail kebutuhan pekerjaan: muat fragmen dari server
// (isolasi sekolah/gedung didanai ditegakkan di endpoint), tampilkan
// keadaan memuat/galat apa adanya, fokus ke tombol Tutup.
window.bukaDetailPekerjaan = function (id, pemicu) {
  var modal = document.getElementById('modal-detail-pekerjaan');
  var isi = document.getElementById('isi-detail-pekerjaan');
  if (!modal || !isi) return;
  var pola = modal.getAttribute('data-url-pola') || '';
  isi.innerHTML = '<p class="kecil-teks" style="margin:0">Memuat detail…</p>';
  modal.hidden = false;
  var tutup = modal.querySelector('[data-fm-tutup]');
  if (tutup) tutup.focus();
  fetch(pola.replace('__ID__', String(id)), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(function (r) { return r.text(); })
    .then(function (html) { isi.innerHTML = html; })
    .catch(function () {
      isi.innerHTML = '<p class="kecil-teks" style="margin:0">Detail gagal dimuat. Periksa koneksi lalu coba lagi.</p>';
    });
};
</script>
