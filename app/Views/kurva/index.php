<?php

$tgl = static fn ($d) => $d ? tgl($d, '') : '';
$angka4 = static fn ($n) => vol((float) $n, 4);
$resmi = ($mode ?? 'perkiraan') === 'resmi';
$lencanaDeviasi = ! empty($peringatanDeviasi) ? ' <span class="lencana kuning">Deviasi ≤ -10%</span>' : '';
// Jumlah kolom tabel mingguan (untuk colspan baris rincian baris rencana).
$jmlKolom = 6 + ($resmi ? 2 : 0) + ($resmi && ! $total ? 1 : 0);
?>
<div class="panel">
  <h2>Kurva S Pelaksanaan Pekerjaan<?= tombol_info('modal-info-kurva-s', 'Informasi Kurva S') ?></h2>
  <?= modal_info('modal-info-kurva-s', 'Informasi Kurva S', '<p style="margin-top:0;text-align:left">' . ($adaRencana
      ? 'Garis rencana memakai <strong>bobot resmi Time Schedule perencana</strong> yang sudah diimpor (per minggu kalender proyek), dibandingkan realisasi kumulatif dari data realisasi BOQ. Kelompok Persiapan &amp; Biaya Manajemen hanya masuk kurva Total Sekolah. Realisasi diisi dari tab Realisasi pada halaman <a href="' . base_url('gedung') . '">Gedung</a> dan diringkas di <a href="' . base_url('laporan-kemajuan') . '">Laporan Kemajuan</a>.'
      : 'Jadwal pelaksanaan dalam bentuk kurva S (format dokumen Juknis): garis rencana kumulatif dibandingkan realisasi kumulatif mingguan dari data realisasi BOQ. Jendela waktu mengikuti tanggal mulai–selesai SPK yang tertaut ke gedung. Impor rencana resmi perencana (berkas JSON) agar garis rencana mengikuti Time Schedule dokumen. Realisasi diisi dari tab Realisasi pada halaman <a href="' . base_url('gedung') . '">Gedung</a> dan diringkas di <a href="' . base_url('laporan-kemajuan') . '">Laporan Kemajuan</a>.') . '</p>') ?>
  <form method="get" action="<?= base_url('kurva-s') ?>" style="display:flex;gap:8px;align-items:end;flex-wrap:wrap">
    <label>Tampilan
      <select data-select-cari name="gedung">
        <?php if ($adaRencana): ?><option value="total" <?= $total ? 'selected' : '' ?>>Total Sekolah (Semua Gedung)</option><?php endif; ?>
        <?php foreach ($semua as $row): ?><option value="<?= (int) $row['id'] ?>" <?= ! $total && $g && (int) $g['id'] === (int) $row['id'] ? 'selected' : '' ?>><?= esc($row['nama']) ?></option><?php endforeach; ?>
      </select>
    </label>
    <button type="submit" class="tombol kecil abu"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('mata') ?></span> Tampilkan</button>
  </form>
  <details style="margin-top:10px">
    <summary>Impor / Ganti Rencana Kurva S Resmi (JSON)</summary>
    <form method="post" enctype="multipart/form-data" action="<?= base_url('kurva-s/impor') ?>" style="margin-top:8px;display:flex;gap:8px;align-items:end;flex-wrap:wrap">
      <?= csrf_field() ?>
      <label>Berkas JSON rencana (daftar minggu + bobot per bab)
        <input type="file" name="berkas" accept=".json,application/json" required>
      </label>
      <button type="submit" class="tombol abu"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('impor') ?></span> Impor Rencana</button>
    </form>
    <p class="kecil-teks" style="margin-bottom:0">Kelompok pada dokumen dipetakan otomatis: RUANG KELAS BARU → gedung RKB, RUANG GURU → gedung ADM, TOILET → gedung Toilet; PERSIAPAN &amp; BIAYA MANAGEMEN masuk kurva total saja. Mengimpor menggantikan rencana resmi sebelumnya untuk sekolah aktif. Rencana resmi juga menjadi sumber tombol "Ambil Target dari Kurva S" di <a href="<?= base_url('rencana-mingguan') ?>">Rencana Mingguan</a> dan mesin <a href="<?= base_url('simulasi') ?>">Simulasi Mingguan</a>.</p>
  </details>
</div>

<?php if ($total || $g): ?>
<div class="panel">
  <?php if ($total): ?>
  <h2>Total Sekolah — Basis Nilai Realisasi <?= rp($basis) ?> (BOQ berjalan + biaya non-gedung)<?= $lencanaDeviasi ?></h2>
  <?php else: ?>
  <h2><?= esc($g['nama']) ?> — Nilai BOQ <?= rp($g['nilai_boq']) ?> · Realisasi saat ini <?= persen((float) $g['persen_fisik']) ?>%<?= $lencanaDeviasi ?></h2>
  <?php endif; ?>
  <?php if (! empty($peringatanDeviasi)): ?>
  <div class="peringatan">
    <h2 class="judul-perhatian"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('peringatan') ?></span> Perlu Perhatian (1)</h2>
    <p style="margin:0">Deviasi kumulatif mencapai <strong><?= persen((float) $deviasiTerkini) ?>%</strong> (≤ -10%) pada minggu ke-<?= (int) $mingguTerkini ?>. Disarankan mengajukan <a href="<?= base_url('revisi-pekerjaan') ?>">BA Revisi Pekerjaan</a> agar target kembali realistis.</p>
  </div>
  <?php endif; ?>
  <?= $svg ?>
  <?php if (! empty($crudKurva)): ?>
  <div style="margin:0 0 10px;display:flex;gap:8px;flex-wrap:wrap">
    <button type="button" class="tombol-buka-form" onclick="bukaFormModal('modal-kurva-minggu', <?= htmlspecialchars(json_encode(['minggu_ke' => $mingguBerikut, 'tanggal_mulai' => $mulaiBerikut, 'tanggal_selesai' => $selesaiBerikut, 'kembali' => $kembaliCrud], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Tambah Minggu</button>
    <?php if (! $resmi && ($opsiMinggu ?? []) !== []): ?>
    <button type="button" class="tombol-buka-form" onclick="bukaFormModal('modal-kurva-rencana', <?= htmlspecialchars(json_encode(['gedung_id' => ($g && ! $total) ? (string) (int) $g['id'] : '', 'kembali' => $kembaliCrud], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Tambah Baris Rencana</button>
    <?php endif; ?>
  </div>
  <?php endif; ?>
  <?php /* Tabel kurva dipertahankan manual: tiap baris memuat form aksi sendiri (Buat Rencana Belanja per minggu dan isian Realisasi Simulasi per baris), dan baris rincian (baris-detail) berisi baris rencana minggu itu. */ ?>
  <table data-paginasi="20" data-cari="Cari minggu…">
    <tr><th>Minggu ke-</th><th>Periode</th><th class="angka">Rencana Kumulatif</th><th class="angka">Realisasi Kumulatif</th><th class="angka">Nilai Realisasi</th><th class="angka">Deviasi</th><?php if ($resmi): ?><th data-tanpa-urut>Rencana Belanja</th><?php if (! $total): ?><th class="angka" data-tanpa-urut>Realisasi Simulasi (%)</th><?php endif; ?><th data-tanpa-urut>Aksi</th><?php endif; ?></tr>
    <?php foreach ($minggu as $m): $dev = $m['realisasi'] - $m['rencana'];
    // Indeks cari backend: grup/bab/gedung baris rencana minggu ini agar
    // pencarian tabel menemukan minggu dari nama babnya (isi baris
    // rincian tidak ikut textContent baris pemilik).
    $cariTeks = '';
    if ($resmi) {
        $bagianCari = [];
        foreach ($rencanaPerMinggu[(int) $m['ke']] ?? [] as $rrCari) {
            $bagianCari[] = $rrCari['grup'] . ' ' . $rrCari['bab'] . ' ' . $rrCari['nama_gedung'];
        }
        $cariTeks = implode(' ', $bagianCari);
    }
    ?>
    <tr<?= $cariTeks !== '' ? ' data-cari-teks="' . esc($cariTeks, 'attr') . '"' : '' ?>>
      <td><?= (int) $m['ke'] ?></td>
      <td><?= ! empty($m['mulai']) ? $tgl($m['mulai']) . ' s/d ' . $tgl($m['tanggal']) : 's/d ' . $tgl($m['tanggal']) ?></td>
      <td class="angka"><?= persen($m['rencana']) ?>%</td>
      <td class="angka"><?= persen($m['realisasi']) ?>%</td>
      <td class="angka"><?= rp($m['nilai']) ?></td>
      <td class="angka"><span style="color:<?= $dev < -0.05 ? 'var(--ina-red-700,#a61e1e)' : 'var(--ina-green-700,#1e6b2a)' ?>"><?= persen($dev) ?>%</span></td>
      <?php if ($resmi): ?>
      <td>
        <?php if (! $total): ?>
          <?php if (! empty($petaRencana[(int) $m['ke']])): ?>
          <a class="tombol kecil abu" href="<?= base_url('rencana-mingguan/' . (int) $petaRencana[(int) $m['ke']]) ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('mata') ?></span> Lihat Rencana</a>
          <?php else: ?>
          <form method="post" action="<?= base_url('kurva-s/buat-rencana') ?>" class="inline">
            <?= csrf_field() ?>
            <input type="hidden" name="minggu_ke" value="<?= (int) $m['ke'] ?>">
            <input type="hidden" name="gedung" value="<?= (int) $g['id'] ?>">
            <button type="submit" class="kecil"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Buat Rencana Belanja</button>
          </form>
          <?php endif; ?>
        <?php else: ?>
          <?php if (($rencanaAda[(int) $m['ke']] ?? 0) >= max(1, (int) $jumlahGedungBerencana)): ?>
          <a class="tombol kecil abu" href="<?= base_url('rencana-mingguan') ?>" title="Rencana belanja minggu ini sudah dibuat — buka Rencana Mingguan"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('centang') ?></span> Sudah Dibuat</a>
          <?php else: ?>
          <form method="post" action="<?= base_url('kurva-s/buat-rencana') ?>" class="inline">
            <?= csrf_field() ?>
            <input type="hidden" name="minggu_ke" value="<?= (int) $m['ke'] ?>">
            <input type="hidden" name="gedung" value="semua">
            <button type="submit" class="kecil"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Buat Rencana Belanja<?= ($rencanaAda[(int) $m['ke']] ?? 0) > 0 ? ' (yang belum)' : '' ?></button>
          </form>
          <?php endif; ?>
        <?php endif; ?>
      </td>
      <?php if (! $total): ?>
      <td class="angka">
        <form method="post" action="<?= base_url('kurva-s/simpan-realisasi') ?>" class="inline" style="display:flex;gap:4px;justify-content:flex-end;align-items:center">
          <?= csrf_field() ?>
          <input type="hidden" name="gedung_id" value="<?= (int) $g['id'] ?>">
          <input type="hidden" name="minggu_ke" value="<?= (int) $m['ke'] ?>">
          <input type="number" step="0.01" min="0" max="100" name="nilai" value="<?= isset($petaRealisasiSim[(int) $m['ke']]) ? esc(number_format((float) $petaRealisasiSim[(int) $m['ke']], 2, '.', '')) : '' ?>" style="width:80px;text-align:right" inputmode="decimal" aria-label="Realisasi simulasi minggu <?= (int) $m['ke'] ?>">
          <button type="submit" class="kecil"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('simpan') ?></span> Simpan</button>
        </form>
      </td>
      <?php endif; ?>
      <td>
        <div class="aksi-baris">
          <button type="button" class="tombol kecil abu" data-buka-detail="kurva-<?= (int) $m['ke'] ?>" aria-expanded="false" title="Lihat/ubah baris rencana minggu ini"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('mata') ?></span> Baris Rencana (<?= count($rencanaPerMinggu[(int) $m['ke']] ?? []) ?>)</button>
          <?php $kmBaris = $kalenderPerKe[(int) $m['ke']] ?? null; if ($kmBaris !== null): ?>
          <button type="button" class="tombol kecil abu ubah-baris" onclick="bukaFormModal('modal-kurva-minggu', <?= htmlspecialchars(json_encode(['id' => (int) $kmBaris['id'], 'minggu_ke' => (int) $kmBaris['minggu_ke'], 'tanggal_mulai' => $kmBaris['tanggal_mulai'], 'tanggal_selesai' => $kmBaris['tanggal_selesai'], 'kembali' => $kembaliCrud], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)" title="Ubah minggu kalender ini (hapus dari dalam formulir)"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('pensil') ?></span> Ubah</button>
          <?php endif; ?>
        </div>
      </td>
      <?php endif; ?>
    </tr>
    <?php if ($resmi): $keBaris = (int) $m['ke']; $barisRencanaMinggu = $rencanaPerMinggu[$keBaris] ?? []; ?>
    <tr class="baris-detail" data-detail="kurva-<?= $keBaris ?>">
      <td colspan="<?= $jmlKolom ?>">
        <div class="detail-pekerjaan">
          <div class="detail-kepala">Baris rencana minggu ke-<?= $keBaris ?> (<?= $tgl($m['mulai']) ?> s/d <?= $tgl($m['tanggal']) ?>) — <?= count($barisRencanaMinggu) ?> baris bobot<?= $total ? ' semua cakupan' : ' gedung ini' ?>. <strong>Bobot</strong> = persen total bab terhadap total proyek (sama pada semua baris bab itu); <strong>bobot minggu</strong> = jatah persen bab pada minggu ini.<?= $total ? ' Baris tanpa gedung hanya masuk kurva Total Sekolah.' : '' ?></div>
          <?php if ($barisRencanaMinggu !== []): ?>
          <table class="mini">
            <tr><?php if ($total): ?><th>Gedung</th><?php endif; ?><th>Grup</th><th>Bab</th><th class="angka">Jumlah</th><th class="angka">Bobot Bab</th><th class="angka">Bobot Minggu</th><th>Aksi</th></tr>
            <?php foreach ($barisRencanaMinggu as $rr): ?>
            <tr>
              <?php if ($total): ?><td><?= esc($rr['nama_gedung']) ?></td><?php endif; ?>
              <td><?= esc($rr['grup']) ?></td>
              <td><?= esc($rr['bab']) ?></td>
              <td class="angka"><?= rp($rr['jumlah']) ?></td>
              <td class="angka"><?= $angka4($rr['bobot']) ?>%</td>
              <td class="angka"><?= $angka4($rr['bobot_minggu']) ?>%</td>
              <td><button type="button" class="tombol kecil abu ubah-baris" onclick="bukaFormModal('modal-kurva-rencana', <?= htmlspecialchars(json_encode(['id' => (int) $rr['id'], 'gedung_id' => $rr['gedung_id'] !== null ? (string) (int) $rr['gedung_id'] : '', 'grup' => $rr['grup'], 'bab' => $rr['bab'], 'jumlah' => (string) (int) round((float) $rr['jumlah']), 'bobot' => $angka4($rr['bobot']), 'minggu_ke' => (string) (int) $rr['minggu_ke'], 'bobot_minggu' => $angka4($rr['bobot_minggu']), 'kembali' => $kembaliCrud], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('pensil') ?></span> Ubah</button></td>
            </tr>
            <?php endforeach; ?>
          </table>
          <?php else: ?>
          <p class="kecil-teks" style="margin:0">Belum ada baris rencana pada minggu ini untuk tampilan ini.</p>
          <?php endif; ?>
          <div style="margin-top:8px">
            <button type="button" class="tombol-buka-form" onclick="bukaFormModal('modal-kurva-rencana', <?= htmlspecialchars(json_encode(['gedung_id' => ($g && ! $total) ? (string) (int) $g['id'] : '', 'minggu_ke' => (string) $keBaris, 'kembali' => $kembaliCrud], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Tambah Baris Rencana</button>
          </div>
        </div>
      </td>
    </tr>
    <?php endif; ?>
    <?php endforeach; ?>
  </table>
  <?php if ($resmi): ?>
  <p class="kecil-teks">Deviasi negatif (merah) berarti realisasi tertinggal dari rencana resmi perencana pada minggu itu. Persen realisasi gedung dihitung terhadap nilai BOQ berjalannya (hasil AHSP); persen total terhadap BOQ berjalan semua gedung didanai ditambah biaya non-gedung. Kolom <strong>Rencana Belanja</strong> membuat <a href="<?= base_url('rencana-mingguan') ?>">Rencana Mingguan</a> untuk minggu itu dengan target pekerjaan terisi otomatis dari kurva ini — angka rencana kerja &amp; persen tidak perlu diketik ulang, dan rencana yang sudah bertarget tidak ditimpa. Kolom <strong>Realisasi Simulasi</strong> (tampilan per gedung) adalah masukan persen realisasi untuk <a href="<?= base_url('simulasi') ?>">Simulasi Mingguan</a>: nilai yang sama dengan formulir di halaman Simulasi, jadi cukup isi di salah satu tempat. Kolom <strong>Aksi</strong> mengubah minggu kalender baris itu (nomor &amp; tanggal; hapus dari dalam formulirnya) dan membuka <strong>Baris Rencana</strong> minggu tersebut — baris bobot per bab dapat ditambah/diubah/dihapus dari sana, dan perubahan langsung mengubah kurva sesudah halaman dimuat ulang.</p>
  <?php else: ?>
  <p class="kecil-teks">Deviasi negatif berarti realisasi tertinggal dari rencana. Garis rencana digambar halus berbentuk S (lambat di awal dan akhir, cepat di tengah) sebagai pembanding; sesuaikan dengan jadwal resmi pada dokumen perencanaan.</p>
  <?php endif; ?>
</div>
<?php else: ?>
<div class="panel"><p>Belum ada gedung dari dokumen perencana.</p></div>
<?php endif; ?>

<?= $this->include('kurva/_modal_crud') ?>

<script>
// Buka/tutup baris rincian (baris-detail) pada tabel mingguan — pola yang
// sama dengan rincian pekerjaan BOQ Gedung: kelas 'terbuka' dibaca
// paginasi.js saat menggambar ulang (paginasi/pencarian/pengurutan),
// jadi keadaan terbuka bertahan selama baris pemiliknya terlihat.
document.querySelectorAll('[data-buka-detail]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var baris = document.querySelector('[data-detail="' + btn.getAttribute('data-buka-detail') + '"]');
    if (!baris) return;
    var buka = baris.classList.toggle('terbuka');
    baris.style.display = buka ? '' : 'none';
    btn.setAttribute('aria-expanded', buka ? 'true' : 'false');
  });
});
</script>
