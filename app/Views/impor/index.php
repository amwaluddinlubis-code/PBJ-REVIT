<?php

$pilihSekolah = static function () use ($semuaSekolah, $sekolahAktif) {
    $html = '<label class="impor-sekolah">Sekolah tujuan impor<select data-select-cari id="sekolah-tujuan-impor">';
    foreach ($semuaSekolah ?? [] as $sk) {
        $sel = (int) ($sekolahAktif['id'] ?? 0) === (int) $sk['id'] ? ' selected' : '';
        $html .= '<option value="' . (int) $sk['id'] . '"' . $sel . '>' . esc($sk['nama_sekolah']) . '</option>';
    }
    return $html . '</select></label>';
};
?>
<details class="panel panel-lipat" data-lipat-id="impor-impor-rab-unggah-berkas-excel" open>
  <summary>Impor Dokumen Perencana — Satu Klik<?= tombol_info('modal-info-impor-perencana', 'Informasi impor dokumen perencana') ?></summary>
  <p class="kecil-teks" id="pilihan-terakhir" style="display:none"></p>
<script>
// P6: muatAwal saat submit impor: disable tombol + beri indikasi proses.
// P8: simpanCara: ingat cara terakhir dipakai; tampilkan nudge sebagai cara berikutnya.
function muatAwal(form) {
  const b = form.querySelector('button[type=submit]');
  if (b) { b.disabled = true; b.textContent = 'Mengimpor... (workbook besar bisa berlangsung hingga +/-1 menit)'; }
}
function simpanCara(form) {
  const n = form.getAttribute('data-cara');
  if (n) localStorage.setItem('ap-impor-cara', n);
}
(function () {
  const p = document.getElementById('pilihan-terakhir');
  const n = localStorage.getItem('ap-impor-cara');
  if (p && n) { p.textContent = 'Terakhir dipakai: Cara ' + n + '.'; p.style.display = ''; }
})();
document.addEventListener('DOMContentLoaded', () => {
  const sel = document.getElementById('sekolah-tujuan-impor');
  const sinkron = () => document.querySelectorAll('.sekolah-id-impor').forEach(i => { i.value = sel.value; });
  if (sel) { sel.addEventListener('change', sinkron); sinkron(); }
  const salin = document.getElementById('salin-path-impor');
  if (salin) salin.addEventListener('click', async () => {
    const ikonSalin = <?= json_encode('<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('salin') . '</span> ') ?>;
    try { await navigator.clipboard.writeText(salin.dataset.path); salin.innerHTML = ikonSalin + 'Alamat Tersalin'; }
    catch (e) { salin.innerHTML = ikonSalin; salin.append(document.createTextNode(salin.dataset.path)); }
  });
  const file = document.getElementById('berkas-unggah');
  if (file) file.addEventListener('change', () => {
    document.getElementById('nama-berkas-unggah').textContent = file.files[0] ? file.files[0].name : 'Belum ada berkas dipilih';
  });
});
const petaBahan = {};
document.querySelectorAll('#daftar-bahan option').forEach(o => { petaBahan[o.value] = o.dataset.id; });
document.querySelectorAll('.form-tautkan').forEach(f => {
  f.addEventListener('submit', () => {
    const teks = f.querySelector('input[name=bahan_teks]').value;
    if (petaBahan[teks]) f.querySelector('input[name=bahan_id]').value = petaBahan[teks];
  });
});
</script>
  <?= $pilihSekolah() ?>
  <p class="kecil-teks impor-catatan-sekolah">Ketiga cara di bawah mengimpor ke sekolah tujuan ini.</p>

  <section class="cara-impor">
  <h3>Cara 1 — Dari Folder (disarankan, tanpa batas ukuran)</h3>
  <p class="kecil-teks">Salin berkas .xlsx ke <b>folder impor</b> aplikasi lewat Explorer, lalu pilih berkasnya di bawah.
    <button type="button" class="kecil abu" id="salin-path-impor" data-path="<?= esc($folder_impor, 'attr') ?>" title="Salin alamat folder impor" aria-label="Salin alamat folder impor"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('salin') ?></span> Salin Alamat Folder</button></p>
  <?php if ($berkas_folder !== []): ?>
  <form method="post" action="<?= base_url('impor/folder') ?>" data-cara="1" onsubmit="muatAwal(this); simpanCara(this)">
    <?= csrf_field() ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-3">
      <input type="hidden" name="sekolah_id" class="sekolah-id-impor" value="<?= (int) ($sekolahAktif['id'] ?? 0) ?>">
      <label>Berkas di folder impor
        <select data-select-cari name="berkas">
          <?php foreach ($berkas_folder as $bf): ?><option value="<?= esc($bf['nama']) ?>"><?= esc($bf['nama']) ?> — <?= number_format($bf['ukuran'] / 1048576, 1, ',', '.') ?> MB · <?= esc($bf['tanggal']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <div class="aksi md:col-span-2"><button type="submit" class="tombol abu" title="Impor Berkas Ini" aria-label="Impor Berkas Ini"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('impor') ?></span> Impor</button></div>
    </div>
  </form>
  <?php else: ?>
  <p class="kecil-teks">Belum ada berkas .xlsx di folder itu. Salin dulu berkasnya, lalu muat ulang halaman ini.</p>
  <?php endif; ?>

  </section>
  <section class="cara-impor">
  <h3>Cara 2 — Impor Ulang Berkas Terakhir</h3>
  <?php if ($berkas_terakhir !== null): ?>
  <form method="post" action="<?= base_url('impor/ulang') ?>" data-cara="2" onsubmit="muatAwal(this); simpanCara(this)">
    <?= csrf_field() ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-3">
      <input type="hidden" name="sekolah_id" class="sekolah-id-impor" value="<?= (int) ($sekolahAktif['id'] ?? 0) ?>">
      <label>Berkas tersimpan di server<input type="text" value="<?= esc($berkas_terakhir['nama']) ?> · <?= esc($berkas_terakhir['tanggal']) ?>" disabled></label>
      <div class="aksi md:col-span-2"><button type="submit" class="tombol abu" title="Impor Ulang Berkas Terakhir" aria-label="Impor Ulang Berkas Terakhir"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('putar') ?></span> Impor Ulang</button></div>
    </div>
  </form>
  <?php else: ?>
  <div class="kosong-impor"><p class="kecil-teks">Belum ada berkas unggahan yang tersimpan di server. Unggah dulu lewat Cara 3, sesudah itu cara ini bisa dipakai.</p><button type="button" class="tombol abu" disabled title="Belum ada berkas tersimpan"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('putar') ?></span> Impor Ulang</button></div>
  <?php endif; ?>

  </section>
  <section class="cara-impor">
  <h3>Cara 3 — Unggah Berkas</h3>
  <form method="post" action="<?= base_url('impor/proses') ?>" enctype="multipart/form-data" data-cara="3" onsubmit="muatAwal(this); simpanCara(this)">
    <?= csrf_field() ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-3">
      <input type="hidden" name="sekolah_id" class="sekolah-id-impor" value="<?= (int) ($sekolahAktif['id'] ?? 0) ?>">
      <div class="impor-berkas"><span class="impor-label">Berkas dokumen perencana (.xlsx)</span><label class="tombol abu impor-pilih" for="berkas-unggah"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('unggah') ?></span> Pilih Berkas</label><span class="kecil-teks" id="nama-berkas-unggah">Belum ada berkas dipilih</span><input class="impor-file-sembunyi" id="berkas-unggah" type="file" name="berkas" accept=".xlsx" required></div>
      <div class="aksi md:col-span-2"><button type="submit" class="tombol abu" title="Unggah &amp; Impor" aria-label="Unggah dan Impor"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('unggah') ?></span> Unggah &amp; Impor</button></div>
    </div>
    <p class="kecil-teks">Cara unggah kena batas ukuran PHP server — bila berkas besar gagal, pakai Cara 1 (folder). Impor workbook besar berjalan beberapa detik sampai ±1 menit; jangan tutup halaman selama proses.</p>
  </form>
  </section>
</details>
<?= modal_info('modal-info-impor-perencana', 'Informasi Impor Dokumen Perencana', '<p style="margin-top:0;text-align:left">Dokumen RAB perencana dibaca otomatis: daftar harga bahan &amp; upah, analisa AHSP, BOQ tiap gedung, dan total bantuan dari Rekap RAB. Pilih sekolah tujuan, lalu pakai salah satu dari tiga cara di bawah — sesudah berkas dipilih, Anda masuk ke tahap <b>Tinjau &amp; Petakan</b>: memilih sheet mana saja yang diimpor dan memetakannya ke Gedung atau Biaya Non-Gedung, sebelum apa pun ditulis ke tabel. Mengimpor ulang berkas yang sama aman — gedung dari sheet yang sama diperbarui, bukan digandakan.</p>') ?>

<?php if (isset($verifikasi)): ?>
<details class="panel panel-lipat" data-lipat-id="impor-verifikasi-anggaran">
  <summary>Verifikasi Anggaran — <?= esc($sekolahAktif['nama_sekolah'] ?? 'Sekolah Aktif') ?></summary>

  <div class="verifikasi-impor">
  <?php
  echo tabel_bantu([
      'kolom' => [
          ['judul' => 'Uraian'],
          ['judul' => 'Nilai (Rp)', 'angka' => true, 'lebar' => '220px'],
      ],
      'baris' => [
          ['sel' => [
              ['html' => 'Total BOQ <b>' . (int) $verifikasi['gedung'] . ' gedung didanai</b> (dari ' . (int) ($verifikasi['gedung_semua'] ?? $verifikasi['gedung']) . ' gedung aktif — hanya yang didanai yang dihitung; tandai di <a href="' . base_url('gedung') . '">Kelola Gedung</a>)'],
              ['html' => '<b>' . rp($verifikasi['total_boq']) . '</b>', 'angka' => true],
          ]],
          ['sel' => [
              ['html' => 'Biaya non-gedung (perencanaan, pengawasan, pengelolaan — menu <a href="' . base_url('biaya-non-gedung') . '">Biaya Non-Gedung</a>)'],
              ['html' => '<b>' . rp($verifikasi['biaya_lain']) . '</b>', 'angka' => true],
          ]],
          ['class' => 'total', 'sel' => [
              ['html' => '<b>Total keseluruhan (BOQ + biaya non-gedung)</b>'],
              ['html' => '<b>' . rp($verifikasi['total_semua']) . '</b>', 'angka' => true],
          ]],
          ['sel' => [
              ['html' => 'Pagu anggaran (diisi di <a href="' . base_url('pengaturan') . '">Pengaturan</a>)'],
              ['html' => '<b>' . rp($verifikasi['pagu']) . '</b>', 'angka' => true],
          ]],
          ['sel' => [
              'Selisih (pagu − total keseluruhan)',
              ['html' => '<b>' . rp($verifikasi['selisih']) . '</b>', 'angka' => true],
          ]],
      ],
  ]);
  ?>
  </div>
  <?php if (($verifikasi['pagu'] ?? 0) <= 0): ?>
    <p class="kecil-teks" class="kecil-teks status-verifikasi kuning" style="margin-bottom:0"><b>Pagu belum diatur</b> — isi total anggaran di Pengaturan agar perbandingan ini bermakna.</p>
  <?php elseif ($verifikasi['selisih'] == 0): ?>
    <p class="kecil-teks" class="kecil-teks status-verifikasi hijau" style="margin-bottom:0"><b>Sesuai</b> — total keseluruhan persis sama dengan pagu anggaran.</p>
  <?php elseif ($verifikasi['selisih'] > 0): ?>
    <p class="kecil-teks" class="kecil-teks status-verifikasi hijau" style="margin-bottom:0"><b>Di bawah pagu</b> — selisih Rp <?= rp($verifikasi['selisih']) ?> di bawah pagu anggaran.</p>
  <?php else: ?>
    <p class="kecil-teks" class="kecil-teks status-verifikasi merah" style="margin-bottom:0"><b>Melebihi pagu</b> — total keseluruhan melebihi pagu anggaran. Periksa kembali gedung yang aktif atau sesuaikan pagu di Pengaturan.</p>
  <?php endif; ?>
</details>
<?php endif; ?>

<details class="panel panel-lipat" data-lipat-id="impor-template-manual-jalur-pasti-untuk-rab-form">
  <summary>Template Manual — Jalur Pasti untuk RAB Format Apa Pun<?= tombol_info('modal-info-impor-template', 'Informasi template manual') ?></summary>

  <p class="kecil-teks" style="margin-top:0">Unduh template kosong untuk diisi manual, atau ekspor data sekolah aktif sebagai template terisi untuk diperiksa di Excel lalu diimpor kembali lewat cara di atas.</p>
  <div class="aksi" style="justify-content:flex-start;gap:10px">
    <a class="tombol ekspor" href="<?= base_url('impor/unduh-template') ?>" title="Unduh Template Kosong" aria-label="Unduh Template Kosong"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('unduh') ?></span> Template Kosong</a>
    <a class="tombol ekspor" href="<?= base_url('impor/ekspor-template') ?>" title="Ekspor Template Terisi (Sekolah Aktif)" aria-label="Ekspor Template Terisi (Sekolah Aktif)"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('unduh') ?></span> Template Terisi</a>
  </div>
</details>
<?= modal_info('modal-info-impor-template', 'Informasi Template Manual', '<p style="margin-top:0;text-align:left">Bila workbook perencana tidak terbaca rapi (format perencana lain, PDF, atau hitungan manual), isi <b>template 7 sheet</b> (Sekolah, Harga, Analisa, Harsat, BOQ, BiayaLain, dan Petunjuk) lalu impor berkasnya lewat salah satu cara di atas — aplikasi mengenali format template secara otomatis. Sebaliknya, data sekolah aktif juga bisa <b>dieksper sebagai template terisi</b> untuk diperiksa/dikoreksi di Excel lalu diimpor kembali.</p>') ?>

<?php if ($tak_tertaut !== []): ?>
<details class="panel panel-lipat" data-lipat-id="impor-komponen-belum-tertaut-ke-master-bahan-nam">
  <summary>Komponen Belum Tertaut ke Master Bahan — <?= count($tak_tertaut) ?> nama<?= tombol_info('modal-info-impor-taktertaut', 'Informasi komponen belum tertaut') ?></summary>

  <?php if ($jumlah_massal > 0): ?>
  <form method="post" action="<?= base_url('impor/tautkan-massal') ?>" data-konfirmasi="Tautkan <?= (int) $jumlah_massal ?> nama komponen sesuai saran skor ≥ 80?">
    <?= csrf_field() ?>
    <div class="aksi" style="margin:0 0 12px"><button type="submit" title="Tautkan Massal Saran ≥ 80 (<?= (int) $jumlah_massal ?> nama)"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('gabung') ?></span> Tautkan Massal</button></div>
  </form>
  <?php endif; ?>
  <datalist id="daftar-bahan">
    <?php foreach ($semua_bahan as $b): ?><option value="<?= esc($b['kode']) ?> — <?= esc($b['nama']) ?>" data-id="<?= (int) $b['id'] ?>"></option><?php endforeach; ?>
  </datalist>
  <?php
  $barisTakTertaut = [];
  foreach ($tak_tertaut as $t) {
      $formTaut = '<form method="post" action="' . base_url('impor/tautkan') . '" class="form-tautkan" style="display:flex;gap:6px;align-items:center">'
          . csrf_field()
          . '<input type="hidden" name="nama_komponen" value="' . esc($t['nama']) . '">'
          . '<input type="hidden" name="bahan_id" value="' . ($t['saran'] !== null ? (int) $t['saran']['id'] : 0) . '">'
          . '<input type="text" name="bahan_teks" list="daftar-bahan" style="margin:0" value="' . ($t['saran'] !== null ? esc($t['saran']['kode'] . ' — ' . $t['saran']['nama']) : '') . '" placeholder="Ketik kode / nama bahan…">'
          . ($t['saran'] !== null ? '<span class="lencana ' . ($t['skor'] >= 80 ? 'hijau' : 'abu') . '">' . (int) $t['skor'] . '%</span>' : '')
          . '<button class="kecil" type="submit">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('gabung') . '</span> Tautkan</button></form>';
      $barisTakTertaut[] = ['sel' => [
          ['html' => esc($t['nama']) . ' <span class="kecil-teks">(' . esc($t['satuan'] ?? '') . ')</span>'],
          ['teks' => (int) $t['dipakai'] . ' analisa', 'angka' => true],
          ['html' => $formTaut],
          ['teks' => $t['saran'] !== null ? 'Saran: ' . $t['saran']['kode'] : 'Tidak ada saran ≥ 50%', 'class' => 'kecil-teks'],
      ]];
  }
  echo tabel_bantu([
      'cari' => 'Cari komponen…',
      'paginasi' => 25,
      'kolom' => [
          ['judul' => 'Komponen (dari analisa)'],
          ['judul' => 'Dipakai', 'angka' => true],
          ['judul' => 'Saran Padanan Master'],
          ['judul' => 'Aksi', 'lebar' => '130px'],
      ],
      'baris' => $barisTakTertaut,
  ]);
  ?>
</details>
<?= modal_info('modal-info-impor-taktertaut', 'Informasi Komponen Belum Tertaut', '<p style="margin-top:0;text-align:left">Komponen ini belum punya padanan di master bahan sehingga belum terhitung di kebutuhan. Aplikasi menyarankan padanan terdekat — periksa, lalu tautkan satu-satu atau massal untuk saran yang meyakinkan (skor ≥ 80).</p>') ?>
<?php endif; ?>

<?php if (! empty($log)): ?>
<details class="panel panel-lipat" data-lipat-id="impor-riwayat-hasil-verifikasi-impor">
  <summary>Riwayat &amp; Hasil Verifikasi Impor</summary>

  <?php foreach ($log as $l): ?>
    <p style="margin:6px 0"><b><?= esc($l['berkas']) ?></b> · <?= esc(tglWaktu($l['created_at'] ?? null, '')) ?></p>
    <?php if (! empty($l['ringkasan'])): $r = $l['ringkasan']; ?>
    <?php
    $barisLog = [];
    foreach ($r['gedung'] ?? [] as $g) {
        $selisih = (float) $g['total_hitung'] - (float) $g['total_sheet'];
        $barisLog[] = ['sel' => [
            ['html' => '<a href="' . base_url('gedung/' . $g['gedung_id']) . '">' . esc($g['nama']) . '</a>'],
            ['teks' => (string) (int) $g['pekerjaan'], 'angka' => true],
            ['teks' => rp((float) $g['total_hitung']), 'angka' => true],
            ['teks' => rp((float) $g['total_sheet']), 'angka' => true],
            ['html' => (int) $g['pekerjaan'] === 0 ? '<span class="lencana abu">0 pekerjaan</span>' : (abs($selisih) < 1000 ? '<span class="lencana hijau">Sesuai</span>' : rp($selisih)), 'angka' => true],
        ]];
    }
    echo tabel_bantu([
        'kolom' => [
            ['judul' => 'Gedung (sheet)'],
            ['judul' => 'Pekerjaan', 'angka' => true],
            ['judul' => 'Total Terhitung', 'angka' => true],
            ['judul' => 'GRAND TOTAL Sheet', 'angka' => true],
            ['judul' => 'Selisih', 'angka' => true],
        ],
        'baris' => $barisLog,
    ]);
    ?>
    <p class="kecil-teks">Analisa terbaca: <?= (int) ($r['analisa'] ?? 0) ?> · Komponen: <?= (int) ($r['komponen'] ?? 0) ?> · Komponen bahan belum tertaut ke master: <?= (int) ($r['komponen_tak_tertaut'] ?? 0) ?> · Bahan baru: <?= (int) ($r['bahan_baru'] ?? 0) ?> · Jenis upah: <?= (int) ($r['upah'] ?? 0) ?> · Total anggaran (Rekap RAB): <?= rp((float) ($r['total_anggaran'] ?? 0)) ?><?= trim((string) ($r['npsn'] ?? '')) !== '' ? ' · NPSN dokumen: ' . esc(trim((string) $r['npsn'])) : '' ?></p>
    <?php endif; ?>
  <?php endforeach; ?>
</details>
<?php endif; ?>
