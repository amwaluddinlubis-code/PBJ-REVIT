<?php /* Negosiasi: tabel isian massal (grid) memakai helper tabel_bantu();
   form simpan tetap satu form halaman (bukan modal — seluruh tabel
   adalah permukaan isian). */ ?>
<div class="tab" role="tablist" aria-label="Tab Survei dan Negosiasi Harga">
  <a href="<?= base_url('survei') ?>">Survei Harga</a>
  <a href="<?= base_url('survei?tab=negosiasi') ?>" class="aktif" aria-current="page">Negosiasi</a>
</div>
<?php $rp = static fn ($n) => $n === null ? '—' : rp((float) $n); ?>
<div data-bulk-akar x-data="komponenBulk('form-bulk-nego','ids-nego')">
<div class="panel">
  <p>Negosiasi dilakukan dengan penyedia pemilik <strong>Harga Terpilih</strong> (survei termurah). Harga Penawaran terisi awal dari harga terpilih; isi Harga Negosiasi bila ada kesepakatan lebih rendah. Total dan Hemat dihitung dari qty RAB.</p>
  <p class="kecil-teks">Penyedia default: <?= esc($identitas['penyedia_default_nama'] ?: '— (belum diisi di Pengaturan)') ?></p>
  <?php if (($jml_terpilih ?? 0) === 0): ?>
    <p><strong>Belum ada harga terpilih</strong> — negosiasi memakai harga survei termurah, dan Survei Harga belum diisi untuk bahan mana pun.
    <a class="tombol kecil" href="<?= base_url('survei') ?>">Isi Survei Harga Dulu</a></p>
  <?php endif; ?>
  <form method="post" action="<?= base_url('negosiasi/simpan') ?>" id="form-negosiasi" data-grid-kotor>
    <?= csrf_field() ?>
    <div class="bilah-lengket">
      <span class="chip-saring-grup" role="group" aria-label="Saring bahan negosiasi">
        <?php foreach (['semua' => 'Semua', 'terpilih' => 'Ada harga terpilih', 'belum-nego' => 'Belum dinego', 'sudah-nego' => 'Sudah dinego'] as $k => $label): ?>
          <a class="chip-saring<?= ($saring ?? 'semua') === $k ? ' aktif' : '' ?>" href="<?= base_url('survei?tab=negosiasi&saring=' . $k) ?>"><?= $label ?> (<?= (int) ($hitung_saring[$k] ?? 0) ?>)</a>
        <?php endforeach; ?>
      </span>
      <span class="kecil-teks" data-kotor-teks hidden></span>
      <button type="submit" name="lanjut" value="spk" class="tombol abu" title="Simpan lalu lanjut membuat SPK">Simpan &amp; Lanjut Buat SPK</button>
      <button type="submit" class="tombol"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('simpan') ?></span> <span data-simpan-label>Simpan Negosiasi</span></button>
    </div>
    <div style="overflow-x:auto">
    <?php
    // Kolom mati (seluruh baris kosong/nol) tidak ditampilkan: Qty RAB
    // hanya bila ada qty > 0, Harga Terpilih/Total/Hemat hanya bila ada
    // datanya. Kolom isian Penawaran/Negosiasi selalu tampil.
    $adaQty = $adaTerpilih = $adaTotPen = $adaTotNeg = false;
    foreach ($bahan as $b) {
        $adaQty = $adaQty || (float) $b['qty_total'] > 0;
        $adaTerpilih = $adaTerpilih || ($b['terpilih'] ?? null) !== null;
        $adaTotPen = $adaTotPen || ($b['penawaran'] ?? null) !== null;
        $adaTotNeg = $adaTotNeg || (($b['nego'] ?? $b['penawaran'] ?? null) !== null);
    }
    $adaHemat = $adaTotPen && $adaTotNeg;
    $tPen = 0; $tNeg = 0;
    $barisNego = [];
    foreach ($bahan as $b) {
        $qty = (float) $b['qty_total'];
        $pen = $b['penawaran']; $neg = $b['nego'] ?? $pen;
        $totPen = $pen !== null ? $qty * (float) $pen : null;
        $totNeg = $neg !== null ? $qty * (float) $neg : null;
        if ($totPen !== null) $tPen += $totPen;
        if ($totNeg !== null) $tNeg += $totNeg;
        $sel = [
            ['html' => '<input type="checkbox" data-pilih value="' . (int) $b['id'] . '" x-model="terpilih">'],
            (string) $b['kode'],
            (string) $b['nama'],
        ];
        if ($adaQty) $sel[] = ['teks' => des2($qty), 'angka' => true];
        if ($adaTerpilih) $sel[] = ['teks' => $rp($b['terpilih']), 'angka' => true];
        $sel[] = ['html' => '<input type="number" data-penawaran data-qty="' . $qty . '" data-terpilih="' . (int) ($b['terpilih'] ?? 0) . '" name="penawaran[' . (int) $b['id'] . ']" min="0" step="1" value="' . esc($pen ?? '', 'attr') . '" style="width:120px">', 'angka' => true];
        $sel[] = ['html' => '<input type="number" data-nego name="nego[' . (int) $b['id'] . ']" min="0" step="1" value="' . esc($b['nego'] ?? '', 'attr') . '" style="width:120px">', 'angka' => true];
        if ($adaTotPen) $sel[] = ['html' => '<span data-total-penawaran>' . $rp($totPen) . '</span>', 'angka' => true];
        if ($adaTotNeg) $sel[] = ['html' => '<span data-total-nego>' . $rp($totNeg) . '</span>', 'angka' => true];
        if ($adaHemat) $sel[] = ['html' => '<span data-hemat>' . (($totPen !== null && $totNeg !== null) ? $rp($totPen - $totNeg) : '—') . '</span>', 'angka' => true];
        $barisNego[] = ['sel' => $sel];
    }
    $kolomNego = [
        ['judul_html' => '<input type="checkbox" title="Pilih semua bahan" @change="pilihSemua($event)">', 'lebar' => '34px'],
        ['judul' => 'Kode'],
        ['judul' => 'Nama Bahan'],
    ];
    if ($adaQty) $kolomNego[] = ['judul' => 'Qty RAB', 'angka' => true];
    if ($adaTerpilih) $kolomNego[] = ['judul' => 'Harga Terpilih', 'angka' => true];
    $kolomNego[] = ['judul' => 'Harga Penawaran', 'angka' => true];
    $kolomNego[] = ['judul' => 'Harga Negosiasi', 'angka' => true];
    $selTotal = [['teks' => 'TOTAL', 'colspan' => count($kolomNego), 'gaya' => 'text-align:right']];
    if ($adaTotPen) { $kolomNego[] = ['judul' => 'Total Penawaran', 'angka' => true]; $selTotal[] = ['teks' => $rp($tPen), 'angka' => true]; }
    if ($adaTotNeg) { $kolomNego[] = ['judul' => 'Total Negosiasi', 'angka' => true]; $selTotal[] = ['teks' => $rp($tNeg), 'angka' => true]; }
    if ($adaHemat) { $kolomNego[] = ['judul' => 'Hemat', 'angka' => true]; $selTotal[] = ['teks' => $rp($tPen - $tNeg), 'angka' => true]; }
    if ($bahan !== []) {
        $barisNego[] = ['total' => $selTotal];
    } else {
        $barisNego[] = ['sel' => [['teks' => 'Belum ada bahan — bahan berasal dari Master Bahan/BOQ gedung; negosiasi tampil sesudah ada bahan dengan harga terpilih dari survei.', 'colspan' => count($kolomNego)]]];
    }
    echo tabel_bantu([
        'cari' => $bahan === [] ? false : 'Cari bahan…',
        'paginasi' => 25,
        'kolom' => $kolomNego,
        'baris' => $barisNego,
    ]);
    ?>
    </div>
    <div class="aksi md:col-span-2">
      <button type="submit" name="lanjut" value="spk" class="tombol abu">Simpan &amp; Lanjut Buat SPK</button>
      <button type="submit" class="tombol"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('simpan') ?></span> Simpan Negosiasi</button>
    </div>
  </form>
  <script>
  (function () {
    var form = document.getElementById('form-negosiasi');
    if (!form) return;
    var awal = new Map();
    var norm = function (v) { return String(v).replace(/[^0-9]/g, ''); };
    form.querySelectorAll('input').forEach(function (i) { awal.set(i, norm(i.value)); });
    var rpJs = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };
    var kotor = function () {
      var n = 0;
      form.querySelectorAll('input').forEach(function (i) { if (awal.get(i) !== norm(i.value)) n++; });
      form.querySelectorAll('tr').forEach(function (tr) {
        var beda = Array.prototype.some.call(tr.querySelectorAll('input[data-penawaran],input[data-nego]'),
          function (x) { return awal.get(x) !== norm(x.value); });
        tr.classList.toggle('baris-kotor', beda);
      });
      var teks = form.querySelector('[data-kotor-teks]');
      if (teks) { teks.hidden = n === 0; teks.textContent = n + ' isian belum disimpan'; }
      var label = form.querySelector('[data-simpan-label]');
      if (label) label.textContent = n ? ('Simpan Negosiasi (' + n + ' berubah)') : 'Simpan Negosiasi';
      return n;
    };
    var segarBaris = function (tr) {
      if (!tr) return;
      var pen = tr.querySelector('input[data-penawaran]');
      var neg = tr.querySelector('input[data-nego]');
      if (!pen || !neg) return;
      var qty = Number(pen.getAttribute('data-qty') || 0);
      var tawar = pen.value === '' ? Number(pen.getAttribute('data-terpilih') || 0) : Number(pen.value);
      var nego = neg.value === '' ? tawar : Number(neg.value);
      neg.classList.toggle('isian-salah', neg.value !== '' && tawar > 0 && nego > tawar);
      neg.title = neg.classList.contains('isian-salah')
        ? 'Harga nego melebihi penawaran/terpilih — server akan menolak.' : '';
      var set = function (sel, v) { var el = tr.querySelector(sel); if (el) el.textContent = v; };
      set('[data-total-penawaran]', tawar ? rpJs(qty * tawar) : '—');
      set('[data-total-nego]', nego ? rpJs(qty * nego) : '—');
      set('[data-hemat]', (tawar && nego) ? rpJs(qty * (tawar - nego)) : '—');
    };
    form.addEventListener('input', function (e) {
      segarBaris(e.target.closest ? e.target.closest('tr') : null);
      kotor();
    });
    window.addEventListener('beforeunload', function (e) {
      if (kotor() > 0 && !form.dataset.menyimpan) { e.preventDefault(); e.returnValue = ''; }
    });
    form.addEventListener('submit', function () { form.dataset.menyimpan = '1'; });
  })();
  </script>
<details class="zona-bahaya-lipat"><summary>Zona bahaya — Hapus Terpilih &amp; Kosongkan</summary><div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-top:10px"><form id="form-bulk-nego" method="post" action="<?= base_url('negosiasi/hapus-massal') ?>" data-konfirmasi-judul="Hapus Hasil Negosiasi Terpilih" data-konfirmasi-tombol="Ya, Hapus" style="display:inline">
      <?= csrf_field() ?>
      <span id="ids-nego"></span>
      <button type="button" class="tombol bahaya-garis" :disabled="terpilih.length === 0" @click="kirim('Hapus hasil negosiasi {n} bahan terpilih?')"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Hapus Terpilih (<span x-text="terpilih.length">0</span>)</button>
    </form><form method="post" action="<?= base_url('negosiasi/kosongkan') ?>" data-konfirmasi="Kosongkan seluruh hasil negosiasi sekolah ini? Semua baris penawaran & negosiasi akan dihapus (hapus lunak)." data-konfirmasi-judul="Kosongkan Hasil Negosiasi" data-konfirmasi-tombol="Ya, Kosongkan" style="display:inline">
      <?= csrf_field() ?>
      <button type="submit" class="tombol bahaya-garis" title="Kosongkan Hasil Negosiasi"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Kosongkan</button>
    </form></div></details>
</div>
</div>
