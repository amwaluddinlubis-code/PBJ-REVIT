<?php /* Partial kurva/index: panel CRUD baris rencana Kurva S (kurva_rencana).
   Tabel dirender helper tabel_bantu(); tambah/ubah/hapus lewat modal
   helper form_modal() — perilaku di public/assets/form-modal.js.
   Tombol Tambah mewarisi gedung tampilan saat ini. */ ?>
<?php if (isset($rencanaCrud)): ?>
<?php $angka4 = static fn ($n) => rtrim(rtrim(number_format((float) $n, 4, ',', '.'), '0'), ','); ?>
<details class="panel panel-lipat" data-lipat-id="kurva-rencana" open>
  <summary>Baris Rencana Kurva S — Bobot per Bab per Minggu <span class="kecil-teks">(<?= count($rencanaCrud) ?> baris)</span></summary>
  <p style="margin-top:0;color:var(--ta-teks-2)">Satu baris adalah jatah bobot satu bab pada satu minggu: <strong>bobot</strong> adalah persen total bab terhadap total proyek (sama pada semua baris bab itu), <strong>bobot minggu</strong> adalah jatah persen bab pada minggu tersebut. Baris tanpa gedung (Persiapan &amp; Biaya Manajemen) hanya masuk kurva Total Sekolah. Panel ini adalah jalur manual di luar impor JSON — untuk menyusun rencana dari nol atau mengoreksi hasil impor; perubahan langsung mengubah kurva di atas sesudah halaman dimuat ulang.</p>
  <div style="margin:0 0 10px">
    <button type="button" class="tombol-buka-form" onclick="bukaFormModal('modal-kurva-rencana', <?= htmlspecialchars(json_encode(['gedung_id' => ($g && ! $total) ? (string) (int) $g['id'] : '', 'kembali' => $kembaliCrud], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)">+ Tambah Baris Rencana</button>
  </div>
  <?php
  $barisRencana = [];
  foreach ($rencanaCrud as $rr) {
      $dataUbah = htmlspecialchars(json_encode([
          'id' => (int) $rr['id'],
          'gedung_id' => $rr['gedung_id'] !== null ? (string) (int) $rr['gedung_id'] : '',
          'grup' => $rr['grup'], 'bab' => $rr['bab'],
          'jumlah' => (string) (int) round((float) $rr['jumlah']),
          'bobot' => $angka4($rr['bobot']), 'minggu_ke' => (string) (int) $rr['minggu_ke'],
          'bobot_minggu' => $angka4($rr['bobot_minggu']),
          'kembali' => $kembaliCrud,
      ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
      $barisRencana[] = ['sel' => [
          ['teks' => $rr['nama_gedung']],
          ['teks' => $rr['grup']],
          ['teks' => $rr['bab']],
          ['teks' => rp($rr['jumlah']), 'angka' => true],
          ['teks' => $angka4($rr['bobot']) . '%', 'angka' => true],
          ['teks' => 'Minggu ke-' . (int) $rr['minggu_ke']],
          ['teks' => $angka4($rr['bobot_minggu']) . '%', 'angka' => true],
          ['html' => '<div class="aksi-baris"><button type="button" class="tombol kecil ubah-baris" onclick="bukaFormModal(\'modal-kurva-rencana\', ' . $dataUbah . ')">Ubah</button></div>'],
      ]];
  }
  if ($barisRencana === []) {
      $barisRencana[] = ['sel' => [['teks' => 'Baris rencana masih kosong — tambahkan baris pertama atau impor rencana resmi.', 'colspan' => 8]]];
  }
  echo tabel_bantu([
      'kolom' => [
          ['judul' => 'Gedung'],
          ['judul' => 'Grup'],
          ['judul' => 'Bab'],
          ['judul' => 'Jumlah', 'angka' => true],
          ['judul' => 'Bobot Bab', 'angka' => true],
          ['judul' => 'Minggu'],
          ['judul' => 'Bobot Minggu', 'angka' => true],
          ['judul' => 'Aksi', 'lebar' => '120px'],
      ],
      'baris' => $barisRencana,
      'cari' => 'Cari grup / bab / gedung…',
      'paginasi' => 25,
      'class' => 'tabel-data',
  ]);
  ?>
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
      'catatan' => 'Satu bab hanya boleh punya satu baris per minggu per cakupan gedung. Bobot minggu tidak boleh melebihi bobot total bab. Minggu harus sudah ada pada panel Kalender Minggu.',
      'tombol' => ['simpan_teks' => 'Simpan Baris', 'simpan_teks_ubah' => 'Simpan Perubahan'],
  ]) ?>
</details>
<?php endif; ?>
