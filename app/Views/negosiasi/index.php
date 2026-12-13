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
  <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
    <form id="form-bulk-nego" method="post" action="<?= base_url('negosiasi/hapus-massal') ?>" data-konfirmasi-judul="Hapus Hasil Negosiasi Terpilih" data-konfirmasi-tombol="Ya, Hapus" style="display:inline">
      <?= csrf_field() ?>
      <span id="ids-nego"></span>
      <button type="button" class="tombol bahaya-garis" :disabled="terpilih.length === 0" @click="kirim('Hapus hasil negosiasi {n} bahan terpilih?')"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Hapus Terpilih (<span x-text="terpilih.length">0</span>)</button>
    </form>
    <span class="kecil-teks">Centang bahan pada tabel di bawah untuk menghapus hasil negosiasinya.</span>
  </div>
</div>
<div class="panel">
  <p>Negosiasi dilakukan dengan penyedia pemilik <strong>Harga Terpilih</strong> (survei termurah). Harga Penawaran terisi awal dari harga terpilih; isi Harga Negosiasi bila ada kesepakatan lebih rendah. Total dan Hemat dihitung dari qty RAB.</p>
  <p class="kecil-teks">Penyedia default: <?= esc($identitas['penyedia_default_nama'] ?: '— (belum diisi di Pengaturan)') ?></p>
  <form method="post" action="<?= base_url('negosiasi/simpan') ?>">
    <?= csrf_field() ?>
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
        $sel[] = ['html' => '<input type="number" name="penawaran[' . (int) $b['id'] . ']" min="0" step="1" value="' . esc($pen ?? '', 'attr') . '" style="width:120px">', 'angka' => true];
        $sel[] = ['html' => '<input type="number" name="nego[' . (int) $b['id'] . ']" min="0" step="1" value="' . esc($b['nego'] ?? '', 'attr') . '" style="width:120px">', 'angka' => true];
        if ($adaTotPen) $sel[] = ['teks' => $rp($totPen), 'angka' => true];
        if ($adaTotNeg) $sel[] = ['teks' => $rp($totNeg), 'angka' => true];
        if ($adaHemat) $sel[] = ['teks' => ($totPen !== null && $totNeg !== null) ? $rp($totPen - $totNeg) : '—', 'angka' => true];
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
    <div class="aksi md:col-span-2"><button type="submit"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('simpan') ?></span> Simpan Negosiasi</button></div>
  </form>
  <div class="zona-bahaya" style="padding:10px 12px;border-radius:12px"><strong>Zona bahaya</strong>
    <form method="post" action="<?= base_url('negosiasi/kosongkan') ?>" data-konfirmasi="Kosongkan seluruh hasil negosiasi sekolah ini? Semua baris penawaran & negosiasi akan dihapus (hapus lunak)." data-konfirmasi-judul="Kosongkan Hasil Negosiasi" data-konfirmasi-tombol="Ya, Kosongkan" style="display:inline">
      <?= csrf_field() ?>
      <button type="submit" class="tombol bahaya-garis" title="Kosongkan Hasil Negosiasi"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Kosongkan</button>
    </form>
  </div>
</div>
</div>
