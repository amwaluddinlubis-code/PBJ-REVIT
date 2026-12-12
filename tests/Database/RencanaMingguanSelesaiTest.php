<?php

namespace Tests\Database;

use Tests\Support\PbjDatabaseTestCase;
use Tests\Support\TestableRencanaMingguan;

/**
 * Status selesai otomatis Rencana Mingguan dari bahan keluar Buku
 * Material: alokasi FIFO antar rencana gedung sama (minggu paling awal
 * dulu), selesai pada 100% kebutuhan bahan, persen sebagian, catatan
 * keluar dihapus -> rencana tampil lagi, isolasi sekolah/gedung, dan
 * rencana tanpa target tidak pernah selesai otomatis.
 */
class RencanaMingguanSelesaiTest extends PbjDatabaseTestCase
{
    private function buatRencana(int $sekolahId, int $gedungId, string $minggu, array $target): int
    {
        $this->db->table('rencana_mingguan')->insert([
            'sekolah_id'   => $sekolahId,
            'gedung_id'    => $gedungId,
            'minggu_mulai' => $minggu,
            'created_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insertID();
        foreach ($target as $pekerjaanId => $vol) {
            $this->db->table('rencana_mingguan_detail')->insert([
                'rencana_id'    => $id,
                'pekerjaan_id'  => (int) $pekerjaanId,
                'volume_target' => $vol,
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
        }
        return $id;
    }

    private function catatKeluar(int $bahanId, ?int $gedungId, float $qty): int
    {
        $this->db->table('buku_material')->insert([
            'tanggal'    => date('Y-m-d'),
            'bahan_id'   => $bahanId,
            'gedung_id'  => $gedungId,
            'masuk'      => 0,
            'keluar'     => $qty,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insertID();
    }

    /**
     * Gedung + pekerjaan beranalisa 2 sak semen per m2.
     *
     * @return array{0: int, 1: int, 2: int} [gedung_id, pekerjaan_id, bahan_id]
     */
    private function siapkanGedung(int $sekolahId, string $nama): array
    {
        $gedung = $this->buatGedung($sekolahId, $nama);
        $semen  = $this->buatBahan($sekolahId, 'B-' . bin2hex(random_bytes(3)), 'Semen Uji', 'sak', 60000);
        $analisa = $this->buatAnalisa($sekolahId, 'A-' . bin2hex(random_bytes(3)), [
            ['bahan', 'Semen Uji', 'sak', 2, 60000, $semen, null],
            ['upah', 'Pekerja', 'OH', 0.5, 100000, null, null],
        ]);
        $pekerjaan = $this->buatPekerjaan($gedung, ['analisa_id' => $analisa, 'volume' => 100]);
        return [$gedung, $pekerjaan, $semen];
    }

    public function testAlokasiFifoSelesaiDanSebagian(): void
    {
        $sid = $this->buatSekolah();
        session()->set('sekolah_id', $sid);
        [$gedung, $pekerjaan, $semen] = $this->siapkanGedung($sid, 'Gedung A');
        // Kebutuhan tiap rencana: target 10 m2 x 2 sak = 20 sak.
        $r1 = $this->buatRencana($sid, $gedung, '2026-05-11', [$pekerjaan => 10]);
        $r2 = $this->buatRencana($sid, $gedung, '2026-05-18', [$pekerjaan => 10]);
        $c  = new TestableRencanaMingguan();

        // Belum ada bahan keluar: keduanya tampil, 0%.
        $p = $c->pubPemenuhanRencana();
        $this->assertFalse($p[$r1]['selesai']);
        $this->assertEqualsWithDelta(0.0, $p[$r1]['persen'], 0.001);

        // Keluar 30 sak: minggu paling awal terisi penuh dulu (FIFO),
        // minggu berikutnya baru 10/20 = 50%.
        $keluar = $this->catatKeluar($semen, $gedung, 30);
        $p = $c->pubPemenuhanRencana();
        $this->assertTrue($p[$r1]['selesai']);
        $this->assertEqualsWithDelta(100.0, $p[$r1]['persen'], 0.001);
        $this->assertFalse($p[$r2]['selesai']);
        $this->assertEqualsWithDelta(50.0, $p[$r2]['persen'], 0.001);
        $this->assertEqualsWithDelta(10.0, $p[$r2]['bahan'][$semen]['sisa'], 0.001);

        // Catatan keluar dihapus lunak: rencana pertama tampil lagi.
        $this->hapusLunakBaris('buku_material', $keluar);
        $p = $c->pubPemenuhanRencana();
        $this->assertFalse($p[$r1]['selesai']);
        $this->assertEqualsWithDelta(0.0, $p[$r1]['persen'], 0.001);

        // Keluar melebihi total kebutuhan: keduanya selesai.
        $this->catatKeluar($semen, $gedung, 45);
        $p = $c->pubPemenuhanRencana();
        $this->assertTrue($p[$r1]['selesai']);
        $this->assertTrue($p[$r2]['selesai']);
    }

    public function testIsolasiGedungSekolahDanTanpaGedung(): void
    {
        $sid = $this->buatSekolah();
        session()->set('sekolah_id', $sid);
        [$gedungA, $pekerjaanA, $semenA] = $this->siapkanGedung($sid, 'Gedung A');
        [$gedungB, $pekerjaanB]          = $this->siapkanGedung($sid, 'Gedung B');
        $rA = $this->buatRencana($sid, $gedungA, '2026-05-11', [$pekerjaanA => 10]);
        $rB = $this->buatRencana($sid, $gedungB, '2026-05-11', [$pekerjaanB => 10]);
        // Rencana tanpa target tidak pernah selesai otomatis.
        $rKosong = $this->buatRencana($sid, $gedungA, '2026-05-25', []);

        // Keluar untuk gedung A + keluar tanpa gedung (gudang bersama):
        // hanya yang ber-gedung A yang dialokasikan ke rencana A.
        $this->catatKeluar($semenA, $gedungA, 20);
        $this->catatKeluar($semenA, null, 100);
        $c = new TestableRencanaMingguan();
        $p = $c->pubPemenuhanRencana();
        $this->assertTrue($p[$rA]['selesai']);
        $this->assertFalse($p[$rB]['selesai']);
        $this->assertEqualsWithDelta(0.0, $p[$rB]['persen'], 0.001);
        $this->assertFalse($p[$rKosong]['selesai']);
        $this->assertNull($p[$rKosong]['persen']);

        // Sekolah lain: bahan keluarnya tidak menyentuh rencana sekolah ini.
        $sid2 = $this->buatSekolah();
        [$gedungC, $pekerjaanC, $semenC] = $this->siapkanGedung($sid2, 'Gedung C');
        $rC = $this->buatRencana($sid2, $gedungC, '2026-05-11', [$pekerjaanC => 10]);
        $this->catatKeluar($semenC, $gedungC, 20);
        session()->set('sekolah_id', $sid2);
        $p2 = $c->pubPemenuhanRencana();
        $this->assertTrue($p2[$rC]['selesai']);
        $this->assertArrayNotHasKey($rA, $p2);
        session()->set('sekolah_id', $sid);
        $p = $c->pubPemenuhanRencana();
        $this->assertFalse($p[$rB]['selesai']);
    }

    public function testPersenTertimbangNilaiDanSemuaBahanHarusPenuh(): void
    {
        $sid = $this->buatSekolah();
        session()->set('sekolah_id', $sid);
        $gedung = $this->buatGedung($sid, 'Gedung Uji');
        $mahal  = $this->buatBahan($sid, 'B-MAHAL', 'Bahan Mahal', 'bh', 90000);
        $murah  = $this->buatBahan($sid, 'B-MURAH', 'Bahan Murah', 'bh', 10000);
        $analisa = $this->buatAnalisa($sid, 'A-UJI', [
            ['bahan', 'Bahan Mahal', 'bh', 1, 90000, $mahal, null],
            ['bahan', 'Bahan Murah', 'bh', 1, 10000, $murah, null],
        ]);
        $pekerjaan = $this->buatPekerjaan($gedung, ['analisa_id' => $analisa, 'volume' => 100]);
        $r = $this->buatRencana($sid, $gedung, '2026-05-11', [$pekerjaan => 10]);

        // Bahan mahal terpenuhi penuh, murah belum: persen tertimbang
        // nilai 90%, tetapi belum selesai (semua bahan harus 100%).
        $this->catatKeluar($mahal, $gedung, 10);
        $c = new TestableRencanaMingguan();
        $p = $c->pubPemenuhanRencana();
        $this->assertFalse($p[$r]['selesai']);
        $this->assertEqualsWithDelta(90.0, $p[$r]['persen'], 0.001);
        $this->assertSame('Terpenuhi 90,0%', labelPemenuhanRencana($p[$r])['teks']);

        $this->catatKeluar($murah, $gedung, 10);
        $p = $c->pubPemenuhanRencana();
        $this->assertTrue($p[$r]['selesai']);
        $this->assertSame('Selesai', labelPemenuhanRencana($p[$r])['teks']);
    }
}
