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
        // Ringkasan sisa upah tingkat sekolah (keputusan Wilda 1 Des
        // 2026): total kebutuhan upah seluruh gedung didanai (OH ×
        // tarif dari analisa, pola yang sama dengan panel "Upah:
        // Kebutuhan vs Dibayar" di LPJ) dikurangi total pembayaran
        // upah tercatat di atas. Murni tampilan — kontrol pagu tetap
        // memakai pagu total anggaran.
        $totalKebutuhanUpah = 0.0;
        foreach ($this->kebutuhanUpahSekolah() as $u) {
            $totalKebutuhanUpah += (float) $u['orang_hari'] * (float) $u['tarif'];
        }
        // Satu transaksi pembayaran = satu baris tabel (keputusan Wilda
        // 30 Nov 2026): baris Pekerja + Tukang satu formulir digabung
        // menurut grup_id; baris lama tanpa grup tampil tunggal.
        $transaksi = $this->kelompokUpah($daftar);
        $totalPph21 = 0.0;
        $daftarTgl = $this->daftarTanggalPencatatan();
        $awalBulan = $this->bulanTerbuka()['awal'] ?? null;
        foreach ($transaksi as &$t) {
            $t['pph21'] = 0.0;
            foreach ($t['baris'] as $u) {
                $t['pph21'] += $this->pph21UpahHarian((float) $u['tarif'], (float) $u['orang_hari']);
            }
            $t['bersih'] = $t['jumlah'] - $t['pph21'];
            $totalPph21 += $t['pph21'];
            // Lantai tanggal per transaksi untuk form Detail: tanggal
            // hasil edit tidak boleh mendahului pencatatan terakhir
            // selain baris-baris transaksi ini sendiri.
            $lantai = $this->lantaiDariDaftarTanggal($daftarTgl, $awalBulan, 'upah_bayar', null, array_map(static fn ($u) => (int) $u['id'], $t['baris']));
            $t['lantai'] = min($t['tanggal'], $lantai !== '' ? $lantai : $t['tanggal']);
        }
        unset($t);
        $lantaiBayar = $this->lantaiTanggalBayar();
        [$tglBawaanUpah, $tglAsalUpah] = $this->tanggalBawaanKeuangan($lantaiBayar);
        [$tglMinUpah, $tglMaxUpah] = $this->rentangTanggalKeuanganDari($this->bulanTerbuka(), $lantaiBayar);
        return $this->tampil('upah/index', [
            'transaksi' => $transaksi, 'total_baris' => count($daftar),
            'total' => $total, 'total_pph21' => $totalPph21,
            'total_kebutuhan_upah' => $totalKebutuhanUpah,
            'sisa_upah' => $totalKebutuhanUpah - $total,
            'master' => $db->table('upah_master')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->orderBy('jenis')->get()->getResultArray(),
            'pekerjaan_per_gedung' => $this->pekerjaanPerGedung(),
            'penerima_saran' => array_column($db->query(
                "SELECT DISTINCT penerima FROM upah_bayar WHERE sekolah_id = ? AND is_deleted = 0 AND penerima IS NOT NULL AND TRIM(penerima) <> '' ORDER BY penerima",
                [$this->sid()]
            )->getResultArray(), 'penerima'),
            // Paket 1+2 Keuangan: satu aturan tanggal bawaan berlantai
            // pencatatan terakhir + label asal, rentang pemilih yang
            // selalu sah (lantai sesudah Bulan Terbuka tidak membuat
            // min > max), dan saldo tunai per tanggal untuk pratinjau
            // bruto/PPh 21/bersih modal.
            'tgl_bayar_default' => $tglBawaanUpah, 'tgl_bayar_asal' => $tglAsalUpah,
            'tgl_lantai_bayar' => $lantaiBayar,
            'tgl_min_bayar' => $tglMinUpah, 'tgl_max_bayar' => $tglMaxUpah,
            'saldo_tunai_per_tanggal' => $this->saldoPerTanggal('tunai'),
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
            $oh = desimalIndo(($post['oh_' . $kunci] ?? ''));
            if ($oh <= 0) {
                continue;
            }
            $tarif = angkaIndo(($post['tarif_' . $kunci] ?? ''));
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
     * gedung/pekerjaan/penerima dikosongkan) dalam satu transaksi,
     * terikat satu grup_id agar tampil sebagai satu baris transaksi
     * di Buku Kas dan tabel Pembayaran Upah.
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
        // Satu transaksi = satu grup (keputusan Wilda 30 Nov 2026):
        // grup_id = id baris pertama; baris jenis berikutnya memakai
        // grup yang sama agar Buku Kas & tabel upah menampilkannya
        // sebagai satu baris.
        $grupId = null;
        foreach ($baris as $b) {
            $db->table('upah_bayar')->insert([
                'grup_id' => $grupId,
                'sekolah_id' => $this->sid(), 'gedung_id' => null,
                'pekerjaan_id' => null,
                'tanggal' => $tanggalUpah,
                'jenis_tenaga' => $b['jenis'],
                'penerima' => null,
                'orang_hari' => $b['oh'], 'tarif' => $b['tarif'], 'jumlah' => $b['jumlah'],
                'keterangan' => $keterangan,
                'created_at' => waktuDb(),
            ]);
            $idBaru = (int) $db->insertID();
            if ($grupId === null) {
                $grupId = $idBaru;
                $db->table('upah_bayar')->where('id', $idBaru)->update(['grup_id' => $grupId]);
            }
            $this->catatAudit('upah_bayar', $idBaru, 'buat', 'Pembayaran upah ' . $b['jenis'] . ' sebesar ' . $this->rp($b['jumlah']));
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
        $oh = desimalIndo(($ohMentah ?? $r->getPost('orang_hari') ?? ''));
        $tarifMentah = $r->getPost('tarif_' . $kunci);
        $tarif = angkaIndo(($tarifMentah ?? $r->getPost('tarif') ?? ''));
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

    /**
     * Baris-baris anggota satu transaksi pembayaran upah menurut
     * kunci grupnya (grup_id, atau id baris tunggal lama): baris
     * ber-grup_id = kunci, ditambah baris ber-id = kunci yang belum
     * bergrup. Hanya milik sekolah aktif yang belum terhapus.
     */
    private function barisGrupUpah(int $kunci): array
    {
        return $this->db()->table('upah_bayar')
            ->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])
            ->groupStart()->where('grup_id', $kunci)->orWhere('id', $kunci)->groupEnd()
            ->orderBy('id')
            ->get()->getResultArray();
    }

    /**
     * Ubah satu transaksi pembayaran upah (form Detail di halaman
     * Pembayaran Upah dan form Ubah di Buku Kas — keputusan Wilda
     * 30 Nov 2026): kedua baris jenis (Pekerja & Tukang) dapat diubah
     * OH/tarifnya, jenis yang baru terisi ditambahkan, dan jenis yang
     * OH-nya dikosongkan dihapus dari transaksi — CRUD per jenis
     * dalam satu simpan. Tanggal + keterangan berlaku untuk seluruh
     * transaksi; gedung/pekerjaan/penerima baris lama dipertahankan.
     * Penjaga sama seperti pencatatan: bendahara, Bulan Terbuka
     * (tanggal lama & baru), lantai tanggal edit terhadap pencatatan
     * lain, pagu atas kenaikan total, dan saldo kas tunai tidak minus
     * sesudah perubahan (dalam transaksi). Baris pungut PPh 21 adalah
     * turunan hitungan, mengikuti nilai baru otomatis.
     */
    public function perbaruiGrup()
    {
        if ($d = $this->penjagaPeran(['bendahara'])) {
            return $d;
        }
        $r = $this->request;
        $kunci = (int) $r->getPost('id');
        $anggota = $this->barisGrupUpah($kunci);
        if ($anggota === []) {
            return $this->balasForm(false, 'Transaksi pembayaran upah tidak ditemukan.');
        }
        $tglLama = (string) $anggota[0]['tanggal'];
        if ($g = $this->galatBulanTertutup($tglLama)) {
            return $this->balasForm(false, $g);
        }
        $baris = $this->barisUpahDariPost($r->getPost() ?? [], $this->tarifMasterUpah());
        if ($baris === []) {
            return $this->balasForm(false, 'Isi orang-hari Pekerja dan/atau Tukang terlebih dahulu — untuk menghapus seluruh transaksi gunakan tombol Hapus.');
        }
        $tanggalUpah = (string) ($r->getPost('tanggal') ?: date('Y-m-d'));
        if ($g = $this->galatBulanTertutup($tanggalUpah)) {
            return $this->balasForm(false, $g);
        }
        $idAnggota = array_map(static fn ($u) => (int) $u['id'], $anggota);
        if ($g = $this->galatTanggalSebelumPencatatanTerakhir($tanggalUpah, 'upah_bayar', null, $tglLama, $idAnggota)) {
            return $this->balasForm(false, $g);
        }
        $totalLama = array_sum(array_map(static fn ($u) => (float) $u['jumlah'], $anggota));
        $totalBaru = array_sum(array_column($baris, 'jumlah'));
        $delta = $totalBaru - $totalLama;
        if ($delta > 0) {
            [$boleh, $sisaPagu, $anggaran] = $this->cekPagu($delta);
            if (! $boleh) {
                return $this->balasForm(false, sprintf(
                    'Perubahan upah ditahan: total baru %s melewati sisa pagu anggaran %s dari total anggaran %s.',
                    $this->rp($totalBaru),
                    $this->rp(max(0, $sisaPagu)),
                    $this->rp($anggaran)
                ));
            }
        }
        $keterangan = trim((string) $r->getPost('keterangan')) ?: null;
        // Petakan anggota lama per jenis kanonik (pertama menang;
        // baris ganda/non-kanonik ikut dihapus agar transaksi bersih).
        $perJenis = [];
        $sisaHapus = [];
        foreach ($anggota as $u) {
            $kanon = $this->upahKanon((string) $u['jenis_tenaga']);
            if ($kanon !== null && ! isset($perJenis[$kanon])) {
                $perJenis[$kanon] = $u;
            } else {
                $sisaHapus[] = $u;
            }
        }
        $db = $this->db();
        $db->transBegin();
        $dipakai = [];
        foreach ($baris as $b) {
            $lama = $perJenis[$b['jenis']] ?? null;
            if ($lama !== null) {
                $db->table('upah_bayar')->where(['id' => (int) $lama['id'], 'sekolah_id' => $this->sid()])->update([
                    'grup_id' => $kunci,
                    'tanggal' => $tanggalUpah,
                    'jenis_tenaga' => $b['jenis'],
                    'orang_hari' => $b['oh'], 'tarif' => $b['tarif'], 'jumlah' => $b['jumlah'],
                    'keterangan' => $keterangan,
                ]);
                $this->catatAudit('upah_bayar', (int) $lama['id'], 'ubah', 'Pembayaran upah ' . $b['jenis'] . ' diubah menjadi ' . $this->rp($b['jumlah']));
                $dipakai[] = (int) $lama['id'];
            } else {
                $db->table('upah_bayar')->insert([
                    'grup_id' => $kunci,
                    'sekolah_id' => $this->sid(), 'gedung_id' => null, 'pekerjaan_id' => null,
                    'tanggal' => $tanggalUpah,
                    'jenis_tenaga' => $b['jenis'],
                    'penerima' => null,
                    'orang_hari' => $b['oh'], 'tarif' => $b['tarif'], 'jumlah' => $b['jumlah'],
                    'keterangan' => $keterangan,
                    'created_at' => waktuDb(),
                ]);
                $this->catatAudit('upah_bayar', (int) $db->insertID(), 'buat', 'Pembayaran upah ' . $b['jenis'] . ' sebesar ' . $this->rp($b['jumlah']));
            }
        }
        foreach (array_merge($sisaHapus, array_values(array_diff_key($perJenis, array_flip(array_column($baris, 'jenis'))))) as $u) {
            if (in_array((int) $u['id'], $dipakai, true)) {
                continue;
            }
            $this->hapusLunak('upah_bayar', ['id' => (int) $u['id'], 'sekolah_id' => $this->sid()]);
            $this->catatAudit('upah_bayar', (int) $u['id'], 'hapus', 'Baris ' . $u['jenis_tenaga'] . ' dihapus dari transaksi pembayaran upah.');
        }
        if ($g = $this->galatSaldoKanalSesudahUbah('tunai', min($tglLama, $tanggalUpah))) {
            $db->transRollback();
            return $this->balasForm(false, $g);
        }
        $db->transCommit();
        return $this->balasForm(true, 'Transaksi pembayaran upah diubah — total ' . $this->rp($totalBaru) . '.');
    }

    /** Hapus satu transaksi pembayaran upah (seluruh baris jenisnya). */
    public function hapus($id)
    {
        if ($d = $this->penjagaPeran(['bendahara'])) {
            return $d;
        }
        $anggota = $this->barisGrupUpah((int) $id);
        if ($anggota !== [] && ($g = $this->galatBulanTertutup($anggota[0]['tanggal']))) {
            return redirect()->to('/upah')->with('galat', $g);
        }
        foreach ($anggota as $u) {
            $this->hapusLunak('upah_bayar', ['id' => (int) $u['id'], 'sekolah_id' => $this->sid()]);
            $this->catatAudit('upah_bayar', (int) $u['id'], 'hapus', 'Catatan pembayaran upah dihapus.');
        }
        return redirect()->to('/upah')->with('sukses', 'Transaksi pembayaran upah dihapus.');
    }

    /** Hapus transaksi terpilih (centang per transaksi, kunci grup). */
    public function hapusMassal()
    {
        if ($d = $this->penjagaPeran(['bendahara'])) {
            return $d;
        }
        $n = 0;
        $terkunci = 0;
        foreach ($this->idsTerpilih() as $kunci) {
            $anggota = $this->barisGrupUpah($kunci);
            if ($anggota === []) {
                continue;
            }
            if ($this->galatBulanTertutup($anggota[0]['tanggal'])) {
                $terkunci++;
                continue;
            }
            foreach ($anggota as $u) {
                $this->hapusLunak('upah_bayar', ['id' => (int) $u['id'], 'sekolah_id' => $this->sid()]);
                $this->catatAudit('upah_bayar', (int) $u['id'], 'hapus', 'Catatan pembayaran upah dihapus (massal).');
            }
            $n++;
        }
        $pesan = $n > 0 ? $n . ' transaksi pembayaran upah terpilih dihapus.' : 'Tidak ada transaksi yang diproses.';
        if ($terkunci > 0) {
            $pesan .= ' ' . $terkunci . ' transaksi dilewati karena bukunya sudah ditutup.';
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
        if ($d = $this->penjagaPeran(['bendahara'])) {
            return $d;
        }
        $tarif = angkaIndo($this->request->getPost('tarif'));
        $this->db()->table('upah_master')->where(['id' => (int) $id, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->update(['tarif' => $tarif]);
        $this->catatAudit('upah_master', (int) $id, 'ubah-tarif', 'Tarif master upah diperbarui menjadi ' . $this->rp($tarif) . '.');
        return redirect()->to('/upah')->with('sukses', 'Tarif upah diperbarui.');
    }

    /** Tambah jenis tenaga kanonik (Pekerja/Tukang) ke master upah. */
    public function masterSimpan()
    {
        if ($d = $this->penjagaPeran(['bendahara'])) {
            return $d;
        }
        $jenis = $this->upahKanon((string) $this->request->getPost('jenis'));
        $tarif = angkaIndo($this->request->getPost('tarif'));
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
        $this->catatAudit('upah_master', (int) $this->db()->insertID(), 'buat', 'Master upah ' . $jenis . ' ditambahkan dengan tarif ' . $this->rp($tarif) . '.');
        return $this->balasForm(true, 'Jenis tenaga "' . $jenis . '" ditambahkan ke master upah.');
    }
}
