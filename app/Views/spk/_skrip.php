<?php /* Partial spk/detail: skrip halaman — modal Tambah Baris, mode edit per baris Baris Barang, warisan isian formulir tambah. */ ?><script>
// Modal Tambah Baris Barang: dibuka tombol + Tambah Baris di panel
// Baris Barang; tutup lewat Batal/Escape (klik latar tidak menutup) (perilaku
// bersama data-form-modal di form-modal.js). Fokus awal ke pilihan
// Bahan (tombol combobox ketik-cari).
window.bukaTambahBaris = function () {
  var m = document.getElementById('modal-tambah-baris');
  if (!m) return;
  var form = document.getElementById('form-tambah-baris');
  if (form) form.reset();
  var harga = document.getElementById('hargaIsi');
  if (harga) harga.placeholder = 'otomatis';
  var pilih = document.getElementById('pilihBahan');
  if (pilih && window.perbaruiSelectCari) window.perbaruiSelectCari(pilih);
  m.hidden = false;
  var tombolPilih = m.querySelector('.sc-tombol');
  if (tombolPilih) tombolPilih.focus();
  else if (pilih) pilih.focus();
};
(function () {
  // Mode edit per baris Baris Barang: Ubah menampilkan input di
  // baris itu (qty/harga/PPN + Simpan/Batal), Batal mengembalikan
  // nilai tersimpan dan tampilan ringkas.
  document.addEventListener('click', function (e) {
    var ubah = e.target.closest ? e.target.closest('[data-ubah-baris]') : null;
    var batal = e.target.closest ? e.target.closest('[data-batal-ubah]') : null;
    if (ubah) {
      var baris = ubah.closest('tr[data-baris-detail]');
      if (!baris) return;
      baris.classList.add('mode-edit');
      var qty = baris.querySelector('input[name="qty"]');
      if (qty) { qty.focus(); qty.select(); }
    } else if (batal) {
      var baris2 = batal.closest('tr[data-baris-detail]');
      if (!baris2) return;
      var form = baris2.querySelector('form[id^="form-ubah-detail-"]');
      if (form) form.reset();
      if (window.inisiasiUang) window.inisiasiUang(baris2);
      baris2.classList.remove('mode-edit');
    }
  });
  // Warisan formulir tambah: memilih bahan mengisi petunjuk harga
  // acuan dan qty bawaan sebesar sisa kebutuhan (boleh diubah;
  // tampil koma desimal sama seperti kolom QTY, parser desimalIndo).
  var pilih = document.getElementById('pilihBahan');
  if (!pilih) return; // rincian terkunci: modal Tambah Baris tidak dirender
  var angkaIndo = function (v) {
    v = String(v || '').replace(/[^0-9,.-]/g, '');
    if (v.indexOf(',') > -1) v = v.replace(/\./g, '').replace(',', '.');
    return parseFloat(v) || 0;
  };
  var segarTotalBaris = function () {
    var opt = pilih.options[pilih.selectedIndex];
    var acuan = opt ? Number(opt.getAttribute('data-harga') || 0) : 0;
    var hargaIsi = angkaIndo(document.getElementById('hargaIsi').value);
    var qty = angkaIndo(document.getElementById('qtyIsi').value);
    var total = Math.round(qty * (hargaIsi || acuan));
    document.getElementById('total-baris-hidup').textContent =
      'Total baris: Rp ' + total.toLocaleString('id-ID');
  };
  pilih.addEventListener('change', function () {
    var opt = this.options[this.selectedIndex];
    var h = opt.getAttribute('data-harga');
    document.getElementById('hargaIsi').placeholder = h ? ('acuan: ' + Number(h).toLocaleString('id-ID')) : 'otomatis';
    var sisa = opt.getAttribute('data-sisa');
    var qty = document.getElementById('qtyIsi');
    if (qty && sisa !== null && sisa !== '') qty.value = String(sisa).replace('.', ',');
    var chip = document.getElementById('chip-acuan-baris');
    if (chip) {
      chip.hidden = !opt.value;
      chip.textContent = opt.value
        ? ('Satuan ' + (opt.getAttribute('data-satuan') || '—')
          + (sisa ? ' · sisa kebutuhan ' + String(sisa).replace('.', ',') : '')
          + ' · acuan Rp ' + Number(h || 0).toLocaleString('id-ID')
          + ' (' + (opt.getAttribute('data-sumber') || 'RAB') + ')')
        : '';
    }
    segarTotalBaris();
  });
  ['qtyIsi', 'hargaIsi'].forEach(function (id) {
    var el = document.getElementById(id);
    if (el) el.addEventListener('input', segarTotalBaris);
  });
  // Rantai Simpan & Isi Rincian / Simpan & Tambah Lagi (?tambah=1):
  // modal langsung terbuka, PPN mengikuti baris sebelumnya.
  var q = new URLSearchParams(window.location.search);
  if (q.get('tambah') === '1') {
    window.bukaTambahBaris();
    var pajak = document.getElementById('pajakIsi');
    if (pajak && q.get('pajak') === '1') pajak.checked = true;
  }
})();
</script>
