<?php

namespace App\Controllers;

/**
 * Rencana Mingguan: target volume pekerjaan per gedung untuk satu minggu.
 * Dari target dihitung daftar belanja bersih minggu itu:
 * kebutuhan kotor (target × koefisien analisa) − stok tersedia
 * (sudah diterima/BAST + saldo Buku Material) − pesanan berjalan
 * (SPK aktif yang belum di-BAST), plus kebutuhan upah dalam Oh.
 */
class RencanaMingguan extends BaseController
{
    protected function ambilRencana(int $id): ?array
    {
        $r = $this->db()->table('rencana_mingguan')
            ->where(['id' => $id, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
        return $r ?: null;
    }

    public function index()
    {
        $db = $this->db();
        $daftar = $db->query(
            'SELECT r.*, g.nama AS gedung_nama,
                    (SELECT COUNT(*) FROM rencana_mingguan_detail d WHERE d.rencana_id = r.id AND d.is_deleted = 0 AND d.volume_target > 0) AS jml_target
             FROM rencana_mingguan r JOIN gedung g ON g.id = r.gedung_id
             WHERE r.sekolah_id = ? AND r.is_deleted = 0 AND g.is_deleted = 0
             ORDER BY r.minggu_mulai DESC, r.id DESC',
            [$this->sid()]
        )->getResultArray();
        // Status selesai otomatis dari bahan keluar: rencana yang
        // kebutuhannya sudah terpenuhi >= 95% disembunyikan dari daftar
        // utama (tidak dihapus) agar yang tampil hanya yang masih perlu
        // direncanakan/dibandingkan dengan SPK.
        $pemenuhan = $this->pemenuhanRencana();
        $tampilSelesai = $this->request->getGet('selesai') === '1';
        $jmlSelesai = 0;
        foreach ($daftar as &$r) {
            $r['pemenuhan'] = $pemenuhan[(int) $r['id']] ?? ['persen' => null, 'selesai' => false, 'bahan' => []];
            if ($r['pemenuhan']['selesai']) {
                $jmlSelesai++;
            }
        }
        unset($r);
        $total = count($daftar);
        if (! $tampilSelesai) {
            $daftar = array_values(array_filter($daftar, static fn ($r) => ! $r['pemenuhan']['selesai']));
        }
        return $this->tampil('rencana_mingguan/index', [
            'daftar' => $daftar,
            'gedung' => $this->semuaGedung(),
            'tampil_selesai' => $tampilSelesai,
            'jml_selesai' => $jmlSelesai,
            'total_rencana' => $total,
        ], 'Rencana Mingguan — Aplikasi PBJ Sekolah');
    }

    public function buat()
    {
        $gedungId = (int) $this->request->getPost('gedung_id');
        $mulai = trim((string) $this->request->getPost('minggu_mulai'));
        if ($this->ambilGedung($gedungId) === null || $mulai === '') {
            return redirect()->to('rencana-mingguan')->with('galat', 'Pilih gedung dan tanggal mulai minggu terlebih dahulu.');
        }
        // Minggu selalu dinormalkan ke hari Seninnya agar satu minggu
        // kalender = satu rencana per gedung.
        $ts = strtotime($mulai);
        if ($ts === false) {
            return redirect()->to('rencana-mingguan')->with('galat', 'Tanggal mulai minggu tidak valid.');
        }
        $senin = date('Y-m-d', strtotime('monday this week', $ts));
        $ada = $this->db()->table('rencana_mingguan')
            ->where(['sekolah_id' => $this->sid(), 'gedung_id' => $gedungId, 'minggu_mulai' => $senin, 'is_deleted' => 0])
            ->get()->getRowArray();
        if ($ada !== null) {
            return redirect()->to('rencana-mingguan/' . (int) $ada['id'])->with('galat',
                'Rencana mingguan gedung ini untuk minggu mulai ' . tgl($senin) . ' sudah ada — dibuka rencana yang sudah ada agar tidak ganda.');
        }
        $mulai = $senin;
        $this->db()->table('rencana_mingguan')->insert([
            'sekolah_id' => $this->sid(), 'gedung_id' => $gedungId, 'minggu_mulai' => $mulai,
            'keterangan' => trim((string) $this->request->getPost('keterangan')) ?: null,
            'created_at' => waktuDb(), 'updated_at' => waktuDb(),
        ]);
        $id = (int) $this->db()->insertID();
        $this->catatAudit('rencana_mingguan', $id, 'buat', 'Rencana mingguan dibuat untuk gedung ' . ($this->ambilGedung($gedungId)['nama'] ?? '') . ', minggu mulai ' . $mulai . '.');
        return redirect()->to('rencana-mingguan/' . $id)->with('sukses', 'Rencana mingguan dibuat. Isi target volume pekerjaan minggu ini di bawah.');
    }

    public function hapus($id)
    {
        $r = $this->ambilRencana((int) $id);
        if ($r === null) {
            return redirect()->to('rencana-mingguan')->with('galat', 'Rencana tidak ditemukan.');
        }
        $this->hapusLunak('rencana_mingguan_detail', ['rencana_id' => (int) $id]);
        $this->hapusLunak('rencana_mingguan', ['id' => (int) $id, 'sekolah_id' => $this->sid()]);
        return redirect()->to('rencana-mingguan')->with('sukses', 'Rencana mingguan dihapus.');
    }

    public function simpanTarget($id)
    {
        $r = $this->ambilRencana((int) $id);
        if ($r === null) {
            return redirect()->to('rencana-mingguan')->with('galat', 'Rencana tidak ditemukan.');
        }
        $target = (array) $this->request->getPost('target');
        $map = [];
        foreach ($target as $pid => $nilai) {
            $map[(int) $pid] = max(0, desimalIndo($nilai));
        }
        // Peringatan (bukan blokir): target melebihi sisa volume pekerjaan.
        $lebih = [];
        foreach ($this->db()->table('pekerjaan')->where(['gedung_id' => (int) $r['gedung_id'], 'is_deleted' => 0])->get()->getResultArray() as $p) {
            $vol = $map[(int) $p['id']] ?? 0;
            if ($vol <= 0) {
                continue;
            }
            $terealisasi = (float) ($this->db()->query(
                'SELECT COALESCE(SUM(volume), 0) AS t FROM realisasi WHERE pekerjaan_id = ? AND is_deleted = 0',
                [(int) $p['id']]
            )->getRowArray()['t'] ?? 0);
            $sisa = $this->volBerjalan($p) - $terealisasi;
            if ($vol > $sisa + 0.0001) {
                $lebih[] = $p['nama'] . ' (target ' . des2($vol) . ' > sisa ' . des2(max(0, $sisa)) . ' ' . ($p['satuan'] ?? '') . ')';
            }
        }
        $this->db()->transStart();
        $this->terapkanTarget((int) $id, (int) $r['gedung_id'], $map);
        $this->db()->transComplete();
        $pesan = 'Target minggu ini disimpan. Daftar belanja bersih di bawah sudah dihitung ulang.';
        if ($lebih !== []) {
            $pesan .= ' Perhatian: target melebihi sisa volume pada ' . count($lebih) . ' pekerjaan — ' . implode('; ', array_slice($lebih, 0, 3)) . (count($lebih) > 3 ? '; …' : '') . '.';
        }
        return redirect()->to('rencana-mingguan/' . $id)->with('sukses', $pesan);
    }

    /** Terapkan peta target volume per pekerjaan (tambah/ubah/hidupkan/hapus lunak). */
    protected function terapkanTarget(int $rencanaId, int $gedungId, array $map): void
    {
        $db = $this->db();
        $sah = [];
        foreach ($db->table('pekerjaan')->select('id')->where(['gedung_id' => $gedungId, 'is_deleted' => 0])->get()->getResultArray() as $p) {
            $sah[(int) $p['id']] = true;
        }
        foreach ($map as $pid => $vol) {
            $pid = (int) $pid;
            if (! isset($sah[$pid])) {
                continue;
            }
            $vol = max(0, (float) $vol);
            $ada = $db->table('rencana_mingguan_detail')->where(['rencana_id' => $rencanaId, 'pekerjaan_id' => $pid])->get()->getRowArray();
            if ($vol <= 0) {
                if ($ada !== null && (int) $ada['is_deleted'] === 0) {
                    $this->hapusLunak('rencana_mingguan_detail', ['id' => (int) $ada['id']]);
                }
                continue;
            }
            if ($ada !== null) {
                $db->table('rencana_mingguan_detail')->where('id', (int) $ada['id'])->update([
                    'volume_target' => $vol, 'is_deleted' => 0, 'deleted_at' => null, 'updated_at' => waktuDb(),
                ]);
            } else {
                $db->table('rencana_mingguan_detail')->insert([
                    'rencana_id' => $rencanaId, 'pekerjaan_id' => $pid, 'volume_target' => $vol,
                    'created_at' => waktuDb(), 'updated_at' => waktuDb(),
                ]);
            }
        }
    }

    /** Normalisasi nama bab untuk pemetaan dokumen Kurva S ↔ BOQ aplikasi. */
    protected function normalBab(?string $bab): string
    {
        $s = strtoupper((string) $bab);
        $s = preg_replace('/[^A-Z0-9]+/', ' ', $s) ?? '';
        $s = trim(preg_replace('/\s+/', ' ', $s) ?? '');
        // Buang angka romawi bab di awal (I, II, III, IV, V, VI, ... XV).
        $s = preg_replace('/^(XV|IV|V?I{0,3}|IX|X) /', '', $s) ?? $s;
        return trim($s);
    }

    /**
     * Isi target otomatis dari rencana Kurva S resmi: untuk minggu kalender
     * yang memuat tanggal rencana ini, target per bab = rencana kumulatif
     * dokumen s.d. minggu itu dikurangi realisasi tercatat (kejar
     * ketertinggalan), lalu dibagi ke pekerjaan dalam bab menurut porsi
     * sisa nilainya. Target lama pada pekerjaan di luar bab terpetakan
     * tidak diubah.
     */
    public function targetKurva($id)
    {
        $r = $this->ambilRencana((int) $id);
        if ($r === null) {
            return redirect()->to('rencana-mingguan')->with('galat', 'Rencana tidak ditemukan.');
        }
        $h = $this->intiTargetKurva($r);
        if (! $h['ok']) {
            return redirect()->to('rencana-mingguan/' . $id)->with('galat', $h['pesan']);
        }
        return redirect()->to('rencana-mingguan/' . $id)->with('sukses', 'Target terisi dari Kurva S (minggu kalender ke-' . $h['ke'] . ', pola kejar ketertinggalan): ' . $h['jumlah'] . ' pekerjaan senilai ' . rp($h['total']) . '. Silakan sesuaikan bila perlu, lalu gunakan daftar belanja bersih di bawah.');
    }

    /**
     * Inti perhitungan "Ambil Target dari Kurva S" — dipakai targetKurva()
     * (tombol di Rencana Mingguan) dan Kurva::buatRencana() (tombol per
     * baris di halaman Kurva S) agar hanya ada satu jalur hitung target.
     * Mengisi target rencana dari rencana kumulatif Kurva S s.d. minggu
     * kalender yang memuat minggu_mulai rencana, dikurangi realisasi
     * tercatat (pola kejar ketertinggalan), dibagi ke pekerjaan menurut
     * porsi sisa nilai babnya. Target tersimpan di rencana_mingguan_detail
     * — dari sanalah daftar belanja rencana itu dihitung, jadi setiap
     * rencana belanja selalu tercatat kebutuhan pekerjaannya.
     *
     * @return array{ok: bool, pesan: string, ke: int, jumlah: int, total: float}
     */
    protected function intiTargetKurva(array $r): array
    {
        $gagal = static fn (string $pesan, int $ke = 0) => ['ok' => false, 'pesan' => $pesan, 'ke' => $ke, 'jumlah' => 0, 'total' => 0.0];
        $db = $this->db();
        if (! $db->tableExists('kurva_rencana')) {
            return $gagal('Rencana Kurva S belum tersedia (migrasi belum dijalankan).');
        }
        $barisKurva = $db->table('kurva_rencana')
            ->where(['sekolah_id' => $this->sid(), 'gedung_id' => (int) $r['gedung_id'], 'is_deleted' => 0])
            ->get()->getResultArray();
        if ($barisKurva === []) {
            return $gagal('Gedung ini belum punya rencana Kurva S. Impor dulu rencana resmi di halaman Kurva S.');
        }
        // Minggu kalender yang memuat tanggal mulai rencana; bila di luar
        // rentang, pakai minggu terdekat.
        $kalender = $db->table('kurva_minggu')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])
            ->orderBy('minggu_ke')->get()->getResultArray();
        $ke = null;
        foreach ($kalender as $km) {
            if ($r['minggu_mulai'] >= $km['tanggal_mulai'] && $r['minggu_mulai'] <= $km['tanggal_selesai']) {
                $ke = (int) $km['minggu_ke'];
                break;
            }
        }
        if ($ke === null && $kalender !== []) {
            $ke = $r['minggu_mulai'] < $kalender[0]['tanggal_mulai']
                ? (int) $kalender[0]['minggu_ke']
                : (int) $kalender[count($kalender) - 1]['minggu_ke'];
        }
        if ($ke === null) {
            return $gagal('Kalender minggu Kurva S belum terimpor.');
        }
        // Total proyek dokumen = jumlah seluruh baris (grup, bab) sekolah.
        $totalProyek = 0.0;
        foreach ($db->query(
            'SELECT MAX(jumlah) AS j FROM kurva_rencana WHERE sekolah_id = ? AND is_deleted = 0 GROUP BY grup, bab',
            [$this->sid()]
        )->getResultArray() as $row) {
            $totalProyek += (float) $row['j'];
        }
        // Rencana kumulatif per bab ternormalisasi s.d. minggu ke-$ke.
        $rencanaBab = [];
        foreach ($barisKurva as $b) {
            if ((int) $b['minggu_ke'] <= $ke) {
                $k = $this->normalBab($b['bab']);
                $rencanaBab[$k] = ($rencanaBab[$k] ?? 0.0) + (float) $b['bobot_minggu'];
            }
        }
        // Pekerjaan gedung + realisasi + harga berjalan.
        $pekerjaan = $db->query(
            'SELECT p.*, COALESCE(p.volume_revisi, p.volume) AS vol_berjalan,
                    (SELECT COALESCE(SUM(x.volume), 0) FROM realisasi x WHERE x.pekerjaan_id = p.id AND x.is_deleted = 0) AS terealisasi
             FROM pekerjaan p WHERE p.gedung_id = ? AND p.is_deleted = 0 ORDER BY p.urutan, p.id',
            [(int) $r['gedung_id']]
        )->getResultArray();
        $perBab = [];
        foreach ($pekerjaan as $p) {
            $p['harga_berjalan'] = $this->hargaBerjalan($p, $this->sid());
            $perBab[$this->normalBab($p['bab'] ?? '')][] = $p;
        }
        $map = [];
        $totalTarget = 0.0;
        foreach ($rencanaBab as $babNorm => $bobotKum) {
            if (empty($perBab[$babNorm])) {
                continue;
            }
            $targetNilai = $bobotKum / 100 * $totalProyek;
            $sudahNilai = 0.0;
            $sisaNilai = 0.0;
            foreach ($perBab[$babNorm] as $p) {
                $sudahNilai += (float) $p['terealisasi'] * (float) $p['harga_berjalan'];
                $sisaNilai += max(0.0, (float) $p['vol_berjalan'] - (float) $p['terealisasi']) * (float) $p['harga_berjalan'];
            }
            $perlu = max(0.0, $targetNilai - $sudahNilai);
            if ($perlu <= 0 || $sisaNilai <= 0) {
                continue;
            }
            $fraksi = min(1.0, $perlu / $sisaNilai);
            foreach ($perBab[$babNorm] as $p) {
                $sisaVol = max(0.0, (float) $p['vol_berjalan'] - (float) $p['terealisasi']);
                if ($sisaVol <= 0) {
                    continue;
                }
                $t = round($sisaVol * $fraksi, 4);
                if ($t > 0) {
                    $map[(int) $p['id']] = $t;
                    $totalTarget += $t * (float) $p['harga_berjalan'];
                }
            }
        }
        if ($map === []) {
            return $gagal('Tidak ada target yang perlu diisi dari Kurva S minggu ke-' . $ke . ' — realisasi bab terpetakan sudah mencapai rencana kumulatifnya, atau bab dokumen tidak cocok dengan bab BOQ gedung ini.', $ke);
        }
        $db->transStart();
        $this->terapkanTarget((int) $r['id'], (int) $r['gedung_id'], $map);
        $db->transComplete();
        $this->catatAudit('rencana_mingguan', (int) $r['id'], 'target_dari_kurva_s', 'Minggu kalender ke-' . $ke . '; ' . count($map) . ' pekerjaan; nilai target ' . rp($totalTarget));
        return ['ok' => true, 'pesan' => '', 'ke' => $ke, 'jumlah' => count($map), 'total' => $totalTarget];
    }

    /**
     * Kebutuhan kotor BAHAN satu rencana (upah tidak ikut): target volume
     * pekerjaan × koefisien analisa, dikonversi ke satuan master bahan.
     * Satu-satunya jalur hitung kebutuhan bahan rencana mingguan — dipakai
     * daftar belanja bersih (hitung()) dan pemenuhan bahan keluar
     * (pemenuhanRencana()).
     *
     * @return array<int, array> per bahan_id: baris bahan + 'kotor' +
     *                            'per_pekerjaan' (kontribusi per pekerjaan)
     */
    protected function kebutuhanBahanRencana(array $r): array
    {
        $db = $this->db();
        $mentah = $db->query(
            "SELECT b.id AS bahan_id, b.kode, b.nama, b.satuan, ak.satuan AS satuan_komponen,
                    ak.koefisien, d.volume_target, p.id AS pekerjaan_id, a.id AS analisa_id
             FROM rencana_mingguan_detail d
             JOIN pekerjaan p ON p.id = d.pekerjaan_id AND p.is_deleted = 0
             JOIN analisa a ON (a.id = p.analisa_id OR (p.analisa_id IS NULL AND a.kode = p.kode_analisa AND a.sekolah_id = ?))
             JOIN analisa_komponen ak ON ak.analisa_id = a.id AND ak.jenis = 'bahan' AND ak.bahan_id IS NOT NULL
             JOIN bahan b ON b.id = ak.bahan_id
             WHERE d.rencana_id = ? AND d.is_deleted = 0 AND a.is_deleted = 0 AND ak.is_deleted = 0 AND b.is_deleted = 0",
            [$this->sid(), $r['id']]
        )->getResultArray();
        $bahan = [];
        foreach ($mentah as $m) {
            $bid = (int) $m['bahan_id'];
            if (! isset($bahan[$bid])) {
                $bahan[$bid] = $m + ['kotor' => 0.0, 'analisa_pertama' => (int) ($m['analisa_id'] ?? 0), 'per_pekerjaan' => []];
            }
            // Kontribusi kebutuhan kotor per pekerjaan dipertahankan (bukan
            // hanya total per bahan) agar menjadi peruntukan SPK.
            $kontrib = (float) $m['volume_target'] * (float) $m['koefisien'] * $this->faktorSatuan($m['satuan_komponen'] ?? null, $m);
            $bahan[$bid]['kotor'] += $kontrib;
            $pid = (int) $m['pekerjaan_id'];
            $bahan[$bid]['per_pekerjaan'][$pid] = ($bahan[$bid]['per_pekerjaan'][$pid] ?? 0.0) + $kontrib;
        }
        // Bahan berkebutuhan nol (koefisien/target nol) tidak ikut dinilai.
        return array_filter($bahan, static fn ($b) => $b['kotor'] > 0);
    }

    /**
     * Pemenuhan kebutuhan bahan tiap rencana mingguan sekolah aktif oleh
     * bahan KELUAR Buku Material, dialokasikan FIFO: bahan keluar per
     * gedung mengisi rencana minggu paling awal gedung itu dulu, sisanya
     * mengalir ke rencana minggu berikutnya. Catatan keluar tanpa gedung
     * tujuan (gudang bersama) tidak dialokasikan karena gedungnya tidak
     * diketahui. Upah tidak ikut dinilai.
     *
     * Rencana SELESAI (sudah terpenuhi) bila punya kebutuhan bahan dan
     * persen pemenuhannya >= 95% (keputusan AMWAL 12 Des 2026) — walau
     * ada bahan kecil yang belum penuh. Persen tertimbang nilai
     * kebutuhan (kebutuhan × harga acuan) agar bahan mahal lebih berbobot;
     * persen tampil adalah persen sebenarnya (mis. 95,0%), bukan 100%.
     * Rencana tanpa target/kebutuhan bahan tidak pernah selesai otomatis.
     * Murni turunan — menghapus catatan keluar membuat rencana tampil lagi.
     *
     * @return array<int, array{persen: ?float, selesai: bool, bahan: array<int, array>}>
     *         per rencana_id; 'bahan' per bahan_id berisi kebutuhan,
     *         terpenuhi (alokasi keluar) dan sisa.
     */
    protected function pemenuhanRencana(): array
    {
        $db = $this->db();
        $daftar = $db->query(
            'SELECT r.* FROM rencana_mingguan r JOIN gedung g ON g.id = r.gedung_id
             WHERE r.sekolah_id = ? AND r.is_deleted = 0 AND g.is_deleted = 0
             ORDER BY r.gedung_id, r.minggu_mulai, r.id',
            [$this->sid()]
        )->getResultArray();
        // Kolam bahan keluar aktif per (gedung, bahan) sekolah ini.
        $kolam = [];
        foreach ($db->query(
            'SELECT m.gedung_id, m.bahan_id, SUM(m.keluar) AS keluar FROM buku_material m
             JOIN bahan b ON b.id = m.bahan_id
             WHERE b.sekolah_id = ? AND m.is_deleted = 0 AND b.is_deleted = 0
               AND m.keluar > 0 AND m.gedung_id IS NOT NULL
             GROUP BY m.gedung_id, m.bahan_id',
            [$this->sid()]
        )->getResultArray() as $k) {
            $kolam[(int) $k['gedung_id']][(int) $k['bahan_id']] = (float) $k['keluar'];
        }
        $hasil = [];
        foreach ($daftar as $r) {
            $gid = (int) $r['gedung_id'];
            $kebutuhan = $this->kebutuhanBahanRencana($r);
            $bahanHasil = [];
            $bobotTotal = 0.0;
            $bobotTerpenuhi = 0.0;
            foreach ($kebutuhan as $bid => $b) {
                $butuh = (float) $b['kotor'];
                $tersedia = $kolam[$gid][$bid] ?? 0.0;
                $terpenuhi = min($butuh, $tersedia);
                $kolam[$gid][$bid] = $tersedia - $terpenuhi;
                $sisa = $butuh - $terpenuhi;
                $harga = $this->hargaAcuan((int) $bid);
                $bobot = $harga > 0 ? $butuh * $harga : $butuh;
                $bobotTotal += $bobot;
                $bobotTerpenuhi += $harga > 0 ? $terpenuhi * $harga : $terpenuhi;
                $bahanHasil[(int) $bid] = [
                    'bahan_id' => (int) $bid, 'kode' => $b['kode'], 'nama' => $b['nama'],
                    'satuan' => $b['satuan'], 'kebutuhan' => $butuh,
                    'terpenuhi' => $terpenuhi, 'sisa' => max(0.0, $sisa),
                ];
            }
            $persen = null;
            if ($kebutuhan !== [] && $bobotTotal > 0) {
                $persen = min(100.0, $bobotTerpenuhi / $bobotTotal * 100);
            }
            // Ambang selesai >= 95% persen tertimbang (epsilon float agar
            // tepat 95,0% tidak gugur oleh galat biner).
            $selesai = $persen !== null && $persen >= 95.0 - 1e-9;
            $hasil[(int) $r['id']] = ['persen' => $persen, 'selesai' => $selesai, 'bahan' => $bahanHasil];
        }
        return $hasil;
    }

    /**
     * Hitungan belanja & upah dari target tersimpan pada satu rencana.
     * Daftar belanja bersih dihitung dari SISA kebutuhan (kebutuhan −
     * alokasi bahan keluar FIFO pemenuhanRencana()), bukan kebutuhan
     * utuh, agar bahan yang sudah keluar untuk rencana ini tidak
     * dipesan dobel; stok tersedia & pesanan berjalan lalu dikurangkan
     * dari sisa itu. $pemenuhan boleh dioper pemanggil yang sudah
     * menghitungnya (gabungan) agar tidak dihitung ulang per rencana.
     */
    protected function hitung(array $r, ?array $pemenuhan = null): array
    {
        $db = $this->db();
        $target = [];
        foreach ($db->table('rencana_mingguan_detail')->where(['rencana_id' => $r['id'], 'is_deleted' => 0])->get()->getResultArray() as $d) {
            if ((float) $d['volume_target'] > 0) {
                $target[(int) $d['pekerjaan_id']] = (float) $d['volume_target'];
            }
        }
        if ($target === []) {
            return ['bahan' => [], 'upah' => [], 'total_belanja_bersih' => 0.0, 'total_upah' => 0.0];
        }
        $bahan = $this->kebutuhanBahanRencana($r);

        // Stok & pesanan berjalan per bahan (seluruh sekolah). Diterima =
        // rincian SPK yang tercakup BAST (lewat BAP-nya; BAST lama tanpa
        // bap_id mencakup seluruh SPK) — definisi yang sama dengan
        // Material::stokPerBahan / BaseController::masukBastPerBahan.
        // Stok akhir = diterima − catatan KELUAR Buku Material (catatan
        // masuk manual diabaikan, keputusan AMWAL 25 Nov 2026).
        $diterima = $dalamPesanan = $bukuKeluar = [];
        $syaratBast = '(EXISTS (SELECT 1 FROM bap_detail bd JOIN bap bp ON bp.id = bd.bap_id AND bp.is_deleted = 0 JOIN bast x ON x.bap_id = bd.bap_id AND x.is_deleted = 0 WHERE bd.detail_id = d.id AND bd.is_deleted = 0)'
            . ' OR EXISTS (SELECT 1 FROM bast y WHERE y.spk_id = s.id AND y.bap_id IS NULL AND y.is_deleted = 0))';
        foreach ($db->query(
            'SELECT d.bahan_id,
                    SUM(CASE WHEN ' . $syaratBast . ' THEN d.qty ELSE 0 END) AS diterima,
                    SUM(CASE WHEN ' . $syaratBast . ' THEN 0 ELSE d.qty END) AS berjalan
             FROM spk_detail d JOIN spk s ON s.id = d.spk_id AND s.is_deleted = 0
             WHERE s.sekolah_id = ? AND d.bahan_id IS NOT NULL AND d.is_deleted = 0  GROUP BY d.bahan_id',
            [$this->sid()]
        )->getResultArray() as $s) {
            $diterima[(int) $s['bahan_id']] = (float) $s['diterima'];
            $dalamPesanan[(int) $s['bahan_id']] = (float) $s['berjalan'];
        }
        foreach ($db->query(
            'SELECT m.bahan_id, SUM(m.keluar) AS keluar FROM buku_material m
             JOIN bahan b ON b.id = m.bahan_id WHERE b.sekolah_id = ? AND m.is_deleted = 0 GROUP BY m.bahan_id',
            [$this->sid()]
        )->getResultArray() as $s) {
            $bukuKeluar[(int) $s['bahan_id']] = (float) $s['keluar'];
        }
        $pemenuhan ??= $this->pemenuhanRencana()[(int) $r['id']] ?? ['bahan' => []];
        $totalBersih = 0.0;
        foreach ($bahan as $bid => &$b) {
            $b['stok'] = ($diterima[$bid] ?? 0) - ($bukuKeluar[$bid] ?? 0);
            $b['berjalan'] = $dalamPesanan[$bid] ?? 0;
            // Sisa kebutuhan sesudah alokasi bahan keluar FIFO; bahan
            // yang sisanya nol tidak perlu dibeli lagi. Stok tersedia
            // tidak pernah negatif (keluar melebihi penerimaan tidak
            // menambah jumlah beli).
            $b['terpenuhi'] = (float) ($pemenuhan['bahan'][$bid]['terpenuhi'] ?? 0);
            $b['sisa'] = max(0.0, $b['kotor'] - $b['terpenuhi']);
            $b['bersih'] = max(0.0, $b['sisa'] - max(0.0, $b['stok']) - $b['berjalan']);
            // Kontribusi per pekerjaan diskalakan ke sisa kebutuhan agar
            // peruntukan SPK hanya menanggung bagian yang belum keluar.
            $rasioSisa = $b['kotor'] > 0 ? $b['sisa'] / $b['kotor'] : 0.0;
            $b['per_pekerjaan_sisa'] = [];
            foreach (($b['per_pekerjaan'] ?? []) as $pidPek => $kotor) {
                $b['per_pekerjaan_sisa'][(int) $pidPek] = (float) $kotor * $rasioSisa;
            }
            $b['harga'] = $this->hargaAcuan($bid);
            $b['nilai'] = $b['bersih'] * $b['harga'];
            $totalBersih += $b['nilai'];
        }
        unset($b);
        $bahan = array_values($bahan);
        usort($bahan, static fn ($a, $c) => $c['nilai'] <=> $a['nilai']);

        // Kebutuhan upah: Oh per jenis + nilai dari tarif komponen.
        $upah = [];
        $totalUpah = 0.0;
        foreach ($db->query(
            "SELECT ak.nama, SUM(d.volume_target * ak.koefisien) AS oh, SUM(d.volume_target * ak.koefisien * COALESCE(ak.tarif, 0)) AS nilai
             FROM rencana_mingguan_detail d
             JOIN pekerjaan p ON p.id = d.pekerjaan_id AND p.is_deleted = 0
             JOIN analisa a ON (a.id = p.analisa_id OR (p.analisa_id IS NULL AND a.kode = p.kode_analisa AND a.sekolah_id = ?))
             JOIN analisa_komponen ak ON ak.analisa_id = a.id AND ak.jenis = 'upah'
             WHERE d.rencana_id = ? AND d.is_deleted = 0 AND a.is_deleted = 0 AND ak.is_deleted = 0
               AND NOT EXISTS (SELECT 1 FROM upah_master um WHERE um.sekolah_id = a.sekolah_id AND um.jenis = ak.nama AND um.is_deleted = 1)
             GROUP BY ak.nama ORDER BY oh DESC",
            [$this->sid(), $r['id']]
        )->getResultArray() as $u) {
            $upah[] = $u;
            $totalUpah += (float) $u['nilai'];
        }
        return ['bahan' => $bahan, 'upah' => $upah, 'total_belanja_bersih' => $totalBersih, 'total_upah' => $totalUpah];
    }

    public function detail($id)
    {
        $r = $this->ambilRencana((int) $id);
        if ($r === null) {
            return redirect()->to('rencana-mingguan')->with('galat', 'Rencana tidak ditemukan.');
        }
        $db = $this->db();
        $gedung = $this->ambilGedung((int) $r['gedung_id']);
        $pekerjaan = $db->query(
            'SELECT p.*, COALESCE(p.volume_revisi, p.volume) AS vol_berjalan,
                    (SELECT COALESCE(SUM(x.volume), 0) FROM realisasi x WHERE x.pekerjaan_id = p.id AND x.is_deleted = 0) AS terealisasi,
                    (SELECT d.volume_target FROM rencana_mingguan_detail d WHERE d.rencana_id = ? AND d.pekerjaan_id = p.id AND d.is_deleted = 0) AS target
             FROM pekerjaan p WHERE p.gedung_id = ? AND p.is_deleted = 0 ORDER BY p.urutan, p.id',
            [(int) $id, $r['gedung_id']]
        )->getResultArray();
        $hitung = $this->hitung($r);
        $verif = $this->verifikasiAnggaran($this->sid());
        $adaKurva = $db->tableExists('kurva_rencana') && $db->table('kurva_rencana')
            ->where(['sekolah_id' => $this->sid(), 'gedung_id' => (int) $r['gedung_id'], 'is_deleted' => 0])
            ->countAllResults() > 0;
        $pemenuhanSemua = $this->pemenuhanRencana();
        return $this->tampil('rencana_mingguan/detail', [
            'r' => $r, 'gedung' => $gedung, 'pekerjaan' => $pekerjaan,
            'pemenuhan' => $pemenuhanSemua[(int) $r['id']] ?? ['persen' => null, 'selesai' => false, 'bahan' => []],
            'bahan' => $hitung['bahan'], 'upah' => $hitung['upah'],
            'total_bersih' => $hitung['total_belanja_bersih'], 'total_upah' => $hitung['total_upah'],
            'sisa_pagu' => max(0.0, (float) ($verif['pagu'] ?? 0) - (float) ($verif['total_semua'] ?? 0)),
            'adaKurva' => $adaKurva,
            'penyedia' => $db->table('penyedia')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->orderBy('nama')->get()->getResultArray(),
        ], 'Rencana Mingguan — Aplikasi PBJ Sekolah');
    }

    /**
     * Buat SPK dari daftar belanja bersih satu rencana mingguan: satu
     * SPK per penyedia yang dipilih per baris bahan (bahan sejenis
     * tergabung satu baris per SPK). Peruntukan per pekerjaan ditulis
     * otomatis ke setiap SPK menurut qty bahan pada SPK itu; kebutuhan
     * tenaga dari hitung() hanya ditulis ke SPK pertama agar tidak
     * dobel (keputusan Wilda 30 Nov 2026).
     */
    public function buatSpk($id)
    {
        $r = $this->ambilRencana((int) $id);
        if ($r === null) {
            return redirect()->to('rencana-mingguan')->with('galat', 'Rencana tidak ditemukan.');
        }
        $db = $this->db();
        $pilihan = (array) $this->request->getPost('pilih');
        $qtyPost = (array) $this->request->getPost('qty');
        $penyediaPost = (array) $this->request->getPost('penyedia');
        $hari = max(1, (int) ($this->request->getPost('hari') ?: 6));
        // Penyedia sah milik sekolah aktif; pilihan tak dikenal = tanpa penyedia.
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
            return redirect()->to('rencana-mingguan/' . $id)->with('galat', 'Centang minimal satu bahan dengan jumlah beli lebih dari 0.');
        }
        $gedung = $this->ambilGedung((int) $r['gedung_id']);
        $paketDasar = 'Rencana mingguan ' . tgl($r['minggu_mulai']) . ' — ' . ($gedung['nama'] ?? '');
        // Kontribusi kebutuhan kotor per pekerjaan (untuk peruntukan) dan
        // kebutuhan upah (untuk tenaga SPK pertama) dari hitungan yang sama.
        $hitung = $this->hitung($r);
        $kontribusi = [];
        foreach ($hitung['bahan'] as $hb) {
            foreach (($hb['per_pekerjaan_sisa'] ?? []) as $pidPek => $kotor) {
                $kontribusi[(int) $hb['bahan_id']][(int) $pidPek] = ['gedung_id' => (int) $r['gedung_id'], 'kotor' => (float) $kotor];
            }
        }
        $dibuat = [];
        $db->transStart();
        // Satu SPK per penyedia terpilih (tanpa penyedia = satu kelompok).
        // Peruntukan per pekerjaan ditulis ke setiap SPK menurut qty
        // bahan pada SPK itu; kebutuhan tenaga hanya ke SPK pertama.
        $perPenyedia = $this->kelompokSpkPerPenyedia($baris);
        $pertama = true;
        foreach ($perPenyedia as $penyediaId => $grup) {
            $barisPenyedia = [];
            $peruntukan = [];
            foreach ($grup as $b) {
                $bid = (int) $b['bahan']['id'];
                $barisPenyedia[] = ['bahan_id' => $bid, 'qty' => $b['qty'], 'harga' => $b['harga'], 'gedung_id' => (int) $r['gedung_id']];
                $peruntukan[$bid] = $this->peruntukanDariKontribusi($b['qty'], $kontribusi[$bid] ?? []);
            }
            $hasil = $this->tulisSpkBaru([
                'tanggal' => $this->tanggalBulanBekerja(), 'gedung_id' => (int) $r['gedung_id'],
                'penyedia_id' => $penyediaId > 0 ? $penyediaId : null,
                'paket' => $paketDasar,
            ], $barisPenyedia, $peruntukan, $pertama ? $hitung['upah'] : [], $hari,
                'Otomatis dari Rencana Mingguan — target minggu ' . tgl($r['minggu_mulai']) . ', target ' . $hari . ' hari kerja.');
            $dibuat[] = ['penyedia' => $penyediaId > 0 ? ($penyediaSah[$penyediaId] ?? '') : '', 'jml' => count($barisPenyedia)] + $hasil;
            $pertama = false;
        }
        $db->transComplete();
        foreach ($dibuat as $d) {
            $this->catatAudit('spk', $d['id'], 'buat', 'SPK ' . fmtSpk($d['nomor']) . ($d['penyedia'] !== '' ? ' (Penyedia: ' . $d['penyedia'] . ')' : '') . ' dibuat dari rencana mingguan #' . $id . ' (' . $d['jml'] . ' bahan).');
        }
        $label = [];
        foreach ($dibuat as $d) {
            $label[] = 'SPK No. ' . fmtSpk($d['nomor']) . ($d['penyedia'] !== '' ? ' (' . $d['penyedia'] . ')' : '');
        }
        return redirect()->to('/spk/detail/' . $dibuat[0]['id'])->with('sukses',
            implode(' + ', $label) . ' dibuat dari rencana mingguan (' . count($baris) . ' bahan).'
            . ' Peruntukan per pekerjaan tercatat di setiap SPK'
            . ($hitung['upah'] !== [] ? ' dan kebutuhan tenaga kerja di SPK pertama' : '') . '.'
            . ' Lengkapi penyedia & tanggal SPK bila perlu.');
    }

    /** Daftar rencana bertarget untuk dipilih pada alur SPK gabungan. */
    private function daftarBertarget(): array
    {
        return $this->db()->query(
            'SELECT r.*, g.nama AS gedung_nama,
                    (SELECT COUNT(*) FROM rencana_mingguan_detail d WHERE d.rencana_id = r.id AND d.is_deleted = 0 AND d.volume_target > 0) AS jml_target
             FROM rencana_mingguan r JOIN gedung g ON g.id = r.gedung_id
             WHERE r.sekolah_id = ? AND r.is_deleted = 0 AND g.is_deleted = 0
             ORDER BY r.minggu_mulai DESC, r.id DESC',
            [$this->sid()]
        )->getResultArray();
    }

    /**
     * Rencana bertarget untuk halaman gabung, dibagi dua tab:
     * 'belum' = belum selesai (kandidat gabungan, ber-checkbox) dan
     * 'sudah' = selesai/terpenuhi >= 95% (hanya dilihat, tanpa checkbox,
     * tidak bisa jadi kandidat). Rencana tanpa target tetap tidak
     * ditampilkan di halaman gabung (perilaku lama: isi target dulu
     * dari halaman Rencana Mingguan). Tiap baris ber-'pemenuhan'.
     *
     * @return array{belum: array<int, array>, sudah: array<int, array>}
     */
    protected function daftarGabung(): array
    {
        $pemenuhan = $this->pemenuhanRencana();
        $belum = [];
        $sudah = [];
        foreach ($this->daftarBertarget() as $r) {
            if ((int) $r['jml_target'] <= 0) {
                continue;
            }
            $r['pemenuhan'] = $pemenuhan[(int) $r['id']] ?? null;
            if (! empty($r['pemenuhan']['selesai'])) {
                $sudah[] = $r;
            } else {
                $belum[] = $r;
            }
        }
        return ['belum' => $belum, 'sudah' => $sudah];
    }

    public function gabung()
    {
        // Halaman utama gabung ber-2 tab Belum Terpenuhi | Sudah
        // Terpenuhi: rencana selesai hanya tampil di tab Sudah tanpa
        // checkbox sehingga tidak jadi kandidat gabungan (server pun
        // menolaknya di rencanaDariIds()). 'daftar' gabungan kedua tab
        // untuk modal Rincian Bahan bersama.
        $tab = $this->daftarGabung();
        return $this->tampil('rencana_mingguan/gabung', [
            'daftar'       => array_merge($tab['belum'], $tab['sudah']),
            'daftarBelum'  => $tab['belum'],
            'daftarSudah'  => $tab['sudah'],
        ], 'Gabungkan Rencana Mingguan — Aplikasi PBJ Sekolah');
    }

    /**
     * Hitungan gabungan beberapa rencana: SISA kebutuhan per bahan per
     * gedung (kebutuhan − alokasi bahan keluar FIFO) dijumlahkan, lalu
     * stok tersedia & pesanan berjalan (yang sifatnya se-sekolah)
     * dikurangkan SATU KALI dari gabungan dan jumlah belinya
     * dialokasikan ke gedung menurut porsi sisa kebutuhannya. Bahan
     * yang sisa kebutuhannya nol tidak masuk daftar belanja gabungan.
     */
    protected function hitungGabungan(array $rencanaList): array
    {
        $pemenuhan = $this->pemenuhanRencana();
        $perBahan = [];
        foreach ($rencanaList as $r) {
            $h = $this->hitung($r, $pemenuhan[(int) $r['id']] ?? ['bahan' => []]);
            foreach ($h['bahan'] as $b) {
                $bid = (int) $b['bahan_id'];
                if (! isset($perBahan[$bid])) {
                    $perBahan[$bid] = [
                        'id' => $bid, 'kode' => $b['kode'], 'nama' => $b['nama'], 'satuan' => $b['satuan'],
                        'harga' => (float) $b['harga'], 'stok' => (float) $b['stok'], 'berjalan' => (float) $b['berjalan'],
                        'per_gedung' => [],
                    ];
                }
                $gid = (int) $r['gedung_id'];
                $perBahan[$bid]['per_gedung'][$gid] = ($perBahan[$bid]['per_gedung'][$gid] ?? 0.0) + (float) $b['sisa'];
                $perBahan[$bid]['kotor_gedung'][$gid] = ($perBahan[$bid]['kotor_gedung'][$gid] ?? 0.0) + (float) $b['kotor'];
                $perBahan[$bid]['terpenuhi_gedung'][$gid] = ($perBahan[$bid]['terpenuhi_gedung'][$gid] ?? 0.0) + (float) $b['terpenuhi'];
            }
        }
        $baris = [];
        $total = 0.0;
        foreach ($perBahan as $pb) {
            $totalKotor = array_sum($pb['per_gedung']); // total SISA kebutuhan
            $totalBersih = max(0.0, $totalKotor - max(0.0, $pb['stok']) - $pb['berjalan']);
            $alokasi = [];
            $teralokasi = 0.0;
            $gedungTerbesar = null;
            foreach ($pb['per_gedung'] as $gid => $kotor) {
                $a = $totalKotor > 0 ? round($totalBersih * $kotor / $totalKotor, 2) : 0.0;
                $alokasi[$gid] = $a;
                $teralokasi += $a;
                if ($gedungTerbesar === null || $kotor > $pb['per_gedung'][$gedungTerbesar]) {
                    $gedungTerbesar = $gid;
                }
            }
            if ($gedungTerbesar !== null && abs($totalBersih - $teralokasi) >= 0.005) {
                $alokasi[$gedungTerbesar] = round($alokasi[$gedungTerbesar] + ($totalBersih - $teralokasi), 2);
            }
            foreach ($alokasi as $gid => $a) {
                if ($a > 0) {
                    $baris[] = [
                        'bahan_id' => $pb['id'], 'kode' => $pb['kode'], 'nama' => $pb['nama'], 'satuan' => $pb['satuan'],
                        'gedung_id' => $gid, 'kotor' => $pb['kotor_gedung'][$gid] ?? 0.0,
                        'terpenuhi' => $pb['terpenuhi_gedung'][$gid] ?? 0.0, 'sisa' => $pb['per_gedung'][$gid], 'qty' => $a,
                        'harga' => $pb['harga'], 'nilai' => $a * $pb['harga'],
                        'stok' => $pb['stok'], 'berjalan' => $pb['berjalan'],
                    ];
                    $total += $a * $pb['harga'];
                }
            }
        }
        usort($baris, static fn ($a, $b) => $b['nilai'] <=> $a['nilai']);
        return ['baris' => $baris, 'total' => $total];
    }

    /** Ambil baris rencana dari daftar id POST, terverifikasi milik sekolah. */
    protected function rencanaDariIds(array $ids): array
    {
        $pemenuhan = $this->pemenuhanRencana();
        $keluar = [];
        foreach ($this->daftarBertarget() as $r) {
            if (in_array((int) $r['id'], $ids, true) && (int) $r['jml_target'] > 0
                && ! ($pemenuhan[(int) $r['id']]['selesai'] ?? false)) {
                $r['pemenuhan'] = $pemenuhan[(int) $r['id']] ?? null;
                $keluar[] = $r;
            }
        }
        return $keluar;
    }

    public function gabungPratinjau()
    {
        $ids = array_map('intval', (array) $this->request->getPost('ids'));
        $rencanaList = $this->rencanaDariIds($ids);
        if (count($rencanaList) < 2) {
            return redirect()->to('rencana-mingguan/gabung')->with('galat', 'Pilih minimal dua rencana mingguan yang sudah punya target untuk digabungkan.');
        }
        $gab = $this->hitungGabungan($rencanaList);
        if ($gab['baris'] === []) {
            return redirect()->to('rencana-mingguan/gabung')->with('galat', 'Tidak ada sisa kebutuhan bersih dari rencana terpilih — semua kebutuhan sudah terpenuhi bahan keluar, stok tersedia, atau pesanan berjalan.');
        }
        $gedungNama = [];
        foreach ($rencanaList as $r) {
            $gedungNama[(int) $r['gedung_id']] = (string) $r['gedung_nama'];
        }
        return $this->tampil('rencana_mingguan/gabung_pratinjau', [
            'rencana' => $rencanaList, 'baris' => $gab['baris'], 'total' => $gab['total'], 'gedung_nama' => $gedungNama,
        ], 'Pratinjau SPK Gabungan — Aplikasi PBJ Sekolah');
    }

    /**
     * Buat SPK dari gabungan beberapa rencana mingguan: bahan yang
     * dicentang di pratinjau (bahan tergabung lintas gedung satu baris)
     * menjadi satu SPK tanpa penyedia — penyedia bisa berbeda-beda
     * sehingga dilengkapi belakangan di rincian SPK (keputusan Wilda
     * 30 Nov 2026). Peruntukan per pekerjaan dan kebutuhan tenaga
     * gabungan ditulis otomatis ke SPK itu.
     */
    public function gabungBuat()
    {
        $db = $this->db();
        $ids = array_map('intval', (array) $this->request->getPost('ids'));
        $rencanaList = $this->rencanaDariIds($ids);
        if (count($rencanaList) < 2) {
            return redirect()->to('rencana-mingguan/gabung')->with('galat', 'Pilih minimal dua rencana mingguan yang sudah punya target untuk digabungkan.');
        }
        $qtyPost = (array) $this->request->getPost('qty');
        // Hanya bahan yang dicentang di pratinjau yang dibuatkan SPK.
        $terpilih = array_flip(array_map('intval', array_keys((array) $this->request->getPost('bahan_terpilih'))));
        if ($terpilih === []) {
            return redirect()->to('rencana-mingguan/gabung')->with('galat', 'Pilih minimal satu bahan untuk dibuatkan SPK.');
        }
        $hari = max(1, (int) ($this->request->getPost('hari') ?: 6));
        // Baris beli per (bahan, gedung) dari pratinjau — digabung per bahan
        // untuk rincian SPK; gedungnya menjadi bahan peruntukan.
        $perBahan = [];
        foreach ($qtyPost as $bahanId => $perGedung) {
            if (! isset($terpilih[(int) $bahanId])) {
                continue;
            }
            foreach ((array) $perGedung as $gedungId => $q) {
                $qty = desimalIndo($q);
                if ($qty <= 0) {
                    continue;
                }
                $b = $db->table('bahan')->where(['id' => (int) $bahanId, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
                $g = $this->ambilGedung((int) $gedungId);
                if ($b !== null && $g !== null) {
                    $bid = (int) $bahanId;
                    if (! isset($perBahan[$bid])) {
                        $perBahan[$bid] = [
                            'bahan' => $b, 'qty' => 0.0, 'harga' => $this->hargaAcuan($bid), 'gedung_ids' => [],
                        ];
                    }
                    $perBahan[$bid]['qty'] += $qty;
                    $perBahan[$bid]['gedung_ids'][(int) $gedungId] = true;
                }
            }
        }
        if ($perBahan === []) {
            return redirect()->to('rencana-mingguan/gabung')->with('galat', 'Tidak ada baris dengan jumlah beli lebih dari 0.');
        }
        $gedungIds = [];
        foreach ($perBahan as $pb) {
            $gedungIds = array_merge($gedungIds, array_keys($pb['gedung_ids']));
        }
        $gedungIds = array_values(array_unique($gedungIds));
        $namaGedung = [];
        $minggu = [];
        foreach ($rencanaList as $r) {
            $namaGedung[(int) $r['gedung_id']] = (string) $r['gedung_nama'];
            $minggu[] = tgl($r['minggu_mulai']);
        }
        $paketDasar = 'Gabungan rencana mingguan ' . implode(', ', array_unique($minggu)) . ' — ' . implode(', ', array_map(static fn ($gid) => $namaGedung[$gid] ?? '', $gedungIds));
        // Kontribusi per pekerjaan + upah dari hitungan tiap rencana.
        $kontribusi = [];
        $upahGabungan = [];
        $pemenuhan = $this->pemenuhanRencana();
        foreach ($rencanaList as $r) {
            $h = $this->hitung($r, $pemenuhan[(int) $r['id']] ?? ['bahan' => []]);
            foreach ($h['bahan'] as $hb) {
                foreach (($hb['per_pekerjaan_sisa'] ?? []) as $pidPek => $kotor) {
                    $bid = (int) $hb['bahan_id'];
                    $kontribusi[$bid][(int) $pidPek] = ['gedung_id' => (int) $r['gedung_id'], 'kotor' => ($kontribusi[$bid][(int) $pidPek]['kotor'] ?? 0.0) + (float) $kotor];
                }
            }
            foreach ($h['upah'] as $u) {
                $upahGabungan[] = $u;
            }
        }
        $db->transStart();
        // Satu SPK tanpa penyedia untuk semua bahan tercentang; peruntukan
        // per pekerjaan dan kebutuhan tenaga gabungan ditulis ke SPK itu.
        $barisSpk = [];
        $peruntukan = [];
        foreach ($perBahan as $bid => $pb) {
            $barisSpk[] = ['bahan_id' => $bid, 'qty' => $pb['qty'], 'harga' => $pb['harga'], 'gedung_id' => null];
            $peruntukan[$bid] = $this->peruntukanDariKontribusi($pb['qty'], $kontribusi[$bid] ?? []);
        }
        $hasil = $this->tulisSpkBaru([
            'tanggal' => $this->tanggalBulanBekerja(),
            'gedung_id' => count($gedungIds) === 1 ? $gedungIds[0] : null,
            'penyedia_id' => null,
            'paket' => $paketDasar,
        ], $barisSpk, $peruntukan, $upahGabungan, $hari,
            'Otomatis dari gabungan ' . count($rencanaList) . ' rencana mingguan, target ' . $hari . ' hari kerja.');
        $db->transComplete();
        $this->catatAudit('spk', $hasil['id'], 'buat_gabungan', 'SPK ' . fmtSpk($hasil['nomor']) . ' gabungan dari ' . count($rencanaList) . ' rencana mingguan (' . count($barisSpk) . ' bahan tergabung, ' . count($gedungIds) . ' gedung).');
        return redirect()->to('/spk/detail/' . $hasil['id'])->with('sukses',
            'SPK No. ' . fmtSpk($hasil['nomor']) . ' dibuat dari gabungan ' . count($rencanaList) . ' rencana mingguan (' . count($perBahan) . ' bahan tergabung untuk ' . count($gedungIds) . ' gedung).'
            . ' Peruntukan per pekerjaan tercatat di SPK'
            . ($upahGabungan !== [] ? ' beserta kebutuhan tenaga kerja gabungan' : '') . '.'
            . ' Lengkapi penyedia & tanggal SPK bila perlu.');
    }
}
