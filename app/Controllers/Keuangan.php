<?php

namespace App\Controllers;

/**
 * Workspace Keuangan (Paket 3, 13 Des 2026): strip saldo bank/tunai/
 * total berlabel neto vs bruto + daftar Perlu Tindak Lanjut beraksi
 * langsung ke modul pemiliknya dengan data terwarisi (invoice belum
 * bayar -> Catat Bayar invoice terpilih di Jurnal, kewajiban pajak
 * -> modal Setor terisi jenis/masa/kekurangan, tahap dana kurang ->
 * modal Penerimaan terisi tahap, Bulan Terbuka yang sudah lewat
 * belum ditutup -> panel Tutup Buku). Halaman ini tidak mencatat
 * apa pun sendiri — satu fitur satu rumah tetap berlaku, tombol di
 * sini hanya pintu masuk terisi awal. Semua angka dari hitungan
 * yang sama dengan Buku Kas/modul pemiliknya (gabungBukuKas,
 * kewajibanPajak, penerimaanPerTahap), bukan query turunan baru.
 */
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
        // Invoice belum bayar tertua = yang ditawarkan Catat Bayar
        // langsung (bruto tagihan; neto ke penyedia sesudah pungut
        // PPN/PPh 22 dihitung modal Jurnal dari pajakPembelian).
        $invoiceBelumBayar = $db->query(
            "SELECT i.id, i.nomor_urut, i.tanggal, i.nilai, s.nomor AS spk_nomor, py.nama AS penyedia
             FROM invoice i JOIN spk s ON s.id = i.spk_id AND s.is_deleted = 0
             LEFT JOIN penyedia py ON py.id = s.penyedia_id
             WHERE s.sekolah_id = ? AND i.is_deleted = 0 AND i.status <> 'Sudah Bayar'
             ORDER BY i.tanggal, i.nomor_urut LIMIT 1",
            [$sid]
        )->getRowArray();
        $penerimaanRow = $db->table('kas_transaksi')->selectSum('jumlah')->where([
            'sekolah_id' => $sid, 'kategori' => 'penerimaan', 'jenis' => 'masuk', 'is_deleted' => 0,
        ])->get()->getRowArray();
        // Upah bruto vs bersih: bruto = total OH x tarif tercatat,
        // bersih = bruto - PPh 21 dipungut (yang keluar kas tunai).
        $upahBruto = 0.0;
        $upahPph21 = 0.0;
        foreach ($db->table('upah_bayar')->where(['sekolah_id' => $sid, 'is_deleted' => 0])->get()->getResultArray() as $u) {
            $upahBruto += (float) $u['jumlah'];
            $upahPph21 += $this->pph21UpahHarian((float) $u['tarif'], (float) $u['orang_hari']);
        }
        // Saldo kanal neto dari gabungan buku yang sama dengan Buku
        // Kas (baris pungut terpisah, jadi saldo = uang kas nyata).
        $saldoBank = 0.0;
        foreach ($this->gabungBukuKas('bank') as $e) {
            $saldoBank += (float) $e['masuk'] - (float) $e['keluar'];
        }
        $saldoTunai = 0.0;
        foreach ($this->gabungBukuKas('tunai') as $e) {
            $saldoTunai += (float) $e['masuk'] - (float) $e['keluar'];
        }
        // Kewajiban pajak berkekurangan per jenis+masa, masa tertua
        // dulu — tiap baris tindak lanjut mewarisi jenis/masa/kurang.
        $setor = [];
        foreach ($db->table('bukti_setor')->where(['sekolah_id' => $sid, 'is_deleted' => 0])->get()->getResultArray() as $row) {
            $kunci = (string) $row['jenis'] . '|' . (string) ($row['masa'] ?? '');
            $setor[$kunci] = ($setor[$kunci] ?? 0) + (float) $row['jumlah'];
        }
        $kewajibanKurang = [];
        $pajakBelumSetor = 0.0;
        foreach ($this->kewajibanPajak() as $kunci => $jumlah) {
            $kurang = (float) $jumlah - (float) ($setor[$kunci] ?? 0);
            if ($kurang > 0.005) {
                [$jenis, $masa] = explode('|', $kunci);
                $kewajibanKurang[] = [
                    'jenis' => $jenis, 'masa' => $masa,
                    'label' => $this->labelSetor($jenis), 'kurang' => $kurang,
                ];
                $pajakBelumSetor += $kurang;
            }
        }
        usort($kewajibanKurang, static fn ($a, $b) => [$a['masa'], $a['jenis']] <=> [$b['masa'], $b['jenis']]);
        // Tahap dana yang masih kurang (tahap tersisa pertama).
        $pagu = (float) ($this->sekolahAktif()['total_anggaran'] ?? 0);
        $per = $this->penerimaanPerTahap();
        $tahapKurang = null;
        if ($pagu > 0) {
            foreach ([1 => round($pagu * 0.7), 2 => round($pagu * 0.3)] as $tahap => $target) {
                if ($per[$tahap] < $target) {
                    $tahapKurang = [
                        'tahap' => $tahap, 'target' => $target,
                        'terima' => $per[$tahap], 'kurang' => $target - $per[$tahap],
                    ];
                    break;
                }
            }
        }
        $bt = $this->bulanTerbuka();
        // Bulan Terbuka jadi tindak lanjut hanya bila sudah lewat
        // bulan kalender berjalan (buku bulan lalu belum ditutup);
        // bulan berjalan yang masih terbuka bukan tunggakan, jadi
        // daftar bisa benar-benar kosong = semua beres.
        $tutupTerlambat = $bt !== null && $bt['ym'] < date('Y-m');
        return $this->tampil('keuangan/index', [
            'invoice' => [
                'jumlah' => (int) ($invoice['jumlah'] ?? 0),
                'belum' => (int) ($invoice['belum'] ?? 0),
                'total' => (float) ($invoice['total'] ?? 0),
                'terbayar' => (float) ($invoice['terbayar'] ?? 0),
                'sisa' => (float) ($invoice['sisa'] ?? 0),
            ],
            'invoice_terpilih' => (int) ($invoiceBelumBayar['id'] ?? 0),
            'invoice_belum' => $invoiceBelumBayar,
            'penerimaan' => (float) ($penerimaanRow['jumlah'] ?? 0),
            'pagu' => $pagu,
            'tahap_kurang' => $tahapKurang,
            'upah' => $upahBruto,
            'upah_pph21' => $upahPph21,
            'upah_bersih' => $upahBruto - $upahPph21,
            'saldo_bank' => $saldoBank,
            'saldo_tunai' => $saldoTunai,
            'saldo_total' => $saldoBank + $saldoTunai,
            'kewajiban_kurang' => $kewajibanKurang,
            'pajak_belum_setor' => $pajakBelumSetor,
            'bulan_terbuka' => $bt,
            'tutup_terlambat' => $tutupTerlambat,
        ], 'Workspace Keuangan — Aplikasi PBJ Sekolah');
    }
}
