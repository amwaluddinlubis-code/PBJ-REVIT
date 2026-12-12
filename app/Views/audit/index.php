<?php /* Jejak Audit (baca-saja): tabel daftar memakai helper tabel_bantu().
   Kode modul/aksi mentah diterjemahkan ke label Indonesia ramah lewat
   peta di bawah; kode aslinya tetap tersedia pada atribut title sel
   agar penelusuran teknis tidak hilang. Kode tak dikenal ditampilkan
   apa adanya sesudah pemisah _/- diganti spasi. */ ?>
<h1>Jejak Audit<?= tombol_info('modal-info-jejak-audit', 'Informasi jejak audit') ?></h1>
<?= modal_info('modal-info-jejak-audit', 'Informasi Jejak Audit', '<p style="margin-top:0;text-align:left">Catatan aksi penting yang menyentuh uang dan persetujuan: siapa melakukan apa dan kapan. 500 catatan terakhir untuk sekolah aktif (termasuk catatan masuk akun). Catatan tidak dapat diubah dari aplikasi.</p>') ?>

<div class="panel">
  <?php if ($daftar === []): ?>
    <p class="kecil-teks">Belum ada catatan audit.</p>
  <?php else: ?>
  <div class="bungkus-tabel">
    <?php
    $labelModul = [
        'ahsp_acuan' => 'Acuan AHSP', 'akses_menu' => 'Akses Menu',
        'akun' => 'Akun Pengguna', 'analisa_komponen' => 'Komponen Analisa',
        'biaya_lain' => 'Biaya Non-Gedung', 'bukti_setor' => 'Bukti Setor Pajak',
        'buku_material' => 'Buku Material', 'foto' => 'Foto Progres',
        'gedung' => 'Gedung', 'impor' => 'Impor Data', 'invoice' => 'Invoice',
        'kas' => 'Buku Kas', 'kurva_minggu' => 'Kalender Kurva S',
        'kurva_rencana' => 'Rencana Kurva S', 'laporan_template' => 'Template Laporan',
        'master' => 'Master Bahan', 'negosiasi' => 'Negosiasi Harga',
        'pekerjaan' => 'Pekerjaan BOQ', 'pembayaran' => 'Jurnal Pembayaran',
        'pemeliharaan' => 'Pemeliharaan Data', 'penerimaan' => 'Penerimaan Dana',
        'rencana_mingguan' => 'Rencana Mingguan', 'revisi' => 'BA Revisi',
        'simulasi_realisasi' => 'Simulasi Realisasi', 'spk' => 'SPK',
        'survei' => 'Survei Harga', 'tutup_buku' => 'Tutup Buku',
        'upah_bayar' => 'Pembayaran Upah', 'upah_master' => 'Master Upah',
    ];
    $labelAksi = [
        'masuk' => 'Masuk Akun',
        'impersonate-mulai' => 'Masuk Sebagai (mulai)',
        'impersonate-selesai' => 'Masuk Sebagai (selesai)',
        'buat' => 'Dibuat', 'ubah' => 'Diubah', 'hapus' => 'Dihapus',
        'hapus-massal' => 'Dihapus Massal', 'kosongkan' => 'Modul Dikosongkan',
        'aktifkan' => 'Diaktifkan Kembali', 'batalkan' => 'Dibatalkan',
        'sahkan' => 'Disahkan', 'batal-sah' => 'Pengesahan Dibatalkan',
        'tutup' => 'Buku Ditutup', 'buka-kembali' => 'Buku Dibuka Kembali',
        'backup' => 'Cadangan Dibuat', 'pulih' => 'Data Dipulihkan',
        'unggah' => 'Diunggah', 'render' => 'Dirender', 'impor' => 'Diimpor',
        'simpan' => 'Disimpan', 'tuntaskan' => 'Dituntaskan',
        'atur-ulang' => 'Diatur Ulang', 'ubah-tarif' => 'Tarif Diubah',
        'buat_dari_biaya' => 'Dibuat dari Biaya Non-Gedung',
        'buat_dari_kurva_s' => 'Dibuat dari Kurva S',
        'buat_gabungan' => 'Dibuat Gabungan',
        'rapikan_upah_2_jenis' => 'Upah Dirapikan ke 2 Jenis',
        'samakan_harga_pekerjaan' => 'Harga Disamakan antar Pekerjaan',
        'samakan_harga_kalkulasi' => 'Harga Disamakan ke Kalkulasi',
        'samakan_harga_kalkulasi_semua' => 'Harga Disamakan ke Kalkulasi (Semua)',
        'siapkan_dari_nasional' => 'Disiapkan dari Templat Nasional',
        'simpan_dari_kurva_s' => 'Disimpan dari Kurva S',
        'simpan_realisasi' => 'Realisasi Simulasi Disimpan',
        'sinkron_harga_bahan' => 'Harga Bahan Disinkronkan',
        'target_dari_kurva_s' => 'Target dari Kurva S',
    ];
    $labelRamah = static function (array $peta, string $kode): string {
        return $peta[$kode] ?? ucwords(str_replace(['_', '-'], ' ', $kode));
    };
    $barisAudit = [];
    foreach ($daftar as $a) {
        $modul = $labelRamah($labelModul, (string) $a['entitas'])
            . ($a['entitas_id'] ? ' #' . (int) $a['entitas_id'] : '');
        $barisAudit[] = ['sel' => [
            tglWaktu($a['created_at']),
            (string) ($a['username'] ?? '-'),
            ['teks' => $modul, 'title' => (string) $a['entitas'], 'gaya' => 'white-space:normal'],
            ['teks' => $labelRamah($labelAksi, (string) $a['aksi']), 'title' => (string) $a['aksi'], 'gaya' => 'white-space:normal'],
            ['teks' => (string) ($a['keterangan'] ?? '-'), 'class' => 'nama-bungkus'],
            (string) ($a['ip'] ?? '-'),
        ]];
    }
    echo tabel_bantu([
        'class' => 'satu-baris',
        'cari' => '',
        'paginasi' => 25,
        'kolom' => [
            ['judul' => 'Waktu'],
            ['judul' => 'Pengguna'],
            ['judul' => 'Modul'],
            ['judul' => 'Aksi'],
            ['judul' => 'Keterangan'],
            ['judul' => 'IP'],
        ],
        'baris' => $barisAudit,
    ]);
    ?>
  </div>
  <?php endif; ?>
</div>
