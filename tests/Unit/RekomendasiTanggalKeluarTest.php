<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Rekomendasi tanggal keluar sebulan dengan tanggal masuk bahan
 * (keputusan AMWAL 12 Des 2026): acuan BAST tertua berstok (FIFO),
 * prefill form Catat/Ubah Keluar, peringatan tanpa blokir simpan.
 */
class RekomendasiTanggalKeluarTest extends CIUnitTestCase
{
    public function testBulanSamaRekomendasiHariIni(): void
    {
        $rek = rekomendasiTanggalKeluar(
            [['tanggal' => '2026-05-21', 'bast_urut' => 7, 'qty' => 2.0]],
            0.0,
            null,
            '2026-05-25'
        );
        $this->assertSame(7, $rek['bast_urut']);
        $this->assertSame('2026-05', $rek['bulan_masuk']);
        $this->assertSame('2026-05-25', $rek['rekomendasi']);
        $this->assertFalse($rek['mustahil']);
    }

    public function testBulanLewatRekomendasiAkhirBulanMasuk(): void
    {
        $rek = rekomendasiTanggalKeluar(
            [['tanggal' => '2026-05-21', 'bast_urut' => 7, 'qty' => 2.0]],
            0.5,
            '2026-05-28',
            '2026-12-12'
        );
        $this->assertSame('2026-05-31', $rek['rekomendasi']);
    }

    public function testFifoBastTertuaBerStokJadiAcuan(): void
    {
        // Keluar 2,5 menghabiskan BAST 7 (qty 2) dan sebagian BAST 9:
        // acuan bergeser ke BAST 9 bulan Juni.
        $rek = rekomendasiTanggalKeluar(
            [
                ['tanggal' => '2026-06-10', 'bast_urut' => 9, 'qty' => 3.0],
                ['tanggal' => '2026-05-21', 'bast_urut' => 7, 'qty' => 2.0],
            ],
            2.5,
            '2026-06-12',
            '2026-12-12'
        );
        $this->assertSame(9, $rek['bast_urut']);
        $this->assertSame('2026-06-30', $rek['rekomendasi']);
    }

    public function testStokHabisPakaiBastTerakhir(): void
    {
        $rek = rekomendasiTanggalKeluar(
            [
                ['tanggal' => '2026-05-21', 'bast_urut' => 7, 'qty' => 2.0],
                ['tanggal' => '2026-06-10', 'bast_urut' => 9, 'qty' => 3.0],
            ],
            5.0,
            '2026-06-15',
            '2026-12-12'
        );
        $this->assertSame(9, $rek['bast_urut']);
        $this->assertSame('2026-06-30', $rek['rekomendasi']);
    }

    public function testKeluarTerakhirMelewatiBulanMasukMustahil(): void
    {
        $rek = rekomendasiTanggalKeluar(
            [['tanggal' => '2026-05-21', 'bast_urut' => 7, 'qty' => 2.0]],
            0.5,
            '2026-08-03',
            '2026-12-12'
        );
        $this->assertTrue($rek['mustahil']);
        $this->assertNull($rek['rekomendasi']);
        $this->assertSame('2026-05', $rek['bulan_masuk']);
    }

    public function testTidakMendahuluiKeluarTerakhirDiBulanSama(): void
    {
        $rek = rekomendasiTanggalKeluar(
            [['tanggal' => '2026-05-21', 'bast_urut' => 7, 'qty' => 2.0]],
            0.5,
            '2026-05-29',
            '2026-05-25'
        );
        $this->assertSame('2026-05-29', $rek['rekomendasi']);
    }

    public function testTanpaPenerimaanBastNull(): void
    {
        $this->assertNull(rekomendasiTanggalKeluar([], 0.0, null, '2026-12-12'));
    }

    public function testFormCatatDanUbahMemuatRekomendasi(): void
    {
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $view = (string) file_get_contents($root . 'app/Views/material/index.php');
        $this->assertStringContainsString('Pakai rekomendasi', $view);
        $this->assertStringContainsString('Rekomendasi: keluar di bulan yang sama dengan masuk (BAST ', $view);
        $this->assertStringContainsString('peringatan-kuning', $view);
        $this->assertStringContainsString('tetap boleh disimpan', $view);
        $this->assertStringContainsString('rek-catatan', $view);
        $this->assertStringContainsString('rek-ubah', $view);

        $material = (string) file_get_contents($root . 'app/Controllers/Material.php');
        $this->assertStringContainsString('rekomendasiTanggalKeluar(', $material);
        $this->assertStringContainsString('peta_rekomendasi_ubah', $material);
    }
}
