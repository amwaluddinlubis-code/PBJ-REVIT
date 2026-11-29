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
            'nilai_boq' => (float) str_replace(['.', ','], ['', '.'], (string) ($this->request->getPost('nilai_boq') ?? '')),
            'urutan' => $urut, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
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
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        // Nilai BOQ dokumen hanya berubah lewat form ini (atau impor) —
        // edit pekerjaan TIDAK menimpanya lagi.
        if ($this->request->getPost('nilai_boq') !== null) {
            $ubah['nilai_boq'] = (float) str_replace(['.', ','], ['', '.'], (string) $this->request->getPost('nilai_boq'));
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
                'SELECT d.bahan_id, SUM(d.qty) q FROM spk_detail d JOIN spk s ON s.id = d.spk_id AND s.is_deleted = 0 WHERE s.gedung_id = ? AND d.bahan_id IS NOT NULL AND d.is_deleted = 0' . $this->syaratSpkPenyedia('s') . ' GROUP BY d.bahan_id',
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
        $volume = (float) str_replace(',', '.', (string) $this->request->getPost('volume'));
        // Volume tidak boleh di bawah realisasi tercatat (sisa negatif).
        $terealisasi = (float) ($db->query(
            'SELECT COALESCE(SUM(volume), 0) AS t FROM realisasi WHERE pekerjaan_id = ? AND is_deleted = 0',
            [(int) $pekerjaanId]
        )->getRowArray()['t'] ?? 0);
        if ($volume < $terealisasi - 0.0001) {
            return redirect()->to('/gedung/' . (int) $p['gedung_id'] . '/boq')->with('galat',
                'Volume ditolak: realisasi pekerjaan ini sudah tercatat ' . number_format($terealisasi, 2, ',', '.') . ' ' . ($p['satuan'] ?? '')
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
        $volume = (float) str_replace(',', '.', (string) $this->request->getPost('volume'));
        $harga = (float) str_replace(['.', ','], ['', '.'], (string) $this->request->getPost('harga_satuan'));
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
        $volume = (float) str_replace(',', '.', (string) $this->request->getPost('volume'));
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
                'Realisasi ditolak: total menjadi ' . number_format($sudah + $volume, 2, ',', '.') . ' ' . $p['satuan']
                . ', melebihi volume RAB berjalan ' . number_format($berjalan, 2, ',', '.') . ' ' . $p['satuan']
                . '. Buat BA Revisi dan sahkan terlebih dahulu bila volume memang bertambah.');
        }
        $db->table('realisasi')->insert([
            'pekerjaan_id' => (int) $pekerjaanId,
            'tanggal' => (string) ($this->request->getPost('tanggal') ?: date('Y-m-d')),
            'volume' => $volume,
            'keterangan' => trim((string) $this->request->getPost('keterangan')) ?: null,
            'created_at' => date('Y-m-d H:i:s'),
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
