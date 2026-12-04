<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Helper angka bersama di app/Common.php: parser isian Indonesia
 * (angkaIndo/desimalIndo/uangIndo) dan formatter tampilan
 * (vol/persen). Murni fungsi — tidak menyentuh DB.
 */
class HelperAngkaTest extends CIUnitTestCase
{
    public function testAngkaIndoBerpemisahRibuan(): void
    {
        $this->assertSame(1500000.5, angkaIndo('1.500.000,50'));
        $this->assertSame(1500000.0, angkaIndo('1500000'));
        $this->assertSame(2500.0, angkaIndo('2.500'));
        $this->assertSame(0.0, angkaIndo(''));
        $this->assertSame(0.0, angkaIndo(null));
        // Titik selalu pemisah ribuan (perilaku lama yang dipertahankan).
        $this->assertSame(85.0, angkaIndo('0.85'));
    }

    public function testDesimalIndoKomaDanTitik(): void
    {
        $this->assertSame(0.85, desimalIndo('0,85'));
        $this->assertSame(0.85, desimalIndo('0.85'));
        $this->assertSame(12.0, desimalIndo('12'));
        $this->assertSame(0.0, desimalIndo(''));
    }

    public function testUangIndoRupiahBulat(): void
    {
        $this->assertSame(1500000.0, uangIndo('Rp 1.500.000'));
        $this->assertSame(1500000.0, uangIndo('1500000'));
        $this->assertSame(0.0, uangIndo(''));
        // Koma desimal ikut terbawa sebagai digit (perilaku lama).
        $this->assertSame(150050.0, uangIndo('1500,50'));
    }

    public function testVolMemangkasNolEkor(): void
    {
        $this->assertSame('1.234,5', vol(1234.5));
        $this->assertSame('3', vol(3.0));
        $this->assertSame('0,25', vol(0.25));
        $this->assertSame('1.000', vol(1000));
        $this->assertSame('0', vol(0));
        $this->assertSame('1,23', vol(1.23456, 2));
        $this->assertSame('1.234,5678', vol(1234.5678, 4));
    }

    public function testPersenSatuDesimal(): void
    {
        $this->assertSame('75,5', persen(75.5));
        $this->assertSame('100,0', persen(100));
        $this->assertSame('0,0', persen(0));
    }

    public function testDes2TepatDuaDesimal(): void
    {
        $this->assertSame('1.234,50', des2(1234.5));
        $this->assertSame('3,00', des2(3.0));
        $this->assertSame('0,25', des2(0.25));
        $this->assertSame('1.000,00', des2(1000));
        $this->assertSame('0,00', des2(0));
        $this->assertSame('21.414,32', des2(21414.319));
    }
}
