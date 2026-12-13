<?php
/* Halaman Dokumen (BAP & BAST semua SPK). Form Ubah BAP/BAST memakai
   helper form_modal (simpan AJAX ke Dokumen::bapSimpan/bastSimpan) —
   pola yang sama dengan panel BAP & BAST di Detail SPK. Tombol cetak
   sekunder abu berikon cetak (peta warna aksi 13 Des 2026); tombol
   Ubah berikon pensil. Aturan: satu BAP hanya satu BAST. */
$ikonCetak = '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('cetak') . '</span>';
$ikonPensil = '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('pensil') . '</span>';
?>
<div class="panel">
  <p>Aturan: BAP dibuat dari rincian SPK dan tombol Buat BAP hilang bila semua rincian sudah ter-BAP; <b>satu BAP hanya mempunyai satu BAST</b>. Buat BAP/BAST membuka modal terisi awal — dokumen tercipta saat modal disimpan; Ubah membuka modal yang sama untuk koreksi. BAP/BAST yang belum tertaut invoice bisa dihapus (nomor urut tidak dipakai ulang). Nomor surat contohnya <b>422/BAP/001/<?= esc($sekolahAktif['tahun_anggaran'] ?? date('Y')) ?></b> — 422, jenis dokumen (BAP/BAST), nomor urut 3 digit, lalu tahun anggaran.</p>
  <p><a class="tombol kecil abu" href="<?= base_url('dokumen/cetak-papan-nama') ?>" target="_blank" title="Cetak Papan Nama Kegiatan"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak Papan Nama</a> <a class="tombol kecil abu" href="<?= base_url('invoice') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('inv') ?></span> Register Invoice</a> <span class="kecil-teks">Papan nama kegiatan sesuai format Juknis, dicetak dari identitas sekolah. BAST Aset per gedung tersedia di halaman LPJ Gedung. Sesudah BAST, tagihan dicatat di Register Invoice.</span></p>
  <?php
  // Tabel utama dirender helper tabel_bantu; sel BAP & BAST yang kompleks
  // dibangun sebagai string HTML (tombol Ubah/Cetak + form Buat persis sama).
  $barisBelum = [];
  $barisLengkap = [];
  foreach ($spk as $s) {
      $selBapBast = '';
      if ((int) $s['jumlah_detail'] === 0) {
          $selBapBast .= '<span class="kecil-teks" style="white-space:normal;display:inline-block;max-width:340px">SPK belum mempunyai rincian — <a href="' . base_url('spk/detail/' . $s['id']) . '">lengkapi rinciannya di Detail SPK</a> agar bisa dibuatkan BAP.</span>';
      }
      $pisah = false;
      foreach ($bap[$s['id']] ?? [] as $b) {
          $selBapBast .= ($pisah ? ' <span class="kecil-teks">|</span> ' : '')
              . 'BAP urut ' . (int) $b['nomor_urut'] . ' · ' . esc(tgl($b['tanggal'] ?? null, '(tanggal belum diisi)'))
              . ' <button type="button" class="tombol kecil abu" onclick="bukaModalBap(\'modal-bap-' . (int) $b['id'] . '\', ' . esc(json_encode(['id' => (int) $b['id'], 'nomor_urut' => (int) $b['nomor_urut'], 'tanggal' => (string) (! empty($b['tanggal']) ? $b['tanggal'] : ($b['tanggal_bawaan'] ?? '')), 'pemeriksa_barang' => (string) ($b['pemeriksa_barang'] ?? '')], JSON_UNESCAPED_UNICODE), 'attr') . ')">' . $ikonPensil . ' Ubah</button>'
              . '<a class="tombol kecil abu" href="' . base_url('dokumen/cetak-bap/' . $b['id']) . '" target="_blank" title="Cetak BAP">' . $ikonCetak . ' Cetak</a>'
              . (empty($bast_per_bap[$b['id']]) && empty($invoice_per_bap[(int) $b['id']])
                  ? ' ' . tombol_hapus(base_url('dokumen/bap-hapus/' . $b['id']), 'Hapus BAP urut ' . (int) $b['nomor_urut'] . '? Dokumen ini belum tertaut invoice; nomor urutnya tidak dipakai ulang.', ['kelas' => 'tombol kecil bahaya-garis'])
                  : '');
          foreach ($bast_per_bap[$b['id']] ?? [] as $bs) {
              $selBapBast .= ' → BAST urut ' . (int) $bs['nomor_urut'] . ' · ' . esc(tgl($bs['tanggal'] ?? null, '(tanggal belum diisi)'))
                  . ' <button type="button" class="tombol kecil abu" onclick="bukaModalBap(\'modal-bast-' . (int) $bs['id'] . '\', ' . esc(json_encode(['id' => (int) $bs['id'], 'nomor_urut' => (int) $bs['nomor_urut'], 'tanggal' => (string) (! empty($bs['tanggal']) ? $bs['tanggal'] : ($bs['tanggal_bawaan'] ?? ''))], JSON_UNESCAPED_UNICODE), 'attr') . ')">' . $ikonPensil . ' Ubah</button>'
                  . '<a class="tombol kecil abu" href="' . base_url('dokumen/cetak-bast/' . $bs['id']) . '" target="_blank" title="Cetak BAST">' . $ikonCetak . ' Cetak</a>'
                  . (empty($invoice_per_bast[(int) $bs['id']])
                      ? ' ' . tombol_hapus(base_url('dokumen/bast-hapus/' . $bs['id']), 'Hapus BAST urut ' . (int) $bs['nomor_urut'] . '? Dokumen ini belum tertaut invoice; nomor urutnya tidak dipakai ulang.', ['kelas' => 'tombol kecil bahaya-garis'])
                      : '');
          }
          if (empty($bast_per_bap[$b['id']])) {
              $selBapBast .= ' <button type="button" class="tombol kecil" onclick="bukaBuatDokumen(\'modal-buat-bast-' . (int) $b['id'] . '\')">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('tambah') . '</span> Buat BAST</button>';
          }
          $pisah = true;
      }
      foreach ($bast_umum[$s['id']] ?? [] as $bs) {
          $selBapBast .= ($pisah ? ' <span class="kecil-teks">|</span> ' : '')
              . 'BAST urut ' . (int) $bs['nomor_urut'] . ' · ' . esc(tgl($bs['tanggal'] ?? null, '(tanggal belum diisi)')) . ' <span class="kecil-teks">(belum tertaut BAP)</span>'
              . ' <button type="button" class="tombol kecil abu" onclick="bukaModalBap(\'modal-bast-' . (int) $bs['id'] . '\', ' . esc(json_encode(['id' => (int) $bs['id'], 'nomor_urut' => (int) $bs['nomor_urut'], 'tanggal' => (string) (! empty($bs['tanggal']) ? $bs['tanggal'] : ($bs['tanggal_bawaan'] ?? ''))], JSON_UNESCAPED_UNICODE), 'attr') . ')">' . $ikonPensil . ' Ubah</button>'
              . '<a class="tombol kecil abu" href="' . base_url('dokumen/cetak-bast/' . $bs['id']) . '" target="_blank" title="Cetak BAST">' . $ikonCetak . ' Cetak</a>'
              . (empty($invoice_per_bast[(int) $bs['id']])
                  ? ' ' . tombol_hapus(base_url('dokumen/bast-hapus/' . $bs['id']), 'Hapus BAST urut ' . (int) $bs['nomor_urut'] . '? Dokumen ini belum tertaut invoice; nomor urutnya tidak dipakai ulang.', ['kelas' => 'tombol kecil bahaya-garis'])
                  : '');
          $pisah = true;
      }
      if ((int) $s['jumlah_terbap'] < (int) $s['jumlah_detail']) {
          $selBapBast .= ($pisah ? ' <span class="kecil-teks">|</span> ' : '')
              . ' <button type="button" class="tombol kecil" onclick="bukaBuatDokumen(\'modal-buat-bap-' . (int) $s['id'] . '\')">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('tambah') . '</span> Buat BAP</button>';
      }
      $lengkap = ! empty($s['dokumen_lengkap']);
      $selKeadaan = $lengkap
          ? '<span class="lencana hijau" style="font-weight:700;border:1px solid currentColor">Lengkap</span>'
          : '<span class="lencana kuning" style="font-weight:700;border:1px solid currentColor">Perlu dilengkapi</span>'
            . '<span class="kecil-teks" style="display:block;margin-top:3px">' . esc(implode('; ', $s['dokumen_alasan'] ?? [])) . '</span>';
      $barisIni = ['sel' => [
          ['html' => '<a href="' . base_url('spk/detail/' . $s['id']) . '">' . fmtSpk($s['nomor']) . '</a>'],
          ['html' => esc($s['paket'] ?? '—') . ' · <span class="kecil-teks">' . esc($s['penyedia'] ?? '—') . '</span>'],
          ['html' => $selKeadaan],
          ['html' => $selBapBast],
          ['html' => '<a class="tombol kecil abu" href="' . base_url('dokumen/cetak-spk/' . $s['id']) . '" target="_blank" title="Cetak SPK untuk Penyedia (tanpa informasi pekerja/peruntukan)">' . $ikonCetak . ' Cetak Penyedia</a> <a class="tombol kecil abu" href="' . base_url('dokumen/cetak-spk/' . $s['id'] . '?cetak=pengingat') . '" target="_blank" title="Cetak SPK Pengingat internal (lengkap dengan peruntukan + tenaga)">' . $ikonCetak . ' Cetak Pengingat</a>'],
      ]];
      if ($lengkap) { $barisLengkap[] = $barisIni; } else { $barisBelum[] = $barisIni; }
  }
  // Daftar kerja: yang belum lengkap di atas beraksi langsung
  // (Buat/Ubah/Cetak/Hapus terbatas), yang lengkap terlipat di bawah.
  $kolomDok = [
      ['judul' => 'SPK'],
      ['judul' => 'Paket / Penyedia'],
      ['judul' => 'Keadaan'],
      ['judul' => 'BAP & BAST'],
      ['judul' => 'Cetak SPK'],
  ];
  echo '<h2 style="margin:14px 0 8px">Perlu dilengkapi (' . count($barisBelum) . ')</h2>';
  echo tabel_bantu([
      'cari' => 'Cari SPK / paket / penyedia…',
      'paginasi' => 10,
      'kolom' => $kolomDok,
      'baris' => $barisBelum !== [] ? $barisBelum
          : [['sel' => [['teks' => 'Semua SPK dokumennya sudah lengkap — tidak ada pekerjaan BAP/BAST yang menunggu.', 'colspan' => 5]]]],
  ]);
  echo '<details class="panel-lipat" style="margin-top:14px"><summary>Sudah lengkap (' . count($barisLengkap) . ')</summary>';
  echo tabel_bantu([
      'cari' => 'Cari SPK lengkap…',
      'paginasi' => 10,
      'kolom' => $kolomDok,
      'baris' => $barisLengkap !== [] ? $barisLengkap
          : [['sel' => [['teks' => 'Belum ada SPK yang dokumen BAP/BAST-nya lengkap.', 'colspan' => 5]]]],
  ]);
  echo '</details>';
  ?>
</div>

<?php foreach ($spk as $s): ?>
  <?php foreach ($bap[$s['id']] ?? [] as $b): ?>
  <?php
  $tabelItem = '<div class="bungkus-tabel"><table><tr><th>Nama Barang</th><th class="angka">Jumlah</th><th>Satuan</th><th>Spesifikasi</th><th>Kondisi</th><th>Keterangan</th></tr>';
  foreach ($bap_items[$b['id']] ?? [] as $it) {
      $selSpek = '<select data-select-cari name="spesifikasi[' . (int) $it['bd_id'] . ']" style="width:150px">';
      foreach (['Sesuai', 'Belum Sesuai'] as $sp) {
          $selSpek .= '<option' . (($it['spesifikasi'] ?? 'Sesuai') === $sp ? ' selected' : '') . '>' . $sp . '</option>';
      }
      $selSpek .= '</select>';
      $selKondisi = '<select data-select-cari name="kondisi[' . (int) $it['bd_id'] . ']" style="width:140px">';
      foreach (['Baik', 'Cukup', 'Kurang', 'Tidak Sesuai'] as $k) {
          $selKondisi .= '<option' . ($it['kondisi'] === $k ? ' selected' : '') . '>' . $k . '</option>';
      }
      $selKondisi .= '</select>';
      $tabelItem .= '<tr><td>' . esc($it['nama']) . '</td>'
          . '<td class="angka">' . des2((float) $it['qty']) . '</td>'
          . '<td>' . esc($it['satuan'] ?? '') . '</td>'
          . '<td>' . $selSpek . '</td>'
          . '<td>' . $selKondisi . '</td>'
          . '<td><input name="keterangan[' . (int) $it['bd_id'] . ']" value="' . esc($it['keterangan'] ?? '', 'attr') . '" style="width:100%"></td></tr>';
  }
  $tabelItem .= '</table></div>';
  // Opsi select Pemeriksa Barang: nama pemeriksa panitia terisi dari
  // Pengaturan; kosong = belum dipilih (cetakan memakai pemeriksa
  // pertama). Nilai tersimpan yang sudah tidak ada di daftar tetap
  // ditampilkan sebagai opsi agar tidak hilang diam-diam.
  $opsiPemeriksa = ['' => '(Pemeriksa pertama di Pengaturan)'];
  foreach ($pemeriksa_opsi ?? [] as $np) {
      $opsiPemeriksa[$np] = $np;
  }
  $pilihPemeriksa = trim((string) ($b['pemeriksa_barang'] ?? ''));
  if ($pilihPemeriksa !== '' && ! isset($opsiPemeriksa[$pilihPemeriksa])) {
      $opsiPemeriksa[$pilihPemeriksa] = $pilihPemeriksa;
  }
  ?>
  <?= form_modal([
      'id' => 'modal-bap-' . (int) $b['id'],
      'judul' => 'Ubah BAP',
      'judul_ubah' => 'Ubah BAP urut ' . (int) $b['nomor_urut'] . ' — SPK Nomor ' . fmtSpk($s['nomor']),
      'aksi' => base_url('dokumen/bap-simpan/' . $b['id']),
      'lebar' => 860,
      'info_html' => '<p class="kecil-teks" style="margin:0 0 12px">Nomor surat: <strong>' . esc($b['surat'] ?? '') . '</strong> · SPK tanggal <strong>' . esc(tgl($s['tanggal'] ?? null)) . '</strong> · periode <strong>' . esc(tgl($s['tgl_mulai'] ?? null)) . ' s.d. ' . esc(tgl($s['tgl_selesai'] ?? null)) . '</strong></p>',
      'kolom' => [
          ['nama' => 'nomor_urut', 'label' => 'Nomor Urut BAP (koreksi dokumen fisik)', 'jenis' => 'angka', 'wajib' => true, 'lipat' => 'Lanjutan — koreksi nomor surat'],
          ['nama' => 'tanggal', 'label' => 'Tanggal Pemeriksaan', 'jenis' => 'tanggal', 'min' => $buku_min ?? '', 'max' => $buku_max ?? '', 'petunjuk' => 'Buku terbuka: ' . ($buku_label ?? '')],
          ['nama' => 'pemeriksa_barang', 'label' => 'Pemeriksa Barang', 'jenis' => 'pilihan', 'opsi' => $opsiPemeriksa, 'petunjuk' => 'Satu orang pemeriksa untuk BAP ini (dari Pengaturan).'],
      ],
      'catatan_html' => $tabelItem,
      'tombol' => ['simpan_teks' => 'Simpan', 'hapus' => false],
  ]) ?>
  <?php endforeach; ?>
  <?php
  $daftarBast = $bast_umum[$s['id']] ?? [];
  foreach ($bap[$s['id']] ?? [] as $b) {
      foreach ($bast_per_bap[$b['id']] ?? [] as $bs) {
          $daftarBast[] = $bs;
      }
  }
  ?>
  <?php foreach ($daftarBast as $bs): ?>
  <?php
  $infoBap = ! empty($bs['bap_id'])
      ? ' · BAP urut ' . (int) ($bs['bap_nomor_urut'] ?? 0) . ' tanggal <strong>' . esc(tgl($bs['bap_tanggal'] ?? null, '(tanggal belum diisi)')) . '</strong>'
      : ' · <em>belum tertaut BAP</em>';
  $tabelBast = '<div class="bungkus-tabel"><table><tr><th>Nama Barang</th><th class="angka">Jumlah diserahkan</th><th class="angka">Jumlah diterima</th><th>Satuan</th><th>Kondisi</th></tr>';
  foreach ($bast_items[(int) $bs['id']] ?? [] as $it) {
      $selKondisiBast = '<select data-select-cari name="kondisi_bast[' . (int) $it['detail_id'] . ']" style="width:120px">';
      foreach (['Baik', 'Rusak'] as $k) {
          $selKondisiBast .= '<option' . (($it['kondisi'] ?? 'Baik') === $k ? ' selected' : '') . '>' . $k . '</option>';
      }
      $selKondisiBast .= '</select>';
      $tabelBast .= '<tr><td>' . esc($it['nama']) . '</td>'
          . '<td class="angka">' . des2((float) $it['qty']) . '</td>'
          . '<td><input name="diterima[' . (int) $it['detail_id'] . ']" value="' . esc(number_format((float) $it['diterima'], 2, '.', ''), 'attr') . '" inputmode="decimal" style="width:110px;text-align:right"></td>'
          . '<td>' . esc($it['satuan'] ?? '') . '</td>'
          . '<td>' . $selKondisiBast . '</td></tr>';
  }
  $tabelBast .= '</table></div><p class="kecil-teks" style="margin:8px 0 0">Jumlah diterima terisi sama dengan jumlah diserahkan; ubah bila yang diterima berbeda. Nilai BAST untuk invoice tetap dihitung dari hasil pemeriksaan BAP.</p>';
  ?>
  <?= form_modal([
      'id' => 'modal-bast-' . (int) $bs['id'],
      'judul' => 'Ubah BAST',
      'judul_ubah' => 'Ubah BAST urut ' . (int) $bs['nomor_urut'] . ' — SPK Nomor ' . fmtSpk($s['nomor']),
      'aksi' => base_url('dokumen/bast-simpan/' . $bs['id']),
      'lebar' => 860,
      'info_html' => '<p class="kecil-teks" style="margin:0 0 12px">Nomor surat: <strong>' . esc($bs['surat'] ?? '') . '</strong>' . $infoBap . ' · SPK tanggal <strong>' . esc(tgl($s['tanggal'] ?? null)) . '</strong> · periode <strong>' . esc(tgl($s['tgl_mulai'] ?? null)) . ' s.d. ' . esc(tgl($s['tgl_selesai'] ?? null)) . '</strong></p>',
      'kolom' => [
          ['nama' => 'nomor_urut', 'label' => 'Nomor Urut BAST (koreksi dokumen fisik)', 'jenis' => 'angka', 'wajib' => true, 'lipat' => 'Lanjutan — koreksi nomor surat'],
          ['nama' => 'tanggal', 'label' => 'Tanggal Serah Terima', 'jenis' => 'tanggal', 'min' => $buku_min ?? '', 'max' => $buku_max ?? '', 'petunjuk' => 'Buku terbuka: ' . ($buku_label ?? '')],
      ],
      'catatan_html' => $tabelBast,
      'tombol' => ['simpan_teks' => 'Simpan', 'hapus' => false],
  ]) ?>
  <?php endforeach; ?>
<?php endforeach; ?>

<?= $this->include('dokumen/_modal_buat') ?>
<script>
// Jembatan modal BAP/BAST: sesudah form_modal membuka (form.reset
// mengembalikan pilihan kondisi/spesifikasi ke nilai tersimpan),
// sinkronkan ulang widget select-cari.
function bukaModalBap(id, data) {
  window.bukaFormModal(id, data);
  var m = document.getElementById(id);
  if (m && window.perbaruiSelectCari) {
    m.querySelectorAll('select[data-select-cari]').forEach(function (sel) { window.perbaruiSelectCari(sel); });
  }
}
</script>
