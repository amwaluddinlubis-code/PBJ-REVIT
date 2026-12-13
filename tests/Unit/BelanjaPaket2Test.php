<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Penjaga penyederhanaan Belanja Paket 2 (13 Des 2026): SPK Baru
 * 4 inti + lipatan + Simpan & Isi Rincian, Tambah Baris Simpan &
 * Tambah Lagi, Belum Bernomor pasang massal berpenjaga, Survei/
 * Negosiasi lengket+saring+kotor+CTA, Invoice Simpan & Catat Bayar.
 *
 * @internal
 */
final class BelanjaPaket2Test extends CIUnitTestCase
{
    private function berkas(string $rel): string
    {
        return (string) file_get_contents(ROOTPATH . $rel);
    }

    public function testSpkBaruEmpatIntiLipatanDanIsiRincian(): void
    {
        $modal = $this->berkas('app/Views/spk/_modal_form.php');
        $this->assertStringContainsString('4 isian inti', $modal);
        $this->assertStringContainsString("'kedua_teks' => 'Simpan & Isi Rincian'", $modal);
        foreach (['penyedia_baru', 'ttd_penyedia', 'tgl_mulai', 'tgl_selesai', 'nomor'] as $f) {
            $this->assertMatchesRegularExpression("/'nama' => '" . $f . "'[^\\]]*'lipat' => 'Lanjutan'/s", $modal);
        }
        $this->assertStringContainsString('sinkronPenerima', $modal);
        $spk = $this->berkas('app/Controllers/Spk.php');
        $this->assertStringContainsString("?tambah=1", $spk);
        $this->assertStringContainsString("'lanjut') === 'rincian'", $spk);
    }

    public function testTambahBarisSimpanTambahLagiDanChipAcuan(): void
    {
        $panel = $this->berkas('app/Views/spk/_panel_tambah.php');
        $this->assertStringContainsString('Simpan &amp; Tambah Lagi', $panel);
        $this->assertStringContainsString('chip-acuan-baris', $panel);
        $this->assertStringContainsString('total-baris-hidup', $panel);
        $skrip = $this->berkas('app/Views/spk/_skrip.php');
        $this->assertStringContainsString("q.get('tambah') === '1'", $skrip);
        $this->assertStringContainsString("q.get('pajak')", $skrip);
        $spk = $this->berkas('app/Controllers/Spk.php');
        $this->assertStringContainsString("getPost('lagi') === '1'", $spk);
        $this->assertStringContainsString('sumber_acuan', $spk);
    }

    public function testBelumBernomorMassalBerpenjaga(): void
    {
        $view = $this->berkas('app/Views/spk/belum.php');
        $this->assertStringContainsString('belum-bernomor/pasang-massal', $view);
        $this->assertStringContainsString('Pilih Semua Hasil Saring', $view);
        $this->assertStringContainsString('Nilai SPK berubah dari', $view);
        $this->assertStringContainsString('konfirmasi_gedung', $view);
        $spk = $this->berkas('app/Controllers/Spk.php');
        $this->assertStringContainsString('function pasangMassal', $spk);
        $this->assertStringContainsString('function prosesPasang', $spk);
        $this->assertStringContainsString("berstatus Batal — baris tidak bisa dipasangkan", $spk);
        $this->assertStringContainsString('$this->rincianTerkunci($spkId)', $spk);
        $this->assertStringContainsString("'sekolah_id' => \$this->sid()", $spk);
        $this->assertStringContainsString('pasang-belum-bernomor', $spk);
        $routes = $this->berkas('app/Config/Routes.php');
        $this->assertStringContainsString('belum-bernomor/pasang-massal', $routes);
    }

    public function testSurveiNegosiasiLengketSaringKotorCta(): void
    {
        $survei = $this->berkas('app/Views/survei/index.php');
        foreach (['bilah-lengket', 'chip-saring', 'Dipakai kebutuhan', 'data-kotor-teks',
                  'Simpan &amp; Lanjut Negosiasi', 'data-termurah', 'baris-kotor', 'beforeunload'] as $t) {
            $this->assertStringContainsString($t, $survei);
        }
        $nego = $this->berkas('app/Views/negosiasi/index.php');
        foreach (['bilah-lengket', 'chip-saring', 'Ada harga terpilih', 'data-kotor-teks',
                  'Simpan &amp; Lanjut Buat SPK', 'data-hemat', 'isian-salah', 'Belum ada harga terpilih'] as $t) {
            $this->assertStringContainsString($t, $nego);
        }
        $cs = $this->berkas('app/Controllers/Survei.php');
        $this->assertStringContainsString("'lanjut') === 'negosiasi'", $cs);
        $this->assertStringContainsString('tanggalBawaanForm', $cs);
        $cn = $this->berkas('app/Controllers/Negosiasi.php');
        $this->assertStringContainsString("'lanjut') === 'spk'", $cn);
        $this->assertStringContainsString('catatAudit', $cn);
    }

    public function testInvoiceSimpanCatatBayarBerantai(): void
    {
        $modal = $this->berkas('app/Views/invoice/_modal_form.php');
        $this->assertStringContainsString("'kedua_teks' => 'Simpan & Catat Bayar'", $modal);
        $inv = $this->berkas('app/Controllers/Invoice.php');
        $this->assertStringContainsString("'lanjut') === 'bayar'", $inv);
        $this->assertStringContainsString("invoice?tab=jurnal&invoice=' . \$invoiceId", $inv);
    }
}
