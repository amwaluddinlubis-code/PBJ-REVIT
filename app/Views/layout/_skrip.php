<?php
/**
 * Partial layout: tag aset JS bersama (dengan cache-busting filemtime)
 * dan skrip perilaku layout (toggle sidebar, menu induk, dropdown user,
 * tema, zoom huruf; pemilih tanggal dd/mm/yyyy di assets/tanggal.js).
 */
?>
<script defer src="<?= base_url('assets/alpine.min.js') ?>?v=<?= file_exists(FCPATH . 'assets/alpine.min.js') ? filemtime(FCPATH . 'assets/alpine.min.js') : 0 ?>"></script>
<script src="<?= base_url('assets/paginasi.js') ?>?v=<?= file_exists(FCPATH . 'assets/paginasi.js') ? filemtime(FCPATH . 'assets/paginasi.js') : 0 ?>"></script>
<script src="<?= base_url('assets/form-modal.js') ?>?v=<?= file_exists(FCPATH . 'assets/form-modal.js') ? filemtime(FCPATH . 'assets/form-modal.js') : 0 ?>"></script>
<script src="<?= base_url('assets/bulk.js') ?>?v=<?= file_exists(FCPATH . 'assets/bulk.js') ? filemtime(FCPATH . 'assets/bulk.js') : 0 ?>"></script>
<script src="<?= base_url('assets/uang.js') ?>?v=<?= file_exists(FCPATH . 'assets/uang.js') ? filemtime(FCPATH . 'assets/uang.js') : 0 ?>"></script>
<script src="<?= base_url('assets/select-cari.js') ?>?v=<?= file_exists(FCPATH . 'assets/select-cari.js') ? filemtime(FCPATH . 'assets/select-cari.js') : 0 ?>"></script>
<script src="<?= base_url('assets/tanggal.js') ?>?v=<?= file_exists(FCPATH . 'assets/tanggal.js') ? filemtime(FCPATH . 'assets/tanggal.js') : 0 ?>"></script>
<script>
// Toggle menu samping gaya TailAdmin — pilihan tersimpan di peramban.
// Desktop: tombol sembunyikan/tunjukkan sidebar (sebagaimana awalnya).
// Mobile: tombol membuka drawer dari kiri; tap lapik atau Escape menutupnya.
(function () {
  const kerangka = document.querySelector('.kerangka');
  const tombol = document.getElementById('tombol-samping');
  const lapik = document.getElementById('lapik-samping');
  if (!kerangka || !tombol) return;
  const mobile = () => window.matchMedia('(max-width: 760px)').matches;
  const aria = () => {
    const buka = mobile() ? kerangka.classList.contains('samping-buka')
      : !kerangka.classList.contains('samping-tutup');
    tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
  };
  if (localStorage.getItem('ap-samping') === 'tutup') kerangka.classList.add('samping-tutup');
  if (mobile() && localStorage.getItem('ap-samping') === 'buka') kerangka.classList.add('samping-buka');
  if (lapik) lapik.addEventListener('click', function () {
    kerangka.classList.toggle('samping-buka');
    if (!kerangka.classList.contains('samping-buka')) tombol.focus();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') kerangka.classList.remove('samping-buka');
  });
  tombol.addEventListener('click', function () {
    if (mobile()) {
      const buka = kerangka.classList.toggle('samping-buka');
      localStorage.setItem('ap-samping', buka ? 'buka' : 'tutup');
      if (buka) {
        const awal = kerangka.querySelector('.samping a, .samping .parent');
        setTimeout(function () { if (awal) awal.focus(); }, 0);
      }
    } else {
      const tutup = kerangka.classList.toggle('samping-tutup');
      localStorage.setItem('ap-samping', tutup ? 'tutup' : 'buka');
    }
    aria();
  });
  // Saat terlipat jadi rel ikon, klik ikon grup membuka sidebar lagi.
  kerangka.querySelectorAll('.samping .parent').forEach(function (t) {
    t.addEventListener('click', function () {
      if (!mobile() && kerangka.classList.contains('samping-tutup')) {
        kerangka.classList.remove('samping-tutup');
        localStorage.setItem('ap-samping', 'buka');
        aria();
      }
    });
  });
  aria();
})();
// Menu parent > child pada sidebar + dropdown user + tema gelap + ukuran huruf.
(function () {
  document.querySelectorAll('.induk').forEach(function (induk) {
    const kunci = 'ap-induk-' + induk.dataset.induk;
    const simpan = localStorage.getItem(kunci);
    if (simpan === 'buka') induk.classList.add('buka');
    if (simpan === 'tutup') induk.classList.remove('buka');
    induk.querySelector('.parent').addEventListener('click', function () {
      const buka = induk.classList.toggle('buka');
      localStorage.setItem(kunci, buka ? 'buka' : 'tutup');
    });
  });
  const menuUser = document.querySelector('.user-menu');
  const tombolUser = document.getElementById('tombol-user');
  if (menuUser && tombolUser) {
    const aturAria = () => tombolUser.setAttribute('aria-expanded', menuUser.classList.contains('buka') ? 'true' : 'false');
    tombolUser.addEventListener('click', function (e) {
      e.stopPropagation();
      menuUser.classList.toggle('buka');
      aturAria();
    });
    document.addEventListener('click', function (e) {
      if (!menuUser.contains(e.target)) { menuUser.classList.remove('buka'); aturAria(); }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { menuUser.classList.remove('buka'); aturAria(); }
    });
    aturAria();
  }
  const tombolTema = document.getElementById('tombol-tema');
  if (tombolTema) {
    tombolTema.addEventListener('click', function () {
      const gelap = document.documentElement.classList.toggle('gelap');
      localStorage.setItem('ap-tema', gelap ? 'gelap' : 'terang');
    });
  }
  const langkah = [0.8, 0.9, 1, 1.1, 1.2, 1.3];
  let zoom = parseFloat(localStorage.getItem('ap-zoom') || '1');
  if (!langkah.includes(zoom)) zoom = 1;
  const label = document.getElementById('font-label');
  const terapkan = function () {
    document.documentElement.style.zoom = zoom === 1 ? '' : zoom;
    document.documentElement.style.setProperty('--ap-zoom-balik', String(1 / zoom));
    localStorage.setItem('ap-zoom', String(zoom));
    if (label) label.textContent = Math.round(zoom * 100) + '%';
  };
  const btnIn = document.getElementById('font-in');
  const btnOut = document.getElementById('font-out');
  if (btnIn) btnIn.addEventListener('click', function () {
    const i = langkah.indexOf(zoom);
    if (i < langkah.length - 1) { zoom = langkah[i + 1]; terapkan(); }
  });
  if (btnOut) btnOut.addEventListener('click', function () {
    const i = langkah.indexOf(zoom);
    if (i > 0) { zoom = langkah[i - 1]; terapkan(); }
  });
  terapkan();

})();
// Peringatan perubahan belum disimpan + peringatan sesi akan berakhir.
// Form POST yang diubah (isian teks/area/pilihan) ditandai kotor; berpindah
// halaman sebelum menyimpan memicu peringatan bawaan peramban. Tanda kotor
// dibersihkan saat form dikirim (kirim AJAX modal pun memicu event submit).
// Form GET, form cari topbar, dan form ber-atribut data-tanpa-peringatan
// tidak dilacak; centang/radio tidak menandai kotor agar form massal tidak
// memicu peringatan palsu. Paket 1 Keuangan: tanda kotor HANYA dari
// ketikan/pilihan user — event sintetis pengisian otomatis JS (modal
// dibuka terisi lalu dibatalkan) tidak menandai; widget pilihan user
// yang mengirim event sintetis (select-cari, kalender tanggal) memanggil
// window.tandaiKotorDariPengguna(el) secara eksplisit.
(function () {
  const kotor = new Set();
  const layak = function (form) {
    return !!form && !!form.method && form.method.toLowerCase() === 'post'
      && !form.classList.contains('cari')
      && !form.hasAttribute('data-tanpa-peringatan');
  };
  const tandaiEl = function (el) {
    if (!el || !el.form || !layak(el.form)) return;
    const jenis = (el.type || '').toLowerCase();
    if (el.tagName === 'INPUT' && ['checkbox', 'radio', 'hidden', 'submit', 'button', 'file'].includes(jenis)) return;
    kotor.add(el.form);
  };
  window.tandaiKotorDariPengguna = tandaiEl;
  const tandai = function (e) {
    if (!e.isTrusted) return;
    tandaiEl(e.target);
  };
  document.addEventListener('input', tandai);
  document.addEventListener('change', tandai);
  document.addEventListener('submit', function (e) { kotor.delete(e.target); }, true);
  window.addEventListener('beforeunload', function (e) {
    if (kotor.size > 0) { e.preventDefault(); e.returnValue = ''; }
  });

  // Sesi berlaku 120 menit (Config/Session). Sepuluh menit sebelum habis
  // (dihitung sejak halaman dimuat — navigasi apa pun menyegarkan sesi)
  // tampilkan dialog perpanjang sesi memakai gaya modal konfirmasi bersama.
  const urlSentuh = <?= json_encode(base_url('sesi/sentuh')) ?>;
  const urlKeluar = <?= json_encode(base_url('logout')) ?>;
  let pewaktu = null;
  const jadwalkan = function () {
    clearTimeout(pewaktu);
    pewaktu = setTimeout(tampilkanPeringatan, 110 * 60 * 1000);
  };
  const tampilkanPeringatan = function () {
    if (document.getElementById('modal-sesi')) return;
    const lapik = document.createElement('div');
    lapik.id = 'modal-sesi';
    lapik.className = 'mk-lapik';
    lapik.innerHTML = '<div class="mk-kartu" role="alertdialog" aria-modal="true" aria-labelledby="sesi-judul" aria-describedby="sesi-pesan">'
      + '<h3 id="sesi-judul">Sesi Hampir Berakhir</h3>'
      + '<p id="sesi-pesan">Sesi Anda akan berakhir dalam ±10 menit. Perpanjang sesi agar isian yang belum disimpan tidak hilang.</p>'
      + '<div class="mk-aksi"><a class="mk-tombol batal" href="' + urlKeluar + '"><span class="ikon-tombol" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/></svg></span> Keluar</a>'
      + '<button type="button" class="mk-tombol" id="sesi-perpanjang"><span class="ikon-tombol" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M21 12a9 9 0 1 1-2.6-6.4"/><path d="M21 3v6h-6"/></svg></span> Perpanjang Sesi</button></div></div>';
    document.body.appendChild(lapik);
    // Klik latar tidak menutup modal sesi (13 Des 2026); Escape
    // menutup peringatan dan menjadwalkan ulang pengingatnya.
    const escSesi = function (e) {
      if (e.key !== 'Escape') return;
      document.removeEventListener('keydown', escSesi);
      lapik.remove();
      jadwalkan();
    };
    document.addEventListener('keydown', escSesi);
    const tombol = lapik.querySelector('#sesi-perpanjang');
    tombol.focus();
    tombol.addEventListener('click', function () {
      tombol.disabled = true;
      fetch(urlSentuh, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (res) { if (!res.ok) throw new Error('gagal'); return res.json(); })
        .then(function () { lapik.remove(); jadwalkan(); })
        .catch(function () { tombol.disabled = false; });
    });
  };
  jadwalkan();
})();
</script>
