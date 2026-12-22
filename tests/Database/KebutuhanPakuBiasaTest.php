<?php

namespace Tests\Database;

use Tests\Support\PbjDatabaseTestCase;
use Tests\Support\TestableBaseController;

/**
 * Kasus AMWAL 22 Des 2026: panel Perlu Perhatian "Sisa bahan
 * negatif: B135 Paku Biasa — terpakai 10 dari RAB 0" padahal
 * penjaga keluar sudah mengenal Paku Biasa sebagai bahan BOQ
 * bowplank + peruntukan SPK manual (50128e4). Kebutuhan RAB di
 * Sisa Bahan/Dashboard/Master Bahan kini satu definisi dengan
 * penjaga lewat kebutuhanBahan()/petaPeruntukanGabungan().
 */
class KebutuhanPakuBiasaTest extends PbjDatabaseTestCase
{
    public function testPakuBiasaKebutuhanBowplankTerhitungBukanNol(): void
    {
        $sid = $this->buatSekolah();
        $gedung = $this->buatGedung($sid, 'RKB 3 kopel');
        $paku = $this->buatBahan($sid, 'B135', 'Paku Biasa', 'kg', 20000);

        // Analisa bowplank: komponen "Paku Biasa 12cm" TIDAK tertaut
        // bahan master; volume 100 x koefisien 0,12 = kebutuhan 12 kg.
        $analisa = $this->buatAnalisa($sid, 'BOW-01', [
            ['bahan', 'Paku Biasa 12cm', 'kg', 0.12, 20000, null, null],
            ['bahan', 'Bahan Tanpa Master', 'bh', 1.0, 1000, null, null],
        ]);
        $this->buatPekerjaan($gedung, [
            'nama' => 'Pek. Pemasangan Bowplank', 'analisa_id' => $analisa,
            'volume' => 100, 'satuan' => "m'",
        ]);

        // SPK manual (bukan Rencana Belanja): Paku Biasa terpakai 10.
        $spk = $this->buatSpk($sid, 12, $gedung);
        $this->buatSpkDetail($spk, $paku, 10, 20000);

        session()->set('sekolah_id', $sid);
        $ctl = new TestableBaseController();

        $kb = $ctl->pubKebutuhanBahan($gedung);
        $barisPaku = null;
        foreach ($kb['tertaut'] as $b) {
            if ((int) $b['bahan_id'] === $paku) {
                $barisPaku = $b;
            }
        }
        $this->assertNotNull($barisPaku, 'Paku Biasa harus masuk kebutuhan tertaut');
        $this->assertEqualsWithDelta(12.0, (float) $barisPaku['qty_butuh'], 0.0001);
        $this->assertStringContainsString('Bowplank', (string) ($barisPaku['label_peruntukan'] ?? ''));
        // Komponen nama setara tidak dobel di tak tertaut; yang
        // benar-benar tanpa master tetap tampil.
        $namaTakTertaut = array_column($kb['tak_tertaut'], 'nama');
        $this->assertNotContains('Paku Biasa 12cm', $namaTakTertaut);
        $this->assertContains('Bahan Tanpa Master', $namaTakTertaut);

        // Patokan Sisa Bahan/Dashboard: terpakai 10 <= kebutuhan 12,
        // tidak ada peringatan sisa negatif/Melebihi RAB.
        $petaButuh = [];
        foreach ($ctl->pubKebutuhanBahanSekolah()['tertaut'] as $b) {
            $petaButuh[(int) $b['bahan_id']] = (float) $b['qty_butuh'];
        }
        $this->assertEqualsWithDelta(12.0, $petaButuh[$paku] ?? 0.0, 0.0001);
        $this->assertFalse(qtyLebih(10.0, $petaButuh[$paku]));
        $this->assertNotSame('Melebihi RAB', statusSisaBahan($petaButuh[$paku], 10.0));
        // Kelebihan nyata tetap diperingatkan.
        $this->assertTrue(qtyLebih(13.0, $petaButuh[$paku]));
        $this->assertSame('Melebihi RAB', statusSisaBahan($petaButuh[$paku], 13.0));
    }

    public function testPeruntukanSpkManualTanpaKomponenBoq(): void
    {
        $sid = $this->buatSekolah();
        $gedung = $this->buatGedung($sid, 'RKB Uji');
        $bahan = $this->buatBahan($sid, 'BX-01', 'Bahan Manual Saja', 'kg', 1000);
        // Tanpa pekerjaan/komponen BOQ sama sekali; hanya SPK manual.
        $spk = $this->buatSpk($sid, 3, $gedung);
        $this->buatSpkDetail($spk, $bahan, 10, 1000);

        session()->set('sekolah_id', $sid);
        $kb = (new TestableBaseController())->pubKebutuhanBahan($gedung);
        $qty = null;
        foreach ($kb['tertaut'] as $b) {
            if ((int) $b['bahan_id'] === $bahan) {
                $qty = (float) $b['qty_butuh'];
            }
        }
        $this->assertEqualsWithDelta(10.0, $qty ?? 0.0, 0.0001);
        $this->assertFalse(qtyLebih(10.0, $qty ?? 0.0));
    }
}
