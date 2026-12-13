<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Audit GUI halaman detail SPK (13 Des 2026, semua usulan Wilda):
 * stepper Progres berstatus selesai/kini/menunggu, satu tombol
 * primer per keadaan di panel BAP/BAST/Invoice, urutan panel
 * mengikuti alur (Tambah Baris menyatu di panel Baris Barang,
 * Tenaga sebelum BAP, Ceklis berprogres, Juknis terlipat, Batalkan
 * SPK di zona bahaya akhir halaman), label Cetak Penyedia/Pengingat,
 * dan utilitas Tailwind yang dulu hilang dari CSS hasil build.
 */
class DetailSpkGuiTest extends CIUnitTestCase
{
    public function testStepperProgresDanUtilitasTailwind(): void
    {
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        $alur = (string) file_get_contents($root . 'app/Views/spk/_panel_alur.php');
        $this->assertStringContainsString('stepper-spk', $alur);
        $this->assertStringContainsString('aria-current="step"', $alur);
        $this->assertStringNotContainsString('md:grid-cols-5', $alur);

        // Akar masalah render vertikal: utilitas belum ada di CSS
        // hasil build. Kelima utilitas yang hilang kini terdaftar,
        // dan sumber build input.css tersimpan di repo.
        $tailwind = (string) file_get_contents($root . 'public/assets/tailwind.css');
        foreach (['.gap-2', '.gap-x-5', '.gap-y-2', '.md\\:grid-cols-3', '.md\\:grid-cols-5'] as $kelas) {
            $this->assertStringContainsString($kelas, $tailwind, "Utilitas {$kelas} hilang dari tailwind.css");
        }
        $this->assertFileExists($root . 'input.css');

        $appCss = (string) file_get_contents($root . 'public/assets/app.css');
        $this->assertStringContainsString('.stepper-tahap.kini .stepper-bulat', $appCss);
        $this->assertStringContainsString('html.gelap .stepper-tahap.selesai .stepper-bulat', $appCss);
    }

    public function testUrutanPanelDanZonaBahaya(): void
    {
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $detail = (string) file_get_contents($root . 'app/Views/spk/detail.php');

        // Fragmen subjudul lama "/ SPK Nomor …" sudah dibuang.
        $this->assertStringNotContainsString('SPK Nomor', $detail);

        $urutan = [
            '_panel_ringkasan', '_panel_alur', '_panel_barang',
            '_panel_peruntukan', '_panel_tenaga', '_panel_bap_bast',
            '_panel_ceklis', '_panel_ketentuan', 'zona-bahaya',
        ];
        $posisi = -1;
        foreach ($urutan as $penanda) {
            $baru = strpos($detail, $penanda);
            $this->assertNotFalse($baru, "Penanda {$penanda} tidak ada di detail.php");
            $this->assertGreaterThan($posisi, $baru, "Urutan panel {$penanda} tidak mengikuti alur");
            $posisi = $baru;
        }
        // Tambah Baris tidak lagi panel terpisah di detail.php.
        $this->assertStringNotContainsString('_panel_tambah', $detail);
        $this->assertStringContainsString('Batalkan SPK', $detail);

        $barang = (string) file_get_contents($root . 'app/Views/spk/_panel_barang.php');
        $this->assertStringContainsString("include('spk/_panel_tambah')", $barang);
        // Kotak edit qty koma desimal sama seperti tampilan kolom QTY.
        $this->assertStringContainsString("number_format((float) \$d['qty'], 2, ',', '')", $barang);

        $tambah = (string) file_get_contents($root . 'app/Views/spk/_panel_tambah.php');
        $this->assertStringNotContainsString('panel-lipat', $tambah);
        $this->assertStringContainsString('Tambah Baris Barang', $tambah);
    }

    public function testSatuAksiUtamaDanLabelCetak(): void
    {
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        $bapBast = (string) file_get_contents($root . 'app/Views/spk/_panel_bap_bast.php');
        $this->assertStringContainsString('Buat BAP+BAST+Invoice Sekaligus', $bapBast);
        $this->assertStringContainsString('Serah Terima (BAST)', $bapBast);
        $this->assertStringContainsString('Pemeriksaan (BAP)', $bapBast);
        $this->assertStringContainsString('tersedia sesudah BAP dibuat', $bapBast);
        $this->assertStringContainsString('awas-tanggal-terima', $bapBast);
        // Endpoint tidak berubah.
        $this->assertStringContainsString("base_url('dokumen/bap-buat/'", $bapBast);
        $this->assertStringContainsString("base_url('dokumen/bast-buat/'", $bapBast);
        $this->assertStringContainsString("base_url('spk/tuntaskan/'", $bapBast);
        $this->assertStringContainsString("base_url('dokumen/cetak-spj/'", $bapBast);

        $ringkasan = (string) file_get_contents($root . 'app/Views/spk/_panel_ringkasan.php');
        $this->assertStringContainsString('Cetak Penyedia', $ringkasan);
        $this->assertStringContainsString('Cetak Pengingat', $ringkasan);
        $this->assertStringNotContainsString('spk/batalkan/', $ringkasan);
        $this->assertStringNotContainsString('(otomatis dari invoice)', $ringkasan);
        $this->assertStringContainsString('menunggu BAP', $ringkasan);

        $peruntukan = (string) file_get_contents($root . 'app/Views/spk/_panel_peruntukan.php');
        $this->assertStringContainsString('(kosong)', $peruntukan);

        $tenaga = (string) file_get_contents($root . 'app/Views/spk/_panel_tenaga.php');
        $this->assertStringContainsString('count($tenaga) > 10', $tenaga);

        $ceklis = (string) file_get_contents($root . 'app/Views/spk/_panel_ceklis.php');
        $this->assertStringContainsString('$ceklisAda', $ceklis);
        $this->assertStringContainsString('count($ceklis)', $ceklis);

        $ketentuan = (string) file_get_contents($root . 'app/Views/spk/_panel_ketentuan.php');
        $this->assertStringNotContainsString('panel-lipat" data-lipat-id="spk-detail-ketentuan-juknis-revitalisasi-untuk-paket" open', $ketentuan);
    }
}
