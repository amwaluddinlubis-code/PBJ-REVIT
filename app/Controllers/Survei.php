<?php

namespace App\Controllers;

class Survei extends BaseController
{
    public function index()
    {
        // Negosiasi kini tab kedua halaman ini (penggabungan modul
        // 12 Des 2026); rute lama /negosiasi redirect ke sini.
        if ($this->request->getGet('tab') === 'negosiasi') {
            $c = new Negosiasi();
            $c->initController($this->request, $this->response, \Config\Services::logger());
            return $c->tabNegosiasi();
        }
        $db = $this->db();
        $identitas = $this->sekolahAktif();
        $bahan = $db->table('bahan')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->orderBy('kode')->get()->getResultArray();
        $harga = [];
        foreach ($db->table('survei_harga')->where('is_deleted', 0)->get()->getResultArray() as $r) {
            $harga[$r['bahan_id']][$r['toko']] = $r['harga'];
        }
        // Chip saring (Paket 2): kategori per bahan dihitung server;
        // bawaan 'dipakai' (kebutuhan > 0) bila ada, selain itu semua.
        $kategori = [];
        $hitung = ['semua' => count($bahan), 'dipakai' => 0, 'belum' => 0, 'belum-lengkap' => 0, 'lengkap' => 0];
        foreach ($bahan as $b) {
            $isi = 0;
            for ($t = 1; $t <= 4; $t++) {
                if (! empty($harga[$b['id']][$t])) {
                    $isi++;
                }
            }
            $dipakai = ((float) ($b['qty_rkb'] ?? 0) + (float) ($b['qty_adm'] ?? 0) + (float) ($b['qty_toilet'] ?? 0)) > 0;
            $kategori[$b['id']] = [
                'dipakai' => $dipakai,
                'isi' => $isi,
            ];
            $hitung['dipakai'] += $dipakai ? 1 : 0;
            $hitung['belum'] += $isi === 0 ? 1 : 0;
            $hitung['belum-lengkap'] += ($isi > 0 && $isi < 4) ? 1 : 0;
            $hitung['lengkap'] += $isi === 4 ? 1 : 0;
        }
        $saring = (string) $this->request->getGet('saring');
        if (! isset($hitung[$saring])) {
            $saring = $hitung['dipakai'] > 0 ? 'dipakai' : 'semua';
        }
        $bahanTampil = array_values(array_filter($bahan, static function ($b) use ($saring, $kategori) {
            $k = $kategori[$b['id']];
            return match ($saring) {
                'dipakai' => $k['dipakai'],
                'belum' => $k['isi'] === 0,
                'belum-lengkap' => $k['isi'] > 0 && $k['isi'] < 4,
                'lengkap' => $k['isi'] === 4,
                default => true,
            };
        }));
        [$tglSurveiBawaan, $tglSurveiAsal] = $this->tanggalBawaanForm(
            ! empty($identitas['tanggal_survei']) ? (string) $identitas['tanggal_survei'] : null,
            'tanggal survei tersimpan'
        );
        return $this->tampil('survei/index', [
            'identitas' => $identitas, 'bahan' => $bahanTampil, 'harga' => $harga,
            'saring' => $saring, 'hitung_saring' => $hitung,
            'tgl_survei_bawaan' => $tglSurveiBawaan, 'tgl_survei_asal' => $tglSurveiAsal,
        ], 'Survei Harga — Aplikasi PBJ Sekolah');
    }

    public function simpan()
    {
        $db = $this->db();
        $tgl = $this->request->getPost('tanggal_survei');
        $db->table('sekolah')->where('id', $this->sid())->update(['tanggal_survei' => $tgl ?: null]);
        $semua = $this->request->getPost('harga') ?? [];
        $milik = array_flip(array_map('intval', array_column(
            $db->table('bahan')->select('id')->where(['sekolah_id' => $this->sid(), 'is_deleted' => 0])->get()->getResultArray(), 'id'
        )));
        $db->transStart();
        foreach ($semua as $bahanId => $perToko) {
            if (! isset($milik[(int) $bahanId])) {
                continue; // isolasi sekolah
            }
            foreach ($perToko as $toko => $nilai) {
                $ada = $db->table('survei_harga')->where(['bahan_id' => (int) $bahanId, 'toko' => (int) $toko, 'is_deleted' => 0])->get()->getRowArray();
                if ($nilai === '' || $nilai === null) {
                    if ($ada) {
                        $this->hapusLunak('survei_harga', ['id' => $ada['id']]);
                    }
                } elseif ($ada) {
                    $db->table('survei_harga')->where('id', $ada['id'])->update(['harga' => (int) round(angkaIndo($nilai))]);
                } else {
                    $db->table('survei_harga')->insert(['bahan_id' => (int) $bahanId, 'toko' => (int) $toko, 'harga' => (int) round(angkaIndo($nilai))]);
                }
            }
        }
        $db->transComplete();
        $this->catatAudit('survei', null, 'simpan', 'Harga survei disimpan (' . count($semua) . ' bahan, tanggal ' . ($tgl ?: '—') . ').');
        if ((string) $this->request->getPost('lanjut') === 'negosiasi') {
            return redirect()->to('survei?tab=negosiasi')->with('sukses', 'Harga survei disimpan — lanjut negosiasi harga terpilih.');
        }
        return redirect()->to('survei')->with('sukses', 'Harga survei disimpan. Kolom Termurah & Terpilih terhitung otomatis.');
    }

    /** Hapus harga survei bahan tercentang (semua toko). */
    public function hapusMassal()
    {
        $n = 0;
        foreach ($this->idsTerpilih() as $bahanId) {
            $milik = $this->db()->table('bahan')->where(['id' => $bahanId, 'sekolah_id' => $this->sid(), 'is_deleted' => 0])->countAllResults();
            if ($milik === 0) {
                continue;
            }
            $ada = $this->db()->table('survei_harga')->where(['bahan_id' => $bahanId, 'is_deleted' => 0])->countAllResults();
            if ($ada > 0) {
                $this->hapusLunak('survei_harga', ['bahan_id' => $bahanId]);
                $n++;
            }
        }
        return redirect()->to('survei')->with($n > 0 ? 'sukses' : 'galat',
            $n > 0 ? 'Harga survei ' . $n . ' bahan terpilih dihapus (semua toko).' : 'Tidak ada harga survei yang diproses.');
    }

    /** Kosongkan seluruh harga survei sekolah aktif. */
    public function kosongkan()
    {
        if ($d = $this->penjagaPeran([])) {
            return $d;
        }
        $this->catatAudit('survei', null, 'kosongkan', 'Modul dikosongkan oleh admin.');
        $n = (int) $this->db()->query(
            'SELECT COUNT(*) j FROM survei_harga s JOIN bahan b ON b.id = s.bahan_id WHERE b.sekolah_id = ? AND s.is_deleted = 0',
            [$this->sid()]
        )->getRow()->j;
        $this->hapusLunak('survei_harga', fn ($b) => $b->whereIn('bahan_id',
            $this->db()->table('bahan')->select('id')->where('sekolah_id', $this->sid())));
        return redirect()->to('survei')->with('sukses', 'Harga survei dikosongkan: ' . $n . ' harga toko dihapus.');
    }
}
