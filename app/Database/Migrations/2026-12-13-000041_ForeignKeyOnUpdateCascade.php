<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Semua foreign key aplikasi menjadi ON UPDATE CASCADE (permintaan
 * Wilda 13 Des 2026). Inventaris lengkap FK beserta keterangannya
 * ada di docs/Daftar_Foreign_Key.md: 21 FK pada 14 tabel, hasil
 * migrasi 000001–000040. Enam belas FK sudah ON UPDATE CASCADE;
 * lima FK berikut masih ON UPDATE SET NULL dan diubah migrasi ini:
 * spk.penyedia_id, spk_detail.spk_id, spk_detail.bahan_id,
 * invoice.bap_id, invoice.bast_id. ON DELETE TIDAK diubah —
 * aturan yang sedang berlaku di database dipertahankan persis
 * (saat ini seluruhnya CASCADE).
 *
 * Nama constraint tidak diasumsikan: FK dari Forge bernama otomatis
 * MySQL (mis. spk_ibfk_1), empat FK sekolah_id bernama eksplisit.
 * Untuk tiap FK pada daftar di bawah, nama constraint sebenarnya
 * dicari lewat information_schema dengan mencocokkan tabel, kolom,
 * dan rujukan, lalu constraint itu di-drop dan dibuat ulang dengan
 * nama yang sama. FK yang tidak ditemukan dilewati tanpa error,
 * dan FK yang ON UPDATE-nya sudah sesuai tujuan dilewati
 * (idempoten). Migrasi ini tidak menambah/mengubah kolom, jadi
 * peringatan AGENTS.md soal penjaga fieldExists + migrate:refresh
 * satu proses tidak berlaku di sini.
 *
 * down() mengembalikan ON UPDATE ke aturan semula per daftar yang
 * sama. Aturan NO ACTION ditulis sebagai RESTRICT pada ALTER —
 * keduanya sinonim di MySQL/MariaDB.
 */
class ForeignKeyOnUpdateCascade extends Migration
{
    /**
     * Daftar FK final sesudah migrasi 000001–000040.
     * on_update_awal = aturan sebelum migrasi ini (tujuan down()).
     *
     * @var list<array{tabel: string, kolom: list<string>, rujuk_tabel: string, rujuk_kolom: list<string>, on_update_awal: string}>
     */
    private array $daftar = [
        ['tabel' => 'bahan', 'kolom' => ['sekolah_id'], 'rujuk_tabel' => 'sekolah', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'CASCADE'],
        ['tabel' => 'penyedia', 'kolom' => ['sekolah_id'], 'rujuk_tabel' => 'sekolah', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'CASCADE'],
        ['tabel' => 'spk', 'kolom' => ['sekolah_id'], 'rujuk_tabel' => 'sekolah', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'CASCADE'],
        ['tabel' => 'spk', 'kolom' => ['penyedia_id'], 'rujuk_tabel' => 'penyedia', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'SET NULL'],
        ['tabel' => 'spk_detail', 'kolom' => ['sekolah_id'], 'rujuk_tabel' => 'sekolah', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'CASCADE'],
        ['tabel' => 'spk_detail', 'kolom' => ['spk_id'], 'rujuk_tabel' => 'spk', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'SET NULL'],
        ['tabel' => 'spk_detail', 'kolom' => ['bahan_id'], 'rujuk_tabel' => 'bahan', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'SET NULL'],
        ['tabel' => 'survei_harga', 'kolom' => ['bahan_id'], 'rujuk_tabel' => 'bahan', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'CASCADE'],
        ['tabel' => 'negosiasi', 'kolom' => ['bahan_id'], 'rujuk_tabel' => 'bahan', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'CASCADE'],
        ['tabel' => 'bap', 'kolom' => ['spk_id'], 'rujuk_tabel' => 'spk', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'CASCADE'],
        ['tabel' => 'bap_detail', 'kolom' => ['bap_id'], 'rujuk_tabel' => 'bap', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'CASCADE'],
        ['tabel' => 'bap_detail', 'kolom' => ['detail_id'], 'rujuk_tabel' => 'spk_detail', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'CASCADE'],
        ['tabel' => 'bast', 'kolom' => ['spk_id'], 'rujuk_tabel' => 'spk', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'CASCADE'],
        ['tabel' => 'bast_detail', 'kolom' => ['bast_id'], 'rujuk_tabel' => 'bast', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'CASCADE'],
        ['tabel' => 'bast_detail', 'kolom' => ['detail_id'], 'rujuk_tabel' => 'spk_detail', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'CASCADE'],
        ['tabel' => 'invoice', 'kolom' => ['spk_id'], 'rujuk_tabel' => 'spk', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'CASCADE'],
        ['tabel' => 'invoice', 'kolom' => ['bap_id'], 'rujuk_tabel' => 'bap', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'SET NULL'],
        ['tabel' => 'invoice', 'kolom' => ['bast_id'], 'rujuk_tabel' => 'bast', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'SET NULL'],
        ['tabel' => 'pembayaran', 'kolom' => ['invoice_id'], 'rujuk_tabel' => 'invoice', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'CASCADE'],
        ['tabel' => 'buku_material', 'kolom' => ['bahan_id'], 'rujuk_tabel' => 'bahan', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'CASCADE'],
        ['tabel' => 'ahsp_acuan_komponen', 'kolom' => ['acuan_id'], 'rujuk_tabel' => 'ahsp_acuan', 'rujuk_kolom' => ['id'], 'on_update_awal' => 'CASCADE'],
    ];

    public function up()
    {
        foreach ($this->daftar as $fk) {
            $this->ubahAturanUpdate($fk, 'CASCADE');
        }
    }

    public function down()
    {
        foreach ($this->daftar as $fk) {
            $this->ubahAturanUpdate($fk, $fk['on_update_awal']);
        }
    }

    /**
     * Ubah ON UPDATE satu FK menjadi $tujuan, ON DELETE dipertahankan
     * persis seperti yang sedang berlaku di database. FK yang tidak
     * ditemukan atau sudah beraturan $tujuan dilewati.
     *
     * @param array{tabel: string, kolom: list<string>, rujuk_tabel: string, rujuk_kolom: list<string>, on_update_awal: string} $fk
     */
    private function ubahAturanUpdate(array $fk, string $tujuan): void
    {
        if ($this->db->getPlatform() !== 'MySQLi') {
            return;
        }

        $baris = $this->db->query(
            'SELECT rc.CONSTRAINT_NAME AS nama, rc.UPDATE_RULE AS aturan_update, rc.DELETE_RULE AS aturan_delete
             FROM information_schema.REFERENTIAL_CONSTRAINTS rc
             JOIN information_schema.KEY_COLUMN_USAGE kcu
               ON kcu.CONSTRAINT_SCHEMA = rc.CONSTRAINT_SCHEMA
              AND kcu.CONSTRAINT_NAME = rc.CONSTRAINT_NAME
              AND kcu.TABLE_NAME = rc.TABLE_NAME
             WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
               AND rc.TABLE_NAME = ?
               AND rc.REFERENCED_TABLE_NAME = ?
             GROUP BY rc.CONSTRAINT_NAME, rc.UPDATE_RULE, rc.DELETE_RULE
             HAVING GROUP_CONCAT(kcu.COLUMN_NAME ORDER BY kcu.ORDINAL_POSITION) = ?
                AND GROUP_CONCAT(kcu.REFERENCED_COLUMN_NAME ORDER BY kcu.ORDINAL_POSITION) = ?',
            [$fk['tabel'], $fk['rujuk_tabel'], implode(',', $fk['kolom']), implode(',', $fk['rujuk_kolom'])]
        )->getRowArray();

        if ($baris === null) {
            return; // FK tidak ada di instalasi ini — lewati tanpa error
        }

        $sekarang = strtoupper((string) $baris['aturan_update']);
        if ($sekarang === $tujuan
            || ($tujuan === 'NO ACTION' && $sekarang === 'RESTRICT')
            || ($tujuan === 'RESTRICT' && $sekarang === 'NO ACTION')) {
            return; // sudah sesuai tujuan (idempoten)
        }

        $nama     = '`' . str_replace('`', '``', (string) $baris['nama']) . '`';
        $tabel    = '`' . $fk['tabel'] . '`';
        $kolom    = '`' . implode('`, `', $fk['kolom']) . '`';
        $rujuk    = '`' . $fk['rujuk_tabel'] . '`';
        $rujukKol = '`' . implode('`, `', $fk['rujuk_kolom']) . '`';
        // NO ACTION dan RESTRICT sinonim; tulis RESTRICT pada ALTER.
        $tulisUpdate = $tujuan === 'NO ACTION' ? 'RESTRICT' : $tujuan;
        $aturanDelete = strtoupper((string) $baris['aturan_delete']);
        $tulisDelete  = $aturanDelete === 'NO ACTION' ? 'RESTRICT' : $aturanDelete;

        // DROP dan ADD wajib dua ALTER terpisah: satu ALTER yang
        // membuang lalu membuat ulang constraint bernama sama
        // ditolak InnoDB/MariaDB dengan errno 121 "Duplicate key
        // on write or update" (terbukti di instalasi Wilda,
        // 13 Des 2026, pada spk.penyedia_id).
        $this->db->query("ALTER TABLE {$tabel} DROP FOREIGN KEY {$nama}");
        $this->db->query(
            "ALTER TABLE {$tabel} ADD CONSTRAINT {$nama} FOREIGN KEY ({$kolom}) "
            . "REFERENCES {$rujuk} ({$rujukKol}) "
            . "ON UPDATE {$tulisUpdate} ON DELETE {$tulisDelete}"
        );
    }
}
