<style>
  @page { size: A4; margin: 18mm 16mm; }
  body { font-family: Calibri, Carlito, "Segoe UI", sans-serif; font-size: 12pt; line-height: 1.15; color: #000; margin: 0; }
  .kop { text-align: center; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 18px; }
  .kop .baris { display: flex; align-items: center; gap: 14px; }
  .kop .baris .teks { flex: 1; }
  .kop img.logo-pemda { width: 83px; height: auto; max-height: 99px; object-fit: contain; }
  .kop .pemerintah { font-size: 20px; font-weight: bold; }
  .kop .dinas { font-size: 20px; font-weight: bold; }
  .kop .sekolah { font-size: 16pt; font-weight: bold; text-transform: uppercase; }
  .kop .kecil { font-size: 8pt; }
  h1 { font-size: 13pt; text-align: center; margin: 0 0 2px; text-transform: uppercase; }
  .nomor { text-align: center; margin-bottom: 16px; }
  table { width: 100%; border-collapse: collapse; margin: 10px 0; }
  table.baris th, table.baris td { border: 1px solid #000; padding: 4px 7px; font-size: 11pt; }
  /* Tabel dua sisi BKU (format resmi 4.1): 10 kolom, huruf lebih kecil agar muat A4. */
  table.buku-dua-sisi th, table.buku-dua-sisi td { font-size: 9.5pt; padding: 3px 4px; }
  /* Tabel buku kas (landscape, tanpa kop): sel rata atas; rincian
     belanja/upah dirender sebagai baris tabel tersendiri di bawah baris
     utamanya agar sub-jumlah sebaris persis dengan sub-uraiannya. */
  table.buku-kas td { vertical-align: top; }
  .rincian-buku { font-size: 10pt; }
  /* Kepala isian identitas (format 4.2/4.3) & rincian pernyataan penutupan BKU: tanpa garis. */
  table.identitas { width: auto; margin: 4px 0 10px; }
  table.identitas td { padding: 1px 8px 1px 0; font-size: 11pt; }
  /* Tabel menyatu Cetak SPK untuk Penyedia (contoh resmi Wilda 1 Des 2026):
     seluruh badan dokumen dalam satu tabel berbingkai di bawah kop. */
  table.spk-resmi td, table.spk-resmi th { vertical-align: top; }
  table.spk-resmi .judul-spk { font-size: 14pt; font-weight: bold; vertical-align: middle; }
  table.spk-resmi .judul-rincian { text-align: center; font-weight: bold; }
  table.spk-resmi .label-isi { display: inline-block; min-width: 170px; }
  td.angka, th.angka { text-align: right; }
  td.tengah, th.tengah { text-align: center; }
  /* Kepala kolom semua lembar cetak: rata tengah + latar abu tipis agar
     berbeda dari isi tabel; tetap terbaca pada cetakan hitam-putih.
     print-color-adjust agar latarnya ikut tercetak. */
  thead th, thead th.angka { text-align: center; background: #e4e4e4; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
  .ttd { display: flex; justify-content: space-between; margin-top: 34px; gap: 30px; }
  .ttd .kol { width: 45%; }
  .ttd .kol3 { width: 33%; }
  .ttd .tengah { text-align: center; }
  .ruang { height: 70px; }
  p { text-align: justify; line-height: 1.25; }
  .takcetak { text-align: center; margin-bottom: 14px; }
  @media print {
    .takcetak { display: none; }
    /* Kepala kolom tabel tercetak ulang di halaman 2 dan seterusnya:
       baris kepala wajib berada di dalam <thead> pada tiap lembar. */
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
  }
  @media screen {
    html { background: #dcdcdc; }
    body { max-width: 186mm; margin: 18px auto; padding: 16mm 14mm; background: #fff; box-shadow: 0 1px 6px rgba(0,0,0,.25); }
  }
</style>
<div class="takcetak"><button onclick="window.print()">Cetak / Simpan PDF</button></div>
