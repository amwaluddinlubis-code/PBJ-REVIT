<?php /* Partial gedung/detail tab Realisasi: panel Kemajuan per Pekerjaan + Riwayat Pencatatan Terakhir. Tabel dirender helper tabel_bantu(); form Catat per baris tetap sebaris (isian cepat volume + tanggal). */ ?><div class="panel">
  <h2>Kemajuan per Pekerjaan</h2>
  <div class="bungkus-tabel"><?php
  $fmtVol = static fn ($n) => vol((float) $n);
  $barisKemajuan = [];
  foreach ($pekerjaan as $p) {
      $persen = (float) $p['volume'] > 0 ? min(100, (float) $p['volume_terealisasi'] / (float) $p['volume'] * 100) : 0;
      // Isian awal = sisa volume (berjalan − terealisasi), ditulis polos
      // bertitik desimal agar parsing server tidak berubah.
      $sisaVol = max(0, (float) ($p['vol_berjalan'] ?? $p['volume']) - (float) $p['volume_terealisasi']);
      $sisaTeks = '';
      $placeholderVol = $sisaVol > 0 ? 'Sisa ' . str_replace('.', ',', polos($sisaVol, 3)) : 'Selesai';
      $barisKemajuan[] = ['sel' => [
          ['html' => esc($p['nama']) . (! empty($p['bab']) ? ' <span class="kecil-teks">(' . esc($p['bab']) . ')</span>' : ''), 'class' => 'nama-bungkus', 'title' => (string) $p['nama']],
          ['teks' => $fmtVol($p['volume']) . ' ' . ($p['satuan'] ?? ''), 'angka' => true],
          ['teks' => $fmtVol($p['volume_terealisasi']), 'angka' => true],
          ['html' => '<div class="sel-fisik"><div class="bar' . ($persen >= 99.5 ? ' hijau' : '') . '"><div style="width:' . $persen . '%"></div></div><span class="kecil-teks">' . persen($persen) . '%</span></div>'],
          ['html' => '<form method="post" action="' . base_url('gedung/pekerjaan/' . $p['id'] . '/realisasi') . '" style="display:flex;gap:5px">'
              . csrf_field()
              . '<input type="text" name="volume" value="' . esc($sisaTeks, 'attr') . '" placeholder="' . esc($placeholderVol, 'attr') . '" title="Volume kemajuan baru" required style="margin:0;width:84px">'
              . '<input type="date" name="tanggal" value="' . date('Y-m-d') . '" style="margin:0;width:132px">'
              . '<button class="kecil" type="submit">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('tambah') . '</span> Catat</button></form>'],
      ]];
  }
  echo tabel_bantu([
      'cari' => 'Cari…',
      'paginasi' => 25,
      'class' => 'satu-baris',
      'kolom' => [
          ['judul' => 'Pekerjaan'],
          ['judul' => 'Volume BOQ', 'angka' => true],
          ['judul' => 'Terealisasi', 'angka' => true],
          ['judul' => '% Fisik'],
          ['judul' => 'Catat Kemajuan', 'lebar' => '300px'],
      ],
      'baris' => $barisKemajuan,
  ]);
  ?></div>
</div>
<div class="panel">
  <h2>Riwayat Pencatatan Terakhir</h2>
  <div class="bungkus-tabel"><?php
  $barisRiwayat = [];
  foreach ($riwayat as $r) {
      $barisRiwayat[] = ['sel' => [
          (string) tgl($r['tanggal']),
          (string) $r['nama_pekerjaan'],
          ['teks' => $fmtVol($r['volume']), 'angka' => true],
          (string) ($r['keterangan'] ?? ''),
          ['html' => '<form class="inline" method="post" action="' . base_url('gedung/realisasi/' . $r['id'] . '/hapus') . '" data-konfirmasi="Hapus catatan ini?">' . csrf_field() . '<button class="kecil bahaya-garis" type="submit">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('hapus') . '</span> Hapus</button></form>'],
      ]];
  }
  if ($riwayat === []) {
      $barisRiwayat[] = ['sel' => [['teks' => 'Belum ada pencatatan kemajuan.', 'colspan' => 5]]];
  }
  echo tabel_bantu([
      'cari' => 'Cari riwayat…',
      'class' => 'satu-baris',
      'kolom' => [
          ['judul' => 'Tanggal'],
          ['judul' => 'Pekerjaan'],
          ['judul' => 'Volume', 'angka' => true],
          ['judul' => 'Keterangan'],
          ['judul' => 'Aksi'],
      ],
      'baris' => $barisRiwayat,
  ]);
  ?></div>
</div>
