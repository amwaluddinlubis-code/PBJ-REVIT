<?php

namespace Tests\Database;

use Tests\Support\PbjDatabaseTestCase;
use Tests\Support\TestableGedung;

/**
 * Semua Gedung (13 Des 2026): akumulasi hanya gedung DIDANAI sekolah
 * aktif — gedung tidak didanai dan gedung sekolah lain tidak ikut,
 * total = jumlah baris per gedung didanai.
 */
class SemuaGedungTest extends PbjDatabaseTestCase
{
    public function testAkumulasiHanyaGedungDidanaiSekolahAktif(): void
    {
        $sid = $this->buatSekolah();
        $lain = $this->buatSekolah();

        $g1 = $this->buatGedung($sid, 'Gedung Didanai Satu', 1);
        $g2 = $this->buatGedung($sid, 'Gedung Didanai Dua', 1);
        $gTidak = $this->buatGedung($sid, 'Gedung Tidak Didanai', 0);
        $gLain = $this->buatGedung($lain, 'Gedung Sekolah Lain', 1);
        $this->db->table('gedung')->where('id', $g1)->update(['nilai_boq' => 1000000]);
        $this->db->table('gedung')->where('id', $g2)->update(['nilai_boq' => 2000000]);
        $this->db->table('gedung')->where('id', $gTidak)->update(['nilai_boq' => 9000000]);
        $this->db->table('gedung')->where('id', $gLain)->update(['nilai_boq' => 8000000]);

        $bahan = $this->buatBahan($sid, 'SG-01', 'Semen Semua Gedung', 'zak', 50000);
        $analisa = $this->buatAnalisa($sid, 'A-SG', [
            ['bahan', 'Semen Semua Gedung', 'zak', 2.0, 50000, $bahan, null],
            ['upah', 'Pekerja', 'OH', 0.5, 100000, null, null],
        ]);
        // Didanai: volume 10 + 5; tidak didanai/lain volume besar tak ikut.
        $p1 = $this->buatPekerjaan($g1, ['analisa_id' => $analisa, 'kode_analisa' => 'A-SG', 'volume' => 10, 'harga_satuan' => 100000, 'jumlah' => 1000000]);
        $this->buatPekerjaan($g2, ['analisa_id' => $analisa, 'kode_analisa' => 'A-SG', 'volume' => 5, 'harga_satuan' => 100000, 'jumlah' => 500000]);
        $this->buatPekerjaan($gTidak, ['analisa_id' => $analisa, 'kode_analisa' => 'A-SG', 'volume' => 90, 'harga_satuan' => 100000, 'jumlah' => 9000000]);
        $this->buatPekerjaan($gLain, ['analisa_id' => $analisa, 'kode_analisa' => 'A-SG', 'volume' => 80, 'harga_satuan' => 100000, 'jumlah' => 8000000]);
        $this->db->table('realisasi')->insert([
            'pekerjaan_id' => $p1, 'tanggal' => date('Y-m-d'), 'volume' => 5,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // SPK Batal tidak ikut nilai SPK maupun qty dipesan (pagu bebas).
        $spkAktif = $this->buatSpk($sid, 1, $g1);
        $this->buatSpkDetail($spkAktif, $bahan, 4, 50000);
        $spkBatal = $this->buatSpk($sid, 2, $g1);
        $this->db->table('spk')->where('id', $spkBatal)->update(['status' => 'Batal']);
        $this->buatSpkDetail($spkBatal, $bahan, 100, 50000);

        session()->set('sekolah_id', $sid);
        $c = new TestableGedung();

        $ringkas = $c->pubDataSemuaGedung('ringkasan');
        $this->assertSame(200000.0, (float) $ringkas['total']['nilai_spk']);
        $this->assertSame(2, $ringkas['total']['jml_gedung']);
        $this->assertSame([$g1, $g2], array_map(static fn ($g) => (int) $g['id'], $ringkas['gedung']));
        $this->assertSame(3000000.0, (float) $ringkas['total']['boq_asli']);
        $this->assertSame(2, $ringkas['total']['jml_pekerjaan']);
        // Realisasi: 5 x harga berjalan pekerjaan g1 saja.
        $this->assertGreaterThan(0, (float) $ringkas['total']['nilai_realisasi']);
        $this->assertEqualsWithDelta(
            array_sum(array_column($ringkas['gedung'], 'nilai_realisasi')),
            (float) $ringkas['total']['nilai_realisasi'],
            0.01
        );

        $bahanData = $c->pubDataSemuaGedung('bahan');
        $this->assertCount(1, $bahanData['kebutuhan']['tertaut']);
        $b = $bahanData['kebutuhan']['tertaut'][0];
        $this->assertSame(30.0, (float) $b['qty_butuh']); // (10+5) x koef 2
        $this->assertSame(20.0, (float) $b['per_gedung'][$g1]);
        $this->assertSame(10.0, (float) $b['per_gedung'][$g2]);
        $this->assertSame(4.0, (float) $b['dipesan']); // SPK Batal 100 tak ikut

        $upahData = $c->pubDataSemuaGedung('upah');
        $this->assertSame(7.5, (float) $upahData['kebutuhan_upah'][0]['orang_hari']); // (10+5) x 0,5

        $boq = $c->pubDataSemuaGedung('boq');
        $this->assertCount(2, $boq['pekerjaan']);
    }

    public function testKosongBilaBelumAdaGedungDidanai(): void
    {
        $sid = $this->buatSekolah();
        $this->buatGedung($sid, 'Gedung Belum Didanai', 0);
        session()->set('sekolah_id', $sid);
        $data = (new TestableGedung())->pubDataSemuaGedung('ringkasan');
        $this->assertSame([], $data['gedung']);
        $this->assertSame(0, $data['total']['jml_gedung']);
        $this->assertSame(0.0, (float) $data['total']['boq_asli']);
    }
}
