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
 * Migrasi 000042 menambah FK untuk 54 kolom relasi yang sebelumnya
 * tanpa FK (20 nullable ON DELETE SET NULL, 34 NOT NULL CASCADE),
 * membersihkan yatim sebelum ADD CONSTRAINT; tiga kolom
 * polimorfik/pengikat grup sengaja tetap tanpa FK. Total sesudah
 * 000042: 75 FK pada 41 tabel.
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
        // DROP + ADD constraint bernama sama dalam satu ALTER ditolak
        // InnoDB/MariaDB errno 121 — wajib dua ALTER terpisah.
        $this->assertStringNotContainsString('DROP FOREIGN KEY {$nama},', $migrasi);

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

        // Dokumen inventaris menyertai migrasi ini (total diperbarui
        // sesudah migrasi 000042: 75 FK pada 41 tabel).
        $dokumen = $root . 'docs/Daftar_Foreign_Key.md';
        $this->assertFileExists($dokumen);
        $isiDokumen = (string) file_get_contents($dokumen);
        $this->assertStringContainsString('75 foreign key pada 41 tabel', $isiDokumen);
        $this->assertStringContainsString('Kolom relasi tanpa foreign key', $isiDokumen);
    }

    public function testMigrasiForeignKeySemuaRelasi(): void
    {
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        $path = $root . 'app/Database/Migrations/2026-12-13-000042_ForeignKeySemuaRelasi.php';
        $this->assertFileExists($path);
        $migrasi = (string) file_get_contents($path);

        $this->assertStringContainsString('class ForeignKeySemuaRelasi extends Migration', $migrasi);
        $this->assertStringContainsString('ON UPDATE CASCADE ON DELETE {$fk[\'on_delete\']}', $migrasi);
        // Guard keberadaan + idempoten lewat information_schema.
        $this->assertStringContainsString('information_schema.COLUMNS', $migrasi);
        $this->assertStringContainsString('information_schema.KEY_COLUMN_USAGE', $migrasi);
        $this->assertStringContainsString('ADD CONSTRAINT', $migrasi);
        $this->assertStringContainsString('DROP FOREIGN KEY', $migrasi);
        // Pembersihan yatim: nullable di-NULL-kan, NOT NULL dihapus.
        $this->assertStringContainsString('LEFT JOIN', $migrasi);
        $this->assertStringContainsString('SET c.{$kolom} = NULL', $migrasi);
        $this->assertStringContainsString('DELETE c FROM', $migrasi);

        // Tepat 54 FK baru: 20 nullable SET NULL, 34 NOT NULL CASCADE.
        $this->assertSame(54, substr_count($migrasi, "'rujuk_tabel' =>"));
        $this->assertSame(20, substr_count($migrasi, "'nullable' => true, 'on_delete' => 'SET NULL'"));
        $this->assertSame(34, substr_count($migrasi, "'nullable' => false, 'on_delete' => 'CASCADE'"));

        // Seluruh tabel anak FK baru disebut di daftar migrasi.
        foreach ([
            'spk', 'spk_detail', 'bast', 'buku_material', 'gedung',
            'pekerjaan', 'analisa', 'analisa_komponen', 'upah_master',
            'realisasi', 'upah_bayar', 'impor_log', 'biaya_lain',
            'kas_transaksi', 'bukti_setor', 'foto_progres', 'dokumen_spk',
            'revisi_pekerjaan', 'bahan_konversi', 'audit_events',
            'rencana_mingguan', 'rencana_mingguan_detail', 'kurva_minggu',
            'kurva_rencana', 'ahsp_acuan', 'spk_tenaga',
            'simulasi_realisasi', 'laporan_template', 'tutup_buku',
            'tutup_buku_baris', 'spk_detail_peruntukan',
        ] as $tabel) {
            $this->assertStringContainsString("'tabel' => '{$tabel}'", $migrasi, "Tabel {$tabel} tidak ada di daftar FK migrasi 000042");
        }

        // Tiga kolom bukan rujukan tabel sengaja tidak diberi FK.
        foreach (['grup_id', 'entitas_id', 'ref_id'] as $kolom) {
            $this->assertStringNotContainsString("'kolom' => '{$kolom}'", $migrasi, "Kolom {$kolom} tidak boleh diberi FK");
        }

        // Dokumen inventaris menyebut total dan pembersihan yatim.
        $isiDokumen = (string) file_get_contents($root . 'docs/Daftar_Foreign_Key.md');
        $this->assertStringContainsString('75 foreign key pada 41 tabel', $isiDokumen);
        $this->assertStringContainsString('Pembersihan yatim oleh migrasi 000042', $isiDokumen);
        $this->assertStringContainsString('spk_detail_peruntukan_pekerjaan_id_fk', $isiDokumen);
    }
}
