<details class="panel panel-lipat" data-lipat-id="pemeliharaan-informasi-database" open>
  <summary>Informasi Database</summary>

  <p style="margin-top:0;color:var(--ta-teks-2)">Database aktif: <strong><?= esc($namaDb) ?></strong> · MariaDB <?= esc($versi) ?> · <?= count($tabel) ?> tabel · total ukuran <?= esc($totalUkuran) ?>. Halaman ini hanya untuk administrator.</p>
  <div class="bungkus-tabel">
  <?php
  $barisInfo = [];
  foreach ($tabel as $t) {
      $barisInfo[] = ['sel' => [
          (string) $t['nama'],
          ['teks' => rp((float) $t['baris']), 'angka' => true],
          ['teks' => number_format((float) $t['ukuran'] / 1024, 1, ',', '.') . ' KB', 'angka' => true],
      ]];
  }
  echo tabel_bantu([
      'cari' => 'Cari tabel…',
      'class' => 'satu-baris',
      'kolom' => [
          ['judul' => 'Tabel'],
          ['judul' => 'Perkiraan Baris', 'angka' => true],
          ['judul' => 'Ukuran', 'angka' => true],
      ],
      'baris' => $barisInfo,
  ]);
  ?>
  </div>
</details>

<details class="panel panel-lipat" data-lipat-id="pemeliharaan-backup-database">
  <summary>Backup Database<?= tombol_info('modal-info-backup-db', 'Informasi backup database') ?></summary>

  <form method="post" action="<?= base_url('pemeliharaan-db/backup') ?>">
    <?= csrf_field() ?>
    <button type="submit" title="Buat Backup Sekarang"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Buat Backup</button>
  </form>
  <?php if ($backups): ?>
  <div class="bungkus-tabel" style="margin-top:12px">
  <?php
  $barisBackup = [];
  foreach ($backups as $b) {
      $barisBackup[] = ['sel' => [
          ['html' => esc($b['nama']) . '<div class="kecil-teks">' . esc($b['jenis'] ?? '') . '</div>'],
          (string) $b['tanggal'],
          ['teks' => (string) $b['ukuran'], 'angka' => true],
          ['html' => '<a class="tombol kecil ekspor" href="' . base_url('pemeliharaan-db/unduh/' . $b['nama']) . '">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('unduh') . '</span> Unduh</a>'
              . '<form class="inline" method="post" action="' . base_url('pemeliharaan-db/hapus-backup') . '" data-konfirmasi="Hapus berkas backup ' . esc($b['nama'], 'attr') . '?">'
              . csrf_field()
              . '<input type="hidden" name="nama" value="' . esc($b['nama'], 'attr') . '">'
              . '<button class="tombol kecil bahaya-garis" type="submit">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('hapus') . '</span> Hapus</button></form>'],
      ]];
  }
  echo tabel_bantu([
      'cari' => 'Cari backup…',
      'class' => 'satu-baris',
      'kolom' => [
          ['judul' => 'Berkas'],
          ['judul' => 'Tanggal'],
          ['judul' => 'Ukuran', 'angka' => true],
          ['judul' => 'Aksi', 'lebar' => '190px'],
      ],
      'baris' => $barisBackup,
  ]);
  ?>
  </div>
  <?php else: ?>
  <p class="kecil-teks">Belum ada backup tersimpan.</p>
  <?php endif; ?>
</details>
<?= modal_info('modal-info-backup-db', 'Informasi Backup Database', '<p style="margin-top:0;text-align:left">Backup berisi seluruh struktur dan data database; bila ada berkas Template Laporan, backup menjadi satu paket .zip (database + template). Simpan berkasnya di tempat aman di luar komputer ini.</p>') ?>

<details class="panel panel-lipat" data-lipat-id="pemeliharaan-pulihkan-database">
  <summary>Pulihkan Database</summary>

  <p style="margin-top:0;color:var(--ta-teks-2)"><strong>Perhatian:</strong> pemulihan MENIMPA seluruh data saat ini dengan isi berkas backup. Sebelum memulihkan, aplikasi otomatis membuat backup keadaan saat ini (berawalan <em>pra-pulih-</em>) sehingga pemulihan masih bisa dibatalkan.</p>
  <form method="post" action="<?= base_url('pemeliharaan-db/pulih') ?>" enctype="multipart/form-data" data-konfirmasi="Pulihkan database dari berkas ini? SELURUH data saat ini akan ditimpa. Backup keadaan saat ini dibuat otomatis sebelum pemulihan.">
    <?= csrf_field() ?>
    <label>Unggah berkas .sql / paket .zip
      <input type="file" name="berkas" accept=".sql,.zip">
    </label>
    <label>atau pilih dari backup tersimpan
      <?= select_cari('dari_backup', array_merge([['value' => '', 'label' => '— tidak dipilih —']], array_map(static fn ($b) => ['value' => $b['nama'], 'label' => $b['nama'] . ' (' . $b['tanggal'] . ')'], $backups))) ?>
    </label>
    <button type="submit" class="tombol bahaya-garis" title="Pulihkan Database (menimpa data saat ini)"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('putar') ?></span> Pulihkan</button>
  </form>
</details>

<details class="panel panel-lipat" data-lipat-id="pemeliharaan-sampah-baris-terhapus">
  <summary>Sampah — Baris Terhapus<?= tombol_info('modal-info-sampah', 'Informasi sampah baris terhapus') ?></summary>

  <div class="bungkus-tabel">
  <?php
  $barisSampah = [];
  foreach ($sampah as $t) {
      $aksiSampah = '<span class="kecil-teks">—</span>';
      if ($t['terhapus'] > 0) {
          $aksiSampah = '<form class="inline" method="post" action="' . base_url('pemeliharaan-db/sampah-pulihkan') . '" data-konfirmasi="Pulihkan ' . $t['terhapus'] . ' baris terhapus pada tabel ' . esc($t['nama'], 'attr') . '? Baris akan tampil lagi di aplikasi.">'
              . csrf_field()
              . '<input type="hidden" name="tabel" value="' . esc($t['nama'], 'attr') . '">'
              . '<button class="tombol kecil abu" type="submit">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('putar') . '</span> Pulihkan Semua</button></form>'
              . '<form class="inline" method="post" action="' . base_url('pemeliharaan-db/sampah-hapus') . '" data-konfirmasi="Hapus PERMANEN ' . $t['terhapus'] . ' baris terhapus pada tabel ' . esc($t['nama'], 'attr') . '? Tindakan ini tidak bisa dibatalkan.">'
              . csrf_field()
              . '<input type="hidden" name="tabel" value="' . esc($t['nama'], 'attr') . '">'
              . '<button class="tombol kecil bahaya-garis" type="submit">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('hapus') . '</span> Hapus Permanen</button></form>';
      }
      $barisSampah[] = ['sel' => [
          (string) $t['nama'],
          ['teks' => rp($t['aktif']), 'angka' => true],
          ['teks' => rp($t['terhapus']), 'angka' => true],
          ['html' => $aksiSampah],
      ]];
  }
  echo tabel_bantu([
      'cari' => 'Cari tabel…',
      'class' => 'satu-baris',
      'kolom' => [
          ['judul' => 'Tabel'],
          ['judul' => 'Baris Aktif', 'angka' => true],
          ['judul' => 'Baris Terhapus', 'angka' => true],
          ['judul' => 'Aksi', 'lebar' => '300px'],
      ],
      'baris' => $barisSampah,
  ]);
  ?>
  </div>
</details>
<?= modal_info('modal-info-sampah', 'Informasi Sampah Baris Terhapus', '<p style="margin-top:0;text-align:left">Penghapusan di aplikasi ini bersifat lunak: baris disembunyikan, bukan dimusnahkan. Di sini baris terhapus bisa <strong>dipulihkan</strong> (tampil lagi) atau <strong>dihapus permanen</strong> (tidak bisa dikembalikan).</p>') ?>

<details class="panel panel-lipat" data-lipat-id="pemeliharaan-optimasi-tabel">
  <summary>Optimasi Tabel<?= tombol_info('modal-info-optimasi-tabel', 'Informasi optimasi tabel') ?></summary>

  <form method="post" action="<?= base_url('pemeliharaan-db/optimasi') ?>">
    <?= csrf_field() ?>
    <button type="submit" class="tombol abu" title="Optimasi Semua Tabel"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('gear') ?></span> Optimasi Tabel</button>
  </form>
</details>
<?= modal_info('modal-info-optimasi-tabel', 'Informasi Optimasi Tabel', '<p style="margin-top:0;text-align:left">Optimasi menyusun ulang penyimpanan tabel dan mengembalikan ruang kosong sisa penghapusan. Aman dijalankan kapan saja dan tidak mengubah data.</p>') ?>
