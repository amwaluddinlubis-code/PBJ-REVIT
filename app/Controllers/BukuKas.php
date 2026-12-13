<?php

namespace App\Controllers;

/**
 * Pembukuan menurut Juknis Revitalisasi SMP 2026: Buku Kas Umum (BKU),
 * Buku Bank, dan Buku Pembantu Kas Tunai. Isi buku adalah gabungan
 * transaksi manual (penerimaan dana, koreksi) dengan pembayaran invoice,
 * pembayaran upah, dan bukti setor yang sudah tercatat di modul lain.
 * Buku ditutup per bulan (saldo awal, mutasi, saldo akhir) dan dapat
 * dicetak mengikuti format dokumen Juknis.
 */
class BukuKas extends BaseController
{
    private function namaBuku(string $buku): string
    {
        return ['bku' => 'Buku Kas Umum', 'bank' => 'Buku Bank', 'tunai' => 'Buku Pembantu Kas Tunai', 'pajak' => 'Buku Pajak'][$buku] ?? 'Buku Kas Umum';
    }

    /**
     * Label baris saldo awal bulan (baris tampilan bertanggal 1,
     * bukan transaksi — keputusan Wilda 30 Nov 2026): mengikuti buku
     * masing-masing, mis. "Saldo Bank Bulan Mei 2026".
     */
    private function labelSaldoAwal(string $buku, string $bulan): string
    {
        $nama = ['bku' => 'Saldo Kas', 'bank' => 'Saldo Bank', 'tunai' => 'Saldo Kas Tunai', 'pajak' => 'Saldo Pajak'][$buku] ?? 'Saldo Kas';
        return $nama . ' Bulan ' . bulanTahun($bulan);
    }

    /** Baris milik Buku Pajak: pungutan (masuk) + setoran pajak (keluar) + pajak bunga bank otomatis tutup buku (masuk). */
    private function barisPajak(array $e): bool
    {
        return ($e['sumber'] ?? '') === 'pungut'
            || (($e['sumber'] ?? '') === 'setor' && ($e['kategori'] ?? '') === 'pajak')
            || (($e['sumber'] ?? '') === 'manual' && ($e['kategori'] ?? '') === 'pajak_bunga');
    }

    /**
     * Jenis Biaya untuk kolom resmi sisi pengeluaran BKU (format 4.1):
     * dipetakan dari sumber + kategori baris buku; baris tanpa pemetaan
     * tampil "—". Murni label cetakan — tidak mengubah angka apa pun.
     */
    private function jenisBiaya(array $e): string
    {
        $sumber = (string) ($e['sumber'] ?? '');
        $kategori = (string) ($e['kategori'] ?? '');
        if ($sumber === 'invoice') {
            return 'Belanja Barang/Jasa';
        }
        if ($sumber === 'upah') {
            return 'Upah Pekerja';
        }
        if ($sumber === 'setor') {
            return $kategori === 'sisa_dana' ? 'Pengembalian Sisa Dana' : 'Setoran Pajak';
        }
        if ($sumber === 'manual') {
            if ($kategori === 'biaya_bank') {
                return 'Biaya Bank';
            }
            if ($kategori === 'koreksi') {
                return 'Koreksi';
            }
            if ($kategori === 'pajak') {
                return 'Setoran Pajak';
            }
            if ($kategori === 'sisa_dana') {
                return 'Pengembalian Sisa Dana';
            }
            // Baris keluar Tarik Tunai dari Bank (uraian otomatis aplikasi).
            if (str_starts_with((string) ($e['uraian'] ?? ''), 'Pengeluaran - Tarik Tunai')) {
                return 'Tarik Tunai dari Bank';
            }
            if ($kategori === 'lainnya') {
                return 'Lainnya';
            }
        }
        return '—';
    }

    private function kanalBuku(string $buku): ?string
    {
        return ['bank' => 'bank', 'tunai' => 'tunai'][$buku] ?? null;
    }

    /**
     * Baris beku (snapshot tutup_buku_baris) untuk bulan tertutup, atau
     * null bila bulan belum ditutup / snapshot belum ada (bulan yang
     * ditutup sebelum snapshot diterapkan dibaca dari data hidup).
     */
    private function snapshotBulan(string $bulan): ?array
    {
        [$tahun, $bln] = array_map('intval', explode('-', $bulan));
        $tb = $this->db()->table('tutup_buku')->where(['sekolah_id' => $this->sid(), 'tahun' => $tahun, 'bulan' => $bln, 'is_deleted' => 0])->get()->getRowArray();
        if (! $tb) {
            return null;
        }
        $rows = $this->db()->table('tutup_buku_baris')->where(['tutup_buku_id' => (int) $tb['id'], 'is_deleted' => 0])->orderBy('nomor', 'ASC')->get()->getResultArray();
        if ($rows === []) {
            return null;
        }
        return ['tutup' => $tb, 'baris' => array_map(static fn ($r) => [
            'nomor' => (int) $r['nomor'], 'tanggal' => $r['tanggal'], 'uraian' => $r['uraian'],
            'masuk' => (float) $r['masuk'], 'keluar' => (float) $r['keluar'],
            'kanal' => $r['kanal'], 'sumber' => $r['sumber'], 'ref_id' => (int) $r['ref_id'],
            'kategori' => $r['kategori'],
        ], $rows)];
    }

    /** Susun baris buku untuk satu bulan: [saldo_awal, baris+saldo berjalan, saldo_akhir]. */
    private function susunBulan(string $buku, string $bulan): array
    {
        $kanal = $this->kanalBuku($buku);
        // Bulan tertutup dibaca dari snapshot beku (baris + nomor bukti
        // tidak berubah walau data sumber kelak dikoreksi).
        $snap = $this->snapshotBulan($bulan);
        if ($snap !== null) {
            $semua = $this->gabungBukuKas($kanal);
            if ($buku === 'pajak') {
                $semua = array_values(array_filter($semua, fn ($e) => $this->barisPajak($e)));
            }
            $awalBulan = $bulan . '-01';
            $saldo = 0.0;
            foreach ($semua as $e) {
                if (($e['tanggal'] ?? $awalBulan) < $awalBulan) {
                    $saldo += $e['masuk'] - $e['keluar'];
                }
            }
            if ($buku === 'bku') {
                $saldo = (float) $snap['tutup']['saldo_awal'];
            }
            $saldoAwal = $saldo;
            $baris = [];
            foreach ($snap['baris'] as $e) {
                if ($kanal !== null && $e['kanal'] !== $kanal) {
                    continue;
                }
                if ($buku === 'pajak' && ! $this->barisPajak($e)) {
                    continue;
                }
                $saldo += $e['masuk'] - $e['keluar'];
                $baris[] = $e + ['saldo' => $saldo];
            }
            return [$saldoAwal, $baris, $saldo];
        }
        $semua = $this->gabungBukuKas($kanal);
        if ($buku === 'pajak') {
            $semua = array_values(array_filter($semua, fn ($e) => $this->barisPajak($e)));
        }
        $awalBulan = $bulan . '-01';
        $akhirBulan = date('Y-m-t', strtotime($awalBulan));
        // Saldo awal = akumulasi seluruh entri sebelum bulan ini
        // (jumlah, tidak bergantung urutan). Baris bulan ini diurutkan
        // KRONOLOGI tanggal transaksi, seri diputus urutan pencatatan
        // (Paket 3 Keuangan — memperbaiki urutan waktu-catat murni
        // yang membuat tanggal naik-turun); saldo berjalan mengikuti
        // urutan tampil itu. Bulan tertutup di atas tetap memakai
        // urutan snapshot beku apa adanya (tidak diurut ulang).
        $saldo = 0.0;
        $bulanIni = [];
        foreach ($semua as $e) {
            $tgl = $e['tanggal'] ?? $awalBulan;
            if ($tgl < $awalBulan) {
                $saldo += $e['masuk'] - $e['keluar'];
            } elseif ($tgl <= $akhirBulan) {
                $bulanIni[] = $e;
            }
        }
        $saldoAwal = $saldo;
        $baris = [];
        foreach ($this->urutkanEntriBuku($bulanIni) as $e) {
            $saldo += $e['masuk'] - $e['keluar'];
            $baris[] = $e + ['saldo' => $saldo, 'nomor' => count($baris) + 1];
        }
        return [$saldoAwal, $baris, $saldo];
    }

    public function index()
    {
        $buku = (string) ($this->request->getGet('buku') ?? 'bku');
        // SPJ Bulanan kini tab kelima Buku Kas (penggabungan modul
        // 12 Des 2026); rute lama /spj-bulanan redirect ke sini.
        if ($buku === 'spj') {
            return $this->tabSpj();
        }
        if (! in_array($buku, ['bku', 'bank', 'tunai', 'pajak'], true)) {
            $buku = 'bku';
        }
        $bulan = (string) ($this->request->getGet('bulan') ?? '');
        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            // Bawaan: Bulan Terbuka (bulan terkecil yang belum ditutup).
            $bulan = $this->bulanTerbuka()['ym'] ?? date('Y-m');
        }
        [$saldoAwal, $baris, $saldoAkhir] = $this->susunBulan($buku, $bulan);
        $manual = $this->db()->table('kas_transaksi')
            ->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])
            ->orderBy('tanggal', 'DESC')->orderBy('id', 'DESC')->get()->getResultArray();
        // Satu fitur satu rumah (keputusan Wilda 30 Nov 2026): panel
        // pencatatan (transaksi manual + tarik tunai) dan panel Tutup
        // Buku hanya tampil di tab Buku Kas Umum; tab Buku Bank, Buku
        // Kas Tunai, dan Buku Pajak menampilkan buku itu saja. Baris
        // penerimaan dana di kas_transaksi adalah milik modul
        // Penerimaan Dana — tidak ditampilkan di panel manual (tetap
        // tampil sebagai baris buku dan dapat diubah dari barisnya).
        $diBku = $buku === 'bku';
        $manualPanel = array_values(array_filter($manual, static fn ($m) => ($m['kategori'] ?? '') !== 'penerimaan'));
        // Data panel Tutup Buku: bulan terbuka, ringkasannya, dan daftar bulan tertutup.
        $bt = $this->bulanTerbuka();
        $ringkasTerbuka = null;
        $belumBayarBulan = 0;
        // Paket 2 Keuangan: dasar pratinjau Tutup Buku terpandu — saldo
        // bank/tunai Bulan Terbuka + bunga/pajak bunga/biaya yang sudah
        // tercatat otomatis bulan ini (tidak dihitung dua kali).
        $saldoBankTerbuka = 0.0;
        $saldoTunaiTerbuka = 0.0;
        $otomatisTercatat = ['bunga_bank' => false, 'pajak_bunga' => false, 'biaya_bank' => false];
        if ($bt !== null && $diBku) {
            [$sa, $br, $sk] = $this->susunBulan('bku', $bt['ym']);
            [, , $saldoBankTerbuka] = $this->susunBulan('bank', $bt['ym']);
            [, , $saldoTunaiTerbuka] = $this->susunBulan('tunai', $bt['ym']);
            foreach (array_keys($otomatisTercatat) as $katOtomatis) {
                $otomatisTercatat[$katOtomatis] = (int) $this->db()->query(
                    'SELECT COUNT(*) j FROM kas_transaksi WHERE sekolah_id = ? AND kategori = ? AND is_deleted = 0 AND tanggal LIKE ?',
                    [$this->sid(), $katOtomatis, $bt['ym'] . '%']
                )->getRow()->j > 0;
            }
            $ringkasTerbuka = [
                'saldo_awal' => $sa, 'saldo_akhir' => $sk, 'jumlah_baris' => count($br),
                'total_masuk' => array_sum(array_column($br, 'masuk')),
                'total_keluar' => array_sum(array_column($br, 'keluar')),
            ];
            $belumBayarBulan = (int) $this->db()->query(
                "SELECT COUNT(*) j FROM invoice i JOIN spk s ON s.id = i.spk_id AND s.is_deleted = 0
                 WHERE s.sekolah_id = ? AND i.is_deleted = 0 AND i.status = 'Belum Bayar' AND i.tanggal LIKE ?",
                [$this->sid(), $bt['ym'] . '%']
            )->getRow()->j;
        }
        // Pilihan transaksi asal untuk jurnal balik koreksi: baris buku
        // pada bulan-bulan yang sudah ditutup.
        $pilihanKoreksi = [];
        $tertutupSemua = $this->petaTutupBuku();
        if ($tertutupSemua !== []) {
            foreach ($this->gabungBukuKas() as $e) {
                $ym = substr((string) ($e['tanggal'] ?? ''), 0, 7);
                $b = (int) substr($ym, 5, 2);
                if (! isset($tertutupSemua[$b]) || sprintf('%04d-%02d', (int) $tertutupSemua[$b]['tahun'], $b) !== $ym) {
                    continue;
                }
                $nilai = ($e['tanggal'] ?? '') . '|' . $e['sumber'] . '|' . (int) $e['ref_id'];
                $pilihanKoreksi[$nilai] = [
                    'label' => tgl($e['tanggal']) . ' — ' . $e['uraian'] . ' (' . ($e['masuk'] > 0 ? 'masuk ' . $this->rp($e['masuk']) : 'keluar ' . $this->rp($e['keluar'])) . ')',
                    'data' => ['jumlah' => (string) (int) ($e['masuk'] > 0 ? $e['masuk'] : $e['keluar']), 'jenis-asal' => $e['masuk'] > 0 ? 'masuk' : 'keluar'],
                ];
            }
        }
        // Data form Ubah per baris buku: baris pembayaran dirujuk lewat
        // nomor_urut invoice (ref_id gabungan buku), baris upah lewat id
        // upah_bayar. Tombol Ubah hanya tampil pada bulan terbuka;
        // penjaga server tetap menegakkannya.
        $petaBayar = [];
        $urutBayar = [];
        $idUpah = [];
        foreach ($baris as $e) {
            if (($e['sumber'] ?? '') === 'invoice') {
                $urutBayar[] = (int) $e['ref_id'];
            } elseif (($e['sumber'] ?? '') === 'upah') {
                $idUpah[] = (int) $e['ref_id'];
            }
        }
        // Lantai tanggal per baris untuk form Ubah pembayaran: tanggal
        // hasil edit tidak boleh mendahului pencatatan terakhir selain
        // baris itu sendiri (tanggal yang tidak diubah tetap boleh).
        $daftarTgl = $this->daftarTanggalPencatatan();
        $awalBulan = $bt['awal'] ?? null;
        if ($urutBayar !== []) {
            foreach ($this->db()->query(
                'SELECT p.id, p.tanggal, p.kanal, p.keterangan, i.nomor_urut, i.nilai, i.tanggal AS tgl_inv, s.nomor AS spk_nomor
                 FROM pembayaran p JOIN invoice i ON i.id = p.invoice_id AND i.is_deleted = 0
                 JOIN spk s ON s.id = i.spk_id AND s.is_deleted = 0
                 WHERE s.sekolah_id = ? AND p.is_deleted = 0 AND i.nomor_urut IN (' . implode(',', array_map('intval', $urutBayar)) . ')',
                [$this->sid()]
            )->getResultArray() as $p) {
                $tglBaris = (string) ($p['tanggal'] ?: $p['tgl_inv']);
                $lantaiBaris = $this->lantaiDariDaftarTanggal($daftarTgl, $awalBulan, 'pembayaran', (int) $p['id']);
                $p['lantai'] = min($tglBaris, $lantaiBaris !== '' ? $lantaiBaris : $tglBaris);
                $petaBayar[(int) $p['nomor_urut']] = $p;
            }
        }
        // Baris upah di buku kini satu per transaksi (ref_id = kunci
        // grup): peta Ubah memuat seluruh baris jenis transaksi itu
        // agar form Ubah mengedit transaksi utuh (Pekerja + Tukang).
        $petaUpah = [];
        if ($idUpah !== []) {
            $anggotaUpah = $this->db()->table('upah_bayar')
                ->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])
                ->groupStart()->whereIn('grup_id', $idUpah)->orWhereIn('id', $idUpah)->groupEnd()
                ->orderBy('id')->get()->getResultArray();
            foreach ($this->kelompokUpah($anggotaUpah) as $g) {
                $lantaiBaris = $this->lantaiDariDaftarTanggal($daftarTgl, $awalBulan, 'upah_bayar', null, array_map(static fn ($u) => (int) $u['id'], $g['baris']));
                $g['lantai'] = min($g['tanggal'], $lantaiBaris !== '' ? $lantaiBaris : $g['tanggal']);
                $petaUpah[$g['kunci']] = $g;
            }
        }
        $opsiGedungUpah = ['' => '— tanpa gedung —'];
        foreach ($this->db()->table('gedung')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->orderBy('nama')->get()->getResultArray() as $g) {
            $opsiGedungUpah[(int) $g['id']] = (string) $g['nama'];
        }
        $opsiPekerjaanUpah = ['' => '— tidak tertaut pekerjaan —'];
        foreach ($this->db()->query(
            'SELECT p.id, p.nama, g.nama AS nama_gedung FROM pekerjaan p JOIN gedung g ON g.id = p.gedung_id AND g.is_deleted = 0
             WHERE g.sekolah_id = ? AND p.is_deleted = 0 ORDER BY g.nama, p.urutan, p.id',
            [$this->sid()]
        )->getResultArray() as $p) {
            $opsiPekerjaanUpah[(int) $p['id']] = $p['nama_gedung'] . ' — ' . $p['nama'];
        }
        [$tglBawaanKas, $tglAsalKas] = $this->tanggalBawaanKeuangan();
        // Paket 3 Keuangan: KPI ringkas per tab untuk bulan yang
        // dilihat (dari susunBulan yang sama dengan tabelnya) +
        // rincian kontekstual tab: BKU memecah saldo akhir bank/
        // tunai, Pajak menyebut kewajiban belum disetor tertua
        // untuk tombol Setor terwarisi. Aksi kontekstual tab lain
        // (Tarik Tunai/Catat kanal tunai) membuka modalnya di tab
        // BKU lewat ?aksi= — satu fitur satu rumah tetap berlaku.
        $kpiBuku = [
            'saldo_awal' => $saldoAwal,
            'masuk' => array_sum(array_column($baris, 'masuk')),
            'keluar' => array_sum(array_column($baris, 'keluar')),
            'saldo_akhir' => $saldoAkhir,
            'jumlah_baris' => count($baris),
            'bank_akhir' => null, 'tunai_akhir' => null,
            'pajak_kurang' => null, 'pajak_tertua' => null,
        ];
        if ($buku === 'bku') {
            [, , $kpiBuku['bank_akhir']] = $this->susunBulan('bank', $bulan);
            [, , $kpiBuku['tunai_akhir']] = $this->susunBulan('tunai', $bulan);
        }
        if ($buku === 'pajak') {
            $setorPeta = [];
            foreach ($this->db()->table('bukti_setor')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getResultArray() as $rowSetor) {
                $kunciSetor = (string) $rowSetor['jenis'] . '|' . (string) ($rowSetor['masa'] ?? '');
                $setorPeta[$kunciSetor] = ($setorPeta[$kunciSetor] ?? 0) + (float) $rowSetor['jumlah'];
            }
            $kurangTotal = 0.0;
            foreach ($this->kewajibanPajak() as $kunciWajib => $jumlahWajib) {
                $kurangWajib = (float) $jumlahWajib - (float) ($setorPeta[$kunciWajib] ?? 0);
                if ($kurangWajib > 0.005) {
                    $kurangTotal += $kurangWajib;
                    if ($kpiBuku['pajak_tertua'] === null) {
                        [$jenisTertua, $masaTertua] = explode('|', $kunciWajib);
                        $kpiBuku['pajak_tertua'] = ['jenis' => $jenisTertua, 'masa' => $masaTertua, 'kurang' => $kurangWajib, 'label' => $this->labelSetor($jenisTertua)];
                    }
                }
            }
            $kpiBuku['pajak_kurang'] = $kurangTotal;
        }
        $aksiBuka = (string) ($this->request->getGet('aksi') ?? '');
        return $this->tampil('bukukas/index', [
            'kpi_buku' => $kpiBuku,
            'aksi_buka' => in_array($aksiBuka, ['tarik', 'kas'], true) ? $aksiBuka : '',
            'kanal_buka' => (string) ($this->request->getGet('kanal') ?? '') === 'tunai' ? 'tunai' : 'bank',
            'buku' => $buku, 'nama_buku' => $this->namaBuku($buku), 'bulan' => $bulan,
            'label_saldo_awal' => $this->labelSaldoAwal($buku, $bulan), 'tgl_saldo_awal' => $bulan . '-01',
            'boleh_ubah' => $bt !== null && $bulan === $bt['ym'],
            'peta_bayar' => $petaBayar, 'peta_upah' => $petaUpah,
            'opsi_gedung_upah' => $opsiGedungUpah, 'opsi_pekerjaan_upah' => $opsiPekerjaanUpah,
            'saldo_awal' => $saldoAwal, 'baris' => $baris, 'saldo_akhir' => $saldoAkhir,
            'manual' => $manual, 'manual_panel' => $manualPanel, 'pilihan_koreksi' => $pilihanKoreksi,
            // Paket 1+2 Keuangan: satu aturan tanggal bawaan + label
            // asal, saldo kanal per tanggal untuk pratinjau modal
            // Kas/Tarik Tunai, dasar pratinjau Tutup Buku, dan penanda
            // No. Bukti sementara (belum snapshot beku).
            'tgl_bayar_default' => $tglBawaanKas,
            'tgl_bayar_asal' => $tglAsalKas,
            'saldo_bank_per_tanggal' => $this->saldoPerTanggal('bank'),
            'saldo_tunai_per_tanggal' => $this->saldoPerTanggal('tunai'),
            'saldo_bank_terbuka' => $saldoBankTerbuka,
            'saldo_tunai_terbuka' => $saldoTunaiTerbuka,
            'otomatis_tercatat' => $otomatisTercatat,
            'nomor_sementara' => $this->snapshotBulan($bulan) === null,
            'buku_terbuka' => $bt, 'ringkas_terbuka' => $ringkasTerbuka,
            'daftar_tutup' => $diBku ? $this->petaTutupBuku() : [], 'belum_bayar_bulan' => $belumBayarBulan,
            'spj_belum_lengkap' => $diBku ? $this->bulanTanpaSnapshot() : [],
            'saya_admin' => ($this->pengguna['peran'] ?? '') === 'admin',
        ] + $this->batasBuku(), $this->namaBuku($buku) . ' — Aplikasi PBJ Sekolah');
    }

    /** Balasan form modal (pola Bahan::balasForm): AJAX -> JSON {ok, pesan}; biasa -> redirect flash. */
    private function balasForm(bool $ok, string $pesan)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['ok' => $ok, 'pesan' => $pesan]);
        }
        return redirect()->to('/buku-kas')->with($ok ? 'sukses' : 'galat', $pesan);
    }

    public function simpan()
    {
        if ($d = $this->penjagaPeran(['bendahara'])) {
            return $d;
        }
        $r = $this->request;
        $uraian = trim((string) $r->getPost('uraian'));
        $jumlah = uangIndo($r->getPost('jumlah'));
        $jenis = (string) $r->getPost('jenis') === 'keluar' ? 'keluar' : 'masuk';
        $kanal = (string) $r->getPost('kanal') === 'tunai' ? 'tunai' : 'bank';
        $kategori = (string) $r->getPost('kategori');
        // Satu pintu per peristiwa uang: penerimaan dicatat di modul
        // Penerimaan, pajak & sisa dana di Bukti Setor — mencatatnya juga
        // sebagai transaksi manual menggandakan BKU.
        if ($kategori === 'penerimaan') {
            return $this->balasForm(false, 'Penerimaan dana bantuan dicatat di modul Penerimaan Dana, bukan sebagai transaksi kas manual — agar tidak tercatat dua kali di Buku Kas.');
        }
        if (in_array($kategori, ['pajak', 'sisa_dana'], true)) {
            return $this->balasForm(false, 'Setoran pajak dan pengembalian sisa dana dicatat di modul Bukti Setor & Pajak, bukan sebagai transaksi kas manual — agar tidak tercatat dua kali di Buku Kas.');
        }
        if (! in_array($kategori, ['lainnya', 'koreksi'], true)) {
            $kategori = 'lainnya';
        }
        $tahap = null;
        // Koreksi bulan tertutup lewat jurnal balik: wajib merujuk
        // transaksi asal di bulan tertutup dan tercatat sebagai lawannya
        // (masuk <-> keluar) di bulan terbuka.
        $koreksiRef = null;
        if ($kategori === 'koreksi') {
            $koreksiRef = trim((string) $r->getPost('koreksi_ref'));
            if ($koreksiRef === '') {
                return $this->balasForm(false, 'Koreksi wajib memilih transaksi asal di bulan tertutup yang dikoreksi.');
            }
            $asal = null;
            foreach ($this->gabungBukuKas() as $e) {
                if (($e['tanggal'] ?? '') . '|' . $e['sumber'] . '|' . (int) $e['ref_id'] === $koreksiRef) {
                    $asal = $e;
                    break;
                }
            }
            if ($asal === null) {
                return $this->balasForm(false, 'Transaksi asal koreksi tidak ditemukan di buku.');
            }
            $tertutup = $this->petaTutupBuku();
            $ymAsal = substr((string) $asal['tanggal'], 0, 7);
            $bulanAsal = (int) substr($ymAsal, 5, 2);
            if (! isset($tertutup[$bulanAsal]) || sprintf('%04d-%02d', (int) $tertutup[$bulanAsal]['tahun'], $bulanAsal) !== $ymAsal) {
                return $this->balasForm(false, 'Transaksi asal koreksi harus berada di bulan yang sudah ditutup; transaksi bulan terbuka dikoreksi langsung di modulnya.');
            }
            // Arah jurnal balik ditentukan server: lawan dari transaksi asal.
            $jenis = ((float) $asal['masuk'] > 0) ? 'keluar' : 'masuk';
            $uraian .= ' (koreksi atas transaksi ' . tgl($asal['tanggal']) . ' — ' . $asal['uraian'] . ')';
        }
        if ($uraian === '' || $jumlah <= 0 || ! $r->getPost('tanggal')) {
            return $this->balasForm(false, 'Tanggal, uraian, dan jumlah wajib diisi.');
        }
        if ($g = $this->galatBulanTertutup((string) $r->getPost('tanggal'))) {
            return $this->balasForm(false, $g);
        }
        // Keluar manual tidak masuk totalBelanja() (bisa berupa koreksi),
        // jadi pagu diterapikan sebagai peringatan, bukan blokir.
        $peringatan = '';
        if ($jenis === 'keluar') {
            [$boleh, $sisaPagu, $anggaran] = $this->cekPagu($jumlah);
            if (! $boleh) {
                $peringatan = ' Perhatian: pengeluaran ini melewati sisa pagu anggaran (' . $this->rp(max(0, $sisaPagu)) . ' dari total ' . $this->rp($anggaran) . ').';
            }
            // Saldo kanal tidak boleh minus pada tanggal mana pun.
            if ($g = $this->galatSaldoMinus($kanal, (string) $r->getPost('tanggal'), $jumlah)) {
                return $this->balasForm(false, $g);
            }
        }
        $this->db()->table('kas_transaksi')->insert([
            'sekolah_id' => $this->sid(),
            'tanggal' => (string) $r->getPost('tanggal'),
            'uraian' => $uraian,
            'kategori' => $kategori,
            'tahap' => $tahap,
            'kanal' => $kanal,
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'koreksi_ref' => $koreksiRef,
            'keterangan' => trim((string) $r->getPost('keterangan')) ?: null,
            'created_at' => waktuDb(), 'updated_at' => waktuDb(),
        ]);
        $this->catatAudit('kas', (int) $this->db()->insertID(), 'buat', 'Transaksi kas manual: ' . $uraian . ' ' . $this->rp($jumlah));
        return $this->balasForm(true, 'Transaksi kas dicatat dan masuk ke buku kas.' . $peringatan);
    }

    /**
     * Ubah transaksi kas manual (form Ubah per baris di Buku Kas):
     * penjaga sama seperti pencatatan — peran bendahara, tanggal lama
     * dan baru wajib di Bulan Terbuka, kategori satu-pintu tetap
     * ditegakkan, koreksi tetap jurnal balik berujukan bulan tertutup,
     * dan saldo kanal terdampak tidak boleh minus sesudah perubahan
     * (diperiksa di dalam transaksi; gagal = dibatalkan).
     */
    public function perbarui()
    {
        if ($d = $this->penjagaPeran(['bendahara'])) {
            return $d;
        }
        $r = $this->request;
        $id = (int) $r->getPost('id');
        $lama = $this->db()->table('kas_transaksi')
            ->where(['id' => $id, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])
            ->get()->getRowArray();
        if ($lama === null) {
            return $this->balasForm(false, 'Transaksi kas tidak ditemukan.');
        }
        // Baris bulan tertutup tidak bisa diubah; koreksinya lewat jurnal balik.
        if ($g = $this->galatBulanTertutup((string) $lama['tanggal'])) {
            return $this->balasForm(false, $g);
        }
        $uraian = trim((string) $r->getPost('uraian'));
        $jumlah = uangIndo($r->getPost('jumlah'));
        $jenis = (string) $r->getPost('jenis') === 'keluar' ? 'keluar' : 'masuk';
        $kanal = (string) $r->getPost('kanal') === 'tunai' ? 'tunai' : 'bank';
        $kategori = (string) $r->getPost('kategori');
        // Baris otomatis daftar periksa tutup buku (bunga/biaya bank)
        // dan baris penerimaan dana (milik modul Penerimaan Dana)
        // mempertahankan kategori dan arahnya; baris lain tidak bisa
        // diubah menjadi kategori itu (sama seperti pencatatan baru).
        if (in_array((string) $lama['kategori'], ['bunga_bank', 'biaya_bank', 'pajak_bunga', 'penerimaan'], true)) {
            $kategori = (string) $lama['kategori'];
            $jenis = (string) $lama['jenis'];
        } else {
            if ($kategori === 'penerimaan') {
                return $this->balasForm(false, 'Penerimaan dana bantuan dicatat di modul Penerimaan Dana, bukan sebagai transaksi kas manual — agar tidak tercatat dua kali di Buku Kas.');
            }
            if (in_array($kategori, ['pajak', 'sisa_dana'], true)) {
                return $this->balasForm(false, 'Setoran pajak dan pengembalian sisa dana dicatat di modul Bukti Setor & Pajak, bukan sebagai transaksi kas manual — agar tidak tercatat dua kali di Buku Kas.');
            }
            if (! in_array($kategori, ['lainnya', 'koreksi'], true)) {
                $kategori = 'lainnya';
            }
        }
        $koreksiRef = null;
        if ($kategori === 'koreksi') {
            $koreksiRef = trim((string) $r->getPost('koreksi_ref'));
            if ($koreksiRef === '') {
                return $this->balasForm(false, 'Koreksi wajib memilih transaksi asal di bulan tertutup yang dikoreksi.');
            }
            $asal = null;
            foreach ($this->gabungBukuKas() as $e) {
                if (($e['tanggal'] ?? '') . '|' . $e['sumber'] . '|' . (int) $e['ref_id'] === $koreksiRef) {
                    $asal = $e;
                    break;
                }
            }
            if ($asal === null) {
                return $this->balasForm(false, 'Transaksi asal koreksi tidak ditemukan di buku.');
            }
            $tertutup = $this->petaTutupBuku();
            $ymAsal = substr((string) $asal['tanggal'], 0, 7);
            $bulanAsal = (int) substr($ymAsal, 5, 2);
            if (! isset($tertutup[$bulanAsal]) || sprintf('%04d-%02d', (int) $tertutup[$bulanAsal]['tahun'], $bulanAsal) !== $ymAsal) {
                return $this->balasForm(false, 'Transaksi asal koreksi harus berada di bulan yang sudah ditutup; transaksi bulan terbuka dikoreksi langsung di modulnya.');
            }
            // Arah jurnal balik ditentukan server: lawan dari transaksi asal.
            $jenis = ((float) $asal['masuk'] > 0) ? 'keluar' : 'masuk';
            // Akhiran rujukan hanya ditambah bila belum ada (uraian baris
            // koreksi yang sedang diubah sudah memuatnya).
            if (! str_contains($uraian, '(koreksi atas transaksi')) {
                $uraian .= ' (koreksi atas transaksi ' . tgl($asal['tanggal']) . ' — ' . $asal['uraian'] . ')';
            }
        }
        if ($uraian === '' || $jumlah <= 0 || ! $r->getPost('tanggal')) {
            return $this->balasForm(false, 'Tanggal, uraian, dan jumlah wajib diisi.');
        }
        $tglBaru = (string) $r->getPost('tanggal');
        if ($g = $this->galatBulanTertutup($tglBaru)) {
            return $this->balasForm(false, $g);
        }
        // Kenaikan pengeluaran melewati sisa pagu = peringatan, bukan
        // blokir (sama seperti pencatatan baru).
        $peringatan = '';
        $keluarLama = (string) $lama['jenis'] === 'keluar' ? (float) $lama['jumlah'] : 0.0;
        $keluarBaru = $jenis === 'keluar' ? $jumlah : 0.0;
        if ($keluarBaru > $keluarLama) {
            [$boleh, $sisaPagu, $anggaran] = $this->cekPagu($keluarBaru - $keluarLama);
            if (! $boleh) {
                $peringatan = ' Perhatian: pengeluaran ini melewati sisa pagu anggaran (' . $this->rp(max(0, $sisaPagu)) . ' dari total ' . $this->rp($anggaran) . ').';
            }
        }
        $db = $this->db();
        $db->transBegin();
        $db->table('kas_transaksi')->where(['id' => $id, 'sekolah_id' => $this->sid()])->update([
            'tanggal' => $tglBaru,
            'uraian' => $uraian,
            'kategori' => $kategori,
            'kanal' => $kanal,
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'koreksi_ref' => $koreksiRef,
            'keterangan' => trim((string) $r->getPost('keterangan')) ?: null,
            'updated_at' => waktuDb(),
        ]);
        // Saldo kanal terdampak (lama dan/atau baru) tidak boleh minus
        // pada tanggal mana pun sesudah perubahan.
        $dari = min((string) $lama['tanggal'], $tglBaru);
        foreach (array_unique([(string) $lama['kanal'], $kanal]) as $k) {
            if ($g = $this->galatSaldoKanalSesudahUbah($k, $dari)) {
                $db->transRollback();
                return $this->balasForm(false, $g);
            }
        }
        $db->transCommit();
        $this->catatAudit('kas', $id, 'ubah', 'Transaksi kas manual diubah: ' . $uraian . ' ' . $this->rp($jumlah));
        return $this->balasForm(true, 'Transaksi kas diubah.' . $peringatan);
    }

    /**
     * Tarik Tunai dari Bank (formulir khusus di Buku Kas): satu kali
     * simpan menulis kedua sisi pindah dana antar kanal secara atomik
     * (bank keluar + tunai masuk, jumlah & tanggal sama) — menggantikan
     * pencatatan dua transaksi manual yang rawan salah arah. Penjaga
     * sama seperti transaksi manual: bendahara, Bulan Terbuka, dan
     * saldo bank tidak minus sesudah penarikan (diperiksa ulang di
     * dalam transaksi; gagal = dibatalkan). Kedua baris hasilnya tetap
     * transaksi manual biasa (bisa diubah/dihapus lewat mekanisme ada).
     */
    public function tarikTunai()
    {
        if ($d = $this->penjagaPeran(['bendahara'])) {
            return $d;
        }
        $r = $this->request;
        $tanggal = (string) $r->getPost('tanggal');
        $jumlah = uangIndo($r->getPost('jumlah'));
        if ($tanggal === '' || $jumlah <= 0) {
            return $this->balasForm(false, 'Tanggal dan jumlah tarik tunai wajib diisi.');
        }
        if ($g = $this->galatBulanTertutup($tanggal)) {
            return $this->balasForm(false, $g);
        }
        // Saldo bank tidak boleh minus pada tanggal penarikan maupun sesudahnya.
        if ($g = $this->galatSaldoMinus('bank', $tanggal, $jumlah)) {
            return $this->balasForm(false, $g);
        }
        $db = $this->db();
        $db->transBegin();
        $this->tulisTarikTunai($tanggal, $jumlah, trim((string) $r->getPost('keterangan')) ?: null);
        if ($g = $this->galatSaldoKanalSesudahUbah('bank', $tanggal)) {
            $db->transRollback();
            return $this->balasForm(false, $g);
        }
        $db->transCommit();
        return $this->balasForm(true, 'Tarik tunai ' . $this->rp($jumlah) . ' dicatat: bank keluar dan tunai masuk pada ' . tgl($tanggal) . '.');
    }

    public function hapus($id)
    {
        if ($d = $this->penjagaPeran(['bendahara'])) {
            return $d;
        }
        $row = $this->db()->table('kas_transaksi')->where(['id' => (int) $id, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
        // Baris penerimaan dana milik modul Penerimaan Dana — dihapus di sana.
        if ($row && ($row['kategori'] ?? '') === 'penerimaan') {
            return redirect()->to('/buku-kas')->with('galat', 'Penerimaan dana dikelola di modul Penerimaan Dana — hapus baris ini dari modul tersebut.');
        }
        if ($row && ($g = $this->galatBulanTertutup($row['tanggal']))) {
            return redirect()->to('/buku-kas')->with('galat', $g);
        }
        $this->hapusLunak('kas_transaksi', ['id' => (int) $id, 'sekolah_id' => $this->sid()]);
        $this->catatAudit('kas', (int) $id, 'hapus', 'Transaksi kas manual dihapus.');
        return redirect()->to('/buku-kas')->with('sukses', 'Transaksi kas dihapus dari buku.');
    }

    public function hapusMassal()
    {
        if ($d = $this->penjagaPeran(['bendahara'])) {
            return $d;
        }
        $n = 0;
        $terkunci = 0;
        $milikPenerimaan = 0;
        foreach ($this->idsTerpilih() as $id) {
            $row = $this->db()->table('kas_transaksi')->where(['id' => $id, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
            if ($row) {
                // Baris penerimaan dana milik modul Penerimaan Dana.
                if (($row['kategori'] ?? '') === 'penerimaan') {
                    $milikPenerimaan++;
                    continue;
                }
                if ($this->galatBulanTertutup($row['tanggal'])) {
                    $terkunci++;
                    continue;
                }
                $this->hapusLunak('kas_transaksi', ['id' => $id, 'sekolah_id' => $this->sid()]);
                $n++;
            }
        }
        if ($n > 0) {
            $this->catatAudit('kas', null, 'hapus-massal', $n . ' transaksi kas manual dihapus.');
        }
        $pesan = $n > 0 ? $n . ' transaksi kas terpilih dihapus dari buku.' : 'Tidak ada transaksi yang diproses.';
        if ($terkunci > 0) {
            $pesan .= ' ' . $terkunci . ' transaksi dilewati karena bukunya sudah ditutup.';
        }
        if ($milikPenerimaan > 0) {
            $pesan .= ' ' . $milikPenerimaan . ' baris penerimaan dana dilewati — dikelola di modul Penerimaan Dana.';
        }
        return redirect()->to('/buku-kas')->with($n > 0 ? 'sukses' : 'galat', $pesan);
    }

    public function kosongkan()
    {
        if ($d = $this->penjagaPeran([])) {
            return $d;
        }
        $this->catatAudit('kas', null, 'kosongkan', 'Modul dikosongkan oleh admin.');
        // Baris penerimaan dana milik modul Penerimaan Dana (punya
        // Kosongkan sendiri) — tidak ikut dikosongkan dari sini.
        $rows = $this->db()->table('kas_transaksi')->select('id, tanggal')
            ->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])
            ->where('kategori !=', 'penerimaan')->get()->getResultArray();
        $n = 0;
        $terkunci = 0;
        foreach ($rows as $row) {
            if ($this->galatBulanTertutup($row['tanggal'])) {
                $terkunci++;
                continue;
            }
            $this->hapusLunak('kas_transaksi', ['id' => (int) $row['id'], 'sekolah_id' => $this->sid()]);
            $n++;
        }
        $pesan = 'Transaksi kas manual dikosongkan: ' . $n . ' transaksi dihapus. Baris buku yang berasal dari jurnal pembayaran, upah, bukti setor, dan penerimaan dana tidak ikut terhapus karena sumbernya di modul masing-masing.';
        if ($terkunci > 0) {
            $pesan .= ' ' . $terkunci . ' transaksi bulan tertutup tidak ikut terhapus.';
        }
        return redirect()->to('/buku-kas')->with('sukses', $pesan);
    }

    /**
     * Tutup Buku bulan terbuka (berurutan Januari–Desember): saldo akhir
     * dibekukan di tabel tutup_buku dan menjadi saldo awal bulan
     * berikutnya; pencatatan berikutnya langsung masuk bulan n+1.
     */
    public function tutupBuku()
    {
        if ($d = $this->penjagaPeran(['bendahara'])) {
            return $d;
        }
        $bt = $this->bulanTerbuka();
        if ($bt === null) {
            return redirect()->to('/buku-kas')->with('galat', 'Semua bulan tahun anggaran ini sudah ditutup.');
        }
        // Daftar periksa rekonsiliasi (pola ARKAS): bendahara menyatakan
        // saldo rekening koran bank, kas fisik hasil opname, serta bunga
        // & biaya bank bulan ini (0 bila tidak ada) sebelum buku ditutup.
        $r = $this->request;
        if ($r->getPost('saldo_koran') === null || $r->getPost('kas_fisik') === null
            || $r->getPost('bunga_bank') === null || $r->getPost('biaya_bank') === null) {
            return redirect()->to('/buku-kas')->with('galat', 'Daftar periksa tutup buku wajib diisi: saldo rekening koran bank, kas fisik hasil opname, bunga bank, dan biaya bank (isi 0 bila tidak ada).');
        }
        $angka = static fn ($v) => uangIndo($v);
        $saldoKoran = $angka($r->getPost('saldo_koran'));
        $kasFisik = $angka($r->getPost('kas_fisik'));
        $bunga = $angka($r->getPost('bunga_bank'));
        $biaya = $angka($r->getPost('biaya_bank'));
        // Pajak bunga bank (dipungut bank atas bunga): opsional — tidak
        // diisi/nol berarti dilewati dan tutup buku tetap berjalan.
        $pajakBunga = $angka($r->getPost('pajak_bunga'));
        $penjelasan = trim((string) $r->getPost('penjelasan_rekon')) ?: null;
        $now0 = waktuDb();
        $tglAkhirBulan = date('Y-m-t', strtotime($bt['ym'] . '-01'));
        // Bunga/biaya yang dinyatakan dicatat sebagai transaksi kas
        // otomatis bila belum tercatat bulan ini (pola ARKAS).
        $sudahAda = fn (string $kat) => (int) $this->db()->query(
            'SELECT COUNT(*) j FROM kas_transaksi WHERE sekolah_id = ? AND kategori = ? AND is_deleted = 0 AND tanggal LIKE ?',
            [$this->sid(), $kat, $bt['ym'] . '%']
        )->getRow()->j > 0;
        if ($bunga > 0 && ! $sudahAda('bunga_bank')) {
            $this->db()->table('kas_transaksi')->insert([
                'sekolah_id' => $this->sid(), 'tanggal' => $tglAkhirBulan,
                'uraian' => 'Bunga bank ' . $bt['label'], 'kategori' => 'bunga_bank', 'tahap' => null,
                'kanal' => 'bank', 'jenis' => 'masuk', 'jumlah' => $bunga,
                'keterangan' => 'Dicatat otomatis dari daftar periksa tutup buku.',
                'created_at' => $now0, 'updated_at' => $now0,
            ]);
        }
        if ($biaya > 0 && ! $sudahAda('biaya_bank')) {
            $this->db()->table('kas_transaksi')->insert([
                'sekolah_id' => $this->sid(), 'tanggal' => $tglAkhirBulan,
                'uraian' => 'Biaya bank ' . $bt['label'], 'kategori' => 'biaya_bank', 'tahap' => null,
                'kanal' => 'bank', 'jenis' => 'keluar', 'jumlah' => $biaya,
                'keterangan' => 'Dicatat otomatis dari daftar periksa tutup buku.',
                'created_at' => $now0, 'updated_at' => $now0,
            ]);
        }
        // Pajak bunga bank dicatat otomatis sebagai Penerimaan kanal
        // bank (tampil di Buku Bank + BKU, dan di Buku Pajak sebagai
        // pajak terpungut) bertanggal akhir bulan yang ditutup —
        // keputusan Wilda 30 Nov 2026. Jumlahnya dari isian panel
        // Tutup Buku (sesuai rekening koran), tidak dihitung aplikasi.
        if ($pajakBunga > 0 && ! $sudahAda('pajak_bunga')) {
            $this->db()->table('kas_transaksi')->insert([
                'sekolah_id' => $this->sid(), 'tanggal' => $tglAkhirBulan,
                'uraian' => 'Pajak bunga bank ' . $bt['label'], 'kategori' => 'pajak_bunga', 'tahap' => null,
                'kanal' => 'bank', 'jenis' => 'masuk', 'jumlah' => $pajakBunga,
                'keterangan' => 'Dicatat otomatis dari daftar periksa tutup buku.',
                'created_at' => $now0, 'updated_at' => $now0,
            ]);
        }
        [$saldoAwal, $baris, $saldoAkhir] = $this->susunBulan('bku', $bt['ym']);
        [, , $saldoBankAkhir] = $this->susunBulan('bank', $bt['ym']);
        [, , $saldoTunaiAkhir] = $this->susunBulan('tunai', $bt['ym']);
        $selisihBank = $saldoKoran - $saldoBankAkhir;
        $selisihTunai = $kasFisik - $saldoTunaiAkhir;
        // Saldo awal mengikuti saldo akhir beku bulan sebelumnya bila ada.
        $tertutup = $this->petaTutupBuku();
        if (isset($tertutup[$bt['bulan'] - 1])) {
            $saldoAwal = (float) $tertutup[$bt['bulan'] - 1]['saldo_akhir'];
            $saldoAkhir = $saldoAwal
                + array_sum(array_column($baris, 'masuk'))
                - array_sum(array_column($baris, 'keluar'));
        }
        $now = waktuDb();
        $this->db()->table('tutup_buku')->insert([
            'sekolah_id' => $this->sid(),
            'tahun' => $bt['tahun'], 'bulan' => $bt['bulan'],
            'saldo_awal' => $saldoAwal,
            'total_masuk' => array_sum(array_column($baris, 'masuk')),
            'total_keluar' => array_sum(array_column($baris, 'keluar')),
            'saldo_akhir' => $saldoAkhir,
            'jumlah_baris' => count($baris),
            'saldo_koran' => $saldoKoran, 'kas_fisik' => $kasFisik,
            'bunga_bank' => $bunga, 'biaya_bank' => $biaya,
            'selisih_bank' => $selisihBank, 'selisih_tunai' => $selisihTunai,
            'penjelasan_rekon' => $penjelasan,
            'ditutup_oleh' => $this->pengguna['username'] ?? null,
            'ditutup_pada' => $now,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $idTutup = (int) $this->db()->insertID();
        // Bekukan baris bulan ini sebagai snapshot bernomor bukti urut
        // per bulan (tahap 2 rancang ulang keuangan): cetakan bulan
        // tertutup sesudah ini membaca snapshot, bukan data hidup.
        $nomor = 0;
        foreach ($baris as $e) {
            $nomor++;
            $this->db()->table('tutup_buku_baris')->insert([
                'tutup_buku_id' => $idTutup, 'sekolah_id' => $this->sid(),
                'nomor' => $nomor, 'tanggal' => $e['tanggal'] ?? null,
                'uraian' => $e['uraian'], 'masuk' => (float) $e['masuk'], 'keluar' => (float) $e['keluar'],
                'saldo' => (float) $e['saldo'], 'kanal' => $e['kanal'] ?? 'bank',
                'sumber' => $e['sumber'] ?? 'manual', 'ref_id' => (int) ($e['ref_id'] ?? 0),
                'kategori' => $e['kategori'] ?? null,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        $this->selaraskanBulanBekerja();
        $this->catatAudit('tutup_buku', $idTutup, 'tutup', 'Buku ' . $bt['label'] . ' ditutup; saldo akhir ' . $this->rp($saldoAkhir) . '.');
        $berikut = $this->bulanTerbuka();
        $catatanRekon = '';
        if (abs($selisihBank) > 0.005 || abs($selisihTunai) > 0.005) {
            $catatanRekon = ' Rekonsiliasi: selisih bank ' . $this->rp($selisihBank) . ', selisih tunai ' . $this->rp($selisihTunai) . ' (tersimpan di catatan tutup buku).';
        }
        return redirect()->to('/buku-kas')->with('sukses', 'Buku ' . $bt['label'] . ' ditutup dengan saldo akhir ' . $this->rp($saldoAkhir) . '.' . $catatanRekon
            . ($berikut ? ' Pencatatan berikutnya masuk ' . $berikut['label'] . '.' : ' Seluruh bulan tahun ini sudah tertutup.'));
    }

    /**
     * Buka kembali buku yang sudah ditutup (admin saja, wajib alasan):
     * bulan itu dan bulan-bulan sesudahnya dalam tahun yang sama kembali
     * terbuka dan harus ditutup ulang berurutan.
     */
    public function bukaKembali($id)
    {
        if ($d = $this->penjagaPeran([])) {
            return $d;
        }
        $alasan = trim((string) $this->request->getPost('alasan'));
        if ($alasan === '') {
            return redirect()->to('/buku-kas')->with('galat', 'Alasan membuka kembali buku wajib diisi.');
        }
        $row = $this->db()->table('tutup_buku')->where(['id' => (int) $id, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getRowArray();
        if (! $row) {
            return redirect()->to('/buku-kas')->with('galat', 'Catatan tutup buku tidak ditemukan.');
        }
        $now = waktuDb();
        // Snapshot bulan yang dibuka kembali ikut dibatalkan agar buku
        // kembali dibaca dari data hidup.
        $idBatal = array_column($this->db()->table('tutup_buku')
            ->select('id')
            ->where(['sekolah_id' => $this->sid(), 'tahun' => (int) $row['tahun'], 'is_deleted' => 0])
            ->where('bulan >=', (int) $row['bulan'])->get()->getResultArray(), 'id');
        if ($idBatal !== []) {
            $this->db()->table('tutup_buku_baris')->whereIn('tutup_buku_id', $idBatal)
                ->update(['is_deleted' => 1, 'deleted_at' => $now, 'updated_at' => $now]);
        }
        $this->db()->table('tutup_buku')
            ->where(['sekolah_id' => $this->sid(), 'tahun' => (int) $row['tahun'], 'is_deleted' => 0])
            ->where('bulan >=', (int) $row['bulan'])
            ->update([
                'dibuka_kembali_oleh' => $this->pengguna['username'] ?? null,
                'dibuka_kembali_pada' => $now,
                'alasan_buka_kembali' => $alasan,
                'is_deleted' => 1, 'deleted_at' => $now, 'updated_at' => $now,
            ]);
        $this->selaraskanBulanBekerja();
        $label = $this->namaBulan((int) $row['bulan']) . ' ' . (int) $row['tahun'];
        $this->catatAudit('tutup_buku', (int) $id, 'buka-kembali', 'Buku ' . $label . ' dibuka kembali. Alasan: ' . $alasan);
        return redirect()->to('/buku-kas')->with('sukses', 'Buku ' . $label . ' dibuka kembali; tutup ulang berurutan sesudah koreksi selesai.');
    }

    /** Rute lama SPJ Bulanan: redirect ke tab SPJ di Buku Kas. */
    public function spj()
    {
        $bulan = (string) ($this->request->getGet('bulan') ?? '');
        return redirect()->to('buku-kas?buku=spj' . (preg_match('/^\d{4}-\d{2}$/', $bulan) ? '&bulan=' . $bulan : ''));
    }

    /**
     * Tab SPJ Bulanan (tahap 3 rancang ulang keuangan): daftar bukti per
     * bulan tertutup dari snapshot beku, dengan rujukan ke dokumen asal
     * tiap transaksi. Bulan tertutup tanpa snapshot (ditutup sebelum
     * snapshot diterapkan) ditandai belum lengkap.
     */
    private function tabSpj()
    {
        $bulan = (string) ($this->request->getGet('bulan') ?? '');
        $tertutup = $this->petaTutupBuku();
        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            // Bawaan bulan tertutup terakhir; belum ada yang tertutup =
            // kosong (keadaan kosong berpanduan), bukan bulan kalender.
            $bulan = $tertutup !== [] ? sprintf('%04d-%02d', (int) end($tertutup)['tahun'], (int) array_key_last($tertutup)) : '';
        }
        $snap = $bulan !== '' ? $this->snapshotBulan($bulan) : null;
        [$thn, $bln] = $bulan !== '' ? array_map('intval', explode('-', $bulan)) : [0, 0];
        $tutup = $tertutup[$bln] ?? null;
        if ($tutup !== null && (int) $tutup['tahun'] !== $thn) {
            $tutup = null;
        }
        return $this->tampil('bukukas/spj', [
            'bulan' => $bulan, 'daftar_tutup' => $tertutup,
            'tutup' => $tutup, 'baris' => $snap['baris'] ?? [],
            'snapshot_ada' => $snap !== null,
            // KPI ringkas tab SPJ dari catatan tutup + snapshot beku
            // yang sama dengan daftar buktinya (tidak dihitung ulang
            // dari data hidup).
            'kpi_spj' => $tutup === null ? null : [
                'saldo_awal' => (float) $tutup['saldo_awal'],
                'masuk' => (float) $tutup['total_masuk'],
                'keluar' => (float) $tutup['total_keluar'],
                'saldo_akhir' => (float) $tutup['saldo_akhir'],
                'jumlah_bukti' => count($snap['baris'] ?? []),
            ],
        ], 'SPJ Bulanan — Aplikasi PBJ Sekolah');
    }

    /**
     * Rincian barang yang dibeli untuk baris pembayaran invoice pada
     * cetakan buku kas (keputusan Wilda 1 Des 2026): baris spk_detail
     * dari SPK milik invoice yang dibayar, dipetakan per nomor urut
     * invoice (ref_id baris buku sumber 'invoice' — juga tersimpan di
     * snapshot tutup_buku_baris, sehingga bulan tertutup ikut tampil
     * selama invoice/SPK/rinciannya masih ada). Murni keterangan pada
     * uraian cetakan: jumlah terhitung tetap baris jurnal pembayaran.
     * Pembayaran sebagian tetap menampilkan rincian SPK apa adanya.
     */
    private function rincianBelanjaInvoice(array $baris): array
    {
        $urut = [];
        foreach ($baris as $e) {
            if (($e['sumber'] ?? '') === 'invoice' && (float) ($e['keluar'] ?? 0) > 0) {
                $urut[] = (int) $e['ref_id'];
            }
        }
        // Query rincian per invoice adalah helper bersama
        // BaseController::rincianBelanjaPerInvoice() (satu sumber untuk
        // cetakan ini, tooltip Jurnal Pembayaran, dan keterangan
        // bawaan Catat Bayar).
        return $this->rincianBelanjaPerInvoice($urut);
    }

    /**
     * Rincian pembayaran upah untuk baris pembayaran upah pada
     * cetakan buku kas (keputusan Wilda 1 Des 2026): baris upah_bayar
     * anggota transaksi itu, dipetakan per kunci transaksi (grup_id
     * ?? id — ref_id baris buku sumber 'upah', juga tersimpan di
     * snapshot tutup_buku_baris, sehingga bulan tertutup ikut tampil
     * selama baris upahnya masih ada). Murni keterangan pada uraian
     * cetakan: jumlah terhitung tetap baris jurnal pembayaran
     * (netto sesudah PPh 21); sub-jumlah adalah bruto OH × tarif.
     */
    private function rincianUpahBayar(array $baris): array
    {
        $kunci = [];
        foreach ($baris as $e) {
            if (($e['sumber'] ?? '') === 'upah' && (float) ($e['keluar'] ?? 0) > 0) {
                $kunci[] = (int) $e['ref_id'];
            }
        }
        $kunci = array_values(array_unique(array_filter($kunci, static fn ($u) => $u > 0)));
        if ($kunci === []) {
            return [];
        }
        $daftar = implode(',', $kunci);
        $peta = [];
        foreach ($this->db()->query(
            'SELECT id, grup_id, jenis_tenaga, orang_hari, tarif, orang_hari * tarif AS total
             FROM upah_bayar
             WHERE sekolah_id = ? AND is_deleted = 0 AND (grup_id IN (' . $daftar . ') OR id IN (' . $daftar . '))
             ORDER BY id',
            [$this->sid()]
        )->getResultArray() as $r) {
            $k = ! empty($r['grup_id']) ? (int) $r['grup_id'] : (int) $r['id'];
            $peta[$k][] = [
                'jenis' => (string) ($r['jenis_tenaga'] ?? ''),
                'orang_hari' => (float) $r['orang_hari'], 'tarif' => (float) $r['tarif'], 'total' => (float) $r['total'],
            ];
        }
        return $peta;
    }

    public function cetak()
    {
        $buku = (string) ($this->request->getGet('buku') ?? 'bku');
        if (! in_array($buku, ['bku', 'bank', 'tunai', 'pajak'], true)) {
            $buku = 'bku';
        }
        $bulan = (string) ($this->request->getGet('bulan') ?? '');
        if (! preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            // Bawaan: Bulan Terbuka (bulan terkecil yang belum ditutup).
            $bulan = $this->bulanTerbuka()['ym'] ?? date('Y-m');
        }
        [$saldoAwal, $baris, $saldoAkhir] = $this->susunBulan($buku, $bulan);
        // Catatan tutup buku (termasuk rekonsiliasi) untuk bulan tertutup.
        [$thn, $bln] = array_map('intval', explode('-', $bulan));
        $tutup = $this->db()->tableExists('tutup_buku')
            ? $this->db()->table('tutup_buku')->where(['sekolah_id' => $this->sid(), 'tahun' => $thn, 'bulan' => $bln, 'is_deleted' => 0])->get()->getRowArray()
            : null;
        // Persiapan cetakan selaras format resmi 4.1/4.2/4.3 (1 Des 2026):
        // total mutasi bulan, label Jenis Biaya per baris (kolom resmi
        // sisi pengeluaran BKU), judul resmi per buku, dan — khusus BKU
        // bulan tertutup — saldo bank + kas tunai akhir bulan untuk
        // pernyataan penutupan resmi. Angka buku tidak berubah.
        $baris = array_map(fn ($e) => $e + ['jenis_biaya' => $this->jenisBiaya($e)], $baris);
        // Rincian barang yang dibeli pada baris pembayaran invoice
        // (keterangan uraian cetakan; angka terhitung tidak berubah).
        // Rincian SELALU tampil — termasuk untuk baris berketerangan
        // manual (koreksi Wilda 1 Des 2026: yang diganti uraian
        // manual hanyalah uraiannya, bukan rincian barangnya).
        $rincianBelanja = $this->rincianBelanjaInvoice($baris);
        if ($rincianBelanja !== []) {
            $baris = array_map(static fn ($e) => $e + ['rincian_belanja' => ($e['sumber'] ?? '') === 'invoice' ? ($rincianBelanja[(int) ($e['ref_id'] ?? 0)] ?? []) : []], $baris);
        }
        // Rincian pembayaran upah pada baris pembayaran upah
        // (keterangan uraian cetakan; angka terhitung tidak berubah).
        $rincianUpah = $this->rincianUpahBayar($baris);
        if ($rincianUpah !== []) {
            $baris = array_map(static fn ($e) => $e + ['rincian_upah' => ($e['sumber'] ?? '') === 'upah' ? ($rincianUpah[(int) ($e['ref_id'] ?? 0)] ?? []) : []], $baris);
        }
        $saldoBankAkhir = null;
        $saldoTunaiAkhir = null;
        if ($buku === 'bku' && $tutup !== null) {
            [, , $saldoBankAkhir] = $this->susunBulan('bank', $bulan);
            [, , $saldoTunaiAkhir] = $this->susunBulan('tunai', $bulan);
        }
        $idn = $this->sekolahAktif();
        $tglTutup = ! empty($tutup['ditutup_pada'])
            ? substr((string) $tutup['ditutup_pada'], 0, 10)
            : date('Y-m-t', strtotime($bulan . '-01'));
        return view('cetak/buku_kas', [
            'idn' => $idn, 'buku' => $buku,
            'judul_buku' => ['bku' => 'BUKU KAS UMUM', 'bank' => 'BUKU BANK (BB)', 'tunai' => 'BUKU PEMBANTU KAS TUNAI', 'pajak' => 'BUKU PAJAK'][$buku],
            'nama_buku' => $this->namaBuku($buku), 'bulan' => $bulan,
            'label_saldo_awal' => $this->labelSaldoAwal($buku, $bulan), 'tgl_saldo_awal' => $bulan . '-01',
            'saldo_awal' => $saldoAwal, 'baris' => $baris, 'saldo_akhir' => $saldoAkhir,
            'total_masuk' => array_sum(array_column($baris, 'masuk')),
            'total_keluar' => array_sum(array_column($baris, 'keluar')),
            'saldo_bank_akhir' => $saldoBankAkhir, 'saldo_tunai_akhir' => $saldoTunaiAkhir,
            'tgl_tutup' => $tglTutup,
            'tempat_ttd' => trim((string) ($idn['kabupaten'] ?? '')) ?: trim((string) ($idn['kecamatan'] ?? '')),
            'tutup' => $tutup,
        ]);
    }
}
