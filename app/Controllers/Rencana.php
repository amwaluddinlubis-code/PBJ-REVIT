<?php

namespace App\Controllers;

/**
 * Rencana Belanja: turunan kebutuhan bahan & upah dari BOQ/AHSP.
 * Dari sini panitia membuat SPK berisi bahan yang dipilih — rencana belanja
 * bukan daftar bebas, melainkan kebutuhan pekerjaan yang belum terpenuhi.
 */
class Rencana extends BaseController
{
    public function index()
    {
        $db = $this->db();
        $gedungFilter = (int) ($this->request->getGet('gedung') ?? 0);
        if ($gedungFilter > 0 && $this->ambilGedung($gedungFilter) === null) {
            $gedungFilter = 0;
        }
        $hari = max(1, (int) ($this->request->getGet('hari') ?? 6));

        // Langkah 1: daftar pekerjaan (per gedung atau gabungan semua gedung).
        $realisasi = [];
        foreach ($db->query(
            'SELECT r.pekerjaan_id, SUM(r.volume) v FROM realisasi r JOIN pekerjaan p ON p.id = r.pekerjaan_id
             JOIN gedung g ON g.id = p.gedung_id WHERE g.sekolah_id = ? AND r.is_deleted = 0 GROUP BY r.pekerjaan_id',
            [$this->sid()]
        )->getResultArray() as $r) {
            $realisasi[(int) $r['pekerjaan_id']] = (float) $r['v'];
        }
        $sqlPek = 'SELECT p.id, p.nama, p.bab, p.satuan, COALESCE(p.volume_revisi, p.volume) AS volume_berjalan,
                          g.id AS gedung_id, g.nama AS gedung_nama,
                          COALESCE(a.kode, p.kode_analisa) AS kode_analisa, a.nama AS nama_analisa
                   FROM pekerjaan p JOIN gedung g ON g.id = p.gedung_id
                   LEFT JOIN analisa a ON (a.id = p.analisa_id OR (p.analisa_id IS NULL AND a.kode = p.kode_analisa AND a.sekolah_id = g.sekolah_id)) AND a.is_deleted = 0
                   WHERE g.sekolah_id = ? AND p.is_deleted = 0 AND g.is_deleted = 0';
        $bindPek = [$this->sid()];
        if ($gedungFilter > 0) {
            $sqlPek .= ' AND g.id = ?';
            $bindPek[] = $gedungFilter;
        }
        $sqlPek .= ' ORDER BY g.urutan, g.id, p.urutan, p.id';
        $daftarPekerjaan = [];
        foreach ($db->query($sqlPek, $bindPek)->getResultArray() as $p) {
            $p['realisasi'] = $realisasi[(int) $p['id']] ?? 0.0;
            $p['sisa_volume'] = max(0, (float) $p['volume_berjalan'] - $p['realisasi']);
            // Langkah 1 hanya boleh memilih pekerjaan yang sisa
            // volumenya masih > 5% volume berjalan; yang realisasinya
            // sudah >= 95% dianggap selesai — tidak bisa dicentang dan
            // diurutkan ke belakang (keputusan AMWAL 25 Des 2026).
            $vb = (float) $p['volume_berjalan'];
            $p['persen_realisasi'] = $vb > 0 ? min(100.0, $p['realisasi'] / $vb * 100) : 100.0;
            $p['bisa_dipilih'] = $vb > 0 && $p['sisa_volume'] * 100 > $vb * 5 + 1e-9;
            $daftarPekerjaan[(int) $p['id']] = $p;
        }
        // Yang bisa dipilih di depan (urutan dokumen dipertahankan),
        // yang sudah >= 95% di belakang.
        uasort($daftarPekerjaan, static fn ($a, $b) => ($b['bisa_dipilih'] ? 1 : 0) <=> ($a['bisa_dipilih'] ? 1 : 0));

        // Pilihan pengguna: pekerjaan tercentang + volume rencana per pekerjaan.
        $pilihanIds = array_values(array_filter(array_map('intval', (array) $this->request->getGet('pilih_pekerjaan')), static fn ($i) => $i > 0));
        $volPost = (array) $this->request->getGet('vol');
        $volRencana = [];
        foreach ($pilihanIds as $pid) {
            // Penjaga server: pekerjaan >= 95% tidak ikut dihitung
            // walau tautan GET lama/manipulasi masih mencentangnya.
            if (! isset($daftarPekerjaan[$pid]) || ! $daftarPekerjaan[$pid]['bisa_dipilih']) {
                continue;
            }
            $v = isset($volPost[$pid]) ? desimalIndo($volPost[$pid]) : $daftarPekerjaan[$pid]['sisa_volume'];
            $volRencana[$pid] = max(0, $v);
        }
        $sudahHitung = $this->request->getGet('hitung') !== null && $volRencana !== [];

        $hasil = null;
        if ($sudahHitung) {
            $hasil = $this->hitungPilihan($volRencana, $daftarPekerjaan, $hari);
        }

        $sekolah = $this->sekolahAktif();
        $anggaran = (float) ($sekolah['total_anggaran'] ?? 0);
        $terbayar = $this->totalBelanja();

        return $this->tampil('rencana/index', [
            'daftar_pekerjaan' => array_values($daftarPekerjaan),
            'vol_rencana' => $volRencana, 'pilihan_ids' => array_keys($volRencana),
            'hasil' => $hasil, 'hari_kerja' => $hari,
            'gedung_filter' => $gedungFilter,
            'anggaran' => $anggaran, 'terbayar' => $terbayar,
            'sisa_pagu' => $anggaran > 0 ? $anggaran - $terbayar : null,
            'penyedia' => $db->table('penyedia')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->orderBy('nama')->get()->getResultArray(),
        ], 'Rencana Belanja — Aplikasi PBJ Sekolah');
    }

    /**
     * Langkah 2–4 dari pilihan pekerjaan: analisa terpakai, kebutuhan bahan
     * bersih (kotor dari volume rencana − sudah dipesan di SPK), dan kebutuhan
     * tenaga (OH + perkiraan jumlah pekerja dari target hari kerja).
     */
    protected function hitungPilihan(array $volRencana, array $daftarPekerjaan, int $hari): array
    {
        $db = $this->db();
        $ids = array_keys($volRencana);
        $in = implode(',', array_map('intval', $ids));
        $joinA = 'JOIN analisa a ON (a.id = p.analisa_id OR (p.analisa_id IS NULL AND a.kode = p.kode_analisa AND a.sekolah_id = ?))';

        // Langkah 2: analisa yang dipakai pekerjaan terpilih.
        $analisa = [];
        foreach ($db->query(
            "SELECT a.id, a.kode, a.nama, a.satuan, p.id AS pid FROM pekerjaan p {$joinA}
             WHERE p.id IN ({$in}) AND p.is_deleted = 0 AND a.is_deleted = 0",
            [$this->sid()]
        )->getResultArray() as $r) {
            $aid = (int) $r['id'];
            if (! isset($analisa[$aid])) {
                $analisa[$aid] = $r + ['volume' => 0.0, 'pekerjaan' => 0];
            }
            $analisa[$aid]['volume'] += $volRencana[(int) $r['pid']] ?? 0;
            $analisa[$aid]['pekerjaan']++;
        }
        foreach ($analisa as &$a) {
            $a['harga'] = (float) ($this->hargaAhspId((int) $a['id'], $this->sid()) ?? 0);
            $a['nilai'] = $a['volume'] * $a['harga'];
        }
        unset($a);
        $analisa = array_values($analisa);
        usort($analisa, static fn ($x, $y) => $y['nilai'] <=> $x['nilai']);

        // Langkah 3: kebutuhan bahan dari volume rencana x koefisien.
        $gabung = [];
        foreach ($db->query(
            "SELECT p.id AS pid, b.id AS bahan_id, b.kode, b.nama, b.satuan, ak.satuan AS satuan_komponen,
                    SUM(ak.koefisien) AS koef_total
             FROM pekerjaan p {$joinA}
             JOIN analisa_komponen ak ON ak.analisa_id = a.id AND ak.jenis = 'bahan' AND ak.bahan_id IS NOT NULL
             JOIN bahan b ON b.id = ak.bahan_id
             WHERE p.id IN ({$in}) AND p.is_deleted = 0 AND a.is_deleted = 0 AND ak.is_deleted = 0 AND b.is_deleted = 0
             GROUP BY p.id, b.id, b.kode, b.nama, b.satuan, ak.satuan",
            [$this->sid()]
        )->getResultArray() as $r) {
            $id = (int) $r['bahan_id'];
            if (! isset($gabung[$id])) {
                $gabung[$id] = $r + ['qty_butuh' => 0.0, 'dikonversi' => false, 'satuan_beda' => false, 'per_pekerjaan' => []];
            }
            $faktor = $this->faktorSatuan($r['satuan_komponen'] ?? null, $r);
            // Kontribusi per pekerjaan dipertahankan untuk peruntukan SPK.
            $kontrib = ($volRencana[(int) $r['pid']] ?? 0) * (float) $r['koef_total'] * $faktor;
            $gabung[$id]['qty_butuh'] += $kontrib;
            $gabung[$id]['per_pekerjaan'][(int) $r['pid']] = ($gabung[$id]['per_pekerjaan'][(int) $r['pid']] ?? 0.0) + $kontrib;
            if ($faktor !== 1.0) {
                $gabung[$id]['dikonversi'] = true;
            } elseif (mb_strtolower(trim((string) ($r['satuan_komponen'] ?? ''))) !== ''
                && mb_strtolower(trim((string) ($r['satuan_komponen'] ?? ''))) !== mb_strtolower(trim((string) $r['satuan']))) {
                $gabung[$id]['satuan_beda'] = true;
            }
        }
        $takTertaut = [];
        foreach ($db->query(
            "SELECT ak.nama, p.id AS pid, SUM(ak.koefisien) AS koef_total
             FROM pekerjaan p {$joinA}
             JOIN analisa_komponen ak ON ak.analisa_id = a.id AND ak.jenis = 'bahan' AND ak.bahan_id IS NULL
             WHERE p.id IN ({$in}) AND p.is_deleted = 0 AND a.is_deleted = 0 AND ak.is_deleted = 0
             GROUP BY ak.nama, p.id",
            [$this->sid()]
        )->getResultArray() as $r) {
            $takTertaut[$r['nama']] = ($takTertaut[$r['nama']] ?? 0) + ($volRencana[(int) $r['pid']] ?? 0) * (float) $r['koef_total'];
        }
        arsort($takTertaut);

        $dipesan = [];
        foreach ($db->query(
            'SELECT d.bahan_id, SUM(d.qty) q FROM spk_detail d JOIN spk s ON s.id = d.spk_id AND s.is_deleted = 0
             WHERE s.sekolah_id = ? AND d.bahan_id IS NOT NULL AND d.is_deleted = 0  GROUP BY d.bahan_id',
            [$this->sid()]
        )->getResultArray() as $r) {
            $dipesan[(int) $r['bahan_id']] = (float) $r['q'];
        }
        $asalBahan = [];
        foreach ($db->query(
            'SELECT ak.bahan_id, COUNT(*) AS komponen, COUNT(DISTINCT ak.analisa_id) AS analisa, MIN(ak.analisa_id) AS analisa_pertama
             FROM analisa_komponen ak JOIN analisa a ON a.id = ak.analisa_id
             WHERE a.sekolah_id = ? AND ak.jenis = ? AND ak.bahan_id IS NOT NULL AND ak.is_deleted = 0 AND a.is_deleted = 0
             GROUP BY ak.bahan_id',
            [$this->sid(), 'bahan']
        )->getResultArray() as $r) {
            $asalBahan[(int) $r['bahan_id']] = $r;
        }
        $tertaut = array_values($gabung);
        usort($tertaut, static fn ($x, $y) => $y['qty_butuh'] <=> $x['qty_butuh']);
        foreach ($tertaut as &$b) {
            $b['harga'] = $this->hargaAcuan((int) $b['bahan_id']);
            $b['dipesan'] = $dipesan[(int) $b['bahan_id']] ?? 0;
            $b['sisa'] = max(0, (float) $b['qty_butuh'] - $b['dipesan']);
            $asal = $asalBahan[(int) $b['bahan_id']] ?? null;
            $b['komponen_dari'] = (int) ($asal['komponen'] ?? 0);
            $b['analisa_dari'] = (int) ($asal['analisa'] ?? 0);
            $b['analisa_pertama'] = (int) ($asal['analisa_pertama'] ?? 0);
        }
        unset($b);

        // Langkah 4: kebutuhan tenaga dari pekerjaan terpilih.
        $upah = $this->upahPilihan($volRencana, $hari);

        return [
            'analisa' => $analisa,
            'kebutuhan' => ['tertaut' => $tertaut, 'tak_tertaut' => $takTertaut],
            'upah' => $upah,
            'jumlah_pekerjaan' => count($volRencana),
        ];
    }

    /**
     * Hapus bahan dari rencana belanja: komponen bahan ini di semua analisa
     * sekolah dihapus lunak (sumber kebutuhan memang dari Analisa), sehingga
     * bahan hilang dari kebutuhan semua gedung. SPK yang sudah terlanjur
     * memakai bahan ini tidak berubah. Dapat dipulihkan dari Sampah.
     */
    public function hapusBahan($id)
    {
        $db = $this->db();
        $bahan = $db->table('bahan')->where(['id' => (int) $id, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
        if ($bahan === null) {
            return redirect()->to(base_url('rencana-belanja'))->with('galat', 'Bahan tidak ditemukan.');
        }
        $baris = $db->query(
            'SELECT ak.id, ak.analisa_id FROM analisa_komponen ak JOIN analisa a ON a.id = ak.analisa_id
             WHERE a.sekolah_id = ? AND ak.jenis = ? AND ak.bahan_id = ? AND ak.is_deleted = 0 AND a.is_deleted = 0',
            [$this->sid(), 'bahan', (int) $id]
        )->getResultArray();
        if ($baris === []) {
            return redirect()->to(base_url('rencana-belanja'))->with('galat', 'Bahan ini sudah tidak memiliki komponen aktif di Analisa.');
        }
        $jmlAnalisa = count(array_unique(array_column($baris, 'analisa_id')));
        $db->table('analisa_komponen')->whereIn('id', array_map('intval', array_column($baris, 'id')))
            ->update(['is_deleted' => 1, 'deleted_at' => waktuDb()]);
        $diSpk = (int) $db->table('spk_detail')->where(['bahan_id' => (int) $id, 'is_deleted' => 0])->countAllResults();
        $pesan = 'Bahan ' . $bahan['nama'] . ' dihapus dari rencana: ' . count($baris) . ' komponen di ' . $jmlAnalisa . ' analisa dihapus dari Analisa (dapat dipulihkan lewat Pemeliharaan Database, menu Sampah). Bahan ini hilang dari kebutuhan semua gedung.';
        if ($diSpk > 0) {
            $pesan .= ' Catatan: bahan ini sudah tercantum di ' . $diSpk . ' baris SPK — SPK tersebut tidak berubah.';
        }
        return redirect()->to(base_url('rencana-belanja'))->with('sukses', $pesan);
    }

    /** Buat SPK baru berisi bahan-bahan terpilih dari rencana belanja. */
    /**
     * Kebutuhan tenaga (OH per jenis kanonik Pekerja/Tukang) dari pekerjaan
     * terpilih: volume rencana x koefisien komponen upah analisanya.
     * Dipakai Langkah 4 halaman Rencana dan pengisian otomatis catatan
     * tenaga kerja SPK saat dibuat dari rencana belanja.
     */
    private function upahPilihan(array $volRencana, int $hari): array
    {
        if ($volRencana === []) {
            return [];
        }
        $db = $this->db();
        $in = implode(',', array_map('intval', array_keys($volRencana)));
        $joinA = 'JOIN analisa a ON (a.id = p.analisa_id OR (p.analisa_id IS NULL AND a.kode = p.kode_analisa AND a.sekolah_id = ?))';
        $upah = [];
        foreach ($db->query(
            "SELECT p.id AS pid, ak.nama AS jenis, SUM(ak.koefisien) AS koef_total,
                    COALESCE(MAX(um.tarif), MAX(umn.tarif), MAX(ak.tarif), 0) AS tarif
             FROM pekerjaan p {$joinA}
             JOIN analisa_komponen ak ON ak.analisa_id = a.id AND ak.jenis = 'upah'
             LEFT JOIN upah_master um ON um.id = ak.upah_id AND um.is_deleted = 0
             LEFT JOIN upah_master umn ON ak.upah_id IS NULL AND umn.sekolah_id = a.sekolah_id AND umn.jenis = ak.nama AND umn.is_deleted = 0
             WHERE p.id IN ({$in}) AND p.is_deleted = 0 AND a.is_deleted = 0 AND ak.is_deleted = 0
               AND NOT EXISTS (SELECT 1 FROM upah_master umh WHERE umh.is_deleted = 1
                     AND (umh.id = ak.upah_id OR (ak.upah_id IS NULL AND umh.sekolah_id = a.sekolah_id AND umh.jenis = ak.nama)))
             GROUP BY p.id, ak.nama",
            [$this->sid()]
        )->getResultArray() as $r) {
            $j = $r['jenis'];
            if (! isset($upah[$j])) {
                $upah[$j] = ['jenis' => $j, 'orang_hari' => 0.0, 'tarif' => (float) $r['tarif']];
            }
            $upah[$j]['orang_hari'] += ($volRencana[(int) $r['pid']] ?? 0) * (float) $r['koef_total'];
            $upah[$j]['tarif'] = max($upah[$j]['tarif'], (float) $r['tarif']);
        }
        $upah = array_values($upah);
        usort($upah, static fn ($x, $y) => $y['orang_hari'] <=> $x['orang_hari']);
        foreach ($upah as &$u) {
            $u['jumlah_pekerja'] = (int) ceil($u['orang_hari'] / max(1, $hari));
            $u['nilai'] = $u['orang_hari'] * $u['tarif'];
        }
        unset($u);
        return $upah;
    }

    /**
     * Buat SPK dari pilihan Rencana Belanja: satu SPK per penyedia
     * terpilih per baris bahan (bahan sejenis tergabung satu baris per
     * SPK). Peruntukan per pekerjaan ditulis otomatis ke setiap SPK
     * menurut qty bahan pada SPK itu; catatan tenaga dari Langkah 4
     * hanya ke SPK pertama agar tidak dobel (keputusan Wilda 30 Nov 2026).
     */
    public function buatSpk()
    {
        $db = $this->db();
        $pilihan = (array) $this->request->getPost('pilih');
        $qtyPost = (array) $this->request->getPost('qty');
        $penyediaPost = (array) $this->request->getPost('penyedia');
        $gedungId = (int) $this->request->getPost('gedung_id') ?: null;
        if ($gedungId !== null && $this->ambilGedung($gedungId) === null) {
            $gedungId = null;
        }
        $penyediaSah = [];
        foreach ($db->table('penyedia')->select('id, nama')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getResultArray() as $p) {
            $penyediaSah[(int) $p['id']] = (string) $p['nama'];
        }
        $baris = [];
        foreach ($pilihan as $bahanId) {
            $bahanId = (int) $bahanId;
            $qty = desimalIndo(($qtyPost[$bahanId] ?? 0));
            $b = $db->table('bahan')->where(['id' => $bahanId, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
            if ($b !== null && $qty > 0) {
                $pid = (int) ($penyediaPost[$bahanId] ?? 0);
                $baris[] = [
                    'bahan' => $b, 'qty' => $qty, 'harga' => $this->hargaAcuan($bahanId),
                    'penyedia_id' => isset($penyediaSah[$pid]) ? $pid : null,
                ];
            }
        }
        if ($baris === []) {
            return redirect()->to('/rencana-belanja')->with('galat', 'Centang minimal satu bahan dengan jumlah rencana lebih dari 0.');
        }
        // Pekerjaan terpilih Langkah 1 (kerja[pid]=volume + hari): sumber
        // peruntukan per pekerjaan dan catatan tenaga SPK pertama.
        $volKerja = [];
        foreach ((array) $this->request->getPost('kerja') as $pid => $v) {
            $pid = (int) $pid;
            $v = desimalIndo($v);
            if ($pid > 0 && $v > 0) {
                $volKerja[$pid] = $v;
            }
        }
        $gedungPekerjaan = [];
        if ($volKerja !== []) {
            foreach ($db->query(
                'SELECT p.id, p.gedung_id FROM pekerjaan p JOIN gedung g ON g.id = p.gedung_id WHERE g.sekolah_id = ? AND p.is_deleted = 0 AND g.is_deleted = 0',
                [$this->sid()]
            )->getResultArray() as $p) {
                $gedungPekerjaan[(int) $p['id']] = (int) $p['gedung_id'];
            }
            $volKerja = array_intersect_key($volKerja, $gedungPekerjaan);
        }
        $hari = max(1, (int) ($this->request->getPost('hari') ?: 6));
        $kontribusi = [];
        $upah = [];
        if ($volKerja !== []) {
            $hasil = $this->hitungPilihan($volKerja, [], $hari);
            foreach ($hasil['kebutuhan']['tertaut'] as $kb) {
                foreach (($kb['per_pekerjaan'] ?? []) as $pidPek => $kotor) {
                    $kontribusi[(int) $kb['bahan_id']][(int) $pidPek] = ['gedung_id' => $gedungPekerjaan[(int) $pidPek] ?? $gedungId, 'kotor' => (float) $kotor];
                }
            }
            $upah = $hasil['upah'];
        }
        $paketDasar = 'Rencana belanja dari kebutuhan' . ($gedungId !== null ? ' — ' . ($this->ambilGedung($gedungId)['nama'] ?? '') : '');
        $dibuat = [];
        $db->transStart();
        // Satu SPK per penyedia terpilih (tanpa penyedia = satu kelompok).
        // Peruntukan per pekerjaan ditulis ke setiap SPK menurut qty
        // bahan pada SPK itu; catatan tenaga hanya ke SPK pertama.
        $perPenyedia = $this->kelompokSpkPerPenyedia($baris);
        $pertama = true;
        foreach ($perPenyedia as $penyediaId => $grup) {
            $barisPenyedia = [];
            $peruntukan = [];
            foreach ($grup as $b) {
                $bid = (int) $b['bahan']['id'];
                $barisPenyedia[] = ['bahan_id' => $bid, 'qty' => $b['qty'], 'harga' => $b['harga'], 'gedung_id' => $gedungId];
                $peruntukan[$bid] = $this->peruntukanDariKontribusi($b['qty'], $kontribusi[$bid] ?? []);
                // Tanpa kontribusi pekerjaan (kerja kosong): peruntukan gedung saja.
                if ($peruntukan[$bid] === [] && $gedungId !== null) {
                    $peruntukan[$bid] = [['pekerjaan_id' => null, 'gedung_id' => $gedungId, 'qty' => $b['qty']]];
                }
            }
            $hasilSpk = $this->tulisSpkBaru([
                'tanggal' => $this->tanggalBulanBekerja(), 'gedung_id' => $gedungId,
                'penyedia_id' => $penyediaId > 0 ? $penyediaId : null,
                'paket' => $paketDasar,
            ], $barisPenyedia, $peruntukan, $pertama ? $upah : [], $hari,
                'Otomatis dari Rencana Belanja — ' . count($volKerja) . ' pekerjaan terpilih, target ' . $hari . ' hari kerja.');
            $dibuat[] = ['penyedia' => $penyediaId > 0 ? ($penyediaSah[$penyediaId] ?? '') : '', 'jml' => count($barisPenyedia)] + $hasilSpk;
            $pertama = false;
        }
        $db->transComplete();
        foreach ($dibuat as $d) {
            $this->catatAudit('spk', $d['id'], 'buat', 'SPK ' . fmtSpk($d['nomor']) . ($d['penyedia'] !== '' ? ' (Penyedia: ' . $d['penyedia'] . ')' : '') . ' dibuat dari rencana belanja (' . $d['jml'] . ' bahan).');
        }
        $label = [];
        foreach ($dibuat as $d) {
            $label[] = 'SPK No. ' . fmtSpk($d['nomor']) . ($d['penyedia'] !== '' ? ' (' . $d['penyedia'] . ')' : '');
        }
        $pesan = implode(' + ', $label) . ' dibuat dari rencana belanja (' . count($baris) . ' bahan). Lengkapi penyedia & tanggal SPK bila perlu.';
        if ($upah !== []) {
            $pesan .= ' Catatan kebutuhan tenaga kerja ikut terisi otomatis di SPK pertama — lihat panel Kebutuhan Tenaga Kerja.';
        }
        return redirect()->to('/spk/detail/' . $dibuat[0]['id'])->with('sukses', $pesan);
    }
}
