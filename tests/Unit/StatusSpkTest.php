<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Status SPK otomatis statusSpk() (app/Common.php): kolom spk.status
 * hanya penanda 'Batal'; selain itu status diturunkan dari hitungan
 * invoice inv_total/inv_belum_bayar/inv_lunas (BaseController::
 * kolomStatusSpk()). Murni fungsi — tidak menyentuh DB.
 */
class StatusSpkTest extends CIUnitTestCase
{
    public function testBatalMenangAtasHitunganInvoice(): void
    {
        $this->assertSame('Batal', statusSpk(['status' => 'Batal', 'inv_total' => 0, 'inv_belum_bayar' => 0, 'inv_lunas' => 0]));
        $this->assertSame('Batal', statusSpk(['status' => 'Batal', 'inv_total' => 2, 'inv_belum_bayar' => 0, 'inv_lunas' => 2]));
    }

    public function testTanpaInvoiceAktif(): void
    {
        $this->assertSame('Aktif', statusSpk(['status' => 'Aktif', 'inv_total' => 0, 'inv_belum_bayar' => 0, 'inv_lunas' => 0]));
        // Nilai lama 'Selesai' di kolom tidak dipercaya.
        $this->assertSame('Aktif', statusSpk(['status' => 'Selesai', 'inv_total' => 0, 'inv_belum_bayar' => 0, 'inv_lunas' => 0]));
        $this->assertSame('Aktif', statusSpk([]));
    }

    public function testAdaInvoiceBelumLunasMenungguBayar(): void
    {
        $this->assertSame('Menunggu Bayar', statusSpk(['status' => 'Aktif', 'inv_total' => 1, 'inv_belum_bayar' => 1, 'inv_lunas' => 0]));
        // Sebagian lunas, sebagian belum: tetap menunggu.
        $this->assertSame('Menunggu Bayar', statusSpk(['status' => 'Selesai', 'inv_total' => 2, 'inv_belum_bayar' => 1, 'inv_lunas' => 1]));
    }

    public function testSemuaInvoiceLunasBerjurnalSelesai(): void
    {
        $this->assertSame('Selesai', statusSpk(['status' => 'Aktif', 'inv_total' => 1, 'inv_belum_bayar' => 0, 'inv_lunas' => 1]));
        $this->assertSame('Selesai', statusSpk(['status' => 'Aktif', 'inv_total' => 3, 'inv_belum_bayar' => 0, 'inv_lunas' => 3]));
    }

    public function testHitunganTidakKonsistenTidakPernahSelesai(): void
    {
        // Total ada tetapi lunas kurang dan belum_bayar kosong (data
        // tak konsisten): jangan mengklaim Selesai.
        $this->assertSame('Menunggu Bayar', statusSpk(['status' => 'Aktif', 'inv_total' => 2, 'inv_belum_bayar' => 0, 'inv_lunas' => 1]));
    }

    public function testKelasLencanaPerStatus(): void
    {
        $this->assertSame('biru', kelasStatusSpk('Aktif'));
        $this->assertSame('kuning', kelasStatusSpk('Menunggu Bayar'));
        $this->assertSame('hijau', kelasStatusSpk('Selesai'));
        $this->assertSame('abu', kelasStatusSpk('Batal'));
    }
}
