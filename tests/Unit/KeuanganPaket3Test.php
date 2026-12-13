<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\TestableBaseController;

/**
 * Penjaga Keuangan Paket 3 (13 Des 2026): Workspace strip saldo
 * bank/tunai/total neto vs bruto + Perlu Tindak Lanjut beraksi
 * langsung terwarisi, Buku Kas KPI ringkas per tab
 * (BKU/Bank/Tunai/Pajak/SPJ) + kronologi tanggal lalu urutan catat
 * dengan saldo berjalan mengikuti tampilan, setor pajak multi-jenis
 * sekali jalan transaksional (NTPN per baris boleh sama). Penjaga
 * tidak dilonggarkan: Bulan Terbuka, lantai kronologi, saldo bank
 * tidak minus, masa pajak, snapshot SPJ beku tidak diurut ulang/
 * disentuh, peran bendahara + audit + isolasi sekolah.
 */
class KeuanganPaket3Test extends CIUnitTestCase
{
    private function berkas(string $rel): string
    {
        return (string) file_get_contents(ROOTPATH . $rel);
    }

    public function testKronologiTanggalLaluUrutanCatat(): void
    {
        $ctrl = new TestableBaseController();
        // Dicatat belakangan tetapi bertanggal lebih awal harus tampil
        // lebih dulu (cacat urutan waktu-catat murni); tanggal sama
        // mengikuti urutan pencatatan, pungut sesudah pembayarannya.
        $entri = [
            ['tanggal' => '2026-05-20', 'dibuat' => '2026-05-20 09:00:00', 'urut_id' => 5, 'urut_sub' => 0, 'uraian' => 'B'],
            ['tanggal' => '2026-05-10', 'dibuat' => '2026-05-21 09:00:00', 'urut_id' => 6, 'urut_sub' => 0, 'uraian' => 'A dicatat belakangan'],
            ['tanggal' => '2026-05-20', 'dibuat' => '2026-05-20 09:00:00', 'urut_id' => 5, 'urut_sub' => 1, 'uraian' => 'pungut B'],
            ['tanggal' => '2026-05-20', 'dibuat' => '2026-05-20 08:00:00', 'urut_id' => 4, 'urut_sub' => 0, 'uraian' => 'C dicatat lebih dulu'],
        ];
        $urut = array_column($ctrl->pubUrutkanEntriBuku($entri), 'uraian');
        $this->assertSame(['A dicatat belakangan', 'C dicatat lebih dulu', 'B', 'pungut B'], $urut);
        // Saldo berjalan mengikuti urutan tampil itu.
        $saldo = 0;
        $berjalan = [];
        foreach ($ctrl->pubUrutkanEntriBuku([
            ['tanggal' => '2026-05-20', 'dibuat' => '2026-05-20 09:00:00', 'urut_id' => 2, 'urut_sub' => 0, 'masuk' => 0, 'keluar' => 300],
            ['tanggal' => '2026-05-10', 'dibuat' => '2026-05-21 09:00:00', 'urut_id' => 3, 'urut_sub' => 0, 'masuk' => 1000, 'keluar' => 0],
        ]) as $e) {
            $saldo += $e['masuk'] - $e['keluar'];
            $berjalan[] = $saldo;
        }
        $this->assertSame([1000, 700], $berjalan);
        // Dipakai susunBulan bulan terbuka; snapshot beku tidak diurut ulang.
        $bukuKas = $this->berkas('app/Controllers/BukuKas.php');
        $this->assertStringContainsString('urutkanEntriBuku($bulanIni)', $bukuKas);
        $this->assertStringNotContainsString('urutkanEntriDibuat($bulanIni)', $bukuKas);
        $this->assertStringContainsString('urutan snapshot beku apa adanya (tidak diurut ulang)', $bukuKas);
    }

    public function testValidasiBarisSetorMulti(): void
    {
        $ctrl = new TestableBaseController();
        // NTPN sama antarbaris boleh; jenis/masa berbeda lolos.
        [$galat, $bersih] = $ctrl->pubGalatBarisSetorMultiDari([
            ['jenis' => 'pph22', 'masa' => '2026-05', 'jumlah' => 156240, 'kode_billing' => 'B1', 'ntpn' => 'NTPN-SAMA'],
            ['jenis' => 'ppn', 'masa' => '2026-05', 'jumlah' => 500000, 'kode_billing' => 'B2', 'ntpn' => 'NTPN-SAMA'],
            ['jenis' => 'sisa_dana', 'masa' => '', 'jumlah' => 1000, 'ntpn' => ''],
        ]);
        $this->assertNull($galat);
        $this->assertCount(3, $bersih);
        $this->assertSame('NTPN-SAMA', $bersih[1]['ntpn']);
        $this->assertNull($bersih[2]['masa']);
        // Baris gagal menyebut nomor barisnya (semua batal di server).
        [$galat] = $ctrl->pubGalatBarisSetorMultiDari([
            ['jenis' => 'pph22', 'masa' => '2026-05', 'jumlah' => 100],
            ['jenis' => 'ppn', 'masa' => '', 'jumlah' => 100],
        ]);
        $this->assertStringContainsString('Baris 2', (string) $galat);
        $this->assertStringContainsString('masa pajak wajib', (string) $galat);
        [$galat] = $ctrl->pubGalatBarisSetorMultiDari([
            ['jenis' => 'pph22', 'masa' => '2026-05', 'jumlah' => 0],
        ]);
        $this->assertStringContainsString('Baris 1', (string) $galat);
        // Jenis+masa sama dua kali ditolak agar digabung, bukan dobel.
        [$galat] = $ctrl->pubGalatBarisSetorMultiDari([
            ['jenis' => 'pph22', 'masa' => '2026-05', 'jumlah' => 100],
            ['jenis' => 'pph22', 'masa' => '2026-05', 'jumlah' => 200],
        ]);
        $this->assertStringContainsString('gabungkan jumlahnya', (string) $galat);
        [$galat] = $ctrl->pubGalatBarisSetorMultiDari([]);
        $this->assertStringContainsString('Belum ada baris', (string) $galat);
    }

    public function testSetorMultiTransaksionalDanPenjaga(): void
    {
        $ctrl = $this->berkas('app/Controllers/Setor.php');
        $this->assertStringContainsString('function simpanMulti', $ctrl);
        $this->assertStringContainsString('galatBarisSetorMultiDari', $ctrl);
        $this->assertStringContainsString('transBegin', $ctrl);
        $this->assertStringContainsString('transRollback', $ctrl);
        $this->assertStringContainsString('transCommit', $ctrl);
        $this->assertStringContainsString('Tidak ada baris yang disimpan', $ctrl);
        // Penjaga: peran, Bulan Terbuka, lantai, saldo bank total +
        // periksa ulang di dalam transaksi, audit per baris, isolasi.
        $this->assertStringContainsString("penjagaPeran(['bendahara'])", $ctrl);
        $this->assertStringContainsString('galatBulanTertutup($tanggal)', $ctrl);
        $this->assertStringContainsString('galatTanggalSebelumPencatatanTerakhir($tanggal)', $ctrl);
        $this->assertStringContainsString("galatSaldoMinus('bank', \$tanggal, \$total)", $ctrl);
        $this->assertStringContainsString("galatSaldoKanalSesudahUbah('bank', \$tanggal)", $ctrl);
        $this->assertStringContainsString('Bukti setor multi-jenis', $ctrl);
        $this->assertStringContainsString("'sekolah_id' => \$this->sid()", $ctrl);
        $this->assertStringContainsString('Sisa kewajiban pajak belum disetor', $ctrl);
        $rute = $this->berkas('app/Config/Routes.php');
        $this->assertStringContainsString("bukti-setor/simpan-multi', 'Setor::simpanMulti'", $rute);
        $view = $this->berkas('app/Views/setor/index.php');
        $this->assertStringContainsString('bukaSetorMulti', $view);
        $this->assertStringContainsString('modal-setor-multi', $view);
        $this->assertStringContainsString('name="kewajiban[]"', $view);
        $this->assertStringContainsString('name="ntpn[]"', $view);
        $this->assertStringContainsString('boleh sama antarbaris', $view);
        $this->assertStringContainsString('semua baris batal', $view);
        $this->assertStringContainsString('pratinjau-setor-multi', $view);
        // Pintu terwarisi ?setor= dari Workspace/Buku Pajak.
        $this->assertStringContainsString('setor_buka', $view);
        $this->assertStringContainsString('bukaSetorKewajiban(bagian[0]', $view);
    }

    public function testWorkspaceStripSaldoDanTindakLanjut(): void
    {
        $ctrl = $this->berkas('app/Controllers/Keuangan.php');
        // Saldo dari gabungan buku yang sama, kewajiban/tahap terwarisi.
        $this->assertStringContainsString("gabungBukuKas('bank')", $ctrl);
        $this->assertStringContainsString("gabungBukuKas('tunai')", $ctrl);
        $this->assertStringContainsString('kewajiban_kurang', $ctrl);
        $this->assertStringContainsString('tahap_kurang', $ctrl);
        $this->assertStringContainsString('tutup_terlambat', $ctrl);
        $this->assertStringContainsString('upah_bersih', $ctrl);
        $view = $this->berkas('app/Views/keuangan/index.php');
        $this->assertStringContainsString('Saldo Bank (neto kas)', $view);
        $this->assertStringContainsString('Kas Tunai (neto kas)', $view);
        $this->assertStringContainsString('Total Kas (neto)', $view);
        $this->assertStringContainsString('Belum Bergerak (bruto)', $view);
        $this->assertStringContainsString('Bruto vs neto', $view);
        $this->assertStringContainsString('Perlu Tindak Lanjut', $view);
        $this->assertStringContainsString('Semua beres', $view);
        // Aksi langsung terwarisi, bukan sekadar angka/tautan modul.
        $this->assertStringContainsString('Catat Bayar', $view);
        $this->assertStringContainsString("bukti-setor?setor=", $view);
        $this->assertStringContainsString("penerimaan-dana?tahap=", $view);
        $this->assertStringContainsString('buku-kas#panel-tutup-buku', $view);
        $penerimaan = $this->berkas('app/Views/penerimaan/index.php');
        $this->assertStringContainsString('tahap_buka', $penerimaan);
        $this->assertStringContainsString('bukaTerimaTahap', $penerimaan);
    }

    public function testBukuKasKpiPerTabDanAksiKontekstual(): void
    {
        $ctrl = $this->berkas('app/Controllers/BukuKas.php');
        $this->assertStringContainsString('kpi_buku', $ctrl);
        $this->assertStringContainsString('kpi_spj', $ctrl);
        $this->assertStringContainsString('pajak_tertua', $ctrl);
        $view = $this->berkas('app/Views/bukukas/index.php');
        $this->assertStringContainsString('Masuk (bruto penerimaan)', $view);
        $this->assertStringContainsString('Keluar (bruto pengeluaran)', $view);
        $this->assertStringContainsString('Saldo Akhir (neto)', $view);
        $this->assertStringContainsString('aksi=tarik', $view);
        $this->assertStringContainsString('aksi=kas&kanal=tunai', $view);
        $this->assertStringContainsString("bukti-setor?setor=", $view);
        $this->assertStringContainsString('urut tanggal, seri urutan pencatatan', $view);
        $spj = $this->berkas('app/Views/bukukas/spj.php');
        $this->assertStringContainsString('kpi_spj', $spj);
        $this->assertStringContainsString('bukti snapshot beku', $spj);
    }
}
