<?php /* Partial biayalain/index: daftar kelompok biaya (details per kelompok + tabel baris + aksi).
   Tabel dirender helper tabel_bantu() (app/Common.php) dari konfigurasi kolom + baris;
   tombol Ubah membuka modal helper form_modal() — Hapus kini dari dalam modal.
   Satu baris boleh masuk ke banyak SPK: kolom "Sudah Masuk SPK" & "Sisa Belum
   Masuk SPK" dihitung controller secara turunan (total qty volume x periode
   dikurangi qty rincian SPK aktif tertaut); lencana "SPK {nomor}" di kolom Aksi
   bisa lebih dari satu. Di samping centang ada isian qty untuk SPK berikutnya
   (bawaan = sisa qty, terikat ke form-spk-biaya lewat atribut form); centang &
   isian dinonaktifkan bila sisa habis. Nilai bawaan isian qty ditulis polos
   (titik desimal, tanpa pemisah ribuan) agar parsing server tidak ambigu. */ ?>
<?php $angka = static fn ($n) => rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ','); ?>
<?php $polos = static fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.'); ?>
<?php foreach ($kelompok as $namaKelompok => $barisList): ?>
  <details class="panel biaya-data"<?= count($barisList) <= 10 ? ' open' : '' ?>>
    <summary class="tabel-kepala">
      <h2 style="margin:0;font-size:13px;font-weight:600"><?= esc($namaKelompok) ?></h2>
      <span class="petunjuk-field"><?= count($barisList) ?> baris</span>
      <svg class="lipat-panah" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </summary>
    <div class="tabel-envelop">
    <?php
    $barisTabel = [];
    $sub = 0;
    $subPot = 0;
    $subMasuk = 0;
    $subSisa = 0;
    foreach ($barisList as $r) {
        $sub += (float) $r['jumlah'];
        $subPot += (float) $r['potongan'];
        $subMasuk += (float) $r['nilai_masuk'];
        $subSisa += (float) $r['sisa_nilai'];
        $sisaHabis = (float) $r['sisa_qty'] <= 0;
        $dataUbah = htmlspecialchars(json_encode([
            'id' => (int) $r['id'], 'kelompok' => $r['kelompok'], 'uraian' => $r['uraian'],
            'volume' => $angka($r['volume']), 'satuan' => $r['satuan'] ?? '',
            'periode' => $r['periode'] !== null ? $angka($r['periode']) : '', 'satuan_periode' => $r['satuan_periode'] ?? '',
            'harga_satuan' => (string) (int) round((float) $r['harga_satuan']), 'keterangan' => $r['keterangan'] ?? '',
            'pajak' => $r['pajak'] ?? '', 'sumber' => $r['sumber'] ?? 'manual',
        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
        $lencanaSpk = '';
        foreach ($r['spk_list'] as $sp) {
            $lencanaSpk .= '<a class="lencana biru" style="text-decoration:none" href="' . base_url('spk/detail/' . (int) $sp['spk_id']) . '" title="Buka rincian SPK ' . fmtSpk($sp['nomor']) . ' (qty ' . $angka($sp['qty']) . ')">SPK ' . fmtSpk($sp['nomor']) . '</a>';
        }
        $barisTabel[] = ['sel' => [
            ['html' => '<div style="display:flex;flex-direction:column;gap:4px;align-items:flex-start">'
                . '<input type="checkbox" data-pilih value="' . (int) $r['id'] . '" x-model="terpilih"' . ($sisaHabis ? ' disabled title="Sisa habis — seluruh qty sudah masuk SPK aktif"' : '') . '>'
                . '<input type="text" inputmode="decimal" form="form-spk-biaya" name="qty_spk[' . (int) $r['id'] . ']" value="' . $polos($r['sisa_qty']) . '" style="width:84px" aria-label="Qty masuk SPK untuk ' . esc($r['uraian']) . '" title="Qty yang dimasukkan ke SPK berikutnya (bawaan = sisa)"' . ($sisaHabis ? ' disabled' : '') . '>'
                . '</div>'],
            ['html' => '<div class="baris-uraian"><b>' . esc($r['uraian']) . '</b>' . (! empty($r['keterangan']) ? '<br><span class="kecil-teks">' . esc($r['keterangan']) . '</span>' : '') . '</div>'],
            ['html' => $angka($r['volume']) . ' <span class="kecil-teks" style="color:var(--ta-teks-3)">' . esc($r['satuan'] ?? '') . '</span>', 'angka' => true],
            ['html' => $r['periode'] !== null ? $angka($r['periode']) . ' <span class="kecil-teks" style="color:var(--ta-teks-3)">' . esc($r['satuan_periode'] ?? '') . '</span>' : '—', 'angka' => true],
            ['teks' => rp($r['harga_satuan']), 'angka' => true],
            ['html' => '<b>' . rp($r['jumlah']) . '</b>', 'angka' => true],
            ['html' => (float) $r['qty_masuk'] > 0 ? $angka($r['qty_masuk']) . ' <span class="kecil-teks" style="color:var(--ta-teks-3)">' . esc($r['satuan'] ?? '') . '</span><br><span class="kecil-teks">' . rp($r['nilai_masuk']) . '</span>' : '—', 'angka' => true],
            ['html' => $sisaHabis ? '<span class="kecil-teks">Habis</span>' : '<b>' . $angka($r['sisa_qty']) . '</b> <span class="kecil-teks" style="color:var(--ta-teks-3)">' . esc($r['satuan'] ?? '') . '</span><br><span class="kecil-teks">' . rp($r['sisa_nilai']) . '</span>', 'angka' => true],
            ['html' => (float) $r['potongan'] > 0 ? rp($r['potongan']) . '<br><span class="kecil-teks">' . esc($r['label_pajak']) . '</span>' : '—', 'angka' => true],
            ['teks' => rp($r['bersih']), 'angka' => true],
            ['html' => '<span class="lencana ' . ($r['sumber'] === 'impor' ? 'biru' : 'abu') . '">' . ($r['sumber'] === 'impor' ? 'Impor' : 'Manual') . '</span>'],
            ['html' => '<div class="aksi-baris"><button type="button" class="tombol kecil ubah-baris" onclick="bukaFormModal(\'modal-biaya\', ' . $dataUbah . ')">Ubah</button>' . $lencanaSpk . '</div>'],
        ]];
    }
    $barisTabel[] = ['total' => [
        ['html' => '<b>Subtotal ' . esc($namaKelompok) . '</b>', 'colspan' => 5],
        ['html' => '<b>' . rp($sub) . '</b>', 'angka' => true],
        ['html' => '<b>' . rp($subMasuk) . '</b>', 'angka' => true],
        ['html' => '<b>' . rp($subSisa) . '</b>', 'angka' => true],
        ['html' => '<b>' . rp($subPot) . '</b>', 'angka' => true],
        ['html' => '<b>' . rp($sub - $subPot) . '</b>', 'angka' => true],
        ['teks' => '', 'colspan' => 2],
    ], 'class' => 'subtotal-baris'];
    echo tabel_bantu([
        'kolom' => [
            ['judul_html' => '<input type="checkbox" title="Pilih semua baris biaya" @change="pilihSemua($event)">', 'lebar' => '100px'],
            ['judul' => 'Uraian'],
            ['judul' => 'Volume', 'angka' => true],
            ['judul' => 'Periode', 'angka' => true],
            ['judul' => 'Harga Satuan', 'angka' => true],
            ['judul' => 'Jumlah', 'angka' => true],
            ['judul' => 'Sudah Masuk SPK', 'angka' => true],
            ['judul' => 'Sisa Belum Masuk SPK', 'angka' => true],
            ['judul' => 'Potongan Pajak', 'angka' => true],
            ['judul' => 'Bersih Diterima', 'angka' => true],
            ['judul' => 'Sumber', 'lebar' => '110px'],
            ['judul' => 'Aksi', 'lebar' => '140px'],
        ],
        'baris' => $barisTabel,
        'cari' => 'Cari baris biaya…',
        'paginasi' => 25,
        'class' => 'tabel-data',
    ]);
    ?>
    </div>
  </details>
<?php endforeach; ?>

</div>
