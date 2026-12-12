<?php

namespace Tests\Support;

use App\Controllers\RencanaMingguan;

/**
 * Proxy RencanaMingguan::pemenuhanRencana() untuk pengujian database:
 * alokasi FIFO bahan keluar Buku Material ke rencana mingguan.
 */
class TestableRencanaMingguan extends RencanaMingguan
{
    public function pubPemenuhanRencana(): array
    {
        return $this->pemenuhanRencana();
    }

    public function pubHitung(array $r): array
    {
        return $this->hitung($r);
    }

    public function pubHitungGabungan(array $rencanaList): array
    {
        return $this->hitungGabungan($rencanaList);
    }

    public function pubRencanaDariIds(array $ids): array
    {
        return $this->rencanaDariIds($ids);
    }

    public function pubDaftarGabung(): array
    {
        return $this->daftarGabung();
    }
}
