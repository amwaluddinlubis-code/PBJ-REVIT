<?php

namespace Tests\Unit;

use App\Libraries\AksesMenu;
use CodeIgniter\Database\Database;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Penjaga penyederhanaan Belanja Paket 3 (13 Des 2026): Register SPK
 * saring tahap rantai berjumlah (server, konsisten cari/paginasi/
 * CSV), Dokumen daftar kerja belum lengkap di atas + lengkap
 * terlipat, Detail SPK chip Bayar/Dokumen di kepala, Invoice+Jurnal
 * dua tab satu halaman (rute lama redirect, hak lama dihormati).
 *
 * @internal
 */
final class BelanjaPaket3Test extends CIUnitTestCase
{
    private function berkas(string $rel): string
    {
        return (string) file_get_contents(ROOTPATH . $rel);
    }

    public function testTahapRantaiBolonganPertama(): void
    {
        $dasar = ['status' => 'Aktif', 'jumlah' => 3, 'terbap' => 3, 'bast_jml' => 1,
            'bap_belum_bast' => 0, 'inv_total' => 1, 'inv_belum_bayar' => 0];
        $this->assertSame('selesai', tahapRantaiSpk($dasar)['kunci']);
        $this->assertSame('batal', tahapRantaiSpk(['status' => 'Batal'] + $dasar)['kunci']);
        // Tanpa rincian / BAP belum mencakup semua = Belum BAP, walau
        // invoice sudah terbayar (rantai bolong tidak menyamar Selesai).
        $this->assertSame('belum-bap', tahapRantaiSpk(['jumlah' => 0, 'terbap' => 0] + $dasar)['kunci']);
        $this->assertSame('belum-bap', tahapRantaiSpk(['terbap' => 2] + $dasar)['kunci']);
        $this->assertSame('belum-bast', tahapRantaiSpk(['bast_jml' => 0] + $dasar)['kunci']);
        $this->assertSame('belum-bast', tahapRantaiSpk(['bap_belum_bast' => 1] + $dasar)['kunci']);
        $this->assertSame('belum-invoice', tahapRantaiSpk(['inv_total' => 0] + $dasar)['kunci']);
        $this->assertSame('belum-bayar', tahapRantaiSpk(['inv_belum_bayar' => 1] + $dasar)['kunci']);
        $this->assertSame(
            ['belum-bap', 'belum-bast', 'belum-invoice', 'belum-bayar', 'selesai', 'batal'],
            array_keys(daftarTahapRantaiSpk())
        );
    }

    public function testRegisterSaringTahapServerBerjumlah(): void
    {
        $spk = $this->berkas('app/Controllers/Spk.php');
        $this->assertStringContainsString('AS terbap', $spk);
        $this->assertStringContainsString('AS bast_jml', $spk);
        $this->assertStringContainsString('AS bap_belum_bast', $spk);
        $this->assertStringContainsString("getGet('tahap')", $spk);
        $this->assertStringContainsString("'hitung_tahap'", $spk);
        // Baris dirender = hasil saring (cari/paginasi/CSV klien sama).
        $this->assertStringContainsString("'spk'           => \$spkTampil", $spk);

        $view = $this->berkas('app/Views/spk/index.php');
        $this->assertStringContainsString('chip-saring', $view);
        $this->assertStringContainsString("base_url('spk?tahap=' . \$kunciTahap)", $view);
        $this->assertStringContainsString('hitung_tahap', $view);
        $this->assertStringContainsString('Tidak ada SPK pada tahap', $view);
    }

    public function testUrutanBawaanRegisterStatusLaluNomor(): void
    {
        // Status turunan dari hitungan invoice (statusSpk): Aktif
        // tanpa invoice, Menunggu Bayar ada belum lunas, Selesai
        // semua lunas berjurnal, Batal penanda tersimpan.
        $buat = static fn (int $nomor, array $x = []) => $x + [
            'nomor' => $nomor, 'status' => 'Aktif',
            'inv_total' => 0, 'inv_belum_bayar' => 0, 'inv_lunas' => 0,
            'jumlah' => 1, 'terbap' => 0, 'bast_jml' => 0, 'bap_belum_bast' => 0,
        ];
        $spk = [
            $buat(9, ['status' => 'Batal']),
            $buat(7, ['inv_total' => 1, 'inv_lunas' => 1, 'terbap' => 1, 'bast_jml' => 1]),
            $buat(5),
            $buat(3, ['inv_total' => 1, 'inv_belum_bayar' => 1, 'terbap' => 1, 'bast_jml' => 1]),
            $buat(2),
            $buat(8, ['status' => 'Batal']),
            $buat(4, ['inv_total' => 2, 'inv_lunas' => 2, 'terbap' => 1, 'bast_jml' => 1]),
            $buat(6, ['inv_total' => 1, 'inv_belum_bayar' => 1, 'terbap' => 1, 'bast_jml' => 1]),
        ];
        $urut = urutRegisterSpk($spk);
        // Aktif (2,5) -> Menunggu Bayar (3,6) -> Selesai (4,7) -> Batal (8,9).
        $this->assertSame([2, 5, 3, 6, 4, 7, 8, 9], array_column($urut, 'nomor'));

        // Saring tahap sesudah pengurutan mempertahankan urutan bawaan.
        foreach ($urut as &$r) {
            $r['tahap'] = tahapRantaiSpk($r);
        }
        unset($r);
        $belumBap = array_values(array_filter($urut, static fn ($r) => $r['tahap']['kunci'] === 'belum-bap'));
        $this->assertSame([2, 5], array_column($belumBap, 'nomor'));
        $selesai = array_values(array_filter($urut, static fn ($r) => $r['tahap']['kunci'] === 'selesai'));
        $this->assertSame([4, 7], array_column($selesai, 'nomor'));

        // Register memakai helper ini sebelum saring; urutan kolom
        // manual tetap milik paginasi.js (klik header).
        $ctl = $this->berkas('app/Controllers/Spk.php');
        $this->assertStringContainsString('$spk = urutRegisterSpk($spk);', $ctl);
        $this->assertLessThan(
            strpos($ctl, "getGet('tahap')"),
            strpos($ctl, 'urutRegisterSpk($spk)')
        );
    }

    public function testDokumenDaftarKerja(): void
    {
        $dok = $this->berkas('app/Controllers/Dokumen.php');
        $this->assertStringContainsString('dokumen_lengkap', $dok);
        $this->assertStringContainsString('dokumen_alasan', $dok);
        $this->assertStringContainsString('belum tertaut BAP', $dok);
        $this->assertStringContainsString('usort($spk', $dok);

        $view = $this->berkas('app/Views/dokumen/index.php');
        $this->assertStringContainsString('Perlu dilengkapi (', $view);
        $this->assertStringContainsString('Sudah lengkap (', $view);
        $this->assertStringContainsString('<details class="panel-lipat"', $view);
        // Aksi langsung + hapus terbatas sebelum tertaut invoice tetap.
        $this->assertStringContainsString('Buat BAP', $view);
        $this->assertStringContainsString('Buat BAST', $view);
        $this->assertStringContainsString('dokumen/bap-hapus/', $view);
        $this->assertStringContainsString('dokumen/bast-hapus/', $view);
        // Sel BAP/BAST tidak lagi nowrap meluber (Cetak SPK terlihat).
        $this->assertStringNotContainsString("'gaya' => 'white-space:nowrap'", $view);
    }

    public function testDetailChipBayarDokumenKepala(): void
    {
        $view = $this->berkas('app/Views/spk/_panel_ringkasan.php');
        $this->assertStringContainsString('chip-aksi-kepala', $view);
        $this->assertStringContainsString("invoice?tab=jurnal&invoice=' . \$idInvChip", $view);
        $this->assertStringContainsString('Bayar: menunggu invoice', $view);
        $this->assertStringContainsString('Buat BAP', $view);
        $this->assertStringContainsString('Buat BAST', $view);
        $this->assertStringContainsString('Buat Invoice', $view);
        $this->assertStringContainsString('Ubah Invoice', $view);
        $this->assertStringContainsString('Cetak Invoice', $view);
        $this->assertStringContainsString('cetak-bap/', $view);
        $this->assertStringContainsString('cetak-bast/', $view);
    }

    public function testInvoiceJurnalDuaTabSatuHalaman(): void
    {
        $inv = $this->berkas('app/Controllers/Invoice.php');
        $this->assertStringContainsString("getGet('tab') === 'jurnal'", $inv);
        $this->assertStringContainsString('function jurnalLama()', $inv);
        $this->assertStringContainsString("'invoice?tab=jurnal' . (\$invoice > 0 ? '&invoice='", $inv);
        $this->assertStringContainsString('private function halamanJurnal()', $inv);
        // Endpoint POST jurnal tidak berubah (satu pintu kas sama).
        $routes = $this->berkas('app/Config/Routes.php');
        $this->assertStringContainsString("'invoice/jurnal', 'Invoice::jurnalLama'", $routes);
        $this->assertStringContainsString("'invoice/jurnal-tambah'", $routes);
        $this->assertStringContainsString("'invoice/jurnal-ubah'", $routes);
        $this->assertStringContainsString("'invoice/jurnal-hapus/(:num)'", $routes);

        $tab = $this->berkas('app/Views/invoice/_tab.php');
        $this->assertStringContainsString('Register Invoice', $tab);
        $this->assertStringContainsString('Jurnal Pembayaran', $tab);
        $this->assertStringContainsString("base_url('invoice?tab=jurnal')", $tab);
        $this->assertStringContainsString("include('invoice/_tab')", $this->berkas('app/Views/invoice/index.php'));
        $this->assertStringContainsString("include('invoice/_tab')", $this->berkas('app/Views/invoice/jurnal.php'));

        // Sidebar satu item + breadcrumb induk.
        $sidebar = $this->berkas('app/Views/layout/_sidebar.php');
        $this->assertSame(1, substr_count($sidebar, 'Invoice &amp; Pembayaran'));
        $this->assertStringContainsString("['Keuangan', 'Invoice & Pembayaran']", $this->berkas('app/Views/layout/_atas.php'));
        // Kunci lama keluar katalog, induk tetap.
        $this->assertNotContains('jurnal', AksesMenu::semuaKunci());
        $this->assertContains('invoice', AksesMenu::semuaKunci());
    }

    public function testHakLamaJurnalTetapMembukaInvoice(): void
    {
        $db = (new Database())->load([
            'DSN' => '', 'hostname' => '', 'username' => '', 'password' => '',
            'database' => ':memory:', 'DBDriver' => 'SQLite3', 'DBPrefix' => '',
            'pConnect' => false, 'DBDebug' => true, 'charset' => 'utf8',
            'DBCollat' => 'utf8_general_ci', 'swapPre' => '', 'encrypt' => false,
            'compress' => false, 'strictOn' => true, 'failover' => [], 'port' => 3306,
        ], 'belanja_paket3_uji');
        $db->query('CREATE TABLE akses_menu (id INTEGER PRIMARY KEY, peran VARCHAR(30), menu VARCHAR(60), boleh INTEGER)');
        $db->table('akses_menu')->insertBatch([
            ['peran' => 'operator', 'menu' => 'invoice', 'boleh' => 0],
            ['peran' => 'operator', 'menu' => 'jurnal', 'boleh' => 1],
            ['peran' => 'pelaksana', 'menu' => 'invoice', 'boleh' => 0],
            ['peran' => 'pelaksana', 'menu' => 'jurnal', 'boleh' => 0],
        ]);
        $this->assertTrue(AksesMenu::petaUntukPeran($db, 'operator')['invoice']);
        $this->assertFalse(AksesMenu::petaUntukPeran($db, 'pelaksana')['invoice']);
    }
}
