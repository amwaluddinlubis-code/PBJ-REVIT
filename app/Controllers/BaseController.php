<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    protected $helpers = ['form', 'url', 'pilih'];
    protected $pengguna;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $s = session();
        $this->pengguna = $s->get('pengguna_id') ? [
            'id'       => $s->get('pengguna_id'),
            'nama'     => $s->get('pengguna_nama'),
            'username' => $s->get('pengguna_username'),
            'peran'    => $s->get('pengguna_peran'),
        ] : null;
    }

    protected function db()
    {
        return \Config\Database::connect();
    }

    /** Render view di dalam layout utama. */
    /**
     * Hapus lunak: tandai baris is_deleted = 1 + deleted_at (data tetap di
     * database dan bisa dipulihkan). $syarat bisa array where atau callable
     * yang menerima query builder.
     */
    protected function hapusLunak(string $tabel, $syarat): void
    {
        $b = $this->db()->table($tabel);
        if (is_callable($syarat)) {
            $syarat($b);
        } else {
            $b->where($syarat);
        }
        $b->update(['is_deleted' => 1, 'deleted_at' => waktuDb()]);
    }

    /** Id tercentang dari formulir hapus massal (POST ids[]). */
    /**
     * Catat jejak audit untuk aksi penting (uang & persetujuan).
     * Best-effort: kegagalan mencatat tidak boleh menggagalkan aksi utama.
     */
    protected function catatAudit(string $entitas, ?int $entitasId, string $aksi, ?string $keterangan = null): void
    {
        try {
            $db = $this->db();
            if (! $db->tableExists('audit_events')) {
                return;
            }
            // Selama impersonate, tindakan tercatat atas nama pengguna
            // target seperti biasa; penanda ini membedakan tindakan yang
            // dilakukan admin atas nama target dari tindakan target sendiri.
            $imp = $this->infoImpersonate();
            if ($imp !== null) {
                $penanda = '[impersonate oleh ' . ($imp['admin_username'] ?: '-') . ']';
                $keterangan = $keterangan === null || $keterangan === '' ? $penanda : $keterangan . ' ' . $penanda;
            }
            $db->table('audit_events')->insert([
                'sekolah_id' => $this->pengguna ? $this->sid() : null,
                'user_id'    => $this->pengguna['id'] ?? null,
                'username'   => $this->pengguna['username'] ?? null,
                'entitas'    => $entitas,
                'entitas_id' => $entitasId,
                'aksi'       => $aksi,
                'keterangan' => $keterangan,
                'ip'         => $this->request->getIPAddress(),
                'created_at' => waktuDb(),
            ]);
        } catch (\Throwable $e) {
            // abaikan — audit tidak boleh menghalangi pekerjaan
        }
    }

    /**
     * Gerbang peran: kembalikan respons penolakan bila peran pengguna tidak
     * termasuk daftar yang diizinkan; admin selalu lolos. Pemakaian:
     * if ($d = $this->penjagaPeran(['bendahara'])) { return $d; }
     * Daftar kosong berarti khusus admin.
     */
    protected function penjagaPeran(array $peran)
    {
        $saya = (string) ($this->pengguna['peran'] ?? '');
        if ($saya === 'admin' || in_array($saya, $peran, true)) {
            return null;
        }
        return redirect()->back()->with('galat', 'Peran Anda (' . ($saya ?: '-') . ') tidak berwenang melakukan tindakan ini.');
    }

    /**
     * Info sesi impersonate aktif (admin yang sedang bertindak sebagai
     * pengguna lain), atau null bila sesi biasa. Identitas admin asli
     * disimpan di kunci sesi impersonate_admin_* oleh
     * Pengguna::impersonate(); selama aktif, pengguna_* berisi identitas
     * target sehingga semua penjaga peran bekerja sebagai target.
     */
    protected function infoImpersonate(): ?array
    {
        $adminId = session()->get('impersonate_admin_id');
        if (! $adminId) {
            return null;
        }
        return [
            'admin_id'       => (int) $adminId,
            'admin_nama'     => (string) (session()->get('impersonate_admin_nama') ?? ''),
            'admin_username' => (string) (session()->get('impersonate_admin_username') ?? ''),
            'admin_peran'    => (string) (session()->get('impersonate_admin_peran') ?? ''),
        ];
    }

    /**
     * Penjaga mulai impersonate (logika murni, tanpa DB/sesi): kembalikan
     * pesan galat bila impersonate tidak boleh dimulai, null bila boleh.
     * Impersonate hanya untuk admin dari sesi aslinya (tidak berantai),
     * tidak ke akun sendiri, dan target harus pengguna aktif.
     */
    protected function galatImpersonate(array $saya, ?array $target, bool $sedangImpersonate): ?string
    {
        if ((string) ($saya['peran'] ?? '') !== 'admin') {
            return 'Impersonate hanya untuk administrator.';
        }
        if ($sedangImpersonate) {
            return 'Anda sedang impersonate. Pilih "Kembali ke akun saya" terlebih dahulu sebelum impersonate pengguna lain.';
        }
        if ($target === null || ! empty($target['is_deleted'])) {
            return 'Pengguna tidak ditemukan.';
        }
        if ((int) ($target['id'] ?? 0) === (int) ($saya['id'] ?? 0)) {
            return 'Anda tidak dapat impersonate akun Anda sendiri.';
        }
        if (isset($target['aktif']) && (int) $target['aktif'] === 0) {
            return 'Akun pengguna ini nonaktif dan tidak dapat di-impersonate.';
        }
        return null;
    }

    protected function idsTerpilih(): array
    {
        return array_values(array_unique(array_map('intval', (array) $this->request->getPost('ids'))));
    }

    /** Ringkasan hasil hapus banyak untuk pesan kilat. */
    protected function ringkasHapus(int $dihapus, array $dilewati, string $satuan): string
    {
        $pesan = $dihapus . ' ' . $satuan . ' dihapus.';
        if ($dilewati !== []) {
            $pesan .= ' ' . count($dilewati) . ' dilewati: ' . implode(', ', array_slice($dilewati, 0, 8)) . (count($dilewati) > 8 ? ', …' : '') . '.';
        }
        return $pesan;
    }

    protected function tampil(string $view, array $data = [], string $judul = 'Aplikasi PBJ Sekolah')
    {
        $data['q']            = $data['q'] ?? (string) ($this->request->getGet('q') ?? '');
        $data['judul']        = $judul;
        $data['pengguna']     = $this->pengguna;
        $data['impersonate']  = $this->infoImpersonate();
        $data['aksesMenu']    = $this->pengguna ? \App\Libraries\AksesMenu::petaUntukPeran($this->db(), (string) ($this->pengguna['peran'] ?? '')) : [];
        $data['sekolahAktif'] = $this->sekolahAktif();
        $data['semuaSekolah'] = $this->semuaSekolah();
        $data['semuaGedung']  = $this->semuaGedung();
        $data['konten']       = view($view, $data);
        return view('layout/main', $data);
    }

    /** Id bahan yang dipakai gedung aktif yang didanai: tertaut komponen
        analisa yang analisanya dipakai pekerjaan gedung tersebut.
        Dipakai bersama oleh Master Bahan (panel Kelengkapan) dan Dashboard
        (peringatan bahan tanpa harga) agar basis hitungnya selalu sama. */
    protected function idBahanDipakaiGedung(): array
    {
        $set = [];
        foreach ($this->db()->query(
            'SELECT DISTINCT ak.bahan_id FROM analisa_komponen ak
             JOIN analisa a ON a.id = ak.analisa_id AND a.is_deleted = 0
             JOIN pekerjaan pk ON (pk.analisa_id = a.id OR (pk.analisa_id IS NULL AND pk.kode_analisa = a.kode)) AND pk.is_deleted = 0
             JOIN gedung g ON g.id = pk.gedung_id AND g.is_deleted = 0 AND g.didanai = 1
             WHERE a.sekolah_id = ? AND g.sekolah_id = ? AND ak.jenis = ? AND ak.bahan_id IS NOT NULL AND ak.is_deleted = 0',
            [$this->sid(), $this->sid(), 'bahan']
        )->getResultArray() as $r) {
            $set[(int) $r['bahan_id']] = true;
        }
        return $set;
    }

    /** ID sekolah yang sedang aktif (dari sesi; bawaan: sekolah pertama). */
    protected function sid(): int
    {
        $db = $this->db();
        $id = (int) (session()->get('sekolah_id') ?? 0);
        if ($id > 0 && $db->table('sekolah')->where(['id' => $id, 'is_deleted' => 0])->countAllResults() > 0) {
            return $id;
        }
        $row = $db->table('sekolah')->where('is_deleted', 0)->orderBy('id')->get()->getRowArray();
        $id = (int) ($row['id'] ?? 0);
        if ($id > 0) {
            session()->set('sekolah_id', $id);
        }
        return $id;
    }

    /** Baris sekolah aktif. */
    protected function sekolahAktif(): array
    {
        $id = $this->sid();
        return $id > 0 ? ($this->db()->table('sekolah')->where(['id' => $id, 'is_deleted' => 0])->get()->getRowArray() ?? []) : [];
    }

    /** Semua sekolah terdaftar (untuk pengalih di layout). */
    protected function semuaSekolah(): array
    {
        return $this->db()->table('sekolah')->where('is_deleted', 0)->orderBy('nama_sekolah')->get()->getResultArray();
    }

    /** Semua gedung sekolah aktif + persen kemajuan fisiknya (untuk menu). */
    protected function semuaGedung(): array
    {
        try {
            $rows = $this->db()->query(
                'SELECT g.*, COALESCE(r.nilai, 0) AS nilai_realisasi
                 FROM gedung g
                 LEFT JOIN (
                     SELECT p.gedung_id AS gid, SUM(rl.volume * COALESCE(p.harga_revisi, p.harga_satuan)) AS nilai
                     FROM realisasi rl JOIN pekerjaan p ON p.id = rl.pekerjaan_id
                     WHERE rl.is_deleted = 0 AND p.is_deleted = 0
                     GROUP BY p.gedung_id
                 ) r ON r.gid = g.id
                 WHERE g.sekolah_id = ? AND g.is_deleted = 0 ORDER BY g.urutan, g.id',
                [$this->sid()]
            )->getResultArray();
        } catch (\Throwable $e) {
            return [];
        }
        foreach ($rows as &$g) {
            $g['persen_fisik'] = (float) $g['nilai_boq'] > 0 ? min(100, (float) $g['nilai_realisasi'] / (float) $g['nilai_boq'] * 100) : 0;
        }
        return $rows;
    }

    /** Satu baris gedung milik sekolah aktif (null bila tidak ada). */
    protected function ambilGedung(int $id): ?array
    {
        $g = $this->db()->table('gedung')->where(['id' => $id, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
        return $g ?: null;
    }

    /**
     * Kebutuhan bahan satu gedung, dihitung dari BOQ x koefisien AHSP.
     * Mengembalikan baris per bahan master yang tertaut + daftar komponen tak tertaut.
     */
    /**
     * Faktor konversi satuan komponen AHSP ke satuan beli bahan master.
     * Koefisien AHSP semen/agregat dinyatakan dalam kg, sedangkan bahan dibeli
     * per zak (semen 50 kg) atau per m3 (pasir ~1.400 kg/m3, kerikil/batu ~1.600 kg/m3).
     */
    /** Peta konversi manual bahan (bahan_konversi), dimuat sekali per request. */
    private ?array $petaKonversi = null;

    /**
     * Nama kanonik jenis upah (keputusan AMWAL 22 Nov 2026: master upah
     * hanya 2 baris): semua varian "Tukang ..." → 'Tukang', semua varian
     * "Pekerja ..." → 'Pekerja'. Mandor & Kepala Tukang mengembalikan
     * null khusus: keduanya dihilangkan, bukan digabung. Nama lain
     * (mis. Peralatan) juga null dan tidak disentuh.
     */
    protected function upahKanon(?string $nama): ?string
    {
        $n = strtolower(trim((string) $nama));
        if ($n === '') {
            return null;
        }
        // Mandor & Kepala Tukang DIHILANGKAN (keputusan AMWAL 22 Nov 2026):
        // tidak dipetakan ke jenis mana pun; komponennya dihapus lunak
        // oleh perapian/impor dan tidak pernah terhitung.
        if (str_contains($n, 'mandor') || str_contains($n, 'kepala')) {
            return null;
        }
        if (str_contains($n, 'pekerja')) {
            return 'Pekerja';
        }
        if (str_contains($n, 'tukang')) {
            return 'Tukang';
        }
        return null;
    }

    protected function faktorManual(int $bahanId, string $satuanKomponen): ?float
    {
        if ($this->petaKonversi === null) {
            $this->petaKonversi = [];
            if ($this->db()->tableExists('bahan_konversi')) {
                foreach ($this->db()->table('bahan_konversi')
                    ->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getResultArray() as $k) {
                    $this->petaKonversi[(int) $k['bahan_id'] . '|' . mb_strtolower(trim((string) $k['satuan_komponen']))] = (float) $k['faktor'];
                }
            }
        }
        return $this->petaKonversi[$bahanId . '|' . mb_strtolower(trim($satuanKomponen))] ?? null;
    }

    protected function faktorSatuan(?string $satuanKomponen, array $bahan): float
    {
        $bahanId = (int) ($bahan['id'] ?? $bahan['bahan_id'] ?? 0);
        if ($bahanId > 0 && $satuanKomponen !== null && trim((string) $satuanKomponen) !== '') {
            $manual = $this->faktorManual($bahanId, (string) $satuanKomponen);
            if ($manual !== null) {
                return $manual;
            }
        }
        $sk = mb_strtolower(trim((string) $satuanKomponen));
        $sb = mb_strtolower(trim((string) ($bahan['satuan'] ?? '')));
        // Dokumen perencana tidak mencantumkan satuan beli (bahan hasil impor
        // bersatuan '-'): tebak satuan beli dari nama bahan agar konversi jalan.
        if ($sb === '' || $sb === '-') {
            $nb = mb_strtolower((string) ($bahan['nama'] ?? ''));
            if (str_contains($nb, 'semen')) {
                $sb = 'zak';
            } elseif (str_contains($nb, 'pasir') || str_contains($nb, 'kerikil') || str_contains($nb, 'batu')) {
                $sb = 'm3';
            } elseif (str_contains($nb, 'keramik')) {
                $sb = 'ktk';
            }
        }
        if ($sk === 'kg') {
            if (str_contains($sb, 'zak')) {
                return 1 / 50;
            }
            if (str_starts_with($sb, 'm')) {
                return str_contains(mb_strtolower((string) $bahan['nama']), 'pasir') ? 1 / 1400 : 1 / 1600;
            }
        }
        // Keramik dihitung AHSP per bh/pcs, dibeli per ktk (isi baku per ukuran)
        if (in_array($sk, ['bh', 'pcs', 'buah'], true) && $sb === 'ktk'
            && str_contains(mb_strtolower((string) $bahan['nama']), 'keramik')) {
            $nama = (string) $bahan['nama'];
            if (str_contains($nama, '40')) {
                return 1 / 6;
            }
            if (str_contains($nama, '30')) {
                return 1 / 11;
            }
            if (str_contains($nama, '25')) {
                return 1 / 16;
            }
            if (str_contains($nama, '20')) {
                return 1 / 25;
            }
        }
        return 1.0;
    }

    /**
     * Penerimaan bahan OTOMATIS dari BAST (keputusan AMWAL 25 Nov 2026):
     * barang masuk stok pada tanggal BAST, sebesar qty baris rincian SPK
     * yang tercakup BAP dari BAST itu (bast.bap_id). BAST lama tanpa
     * bap_id mencakup seluruh rincian SPK-nya. Catatan masuk manual di
     * Buku Material TIDAK dihitung lagi — stok murni dari BAST dikurangi
     * catatan keluar. Kunci hasil: bahan_id => qty diterima.
     */
    protected function masukBastPerBahan(): array
    {
        $peta = [];
        foreach ($this->db()->query(
            'SELECT d.bahan_id, SUM(d.qty) AS qty FROM spk_detail d
             JOIN spk s ON s.id = d.spk_id AND s.is_deleted = 0
             JOIN bahan b ON b.id = d.bahan_id
             WHERE b.sekolah_id = ? AND d.bahan_id IS NOT NULL AND d.is_deleted = 0
               AND (
                 EXISTS (SELECT 1 FROM bap_detail bd
                         JOIN bap bp ON bp.id = bd.bap_id AND bp.is_deleted = 0
                         JOIN bast x ON x.bap_id = bd.bap_id AND x.is_deleted = 0
                         WHERE bd.detail_id = d.id AND bd.is_deleted = 0 AND bd.kondisi NOT IN (\'Kurang\', \'Tidak Sesuai\'))
                 OR EXISTS (SELECT 1 FROM bast y WHERE y.spk_id = s.id AND y.bap_id IS NULL AND y.is_deleted = 0)
               )
             GROUP BY d.bahan_id',
            [$this->sid()]
        )->getResultArray() as $r) {
            $peta[(int) $r['bahan_id']] = (float) $r['qty'];
        }
        return $peta;
    }

    /**
     * Baris catatan MASUK otomatis dari BAST untuk Buku Material dan
     * ekspornya: satu baris per rincian SPK yang diterima (bila tercakup
     * beberapa BAST, dipakai yang tanggalnya paling awal). Tanggal =
     * tanggal BAST; kosong -> tanggal BAP -> tanggal pembuatan BAST.
     * Kolom: detail_id, bahan_id, kode, nama, satuan, masuk, tanggal,
     * spk_nomor, bast_urut, spk_id, bast_id (id untuk tautan cetak
     * dari rincian Buku Material).
     */
    protected function barisMasukBast(): array
    {
        $db = $this->db();
        $perDetail = [];
        $catat = static function (array $r) use (&$perDetail) {
            $did = (int) $r['detail_id'];
            $tgl = $r['tanggal'] ?? null;
            if (! isset($perDetail[$did]) || ($tgl !== null && ($perDetail[$did]['tanggal'] === null || $tgl < $perDetail[$did]['tanggal']))) {
                $perDetail[$did] = $r;
            }
        };
        foreach ($db->query(
            'SELECT d.id AS detail_id, d.bahan_id, b.kode, b.nama, b.satuan, d.qty AS masuk,
                    COALESCE(x.tanggal, bp.tanggal, DATE(x.created_at)) AS tanggal,
                    s.nomor AS spk_nomor, x.nomor_urut AS bast_urut, s.id AS spk_id, x.id AS bast_id
             FROM spk_detail d
             JOIN spk s ON s.id = d.spk_id AND s.is_deleted = 0
             JOIN bahan b ON b.id = d.bahan_id
             JOIN bap_detail bd ON bd.detail_id = d.id AND bd.is_deleted = 0 AND bd.kondisi NOT IN (\'Kurang\', \'Tidak Sesuai\')
             JOIN bap bp ON bp.id = bd.bap_id AND bp.is_deleted = 0
             JOIN bast x ON x.bap_id = bd.bap_id AND x.is_deleted = 0
             WHERE b.sekolah_id = ? AND d.bahan_id IS NOT NULL AND d.is_deleted = 0',
            [$this->sid()]
        )->getResultArray() as $r) {
            $catat($r);
        }
        // BAST lama tanpa bap_id: mencakup seluruh rincian SPK-nya.
        foreach ($db->query(
            'SELECT d.id AS detail_id, d.bahan_id, b.kode, b.nama, b.satuan, d.qty AS masuk,
                    COALESCE(y.tanggal, DATE(y.created_at)) AS tanggal,
                    s.nomor AS spk_nomor, y.nomor_urut AS bast_urut, s.id AS spk_id, y.id AS bast_id
             FROM spk_detail d
             JOIN spk s ON s.id = d.spk_id AND s.is_deleted = 0
             JOIN bahan b ON b.id = d.bahan_id
             JOIN bast y ON y.spk_id = s.id AND y.bap_id IS NULL AND y.is_deleted = 0
             WHERE b.sekolah_id = ? AND d.bahan_id IS NOT NULL AND d.is_deleted = 0',
            [$this->sid()]
        )->getResultArray() as $r) {
            $catat($r);
        }
        return array_values($perDetail);
    }

    /** Kolom bap_detail.spesifikasi (migrasi 000039) sudah ada? */
    protected function adaSpesifikasiBap(): bool
    {
        static $ada = null;
        if ($ada === null) {
            try {
                $ada = $this->db()->fieldExists('spesifikasi', 'bap_detail');
            } catch (\Throwable $e) {
                $ada = false;
            }
        }
        return $ada;
    }

    /** Tabel bast_detail (migrasi 000039) sudah ada? */
    protected function adaBastDetail(): bool
    {
        static $ada = null;
        if ($ada === null) {
            try {
                $ada = $this->db()->tableExists('bast_detail');
            } catch (\Throwable $e) {
                $ada = false;
            }
        }
        return $ada;
    }

    /** Kolom bap.pemeriksa_barang (migrasi 000040) sudah ada? */
    protected function adaPemeriksaBap(): bool
    {
        static $ada = null;
        if ($ada === null) {
            try {
                $ada = $this->db()->fieldExists('pemeriksa_barang', 'bap');
            } catch (\Throwable $e) {
                $ada = false;
            }
        }
        return $ada;
    }

    /**
     * Nama-nama pemeriksa panitia yang terisi di Pengaturan
     * (sekolah.pemeriksa1/2/3) — sumber opsi select "Pemeriksa
     * Barang" pada formulir BAP. Urutan mengikuti isian Pengaturan;
     * nama kosong dilewati.
     */
    protected function daftarPemeriksa(): array
    {
        $idn = $this->sekolahAktif();
        $nama = [];
        foreach (['pemeriksa1', 'pemeriksa2', 'pemeriksa3'] as $k) {
            $n = trim((string) ($idn[$k] ?? ''));
            if ($n !== '') {
                $nama[] = $n;
            }
        }
        return $nama;
    }

    /**
     * Pemeriksa Barang yang berlaku untuk satu BAP (keputusan Wilda
     * 1 Des 2026: cukup satu orang, bisa dipilih per BAP): pilihan
     * tersimpan pada BAP (`bap.pemeriksa_barang`) bila terisi,
     * selain itu pemeriksa pertama dari Pengaturan (perilaku
     * identitas cetakan sebelumnya). $terpilih adalah nilai kolom
     * BAP (null/kosong = belum dipilih).
     */
    protected function pemeriksaDari(?string $terpilih, array $daftar): string
    {
        $pilih = trim((string) ($terpilih ?? ''));
        if ($pilih !== '') {
            return $pilih;
        }
        return $daftar[0] ?? '';
    }

    /** Pemeriksa Barang berlaku untuk baris BAP (null = tanpa BAP). */
    protected function pemeriksaBap(?array $bap): string
    {
        return $this->pemeriksaDari(
            isset($bap['pemeriksa_barang']) ? (string) $bap['pemeriksa_barang'] : null,
            $this->daftarPemeriksa()
        );
    }

    /**
     * Item serah terima satu BAST untuk formulir & cetakan (format resmi
     * 2.7): sumber item sama seperti cetakan BAST selama ini (rincian
     * SPK), dilengkapi Jumlah diterima + Kondisi dari bast_detail bila
     * tercatat. Bawaan bila belum tercatat: diterima = diserahkan
     * (qty rincian SPK), kondisi mengikuti kondisi item BAP tertaut
     * (Baik/Cukup -> Baik; Kurang/Tidak Sesuai -> Rusak) atau 'Baik'.
     * Nilai BAST TIDAK dihitung dari sini — tetap dari bap_detail.
     */
    protected function itemBast(int $bastId, int $spkId, ?int $bapId): array
    {
        $db = $this->db();
        $items = $db->query(
            'SELECT d.id AS detail_id, COALESCE(b.nama, d.nama_manual) AS nama,
                    COALESCE(b.satuan, d.satuan_manual) AS satuan, d.qty
             FROM spk_detail d LEFT JOIN bahan b ON b.id = d.bahan_id
             WHERE d.spk_id = ? AND d.is_deleted = 0 ORDER BY d.id',
            [$spkId]
        )->getResultArray();
        $tercatat = [];
        if ($this->adaBastDetail()) {
            foreach ($db->table('bast_detail')->where(['bast_id' => $bastId, 'is_deleted' => 0])->get()->getResultArray() as $r) {
                $tercatat[(int) $r['detail_id']] = $r;
            }
        }
        $kondisiBap = [];
        if ($bapId) {
            foreach ($db->table('bap_detail')->where(['bap_id' => $bapId, 'is_deleted' => 0])->get()->getResultArray() as $r) {
                $kondisiBap[(int) $r['detail_id']] = (string) $r['kondisi'];
            }
        }
        foreach ($items as &$it) {
            $did = (int) $it['detail_id'];
            $it['diterima'] = isset($tercatat[$did]) && $tercatat[$did]['qty_diterima'] !== null
                ? (float) $tercatat[$did]['qty_diterima']
                : (float) $it['qty'];
            $it['kondisi'] = $tercatat[$did]['kondisi']
                ?? (in_array($kondisiBap[$did] ?? '', ['Kurang', 'Tidak Sesuai'], true) ? 'Rusak' : 'Baik');
        }
        unset($it);
        return $items;
    }

    /** @var array<int, array<int, array{qty: float, label: string}>>|null cache peta peruntukan gabungan per sekolah aktif */
    private ?array $cachePeruntukanGabungan = null;

    private ?int $cachePeruntukanSid = null;

    /**
     * Satu definisi pengenalan kebutuhan/peruntukan bahan untuk
     * SEMUA tempat (penjaga keluar, kebutuhanBahan, Sisa Bahan,
     * Dashboard sisa negatif, Master Bahan): komponen BOQ gedung
     * (bahan_id tertaut ATAU nama setara) digabung peruntukan SPK
     * termasuk SPK manual, qty = max(BOQ, SPK). Kasus Paku Biasa
     * bowplank AMWAL 22 Des 2026: penjaga sudah kenal tetapi
     * kebutuhan RAB Sisa Bahan/Dashboard masih 0 karena hanya
     * membaca komponen tertaut bahan_id.
     */
    protected function petaPeruntukanGabungan(): array
    {
        if ($this->cachePeruntukanGabungan === null || $this->cachePeruntukanSid !== $this->sid()) {
            $this->cachePeruntukanGabungan = $this->gabungPetaPeruntukan(
                $this->peruntukanBoqPerGedung(),
                $this->peruntukanSpkPerGedung()
            );
            $this->cachePeruntukanSid = $this->sid();
        }
        return $this->cachePeruntukanGabungan;
    }

    /** Normalisasi nama bahan/komponen untuk pencocokan nama setara. */
    protected function normalNamaBahan(string $nama): string
    {
        $n = mb_strtolower(trim($nama));
        $n = preg_replace('/\([^)]*\)/', ' ', $n);
        $n = preg_replace('/[^a-z0-9]+/u', ' ', (string) $n);
        return trim((string) preg_replace('/\s+/', ' ', (string) $n));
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
    protected function peruntukanSpkPerGedung(): array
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
    protected function peruntukanBoqPerGedung(): array
    {
        $db = $this->db();
        $normal = fn (string $nama): string => $this->normalNamaBahan($nama);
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
    protected function gabungPetaPeruntukan(array $a, array $b): array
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

    protected function kebutuhanBahan(int $gedungId): array
    {
        $db = $this->db();
        $mentah = $db->query(
            "SELECT b.id AS bahan_id, b.kode, b.nama, b.satuan, ak.satuan AS satuan_komponen,
                    SUM(COALESCE(p.volume_revisi, p.volume) * ak.koefisien) AS qty_mentah
             FROM pekerjaan p
             JOIN analisa a ON (a.id = p.analisa_id OR (p.analisa_id IS NULL AND a.kode = p.kode_analisa AND a.sekolah_id = ?))
             JOIN analisa_komponen ak ON ak.analisa_id = a.id AND ak.jenis = 'bahan' AND ak.bahan_id IS NOT NULL
             JOIN bahan b ON b.id = ak.bahan_id
             WHERE p.gedung_id = ? AND p.is_deleted = 0 AND a.is_deleted = 0 AND ak.is_deleted = 0 AND b.is_deleted = 0
             GROUP BY b.id, b.kode, b.nama, b.satuan, ak.satuan",
            [$this->sid(), $gedungId]
        )->getResultArray();
        $gabung = [];
        foreach ($mentah as $r) {
            $id = (int) $r['bahan_id'];
            if (! isset($gabung[$id])) {
                $gabung[$id] = $r + ['qty_butuh' => 0.0, 'dikonversi' => false, 'satuan_beda' => false];
            }
            $faktor = $this->faktorSatuan($r['satuan_komponen'] ?? null, $r);
            $gabung[$id]['qty_butuh'] += (float) $r['qty_mentah'] * $faktor;
            if ($faktor !== 1.0) {
                $gabung[$id]['dikonversi'] = true;
            } elseif (mb_strtolower(trim((string) ($r['satuan_komponen'] ?? ''))) !== ''
                && mb_strtolower(trim((string) ($r['satuan_komponen'] ?? ''))) !== mb_strtolower(trim((string) $r['satuan']))) {
                $gabung[$id]['satuan_beda'] = true;
            }
        }
        // Satu definisi dengan penjaga keluar (petaPeruntukanGabungan):
        // komponen BOQ nama setara + peruntukan SPK manual ikut
        // dihitung, qty = max(tertaut bahan_id, peta gabungan) agar
        // tidak dobel. Tanpa ini Paku Biasa bowplank kebutuhan RAB-nya
        // 0 di Sisa Bahan/Dashboard walau penjaga mengenalnya.
        $petaGabungan = $this->petaPeruntukanGabungan()[$gedungId] ?? [];
        if ($petaGabungan !== []) {
            $infoBahan = [];
            foreach ($db->table('bahan')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])
                ->whereIn('id', array_keys($petaGabungan))->get()->getResultArray() as $b) {
                $infoBahan[(int) $b['id']] = $b;
            }
            foreach ($petaGabungan as $bid => $pu) {
                $bid = (int) $bid;
                if (! isset($gabung[$bid])) {
                    if (! isset($infoBahan[$bid])) {
                        continue;
                    }
                    $b = $infoBahan[$bid];
                    $gabung[$bid] = ['bahan_id' => $bid, 'kode' => $b['kode'], 'nama' => $b['nama'],
                        'satuan' => $b['satuan'], 'satuan_komponen' => $b['satuan'], 'qty_mentah' => 0.0,
                        'qty_butuh' => 0.0, 'dikonversi' => false, 'satuan_beda' => false];
                }
                $gabung[$bid]['qty_butuh'] = max((float) $gabung[$bid]['qty_butuh'], (float) $pu['qty']);
                $gabung[$bid]['label_peruntukan'] = (string) ($pu['label'] ?? '');
            }
        }
        $tertaut = array_values($gabung);
        usort($tertaut, static fn ($a, $b) => $b['qty_butuh'] <=> $a['qty_butuh']);
        $takTertaut = $db->query(
            "SELECT ak.nama, SUM(COALESCE(p.volume_revisi, p.volume) * ak.koefisien) AS qty_butuh, COUNT(DISTINCT p.id) AS dipakai_pekerjaan
             FROM pekerjaan p
             JOIN analisa a ON (a.id = p.analisa_id OR (p.analisa_id IS NULL AND a.kode = p.kode_analisa AND a.sekolah_id = ?))
             JOIN analisa_komponen ak ON ak.analisa_id = a.id AND ak.jenis = 'bahan' AND ak.bahan_id IS NULL
             WHERE p.gedung_id = ? AND p.is_deleted = 0 AND a.is_deleted = 0 AND ak.is_deleted = 0
             GROUP BY ak.nama ORDER BY qty_butuh DESC",
            [$this->sid(), $gedungId]
        )->getResultArray();
        // Komponen tanpa bahan_id yang namanya setara bahan master
        // sudah terhitung di 'tertaut' lewat peta gabungan — jangan
        // tampil dobel sebagai tak tertaut.
        if ($takTertaut !== []) {
            $namaMaster = [];
            foreach ($db->table('bahan')->select('nama')
                ->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getResultArray() as $b) {
                $namaMaster[] = $this->normalNamaBahan((string) $b['nama']);
            }
            $takTertaut = array_values(array_filter($takTertaut, function ($t) use ($namaMaster) {
                $namaKomp = $this->normalNamaBahan((string) $t['nama']);
                foreach ($namaMaster as $namaBahan) {
                    if ($namaBahan !== '' && ($namaKomp === $namaBahan || str_starts_with($namaKomp, $namaBahan . ' '))) {
                        return false;
                    }
                }
                return true;
            }));
        }
        return ['tertaut' => $tertaut, 'tak_tertaut' => $takTertaut];
    }

    /** Kebutuhan upah satu gedung (orang-hari per jenis tenaga), dari BOQ x koefisien AHSP. */
    protected function kebutuhanUpah(int $gedungId): array
    {
        return $this->db()->query(
            "SELECT ak.nama AS jenis, SUM(COALESCE(p.volume_revisi, p.volume) * ak.koefisien) AS orang_hari,
                    COALESCE(MAX(um.tarif), MAX(umn.tarif), MAX(ak.tarif), 0) AS tarif
             FROM pekerjaan p
             JOIN analisa a ON (a.id = p.analisa_id OR (p.analisa_id IS NULL AND a.kode = p.kode_analisa AND a.sekolah_id = ?))
             JOIN analisa_komponen ak ON ak.analisa_id = a.id AND ak.jenis = 'upah'
             LEFT JOIN upah_master um ON um.id = ak.upah_id AND um.is_deleted = 0
             LEFT JOIN upah_master umn ON ak.upah_id IS NULL AND umn.sekolah_id = a.sekolah_id AND umn.jenis = ak.nama AND umn.is_deleted = 0
             WHERE p.gedung_id = ? AND p.is_deleted = 0 AND a.is_deleted = 0 AND ak.is_deleted = 0
               AND NOT EXISTS (SELECT 1 FROM upah_master umh WHERE umh.is_deleted = 1
                     AND (umh.id = ak.upah_id OR (ak.upah_id IS NULL AND umh.sekolah_id = a.sekolah_id AND umh.jenis = ak.nama)))
             GROUP BY ak.nama ORDER BY orang_hari DESC",
            [$this->sid(), $gedungId]
        )->getResultArray();
    }

    /** Gedung aktif yang didanai paket (untuk total & rekap tingkat sekolah). */
    protected function semuaGedungDidanai(): array
    {
        return array_values(array_filter($this->semuaGedung(), static fn ($g) => (int) ($g['didanai'] ?? 1) === 1));
    }

    /** Kebutuhan bahan gabungan seluruh gedung sekolah (per bahan master). */
    protected function kebutuhanBahanSekolah(): array
    {
        $gabung = [];
        $takTertaut = [];
        foreach ($this->semuaGedungDidanai() as $g) {
            $kb = $this->kebutuhanBahan((int) $g['id']);
            foreach ($kb['tertaut'] as $b) {
                $id = (int) $b['bahan_id'];
                if (! isset($gabung[$id])) {
                    $gabung[$id] = $b;
                } else {
                    $gabung[$id]['qty_butuh'] += (float) $b['qty_butuh'];
                    $gabung[$id]['dikonversi'] = $gabung[$id]['dikonversi'] || ! empty($b['dikonversi']);
                    $gabung[$id]['satuan_beda'] = ($gabung[$id]['satuan_beda'] ?? false) || ! empty($b['satuan_beda']);
                }
            }
            foreach ($kb['tak_tertaut'] as $t) {
                $takTertaut[$t['nama']] = ($takTertaut[$t['nama']] ?? 0) + (float) $t['qty_butuh'];
            }
        }
        $tertaut = array_values($gabung);
        usort($tertaut, static fn ($a, $b) => $b['qty_butuh'] <=> $a['qty_butuh']);
        return ['tertaut' => $tertaut, 'tak_tertaut' => $takTertaut];
    }

    /** Kebutuhan upah gabungan seluruh gedung sekolah (per jenis tenaga). */
    protected function kebutuhanUpahSekolah(): array
    {
        $gabung = [];
        foreach ($this->semuaGedungDidanai() as $g) {
            foreach ($this->kebutuhanUpah((int) $g['id']) as $u) {
                $j = $u['jenis'];
                if (! isset($gabung[$j])) {
                    $gabung[$j] = $u;
                } else {
                    $gabung[$j]['orang_hari'] += (float) $u['orang_hari'];
                }
            }
        }
        $rows = array_values($gabung);
        usort($rows, static fn ($a, $b) => $b['orang_hari'] <=> $a['orang_hari']);
        return $rows;
    }

    /** Total belanja terbayar sekolah: invoice 'Sudah Bayar' + pembayaran upah. */
    protected function totalBelanja(): float
    {
        $db = $this->db();
        $inv = $db->query(
            "SELECT COALESCE(SUM(i.nilai), 0) AS t FROM invoice i JOIN spk s ON s.id = i.spk_id
             WHERE i.status = 'Sudah Bayar' AND s.sekolah_id = ? AND i.is_deleted = 0 AND s.is_deleted = 0",
            [$this->sid()]
        )->getRowArray();
        $upah = $db->table('upah_bayar')->selectSum('jumlah')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
        return (float) ($inv['t'] ?? 0) + (float) ($upah['jumlah'] ?? 0);
    }

    /**
     * Fragmen SELECT hitungan invoice untuk status SPK otomatis
     * (statusSpk() di Common.php): inv_total = invoice aktif,
     * inv_lunas = invoice 'Sudah Bayar' yang punya jurnal pembayaran
     * aktif, inv_belum_bayar = sisanya (termasuk 'Sudah Bayar' tanpa
     * jurnal aktif — belum terbukti terbayar). $alias = alias tabel
     * spk pada query pemanggil. Setiap query yang MENAMPILKAN status
     * SPK wajib menyertakan fragmen ini; jangan menampilkan
     * spk.status mentah (kolom itu hanya penanda 'Batal').
     */
    protected function kolomStatusSpk(string $alias = 's'): string
    {
        $lunas = "i.status = 'Sudah Bayar' AND EXISTS (SELECT 1 FROM pembayaran pb WHERE pb.invoice_id = i.id AND pb.is_deleted = 0)";
        return "(SELECT COUNT(*) FROM invoice i WHERE i.spk_id = {$alias}.id AND i.is_deleted = 0) AS inv_total, "
            . "(SELECT COUNT(*) FROM invoice i WHERE i.spk_id = {$alias}.id AND i.is_deleted = 0 AND NOT ({$lunas})) AS inv_belum_bayar, "
            . "(SELECT COUNT(*) FROM invoice i WHERE i.spk_id = {$alias}.id AND i.is_deleted = 0 AND {$lunas}) AS inv_lunas";
    }

    /**
     * Pencadangan pagu sejak SPK (pola encumbrance SIPD/SAKTI): pagu
     * tersedia = total anggaran − terbayar − nilai SPK aktif yang belum
     * terbayar. SPK berstatus Batal tidak mencadangkan pagu. Kunci:
     * anggaran, terbayar, komitmen, tersedia.
     */
    protected function pencadanganPagu(): array
    {
        $anggaran = (float) ($this->sekolahAktif()['total_anggaran'] ?? 0);
        $terbayar = $this->totalBelanja();
        $row = $this->db()->query(
            "SELECT COALESCE(SUM(GREATEST(t.total - COALESCE(t.bayar, 0), 0)), 0) AS komitmen FROM (
                SELECT s.id,
                    (SELECT COALESCE(SUM(d.qty*d.harga),0) FROM spk_detail d WHERE d.spk_id = s.id AND d.is_deleted = 0) AS total,
                    (SELECT COALESCE(SUM(i.nilai),0) FROM invoice i WHERE i.spk_id = s.id AND i.is_deleted = 0 AND i.status = 'Sudah Bayar') AS bayar
                FROM spk s WHERE s.sekolah_id = ? AND s.is_deleted = 0 AND s.status <> 'Batal'
            ) t",
            [$this->sid()]
        )->getRowArray();
        $komitmen = (float) ($row['komitmen'] ?? 0);
        return [
            'anggaran' => $anggaran, 'terbayar' => $terbayar,
            'komitmen' => $komitmen, 'tersedia' => $anggaran - $terbayar - $komitmen,
        ];
    }

    /** Total nilai BOQ semua gedung AKTIF sebuah sekolah (volume x harga satuan pekerjaan aktif). */
    /** @var array<int, array<string, float>> cache peta harga AHSP per sekolah */
    private array $petaAhsp = [];

    private array $petaAhspId = [];

    private array $cacheAnalisaId = [];

    /**
     * Harga satuan hasil AHSP per kode analisa: jumlah koefisien x tarif
     * komponen aktif saat ini. Tarif komponen upah memakai yang terbesar
     * antara tarif komponen dan tarif Master Upah (sama seperti
     * kebutuhanUpah()). Inilah dasar penilaian BOQ berjalan.
     */
    protected function petaHargaAhsp(?int $sid = null): array
    {
        $sid = $sid ?? $this->sid();
        if (isset($this->petaAhsp[$sid])) {
            return $this->petaAhsp[$sid];
        }
        $this->petaAhsp[$sid] = [];
        $this->petaAhspId[$sid] = [];
        foreach ($this->db()->query(
            "SELECT a.id, a.kode, SUM(ak.koefisien * CASE WHEN ak.jenis = 'upah'
                        THEN GREATEST(COALESCE(ak.tarif, 0), COALESCE(
                            (SELECT MAX(um.tarif) FROM upah_master um WHERE um.id = ak.upah_id AND um.is_deleted = 0),
                            (SELECT MAX(um2.tarif) FROM upah_master um2 WHERE ak.upah_id IS NULL AND um2.sekolah_id = a.sekolah_id AND um2.jenis = ak.nama AND um2.is_deleted = 0), 0))
                        ELSE COALESCE(ak.tarif, 0) END) AS harga
             FROM analisa a JOIN analisa_komponen ak ON ak.analisa_id = a.id AND ak.is_deleted = 0
             WHERE a.sekolah_id = ? AND a.is_deleted = 0 GROUP BY a.id, a.kode",
            [$sid]
        )->getResultArray() as $r) {
            $this->petaAhsp[$sid][(string) $r['kode']] = (float) $r['harga'];
            $this->petaAhspId[$sid][(int) $r['id']] = (float) $r['harga'];
        }
        return $this->petaAhsp[$sid];
    }

    /** Harga AHSP satu kode analisa; null bila analisa/komponennya tidak ada. */
    protected function hargaAhspKode(?string $kode, ?int $sid = null): ?float
    {
        if ($kode === null || $kode === '') {
            return null;
        }
        $peta = $this->petaHargaAhsp($sid);
        return $peta[$kode] ?? null;
    }

    /** Harga AHSP satu analisa menurut id; null bila analisa/komponennya tidak ada. */
    protected function hargaAhspId(?int $analisaId, ?int $sid = null): ?float
    {
        if ($analisaId === null || $analisaId <= 0) {
            return null;
        }
        $sid = $sid ?? $this->sid();
        $this->petaHargaAhsp($sid);
        return $this->petaAhspId[$sid][$analisaId] ?? null;
    }

    /**
     * Id analisa dari kode pada satu sekolah (relasi pekerjaan -> analisa
     * sejak migrasi 000018). Dipakai jalur tulis agar analisa_id selalu
     * terisi mengikuti kode_analisa; null bila kode kosong/tidak dikenal.
     */
    protected function analisaIdDariKode(?string $kode, ?int $sid = null): ?int
    {
        $kode = trim((string) $kode);
        if ($kode === '') {
            return null;
        }
        $sid = $sid ?? $this->sid();
        $kunci = $sid . '|' . $kode;
        if (! array_key_exists($kunci, $this->cacheAnalisaId)) {
            $a = $this->db()->table('analisa')->select('id')
                ->where(['sekolah_id' => $sid, 'kode' => $kode, 'is_deleted' => 0])
                ->get()->getRowArray();
            $this->cacheAnalisaId[$kunci] = $a ? (int) $a['id'] : null;
        }
        return $this->cacheAnalisaId[$kunci];
    }

    /** Total BOQ berjalan satu gedung dengan dasar harga berjalan (AHSP). */
    protected function totalBoqGedung(int $gedungId): float
    {
        $total = 0.0;
        foreach ($this->db()->table('pekerjaan')
            ->select('volume, volume_revisi, harga_satuan, harga_revisi, kode_analisa, analisa_id')
            ->where(['gedung_id' => $gedungId, 'is_deleted' => 0])->get()->getResultArray() as $p) {
            $total += $this->volBerjalan($p) * $this->hargaBerjalan($p);
        }
        return $total;
    }

    /** Nilai realisasi satu gedung: volume realisasi x harga berjalan pekerjaannya. */
    protected function nilaiRealisasiGedung(int $gedungId): float
    {
        $total = 0.0;
        foreach ($this->db()->query(
            'SELECT r.volume, p.harga_satuan, p.harga_revisi, p.kode_analisa, p.analisa_id
             FROM realisasi r JOIN pekerjaan p ON p.id = r.pekerjaan_id
             WHERE p.gedung_id = ? AND r.is_deleted = 0 AND p.is_deleted = 0',
            [$gedungId]
        )->getResultArray() as $r) {
            $total += (float) $r['volume'] * $this->hargaBerjalan($r);
        }
        return $total;
    }

    /** Nilai realisasi per tanggal satu gedung (untuk Kurva S). */
    protected function nilaiRealisasiPerTanggal(int $gedungId): array
    {
        $per = [];
        foreach ($this->db()->query(
            'SELECT r.tanggal, r.volume, p.harga_satuan, p.harga_revisi, p.kode_analisa, p.analisa_id
             FROM realisasi r JOIN pekerjaan p ON p.id = r.pekerjaan_id
             WHERE p.gedung_id = ? AND r.is_deleted = 0 AND p.is_deleted = 0
             ORDER BY r.tanggal',
            [$gedungId]
        )->getResultArray() as $r) {
            $per[$r['tanggal']] = ($per[$r['tanggal']] ?? 0.0) + (float) $r['volume'] * $this->hargaBerjalan($r);
        }
        $hasil = [];
        foreach ($per as $tgl => $nilai) {
            $hasil[] = ['tanggal' => $tgl, 'nilai' => $nilai];
        }
        return $hasil;
    }

    protected function totalBoqAktif(?int $sid = null): float
    {
        $sid = $sid ?? $this->sid();
        $total = 0.0;
        foreach ($this->db()->query(
            'SELECT p.volume, p.volume_revisi, p.harga_satuan, p.harga_revisi, p.kode_analisa, p.analisa_id
             FROM pekerjaan p JOIN gedung g ON g.id = p.gedung_id
             WHERE g.sekolah_id = ? AND p.is_deleted = 0 AND g.is_deleted = 0 AND g.didanai = 1',
            [$sid]
        )->getResultArray() as $p) {
            $total += $this->volBerjalan($p) * $this->hargaBerjalan($p, $sid);
        }
        return $total;
    }

    /**
     * Verifikasi anggaran: total BOQ gedung aktif + biaya non-gedung
     * dibandingkan pagu sekolah. Mengembalikan [total_boq, biaya_lain,
     * total_semua, pagu, selisih (pagu - total_semua), gedung (jumlah aktif)].
     */
    protected function verifikasiAnggaran(?int $sid = null): array
    {
        $sid = $sid ?? $this->sid();
        $sekolah = $this->db()->table('sekolah')->where('id', $sid)->get()->getRowArray() ?: [];
        $n = $this->db()->query(
            'SELECT COUNT(*) AS n FROM gedung WHERE sekolah_id = ? AND is_deleted = 0 AND didanai = 1',
            [$sid]
        )->getRowArray();
        $nSemua = $this->db()->query(
            'SELECT COUNT(*) AS n FROM gedung WHERE sekolah_id = ? AND is_deleted = 0',
            [$sid]
        )->getRowArray();
        $total = $this->totalBoqAktif($sid);
        $pagu = (float) ($sekolah['total_anggaran'] ?? 0);
        $bl = $this->db()->query(
            'SELECT COALESCE(SUM(jumlah), 0) AS t FROM biaya_lain WHERE sekolah_id = ? AND is_deleted = 0',
            [$sid]
        )->getRowArray();
        $biayaLain = (float) ($bl['t'] ?? 0);
        $totalSemua = $total + $biayaLain;
        return [
            'total_boq' => $total,
            'biaya_lain' => $biayaLain,
            'total_semua' => $totalSemua,
            'pagu' => $pagu,
            'selisih' => $pagu - $totalSemua,
            'gedung' => (int) ($n['n'] ?? 0),
            'gedung_semua' => (int) ($nSemua['n'] ?? 0),
        ];
    }

    /** Total RAB awal (volume & harga dokumen perencana, sebelum revisi). */
    protected function totalRabAwal(?int $sid = null): float
    {
        $sid = $sid ?? $this->sid();
        $total = 0.0;
        foreach ($this->db()->query(
            'SELECT p.volume, p.harga_satuan, p.kode_analisa, p.analisa_id
             FROM pekerjaan p JOIN gedung g ON g.id = p.gedung_id
             WHERE g.sekolah_id = ? AND p.is_deleted = 0 AND g.is_deleted = 0 AND g.didanai = 1',
            [$sid]
        )->getResultArray() as $p) {
            $harga = $this->hargaAhspId(isset($p['analisa_id']) ? (int) $p['analisa_id'] : null, $sid)
                ?? $this->hargaAhspKode($p['kode_analisa'] ?? null, $sid)
                ?? (float) $p['harga_satuan'];
            $total += (float) $p['volume'] * $harga;
        }
        return $total;
    }

    /** Volume berjalan sebuah pekerjaan: hasil revisi disahkan, atau awal. */
    protected function volBerjalan(array $p): float
    {
        return (float) ($p['volume_revisi'] ?? $p['volume'] ?? 0);
    }

    /**
     * Harga satuan berjalan sebuah pekerjaan. Urutan dasarnya:
     * harga revisi yang disahkan (BA Revisi) > harga hasil AHSP
     * (jumlah komponen analisa terkini) > harga satuan dokumen BOQ
     * (untuk pekerjaan tanpa analisa/komponen).
     */
    /**
     * Simpan satu sel realisasi mingguan Simulasi (tabel simulasi_realisasi):
     * nilai > 0 di-upsert (baris terhapus lunak dihidupkan lagi), nilai 0
     * menghapus lunak barisnya. Satu-satunya jalur tulis tabel ini — dipakai
     * Simulasi::simpan (formulir massal) dan Kurva::simpanRealisasi (isi per
     * baris di halaman Kurva S). Mengembalikan true bila nilai tersimpan.
     */
    protected function simpanRealisasiSimulasi(int $mingguKe, int $gedungId, float $nilai): bool
    {
        $db = $this->db();
        $ada = $db->table('simulasi_realisasi')
            ->where(['sekolah_id' => $this->sid(), 'minggu_ke' => $mingguKe, 'gedung_id' => $gedungId])->get()->getRowArray();
        if ($nilai > 0) {
            if ($ada) {
                $db->table('simulasi_realisasi')->where('id', (int) $ada['id'])
                    ->update(['bobot' => $nilai, 'is_deleted' => 0, 'deleted_at' => null, 'updated_at' => waktuDb()]);
            } else {
                $db->table('simulasi_realisasi')
                    ->insert(['sekolah_id' => $this->sid(), 'minggu_ke' => $mingguKe, 'gedung_id' => $gedungId, 'bobot' => $nilai, 'created_at' => waktuDb(), 'updated_at' => waktuDb()]);
            }
            return true;
        }
        if ($ada && (int) $ada['is_deleted'] === 0) {
            $this->hapusLunak('simulasi_realisasi', ['id' => (int) $ada['id']]);
        }
        return false;
    }

    protected function hargaBerjalan(array $p, ?int $sid = null): float
    {
        if (($p['harga_revisi'] ?? null) !== null) {
            return (float) $p['harga_revisi'];
        }
        return $this->hargaAhspId(isset($p['analisa_id']) ? (int) $p['analisa_id'] : null, $sid)
            ?? $this->hargaAhspKode($p['kode_analisa'] ?? null, $sid)
            ?? (float) ($p['harga_satuan'] ?? 0);
    }

    /**
     * Nomor SPK berikutnya untuk satu sekolah: MAX(nomor) dari SELURUH
     * baris spk sekolah itu, termasuk yang terhapus lunak, ditambah 1.
     * Kunci unik spk_sekolah_nomor tetap dipegang baris terhapus, jadi
     * menghitung hanya dari baris aktif menyebabkan tabrakan
     * "duplicate entry" sesudah ada SPK yang dihapus. Dipakai semua
     * jalur pembuatan SPK (Register SPK, Rencana Belanja, Rencana
     * Mingguan) — jangan menghitung nomor dengan cara lain.
     */
    protected function nomorSpkBerikutnya(?int $sid = null): int
    {
        $row = $this->db()->query(
            'SELECT MAX(nomor) m FROM spk WHERE sekolah_id = ?',
            [$sid ?? $this->sid()]
        )->getRow();
        return ((int) ($row->m ?? 0)) + 1;
    }

    /** Kelompokkan baris sumber SPK per penyedia; 0 = tanpa penyedia. */
    protected function kelompokSpkPerPenyedia(array $baris): array
    {
        $kelompok = [];
        foreach ($baris as $barisSumber) {
            $penyediaId = (int) ($barisSumber['penyedia_id'] ?? 0);
            $kelompok[$penyediaId][] = $barisSumber;
        }
        return $kelompok;
    }

    /**
     * Bagi $total ke kunci-kunci $bobot menurut porsi bobotnya (pola
     * alokasi hitungGabungan): dibulatkan 3 desimal (presisi qty
     * spk_detail), sisa pembulatan diberikan ke bobot terbesar agar
     * jumlahnya persis $total. Kunci berbobot <= 0 dan hasil 0 dilewati.
     *
     * @param array<int|string, float> $bobot
     * @return array<int|string, float>
     */
    protected function alokasiProporsional(float $total, array $bobot): array
    {
        $bobot = array_filter(array_map('floatval', $bobot), static fn ($v) => $v > 0);
        if ($total <= 0 || $bobot === []) {
            return [];
        }
        $jumlahBobot = array_sum($bobot);
        $hasil = [];
        $teralokasi = 0.0;
        $kunciTerbesar = null;
        foreach ($bobot as $k => $v) {
            $a = round($total * $v / $jumlahBobot, 3);
            $hasil[$k] = $a;
            $teralokasi += $a;
            if ($kunciTerbesar === null || $v > $bobot[$kunciTerbesar]) {
                $kunciTerbesar = $k;
            }
        }
        if ($kunciTerbesar !== null && abs($total - $teralokasi) >= 0.0005) {
            $hasil[$kunciTerbesar] = round($hasil[$kunciTerbesar] + ($total - $teralokasi), 3);
        }
        return array_filter($hasil, static fn ($v) => $v > 0);
    }

    /**
     * Alokasi qty beli satu bahan ke pekerjaan menurut kontribusi
     * kebutuhan kotornya — menjadi baris peruntukan SPK agar bahan yang
     * digabung dalam satu baris rincian tetap tercatat peruntukannya per
     * pekerjaan/gedung (audit + keluar-masuk material).
     *
     * @param array<int, array{gedung_id: ?int, kotor: float}> $kontribusi pekerjaan_id => kontribusi
     * @return list<array{pekerjaan_id: int, gedung_id: ?int, qty: float}>
     */
    protected function peruntukanDariKontribusi(float $qtyBeli, array $kontribusi): array
    {
        $bobot = [];
        foreach ($kontribusi as $pid => $k) {
            $bobot[(int) $pid] = (float) ($k['kotor'] ?? 0);
        }
        $keluar = [];
        foreach ($this->alokasiProporsional($qtyBeli, $bobot) as $pid => $qty) {
            $keluar[] = [
                'pekerjaan_id' => (int) $pid,
                'gedung_id'    => isset($kontribusi[$pid]['gedung_id']) ? (int) $kontribusi[$pid]['gedung_id'] : null,
                'qty'          => $qty,
            ];
        }
        return $keluar;
    }

    /**
     * Tulis baris peruntukan untuk satu rincian SPK. Diam bila tabel
     * spk_detail_peruntukan belum dimigrasi (000035).
     *
     * @param list<array{pekerjaan_id: ?int, gedung_id: ?int, qty: float}> $alokasi
     */
    protected function tulisPeruntukan(int $detailId, array $alokasi): void
    {
        if ($alokasi === [] || ! $this->db()->tableExists('spk_detail_peruntukan')) {
            return;
        }
        $now = waktuDb();
        foreach ($alokasi as $a) {
            if ((float) ($a['qty'] ?? 0) <= 0) {
                continue;
            }
            $this->db()->table('spk_detail_peruntukan')->insert([
                'sekolah_id'   => $this->sid(),
                'detail_id'    => $detailId,
                'pekerjaan_id' => ! empty($a['pekerjaan_id']) ? (int) $a['pekerjaan_id'] : null,
                'gedung_id'    => ! empty($a['gedung_id']) ? (int) $a['gedung_id'] : null,
                'qty'          => (float) $a['qty'],
                'created_at'   => $now, 'updated_at' => $now,
            ]);
        }
    }

    /**
     * Tulis baris spk_tenaga dari kebutuhan upah terhitung: jenis
     * dikanonkan upahKanon() (Mandor/Kepala dilewati — sudah dihilangkan
     * dari aplikasi), OH dijumlah per jenis kanonik, jumlah orang =
     * ceil(OH / hari) seperti jalur Rencana Belanja. Pemanggil menulisnya
     * hanya ke SPK pertama dari satu batch rencana agar tidak dobel.
     *
     * @param list<array<string, mixed>> $upah baris berlabel nama|jenis + oh|orang_hari
     * @return int jumlah baris tenaga yang ditulis
     */
    protected function tulisTenagaSpk(int $spkId, array $upah, int $hari, string $keterangan): int
    {
        $perJenis = [];
        foreach ($upah as $u) {
            $kanon = $this->upahKanon((string) ($u['jenis'] ?? $u['nama'] ?? ''));
            $oh = (float) ($u['orang_hari'] ?? $u['oh'] ?? 0);
            if ($kanon === null || $oh <= 0) {
                continue;
            }
            $perJenis[$kanon] = ($perJenis[$kanon] ?? 0.0) + $oh;
        }
        $now = waktuDb();
        $n = 0;
        foreach ($perJenis as $jenis => $oh) {
            $this->db()->table('spk_tenaga')->insert([
                'sekolah_id' => $this->sid(), 'spk_id' => $spkId, 'jenis' => $jenis, 'keahlian' => null,
                'oh' => round($oh, 2), 'jumlah_orang' => (int) ceil($oh / max(1, $hari)),
                'keterangan' => $keterangan,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $n++;
        }
        return $n;
    }

    /**
     * Tulis satu SPK baru dari rencana: kepala SPK + rincian tergabung
     * (satu baris per bahan) + peruntukan + tenaga. Jalur bersama ketiga
     * alur buat-SPK dari rencana (Rencana Mingguan, gabungan, Rencana
     * Belanja). Pemanggil membungkus transaksi dan mencatat audit; nomor
     * diambil dari nomorSpkBerikutnya() di sini agar beberapa SPK dalam
     * satu transaksi bernomor berurutan.
     *
     * @param array<string, mixed> $kepala kolom spk tanpa nomor/sekolah_id/timestamp
     * @param list<array{bahan_id: int, qty: float, harga: int, gedung_id: ?int}> $baris
     * @param array<int, list<array{pekerjaan_id: ?int, gedung_id: ?int, qty: float}>> $peruntukan bahan_id => alokasi
     * @param list<array<string, mixed>> $tenaga baris upah terhitung (pemanggil: hanya SPK pertama batch)
     * @return array{id: int, nomor: int}
     */
    protected function tulisSpkBaru(array $kepala, array $baris, array $peruntukan = [], array $tenaga = [], int $hariTenaga = 6, string $keteranganTenaga = ''): array
    {
        $db = $this->db();
        $now = waktuDb();
        $nomor = $this->nomorSpkBerikutnya();
        $db->table('spk')->insert($kepala + [
            'sekolah_id' => $this->sid(), 'nomor' => $nomor,
            // Status SPK otomatis: kolom hanya penanda Batal.
            'status' => ($kepala['status'] ?? null) === 'Batal' ? 'Batal' : 'Aktif',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $spkId = (int) $db->insertID();
        foreach ($baris as $b) {
            $db->table('spk_detail')->insert([
                'spk_id' => $spkId, 'bahan_id' => (int) $b['bahan_id'], 'sekolah_id' => $this->sid(),
                'gedung_id' => $b['gedung_id'] ?? null,
                'qty' => (float) $b['qty'], 'harga' => (int) $b['harga'],
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $detailId = (int) $db->insertID();
            if (! empty($peruntukan[(int) $b['bahan_id']])) {
                $this->tulisPeruntukan($detailId, $peruntukan[(int) $b['bahan_id']]);
            }
        }
        if ($tenaga !== []) {
            $this->tulisTenagaSpk($spkId, $tenaga, $hariTenaga, $keteranganTenaga);
        }
        return ['id' => $spkId, 'nomor' => $nomor];
    }

    /**
     * Hitung ulang volume/harga berjalan satu pekerjaan dari revisi
     * disahkan TERAKHIR yang menyentuhnya (jenis volume/hapus/ganti).
     * Tanpa revisi disahkan, berjalan kembali ke RAB awal (NULL).
     */
    protected function segarkanBerjalan(int $pekerjaanId): void
    {
        $r = $this->db()->table('revisi_pekerjaan')
            ->where(['pekerjaan_id' => $pekerjaanId, 'status' => 'disahkan', 'is_deleted' => 0])
            ->whereIn('jenis', ['volume', 'hapus', 'ganti'])
            ->orderBy('disahkan_at', 'DESC')->orderBy('id', 'DESC')
            ->get()->getRowArray();
        $ubah = ['volume_revisi' => null, 'harga_revisi' => null];
        if ($r) {
            $ubah['volume_revisi'] = $r['jenis'] === 'volume' ? $r['volume_baru'] : 0;
            $ubah['harga_revisi'] = $r['harga_baru'] !== null ? (float) $r['harga_baru'] : null;
        }
        $this->db()->table('pekerjaan')->where('id', $pekerjaanId)->update($ubah);
    }

    /**
     * Kontrol pagu (Aturan 4): total belanja tidak boleh melebihi total anggaran.
     * Mengembalikan [boleh, sisa_sebelum, total_anggaran].
     */
    /** Nama bulan Indonesia 1–12. */
    protected function namaBulan(int $b): string
    {
        return [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][$b] ?? '';
    }

    /**
     * Bulan buku yang sudah ditutup pada tahun anggaran sekolah aktif
     * (tabel tutup_buku). Mengembalikan peta bulan (1–12) => baris tutup.
     */
    protected function petaTutupBuku(): array
    {
        $tahun = (int) ($this->sekolahAktif()['tahun_anggaran'] ?? date('Y'));
        $peta = [];
        if ($this->db()->tableExists('tutup_buku')) {
            foreach ($this->db()->table('tutup_buku')
                ->where(['sekolah_id' => $this->sid(), 'tahun' => $tahun, 'is_deleted' => 0])
                ->orderBy('bulan')->get()->getResultArray() as $r) {
                $peta[(int) $r['bulan']] = $r;
            }
        }
        return $peta;
    }

    /**
     * Bulan Terbuka (keputusan AMWAL 26 Nov 2026 — Tutup Buku bulanan):
     * bulan terkecil dalam tahun_anggaran yang belum ditutup. Semua
     * pencatatan arus kas hanya diterima bertanggal dalam bulan ini;
     * sesudah buku bulan n ditutup, pencatatan berikutnya langsung masuk
     * bulan n+1. null bila kedua belas bulan sudah ditutup.
     *
     * @return array{bulan:int, tahun:int, ym:string, label:string, awal:string, akhir:string}|null
     */
    protected function bulanTerbuka(): ?array
    {
        $tahun = (int) ($this->sekolahAktif()['tahun_anggaran'] ?? date('Y'));
        $tertutup = $this->petaTutupBuku();
        for ($b = 1; $b <= 12; $b++) {
            if (! isset($tertutup[$b])) {
                $ym = sprintf('%04d-%02d', $tahun, $b);
                return [
                    'bulan' => $b, 'tahun' => $tahun, 'ym' => $ym,
                    'label' => $this->namaBulan($b) . ' ' . $tahun,
                    'awal' => $ym . '-01', 'akhir' => date('Y-m-t', strtotime($ym . '-01')),
                ];
            }
        }
        return null;
    }

    /**
     * Penjaga Tutup Buku: kembalikan pesan galat bila tanggal (ISO;
     * kosong = hari ini) tidak jatuh di Bulan Terbuka — bulan sudah
     * ditutup, bulan sesudah bulan terbuka (belum dibuka), atau di luar
     * tahun anggaran. null bila lolos. WAJIB dipanggil setiap endpoint
     * pencatatan DAN penghapusan transaksi uang.
     */
    protected function galatBulanTertutup(?string $tanggal): ?string
    {
        $tahun = (int) ($this->sekolahAktif()['tahun_anggaran'] ?? date('Y'));
        $bt = $this->bulanTerbuka();
        if ($bt === null) {
            return 'Semua bulan tahun anggaran ' . $tahun . ' sudah ditutup — pencatatan uang tidak diterima lagi. '
                . 'Buka kembali buku lewat menu Buku Kas (admin) bila memang perlu koreksi.';
        }
        $t = $tanggal ?: date('Y-m-d');
        $ym = substr((string) $t, 0, 7);
        if ($ym === $bt['ym']) {
            return null;
        }
        if ((int) substr($ym, 0, 4) !== $tahun) {
            return 'Tanggal ' . tgl($t) . ' berada di luar tahun anggaran ' . $tahun
                . ' — pencatatan uang hanya diterima dalam Bulan Terbuka ' . $bt['label'] . '.';
        }
        if ($ym < $bt['ym']) {
            return 'Buku bulan ' . $this->namaBulan((int) substr($ym, 5, 2)) . ' ' . $tahun . ' sudah ditutup — '
                . 'tanggal ' . tgl($t) . ' tidak bisa dicatat/diubah lagi. Pencatatan masuk Bulan Terbuka ' . $bt['label'] . '.';
        }
        return 'Bulan ' . $this->namaBulan((int) substr($ym, 5, 2)) . ' ' . $tahun . ' belum dibuka — '
            . 'tutup buku ' . $bt['label'] . ' lebih dulu lewat menu Buku Kas. Pencatatan saat ini masuk Bulan Terbuka ' . $bt['label'] . '.';
    }

    /**
     * Tanggal bawaan formulir pencatatan uang: hari ini bila berada di
     * Bulan Terbuka, selain itu hari pertama Bulan Terbuka — sehingga
     * sesudah tutup buku, formulir langsung mengarah ke bulan n+1.
     */
    protected function tanggalBulanBekerja(): string
    {
        $bt = $this->bulanTerbuka();
        $hariIni = date('Y-m-d');
        if ($bt === null || substr($hariIni, 0, 7) === $bt['ym']) {
            return $hariIni;
        }
        return $bt['awal'];
    }

    /**
     * Tanggal bawaan dokumen operasional (SPK/BAP/BAST) dari tanggal
     * warisan (keputusan Wilda 30 Nov 2026: pemilih tanggal SPK, BAP,
     * dan BAST memakai bulan yang ditetapkan di Pengaturan — yaitu
     * Bulan Terbuka). Tanggal warisan (tgl_selesai SPK untuk BAP,
     * tanggal BAP untuk BAST) dipakai bila jatuh di Bulan Terbuka;
     * selain itu hari ini bila di Bulan Terbuka, atau hari pertama
     * Bulan Terbuka (pola tanggalBulanBekerja()). Fungsi murni agar
     * dapat diuji tanpa database.
     */
    protected function tanggalDokumenDari(?string $warisan, ?array $bt, string $hariIni): string
    {
        if ($bt !== null && $warisan !== null && $warisan !== '' && substr($warisan, 0, 7) === ($bt['ym'] ?? '')) {
            return $warisan;
        }
        if ($bt === null || substr($hariIni, 0, 7) === ($bt['ym'] ?? '')) {
            return $hariIni;
        }
        return (string) ($bt['awal'] ?? $hariIni);
    }

    /** Tanggal bawaan dokumen operasional dari data hidup (Bulan Terbuka sekolah aktif). */
    protected function tanggalDokumenBawaan(?string $warisan): string
    {
        return $this->tanggalDokumenDari($warisan, $this->bulanTerbuka(), date('Y-m-d'));
    }

    /**
     * SATU aturan tanggal bawaan form Belanja (Paket 1, 13 Des 2026):
     * tanggal warisan tahap sebelumnya bila jatuh di Bulan Terbuka;
     * selain itu hari ini bila di Bulan Terbuka; selain itu hari
     * pertama Bulan Terbuka. Lantai (mis. tanggal SPK/BAST/invoice/
     * pencatatan terakhir) menaikkan bawaan, dijepit akhir Bulan
     * Terbuka. Mengembalikan [tanggal, asal] — asal ditampilkan di
     * form agar pengguna tahu dari mana tanggal itu datang. Fungsi
     * murni agar dapat diuji tanpa database.
     */
    protected function tanggalBawaanDari(?string $warisan, ?array $bt, string $hariIni, ?string $lantai = null, string $labelWarisan = 'tanggal tahap sebelumnya'): array
    {
        if ($bt !== null && $warisan !== null && $warisan !== '' && substr($warisan, 0, 7) === ($bt['ym'] ?? '')) {
            $tgl = $warisan;
            $asal = 'dari ' . $labelWarisan . ' (' . tgl($warisan) . ')';
        } elseif ($bt === null || substr($hariIni, 0, 7) === ($bt['ym'] ?? '')) {
            $tgl = $hariIni;
            $asal = 'hari ini';
        } else {
            $tgl = (string) ($bt['awal'] ?? $hariIni);
            $asal = 'awal Bulan Terbuka ' . ($bt['label'] ?? '');
        }
        if ($lantai !== null && $lantai !== '' && $tgl < $lantai) {
            $tgl = $lantai;
            $asal = 'tidak sebelum ' . $labelWarisan . ' (' . tgl($lantai) . ')';
            if ($bt !== null && $tgl > (string) $bt['akhir']) {
                $tgl = (string) $bt['akhir'];
                $asal .= ', dijepit akhir Bulan Terbuka ' . ($bt['label'] ?? '');
            }
        }
        return [$tgl, trim($asal)];
    }

    /** Tanggal bawaan form Belanja + label asal dari data hidup. */
    protected function tanggalBawaanForm(?string $warisan = null, ?string $lantai = null, string $labelWarisan = 'tanggal tahap sebelumnya'): array
    {
        return $this->tanggalBawaanDari($warisan, $this->bulanTerbuka(), date('Y-m-d'), $lantai, $labelWarisan);
    }

    /**
     * SATU aturan tanggal bawaan form Keuangan (Paket 1, 13 Des 2026):
     * hari ini bila jatuh di Bulan Terbuka; selain itu tanggal
     * pencatatan terakhir DI Bulan Terbuka (bukan hari ini mentah di
     * luar Bulan Terbuka, bukan tanggal 1 yang bisa mendahului
     * kewajiban/peristiwa yang dicatat); belum ada pencatatan di Bulan
     * Terbuka -> awal Bulan Terbuka. Lantai (pencatatan terakhir untuk
     * upah/jurnal) menaikkan bawaan bila di dalam Bulan Terbuka; lantai
     * yang melewati akhir Bulan Terbuka (data lama sesudah bulan
     * terbuka) dijepit akhir bulan + asal menyebut keadaannya —
     * rentang pemilih tetap sah dan penjaga lantai server tidak
     * dilonggarkan. Mengembalikan [tanggal, asal]. Fungsi murni.
     */
    protected function tanggalBawaanKeuanganDari(?array $bt, string $hariIni, ?string $terakhirDiBulanTerbuka, ?string $lantai = null, string $labelLantai = 'pencatatan terakhir'): array
    {
        if ($bt === null) {
            $tgl = $hariIni;
            $asal = 'hari ini';
        } elseif (substr($hariIni, 0, 7) === ($bt['ym'] ?? '')) {
            $tgl = $hariIni;
            $asal = 'hari ini, di Bulan Terbuka ' . ($bt['label'] ?? '');
        } elseif ($terakhirDiBulanTerbuka !== null && $terakhirDiBulanTerbuka !== ''
            && substr($terakhirDiBulanTerbuka, 0, 7) === ($bt['ym'] ?? '')) {
            $tgl = $terakhirDiBulanTerbuka;
            $asal = 'pencatatan terakhir di Bulan Terbuka ' . ($bt['label'] ?? '') . ' (' . tgl($terakhirDiBulanTerbuka) . ')';
        } else {
            $tgl = (string) ($bt['awal'] ?? $hariIni);
            $asal = 'awal Bulan Terbuka ' . ($bt['label'] ?? '') . ' (belum ada pencatatan bulan ini)';
        }
        if ($lantai !== null && $lantai !== '' && $tgl < $lantai) {
            if ($bt !== null && $lantai > (string) $bt['akhir']) {
                $tgl = (string) $bt['akhir'];
                $asal = $labelLantai . ' (' . tgl($lantai) . ') berada sesudah Bulan Terbuka ' . ($bt['label'] ?? '')
                    . ' — tanggal dijepit akhir bulan; tutup buku berurutan sampai bulan pencatatan itu sebelum mencatat lagi';
            } else {
                $tgl = $lantai;
                $asal = 'tidak sebelum ' . $labelLantai . ' (' . tgl($lantai) . ')';
            }
        }
        return [$tgl, trim($asal)];
    }

    /** Tanggal bawaan form Keuangan + label asal dari data hidup. */
    protected function tanggalBawaanKeuangan(?string $lantai = null, string $labelLantai = 'pencatatan terakhir'): array
    {
        $bt = $this->bulanTerbuka();
        $terakhir = null;
        if ($bt !== null) {
            foreach ($this->daftarTanggalPencatatan() as $d) {
                $t = (string) ($d['tanggal'] ?? '');
                if (substr($t, 0, 7) === $bt['ym'] && ($terakhir === null || $t > $terakhir)) {
                    $terakhir = $t;
                }
            }
        }
        return $this->tanggalBawaanKeuanganDari($bt, date('Y-m-d'), $terakhir, $lantai, $labelLantai);
    }

    /**
     * Rentang pemilih tanggal form Keuangan yang selalu sah (min <=
     * max): Bulan Terbuka penuh, dinaikkan lantainya bila lantai di
     * dalam Bulan Terbuka. Lantai sesudah akhir Bulan Terbuka tidak
     * membuat rentang mustahil (min > max) — rentang tetap Bulan
     * Terbuka dan label asal tanggal bawaan menjelaskan keadaannya;
     * penjaga lantai server tetap menolak simpan yang melanggar.
     * Mengembalikan [min, max]. Fungsi murni.
     */
    protected function rentangTanggalKeuanganDari(?array $bt, ?string $lantai = null): array
    {
        if ($bt === null) {
            return ['', ''];
        }
        $min = (string) $bt['awal'];
        if ($lantai !== null && $lantai !== '' && $lantai > $min && $lantai <= (string) $bt['akhir']) {
            $min = $lantai;
        }
        return [$min, (string) $bt['akhir']];
    }

    /**
     * Pratinjau Tutup Buku (Paket 2, 13 Des 2026): saldo akhir SESUDAH
     * bunga/pajak bunga/biaya bank otomatis dicatat (yang sudah
     * tercatat bulan ini tidak dihitung dua kali — sama seperti
     * tutupBuku()) + selisih rekonsiliasi langsung terhadap saldo
     * koran/kas fisik yang dinyatakan. Murni tampilan/konfirmasi;
     * angka tutup buku server tidak berubah. Fungsi murni.
     */
    protected function pratinjauTutupBukuDari(array $dasar, array $isian, array $sudahAda): array
    {
        $tambahan = (! empty($sudahAda['bunga_bank']) ? 0.0 : (float) ($isian['bunga_bank'] ?? 0))
            + (! empty($sudahAda['pajak_bunga']) ? 0.0 : (float) ($isian['pajak_bunga'] ?? 0))
            - (! empty($sudahAda['biaya_bank']) ? 0.0 : (float) ($isian['biaya_bank'] ?? 0));
        $saldoBankSesudah = (float) ($dasar['saldo_bank'] ?? 0) + $tambahan;
        return [
            'tambahan_otomatis' => $tambahan,
            'saldo_akhir_sesudah' => (float) ($dasar['saldo_akhir'] ?? 0) + $tambahan,
            'saldo_bank_sesudah' => $saldoBankSesudah,
            'selisih_bank' => (float) ($isian['saldo_koran'] ?? 0) - $saldoBankSesudah,
            'selisih_tunai' => (float) ($isian['kas_fisik'] ?? 0) - (float) ($dasar['saldo_tunai'] ?? 0),
        ];
    }

    /** Tanggal pembayaran (jurnal) terakhir yang tercatat di sekolah aktif. */
    protected function tanggalPembayaranTerakhir(): ?string
    {
        $row = $this->db()->query(
            'SELECT MAX(p.tanggal) t FROM pembayaran p JOIN invoice i ON i.id = p.invoice_id AND i.is_deleted = 0
             JOIN spk s ON s.id = i.spk_id AND s.is_deleted = 0
             WHERE s.sekolah_id = ? AND p.is_deleted = 0 AND p.tanggal IS NOT NULL',
            [$this->sid()]
        )->getRow();
        return $row->t ?? null;
    }

    /**
     * Rekomendasi tanggal bayar jurnal berikutnya: MAX(tanggal pencatatan
     * terakhir di pembukuan, tanggal invoice yang dibayar), dijepit ke
     * Bulan Terbuka. Tanpa pencatatan sama sekali -> tanggalBulanBekerja().
     */
    protected function tanggalBayarRekomendasi(?string $tglInvoice = null): string
    {
        $terakhir = $this->tanggalPencatatanTerakhir();
        $calon = max((string) ($terakhir ?? ''), (string) ($tglInvoice ?? ''));
        if ($calon === '') {
            return $this->tanggalBulanBekerja();
        }
        $bt = $this->bulanTerbuka();
        if ($bt !== null) {
            if ($calon < $bt['awal']) {
                return $bt['awal'];
            }
            if ($calon > $bt['akhir']) {
                return $bt['akhir'];
            }
        }
        return $calon;
    }

    /**
     * Daftar (tabel, id, tanggal) seluruh transaksi uang sekolah aktif
     * yang masuk pembukuan — sumber yang sama dengan gabungBukuKas():
     * pembayaran invoice (tanggal bayar, atau tanggal invoice bila
     * kosong), pembayaran upah, transaksi kas manual (termasuk
     * penerimaan dana), dan bukti setor. Dipakai lantai tanggal
     * pembayaran (keputusan Wilda 30 Nov 2026).
     */
    protected function daftarTanggalPencatatan(): array
    {
        $db = $this->db();
        $sid = $this->sid();
        $daftar = [];
        foreach ($db->query(
            'SELECT p.id, COALESCE(p.tanggal, i.tanggal) AS tanggal FROM pembayaran p
             JOIN invoice i ON i.id = p.invoice_id AND i.is_deleted = 0
             JOIN spk s ON s.id = i.spk_id AND s.is_deleted = 0
             WHERE s.sekolah_id = ? AND p.is_deleted = 0',
            [$sid]
        )->getResultArray() as $r) {
            $daftar[] = ['tabel' => 'pembayaran', 'id' => (int) $r['id'], 'tanggal' => (string) ($r['tanggal'] ?? '')];
        }
        foreach ($db->table('upah_bayar')->select('id, tanggal')->where(['sekolah_id' => $sid, 'is_deleted' => 0])->get()->getResultArray() as $r) {
            $daftar[] = ['tabel' => 'upah_bayar', 'id' => (int) $r['id'], 'tanggal' => (string) ($r['tanggal'] ?? '')];
        }
        foreach ($db->table('kas_transaksi')->select('id, tanggal')->where(['sekolah_id' => $sid, 'is_deleted' => 0])->get()->getResultArray() as $r) {
            $daftar[] = ['tabel' => 'kas_transaksi', 'id' => (int) $r['id'], 'tanggal' => (string) ($r['tanggal'] ?? '')];
        }
        foreach ($db->table('bukti_setor')->select('id, tanggal_setor')->where(['sekolah_id' => $sid, 'is_deleted' => 0])->get()->getResultArray() as $r) {
            $daftar[] = ['tabel' => 'bukti_setor', 'id' => (int) $r['id'], 'tanggal' => (string) ($r['tanggal_setor'] ?? '')];
        }
        return $daftar;
    }

    /**
     * Lantai tanggal dari daftar pencatatan: tanggal transaksi uang
     * terakhir (semua kanal digabung — kronologi BKU bersifat gabungan,
     * bukan per kanal), dijepit dari bawah oleh awal Bulan Terbuka.
     * Satu baris dapat dikecualikan (baris yang sedang diubah) agar
     * lantai edit dihitung terhadap pencatatan lain. Fungsi murni agar
     * dapat diuji tanpa database; '' bila tidak ada dasar sama sekali.
     */
    protected function lantaiDariDaftarTanggal(array $daftar, ?string $awalBulanTerbuka, ?string $kecualiTabel = null, ?int $kecualiId = null, array $kecualiIds = []): string
    {
        $lantai = (string) ($awalBulanTerbuka ?? '');
        foreach ($daftar as $d) {
            if ($kecualiTabel !== null
                && (string) ($d['tabel'] ?? '') === $kecualiTabel
                && (($kecualiId !== null && (int) ($d['id'] ?? 0) === $kecualiId) || in_array((int) ($d['id'] ?? 0), $kecualiIds, true))) {
                continue;
            }
            $tgl = (string) ($d['tanggal'] ?? '');
            if ($tgl !== '' && $tgl > $lantai) {
                $lantai = $tgl;
            }
        }
        return $lantai;
    }

    /** Tanggal transaksi uang terakhir yang tercatat di pembukuan sekolah aktif (semua kanal). */
    protected function tanggalPencatatanTerakhir(?string $kecualiTabel = null, ?int $kecualiId = null): ?string
    {
        $terakhir = $this->lantaiDariDaftarTanggal($this->daftarTanggalPencatatan(), null, $kecualiTabel, $kecualiId);
        return $terakhir !== '' ? $terakhir : null;
    }

    /**
     * Lantai tanggal pembayaran yang berlaku: MAX(pencatatan terakhir,
     * awal Bulan Terbuka). Bila pencatatan terakhir berada di bulan
     * yang sudah ditutup, lantainya awal Bulan Terbuka. Satu baris
     * dapat dikecualikan untuk form edit baris itu sendiri.
     */
    protected function lantaiTanggalBayar(?string $kecualiTabel = null, ?int $kecualiId = null, array $kecualiIds = []): string
    {
        $bt = $this->bulanTerbuka();
        return $this->lantaiDariDaftarTanggal($this->daftarTanggalPencatatan(), $bt['awal'] ?? null, $kecualiTabel, $kecualiId, $kecualiIds);
    }

    /**
     * Penjaga lantai tanggal pembayaran (keputusan Wilda 30 Nov 2026):
     * tanggal pembayaran tidak boleh sebelum pencatatan terakhir agar
     * pembukuan tetap kronologis. Untuk form edit, tanggal yang tidak
     * diubah ($tglLama) selalu lolos — koreksi kanal/keterangan pada
     * baris lama tidak boleh terhalang lantai; tanggal yang DIUBAH
     * harus >= lantai terhadap pencatatan lain. Fungsi murni atas
     * lantai yang sudah dihitung; null = lolos.
     */
    protected function galatLantaiTanggal(string $tanggal, string $lantai, ?string $tglLama = null): ?string
    {
        if ($lantai === '' || $tanggal === '') {
            return null;
        }
        if ($tglLama !== null && $tglLama !== '' && $tanggal === $tglLama) {
            return null;
        }
        if ($tanggal < $lantai) {
            return 'Tanggal pembayaran (' . tgl($tanggal) . ') tidak boleh sebelum pencatatan terakhir (' . tgl($lantai) . ')'
                . ' — pencatatan uang harus kronologis; tanggal yang boleh dipilih mulai ' . tgl($lantai) . '.';
        }
        return null;
    }

    /**
     * Penjaga lantai tanggal pembayaran dari data hidup: hitung lantai
     * (dengan pengecualian baris yang sedang diubah bila ada) lalu
     * nilai dengan galatLantaiTanggal(). Dipanggil sesudah
     * galatBulanTertutup() pada semua pintu pencatatan pembayaran.
     */
    protected function galatTanggalSebelumPencatatanTerakhir(string $tanggal, ?string $kecualiTabel = null, ?int $kecualiId = null, ?string $tglLama = null, array $kecualiIds = []): ?string
    {
        return $this->galatLantaiTanggal($tanggal, $this->lantaiTanggalBayar($kecualiTabel, $kecualiId, $kecualiIds), $tglLama);
    }

    /** Batas pemilih tanggal + label Bulan Terbuka untuk formulir pencatatan uang. */
    protected function batasBuku(): array
    {
        $bt = $this->bulanTerbuka();
        return [
            'buku_min'   => $bt['awal'] ?? '',
            'buku_max'   => $bt['akhir'] ?? '',
            'buku_ym'    => $bt['ym'] ?? '',
            'buku_label' => $bt['label'] ?? '— semua bulan sudah ditutup —',
        ];
    }

    /** Samakan kolom cache sekolah.bulan_bekerja dengan Bulan Terbuka (dipakai tampilan lama). */
    protected function selaraskanBulanBekerja(): void
    {
        $bt = $this->bulanTerbuka();
        $this->db()->table('sekolah')->where('id', $this->sid())
            ->update(['bulan_bekerja' => $bt['bulan'] ?? null, 'updated_at' => waktuDb()]);
    }

    protected function cekPagu(float $tambahan): array
    {
        $anggaran = (float) ($this->sekolahAktif()['total_anggaran'] ?? 0);
        $terpakai = $this->totalBelanja();
        if ($anggaran <= 0) {
            return [true, PHP_FLOAT_MAX, 0.0]; // pagu belum diatur -> tidak memblokir
        }
        return [$terpakai + $tambahan <= $anggaran + 0.5, $anggaran - $terpakai, $anggaran];
    }

    /**
     * Peta PPN per SPK sekolah aktif: total nilai SPK dan PPN yang terkandung
     * di dalamnya (baris bertanda kena PPN; PPN = 11/111 dari harga, karena
     * harga toko dianggap sudah termasuk PPN).
     */
    protected function ppnSpkMap(): array
    {
        $map = [];
        foreach ($this->db()->query(
            'SELECT d.spk_id, COALESCE(SUM(d.qty*d.harga),0) AS total,
                    COALESCE(SUM(CASE WHEN d.pajak = 1 THEN ROUND(0.11 * d.qty * d.harga / 1.11) ELSE 0 END),0) AS ppn
             FROM spk_detail d JOIN spk s ON s.id = d.spk_id AND s.is_deleted = 0
             WHERE s.sekolah_id = ? AND d.spk_id IS NOT NULL AND d.is_deleted = 0 GROUP BY d.spk_id',
            [$this->sid()]
        )->getResultArray() as $r) {
            $map[(int) $r['spk_id']] = ['total' => (float) $r['total'], 'ppn' => (float) $r['ppn']];
        }
        return $map;
    }

    /** PPN terkandung pada satu invoice: proporsional terhadap total SPK-nya. */
    protected function ppnInvoice(array $peta, int $spkId, float $nilai): float
    {
        $info = $peta[$spkId] ?? null;
        if ($info === null || $info['total'] <= 0 || $info['ppn'] <= 0) {
            return 0.0;
        }
        return round($info['ppn'] * $nilai / $info['total']);
    }

    /**
     * Pajak pembelian menurut Juknis Revitalisasi SMP 2026:
     * - DPP (dasar pengenaan pajak) = nilai tagihan di luar PPN.
     * - PPN 11% dipungut bendahara dari bagian harga yang kena PPN.
     * - PPh 22 = 1,5% dari DPP; pembelian dengan DPP sampai dengan
     *   Rp2.000.000 TIDAK dipungut PPh 22.
     * Mengembalikan [dpp, ppn, pph22, dibayar] dengan dibayar = nilai bersih
     * yang diterima penyedia (nilai - PPN dipungut - PPh 22).
     */
    protected function pajakPembelian(float $nilai, float $ppnTermasuk): array
    {
        $dpp = max(0.0, $nilai - $ppnTermasuk);
        $pph22 = $dpp > 2000000 ? round($dpp * 0.015) : 0.0;
        return [
            'dpp' => $dpp,
            'ppn' => $ppnTermasuk,
            'pph22' => $pph22,
            'dibayar' => $nilai - $ppnTermasuk - $pph22,
        ];
    }

    /**
     * Ketentuan PBJ menurut nilai paket (Juknis Revitalisasi SMP 2026,
     * mengacu Permendikbudristek 18/2022): bentuk surat pemesanan, metode
     * penetapan penyedia + jumlah minimum calon penyedia, dan kewajiban
     * materai pada kuitansi.
     */
    protected function ketentuanPbj(float $nilai): array
    {
        if ($nilai <= 10000000) {
            $dokumen = 'Nota pembelian/pembayaran';
        } elseif ($nilai <= 50000000) {
            $dokumen = 'Kuitansi';
        } else {
            $dokumen = 'Surat Perintah Kerja (SPK)';
        }
        if ($nilai <= 50000000) {
            $metode = 'Pemilihan langsung atau negosiasi harga';
            $min = 1;
        } elseif ($nilai <= 200000000) {
            $metode = 'Perbandingan harga, kualitas, ketersediaan, dan kemudahan';
            $min = 2;
        } else {
            $metode = 'Perbandingan harga, kualitas, ketersediaan, dan kemudahan';
            $min = 3;
        }
        return [
            'dokumen' => $dokumen,
            'metode' => $metode,
            'min_penyedia' => $min,
            'materai' => $nilai >= 5000000,
        ];
    }

    /** Pilihan pajak yang dipotong saat membayar baris Biaya Non-Gedung. */
    protected function opsiPajakBiayaLain(): array
    {
        return [
            '' => 'Tanpa potongan pajak',
            'pph23' => 'PPh 23 — jasa/sewa (2%)',
            'pph42-ska' => 'PPh 4 ayat 2 — perencana/pengawas ber-SKA (3,5%)',
            'pph42' => 'PPh 4 ayat 2 — perencana/pengawas tanpa SKA (6%)',
            'pph21-gol4' => 'PPh 21 — honor PNS Gol. IV (15%)',
            'pph21-gol3' => 'PPh 21 — honor PNS Gol. III (5%)',
            'pph21-gol2' => 'PPh 21 — honor PNS Gol. II (0%)',
            'pph21-nonpns' => 'PPh 21 — honor non-PNS (5% dari 50%)',
        ];
    }

    /** Nominal potongan pajak satu baris Biaya Non-Gedung menurut jenisnya. */
    protected function potonganPajak(?string $jenis, float $jumlah): float
    {
        $tarif = [
            'pph23' => 0.02,
            'pph42-ska' => 0.035,
            'pph42' => 0.06,
            'pph21-gol4' => 0.15,
            'pph21-gol3' => 0.05,
            'pph21-gol2' => 0.0,
            'pph21-nonpns' => 0.5 * 0.05,
        ];
        $kunci = $jenis ?? '';
        return isset($tarif[$kunci]) ? round($jumlah * $tarif[$kunci]) : 0.0;
    }

    /**
     * PPh 21 upah harian menurut Juknis: upah sampai dengan Rp450.000 per
     * hari tidak dipotong; di atasnya dipotong 5% dari kelebihan per hari.
     * Catatan: batas kumulatif Rp4.500.000 dalam 22 hari kerja per bulan
     * untuk penerima yang sama perlu dicek manual dari riwayat pembayaran.
     */
    protected function pph21UpahHarian(float $tarifPerHari, float $orangHari): float
    {
        if ($tarifPerHari <= 450000) {
            return 0.0;
        }
        return round(($tarifPerHari - 450000) * 0.05 * $orangHari);
    }

    /** Label jenis bukti setor ke kas negara. */
    protected function labelSetor(string $jenis): string
    {
        return [
            'pph22' => 'PPh Pasal 22',
            'ppn' => 'PPN dipungut',
            'pph21' => 'PPh Pasal 21',
            'pph23' => 'PPh Pasal 23',
            'pph42' => 'PPh Pasal 4 ayat 2',
            'sisa_dana' => 'Pengembalian sisa dana bantuan (SIMPONI)',
        ][$jenis] ?? $jenis;
    }

    /**
     * Kelompokkan baris upah_bayar menjadi transaksi pembayaran upah
     * (keputusan Wilda 30 Nov 2026: satu transaksi = satu baris di
     * Buku Kas dan tabel Pembayaran Upah). Baris ber-grup_id sama
     * adalah satu transaksi; baris tanpa grup_id (data lama) adalah
     * transaksi tunggal. Setiap transaksi: 'kunci' (grup_id ?? id),
     * 'tanggal', 'keterangan' (isian pertama yang tidak kosong),
     * 'pekerja'/'tukang' (baris jenis kanonik itu, atau null), 'lain'
     * (baris jenis non-kanonik / ganda — data lama, tetap ditampilkan),
     * 'baris' (semua baris anggota), 'jumlah' (total), 'dibuat'
     * (created_at terawal). Urutan transaksi mengikuti kemunculan
     * pertama pada masukan. Fungsi murni agar dapat diuji tanpa DB.
     */
    protected function kelompokUpah(array $rows): array
    {
        $grup = [];
        $urutan = [];
        foreach ($rows as $r) {
            $kunci = ! empty($r['grup_id']) ? (int) $r['grup_id'] : (int) $r['id'];
            if (! isset($grup[$kunci])) {
                $grup[$kunci] = [
                    'kunci' => $kunci, 'tanggal' => (string) ($r['tanggal'] ?? ''),
                    'keterangan' => null, 'pekerja' => null, 'tukang' => null,
                    'lain' => [], 'baris' => [], 'jumlah' => 0.0, 'dibuat' => null,
                ];
                $urutan[] = $kunci;
            }
            $g = &$grup[$kunci];
            $g['baris'][] = $r;
            $g['jumlah'] += (float) ($r['jumlah'] ?? 0);
            if ($g['keterangan'] === null && trim((string) ($r['keterangan'] ?? '')) !== '') {
                $g['keterangan'] = trim((string) $r['keterangan']);
            }
            $dibuat = (string) ($r['created_at'] ?? '');
            if ($dibuat !== '' && ($g['dibuat'] === null || $dibuat < $g['dibuat'])) {
                $g['dibuat'] = $dibuat;
            }
            $kanon = $this->upahKanon((string) ($r['jenis_tenaga'] ?? ''));
            if ($kanon === 'Pekerja' && $g['pekerja'] === null) {
                $g['pekerja'] = $r;
            } elseif ($kanon === 'Tukang' && $g['tukang'] === null) {
                $g['tukang'] = $r;
            } else {
                $g['lain'][] = $r;
            }
            unset($g);
        }
        return array_map(static fn ($k) => $grup[$k], $urutan);
    }

    /**
     * Uraian satu baris Buku Kas untuk satu transaksi pembayaran upah:
     * keterangan pembayaran ditampilkan apa adanya bila diisi (mis.
     * "Pembayaran Upah dan Pekerja minggu ke-3"); tanpa keterangan,
     * uraian disusun dari jenis + orang-harinya. Baris tunggal lama
     * berpenerima mempertahankan format lamanya agar data lama tetap
     * terbaca sama. Fungsi murni agar dapat diuji tanpa database.
     */
    protected function uraianUpahGrup(array $grup): string
    {
        $ket = trim((string) ($grup['keterangan'] ?? ''));
        if ($ket !== '') {
            return $ket;
        }
        $oh = static fn ($r) => vol((float) ($r['orang_hari'] ?? 0), 2);
        $baris = $grup['baris'] ?? [];
        if (count($baris) === 1 && trim((string) ($baris[0]['penerima'] ?? '')) !== '') {
            $u = $baris[0];
            return 'Upah ' . $u['jenis_tenaga'] . ' — ' . $u['penerima']
                . ' (' . $oh($u) . ' OH × ' . $this->rp($u['tarif'] ?? 0) . ')';
        }
        $bagian = [];
        foreach (['pekerja' => 'Pekerja', 'tukang' => 'Tukang'] as $kunci => $label) {
            if (! empty($grup[$kunci])) {
                $bagian[] = $label . ' ' . $oh($grup[$kunci]) . ' OH';
            }
        }
        foreach ($grup['lain'] ?? [] as $r) {
            $bagian[] = (string) ($r['jenis_tenaga'] ?? '') . ' ' . $oh($r) . ' OH';
        }
        return 'Pembayaran Upah ' . implode(' & ', $bagian);
    }

    /**
     * Rincian barang per invoice: baris spk_detail dari SPK milik
     * invoice, dipetakan per nomor urut invoice. Satu sumber hitungan
     * untuk cetakan buku kas (BukuKas::rincianBelanjaInvoice), tooltip
     * isi invoice pada Jurnal Pembayaran, dan ringkasan keterangan
     * bawaan saat Catat Bayar (keputusan Wilda 1 Des 2026) — jangan
     * duplikasi query ini di tempat lain. Sekolah diisolasi lewat
     * spk.sekolah_id. Kunci hasil: nomor_urut => daftar
     * ['nama', 'satuan', 'qty', 'harga', 'total'].
     */
    protected function rincianBelanjaPerInvoice(array $nomorUrut): array
    {
        $urut = array_values(array_unique(array_filter(
            array_map('intval', $nomorUrut),
            static fn ($u) => $u > 0
        )));
        if ($urut === []) {
            return [];
        }
        $peta = [];
        foreach ($this->db()->query(
            'SELECT i.nomor_urut, d.qty, d.harga, d.qty * d.harga AS total,
                    COALESCE(b.nama, d.nama_manual) AS nama, COALESCE(b.satuan, d.satuan_manual) AS satuan
             FROM invoice i JOIN spk s ON s.id = i.spk_id AND s.is_deleted = 0
             JOIN spk_detail d ON d.spk_id = s.id AND d.is_deleted = 0
             LEFT JOIN bahan b ON b.id = d.bahan_id
             WHERE s.sekolah_id = ? AND i.is_deleted = 0 AND i.nomor_urut IN (' . implode(',', $urut) . ')
             ORDER BY i.nomor_urut, d.id',
            [$this->sid()]
        )->getResultArray() as $r) {
            $peta[(int) $r['nomor_urut']][] = [
                'nama' => (string) ($r['nama'] ?? ''), 'satuan' => (string) ($r['satuan'] ?? ''),
                'qty' => (float) $r['qty'], 'harga' => (float) $r['harga'], 'total' => (float) $r['total'],
            ];
        }
        return $peta;
    }

    /**
     * Baris teks isi invoice dari rincianBelanjaPerInvoice():
     * "Membeli {qty} {satuan} {nama} @{harga} = {total}" per rincian
     * (frasa yang sama dengan sub-baris rincian pada cetakan buku
     * kas, ditambah jumlahnya). Fungsi murni agar dapat diuji tanpa
     * database. Qty memakai desimal Indonesia tanpa nol ekor.
     */
    protected function barisIsiInvoice(array $rincian): array
    {
        $fmtQty = static fn ($n) => vol((float) $n);
        $baris = [];
        foreach ($rincian as $r) {
            $baris[] = 'Membeli ' . $fmtQty($r['qty'] ?? 0) . ' ' . trim((string) ($r['satuan'] ?? ''))
                . ' ' . trim((string) ($r['nama'] ?? '')) . ' @' . $this->rp($r['harga'] ?? 0)
                . ' = ' . $this->rp($r['total'] ?? 0);
        }
        return $baris;
    }

    /**
     * Ringkasan isi invoice satu baris (barisIsiInvoice digabung
     * "; ") — keterangan bawaan pembayaran saat Catat Bayar bila
     * isian keterangan dikosongkan (keputusan Wilda 1 Des 2026).
     * Kosong bila invoice tidak punya rincian.
     */
    protected function ringkasanIsiInvoice(array $rincian): string
    {
        return implode('; ', $this->barisIsiInvoice($rincian));
    }

    /**
     * Apakah keterangan pembayaran ditulis sendiri oleh pengguna
     * (uraian belanja manual), bukan isian otomatis ringkasan isi
     * invoice? Manual = keterangan tidak kosong dan berbeda dari
     * ringkasan isi invoice yang dihasilkan helper yang sama dengan
     * isian otomatis Catat Bayar. Keterangan kosong atau persis
     * ringkasan otomatis berarti pengguna tidak mengubahnya.
     * Dipakai uraianBayarInvoice(): keterangan manual menjadi
     * uraian baris pembayaran apa adanya, tanpa awalan otomatis
     * "Pembayaran Invoice … (SPK …)" (koreksi keputusan Wilda
     * 1 Des 2026). Fungsi murni agar dapat diuji tanpa database.
     */
    protected function keteranganBayarManual(string $keterangan, array $rincian): bool
    {
        $ket = trim($keterangan);
        return $ket !== '' && $ket !== $this->ringkasanIsiInvoice($rincian);
    }

    /**
     * Uraian baris pembayaran invoice pada Buku Kas (layar &
     * cetakan, dibangun gabungBukuKas()): bila pengguna menulis
     * keterangan sendiri (uraian belanja manual), uraian adalah
     * teks manual itu saja — tanpa awalan otomatis "Pembayaran
     * Invoice 0001 (tgl) (SPK 010) ·" (koreksi keputusan Wilda
     * 1 Des 2026: rincian barang yang dibeli pada cetakan TIDAK
     * dihilangkan, yang diganti hanya uraiannya). Keterangan
     * kosong/persis isian otomatis memakai uraian berawalan
     * seperti sebelumnya, dengan keterangan (bila ada) di belakang
     * pemisah " · ". Fungsi murni agar dapat diuji tanpa database.
     */
    protected function uraianBayarInvoice(string $keterangan, array $rincian, int $nomorUrut, ?string $tglInv, int $spkNomor, ?string $penyedia): string
    {
        $ket = trim($keterangan);
        if ($this->keteranganBayarManual($ket, $rincian)) {
            return $ket;
        }
        return 'Pembayaran Invoice ' . fmtInvoice($nomorUrut, $tglInv) . ' (SPK ' . fmtSpk($spkNomor) . ')'
            . ($penyedia ? ' — ' . $penyedia : '')
            . ($ket !== '' ? ' · ' . $ket : '');
    }

    /**
     * Gabungan seluruh transaksi kas sekolah aktif untuk pembukuan
     * (BKU / Buku Bank / Buku Pembantu Kas Tunai menurut Juknis):
     * transaksi manual (kas_transaksi) + pembayaran invoice (keluar via
     * bank, sebesar nilai bersih yang diterima penyedia) + pembayaran
     * upah (keluar tunai, sebesar nilai bersih diterima pekerja) +
     * penyetoran ke kas negara (bukti_setor). Diurutkan tanggal menaik.
     * $kanal: null = semua (BKU), 'bank' = Buku Bank, 'tunai' = BPKT.
     * Setiap entri membawa 'dibuat' (created_at baris sumber) +
     * 'urut_id'/'urut_sub' agar tampilan Buku Kas dapat mengurutkan
     * baris menurut tanggal lalu urutan pencatatan (Paket 3
     * Keuangan) tanpa mengubah urutan tanggal penjaga saldo.
     */
    protected function gabungBukuKas(?string $kanal = null): array
    {
        $db = $this->db();
        $sid = $this->sid();
        $entri = [];

        foreach ($db->table('kas_transaksi')->where(['sekolah_id' => $sid, 'is_deleted' => 0])->get()->getResultArray() as $k) {
            $entri[] = [
                'tanggal' => $k['tanggal'], 'uraian' => $k['uraian'],
                'masuk' => $k['jenis'] === 'masuk' ? (float) $k['jumlah'] : 0.0,
                'keluar' => $k['jenis'] === 'keluar' ? (float) $k['jumlah'] : 0.0,
                'kanal' => $k['kanal'], 'sumber' => 'manual', 'ref_id' => (int) $k['id'],
                'kategori' => $k['kategori'],
                'dibuat' => $k['created_at'] ?? null, 'urut_id' => (int) $k['id'], 'urut_sub' => 0,
            ];
        }

        $peta = $this->ppnSpkMap();
        $barisBayar = $db->query(
            'SELECT p.id AS bayar_id, p.created_at AS bayar_dibuat, p.tanggal AS tgl_bayar, p.kanal AS kanal_bayar, p.keterangan AS ket_bayar, i.tanggal AS tgl_inv, i.nomor_urut, i.nilai, i.spk_id,
                    s.nomor AS spk_nomor, py.nama AS penyedia
             FROM pembayaran p JOIN invoice i ON i.id = p.invoice_id AND i.is_deleted = 0
             JOIN spk s ON s.id = i.spk_id AND s.is_deleted = 0
             LEFT JOIN penyedia py ON py.id = s.penyedia_id
             WHERE s.sekolah_id = ? AND p.is_deleted = 0',
            [$sid]
        )->getResultArray();
        // Rincian per invoice untuk membedakan keterangan manual dari
        // isian otomatis saat membangun uraian (uraianBayarInvoice);
        // hanya untuk baris berketerangan agar tanpa query sia-sia.
        $rincianBayar = $this->rincianBelanjaPerInvoice(array_map(
            static fn ($r) => (int) $r['nomor_urut'],
            array_filter($barisBayar, static fn ($r) => trim((string) ($r['ket_bayar'] ?? '')) !== '')
        ));
        foreach ($barisBayar as $r) {
            $pjk = $this->pajakPembelian((float) $r['nilai'], $this->ppnInvoice($peta, (int) $r['spk_id'], (float) $r['nilai']));
            // Baris pembayaran (bruto) dan baris pungut pajak DIPISAH
            // (instruksi Wilda 26 Nov 2026): pembayaran keluar sebesar
            // nilai invoice, pajak yang dipungut masuk sebagai baris
            // pungut tersendiri per jenis — saldo akhir sama, tetapi
            // pungutan terlihat dan bisa dibaca di Buku Pajak.
            $tglBayar = $r['tgl_bayar'] ?: $r['tgl_inv'];
            // Kanal pembayaran: bawaan tunai; hanya pembayaran non-tunai
            // (bank) yang masuk Buku Bank (instruksi Wilda 26 Nov 2026).
            $kanalBayar = ($r['kanal_bayar'] ?? 'tunai') === 'bank' ? 'bank' : 'tunai';
            // Uraian pembayaran memuat keterangan pembayaran bila ada
            // (keputusan Wilda 1 Des 2026): keterangan bawaan saat Catat
            // Bayar adalah ringkasan isi invoice, sehingga isi invoice
            // ikut tercatat pada uraian Buku Kas. Bila keterangan
            // ditulis sendiri oleh pengguna (uraian belanja manual),
            // uraian adalah teks manual itu saja tanpa awalan otomatis
            // "Pembayaran Invoice … (SPK …) ·" (koreksi Wilda
            // 1 Des 2026 — lihat uraianBayarInvoice()). Hanya teks
            // uraian — jumlah terhitung/saldo tidak berubah, dan
            // uraian snapshot bulan tertutup yang sudah tersimpan
            // tidak ditulis ulang.
            $ketBayar = trim((string) ($r['ket_bayar'] ?? ''));
            $entri[] = [
                'tanggal' => $tglBayar,
                'uraian' => $this->uraianBayarInvoice($ketBayar, $rincianBayar[(int) $r['nomor_urut']] ?? [], (int) $r['nomor_urut'], $r['tgl_inv'] ?? null, (int) $r['spk_nomor'], $r['penyedia'] ?? null),
                'masuk' => 0.0, 'keluar' => (float) $r['nilai'],
                'kanal' => $kanalBayar, 'sumber' => 'invoice', 'ref_id' => (int) $r['nomor_urut'],
                'kategori' => 'belanja',
                'dibuat' => $r['bayar_dibuat'] ?? null, 'urut_id' => (int) ($r['bayar_id'] ?? 0), 'urut_sub' => 0,
            ];
            $subPjk = 0;
            foreach (['ppn' => 'PPN', 'pph22' => 'PPh 22'] as $kunciPjk => $labelPjk) {
                if ($pjk[$kunciPjk] > 0) {
                    $subPjk++;
                    $entri[] = [
                        'tanggal' => $tglBayar,
                        'uraian' => 'Pungut ' . $labelPjk . ' atas Invoice ' . fmtInvoice($r['nomor_urut'], $r['tgl_inv'] ?? null) . ' (SPK ' . fmtSpk($r['spk_nomor']) . ')'
                            . ($r['penyedia'] ? ' — ' . $r['penyedia'] : ''),
                        'masuk' => (float) $pjk[$kunciPjk], 'keluar' => 0.0,
                        'kanal' => $kanalBayar, 'sumber' => 'pungut', 'ref_id' => (int) $r['nomor_urut'],
                        'kategori' => 'pajak',
                        'dibuat' => $r['bayar_dibuat'] ?? null, 'urut_id' => (int) ($r['bayar_id'] ?? 0), 'urut_sub' => $subPjk,
                    ];
                }
            }
        }

        // Satu transaksi pembayaran upah = SATU baris buku (keputusan
        // Wilda 30 Nov 2026): baris Pekerja + Tukang satu formulir
        // digabung menurut grup_id (baris lama tanpa grup = tunggal),
        // uraian menampilkan keterangan pembayaran, jumlah = total
        // keseluruhan; pungut PPh 21 juga satu baris sebesar jumlah
        // pungutan anggota grupnya.
        $barisUpah = $db->table('upah_bayar')->where(['sekolah_id' => $sid, 'is_deleted' => 0])->orderBy('id')->get()->getResultArray();
        foreach ($this->kelompokUpah($barisUpah) as $g) {
            $pph21 = 0.0;
            foreach ($g['baris'] as $u) {
                $pph21 += $this->pph21UpahHarian((float) $u['tarif'], (float) $u['orang_hari']);
            }
            $uraian = $this->uraianUpahGrup($g);
            $entri[] = [
                'tanggal' => $g['tanggal'],
                'uraian' => $uraian,
                'masuk' => 0.0, 'keluar' => $g['jumlah'],
                'kanal' => 'tunai', 'sumber' => 'upah', 'ref_id' => $g['kunci'],
                'kategori' => 'belanja',
                'dibuat' => $g['dibuat'], 'urut_id' => $g['kunci'], 'urut_sub' => 0,
            ];
            if ($pph21 > 0) {
                $entri[] = [
                    'tanggal' => $g['tanggal'],
                    'uraian' => 'Pungut PPh 21 atas ' . $uraian,
                    'masuk' => $pph21, 'keluar' => 0.0,
                    'kanal' => 'tunai', 'sumber' => 'pungut', 'ref_id' => $g['kunci'],
                    'kategori' => 'pajak',
                    'dibuat' => $g['dibuat'], 'urut_id' => $g['kunci'], 'urut_sub' => 1,
                ];
            }
        }

        foreach ($db->table('bukti_setor')->where(['sekolah_id' => $sid, 'is_deleted' => 0])->get()->getResultArray() as $b) {
            $entri[] = [
                'tanggal' => $b['tanggal_setor'],
                'uraian' => 'Setor ' . $this->labelSetor($b['jenis']) . ($b['masa'] ? ' masa ' . $b['masa'] : '')
                    . ($b['ntpn'] ? ' — NTPN ' . $b['ntpn'] : ''),
                'masuk' => 0.0, 'keluar' => (float) $b['jumlah'],
                'kanal' => 'bank', 'sumber' => 'setor', 'ref_id' => (int) $b['id'],
                'kategori' => $b['jenis'] === 'sisa_dana' ? 'sisa_dana' : 'pajak',
                'dibuat' => $b['created_at'] ?? null, 'urut_id' => (int) $b['id'], 'urut_sub' => 0,
            ];
        }

        if ($kanal !== null) {
            $entri = array_values(array_filter($entri, static fn ($e) => $e['kanal'] === $kanal));
        }
        usort($entri, static fn ($a, $b) => [$a['tanggal'] ?? '9999', $a['sumber'], $a['ref_id']] <=> [$b['tanggal'] ?? '9999', $b['sumber'], $b['ref_id']]);
        return $entri;
    }

    /**
     * Urutkan entri buku menurut waktu pencatatan (created_at baris
     * sumber, kunci 'dibuat'; seri diputus id sumber menaik lalu
     * 'urut_sub' agar baris pungut mengikuti baris pembayarannya).
     * Dipakai tampilan & cetakan Buku Kas (keputusan Wilda 30 Nov
     * 2026); penjaga saldo tetap memakai urutan tanggal gabungBukuKas.
     * Entri tanpa 'dibuat' (data lama) memakai tanggal transaksinya
     * pukul 00:00:00. Fungsi murni agar dapat diuji tanpa database.
     */
    protected function urutkanEntriDibuat(array $entri): array
    {
        $kunci = static function ($e): array {
            $dibuat = (string) ($e['dibuat'] ?? '');
            if ($dibuat === '') {
                $dibuat = ((string) ($e['tanggal'] ?? '9999-12-31')) . ' 00:00:00';
            }
            return [$dibuat, (int) ($e['urut_id'] ?? 0), (int) ($e['urut_sub'] ?? 0)];
        };
        usort($entri, static fn ($a, $b) => $kunci($a) <=> $kunci($b));
        return $entri;
    }

    /**
     * Urutkan entri buku menurut KRONOLOGI TANGGAL transaksi, seri
     * pada tanggal yang sama diputus urutan pencatatan (created_at
     * baris sumber 'dibuat', lalu id sumber 'urut_id', lalu
     * 'urut_sub' agar baris pungut mengikuti baris pembayarannya).
     * Paket 3 Keuangan (13 Des 2026): menggantikan urutan waktu-catat
     * murni di tampilan/cetakan Buku Kas bulan terbuka — tanggal
     * tampil tidak lagi naik-turun dan saldo berjalan mengikuti
     * urutan tampil ini. Snapshot bulan tertutup TIDAK diurut ulang
     * (beku apa adanya). Entri tanpa 'dibuat' memakai tanggalnya
     * pukul 00:00:00. Fungsi murni agar dapat diuji tanpa database.
     */
    protected function urutkanEntriBuku(array $entri): array
    {
        $kunci = static function ($e): array {
            $dibuat = (string) ($e['dibuat'] ?? '');
            if ($dibuat === '') {
                $dibuat = ((string) ($e['tanggal'] ?? '9999-12-31')) . ' 00:00:00';
            }
            return [
                (string) ($e['tanggal'] ?? '9999-12-31'),
                $dibuat,
                (int) ($e['urut_id'] ?? 0),
                (int) ($e['urut_sub'] ?? 0),
            ];
        };
        usort($entri, static fn ($a, $b) => $kunci($a) <=> $kunci($b));
        return $entri;
    }

    /**
     * Validasi baris setor pajak multi-jenis (Paket 3 Keuangan):
     * satu form beberapa baris jenis/masa/jumlah (+ Kode Billing &
     * NTPN per baris — NTPN yang sama antarbaris BOLEH, e-billing
     * gabungan memang satu NTPN). Mengembalikan [galat, barisBersih];
     * galat menyebut nomor barisnya dan pemanggil wajib membatalkan
     * SELURUH simpan (transaksional semua/batal). Jenis+masa yang
     * sama dua kali dalam satu form ditolak agar digabung jadi satu
     * baris (tidak dobel mengurangi kewajiban yang sama). Masa wajib
     * berformat YYYY-MM untuk jenis pajak; sisa dana tanpa masa.
     * Fungsi murni agar dapat diuji tanpa database.
     */
    protected function galatBarisSetorMultiDari(array $baris): array
    {
        $jenisSah = ['pph22', 'ppn', 'pph21', 'pph23', 'pph42', 'sisa_dana'];
        $bersih = [];
        $terlihat = [];
        foreach (array_values($baris) as $i => $b) {
            $no = $i + 1;
            $jenis = (string) ($b['jenis'] ?? '');
            $masa = trim((string) ($b['masa'] ?? ''));
            $jumlah = (float) ($b['jumlah'] ?? 0);
            if (! in_array($jenis, $jenisSah, true)) {
                return ['Baris ' . $no . ': jenis setoran tidak dikenal — pilih kewajiban pada baris itu atau hapus barisnya.', []];
            }
            if ($jumlah <= 0) {
                return ['Baris ' . $no . ' (' . $this->labelSetor($jenis) . '): jumlah wajib lebih dari 0 — isi jumlahnya atau hapus barisnya.', []];
            }
            if ($masa !== '' && ! preg_match('/^\d{4}-\d{2}$/', $masa)) {
                return ['Baris ' . $no . ': masa pajak harus berformat YYYY-MM (cth. 2026-05).', []];
            }
            if ($jenis !== 'sisa_dana' && $masa === '') {
                return ['Baris ' . $no . ' (' . $this->labelSetor($jenis) . '): masa pajak wajib diisi — tanpa masa, setoran tidak mengurangi kewajiban masa mana pun.', []];
            }
            $kunci = $jenis . '|' . $masa;
            if (isset($terlihat[$kunci])) {
                return ['Baris ' . $no . ': ' . $this->labelSetor($jenis) . ($masa !== '' ? ' masa ' . $masa : '')
                    . ' sudah ada di baris ' . $terlihat[$kunci] . ' — gabungkan jumlahnya jadi satu baris agar tidak dobel.', []];
            }
            $terlihat[$kunci] = $no;
            $bersih[] = [
                'jenis' => $jenis,
                'masa' => $masa !== '' ? $masa : null,
                'jumlah' => $jumlah,
                'kode_billing' => trim((string) ($b['kode_billing'] ?? '')) ?: null,
                'ntpn' => trim((string) ($b['ntpn'] ?? '')) ?: null,
            ];
        }
        if ($bersih === []) {
            return ['Belum ada baris setoran — tambah minimal satu baris jenis/masa/jumlah.', []];
        }
        return [null, $bersih];
    }

    /**
     * Penjaga saldo per kanal (pola BKU ARKAS): pengeluaran baru tidak
     * boleh membuat saldo berjalan kanal itu minus pada tanggal transaksi
     * maupun sesudahnya (termasuk transaksi lain yang sudah tercatat di
     * bulan terbuka). Hanya diterapkan pada pencatatan baru — data lama
     * tidak diubah. Mengembalikan pesan galat atau null bila aman.
     */
    protected function galatSaldoMinus(string $kanal, string $tanggal, float $keluarBaru): ?string
    {
        if ($keluarBaru <= 0) {
            return null;
        }
        // Petunjuk jalan keluar untuk kanal tunai: dana yang masih di
        // bank ditarik lebih dulu lewat formulir khusus (atau opsi
        // tarik otomatis pada formulir pembayaran).
        $petunjuk = $kanal === 'tunai'
            ? ' Bila dana masih di bank, tarik tunai terlebih dahulu lewat formulir Tarik Tunai dari Bank di Buku Kas (atau centang tarik otomatis pada formulir pembayaran).'
            : '';
        $saldo = 0.0;
        $sudahDiterapkan = false;
        foreach ($this->gabungBukuKas($kanal) as $e) {
            $tglE = (string) ($e['tanggal'] ?? '9999-12-31');
            if (! $sudahDiterapkan && $tglE > $tanggal) {
                $saldo -= $keluarBaru;
                $sudahDiterapkan = true;
                if ($saldo < -0.005) {
                    return 'Pengeluaran ini membuat saldo ' . ($kanal === 'tunai' ? 'kas tunai' : 'bank') . ' minus pada ' . tgl($tanggal)
                        . ' (saldo menjadi ' . $this->rp($saldo) . '). Saldo buku tidak boleh minus pada tanggal mana pun — periksa tanggalnya terhadap penerimaan yang mendanai, atau catat penerimaannya terlebih dahulu.' . $petunjuk;
                }
            }
            $saldo += (float) $e['masuk'] - (float) $e['keluar'];
            if ($sudahDiterapkan && $saldo < -0.005) {
                return 'Pengeluaran ini membuat saldo ' . ($kanal === 'tunai' ? 'kas tunai' : 'bank') . ' minus pada ' . tgl($tglE)
                    . ' (saldo menjadi ' . $this->rp($saldo) . '). Saldo buku tidak boleh minus pada tanggal mana pun — periksa urutan tanggal transaksi kanal ini.';
            }
        }
        if (! $sudahDiterapkan) {
            $saldo -= $keluarBaru;
            if ($saldo < -0.005) {
                return 'Pengeluaran ini membuat saldo ' . ($kanal === 'tunai' ? 'kas tunai' : 'bank') . ' minus pada ' . tgl($tanggal)
                    . ' (saldo menjadi ' . $this->rp($saldo) . '). Saldo buku tidak boleh minus pada tanggal mana pun — periksa tanggalnya terhadap penerimaan yang mendanai, atau catat penerimaannya terlebih dahulu.' . $petunjuk;
            }
        }
        return null;
    }

    /**
     * Penjaga saldo per kanal untuk PENGUBAHAN transaksi yang sudah
     * tercatat (form Ubah di Buku Kas): sesudah baris diubah, saldo
     * akhir hari kanal itu tidak boleh minus pada tanggal mana pun
     * mulai dari tanggal terdampak. Pemeriksaan akhir hari (bukan per
     * baris) selaras penjaga pencatatan baru yang memakai nilai bersih
     * dibayar: baris pembayaran bruto dan baris pungutnya pada tanggal
     * yang sama dinilai sebagai satu kesatuan hari itu. Entri sebelum
     * $dariTanggal hanya menjadi saldo awal berjalan (data lama di luar
     * jangkauan perubahan tidak ikut dinilai). Mengembalikan pesan
     * galat atau null bila aman. Fungsi murni atas daftar entri
     * gabungBukuKas() agar dapat diuji tanpa database.
     */
    protected function galatSaldoDariEntri(array $entri, string $kanal, string $dariTanggal): ?string
    {
        usort($entri, static fn ($a, $b) => ((string) ($a['tanggal'] ?? '9999-12-31')) <=> ((string) ($b['tanggal'] ?? '9999-12-31')));
        $saldo = 0.0;
        $i = 0;
        $n = count($entri);
        while ($i < $n) {
            $tgl = (string) ($entri[$i]['tanggal'] ?? '9999-12-31');
            while ($i < $n && (string) ($entri[$i]['tanggal'] ?? '9999-12-31') === $tgl) {
                $saldo += (float) ($entri[$i]['masuk'] ?? 0) - (float) ($entri[$i]['keluar'] ?? 0);
                $i++;
            }
            if ($tgl >= $dariTanggal && $saldo < -0.005) {
                return 'Perubahan ini membuat saldo ' . ($kanal === 'tunai' ? 'kas tunai' : 'bank') . ' minus pada ' . tgl($tgl)
                    . ' (saldo menjadi ' . $this->rp($saldo) . '). Saldo buku tidak boleh minus pada tanggal mana pun — periksa tanggal dan jumlahnya terhadap penerimaan yang mendanai.';
            }
        }
        return null;
    }

    /**
     * Pemeriksaan saldo kanal sesudah pengubahan baris buku: baca ulang
     * gabungan buku kanal itu (di dalam transaksi yang sama, sesudah
     * update) lalu nilai dengan galatSaldoDariEntri(). Pemanggil wajib
     * membatalkan transaksi bila hasilnya bukan null.
     */
    protected function galatSaldoKanalSesudahUbah(string $kanal, string $dariTanggal): ?string
    {
        return $this->galatSaldoDariEntri($this->gabungBukuKas($kanal), $kanal, $dariTanggal);
    }

    /**
     * Saldo akhir hari satu kanal pada tanggal tertentu (entri sesudah
     * tanggal itu tidak dihitung; entri pada tanggal itu sendiri ikut,
     * nilai bersih per hari — selaras galatSaldoDariEntri). Fungsi murni
     * atas daftar entri gabungBukuKas() agar dapat diuji tanpa database.
     */
    protected function saldoDariEntri(array $entri, string $tanggal): float
    {
        $saldo = 0.0;
        foreach ($entri as $e) {
            if ((string) ($e['tanggal'] ?? '9999-12-31') <= $tanggal) {
                $saldo += (float) ($e['masuk'] ?? 0) - (float) ($e['keluar'] ?? 0);
            }
        }
        return $saldo;
    }

    /**
     * Kekurangan dana kanal untuk satu pengeluaran bersih pada tanggal
     * tertentu: nilai bersih yang harus dibayar dikurangi saldo akhir
     * hari kanal itu pada tanggal tersebut (tidak pernah negatif).
     * Dipakai opsi tarik tunai otomatis saat pembayaran tunai: jumlah
     * tarikan adalah kekurangan persis ini. Fungsi murni atas entri.
     */
    protected function kekuranganDariEntri(array $entri, string $tanggal, float $dibayar): float
    {
        return max(0.0, $dibayar - $this->saldoDariEntri($entri, $tanggal));
    }

    /** Saldo akhir hari kanal sekolah aktif pada tanggal tertentu (dari gabungan buku). */
    protected function saldoKanalPadaTanggal(string $kanal, string $tanggal): float
    {
        return $this->saldoDariEntri($this->gabungBukuKas($kanal), $tanggal);
    }

    /** Kekurangan dana kanal untuk pengeluaran bersih pada tanggal tertentu (dari gabungan buku). */
    protected function kekuranganKanal(string $kanal, string $tanggal, float $dibayar): float
    {
        return $this->kekuranganDariEntri($this->gabungBukuKas($kanal), $tanggal, $dibayar);
    }

    /**
     * Saldo akhir hari kanal per tanggal bertransaksi (kumulatif, urut
     * tanggal) untuk dioper ke view: formulir pembayaran memakai peta
     * ini untuk menampilkan kekurangan tunai pada tanggal bayar yang
     * dipilih tanpa bolak-balik ke server. Server tetap menghitung
     * ulang saat simpan.
     */
    protected function saldoPerTanggal(string $kanal): array
    {
        $perHari = [];
        foreach ($this->gabungBukuKas($kanal) as $e) {
            $tgl = (string) ($e['tanggal'] ?? '');
            if ($tgl === '') {
                continue;
            }
            $perHari[$tgl] = ($perHari[$tgl] ?? 0.0) + (float) $e['masuk'] - (float) $e['keluar'];
        }
        ksort($perHari);
        $saldo = 0.0;
        $hasil = [];
        foreach ($perHari as $tgl => $neto) {
            $saldo += $neto;
            $hasil[] = ['tanggal' => $tgl, 'saldo' => $saldo];
        }
        return $hasil;
    }

    /**
     * Tulis pasangan baris tarik tunai dari bank (bank keluar + tunai
     * masuk, jumlah & tanggal sama) sebagai transaksi kas manual
     * kategori lainnya — satu peristiwa pindah dana antar kanal yang
     * sebelumnya harus dicatat dua kali manual dan rawan salah arah.
     * Uraian kedua baris OTOMATIS (ketetapan Wilda 30 Nov 2026):
     * sisi bank keluar "Pengeluaran - Tarik Tunai", sisi tunai masuk
     * "Penerimaan - Pergeseran Uang di Bank"; keterangan tambahan
     * pemanggil masuk kolom keterangan. Pemanggil wajib membungkusnya
     * dalam transaksi database bersama penjaga saldo bank; audit kedua
     * baris dicatat di sini (ikut batal bila transaksi pemanggil
     * di-rollback). Mengembalikan [id baris bank keluar, id baris
     * tunai masuk].
     */
    protected function tulisTarikTunai(string $tanggal, float $jumlah, ?string $keterangan = null): array
    {
        $now = waktuDb();
        $dasar = [
            'sekolah_id' => $this->sid(),
            'tanggal' => $tanggal,
            'kategori' => 'lainnya',
            'tahap' => null,
            'jumlah' => $jumlah,
            'koreksi_ref' => null,
            'keterangan' => $keterangan,
            'created_at' => $now, 'updated_at' => $now,
        ];
        $this->db()->table('kas_transaksi')->insert($dasar + ['uraian' => 'Pengeluaran - Tarik Tunai', 'kanal' => 'bank', 'jenis' => 'keluar']);
        $idBank = (int) $this->db()->insertID();
        $this->db()->table('kas_transaksi')->insert($dasar + ['uraian' => 'Penerimaan - Pergeseran Uang di Bank', 'kanal' => 'tunai', 'jenis' => 'masuk']);
        $idTunai = (int) $this->db()->insertID();
        $this->catatAudit('kas', $idBank, 'buat', 'Pengeluaran - Tarik Tunai (bank keluar): ' . $this->rp($jumlah));
        $this->catatAudit('kas', $idTunai, 'buat', 'Penerimaan - Pergeseran Uang di Bank (tunai masuk): ' . $this->rp($jumlah));
        return [$idBank, $idTunai];
    }

    /**
     * Validasi kelengkapan penyedia untuk pembayaran non-tunai (bank):
     * penyedia SPK wajib punya nomor rekening. Dikecualikan pembelian
     * dari Masyarakat (penerima manual per SPK). Mengembalikan pesan
     * galat atau null.
     */
    protected function galatRekeningPenyedia(int $spkId): ?string
    {
        $s = $this->db()->table('spk')->where(['id' => $spkId, 'is_deleted' => 0])->get()->getRowArray();
        if (! $s || trim((string) ($s['penerima_manual'] ?? '')) !== '') {
            return null;
        }
        if (empty($s['penyedia_id'])) {
            return null;
        }
        $p = $this->db()->table('penyedia')->where(['id' => (int) $s['penyedia_id'], 'is_deleted' => 0])->get()->getRowArray();
        if (! $p || ($p['nama'] ?? '') === 'Masyarakat') {
            return null;
        }
        if (trim((string) ($p['no_rekening'] ?? '')) === '') {
            return 'Pembayaran bank ditahan: penyedia "' . $p['nama'] . '" belum punya nomor rekening. Isi nomor rekening & nama bank di Pengaturan → Master Penyedia terlebih dahulu.';
        }
        return null;
    }

    /**
     * Kewajiban pajak per jenis & masa dari transaksi yang sudah terjadi
     * (pembayaran invoice -> PPh 22/PPN, upah -> PPh 21, biaya lain ->
     * PPh 23/4(2)/21). Kunci "jenis|YYYY-MM" => jumlah. Dipakai Buku
     * Pembantu Pajak (Setor) dan panel tindak lanjut Dashboard.
     */
    protected function kewajibanPajak(): array
    {
        $db = $this->db();
        $sid = $this->sid();
        $wajib = [];
        $tambah = static function (string $jenis, ?string $tanggal, float $jumlah) use (&$wajib) {
            if ($jumlah <= 0 || ! $tanggal) {
                return;
            }
            $kunci = $jenis . '|' . substr($tanggal, 0, 7);
            $wajib[$kunci] = ($wajib[$kunci] ?? 0) + $jumlah;
        };
        $peta = $this->ppnSpkMap();
        foreach ($db->query(
            'SELECT p.tanggal AS tgl_bayar, i.tanggal AS tgl_inv, i.nilai, i.spk_id
             FROM pembayaran p JOIN invoice i ON i.id = p.invoice_id AND i.is_deleted = 0
             JOIN spk s ON s.id = i.spk_id AND s.is_deleted = 0
             WHERE s.sekolah_id = ? AND p.is_deleted = 0',
            [$sid]
        )->getResultArray() as $r) {
            $tgl = $r['tgl_bayar'] ?: $r['tgl_inv'];
            $pjk = $this->pajakPembelian((float) $r['nilai'], $this->ppnInvoice($peta, (int) $r['spk_id'], (float) $r['nilai']));
            $tambah('pph22', $tgl, $pjk['pph22']);
            $tambah('ppn', $tgl, $pjk['ppn']);
        }
        foreach ($db->table('upah_bayar')->where(['sekolah_id' => $sid, 'is_deleted' => 0])->get()->getResultArray() as $u) {
            $tambah('pph21', $u['tanggal'], $this->pph21UpahHarian((float) $u['tarif'], (float) $u['orang_hari']));
        }
        foreach ($db->table('biaya_lain')->where(['sekolah_id' => $sid, 'is_deleted' => 0])->get()->getResultArray() as $b) {
            if (empty($b['pajak'])) {
                continue;
            }
            $jenis = str_starts_with($b['pajak'], 'pph42') ? 'pph42' : (str_starts_with($b['pajak'], 'pph21') ? 'pph21' : $b['pajak']);
            if (! in_array($jenis, ['pph23', 'pph42', 'pph21'], true)) {
                continue;
            }
            $tambah($jenis, $b['created_at'], $this->potonganPajak($b['pajak'], (float) $b['jumlah']));
        }
        ksort($wajib);
        return $wajib;
    }

    /**
     * Bulan-bulan tertutup yang SPJ-nya belum lengkap (belum punya
     * snapshot tutup_buku_baris — ditutup sebelum snapshot diterapkan).
     * Mengembalikan daftar "YYYY-MM".
     */
    protected function bulanTanpaSnapshot(): array
    {
        if (! $this->db()->tableExists('tutup_buku')) {
            return [];
        }
        $belum = [];
        foreach ($this->petaTutupBuku() as $b => $t) {
            $j = (int) $this->db()->table('tutup_buku_baris')->where(['tutup_buku_id' => (int) $t['id'], 'is_deleted' => 0])->countAllResults();
            if ($j === 0) {
                $belum[] = sprintf('%04d-%02d', (int) $t['tahun'], (int) $b);
            }
        }
        return $belum;
    }

    /** Penerimaan dana bantuan per tahap dari kas_transaksi (kategori penerimaan). */
    protected function penerimaanPerTahap(): array
    {
        $hasil = [1 => 0.0, 2 => 0.0, 'lain' => 0.0];
        foreach ($this->db()->table('kas_transaksi')->where(['sekolah_id' => $this->sid(), 'kategori' => 'penerimaan', 'jenis' => 'masuk', 'is_deleted' => 0])->get()->getResultArray() as $k) {
            $t = (int) ($k['tahap'] ?? 0);
            if ($t === 1 || $t === 2) {
                $hasil[$t] += (float) $k['jumlah'];
            } else {
                $hasil['lain'] += (float) $k['jumlah'];
            }
        }
        return $hasil;
    }

    /** Harga acuan sebuah bahan: negosiasi -> penawaran -> pembanding terpilih -> RAB. */
    /**
     * Penyedia khusus "Masyarakat" untuk sekolah aktif: pembelian dari warga
     * (pasir, batu, kayu, dsb.) tidak didaftarkan satu per satu — cukup satu
     * record ini, nama penerimanya diisi manual per SPK (spk.penerima_manual).
     * Dibuat otomatis bila belum ada; record terhapus lunak dihidupkan lagi.
     */
    protected function penyediaMasyarakatId(): int
    {
        $db = $this->db();
        $ada = $db->table('penyedia')->where(['sekolah_id' => $this->sid(), 'nama' => 'Masyarakat', 'is_deleted' => 0])->get()->getRowArray();
        if ($ada) {
            return (int) $ada['id'];
        }
        $lama = $db->table('penyedia')->where(['sekolah_id' => $this->sid(), 'nama' => 'Masyarakat', 'is_deleted' => 1])->get()->getRowArray();
        if ($lama) {
            $db->table('penyedia')->where('id', (int) $lama['id'])->update(['is_deleted' => 0, 'deleted_at' => null, 'updated_at' => waktuDb()]);
            return (int) $lama['id'];
        }
        $db->table('penyedia')->insert([
            'sekolah_id' => $this->sid(), 'nama' => 'Masyarakat',
            'created_at' => waktuDb(), 'updated_at' => waktuDb(),
        ]);
        return (int) $db->insertID();
    }

    protected function hargaAcuan(int $bahanId): int
    {
        $db = $this->db();
        $nego = $db->table('negosiasi')->where(['bahan_id' => $bahanId, 'is_deleted' => 0])->get()->getRowArray();
        if ($nego) {
            if (! empty($nego['harga_nego'])) {
                return (int) $nego['harga_nego'];
            }
            if (! empty($nego['harga_penawaran'])) {
                return (int) $nego['harga_penawaran'];
            }
        }
        $bahan = $db->table('bahan')->where(['id' => $bahanId, 'is_deleted' => 0])->get()->getRowArray();
        return (int) ($bahan['harga_rab'] ?? 0);
    }

    /** Format rupiah tampilan tanpa awalan 'Rp' (keputusan Wilda 1 Des 2026) — sama dengan rp() global di Common.php. */
    protected function rp($n): string
    {
        return rp((float) $n);
    }

    /** Ubah angka menjadi kata Bahasa Indonesia (untuk terbilang di dokumen). */
    protected function terbilang($n): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $this->terbilangMentah($n)));
    }

    private function terbilangMentah($n): string
    {
        $n = abs((int) $n);
        $kata = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
        if ($n < 12) {
            return $kata[$n];
        }
        if ($n < 20) {
            return $this->terbilangMentah($n - 10) . ' Belas';
        }
        if ($n < 100) {
            return $this->terbilangMentah(intdiv($n, 10)) . ' Puluh ' . $this->terbilangMentah($n % 10);
        }
        if ($n < 200) {
            return 'Seratus ' . $this->terbilangMentah($n - 100);
        }
        if ($n < 1000) {
            return $this->terbilangMentah(intdiv($n, 100)) . ' Ratus ' . $this->terbilangMentah($n % 100);
        }
        if ($n < 2000) {
            return 'Seribu ' . $this->terbilangMentah($n - 1000);
        }
        if ($n < 1000000) {
            return $this->terbilangMentah(intdiv($n, 1000)) . ' Ribu ' . $this->terbilangMentah($n % 1000);
        }
        if ($n < 1000000000) {
            return $this->terbilangMentah(intdiv($n, 1000000)) . ' Juta ' . $this->terbilangMentah($n % 1000000);
        }
        if ($n < 1000000000000) {
            return $this->terbilangMentah(intdiv($n, 1000000000)) . ' Miliar ' . $this->terbilangMentah($n % 1000000000);
        }
        return $this->terbilangMentah(intdiv($n, 1000000000000)) . ' Triliun ' . $this->terbilangMentah($n % 1000000000000);
    }

    /** Nomor surat resmi: 422/<JENIS>/<3 digit>/<tahun anggaran>. */
    protected function nomorSurat(string $jenis, int $urut): string
    {
        $idn = $this->sekolahAktif();
        $tahun = $idn['tahun_anggaran'] ?? date('Y');
        return '422/' . $jenis . '/' . str_pad((string) $urut, 3, '0', STR_PAD_LEFT) . '/' . $tahun;
    }
}
