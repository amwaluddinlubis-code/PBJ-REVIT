<?php /* Partial kurva/index: panel CRUD kalender minggu proyek (kurva_minggu).
   Tabel dirender helper tabel_bantu(); tambah/ubah/hapus lewat modal
   helper form_modal() — perilaku di public/assets/form-modal.js.
   Tombol Tambah mewarisi saran minggu berikutnya dari controller. */ ?>
<?php if (isset($kalenderCrud)): ?>
<details class="panel panel-lipat" data-lipat-id="kurva-kalender" open>
  <summary>Kalender Minggu Proyek <span class="kecil-teks">(<?= count($kalenderCrud) ?> minggu)</span></summary>
  <p style="margin-top:0;color:var(--ta-teks-2)">Kalender minggu adalah sumbu waktu Kurva S resmi: setiap minggu kalender menjadi satu titik garis rencana pada kurva di atas. Tambah/ubah/hapus di sini langsung mengubah kurva sesudah halaman dimuat ulang. Minggu yang sudah dipakai baris rencana tidak dapat dihapus atau diganti nomornya.</p>
  <div style="margin:0 0 10px">
    <button type="button" class="tombol-buka-form" onclick="bukaFormModal('modal-kurva-minggu', <?= htmlspecialchars(json_encode(['minggu_ke' => $mingguBerikut, 'tanggal_mulai' => $mulaiBerikut, 'tanggal_selesai' => $selesaiBerikut, 'kembali' => $kembaliCrud], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)">+ Tambah Minggu</button>
  </div>
  <?php
  $barisMinggu = [];
  foreach ($kalenderCrud as $km) {
      $dataUbah = htmlspecialchars(json_encode([
          'id' => (int) $km['id'], 'minggu_ke' => (int) $km['minggu_ke'],
          'tanggal_mulai' => $km['tanggal_mulai'], 'tanggal_selesai' => $km['tanggal_selesai'],
          'kembali' => $kembaliCrud,
      ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
      $barisMinggu[] = ['sel' => [
          ['teks' => 'Minggu ke-' . (int) $km['minggu_ke']],
          ['teks' => tgl($km['tanggal_mulai'])],
          ['teks' => tgl($km['tanggal_selesai'])],
          ['html' => '<div class="aksi-baris"><button type="button" class="tombol kecil ubah-baris" onclick="bukaFormModal(\'modal-kurva-minggu\', ' . $dataUbah . ')">Ubah</button></div>'],
      ]];
  }
  if ($barisMinggu === []) {
      $barisMinggu[] = ['sel' => [['teks' => 'Kalender minggu masih kosong — tambahkan minggu pertama atau impor rencana resmi.', 'colspan' => 4]]];
  }
  echo tabel_bantu([
      'kolom' => [
          ['judul' => 'Minggu'],
          ['judul' => 'Tanggal Mulai'],
          ['judul' => 'Tanggal Selesai'],
          ['judul' => 'Aksi', 'lebar' => '120px'],
      ],
      'baris' => $barisMinggu,
      'cari' => 'Cari minggu…',
      'paginasi' => 25,
      'class' => 'tabel-data',
  ]);
  ?>
  <?= form_modal([
      'id' => 'modal-kurva-minggu',
      'judul' => 'Tambah Minggu Kalender',
      'judul_ubah' => 'Ubah Minggu Kalender',
      'aksi' => base_url('kurva-s/minggu-simpan'),
      'aksi_hapus' => base_url('kurva-s/minggu-hapus/__ID__'),
      'konfirmasi_hapus' => 'Hapus minggu kalender ini?',
      'tersembunyi' => ['kembali'],
      'kolom' => [
          ['nama' => 'minggu_ke', 'label' => 'Minggu ke-', 'jenis' => 'angka', 'wajib' => true, 'placeholder' => '1',
              'petunjuk' => 'Nomor urut minggu kalender proyek'],
          ['nama' => 'tanggal_mulai', 'label' => 'Tanggal Mulai', 'jenis' => 'tanggal', 'wajib' => true],
          ['nama' => 'tanggal_selesai', 'label' => 'Tanggal Selesai', 'jenis' => 'tanggal', 'wajib' => true],
      ],
      'catatan' => 'Nomor minggu yang pernah dihapus akan dihidupkan kembali bila dipakai lagi. Minggu yang sudah dipakai baris rencana tidak dapat dihapus atau diganti nomornya.',
      'tombol' => ['simpan_teks' => 'Simpan Minggu', 'simpan_teks_ubah' => 'Simpan Perubahan'],
  ]) ?>
</details>
<?php endif; ?>
