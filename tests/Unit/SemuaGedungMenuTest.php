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

        // Tombol mata Detail per baris BOQ Semua Gedung + BOQ gedung
        // asal, membuka modal bersama hanya-baca (22 Des 2026).
        $this->assertStringContainsString("'gedung/semua/boq/detail/(:segment)', 'Gedung::detailKebutuhanSemua/\$1'", $routes);
        $this->assertStringContainsString("'gedung/pekerjaan/(:num)/detail-kebutuhan', 'Gedung::detailKebutuhan/\$1'", $routes);
        foreach ([$view, (string) file_get_contents($root . 'app/Views/gedung/_tab_boq.php')] as $isiView) {
            $this->assertStringContainsString('title="Detail kebutuhan bahan dan tenaga kerja', $isiView);
            $this->assertStringContainsString("ikonSvg('mata')", $isiView);
            $this->assertStringContainsString('bukaDetailPekerjaan(', $isiView);
            $this->assertStringContainsString('> Detail</button>', $isiView);
        }
        $modal = (string) file_get_contents($root . 'app/Views/gedung/_modal_detail_pekerjaan.php');
        $this->assertStringContainsString('data-form-modal', $modal);
        $this->assertStringContainsString('data-fm-tutup', $modal);
        $fragmen = (string) file_get_contents($root . 'app/Views/gedung/_detail_kebutuhan_pekerjaan.php');
        foreach (['Tenaga Kerja', 'Koefisien AHSP', 'Kebutuhan Total', 'Total Bahan', 'Total Tenaga Kerja', 'Total Analisa'] as $teks) {
            $this->assertStringContainsString($teks, $fragmen);
        }
    }
}
