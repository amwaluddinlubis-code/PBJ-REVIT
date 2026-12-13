<?php /* Survei harga: tabel isian massal (grid 4 toko) memakai helper
   tabel_bantu(); form simpan tetap satu form halaman (bukan modal —
   seluruh tabel adalah permukaan isian). */ ?>
<div class="tab" role="tablist" aria-label="Tab Survei dan Negosiasi Harga">
  <a href="<?= base_url('survei') ?>" class="aktif" aria-current="page">Survei Harga</a>
  <a href="<?= base_url('survei?tab=negosiasi') ?>">Negosiasi</a>
</div>
<div class="panel">
  <h2>Jumlah Calon Penyedia Menurut Juknis Revitalisasi<?= tombol_info('modal-info-jumlah-calon-penyedia', 'Informasi jumlah calon penyedia') ?></h2>
  <?= modal_info('modal-info-jumlah-calon-penyedia', 'Informasi Jumlah Calon Penyedia', '<p style="margin-top:0;text-align:left">Perbandingan harga wajib memenuhi jumlah minimum calon penyedia menurut nilai paket pengadaan: sampai dengan <strong>50 juta</strong> boleh pemilihan langsung atau negosiasi harga (1 penyedia); <strong>50–200 juta</strong> perbandingan dengan paling sedikit <strong>2 calon penyedia</strong>; di atas <strong>200 juta</strong> paling sedikit <strong>3 calon penyedia</strong>. Isi harga dari toko-toko pembanding di bawah ini sebagai bukti perbandingan — panel pada halaman detail SPK akan memperingatkan bila jumlah toko pembanding untuk bahan paket itu masih kurang dari minimum.</p>') ?>
</div>
<div data-bulk-akar x-data="komponenBulk('form-bulk-survei','ids-survei')">
<div class="panel">
  <p>Isi harga dari tiap toko hasil survei. Kolom <strong>Termurah</strong> dan <strong>Toko Termurah</strong> terhitung otomatis — harga termurah itulah yang menjadi <em>Harga Terpilih</em> untuk negosiasi dan acuan SPK.</p>
  <form method="post" action="<?= base_url('survei/simpan') ?>" id="form-survei" data-grid-kotor>
    <?= csrf_field() ?>
    <div class="bilah-lengket">
      <span class="chip-saring-grup" role="group" aria-label="Saring bahan survei">
        <?php foreach (['semua' => 'Semua', 'dipakai' => 'Dipakai kebutuhan', 'belum' => 'Belum ada harga', 'belum-lengkap' => 'Belum lengkap', 'lengkap' => 'Sudah lengkap'] as $k => $label): ?>
          <a class="chip-saring<?= ($saring ?? 'semua') === $k ? ' aktif' : '' ?>" href="<?= base_url('survei?saring=' . $k) ?>"><?= $label ?> (<?= (int) ($hitung_saring[$k] ?? 0) ?>)</a>
        <?php endforeach; ?>
      </span>
      <span class="kecil-teks" data-kotor-teks hidden></span>
      <button type="submit" name="lanjut" value="negosiasi" class="tombol abu" title="Simpan lalu lanjut ke Negosiasi">Simpan &amp; Lanjut Negosiasi</button>
      <button type="submit" class="tombol" title="Simpan Harga Survei"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('simpan') ?></span> <span data-simpan-label>Simpan Harga</span></button>
    </div>
    <label>Tanggal Survei <input type="date" name="tanggal_survei" value="<?= esc($tgl_survei_bawaan ?? ($identitas['tanggal_survei'] ?? '')) ?>" style="max-width:220px"></label>
    <span class="kecil-teks">Bawaan: <?= esc($tgl_survei_asal ?? 'satu aturan tanggal Belanja') ?></span>
    <div style="overflow-x:auto; margin-top:12px">
    <?php
    $kolomSurvei = [
        ['judul_html' => '<input type="checkbox" title="Pilih semua bahan" @change="pilihSemua($event)">', 'lebar' => '34px'],
        ['judul' => 'Kode'],
        ['judul' => 'Nama Bahan'],
        ['judul' => 'Satuan'],
    ];
    for ($t = 1; $t <= 4; $t++) {
        $kolomSurvei[] = ['judul' => (string) ($identitas['toko' . $t] ?? ('Toko ' . $t)), 'angka' => true];
    }
    $kolomSurvei[] = ['judul' => 'Termurah', 'angka' => true];
    $kolomSurvei[] = ['judul' => 'Toko Termurah'];

    $barisSurvei = [];
    foreach ($bahan as $b) {
        $vals = [];
        for ($t = 1; $t <= 4; $t++) { $v = $harga[$b['id']][$t] ?? null; if ($v !== null && $v !== '') $vals[$t] = (int) $v; }
        $min = $vals ? min($vals) : null; $tokoMin = $min !== null ? array_search($min, $vals, true) : null;
        $sel = [
            ['html' => '<input type="checkbox" data-pilih value="' . (int) $b['id'] . '" x-model="terpilih">'],
            (string) $b['kode'],
            (string) $b['nama'],
            (string) ($b['satuan'] ?? ''),
        ];
        for ($t = 1; $t <= 4; $t++) {
            $sel[] = ['html' => '<input type="text" inputmode="numeric" data-uang data-harga-toko="' . $t . '" data-toko-nama="' . esc((string) ($identitas['toko' . $t] ?? ('Toko ' . $t)), 'attr') . '" name="harga[' . (int) $b['id'] . '][' . $t . ']" min="0" step="1" value="' . esc($harga[$b['id']][$t] ?? '', 'attr') . '" style="width:120px">', 'angka' => true];
        }
        $sel[] = ['html' => '<span data-termurah>' . ($min !== null ? rp($min) : '—') . '</span>', 'angka' => true];
        $sel[] = ['html' => '<span data-toko-termurah>' . esc($tokoMin !== null ? (string) ($identitas['toko' . $tokoMin] ?? ('Toko ' . $tokoMin)) : '—') . '</span>'];
        $barisSurvei[] = ['sel' => $sel];
    }
    echo tabel_bantu([
        'cari' => 'Cari bahan…',
        'paginasi' => 25,
        'kolom' => $kolomSurvei,
        'baris' => $barisSurvei,
    ]);
    ?>
    </div>
    <div class="aksi md:col-span-2">
      <button type="submit" name="lanjut" value="negosiasi" class="tombol abu">Simpan &amp; Lanjut Negosiasi</button>
      <button type="submit" class="tombol" title="Simpan Harga Survei"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('simpan') ?></span> Simpan Harga</button>
    </div>
  </form>
  <script>
  (function () {
    var form = document.getElementById('form-survei');
    if (!form) return;
    var awal = new Map();
    var norm = function (v) { return String(v).replace(/[^0-9]/g, ''); };
    form.querySelectorAll('input').forEach(function (i) { awal.set(i, norm(i.value)); });
    var kotor = function () {
      var n = 0;
      form.querySelectorAll('input').forEach(function (i) { if (awal.get(i) !== norm(i.value)) n++; });
      form.querySelectorAll('tr').forEach(function (tr) {
        var beda = Array.prototype.some.call(tr.querySelectorAll('input[data-harga-toko]'),
          function (x) { return awal.get(x) !== norm(x.value); });
        tr.classList.toggle('baris-kotor', beda);
      });
      var teks = form.querySelector('[data-kotor-teks]');
      if (teks) { teks.hidden = n === 0; teks.textContent = n + ' isian belum disimpan'; }
      var label = form.querySelector('[data-simpan-label]');
      if (label) label.textContent = n ? ('Simpan Harga (' + n + ' berubah)') : 'Simpan Harga';
      return n;
    };
    var segarTermurah = function (tr) {
      if (!tr) return;
      var min = null, toko = '—';
      tr.querySelectorAll('input[data-harga-toko]').forEach(function (i) {
        i.classList.remove('sel-termurah');
        var v = Number(String(i.value).replace(/[^0-9]/g, ''));
        if (v > 0 && (min === null || v < min)) { min = v; toko = i.getAttribute('data-toko-nama'); }
      });
      tr.querySelectorAll('input[data-harga-toko]').forEach(function (i) {
        if (min !== null && Number(String(i.value).replace(/[^0-9]/g, '')) === min) i.classList.add('sel-termurah');
      });
      var selMin = tr.querySelector('[data-termurah]');
      if (selMin) selMin.textContent = min === null ? '—' : 'Rp ' + min.toLocaleString('id-ID');
      var selToko = tr.querySelector('[data-toko-termurah]');
      if (selToko) selToko.textContent = toko;
    };
    form.querySelectorAll('tr').forEach(segarTermurah);
    form.addEventListener('input', function (e) {
      segarTermurah(e.target.closest ? e.target.closest('tr') : null);
      kotor();
    });
    window.addEventListener('beforeunload', function (e) {
      if (kotor() > 0 && !form.dataset.menyimpan) { e.preventDefault(); e.returnValue = ''; }
    });
    form.addEventListener('submit', function () { form.dataset.menyimpan = '1'; });
  })();
  </script>
</div>
<details class="zona-bahaya-lipat"><summary>Zona bahaya — Hapus Terpilih &amp; Kosongkan</summary><div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-top:10px"><form id="form-bulk-survei" method="post" action="<?= base_url('survei/hapus-massal') ?>" data-konfirmasi-judul="Hapus Harga Survei Terpilih" data-konfirmasi-tombol="Ya, Hapus" style="display:inline">
      <?= csrf_field() ?>
      <span id="ids-survei"></span>
      <button type="button" class="tombol bahaya-garis" :disabled="terpilih.length === 0" @click="kirim('Hapus harga survei {n} bahan terpilih (semua toko)?')"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Hapus Terpilih (<span x-text="terpilih.length">0</span>)</button>
    </form><form method="post" action="<?= base_url('survei/kosongkan') ?>" data-konfirmasi="Kosongkan seluruh harga survei sekolah ini? Semua harga toko untuk semua bahan akan dihapus (hapus lunak)." data-konfirmasi-judul="Kosongkan Harga Survei" data-konfirmasi-tombol="Ya, Kosongkan" style="display:inline">
      <?= csrf_field() ?>
      <button type="submit" class="tombol bahaya-garis"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Kosongkan Harga Survei</button>
    </form></div></details>
</div>
