<?php

namespace Tests\Database;

use App\Libraries\PengimporKurvaS;
use Tests\Support\PbjDatabaseTestCase;

/**
 * PengimporKurvaS::impor() — impor Kurva S dari JSON Time Schedule.
 *
 * Yang dijaga: impor KEDUA (mis. Time Schedule revisi) tidak menabrak
 * kunci unik kurva_minggu (sekolah_id, minggu_ke). Impor menghapus
 * lunak rencana lama lalu menghidupkan kembali baris minggu bernomor
 * sama (pola yang sama dengan Kurva::mingguSimpan), sehingga jumlah
 * baris kurva_minggu tidak bertambah dan tanggalnya mengikuti revisi.
 */
class ImporKurvaSTest extends PbjDatabaseTestCase
{
    private int $sid;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sid = $this->buatSekolah();
        $this->buatGedung($this->sid, 'RKB 3');
    }

    private function payload(string $mulai1, float $bobotMinggu1): array
    {
        return [
            'minggu' => [
                ['ke' => 1, 'mulai' => $mulai1, 'selesai' => '2026-05-10'],
                ['ke' => 2, 'mulai' => '2026-05-11', 'selesai' => '2026-05-17'],
            ],
            'baris' => [
                [
                    'grup'   => 'RUANG KELAS BARU',
                    'bab'    => 'Pekerjaan Persiapan',
                    'jumlah' => 1000000,
                    'bobot'  => 2.5,
                    'minggu' => [$bobotMinggu1, 1.0],
                ],
            ],
        ];
    }

    private function mingguAktif(): array
    {
        return $this->db->table('kurva_minggu')
            ->where(['sekolah_id' => $this->sid, 'is_deleted' => 0])
            ->orderBy('minggu_ke')->get()->getResultArray();
    }

    public function testImporPertamaMengisiMingguDanRencana(): void
    {
        $hasil = (new PengimporKurvaS($this->db, $this->sid))
            ->impor($this->payload('2026-05-04', 1.5));

        $this->assertSame(2, $hasil['minggu']);
        $this->assertSame(1, $hasil['baris']);
        $this->assertCount(2, $this->mingguAktif());
        $rencana = $this->db->table('kurva_rencana')
            ->where(['sekolah_id' => $this->sid, 'is_deleted' => 0])
            ->get()->getResultArray();
        $this->assertCount(2, $rencana);
    }

    public function testImporKeduaTidakMenabrakKunciUnik(): void
    {
        $pengimpor = new PengimporKurvaS($this->db, $this->sid);
        $pengimpor->impor($this->payload('2026-05-04', 1.5));

        // Impor revisi: nomor minggu sama, tanggal & bobot berubah.
        $pengimpor->impor($this->payload('2026-05-06', 2.0));

        $aktif = $this->mingguAktif();
        $this->assertCount(2, $aktif);
        $this->assertSame('2026-05-06', $aktif[0]['tanggal_mulai']);

        // Baris minggu dihidupkan kembali, bukan ditambah: total baris
        // (termasuk yang terhapus lunak) tetap 2.
        $total = $this->db->table('kurva_minggu')
            ->where('sekolah_id', $this->sid)->countAllResults();
        $this->assertSame(2, $total);

        // Rencana lama terhapus lunak; yang aktif memuat bobot revisi.
        $rencana = $this->db->table('kurva_rencana')
            ->where(['sekolah_id' => $this->sid, 'is_deleted' => 0])
            ->orderBy('minggu_ke')->get()->getResultArray();
        $this->assertCount(2, $rencana);
        $this->assertEqualsWithDelta(2.0, (float) $rencana[0]['bobot_minggu'], 0.0001);
    }
}
