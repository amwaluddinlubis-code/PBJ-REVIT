<?php

namespace App\Controllers;

/**
 * Penerimaan Dana Bantuan: pencairan Bantuan Pemerintah Program
 * Revitalisasi dilakukan bertahap — Tahap 1 sebesar 70% dan Tahap 2
 * sebesar 30% setelah kemajuan pekerjaan mencapai minimal 50%
 * (Juknis Revitalisasi SMP 2026). Penerimaan dicatat sebagai transaksi
 * kas masuk sehingga otomatis tampil di Buku Kas; setiap penerimaan
 * dapat dicetak kuitansinya mengikuti format dokumen Juknis.
 */
class Penerimaan extends BaseController
{
    /** Persen fisik tertimbang seluruh gedung (dasar syarat Tahap 2). */
    private function persenFisik(): float
    {
        $totalBoq = 0.0;
        $tertimbang = 0.0;
        foreach ($this->semuaGedung() as $g) {
            $totalBoq += (float) $g['nilai_boq'];
            $tertimbang += (float) $g['nilai_boq'] * (float) $g['persen_fisik'];
        }
        return $totalBoq > 0 ? $tertimbang / $totalBoq : 0.0;
    }

    public function index()
    {
        $idn = $this->sekolahAktif();
        $pagu = (float) ($idn['total_anggaran'] ?? 0);
        $per = $this->penerimaanPerTahap();
        $daftar = $this->db()->table('kas_transaksi')
            ->where(['sekolah_id' => $this->sid(), 'kategori' => 'penerimaan', 'jenis' => 'masuk', 'is_deleted' => 0])
            ->orderBy('tanggal')->orderBy('id')->get()->getResultArray();

        $fisik = $this->persenFisik();
        // Paket 1 Keuangan: satu aturan tanggal bawaan + label asal,
        // tahap tersisa pertama (bukan selalu Tahap 1), kanal penerimaan
        // terakhir, dan saldo kanal per tanggal untuk pratinjau modal.
        [$tglBawaan, $tglAsal] = $this->tanggalBawaanKeuangan();
        $target1 = round($pagu * 0.7);
        $target2 = round($pagu * 0.3);
        $tahapTersisa = $per[1] < $target1 ? 1 : 2;
        $kanalTerakhir = $daftar !== [] ? (string) (end($daftar)['kanal'] ?? 'bank') : 'bank';

        // Pintu masuk terwarisi Workspace Keuangan: ?tahap=1|2
        // membuka modal Catat Penerimaan tahap itu.
        $tahapBuka = (int) $this->request->getGet('tahap');
        return $this->tampil('penerimaan/index', [
            'tahap_buka' => in_array($tahapBuka, [1, 2], true) ? $tahapBuka : 0,
            'pagu' => $pagu,
            'target1' => $target1, 'target2' => $target2,
            'terima1' => $per[1], 'terima2' => $per[2], 'terimaLain' => $per['lain'],
            'daftar' => $daftar, 'fisik' => $fisik,
            'tgl_bayar_default' => $tglBawaan, 'tgl_bayar_asal' => $tglAsal,
            'tahap_tersisa' => $tahapTersisa, 'kanal_terakhir' => $kanalTerakhir,
            'saldo_bank_per_tanggal' => $this->saldoPerTanggal('bank'),
            'saldo_tunai_per_tanggal' => $this->saldoPerTanggal('tunai'),
        ] + $this->batasBuku(), 'Penerimaan Dana Bantuan — Aplikasi PBJ Sekolah');
    }

    /** Balasan form modal (pola Bahan::balasForm): AJAX -> JSON {ok, pesan}; biasa -> redirect flash. */
    private function balasForm(bool $ok, string $pesan)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['ok' => $ok, 'pesan' => $pesan]);
        }
        return redirect()->to('/penerimaan-dana')->with($ok ? 'sukses' : 'galat', $pesan);
    }

    public function simpan()
    {
        if ($d = $this->penjagaPeran(['bendahara'])) {
            return $d;
        }
        $r = $this->request;
        $jumlah = uangIndo($r->getPost('jumlah'));
        $tahap = (int) $r->getPost('tahap');
        if ($jumlah <= 0 || ! $r->getPost('tanggal') || ! in_array($tahap, [1, 2], true)) {
            return $this->balasForm(false, 'Tanggal, tahap (1/2), dan jumlah penerimaan wajib diisi.');
        }
        if ($g = $this->galatBulanTertutup((string) $r->getPost('tanggal'))) {
            return $this->balasForm(false, $g);
        }
        // Peringatan syarat Juknis (bukan blokir — data fisik bisa belum
        // diperbarui): Tahap 2 mensyaratkan fisik >= 50%, dan total per
        // tahap tidak melebihi target tahapnya (70%/30% pagu).
        $peringatan = '';
        if ($tahap === 2) {
            $fisik = $this->persenFisik();
            if ($fisik < 50) {
                $peringatan .= ' Perhatian: kemajuan fisik tercatat ' . persen($fisik) . '% — Juknis mensyaratkan minimal 50% untuk pencairan Tahap 2.';
            }
            // SPJ bulan tertutup sebelumnya belum lengkap: peringatan saja.
            $spjBelum = $this->bulanTanpaSnapshot();
            if ($spjBelum !== []) {
                $peringatan .= ' Perhatian: SPJ bulan ' . implode(', ', $spjBelum) . ' belum lengkap (belum ada snapshot bukti) — lengkapi lewat menu SPJ Bulanan.';
            }
        }
        $pagu = (float) ($this->sekolahAktif()['total_anggaran'] ?? 0);
        if ($pagu > 0) {
            $target = round($pagu * ($tahap === 1 ? 0.7 : 0.3));
            $sudah = (float) ($this->penerimaanPerTahap()[$tahap] ?? 0);
            if ($sudah + $jumlah > $target) {
                $peringatan .= ' Perhatian: total penerimaan Tahap ' . $tahap . ' menjadi ' . $this->rp($sudah + $jumlah) . ', melebihi target tahap (' . $this->rp($target) . ').';
            }
        }
        $kanal = (string) $r->getPost('kanal') === 'tunai' ? 'tunai' : 'bank';
        $this->db()->table('kas_transaksi')->insert([
            'sekolah_id' => $this->sid(),
            'tanggal' => (string) $r->getPost('tanggal'),
            'uraian' => 'Penerimaan dana bantuan Revitalisasi tahap ' . $tahap . ($tahap === 1 ? ' (70%)' : ' (30%)'),
            'kategori' => 'penerimaan',
            'tahap' => $tahap,
            'kanal' => $kanal,
            'jenis' => 'masuk',
            'jumlah' => $jumlah,
            'keterangan' => trim((string) $r->getPost('keterangan')) ?: null,
            'created_at' => waktuDb(), 'updated_at' => waktuDb(),
        ]);
        $this->catatAudit('penerimaan', (int) $this->db()->insertID(), 'buat', 'Penerimaan tahap ' . $tahap . ' sebesar ' . $this->rp($jumlah));
        return $this->balasForm(true, 'Penerimaan tahap ' . $tahap . ' dicatat dan masuk Buku Kas.' . $peringatan);
    }

    /** Syarat baris penerimaan pada tabel kas bersama. */
    private function syaratPenerimaan(): array
    {
        return ['sekolah_id' => $this->sid(), 'kategori' => 'penerimaan', 'jenis' => 'masuk', 'is_deleted' => 0];
    }

    public function hapusMassal()
    {
        if ($d = $this->penjagaPeran(['bendahara'])) {
            return $d;
        }
        $n = 0;
        $terkunci = 0;
        foreach ($this->idsTerpilih() as $id) {
            $row = $this->db()->table('kas_transaksi')->where(['id' => $id] + $this->syaratPenerimaan())->get()->getRowArray();
            if ($row) {
                if ($this->galatBulanTertutup($row['tanggal'])) {
                    $terkunci++;
                    continue;
                }
                $this->hapusLunak('kas_transaksi', ['id' => $id, 'sekolah_id' => $this->sid()]);
                $n++;
            }
        }
        if ($n > 0) {
            $this->catatAudit('penerimaan', null, 'hapus-massal', $n . ' catatan penerimaan dihapus.');
        }
        $pesan = $n > 0 ? $n . ' catatan penerimaan terpilih dihapus (ikut hilang dari Buku Kas).' : 'Tidak ada catatan yang diproses.';
        if ($terkunci > 0) {
            $pesan .= ' ' . $terkunci . ' catatan dilewati karena bukunya sudah ditutup.';
        }
        return redirect()->to('/penerimaan-dana')->with($n > 0 ? 'sukses' : 'galat', $pesan);
    }

    public function kosongkan()
    {
        if ($d = $this->penjagaPeran([])) {
            return $d;
        }
        $this->catatAudit('penerimaan', null, 'kosongkan', 'Modul dikosongkan oleh admin.');
        $rows = $this->db()->table('kas_transaksi')->select('id, tanggal')
            ->where($this->syaratPenerimaan())->get()->getResultArray();
        $n = 0;
        $terkunci = 0;
        foreach ($rows as $row) {
            if ($this->galatBulanTertutup($row['tanggal'])) {
                $terkunci++;
                continue;
            }
            $this->hapusLunak('kas_transaksi', ['id' => (int) $row['id'], 'sekolah_id' => $this->sid()]);
            $n++;
        }
        $pesan = 'Catatan penerimaan dikosongkan: ' . $n . ' catatan dihapus (ikut hilang dari Buku Kas).';
        if ($terkunci > 0) {
            $pesan .= ' ' . $terkunci . ' catatan bulan tertutup tidak ikut terhapus.';
        }
        return redirect()->to('/penerimaan-dana')->with('sukses', $pesan);
    }

    /** Cetak kuitansi bukti penerimaan uang (format dokumen Juknis). */
    public function cetakKuitansi($id)
    {
        $k = $this->db()->table('kas_transaksi')
            ->where(['id' => (int) $id, 'sekolah_id' => $this->sid(), 'kategori' => 'penerimaan', 'is_deleted' => 0])
            ->get()->getRowArray();
        if (! $k) {
            return redirect()->to('/penerimaan-dana')->with('galat', 'Catatan penerimaan tidak ditemukan.');
        }
        return view('cetak/kuitansi_penerimaan', [
            'idn' => $this->sekolahAktif(), 'k' => $k,
            'terbilang' => $this->terbilang($k['jumlah']),
        ]);
    }
}
