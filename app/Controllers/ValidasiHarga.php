<?php

namespace App\Controllers;

/**
 * Validasi Harga Satuan: membandingkan harga satuan pada tabel pekerjaan
 * untuk kode analisa yang sama, antar pekerjaan itu sendiri dan terhadap
 * kalkulasi analisa_komponen (harga AHSP hasil hitungan komponen).
 * Perbaikan menyamakan harga_satuan pekerjaan dalam satu kode — harga
 * berjalan yang berasal dari BA Revisi yang disahkan tidak disentuh.
 */
class ValidasiHarga extends BaseController
{
    /** Kumpulkan ringkasan harga per kode analisa untuk sekolah aktif. */
    private function kumpulkan(): array
    {
        $db = $this->db();
        $sid = $this->sid();
        $rows = $db->query(
            "SELECT p.harga_satuan, p.analisa_id, p.kode_analisa,
                    COALESCE(p.volume_revisi, p.volume) AS volume,
                    a.kode AS kode_a, a.nama AS nama_a, a.harga_satuan AS harga_a
             FROM pekerjaan p
             JOIN gedung g ON g.id = p.gedung_id AND g.is_deleted = 0 AND g.sekolah_id = ?
             LEFT JOIN analisa a ON a.id = p.analisa_id AND a.is_deleted = 0
             WHERE p.is_deleted = 0
               AND ((p.kode_analisa IS NOT NULL AND p.kode_analisa <> '') OR p.analisa_id IS NOT NULL)",
            [$sid]
        )->getResultArray();
        $jmlKomp = [];
        foreach ($db->query(
            "SELECT a.kode, COUNT(ak.id) AS n FROM analisa a
             JOIN analisa_komponen ak ON ak.analisa_id = a.id AND ak.is_deleted = 0
             WHERE a.sekolah_id = ? AND a.is_deleted = 0 GROUP BY a.kode",
            [$sid]
        )->getResultArray() as $r) {
            $jmlKomp[$r['kode']] = (int) $r['n'];
        }
        $per = [];
        foreach ($rows as $r) {
            $kode = $r['kode_a'] ?? $r['kode_analisa'];
            if (! $kode) {
                continue;
            }
            if (! isset($per[$kode])) {
                $per[$kode] = [
                    'kode' => $kode, 'nama' => $r['nama_a'], 'harga_a' => $r['harga_a'] !== null ? (float) $r['harga_a'] : null,
                    'harga' => [], 'n' => 0, 'komponen' => $jmlKomp[$kode] ?? 0,
                    'kalkulasi' => $this->hargaAhspKode($kode, $sid),
                    'baris' => [],
                ];
            }
            $h = (float) $r['harga_satuan'];
            $per[$kode]['harga'][(string) $h] = ($per[$kode]['harga'][(string) $h] ?? 0) + 1;
            $per[$kode]['n']++;
            $per[$kode]['baris'][] = ['harga' => $h, 'volume' => (float) $r['volume']];
        }
        ksort($per);
        $bedaAntar = [];
        $bedaKalkulasi = [];
        $gabungan = [];
        foreach ($per as $kode => $v) {
            $v['beda_antar'] = count($v['harga']) > 1;
            $v['beda_kalkulasi'] = false;
            if ($v['komponen'] > 0 && $v['kalkulasi'] > 0) {
                foreach (array_keys($v['harga']) as $h) {
                    if (abs((float) $h - $v['kalkulasi']) > 1) {
                        $v['beda_kalkulasi'] = true;
                        break;
                    }
                }
            }
            // Acuan disarankan + dampak menyamakan ke acuan itu:
            // pekerjaan yang harganya berubah dan selisih nilai BOQ
            // (acuan - sekarang) x volume, bertanda (naik positif).
            $rek = rekomendasiHargaValidasi($v['harga'], $v['kalkulasi'], (int) $v['komponen']);
            $v['acuan'] = $rek['acuan'];
            $v['acuan_sumber'] = $rek['sumber'];
            $v['terdampak'] = 0;
            $v['selisih_nilai'] = 0.0;
            foreach ($v['baris'] as $b) {
                if (abs($b['harga'] - $v['acuan']) > 0.01) {
                    $v['terdampak']++;
                    $v['selisih_nilai'] += ($v['acuan'] - $b['harga']) * $b['volume'];
                }
            }
            unset($v['baris']);
            $per[$kode] = $v;
            if ($v['beda_antar']) {
                $bedaAntar[] = $v;
            }
            if ($v['beda_kalkulasi']) {
                $bedaKalkulasi[] = $v;
            }
            if ($v['beda_antar'] || $v['beda_kalkulasi']) {
                $gabungan[$kode] = $v;
            }
        }
        return ['semua' => $per, 'bedaAntar' => $bedaAntar, 'bedaKalkulasi' => $bedaKalkulasi, 'gabungan' => $gabungan];
    }

    /** Rute lama Validasi Harga: redirect ke tab di Master Bahan. */
    public function index()
    {
        return redirect()->to('bahan?tab=validasi');
    }

    /** Tab Validasi Harga di Master Bahan & Upah. */
    public function tabValidasi()
    {
        $data = $this->kumpulkan();
        $data['tab_validasi'] = true;
        return $this->tampil('validasi_harga/index', $data, 'Validasi Harga Satuan — Aplikasi PBJ Sekolah');
    }

    /** Terapkan satu harga_satuan ke semua pekerjaan aktif berkode sama. */
    private function terapkanHarga(string $kode, float $harga): int
    {
        $db = $this->db();
        $sid = $this->sid();
        $aid = $this->analisaIdDariKode($kode, $sid);
        if ($aid !== null) {
            $db->query(
                "UPDATE pekerjaan p JOIN gedung g ON g.id = p.gedung_id
                 SET p.harga_satuan = ?
                 WHERE p.is_deleted = 0 AND g.is_deleted = 0 AND g.sekolah_id = ?
                   AND (p.analisa_id = ? OR (p.analisa_id IS NULL AND p.kode_analisa = ?))",
                [$harga, $sid, $aid, $kode]
            );
        } else {
            $db->query(
                "UPDATE pekerjaan p JOIN gedung g ON g.id = p.gedung_id
                 SET p.harga_satuan = ?
                 WHERE p.is_deleted = 0 AND g.is_deleted = 0 AND g.sekolah_id = ?
                   AND p.kode_analisa = ?",
                [$harga, $sid, $kode]
            );
        }
        return $db->affectedRows();
    }

    /** Samakan harga pekerjaan satu kode ke salah satu nilai yang sudah ada. */
    public function samakanPekerjaan()
    {
        if ($d = $this->penjagaPeran(['operator'])) {
            return $d;
        }
        $kode = trim((string) $this->request->getPost('kode'));
        $harga = angkaIndo($this->request->getPost('harga'));
        $data = $this->kumpulkan();
        if (! isset($data['semua'][$kode]) || ! isset($data['semua'][$kode]['harga'][(string) $harga])) {
            return redirect()->to('bahan?tab=validasi')->with('galat', 'Kode atau harga tidak ditemukan pada data pekerjaan.');
        }
        $n = $this->terapkanHarga($kode, $harga);
        $this->catatAudit('pekerjaan', null, 'samakan_harga_pekerjaan', $kode . ': harga satuan disamakan ke ' . $this->rp($harga) . ' pada ' . $n . ' pekerjaan');
        return redirect()->to('bahan?tab=validasi')->with('sukses', 'Harga satuan ' . $kode . ' disamakan ke ' . $this->rp($harga) . ' pada ' . $n . ' pekerjaan.');
    }

    /** Samakan harga pekerjaan satu kode ke kalkulasi analisa_komponen. */
    public function samakanKalkulasi()
    {
        if ($d = $this->penjagaPeran(['operator'])) {
            return $d;
        }
        $kode = trim((string) $this->request->getPost('kode'));
        $data = $this->kumpulkan();
        $v = $data['semua'][$kode] ?? null;
        if (! $v || $v['komponen'] === 0 || $v['kalkulasi'] <= 0) {
            return redirect()->to('bahan?tab=validasi')->with('galat', 'Kalkulasi komponen untuk kode itu tidak tersedia.');
        }
        $n = $this->terapkanHarga($kode, round($v['kalkulasi'], 2));
        $this->catatAudit('pekerjaan', null, 'samakan_harga_kalkulasi', $kode . ': harga satuan disamakan ke kalkulasi komponen ' . $this->rp($v['kalkulasi']) . ' pada ' . $n . ' pekerjaan');
        return redirect()->to('bahan?tab=validasi')->with('sukses', 'Harga satuan ' . $kode . ' disamakan ke kalkulasi komponen ' . $this->rp($v['kalkulasi']) . ' pada ' . $n . ' pekerjaan.');
    }

    /**
     * Samakan massal kode tercentang ke harga acuan disarankan
     * masing-masing (Paket 3): acuan dihitung ulang di server
     * (kalkulasi komponen, atau harga terbanyak bila tanpa
     * kalkulasi) — harga dari form tidak dipercaya. Semua kode
     * divalidasi dulu terhadap daftar gabungan sekolah aktif;
     * satu kode tak dikenal = tidak ada yang berubah. Transaksional,
     * audit per kode yang diubah, kode tak dicentang tak disentuh.
     */
    public function samakanMassal()
    {
        if ($d = $this->penjagaPeran(['operator'])) {
            return $d;
        }
        $kodeTerpilih = $this->request->getPost('kode');
        $kodeTerpilih = is_array($kodeTerpilih) ? $kodeTerpilih : [$kodeTerpilih];
        $kodeTerpilih = array_values(array_unique(array_filter(array_map(
            static fn ($k) => trim((string) $k),
            $kodeTerpilih
        ), static fn ($k) => $k !== '')));
        if ($kodeTerpilih === []) {
            return redirect()->to('bahan?tab=validasi')->with('galat', 'Centang minimal satu kode yang akan disamakan harganya.');
        }
        $data = $this->kumpulkan();
        foreach ($kodeTerpilih as $kode) {
            if (! isset($data['gabungan'][$kode])) {
                return redirect()->to('bahan?tab=validasi')->with('galat', 'Kode ' . $kode . ' tidak ada pada daftar bermasalah sekolah aktif — tidak ada harga yang diubah.');
            }
        }
        $db = $this->db();
        $db->transStart();
        $pekerjaanN = 0;
        $selisihTotal = 0.0;
        foreach ($kodeTerpilih as $kode) {
            $v = $data['gabungan'][$kode];
            $n = $this->terapkanHarga($kode, round((float) $v['acuan'], 2));
            $pekerjaanN += $n;
            $selisihTotal += (float) $v['selisih_nilai'];
            $sumber = $v['acuan_sumber'] === 'kalkulasi' ? 'kalkulasi komponen' : 'harga terbanyak';
            $this->catatAudit('pekerjaan', null, 'samakan_harga_massal', $kode . ': harga satuan disamakan ke ' . $sumber . ' ' . $this->rp($v['acuan']) . ' pada ' . $n . ' pekerjaan; selisih nilai ' . $this->rp($v['selisih_nilai']));
        }
        $db->transComplete();
        if ($db->transStatus() === false) {
            return redirect()->to('bahan?tab=validasi')->with('galat', 'Penyamaan massal gagal dan dibatalkan seluruhnya — tidak ada harga yang berubah.');
        }
        $arah = $selisihTotal > 0.5 ? 'naik' : ($selisihTotal < -0.5 ? 'turun' : 'tetap');
        return redirect()->to('bahan?tab=validasi')->with('sukses', count($kodeTerpilih) . ' kode disamakan ke harga acuan disarankan (' . $pekerjaanN . ' pekerjaan diperbarui); total selisih nilai ' . $arah . ' ' . $this->rp(abs($selisihTotal)) . '.');
    }

    /** Samakan semua kode yang berbeda dari kalkulasi ke kalkulasi komponennya. */
    public function samakanKalkulasiSemua()
    {
        if ($d = $this->penjagaPeran(['operator'])) {
            return $d;
        }
        $data = $this->kumpulkan();
        $db = $this->db();
        $db->transStart();
        $kodeN = 0;
        $baris = 0;
        foreach ($data['bedaKalkulasi'] as $v) {
            $baris += $this->terapkanHarga((string) $v['kode'], round($v['kalkulasi'], 2));
            $kodeN++;
        }
        $db->transComplete();
        $this->catatAudit('pekerjaan', null, 'samakan_harga_kalkulasi_semua', $kodeN . ' kode disamakan ke kalkulasi komponen (' . $baris . ' pekerjaan)');
        return redirect()->to('bahan?tab=validasi')->with('sukses', $kodeN . ' kode analisa disamakan ke kalkulasi komponennya (' . $baris . ' pekerjaan diperbarui).');
    }
}
