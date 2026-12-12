<?php

namespace Tests\Unit;

use App\Libraries\AksesMenu;
use CodeIgniter\Database\Database;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Penggabungan modul jadi tab (12 Des 2026): Sisa Bahan -> tab Buku
 * Material, Belum Bernomor -> tab Register SPK, SPJ Bulanan -> tab
 * Buku Kas. Kunci lama keluar dari katalog/sidebar, rute lama
 * redirect ke tab, dan hak akses lama tetap membuka halaman induk.
 */
class GabungTabTest extends CIUnitTestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    }

    public function testKunciLamaKeluarDariKatalogDanSidebar(): void
    {
        $kunci = AksesMenu::semuaKunci();
        $this->assertNotContains('sisa-bahan', $kunci);
        $this->assertNotContains('belum-bernomor', $kunci);
        $this->assertContains('material', $kunci);
        $this->assertContains('spk', $kunci);
        $this->assertContains('buku-kas', $kunci);

        $sidebar = (string) file_get_contents($this->root . 'app/Views/layout/_sidebar.php');
        $this->assertStringNotContainsString("base_url('sisa-bahan')", $sidebar);
        $this->assertStringNotContainsString("base_url('belum-bernomor')", $sidebar);
        $this->assertStringNotContainsString("base_url('spj-bulanan')", $sidebar);
    }

    public function testTabTampilDiHalamanInduk(): void
    {
        $material = (string) file_get_contents($this->root . 'app/Views/material/index.php');
        $sisa     = (string) file_get_contents($this->root . 'app/Views/material/sisa.php');
        $this->assertStringContainsString("material?tab=sisa", $material);
        $this->assertStringContainsString('Sisa Bahan', $sisa);

        $spk   = (string) file_get_contents($this->root . 'app/Views/spk/index.php');
        $belum = (string) file_get_contents($this->root . 'app/Views/spk/belum.php');
        $this->assertStringContainsString("spk?tab=belum", $spk);
        $this->assertStringContainsString('Belum Bernomor', $belum);

        $kas = (string) file_get_contents($this->root . 'app/Views/bukukas/index.php');
        $spj = (string) file_get_contents($this->root . 'app/Views/bukukas/spj.php');
        $this->assertStringContainsString("'spj' => 'SPJ Bulanan'", $kas);
        $this->assertStringContainsString("'spj' => 'SPJ Bulanan'", $spj);
    }

    public function testRuteLamaRedirectKeTab(): void
    {
        $material = (string) file_get_contents($this->root . 'app/Controllers/Material.php');
        $this->assertStringContainsString("redirect()->to(\$tujuan)", $material);
        $this->assertStringContainsString("'material?tab=sisa'", $material);

        $spk = (string) file_get_contents($this->root . 'app/Controllers/Spk.php');
        $this->assertStringContainsString("redirect()->to('spk?tab=belum')", $spk);

        $kas = (string) file_get_contents($this->root . 'app/Controllers/BukuKas.php');
        $this->assertStringContainsString("'buku-kas?buku=spj'", $kas);

        // Rute lama tetap terdaftar (redirect, bukan 404).
        $routes = (string) file_get_contents($this->root . 'app/Config/Routes.php');
        $this->assertStringContainsString("'sisa-bahan'", $routes);
        $this->assertStringContainsString("'belum-bernomor'", $routes);
        $this->assertStringContainsString("'spj-bulanan'", $routes);
    }

    public function testHakLamaTetapMembukaInduk(): void
    {
        $db = (new Database())->load([
            'DSN' => '', 'hostname' => '', 'username' => '', 'password' => '',
            'database' => ':memory:', 'DBDriver' => 'SQLite3', 'DBPrefix' => '',
            'pConnect' => false, 'DBDebug' => true, 'charset' => 'utf8',
            'DBCollat' => 'utf8_general_ci', 'swapPre' => '', 'encrypt' => false,
            'compress' => false, 'strictOn' => true, 'failover' => [], 'port' => 3306,
        ], 'gabung_tab_uji');
        $db->query('CREATE TABLE akses_menu (id INTEGER PRIMARY KEY, peran VARCHAR(30), menu VARCHAR(60), boleh INTEGER)');
        // Peran hanya boleh halaman lama, induk dicabut: tab tetap bisa dibuka.
        $db->table('akses_menu')->insertBatch([
            ['peran' => 'operator', 'menu' => 'material', 'boleh' => 0],
            ['peran' => 'operator', 'menu' => 'sisa-bahan', 'boleh' => 1],
            ['peran' => 'operator', 'menu' => 'spk', 'boleh' => 0],
            ['peran' => 'operator', 'menu' => 'belum-bernomor', 'boleh' => 1],
            // Peran lain dicabut keduanya: tetap tertutup.
            ['peran' => 'pelaksana', 'menu' => 'material', 'boleh' => 0],
            ['peran' => 'pelaksana', 'menu' => 'sisa-bahan', 'boleh' => 0],
        ]);

        $peta = AksesMenu::petaUntukPeran($db, 'operator');
        $this->assertTrue($peta['material']);
        $this->assertTrue($peta['spk']);

        $petaLain = AksesMenu::petaUntukPeran($db, 'pelaksana');
        $this->assertFalse($petaLain['material']);
        $this->assertTrue($petaLain['spk']); // bawaan boleh, tidak dicabut
    }
}
