<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Hapus konsep dua jenis SPK (koreksi Wilda 30 Nov 2026): jenis SPK
 * dinilai tidak penting dan hanya membuat ribet. Sebagai gantinya ada
 * dua jenis HALAMAN CETAK untuk SPK yang sama (Cetak untuk Penyedia
 * tanpa informasi pekerja/peruntukan, dan Cetak Pengingat internal
 * yang lengkap) — form SPK tetap satu. Kolom spk.jenis dari migrasi
 * 000035 dihapus; tabel spk_detail_peruntukan TETAP karena peruntukan
 * per pekerjaan/gedung masih dicatat untuk audit dan keluar-masuk
 * material.
 */
class HapusJenisSpk extends Migration
{
    public function up()
    {
        if (in_array('jenis', $this->db->getFieldNames('spk'), true)) {
            $this->forge->dropColumn('spk', 'jenis');
        }
    }

    public function down()
    {
        if (! in_array('jenis', $this->db->getFieldNames('spk'), true)) {
            $this->forge->addColumn('spk', [
                'jenis' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'penyedia', 'after' => 'status'],
            ]);
        }
    }
}
