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

    /**
     * Pratinjau/SPK gabungan hanya menghitung SISA kebutuhan
     * (kebutuhan - alokasi bahan keluar FIFO): rencana terpenuhi 50%
     * hanya menyumbang separuh, rencana 0% utuh, bahan yang sisanya
     * nol tidak masuk, rencana selesai ditolak rencanaDariIds, dan
     * bahan keluar gedung/sekolah lain tidak mengurangi sisa.
     */
    public function testGabunganHanyaSisaKebutuhan(): void
    {
        $sid = $this->buatSekolah();
        session()->set('sekolah_id', $sid);
        $gedungA = $this->buatGedung($sid, 'Gedung A');
        $gedungB = $this->buatGedung($sid, 'Gedung B');
        $semen = $this->buatBahan($sid, 'B-GAB1', 'Semen Gabung', 'sak', 60000);
        $analisa = $this->buatAnalisa($sid, 'A-GAB', [
            ['bahan', 'Semen Gabung', 'sak', 2, 60000, $semen, null],
        ]);
        $pekA = $this->buatPekerjaan($gedungA, ['analisa_id' => $analisa, 'volume' => 100]);
        $pekB = $this->buatPekerjaan($gedungB, ['analisa_id' => $analisa, 'volume' => 100]);
        // Kebutuhan tiap rencana 20 sak.
        $rA = $this->buatRencana($sid, $gedungA, '2026-05-11', [$pekA => 10]);
        $rB = $this->buatRencana($sid, $gedungB, '2026-05-11', [$pekB => 10]);
        $c = new TestableRencanaMingguan();
        $daftar = $c->pubRencanaDariIds([$rA, $rB]);
        $this->assertCount(2, $daftar);

        // 0% terpenuhi: gabungan utuh 20 + 20.
        $gab = $c->pubHitungGabungan($daftar);
        $qty = [];
        foreach ($gab['baris'] as $b) {
            $qty[(int) $b['gedung_id']] = (float) $b['qty'];
        }
        $this->assertEqualsWithDelta(20.0, $qty[$gedungA], 0.001);
        $this->assertEqualsWithDelta(20.0, $qty[$gedungB], 0.001);

        // Keluar 10 sak untuk gedung A (50%): pratinjau A hanya sisa 10,
        // B tetap utuh 20; hitung tunggal A pun bersihnya 10.
        $this->catatKeluar($semen, $gedungA, 10);
        $gab = $c->pubHitungGabungan($c->pubRencanaDariIds([$rA, $rB]));
        $barisA = null;
        $qty = [];
        foreach ($gab['baris'] as $b) {
            $qty[(int) $b['gedung_id']] = (float) $b['qty'];
            if ((int) $b['gedung_id'] === $gedungA) {
                $barisA = $b;
            }
        }
        $this->assertEqualsWithDelta(10.0, $qty[$gedungA], 0.001);
        $this->assertEqualsWithDelta(20.0, $qty[$gedungB], 0.001);
        $this->assertEqualsWithDelta(20.0, (float) $barisA['kotor'], 0.001);
        $this->assertEqualsWithDelta(10.0, (float) $barisA['terpenuhi'], 0.001);
        $this->assertEqualsWithDelta(10.0, (float) $barisA['sisa'], 0.001);
        $hitungA = $c->pubHitung(['id' => $rA, 'gedung_id' => $gedungA]);
        $this->assertEqualsWithDelta(10.0, (float) $hitungA['bahan'][0]['bersih'], 0.001);

        // Keluar gedung lain (B) tidak mengurangi sisa A, dan sebaliknya
        // alokasi FIFO B mengisi rencananya sendiri.
        $this->catatKeluar($semen, $gedungB, 20);
        $p = $c->pubPemenuhanRencana();
        $this->assertFalse($p[$rA]['selesai']);
        $this->assertTrue($p[$rB]['selesai']);
        // Rencana selesai ditolak server dari alur gabung.
        $sisa = $c->pubRencanaDariIds([$rA, $rB]);
        $this->assertCount(1, $sisa);
        $this->assertSame($rA, (int) $sisa[0]['id']);
        // Bahan yang sisanya nol (gedung B) tidak masuk daftar gabungan.
        $gab = $c->pubHitungGabungan($sisa);
        $this->assertCount(1, $gab['baris']);
        $this->assertSame($gedungA, (int) $gab['baris'][0]['gedung_id']);
        $this->assertEqualsWithDelta(10.0, (float) $gab['baris'][0]['qty'], 0.001);

        // Isolasi sekolah: id rencana sekolah lain tidak diterima.
        $sid2 = $this->buatSekolah();
        [$gedungC, $pekC] = $this->siapkanGedung($sid2, 'Gedung C');
        $rC = $this->buatRencana($sid2, $gedungC, '2026-05-11', [$pekC => 10]);
        $this->assertCount(1, $c->pubRencanaDariIds([$rA, $rC]));
    }

    /**
     * Modal Rincian Bahan: rincianPemenuhanRencana() membagi bahan ke
     * tab Belum Terpenuhi (kekurangan > 0) dan Sudah Terpenuhi
     * (terpenuhi >= kebutuhan), kekurangan = kebutuhan - terpenuhi;
     * rencana selesai semua bahannya di tab Sudah Terpenuhi; data
     * sekolah lain tidak bocor ke rincian sekolah aktif.
     */
    public function testRincianModalDuaTab(): void
    {
        $sid = $this->buatSekolah();
        session()->set('sekolah_id', $sid);
        $gedung = $this->buatGedung($sid, 'Gedung Modal');
        $semen  = $this->buatBahan($sid, 'B-MOD1', 'Semen Modal', 'sak', 60000);
        $pasir  = $this->buatBahan($sid, 'B-MOD2', 'Pasir Modal', 'm3', 200000);
        $analisa = $this->buatAnalisa($sid, 'A-MOD', [
            ['bahan', 'Semen Modal', 'sak', 2, 60000, $semen, null],
            ['bahan', 'Pasir Modal', 'm3', 1, 200000, $pasir, null],
        ]);
        $pekerjaan = $this->buatPekerjaan($gedung, ['analisa_id' => $analisa, 'volume' => 100]);
        // Kebutuhan: semen 20 sak, pasir 10 m3.
        $r = $this->buatRencana($sid, $gedung, '2026-05-11', [$pekerjaan => 10]);
        // Semen keluar 8 (kurang 12), pasir keluar penuh 10.
        $this->catatKeluar($semen, $gedung, 8);
        $this->catatKeluar($pasir, $gedung, 10);
        $c = new TestableRencanaMingguan();
        $p = $c->pubPemenuhanRencana();
        $rincian = rincianPemenuhanRencana($p[$r]);
        $this->assertCount(1, $rincian['belum']);
        $this->assertCount(1, $rincian['sudah']);
        $this->assertSame('Semen Modal', $rincian['belum'][0]['nama']);
        $this->assertEqualsWithDelta(20.0, (float) $rincian['belum'][0]['kebutuhan'], 0.001);
        $this->assertEqualsWithDelta(8.0, (float) $rincian['belum'][0]['terpenuhi'], 0.001);
        $this->assertEqualsWithDelta(12.0, (float) $rincian['belum'][0]['kekurangan'], 0.001);
        $this->assertSame('Pasir Modal', $rincian['sudah'][0]['nama']);
        $this->assertEqualsWithDelta(0.0, (float) $rincian['sudah'][0]['kekurangan'], 0.001);

        // Kekurangan semen ditutup: rencana selesai, semua di tab Sudah.
        $this->catatKeluar($semen, $gedung, 12);
        $p = $c->pubPemenuhanRencana();
        $this->assertTrue($p[$r]['selesai']);
        $rincian = rincianPemenuhanRencana($p[$r]);
        $this->assertCount(0, $rincian['belum']);
        $this->assertCount(2, $rincian['sudah']);

        // Isolasi sekolah: rincian sekolah aktif tidak memuat rencana
        // sekolah lain, dan sebaliknya.
        $sid2 = $this->buatSekolah();
        [$gedungC, $pekC, $semenC] = $this->siapkanGedung($sid2, 'Gedung Lain');
        $rC = $this->buatRencana($sid2, $gedungC, '2026-05-11', [$pekC => 10]);
        $this->catatKeluar($semenC, $gedungC, 5);
        $p = $c->pubPemenuhanRencana();
        $this->assertArrayNotHasKey($rC, $p);
        session()->set('sekolah_id', $sid2);
        $p2 = $c->pubPemenuhanRencana();
        $this->assertArrayNotHasKey($r, $p2);
        $rincian2 = rincianPemenuhanRencana($p2[$rC]);
        $this->assertCount(1, $rincian2['belum']);
        $this->assertEqualsWithDelta(15.0, (float) $rincian2['belum'][0]['kekurangan'], 0.001);
    }

    /**
     * Halaman utama Gabungkan Rencana Mingguan ber-2 tab rencana:
     * daftarGabung() menaruh rencana selesai 100% hanya di tab
     * 'sudah' (tanpa checkbox di view, bukan kandidat), rencana
     * belum/sebagian di tab 'belum', rencana tanpa target tidak
     * tampil di kedua tab (perilaku lama), rencana sekolah lain
     * tidak bocor, dan server tetap menolak rencana selesai.
     */
    public function testTabGabungBelumDanSudahTerpenuhi(): void
    {
        $sid = $this->buatSekolah();
        session()->set('sekolah_id', $sid);
        [$gedung, $pekerjaan, $semen] = $this->siapkanGedung($sid, 'Gedung Tab');
        // Kebutuhan tiap rencana 20 sak; keluar 30 -> minggu pertama
        // selesai 100%, minggu kedua baru 50%.
        $rSelesai  = $this->buatRencana($sid, $gedung, '2026-05-11', [$pekerjaan => 10]);
        $rSebagian = $this->buatRencana($sid, $gedung, '2026-05-18', [$pekerjaan => 10]);
        $rKosong   = $this->buatRencana($sid, $gedung, '2026-05-25', []);
        $this->catatKeluar($semen, $gedung, 30);
        $c = new TestableRencanaMingguan();

        $tab = $c->pubDaftarGabung();
        $idsBelum = array_map(static fn ($r) => (int) $r['id'], $tab['belum']);
        $idsSudah = array_map(static fn ($r) => (int) $r['id'], $tab['sudah']);
        $this->assertSame([$rSebagian], $idsBelum);
        $this->assertSame([$rSelesai], $idsSudah);
        $this->assertNotContains($rKosong, $idsBelum);
        $this->assertNotContains($rKosong, $idsSudah);
        $this->assertTrue($tab['sudah'][0]['pemenuhan']['selesai']);
        $this->assertFalse($tab['belum'][0]['pemenuhan']['selesai']);
        $this->assertEqualsWithDelta(50.0, $tab['belum'][0]['pemenuhan']['persen'], 0.001);

        // Server tetap menolak rencana selesai dari pratinjau/SPK.
        $diterima = $c->pubRencanaDariIds([$rSebagian, $rSelesai]);
        $this->assertCount(1, $diterima);
        $this->assertSame($rSebagian, (int) $diterima[0]['id']);

        // Isolasi sekolah: rencana sekolah lain tidak masuk tab mana pun.
        $sid2 = $this->buatSekolah();
        [$gedungC, $pekC, $semenC] = $this->siapkanGedung($sid2, 'Gedung Lain Tab');
        $rC = $this->buatRencana($sid2, $gedungC, '2026-05-11', [$pekC => 10]);
        $this->catatKeluar($semenC, $gedungC, 20);
        $tab = $c->pubDaftarGabung();
        $semua = array_merge(
            array_map(static fn ($r) => (int) $r['id'], $tab['belum']),
            array_map(static fn ($r) => (int) $r['id'], $tab['sudah'])
        );
        $this->assertNotContains($rC, $semua);
        session()->set('sekolah_id', $sid2);
        $tab2 = $c->pubDaftarGabung();
        $this->assertSame([], $tab2['belum']);
        $this->assertSame([$rC], array_map(static fn ($r) => (int) $r['id'], $tab2['sudah']));
    }

    /**
     * Ambang selesai >= 95% persen tertimbang (keputusan AMWAL):
     * 94,9% belum selesai (tab Belum, kandidat), tepat 95,0% selesai
     * (tab Sudah, bukan kandidat, server menolak) walau masih ada
     * kekurangan bahan kecil; lencana memuat persen sebenarnya.
     */
    public function testAmbangSelesai95Persen(): void
    {
        $sid = $this->buatSekolah();
        session()->set('sekolah_id', $sid);
        [$gedung, $pekerjaan, $semen] = $this->siapkanGedung($sid, 'Gedung Ambang');
        // Kebutuhan 20 sak. Keluar 18,98 = 94,9%: belum selesai.
        $r = $this->buatRencana($sid, $gedung, '2026-05-11', [$pekerjaan => 10]);
        $this->catatKeluar($semen, $gedung, 18.98);
        $c = new TestableRencanaMingguan();
        $p = $c->pubPemenuhanRencana();
        $this->assertEqualsWithDelta(94.9, $p[$r]['persen'], 0.001);
        $this->assertFalse($p[$r]['selesai']);
        $this->assertSame('Terpenuhi 94,9%', labelPemenuhanRencana($p[$r])['teks']);
        $tab = $c->pubDaftarGabung();
        $this->assertSame([$r], array_map(static fn ($x) => (int) $x['id'], $tab['belum']));
        $this->assertSame([], $tab['sudah']);

        // Tambah keluar 0,02 -> tepat 19/20 = 95,0%: selesai walau
        // masih kurang 1 sak; lencana persen sebenarnya.
        $this->catatKeluar($semen, $gedung, 0.02);
        $p = $c->pubPemenuhanRencana();
        $this->assertEqualsWithDelta(95.0, $p[$r]['persen'], 0.001);
        $this->assertTrue($p[$r]['selesai']);
        $this->assertSame('Selesai (95,0%)', labelPemenuhanRencana($p[$r])['teks']);
        $tab = $c->pubDaftarGabung();
        $this->assertSame([], $tab['belum']);
        $this->assertSame([$r], array_map(static fn ($x) => (int) $x['id'], $tab['sudah']));
        // Bukan kandidat: server menolak dari alur gabung.
        $this->assertSame([], $c->pubRencanaDariIds([$r]));
        // Modal rincian tetap jujur: semen kurang 1 di tab Belum.
        $rincian = rincianPemenuhanRencana($p[$r]);
        $this->assertCount(1, $rincian['belum']);
        $this->assertEqualsWithDelta(1.0, (float) $rincian['belum'][0]['kekurangan'], 0.001);
    }
}
