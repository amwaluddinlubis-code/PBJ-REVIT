# Panduan Penggunaan Aplikasi Analisa Perencana (PBJ-REVIT)

**Aplikasi pengelolaan pembangunan/revitalisasi sekolah berbasis dokumen perencana** — dari impor RAB perencana, perhitungan kebutuhan bahan & upah, perencanaan belanja, sampai LPJ.

Versi panduan: 30 November 2026 · Terakhir diverifikasi terhadap kode: 30 November 2026 (migrasi 000033) · Aplikasi: PBJ-REVIT (CodeIgniter 4) · Contoh data: SMP Negeri 3 Ranto Baek SATAP

> Catatan: tangkapan layar belum disertakan pada versi ini. Setiap bab menyebut menu, tombol, dan hasil yang harus terlihat agar tetap dapat diikuti.

---

## Daftar Isi

1. Pendahuluan — alur besar aplikasi
2. Memulai — masuk, tampilan, profil & sandi
2a. Konvensi Antarmuka (berlaku di semua modul)
3. Mengelola Sekolah & Pengaturan
4. Impor Dokumen Perencana
5. Dashboard & Panel Perlu Perhatian
6. Gedung & BOQ — kebutuhan bahan, kebutuhan upah, realisasi
7. Biaya Non-Gedung
8. Rencana Belanja & Membuat SPK
9. Pembayaran Upah
10. Master Bahan
11. SPK & Rincian — termasuk Belum Bernomor
12. Survei Harga & Negosiasi
13. BAP & BAST — dan mencetak dokumen
14. Invoice & Jurnal Pembayaran
15. Buku Material & Sisa Bahan
16. Laporan & Ekspor Excel
17. LPJ — sekolah dan per gedung
18. Manajemen Pengguna
19. Menghapus Data dengan Aman
20. Pemecahan Masalah (FAQ)
21. Lampiran — Ringkasan Hasil QA

---

## 1. Pendahuluan — alur besar aplikasi

Aplikasi ini membaca **dokumen RAB perencana** (workbook Excel dari konsultan perencana) dan menjadikannya dasar seluruh pengelolaan pembangunan:

```
Dokumen RAB perencana ──impor──► Analisa AHSP + Harsat (referensi bahan, upah, harga)
                                        │
                                        ▼
                              BOQ per gedung ──► kebutuhan bahan & upah terhitung
                                        │
                                        ▼
                  Rencana Belanja ──► SPK ──► BAP ──► BAST ──► Invoice ──► Jurnal (bayar)
                                        │
                                        ▼
                     Buku Material · Sisa Bahan · Laporan · LPJ per gedung & sekolah
```

Prinsip-prinsip penting:

- **Satu aplikasi, banyak sekolah.** Setiap sekolah datanya terpisah; pindah sekolah lewat pengalih di menu samping.
- **Gedung adalah modul mandiri.** Setiap gedung punya BOQ, kebutuhan bahan, kebutuhan upah, realisasi, dan LPJ sendiri; rekap gabungan ada di tingkat sekolah.
- **Referensi resmi berasal dari dokumen perencana.** Satuan dan harga bahan/upah diambil dari **sheet Analisa** (setiap komponen analisa mencantumkan satuan dan harga satuannya), dan harga satuan pekerjaan resmi diambil dari **sheet Harsat Pekerjaan**.
- **Harga satuan belanja boleh melebihi harga dokumen** (fluktuasi lapangan wajar; selisihnya ditampilkan), tetapi **total belanja keseluruhan tidak boleh melebihi pagu anggaran sekolah** — aplikasi menahan transaksi yang menembus pagu.
- **Rencana belanja adalah turunan kebutuhan**, bukan daftar bebas: paket belanja dibuat dari hitungan kebutuhan bahan/upah per pekerjaan, dan terhitung ulang bila volume pekerjaan berubah.
- **Alur SPK → SPJ bisa diselesaikan dari satu panel.** Sesudah barang diterima, panel gabungan **BAP, BAST & Invoice** di halaman rincian SPK membuat BAP, BAST, dan Invoice sekaligus dari satu tanggal terima (tombol **Buat BAP + BAST + Invoice Sekaligus** bila belum ada BAP), mengarahkan pembayaran ke Jurnal Pembayaran, dan mencetak keempat dokumen dalam satu berkas — lihat Bab 13.
- **Setiap peringatan membawa jalan keluarnya.** Bila suatu halaman menyatakan ada yang kurang — SPK belum punya rincian, bahan belum punya harga, komponen belum tertaut, invoice belum cocok — kalimatnya selalu disertai tautan langsung ke halaman tempat kekurangan itu dilengkapi, jadi tidak perlu bolak-balik mencari menu. Ceklis dokumen di Detail SPK juga menaut ke modul pemilik tiap dokumen (Survei, Negosiasi, Invoice, Jurnal); khusus BAP & BAST, tautannya menuju panel **BAP, BAST & Invoice** di halaman Detail SPK itu sendiri karena pengisiannya kini lengkap di sana.

## 2. Memulai — masuk, tampilan, profil & sandi

Buka alamat aplikasi (di komputer server, mis. `http://localhost:81/pbj-revit/`), lalu masuk dengan nama pengguna dan kata sandi yang diberikan admin. Akun bawaan awal adalah akun **admin**; kata sandi awalnya diberikan terpisah oleh pengelola aplikasi dan tidak dicantumkan di panduan ini.

- **Wajib ganti sandi.** Akun bawaan dan akun yang baru dibuat admin memiliki status *harus ganti sandi*: sesudah masuk, aplikasi langsung mengarahkan ke halaman **Profil** dan menolak membuka menu lain sampai sandi diganti. Ini pengaman, bukan gangguan.
- **Akun nonaktif** tidak dapat masuk. Admin dapat menonaktifkan akun lewat **Pengaturan → Manajemen User**.
- Halaman masuk memakai **tampilan v2** (dua panel). Admin dapat memilih tampilan masuk lain lewat **Pengaturan → Identitas & Pengaturan → Tampilan halaman masuk**.

Sesudah masuk, tampilan utama terdiri dari:

- **Menu samping (kiri)** — berlatar gradasi hijau, berkelompok: **Perencanaan**, **Pembangunan Gedung**, **Belanja**, **Material**, **Keuangan**, **Laporan**, dan **Pengaturan**. Klik nama kelompok untuk membuka/menutup isinya; tombol di topbar menyembunyikan/menampilkan menu samping. Di HP, menu menjadi laci geser.
- **Blok logo statis** di puncak menu samping — memuat logo aplikasi, tulisan "Analisa Perencana", label **Sekolah aktif**, dan pemilih sekolah. Blok ini tidak ikut bergulir saat daftar menu panjang; yang bergulir hanya daftar menu di bawahnya. Saat ukuran huruf diubah (A−/A+), ukuran logo dan blok profil tetap.
- **Topbar** — pencarian bahan, cip nama sekolah aktif, tombol ukuran huruf (A− dan A+), tombol tema gelap/terang, dan menu profil.
- **Notifikasi toast** — setiap operasi simpan/ubah/hapus memunculkan pemberitahuan "Berhasil/Gagal" di kanan atas yang hilang sendiri dalam ±5 detik.

Menu yang terlihat mengikuti **peran** Anda dan pengaturan **Akses Menu** (Bab 18). Bila sebuah menu yang disebut panduan ini tidak tampak, kemungkinan peran Anda tidak diberi akses ke menu tersebut.

### Profil & ganti sandi

Klik avatar/nama Anda di topbar → **Profil**: ubah nama tampilan, dan ganti kata sandi (isi sandi lama + sandi baru). Tombol **Keluar** juga ada di menu yang sama. Setelah sandi berhasil diganti, status *harus ganti sandi* hilang dan seluruh menu terbuka kembali.

## 2a. Konvensi Antarmuka (berlaku di semua modul)

Agar panduan ini tidak mengulang hal yang sama di setiap bab, berikut konvensi yang berlaku di seluruh aplikasi:

- **Tanggal tampil dd/mm/yyyy.** Semua tanggal yang tampil (tabel, laporan, cetakan) memakai format hari/bulan/tahun. Penyimpanan tetap yyyy-mm-dd. Input tanggal juga berpola **dd/mm/yyyy**: ketik 8 digit langsung (garis miring ditambahkan otomatis, mis. ketik 06052026 menjadi 06/05/2026) atau klik **tombol kalender** di sampingnya untuk memilih dari kalender berbahasa Indonesia; tanggal di luar batas yang diperbolehkan (mis. di luar Bulan Terbuka) tidak bisa dipilih dan ketikan yang tidak sah ditandai merah sampai diperbaiki.
- **Isian uang berformat ribuan dan rata kanan.** Field harga/rupiah memakai atribut `data-uang`: nilai tampil dengan pemisah ribuan Indonesia saat diketik dan saat halaman dimuat, dan otomatis dikembalikan ke angka polos sebelum formulir terkirim. Semua isian angka rupiah tampil **rata kanan** dengan angka tabular. Gunakan `type="text"` + `inputmode="numeric"` (bukan `type="number"`).
- **Kartu KPI berikon.** Setiap kartu KPI di seluruh aplikasi (Register SPK, Dashboard, Keuangan, Buku Kas, Invoice, Kemajuan, Laporan, LPJ, Rencana Belanja, Upah, Biaya Non-Gedung) menampilkan tepat satu ikon sesuai maknanya di atas label, terbaca pada tema terang maupun gelap.
- **Tombol aksi berikon dan berwarna menurut jenisnya.** Semua tombol aksi memakai satu ikon + label singkat, dan warnanya sama di seluruh aplikasi: biru untuk Simpan/Tambah/Buat/Catat/Bayar, abu-abu untuk Ubah/Cetak/Lihat/Kembali/Batal/Impor, hijau untuk Unduh/Ekspor, merah garis tepi untuk Hapus/Kosongkan/Batalkan. Jadi warna tombol menunjukkan jenis tindakannya sebelum labelnya dibaca.
- **Select pencarian.** Semua select tunggal otomatis menjadi searchable. Untuk placeholder khusus, pakai `data-placeholder` atau helper `select_cari()`. Panel dropdown dirender sebagai lapisan tetap di `<body>` (portal) agar tidak terpotong. **Pengecualian:** select "Per halaman" pada paginasi tabel adalah select biasa (nilai 10/25/50/100) agar cepat diganti tanpa membuka panel pencarian.
- **Tabel Standar v2.** Setiap tabel daftar mendapat: pencarian langsung, paginasi (bawaan 25 baris per halaman; pengalih halaman hanya tampil bila baris data lebih dari 10), pengurutan klik-header (sadar angka format Indonesia, tanggal, teks; kolom berisi kontrol formulir tidak bisa diurutkan atau ditandai `data-tanpa-urut`), empty state seragam saat saringan kosong, baris judul grup mengikuti baris anaknya, baris total selalu tampil dan tidak dihitung, baris rincian tersinkron dengan pemiliknya, "pilih semua" hanya mencentang baris yang terlihat, dan semua baris tercetak saat print. Status tabel (kata cari, urutan, ukuran halaman, halaman) tersimpan per sesi; tombol **CSV** (ikon unduh) mengunduh baris yang sedang tersaring; header urut membawa `aria-sort`; kotak cari berlabel aksesibel.
- **Informasi bantuan panel.** Penjelasan cara kerja sebuah panel tidak tampil sebagai paragraf di halaman, melainkan di modal baca-saja yang dibuka tombol ikon **?** lingkaran emas tepat sesudah judul panel/halaman (kliknya tidak melipat panel). Modal ditutup lewat tombol **Tutup**, klik di luar modal, atau Esc. Peringatan yang harus segera terlihat, status dinamis, dan petunjuk isian formulir tetap tampil langsung di halaman.
- **Tabel lebar** otomatis dibungkus aplikasi dengan wadah gulir horizontal — kolom paling kanan tetap dapat dicapai dengan menggeser tabelnya, dan seluruh halaman tidak ikut melebar. Pada tabel yang tidak dibungkus, kepala tabel menempel (sticky) saat digulir.
- **Modal konfirmasi.** Setiap tombol Hapus membuka modal konfirmasi gaya TailAdmin; data tidak terhapus sebelum menekan **Ya, Hapus**. Esc atau klik di luar menutup.
- **Formulir modal CRUD.** Tambah/Ubah pada semua modul kini terbuka sebagai modal berisi tombol **Batal**, **Simpan**, dan — pada mode Ubah — **Hapus**; judul modal rata kiri pada pita kepala yang sedikit lebih gelap (kaki tombol juga), label isian duduk di garis tepi kotak isian dengan tanda * merah untuk isian wajib, dan bila isian wajib masih kosong muncul tooltip merah penunjuk isiannya. Menyimpan tidak memuat ulang seluruh halaman secara kasar, dan pesan galat tampil di dalam modal.
- **Tema terang/gelap** (tombol bulan di topbar) dan **ukuran huruf** (A−/A+) diingat oleh peramban. Saat zoom in/out, ukuran logo dan blok profil di sidebar tetap (zoom balik).
- **Tautan lintas modul.** Setiap peringatan/keadaan kosong menyertakan tautan langsung ke halaman tempat kekurangan itu dilengkapi (mis. bahan tanpa harga → Master Bahan, SPK tanpa rincian → Detail SPK, invoice tak cocok → Register Invoice).

## 3. Mengelola Sekolah & Pengaturan

### Menambah & memilih sekolah

Menu **Pengaturan → Kelola Sekolah**: daftar semua sekolah, tombol tambah sekolah baru (form singkat: nama sekolah), pindah sekolah aktif, dan hapus sekolah yang masih kosong. Sekolah yang baru dibuat selanjutnya dilengkapi identitasnya di halaman Pengaturan.

### Pengaturan sekolah aktif

Menu **Pengaturan → Identitas & Pengaturan** berisi lima kelompok untuk sekolah yang sedang aktif:

1. **Identitas Sekolah** — nama, NPSN, alamat, desa/kecamatan/kabupaten/provinsi, tahun anggaran, paket pekerjaan, dan **Buku Terbuka** (baca-saja; turunan Tutup Buku Bulanan, lihat di bawah).
2. **Pagu Anggaran** — total anggaran (pagu) sekolah; ditampilkan juga belanja terbayar dan sisa pagu. Pagu ini yang menjadi kunci kontrol total belanja. Angka boleh diketik berformat ribuan (mis. `2.540.292.000`). Menurunkan pagu di bawah belanja yang sudah tercatat diberi **peringatan** saat disimpan.
3. **Kop Surat** — baris kop pemerintah dan dinas untuk dokumen cetak, alamat pada kop, dan **Logo Pemda**: unggah berkas gambar (JPG/PNG/WebP, maks 5 MB) lalu simpan — logo tampil di kiri kop semua lembar cetak (teks kop tetap di tengah, nama sekolah tampil huruf besar). Logo yang sudah terunggah terlihat pratinjaunya dan dapat diganti (unggah berkas baru) atau dihapus (centang **Hapus logo pemda saat menyimpan**). Semua lembar cetak berkop memakai kertas **A4** (papan nama kegiatan dikecualikan — formatnya memang besar).
4. **Panitia & Penandatangan** — kepala sekolah (beserta NIP), ketua, sekretaris, bendahara, pelaksana, dan nama-nama yang menandatangani dokumen. Nama **Bendahara** mengisi blok tanda tangan Bendahara pada cetakan Daftar Pembayaran Upah dan Buku Kas (bila kosong, blok itu memakai nama sekretaris seperti sebelumnya).
5. **Pengaturan Lanjutan** (terlipat) — pemeriksa, toko/penyedia bawaan, tanggal survei.

### Tutup Buku Bulanan & Bulan Terbuka (kunci pencatatan)

Buku kas ditutup **per bulan, berurutan Januari–Desember** dalam tahun anggaran, lewat panel **Tutup Buku Bulanan** di halaman **Buku Kas** tab **Buku Kas Umum** (paling bawah). **Bulan Terbuka** adalah bulan terkecil yang belum ditutup — bulan inilah yang terbuka untuk pencatatan uang. Sesudah satu bulan ditutup, saldo akhirnya dibekukan dan menjadi saldo awal bulan berikutnya, dan semua formulir pencatatan uang otomatis mengarah ke bulan berikutnya (bulan n+1).

Semua pencatatan arus kas — **pembayaran invoice melalui Jurnal Pembayaran**, **pembayaran upah**, **transaksi kas manual**, **bukti setor**, **penerimaan dana**, dan **tanggal invoice** — hanya diterima bila **tanggalnya jatuh di Bulan Terbuka**; tanggal di bulan yang sudah tertutup ditolak dengan pesan yang menyebut buku yang berlaku. Penghapusan transaksi bulan tertutup juga ditolak. Tanggal dokumen operasional (SPK, BAP, BAST) tidak ikut dikunci server — tetapi pemilih tanggalnya memakai Bulan Terbuka yang sama: tanggal bawaan mengarah ke bulan itu dan kalender hanya menawarkan tanggal di dalamnya (tanggal lama yang sudah tersimpan tetap tampil apa adanya saat diubah).

**Satu aturan tanggal bawaan form Keuangan**: tanggal bawaan Penerimaan, Kas Manual/Tarik Tunai, Bukti Setor, dan Upah adalah **hari ini bila jatuh di Bulan Terbuka**, selain itu **tanggal pencatatan terakhir di Bulan Terbuka** (belum ada pencatatan bulan itu: awal Bulan Terbuka) — lengkap dengan label asal tanggal di bawah isian. Tanggal bawaan tidak lagi hari ini mentah di luar Bulan Terbuka dan tidak lagi tanggal 1 yang bisa mendahului kewajiban. Selain itu, **pembayaran dicatat kronologis**: tanggal pada Jurnal Pembayaran dan Pembayaran Upah **tidak boleh sebelum pencatatan terakhir** di pembukuan (transaksi uang terakhir yang tercatat di semua buku). Isian tanggal bawaan mengarah ke tanggal pencatatan terakhir itu, tanggal sebelumnya nonaktif pada pemilih tanggal, dan server menolak tanggal yang lebih awal. Semua pembayaran juga **memvalidasi saldo**: pembayaran yang membuat saldo kanal (bank/kas tunai) minus pada tanggal mana pun ditolak.

**Menutup buku** hanya dapat dilakukan **bendahara**. Pajak yang belum disetor atau invoice yang belum dibayar pada bulan itu hanya menjadi **peringatan**, bukan penghalang. **Membuka kembali** buku yang sudah ditutup hanya dapat dilakukan **admin** dengan alasan tertulis (tercatat di Jejak Audit), dan membatalkan penutupan bulan itu beserta bulan-bulan sesudahnya — jadi koreksi data bulan lama selalu lewat buka kembali berurutan, bukan mengubah diam-diam.

> Sekolah yang baru memakai kunci ini perlu menutup buku mulai Januari secara berurutan (satu klik per bulan) sampai Bulan Terbuka mencapai bulan berjalan, barulah pencatatan bulan berjalan diterima kembali.

Di halaman yang sama ada **Master Penyedia**: tambah, **Ubah**, dan hapus toko/rekanan yang dipakai pada SPK dan invoice. Menambah penyedia dengan nama yang sama seperti yang sudah ada diberi **peringatan** (tidak ditolak — mungkin memang toko berbeda). Isi juga **nomor rekening & nama bank** penyedia — pembayaran bank (Jurnal Pembayaran) **ditolak** untuk penyedia yang belum punya nomor rekening (pembelian dari Masyarakat dikecualikan). Tahun anggaran yang dikosongkan saat membuat sekolah baru terisi **tahun berjalan**.

## 4. Impor Dokumen Perencana

Menu **Perencanaan → Impor Dokumen Perencana**. Ada dua format yang dikenali otomatis: **workbook RAB perencana** (format konsultan) dan **template manual** (format aplikasi sendiri). Impor hanya dapat dijalankan oleh peran **operator** dan **admin**.

### Tahap peninjauan & pemetaan sheet

Sesudah berkas dipilih (cara apa pun), impor **tidak langsung menulis ke tabel**. Anda dibawa ke halaman **Tinjau & Petakan Impor** yang memuat seluruh sheet berkas beserta jenis terdeteksinya, jumlah baris, dan total nilainya. Pada tahap ini Anda dapat:

1. **Melewati sheet** yang tidak akan diimpor (pilihan *Lewati*) — misalnya sheet BOQ gedung yang tidak termasuk paket yang didanai, atau sheet duplikat.
2. **Memetakan tujuan tiap sheet**: *Gedung* (menjadi BOQ sebuah gedung), *Biaya Non-Gedung* (menjadi baris biaya non-gedung), atau *Data Referensi* (daftar harga, analisa, harsat, rekap pagu, data sekolah — khusus sheet referensi).
3. **Mengubah nama gedung** tujuan sebelum impor.

Sheet yang tidak ingin diimpor juga bisa dibuang dari daftar dengan tombol **Hapus** pada barisnya — baris terhapus dianggap **Dilewati** (data lama yang sudah ada tidak berubah), berpindah ke bagian bawah daftar supaya daftar aktif tetap ringkas, dan masih bisa dikembalikan dengan tombol **Kembalikan** sebelum impor dijalankan (tujuan impornya pulih seperti semula). Sesudah Anda menekan **Impor Sekarang**, muncul **dialog Konfirmasi Impor** yang merangkum persis apa yang akan diimpor menurut pemetaan Anda saat itu: daftar sheet yang akan diimpor per tujuan (Gedung, Biaya Non-Gedung, Data Referensi) beserta jumlah baris dan nilainya, serta total nilai keseluruhan — sheet yang dilewati hanya disebut jumlahnya, tidak dirinci. Periksa ringkasan itu, lalu tekan **Ya, Impor Sekarang** untuk menulis data — atau **Batal** untuk kembali memeriksa. Tombol **Batal — Jangan Impor** membatalkan tahap tanpa mengubah data apa pun. Saran bawaan aplikasi mengikuti deteksi otomatis (sheet BOQ → Gedung, *Prcn dan pgws*, *ADMINISTRASI* & *Perabot* → Biaya Non-Gedung, sheet kerja/gambar → Lewati), jadi untuk berkas yang rapi Anda cukup memeriksa sekilas lalu mengimpor.

### Cara mengimpor workbook perencana

1. **Pilih sekolah tujuan** pada formulir (setiap cara impor punya pemilih sekolahnya sendiri; sekolah aktif otomatis berpindah ke tujuan).
2. Pilih salah satu dari tiga cara:
   - **Cara 1 — Dari Folder (disarankan):** salin berkas `.xlsx` ke folder `writable/impor` di folder aplikasi, muat ulang halaman, pilih berkasnya, klik impor. Cara ini **tanpa batas ukuran berkas**.
   - **Cara 2 — Impor Ulang:** mengimpor ulang berkas terakhir yang pernah diunggah (tersimpan di server).
   - **Cara 3 — Unggah:** pilih berkas dari komputer. Bila gagal karena ukuran (berkas perencana umumnya 8–17 MB), pakai Cara 1.

Halaman impor: satu pemilih **Sekolah tujuan impor** di atas berlaku untuk ketiga cara. Cara 1 tidak lagi menampilkan alamat folder mentah — klik **Salin Alamat Folder** untuk menyalinnya. Cara 3 memakai tombol **Pilih Berkas** dan menampilkan nama berkas terpilih. (Audit GUI 12 Des 2026.)
3. Tunggu sampai selesai (workbook besar perlu beberapa detik sampai ±1 menit; jangan tutup halaman).

Sesudah impor berhasil, pesan sukses langsung memuat **verifikasi anggaran**: total BOQ seluruh gedung aktif dibandingkan dengan pagu anggaran sekolah. Perbandingan yang sama selalu tampil di panel **Verifikasi Anggaran** di halaman Impor dan di baris bawah panel Pembangunan Gedung pada Dashboard — total BOQ adalah penjumlahan biaya (volume × harga satuan) semua pekerjaan dari gedung yang aktif, ditambah **biaya non-gedung** (Bab 7), pagu diambil dari isian di Pengaturan, dan selisihnya diberi status *Sesuai / Di bawah pagu / Melebihi pagu*. Bila total BOQ melebihi pagu, periksa kembali gedung mana saja yang memang termasuk paket yang didanai, atau sesuaikan pagu di Pengaturan bila ada perubahan anggaran resmi.

Yang dibaca dari workbook: daftar analisa AHSP beserta komponennya (bahan, upah, alat — lengkap dengan satuan dan harga per komponen), harga satuan pekerjaan dari sheet Harsat, BOQ tiap gedung, daftar harga, dan total bantuan dari Rekap RAB. **Mengimpor ulang berkas yang sama aman** — gedung dan analisa diperbarui, bukan digandakan.

Sesudah impor, periksa panel **Riwayat & Verifikasi** di halaman yang sama: jumlah gedung, analisa, komponen, dan **komponen belum tertaut**. Dengan cara baca saat ini komponen seharusnya tertaut semua (0 belum tertaut). Bila masih ada yang belum tertaut, panel di halaman impor menyediakan saran padanan bahan — tautkan satu per satu atau gunakan **tautkan massal** untuk saran yang kemiripannya tinggi.

### Template manual (jalur pasti untuk RAB format apa pun)

Bila workbook perencana tidak terbaca rapi (perencana lain, PDF, atau hitungan manual):

1. Klik **Unduh Template Kosong** — berkas Excel berisi 6 sheet: Petunjuk, Sekolah, Harga, Analisa, Harsat, BOQ, lengkap dengan baris CONTOH (baris contoh diawali kata "CONTOH" dan dilewati saat impor).
2. Isi kelima sheet data:
   - **Sekolah** — identitas dan total anggaran (format kunci–nilai).
   - **Harga** — daftar bahan & upah: kode, jenis (Bahan/Upah), nama, satuan, harga.
   - **Analisa** — satu baris per komponen: kode analisa, uraian pekerjaan, satuan pekerjaan, jenis komponen, nama komponen, koefisien, satuan komponen, dan **Harga Komponen** (harga per satuan komponen, mis. Semen Rp 1.860 per **kg**).
   - **Harsat** — harga satuan pekerjaan resmi per kode analisa.
   - **BOQ** — satu baris per pekerjaan per gedung: gedung, bab, uraian, kode analisa, volume, satuan, dan kolom Harga Satuan (opsional).
3. Impor berkasnya lewat salah satu dari tiga cara di atas — aplikasi mengenali format template secara otomatis.

**Urutan acuan harga pekerjaan** saat impor template: (1) kolom Harga Satuan di BOQ bila diisi; (2) sheet Harsat; (3) hitungan dari komponen Analisa.

Sebaliknya, data sekolah aktif dapat **diekspor menjadi template terisi** (tombol **Ekspor Template Terisi**) untuk diperiksa/dikoreksi di Excel lalu diimpor kembali.

### Pembersihan Hasil Impor

Menu **Perencanaan → Pembersihan Hasil Impor** merapikan sisa-sisa impor workbook perencana yang tidak terbaca sempurna: halaman ini menampilkan temuan (mis. analisa tanpa komponen, komponen yang belum tertaut ke master bahan/upah, atau baris ganda), dan Anda dapat membersihkannya dari sana sesudah meninjau daftarnya. Jalankan halaman ini bila sesudah impor ada angka kebutuhan yang terasa janggal, sebelum mulai menyusun rencana belanja.

### Menu Analisa Pekerjaan

Menu **Perencanaan → Analisa Pekerjaan** adalah jantung hitungan aplikasi: daftar analisa (AHSP) sekolah beserta harga satuannya. Buka satu analisa untuk melihat dan mengurus **komponennya** — bahan, upah, dan peralatan beserta koefisien dan tarifnya:

- Komponen dapat **ditambah, diubah, dan dihapus**; harga satuan analisa terhitung ulang dari komponennya. Saat menambah komponen jenis Bahan, memilih bahan dari master mengisi otomatis nama komponen, satuan, dan tarifnya (tarif = harga acuan bahan: negosiasi, lalu penawaran, lalu harga RAB) — ketiganya tetap bisa diubah sebelum disimpan. Editor komponen berjalan di **modal live** — ubah koefisien atau tarif, nilai koefisien × tarif terhitung langsung saat mengetik, dan penyimpanan dilakukan lewat AJAX tanpa memuat ulang halaman (tabel & ringkasan disegarkan otomatis). **Bahan yang sama tidak dapat ditambahkan dua kali** dalam satu analisa — ubah koefisien baris yang ada.
- Komponen yang belum tertaut ke master bahan/upah dikumpulkan di panel **Komponen Belum Tertaut** — tautkan dari sana agar kebutuhan bahan/upah terbaca di BOQ dan Rencana Belanja.
- Untuk bahan yang satuan komponennya berbeda dari satuan beli master (mis. semen kg → zak), isi **konversi satuan manual** pada komponennya; konversi manual ini mengalahkan konversi bawaan aplikasi di semua hitungan.
- Bila analisa berpadanan dengan **Acuan AHSP sekolah ini**, kolom **Koef. Acuan** dan **Nilai Acuan** tampil di samping setiap komponen, dan koefisien acuan ditampilkan sebagai petunjuk di modal Ubah. Acuan hanya pembanding — perbaikan koefisien tetap dilakukan di sini; tidak ada tombol yang menyalin koefisien acuan otomatis.
- Panel **Dipakai di Pekerjaan** di bawah analisa menampilkan daftar pekerjaan + gedung yang memakai analisa ini (lewat relasi id, cadangan kode), masing-masing bertautan ke baris pekerjaan itu di BOQ gedungnya (halaman digulir, baris disorot, rinciannya terbuka).
- Pencarian di halaman Analisa juga menemukan analisa dari **nama bahan/komponen** di baliknya (indeks cari per baris), tanpa mencemari pengurutan kolom dan ekspor CSV.

### Memeriksa Analisa — Acuan AHSP Nasional & Validasi Harga Satuan

Dua menu pemeriksaan membantu memastikan analisa dan harga pekerjaan sekolah masuk akal:

- **Acuan AHSP** (tab **Acuan AHSP** di menu **Perencanaan → Analisa Pekerjaan**; tautan lama `acuan` dialihkan ke tab ini, halaman banding per item tetap di `acuan/{id}`): membandingkan **koefisien** analisa sekolah (dari dokumen perencana) terhadap set acuan **milik sekolah itu sendiri**, yang disalin dari acuan nasional **SE Dirjen Bina Konstruksi 68/SE/Dk/2024** (dasar Permen PUPR 8/2023). Setiap sekolah punya salinannya sendiri — set satu sekolah tidak mengubah sekolah lain. Pencocokan lewat kode analisa; harga acuan dihitung ulang memakai tarif komponen sekolah sendiri, sehingga yang dibandingkan murni koefisiennya. Sekolah baru otomatis menerima salinan acuan nasional saat dibuat; sekolah yang setnya masih kosong menampilkannya sebagai keadaan kosong dengan tombol **Siapkan Acuan dari Nasional**. Dari folder aplikasi, acuan juga bisa dimuat per sasaran: `php spark impor:acuan` (templat nasional), `php spark impor:acuan <id-sekolah>`, atau `php spark impor:acuan semua`. Halaman ini **hanya pembanding** — perbaikan koefisien tetap dilakukan di **Analisa Pekerjaan**; tidak ada tombol yang menyalin koefisien acuan secara otomatis.
- **Validasi Harga Satuan** (tab **Validasi Harga** di menu **Material → Master Bahan & Upah**, sesudah tab Dipakai/Tidak Dipakai Gedung; tautan lama `validasi-harga` dialihkan ke tab ini): **satu daftar gabungan** semua kode analisa bermasalah — harga satuan pekerjaan berbeda antar pekerjaan berkode sama dan/atau berbeda dari kalkulasi komponen analisanya — satu baris satu kode, bisa disaring chip **Semua · Beda antar pekerjaan · Beda kalkulasi** dan dicari. Tiap baris menampilkan **Harga Sekarang di Pekerjaan** (tiap nilai × jumlah pekerjaan; merah menyimpang, hijau sudah acuan) berhadapan dengan **Harga Acuan Disarankan** (kalkulasi komponen bila ada, selain itu harga yang paling banyak dipakai; Harsat RAB ditampilkan sebagai pertimbangan) dan selisih nilai bila disamakan. **Centang** kode yang akan disamakan (atau **Pilih Semua** yang tampil) lalu **Samakan Terpilih** — konfirmasi menyebut jumlah kode, pekerjaan yang berubah, dan total selisih nilai; kode yang tidak dicentang tidak berubah, dan tiap kode tercatat di jejak audit. Tombol **Samakan** per baris memakai jalur yang sama untuk satu kode; harga lain yang sudah dipakai pekerjaan ada di menu **Harga Lain** — harga **Rp 0** tidak pernah jadi acuan disarankan dan hanya bisa dipilih dari menu itu dengan konfirmasi eksplisit bahwa nilai pekerjaan berkode itu menjadi nol. Harga berjalan yang berasal dari BA Revisi yang sudah disahkan **tidak disentuh** oleh penyamaan ini. Tindakan menyamakan harga hanya untuk peran **operator** dan **admin**.

## 5. Dashboard & Panel Perlu Perhatian

Dashboard merangkum sekolah aktif: **Total RAB**, **Total SPK Terdaftar**, **Realisasi Dibayar** (bersih sesudah PPh 22), dan **Sisa Anggaran** (Total RAB gedung − realisasi), ditambah **Pencadangan SPK Belum Terbayar** (nilai SPK Aktif dan Menunggu Bayar yang belum terbayar) dan **Pagu Tersedia untuk SPK Baru** (pagu anggaran − terbayar − pencadangan). Karena dasarnya berbeda — Sisa Anggaran dari Total RAB gedung, Pagu Tersedia dari pagu anggaran — keduanya memang bisa berbeda besar; keterangan di bawah tiap kartu menjelaskannya. Panel **Perlu Tindak Lanjut** adalah satu-satunya tempat pekerjaan keuangan yang menggantung ditampilkan — BAST yang belum di-invoice, invoice yang belum dibayar, pajak masa lampau yang belum disetor, dan buku bulan lewat yang belum ditutup — masing-masing dengan lencana umur hari (kuning mulai 30 hari, merah mulai 90 hari) dan tautan ke modulnya. Persen perubahan pada panel Pembangunan Gedung ditampilkan dua desimal bila sangat kecil (mis. 0,01%) agar perubahan bukan nol tidak terbaca 0,0%; persen fisik di sidebar memakai format satu desimal yang sama dengan tabel Dashboard.

Panel **Pembangunan Gedung — Dari Dokumen Perencana** membandingkan, per gedung aktif:
- **Nilai BOQ Asli** = angka BOQ dokumen perencana yang tersimpan pada gedung itu (terisi saat impor workbook). Nilai ini **beku**: tidak berubah oleh edit volume/harga pekerjaan — betulkan hanya lewat isian *Nilai BOQ dokumen* pada panel Ubah Gedung bila angka dokumennya memang direvisi,
- **Nilai Analisa** = nilai AHSP berjalan (total verifikasi anggaran),
- **Perubahan** = selisihnya bertanda +/− dan persennya terhadap BOQ asli, dengan baris total di kaki tabel.

Perbandingan inilah yang menunjukkan dampak perbaikan harga/tarif analisa terhadap nilai gedung. Panel **Ringkasan per SPK** menampilkan nomor, tanggal, penyedia, paket, jumlah bahan, nilai, dan status otomatis per SPK (Aktif/Menunggu Bayar/Selesai/Batal — lihat Bab 11).

Panel kuning **Perlu Perhatian (n)** berikon peringatan menandai hal yang harus diperiksa, masing-masing dengan tautan langsung ke halaman pemilik datanya:
- kemajuan fisik ≥ 50% tetapi **dana tahap 2 (30%) belum diterima** (ajukan pencairan di Penerimaan Dana),
- **baris rincian SPK yang belum bernomor SPK** (pasangkan nomornya),
- **invoice yang nilainya tidak sama** dengan total SPK-nya (periksa di Register Invoice),
- **sisa bahan negatif** (pemakaian melebihi RAB),
- **pola pemecahan pembelian** (pembelian besar yang dicicil lewat SPK kecil berturut-turut),
- **ALERT MASTER**: bahan/jenis tenaga sama dengan satuan atau harga berbeda,
- **bahan tanpa harga acuan** (terhitung 0 di kebutuhan & rencana belanja),
- **jenis upah tanpa tarif** (terhitung 0 di kebutuhan upah).

Panel **Biaya Non-Gedung** berdiri sendiri di bawah panel gedung: merinci kelompok, uraian, dan jumlah seluruh biaya non-gedung sekolah aktif beserta totalnya (tidak digabung ke total panel gedung).

Di bawah panel utama tampil juga **verifikasi anggaran**: total BOQ gedung aktif + biaya non-gedung dibandingkan dengan pagu anggaran, beserta selisih dan status (sesuai/melebihi).

## 6. Gedung & BOQ — kebutuhan bahan, kebutuhan upah, realisasi

Menu **Pembangunan Gedung → Kelola Gedung** (atau klik nama gedung di menu samping). Setiap gedung dapat ditambah, diubah namanya, dan dihapus (menghapus gedung ikut menandai BOQ dan realisasinya).

Tepat di bawahnya ada menu **Semua Gedung**: halaman hanya-baca akumulasi **gedung yang didanai** sekolah aktif, seperti halaman gedung tetapi angkanya gabungan. Tabnya **Ringkasan** (per gedung + total: nilai BOQ beku, nilai analisa, realisasi dan persen fisik gabungan, kebutuhan bahan/upah, nilai SPK, invoice terbayar, upah dibayar), **BOQ Pekerjaan** (pekerjaan dengan Bab, nama, kode analisa, dan satuan yang sama di beberapa gedung digabung menjadi satu baris — kolom Gedung menampilkan lencana jumlah gedung di atas dan tiap gedung satu baris rapi (nama di kiri, volume di kanan), volume dan jumlah dijumlahkan, harga yang berbeda antar gedung tampil sebagai rentang, dan tombol Detail-nya membuka kebutuhan bahan dan tenaga kerja gabungan; baris tanpa kembaran tampil per gedung asal; klik nama gedung penyumbang membuka modal detail kebutuhan pekerjaan itu untuk gedung tersebut saja (bentuk sama seperti Detail gabungan); tombol **Detail** berikon mata di kolom Aksi tiap baris membuka modal hanya-baca rincian kebutuhan bahan dan tenaga kerja pekerjaan itu — tab Bahan | Tenaga Kerja berisi koefisien AHSP, kebutuhan total (volume berjalan × koefisien), satuan, harga satuan, dan jumlah, ditutup total bahan, total tenaga kerja, dan total analisa yang dicocokkan dengan harga berjalan pekerjaan; pekerjaan tanpa komponen AHSP tampil kosong berpanduan), **Kebutuhan Bahan** dan **Kebutuhan Upah** (gabungan dengan rincian per gedung), **Realisasi** (kemajuan per pekerjaan + riwayat terakhir), dan **LPJ Gabungan** (rekap per gedung + total, tautan LPJ/cetak per gedung dan RAB Gabungan gedung didanai). Gedung yang tidak didanai tidak ikut dihitung. Mengubah data tetap dilakukan di gedung asal (rincian per gedung Kebutuhan Bahan/Upah tertaut ke tab kebutuhan gedung asal, Ringkasan/Realisasi ke detail gedung asal); bila belum ada gedung didanai, halaman menampilkan panduan menandainya di Kelola Gedung. Hak aksesnya mengikuti menu Kelola Gedung.

Halaman detail gedung mempunyai empat tab:

### Tab BOQ Pekerjaan

Daftar pekerjaan gedung itu: bab/kelompok, uraian, kode analisa, volume, satuan, harga satuan, dan jumlah. Volume dapat **diubah langsung** di barisnya (kebutuhan bahan/upah dan nilai gedung terhitung ulang), tetapi **tidak boleh lebih kecil dari realisasi yang sudah tercatat**. Pekerjaan baru dapat ditambah; pekerjaan dapat dihapus lewat tombol hapus (dengan modal konfirmasi).

Pada **Tambah Pekerjaan Manual**, kode analisa dipilih dari daftar master Analisa (bukan diketik bebas — salah ketik membuat pekerjaan diam-diam tidak tertaut kebutuhan bahan/upah, dan kode yang tidak dikenal ditolak aplikasi). Memilih analisa **mengisi satuan dan harga satuan otomatis** dari analisa itu (tetap boleh diubah), dan isian bab menyarankan bab-bab yang sudah ada di gedung tersebut.

Hal yang perlu diketahui:
- **Subtotal per bab** tampil pada baris judul bab (kolom Jumlah Berjalan = jumlah seluruh Jumlah Berjalan pekerjaan dalam bab itu), dihitung atas semua baris bab tersebut (bukan hanya yang tampil di halaman paginasi aktif).
- **Lipat bab**: tombol panah di awal baris judul bab melipat/membuka seluruh baris pekerjaan bab itu — subtotal bab tetap terlihat saat terlipat, jadi daftar panjang bisa diringkas per bab. Keadaan lipatan diingat per gedung di peramban yang sama. Mengarahkan kursor ke nama pekerjaan mengubah warna hurufnya menjadi kuning (tanpa latar biru).
- **Kode analisa** pada baris pekerjaan adalah tautan ke halaman analisa itu; nama pekerjaan yang punya analisa dapat diklik untuk membuka rincian bahan & upah di tempat. Tombol **Detail** berikon mata di kolom Aksi tiap baris juga membuka modal hanya-baca rincian kebutuhan bahan dan tenaga kerja pekerjaan itu (tab Bahan | Tenaga Kerja, kebutuhan total = volume berjalan × koefisien AHSP, total bahan/upah/analisa dicocokkan dengan harga berjalan) — modal yang sama dengan tab BOQ Pekerjaan di menu Semua Gedung.
- **Dasar nilai pekerjaan** adalah hasil AHSP: harga berjalan = harga revisi yang disahkan (bila ada) > jumlah koefisien × tarif komponen analisa terkini (tarif upah memakai yang terbesar antara tarif komponen dan Master Upah) > harga satuan dokumen BOQ (hanya untuk pekerjaan tanpa analisa/komponen). Total BOQ dashboard, verifikasi anggaran, nilai realisasi, Kurva S, dan RAB Gabungan LPJ semuanya memakai dasar ini.

### Tab Kebutuhan Bahan

Hitungan kebutuhan bahan gedung ini: untuk setiap bahan — satuan **komponen** dari analisa (mis. kg), jumlah kebutuhan, satuan **beli** (mis. zak), jumlah beli, dan nilai rupiahnya. Konversi yang dipakai: semen kg → zak (÷50), pasir kg → m³ (÷1.400), kerikil/batu kg → m³ (÷1.600), keramik bh → ktk (sesuai ukuran). Bila ada komponen yang belum tertaut ke master bahan, formulir penautan tersedia di tab ini.

### Tab Kebutuhan Upah

Hitungan kebutuhan tenaga per jenis: **Pekerja** dan **Tukang** — dua jenis kanonik master upah. Orang-hari (OH) dihasilkan dari perkalian volume × koefisien analisa, tarif per OH dari master upah, dan total upahnya dijumlahkan per jenis.

### Tab Realisasi

Catatan realisasi fisik per tanggal: persen atau volume terealisasi dan keterangan. Persen fisik gedung dihitung dari catatan ini dan tampil di daftar gedung, dashboard, dan LPJ. Isian volume pada baris pekerjaan **berawalan sisa volume** (volume berjalan dikurangi yang sudah terealisasi) — ubah bila yang terealisasi minggu ini hanya sebagian.

### BA Revisi Pekerjaan & RAB Berjalan

Di lapangan, pekerjaan dapat berubah: volume bertambah/berkurang, pekerjaan baru muncul, atau pekerjaan diganti/dihapus. Menu **Pembangunan Gedung → BA Revisi Pekerjaan** mencatat perubahan itu secara resmi:

- Setiap revisi dicatat dengan jenisnya (**volume, baru, ganti, hapus**), uraian perubahan, dan nomor berita acaranya. Revisi yang dicatat berstatus **draft** dan **belum mengubah angka apa pun**.
- Formulir revisi **menyaring pekerjaan menurut gedung terpilih**, dan memilih pekerjaan **mengisi volume, harga, satuan, dan nama** dari nilai berjalannya (tetap boleh diubah); memilih analisa pengganti mengisi harga satuannya dari hitungan AHSP analisa itu. **Ringkasan perubahan dibuat otomatis** dari selisih terhitung bila dikosongkan, dan aplikasi memperingatkan bila sudah ada draft sejenis untuk pekerjaan yang sama.
- Pengesahan ditolak bila revisi membuat **volume berjalan lebih kecil dari realisasi yang sudah tercatat** — sesuaikan volume revisi atau koreksi realisasinya terlebih dahulu.
- **Pengesahan revisi hanya dapat dilakukan peran ketua, kepsek, atau admin** — bukan pencatat revisi biasa. Gunakan tombol **Sahkan** pada baris revisi; tindakan ini tercatat di Jejak Audit.
- Sesudah berita acara ditandatangani dan revisi **disahkan**, barulah **RAB berjalan** pekerjaan itu bergerak (volume/harga revisi). **RAB awal tidak pernah berubah** — yang tampil di BOQ dan hitungan kebutuhan adalah nilai berjalan, dan riwayat perubahannya tersimpan di halaman ini.
- Berita acara revisi dapat **dicetak** untuk ditandatangani Kepala Sekolah, Ketua P2SP, dan Tim Teknis.

Prinsip yang sama berlaku untuk harga: nilai BOQ di Dashboard adalah gabungan nilai asli dokumen dan nilai hasil hitungan analisa berjalan; selisih keduanya ditampilkan berdampingan di panel Dashboard agar keputusan revisi anggaran (BA Revisi ke pemberi bantuan) punya dasar angka.

### Kurva S
> Catatan tampilan (12 Des 2026): halaman Kurva S diperbaiki dari error; tabel BOQ bergulir di dalam panel dengan kolom aksi tetap terlihat, tombol berbahaya Kelola Gedung/BA Revisi berada di zona bahaya bawah tabel, field BA Revisi tampil sesuai jenis revisi, dan unggah Foto Progres memakai tombol Pilih Berkas.


Menu **Pembangunan Gedung → Kurva S** menggambar garis rencana kumulatif melawan realisasi kumulatif mingguan (dari catatan realisasi BOQ), dalam format dokumen jadwal Juknis:

- Bila **rencana resmi Time Schedule perencana** sudah diimpor (berkas JSON kurva, tombol impor di halaman ini), garis rencana memakai bobot resmi per minggu kalender proyek itu.
- Bila belum diimpor, garis rencana digambar sebagai **kurva S perkiraan** mengikuti tanggal SPK gedung — cukup untuk memantau keterlambatan secara kasar, tetapi imporlah rencana resmi agar perbandingannya sahih.
- **Tombol Buat Rencana Belanja di setiap baris minggu** (hanya bila rencana resmi sudah diimpor): membuat Rencana Mingguan untuk minggu itu dengan target pekerjaan terisi otomatis dari kurva — angka rencana kerja dan persen tidak diketik ulang, dan rencana belanjanya langsung tercatat kebutuhan pekerjaannya. Pada tampilan Total Sekolah, tombol membuat rencana untuk semua gedung sekaligus; pada tampilan per gedung, untuk gedung itu. Minggu yang rencananya sudah ada menampilkan tombol **Lihat Rencana** — rencana yang sudah bertarget tidak pernah ditimpa.
- **Kolom Realisasi Simulasi** (tampilan per gedung): isi persen realisasi minggu itu untuk mesin Simulasi Mingguan langsung dari tabel ini. Nilainya sama dengan formulir masukan di halaman Simulasi Mingguan — cukup isi di salah satu tempat, keduanya membaca dan menulis data yang sama. Menurunkan nilai minggu yang sudah tercatat diberi **peringatan** karena kumulatif realisasi ikut menurun.
- **Peringatan deviasi -10%**: bila deviasi kumulatif (realisasi kumulatif − rencana kumulatif) pada minggu terakhir yang sudah lewat mencapai -10% atau lebih rendah, judul panel kurva menampilkan lencana **Deviasi ≤ -10%** dan banner di atas grafik menyarankan mengajukan **BA Revisi Pekerjaan** agar target kembali realistis. Minggu yang sedang berjalan atau belum tiba tidak dihitung karena realisasinya belum lengkap. Peringatan mengikuti tampilan yang sedang dibuka (Total Sekolah atau per gedung).
- **Edit kalender minggu dari tabel mingguan**: tombol **Tambah Minggu** di atas tabel mingguan menambah minggu kalender proyek (nomor minggu, tanggal mulai, dan tanggal selesai) dan mewarisi nomor serta rentang tanggal minggu berikutnya. Tombol **Ubah** pada kolom Aksi tiap baris mengubah minggu itu — hapus minggu dilakukan dari tombol Hapus di dalam formulir Ubah. Minggu yang sudah dipakai baris rencana tidak dapat dihapus atau diganti nomornya; nomor minggu yang pernah dihapus akan dihidupkan kembali bila dipakai lagi.
- **Edit baris rencana dari baris minggu**: tombol **Baris Rencana** pada kolom Aksi tiap baris minggu membuka rincian baris bobot per bab untuk minggu itu (pada tampilan per gedung hanya baris gedung itu; pada tampilan Total Sekolah semua cakupan, dengan kolom Gedung) — dari sana baris bobot dapat ditambah/diubah/dihapus secara manual, jalur untuk menyusun rencana dari nol atau mengoreksi hasil impor tanpa mengimpor ulang. Tombol Tambah di rincian itu mewarisi gedung tampilan dan minggu baris yang dibuka. Satu baris adalah jatah bobot satu bab pada satu minggu: **bobot** adalah persen total bab terhadap total proyek (sama pada semua baris bab itu), **bobot minggu** adalah jatah persen bab pada minggu tersebut. Gedung dikosongkan berarti baris hanya masuk kurva Total Sekolah (kelompok Persiapan & Biaya Manajemen). Satu bab hanya boleh punya satu baris per minggu per cakupan gedung, dan bobot minggu tidak boleh melebihi bobot total bab. Perubahan langsung mengubah kurva sesudah halaman dimuat ulang, dan tercatat di jejak audit.

### Laporan Kemajuan

Menu **Pembangunan Gedung → Laporan Kemajuan** menyusun laporan kemajuan pekerjaan per gedung untuk dicetak: ringkasan kemajuan fisik terhadap rencana pada periode laporan, dan **cetak akhir** proyek. Gunakan bersama Kurva S: kurva untuk membaca deviasi, laporan kemajuan untuk dokumen resminya.

### Foto Progres

Menu **Pembangunan Gedung → Foto Progres** menyimpan dokumentasi foto per gedung dalam tiga kategori: kondisi **sebelum**, **selama (proses)**, dan **sesudah** pekerjaan. Unggah foto dari halaman ini (tersimpan di folder aplikasi dan tampil sebagai kartu foto yang dapat dicentang untuk dihapus banyak sekaligus); kumpulan foto ini menjadi lampiran laporan kemajuan dan laporan akhir sesuai Juknis.

## 7. Biaya Non-Gedung

Menu **Perencanaan → Biaya Non-Gedung** menampung biaya tingkat sekolah yang berada di luar BOQ gedung, sebagaimana lazimnya dokumen RAB revitalisasi:

- **Perencanaan & Pengawasan** — terbaca otomatis dari sheet *Prcn dan pgws* dokumen perencana. Pada contoh SMPN 3 Ranto Baek SATAP: Perencana Rp 21.017.634 (1,65% dari nilai konstruksi) dan Pengawas Rp 23.565.226 (1,85%), total Rp 44.582.860.
- **Biaya Pengelolaan** — terbaca otomatis dari sheet *ADMINISTRASI*: honor P2SP, ATK, komunikasi, konsumsi rapat, transportasi, dan pelaporan. Pada contoh yang sama totalnya Rp 20.435.000.
- **Perabot** — terbaca otomatis dari sheet *Perabot*: daftar perabot per ruangan (meja, kursi, lemari, papan, dst.). Hanya baris yang **terisi jumlah harga** yang diimpor, dikelompokkan per ruangan — sebagian besar sheet adalah daftar kebutuhan yang volumenya belum diisi. Pada contoh yang sama: 24 baris terisi senilai Rp 152.413.610 (Ruang Kelas Unit 1 Rp 94.710.000 dan blok Administrasi Rp 57.703.610).

Hal yang perlu diketahui:

1. Baris bersumber **Impor** diganti segar setiap impor ulang (workbook maupun template); baris **Manual** yang Anda tambahkan sendiri tidak ikut terhapus.
2. Menambah baris manual: tombol **Tambah Baris Biaya** membuka formulir modal — jumlah dihitung otomatis sebagai **volume × periode (bila ada) × harga satuan**. Tombol **Ubah** membuka modal yang sama berisi baris itu; tombol **Hapus** ada di dalam modal Ubah, memakai modal konfirmasi, dan bersifat hapus aman (Bab 19). Mengubah baris bersumber **Impor** menampilkan keterangan di dalam modal bahwa baris itu akan diganti data dokumen terbaru saat impor ulang.
3. Total biaya non-gedung ikut dihitung dalam **verifikasi anggaran**: total keseluruhan = total BOQ gedung aktif + biaya non-gedung, dibandingkan dengan pagu.
4. Pada template manual, biaya ini berada di sheet **BiayaLain** dan ikut diekspor/terimpor kembali.
5. **Membuat SPK dari baris biaya.** Centang baris biaya yang akan dibelanjakan, lalu klik **Buat SPK dari Terpilih** — aplikasi membuat **satu SPK tanpa gedung** bernomor urut berikutnya, berisi rincian dari baris terpilih (uraian menjadi nama barang, harga = harga satuan biaya), lalu membuka halaman rincian SPK itu untuk dilengkapi penyedianya. Alur BAP → BAST → Invoice → pembayaran berjalan seperti SPK biasa. Satu baris uraian boleh dipecah ke **lebih dari satu SPK**: kolom **Sudah Masuk SPK** dan **Sisa Belum Masuk SPK** menunjukkan qty serta nilai yang sudah dan belum masuk SPK (sisa = volume × periode dikurangi qty pada SPK aktif; qty pada SPK berstatus Batal atau terhapus kembali menjadi sisa), dan lencana **SPK {nomor}** di kolom Aksi bisa lebih dari satu. Isian qty di samping centang (bawaan = sisa) menentukan berapa banyak dari baris itu yang masuk ke SPK berikutnya — qty harus lebih dari 0 dan tidak melebihi sisa, kalau tidak seluruh pembuatan SPK ditolak dengan pesan. Baris yang sisanya sudah habis centang dan isiannya nonaktif. Perlu diperhatikan: potongan PPh pada baris biaya (PPh 21/22/23/4(2)) hanya acuan tampilan **Bersih Diterima** di halaman ini — mesin invoice menghitung PPN dan PPh 22 dari rincian SPK seperti biasa, jadi potongan PPh lain pada baris biaya **tidak** otomatis terbawa ke invoice; sesuaikan rincian SPK atau invoice bila potongan yang berlaku berbeda.

## 8. Rencana Belanja & Membuat SPK

Menu **Perencanaan → Rencana Belanja** menyusun paket belanja dari pekerjaan yang dipilih, dalam empat langkah pada satu halaman. Titik masuk pembuatannya dipusatkan di **Belanja → Register SPK**; dari sana pengguna memilih **Buat SPK manual**, **Dari Rencana Belanja**, **Dari Rencana Mingguan**, atau **Dari Biaya Non-Gedung**.

1. **Langkah 1 — Pilih Pekerjaan:** centang pekerjaan (dari gedung mana pun), sesuaikan volume rencana per pekerjaan, dan isi **target hari kerja** (dipakai untuk hitungan jumlah pekerja di Langkah 4), lalu klik **Hitung Kebutuhan**.
2. **Langkah 2 — Analisa yang Dipakai:** daftar analisa di balik pekerjaan terpilih beserta nilai pekerjaannya.
3. **Langkah 3 — Kebutuhan Bahan:** kebutuhan bahan hasil hitungan (volume × koefisien analisa), dikurangi yang sudah dipesan pada SPK lain, sehingga terlihat **sisa kebutuhan**. Centang bahan yang akan dibeli, sesuaikan qty rencana (boleh dibeli bertahap), pilih gedung tujuan, lalu klik **Buat SPK dari Pilihan**.
4. **Langkah 4 — Kebutuhan Pekerja:** kebutuhan tenaga dari pekerjaan terpilih — OH (orang-hari) per jenis tenaga dan perkiraan jumlah orang menurut target hari kerja.

SPK yang dibuat dari rencana bernomor urut berikutnya, bertanggal dalam Bulan Terbuka (hari ini bila berada di bulan itu, selain itu tanggal pertama bulan itu), dan berisi baris bahan yang dicentang. **Catatan kebutuhan tenaga kerjanya ikut terisi otomatis** dari hitungan Langkah 4 (lihat Bab 11). Lengkapi penyedia dan tanggalnya di Register SPK atau halaman rincian SPK.

### Pembuatan SPK dari Rencana & Dua Jenis Halaman Cetak

Pembuatan SPK dari rencana (Rencana Belanja, Rencana Mingguan, dan gabungannya) menghasilkan **satu SPK per penyedia** yang dipilih per baris bahan pada formulir Buat SPK (pilihan "Penyedia untuk semua" mengisi semua baris sekaligus; baris tanpa penyedia menjadi satu SPK tersendiri). Bahan yang sama **tergabung menjadi satu baris per bahan** di setiap SPK. Dua hal ikut tercatat otomatis:

- **Peruntukan bahan per pekerjaan/gedung** — ditulis ke **setiap** SPK menurut qty bahan pada SPK itu (dari kontribusi kebutuhan tiap pekerjaan pada rencana sumbernya — jumlah peruntukan sama dengan qty barisnya). Panel **Peruntukan Bahan per Pekerjaan/Gedung** di Detail SPK menampilkan rinciannya untuk audit dan menjadi acuan pencatatan keluar-masuk material.
- **Catatan kebutuhan tenaga kerja** — dari hitungan upah (jenis Pekerja/Tukang, OH, perkiraan orang menurut target hari kerja), ditulis hanya ke **SPK pertama** dari satu pembuatan agar tidak dobel.

Formulir SPK tetap **satu** (tidak ada jenis SPK), dan semua SPK dilanjutkan ke BAP → BAST → Invoice → pembayaran seperti biasa. Yang berjenis dua adalah **halaman cetaknya** (tombol di Detail SPK dan halaman Dokumen):

- **Cetak untuk Penyedia** — halaman bersih untuk diserahkan kepada penyedia, mengikuti **format resmi 2.5 Surat Perintah Kerja** persis (dengan kop surat sekolah) dalam **satu tabel berbingkai menyatu**: judul **SURAT PERINTAH KERJA (SPK)** dan teks Paket Pekerjaan di kiri, kepala isian (Nama Satuan Pendidikan, No SPK, Tanggal SPK, Tanggal Negosiasi) dan kalimat keberlakuan SPK di kanan, baris WAKTU PELAKSANAAN dan WAKTU PENYELESAIAN PEKERJAAN, judul **RINCIAN PEKERJAAN** lalu tabel rincian (Uraian Barang/jasa | Jumlah (qty) | Spesifikasi / Satuan Ukuran | Harga Satuan | Total Harga) ditutup baris **PPN**, **Biaya Pengiriman**, **Asuransi**, dan **Total Pembayaran**, terbilang, serta **INSTRUKSI KE PENYEDIA** (penagihan hanya setelah pekerjaan selesai dan dibuktikan Surat Hasil Pemeriksaan serta Berita Acara Serah Terima) — semuanya dalam satu tabel. Tanda tangan tiga kolom sejajar di bawah tabel: **Mengetahui, Kepala Sekolah** di kiri (dengan tempat — kecamatan sekolah — dan tanggal SPK di atasnya), **Dibuat Oleh, Pelaksana** di tengah, dan **Penyedia** di kanan. Harga rincian sudah termasuk PPN, jadi baris PPN menampilkan PPN yang terkandung di harga dan Total Pembayaran sama dengan nilai SPK; Biaya Pengiriman dan Asuransi tampil 0; Tanggal Negosiasi tampil "—" karena data negosiasi tidak menyimpan tanggal. Tetap **tanpa informasi pekerja/tenaga** dan tanpa peruntukan gedung.
- **Cetak Pengingat (Internal)** — salinan lengkap untuk arsip panitia: baris bahan + tabel peruntukan per pekerjaan/gedung + tabel kebutuhan tenaga kerja.

Bahan yang sama yang ditambahkan manual lewat Detail SPK digabungkan ke baris yang ada bila harga dan pajaknya sama (harga berbeda tetap menjadi baris baru); peruntukannya ikut diskalakan bila qty baris diubah.

Harga satuan pada rencana boleh diisi melebihi harga dokumen — yang dikunci hanya **total keseluruhan terhadap pagu**.

### Rencana Mingguan

Menu **Perencanaan → Rencana Mingguan** memecah pekerjaan menjadi target per minggu untuk satu gedung:

1. Buat rencana mingguan: pilih gedung dan tanggal mulai minggu. Tanggal selalu **dinormalkan ke hari Senin** minggunya, dan **satu gedung hanya punya satu rencana per minggu** — membuat rencana untuk minggu yang sudah ada membuka rencana lama, bukan membuat ganda.
2. Isi **target volume** tiap pekerjaan untuk minggu itu, atau gunakan tombol **Ambil Target dari Kurva S** bila rencana Kurva S resmi sudah diimpor — target per bab dihitung dari rencana kumulatif dokumen s.d. minggu itu dikurangi realisasi tercatat bab itu (pola kejar ketertinggalan), dibagi ke pekerjaan menurut porsi sisa nilainya. Target yang melebihi sisa volume pekerjaan diberi **peringatan** saat disimpan.
3. Aplikasi menghitung **daftar belanja bersih minggu itu**: **sisa kebutuhan** (kebutuhan kotor target × koefisien analisa dikurangi bahan keluar yang sudah dialokasikan ke rencana ini) dikurangi **stok tersedia** (barang sudah diterima/BAST dikurangi yang sudah keluar) dan **pesanan berjalan** (SPK aktif yang belum di-BAST) — jadi yang dibeli hanya kekurangannya dan bahan yang sudah keluar tidak dipesan dobel. Kebutuhan upah minggu itu tampil dalam OH.
4. Dari daftar belanja bersih itu, SPK mingguannya dapat dibuat langsung dari halaman ini.
5. **Status selesai otomatis dari bahan keluar**: kebutuhan bahan tiap rencana (target × koefisien analisa; upah tidak ikut) dibandingkan dengan bahan **keluar** Buku Material untuk gedung itu. Bahan keluar dialokasikan ke rencana **minggu paling awal dulu**, sisanya mengalir ke minggu berikutnya. Rencana yang pemenuhan bahannya mencapai **95% atau lebih** (persen tertimbang nilai kebutuhan, walau ada bahan kecil yang belum penuh; lencananya memuat persen sebenarnya, mis. **Selesai (95,0%)**) berstatus **Selesai** dan **disembunyikan dari daftar utama** (tidak dihapus) agar yang tampil hanya yang masih perlu direncanakan atau dibandingkan dengan SPK — gunakan tombol **Selesai** (ikon mata) untuk melihat/membukanya lagi. Rencana yang baru sebagian terpenuhi tampil dengan lencana persen (mis. **Terpenuhi 50,0%**, tertimbang nilai kebutuhan), dan panel **Pemenuhan Bahan dari Buku Material** di halaman detail rencana memperlihatkan kebutuhan, yang sudah terpenuhi, dan sisa kebutuhan per bahan. Catatan keluar tanpa gedung tujuan (gudang bersama) tidak dialokasikan, dan menghapus catatan keluar membuat rencana tampil lagi. Halaman **Gabungkan Rencana Jadi 1 SPK** sendiri berdua tab rencana: tab **Belum Terpenuhi** berisi rencana yang masih bisa dicentang jadi kandidat gabungan, sedangkan tab **Sudah Terpenuhi** berisi rencana yang bahannya sudah terpenuhi 95% atau lebih — hanya untuk dilihat tanpa centang, tidak bisa jadi kandidat gabungan (server pun menolaknya). Kedua tab menampilkan kolom **Pemenuhan Bahan** yang sama, dan pencarian/ekspor CSV mengikuti tab yang sedang tampil. Tombol **Rincian** (ikon mata) pada tiap rencana (di halaman gabung, daftar Rencana Mingguan, dan panel Pemenuhan Bahan detail rencana) membuka modal baca-saja berisi nama bahan, kebutuhan, terpenuhi, dan kekurangan dalam dua tab: **Belum Terpenuhi** (kekurangan di atas nol) dan **Sudah Terpenuhi**, lengkap dengan jumlah bahan tiap tab.

**SPK gabungan** (tombol **Gabungkan Beberapa Rencana Jadi 1 SPK** di halaman ini): beberapa rencana mingguan beda gedung disatukan. **Sisa kebutuhan** per bahan per gedung (kebutuhan dikurangi alokasi bahan keluar) dijumlahkan, stok tersedia & pesanan berjalan (sifatnya se-sekolah) dikurangkan **satu kali** dari gabungan lalu jumlah belinya dialokasikan ke gedung menurut porsi sisa kebutuhannya (sisa pembulatan ke gedung berporsi terbesar); bahan yang sisa kebutuhannya nol tidak masuk daftar belanja gabungan. Hasilnya **satu SPK tanpa penyedia** berisi bahan yang dicentang di pratinjau (bahan tergabung lintas gedung; peruntukan per pekerjaan dan tenaga gabungan tercatat di SPK itu; penyedia dilengkapi belakangan di rincian SPK karena bisa berbeda-beda). SPK gabungan ber-gedung NULL bila mencakup lebih dari satu gedung.

**Buku Material per gedung**: barang masuk tercatat otomatis dari BAST, sedangkan barang keluar dicatat per gedung (kolom Gedung Tujuan pada formulir, boleh kosong untuk gudang bersama); halaman Buku Material menampilkan panel **Rekap Keluar per Gedung** dan **Rekap Pemakaian Non-Gedung** (pemakaian tanpa gedung tujuan); saldo stok utama tetap gabungan se-sekolah.

### Simulasi Mingguan

Menu **Perencanaan → Simulasi Mingguan** adalah mesin simulasi satu proyek penuh mengikuti Kurva S resmi (syarat: rencana Kurva S sudah diimpor di halaman Kurva S):

1. **Isi realisasi mingguan**: pada tabel masukan, isi bobot realisasi tiap minggu per gedung — persen terhadap total proyek, satuan yang sama dengan bobot Kurva S (lihat Laporan Kemajuan). Minggu terakhir yang terisi dianggap minggu berjalan. Nilai yang sama bisa diisi per baris dari halaman Kurva S (tampilan per gedung, kolom Realisasi Simulasi) — kedua tempat menulis data yang sama.
2. **Simpan & Generate Ulang**: realisasi disebar ke bab mengikuti porsi bobot rencana minggu itu; sisa volume tiap bab dijadwalkan ulang ke minggu-minggu berikutnya mengikuti pola Kurva S bab itu (bab yang tertinggal dikejar pada minggu berikutnya).
3. **Baca hasilnya**: panel kedudukan per gedung (rencana kumulatif vs realisasi kumulatif), ringkasan mingguan, dan rincian per minggu — jenis pekerjaan yang berjalan beserta volume targetnya, rencana belanja bahan (kebutuhan kotor pada harga acuan), dan kebutuhan pekerja (OH + perkiraan orang pada 6 hari kerja). Baris Perabot/Persiapan/Biaya Manajemen tampil sebagai biaya non-BOQ terjadwal.

Simulasi ini memakai realisasi mingguan yang diisi di halaman ini — terpisah dari catatan Realisasi per pekerjaan. Ubah masukannya kapan pun, simpan, dan seluruh minggu terhitung ulang. Untuk daftar belanja bersih (sesudah stok & SPK berjalan) tetap gunakan Rencana Mingguan.

### SPK Gabungan Beberapa Gedung

Bila rencana mingguan beberapa gedung sudah dibuat dan belanjanya mau disatukan (satu toko, satu pengiriman), gunakan tombol **Gabungkan Beberapa Rencana Jadi 1 SPK** di halaman Rencana Mingguan:

1. Centang dua rencana atau lebih (boleh beda gedung) — kolom **Pemenuhan Bahan** menunjukkan bagian yang sudah terpenuhi bahan keluar dan rencana yang sudah terpenuhi 95% atau lebih tidak ditawarkan (masuk tab Sudah Terpenuhi tanpa centang) — lalu klik **Pratinjau** (ikon lup).
2. Di pratinjau, yang dijumlahkan hanya **sisa kebutuhan** semua rencana (kebutuhan − bahan keluar yang sudah dialokasikan; kolom Kebutuhan, Sudah Keluar, dan Sisa Kebutuhan tampil per baris), sehingga bahan yang sudah keluar tidak dipesan dobel. **Stok tersedia & pesanan berjalan dikurangkan satu kali** dari gabungan (bukan sekali per gedung), lalu jumlah belinya dibagi ke tiap gedung menurut porsi sisa kebutuhannya. Jumlah beli masih bisa disesuaikan per baris, dan **centang bahan** yang akan dibuatkan SPK (total nilai mengikuti bahan tercentang).
3. Klik **Buat SPK dari Gabungan Ini**. Terbentuk **satu SPK tanpa penyedia** (bahan yang sama tergabung menjadi satu baris; peruntukan per pekerjaan/gedung dan kebutuhan tenaga gabungan tercatat di SPK itu). Penyedia dilengkapi belakangan di rincian SPK karena bisa berbeda-beda. Lihat "Pembuatan SPK dari Rencana" di Bab 8.

Pemakaian material per gedung dicatat di **Buku Material** (barang masuk tercatat otomatis dari BAST): kolom **Gedung Tujuan** pada formulir catatan keluar (boleh dikosongkan untuk gudang bersama). Halaman Buku Material menampilkan **Rekap Keluar per Gedung** dan **Rekap Pemakaian Non-Gedung** — dari situlah terlihat berapa bahan yang dipakai masing-masing gedung dan berapa yang keluar tanpa gedung tujuan, termasuk bahan yang dibeli lewat SPK gabungan. Saldo stok utama tetap gabungan se-sekolah.

## 9. Pembayaran Upah

Menu **Keuangan → Pembayaran Upah** mencatat pembayaran tenaga kerja lewat formulir sederhana: **Tanggal Bayar**, **Keterangan**, dan dua baris jenis tenaga — **Pekerja** dan **Tukang**, masing-masing berisi **Orang-Hari (OH)**, **Tarif** (terisi tarif master, tetap boleh diubah), dan **Total** (= OH × Tarif) — ditambah **Total Keseluruhan (bruto)** yang terhitung otomatis, plus **pratinjau PPh 21 dipungut, bersih keluar kas tunai, dan saldo kas tunai sesudah bayar** (minus ditandai merah sebelum simpan). Baris dengan orang-hari kosong dilewati. **Satu transaksi pembayaran tetap satu baris**: di tabel riwayat maupun di Buku Kas (BKU, Buku Kas Tunai, dan Buku Pajak untuk pungutnya), pembayaran Pekerja + Tukang dari satu formulir tampil sebagai **satu baris** senilai total keseluruhan, dengan uraian menampilkan **keterangan** pembayaran (mis. "Pembayaran Upah dan Pekerja minggu ke-3"; bila keterangan kosong, uraian disusun dari jenis dan orang-harinya). Tabel riwayat menampilkan kolom **Pekerja (OH)** dan **Tukang (OH)** — rincian OH × Tarif = Total per jenis sebagai subteks. Jumlah keseluruhan **diperiksa ke pagu sebelum disimpan** — pembayaran yang membuat total belanja melewati pagu ditolak. Tanggalnya mengikuti aturan kronologis yang sama seperti pembayaran lain: **tidak boleh sebelum pencatatan terakhir** di pembukuan (bawaan mengarah ke tanggal itu, tanggal sebelumnya nonaktif), dan pembayaran yang membuat **saldo kas tunai minus** ditolak. Pencatatan pembayaran hanya dapat dilakukan peran **bendahara** atau **admin**. Formulir ini tidak lagi mengisi gedung, pekerjaan, dan nama penerima — catatan lama yang sudah memuatnya tetap tampil (sebagai subteks keterangan) di riwayat dan apa adanya di cetakan.

Di bagian atas halaman ada **ringkasan sisa upah** tingkat sekolah: **Total Kebutuhan Upah** (kebutuhan orang-hari seluruh gedung didanai dari analisa × tarif, sama dengan panel "Upah: Kebutuhan vs Dibayar" di LPJ), **Sudah Dibayar** (total pembayaran upah tercatat), dan **Sisa Upah** (kebutuhan − sudah dibayar; tampil apa adanya bila pembayaran melebihi kebutuhan). Ringkasan ini hanya tampilan — kontrol pagu pembayaran upah tetap memakai pagu total anggaran.

Tombol **Detail** pada setiap baris riwayat membuka rincian transaksi itu (baris Pekerja dan Tukang beserta OH, Tarif, dan Total masing-masing) untuk diubah: ubah OH/tarif per jenis lalu simpan, kosongkan OH untuk menghapus baris jenis itu dari transaksi, atau isi OH pada jenis yang belum ada untuk menambahkannya. Form Ubah pada baris upah di Buku Kas membuka transaksi yang sama. Penjaga yang sama tetap berlaku (Bulan Terbuka, lantai tanggal, pagu, validasi saldo sesudah ubah). Tombol **Hapus** menghapus seluruh transaksi; centang + **Hapus Terpilih** bekerja per transaksi.

Tarif pada kedua baris terisi **tarif master** jenisnya (hanya Pekerja/Tukang) dan tetap boleh diubah; tarif yang dikosongkan memakai tarif master saat disimpan.

Di halaman yang sama ada **Master Tarif Upah**: tarif resmi per jenis tenaga untuk sekolah ini. Master upah hanya mengenal **dua jenis kanonik: Pekerja dan Tukang** (tarif per OH). Varian nama lain (mis. Tukang Batu, Tukang Kayu) dan komponen Mandor/Kepala Tukang **tidak dipakai lagi**; rapikan data lama dengan tombol **Rapikan ke 2 Jenis** di halaman **Material → Master Bahan & Upah**. Formulir "Tambah ke Master" hanya menawarkan jenis kanonik yang belum ada.

## 10. Master Bahan

Menu **Material → Master Bahan & Upah**: daftar bahan sekolah aktif (kode, nama, satuan beli, harga RAB, dan kebutuhan per gedung warisan format lama). **Satu kotak pencarian di atas tabel menyaring langsung** — ketik sebagian kode atau nama, daftar berubah seketika tanpa memuat ulang halaman (kotak pencarian topbar disembunyikan di halaman ini agar tidak dobel; dari halaman lain kotak itu tetap menuju ke sini). Bahan dapat ditambah, diubah, dan dihapus. **Kode bahan otomatis** tampil sebagai label chip pada formulir (bukan isian) dan unik per sekolah — server yang menetapkan kode berikutnya. Isian satuan pada formulir bahan menyarankan satuan-satuan yang sudah dipakai. Master ini terisi otomatis dari impor dokumen perencana dan menjadi acuan harga pertama pada rincian SPK.

**Hapus banyak sekaligus (bulk):** centang kotak di kiri baris (kotak di kepala tabel mencentang semua), lalu klik **Hapus Terpilih (n)** dan konfirmasi. Bahan yang sudah dipakai di rincian SPK tidak ikut terhapus — ia dipertahankan dan namanya disebutkan pada laporan hasil. Hal yang sama berlaku di tabel **Master Upah** di bawahnya: kotak saring menyaring jenis tenaga seketika, dan baris tercentang dapat dihapus sekaligus.

**Tombol Kosongkan:** **Kosongkan Master Bahan** / **Kosongkan Master Upah** berada di panel lipat **Pengelolaan data — Zona bahaya** (di luar permukaan kerja harian) dan menghapus seluruh isi master sekolah aktif dalam sekali klik (sesudah dialog konfirmasi). Semua penghapusan di halaman ini bersifat **hapus lunak** — data tidak musnah. Bahan yang sudah dipakai di rincian SPK tetap dipertahankan saat pengosongan bahan. Menambahkan kembali bahan berkode sama dengan yang pernah dihapus akan **menghidupkan kembali** baris lamanya.

**Fitur yang sama di semua modul.** Pencarian langsung, hapus terpilih (centang), dan tombol Kosongkan juga tersedia di: Kelola Gedung, BOQ Pekerjaan per gedung, Biaya Non-Gedung, Register SPK, Survei Harga dan Negosiasi (centang per bahan), Invoice, Buku Material, Riwayat Pembayaran Upah, Master Penyedia (di Pengaturan), Transaksi Manual Buku Kas, Penerimaan Dana, Bukti Setor & Pajak, Foto Progres (centang pada kartu foto), dan BA Revisi Pekerjaan. Penjaga tiap modul tetap berlaku: menghapus SPK membuat rinciannya belum bernomor, penyedia yang dipakai SPK dilewati, dan foto ikut menghapus berkasnya. Perbedaan yang disengaja: **Manajemen User** hanya mempunyai hapus terpilih (akun sendiri dan admin terakhir selalu dilewati; tidak ada Kosongkan), **Kosongkan Buku Kas** hanya menghapus transaksi yang dicatat manual (baris dari jurnal pembayaran, upah, dan bukti setor dihapus di modul sumbernya), sedangkan halaman **Kelola Sekolah** dan **Dokumen BAP/BAST** hanya mendapat kotak pencarian langsung.

### Tab Dipakai Gedung & Tidak Dipakai Gedung, Gabungkan Duplikat, Sinkronkan Harga

Halaman Master Bahan terbagi dua tab: **Dipakai Gedung** (bahan yang dipakai analisa gedung aktif yang didanai) dan **Tidak Dipakai Gedung**. Tiga alat perapian tersedia di halaman ini:

- **Perbaiki & Gabungkan (duplikat):** impor dapat melahirkan bahan yang sama dengan nama persis sama tetapi kode/satuan/harga berbeda. Alat ini mendeteksi kelompok nama yang sama dan menggabungkannya ke satu bahan utama: seluruh referensi (komponen analisa, rincian SPK, dsb.) dialihkan ke bahan utama, lalu duplikatnya dihapus. Berlaku juga untuk **Master Upah**. Deteksinya hanya untuk **nama yang persis sama** — beda ejaan dianggap bahan berbeda.
- **Sinkronkan Harga ke Analisa:** menulis harga master bahan ke komponen-komponen analisa yang tertaut, agar harga AHSP hasil hitungan mengikuti harga master terbaru. Harga baru disesuaikan ke satuan komponen lewat faktor konversi (mis. harga per zak menjadi per kg), dan perbandingannya memakai tarif yang dinormalkan ke satuan master — jadi tarif yang setara tidak dianggap berubah. Komponen yang satuan komponennya berbeda dari satuan master **tanpa faktor konversi (manual maupun bawaan)** dilewati, bukan disalin mentah, agar AHSP tidak rusak (mis. baut per buah tidak tertimpa harga per dus). Hanya komponen yang analisanya benar-benar dipakai pekerjaan di gedung didanai yang disinkronkan; komponen pada analisa yang tidak dipakai pekerjaan gedung mana pun tidak diubah. Sesudah tombol ditekan, modal konfirmasi menampilkan **hanya tarif yang benar-benar berubah** (yang tetap, yang dilewati karena satuan, dan yang bahannya belum berharga ditampilkan sebagai ringkasan), baru sesudah Anda menyetujui harga ditulis.
- **Konversi satuan manual:** untuk bahan yang satuan komponen analisanya berbeda dari satuan belinya (mis. semen kg → zak), faktor konversi manual yang diisi di halaman Analisa **mengalahkan** konversi bawaan aplikasi.

- **Kelengkapan Harga & Tarif:** panel waspada di puncak halaman (hanya muncul bila ada yang kosong) menampilkan **bahan tanpa harga acuan** dan **jenis upah tanpa tarif** dalam satu formulir — isi semuanya lalu klik **Simpan Semua Isian**. Yang sudah terisi tidak ditampilkan lagi. Bahan/upah tanpa harga terhitung Rp 0 di kebutuhan dan rencana belanja.

- **Tarif Analisa per Gedung** (kolom di tabel Master Bahan): menampilkan tarif komponen analisa per gedung didanai, dengan lencana **Sama/Beda** terhadap harga acuan bahan. Bila seragam di semua gedung, diringkas "Semua Gedung"; bila berbeda, diringkas per kelompok tarif yang sama (mis. "12 gedung 337/kg · 16 gedung 420.000/m³" — satuan selalu disebut) dan daftar penuh per gedung dibuka lewat lipatan **rincian per gedung**. Tombol **Ubah** lengket di tepi kanan tabel agar tidak terpotong. Perbandingan menormalkan tarif komponen ke satuan master lewat faktor konversi, sehingga tarif per kg yang setara per zak tetap terbaca Sama.

- **Rapikan ke 2 Jenis (Master Upah):** menyeragamkan semua varian upah menjadi **Pekerja** dan **Tukang**, menghapus komponen Mandor/Kepala Tukang, menautkan ulang komponen ke master kanonik, dan menghapus lunak master lain. Jalankan sekali sesudah impor data lama.

## 11. SPK & Rincian — termasuk Belum Bernomor

Menu **Belanja → Register SPK**: register Surat Perintah Kerja. Tambah SPK (nomor, tanggal, masa mulai–selesai, penyedia, paket, gedung tertaut bila dari rencana), ubah, atau hapus (menghapus SPK membuat rinciannya kembali **belum bernomor**, bukan ikut terhapus). Tambah dan ubah berjalan lewat jendela form di halaman register itu sendiri — tanpa berpindah halaman. Modal SPK Baru hanya menampilkan **4 isian inti** (Penyedia ketik-cari, Paket Pekerjaan, Gedung Tujuan, Tanggal SPK) plus label nomor otomatis; penyedia baru, penandatangan, tanggal mulai–selesai, dan koreksi nomor berada di lipatan **Lanjutan**, dan Nama Penerima hanya tampil untuk penyedia Masyarakat. Tombol **Simpan & Isi Rincian** langsung membuka Detail SPK dengan modal Tambah Baris siap (yang juga punya **Simpan & Tambah Lagi**, chip satuan/sisa kebutuhan/harga acuan, dan total baris hidup); **Simpan** biasa kembali ke register. SPK hanya satu jenis (formulirnya satu); yang berjenis dua adalah halaman cetaknya — **Cetak untuk Penyedia** dan **Cetak Pengingat (Internal)** — lihat "Pembuatan SPK dari Rencana" di Bab 8.

**Urutan tanggal dan warisan formulir.** Isian **Tanggal** SPK memakai Bulan Terbuka: nilai bawaannya mengarah ke bulan itu dan kalender hanya menawarkan tanggal di dalamnya (masa mulai–selesai tidak dibatasi). Tanggal mulai tidak boleh sebelum tanggal SPK, dan tanggal selesai tidak boleh sebelum tanggal mulai — server menolak urutan yang terbalik. Tanggal mulai yang dikosongkan **diwarisi dari tanggal SPK**, dan nama penandatangan penyedia yang dikosongkan diisi dari master penyedia. Nomor SPK diperiksa unik juga saat mengubah SPK. Penyedia bawaan sekolah (dari Pengaturan) muncul sebagai saran pada isian Penyedia Baru.

**Status SPK otomatis — tidak ada isian status.** Status yang tampil di Register SPK, Detail SPK, Dashboard, Laporan, dan ekspor diturunkan aplikasi dari invoice-nya: **Aktif** bila belum ada invoice, **Menunggu Bayar** bila ada invoice yang belum lunas berjurnal (invoice berstatus Sudah Bayar tetapi jurnal pembayarannya belum ada/terhapus ikut terhitung belum lunas), dan **Selesai** bila semua invoice-nya Sudah Bayar dan mempunyai jurnal pembayaran aktif. Menghapus jurnal pembayaran mengembalikan SPK Selesai menjadi Menunggu Bayar dengan sendirinya. Satu-satunya status manual adalah **Batal**, lewat tombol **Batalkan SPK** di Register/Detail SPK (hanya ketua panitia, kepala sekolah, atau admin; tercatat di Jejak Audit dan meminta konfirmasi): SPK Batal tidak mencadangkan pagu dan tidak dapat dibuatkan BAP/invoice baru, dan dapat dikembalikan lewat tombol **Aktifkan Kembali** (statusnya lalu kembali otomatis dari invoice-nya). SPK yang sudah mempunyai invoice lunas berjurnal — termasuk yang berstatus Selesai — **tidak bisa dibatalkan**; hapus jurnal pembayarannya terlebih dahulu bila memang perlu dikoreksi.

**Saring tahap rantai di Register SPK.** Di atas tabel ada chip **Semua · Belum BAP · Belum BAST · Belum Invoice · Belum Bayar · Selesai · Batal** berjumlah SPK per tahap. Tahap adalah bolongan pertama rantai SPK → BAP → BAST → Invoice → Jurnal (invoice sudah terbayar tetapi BAP belum mencakup semua rincian tetap terhitung **Belum BAP**), dan lencana tahap yang sama tampil di kolom Status. Penyaringan berjalan di server, sehingga pencarian, paginasi, dan ekspor CSV selalu bekerja atas hasil saring yang sama. Urutan bawaan tabel Register SPK adalah status **Aktif** paling atas, lalu **Menunggu Bayar**, **Selesai**, dan **Batal** paling bawah; di dalam kelompok yang sama nomor SPK naik — mengklik kepala kolom tetap bisa mengurutkan manual.

**Pembelian dari masyarakat.** Untuk belanja seperti pasir, batu, atau kayu yang dibeli dari warga, pilih penyedia khusus **"Masyarakat"**, lalu isi kolom **Nama Penerima** dengan nama orangnya (**wajib** untuk penyedia ini — SPK ditolak bila kosong). Nama itu **diwarisi ke semua dokumen turunan** SPK tersebut — cetak SPK, BAP, BAST, dan Invoice mencantumkan nama penerima itu sebagai pihak kedua, tanpa perlu membuat satu record penyedia per orang.

### Rincian SPK

Nomor SPK tampil 3 digit (001, 002, …) dan nomor invoice tampil 4 digit diikuti tanggalnya dalam kurung (mis. 0001 (18/05/2026)) di seluruh aplikasi; nominal rupiah tampil tanpa awalan "Rp". Klik nomor SPK untuk membuka rinciannya: tambah baris bahan, isi jumlah dan harga. Halaman rincian tersusun mengikuti alur kerja — ringkasan SPK, stepper **Progres SPK** (Rincian → Pemeriksaan BAP → Serah Terima BAST → Invoice → Pembayaran; tahap selesai bercentang, tahap berikutnya tersorot, klik tautannya untuk melompat ke panelnya), panel **Baris Barang SPK** dengan tombol **Tambah Baris** yang membuka formulir modal (bahan dapat dicari dengan mengetik) dan mode edit per baris lewat tombol **Ubah** pada barisnya, **Peruntukan**, **Kebutuhan Tenaga Kerja**, panel **BAP, BAST & Invoice** (tombol biru hanya untuk langkah berikutnya), **Ceklis Kelengkapan** berprogres di judulnya, dan **Ketentuan Juknis** terlipat di bawah; tombol **Batalkan SPK** berada di zona bahaya paling bawah halaman. **Harga acuan berjenjang**: aplikasi menyarankan harga dari negosiasi → penawaran survei → harga RAB, dan Anda tetap dapat mengetik harga lain. Total SPK dan PPN (11% dari dasar pengenaan) terhitung otomatis. Menambah bahan yang **sama** dengan baris yang sudah ada **menggabungkan** jumlahnya ke baris itu bila harga dan pajaknya sama; harga berbeda tetap menjadi baris baru. Panel **Peruntukan Bahan per Pekerjaan/Gedung** menampilkan rincian peruntukan tiap baris bahan (pekerjaan, gedung, qty) untuk audit.

**Rincian terkunci sesudah serah terima/pembayaran.** Bila SPK sudah punya BAST atau invoice yang sudah dibayar, rincian yang ada tidak dapat diubah atau dihapus, dan tombol **Tambah Baris** di panel Baris Barang disembunyikan selama rincian terkunci. Jumlah (qty) harus lebih dari 0 dan harga tidak boleh negatif. Saat menambah bahan, qty **terisi otomatis sebesar sisa kebutuhan** gedung SPK untuk bahan itu. Pada tiap baris rincian, tombol **Ubah** membuka isian qty/harga/PPN di baris itu dengan tombol **Simpan**/**Batal**; tombol **Hapus** berwarna merah garis tepi.

### Kebutuhan Tenaga Kerja

Panel **Kebutuhan Tenaga Kerja** pada halaman rincian SPK mencatat perkiraan tenaga kerja untuk paket itu: **jenis tenaga** (Pekerja/Tukang), **keahlian** (mis. Batu, Kayu, Besi, Cat), **kebutuhan OH** (orang-hari), dan **perkiraan jumlah orang** — supaya panitia tahu berapa tenaga yang harus disediakan sebelum pekerjaan dimulai.

- Bila SPK dibuat dari **Rencana Belanja/Rencana Mingguan**, panel ini **terisi otomatis** pada SPK pertama dari hitungan kebutuhan pekerja (Langkah 4 / kebutuhan upah mingguan): OH per jenis tenaga, dan jumlah orang = OH dibagi target hari kerja. Bila satu rencana menjadi beberapa SPK (per penyedia), catatan tenaga hanya ditulis ke SPK pertama agar tidak dobel.
- Untuk SPK yang dibuat manual, isi lewat formulir **Tambah Baris** di panel yang sama; baris dapat dihapus per baris, dan total OH serta total orang terhitung di kaki tabel. Jumlah orang yang dikosongkan **terisi otomatis** dari OH dibagi jumlah hari masa SPK (dibulatkan ke atas).
- Catatan ini bersifat **perkiraan untuk panitia** — bukan dokumen pembayaran. Pembayaran upah yang sebenarnya tetap dicatat di menu Pembayaran Upah (Bab 9).
- Bila ada barisnya, catatan ini **ikut tercetak pada Cetak Pengingat (Internal)** — tidak tampil pada Cetak untuk Penyedia.

### Belum Bernomor

Tab **Belum Bernomor** di menu **Belanja → Register SPK** (tautan lama `belum-bernomor` dialihkan ke tab ini) mengumpulkan baris rincian yang belum masuk SPK mana pun (mis. hasil impor data lama atau SPK yang dihapus). Pemasangan kini **massal per kelompok**: pilih **satu SPK tujuan** (berlabel nomor, penyedia, paket, gedung, dan nilai; SPK Batal/rincian terkunci tampil tidak bisa dipilih beserta alasannya), centang barisnya atau **Pilih Semua Hasil Saring**, lalu **Pasang N Baris Terpilih** — konfirmasi menyebut jumlah baris, total nilai, dan nilai SPK sebelum → sesudah, serta memperingatkan baris yang bergedung berbeda. Baris yang memang tidak terpakai lagi dapat **dihapus** lewat tombol **Hapus** pada barisnya.

## 12. Survei Harga & Negosiasi

- **Survei Harga** (tab **Survei Harga** di menu **Belanja → Survei & Negosiasi Harga**): catat harga penawaran beberapa toko untuk bahan yang sama; kolom Termurah dan Terpilih terhitung otomatis dan **hidup saat mengetik**. Bilah **Simpan lengket** di atas tabel membawa **chip saring** (Semua / Dipakai kebutuhan / Belum ada harga / Belum lengkap / Sudah lengkap), hitungan isian belum disimpan, penanda baris berubah, dan tombol **Simpan & Lanjut Negosiasi**. Tanggal Survei terisi bawaan satu aturan tanggal Belanja berlabel asal.
- **Negosiasi** (tab **Negosiasi** di menu **Belanja → Survei & Negosiasi Harga**; tautan lama `negosiasi` dialihkan ke tab ini): catat harga hasil negosiasi per bahan — harga ini menjadi **acuan pertama** saat mengisi rincian SPK. Bilah lengket yang sama membawa chip saring (Semua / Ada harga terpilih / Belum dinego / Sudah dinego), total/hemat hidup, tanda merah bila nego melebihi penawaran, dan **Simpan & Lanjut Buat SPK**. Bila belum ada harga terpilih, halaman menjelaskan Survei belum diisi dan menaut ke sana. Harga nego **tidak boleh melebihi harga penawaran**; aplikasi menolaknya dengan menyebut bahan dan kedua angkanya.

## 13. BAP & BAST — dan mencetak dokumen

### Alur tercepat: panel BAP, BAST & Invoice di Detail SPK

Sesudah barang SPK diterima, seluruh rantai SPJ dapat diselesaikan **tanpa berpindah menu**, dari panel gabungan **BAP, BAST & Invoice — Pemeriksaan, Serah Terima & Penagihan** di halaman rincian SPK (Informasi SPK di bagian atas halaman tampil dua kolom). Di kepala halaman Detail SPK juga ada **chip aksi langsung**: **Bayar** (menuju tab Jurnal Pembayaran dengan invoice belum bayar terpilih; nonaktif beralasan bila invoice belum ada, berlabel Lunas bila sudah terbayar) dan **Dokumen** (**Buat/Ubah/Cetak BAP**, **Buat/Ubah/Cetak BAST**, **Buat/Ubah/Cetak Invoice** sesuai tahap rantai sebenarnya, memakai modal yang sama dengan panelnya):

1. Bila SPK **belum mempunyai BAP**, isi **Tanggal terima barang** pada subkartu **Jalur sekaligus** (otomatis terisi tanggal SPK bila berada di Bulan Terbuka, selain itu awal Bulan Terbuka; kalender hanya menawarkan tanggal Bulan Terbuka dan tanggalnya tidak boleh sebelum tanggal SPK), lalu klik **Buat BAP + BAST + Invoice Sekaligus**. Aplikasi membuat dalam satu langkah: **BAP** berisi semua rincian SPK dengan kondisi "Cukup", **BAST** yang tertaut ke BAP itu, dan **Invoice** senilai total SPK — masing-masing bernomor urut berikutnya.
2. BAP dan BAST juga dapat dibuat dan diubah bertahap pada subkartu **Jalur bertahap** di panel yang sama (dipakai bila pemeriksaan, serah terima, dan penagihan tidak bersamaan): **Buat BAP** membuka **modal terisi awal** (nomor surat berikutnya sebagai label otomatis, tanggal bawaan berlabel asal, pemeriksa, kondisi/spesifikasi semua item, dan pilihan sekalian membuat BAST bertanggal sama) — dokumen **baru tercipta saat modal disimpan**, jadi klik yang tidak sengaja tidak lagi membuat dokumen. Per BAP ada tombol **Ubah BAP**/**Cetak BAP** dan **Buat BAST** (modal terisi awal yang sama) dengan **Ubah BAST**/**Cetak BAST**. BAP/BAST yang **belum tertaut invoice** dapat **dihapus** (BAP yang sudah ber-BAST: hapus BAST-nya dulu); nomor urut yang terhapus tidak dipakai ulang.
3. Di seksi **Invoice** pada panel yang sama: klik **Buat Invoice** untuk membuka formulir modal pembuatan invoice (SPK langsung terpilih, informasi BAP/BAST warisannya tampil, dan nilai terisi otomatis sebesar sisa nilai BAST); bila invoice sudah ada, seksi ini menampilkan statusnya dan tombol **Lihat Invoice**. Bila invoice belum dibayar, klik **Catat Pembayaran di Jurnal**. Tombol ini membuka Jurnal Pembayaran dengan invoice tersebut sudah terpilih; pilihan kanal, pajak, saldo, pagu, dan tarik tunai otomatis diproses di satu tempat.
4. Klik **Cetak SPJ Lengkap (SPK + BAP + BAST + Invoice)** di bagian bawah panel untuk mencetak keempat dokumen dalam **satu berkas**, masing-masing mulai di halaman baru.

Syarat jalur sekaligus pada langkah 1: SPK **belum mempunyai BAP maupun Invoice**. SPK yang rantainya sudah berjalan sebagian (mis. BAP sudah dibuat lewat menu Dokumen) dilanjutkan bertahap di panel yang sama atau lewat jalur manual di bawah. Halaman Detail SPK juga menampilkan **ceklis kelengkapan** SPK (SPK/BAP/BAST/Invoice/bukti bayar dan penanda manual seperti kuitansi fisik), sehingga kekurangan berkas terlihat sekilas.

### Jalur manual lewat menu Dokumen

Pengisian BAP & BAST kini juga lengkap **langsung di halaman Detail SPK** (panel **BAP, BAST & Invoice**): buat BAP, ubah tanggal + spesifikasi/kondisi/keterangan tiap barang, buat BAST dari BAP-nya, dan ubah tanggal + jumlah diterima/kondisi tiap barang pada BAST — tanpa berpindah menu; kepala SPK pun diubah dari tombol **Ubah SPK** di panel ringkasannya. Menu **Belanja → BAP & BAST / Cetak** (halaman Dokumen, satu baris per SPK) kini berupa **daftar kerja**: SPK yang dokumennya **Perlu dilengkapi** (beserta alasannya — belum semua rincian ter-BAP, BAP belum ber-BAST, tanggal belum diisi, BAST belum tertaut BAP) tampil di atas dengan aksi **Buat/Ubah/Cetak** langsung, sedangkan yang **Sudah lengkap** berada di lipatan di bawahnya. Isinya tetap sama: untuk setiap SPK, buat **BAP** (Berita Acara Pemeriksaan hasil pekerjaan), periksa/ubah isinya (termasuk rincian hasil pemeriksaan), lalu buat **BAST** (Berita Acara Serah Terima) dari BAP itu. Aturannya ketat: tombol Buat BAP hilang bila seluruh rincian sudah ter-BAP, dan **satu BAP hanya mempunyai satu BAST**.

**Cetakan BAP dan BAST mengikuti format resmi Program Revitalisasi SMP 2026 persis** (dengan kop surat sekolah). Keduanya diawali pembuka "Pada hari ini …, sesuai dengan:" dan rujukan **No Surat Pemesanan** (nomor SPK terkait), Tanggal, Nama Pekerjaan, dan Tahun. Cetakan BAP berjudul **Surat Pemeriksaan**, memuat identitas pemeriksa (Nama, Jabatan, Nama Satuan Pendidikan, Alamat Satuan Pendidikan, No. Telepon — **Pemeriksa Barang cukup satu orang**: dipilih per BAP lewat isian **Pemeriksa Barang** pada formulir BAP dari daftar pemeriksa panitia di Pengaturan, dan belum dipilih berarti pemeriksa pertama; jabatan dan no. telepon tampil "—" karena tidak tersimpan), dan tabel **No | Nama Barang/Jasa | Jumlah | Spesifikasi (Sesuai/Belum Sesuai) | Kondisi** (tanpa kolom Satuan/Keterangan) — isian Spesifikasi tersedia pada formulir BAP (panel Detail SPK, halaman Dokumen, dan form mandiri) dengan bawaan **Sesuai**. Tanda tangannya **PIHAK KEDUA** (Kepala Pelaksana), **PIHAK PERTAMA** (Penyedia), **PEMERIKSA BARANG** (satu orang terpilih itu), dan **Mengetahui, Kepala Sekolah**. Cetakan BAST berjudul **Berita Acara Serah Terima**, memuat identitas **PIHAK PERTAMA** — penyedia (Nama, Jabatan, Nama Penyedia, Alamat Penyedia, No. Telepon; pihak yang menyerahkan) — dan **PIHAK KEDUA** — satuan pendidikan (Nama, Jabatan Kepala Pelaksana, Nama Satuan Pendidikan, Alamat Satuan Pendidikan, No. Telepon; pihak yang menerima) — dengan jabatan dan no. telepon yang tidak tersimpan tampil "—", lalu tabel **No | Nama Barang/Jasa | Jumlah diserahkan | Jumlah diterima | Kondisi (Baik/Rusak)**, kalimat pencatatan ke buku penerimaan barang, dan tanda tangan PIHAK KEDUA, PIHAK PERTAMA, PEMERIKSA BARANG (satu orang mengikuti pilihan pada BAP tertautnya), serta **Mengetahui, Kepala Sekolah**; isian jumlah diterima dan kondisi tersedia pada formulir BAST dengan bawaan diterima = diserahkan dan kondisi mengikuti BAP (atau **Baik**). Catatan jumlah diterima/kondisi BAST ini murni catatan serah terima — **nilai BAST untuk invoice tetap dihitung dari hasil pemeriksaan BAP** seperti sebelumnya.

**Rantai tanggal dan penomoran dijaga server.** Tanggal BAP tidak boleh sebelum tanggal SPK, dan tanggal BAST tidak boleh sebelum tanggal BAP-nya. Tanggal bawaan formulir mengikuti rantai itu (BAP berawalan tanggal selesai SPK, BAST berawalan tanggal BAP) selama tanggal warisan itu berada di Bulan Terbuka; bila di luar bulan itu, bawaan mengarah ke Bulan Terbuka dan kalender hanya menawarkan tanggal di dalamnya. **Nomor urut BAP/BAST unik per sekolah** — nomor yang sudah dipakai ditolak. **BAP berikutnya hanya berisi rincian yang belum ter-BAP**, sehingga nilai BAP/BAST tidak tergandakan saat SPK diperiksa bertahap. SPK berstatus **Batal** tidak dapat dibuatkan BAP baru. **Nilai BAP/BAST hanya dihitung dari barang yang diterima baik** (kondisi **Baik/Cukup**); barang berkondisi **Kurang** atau **Tidak Sesuai** tidak ikut nilai BAP/BAST, tidak ikut sisa yang boleh di-invoice, dan tidak masuk stok Buku Material. SPK yang sudah mempunyai BAP/BAST/invoice **tidak bisa dihapus** — batalkan lewat tombol **Batalkan SPK** di Register/Detail SPK (pencadangan pagunya ikut bebas; lihat Bab 11). Register SPK dan Dashboard menampilkan **pencadangan pagu**: pagu tersedia = total anggaran − sudah terbayar − nilai SPK aktif yang belum terbayar; SPK yang membuat pencadangan melewati anggaran diberi **peringatan** saat disimpan. Dokumen yang dapat dicetak dari aplikasi (berkop sekolah, lengkap dengan terbilang dan blok tanda tangan):

- **SPK**, **BAP**, **BAST** — dari halaman ini (nomor surat, contohnya `422/BAP/001/2026`),
- **Invoice** — dari halaman Invoice,
- **SPJ Lengkap** (SPK + BAP + BAST + Invoice dalam satu berkas) — dari panel BAP, BAST & Invoice di rincian SPK,
- **Papan Nama Proyek** — dari halaman Dokumen, untuk dipasang di lokasi pekerjaan,
- **Laporan** dan **LPJ** — dari halaman masing-masing.

## 14. Invoice & Jurnal Pembayaran

Menu **Keuangan → Invoice & Pembayaran** membuka satu halaman dua tab: **Register Invoice** dan **Jurnal Pembayaran** (tautan lama `invoice/jurnal` dialihkan ke tab Jurnal, termasuk `?invoice=`-nya). Tab Register Invoice: catat tagihan penyedia (SPK, tanggal, No. Invoice Toko, nilai bruto; nomor urut otomatis dari server). Invoice dapat diubah, dihapus, dan **dicetak** (nomor `422/INV/<urut>/<tahun>`).

Menu **Keuangan → Workspace Keuangan** membuka **strip saldo**: Saldo Bank (neto kas), Kas Tunai (neto kas), Total Kas (neto), dan Belum Bergerak (bruto = invoice belum dibayar bruto + pajak dipungut belum disetor), lengkap keterangan bruto vs neto (tagihan/upah bruto, pungut baris tersendiri, yang keluar kas neto/bersih; upah bruto − PPh 21 = bersih). Di bawahnya panel **Perlu Tindak Lanjut** beraksi langsung terwarisi: invoice belum dibayar → tombol **Catat Bayar** membuka Jurnal dengan invoice tertua terpilih, tiap kewajiban pajak berkekurangan → tombol **Setor** membuka formulir Bukti Setor terisi jenis/masa/kekurangannya, tahap dana yang kurang → tombol **Catat Penerimaan** membuka formulir tahap itu, dan Bulan Terbuka yang sudah lewat bulan kalender berjalan tetapi belum ditutup → tombol **Tutup Buku**. Bila tidak ada tindak lanjut tampil keterangan **Semua beres**. Kartu pekerjaan di bawahnya berstatus angka masing-masing. Halaman ini tidak membuat pencatatan ganda — semua tombol masuk ke modul pemilik pencatatan dengan data terwarisi.

**BAP & BAST diwarisi dari SPK.** Formulir invoice tidak lagi meminta memilih BAP/BAST: memilih SPK menampilkan keterangan warisannya (tanggal SPK, BAP terakhir, dan BAST milik BAP itu beserta tanggal dan nilainya), dan aplikasi menentukan BAP/BAST-nya sendiri di server. **Nilai invoice terisi otomatis sebesar sisa nilai BAST** (nilai BAST dikurangi invoice yang sudah ada) — boleh diubah untuk invoice sebagian, tetapi tidak boleh melebihi sisa.

**SPK yang bisa di-invoice dibatasi — alasannya tampil.** Modal Invoice Baru memilih **SPK lebih dulu**; hanya SPK layak yang bisa dipilih (sudah punya BAST, sisa nilai BAST belum habis, tidak Batal), dan SPK lain tercantum di lipatan **Tidak bisa di-invoice (n)** beserta alasannya per SPK (belum ada BAST / sudah habis ter-invoice / SPK Batal / BAST sesudah Bulan Terbuka). Sesudah SPK dipilih, tanggal invoice terisi **bawaan yang sah** (tidak sebelum tanggal BAST, di dalam Bulan Terbuka) berlabel asal. Tombol **Simpan & Catat Bayar** menyimpan invoice lalu langsung membuka modal Jurnal dengan invoice itu terpilih. Nomor invoice tampil sebagai label **otomatis dari server** (koreksi nomor hanya di lipatan Lanjutan mode Ubah), nilai berlabel **Nilai Tagihan (bruto)**, dan tidak ada lagi isian Status — status tampil sebagai label Belum Bayar. Aturan yang sama ditegakkan di server.

**Tanggal invoice mengikuti Bulan Terbuka** (Bab 3): tanggal bawaan formulir mengarah ke bulan terbuka, dan tanggal di bulan tertutup ditolak.

**Invoice hanya mencatat tagihan.** Formulir invoice selalu berstatus **Belum Bayar**; status **Sudah Bayar** berubah otomatis setelah jurnal aktif dibuat. Pembayaran tidak lagi dicatat dari formulir invoice, sehingga pengguna tidak perlu memilih tanggal atau kanal pembayaran di dua tempat.

> **Invoice terkunci sesudah dibayar.** Invoice yang sudah memiliki jurnal pembayaran aktif tidak dapat diubah, dihapus, atau ikut dikosongkan. Untuk mengoreksi, hapus dulu jurnal pembayarannya (tercatat di Jejak Audit), baru invoice dapat diperbaiki. Ini menjaga agar buku kas dan laporan tidak berubah tanpa jejak.

### Jurnal Pembayaran

Tab **Jurnal Pembayaran** pada halaman yang sama mencatat pembayaran invoice: pilih invoice, tanggal bayar, dan cara bayar. Tombol **Bayar**/tautan `?invoice=` langsung membuka modal Catat Pembayaran dengan invoice itu terpilih (bila tidak layak, alasannya ditampilkan), dan modal menampilkan **pratinjau uang berlabel**: Tagihan (bruto) → DPP → PPN dipungut → PPh 22 → **Neto dibayar ke penyedia**, plus saldo kanal sebelum/sesudah bayar — angka yang sama dengan yang dicatat server. Aplikasi menghitung **PPh 22 sebesar 1,5%** secara otomatis, menandai invoice **Sudah Bayar**, dan memeriksa total terhadap pagu — jurnal yang menembus pagu ditolak. Baris jurnal dapat dihapus bila keliru catat (invoice kembali Belum Bayar) lewat tombol **Hapus** per baris yang meminta konfirmasi; baris di luar Bulan Terbuka tombolnya nonaktif berketerangan alasan (buka kembali buku lewat Buku Kas bila perlu koreksi). Pencatatan dan penghapusan jurnal hanya untuk peran **bendahara** atau **admin**.

**Isi invoice terlihat dan ikut tercatat.** Mengarahkan penunjuk ke sel **Invoice** pada tabel jurnal menampilkan **tooltip isi invoice**: rincian barang dari SPK invoice itu (qty, satuan, nama bahan, harga satuan, dan jumlahnya) — rincian yang sama dengan keterangan pada cetakan Buku Kas. Pada modal **Catat Pembayaran**, isian **Keterangan** terisi otomatis **ringkasan isi invoice** terpilih (tetap boleh diubah; ketikan sendiri tidak ditimpa), dan bila keterangan dikosongkan aplikasi mengisi ringkasan yang sama saat menyimpan. Keterangan itu kemudian tampil pada **uraian baris pembayaran invoice di Buku Kas**, sehingga isi invoice ikut terbaca pada pembukuan — hanya teks uraian, jumlah terhitung dan saldo tidak berubah.

**Mengubah baris jurnal.** Setiap baris jurnal pada **Bulan Terbuka** memiliki tombol **Ubah** di samping tombol Hapus. Formulirnya (sama persis dengan form Ubah Jurnal Pembayaran di Buku Kas) hanya mengubah **Tanggal Bayar**, **Kanal Pembayaran**, dan **Keterangan** — jumlah pembayaran mengikuti nilai invoice dan tidak diubah di sini; PPN/PPh 22 serta baris pungutnya terhitung otomatis mengikuti kanal baru. Saat disimpan, penjaga yang sama seperti pencatatan tetap berjalan: hanya **bendahara/admin**, tanggal lama dan baru harus di Bulan Terbuka, tanggal bayar tidak sebelum tanggal invoice, **tanggal yang diubah tidak boleh sebelum pencatatan terakhir** selain baris itu sendiri (tanggal yang tidak diubah tetap boleh disimpan, mis. koreksi kanal/keterangan), pembayaran bank tetap mensyaratkan nomor rekening penyedia, dan **saldo kanal tidak boleh minus pada tanggal mana pun sesudah perubahan** — edit yang membuat saldo minus ditolak dan dibatalkan. Perubahan tercatat di audit.

**Kanal pembayaran bawaan tunai.** Setiap pembayaran dicatat dengan kanal **Tunai** atau **Bank / Non-Tunai** di modal Jurnal Pembayaran. Bawaannya **tunai** — hanya pembayaran non-tunai yang masuk **Buku Bank**, pembayaran tunai masuk **Buku Kas Tunai**; baris pungut pajaknya mengikuti kanal yang sama. Penjaga saldo tidak-minus dan kewajiban nomor rekening penyedia berlaku per kanal terpilih (rekening hanya wajib untuk pembayaran bank). Kolom **Kanal** pada tabel jurnal menunjukkan kanal tiap pembayaran.

**Tarik tunai otomatis saat bayar tunai.** Pada modal Jurnal Pembayaran, bila kanal **Tunai** dan saldo kas tunai pada tanggal bayar kurang dari nilai bersih pembayaran, formulir menampilkan pemberitahuan kekurangan beserta pilihan **Tarik tunai dari bank otomatis sebesar kekurangan** — bawaan **tidak tercentang**. Bila dicentang, pembayaran disimpan sekaligus dengan pasangan tarik tunai sebesar kekurangan persis pada tanggal yang sama; penjaga saldo bank tetap berlaku.

**Tanggal bayar mengikuti pencatatan terakhir.** Tanggal yang boleh dipilih pada Jurnal Pembayaran dan Pembayaran Upah hanya **mulai tanggal pencatatan terakhir** di pembukuan — transaksi uang terakhir yang tercatat di semua buku — dijepit ke Bulan Terbuka. Isian tanggal bawaan mengarah ke tanggal pencatatan terakhir itu (atau tanggal invoice bila lebih baru), tanggal sebelumnya **nonaktif** pada pemilih tanggal, dan server menolak tanggal yang lebih awal. Server juga menolak pembayaran ganda untuk invoice yang sudah berstatus Sudah Bayar, dan tanggal bayar tidak boleh sebelum tanggal invoice.

Pembayaran invoice sebuah SPK dapat dimulai dari panel **BAP, BAST & Invoice** atau tombol **Bayar** di Register Invoice (Bab 13) — keduanya hanya membuka Jurnal Pembayaran dengan invoice terpilih; pencatatan tetap terjadi di satu gerbang.

### Peta gerbang pencatatan uang

Setiap jenis arus kas memiliki satu tempat pencatatan. **Buku Kas** terutama untuk membaca saldo, mencetak buku, dan mengoreksi baris yang diizinkan — bukan tempat membuat ulang transaksi dari modul lain.

| Jenis transaksi | Gerbang pencatatan | Hasil buku |
|---|---|---|
| Pembayaran invoice | **Jurnal Pembayaran** | Buku Kas Tunai atau Buku Bank, termasuk pungutan pajak |
| Pembayaran upah | **Pembayaran Upah** | Buku Kas Tunai |
| Penerimaan dana | **Penerimaan Dana** | Buku Kas Tunai atau Buku Bank sesuai kanal |
| Pajak/setoran dan sisa dana | **Bukti Setor & Pajak** | Buku Pajak dan mutasi kas terkait |
| Kas manual/koreksi | **Buku Kas → Buku Kas Umum** | Mutasi manual sesuai kategori yang diizinkan |
| Bank ke kas tunai | **Buku Kas → Tarik Tunai** | Pasangan Bank keluar + Kas Tunai masuk |
| Bunga/biaya bank saat tutup buku | **Buku Kas → Tutup Buku Bulanan** | Mutasi otomatis sesuai hasil penutupan |

Tombol dari Register Invoice dan Detail SPK hanyalah pengarah ke Jurnal Pembayaran. Dengan demikian pengguna tidak perlu menebak apakah pembayaran dicatat di Invoice, SPK, atau Buku Kas.

> **Kunci Bulan Terbuka.** Tanggal bayar harus jatuh di Bulan Terbuka (Bab 3) — ini berlaku untuk jurnal pembayaran, pembayaran upah, transaksi kas manual, bukti setor, penerimaan dana, dan tanggal invoice. Pencatatan bertanggal di bulan tertutup ditolak aplikasi.

### Penerimaan Dana Bantuan

Menu **Keuangan → Penerimaan Dana** mencatat pencairan Bantuan Pemerintah yang diterima sekolah. Sesuai Juknis Revitalisasi SMP 2026, pencairan bertahap: **Tahap 1 sebesar 70%**, dan **Tahap 2 sebesar 30%** sesudah kemajuan pekerjaan mencapai minimal 50%. Tombol **Catat Tahap 1 / Catat Tahap 2** pada baris tahapnya membuka formulir terisi tahap itu + jumlah kekurangannya + kanal penerimaan terakhir (tombol **Catat Penerimaan** membuka tahap tersisa pertama); pratinjau di formulir menampilkan saldo kanal sesudah terima. Penerimaan otomatis tampil sebagai kas masuk di Buku Kas, dan kuitansi penerimaannya dapat **dicetak** mengikuti format dokumen Juknis. Pencatatan hanya untuk peran **bendahara** atau **admin**.

Jumlah penerimaan **terisi otomatis** sebesar sisa target tahap terpilih (target tahap dikurangi yang sudah diterima; tetap boleh diubah). Aplikasi memberi **peringatan** (bukan penolakan) bila Tahap 2 dicatat sebelum kemajuan fisik mencapai 50%, atau bila total satu tahap melewati target tahapnya — periksa kembali data fisik dan pagunya bila peringatan ini muncul.

### Buku Kas (BKU)

Menu **Keuangan → Buku Kas** adalah pembukuan resmi menurut Juknis: **Buku Kas Umum (BKU), Buku Bank, Buku Pembantu Kas Tunai, dan Buku Pajak** (tab di bagian atas halaman). Baris pembayaran dicatat **bruto** dan pajak yang dipungut (PPN, PPh 22, PPh 21) tampil sebagai **baris pungut tersendiri** — tidak digabung ke baris pembayaran; setoran pajak tampil sebagai baris keluar dari Bukti Setor. **Buku Pajak** hanya menampilkan baris pungut (penerimaan), pajak bunga bank otomatis tutup buku (penerimaan), dan setor (pengeluaran) sehingga saldonya adalah pajak yang belum disetor. Isi buku gabungan otomatis dari:

- transaksi manual yang dicatat di halaman ini (koreksi dan kas lain-lain),
- penerimaan dana (modul Penerimaan Dana),
- pembayaran invoice (Jurnal Pembayaran),
- pembayaran upah, dan
- bukti setor pajak.

Tata letak halaman: tab lima buku (BKU/Bank/Tunai/Pajak/SPJ Bulanan) di kiri sejajar sebaris dengan baris aksi di kanan (pemilih bulan, tombol **Tampilkan**, dan **Cetak** berlabel bulan yang sedang dilihat), lalu **KPI ringkas per tab** untuk bulan yang dilihat (Saldo Awal, Masuk bruto penerimaan, Keluar bruto pengeluaran, Saldo Akhir neto — BKU memecah Bank + Tunai, Pajak menyebut total kewajiban belum disetor, SPJ dari snapshot beku), tombol aksi kontekstual tab (Buku Bank → **Tarik Tunai**, Buku Kas Tunai → **Catat Transaksi** kanal tunai, Buku Pajak → **Setor** kewajiban tertua; modal pencatatannya tetap satu rumah di tab Buku Kas Umum/Bukti Setor), lalu tabel buku bulan berjalan yang **terbuka sebagai bawaan** bersama panel catatnya, sedangkan panel **Tutup Buku Bulanan terlipat** (dibuka saat akhir bulan). Nomor bukti bulan yang belum ditutup berlabel **sementara** — baru beku sesudah Tutup Buku, jangan dirujuk sebagai nomor resmi. Formulir Kas Manual/Tarik Tunai menampilkan **pratinjau saldo kanal sesudah transaksi** (minus ditandai merah sebelum simpan). Penjelasan pembukuan (sumber baris buku, pemisahan baris pungut/setor pajak, dan aturan ubah baris) tampil lewat tombol lingkaran **?** di samping judul panel, bukan sebagai paragraf di halaman. **Setiap tab hanya menampilkan bukunya sendiri** — tab **Buku Bank**, **Buku Kas Tunai**, dan **Buku Pajak** berisi tabel buku itu saja (saldo awal, mutasi, saldo akhir, tombol Ubah per baris, dan cetak buku tersebut). Panel **Catat Transaksi Kas Manual** (tombol catat dan tombol **Tarik Tunai dari Bank** sejajar dengan tombol hapus; daftar transaksi manual berada dalam panel yang sama) dan panel **Tutup Buku Bulanan** (kartu ringkasan saldo satu baris berada di dalamnya) **hanya ada di tab Buku Kas Umum** — pencatatan manual dan penutupan buku adalah fungsi Buku Kas Umum, tidak diulang di tab lain. Daftar pada panel manual **tidak memuat baris penerimaan dana** — baris itu milik modul **Penerimaan Dana** (dicatat, dihapus, dan dikosongkan di sana; di Buku Kas ia hanya tampil sebagai baris buku dan dapat diubah dari tombol Ubah pada barisnya, dengan kategori tetap). Nama bulan dan hari di seluruh aplikasi dan cetakan memakai **bahasa Indonesia**.

**Baris saldo awal & urutan baris.** Baris teratas tabel buku adalah **saldo awal bulan** — baris tampilan bertanggal **1** bulan itu dengan label mengikuti bukunya (mis. **"Saldo Bank Bulan Mei 2026"** di Buku Bank, **"Saldo Kas Tunai Bulan Mei 2026"** di Buku Kas Tunai; BKU "Saldo Kas Bulan …", Buku Pajak "Saldo Pajak Bulan …"), bukan transaksi yang dicatat. Baris-baris mutasi sesudahnya diurutkan **kronologi tanggal transaksi, seri pada tanggal yang sama diputus urutan pencatatan** (waktu catat, lalu id; baris pungut mengikuti baris pembayarannya) — berlaku sama di tampilan layar dan cetakan bulan terbuka — dan kolom saldo berjalan mengikuti urutan tampilan itu, sehingga tanggal tidak lagi naik-turun. Bulan yang sudah ditutup tetap menampilkan urutan snapshot bekunya apa adanya (tidak diurut ulang). Penjaga saldo tidak-minus tetap menilai menurut tanggal transaksi, bukan urutan tampilan.

**Format cetakan buku.** Cetakan mengikuti format resmi Program Revitalisasi SMP 2026. **BKU** (format 4.1) bertata letak **dua sisi**: sisi kiri **Penerimaan** (Tanggal, Uraian, No Bukti, Jumlah) dan sisi kanan **Pengeluaran** (Tanggal, Uraian, Jml, No Bukti, **Jenis Biaya**, Jumlah) — baris saldo awal bulan menjadi baris pertama sisi penerimaan; di bawahnya tercetak **Total Pengeluaran**, **Saldo Kas Umum**, dan **Total Penerimaan**, dan untuk bulan yang sudah ditutup juga **pernyataan penutupan resmi** (Saldo Buku Kas Umum terdiri dari Saldo Bank + Saldo Kas Tunai beserta Perbedaannya), diikuti paragraf rekonsiliasi akhir bulan. Kolom **Jenis Biaya** terisi otomatis dari jenis transaksi (Belanja Barang/Jasa, Upah Pekerja, Setoran Pajak, Pengembalian Sisa Dana, Biaya Bank, Koreksi, Tarik Tunai dari Bank, Lainnya). **Buku Bank** (judul resmi "BUKU BANK (BB)"), **Buku Pembantu Kas Tunai**, dan **Buku Pajak** memakai kepala isian (Bulan, Nama Sekolah, NPSN, Kabupaten, Provinsi) dan tabel **No | Tanggal | Uraian | No Bukti | Debet/Penerimaan | Kredit/Pengeluaran | Saldo** dengan baris **Jumlah** sebelum saldo akhir. Kabupaten/Provinsi pada kepala isian diambil dari data sekolah di Pengaturan. Keempat cetakan buku **tidak memakai kop surat** dan berorientasi **A4 landscape**. Pada baris **pembayaran invoice**, uraian cetakan dilengkapi **rincian barang yang dibeli** sebagai keterangan — "Membeli {qty} {satuan} {nama bahan} @{harga satuan}" per rincian SPK terkait, masing-masing sebagai baris tersendiri di bawah baris utamanya dengan jumlahnya (qty × harga satuan) **sebaris persis** dengan uraiannya di kolom jumlah. Rincian itu **hanya keterangan**: yang terhitung tetap jumlah baris jurnal pembayaran (saldo dan total tidak berubah), dan pembayaran sebagian tetap menampilkan rincian SPK apa adanya. Bila keterangan pembayaran **ditulis sendiri** (uraian belanja manual, bukan isian otomatis ringkasan isi invoice), uraian baris pembayaran di Buku Kas (layar maupun cetakan) menampilkan **teks manual itu saja** tanpa awalan otomatis "Pembayaran Invoice … (SPK …) ·" — rincian barangnya tetap tampil seperti biasa; keterangan yang dibiarkan kosong atau persis isian otomatis memakai uraian berawalan seperti semula. Pada cetakan **BKU**, jumlah baris rincian belanja/upah diletakkan di kolom **Jml** sisi Pengeluaran (kolom Jumlah baris rincian kosong). Pada baris **pembayaran upah**, uraian cetakan dilengkapi **rincian upah per jenis tenaga** sebagai keterangan — "Membayar Upah {Jenis} {OH} OH @{tarif}" per baris pembayaran upah anggota transaksi, juga sebagai baris tersendiri dengan jumlahnya (bruto OH × tarif) sebaris persis dengan uraiannya; yang terhitung tetap jumlah baris jurnal pembayaran (netto sesudah PPh 21). Baris lain (setor, manual, pungut pajak) tidak diberi rincian. **Kepala kolom** semua lembar cetak bertabel **tercetak ulang di halaman kedua dan seterusnya**, rata tengah dengan latar abu tipis agar berbeda dari isi tabel. Kolom **No. Bukti** pada cetakan buku kas rata tengah. Khusus **BKU dua sisi**: bila uraian penerimaan pada suatu baris terisi, sel sisi Penerimaan direntangkan menutupi baris rincian pengeluaran di bawahnya sehingga tidak ada baris kosong di sisi Penerimaan.

Transaksi manual **hanya untuk koreksi/kas lain-lain**: kategori penerimaan dana, pajak, dan sisa dana tidak lagi dicatat di sini — gunakan modul pemiliknya (Penerimaan Dana, Bukti Setor, Jurnal Pembayaran, Pembayaran Upah; tautannya tersedia di panel catat). Pengeluaran manual yang melewati sisa pagu diberi **peringatan** saat dicatat.

**Tarik Tunai dari Bank.** Tombol **Tarik Tunai dari Bank** di panel yang sama membuka formulir khusus pindah dana bank → tunai (isian hanya tanggal, jumlah, dan keterangan): satu kali simpan menulis **kedua sisi sekaligus** — bank keluar dan tunai masuk sebesar jumlah yang sama pada tanggal yang sama — sehingga tidak perlu lagi mencatat dua transaksi manual yang rawan salah arah. Uraian kedua barisnya **otomatis**: sisi bank keluar beruraian **"Pengeluaran - Tarik Tunai"** dan sisi tunai masuk beruraian **"Penerimaan - Pergeseran Uang di Bank"** (keterangan tambahan yang diisi masuk kolom keterangan kedua baris). Penjaganya sama seperti transaksi manual: peran bendahara/admin, tanggal di Bulan Terbuka, saldo bank tidak boleh minus sesudah penarikan, dan kedua baris tercatat di jejak audit. Baris hasil formulir ini tetap transaksi manual biasa — dapat diubah/dihapus lewat mekanisme yang ada.

**Saldo per kanal tidak boleh minus.** Setiap pengeluaran (jurnal pembayaran, upah, bukti setor, kas manual keluar) ditolak bila membuat saldo **bank** atau **kas tunai** minus pada tanggal transaksi itu atau sesudahnya — tanggal pembayaran harus didanai penerimaan yang sudah tercatat sebelumnya. Untuk pembayaran tunai yang dananya masih di bank, gunakan formulir **Tarik Tunai dari Bank** di atas atau centang **tarik otomatis** pada formulir pembayaran (Bab 14).

**Koreksi bulan tertutup lewat jurnal balik.** Kategori **Koreksi bulan tertutup (jurnal balik)** pada transaksi manual wajib memilih **transaksi asal** di bulan yang sudah ditutup; koreksi tercatat di bulan terbuka sebagai lawan transaksi asal (masuk menjadi keluar dan sebaliknya) dengan keterangan rujukan ke transaksi asalnya. Bulan tertutup sendiri tidak pernah diubah.

**Mengubah baris buku (bulan terbuka).** Setiap baris pada bulan terbuka mempunyai tombol **Ubah**: transaksi manual dapat diubah penuh (tanggal, uraian, jumlah, kanal, kategori); jurnal pembayaran dapat diubah tanggal bayar, kanal, dan keterangannya (jumlah mengikuti nilai invoice; PPN/PPh 22 dan baris pungutnya terhitung otomatis); pembayaran upah dapat diubah lewat formulir yang sama seperti pencatatannya (tanggal bayar, keterangan, serta orang-hari dan tarif pada baris jenis tenaga catatan itu — baris jenis lain nonaktif; gedung/pekerjaan/penerima lama tidak diubah). Perubahan ditolak bila tanggal lama atau baru berada di luar Bulan Terbuka, membuat saldo bank/kas tunai minus pada tanggal mana pun, atau — khusus baris pembayaran — **tanggalnya diubah ke sebelum pencatatan terakhir** selain baris itu sendiri (tanggal yang tidak diubah tetap boleh disimpan). Baris pungut pajak tidak diubah langsung karena merupakan turunan pembayaran dan mengikuti perubahan pembayarannya; baris bukti setor diubah di modul Bukti Setor & Pajak. Setiap perubahan tercatat di jejak audit.

Buku ditutup per bulan lewat panel Tutup Buku (saldo awal, mutasi, saldo akhir dibekukan — lihat Bab 3) dan dapat **dicetak** mengikuti format dokumen Juknis. Panelnya **terpandu**: isi saldo koran + kas fisik, lalu bunga/pajak bunga/biaya, dan aplikasi menampilkan **selisih rekonsiliasi langsung** serta **saldo akhir sesudah bunga/biaya otomatis dicatat** — angka itulah yang disebut pada konfirmasi Tutup Buku; selisih wajib dijelaskan. Saat menutup buku, bendahara mengisi **daftar periksa rekonsiliasi**: saldo rekening koran bank, kas fisik hasil opname, bunga bank, pajak bunga bank, dan biaya bank bulan itu (0 bila tidak ada; pajak bunga boleh dikosongkan). Bunga bank dan **pajak bunga bank** yang dinyatakan dicatat **otomatis sebagai Penerimaan kanal bank** bertanggal **akhir bulan yang ditutup** (tampil di **Buku Bank** dan **BKU**; pajak bunga juga tampil di **Buku Pajak** sebagai pajak terpungut), biaya bank sebagai pengeluaran bank — masing-masing hanya bila belum tercatat bulan itu, dan tutup buku tidak gagal hanya karena bunga/pajak bunga nol atau kosong. Jumlah pajak bunga berasal dari isian panel itu (sesuai rekening koran), tidak dihitung aplikasi. Selisih bank/tunai tersimpan pada catatan tutup buku serta tampil di panel dan cetakan. **Transaksi manual** hanya dapat dicatat peran **bendahara** atau **admin**. Mengosongkan Buku Kas hanya menghapus transaksi manualnya — baris dari modul lain (termasuk penerimaan dana) dihapus di modul sumbernya masing-masing — dan hanya dapat dilakukan **admin**.

Setiap baris buku mempunyai **Nomor Bukti** urut per bulan. Saat buku ditutup, baris bulan itu **dibekukan sebagai snapshot** bernomor bukti — cetakan bulan tertutup selalu membaca snapshot ini sehingga identik dengan yang ditandatangani.

### SPJ Bulanan

Tab **SPJ Bulanan** di menu **Keuangan → Buku Kas (BKU)** (tab kelima sesudah Buku Kas Umum/Bank/Tunai/Pajak; tautan lama `spj-bulanan` dialihkan ke tab ini) menampilkan **Surat Pertanggungjawaban per bulan tertutup**: daftar bukti dari snapshot beku Buku Kas Umum (nomor bukti, tanggal, uraian, kanal, penerimaan/pengeluaran) dengan tautan ke dokumen asalnya (Jurnal Pembayaran, Pembayaran Upah, Bukti Setor, atau Buku Kas). Bulan yang ditutup sebelum snapshot diterapkan ditandai **belum lengkap** — buka kembali lalu tutup ulang bulan itu agar snapshotnya terbentuk. SPJ yang belum lengkap diberi **peringatan** di panel Tutup Buku dan saat mencatat Penerimaan Dana Tahap 2 (peringatan saja, tidak memblokir).

### Bukti Setor & Pajak

Menu **Keuangan → Bukti Setor & Pajak** mencatat penyetoran pajak yang dipungut/dipotong bendahara (**PPh 22, PPN, PPh 21, PPh 23, PPh Pasal 4 ayat (2)**) ke kas negara: tanggal setor, masa pajak, kode e-billing, dan **NTPN**. Register ini membandingkan setoran terhadap kewajiban pajak yang timbul dari transaksi, dan juga mencatat pengembalian sisa dana bantuan lewat **SIMPONI** — sesuai tata cara penyetoran pada Juknis. Pencatatan hanya untuk peran **bendahara** atau **admin**.

Tombol **Setor** pada baris kewajiban membuka formulir terisi **jenis, masa, dan jumlah kekurangannya** — masa dipilih dari **daftar kewajiban** (bukan diketik bebas), tinggal mengisi Kode Billing/NTPN; setoran di luar daftar (kelebihan/gabungan masa lain) lewat lipatan **Lanjutan** berpemilih bulan. Pratinjau formulir menampilkan sisa kewajiban dan **saldo bank sesudah setor** (setoran keluar dari Buku Bank; minus ditandai merah). **Masa pajak wajib** untuk setoran pajak — setoran tanpa masa tidak akan menutup kewajiban mana pun. Setoran yang melebihi kewajiban tetap diterima dengan **peringatan**. Riwayat menandai baris **NTPN belum diisi**. Tanggal setor mengikuti **lantai kronologi** yang sama seperti pembayaran lain: tidak boleh sebelum pencatatan terakhir di pembukuan dan wajib di Bulan Terbuka.

Tombol **Setor Multi-Jenis** menyetor **beberapa jenis/masa sekaligus dalam satu formulir**: tanggal setor diisi sekali, tiap baris satu kewajiban (jenis+masa+jumlah terisi kekurangan, boleh diubah/ditambah/dihapus barisnya) dengan **Kode Billing dan NTPN per baris — NTPN yang sama antarbaris boleh** (e-billing gabungan). Simpan bersifat **transaksional semua/batal**: satu baris tidak sah (pesan menyebut nomor barisnya), tanggal di luar Bulan Terbuka/sebelum pencatatan terakhir, atau total membuat saldo bank minus berarti **tidak ada baris yang tersimpan**. Jenis+masa yang sama dua kali dalam satu formulir ditolak agar digabung jadi satu baris. Sesudah berhasil, kewajiban terhitung ulang dan pesan sukses menyebut sisa kewajiban pajak yang belum disetor; tiap baris tercatat di jejak audit dan snapshot SPJ bulan tertutup tidak pernah tersentuh.

Panel **Buku Pembantu Pajak** di halaman yang sama membandingkan kewajiban vs setoran per jenis dan masa dengan saldo **Belum Disetor** (termasuk baris total) — kewajiban yang masih harus disetor ke kas negara.

## 15. Buku Material & Sisa Bahan

- **Buku Material** (menu **Material → Buku Material**): buku besar bahan menjadi dasar stok. Barang **masuk tercatat OTOMATIS dari BAST** — tanggalnya mengikuti tanggal BAST dan jumlahnya sebesar rincian SPK yang diterima — sehingga yang dicatat manual di sini hanya barang **keluar** (tanggal diisi sendiri). Tabel utama tampil **gabungan per bahan**: satu baris per bahan dengan total **Masuk** (penerimaan BAST), total **Keluar** (catatan manual), dan **Sisa Stok**. Tombol **Rincian** pada baris bahan membuka rincian sumbernya: daftar **masuk per BAST** (nomor BAST, tanggal, SPK, qty — nomor BAST berupa tautan tab baru ke cetak BAST, sedangkan tombol **SPK … · kebutuhan** membuka modal **Kebutuhan Gedung** bahan itu — per gedung yang membutuhkannya: **Kebutuhan** (dari BOQ), **Distribusi** (yang sudah keluar ke gedung itu), dan **Sisa** (sisa negatif tampil merah berketerangan kelebihan), ditutup baris total; kepala modal menyebut stok tersedia dan baris gedung yang sisa kebutuhannya masih di atas nol mempunyai tombol **Keluar Sisa · (jumlah)** yang membuka form Catat Barang Keluar terisi bahan, gedung tujuan, dan jumlah sebesar yang lebih kecil antara sisa kebutuhan gedung itu dan stok tersedia) dan daftar **keluar** bahan itu (tanggal, No. BPB, gedung tujuan, qty, keterangan) — tombol **Ubah/Hapus** catatan keluar dan kotak centang **Hapus Terpilih** ada pada daftar keluar tersebut (centang **Pilih semua** di bilah alat hanya mencentang baris yang terlihat). Catatan masuk dari BAST tidak bisa diubah/dihapus dari halaman ini. Catatan masuk manual lama tidak lagi ditampilkan dan tidak dihitung. Kolom **Gedung Tujuan** boleh diisi untuk mencatat pemakaian per gedung; stok utama tetap se-sekolah (total penerimaan BAST dikurangi total keluar).
- **Keluar Massal + penjaga sumber/peruntukan**: tombol **Keluar Massal** membuka form keluar banyak bahan sekaligus — gedung tujuan, tanggal, No. BPB, dan keterangan diisi **sekali untuk semua baris**, tiap baris bahan satu baris sejajar (bahan, jumlah keluar beserta satuannya, tombol hapus) ditambah/dihapus seperlunya, lalu **Catat Semua** menyimpan semuanya sekaligus: satu baris gagal (mis. jumlah melebihi stok) berarti **semua baris batal** dengan pesan menyebut barisnya. Pada form massal kotak penjaga ringkas hanya tampil di bawah baris yang bermasalah; pada form Catat Barang Keluar biasa, tiap bahan menampilkan **satu kotak penjaga ringkas** — **Sumber** (BAST/SPK masuk tertua yang stoknya masih tersisa), **Peruntukan** gedung menurut komponen BOQ gedung itu (pekerjaan BOQ-nya disebut, mis. bowplank untuk Paku Biasa) dan peruntukan SPK — termasuk SPK manual di luar Rencana Belanja — daftar lengkapnya di lipatan satu klik, dan **Stok tersedia** beserta sisa kebutuhan gedung tujuan. Pengenalan kebutuhan yang sama berlaku di **Sisa Bahan**, panel **Perlu Perhatian** Dashboard, dan **Master Bahan**: bahan komponen BOQ (termasuk nama setara seperti Paku Biasa pada bowplank) dan bahan SPK manual kebutuhan RAB-nya terhitung, bukan nol. Bila gedung tujuan **bukan peruntukan** bahan itu atau jumlahnya **melebihi sisa kebutuhan** gedung itu (keluar tanpa gedung: melebihi stok/sisa kebutuhan total), tampil **peringatan merah** dan simpan hanya jalan sesudah Bapak/Ibu mengonfirmasikannya pada modal konfirmasi — keputusan itu tercatat di **Jejak Audit**. **Satu aturan tanggal** berlaku di kedua form: awalnya hari ini, begitu bahan (pada form massal: bahan pertama) dipilih tanggal mengikuti **rekomendasi bulan masuk** bahan itu, selalu dengan **label asal tanggal** di bawah isian; tanggal yang diubah manual tidak ditimpa lagi, dan tanggal di luar bulan masuk diberi peringatan kuning per baris (tidak memblokir simpan).
- **Lencana stok menipis**: pada tabel utama, bahan yang sisa stoknya di bawah sisa kebutuhan semua gedung diberi lencana **Stok menipis −(kurang)** (kuning), atau **Stok habis −(kurang)** (merah) bila stoknya habis tetapi kebutuhan tersisa masih ada; arahkan kursor ke lencana untuk melihat angka stok, sisa kebutuhan total, dan kekurangannya.
- **Klik di luar modal tidak menutup modal**: klik tidak sengaja pada latar gelap di luar modal (form, informasi, kebutuhan gedung, konfirmasi) tidak menutupnya — tutup hanya lewat tombol **Batal/Tutup/Mengerti** atau tombol **Escape** pada papan ketik.
- Halaman dibuka dengan **bilah ringkasan + aksi** (bahan berstok, stok menipis/habis, gedung masih bersisa kebutuhan, tombol Catat/Keluar Massal/Cetak) dan **tabel utama langsung terlihat**; panel Kebutuhan dan Rekap menjadi **panel lipat di bawah tabel** (tertutup secara bawaan, hitungan pada judulnya), dan **Kosongkan** pindah ke panel lipat **Pengelolaan data — Zona bahaya** paling bawah.
- Panel **Kebutuhan Bahan per Gedung** membandingkan kebutuhan BOQ tiap gedung dengan yang sudah keluar ke gedung itu (sisa kebutuhan; baris merah berarti keluar sudah melebihi kebutuhan atau bahan itu bukan kebutuhan gedung tersebut) — periksa panel ini sebelum mencatat agar tidak salah gedung. Panel dapat **disaring per gedung**, gedung **diurutkan dari persentase sisa kebutuhan terbesar** (yang paling belum terpenuhi tampil lebih dulu; persennya tertulis pada judul tiap gedung), dan baris kebutuhan yang sisa serta stoknya masih ada mempunyai tombol **Keluar Sisa** langsung dari panel ini.
- Panel **Rekap Keluar per Gedung** merangkum total bahan yang sudah keluar ke masing-masing gedung; tombol **Detail** ikon mata tiap baris membuka daftar catatan keluar bahan itu ke gedung itu (No. Urut | Tanggal | Jlh Keluar | Keterangan) ditutup baris Total yang sama dengan angka Sudah Keluar pada rekap. Panel **Rekap Pemakaian Non-Gedung** (tampil hanya bila ada pemakaian non-gedung) merangkum per bahan total yang sudah keluar **tanpa gedung tujuan** — gudang bersama/pemakaian umum, termasuk bahan dari SPK non-gedung — beserta stok yang masih tersedia. Tombol **Ubah** per bahan pada rekap itu membuka daftar catatan keluar non-gedung bahan tersebut (Tanggal | Qty | Keterangan); tiap catatan diubah lewat form Ubah Catatan Keluar yang sama — gedung tujuan boleh diisi menjadi gedung tertentu — dan sesudah disimpan angka rekap terhitung ulang.
- Pada form catat keluar, **pilihan bahan hanya menampilkan bahan yang masih berstok** (penerimaan BAST dikurangi yang sudah keluar) beserta sisa stoknya; urutan isiannya **Bahan → Gedung Tujuan → Jumlah Keluar** (tanggal/No. BPB menyusul; gedung kosong berarti gudang bersama/non-gedung), dan kotak penjaga di bawah isian menampilkan sumber, peruntukan, stok tersedia, serta kebutuhan, sudah keluar, dan sisa kebutuhan gedung itu untuk bahan tersebut. Tombol **Isi sisa kebutuhan (jumlah)** pada form mengisi jumlah sebesar yang lebih kecil antara sisa kebutuhan dan stok — jalan pintas Keluar Sisa tanpa pindah modal. Jumlah **Keluar** yang melebihi stok tersedia **ditolak** aplikasi. Jumlah keluar **terisi otomatis** sebesar yang lebih kecil antara stok dan sisa kebutuhan gedung terpilih (tetap boleh diubah), **tanggal wajib diisi**, dan **nomor BPB disarankan** nomor berikutnya. Tanggal keluar **direkomendasikan berada di bulan yang sama dengan tanggal masuk bahan itu** (acuan BAST tertua yang stoknya masih tersisa): sesudah bahan dipilih, tanggal terisi awal rekomendasi itu — hari ini bila masih di bulan masuk, tanggal terakhir bulan masuk bila bulan itu sudah lewat — lengkap dengan **label asal tanggal** ("Tanggal: rekomendasi bulan masuk BAST …" atau "Tanggal: diubah manual …"). Bila tanggal diganti ke bulan lain muncul **peringatan kuning** dan tombol **Pakai rekomendasi**; peringatan ini **tidak memblokir simpan**, keputusan tetap di tangan pencatat. Keterangan yang sama tampil pada form **Ubah Catatan Keluar**. Form yang sama juga dibuka dari tombol **Keluar** berlabel pada baris bahan di tabel gabungan dengan bahan itu sudah terpilih — tombolnya nonaktif bila sisa stok bahan habis.
- **Catatan keluar manual bisa diubah**: tombol **Ubah** pada daftar keluar di rincian bahan membuka form **Ubah Catatan Keluar** (tanggal, No. BPB, gedung tujuan, bahan, jumlah keluar, keterangan) yang sudah terisi nilai barisnya; baris masuk dari BAST tidak punya tombol ini. Pilihan bahan pada form ubah memuat semua bahan aktif, dan petunjuknya menampilkan stok yang tersedia untuk baris itu. Perubahan yang membuat sisa stok bahan **negatif pada tanggalnya** (mis. jumlah keluar diperbesar melewati stok, atau tanggal dimundurkan sebelum penerimaan BAST) **ditolak** aplikasi dengan penjelasan; perubahan yang tercatat di Jejak Audit. Sesudah diubah, sisa stok pada buku besar dan cetakan terhitung ulang otomatis.
- **Cetak Buku Material**: tombol **Cetak Buku Material** pada panel buku besar mencetak laporan yang mudah dibaca: kepala berisi periode transaksi dan tanggal cetak, **Ringkasan Saldo Akhir per Bahan** (Total Masuk, Total Keluar, Sisa Akhir, bahan habis ditandai), lalu **Rincian Mutasi per Bahan** (satuan sekali di kepala kelompok; kolom No, Tanggal, Dokumen — **BAST** untuk bahan masuk dan **BPB** untuk bahan keluar — Masuk, Keluar, Sisa berjalan, Keterangan sumber SPK/penyedia atau gedung tujuan) ditutup subtotal tiap bahan yang sama dengan ringkasannya, lebar kolom kedua tabel tetap proporsional (No sempit, Tanggal/Dokumen pas satu baris, Masuk/Keluar/Sisa sama lebar, Keterangan paling lebar), catatan definisi BAST/BPB/SPK, nomor halaman, dan blok tanda tangan Ketua P2SP, Kepala Pelaksana, dan Sekretaris/Logistik yang sejajar dengan tempat/tanggal.
- **Sisa Bahan** (tab **Sisa Bahan** di menu **Material → Buku Material**; tautan lama `sisa-bahan` dialihkan ke tab ini): kolom dikelompokkan dua blok agar dua konsep sisa tidak tertukar — **Pengadaan** (Qty RAB, Masuk SPK, **Belum Masuk SPK** = yang belum dibeli/dikontrakkan) dan **Gudang** (Stok = penerimaan BAST dikurangi keluar, fisik di gudang). Ringkasan status di atas tabel (Melebihi RAB, Belum masuk SPK, Sebagian, Sudah penuh, Stok kosong) bisa **diklik untuk menyaring**; nama bahan membuka Master Bahan tersaring bahan itu. Perbandingan status memakai pembulatan dua desimal sesuai angka yang tampil, jadi bahan yang Masuk SPK-nya sama dengan Qty RAB (mis. 2,25 dari 2,25) berstatus **Sudah penuh**, bukan Melebihi RAB; kelebihan nyata 0,01 atau lebih tetap ditandai Melebihi RAB dan muncul di panel Perlu Perhatian Dashboard beserta angka kelebihannya. Bahan tanpa kebutuhan (Qty RAB 0 dan belum pernah masuk SPK) disembunyikan secara bawaan — tombol **Tampilkan bahan tanpa kebutuhan (n)** di atas tabel membukanya kembali.

## 16. Laporan & Ekspor Excel

Menu **Laporan → Laporan & Ekspor**: ringkasan belanja sekolah, rekap per gedung, dan rekap per SPK. Tersedia:

- **Cetak laporan** ber-kop sekolah,
- **Ekspor Excel**: Rekap SPK, Buku Material, dan Sisa Bahan (berkas `.xlsx`).

### Template Laporan — dokumen berformat bebas dari template Excel

Menu **Laporan → Template Laporan** adalah mesin laporan yang mengikuti cara kerja SPJ BOSP: format dokumen tidak dikunci aplikasi, melainkan ditentukan berkas template Excel yang Bapak/Ibu tata sendiri.

1. **Unduh template contoh** untuk jenis yang diinginkan — Dokumen SPK (konteks satu SPK), Laporan Gedung (satu gedung), atau Laporan Sekolah (rekap). Berkas contoh berisi semua penanda yang tersedia.
2. **Tata ulang di Excel** sebebasnya (kop, tabel, tanda tangan): yang penting penanda seperti `{{NAMA_SEKOLAH}}`, `{{TOTAL_SPK_RP}}`, `{{TANGGAL_SPK_PANJANG}}` ejaannya tidak diubah. Untuk tabel rincian, tulis penanda baris (`{{RINCIAN_NAMA}}`, `{{RINCIAN_QTY}}`, dst.) pada **satu baris contoh** — saat render, baris itu digandakan mengikuti jumlah data.
3. **Unggah** berkasnya di halaman Template Laporan. Aplikasi memindai dan mencatat penanda yang terdeteksi. Nama template yang dikosongkan memakai **nama berkas unggahan** (tanpa ekstensi).
4. **Render** dari data nyata: pilih SPK/gedung pada baris template, atau langsung dari tombol *Unduh dari Template* di Detail SPK dan halaman Gedung. Hasilnya berkas .xlsx siap cetak.

Aturan mesinnya: nilai uang tersedia dua bentuk — angka polos (mis. `{{TOTAL_SPK}}` → 8750000, bisa dijumlah Excel) dan terformat (`{{TOTAL_SPK_RP}}` → 8.750.000). Bila ada penanda yang tidak dikenal atau tidak ada nilainya, **render dibatalkan** dan penandanya disebutkan — perbaiki ejaan penanda pada template terhadap katalog di halaman yang sama (katalog menampilkan contoh nilai dari data nyata). Cetakan HTML bawaan aplikasi tetap tersedia seperti biasa; template adalah jalur tambahan untuk format khusus (mis. format dinas kabupaten).

Kemampuan blok berulang: satu sheet boleh memuat banyak tabel berulang — blok contoh adalah baris-baris berurutan berpenanda awalan yang sama (boleh lebih dari satu baris), dan awalan yang sama boleh muncul lagi di tempat lain pada sheet yang sama; semuanya digandakan mengikuti datanya, dan seluruh isi baris contoh (termasuk label tanpa penanda) ikut tersalin. Penanda boleh ditebalkan sebagian di Excel — sel berformat campuran tetap terbaca dan diganti (hasil rendernya menjadi teks polos satu format untuk sel itu). Pada konteks SPK tersedia juga blok daftar lengkap `RPT_BAP_…`, `RPT_BAST_…`, dan `RPT_INV_…` yang memuat SEMUA BAP/BAST/Invoice SPK itu (penanda biasa `BAP_…`/`BAST_…`/`INVOICE_…` tetap hanya dokumen pertamanya). Kolom `KERJA_…` pada laporan gedung memakai harga berjalan (revisi disahkan → analisa AHSP → dokumen), basis yang sama dengan Nilai Analisa, jadi total kolom `KERJA_NILAI` menyamai `NILAI_ANALISA` (selisih pembulatan per baris paling beberapa rupiah); harga dokumen asli tersedia sebagai `KERJA_HARGA_DOKUMEN`/`KERJA_NILAI_DOKUMEN`. Ukuran berkas template dibatasi 5 MB, dan berkas template ikut tercadangkan: Backup dari Pemeliharaan Database menjadi paket .zip (database + template) dan memulihkannya mengembalikan template juga.

## 17. LPJ — sekolah dan per gedung

Menu **Laporan → LPJ & Realisasi**: pertanggungjawaban per gedung (anggaran BOQ, realisasi belanja bahan + upah, persen fisik, sisa) dan rekap gabungan satu sekolah. LPJ dapat dibuka per gedung maupun **dicetak** untuk sekolah dan per gedung. Menu **Laporan → RAB Gabungan** menyajikan RAB beberapa gedung sekaligus (pekerjaan sama dijumlahkan lintas gedung) beserta cetaknya.

## 18. Manajemen Pengguna

Menu **Pengaturan → Manajemen User** (khusus admin): tambah pengguna, ubah nama/peran/kata sandi, dan hapus pengguna. Peran yang tersedia: **admin, ketua, bendahara, pelaksana, kepsek, operator**. Perlindungan bawaan: akun Anda sendiri tidak dapat dihapus, dan admin terakhir tidak dapat dihapus/diturunkan perannya. Pengguna yang dinonaktifkan atau terhapus tidak dapat masuk lagi. Saat menambah pengguna, **username disarankan otomatis dari nama** yang diketik (huruf kecil bertitik) selama isian username belum diubah manual.

**Akun baru wajib ganti sandi.** Setiap akun yang dibuat admin — dan akun bawaan admin — memiliki status *harus ganti sandi*. Sesudah masuk, pengguna hanya bisa membuka **Profil** sampai sandinya diganti; menu lain menolak akses. Admin dapat mengatur ulang sandi pengguna dari halaman ini, dan pengguna itu akan diminta menggantinya lagi saat masuk.

### Masuk Sebagai (khusus admin)

Tombol **Masuk Sebagai** pada baris pengguna di halaman ini membuat admin masuk dan bertindak sebagai pengguna tersebut — berguna untuk membantu pengguna yang kesulitan atau menguji tampilan perannya. Sesudah konfirmasi, sesi beralih ke pengguna target: menu, gerbang peran, dan akses menu mengikuti **peran target**, bukan admin. Strip emas di bagian atas setiap halaman menyatakan *"Anda sedang masuk sebagai {nama}"* lengkap dengan tombol **Kembali ke akun saya** untuk memulihkan sesi admin tanpa masuk ulang. Masuk Sebagai tidak bisa dilakukan ke akun sendiri, ke akun nonaktif, atau berantai (masuk sebagai di dalam masuk sebagai); tombol **Keluar** saat masuk sebagai mengakhiri sesi sepenuhnya. Mulai dan selesainya tercatat di **Jejak Audit** sebagai aksi *Masuk Sebagai (mulai)* dan *Masuk Sebagai (selesai)*, dan tindakan selama masuk sebagai tercatat atas nama pengguna target dengan penanda `[impersonate oleh {username admin}]` pada keterangannya.

**Aksi sensitif dibatasi peran di server**, bukan hanya disembunyikan di tampilan:

| Aksi | Peran yang diizinkan |
|---|---|
| Pengesahan BA Revisi Pekerjaan | ketua, kepsek, admin |
| Jurnal pembayaran, penerimaan dana, bukti setor, pembayaran upah, transaksi manual Buku Kas | bendahara, admin |
| Impor dokumen, Rapikan ke 2 Jenis, Samakan harga di Validasi Harga | operator, admin |
| Mengosongkan master/modul (Kosongkan Bahan, Kosongkan Buku Kas, dll.) | admin |

Admin selalu lolos semua gerbang. Bila tombol aksi tidak muncul padahal peran Anda seharusnya berhak, periksa pembagian peran di halaman ini.

Tampilan dapat disesuaikan per pengguna: **tema gelap** (tombol bulan di topbar) dan **ukuran huruf** (tombol A−/A+); keduanya diingat oleh peramban.

### Hak Akses Menu per Peran

Menu **Pengaturan → Akses Menu** (khusus admin) mengatur menu apa saja yang boleh dibuka tiap peran selain admin (admin selalu boleh semua). Bawaan aplikasi: semua peran boleh semua menu. Hilangkan centang pada menu yang tidak perlu diakses suatu peran, lalu simpan — menu itu hilang dari tampilan peran tersebut dan alamatnya pun ditolak bila diketik langsung. Tombol **Atur Ulang** mengembalikan akses semua peran ke bawaan. Gunakan ini, misalnya, agar bendahara tidak membuka menu perencanaan, atau pelaksana hanya melihat menu pembangunan dan belanja.

### Jejak Audit

Menu **Pengaturan → Jejak Audit** mencatat siapa melakukan apa dan kapan: pengguna, modul, jenis tindakan (tambah/ubah/hapus/pengesahan/dsb.), dan keterangan ringkasnya — misalnya pembuatan SPK, pengesahan BA Revisi, perubahan hak akses menu, dan pemulihan data. Halaman ini bahan penelusuran bila ada angka yang berubah tanpa diketahui siapa yang mengubahnya.

## 19. Menghapus Data dengan Aman

- Setiap tombol **Hapus** membuka **modal konfirmasi** gaya TailAdmin — data tidak terhapus sebelum Anda menekan **Ya, Hapus**. Klik **Batal**, tekan **Esc**, atau klik di luar modal untuk membatalkan.
- Penghapusan bersifat **lunak (soft delete)**: baris ditandai terhapus dan disembunyikan dari semua daftar, laporan, dan hitungan, tetapi masih tersimpan di database dan dapat dipulihkan oleh admin database bila terlanjur.
- Menghapus **gedung** ikut menyembunyikan BOQ dan realisasinya; menghapus **SPK** mengembalikan rinciannya menjadi belum bernomor.

### Pemeliharaan Database (khusus admin)

Menu **Pengaturan → Pemeliharaan Database** adalah ruang perawatan data aplikasi:

- **Informasi & ukuran tabel** — melihat isi database per tabel.
- **Backup SQL** — membuat cadangan seluruh database sebagai berkas `.sql`, mengunduhnya, atau menghapus cadangan lama. Buat backup **sebelum** pekerjaan besar (impor ulang, pengosongan master, pemulihan data).
- **Pulihkan** — memulihkan database dari berkas backup yang diunggah. Pemulihan menimpa keadaan sekarang; pastikan backup terakhir sudah dibuat sebelum memulihkan.
- **Optimasi tabel** — merapikan tabel database (setara OPTIMIZE TABLE) agar berkas database tidak menggelembung sesudah banyak penghapusan.
- **Sampah** — daftar baris yang terhapus lunak dari seluruh modul. Dari sini baris dapat **dipulihkan** (kembali tampil seperti semula) atau **dihapus permanen**. Inilah jalan resmi memulihkan data yang terlanjur dihapus — termasuk bahan/upah hasil Gabungkan Duplikat dan baris Belum Bernomor.

## 20. Pemecahan Masalah (FAQ)

**Impor unggah gagal / berkas ditolak karena ukuran.**
Berkas perencana besar (8–17 MB) sering melewati batas unggah PHP. Pakai **Cara 1 (folder `writable/impor`)** — tanpa batas ukuran.

**Sesudah impor, nilai BOQ gedung tidak sama persis dengan Grand Total di sheet.**
Wajar pada sebagian kecil gedung: ada sheet yang Grand Total-nya memang tidak sama dengan jumlah barisnya di dokumen perencana sendiri, dan ada kode analisa yang harga BOQ-nya berbeda dari harga analisanya. Aplikasi mengikuti jumlah baris pekerjaan; selisihnya terlihat di panel Riwayat & Verifikasi. Konfirmasikan ke perencana bila selisihnya besar.

**Harga satuan pekerjaan terhitung 0.**
Kode analisa pekerjaan tidak ditemukan di Analisa maupun Harsat (mis. kode varian khusus di BOQ). Isi harga lewat kolom Harga Satuan pada template, atau perbaiki kode analisanya di tab BOQ.

**Jenis upah di dokumen perencana berbeda-beda (Tukang Batu, Tukang Kayu, dan seterusnya).**
Aplikasi hanya memakai dua jenis upah kanonik: **Pekerja** dan **Tukang**; komponen Kepala Tukang dan Mandor sudah dihapus. Jalankan tombol **Rapikan ke 2 Jenis** di halaman **Material → Master Bahan & Upah** sekali sesudah impor data lama — semua varian nama diseragamkan dan ditautkan ke master Pekerja/Tukang, lalu tarifnya diatur di **Keuangan → Pembayaran Upah**.

**Transaksi ditolak karena pagu.**
Total belanja (invoice terbayar + pembayaran upah) akan melewati pagu anggaran sekolah. Periksa sisa pagu di Rencana Belanja/Pengaturan; naikkan pagu di Pengaturan bila memang ada perubahan anggaran resmi.

**Tampilan masih versi lama sesudah pembaruan aplikasi.**
Tekan **Ctrl+F5** di peramban untuk memuat ulang tanpa cache.

**Lupa kata sandi.**
Admin dapat mengatur ulang sandi pengguna mana pun dari menu **Pengaturan → Manajemen User**. Pengguna tersebut akan diminta mengganti sandi lagi saat masuk berikutnya.

## 21. Lampiran — Ringkasan Hasil QA

Pengujian browser menyeluruh terakhir: **22 November 2026**, terhadap halaman dan alur utama saat itu:

- **34/34 pemeriksaan halaman & tampilan lulus** — login (termasuk penolakan sandi salah), dashboard, kelola sekolah, pengaturan, impor, daftar & detail gedung (4 tab), rencana belanja, pembayaran upah, master bahan, SPK & rincian, belum bernomor, survei, negosiasi, BAP & BAST, invoice, jurnal, buku material, sisa bahan, laporan, LPJ sekolah & per gedung, pengguna, profil, dan halaman cetak (SPK, laporan, LPJ).
- **11/11 pemeriksaan fungsi lulus** — ekspor Excel (rekap SPK, buku material, sisa bahan), unduh template kosong, ekspor template terisi, cetak invoice, pembuatan BAP, simpan + hapus pembayaran upah melalui modal, modal konfirmasi hapus, tema gelap, dan **0 dialog bawaan peramban** di seluruh pengujian.
- Uji impor-balik template: template terisi SMP Negeri 3 Ranto Baek SATAP diimpor kembali dengan selisih nilai **Rp 0**; jalur harga Harsat saja berselisih +1,7% (sisa selisih berasal dari inkonsistensi dokumen perencana sendiri).
- Catatan data (bukan kerusakan aplikasi): panel Perlu Perhatian menandai data warisan yang menunggu keputusan sekolah — 159 baris rincian belum bernomor, ketidaksamaan nilai Invoice No. 1 dengan SPK 1, dan dua sisa bahan negatif.

**Belum diuji ulang secara menyeluruh** (fitur sesudah 22 November): Acuan AHSP Nasional, Validasi Harga Satuan, Simulasi Mingguan, SPK Gabungan dari Rencana Mingguan, panel BAP, BAST & Invoice di Detail SPK, dan Template Laporan. Langkah kerjanya sudah ditulis di panduan ini berdasarkan kode dan uji coba terbatas, tetapi belum melewati putaran QA browser penuh. Selain itu, uji otomatis (`composer test`) mencakup **12 tes unit** (9 tes fungsi dasar `BaseController` — terbilang, rupiah, pajak, ketentuan PBJ, faktor satuan — dan 3 tes konsistensi dokumentasi) serta **23 tes basis data** untuk mesin uang (harga berjalan, penomoran SPK, kunci invoice berjurnal, hitung kebutuhan Rencana Belanja) — bukan pengganti QA antarmuka.

**Perapian tampilan menu Perencanaan (12 Des 2026):** kotak peringatan kuning Analisa/Simulasi terbaca di tema gelap; nama analisa membungkus tidak terpotong; tombol Banding Acuan hanya pada baris berpadanan; Pembersihan berindikator langkah 1–3 dan tombol Lanjut aktif sesudah ada centang; isian volume/qty/persen memakai koma desimal; kolom Realisasi Rencana Belanja tampil hanya bila ada realisasi; Simulasi memperingatkan bobot gedung total bukan 100%; tabel Biaya Non-Gedung menggulir di dalam panel dengan kolom Aksi tetap terlihat; tombol Hapus rencana mingguan merah.

---

## Lampiran — Glosarium

- **BOQ** (Bill of Quantity): daftar pekerjaan gedung dengan volume dan harga satuan; dasar nilai gedung.
- **AHSP**: Analisa Harga Satuan Pekerjaan — komponen (bahan, upah, peralatan) × koefisien yang membentuk harga satuan.
- **SPK**: Surat Perintah Kerja — dokumen pembelian bahan/pekerjaan ke penyedia.
- **BAP**: Berita Acara Pemeriksaan hasil pekerjaan.
- **BAST**: Berita Acara Serah Terima (tertatu ke satu BAP).
- **LPJ**: Laporan Pertanggungjawaban (per gedung dan gabungan sekolah).
- **RAB**: Rencana Anggaran Biaya.
- **OH**: Orang-hari (satuan kebutuhan tenaga).
- **Pagu**: batas total belanja yang boleh dikeluarkan.
- **Soft delete**: penghapusan lunak (baris ditandai terhapus, dapat dipulihkan).

*Panduan ini diperbarui 26 November 2026 mengikuti kode aplikasi (hingga migrasi 000033). Data contoh yang disebut berasal dari SMP Negeri 3 Ranto Baek SATAP; tampilan sekolah Anda sama, isinya mengikuti data sekolah Anda.*
