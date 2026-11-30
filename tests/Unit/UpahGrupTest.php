<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\TestableBaseController;

/**
 * Pengelompokan pembayaran upah (keputusan Wilda 30 Nov 2026): satu
 * transaksi (Pekerja + Tukang satu formulir, terikat grup_id) menjadi
 * satu baris Buku Kas/tabel upah; baris lama tanpa grup tetap tunggal;
 * uraian menampilkan keterangan; lantai tanggal edit mengecualikan
 * seluruh baris anggota transaksi.
 */
class UpahGrupTest extends CIUnitTestCase
{
    private TestableBaseController $ctrl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ctrl = new TestableBaseController();
    }

    private function baris(int $id, ?int $grup, string $jenis, float $oh, float $tarif, ?string $ket = null, ?string $penerima = null, string $tgl = '2026-05-18'): array
    {
        return [
            'id' => $id, 'grup_id' => $grup, 'tanggal' => $tgl, 'jenis_tenaga' => $jenis,
            'orang_hari' => $oh, 'tarif' => $tarif, 'jumlah' => $oh * $tarif,
            'keterangan' => $ket, 'penerima' => $penerima,
            'created_at' => '2026-05-18 09:00:00',
        ];
    }

    public function testKelompokUpah(): void
    {
        $rows = [
            $this->baris(10, 10, 'Pekerja', 12.5, 93578, 'Pembayaran Upah dan Pekerja minggu ke-3'),
            $this->baris(11, 10, 'Tukang', 4, 125000, 'Pembayaran Upah dan Pekerja minggu ke-3'),
            $this->baris(7, null, 'Pekerja', 2, 90000, null, 'Sarmin', '2026-05-10'),
            $this->baris(8, null, 'Tukang Batu', 1, 110000, null, 'Budi', '2026-05-10'),
        ];
        $grup = $this->ctrl->pubKelompokUpah($rows);
        $this->assertCount(3, $grup);
        // Pasangan bergrup: satu transaksi, total gabungan.
        $this->assertSame(10, $grup[0]['kunci']);
        $this->assertSame('Pembayaran Upah dan Pekerja minggu ke-3', $grup[0]['keterangan']);
        $this->assertSame(10, (int) $grup[0]['pekerja']['id']);
        $this->assertSame(11, (int) $grup[0]['tukang']['id']);
        $this->assertSame(1669725.0, $grup[0]['jumlah']);
        $this->assertCount(2, $grup[0]['baris']);
        // Baris lama tanpa grup: transaksi tunggal berkunci id-nya.
        $this->assertSame(7, $grup[1]['kunci']);
        $this->assertSame(7, (int) $grup[1]['pekerja']['id']);
        $this->assertNull($grup[1]['tukang']);
        // Jenis varian lama dikanonkan ke Tukang.
        $this->assertSame(8, $grup[2]['kunci']);
        $this->assertSame(8, (int) $grup[2]['tukang']['id']);
        // Tanpa grup_id sama sekali (sebelum migrasi): tetap tunggal.
        $tanpaKolom = $this->baris(3, null, 'Pekerja', 1, 90000);
        unset($tanpaKolom['grup_id']);
        $this->assertSame(3, $this->ctrl->pubKelompokUpah([$tanpaKolom])[0]['kunci']);
    }

    public function testUraianUpahGrup(): void
    {
        $grup = $this->ctrl->pubKelompokUpah([
            $this->baris(10, 10, 'Pekerja', 12.5, 93578, 'Pembayaran Upah dan Pekerja minggu ke-3'),
            $this->baris(11, 10, 'Tukang', 4, 125000, 'Pembayaran Upah dan Pekerja minggu ke-3'),
        ])[0];
        // Keterangan ditampilkan apa adanya.
        $this->assertSame('Pembayaran Upah dan Pekerja minggu ke-3', $this->ctrl->pubUraianUpahGrup($grup));
        // Tanpa keterangan: disusun dari jenis + OH.
        $grup2 = $this->ctrl->pubKelompokUpah([
            $this->baris(10, 10, 'Pekerja', 12.5, 93578),
            $this->baris(11, 10, 'Tukang', 4, 125000),
        ])[0];
        $this->assertSame('Pembayaran Upah Pekerja 12,5 OH & Tukang 4 OH', $this->ctrl->pubUraianUpahGrup($grup2));
        // Baris tunggal lama berpenerima: format lama dipertahankan.
        $grup3 = $this->ctrl->pubKelompokUpah([$this->baris(7, null, 'Pekerja', 2, 90000, null, 'Sarmin')])[0];
        $this->assertSame('Upah Pekerja — Sarmin (2 OH × Rp 90.000)', $this->ctrl->pubUraianUpahGrup($grup3));
        // Baris tunggal tanpa keterangan/penerima.
        $grup4 = $this->ctrl->pubKelompokUpah([$this->baris(9, null, 'Tukang', 3, 120000)])[0];
        $this->assertSame('Pembayaran Upah Tukang 3 OH', $this->ctrl->pubUraianUpahGrup($grup4));
    }

    public function testLantaiMengecualikanSeluruhAnggotaGrup(): void
    {
        $daftar = [
            ['tabel' => 'upah_bayar', 'id' => 10, 'tanggal' => '2026-05-18'],
            ['tabel' => 'upah_bayar', 'id' => 11, 'tanggal' => '2026-05-18'],
            ['tabel' => 'kas_transaksi', 'id' => 5, 'tanggal' => '2026-05-15'],
        ];
        // Tanpa pengecualian: lantai = pencatatan terakhir.
        $this->assertSame('2026-05-18', $this->ctrl->pubLantaiDariDaftarTanggal($daftar, '2026-05-01'));
        // Mengecualikan kedua anggota grup: lantai turun ke pencatatan lain.
        $this->assertSame('2026-05-15', $this->ctrl->pubLantaiDariDaftarTanggal($daftar, '2026-05-01', 'upah_bayar', null, [10, 11]));
        // Pengecualian satu id lama tetap berlaku.
        $this->assertSame('2026-05-18', $this->ctrl->pubLantaiDariDaftarTanggal($daftar, '2026-05-01', 'upah_bayar', 10));
    }
}
