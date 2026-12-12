<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Tautan rincian "Masuk dari BAST" Buku Material (12 Des 2026):
 * No. BAST membuka cetak BAST dan SPK membuka cetak pengingat SPK
 * (peruntukan gedung bahan), tab baru. ID sumber dibawa
 * barisMasukBast() sampai ke view.
 */
class TautanMaterialTest extends CIUnitTestCase
{
    public function testTautanBastDanSpkDiRincianMaterial(): void
    {
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        $base = (string) file_get_contents($root . 'app/Controllers/BaseController.php');
        $this->assertStringContainsString('x.id AS bast_id', $base);
        $this->assertStringContainsString('y.id AS bast_id', $base);
        $this->assertStringContainsString('s.id AS spk_id', $base);

        $material = (string) file_get_contents($root . 'app/Controllers/Material.php');
        $this->assertStringContainsString("'bast_id' => \$r['bast_id']", $material);
        $this->assertStringContainsString("'spk_id' => \$r['spk_id']", $material);

        $view = (string) file_get_contents($root . 'app/Views/material/index.php');
        $this->assertStringContainsString("base_url('dokumen/cetak-bast/' . (int) \$rm['bast_id'])", $view);
        $this->assertStringContainsString("base_url('dokumen/cetak-spk/' . (int) \$rm['spk_id'] . '?cetak=pengingat')", $view);
        $this->assertStringContainsString('peruntukan gedung', $view);
    }
}
