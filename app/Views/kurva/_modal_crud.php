<?php /* Partial kurva/index: kedua modal form CRUD Kurva S (minggu kalender
   + baris rencana) yang menyatu ke tabel mingguan. Perilaku di
   public/assets/form-modal.js: bukaFormModal(id, data) untuk Tambah/Ubah;
   hapus lewat tombol Hapus di kaki modal (aksi_hapus berpenanda __ID__).
   Endpoint yang dipakai ulang: kurva-s/minggu-simpan, minggu-hapus,
   rencana-simpan, rencana-hapus. */ ?>
<?php if (! empty($crudKurva)): ?>
<?= form_modal([
    'id' => 'modal-kurva-minggu',
    'judul' => 'Tambah Minggu Kalender',
    'judul_ubah' => 'Ubah Minggu Kalender',
    'aksi' => base_url('kurva-s/minggu-simpan'),
    'aksi_hapus' => base_url('kurva-s/minggu-hapus/__ID__'),
    'konfirmasi_hapus' => 'Hapus minggu kalender ini?',
    'tersembunyi' => ['kembali'],
    'kolom' => [
        ['nama' => 'minggu_ke', 'label' => 'Minggu ke-', 'jenis' => 'angka', 'wajib' => true, 'placeholder' => '1', 'penuh' => true,
            'petunjuk' => 'Nomor urut minggu kalender proyek'],
        ['nama' => 'tanggal_mulai', 'label' => 'Tanggal Mulai', 'jenis' => 'tanggal', 'wajib' => true, 'penuh' => true],
        ['nama' => 'tanggal_selesai', 'label' => 'Tanggal Selesai', 'jenis' => 'tanggal', 'wajib' => true, 'penuh' => true],
    ],
    'catatan' => 'Nomor minggu yang pernah dihapus akan dihidupkan kembali bila dipakai lagi. Minggu yang sudah dipakai baris rencana tidak dapat dihapus atau diganti nomornya.',
    'tombol' => ['simpan_teks' => 'Simpan Minggu', 'simpan_teks_ubah' => 'Simpan Perubahan'],
]) ?>
<?= form_modal([
    'id' => 'modal-kurva-rencana',
    'judul' => 'Tambah Baris Rencana',
    'judul_ubah' => 'Ubah Baris Rencana',
    'aksi' => base_url('kurva-s/rencana-simpan'),
    'aksi_hapus' => base_url('kurva-s/rencana-hapus/__ID__'),
    'konfirmasi_hapus' => 'Hapus baris rencana ini?',
    'tersembunyi' => ['kembali'],
    'kolom' => [
        ['nama' => 'gedung_id', 'label' => 'Gedung', 'jenis' => 'pilihan', 'opsi' => $opsiGedungCrud ?? [],
            'petunjuk' => 'Kosong = hanya masuk kurva Total Sekolah'],
        ['nama' => 'grup', 'label' => 'Kelompok (Grup)', 'wajib' => true, 'placeholder' => 'cth. RUANG KELAS BARU',
            'saran' => $saranGrup ?? []],
        ['nama' => 'bab', 'label' => 'Bab', 'wajib' => true, 'placeholder' => 'cth. Pekerjaan Struktur',
            'saran' => $saranBab ?? []],
        ['nama' => 'jumlah', 'label' => 'Jumlah (Rp)', 'jenis' => 'uang', 'wajib' => true, 'placeholder' => '0',
            'petunjuk' => 'Nilai bab pada dokumen perencana'],
        ['nama' => 'bobot', 'label' => 'Bobot Bab (%)', 'jenis' => 'angka', 'wajib' => true, 'placeholder' => '0',
            'petunjuk' => 'Persen bab terhadap total proyek — sama pada semua baris bab ini'],
        ['nama' => 'minggu_ke', 'label' => 'Minggu ke-', 'jenis' => 'pilihan', 'wajib' => true, 'opsi' => $opsiMinggu ?? [],
            'petunjuk' => 'Minggu kalender jatah bobot ini'],
        ['nama' => 'bobot_minggu', 'label' => 'Bobot Minggu Ini (%)', 'jenis' => 'angka', 'wajib' => true, 'placeholder' => '0',
            'petunjuk' => 'Jatah persen bab pada minggu ini'],
    ],
    'catatan' => 'Satu bab hanya boleh punya satu baris per minggu per cakupan gedung. Bobot minggu tidak boleh melebihi bobot total bab. Minggu harus sudah ada pada kalender minggu (tombol Tambah Minggu di atas tabel mingguan).',
    'tombol' => ['simpan_teks' => 'Simpan Baris', 'simpan_teks_ubah' => 'Simpan Perubahan'],
]) ?>
<?php endif; ?>
