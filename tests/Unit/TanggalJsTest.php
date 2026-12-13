<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Pemilih tanggal dd/mm/yyyy buatan sendiri (13 Des 2026, keputusan
 * Wilda): komponen public/assets/tanggal.js meningkatkan semua
 * input type=date — input asli tetap bernilai ISO yyyy-mm-dd,
 * tampilan dd/mm/yyyy adalah pendamping tanpa name. Mekanisme lama
 * (input diubah teks dd-mm-yyyy + pemilih bawaan peramban
 * tersembunyi di skrip layout) tidak boleh kembali.
 */
class TanggalJsTest extends CIUnitTestCase
{
    public function testKomponenTanggalTerpasangDanMekanismeLamaHilang(): void
    {
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        $this->assertFileExists($root . 'public/assets/tanggal.js');
        $tanggal = (string) file_get_contents($root . 'public/assets/tanggal.js');
        $this->assertStringContainsString('window.inisiasiTanggal', $tanggal);
        $this->assertStringContainsString('window.perbaruiTanggal', $tanggal);
        $this->assertStringContainsString("addEventListener('pageshow'", $tanggal);
        $this->assertStringContainsString('MutationObserver', $tanggal);
        // Tanpa dependensi eksternal: tidak ada URL http(s) di komponen.
        $this->assertDoesNotMatchRegularExpression('#https?://#', $tanggal);

        // Layout memuat tanggal.js dengan cache-busting filemtime dan
        // tidak lagi mengonversi input tanggal di skrip layout.
        $skrip = (string) file_get_contents($root . 'app/Views/layout/_skrip.php');
        $this->assertStringContainsString("assets/tanggal.js", $skrip);
        $this->assertStringNotContainsString('isian-tanggal', $skrip);
        $this->assertStringNotContainsString('showPicker', $skrip);

        // JS lama membaca/menulis nilai ISO apa adanya.
        foreach (['public/assets/form-modal.js', 'app/Views/invoice/jurnal.php', 'app/Views/material/index.php'] as $berkas) {
            $isi = (string) file_get_contents($root . $berkas);
            $this->assertStringNotContainsString('isian-tanggal', $isi, "{$berkas} masih memakai konvensi tanggal lama");
            $this->assertStringNotContainsString('tanggal-pilih', $isi, "{$berkas} masih menunjuk pemilih bawaan tersembunyi");
        }

        // Gaya popup kalender token --ui-* (ikut tema gelap).
        $css = (string) file_get_contents($root . 'public/assets/app.css');
        $this->assertStringContainsString('.kalender-pop', $css);
        $this->assertStringContainsString('.tanggal-bungkus .tanggal-tampil', $css);
        $this->assertStringNotContainsString('.tanggal-pilih', $css);
    }

    public function testFungsiMurniTanggalLewatNode(): void
    {
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $node = trim((string) shell_exec('command -v node 2>/dev/null'));
        if ($node === '') {
            $this->markTestSkipped('node tidak tersedia; jalankan node tests/js/tanggal.test.js manual.');
        }
        $keluaran = [];
        $kode = 0;
        exec(escapeshellarg($node) . ' ' . escapeshellarg($root . 'tests/js/tanggal.test.js') . ' 2>&1', $keluaran, $kode);
        $this->assertSame(0, $kode, implode("\n", $keluaran));
    }
}
