<?php

namespace App\Controllers;

class Gedung extends BaseController
{
    public function index()
    {
        $db = $this->db();
        $gedung = $db->query(
            'SELECT g.*, (SELECT COUNT(*) FROM pekerjaan p WHERE p.gedung_id = g.id AND p.is_deleted = 0) AS jml_pekerjaan
             FROM gedung g WHERE g.sekolah_id = ? AND g.is_deleted = 0 ORDER BY g.urutan, g.id',
            [$this->sid()]
        )->getResultArray();
        foreach ($gedung as &$g) {
            // Nilai BOQ Asli = kolom gedung.nilai_boq (angka dokumen
            // perencana, BEKU — keputusan AMWAL 25 Nov 2026): tidak lagi
            // dihitung dari pekerjaan dan tidak ditimpa nilai AHSP.
            $g['boq_asli'] = (float) $g['nilai_boq'];
            $g['nilai_analisa'] = $this->totalBoqGedung((int) $g['id']);
            $g['perubahan'] = $g['nilai_analisa'] - $g['boq_asli'];
            $g['nilai_realisasi'] = $this->nilaiRealisasiGedung((int) $g['id']);
            $g['persen_fisik'] = $g['boq_asli'] > 0 ? min(100, $g['nilai_realisasi'] / $g['boq_asli'] * 100) : 0;
        }
        return $this->tampil('gedung/index', ['gedung' => $gedung], 'Kelola Gedung — Aplikasi PBJ Sekolah');
    }

    /** Balasan simpan gedung: JSON untuk modal form_modal (AJAX), redirect untuk form biasa. */
    private function balasForm(bool $ok, string $pesan, string $tujuan = '/gedung')
    {
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['ok' => $ok, 'pesan' => $pesan]);
        }
        return $ok
            ? redirect()->to($tujuan)->with('sukses', $pesan)
            : redirect()->back()->withInput()->with('galat', $pesan);
    }

    public function simpan()
    {
        $nama = trim((string) $this->request->getPost('nama'));
        if ($nama === '') {
            return $this->balasForm(false, 'Nama gedung wajib diisi.');
        }
        $urut = (int) ($this->db()->query('SELECT COALESCE(MAX(urutan),0) m FROM gedung WHERE sekolah_id = ? AND is_deleted = 0', [$this->sid()])->getRow()->m ?? 0) + 1;
        $this->db()->table('gedung')->insert([
            'sekolah_id' => $this->sid(), 'nama' => $nama,
            'keterangan' => trim((string) $this->request->getPost('keterangan')) ?: null,
            'nilai_boq' => angkaIndo(($this->request->getPost('nilai_boq') ?? '')),
            'urutan' => $urut, 'created_at' => waktuDb(), 'updated_at' => waktuDb(),
        ]);
        return $this->balasForm(true, 'Gedung "' . $nama . '" ditambahkan.');
    }

    public function perbarui($id)
    {
        $g = $this->ambilGedung((int) $id);
        if ($g === null) {
            return $this->balasForm(false, 'Gedung tidak ditemukan.');
        }
        $ubah = [
            'nama' => trim((string) $this->request->getPost('nama')) ?: $g['nama'],
            'keterangan' => trim((string) $this->request->getPost('keterangan')) ?: null,
            'updated_at' => waktuDb(),
        ];
        // Nilai BOQ dokumen hanya berubah lewat form ini (atau impor) —
        // edit pekerjaan TIDAK menimpanya lagi.
        if ($this->request->getPost('nilai_boq') !== null) {
            $ubah['nilai_boq'] = angkaIndo($this->request->getPost('nilai_boq'));
        }
        $this->db()->table('gedung')->where('id', (int) $id)->update($ubah);
        return $this->balasForm(true, 'Gedung diperbarui.', '/gedung/' . (int) $id);
    }

    public function hapus($id)
    {
        $g = $this->ambilGedung((int) $id);
        if ($g === null) {
            return redirect()->to('/gedung')->with('galat', 'Gedung tidak ditemukan.');
        }
        $db = $this->db();
        // Hapus lunak bertingkat: realisasi + BOQ + gedungnya ditandai bersama.
        $this->hapusLunak('realisasi', static fn ($b) => $b->whereIn('pekerjaan_id', $db->table('pekerjaan')->select('id')->where('gedung_id', (int) $id)));
        $this->hapusLunak('pekerjaan', ['gedung_id' => (int) $id]);
        $this->hapusLunak('gedung', ['id' => (int) $id]);
        return redirect()->to('/gedung')->with('sukses', 'Gedung "' . $g['nama'] . '" dihapus beserta BOQ-nya.');
    }

    /** Inti penghapusan satu gedung (bertingkat) untuk dipakai massal. */
    private function hapusSatuGedung(int $id): bool
    {
        if ($this->ambilGedung($id) === null) {
            return false;
        }
        $db = $this->db();
        $this->hapusLunak('realisasi', static fn ($b) => $b->whereIn('pekerjaan_id', $db->table('pekerjaan')->select('id')->where('gedung_id', $id)));
        $this->hapusLunak('pekerjaan', ['gedung_id' => $id]);
        $this->hapusLunak('gedung', ['id' => $id]);
        return true;
    }

    public function hapusMassal()
    {
        $n = 0;
        foreach ($this->idsTerpilih() as $id) {
            if ($this->hapusSatuGedung($id)) {
                $n++;
            }
        }
        return redirect()->to('/gedung')->with($n > 0 ? 'sukses' : 'galat',
            $n > 0 ? $n . ' gedung terpilih dihapus beserta BOQ dan realisasinya.' : 'Tidak ada gedung yang diproses.');
    }

    public function kosongkan()
    {
        if ($d = $this->penjagaPeran([])) {
            return $d;
        }
        $this->catatAudit('gedung', null, 'kosongkan', 'Modul dikosongkan oleh admin.');
        $ids = array_column($this->db()->table('gedung')->select('id')
            ->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getResultArray(), 'id');
        $n = 0;
        foreach ($ids as $id) {
            if ($this->hapusSatuGedung((int) $id)) {
                $n++;
            }
        }
        return redirect()->to('/gedung')->with('sukses', 'Daftar gedung dikosongkan: ' . $n . ' gedung dihapus beserta BOQ dan realisasinya.');
    }

    /** Tandai / batalkan gedung sebagai yang didanai paket. */
    public function didanai($id)
    {
        $nilai = (int) $this->request->getPost('didanai') === 1 ? 1 : 0;
        $this->db()->table('gedung')->where(['id' => (int) $id, 'sekolah_id' => $this->sid()])->update(['didanai' => $nilai]);
        return redirect()->to('gedung')->with('sukses', $nilai === 1 ? 'Gedung ditandai sebagai didanai — ikut dihitung di verifikasi & rekap sekolah.' : 'Gedung ditandai TIDAK didanai — tidak dihitung di verifikasi & rekap sekolah, tetapi datanya tetap tersimpan.');
    }

    /**
     * Semua Gedung: halaman hanya-baca akumulasi gedung DIDANAI sekolah
     * aktif (keputusan AMWAL 13 Des 2026) — seperti detail gedung tetapi
     * angka gabungan, rincian per gedung tetap terlihat agar tertelusur.
     * Gedung tidak didanai dan gedung sekolah lain tidak pernah ikut.
     */
    public function semua($tab = 'ringkasan')
    {
        return $this->tampil('gedung/semua', $this->dataSemuaGedung((string) $tab), 'Semua Gedung');
    }

    /** Data akumulasi Semua Gedung (dipisah agar dapat diuji). */
    protected function dataSemuaGedung(string $tab): array
    {
        $tab = in_array($tab, ['ringkasan', 'boq', 'bahan', 'upah', 'realisasi', 'lpj'], true) ? $tab : 'ringkasan';
        $db = $this->db();
        $gedung = $this->semuaGedungDidanai();
        $ids = array_map(static fn ($g) => (int) $g['id'], $gedung);
        $namaGedung = [];
        foreach ($gedung as $g) {
            $namaGedung[(int) $g['id']] = (string) $g['nama'];
        }

        // Rekap per gedung didanai; total halaman = jumlah baris ini.
        foreach ($gedung as &$g) {
            $gid = (int) $g['id'];
            $g['jml_pekerjaan'] = (int) $db->table('pekerjaan')->where(['gedung_id' => $gid, 'is_deleted' => 0])->countAllResults();
            $g['boq_asli'] = (float) $g['nilai_boq'];
            $g['nilai_analisa'] = $this->totalBoqGedung($gid);
            $g['perubahan'] = $g['nilai_analisa'] - $g['boq_asli'];
            $g['nilai_realisasi'] = $this->nilaiRealisasiGedung($gid);
            $g['persen_fisik'] = $g['boq_asli'] > 0 ? min(100, $g['nilai_realisasi'] / $g['boq_asli'] * 100) : 0;
            if (in_array($tab, ['ringkasan', 'lpj'], true)) {
                $nilaiBahan = 0.0;
                foreach ($this->kebutuhanBahan($gid)['tertaut'] as $b) {
                    $nilaiBahan += (float) $b['qty_butuh'] * $this->hargaAcuan((int) $b['bahan_id']);
                }
                $g['nilai_kebutuhan_bahan'] = $nilaiBahan;
                $nilaiUpah = 0.0;
                foreach ($this->kebutuhanUpah($gid) as $u) {
                    $nilaiUpah += (float) $u['orang_hari'] * (float) $u['tarif'];
                }
                $g['nilai_kebutuhan_upah'] = $nilaiUpah;
                $g['nilai_spk'] = (float) ($db->query(
                    'SELECT COALESCE(SUM(d.qty * d.harga), 0) t FROM spk_detail d JOIN spk s ON s.id = d.spk_id AND s.is_deleted = 0 AND s.status <> \'Batal\' WHERE s.gedung_id = ? AND d.is_deleted = 0',
                    [$gid]
                )->getRowArray()['t'] ?? 0);
                $g['invoice_terbayar'] = (float) ($db->query(
                    "SELECT COALESCE(SUM(i.nilai), 0) t FROM invoice i JOIN spk s ON s.id = i.spk_id AND s.is_deleted = 0 WHERE s.gedung_id = ? AND i.status = 'Sudah Bayar' AND i.is_deleted = 0",
                    [$gid]
                )->getRowArray()['t'] ?? 0);
                $g['upah_dibayar'] = (float) ($db->table('upah_bayar')->selectSum('jumlah')
                    ->where(['sekolah_id' => $this->sid(), 'gedung_id' => $gid, 'is_deleted' => 0])->get()->getRowArray()['jumlah'] ?? 0);
            }
        }
        unset($g);

        $total = [
            'jml_gedung' => count($gedung),
            'jml_pekerjaan' => array_sum(array_column($gedung, 'jml_pekerjaan')),
            'boq_asli' => array_sum(array_column($gedung, 'boq_asli')),
            'nilai_analisa' => array_sum(array_column($gedung, 'nilai_analisa')),
            'nilai_realisasi' => array_sum(array_column($gedung, 'nilai_realisasi')),
            'nilai_kebutuhan_bahan' => array_sum(array_column($gedung, 'nilai_kebutuhan_bahan')),
            'nilai_kebutuhan_upah' => array_sum(array_column($gedung, 'nilai_kebutuhan_upah')),
            'nilai_spk' => array_sum(array_column($gedung, 'nilai_spk')),
            'invoice_terbayar' => array_sum(array_column($gedung, 'invoice_terbayar')),
            'upah_dibayar' => array_sum(array_column($gedung, 'upah_dibayar')),
        ];
        $total['perubahan'] = $total['nilai_analisa'] - $total['boq_asli'];
        $total['persen_fisik'] = $total['boq_asli'] > 0 ? min(100, $total['nilai_realisasi'] / $total['boq_asli'] * 100) : 0;

        $data = ['tab' => $tab, 'gedung' => $gedung, 'total' => $total, 'nama_gedung' => $namaGedung];

        if ($ids !== [] && $tab === 'boq') {
            $data['url_detail_pekerjaan'] = base_url('gedung/semua/boq/detail/__ID__');
            $in = implode(',', $ids);
            $data['pekerjaan'] = $db->query(
                "SELECT p.*, g.nama AS nama_gedung FROM pekerjaan p JOIN gedung g ON g.id = p.gedung_id
                 WHERE p.gedung_id IN ($in) AND p.is_deleted = 0 AND g.sekolah_id = ? AND g.didanai = 1 AND g.is_deleted = 0
                 ORDER BY g.urutan, g.id, p.urutan, p.id",
                [$this->sid()]
            )->getResultArray();
            foreach ($data['pekerjaan'] as &$pk) {
                $pk['vol_berjalan'] = $this->volBerjalan($pk);
                $pk['harga_berjalan'] = $this->hargaBerjalan($pk);
                $pk['jumlah_berjalan'] = $pk['vol_berjalan'] * $pk['harga_berjalan'];
            }
            unset($pk);
            $data['pekerjaan'] = $this->gabungBoqSemuaGedung($data['pekerjaan']);
        } elseif ($ids !== [] && $tab === 'bahan') {
            // Agregat per bahan + rincian qty per gedung asal.
            $gabung = [];
            $takTertaut = [];
            foreach ($gedung as $g) {
                $kb = $this->kebutuhanBahan((int) $g['id']);
                foreach ($kb['tertaut'] as $b) {
                    $bid = (int) $b['bahan_id'];
                    if (! isset($gabung[$bid])) {
                        $gabung[$bid] = $b + ['per_gedung' => []];
                    } else {
                        $gabung[$bid]['qty_butuh'] += (float) $b['qty_butuh'];
                        $gabung[$bid]['dikonversi'] = $gabung[$bid]['dikonversi'] || ! empty($b['dikonversi']);
                        $gabung[$bid]['satuan_beda'] = ($gabung[$bid]['satuan_beda'] ?? false) || ! empty($b['satuan_beda']);
                    }
                    $gabung[$bid]['per_gedung'][(int) $g['id']] = (float) $b['qty_butuh'];
                }
                foreach ($kb['tak_tertaut'] as $t) {
                    $takTertaut[$t['nama']] = ($takTertaut[$t['nama']] ?? 0) + (float) $t['qty_butuh'];
                }
            }
            $in = implode(',', $ids);
            $dipesan = [];
            foreach ($db->query(
                "SELECT d.bahan_id, SUM(d.qty) q FROM spk_detail d JOIN spk s ON s.id = d.spk_id AND s.is_deleted = 0
                 WHERE s.gedung_id IN ($in) AND s.sekolah_id = ? AND s.status <> 'Batal' AND d.bahan_id IS NOT NULL AND d.is_deleted = 0 GROUP BY d.bahan_id",
                [$this->sid()]
            )->getResultArray() as $r) {
                $dipesan[(int) $r['bahan_id']] = (float) $r['q'];
            }
            foreach ($gabung as $bid => &$b) {
                $b['harga'] = $this->hargaAcuan($bid);
                $b['dipesan'] = $dipesan[$bid] ?? 0;
            }
            unset($b);
            $tertaut = array_values($gabung);
            usort($tertaut, static fn ($a, $b) => $b['qty_butuh'] <=> $a['qty_butuh']);
            $data['kebutuhan'] = ['tertaut' => $tertaut, 'tak_tertaut' => $takTertaut];
        } elseif ($ids !== [] && $tab === 'upah') {
            $gabung = [];
            foreach ($gedung as $g) {
                foreach ($this->kebutuhanUpah((int) $g['id']) as $u) {
                    $j = $u['jenis'];
                    if (! isset($gabung[$j])) {
                        $gabung[$j] = $u + ['per_gedung' => []];
                    } else {
                        $gabung[$j]['orang_hari'] += (float) $u['orang_hari'];
                    }
                    $gabung[$j]['per_gedung'][(int) $g['id']] = (float) $u['orang_hari'];
                }
            }
            $dibayar = [];
            foreach ($db->table('upah_bayar')->select('jenis_tenaga, SUM(orang_hari) oh, SUM(jumlah) jml')
                         ->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->whereIn('gedung_id', $ids)
                         ->groupBy('jenis_tenaga')->get()->getResultArray() as $r) {
                $dibayar[$r['jenis_tenaga']] = $r;
            }
            $rows = array_values($gabung);
            usort($rows, static fn ($a, $b) => $b['orang_hari'] <=> $a['orang_hari']);
            $data['kebutuhan_upah'] = $rows;
            $data['upah_dibayar'] = $dibayar;
        } elseif ($ids !== [] && $tab === 'realisasi') {
            $in = implode(',', $ids);
            $data['pekerjaan'] = $db->query(
                "SELECT p.*, g.nama AS nama_gedung, COALESCE(SUM(r.volume), 0) AS volume_terealisasi
                 FROM pekerjaan p JOIN gedung g ON g.id = p.gedung_id
                 LEFT JOIN realisasi r ON r.pekerjaan_id = p.id AND r.is_deleted = 0
                 WHERE p.gedung_id IN ($in) AND p.is_deleted = 0 AND g.sekolah_id = ? AND g.didanai = 1 AND g.is_deleted = 0
                 GROUP BY p.id ORDER BY g.urutan, g.id, p.urutan, p.id",
                [$this->sid()]
            )->getResultArray();
            foreach ($data['pekerjaan'] as &$pk) {
                $pk['vol_berjalan'] = $this->volBerjalan($pk);
            }
            unset($pk);
            $data['riwayat'] = $db->query(
                "SELECT r.*, p.nama AS nama_pekerjaan, g.nama AS nama_gedung, g.id AS gedung_id
                 FROM realisasi r JOIN pekerjaan p ON p.id = r.pekerjaan_id JOIN gedung g ON g.id = p.gedung_id
                 WHERE p.gedung_id IN ($in) AND r.is_deleted = 0 AND p.is_deleted = 0 AND g.sekolah_id = ? AND g.didanai = 1 AND g.is_deleted = 0
                 ORDER BY r.tanggal DESC, r.id DESC LIMIT 30",
                [$this->sid()]
            )->getResultArray();
        }

        return $data;
    }

    /**
     * Gabung baris BOQ Semua Gedung yang Bab + nama pekerjaan + kode
     * analisa + satuan sama menjadi satu baris (keputusan AMWAL
     * 22 Des 2026): volume dan jumlah dijumlah, harga berjalan beda
     * antar gedung dinyatakan sebagai rentang, daftar gedung
     * penyumbang + volume tiap gedung tetap terbaca. Baris tanpa
     * kembaran tidak berubah; total halaman tidak berubah.
     */
    protected function gabungBoqSemuaGedung(array $rows): array
    {
        $gabung = [];
        $urutan = [];
        foreach ($rows as $r) {
            $kunci = implode('|', array_map(
                static fn ($v) => mb_strtolower(trim((string) ($v ?? ''))),
                [$r['bab'] ?? '', $r['nama'] ?? '', $r['kode_analisa'] ?? '', $r['satuan'] ?? '']
            ));
            if (! isset($gabung[$kunci])) {
                $gabung[$kunci] = $r + [
                    'ids' => [], 'gedung_list' => [], 'harga_min' => (float) $r['harga_berjalan'],
                    'harga_max' => (float) $r['harga_berjalan'],
                ];
                $gabung[$kunci]['vol_berjalan'] = 0.0;
                $gabung[$kunci]['jumlah_berjalan'] = 0.0;
                $urutan[] = $kunci;
            }
            $g = &$gabung[$kunci];
            $g['ids'][] = (int) $r['id'];
            // Kontribusi diagregat per gedung (pekerjaan kembar bisa
            // berulang di gedung yang sama); lencana menghitung
            // gedung unik.
            $gid = (int) $r['gedung_id'];
            if (! isset($g['gedung_list'][$gid])) {
                $g['gedung_list'][$gid] = [
                    'id' => $gid, 'nama' => (string) $r['nama_gedung'], 'pekerjaan_id' => (int) $r['id'],
                    'vol_berjalan' => 0.0, 'harga_berjalan' => (float) $r['harga_berjalan'],
                    'jumlah_berjalan' => 0.0,
                ];
            }
            $g['gedung_list'][$gid]['vol_berjalan'] += (float) $r['vol_berjalan'];
            $g['gedung_list'][$gid]['jumlah_berjalan'] += (float) $r['jumlah_berjalan'];
            $g['vol_berjalan'] += (float) $r['vol_berjalan'];
            $g['jumlah_berjalan'] += (float) $r['jumlah_berjalan'];
            $g['harga_min'] = min($g['harga_min'], (float) $r['harga_berjalan']);
            $g['harga_max'] = max($g['harga_max'], (float) $r['harga_berjalan']);
            unset($g);
        }
        $hasil = [];
        foreach ($urutan as $kunci) {
            $g = $gabung[$kunci];
            $g['gedung_list'] = array_values($g['gedung_list']);
            $g['jml_gedung'] = count($g['gedung_list']);
            $g['gabungan'] = $g['jml_gedung'] > 1;
            // Harga tampil: sama di semua gedung, atau rata-rata
            // tertimbang volume (rentang dinyatakan di tampilan).
            $g['harga_berjalan'] = $g['harga_min'] === $g['harga_max']
                ? $g['harga_min']
                : ($g['vol_berjalan'] > 0 ? $g['jumlah_berjalan'] / $g['vol_berjalan'] : $g['harga_max']);
            $hasil[] = $g;
        }
        return $hasil;
    }

    /**
     * Detail kebutuhan gabungan beberapa pekerjaan kembar Semua
     * Gedung: komponen dijumlah per nama+satuan dari detail tiap
     * gedung (koefisien/harga beda dinyatakan), kontribusi volume
     * tiap gedung tetap terbaca. Semua id wajib lolos isolasi
     * sekolah + gedung didanai; satu saja gagal = null (404).
     */
    protected function dataDetailKebutuhanGabungan(array $ids): ?array
    {
        $details = [];
        foreach ($ids as $id) {
            $d = $this->dataDetailKebutuhanPekerjaan((int) $id, true);
            if ($d === null) {
                return null;
            }
            $details[] = $d;
        }
        if ($details === []) {
            return null;
        }
        if (count($details) === 1) {
            return $details[0];
        }
        $volTotal = array_sum(array_map(static fn ($d) => $d['pekerjaan']['vol_berjalan'], $details));
        $jumlahTotal = array_sum(array_map(static fn ($d) => $d['pekerjaan']['jumlah_berjalan'], $details));
        $hargaList = array_map(static fn ($d) => $d['pekerjaan']['harga_berjalan'], $details);

        $kelompok = ['bahan' => [], 'upah' => [], 'alat' => []];
        foreach (array_keys($kelompok) as $jenis) {
            $peta = [];
            foreach ($details as $d) {
                foreach ($d[$jenis] as $k) {
                    $kunci = mb_strtolower(trim($k['nama'])) . '|' . mb_strtolower(trim($k['satuan']));
                    if (! isset($peta[$kunci])) {
                        $peta[$kunci] = $k + ['koef_list' => [], 'harga_list' => []];
                        $peta[$kunci]['kebutuhan'] = 0.0;
                        $peta[$kunci]['jumlah'] = 0.0;
                        $peta[$kunci]['jumlah_per_satuan'] = 0.0;
                    }
                    $peta[$kunci]['kebutuhan'] += $k['kebutuhan'];
                    $peta[$kunci]['jumlah'] += $k['jumlah'];
                    $peta[$kunci]['koef_list'][] = $k['koefisien'];
                    $peta[$kunci]['harga_list'][] = $k['harga_satuan'];
                    $peta[$kunci]['master_terhapus'] = $peta[$kunci]['master_terhapus'] || $k['master_terhapus'];
                }
            }
            foreach ($peta as &$k) {
                $k['koefisien_beda'] = count(array_unique(array_map(static fn ($v) => round($v, 9), $k['koef_list']))) > 1;
                $k['harga_beda'] = count(array_unique(array_map(static fn ($v) => round($v, 2), $k['harga_list']))) > 1;
                // Koefisien gabungan efektif + harga rata-rata tertimbang.
                $k['koefisien'] = $volTotal > 0 ? $k['kebutuhan'] / $volTotal : $k['koef_list'][0];
                $k['harga_satuan'] = $k['kebutuhan'] > 0 ? $k['jumlah'] / $k['kebutuhan'] : $k['harga_list'][0];
                $k['jumlah_per_satuan'] = $volTotal > 0 ? $k['jumlah'] / $volTotal : 0.0;
                unset($k['koef_list'], $k['harga_list']);
            }
            unset($k);
            $kelompok[$jenis] = array_values($peta);
        }

        $total = [];
        foreach ($kelompok as $jenis => $baris) {
            $total[$jenis] = array_sum(array_column($baris, 'jumlah'));
            $total[$jenis . '_per_satuan'] = $volTotal > 0 ? $total[$jenis] / $volTotal : 0.0;
        }
        $total['analisa'] = $total['bahan'] + $total['upah'] + $total['alat'];
        $total['analisa_per_satuan'] = $volTotal > 0 ? $total['analisa'] / $volTotal : 0.0;
        $adaKomponen = $kelompok['bahan'] !== [] || $kelompok['upah'] !== [] || $kelompok['alat'] !== [];
        $hargaRata = $volTotal > 0 ? $jumlahTotal / $volTotal : max($hargaList);
        $selisih = $hargaRata - $total['analisa_per_satuan'];

        $pertama = $details[0]['pekerjaan'];
        return [
            'pekerjaan' => array_merge($pertama, [
                'nama_gedung' => implode(', ', array_unique(array_map(static fn ($d) => $d['pekerjaan']['nama_gedung'], $details))),
                'vol_berjalan' => $volTotal,
                'harga_berjalan' => $hargaRata,
                'harga_min' => min($hargaList),
                'harga_max' => max($hargaList),
                'jumlah_berjalan' => $jumlahTotal,
            ]),
            'gabungan' => true,
            'kontribusi' => array_values(array_reduce($details, static function (array $acc, array $d): array {
                $gid = $d['pekerjaan']['gedung_id'];
                if (! isset($acc[$gid])) {
                    $acc[$gid] = [
                        'gedung_id' => $gid,
                        'nama_gedung' => $d['pekerjaan']['nama_gedung'],
                        'vol_berjalan' => 0.0,
                        'harga_berjalan' => $d['pekerjaan']['harga_berjalan'],
                        'jumlah_berjalan' => 0.0,
                    ];
                }
                $acc[$gid]['vol_berjalan'] += $d['pekerjaan']['vol_berjalan'];
                $acc[$gid]['jumlah_berjalan'] += $d['pekerjaan']['jumlah_berjalan'];
                return $acc;
            }, [])),
            'bahan' => $kelompok['bahan'],
            'upah' => $kelompok['upah'],
            'alat' => $kelompok['alat'],
            'total' => $total,
            'selisih_per_satuan' => $selisih,
            'ada_komponen' => $adaKomponen,
            'catatan' => $adaKomponen
                ? 'Kebutuhan gabungan ' . count($details) . ' gedung: komponen dijumlah per nama dan satuan dari detail tiap gedung; '
                    . 'koefisien/harga yang berbeda antar gedung ditandai dan ditampilkan sebagai nilai efektif gabungan.'
                : 'Pekerjaan gabungan ini belum mempunyai komponen AHSP, jadi kebutuhan bahan dan tenaga kerjanya belum dapat dirinci.',
        ];
    }

    /**
     * Detail kebutuhan bahan & tenaga kerja satu pekerjaan BOQ Semua
     * Gedung (tombol mata per baris, keputusan AMWAL 22 Des 2026):
     * fragmen HTML modal hanya-baca. Isolasi: sekolah aktif DAN gedung
     * didanai — pekerjaan gedung tidak didanai/sekolah lain 404.
     */
    public function detailKebutuhanSemua($id)
    {
        // Satu id, atau beberapa id dipisah tanda hubung untuk baris gabungan (koma dilarang URI CI4).
        $ids = array_values(array_filter(array_map('intval', explode('-', (string) $id))));
        if (count($ids) > 1) {
            $d = $this->dataDetailKebutuhanGabungan($ids);
            if ($d === null) {
                return $this->response->setStatusCode(404)
                    ->setBody('<p class="kecil-teks" style="margin:0">Pekerjaan tidak ditemukan pada sekolah aktif / gedung didanai.</p>');
            }
            return view('gedung/_detail_kebutuhan_pekerjaan', ['d' => $d]);
        }
        return $this->fragmenDetailKebutuhan((int) ($ids[0] ?? 0), true);
    }

    /** Detail yang sama dari BOQ gedung asal (sekolah aktif saja). */
    public function detailKebutuhan($id)
    {
        return $this->fragmenDetailKebutuhan((int) $id, false);
    }

    private function fragmenDetailKebutuhan(int $id, bool $wajibDidanai)
    {
        $d = $this->dataDetailKebutuhanPekerjaan($id, $wajibDidanai);
        if ($d === null) {
            return $this->response->setStatusCode(404)
                ->setBody('<p class="kecil-teks" style="margin:0">Pekerjaan tidak ditemukan pada sekolah aktif'
                    . ($wajibDidanai ? ' / gedung didanai' : '') . '.</p>');
        }
        return view('gedung/_detail_kebutuhan_pekerjaan', ['d' => $d]);
    }

    /**
     * Data detail kebutuhan satu pekerjaan dari komponen AHSP analisanya:
     * kebutuhan total = volume berjalan x koefisien, jumlah = kebutuhan x
     * harga satuan komponen. Tarif tenaga memakai tarif efektif yang sama
     * dengan harga berjalan (terbesar antara tarif komponen dan Master
     * Upah, lihat petaHargaAhsp()) agar total analisa per satuan cocok
     * dengan harga berjalan; selisih (harga BA Revisi / pembulatan /
     * tanpa komponen) dinyatakan di 'catatan'. Hanya-baca.
     */
    protected function dataDetailKebutuhanPekerjaan(int $id, bool $wajibDidanai): ?array
    {
        $db = $this->db();
        $p = $db->query(
            'SELECT p.*, g.nama AS nama_gedung FROM pekerjaan p JOIN gedung g ON g.id = p.gedung_id
             WHERE p.id = ? AND p.is_deleted = 0 AND g.sekolah_id = ? AND g.is_deleted = 0'
            . ($wajibDidanai ? ' AND g.didanai = 1' : ''),
            [$id, $this->sid()]
        )->getRowArray();
        if ($p === null) {
            return null;
        }
        $vol = $this->volBerjalan($p);
        $hargaBerjalan = $this->hargaBerjalan($p);

        // Analisa pekerjaan: analisa_id sekolah aktif, cadangannya kode
        // analisa sekolah aktif (urutan yang sama dengan hargaBerjalan()).
        $analisa = null;
        if (! empty($p['analisa_id'])) {
            $analisa = $db->table('analisa')
                ->where(['id' => (int) $p['analisa_id'], 'sekolah_id' => $this->sid(), 'is_deleted' => 0])
                ->get()->getRowArray();
        }
        if ($analisa === null && trim((string) ($p['kode_analisa'] ?? '')) !== '') {
            $analisa = $db->table('analisa')
                ->where(['kode' => $p['kode_analisa'], 'sekolah_id' => $this->sid(), 'is_deleted' => 0])
                ->get()->getRowArray();
        }

        $kelompok = ['bahan' => [], 'upah' => [], 'alat' => []];
        if ($analisa !== null) {
            $upahMasterHapus = $db->table('upah_master')->select('id, jenis')
                ->where(['sekolah_id' => $this->sid(), 'is_deleted' => 1])->get()->getResultArray();
            $komp = $db->query(
                "SELECT ak.*, b.nama AS nama_master, b.kode AS kode_master, b.satuan AS satuan_master,
                        b.is_deleted AS master_terhapus,
                        CASE WHEN ak.jenis = 'upah' THEN GREATEST(COALESCE(ak.tarif, 0), COALESCE(
                            (SELECT MAX(um.tarif) FROM upah_master um WHERE um.id = ak.upah_id AND um.is_deleted = 0),
                            (SELECT MAX(um2.tarif) FROM upah_master um2 WHERE ak.upah_id IS NULL AND um2.sekolah_id = ? AND um2.jenis = ak.nama AND um2.is_deleted = 0), 0))
                        ELSE COALESCE(ak.tarif, 0) END AS tarif_efektif
                 FROM analisa_komponen ak
                 LEFT JOIN bahan b ON b.id = ak.bahan_id AND b.sekolah_id = ?
                 WHERE ak.analisa_id = ? AND ak.is_deleted = 0
                 ORDER BY FIELD(ak.jenis, 'bahan', 'upah', 'alat'), ak.id",
                [$this->sid(), $this->sid(), (int) $analisa['id']]
            )->getResultArray();
            foreach ($komp as $k) {
                $jenis = in_array($k['jenis'], ['bahan', 'upah', 'alat'], true) ? $k['jenis'] : 'bahan';
                $koef = (float) $k['koefisien'];
                $tarif = (float) $k['tarif_efektif'];
                $masterHapus = ($jenis === 'bahan' && $k['bahan_id'] !== null && (int) ($k['master_terhapus'] ?? 0) === 1)
                    || ($jenis === 'upah' && array_filter($upahMasterHapus, static fn ($u) =>
                        ($k['upah_id'] !== null && (int) $u['id'] === (int) $k['upah_id'])
                        || ($k['upah_id'] === null && $u['jenis'] === $k['nama'])) !== []);
                $kelompok[$jenis][] = [
                    'nama' => (string) ($k['nama_master'] ?? $k['nama']),
                    'kode' => (string) ($k['kode_master'] ?? ''),
                    'koefisien' => $koef,
                    'kebutuhan' => $vol * $koef,
                    'satuan' => (string) ($k['satuan'] ?? ''),
                    'harga_satuan' => $tarif,
                    'jumlah' => $vol * $koef * $tarif,
                    'jumlah_per_satuan' => $koef * $tarif,
                    'faktor' => ($jenis === 'bahan' && $k['bahan_id'] !== null)
                        ? $this->faktorSatuan($k['satuan'] ?? null, ['satuan' => $k['satuan_master'] ?? '', 'nama' => $k['nama_master'] ?? $k['nama']])
                        : 1.0,
                    'satuan_master' => (string) ($k['satuan_master'] ?? ''),
                    'master_terhapus' => $masterHapus,
                ];
            }
        }

        $total = [];
        foreach ($kelompok as $jenis => $baris) {
            $total[$jenis] = array_sum(array_column($baris, 'jumlah'));
            $total[$jenis . '_per_satuan'] = array_sum(array_column($baris, 'jumlah_per_satuan'));
        }
        $total['analisa'] = $total['bahan'] + $total['upah'] + $total['alat'];
        $total['analisa_per_satuan'] = $total['bahan_per_satuan'] + $total['upah_per_satuan'] + $total['alat_per_satuan'];
        $adaKomponen = $kelompok['bahan'] !== [] || $kelompok['upah'] !== [] || $kelompok['alat'] !== [];
        $selisih = $hargaBerjalan - $total['analisa_per_satuan'];

        if (! $adaKomponen) {
            $catatan = 'Pekerjaan ini belum mempunyai komponen AHSP, jadi kebutuhan bahan dan tenaga kerjanya belum dapat dirinci. '
                . 'Harga berjalan memakai ' . (($p['harga_revisi'] ?? null) !== null ? 'harga BA Revisi yang disahkan' : 'harga satuan dokumen BOQ')
                . '. Lengkapi komponennya di menu Analisa' . ($analisa !== null ? ' pada analisa ' . $analisa['kode'] : ' (pekerjaan ini belum tertaut kode analisa)')
                . ', lalu detail ini akan terisi otomatis.';
        } elseif (($p['harga_revisi'] ?? null) !== null && abs($selisih) >= 0.5) {
            $catatan = 'Harga berjalan pekerjaan ini berasal dari BA Revisi yang disahkan, sehingga berbeda '
                . rp(abs($selisih)) . ' per satuan dari total analisa komponen di atas.';
        } elseif (abs($selisih) >= 0.5) {
            $catatan = 'Total analisa per satuan berbeda ' . rp(abs($selisih)) . ' dari harga berjalan pekerjaan.';
        } elseif (abs($selisih) > 0.000001) {
            $catatan = 'Total analisa per satuan cocok dengan harga berjalan (selisih pembulatan di bawah Rp 1).';
        } else {
            $catatan = 'Total analisa per satuan cocok persis dengan harga berjalan pekerjaan.';
        }

        return [
            'pekerjaan' => [
                'id' => (int) $p['id'],
                'nama' => (string) $p['nama'],
                'gedung_id' => (int) $p['gedung_id'],
                'nama_gedung' => (string) $p['nama_gedung'],
                'bab' => (string) ($p['bab'] ?? ''),
                'kode_analisa' => (string) ($p['kode_analisa'] ?? ''),
                'analisa_id' => $analisa !== null ? (int) $analisa['id'] : null,
                'nama_analisa' => $analisa !== null ? (string) $analisa['nama'] : '',
                'vol_berjalan' => $vol,
                'satuan' => (string) ($p['satuan'] ?? ''),
                'harga_berjalan' => $hargaBerjalan,
                'jumlah_berjalan' => $vol * $hargaBerjalan,
            ],
            'bahan' => $kelompok['bahan'],
            'upah' => $kelompok['upah'],
            'alat' => $kelompok['alat'],
            'total' => $total,
            'selisih_per_satuan' => $selisih,
            'ada_komponen' => $adaKomponen,
            'catatan' => $catatan,
        ];
    }

    public function detail($id, $tab = 'boq')
    {
        $g = $this->ambilGedung((int) $id);
        if ($g === null) {
            return redirect()->to('/gedung')->with('galat', 'Gedung tidak ditemukan.');
        }
        $db = $this->db();
        $data = ['g' => $g, 'tab' => $tab];
        $data['nilai_realisasi'] = $this->nilaiRealisasiGedung((int) $g['id']);
        $data['g'] = $g;
        $data['persen_fisik'] = (float) $g['nilai_boq'] > 0 ? min(100, $data['nilai_realisasi'] / (float) $g['nilai_boq'] * 100) : 0;

        if ($tab === 'boq') {
            $data['url_detail_pekerjaan'] = base_url('gedung/pekerjaan/__ID__/detail-kebutuhan');
            $data['pekerjaan'] = $db->table('pekerjaan')->where(['gedung_id' => $g['id'], 'is_deleted' => 0])->orderBy('urutan')->orderBy('id')->get()->getResultArray();
            foreach ($data['pekerjaan'] as &$pk) {
                $pk['harga_berjalan'] = $this->hargaBerjalan($pk);
            }
            unset($pk);
            // Pilihan kode analisa + daftar bab untuk formulir Tambah
            // Pekerjaan (warisan satuan & harga dari analisa terpilih).
            $data['analisaPilih'] = [];
            foreach ($db->table('analisa')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->orderBy('kode')->get()->getResultArray() as $a) {
                $data['analisaPilih'][] = [
                    'kode' => $a['kode'], 'nama' => $a['nama'], 'satuan' => $a['satuan'] ?? '',
                    'harga' => $this->hargaAhspKode($a['kode']) ?? (isset($a['harga_satuan']) ? (float) $a['harga_satuan'] : null),
                ];
            }
            $data['daftarBab'] = array_values(array_unique(array_filter(array_column($data['pekerjaan'], 'bab'))));
            // Peta analisa untuk rincian klik pekerjaan: komponen bahan/upah/alat
            // per kode analisa, lengkap dengan faktor konversi satuan bahan.
            $data['petaAnalisa'] = [];
            $kodeUnik = array_values(array_unique(array_filter(array_column($data['pekerjaan'], 'kode_analisa'))));
            if ($kodeUnik !== []) {
                $peta = [];
                foreach ($db->table('analisa')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->whereIn('kode', $kodeUnik)->get()->getResultArray() as $a) {
                    $peta[$a['kode']] = $a + ['komponen' => []];
                }
                if ($peta !== []) {
                    $jenisUpahHapus = array_column($db->table('upah_master')->select('jenis')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 1])->get()->getResultArray(), 'jenis');
                    $komp = $db->query(
                        "SELECT ak.*, a.kode AS kode_analisa, b.nama AS nama_master, b.kode AS kode_master, b.satuan AS satuan_master, b.is_deleted AS master_terhapus
                         FROM analisa_komponen ak
                         JOIN analisa a ON a.id = ak.analisa_id
                         LEFT JOIN bahan b ON b.id = ak.bahan_id
                         WHERE a.sekolah_id = ? AND ak.is_deleted = 0 AND a.kode IN (" . implode(',', array_map(static fn ($k) => $db->escape($k), array_keys($peta))) . ")
                         ORDER BY FIELD(ak.jenis, 'bahan', 'upah', 'alat'), ak.id",
                        [$this->sid()]
                    )->getResultArray();
                    foreach ($komp as $k) {
                        // Komponen yang masternya sudah dihapus tidak ditampilkan lagi.
                        $masterHapus = ($k['jenis'] === 'bahan' && $k['bahan_id'] !== null && (int) ($k['master_terhapus'] ?? 0) === 1)
                            || ($k['jenis'] === 'upah' && in_array($k['nama'], $jenisUpahHapus, true));
                        if ($masterHapus) {
                            $peta[$k['kode_analisa']]['tersembunyi'] = ($peta[$k['kode_analisa']]['tersembunyi'] ?? 0) + 1;
                            continue;
                        }
                        if ($k['jenis'] === 'bahan' && $k['bahan_id'] !== null) {
                            $k['faktor'] = $this->faktorSatuan($k['satuan'] ?? null, ['satuan' => $k['satuan_master'] ?? '', 'nama' => $k['nama_master'] ?? $k['nama']]);
                        } else {
                            $k['faktor'] = 1.0;
                        }
                        $peta[$k['kode_analisa']]['komponen'][] = $k;
                    }
                }
                foreach ($peta as $kodeA => $isiA) {
                    if ($isiA['komponen'] === []) {
                        unset($peta[$kodeA]);
                    }
                }
                $data['petaAnalisa'] = $peta;
            }
        } elseif ($tab === 'bahan') {
            $kb = $this->kebutuhanBahan((int) $g['id']);
            $dipesan = [];
            foreach ($db->query(
                'SELECT d.bahan_id, SUM(d.qty) q FROM spk_detail d JOIN spk s ON s.id = d.spk_id AND s.is_deleted = 0 WHERE s.gedung_id = ? AND d.bahan_id IS NOT NULL AND d.is_deleted = 0  GROUP BY d.bahan_id',
                [$g['id']]
            )->getResultArray() as $r) {
                $dipesan[(int) $r['bahan_id']] = (float) $r['q'];
            }
            foreach ($kb['tertaut'] as &$b) {
                $b['harga'] = $this->hargaAcuan((int) $b['bahan_id']);
                $b['dipesan'] = $dipesan[(int) $b['bahan_id']] ?? 0;
            }
            $data['kebutuhan'] = $kb;
            $data['semuaBahan'] = $db->table('bahan')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->orderBy('nama')->get()->getResultArray();
        } elseif ($tab === 'upah') {
            $data['kebutuhan_upah'] = $this->kebutuhanUpah((int) $g['id']);
            $dibayar = [];
            foreach ($db->table('upah_bayar')->select('jenis_tenaga, SUM(orang_hari) oh, SUM(jumlah) jml')
                         ->where(['sekolah_id' => $this->sid(), 'gedung_id' => $g['id'], 'is_deleted' => 0])->groupBy('jenis_tenaga')->get()->getResultArray() as $r) {
                $dibayar[$r['jenis_tenaga']] = $r;
            }
            $data['upah_dibayar'] = $dibayar;
        } elseif ($tab === 'realisasi') {
            $data['pekerjaan'] = $db->query(
                'SELECT p.*, COALESCE(SUM(r.volume), 0) AS volume_terealisasi
                 FROM pekerjaan p LEFT JOIN realisasi r ON r.pekerjaan_id = p.id AND r.is_deleted = 0
                 WHERE p.gedung_id = ? AND p.is_deleted = 0 GROUP BY p.id ORDER BY p.urutan, p.id',
                [$g['id']]
            )->getResultArray();
            foreach ($data['pekerjaan'] as &$pk) {
                $pk['vol_berjalan'] = $this->volBerjalan($pk);
            }
            unset($pk);
            $data['riwayat'] = $db->query(
                'SELECT r.*, p.nama AS nama_pekerjaan FROM realisasi r JOIN pekerjaan p ON p.id = r.pekerjaan_id
                 WHERE p.gedung_id = ? AND r.is_deleted = 0 AND p.is_deleted = 0 ORDER BY r.tanggal DESC, r.id DESC LIMIT 30',
                [$g['id']]
            )->getResultArray();
        }
        // Template Laporan aktif untuk konteks gedung (tombol render di header).
        try {
            $data['template_gedung'] = $db->table('laporan_template')->where(['sekolah_id' => $this->sid(), 'jenis' => 'gedung', 'aktif' => 1, 'is_deleted' => 0])->orderBy('nama')->get()->getResultArray();
        } catch (\Throwable $e) {
            $data['template_gedung'] = [];
        }
        return $this->tampil('gedung/detail', $data, 'Gedung: ' . $g['nama']);
    }

    /** Ubah volume satu pekerjaan; jumlah & nilai BOQ gedung dihitung ulang. */
    public function volumePekerjaan($pekerjaanId)
    {
        $db = $this->db();
        $p = $db->table('pekerjaan')->where(['id' => (int) $pekerjaanId, 'is_deleted' => 0])->get()->getRowArray();
        if ($p === null || $this->ambilGedung((int) $p['gedung_id']) === null) {
            return redirect()->to('/gedung')->with('galat', 'Pekerjaan tidak ditemukan.');
        }
        $volume = desimalIndo($this->request->getPost('volume'));
        // Volume tidak boleh di bawah realisasi tercatat (sisa negatif).
        $terealisasi = (float) ($db->query(
            'SELECT COALESCE(SUM(volume), 0) AS t FROM realisasi WHERE pekerjaan_id = ? AND is_deleted = 0',
            [(int) $pekerjaanId]
        )->getRowArray()['t'] ?? 0);
        if ($volume < $terealisasi - 0.0001) {
            return redirect()->to('/gedung/' . (int) $p['gedung_id'] . '/boq')->with('galat',
                'Volume ditolak: realisasi pekerjaan ini sudah tercatat ' . des2($terealisasi) . ' ' . ($p['satuan'] ?? '')
                . ' — volume tidak boleh lebih kecil dari itu. Koreksi realisasinya terlebih dahulu bila memang keliru.');
        }
        $db->table('pekerjaan')->where('id', (int) $pekerjaanId)->update([
            'volume' => $volume, 'jumlah' => $volume * (float) $p['harga_satuan'],
        ]);
        return redirect()->to('/gedung/' . (int) $p['gedung_id'] . '/boq')->with('sukses', 'Volume diperbarui; kebutuhan bahan & upah terhitung ulang.');
    }

    public function simpanPekerjaan()
    {
        $gid = (int) $this->request->getPost('gedung_id');
        if ($this->ambilGedung($gid) === null) {
            return $this->balasForm(false, 'Gedung tidak ditemukan.');
        }
        $volume = desimalIndo($this->request->getPost('volume'));
        $harga = angkaIndo($this->request->getPost('harga_satuan'));
        $kodeAnalisa = trim((string) $this->request->getPost('kode_analisa')) ?: null;
        $satuan = trim((string) $this->request->getPost('satuan')) ?: null;
        // Kode analisa wajib ada di master analisa — salah ketik membuat
        // pekerjaan diam-diam tidak tertaut kebutuhan bahan/upah.
        if ($kodeAnalisa !== null) {
            $analisa = $this->db()->table('analisa')->where(['sekolah_id' => $this->sid(), 'kode' => $kodeAnalisa, 'is_deleted' => 0])->get()->getRowArray();
            if ($analisa === null) {
                return $this->balasForm(false, 'Kode analisa "' . $kodeAnalisa . '" tidak ditemukan di master Analisa. Pilih dari daftar, atau kosongkan bila pekerjaan ini memang tanpa analisa.');
            }
            // Warisan: satuan & harga kosong diisi dari analisa terpilih.
            if ($satuan === null && ! empty($analisa['satuan'])) {
                $satuan = (string) $analisa['satuan'];
            }
            if ($harga <= 0) {
                $harga = $this->hargaAhspKode($kodeAnalisa) ?? (isset($analisa['harga_satuan']) ? (float) $analisa['harga_satuan'] : 0.0);
            }
        }
        $urut = (int) ($this->db()->query('SELECT COALESCE(MAX(urutan),0) m FROM pekerjaan WHERE gedung_id = ? AND is_deleted = 0', [$gid])->getRow()->m ?? 0) + 1;
        $this->db()->table('pekerjaan')->insert([
            'gedung_id' => $gid, 'bab' => trim((string) $this->request->getPost('bab')) ?: null,
            'nama' => trim((string) $this->request->getPost('nama')),
            'kode_analisa' => $kodeAnalisa,
            'analisa_id' => $this->analisaIdDariKode($kodeAnalisa),
            'volume' => $volume, 'satuan' => $satuan,
            'harga_satuan' => $harga, 'jumlah' => $volume * $harga, 'urutan' => $urut,
        ]);
        return $this->balasForm(true, 'Pekerjaan ditambahkan.', '/gedung/' . $gid . '/boq');
    }

    public function hapusPekerjaan($pekerjaanId)
    {
        $db = $this->db();
        $p = $db->table('pekerjaan')->where(['id' => (int) $pekerjaanId, 'is_deleted' => 0])->get()->getRowArray();
        if ($p === null || $this->ambilGedung((int) $p['gedung_id']) === null) {
            return redirect()->to('/gedung')->with('galat', 'Pekerjaan tidak ditemukan.');
        }
        $this->hapusLunak('realisasi', ['pekerjaan_id' => (int) $pekerjaanId]);
        $this->hapusLunak('pekerjaan', ['id' => (int) $pekerjaanId]);
        return redirect()->to('/gedung/' . (int) $p['gedung_id'] . '/boq')->with('sukses', 'Pekerjaan dihapus.');
    }

    /** Hapus massal pekerjaan tercentang pada satu gedung. */
    public function hapusPekerjaanMassal()
    {
        $gid = (int) $this->request->getPost('gedung_id');
        if ($this->ambilGedung($gid) === null) {
            return redirect()->to('/gedung')->with('galat', 'Gedung tidak ditemukan.');
        }
        $n = 0;
        foreach ($this->idsTerpilih() as $pid) {
            $p = $this->db()->table('pekerjaan')->where(['id' => $pid, 'gedung_id' => $gid, 'is_deleted' => 0])->get()->getRowArray();
            if ($p === null) {
                continue;
            }
            $this->hapusLunak('realisasi', ['pekerjaan_id' => $pid]);
            $this->hapusLunak('pekerjaan', ['id' => $pid]);
            $n++;
        }
        return redirect()->to('/gedung/' . $gid . '/boq')->with($n > 0 ? 'sukses' : 'galat',
            $n > 0 ? $n . ' pekerjaan terpilih dihapus; nilai BOQ dihitung ulang.' : 'Tidak ada pekerjaan yang diproses.');
    }

    /** Kosongkan BOQ satu gedung (semua pekerjaan + realisasinya). */
    public function kosongkanPekerjaan($gedungId)
    {
        if ($d = $this->penjagaPeran([])) {
            return $d;
        }
        $this->catatAudit('gedung', null, 'kosongkan', 'Modul dikosongkan oleh admin.');
        $gid = (int) $gedungId;
        if ($this->ambilGedung($gid) === null) {
            return redirect()->to('/gedung')->with('galat', 'Gedung tidak ditemukan.');
        }
        $ids = array_column($this->db()->table('pekerjaan')->select('id')
            ->where(['gedung_id' => $gid, 'is_deleted' => 0])->get()->getResultArray(), 'id');
        foreach ($ids as $pid) {
            $this->hapusLunak('realisasi', ['pekerjaan_id' => (int) $pid]);
            $this->hapusLunak('pekerjaan', ['id' => (int) $pid]);
        }
        return redirect()->to('/gedung/' . $gid . '/boq')->with('sukses', 'BOQ dikosongkan: ' . count($ids) . ' pekerjaan dihapus; nilai BOQ kini nol.');
    }

    /** Tautkan semua komponen bahan bernama sama (di sekolah ini) ke satu bahan master. */
    public function tautkan()
    {
        $nama = (string) $this->request->getPost('nama_komponen');
        $bahanId = (int) $this->request->getPost('bahan_id');
        $gid = (int) $this->request->getPost('gedung_id');
        $b = $this->db()->table('bahan')->where(['id' => $bahanId, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
        if ($b === null || $nama === '') {
            return redirect()->to('/gedung/' . $gid . '/bahan')->with('galat', 'Pilih bahan master yang sesuai.');
        }
        $this->db()->query(
            'UPDATE analisa_komponen ak JOIN analisa a ON a.id = ak.analisa_id
             SET ak.bahan_id = ? WHERE a.sekolah_id = ? AND ak.jenis = \'bahan\' AND ak.nama = ? AND ak.is_deleted = 0',
            [$bahanId, $this->sid(), $nama]
        );
        return redirect()->to('/gedung/' . $gid . '/bahan')->with('sukses', 'Komponen "' . $nama . '" tertaut ke ' . $b['kode'] . ' — ' . $b['nama'] . '.');
    }

    /** Catat kemajuan volume satu pekerjaan (tab Realisasi). */
    public function simpanRealisasi($pekerjaanId)
    {
        $db = $this->db();
        $p = $db->table('pekerjaan')->where(['id' => (int) $pekerjaanId, 'is_deleted' => 0])->get()->getRowArray();
        if ($p === null || $this->ambilGedung((int) $p['gedung_id']) === null) {
            return redirect()->to('/gedung')->with('galat', 'Pekerjaan tidak ditemukan.');
        }
        $volume = desimalIndo($this->request->getPost('volume'));
        if ($volume <= 0) {
            return redirect()->to('/gedung/' . (int) $p['gedung_id'] . '/realisasi')->with('galat', 'Volume realisasi harus lebih dari 0.');
        }
        // Batas RAB berjalan: realisasi kumulatif tidak boleh melewati
        // volume berjalan — kelebihan harus lewat revisi yang disahkan.
        $berjalan = $this->volBerjalan($p);
        $sudah = (float) ($db->query(
            'SELECT COALESCE(SUM(volume), 0) AS t FROM realisasi WHERE pekerjaan_id = ? AND is_deleted = 0',
            [(int) $pekerjaanId]
        )->getRowArray()['t'] ?? 0);
        if ($sudah + $volume > $berjalan + 0.0001) {
            return redirect()->to('/gedung/' . (int) $p['gedung_id'] . '/realisasi')->with('galat',
                'Realisasi ditolak: total menjadi ' . des2($sudah + $volume) . ' ' . $p['satuan']
                . ', melebihi volume RAB berjalan ' . des2($berjalan) . ' ' . $p['satuan']
                . '. Buat BA Revisi dan sahkan terlebih dahulu bila volume memang bertambah.');
        }
        $db->table('realisasi')->insert([
            'pekerjaan_id' => (int) $pekerjaanId,
            'tanggal' => (string) ($this->request->getPost('tanggal') ?: date('Y-m-d')),
            'volume' => $volume,
            'keterangan' => trim((string) $this->request->getPost('keterangan')) ?: null,
            'created_at' => waktuDb(),
        ]);
        return redirect()->to('/gedung/' . (int) $p['gedung_id'] . '/realisasi')->with('sukses', 'Kemajuan "' . $p['nama'] . '" dicatat.');
    }

    public function hapusRealisasi($realisasiId)
    {
        $db = $this->db();
        $r = $db->table('realisasi')->where(['id' => (int) $realisasiId, 'is_deleted' => 0])->get()->getRowArray();
        if ($r === null) {
            return redirect()->to('/gedung')->with('galat', 'Catatan realisasi tidak ditemukan.');
        }
        $p = $db->table('pekerjaan')->where('id', (int) $r['pekerjaan_id'])->get()->getRowArray();
        $this->hapusLunak('realisasi', ['id' => (int) $realisasiId]);
        return redirect()->to('/gedung/' . (int) ($p['gedung_id'] ?? 0) . '/realisasi')->with('sukses', 'Catatan realisasi dihapus.');
    }
}
