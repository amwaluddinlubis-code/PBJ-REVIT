<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Penyelarasan BAP & BAST ke format resmi Program Revitalisasi SMP 2026
 * (keputusan Wilda 1 Des 2026, dari laporan perbandingan format resmi):
 *
 * - `bap_detail.spesifikasi`: kolom Spesifikasi (Sesuai/Belum Sesuai)
 *   per item pemeriksaan pada format 2.6 "Surat Pemeriksaan" — inti
 *   pemeriksaan resmi yang sebelumnya tidak ada di aplikasi. Bawaan
 *   'Sesuai'. Kolom ini murni catatan pemeriksaan; nilai BAP/BAST dan
 *   stok masuk BAST tetap disaring dari `kondisi` seperti sebelumnya.
 * - `bast_detail`: rincian per item BAST untuk format 2.7 — BAST
 *   sebelumnya tidak punya tabel rincian sendiri (itemnya diturunkan
 *   dari rincian SPK), sehingga Jumlah diterima dan Kondisi serah
 *   terima belum bisa dicatat. Baris dibuat saat BAST disimpan;
 *   tanpa baris, cetakan memakai bawaan: diterima = diserahkan
 *   (qty rincian SPK), kondisi mengikuti BAP tertaut atau 'Baik'.
 *   Nilai BAST (dasar sisa invoice) TIDAK berubah: tetap dihitung
 *   dari bap_detail seperti sekarang.
 */
class SpesifikasiBapBastDetail extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('spesifikasi', 'bap_detail')) {
            $this->forge->addColumn('bap_detail', [
                'spesifikasi' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'Sesuai', 'after' => 'kondisi'],
            ]);
        }
        if ($this->db->tableExists('bast_detail')) {
            return;
        }
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'bast_id'      => ['type' => 'INT', 'unsigned' => true],
            'detail_id'    => ['type' => 'INT', 'unsigned' => true],
            'qty_diterima' => ['type' => 'DECIMAL', 'constraint' => '14,3', 'null' => true],
            'kondisi'      => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'Baik'],
            'is_deleted'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'deleted_at'   => ['type' => 'DATETIME', 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['bast_id', 'detail_id']);
        $this->forge->addForeignKey('bast_id', 'bast', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('detail_id', 'spk_detail', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('bast_detail');
    }

    public function down()
    {
        if ($this->db->tableExists('bast_detail')) {
            $this->forge->dropTable('bast_detail', true);
        }
        if ($this->db->fieldExists('spesifikasi', 'bap_detail')) {
            $this->forge->dropColumn('bap_detail', 'spesifikasi');
        }
    }
}
