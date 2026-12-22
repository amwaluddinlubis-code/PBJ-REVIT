# Audit Keamanan Route — Aplikasi Analisa Perencana

- Tanggal audit: 22 Desember 2026
- Cakupan: 282 route terdaftar (102 GET, 180 POST) di
  `app/Config/Routes.php`, filter global, `AksesMenuFilter`,
  `penjagaPeran()` per controller, dan isolasi sekolah `sid()`.
- Metode: inventaris kode + uji nyata server lokal (tanpa login,
  peran pelaksana dengan menu ditolak, POST tanpa CSRF).

## Lapisan perlindungan

| Lapisan | Cakupan |
|---|---|
| Filter `auth` (sesi) | Semua route kecuali `login` (GET/POST) dan `logout` (GET). Tanpa sesi: redirect ke login, termasuk cetak/ekspor/unduh. |
| CSRF global | Semua POST; tanpa token ditolak 403. |
| `AksesMenuFilter` global | Peran selain admin ditolak pada menu katalog yang dicabut admin di Pengaturan → Akses Menu, termasuk segmen lama hasil penggabungan tab (dipetakan ke kunci induk). Bawaan: semua peran boleh semua menu katalog. |
| `penjagaPeran()` | Aksi sensitif: uang (bendahara), pengesahan revisi (ketua/kepsek), impor & sinkron harga (operator), kosongkan modul & akses menu (admin). Admin selalu lolos. |
| Khusus admin | Manajemen User, Pemeliharaan Database (termasuk unduh backup), Jejak Audit, impersonate. |
| Isolasi sekolah | Data dibaca/diubah dengan `sekolah_id = sid()`; detail SPK/gedung sekolah lain ditolak "tidak ditemukan di sekolah aktif". |
| Auto-route | Mati (`Routing::$autoRoute = false`): tidak ada endpoint controller di luar route terdaftar. |

## Temuan yang diperbaiki pada audit ini

1. **Segmen lama melewati penolakan menu** — endpoint POST
   `belum-bernomor/*`, `negosiasi/*`, `validasi-harga/*`, `acuan/*`,
   `sisa-bahan`, dan `spj-bulanan` tidak ada di katalog menu sehingga
   `AksesMenuFilter` meloloskannya walau menu induknya dicabut untuk
   peran itu. Sekarang dipetakan ke kunci induk
   (spk/material/bahan/survei/analisa/buku-kas); hak lama yang pernah
   diberikan tetap dihormati lewat peta akses efektif.
2. **`bahan/upah-kosongkan` tanpa penjaga** — kini khusus admin,
   sama seperti kosongkan modul lain.
3. **`pengaturan/penyedia-kosongkan` tanpa penjaga** — kini khusus
   admin.
4. **Aksi impor sebagian tanpa penjaga operator** — `impor/proses`,
   `impor/folder`, `impor/ulang`, `impor/tautkan`,
   `impor/tautkan-massal`, dan `impor/batal` kini operator/admin,
   sama seperti `impor/eksekusi`.

## Catatan yang menunggu keputusan

- Menu katalog secara bawaan terbuka untuk semua peran; pembatasan
  per peran adalah pengaturan admin (Akses Menu), bukan bawaan.
  Aksi operasional biasa (CRUD SPK, bahan, gedung, dokumen, material,
  template laporan, kelola sekolah, pembersihan hasil impor) mengikuti
  menu itu tanpa penjaga peran tambahan. Bila ada yang harus dibatasi
  peran tertentu secara bawaan (mis. hapus sekolah, eksekusi
  pembersihan), tetapkan di sini lalu tambahkan `penjagaPeran`.
- `logout` dan `sekolah/pilih/<id>` masih GET (mengubah sesi tanpa
  CSRF); risikonya terbatas pada keluar/pindah sekolah aktif, tetapi
  dapat diubah menjadi POST bila diinginkan.
