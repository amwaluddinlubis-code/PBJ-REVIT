<?php

namespace Tests\Database;

use Tests\Support\PbjDatabaseTestCase;
use Tests\Support\TestableBaseController;
use Tests\Support\TestableSpk;

/**
 * Status SPK otomatis di database: hitungan invoice
 * BaseController::kolomStatusSpk() + statusSpk(), inti
 * batalkan/aktifkan (Spk::prosesBatalkanSpk/prosesAktifkanSpk),
 * dan pencadangan pagu yang bebas saat SPK Batal.
 */
class StatusSpkOtomatisTest extends PbjDatabaseTestCase
{
    /** Baris SPK + hitungan invoice seperti query tampilan. */
    private function barisSpk(int $spkId): array
    {
        $c = new TestableBaseController();
        return $this->db->query(
            'SELECT s.*, ' . $c->pubKolomStatusSpk() . ' FROM spk s WHERE s.id = ?',
            [$spkId]
        )->getRowArray();
    }

    private function tandaiInvoiceLunas(int $invoiceId): int
    {
        $this->db->table('invoice')->where('id', $invoiceId)->update(['status' => 'Sudah Bayar']);
        return $this->buatPembayaran($invoiceId);
    }

    public function testTurunanDariInvoiceDanJurnal(): void
    {
        $sid = $this->buatSekolah();
        session()->set('sekolah_id', $sid);
        $spk = $this->buatSpk($sid, 1);

        // Belum ada invoice -> Aktif, walau kolom lama 'Selesai'.
        $this->db->table('spk')->where('id', $spk)->update(['status' => 'Selesai']);
        $this->assertSame('Aktif', statusSpk($this->barisSpk($spk)));

        // Invoice belum bayar -> Menunggu Bayar.
        $inv = $this->buatInvoice($spk, 201, 100000);
        $this->assertSame('Menunggu Bayar', statusSpk($this->barisSpk($spk)));

        // 'Sudah Bayar' TANPA jurnal aktif belum lunas.
        $this->db->table('invoice')->where('id', $inv)->update(['status' => 'Sudah Bayar']);
        $baris = $this->barisSpk($spk);
        $this->assertSame(1, (int) $baris['inv_belum_bayar']);
        $this->assertSame(0, (int) $baris['inv_lunas']);
        $this->assertSame('Menunggu Bayar', statusSpk($baris));

        // Jurnal aktif -> semua lunas -> Selesai.
        $jurnal = $this->buatPembayaran($inv);
        $this->assertSame('Selesai', statusSpk($this->barisSpk($spk)));

        // Jurnal dihapus lunak -> kembali Menunggu Bayar.
        $this->hapusLunakBaris('pembayaran', $jurnal);
        $this->assertSame('Menunggu Bayar', statusSpk($this->barisSpk($spk)));

        // Invoice dihapus lunak -> tidak dihitung -> Aktif.
        $this->hapusLunakBaris('invoice', $inv);
        $baris = $this->barisSpk($spk);
        $this->assertSame(0, (int) $baris['inv_total']);
        $this->assertSame('Aktif', statusSpk($baris));
    }

    public function testBatalkanDanAktifkanKembali(): void
    {
        $sid = $this->buatSekolah();
        session()->set('sekolah_id', $sid);
        $spk = $this->buatSpk($sid, 1);
        $inv = $this->buatInvoice($spk, 202, 100000);
        $c   = new TestableSpk();

        $this->assertNull($c->pubProsesBatalkanSpk($spk));
        $this->assertSame('Batal', statusSpk($this->barisSpk($spk)));
        // Batal dua kali ditolak.
        $this->assertNotNull($c->pubProsesBatalkanSpk($spk));

        // Aktifkan kembali: status turunan dari invoice belum bayar.
        [$galat, $statusBaru] = $c->pubProsesAktifkanSpk($spk);
        $this->assertNull($galat);
        $this->assertSame('Menunggu Bayar', $statusBaru);
        $this->assertSame('Menunggu Bayar', statusSpk($this->barisSpk($spk)));
        // Aktifkan yang tidak Batal ditolak.
        [$galat2] = $c->pubProsesAktifkanSpk($spk);
        $this->assertNotNull($galat2);
    }

    public function testSpkBerinvoiceLunasTidakBisaDibatalkan(): void
    {
        $sid = $this->buatSekolah();
        session()->set('sekolah_id', $sid);
        $spk = $this->buatSpk($sid, 1);
        $inv = $this->buatInvoice($spk, 203, 100000);
        $this->tandaiInvoiceLunas($inv);
        $this->assertSame('Selesai', statusSpk($this->barisSpk($spk)));

        $c = new TestableSpk();
        $this->assertNotNull($c->pubProsesBatalkanSpk($spk));
        $this->assertSame('Selesai', statusSpk($this->barisSpk($spk)));
    }

    public function testBatalMembebaskanPencadanganPagu(): void
    {
        $sid = $this->buatSekolah(1000000);
        session()->set('sekolah_id', $sid);
        $spk = $this->buatSpk($sid, 1);
        $this->buatSpkDetail($spk, null, 2, 200000); // nilai SPK 400.000

        $base = new TestableBaseController();
        $this->assertSame(400000.0, $base->pubPencadanganPagu()['komitmen']);

        $c = new TestableSpk();
        $this->assertNull($c->pubProsesBatalkanSpk($spk));
        $this->assertSame(0.0, $base->pubPencadanganPagu()['komitmen']);

        [$galat] = $c->pubProsesAktifkanSpk($spk);
        $this->assertNull($galat);
        $this->assertSame(400000.0, $base->pubPencadanganPagu()['komitmen']);
    }
}
