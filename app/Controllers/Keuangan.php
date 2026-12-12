<?php

namespace App\Controllers;

class Keuangan extends BaseController
{
    public function index()
    {
        $db = $this->db();
        $sid = $this->sid();
        $invoice = $db->query(
            "SELECT COUNT(*) AS jumlah,
                    COALESCE(SUM(CASE WHEN i.status <> 'Sudah Bayar' THEN 1 ELSE 0 END), 0) AS belum,
                    COALESCE(SUM(i.nilai), 0) AS total,
                    COALESCE(SUM(CASE WHEN i.status <> 'Sudah Bayar' THEN i.nilai ELSE 0 END), 0) AS sisa,
                    COALESCE(SUM(CASE WHEN i.status = 'Sudah Bayar' THEN i.nilai ELSE 0 END), 0) AS terbayar
             FROM invoice i JOIN spk s ON s.id = i.spk_id AND s.is_deleted = 0
             WHERE s.sekolah_id = ? AND i.is_deleted = 0",
            [$sid]
        )->getRowArray();
        $invoiceBelumBayar = $db->query(
            "SELECT i.id FROM invoice i JOIN spk s ON s.id = i.spk_id AND s.is_deleted = 0
             WHERE s.sekolah_id = ? AND i.is_deleted = 0 AND i.status <> 'Sudah Bayar'
             ORDER BY i.tanggal, i.nomor_urut LIMIT 1",
            [$sid]
        )->getRowArray();
        $penerimaanRow = $db->table('kas_transaksi')->selectSum('jumlah')->where([
            'sekolah_id' => $sid, 'kategori' => 'penerimaan', 'jenis' => 'masuk', 'is_deleted' => 0,
        ])->get()->getRowArray();
        $upahRow = $db->table('upah_bayar')->selectSum('jumlah')->where([
            'sekolah_id' => $sid, 'is_deleted' => 0,
        ])->get()->getRowArray();
        $pajakBelumSetor = 0.0;
        $setor = [];
        foreach ($db->table('bukti_setor')->where(['sekolah_id' => $sid, 'is_deleted' => 0])->get()->getResultArray() as $row) {
            $kunci = (string) $row['jenis'] . '|' . (string) ($row['masa'] ?? '');
            $setor[$kunci] = ($setor[$kunci] ?? 0) + (float) $row['jumlah'];
        }
        foreach ($this->kewajibanPajak() as $kunci => $jumlah) {
            $pajakBelumSetor += max(0.0, (float) $jumlah - (float) ($setor[$kunci] ?? 0));
        }
        return $this->tampil('keuangan/index', [
            'invoice' => [
                'jumlah' => (int) ($invoice['jumlah'] ?? 0),
                'belum' => (int) ($invoice['belum'] ?? 0),
                'total' => (float) ($invoice['total'] ?? 0),
                'terbayar' => (float) ($invoice['terbayar'] ?? 0),
                'sisa' => (float) ($invoice['sisa'] ?? 0),
            ],
            'invoice_terpilih' => (int) ($invoiceBelumBayar['id'] ?? 0),
            'penerimaan' => (float) ($penerimaanRow['jumlah'] ?? 0),
            'upah' => (float) ($upahRow['jumlah'] ?? 0),
            'pajak_belum_setor' => $pajakBelumSetor,
            'bulan_terbuka' => $this->bulanTerbuka(),
        ], 'Workspace Keuangan — Aplikasi PBJ Sekolah');
    }
}
