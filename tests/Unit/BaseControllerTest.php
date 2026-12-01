<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\TestableBaseController;

/**
 * Satuan teks & pajak di BaseController (tidak menyentuh DB: faktorSatuan
 * diuji dengan id bahan 0 → hanya aturan bawaan/manual, bukan kebutuhan DB).
 */
class BaseControllerTest extends CIUnitTestCase
{
    private TestableBaseController $ctrl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ctrl = new TestableBaseController();
    }

    public function testTerbilang(): void
    {
        $this->assertSame('', $this->ctrl->pubTerbilang(0));
        $this->assertSame('Dua Belas', $this->ctrl->pubTerbilang(12));
        $this->assertSame('Dua Puluh Satu', $this->ctrl->pubTerbilang(21));
        $this->assertSame('Seratus', $this->ctrl->pubTerbilang(100));
        $this->assertSame('Seratus Dua Puluh Lima', $this->ctrl->pubTerbilang(125));
        $this->assertSame('Seribu Seratus', $this->ctrl->pubTerbilang(1100));
    }

    public function testRp(): void
    {
        // Tanpa awalan 'Rp' sejak keputusan Wilda 1 Des 2026.
        $this->assertSame('0', $this->ctrl->pubRp(0));
        $this->assertSame('12.346', $this->ctrl->pubRp(12345.67));
        $this->assertSame('1.234.567', $this->ctrl->pubRp(1234567));
    }

    public function testIsiInvoice(): void
    {
        // Teks isi invoice (tooltip Jurnal Pembayaran + keterangan
        // bawaan Catat Bayar) dari rincianBelanjaPerInvoice().
        $rincian = [
            ['nama' => 'Semen', 'satuan' => 'zak', 'qty' => 10.0, 'harga' => 65000.0, 'total' => 650000.0],
            ['nama' => 'Pasir Urug', 'satuan' => 'm3', 'qty' => 1.25, 'harga' => 200000.0, 'total' => 250000.0],
        ];
        $this->assertSame(
            ['Membeli 10 zak Semen @65.000 = 650.000', 'Membeli 1,25 m3 Pasir Urug @200.000 = 250.000'],
            $this->ctrl->pubBarisIsiInvoice($rincian)
        );
        $this->assertSame(
            'Membeli 10 zak Semen @65.000 = 650.000; Membeli 1,25 m3 Pasir Urug @200.000 = 250.000',
            $this->ctrl->pubRingkasanIsiInvoice($rincian)
        );
        // Invoice tanpa rincian: ringkasan kosong (keterangan tetap kosong).
        $this->assertSame([], $this->ctrl->pubBarisIsiInvoice([]));
        $this->assertSame('', $this->ctrl->pubRingkasanIsiInvoice([]));
    }

    public function testKeteranganBayarManual(): void
    {
        // Deteksi uraian belanja manual (keputusan Wilda 1 Des 2026,
        // dikoreksi hari yang sama): manual = keterangan tidak kosong
        // dan berbeda dari ringkasan isi invoice (isian otomatis
        // Catat Bayar). Keterangan manual menjadi uraian baris
        // pembayaran apa adanya (lihat testUraianBayarInvoice);
        // rincian barang pada cetakan tidak lagi disembunyikan.
        $rincian = [
            ['nama' => 'Semen', 'satuan' => 'zak', 'qty' => 10.0, 'harga' => 65000.0, 'total' => 650000.0],
        ];
        $otomatis = $this->ctrl->pubRingkasanIsiInvoice($rincian);
        $this->assertFalse($this->ctrl->pubKeteranganBayarManual('', $rincian));
        $this->assertFalse($this->ctrl->pubKeteranganBayarManual('   ', $rincian));
        $this->assertFalse($this->ctrl->pubKeteranganBayarManual($otomatis, $rincian));
        $this->assertFalse($this->ctrl->pubKeteranganBayarManual('  ' . $otomatis . ' ', $rincian));
        $this->assertTrue($this->ctrl->pubKeteranganBayarManual('Beli semen untuk pondasi RKB', $rincian));
        $this->assertTrue($this->ctrl->pubKeteranganBayarManual($otomatis . ' (tahap 1)', $rincian));
        // Invoice tanpa rincian: keterangan apa pun yang terisi adalah manual.
        $this->assertTrue($this->ctrl->pubKeteranganBayarManual('Pembayaran jasa perencanaan', []));
        $this->assertFalse($this->ctrl->pubKeteranganBayarManual('', []));
    }

    public function testUraianBayarInvoice(): void
    {
        // Koreksi Wilda 1 Des 2026: keterangan manual menjadi uraian
        // baris pembayaran apa adanya — "Pembayaran Invoice 0001
        // (08-05-2026) (SPK 010) · Dibayar pembelian kayu untuk
        // bowplank" cukup menjadi "Dibayar pembelian kayu untuk
        // bowplank". Keterangan kosong/persis isian otomatis memakai
        // uraian berawalan seperti sebelumnya.
        $rincian = [
            ['nama' => 'Kayu Kelas III Balok', 'satuan' => 'm³', 'qty' => 2.0, 'harga' => 3500000.0, 'total' => 7000000.0],
        ];
        $otomatis = $this->ctrl->pubRingkasanIsiInvoice($rincian);
        $this->assertSame(
            'Dibayar pembelian kayu untuk bowplank',
            $this->ctrl->pubUraianBayarInvoice('Dibayar pembelian kayu untuk bowplank', $rincian, 1, '2026-05-08', 10, 'UD. Yogi. S')
        );
        $this->assertSame(
            'Pembayaran Invoice 0001 (08-05-2026) (SPK 010) — UD. Yogi. S',
            $this->ctrl->pubUraianBayarInvoice('', $rincian, 1, '2026-05-08', 10, 'UD. Yogi. S')
        );
        $this->assertSame(
            'Pembayaran Invoice 0001 (08-05-2026) (SPK 010) — UD. Yogi. S · ' . $otomatis,
            $this->ctrl->pubUraianBayarInvoice($otomatis, $rincian, 1, '2026-05-08', 10, 'UD. Yogi. S')
        );
        // Tanpa penyedia dan tanpa tanggal invoice: awalan tetap utuh.
        $this->assertSame(
            'Pembayaran Invoice 0002 (SPK 003)',
            $this->ctrl->pubUraianBayarInvoice('', [], 2, null, 3, null)
        );
        // Invoice tanpa rincian berketerangan terisi = manual.
        $this->assertSame(
            'Pembayaran jasa perencanaan',
            $this->ctrl->pubUraianBayarInvoice('Pembayaran jasa perencanaan', [], 2, null, 3, null)
        );
    }

    public function testKetentuanPbj(): void
    {
        // Nota ≤ Rp10 juta; Kuitansi ≤ Rp50 juta; SPK > Rp50 juta (Juknis 18/2022).
        $this->assertSame(
            ['dokumen' => 'Nota pembelian/pembayaran', 'metode' => 'Pemilihan langsung atau negosiasi harga', 'min_penyedia' => 1, 'materai' => false],
            $this->ctrl->pubKetentuanPbj(1000)
        );
        $this->assertSame(
            ['dokumen' => 'Nota pembelian/pembayaran', 'metode' => 'Pemilihan langsung atau negosiasi harga', 'min_penyedia' => 1, 'materai' => true],
            $this->ctrl->pubKetentuanPbj(5000000)
        );
        $this->assertSame(
            ['dokumen' => 'Kuitansi', 'metode' => 'Pemilihan langsung atau negosiasi harga', 'min_penyedia' => 1, 'materai' => true],
            $this->ctrl->pubKetentuanPbj(10000001)
        );
        $this->assertSame(
            ['dokumen' => 'Kuitansi', 'metode' => 'Pemilihan langsung atau negosiasi harga', 'min_penyedia' => 1, 'materai' => true],
            $this->ctrl->pubKetentuanPbj(50000000)
        );
        $this->assertSame(
            ['dokumen' => 'Surat Perintah Kerja (SPK)', 'metode' => 'Perbandingan harga, kualitas, ketersediaan, dan kemudahan', 'min_penyedia' => 2, 'materai' => true],
            $this->ctrl->pubKetentuanPbj(50000001)
        );
        $this->assertSame(
            ['dokumen' => 'Surat Perintah Kerja (SPK)', 'metode' => 'Perbandingan harga, kualitas, ketersediaan, dan kemudahan', 'min_penyedia' => 3, 'materai' => true],
            $this->ctrl->pubKetentuanPbj(200000002)
        );
    }

    public function testPajakPembelian(): void
    {
        $this->assertSame(['dpp' => 90000.0, 'ppn' => 10000.0, 'pph22' => 0.0, 'dibayar' => 90000.0], $this->ctrl->pubPajakPembelian(100000, 10000));
        $this->assertSame(['dpp' => 2000000.0, 'ppn' => 0.0, 'pph22' => 0.0, 'dibayar' => 2000000.0], $this->ctrl->pubPajakPembelian(2000000, 0));
        $this->assertSame(['dpp' => 5000000.0, 'ppn' => 0.0, 'pph22' => 75000.0, 'dibayar' => 4925000.0], $this->ctrl->pubPajakPembelian(5000000, 0));
        $this->assertSame(['dpp' => 29000000.0, 'ppn' => 1000000.0, 'pph22' => 435000.0, 'dibayar' => 28565000.0], $this->ctrl->pubPajakPembelian(30000000, 1000000));
    }

    public function testPotonganPajak(): void
    {
        $this->assertSame(2000.0, $this->ctrl->pubPotonganPajak('pph23', 100000));
        $this->assertSame(3500.0, $this->ctrl->pubPotonganPajak('pph42-ska', 100000));
        $this->assertSame(6000.0, $this->ctrl->pubPotonganPajak('pph42', 100000));
        $this->assertSame(15000.0, $this->ctrl->pubPotonganPajak('pph21-gol4', 100000));
        $this->assertSame(5000.0, $this->ctrl->pubPotonganPajak('pph21-gol3', 100000));
        $this->assertSame(0.0, $this->ctrl->pubPotonganPajak('pph21-gol2', 100000));
        $this->assertSame(2500.0, $this->ctrl->pubPotonganPajak('pph21-nonpns', 100000));
        $this->assertSame(0.0, $this->ctrl->pubPotonganPajak(null, 100000));
    }

    public function testPph21UpahHarian(): void
    {
        $this->assertSame(0.0, $this->ctrl->pubPph21UpahHarian(450000, 10));
        $this->assertSame(0.0, $this->ctrl->pubPph21UpahHarian(450000, 0));
        $this->assertSame(75000.0, $this->ctrl->pubPph21UpahHarian(600000, 10));
        $this->assertSame(10000.0, $this->ctrl->pubPph21UpahHarian(500000, 4));
    }

    public function testLabelSetor(): void
    {
        $this->assertSame('PPh Pasal 22', $this->ctrl->pubLabelSetor('pph22'));
        $this->assertSame('PPN dipungut', $this->ctrl->pubLabelSetor('ppn'));
        $this->assertSame('PPh Pasal 21', $this->ctrl->pubLabelSetor('pph21'));
        $this->assertSame('PPh Pasal 23', $this->ctrl->pubLabelSetor('pph23'));
        $this->assertSame('PPh Pasal 4 ayat 2', $this->ctrl->pubLabelSetor('pph42'));
        $this->assertSame('Pengembalian sisa dana bantuan (SIMPONI)', $this->ctrl->pubLabelSetor('sisa_dana'));
    }

    public function testOpsiPajakBiayaLain(): void
    {
        $this->assertSame([
            '' => 'Tanpa potongan pajak',
            'pph23' => 'PPh 23 — jasa/sewa (2%)',
            'pph42-ska' => 'PPh 4 ayat 2 — perencana/pengawas ber-SKA (3,5%)',
            'pph42' => 'PPh 4 ayat 2 — perencana/pengawas tanpa SKA (6%)',
            'pph21-gol4' => 'PPh 21 — honor PNS Gol. IV (15%)',
            'pph21-gol3' => 'PPh 21 — honor PNS Gol. III (5%)',
            'pph21-gol2' => 'PPh 21 — honor PNS Gol. II (0%)',
            'pph21-nonpns' => 'PPh 21 — honor non-PNS (5% dari 50%)',
        ], $this->ctrl->pubOpsiPajakBiayaLain());
    }

    public function testFaktorSatuan(): void
    {
        // sk ale komponen → satuan master: 0.02 karena 1 kg = 1/50 zak;
        // faktor sama seperti anggaran AHSP negosiasi→penawaran→RAB.
        $this->assertEqualsWithDelta(0.02, $this->ctrl->pubFaktorSatuan('kg', ['id' => 0, 'nama' => 'Semen', 'satuan' => 'zak']), 1e-9);
        $this->assertEqualsWithDelta(0.02, $this->ctrl->pubFaktorSatuan('kg', ['id' => 0, 'nama' => 'Semen', 'satuan' => '']), 1e-9); // fallback nama 'semen'
        $this->assertEqualsWithDelta(1 / 1400, $this->ctrl->pubFaktorSatuan('kg', ['id' => 0, 'nama' => 'Pasir', 'satuan' => 'm3']), 1e-9);
        $this->assertEqualsWithDelta(1 / 1600, $this->ctrl->pubFaktorSatuan('kg', ['id' => 0, 'nama' => 'Kerikil', 'satuan' => 'm3']), 1e-9);
        $this->assertEqualsWithDelta(1 / 1600, $this->ctrl->pubFaktorSatuan('kg', ['id' => 0, 'nama' => 'Batu', 'satuan' => 'm3']), 1e-9);
        $this->assertEqualsWithDelta(1 / 6, $this->ctrl->pubFaktorSatuan('bh', ['id' => 0, 'nama' => 'Keramik Ubin 40', 'satuan' => 'ktk']), 1e-9);
        $this->assertEqualsWithDelta(1 / 11, $this->ctrl->pubFaktorSatuan('bh', ['id' => 0, 'nama' => 'Keramik Ubin 30', 'satuan' => 'ktk']), 1e-9);
        $this->assertEqualsWithDelta(1 / 16, $this->ctrl->pubFaktorSatuan('bh', ['id' => 0, 'nama' => 'Keramik Ubin 25', 'satuan' => 'ktk']), 1e-9);
        $this->assertEqualsWithDelta(1 / 25, $this->ctrl->pubFaktorSatuan('bh', ['id' => 0, 'nama' => 'Keramik Ubin 20', 'satuan' => 'ktk']), 1e-9);
        $this->assertSame(1.0, $this->ctrl->pubFaktorSatuan('bh', ['id' => 0, 'nama' => 'Cat', 'satuan' => 'bh']));
        $this->assertSame(1.0, $this->ctrl->pubFaktorSatuan(null, ['id' => 0, 'nama' => 'X']));
    }

    public function testAlokasiProporsional(): void
    {
        // Pembagian menurut porsi bobot; jumlahnya persis total.
        $h = $this->ctrl->pubAlokasiProporsional(10.0, [1 => 3.0, 2 => 1.0]);
        $this->assertSame(7.5, $h[1]);
        $this->assertSame(2.5, $h[2]);
        // Sisa pembulatan (3 desimal) diberikan ke bobot terbesar.
        $h = $this->ctrl->pubAlokasiProporsional(1.0, [1 => 1.0, 2 => 1.0, 3 => 1.0]);
        $this->assertEqualsWithDelta(1.0, array_sum($h), 1e-9);
        $this->assertSame(0.334, $h[1]);
        // Bobot nol/negatif dan total nol dilewati.
        $this->assertSame([], $this->ctrl->pubAlokasiProporsional(0.0, [1 => 1.0]));
        $this->assertSame([], $this->ctrl->pubAlokasiProporsional(5.0, [1 => 0.0]));
        $h = $this->ctrl->pubAlokasiProporsional(5.0, [1 => 0.0, 2 => 2.0]);
        $this->assertSame([2 => 5.0], $h);
    }

    public function testPeruntukanDariKontribusi(): void
    {
        // Qty beli dialokasikan menurut kontribusi kotor per pekerjaan;
        // jumlah peruntukan = qty beli (kasus SPK 4: Kayu Kelas III Balok
        // 0,70 RKB + 0,30 Administrasi dibeli 1,00 tergabung).
        $h = $this->ctrl->pubPeruntukanDariKontribusi(1.0, [
            11 => ['gedung_id' => 1, 'kotor' => 0.7],
            12 => ['gedung_id' => 2, 'kotor' => 0.3],
        ]);
        $this->assertCount(2, $h);
        $this->assertEqualsWithDelta(1.0, array_sum(array_column($h, 'qty')), 1e-9);
        $this->assertSame(11, $h[0]['pekerjaan_id']);
        $this->assertSame(1, $h[0]['gedung_id']);
        $this->assertSame(0.7, $h[0]['qty']);
        $this->assertSame(0.3, $h[1]['qty']);
        // Tanpa kontribusi: tidak ada peruntukan pekerjaan.
        $this->assertSame([], $this->ctrl->pubPeruntukanDariKontribusi(2.0, []));
    }

    public function testGalatSaldoDariEntri(): void
    {
        $e = static fn (string $tgl, float $masuk, float $keluar) => ['tanggal' => $tgl, 'masuk' => $masuk, 'keluar' => $keluar];
        // Saldo akhir hari tidak pernah minus sesudah tanggal
        // terdampak (penerimaan mendanai pembayaran + pungutnya): lolos.
        $this->assertNull($this->ctrl->pubGalatSaldoDariEntri([
            $e('2026-05-13', 1043858000, 0),
            $e('2026-05-18', 0, 5600000),
            $e('2026-05-18', 84000, 0),
        ], 'tunai', '2026-05-18'));
        // Keluar melebihi saldo pada tanggal terdampak: ditolak, pesan
        // menyebut saldo minusnya.
        $g = $this->ctrl->pubGalatSaldoDariEntri([
            $e('2026-05-13', 1000000, 0),
            $e('2026-05-18', 0, 5600000),
        ], 'tunai', '2026-05-18');
        $this->assertNotNull($g);
        $this->assertStringContainsString('minus', (string) $g);
        // Minus hanya SEBELUM tanggal terdampak (data lama di luar
        // jangkauan perubahan): tidak dinilai.
        $this->assertNull($this->ctrl->pubGalatSaldoDariEntri([
            $e('2026-04-10', 0, 500000),
            $e('2026-05-13', 1043858000, 0),
            $e('2026-05-18', 0, 5600000),
        ], 'tunai', '2026-05-18'));
        // Minus muncul pada tanggal SESUDAH perubahan (transaksi lain
        // yang sudah tercatat ikut terdampak): ditolak.
        $g = $this->ctrl->pubGalatSaldoDariEntri([
            $e('2026-05-13', 6000000, 0),
            $e('2026-05-18', 0, 5600000),
            $e('2026-05-20', 0, 1000000),
        ], 'bank', '2026-05-18');
        $this->assertNotNull($g);
        $this->assertStringContainsString('20/05/2026', (string) $g);
        // Entri tidak terurut tetap dinilai menurut tanggal.
        $this->assertNull($this->ctrl->pubGalatSaldoDariEntri([
            $e('2026-05-18', 0, 5600000),
            $e('2026-05-13', 1043858000, 0),
        ], 'tunai', '2026-05-18'));
        // Tanpa entri: aman.
        $this->assertNull($this->ctrl->pubGalatSaldoDariEntri([], 'tunai', '2026-05-18'));
    }

    public function testSaldoDanKekuranganDariEntri(): void
    {
        $e = static fn (string $tgl, float $masuk, float $keluar) => ['tanggal' => $tgl, 'masuk' => $masuk, 'keluar' => $keluar];
        $entri = [
            $e('2026-05-13', 100000000, 0),   // tarik tunai masuk
            $e('2026-05-18', 0, 5600000),     // pembayaran bruto
            $e('2026-05-18', 84000, 0),       // pungut PPh 22 hari yang sama
            $e('2026-05-20', 0, 1000000),
        ];
        // Saldo akhir hari: entri pada tanggal itu ikut (nilai bersih
        // per hari termasuk pungut), entri sesudahnya tidak.
        $this->assertSame(0.0, $this->ctrl->pubSaldoDariEntri($entri, '2026-05-12'));
        $this->assertSame(100000000.0, $this->ctrl->pubSaldoDariEntri($entri, '2026-05-13'));
        $this->assertSame(94484000.0, $this->ctrl->pubSaldoDariEntri($entri, '2026-05-18'));
        $this->assertSame(93484000.0, $this->ctrl->pubSaldoDariEntri($entri, '2026-05-31'));
        // Kekurangan = nilai bersih dibayar − saldo pada tanggal bayar.
        $this->assertSame(5516000.0, $this->ctrl->pubKekuranganDariEntri([], '2026-05-18', 5516000.0));
        $this->assertSame(0.0, $this->ctrl->pubKekuranganDariEntri($entri, '2026-05-18', 5516000.0));
        $this->assertSame(516000.0, $this->ctrl->pubKekuranganDariEntri([$e('2026-05-13', 5000000, 0)], '2026-05-18', 5516000.0));
        // Saldo tepat sebesar nilai bersih: tidak kurang.
        $this->assertSame(0.0, $this->ctrl->pubKekuranganDariEntri([$e('2026-05-13', 5516000, 0)], '2026-05-18', 5516000.0));
        // Entri sesudah tanggal bayar tidak menambal kekurangan hari itu.
        $this->assertSame(5516000.0, $this->ctrl->pubKekuranganDariEntri([$e('2026-05-20', 100000000, 0)], '2026-05-18', 5516000.0));
    }

    public function testUrutkanEntriDibuat(): void
    {
        $e = static fn (string $nama, ?string $dibuat, int $id, int $sub = 0, string $tgl = '2026-05-18') => [
            'uraian' => $nama, 'tanggal' => $tgl, 'dibuat' => $dibuat, 'urut_id' => $id, 'urut_sub' => $sub,
        ];
        $entri = [
            $e('dicatat ketiga', '2026-05-20 09:00:00', 3),
            $e('dicatat pertama', '2026-05-18 08:00:00', 1),
            $e('pungut pembayaran', '2026-05-18 08:00:00', 1, 1),
            $e('dicatat kedua', '2026-05-19 10:00:00', 2),
            $e('tanpa dibuat', null, 9, 0, '2026-05-17'),
        ];
        $urut = array_column($this->ctrl->pubUrutkanEntriDibuat($entri), 'uraian');
        // Urutan menurut created_at; seri diputus id lalu sub (pungut
        // sesudah baris pembayarannya); tanpa dibuat memakai tanggalnya.
        $this->assertSame([
            'tanpa dibuat',
            'dicatat pertama',
            'pungut pembayaran',
            'dicatat kedua',
            'dicatat ketiga',
        ], $urut);
        $this->assertSame([], $this->ctrl->pubUrutkanEntriDibuat([]));
    }

    public function testLantaiDariDaftarTanggal(): void
    {
        $d = static fn (string $tabel, int $id, string $tgl) => ['tabel' => $tabel, 'id' => $id, 'tanggal' => $tgl];
        $daftar = [
            $d('kas_transaksi', 1, '2026-05-13'),  // penerimaan tahap 1
            $d('pembayaran', 1, '2026-05-18'),     // pembayaran invoice SPK 1
            $d('upah_bayar', 1, '2026-05-20'),
            $d('bukti_setor', 1, '2026-05-19'),
        ];
        // Lantai = pencatatan terakhir di seluruh pembukuan (semua kanal).
        $this->assertSame('2026-05-20', $this->ctrl->pubLantaiDariDaftarTanggal($daftar, '2026-05-01'));
        // Pencatatan terakhir di bulan tertutup: lantai = awal Bulan Terbuka.
        $this->assertSame('2026-06-01', $this->ctrl->pubLantaiDariDaftarTanggal($daftar, '2026-06-01'));
        // Baris yang sedang diubah dikecualikan: lantai mundur ke
        // pencatatan terakhir berikutnya.
        $this->assertSame('2026-05-19', $this->ctrl->pubLantaiDariDaftarTanggal($daftar, '2026-05-01', 'upah_bayar', 1));
        // Pengecualian baris bukan yang terakhir tidak mengubah lantai.
        $this->assertSame('2026-05-20', $this->ctrl->pubLantaiDariDaftarTanggal($daftar, '2026-05-01', 'pembayaran', 1));
        // Tanpa pencatatan sama sekali: lantai = awal Bulan Terbuka.
        $this->assertSame('2026-05-01', $this->ctrl->pubLantaiDariDaftarTanggal([], '2026-05-01'));
        $this->assertSame('', $this->ctrl->pubLantaiDariDaftarTanggal([], null));
        // Tanggal kosong pada daftar diabaikan.
        $this->assertSame('2026-05-01', $this->ctrl->pubLantaiDariDaftarTanggal([$d('pembayaran', 2, '')], '2026-05-01'));
    }

    public function testGalatLantaiTanggal(): void
    {
        // Tanggal sebelum pencatatan terakhir: ditolak, pesan menyebut
        // tanggal lantai yang berlaku.
        $g = $this->ctrl->pubGalatLantaiTanggal('2026-05-17', '2026-05-18');
        $this->assertNotNull($g);
        $this->assertStringContainsString('pencatatan terakhir', (string) $g);
        $this->assertStringContainsString('18/05/2026', (string) $g);
        // Sama dengan lantai dan sesudahnya: lolos.
        $this->assertNull($this->ctrl->pubGalatLantaiTanggal('2026-05-18', '2026-05-18'));
        $this->assertNull($this->ctrl->pubGalatLantaiTanggal('2026-05-25', '2026-05-18'));
        // Edit yang tidak mengubah tanggal: tetap lolos walau tanggal
        // baris itu sebelum lantai (koreksi kanal/keterangan).
        $this->assertNull($this->ctrl->pubGalatLantaiTanggal('2026-05-10', '2026-05-18', '2026-05-10'));
        // Edit yang MENGUBAH tanggal ke sebelum lantai: ditolak.
        $this->assertNotNull($this->ctrl->pubGalatLantaiTanggal('2026-05-12', '2026-05-18', '2026-05-10'));
        // Edit yang mengubah tanggal ke lantai/sesudahnya: lolos.
        $this->assertNull($this->ctrl->pubGalatLantaiTanggal('2026-05-18', '2026-05-18', '2026-05-10'));
        // Tanpa lantai (belum ada pencatatan & bulan terbuka): lolos.
        $this->assertNull($this->ctrl->pubGalatLantaiTanggal('2026-05-01', ''));
    }

    public function testTanggalDokumenDari(): void
    {
        // Bulan Terbuka contoh: Mei 2026 (bulan kerja proyek Wilda).
        $bt = ['bulan' => 5, 'tahun' => 2026, 'ym' => '2026-05', 'label' => 'Mei 2026', 'awal' => '2026-05-01', 'akhir' => '2026-05-31'];
        // Tanggal warisan di dalam Bulan Terbuka: dipakai apa adanya
        // (mis. tgl_selesai SPK untuk BAP, tanggal BAP untuk BAST).
        $this->assertSame('2026-05-20', $this->ctrl->pubTanggalDokumenDari('2026-05-20', $bt, '2026-11-30'));
        // Warisan di luar Bulan Terbuka: jatuh ke hari pertama bulan itu
        // (hari ini 30 Nov 2026 di luar bulan terbuka).
        $this->assertSame('2026-05-01', $this->ctrl->pubTanggalDokumenDari('2026-04-15', $bt, '2026-11-30'));
        $this->assertSame('2026-05-01', $this->ctrl->pubTanggalDokumenDari('2026-06-10', $bt, '2026-11-30'));
        // Tanpa warisan: hari pertama Bulan Terbuka.
        $this->assertSame('2026-05-01', $this->ctrl->pubTanggalDokumenDari(null, $bt, '2026-11-30'));
        $this->assertSame('2026-05-01', $this->ctrl->pubTanggalDokumenDari('', $bt, '2026-11-30'));
        // Hari ini di dalam Bulan Terbuka: hari ini yang dipakai.
        $this->assertSame('2026-05-12', $this->ctrl->pubTanggalDokumenDari(null, $bt, '2026-05-12'));
        $this->assertSame('2026-05-12', $this->ctrl->pubTanggalDokumenDari('2026-03-01', $bt, '2026-05-12'));
        // Semua bulan tertutup (bt null): hari ini, tanpa batas.
        $this->assertSame('2026-11-30', $this->ctrl->pubTanggalDokumenDari(null, null, '2026-11-30'));
        $this->assertSame('2026-11-30', $this->ctrl->pubTanggalDokumenDari('2026-05-20', null, '2026-11-30'));
    }

    public function testPemeriksaDari(): void
    {
        $daftar = ['Andi Pemeriksa', 'Budi Pemeriksa', 'Citra Pemeriksa'];
        // Pilihan tersimpan pada BAP dipakai apa adanya (dirapikan).
        $this->assertSame('Budi Pemeriksa', $this->ctrl->pubPemeriksaDari('Budi Pemeriksa', $daftar));
        $this->assertSame('Citra Pemeriksa', $this->ctrl->pubPemeriksaDari('  Citra Pemeriksa  ', $daftar));
        // Belum dipilih (null/kosong/spasi): pemeriksa pertama.
        $this->assertSame('Andi Pemeriksa', $this->ctrl->pubPemeriksaDari(null, $daftar));
        $this->assertSame('Andi Pemeriksa', $this->ctrl->pubPemeriksaDari('', $daftar));
        $this->assertSame('Andi Pemeriksa', $this->ctrl->pubPemeriksaDari('   ', $daftar));
        // Daftar kosong (Pengaturan belum diisi): kosong, kecuali
        // pilihan tersimpan tetap ditampilkan.
        $this->assertSame('', $this->ctrl->pubPemeriksaDari(null, []));
        $this->assertSame('Budi Pemeriksa', $this->ctrl->pubPemeriksaDari('Budi Pemeriksa', []));
    }

    public function testGalatImpersonate(): void
    {
        $admin = ['id' => 1, 'peran' => 'admin'];
        $target = ['id' => 2, 'peran' => 'bendahara', 'is_deleted' => 0, 'aktif' => 1];
        // Jalur sah: admin ke pengguna aktif lain, sesi asli.
        $this->assertNull($this->ctrl->pubGalatImpersonate($admin, $target, false));
        // Target tanpa kolom aktif (instalasi sebelum migrasi 000015): boleh.
        $this->assertNull($this->ctrl->pubGalatImpersonate($admin, ['id' => 2, 'peran' => 'operator', 'is_deleted' => 0], false));
        // Bukan admin ditolak.
        $this->assertNotNull($this->ctrl->pubGalatImpersonate(['id' => 3, 'peran' => 'bendahara'], $target, false));
        $this->assertNotNull($this->ctrl->pubGalatImpersonate(['id' => 3, 'peran' => 'operator'], $target, false));
        // Berantai (impersonate di dalam impersonate) ditolak, juga bila
        // targetnya admin lain.
        $this->assertNotNull($this->ctrl->pubGalatImpersonate($admin, $target, true));
        $this->assertNotNull($this->ctrl->pubGalatImpersonate(['id' => 4, 'peran' => 'admin'], ['id' => 5, 'peran' => 'operator', 'is_deleted' => 0, 'aktif' => 1], true));
        // Akun sendiri ditolak.
        $this->assertNotNull($this->ctrl->pubGalatImpersonate($admin, ['id' => 1, 'peran' => 'admin', 'is_deleted' => 0, 'aktif' => 1], false));
        // Target tidak ada / terhapus lunak / nonaktif ditolak.
        $this->assertNotNull($this->ctrl->pubGalatImpersonate($admin, null, false));
        $this->assertNotNull($this->ctrl->pubGalatImpersonate($admin, ['id' => 2, 'peran' => 'bendahara', 'is_deleted' => 1, 'aktif' => 1], false));
        $this->assertNotNull($this->ctrl->pubGalatImpersonate($admin, ['id' => 2, 'peran' => 'bendahara', 'is_deleted' => 0, 'aktif' => 0], false));
    }
}
