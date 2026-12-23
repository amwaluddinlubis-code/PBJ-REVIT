<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Tautan rincian "Masuk dari BAST" Buku Material (12 Des 2026):
 * No. BAST membuka cetak BAST (tab baru); SPK membuka modal
 * Kebutuhan Gedung bahan itu (keputusan AMWAL 12 Des 2026,
 * menggantikan tautan cetak pengingat SPK di rincian ini saja) —
 * per gedung yang membutuhkan: Kebutuhan | Distribusi | Sisa.
 * Baris gedung bersisa kebutuhan > 0 mendapat tombol Keluar Sisa
 * (13 Des 2026) yang membuka modal Catat Barang Keluar terisi
 * bahan + gedung tujuan + jumlah min(sisa kebutuhan, stok). ID sumber dibawa
 * barisMasukBast() sampai ke view.
 */
class TautanMaterialTest extends CIUnitTestCase
{
    public function testTautanBastDanSpkDiRincianMaterial(): void
    {
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        $base = (string) file_get_contents($root . 'app/Controllers/BaseController.php');
        $this->assertStringContainsString('x.id AS bast_id', $base);
        $this->assertStringContainsString('y.id AS bast_id', $base);
        $this->assertStringContainsString('s.id AS spk_id', $base);

        $material = (string) file_get_contents($root . 'app/Controllers/Material.php');
        $this->assertStringContainsString("'bast_id' => \$r['bast_id']", $material);
        $this->assertStringContainsString("'spk_id' => \$r['spk_id']", $material);

        $view = (string) file_get_contents($root . 'app/Views/material/index.php');
        $this->assertStringContainsString("base_url('dokumen/cetak-bast/' . (int) \$rm['bast_id'])", $view);
        // Sel SPK bukan lagi tautan cetak pengingat: tombol modal
        // Kebutuhan Gedung bahan baris itu.
        $this->assertStringNotContainsString('cetak-spk', $view);
        $this->assertStringContainsString("bukaInfoPanel(event,\'modal-kebutuhan-gedung-' . \$bid . '\')", $view);
        $this->assertStringContainsString("include('material/_modal_kebutuhan_gedung')", $view);

        // Data modal dihitung controller dari panel kebutuhan yang
        // sama: hanya gedung berkebutuhan > 0 untuk bahan itu.
        $this->assertStringContainsString("'kebutuhan_per_bahan' => \$kebutuhanPerBahan", $material);
        $this->assertStringContainsString("'distribusi' => (float) \$r['keluar']", $material);

        $modal = (string) file_get_contents($root . 'app/Views/material/_modal_kebutuhan_gedung.php');
        $this->assertStringContainsString('Kebutuhan Gedung — ', $modal);
        $this->assertStringContainsString('<th>Gedung</th><th class="angka">Kebutuhan</th><th class="angka">Distribusi</th><th class="angka">Sisa</th>', $modal);
        $this->assertStringContainsString('sisa-negatif', $modal);
        $this->assertStringContainsString('(kelebihan ', $modal);
        $this->assertStringContainsString("ikonSvg('centang')", $modal);
        $this->assertStringContainsString('</span> Mengerti</button>', $modal);
        $this->assertStringContainsString('Belum ada gedung yang membutuhkan bahan ini', $modal);

        // Tombol Keluar Sisa per baris gedung (13 Des 2026):
        // gedung_id dibawa controller, syarat sisa kebutuhan > 0 +
        // bahan berstok + modal Catat ada, kolom Aksi bersyarat,
        // klik menutup modal ini lalu membuka modal Catat terisi
        // bahan + gedung tujuan + qty min(sisa, stok).
        $this->assertStringContainsString("'gedung_id' => (int) \$kg['gedung']['id']", $material);
        $this->assertStringContainsString("window.bukaCatatKeluar = function (bahanId, gedungId, qtySisa)", $view);
        $this->assertStringContainsString('data.gedung_id = String(gedungId)', $view);
        $this->assertStringContainsString("(float) \$r['sisa'] > 0.0005", $modal);
        $this->assertStringContainsString("min((float) \$r['sisa'], \$stokModal)", $modal);
        $this->assertStringContainsString("\$stok_bahan[(int) \$bidModal]", $modal);
        $this->assertStringContainsString('if ($adaKolomAksi)', $modal);
        $this->assertStringContainsString('<th>Aksi</th>', $modal);
        $this->assertStringContainsString('Keluar sesuai sisa kebutuhan ', $modal);
        // Label tombol menyebut jumlah yang akan keluar (Paket Material 1+2).
        $this->assertStringContainsString('</span> Keluar Sisa · <?= esc($qtyModal(min((float) $rModal[\'sisa\'], $stokModal))) ?></button>', $modal);
        $this->assertStringContainsString("tutupFormModal('<?= \$idModal ?>');bukaCatatKeluar(<?= (int) \$bidModal ?>,<?= (int) \$rModal['gedung_id'] ?>,<?= esc(\$qtyKeluarSisa(\$rModal), 'attr') ?>)", $modal);
    }

    public function testUbahRekapPemakaianNonGedung(): void
    {
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $material = (string) file_get_contents($root . 'app/Controllers/Material.php');
        $this->assertStringContainsString("\$r['catatan'] = [];", $material);
        $this->assertStringContainsString("if (empty(\$rk['gedung_id']))", $material);
        $this->assertStringContainsString("\$r['catatan'][] = \$rk;", $material);
        $view = (string) file_get_contents($root . 'app/Views/material/index.php');
        $this->assertStringContainsString("['judul' => 'Aksi']", $view);
        $this->assertStringContainsString('modal-non-gedung-', $view);
        $this->assertStringContainsString("include('material/_modal_non_gedung')", $view);
        $modal = (string) file_get_contents($root . 'app/Views/material/_modal_non_gedung.php');
        $this->assertStringContainsString('Catatan Keluar Non-Gedung — ', $modal);
        $this->assertStringContainsString('<th>Tanggal</th><th class="angka">Qty</th><th>Keterangan</th><th>Aksi</th>', $modal);
        $this->assertStringContainsString('bukaUbahMaterial(this)', $modal);
        $this->assertStringContainsString('data-gedung_id=', $modal);
        $this->assertStringNotContainsString('material/hapus', $modal);
        $this->assertStringContainsString('</span> Mengerti</button>', $modal);
        $this->assertStringContainsString('WHERE m.id = ? AND b.sekolah_id = ?', $material);
        $this->assertStringContainsString('sisaMinimumBahan($bahanId, $id', $material);
    }

    public function testDetailRekapKeluarPerGedung(): void
    {
        // Tombol Detail ikon mata tiap baris Rekap Keluar per Gedung
        // (keputusan AMWAL 23 Des 2026): modal catatan keluar bahan
        // itu ke gedung itu — No. Urut | Tanggal | Jlh Keluar |
        // Keterangan + Total sama angka Sudah Keluar. Hanya-baca.
        $root = rtrim(realpath(HOMEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $material = (string) file_get_contents($root . 'app/Controllers/Material.php');
        $this->assertStringContainsString('g.id AS gedung_id', $material);
        $this->assertStringContainsString('b.id AS bahan_id', $material);
        $this->assertStringContainsString("if ((int) (\$rk['gedung_id'] ?? 0) === (int) \$r['gedung_id'])", $material);
        $view = (string) file_get_contents($root . 'app/Views/material/index.php');
        $this->assertStringContainsString('modal-rekap-gedung-', $view);
        $this->assertStringContainsString("ikonSvg('mata')", $view);
        $this->assertStringContainsString("include('material/_modal_rekap_gedung')", $view);
        $modal = (string) file_get_contents($root . 'app/Views/material/_modal_rekap_gedung.php');
        $this->assertStringContainsString('Detail Keluar — ', $modal);
        $this->assertStringContainsString('<th class="angka">No. Urut</th><th>Tanggal</th><th class="angka">Jlh Keluar</th><th>Keterangan</th>', $modal);
        $this->assertStringContainsString('data-form-modal', $modal);
        $this->assertStringNotContainsString('material/hapus', $modal);
        $this->assertStringNotContainsString('bukaUbahMaterial', $modal);
        $this->assertStringContainsString('</span> Mengerti</button>', $modal);
    }
}
