<?php /* Tab Belum Bernomor di Register SPK — pasang massal per kelompok (Paket 2): satu SPK tujuan + centang baris + konfirmasi bermakna; penjaga server di Spk::prosesPasang. */ ?>
<div class="tab" role="tablist" aria-label="Tab Register SPK">
  <a href="<?= base_url('spk') ?>"<?= ! empty($tab_belum) ? '' : ' class="aktif" aria-current="page"' ?>>Register SPK</a>
  <a href="<?= base_url('spk?tab=belum') ?>"<?= ! empty($tab_belum) ? ' class="aktif" aria-current="page"' : '' ?>>Belum Bernomor<?= isset($jml_belum) ? ' (' . (int) $jml_belum . ')' : (isset($detail) ? ' (' . count($detail) . ')' : '') ?></a>
</div>
<?php $tot = 0; foreach ($detail as $d) { $tot += (float) $d['total']; } ?>
<div class="panel">
<?php if ($detail === []): ?>
  <p style="margin:0"><strong>Tidak ada baris belum bernomor.</strong> Semua rincian barang sudah terhubung ke SPK, jadi tidak ada yang perlu dipasangkan di sini. Baris baru muncul di halaman ini bila rincian barang belum terhubung ke SPK mana pun — saat itu pasangkan ke nomor SPK yang benar sesuai dokumen fisiknya.</p>
  <p class="kecil-teks" style="margin-bottom:0">Periksa daftarnya di <a href="<?= base_url('spk') ?>">Register SPK</a>, atau <a href="<?= base_url('spk/baru') ?>">buat SPK baru</a> bila memang belum ada.</p>
<?php else: ?>
  <p><strong><?= count($detail) ?> baris belum bernomor</strong> senilai <strong><?= rp($tot) ?></strong> — sudah punya barang, qty, dan harga, tetapi <strong>belum terhubung ke SPK mana pun</strong>. Pilih <strong>satu SPK tujuan</strong>, centang barisnya (atau pilih semua hasil saring), lalu pasangkan sekaligus. Bila nomornya belum ada, <a href="<?= base_url('spk/baru') ?>">buat SPK baru</a> dulu.</p>
  <form id="form-pasang-massal" method="post" action="<?= base_url('belum-bernomor/pasang-massal') ?>" data-tanpa-peringatan>
    <?= csrf_field() ?>
    <input type="hidden" name="konfirmasi_gedung" id="konfirmasi-gedung" value="0">
    <div class="bilah-lengket" style="display:flex;flex-wrap:wrap;gap:10px;align-items:end">
      <div class="fm-field" style="min-width:320px;flex:1"><div class="fm-kotak-field">
        <select name="spk_id" id="spk-tujuan" data-select-cari data-placeholder="Ketik nomor / penyedia / paket…">
          <option value="">— pilih SPK tujuan —</option>
          <?php foreach ($spk as $s): ?>
            <?php $label = 'SPK ' . fmtSpk((int) $s['nomor']) . ' · ' . ($s['penyedia'] ?? '—') . ' · ' . ($s['paket'] ?: '—') . ' · ' . ($s['gedung'] ?: 'umum') . ' · ' . rp((float) $s['nilai']); ?>
            <option value="<?= (int) $s['id'] ?>" data-nilai="<?= (float) $s['nilai'] ?>" data-gedung="<?= (int) ($s['gedung_id'] ?? 0) ?>" data-label="<?= esc($label, 'attr') ?>"<?= ! empty($s['alasan_tidak_layak']) ? ' disabled' : '' ?>><?= esc($label) ?><?= ! empty($s['alasan_tidak_layak']) ? ' — tidak bisa: ' . esc($s['alasan_tidak_layak']) : '' ?></option>
          <?php endforeach; ?>
        </select>
        <label class="fm-label" for="spk-tujuan">SPK Tujuan</label>
      </div></div>
      <button type="button" class="tombol abu" id="pilih-semua-belum">Pilih Semua Hasil Saring</button>
      <button type="submit" class="tombol" id="tombol-pasang-massal" disabled>
        <span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('centang') ?></span>
        <span id="label-pasang-massal">Pasang 0 Baris Terpilih</span>
      </button>
    </div>
<?php
$barisBelum = [];
foreach ($detail as $d) {
    $barisBelum[] = ['sel' => [
        ['html' => '<input type="checkbox" class="centang-belum" name="detail_ids[]" value="' . (int) $d['id'] . '" data-total="' . (float) $d['total'] . '" data-gedung="' . (int) ($d['gedung_id'] ?? 0) . '" style="width:auto" aria-label="Pilih baris ' . esc((string) $d['nama'], 'attr') . '">'],
        (string) ($d['kode'] ?: '—'),
        (string) $d['nama'],
        ['teks' => des2((float) $d['qty']), 'angka' => true],
        (string) ($d['satuan'] ?? ''),
        ['teks' => rp($d['harga']), 'angka' => true],
        ['teks' => rp($d['total']), 'angka' => true],
        ['html' => tombol_hapus(base_url('spk/detail-hapus/' . $d['id']), 'Hapus baris belum bernomor ini? Sesudah dihapus, baris tidak bisa dipasangkan ke SPK mana pun.')],
    ]];
}
$barisBelum[] = ['total' => [
    ['html' => '<b>TOTAL BELUM BERNOMOR</b>', 'colspan' => 6, 'gaya' => 'text-align:right'],
    ['html' => '<b>' . rp($tot) . '</b>', 'angka' => true],
    ['teks' => ''],
]];
echo tabel_bantu([
    'cari' => 'Cari baris belum bernomor…',
    'paginasi' => 25,
    'kolom' => [
        ['judul' => ''],
        ['judul' => 'Kode'],
        ['judul' => 'Nama'],
        ['judul' => 'Qty', 'angka' => true],
        ['judul' => 'Satuan'],
        ['judul' => 'Harga', 'angka' => true],
        ['judul' => 'Total', 'angka' => true],
        ['judul' => ''],
    ],
    'baris' => $barisBelum,
]);
?>
  </form>
  <script>
  (function () {
    var form = document.getElementById('form-pasang-massal');
    var tujuan = document.getElementById('spk-tujuan');
    var tombol = document.getElementById('tombol-pasang-massal');
    var label = document.getElementById('label-pasang-massal');
    var rpJs = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };
    var terpilih = function () {
      return Array.prototype.slice.call(form.querySelectorAll('.centang-belum:checked'));
    };
    var segar = function () {
      var n = terpilih().length;
      label.textContent = 'Pasang ' + n + ' Baris Terpilih';
      tombol.disabled = !(n > 0 && tujuan.value);
    };
    form.addEventListener('change', segar);
    document.getElementById('pilih-semua-belum').addEventListener('click', function () {
      form.querySelectorAll('.centang-belum').forEach(function (c) {
        var tr = c.closest('tr');
        if (tr && tr.offsetParent !== null) c.checked = true;
      });
      segar();
    });
    form.addEventListener('submit', function (e) {
      var opt = tujuan.options[tujuan.selectedIndex];
      var rows = terpilih();
      var total = rows.reduce(function (a, c) { return a + Number(c.getAttribute('data-total') || 0); }, 0);
      var nilaiAwal = Number(opt.getAttribute('data-nilai') || 0);
      var gedungTujuan = Number(opt.getAttribute('data-gedung') || 0);
      var beda = rows.filter(function (c) {
        var g = Number(c.getAttribute('data-gedung') || 0);
        return g && gedungTujuan && g !== gedungTujuan;
      }).length;
      var pesan = 'Pasang ' + rows.length + ' baris (' + rpJs(total) + ') ke '
        + opt.getAttribute('data-label') + '?\nNilai SPK berubah dari '
        + rpJs(nilaiAwal) + ' menjadi ' + rpJs(nilaiAwal + total) + '.'
        + (beda ? '\n\nPERHATIAN: ' + beda + ' baris bergedung berbeda dari gedung SPK tujuan — peruntukan baris tidak diubah otomatis.' : '');
      if (!window.confirm(pesan)) { e.preventDefault(); return; }
      document.getElementById('konfirmasi-gedung').value = beda ? '1' : '0';
    });
    segar();
  })();
  </script>
<?php endif; ?>
</div>
