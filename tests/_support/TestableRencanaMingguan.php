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
}
