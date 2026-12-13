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
        // Modal Tambah Baris dirender di detail.php di luar panel
        // (keputusan Wilda 13 Des 2026), bukan panel terpisah.
        $this->assertStringContainsString("include('spk/_panel_tambah')", $detail);
        $this->assertStringContainsString('Batalkan SPK', $detail);

        $barang = (string) file_get_contents($root . 'app/Views/spk/_panel_barang.php');
        $this->assertStringContainsString('+ Tambah Baris', $barang);
        $this->assertStringContainsString('bukaTambahBaris()', $barang);
        // Kotak edit qty koma desimal sama seperti tampilan kolom QTY.
        $this->assertStringContainsString("number_format((float) \$d['qty'], 2, ',', '')", $barang);

        $tambah = (string) file_get_contents($root . 'app/Views/spk/_panel_tambah.php');
        $this->assertStringNotContainsString('panel-lipat', $tambah);
        $this->assertStringContainsString('Tambah Baris Barang', $tambah);
        $this->assertStringContainsString('modal-tambah-baris', $tambah);
        $this->assertStringContainsString("base_url('spk/detail-tambah/'", $tambah);
        $this->assertStringContainsString('data-select-cari', $tambah);
        $this->assertStringContainsString('type="checkbox" name="pajak"', $tambah);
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
        // Endpoint tidak berubah; Buat BAP/BAST kini membuka modal
        // terisi awal (partial bersama dokumen/_modal_buat), dokumen
        // tercipta saat modal disimpan — bukan langsung dari panel.
        $modalBuat = (string) file_get_contents($root . 'app/Views/dokumen/_modal_buat.php');
        $this->assertStringContainsString("base_url('dokumen/bap-buat/'", $modalBuat);
        $this->assertStringContainsString("base_url('dokumen/bast-buat/'", $modalBuat);
        $this->assertStringContainsString('bukaBuatDokumen', $bapBast);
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
        $this->assertStringContainsString('data-lipat-id="spk-detail-ketentuan-juknis-v2"', $ketentuan);
        $this->assertStringNotContainsString('data-lipat-id="spk-detail-ketentuan-juknis-v2" open', $ketentuan);
    }

    public function testKerapianEfisiensiDanModalTambahBaris(): void
    {
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        // Stepper: garis hanya sebaris bulatan, label di bawahnya;
        // tautan tahap seragam "Lihat".
        $alur = (string) file_get_contents($root . 'app/Views/spk/_panel_alur.php');
        $this->assertStringContainsString('stepper-kepala', $alur);
        $this->assertStringContainsString('stepper-garis', $alur);
        $this->assertStringContainsString('Lihat pembayaran', $alur);
        $this->assertStringNotContainsString('Buka Jurnal Pembayaran', $alur);
        $appCss = (string) file_get_contents($root . 'public/assets/app.css');
        $this->assertStringContainsString('.stepper-tahap{flex:1 1 0;min-width:0;display:flex;flex-direction:column', $appCss);
        $this->assertStringNotContainsString('.stepper-tahap::before', $appCss);
        $this->assertStringContainsString('.baris-tanggal-aksi', $appCss);
        $this->assertStringContainsString('button.bahaya-garis', $appCss);
        $this->assertStringContainsString('.tombol-info{width:32px;height:32px}', $appCss);

        // Ringkasan: langkah berikutnya, lencana utuh, sublabel cetak,
        // Cetak Penyedia nonaktif bila penyedia kosong.
        $ringkasan = (string) file_get_contents($root . 'app/Views/spk/_panel_ringkasan.php');
        $this->assertStringContainsString('langkah-berikutnya', $ringkasan);
        $this->assertStringContainsString('Berikutnya: lengkapi penyedia', $ringkasan);
        $this->assertStringContainsString('tanpa pekerja &amp; peruntukan', $ringkasan);
        $this->assertStringContainsString('lengkap, untuk internal', $ringkasan);
        $this->assertStringContainsString('isi penyedia dulu', $ringkasan);
        // Informasi SPK dua kolom label : nilai.
        $this->assertStringContainsString('info-spk', $ringkasan);
        $this->assertStringContainsString('info-label">Tanggal SPK', $ringkasan);
        $this->assertStringContainsString('info-label">Periode Pelaksanaan', $ringkasan);

        // Dua jalur BAP berjudul jelas; sekaligus tidak di subkartu
        // Invoice; invoice hanya pada tahapnya; tanggal bawaan aman.
        $bapBast = (string) file_get_contents($root . 'app/Views/spk/_panel_bap_bast.php');
        $this->assertStringContainsString('Jalur bertahap', $bapBast);
        $this->assertStringContainsString('Jalur sekaligus', $bapBast);
        $this->assertStringContainsString('baris-tanggal-aksi', $bapBast);
        $this->assertStringContainsString('$tglTerimaBawaan', $bapBast);
        $this->assertStringContainsString('if ($adaBast || ! empty($tuntas[\'invoice\']))', $bapBast);
        $this->assertStringContainsString('Cetak SPJ (Surat Pertanggungjawaban) Lengkap', $bapBast);
        $this->assertLessThan(
            strpos($bapBast, 'Jalur sekaligus'),
            strpos($bapBast, 'Jalur bertahap')
        );

        // Mode edit per baris + kolom Kode bersyarat + Hapus garis tepi.
        $barang = (string) file_get_contents($root . 'app/Views/spk/_panel_barang.php');
        $this->assertStringContainsString('data-baris-detail', $barang);
        $this->assertStringContainsString('data-ubah-baris', $barang);
        $this->assertStringContainsString('$adaKode', $barang);
        $this->assertStringContainsString('tombol_hapus(', $barang);
        $this->assertStringContainsString("base_url('spk/detail-ubah/'", $barang);
        $this->assertStringContainsString("base_url('spk/detail-hapus/'", $barang);

        // Ceklis panah atas + tanpa cari/paginasi; tenaga keterangan
        // seragam sekali + OH diperluas; lipat id versi baru.
        $ceklis = (string) file_get_contents($root . 'app/Views/spk/_panel_ceklis.php');
        $this->assertStringContainsString("' ↑</a>'", $ceklis);
        $this->assertStringContainsString("'cari' => false", $ceklis);
        $this->assertStringContainsString("'paginasi' => false", $ceklis);
        $tenaga = (string) file_get_contents($root . 'app/Views/spk/_panel_tenaga.php');
        $this->assertStringContainsString('$ketSeragam', $tenaga);
        $this->assertStringContainsString('OH = orang-hari', $tenaga);
        $peruntukan = (string) file_get_contents($root . 'app/Views/spk/_panel_peruntukan.php');
        $this->assertStringContainsString('spk-detail-peruntukan-bahan-v2', $peruntukan);
        $ketentuan = (string) file_get_contents($root . 'app/Views/spk/_panel_ketentuan.php');
        $this->assertStringContainsString('Juknis (Petunjuk Teknis)', $ketentuan);
        $this->assertStringContainsString('<ul', $ketentuan);
    }
}
