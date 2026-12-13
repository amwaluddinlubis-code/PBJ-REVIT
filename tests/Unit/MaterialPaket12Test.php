<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Penyederhanaan Material Paket 1+2 (13 Des 2026): penjaga satu
 * kotak ringkas Sumber/Peruntukan/Stok + daftar penuh di lipatan
 * (merah + konfirmasi eksplisit + audit tetap, tunggal & massal),
 * satu aturan tanggal bawaan Catat/Massal + label asal, kode auto
 * Master Bahan jadi chip, Sisa Bahan dua blok Pengadaan/Gudang +
 * ringkasan saring, tarif ringkas + satu pencarian, Kosongkan ke
 * panel lipat Pengelolaan data, dark modal Kebutuhan, bilah
 * ringkasan+aksi Buku Material, tabel langsung, Kebutuhan/Rekap
 * lipat, urutan Bahan->Gedung->Jumlah, isi sisa kebutuhan di form.
 * Validasi Harga gabungan/massal (Paket 3) TIDAK dikerjakan.
 */
class MaterialPaket12Test extends CIUnitTestCase
{
    private function berkas(string $rel): string
    {
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        return (string) file_get_contents($root . $rel);
    }

    public function testPenjagaRingkasSatuKotakTetapBerkonfirmasiAudit(): void
    {
        $view = $this->berkas('app/Views/material/index.php');
        $material = $this->berkas('app/Controllers/Material.php');

        // Satu kotak ringkas, daftar penuh di lipatan, tanpa baris
        // info terpisah yang mengulang peringatan yang sama.
        $this->assertStringContainsString('penjaga-ringkas', $view);
        $this->assertStringContainsString('daftar peruntukan lengkap (', $view);
        $this->assertStringContainsString('<strong>Sumber:</strong>', $view);
        $this->assertStringContainsString('<strong>Peruntukan:</strong>', $view);
        $this->assertStringContainsString('<strong>Stok tersedia:</strong>', $view);
        $this->assertStringNotContainsString('id="info-catatan"', $view);
        $this->assertStringNotContainsString('TIDAK termasuk kebutuhan', $view);
        // Konfirmasi eksplisit mengulang ringkasan sumber/peruntukan.
        $this->assertStringContainsString('window.ringkasanPenjagaTeks = function', $view);
        $this->assertStringContainsString('konfirmasiPenjaga(window.ringkasanPenjagaTeks(selB.value)', $view);
        // Penjaga server tidak dilemahkan: periksa ulang + audit.
        $this->assertStringContainsString("getPost('konfirmasi_penjaga')", $material);
        $this->assertStringContainsString("'keluar-penjaga'", $material);
        $this->assertStringContainsString('peringatanPenjagaKeluar(', $material);
        // Helper murni penjaga tetap berperilaku sama.
        $this->assertCount(1, peringatanPenjagaKeluar(2.0, 'RKB', null, 10.0, 5.0, 'm3'));
        $this->assertSame([], peringatanPenjagaKeluar(5.0, 'RKB', ['butuh' => 10.0, 'sisa' => 5.0], 20.0, 5.0, 'm3'));
    }

    public function testSatuAturanTanggalCatatMassalBerlabelAsal(): void
    {
        $view = $this->berkas('app/Views/material/index.php');
        $massal = $this->berkas('app/Views/material/_modal_keluar_massal.php');

        foreach (['Tanggal: hari ini — pilih bahan, tanggal mengikuti rekomendasi bulan masuknya.',
                     'Tanggal: rekomendasi bulan masuk BAST ',
                     'Tanggal: diubah manual — rekomendasi bulan masuk BAST ',
                     'tanggalManual'] as $teks) {
            $this->assertStringContainsString($teks, $view);
        }
        foreach (['Tanggal: hari ini — pilih bahan pertama, tanggal mengikuti rekomendasi bulan masuknya.',
                     'bahan pertama — ubah bila kejadiannya lain.',
                     'tanggalManualMassal',
                     'rekPertamaMassal'] as $teks) {
            $this->assertStringContainsString($teks, $view);
        }
        $this->assertStringContainsString('id="rek-massal-teks"', $massal);
        // Pengantar massal satu baris + info, bukan dinding teks.
        $this->assertStringContainsString("tombol_info('modal-info-keluar-massal'", $massal);
    }

    public function testUrutanIsianDanIsiSisaKebutuhan(): void
    {
        $view = $this->berkas('app/Views/material/index.php');

        $posBahan = strpos($view, "['nama' => 'bahan_id', 'label' => 'Bahan', 'jenis' => 'pilihan', 'wajib' => true, 'opsi' => \$opsiBahan]");
        $posGedung = strpos($view, "['nama' => 'gedung_id', 'label' => 'Gedung Tujuan', 'jenis' => 'pilihan', 'opsi' => \$opsiGedung");
        $posJumlah = strpos($view, "['nama' => 'keluar', 'label' => 'Jumlah Keluar', 'jenis' => 'angka', 'wajib' => true]");
        $posTanggal = strpos($view, "['nama' => 'tanggal', 'label' => 'Tanggal', 'jenis' => 'tanggal']");
        $this->assertNotFalse($posBahan);
        $this->assertLessThan($posGedung, $posBahan);
        $this->assertLessThan($posJumlah, $posGedung);
        $this->assertLessThan($posTanggal, $posJumlah);
        $this->assertStringContainsString('Kosong = gudang bersama / non-gedung.', $view);
        // Isi sisa kebutuhan di form Catat = min(sisa, stok), sama
        // dengan Keluar Sisa modal Kebutuhan/panel Kebutuhan.
        $this->assertStringContainsString('id="isi-sisa-kebutuhan"', $view);
        $this->assertStringContainsString('qtySisaKebutuhan = Math.min(sisaTarget, Math.max(0, stok))', $view);
        $this->assertStringContainsString("'Isi sisa kebutuhan ('", $view);
    }

    public function testBilahRingkasanTabelLangsungPanelLipat(): void
    {
        $view = $this->berkas('app/Views/material/index.php');

        $this->assertStringContainsString('bilah-material', $view);
        $this->assertStringContainsString('bahan berstok', $view);
        $this->assertStringContainsString('stok menipis/habis', $view);
        // Tabel utama sebelum panel Kebutuhan/Rekap yang terlipat.
        $posTabel = strpos($view, 'data-bulk-akar');
        $posKebutuhan = strpos($view, 'material-kebutuhan-bahan-per-gedung-v2');
        $posRekap = strpos($view, 'material-rekap-gedung-v2');
        $this->assertLessThan($posKebutuhan, $posTabel);
        $this->assertLessThan($posRekap, $posKebutuhan);
        $this->assertStringNotContainsString('material-kebutuhan-bahan-per-gedung" open', $view);
        // Keluar Sisa juga dari panel Kebutuhan + label SPK jujur +
        // tombol Keluar berlabel teks di tabel utama.
        $this->assertStringContainsString('Keluar Sisa</button>', $view);
        $this->assertStringContainsString("' · kebutuhan'", $view);
        $this->assertStringContainsString(". ' Keluar</button>'", $view);
    }

    public function testKodeChipTarifRingkasSatuPencarian(): void
    {
        $modal = $this->berkas('app/Views/bahan/_modal_bahan.php');
        $index = $this->berkas('app/Views/bahan/index.php');
        $tabel = $this->berkas('app/Views/bahan/_tabel.php');
        $bahan = $this->berkas('app/Controllers/Bahan.php');
        $atas = $this->berkas('app/Views/layout/_atas.php');

        $this->assertStringContainsString("'nama' => 'kode_chip', 'label' => 'Kode', 'jenis' => 'chip'", $modal);
        $this->assertStringContainsString("'tersembunyi' => ['kode']", $modal);
        $this->assertStringContainsString("kode_chip: kode ? ('Kode ' + kode + ' · otomatis')", $index);
        // Server menetapkan kode bila chip kosong.
        $this->assertStringContainsString("\$data['kode'] = \$this->kodeBerikutnya();", $bahan);
        // Tarif ringkas berkelompok + rincian lipatan, satuan disebut.
        $this->assertStringContainsString('tarif-rincian', $tabel);
        $this->assertStringContainsString("count(\$kt['gedung']) . ' gedung <span'", $tabel);
        $this->assertStringContainsString("'class' => 'tabel-bahan'", $tabel);
        // Satu pencarian: global disembunyikan di halaman Bahan,
        // panel Kelengkapan/Upah tanpa kotak cari sendiri.
        $this->assertStringContainsString("'sembunyi_cari_global' => true", $bahan);
        $this->assertStringContainsString('sembunyi_cari_global', $atas);
        $this->assertStringNotContainsString("'cari' => 'Cari", $this->berkas('app/Views/bahan/_panel_kelengkapan.php'));
        $this->assertStringNotContainsString("'cari' => 'Cari", $this->berkas('app/Views/bahan/_panel_upah.php'));
    }

    public function testSisaDuaBlokRingkasanSaring(): void
    {
        $sisa = $this->berkas('app/Views/material/sisa.php');
        $laporan = $this->berkas('app/Controllers/Laporan.php');

        $this->assertStringContainsString('Pengadaan: Belum Masuk SPK', $sisa);
        $this->assertStringContainsString('Gudang: Stok (BAST − Keluar)', $sisa);
        $this->assertStringNotContainsString('Sisa vs RAB', $sisa);
        $this->assertStringNotContainsString('Sisa vs RAB', $laporan);
        $this->assertStringContainsString('data-saring-sisa', $sisa);
        $this->assertStringContainsString("base_url('bahan?q=' . urlencode((string) \$b['kode']))", $sisa);
        $this->assertStringContainsString('Tampilkan bahan tanpa kebutuhan (', $sisa);
    }

    public function testKosongkanLipatDanDarkKebutuhan(): void
    {
        foreach (['app/Views/material/index.php', 'app/Views/bahan/_bilah_alat.php', 'app/Views/bahan/_panel_upah.php'] as $rel) {
            $isi = $this->berkas($rel);
            $this->assertStringContainsString('zona-bahaya-lipat', $isi, $rel);
            $this->assertStringContainsString('Pengelolaan data — Zona bahaya', $isi, $rel);
        }
        $css = $this->berkas('public/assets/app.css');
        $this->assertStringContainsString('html.gelap .mk-kartu table.tabel-kebutuhan tr:nth-child(even) td', $css);
        $this->assertStringContainsString('html.gelap .mk-kartu table.tabel-kebutuhan tr.total td', $css);
        $this->assertStringContainsString('html.gelap .fm-kaki .tombol.abu', $css);
        $modal = $this->berkas('app/Views/material/_modal_kebutuhan_gedung.php');
        $this->assertStringContainsString('tabel-kebutuhan', $modal);
        $this->assertStringContainsString('Stok tersedia:', $modal);
    }
}
