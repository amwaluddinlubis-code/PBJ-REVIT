<?php

namespace App\Controllers;

/**
 * Pembayaran Upah: pencatatan bayar tenaga kerja per gedung/pekerjaan,
 * tarif master upah, dan penegakan kontrol pagu untuk belanja upah.
 */
class Upah extends BaseController
{
    public function index()
    {
        $db = $this->db();
        $daftar = $db->query(
            'SELECT u.*, g.nama AS nama_gedung, p.nama AS nama_pekerjaan
             FROM upah_bayar u
             LEFT JOIN gedung g ON g.id = u.gedung_id
             LEFT JOIN pekerjaan p ON p.id = u.pekerjaan_id
             WHERE u.sekolah_id = ? AND u.is_deleted = 0 ORDER BY u.tanggal DESC, u.id DESC',
            [$this->sid()]
        )->getResultArray();
        $total = array_sum(array_map(static fn ($r) => (float) $r['jumlah'], $daftar));
        $totalPph21 = 0.0;
        foreach ($daftar as &$u) {
            $u['pph21'] = $this->pph21UpahHarian((float) $u['tarif'], (float) $u['orang_hari']);
            $u['bersih'] = (float) $u['jumlah'] - $u['pph21'];
            $totalPph21 += $u['pph21'];
        }
        unset($u);
        return $this->tampil('upah/index', [
            'daftar' => $daftar, 'total' => $total, 'total_pph21' => $totalPph21,
            'master' => $db->table('upah_master')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->orderBy('jenis')->get()->getResultArray(),
            'pekerjaan_per_gedung' => $this->pekerjaanPerGedung(),
            'penerima_saran' => array_column($db->query(
                "SELECT DISTINCT penerima FROM upah_bayar WHERE sekolah_id = ? AND is_deleted = 0 AND penerima IS NOT NULL AND TRIM(penerima) <> '' ORDER BY penerima",
                [$this->sid()]
            )->getResultArray(), 'penerima'),
            'tgl_bayar_default' => $this->tanggalBayarRekomendasi(),
            'tgl_lantai_bayar' => $this->lantaiTanggalBayar(),
        ] + $this->batasBuku(), 'Pembayaran Upah');
    }

    private function pekerjaanPerGedung(): array
    {
        $hasil = [];
        foreach ($this->db()->query(
            'SELECT p.id, p.nama, p.gedung_id FROM pekerjaan p JOIN gedung g ON g.id = p.gedung_id AND g.is_deleted = 0 WHERE g.sekolah_id = ? AND p.is_deleted = 0 ORDER BY p.gedung_id, p.urutan, p.id',
            [$this->sid()]
        )->getResultArray() as $p) {
            $hasil[(int) $p['gedung_id']][] = $p;
        }
        return $hasil;
    }

    /** Balasan form modal (pola Bahan::balasForm): AJAX -> JSON {ok, pesan}; biasa -> redirect flash. */
    private function balasForm(bool $ok, string $pesan)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['ok' => $ok, 'pesan' => $pesan]);
        }
        return redirect()->to('/upah')->with($ok ? 'sukses' : 'galat', $pesan);
    }

    /**
     * Baris upah dari isian formulir sederhana (keputusan Wilda
     * 30 Nov 2026): satu baris per jenis tenaga (Pekerja, Tukang)
     * yang orang-harinya terisi — Total per baris = OH x Tarif,
     * tarif kosong memakai tarif master jenis itu. Baris dengan OH
     * nol/kosong dilewati. Murni atas isian + peta tarif master agar
     * dapat diuji tanpa database.
     */
    protected function barisUpahDariPost(array $post, array $tarifMaster): array
    {
        $baris = [];
        foreach (['Pekerja' => 'pekerja', 'Tukang' => 'tukang'] as $jenis => $kunci) {
            $oh = (float) str_replace(',', '.', (string) ($post['oh_' . $kunci] ?? ''));
            if ($oh <= 0) {
                continue;
            }
            $tarif = (float) str_replace(['.', ','], ['', '.'], (string) ($post['tarif_' . $kunci] ?? ''));
            if ($tarif <= 0) {
                $tarif = (float) ($tarifMaster[$jenis] ?? 0);
            }
            $jumlah = $oh * $tarif;
            if ($jumlah <= 0) {
                continue;
            }
            $baris[] = ['jenis' => $jenis, 'oh' => $oh, 'tarif' => $tarif, 'jumlah' => $jumlah];
        }
        return $baris;
    }

    /** Peta tarif master upah sekolah aktif per jenis kanonik. */
    private function tarifMasterUpah(): array
    {
        $peta = [];
        foreach ($this->db()->table('upah_master')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getResultArray() as $m) {
            $peta[(string) $m['jenis']] = (float) $m['tarif'];
        }
        return $peta;
    }

    /**
     * Catat pembayaran upah dari formulir sederhana (keputusan Wilda
     * 30 Nov 2026): isian hanya tanggal bayar, keterangan, dan dua
     * baris jenis tenaga (Pekerja & Tukang: OH, Tarif, Total) dengan
     * total keseluruhan terhitung otomatis. Tersimpan sebagai baris
     * upah_bayar per jenis yang terisi (tanggal + keterangan sama;
     * gedung/pekerjaan/penerima dikosongkan) dalam satu transaksi.
     * Penjaga sama seperti sebelumnya: bendahara, Bulan Terbuka,
     * lantai tanggal pencatatan terakhir, kontrol pagu atas total,
     * dan saldo kas tunai tidak minus (sebelum + verifikasi akhir
     * di dalam transaksi).
     */
    public function simpan()
    {
        if ($d = $this->penjagaPeran(['bendahara'])) {
            return $d;
        }
        $r = $this->request;
        $baris = $this->barisUpahDariPost($r->getPost() ?? [], $this->tarifMasterUpah());
        if ($baris === []) {
            return $this->balasForm(false, 'Isi orang-hari Pekerja dan/atau Tukang (dengan tarifnya) terlebih dahulu.');
        }
        $jumlahTotal = array_sum(array_column($baris, 'jumlah'));
        $tanggalUpah = (string) ($r->getPost('tanggal') ?: date('Y-m-d'));
        if ($g = $this->galatBulanTertutup($tanggalUpah)) {
            return $this->balasForm(false, $g);
        }
        // Lantai tanggal (keputusan Wilda 30 Nov 2026): pembayaran
        // tidak boleh sebelum pencatatan terakhir di pembukuan.
        if ($g = $this->galatTanggalSebelumPencatatanTerakhir($tanggalUpah)) {
            return $this->balasForm(false, $g);
        }
        [$boleh, $sisaPagu, $anggaran] = $this->cekPagu($jumlahTotal);
        if (! $boleh) {
            return $this->balasForm(false, sprintf(
                'Pembayaran upah ditahan: jumlah %s melewati sisa pagu anggaran %s dari total anggaran %s.',
                $this->rp($jumlahTotal),
                $this->rp(max(0, $sisaPagu)),
                $this->rp($anggaran)
            ));
        }
        // Saldo kas tunai tidak boleh minus (upah dibayar tunai,
        // bersih PPh 21 per baris jenis).
        $bersihTotal = 0.0;
        foreach ($baris as $b) {
            $bersihTotal += $b['jumlah'] - $this->pph21UpahHarian($b['tarif'], $b['oh']);
        }
        if ($g = $this->galatSaldoMinus('tunai', $tanggalUpah, $bersihTotal)) {
            return $this->balasForm(false, $g);
        }
        $keterangan = trim((string) $r->getPost('keterangan')) ?: null;
        $db = $this->db();
        $db->transBegin();
        $rincian = [];
        foreach ($baris as $b) {
            $db->table('upah_bayar')->insert([
                'sekolah_id' => $this->sid(), 'gedung_id' => null,
                'pekerjaan_id' => null,
                'tanggal' => $tanggalUpah,
                'jenis_tenaga' => $b['jenis'],
                'penerima' => null,
                'orang_hari' => $b['oh'], 'tarif' => $b['tarif'], 'jumlah' => $b['jumlah'],
                'keterangan' => $keterangan,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $this->catatAudit('upah_bayar', (int) $db->insertID(), 'buat', 'Pembayaran upah ' . $b['jenis'] . ' sebesar ' . $this->rp($b['jumlah']));
            $rincian[] = $b['jenis'] . ' ' . $this->rp($b['jumlah']);
        }
        // Verifikasi akhir di dalam transaksi (selaras Jurnal
        // Pembayaran): saldo akhir hari kas tunai tidak minus sesudah
        // pembayaran ini tercatat (pungut PPh 21 hari yang sama ikut).
        if ($g = $this->galatSaldoKanalSesudahUbah('tunai', $tanggalUpah)) {
            $db->transRollback();
            return $this->balasForm(false, $g);
        }
        $db->transCommit();
        return $this->balasForm(true, 'Pembayaran upah dicatat: ' . implode(', ', $rincian) . ' — total ' . $this->rp($jumlahTotal) . '.');
    }

    /**
     * Ubah pembayaran upah (form Ubah per baris di Buku Kas, tampilan
     * sama dengan formulir pencatatan sederhana): jenis tenaga tetap
     * jenis baris ini (baris jenis lain pada formulir nonaktif dan
     * diabaikan), yang diubah hanya tanggal, keterangan, OH, dan
     * tarif baris ini (jumlah = OH x tarif). Gedung/pekerjaan/
     * penerima lama TIDAK disentuh — formulir baru tidak lagi
     * mengisinya, tetapi data lama tidak dihapus. Kontrol pagu atas
     * selisih kenaikan jumlah, tanggal lama dan baru wajib di Bulan
     * Terbuka, lantai tanggal edit berlaku, dan saldo kas tunai
     * tidak minus sesudah perubahan (dalam transaksi). Baris pungut
     * PPh 21 adalah turunan hitungan, jadi mengikuti nilai baru
     * secara otomatis.
     */
    public function perbarui()
    {
        if ($d = $this->penjagaPeran(['bendahara'])) {
            return $d;
        }
        $r = $this->request;
        $id = (int) $r->getPost('id');
        $lama = $this->db()->table('upah_bayar')
            ->where(['id' => $id, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])
            ->get()->getRowArray();
        if ($lama === null) {
            return $this->balasForm(false, 'Pembayaran upah tidak ditemukan.');
        }
        if ($g = $this->galatBulanTertutup((string) $lama['tanggal'])) {
            return $this->balasForm(false, $g);
        }
        // Jenis tenaga tetap jenis baris ini (formulir sederhana tidak
        // mengganti jenis; baris jenis lain nonaktif). OH/tarif dibaca
        // dari baris jenis itu (nama field lama diterima sebagai
        // cadangan); tarif kosong memakai tarif master.
        $jenis = $this->upahKanon((string) $lama['jenis_tenaga']) ?? (string) $lama['jenis_tenaga'];
        $kunci = $jenis === 'Tukang' ? 'tukang' : 'pekerja';
        $ohMentah = $r->getPost('oh_' . $kunci);
        $oh = (float) str_replace(',', '.', (string) ($ohMentah ?? $r->getPost('orang_hari') ?? ''));
        $tarifMentah = $r->getPost('tarif_' . $kunci);
        $tarif = (float) str_replace(['.', ','], ['', '.'], (string) ($tarifMentah ?? $r->getPost('tarif') ?? ''));
        if ($tarif <= 0) {
            $tarif = $this->tarifMasterUpah()[$jenis] ?? 0.0;
        }
        $jumlah = $oh * $tarif;
        if ($oh <= 0 || $jumlah <= 0) {
            return $this->balasForm(false, 'Orang-hari dan tarif ' . $jenis . ' wajib terisi benar (baris tidak bisa dikosongkan lewat Ubah — gunakan Hapus).');
        }
        $tanggalUpah = (string) ($r->getPost('tanggal') ?: date('Y-m-d'));
        if ($g = $this->galatBulanTertutup($tanggalUpah)) {
            return $this->balasForm(false, $g);
        }
        // Lantai tanggal edit (keputusan Wilda 30 Nov 2026): tanggal
        // yang diubah tidak boleh mendahului pencatatan terakhir selain
        // baris ini sendiri; tanggal yang tidak diubah tetap lolos.
        if ($g = $this->galatTanggalSebelumPencatatanTerakhir($tanggalUpah, 'upah_bayar', $id, (string) $lama['tanggal'])) {
            return $this->balasForm(false, $g);
        }
        // Kontrol pagu atas kenaikan jumlah saja (jumlah lama sudah
        // terhitung di total belanja).
        $delta = $jumlah - (float) $lama['jumlah'];
        if ($delta > 0) {
            [$boleh, $sisaPagu, $anggaran] = $this->cekPagu($delta);
            if (! $boleh) {
                return $this->balasForm(false, sprintf(
                    'Perubahan upah ditahan: jumlah baru %s melewati sisa pagu anggaran %s dari total anggaran %s.',
                    $this->rp($jumlah),
                    $this->rp(max(0, $sisaPagu)),
                    $this->rp($anggaran)
                ));
            }
        }
        $db = $this->db();
        $db->transBegin();
        // Gedung/pekerjaan/penerima lama dipertahankan (tidak disentuh):
        // formulir sederhana tidak lagi mengisinya.
        $db->table('upah_bayar')->where(['id' => $id, 'sekolah_id' => $this->sid()])->update([
            'tanggal' => $tanggalUpah,
            'jenis_tenaga' => $jenis,
            'orang_hari' => $oh, 'tarif' => $tarif, 'jumlah' => $jumlah,
            'keterangan' => trim((string) $r->getPost('keterangan')) ?: null,
        ]);
        // Saldo kas tunai tidak boleh minus sesudah perubahan.
        if ($g = $this->galatSaldoKanalSesudahUbah('tunai', min((string) $lama['tanggal'], $tanggalUpah))) {
            $db->transRollback();
            return $this->balasForm(false, $g);
        }
        $db->transCommit();
        $this->catatAudit('upah_bayar', $id, 'ubah', 'Pembayaran upah ' . $jenis . ' diubah menjadi ' . $this->rp($jumlah));
        return $this->balasForm(true, 'Pembayaran upah ' . $jenis . ' diubah menjadi ' . $this->rp($jumlah) . '.');
    }

    public function hapus($id)
    {
        $row = $this->db()->table('upah_bayar')->where(['id' => (int) $id, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
        if ($row && ($g = $this->galatBulanTertutup($row['tanggal']))) {
            return redirect()->to('/upah')->with('galat', $g);
        }
        $this->hapusLunak('upah_bayar', ['id' => (int) $id, 'sekolah_id' => $this->sid()]);
        $this->catatAudit('upah_bayar', (int) $id, 'hapus', 'Catatan pembayaran upah dihapus.');
        return redirect()->to('/upah')->with('sukses', 'Catatan pembayaran upah dihapus.');
    }

    public function hapusMassal()
    {
        $n = 0;
        $terkunci = 0;
        foreach ($this->idsTerpilih() as $id) {
            $row = $this->db()->table('upah_bayar')->where(['id' => $id, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
            if ($row) {
                if ($this->galatBulanTertutup($row['tanggal'])) {
                    $terkunci++;
                    continue;
                }
                $this->hapusLunak('upah_bayar', ['id' => $id, 'sekolah_id' => $this->sid()]);
                $n++;
            }
        }
        $pesan = $n > 0 ? $n . ' catatan pembayaran upah terpilih dihapus.' : 'Tidak ada catatan yang diproses.';
        if ($terkunci > 0) {
            $pesan .= ' ' . $terkunci . ' catatan dilewati karena bukunya sudah ditutup.';
        }
        return redirect()->to('/upah')->with($n > 0 ? 'sukses' : 'galat', $pesan);
    }

    public function kosongkan()
    {
        if ($d = $this->penjagaPeran([])) {
            return $d;
        }
        $this->catatAudit('upah_bayar', null, 'kosongkan', 'Modul dikosongkan oleh admin.');
        $rows = $this->db()->table('upah_bayar')->select('id, tanggal')
            ->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getResultArray();
        $n = 0;
        $terkunci = 0;
        foreach ($rows as $row) {
            if ($this->galatBulanTertutup($row['tanggal'])) {
                $terkunci++;
                continue;
            }
            $this->hapusLunak('upah_bayar', ['id' => (int) $row['id'], 'sekolah_id' => $this->sid()]);
            $n++;
        }
        $pesan = 'Catatan pembayaran upah dikosongkan: ' . $n . ' catatan dihapus.';
        if ($terkunci > 0) {
            $pesan .= ' ' . $terkunci . ' catatan bulan tertutup tidak ikut terhapus.';
        }
        return redirect()->to('/upah')->with('sukses', $pesan);
    }

    /**
     * Cetak daftar pembayaran upah satu bulan mengikuti format dokumen
     * pembayaran upah Juknis: daftar penerima dengan jumlah bruto, PPh 21,
     * jumlah bersih, dan kolom tanda tangan penerima.
     */
    public function cetakDaftar()
    {
        $bulan = (string) ($this->request->getGet('bulan') ?? '');
        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = $this->bulanTerbuka()['ym'] ?? date('Y-m');
        }
        $rows = $this->db()->table('upah_bayar')
            ->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])
            ->like('tanggal', $bulan, 'after')
            ->orderBy('tanggal')->orderBy('id')->get()->getResultArray();
        $total = ['bruto' => 0.0, 'pph21' => 0.0, 'bersih' => 0.0];
        foreach ($rows as &$u) {
            $u['pph21'] = $this->pph21UpahHarian((float) $u['tarif'], (float) $u['orang_hari']);
            $u['bersih'] = (float) $u['jumlah'] - $u['pph21'];
            $total['bruto'] += (float) $u['jumlah'];
            $total['pph21'] += $u['pph21'];
            $total['bersih'] += $u['bersih'];
        }
        return view('cetak/daftar_upah', [
            'idn' => $this->sekolahAktif(), 'bulan' => $bulan, 'rows' => $rows, 'total' => $total,
        ]);
    }

    /** Ubah tarif satu jenis tenaga pada master upah. */
    public function tarif($id)
    {
        $tarif = (float) str_replace(['.', ','], ['', '.'], (string) $this->request->getPost('tarif'));
        $this->db()->table('upah_master')->where(['id' => (int) $id, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->update(['tarif' => $tarif]);
        return redirect()->to('/upah')->with('sukses', 'Tarif upah diperbarui.');
    }

    /** Tambah jenis tenaga kanonik (Pekerja/Tukang) ke master upah. */
    public function masterSimpan()
    {
        $jenis = $this->upahKanon((string) $this->request->getPost('jenis'));
        $tarif = (float) str_replace(['.', ','], ['', '.'], (string) $this->request->getPost('tarif'));
        if ($jenis === null) {
            return $this->balasForm(false,
                'Master upah hanya mengenal dua jenis: Pekerja dan Tukang. Varian lain dirapikan lewat tombol "Rapikan ke 2 Jenis" di Master Bahan & Upah.');
        }
        $ada = $this->db()->table('upah_master')
            ->where(['sekolah_id' => $this->sid(), 'jenis' => $jenis, 'is_deleted' => 0])
            ->countAllResults();
        if ($ada > 0) {
            return $this->balasForm(false, 'Jenis tenaga "' . $jenis . '" sudah ada di master upah; ubah tarifnya pada baris tabel.');
        }
        $this->db()->table('upah_master')->ignore(true)->insert([
            'sekolah_id' => $this->sid(), 'jenis' => $jenis, 'satuan' => 'OH', 'tarif' => $tarif,
        ]);
        return $this->balasForm(true, 'Jenis tenaga "' . $jenis . '" ditambahkan ke master upah.');
    }
}
