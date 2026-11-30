<?php

namespace Tests\Support;

use App\Controllers\Upah;

/**
 * Proxy Upah protected-helper test (tidak menyentuh DB): akses logika
 * pembentukan baris upah dari isian formulir sederhana melalui method
 * public, agar pengujian unit tetap deterministik.
 */
class TestableUpah extends Upah
{
    public function pubBarisUpahDariPost(array $post, array $tarifMaster): array
    {
        return $this->barisUpahDariPost($post, $tarifMaster);
    }
}
