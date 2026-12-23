<?php /* Buku Material: tabel utama gabungan per bahan (Masuk/Keluar/
   Sisa Stok) memakai helper tabel_bantu() dengan baris rincian per
   bahan (sumber masuk per BAST + daftar keluar); form Catat Barang
   Keluar memakai helper form_modal (simpan AJAX ke material/simpan,
   dibuka juga dari tombol ikon per baris bahan) dan baris keluar
   manual bisa diubah lewat modal Ubah Catatan Keluar (AJAX ke
   material/perbarui). Barang masuk tercatat otomatis dari BAST. */ ?>
<?php $fmt = static fn ($n) => des2((float) $n); ?>
<div class="tab" role="tablist" aria-label="Tab Buku Material">
  <a href="<?= base_url('material') ?>"<?= ! empty($tab_sisa) ? '' : ' class="aktif" aria-current="page"' ?>>Buku Material</a>
  <a href="<?= base_url('material?tab=sisa') ?>"<?= ! empty($tab_sisa) ? ' class="aktif" aria-current="page"' : '' ?>>Sisa Bahan</a>
</div>
<?php
// Bilah ringkasan + aksi (Paket Material 2): pekerjaan harian di
// atas, tabel utama langsung terlihat; Kebutuhan/Rekap panel lipat
// di bawah tabel.
$jmlMenipis = 0;
foreach ($gabungan ?? [] as $gRingkas) {
    if (! empty($gRingkas['stok_menipis'])) {
        $jmlMenipis++;
    }
}
$jmlGedungSisa = 0;
foreach ($kebutuhan_gedung ?? [] as $kgRingkas) {
    if (($kgRingkas['persen_sisa'] ?? -1) > 0.0005) {
        $jmlGedungSisa++;
    }
}
?>
<div class="panel">
  <div class="bilah-material">
    <span class="ringkas-material">
      <span class="lencana biru"><?= count($bahan_pilih ?? []) ?> bahan berstok</span>
      <?php if ($jmlMenipis > 0): ?><span class="lencana kuning"><?= $jmlMenipis ?> stok menipis/habis</span><?php endif; ?>
      <?php if ($jmlGedungSisa > 0): ?><span class="lencana abu"><?= $jmlGedungSisa ?> gedung masih bersisa kebutuhan</span><?php endif; ?>
      <?= tombol_info('modal-info-catat-keluar', 'Informasi catat barang keluar') ?>
    </span>
    <?php if (! empty($bahan_pilih)): ?>
    <button type="button" class="tombol" onclick="bukaCatatKeluar()"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('keluar') ?></span> Catat Barang Keluar</button>
    <button type="button" class="tombol abu" onclick="bukaKeluarMassal()" title="Catat keluar banyak bahan sekaligus — gedung tujuan dan tanggal diisi sekali"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('keluar') ?></span> Keluar Massal</button>
    <?php else: ?>
    <span class="kecil-teks">Belum ada bahan yang berstok — periksa di <a href="<?= base_url('dokumen') ?>">Dokumen</a>.</span>
    <?php endif; ?>
    <a class="tombol abu" href="<?= base_url('material/cetak') ?>" target="_blank"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('cetak') ?></span> Cetak Buku Material</a>
  </div>
  <?= modal_info('modal-info-catat-keluar', 'Informasi Catat Barang Keluar', '<p style="margin-top:0;text-align:left">Barang <strong>masuk tercatat otomatis dari BAST</strong> — tanggalnya mengikuti tanggal BAST — jadi di sini Bapak/Ibu hanya mencatat barang <strong>keluar</strong>. Pilih bahan lalu gedung tujuan; kotak penjaga di bawah isian menunjukkan sumber (BAST/SPK), peruntukan gedung, dan stok bahan ini agar tidak salah catat. Pilihan bahan hanya menampilkan bahan yang masih berstok (penerimaan BAST dikurangi yang sudah keluar).</p>') ?>
</div>
<div class="panel" data-bulk-akar x-data="komponenBulk('form-bulk-material','ids-material')">
  <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 10px">
    <form id="form-bulk-material" method="post" action="<?= base_url('material/hapus-massal') ?>" data-konfirmasi-judul="Hapus Baris Buku Material Terpilih" data-konfirmasi-tombol="Ya, Hapus" style="display:inline">
      <?= csrf_field() ?>
      <span id="ids-material"></span>
      <button type="button" class="tombol bahaya-garis" :disabled="terpilih.length === 0" @click="kirim('Hapus {n} baris buku material terpilih? Sisa stok akan berubah.')"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Hapus Terpilih (<span x-text="terpilih.length">0</span>)</button>
    </form>
    <label class="kecil-teks" style="display:inline-flex;gap:6px;align-items:center"><input type="checkbox" title="Pilih semua catatan keluar yang terlihat" @change="pilihSemua($event)"> Pilih semua</label>
  </div>
  <p class="kecil-teks" style="margin:0 0 10px"><strong>Masuk</strong> = penerimaan BAST · <strong>Keluar</strong> = catatan keluar manual · <strong>Sisa Stok</strong> = selisihnya. <strong>Rincian</strong> membuka sumber per BAST + daftar keluar (Ubah/Hapus/centang di sana).</p>
  <?php
  // Tabel utama gabungan per bahan (keputusan Wilda 1 Des 2026) +
  // baris rincian per bahan (pola baris-detail Tabel Standar, sama
  // seperti rincian pekerjaan BOQ Gedung & baris rencana Kurva S).
  $ikonKeluar = '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('keluar') . '</span>';
  $barisGabungan = [];
  foreach ($gabungan ?? [] as $g) {
      $bid = (int) $g['bahan_id'];
      $labelBahan = $g['kode'] . ' — ' . $g['nama'] . ' (' . ($g['satuan'] ?? '') . ')';
      // Tombol ikon Catat Material Keluar per baris bahan: membuka
      // modal Catat yang sama dengan bahan ini terpilih. Nonaktif
      // bila bahan tidak berstok (tidak ada di pilihan form catat).
      $bisaCatat = ! empty($bahan_pilih) && (float) $g['sisa'] > 0.0005;
      $aksi = '<button type="button" class="tombol kecil abu" data-buka-detail="bahan-' . $bid . '" aria-expanded="false" title="Lihat rincian masuk per BAST dan daftar keluar bahan ini">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('mata') . '</span> Rincian</button> '
          . '<button type="button" class="tombol kecil abu" title="Catat Material Keluar" aria-label="Catat Material Keluar" onclick="bukaCatatKeluar(' . $bid . ')"' . ($bisaCatat ? '' : ' disabled') . '>' . $ikonKeluar . ' Keluar</button>';
      // Indeks cari backend: pencarian menemukan baris bahan dari isi
      // rinciannya (nomor BAST/BPB, gedung, keterangan) tanpa
      // mencemari pengurutan & ekspor CSV (pola data-cari-teks).
      $teksCari = [];
      foreach ($g['rincian_masuk'] as $rm) {
          $teksCari[] = 'BAST ' . ($rm['bast_urut'] ?? '') . ' ' . tgl($rm['tanggal'] ?? null);
      }
      foreach ($g['rincian_keluar'] as $rk) {
          $teksCari[] = ($rk['no_bpb'] ?? '') . ' ' . ($rk['gedung_nama'] ?? '') . ' ' . ($rk['keterangan'] ?? '') . ' ' . tgl($rk['tanggal'] ?? null);
      }
      // Lencana stok menipis (13 Des 2026): sisa stok di bawah sisa
      // kebutuhan semua gedung — kuning, atau merah bila stok habis
      // tetapi kebutuhan tersisa masih ada; angka kurang di tooltip.
      $selSisa = ['teks' => $fmt($g['sisa']), 'angka' => true];
      if (! empty($g['stok_menipis'])) {
          $menipis = $g['stok_menipis'];
          $labelMenipis = $menipis['tingkat'] === 'merah' ? 'Stok habis' : 'Stok menipis';
          $selSisa = ['html' => esc($fmt($g['sisa']))
              . ' <span class="lencana ' . $menipis['tingkat'] . '" title="Sisa stok ' . esc($fmt($g['sisa']), 'attr')
              . ' ' . esc((string) ($g['satuan'] ?? ''), 'attr') . ' di bawah sisa kebutuhan semua gedung '
              . esc($fmt($g['sisa_kebutuhan_total'] ?? 0), 'attr') . ' ' . esc((string) ($g['satuan'] ?? ''), 'attr')
              . ' — kurang ' . esc($fmt($menipis['kurang']), 'attr') . ' ' . esc((string) ($g['satuan'] ?? ''), 'attr') . '">'
              . $labelMenipis . ' −' . esc($fmt($menipis['kurang'])) . '</span>', 'angka' => true];
      }
      $barisGabungan[] = ['atribut' => 'data-cari-teks="' . esc(implode(' ', $teksCari), 'attr') . '"', 'sel' => [
          ['teks' => $labelBahan, 'class' => 'potong', 'title' => $labelBahan],
          ['teks' => $fmt($g['masuk']), 'angka' => true],
          ['teks' => $fmt($g['keluar']), 'angka' => true],
          $selSisa,
          ['html' => $aksi],
      ]];
      // Baris rincian: sumber masuk per BAST + daftar keluar (dengan
      // centang Hapus Terpilih dan tombol Ubah/Hapus per catatan).
      $detail = '<div class="detail-pekerjaan">'
          . '<div class="detail-kepala"><strong>Masuk dari BAST</strong> — ' . esc($labelBahan) . '</div>';
      if ($g['rincian_masuk'] !== []) {
          $detail .= '<table class="mini"><tr><th>No. BAST</th><th>Tanggal</th><th>SPK</th><th class="angka">Qty Masuk</th></tr>';
          foreach ($g['rincian_masuk'] as $rm) {
              // No. BAST -> cetak BAST (tab baru). SPK -> modal
              // Kebutuhan Gedung bahan ini (keputusan AMWAL 12 Des
              // 2026, menggantikan tautan cetak pengingat SPK di
              // rincian ini saja): gedung mana saja yang membutuhkan
              // bahan ini, kebutuhannya, distribusinya, sisanya.
              $teksBast = 'BAST ' . esc((string) ($rm['bast_urut'] ?? '—'));
              $selBast = ! empty($rm['bast_id'])
                  ? '<a href="' . base_url('dokumen/cetak-bast/' . (int) $rm['bast_id']) . '" target="_blank" rel="noopener" title="Cetak BAST ini (tab baru)">' . $teksBast . '</a>'
                  : $teksBast;
              $teksSpk = 'SPK ' . esc(fmtSpk($rm['spk_nomor'] ?? 0)) . ' · kebutuhan';
              $selSpk = '<button type="button" class="tautan-pekerjaan" onclick="bukaInfoPanel(event,\'modal-kebutuhan-gedung-' . $bid . '\')" title="Lihat kebutuhan gedung untuk bahan ini" aria-label="Lihat kebutuhan gedung untuk ' . esc($labelBahan, 'attr') . '">' . $teksSpk . '</button>';
              $detail .= '<tr><td>' . $selBast . '</td>'
                  . '<td>' . esc(tgl($rm['tanggal'] ?? null)) . '</td>'
                  . '<td>' . $selSpk . '</td>'
                  . '<td class="angka">' . esc($fmt($rm['qty'])) . '</td></tr>';
          }
          $detail .= '</table>';
      } else {
          $detail .= '<p class="kecil-teks" style="margin:0">Belum ada penerimaan BAST untuk bahan ini.</p>';
      }
      $detail .= '<div class="detail-kepala" style="margin-top:10px"><strong>Keluar</strong></div>';
      if ($g['rincian_keluar'] !== []) {
          $detail .= '<table class="mini"><tr><th></th><th>Tanggal</th><th>No. BPB</th><th>Gedung Tujuan</th><th class="angka">Qty</th><th>Keterangan</th><th>Aksi</th></tr>';
          foreach ($g['rincian_keluar'] as $rk) {
              $detail .= '<tr>'
                  . '<td><input type="checkbox" data-pilih value="' . (int) $rk['id'] . '" x-model="terpilih"></td>'
                  . '<td>' . esc(tgl($rk['tanggal'] ?? null)) . '</td>'
                  . '<td>' . esc((string) ($rk['no_bpb'] ?? '')) . '</td>'
                  . '<td>' . esc((string) ($rk['gedung_nama'] ?? '—')) . '</td>'
                  . '<td class="angka">' . esc($fmt($rk['keluar'])) . '</td>'
                  . '<td>' . esc((string) ($rk['keterangan'] ?? '')) . '</td>'
                  . '<td><button type="button" class="tombol kecil abu" onclick="bukaUbahMaterial(this)"'
                  . ' data-id="' . (int) $rk['id'] . '"'
                  . ' data-tanggal="' . esc((string) ($rk['tanggal'] ?? ''), 'attr') . '"'
                  . ' data-no_bpb="' . esc((string) ($rk['no_bpb'] ?? ''), 'attr') . '"'
                  . ' data-gedung_id="' . esc((string) ($rk['gedung_id'] ?? ''), 'attr') . '"'
                  . ' data-bahan_id="' . (int) $rk['bahan_id'] . '"'
                  . ' data-keluar="' . esc(polos($rk['keluar'], 3), 'attr') . '"'
                  . ' data-keterangan="' . esc((string) ($rk['keterangan'] ?? ''), 'attr') . '">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('pensil') . '</span> Ubah</button> '
                  . tombol_hapus(base_url('material/hapus/' . $rk['id']), 'Hapus baris ini?') . '</td>'
                  . '</tr>';
          }
          $detail .= '</table>';
      } else {
          $detail .= '<p class="kecil-teks" style="margin:0">Belum ada catatan keluar untuk bahan ini.</p>';
      }
      $detail .= '</div>';
      $barisGabungan[] = ['class' => 'baris-detail', 'atribut' => 'data-detail="bahan-' . $bid . '"', 'sel' => [
          ['html' => $detail, 'colspan' => 5],
      ]];
  }
  if (empty($gabungan)) {
      $barisGabungan[] = ['sel' => [['teks' => 'Belum ada catatan — catatan masuk muncul otomatis sesudah ada BAST, catatan keluar dicatat dari form di atas.', 'colspan' => 5]]];
  }
  echo tabel_bantu([
      'cari' => empty($gabungan) ? false : 'Cari bahan / BAST / BPB…',
      'paginasi' => 10,
      'class' => 'satu-baris',
      'kolom' => [
          ['judul' => 'Bahan'],
          ['judul' => 'Masuk', 'angka' => true],
          ['judul' => 'Keluar', 'angka' => true],
          ['judul' => 'Sisa Stok', 'angka' => true],
          ['judul' => ''],
      ],
      'baris' => $barisGabungan,
  ]);
  ?>
</div>
<?= $this->include('material/_modal_kebutuhan_gedung') ?>
<details class="panel panel-lipat" data-lipat-id="material-kebutuhan-bahan-per-gedung-v2">
  <summary>Kebutuhan Bahan per Gedung <span class="kecil-teks">(<?= count($kebutuhan_gedung ?? []) ?> gedung)</span><?= tombol_info('modal-info-kebutuhan-per-gedung', 'Informasi kebutuhan bahan per gedung') ?></summary>
  <?php if (! empty($semua_kebutuhan_gedung)): ?>
  <form method="get" action="<?= base_url('material') ?>" style="margin:0 0 10px">
    <label>Saring gedung
      <select name="f_gedung" onchange="this.form.submit()">
        <option value="0"<?= ($f_gedung ?? 0) === 0 ? ' selected' : '' ?>>— semua gedung —</option>
        <?php foreach ($semua_kebutuhan_gedung as $kg): ?>
        <option value="<?= (int) $kg['gedung']['id'] ?>"<?= ($f_gedung ?? 0) === (int) $kg['gedung']['id'] ? ' selected' : '' ?>><?= esc($kg['gedung']['nama']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </form>
  <?php endif; ?>
  <?php if (! empty($kebutuhan_gedung)): ?>
  <?php
  // Sudah Keluar/Sisa Kebutuhan hanya tampil bila sudah ada catatan
  // keluar; sebelum itu Sisa sama persis dengan Kebutuhan (duplikat).
  $adaKeluar = false;
  foreach ($kebutuhan_gedung as $kg) {
      foreach ($kg['baris'] as $r) {
          $adaKeluar = $adaKeluar || (float) $r['keluar'] != 0.0;
      }
  }
  $barisKebutuhan = [];
  foreach ($kebutuhan_gedung as $kg) {
      $judulGrup = '<strong>' . esc($kg['gedung']['nama']) . '</strong>'
          . (($kg['persen_sisa'] ?? -1) >= 0 ? ' <span class="kecil-teks">· sisa kebutuhan ' . persen((float) $kg['persen_sisa']) . '%</span>' : '');
      $barisKebutuhan[] = ['grup_html' => $judulGrup];
      foreach ($kg['baris'] as $r) {
          $selKebutuhan = [
              $r['kode'] . ' — ' . $r['nama'] . ' (' . ($r['satuan'] ?? '') . ')',
              ['teks' => $fmt($r['butuh']), 'angka' => true],
          ];
          if ($adaKeluar) {
              $selKebutuhan[] = ['teks' => $fmt($r['keluar']), 'angka' => true];
              $selKebutuhan[] = ['teks' => $fmt($r['sisa']), 'angka' => true];
          }
          if (! empty($bahan_pilih)) {
              $stokBaris = (float) ($stok_bahan[(int) $r['bahan_id']] ?? 0);
              $selKebutuhan[] = ['html' => ((float) $r['sisa'] > 0.0005 && $stokBaris > 0.0005)
                  ? '<button type="button" class="tombol kecil abu" title="Keluar sesuai sisa kebutuhan ' . esc($kg['gedung']['nama'], 'attr') . ' (' . esc($fmt(min((float) $r['sisa'], $stokBaris)), 'attr') . ')" onclick="bukaCatatKeluar(' . (int) $r['bahan_id'] . ',' . (int) $kg['gedung']['id'] . ',' . polos(min((float) $r['sisa'], $stokBaris), 3) . ')"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('keluar') . '</span> Keluar Sisa</button>'
                  : ''];
          }
          $barisKebutuhan[] = [
              'class' => qtyNegatif($r['sisa']) ? 'negatif' : '',
              'sel' => $selKebutuhan,
          ];
      }
  }
  $kolomKebutuhan = [
      ['judul' => 'Bahan'],
      ['judul' => 'Kebutuhan', 'angka' => true],
  ];
  if ($adaKeluar) {
      $kolomKebutuhan[] = ['judul' => 'Sudah Keluar', 'angka' => true];
      $kolomKebutuhan[] = ['judul' => 'Sisa Kebutuhan', 'angka' => true];
  }
  if (! empty($bahan_pilih)) {
      $kolomKebutuhan[] = ['judul' => 'Aksi'];
  }
  echo tabel_bantu([
      'cari' => 'Cari gedung / bahan…',
      'kolom' => $kolomKebutuhan,
      'baris' => $barisKebutuhan,
  ]);
  ?>
  <?php else: ?>
  <p class="kecil-teks" style="margin:0">Belum ada kebutuhan bahan terhitung — kebutuhan berasal dari BOQ pada halaman <a href="<?= base_url('gedung') ?>">Gedung</a>.</p>
  <?php endif; ?>
</details>
<?= modal_info('modal-info-kebutuhan-per-gedung', 'Informasi Kebutuhan Bahan per Gedung', '<p style="margin-top:0;text-align:left">Kebutuhan dihitung dari BOQ tiap gedung (volume × koefisien analisa). Bandingkan dengan yang sudah keluar ke gedung itu sebelum mencatat. Baris merah = keluar ke gedung itu sudah melebihi kebutuhannya (atau bahan itu bukan kebutuhan gedung tersebut). Gedung diurutkan dari persentase sisa kebutuhan terbesar — yang paling belum terpenuhi tampil lebih dulu.</p>') ?>
<?php if (! empty($rekap_gedung)): ?>
<details class="panel panel-lipat" data-lipat-id="material-rekap-gedung-v2">
  <summary>Rekap Keluar per Gedung <span class="kecil-teks">(<?= count($rekap_gedung) ?> baris)</span><?= tombol_info('modal-info-rekap-keluar-gedung', 'Informasi rekap keluar per gedung') ?></summary>
  <?= modal_info('modal-info-rekap-keluar-gedung', 'Informasi Rekap Keluar per Gedung', '<p style="margin-top:0;text-align:left">Hanya dari catatan keluar yang gedung tujuannya diisi — menunjukkan pemakaian tiap gedung, mis. bahan dari satu SPK gabungan yang dipakai masing-masing gedung. Stok utama tetap gabungan se-sekolah (penerimaan BAST dikurangi total keluar).</p>') ?>
  <?php
  $barisRekap = [];
  foreach ($rekap_gedung as $r) {
      $labelRekap = $r['kode'] . ' — ' . $r['nama'] . ' (' . ($r['satuan'] ?? '') . ')';
      // Tombol Detail ikon mata tiap baris (keputusan AMWAL 23 Des
      // 2026): modal catatan keluar bahan itu ke gedung itu —
      // No. Urut, Tanggal, Jlh Keluar, Keterangan.
      $aksiRekap = '<button type="button" class="tombol kecil abu" onclick="bukaInfoPanel(event,\'modal-rekap-gedung-' . (int) $r['gedung_id'] . '-' . (int) $r['bahan_id'] . '\')"'
          . ' title="Detail keluar ' . esc($labelRekap, 'attr') . ' ke ' . esc($r['gedung_nama'], 'attr') . '"'
          . ' aria-label="Detail keluar ' . esc($labelRekap, 'attr') . ' ke ' . esc($r['gedung_nama'], 'attr') . '">'
          . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('mata') . '</span> Detail</button>';
      $barisRekap[] = ['sel' => [
          ['html' => '<strong>' . esc($r['gedung_nama']) . '</strong>'],
          $labelRekap,
          ['teks' => $fmt($r['keluar']), 'angka' => true],
          ['html' => $aksiRekap],
      ]];
  }
  echo tabel_bantu([
      'cari' => 'Cari gedung / bahan…',
      'kolom' => [
          ['judul' => 'Gedung'],
          ['judul' => 'Bahan'],
          ['judul' => 'Sudah Keluar', 'angka' => true],
          ['judul' => 'Aksi'],
      ],
      'baris' => $barisRekap,
  ]);
  ?>
</details>
<?= $this->include('material/_modal_rekap_gedung') ?>
<?php endif; ?>

<?php if (! empty($rekap_non_gedung)): ?>
<details class="panel panel-lipat" data-lipat-id="material-rekap-non-gedung-v2">
  <summary>Rekap Pemakaian Non-Gedung <span class="kecil-teks">(<?= count($rekap_non_gedung) ?> bahan)</span><?= tombol_info('modal-info-rekap-non-gedung', 'Informasi rekap pemakaian non-gedung') ?></summary>
  <?= modal_info('modal-info-rekap-non-gedung', 'Informasi Rekap Pemakaian Non-Gedung', '<p style="margin-top:0;text-align:left">Catatan keluar yang gedung tujuannya dikosongkan (gudang bersama / pemakaian umum, termasuk bahan dari SPK non-gedung). Pemakaian ini tidak punya acuan kebutuhan BOQ — dibatasi stok tersedia. Stok utama tetap gabungan se-sekolah (penerimaan BAST dikurangi total keluar).</p>') ?>
  <?php
  $barisNonGedung = [];
  foreach ($rekap_non_gedung as $r) {
      $labelNonGedung = $r['kode'] . ' — ' . $r['nama'] . ' (' . ($r['satuan'] ?? '') . ')';
      // Tombol Ubah per bahan (keputusan AMWAL 13 Des 2026):
      // membuka modal daftar catatan keluar non-gedung bahan itu;
      // tiap catatan diubah lewat form Ubah Catatan Keluar yang
      // sudah ada (jalur material/perbarui yang sama).
      $aksiNonGedung = '<button type="button" class="tombol kecil abu" onclick="bukaInfoPanel(event,\'modal-non-gedung-' . (int) $r['bahan_id'] . '\')"'
          . ' title="Ubah catatan keluar non-gedung ' . esc($labelNonGedung, 'attr') . '"'
          . ' aria-label="Ubah catatan keluar non-gedung ' . esc($labelNonGedung, 'attr') . '">'
          . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('pensil') . '</span> Ubah</button>';
      $barisNonGedung[] = ['sel' => [
          $labelNonGedung,
          ['teks' => $fmt($r['keluar']), 'angka' => true],
          ['teks' => $fmt($r['stok']), 'angka' => true],
          ['html' => $aksiNonGedung],
      ]];
  }
  echo tabel_bantu([
      'cari' => 'Cari bahan…',
      'kolom' => [
          ['judul' => 'Bahan'],
          ['judul' => 'Sudah Keluar (Non-Gedung)', 'angka' => true],
          ['judul' => 'Stok Tersedia', 'angka' => true],
          ['judul' => 'Aksi'],
      ],
      'baris' => $barisNonGedung,
  ]);
  ?>
</details>
<?= $this->include('material/_modal_non_gedung') ?>
<?php endif; ?>

<details class="zona-bahaya-lipat"><summary>Pengelolaan data — Zona bahaya</summary><div style="margin-top:10px">
    <form method="post" action="<?= base_url('material/kosongkan') ?>" data-konfirmasi="Kosongkan buku material sekolah ini? Semua catatan KELUAR akan dihapus (hapus lunak); catatan masuk dari BAST tidak terpengaruh dan stok kembali sebesar penerimaan BAST." data-konfirmasi-judul="Kosongkan Buku Material" data-konfirmasi-tombol="Ya, Kosongkan" style="display:inline">
      <?= csrf_field() ?>
      <button type="submit" class="tombol bahaya-garis" title="Kosongkan Buku Material"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Kosongkan</button>
    </form>
</div></details>

<?php if (! empty($bahan_pilih)): ?>
<?php
$opsiGedung = ['' => '— gudang bersama / belum ditentukan —'];
foreach ($gedung ?? [] as $g) {
    $opsiGedung[(int) $g['id']] = (string) $g['nama'];
}
$opsiBahan = ['' => '— pilih bahan —'];
foreach ($bahan_pilih as $b) {
    $opsiBahan[(int) $b['id']] = [
        'label' => $b['kode'] . ' — ' . $b['nama'] . ' — sisa ' . des2((float) $b['stok']) . ' ' . ($b['satuan'] ?? ''),
        'data' => ['stok' => (float) $b['stok'], 'satuan' => (string) ($b['satuan'] ?? '')],
    ];
}
?>
<?= form_modal([
    'id' => 'modal-material',
    'judul' => 'Catat Barang Keluar',
    'aksi' => base_url('material/simpan'),
    // Urutan keputusan inti dulu (Paket Material 2):
    // Bahan -> Gedung Tujuan -> Jumlah, administratif menyusul.
    'kolom' => [
        ['nama' => 'bahan_id', 'label' => 'Bahan', 'jenis' => 'pilihan', 'wajib' => true, 'opsi' => $opsiBahan],
        ['nama' => 'gedung_id', 'label' => 'Gedung Tujuan', 'jenis' => 'pilihan', 'opsi' => $opsiGedung, 'petunjuk' => 'Kosong = gudang bersama / non-gedung.'],
        ['nama' => 'keluar', 'label' => 'Jumlah Keluar', 'jenis' => 'angka', 'wajib' => true],
        ['nama' => 'tanggal', 'label' => 'Tanggal', 'jenis' => 'tanggal'],
        ['nama' => 'no_bpb', 'label' => 'No. BPB', 'jenis' => 'teks'],
        ['nama' => 'keterangan', 'label' => 'Keterangan', 'jenis' => 'teks'],
    ],
    'tersembunyi' => ['konfirmasi_penjaga'],
    // Satu kotak penjaga ringkas + label asal tanggal + tombol isi
    // sisa kebutuhan (Paket Material 1+2) — tidak ada lagi baris
    // info/rekomendasi terpisah yang mengulang peringatan sama.
    'catatan_html' => '<div id="rek-catatan" style="margin:12px 0 0"><span class="kecil-teks" id="rek-catatan-teks"></span> '
        . '<button type="button" class="kecil" id="rek-catatan-pakai" hidden>' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('centang') . '</span> Pakai Rekomendasi</button>'
        . '<p class="peringatan-kuning" id="rek-catatan-awas" hidden style="margin:8px 0 0">Tanggal keluar berada di luar bulan masuk bahan ini — tetap boleh disimpan bila memang begitu kejadiannya.</p></div>'
        . '<div style="margin:10px 0 0"><button type="button" class="tombol kecil abu" id="isi-sisa-kebutuhan" hidden></button></div>'
        . '<div class="penjaga-baris" id="penjaga-catatan" hidden style="margin:10px 0 0"></div>',
    'tombol' => ['simpan_teks' => 'Catat', 'hapus' => false],
]) ?>
<?= $this->include('material/_modal_keluar_massal') ?>
<?php endif; ?>

<?php
// Modal Ubah catatan keluar manual: field sama dengan form Catat,
// tetapi pilihan bahan memuat SEMUA bahan aktif (bahan baris yang
// diubah bisa saja sudah tidak berstok karena baris itu sendiri).
$opsiGedungUbah = ['' => '— gudang bersama / belum ditentukan —'];
foreach ($gedung ?? [] as $g) {
    $opsiGedungUbah[(int) $g['id']] = (string) $g['nama'];
}
$opsiBahanUbah = ['' => '— pilih bahan —'];
foreach ($bahan ?? [] as $b) {
    $sisaBahan = (float) ($stok_bahan[(int) $b['id']] ?? 0);
    $opsiBahanUbah[(int) $b['id']] = [
        'label' => $b['kode'] . ' — ' . $b['nama'] . ' — sisa ' . des2($sisaBahan) . ' ' . ($b['satuan'] ?? ''),
        'data' => ['stok' => $sisaBahan, 'satuan' => (string) ($b['satuan'] ?? '')],
    ];
}
?>
<?= form_modal([
    'id' => 'modal-material-ubah',
    'judul' => 'Ubah Catatan Keluar',
    'aksi' => base_url('material/perbarui'),
    'kolom' => [
        ['nama' => 'bahan_id', 'label' => 'Bahan', 'jenis' => 'pilihan', 'wajib' => true, 'opsi' => $opsiBahanUbah],
        ['nama' => 'gedung_id', 'label' => 'Gedung Tujuan', 'jenis' => 'pilihan', 'opsi' => $opsiGedungUbah, 'petunjuk' => 'Kosong = gudang bersama / non-gedung.'],
        ['nama' => 'keluar', 'label' => 'Jumlah Keluar', 'jenis' => 'angka', 'wajib' => true],
        ['nama' => 'tanggal', 'label' => 'Tanggal', 'jenis' => 'tanggal'],
        ['nama' => 'no_bpb', 'label' => 'No. BPB', 'jenis' => 'teks'],
        ['nama' => 'keterangan', 'label' => 'Keterangan', 'jenis' => 'teks'],
    ],
    'catatan_html' => '<p class="kecil-teks" id="info-ubah" hidden style="margin:12px 0 0"></p>'
        . '<div id="rek-ubah" hidden style="margin:8px 0 0"><span class="kecil-teks" id="rek-ubah-teks"></span> '
        . '<button type="button" class="kecil" id="rek-ubah-pakai" hidden>' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('centang') . '</span> Pakai Rekomendasi</button>'
        . '<p class="peringatan-kuning" id="rek-ubah-awas" hidden style="margin:8px 0 0">Tanggal keluar berada di luar bulan masuk bahan ini — tetap boleh disimpan bila memang begitu kejadiannya.</p></div>',
    'tombol' => ['simpan_teks' => 'Simpan', 'simpan_teks_ubah' => 'Simpan', 'hapus' => false],
]) ?>

<script>
// Rekomendasi tanggal keluar sebulan dengan tanggal masuk (BAST
// acuan FIFO dari server): keterangan + tombol Pakai rekomendasi +
// peringatan kuning bila tanggal dipilih di luar bulan masuk.
// Tidak pernah memblokir simpan.
window.pasangRekomendasiKeluar = function (modal, awalan, peta) {
  var kotak = document.getElementById(awalan);
  var teks = document.getElementById(awalan + '-teks');
  var pakai = document.getElementById(awalan + '-pakai');
  var awas = document.getElementById(awalan + '-awas');
  var inpTgl = modal.querySelector('[name="tanggal"]');
  if (!kotak || !teks || !pakai || !awas || !inpTgl) return null;
  var rek = null;
  var fmtTgl = function (iso) {
    var b = String(iso || '').split('-');
    return b.length === 3 ? b[2] + '/' + b[1] + '/' + b[0] : iso;
  };
  // Nilai input tanggal selalu ISO yyyy-mm-dd; tampilan dd/mm/yyyy
  // disinkronkan tanggal.js (rekomendasi server pun ISO).
  var isoDariIsian = function () {
    var v = String(inpTgl.value || '').trim();
    return /^\d{4}-\d{2}-\d{2}$/.test(v) ? v : '';
  };
  var tulisTanggal = function (iso) {
    inpTgl.value = iso;
    inpTgl.dispatchEvent(new Event('input', { bubbles: true }));
    inpTgl.dispatchEvent(new Event('change', { bubbles: true }));
  };
  function periksa() {
    if (!rek) { kotak.hidden = true; return; }
    var iso = isoDariIsian();
    var luar = !iso || iso.slice(0, 7) !== rek.bulan_masuk;
    awas.hidden = !luar;
    pakai.hidden = !(luar && rek.rekomendasi);
  }
  pakai.addEventListener('click', function () {
    if (rek && rek.rekomendasi) {
      tulisTanggal(rek.rekomendasi);
      periksa();
    }
  });
  inpTgl.addEventListener('input', periksa);
  inpTgl.addEventListener('change', periksa);
  // Sama seperti peringatan tanggal terima SPK: periksa ulang
  // sesudah halaman dipulihkan dari cache browser (bfcache).
  window.addEventListener('pageshow', periksa);
  return {
    segarkan: function (bahanId, rekOverride, paksaIsi) {
      rek = rekOverride || (peta || {})[bahanId] || null;
      if (!rek) { kotak.hidden = true; return; }
      var t = 'Rekomendasi: keluar di bulan yang sama dengan masuk (BAST ' + rek.bast_urut + ', ' + fmtTgl(rek.tanggal_masuk) + ')';
      t += rek.rekomendasi
        ? ' — tanggal rekomendasi ' + fmtTgl(rek.rekomendasi) + '.'
        : '. Catatan keluar terakhir sudah melewati bulan itu, jadi tidak ada tanggal rekomendasi yang tidak mendahuluinya.';
      teks.textContent = t;
      kotak.hidden = false;
      if (paksaIsi && rek.rekomendasi) tulisTanggal(rek.rekomendasi);
      periksa();
    },
    periksa: periksa,
    sembunyi: function () { rek = null; kotak.hidden = true; }
  };
};


// Penjaga sumber/peruntukan keluar bahan (keputusan AMWAL 13 Des
// 2026: tetap harus mengetahui sumber/peruntukan gedung supaya
// tidak salah keluar). Dipakai form Catat tunggal DAN Keluar
// Massal: tiap baris menampilkan sumber BAST/SPK FIFO tertua
// tersisa + peruntukan gedungnya; peringatan merah bila gedung
// tujuan bukan peruntukan bahan itu atau jumlah melebihi sisa
// kebutuhan gedung itu (non-gedung: melebihi stok/sisa kebutuhan
// total). Cerminan helper server peringatanPenjagaKeluar() —
// server memeriksa ulang dan mencatat audit bila dikonfirmasi.
window.petaPenjagaMaterial = {
  info: <?= json_encode($peta_info ?? [], JSON_NUMERIC_CHECK) ?>,
  rekomendasi: <?= json_encode($peta_rekomendasi ?? [], JSON_NUMERIC_CHECK) ?>,
  peruntukan: <?= json_encode($peta_peruntukan ?? [], JSON_NUMERIC_CHECK) ?>,
  labelPeruntukan: <?= json_encode($peta_label_peruntukan ?? [], JSON_NUMERIC_CHECK) ?>,
  sisaKebutuhan: <?= json_encode($peta_sisa_kebutuhan ?? [], JSON_NUMERIC_CHECK) ?>
};
window.fmtQtyMaterial = function (n) {
  return Number(n || 0).toLocaleString('id-ID', { maximumFractionDigits: 3 });
};
window.teksSumberBahan = function (bahanId) {
  var rek = window.petaPenjagaMaterial.rekomendasi[bahanId];
  if (!rek) return 'Sumber: belum ada penerimaan BAST untuk bahan ini.';
  var b = String(rek.tanggal_masuk || '').split('-');
  var tgl = b.length === 3 ? b[2] + '/' + b[1] + '/' + b[0] : rek.tanggal_masuk;
  var spk = rek.spk_nomor ? ' — SPK ' + String(rek.spk_nomor).padStart(3, '0') : '';
  return 'Sumber (FIFO tertua tersisa): BAST ' + rek.bast_urut + ' (' + tgl + ')' + spk + '.';
};
window.peringatanKeluarJS = function (bahanId, qty, gedungId, gedungNama, stok, satuan) {
  var peta = window.petaPenjagaMaterial;
  var sat = satuan ? ' ' + satuan : '';
  var fmt = window.fmtQtyMaterial;
  var hasil = [];
  if (!(qty > 0)) return hasil;
  if (gedungId) {
    var e = (peta.info[gedungId] || {})[bahanId];
    if (!e || !(parseFloat(e.butuh) > 0.0005)) {
      hasil.push('Bahan ini BUKAN peruntukan ' + gedungNama + ' menurut kebutuhan BOQ/peruntukan SPK gedung itu — periksa lagi gedung tujuannya.');
    } else if (Math.round((qty - parseFloat(e.sisa)) * 100) > 0) {
      hasil.push('Jumlah keluar ' + fmt(qty) + sat + ' melebihi sisa kebutuhan ' + gedungNama
        + ' (' + fmt(Math.max(0, parseFloat(e.sisa))) + sat + ').');
    }
  } else {
    if (Math.round((qty - stok) * 100) > 0) {
      hasil.push('Jumlah keluar ' + fmt(qty) + sat + ' melebihi stok tersedia ' + fmt(Math.max(0, stok)) + sat + '.');
    }
    var sisaTotal = parseFloat(peta.sisaKebutuhan[bahanId] || 0);
    if (sisaTotal > 0.0005 && Math.round((qty - sisaTotal) * 100) > 0) {
      hasil.push('Jumlah keluar ' + fmt(qty) + sat + ' melebihi sisa kebutuhan total semua gedung (' + fmt(sisaTotal) + sat + ').');
    }
  }
  return hasil;
};
// Render SATU kotak penjaga ringkas (Paket Material 1):
// Sumber / Peruntukan / Stok dalam 3 baris, daftar peruntukan
// penuh di lipatan satu klik, peringatan merah + konfirmasi
// eksplisit + audit server tidak berubah. Mengembalikan peringatan.
window.ringkasanPenjagaTeks = function (bahanId) {
  var peruntukan = window.petaPenjagaMaterial.peruntukan[bahanId] || [];
  return window.teksSumberBahan(bahanId) + ' Peruntukan gedung: '
    + (peruntukan.length ? peruntukan.join(', ') : 'tidak ada gedung yang membutuhkan bahan ini menurut BOQ/peruntukan SPK (pemakaian non-gedung)') + '.';
};
window.renderPenjagaBahan = function (el, bahanId, qty, gedungId, gedungNama, stok, satuan, teksKebutuhan) {
  if (!el) return [];
  if (!bahanId) { el.hidden = true; el.innerHTML = ''; return []; }
  var peruntukan = window.petaPenjagaMaterial.peruntukan[bahanId] || [];
  var peringatan = window.peringatanKeluarJS(bahanId, qty, gedungId, gedungNama, stok, satuan);
  el.innerHTML = '';
  el.classList.add('penjaga-ringkas');
  var baris = function (isiHtml) {
    var p = document.createElement('p');
    p.innerHTML = isiHtml;
    el.appendChild(p);
    return p;
  };
  var escT = function (s) { var d = document.createElement('div'); d.textContent = String(s == null ? '' : s); return d.innerHTML; };
  baris('<strong>Sumber:</strong> ' + escT(window.teksSumberBahan(bahanId).replace(/^Sumber \(FIFO tertua tersisa\): /, '').replace(/\.$/, ''))
    + ' <span class="kecil-teks">(FIFO tertua tersisa)</span>');
  if (gedungId && peruntukan.indexOf(gedungNama) >= 0) {
    var labelPu = ((window.petaPenjagaMaterial.labelPeruntukan || {})[bahanId] || {})[gedungNama] || '';
    baris('<strong>Peruntukan:</strong> ' + escT(gedungNama) + ' \u2713 termasuk peruntukan bahan ini (' + peruntukan.length + ' gedung)'
      + (labelPu ? ' — ' + escT(labelPu) : '') + '.');
  } else if (gedungId) {
    baris('<strong>Peruntukan:</strong> <span class="lencana merah">Bukan peruntukan ' + escT(gedungNama) + '</span>'
      + (peruntukan.length ? ' Peruntukan bahan ini: ' + peruntukan.length + ' gedung.' : ' Tidak ada gedung yang membutuhkan bahan ini menurut BOQ/peruntukan SPK.'));
  } else if (peruntukan.length) {
    baris('<strong>Peruntukan:</strong> ' + peruntukan.length + ' gedung — tujuan kosong = gudang bersama/non-gedung.');
  } else {
    baris('<strong>Peruntukan:</strong> tidak ada gedung yang membutuhkan bahan ini menurut BOQ/peruntukan SPK (pemakaian non-gedung).');
  }
  baris('<strong>Stok tersedia:</strong> ' + escT(window.fmtQtyMaterial(Math.max(0, stok)) + (satuan ? ' ' + satuan : ''))
    + (teksKebutuhan ? ' · ' + escT(teksKebutuhan) : ''));
  if (peruntukan.length) {
    var lipat = document.createElement('details');
    var ringkas = document.createElement('summary');
    ringkas.textContent = 'daftar peruntukan lengkap (' + peruntukan.length + ' gedung)';
    var isi = document.createElement('p');
    isi.className = 'kecil-teks';
    isi.textContent = peruntukan.join(', ') + '.';
    lipat.appendChild(ringkas);
    lipat.appendChild(isi);
    el.appendChild(lipat);
  }
  peringatan.forEach(function (w) {
    var pAwas = document.createElement('p');
    pAwas.className = 'peringatan-merah';
    pAwas.textContent = w;
    el.appendChild(pAwas);
  });
  el.hidden = false;
  return peringatan;
};
// Konfirmasi eksplisit penjaga lewat modal bersama #mk-ya: simpan
// hanya jalan sesudah pengguna menekan Ya, Tetap Simpan.
window.konfirmasiPenjaga = function (pesan, lanjut) {
  var lapik = document.getElementById('modal-konfirmasi');
  if (!lapik) { lanjut(); return; }
  document.getElementById('mk-judul').textContent = 'Peringatan Penjaga Peruntukan';
  document.getElementById('mk-pesan').textContent = pesan;
  document.getElementById('mk-ya-teks').textContent = 'Ya, Tetap Simpan';
  var btnYa = document.getElementById('mk-ya');
  var btnBatal = document.getElementById('mk-batal');
  btnYa.className = 'mk-tombol utama';
  document.getElementById('mk-ikon').className = 'mk-ikon utama';
  lapik.hidden = false;
  btnBatal.focus();
  var bersih = function () {
    btnYa.removeEventListener('click', ya);
    btnBatal.removeEventListener('click', batal);
  };
  var ya = function () { bersih(); lapik.hidden = true; lanjut(); };
  var batal = function () { bersih(); lapik.hidden = true; };
  btnYa.addEventListener('click', ya);
  btnBatal.addEventListener('click', batal);
};

// Jembatan modal Catat Barang Keluar: urutan Bahan -> Gedung ->
// Jumlah, satu kotak penjaga ringkas, tombol isi sisa kebutuhan,
// dan SATU aturan tanggal bawaan (sama dengan Keluar Massal):
// awal hari ini berlabel asal; begitu bahan dipilih tanggal
// mengikuti rekomendasi bulan masuk bahan itu berlabel asal;
// ubahan manual pengguna tidak ditimpa lagi.
(function () {
  var peta = <?= json_encode($peta_info ?? [], JSON_NUMERIC_CHECK) ?>;
  var modal = document.getElementById('modal-material');
  if (!modal) return;
  var selG = modal.querySelector('select[name="gedung_id"]');
  var selB = modal.querySelector('select[name="bahan_id"]');
  var inpTgl = modal.querySelector('[name="tanggal"]');
  var inpKeluar = modal.querySelector('[name="keluar"]');
  var kotakPenjaga = document.getElementById('penjaga-catatan');
  var btnSisa = document.getElementById('isi-sisa-kebutuhan');
  var asalTeks = document.getElementById('rek-catatan-teks');
  var asalPakai = document.getElementById('rek-catatan-pakai');
  var asalAwas = document.getElementById('rek-catatan-awas');
  if (!selB || !kotakPenjaga) return;
  var fmt = window.fmtQtyMaterial;
  var fmtTgl = function (iso) { var b = String(iso || '').split('-'); return b.length === 3 ? b[2] + '/' + b[1] + '/' + b[0] : iso; };
  var tanggalManual = false;
  var nilaiProgram = '';
  var peringatanCatatan = [];
  var qtySisaKebutuhan = 0;

  function rekBahan() {
    return selB.value ? (window.petaPenjagaMaterial.rekomendasi[selB.value] || null) : null;
  }
  function tulisTanggal(iso) {
    nilaiProgram = iso;
    inpTgl.value = iso;
    inpTgl.dispatchEvent(new Event('input', { bubbles: true }));
    inpTgl.dispatchEvent(new Event('change', { bubbles: true }));
  }
  function segarkanAsalTanggal() {
    if (!asalTeks) return;
    var rek = rekBahan();
    if (!selB.value) {
      asalTeks.textContent = 'Tanggal: hari ini — pilih bahan, tanggal mengikuti rekomendasi bulan masuknya.';
      asalPakai.hidden = true; asalAwas.hidden = true;
      return;
    }
    if (!rek) {
      asalTeks.textContent = 'Tanggal: hari ini (belum ada penerimaan BAST untuk rekomendasi bulan masuk).';
      asalPakai.hidden = true; asalAwas.hidden = true;
      return;
    }
    var iso = String(inpTgl.value || '');
    if (rek.rekomendasi && iso === rek.rekomendasi) {
      asalTeks.textContent = 'Tanggal: rekomendasi bulan masuk BAST ' + rek.bast_urut + ' (' + fmtTgl(rek.tanggal_masuk) + ') — ubah bila kejadiannya lain.';
    } else if (rek.rekomendasi) {
      asalTeks.textContent = 'Tanggal: diubah manual — rekomendasi bulan masuk BAST ' + rek.bast_urut + ': ' + fmtTgl(rek.rekomendasi) + '.';
    } else {
      asalTeks.textContent = 'Tanggal: hari ini — keluar terakhir sudah melewati bulan masuk BAST ' + rek.bast_urut + ', tidak ada rekomendasi yang tidak mendahuluinya.';
    }
    asalPakai.hidden = !(rek.rekomendasi && iso !== rek.rekomendasi);
    asalAwas.hidden = !(/^\d{4}-\d{2}-\d{2}$/.test(iso) && iso.slice(0, 7) !== rek.bulan_masuk);
  }
  if (asalPakai) asalPakai.addEventListener('click', function () {
    var rek = rekBahan();
    if (rek && rek.rekomendasi) { tanggalManual = false; tulisTanggal(rek.rekomendasi); segarkanAsalTanggal(); }
  });
  if (inpTgl) {
    var tandaiManual = function () {
      var iso = String(inpTgl.value || '');
      if (iso && iso !== nilaiProgram) {
        var rek = rekBahan();
        tanggalManual = !(rek && iso === rek.rekomendasi);
      }
      segarkanAsalTanggal();
    };
    inpTgl.addEventListener('input', tandaiManual);
    inpTgl.addEventListener('change', tandaiManual);
  }

  function segarkanPenjagaCatatan() {
    if (!selB.value) {
      kotakPenjaga.hidden = true; peringatanCatatan = [];
      if (btnSisa) btnSisa.hidden = true;
      return;
    }
    var op = selB.options[selB.selectedIndex];
    var stok = parseFloat(op.dataset.stok || '0');
    var satuan = op.dataset.satuan || '';
    var gedungId = selG && selG.value ? selG.value : '';
    var gedungNama = gedungId ? selG.options[selG.selectedIndex].textContent : '';
    var qty = parseFloat(String(inpKeluar ? inpKeluar.value : '').replace(',', '.')) || 0;
    var teksKebutuhan = '';
    var sisaTarget = 0;
    if (gedungId) {
      var e = (peta[gedungId] || {})[selB.value];
      if (e) {
        teksKebutuhan = 'kebutuhan ' + gedungNama + ' ' + fmt(e.butuh) + ' ' + satuan
          + ' · sudah keluar ' + fmt(e.keluar) + ' · sisa kebutuhan ' + fmt(Math.max(0, parseFloat(e.sisa || 0))) + ' ' + satuan;
        sisaTarget = Math.max(0, parseFloat(e.sisa || 0));
      }
    } else {
      sisaTarget = Math.max(0, parseFloat(window.petaPenjagaMaterial.sisaKebutuhan[selB.value] || 0));
      if (sisaTarget > 0.0005) {
        teksKebutuhan = 'sisa kebutuhan total semua gedung ' + fmt(sisaTarget) + ' ' + satuan;
      }
    }
    peringatanCatatan = window.renderPenjagaBahan(kotakPenjaga, selB.value, qty, gedungId, gedungNama, stok, satuan, teksKebutuhan);
    // Keluar Sisa mudah dijangkau dari form ini sendiri (bukan
    // hanya tombol modal Kebutuhan): isi min(sisa kebutuhan, stok).
    qtySisaKebutuhan = Math.min(sisaTarget, Math.max(0, stok));
    if (btnSisa) {
      btnSisa.hidden = !(qtySisaKebutuhan > 0.0005);
      btnSisa.textContent = 'Isi sisa kebutuhan (' + fmt(qtySisaKebutuhan) + (satuan ? ' ' + satuan : '') + ')';
    }
  }
  if (btnSisa) btnSisa.addEventListener('click', function () {
    if (inpKeluar && qtySisaKebutuhan > 0) {
      inpKeluar.value = String(Math.round(qtySisaKebutuhan * 1000) / 1000);
      inpKeluar.dispatchEvent(new Event('input', { bubbles: true }));
      segarkanPenjagaCatatan();
    }
  });
  if (inpKeluar) inpKeluar.addEventListener('input', segarkanPenjagaCatatan);

  function segarkan() {
    if (!selB.value) { segarkanPenjagaCatatan(); segarkanAsalTanggal(); return; }
    var op = selB.options[selB.selectedIndex];
    var stok = parseFloat(op.dataset.stok || '0');
    var saran = stok;
    if (selG && selG.value) {
      var e = (peta[selG.value] || {})[selB.value];
      if (e) saran = Math.min(stok, Math.max(0, parseFloat(e.sisa || 0)));
    }
    if (inpKeluar && saran > 0) {
      inpKeluar.value = String(Math.round(saran * 1000) / 1000);
      inpKeluar.dispatchEvent(new Event('input', { bubbles: true }));
    }
    // Satu aturan tanggal: rekomendasi bulan masuk bahan terpilih,
    // kecuali pengguna sudah mengubah tanggal manual.
    var rek = rekBahan();
    if (rek && rek.rekomendasi && !tanggalManual) tulisTanggal(rek.rekomendasi);
    segarkanPenjagaCatatan();
    segarkanAsalTanggal();
  }
  selB.addEventListener('change', segarkan);
  if (selG) selG.addEventListener('change', segarkan);

  var formCatatan = modal.querySelector('form[data-fm-form]');
  var penjagaDikonfirmasi = false;
  if (formCatatan) {
    formCatatan.addEventListener('submit', function (e) {
      segarkanPenjagaCatatan();
      if (peringatanCatatan.length && !penjagaDikonfirmasi) {
        e.preventDefault();
        e.stopPropagation();
        window.konfirmasiPenjaga(window.ringkasanPenjagaTeks(selB.value) + ' ' + peringatanCatatan.join(' ')
          + ' Tetap simpan catatan keluar ini? Keputusan ini tercatat di Jejak Audit.', function () {
          penjagaDikonfirmasi = true;
          var tersembunyi = formCatatan.querySelector('[name="konfirmasi_penjaga"]');
          if (tersembunyi) tersembunyi.value = '1';
          formCatatan.requestSubmit();
        });
      }
    }, true);
  }

  window.bukaCatatKeluar = function (bahanId, gedungId, qtySisa) {
    penjagaDikonfirmasi = false;
    tanggalManual = false;
    nilaiProgram = <?= json_encode(date('Y-m-d')) ?>;
    var tersembunyiAwal = formCatatan ? formCatatan.querySelector('[name="konfirmasi_penjaga"]') : null;
    if (tersembunyiAwal) tersembunyiAwal.value = '';
    var data = { keluar: 0, tanggal: nilaiProgram, no_bpb: <?= json_encode($no_bpb_baru ?? '1') ?> };
    if (bahanId) data.bahan_id = String(bahanId);
    if (gedungId) data.gedung_id = String(gedungId);
    window.bukaFormModal('modal-material', data);
    if (window.perbaruiSelectCari) {
      modal.querySelectorAll('select[data-select-cari]').forEach(function (sel) { window.perbaruiSelectCari(sel); });
    }
    if (bahanId) segarkan(); else { segarkanPenjagaCatatan(); segarkanAsalTanggal(); }
    if (qtySisa > 0 && inpKeluar) {
      inpKeluar.value = String(qtySisa);
      inpKeluar.dispatchEvent(new Event('input', { bubbles: true }));
      segarkanPenjagaCatatan();
    }
  };
})();


// Jembatan modal Keluar Massal: gedung + tanggal sekali, baris
// bahan dinamis, penjaga sumber/peruntukan + rekomendasi bulan
// masuk per baris, simpan fetch transaksional ke simpan-massal.
(function () {
  var modal = document.getElementById('modal-keluar-massal');
  if (!modal) return;
  var form = document.getElementById('form-keluar-massal');
  var wadah = document.getElementById('baris-keluar-massal');
  var templat = document.getElementById('templat-baris-massal');
  var selG = document.getElementById('massal-gedung');
  var inpTgl = document.getElementById('massal-tanggal');
  var galat = document.getElementById('galat-keluar-massal');
  if (!form || !wadah || !templat) return;

  function qtyBaris(baris) {
    var inp = baris.querySelector('.massal-qty');
    return parseFloat(String(inp ? inp.value : '').replace(',', '.')) || 0;
  }
  // Penjaga + rekomendasi tanggal satu baris; kembalikan peringatan.
  function segarkanBaris(baris) {
    var selB = baris.querySelector('.massal-bahan');
    var kotak = baris.querySelector('.penjaga-baris');
    if (!selB || !kotak) return [];
    var satEl = baris.querySelector('.massal-satuan');
    if (!selB.value) { kotak.hidden = true; kotak.innerHTML = ''; if (satEl) satEl.textContent = ''; return []; }
    var op = selB.options[selB.selectedIndex];
    if (satEl) satEl.textContent = op.dataset.satuan || '';
    var gedungId = selG && selG.value ? selG.value : '';
    var gedungNama = gedungId ? selG.options[selG.selectedIndex].textContent : '';
    var peringatan = window.renderPenjagaBahan(kotak, selB.value, qtyBaris(baris), gedungId, gedungNama,
      parseFloat(op.dataset.stok || '0'), op.dataset.satuan || '');
    // Peringatan kuning saja di kotak baris; rekomendasi tanggal
    // melebur ke label asal tanggal modal (satu aturan Catat/Massal).
    var rek = window.petaPenjagaMaterial.rekomendasi[selB.value];
    if (rek) {
      var iso = String(inpTgl ? inpTgl.value : '');
      if (/^\d{4}-\d{2}-\d{2}$/.test(iso) && iso.slice(0, 7) !== rek.bulan_masuk) {
        var pAwas = document.createElement('p');
        pAwas.className = 'peringatan-kuning';
        pAwas.style.margin = '6px 0 0';
        pAwas.textContent = 'Tanggal keluar berada di luar bulan masuk bahan ini — tetap boleh disimpan bila memang begitu kejadiannya.';
        kotak.appendChild(pAwas);
      }
    }
    // Sederhana (22 Des 2026): kotak penjaga hanya tampil bila ada
    // peringatan merah/kuning; baris aman tetap satu baris bersih.
    if (!peringatan.length && !kotak.querySelector('.peringatan-kuning')) kotak.hidden = true;
    return peringatan;
  }
  // Satu aturan tanggal bawaan (sama dengan Catat tunggal): awal
  // hari ini berlabel asal; bahan pertama yang dipilih mengarahkan
  // tanggal ke rekomendasi bulan masuknya; ubahan manual tidak
  // ditimpa lagi.
  var tanggalManualMassal = false;
  var nilaiProgramMassal = '';
  var asalTeksMassal = document.getElementById('rek-massal-teks');
  var asalPakaiMassal = document.getElementById('rek-massal-pakai');
  var fmtTglMassal = function (iso) { var b = String(iso || '').split('-'); return b.length === 3 ? b[2] + '/' + b[1] + '/' + b[0] : iso; };
  function rekPertamaMassal() {
    var hasil = null;
    wadah.querySelectorAll('.massal-bahan').forEach(function (selB) {
      if (!hasil && selB.value) hasil = window.petaPenjagaMaterial.rekomendasi[selB.value] || null;
    });
    return hasil;
  }
  function tulisTanggalMassal(iso) {
    nilaiProgramMassal = iso;
    if (!inpTgl) return;
    inpTgl.value = iso;
    inpTgl.dispatchEvent(new Event('input', { bubbles: true }));
    inpTgl.dispatchEvent(new Event('change', { bubbles: true }));
  }
  function segarkanAsalMassal() {
    if (!asalTeksMassal) return;
    var rek = rekPertamaMassal();
    var adaBahan = false;
    wadah.querySelectorAll('.massal-bahan').forEach(function (selB) { if (selB.value) adaBahan = true; });
    if (!adaBahan) {
      asalTeksMassal.textContent = 'Tanggal: hari ini — pilih bahan pertama, tanggal mengikuti rekomendasi bulan masuknya.';
      if (asalPakaiMassal) asalPakaiMassal.hidden = true;
      return;
    }
    if (!rek) {
      asalTeksMassal.textContent = 'Tanggal: hari ini (bahan pertama belum ada penerimaan BAST untuk rekomendasi).';
      if (asalPakaiMassal) asalPakaiMassal.hidden = true;
      return;
    }
    var iso = String(inpTgl ? inpTgl.value : '');
    if (rek.rekomendasi && iso === rek.rekomendasi) {
      asalTeksMassal.textContent = 'Tanggal: rekomendasi bulan masuk BAST ' + rek.bast_urut + ' (' + fmtTglMassal(rek.tanggal_masuk) + ') bahan pertama — ubah bila kejadiannya lain.';
    } else if (rek.rekomendasi) {
      asalTeksMassal.textContent = 'Tanggal: diubah manual — rekomendasi bulan masuk BAST ' + rek.bast_urut + ': ' + fmtTglMassal(rek.rekomendasi) + '.';
    } else {
      asalTeksMassal.textContent = 'Tanggal: hari ini — tidak ada rekomendasi bulan masuk untuk bahan pertama.';
    }
    if (asalPakaiMassal) asalPakaiMassal.hidden = !(rek.rekomendasi && iso !== rek.rekomendasi);
  }
  if (asalPakaiMassal) asalPakaiMassal.addEventListener('click', function () {
    var rek = rekPertamaMassal();
    if (rek && rek.rekomendasi) { tanggalManualMassal = false; tulisTanggalMassal(rek.rekomendasi); segarkanSemua(); }
  });
  function segarkanSemua() {
    var rekAwal = rekPertamaMassal();
    if (rekAwal && rekAwal.rekomendasi && !tanggalManualMassal
        && String(inpTgl ? inpTgl.value : '') !== rekAwal.rekomendasi) {
      tulisTanggalMassal(rekAwal.rekomendasi);
    }
    var semua = [];
    wadah.querySelectorAll('.baris-massal').forEach(function (baris, i) {
      segarkanBaris(baris).forEach(function (w) {
        var selB = baris.querySelector('.massal-bahan');
        var label = selB && selB.value ? selB.options[selB.selectedIndex].textContent : '';
        semua.push('Baris ' + (i + 1) + (label ? ' (' + label + ')' : '') + ': ' + w
          + (selB && selB.value ? ' ' + window.ringkasanPenjagaTeks(selB.value) : ''));
      });
    });
    segarkanAsalMassal();
    return semua;
  }
  function tambahBaris() {
    var frag = templat.content.cloneNode(true);
    wadah.appendChild(frag);
    var baris = wadah.querySelectorAll('.baris-massal');
    var baru = baris[baris.length - 1];
    baru.querySelector('.massal-bahan').addEventListener('change', function () { segarkanSemua(); });
    baru.querySelector('.massal-qty').addEventListener('input', function () { segarkanBaris(baru); });
    baru.querySelector('.massal-hapus-baris').addEventListener('click', function () {
      if (wadah.querySelectorAll('.baris-massal').length > 1) baru.remove();
      else {
        baru.querySelector('.massal-bahan').value = '';
        baru.querySelector('.massal-qty').value = '';
        var satReset = baru.querySelector('.massal-satuan'); if (satReset) satReset.textContent = '';
        segarkanSemua();
      }
    });
    return baru;
  }
  document.getElementById('tambah-baris-massal').addEventListener('click', function () {
    var baru = tambahBaris();
    baru.querySelector('.massal-bahan').focus();
  });
  if (selG) selG.addEventListener('change', segarkanSemua);
  if (inpTgl) {
    var tandaiManualMassal = function () {
      var iso = String(inpTgl.value || '');
      if (iso && iso !== nilaiProgramMassal) {
        var rek = rekPertamaMassal();
        tanggalManualMassal = !(rek && iso === rek.rekomendasi);
      }
      segarkanSemua();
    };
    inpTgl.addEventListener('input', tandaiManualMassal);
    inpTgl.addEventListener('change', tandaiManualMassal);
  }
  window.bukaKeluarMassal = function () {
    tanggalManualMassal = false;
    var kini = new Date();
    var isoKini = kini.getFullYear() + '-' + String(kini.getMonth() + 1).padStart(2, '0') + '-' + String(kini.getDate()).padStart(2, '0');
    nilaiProgramMassal = isoKini;
    if (inpTgl) inpTgl.value = isoKini;
    wadah.innerHTML = '';
    var ketBersama = document.getElementById('massal-keterangan');
    if (ketBersama) ketBersama.value = '';
    tambahBaris();
    tambahBaris();
    galat.hidden = true;
    var tersembunyi = form.querySelector('[name="konfirmasi_penjaga"]');
    if (tersembunyi) tersembunyi.value = '';
    modal.hidden = false;
    if (window.inisiasiTanggal) window.inisiasiTanggal(modal);
    segarkanSemua();
  };
  var mengirim = false;
  function kirimMassal() {
    if (mengirim) return;
    mengirim = true;
    var btn = document.getElementById('simpan-keluar-massal');
    if (btn) btn.disabled = true;
    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (r) {
      var ct = r.headers.get('content-type') || '';
      if (ct.indexOf('application/json') >= 0) return r.json();
      return { ok: true, pesan: '' };
    }).then(function (j) {
      mengirim = false;
      if (btn) btn.disabled = false;
      if (j && j.ok) {
        modal.hidden = true;
        if (window.tampilToast && j.pesan) window.tampilToast(j.pesan, 'sukses');
        setTimeout(function () { location.reload(); }, j.pesan ? 500 : 0);
      } else {
        galat.textContent = (j && j.pesan) || 'Gagal menyimpan.';
        galat.hidden = false;
      }
    }).catch(function () {
      mengirim = false;
      if (btn) btn.disabled = false;
      galat.textContent = 'Gagal menghubungi server.';
      galat.hidden = false;
    });
  }
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var peringatan = segarkanSemua();
    var tersembunyi = form.querySelector('[name="konfirmasi_penjaga"]');
    if (peringatan.length && !(tersembunyi && tersembunyi.value === '1')) {
      window.konfirmasiPenjaga(peringatan.join(' ')
        + ' Tetap simpan semua baris ini? Keputusan ini tercatat di Jejak Audit.', function () {
        if (tersembunyi) tersembunyi.value = '1';
        kirimMassal();
      });
      return;
    }
    kirimMassal();
  });
})();

// Jembatan modal Ubah Catatan Keluar: mengisi form_modal dari data
// baris pada tombol Ubah dan menampilkan stok yang tersedia untuk
// baris itu (sisa stok bahan + jumlah keluar baris ini saat ini bila
// bahan tidak diganti).
(function () {
  var modal = document.getElementById('modal-material-ubah');
  if (!modal) return;
  var selB = modal.querySelector('select[name="bahan_id"]');
  var info = document.getElementById('info-ubah');
  if (!selB || !info) return;
  var rekUbah = window.pasangRekomendasiKeluar(modal, 'rek-ubah', <?= json_encode($peta_rekomendasi ?? [], JSON_NUMERIC_CHECK) ?>);
  var petaRekUbah = <?= json_encode($peta_rekomendasi_ubah ?? [], JSON_NUMERIC_CHECK) ?>;
  var fmt = function (n) { return Number(n || 0).toLocaleString('id-ID', { maximumFractionDigits: 3 }); };
  var bahanLama = '';
  var keluarLama = 0;
  function segarkanUbah() {
    if (!selB.value) { info.hidden = true; return; }
    var op = selB.options[selB.selectedIndex];
    var stok = parseFloat(op.dataset.stok || '0');
    var satuan = op.dataset.satuan || '';
    if (selB.value === bahanLama) {
      info.textContent = 'Stok tersedia untuk baris ini: ' + fmt(stok + keluarLama) + ' ' + satuan
        + ' (sisa stok sekarang ' + fmt(stok) + ' + jumlah keluar baris ini ' + fmt(keluarLama) + ').'
        + ' Jumlah keluar baru tidak boleh membuat sisa stok negatif pada tanggalnya.';
    } else {
      info.textContent = 'Stok tersedia bahan ini: ' + fmt(stok) + ' ' + satuan
        + ' (penerimaan BAST dikurangi yang sudah keluar).'
        + ' Jumlah keluar baru tidak boleh membuat sisa stok negatif pada tanggalnya.';
    }
    info.hidden = false;
  }
  selB.addEventListener('change', segarkanUbah);
  selB.addEventListener('change', function () {
    // Bahan diganti: rekomendasi bahan baru dan tanggal diisi awal
    // rekomendasinya; bahan sama: cukup periksa tanggal yang ada.
    if (rekUbah) rekUbah.segarkan(selB.value, null, selB.value !== bahanLama);
  });
  window.bukaUbahMaterial = function (btn) {
    var d = btn.dataset;
    bahanLama = d.bahan_id || '';
    keluarLama = parseFloat(d.keluar || '0');
    window.bukaFormModal('modal-material-ubah', {
      id: d.id, tanggal: d.tanggal, no_bpb: d.no_bpb, gedung_id: d.gedung_id,
      bahan_id: d.bahan_id, keluar: d.keluar, keterangan: d.keterangan
    });
    if (window.perbaruiSelectCari) {
      modal.querySelectorAll('select[data-select-cari]').forEach(function (sel) { window.perbaruiSelectCari(sel); });
    }
    segarkanUbah();
    if (rekUbah) rekUbah.segarkan(d.bahan_id, petaRekUbah[d.id] || null, false);
  };
})();

// Buka/tutup baris rincian per bahan (baris-detail) pada tabel
// gabungan — pola yang sama dengan rincian pekerjaan BOQ Gedung &
// baris rencana Kurva S: kelas 'terbuka' dibaca paginasi.js saat
// menggambar ulang (paginasi/pencarian/pengurutan), jadi keadaan
// terbuka bertahan selama baris pemiliknya terlihat.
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
