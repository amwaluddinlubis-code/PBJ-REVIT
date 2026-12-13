<?php /* Partial bersama: modal Buat BAP & Buat BAST terisi awal (Paket 1
   penyederhanaan Belanja 13 Des 2026). Klik Buat hanya membuka modal
   ini; dokumen resmi tercipta saat tombol Buat di kaki modal disimpan
   (POST biasa ke Dokumen::bapBuat/bastBuat, nomor urut ditetapkan
   server). Data dari controller: modal_buat_bap (per SPK),
   modal_buat_bast (per BAP), nomor_*_berikutnya, pemeriksa_opsi,
   balik_dokumen ('spk' dari Detail SPK, '' dari halaman Dokumen). */ ?>
<?php
$opsiPemeriksaBuat = ['' => '(Pemeriksa pertama di Pengaturan)'];
foreach ($pemeriksa_opsi ?? [] as $np) {
    $opsiPemeriksaBuat[$np] = $np;
}
$balik = (string) ($balik_dokumen ?? '');
foreach ($modal_buat_bap ?? [] as $mb):
    $daftarItem = '<ul style="margin:8px 0 0;padding-left:18px">';
    foreach ($mb['items'] as $it) {
        $daftarItem .= '<li>' . esc($it['nama']) . ' — ' . des2((float) $it['qty']) . ' ' . esc($it['satuan'] ?? '') . '</li>';
    }
    $daftarItem .= '</ul>';
?>
<?= form_modal([
    'id' => 'modal-buat-bap-' . (int) $mb['spk_id'],
    'judul' => 'Buat BAP — SPK ' . fmtSpk($mb['spk_nomor']) . ($mb['paket'] !== '' ? ' ' . $mb['paket'] : ''),
    'aksi' => base_url('dokumen/bap-buat/' . (int) $mb['spk_id']),
    'lebar' => 720,
    'tersembunyi' => ['balik'],
    'info_html' => '<p class="kecil-teks" style="margin:0 0 12px">Periksa isian terisi awal ini, lalu simpan untuk menciptakan dokumennya. '
        . count($mb['items']) . ' item belum ter-BAP · nilai ' . rp($mb['nilai']) . '.' . $daftarItem . '</p>',
    'kolom' => [
        ['nama' => 'nomor_chip', 'label' => 'Nomor Surat', 'jenis' => 'chip',
         'nilai' => 'BAP berikutnya: urut ' . (int) ($nomor_bap_berikutnya ?? 1) . ' · otomatis dari server'],
        ['nama' => 'tanggal', 'label' => 'Tanggal Pemeriksaan', 'jenis' => 'tanggal', 'wajib' => true,
         'nilai' => $mb['tanggal'], 'min' => $buku_min ?? '', 'max' => $buku_max ?? '',
         'petunjuk' => 'Bawaan: ' . $mb['asal'] . ' · Buku terbuka: ' . ($buku_label ?? '')],
        ['nama' => 'pemeriksa_barang', 'label' => 'Pemeriksa Barang', 'jenis' => 'pilihan', 'opsi' => $opsiPemeriksaBuat],
        ['nama' => 'kondisi_semua', 'label' => 'Kondisi Semua Item', 'jenis' => 'pilihan',
         'opsi' => ['Baik' => 'Baik', 'Cukup' => 'Cukup', 'Kurang' => 'Kurang', 'Tidak Sesuai' => 'Tidak Sesuai'], 'nilai' => 'Cukup',
         'petunjuk' => 'Pengecualian per item diubah lewat Ubah BAP sesudah dibuat.'],
        ['nama' => 'spesifikasi_semua', 'label' => 'Spesifikasi Semua Item', 'jenis' => 'pilihan',
         'opsi' => ['Sesuai' => 'Sesuai', 'Belum Sesuai' => 'Belum Sesuai'], 'nilai' => 'Sesuai'],
        ['nama' => 'sekalian_bast', 'label' => 'Sekalian BAST', 'jenis' => 'pilihan',
         'opsi' => ['' => 'Tidak — BAST dibuat terpisah', '1' => 'Ya — sekalian buat BAST bertanggal sama']],
    ],
    'tombol' => ['simpan_teks' => 'Buat BAP', 'hapus' => false],
]) ?>
<?php endforeach; ?>
<?php foreach ($modal_buat_bast ?? [] as $mb): ?>
<?= form_modal([
    'id' => 'modal-buat-bast-' . (int) $mb['bap_id'],
    'judul' => 'Buat BAST — BAP urut ' . (int) $mb['bap_nomor'] . ' (SPK ' . fmtSpk($mb['spk_nomor']) . ')',
    'aksi' => base_url('dokumen/bast-buat/' . (int) $mb['bap_id']),
    'lebar' => 720,
    'tersembunyi' => ['balik'],
    'info_html' => '<p class="kecil-teks" style="margin:0 0 12px">Periksa tanggal serah terima terisi awal ini, lalu simpan untuk menciptakan dokumennya. '
        . count($mb['items']) . ' item diterima sama dengan yang diserahkan; pengecualian per item diubah lewat Ubah BAST sesudah dibuat.</p>',
    'kolom' => [
        ['nama' => 'nomor_chip', 'label' => 'Nomor Surat', 'jenis' => 'chip',
         'nilai' => 'BAST berikutnya: urut ' . (int) ($nomor_bast_berikutnya ?? 1) . ' · otomatis dari server'],
        ['nama' => 'tanggal', 'label' => 'Tanggal Serah Terima', 'jenis' => 'tanggal', 'wajib' => true,
         'nilai' => $mb['tanggal'], 'min' => $buku_min ?? '', 'max' => $buku_max ?? '',
         'petunjuk' => 'Bawaan: ' . $mb['asal'] . ' · Buku terbuka: ' . ($buku_label ?? '')],
    ],
    'tombol' => ['simpan_teks' => 'Buat BAST', 'hapus' => false],
]) ?>
<?php endforeach; ?>
<script>
// Pembuka modal Buat BAP/BAST: mengisi balik + menyinkronkan select-cari.
function bukaBuatDokumen(id) {
  window.bukaFormModal(id, { balik: <?= json_encode($balik) ?> });
  var m = document.getElementById(id);
  if (m && window.perbaruiSelectCari) {
    m.querySelectorAll('select[data-select-cari]').forEach(function (sel) { window.perbaruiSelectCari(sel); });
  }
}
</script>
