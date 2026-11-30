<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\TestableUpah;

/**
 * Formulir pembayaran upah sederhana (keputusan Wilda 30 Nov 2026):
 * satu baris per jenis tenaga yang orang-harinya terisi, Total per
 * baris = OH x Tarif, tarif kosong memakai tarif master.
 */
class UpahFormSederhanaTest extends CIUnitTestCase
{
    private TestableUpah $ctrl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ctrl = new TestableUpah();
    }

    public function testBarisUpahDariPost(): void
    {
        $master = ['Pekerja' => 93578.0, 'Tukang' => 120000.0];
        // Kedua jenis terisi: dua baris, total per baris = OH x Tarif
        // (OH desimal koma diterima, tarif berformat ribuan diterima).
        $this->assertSame([
            ['jenis' => 'Pekerja', 'oh' => 12.5, 'tarif' => 93578.0, 'jumlah' => 1169725.0],
            ['jenis' => 'Tukang', 'oh' => 4.0, 'tarif' => 125000.0, 'jumlah' => 500000.0],
        ], $this->ctrl->pubBarisUpahDariPost([
            'oh_pekerja' => '12,5', 'tarif_pekerja' => '93.578',
            'oh_tukang' => '4', 'tarif_tukang' => '125000',
        ], $master));
        // Baris dengan OH kosong/nol dilewati; tarif kosong memakai master.
        $this->assertSame([
            ['jenis' => 'Tukang', 'oh' => 2.0, 'tarif' => 120000.0, 'jumlah' => 240000.0],
        ], $this->ctrl->pubBarisUpahDariPost([
            'oh_pekerja' => '', 'tarif_pekerja' => '93578',
            'oh_tukang' => '2', 'tarif_tukang' => '',
        ], $master));
        $this->assertSame([
            ['jenis' => 'Pekerja', 'oh' => 1.0, 'tarif' => 93578.0, 'jumlah' => 93578.0],
        ], $this->ctrl->pubBarisUpahDariPost([
            'oh_pekerja' => '1', 'tarif_pekerja' => '',
            'oh_tukang' => '0', 'tarif_tukang' => '120000',
        ], $master));
        // Semua kosong: tidak ada baris (controller menolak dengan pesan).
        $this->assertSame([], $this->ctrl->pubBarisUpahDariPost([], $master));
        $this->assertSame([], $this->ctrl->pubBarisUpahDariPost([
            'oh_pekerja' => '0', 'oh_tukang' => '',
        ], $master));
        // Tarif nol tanpa tarif master: jumlah nol, baris dilewati.
        $this->assertSame([], $this->ctrl->pubBarisUpahDariPost([
            'oh_pekerja' => '3', 'tarif_pekerja' => '0',
        ], []));
    }
}
