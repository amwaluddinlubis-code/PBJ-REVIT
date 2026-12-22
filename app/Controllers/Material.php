<?php

namespace App\Controllers;

class Material extends BaseController
{
    /**
     * Buku besar gabungan Buku Material: catatan KELUAR manual
     * (buku_material dengan keluar > 0; kolom masuk manual lama
     * diabaikan) + catatan MASUK otomatis dari BAST (barisMasukBast).
     * Digabung kronologis, lalu saldo berjalan per bahan dihitung atas
     * gabungan itu. Dipakai halaman Material dan cetak Buku Material.
     */
    private function bukuBesar(): array
    {
        $db = $this->db();
        $baris = [];
        foreach ($db->query(
            'SELECT m.*, b.kode, b.nama, b.satuan, g.nama AS gedung_nama FROM buku_material m
             JOIN bahan b ON b.id = m.bahan_id LEFT JOIN gedung g ON g.id = m.gedung_id
             WHERE b.sekolah_id = ? AND m.is_deleted = 0 AND b.is_deleted = 0 AND m.keluar > 0',
            [$this->sid()]
        )->getResultArray() as $r) {
            $r['masuk'] = 0.0;
            $r['otomatis'] = false;
            $baris[] = $r;
        }
        foreach ($this->barisMasukBast() as $r) {
            $baris[] = ['id' => null, 'tanggal' => $r['tanggal'], 'no_bpb' => 'BAST ' . $r['bast_urut'],
                'bahan_id' => (int) $r['bahan_id'], 'kode' => $r['kode'], 'nama' => $r['nama'], 'satuan' => $r['satuan'],
                'gedung_id' => null, 'gedung_nama' => null, 'masuk' => (float) $r['masuk'], 'keluar' => 0.0,
                'keterangan' => 'Otomatis dari BAST ' . $r['bast_urut'] . ' — SPK No. ' . fmtSpk($r['spk_nomor']), 'otomatis' => true,
                // Kunci sumber BAST untuk rincian per bahan di halaman
                // Material (cetakan mengabaikan kunci tambahan ini).
                'bast_urut' => $r['bast_urut'] ?? null, 'spk_nomor' => $r['spk_nomor'] ?? null,
                'bast_id' => $r['bast_id'] ?? null, 'spk_id' => $r['spk_id'] ?? null];
        }
        usort($baris, static function ($a, $b) {
            $ta = $a['tanggal'] ?? '9999-12-31';
            $tb = $b['tanggal'] ?? '9999-12-31';
            if ($ta !== $tb) {
                return strcmp((string) $ta, (string) $tb);
            }
            return ((int) ($a['otomatis'] ?? false) <=> (int) ($b['otomatis'] ?? false))
                ?: ((int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0));
        });
        // Saldo berjalan per bahan
        $saldo = [];
        foreach ($baris as &$r) {
            $saldo[$r['bahan_id']] = ($saldo[$r['bahan_id']] ?? 0) + (float) $r['masuk'] - (float) $r['keluar'];
            $r['sisa'] = $saldo[$r['bahan_id']];
        }
        unset($r);
        return $baris;
    }

    public function index()
    {
        // Sisa Bahan kini tab di Buku Material (penggabungan modul
        // 12 Des 2026); rute lama /sisa-bahan redirect ke sini.
        if ($this->request->getGet('tab') === 'sisa') {
            return $this->tabSisa();
        }
        $db = $this->db();
        $baris = $this->bukuBesar();
        // Tabel utama gabungan per bahan (keputusan Wilda 1 Des 2026):
        // satu baris per bahan — total masuk (penerimaan BAST), total
        // keluar (catatan manual), sisa stok — dihitung dari buku
        // besar yang sama (hitungan stok tidak berubah), lengkap
        // dengan rincian sumber masuk per BAST dan daftar keluarnya
        // untuk baris rincian di halaman.
        $gabungan = [];
        foreach ($baris as $r) {
            $bid = (int) $r['bahan_id'];
            if (! isset($gabungan[$bid])) {
                $gabungan[$bid] = ['bahan_id' => $bid, 'kode' => $r['kode'], 'nama' => $r['nama'], 'satuan' => $r['satuan'],
                    'masuk' => 0.0, 'keluar' => 0.0, 'sisa' => 0.0, 'rincian_masuk' => [], 'rincian_keluar' => []];
            }
            $gabungan[$bid]['masuk'] += (float) $r['masuk'];
            $gabungan[$bid]['keluar'] += (float) $r['keluar'];
            if (! empty($r['otomatis'])) {
                $gabungan[$bid]['rincian_masuk'][] = ['bast_urut' => $r['bast_urut'] ?? null, 'tanggal' => $r['tanggal'] ?? null,
                    'spk_nomor' => $r['spk_nomor'] ?? null, 'qty' => (float) $r['masuk'],
                    'bast_id' => $r['bast_id'] ?? null, 'spk_id' => $r['spk_id'] ?? null];
            } else {
                $gabungan[$bid]['rincian_keluar'][] = $r;
            }
        }
        foreach ($gabungan as &$g) {
            $g['sisa'] = $g['masuk'] - $g['keluar'];
        }
        unset($g);
        $gabungan = array_values($gabungan);
        usort($gabungan, static fn ($a, $b) => strcmp((string) $a['kode'], (string) $b['kode']));
        // Rekap KELUAR per gedung (hanya catatan keluar yang gedungnya terisi)
        $rekapGedung = $db->query(
            'SELECT g.nama AS gedung_nama, b.kode, b.nama, b.satuan, SUM(m.keluar) AS keluar
             FROM buku_material m JOIN bahan b ON b.id = m.bahan_id JOIN gedung g ON g.id = m.gedung_id
             WHERE b.sekolah_id = ? AND m.is_deleted = 0 AND b.is_deleted = 0 AND m.keluar > 0
             GROUP BY g.nama, b.kode, b.nama, b.satuan ORDER BY g.nama, b.kode',
            [$this->sid()]
        )->getResultArray();
        $bahan = $db->table('bahan')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->orderBy('kode')->get()->getResultArray();
        $gedung = $db->table('gedung')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->orderBy('nama')->get()->getResultArray();
        // Stok tersedia per bahan (penerimaan BAST − catatan keluar) —
        // pilihan bahan pada form catat HANYA menampilkan bahan berstok,
        // beserta sisa stoknya, agar pencatatan tidak salah bahan.
        $stok = $this->stokPerBahan();
        $bahanPilih = [];
        foreach ($bahan as $b) {
            $sisaStok = $stok[(int) $b['id']] ?? 0.0;
            if ($sisaStok > 0.0005) {
                $bahanPilih[] = $b + ['stok' => $sisaStok];
            }
        }
        // Kebutuhan bahan per gedung (dari BOQ gedung itu) dibandingkan
        // yang sudah keluar ke gedung itu — panel Kebutuhan per Gedung
        // dan petunjuk langsung pada form catat.
        $keluarGedung = [];
        foreach ($db->query(
            'SELECT m.gedung_id, m.bahan_id, SUM(m.keluar) AS qty FROM buku_material m
             JOIN bahan b ON b.id = m.bahan_id
             WHERE b.sekolah_id = ? AND m.is_deleted = 0 AND m.gedung_id IS NOT NULL
             GROUP BY m.gedung_id, m.bahan_id',
            [$this->sid()]
        )->getResultArray() as $r) {
            $keluarGedung[(int) $r['gedung_id']][(int) $r['bahan_id']] = (float) $r['qty'];
        }
        $petaBahan = [];
        foreach ($bahan as $b) {
            $petaBahan[(int) $b['id']] = $b;
        }
        $kebutuhanGedung = [];
        $petaInfo = [];
        $peruntukanSpk = $this->gabungPetaPeruntukan($this->peruntukanBoqPerGedung(), $this->peruntukanSpkPerGedung());
        foreach ($gedung as $g) {
            $gid = (int) $g['id'];
            $barisButuh = [];
            $tercatat = [];
            foreach ($this->kebutuhanBahan($gid)['tertaut'] ?? [] as $kb) {
                $bid = (int) $kb['bahan_id'];
                $keluar = $keluarGedung[$gid][$bid] ?? 0.0;
                $barisButuh[] = ['bahan_id' => $bid, 'kode' => $kb['kode'], 'nama' => $kb['nama'], 'satuan' => $kb['satuan'],
                    'butuh' => (float) $kb['qty_butuh'], 'keluar' => $keluar, 'sisa' => (float) $kb['qty_butuh'] - $keluar];
                $tercatat[$bid] = true;
            }
            // Peruntukan SPK (termasuk SPK manual di luar Rencana
            // Belanja): kebutuhan penjaga = max(BOQ, qty peruntukan
            // SPK) — bahan yang sengaja dibeli untuk pekerjaan
            // gedung ini diakui peruntukannya walau komponen
            // analisanya tidak tertaut bahan master (Paku Biasa
            // bowplank, 22 Des 2026).
            foreach ($peruntukanSpk[$gid] ?? [] as $bid => $pu) {
                $keluar = $keluarGedung[$gid][$bid] ?? 0.0;
                $ditemukan = false;
                foreach ($barisButuh as &$rPu) {
                    if ((int) $rPu['bahan_id'] === (int) $bid) {
                        $rPu['butuh'] = max((float) $rPu['butuh'], (float) $pu['qty']);
                        $rPu['sisa'] = $rPu['butuh'] - $keluar;
                        $rPu['label_peruntukan'] = $pu['label'];
                        $ditemukan = true;
                        break;
                    }
                }
                unset($rPu);
                if (! $ditemukan && isset($petaBahan[$bid])) {
                    $b = $petaBahan[$bid];
                    $barisButuh[] = ['bahan_id' => (int) $bid, 'kode' => $b['kode'], 'nama' => $b['nama'], 'satuan' => $b['satuan'],
                        'butuh' => (float) $pu['qty'], 'keluar' => $keluar, 'sisa' => (float) $pu['qty'] - $keluar,
                        'label_peruntukan' => $pu['label']];
                    $tercatat[$bid] = true;
                }
            }
            // Keluar yang tercatat ke gedung ini untuk bahan di luar
            // kebutuhan gedung — ditampilkan agar salah catat terlihat.
            foreach ($keluarGedung[$gid] ?? [] as $bid => $qty) {
                if (! isset($tercatat[$bid]) && $qty > 0 && isset($petaBahan[$bid])) {
                    $b = $petaBahan[$bid];
                    $barisButuh[] = ['bahan_id' => $bid, 'kode' => $b['kode'], 'nama' => $b['nama'], 'satuan' => $b['satuan'],
                        'butuh' => 0.0, 'keluar' => $qty, 'sisa' => -$qty];
                }
            }
            if ($barisButuh) {
                $totButuh = 0.0;
                $totSisa = 0.0;
                foreach ($barisButuh as $r) {
                    $totButuh += $r['butuh'];
                    $totSisa += $r['sisa'];
                }
                // Persentase sisa kebutuhan gedung ini — dasar urutan
                // panel (sisa terbesar lebih dulu) dan label pada grup.
                $persen = $totButuh > 0 ? $totSisa / $totButuh * 100 : -1.0;
                $kebutuhanGedung[] = ['gedung' => $g, 'baris' => $barisButuh, 'persen_sisa' => $persen];
                foreach ($barisButuh as $r) {
                    $petaInfo[$gid][$r['bahan_id']] = ['butuh' => $r['butuh'], 'keluar' => $r['keluar'], 'sisa' => $r['sisa'], 'satuan' => (string) ($r['satuan'] ?? ''), 'label_peruntukan' => (string) ($r['label_peruntukan'] ?? '')];
                }
            }
        }
        // Urutan panel: gedung dengan persentase sisa kebutuhan TERBESAR
        // lebih dulu (yang paling belum terpenuhi pekerjaannya).
        usort($kebutuhanGedung, static fn ($a, $b) => $b['persen_sisa'] <=> $a['persen_sisa']);
        // Modal Kebutuhan Gedung per bahan (keputusan AMWAL 12 Des
        // 2026): dari rincian masuk BAST, sel SPK membuka modal ini —
        // hanya bahan itu, per gedung yang membutuhkannya: Kebutuhan
        // (BOQ x koefisien, sumber sama panel di atas), Distribusi
        // (keluar tercatat ke gedung itu), Sisa = Kebutuhan −
        // Distribusi. Memakai hitungan panel yang sama, tanpa query
        // tambahan; gedung tanpa kebutuhan bahan itu tidak tampil.
        $kebutuhanPerBahan = [];
        foreach ($gabungan as $g) {
            if ($g['rincian_masuk'] === []) {
                continue;
            }
            $bid = (int) $g['bahan_id'];
            $barisModal = [];
            foreach ($kebutuhanGedung as $kg) {
                foreach ($kg['baris'] as $r) {
                    if ((int) $r['bahan_id'] === $bid && (float) $r['butuh'] > 0.0005) {
                        $barisModal[] = ['gedung_id' => (int) $kg['gedung']['id'],
                            'gedung' => (string) $kg['gedung']['nama'],
                            'butuh' => (float) $r['butuh'], 'distribusi' => (float) $r['keluar'],
                            'sisa' => (float) $r['butuh'] - (float) $r['keluar']];
                    }
                }
            }
            usort($barisModal, static fn ($a, $b) => strcmp($a['gedung'], $b['gedung']));
            $kebutuhanPerBahan[$bid] = ['kode' => $g['kode'], 'nama' => $g['nama'],
                'satuan' => $g['satuan'], 'baris' => $barisModal];
        }
        // Penjaga sumber/peruntukan + lencana stok menipis (13 Des
        // 2026): sisa kebutuhan total per bahan = jumlah sisa positif
        // per gedung; peruntukan = nama gedung berkebutuhan > 0.
        $petaSisaKebutuhan = [];
        $petaPeruntukan = [];
        $petaLabelPeruntukan = [];
        foreach ($kebutuhanGedung as $kg) {
            foreach ($kg['baris'] as $r) {
                if ((float) $r['butuh'] > 0.0005) {
                    $petaPeruntukan[(int) $r['bahan_id']][] = (string) $kg['gedung']['nama'];
                    if (! empty($r['label_peruntukan'])) {
                        $petaLabelPeruntukan[(int) $r['bahan_id']][(string) $kg['gedung']['nama']] = (string) $r['label_peruntukan'];
                    }
                    if ((float) $r['sisa'] > 0) {
                        $petaSisaKebutuhan[(int) $r['bahan_id']] = ($petaSisaKebutuhan[(int) $r['bahan_id']] ?? 0.0) + (float) $r['sisa'];
                    }
                }
            }
        }
        foreach ($gabungan as &$gMenipis) {
            $sisaButuhTotal = $petaSisaKebutuhan[(int) $gMenipis['bahan_id']] ?? 0.0;
            $gMenipis['sisa_kebutuhan_total'] = $sisaButuhTotal;
            $gMenipis['stok_menipis'] = statusStokMenipis((float) $gMenipis['sisa'], $sisaButuhTotal);
        }
        unset($gMenipis);
        // Saringan panel kebutuhan per gedung (GET f_gedung); peta petunjuk
        // form catat tetap memakai daftar lengkap.
        $fGedung = (int) ($this->request->getGet('f_gedung') ?? 0);
        $kebutuhanTampil = $fGedung > 0
            ? array_values(array_filter($kebutuhanGedung, static fn ($kg) => (int) $kg['gedung']['id'] === $fGedung))
            : $kebutuhanGedung;
        // Saran nomor BPB berikutnya (nomor angka terbesar + 1).
        $maxBpb = 0;
        foreach ($db->query(
            'SELECT m.no_bpb FROM buku_material m JOIN bahan b ON b.id = m.bahan_id WHERE b.sekolah_id = ? AND m.is_deleted = 0 AND m.no_bpb IS NOT NULL',
            [$this->sid()]
        )->getResultArray() as $r) {
            if (is_numeric(trim((string) $r['no_bpb']))) {
                $maxBpb = max($maxBpb, (int) trim((string) $r['no_bpb']));
            }
        }
        // Rekap pemakaian NON-GEDUNG: catatan keluar tanpa gedung tujuan
        // (gudang bersama / pemakaian umum), per bahan + stok tersedianya.
        $rekapNonGedung = [];
        foreach ($db->query(
            'SELECT b.id AS bahan_id, b.kode, b.nama, b.satuan, SUM(m.keluar) AS keluar
             FROM buku_material m JOIN bahan b ON b.id = m.bahan_id
             WHERE b.sekolah_id = ? AND m.is_deleted = 0 AND b.is_deleted = 0 AND m.keluar > 0 AND m.gedung_id IS NULL
             GROUP BY b.id, b.kode, b.nama, b.satuan ORDER BY b.kode',
            [$this->sid()]
        )->getResultArray() as $r) {
            $r['stok'] = $stok[(int) $r['bahan_id']] ?? 0.0;
            // Catatan keluar tanpa gedung bahan ini (dari buku besar
            // yang sama) untuk modal daftar pada tombol Ubah rekap
            // (keputusan AMWAL 13 Des 2026): tiap catatan diubah
            // lewat form Ubah Catatan Keluar yang sudah ada.
            $r['catatan'] = [];
            foreach ($gabungan as $g) {
                if ((int) $g['bahan_id'] !== (int) $r['bahan_id']) {
                    continue;
                }
                foreach ($g['rincian_keluar'] as $rk) {
                    if (empty($rk['gedung_id'])) {
                        $r['catatan'][] = $rk;
                    }
                }
            }
            $rekapNonGedung[] = $r;
        }
        // Rekomendasi tanggal keluar sebulan dengan tanggal masuk
        // (keputusan AMWAL 12 Des 2026): per bahan dari rincian masuk
        // BAST + total/terakhir keluarnya; untuk form Ubah dihitung
        // per catatan keluar dengan baris itu sendiri dikeluarkan
        // dari hitungan. Murni petunjuk form — tidak memblokir simpan
        // dan tidak mengubah stok/alokasi.
        $petaRekomendasi = [];
        $petaRekomendasiUbah = [];
        foreach ($gabungan as $g) {
            $masuk = array_map(static fn ($rm) => ['tanggal' => $rm['tanggal'] ?? null,
                'bast_urut' => $rm['bast_urut'] ?? null, 'spk_nomor' => $rm['spk_nomor'] ?? null,
                'qty' => (float) $rm['qty']], $g['rincian_masuk']);
            $terakhir = null;
            foreach ($g['rincian_keluar'] as $rk) {
                $t = substr((string) ($rk['tanggal'] ?? ''), 0, 10);
                if ($t !== '' && ($terakhir === null || $t > $terakhir)) {
                    $terakhir = $t;
                }
            }
            $rek = rekomendasiTanggalKeluar($masuk, (float) $g['keluar'], $terakhir, date('Y-m-d'));
            if ($rek !== null) {
                $petaRekomendasi[(int) $g['bahan_id']] = $rek;
            }
            foreach ($g['rincian_keluar'] as $rk) {
                $terakhirLain = null;
                foreach ($g['rincian_keluar'] as $lain) {
                    if ((int) $lain['id'] === (int) $rk['id']) {
                        continue;
                    }
                    $t = substr((string) ($lain['tanggal'] ?? ''), 0, 10);
                    if ($t !== '' && ($terakhirLain === null || $t > $terakhirLain)) {
                        $terakhirLain = $t;
                    }
                }
                $rekUbah = rekomendasiTanggalKeluar($masuk, (float) $g['keluar'] - (float) $rk['keluar'], $terakhirLain, date('Y-m-d'));
                if ($rekUbah !== null) {
                    $petaRekomendasiUbah[(int) $rk['id']] = $rekUbah;
                }
            }
        }
        return $this->tampil('material/index', ['gabungan' => $gabungan, 'bahan' => $bahan, 'gedung' => $gedung, 'rekap_gedung' => $rekapGedung,
            'peta_rekomendasi' => $petaRekomendasi, 'peta_rekomendasi_ubah' => $petaRekomendasiUbah,
            'rekap_non_gedung' => $rekapNonGedung, 'stok_bahan' => $stok,
            'bahan_pilih' => $bahanPilih, 'kebutuhan_gedung' => $kebutuhanTampil, 'semua_kebutuhan_gedung' => $kebutuhanGedung,
            'kebutuhan_per_bahan' => $kebutuhanPerBahan,
            'peta_sisa_kebutuhan' => $petaSisaKebutuhan, 'peta_peruntukan' => $petaPeruntukan, 'peta_label_peruntukan' => $petaLabelPeruntukan,
            'f_gedung' => $fGedung, 'peta_info' => $petaInfo, 'no_bpb_baru' => (string) ($maxBpb + 1)], 'Buku Material — Aplikasi PBJ Sekolah');
    }

    /**
     * Stok tersedia per bahan — definisi sama dengan Rencana Mingguan
     * (keputusan AMWAL 25 Nov 2026): penerimaan OTOMATIS dari BAST
     * (masukBastPerBahan) dikurangi catatan KELUAR Buku Material.
     * Catatan masuk manual TIDAK dihitung. Kunci: bahan_id.
     */
    private function stokPerBahan(): array
    {
        $db = $this->db();
        $stok = $this->masukBastPerBahan();
        foreach ($db->query(
            'SELECT m.bahan_id, SUM(m.keluar) AS keluar FROM buku_material m
             JOIN bahan b ON b.id = m.bahan_id
             WHERE b.sekolah_id = ? AND m.is_deleted = 0 GROUP BY m.bahan_id',
            [$this->sid()]
        )->getResultArray() as $r) {
            $stok[(int) $r['bahan_id']] = ($stok[(int) $r['bahan_id']] ?? 0.0) - (float) $r['keluar'];
        }
        return $stok;
    }

    /** Balasan form modal (pola balasForm): AJAX -> JSON {ok, pesan}. */
    private function balasForm(bool $ok, string $pesan)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['ok' => $ok, 'pesan' => $pesan]);
        }
        return $ok
            ? redirect()->to('material')->with('sukses', $pesan)
            : redirect()->back()->withInput()->with('galat', $pesan);
    }


    /**
     * Peruntukan bahan menurut SPK (termasuk SPK MANUAL di luar
     * Rencana Belanja — kasus Paku Biasa bowplank AMWAL 22 Des
     * 2026): rincian spk_detail_peruntukan (pekerjaan/gedung) dan,
     * untuk rincian tanpa baris peruntukan, gedung rincian/SPK-nya.
     * SPK Batal dikecualikan. Hasil [gedung_id][bahan_id] =>
     * ['qty'=>, 'label'=>] label menyebut pekerjaan + nomor SPK.
     * Kebutuhan penjaga = max(kebutuhan BOQ, qty peruntukan SPK)
     * agar SPK dari rencana tidak menghitung dobel, sedangkan
     * pembelian manual untuk pekerjaan tertentu tetap diakui.
     */
    private function peruntukanSpkPerGedung(): array
    {
        $db = $this->db();
        $hasil = [];
        $tambah = static function (array &$hasil, int $gid, int $bid, float $qty, string $label): void {
            if ($gid <= 0 || $bid <= 0 || $qty <= 0) {
                return;
            }
            if (! isset($hasil[$gid][$bid])) {
                $hasil[$gid][$bid] = ['qty' => 0.0, 'label' => []];
            }
            $hasil[$gid][$bid]['qty'] += $qty;
            if ($label !== '' && ! in_array($label, $hasil[$gid][$bid]['label'], true)) {
                $hasil[$gid][$bid]['label'][] = $label;
            }
        };
        if ($db->tableExists('spk_detail_peruntukan')) {
            foreach ($db->query(
                'SELECT COALESCE(pu.gedung_id, p.gedung_id, d.gedung_id, s.gedung_id) AS gid,
                        d.bahan_id AS bid, SUM(pu.qty) AS qty,
                        GROUP_CONCAT(DISTINCT p.nama SEPARATOR "; ") AS pekerjaan,
                        GROUP_CONCAT(DISTINCT s.nomor SEPARATOR ",") AS nomor_spk
                 FROM spk_detail_peruntukan pu
                 JOIN spk_detail d ON d.id = pu.detail_id AND d.is_deleted = 0 AND d.bahan_id IS NOT NULL
                 JOIN spk s ON s.id = d.spk_id AND s.is_deleted = 0 AND COALESCE(s.status, "") <> "Batal"
                 LEFT JOIN pekerjaan p ON p.id = pu.pekerjaan_id AND p.is_deleted = 0
                 WHERE pu.sekolah_id = ? AND pu.is_deleted = 0
                 GROUP BY gid, d.bahan_id',
                [$this->sid()]
            )->getResultArray() as $r) {
                $label = trim((string) ($r['pekerjaan'] ?? ''));
                $nomor = array_filter(array_map('intval', explode(',', (string) ($r['nomor_spk'] ?? ''))));
                $labelSpk = $nomor ? 'SPK ' . implode(', ', array_map(static fn ($n) => str_pad((string) $n, 3, '0', STR_PAD_LEFT), $nomor)) : '';
                $tambah($hasil, (int) $r['gid'], (int) $r['bid'], (float) $r['qty'],
                    trim($label . ($label !== '' && $labelSpk !== '' ? ' — ' : '') . $labelSpk));
            }
        }
        // Rincian SPK tanpa baris peruntukan (SPK manual lama): gedung
        // rincian/SPK menjadi peruntukannya.
        $adaPu = $db->tableExists('spk_detail_peruntukan')
            ? 'AND NOT EXISTS (SELECT 1 FROM spk_detail_peruntukan pu WHERE pu.detail_id = d.id AND pu.is_deleted = 0)'
            : '';
        foreach ($db->query(
            'SELECT COALESCE(d.gedung_id, s.gedung_id) AS gid, d.bahan_id AS bid, SUM(d.qty) AS qty,
                    GROUP_CONCAT(DISTINCT s.nomor SEPARATOR ",") AS nomor_spk
             FROM spk_detail d
             JOIN spk s ON s.id = d.spk_id AND s.is_deleted = 0 AND COALESCE(s.status, "") <> "Batal"
             WHERE s.sekolah_id = ? AND d.is_deleted = 0 AND d.bahan_id IS NOT NULL ' . $adaPu . '
             GROUP BY gid, d.bahan_id',
            [$this->sid()]
        )->getResultArray() as $r) {
            $nomor = array_filter(array_map('intval', explode(',', (string) ($r['nomor_spk'] ?? ''))));
            $tambah($hasil, (int) $r['gid'], (int) $r['bid'], (float) $r['qty'],
                $nomor ? 'SPK ' . implode(', ', array_map(static fn ($n) => str_pad((string) $n, 3, '0', STR_PAD_LEFT), $nomor)) : '');
        }
        foreach ($hasil as $gid => $perBahan) {
            foreach ($perBahan as $bid => $v) {
                $hasil[$gid][$bid]['label'] = implode('; ', $v['label']);
            }
        }
        return $hasil;
    }


    /**
     * Peruntukan bahan menurut komponen BOQ gedung (maksud AMWAL
     * 22 Des 2026): penjaga memeriksa bahan terhadap komponen
     * analisa pekerjaan BOQ gedung tujuan — termasuk bowplank yang
     * komponennya memuat paku — walau SPK-nya manual. Komponen
     * dikenali ke bahan master lewat bahan_id tertaut ATAU nama
     * setara (normalisasi huruf/tanda baca; nama bahan menjadi
     * awalan frasa komponen, mis. "Paku Biasa" pada "Paku Biasa
     * 12cm"), karena komponen perencana bisa belum tertaut atau
     * tertaut baris master duplikat. Hasil sama bentuknya dengan
     * peruntukanSpkPerGedung(): [gedung_id][bahan_id] qty+label
     * pekerjaan BOQ.
     */
    private function peruntukanBoqPerGedung(): array
    {
        $db = $this->db();
        $normal = static function (string $nama): string {
            $n = mb_strtolower(trim($nama));
            $n = preg_replace('/\([^)]*\)/', ' ', $n);
            $n = preg_replace('/[^a-z0-9]+/u', ' ', (string) $n);
            return trim(preg_replace('/\s+/', ' ', (string) $n));
        };
        $bahanByNama = [];
        $bahanList = [];
        foreach ($db->table('bahan')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getResultArray() as $b) {
            $bahanList[(int) $b['id']] = $b;
            $bahanByNama[$normal((string) $b['nama'])][] = (int) $b['id'];
        }
        $hasil = [];
        foreach ($db->query(
            "SELECT p.gedung_id AS gid, p.nama AS pekerjaan,
                    COALESCE(p.volume_revisi, p.volume) AS volume,
                    ak.nama AS komponen, ak.satuan AS satuan_komponen, ak.koefisien, ak.bahan_id
             FROM pekerjaan p
             JOIN gedung g ON g.id = p.gedung_id AND g.sekolah_id = ? AND g.is_deleted = 0
             JOIN analisa a ON (a.id = p.analisa_id OR (p.analisa_id IS NULL AND a.kode = p.kode_analisa AND a.sekolah_id = ?))
             JOIN analisa_komponen ak ON ak.analisa_id = a.id AND ak.jenis = 'bahan'
             WHERE p.is_deleted = 0 AND a.is_deleted = 0 AND ak.is_deleted = 0",
            [$this->sid(), $this->sid()]
        )->getResultArray() as $r) {
            $bidList = [];
            if (! empty($r['bahan_id']) && isset($bahanList[(int) $r['bahan_id']])) {
                $bidList[] = (int) $r['bahan_id'];
            }
            $namaKomp = $normal((string) $r['komponen']);
            foreach ($bahanByNama as $namaBahan => $ids) {
                if ($namaBahan === '' || $namaKomp === '') {
                    continue;
                }
                if ($namaKomp === $namaBahan || str_starts_with($namaKomp, $namaBahan . ' ')) {
                    foreach ($ids as $id) {
                        if (! in_array($id, $bidList, true)) {
                            $bidList[] = $id;
                        }
                    }
                }
            }
            foreach ($bidList as $bid) {
                $qty = (float) $r['volume'] * (float) $r['koefisien']
                    * $this->faktorSatuan($r['satuan_komponen'] ?? null, $bahanList[$bid]);
                if ($qty <= 0) {
                    continue;
                }
                $gid = (int) $r['gid'];
                if (! isset($hasil[$gid][$bid])) {
                    $hasil[$gid][$bid] = ['qty' => 0.0, 'label' => []];
                }
                $hasil[$gid][$bid]['qty'] += $qty;
                $label = 'BOQ: ' . trim((string) $r['pekerjaan']);
                if (! in_array($label, $hasil[$gid][$bid]['label'], true)) {
                    $hasil[$gid][$bid]['label'][] = $label;
                }
            }
        }
        foreach ($hasil as $gid => $perBahan) {
            foreach ($perBahan as $bid => $v) {
                // Label pekerjaan dibatasi agar kotak penjaga ringkas.
                $hasil[$gid][$bid]['label'] = implode('; ', array_slice($v['label'], 0, 3))
                    . (count($v['label']) > 3 ? '; +' . (count($v['label']) - 3) . ' pekerjaan lain' : '');
            }
        }
        return $hasil;
    }

    /** Gabung dua peta peruntukan (BOQ + SPK): qty terbesar, label digabung. */
    private function gabungPetaPeruntukan(array $a, array $b): array
    {
        foreach ($b as $gid => $perBahan) {
            foreach ($perBahan as $bid => $v) {
                if (! isset($a[$gid][$bid])) {
                    $a[$gid][$bid] = $v;
                    continue;
                }
                $a[$gid][$bid]['qty'] = max((float) $a[$gid][$bid]['qty'], (float) $v['qty']);
                $label = array_filter([(string) ($a[$gid][$bid]['label'] ?? ''), (string) ($v['label'] ?? '')]);
                $a[$gid][$bid]['label'] = implode(' · ', array_unique($label));
            }
        }
        return $a;
    }

    /**
     * Peta penjaga peruntukan untuk simpan tunggal/massal: info
     * kebutuhan per (gedung, bahan), sisa kebutuhan total per bahan,
     * dan nama gedung — sumber sama panel Kebutuhan per Gedung
     * (kebutuhanBahan BOQ vs keluar tercatat per gedung).
     */
    private function petaPenjaga(): array
    {
        $db = $this->db();
        $keluarGedung = [];
        foreach ($db->query(
            'SELECT m.gedung_id, m.bahan_id, SUM(m.keluar) AS qty FROM buku_material m
             JOIN bahan b ON b.id = m.bahan_id
             WHERE b.sekolah_id = ? AND m.is_deleted = 0 AND m.gedung_id IS NOT NULL
             GROUP BY m.gedung_id, m.bahan_id',
            [$this->sid()]
        )->getResultArray() as $r) {
            $keluarGedung[(int) $r['gedung_id']][(int) $r['bahan_id']] = (float) $r['qty'];
        }
        $info = [];
        $sisaTotal = [];
        $peruntukanSpk = $this->gabungPetaPeruntukan($this->peruntukanBoqPerGedung(), $this->peruntukanSpkPerGedung());
        $namaGedung = [];
        foreach ($db->table('gedung')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getResultArray() as $g) {
            $gid = (int) $g['id'];
            $namaGedung[$gid] = (string) $g['nama'];
            foreach ($this->kebutuhanBahan($gid)['tertaut'] ?? [] as $kb) {
                $bid = (int) $kb['bahan_id'];
                $butuh = (float) $kb['qty_butuh'];
                $sisa = $butuh - ($keluarGedung[$gid][$bid] ?? 0.0);
                $info[$gid][$bid] = ['butuh' => $butuh, 'sisa' => $sisa];
            }
            // Peruntukan SPK manual/rencana: max(BOQ, qty SPK).
            foreach ($peruntukanSpk[$gid] ?? [] as $bid => $pu) {
                $butuh = max((float) ($info[$gid][$bid]['butuh'] ?? 0.0), (float) $pu['qty']);
                $info[$gid][$bid] = ['butuh' => $butuh,
                    'sisa' => $butuh - ($keluarGedung[$gid][$bid] ?? 0.0),
                    'label_peruntukan' => $pu['label']];
            }
        }
        foreach ($info as $perBahan) {
            foreach ($perBahan as $bid => $v) {
                if ($v['butuh'] > 0.0005 && $v['sisa'] > 0) {
                    $sisaTotal[$bid] = ($sisaTotal[$bid] ?? 0.0) + $v['sisa'];
                }
            }
        }
        return ['info' => $info, 'sisa_total' => $sisaTotal, 'nama_gedung' => $namaGedung];
    }

    /** Peringatan penjaga satu baris keluar (helper murni Common). */
    private function peringatanBaris(array $bahan, float $qty, ?int $gedungId, array $peta, float $stok): array
    {
        return peringatanPenjagaKeluar(
            $qty,
            $gedungId !== null ? ($peta['nama_gedung'][$gedungId] ?? null) : null,
            $gedungId !== null ? ($peta['info'][$gedungId][(int) $bahan['id']] ?? null) : null,
            $stok,
            $peta['sisa_total'][(int) $bahan['id']] ?? 0.0,
            (string) ($bahan['satuan'] ?? '')
        );
    }

    public function simpan()
    {
        $db = $this->db();
        $bahanId = (int) $this->request->getPost('bahan_id');
        $bahan = $db->table('bahan')->where(['id' => $bahanId, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
        if (! $bahan) {
            return $this->balasForm(false, 'Bahan tidak ditemukan pada sekolah aktif.');
        }
        // Tanggal wajib (buku tanpa tanggal tidak bisa diurutkan/diaudit).
        $tanggal = trim((string) $this->request->getPost('tanggal'));
        if ($tanggal === '' || strtotime($tanggal) === false) {
            return $this->balasForm(false, 'Tanggal catatan wajib diisi.');
        }
        // Sejak 25 Nov 2026 form ini HANYA mencatat barang KELUAR; barang
        // masuk tercatat otomatis dari BAST (tanggal BAST).
        $keluar = desimalIndo($this->request->getPost('keluar'));
        if ($keluar <= 0) {
            return $this->balasForm(false, 'Isi jumlah Keluar terlebih dahulu — barang masuk kini tercatat otomatis dari BAST.');
        }
        // Validasi stok: yang keluar tidak boleh melebihi stok tersedia
        // (penerimaan BAST − yang sudah keluar) bahan itu.
        $stok = $this->stokPerBahan()[$bahanId] ?? 0.0;
        if (qtyLebih($keluar, $stok)) {
            return $this->balasForm(false, 'Keluar ' . des2($keluar) . ' ' . ($bahan['satuan'] ?? '')
                . ' melebihi stok tersedia ' . des2(max($stok, 0)) . ' ' . ($bahan['satuan'] ?? '')
                . ' untuk ' . $bahan['kode'] . ' — ' . $bahan['nama'] . '. Stok tersedia = penerimaan BAST dikurangi yang sudah keluar.');
        }
        $gedungId = (int) $this->request->getPost('gedung_id') ?: null;
        if ($gedungId !== null && $this->ambilGedung($gedungId) === null) {
            $gedungId = null;
        }
        // Penjaga peruntukan (13 Des 2026): gedung tujuan bukan
        // peruntukan bahan / qty melebihi sisa kebutuhan gedung itu
        // (non-gedung: melebihi stok/sisa kebutuhan total) wajib
        // konfirmasi eksplisit pengguna; tanpa konfirmasi ditolak,
        // dengan konfirmasi tercatat di audit.
        $peringatan = $this->peringatanBaris($bahan, $keluar, $gedungId, $this->petaPenjaga(), $stok);
        $dikonfirmasi = (string) $this->request->getPost('konfirmasi_penjaga') === '1';
        if ($peringatan !== [] && ! $dikonfirmasi) {
            return $this->balasForm(false, 'Penjaga peruntukan: ' . implode(' ', $peringatan)
                . ' Bila memang disengaja, konfirmasikan peringatan ini untuk tetap menyimpan.');
        }
        $this->db()->table('buku_material')->insert([
            'tanggal' => $tanggal,
            'no_bpb' => trim((string) $this->request->getPost('no_bpb')) ?: null,
            'bahan_id' => $bahanId,
            'gedung_id' => $gedungId,
            'masuk' => 0,
            'keluar' => $keluar,
            'keterangan' => trim((string) $this->request->getPost('keterangan')) ?: null,
            'created_at' => waktuDb(), 'updated_at' => waktuDb(),
        ]);
        if ($peringatan !== []) {
            $this->catatAudit('buku_material', (int) $this->db()->insertID(), 'keluar-penjaga',
                'Keluar dikonfirmasi melewati penjaga peruntukan: ' . $bahan['kode'] . ' — ' . $bahan['nama']
                . ' keluar ' . des2($keluar) . ' ' . ($bahan['satuan'] ?? '') . '. ' . implode(' ', $peringatan));
        }
        return $this->balasForm(true, 'Baris buku material dicatat.');
    }

    /**
     * Catat keluar BANYAK bahan sekaligus (keputusan AMWAL 13 Des
     * 2026): gedung tujuan + tanggal (+ No. BPB) diisi sekali, baris
     * bahan dinamis (bahan_id[]/keluar[]; keterangan_bersama satu field
     * untuk semua baris sejak 22 Des 2026, keterangan[] lama tetap diterima). Transaksional:
     * semua baris divalidasi dulu (bahan milik sekolah aktif, qty > 0,
     * total per bahan <= stok tersedia, sisa kronologis tidak negatif
     * pada tanggalnya — penjaga sama jalur tunggal) dan penjaga
     * peruntukan per baris; satu baris gagal = semua batal dengan
     * pesan menyebut barisnya. Peringatan penjaga wajib konfirmasi
     * eksplisit (konfirmasi_penjaga=1) dan tercatat di audit.
     */
    public function simpanMassal()
    {
        $db = $this->db();
        $tanggal = trim((string) $this->request->getPost('tanggal'));
        if ($tanggal === '' || strtotime($tanggal) === false) {
            return $this->balasForm(false, 'Tanggal catatan wajib diisi.');
        }
        $gedungId = (int) $this->request->getPost('gedung_id') ?: null;
        if ($gedungId !== null && $this->ambilGedung($gedungId) === null) {
            return $this->balasForm(false, 'Gedung tujuan tidak ditemukan pada sekolah aktif.');
        }
        $ids = (array) $this->request->getPost('bahan_id');
        $qtys = (array) $this->request->getPost('keluar');
        $kets = (array) $this->request->getPost('keterangan');
        $ketBersama = trim((string) $this->request->getPost('keterangan_bersama'));
        $baris = [];
        foreach ($ids as $i => $idMentah) {
            $bahanId = (int) $idMentah;
            $qty = desimalIndo($qtys[$i] ?? null);
            if ($bahanId <= 0 && $qty <= 0) {
                continue; // baris kosong diabaikan
            }
            $baris[] = ['nomor' => count($baris) + 1, 'bahan_id' => $bahanId, 'keluar' => $qty,
                'keterangan' => ($ketBersama !== '' ? $ketBersama : trim((string) ($kets[$i] ?? ''))) ?: null];
        }
        if ($baris === []) {
            return $this->balasForm(false, 'Isi minimal satu baris bahan yang keluar.');
        }
        $stokPeta = $this->stokPerBahan();
        $totalPerBahan = [];
        foreach ($baris as &$b) {
            $bahan = $db->table('bahan')->where(['id' => $b['bahan_id'], 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
            if (! $bahan) {
                return $this->balasForm(false, 'Baris ' . $b['nomor'] . ': bahan tidak ditemukan pada sekolah aktif. Semua baris dibatalkan.');
            }
            if ($b['keluar'] <= 0) {
                return $this->balasForm(false, 'Baris ' . $b['nomor'] . ' (' . $bahan['kode'] . ' — ' . $bahan['nama']
                    . '): isi jumlah keluar terlebih dahulu. Semua baris dibatalkan.');
            }
            $b['bahan'] = $bahan;
            $totalPerBahan[$b['bahan_id']] = ($totalPerBahan[$b['bahan_id']] ?? 0.0) + $b['keluar'];
        }
        unset($b);
        foreach ($totalPerBahan as $bahanId => $total) {
            $stok = $stokPeta[$bahanId] ?? 0.0;
            if (qtyLebih($total, $stok)) {
                $contoh = null;
                foreach ($baris as $b) {
                    if ($b['bahan_id'] === $bahanId) {
                        $contoh = $b;
                        break;
                    }
                }
                return $this->balasForm(false, 'Baris ' . $contoh['nomor'] . ' (' . $contoh['bahan']['kode'] . ' — '
                    . $contoh['bahan']['nama'] . '): total keluar ' . des2($total) . ' ' . ($contoh['bahan']['satuan'] ?? '')
                    . ' melebihi stok tersedia ' . des2(max($stok, 0)) . ' ' . ($contoh['bahan']['satuan'] ?? '')
                    . '. Semua baris dibatalkan.');
            }
            // Sisa kronologis pada tanggal keluar tidak boleh negatif
            // (penjaga sama form Ubah): sisipkan semua baris bahan ini.
            $baru = [];
            foreach ($baris as $b) {
                if ($b['bahan_id'] === $bahanId) {
                    $baru[] = ['tanggal' => $tanggal, 'keluar' => $b['keluar']];
                }
            }
            $sebelum = $this->sisaMinimumBahan($bahanId, null, null);
            $sesudah = $this->sisaMinimumBahan($bahanId, null, $baru);
            if (qtyNegatif($sesudah['min']) && qtyLebih($sebelum['min'], $sesudah['min'])) {
                $contoh = $baris[array_search($bahanId, array_column($baris, 'bahan_id'), true)];
                return $this->balasForm(false, 'Baris ' . $contoh['nomor'] . ' (' . $contoh['bahan']['kode'] . ' — '
                    . $contoh['bahan']['nama'] . '): keluar pada ' . tgl($tanggal)
                    . ' membuat sisa stok negatif (' . des2($sesudah['min']) . ' ' . ($contoh['bahan']['satuan'] ?? '')
                    . ') — stok pada tanggal itu belum mencukupi. Semua baris dibatalkan.');
            }
        }
        // Penjaga peruntukan per baris (qty gabungan per bahan untuk
        // baris bahan yang sama agar tidak lolos terpecah).
        $peta = $this->petaPenjaga();
        $peringatanSemua = [];
        $sudahDinilai = [];
        foreach ($baris as $b) {
            if (isset($sudahDinilai[$b['bahan_id']])) {
                continue;
            }
            $sudahDinilai[$b['bahan_id']] = true;
            foreach ($this->peringatanBaris($b['bahan'], $totalPerBahan[$b['bahan_id']], $gedungId, $peta, $stokPeta[$b['bahan_id']] ?? 0.0) as $w) {
                $peringatanSemua[] = 'Baris ' . $b['nomor'] . ' (' . $b['bahan']['kode'] . ' — ' . $b['bahan']['nama'] . '): ' . $w;
            }
        }
        $dikonfirmasi = (string) $this->request->getPost('konfirmasi_penjaga') === '1';
        if ($peringatanSemua !== [] && ! $dikonfirmasi) {
            return $this->balasForm(false, 'Penjaga peruntukan: ' . implode(' ', $peringatanSemua)
                . ' Bila memang disengaja, konfirmasikan peringatan ini untuk tetap menyimpan. Semua baris dibatalkan.');
        }
        $noBpb = trim((string) $this->request->getPost('no_bpb')) ?: null;
        $db->transStart();
        $idTerakhir = null;
        foreach ($baris as $b) {
            $db->table('buku_material')->insert([
                'tanggal' => $tanggal,
                'no_bpb' => $noBpb,
                'bahan_id' => $b['bahan_id'],
                'gedung_id' => $gedungId,
                'masuk' => 0,
                'keluar' => $b['keluar'],
                'keterangan' => $b['keterangan'],
                'created_at' => waktuDb(), 'updated_at' => waktuDb(),
            ]);
            $idTerakhir = (int) $db->insertID();
        }
        $db->transComplete();
        if ($db->transStatus() === false) {
            return $this->balasForm(false, 'Gagal menyimpan keluar massal — semua baris dibatalkan.');
        }
        if ($peringatanSemua !== []) {
            $this->catatAudit('buku_material', $idTerakhir, 'keluar-penjaga',
                'Keluar massal dikonfirmasi melewati penjaga peruntukan (' . count($baris) . ' baris): '
                . implode(' ', $peringatanSemua));
        }
        return $this->balasForm(true, count($baris) . ' baris keluar bahan dicatat sekaligus.');
    }

    /**
     * Sisa berjalan TERENDAH pada urutan kronologis buku besar satu
     * bahan (urutan sama dengan bukuBesar(): tanggal, lalu baris
     * manual sebelum baris BAST pada tanggal yang sama, lalu id).
     * $kecualiId mengeluarkan satu baris keluar dari hitungan dan
     * $barisBaru (['tanggal' => ..., 'keluar' => ...]) menyisipkan
     * baris penggantinya — dipakai penjaga ubah agar perubahan tidak
     * membuat sisa negatif di tengah urutan. Hasil: sisa minimum +
     * tanggal terjadinya.
     */
    private function sisaMinimumBahan(int $bahanId, ?int $kecualiId, ?array $barisBaru): array
    {
        $peristiwa = [];
        foreach ($this->barisMasukBast() as $r) {
            if ((int) $r['bahan_id'] === $bahanId) {
                $peristiwa[] = ['tanggal' => $r['tanggal'] ?? '9999-12-31', 'delta' => (float) $r['masuk'], 'otomatis' => true, 'id' => 0];
            }
        }
        foreach ($this->db()->query(
            'SELECT m.id, m.tanggal, m.keluar FROM buku_material m JOIN bahan b ON b.id = m.bahan_id
             WHERE b.sekolah_id = ? AND m.bahan_id = ? AND m.is_deleted = 0 AND m.keluar > 0',
            [$this->sid(), $bahanId]
        )->getResultArray() as $r) {
            if ($kecualiId !== null && (int) $r['id'] === $kecualiId) {
                continue;
            }
            $peristiwa[] = ['tanggal' => $r['tanggal'] ?? '9999-12-31', 'delta' => -(float) $r['keluar'], 'otomatis' => false, 'id' => (int) $r['id']];
        }
        if ($barisBaru !== null) {
            // Satu baris (ubah) atau daftar baris (keluar massal).
            $daftarBaru = isset($barisBaru['tanggal']) ? [$barisBaru] : $barisBaru;
            foreach ($daftarBaru as $bb) {
                $peristiwa[] = ['tanggal' => $bb['tanggal'], 'delta' => -(float) $bb['keluar'], 'otomatis' => false, 'id' => $kecualiId ?? 0];
            }
        }
        usort($peristiwa, static function ($a, $b) {
            if ($a['tanggal'] !== $b['tanggal']) {
                return strcmp((string) $a['tanggal'], (string) $b['tanggal']);
            }
            return ((int) $a['otomatis'] <=> (int) $b['otomatis']) ?: ($a['id'] <=> $b['id']);
        });
        $sisa = 0.0;
        $min = 0.0;
        $tglMin = null;
        foreach ($peristiwa as $p) {
            $sisa += $p['delta'];
            if ($sisa < $min) {
                $min = $sisa;
                $tglMin = (string) $p['tanggal'];
            }
        }
        return ['min' => $min, 'tanggal' => $tglMin];
    }

    /**
     * Ubah baris KELUAR manual Buku Material (keputusan Wilda 1 Des
     * 2026). Hanya baris keluar manual milik sekolah aktif yang bisa
     * diubah — baris masuk otomatis dari BAST tidak punya baris di
     * buku_material sehingga tidak bisa dituju dari sini, dan catatan
     * masuk manual lama (keluar = 0) ditolak syarat keluar > 0.
     * Validasi mengikuti simpan() (bahan milik sekolah, tanggal wajib,
     * keluar > 0, gedung divalidasi) ditambah penjaga sisa kronologis:
     * hasil ubahan tidak boleh membuat sisa berjalan bahan tujuan
     * negatif (atau lebih buruk dari keadaan sebelum diubah, untuk
     * data lama yang sudah negatif). Peran sama dengan simpan()
     * (tanpa penjagaPeran tambahan); perubahan tercatat di audit.
     */
    public function perbarui()
    {
        $db = $this->db();
        $id = (int) $this->request->getPost('id');
        $lama = $db->query(
            'SELECT m.*, b.kode, b.nama, b.satuan FROM buku_material m JOIN bahan b ON b.id = m.bahan_id
             WHERE m.id = ? AND b.sekolah_id = ? AND m.is_deleted = 0 AND m.keluar > 0',
            [$id, $this->sid()]
        )->getRowArray();
        if (! $lama) {
            return $this->balasForm(false, 'Baris catatan keluar tidak ditemukan — hanya catatan keluar manual yang bisa diubah; baris masuk dari BAST diubah lewat dokumen BAST-nya.');
        }
        $bahanId = (int) $this->request->getPost('bahan_id');
        $bahan = $db->table('bahan')->where(['id' => $bahanId, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
        if (! $bahan) {
            return $this->balasForm(false, 'Bahan tidak ditemukan pada sekolah aktif.');
        }
        $tanggal = trim((string) $this->request->getPost('tanggal'));
        if ($tanggal === '' || strtotime($tanggal) === false) {
            return $this->balasForm(false, 'Tanggal catatan wajib diisi.');
        }
        $keluar = desimalIndo($this->request->getPost('keluar'));
        if ($keluar <= 0) {
            return $this->balasForm(false, 'Isi jumlah Keluar terlebih dahulu — barang masuk tercatat otomatis dari BAST.');
        }
        // Penjaga sisa kronologis pada bahan tujuan: bandingkan sisa
        // berjalan terendah sebelum diubah (baris lama apa adanya bila
        // bahan sama; tanpa baris ini bila bahan diganti) dengan
        // sesudah diubah (baris lama diganti nilai baru).
        $sebelum = $bahanId === (int) $lama['bahan_id']
            ? $this->sisaMinimumBahan($bahanId, null, null)
            : $this->sisaMinimumBahan($bahanId, $id, null);
        $sesudah = $this->sisaMinimumBahan($bahanId, $id, ['tanggal' => $tanggal, 'keluar' => $keluar]);
        if (qtyNegatif($sesudah['min']) && qtyLebih($sebelum['min'], $sesudah['min'])) {
            return $this->balasForm(false, 'Perubahan ini membuat sisa stok ' . $bahan['kode'] . ' — ' . $bahan['nama']
                . ' negatif (' . des2($sesudah['min']) . ' ' . ($bahan['satuan'] ?? '')
                . ' pada ' . tgl($sesudah['tanggal']) . ') — jumlah keluar melebihi stok yang tersedia pada tanggal itu. Kurangi jumlah keluar atau mundurkan tanggalnya sesudah penerimaan BAST.');
        }
        $gedungId = (int) $this->request->getPost('gedung_id') ?: null;
        if ($gedungId !== null && $this->ambilGedung($gedungId) === null) {
            $gedungId = null;
        }
        $db->table('buku_material')->where('id', $id)->update([
            'tanggal' => $tanggal,
            'no_bpb' => trim((string) $this->request->getPost('no_bpb')) ?: null,
            'bahan_id' => $bahanId,
            'gedung_id' => $gedungId,
            'keluar' => $keluar,
            'keterangan' => trim((string) $this->request->getPost('keterangan')) ?: null,
            'updated_at' => waktuDb(),
        ]);
        $this->catatAudit('buku_material', $id, 'ubah',
            'Catatan keluar diubah: ' . $lama['kode'] . ' — ' . $lama['nama'] . ' keluar '
            . des2((float) $lama['keluar']) . ' → ' . des2($keluar) . ' ' . ($bahan['satuan'] ?? '')
            . ($bahanId !== (int) $lama['bahan_id'] ? ', bahan diganti ke ' . $bahan['kode'] . ' — ' . $bahan['nama'] : '')
            . ', tanggal ' . tgl($lama['tanggal'] ?? null) . ' → ' . tgl($tanggal) . '.');
        return $this->balasForm(true, 'Baris buku material diperbarui.');
    }

    public function hapus($id)
    {
        $this->hapusLunak('buku_material', ['id' => (int) $id]);
        return redirect()->to('material')->with('sukses', 'Baris dihapus.');
    }

    public function hapusMassal()
    {
        $n = 0;
        foreach ($this->idsTerpilih() as $id) {
            $milik = (int) $this->db()->query(
                'SELECT COUNT(*) j FROM buku_material m JOIN bahan b ON b.id = m.bahan_id WHERE m.id = ? AND b.sekolah_id = ? AND m.is_deleted = 0',
                [$id, $this->sid()]
            )->getRow()->j;
            if ($milik > 0) {
                $this->hapusLunak('buku_material', ['id' => $id]);
                $n++;
            }
        }
        return redirect()->to('material')->with($n > 0 ? 'sukses' : 'galat',
            $n > 0 ? $n . ' baris buku material terpilih dihapus.' : 'Tidak ada baris yang diproses.');
    }

    public function kosongkan()
    {
        if ($d = $this->penjagaPeran([])) {
            return $d;
        }
        $this->catatAudit('buku_material', null, 'kosongkan', 'Modul dikosongkan oleh admin.');
        $n = (int) $this->db()->query(
            'SELECT COUNT(*) j FROM buku_material m JOIN bahan b ON b.id = m.bahan_id WHERE b.sekolah_id = ? AND m.is_deleted = 0',
            [$this->sid()]
        )->getRow()->j;
        $this->hapusLunak('buku_material', fn ($b) => $b->whereIn('bahan_id',
            $this->db()->table('bahan')->select('id')->where('sekolah_id', $this->sid())));
        return redirect()->to('material')->with('sukses', 'Buku material dikosongkan: ' . $n . ' baris dihapus.');
    }

    /**
     * Cetak Buku Material: ringkasan saldo akhir per bahan + rincian
     * kronologis per bahan (dokumen BAST untuk masuk, BPB untuk
     * keluar) — desain ulang 22 Des 2026 supaya mudah dipahami.
     */
    public function cetak()
    {
        return view('cetak/buku_material', $this->dataCetakBukuMaterial() + [
            'idn' => $this->sekolahAktif(),
        ]);
    }

    /**
     * Data cetak Buku Material (desain ulang 22 Des 2026 agar mudah
     * dipahami): per bahan baris kronologis + total masuk/keluar/sisa
     * akhir (ringkasan = subtotal = rincian, dari buku besar yang
     * sama), periode transaksi, dan nama penyedia sumber masuk.
     * Angka/logika stok tidak berubah.
     */
    protected function dataCetakBukuMaterial(): array
    {
        $penyedia = [];
        foreach ($this->db()->query(
            'SELECT s.id, COALESCE(NULLIF(TRIM(s.penerima_manual), ""), p.nama) AS nama
             FROM spk s LEFT JOIN penyedia p ON p.id = s.penyedia_id
             WHERE s.sekolah_id = ? AND s.is_deleted = 0',
            [$this->sid()]
        )->getResultArray() as $r) {
            $penyedia[(int) $r['id']] = $r['nama'];
        }
        $perBahan = [];
        $awal = $akhir = null;
        foreach ($this->bukuBesar() as $r) {
            $bid = (int) $r['bahan_id'];
            if (! isset($perBahan[$bid])) {
                $perBahan[$bid] = ['bahan' => ['kode' => $r['kode'], 'nama' => $r['nama'], 'satuan' => $r['satuan']],
                    'baris' => [], 'total_masuk' => 0.0, 'total_keluar' => 0.0, 'sisa_akhir' => 0.0];
            }
            if (! empty($r['otomatis'])) {
                $r['penyedia'] = $penyedia[(int) ($r['spk_id'] ?? 0)] ?? null;
            }
            $perBahan[$bid]['baris'][] = $r;
            $perBahan[$bid]['total_masuk'] += (float) $r['masuk'];
            $perBahan[$bid]['total_keluar'] += (float) $r['keluar'];
            $perBahan[$bid]['sisa_akhir'] = (float) $r['sisa'];
            if (! empty($r['tanggal'])) {
                $awal = $awal === null || $r['tanggal'] < $awal ? $r['tanggal'] : $awal;
                $akhir = $akhir === null || $r['tanggal'] > $akhir ? $r['tanggal'] : $akhir;
            }
        }
        uasort($perBahan, static fn ($a, $b) => strcmp((string) $a['bahan']['kode'], (string) $b['bahan']['kode']));
        return ['perBahan' => array_values($perBahan), 'periode_awal' => $awal, 'periode_akhir' => $akhir,
            'tanggal_cetak' => date('Y-m-d')];
    }

    /** Rute lama Sisa Bahan: redirect ke tab Sisa Bahan di Buku Material. */
    public function sisa()
    {
        $tujuan = 'material?tab=sisa' . ($this->request->getGet('semua') === '1' ? '&semua=1' : '');
        return redirect()->to($tujuan);
    }

    private function tabSisa()
    {
        $bahan = $this->db()->query(
            'SELECT b.id, b.kode, b.nama, b.satuan,
                    (b.qty_rkb+b.qty_adm+b.qty_toilet) AS qty_warisan,
                    (SELECT COALESCE(SUM(d.qty),0) FROM spk_detail d WHERE d.bahan_id = b.id AND d.is_deleted = 0) AS masuk_spk,
                    (SELECT COALESCE(SUM(m.masuk),0) FROM buku_material m WHERE m.bahan_id = b.id AND m.is_deleted = 0) AS gudang_masuk,
                    (SELECT COALESCE(SUM(m.keluar),0) FROM buku_material m WHERE m.bahan_id = b.id AND m.is_deleted = 0) AS gudang_keluar
             FROM bahan b WHERE b.sekolah_id = ? AND b.is_deleted = 0 ORDER BY b.kode',
            [$this->sid()]
        )->getResultArray();
        // Patokan qty RAB sama persis dengan Master Bahan & Dashboard:
        // kebutuhan BOQ x koefisien analisa untuk bahan tertaut pekerjaan
        // gedung didanai; kolom warisan qty_rkb/adm/toilet (selalu 0 pada
        // sekolah hasil impor perencana) hanya untuk bahan lainnya.
        $petaButuh = [];
        foreach ($this->kebutuhanBahanSekolah()['tertaut'] as $b) {
            $petaButuh[(int) $b['bahan_id']] = (float) $b['qty_butuh'];
        }
        // Stok gudang = penerimaan BAST − catatan keluar (masuk manual
        // Buku Material tidak dihitung lagi — keputusan AMWAL 25 Nov 2026).
        $petaMasukBast = $this->masukBastPerBahan();
        foreach ($bahan as &$b) {
            $b['qty_rab'] = $petaButuh[(int) $b['id']] ?? (float) $b['qty_warisan'];
            $b['gudang_masuk'] = $petaMasukBast[(int) $b['id']] ?? 0.0;
        }
        unset($b);
        // Bahan tanpa kebutuhan (Qty RAB 0 dan belum pernah masuk SPK)
        // disembunyikan secara bawaan supaya daftar fokus ke bahan yang
        // benar-benar dipakai gedung didanai; ?semua=1 membukanya kembali.
        // Bahan ber-Qty RAB 0 yang sudah terlanjur masuk SPK (status
        // Melebihi RAB) TIDAK ikut disembunyikan.
        $tampilSemua = $this->request->getGet('semua') === '1';
        $jmlSembunyi = 0;
        foreach ($bahan as $b) {
            if (qtyNol($b['qty_rab']) && qtyNol($b['masuk_spk'])) {
                $jmlSembunyi++;
            }
        }
        if (! $tampilSemua && $jmlSembunyi > 0) {
            $bahan = array_values(array_filter($bahan, static fn ($b) => ! (qtyNol($b['qty_rab']) && qtyNol($b['masuk_spk']))));
        }
        return $this->tampil('material/sisa', ['bahan' => $bahan, 'jmlSembunyi' => $jmlSembunyi, 'tampilSemua' => $tampilSemua, 'tab_sisa' => true], 'Sisa Bahan — Aplikasi PBJ Sekolah');
    }
}
