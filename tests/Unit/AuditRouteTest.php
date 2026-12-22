<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Audit keamanan route (22 Des 2026): semua route privat berfilter
 * auth, segmen lama hasil penggabungan tab dipetakan ke kunci induk
 * di AksesMenuFilter (endpoint POST lama tidak boleh melewati
 * penolakan menu), kosongkan modul khusus admin, dan seluruh aksi
 * impor khusus operator/admin.
 */
class AuditRouteTest extends CIUnitTestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    }

    private function isi(string $rel): string
    {
        return (string) file_get_contents($this->root . $rel);
    }

    /** Badan method publik pertama bernama $nama pada sumber controller. */
    private function badanMethod(string $src, string $nama): string
    {
        $pos = strpos($src, 'public function ' . $nama . '(');
        $this->assertNotFalse($pos, "method $nama tidak ditemukan");
        $awal = strpos($src, '{', (int) $pos);
        return substr($src, (int) $awal, 400);
    }

    public function testSemuaRoutePrivatBerfilterAuth(): void
    {
        $routes = $this->isi('app/Config/Routes.php');
        // Hanya login/logout yang boleh di luar grup/filter auth.
        $grup = strpos($routes, "\$routes->group('', ['filter' => 'auth']");
        $this->assertNotFalse($grup);
        $sebelum = substr($routes, 0, (int) $grup);
        $this->assertSame(3, substr_count($sebelum, '$routes->'));
        $this->assertStringContainsString("'login'", $sebelum);
        $this->assertStringContainsString("'logout'", $sebelum);
        // Route sesudah grup tertutup wajib menyebut filter auth sendiri.
        $sesudah = substr($routes, (int) strpos($routes, '// Modul Analisa Perencana'));
        foreach (explode("\n", $sesudah) as $baris) {
            if (str_contains($baris, '$routes->')) {
                $this->assertStringContainsString("'filter' => 'auth'", $baris, $baris);
            }
        }
        // Auto-route mati: tidak ada jalan pintas controller tanpa route.
        $this->assertStringContainsString('public bool $autoRoute = false', $this->isi('app/Config/Routing.php'));
        // CSRF + akses menu global.
        $filters = $this->isi('app/Config/Filters.php');
        $this->assertStringContainsString("'csrf'", $filters);
        $this->assertStringContainsString("'aksesmenu'", $filters);
    }

    public function testSegmenLamaDipetakanKeKunciInduk(): void
    {
        $filter = $this->isi('app/Filters/AksesMenuFilter.php');
        foreach ([
            "'belum-bernomor' => 'spk'",
            "'sisa-bahan' => 'material'",
            "'validasi-harga' => 'bahan'",
            "'negosiasi' => 'survei'",
            "'acuan' => 'analisa'",
            "'spj-bulanan' => 'buku-kas'",
        ] as $peta) {
            $this->assertStringContainsString($peta, $filter);
        }
    }

    public function testKosongkanKhususAdmin(): void
    {
        $bahan = $this->isi('app/Controllers/Bahan.php');
        $this->assertStringContainsString('penjagaPeran([])', $this->badanMethod($bahan, 'upahKosongkan'));
        $pengaturan = $this->isi('app/Controllers/Pengaturan.php');
        $this->assertStringContainsString('penjagaPeran([])', $this->badanMethod($pengaturan, 'penyediaKosongkan'));
    }

    public function testSemuaAksiImporKhususOperator(): void
    {
        $impor = $this->isi('app/Controllers/Impor.php');
        foreach (['proses', 'folder', 'ulang', 'tautkan', 'tautkanMassal', 'batal', 'eksekusi'] as $aksi) {
            $this->assertStringContainsString(
                "penjagaPeran(['operator'])",
                $this->badanMethod($impor, $aksi),
                "Impor::$aksi tanpa penjaga operator"
            );
        }
    }
}
