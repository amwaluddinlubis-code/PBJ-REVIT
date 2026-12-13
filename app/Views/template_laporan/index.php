<details class="panel panel-lipat" data-lipat-id="template-laporan-mesin-laporan-dari-template-excel" open>
  <summary>Mesin Laporan dari Template Excel<?= tombol_info('modal-info-template-laporan', 'Informasi mesin laporan template Excel') ?></summary>

  <p style="margin-bottom:0">
    Unduh template contoh:
    <?php foreach ($jenis as $kode => $j): ?>
      <a class="tombol kecil ekspor" href="<?= base_url('template-laporan/contoh/' . $kode) ?>" title="Unduh template contoh: <?= esc($j['label'], 'attr') ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('unduh') ?></span> <?= esc($j['label']) ?></a>
    <?php endforeach; ?>
    <span class="kecil-teks">— berisi semua penanda katalog, tinggal ditata ulang di Excel.</span>
  </p>
</details>
<?= modal_info('modal-info-template-laporan', 'Informasi Mesin Laporan Template Excel', '<p style="margin-top:0;text-align:left">Mengikuti mesin template SPJ BOSP: buat dokumen/laporan dalam format bebas di Excel dengan menaruh <strong>penanda <code>{{NAMA_PLACEHOLDER}}</code></strong> pada sel, unggah berkasnya di sini, lalu render dari data nyata aplikasi (satu SPK, satu gedung, atau rekap sekolah). Baris contoh yang penandanya berawalan <code>RINCIAN_</code>, <code>TENAGA_</code>, <code>KERJA_</code>, atau <code>REKAP_</code> digandakan otomatis mengikuti jumlah baris data. Render <strong>dibatalkan</strong> bila masih ada penanda yang tidak terisi — dokumen setengah jadi tidak akan terunduh.</p>') ?>

<details class="panel panel-lipat" data-lipat-id="template-laporan-unggah-template">
  <summary>Unggah Template</summary>

  <form method="post" enctype="multipart/form-data" action="<?= base_url('template-laporan/unggah') ?>">
    <?= csrf_field() ?>
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:end">
      <label>Jenis dokumen<br>
        <select name="jenis" required>
          <?php foreach ($jenis as $kode => $j): ?><option value="<?= esc($kode) ?>"><?= esc($j['label']) ?> (konteks: <?= esc($j['konteks']) ?>)</option><?php endforeach; ?>
        </select>
      </label>
      <label>Nama template<br><input type="text" name="nama" placeholder="mis. SPK format dinas kabupaten" style="width:260px"></label>
      <div class="impor-berkas"><span class="impor-label">Berkas .xlsx</span><label class="tombol abu impor-pilih" for="berkas-template"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('impor') ?></span> Pilih Berkas</label><span class="kecil-teks" id="nama-berkas-template">Belum ada berkas dipilih</span><input class="impor-file-sembunyi" id="berkas-template" type="file" name="berkas" accept=".xlsx" required></div>
      <button class="tombol abu" type="submit"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('unggah') ?></span> Unggah Template</button>
    </div>
  </form>
  <script>(function(){var i=document.getElementById('berkas-template'),n=document.getElementById('nama-berkas-template');if(i&&n)i.addEventListener('change',function(){n.textContent=i.files&&i.files[0]?i.files[0].name:'Belum ada berkas dipilih';});})();</script>
</details>

<details class="panel panel-lipat" data-lipat-id="template-laporan-perpustakaan-template">
  <summary>Perpustakaan Template</summary>

  <?php if ($template === []): ?>
    <p class="kecil-teks" style="margin-bottom:0">Belum ada template. Unduh template contoh di atas, tata di Excel, lalu unggah di formulir ini.</p>
  <?php else: ?>
  <?php
  $barisTemplate = [];
  foreach ($template as $t) {
      $terpakai = array_filter(explode(',', (string) ($t['placeholder_terpakai'] ?? '')));
      if ($t['jenis'] === 'spk') {
          $opsiRender = '';
          foreach ($daftar_spk as $s) {
              $opsiRender .= '<option value="' . (int) $s['id'] . '">SPK ' . (int) $s['nomor'] . ' — ' . esc($s['paket'] ?? '') . '</option>';
          }
          $selRender = '<form class="inline" method="get" action="' . base_url('template-laporan/render/' . $t['id']) . '" style="display:flex;gap:6px">'
              . '<select name="spk" data-select-cari data-placeholder="— pilih SPK —" required><option value="">— pilih SPK —</option>' . $opsiRender . '</select>'
              . '<button type="submit" class="tombol kecil ekspor"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('unduh') . '</span> Render Excel</button></form>';
      } elseif ($t['jenis'] === 'gedung') {
          $opsiRender = '';
          foreach ($daftar_gedung as $g) {
              $opsiRender .= '<option value="' . (int) $g['id'] . '">' . esc($g['nama']) . '</option>';
          }
          $selRender = '<form class="inline" method="get" action="' . base_url('template-laporan/render/' . $t['id']) . '" style="display:flex;gap:6px">'
              . '<select name="gedung" data-select-cari data-placeholder="— pilih gedung —" required><option value="">— pilih gedung —</option>' . $opsiRender . '</select>'
              . '<button type="submit" class="tombol kecil ekspor"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('unduh') . '</span> Render Excel</button></form>';
      } else {
          $selRender = '<a class="tombol kecil ekspor" href="' . base_url('template-laporan/render/' . $t['id']) . '"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('unduh') . '</span> Render Excel</a>';
      }
      $barisTemplate[] = ['sel' => [
          (string) ($jenis[$t['jenis']]['label'] ?? $t['jenis']),
          ['html' => '<strong>' . esc($t['nama']) . '</strong><br><span class="kecil-teks">' . esc(tglWaktu($t['created_at'] ?? null)) . '</span>'],
          ['html' => '<span class="kecil-teks">' . count($terpakai) . ' penanda' . ($terpakai ? ': ' . esc(implode(', ', array_slice($terpakai, 0, 6))) . (count($terpakai) > 6 ? ', …' : '') : '') . '</span>'],
          ['html' => '<form class="inline" method="post" action="' . base_url('template-laporan/aktif/' . $t['id']) . '">' . csrf_field() . '<button type="submit" class="tombol kecil abu"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('putar') . '</span> ' . ((int) $t['aktif'] === 1 ? 'Aktif' : 'Nonaktif') . '</button></form>'],
          ['html' => $selRender],
          ['html' => '<a class="tombol kecil ekspor" href="' . base_url('template-laporan/unduh/' . $t['id']) . '"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('unduh') . '</span> Unduh Berkas</a> '
              . '<form class="inline" method="post" action="' . base_url('template-laporan/hapus/' . $t['id']) . '" data-konfirmasi="Hapus template ini dari perpustakaan?">' . csrf_field() . '<button type="submit" class="tombol kecil bahaya-garis"><span class="ikon-tombol" aria-hidden="true">' . ikonSvg('hapus') . '</span> Hapus</button></form>', 'gaya' => 'white-space:nowrap'],
      ]];
  }
  echo tabel_bantu([
      'cari' => 'Cari template…',
      'paginasi' => 10,
      'kolom' => [
          ['judul' => 'Jenis'],
          ['judul' => 'Nama'],
          ['judul' => 'Penanda Terdeteksi'],
          ['judul' => 'Aktif'],
          ['judul' => 'Render dari Data'],
          ['judul' => ''],
      ],
      'baris' => $barisTemplate,
  ]);
  ?>
  <?php endif; ?>
</details>

<?php foreach ($jenis as $kode => $j): ?>
<details class="panel panel-lipat">
  <summary>Katalog Penanda — <?= esc($j['label']) ?> (konteks: <?= esc($j['konteks']) ?>)<?= $kode === 'spk' && ! empty($contoh['spk']) ? ' · contoh nilai dari SPK nyata pertama' : '' ?></summary>
  <div style="max-height:520px;overflow:auto;padding-right:4px">
  <?php foreach ($katalog[$kode] as $grup => $peta): ?>
    <p style="margin:12px 0 4px;position:sticky;top:0;background:var(--ui-surface);padding:4px 0"><strong><?= esc($grup) ?></strong> <span class="kecil-teks">(<?= count($peta) ?> penanda)</span></p>
    <?php
    $barisKatalog = [];
    foreach ($peta as $kunci => $label) {
        // Contoh nilai dari data nyata; ejaan provinsi pada data lama
        // dinormalkan saat tampil saja (data tidak diubah).
        $contohNilai = str_replace('Sumatera Utra', 'Sumatera Utara', (string) ($contoh[$kode][0][$kunci] ?? '—'));
        $barisKatalog[] = ['sel' => [
            ['html' => '<code style="display:inline-block;padding:2px 8px;border:1px solid var(--ui-stroke);border-radius:var(--ui-radius-pill);background:var(--ui-surface);font-size:var(--ui-text-xs);word-break:break-all">{{' . esc($kunci) . '}}</code>'],
            ['teks' => (string) $label, 'gaya' => 'white-space:normal;word-break:break-word'],
            ['teks' => $contohNilai, 'gaya' => 'white-space:normal;word-break:break-word'],
        ]];
    }
    echo tabel_bantu([
        'cari' => false,
        'paginasi' => false,
        'kolom' => [
            ['judul' => 'Penanda', 'lebar' => '260px'],
            ['judul' => 'Keterangan'],
            ['judul' => 'Contoh Nilai', 'lebar' => '34%'],
        ],
        'baris' => $barisKatalog,
    ]);
    ?>
  <?php endforeach; ?>
  <?php foreach ($katalog_berulang[$kode] as $awalan => $peta): ?>
    <p style="margin:12px 0 4px;position:sticky;top:0;background:var(--ui-surface);padding:4px 0"><strong>Baris Berulang — <?= esc($j['berulang'][$awalan] ?? $awalan) ?></strong> <span class="kecil-teks">(<?= count($peta) ?> penanda; tulis pada SATU baris contoh, baris digandakan per data)</span></p>
    <?php
    $barisBerulang = [];
    foreach ($peta as $kunci => $label) {
        $barisBerulang[] = ['sel' => [
            ['html' => '<code style="display:inline-block;padding:2px 8px;border:1px solid var(--ui-stroke);border-radius:var(--ui-radius-pill);background:var(--ui-surface);font-size:var(--ui-text-xs);word-break:break-all">{{' . esc($kunci) . '}}</code>'],
            ['teks' => (string) $label, 'gaya' => 'white-space:normal;word-break:break-word'],
        ]];
    }
    echo tabel_bantu([
        'cari' => false,
        'paginasi' => false,
        'kolom' => [
            ['judul' => 'Penanda', 'lebar' => '260px'],
            ['judul' => 'Keterangan'],
        ],
        'baris' => $barisBerulang,
    ]);
    ?>
  <?php endforeach; ?>
  </div>
</details>
<?php endforeach; ?>
