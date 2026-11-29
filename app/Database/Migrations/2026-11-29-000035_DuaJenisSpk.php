<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Dua jenis SPK (keputusan Wilda 29 Nov 2026):
 * - spk.jenis: 'penyedia' (SPK untuk penyedia — bawaan, semua SPK lama)
 *   atau 'pengingat' (SPK internal lengkap dengan tenaga kerja dan
 *   peruntukan bahan; tidak masuk hitungan stok/pesanan/pencadangan
 *   dan tidak dapat dibuatkan BAP/BAST/invoice).
 * - spk_detail_peruntukan: rincian peruntukan satu baris bahan SPK
 *   Pengingat ke pekerjaan/gedung tujuan (qty per pekerjaan), agar
 *   bahan yang digabung dalam satu baris tetap dapat diaudit dan
 *   menjadi acuan keluar-masuk material per pekerjaan.
 */
class DuaJenisSpk extends Migration
{
    public function up()
    {
        $this->forge->addColumn('spk', [
            'jenis' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'penyedia', 'after' => 'status'],
        ]);

        if ($this->db->tableExists('spk_detail_peruntukan')) {
            return;
        }
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'sekolah_id'   => ['type' => 'INT', 'unsigned' => true],
            'detail_id'    => ['type' => 'INT', 'unsigned' => true],
            'pekerjaan_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'gedung_id'    => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'qty'          => ['type' => 'DECIMAL', 'constraint' => '14,3', 'default' => 0],
            'is_deleted'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'deleted_at'   => ['type' => 'DATETIME', 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['sekolah_id', 'detail_id']);
        $this->forge->addKey('pekerjaan_id');
        $this->forge->createTable('spk_detail_peruntukan');
    }

    public function down()
    {
        $this->forge->dropTable('spk_detail_peruntukan', true);
        $this->forge->dropColumn('spk', 'jenis');
    }
}
