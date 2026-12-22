<?php

namespace Tests\Support;

use App\Controllers\BaseController;

/**
 * Proxy BaseController protected-helper test (tidak menyentuh DB):
 * akses logika yang dilindungi `protected` melalui method public,
 * agar pengujian unit tetap deterministik dan bebas konfigurasi DB.
 */
class TestableBaseController extends BaseController
{
    public function pubTerbilang($n): string
    {
        return $this->terbilang($n);
    }

    public function pubRp($n): string
    {
        return $this->rp($n);
    }

    public function pubBarisIsiInvoice(array $rincian): array
    {
        return $this->barisIsiInvoice($rincian);
    }

    public function pubRingkasanIsiInvoice(array $rincian): string
    {
        return $this->ringkasanIsiInvoice($rincian);
    }

    public function pubKeteranganBayarManual(string $keterangan, array $rincian): bool
    {
        return $this->keteranganBayarManual($keterangan, $rincian);
    }

    public function pubUraianBayarInvoice(string $keterangan, array $rincian, int $nomorUrut, ?string $tglInv, int $spkNomor, ?string $penyedia): string
    {
        return $this->uraianBayarInvoice($keterangan, $rincian, $nomorUrut, $tglInv, $spkNomor, $penyedia);
    }

    public function pubKetentuanPbj(float $nilai): array
    {
        return $this->ketentuanPbj($nilai);
    }

    public function pubTanggalBawaanDari(?string $warisan, ?array $bt, string $hariIni, ?string $lantai = null, string $labelWarisan = 'tanggal tahap sebelumnya'): array
    {
        return $this->tanggalBawaanDari($warisan, $bt, $hariIni, $lantai, $labelWarisan);
    }

    public function pubTanggalBawaanKeuanganDari(?array $bt, string $hariIni, ?string $terakhirDiBulanTerbuka, ?string $lantai = null, string $labelLantai = 'pencatatan terakhir'): array
    {
        return $this->tanggalBawaanKeuanganDari($bt, $hariIni, $terakhirDiBulanTerbuka, $lantai, $labelLantai);
    }

    public function pubRentangTanggalKeuanganDari(?array $bt, ?string $lantai = null): array
    {
        return $this->rentangTanggalKeuanganDari($bt, $lantai);
    }

    public function pubPratinjauTutupBukuDari(array $dasar, array $isian, array $sudahAda): array
    {
        return $this->pratinjauTutupBukuDari($dasar, $isian, $sudahAda);
    }

    public function pubPajakPembelian(float $nilai, float $ppnTermasuk): array
    {
        return $this->pajakPembelian($nilai, $ppnTermasuk);
    }

    public function pubPotonganPajak(?string $jenis, float $jumlah): float
    {
        return $this->potonganPajak($jenis, $jumlah);
    }

    public function pubPph21UpahHarian(float $tarifPerHari, float $orangHari): float
    {
        return $this->pph21UpahHarian($tarifPerHari, $orangHari);
    }

    public function pubLabelSetor(string $jenis): string
    {
        return $this->labelSetor($jenis);
    }

    public function pubOpsiPajakBiayaLain(): array
    {
        return $this->opsiPajakBiayaLain();
    }

    public function pubFaktorSatuan(?string $satuanKomponen, array $bahan): float
    {
        return $this->faktorSatuan($satuanKomponen, $bahan);
    }

    public function pubAlokasiProporsional(float $total, array $bobot): array
    {
        return $this->alokasiProporsional($total, $bobot);
    }

    public function pubPeruntukanDariKontribusi(float $qtyBeli, array $kontribusi): array
    {
        return $this->peruntukanDariKontribusi($qtyBeli, $kontribusi);
    }

    public function pubGalatSaldoDariEntri(array $entri, string $kanal, string $dariTanggal): ?string
    {
        return $this->galatSaldoDariEntri($entri, $kanal, $dariTanggal);
    }

    public function pubSaldoDariEntri(array $entri, string $tanggal): float
    {
        return $this->saldoDariEntri($entri, $tanggal);
    }

    public function pubKekuranganDariEntri(array $entri, string $tanggal, float $dibayar): float
    {
        return $this->kekuranganDariEntri($entri, $tanggal, $dibayar);
    }

    public function pubUrutkanEntriDibuat(array $entri): array
    {
        return $this->urutkanEntriDibuat($entri);
    }

    public function pubUrutkanEntriBuku(array $entri): array
    {
        return $this->urutkanEntriBuku($entri);
    }

    public function pubGalatBarisSetorMultiDari(array $baris): array
    {
        return $this->galatBarisSetorMultiDari($baris);
    }

    public function pubLantaiDariDaftarTanggal(array $daftar, ?string $awalBulanTerbuka, ?string $kecualiTabel = null, ?int $kecualiId = null, array $kecualiIds = []): string
    {
        return $this->lantaiDariDaftarTanggal($daftar, $awalBulanTerbuka, $kecualiTabel, $kecualiId, $kecualiIds);
    }

    public function pubKelompokUpah(array $rows): array
    {
        return $this->kelompokUpah($rows);
    }

    public function pubUraianUpahGrup(array $grup): string
    {
        return $this->uraianUpahGrup($grup);
    }

    public function pubGalatLantaiTanggal(string $tanggal, string $lantai, ?string $tglLama = null): ?string
    {
        return $this->galatLantaiTanggal($tanggal, $lantai, $tglLama);
    }

    public function pubTanggalDokumenDari(?string $warisan, ?array $bt, string $hariIni): string
    {
        return $this->tanggalDokumenDari($warisan, $bt, $hariIni);
    }

    public function pubPemeriksaDari(?string $terpilih, array $daftar): string
    {
        return $this->pemeriksaDari($terpilih, $daftar);
    }

    public function pubGalatImpersonate(array $saya, ?array $target, bool $sedangImpersonate): ?string
    {
        return $this->galatImpersonate($saya, $target, $sedangImpersonate);
    }

    // --- Proxy mesin uang (butuh database tes grup 'tests') ---

    public function pubHargaBerjalan(array $p, ?int $sid = null): float
    {
        return $this->hargaBerjalan($p, $sid);
    }

    public function pubPetaHargaAhsp(?int $sid = null): array
    {
        return $this->petaHargaAhsp($sid);
    }

    public function pubHargaAhspKode(?string $kode, ?int $sid = null): ?float
    {
        return $this->hargaAhspKode($kode, $sid);
    }

    public function pubTotalBoqGedung(int $gedungId): float
    {
        return $this->totalBoqGedung($gedungId);
    }

    public function pubTotalBoqAktif(?int $sid = null): float
    {
        return $this->totalBoqAktif($sid);
    }

    public function pubVerifikasiAnggaran(?int $sid = null): array
    {
        return $this->verifikasiAnggaran($sid);
    }

    public function pubNomorSpkBerikutnya(?int $sid = null): int
    {
        return $this->nomorSpkBerikutnya($sid);
    }

    public function pubSid(): int
    {
        return $this->sid();
    }

    public function pubKolomStatusSpk(string $alias = 's'): string
    {
        return $this->kolomStatusSpk($alias);
    }

    public function pubPencadanganPagu(): array
    {
        return $this->pencadanganPagu();
    }

    public function pubKebutuhanBahan(int $gedungId): array
    {
        return $this->kebutuhanBahan($gedungId);
    }

    public function pubKebutuhanBahanSekolah(): array
    {
        return $this->kebutuhanBahanSekolah();
    }
}
