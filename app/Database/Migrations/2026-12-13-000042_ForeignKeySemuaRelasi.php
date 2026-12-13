<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Foreign key untuk semua kolom relasi yang belum ber-FK
 * (permintaan Wilda 13 Des 2026): 54 FK baru dari daftar 57 kolom
 * relasi tanpa FK di docs/Daftar_Foreign_Key.md. Tiga kolom
 * sengaja TIDAK diberi FK karena bukan rujukan tabel:
 * upah_bayar.grup_id (pengikat grup transaksi),
 * audit_events.entitas_id dan tutup_buku_baris.ref_id
 * (polimorfik, jenisnya di kolom pendamping). Sesudah migrasi ini
 * aplikasi punya 75 FK pada 41 tabel, seluruhnya ON UPDATE
 * CASCADE.
 *
 * Kebijakan ON DELETE: kolom nullable yang berarti rujukan
 * opsional (20 FK) memakai SET NULL — baris anak bertahan tanpa
 * rujukan, sama seperti aplikasi melepas tautan itu (mis.
 * analisa_komponen.bahan_id/upah_id saat master dihapus,
 * kurva_rencana.gedung_id kosong = total sekolah,
 * ahsp_acuan.sekolah_id kosong = templat nasional,
 * audit_events.sekolah_id/user_id agar jejak audit tidak ikut
 * terhapus). Kolom NOT NULL kepemilikan/anak-induk dan
 * sekolah_id (34 FK) memakai CASCADE, selaras 21 FK lama yang
 * seluruhnya ON DELETE CASCADE. Tidak ada RESTRICT: aplikasi
 * memakai hapus lunak; jalur hard-delete yang ada (ImporJson
 * mengganti data sekolah, gabung duplikat bahan membuang baris
 * sampah, Pemeliharaan::sampahHapus mengosongkan sampah satu
 * tabel) semuanya tetap berjalan dengan CASCADE/SET NULL,
 * sedangkan RESTRICT akan menggagalkannya dengan galat FK.
 *
 * PEMBERSIHAN YATIM — PERHATIAN: menambah FK gagal bila ada
 * rujukan tak valid, jadi sebelum ADD CONSTRAINT migrasi ini
 * membersihkan baris yatim secara deterministik per kolom:
 * kolom nullable -> rujukan tak valid (termasuk nilai 0) diubah
 * menjadi NULL; kolom NOT NULL -> baris yatim DIHAPUS permanen
 * (anak tanpa induk). Ini mengubah/menghapus data yatim saat
 * migrate — cadangkan database sebelum menjalankan migrasi ini.
 * Aplikasi sendiri selalu menulis NULL (bukan 0) untuk rujukan
 * kosong, jadi yatim hanya mungkin berasal dari data lama/manual.
 *
 * Semua kolom anak dan id rujukannya bertipe INT UNSIGNED yang
 * identik (diperiksa dari migrasi 000001–000041), jadi tidak ada
 * MODIFY tipe. Nama constraint eksplisit {tabel}_{kolom}_fk.
 * Guard per FK: tabel+kolom anak dan tabel rujukan harus ada,
 * FK untuk kolom itu belum ada (idempoten). down() melepas
 * ke-54 FK ini (nama dicari lewat information_schema).
 */
class ForeignKeySemuaRelasi extends Migration
{
    /**
     * 54 kolom relasi yang diberi FK. nullable menentukan
     * pembersihan yatim (NULL-kan vs hapus baris) dan sejalan
     * dengan on_delete (nullable = SET NULL, NOT NULL = CASCADE).
     *
     * @var list<array{tabel: string, kolom: string, rujuk_tabel: string, nullable: bool, on_delete: string}>
     */
    private array $daftar = [
        ['tabel' => 'spk', 'kolom' => 'gedung_id', 'rujuk_tabel' => 'gedung', 'nullable' => true, 'on_delete' => 'SET NULL'],
        ['tabel' => 'spk_detail', 'kolom' => 'gedung_id', 'rujuk_tabel' => 'gedung', 'nullable' => true, 'on_delete' => 'SET NULL'],
        ['tabel' => 'spk_detail', 'kolom' => 'biaya_lain_id', 'rujuk_tabel' => 'biaya_lain', 'nullable' => true, 'on_delete' => 'SET NULL'],
        ['tabel' => 'bast', 'kolom' => 'bap_id', 'rujuk_tabel' => 'bap', 'nullable' => true, 'on_delete' => 'SET NULL'],
        ['tabel' => 'buku_material', 'kolom' => 'gedung_id', 'rujuk_tabel' => 'gedung', 'nullable' => true, 'on_delete' => 'SET NULL'],
        ['tabel' => 'gedung', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'pekerjaan', 'kolom' => 'gedung_id', 'rujuk_tabel' => 'gedung', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'pekerjaan', 'kolom' => 'analisa_id', 'rujuk_tabel' => 'analisa', 'nullable' => true, 'on_delete' => 'SET NULL'],
        ['tabel' => 'pekerjaan', 'kolom' => 'dari_revisi_id', 'rujuk_tabel' => 'revisi_pekerjaan', 'nullable' => true, 'on_delete' => 'SET NULL'],
        ['tabel' => 'analisa', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'analisa_komponen', 'kolom' => 'analisa_id', 'rujuk_tabel' => 'analisa', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'analisa_komponen', 'kolom' => 'bahan_id', 'rujuk_tabel' => 'bahan', 'nullable' => true, 'on_delete' => 'SET NULL'],
        ['tabel' => 'analisa_komponen', 'kolom' => 'upah_id', 'rujuk_tabel' => 'upah_master', 'nullable' => true, 'on_delete' => 'SET NULL'],
        ['tabel' => 'upah_master', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'realisasi', 'kolom' => 'pekerjaan_id', 'rujuk_tabel' => 'pekerjaan', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'upah_bayar', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'upah_bayar', 'kolom' => 'gedung_id', 'rujuk_tabel' => 'gedung', 'nullable' => true, 'on_delete' => 'SET NULL'],
        ['tabel' => 'upah_bayar', 'kolom' => 'pekerjaan_id', 'rujuk_tabel' => 'pekerjaan', 'nullable' => true, 'on_delete' => 'SET NULL'],
        ['tabel' => 'impor_log', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'biaya_lain', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'kas_transaksi', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'bukti_setor', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'foto_progres', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'foto_progres', 'kolom' => 'gedung_id', 'rujuk_tabel' => 'gedung', 'nullable' => true, 'on_delete' => 'SET NULL'],
        ['tabel' => 'dokumen_spk', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'dokumen_spk', 'kolom' => 'spk_id', 'rujuk_tabel' => 'spk', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'revisi_pekerjaan', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'revisi_pekerjaan', 'kolom' => 'gedung_id', 'rujuk_tabel' => 'gedung', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'revisi_pekerjaan', 'kolom' => 'pekerjaan_id', 'rujuk_tabel' => 'pekerjaan', 'nullable' => true, 'on_delete' => 'SET NULL'],
        ['tabel' => 'revisi_pekerjaan', 'kolom' => 'pekerjaan_baru_id', 'rujuk_tabel' => 'pekerjaan', 'nullable' => true, 'on_delete' => 'SET NULL'],
        ['tabel' => 'bahan_konversi', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'bahan_konversi', 'kolom' => 'bahan_id', 'rujuk_tabel' => 'bahan', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'audit_events', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => true, 'on_delete' => 'SET NULL'],
        ['tabel' => 'audit_events', 'kolom' => 'user_id', 'rujuk_tabel' => 'users', 'nullable' => true, 'on_delete' => 'SET NULL'],
        ['tabel' => 'rencana_mingguan', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'rencana_mingguan', 'kolom' => 'gedung_id', 'rujuk_tabel' => 'gedung', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'rencana_mingguan_detail', 'kolom' => 'rencana_id', 'rujuk_tabel' => 'rencana_mingguan', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'rencana_mingguan_detail', 'kolom' => 'pekerjaan_id', 'rujuk_tabel' => 'pekerjaan', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'kurva_minggu', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'kurva_rencana', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'kurva_rencana', 'kolom' => 'gedung_id', 'rujuk_tabel' => 'gedung', 'nullable' => true, 'on_delete' => 'SET NULL'],
        ['tabel' => 'ahsp_acuan', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => true, 'on_delete' => 'SET NULL'],
        ['tabel' => 'spk_tenaga', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'spk_tenaga', 'kolom' => 'spk_id', 'rujuk_tabel' => 'spk', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'simulasi_realisasi', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'simulasi_realisasi', 'kolom' => 'gedung_id', 'rujuk_tabel' => 'gedung', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'laporan_template', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'tutup_buku', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'tutup_buku_baris', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'tutup_buku_baris', 'kolom' => 'tutup_buku_id', 'rujuk_tabel' => 'tutup_buku', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'spk_detail_peruntukan', 'kolom' => 'sekolah_id', 'rujuk_tabel' => 'sekolah', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'spk_detail_peruntukan', 'kolom' => 'detail_id', 'rujuk_tabel' => 'spk_detail', 'nullable' => false, 'on_delete' => 'CASCADE'],
        ['tabel' => 'spk_detail_peruntukan', 'kolom' => 'gedung_id', 'rujuk_tabel' => 'gedung', 'nullable' => true, 'on_delete' => 'SET NULL'],
        ['tabel' => 'spk_detail_peruntukan', 'kolom' => 'pekerjaan_id', 'rujuk_tabel' => 'pekerjaan', 'nullable' => true, 'on_delete' => 'SET NULL'],
    ];

    public function up()
    {
        foreach ($this->daftar as $fk) {
            $this->tambahForeignKey($fk);
        }
    }

    public function down()
    {
        foreach ($this->daftar as $fk) {
            $this->lepasForeignKey($fk);
        }
    }

    /**
     * Tambah satu FK: bersihkan yatim, lalu ADD CONSTRAINT
     * ON UPDATE CASCADE. Dilewati bila platform bukan MySQLi,
     * tabel/kolom tidak ada, atau kolom itu sudah ber-FK.
     *
     * @param array{tabel: string, kolom: string, rujuk_tabel: string, nullable: bool, on_delete: string} $fk
     */
    private function tambahForeignKey(array $fk): void
    {
        if ($this->db->getPlatform() !== 'MySQLi') {
            return;
        }
        if (! $this->kolomAda($fk['tabel'], $fk['kolom'])
            || ! $this->kolomAda($fk['rujuk_tabel'], 'id')) {
            return;
        }
        if ($this->namaForeignKey($fk) !== null) {
            return; // sudah ber-FK (idempoten)
        }

        $tabel = '`' . $fk['tabel'] . '`';
        $kolom = '`' . $fk['kolom'] . '`';
        $rujuk = '`' . $fk['rujuk_tabel'] . '`';

        // Bersihkan yatim sebelum ADD CONSTRAINT (lihat komentar
        // kepala berkas): nullable di-NULL-kan, NOT NULL dihapus.
        if ($fk['nullable']) {
            $this->db->query(
                "UPDATE {$tabel} c LEFT JOIN {$rujuk} p ON p.`id` = c.{$kolom} "
                . "SET c.{$kolom} = NULL WHERE c.{$kolom} IS NOT NULL AND p.`id` IS NULL"
            );
        } else {
            $this->db->query(
                "DELETE c FROM {$tabel} c LEFT JOIN {$rujuk} p ON p.`id` = c.{$kolom} "
                . 'WHERE p.`id` IS NULL'
            );
        }

        $nama = $this->namaConstraintBebas($fk['tabel'] . '_' . $fk['kolom'] . '_fk', $fk['tabel']);
        $this->db->query(
            "ALTER TABLE {$tabel} ADD CONSTRAINT `{$nama}` FOREIGN KEY ({$kolom}) "
            . "REFERENCES {$rujuk} (`id`) ON UPDATE CASCADE ON DELETE {$fk['on_delete']}"
        );
    }

    /**
     * Lepas FK satu kolom (tujuan down()). Nama constraint dicari
     * lewat information_schema, jadi tetap ketemu walau namanya
     * bukan {tabel}_{kolom}_fk.
     *
     * @param array{tabel: string, kolom: string, rujuk_tabel: string, nullable: bool, on_delete: string} $fk
     */
    private function lepasForeignKey(array $fk): void
    {
        if ($this->db->getPlatform() !== 'MySQLi') {
            return;
        }
        $nama = $this->namaForeignKey($fk);
        if ($nama === null) {
            return;
        }
        $this->db->query(
            'ALTER TABLE `' . $fk['tabel'] . '` DROP FOREIGN KEY `'
            . str_replace('`', '``', $nama) . '`'
        );
    }

    private function kolomAda(string $tabel, string $kolom): bool
    {
        $baris = $this->db->query(
            'SELECT COUNT(*) AS c FROM information_schema.COLUMNS '
            . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$tabel, $kolom]
        )->getRowArray();

        return $baris !== null && (int) $baris['c'] > 0;
    }

    /**
     * Nama constraint FK yang sudah ada pada kolom ini (merujuk
     * tabel yang sama), atau null bila belum ber-FK.
     *
     * @param array{tabel: string, kolom: string, rujuk_tabel: string, nullable: bool, on_delete: string} $fk
     */
    private function namaForeignKey(array $fk): ?string
    {
        $baris = $this->db->query(
            'SELECT CONSTRAINT_NAME AS nama FROM information_schema.KEY_COLUMN_USAGE '
            . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? '
            . 'AND REFERENCED_TABLE_NAME = ? AND REFERENCED_COLUMN_NAME = ?',
            [$fk['tabel'], $fk['kolom'], $fk['rujuk_tabel'], 'id']
        )->getRowArray();

        return $baris === null ? null : (string) $baris['nama'];
    }

    /**
     * Nama constraint yang diinginkan, atau varian bersufiks bila
     * nama itu sudah dipakai indeks lain pada tabel yang sama
     * (ADD CONSTRAINT akan membuat indeks bernama sama) atau
     * constraint FK lain di skema yang sama (nama constraint FK
     * wajib unik se-skema di InnoDB; tabrakan = errno 121).
     */
    private function namaConstraintBebas(string $nama, string $tabel): string
    {
        $calon = $nama;
        for ($i = 2; $i <= 9; $i++) {
            $indeks = $this->db->query(
                'SELECT COUNT(*) AS c FROM information_schema.STATISTICS '
                . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?',
                [$tabel, $calon]
            )->getRowArray();
            $constraint = $this->db->query(
                'SELECT COUNT(*) AS c FROM information_schema.REFERENTIAL_CONSTRAINTS '
                . 'WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = ?',
                [$calon]
            )->getRowArray();
            if (($indeks === null || (int) $indeks['c'] === 0)
                && ($constraint === null || (int) $constraint['c'] === 0)) {
                return $calon;
            }
            $calon = $nama . '_' . $i;
        }

        return $calon;
    }
}
