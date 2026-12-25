# Changelog — Aplikasi Analisa Perencana

Format: rilis per migrasi. Rincian lengkap ada di `git log` dan `AGENTS.md`.

## 25 Desember 2026 — Langkah 1 Rencana Belanja: Sisa > 5% Saja

- Pada Langkah 1 Rencana Belanja hanya pekerjaan yang sisa
  volumenya masih lebih dari 5% volume berjalan yang bisa
  dicentang. Pekerjaan yang realisasinya sudah 95% atau lebih
  dianggap selesai: centang dan isian Volume Rencana nonaktif,
  berlabel "Selesai xx,x%", tampil redup, dan diurutkan ke
  belakang sesudah semua pekerjaan yang masih bisa dipilih
  (urutan dokumen di dalam tiap kelompok dipertahankan).
  Centang-semua melewati yang nonaktif, dan server menolak
  pekerjaan >= 95% walau tautan GET lama masih mencentangnya.

## 25 Desember 2026 — Urut Header BOQ Tidak Lagi Mengacak Bab

- Klik header tabel BOQ sebelumnya mengacak urutan: baris judul
  BAB (3 sel: judul, subtotal, Aksi kosong) tidak dikenali
  paginasi.js sebagai judul grup, sehingga ikut terurut sebagai
  baris data dan pekerjaan tercerai dari babnya. Kini
  `baris-bab` adalah judul segmen: klik header hanya
  mengurutkan pekerjaan di dalam babnya masing-masing, urutan
  bab tetap urutan dokumen, baris rincian analisa tetap
  mengikuti pekerjaannya. Kolom Aksi juga tidak lagi bisa
  diklik untuk mengurutkan (isinya tombol/isian). Klik header
  yang sama kini berputar naik → turun → urutan asli dokumen,
  jadi urutan awal selalu bisa dikembalikan tanpa muat ulang.

## 25 Desember 2026 — Hover Kolom Aksi Sticky Ikut Barisnya

- Sel kolom Aksi yang menempel (sticky) berlatar putih opak
  menimpa hover baris dan tint biru baris BAB, sehingga pada
  baris BAB BOQ sel Aksi tampak putih sendiri dan tidak ikut
  berubah saat baris di-hover. Latarnya kini disamakan secara
  opak: hover mengikuti hover baris, baris BAB mengikuti tint
  bab (lebih pekat saat hover), baris total mengikuti latar
  total — terang dan gelap. Berlaku untuk semua tabel
  berkolom Aksi sticky: BOQ, Biaya Non-Gedung, dan Bahan.

## 25 Desember 2026 — Panah Urut Header Tabel Tidak Lagi Ganda

- Klik header tabel sebelumnya menampilkan dua panah sekaligus
  (▲ ▲ / ▼ ▼): satu span yang ditambahkan paginasi.js dan satu
  lagi dari CSS `th[aria-sort]::after`. Span JS dicabut; panah
  kini hanya digambar CSS dari `aria-sort`, berwarna biru aksen,
  dan tidak lagi ikut terbawa ke judul kolom ekspor CSV.
  Perilaku urutnya tidak berubah: klik pertama naik (▲), klik
  kedua pada kolom yang sama turun (▼).

## 25 Desember 2026 — Tabel Biaya Non-Gedung Muat Selebar Panel

- Tabel 12 kolom Biaya Non-Gedung kini dimuat penuh selebar panel
  (lebar kolom persen tetap, uraian membungkus, kepala kolom
  membungkus dua baris): kolom Aksi berisi tombol Ubah dan lencana
  SPK selalu terlihat tanpa geser kanan pada layar PC/laptop.
  Di layar sempit tabel berhenti menyusut pada 920px dan gulir
  dalam panel seperti semula. Angka dan isi tabel tidak berubah.

## 25 Desember 2026 — Perbaikan Panel KPI Biaya Non-Gedung

- Label empat kartu KPI Biaya Non-Gedung pulih utuh (Total Biaya
  Non-Gedung, Total Keseluruhan, Pagu Anggaran, Selisih Pagu −
  Total). Penggantian regex ikon KPI 22 Desember 2026 (6191f5b)
  memakan awal label kartu ini dan menyisakan karakter kontrol +
  penutup div yatim, sehingga kartu bertumpuk vertikal, dua angka
  keluar panel, dan isi halaman di bawahnya melebar ke bawah
  sidebar. Tes kini menolak karakter kontrol di view dan mewajibkan
  label utuh pada kepala tiap kartu KPI.

## 23 Desember 2026 — Detail Rekap Keluar per Gedung

- Panel Rekap Keluar per Gedung Buku Material mendapat tombol
  Detail ikon mata tiap baris: modal hanya-baca catatan keluar
  bahan itu ke gedung itu (No. Urut, Tanggal, Jlh Keluar,
  Keterangan) ditutup baris Total yang sama dengan angka Sudah
  Keluar pada rekap. Angka dan logika stok tidak berubah.

## 22 Desember 2026 — Perbaikan Dashboard Audit PC

- Enam kartu KPI Dashboard satu grid proporsional 3x2 (empat kartu
  4x1 tanpa cadangan), tidak ada kartu bawah jauh lebih lebar dan
  kosong; ikon Pagu Tersedia dibedakan (target) dari Sisa Anggaran.
- Panel Perlu Perhatian berikon peringatan dan jumlah item
  "Perlu Perhatian (n)" (Kurva S disamakan).
- Persen perubahan bertanda mengikuti nominal: −3.417.103 tampil
  (−0,5%), bukan (0,5%).
- Label Pencadangan SPK Aktif diluruskan menjadi Pencadangan SPK
  Belum Terbayar (SPK Aktif + Menunggu Bayar) di Dashboard dan
  Register SPK. Angka dan logika pagu tidak berubah.

## 22 Desember 2026 — Kolom Gedung Semua Gedung Rapi

- Isi kolom Gedung tab BOQ Pekerjaan Semua Gedung disusun rapi:
  lencana "n gedung" di atas, tiap gedung satu baris kecil sejajar
  (nama tautan modal detail per gedung di kiri membungkus rapi,
  volume di kanan tabular), lebar kolom 240px. Pola sama untuk
  kolom Rincian per Gedung tab Kebutuhan Bahan dan Kebutuhan
  Upah. Terang dan gelap terbaca; angka dan tautan tidak berubah.

## 22 Desember 2026 — Kebutuhan RAB Paku Biasa Satu Definisi

- Kebutuhan bahan di Sisa Bahan, panel Perlu Perhatian Dashboard,
  Master Bahan, dan ekspor Sisa Bahan kini memakai pengenalan yang
  sama dengan penjaga keluar: komponen BOQ nama setara (mis. "Paku
  Biasa 12cm" pada bowplank) dan peruntukan SPK manual ikut
  dihitung lewat satu definisi bersama
  `petaPeruntukanGabungan()` di BaseController, yang juga dipakai
  `kebutuhanBahan()`. Paku Biasa terpakai 10 tidak lagi
  diperingatkan "dari RAB 0" bila kebutuhan bowplank-nya >= 10;
  kelebihan nyata tetap diperingatkan.

## 22 Desember 2026 — Ikon Semua Kartu KPI

- Semua kartu KPI di seluruh aplikasi (63 kartu: Register SPK,
  Dashboard, Keuangan, Buku Kas/SPJ Bulanan, Invoice, Kemajuan,
  Laporan, LPJ, Rencana Belanja, Upah, Biaya Non-Gedung) kini
  berikon SVG sesuai makna lewat helper bersama ikonKpi()
  (kotak tint 30px di atas label, terbaca terang dan gelap).
  Tepat satu ikon per kartu: ikon ::before lama dimatikan bila
  ikon eksplisit ada, termasuk kartu Pencadangan/Pagu Dashboard.
  Ikon baru: bank, masuk, keluar-uang. Angka tidak berubah.

## 22 Desember 2026 — Penjaga Keluar Mengenali Komponen BOQ & SPK Manual

- Penjaga Catat Barang Keluar (tunggal, Keluar Massal, Keluar Sisa)
  kini memeriksa bahan terhadap komponen analisa BOQ gedung tujuan
  — termasuk pekerjaan bowplank yang komponennya memuat Paku Biasa
  — walau SPK-nya dibuat manual bukan dari Rencana Belanja.
  Komponen dikenali ke bahan master lewat tautan bahan_id atau nama
  setara; peruntukan SPK (rincian pekerjaan/gedung, SPK Batal
  dikecualikan) ikut digabung, kebutuhan penjaga = nilai terbesar
  BOQ vs peruntukan SPK. Kotak penjaga menyebut pekerjaan BOQ/SPK
  peruntukannya; peringatan merah hanya bila bahan tidak termasuk
  BOQ/peruntukan SPK gedung itu atau jumlah melebihi sisa.

## 22 Desember 2026 — Toleransi Desimal Sisa Bahan

- Panel Perlu Perhatian Dashboard dan status Sisa Bahan tidak lagi
  memperingatkan bahan yang angka tampilnya sama (mis. terpakai
  2,25 dari RAB 2,25 yang sebelumnya terbaca "sisa negatif"/
  "Melebihi RAB" karena galat float kebutuhan BOQ x koefisien).
  Semua perbandingan sisa/melebihi/negatif bahan kini lewat helper
  bersama bulatQty()/qtyLebih()/qtyNegatif()/statusSisaBahan()
  (pembulatan dua desimal sesuai tampilan); kelebihan nyata 0,01
  tetap diperingatkan beserta angka kelebihannya. Penjaga keluar,
  lencana stok menipis, Master Bahan, modal kebutuhan gedung, dan
  cetak Buku Material memakai toleransi yang sama.

## 22 Desember 2026 — Modal Keluar Massal Disederhanakan

- Tiap baris bahan pada modal Keluar Massal Buku Material kini satu
  baris sejajar: bahan, jumlah keluar beserta satuannya, dan tombol
  hapus ikon. Keterangan cukup satu field bersama untuk semua baris
  (tersimpan sama pada tiap catatan; keterangan per baris lama tetap
  diterima server). Kotak penjaga sumber/peruntukan hanya tampil di
  bawah baris yang ada peringatannya; peringatan merah, konfirmasi
  eksplisit, audit, dan simpan transaksional semua/batal tidak berubah.

## 22 Desember 2026 — Nama Gedung BOQ Semua Gedung Jadi Tautan Modal Detail

- Nama gedung penyumbang pada tab BOQ Pekerjaan Semua Gedung (baris
  gabungan maupun tunggal) kini tautan yang membuka modal detail
  kebutuhan bahan dan tenaga kerja pekerjaan itu untuk gedung
  tersebut saja — bentuk modal sama persis dengan tombol Detail
  gabungan, tanpa pindah halaman. Rincian per gedung pada tab
  Kebutuhan Bahan/Upah tertaut ke tab kebutuhan gedung asal;
  Ringkasan/LPJ/Realisasi tetap tertaut ke detail gedung asal.
## 22 Desember 2026 — Audit Keamanan Route

- Seluruh 282 route diperiksa perlindungannya (sesi, CSRF, akses
  menu per peran, penjaga peran aksi sensitif, isolasi sekolah);
  rincian di `docs/Audit_Keamanan_Route.md`. Perbaikan: endpoint
  segmen lama hasil penggabungan tab (belum-bernomor, negosiasi,
  validasi-harga, acuan, sisa-bahan, spj-bulanan) kini mengikuti
  penolakan menu induknya; kosongkan Master Upah dan Master
  Penyedia khusus admin; seluruh aksi impor khusus operator/admin.

## 22 Desember 2026 — BOQ Semua Gedung Digabung per Pekerjaan Kembar

- Tab BOQ Pekerjaan menu Semua Gedung menggabungkan pekerjaan yang
  Bab, nama, kode analisa, dan satuannya sama di beberapa gedung
  menjadi satu baris: kolom Gedung menampilkan lencana jumlah
  gedung + nama dan volume tiap gedung, Volume Berjalan dan Jumlah
  Berjalan dijumlahkan, harga berjalan yang berbeda antar gedung
  tampil sebagai rentang. Tombol Detail pada baris gabungan membuka
  kebutuhan bahan dan tenaga kerja gabungan semua gedung (komponen
  dijumlah per nama+satuan, koefisien/harga beda ditandai, kontribusi
  volume per gedung terbaca di kepala modal). Baris tanpa kembaran
  dan BOQ gedung asal tidak berubah; total halaman tidak berubah.

## 22 Desember 2026 — Perbaikan Harga Berformat Ribuan

- Harga berformat ribuan tidak lagi terpotong saat disimpan:
  mengubah harga rincian SPK dari 200 menjadi 200.000 kini tersimpan
  200.000 (sebelumnya kembali 200 karena input ber-atribut `form=`
  di luar elemen form melewati pembersihan `uang.js` dan server
  membaca `(int) "200.000"`). Parser bersama `angkaIndo()`/
  `uangIndo()` menerima "200.000", "200.000,00", dan "Rp 200.000";
  semua simpan harga/tarif/nilai (rincian SPK, Master Bahan,
  kelengkapan, survei, negosiasi, invoice, validasi harga) memakai
  parser itu, bukan cast mentah.

## 22 Desember 2026 — Lebar Kolom Cetak Buku Material

- Tabel Rincian Mutasi per Bahan dan Ringkasan Saldo Akhir laporan
  cetak Buku Material berlebar kolom tetap proporsional
  (`table-layout: fixed` + colgroup): No sempit, Tanggal dan Dokumen
  pas satu baris, Masuk/Keluar/Sisa sama lebar rata kanan,
  Keterangan paling lebar membungkus rapi. Angka tidak berubah.

## 22 Desember 2026 — Cetak Buku Material Mudah Dipahami

- Laporan cetak Buku Material didesain ulang: kepala berisi periode
  transaksi dan tanggal cetak, Ringkasan Saldo Akhir per Bahan
  (Total Masuk, Total Keluar, Sisa Akhir; bahan habis ditandai),
  rincian mutasi per bahan dengan satuan sekali di kepala kelompok,
  kolom Dokumen berlabel BAST untuk masuk (keterangan SPK dan
  penyedia) dan BPB untuk keluar (keterangan dan gedung tujuan),
  subtotal tiap bahan, catatan definisi BAST/BPB/SPK, nomor halaman,
  dan tanda tangan sejajar ber-tempat/tanggal. Angka stok tidak
  berubah.

## 22 Desember 2026 — Tombol Detail BOQ Semua Gedung

- **Tombol Detail berikon mata** di kolom Aksi tiap baris tab BOQ
  Pekerjaan menu Semua Gedung — dan tombol yang sama di BOQ gedung
  asal — membuka modal hanya-baca rincian kebutuhan bahan dan tenaga
  kerja pekerjaan itu: kepala gedung/bab/pekerjaan/kode analisa/volume
  berjalan, tab Bahan | Tenaga Kerja (tab Alat hanya bila ada komponen
  alat) berisi koefisien AHSP, kebutuhan total (volume berjalan ×
  koefisien), satuan, harga satuan, dan jumlah, ditutup total bahan,
  total tenaga kerja, dan total analisa yang dicocokkan dengan harga
  berjalan pekerjaan (selisih harga BA Revisi/pembulatan dinyatakan).
  Pekerjaan tanpa komponen AHSP tampil kosong berpanduan. Data dari
  komponen analisa pekerjaan itu, terisolasi sekolah aktif (Semua
  Gedung: gedung didanai saja); klik latar tidak menutup modal.

## 13 Desember 2026 — Menu Semua Gedung

- **Semua Gedung** tepat di bawah Kelola Gedung: halaman hanya-baca
  akumulasi gedung **didanai** sekolah aktif ber-tab Ringkasan, BOQ
  Pekerjaan, Kebutuhan Bahan, Kebutuhan Upah, Realisasi, dan LPJ
  Gabungan. Total = jumlah baris per gedung didanai (nilai BOQ dari
  `gedung.nilai_boq` beku, persen fisik gabungan dari realisasi
  gabungan), rincian per gedung tetap terlihat dan tertaut ke gedung
  asal; gedung tidak didanai/sekolah lain tidak ikut. Hak akses
  mengikuti kunci `gedung`.

## 13 Desember 2026 — Penyederhanaan Material Paket 3 (Validasi Harga)

- **Validasi Harga satu daftar gabungan**: semua kode bermasalah
  (beda antar pekerjaan dan/atau beda kalkulasi komponen) satu
  baris satu kode di tab Master Bahan, chip saring Semua/Beda
  antar/Beda kalkulasi + pencarian, ringkasan diperiksa/perlu
  disamakan/sudah sama; dua panel lama yang tumpang tindih hilang.
- **Harga sekarang vs acuan per baris**: nilai yang dipakai
  pekerjaan (× jumlah, merah menyimpang/hijau sudah acuan)
  berhadapan Harga Acuan Disarankan (kalkulasi komponen, atau
  harga terbanyak bila tanpa kalkulasi; Harsat RAB sebagai
  pertimbangan) + selisih pekerjaan dan nilai bila disamakan.
- **Samakan massal bercentang**: bilah ringkasan terpilih
  (kode/pekerjaan/total selisih nilai), Pilih Semua yang tampil,
  konfirmasi menyebut jumlah + total selisih; transaksional,
  audit per kode, kode tak dicentang tidak berubah, acuan
  dihitung ulang di server. Harga Rp 0 tidak pernah jadi acuan
  disarankan — hanya lewat menu Harga Lain berkonfirmasi
  eksplisit. Peran operator/admin dan harga BA Revisi disahkan
  tidak disentuh, seperti sebelumnya.

## 13 Desember 2026 — Penyederhanaan Belanja Paket 3

- **Register SPK saring tahap rantai**: chip Semua/Belum BAP/Belum
  BAST/Belum Invoice/Belum Bayar/Selesai/Batal berjumlah; tahap =
  bolongan pertama rantai (helper `tahapRantaiSpk()`), saring server
  sehingga cari/paginasi/CSV konsisten; lencana tahap di kolom Status.
  Urutan bawaan tabel: Aktif, Menunggu Bayar, Selesai, Batal; dalam
  kelompok nomor naik (klik header manual tetap bisa mengubah).
- **Dokumen (BAP & BAST) daftar kerja**: Perlu dilengkapi (beralasan)
  di atas beraksi Buat/Ubah/Cetak langsung, Sudah lengkap terlipat di
  bawah; hapus dokumen salah buat tetap bisa sebelum tertaut invoice
  (BAP ber-BAST: hapus BAST dulu); sel tidak lagi meluber.
- **Detail SPK chip aksi kepala**: Bayar (ke tab Jurnal, invoice
  terpilih) + Dokumen Buat/Ubah/Cetak BAP/BAST/Invoice mengikuti
  tahap sebenarnya, modal/endpoint yang sama dengan panel.
- **Invoice + Jurnal dua tab satu halaman** (Register Invoice |
  Jurnal Pembayaran); rute lama `/invoice/jurnal` redirect ke tab
  Jurnal dengan `invoice=` diteruskan, sidebar satu item, breadcrumb
  induk, hak akses lama `jurnal` tetap membuka induk `invoice`
  (katalog keluar, warisan induk ATAU kunci lama). Endpoint POST
  jurnal dan semua penjaga (urutan rantai, nomor server, Bulan
  Terbuka) tidak berubah.

## 13 Desember 2026 — Penyederhanaan Keuangan Paket 3

- **Workspace Keuangan**: strip saldo Bank/Tunai/Total berlabel
  **neto kas** + Belum Bergerak **bruto** dan keterangan bruto vs
  neto (upah bruto − PPh 21 = bersih keluar kas); panel **Perlu
  Tindak Lanjut** beraksi langsung terwarisi — Catat Bayar invoice
  tertua, Setor per kewajiban, Catat Penerimaan per tahap kurang,
  Tutup Buku bila Bulan Terbuka sudah lewat; kosong = Semua beres.
- **Buku Kas KPI ringkas per tab** BKU/Bank/Tunai/Pajak/SPJ
  (saldo awal, masuk/keluar bruto, saldo akhir neto) + aksi
  kontekstual tab Bank/Tunai/Pajak; **kronologi baris tanggal lalu
  urutan pencatatan** dengan saldo berjalan mengikuti tampilan
  (snapshot bulan tertutup tidak diurut ulang).
- **Setor pajak multi-jenis sekali jalan**: satu form beberapa
  baris jenis/masa/jumlah, Kode Billing/NTPN per baris (NTPN sama
  boleh), transaksional semua/batal, kewajiban terhitung ulang;
  penjaga Bulan Terbuka, lantai kronologi (juga setor tunggal),
  saldo bank tidak minus, snapshot SPJ utuh.

## 13 Desember 2026 — Penyederhanaan Material Paket 1+2

- **Penjaga Buku Material satu kotak ringkas** Sumber/Peruntukan/
  Stok (+ sisa kebutuhan) dengan daftar peruntukan penuh di
  lipatan, di form Catat tunggal dan Keluar Massal; peringatan
  merah, konfirmasi eksplisit (mengulang ringkasan sumber/
  peruntukan), dan audit server tetap. Pengulangan baris info/
  rekomendasi dihapus; pengantar Massal satu baris + info.
- **Satu aturan tanggal bawaan Material + label asal**: Catat dan
  Massal mulai hari ini, bahan (pertama) dipilih → rekomendasi
  bulan masuk, ubahan manual tidak ditimpa; kuning di luar bulan
  masuk tetap tidak memblokir.
- **Master Bahan**: kode otomatis jadi label chip (server
  menetapkan bila kosong), tarif analisa ringkas per kelompok
  tarif+satuan dengan rincian per gedung di lipatan, tombol Ubah
  lengket kanan, satu pencarian (global topbar disembunyikan di
  halaman ini; panel Kelengkapan/Upah tanpa cari sendiri).
- **Sisa Bahan dua blok** Pengadaan (Qty RAB/Masuk SPK/**Belum
  Masuk SPK**, juga di ekspor Laporan) vs Gudang (Stok), ringkasan
  status bisa-klik-saring, nama bahan membuka Master Bahan
  tersaring kodenya, sakelar bahan tanpa kebutuhan berhitungan.
- **Kosongkan** Master Bahan/Upah dan Buku Material pindah ke
  panel lipat **Pengelolaan data — Zona bahaya**; modal Kebutuhan
  Gedung terbaca tema gelap (zebra/Total/Mengerti) + stok di
  kepala + tombol Keluar Sisa berjumlah.
- **Buku Material**: bilah ringkasan+aksi di atas, tabel utama
  langsung terlihat, panel Kebutuhan/Rekap lipat di bawah
  (Keluar Sisa juga dari panel Kebutuhan, label "SPK … ·
  kebutuhan" jujur, tombol Keluar berlabel), urutan isian
  Bahan→Gedung→Jumlah, tombol **Isi sisa kebutuhan** di form
  Catat. Validasi Harga gabungan/massal (Paket 3) belum
  dikerjakan; angka/logika stok/FIFO/isolasi/peran tidak berubah.

## 13 Desember 2026 — Penyederhanaan Keuangan Paket 1+2

- **Satu aturan tanggal bawaan form Keuangan** (Penerimaan, Kas/
  Tarik Tunai, Setor, Upah) + label asal: hari ini bila di Bulan
  Terbuka, selain itu pencatatan terakhir di Bulan Terbuka;
  rentang pemilih Upah selalu sah walau lantai melewati Bulan
  Terbuka.
- **Setor per baris kewajiban** terwarisi jenis/masa/jumlah, masa
  jadi pemilih kewajiban (bukan teks bebas; Lanjutan berpemilih
  bulan untuk setoran di luar daftar); **Catat per tahap
  penerimaan** terwarisi tahap tersisa + kekurangan + kanal
  terakhir.
- Panel catat/tabel buku terbuka bawaan, **Tutup Buku terlipat**;
  cacat render tab SPJ diperbaiki (keadaan kosong tanpa bulan
  kalender); **Kosongkan/Buka Kembali** ke zona bahaya terlipat;
  tanda kotor hanya dari ketikan user; **No. Bukti sementara**
  berlabel sementara sampai snapshot beku.
- **Pratinjau bruto/pungut/bersih + saldo kanal** pada modal
  Upah/Setor/Kas/Tarik Tunai/Penerimaan; **Tutup Buku terpandu**
  selisih langsung + konfirmasi saldo akhir sesudah bunga/pajak
  bunga/biaya bank otomatis.
- Penjaga tidak berubah: Bulan Terbuka berurutan, lantai tanggal,
  saldo kanal tidak minus, masa pajak, snapshot SPJ beku, buka
  kembali admin beralasan, peran + audit + isolasi sekolah.

## 13 Desember 2026 — Penyederhanaan Belanja Paket 2 (pemangkasan langkah)

- **SPK Baru 4 isian inti** (Penyedia ketik-cari, Paket Pekerjaan,
  Gedung Tujuan, Tanggal SPK) + chip nomor; Penyedia Baru,
  penandatangan, tanggal mulai/selesai, dan koreksi nomor di
  lipatan **Lanjutan**; Nama Penerima hanya tampil untuk penyedia
  Masyarakat. **Simpan & Isi Rincian** langsung membuka Detail SPK
  dengan modal Tambah Baris siap.
- **Tambah Baris: Simpan & Tambah Lagi** (modal terbuka kembali,
  PPN mengikuti baris sebelumnya) + chip satuan/sisa kebutuhan/
  harga acuan beserta sumbernya dan total baris hidup.
- **Belum Bernomor pasang massal per kelompok**: satu SPK tujuan
  berlabel lengkap, centang/pilih semua hasil saring, konfirmasi
  jumlah + total + nilai SPK sebelum→sesudah; penjaga server
  kepemilikan sekolah, SPK Batal, rincian terkunci, beda gedung
  wajib konfirmasi, transaksi + audit.
- **Survei/Negosiasi**: bilah Simpan lengket + chip saring +
  penanda kotor/peringatan belum disimpan + termurah/hemat hidup
  + **Simpan & Lanjut Negosiasi / Buat SPK**; keadaan kosong
  Negosiasi menaut ke Survei.
- **Invoice: Simpan & Catat Bayar** berantai ke modal Jurnal
  terisi invoice baru + pratinjau bruto→neto.

## 13 Desember 2026 — Penyederhanaan Belanja Paket 1 (keselamatan & kejelasan)

- **Buat BAP/BAST membuka modal terisi awal** (nomor surat label
  otomatis, tanggal bawaan berlabel asal, pemeriksa, kondisi/
  spesifikasi semua item, centang sekalian BAST) — dokumen resmi
  tercipta saat modal disimpan, bukan dari satu klik. **Hapus
  BAP/BAST** tersedia sebelum tertaut invoice (audit; nomor urut
  tidak dipakai ulang).
- Helper modal global: tombol **Batal abu** (tidak lagi biru primer
  sama dengan Simpan), isian modal **tema gelap terbaca**, field
  chip nomor otomatis + lipatan Lanjutan + tombol kirim kedua;
  klik latar tetap tidak menutup modal.
- **Satu aturan tanggal bawaan** form Belanja (warisan tahap
  sebelumnya di Bulan Terbuka → hari ini → awal Bulan Terbuka,
  lantai dijepit) dengan label asal tanggal.
- Invoice: SPK pertama + daftar **alasan tidak layak**, tanggal
  bawaan sah, Status satu opsi dicabut, label **bruto**; Jurnal:
  `?invoice=` langsung membuka modal terpilih (alasan tampil bila
  tidak layak) + **pratinjau bruto/DPP/PPN/PPh/neto** dan saldo
  kanal; label **Neto Dibayar**.
- **Kosongkan/Hapus Terpilih** Register SPK, Invoice, Survei, dan
  Negosiasi pindah ke **zona bahaya terlipat**.

## 13 Desember 2026 — Keluar Massal, penjaga peruntukan, klik latar tidak menutup modal

- Buku Material: **Keluar Massal** (gedung+tanggal sekali, baris
  bahan dinamis, simpan transaksional — satu baris gagal semua
  batal), **penjaga sumber/peruntukan** per baris pada form
  tunggal dan massal (sumber BAST/SPK FIFO + peruntukan gedung;
  peringatan merah wajib konfirmasi eksplisit dan tercatat di
  Jejak Audit), tombol **Keluar Sisa** pada modal Kebutuhan
  Gedung (jumlah min(sisa kebutuhan, stok)), dan lencana
  **Stok menipis/habis** pada tabel utama.
- Klik latar/backdrop tidak lagi menutup modal apa pun di seluruh
  aplikasi; tutup hanya tombol Batal/Tutup/Mengerti dan Escape.

## 13 Desember 2026 — Perbaikan pemilih tanggal modal Jurnal

- Sel kalender tidak lagi tumpah keluar panel: tombol kalender
  dikecualikan dari aturan tombol global presisi label dan tombol
  nonaktif blanket; kisi 7 kolom sejajar header hari, tanggal
  nonaktif pudar transparan, terpilih biru solid.
- Panel kalender membuka ke sisi beruang lebih lega (ke atas bila
  ruang bawah modal tidak muat) dan tetap di dalam layar.
- Ikon tombol kalender kontras (permukaan terang + ikon aksen,
  varian gelap terang); petunjuk field dan baris info modal form
  rata kiri sejajar field.
- Label invoice bertanggal disamakan dd/mm/yyyy
  (`0001 (18/05/2026)`) di seluruh aplikasi.

## 13 Desember 2026 — Penyelarasan tombol aksi: satu ikon, label singkat, warna per jenis aksi

- Semua tombol/link aksi di seluruh halaman kini memakai tepat
  satu ikon `ikonSvg()` (10 ikon baru: simpan, hapus, silang,
  kembali, unggah, centang, uang, kalender, salin, kunci) dan
  label singkat 1–3 kata; karakter +/panah/emoji di label dibuang
  (ikon ganda), label panjang dipangkas dengan penjelasan pindah
  ke title (mis. Cetak SPJ Lengkap, Simpan & Ulangi, Samakan
  Semua, Simpan Perubahan menjadi Simpan di semua modal).
- Warna mengikuti jenis aksi, sama di mana pun aksi itu muncul:
  primer biru = Simpan/Tambah/Buat/Catat/Bayar/Setujui/Samakan/
  Sinkronkan; abu = Ubah/Cetak/Lihat/Detail/Rincian/Buka/Kembali/
  Batal/Impor/Unggah/Aktifkan/navigasi modul; hijau ekspor =
  Unduh/Ekspor/Excel/Render; merah garis tepi = Hapus/Hapus
  Terpilih/Kosongkan/Batalkan; merah solid hanya konfirmasi final
  Ya, Hapus/Ya, Batalkan. Tombol cetak dokumen yang dulu pil
  berwarna per jenis (biru/hijau/ungu) menjadi abu seragam, dan
  CSS matinya dicabut. Kaki form modal, modal konfirmasi/sesi,
  dan tombol CSV paginasi mengikuti peta yang sama.
- Pengecualian hierarki tahap berlabel beda: Buat BAP/BAST jalur
  bertahap abu vs Buat BAP+BAST+Invoice Sekaligus primer; Batal
  menutup modal abu vs Batalkan SPK garis tepi di zona bahaya.
  Endpoint, nama field, konfirmasi, dan perilaku klik tidak
  berubah.

## 13 Desember 2026 — Pemilih tanggal dd/mm/yyyy buatan sendiri

- Semua input tanggal kini memakai komponen `public/assets/tanggal.js`
  (tanpa dependensi eksternal, jalan offline): tampilan selalu
  **dd/mm/yyyy** — ketik 8 digit dengan garis miring otomatis atau
  pilih dari popup kalender berbahasa Indonesia (navigasi bulan/
  tahun, hari ini dan tanggal terpilih ditandai, tanggal di luar
  min/max nonaktif) — tidak lagi mengikuti pola locale peramban
  yang bisa kembali mm/dd/yyyy.
- Kontrak nilai tidak berubah: input asli `type=date` tetap di DOM
  bernilai ISO yyyy-mm-dd (name/id/min/max/required sama), tampilan
  adalah pendamping tanpa name; memilih/mengetik mengeset nilai
  asli + peristiwa input/change, dan nilai yang diubah JS lain,
  form.reset(), maupun pemulihan cache peramban menyinkronkan
  tampilan. Ketikan tidak sah/di luar rentang ditandai dan tidak
  terkirim. Mekanisme lama (teks dd-mm-yyyy + pemilih bawaan
  peramban tersembunyi) dicabut dari skrip layout; JS modul yang
  dulu mengonversi dd-mm-yyyy (Jurnal Pembayaran, Buku Material,
  form modal) kini membaca/menulis ISO apa adanya.

## 13 Desember 2026 — Informasi SPK dua kolom

- Panel Ringkasan detail SPK: fakta kepala SPK kini dua grid —
  grid pertama label, grid kedua nilai — berurutan Tanggal SPK,
  Periode Pelaksanaan, Status, Penyedia, Gedung Tujuan, Nilai
  Paket, dengan titik dua sejajar.

## 13 Desember 2026 — Penjaga sisa peringatan tanggal (pageshow)

- Peringatan kuning tanggal terima barang (detail SPK) dan
  rekomendasi tanggal keluar (Buku Material) kini diperiksa ulang
  pada peristiwa `pageshow`, sehingga halaman yang dipulihkan
  browser dari cache (bfcache) dengan nilai input yang sudah
  berubah tidak lagi menyisakan peringatan yang keliru.

## 13 Desember 2026 — Analisis GUI detail SPK: kerapian, kemudahan, efisiensi, fungsi (semua temuan)

- **Stepper Progres**: label tahap kini di bawah bulatan dan garis
  penghubung hanya sebaris bulatan — tidak lagi melintasi/mencoret
  label; tautan tahap seragam berawalan "Lihat" (termasuk
  "Lihat pembayaran").
- **Penunjuk langkah berikutnya** satu baris di panel Ringkasan
  (lengkapi penyedia → tambah baris → buat BAP → BAST → Invoice →
  catat pembayaran → selesai) dengan satu tombol menuju tempat
  mengerjakannya; Ringkasan berkisi tiga kolom seimbang, status
  satu lencana utuh ("Aktif · menunggu BAP"), sublabel beda
  **Cetak Penyedia** (tanpa pekerja & peruntukan; nonaktif +
  keterangan "isi penyedia dulu" bila penyedia belum diisi) vs
  **Cetak Pengingat** (lengkap, untuk internal).
- **Panel BAP/BAST/Invoice dua jalur berjudul jelas**: subkartu
  **Jalur bertahap** (pemeriksaan/serah terima/penagihan tidak
  bersamaan) dan **Jalur sekaligus** (diterima, diperiksa, ditagih
  hari yang sama; primer tetap Buat BAP+BAST+Invoice Sekaligus,
  tombolnya sejajar kotak input tanggal terima); formulir
  sekaligus tidak lagi berada di subkartu Invoice, dan subkartu
  Invoice hanya tampil pada tahapnya (ada BAST/invoice). Tanggal
  terima bawaan tidak lebih awal dari tanggal SPK (tanggal SPK
  bila di dalam Bulan Terbuka, selain itu awal Bulan Terbuka),
  sehingga peringatan kuning tidak tampil sebelum pengguna
  memilih tanggal sendiri. Label cetak menjadi **Cetak SPJ
  (Surat Pertanggungjawaban) Lengkap**.
- **Baris Barang**: tambah baris lewat **formulir modal** (tombol
  **+ Tambah Baris** primer; Bahan combobox ketik-cari, Qty/Harga
  rata kanan, Kena PPN checkbox, catatan harga acuan; endpoint
  dan perilaku simpan sama), baris tabel tampil ringkas dengan
  **mode edit per baris** (Ubah membuka input qty/harga/PPN +
  Simpan/Batal di baris itu), kolom Kode hanya tampil bila ada
  baris berkode, Hapus baris merah garis tepi.
- **Perapian lain**: panah tautan ceklis menjadi ↑ (panel BAP di
  atas ceklis), ceklis tanpa kotak cari/Ekspor CSV/paginasi
  dengan kolom proporsional, total tabel Tenaga sejajar kolomnya
  dan keterangan identik ditampilkan sekali di bawah tabel,
  Ketentuan Juknis (Petunjuk Teknis) menjadi daftar poin,
  singkatan OH/SPJ/Juknis/pagu diperluas pada pemakaian pertama,
  target ikon "?" minimal 32px + bantuan "?" di panel Baris
  Barang dan Ketentuan Juknis, nama sekolah di sidebar
  membungkus tidak terpotong elipsis. **Keadaan lipat panel
  Peruntukan dan Ketentuan Juknis diatur ulang sekali** (id lipat
  baru) agar bawaan terlipat berlaku lagi. Logika bisnis, angka,
  endpoint, dan nama field tidak berubah.

## 13 Desember 2026 — Audit GUI halaman detail SPK (semua usulan)

- **Stepper Progres SPK**: lima tahap horizontal berstatus visual
  (selesai bercentang, tahap kini tersorot, menunggu abu) menggantikan
  daftar vertikal; akar masalah render vertikalnya adalah
  `public/assets/tailwind.css` hasil build lama yang belum memuat
  `md:grid-cols-5` (juga `gap-2`, `gap-x-5`, `gap-y-2`,
  `md:grid-cols-3`) — utilitas yang hilang ditambahkan dan sumber
  build `input.css` kini tersimpan di repo agar rebuild reproduksibel.
- **Satu aksi utama per keadaan** di panel BAP/BAST/Invoice: belum
  ada BAP primernya **Buat BAP+BAST+Invoice Sekaligus** (+ Buat BAP
  sekunder), ada BAP belum BAST primernya Buat BAST, ada BAST belum
  invoice primernya + Buat Invoice, invoice belum bayar primernya
  Catat Bayar; **Cetak SPJ Lengkap** nonaktif berketerangan sebelum
  ada BAP; baris BAP/BAST berlabel tahap Pemeriksaan/Serah Terima.
- **Urutan panel mengikuti alur**: Ringkasan → Progres → Baris Barang
  (formulir Tambah Baris menyatu di bawah tabel) → Peruntukan →
  Tenaga Kerja → BAP/BAST/Invoice → Ceklis berprogres x/9 di judul →
  Ketentuan Juknis terlipat; **Batalkan SPK** pindah ke zona bahaya
  di akhir halaman, tombol cetak berlabel **Cetak Penyedia** /
  **Cetak Pengingat**.
- Perapian: fragmen subjudul "/ SPK Nomor …" dihilangkan, kotak edit
  qty memakai koma desimal sama seperti tampilan (parser
  `desimalIndo()` sudah menerimanya), peringatan kuning bila tanggal
  terima barang lebih awal dari tanggal SPK, keterangan status
  menampilkan tahap kini (mis. "menunggu BAP"), judul Peruntukan
  berlabel (kosong) dan terlipat bila kosong, kotak cari + Ekspor
  CSV tenaga hanya tampil bila baris > 10. Logika, angka, endpoint,
  dan nama field tidak berubah.

## 13 Desember 2026 — Perbaikan migrasi 000041: errno 121

- Migrasi 000041 gagal di MariaDB dengan errno 121 "Duplicate key
  on write or update" pada tabel `spk`: membuang lalu membuat
  ulang constraint FK bernama sama dalam satu `ALTER TABLE`
  ditolak InnoDB. Perbaikan: `DROP FOREIGN KEY` dan
  `ADD CONSTRAINT` menjadi dua `ALTER` terpisah; migrasi 000042
  sekalian memeriksa nama constraint se-skema sebelum memakai
  nama `{tabel}_{kolom}_fk`. Kegagalan terjadi pada FK pertama
  yang diubah (`spk.penyedia_id`), jadi database belum berubah —
  cukup pull lalu jalankan `php spark migrate` lagi.

## 13 Desember 2026 — Foreign key untuk semua kolom relasi (migrasi 000042)

- **54 kolom relasi yang sebelumnya tanpa FK kini ber-foreign key**
  (permintaan Wilda): total aplikasi menjadi 75 FK pada 41 tabel,
  seluruhnya `ON UPDATE CASCADE`. Kebijakan `ON DELETE`: 20 kolom
  nullable rujukan opsional `SET NULL` (baris anak bertahan tanpa
  rujukan, mis. `kurva_rencana.gedung_id`, `ahsp_acuan.sekolah_id`,
  `analisa_komponen.bahan_id`/`upah_id`, `audit_events`), 34 kolom
  NOT NULL kepemilikan/anak-induk dan `sekolah_id` `CASCADE`
  selaras FK lama; tanpa `RESTRICT` agar jalur hard-delete yang ada
  tetap berjalan. Tiga kolom bukan rujukan tabel
  (`upah_bayar.grup_id`, `audit_events.entitas_id`,
  `tutup_buku_baris.ref_id`) sengaja tetap tanpa FK. Semua tipe
  kolom anak dan `id` rujukannya `INT UNSIGNED` identik, jadi
  tidak ada perubahan tipe. **Perhatian pembersihan yatim:**
  sebelum `ADD CONSTRAINT`, migrasi mengubah rujukan tak valid
  kolom nullable menjadi NULL dan **menghapus permanen** baris
  yatim kolom NOT NULL — cadangkan database sebelum
  `php spark migrate`. Nama constraint eksplisit
  `{tabel}_{kolom}_fk`, guard `information_schema` (idempoten),
  `down()` melepas ke-54 FK. Daftar lengkap diperbarui di
  `docs/Daftar_Foreign_Key.md`; dijaga asersi baru
  `ForeignKeyCascadeTest`. Di mesin pengguna: backup database,
  `php spark migrate`, lalu `composer test`.

## 13 Desember 2026 — Daftar foreign key + ON UPDATE CASCADE (migrasi 000041)

- **Seluruh foreign key aplikasi menjadi `ON UPDATE CASCADE`**
  (permintaan Wilda): inventaris FK dari migrasi 000001–000040
  menemukan 21 FK pada 14 tabel — 16 sudah `ON UPDATE CASCADE`,
  lima masih `ON UPDATE SET NULL` (`spk.penyedia_id`,
  `spk_detail.spk_id`, `spk_detail.bahan_id`, `invoice.bap_id`,
  `invoice.bast_id`) dan diubah migrasi 000041. `ON DELETE` tidak
  diubah (seluruhnya `CASCADE` seperti sekarang; aplikasi memakai
  hapus lunak). Nama constraint dicari lewat `information_schema`
  (nama otomatis Forge tidak diasumsikan), FK yang tidak
  ditemukan/sudah `CASCADE` dilewati, `down()` mengembalikan
  aturan semula. Daftar lengkap beserta keterangan tiap relasi —
  termasuk 57 kolom relasi tanpa FK yang hanya dicatat, tidak
  ditambah constraint-nya — ada di `docs/Daftar_Foreign_Key.md`.
  Dijaga tes Unit baru `ForeignKeyCascadeTest`. Di mesin pengguna:
  `php spark migrate` lalu `composer test`.

## 13 Desember 2026 — Tombol Keluar per baris gedung di modal Kebutuhan Gedung

- **Modal Kebutuhan Gedung Buku Material mendapat tombol Keluar**
  (permintaan Wilda): baris gedung yang sisa kebutuhannya masih
  > 95% (hampir belum terdistribusi) menampilkan tombol Keluar
  yang menutup modal itu lalu membuka modal Catat Barang Keluar
  yang sama dengan bahan + gedung tujuan terpilih (petunjuk
  kebutuhan dan saran jumlah keluar mengikuti mekanisme form
  Catat). Tombol hanya tampil bila bahan masih berstok dan modal
  Catat ada; kolom Aksi hanya dirender bila ada baris yang
  memenuhi syarat, jadi modal tanpa baris memenuhi syarat tampil
  persis seperti sebelumnya. Tanpa migrasi; angka/logika stok
  tidak berubah. Dijaga asersi baru di `TautanMaterialTest`.

## 2 Desember 2026 — Perbaikan impor kedua Kurva S

- **Impor Kurva S kedua (Time Schedule revisi) tidak lagi gagal**
  (atas persetujuan Wilda): `PengimporKurvaS::impor()` kini
  menghidupkan kembali baris `kurva_minggu` bernomor sama yang baru
  dihapus lunak (pola yang sama dengan `Kurva::mingguSimpan`),
  alih-alih insert ulang yang menabrak kunci unik
  `(sekolah_id, minggu_ke)` dari migrasi 000020. `kurva_rencana`
  tidak berubah (merujuk `minggu_ke`, bukan id). Tanpa migrasi.
  Dijaga tes Database baru `ImporKurvaSTest` (impor pertama +
  impor kedua revisi).

## 1 Desember 2026 — Kepala kolom cetak berulang + rowspan Penerimaan BKU + No Bukti rata tengah

- **Kepala kolom tercetak ulang di halaman 2 dan seterusnya**
  (permintaan Wilda): baris kepala kolom semua lembar cetak
  bertabel kini berada di dalam `<thead>` (isi di `<tbody>`), dan
  CSS cetak terpusat di `cetak/_gaya.php` memuat
  `thead { display: table-header-group; }` (+ `tr` tidak terpotong
  antarhalaman). Berlaku untuk BKU, Buku Bank/Kas Tunai/Pajak,
  Buku Material, BAP, BAST, BAST Aset, Daftar Pembayaran Upah,
  Invoice, Laporan Rekap, Laporan Kemajuan, dan SPK Pengingat.
  Dilewati: tabel menyatu SPK Penyedia (satu tabel berbingkai —
  baris kepalanya di tengah dokumen, tidak bisa jadi thead tanpa
  memindahkannya), serta tabel label-nilai tanpa kepala kolom
  (BA Revisi, Laporan Akhir, Kuitansi, Papan Nama, tabel identitas).
- **Kepala kolom rata tengah + latar abu tipis**: `thead th`
  terpusat di `_gaya.php` (`text-align: center; background: #e4e4e4`
  + `print-color-adjust: exact` agar ikut tercetak dan tetap
  terbaca hitam-putih). Kepala dengan gaya inline sendiri
  (mis. rata kiri di Laporan) tidak berubah.
- **Cetak BKU: sisi Penerimaan memakai rowspan** (permintaan
  Wilda): bila uraian penerimaan pada suatu baris tidak kosong,
  sel-sel sisi Penerimaan direntangkan menutupi baris utama +
  baris-baris rincian pengeluaran di bawahnya
  (rowspan = 1 + jumlah baris rincian), sehingga tidak ada baris
  kosong/jeda di sisi Penerimaan. Uraian kosong/tidak ada baris
  penerimaan berperilaku seperti sebelumnya. Jumlah terhitung,
  total, dan saldo tidak berubah — hanya struktur sel.
- **Kolom No. Bukti rata tengah** pada cetakan BKU (kedua sisi)
  dan Buku Bank/Kas Tunai/Pajak — kepala dan sel isi
  (`class="tengah"` di `_gaya.php`).

## 1 Desember 2026 — Koreksi uraian belanja manual + sub-jumlah rincian BKU ke kolom Jml

- **Koreksi atas entri di bawah ini** (Wilda mengoreksi maksudnya
  hari yang sama): rincian barang yang dibeli pada cetakan buku kas
  **tidak boleh dihilangkan** — sub-baris "Membeli …" kembali selalu
  tampil seperti sebelum batch sebelumnya. Yang berubah adalah
  **uraiannya**: bila pengguna menginputkan keterangan/uraian
  manual, uraian baris pembayaran di Buku Kas (layar + cetakan)
  menampilkan **teks manual itu saja** — "Pembayaran Invoice 0001
  (08-05-2026) (SPK 010) · Dibayar pembelian kayu untuk bowplank"
  cukup menjadi "Dibayar pembelian kayu untuk bowplank"
  (`BaseController::uraianBayarInvoice()`, dipakai
  `gabungBukuKas()`; deteksi manual tetap
  `keteranganBayarManual()`). Keterangan kosong/persis isian
  otomatis memakai uraian berawalan seperti sebelumnya. Uraian
  snapshot bulan tertutup yang sudah tersimpan tidak ditulis ulang.
  Hanya teks uraian — jumlah terhitung, saldo, dan total tidak
  berubah. Tes unit `testUraianBayarInvoice` ditambahkan.
- **Sub-jumlah rincian cetakan BKU pindah ke kolom Jml**: pada
  cetakan Buku Kas Umum dua sisi, sub-jumlah baris rincian belanja
  ("Membeli …") dan rincian upah kini diletakkan di kolom **Jml**
  sisi Pengeluaran; kolom **Jumlah** baris rincian dikosongkan.
  Baris utama tidak berubah. Buku Bank/Kas Tunai/Pajak tidak punya
  kolom Jml terpisah sehingga tidak berubah. (Perubahan ini sempat
  dibuat pada struktur berkas lama, lalu diterapkan ulang pada
  partial baru `_buku_kas_bku.php` sesudah restrukturisasi rekan.)

## 1 Desember 2026 — Uraian belanja manual menyembunyikan rincian otomatis buku kas

- Keputusan Wilda: bila pengguna menginputkan **uraian belanja
  manual** (keterangan pembayaran yang ditulis/diubah sendiri, bukan
  isian otomatis ringkasan isi invoice), **uraian belanja otomatis
  disembunyikan** — pada **cetakan buku kas** sub-baris rincian
  "Membeli …" tidak lagi ditampilkan untuk baris pembayaran itu;
  barisnya hanya menampilkan uraian manual pada uraiannya. Di layar
  Buku Kas uraian memang hanya memuat keterangan tersimpan, sehingga
  uraian manual tampil apa adanya seperti sebelumnya.
- Pembeda manual vs otomatis: `pembayaran.keterangan` tersimpan
  dibandingkan dengan ringkasan isi invoice dari helper yang sama
  dengan isian otomatis Catat Bayar
  (`BaseController::keteranganBayarManual()`); keterangan kosong
  atau persis ringkasan otomatis berperilaku seperti semula
  (rincian tampil). Baris pembayaran tetap terbaca sesudah bulan
  ditutup, sehingga aturan yang sama berlaku pada cetakan bulan
  tertutup; uraian snapshot yang sudah tersimpan tidak ditulis
  ulang. Hanya tampilan uraian — jumlah terhitung, saldo, total,
  dan pernyataan penutupan tidak berubah. Tes unit
  `testKeteranganBayarManual` ditambahkan.

## 1 Desember 2026 — Buku Material gabungan per bahan + isi invoice di Jurnal/Buku Kas

- Keputusan Wilda: tabel utama **Buku Material** kini **gabungan per
  bahan** (Bahan | Masuk total penerimaan BAST | Keluar total catatan
  manual | Sisa Stok) dari buku besar yang sama — hitungan stok tidak
  berubah. Tombol **Rincian** per baris bahan membuka baris rincian
  (pola baris-detail Tabel Standar) berisi **sumber masuk per BAST**
  (No. BAST, tanggal, SPK, qty) dan **daftar keluar** bahan itu;
  tombol **Ubah/Hapus** catatan keluar manual dan kotak centang
  **Hapus Terpilih** tinggal di daftar keluar tersebut (centang
  "Pilih semua" pindah ke bilah alat, hanya mencentang baris yang
  terlihat). Baris masuk dari BAST tetap tanpa Ubah/Hapus.
- Tombol **ikon saja** per baris bahan (ikon keluar, tooltip persis
  "Catat Material Keluar") membuka modal Catat Barang Keluar yang
  sama dengan bahan itu terpilih; nonaktif bila sisa stok bahan
  habis. Tombol "+ Catat Barang Keluar" di panel atas tetap ada.
  Cetak Buku Material (format 2.8) tidak berubah.
- **Tooltip isi invoice** pada kolom Invoice di Jurnal Pembayaran:
  rincian barang SPK invoice itu ("Membeli {qty} {satuan} {nama}
  @{harga} = {total}" per baris) dari helper bersama baru
  `BaseController::rincianBelanjaPerInvoice()` — sumber yang sama
  dengan rincian cetakan buku kas (`BukuKas::rincianBelanjaInvoice()`
  kini mendelegasikan ke sana). Invoice tanpa rincian menampilkan
  keterangan SPK/nilai yang tersedia.
- **Keterangan isi invoice masuk pencatatan Buku Kas**: isian
  keterangan modal Catat Pembayaran terisi otomatis ringkasan isi
  invoice saat invoice dipilih (ketikan pengguna tidak ditimpa), dan
  server mengisi bawaan yang sama bila keterangan dikosongkan saat
  Catat Bayar; uraian baris pembayaran invoice di Buku Kas kini
  memuat keterangan pembayaran itu. Hanya teks uraian/keterangan —
  jumlah terhitung, saldo, dan snapshot bulan tertutup tidak berubah.
  Tes unit `testIsiInvoice` ditambahkan.

## 1 Desember 2026 — Format tampilan: invoice 0001 (tgl), SPK 001, tanpa awalan Rp

- Keputusan Wilda: **nomor invoice** kini tampil 4 digit berawalan nol
  diikuti tanggal invoice dalam kurung — `0001 (18-05-2026)` — lewat
  helper baru `fmtInvoice()` di `app/Common.php` (tanpa tanggal tampil
  nomornya saja `0001`). Diterapkan di register invoice (kolom No.),
  jurnal pembayaran (kolom Invoice, pilihan invoice, info modal ubah),
  info modal ubah buku kas, panel BAP/BAST pada detail SPK, peringatan
  dashboard, serta uraian buku kas "Pembayaran/Pungut … Invoice …"
  dan uraian peringatan invoice di dashboard. Kolom Invoice jurnal
  tidak lagi menampilkan No. Invoice Toko (tetap ada di register).
  Nomor surat lengkap pada cetakan (422/INV/001/tahun) tidak berubah.
- **Nomor SPK** kini tampil 3 digit berawalan nol (`001`, `002`, …)
  lewat helper baru `fmtSpk()` di semua titik tampil: daftar SPK,
  breadcrumb & ringkasan detail, daftar dokumen + judul modal ubah
  BAP/BAST, register & jurnal invoice, pilihan SPK pada form invoice,
  lencana SPK Biaya Non-Gedung, dashboard, laporan, cetakan laporan,
  pesan/audit pembuatan SPK, keterangan material masuk, dan uraian
  buku kas. Nomor surat lengkap (422/SPK/001/tahun) memang sudah
  3 digit dan tidak berubah. Data tersimpan tetap integer.
- **Awalan "Rp" dihilangkan** dari semua tampilan nominal: `rp()` di
  `app/Common.php` dan `BaseController::rp()` kini hanya mengembalikan
  angka terformat (`5.600.000`), dan literal "Rp" yang ditulis langsung
  di view/cetakan/JS/pesan aplikasi ikut dihilangkan (termasuk nilai
  penanda `*_RP` pada template laporan dan rincian "@{harga}" buku
  kas). Label satuan kepala kolom `(Rp)`/`(Rp.)` adalah label kolom,
  bukan awalan nominal — dibiarkan apa adanya. Terbilang tidak
  berubah. Hanya format tampilan: tidak ada perubahan data, hitungan,
  validasi, atau migrasi. Tes unit `testRp` dan `UpahGrupTest`
  disesuaikan ke format baru.

## 1 Desember 2026 — Baris Biaya Non-Gedung bisa dipecah ke banyak SPK + kolom sisa

- Keputusan Wilda: satu baris uraian Biaya Non-Gedung kini boleh
  masuk ke **lebih dari satu SPK** (dipecah sebagian-sebagian), dan
  halaman Biaya Non-Gedung menampilkan **sisa yang belum masuk SPK**
  per baris. Satu SPK tetap boleh memuat banyak uraian (satu
  generate = satu SPK untuk semua baris tercentang).
- Sisa dihitung **turunan** tanpa kolom tersimpan: total qty baris
  (volume × periode, periode kosong/0 → 1) dikurangi qty rincian
  SPK aktif yang tertaut (`spk_detail.biaya_lain_id`; SPK terhapus
  lunak/status Batal tidak dihitung, jadi qty pada SPK Batal kembali
  menjadi sisa). Kolom baru **Sudah Masuk SPK** dan **Sisa Belum
  Masuk SPK** (qty + nilai) per baris beserta subtotal nilai per
  kelompok; lencana tautan "SPK {nomor}" di kolom Aksi kini bisa
  lebih dari satu.
- Generate SPK (`BiayaLain::buatSpk`) tidak lagi melewati baris yang
  sudah tertaut — yang dilewati hanya baris yang **sisanya habis**.
  Di samping centang ada isian **qty per baris** (bawaan = sisa qty)
  untuk memecah baris ke beberapa SPK; server menolak seluruh
  generate bila ada qty tidak valid (≤ 0 atau melebihi sisa) dengan
  pesan menyebut barisnya — qty tidak diubah diam-diam. Centang &
  isian dinonaktifkan pada baris yang sisanya habis. Tanpa migrasi.

## 1 Desember 2026 — Ubah catatan keluar Buku Material

- Keputusan Wilda: baris **keluar manual** pada Buku Material kini
  bisa **diubah** lewat tombol **Ubah** di buku besar (modal
  `form_modal` ke endpoint baru `material/perbarui`, balasan
  `balasForm` AJAX seperti form Catat) — field sama persis dengan
  form Catat (tanggal, No. BPB, gedung tujuan, bahan, jumlah
  keluar, keterangan) dan terisi nilai barisnya. Baris masuk
  **Otomatis** dari BAST tidak punya tombol Ubah dan tidak bisa
  dituju endpoint ini (tidak ada barisnya di `buku_material`);
  catatan masuk manual lama (`keluar = 0`) juga ditolak.
- Pilihan bahan pada form ubah memuat **semua bahan aktif**
  (bahan baris yang diubah bisa saja sudah tidak berstok karena
  baris itu sendiri), dengan petunjuk stok yang tersedia untuk
  baris itu (sisa stok + jumlah keluar baris ini bila bahan tidak
  diganti). Penjaga server mengikuti `Material::simpan()` (bahan
  milik sekolah aktif, tanggal wajib, keluar > 0, gedung
  divalidasi; tanpa penjaga peran tambahan dan tanpa aturan Bulan
  Terbuka, sama seperti form Catat) ditambah **penjaga sisa
  kronologis** `Material::sisaMinimumBahan()`: hasil ubahan tidak
  boleh membuat sisa berjalan bahan tujuan negatif pada urutan
  buku besar (atau lebih buruk dari keadaan sebelum diubah untuk
  data lama yang sudah negatif). Perubahan tercatat di Jejak
  Audit (`buku_material`, aksi `ubah`). Sisa stok tetap turunan
  `bukuBesar()` — terhitung ulang otomatis, tanpa kolom sisa
  tersimpan. Tanpa migrasi.

## 1 Desember 2026 — Impersonate user (khusus admin)

- Keputusan Wilda: admin dapat **masuk/bertindak sebagai pengguna
  lain** untuk keperluan bantuan/pengujian lewat tombol
  **Impersonate** pada daftar pengguna di **Manajemen User**
  (konfirmasi dulu, tercatat di Jejak Audit sebagai
  `impersonate-mulai`). Selama aktif, strip emas di semua halaman
  menyatakan "Anda sedang masuk sebagai {nama} — impersonate oleh
  {admin}" dengan tombol **Kembali ke akun saya** yang memulihkan
  sesi admin asli tanpa login ulang (tercatat sebagai
  `impersonate-selesai`).
- Identitas admin asli disimpan di kunci sesi
  `impersonate_admin_*`; identitas sesi beralih ke target sehingga
  **semua penjaga peran bekerja sebagai target** — impersonate
  tidak menaikkan hak melebihi peran target. Larangan: bukan
  admin, akun sendiri, target nonaktif/terhapus, dan berantai
  (impersonate di dalam impersonate) ditolak server lewat
  `BaseController::galatImpersonate()`. Tindakan selama
  impersonate tercatat atas nama target dengan penanda
  `[impersonate oleh {username admin}]` pada keterangan audit.
  Keluar (logout) saat impersonate mengakhiri sesi sepenuhnya.
  Tanpa migrasi.

## 1 Desember 2026 — Tampilan Cetak SPK untuk Penyedia persis contoh resmi (satu tabel menyatu)

- Keputusan Wilda: tampilan **Cetak SPK untuk Penyedia**
  disamakan persis contoh PDF resmi yang ia unggah. Seluruh badan
  dokumen di bawah kop kini **satu tabel berbingkai menyatu**:
  judul **SURAT PERINTAH KERJA (SPK)** + teks Paket Pekerjaan di
  kiri, kepala isian (Nama Satuan Pendidikan, No SPK, Tanggal
  SPK, Tanggal Negosiasi) + kalimat keberlakuan di kanan, baris
  WAKTU PELAKSANAAN/PENYELESAIAN, judul **RINCIAN PEKERJAAN**,
  tabel rincian, baris PPN/Biaya Pengiriman/Asuransi/Total
  Pembayaran, Terbilang, dan **INSTRUKSI KE PENYEDIA** — semua
  dalam satu tabel.
- Tanda tangan menjadi **tiga kolom sejajar** di luar tabel:
  kiri tempat + tanggal SPK (format panjang) lalu **Mengetahui /
  Kepala Sekolah** (nama + NIP), tengah **Dibuat Oleh /
  Pelaksana**, kanan **Penyedia**. Tempat tanda tangan memakai
  kecamatan sekolah ("Kec. …") dengan cadangan kabupaten.
- Hanya tampilan yang berubah: semua angka dan data sama seperti
  sebelumnya (PPN tetap yang terkandung di harga, Total
  Pembayaran = nilai SPK, Pengiriman/Asuransi Rp 0, Tanggal
  Negosiasi tetap "—"), varian **Pengingat tidak berubah**, dan
  `cetakSpj` (memakai varian Penyedia) ikut bertampilan baru.
  Tanpa migrasi.

## 1 Desember 2026 — Pemeriksa Barang satu orang per BAP + Mengetahui Kepala Sekolah pada BAP/BAST (migrasi 000040)

- Keputusan Wilda: **Pemeriksa Barang cukup satu orang dan bisa
  dipilih per BAP**. Formulir BAP (modal Ubah BAP di panel Detail
  SPK dan halaman Dokumen, serta form mandiri) kini punya select
  **Pemeriksa Barang** berisi nama pemeriksa panitia yang terisi
  di Pengaturan (Anggota Pemeriksa 1–3); pilihan tersimpan di
  kolom baru `bap.pemeriksa_barang` (migrasi 000040) dan divalidasi
  server terhadap daftar itu. Kosong = belum dipilih: cetakan
  memakai **pemeriksa pertama** dari Pengaturan seperti
  sebelumnya.
- Cetakan BAP (identitas pemeriksa + tanda tangan PEMERIKSA
  BARANG) dan cetakan BAST (tanda tangan PEMERIKSA BARANG,
  mengikuti pilihan pada BAP tertautnya) kini menampilkan **satu
  orang terpilih itu saja** — daftar tim sampai tiga orang tidak
  lagi dicetak. Blok **Mengetahui, Kepala Sekolah** (nama + NIP
  dari Pengaturan, pola yang sama seperti cetakan SPK) ditambahkan
  pada cetakan BAP dan BAST.
- Aplikasi aman sebelum migrasi 000040 dijalankan: kolom dibaca/
  ditulis dengan penjaga `adaPemeriksaBap()` — pilihan di
  formulir tidak tersimpan sampai kolom ada, cetakan memakai
  pemeriksa pertama. Nilai BAP/BAST/invoice dan rantai
  SPK ≤ BAP ≤ BAST tidak berubah. Sesudah `git pull`, jalankan
  `php spark migrate`.

## 1 Desember 2026 — Cetak buku kas: jumlah rincian sebaris dengan uraian

- Keputusan Wilda: pada cetakan buku kas, setiap item rincian
  belanja maupun rincian upah kini dirender sebagai **baris
  tabel tersendiri** di bawah baris utamanya (uraian di kolom
  Uraian, sub-jumlah di kolom jumlah yang sama seperti
  sebelumnya, sel lain kosong) — sehingga nilai jumlah rincian
  **selalu sebaris persis** dengan uraian pasangannya, termasuk
  bila uraian membungkus dua baris. Pada BKU dua sisi, baris
  rincian sisi pengeluaran membiarkan sisi penerimaan kosong
  dan tidak mengubah pemasangan baris penerimaan/pengeluaran.
  Murni penyajian: redaksi rincian, jumlah terhitung, saldo
  berjalan, total, dan pernyataan penutupan tidak berubah;
  tanpa migrasi.

## 1 Desember 2026 — Cetak buku kas: rincian pembayaran upah pada uraian

- Keputusan Wilda: baris **pembayaran upah** pada cetakan buku
  kas kini menampilkan **rincian upah per jenis tenaga** sebagai
  sub-baris keterangan pada uraian — "Membayar Upah {Jenis}
  {OH} OH @Rp {tarif}" per baris `upah_bayar` anggota transaksi
  (satu transaksi Pekerja+Tukang = dua sub-baris; baris lama
  tanpa grup = satu sub-baris) — dengan jumlah sub-baris
  (bruto {OH × tarif}) sejajar di kolom jumlah (BKU: kolom
  Jumlah sisi pengeluaran; Buku Kas Tunai: kolom
  Kredit/Pengeluaran), cermin pola rincian belanja pada baris
  pembayaran invoice. **Rincian hanya keterangan**: yang
  terhitung tetap baris jurnal pembayaran (netto sesudah PPh
  21) — jumlah baris utama, saldo berjalan, total, dan
  pernyataan penutupan tidak berubah. Baris pungut PPh 21 di
  Buku Pajak tidak diberi rincian. Bulan tertutup ikut
  menampilkan rincian karena snapshot `tutup_buku_baris`
  menyimpan `sumber`/`ref_id` (kunci transaksi upah =
  `grup_id` ?? id baris) — selama baris upahnya masih ada.
  Tanpa migrasi; layar Buku Kas, halaman Pembayaran Upah, dan
  semua perhitungan tidak berubah.

## 1 Desember 2026 — Ringkasan total sisa upah di halaman Pembayaran Upah

- Keputusan Wilda: halaman **Pembayaran Upah** menampilkan
  **ringkasan sisa upah** tingkat sekolah di bagian atas —
  **Total Kebutuhan Upah** (Σ orang-hari × tarif kebutuhan
  upah seluruh gedung didanai dari analisa, sama dengan panel
  "Upah: Kebutuhan vs Dibayar" di LPJ), **Sudah Dibayar**
  (total pembayaran upah tercatat), dan **Sisa Upah**
  (kebutuhan − sudah dibayar; negatif tampil apa adanya).
  Murni tampilan: kontrol pagu tetap memakai pagu total
  anggaran, perhitungan lain tidak berubah; tanpa migrasi.

## 1 Desember 2026 — Cetak buku kas: tanpa kop, landscape, rincian belanja pada uraian

- Keputusan Wilda: cetakan keempat buku kas (BKU, Buku Bank,
  Buku Kas Tunai, Buku Pajak) **tidak lagi memakai kop surat**
  (lembar cetak lain tidak berubah) dan memakai orientasi
  **A4 landscape**; kepala (judul + isian identitas resmi) dan
  footer (blok tanda tangan resmi) tetap seperti format resmi
  4.1/4.2/4.3.
- Baris **pembayaran invoice** pada cetakan menampilkan
  **rincian barang yang dibeli** sebagai sub-baris keterangan
  pada uraian — "Membeli {qty} {satuan} {nama bahan} @Rp
  {harga satuan}" per baris `spk_detail` SPK terkait — dengan
  jumlah sub-baris ({qty × harga satuan}) sejajar di kolom
  jumlah (BKU: kolom Jumlah sisi pengeluaran; Buku Bank/Kas
  Tunai: kolom Kredit/Pengeluaran). **Rincian hanya
  keterangan**: yang terhitung tetap baris jurnal pembayaran —
  jumlah baris utama, saldo berjalan, total, dan pernyataan
  penutupan tidak berubah. Pembayaran sebagian tetap
  menampilkan rincian SPK apa adanya. Baris non-invoice
  (upah, setor, manual, tarik tunai, penerimaan) dan baris
  pungut di Buku Pajak tidak diberi rincian. Bulan tertutup
  ikut menampilkan rincian karena snapshot `tutup_buku_baris`
  menyimpan `sumber`/`ref_id` (nomor urut invoice) — selama
  invoice/SPK/rinciannya masih ada. Tanpa migrasi; layar
  Buku Kas dan semua perhitungan tidak berubah.

## 1 Desember 2026 — Cetak SPK/BAP/BAST persis format resmi 2.5/2.6/2.7

- Keputusan Wilda: cetakan **SPK (varian Penyedia)**, **BAP**, dan
  **BAST** dibuat **persis** mengikuti format resmi 2.5/2.6/2.7
  (struktur, label, urutan, identitas, blok tanda tangan), dengan
  kop surat seperti sekarang dan blok **Mengetahui Kepala Sekolah**
  pada SPK Penyedia tetap dipertahankan. Data tetap terisi dari
  aplikasi. Varian Pengingat SPK tidak berubah; model data
  (migrasi 000039) dan semua perhitungan nilai tidak berubah;
  tanpa migrasi baru.
- **SPK Penyedia (2.5)**: kepala isian kini dua kolom seperti
  berkas resmi — judul **SURAT PERINTAH KERJA (SPK)** dan
  **Paket Pekerjaan** di kiri; **Nama Satuan Pendidikan / No SPK /
  Tanggal SPK / Tanggal Negosiasi** di kanan — diikuti kalimat
  keberlakuan, baris WAKTU PELAKSANAAN/PENYELESAIAN, tabel
  RINCIAN PEKERJAAN, baris PPN (terkandung)/Biaya Pengiriman/
  Asuransi/Total Pembayaran, Terbilang, INSTRUKSI KE PENYEDIA,
  tanda tangan Penyedia + Pelaksana + Mengetahui Kepala Sekolah.
- **BAP (2.6)**: judul **Surat Pemeriksaan** + "No. …", pembuka
  "Pada hari ini …, sesuai dengan:", rujukan **No Surat
  Pemesanan** (= nomor SPK) / Tanggal / Nama Pekerjaan / Tahun,
  identitas pemeriksa (Nama, Jabatan, Nama Satuan Pendidikan,
  Alamat Satuan Pendidikan, No. Telepon — memakai pemeriksa
  pertama), tabel **No | Nama Barang/Jasa | Jumlah | Spesifikasi |
  Kondisi** (kolom Satuan & Keterangan dihilangkan), penutup
  resmi, tanda tangan **PIHAK KEDUA** (Kepala Pelaksana) +
  **PIHAK PERTAMA** (Penyedia) + **PEMERIKSA BARANG** (seluruh
  anggota tim pemeriksa tercantum). Jabatan dan No. Telepon
  pemeriksa tampil "—" (tidak ada datanya di aplikasi).
- **BAST (2.7)**: judul **Berita Acara Serah Terima** + "No. …",
  pembuka dan rujukan yang sama, identitas **PIHAK PERTAMA**
  (Nama, Jabatan, Nama Penyedia, Alamat Penyedia, No. Telepon —
  pihak yang menyerahkan) dan **PIHAK KEDUA** (Nama, Jabatan
  Kepala Pelaksana, Nama Satuan Pendidikan, Alamat Satuan
  Pendidikan, No. Telepon — pihak yang menerima), kalimat
  penyerahan resmi, tabel **No | Nama Barang/Jasa | Jumlah
  diserahkan | Jumlah diterima | Kondisi** (kolom Satuan
  dihilangkan), kalimat pencatatan buku penerimaan, penutup
  resmi, tanda tangan PIHAK KEDUA + PIHAK PERTAMA + PEMERIKSA
  BARANG. Blok "Mengetahui, Ketua Panitia P2SP" dihilangkan.
  Jabatan dan No. Telepon penyedia serta No. Telepon satuan
  pendidikan tampil "—" (tidak ada datanya); alamat penyedia
  diambil dari master penyedia. NIP pada blok tanda tangan
  PIHAK/PEMERIKSA tidak dicetak karena aplikasi tidak menyimpan
  NIP pelaksana/pemeriksa/penyedia.
- Pembuka tanggal resmi ("Senin, Tanggal Sebelas Bulan Mei Tahun
  Dua Ribu Dua Puluh Enam") disiapkan `Dokumen::hariTanggalResmi()`
  untuk BAP/BAST; query cetak BAST kini ikut mengambil
  `penyedia.alamat`.

## 1 Desember 2026 — Cetak buku kas selaras format resmi 4.1/4.2/4.3

- Keputusan Wilda: lembar cetak keempat buku kas diselaraskan ke
  format resmi Program Revitalisasi SMP 2026 (hanya cetakan; halaman
  layar Buku Kas tidak berubah, tanpa migrasi).
- **BKU (format 4.1)** kini bertata letak **dua sisi**: judul
  "BUKU KAS UMUM / PROGRAM REVITALISASI {nama satuan pendidikan} /
  BULAN {bulan tahun}", sisi kiri **PENERIMAAN** (Tanggal | Uraian |
  No Bukti | Jumlah (Rp)) dan sisi kanan **PENGELUARAN** (Tanggal |
  Uraian | Jml (Rp) | No Bukti | **Jenis Biaya** | Jumlah (Rp)) —
  baris saldo awal bulan menjadi baris pertama sisi penerimaan.
  Di bawah tabel: **Total Pengeluaran**, **Saldo Kas Umum**, dan
  **Total Penerimaan** (termasuk saldo awal), lalu — khusus bulan
  tertutup — **pernyataan penutupan resmi** (Saldo Buku Kas Umum
  terdiri dari Saldo Bank + Saldo Kas Tunai, Perbedaan; tanggal dari
  catatan tutup buku). Paragraf rekonsiliasi akhir bulan yang sudah
  ada dipertahankan sesudah pernyataan itu.
- **Jenis Biaya** dipetakan dari sumber + kategori baris buku
  (`BukuKas::jenisBiaya`): pembayaran invoice → Belanja Barang/Jasa,
  upah → Upah Pekerja, setor pajak → Setoran Pajak, setor sisa dana
  → Pengembalian Sisa Dana, biaya bank → Biaya Bank, koreksi →
  Koreksi, tarik tunai → Tarik Tunai dari Bank, manual lainnya →
  Lainnya, selain itu "—".
- **Buku Bank (4.3, judul "BUKU BANK (BB)")**, **Buku Pembantu Kas
  Tunai (4.2)**, dan **Buku Pajak** (tanpa format resmi, mengikuti
  pola 4.2/4.3) kini memakai kepala isian identitas (Bulan, Nama
  Sekolah, NPSN, Kabupaten, Provinsi — dari data sekolah) dan tabel
  **No | Tanggal | Uraian | No Bukti | Debet/Penerimaan (Rp.) |
  Kredit/Pengeluaran (Rp.) | Saldo (Rp.)** dengan baris **Jumlah**
  (total debet & kredit bulan itu) sebelum baris saldo akhir.
- Tanda tangan keempat buku: Mengetahui, Kepala Satuan Pendidikan /
  Ketua P2SP / Bendahara, dengan baris tempat (kabupaten) + tanggal
  di atasnya. Perhitungan saldo, urutan baris, dan snapshot bulan
  tertutup tidak berubah.

## 1 Desember 2026 — Cetak SPK untuk Penyedia selaras format resmi 2.5

- Keputusan Wilda: varian **Cetak untuk Penyedia** pada `cetak/spk`
  diubah mengikuti struktur format resmi 2.5 Surat Perintah Kerja
  (Program Revitalisasi SMP 2026); varian **Cetak Pengingat
  (Internal)** tidak berubah. Cetak SPJ Lengkap memakai varian
  Penyedia, jadi lembar SPK di dalamnya ikut berformat baru.
- Struktur baru: kepala isian (Nama Satuan Pendidikan, No SPK,
  Tanggal SPK, Paket Pekerjaan dari kolom `spk.paket`, Tanggal
  Negosiasi), kalimat keberlakuan SPK, baris **WAKTU PELAKSANAAN
  PEKERJAAN** dan **WAKTU PENYELESAIAN PEKERJAAN** (tgl mulai/selesai
  SPK), tabel **RINCIAN PEKERJAAN** (NO | URAIAN BARANG/JASA |
  JUMLAH (QTY) | SPESIFIKASI/SATUAN UKURAN | HARGA SATUAN | TOTAL
  HARGA), baris **PPN**, **Biaya Pengiriman**, **Asuransi**, **Total
  Pembayaran**, Terbilang, **INSTRUKSI KE PENYEDIA** (penagihan hanya
  setelah pekerjaan selesai dan dibuktikan Surat Hasil Pemeriksaan
  dan Berita Acara Serah Terima), tanda tangan **Penyedia** dan
  **Pelaksana** (Kepala Pelaksana P2SP, dengan tempat/tanggal), dan
  blok **Mengetahui, Kepala Sekolah** di bawahnya. Narasi PIHAK
  KESATU/KEDUA pada varian ini dihilangkan mengikuti format resmi;
  kop surat bersama tetap dipakai.
- **Nilai tidak berubah**: harga rincian sudah termasuk PPN (konvensi
  aplikasi, sama dengan invoice), jadi baris PPN menampilkan PPN yang
  terkandung di harga baris bertanda `spk_detail.pajak = 1`
  (rumus sama dengan `ppnSpkMap`: 11/111 dari harga baris) dan Total
  Pembayaran = jumlah TOTAL HARGA = nilai SPK seperti "Nilai Kontrak"
  sebelumnya. Biaya Pengiriman dan Asuransi tampil Rp 0 (tidak ada
  datanya di aplikasi). Kolom SPESIFIKASI/SATUAN UKURAN berisi satuan
  saja (master bahan tidak punya kolom spesifikasi). Tanggal
  Negosiasi tampil "—" (tabel `negosiasi` hanya menyimpan harga,
  tanpa kolom tanggal).
- Tanpa migrasi; murni tampilan cetak + dua nilai turunan yang
  disiapkan `Dokumen::renderCetakSpk` (`ppnTotal`,
  `tanggalNegosiasi`).

## 1 Desember 2026 — Penyelarasan format resmi: cetak Buku Material, BAP "Surat Pemeriksaan", BAST (migrasi 000039)

- Keputusan Wilda: tiga dokumen teratas dari laporan perbandingan
  format resmi Program Revitalisasi SMP 2026 diselaraskan.
- **Cetak Buku Material (baru, murni tampilan)** — lembar cetak
  `cetak/buku_material` mengikuti kolom format 2.8 persis
  (NO | TANGGAL | NO URUT BPB *) | MATERIAL: MASUK/SAT/KELUAR/SAT/
  SISA/SAT | KETERANGAN), dikelompokkan per bahan (format resmi tidak
  punya kolom nama material) dengan saldo sisa berjalan, catatan
  "BPB : Buku Penerimaan Barang", dan tanda tangan Ketua P2SP,
  Kepala Pelaksana, Sekretaris/Logistik. Data dari buku besar yang
  sama dengan halaman Material (masuk otomatis BAST + keluar manual);
  tombol **Cetak Buku Material** di panel buku besar; route
  `material/cetak` (grup auth).
- **BAP selaras format 2.6** — cetakan berjudul **Surat Pemeriksaan**
  dengan kolom **Spesifikasi (Sesuai/Belum Sesuai)** per item
  (kolom baru `bap_detail.spesifikasi`, migrasi 000039, bawaan
  "Sesuai"); isian tersedia di panel Detail SPK, halaman Dokumen,
  dan form mandiri. Istilah pihak pada cetakan mengikuti resmi:
  penyedia = PIHAK PERTAMA, kepala pelaksana = PIHAK KEDUA, tim
  pemeriksa = Pemeriksa Barang.
- **BAST selaras format 2.7** — cetakan berjudul **Berita Acara
  Serah Terima**; kolom Jumlah dipisah menjadi **Jumlah
  diserahkan** dan **Jumlah diterima**, ditambah kolom **Kondisi
  (Baik/Rusak)**; istilah PIHAK KESATU diganti **PIHAK PERTAMA**;
  kalimat pencatatan ke buku penerimaan ditambahkan. Jumlah
  diterima + kondisi dicatat per item di tabel baru `bast_detail`
  (migrasi 000039) lewat formulir BAST (panel Detail SPK, halaman
  Dokumen, form mandiri); bawaan diterima = diserahkan dan kondisi
  mengikuti BAP tertaut atau "Baik".
- **Nilai BAST tidak berubah**: sisa nilai BAST untuk invoice tetap
  dihitung dari `bap_detail` (saringan kondisi) seperti sebelumnya;
  jumlah diterima/kondisi BAST murni catatan serah terima. Aplikasi
  aman sebelum migrasi dijalankan (kolom/tabel baru dibaca dengan
  penjaga; cetakan memakai nilai bawaan).

## 30 November 2026 — Semua informasi bantuan panel memakai modal "?", semua tabel layar berpaginasi, panel Kebutuhan Bahan per Gedung menjadi panel lipat

- Keputusan Wilda: **semua informasi bantuan setingkat panel**
  diseragamkan ke pola Buku Kas — paragraf penjelasan tidak lagi
  tampil di halaman, melainkan di **modal baca-saja** yang dibuka
  tombol ikon **?** lingkaran emas (`.tombol-info`) tepat sesudah
  judul panel/halaman. Helper bersama baru di `app/Common.php`:
  `tombol_info()` + `modal_info()`, dengan jembatan generik
  `bukaInfoPanel()` di `form-modal.js` (menggantikan jembatan khusus
  Buku Kas; modal ditutup lewat Tutup/klik latar/Escape). 44 paragraf
  dikonversi (teks persis sama), antara lain panel Master Upah,
  Gabung Bahan/Upah, Kelengkapan Harga, SPJ Bulanan, Impor, Backup/
  Sampah/Optimasi, Rencana Langkah 1 & 3, Buku Pembantu Pajak, Cara
  Kerja Simulasi, panel-panel detail SPK, Jejak Audit, Analisa,
  Acuan, Foto, Penerimaan, wizard Pembersihan, Kurva S, Material,
  Akses Menu, Rencana Mingguan, Revisi, Survei, Upah, dan Validasi
  Harga. Yang sengaja tidak diubah: petunjuk per-field formulir,
  peringatan yang harus tetap terlihat, status dinamis, keadaan
  kosong, catatan kaki tabel, panel tanpa judul, halaman login, dan
  lembar cetak.
- Keputusan Wilda: **semua tabel layar berpaginasi**. Helper
  `tabel_bantu()` kini berpaginasi **25 baris per halaman secara
  bawaan** (sebelumnya mati; nilai eksplisit per tabel dan opt-out
  `'paginasi' => false` tetap dihormati) — pengalih halaman hanya
  tampil bila baris data > 10, baris total selalu tampil dan tetap
  menghitung semua baris, pencarian/sortir/centang tidak berubah
  (perilaku `paginasi.js` yang sudah ada). Tabel manual yang belum
  berpaginasi ditambahi `data-paginasi="25"` (wizard Pembersihan,
  Petakan Impor, grid Rencana Mingguan & Pratinjau Gabungan, grid
  Simulasi, formulir BAP, matriks Akses Menu). Pengecualian: lembar
  cetak (`cetak/`), tabel di dalam modal, tabel mini bersarang di
  baris rincian, dan tabel tetap sangat kecil (ringkasan 2 kolom).
- Halaman Material: panel **Kebutuhan Bahan per Gedung** menjadi
  **panel lipat** (`details.panel-lipat`, judul sama, terbuka
  bawaan); tabelnya ikut berpaginasi lewat helper.
- Tanpa migrasi.

## 30 November 2026 — Ikon bantuan "?" menjadi gold

- Keputusan Wilda: tombol ikon **?** (`.tombol-info`, pemicu modal
  Informasi Pembukuan di Buku Kas) kini **berwarna emas**. Belum ada
  token emas `--ui-*`, jadi ditambahkan token semantik baru di blok
  token `app.css` mengikuti kontrak `docs/Desain_Token.md`:
  `--ui-gold` (`--ina-yellow-600` #855f00), `--ui-gold-soft`
  (#fff9eb), `--ui-gold-ring` (#fff8d5) dari skala kuning IDDS,
  dengan tukar gelap di `html.gelap` (`#ffcc14` /
  `rgba(238,187,4,.18)`). Bentuk lingkaran dan perilaku klik tidak
  berubah. Tanpa migrasi.

## 30 November 2026 — Baris pemerintah & dinas kop menjadi 20px tebal, spasi antarbaris dirapatkan

- Keputusan Wilda: **baris pemerintah dan baris dinas pada kop
  menjadi 20px tebal** — kop bersama (`cetak/_kop` + `cetak/_gaya`:
  `.pemerintah` 18px → 20px, baris dinas kini berkelas `.dinas`
  20px tebal) dan kop LPJ gedung/sekolah/RAB gabungan
  (`.pemerintah` 18px → 20px, `.pem` 14px → 20px tebal). Ukuran
  lain tidak berubah (nama sekolah, alamat/NPSN 8pt, logo pemda);
  papan nama kegiatan tidak disentuh. **Spasi antarbaris seluruh
  lembar cetak dirapatkan** (kop dan isi): `line-height` body
  1,15 di gaya bersama dan 3 lembar LPJ; paragraf isi kop bersama
  1,45 → 1,25 agar tetap nyaman dibaca. Ukuran huruf isi dan
  padding tabel tidak berubah. Tanpa migrasi.

## 30 November 2026 — Ukuran font & logo kop surat disesuaikan

- Keputusan Wilda: **baris pemerintah pada kop 18px tebal** (kelas
  baru `.pemerintah` di kop bersama `cetak/_kop` + `cetak/_gaya`
  dan kop LPJ gedung/sekolah/RAB gabungan); baris dinas tidak
  berubah (12pt di kop bersama, 14px di LPJ). **Alamat dan baris
  NPSN/Email/Kode Pos 8pt** (kelas `.kecil` kop bersama dari 10pt;
  kelas `.alamat` LPJ dari 11.5px — di LPJ alamat dan NPSN satu
  baris). **Logo pemda diperbesar 30%**: kop bersama 64px →
  83px (max-height 76px → 99px), LPJ 60px → 78px (max-height
  72px → 94px), tetap proporsional (`object-fit: contain`).
  Nama sekolah tidak berubah (16pt tebal huruf besar di kop
  bersama, 17px di LPJ); papan nama kegiatan tidak disentuh.
  Tanpa migrasi.

## 30 November 2026 — Informasi pembukuan Buku Kas pindah ke modal

- Keputusan Wilda: paragraf informasi pembukuan di halaman **Buku Kas**
  tidak lagi tampil sebagai teks di halaman. Isinya (redaksi tidak
  berubah) kini berada di modal baca-saja **Informasi Pembukuan** yang
  dibuka tombol ikon **?** berbentuk lingkaran tepat sesudah judul
  panel; klik tombol itu tidak melipat/membuka panel. Modal memakai
  pola modal standar aplikasi (ditutup lewat tombol Tutup, klik
  latar, atau Escape). Tanpa migrasi.

## 30 November 2026 — Logo pemda di kop, kertas A4, nama sekolah huruf besar, Bendahara panitia

- Keputusan Wilda: **logo pemda untuk kop surat** — diunggah dari
  Pengaturan (panel Kop Surat, mengikuti pola unggah Foto Progres:
  JPG/PNG/WebP maks 5 MB, nama acak di `public/uploads/logo-pemda/`,
  path di kolom baru `sekolah.logo_pemda`, migrasi 000038). Logo
  tampil di kiri kop semua lembar cetak (kop bersama `cetak/_kop`
  untuk 13 lembar + kop LPJ gedung/sekolah/RAB gabungan); teks kop
  tetap di tengah dan tanpa logo kop tampil seperti sebelumnya.
  Logo dapat diganti (unggah baru, berkas lama dihapus) atau dihapus
  lewat centang di panel yang sama; berkas tidak valid tidak
  menggagalkan simpan isian lain (peringatan pada pesan sukses).
  Aplikasi aman sebelum migrasi: unggah ditolak dengan pesan
  jalankan migrasi, kop tampil tanpa logo.
- **Ukuran kertas standar A4**: gaya cetak bersama (`cetak/_gaya`)
  sudah `@page A4` margin 18mm/16mm; tiga lembar LPJ yang bergaya
  sendiri kini juga `@page { size: A4; margin: 12mm; }`. Papan nama
  kegiatan dikecualikan (format papan besar, bukan A4).
- **Nama sekolah pada kop tampil UPPERCASE** (huruf besar semua)
  lewat `text-transform` — tampilan saja, data tersimpan tidak
  berubah.
- **Bendahara di Panitia & Penandatangan**: kolom baru
  `sekolah.bendahara_nama` (migrasi 000038, pola ketua/sekretaris:
  nama saja) dan isian **Bendahara** di Pengaturan. Blok tanda
  tangan "Bendahara" yang sudah ada di cetakan Daftar Pembayaran
  Upah dan Buku Kas kini membaca kolom ini dengan fallback ke
  sekretaris (sebelumnya meminjam `sekretaris_nama`).

## 30 November 2026 — Checkbox bahan & tanpa penyedia di Pratinjau SPK Gabungan

- Keputusan Wilda: halaman **Pratinjau SPK Gabungan**
  (`rencana-mingguan/gabung-pratinjau`) kini punya **checkbox per bahan**
  (satu centang berlaku untuk semua gedung bahan itu; bawaan tercentang)
  — hanya bahan tercentang yang dibuatkan SPK, dan total nilai SPK
  gabungan yang tampil mengikuti bahan tercentang (dihitung ulang saat
  centang/jumlah beli berubah). Tanpa bahan tercentang, tombol Buat SPK
  nonaktif dan server menolak dengan pesan jelas.
- Kolom **Penyedia** dan pemilih "Penyedia untuk semua bahan" di halaman
  ini **dihapus** karena penyedia bisa berbeda-beda. SPK hasil gabungan
  kini **satu SPK tanpa penyedia** (penyedia dilengkapi belakangan di
  rincian SPK); peruntukan per pekerjaan dan kebutuhan tenaga gabungan
  tetap tercatat otomatis di SPK itu. Jalur Rencana Belanja → SPK dan
  Rencana Mingguan per rencana tidak berubah (tetap per penyedia).

## 30 November 2026 — Tanggal SPK/BAP/BAST memakai Bulan Terbuka

- Keputusan Wilda: pemilih tanggal pada formulir **SPK, BAP, dan BAST**
  memakai bulan yang ditetapkan di Pengaturan — yaitu **Bulan Terbuka**
  (bulan terkecil yang belum ditutup; tampil baca-saja di Pengaturan,
  kolom `sekolah.bulan_bekerja` hanya cache-nya). Sebelumnya SPK dari
  rencana/gabungan bertanggal hari ini (mis. 30 Nov 2026) padahal bulan
  kerja proyek Mei 2026.
- Nilai bawaan tanggal = `tanggalBulanBekerja()` (hari ini bila di Bulan
  Terbuka, selain itu hari pertama bulan itu) — pola yang sama dengan
  formulir uang/invoice. Untuk BAP/BAST/tanggal terima, tanggal warisan
  (tgl_selesai SPK / tanggal BAP) tetap dipakai bila jatuh di Bulan
  Terbuka (`tanggalDokumenBawaan()`); selain itu bawaan mengarah ke
  Bulan Terbuka.
- Pemilih tanggal dibatasi `buku_min`–`buku_max` (awal–akhir Bulan
  Terbuka) dengan petunjuk "Buku terbuka: <bulan>" pada: modal SPK
  (Register), form SPK mandiri, modal Ubah SPK (Detail), modal Ubah
  BAP/BAST (Detail SPK & halaman Dokumen), form BAP/BAST mandiri, dan
  isian tanggal terima panel Tuntaskan. Jalur pembuatan SPK dari
  Rencana Belanja, Rencana Mingguan, gabungan, dan Biaya Non-Gedung kini
  menulis tanggal Bulan Terbuka (bukan hari ini).
- Tanggal lama yang sudah tersimpan di luar Bulan Terbuka tetap tampil
  apa adanya saat formulir ubah dibuka — batas hanya berlaku untuk
  pilihan baru di kalender. **Tanpa penjaga server baru**: tanggal
  dokumen operasional tetap tidak dikunci (penjaga rantai SPK ≤ BAP ≤
  BAST dan urutan tanggal SPK tidak berubah); masa mulai–selesai SPK
  juga tidak dibatasi. Tanpa migrasi.

## 30 November 2026 — Perbaikan regresi SPK gabungan (gabungBuat)

- Ujicoba read-only menemukan regresi pada jalur **Gabungan Rencana
  Mingguan → SPK** (`RencanaMingguan::gabungBuat`) sesudah pemusatan
  pengelompokan per penyedia: hasil kelompok dikunci ulang dengan
  `$pb['id']`, padahal entri bahan tidak punya kunci `id` (punya
  `bahan`). Akibatnya bahan dalam satu penyedia runtuh ke kunci 0 —
  bahan bisa hilang, SPK tertulis dengan `bahan_id` 0, dan peruntukan
  kosong.
- Perbaikan: penguncian memakai `$pb['bahan']['id']`, sama seperti jalur
  Rencana Belanja dan Rencana Mingguan per rencana. Rancangan
  pengelompokan bersama tidak berubah.
- Terverifikasi lewat harness logika (metode asli): semua bahan utuh
  dengan `bahan_id` benar, penggabungan lintas gedung benar, total
  peruntukan = qty baris, dan tenaga gabungan hanya ke SPK pertama.

## 30 November 2026 — Penyederhanaan UX tahap pertama

- Register SPK menjadi satu pintu mulai pembuatan: manual, dari Rencana Belanja,
  Rencana Mingguan, atau Biaya Non-Gedung; semua tetap berakhir di Register dan
  Detail SPK yang sama.
- Pengelompokan hasil pembuatan SPK dari rencana dipusatkan pada helper bersama:
  satu kelompok per penyedia, sedangkan baris tanpa penyedia tetap satu kelompok
  tersendiri.
- Register Invoice mendapat workspace keuangan ringkas yang memisahkan tagihan
  dari arus kas keluar, dengan pintu utama **Catat Pembayaran** dan **Buku Kas**.
- Ditambahkan **Workspace Keuangan** sebagai halaman pusat lintas modul untuk
  invoice, pembayaran, penerimaan dana, pajak, upah, dan status bulan terbuka.
- Dashboard menampilkan satu **Langkah berikutnya** dari daftar tindak lanjut
  agar pengguna langsung mengetahui pekerjaan yang harus diselesaikan.
- Menu Keuangan menyatukan label Invoice dan Pembayaran; Jurnal Pembayaran
  tetap tersedia dari Register Invoice dan tautan kontekstual.
- Alur Rencana Belanja menampilkan urutan empat langkah secara ringkas.
- Aksi pengosongan data pada Invoice, SPK, dan Buku Kas dipindahkan ke
  **Aksi lanjutan** agar tidak bersaing dengan pekerjaan utama.

## 30 November 2026 — Satu gerbang pembayaran invoice

- Formulir Invoice sekarang hanya mencatat tagihan dan selalu berstatus
  **Belum Bayar**. Pembayaran tidak lagi dicatat dari status invoice.
- **Jurnal Pembayaran** menjadi satu-satunya gerbang pembayaran invoice.
  Tombol **Bayar** di Register Invoice dan **Catat Pembayaran di Jurnal**
  pada Detail SPK membuka jurnal dengan invoice sudah terpilih.
- Jalur lama `spk/bayar-cepat` tetap tersedia sebagai redirect kompatibilitas;
  tidak lagi membuat transaksi pembayaran sendiri. Semua validasi kanal, pajak,
  saldo, pagu, dan tarik tunai otomatis tetap terpusat di Jurnal Pembayaran.

## 30 November 2026 — Penyederhanaan modul Buku Kas: satu fitur satu rumah per tab

- Keputusan Wilda: menu/fungsi Buku Kas terlalu kompleks dan berulang
  di semua tab. Sekarang **setiap tab hanya menampilkan bukunya**:
  tab Buku Bank, Buku Kas Tunai, dan Buku Pajak berisi tabel buku itu
  saja (saldo awal, mutasi, saldo akhir, Ubah per baris, cetak buku
  tersebut). Panel **Catat Transaksi Kas Manual** (termasuk Tarik
  Tunai dari Bank, hapus terpilih, kosongkan) dan panel **Tutup Buku
  Bulanan** hanya tampil di tab **Buku Kas Umum**; modal catat manual
  dan tarik tunai juga hanya dirender di tab itu. Tombol **Ubah per
  baris** pada baris buku tetap ada di semua tab (aksi atas baris yang
  dilihat, bukan pengulangan menu).
- **Baris penerimaan dana keluar dari panel manual**: daftar panel
  Catat Transaksi Kas Manual tidak lagi memuat baris berkategori
  `penerimaan` (milik modul Penerimaan Dana). Penjaga server
  diselaraskan: `BukuKas::hapus`, `hapusMassal`, dan `kosongkan`
  melewati/menolak baris penerimaan (dihapus dari modul Penerimaan
  Dana), dan `BukuKas::perbarui` mempertahankan kategori + arah baris
  penerimaan saat diubah dari baris buku (sebelumnya formulir Ubah
  tidak memuat opsi kategori itu sehingga baris penerimaan berisiko
  berubah kategori menjadi "lainnya"). Baris penerimaan tetap tampil
  sebagai baris buku dan dapat diubah dari tombol Ubah pada barisnya.
- Tidak ada kemampuan yang hilang dan tidak ada endpoint/penjaga yang
  diubah selain di atas; tanpa migrasi. Panduan Bab 3 & Bab Buku Kas
  diperbarui.

## 30 November 2026 — Pembayaran Upah satu transaksi satu baris (migrasi 000037)

- Keputusan Wilda: pembayaran upah Pekerja + Tukang tetap **satu
  baris** di Buku Kas dan tabel Pembayaran Upah (sebelumnya satu
  formulir menghasilkan dua baris), dengan uraian menampilkan
  **keterangan** pembayaran; tabel upah menampilkan kolom
  **Pekerja (OH)** | **Tukang (OH)**; halaman Pembayaran Upah dapat
  membuka **detail** per transaksi untuk CRUD per jenis.
- **Pengelompokan (migrasi 000037)**: kolom baru `upah_bayar.grup_id`
  mengikat baris-baris satu transaksi (= id baris pertama); baris
  lama tanpa grup adalah transaksi tunggal. Migrasi ikut
  menggabungkan pasangan Pekerja+Tukang yang sudah tersimpan dua
  baris oleh formulir sederhana (sidik jari: sekolah, tanggal,
  keterangan, dan created_at yang sama, tanpa
  gedung/pekerjaan/penerima). Jumlah per baris tidak berubah —
  pagu, kewajiban PPh 21, dan penjaga saldo membaca jumlah yang
  sama; snapshot bulan tertutup tidak berubah.
- **Buku Kas**: `gabungBukuKas()` menggabungkan baris upah per grup
  menjadi satu baris keluar senilai total keseluruhan (uraian =
  keterangan, atau susunan jenis + OH bila kosong; baris tunggal
  lama berpenerima mempertahankan format uraian lamanya) dan satu
  baris pungut PPh 21 per transaksi.
- **Tabel Pembayaran Upah**: satu baris per transaksi — Tanggal,
  Keterangan (gedung/pekerjaan/penerima lama sebagai subteks),
  Pekerja (OH), Tukang (OH) dengan subteks × Tarif = Total, Jumlah,
  PPh 21, Bersih, Aksi. Tombol **Detail** membuka modal berisi
  rincian Pekerja & Tukang yang dapat diubah (endpoint baru
  `upah/perbarui-grup`: ubah OH/tarif per jenis, kosongkan OH =
  hapus baris jenis, isi OH = tambah baris jenis; penjaga Bulan
  Terbuka, lantai tanggal terhadap pencatatan lain, pagu atas
  kenaikan, validasi saldo sesudah ubah, audit, bendahara). Form
  Ubah di Buku Kas memakai endpoint yang sama untuk transaksi utuh.
  Hapus & hapus terpilih kini per transaksi. Endpoint lama
  `upah/perbarui` (per baris) dipertahankan.
- Cetakan Daftar Pembayaran Upah tidak berubah (tetap per baris
  jenis sesuai format Juknis). Panduan Bab 9 diperbarui; tes unit
  baru `UpahGrupTest` (pengelompokan, uraian, lantai multi-baris).

## 30 November 2026 — Formulir Pembayaran Upah disederhanakan (tanpa migrasi)

- Keputusan Wilda: formulir pencatatan pembayaran upah disederhanakan
  — isinya hanya **Tanggal Bayar**, **Keterangan**, dua baris jenis
  tenaga (**Pekerja** | Orang-Hari | Tarif | Total dan **Tukang** |
  Orang-Hari | Tarif | Total), serta **Total Keseluruhan** terhitung
  otomatis. Diterapkan juga pada form Ubah upah agar konsisten.
- **Pemetaan ke tabel yang ada** (tanpa migrasi, tabel `upah_bayar`
  tidak berubah): satu kali simpan menulis **satu baris per jenis
  yang orang-harinya terisi** (baris OH nol/kosong dilewati) dengan
  tanggal + keterangan yang sama; `jenis_tenaga` = Pekerja/Tukang,
  `orang_hari`/`tarif` dari isian (tarif kosong = tarif master),
  `jumlah` = OH × Tarif. Kolom `gedung_id`, `pekerjaan_id`, dan
  `penerima` **dikosongkan (NULL)** pada baris baru — formulir tidak
  lagi mengisinya. Riwayat dan cetakan lama tetap tampil benar:
  baris lama yang memuat gedung/pekerjaan/penerima tidak berubah,
  baris baru menampilkannya kosong.
- **Form Ubah upah** (Buku Kas) memakai tampilan yang sama: hanya
  baris jenis milik catatan itu yang aktif (baris jenis lain
  nonaktif dan diabaikan server); yang diubah hanya tanggal,
  keterangan, OH, dan tarif baris itu — jenis tenaga tetap, dan
  gedung/pekerjaan/penerima lama **dipertahankan** (tidak dihapus).
- Penjaga tidak berubah: peran bendahara/admin, Bulan Terbuka,
  lantai tanggal pencatatan terakhir, kontrol pagu atas total
  keseluruhan, dan validasi saldo kas tunai (sebelum simpan +
  verifikasi akhir di dalam transaksi, rollback bila minus).
- Panduan Bab 9 dan Buku Kas diperbarui; tes unit baru
  `UpahFormSederhanaTest` untuk pembentukan baris dari isian.

## 30 November 2026 — Validasi saldo semua pembayaran + lantai tanggal pencatatan terakhir (tanpa migrasi)

- Keputusan Wilda: (1) semua jenis pembayaran harus memvalidasi
  jumlah saldo; (2) tanggal yang boleh dipilih pada setiap form
  pembayaran hanya >= pencatatan terakhir, input tanggal mengarah
  ke tanggal pencatatan terakhir itu, tanggal sebelumnya nonaktif.
- **Audit validasi saldo**: keempat pintu pembayaran (Catat Bayar
  rincian SPK `Spk::bayarCepat`, Jurnal Pembayaran
  `Invoice::jurnalTambah`, formulir invoice Sudah Bayar
  `Invoice::prosesSimpan`, Pembayaran Upah `Upah::simpan`) serta
  transaksi manual uang keluar, bukti setor, dan tarik tunai
  ternyata **sudah** melewati penjaga `galatSaldoMinus` — tidak ada
  pintu yang bolong. Dua pintu yang sebelumnya hanya memeriksa
  sebelum simpan (formulir invoice Sudah Bayar dan Pembayaran Upah)
  kini juga memverifikasi saldo akhir hari kanal di dalam transaksi
  (`galatSaldoKanalSesudahUbah`, rollback bila minus) selaras dua
  pintu lainnya.
- **Lantai tanggal pembayaran**: "pencatatan terakhir" = tanggal
  transaksi uang terakhir di seluruh pembukuan sekolah aktif (semua
  kanal digabung: pembayaran invoice, pembayaran upah, transaksi
  kas manual termasuk penerimaan, bukti setor — sumber yang sama
  dengan `gabungBukuKas()`). Lantai efektif =
  MAX(pencatatan terakhir, awal Bulan Terbuka); penjaga baru
  `galatTanggalSebelumPencatatanTerakhir` di BaseController menolak
  tanggal pembayaran yang lebih awal pada keempat pintu pencatatan.
  `tanggalBayarRekomendasi()` kini berdasar pencatatan terakhir ini,
  sehingga nilai bawaan semua form pembayaran mengarah ke tanggal
  pencatatan terakhir (dijepit Bulan Terbuka), dan `min` pemilih
  tanggal memakai lantai yang sama (batas min/max kini juga
  diteruskan ke pemilih kalender tersembunyi di layout).
- **Form edit** (`invoice/jurnal-ubah`, `upah/perbarui`): tanggal
  yang diubah tidak boleh mendahului pencatatan terakhir selain
  baris itu sendiri; tanggal yang tidak diubah tetap lolos agar
  koreksi kanal/keterangan pada baris lama tidak terhalang. Lantai
  per baris diteruskan ke modal Ubah di Jurnal Pembayaran dan Buku
  Kas sebagai `min` pemilih tanggal.
- Transaksi manual & Penerimaan tidak diubah (aturan lantai hanya
  untuk form pembayaran sesuai keputusan).
- Panduan Bab 3, 9, 14, dan Buku Kas diperbarui; tes unit baru
  `testLantaiDariDaftarTanggal` + `testGalatLantaiTanggal`.

## 30 November 2026 — Tombol Ubah pada halaman Jurnal Pembayaran (tanpa migrasi)

- Permintaan Wilda: tambahkan edit pada halaman Jurnal Pembayaran.
- Setiap baris jurnal pada Bulan Terbuka kini punya tombol **Ubah**
  di samping Hapus (`app/Views/invoice/jurnal.php`), membuka
  `form_modal` yang sama persis dengan form Ubah Jurnal Pembayaran
  di Buku Kas (id `modal-bayar-ubah`) ke endpoint yang sudah ada
  `invoice/jurnal-ubah` (`Invoice::jurnalUbah`) — **tanpa endpoint
  baru dan tanpa perubahan penjaga server**: hanya tanggal bayar,
  kanal, dan keterangan yang bisa diubah (jumlah mengikuti nilai
  invoice; baris pungut pajak mengikuti hitung ulang), dengan
  penjaga peran bendahara/admin, Bulan Terbuka untuk tanggal lama
  dan baru, tanggal bayar tidak sebelum tanggal invoice, kewajiban
  rekening penyedia untuk kanal bank, audit `ubah`, dan **validasi
  saldo kanal sesudah ubah** (`galatSaldoKanalSesudahUbah`) — edit
  yang membuat saldo kanal minus pada tanggal mana pun ditolak dan
  dibatalkan, sama seperti dari Buku Kas.
- Data baris dioper ke modal lewat peta JSON `dataUbahJurnal` +
  jembatan `bukaUbahJurnal()` (pola `bukaUbahKas` di Buku Kas);
  tombol hanya tampil bila bulan tanggal baris = Bulan Terbuka
  (`buku_ym` dari `batasBuku()` yang sudah diteruskan controller).
- Panduan Bab 14 (Jurnal Pembayaran) diperbarui.

## 30 November 2026 — Tarik Tunai dari Bank + tarik otomatis saat bayar tunai + saldo awal & urutan Buku Kas + pajak bunga otomatis (tanpa migrasi)

- Permintaan Wilda: sederhanakan proses tarik tunai + pembayaran
  tunai. Sebelumnya pengguna harus mencatat dua transaksi manual
  (bank keluar + tunai masuk) sebelum bisa membayar tunai — dan rawan
  salah arah (kejadian nyata: "Tarik Tunai Dari Bank" tercatat
  bank·masuk sehingga pembayaran ditolak saldo minus).
- **Formulir khusus Tarik Tunai dari Bank** di panel Catat Transaksi
  Kas Manual halaman Buku Kas (tombol sendiri, modal standar; isian
  hanya tanggal, jumlah, keterangan): satu kali simpan menulis kedua
  sisi pindah dana secara atomik (`BukuKas::tarikTunai` +
  `tulisTarikTunai()` di BaseController). Uraian kedua baris
  **otomatis** (ketetapan Wilda): sisi bank keluar
  **"Pengeluaran - Tarik Tunai"**, sisi tunai masuk
  **"Penerimaan - Pergeseran Uang di Bank"**; keterangan tambahan
  masuk kolom keterangan. Penjaga sama seperti transaksi manual:
  bendahara/admin, Bulan Terbuka, saldo bank tidak minus sesudah
  penarikan (diperiksa di dalam transaksi), audit kedua baris. Baris
  hasilnya tetap transaksi manual biasa (bisa diubah/dihapus).
- **Opsi tarik otomatis saat Catat Bayar tunai** (dialog Jurnal
  Pembayaran + formulir Catat Bayar di rincian SPK): bila kanal Tunai
  dan saldo tunai pada tanggal bayar kurang dari nilai bersih
  pembayaran, formulir menampilkan pemberitahuan kekurangan dan
  pilihan **"Tarik tunai dari bank otomatis sebesar kekurangan"**
  (bawaan tidak tercentang). Dicentang: pasangan tarik tunai sebesar
  kekurangan persis (nilai bersih dibayar − saldo tunai akhir hari
  pada tanggal bayar, logika yang sama dengan penjaga pencatatan)
  tercatat dalam transaksi yang sama dengan pembayaran, dengan
  uraian otomatis yang sama; penjaga saldo bank tetap berlaku.
  Tidak dicentang: perilaku lama (ditolak penjaga saldo minus).
  Verifikasi akhir di dalam transaksi memakai saldo akhir hari
  (`galatSaldoKanalSesudahUbah`) untuk kanal terdampak.
- Helper baru di BaseController: `saldoDariEntri()` /
  `kekuranganDariEntri()` (murni, teruji unit), `saldoKanalPadaTanggal()`
  / `kekuranganKanal()` / `saldoPerTanggal()` (peta saldo untuk
  pemberitahuan di formulir), dan `tulisTarikTunai()`. Pesan penolakan
  saldo minus untuk kanal tunai kini menyebut formulir Tarik Tunai
  dari Bank / opsi tarik otomatis sebagai jalan keluar.
- **Baris saldo awal bertanggal 1** (permintaan Wilda): baris saldo
  awal pada tabel keempat buku (layar + cetak) kini bertanggal 1
  bulan itu dengan label mengikuti buku — "Saldo Bank Bulan Mei
  2026", "Saldo Kas Tunai Bulan Mei 2026", BKU "Saldo Kas Bulan …",
  Buku Pajak "Saldo Pajak Bulan …" (`BukuKas::labelSaldoAwal()`).
  Tetap baris tampilan dari akumulasi bulan sebelumnya, bukan
  transaksi; sebelumnya baris ini tampil tanpa tanggal berlabel
  "Saldo awal bulan".
- **Urutan baris menurut waktu pencatatan** (permintaan Wilda):
  baris mutasi Buku Kas (keempat tab, layar + cetak) diurutkan
  berdasarkan `created_at` baris sumber (seri: id menaik, baris
  pungut sesudah baris pembayarannya) dan saldo berjalan mengikuti
  urutan tampilan itu. `gabungBukuKas()` kini membawa
  `dibuat`/`urut_id`/`urut_sub` per entri dan helper murni
  `urutkanEntriDibuat()` (teruji unit) dipakai `susunBulan()` jalur
  data hidup; penjaga saldo tetap memakai urutan tanggal. Bulan
  tertutup tetap urutan snapshot beku (nomor bukti); penutupan
  berikutnya membekukan baris dalam urutan pencatatan ini.
- **Pajak bunga bank otomatis saat Tutup Buku** (permintaan Wilda):
  panel Tutup Buku mendapat isian **Pajak bunga bank bulan ini**
  (opsional, 0/kosong dilewati). Saat buku ditutup, pajak bunga
  yang dinyatakan dicatat otomatis sebagai **Penerimaan kanal
  bank** bertanggal akhir bulan yang ditutup (kategori
  `pajak_bunga`, uraian "Pajak bunga bank <bulan>") — tampil di
  Buku Bank + BKU dan di Buku Pajak sebagai pajak terpungut —
  mengikuti pola baris otomatis bunga/biaya bank yang sudah ada
  (anti-dobel per kategori per bulan; jumlah dari isian panel
  sesuai rekening koran, tidak dihitung aplikasi). Bunga Bank
  otomatis sebagai Penerimaan bank bertanggal akhir bulan sudah
  ada sebelumnya dan tidak berubah. Baris pajak bunga dapat diubah
  lewat form Ubah (kategori dipertahankan seperti bunga/biaya).

## 30 November 2026 — Form Ubah per baris Buku Kas (tanpa migrasi)

- Permintaan Wilda: setiap transaksi kas tunai dapat diubah dari
  halaman Buku Kas. Tabel buku (keempat tab) kini mempunyai kolom
  **Aksi** dengan tombol **Ubah** per baris pada bulan terbuka, dan
  daftar Transaksi Manual mendapat tombol Ubah yang sama. Tiga form
  modal standar: transaksi manual diubah penuh (tanggal, uraian,
  jumlah, kanal, kategori — termasuk koreksi jurnal balik dan baris
  otomatis bunga/biaya bank yang kategorinya dipertahankan); jurnal
  pembayaran diubah tanggal bayar, kanal, dan keterangannya (jumlah
  tidak disimpan di tabel pembayaran — selalu nilai invoice yang
  terkunci sesudah dibayar — sehingga PPN/PPh 22 dan baris pungut
  turunannya terhitung ulang otomatis dan mengikuti tanggal/kanal
  baru); pembayaran upah diubah isian upahnya (jumlah = OH × tarif,
  pungut PPh 21 turunan mengikuti).
- Penjaga pengubahan sama seperti pencatatan: peran bendahara/admin,
  tanggal lama dan baru wajib di Bulan Terbuka, tanggal bayar tidak
  sebelum tanggal invoice, rekening penyedia wajib untuk kanal bank,
  kontrol pagu atas kenaikan jumlah upah, dan **saldo kanal tidak
  minus sesudah perubahan** — penjaga baru
  `galatSaldoDariEntri()`/`galatSaldoKanalSesudahUbah()` memeriksa
  saldo akhir hari kanal terdampak mulai tanggal perubahan di dalam
  transaksi (gagal = dibatalkan). Baris pungut pajak tidak diberi
  tombol Ubah (turunan pembayaran); baris bukti setor tetap dikelola
  di modul Bukti Setor & Pajak. Semua perubahan tercatat di audit
  (`ubah`).
- Endpoint baru: `buku-kas/perbarui`, `invoice/jurnal-ubah`,
  `upah/perbarui` (POST, filter auth, balasan AJAX JSON pola
  balasForm). Uji unit baru untuk penjaga saldo sesudah ubah di
  `BaseControllerTest`.

## 30 November 2026 — Jenis SPK dihapus, diganti dua jenis halaman cetak (migrasi 000036)

- Koreksi Wilda atas rancangan 29 November 2026: jenis SPK dinilai tidak
  penting dan hanya membuat ribet. Migrasi 000036 menghapus kolom
  `spk.jenis`; form SPK kembali satu (field Jenis SPK di modal Ubah/form
  manual dan kotak centang "Buat juga SPK Pengingat" di ketiga formulir
  Buat SPK dihapus; lencana + penyaring jenis di Register SPK dihapus).
  Semua SPK normal kembali: dihitung pesanan/stok/pencadangan pagu dan
  dapat dibuatkan BAP/BAST/Invoice (penyaring `syaratSpkPenyedia()` dan
  penolakan berbasis jenis dihapus dari semua hitungan dan penjaga).
- Yang tetap dari 000035: bahan sejenis tergabung satu baris per bahan
  per SPK di semua alur (termasuk `detailTambah` menggabung bila harga +
  pajak sama), pemilih penyedia per baris bahan (satu rencana menjadi
  banyak SPK per penyedia), dan `spk_detail_peruntukan` — kini ditulis
  otomatis ke **setiap** SPK menurut qty bahan pada SPK itu dan tampil di
  Detail SPK untuk audit. Kebutuhan tenaga dari rencana kini ditulis
  hanya ke **SPK pertama** dari satu batch pembuatan agar tidak dobel.
- Dua jenis halaman cetak untuk SPK yang sama (`Dokumen::cetakSpk`,
  parameter `?cetak=pengingat`; bawaan = penyedia): **Cetak untuk
  Penyedia** (bersih — baris bahan tergabung saja, tanpa informasi
  pekerja/tenaga, tanpa peruntukan gedung) dan **Cetak Pengingat
  (Internal)** (lengkap — peruntukan per pekerjaan/gedung + kebutuhan
  tenaga kerja). Tombol keduanya ada di Detail SPK dan halaman Dokumen;
  Cetak SPJ Lengkap memakai varian Penyedia. Entri 29 November 2026 di
  bawah ini digantikan oleh entri ini.
- Uji: `HitungPilihanTest` — uji pengecualian Pengingat diganti uji
  bahwa semua SPK dihitung sebagai pesanan. Sesudah `git pull`:
  jalankan `php spark migrate` (000036), lalu `composer test` + uji
  visual.

## 29 November 2026 — Dua jenis SPK: Pengingat & Penyedia (migrasi 000035)

- Keputusan Wilda: SPK kini berjenis dua — **SPK Pengingat** (internal:
  bahan tergabung + peruntukan per pekerjaan/gedung + catatan tenaga dari
  hitungan rencana) dan **SPK Penyedia** (untuk penyedia: baris bahan
  tergabung bersih, tanpa tenaga/peruntukan). Migrasi 000035 menambah
  kolom `spk.jenis` (bawaan `'penyedia'` — semua SPK lama berperilaku
  persis seperti sebelumnya) dan tabel `spk_detail_peruntukan`.
- Semua alur Buat SPK dari rencana (Rencana Mingguan, gabungan beberapa
  rencana, Rencana Belanja) menulis satu baris rincian per bahan per SPK
  dan — dalam sekali kirim — membuat 1 SPK Pengingat (semua bahan terpilih
  + peruntukan proporsional dari kontribusi kebutuhan kotor per pekerjaan
  + tenaga Pekerja/Tukang dari hitungan upah, jumlah orang =
  ceil(OH/hari)) ditambah 1 SPK Penyedia per penyedia yang dipilih per
  baris bahan (pemilih "Penyedia untuk semua" mengisi semua baris; kotak
  centang SPK Pengingat bawaan aktif). Nomor SPK berurutan dalam satu
  transaksi. Helper bersama `tulisSpkBaru()`/`tulisTenagaSpk()`/
  `peruntukanDariKontribusi()` di BaseController; `hitung()` dan
  `hitungPilihan()` kini mempertahankan kontribusi per pekerjaan.
- Anti-dobel: hitungan pesanan/stok/pencadangan hanya membaca SPK Penyedia
  (`syaratSpkPenyedia()` — dipakai masuk BAST, stok Buku Material lewat
  masukBast, "berjalan"/"dipesan" rencana, sisa kebutuhan Detail SPK,
  tab bahan dipesan Gedung, total SPK Laporan/Dashboard/LPJ/Template).
  BAP/BAST/Invoice untuk SPK Pengingat ditolak server dan panelnya
  disembunyikan di Detail SPK; daftar SPK di Dokumen/Invoice mengecualikan
  Pengingat. Register SPK menampilkan lencana jenis + penyaring jenis;
  jenis dapat dipilih pada formulir SPK manual.
- Detail SPK Pengingat menampilkan panel **Peruntukan Bahan per
  Pekerjaan/Gedung**; cetak SPK Pengingat berjudul "SPK Pengingat
  (Internal)" tanpa blok PIHAK KEDUA dan memuat tabel peruntukan +
  tenaga. Tambah baris manual menggabungkan bahan yang sama bila harga
  dan pajaknya sama (harga berbeda = baris baru); mengubah qty menskalakan
  peruntukan; menghapus baris/SPK menghapuskannya lunak. Skema
  `buku_material` tidak berubah.
- Uji: kontribusi per pekerjaan + pengecualian Pengingat dari "dipesan"
  (HitungPilihanTest), alokasi proporsional + peruntukan (BaseControllerTest).
  Sesudah `git pull`: jalankan `php spark migrate` (000035), lalu
  `composer test` + uji visual.

## 29 November 2026 — CRUD manual Kurva S (tanpa migrasi baru)

- Halaman Kurva S: panel **Kalender Minggu Proyek** (`kurva_minggu`) dan
  **Baris Rencana Kurva S** (`kurva_rencana`) dengan tambah/ubah/hapus
  manual lewat helper `tabel_bantu()`/`form_modal()` (endpoint
  `kurva-s/minggu-simpan`, `kurva-s/minggu-hapus`, `kurva-s/rencana-simpan`,
  `kurva-s/rencana-hapus`; gerbang operator, tercatat audit) — jalur
  manual di luar impor JSON untuk menyusun rencana dari nol atau
  mengoreksi hasil impor. Nomor minggu yang pernah dihapus dihidupkan
  kembali (kunci unik `sekolah_id` + `minggu_ke` tetap dipegang baris
  terhapus); minggu yang dirujuk baris rencana/realisasi simulasi tidak
  dapat dihapus atau diganti nomornya; satu bab hanya satu baris per
  minggu per cakupan gedung; bobot minggu tidak melebihi bobot bab.
  Impor JSON, Buat Rencana Belanja, dan Realisasi Simulasi tidak berubah.
- Halaman Kurva S: peringatan tata kelola deviasi (meniru pola SIBERES) —
  bila deviasi kumulatif pada minggu terakhir yang sudah lewat ≤ -10%,
  judul panel menampilkan lencana "Deviasi ≤ -10%" dan banner di atas
  grafik menyarankan BA Revisi Pekerjaan. Tampilan saja; hitungan kurva
  tidak berubah, tanpa migrasi.
- Halaman Kurva S: penyatuan tampilan menjadi satu tabel mingguan
  (instruksi Wilda) — panel CRUD terpisah dihapus; CRUD minggu kini
  tombol Tambah Minggu di atas tabel mingguan + tombol Ubah per baris
  (hapus dari dalam formulir, penanda `__ID__`), dan baris rencana
  diakses dari tombol Baris Rencana per baris yang membuka baris
  rincian (`baris-detail`) berisi baris bobot minggu itu tersaring
  cakupan tampilan, dengan tambah/ubah/hapus memakai endpoint yang
  sama. Modal dipindah ke `kurva/_modal_crud.php`; berkas
  `_crud_minggu.php`/`_crud_rencana.php` dikosongkan (hapus manual
  dengan `git rm`). Impor JSON, Buat Rencana Belanja, Realisasi
  Simulasi, dan peringatan deviasi tidak berubah.

## 26 November 2026 — migrasi 000034 (Generate SPK dari Biaya Non-Gedung)

- 000034: tautan `spk_detail.biaya_lain_id` (+ indeks) ke baris
  `biaya_lain` sumbernya.
- Halaman Biaya Non-Gedung: tombol **Buat SPK dari Terpilih**
  (`biaya-non-gedung/buat-spk`) membuat satu SPK ber-gedung NULL dari
  baris terpilih (rincian manual: uraian/satuan, qty = volume × periode,
  harga = harga satuan, penanda PPN rincian 0); baris yang sudah tertaut
  ke SPK aktif dilewati (anti-dobel), menampilkan lencana "SPK {nomor}",
  dan kotak centangnya nonaktif. SPK Batal/terhapus membebaskan barisnya.
- `komponenBulk` (`bulk.js`): `kirim()` menerima formulir kedua opsional;
  `pilihSemua` melewati kotak centang nonaktif.

## 26 November 2026 — migrasi 000029–000033

- 000029: Acuan AHSP per sekolah (`ahsp_acuan.sekolah_id`, unik
  `sekolah_id` + `kode_kita`).
- 000030: `sekolah.bulan_bekerja` (cache Bulan Terbuka).
- 000031: Tutup Buku bulanan (`tutup_buku` + `tutup_buku_baris`); Bulan
  Terbuka = bulan terkecil yang belum ditutup.
- 000032: Fase 2 keuangan — kolom rekonsiliasi `tutup_buku`,
  `kas_transaksi.koreksi_ref` (jurnal balik), `penyedia.no_rekening` /
  `nama_bank`; snapshot beku + nomor bukti BKU, SPJ Bulanan, Buku Pajak,
  saldo per kanal tidak boleh minus.
- 000033: kanal pembayaran (`pembayaran.kanal`, bawaan tunai — hanya
  pembayaran non-tunai masuk Buku Bank); baris pembayaran bruto + baris
  pungut pajak terpisah.
- Di luar migrasi: panel gabungan BAP, BAST & Invoice di Detail SPK
  (tombol Buat Invoice membuka modal), isian rupiah rata kanan
  (`data-uang`), Rekap Pemakaian Non-Gedung, tab empat buku gaya BOQ
  sejajar baris aksi, lapisan token desain `--ui-*` + skala huruf
  7 langkah (`docs/Desain_Token.md`), pembungkusan gulir tabel otomatis
  oleh `paginasi.js`.

## 24 November 2026 — migrasi 000028 (Mesin Laporan / Template Laporan)

- Template .xlsx berformat bebas dengan penanda `{{KUNCI}}`, baris berulang
  `RINCIAN_/TENAGA_/KERJA_/REKAP_`, render dibatalkan bila ada penanda tak terisi.
- Menu Laporan → Template Laporan; render dari Detail SPK & halaman Gedung.
- Dokumentasi: `docs/Panduan_Penggunaan.md`, `AGENTS.md`.

## 23 November 2026 — migrasi 000023–000027

- 000023: penyedia "Masyarakat" + `spk.penerima_manual`; tampilan efektif lewat
  `COALESCE(NULLIF(TRIM(...)))`.
- 000024: `bast.bap_id` (1 BAP = 1 BAST); form BAP/BAST jadi modal; tombol cetak
  ikon XS berwarna.
- 000025: `spk_tenaga` (kebutuhan tenaga kerja SPK).
- 000026: `simulasi_realisasi` (Simulasi Mingguan).
- 000027: SPK gabungan (`spk_detail.gedung_id`, `buku_material.gedung_id`).

## 22 November 2026 — migrasi 000012–000022

- 000012: gedung didanai.
- 000013: RAB berjalan (BA Revisi).
- 000014: `bahan_konversi`.
- 000015: audit & akun (`audit_events`, `aktif`, `harus_ganti_sandi`).
- 000016: Rencana Mingguan.
- 000017: aplikasi pengaturan.
- 000018: relasi id analisa/upah.
- 000019: unik bahan_konversi.
- 000020: Kurva S (`kurva_minggu`, `kurva_rencana`).
- 000021: Akses Menu (`akses_menu`).
- 000022: Acuan AHSP Nasional (`ahsp_acuan`, `ahsp_acuan_komponen`).

## 21 November 2026 — migrasi 000001–000011

- 000001: tabel inti PBJ (users, identitas, bahan, penyedia, spk, ...).
- 000002: multi-sekolah.
- 000003: modul perencana (gedung, pekerjaan, analisa, upah, impor_log).
- 000004: kolom soft delete.
- 000005: harga satuan analisa.
- 000006: biaya non-gedung.
- 000007: pajak biaya lain.
- 000008: pembukuan kas.
- 000009: foto progres.
- 000010: dokumen SPK.
- 000011: revisi pekerjaan.

## Cara membaca

Setelah `git pull`, jalankan `php spark migrate` (migrasi terakhir 000028) lalu
cek `docs/Panduan_Instalasi_Upgrade.md` §3.
