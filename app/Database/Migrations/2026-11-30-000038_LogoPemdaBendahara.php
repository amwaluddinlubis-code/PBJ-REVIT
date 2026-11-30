<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Logo pemda pada kop surat + peran Bendahara panitia (keputusan
 * Wilda 30 Nov 2026):
 *
 * - `sekolah.logo_pemda`: path relatif berkas logo pemerintah daerah
 *   yang diunggah dari Pengaturan (panel Kop Surat), disimpan di
 *   `public/uploads/logo-pemda/` mengikuti pola unggah Foto Progres.
 *   NULL = belum diunggah, kop tampil seperti sebelumnya.
 * - `sekolah.bendahara_nama`: nama Bendahara panitia P2SP, mengikuti
 *   pola ketua/sekretaris/pelaksana (nama saja, VARCHAR 100). Blok
 *   tanda tangan "Bendahara" yang sudah ada di cetakan Daftar Upah
 *   dan Buku Kas sebelumnya meminjam `sekretaris_nama`; kini membaca
 *   kolom ini dengan fallback ke sekretaris agar data lama tetap
 *   tampil.
 */
class LogoPemdaBendahara extends Migration
{
    public function up()
    {
        $kolom = $this->db->getFieldNames('sekolah');
        if (! in_array('logo_pemda', $kolom, true)) {
            $this->forge->addColumn('sekolah', [
                'logo_pemda' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'alamat_kop'],
            ]);
        }
        if (! in_array('bendahara_nama', $kolom, true)) {
            $this->forge->addColumn('sekolah', [
                'bendahara_nama' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'sekretaris_nama'],
            ]);
        }
    }

    public function down()
    {
        $kolom = $this->db->getFieldNames('sekolah');
        if (in_array('logo_pemda', $kolom, true)) {
            $this->forge->dropColumn('sekolah', 'logo_pemda');
        }
        if (in_array('bendahara_nama', $kolom, true)) {
            $this->forge->dropColumn('sekolah', 'bendahara_nama');
        }
    }
}
