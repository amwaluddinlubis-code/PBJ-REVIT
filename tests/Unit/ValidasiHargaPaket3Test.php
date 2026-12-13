<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Penjaga Validasi Harga Paket 3 (13 Des 2026): satu daftar
 * gabungan semua kode bermasalah (beda antar DAN/ATAU beda
 * kalkulasi, satu baris satu keputusan), harga sekarang vs acuan
 * disarankan per baris, centang samakan massal berkonfirmasi
 * jumlah kode + pekerjaan + total selisih, audit per kode,
 * transaksional, kode tak dicentang/tak dikenal tidak berubah,
 * isolasi sekolah + peran operator/admin seperti sebelumnya,
 * harga 0 tidak pernah jadi acuan disarankan.
 *
 * @internal
 */
final class ValidasiHargaPaket3Test extends CIUnitTestCase
{
    private function berkas(string $rel): string
    {
        return (string) file_get_contents(ROOTPATH . $rel);
    }

    public function testRekomendasiKalkulasiMenangAtasTerbanyak(): void
    {
        $rek = rekomendasiHargaValidasi(['100000' => 5, '90000' => 1], 95000.0, 3);
        $this->assertSame(95000.0, $rek['acuan']);
        $this->assertSame('kalkulasi', $rek['sumber']);
    }

    public function testRekomendasiTanpaKalkulasiHargaTerbanyak(): void
    {
        $rek = rekomendasiHargaValidasi(['100000' => 2, '90000' => 5], null, 0);
        $this->assertSame(90000.0, $rek['acuan']);
        $this->assertSame('terbanyak', $rek['sumber']);
        // Kalkulasi 0 / tanpa komponen tidak dipakai.
        $rek = rekomendasiHargaValidasi(['100000' => 2, '90000' => 5], 0.0, 3);
        $this->assertSame(90000.0, $rek['acuan']);
    }

    public function testHargaNolTidakPernahJadiAcuan(): void
    {
        // 0 terbanyak sekalipun, acuan tetap harga > 0 terbanyak.
        $rek = rekomendasiHargaValidasi(['0' => 9, '75000' => 1], null, 0);
        $this->assertSame(75000.0, $rek['acuan']);
    }

    public function testDaftarGabunganSatuBarisPerKode(): void
    {
        $kontroler = $this->berkas('app/Controllers/ValidasiHarga.php');
        $view = $this->berkas('app/Views/validasi_harga/index.php');

        // Gabungan = beda antar ATAU beda kalkulasi, berkunci kode.
        $this->assertStringContainsString("if (\$v['beda_antar'] || \$v['beda_kalkulasi'])", $kontroler);
        $this->assertStringContainsString('$gabungan[$kode] = $v;', $kontroler);
        // Dua panel lama hilang; satu tabel gabungan + chip saring.
        $this->assertStringNotContainsString('Harga Berbeda Antar Pekerjaan (Kode Sama)', $view);
        $this->assertStringNotContainsString('Harga Pekerjaan vs Kalkulasi Analisa Komponen', $view);
        $this->assertStringContainsString('tabel-validasi', $view);
        $this->assertStringContainsString('data-saring-validasi="antar"', $view);
        $this->assertStringContainsString('data-saring-validasi="kalkulasi"', $view);
        // Harga sekarang vs acuan jelas per baris + Harsat RAB.
        $this->assertStringContainsString('Harga Sekarang di Pekerjaan', $view);
        $this->assertStringContainsString('Harga Acuan Disarankan', $view);
        $this->assertStringContainsString('Harsat RAB:', $view);
        $this->assertStringContainsString('sudah acuan', $view);
    }

    public function testMassalBerkonfirmasiJumlahDanTotalSelisih(): void
    {
        $view = $this->berkas('app/Views/validasi_harga/index.php');
        $routes = $this->berkas('app/Config/Routes.php');

        $this->assertStringContainsString("'validasi-harga/samakan-massal', 'ValidasiHarga::samakanMassal'", $routes);
        $this->assertStringContainsString('name="kode[]"', $view);
        $this->assertStringContainsString('Samakan Terpilih', $view);
        // Konfirmasi menyebut jumlah kode, pekerjaan, total selisih,
        // dan jaminan kode tak dicentang tidak berubah.
        $this->assertStringContainsString('kode tercentang ke harga acuan disarankan', $view);
        $this->assertStringContainsString('pekerjaan berubah, total selisih nilai', $view);
        $this->assertStringContainsString('Kode yang tidak dicentang tidak berubah', $view);
        // Samakan ke 0 hanya menu Harga Lain berkonfirmasi eksplisit.
        $this->assertStringContainsString('Harga Lain', $view);
        $this->assertStringContainsString('ke Rp 0? Nilai pekerjaan berkode itu menjadi nol.', $view);
    }

    public function testMassalTransaksionalAuditPerKodeIsolasiPeran(): void
    {
        $kontroler = $this->berkas('app/Controllers/ValidasiHarga.php');
        $massal = substr($kontroler, (int) strpos($kontroler, 'function samakanMassal'));

        // Peran sama seperti jalur lama (operator, admin lolos).
        $this->assertStringContainsString("penjagaPeran(['operator'])", $massal);
        // Validasi semua kode dulu terhadap gabungan sekolah aktif;
        // kode tak dikenal membatalkan sebelum ada perubahan.
        $this->assertStringContainsString("isset(\$data['gabungan'][\$kode])", $massal);
        $this->assertStringContainsString('tidak ada harga yang diubah', $massal);
        // Transaksional + status diperiksa.
        $this->assertStringContainsString('transStart()', $massal);
        $this->assertStringContainsString('transComplete()', $massal);
        $this->assertStringContainsString('transStatus() === false', $massal);
        // Audit per kode yang diubah, bukan satu audit gabungan.
        $this->assertStringContainsString("'samakan_harga_massal'", $massal);
        $this->assertMatchesRegularExpression('/foreach \(\$kodeTerpilih as \$kode\) \{[^}]*catatAudit/s', $massal);
        // Acuan dari server, bukan harga kiriman form.
        $this->assertStringNotContainsString("getPost('harga')", $massal);
        // Isolasi sekolah pada baca + tulis tetap lewat sid().
        $this->assertStringContainsString('g.sekolah_id = ?', $kontroler);
    }
}
