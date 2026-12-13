<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Foreign key ON UPDATE CASCADE (permintaan Wilda 13 Des 2026):
 * migrasi 000041 mengubah seluruh 21 FK aplikasi (14 tabel,
 * inventaris di docs/Daftar_Foreign_Key.md) menjadi ON UPDATE
 * CASCADE dengan ON DELETE dipertahankan. Nama constraint dicari
 * lewat information_schema (nama Forge otomatis tidak diasumsikan),
 * FK yang tidak ditemukan/sudah CASCADE dilewati (idempoten).
 */
class ForeignKeyCascadeTest extends CIUnitTestCase
{
    public function testMigrasiForeignKeyOnUpdateCascade(): void
    {
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        $path = $root . 'app/Database/Migrations/2026-12-13-000041_ForeignKeyOnUpdateCascade.php';
        $this->assertFileExists($path);
        $migrasi = (string) file_get_contents($path);

        $this->assertStringContainsString('class ForeignKeyOnUpdateCascade extends Migration', $migrasi);
        $this->assertStringContainsString("ubahAturanUpdate(\$fk, 'CASCADE')", $migrasi);
        $this->assertStringContainsString('ON UPDATE {$tulisUpdate} ON DELETE {$tulisDelete}', $migrasi);
        // Nama constraint sebenarnya dicari, tidak diasumsikan.
        $this->assertStringContainsString('information_schema.REFERENTIAL_CONSTRAINTS', $migrasi);
        $this->assertStringContainsString('information_schema.KEY_COLUMN_USAGE', $migrasi);
        $this->assertStringContainsString('DROP FOREIGN KEY {$nama}', $migrasi);
        $this->assertStringContainsString('ADD CONSTRAINT {$nama} FOREIGN KEY', $migrasi);

        // Seluruh tabel ber-FK dari inventaris disebut di daftar migrasi.
        foreach ([
            'bahan', 'penyedia', 'spk', 'spk_detail', 'survei_harga',
            'negosiasi', 'bap', 'bap_detail', 'bast', 'bast_detail',
            'invoice', 'pembayaran', 'buku_material', 'ahsp_acuan_komponen',
        ] as $tabel) {
            $this->assertStringContainsString("'tabel' => '{$tabel}'", $migrasi, "Tabel {$tabel} tidak ada di daftar FK migrasi 000041");
        }

        // Lima FK yang sebelumnya ON UPDATE SET NULL tercatat sebagai
        // aturan awal (tujuan down()).
        $this->assertSame(5, substr_count($migrasi, "'on_update_awal' => 'SET NULL'"));
        $this->assertSame(16, substr_count($migrasi, "'on_update_awal' => 'CASCADE'"));

        // Dokumen inventaris menyertai migrasi ini.
        $dokumen = $root . 'docs/Daftar_Foreign_Key.md';
        $this->assertFileExists($dokumen);
        $isiDokumen = (string) file_get_contents($dokumen);
        $this->assertStringContainsString('21 foreign key pada 14 tabel', $isiDokumen);
        $this->assertStringContainsString('Kolom relasi tanpa foreign key', $isiDokumen);
    }
}
