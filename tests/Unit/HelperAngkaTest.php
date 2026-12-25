<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Helper angka bersama di app/Common.php: parser isian Indonesia
 * (angkaIndo/desimalIndo/uangIndo), formatter tampilan
 * (vol/persen/des2), format polos isian (polos), dan stempel
 * waktu simpan (waktuDb). Murni fungsi — tidak menyentuh DB.
 */
class HelperAngkaTest extends CIUnitTestCase
{
    public function testAngkaIndoBerpemisahRibuan(): void
    {
        $this->assertSame(1500000.5, angkaIndo('1.500.000,50'));
        $this->assertSame(1500000.0, angkaIndo('1500000'));
        $this->assertSame(2500.0, angkaIndo('2.500'));
        $this->assertSame(0.0, angkaIndo(''));
        $this->assertSame(0.0, angkaIndo(null));
        // Titik selalu pemisah ribuan (perilaku lama yang dipertahankan).
        $this->assertSame(85.0, angkaIndo('0.85'));
        // Regresi harga Tanah Urug SPK 017: 200 -> 200.000 kembali 200.
        $this->assertSame(200000.0, angkaIndo('200.000'));
        $this->assertSame(200000.0, angkaIndo('200000'));
        $this->assertSame(200000.0, angkaIndo('200.000,00'));
        $this->assertSame(200000.0, angkaIndo('Rp 200.000'));
        $this->assertSame(1500.5, angkaIndo('1.500,50'));
    }

    public function testDesimalIndoKomaDanTitik(): void
    {
        $this->assertSame(0.85, desimalIndo('0,85'));
        $this->assertSame(0.85, desimalIndo('0.85'));
        $this->assertSame(12.0, desimalIndo('12'));
        $this->assertSame(0.0, desimalIndo(''));
    }

    public function testUangIndoRupiahBulat(): void
    {
        $this->assertSame(1500000.0, uangIndo('Rp 1.500.000'));
        $this->assertSame(1500000.0, uangIndo('1500000'));
        $this->assertSame(0.0, uangIndo(''));
        // Sen dibulatkan, bukan terbaca digit ribuan (regresi 22 Des 2026).
        $this->assertSame(200000.0, uangIndo('200.000,00'));
        $this->assertSame(200000.0, uangIndo('Rp 200.000'));
        $this->assertSame(1500.0, uangIndo('1500,49'));
    }

    public function testVolMemangkasNolEkor(): void
    {
        $this->assertSame('1.234,5', vol(1234.5));
        $this->assertSame('3', vol(3.0));
        $this->assertSame('0,25', vol(0.25));
        $this->assertSame('1.000', vol(1000));
        $this->assertSame('0', vol(0));
        $this->assertSame('1,23', vol(1.23456, 2));
        $this->assertSame('1.234,5678', vol(1234.5678, 4));
    }

    public function testPersenSatuDesimal(): void
    {
        $this->assertSame('75,5', persen(75.5));
        $this->assertSame('100,0', persen(100));
        $this->assertSame('0,0', persen(0));
    }

    public function testPersenPerubahanKecilTidakJadiNol(): void
    {
        // Kasus audit Dashboard: -47.054 dari BOQ 641.840.000 terbaca (0,0%).
        $this->assertSame('−0,01', persenPerubahan(-47054, 641840000));
        $this->assertSame('+<0,01', persenPerubahan(1000, 641840000));
        $this->assertSame('+1,4', persenPerubahan(14, 1000));
        // Tanda ikut nilai (audit Dashboard 22 Des 2026): −3.417.103 tampil (−0,5%).
        $this->assertSame('−0,5', persenPerubahan(-3417103, 641840000));
        $this->assertSame('0,0', persenPerubahan(0, 1000));
        $this->assertSame('0,0', persenPerubahan(5, 0));
    }

    public function testDes2TepatDuaDesimal(): void
    {
        $this->assertSame('1.234,50', des2(1234.5));
        $this->assertSame('3,00', des2(3.0));
        $this->assertSame('0,25', des2(0.25));
        $this->assertSame('1.000,00', des2(1000));
        $this->assertSame('0,00', des2(0));
        $this->assertSame('21.414,32', des2(21414.319));
    }

    public function testPolosTitikDesimalTanpaRibuan(): void
    {
        // Bulat: nol ekor dan titik ikut terbuang.
        $this->assertSame('3', polos(3.0));
        $this->assertSame('0', polos(0));
        // Desimal dipertahankan dengan titik mesin.
        $this->assertSame('0.25', polos(0.25));
        $this->assertSame('1234.5', polos(1234.5));
        // Angka besar TANPA pemisah ribuan (beda dari vol()).
        $this->assertSame('1500000.5', polos(1500000.5));
        $this->assertSame('1000', polos(1000));
        // Jumlah desimal maksimum bisa diatur per situs (3 bawaan, 4 di beberapa view).
        $this->assertSame('1.235', polos(1.23456));
        $this->assertSame('1.2346', polos(1.23456, 4));
        $this->assertSame('2.5', polos(2.5, 4));
        // Tepi: membulat ke nol tetap tampil '0' (termasuk negatif
        // yang membulat ke nol — number_format PHP 8 melepas tandanya),
        // dan negatif biasa mempertahankan tanda minusnya.
        $this->assertSame('0', polos(0.0004, 3));
        $this->assertSame('0', polos(-0.00001, 4));
        $this->assertSame('-2.5', polos(-2.5, 4));
    }

    public function testToleransiDesimalSisaBahan(): void
    {
        // Regresi B048 Kayu Kelas III Balok (22 Des 2026): terpakai
        // 2,25 dari RAB 2,25 tampil sama tetapi panel Perlu Perhatian
        // dan status Melebihi RAB berbunyi karena galat float.
        $this->assertFalse(qtyLebih(2.2500000001, 2.25));
        $this->assertFalse(qtyNegatif(2.25 - 2.2500000001));
        $this->assertSame('Sudah penuh', statusSisaBahan(2.25, 2.2500000001));
        $this->assertSame('0,00', des2(2.25 - 2.2500000001));
        $this->assertSame('0', vol(2.25 - 2.2500000001, 2));
        // Kelebihan nyata 0,01 tetap diperingatkan.
        $this->assertTrue(qtyLebih(2.26, 2.25));
        $this->assertTrue(qtyNegatif(2.25 - 2.26));
        $this->assertSame('Melebihi RAB', statusSisaBahan(2.25, 2.26));
        // Status lain tidak berubah.
        $this->assertSame('Tidak ada kebutuhan', statusSisaBahan(0, 0));
        $this->assertSame('Sebagian', statusSisaBahan(2.25, 1.0));
        $this->assertSame('Belum masuk SPK', statusSisaBahan(2.25, 0));
        // Penjaga keluar & lencana stok memakai toleransi yang sama.
        $this->assertSame([], peringatanPenjagaKeluar(2.2500000001, 'RKB', ['butuh' => 2.25, 'sisa' => 2.25], 10.0, 2.25, 'm3'));
        $this->assertCount(1, peringatanPenjagaKeluar(2.26, 'RKB', ['butuh' => 2.25, 'sisa' => 2.25], 10.0, 2.25, 'm3'));
        $this->assertNull(statusStokMenipis(2.2500000001, 2.25));
        $this->assertNotNull(statusStokMenipis(2.24, 2.25));
        // Situs perbandingan utama memakai helper bersama.
        $dashboard = file_get_contents(APPPATH . 'Controllers/Dashboard.php');
        $sisa      = file_get_contents(APPPATH . 'Views/material/sisa.php');
        $laporan   = file_get_contents(APPPATH . 'Controllers/Laporan.php');
        $this->assertStringContainsString('qtyLebih($t[\'terpakai\'], $qtyRab)', $dashboard);
        $this->assertStringContainsString('statusSisaBahan(', $sisa);
        $this->assertStringContainsString('statusSisaBahan(', $laporan);
    }

    public function testWaktuDbFormatDanKesegaran(): void
    {
        $sebelum = date('Y-m-d H:i:s');
        $w       = waktuDb();
        $sesudah = date('Y-m-d H:i:s');
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $w);
        // Sama dengan date('Y-m-d H:i:s') polos (toleransi pergantian detik).
        $this->assertTrue($w === $sebelum || $w === $sesudah, "waktuDb() = {$w}, di luar [{$sebelum}, {$sesudah}]");
    }

    public function testIkonKpiSatuPerKartu(): void
    {
        // Ikon baru KPI terdaftar dan terbungkus kotak tint.
        foreach (['bank', 'masuk', 'keluar-uang', 'uang', 'kunci', 'sisa'] as $k) {
            $html = ikonKpi($k);
            $this->assertStringContainsString('class="kpi-ikon"', $html);
            $this->assertStringContainsString('<svg', $html);
            $this->assertStringNotContainsString('<svg viewBox="0 0 24 24"></svg>', $html, "ikon {$k} kosong");
        }
        // Seluruh kartu KPI di semua view tepat satu ikonKpi().
        $kartu = 0;
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(APPPATH . 'Views'));
        foreach ($it as $berkas) {
            if (! $berkas->isFile() || $berkas->getExtension() !== 'php') {
                continue;
            }
            $isi = file_get_contents($berkas->getPathname());
            // Karakter kontrol tidak boleh masuk view: penggantian
            // regex ikon KPI 22 Des 2026 pernah memakan label kartu
            // Biaya Non-Gedung dan menyisakan \x02 + </div> yatim,
            // sehingga panel KPI dan isi halaman di bawahnya rusak.
            $this->assertDoesNotMatchRegularExpression('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $isi, $berkas->getFilename());
            if (preg_match_all('/<div class="kpi(?:-kartu)?">(.*?)<div class="(?:nilai|kpi-nilai)/s', $isi, $m)) {
                foreach ($m[1] as $kepala) {
                    $kartu++;
                    $this->assertSame(1, substr_count($kepala, 'ikonKpi('), $berkas->getFilename());
                    // Kepala kartu wajib memuat label utuh, bukan
                    // sisa label sesudah ikon.
                    $this->assertMatchesRegularExpression('/<div class="(?:label|kpi-label)">.+<\/div>/s', $kepala, $berkas->getFilename());
                }
            }
        }
        $this->assertGreaterThanOrEqual(63, $kartu);
        // Ikon ::before lama dimatikan bila ikon eksplisit ada (anti ganda).
        $css = file_get_contents(FCPATH . 'assets/app.css');
        $this->assertStringContainsString('.kpi:has(> .kpi-ikon)::before', $css);
        // Tabel Biaya Non-Gedung 12 kolom dimuat selebar panel agar
        // kolom Aksi terlihat tanpa geser kanan (25 Des 2026):
        // layout tetap + lebar persen, bukan min-width 1180px.
        $this->assertStringContainsString('.biaya-data table.tabel-biaya{table-layout:fixed;width:100%;min-width:920px}', $css);
        $this->assertStringNotContainsString('table.tabel-biaya{min-width:1180px}', $css);
        // Panah urut header tabel hanya satu sumber: CSS ::after dari
        // aria-sort. paginasi.js tidak boleh menambah span panah lagi
        // (ikon ganda ▲ ▲, keluhan AMWAL 25 Des 2026).
        $this->assertStringContainsString('th[aria-sort="ascending"]::after', $css);
        $this->assertStringContainsString('th[aria-sort="descending"]::after', $css);
        $js = file_get_contents(FCPATH . 'assets/paginasi.js');
        $this->assertStringNotContainsString('panah-urut', $js);
        $this->assertStringContainsString("setAttribute('aria-sort'", $js);
        // Kolom Aksi sticky ikut hover baris + tint baris BAB (opak),
        // bukan putih sendiri (keluhan AMWAL 25 Des 2026).
        $this->assertStringContainsString('table.tabel-boq tbody tr:hover td:last-child', $css);
        $this->assertStringContainsString('table.tabel-boq tbody tr.baris-bab td:last-child{background:#eef4fe}', $css);
        $this->assertStringContainsString('table.tabel-boq tbody tr.baris-bab:hover td:last-child{background:#e2ebfe}', $css);
        // Baris BAB adalah judul segmen: klik header hanya mengurutkan
        // di dalam bab, pekerjaan tidak tercerai dari babnya; kolom
        // Aksi tidak bisa diurutkan (keluhan AMWAL 25 Des 2026).
        $this->assertStringContainsString("tr.classList.contains('baris-bab')", $js);
        $this->assertStringContainsString("=== 'AKSI') return;", $js);
        $this->assertStringContainsString('function pulihkanUrut()', $js);
        // Langkah 1 Rencana Belanja: hanya sisa volume > 5% yang bisa
        // dipilih; realisasi >= 95% nonaktif + diurutkan ke belakang,
        // dijaga juga di server (keputusan AMWAL 25 Des 2026).
        $rencana = file_get_contents(APPPATH . 'Controllers/Rencana.php');
        $this->assertStringContainsString('bisa_dipilih', $rencana);
        $this->assertStringContainsString('uasort(', $rencana);
        $viewRencana = file_get_contents(APPPATH . 'Views/rencana/index.php');
        $this->assertStringContainsString('Selesai <?= persen(', $viewRencana);
        $this->assertStringContainsString('pilih_pekerjaan[]"]:not(:disabled)', $viewRencana);
    }
}
