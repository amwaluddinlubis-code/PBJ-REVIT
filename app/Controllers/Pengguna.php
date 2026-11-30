<?php

namespace App\Controllers;

/**
 * Manajemen User (khusus admin) & Profil Saya (semua pengguna):
 * daftar pengguna, tambah/ubah/hapus, ubah nama profil, ganti kata sandi.
 */
class Pengguna extends BaseController
{
    private const PERAN = ['admin', 'ketua', 'bendahara', 'pelaksana', 'kepsek', 'operator'];

    private function admin(): bool
    {
        return ($this->pengguna['peran'] ?? '') === 'admin';
    }

    public function index()
    {
        if (! $this->admin()) {
            return redirect()->to('/')->with('galat', 'Manajemen user hanya untuk administrator.');
        }
        return $this->tampil('pengguna/index', [
            'daftar' => $this->db()->table('users')->where('is_deleted', 0)->orderBy('id')->get()->getResultArray(),
            'pilihan_peran' => self::PERAN,
            'saya' => (int) ($this->pengguna['id'] ?? 0),
            'sedangImpersonate' => $this->infoImpersonate() !== null,
        ], 'Manajemen User');
    }

    /** Balasan form modal (pola balasForm): AJAX -> JSON {ok, pesan}. */
    private function balasForm(bool $ok, string $pesan)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['ok' => $ok, 'pesan' => $pesan]);
        }
        return redirect()->to('/pengguna')->with($ok ? 'sukses' : 'galat', $pesan);
    }

    public function simpan()
    {
        if (! $this->admin()) {
            return redirect()->to('/');
        }
        // Modal form_modal mengirim id tersembunyi: 0 = baru, >0 = ubah.
        $id = (int) $this->request->getPost('id');
        return $id > 0 ? $this->prosesUbah($id) : $this->prosesTambah();
    }

    private function prosesTambah()
    {
        $r = $this->request;
        $username = trim((string) $r->getPost('username'));
        $nama = trim((string) $r->getPost('nama'));
        $peran = (string) $r->getPost('peran');
        $sandi = (string) $r->getPost('sandi');
        if ($username === '' || $nama === '' || strlen($sandi) < 6) {
            return $this->balasForm(false, 'Username, nama wajib diisi dan kata sandi minimal 6 karakter.');
        }
        if (! in_array($peran, self::PERAN, true)) {
            $peran = 'operator';
        }
        $ada = $this->db()->table('users')->where(['username' => $username, 'is_deleted' => 0])->countAllResults();
        if ($ada > 0) {
            return $this->balasForm(false, 'Username "' . $username . '" sudah dipakai pengguna lain.');
        }
        $this->db()->table('users')->insert([
            'username' => $username, 'nama' => $nama, 'peran' => $peran,
            'harus_ganti_sandi' => 1,
            'password_hash' => password_hash($sandi, PASSWORD_DEFAULT),
            'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->balasForm(true, 'Pengguna "' . $username . '" ditambahkan.');
    }

    public function ubah($id)
    {
        if (! $this->admin()) {
            return redirect()->to('/');
        }
        return $this->prosesUbah((int) $id);
    }

    private function prosesUbah(int $id)
    {
        $r = $this->request;
        $data = [
            'nama' => trim((string) $r->getPost('nama')),
            'peran' => in_array((string) $r->getPost('peran'), self::PERAN, true) ? (string) $r->getPost('peran') : 'operator',
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($data['nama'] === '') {
            return $this->balasForm(false, 'Nama pengguna tidak boleh kosong.');
        }
        // Admin terakhir tidak boleh diturunkan perannya.
        if ($data['peran'] !== 'admin' && $this->jumlahAdminSelain($id) === 0
            && $this->db()->table('users')->where('id', $id)->get()->getRowArray()['peran'] === 'admin') {
            return $this->balasForm(false, 'Tidak bisa mengubah peran admin terakhir.');
        }
        $sandi = (string) $r->getPost('sandi');
        if ($sandi !== '') {
            if (strlen($sandi) < 6) {
                return $this->balasForm(false, 'Kata sandi baru minimal 6 karakter.');
            }
            $data['password_hash'] = password_hash($sandi, PASSWORD_DEFAULT);
        }
        $this->db()->table('users')->where('id', $id)->update($data);
        return $this->balasForm(true, 'Pengguna diperbarui.');
    }

    public function hapus($id)
    {
        if (! $this->admin()) {
            return redirect()->to('/');
        }
        $id = (int) $id;
        if ($id === (int) ($this->pengguna['id'] ?? 0)) {
            return redirect()->to('/pengguna')->with('galat', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }
        $target = $this->db()->table('users')->where('id', $id)->get()->getRowArray();
        if ($target && $target['peran'] === 'admin' && $this->jumlahAdminSelain($id) === 0) {
            return redirect()->to('/pengguna')->with('galat', 'Admin terakhir tidak dapat dihapus.');
        }
        $this->hapusLunak('users', ['id' => $id]);
        return redirect()->to('/pengguna')->with('sukses', 'Pengguna dihapus.');
    }

    /**
     * Hapus massal pengguna tercentang dengan penjaga yang sama seperti
     * hapus satuan: akun sendiri dan admin terakhir tidak dapat dihapus.
     * (Tidak ada "kosongkan" untuk modul ini.)
     */
    public function hapusMassal()
    {
        if (! $this->admin()) {
            return redirect()->to('/');
        }
        $saya = (int) ($this->pengguna['id'] ?? 0);
        $n = 0;
        $dilewati = [];
        foreach ($this->idsTerpilih() as $id) {
            $target = $this->db()->table('users')->where(['id' => $id, 'is_deleted' => 0])->get()->getRowArray();
            if ($target === null) {
                continue;
            }
            if ($id === $saya) {
                $dilewati[] = $target['username'] . ' (akun Anda sendiri)';
                continue;
            }
            if ($target['peran'] === 'admin' && $this->jumlahAdminSelain($id) === 0) {
                $dilewati[] = $target['username'] . ' (admin terakhir)';
                continue;
            }
            $this->hapusLunak('users', ['id' => $id]);
            $n++;
        }
        return redirect()->to('/pengguna')->with($n > 0 ? 'sukses' : 'galat',
            $n > 0 || $dilewati !== [] ? $this->ringkasHapus($n, $dilewati, 'pengguna') : 'Tidak ada pengguna yang diproses.');
    }

    private function jumlahAdminSelain(int $id): int
    {
        return $this->db()->table('users')->where(['peran' => 'admin', 'is_deleted' => 0])->where('id !=', $id)->countAllResults();
    }

    // ---------- Impersonate (khusus admin) ----------

    /**
     * Mulai impersonate: sesi beralih menjadi pengguna target untuk
     * keperluan bantuan/pengujian. Identitas admin asli disimpan di
     * kunci sesi impersonate_admin_* agar dapat dipulihkan lewat
     * kembaliImpersonate() tanpa login ulang. Selama aktif, seluruh
     * penjaga peran bekerja sebagai target (tidak menaikkan hak), dan
     * catatAudit() menandai keterangan dengan [impersonate oleh ...].
     */
    public function impersonate($id)
    {
        $target = $this->db()->table('users')->where(['id' => (int) $id, 'is_deleted' => 0])->get()->getRowArray();
        $galat = $this->galatImpersonate($this->pengguna ?? [], $target, $this->infoImpersonate() !== null);
        if ($galat !== null) {
            return redirect()->to('/pengguna')->with('galat', $galat);
        }
        // Audit dicatat SEBELUM sesi beralih agar tercatat atas nama admin.
        $this->catatAudit('akun', (int) $target['id'], 'impersonate-mulai',
            'Admin ' . ($this->pengguna['username'] ?? '-') . ' mulai impersonate sebagai '
            . $target['username'] . ' (' . $target['peran'] . ')');
        session()->set([
            'impersonate_admin_id'          => (int) ($this->pengguna['id'] ?? 0),
            'impersonate_admin_nama'        => (string) ($this->pengguna['nama'] ?? ''),
            'impersonate_admin_username'    => (string) ($this->pengguna['username'] ?? ''),
            'impersonate_admin_peran'       => (string) ($this->pengguna['peran'] ?? ''),
            'impersonate_admin_harus_ganti' => (bool) session()->get('harus_ganti_sandi'),
            'pengguna_id'       => (int) $target['id'],
            'pengguna_nama'     => $target['nama'],
            'pengguna_username' => $target['username'],
            'pengguna_peran'    => $target['peran'],
            // Bendera sesi saja (kolom DB target tidak diubah): admin tidak
            // boleh terjebak kewajiban ganti sandi milik target.
            'harus_ganti_sandi' => false,
        ]);
        session()->regenerate(true);
        return redirect()->to('/')->with('sukses',
            'Anda sekarang masuk sebagai ' . $target['nama'] . ' (@' . $target['username'] . ') — impersonate. '
            . 'Gunakan tombol "Kembali ke akun saya" untuk kembali.');
    }

    /**
     * Akhiri impersonate: pulihkan identitas admin asli dari kunci sesi
     * impersonate_admin_* tanpa login ulang. Tidak digerbang admin()
     * karena identitas sesi saat ini adalah target; penjaganya adalah
     * keberadaan kunci impersonate itu sendiri.
     */
    public function kembaliImpersonate()
    {
        $imp = $this->infoImpersonate();
        if ($imp === null) {
            return redirect()->to('/')->with('galat', 'Tidak ada sesi impersonate yang aktif.');
        }
        $targetId = (int) ($this->pengguna['id'] ?? 0);
        $targetUsername = (string) ($this->pengguna['username'] ?? '-');
        $asli = [
            'id'       => $imp['admin_id'],
            'nama'     => $imp['admin_nama'],
            'username' => $imp['admin_username'],
            'peran'    => $imp['admin_peran'],
        ];
        session()->set([
            'pengguna_id'       => $asli['id'],
            'pengguna_nama'     => $asli['nama'],
            'pengguna_username' => $asli['username'],
            'pengguna_peran'    => $asli['peran'],
            'harus_ganti_sandi' => (bool) session()->get('impersonate_admin_harus_ganti'),
        ]);
        session()->remove([
            'impersonate_admin_id', 'impersonate_admin_nama', 'impersonate_admin_username',
            'impersonate_admin_peran', 'impersonate_admin_harus_ganti',
        ]);
        // Samakan identitas request ini dengan sesi yang sudah dipulihkan
        // agar audit tercatat atas nama admin.
        $this->pengguna = $asli;
        $this->catatAudit('akun', $targetId, 'impersonate-selesai',
            'Admin ' . $asli['username'] . ' mengakhiri impersonate sebagai ' . $targetUsername);
        session()->regenerate(true);
        return redirect()->to('/pengguna')->with('sukses', 'Anda sudah kembali ke akun Anda sendiri (' . $asli['nama'] . ').');
    }

    // ---------- Profil saya ----------

    public function profil()
    {
        $saya = $this->db()->table('users')->where('id', (int) ($this->pengguna['id'] ?? 0))->get()->getRowArray();
        return $this->tampil('pengguna/profil', ['saya' => $saya], 'Profil Saya — Aplikasi PBJ Sekolah');
    }

    public function profilSimpan()
    {
        $nama = trim((string) $this->request->getPost('nama'));
        if ($nama === '') {
            return redirect()->to('/profil')->with('galat', 'Nama tidak boleh kosong.');
        }
        $this->db()->table('users')->where('id', (int) $this->pengguna['id'])->update([
            'nama' => $nama, 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        session()->set('pengguna_nama', $nama);
        return redirect()->to('/profil')->with('sukses', 'Profil diperbarui.');
    }

    public function sandiSimpan()
    {
        $r = $this->request;
        $lama = (string) $r->getPost('sandi_lama');
        $baru = (string) $r->getPost('sandi_baru');
        $ulang = (string) $r->getPost('sandi_ulang');
        $saya = $this->db()->table('users')->where('id', (int) $this->pengguna['id'])->get()->getRowArray();
        if (! $saya || ! password_verify($lama, $saya['password_hash'])) {
            return redirect()->to('/profil')->with('galat', 'Kata sandi lama salah.');
        }
        if (strlen($baru) < 6) {
            return redirect()->to('/profil')->with('galat', 'Kata sandi baru minimal 6 karakter.');
        }
        if ($baru !== $ulang) {
            return redirect()->to('/profil')->with('galat', 'Ulangi kata sandi baru tidak sama.');
        }
        $this->db()->table('users')->where('id', (int) $this->pengguna['id'])->update([
            'password_hash' => password_hash($baru, PASSWORD_DEFAULT),
            'harus_ganti_sandi' => 0, 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        session()->set('harus_ganti_sandi', false);
        return redirect()->to('/profil')->with('sukses', 'Kata sandi berhasil diganti.');
    }
}
