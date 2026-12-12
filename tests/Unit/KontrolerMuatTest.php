<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Regresi Kurva S 12 Des 2026: Kurva::hitung() private bentrok dengan
 * RencanaMingguan::hitung() protected -> fatal error halaman /kurva-s.
 * Memuat semua kelas controller menangkap bentrok visibilitas serupa.
 */
class KontrolerMuatTest extends CIUnitTestCase
{
    public function testSemuaKontrolerBisaDimuat(): void
    {
        $berkas = glob(APPPATH . 'Controllers/*.php') ?: [];
        $this->assertNotEmpty($berkas);
        foreach ($berkas as $f) {
            $kelas = 'App\\Controllers\\' . basename($f, '.php');
            $this->assertTrue(class_exists($kelas), $kelas . ' gagal dimuat');
        }
        $this->assertTrue(method_exists(\App\Controllers\Kurva::class, 'index'));
    }
}
