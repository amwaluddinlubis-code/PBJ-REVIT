<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\TestableBaseController;

/**
 * Penjaga Belanja Paket 1 (13 Des 2026): satu aturan tanggal bawaan +
 * label asal, helper modal (Batal abu, chip nomor, tombol kedua),
 * modal Buat BAP/BAST terisi awal (tidak langsung tercipta), hapus
 * dokumen terbatas, Invoice alasan tidak layak + Status dicabut,
 * Jurnal preselect + pratinjau bruto->neto, zona bahaya terlipat.
 */
class BelanjaPaket1Test extends CIUnitTestCase
{
    private function berkas(string $rel): string
    {
        return (string) file_get_contents(ROOTPATH . $rel);
    }

    public function testSatuAturanTanggalBawaan(): void
    {
        $ctrl = new TestableBaseController();
        $bt = ['ym' => '2026-05', 'awal' => '2026-05-01', 'akhir' => '2026-05-31', 'label' => 'Mei 2026'];
        // Warisan di Bulan Terbuka dipakai + asal disebut.
        [$tgl, $asal] = $ctrl->pubTanggalBawaanDari('2026-05-19', $bt, '2026-05-20', null, 'tanggal BAST');
        $this->assertSame('2026-05-19', $tgl);
        $this->assertStringContainsString('tanggal BAST', $asal);
        // Warisan di luar bulan -> hari ini bila di Bulan Terbuka.
        [$tgl] = $ctrl->pubTanggalBawaanDari('2026-04-19', $bt, '2026-05-20');
        $this->assertSame('2026-05-20', $tgl);
        // Hari ini di luar Bulan Terbuka -> awal Bulan Terbuka.
        [$tgl, $asal] = $ctrl->pubTanggalBawaanDari(null, $bt, '2026-12-13');
        $this->assertSame('2026-05-01', $tgl);
        $this->assertStringContainsString('Bulan Terbuka', $asal);
        // Lantai menaikkan, dijepit akhir Bulan Terbuka.
        [$tgl] = $ctrl->pubTanggalBawaanDari(null, $bt, '2026-05-02', '2026-05-19', 'tanggal BAST');
        $this->assertSame('2026-05-19', $tgl);
        [$tgl, $asal] = $ctrl->pubTanggalBawaanDari(null, $bt, '2026-05-02', '2026-06-19', 'tanggal BAST');
        $this->assertSame('2026-05-31', $tgl);
        $this->assertStringContainsString('dijepit', $asal);
    }

    public function testHelperModalBatalAbuChipDanTombolKedua(): void
    {
        $common = $this->berkas('app/Common.php');
        $this->assertStringContainsString('class="tombol abu" data-fm-tutup', $common);
        $this->assertStringContainsString('$jenis === ' . chr(39) . 'chip' . chr(39), $common);
        $this->assertStringContainsString('chip-nomor', $common);
        $this->assertStringContainsString('data-fm-simpan-kedua', $common);
        $js = $this->berkas('public/assets/form-modal.js');
        $this->assertStringContainsString('j.alih', $js);
        // Klik latar tetap tidak menutup modal.
        $this->assertStringContainsString('Klik latar/backdrop TIDAK menutup modal', $js);
        $css = $this->berkas('public/assets/app.css');
        $this->assertStringContainsString('html.gelap .mk-kartu input', $css);
    }

    public function testFormModalRenderFieldChipLipat(): void
    {
        $html = form_modal([
            'id' => 'modal-uji', 'aksi' => 'http://localhost/uji', 'judul' => 'Uji',
            'kolom' => [
                ['nama' => 'paket', 'label' => 'Paket'],
                ['nama' => 'nomor_chip', 'label' => 'Nomor', 'jenis' => 'chip', 'nilai' => '001 · otomatis'],
                ['nama' => 'nomor', 'label' => 'Nomor Koreksi', 'jenis' => 'angka', 'lipat' => 'Lanjutan'],
            ],
            'tombol' => ['kedua_teks' => 'Simpan & Lanjut'],
        ]);
        $this->assertStringContainsString('name="paket"', $html);
        $this->assertStringContainsString('chip-nomor', $html);
        $this->assertStringContainsString('001 · otomatis', $html);
        $this->assertStringContainsString('<details class="fm-lipat', $html);
        $this->assertStringContainsString('data-fm-simpan-kedua', $html);
        $this->assertStringContainsString('class="tombol abu" data-fm-tutup', $html);
    }

    public function testBuatBapBastModalTerisiAwalDanHapusTerbatas(): void
    {
        $dok = $this->berkas('app/Views/dokumen/index.php');
        $this->assertStringNotContainsString("base_url('dokumen/bap-buat/'", $dok);
        $this->assertStringNotContainsString("base_url('dokumen/bast-buat/'", $dok);
        $this->assertStringContainsString('bukaBuatDokumen', $dok);
        $modal = $this->berkas('app/Views/dokumen/_modal_buat.php');
        $this->assertStringContainsString('otomatis dari server', $modal);
        $this->assertStringContainsString('sekalian_bast', $modal);
        $ctrl = $this->berkas('app/Controllers/Dokumen.php');
        $this->assertStringContainsString('function bapHapus', $ctrl);
        $this->assertStringContainsString('function bastHapus', $ctrl);
        $this->assertStringContainsString('sudah tertaut invoice', $ctrl);
        $this->assertStringContainsString('galatBulanTertutup($tanggal)', $ctrl);
        $panel = $this->berkas('app/Views/spk/_panel_bap_bast.php');
        $this->assertStringNotContainsString("base_url('dokumen/bap-buat/'", $panel);
        $this->assertStringContainsString('bukaBuatDokumen', $panel);
    }

    public function testInvoiceAlasanStatusDicabutDanJurnalPratinjau(): void
    {
        $modal = $this->berkas('app/Views/invoice/_modal_form.php');
        $this->assertStringNotContainsString("'nama' => 'status', 'label' => 'Status', 'jenis' => 'pilihan'", $modal);
        $this->assertStringContainsString('Tidak bisa di-invoice', $modal);
        $this->assertStringContainsString('Nilai Tagihan (bruto)', $modal);
        $this->assertStringContainsString('otomatis dari server', $modal);
        $jurnal = $this->berkas('app/Views/invoice/jurnal.php');
        $this->assertStringContainsString('pratinjau-jurnal', $jurnal);
        $this->assertStringContainsString('Neto dibayar ke penyedia', $jurnal);
        $this->assertStringContainsString('if (invoicePilih) window.bukaJurnalBaru();', $jurnal);
        $ctrl = $this->berkas('app/Controllers/Invoice.php');
        $this->assertStringContainsString('pesan_pilih', $ctrl);
        $this->assertStringContainsString('nomorInvoiceBerikutnya', $ctrl);
    }

    public function testZonaBahayaTerlipat(): void
    {
        foreach (['app/Views/spk/index.php', 'app/Views/invoice/index.php', 'app/Views/survei/index.php', 'app/Views/negosiasi/index.php'] as $f) {
            $this->assertStringContainsString('zona-bahaya-lipat', $this->berkas($f), $f);
        }
    }
}
