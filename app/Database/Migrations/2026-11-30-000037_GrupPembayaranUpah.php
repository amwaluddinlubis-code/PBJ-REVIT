<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Pengelompokan pembayaran upah (keputusan Wilda 30 Nov 2026): satu
 * transaksi pembayaran upah (Pekerja + Tukang dari satu formulir)
 * tetap SATU baris di Buku Kas dan tabel Pembayaran Upah. Baris-baris
 * `upah_bayar` milik satu transaksi diikat kolom `grup_id` (= id
 * baris pertama transaksi itu); baris lama tanpa grup (NULL) adalah
 * transaksi tunggal. Jumlah per baris tidak berubah — pengelompokan
 * hanya soal tampilan dan CRUD per jenis, bukan struktur hitungan.
 *
 * Backfill: pasangan Pekerja+Tukang yang sudah terlanjur tersimpan
 * dua baris oleh formulir sederhana (migrasi tanpa kolom ini,
 * 30 Nov 2026) dikenali dari sidik jarinya — sekolah, tanggal,
 * keterangan, dan created_at (detik) yang sama, tanpa
 * gedung/pekerjaan/penerima, tepat satu Pekerja dan satu Tukang —
 * lalu diberi grup_id yang sama. Baris lain (termasuk catatan lama
 * bergedung/berpenerima) dibiarkan NULL = transaksi tunggal.
 */
class GrupPembayaranUpah extends Migration
{
    public function up()
    {
        if (! in_array('grup_id', $this->db->getFieldNames('upah_bayar'), true)) {
            $this->forge->addColumn('upah_bayar', [
                'grup_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'id'],
            ]);
            $this->db->query('ALTER TABLE upah_bayar ADD KEY idx_upahbayar_grup (grup_id)');
        }
        $this->gabungkanPasanganFormulirSederhana();
    }

    public function down()
    {
        if (in_array('grup_id', $this->db->getFieldNames('upah_bayar'), true)) {
            $this->forge->dropColumn('upah_bayar', 'grup_id');
        }
    }

    /** Pasangan Pekerja+Tukang satu formulir sederhana -> satu grup_id. */
    private function gabungkanPasanganFormulirSederhana(): void
    {
        $rows = $this->db->table('upah_bayar')
            ->select('id, sekolah_id, tanggal, jenis_tenaga, keterangan, created_at')
            ->where(['grup_id' => null, 'gedung_id' => null, 'pekerjaan_id' => null, 'penerima' => null, 'is_deleted' => 0])
            ->where('created_at IS NOT NULL')
            ->orderBy('id')
            ->get()->getResultArray();
        $ember = [];
        foreach ($rows as $r) {
            $kunci = $r['sekolah_id'] . '|' . $r['tanggal'] . '|' . $r['created_at'] . '|' . trim((string) ($r['keterangan'] ?? ''));
            $ember[$kunci][] = $r;
        }
        foreach ($ember as $isi) {
            if (count($isi) !== 2) {
                continue;
            }
            $jenis = array_map(static fn ($r) => self::kanon((string) $r['jenis_tenaga']), $isi);
            sort($jenis);
            if ($jenis !== ['Pekerja', 'Tukang']) {
                continue;
            }
            $grup = min(array_map(static fn ($r) => (int) $r['id'], $isi));
            $this->db->table('upah_bayar')
                ->whereIn('id', array_map(static fn ($r) => (int) $r['id'], $isi))
                ->update(['grup_id' => $grup]);
        }
    }

    /** Kanon jenis tenaga (sama seperti BaseController::upahKanon). */
    private static function kanon(string $nama): ?string
    {
        $n = strtolower(trim($nama));
        if ($n === '' || str_contains($n, 'mandor') || str_contains($n, 'kepala')) {
            return null;
        }
        if (str_contains($n, 'pekerja')) {
            return 'Pekerja';
        }
        if (str_contains($n, 'tukang')) {
            return 'Tukang';
        }
        return null;
    }
}
