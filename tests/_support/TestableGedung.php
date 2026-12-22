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

    public function pubDataDetailKebutuhanPekerjaan(int $id, bool $wajibDidanai): ?array
    {
        return $this->dataDetailKebutuhanPekerjaan($id, $wajibDidanai);
    }

    public function pubDataDetailKebutuhanGabungan(array $ids): ?array
    {
        return $this->dataDetailKebutuhanGabungan($ids);
    }
}
