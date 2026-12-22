<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Keluar Massal + penjaga sumber/peruntukan + Keluar Sisa +
 * lencana stok menipis Buku Material (keputusan AMWAL 13 Des 2026:
 * "tetap harus mengetahui sumber / peruntukan gedung supaya tidak
 * salah keluar"), dan klik latar tidak menutup modal (global).
 */
class KeluarMassalPenjagaTest extends CIUnitTestCase
{
    public function testPenjagaPeruntukanGedung(): void
    {
        // Gedung tujuan bukan peruntukan bahan -> peringatan merah.
        $w = peringatanPenjagaKeluar(2.0, 'RKB', null, 10.0, 5.0, 'm3');
        $this->assertCount(1, $w);
        $this->assertStringContainsString('BUKAN peruntukan RKB', $w[0]);

        // Qty melebihi sisa kebutuhan gedung itu -> peringatan.
        $w = peringatanPenjagaKeluar(7.0, 'RKB', ['butuh' => 10.0, 'sisa' => 5.0], 20.0, 5.0, 'm3');
        $this->assertCount(1, $w);
        $this->assertStringContainsString('melebihi sisa kebutuhan RKB', $w[0]);

        // Sesuai peruntukan dan dalam sisa -> aman.
        $this->assertSame([], peringatanPenjagaKeluar(5.0, 'RKB', ['butuh' => 10.0, 'sisa' => 5.0], 20.0, 5.0, 'm3'));
    }

    public function testPenjagaNonGedung(): void
    {
        // Non-gedung: hanya stok dan sisa kebutuhan total yang dijaga.
        $w = peringatanPenjagaKeluar(12.0, null, null, 10.0, 8.0, 'kg');
        $this->assertCount(2, $w);
        $this->assertStringContainsString('melebihi stok tersedia', $w[0]);
        $this->assertStringContainsString('sisa kebutuhan total semua gedung', $w[1]);
        $this->assertSame([], peringatanPenjagaKeluar(8.0, null, null, 10.0, 8.0, 'kg'));
        // Tanpa kebutuhan gedung sama sekali: cukup stok.
        $this->assertSame([], peringatanPenjagaKeluar(9.0, null, null, 10.0, 0.0, 'kg'));
    }

    public function testLencanaStokMenipis(): void
    {
        $this->assertNull(statusStokMenipis(10.0, 8.0));
        $this->assertNull(statusStokMenipis(0.0, 0.0));
        $kuning = statusStokMenipis(3.0, 8.0);
        $this->assertSame('kuning', $kuning['tingkat']);
        $this->assertEqualsWithDelta(5.0, $kuning['kurang'], 0.0001);
        $merah = statusStokMenipis(0.0, 8.0);
        $this->assertSame('merah', $merah['tingkat']);
        $this->assertEqualsWithDelta(8.0, $merah['kurang'], 0.0001);
    }

    public function testSumberFifoMembawaSpk(): void
    {
        $rek = rekomendasiTanggalKeluar([
            ['tanggal' => '2026-05-10', 'bast_urut' => 7, 'spk_nomor' => 14, 'qty' => 5.0],
            ['tanggal' => '2026-06-10', 'bast_urut' => 9, 'spk_nomor' => 15, 'qty' => 5.0],
        ], 6.0, null, '2026-06-20');
        $this->assertSame(9, $rek['bast_urut']);
        $this->assertSame(15, $rek['spk_nomor']);
    }

    public function testMassalTransaksionalDanKonfirmasiPenjaga(): void
    {
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $material = (string) file_get_contents($root . 'app/Controllers/Material.php');
        $routes = (string) file_get_contents($root . 'app/Config/Routes.php');
        $base = (string) file_get_contents($root . 'app/Controllers/BaseController.php');
        $view = (string) file_get_contents($root . 'app/Views/material/index.php');
        $modalMassal = (string) file_get_contents($root . 'app/Views/material/_modal_keluar_massal.php');

        $this->assertStringContainsString("material/simpan-massal', 'Material::simpanMassal'", $routes);
        $this->assertStringContainsString('public function simpanMassal()', $material);
        // Transaksional: satu gagal = semua batal, pesan menyebut baris.
        $this->assertStringContainsString('$db->transStart();', $material);
        $this->assertStringContainsString('$db->transComplete();', $material);
        $this->assertStringContainsString('Semua baris dibatalkan', $material);
        // Penjaga server tunggal + massal: konfirmasi eksplisit + audit.
        $this->assertStringContainsString("getPost('konfirmasi_penjaga')", $material);
        $this->assertStringContainsString("'keluar-penjaga'", $material);
        $this->assertStringContainsString('peringatanPenjagaKeluar(', $material);
        // Sisa kronologis massal memakai penjaga yang sama.
        $this->assertStringContainsString('sisaMinimumBahan($bahanId, null, $baru)', $material);

        // UI: tombol + modal massal baris dinamis + penjaga per baris.
        $this->assertStringContainsString('bukaKeluarMassal()', $view);
        $this->assertStringContainsString('Keluar Massal', $view);
        $this->assertStringContainsString("include('material/_modal_keluar_massal')", $view);
        $this->assertStringContainsString('id="modal-keluar-massal"', $modalMassal);
        $this->assertStringContainsString('name="bahan_id[]"', $modalMassal);
        $this->assertStringContainsString('name="keluar[]"', $modalMassal);
        $this->assertStringContainsString('Tambah Baris', $modalMassal);
        $this->assertStringContainsString('penjaga-baris', $modalMassal);
        // Penjaga tampil form tunggal + massal, konfirmasi #mk-ya.
        $this->assertStringContainsString('id="penjaga-catatan"', $view);
        $this->assertStringContainsString('window.renderPenjagaBahan', $view);
        $this->assertStringContainsString('window.konfirmasiPenjaga', $view);
        $this->assertStringContainsString("getElementById('mk-ya')", $view);
        $this->assertStringContainsString('Sumber (FIFO tertua tersisa)', $view);
        $this->assertStringContainsString('Peruntukan gedung:', $view);
        // Lencana stok menipis tabel utama.
        $this->assertStringContainsString('stok_menipis', $material);
        $this->assertStringContainsString('Stok menipis', $view);
        $this->assertStringContainsString('Stok habis', $view);
        $css = (string) file_get_contents($root . 'public/assets/app.css');
        $this->assertStringContainsString('.peringatan-merah', $css);
        $this->assertStringContainsString('html.gelap .peringatan-merah', $css);
    }

    public function testBarisSatuBarisDanKeteranganBersama(): void
    {
        // Sederhana (AMWAL 22 Des 2026): bahan + jumlah keluar +
        // hapus satu baris sejajar; keterangan satu field bersama.
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $modal = (string) file_get_contents($root . 'app/Views/material/_modal_keluar_massal.php');
        $base = (string) file_get_contents($root . 'app/Controllers/BaseController.php');
        $view = (string) file_get_contents($root . 'app/Views/material/index.php');
        $material = (string) file_get_contents($root . 'app/Controllers/Material.php');

        $this->assertStringContainsString('name="keterangan_bersama"', $modal);
        $this->assertStringContainsString('Keterangan (untuk semua baris)', $modal);
        $this->assertStringNotContainsString('name="keterangan[]"', $modal);
        $this->assertStringContainsString('display:flex;gap:8px;align-items:flex-end;flex-wrap:wrap', $modal);
        $this->assertStringContainsString('class="massal-satuan', $modal);
        $this->assertStringContainsString('aria-label="Hapus baris ini"', $modal);
        $this->assertStringNotContainsString('Hapus Baris</button>', $modal);
        // Penjaga hanya tampil bila ada peringatan.
        $this->assertStringContainsString("if (!peringatan.length && !kotak.querySelector('.peringatan-kuning')) kotak.hidden = true;", $view);
        // Server: keterangan bersama berlaku semua baris, lama fallback.
        $this->assertStringContainsString("getPost('keterangan_bersama')", $material);
        $this->assertStringContainsString('$ketBersama !==', $material);
    }

    public function testKlikLatarTidakMenutupModal(): void
    {
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $formModal = (string) file_get_contents($root . 'public/assets/form-modal.js');
        $konfirmasi = (string) file_get_contents($root . 'app/Views/layout/_modal_konfirmasi.php');

        // Tidak ada penangan backdrop-close di modal form/info maupun
        // modal konfirmasi #mk-ya (keputusan AMWAL 13 Des 2026).
        $this->assertStringNotContainsString("matches('[data-form-modal]')) { t.hidden = true", $formModal);
        $this->assertStringNotContainsString('e.target === lapik', $konfirmasi);
        $this->assertStringContainsString('Klik latar/backdrop TIDAK menutup modal', $formModal);
        $this->assertStringContainsString('Klik latar/backdrop TIDAK menutup modal konfirmasi', $konfirmasi);
        // Tutup lewat tombol dan Escape tetap ada.
        $this->assertStringContainsString("closest('[data-fm-tutup]')", $formModal);
        $this->assertStringContainsString("e.key !== 'Escape'", $formModal);
        $this->assertStringContainsString('btnBatal.addEventListener', $konfirmasi);
        $this->assertStringContainsString("e.key === 'Escape'", $konfirmasi);
    }

    public function testPeruntukanSpkManualDiakuiPenjaga(): void
    {
        // Kasus AMWAL 22 Des 2026: Paku Biasa bahan bowplank dibeli
        // lewat SPK manual (bukan Rencana Belanja), komponen analisa
        // tidak tertaut bahan master sehingga kebutuhan BOQ nol —
        // penjaga berkata bukan peruntukan. Peruntukan SPK kini
        // digabung: kebutuhan = max(BOQ, qty peruntukan SPK).
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $material = (string) file_get_contents($root . 'app/Controllers/Material.php');
        $base = (string) file_get_contents($root . 'app/Controllers/BaseController.php');
        $view = (string) file_get_contents($root . 'app/Views/material/index.php');

        $this->assertStringContainsString('peruntukanSpkPerGedung', $base);
        $this->assertStringContainsString('spk_detail_peruntukan', $base);
        $this->assertStringContainsString('COALESCE(s.status, "") <> "Batal"', $base);
        $this->assertStringContainsString('petaPeruntukanGabungan', $base);
        $this->assertStringContainsString('max((float) $gabung[$bid][\'qty_butuh\'], (float) $pu[\'qty\'])', $base);
        $this->assertStringContainsString('label_peruntukan', $material);
        $this->assertStringContainsString('labelPeruntukan', $view);
        $this->assertStringContainsString('peruntukanBoqPerGedung', $base);
        $this->assertStringContainsString('gabungPetaPeruntukan', $base);
        $this->assertStringContainsString("'BOQ: '", $base);

        // Keluar ke gedung peruntukan SPK dalam sisa: aman.
        $this->assertSame([], peringatanPenjagaKeluar(10.0, 'RKB 3 kopel', ['butuh' => 10.0, 'sisa' => 10.0], 10.0, 10.0, 'kg'));
        // Tujuan menyimpang tetap diperingatkan.
        $w = peringatanPenjagaKeluar(10.0, 'Toilet', null, 10.0, 10.0, 'kg');
        $this->assertCount(1, $w);
        $this->assertStringContainsString('BUKAN peruntukan Toilet', $w[0]);
        $this->assertStringContainsString('BOQ/peruntukan SPK', $w[0]);
    }
}
