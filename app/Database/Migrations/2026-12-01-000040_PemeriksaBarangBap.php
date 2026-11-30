<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Pemeriksa Barang per BAP (keputusan Wilda 1 Des 2026): pemeriksa
 * barang cukup SATU orang dan bisa DIPILIH per BAP dari daftar
 * pemeriksa panitia di Pengaturan (sekolah.pemeriksa1/2/3).
 *
 * - `bap.pemeriksa_barang`: nama pemeriksa terpilih untuk BAP ini.
 *   Kosong (NULL) = belum dipilih — cetakan memakai pemeriksa
 *   pertama dari Pengaturan seperti sebelumnya. Cetakan BAST
 *   mengikuti pilihan pada BAP tertautnya.
 * - Kolom ini murni identitas penandatangan dokumen; nilai
 *   BAP/BAST/invoice dan rantai SPK ≤ BAP ≤ BAST tidak berubah.
 * - Aplikasi aman sebelum migrasi ini dijalankan: kolom dibaca/
 *   ditulis dengan penjaga `adaPemeriksaBap()` di BaseController
 *   (pilihan di formulir tidak tersimpan sampai kolom ada, cetakan
 *   memakai pemeriksa pertama).
 */
class PemeriksaBarangBap extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('pemeriksa_barang', 'bap')) {
            $this->forge->addColumn('bap', [
                'pemeriksa_barang' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'tanggal'],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('pemeriksa_barang', 'bap')) {
            $this->forge->dropColumn('bap', 'pemeriksa_barang');
        }
    }
}
