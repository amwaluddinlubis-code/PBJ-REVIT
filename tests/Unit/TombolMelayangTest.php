<?php

declare(strict_types=1);

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Gaya tombol melayang (26 Des 2026): semua keluarga tombol memakai
 * pil penuh, border tipis abu muda, bayangan lembut, teks tebal;
 * tombol berlatar terang teks+ikon teal, warna varian tidak berubah.
 *
 * @internal
 */
final class TombolMelayangTest extends CIUnitTestCase
{
    private string $css;

    protected function setUp(): void
    {
        parent::setUp();
        $this->css = (string) file_get_contents(FCPATH . 'assets/app.css');
    }

    public function testSemuaKeluargaTombolSatuGayaMelayang(): void
    {
        $pos = strpos($this->css, 'Gaya tombol melayang');
        $this->assertNotFalse($pos, 'Bagian gaya tombol melayang tidak ditemukan.');
        $bagian = substr($this->css, (int) $pos);

        foreach ([
            ':root body button,',
            ':root body .tombol,',
            ':root body .mk-tombol,',
            ':root body .btn-hapus-baris,',
            ':root body .btn-kembalikan,',
            ':root body .tombol-buka-form,',
            ':root body .paginasi button,',
            ':root body .tab-rincian-tombol,',
            ':root body .login-eye {',
            'border: 1px solid #e2e8f0;',
            'border-radius: var(--ui-radius-pill);',
            'font-weight: 700;',
            'color: var(--ui-teal);',
            '--ui-teal: #0f766e;',
            'a.chip-saring',
            '::file-selector-button',
            'button.tautan-pekerjaan',
            'flex-shrink: 0;',
        ] as $jarum) {
            $this->assertStringContainsString(
                $jarum,
                $jarum === '--ui-teal: #0f766e;' ? $this->css : $bagian,
                'Penanda gaya tombol melayang hilang: ' . $jarum
            );
        }
    }
}
