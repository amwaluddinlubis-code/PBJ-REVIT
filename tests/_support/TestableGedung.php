<?php

namespace Tests\Support;

use App\Controllers\Gedung;

/** Proxy Gedung::dataSemuaGedung() untuk pengujian database. */
class TestableGedung extends Gedung
{
    public function pubDataSemuaGedung(string $tab): array
    {
        return $this->dataSemuaGedung($tab);
    }
}
