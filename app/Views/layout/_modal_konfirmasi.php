<?php
/**
 * Partial layout: modal konfirmasi bersama (markup + skrip toast modal konfirmasi bersama (markup + skrip toast &
 * modal) + skrip panel berlipat. Semua form ber-atribut data-konfirmasi
 * dicegat skrip modal ini.
 */
?>
<div id="modal-konfirmasi" class="mk-lapik" hidden>
  <div class="mk-kartu" role="alertdialog" aria-modal="true" aria-labelledby="mk-judul" aria-describedby="mk-pesan">
    <div class="mk-ikon" id="mk-ikon">
      <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
    </div>
    <h3 id="mk-judul">Konfirmasi Hapus</h3>
    <p id="mk-pesan"></p>
    <div class="mk-aksi">
      <button type="button" id="mk-batal" class="mk-tombol batal"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('silang') ?></span> Batal</button>
      <button type="button" id="mk-ya" class="mk-tombol bahaya"><span class="ikon-tombol" aria-hidden="true" id="mk-ya-ikon"><?= ikonSvg('hapus') ?></span> <span id="mk-ya-teks">Ya, Hapus</span></button>
    </div>
  </div>
</div>
<script>
// Notifikasi toast + modal konfirmasi gaya TailAdmin.
// Semua form ber-atribut data-konfirmasi dicegat: tampilkan modal dulu,
// form hanya terkirim setelah pengguna menekan tombol setuju.
(function () {
  // ---------- Toast ----------
  const wadah = document.getElementById('wadah-toast');
  function pasangToast(el) {
    const tutup = function () {
      el.classList.add('toast-keluar');
      setTimeout(() => el.remove(), 260);
    };
    const btn = el.querySelector('.toast-tutup');
    if (btn) btn.addEventListener('click', tutup);
    const teksToast = el.querySelector('.toast-isi p');
    if (!teksToast || teksToast.textContent.trim().length <= 160) setTimeout(tutup, 5200);
    requestAnimationFrame(() => el.classList.add('toast-masuk'));
  }
  if (wadah) wadah.querySelectorAll('.toast').forEach(pasangToast);
  window.tampilToast = function (pesan, jenis) {
    if (!wadah) return;
    const el = document.createElement('div');
    el.className = 'toast ' + (jenis === 'galat' ? 'galat' : 'sukses');
    el.setAttribute('role', 'status');
    el.innerHTML = '<span class="toast-ikon">' + (jenis === 'galat' ? '!' : '✓') + '</span>' +
      '<div class="toast-isi"><strong>' + (jenis === 'galat' ? 'Gagal' : 'Berhasil') + '</strong><p></p></div>' +
      '<button type="button" class="toast-tutup" aria-label="Tutup notifikasi">×</button>';
    el.querySelector('p').textContent = pesan;
    wadah.appendChild(el);
    pasangToast(el);
  };

  // ---------- Modal konfirmasi ----------
  const lapik = document.getElementById('modal-konfirmasi');
  if (!lapik) return;
  const kartu = lapik.querySelector('.mk-kartu');
  const judulEl = document.getElementById('mk-judul');
  const pesanEl = document.getElementById('mk-pesan');
  const ikonEl = document.getElementById('mk-ikon');
  const ikonBawaan = ikonEl.innerHTML;
  const ikonImpor = '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 8l5-5 5 5"/><path d="M12 3v12"/></svg>';
  const btnYa = document.getElementById('mk-ya');
  const btnBatal = document.getElementById('mk-batal');
  let formAntrian = null;

  function tutupModal() {
    lapik.hidden = true;
    formAntrian = null;
    kartu.classList.remove('lebar');
  }
  function bukaModal(form) {
    formAntrian = form;
    const aksi = form.getAttribute('action') || '';
    const bahaya = aksi.includes('hapus') || aksi.includes('batalkan');
    judulEl.textContent = form.dataset.konfirmasiJudul || (bahaya ? 'Konfirmasi Hapus' : 'Konfirmasi');
    if (form.dataset.konfirmasiHtml) {
      pesanEl.innerHTML = form.dataset.konfirmasiHtml;
      kartu.classList.add('lebar');
      ikonEl.innerHTML = ikonImpor;
    } else {
      pesanEl.textContent = form.dataset.konfirmasi || 'Lanjutkan operasi ini?';
      kartu.classList.remove('lebar');
      ikonEl.innerHTML = ikonBawaan;
    }
    // Label + ikon konfirmasi final: bahaya = hapus merah solid,
    // selain itu centang primer (peta warna aksi, 13 Des 2026).
    document.getElementById('mk-ya-teks').textContent = form.dataset.konfirmasiTombol || (bahaya ? 'Ya, Hapus' : 'Ya, Lanjutkan');
    document.getElementById('mk-ya-ikon').innerHTML = bahaya
      ? '<svg viewBox="0 0 24 24"><path d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>'
      : '<svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg>';
    btnYa.className = 'mk-tombol ' + (bahaya ? 'bahaya' : 'utama');
    ikonEl.className = 'mk-ikon ' + (bahaya ? 'bahaya' : 'utama');
    lapik.hidden = false;
    btnBatal.focus();
  }
  btnBatal.addEventListener('click', tutupModal);
  // Klik latar/backdrop TIDAK menutup modal konfirmasi (keputusan
  // AMWAL 13 Des 2026); tutup hanya tombol Batal/Ya dan Escape.
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !lapik.hidden) tutupModal();
  });
  btnYa.addEventListener('click', function () {
    const form = formAntrian;
    tutupModal();
    if (form) {
      form.dataset.terkonfirmasi = '1';
      form.submit();
    }
  });
  const perluKonfirmasi = function (form) {
    return !!form && !!form.dataset
      && (form.dataset.konfirmasi || form.dataset.konfirmasiHtml)
      && !form.dataset.terkonfirmasi;
  };
  // Tangkap klik tombol kirim pada fase capture: modal konfirmasi
  // harus muncul walau penangan submit lain (validasi tanggal/uang,
  // form modal) ikut mencegat event submit. Form yang belum sah
  // (isian wajib kosong) tidak ditahan di sini — validasi bawaan
  // peramban tetap yang berbicara lebih dulu.
  document.addEventListener('click', function (e) {
    const tombol = e.target && e.target.closest
      ? e.target.closest('button[type="submit"], input[type="submit"]') : null;
    if (!tombol || tombol.disabled) return;
    const form = tombol.form || tombol.closest('form');
    if (!perluKonfirmasi(form)) return;
    if (form.checkValidity && !form.checkValidity()) return;
    e.preventDefault();
    e.stopPropagation();
    bukaModal(form);
  }, true);
  document.addEventListener('submit', function (e) {
    const form = e.target;
    if (perluKonfirmasi(form)) {
      e.preventDefault();
      bukaModal(form);
    }
  }, true);
})();
</script>
<script>
// Panel berlipat (details.panel-lipat): ingat keadaan buka/tutup per panel.
document.querySelectorAll('details.panel-lipat[data-lipat-id]').forEach(function (d) {
  const kunci = 'ap-lipat-' + d.getAttribute('data-lipat-id');
  try {
    const simpan = localStorage.getItem(kunci);
    if (simpan !== null) d.open = simpan === '1';
  } catch (e) {}
  d.addEventListener('toggle', function () {
    try { localStorage.setItem(kunci, d.open ? '1' : '0'); } catch (e) {}
  });
});
</script>
