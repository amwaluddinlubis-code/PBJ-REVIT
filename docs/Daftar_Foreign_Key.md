# Daftar Foreign Key — Aplikasi Analisa Perencana (PBJ-REVIT)

Inventaris seluruh foreign key (FK) dari migrasi `000001`–`000040`,
dalam keadaan final sesudah semua migrasi `up` dijalankan
(disusun 13 Desember 2026 atas permintaan Wilda).

**Ringkasan: 21 foreign key pada 14 tabel.** Enam belas FK sudah
`ON UPDATE CASCADE`; lima FK masih `ON UPDATE SET NULL`. Seluruh
`ON DELETE` saat ini `CASCADE`. Sesudah migrasi
`2026-12-13-000041_ForeignKeyOnUpdateCascade` dijalankan, **semua
`ON UPDATE` menjadi `CASCADE`**, sedangkan `ON DELETE` tidak
berubah. Kolom "ON UPDATE kini" di bawah adalah keadaan sebelum
migrasi 000041.

Catatan nama constraint: FK yang dibuat lewat Forge `addForeignKey`
tidak diberi nama eksplisit, jadi namanya otomatis dari MySQL
(mis. `spk_ibfk_1`); hanya empat FK `sekolah_id` dari migrasi
000002 yang bernama eksplisit. Migrasi 000041 mencari nama
sebenarnya lewat `information_schema`, jadi tidak bergantung pada
nama otomatis itu. Urutan argumen Forge adalah
`addForeignKey(kolom, tabel_rujukan, kolom_rujukan, onUpdate, onDelete)`.

## Foreign key yang ada

| Tabel | Kolom | Merujuk | Constraint | ON UPDATE kini | ON DELETE kini | Keterangan |
|---|---|---|---|---|---|---|
| `bahan` | `sekolah_id` | `sekolah.id` | `bahan_sekolah_fk` | CASCADE | CASCADE | Master bahan milik sekolah |
| `penyedia` | `sekolah_id` | `sekolah.id` | `penyedia_sekolah_fk` | CASCADE | CASCADE | Penyedia/toko milik sekolah |
| `spk` | `sekolah_id` | `sekolah.id` | `spk_sekolah_fk` | CASCADE | CASCADE | SPK milik sekolah |
| `spk` | `penyedia_id` | `penyedia.id` | otomatis MySQL | SET NULL | CASCADE | SPK diterbitkan ke penyedia |
| `spk_detail` | `sekolah_id` | `sekolah.id` | `detail_sekolah_fk` | CASCADE | CASCADE | Rincian SPK milik sekolah (agar baris manual tetap terikat sekolahnya) |
| `spk_detail` | `spk_id` | `spk.id` | otomatis MySQL | SET NULL | CASCADE | Rincian milik SPK |
| `spk_detail` | `bahan_id` | `bahan.id` | otomatis MySQL | SET NULL | CASCADE | Rincian merujuk master bahan (kosong untuk baris manual) |
| `survei_harga` | `bahan_id` | `bahan.id` | otomatis MySQL | CASCADE | CASCADE | Harga survei per bahan per toko |
| `negosiasi` | `bahan_id` | `bahan.id` | otomatis MySQL | CASCADE | CASCADE | Negosiasi harga per bahan |
| `bap` | `spk_id` | `spk.id` | otomatis MySQL | CASCADE | CASCADE | Berita acara pemeriksaan untuk SPK |
| `bap_detail` | `bap_id` | `bap.id` | otomatis MySQL | CASCADE | CASCADE | Rincian pemeriksaan milik BAP |
| `bap_detail` | `detail_id` | `spk_detail.id` | otomatis MySQL | CASCADE | CASCADE | Rincian BAP merujuk rincian SPK yang diperiksa |
| `bast` | `spk_id` | `spk.id` | otomatis MySQL | CASCADE | CASCADE | Berita acara serah terima untuk SPK |
| `bast_detail` | `bast_id` | `bast.id` | otomatis MySQL | CASCADE | CASCADE | Rincian serah terima milik BAST |
| `bast_detail` | `detail_id` | `spk_detail.id` | otomatis MySQL | CASCADE | CASCADE | Rincian BAST merujuk rincian SPK yang diserahkan |
| `invoice` | `spk_id` | `spk.id` | otomatis MySQL | CASCADE | CASCADE | Invoice milik SPK |
| `invoice` | `bap_id` | `bap.id` | otomatis MySQL | SET NULL | CASCADE | Invoice tertaut BAP dasar penagihan |
| `invoice` | `bast_id` | `bast.id` | otomatis MySQL | SET NULL | CASCADE | Invoice tertaut BAST dasar penagihan |
| `pembayaran` | `invoice_id` | `invoice.id` | otomatis MySQL | CASCADE | CASCADE | Jurnal pembayaran untuk invoice |
| `buku_material` | `bahan_id` | `bahan.id` | otomatis MySQL | CASCADE | CASCADE | Catatan masuk/keluar material per bahan |
| `ahsp_acuan_komponen` | `acuan_id` | `ahsp_acuan.id` | otomatis MySQL | CASCADE | CASCADE | Komponen milik item acuan AHSP |

Sumber: migrasi 000001 (14 FK), 000002 (4 FK `sekolah_id`),
000022 (1 FK acuan), 000039 (2 FK `bast_detail`). Tidak ada FK
yang di-drop atau dibuat ulang oleh migrasi berikutnya, dan tidak
ada FK multi-kolom.

Perhatian: karena semua `ON DELETE` adalah `CASCADE`, menghapus
baris induk secara permanen (hard-delete) ikut menghapus baris
anaknya — mis. menghapus penyedia ikut menghapus SPK-nya.
Aplikasi sehari-hari memakai hapus lunak (`is_deleted`), jadi
jalur ini praktis hanya tersentuh saat data dibersihkan manual di
database. Migrasi 000041 sengaja tidak mengubah `ON DELETE`.

## Kolom relasi tanpa foreign key

Kolom `*_id` berikut jelas merujuk tabel lain (atau mengikat grup)
tetapi tidak punya constraint FK di migrasi mana pun — integritasnya
dijaga aplikasi. Daftar ini hanya dicatat; migrasi 000041 tidak
menambah FK untuk kolom-kolom ini. Total 57 kolom.

| Tabel | Kolom | Merujuk (perkiraan) | Keterangan |
|---|---|---|---|
| `spk` | `gedung_id` | `gedung.id` | Peruntukan gedung SPK (warisan; kini peruntukan rinci di `spk_detail_peruntukan`) |
| `spk_detail` | `gedung_id` | `gedung.id` | Peruntukan gedung rincian SPK |
| `spk_detail` | `biaya_lain_id` | `biaya_lain.id` | Rincian SPK yang berasal dari biaya non-gedung |
| `bast` | `bap_id` | `bap.id` | BAST tertaut BAP pemeriksaannya |
| `buku_material` | `gedung_id` | `gedung.id` | Gedung tujuan bahan keluar |
| `gedung` | `sekolah_id` | `sekolah.id` | Gedung milik sekolah |
| `pekerjaan` | `gedung_id` | `gedung.id` | Pekerjaan BOQ milik gedung |
| `pekerjaan` | `analisa_id` | `analisa.id` | Pekerjaan memakai analisa AHSP |
| `pekerjaan` | `dari_revisi_id` | `revisi_pekerjaan.id` | Pekerjaan lahir dari BA revisi |
| `analisa` | `sekolah_id` | `sekolah.id` | Analisa milik sekolah |
| `analisa_komponen` | `analisa_id` | `analisa.id` | Komponen milik analisa |
| `analisa_komponen` | `bahan_id` | `bahan.id` | Komponen bahan merujuk master bahan |
| `analisa_komponen` | `upah_id` | `upah_master.id` | Komponen upah merujuk master upah |
| `upah_master` | `sekolah_id` | `sekolah.id` | Master upah milik sekolah |
| `realisasi` | `pekerjaan_id` | `pekerjaan.id` | Realisasi volume per pekerjaan |
| `upah_bayar` | `sekolah_id` | `sekolah.id` | Pembayaran upah milik sekolah |
| `upah_bayar` | `gedung_id` | `gedung.id` | Upah untuk gedung |
| `upah_bayar` | `pekerjaan_id` | `pekerjaan.id` | Upah untuk pekerjaan |
| `upah_bayar` | `grup_id` | — (pengikat grup) | Mengikat baris Pekerja+Tukang satu transaksi; bukan rujukan tabel |
| `impor_log` | `sekolah_id` | `sekolah.id` | Riwayat impor milik sekolah |
| `biaya_lain` | `sekolah_id` | `sekolah.id` | Biaya non-gedung milik sekolah |
| `kas_transaksi` | `sekolah_id` | `sekolah.id` | Transaksi kas milik sekolah |
| `bukti_setor` | `sekolah_id` | `sekolah.id` | Bukti setor pajak milik sekolah |
| `foto_progres` | `sekolah_id` | `sekolah.id` | Foto progres milik sekolah |
| `foto_progres` | `gedung_id` | `gedung.id` | Foto progres per gedung |
| `dokumen_spk` | `sekolah_id` | `sekolah.id` | Dokumen milik sekolah |
| `dokumen_spk` | `spk_id` | `spk.id` | Dokumen lampiran SPK |
| `revisi_pekerjaan` | `sekolah_id` | `sekolah.id` | BA revisi milik sekolah |
| `revisi_pekerjaan` | `gedung_id` | `gedung.id` | Revisi untuk gedung |
| `revisi_pekerjaan` | `pekerjaan_id` | `pekerjaan.id` | Pekerjaan yang direvisi |
| `revisi_pekerjaan` | `pekerjaan_baru_id` | `pekerjaan.id` | Pekerjaan hasil revisi |
| `bahan_konversi` | `sekolah_id` | `sekolah.id` | Konversi satuan milik sekolah |
| `bahan_konversi` | `bahan_id` | `bahan.id` | Konversi untuk bahan |
| `audit_events` | `sekolah_id` | `sekolah.id` | Jejak audit milik sekolah |
| `audit_events` | `user_id` | `users.id` | Pengguna pelaku aksi |
| `audit_events` | `entitas_id` | — (polimorfik) | Id entitas yang diaudit; jenisnya di kolom `entitas` |
| `rencana_mingguan` | `sekolah_id` | `sekolah.id` | Rencana mingguan milik sekolah |
| `rencana_mingguan` | `gedung_id` | `gedung.id` | Rencana untuk gedung |
| `rencana_mingguan_detail` | `rencana_id` | `rencana_mingguan.id` | Target milik rencana mingguan |
| `rencana_mingguan_detail` | `pekerjaan_id` | `pekerjaan.id` | Target per pekerjaan |
| `kurva_minggu` | `sekolah_id` | `sekolah.id` | Kalender minggu Kurva S milik sekolah |
| `kurva_rencana` | `sekolah_id` | `sekolah.id` | Bobot rencana Kurva S milik sekolah |
| `kurva_rencana` | `gedung_id` | `gedung.id` | Bobot per gedung (kosong = total sekolah) |
| `ahsp_acuan` | `sekolah_id` | `sekolah.id` | Set acuan per sekolah (kosong = templat nasional) |
| `spk_tenaga` | `sekolah_id` | `sekolah.id` | Kebutuhan tenaga milik sekolah |
| `spk_tenaga` | `spk_id` | `spk.id` | Kebutuhan tenaga untuk SPK |
| `simulasi_realisasi` | `sekolah_id` | `sekolah.id` | Simulasi milik sekolah |
| `simulasi_realisasi` | `gedung_id` | `gedung.id` | Simulasi per gedung |
| `laporan_template` | `sekolah_id` | `sekolah.id` | Templat laporan milik sekolah |
| `tutup_buku` | `sekolah_id` | `sekolah.id` | Tutup buku bulanan milik sekolah |
| `tutup_buku_baris` | `sekolah_id` | `sekolah.id` | Baris tutup buku milik sekolah |
| `tutup_buku_baris` | `tutup_buku_id` | `tutup_buku.id` | Baris milik tutup buku |
| `tutup_buku_baris` | `ref_id` | — (polimorfik) | Rujukan baris sumber; jenisnya di kolom pendamping |
| `spk_detail_peruntukan` | `sekolah_id` | `sekolah.id` | Peruntukan milik sekolah |
| `spk_detail_peruntukan` | `detail_id` | `spk_detail.id` | Peruntukan milik rincian SPK |
| `spk_detail_peruntukan` | `gedung_id` | `gedung.id` | Peruntukan untuk gedung |
| `spk_detail_peruntukan` | `pekerjaan_id` | `pekerjaan.id` | Peruntukan untuk pekerjaan |
