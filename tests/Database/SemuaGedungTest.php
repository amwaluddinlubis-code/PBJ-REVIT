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
        // Dua pekerjaan kembar (Bab/nama/kode/satuan sama) digabung 1 baris.
        $this->assertCount(1, $boq['pekerjaan']);
        $this->assertTrue($boq['pekerjaan'][0]['gabungan']);
        $this->assertSame(2, $boq['pekerjaan'][0]['jml_gedung']);
        $this->assertSame(15.0, (float) $boq['pekerjaan'][0]['vol_berjalan']);
        // Nama gedung penyumbang membawa id pekerjaan asal untuk modal
        // detail per gedung (klik nama gedung, format modal sama).
        $this->assertCount(2, $boq['pekerjaan'][0]['gedung_list']);
        foreach ($boq['pekerjaan'][0]['gedung_list'] as $gl) {
            $this->assertGreaterThan(0, (int) $gl['pekerjaan_id']);
            $this->assertContains((int) $gl['pekerjaan_id'], $boq['pekerjaan'][0]['ids']);
        }
    }

    /**
     * Kolom Gedung/Rincian per Gedung rapi (22 Des 2026): lencana
     * jumlah di atas, tiap gedung satu baris kecil sejajar
     * (gedung-baris: nama tautan kiri, volume kanan tabular),
     * bukan lagi mengalir dipisah titik tengah.
     */
    public function testKolomGedungRapiSatuBarisPerGedung(): void
    {
        $view = file_get_contents(APPPATH . 'Views/gedung/semua.php');
        $this->assertStringContainsString('class="gedung-rincian"', $view);
        $this->assertStringContainsString('class="gedung-lencana"', $view);
        $this->assertSame(3, substr_count($view, 'class="gedung-baris"'));
        $this->assertSame(2, substr_count($view, 'class="gedung-vol"'));
        $this->assertStringNotContainsString("implode(' · '", $view);
        $css = file_get_contents(FCPATH . 'assets/app.css');
        $this->assertStringContainsString('.gedung-baris{display:flex;justify-content:space-between', $css);
        $this->assertStringContainsString('font-variant-numeric:tabular-nums', $css);
    }

    /**
     * Detail kebutuhan per pekerjaan (tombol mata BOQ Semua Gedung):
     * kebutuhan = volume berjalan x koefisien, total bahan/upah/analisa
     * cocok harga berjalan (tarif upah efektif Master Upah), isolasi
     * sekolah + gedung didanai, keadaan kosong tanpa komponen AHSP.
     */
    public function testDetailKebutuhanPekerjaan(): void
    {
        $sid = $this->buatSekolah();
        $lain = $this->buatSekolah();
        $gDidanai = $this->buatGedung($sid, 'Gedung Didanai Detail', 1);
        $gTidak = $this->buatGedung($sid, 'Gedung Tidak Didanai Detail', 0);
        $gLain = $this->buatGedung($lain, 'Gedung Sekolah Lain Detail', 1);

        $bahan = $this->buatBahan($sid, 'DT-01', 'Semen Detail', 'zak', 50000);
        $upahMaster = $this->buatUpahMaster($sid, 'Pekerja', 120000);
        $analisa = $this->buatAnalisa($sid, 'A-DT', [
            ['bahan', 'Semen Detail', 'zak', 2.0, 50000, $bahan, null],
            ['upah', 'Pekerja', 'OH', 0.5, 100000, null, $upahMaster],
            ['alat', 'Molen', 'hari', 0.1, 200000, null, null],
        ]);
        // Volume berjalan = volume_revisi 12 (bukan volume awal 10).
        $p = $this->buatPekerjaan($gDidanai, [
            'nama' => 'Pekerjaan Detail', 'bab' => 'Pekerjaan Beton',
            'analisa_id' => $analisa, 'kode_analisa' => 'A-DT',
            'volume' => 10, 'volume_revisi' => 12, 'harga_satuan' => 999, 'jumlah' => 9990,
        ]);
        $pTidak = $this->buatPekerjaan($gTidak, ['analisa_id' => $analisa, 'kode_analisa' => 'A-DT', 'volume' => 3]);
        $pLain = $this->buatPekerjaan($gLain, ['analisa_id' => $analisa, 'kode_analisa' => 'A-DT', 'volume' => 3]);
        $pKosong = $this->buatPekerjaan($gDidanai, ['nama' => 'Tanpa Komponen', 'volume' => 4, 'harga_satuan' => 75000]);
        $pRevisi = $this->buatPekerjaan($gDidanai, [
            'analisa_id' => $analisa, 'kode_analisa' => 'A-DT',
            'volume' => 1, 'harga_satuan' => 999, 'harga_revisi' => 200000,
        ]);

        session()->set('sekolah_id', $sid);
        $c = new TestableGedung();

        $d = $c->pubDataDetailKebutuhanPekerjaan($p, true);
        $this->assertNotNull($d);
        $this->assertSame('Gedung Didanai Detail', $d['pekerjaan']['nama_gedung']);
        $this->assertSame(12.0, $d['pekerjaan']['vol_berjalan']);
        // Bahan: 12 x 2 = 24 zak x 50.000.
        $this->assertCount(1, $d['bahan']);
        $this->assertSame(24.0, $d['bahan'][0]['kebutuhan']);
        $this->assertSame(1200000.0, $d['bahan'][0]['jumlah']);
        // Tenaga: 12 x 0,5 = 6 OH, tarif efektif Master Upah 120.000.
        $this->assertCount(1, $d['upah']);
        $this->assertSame(6.0, $d['upah'][0]['kebutuhan']);
        $this->assertSame(120000.0, $d['upah'][0]['harga_satuan']);
        $this->assertSame(720000.0, $d['upah'][0]['jumlah']);
        // Alat ikut total analisa: 12 x 0,1 x 200.000.
        $this->assertEqualsWithDelta(240000.0, $d['total']['alat'], 0.01);
        $this->assertSame(1200000.0, $d['total']['bahan']);
        $this->assertSame(720000.0, $d['total']['upah']);
        $this->assertEqualsWithDelta(2160000.0, $d['total']['analisa'], 0.01);
        $this->assertEqualsWithDelta(180000.0, $d['total']['analisa_per_satuan'], 0.01);
        $this->assertSame(180000.0, $d['pekerjaan']['harga_berjalan']);
        $this->assertEqualsWithDelta(0.0, $d['selisih_per_satuan'], 0.01);

        // Isolasi: Semua Gedung wajib didanai; sekolah lain selalu tertutup.
        $this->assertNull($c->pubDataDetailKebutuhanPekerjaan($pTidak, true));
        $this->assertNotNull($c->pubDataDetailKebutuhanPekerjaan($pTidak, false));
        $this->assertNull($c->pubDataDetailKebutuhanPekerjaan($pLain, true));
        $this->assertNull($c->pubDataDetailKebutuhanPekerjaan($pLain, false));

        // Kosong tanpa komponen AHSP: berpanduan, harga dokumen berjalan.
        $kosong = $c->pubDataDetailKebutuhanPekerjaan($pKosong, true);
        $this->assertNotNull($kosong);
        $this->assertFalse($kosong['ada_komponen']);
        $this->assertSame([], $kosong['bahan']);
        $this->assertSame([], $kosong['upah']);
        $this->assertStringContainsString('belum mempunyai komponen AHSP', $kosong['catatan']);
        $this->assertSame(75000.0, $kosong['pekerjaan']['harga_berjalan']);

        // Harga BA Revisi: selisih dari total analisa dinyatakan.
        $revisi = $c->pubDataDetailKebutuhanPekerjaan($pRevisi, true);
        $this->assertNotNull($revisi);
        $this->assertSame(20000.0, $revisi['selisih_per_satuan']);
        $this->assertStringContainsString('BA Revisi', $revisi['catatan']);
    }


    /**
     * BOQ Semua Gedung digabung per Bab+pekerjaan+kode analisa+satuan
     * (22 Des 2026): volume/jumlah dijumlah, harga beda jadi rentang,
     * baris tanpa kembaran tetap, detail gabungan = jumlah detail
     * per gedung, isolasi id campuran ditolak.
     */
    public function testBoqGabungPekerjaanKembar(): void
    {
        $sid = $this->buatSekolah();
        $g1 = $this->buatGedung($sid, 'Gedung Gabung Satu', 1);
        $g2 = $this->buatGedung($sid, 'Gedung Gabung Dua', 1);
        $gTidak = $this->buatGedung($sid, 'Gedung Gabung Tidak Didanai', 0);
        $bahan = $this->buatBahan($sid, 'GB-01', 'Semen Gabung', 'zak', 50000);
        $analisa = $this->buatAnalisa($sid, 'A-GB', [
            ['bahan', 'Semen Gabung', 'zak', 2.0, 50000, $bahan, null],
            ['upah', 'Pekerja', 'OH', 0.5, 100000, null, null],
        ]);
        $isi = ['nama' => 'Pekerjaan Kembar', 'bab' => 'Pekerjaan Beton', 'analisa_id' => $analisa,
                'kode_analisa' => 'A-GB', 'satuan' => 'm3', 'harga_satuan' => 150000];
        $p1 = $this->buatPekerjaan($g1, $isi + ['volume' => 10, 'jumlah' => 1500000]);
        // Gedung dua harga BA Revisi beda: rentang harga tampil.
        $p2 = $this->buatPekerjaan($g2, $isi + ['volume' => 5, 'jumlah' => 1000000, 'harga_revisi' => 200000]);
        $pSendiri = $this->buatPekerjaan($g1, ['nama' => 'Pekerjaan Sendiri', 'bab' => 'Lain', 'volume' => 1, 'harga_satuan' => 1000]);
        $pTidak = $this->buatPekerjaan($gTidak, $isi + ['volume' => 99]);

        session()->set('sekolah_id', $sid);
        $c = new TestableGedung();
        $boq = $c->pubDataSemuaGedung('boq')['pekerjaan'];
        $this->assertCount(2, $boq); // 1 gabungan + 1 sendiri
        $gab = $boq[0];
        $this->assertTrue($gab['gabungan']);
        $this->assertSame([$p1, $p2], $gab['ids']);
        $this->assertSame(15.0, (float) $gab['vol_berjalan']);
        $this->assertSame(150000.0, (float) $gab['harga_min']);
        $this->assertSame(200000.0, (float) $gab['harga_max']);
        // Jumlah gabungan = 10x150rb + 5x200rb, sama dengan sebelum digabung.
        $this->assertSame(2500000.0, (float) $gab['jumlah_berjalan']);
        $this->assertSame([$g1, $g2], array_column($gab['gedung_list'], 'id'));
        $this->assertFalse($boq[1]['gabungan']);
        $this->assertSame($pSendiri, (int) $boq[1]['id']);

        // Detail gabungan = jumlah detail per gedung.
        $d = $c->pubDataDetailKebutuhanGabungan([$p1, $p2]);
        $this->assertNotNull($d);
        $this->assertTrue($d['gabungan']);
        $this->assertCount(2, $d['kontribusi']);
        $this->assertSame(15.0, $d['pekerjaan']['vol_berjalan']);
        $this->assertSame(30.0, $d['bahan'][0]['kebutuhan']); // 15 x koef 2
        $this->assertSame(1500000.0, $d['bahan'][0]['jumlah']);
        $this->assertSame(7.5, $d['upah'][0]['kebutuhan']);
        $this->assertSame(750000.0, $d['upah'][0]['jumlah']);
        $this->assertSame(2250000.0, $d['total']['analisa']);
        $d1 = $c->pubDataDetailKebutuhanPekerjaan($p1, true);
        $d2 = $c->pubDataDetailKebutuhanPekerjaan($p2, true);
        $this->assertEqualsWithDelta(
            $d1['total']['analisa'] + $d2['total']['analisa'],
            $d['total']['analisa'],
            0.01
        );
        // Id gedung tidak didanai ikut = ditolak seluruhnya.
        $this->assertNull($c->pubDataDetailKebutuhanGabungan([$p1, $pTidak]));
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
