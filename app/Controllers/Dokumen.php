<?php

namespace App\Controllers;

class Dokumen extends BaseController
{
    private function hariTanggal(?string $tgl): string
    {
        if (! $tgl) {
            return '……………, tanggal ……………';
        }
        $ts = strtotime($tgl);
        $hari = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
        $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        return $hari[date('l', $ts)] . ', tanggal ' . $this->terbilang((int) date('j', $ts)) . ' bulan '
            . $bulan[(int) date('n', $ts)] . ' tahun ' . $this->terbilang((int) date('Y', $ts))
            . ' (' . date('d/m/Y', $ts) . ')';
    }

    /**
     * Pembuka tanggal ala format resmi 2.6/2.7: "Senin, Tanggal lima
     * Bulan Mei Tahun dua ribu dua puluh enam" (tanpa angka dd/mm/yyyy
     * dalam kurung seperti hariTanggal()).
     */
    private function hariTanggalResmi(?string $tgl): string
    {
        if (! $tgl) {
            return '……………, Tanggal …………… Bulan …………… Tahun ……………';
        }
        $ts = strtotime($tgl);
        $hari = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
        $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        return $hari[date('l', $ts)] . ', Tanggal ' . $this->terbilang((int) date('j', $ts)) . ' Bulan '
            . $bulan[(int) date('n', $ts)] . ' Tahun ' . $this->terbilang((int) date('Y', $ts));
    }

    private function identitas(): array
    {
        return $this->sekolahAktif();
    }

    public function index()
    {
        $db = $this->db();
        $spk = $db->query(
            'SELECT s.id, s.nomor, s.paket, s.tanggal, s.tgl_mulai, s.tgl_selesai, COALESCE(NULLIF(TRIM(s.penerima_manual), ""), p.nama) AS penyedia,
                    (SELECT COUNT(*) FROM spk_detail d WHERE d.spk_id = s.id AND d.is_deleted = 0) AS jumlah_detail,
                    (SELECT COUNT(*) FROM bap_detail bd JOIN bap bp ON bp.id = bd.bap_id AND bp.is_deleted = 0
                      WHERE bp.spk_id = s.id AND bd.is_deleted = 0) AS jumlah_terbap
             FROM spk s
             LEFT JOIN penyedia p ON p.id = s.penyedia_id WHERE s.sekolah_id = ? AND s.is_deleted = 0  ORDER BY s.nomor',
            [$this->sid()]
        )->getResultArray();
        $bap = [];
        $bapById = [];
        $tglSelesaiSpk = array_column($spk, 'tgl_selesai', 'id');
        foreach ($db->table('bap')->where('is_deleted', 0)->get()->getResultArray() as $r) {
            $r['surat'] = $this->nomorSurat('BAP', (int) $r['nomor_urut']);
            // Bawaan tanggal BAP bila belum diisi: tgl_selesai SPK bila di
            // Bulan Terbuka, selain itu tanggal Bulan Terbuka.
            $r['tanggal_bawaan'] = $this->tanggalDokumenBawaan($tglSelesaiSpk[(int) $r['spk_id']] ?? null);
            $bap[$r['spk_id']][] = $r;
            $bapById[(int) $r['id']] = $r;
        }
        $bapItems = [];
        $kolSpek = $this->adaSpesifikasiBap() ? 'bd.spesifikasi' : "'Sesuai' AS spesifikasi";
        foreach ($db->query(
            "SELECT bd.bap_id, bd.id AS bd_id, bd.kondisi, {$kolSpek}, bd.keterangan, d.qty,
                    COALESCE(b.nama, d.nama_manual) AS nama, COALESCE(b.satuan, d.satuan_manual) AS satuan
             FROM bap_detail bd JOIN spk_detail d ON d.id = bd.detail_id
             LEFT JOIN bahan b ON b.id = d.bahan_id WHERE bd.is_deleted = 0 ORDER BY bd.id"
        )->getResultArray() as $r) {
            $bapItems[$r['bap_id']][] = $r;
        }
        $bastPerBap = [];
        $bastUmum = [];
        $bastItems = [];
        foreach ($db->table('bast')->where('is_deleted', 0)->get()->getResultArray() as $r) {
            $r['surat'] = $this->nomorSurat('BAST', (int) $r['nomor_urut']);
            // Tanggal BAP tertaut ditampilkan di form BAST (info baca-saja).
            $r['bap_tanggal'] = ! empty($r['bap_id']) ? ($bapById[(int) $r['bap_id']]['tanggal'] ?? null) : null;
            $r['bap_nomor_urut'] = ! empty($r['bap_id']) ? ($bapById[(int) $r['bap_id']]['nomor_urut'] ?? null) : null;
            // Bawaan tanggal BAST bila belum diisi: tanggal BAP bila di
            // Bulan Terbuka, selain itu tanggal Bulan Terbuka.
            $r['tanggal_bawaan'] = $this->tanggalDokumenBawaan($r['bap_tanggal'] ?: null);
            // Item serah terima (Jumlah diterima + Kondisi) untuk modal Ubah.
            $bastItems[(int) $r['id']] = $this->itemBast((int) $r['id'], (int) $r['spk_id'], ! empty($r['bap_id']) ? (int) $r['bap_id'] : null);
            if (! empty($r['bap_id'])) {
                $bastPerBap[$r['bap_id']][] = $r;
            } else {
                $bastUmum[$r['spk_id']][] = $r;
            }
        }
        return $this->tampil('dokumen/index', [
            'spk' => $spk, 'bap' => $bap, 'bap_items' => $bapItems,
            'bast_per_bap' => $bastPerBap, 'bast_umum' => $bastUmum, 'bast_items' => $bastItems,
            // Opsi select "Pemeriksa Barang" pada modal Ubah BAP.
            'pemeriksa_opsi' => $this->daftarPemeriksa(),
        ] + $this->batasBuku(), 'BAP & BAST — Aplikasi PBJ Sekolah');
    }

    public function bapBuat($spkId)
    {
        $db = $this->db();
        // SPK Batal tidak boleh dibuatkan dokumen turunan baru.
        $statusSpk = $db->table('spk')->select('status')->where(['id' => (int) $spkId, 'sekolah_id' => $this->sid()])->get()->getRowArray()['status'] ?? null;
        if ($statusSpk === 'Batal') {
            return redirect()->to('dokumen')->with('galat', 'SPK ini berstatus Batal — BAP baru tidak bisa dibuat untuk SPK yang dibatalkan.');
        }
        // Aturan ketat: BAP baru hanya bila masih ada rincian SPK yang belum
        // ter-BAP — jumlah item BAP tidak boleh melebihi jumlah rincian SPK.
        $total = (int) $db->query('SELECT COUNT(*) AS j FROM spk_detail WHERE spk_id = ? AND is_deleted = 0', [(int) $spkId])->getRow()->j;
        $terbap = (int) $db->query(
            'SELECT COUNT(*) AS j FROM bap_detail bd JOIN bap bp ON bp.id = bd.bap_id AND bp.is_deleted = 0 WHERE bp.spk_id = ? AND bd.is_deleted = 0',
            [(int) $spkId]
        )->getRow()->j;
        if ($terbap >= $total) {
            if ($this->request->getPost('balik') === 'spk') {
                return redirect()->to('spk/detail/' . (int) $spkId)->with('galat', 'Semua rincian SPK ini sudah ter-BAP (' . $terbap . ' dari ' . $total . ' barang) — BAP baru tidak diperlukan.');
            }
            return redirect()->to('dokumen')->with('galat', 'Semua rincian SPK ini sudah ter-BAP (' . $terbap . ' dari ' . $total . ' barang) — BAP baru tidak diperlukan.');
        }
        $row = $db->query('SELECT MAX(nomor_urut) m FROM bap')->getRow();
        $db->table('bap')->insert([
            'spk_id' => (int) $spkId, 'nomor_urut' => ((int) $row->m) + 1,
            'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $bapId = (int) $db->insertID();
        // BAP berikutnya hanya berisi rincian yang BELUM ter-BAP — menyalin
        // seluruh rincian lagi menggandakan nilai BAP/BAST & sisa invoice.
        $belum = $db->query(
            'SELECT d.id FROM spk_detail d WHERE d.spk_id = ? AND d.is_deleted = 0
             AND d.id NOT IN (SELECT bd.detail_id FROM bap_detail bd JOIN bap bp ON bp.id = bd.bap_id AND bp.is_deleted = 0 WHERE bp.spk_id = ? AND bd.is_deleted = 0)',
            [(int) $spkId, (int) $spkId]
        )->getResultArray();
        foreach ($belum as $d) {
            $db->table('bap_detail')->insert(['bap_id' => $bapId, 'detail_id' => $d['id'], 'kondisi' => 'Cukup']);
        }
        if ($this->request->getPost('balik') === 'spk') {
            return redirect()->to('spk/detail/' . (int) $spkId)->with('sukses', 'BAP dibuat dari rincian SPK — lengkapi tanggal dan kondisi pemeriksaannya di panel BAP & BAST halaman ini.');
        }
        return redirect()->to('dokumen')->with('sukses', 'BAP dibuat dari rincian SPK — lengkapi tanggal dan kondisi pemeriksaan lewat tombol Ubah pada BAP-nya.');
    }

    public function bapUbah($bapId)
    {
        $db = $this->db();
        $bap = $db->table('bap')->where(['id' => (int) $bapId, 'is_deleted' => 0])->get()->getRowArray();
        if (! $bap) {
            return redirect()->to('dokumen')->with('galat', 'BAP tidak ditemukan.');
        }
        $kolSpek = $this->adaSpesifikasiBap() ? 'bd.spesifikasi' : "'Sesuai' AS spesifikasi";
        $items = $db->query(
            "SELECT bd.id AS bd_id, bd.kondisi, {$kolSpek}, bd.keterangan, d.qty,
                    COALESCE(b.nama, d.nama_manual) AS nama, COALESCE(b.satuan, d.satuan_manual) AS satuan
             FROM bap_detail bd JOIN spk_detail d ON d.id = bd.detail_id
             LEFT JOIN bahan b ON b.id = d.bahan_id WHERE bd.bap_id = ? AND bd.is_deleted = 0 ORDER BY bd.id",
            [(int) $bapId]
        )->getResultArray();
        $spk = $db->query('SELECT nomor, tanggal, tgl_mulai, tgl_selesai FROM spk WHERE id = ?', [(int) $bap['spk_id']])->getRowArray();
        return $this->tampil('dokumen/bap_form', [
            'bap' => $bap, 'items' => $items, 'spk' => $spk,
            'tgl_bawaan' => $this->tanggalDokumenBawaan($spk['tgl_selesai'] ?? null),
            // Opsi select "Pemeriksa Barang" pada form mandiri.
            'pemeriksa_opsi' => $this->daftarPemeriksa(),
        ] + $this->batasBuku(), 'BAP ' . $this->nomorSurat('BAP', (int) $bap['nomor_urut']));
    }

    /** Balasan galat simpan BAP/BAST: AJAX -> JSON ok=false; non-AJAX -> kembali dengan flash galat. */
    private function galatDokumen(string $pesan)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['ok' => false, 'pesan' => $pesan]);
        }
        return redirect()->back()->withInput()->with('galat', $pesan);
    }

    /** Nomor urut surat (BAP/BAST) unik per sekolah lewat SPK induknya. */
    private function nomorSuratDipakai(string $tabel, int $nomor, int $kecualiId): bool
    {
        $row = $this->db()->query(
            "SELECT COUNT(*) j FROM {$tabel} x JOIN spk s ON s.id = x.spk_id
             WHERE x.nomor_urut = ? AND s.sekolah_id = ? AND x.id <> ? AND x.is_deleted = 0",
            [$nomor, $this->sid(), $kecualiId]
        )->getRow();
        return (int) $row->j > 0;
    }

    public function bapSimpan($bapId)
    {
        $db = $this->db();
        $bap = $db->table('bap')->where(['id' => (int) $bapId, 'is_deleted' => 0])->get()->getRowArray();
        if (! $bap) {
            return $this->galatDokumen('BAP tidak ditemukan.');
        }
        $nomor = (int) $this->request->getPost('nomor_urut');
        if ($nomor < 1) {
            return $this->galatDokumen('Nomor urut BAP harus diisi.');
        }
        if ($this->nomorSuratDipakai('bap', $nomor, (int) $bapId)) {
            return $this->galatDokumen('Nomor urut BAP ' . $nomor . ' sudah dipakai BAP lain di sekolah ini — nomor surat tidak boleh ganda.');
        }
        $tanggal = (string) ($this->request->getPost('tanggal') ?: '');
        if ($tanggal !== '') {
            $spk = $db->table('spk')->select('tanggal')->where('id', (int) $bap['spk_id'])->get()->getRowArray();
            if (! empty($spk['tanggal']) && $tanggal < (string) $spk['tanggal']) {
                return $this->galatDokumen('Tanggal pemeriksaan BAP (' . tgl($tanggal) . ') tidak boleh sebelum tanggal SPK (' . tgl($spk['tanggal']) . ') — pemeriksaan mengikuti perintah kerjanya.');
            }
        }
        // Pemeriksa Barang: satu orang dipilih dari pemeriksa panitia
        // di Pengaturan; kosong = belum dipilih (cetakan memakai
        // pemeriksa pertama). Nilai di luar daftar ditolak.
        $pemeriksa = trim((string) ($this->request->getPost('pemeriksa_barang') ?? ''));
        if ($pemeriksa !== '' && ! in_array($pemeriksa, $this->daftarPemeriksa(), true)) {
            return $this->galatDokumen('Pemeriksa Barang "' . $pemeriksa . '" tidak ada di daftar pemeriksa panitia — pilih dari Pengaturan (Anggota Pemeriksa 1–3).');
        }
        $ubahBap = [
            'nomor_urut' => $nomor,
            'tanggal' => $tanggal ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($this->adaPemeriksaBap()) {
            $ubahBap['pemeriksa_barang'] = $pemeriksa !== '' ? $pemeriksa : null;
        }
        $db->table('bap')->where('id', (int) $bapId)->update($ubahBap);
        foreach ($this->request->getPost('kondisi') ?? [] as $bdId => $kondisi) {
            $ubah = [
                'kondisi' => $kondisi,
                'keterangan' => ($this->request->getPost('keterangan') ?? [])[$bdId] ?? null,
            ];
            if ($this->adaSpesifikasiBap()) {
                $spek = (string) (($this->request->getPost('spesifikasi') ?? [])[$bdId] ?? 'Sesuai');
                $ubah['spesifikasi'] = in_array($spek, ['Sesuai', 'Belum Sesuai'], true) ? $spek : 'Sesuai';
            }
            $db->table('bap_detail')->where('id', (int) $bdId)->update($ubah);
        }
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['ok' => true, 'pesan' => 'BAP disimpan.']);
        }
        return redirect()->to('dokumen')->with('sukses', 'BAP disimpan.');
    }

    /** BAST dibuat per BAP (aturan 1 BAP = 1 BAST); parameternya id BAP. */
    public function bastBuat($bapId)
    {
        $db = $this->db();
        $bap = $db->table('bap')->where(['id' => (int) $bapId, 'is_deleted' => 0])->get()->getRowArray();
        if (! $bap) {
            return redirect()->to('dokumen')->with('galat', 'BAP tidak ditemukan.');
        }
        if ($db->table('bast')->where(['bap_id' => (int) $bapId, 'is_deleted' => 0])->countAllResults() > 0) {
            if ($this->request->getPost('balik') === 'spk') {
                return redirect()->to('spk/detail/' . (int) $bap['spk_id'])->with('galat', 'BAP ini sudah mempunyai BAST — satu BAP hanya boleh satu BAST.');
            }
            return redirect()->to('dokumen')->with('galat', 'BAP ini sudah mempunyai BAST — satu BAP hanya boleh satu BAST.');
        }
        $row = $db->query('SELECT MAX(nomor_urut) m FROM bast')->getRow();
        $db->table('bast')->insert([
            'spk_id' => (int) $bap['spk_id'], 'bap_id' => (int) $bapId, 'nomor_urut' => ((int) $row->m) + 1,
            'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        if ($this->request->getPost('balik') === 'spk') {
            return redirect()->to('spk/detail/' . (int) $bap['spk_id'])->with('sukses', 'BAST dibuat untuk BAP urut ' . (int) $bap['nomor_urut'] . ' — lengkapi tanggalnya lewat tombol Ubah BAST di panel BAP & BAST halaman ini.');
        }
        return redirect()->to('dokumen')->with('sukses', 'BAST dibuat untuk BAP urut ' . (int) $bap['nomor_urut'] . ' — lengkapi tanggalnya lewat tombol Ubah.');
    }

    public function bastUbah($bastId)
    {
        $db = $this->db();
        $bast = $db->table('bast')->where(['id' => (int) $bastId, 'is_deleted' => 0])->get()->getRowArray();
        if (! $bast) {
            return redirect()->to('dokumen')->with('galat', 'BAST tidak ditemukan.');
        }
        // Tanggal BAP tertaut ditampilkan di form BAST (info baca-saja).
        $bap = ! empty($bast['bap_id'])
            ? $db->table('bap')->where(['id' => (int) $bast['bap_id'], 'is_deleted' => 0])->get()->getRowArray()
            : null;
        return $this->tampil('dokumen/bast_form', [
            'bast' => $bast, 'bap' => $bap,
            'items' => $this->itemBast((int) $bastId, (int) $bast['spk_id'], ! empty($bast['bap_id']) ? (int) $bast['bap_id'] : null),
            'tgl_bawaan' => $this->tanggalDokumenBawaan($bap['tanggal'] ?? null),
        ] + $this->batasBuku(), 'BAST ' . $this->nomorSurat('BAST', (int) $bast['nomor_urut']));
    }

    public function bastSimpan($bastId)
    {
        $db = $this->db();
        $bast = $db->table('bast')->where(['id' => (int) $bastId, 'is_deleted' => 0])->get()->getRowArray();
        if (! $bast) {
            return $this->galatDokumen('BAST tidak ditemukan.');
        }
        $nomor = (int) $this->request->getPost('nomor_urut');
        if ($nomor < 1) {
            return $this->galatDokumen('Nomor urut BAST harus diisi.');
        }
        if ($this->nomorSuratDipakai('bast', $nomor, (int) $bastId)) {
            return $this->galatDokumen('Nomor urut BAST ' . $nomor . ' sudah dipakai BAST lain di sekolah ini — nomor surat tidak boleh ganda.');
        }
        $tanggal = (string) ($this->request->getPost('tanggal') ?: '');
        if ($tanggal !== '' && ! empty($bast['bap_id'])) {
            $bap = $db->table('bap')->select('tanggal')->where('id', (int) $bast['bap_id'])->get()->getRowArray();
            if (! empty($bap['tanggal']) && $tanggal < (string) $bap['tanggal']) {
                return $this->galatDokumen('Tanggal serah terima BAST (' . tgl($tanggal) . ') tidak boleh sebelum tanggal pemeriksaan BAP (' . tgl($bap['tanggal']) . ') — serah terima mengikuti pemeriksaannya.');
            }
        }
        // Item serah terima (Jumlah diterima + Kondisi, format 2.7):
        // divalidasi dulu, lalu upsert per rincian SPK. Murni catatan
        // serah terima — nilai BAST untuk invoice tetap dari bap_detail.
        $itemBastBaru = [];
        if ($this->adaBastDetail()) {
            $kondisiPost = $this->request->getPost('kondisi_bast') ?? [];
            foreach ($this->request->getPost('diterima') ?? [] as $detailId => $qtyDiterima) {
                $detailId = (int) $detailId;
                $milik = (int) $db->query(
                    'SELECT COUNT(*) j FROM spk_detail WHERE id = ? AND spk_id = ? AND is_deleted = 0',
                    [$detailId, (int) $bast['spk_id']]
                )->getRow()->j;
                if ($milik === 0) {
                    continue;
                }
                $qty = (float) str_replace(',', '.', (string) $qtyDiterima);
                if ($qty < 0) {
                    return $this->galatDokumen('Jumlah diterima tidak boleh negatif.');
                }
                $kondisi = (string) ($kondisiPost[$detailId] ?? 'Baik');
                $itemBastBaru[$detailId] = [
                    'qty' => $qty,
                    'kondisi' => in_array($kondisi, ['Baik', 'Rusak'], true) ? $kondisi : 'Baik',
                ];
            }
        }
        $db->table('bast')->where('id', (int) $bastId)->update([
            'nomor_urut' => $nomor,
            'tanggal' => $tanggal ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        foreach ($itemBastBaru as $detailId => $nilai) {
            $ada = $db->table('bast_detail')->where(['bast_id' => (int) $bastId, 'detail_id' => $detailId, 'is_deleted' => 0])->get()->getRowArray();
            if ($ada) {
                $db->table('bast_detail')->where('id', (int) $ada['id'])->update([
                    'qty_diterima' => $nilai['qty'], 'kondisi' => $nilai['kondisi'], 'updated_at' => date('Y-m-d H:i:s'),
                ]);
            } else {
                $db->table('bast_detail')->insert([
                    'bast_id' => (int) $bastId, 'detail_id' => $detailId,
                    'qty_diterima' => $nilai['qty'], 'kondisi' => $nilai['kondisi'],
                    'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['ok' => true, 'pesan' => 'BAST disimpan.']);
        }
        return redirect()->to('dokumen')->with('sukses', 'BAST disimpan.');
    }

    // ---------------- CETAK ----------------

    /**
     * Cetak SPK — dua jenis halaman cetak untuk SPK yang sama (keputusan
     * Wilda 30 Nov 2026, menggantikan dua jenis SPK): bawaan = Cetak
     * untuk Penyedia (bersih: baris bahan tergabung saja, tanpa informasi
     * pekerja/tenaga dan tanpa peruntukan gedung); ?cetak=pengingat =
     * Cetak Pengingat (Internal) yang lengkap dengan peruntukan per
     * pekerjaan/gedung dan kebutuhan tenaga kerja.
     */
    public function cetakSpk($spkId)
    {
        $varian = (string) $this->request->getGet('cetak') === 'pengingat' ? 'pengingat' : 'penyedia';
        return $this->renderCetakSpk((int) $spkId, $varian);
    }

    private function renderCetakSpk(int $spkId, string $varian)
    {
        $db = $this->db();
        $s = $db->query('SELECT s.*, COALESCE(NULLIF(TRIM(s.penerima_manual), ""), p.nama) AS penyedia, p.alamat AS penyedia_alamat, COALESCE(NULLIF(TRIM(s.ttd_penyedia), ""), NULLIF(TRIM(s.penerima_manual), "")) AS ttd_penyedia FROM spk s LEFT JOIN penyedia p ON p.id = s.penyedia_id WHERE s.id = ? AND s.is_deleted = 0', [(int) $spkId])->getRowArray();
        if (! $s) {
            return redirect()->to('dokumen')->with('galat', 'SPK tidak ditemukan.');
        }
        $detail = $db->query(
            'SELECT d.id AS detail_id, COALESCE(b.nama, d.nama_manual) AS nama, COALESCE(b.satuan, d.satuan_manual) AS satuan, d.qty, d.harga, d.pajak, d.qty*d.harga AS total,
                    gd.nama AS gedung_rincian
             FROM spk_detail d LEFT JOIN bahan b ON b.id = d.bahan_id
             LEFT JOIN gedung gd ON gd.id = COALESCE(d.gedung_id, (SELECT s2.gedung_id FROM spk s2 WHERE s2.id = d.spk_id))
             WHERE d.spk_id = ? AND d.is_deleted = 0 ORDER BY COALESCE(d.gedung_id, (SELECT s2.gedung_id FROM spk s2 WHERE s2.id = d.spk_id)), d.id',
            [(int) $spkId]
        )->getResultArray();
        $total = array_sum(array_column($detail, 'total'));
        // PPN terkandung di harga rincian (harga toko sudah termasuk PPN;
        // rumus sama dengan ppnSpkMap) — untuk baris PPN pada Cetak Penyedia
        // format resmi 2.5. Total Pembayaran tetap = $total (tidak berubah).
        $ppnTotal = 0.0;
        foreach ($detail as $d) {
            if ((int) ($d['pajak'] ?? 0) === 1) {
                $ppnTotal += round(0.11 * (float) $d['qty'] * (float) $d['harga'] / 1.11);
            }
        }
        $tenaga = [];
        try {
            $tenaga = $db->table('spk_tenaga')->where(['spk_id' => (int) $spkId, 'is_deleted' => 0])->orderBy('id')->get()->getResultArray();
        } catch (\Throwable $e) {
            // tabel spk_tenaga belum dimigrasi
        }
        // Peruntukan per pekerjaan/gedung — hanya dicetak pada varian Pengingat.
        $peruntukan = [];
        try {
            foreach ($db->query(
                'SELECT pu.detail_id, pu.qty, p.nama AS pekerjaan, gd.nama AS gedung
                 FROM spk_detail_peruntukan pu
                 JOIN spk_detail d ON d.id = pu.detail_id AND d.spk_id = ? AND d.is_deleted = 0
                 LEFT JOIN pekerjaan p ON p.id = pu.pekerjaan_id
                 LEFT JOIN gedung gd ON gd.id = COALESCE(pu.gedung_id, p.gedung_id)
                 WHERE pu.sekolah_id = ? AND pu.is_deleted = 0 ORDER BY pu.id',
                [(int) $spkId, $this->sid()]
            )->getResultArray() as $pu) {
                $peruntukan[(int) $pu['detail_id']][] = $pu;
            }
        } catch (\Throwable $e) {
            // tabel spk_detail_peruntukan belum dimigrasi (000035)
        }
        return view('cetak/spk', [
            'idn' => $this->identitas(), 's' => $s, 'detail' => $detail,
            'varian_cetak' => $varian, 'peruntukan' => $peruntukan,
            'total' => $total, 'terbilang' => $this->terbilang($total),
            'nomor' => $this->nomorSurat('SPK', (int) $s['nomor']),
            'hariTanggal' => $this->hariTanggal($s['tanggal']),
            'tenaga' => $tenaga,
            // Format resmi 2.5 (Cetak Penyedia): PPN terkandung di harga
            // rincian; Tanggal Negosiasi tidak punya sumber data (tabel
            // negosiasi hanya menyimpan harga, tanpa kolom tanggal) → "—".
            'ppnTotal' => $ppnTotal, 'tanggalNegosiasi' => null,
        ]);
    }

    public function cetakBap($bapId)
    {
        $db = $this->db();
        $bap = $db->table('bap')->where(['id' => (int) $bapId, 'is_deleted' => 0])->get()->getRowArray();
        if (! $bap) {
            return redirect()->to('dokumen')->with('galat', 'BAP tidak ditemukan.');
        }
        $s = $db->query('SELECT s.*, COALESCE(NULLIF(TRIM(s.penerima_manual), ""), p.nama) AS penyedia, COALESCE(NULLIF(TRIM(s.ttd_penyedia), ""), NULLIF(TRIM(s.penerima_manual), "")) AS ttd_penyedia FROM spk s LEFT JOIN penyedia p ON p.id = s.penyedia_id WHERE s.id = ? AND s.is_deleted = 0', [(int) $bap['spk_id']])->getRowArray();
        $kolSpek = $this->adaSpesifikasiBap() ? 'bd.spesifikasi' : "'Sesuai' AS spesifikasi";
        $items = $db->query(
            "SELECT bd.kondisi, {$kolSpek}, bd.keterangan, d.qty, COALESCE(b.nama, d.nama_manual) AS nama, COALESCE(b.satuan, d.satuan_manual) AS satuan
             FROM bap_detail bd JOIN spk_detail d ON d.id = bd.detail_id
             LEFT JOIN bahan b ON b.id = d.bahan_id WHERE bd.bap_id = ? AND bd.is_deleted = 0 ORDER BY bd.id",
            [(int) $bapId]
        )->getResultArray();
        return view('cetak/bap', [
            'idn' => $this->identitas(), 'bap' => $bap, 's' => $s, 'items' => $items,
            // Satu Pemeriksa Barang terpilih pada BAP ini (bawaan:
            // pemeriksa pertama dari Pengaturan).
            'pemeriksa' => $this->pemeriksaBap($bap),
            'nomor' => $this->nomorSurat('BAP', (int) $bap['nomor_urut']),
            'nomorSpk' => $this->nomorSurat('SPK', (int) $s['nomor']),
            'hariTanggal' => $this->hariTanggal($bap['tanggal']),
            'hariTanggalResmi' => $this->hariTanggalResmi($bap['tanggal']),
        ]);
    }

    public function cetakBast($bastId)
    {
        $db = $this->db();
        $bast = $db->table('bast')->where('id', (int) $bastId)->get()->getRowArray();
        if (! $bast) {
            return redirect()->to('dokumen')->with('galat', 'BAST tidak ditemukan.');
        }
        $s = $db->query('SELECT s.*, COALESCE(NULLIF(TRIM(s.penerima_manual), ""), p.nama) AS penyedia, p.alamat AS penyedia_alamat, COALESCE(NULLIF(TRIM(s.ttd_penyedia), ""), NULLIF(TRIM(s.penerima_manual), "")) AS ttd_penyedia FROM spk s LEFT JOIN penyedia p ON p.id = s.penyedia_id WHERE s.id = ? AND s.is_deleted = 0', [(int) $bast['spk_id']])->getRowArray();
        $items = $this->itemBast((int) $bastId, (int) $bast['spk_id'], ! empty($bast['bap_id']) ? (int) $bast['bap_id'] : null);
        // Pemeriksa Barang pada BAST mengikuti pilihan pada BAP
        // tertautnya; BAST lama tanpa BAP memakai pemeriksa pertama.
        $bapTertaut = ! empty($bast['bap_id'])
            ? $db->table('bap')->where(['id' => (int) $bast['bap_id'], 'is_deleted' => 0])->get()->getRowArray()
            : null;
        return view('cetak/bast', [
            'idn' => $this->identitas(), 'bast' => $bast, 's' => $s, 'items' => $items,
            'pemeriksa' => $this->pemeriksaBap($bapTertaut ?: null),
            'nomor' => $this->nomorSurat('BAST', (int) $bast['nomor_urut']),
            'nomorSpk' => $this->nomorSurat('SPK', (int) $s['nomor']),
            'hariTanggal' => $this->hariTanggal($bast['tanggal']),
            'hariTanggalResmi' => $this->hariTanggalResmi($bast['tanggal']),
        ]);
    }

    /**
     * Cetak SPJ Lengkap (Ide A): SPK + BAP + BAST + Invoice SPK ini dalam
     * satu berkas siap cetak, tiap dokumen mulai di halaman baru. Dokumen
     * yang belum ada dilewati.
     */
    public function cetakSpj($spkId)
    {
        $db = $this->db();
        $s = $db->table('spk')->where(['id' => (int) $spkId, 'is_deleted' => 0])->get()->getRowArray();
        if (! $s || (int) $s['sekolah_id'] !== $this->sid()) {
            return redirect()->to('dokumen')->with('galat', 'SPK tidak ditemukan di sekolah aktif.');
        }
        $ambilIsi = static function ($html): string {
            if (! is_string($html)) {
                return '';
            }
            if (preg_match('/<body>(.*)<\/body>/s', $html, $m)) {
                $html = $m[1];
            }
            return (string) preg_replace('/<div class="takcetak">.*?<\/div>/s', '', $html);
        };
        $lembar = [];
        $lembar[] = $ambilIsi($this->renderCetakSpk((int) $spkId, 'penyedia'));
        $bap = $db->query('SELECT * FROM bap WHERE spk_id = ? AND is_deleted = 0 ORDER BY nomor_urut LIMIT 1', [(int) $spkId])->getRowArray();
        if ($bap) {
            $lembar[] = $ambilIsi($this->cetakBap((int) $bap['id']));
            $bast = $db->query('SELECT * FROM bast WHERE bap_id = ? AND is_deleted = 0 ORDER BY nomor_urut LIMIT 1', [(int) $bap['id']])->getRowArray();
            if ($bast) {
                $lembar[] = $ambilIsi($this->cetakBast((int) $bast['id']));
            }
        }
        $inv = $db->query('SELECT * FROM invoice WHERE spk_id = ? AND is_deleted = 0 ORDER BY nomor_urut LIMIT 1', [(int) $spkId])->getRowArray();
        if ($inv) {
            // Data sama seperti Invoice::cetak.
            $i = $db->query(
                'SELECT i.*, s.nomor AS spk_nomor, s.tanggal AS spk_tanggal, s.paket, COALESCE(NULLIF(TRIM(s.ttd_penyedia), ""), NULLIF(TRIM(s.penerima_manual), "")) AS ttd_penyedia,
                        COALESCE(NULLIF(TRIM(s.penerima_manual), ""), p.nama) AS penyedia, p.alamat AS penyedia_alamat
                 FROM invoice i JOIN spk s ON s.id = i.spk_id
                 LEFT JOIN penyedia p ON p.id = s.penyedia_id WHERE i.id = ? AND s.sekolah_id = ? AND i.is_deleted = 0 AND s.is_deleted = 0',
                [(int) $inv['id'], $this->sid()]
            )->getRowArray();
            if ($i) {
                $detailInv = $db->query(
                    'SELECT COALESCE(b.nama, d.nama_manual) AS nama, COALESCE(b.satuan, d.satuan_manual) AS satuan,
                            d.qty, d.harga, d.qty*d.harga AS total
                     FROM spk_detail d LEFT JOIN bahan b ON b.id = d.bahan_id WHERE d.spk_id = ? AND d.is_deleted = 0 ORDER BY d.id',
                    [(int) $spkId]
                )->getResultArray();
                $lembar[] = $ambilIsi(view('cetak/invoice', [
                    'idn' => $this->sekolahAktif(), 'i' => $i, 'detail' => $detailInv,
                    'pajak' => $this->pajakPembelian((float) $i['nilai'], $this->ppnInvoice($this->ppnSpkMap(), (int) $spkId, (float) $i['nilai'])),
                    'totalSpk' => array_sum(array_column($detailInv, 'total')),
                    'terbilang' => $this->terbilang($i['nilai']),
                    'nomor' => $this->nomorSurat('INV', (int) $i['nomor_urut']),
                    'nomorSpk' => $this->nomorSurat('SPK', (int) $i['spk_nomor']),
                ]));
            }
        }
        $lembar = array_values(array_filter($lembar, static fn ($x) => trim((string) $x) !== ''));
        return view('cetak/spj', ['lembar' => $lembar, 'nomorSpk' => $this->nomorSurat('SPK', (int) $s['nomor'])]);
    }

    /**
     * BAST Aset per gedung (format dokumen Juknis): serah terima aset
     * hasil pembangunan — untuk satuan pendidikan negeri disampaikan
     * kepada Dinas Pendidikan, untuk swasta kepada penyelenggara
     * (yayasan). Berbeda dari BAST Pekerjaan yang disampaikan ke PPK.
     */
    public function cetakBastAset($gedungId)
    {
        $g = null;
        foreach ($this->semuaGedung() as $row) {
            if ((int) $row['id'] === (int) $gedungId) {
                $g = $row;
                break;
            }
        }
        if (! $g) {
            return redirect()->to('lpj')->with('galat', 'Gedung tidak ditemukan di sekolah aktif.');
        }
        return view('cetak/bast_aset', [
            'idn' => $this->identitas(), 'g' => $g,
            'hariTanggal' => $this->hariTanggal(date('Y-m-d')),
        ]);
    }

    /** Papan Nama Kegiatan (format dokumen Juknis) dari identitas sekolah. */
    public function cetakPapanNama()
    {
        return view('cetak/papan_nama', ['idn' => $this->identitas()]);
    }
}
