<?php

namespace Tests\Database;

use Tests\Support\PbjDatabaseTestCase;
use Tests\Support\TestableMaterial;

/**
 * Cetak Buku Material (desain ulang 22 Des 2026): ringkasan saldo
 * akhir per bahan = subtotal grup = jumlah rincian mutasinya, dari
 * buku besar yang sama; periode transaksi terbaca.
 */
class BukuMaterialCetakTest extends PbjDatabaseTestCase
{
    public function testRingkasanSamaSubtotalSamaRincian(): void
    {
        $sid = $this->buatSekolah();
        $gedung = $this->buatGedung($sid, 'RKB Uji');
        $semen = $this->buatBahan($sid, 'BM-01', 'Semen Cetak', 'zak', 50000);
        $pasir = $this->buatBahan($sid, 'BM-02', 'Pasir Cetak', 'm3', 200000);

        // Masuk lewat BAST lama (tanpa bap_id): semen 100, pasir 10.
        $spk = $this->buatSpk($sid, 1, $gedung);
        $this->buatSpkDetail($spk, $semen, 100, 50000);
        $this->buatSpkDetail($spk, $pasir, 10, 200000);
        $this->db->table('bast')->insert([
            'spk_id' => $spk, 'nomor_urut' => 1, 'tanggal' => '2026-12-01',
            'created_at' => '2026-12-01 08:00:00', 'updated_at' => '2026-12-01 08:00:00',
        ]);

        // Keluar: semen 30 + 70 (habis), pasir 4.
        foreach ([[$semen, 30, '2026-12-05'], [$semen, 70, '2026-12-10'], [$pasir, 4, '2026-12-07']] as [$b, $q, $t]) {
            $this->db->table('buku_material')->insert([
                'tanggal' => $t, 'bahan_id' => $b, 'gedung_id' => $gedung,
                'masuk' => 0, 'keluar' => $q, 'no_bpb' => 'BPB-UJI',
                'created_at' => $t . ' 08:00:00', 'updated_at' => $t . ' 08:00:00',
            ]);
        }

        session()->set('sekolah_id', $sid);
        $data = (new TestableMaterial())->pubDataCetakBukuMaterial();

        $this->assertSame('2026-12-01', $data['periode_awal']);
        $this->assertSame('2026-12-10', $data['periode_akhir']);
        $this->assertCount(2, $data['perBahan']);

        [$gSemen, $gPasir] = $data['perBahan'];
        $this->assertSame(100.0, $gSemen['total_masuk']);
        $this->assertSame(100.0, $gSemen['total_keluar']);
        $this->assertSame(0.0, $gSemen['sisa_akhir']);
        $this->assertSame(10.0, $gPasir['total_masuk']);
        $this->assertSame(4.0, $gPasir['total_keluar']);
        $this->assertSame(6.0, $gPasir['sisa_akhir']);

        foreach ($data['perBahan'] as $g) {
            $masuk = array_sum(array_column($g['baris'], 'masuk'));
            $keluar = array_sum(array_column($g['baris'], 'keluar'));
            $this->assertSame($g['total_masuk'], (float) $masuk);
            $this->assertSame($g['total_keluar'], (float) $keluar);
            $this->assertSame($g['sisa_akhir'], (float) end($g['baris'])['sisa']);
        }
    }
}
