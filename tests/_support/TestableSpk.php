<?php

namespace Tests\Support;

use App\Controllers\Spk;

/**
 * Proxy inti batalkan/aktifkan SPK untuk pengujian database
 * (gerbang peran + redirect di Spk::batalkan()/aktifkan() tidak
 * ikut diuji di sini).
 */
class TestableSpk extends Spk
{
    public function pubProsesBatalkanSpk(int $id): ?string
    {
        return $this->prosesBatalkanSpk($id);
    }

    public function pubProsesAktifkanSpk(int $id): array
    {
        return $this->prosesAktifkanSpk($id);
    }
}
