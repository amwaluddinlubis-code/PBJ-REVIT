<?php

namespace App\Controllers;

class Spk extends BaseController
{
    public function index()
    {
        // Belum Bernomor kini tab di Register SPK (penggabungan modul
        // 12 Des 2026); rute lama /belum-bernomor redirect ke sini.
        if ($this->request->getGet('tab') === 'belum') {
            return $this->tabBelumBernomor();
        }
        // Hitungan tahap rantai (BAP/BAST) untuk chip saring tahap:
        // tahapRantaiSpk() menentukan bolongan pertama rantai.
        $spk = $this->db()->query(
            'SELECT s.*, COALESCE(NULLIF(TRIM(s.penerima_manual), ""), p.nama) AS penyedia, COUNT(d.id) AS jumlah, COALESCE(SUM(d.qty*d.harga),0) AS nilai, ' . $this->kolomStatusSpk() . ',
                    (SELECT COUNT(*) FROM bap_detail bd JOIN bap bp ON bp.id = bd.bap_id AND bp.is_deleted = 0
                      WHERE bp.spk_id = s.id AND bd.is_deleted = 0) AS terbap,
                    (SELECT COUNT(*) FROM bast bs WHERE bs.spk_id = s.id AND bs.is_deleted = 0) AS bast_jml,
                    (SELECT COUNT(*) FROM bap bp WHERE bp.spk_id = s.id AND bp.is_deleted = 0
                      AND NOT EXISTS (SELECT 1 FROM bast bs WHERE bs.bap_id = bp.id AND bs.is_deleted = 0)) AS bap_belum_bast
             FROM spk s LEFT JOIN penyedia p ON p.id = s.penyedia_id
             LEFT JOIN spk_detail d ON d.spk_id = s.id AND d.is_deleted = 0
             WHERE s.sekolah_id = ? AND s.is_deleted = 0
             GROUP BY s.id ORDER BY s.nomor',
            [$this->sid()]
        )->getResultArray();
        // Saring tahap di server SEBELUM render: hitungan chip dari
        // seluruh register, baris yang dirender hanya tahap terpilih
        // — cari/paginasi/CSV klien bekerja atas hasil saring yang
        // sama persis (tidak ada baris tersembunyi yang ikut CSV).
        $hitungTahap = array_fill_keys(array_keys(daftarTahapRantaiSpk()), 0);
        foreach ($spk as &$sRow) {
            $sRow['tahap'] = tahapRantaiSpk($sRow);
            $hitungTahap[$sRow['tahap']['kunci']]++;
        }
        unset($sRow);
        // Urutan bawaan: Aktif, Menunggu Bayar, Selesai, Batal;
        // dalam kelompok nomor naik (urutRegisterSpk). Saring tahap
        // di bawah mempertahankan urutan ini; klik header kolom
        // manual pengguna tetap bisa mengubahnya di klien.
        $spk = urutRegisterSpk($spk);
        $tahapPilih = (string) $this->request->getGet('tahap');
        if (! isset($hitungTahap[$tahapPilih])) {
            $tahapPilih = '';
        }
        $spkTampil = $tahapPilih === '' ? $spk
            : array_values(array_filter($spk, static fn ($r) => $r['tahap']['kunci'] === $tahapPilih));
        // Data untuk modal form SPK (baru & ubah) di halaman register —
        // daftar penyedia + nomor berikutnya, sama seperti Spk::baru().
        $this->penyediaMasyarakatId();
        return $this->tampil('spk/index', [
            'spk'           => $spkTampil,
            'tahap_pilih'   => $tahapPilih,
            'hitung_tahap'  => $hitungTahap,
            'jml_spk_total' => count($spk),
            'penyedia'      => $this->db()->table('penyedia')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->orderBy('nama')->get()->getResultArray(),
            'nomor_baru'    => $this->nomorSpkBerikutnya(),
            'cadangan'      => $this->pencadanganPagu(),
            // Tanggal SPK memakai Bulan Terbuka (keputusan Wilda 30 Nov 2026).
            'tgl_dok_default' => $this->tanggalBawaanForm()[0],
            'tgl_dok_asal' => $this->tanggalBawaanForm()[1],
            'jml_belum' => (int) $this->db()->table('spk_detail')->where(['spk_id' => null, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->countAllResults(),
        ] + $this->batasBuku(), 'Register SPK — Aplikasi PBJ Sekolah');
    }

    public function baru()
    {
        $this->penyediaMasyarakatId();
        return $this->tampil('spk/form', [
            's' => ['nomor' => $this->nomorSpkBerikutnya(), 'tanggal' => $this->tanggalBulanBekerja()],
            'penyedia' => $this->db()->table('penyedia')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->orderBy('nama')->get()->getResultArray(),
            'aksi' => 'spk/simpan',
        ] + $this->batasBuku(), 'SPK Baru');
    }

    public function simpan()
    {
        $data = $this->ambilForm();
        // Nomor resmi ditetapkan server (chip modal hanya pratinjau).
        $data['nomor'] = $this->nomorSpkBerikutnya();
        if ($g = $this->galatFormSpk($data, 0)) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['ok' => false, 'pesan' => $g]);
            }
            return redirect()->back()->withInput()->with('galat', $g);
        }
        // Status otomatis: SPK baru selalu mulai 'Aktif' (bukan dari POST).
        $data['status'] = 'Aktif';
        $data['sekolah_id'] = $this->sid();
        $data['created_at'] = $data['updated_at'] = waktuDb();
        $this->db()->table('spk')->insert($data);
        $spkBaruId = (int) $this->db()->insertID();
        $peringatan = $this->peringatanCadangan();
        $lanjutRincian = (string) $this->request->getPost('lanjut') === 'rincian';
        if ($this->request->isAJAX()) {
            $balas = ['ok' => true, 'pesan' => 'SPK ' . fmtSpk($data['nomor']) . ' dibuat.' . $peringatan];
            if ($lanjutRincian) {
                $balas['alih'] = base_url('spk/detail/' . $spkBaruId . '?tambah=1');
            }
            return $this->response->setJSON($balas);
        }
        return redirect()->to('spk/detail/' . $spkBaruId . ($lanjutRincian ? '?tambah=1' : ''))->with('sukses', 'SPK ' . fmtSpk($data['nomor']) . ' dibuat — silakan isi rinciannya.' . $peringatan);
    }

    public function ubah($id)
    {
        $this->penyediaMasyarakatId();
        $s = $this->db()->table('spk')->where(['id' => (int) $id, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
        if (! $s) {
            return redirect()->to('spk')->with('galat', 'SPK tidak ditemukan.');
        }
        return $this->tampil('spk/form', [
            's' => $s,
            'penyedia' => $this->db()->table('penyedia')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->orderBy('nama')->get()->getResultArray(),
            'aksi' => 'spk/perbarui/' . $id,
        ] + $this->batasBuku(), 'Ubah SPK ' . $s['nomor']);
    }

    public function perbarui($id)
    {
        $data = $this->ambilForm();
        if ($g = $this->galatFormSpk($data, (int) $id)) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['ok' => false, 'pesan' => $g]);
            }
            return redirect()->back()->withInput()->with('galat', $g);
        }
        $data['updated_at'] = waktuDb();
        $this->db()->table('spk')->where(['id' => (int) $id, 'sekolah_id' => $this->sid()])->update($data);
        $peringatan = $this->peringatanCadangan();
        if ($this->request->isAJAX()) {
            $balas = ['ok' => true, 'pesan' => 'SPK diperbarui.' . $peringatan];
            if ((string) $this->request->getPost('lanjut') === 'rincian') {
                $balas['alih'] = base_url('spk/detail/' . (int) $id . '?tambah=1');
            }
            return $this->response->setJSON($balas);
        }
        if ($this->request->getPost('balik') === 'detail') {
            return redirect()->to('spk/detail/' . (int) $id)->with('sukses', 'SPK diperbarui.' . $peringatan);
        }
        return redirect()->to('spk')->with('sukses', 'SPK diperbarui.' . $peringatan);
    }

    /** Peringatan pencadangan pagu: komitmen SPK aktif melewati pagu tersedia. */
    private function peringatanCadangan(): string
    {
        $c = $this->pencadanganPagu();
        if ($c['anggaran'] > 0 && $c['tersedia'] < 0) {
            return ' Perhatian: pencadangan pagu SPK aktif (' . $this->rp($c['komitmen']) . ') ditambah yang sudah terbayar (' . $this->rp($c['terbayar']) . ') melewati total anggaran (' . $this->rp($c['anggaran']) . ') — pagu tersedia ' . $this->rp($c['tersedia']) . '. Pembayaran tetap dijaga cekPagu.';
        }
        return '';
    }

    /**
     * Kunci referensial: SPK yang sudah punya turunan (BAP/BAST/invoice
     * aktif) tidak bisa dihapus — pembatalan lewat tombol Batalkan SPK.
     * Mengembalikan pesan galat atau null bila boleh dihapus.
     */
    private function galatHapusSpk(int $id): ?string
    {
        $db = $this->db();
        $turunan = [];
        if ($db->table('bap')->where(['spk_id' => $id, 'is_deleted' => 0])->countAllResults() > 0) {
            $turunan[] = 'BAP';
        }
        if ($db->table('bast')->where(['spk_id' => $id, 'is_deleted' => 0])->countAllResults() > 0) {
            $turunan[] = 'BAST';
        }
        if ($db->table('invoice')->where(['spk_id' => $id, 'is_deleted' => 0])->countAllResults() > 0) {
            $turunan[] = 'invoice';
        }
        if ($turunan !== []) {
            return 'SPK ini sudah punya dokumen turunan (' . implode(', ', $turunan) . ') sehingga tidak bisa dihapus. Untuk membatalkannya, gunakan tombol Batalkan SPK di Register/Detail SPK — pencadangan pagunya ikut bebas.';
        }
        return null;
    }

    public function hapus($id)
    {
        if ($g = $this->galatHapusSpk((int) $id)) {
            return redirect()->to('spk')->with('galat', $g);
        }
        // Hapus lunak: SPK ditandai terhapus; rinciannya menjadi belum bernomor
        // (spk_id dikosongkan) agar tetap bisa dipakai ulang. BAP/BAST/invoice
        // yang menunjuk SPK ini ikut tersembunyi lewat saringannya.
        $db = $this->db();
        // Peruntukan rincian SPK ini ikut dihapus lunak (rincian yang
        // menjadi belum bernomor tidak lagi membawa peruntukan SPK lama).
        try {
            $db->query(
                'UPDATE spk_detail_peruntukan SET is_deleted = 1, deleted_at = ?, updated_at = ? WHERE is_deleted = 0 AND detail_id IN (SELECT id FROM spk_detail WHERE spk_id = ?)',
                [waktuDb(), waktuDb(), (int) $id]
            );
        } catch (\Throwable $e) {
            // tabel peruntukan belum dimigrasi (000035)
        }
        $db->table('spk_detail')->where(['spk_id' => (int) $id, 'is_deleted' => 0])
            ->update(['spk_id' => null, 'updated_at' => waktuDb()]);
        $this->hapusLunak('spk', ['id' => (int) $id, 'sekolah_id' => $this->sid()]);
        return redirect()->to('spk')->with('sukses', 'SPK dihapus; rincian barangnya kini berstatus belum bernomor.');
    }

    /** Inti penghapusan satu SPK untuk dipakai massal. */
    private function hapusSatuSpk(int $id): bool
    {
        $ada = $this->db()->table('spk')->where(['id' => $id, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->countAllResults();
        if ($ada === 0 || $this->galatHapusSpk($id) !== null) {
            return false;
        }
        try {
            $this->db()->query(
                'UPDATE spk_detail_peruntukan SET is_deleted = 1, deleted_at = ?, updated_at = ? WHERE is_deleted = 0 AND detail_id IN (SELECT id FROM spk_detail WHERE spk_id = ?)',
                [waktuDb(), waktuDb(), $id]
            );
        } catch (\Throwable $e) {
            // tabel peruntukan belum dimigrasi (000035)
        }
        $this->db()->table('spk_detail')->where(['spk_id' => $id, 'is_deleted' => 0])
            ->update(['spk_id' => null, 'updated_at' => waktuDb()]);
        $this->hapusLunak('spk', ['id' => $id, 'sekolah_id' => $this->sid()]);
        return true;
    }

    public function hapusMassal()
    {
        $n = 0;
        foreach ($this->idsTerpilih() as $id) {
            if ($this->hapusSatuSpk($id)) {
                $n++;
            }
        }
        return redirect()->to('spk')->with($n > 0 ? 'sukses' : 'galat',
            $n > 0 ? $n . ' SPK terpilih dihapus; rincian barangnya kini berstatus belum bernomor.' : 'Tidak ada SPK yang diproses.');
    }

    public function kosongkan()
    {
        if ($d = $this->penjagaPeran([])) {
            return $d;
        }
        $this->catatAudit('spk', null, 'kosongkan', 'Modul dikosongkan oleh admin.');
        $ids = array_column($this->db()->table('spk')->select('id')
            ->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getResultArray(), 'id');
        $n = 0;
        foreach ($ids as $id) {
            if ($this->hapusSatuSpk((int) $id)) {
                $n++;
            }
        }
        return redirect()->to('spk')->with('sukses', 'Register SPK dikosongkan: ' . $n . ' SPK dihapus; semua rincian barangnya kini berstatus belum bernomor.');
    }

    /**
     * Batalkan SPK (tombol khusus, bukan dropdown status): hanya
     * ketua/kepsek/admin (pola aksi persetujuan pengesahan revisi),
     * tercatat di audit. SPK yang sudah punya invoice lunas berjurnal
     * (termasuk yang status turunannya Selesai) tidak bisa dibatalkan —
     * koreksi lewat penghapusan jurnal pembayaran terlebih dahulu.
     * SPK Batal tidak mencadangkan pagu dan tidak bisa dibuatkan
     * BAP/invoice baru (penjaga lama di Dokumen/Invoice tetap berlaku).
     */
    public function batalkan($id)
    {
        if ($d = $this->penjagaPeran(['ketua', 'kepsek'])) {
            return $d;
        }
        $tujuan = $this->request->getPost('balik') === 'register' ? 'spk' : 'spk/detail/' . (int) $id;
        if ($g = $this->prosesBatalkanSpk((int) $id)) {
            return redirect()->to($tujuan)->with('galat', $g);
        }
        return redirect()->to($tujuan)->with('sukses', 'SPK dibatalkan — pencadangan pagunya bebas dan BAP/invoice baru tidak bisa dibuat untuk SPK ini.');
    }

    /** Aktifkan kembali SPK Batal: penanda Batal dicabut, status kembali turunan invoice. */
    public function aktifkan($id)
    {
        if ($d = $this->penjagaPeran(['ketua', 'kepsek'])) {
            return $d;
        }
        $tujuan = $this->request->getPost('balik') === 'register' ? 'spk' : 'spk/detail/' . (int) $id;
        [$galat, $statusBaru] = $this->prosesAktifkanSpk((int) $id);
        if ($galat !== null) {
            return redirect()->to($tujuan)->with('galat', $galat);
        }
        return redirect()->to($tujuan)->with('sukses', 'SPK diaktifkan kembali — statusnya kini ' . $statusBaru . ' (otomatis dari invoice-nya).');
    }

    /** Inti batalkan SPK: pesan galat, atau null bila berhasil. */
    protected function prosesBatalkanSpk(int $id): ?string
    {
        $s = $this->spkDenganHitunganInvoice($id);
        if ($s === null) {
            return 'SPK tidak ditemukan di sekolah aktif.';
        }
        if (($s['status'] ?? null) === 'Batal') {
            return 'SPK ini sudah berstatus Batal.';
        }
        if ((int) ($s['inv_lunas'] ?? 0) > 0) {
            return 'SPK ini tidak bisa dibatalkan karena sudah ada invoice yang lunas berjurnal (status ' . statusSpk($s) . ') — hapus jurnal pembayarannya terlebih dahulu bila memang perlu dikoreksi.';
        }
        $this->db()->table('spk')->where(['id' => $id, 'sekolah_id' => $this->sid()])
            ->update(['status' => 'Batal', 'updated_at' => waktuDb()]);
        $this->catatAudit('spk', $id, 'batalkan', 'SPK ' . fmtSpk($s['nomor']) . ' dibatalkan (sebelumnya ' . statusSpk($s) . '); pencadangan pagu bebas.');
        return null;
    }

    /** Inti aktifkan kembali: [pesan galat|null, status turunan sesudah aktif]. */
    protected function prosesAktifkanSpk(int $id): array
    {
        $s = $this->spkDenganHitunganInvoice($id);
        if ($s === null) {
            return ['SPK tidak ditemukan di sekolah aktif.', null];
        }
        if (($s['status'] ?? null) !== 'Batal') {
            return ['SPK ini tidak berstatus Batal — statusnya ' . statusSpk($s) . ' (otomatis), tidak perlu diaktifkan kembali.', null];
        }
        $this->db()->table('spk')->where(['id' => $id, 'sekolah_id' => $this->sid()])
            ->update(['status' => 'Aktif', 'updated_at' => waktuDb()]);
        $s['status'] = 'Aktif';
        $statusBaru = statusSpk($s);
        $this->catatAudit('spk', $id, 'aktifkan', 'SPK ' . fmtSpk($s['nomor']) . ' diaktifkan kembali; status turunan ' . $statusBaru . '.');
        return [null, $statusBaru];
    }

    /** Baris SPK sekolah aktif + hitungan invoice statusSpk(), atau null. */
    private function spkDenganHitunganInvoice(int $id): ?array
    {
        return $this->db()->query(
            'SELECT s.*, ' . $this->kolomStatusSpk() . ' FROM spk s WHERE s.id = ? AND s.sekolah_id = ? AND s.is_deleted = 0',
            [$id, $this->sid()]
        )->getRowArray() ?: null;
    }

    public function detail($id)
    {
        $db = $this->db();
        $s = $db->query(
            'SELECT s.*, s.ttd_penyedia AS ttd_asli, COALESCE(NULLIF(TRIM(s.penerima_manual), ""), p.nama) AS penyedia, COALESCE(NULLIF(TRIM(s.ttd_penyedia), ""), NULLIF(TRIM(s.penerima_manual), "")) AS ttd_penyedia, ' . $this->kolomStatusSpk() . ' FROM spk s LEFT JOIN penyedia p ON p.id = s.penyedia_id WHERE s.id = ? AND s.is_deleted = 0',
            [(int) $id]
        )->getRowArray();
        if (! $s || (int) $s['sekolah_id'] !== $this->sid()) {
            return redirect()->to('spk')->with('galat', 'SPK tidak ditemukan di sekolah aktif.');
        }
        $detail = $db->query(
            'SELECT d.*, COALESCE(b.kode, "") AS kode, COALESCE(b.nama, d.nama_manual) AS nama,
                    COALESCE(b.satuan, d.satuan_manual) AS satuan, d.qty*d.harga AS total,
                    CASE WHEN d.pajak = 1 THEN ROUND(0.11 * d.qty * d.harga / 1.11) ELSE 0 END AS ppn,
                    gd.nama AS gedung_rincian
             FROM spk_detail d LEFT JOIN bahan b ON b.id = d.bahan_id
             LEFT JOIN gedung gd ON gd.id = COALESCE(d.gedung_id, (SELECT s2.gedung_id FROM spk s2 WHERE s2.id = d.spk_id))
             WHERE d.spk_id = ? AND d.is_deleted = 0 ORDER BY d.id',
            [(int) $id]
        )->getResultArray();
        $gabungan = count(array_unique(array_filter(array_map(static fn ($d) => $d['gedung_rincian'] ?? null, $detail)))) > 1;
        // Peruntukan bahan per pekerjaan/gedung (SPK Pengingat, migrasi
        // 000035): rincian bahan yang digabung tetap tercatat untuk audit.
        $peruntukan = [];
        try {
            foreach ($db->query(
                'SELECT pu.detail_id, pu.qty, p.nama AS pekerjaan, gd.nama AS gedung
                 FROM spk_detail_peruntukan pu
                 JOIN spk_detail d ON d.id = pu.detail_id AND d.spk_id = ? AND d.is_deleted = 0
                 LEFT JOIN pekerjaan p ON p.id = pu.pekerjaan_id
                 LEFT JOIN gedung gd ON gd.id = COALESCE(pu.gedung_id, p.gedung_id)
                 WHERE pu.sekolah_id = ? AND pu.is_deleted = 0 ORDER BY pu.id',
                [(int) $id, $this->sid()]
            )->getResultArray() as $pu) {
                $peruntukan[(int) $pu['detail_id']][] = $pu;
            }
        } catch (\Throwable $e) {
            // tabel spk_detail_peruntukan belum dimigrasi (000035)
        }
        $bahan = $db->query('SELECT id, kode, nama, satuan, harga_rab FROM bahan WHERE sekolah_id = ? AND is_deleted = 0 ORDER BY kode', [$this->sid()])->getResultArray();
        // Sisa kebutuhan per bahan untuk gedung SPK ini (kebutuhan BOQ −
        // sudah dipesan pada SPK gedung itu) — bawaan qty Tambah Baris.
        $sisaButuh = [];
        if (! empty($s['gedung_id'])) {
            foreach ($this->kebutuhanBahan((int) $s['gedung_id'])['tertaut'] as $kb) {
                $sisaButuh[(int) $kb['bahan_id']] = (float) $kb['qty_butuh'];
            }
            foreach ($db->query(
                'SELECT d.bahan_id, COALESCE(SUM(d.qty),0) AS qty FROM spk_detail d JOIN spk sx ON sx.id = d.spk_id AND sx.is_deleted = 0
                 WHERE COALESCE(d.gedung_id, sx.gedung_id) = ? AND d.is_deleted = 0 AND d.bahan_id IS NOT NULL  GROUP BY d.bahan_id',
                [(int) $s['gedung_id']]
            )->getResultArray() as $r) {
                $bid = (int) $r['bahan_id'];
                if (isset($sisaButuh[$bid])) {
                    $sisaButuh[$bid] -= (float) $r['qty'];
                }
            }
        }
        $negoMap = [];
        foreach ($db->table('negosiasi')->where('is_deleted', 0)->get()->getResultArray() as $ng) {
            $negoMap[(int) $ng['bahan_id']] = $ng;
        }
        foreach ($bahan as &$b) {
            $b['harga_acuan'] = $this->hargaAcuan((int) $b['id']);
            $ng = $negoMap[(int) $b['id']] ?? null;
            $b['sumber_acuan'] = $ng && ! empty($ng['harga_nego']) ? 'negosiasi'
                : ($ng && ! empty($ng['harga_penawaran']) ? 'penawaran' : 'RAB');
            $b['sisa_butuh'] = isset($sisaButuh[(int) $b['id']]) ? max(0, $sisaButuh[(int) $b['id']]) : null;
        }
        unset($b);
        $nilaiPaket = array_sum(array_map(static fn ($d) => (float) $d['total'], $detail));
        $pembanding = (int) $db->query(
            'SELECT COUNT(DISTINCT sh.toko) AS j FROM survei_harga sh
             JOIN spk_detail d ON d.bahan_id = sh.bahan_id AND d.is_deleted = 0
             WHERE d.spk_id = ? AND sh.is_deleted = 0',
            [(int) $id]
        )->getRow()->j;
        // Ceklis kelengkapan dokumen bukti belanja (Juknis): status
        // otomatis dari modul terkait + penanda manual untuk dokumen fisik.
        $hitung = static fn (string $sql) => (int) $db->query($sql, [(int) $id])->getRow()->j;
        $manual = [];
        try {
            foreach ($db->table('dokumen_spk')->where(['spk_id' => (int) $id, 'is_deleted' => 0])->get()->getResultArray() as $m) {
                $manual[$m['item']] = (int) $m['ada'] === 1;
            }
        } catch (\Throwable $e) {
            // tabel dokumen_spk belum dimigrasi
        }
        $ceklis = [
            ['kunci' => 'perencanaan', 'label' => 'Dokumen perencanaan pengadaan (jumlah, spesifikasi, waktu & lokasi serah terima, alokasi anggaran, persyaratan penyedia)', 'ada' => $manual['perencanaan'] ?? false, 'manual' => true],
            ['kunci' => 'pembandingan', 'label' => 'Hasil pembandingan harga (Survei Harga)', 'ada' => $pembanding > 0, 'manual' => false, 'tautan' => 'survei', 'label_tautan' => 'Buka Survei Harga'],
            ['kunci' => 'negosiasi', 'label' => 'Hasil negosiasi harga', 'ada' => $hitung('SELECT COUNT(*) AS j FROM negosiasi n JOIN spk_detail d ON d.bahan_id = n.bahan_id AND d.is_deleted = 0 WHERE d.spk_id = ? AND n.is_deleted = 0 AND n.harga_nego IS NOT NULL') > 0, 'manual' => false, 'tautan' => 'survei?tab=negosiasi', 'label_tautan' => 'Buka Negosiasi'],
            ['kunci' => 'pemesanan', 'label' => 'Surat pemesanan (SPK ini)', 'ada' => true, 'manual' => false],
            ['kunci' => 'pemeriksaan', 'label' => 'Hasil pemeriksaan barang/jasa (BAP)', 'ada' => $hitung('SELECT COUNT(*) AS j FROM bap WHERE spk_id = ? AND is_deleted = 0') > 0, 'manual' => false, 'jangkar' => '#panel-bap-bast', 'label_tautan' => 'Isi di panel BAP & BAST'],
            ['kunci' => 'bast', 'label' => 'Berita Acara Serah Terima (BAST)', 'ada' => $hitung('SELECT COUNT(*) AS j FROM bast WHERE spk_id = ? AND is_deleted = 0') > 0, 'manual' => false, 'jangkar' => '#panel-bap-bast', 'label_tautan' => 'Isi di panel BAP & BAST'],
            ['kunci' => 'invoice', 'label' => 'Invoice / tagihan penyedia', 'ada' => $hitung('SELECT COUNT(*) AS j FROM invoice WHERE spk_id = ? AND is_deleted = 0') > 0, 'manual' => false, 'tautan' => 'invoice', 'label_tautan' => 'Buka Register Invoice'],
            ['kunci' => 'pembayaran', 'label' => 'Bukti pembayaran (jurnal pembayaran)', 'ada' => $hitung('SELECT COUNT(*) AS j FROM pembayaran p JOIN invoice i ON i.id = p.invoice_id AND i.is_deleted = 0 WHERE i.spk_id = ? AND p.is_deleted = 0') > 0, 'manual' => false, 'tautan' => 'invoice?tab=jurnal', 'label_tautan' => 'Buka Jurnal Pembayaran'],
            ['kunci' => 'kuitansi', 'label' => 'Kuitansi/faktur fisik dari penyedia (ditandatangani + stempel; bermaterai bila nilai kuitansi ≥ 5 juta)', 'ada' => $manual['kuitansi'] ?? false, 'manual' => true],
        ];
        // Panel Tuntaskan SPK (Ide A): status rantai BAP/BAST/Invoice/Bayar
        // untuk penyelesaian satu panel dari halaman ini.
        $invTuntas = $db->query('SELECT * FROM invoice WHERE spk_id = ? AND is_deleted = 0 ORDER BY nomor_urut LIMIT 1', [(int) $id])->getRowArray();
        $pajakTuntas = null;
        if ($invTuntas) {
            $pajakTuntas = $this->pajakPembelian((float) $invTuntas['nilai'], $this->ppnInvoice($this->ppnSpkMap(), (int) $id, (float) $invTuntas['nilai']));
        }
        $tuntas = [
            'jml_bap' => $hitung('SELECT COUNT(*) AS j FROM bap WHERE spk_id = ? AND is_deleted = 0'),
            'jml_bast' => $hitung('SELECT COUNT(*) AS j FROM bast WHERE spk_id = ? AND is_deleted = 0'),
            'invoice' => $invTuntas,
            'pajak' => $pajakTuntas,
            // Tanggal terima (BAP+BAST+Invoice) memakai Bulan Terbuka;
            // tgl_selesai SPK dipakai bila berada di bulan itu.
            'tgl_terima' => $this->tanggalDokumenBawaan($s['tgl_selesai'] ?: null),
            // Rekomendasi tanggal bayar: pencatatan terakhir / tanggal invoice, dijepit Bulan Terbuka.
            'tgl_bayar' => $this->tanggalBayarRekomendasi($invTuntas['tanggal'] ?? null),
            // Lantai tanggal bayar: pencatatan terakhir di pembukuan (min pemilih tanggal).
            'tgl_lantai_bayar' => $this->lantaiTanggalBayar(),
            // Saldo tunai per tanggal untuk pemberitahuan kekurangan &
            // opsi tarik otomatis pada formulir Catat Bayar (server
            // menghitung ulang saat simpan).
            'saldo_tunai_per_tanggal' => $invTuntas ? $this->saldoPerTanggal('tunai') : [],
        ] + $this->batasBuku();
        // Catatan kebutuhan tenaga kerja SPK (panel + cetak).
        $tenaga = [];
        try {
            $tenaga = $db->table('spk_tenaga')->where(['spk_id' => (int) $id, 'is_deleted' => 0])->orderBy('id')->get()->getResultArray();
        } catch (\Throwable $e) {
            // tabel spk_tenaga belum dimigrasi
        }
        // Panel BAP & BAST (pengisian lengkap di halaman ini): daftar BAP
        // SPK ini beserta item pemeriksaannya dan BAST-nya.
        $daftarBap = $db->table('bap')->where(['spk_id' => (int) $id, 'is_deleted' => 0])->orderBy('nomor_urut')->orderBy('id')->get()->getResultArray();
        $itemsPerBap = [];
        foreach ($daftarBap as &$b) {
            $b['surat'] = $this->nomorSurat('BAP', (int) $b['nomor_urut']);
            // Bawaan tanggal BAP bila belum diisi: tgl_selesai SPK bila di
            // Bulan Terbuka, selain itu tanggal Bulan Terbuka.
            [$b['tanggal_bawaan'], $b['tanggal_asal']] = $this->tanggalBawaanForm($s['tgl_selesai'] ?: null, $s['tanggal'] ?? null, 'tanggal selesai SPK');
            $itemsPerBap[(int) $b['id']] = $db->query(
                'SELECT bd.id AS bd_id, bd.kondisi, ' . ($this->adaSpesifikasiBap() ? 'bd.spesifikasi' : "'Sesuai' AS spesifikasi") . ', bd.keterangan, d.qty,
                        COALESCE(b.nama, d.nama_manual) AS nama, COALESCE(b.satuan, d.satuan_manual) AS satuan
                 FROM bap_detail bd JOIN spk_detail d ON d.id = bd.detail_id
                 LEFT JOIN bahan b ON b.id = d.bahan_id WHERE bd.bap_id = ? AND bd.is_deleted = 0 ORDER BY bd.id',
                [(int) $b['id']]
            )->getResultArray();
        }
        unset($b);
        $bapById = [];
        foreach ($daftarBap as $b) {
            $bapById[(int) $b['id']] = $b;
        }
        $bastPerBap = [];
        $bastUmum = [];
        $itemsPerBast = [];
        foreach ($db->table('bast')->where(['spk_id' => (int) $id, 'is_deleted' => 0])->orderBy('nomor_urut')->orderBy('id')->get()->getResultArray() as $bs) {
            $bs['surat'] = $this->nomorSurat('BAST', (int) $bs['nomor_urut']);
            // Tanggal BAP tertaut ditampilkan di form BAST (info baca-saja).
            $bs['bap_tanggal'] = ! empty($bs['bap_id']) ? ($bapById[(int) $bs['bap_id']]['tanggal'] ?? null) : null;
            $bs['bap_nomor_urut'] = ! empty($bs['bap_id']) ? ($bapById[(int) $bs['bap_id']]['nomor_urut'] ?? null) : null;
            // Bawaan tanggal BAST bila belum diisi: tanggal BAP bila di
            // Bulan Terbuka, selain itu tanggal Bulan Terbuka.
            [$bs['tanggal_bawaan'], $bs['tanggal_asal']] = $this->tanggalBawaanForm($bs['bap_tanggal'] ?: null, $bs['bap_tanggal'] ?: null, 'tanggal BAP');
            // Item serah terima (Jumlah diterima + Kondisi) untuk modal Ubah BAST.
            $itemsPerBast[(int) $bs['id']] = $this->itemBast((int) $bs['id'], (int) $id, ! empty($bs['bap_id']) ? (int) $bs['bap_id'] : null);
            if (! empty($bs['bap_id'])) {
                $bastPerBap[(int) $bs['bap_id']][] = $bs;
            } else {
                $bastUmum[] = $bs;
            }
        }
        $jmlTerbap = $hitung('SELECT COUNT(*) AS j FROM bap_detail bd JOIN bap bp ON bp.id = bd.bap_id AND bp.is_deleted = 0 WHERE bp.spk_id = ? AND bd.is_deleted = 0');
        $invoiceAlur = $db->table('invoice')
            ->where(['spk_id' => (int) $id, 'is_deleted' => 0])
            ->orderBy('nomor_urut')
            ->get()->getResultArray();
        $invoiceBelumBayar = array_values(array_filter(
            $invoiceAlur,
            static fn ($invoice) => ($invoice['status'] ?? '') !== 'Sudah Bayar'
        ));
        $bapBelumBast = count(array_filter(
            $daftarBap,
            static fn ($bap) => empty($bastPerBap[(int) $bap['id']])
        ));
        $alur = [
            'rincian' => count($detail),
            'bap' => ['jumlah' => count($daftarBap), 'terbap' => $jmlTerbap],
            'bast' => [
                'jumlah' => array_sum(array_map('count', $bastPerBap)) + count($bastUmum),
                'bap_belum_bast' => $bapBelumBast,
            ],
            'invoice' => [
                'jumlah' => count($invoiceAlur),
                'belum_bayar' => count($invoiceBelumBayar),
                'sudah_bayar' => count($invoiceAlur) - count($invoiceBelumBayar),
                'invoice_belum_bayar_id' => (int) ($invoiceBelumBayar[0]['id'] ?? 0),
            ],
        ];
        $penyediaList = $db->table('penyedia')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->orderBy('nama')->get()->getResultArray();
        $gedungList = $db->table('gedung')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->orderBy('urutan')->orderBy('id')->get()->getResultArray();
        // Template Laporan aktif untuk konteks SPK (tombol render di panel).
        try {
            $templateSpk = $db->table('laporan_template')->where(['sekolah_id' => $this->sid(), 'jenis' => 'spk', 'aktif' => 1, 'is_deleted' => 0])->orderBy('nama')->get()->getResultArray();
        } catch (\Throwable $e) {
            $templateSpk = [];
        }
        return $this->tampil('spk/detail', [
            's' => $s, 'peruntukan' => $peruntukan,
            'detail' => $detail, 'gabungan' => $gabungan, 'template_spk' => $templateSpk, 'bahan' => $bahan,
            'rincian_terkunci' => $this->rincianTerkunci((int) $id),
            'nilai_paket' => $nilaiPaket,
            'ketentuan' => $this->ketentuanPbj($nilaiPaket),
            'pembanding' => $pembanding,
            'ceklis' => $ceklis,
            'tuntas' => $tuntas,
            'tenaga' => $tenaga,
            'daftar_bap' => $daftarBap, 'items_per_bap' => $itemsPerBap,
            // Opsi select "Pemeriksa Barang" pada modal Ubah BAP panel.
            'pemeriksa_opsi' => $this->daftarPemeriksa(),
            'bast_per_bap' => $bastPerBap, 'bast_umum' => $bastUmum, 'items_per_bast' => $itemsPerBast,
            'jml_terbap' => $jmlTerbap,
            // Modal Buat BAP/BAST terisi awal (Paket 1, partial bersama dokumen/_modal_buat).
            'modal_buat_bap' => $this->modalBuatBapDetail($s, $detail, $itemsPerBap),
            'modal_buat_bast' => $this->modalBuatBastDetail($s, $daftarBap, $bastPerBap, $itemsPerBap),
            'nomor_bap_berikutnya' => $this->nomorSuratBerikutnyaSpk('bap'),
            'nomor_bast_berikutnya' => $this->nomorSuratBerikutnyaSpk('bast'),
            'balik_dokumen' => 'spk',
            'invoice_per_bap' => $this->invoicePerDokumen('bap_id'),
            'invoice_per_bast' => $this->invoicePerDokumen('bast_id'),
            'alur' => $alur,
            'penyedia_list' => $penyediaList, 'gedung_list' => $gedungList,
            'gedung_spk' => $s['gedung_id'] ? (array_column($gedungList, 'nama', 'id')[(int) $s['gedung_id']] ?? null) : null,
        ] + $this->dataModalInvoice($s, $daftarBap, $bastPerBap, $bastUmum, $nilaiPaket) + $this->batasBuku(), 'SPK ' . fmtSpk($s['nomor']));
    }

    private function nomorSuratBerikutnyaSpk(string $tabel): int
    {
        $row = $this->db()->query(
            "SELECT MAX(x.nomor_urut) m FROM {$tabel} x JOIN spk s ON s.id = x.spk_id WHERE s.sekolah_id = ?",
            [$this->sid()]
        )->getRow();
        return ((int) ($row->m ?? 0)) + 1;
    }

    private function invoicePerDokumen(string $kolom): array
    {
        $hasil = [];
        foreach ($this->db()->query(
            "SELECT i.{$kolom} AS ref FROM invoice i JOIN spk s ON s.id = i.spk_id WHERE s.sekolah_id = ? AND i.is_deleted = 0 AND i.{$kolom} IS NOT NULL",
            [$this->sid()]
        )->getResultArray() as $r) {
            $hasil[(int) $r['ref']] = true;
        }
        return $hasil;
    }

    private function modalBuatBapDetail(array $s, array $detail, array $itemsPerBap): array
    {
        // Rincian belum ter-BAP dihitung server dari bap_detail (bukan nama).
        $belumIds = array_map('intval', array_column($this->db()->query(
            'SELECT d.id FROM spk_detail d WHERE d.spk_id = ? AND d.is_deleted = 0
             AND d.id NOT IN (SELECT bd.detail_id FROM bap_detail bd JOIN bap bp ON bp.id = bd.bap_id AND bp.is_deleted = 0 WHERE bp.spk_id = ? AND bd.is_deleted = 0)',
            [(int) $s['id'], (int) $s['id']]
        )->getResultArray(), 'id'));
        $items = array_values(array_filter($detail, static fn ($d) => in_array((int) $d['id'], $belumIds, true)));
        if ($items === []) {
            return [];
        }
        [$tgl, $asal] = $this->tanggalBawaanForm($s['tgl_selesai'] ?? null, $s['tanggal'] ?? null, 'tanggal selesai SPK');
        return [[
            'spk_id' => (int) $s['id'], 'spk_nomor' => (int) $s['nomor'],
            'paket' => (string) ($s['paket'] ?? ''), 'tanggal' => $tgl, 'asal' => $asal,
            'items' => array_map(static fn ($d) => [
                'nama' => $d['nama'], 'qty' => $d['qty'], 'satuan' => $d['satuan'] ?? '', 'nilai' => (float) $d['total'],
            ], $items),
            'nilai' => array_sum(array_map(static fn ($d) => (float) $d['total'], $items)),
        ]];
    }

    private function modalBuatBastDetail(array $s, array $daftarBap, array $bastPerBap, array $itemsPerBap): array
    {
        $hasil = [];
        foreach ($daftarBap as $b) {
            if (! empty($bastPerBap[(int) $b['id']])) {
                continue;
            }
            [$tgl, $asal] = $this->tanggalBawaanForm($b['tanggal'] ?: null, $b['tanggal'] ?: null, 'tanggal BAP');
            $hasil[] = [
                'bap_id' => (int) $b['id'], 'bap_nomor' => (int) $b['nomor_urut'],
                'spk_nomor' => (int) $s['nomor'], 'tanggal' => $tgl, 'asal' => $asal,
                'items' => $itemsPerBap[(int) $b['id']] ?? [],
            ];
        }
        return $hasil;
    }

    /** Simpan penanda manual ceklis kelengkapan dokumen SPK. */
    public function ceklis($id)
    {
        $s = $this->db()->table('spk')->where(['id' => (int) $id, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
        if (! $s) {
            return redirect()->to('spk')->with('galat', 'SPK tidak ditemukan di sekolah aktif.');
        }
        $item = (string) $this->request->getPost('item');
        if (! in_array($item, ['perencanaan', 'kuitansi'], true)) {
            return redirect()->to('spk/detail/' . (int) $id)->with('galat', 'Item ceklis tidak dikenal.');
        }
        $ada = $this->request->getPost('ada') ? 1 : 0;
        $db = $this->db();
        $lama = $db->table('dokumen_spk')->where(['spk_id' => (int) $id, 'item' => $item, 'is_deleted' => 0])->get()->getRowArray();
        if ($lama) {
            $db->table('dokumen_spk')->where('id', $lama['id'])->update(['ada' => $ada, 'updated_at' => waktuDb()]);
        } else {
            $db->table('dokumen_spk')->insert([
                'sekolah_id' => $this->sid(), 'spk_id' => (int) $id, 'item' => $item, 'ada' => $ada,
                'created_at' => waktuDb(), 'updated_at' => waktuDb(),
            ]);
        }
        return redirect()->to('spk/detail/' . (int) $id)->with('sukses', 'Ceklis kelengkapan dokumen diperbarui.');
    }

    /**
     * Tuntaskan SPK (Ide A): buat BAP + BAST + Invoice sekaligus dalam satu
     * transaksi dari satu tanggal terima. Hanya untuk SPK yang belum punya
     * BAP maupun Invoice — SPK yang sudah berjalan sebagian tetap dikelola
     * dari halaman Dokumen/Invoice seperti biasa.
     */
    public function tuntaskan($id)
    {
        $db = $this->db();
        $s = $db->table('spk')->where(['id' => (int) $id, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
        if (! $s) {
            return redirect()->to('spk')->with('galat', 'SPK tidak ditemukan di sekolah aktif.');
        }
        $jmlBap = (int) $db->query('SELECT COUNT(*) AS j FROM bap WHERE spk_id = ? AND is_deleted = 0', [(int) $id])->getRow()->j;
        $jmlInv = (int) $db->query('SELECT COUNT(*) AS j FROM invoice WHERE spk_id = ? AND is_deleted = 0', [(int) $id])->getRow()->j;
        if ($jmlBap > 0 || $jmlInv > 0) {
            return redirect()->to('spk/detail/' . (int) $id)->with('galat', 'SPK ini sudah mempunyai BAP/Invoice — penyelesaian satu klik hanya untuk SPK yang belum dimulai; lanjutkan dari halaman Dokumen/Invoice.');
        }
        $detail = $db->table('spk_detail')->where(['spk_id' => (int) $id, 'is_deleted' => 0])->get()->getResultArray();
        if (! $detail) {
            return redirect()->to('spk/detail/' . (int) $id)->with('galat', 'SPK belum mempunyai rincian barang.');
        }
        $tgl = (string) ($this->request->getPost('tanggal_terima') ?: '');
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
            $tgl = $this->tanggalDokumenBawaan($s['tgl_selesai'] ?: null);
        }
        // Tanggal terima menjadi tanggal BAP+BAST+Invoice sekaligus —
        // tidak boleh mendahului tanggal SPK (rantai SPK → BAP → BAST).
        if (! empty($s['tanggal']) && $tgl < (string) $s['tanggal']) {
            return redirect()->to('spk/detail/' . (int) $id)->with('galat', 'Tanggal terima (' . tgl($tgl) . ') tidak boleh sebelum tanggal SPK (' . tgl($s['tanggal']) . ').');
        }
        if ($g = $this->galatBulanTertutup($tgl)) {
            return redirect()->to('spk/detail/' . (int) $id)->with('galat', $g);
        }
        $total = (int) round(array_sum(array_map(static fn ($d) => (float) $d['qty'] * (float) $d['harga'], $detail)));
        $now = waktuDb();
        $db->transStart();
        $urutBap = $this->nomorSuratBerikutnyaSpk('bap');
        $db->table('bap')->insert(['spk_id' => (int) $id, 'nomor_urut' => $urutBap, 'tanggal' => $tgl, 'created_at' => $now, 'updated_at' => $now]);
        $bapId = (int) $db->insertID();
        foreach ($detail as $d) {
            $db->table('bap_detail')->insert(['bap_id' => $bapId, 'detail_id' => $d['id'], 'kondisi' => 'Cukup']);
        }
        $urutBast = $this->nomorSuratBerikutnyaSpk('bast');
        $db->table('bast')->insert(['spk_id' => (int) $id, 'bap_id' => $bapId, 'nomor_urut' => $urutBast, 'tanggal' => $tgl, 'created_at' => $now, 'updated_at' => $now]);
        $bastId = (int) $db->insertID();
        $urutInv = $this->nomorSuratBerikutnyaSpk('invoice');
        $db->table('invoice')->insert([
            'nomor_urut' => $urutInv, 'no_toko' => null, 'tanggal' => $tgl, 'spk_id' => (int) $id,
            'bap_id' => $bapId, 'bast_id' => $bastId, 'nilai' => $total, 'status' => 'Belum Bayar',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $db->transComplete();
        if (! $db->transStatus()) {
            return redirect()->to('spk/detail/' . (int) $id)->with('galat', 'Penyelesaian gagal disimpan; tidak ada dokumen yang dibuat.');
        }
        $this->catatAudit('spk', (int) $id, 'tuntaskan', "BAP urut {$urutBap}, BAST urut {$urutBast}, dan Invoice urut {$urutInv} dibuat sekaligus (tanggal terima {$tgl}).");
        return redirect()->to('spk/detail/' . (int) $id)->with('sukses', "SPK dituntaskan: BAP urut {$urutBap}, BAST urut {$urutBast}, dan Invoice urut {$urutInv} dibuat sekaligus. Tinggal catat pembayarannya di panel yang sama.");
    }

    /** Tambah baris catatan kebutuhan tenaga kerja SPK. */
    public function tenagaTambah($spkId)
    {
        $db = $this->db();
        $s = $db->table('spk')->where(['id' => (int) $spkId, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
        if (! $s) {
            return redirect()->to('spk')->with('galat', 'SPK tidak ditemukan di sekolah aktif.');
        }
        $jenis = trim((string) $this->request->getPost('jenis'));
        if (! in_array($jenis, ['Pekerja', 'Tukang'], true)) {
            return redirect()->to('spk/detail/' . (int) $spkId)->with('galat', 'Jenis tenaga harus Pekerja atau Tukang.');
        }
        $oh = desimalIndo(($this->request->getPost('oh') ?: 0));
        $orang = $this->request->getPost('jumlah_orang');
        // Perkiraan orang kosong = ceil(OH ÷ lama periode SPK) bila periode
        // diketahui (pola hitung yang sama dengan jalur Rencana Belanja).
        if (($orang === '' || $orang === null) && $oh > 0 && ! empty($s['tgl_mulai']) && ! empty($s['tgl_selesai']) && $s['tgl_selesai'] >= $s['tgl_mulai']) {
            $hari = (int) ((strtotime((string) $s['tgl_selesai']) - strtotime((string) $s['tgl_mulai'])) / 86400) + 1;
            $orang = (string) (int) ceil($oh / max(1, $hari));
        }
        $db->table('spk_tenaga')->insert([
            'sekolah_id' => $this->sid(), 'spk_id' => (int) $spkId, 'jenis' => $jenis,
            'keahlian' => trim((string) $this->request->getPost('keahlian')) ?: null,
            'oh' => round($oh, 2),
            'jumlah_orang' => ($orang === '' || $orang === null) ? null : max(0, (int) $orang),
            'keterangan' => trim((string) $this->request->getPost('keterangan')) ?: null,
            'created_at' => waktuDb(), 'updated_at' => waktuDb(),
        ]);
        return redirect()->to('spk/detail/' . (int) $spkId)->with('sukses', 'Baris kebutuhan tenaga kerja ditambahkan.');
    }

    /** Hapus baris catatan kebutuhan tenaga kerja SPK (hapus lunak). */
    public function tenagaHapus($tenagaId)
    {
        $t = $this->db()->table('spk_tenaga')->where(['id' => (int) $tenagaId, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
        if (! $t) {
            return redirect()->to('spk')->with('galat', 'Baris tenaga kerja tidak ditemukan.');
        }
        $this->hapusLunak('spk_tenaga', ['id' => (int) $tenagaId]);
        return redirect()->to('spk/detail/' . (int) $t['spk_id'])->with('sukses', 'Baris kebutuhan tenaga kerja dihapus.');
    }

    /** Catat pembayaran invoice SPK ini langsung dari panel Tuntaskan. */
    public function bayarCepat($id)
    {
        // Kompatibilitas tautan lama: pembayaran invoice hanya dicatat lewat
        // Jurnal Pembayaran agar pemeriksaan kas tidak mempunyai dua pintu.
        if ($d = $this->penjagaPeran(['bendahara'])) {
            return $d;
        }
        $inv = $this->db()->query("SELECT i.id FROM invoice i JOIN spk s ON s.id = i.spk_id AND s.sekolah_id = ? WHERE i.spk_id = ? AND i.is_deleted = 0 AND i.status = 'Belum Bayar' ORDER BY i.nomor_urut LIMIT 1", [$this->sid(), (int) $id])->getRowArray();
        if (! $inv) {
            return redirect()->to('spk/detail/' . (int) $id)->with('galat', 'Tidak ada invoice yang menunggu pembayaran untuk SPK ini.');
        }
        return redirect()->to('invoice?tab=jurnal&invoice=' . (int) $inv['id'])
            ->with('sukses', 'Silakan catat pembayaran di Jurnal Pembayaran.');

        /* Jalur lama dipertahankan di bawah hanya untuk menjaga riwayat kode;
         * seluruh permintaan kini berhenti pada redirect canonical di atas.
        if ($d = $this->penjagaPeran(['bendahara'])) {
            return $d;
        }
        $db = $this->db();
        $s = $db->table('spk')->where(['id' => (int) $id, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
        if (! $s) {
            return redirect()->to('spk')->with('galat', 'SPK tidak ditemukan di sekolah aktif.');
        }
        $inv = $db->query("SELECT * FROM invoice WHERE spk_id = ? AND is_deleted = 0 AND status <> 'Sudah Bayar' ORDER BY nomor_urut LIMIT 1", [(int) $id])->getRowArray();
        if (! $inv) {
            return redirect()->to('spk/detail/' . (int) $id)->with('galat', 'Tidak ada invoice yang menunggu pembayaran untuk SPK ini.');
        }
        // Kontrol pagu sama seperti Jurnal Pembayaran.
        [$boleh, $sisaPagu, $anggaran] = $this->cekPagu((float) $inv['nilai']);
        if (! $boleh) {
            return redirect()->to('spk/detail/' . (int) $id)->with('galat', sprintf(
                'Pembayaran ditahan: nilai invoice %s melewati sisa pagu anggaran %s dari total anggaran %s.',
                $this->rp($inv['nilai']),
                $this->rp(max(0, $sisaPagu)),
                $this->rp($anggaran)
            ));
        }
        $tgl = (string) ($this->request->getPost('tanggal_bayar') ?: '');
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
            $tgl = date('Y-m-d');
        }
        if ($g = $this->galatBulanTertutup($tgl)) {
            return redirect()->to('spk/detail/' . (int) $id)->with('galat', $g);
        }
        // Urutan tanggal sama seperti Jurnal Pembayaran: bayar tidak mendahului invoice.
        if (! empty($inv['tanggal']) && $tgl < (string) $inv['tanggal']) {
            return redirect()->to('spk/detail/' . (int) $id)->with('galat', 'Tanggal bayar (' . tgl($tgl) . ') tidak boleh sebelum tanggal invoice (' . tgl($inv['tanggal']) . ') — pembayaran dicatat sesudah tagihan diterbitkan.');
        }
        // Lantai tanggal (keputusan Wilda 30 Nov 2026): pembayaran
        // tidak boleh sebelum pencatatan terakhir di pembukuan.
        if ($g = $this->galatTanggalSebelumPencatatanTerakhir($tgl)) {
            return redirect()->to('spk/detail/' . (int) $id)->with('galat', $g);
        }
        // Kanal pembayaran: bawaan tunai; hanya non-tunai yang masuk Buku Bank.
        $kanal = (string) $this->request->getPost('kanal') === 'bank' ? 'bank' : 'tunai';
        $pjk = $this->pajakPembelian((float) $inv['nilai'], $this->ppnInvoice($this->ppnSpkMap(), (int) $inv['spk_id'], (float) $inv['nilai']));
        // Opsi tarik tunai otomatis (hanya kanal tunai): kekurangan
        // saldo tunai pada tanggal bayar ditarik dari bank sebesar
        // kekurangan persis dalam transaksi yang sama; tanpa centang,
        // perilaku lama (ditolak penjaga saldo minus).
        $tarikOtomatis = (string) $this->request->getPost('tarik_otomatis') === '1';
        $kurang = $kanal === 'tunai' ? $this->kekuranganKanal('tunai', $tgl, (float) $pjk['dibayar']) : 0.0;
        if ($kurang > 0 && $tarikOtomatis) {
            if ($g = $this->galatSaldoMinus('bank', $tgl, $kurang)) {
                return redirect()->to('spk/detail/' . (int) $id)->with('galat', 'Tarik tunai otomatis sebesar ' . $this->rp($kurang) . ' tidak bisa dilakukan — ' . $g);
            }
        } elseif ($g = $this->galatSaldoMinus($kanal, $tgl, (float) $pjk['dibayar'])) {
            // Saldo kanal tidak boleh minus pada tanggal bayar maupun sesudahnya.
            return redirect()->to('spk/detail/' . (int) $id)->with('galat', $g);
        }
        if ($kanal === 'bank' && ($g = $this->galatRekeningPenyedia((int) $inv['spk_id']))) {
            return redirect()->to('spk/detail/' . (int) $id)->with('galat', $g);
        }
        $now = waktuDb();
        $db->transBegin();
        if ($kurang > 0 && $tarikOtomatis) {
            $this->tulisTarikTunai($tgl, $kurang, 'Otomatis untuk pembayaran Invoice ' . (int) $inv['nomor_urut']);
        }
        $db->table('pembayaran')->insert(['invoice_id' => (int) $inv['id'], 'tanggal' => $tgl, 'kanal' => $kanal, 'keterangan' => null, 'created_at' => $now, 'updated_at' => $now]);
        $db->table('invoice')->where('id', (int) $inv['id'])->update(['status' => 'Sudah Bayar', 'updated_at' => $now]);
        // Verifikasi akhir di dalam transaksi: saldo akhir hari kanal
        // terdampak tidak minus (nilai bersih per hari).
        foreach (array_unique($kurang > 0 && $tarikOtomatis ? ['tunai', 'bank'] : [$kanal]) as $k) {
            if ($g = $this->galatSaldoKanalSesudahUbah($k, $tgl)) {
                $db->transRollback();
                return redirect()->to('spk/detail/' . (int) $id)->with('galat', $g);
            }
        }
        $db->transCommit();
        $this->catatAudit('pembayaran', (int) $inv['id'], 'buat', 'Pembayaran invoice sebesar ' . $this->rp($inv['nilai']) . ' dicatat dari panel Tuntaskan SPK.');
        return redirect()->to('spk/detail/' . (int) $id)->with('sukses', 'Pembayaran dicatat; PPh 22 dan nilai bersih terhitung otomatis.'
            . ($kurang > 0 && $tarikOtomatis ? ' Tarik tunai otomatis ' . $this->rp($kurang) . ' dari bank ikut tercatat.' : '')
            . ' Rantai SPK ini selesai — tinggal cetak SPJ lengkapnya.'); */
    }

    /**
     * Alasan rincian SPK terkunci (null = boleh diubah): SPK sudah punya
     * BAST atau invoice terbayar — dokumen yang sudah ditandatangani tidak
     * boleh berubah isinya lewat ubah/hapus rincian.
     */
    private function rincianTerkunci(int $spkId): ?string
    {
        $db = $this->db();
        if ($db->table('bast')->where(['spk_id' => $spkId, 'is_deleted' => 0])->countAllResults() > 0) {
            return 'Rincian SPK ini terkunci karena sudah mempunyai BAST — koreksi dilakukan lewat dokumen baru, bukan mengubah rincian yang sudah diserahterimakan.';
        }
        $terbayar = (int) $db->query(
            'SELECT COUNT(*) AS j FROM pembayaran p JOIN invoice i ON i.id = p.invoice_id AND i.is_deleted = 0
             WHERE i.spk_id = ? AND p.is_deleted = 0',
            [$spkId]
        )->getRow()->j;
        if ($terbayar > 0) {
            return 'Rincian SPK ini terkunci karena sudah ada invoice yang terbayar — koreksi pembayaran lewat Jurnal Pembayaran terlebih dahulu.';
        }
        return null;
    }

    /**
     * Data untuk modal form Invoice (invoice/_modal_form) di halaman
     * detail SPK — tombol "+ Buat Invoice" membuka modal yang sama
     * seperti di Register Invoice, dengan SPK ini sebagai satu-satunya
     * pilihan. Warisan (BAP/BAST terakhir + sisa nilai BAST) dihitung
     * sama seperti Invoice::daftarSpk, khusus SPK ini.
     */
    private function dataModalInvoice(array $s, array $daftarBap, array $bastPerBap, array $bastUmum, float $nilaiPaket): array
    {
        $db = $this->db();
        $spkId = (int) $s['id'];
        $bapW = $daftarBap !== [] ? end($daftarBap) : null;
        $bastW = null;
        if ($bapW !== null && ! empty($bastPerBap[(int) $bapW['id']])) {
            $bastW = end($bastPerBap[(int) $bapW['id']]);
        } elseif ($bastUmum !== []) {
            $bastW = end($bastUmum);
        }
        $nilaiBap = [];
        foreach ($db->query(
            "SELECT bd.bap_id, COALESCE(SUM(d.qty*d.harga),0) v FROM bap_detail bd
             JOIN spk_detail d ON d.id = bd.detail_id JOIN bap bp ON bp.id = bd.bap_id
             WHERE bp.spk_id = ? AND bd.is_deleted = 0 AND d.is_deleted = 0 AND bp.is_deleted = 0
               AND bd.kondisi NOT IN ('Kurang', 'Tidak Sesuai') GROUP BY bd.bap_id",
            [$spkId]
        )->getResultArray() as $r) {
            $nilaiBap[(int) $r['bap_id']] = (float) $r['v'];
        }
        $terinvoice = (float) ($db->query(
            'SELECT COALESCE(SUM(nilai),0) v FROM invoice WHERE spk_id = ? AND is_deleted = 0',
            [$spkId]
        )->getRowArray()['v'] ?? 0);
        $nilaiBast = 0.0;
        if ($bastW !== null) {
            $nilaiBast = ! empty($bastW['bap_id']) ? ($nilaiBap[(int) $bastW['bap_id']] ?? 0.0) : $nilaiPaket;
        }
        [$tglSah, $tglAsal] = $this->tanggalBawaanForm($bastW['tanggal'] ?? null, $bastW['tanggal'] ?? null, 'tanggal BAST');
        return [
            'spk' => [
                'list' => [[
                    'id' => $spkId, 'nomor' => (int) $s['nomor'], 'paket' => (string) ($s['paket'] ?? ''),
                    'total' => $nilaiPaket, 'status' => (string) ($s['status'] ?? 'Aktif'),
                ]],
                'warisan' => [$spkId => [
                    'alasan' => ($s['status'] ?? '') === 'Batal' ? 'SPK Batal'
                        : ($bastW === null ? 'belum ada BAST'
                        : (($nilaiBast - $terinvoice) <= 0 ? 'sudah habis ter-invoice' : null)),
                    'tanggal_sah' => $tglSah, 'tanggal_asal' => $tglAsal,
                    'tanggal'    => $s['tanggal'] ?? null,
                    'bap'        => $bapW,
                    'bast'       => $bastW,
                    'nilai_bap'  => $bapW !== null ? ($nilaiBap[(int) $bapW['id']] ?? 0.0) : 0.0,
                    'nilai_bast' => $nilaiBast,
                    'sisa'       => $nilaiBast - $terinvoice,
                ]],
            ],
            'inv' => [],
            'nomor_baru' => $this->nomorSuratBerikutnyaSpk('invoice'),
            'tgl_bayar_default' => $this->tanggalBulanBekerja(),
            'tgl_jurnal_terakhir' => $this->tanggalPembayaranTerakhir(),
            'tgl_lantai_bayar' => $this->lantaiTanggalBayar(),
        ];
    }

    public function detailTambah($spkId)
    {
        if ($kunci = $this->rincianTerkunci((int) $spkId)) {
            return redirect()->to('spk/detail/' . $spkId)->with('galat', $kunci);
        }
        $bahanId = (int) $this->request->getPost('bahan_id');
        $qty = desimalIndo(($this->request->getPost('qty') ?: 0));
        $harga = $this->request->getPost('harga');
        $harga = ($harga === '' || $harga === null) ? $this->hargaAcuan($bahanId) : (int) round(angkaIndo($harga));
        $pajak = (int) $this->request->getPost('pajak');
        if ($qty <= 0 || $harga < 0) {
            return redirect()->to('spk/detail/' . $spkId)->with('galat', 'Qty harus lebih dari 0 dan harga tidak boleh negatif.');
        }
        $s = $this->db()->table('spk')->where(['id' => (int) $spkId, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
        // Bahan yang sama digabungkan ke baris yang ada bila harga dan
        // pajaknya sama (harga berbeda = baris baru agar makna harga per
        // baris tidak berubah) — keputusan Wilda 29 Nov 2026.
        $ada = $this->db()->table('spk_detail')
            ->where(['spk_id' => (int) $spkId, 'bahan_id' => $bahanId, 'is_deleted' => 0, 'harga' => $harga, 'pajak' => $pajak])
            ->orderBy('id')->get()->getRowArray();
        if ($ada !== null) {
            $this->db()->table('spk_detail')->where('id', (int) $ada['id'])->update([
                'qty' => (float) $ada['qty'] + $qty, 'updated_at' => waktuDb(),
            ]);
            $detailId = (int) $ada['id'];
            $pesan = 'Bahan yang sama sudah ada di SPK ini — jumlahnya digabungkan ke baris yang ada.';
        } else {
            $this->db()->table('spk_detail')->insert([
                'sekolah_id' => $this->sid(),
                'spk_id' => (int) $spkId, 'bahan_id' => $bahanId,
                'qty' => $qty, 'harga' => $harga,
                'pajak' => $pajak,
                'created_at' => waktuDb(), 'updated_at' => waktuDb(),
            ]);
            $detailId = (int) $this->db()->insertID();
            $pesan = 'Baris ditambahkan.';
        }
        // Baris manual pada SPK bergedung: peruntukan gedung saja (tanpa
        // pekerjaan) agar jumlah peruntukan tetap sama dengan qty baris.
        if ($s !== null && ! empty($s['gedung_id'])) {
            $this->tulisPeruntukan($detailId, [['pekerjaan_id' => null, 'gedung_id' => (int) $s['gedung_id'], 'qty' => $qty]]);
        }
        if ((string) $this->request->getPost('lagi') === '1') {
            return redirect()->to('spk/detail/' . $spkId . '?tambah=1&pajak=' . $pajak)->with('sukses', $pesan);
        }
        return redirect()->to('spk/detail/' . $spkId)->with('sukses', $pesan);
    }

    public function detailUbah($detailId)
    {
        $d = $this->db()->table('spk_detail')->where(['id' => (int) $detailId, 'is_deleted' => 0])->get()->getRowArray();
        if (! $d) {
            return redirect()->to('spk')->with('galat', 'Baris tidak ditemukan.');
        }
        $kembali = $d['spk_id'] ? 'spk/detail/' . $d['spk_id'] : 'spk?tab=belum';
        if (! empty($d['spk_id']) && ($kunci = $this->rincianTerkunci((int) $d['spk_id']))) {
            return redirect()->to($kembali)->with('galat', $kunci);
        }
        $qty = desimalIndo(($this->request->getPost('qty') ?: 0));
        $harga = (int) round(angkaIndo($this->request->getPost('harga')));
        if ($qty <= 0 || $harga < 0) {
            return redirect()->to($kembali)->with('galat', 'Qty harus lebih dari 0 dan harga tidak boleh negatif.');
        }
        $this->db()->table('spk_detail')->where('id', (int) $detailId)->update([
            'qty' => $qty,
            'harga' => $harga,
            'pajak' => (int) $this->request->getPost('pajak'),
            'updated_at' => waktuDb(),
        ]);
        // Peruntukan ikut diskalakan proporsional agar jumlahnya tetap
        // sama dengan qty baris yang baru.
        try {
            $puRows = $this->db()->table('spk_detail_peruntukan')->where(['detail_id' => (int) $detailId, 'is_deleted' => 0])->orderBy('id')->get()->getResultArray();
            if ($puRows !== []) {
                $bobot = [];
                foreach ($puRows as $r) {
                    $bobot[(int) $r['id']] = (float) $r['qty'];
                }
                $alokasi = $this->alokasiProporsional($qty, $bobot);
                foreach ($puRows as $r) {
                    $baru = $alokasi[(int) $r['id']] ?? 0.0;
                    if ($baru > 0) {
                        $this->db()->table('spk_detail_peruntukan')->where('id', (int) $r['id'])->update(['qty' => $baru, 'updated_at' => waktuDb()]);
                    } else {
                        $this->hapusLunak('spk_detail_peruntukan', ['id' => (int) $r['id']]);
                    }
                }
            }
        } catch (\Throwable $e) {
            // tabel peruntukan belum dimigrasi (000035)
        }
        return redirect()->to($kembali)->with('sukses', 'Baris diperbarui.');
    }

    public function detailHapus($detailId)
    {
        $d = $this->db()->table('spk_detail')->where(['id' => (int) $detailId, 'is_deleted' => 0])->get()->getRowArray();
        $kembali = ($d && $d['spk_id']) ? 'spk/detail/' . $d['spk_id'] : 'spk?tab=belum';
        if ($d && ! empty($d['spk_id']) && ($kunci = $this->rincianTerkunci((int) $d['spk_id']))) {
            return redirect()->to($kembali)->with('galat', $kunci);
        }
        $this->hapusLunak('spk_detail', ['id' => (int) $detailId]);
        // Peruntukan baris ini ikut dihapus lunak.
        try {
            $this->db()->table('spk_detail_peruntukan')->where(['detail_id' => (int) $detailId, 'is_deleted' => 0])
                ->update(['is_deleted' => 1, 'deleted_at' => waktuDb(), 'updated_at' => waktuDb()]);
        } catch (\Throwable $e) {
            // tabel peruntukan belum dimigrasi (000035)
        }
        return redirect()->to($kembali)->with('sukses', 'Baris dihapus.');
    }

    /** Rute lama Belum Bernomor: redirect ke tab di Register SPK. */
    public function belumBernomor()
    {
        return redirect()->to('spk?tab=belum');
    }

    private function tabBelumBernomor()
    {
        $detail = $this->db()->query(
            'SELECT d.*, COALESCE(b.kode, "") AS kode, COALESCE(b.nama, d.nama_manual) AS nama,
                    COALESCE(b.satuan, d.satuan_manual) AS satuan, d.qty*d.harga AS total
             FROM spk_detail d LEFT JOIN bahan b ON b.id = d.bahan_id
             WHERE d.spk_id IS NULL AND d.sekolah_id = ? AND d.is_deleted = 0 ORDER BY d.id',
            [$this->sid()]
        )->getResultArray();
        $spk = $this->db()->query(
            'SELECT s.*, COALESCE(NULLIF(TRIM(s.penerima_manual), ""), p.nama) AS penyedia,
                    g.nama AS gedung, COALESCE(SUM(d.qty*d.harga),0) AS nilai
             FROM spk s LEFT JOIN penyedia p ON p.id = s.penyedia_id
             LEFT JOIN gedung g ON g.id = s.gedung_id
             LEFT JOIN spk_detail d ON d.spk_id = s.id AND d.is_deleted = 0
             WHERE s.sekolah_id = ? AND s.is_deleted = 0
             GROUP BY s.id ORDER BY s.nomor',
            [$this->sid()]
        )->getResultArray();
        foreach ($spk as &$s) {
            $s['alasan_tidak_layak'] = ($s['status'] ?? '') === 'Batal'
                ? 'SPK Batal' : $this->rincianTerkunci((int) $s['id']);
        }
        unset($s);
        return $this->tampil('spk/belum', ['detail' => $detail, 'spk' => $spk, 'tab_belum' => true], 'Belum Bernomor SPK — Aplikasi PBJ Sekolah');
    }

    /**
     * Pasang baris belum bernomor ke SPK (satuan lama + massal Paket 2).
     * Penjaga server: baris & SPK milik sekolah aktif, SPK tidak Batal,
     * rincian tujuan tidak terkunci (BAST/invoice terbayar), transaksi
     * + audit; gedung baris yang berbeda dari gedung SPK wajib
     * dikonfirmasi eksplisit (konfirmasi_gedung) dan peruntukan tidak
     * diubah diam-diam.
     */
    public function pasangNomor($detailId)
    {
        return $this->prosesPasang([(int) $detailId]);
    }

    public function pasangMassal()
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $this->request->getPost('detail_ids')))));
        return $this->prosesPasang($ids);
    }

    private function prosesPasang(array $detailIds)
    {
        $balik = redirect()->to('spk?tab=belum');
        $spkId = (int) $this->request->getPost('spk_id');
        $spk = $spkId > 0 ? $this->db()->table('spk')
            ->where(['id' => $spkId, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray() : null;
        if (! $spk) {
            return $balik->with('galat', 'Pilih dulu SPK tujuan dari sekolah aktif.');
        }
        if (($spk['status'] ?? '') === 'Batal') {
            return $balik->with('galat', 'SPK ' . fmtSpk((int) $spk['nomor']) . ' berstatus Batal — baris tidak bisa dipasangkan ke SPK yang dibatalkan.');
        }
        if ($terkunci = $this->rincianTerkunci($spkId)) {
            return $balik->with('galat', $terkunci);
        }
        if ($detailIds === []) {
            return $balik->with('galat', 'Centang dulu baris yang akan dipasangkan.');
        }
        $baris = $this->db()->table('spk_detail')
            ->whereIn('id', $detailIds)
            ->where(['spk_id' => null, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])
            ->get()->getResultArray();
        if (count($baris) !== count($detailIds)) {
            return $balik->with('galat', 'Sebagian baris tidak ditemukan di sekolah aktif atau sudah bernomor — muat ulang halaman lalu coba lagi.');
        }
        $bedaGedung = 0;
        foreach ($baris as $b) {
            if (! empty($b['gedung_id']) && ! empty($spk['gedung_id'])
                && (int) $b['gedung_id'] !== (int) $spk['gedung_id']) {
                $bedaGedung++;
            }
        }
        if ($bedaGedung > 0 && (string) $this->request->getPost('konfirmasi_gedung') !== '1') {
            return $balik->with('galat', $bedaGedung . ' baris bergedung berbeda dari gedung SPK tujuan — periksa peruntukannya, lalu konfirmasi pemasangan secara eksplisit.');
        }
        $total = 0.0;
        foreach ($baris as $b) {
            $total += (float) $b['qty'] * (float) $b['harga'];
        }
        $db = $this->db();
        $db->transBegin();
        $db->table('spk_detail')->whereIn('id', $detailIds)
            ->where(['spk_id' => null, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])
            ->update(['spk_id' => $spkId, 'updated_at' => waktuDb()]);
        $db->transCommit();
        $this->catatAudit('spk', $spkId, 'pasang-belum-bernomor',
            count($baris) . ' baris belum bernomor (' . rp($total) . ') dipasangkan ke SPK ' . fmtSpk((int) $spk['nomor']) . '.');
        return $balik->with('sukses', count($baris) . ' baris (' . rp($total) . ') dipasangkan ke SPK ' . fmtSpk((int) $spk['nomor']) . '.');
    }

    private function ambilForm(): array
    {
        $r = $this->request;
        $penyediaBaru = trim((string) $r->getPost('penyedia_baru'));
        $penyediaId = (int) $r->getPost('penyedia_id') ?: null;
        if ($penyediaBaru !== '') {
            $this->db()->table('penyedia')->insert(['sekolah_id' => $this->sid(), 'nama' => $penyediaBaru, 'created_at' => waktuDb(), 'updated_at' => waktuDb()]);
            $penyediaId = (int) $this->db()->insertID();
        }
        $tgl = static fn ($v) => ($v === '' || $v === null) ? null : $v;
        $tanggal = $tgl($r->getPost('tanggal'));
        // Warisan: tgl_mulai kosong = tanggal SPK; penandatangan kosong =
        // ttd_nama master penyedia.
        $ttd = trim((string) $r->getPost('ttd_penyedia')) ?: null;
        if ($ttd === null && $penyediaId !== null) {
            $pen = $this->db()->table('penyedia')->select('ttd_nama')->where(['id' => $penyediaId, 'sekolah_id' => $this->sid()])->get()->getRowArray();
            $ttd = ! empty($pen['ttd_nama']) ? (string) $pen['ttd_nama'] : null;
        }
        $data = [
            'nomor' => (int) $r->getPost('nomor'),
            'tanggal' => $tanggal,
            'tgl_mulai' => $tgl($r->getPost('tgl_mulai')) ?? $tanggal,
            'tgl_selesai' => $tgl($r->getPost('tgl_selesai')),
            'penyedia_id' => $penyediaId,
            'penerima_manual' => trim((string) $r->getPost('penerima_manual')) ?: null,
            'gedung_id' => (int) $r->getPost('gedung_id') ?: null,
            'ttd_penyedia' => $ttd,
            'paket' => trim((string) $r->getPost('paket')) ?: null,
            // Status TIDAK diterima dari POST: status SPK otomatis
            // (statusSpk()); ubah mempertahankan penanda Batal yang ada,
            // SPK baru diisi 'Aktif' di simpan().
        ];
        return $data;
    }

    /** Validasi kepala SPK: urutan tanggal, nomor unik, penerima Masyarakat. */
    private function galatFormSpk(array $data, int $kecualiId): ?string
    {
        if (! empty($data['tanggal']) && ! empty($data['tgl_mulai']) && (string) $data['tgl_mulai'] < (string) $data['tanggal']) {
            return 'Tanggal mulai (' . tgl($data['tgl_mulai']) . ') tidak boleh sebelum tanggal SPK (' . tgl($data['tanggal']) . ').';
        }
        if (! empty($data['tgl_mulai']) && ! empty($data['tgl_selesai']) && (string) $data['tgl_selesai'] < (string) $data['tgl_mulai']) {
            return 'Tanggal selesai (' . tgl($data['tgl_selesai']) . ') tidak boleh sebelum tanggal mulai (' . tgl($data['tgl_mulai']) . ').';
        }
        $dipakai = $this->db()->table('spk')
            ->where(['nomor' => $data['nomor'], 'sekolah_id' => $this->sid(), 'is_deleted' => 0])
            ->where('id <>', $kecualiId)->countAllResults() > 0;
        if ($dipakai) {
            return 'Nomor SPK ' . $data['nomor'] . ' sudah ada.';
        }
        if (! empty($data['penyedia_id']) && empty($data['penerima_manual'])) {
            $pen = $this->db()->table('penyedia')->select('nama')->where(['id' => (int) $data['penyedia_id'], 'sekolah_id' => $this->sid()])->get()->getRowArray();
            if ($pen !== null && (string) $pen['nama'] === 'Masyarakat') {
                return 'SPK untuk penyedia "Masyarakat" wajib mengisi nama penerima (orang yang dibayar) pada kolom Penerima.';
            }
        }
        return null;
    }
}
