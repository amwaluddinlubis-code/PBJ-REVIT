<div class="tab" role="tablist" aria-label="Tab Master Bahan">
  <a href="<?= base_url('bahan?tab=gedung') ?>">Dipakai Gedung</a>
  <a href="<?= base_url('bahan?tab=luar') ?>">Tidak Dipakai Gedung</a>
  <a href="<?= base_url('bahan?tab=validasi') ?>" class="aktif" aria-current="page">Validasi Harga<?= $gabungan ? ' (' . count($gabungan) . ')' : '' ?></a>
</div>
<div class="panel">
  <h2 style="margin-top:0">Validasi Harga Satuan<?= tombol_info('modal-info-validasi-harga', 'Informasi validasi harga satuan') ?></h2>
  <?= modal_info('modal-info-validasi-harga', 'Informasi Validasi Harga Satuan', '<p style="margin-top:0;text-align:left">Satu daftar gabungan kode analisa bermasalah (sekolah aktif): harga satuan pekerjaan <strong>berbeda antar pekerjaan</strong> berkode sama, dan/atau <strong>berbeda dari kalkulasi analisa_komponen</strong> (jumlah koefisien × tarif efektif, sama dengan harga AHSP yang dipakai aplikasi). Kolom <strong>Harga Acuan Disarankan</strong> adalah kalkulasi komponen bila ada, selain itu harga yang paling banyak dipakai pekerjaan. Centang kode lalu <strong>Samakan Terpilih</strong> untuk menyamakan sekaligus — konfirmasi menyebut jumlah kode, pekerjaan terdampak, dan total selisih nilai; kode yang tidak dicentang tidak berubah. Harga berjalan dari BA Revisi yang disahkan tidak disentuh. Harga 0 tidak pernah jadi acuan disarankan; menyamakan ke 0 hanya lewat menu Harga Lain dengan konfirmasi eksplisit.</p>') ?>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <span class="lencana abu"><?= count($semua) ?> kode diperiksa</span>
    <span class="lencana <?= $gabungan ? 'kuning' : 'hijau' ?>"><?= count($gabungan) ?> perlu disamakan</span>
    <span class="lencana hijau"><?= count($semua) - count($gabungan) ?> sudah sama</span>
  </div>
</div>

<div class="panel">
  <?php if ($gabungan === []): ?>
  <p class="kecil-teks" style="margin:0">Tidak ada kode bermasalah: harga satuan semua pekerjaan berkode sama sudah seragam dan sama dengan kalkulasi komponennya. Harga siap dipakai di <a href="<?= base_url('rencana-belanja') ?>">Rencana Belanja</a>.</p>
  <?php else: ?>
  <div class="chip-saring" role="group" aria-label="Saring masalah harga" style="margin-bottom:10px">
    <button type="button" class="aktif" data-saring-validasi="semua">Semua (<?= count($gabungan) ?>)</button>
    <button type="button" data-saring-validasi="antar">Beda antar pekerjaan (<?= count($bedaAntar) ?>)</button>
    <button type="button" data-saring-validasi="kalkulasi">Beda kalkulasi (<?= count($bedaKalkulasi) ?>)</button>
  </div>
  <form method="post" action="<?= base_url('validasi-harga/samakan-massal') ?>" id="form-validasi-massal"
        data-konfirmasi-judul="Samakan Harga Terpilih" data-konfirmasi-tombol="Ya, Samakan">
    <?= csrf_field() ?>
    <div style="margin-bottom:10px"><input type="search" id="cari-validasi" placeholder="Cari kode atau analisa…" aria-label="Cari kode atau analisa" style="max-width:360px;width:100%"></div>
    <div class="validasi-bilah" id="bilah-validasi">
      <span id="ringkas-terpilih">Belum ada kode tercentang.</span>
      <span class="validasi-bilah-aksi">
        <button type="button" class="tombol kecil abu" id="pilih-semua-validasi" title="Centang semua kode bermasalah yang tampil"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('centang') ?></span> Pilih Semua</button>
        <button type="button" class="tombol kecil abu" id="kosongkan-validasi" title="Kosongkan centang"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('silang') ?></span> Kosongkan</button>
        <button type="submit" class="tombol kecil" id="samakan-terpilih" disabled title="Samakan kode tercentang ke harga acuan disarankan"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('centang') ?></span> Samakan Terpilih</button>
      </span>
    </div>
    <div class="bungkus-tabel">
      <table class="tf-tabel tabel-validasi">
        <thead><tr>
          <th style="width:36px"><input type="checkbox" id="centang-semua-validasi" aria-label="Centang semua kode yang tampil"></th>
          <th>Kode · Analisa</th>
          <th>Masalah</th>
          <th>Harga Sekarang di Pekerjaan</th>
          <th>Harga Acuan Disarankan</th>
          <th>Selisih bila Disamakan</th>
          <th>Aksi</th>
        </tr></thead>
        <tbody>
        <?php $formLain = []; ?>
        <?php foreach ($gabungan as $v): ?>
          <?php
          $sumberLabel = $v['acuan_sumber'] === 'kalkulasi' ? 'kalkulasi komponen' : 'harga terbanyak (tanpa kalkulasi)';
          $jenis = trim(($v['beda_antar'] ? 'antar ' : '') . ($v['beda_kalkulasi'] ? 'kalkulasi' : ''));
          ?>
          <tr data-jenis="<?= esc($jenis, 'attr') ?>">
            <td><input type="checkbox" name="kode[]" value="<?= esc($v['kode'], 'attr') ?>" class="centang-validasi"
                       data-terdampak="<?= (int) $v['terdampak'] ?>" data-selisih="<?= esc((string) round((float) $v['selisih_nilai'], 2), 'attr') ?>"
                       aria-label="Centang kode <?= esc($v['kode'], 'attr') ?>"></td>
            <td><strong><?= esc($v['kode']) ?></strong><br><span class="kecil-teks"><?= esc($v['nama'] ?? '—') ?> (<?= (int) $v['n'] ?> pekerjaan)</span></td>
            <td>
              <?php if ($v['beda_antar']): ?><span class="lencana kuning">Beda antar</span> <?php endif; ?>
              <?php if ($v['beda_kalkulasi']): ?><span class="lencana kuning">Beda kalkulasi</span><?php endif; ?>
            </td>
            <td>
              <?php foreach ($v['harga'] as $h => $n): ?>
                <?php $samaAcuan = abs((float) $h - (float) $v['acuan']) <= 0.01; ?>
                <div class="<?= $samaAcuan ? 'teks-naik' : 'teks-turun' ?>"><?= rp($h) ?> <span class="kecil-teks" style="color:inherit;font-weight:400">× <?= (int) $n ?> pekerjaan<?= $samaAcuan ? ' · sudah acuan' : '' ?></span></div>
              <?php endforeach; ?>
            </td>
            <td>
              <strong><?= rp($v['acuan']) ?></strong><br>
              <span class="kecil-teks"><?= esc($sumberLabel) ?></span>
              <?php if ($v['harga_a'] !== null && $v['harga_a'] > 0 && abs((float) $v['harga_a'] - (float) $v['acuan']) > 0.01): ?>
              <br><span class="kecil-teks">Harsat RAB: <?= rp($v['harga_a']) ?></span>
              <?php endif; ?>
            </td>
            <td>
              <?= (int) $v['terdampak'] ?> pekerjaan berubah<br>
              <span class="<?= $v['selisih_nilai'] > 0.5 ? 'teks-naik' : ($v['selisih_nilai'] < -0.5 ? 'teks-turun' : 'kecil-teks') ?>">
                nilai <?= $v['selisih_nilai'] > 0.5 ? 'naik' : ($v['selisih_nilai'] < -0.5 ? 'turun' : 'tetap') ?> <?= rp(abs((float) $v['selisih_nilai'])) ?>
              </span>
            </td>
            <td style="white-space:nowrap">
              <button type="button" class="tombol kecil samakan-satu" title="Samakan kode ini ke <?= esc(rp($v['acuan']), 'attr') ?> (<?= esc($sumberLabel, 'attr') ?>)"
                      aria-label="Samakan <?= esc($v['kode'], 'attr') ?> ke harga acuan"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('centang') ?></span> Samakan</button>
              <?php
              // Menu harga lain: nilai pekerjaan lain (termasuk 0,
              // berkonfirmasi eksplisit) di luar acuan disarankan.
              $pilihanLain = [];
              foreach ($v['harga'] as $h => $n) {
                  if (abs((float) $h - (float) $v['acuan']) > 0.01) {
                      $pilihanLain[] = (float) $h;
                  }
              }
              ?>
              <?php if ($pilihanLain !== []): ?>
              <details class="validasi-lain">
                <summary class="tombol kecil abu" title="Samakan ke harga lain yang sudah dipakai pekerjaan">Harga Lain</summary>
                <div class="validasi-lain-isi">
                  <?php foreach ($pilihanLain as $h): ?>
                    <?php $fid = 'form-lain-' . count($formLain); $formLain[] = [$fid, $v['kode'], $h]; ?>
                    <button type="submit" form="<?= $fid ?>" class="tombol kecil abu" title="Samakan semua pekerjaan berkode <?= esc($v['kode'], 'attr') ?> ke <?= esc(rp($h), 'attr') ?>"><?= rp($h) ?></button>
                  <?php endforeach; ?>
                </div>
              </details>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="kecil-teks" style="margin-bottom:0">Harga sekarang berwarna merah menyimpang dari acuan; hijau sudah sama dengan acuan. Selisih nilai = (acuan − harga sekarang) × volume pekerjaan yang berubah. Harga berjalan BA Revisi yang disahkan tidak disentuh.</p>
  </form>
  <?php foreach ($formLain as [$fid, $kodeLain, $hargaLain]): ?>
  <form method="post" action="<?= base_url('validasi-harga/samakan-pekerjaan') ?>" id="<?= $fid ?>"
        data-konfirmasi="<?= $hargaLain <= 0
            ? 'Samakan harga satuan SEMUA pekerjaan berkode ' . esc($kodeLain, 'attr') . ' ke Rp 0? Nilai pekerjaan berkode itu menjadi nol.'
            : 'Samakan harga satuan semua pekerjaan berkode ' . esc($kodeLain, 'attr') . ' ke ' . esc(rp($hargaLain), 'attr') . '?' ?>"
        data-konfirmasi-judul="Samakan ke Harga Lain" data-konfirmasi-tombol="Ya, Samakan">
    <?= csrf_field() ?>
    <input type="hidden" name="kode" value="<?= esc($kodeLain, 'attr') ?>">
    <input type="hidden" name="harga" value="<?= esc((string) $hargaLain, 'attr') ?>">
  </form>
  <?php endforeach; ?>
  <script>
  (function () {
    var form = document.getElementById('form-validasi-massal');
    if (!form) return;
    var kotak = Array.prototype.slice.call(form.querySelectorAll('.centang-validasi'));
    var ringkas = document.getElementById('ringkas-terpilih');
    var tombol = document.getElementById('samakan-terpilih');
    var centangSemua = document.getElementById('centang-semua-validasi');
    function rp(n) { return 'Rp ' + Math.round(Math.abs(n)).toLocaleString('id-ID'); }
    function tampil(baris) { return baris && baris.style.display !== 'none'; }
    function segarkan() {
      var terpilih = kotak.filter(function (k) { return k.checked; });
      var pekerjaan = 0, selisih = 0;
      terpilih.forEach(function (k) {
        pekerjaan += parseInt(k.dataset.terdampak || '0', 10);
        selisih += parseFloat(k.dataset.selisih || '0');
      });
      var arah = selisih > 0.5 ? 'naik' : (selisih < -0.5 ? 'turun' : 'tetap');
      ringkas.textContent = terpilih.length === 0
        ? 'Belum ada kode tercentang.'
        : 'Terpilih: ' + terpilih.length + ' kode · ' + pekerjaan + ' pekerjaan berubah · total selisih nilai ' + arah + ' ' + rp(selisih) + '.';
      tombol.disabled = terpilih.length === 0;
      tombol.innerHTML = tombol.innerHTML.replace(/Samakan Terpilih( \(\d+\))?/, 'Samakan Terpilih' + (terpilih.length ? ' (' + terpilih.length + ')' : ''));
      form.dataset.konfirmasi = 'Samakan ' + terpilih.length + ' kode tercentang ke harga acuan disarankan masing-masing? '
        + pekerjaan + ' pekerjaan berubah, total selisih nilai ' + arah + ' ' + rp(selisih) + '. '
        + 'Kode yang tidak dicentang tidak berubah; harga berjalan BA Revisi yang disahkan tidak disentuh.';
      var terlihat = kotak.filter(function (k) { return tampil(k.closest('tr')); });
      centangSemua.checked = terlihat.length > 0 && terlihat.every(function (k) { return k.checked; });
    }
    kotak.forEach(function (k) { k.addEventListener('change', segarkan); });
    function pilihTampil(nilai) {
      kotak.forEach(function (k) { if (tampil(k.closest('tr'))) k.checked = nilai; });
      segarkan();
    }
    centangSemua.addEventListener('change', function () { pilihTampil(centangSemua.checked); });
    document.getElementById('pilih-semua-validasi').addEventListener('click', function () { pilihTampil(true); });
    document.getElementById('kosongkan-validasi').addEventListener('click', function () {
      kotak.forEach(function (k) { k.checked = false; });
      segarkan();
    });
    // Samakan per baris = jalur massal satu kode (konfirmasi sama).
    form.querySelectorAll('.samakan-satu').forEach(function (btn) {
      btn.addEventListener('click', function () {
        kotak.forEach(function (k) { k.checked = false; });
        btn.closest('tr').querySelector('.centang-validasi').checked = true;
        segarkan();
        form.requestSubmit(tombol);
      });
    });
    // Chip saring jenis masalah + pencarian, satu fungsi saring
    // (baris tersembunyi tidak ikut Pilih Semua).
    var jenisAktif = 'semua';
    var cari = document.getElementById('cari-validasi');
    function saring() {
      var kata = (cari.value || '').trim().toLowerCase();
      form.querySelectorAll('tbody tr[data-jenis]').forEach(function (tr) {
        var cocokJenis = jenisAktif === 'semua' || tr.dataset.jenis.split(' ').indexOf(jenisAktif) >= 0;
        var cocokKata = kata === '' || tr.textContent.toLowerCase().indexOf(kata) >= 0;
        tr.style.display = (cocokJenis && cocokKata) ? '' : 'none';
      });
      segarkan();
    }
    cari.addEventListener('input', saring);
    document.querySelectorAll('[data-saring-validasi]').forEach(function (chip) {
      chip.addEventListener('click', function () {
        document.querySelectorAll('[data-saring-validasi]').forEach(function (c) { c.classList.remove('aktif'); });
        chip.classList.add('aktif');
        jenisAktif = chip.dataset.saringValidasi;
        saring();
      });
    });
    segarkan();
  })();
  </script>
  <?php endif; ?>
</div>
