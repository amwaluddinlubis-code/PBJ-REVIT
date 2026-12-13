<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\TestableBaseController;

/**
 * Penjaga Keuangan Paket 1+2 (13 Des 2026): satu aturan tanggal
 * bawaan Keuangan + label asal + rentang sah, Setor per baris
 * kewajiban (masa pemilih, bukan teks bebas), Catat per tahap
 * penerimaan, panel catat/tabel buku terbuka + Tutup Buku terlipat,
 * cacat SPJ, Kosongkan/Buka Kembali zona bahaya terlipat, tanda
 * kotor hanya ketikan user, No. Bukti sementara, pratinjau
 * bruto/pungut/bersih + saldo kanal, Tutup Buku terpandu selisih
 * langsung + konfirmasi saldo akhir sesudah bunga/biaya otomatis.
 * Penjaga lama (Bulan Terbuka berurutan, lantai, saldo minus, masa
 * pajak, snapshot beku, buka kembali admin beralasan, peran/audit/
 * isolasi) tidak dilonggarkan — dicek keberadaannya di server.
 */
class KeuanganPaket12Test extends CIUnitTestCase
{
    private function berkas(string $rel): string
    {
        return (string) file_get_contents(ROOTPATH . $rel);
    }

    public function testSatuAturanTanggalBawaanKeuangan(): void
    {
        $ctrl = new TestableBaseController();
        $bt = ['ym' => '2026-05', 'awal' => '2026-05-01', 'akhir' => '2026-05-31', 'label' => 'Mei 2026'];
        // Hari ini di Bulan Terbuka -> hari ini.
        [$tgl, $asal] = $ctrl->pubTanggalBawaanKeuanganDari($bt, '2026-05-20', '2026-05-10');
        $this->assertSame('2026-05-20', $tgl);
        $this->assertStringContainsString('hari ini', $asal);
        // Hari ini di luar Bulan Terbuka -> pencatatan terakhir DI
        // Bulan Terbuka, bukan hari ini mentah, bukan tanggal 1.
        [$tgl, $asal] = $ctrl->pubTanggalBawaanKeuanganDari($bt, '2026-12-13', '2026-05-19');
        $this->assertSame('2026-05-19', $tgl);
        $this->assertStringContainsString('pencatatan terakhir di Bulan Terbuka', $asal);
        // Belum ada pencatatan bulan ini -> awal Bulan Terbuka berlabel.
        [$tgl, $asal] = $ctrl->pubTanggalBawaanKeuanganDari($bt, '2026-12-13', null);
        $this->assertSame('2026-05-01', $tgl);
        $this->assertStringContainsString('belum ada pencatatan', $asal);
        // Lantai di dalam Bulan Terbuka menaikkan bawaan (Kas/Setor
        // tidak lagi 01/05 sebelum kewajiban/pencatatan terakhir).
        [$tgl] = $ctrl->pubTanggalBawaanKeuanganDari($bt, '2026-05-02', null, '2026-05-19');
        $this->assertSame('2026-05-19', $tgl);
        // Lantai melewati akhir Bulan Terbuka (kasus Upah min > max):
        // dijepit akhir bulan + asal menjelaskan, rentang tetap sah.
        [$tgl, $asal] = $ctrl->pubTanggalBawaanKeuanganDari($bt, '2026-12-13', null, '2026-06-18');
        $this->assertSame('2026-05-31', $tgl);
        $this->assertStringContainsString('sesudah Bulan Terbuka', $asal);
        [$min, $max] = $ctrl->pubRentangTanggalKeuanganDari($bt, '2026-06-18');
        $this->assertSame(['2026-05-01', '2026-05-31'], [$min, $max]);
        $this->assertLessThanOrEqual($max, $min);
        [$min, $max] = $ctrl->pubRentangTanggalKeuanganDari($bt, '2026-05-19');
        $this->assertSame(['2026-05-19', '2026-05-31'], [$min, $max]);
    }

    public function testPratinjauTutupBukuSesudahOtomatis(): void
    {
        $ctrl = new TestableBaseController();
        $hasil = $ctrl->pubPratinjauTutupBukuDari(
            ['saldo_akhir' => 1000000, 'saldo_bank' => 800000, 'saldo_tunai' => 200000],
            ['saldo_koran' => 815000, 'kas_fisik' => 190000, 'bunga_bank' => 20000, 'pajak_bunga' => 4000, 'biaya_bank' => 9000],
            ['bunga_bank' => false, 'pajak_bunga' => false, 'biaya_bank' => false]
        );
        $this->assertSame(15000.0, $hasil['tambahan_otomatis']);
        $this->assertSame(1015000.0, $hasil['saldo_akhir_sesudah']);
        $this->assertSame(0.0, $hasil['selisih_bank']);
        $this->assertSame(-10000.0, $hasil['selisih_tunai']);
        // Sudah tercatat tidak dihitung dua kali.
        $hasil2 = $ctrl->pubPratinjauTutupBukuDari(
            ['saldo_akhir' => 1000000, 'saldo_bank' => 800000, 'saldo_tunai' => 200000],
            ['saldo_koran' => 800000, 'kas_fisik' => 200000, 'bunga_bank' => 20000, 'pajak_bunga' => 4000, 'biaya_bank' => 9000],
            ['bunga_bank' => true, 'pajak_bunga' => true, 'biaya_bank' => true]
        );
        $this->assertSame(0.0, $hasil2['tambahan_otomatis']);
        $this->assertSame(1000000.0, $hasil2['saldo_akhir_sesudah']);
    }

    public function testSetorPerBarisDanMasaPemilih(): void
    {
        $view = $this->berkas('app/Views/setor/index.php');
        $this->assertStringContainsString('bukaSetorKewajiban', $view);
        $this->assertStringContainsString("'nama' => 'kewajiban'", $view);
        $this->assertStringNotContainsString("'nama' => 'masa', 'label' => 'Masa Pajak', 'jenis' => 'teks'", $view);
        $this->assertStringContainsString('type="month" name="masa_lanjutan"', $view);
        $this->assertStringContainsString('bulanTahun($b[\'masa\'])', $view);
        $this->assertStringContainsString('pratinjau-setor', $view);
        $this->assertStringContainsString('Saldo bank sesudah setor', $view);
        $this->assertStringContainsString('zona-bahaya-lipat', $view);
        // Penjaga server masa + saldo bank + peran tetap.
        $ctrl = $this->berkas('app/Controllers/Setor.php');
        $this->assertStringContainsString('Masa pajak wajib diisi', $ctrl);
        $this->assertStringContainsString("galatSaldoMinus('bank'", $ctrl);
        $this->assertStringContainsString("penjagaPeran(['bendahara'])", $ctrl);
        $this->assertStringContainsString('tanggalBawaanKeuangan', $ctrl);
    }

    public function testPenerimaanPerTahap(): void
    {
        $view = $this->berkas('app/Views/penerimaan/index.php');
        $this->assertStringContainsString('bukaTerimaTahap', $view);
        $this->assertStringContainsString('tahap_tersisa', $view);
        $this->assertStringNotContainsString("json_encode(date('Y-m-d'))", $view);
        $this->assertStringContainsString('pratinjau-terima', $view);
        $this->assertStringContainsString('zona-bahaya-lipat', $view);
        $ctrl = $this->berkas('app/Controllers/Penerimaan.php');
        $this->assertStringContainsString('tanggalBawaanKeuangan', $ctrl);
        $this->assertStringContainsString('galatBulanTertutup', $ctrl);
    }

    public function testBukuKasPanelSpjNomorSementaraZona(): void
    {
        $view = $this->berkas('app/Views/bukukas/index.php');
        $this->assertStringContainsString('data-lipat-id="bukukas-bulan-v2" open', $view);
        $this->assertStringContainsString('data-lipat-id="bukukas-catat-transaksi-manual-v2" open', $view);
        $this->assertStringContainsString('data-lipat-id="bukukas-tutup-buku-v2" id="panel-tutup-buku">', $view);
        $this->assertStringContainsString('No. Bukti (sementara)', $view);
        $this->assertStringContainsString('pratinjau-kas', $view);
        $this->assertStringContainsString('pratinjau-tarik', $view);
        $this->assertStringContainsString('pratinjau-tutup-buku', $view);
        $this->assertStringContainsString('sesudah bunga/pajak bunga/biaya bank otomatis', $view);
        $this->assertStringContainsString('name="saldo_koran" data-uang', $view);
        $this->assertStringContainsString('Zona bahaya — Buka Kembali Buku (admin, wajib alasan)', $view);
        $this->assertStringContainsString('Zona bahaya — Kosongkan', $view);
        $spj = $this->berkas('app/Views/bukukas/spj.php');
        $this->assertStringNotContainsString('value="spj"> style=', $spj);
        $this->assertStringContainsString('Belum ada bulan yang ditutup', $spj);
        $ctrl = $this->berkas('app/Controllers/BukuKas.php');
        $this->assertStringContainsString('snapshotBulan($bulan) === null', $ctrl);
        // Penjaga: buka kembali admin beralasan + snapshot + saldo minus.
        $this->assertStringContainsString('Alasan membuka kembali buku wajib diisi', $ctrl);
        $this->assertStringContainsString('tutup_buku_baris', $ctrl);
        $this->assertStringContainsString('galatSaldoMinus', $ctrl);
    }

    public function testUpahPratinjauDanRentangSah(): void
    {
        $view = $this->berkas('app/Views/upah/index.php');
        $this->assertStringContainsString('Total Keseluruhan (bruto)', $view);
        $this->assertStringContainsString('PPh 21 dipungut', $view);
        $this->assertStringContainsString('Bersih keluar kas tunai', $view);
        $this->assertStringContainsString('Saldo kas tunai sesudah bayar', $view);
        $this->assertStringContainsString('tgl_min_bayar', $view);
        $this->assertStringContainsString('zona-bahaya-lipat', $view);
        $ctrl = $this->berkas('app/Controllers/Upah.php');
        $this->assertStringContainsString('rentangTanggalKeuanganDari', $ctrl);
        $this->assertStringContainsString('galatTanggalSebelumPencatatanTerakhir', $ctrl);
        $this->assertStringContainsString("galatSaldoMinus('tunai'", $ctrl);
    }

    public function testTandaKotorHanyaKetikanUser(): void
    {
        $skrip = $this->berkas('app/Views/layout/_skrip.php');
        $this->assertStringContainsString('if (!e.isTrusted) return;', $skrip);
        $this->assertStringContainsString('tandaiKotorDariPengguna', $skrip);
        $this->assertStringContainsString('tandaiKotorDariPengguna(sel)', $this->berkas('public/assets/select-cari.js'));
        $this->assertStringContainsString('tandaiKotorDariPengguna(st.inp)', $this->berkas('public/assets/tanggal.js'));
    }
}
