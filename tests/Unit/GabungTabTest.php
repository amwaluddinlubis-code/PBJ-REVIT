<?php

namespace Tests\Unit;

use App\Libraries\AksesMenu;
use CodeIgniter\Database\Database;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Penggabungan modul jadi tab (12 Des 2026): gelombang 1 Sisa Bahan
 * -> Buku Material, Belum Bernomor -> Register SPK, SPJ Bulanan ->
 * Buku Kas; gelombang 2 Validasi Harga -> Master Bahan,
 * Negosiasi -> tab Survei, Acuan AHSP -> Analisa. Kunci lama keluar
 * dari katalog/sidebar, rute lama redirect ke tab, dan hak akses
 * lama tetap membuka halaman induk.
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
        $this->assertNotContains('validasi-harga', $kunci);
        $this->assertNotContains('negosiasi', $kunci);
        $this->assertNotContains('acuan', $kunci);
        $this->assertContains('bahan', $kunci);
        $this->assertContains('survei', $kunci);
        $this->assertContains('analisa', $kunci);

        $sidebar = (string) file_get_contents($this->root . 'app/Views/layout/_sidebar.php');
        $this->assertStringNotContainsString("base_url('sisa-bahan')", $sidebar);
        $this->assertStringNotContainsString("base_url('belum-bernomor')", $sidebar);
        $this->assertStringNotContainsString("base_url('spj-bulanan')", $sidebar);
        $this->assertStringNotContainsString("base_url('validasi-harga')", $sidebar);
        $this->assertStringNotContainsString("base_url('negosiasi')", $sidebar);
        $this->assertStringNotContainsString("base_url('acuan')", $sidebar);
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

        $bilah    = (string) file_get_contents($this->root . 'app/Views/bahan/_bilah_alat.php');
        $validasi = (string) file_get_contents($this->root . 'app/Views/validasi_harga/index.php');
        $this->assertStringContainsString('bahan?tab=validasi', $bilah);
        $this->assertStringContainsString('Validasi Harga', $validasi);

        $survei = (string) file_get_contents($this->root . 'app/Views/survei/index.php');
        $nego   = (string) file_get_contents($this->root . 'app/Views/negosiasi/index.php');
        $this->assertStringContainsString('survei?tab=negosiasi', $survei);
        $this->assertStringContainsString('survei?tab=negosiasi', $nego);

        $analisa = (string) file_get_contents($this->root . 'app/Views/analisa/index.php');
        $acuan   = (string) file_get_contents($this->root . 'app/Views/acuan/index.php');
        $this->assertStringContainsString('analisa?tab=acuan', $analisa);
        $this->assertStringContainsString('Acuan AHSP', $acuan);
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

        $validasi = (string) file_get_contents($this->root . 'app/Controllers/ValidasiHarga.php');
        $this->assertStringContainsString("redirect()->to('bahan?tab=validasi')", $validasi);
        $nego = (string) file_get_contents($this->root . 'app/Controllers/Negosiasi.php');
        $this->assertStringContainsString("redirect()->to('survei?tab=negosiasi')", $nego);
        $acuan = (string) file_get_contents($this->root . 'app/Controllers/Acuan.php');
        $this->assertStringContainsString("redirect()->to('analisa?tab=acuan')", $acuan);
        // Detail acuan dan POST lama tetap terdaftar.
        $this->assertStringContainsString("'acuan/(:num)'", $routes);
        $this->assertStringContainsString("'validasi-harga/samakan-pekerjaan'", $routes);
        $this->assertStringContainsString("'negosiasi/simpan'", $routes);
        $this->assertStringContainsString("'acuan/siapkan'", $routes);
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
            ['peran' => 'operator', 'menu' => 'bahan', 'boleh' => 0],
            ['peran' => 'operator', 'menu' => 'validasi-harga', 'boleh' => 1],
            ['peran' => 'operator', 'menu' => 'survei', 'boleh' => 0],
            ['peran' => 'operator', 'menu' => 'negosiasi', 'boleh' => 1],
            ['peran' => 'operator', 'menu' => 'analisa', 'boleh' => 0],
            ['peran' => 'operator', 'menu' => 'acuan', 'boleh' => 1],
            // Peran lain dicabut keduanya: tetap tertutup.
            ['peran' => 'pelaksana', 'menu' => 'material', 'boleh' => 0],
            ['peran' => 'pelaksana', 'menu' => 'sisa-bahan', 'boleh' => 0],
        ]);

        $peta = AksesMenu::petaUntukPeran($db, 'operator');
        $this->assertTrue($peta['material']);
        $this->assertTrue($peta['spk']);
        $this->assertTrue($peta['bahan']);
        $this->assertTrue($peta['survei']);
        $this->assertTrue($peta['analisa']);

        $petaLain = AksesMenu::petaUntukPeran($db, 'pelaksana');
        $this->assertFalse($petaLain['material']);
        $this->assertTrue($petaLain['spk']); // bawaan boleh, tidak dicabut
    }
}
