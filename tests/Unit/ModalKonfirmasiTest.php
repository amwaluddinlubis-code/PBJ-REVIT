<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Penjaga modal konfirmasi bersama (laporan AMWAL 13 Des 2026: klik
 * Hapus jurnal pembayaran, modal tidak muncul) dan tombol Hapus
 * Jurnal Pembayaran.
 */
final class ModalKonfirmasiTest extends CIUnitTestCase
{
    public function testKonfirmasiDicegatKlikCaptureDanSubmit(): void
    {
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $konfirmasi = (string) file_get_contents($root . 'app/Views/layout/_modal_konfirmasi.php');
        $css = (string) file_get_contents($root . 'public/assets/app.css');

        // Klik tombol kirim dicegat fase capture agar modal tetap
        // muncul walau penangan submit lain ikut mencegat; form belum
        // sah tetap diserahkan ke validasi bawaan peramban.
        $this->assertStringContainsString("addEventListener('click'", $konfirmasi);
        $this->assertStringContainsString('button[type="submit"]', $konfirmasi);
        $this->assertStringContainsString('form.checkValidity()', $konfirmasi);
        $this->assertStringContainsString("addEventListener('submit'", $konfirmasi);
        $this->assertStringContainsString('perluKonfirmasi(form)', $konfirmasi);
        // Modal konfirmasi di atas modal form/select/kalender.
        $this->assertStringContainsString('#modal-konfirmasi', $css);
        $this->assertStringContainsString('z-index: 700', $css);
    }

    public function testHelperTombolHapusTampilBerkonfirmasi(): void
    {
        $html = html_entity_decode(tombol_hapus('http://localhost/invoice/jurnal-hapus/1', 'Hapus baris jurnal ini?'), ENT_QUOTES, 'UTF-8');
        $this->assertStringContainsString('data-konfirmasi="Hapus baris jurnal ini?"', $html);
        $this->assertStringContainsString('name="csrf_test_name"', $html);
        $this->assertStringContainsString('bahaya-garis', $html);
        $this->assertStringContainsString('> Hapus</button>', $html);

        $nonaktif = html_entity_decode(tombol_hapus('http://localhost/invoice/jurnal-hapus/1', 'Hapus?', [
            'nonaktif' => true, 'alasan' => 'Bulan sudah ditutup',
        ]), ENT_QUOTES, 'UTF-8');
        $this->assertStringContainsString('disabled', $nonaktif);
        $this->assertStringContainsString('Bulan sudah ditutup', $nonaktif);
        $this->assertStringNotContainsString('<form', $nonaktif);

        // Sapuan pemakai helper di view daftar.
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $pemakai = 0;
        foreach (glob($root . 'app/Views/**/*.php') ?: [] as $berkas) {
            $pemakai += substr_count((string) file_get_contents($berkas), 'tombol_hapus(');
        }
        foreach (glob($root . 'app/Views/*.php') ?: [] as $berkas) {
            $pemakai += substr_count((string) file_get_contents($berkas), 'tombol_hapus(');
        }
        $this->assertGreaterThanOrEqual(15, $pemakai);
    }

    public function testHapusJurnalNonaktifBerketeranganDiLuarBulanTerbuka(): void
    {
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $jurnal = (string) file_get_contents($root . 'app/Views/invoice/jurnal.php');
        $invoice = (string) file_get_contents($root . 'app/Controllers/Invoice.php');

        $this->assertStringContainsString('alasanHapus', $jurnal);
        $this->assertStringContainsString('bukan Bulan Terbuka', $jurnal);
        $this->assertStringContainsString('Hanya bendahara/admin yang bisa menghapus jurnal pembayaran', $jurnal);
        $this->assertStringContainsString('invoice/jurnal-hapus/', $jurnal);
        // Server: isolasi sekolah + baris tak ditemukan bukan sukses palsu.
        $this->assertStringContainsString('Jurnal pembayaran tidak ditemukan.', $invoice);
        $this->assertStringContainsString('s.sekolah_id = ?', $invoice);
    }
}
