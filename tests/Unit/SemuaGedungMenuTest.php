<?php

namespace Tests\Unit;

use App\Libraries\AksesMenu;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Menu Semua Gedung (13 Des 2026): item sidebar tepat di bawah Kelola
 * Gedung, rute gedung/semua, hak mengikuti kunci gedung.
 */
class SemuaGedungMenuTest extends CIUnitTestCase
{
    public function testMenuRuteDanHakSemuaGedung(): void
    {
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        $sidebar = (string) file_get_contents($root . 'app/Views/layout/_sidebar.php');
        $posKelola = strpos($sidebar, 'Kelola Gedung</a>');
        $posSemua = strpos($sidebar, 'Semua Gedung</a>');
        $posFoto = strpos($sidebar, 'Foto Progres</a>');
        $this->assertNotFalse($posKelola);
        $this->assertNotFalse($posSemua);
        $this->assertGreaterThan($posKelola, $posSemua);
        $this->assertLessThan($posFoto, $posSemua);
        $this->assertStringContainsString("base_url('gedung/semua')", $sidebar);
        $this->assertStringContainsString("\$bolehMenu('gedung')", $sidebar);

        $routes = (string) file_get_contents($root . 'app/Config/Routes.php');
        $this->assertStringContainsString("'gedung/semua', 'Gedung::semua'", $routes);
        $this->assertStringContainsString("'gedung/semua/(:segment)', 'Gedung::semua/\$1'", $routes);

        $label = AksesMenu::katalog()['Pembangunan Gedung']['gedung'] ?? '';
        $this->assertStringContainsString('Semua Gedung', $label);

        $view = (string) file_get_contents($root . 'app/Views/gedung/semua.php');
        foreach (['Ringkasan', 'BOQ Pekerjaan', 'Kebutuhan Bahan', 'Kebutuhan Upah', 'Realisasi', 'LPJ Gabungan', 'Belum Ada Gedung Didanai'] as $teks) {
            $this->assertStringContainsString($teks, $view);
        }
        // Hanya-baca: tidak ada form POST di halaman agregat.
        $this->assertStringNotContainsString('method="post"', $view);
    }
}
