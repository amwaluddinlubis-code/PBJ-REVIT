// Pemilih tanggal dd/mm/yyyy buatan sendiri (keputusan Wilda 13 Des
// 2026) — tanpa dependensi eksternal/CDN agar tetap jalan offline di
// sekolah. Menggantikan mekanisme lama skrip layout yang mengubah
// input type=date menjadi teks dd-mm-yyyy + pemilih bawaan peramban
// tersembunyi (pola tampilnya mengikuti locale peramban, bisa kembali
// mm/dd/yyyy, dan nilai input yang dibaca JS lain bukan ISO).
//
// Kontrak komponen ini:
// - Input asli type=date TETAP di DOM dengan name/id/value/min/max/
//   required yang sama; nilainya SELALU ISO yyyy-mm-dd, jadi server
//   dan JS lama yang membaca/menulis inp.value tidak berubah.
// - Tampilan dd/mm/yyyy adalah input teks pendamping TANPA name di
//   posisi visual input asli, plus tombol kalender; popup kalender
//   berbahasa Indonesia dirender sebagai lapisan fixed di <body>
//   (portal, pola select-cari) agar tidak terpotong wadah/modal.
// - Sinkronisasi dua arah: memilih/mengetik tanggal sah mengeset
//   input asli lalu dispatch input+change (bubbles); JS lama yang
//   mengeset inp.value (dengan atau tanpa dispatch), form.reset(),
//   dan pemulihan bfcache (pageshow) membuat tampilan ikut berubah.
// - Tanpa JS, input type=date asli tetap berfungsi seperti semula.
//
// Fungsi murni (parse/format/masker/kisi bulan) diekspor bersyarat
// untuk tes node: const T = require('./tanggal.js').
(function () {
  'use strict';

  var NAMA_BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  var NAMA_HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
  var HARI_SINGKAT = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

  function pad2(n) { return (n < 10 ? '0' : '') + n; }

  // Tanggal kalender sungguhan? (31/02 tidak sah, 29/02 hanya kabisat)
  function tanggalSah(tahun, bulan, hari) {
    if (!(tahun >= 1 && tahun <= 9999 && bulan >= 1 && bulan <= 12 && hari >= 1)) return false;
    return hari <= hariDalamBulan(tahun, bulan);
  }

  function hariDalamBulan(tahun, bulan) {
    return [31, (tahun % 4 === 0 && tahun % 100 !== 0) || tahun % 400 === 0 ? 29 : 28,
      31, 30, 31, 30, 31, 31, 30, 31, 30, 31][bulan - 1];
  }

  function isoDari(tahun, bulan, hari) {
    return tahun + '-' + pad2(bulan) + '-' + pad2(hari);
  }

  // 'yyyy-mm-dd' sah -> {tahun, bulan, hari}; selain itu null.
  function uraiIso(iso) {
    var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso == null ? '' : iso).trim());
    if (!m) return null;
    var t = +m[1], b = +m[2], h = +m[3];
    return tanggalSah(t, b, h) ? { tahun: t, bulan: b, hari: h } : null;
  }

  // ISO -> tampilan dd/mm/yyyy ('' bila tidak sah/kosong).
  function isoKeDmy(iso) {
    var u = uraiIso(iso);
    return u ? pad2(u.hari) + '/' + pad2(u.bulan) + '/' + u.tahun : '';
  }

  // Ketikan pengguna -> ISO. Menerima dd/mm/yyyy, dd-mm-yyyy,
  // d/m/yyyy, dan tempelan ISO yyyy-mm-dd. '' bila tidak sah.
  function dmyKeIso(teks) {
    var v = String(teks == null ? '' : teks).trim();
    var m = /^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$/.exec(v);
    if (m) {
      return tanggalSah(+m[3], +m[2], +m[1]) ? isoDari(+m[3], +m[2], +m[1]) : '';
    }
    return uraiIso(v) ? v : '';
  }

  // Masker ketikan: 8 digit menjadi dd/mm/yyyy bertahap
  // ('0'->'0', '050'->'05/0', '05052026'->'05/05/2026').
  function maskerTanggal(teks) {
    var a = String(teks == null ? '' : teks).replace(/\D/g, '').slice(0, 8);
    if (a.length > 4) return a.slice(0, 2) + '/' + a.slice(2, 4) + '/' + a.slice(4);
    if (a.length > 2) return a.slice(0, 2) + '/' + a.slice(2);
    return a;
  }

  // ISO di dalam rentang min/max (keduanya ISO atau kosong)?
  // Perbandingan string aman untuk format yyyy-mm-dd.
  function dalamRentang(iso, min, max) {
    if (!uraiIso(iso)) return false;
    if (min && uraiIso(min) && iso < min) return false;
    if (max && uraiIso(max) && iso > max) return false;
    return true;
  }

  function geserBulan(tahun, bulan, delta) {
    var total = tahun * 12 + (bulan - 1) + delta;
    return { tahun: Math.floor(total / 12), bulan: total % 12 + 1 };
  }

  function isoGeserHari(iso, delta) {
    var u = uraiIso(iso);
    if (!u) return '';
    var d = new Date(Date.UTC(u.tahun, u.bulan - 1, u.hari + delta));
    return isoDari(d.getUTCFullYear(), d.getUTCMonth() + 1, d.getUTCDate());
  }

  // Kisi kalender satu bulan: 6 baris x 7 hari, Senin di kolom
  // pertama, termasuk hari bulan tetangga di awal/akhir.
  function kisiBulan(tahun, bulan) {
    var hariPertama = new Date(Date.UTC(tahun, bulan - 1, 1));
    // getUTCDay: 0=Minggu..6=Sabtu -> geser agar Senin=0.
    var geser = (hariPertama.getUTCDay() + 6) % 7;
    var mulai = isoGeserHari(isoDari(tahun, bulan, 1), -geser);
    var baris = [];
    for (var r = 0; r < 6; r++) {
      var minggu = [];
      for (var c = 0; c < 7; c++) {
        var iso = isoGeserHari(mulai, r * 7 + c);
        var u = uraiIso(iso);
        minggu.push({ iso: iso, hari: u.hari, bulanIni: u.bulan === bulan && u.tahun === tahun });
      }
      baris.push(minggu);
    }
    return baris;
  }

  var murni = {
    NAMA_BULAN: NAMA_BULAN,
    NAMA_HARI: NAMA_HARI,
    tanggalSah: tanggalSah,
    hariDalamBulan: hariDalamBulan,
    uraiIso: uraiIso,
    isoKeDmy: isoKeDmy,
    dmyKeIso: dmyKeIso,
    maskerTanggal: maskerTanggal,
    dalamRentang: dalamRentang,
    geserBulan: geserBulan,
    isoGeserHari: isoGeserHari,
    kisiBulan: kisiBulan
  };

  if (typeof module !== 'undefined' && module.exports) module.exports = murni;
  if (typeof document === 'undefined') return;
  window.TanggalPbj = murni;

  var IKON_KALENDER = '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>';

  var terdaftar = new Set();
  var popup = null;      // elemen popup kalender bersama (portal body)
  var popupUntuk = null; // state input yang sedang membuka popup
  var tampilTahun = 0, tampilBulan = 1;

  function hariIniIso() {
    var d = new Date();
    return isoDari(d.getFullYear(), d.getMonth() + 1, d.getDate());
  }

  // --- Sinkronisasi -------------------------------------------------

  function tandaiSalah(st, salah, pesan) {
    st.tampil.classList.toggle('tanggal-salah', !!salah);
    if (salah) st.tampil.setAttribute('aria-invalid', 'true');
    else st.tampil.removeAttribute('aria-invalid');
    st.tampil.setCustomValidity(pesan || '');
  }

  // Tampilan mengikuti input asli (sumber kebenaran ISO).
  function sinkronDariAsli(st) {
    var inp = st.inp, tampil = st.tampil;
    tampil.value = isoKeDmy(inp.value);
    tampil.disabled = inp.disabled;
    tampil.readOnly = inp.readOnly;
    tampil.required = inp.required;
    st.tmbl.disabled = inp.disabled || inp.readOnly;
    tampil.classList.toggle('fm-salah', inp.classList.contains('fm-salah'));
    tandaiSalah(st, false, '');
  }

  // Tetapkan nilai ISO dari komponen: set input asli + beri tahu
  // pendengar lama (peringatan tanggal, rekomendasi, validasi).
  function tetapkan(st, iso) {
    st.abaikan = true;
    st.inp.value = iso;
    if (window.tandaiKotorDariPengguna) window.tandaiKotorDariPengguna(st.inp);
    st.inp.dispatchEvent(new Event('input', { bubbles: true }));
    st.inp.dispatchEvent(new Event('change', { bubbles: true }));
    st.abaikan = false;
    sinkronDariAsli(st);
  }

  // Nilai tampilan saat ini dinilai: sah/kosong/tidak sah.
  function nilaiTampilan(st) {
    var v = st.tampil.value.trim();
    if (v === '') return { keadaan: 'kosong', iso: '' };
    var iso = dmyKeIso(v);
    if (!iso) return { keadaan: 'tidak-sah', iso: '' };
    if (!dalamRentang(iso, st.inp.min, st.inp.max)) return { keadaan: 'luar-rentang', iso: iso };
    return { keadaan: 'sah', iso: iso };
  }

  function pesanRentang(st) {
    var min = isoKeDmy(st.inp.min), maks = isoKeDmy(st.inp.max);
    if (min && maks) return 'Tanggal harus antara ' + min + ' dan ' + maks + '.';
    if (min) return 'Tanggal tidak boleh sebelum ' + min + '.';
    if (maks) return 'Tanggal tidak boleh sesudah ' + maks + '.';
    return 'Tanggal di luar rentang yang diperbolehkan.';
  }

  // Ketikan/ubahan pada tampilan -> input asli (hanya bila sah,
  // atau dikosongkan; ketikan tidak sah tidak mengubah nilai asli).
  function dariTampilan(st, selesai) {
    var n = nilaiTampilan(st);
    if (n.keadaan === 'sah') {
      tandaiSalah(st, false, '');
      if (st.inp.value !== n.iso) tetapkan(st, n.iso);
      else sinkronDariAsli(st);
    } else if (n.keadaan === 'kosong') {
      tandaiSalah(st, false, '');
      if (st.inp.value !== '') tetapkan(st, '');
    } else {
      // Belum sah: nilai asli tidak disentuh; cegah submit lewat
      // customValidity, tandai visual bila ketikan sudah lengkap
      // atau pengguna selesai mengisi (blur).
      var lengkap = st.tampil.value.replace(/\D/g, '').length >= 8;
      tandaiSalah(st, lengkap || selesai,
        n.keadaan === 'luar-rentang' ? pesanRentang(st) : 'Tanggal tidak sah, gunakan format dd/mm/yyyy.');
    }
  }

  // --- Popup kalender ----------------------------------------------

  function buatPopup() {
    popup = document.createElement('div');
    popup.className = 'kalender-pop';
    popup.hidden = true;
    popup.setAttribute('role', 'dialog');
    popup.setAttribute('aria-label', 'Pilih tanggal');
    popup.innerHTML =
      '<div class="kalender-kepala">'
      + '<button type="button" class="kalender-nav" data-nav="-12" aria-label="Tahun sebelumnya">«</button>'
      + '<button type="button" class="kalender-nav" data-nav="-1" aria-label="Bulan sebelumnya">‹</button>'
      + '<span class="kalender-judul" aria-live="polite"></span>'
      + '<button type="button" class="kalender-nav" data-nav="1" aria-label="Bulan berikutnya">›</button>'
      + '<button type="button" class="kalender-nav" data-nav="12" aria-label="Tahun berikutnya">»</button>'
      + '</div>'
      + '<div class="kalender-hari" aria-hidden="true">'
      + HARI_SINGKAT.map(function (h) { return '<span>' + h + '</span>'; }).join('')
      + '</div>'
      + '<div class="kalender-kisi" role="grid"></div>'
      + '<div class="kalender-kaki"><button type="button" class="kalender-hari-ini">Hari ini</button></div>';
    document.body.appendChild(popup);

    popup.querySelectorAll('[data-nav]').forEach(function (b) {
      b.addEventListener('click', function () {
        var g = geserBulan(tampilTahun, tampilBulan, +b.getAttribute('data-nav'));
        tampilTahun = g.tahun; tampilBulan = g.bulan;
        renderPopup();
        posisikanPopup();
      });
    });
    popup.querySelector('.kalender-hari-ini').addEventListener('click', function () {
      var iso = hariIniIso();
      if (popupUntuk && dalamRentang(iso, popupUntuk.inp.min, popupUntuk.inp.max)) pilihTanggal(iso);
    });
    popup.addEventListener('keydown', function (e) {
      if (!popupUntuk) return;
      var fokus = document.activeElement;
      var isoFokus = fokus && fokus.getAttribute ? fokus.getAttribute('data-iso') : null;
      var geser = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[e.key];
      if (geser && isoFokus) {
        e.preventDefault();
        fokusTanggal(isoGeserHari(isoFokus, geser));
      } else if (e.key === 'PageUp' || e.key === 'PageDown') {
        e.preventDefault();
        var g = geserBulan(tampilTahun, tampilBulan, (e.key === 'PageUp' ? -1 : 1) * (e.shiftKey ? 12 : 1));
        tampilTahun = g.tahun; tampilBulan = g.bulan;
        renderPopup(); posisikanPopup();
        if (isoFokus) fokusTanggal(isoGeserHari(isoFokus, 0));
      } else if (e.key === 'Home' && isoFokus) {
        e.preventDefault();
        var u = uraiIso(isoFokus);
        fokusTanggal(isoDari(u.tahun, u.bulan, 1));
      } else if (e.key === 'End' && isoFokus) {
        e.preventDefault();
        var u2 = uraiIso(isoFokus);
        fokusTanggal(isoDari(u2.tahun, u2.bulan, hariDalamBulan(u2.tahun, u2.bulan)));
      }
    });
  }

  function renderPopup() {
    var st = popupUntuk;
    if (!st) return;
    popup.querySelector('.kalender-judul').textContent = NAMA_BULAN[tampilBulan - 1] + ' ' + tampilTahun;
    // Navigasi berhenti di bulan min/max agar tidak melompat jauh
    // ke wilayah yang seluruhnya nonaktif.
    var minU = uraiIso(st.inp.min), maksU = uraiIso(st.inp.max);
    popup.querySelectorAll('[data-nav]').forEach(function (b) {
      var delta = +b.getAttribute('data-nav');
      var g = geserBulan(tampilTahun, tampilBulan, delta);
      var kunci = g.tahun * 12 + g.bulan;
      b.disabled = (delta < 0 && minU && kunci < minU.tahun * 12 + minU.bulan)
        || (delta > 0 && maksU && kunci > maksU.tahun * 12 + maksU.bulan);
    });
    var terpilih = st.inp.value;
    var kini = hariIniIso();
    var kisi = popup.querySelector('.kalender-kisi');
    kisi.innerHTML = '';
    kisiBulan(tampilTahun, tampilBulan).forEach(function (minggu) {
      var baris = document.createElement('div');
      baris.className = 'kalender-minggu';
      baris.setAttribute('role', 'row');
      minggu.forEach(function (sel) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'kalender-tanggal'
          + (sel.bulanIni ? '' : ' luar-bulan')
          + (sel.iso === kini ? ' hari-ini' : '')
          + (sel.iso === terpilih ? ' terpilih' : '');
        b.textContent = sel.hari;
        b.setAttribute('data-iso', sel.iso);
        b.setAttribute('role', 'gridcell');
        var u = uraiIso(sel.iso);
        b.setAttribute('aria-label', u.hari + ' ' + NAMA_BULAN[u.bulan - 1] + ' ' + u.tahun);
        if (sel.iso === terpilih) b.setAttribute('aria-pressed', 'true');
        b.disabled = !dalamRentang(sel.iso, st.inp.min, st.inp.max);
        b.addEventListener('click', function () { pilihTanggal(sel.iso); });
        baris.appendChild(b);
      });
      kisi.appendChild(baris);
    });
    var tombolKini = popup.querySelector('.kalender-hari-ini');
    tombolKini.disabled = !dalamRentang(kini, st.inp.min, st.inp.max);
  }

  function posisikanPopup() {
    if (!popup || popup.hidden || !popupUntuk) return;
    var r = popupUntuk.bungkus.getBoundingClientRect();
    // Koordinat rect adalah visual sesudah zoom dokumen (A-/A+),
    // style fixed dibaca dalam ruang gaya — bagi dengan zoom
    // (aturan yang sama dengan select-cari.js).
    var z = parseFloat(getComputedStyle(document.documentElement).zoom) || 1;
    var kiri = r.left / z, atas = r.top / z, bawah = r.bottom / z;
    var lebar = popup.offsetWidth, tinggi = popup.offsetHeight;
    var maksKiri = window.innerWidth / z - lebar - 8;
    popup.style.left = Math.max(8, Math.min(kiri, maksKiri)) + 'px';
    // Buka ke sisi beruang lebih lega: di modal dekat kaki layar
    // panel di bawah menutupi keterangan + tombol, jadi bila ruang
    // bawah tidak muat dan ruang atas lebih lega, buka ke atas
    // (dijepit tetap di dalam layar).
    var ruangBawah = window.innerHeight / z - bawah;
    var ruangAtas = atas;
    popup.style.bottom = 'auto';
    if (ruangBawah < tinggi + 8 && ruangAtas > ruangBawah) {
      popup.style.top = Math.max(8, atas - tinggi - 4) + 'px';
    } else {
      popup.style.top = Math.min(bawah + 4,
        Math.max(8, window.innerHeight / z - tinggi - 8)) + 'px';
    }
  }

  function fokusTanggal(iso) {
    var u = uraiIso(iso);
    if (!u || !popupUntuk) return;
    if (u.tahun !== tampilTahun || u.bulan !== tampilBulan) {
      tampilTahun = u.tahun; tampilBulan = u.bulan;
      renderPopup(); posisikanPopup();
    }
    var b = popup.querySelector('[data-iso="' + iso + '"]');
    if (b && !b.disabled) b.focus();
    else if (b) {
      // Tanggal tujuan nonaktif (di luar min/max): fokus ke tanggal
      // aktif terdekat di kisi yang tampil.
      var aktif = popup.querySelectorAll('.kalender-tanggal:not(:disabled)');
      if (aktif.length) aktif[iso < aktif[0].getAttribute('data-iso') ? 0 : aktif.length - 1].focus();
    }
  }

  function bukaPopup(st) {
    if (!popup) buatPopup();
    if (popupUntuk && popupUntuk !== st) tutupPopup(false);
    popupUntuk = st;
    var acuan = uraiIso(st.inp.value) || uraiIso(hariIniIso());
    // Bulan awal dijepit ke rentang min/max bila nilai/hari ini di luar.
    var isoAcuan = isoDari(acuan.tahun, acuan.bulan, acuan.hari);
    if (st.inp.min && isoAcuan < st.inp.min) acuan = uraiIso(st.inp.min);
    if (st.inp.max && isoAcuan > st.inp.max) acuan = uraiIso(st.inp.max);
    tampilTahun = acuan.tahun; tampilBulan = acuan.bulan;
    popup.hidden = false;
    st.tampil.setAttribute('aria-expanded', 'true');
    st.tmbl.setAttribute('aria-expanded', 'true');
    renderPopup();
    posisikanPopup();
    fokusTanggal(isoDari(acuan.tahun, acuan.bulan, acuan.hari));
  }

  function tutupPopup(kembalikanFokus) {
    if (!popup || popup.hidden) return;
    var st = popupUntuk;
    popup.hidden = true;
    popupUntuk = null;
    if (st) {
      st.tampil.setAttribute('aria-expanded', 'false');
      st.tmbl.setAttribute('aria-expanded', 'false');
      if (kembalikanFokus) st.tampil.focus();
    }
  }

  function pilihTanggal(iso) {
    var st = popupUntuk;
    if (!st) return;
    tetapkan(st, iso);
    tutupPopup(true);
  }

  // --- Peningkatan (enhance) satu input ----------------------------

  function tingkatkan(inp) {
    if (!inp || inp.dataset.tglJadi) return;
    inp.dataset.tglJadi = '1';

    var bungkus = document.createElement('span');
    bungkus.className = 'tanggal-bungkus';
    // Ukuran sebaris input asal (mis. width:132px di tabel, max-width
    // di form) pindah ke pembungkus agar tata letak tidak berubah.
    if (inp.style.width) bungkus.style.width = inp.style.width;
    if (inp.style.maxWidth) bungkus.style.maxWidth = inp.style.maxWidth;
    bungkus.style.marginTop = window.getComputedStyle(inp).marginTop;
    inp.parentNode.insertBefore(bungkus, inp);

    var tampil = document.createElement('input');
    tampil.type = 'text';
    tampil.className = 'tanggal-tampil';
    tampil.placeholder = 'dd/mm/yyyy';
    tampil.setAttribute('inputmode', 'numeric');
    tampil.setAttribute('autocomplete', 'off');
    tampil.setAttribute('aria-haspopup', 'dialog');
    tampil.setAttribute('aria-expanded', 'false');
    if (inp.dataset.label) {
      tampil.dataset.label = inp.dataset.label;
      tampil.setAttribute('aria-label', inp.dataset.label);
    }

    var tmbl = document.createElement('button');
    tmbl.type = 'button';
    tmbl.className = 'tmbl-kalender';
    tmbl.title = 'Pilih tanggal dari kalender';
    tmbl.setAttribute('aria-label', 'Pilih tanggal dari kalender');
    tmbl.setAttribute('aria-haspopup', 'dialog');
    tmbl.setAttribute('aria-expanded', 'false');
    tmbl.innerHTML = IKON_KALENDER;

    // Urutan DOM: tampilan, tombol, lalu input asli tersembunyi —
    // validasi bawaan menemukan tampilan lebih dulu.
    bungkus.appendChild(tampil);
    bungkus.appendChild(tmbl);
    bungkus.appendChild(inp);
    inp.classList.add('tanggal-asli');
    inp.tabIndex = -1;
    inp.setAttribute('aria-hidden', 'true');
    inp.style.marginTop = '0';

    var st = { inp: inp, tampil: tampil, tmbl: tmbl, bungkus: bungkus, abaikan: false };
    inp._tglState = st;
    terdaftar.add(st);
    sinkronDariAsli(st);

    // JS lama mengeset inp.value tanpa dispatch peristiwa pun harus
    // menyinkronkan tampilan: bungkus setter value instance ini.
    try {
      var desc = Object.getOwnPropertyDescriptor(window.HTMLInputElement.prototype, 'value');
      Object.defineProperty(inp, 'value', {
        configurable: true,
        enumerable: true,
        get: function () { return desc.get.call(inp); },
        set: function (v) {
          desc.set.call(inp, v);
          if (!st.abaikan) sinkronDariAsli(st);
        }
      });
    } catch (err) { /* pendengar peristiwa di bawah tetap bekerja */ }

    inp.addEventListener('input', function () { if (!st.abaikan) sinkronDariAsli(st); });
    inp.addEventListener('change', function () { if (!st.abaikan) sinkronDariAsli(st); });
    if (inp.form) {
      // reset mengembalikan nilai bawaan tanpa peristiwa change.
      inp.form.addEventListener('reset', function () { setTimeout(function () { sinkronDariAsli(st); }, 0); });
    }
    // min/max/disabled/readonly/required bisa diubah JS lama
    // (mis. batas Bulan Terbuka digeser) — cerminkan ke tampilan.
    new MutationObserver(function () { sinkronDariAsli(st); })
      .observe(inp, { attributes: true, attributeFilter: ['min', 'max', 'disabled', 'readonly', 'required', 'class'] });

    tampil.addEventListener('input', function () {
      var sebelum = tampil.value;
      var pos = tampil.selectionStart == null ? sebelum.length : tampil.selectionStart;
      var digitSebelum = sebelum.slice(0, pos).replace(/\D/g, '').length;
      tampil.value = maskerTanggal(sebelum);
      var idx = 0, hitung = 0;
      while (idx < tampil.value.length && hitung < digitSebelum) {
        if (/\d/.test(tampil.value[idx])) hitung++;
        idx++;
      }
      try { tampil.setSelectionRange(idx, idx); } catch (err) { /* abaikan */ }
      dariTampilan(st, false);
    });
    tampil.addEventListener('paste', function (e) {
      var teks = (e.clipboardData || window.clipboardData || {}).getData
        ? (e.clipboardData || window.clipboardData).getData('text') : '';
      var iso = dmyKeIso(teks);
      if (iso) {
        e.preventDefault();
        tampil.value = isoKeDmy(iso);
        dariTampilan(st, true);
      }
    });
    tampil.addEventListener('blur', function () {
      dariTampilan(st, true);
      // Ketikan sah dirapikan ke dd/mm/yyyy ber-nol di depan.
      if (nilaiTampilan(st).keadaan === 'sah') sinkronDariAsli(st);
    });
    tampil.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown' && (!popup || popup.hidden)) {
        e.preventDefault();
        if (!tampil.disabled && !tampil.readOnly) bukaPopup(st);
      }
    });
    tmbl.addEventListener('click', function () {
      if (popup && !popup.hidden && popupUntuk === st) tutupPopup(true);
      else bukaPopup(st);
    });
    // Label fm-* menunjuk id input asli; kliknya harus memfokuskan
    // tampilan, bukan input tersembunyi.
    if (inp.id) {
      document.querySelectorAll('label[for="' + inp.id + '"]').forEach(function (label) {
        label.addEventListener('click', function (e) {
          e.preventDefault();
          tampil.focus();
        });
      });
    }
  }

  window.inisiasiTanggal = function (akar) {
    (akar || document).querySelectorAll('input[type="date"]').forEach(tingkatkan);
  };
  // Segarkan tampilan satu input yang nilainya diubah lewat JS.
  window.perbaruiTanggal = function (inp) {
    if (!inp) return;
    tingkatkan(inp);
    if (inp._tglState) sinkronDariAsli(inp._tglState);
  };

  // Input yang dimuat belakangan (fragmen AJAX, modal dinamis)
  // ditingkatkan otomatis.
  var antre = false;
  new MutationObserver(function (mutasi) {
    var ada = mutasi.some(function (m) {
      return Array.prototype.some.call(m.addedNodes, function (n) {
        return n.nodeType === 1 && (n.matches('input[type="date"]') || n.querySelector('input[type="date"]'));
      });
    });
    if (!ada || antre) return;
    antre = true;
    requestAnimationFrame(function () {
      antre = false;
      window.inisiasiTanggal(document);
    });
  }).observe(document.documentElement, { childList: true, subtree: true });

  // Pemulihan bfcache: nilai input bisa sudah berubah tanpa skrip
  // berjalan lagi — sinkronkan semua tampilan.
  window.addEventListener('pageshow', function () {
    terdaftar.forEach(function (st) {
      if (st.inp.isConnected) sinkronDariAsli(st);
      else terdaftar.delete(st);
    });
  });

  // Ketikan tidak sah tidak boleh terkirim diam-diam dengan nilai
  // asli lama (form modal bernovalidate ditangani form-modal.js).
  document.addEventListener('submit', function (e) {
    if (!e.target.querySelectorAll) return;
    var salah = null;
    e.target.querySelectorAll('.tanggal-tampil').forEach(function (t) {
      if (!salah && t.validity && t.validity.customError) salah = t;
    });
    if (salah) {
      e.preventDefault();
      salah.focus();
      if (salah.reportValidity) salah.reportValidity();
    }
  }, true);

  document.addEventListener('mousedown', function (e) {
    if (!popup || popup.hidden || !popupUntuk) return;
    if (!popup.contains(e.target) && !popupUntuk.bungkus.contains(e.target)) tutupPopup(false);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && popup && !popup.hidden) {
      // Tutup kalender saja; jangan ikut menutup modal di belakangnya.
      e.preventDefault();
      e.stopPropagation();
      tutupPopup(true);
    }
  }, true);
  window.addEventListener('scroll', function (e) {
    if (popup && !popup.hidden && !popup.contains(e.target)) posisikanPopup();
  }, true);
  window.addEventListener('resize', function () {
    if (popup && !popup.hidden) posisikanPopup();
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { window.inisiasiTanggal(document); });
  } else {
    window.inisiasiTanggal(document);
  }
})();
