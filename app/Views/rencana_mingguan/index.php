<div class="panel">
  <h2 style="margin-top:0">Buat Rencana Mingguan</h2>
  <?php /* Form buat rencana dipertahankan manual (bukan form_modal): sesudah dibuat pengguna langsung diarahkan ke halaman detail untuk mengisi target, sedangkan form_modal hanya memuat ulang halaman daftar. */ ?>
  <form method="post" action="<?= base_url('rencana-mingguan/buat') ?>" style="display:grid;grid-template-columns:2fr 1fr 2fr auto;gap:8px;align-items:end">
    <?= csrf_field() ?>
    <label>Gedung
      <?= select_cari('gedung_id', array_map(static fn ($g) => ['value' => (int) $g['id'], 'label' => $g['nama']], $gedung), null, ['required' => 'required']) ?>
    </label>
    <label>Minggu mulai (Senin)
      <input type="date" name="minggu_mulai" value="<?= esc(date('Y-m-d', strtotime('monday next week'))) ?>" required>
    </label>
    <label>Keterangan
      <input type="text" name="keterangan" placeholder="mis. fokus dinding & plester">
    </label>
    <button type="submit" class="tombol"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Buat Rencana</button>
  </form>
  <p class="kecil-teks">Satu rencana = satu gedung untuk satu minggu. Isi target volume pekerjaannya, daftar belanja bersih minggu itu terhitung otomatis (kebutuhan − stok − pesanan berjalan).</p>
</div>

<div class="panel">
  <h2 style="margin-top:0">Daftar Rencana Mingguan</h2>
  <p style="margin:0 0 10px"><a class="tombol kecil" title="Gabungkan Beberapa Rencana Jadi 1 SPK" aria-label="Gabungkan Beberapa Rencana Jadi 1 SPK" href="<?= base_url('rencana-mingguan/gabung') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('gabung') ?></span> Gabung SPK</a> <span class="kecil-teks">— belanja beberapa gedung disatukan dalam satu SPK, rincian tetap terpisah per gedung.</span></p>
  <p style="margin:0 0 10px">
    <?php if (! empty($tampil_selesai)): ?>
    <a class="tombol kecil abu" title="Sembunyikan yang selesai" aria-label="Sembunyikan yang selesai" href="<?= base_url('rencana-mingguan') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('mata-coret') ?></span> Sembunyikan</a>
    <span class="kecil-teks">Menampilkan semua <?= (int) $total_rencana ?> rencana, termasuk <?= (int) $jml_selesai ?> yang sudah selesai otomatis (kebutuhan bahan terpenuhi bahan keluar).</span>
    <?php else: ?>
    <a class="tombol kecil abu" title="Tampilkan yang selesai" aria-label="Tampilkan yang selesai" href="<?= base_url('rencana-mingguan?selesai=1') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('mata') ?></span> Selesai (<?= (int) $jml_selesai ?>)</a>
    <span class="kecil-teks"><?= (int) $jml_selesai ?> rencana selesai otomatis disembunyikan — kebutuhan bahannya sudah terpenuhi 95% atau lebih dari bahan keluar Buku Material per gedung (dialokasikan ke minggu paling awal dulu).</span>
    <?php endif; ?>
  </p>
  <?php if ((int) $total_rencana === 0): ?>
  <p class="kecil-teks">Belum ada rencana mingguan. Buat yang pertama lewat formulir di atas.</p>
  <?php elseif ($daftar === []): ?>
  <p class="kecil-teks">Semua rencana mingguan sudah selesai otomatis. Gunakan tombol "Tampilkan yang selesai" di atas untuk melihatnya lagi.</p>
  <?php else: ?>
  <div class="bungkus-tabel"><?php
  $barisRm = [];
  foreach ($daftar as $r) {
      $label = labelPemenuhanRencana($r['pemenuhan'] ?? null);
      $barisRm[] = ['sel' => [
          ['html' => '<strong>' . esc($r['gedung_nama']) . '</strong>'],
          tgl($r['minggu_mulai']) . ' – ' . tgl($r['minggu_mulai'] . ' +6 days'),
          ['teks' => (string) ($r['keterangan'] ?? '-'), 'class' => 'potong', 'title' => (string) ($r['keterangan'] ?? '')],
          ['teks' => (string) (int) $r['jml_target'], 'angka' => true],
          ['html' => '<span class="lencana ' . $label['kelas'] . '">' . esc($label['teks']) . '</span>'],
          ['html' => '<a class="tombol kecil abu" href="' . base_url('rencana-mingguan/' . $r['id']) . '"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('mata') . '</span> Buka</a>'
              . ' <button type="button" class="tombol kecil abu" title="Rincian Bahan" aria-label="Rincian Bahan" onclick="bukaInfoPanel(event,\'modal-rincian-pemenuhan-' . (int) $r['id'] . '\')"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('mata') . '</span> Rincian</button>'
              . ' <button type="submit" class="tombol kecil bahaya-garis" form="hapus-rm-' . (int) $r['id'] . '"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('hapus') . '</span> Hapus</button>', 'gaya' => 'white-space:nowrap'],
      ]];
  }
  echo tabel_bantu([
      'class' => 'satu-baris rapat',
      'cari' => 'Cari rencana…',
      'paginasi' => 25,
      'kolom' => [
          ['judul' => 'Gedung'],
          ['judul' => 'Minggu'],
          ['judul' => 'Keterangan'],
          ['judul' => 'Pekerjaan Ditargetkan', 'angka' => true],
          ['judul' => 'Pemenuhan Bahan'],
          ['judul' => 'Aksi', 'atribut' => 'data-tanpa-urut'],
      ],
      'baris' => $barisRm,
  ]);
  ?></div>
  <?php foreach ($daftar as $r): ?>
  <form id="hapus-rm-<?= (int) $r['id'] ?>" method="post" action="<?= base_url('rencana-mingguan/' . $r['id'] . '/hapus') ?>" data-konfirmasi="Hapus rencana mingguan <?= esc($r['gedung_nama']) ?> (<?= esc(tgl($r['minggu_mulai'])) ?>)? Target di dalamnya ikut terhapus." style="display:none"><?= csrf_field() ?></form>
  <?php endforeach; ?>
  <?php endif; ?>
</div>
<?= $this->include('rencana_mingguan/_modal_rincian_pemenuhan') ?>
