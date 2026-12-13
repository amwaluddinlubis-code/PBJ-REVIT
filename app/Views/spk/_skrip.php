<?php /* Partial spk/detail: skrip halaman. */ ?><script>
(function () {
  var pilih = document.getElementById('pilihBahan');
  if (!pilih) return; // rincian terkunci: formulir Tambah Baris tidak dirender
  pilih.addEventListener('change', function () {
    var opt = this.options[this.selectedIndex];
    var h = opt.getAttribute('data-harga');
    document.getElementById('hargaIsi').placeholder = h ? ('acuan: ' + Number(h).toLocaleString('id-ID')) : 'otomatis';
    // Qty bawaan = sisa kebutuhan bahan untuk gedung SPK (boleh diubah);
    // tampil koma desimal sama seperti kolom QTY (parser desimalIndo).
    var sisa = opt.getAttribute('data-sisa');
    var qty = document.getElementById('qtyIsi');
    if (qty && sisa !== null && sisa !== '') qty.value = String(sisa).replace('.', ',');
  });
})();
</script>
