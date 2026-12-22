<?php

/**
 * The goal of this file is to allow developers a location
 * where they can overwrite core procedural functions and
 * replace them with their own. This file is loaded during
 * the bootstrap process and is called during the framework's
 * execution.
 *
 * This can be looked at as a `master helper` file that is
 * loaded early on, and may also contain additional functions
 * that you'd like to use throughout your entire application
 *
 * @see: https://codeigniter.com/user_guide/extending/common.html
 */

if (! function_exists('tgl')) {
    /**
     * Format tanggal untuk DITAMPILKAN ke pengguna: dd/mm/yyyy.
     * Penyimpanan di database tetap format baku (yyyy-mm-dd) — fungsi ini
     * hanya untuk lapisan tampil. Nilai kosong/tidak valid → $kosong.
     */
    function tgl($iso, string $kosong = '—'): string
    {
        if ($iso === null || $iso === '' || $iso === '0000-00-00') {
            return $kosong;
        }
        $t = strtotime((string) $iso);
        return $t === false ? (string) $iso : date('d/m/Y', $t);
    }
}

if (! function_exists('tglWaktu')) {
    /** Seperti tgl(), tetapi untuk datetime: dd/mm/yyyy HH:ii. */
    function tglWaktu($iso, string $kosong = '—'): string
    {
        if ($iso === null || $iso === '' || $iso === '0000-00-00' || $iso === '0000-00-00 00:00:00') {
            return $kosong;
        }
        $t = strtotime((string) $iso);
        return $t === false ? (string) $iso : date('d/m/Y H:i', $t);
    }
}

if (! function_exists('waktuDb')) {
    /**
     * Stempel waktu "sekarang" untuk DISIMPAN ke kolom datetime
     * database: 'Y-m-d H:i:s'. Ekstraksi murni dari date('Y-m-d H:i:s')
     * polos yang dulu tersebar di ±129 situs — jam yang dipakai tetap
     * jam lokal server (App.php tidak memasang date_default_timezone_set,
     * jadi perilaku tidak berubah). JANGAN diganti Time::now() atau
     * dipaksa UTC: itu menggeser semua stempel tersimpan. Namanya bukan
     * now() karena CI4 sudah memiliki fungsi global now().
     */
    function waktuDb(): string
    {
        return date('Y-m-d H:i:s');
    }
}

if (! function_exists('namaBulanIndo')) {
    /** Nama bulan bahasa Indonesia dari nomor bulan 1–12. */
    function namaBulanIndo(int $b): string
    {
        return [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][$b] ?? '';
    }
}

if (! function_exists('bulanTahun')) {
    /** "Mei 2026" dari string 'Y-m' atau tanggal ISO — nama bulan selalu bahasa Indonesia. */
    function bulanTahun($ym): string
    {
        $t = strtotime(substr((string) $ym, 0, 7) . '-01');
        return $t === false ? (string) $ym : namaBulanIndo((int) date('n', $t)) . ' ' . date('Y', $t);
    }
}

if (! function_exists('tglPanjang')) {
    /** Tanggal panjang bahasa Indonesia: "26 November 2026". */
    function tglPanjang($iso): string
    {
        $t = strtotime((string) $iso);
        return $t === false ? (string) $iso : (int) date('j', $t) . ' ' . namaBulanIndo((int) date('n', $t)) . ' ' . date('Y', $t);
    }
}

if (! function_exists('rekomendasiTanggalKeluar')) {
    /**
     * Rekomendasi tanggal keluar bahan di bulan yang sama dengan
     * tanggal masuknya (keputusan AMWAL 12 Des 2026). Acuan masuk =
     * BAST tertua yang stoknya masih tersisa menurut FIFO (total
     * keluar yang sudah tercatat menghabiskan BAST paling awal dulu,
     * konsisten alokasi pemenuhan Rencana Mingguan); bila stok habis
     * dipakai BAST masuk terakhir bahan itu. $masuk: daftar
     * ['tanggal' => 'Y-m-d', 'bast_urut' => ..., 'qty' => float].
     * Tanggal rekomendasi: hari ini bila masih di bulan masuk;
     * tanggal terakhir bulan masuk bila bulan itu sudah lewat;
     * tanggal masuk bila BAST-nya masih di masa depan. Rekomendasi
     * tidak mendahului catatan keluar terakhir bahan itu — bila
     * keluar terakhir sudah melewati bulan masuk, rekomendasi null
     * (mustahil) dan form hanya menampilkan peringatan, tanpa
     * memblokir simpan. Hasil null bila belum ada penerimaan BAST.
     */
    function rekomendasiTanggalKeluar(array $masuk, float $totalKeluar, ?string $keluarTerakhir, string $hariIni): ?array
    {
        $baris = [];
        foreach ($masuk as $m) {
            $tgl = substr((string) ($m['tanggal'] ?? ''), 0, 10);
            if (strtotime($tgl) !== false && (float) ($m['qty'] ?? 0) > 0) {
                $baris[] = ['tanggal' => $tgl, 'bast_urut' => $m['bast_urut'] ?? null,
                    'spk_nomor' => $m['spk_nomor'] ?? null, 'qty' => (float) $m['qty']];
            }
        }
        if ($baris === [] || strtotime($hariIni) === false) {
            return null;
        }
        usort($baris, static fn ($a, $b) => strcmp($a['tanggal'], $b['tanggal'])
            ?: ((int) $a['bast_urut'] <=> (int) $b['bast_urut']));
        $sisaKeluar = max(0.0, $totalKeluar);
        $acuan = null;
        foreach ($baris as $m) {
            if ($sisaKeluar < $m['qty'] - 0.0005) {
                $acuan = $m;
                break;
            }
            $sisaKeluar -= $m['qty'];
        }
        $acuan ??= $baris[count($baris) - 1];
        $bulanMasuk = substr($acuan['tanggal'], 0, 7);
        $akhirBulan = date('Y-m-t', strtotime($acuan['tanggal']));
        $terakhir = $keluarTerakhir !== null && strtotime($keluarTerakhir) !== false
            ? substr($keluarTerakhir, 0, 10) : null;
        $mustahil = $terakhir !== null && $terakhir > $akhirBulan;
        $rekomendasi = null;
        if (! $mustahil) {
            if (substr($hariIni, 0, 7) === $bulanMasuk) {
                $rekomendasi = max($hariIni, $acuan['tanggal']);
            } elseif ($hariIni < $bulanMasuk . '-01') {
                $rekomendasi = $acuan['tanggal'];
            } else {
                $rekomendasi = $akhirBulan;
            }
            if ($terakhir !== null && $terakhir > $rekomendasi) {
                $rekomendasi = $terakhir;
            }
        }
        return ['bast_urut' => $acuan['bast_urut'], 'spk_nomor' => $acuan['spk_nomor'] ?? null,
            'tanggal_masuk' => $acuan['tanggal'],
            'bulan_masuk' => $bulanMasuk, 'rekomendasi' => $rekomendasi, 'mustahil' => $mustahil];
    }
}

if (! function_exists('bulatQty')) {
    /**
     * Kuantitas bahan dibulatkan ke DUA desimal — ketelitian yang
     * sama dengan tampilan des2()/vol(...,2). Semua perbandingan
     * sisa/melebihi/negatif bahan WAJIB lewat bulatQty()/qtyLebih()/
     * qtyNegatif()/qtyNol() di bawah, bukan float mentah: kebutuhan
     * BOQ x koefisien menghasilkan 2,2500000001 yang tampil "2,25"
     * tetapi terbaca melebihi RAB 2,25 (panel Perlu Perhatian &
     * status Melebihi RAB palsu B048, 22 Des 2026). Yang tampil
     * sama tidak boleh diperingatkan; kelebihan nyata 0,01 tetap
     * terbaca melebihi.
     */
    function bulatQty($n): float
    {
        $r = round((float) $n, 2);
        return $r == 0.0 ? 0.0 : $r; // hindari -0.0
    }

    /** $a melebihi $b sesudah pembulatan tampilan 2 desimal. */
    function qtyLebih($a, $b): bool
    {
        return bulatQty((float) $a - (float) $b) > 0;
    }

    /** Sisa negatif sesudah pembulatan tampilan 2 desimal. */
    function qtyNegatif($n): bool
    {
        return bulatQty($n) < 0;
    }

    /** Nol sesudah pembulatan tampilan 2 desimal. */
    function qtyNol($n): bool
    {
        return bulatQty($n) == 0.0;
    }

    /**
     * Status Sisa Bahan dari Qty RAB vs Masuk SPK (satu definisi
     * untuk tab Sisa Bahan dan ekspor Excel-nya).
     */
    function statusSisaBahan($qtyRab, $masukSpk): string
    {
        $sisa = (float) $qtyRab - (float) $masukSpk;
        if (qtyNegatif($sisa)) {
            return 'Melebihi RAB';
        }
        if (qtyNol($qtyRab) && qtyNol($masukSpk)) {
            return 'Tidak ada kebutuhan';
        }
        if (qtyNol($sisa)) {
            return 'Sudah penuh';
        }
        return qtyLebih($masukSpk, 0) ? 'Sebagian' : 'Belum masuk SPK';
    }
}

if (! function_exists('peringatanPenjagaKeluar')) {
    /**
     * Penjaga sumber/peruntukan keluar bahan (keputusan AMWAL 13 Des
     * 2026: "tetap harus mengetahui sumber / peruntukan gedung supaya
     * tidak salah keluar"). Murni: mengembalikan daftar peringatan
     * merah untuk satu baris keluar; kosong = aman. $infoGedung =
     * ['butuh'=>, 'sisa'=>] kebutuhan bahan itu di gedung tujuan
     * (null bila bahan bukan kebutuhan gedung itu); $gedungNama null
     * berarti keluar non-gedung (gudang bersama) — peringatan hanya
     * bila qty melebihi stok atau sisa kebutuhan total semua gedung.
     * Peringatan TIDAK memblokir mutlak: simpan tetap boleh sesudah
     * konfirmasi eksplisit pengguna (server mencatat audit).
     */
    function peringatanPenjagaKeluar(float $qty, ?string $gedungNama, ?array $infoGedung, float $stok, float $sisaKebutuhanTotal, string $satuan = ''): array
    {
        $peringatan = [];
        $sat = trim($satuan) !== '' ? ' ' . trim($satuan) : '';
        if ($gedungNama !== null && trim($gedungNama) !== '') {
            if ($infoGedung === null || qtyNol($infoGedung['butuh'] ?? 0)) {
                $peringatan[] = 'Bahan ini BUKAN peruntukan ' . $gedungNama
                    . ' menurut kebutuhan BOQ/peruntukan SPK gedung itu — periksa lagi gedung tujuannya.';
            } elseif (qtyLebih($qty, $infoGedung['sisa'] ?? 0)) {
                $peringatan[] = 'Jumlah keluar ' . des2($qty) . $sat . ' melebihi sisa kebutuhan '
                    . $gedungNama . ' (' . des2(max(0.0, (float) $infoGedung['sisa'])) . $sat . ').';
            }
        } else {
            if (qtyLebih($qty, $stok)) {
                $peringatan[] = 'Jumlah keluar ' . des2($qty) . $sat
                    . ' melebihi stok tersedia ' . des2(max(0.0, $stok)) . $sat . '.';
            }
            if (qtyLebih($sisaKebutuhanTotal, 0) && qtyLebih($qty, $sisaKebutuhanTotal)) {
                $peringatan[] = 'Jumlah keluar ' . des2($qty) . $sat
                    . ' melebihi sisa kebutuhan total semua gedung ('
                    . des2($sisaKebutuhanTotal) . $sat . ').';
            }
        }
        return $peringatan;
    }
}

if (! function_exists('statusStokMenipis')) {
    /**
     * Lencana stok menipis tabel utama Buku Material (13 Des 2026):
     * sisa stok dibandingkan sisa kebutuhan semua gedung bahan itu
     * (jumlah sisa positif per gedung). Hasil null bila stok cukup;
     * ['tingkat'=>'kuning'|'merah','kurang'=>float] bila kurang —
     * merah bila stok habis tetapi kebutuhan tersisa masih ada.
     */
    function statusStokMenipis(float $sisaStok, float $sisaKebutuhanTotal): ?array
    {
        if (qtyNol($sisaKebutuhanTotal) || ! qtyLebih($sisaKebutuhanTotal, $sisaStok)) {
            return null;
        }
        return ['tingkat' => ! qtyLebih($sisaStok, 0) ? 'merah' : 'kuning',
            'kurang' => $sisaKebutuhanTotal - max(0.0, $sisaStok)];
    }
}

if (! function_exists('rekomendasiHargaValidasi')) {
    /**
     * Harga acuan disarankan Validasi Harga (Paket 3, 13 Des 2026).
     * Murni: kalkulasi komponen menang bila komponen ada dan hasilnya
     * > 0; selain itu harga pekerjaan terbanyak (seri: yang lebih
     * besar). Harga 0 TIDAK pernah jadi acuan selama ada harga > 0 —
     * menyamakan ke 0 hanya lewat pilihan manual berkonfirmasi
     * eksplisit. $harga = peta harga(string) => jumlah pekerjaan.
     * Hasil ['acuan'=>float, 'sumber'=>'kalkulasi'|'terbanyak'].
     */
    function rekomendasiHargaValidasi(array $harga, ?float $kalkulasi, int $komponen): array
    {
        if ($komponen > 0 && $kalkulasi !== null && $kalkulasi > 0) {
            return ['acuan' => round($kalkulasi, 2), 'sumber' => 'kalkulasi'];
        }
        $terbaik = 0.0;
        $terbanyak = -1;
        foreach ($harga as $h => $n) {
            $h = (float) $h;
            $n = (int) $n;
            if ($h <= 0) {
                continue;
            }
            if ($n > $terbanyak || ($n === $terbanyak && $h > $terbaik)) {
                $terbaik = $h;
                $terbanyak = $n;
            }
        }
        return ['acuan' => $terbaik, 'sumber' => 'terbanyak'];
    }
}

if (! function_exists('namaHariIndo')) {
    /** Nama hari bahasa Indonesia dari tanggal ISO: "Kamis". */
    function namaHariIndo($iso): string
    {
        $t = strtotime((string) $iso);
        if ($t === false) {
            return '';
        }
        return ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'][date('l', $t)] ?? '';
    }
}

if (! function_exists('ikonSvg')) {
    /**
     * Ikon SVG bersama (peta path 24x24) untuk seluruh tampilan —
     * padanan "komponen ikon" pola TALL: satu sumber, dipakai layout
     * dan view mana pun lewat ikonSvg('nama'). Nama tak dikenal → svg
     * kosong. Peta dipindah dari layout/main.php (2026-11-24) tanpa
     * mengubah satu path pun.
     */
    function ikonSvg(string $kunci): string
    {
        static $ikon = null;
        if ($ikon === null) {
    $ikon = [
      'grid'   => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
      'impor'  => '<path d="M12 16V4m0 0l-4 4m4-4l4 4"/><path d="M4 16v3a1 1 0 001 1h14a1 1 0 001-1v-3"/>',
      'gedung' => '<path d="M4 21V8l8-5 8 5v13"/><path d="M2 21h20M9 21v-6h6v6"/>',
      'kotak'  => '<path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5M12 13v8"/>',
      'spk'    => '<path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4M10 12h5M10 16h5"/>',
      'survei' => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>',
      'nego'   => '<path d="M8 7h13M8 12h13M8 17h13"/><circle cx="4" cy="7" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="17" r="1"/>',
      'dok'    => '<path d="M9 12h6M9 16h4"/><path d="M14 3H7v18h10V7l-3-4z"/><path d="M14 3v4h3"/>',
      'inv'    => '<path d="M6 3h12v18l-2-1.5L14 21l-2-1.5L10 21l-2-1.5L6 21V3z"/><path d="M9 8h6M9 12h6"/>',
      'jurnal' => '<path d="M4 19.5A2.5 2.5 0 016.5 17H20V3H6.5A2.5 2.5 0 004 5.5v14z"/><path d="M4 19.5A2.5 2.5 0 006.5 22H20v-5"/>',
      'upah'   => '<circle cx="12" cy="8" r="3.6"/><path d="M5 20c.8-3.2 3.6-5 7-5s6.2 1.8 7 5"/>',
      'mat'    => '<path d="M4 7c0-1.7 3.6-3 8-3s8 1.3 8 3-3.6 3-8 3-8-1.3-8-3z"/><path d="M4 7v10c0 1.7 3.6 3 8 3s8-1.3 8-3V7"/><path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>',
      'sisa'   => '<circle cx="12" cy="12" r="3.2"/><path d="M12 2.8v3M12 18.2v3M2.8 12h3M18.2 12h3M5.5 5.5l2.1 2.1M16.4 16.4l2.1 2.1M18.5 5.5l-2.1 2.1M7.6 16.4l-2.1 2.1"/>',
      'rencana'=> '<circle cx="9" cy="20" r="1.6"/><circle cx="17" cy="20" r="1.6"/><path d="M3 3h2l2.4 12h10.4l2.2-9H6"/>',
      'lpj'    => '<path d="M4 19V5m0 14h16"/><path d="M7 15c3-1 4-6 7-7 2-.7 3 1 5 0"/>',
      'gear'   => '<circle cx="12" cy="12" r="3.2"/><path d="M19.4 15a1.7 1.7 0 00.34 1.87l.06.06a2 2 0 11-2.83 2.83l-.06-.06A1.7 1.7 0 0015 19.4a1.7 1.7 0 00-1 1.55V21a2 2 0 11-4 0v-.09A1.7 1.7 0 009 19.4a1.7 1.7 0 00-1.87.34l-.06.06a2 2 0 11-2.83-2.83l.06-.06A1.7 1.7 0 004.6 15a1.7 1.7 0 00-1.55-1H3a2 2 0 110-4h.09A1.7 1.7 0 004.6 9a1.7 1.7 0 001-1.87l-.06-.06a2 2 0 112.83-2.83l.06.06A1.7 1.7 0 009 4.6a1.7 1.7 0 001-1.55V3a2 2 0 114 0v.09c0 .68.4 1.3 1 1.51.61.22 1.3.1 1.9-.34l.06-.06a2 2 0 112.83 2.83l-.06.06a1.7 1.7 0 00-.34 1.9V9c.24.6.86 1 1.51 1H21a2 2 0 110 4h-.09c-.65 0-1.27.4-1.51 1z" stroke-linejoin="round"/>',
      'sekolah'=> '<path d="M3 21h18M5 21V9l7-5 7 5v12"/><path d="M9 21v-5h6v5M12 4V2.5"/>',
      'user'   => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
      'users'  => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
      'keluar' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
      'bulan'  => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
      'matahari'=> '<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
      'panah'  => '<path d="m6 9 6 6 6-6"/>',
      'buku'   => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V4a2 2 0 0 0-2-2H6.5A2.5 2.5 0 0 0 4 4.5v15z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/>',
      'mata'   => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
      'mata-coret' => '<path d="M3 3l18 18"/><path d="M10.6 5.1A9.8 9.8 0 0112 5c6.5 0 10 7 10 7a17.6 17.6 0 01-2.9 3.7M6.6 6.9C3.6 8.7 2 12 2 12s3.5 7 10 7c1.5 0 2.9-.4 4.1-1"/><path d="M9.9 9.9a3 3 0 104.2 4.2"/>',
      'lup'    => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>',
      'gabung' => '<circle cx="6" cy="6" r="2.5"/><circle cx="6" cy="18" r="2.5"/><circle cx="18" cy="12" r="2.5"/><path d="M8 7l7.5 3.5M8 17l7.5-3.5"/>',
      'unduh'  => '<path d="M12 4v12m0 0l-4-4m4 4l4-4"/><path d="M4 17v2a1 1 0 001 1h14a1 1 0 001-1v-2"/>',
      'cetak'  => '<path d="M6 9V3h12v6"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="7"/>',
      'tambah' => '<path d="M12 5v14M5 12h14"/>',
      'putar'  => '<path d="M21 12a9 9 0 11-2.6-6.4"/><path d="M21 3v6h-6"/>',
      'larang' => '<circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/>',
      'pensil' => '<path d="M17 3a2.83 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/>',
      // Ikon aksi tombol (penyelarasan 13 Des 2026): semua tombol
      // aksi tepat satu ikon dari peta ini + label singkat.
      'simpan' => '<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8M7 3v5h8"/>',
      'hapus'  => '<path d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/>',
      'silang' => '<path d="M18 6 6 18M6 6l12 12"/>',
      'kembali'=> '<path d="M19 12H5m0 0 6-6m-6 6 6 6"/>',
      'unggah' => '<path d="M12 16V4m0 0-4 4m4-4 4 4"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/>',
      'centang'=> '<path d="M20 6 9 17l-5-5"/>',
      'uang'   => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.6"/><path d="M6 12h.01M18 12h.01"/>',
      'kalender'=> '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
      'salin'  => '<rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
      'bank'   => '<path d="M3 21h18M4 18h16M6 18v-7M10 18v-7M14 18v-7M18 18v-7"/><path d="M12 3l9 5H3z"/>',
      'masuk'  => '<path d="M12 3v10m0 0l-4-4m4 4l4-4"/><path d="M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/>',
      'keluar-uang' => '<path d="M12 13V3m0 0L8 7m4-4l4 4"/><path d="M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/>',
      'kunci'  => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
      'target' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.2"/>',
      'peringatan' => '<path d="M12 3 2.5 20h19z"/><path d="M12 9.5V14M12 17h.01"/>',
    ];
        }
        return '<svg viewBox="0 0 24 24">' . ($ikon[$kunci] ?? '') . '</svg>';
    }
}

if (! function_exists('ikonKpi')) {
    /**
     * Ikon kartu KPI: kotak tint 30px berisi ikonSvg() sesuai makna
     * kartu (22 Des 2026, permintaan AMWAL dari Register SPK).
     * Dipakai semua kartu .kpi/.kpi-kartu; CSS .kpi-ikon di app.css,
     * ikon ::before lama disembunyikan bila ikon eksplisit ada.
     */
    function ikonKpi(string $kunci): string
    {
        return '<span class="kpi-ikon" aria-hidden="true">' . ikonSvg($kunci) . '</span>';
    }
}

if (! function_exists('rp')) {
    /**
     * Format uang untuk DITAMPILKAN: '1.234.567' (ribuan '.', tanpa
     * desimal, TANPA awalan 'Rp' — keputusan Wilda 1 Des 2026).
     * Satu-satunya sumber format rupiah tampilan — menggantikan
     * closure $rp lokal yang dulu disalin di ±49 berkas view (2026-11-24).
     * View yang butuh varian lain (mis. null → '—') tetap mendefinisikan
     * formatter lokalnya sendiri. Label satuan kepala kolom seperti
     * '(Rp)'/'(Rp.)' bukan awalan nominal dan tidak lewat fungsi ini.
     */
    function rp($n): string
    {
        return number_format((float) $n, 0, ',', '.');
    }
}

if (! function_exists('persen')) {
    /**
     * Format persen untuk DITAMPILKAN: satu desimal, koma desimal
     * ('75,5') — TANPA tanda '%' (pemanggil menambahkannya bila perlu,
     * mis. nilai placeholder laporan memang tanpa '%').
     */
    function persen($n): string
    {
        return number_format((float) $n, 1, ',', '.');
    }
}

if (! function_exists('persenPerubahan')) {
    /**
     * Persen perubahan nilai terhadap dasarnya, TANPA tanda '%'.
     * Perubahan kecil yang membulat jadi '0,0' pada satu desimal
     * ditampilkan dua desimal ('0,01'), dan yang lebih kecil lagi
     * sebagai '<0,01' — supaya nilai bukan nol tidak terbaca
     * seolah tidak ada perubahan (audit Dashboard 12 Des 2026).
     */
    function persenPerubahan($nilai, $dasar): string
    {
        $dasar = (float) $dasar;
        if ($dasar <= 0) {
            return '0,0';
        }
        $p = abs((float) $nilai) / $dasar * 100;
        // Tanda ikut nilai: perubahan negatif tampil '−0,5', bukan
        // '0,5' di samping nominal bertanda minus (audit Dashboard
        // 22 Des 2026).
        $tanda = (float) $nilai < 0 ? '−' : ((float) $nilai > 0 ? '+' : '');
        if ($p >= 0.05) {
            return $tanda . persen($p);
        }
        if ($p >= 0.005) {
            return $tanda . number_format($p, 2, ',', '.');
        }
        return $p > 0 ? $tanda . '<0,01' : '0,0';
    }
}

if (! function_exists('des2')) {
    /**
     * Format kuantitas untuk DITAMPILKAN dengan TEPAT dua desimal,
     * koma desimal ('1.234,50', '3,00', '0,25'). Untuk volume,
     * orang-hari, dan bobot persen Kurva S yang memang tampil selalu
     * 2 desimal. BUKAN rupiah (pakai rp()) dan BUKAN format mesin;
     * jangan diganti vol() — vol() membuang nol ekor.
     */
    function des2($n): string
    {
        // Sisa -0,0000001 tampil '0,00', bukan '-0,00' (toleransi
        // desimal 22 Des 2026 — tampilan dan perbandingan sejalan).
        return number_format(bulatQty($n), 2, ',', '.');
    }
}

if (! function_exists('vol')) {
    /**
     * Format volume/jumlah pecahan untuk DITAMPILKAN: ribuan '.',
     * desimal ',', nol ekor dibuang ('1.234,5', '3', '0,25').
     * $des = jumlah desimal maksimum sebelum pemangkasan (bawaan 3,
     * mengikuti pola salinan terbanyak yang dulu tersebar di view
     * sebagai closure $fmtVol/$fmtQty/$angka lokal).
     */
    function vol($n, int $des = 3): string
    {
        $r = round((float) $n, $des);
        return rtrim(rtrim(number_format($r == 0.0 ? 0.0 : $r, $des, ',', '.'), '0'), ',');
    }
}

if (! function_exists('polos')) {
    /**
     * Format angka POLOS untuk nilai isian form / atribut value yang
     * dibaca ulang mesin: titik desimal, TANPA pemisah ribuan, nol ekor
     * dibuang ('1234.5', '3', '0.25'). $des = jumlah desimal maksimum
     * sebelum pemangkasan — samakan dengan pola lama situs pemanggil
     * (3 atau 4). SENGAJA terpisah dari vol()/des2(): vol() adalah
     * format tampilan Indonesia (koma desimal, titik ribuan) dan des2()
     * selalu tepat dua desimal; polos() untuk nilai yang diparsing
     * server sebagai desimal sederhana.
     */
    function polos($n, int $des = 3): string
    {
        return rtrim(rtrim(number_format((float) $n, $des, '.', ''), '0'), '.');
    }
}

if (! function_exists('angkaIndo')) {
    /**
     * Baca angka dari isian/teks berformat Indonesia DENGAN pemisah
     * ribuan: '1.500.000,50' → 1500000.5. Untuk tarif, harga satuan,
     * dan nilai uang berdesimal dari formulir.
     * PERHATIAN: titik selalu dianggap pemisah ribuan — '0.85' terbaca
     * 85. Untuk desimal bergaya mesin ('0.85' tetap 0.85) pakai
     * desimalIndo().
     */
    function angkaIndo($v): float
    {
        // Buang label mata uang/spasi ('Rp 200.000' -> '200.000');
        // tanda minus di depan dipertahankan.
        $s = preg_replace('/[^0-9.,-]/', '', (string) $v) ?? '';
        return (float) str_replace(['.', ','], ['', '.'], $s);
    }
}

if (! function_exists('desimalIndo')) {
    /**
     * Baca desimal sederhana: koma desimal menjadi titik ('0,85' →
     * 0.85) dan titik desimal bergaya mesin dibiarkan ('0.85' → 0.85).
     * Untuk koefisien, volume, dan persen — nilai yang tidak memakai
     * pemisah ribuan. Kebalikan angkaIndo() soal titik.
     */
    function desimalIndo($v): float
    {
        return (float) str_replace(',', '.', (string) $v);
    }
}

if (! function_exists('uangIndo')) {
    /**
     * Baca rupiah BULAT dari isian berformat Indonesia lewat
     * angkaIndo() lalu dibulatkan ('Rp 1.500.000' → 1500000,
     * '200.000,00' → 200000). Untuk jumlah pembayaran dari formulir
     * yang memang selalu bulat; sen di belakang koma dibulatkan,
     * bukan ikut terbaca sebagai digit ribuan.
     */
    function uangIndo($v): float
    {
        return round(angkaIndo($v));
    }
}

if (! function_exists('fmtSpk')) {
    /**
     * Nomor urut SPK untuk DITAMPILKAN: 3 digit berawalan nol ('001',
     * '002', …) — keputusan Wilda 1 Des 2026. Data tersimpan tetap
     * integer; nomor surat lengkap (422/SPK/001/tahun) tetap disusun
     * BaseController::nomorSurat() yang memang sudah 3 digit.
     */
    function fmtSpk($nomor): string
    {
        return str_pad((string) (int) $nomor, 3, '0', STR_PAD_LEFT);
    }
}

if (! function_exists('fmtInvoice')) {
    /**
     * Nomor urut invoice untuk DITAMPILKAN: 4 digit berawalan nol
     * diikuti tanggal invoice dalam kurung — '0001 (18/05/2026)'
     * (keputusan Wilda 1 Des 2026; tanggal dd/mm/yyyy sama tgl()/
     * pemilih tanggal, disamakan 13 Des 2026). Bila tanggal
     * tidak tersedia/kosong/tidak valid, tampil nomornya saja ('0001')
     * tanpa kurung kosong. Data tersimpan tetap integer.
     */
    function fmtInvoice($urut, $tgl = null): string
    {
        $no = str_pad((string) (int) $urut, 4, '0', STR_PAD_LEFT);
        if ($tgl === null || $tgl === '' || $tgl === '0000-00-00') {
            return $no;
        }
        $t = strtotime((string) $tgl);
        return $t === false ? $no : $no . ' (' . date('d/m/Y', $t) . ')';
    }
}

if (! function_exists('statusSpk')) {
    /**
     * Status SPK OTOMATIS (turunan, bukan isian manual): kolom
     * spk.status hanya menyimpan penanda 'Batal' — nilai lama
     * 'Aktif'/'Selesai' di kolom itu TIDAK dipercaya. Selain Batal,
     * status diturunkan dari hitungan invoice aktif yang disediakan
     * query pemanggil sebagai kunci inv_total, inv_belum_bayar, dan
     * inv_lunas (lihat BaseController::kolomStatusSpk()):
     * - inv_total = 0                       -> 'Aktif'
     * - ada invoice belum lunas berjurnal   -> 'Menunggu Bayar'
     *   (inv_belum_bayar > 0; invoice 'Sudah Bayar' tanpa jurnal
     *   pembayaran aktif ikut terhitung belum lunas)
     * - semua invoice lunas berjurnal       -> 'Selesai'
     *   (status invoice 'Sudah Bayar' DAN punya jurnal aktif)
     * Pembatalan/pengaktifan kembali hanya lewat tombol khusus
     * Spk::batalkan()/aktifkan() (ketua/kepsek/admin, tercatat audit).
     */
    function statusSpk(array $s): string
    {
        if (($s['status'] ?? null) === 'Batal') {
            return 'Batal';
        }
        $total = (int) ($s['inv_total'] ?? 0);
        if ($total <= 0) {
            return 'Aktif';
        }
        if ((int) ($s['inv_belum_bayar'] ?? 0) > 0) {
            return 'Menunggu Bayar';
        }
        return (int) ($s['inv_lunas'] ?? 0) >= $total ? 'Selesai' : 'Menunggu Bayar';
    }
}

if (! function_exists('daftarTahapRantaiSpk')) {
    /** Daftar tahap rantai dokumen SPK (kunci => label chip saring). */
    function daftarTahapRantaiSpk(): array
    {
        return [
            'belum-bap'     => 'Belum BAP',
            'belum-bast'    => 'Belum BAST',
            'belum-invoice' => 'Belum Invoice',
            'belum-bayar'   => 'Belum Bayar',
            'selesai'       => 'Selesai',
            'batal'         => 'Batal',
        ];
    }
}

if (! function_exists('tahapRantaiSpk')) {
    /**
     * Tahap kini rantai SPK -> BAP -> BAST -> Invoice -> Jurnal dari
     * hitungan query pemanggil: jumlah (rincian), terbap, bast_jml,
     * bap_belum_bast, inv_total, inv_belum_bayar (+ status penanda
     * Batal). Tahap = bolongan PERTAMA rantai, jadi invoice yang
     * sudah terbayar tetapi BAP-nya belum mencakup semua rincian
     * tetap 'Belum BAP' (bukan Selesai) — sama seperti stepper
     * Detail SPK. Mengembalikan ['kunci' => ..., 'label' => ...].
     */
    function tahapRantaiSpk(array $s): array
    {
        $daftar = daftarTahapRantaiSpk();
        if (($s['status'] ?? null) === 'Batal') {
            $kunci = 'batal';
        } elseif ((int) ($s['jumlah'] ?? 0) === 0 || (int) ($s['terbap'] ?? 0) < (int) ($s['jumlah'] ?? 0)) {
            $kunci = 'belum-bap';
        } elseif ((int) ($s['bast_jml'] ?? 0) === 0 || (int) ($s['bap_belum_bast'] ?? 0) > 0) {
            $kunci = 'belum-bast';
        } elseif ((int) ($s['inv_total'] ?? 0) === 0) {
            $kunci = 'belum-invoice';
        } elseif ((int) ($s['inv_belum_bayar'] ?? 0) > 0) {
            $kunci = 'belum-bayar';
        } else {
            $kunci = 'selesai';
        }
        return ['kunci' => $kunci, 'label' => $daftar[$kunci]];
    }
}

if (! function_exists('urutRegisterSpk')) {
    /**
     * Urutan bawaan tabel Register SPK (keputusan AMWAL 13 Des 2026):
     * status turunan Aktif paling atas, lalu Menunggu Bayar, Selesai,
     * Batal paling bawah; dalam kelompok yang sama nomor SPK naik.
     * Ini urutan render pertama — pengurutan kolom manual pengguna
     * (klik header paginasi.js) tetap bisa mengubahnya di klien.
     */
    function urutRegisterSpk(array $spk): array
    {
        $peringkat = ['Aktif' => 0, 'Menunggu Bayar' => 1, 'Selesai' => 2, 'Batal' => 3];
        usort($spk, static fn ($a, $b) =>
            [$peringkat[statusSpk($a)] ?? 0, (int) ($a['nomor'] ?? 0)]
            <=> [$peringkat[statusSpk($b)] ?? 0, (int) ($b['nomor'] ?? 0)]);
        return $spk;
    }
}

if (! function_exists('kelasStatusSpk')) {
    /** Kelas lencana (.lencana.*) untuk status turunan statusSpk(). */
    function kelasStatusSpk(string $status): string
    {
        return ['Aktif' => 'biru', 'Menunggu Bayar' => 'kuning', 'Selesai' => 'hijau', 'Batal' => 'abu'][$status] ?? 'abu';
    }
}

if (! function_exists('labelPemenuhanRencana')) {
    /**
     * Lencana pemenuhan bahan Rencana Mingguan dari bahan keluar
     * (RencanaMingguan::pemenuhanRencana()): selesai otomatis bila
     * persen tertimbang >= 95% (lencana memuat persen sebenarnya),
     * selain itu persen terpenuhi; rencana tanpa kebutuhan bahan
     * berlabel 'Belum ada target'.
     *
     * @return array{teks: string, kelas: string}
     */
    function labelPemenuhanRencana(?array $pemenuhan): array
    {
        if ($pemenuhan === null || ($pemenuhan['persen'] ?? null) === null) {
            return ['teks' => 'Belum ada target', 'kelas' => 'abu'];
        }
        if (! empty($pemenuhan['selesai'])) {
            $persenSelesai = (float) $pemenuhan['persen'];
            return ['teks' => $persenSelesai >= 99.95 ? 'Selesai' : 'Selesai (' . persen($persenSelesai) . '%)', 'kelas' => 'hijau'];
        }
        $persen = (float) $pemenuhan['persen'];
        if ($persen <= 0) {
            return ['teks' => 'Belum terpenuhi', 'kelas' => 'abu'];
        }
        return ['teks' => 'Terpenuhi ' . persen($persen) . '%', 'kelas' => 'kuning'];
    }
}

if (! function_exists('rincianPemenuhanRencana')) {
    /**
     * Bagi rincian bahan pemenuhan rencana (pemenuhanRencana()) menjadi
     * dua tab modal Rincian Bahan: 'belum' (kekurangan/sisa > 0) dan
     * 'sudah' (terpenuhi >= kebutuhan). Kekurangan dihitung ulang dari
     * kebutuhan - terpenuhi agar konsisten; tiap tab terurut nama bahan.
     *
     * @return array{belum: array<int, array>, sudah: array<int, array>}
     */
    function rincianPemenuhanRencana(?array $pemenuhan): array
    {
        $belum = [];
        $sudah = [];
        foreach (($pemenuhan['bahan'] ?? []) as $b) {
            $kebutuhan = (float) ($b['kebutuhan'] ?? 0);
            $terpenuhi = (float) ($b['terpenuhi'] ?? 0);
            $b['kekurangan'] = max(0.0, $kebutuhan - $terpenuhi);
            if ($b['kekurangan'] > 0.001) {
                $belum[] = $b;
            } else {
                $sudah[] = $b;
            }
        }
        $urutNama = static fn ($a, $b) => strcasecmp((string) ($a['nama'] ?? ''), (string) ($b['nama'] ?? ''));
        usort($belum, $urutNama);
        usort($sudah, $urutNama);
        return ['belum' => $belum, 'sudah' => $sudah];
    }
}

if (! function_exists('sel_tabel_html')) {
    /**
     * Render satu sel untuk tabel_bantu(): string -> diescape; array
     * berkunci 'html' -> mentah; 'teks' -> diescape, dengan opsi 'angka'
     * (rata kanan), 'class', 'colspan', 'gaya'.
     */
    function sel_tabel_html($sel): string
    {
        if (! is_array($sel)) {
            return '<td>' . esc((string) $sel) . '</td>';
        }
        $isi = array_key_exists('html', $sel) ? (string) $sel['html'] : esc((string) ($sel['teks'] ?? ''));
        $atribut = '';
        $kelas = trim((string) ($sel['class'] ?? '') . (! empty($sel['angka']) ? ' angka' : ''));
        if ($kelas !== '') {
            $atribut .= ' class="' . esc($kelas, 'attr') . '"';
        }
        if (! empty($sel['colspan'])) {
            $atribut .= ' colspan="' . (int) $sel['colspan'] . '"';
        }
        if (! empty($sel['gaya'])) {
            $atribut .= ' style="' . esc((string) $sel['gaya'], 'attr') . '"';
        }
        if (! empty($sel['title'])) {
            $atribut .= ' title="' . esc((string) $sel['title'], 'attr') . '"';
        }
        return '<td' . $atribut . '>' . $isi . '</td>';
    }
}

if (! function_exists('tabel_bantu')) {
    /**
     * Helper TABEL standar PBJ (keputusan AMWAL 25 Nov 2026): merender
     * tabel Tabel Standar v2 (atribut data-cari / data-paginasi untuk
     * paginasi.js, baris grup kelas baris-grup, baris total kelas
     * baris-total) dari konfigurasi — perubahan pola tabel cukup diubah
     * di sini, bukan di tiap view. Modul berpindah ke helper ini
     * bertahap; contoh pemakaian: biayalain/_kelompok.
     *
     * Konfig:
     * - 'kolom': daftar ['judul' => teks, 'judul_html' => mentah,
     *   'angka' => bool, 'lebar' => '110px', 'class' => ...]
     * - 'baris': daftar baris; tiap baris salah satu dari:
     *     ['sel' => [sel, ...], 'class' => ..., 'atribut' => 'data-...']
     *     ['grup' => 'Teks grup'] (atau 'grup_html') -> baris-grup
     *     ['total' => [sel, ...], 'class' => tambahan] -> baris-total
     *   Sel: lihat sel_tabel_html().
     * - 'cari': petunjuk pencarian (string) atau false (bawaan false)
     * - 'paginasi': baris per halaman (int) atau false untuk mematikan
     *   (bawaan 25 — keputusan Wilda 30 Nov 2026: semua tabel layar
     *   berpaginasi; paginasi.js hanya menampilkan pengalih halaman
     *   bila baris data > 10, baris total selalu tampil)
     * - 'class': kelas tambahan tabel; 'id': id tabel
     */
    function tabel_bantu(array $konfig): string
    {
        $kolom = $konfig['kolom'] ?? [];
        $atribut = '';
        if (! empty($konfig['id'])) {
            $atribut .= ' id="' . esc((string) $konfig['id'], 'attr') . '"';
        }
        if (isset($konfig['cari']) && $konfig['cari'] !== false) {
            $atribut .= ' data-cari="' . esc((string) $konfig['cari'], 'attr') . '"';
        }
        if (! isset($konfig['paginasi']) || $konfig['paginasi'] !== false) {
            $atribut .= ' data-paginasi="' . (isset($konfig['paginasi']) ? (int) $konfig['paginasi'] : 25) . '"';
        }
        $atribut .= ' class="tf-tabel' . (! empty($konfig['class']) ? ' ' . esc((string) $konfig['class'], 'attr') : '') . '"';
        $h = '<table' . $atribut . '><thead><tr>';
        foreach ($kolom as $k) {
            $ka = '';
            $kelas = trim((string) ($k['class'] ?? '') . (! empty($k['angka']) ? ' angka' : ''));
            if ($kelas !== '') {
                $ka .= ' class="' . esc($kelas, 'attr') . '"';
            }
            if (! empty($k['lebar'])) {
                $ka .= ' style="width:' . esc((string) $k['lebar'], 'attr') . '"';
            }
            if (! empty($k['atribut'])) {
                $ka .= ' ' . $k['atribut'];
            }
            $h .= '<th' . $ka . '>' . (isset($k['judul_html']) ? (string) $k['judul_html'] : esc((string) ($k['judul'] ?? ''))) . '</th>';
        }
        $h .= '</tr></thead><tbody>';
        $jmlKolom = max(1, count($kolom));
        foreach ($konfig['baris'] ?? [] as $b) {
            if (isset($b['grup']) || isset($b['grup_html'])) {
                $h .= '<tr class="baris-grup"><td colspan="' . $jmlKolom . '">'
                    . (isset($b['grup_html']) ? (string) $b['grup_html'] : esc((string) $b['grup'])) . '</td></tr>';
                continue;
            }
            $adalahTotal = isset($b['total']);
            $sel = $adalahTotal ? $b['total'] : ($b['sel'] ?? []);
            $kelas = trim(($adalahTotal ? 'baris-total ' : '') . (string) ($b['class'] ?? ''));
            $h .= '<tr' . ($kelas !== '' ? ' class="' . esc($kelas, 'attr') . '"' : '')
                . (! empty($b['atribut']) ? ' ' . $b['atribut'] : '') . '>';
            foreach ($sel as $s) {
                $h .= sel_tabel_html($s);
            }
            $h .= '</tr>';
        }
        return $h . '</tbody></table>';
    }
}

if (! function_exists('form_modal')) {
    /**
     * Helper FORM MODAL CRUD (keputusan AMWAL 25 Nov 2026): merender
     * modal form pola .mk-lapik/.mk-kartu dari konfigurasi saja — modul
     * tidak lagi menulis markup + skrip modalnya sendiri. Perilaku
     * (buka/isi/tutup, kirim AJAX berbalasan JSON {ok, pesan}, hapus
     * lewat modal konfirmasi standar, validasi wajib via tooltip) ada
     * di public/assets/form-modal.js: bukaFormModal(id) untuk Tambah,
     * bukaFormModal(id, data) untuk Ubah (data = nilai field menurut
     * nama, termasuk 'id').
     *
     * Tampilan (koreksi AMWAL 25 Nov 2026): judul RATA KIRI pada pita
     * kepala yang sedikit lebih gelap, kaki tombol juga sedikit lebih
     * gelap, dan LABEL FIELD DUDUK DI BORDER isian (gaya label-on-border)
     * dengan tanda * merah untuk field wajib.
     *
     * Konfig:
     * - 'id' (wajib), 'aksi' (URL simpan, wajib)
     * - 'judul' (bawaan 'Tambah'), 'judul_ubah' (bawaan = judul)
     * - 'aksi_hapus': URL hapus berpenanda __ID__ (BUKAN {id} — kurung
     *   kurawal ter-encode oleh pembangun URL); 'konfirmasi_hapus': teks
     * - 'kolom': daftar field: ['nama', 'label', 'jenis' => teks|angka|
     *   uang|tanggal|pilihan|area, 'opsi' => [nilai => label] (pilihan),
     *   'saran' => [nilai, ...] (datalist untuk teks), 'wajib' => bool,
     *   'petunjuk', 'placeholder', 'penuh' => bool (rentang 2 kolom),
     *   'baris' => jumlah baris (area)]
     * - 'tombol': sakelar bawaan — ['batal' => true, 'hapus' => true,
     *   'simpan' => true, 'simpan_teks', 'simpan_teks_ubah', 'hapus_teks'];
     *   nonaktifkan dengan false. Hapus hanya tampil pada mode Ubah dan
     *   bila 'aksi_hapus' terisi.
     * - 'tersembunyi': daftar nama input hidden tambahan (selain 'id')
     *   yang ikut terisi oleh data bukaFormModal — mis. kunci ganda.
     * - 'info_html': HTML mentah di puncak isi modal (mis. keterangan
     *   baris yang sedang diubah); 'catatan_html': HTML mentah di bawah
     *   field (mis. pratinjau hitungan langsung yang diperbarui skrip
     *   modul). 'opsi' pilihan boleh berbentuk ['label' => ..., 'data'
     *   => [kunci => nilai]] untuk atribut data-* pada <option>.
     * - 'segarkan': daftar pemilih elemen (mis. ['#panel-x']) yang isi
     *   HTML-nya diganti dari muatan segar halaman sesudah simpan
     *   berhasil — TANPA memuat ulang seluruh halaman.
     * - 'catatan': teks kecil di bawah field; 'lebar': max-width (px, 640)
     * - field 'jenis' => 'chip': label chip baca-saja (nomor otomatis);
     *   'nilai' = teks awal, diisi ulang dari data bukaFormModal.
     *   Field boleh membawa 'nilai' awal dan 'lipat' => 'Judul lipatan'
     *   (field berurutan senama dilipat dalam <details>).
     * - 'tombol' => ['kedua_teks', 'kedua_nama', 'kedua_nilai']: tombol
     *   kirim kedua (mis. Simpan & Lanjut); balasan JSON server boleh
     *   membawa 'alih' (URL) untuk pindah sesudah simpan berhasil.
     */
    function form_modal(array $konfig): string
    {
        $id = (string) ($konfig['id'] ?? '');
        $tombol = array_merge(['batal' => true, 'hapus' => true, 'simpan' => true], $konfig['tombol'] ?? []);
        $judul = (string) ($konfig['judul'] ?? 'Tambah');
        $judulUbah = (string) ($konfig['judul_ubah'] ?? $judul);
        $lebar = (int) ($konfig['lebar'] ?? 640);
        $h = '<div id="' . esc($id, 'attr') . '" class="mk-lapik" hidden data-form-modal'
            . ' data-judul-tambah="' . esc($judul, 'attr') . '" data-judul-ubah="' . esc($judulUbah, 'attr') . '"'
            . (! empty($konfig['aksi_hapus']) ? ' data-aksi-hapus="' . esc((string) $konfig['aksi_hapus'], 'attr') . '"' : '')
            . (! empty($konfig['konfirmasi_hapus']) ? ' data-konfirmasi-hapus="' . esc((string) $konfig['konfirmasi_hapus'], 'attr') . '"' : '')
            . (! empty($konfig['segarkan']) ? ' data-fm-segar="' . esc(implode(',', (array) $konfig['segarkan']), 'attr') . '"' : '')
            . '><div class="mk-kartu fm-kartu" role="dialog" aria-modal="true" style="max-width:' . $lebar . 'px;width:94vw">'
            . '<div class="fm-kepala"><h3 data-fm-judul>' . esc($judul) . '</h3></div>'
            . '<form data-fm-form method="post" novalidate action="' . esc((string) ($konfig['aksi'] ?? ''), 'attr') . '">'
            . csrf_field()
            . '<input type="hidden" name="id" value="">'
            . implode('', array_map(static fn ($n) => '<input type="hidden" name="' . esc((string) $n, 'attr') . '" value="">', (array) ($konfig['tersembunyi'] ?? [])))
            . '<div class="fm-isi">'
            . '<div class="galat" data-fm-galat hidden style="margin-bottom:12px"></div>'
            . (! empty($konfig['info_html']) ? (string) $konfig['info_html'] : '')
            . '<div class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-4">';
        $potonganField = [];
        foreach ($konfig['kolom'] ?? [] as $f) {
            $hField = '';
            $nama = (string) ($f['nama'] ?? '');
            $jenis = (string) ($f['jenis'] ?? 'teks');
            $label = (string) ($f['label'] ?? $nama);
            $idField = $id . '-' . $nama;
            $wajib = ! empty($f['wajib']) ? ' required' : '';
            $ph = isset($f['placeholder']) ? ' placeholder="' . esc((string) $f['placeholder'], 'attr') . '"' : '';
            $hField .= '<div class="fm-field' . (! empty($f['penuh']) ? ' md:col-span-2' : '') . '"><div class="fm-kotak-field">';
            if ($jenis === 'chip') {
                // Nomor/kode otomatis: chip baca-saja, bukan isian —
                // server yang menetapkan nomor resmi saat simpan.
                $hField .= '<span class="chip-nomor" data-fm-chip="' . esc($nama, 'attr') . '">' . esc((string) ($f['nilai'] ?? '')) . '</span>';
            } elseif ($jenis === 'pilihan') {
                $hField .= '<select data-select-cari data-native-select id="' . esc($idField, 'attr') . '" name="' . esc($nama, 'attr') . '" data-label="' . esc($label, 'attr') . '"' . $wajib . '>';
                foreach ($f['opsi'] ?? [] as $nilai => $labelOpsi) {
                    $dataOpsi = '';
                    if (is_array($labelOpsi)) {
                        foreach ($labelOpsi['data'] ?? [] as $kd => $vd) {
                            $dataOpsi .= ' data-' . esc((string) $kd, 'attr') . '="' . esc((string) $vd, 'attr') . '"';
                        }
                        $labelOpsi = (string) ($labelOpsi['label'] ?? '');
                    }
                    $terpilih = isset($f['nilai']) && (string) $f['nilai'] === (string) $nilai ? ' selected' : '';
                    $hField .= '<option value="' . esc((string) $nilai, 'attr') . '"' . $dataOpsi . $terpilih . '>' . esc((string) $labelOpsi) . '</option>';
                }
                $hField .= '</select>';
            } elseif ($jenis === 'area') {
                $hField .= '<textarea id="' . esc($idField, 'attr') . '" name="' . esc($nama, 'attr') . '" data-label="' . esc($label, 'attr') . '" rows="' . (int) ($f['baris'] ?? 3) . '"' . $wajib . $ph . '></textarea>';
            } else {
                $hField .= '<input type="' . ($jenis === 'tanggal' ? 'date' : 'text') . '" id="' . esc($idField, 'attr') . '" name="' . esc($nama, 'attr') . '" data-label="' . esc($label, 'attr') . '"' . $wajib . $ph;
                if ($jenis === 'tanggal') {
                    // Batas tanggal opsional (mis. Bulan Terbuka pada pencatatan uang).
                    if (! empty($f['min'])) {
                        $hField .= ' min="' . esc((string) $f['min'], 'attr') . '"';
                    }
                    if (! empty($f['max'])) {
                        $hField .= ' max="' . esc((string) $f['max'], 'attr') . '"';
                    }
                }
                if ($jenis === 'uang') {
                    $hField .= ' data-uang inputmode="numeric"';
                } elseif ($jenis === 'angka') {
                    $hField .= ' inputmode="decimal"';
                }
                if (! empty($f['saran'])) {
                    $hField .= ' list="' . esc($idField . '-saran', 'attr') . '"';
                }
                if (isset($f['nilai'])) {
                    $hField .= ' value="' . esc((string) $f['nilai'], 'attr') . '"';
                }
                $hField .= '>';
                if (! empty($f['saran'])) {
                    $hField .= '<datalist id="' . esc($idField . '-saran', 'attr') . '">';
                    foreach ($f['saran'] as $s) {
                        $hField .= '<option value="' . esc((string) $s, 'attr') . '">';
                    }
                    $hField .= '</datalist>';
                }
            }
            $hField .= '<label class="fm-label" for="' . esc($idField, 'attr') . '">' . esc($label)
                . (! empty($f['wajib']) ? ' <span class="fm-wajib" aria-hidden="true">*</span>' : '') . '</label></div>';
            if (! empty($f['petunjuk'])) {
                $hField .= '<span class="kecil-teks" style="display:block;margin-top:3px">' . esc((string) $f['petunjuk']) . '</span>';
            }
            $hField .= '</div>';
            $potonganField[] = ['lipat' => (string) ($f['lipat'] ?? ''), 'html' => $hField];
        }
        // Field ber-'lipat' senama berurutan dilipat dalam satu
        // <details> (isian lanjutan/jarang disentuh tidak membebani
        // pandangan awal modal).
        $lipatKini = null;
        foreach ($potonganField as $pf) {
            if ($pf['lipat'] !== $lipatKini) {
                if ($lipatKini !== null && $lipatKini !== '') {
                    $h .= '</div></details>';
                }
                $lipatKini = $pf['lipat'];
                if ($lipatKini !== '') {
                    $h .= '<details class="fm-lipat md:col-span-2"><summary>' . esc($lipatKini) . '</summary>'
                        . '<div class="grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-4" style="margin-top:14px">';
                }
            }
            $h .= $pf['html'];
        }
        if ($lipatKini !== null && $lipatKini !== '') {
            $h .= '</div></details>';
        }
        $h .= '</div>';
        if (! empty($konfig['catatan'])) {
            $h .= '<p class="kecil-teks" style="margin:12px 0 2px">' . esc((string) $konfig['catatan']) . '</p>';
        }
        if (! empty($konfig['catatan_html'])) {
            $h .= (string) $konfig['catatan_html'];
        }
        $h .= '</div><div class="fm-kaki">';
        // Kaki modal berikon satu + label singkat (penyelarasan tombol
        // 13 Des 2026); label simpan dibungkus span agar form-modal.js
        // mengganti teks Tambah/Ubah tanpa menghapus ikonnya.
        $ikonTombol = static fn (string $kunci): string => '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg($kunci) . '</span> ';
        if ($tombol['hapus'] && ! empty($konfig['aksi_hapus'])) {
            $h .= '<button type="button" class="tombol bahaya-garis" data-fm-hapus hidden style="margin-right:auto">' . $ikonTombol('hapus') . esc((string) ($tombol['hapus_teks'] ?? 'Hapus')) . '</button>';
        }
        if ($tombol['batal']) {
            $h .= '<button type="button" class="tombol abu" data-fm-tutup>' . $ikonTombol('silang') . 'Batal</button>';
        }
        if ($tombol['simpan'] && ! empty($tombol['kedua_teks'])) {
            // Tombol kirim kedua (mis. Simpan & Isi Rincian): nama/nilai
            // ikut terkirim, server membalas 'alih' bila perlu pindah.
            $h .= '<button type="submit" class="tombol abu" data-fm-simpan-kedua name="' . esc((string) ($tombol['kedua_nama'] ?? 'lanjut'), 'attr')
                . '" value="' . esc((string) ($tombol['kedua_nilai'] ?? '1'), 'attr') . '">'
                . $ikonTombol('simpan') . esc((string) $tombol['kedua_teks']) . '</button>';
        }
        if ($tombol['simpan']) {
            $teksSimpan = (string) ($tombol['simpan_teks'] ?? 'Simpan');
            $ikonSimpan = preg_match('/^(Tambah|Catat|Buat)\b/', $teksSimpan) ? 'tambah' : 'simpan';
            $h .= '<button type="submit" class="tombol" data-fm-simpan data-teks-tambah="' . esc($teksSimpan, 'attr')
                . '" data-teks-ubah="' . esc((string) ($tombol['simpan_teks_ubah'] ?? 'Simpan'), 'attr') . '">'
                . $ikonTombol($ikonSimpan) . '<span data-fm-simpan-teks>' . esc($teksSimpan) . '</span></button>';
        }
        return $h . '</div></form></div></div>';
    }
}

if (! function_exists('tombol_info')) {
    /**
     * Tombol ikon "?" lingkaran emas (.tombol-info, token --ui-gold*)
     * untuk judul panel: membuka modal informasi baca-saja modal_info()
     * lewat jembatan bersama bukaInfoPanel() di form-modal.js (kliknya
     * tidak melipat panel). Tempatkan tepat sesudah teks judul panel.
     */
    function tombol_info(string $idModal, string $label): string
    {
        return '<button type="button" class="tombol-info" aria-label="' . esc($label, 'attr') . '" title="' . esc($label, 'attr')
            . '" onclick="bukaInfoPanel(event,\'' . esc($idModal, 'attr') . '\')">?</button>';
    }
}

if (! function_exists('tombol_hapus')) {
    /**
     * Helper bersama tombol/form HAPUS berkonfirmasi (keputusan AMWAL
     * 13 Des 2026): satu-satunya markup hapus per baris — form POST
     * inline ber-data-konfirmasi (dicegat modal konfirmasi bersama
     * #modal-konfirmasi), csrf_field(), tombol ikon hapus + label
     * singkat "Hapus" kelas bahaya-garis. Rute/perilaku server tidak
     * berubah; pemakai hanya memberi URL aksi + pesan konfirmasi.
     * Opsi: 'label' (bawaan 'Hapus'), 'kelas' (bawaan
     * 'tombol kecil bahaya-garis'), 'judul'/'tombol' (judul modal +
     * label tombol Ya), 'tersembunyi' ([nama => nilai] input hidden
     * tambahan), 'gaya_form' (style form), 'nonaktif' + 'alasan'
     * (tombol nonaktif berketerangan tooltip/aria, tanpa form).
     */
    function tombol_hapus(string $aksi, string $pesan, array $opsi = []): string
    {
        $label = (string) ($opsi['label'] ?? 'Hapus');
        $kelas = (string) ($opsi['kelas'] ?? 'tombol kecil bahaya-garis');
        $isi = '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('hapus') . '</span> ' . esc($label);
        if (! empty($opsi['nonaktif'])) {
            $alasan = (string) ($opsi['alasan'] ?? $pesan);

            return '<button class="' . esc($kelas, 'attr') . '" type="button" disabled title="'
                . esc($alasan, 'attr') . '" aria-label="' . esc($alasan, 'attr') . '">' . $isi . '</button>';
        }
        $atribut = ' data-konfirmasi="' . esc($pesan, 'attr') . '"';
        if (! empty($opsi['judul'])) {
            $atribut .= ' data-konfirmasi-judul="' . esc((string) $opsi['judul'], 'attr') . '"';
        }
        if (! empty($opsi['tombol'])) {
            $atribut .= ' data-konfirmasi-tombol="' . esc((string) $opsi['tombol'], 'attr') . '"';
        }
        if (! empty($opsi['gaya_form'])) {
            $atribut .= ' style="' . esc((string) $opsi['gaya_form'], 'attr') . '"';
        }
        $tersembunyi = '';
        foreach ((array) ($opsi['tersembunyi'] ?? []) as $nama => $nilai) {
            $tersembunyi .= '<input type="hidden" name="' . esc((string) $nama, 'attr')
                . '" value="' . esc((string) $nilai, 'attr') . '">';
        }

        return '<form class="inline" method="post" action="' . esc($aksi, 'attr') . '"' . $atribut . '>'
            . csrf_field() . $tersembunyi
            . '<button class="' . esc($kelas, 'attr') . '" type="submit" title="' . esc($pesan, 'attr')
            . '" aria-label="' . esc($label . ' — ' . $pesan, 'attr') . '">' . $isi . '</button></form>';
    }
}

if (! function_exists('modal_info')) {
    /**
     * Modal INFORMASI baca-saja (pola Buku Kas, keputusan Wilda 30 Nov
     * 2026): paragraf penjelasan panel tidak tampil di halaman, melainkan
     * di modal ini, dibuka tombol_info() di judul panel. Ditutup lewat
     * tombol Tutup atau Escape (klik latar tidak menutup) (perilaku bersama
     * form-modal.js lewat data-form-modal). $isiHtml adalah HTML mentah
     * isi modal (biasanya satu <p style="margin-top:0;text-align:left">).
     * PENTING: untuk panel <details>, render modal ini DI LUAR panel
     * (sesudah </details>) agar tetap tampil saat panel terlipat.
     */
    function modal_info(string $id, string $judul, string $isiHtml): string
    {
        return '<div id="' . esc($id, 'attr') . '" class="mk-lapik" hidden data-form-modal>'
            . '<div class="mk-kartu fm-kartu" role="dialog" aria-modal="true" aria-labelledby="' . esc($id, 'attr') . '-judul" style="max-width:640px;width:94vw">'
            . '<div class="fm-kepala"><h3 id="' . esc($id, 'attr') . '-judul">' . esc($judul) . '</h3></div>'
            . '<div class="fm-isi">' . $isiHtml . '</div>'
            . '<div class="fm-kaki"><button type="button" class="tombol abu" data-fm-tutup>Tutup</button></div>'
            . '</div></div>';
    }
}
