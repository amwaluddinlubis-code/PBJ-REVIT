<div class="tab" role="tablist" aria-label="Tab Analisa Pekerjaan">
  <a href="<?= base_url('analisa?tab=didanai') ?>">Dipakai Gedung Didanai</a>
  <a href="<?= base_url('analisa?tab=lainnya') ?>">Lainnya — Tidak Didanai / Belum Dipakai</a>
  <a href="<?= base_url('analisa?tab=acuan') ?>" class="aktif" aria-current="page">Acuan AHSP</a>
</div>
<h1>Acuan AHSP — <?= esc($sekolah['nama_sekolah'] ?? 'Sekolah Aktif') ?><?= tombol_info('modal-info-acuan-ahsp', 'Informasi acuan AHSP') ?></h1>
<?= modal_info('modal-info-acuan-ahsp', 'Informasi Acuan AHSP', '<p style="margin-top:0;text-align:left">Set acuan koefisien <strong>milik sekolah aktif ini</strong>, disalin dari acuan nasional SE Dirjen Bina Konstruksi No. 68/SE/Dk/2024, Lampiran VI — AHSP Bidang Cipta Karya dan Perumahan (dasar Permen PUPR No. 8 Tahun 2023). Setiap sekolah punya salinannya sendiri, jadi set ini tidak mengubah acuan sekolah lain. Yang dibandingkan adalah <strong>koefisien</strong> analisa sekolah ini terhadap item acuannya (pemetaan lewat kode analisa); harga acuan dihitung ulang memakai tarif komponen sekolah sendiri, dengan Kepala Tukang &amp; Mandor bertarif 0 karena sudah dihilangkan dari aplikasi. Koefisien acuan bukan angka wajib — penyimpangan besar layak ditanyakan ke perencana.</p>') ?>

<?php if (! $ada): ?>
<div class="panel">
  <p class="kecil-teks">Tabel acuan belum ada. Jalankan dari folder aplikasi: <code>php spark migrate</code>.</p>
</div>
<?php elseif ($daftar === []): ?>
<div class="panel">
  <p style="margin-top:0">Sekolah ini belum punya set acuan.</p>
  <?php if (! empty($perSekolah) && ! empty($adaTemplat)): ?>
  <form method="post" action="<?= base_url('acuan/siapkan') ?>">
    <?= csrf_field() ?>
    <button type="submit" title="Siapkan Acuan dari Nasional"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('salin') ?></span> Siapkan Acuan</button>
  </form>
  <p class="kecil-teks" style="margin-bottom:0">Menyalin seluruh item acuan nasional ke sekolah ini. Sesudah itu set ini berdiri sendiri dan tidak lagi mengikuti perubahan templat.</p>
  <?php else: ?>
  <p class="kecil-teks" style="margin-bottom:0">Templat nasional juga belum dimuat. Jalankan dari folder aplikasi: <code>php spark migrate</code> lalu <code>php spark impor:acuan</code>, kemudian kembali ke halaman ini.</p>
  <?php endif; ?>
</div>
<?php else: ?>
<?php
$terpadan = 0; $tanpa = 0;
foreach ($daftar as $d) { if ($d['acuan']['tanpa_padanan']) { $tanpa++; } elseif ($d['analisa']) { $terpadan++; } }
?>
<div class="panel">
  <p class="kecil-teks"><?= count($daftar) ?> item acuan sekolah ini · <?= $terpadan ?> terpadankan ke analisa sekolah ini · <?= $tanpa ?> tanpa padanan nasional</p>
  <div class="bungkus-tabel">
    <?php
    // Tabel daftar acuan memakai helper tabel_bantu(); lebar kolom persen
    // menggantikan colgroup (kelas tabel-acuan memakai table-layout fixed).
    $barisAcuan = [];
    foreach ($daftar as $d) {
        $ac = $d['acuan']; $an = $d['analisa']; $rg = $d['ringkas'];
        $selisih = '—';
        if ($rg && $rg['selisih_harga'] !== null) {
            $selisih = '<span class="' . ($rg['selisih_harga'] > 0 ? 'teks-naik' : 'teks-turun') . '">'
                . ($rg['selisih_harga'] > 0 ? '+' : '−') . persen(abs($rg['selisih_harga'])) . '%</span>';
        }
        $barisAcuan[] = ['sel' => [
            (string) $ac['kode_kita'],
            $an ? ['teks' => (string) $an['nama'], 'class' => 'nama-bungkus', 'title' => (string) $an['nama']] : ['html' => '<span class="kecil-teks">— belum ada di sekolah ini —</span>'],
            $ac['tanpa_padanan']
                ? ['html' => '<span class="kecil-teks">tidak ada padanan</span>']
                : $ac['kode_nasional'] . ' — ' . $ac['nama'],
            ['teks' => $rg ? rp($rg['harga_kita']) : '—', 'angka' => true],
            ['teks' => $rg ? rp($rg['harga_acuan']) : '—', 'angka' => true],
            ['html' => $selisih, 'angka' => true],
            ['teks' => $rg ? (int) $rg['menyimpang'] . ' komponen' : '—', 'angka' => true],
            ['html' => $ac['tanpa_padanan'] ? '<span class="kecil-teks" title="Tidak ada padanan nasional untuk dibandingkan">—</span>' : '<a class="tombol kecil abu" href="' . base_url('acuan/' . $ac['id']) . '">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('mata') . '</span> Banding</a>'],
        ]];
    }
    echo tabel_bantu([
        'class' => 'tabel-acuan rapat',
        'cari' => '',
        'paginasi' => 25,
        'kolom' => [
            ['judul' => 'Kode Kita', 'lebar' => '7%'],
            ['judul' => 'Analisa Kita (Sekolah Ini)', 'lebar' => '23%'],
            ['judul' => 'Padanan Nasional', 'lebar' => '20%'],
            ['judul' => 'Harga Kita', 'angka' => true, 'lebar' => '12%'],
            ['judul' => 'Harga Acuan', 'angka' => true, 'lebar' => '12%'],
            ['judul' => 'Selisih %', 'angka' => true, 'lebar' => '8%'],
            ['judul' => 'Menyimpang', 'angka' => true, 'lebar' => '8%'],
            ['judul' => 'Aksi', 'lebar' => '10%'],
        ],
        'baris' => $barisAcuan,
    ]);
    ?>
  </div>
</div>
<?php endif; ?>
