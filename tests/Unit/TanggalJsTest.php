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

        // Regresi modal Jurnal 13 Des 2026: aturan tombol global
        // presisi label (padding 5px 18px) dan tombol nonaktif
        // blanket WAJIB mengecualikan tombol kalender, kalau tidak
        // sel tanggal melebar oval tumpah keluar panel.
        foreach (['kalender-tanggal', 'kalender-nav', 'kalender-hari-ini', 'tmbl-kalender'] as $kelas) {
            $this->assertStringContainsString(":not(.{$kelas})", $css, "pengecualian .{$kelas} hilang dari aturan tombol global");
        }
        $this->assertStringContainsString('grid-template-columns: repeat(7, minmax(0, 1fr))', $css);
        // Kartu form modal rata kiri agar petunjuk/info sejajar field.
        $this->assertMatchesRegularExpression('/\.fm-kartu\s*\{[^}]*text-align:\s*left/s', $css);
        // Label invoice setanggal dd/mm/yyyy sama pemilih tanggal.
        $this->assertSame('0001 (18/05/2026)', fmtInvoice(1, '2026-05-18'));
    }

    public function testSaringSpkInvoiceMembandingkanTanggalIso(): void
    {
        // Sapuan tanggal 13 Des 2026: saringSpk() modal Invoice dan
        // saring() form mandiri membandingkan data-bast-tanggal
        // (ISO) dengan tanggal invoice lewat isoDariInput (pola
        // Jurnal Pembayaran) — nilai tampilan dd/mm/yyyy tidak
        // boleh dibandingkan mentah, kalau tidak SPK ber-BAST
        // bulan lalu ikut nonaktif.
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        // Modal Invoice (Paket 1): kelayakan SPK dari alasan server +
        // tanggal bawaan sah (tidak sebelum BAST) — tidak ada lagi
        // keadaan semua SPK nonaktif tanpa penjelasan.
        $modal = (string) file_get_contents($root . 'app/Views/invoice/_modal_form.php');
        $this->assertStringContainsString("opt.getAttribute('data-alasan')", $modal);
        $this->assertStringContainsString('w.tanggal_sah', $modal);
        $this->assertStringContainsString('Tidak bisa di-invoice', $modal);
        // Form mandiri tetap pola isoDariInput.
        $isi = (string) file_get_contents($root . 'app/Views/invoice/form.php');
        $this->assertStringContainsString('function isoDariInput(inp)', $isi);
        $this->assertStringContainsString('var tgl = isoDariInput(tglInv);', $isi);
        $this->assertStringContainsString('bastTgl <= tgl', $isi);
        // Form mandiri: rujukan fungsi tak terdefinisi membuat
        // saring() awal tidak pernah jalan (semua SPK tampil bisa
        // dipilih saat halaman dibuka).
        $form = (string) file_get_contents($root . 'app/Views/invoice/form.php');
        $this->assertStringNotContainsString('segarkanTanggalBayar', $form);
        // Opsi kosong wajib ada: tanpa itu SPK pertama terpilih
        // bawaan peramban dan bebas dari saring kelayakan.
        $this->assertStringContainsString('<option value="">— pilih SPK —</option>', $form);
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
