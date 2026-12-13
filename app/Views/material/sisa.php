<?php /* Sisa Bahan: dua blok kolom (Paket Material 1) — Pengadaan
   (Qty RAB -> Masuk SPK -> Belum Masuk SPK) vs Gudang (Stok
   BAST - Keluar) agar dua konsep "sisa" tidak tertukar; ringkasan
   status di atas bisa diklik menyaring (mengisi kotak cari tabel,
   paginasi.js yang menyaring). Angka/rumus tidak berubah. */ ?>
<?php $fmt = static fn ($n) => des2((float) $n); ?>
<div class="tab" role="tablist" aria-label="Tab Buku Material">
  <a href="<?= base_url('material') ?>"<?= ! empty($tab_sisa) ? '' : ' class="aktif" aria-current="page"' ?>>Buku Material</a>
  <a href="<?= base_url('material?tab=sisa') ?>"<?= ! empty($tab_sisa) ? ' class="aktif" aria-current="page"' : '' ?>>Sisa Bahan</a>
</div>
<div class="panel">
  <p class="kecil-teks" style="margin-top:0"><strong>Pengadaan</strong> = kebutuhan RAB yang belum masuk SPK; <strong>Gudang</strong> = stok fisik (penerimaan BAST dikurangi keluar).<?= tombol_info('modal-info-sisa-bahan', 'Informasi sisa bahan') ?></p>
  <?= modal_info('modal-info-sisa-bahan', 'Informasi Sisa Bahan', '<p style="margin-top:0;text-align:left">Qty RAB mengikuti kebutuhan analisa gedung didanai (sama seperti Master Bahan); Masuk SPK dari rincian SPK; <strong>Belum Masuk SPK</strong> = Qty RAB dikurangi Masuk SPK (belum dibeli/dikontrakkan, bukan stok). <strong>Stok Gudang</strong> = penerimaan BAST dikurangi catatan keluar di Buku Material (fisik di gudang). Nama bahan membuka Master Bahan tersaring bahan itu; kebutuhan &amp; belanja direncanakan di Rencana Belanja.</p>') ?>
  <?php
  $barisSisa = [];
  $hitungStatus = ['Melebihi RAB' => 0, 'Belum masuk SPK' => 0, 'Sebagian' => 0, 'Sudah penuh' => 0, 'Stok kosong' => 0];
  foreach ($bahan as $b) {
      $sisa = (float) $b['qty_rab'] - (float) $b['masuk_spk'];
      $stok = (float) $b['gudang_masuk'] - (float) $b['gudang_keluar'];
      $status = $sisa < 0 ? 'Melebihi RAB' : (((float) $b['qty_rab'] == 0 && (float) $b['masuk_spk'] == 0) ? 'Tidak ada kebutuhan' : ($sisa == 0 ? 'Sudah penuh' : ($b['masuk_spk'] > 0 ? 'Sebagian' : 'Belum masuk SPK')));
      $kelasStatus = ['Melebihi RAB' => 'merah', 'Sudah penuh' => 'hijau', 'Sebagian' => 'kuning', 'Belum masuk SPK' => 'biru', 'Tidak ada kebutuhan' => 'abu'][$status] ?? 'abu';
      if (isset($hitungStatus[$status])) {
          $hitungStatus[$status]++;
      }
      $stokKosong = $stok <= 0.0005 && (float) $b['qty_rab'] > 0;
      if ($stokKosong) {
          $hitungStatus['Stok kosong']++;
      }
      $barisSisa[] = [
          'class' => $sisa < 0 ? 'negatif' : '',
          // Chip "Stok kosong" menyaring lewat indeks cari ini,
          // tanpa lencana per baris yang mengulang di hampir semua baris.
          'atribut' => $stokKosong ? 'data-cari-teks="Stok kosong"' : '',
          'sel' => [
              (string) $b['kode'],
              ['html' => '<a href="' . base_url('bahan?q=' . urlencode((string) $b['kode'])) . '">' . esc($b['nama']) . '</a>'
                  . (trim((string) ($b['satuan'] ?? '')) !== '' ? '<div class="kecil-teks">' . esc($b['satuan']) . '</div>' : '')],
              ['teks' => $fmt($b['qty_rab']), 'angka' => true],
              ['teks' => $fmt($b['masuk_spk']), 'angka' => true],
              ['teks' => $fmt($sisa), 'angka' => true],
              ['html' => '<span class="lencana ' . $kelasStatus . '" style="font-weight:700;border:1px solid currentColor">' . esc($status) . '</span>'],
              ['teks' => $fmt($stok), 'angka' => true],
          ],
      ];
  }
  ?>
  <div class="chip-saring" id="ringkas-sisa" style="margin:0 0 10px" role="group" aria-label="Ringkasan status sisa bahan — klik untuk menyaring">
    <button type="button" class="aktif" data-saring-sisa="">Semua (<?= count($bahan) ?>)</button>
    <?php foreach ($hitungStatus as $labelStatus => $jmlStatus): if ($jmlStatus > 0): ?>
    <button type="button" data-saring-sisa="<?= esc($labelStatus, 'attr') ?>"><?= esc($labelStatus) ?> (<?= (int) $jmlStatus ?>)</button>
    <?php endif; endforeach; ?>
    <?php if (($jmlSembunyi ?? 0) > 0): ?>
    <?php if (! empty($tampilSemua)): ?>
    <a class="tombol kecil abu" href="<?= base_url('material?tab=sisa') ?>">Sembunyikan tanpa kebutuhan (<?= (int) $jmlSembunyi ?>)</a>
    <?php else: ?>
    <a class="tombol kecil abu" href="<?= base_url('material?tab=sisa&semua=1') ?>">Tampilkan bahan tanpa kebutuhan (<?= (int) $jmlSembunyi ?>)</a>
    <?php endif; ?>
    <?php endif; ?>
  </div>
  <?php
  echo tabel_bantu([
      'cari' => 'Cari bahan…',
      'paginasi' => 10,
      'class' => 'tabel-sisa',
      'kolom' => [
          ['judul' => 'Kode'],
          ['judul' => 'Nama Bahan'],
          ['judul' => 'Pengadaan: Qty RAB', 'angka' => true],
          ['judul' => 'Pengadaan: Masuk SPK', 'angka' => true],
          ['judul' => 'Pengadaan: Belum Masuk SPK', 'angka' => true],
          ['judul' => 'Status'],
          ['judul' => 'Gudang: Stok (BAST − Keluar)', 'angka' => true],
      ],
      'baris' => $barisSisa,
  ]);
  ?>
</div>
<script>
// Ringkasan status Sisa Bahan: klik chip mengisi kotak cari tabel
// dengan teks statusnya — penyaringan/paginasi tetap milik
// paginasi.js (satu mekanisme cari yang sama).
document.querySelectorAll('[data-saring-sisa]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    document.querySelectorAll('[data-saring-sisa]').forEach(function (b) { b.classList.toggle('aktif', b === btn); });
    var kotak = document.querySelector('.cari-tabel input[type="search"]');
    if (kotak) {
      kotak.value = btn.getAttribute('data-saring-sisa') || '';
      kotak.dispatchEvent(new Event('input', { bubbles: true }));
    }
  });
});
</script>
