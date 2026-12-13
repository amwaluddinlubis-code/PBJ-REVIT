<?php /* Partial spk/detail: panel Peruntukan Bahan — rincian bahan yang digabung tetap tercatat per pekerjaan/gedung untuk audit dan acuan keluar-masuk material (keputusan Wilda 29 Nov 2026); tampil pada Cetak Pengingat (Internal). */ ?>
<details class="panel panel-lipat" data-lipat-id="spk-detail-peruntukan-bahan-v2"<?= ! empty($peruntukan) ? ' open' : '' ?>>
  <summary>Peruntukan Bahan per Pekerjaan/Gedung<?= empty($peruntukan) ? ' (kosong)' : '' ?><?= tombol_info('modal-info-peruntukan-bahan', 'Informasi peruntukan bahan') ?></summary>
<?php if (! empty($peruntukan)): ?>
<?php
$barisPu = [];
foreach ($detail as $d) {
    foreach ($peruntukan[(int) $d['id']] ?? [] as $pu) {
        $barisPu[] = ['sel' => [
            (string) ($d['kode'] !== '' ? $d['kode'] . ' — ' : '') . (string) $d['nama'],
            (string) ($pu['pekerjaan'] ?? '— (gedung saja)'),
            (string) ($pu['gedung'] ?? '—'),
            ['teks' => number_format((float) $pu['qty'], 3, ',', '.'), 'angka' => true],
            (string) ($d['satuan'] ?? ''),
        ]];
    }
}
echo tabel_bantu([
    'cari' => 'Cari peruntukan…',
    'kolom' => [
        ['judul' => 'Bahan'],
        ['judul' => 'Pekerjaan'],
        ['judul' => 'Gedung'],
        ['judul' => 'Qty Peruntukan', 'angka' => true],
        ['judul' => 'Satuan'],
    ],
    'baris' => $barisPu,
]);
?>
<?php else: ?>
  <p style="margin-top:0">Belum ada peruntukan tercatat untuk SPK ini. Peruntukan terisi otomatis bila SPK dibuat dari Rencana Mingguan/Rencana Belanja; baris yang ditambah manual mencatat peruntukan gedung saja.</p>
<?php endif; ?>
</details>
<?= modal_info('modal-info-peruntukan-bahan', 'Informasi Peruntukan Bahan', '<p style="margin-top:0;text-align:left">SPK ini menggabungkan bahan yang sama menjadi satu baris rincian; tabel ini mencatat peruntukan tiap baris per pekerjaan/gedung (dari kontribusi kebutuhan pekerjaan pada rencana sumbernya) agar tetap bisa diaudit dan menjadi acuan pencatatan keluar-masuk material. Jumlah peruntukan tiap bahan sama dengan qty baris rinciannya.</p>') ?>
