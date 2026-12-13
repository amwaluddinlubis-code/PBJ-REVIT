# Daftar Foreign Key — Aplikasi Analisa Perencana (PBJ-REVIT)

Inventaris seluruh foreign key (FK) dari migrasi `000001`–`000042`,
dalam keadaan final sesudah semua migrasi `up` dijalankan
(disusun 13 Desember 2026 atas permintaan Wilda).

**Ringkasan: 75 foreign key pada 41 tabel, seluruhnya
`ON UPDATE CASCADE`.** Dua puluh satu FK lama (migrasi
000001–000040) diseragamkan `ON UPDATE`-nya oleh migrasi 000041;
54 FK baru ditambah migrasi 000042 untuk semua kolom relasi yang
sebelumnya tanpa FK. `ON DELETE`: 21 FK lama seluruhnya
`CASCADE`; dari 54 FK baru, 34 `CASCADE` (kolom NOT NULL
kepemilikan/anak-induk dan `sekolah_id`) dan 20 `SET NULL`
(kolom nullable rujukan opsional — baris anak bertahan tanpa
rujukan). Tiga kolom `*_id` sengaja tetap tanpa FK karena bukan
rujukan tabel (lihat bagian terakhir).

Catatan nama constraint: FK lama dari Forge `addForeignKey` tidak
diberi nama eksplisit, jadi namanya otomatis dari MySQL (mis.
`spk_ibfk_1`); hanya empat FK `sekolah_id` dari migrasi 000002
yang bernama eksplisit. FK baru migrasi 000042 bernama eksplisit
`{tabel}_{kolom}_fk`. Migrasi yang mengubah FK mencari nama
sebenarnya lewat `information_schema`, jadi tidak bergantung
pada nama otomatis itu.

## Foreign key lama (migrasi 000001–000040)

Kolom "ON UPDATE" adalah keadaan sesudah migrasi 000041; sebelum
itu lima FK bertanda `*` masih `ON UPDATE SET NULL`.

| Tabel | Kolom | Merujuk | Constraint | ON UPDATE | ON DELETE | Keterangan |
|---|---|---|---|---|---|---|
| `bahan` | `sekolah_id` | `sekolah.id` | `bahan_sekolah_fk` | CASCADE | CASCADE | Master bahan milik sekolah |
| `penyedia` | `sekolah_id` | `sekolah.id` | `penyedia_sekolah_fk` | CASCADE | CASCADE | Penyedia/toko milik sekolah |
| `spk` | `sekolah_id` | `sekolah.id` | `spk_sekolah_fk` | CASCADE | CASCADE | SPK milik sekolah |
| `spk` | `penyedia_id` | `penyedia.id` | otomatis MySQL | CASCADE * | CASCADE | SPK diterbitkan ke penyedia |
| `spk_detail` | `sekolah_id` | `sekolah.id` | `detail_sekolah_fk` | CASCADE | CASCADE | Rincian SPK milik sekolah (agar baris manual tetap terikat sekolahnya) |
| `spk_detail` | `spk_id` | `spk.id` | otomatis MySQL | CASCADE * | CASCADE | Rincian milik SPK |
| `spk_detail` | `bahan_id` | `bahan.id` | otomatis MySQL | CASCADE * | CASCADE | Rincian merujuk master bahan (kosong untuk baris manual) |
| `survei_harga` | `bahan_id` | `bahan.id` | otomatis MySQL | CASCADE | CASCADE | Harga survei per bahan per toko |
| `negosiasi` | `bahan_id` | `bahan.id` | otomatis MySQL | CASCADE | CASCADE | Negosiasi harga per bahan |
| `bap` | `spk_id` | `spk.id` | otomatis MySQL | CASCADE | CASCADE | Berita acara pemeriksaan untuk SPK |
| `bap_detail` | `bap_id` | `bap.id` | otomatis MySQL | CASCADE | CASCADE | Rincian pemeriksaan milik BAP |
| `bap_detail` | `detail_id` | `spk_detail.id` | otomatis MySQL | CASCADE | CASCADE | Rincian BAP merujuk rincian SPK yang diperiksa |
| `bast` | `spk_id` | `spk.id` | otomatis MySQL | CASCADE | CASCADE | Berita acara serah terima untuk SPK |
| `bast_detail` | `bast_id` | `bast.id` | otomatis MySQL | CASCADE | CASCADE | Rincian serah terima milik BAST |
| `bast_detail` | `detail_id` | `spk_detail.id` | otomatis MySQL | CASCADE | CASCADE | Rincian BAST merujuk rincian SPK yang diserahkan |
| `invoice` | `spk_id` | `spk.id` | otomatis MySQL | CASCADE | CASCADE | Invoice milik SPK |
| `invoice` | `bap_id` | `bap.id` | otomatis MySQL | CASCADE * | CASCADE | Invoice tertaut BAP dasar penagihan |
| `invoice` | `bast_id` | `bast.id` | otomatis MySQL | CASCADE * | CASCADE | Invoice tertaut BAST dasar penagihan |
| `pembayaran` | `invoice_id` | `invoice.id` | otomatis MySQL | CASCADE | CASCADE | Jurnal pembayaran untuk invoice |
| `buku_material` | `bahan_id` | `bahan.id` | otomatis MySQL | CASCADE | CASCADE | Catatan masuk/keluar material per bahan |
| `ahsp_acuan_komponen` | `acuan_id` | `ahsp_acuan.id` | otomatis MySQL | CASCADE | CASCADE | Komponen milik item acuan AHSP |

Sumber: migrasi 000001 (14 FK), 000002 (4 FK `sekolah_id`),
000022 (1 FK acuan), 000039 (2 FK `bast_detail`). Tidak ada FK
yang di-drop atau dibuat ulang oleh migrasi berikutnya, dan tidak
ada FK multi-kolom.

## Foreign key baru (migrasi 000042)

Ditambah 13 Desember 2026 atas permintaan Wilda untuk semua kolom
relasi yang sebelumnya hanya dijaga aplikasi. Semua kolom anak
dan `id` rujukannya bertipe `INT UNSIGNED` yang identik, jadi
tidak ada perubahan tipe kolom. Kebijakan `ON DELETE`: nullable
= `SET NULL` (rujukan opsional, mis. `kurva_rencana.gedung_id`
kosong = total sekolah, `ahsp_acuan.sekolah_id` kosong = templat
nasional, `analisa_komponen.bahan_id`/`upah_id` dilepas aplikasi
saat master dihapus, `audit_events` agar jejak audit tidak ikut
terhapus); NOT NULL = `CASCADE` (kepemilikan/anak-induk dan
`sekolah_id`, selaras FK lama). Tidak ada `RESTRICT` agar jalur
hard-delete yang ada (impor JSON mengganti data sekolah, gabung
duplikat bahan, kosongkan sampah satu tabel di Pemeliharaan)
tetap berjalan.

**Pembersihan yatim oleh migrasi 000042 — perhatian:** menambah
FK gagal bila ada rujukan tak valid, jadi sebelum `ADD
CONSTRAINT` migrasi membersihkan baris yatim per kolom: kolom
nullable rujukan tak validnya (termasuk nilai 0) diubah menjadi
NULL; kolom NOT NULL baris yatimnya **dihapus permanen** (anak
tanpa induk). Cadangkan database sebelum `php spark migrate`.
Aplikasi sendiri selalu menulis NULL (bukan 0) untuk rujukan
kosong, jadi yatim hanya mungkin dari data lama/manual.

| Tabel | Kolom | Merujuk | Constraint | ON UPDATE | ON DELETE | Keterangan |
|---|---|---|---|---|---|---|
| `spk` | `gedung_id` | `gedung.id` | `spk_gedung_id_fk` | CASCADE | SET NULL | Peruntukan gedung SPK (warisan; kini peruntukan rinci di `spk_detail_peruntukan`) |
| `spk_detail` | `gedung_id` | `gedung.id` | `spk_detail_gedung_id_fk` | CASCADE | SET NULL | Peruntukan gedung rincian SPK |
| `spk_detail` | `biaya_lain_id` | `biaya_lain.id` | `spk_detail_biaya_lain_id_fk` | CASCADE | SET NULL | Rincian SPK yang berasal dari biaya non-gedung |
| `bast` | `bap_id` | `bap.id` | `bast_bap_id_fk` | CASCADE | SET NULL | BAST tertaut BAP pemeriksaannya |
| `buku_material` | `gedung_id` | `gedung.id` | `buku_material_gedung_id_fk` | CASCADE | SET NULL | Gedung tujuan bahan keluar |
| `gedung` | `sekolah_id` | `sekolah.id` | `gedung_sekolah_id_fk` | CASCADE | CASCADE | Gedung milik sekolah |
| `pekerjaan` | `gedung_id` | `gedung.id` | `pekerjaan_gedung_id_fk` | CASCADE | CASCADE | Pekerjaan BOQ milik gedung |
| `pekerjaan` | `analisa_id` | `analisa.id` | `pekerjaan_analisa_id_fk` | CASCADE | SET NULL | Pekerjaan memakai analisa AHSP |
| `pekerjaan` | `dari_revisi_id` | `revisi_pekerjaan.id` | `pekerjaan_dari_revisi_id_fk` | CASCADE | SET NULL | Pekerjaan lahir dari BA revisi |
| `analisa` | `sekolah_id` | `sekolah.id` | `analisa_sekolah_id_fk` | CASCADE | CASCADE | Analisa milik sekolah |
| `analisa_komponen` | `analisa_id` | `analisa.id` | `analisa_komponen_analisa_id_fk` | CASCADE | CASCADE | Komponen milik analisa |
| `analisa_komponen` | `bahan_id` | `bahan.id` | `analisa_komponen_bahan_id_fk` | CASCADE | SET NULL | Komponen bahan merujuk master bahan |
| `analisa_komponen` | `upah_id` | `upah_master.id` | `analisa_komponen_upah_id_fk` | CASCADE | SET NULL | Komponen upah merujuk master upah |
| `upah_master` | `sekolah_id` | `sekolah.id` | `upah_master_sekolah_id_fk` | CASCADE | CASCADE | Master upah milik sekolah |
| `realisasi` | `pekerjaan_id` | `pekerjaan.id` | `realisasi_pekerjaan_id_fk` | CASCADE | CASCADE | Realisasi volume per pekerjaan |
| `upah_bayar` | `sekolah_id` | `sekolah.id` | `upah_bayar_sekolah_id_fk` | CASCADE | CASCADE | Pembayaran upah milik sekolah |
| `upah_bayar` | `gedung_id` | `gedung.id` | `upah_bayar_gedung_id_fk` | CASCADE | SET NULL | Upah untuk gedung |
| `upah_bayar` | `pekerjaan_id` | `pekerjaan.id` | `upah_bayar_pekerjaan_id_fk` | CASCADE | SET NULL | Upah untuk pekerjaan |
| `impor_log` | `sekolah_id` | `sekolah.id` | `impor_log_sekolah_id_fk` | CASCADE | CASCADE | Riwayat impor milik sekolah |
| `biaya_lain` | `sekolah_id` | `sekolah.id` | `biaya_lain_sekolah_id_fk` | CASCADE | CASCADE | Biaya non-gedung milik sekolah |
| `kas_transaksi` | `sekolah_id` | `sekolah.id` | `kas_transaksi_sekolah_id_fk` | CASCADE | CASCADE | Transaksi kas milik sekolah |
| `bukti_setor` | `sekolah_id` | `sekolah.id` | `bukti_setor_sekolah_id_fk` | CASCADE | CASCADE | Bukti setor pajak milik sekolah |
| `foto_progres` | `sekolah_id` | `sekolah.id` | `foto_progres_sekolah_id_fk` | CASCADE | CASCADE | Foto progres milik sekolah |
| `foto_progres` | `gedung_id` | `gedung.id` | `foto_progres_gedung_id_fk` | CASCADE | SET NULL | Foto progres per gedung |
| `dokumen_spk` | `sekolah_id` | `sekolah.id` | `dokumen_spk_sekolah_id_fk` | CASCADE | CASCADE | Dokumen milik sekolah |
| `dokumen_spk` | `spk_id` | `spk.id` | `dokumen_spk_spk_id_fk` | CASCADE | CASCADE | Dokumen lampiran SPK |
| `revisi_pekerjaan` | `sekolah_id` | `sekolah.id` | `revisi_pekerjaan_sekolah_id_fk` | CASCADE | CASCADE | BA revisi milik sekolah |
| `revisi_pekerjaan` | `gedung_id` | `gedung.id` | `revisi_pekerjaan_gedung_id_fk` | CASCADE | CASCADE | Revisi untuk gedung |
| `revisi_pekerjaan` | `pekerjaan_id` | `pekerjaan.id` | `revisi_pekerjaan_pekerjaan_id_fk` | CASCADE | SET NULL | Pekerjaan yang direvisi |
| `revisi_pekerjaan` | `pekerjaan_baru_id` | `pekerjaan.id` | `revisi_pekerjaan_pekerjaan_baru_id_fk` | CASCADE | SET NULL | Pekerjaan hasil revisi |
| `bahan_konversi` | `sekolah_id` | `sekolah.id` | `bahan_konversi_sekolah_id_fk` | CASCADE | CASCADE | Konversi satuan milik sekolah |
| `bahan_konversi` | `bahan_id` | `bahan.id` | `bahan_konversi_bahan_id_fk` | CASCADE | CASCADE | Konversi untuk bahan |
| `audit_events` | `sekolah_id` | `sekolah.id` | `audit_events_sekolah_id_fk` | CASCADE | SET NULL | Jejak audit milik sekolah |
| `audit_events` | `user_id` | `users.id` | `audit_events_user_id_fk` | CASCADE | SET NULL | Pengguna pelaku aksi |
| `rencana_mingguan` | `sekolah_id` | `sekolah.id` | `rencana_mingguan_sekolah_id_fk` | CASCADE | CASCADE | Rencana mingguan milik sekolah |
| `rencana_mingguan` | `gedung_id` | `gedung.id` | `rencana_mingguan_gedung_id_fk` | CASCADE | CASCADE | Rencana untuk gedung |
| `rencana_mingguan_detail` | `rencana_id` | `rencana_mingguan.id` | `rencana_mingguan_detail_rencana_id_fk` | CASCADE | CASCADE | Target milik rencana mingguan |
| `rencana_mingguan_detail` | `pekerjaan_id` | `pekerjaan.id` | `rencana_mingguan_detail_pekerjaan_id_fk` | CASCADE | CASCADE | Target per pekerjaan |
| `kurva_minggu` | `sekolah_id` | `sekolah.id` | `kurva_minggu_sekolah_id_fk` | CASCADE | CASCADE | Kalender minggu Kurva S milik sekolah |
| `kurva_rencana` | `sekolah_id` | `sekolah.id` | `kurva_rencana_sekolah_id_fk` | CASCADE | CASCADE | Bobot rencana Kurva S milik sekolah |
| `kurva_rencana` | `gedung_id` | `gedung.id` | `kurva_rencana_gedung_id_fk` | CASCADE | SET NULL | Bobot per gedung (kosong = total sekolah) |
| `ahsp_acuan` | `sekolah_id` | `sekolah.id` | `ahsp_acuan_sekolah_id_fk` | CASCADE | SET NULL | Set acuan per sekolah (kosong = templat nasional) |
| `spk_tenaga` | `sekolah_id` | `sekolah.id` | `spk_tenaga_sekolah_id_fk` | CASCADE | CASCADE | Kebutuhan tenaga milik sekolah |
| `spk_tenaga` | `spk_id` | `spk.id` | `spk_tenaga_spk_id_fk` | CASCADE | CASCADE | Kebutuhan tenaga untuk SPK |
| `simulasi_realisasi` | `sekolah_id` | `sekolah.id` | `simulasi_realisasi_sekolah_id_fk` | CASCADE | CASCADE | Simulasi milik sekolah |
| `simulasi_realisasi` | `gedung_id` | `gedung.id` | `simulasi_realisasi_gedung_id_fk` | CASCADE | CASCADE | Simulasi per gedung |
| `laporan_template` | `sekolah_id` | `sekolah.id` | `laporan_template_sekolah_id_fk` | CASCADE | CASCADE | Templat laporan milik sekolah |
| `tutup_buku` | `sekolah_id` | `sekolah.id` | `tutup_buku_sekolah_id_fk` | CASCADE | CASCADE | Tutup buku bulanan milik sekolah |
| `tutup_buku_baris` | `sekolah_id` | `sekolah.id` | `tutup_buku_baris_sekolah_id_fk` | CASCADE | CASCADE | Baris tutup buku milik sekolah |
| `tutup_buku_baris` | `tutup_buku_id` | `tutup_buku.id` | `tutup_buku_baris_tutup_buku_id_fk` | CASCADE | CASCADE | Baris milik tutup buku |
| `spk_detail_peruntukan` | `sekolah_id` | `sekolah.id` | `spk_detail_peruntukan_sekolah_id_fk` | CASCADE | CASCADE | Peruntukan milik sekolah |
| `spk_detail_peruntukan` | `detail_id` | `spk_detail.id` | `spk_detail_peruntukan_detail_id_fk` | CASCADE | CASCADE | Peruntukan milik rincian SPK |
| `spk_detail_peruntukan` | `gedung_id` | `gedung.id` | `spk_detail_peruntukan_gedung_id_fk` | CASCADE | SET NULL | Peruntukan untuk gedung |
| `spk_detail_peruntukan` | `pekerjaan_id` | `pekerjaan.id` | `spk_detail_peruntukan_pekerjaan_id_fk` | CASCADE | SET NULL | Peruntukan untuk pekerjaan |

Perhatian `ON DELETE CASCADE`: menghapus baris induk secara
permanen (hard-delete) ikut menghapus baris anaknya — mis.
menghapus penyedia ikut menghapus SPK-nya, mengosongkan sampah
tabel `sekolah` ikut menghapus data sekolah itu. Aplikasi
sehari-hari memakai hapus lunak (`is_deleted`), jadi jalur ini
praktis hanya tersentuh pembersihan manual/sampah dan impor
pengganti. Kolom `SET NULL` sebaliknya mempertahankan baris anak
dengan rujukan dikosongkan.

## Kolom relasi tanpa foreign key

Tiga kolom `*_id` berikut sengaja tidak diberi FK karena bukan
rujukan ke satu tabel — integritasnya dijaga aplikasi.

| Tabel | Kolom | Merujuk | Keterangan |
|---|---|---|---|
| `upah_bayar` | `grup_id` | — (pengikat grup) | Mengikat baris Pekerja+Tukang satu transaksi; bukan rujukan tabel |
| `audit_events` | `entitas_id` | — (polimorfik) | Id entitas yang diaudit; jenisnya di kolom `entitas` |
| `tutup_buku_baris` | `ref_id` | — (polimorfik) | Rujukan baris sumber; jenisnya di kolom pendamping |
