<?php

namespace Tests\Support;

use App\Controllers\Material;

/** Proxy Material::dataCetakBukuMaterial() untuk pengujian database. */
class TestableMaterial extends Material
{
    public function pubDataCetakBukuMaterial(): array
    {
        return $this->dataCetakBukuMaterial();
    }
}
