<?php /* Partial spk/detail: panel Ketentuan Juknis Revitalisasi untuk paket ini (panel informasi). Isi ketentuan sama seperti sebelumnya, dipecah menjadi daftar poin terbaca (analisis kerapian 13 Des 2026); data-lipat-id versi baru agar bawaan terlipat berlaku lagi sesudah keadaan tersimpan lama. */ ?>
<details class="panel panel-lipat" data-lipat-id="spk-detail-ketentuan-juknis-v2">
  <summary>Ketentuan Juknis (Petunjuk Teknis) Revitalisasi untuk Paket Ini<?= tombol_info('modal-info-ketentuan-juknis', 'Informasi ketentuan Juknis') ?></summary>

  <ul class="kecil-teks" style="margin:0;padding-left:18px">
    <li>Nilai paket: <b><?= rp($nilai_paket) ?></b>.</li>
    <li>Bentuk surat pemesanan menurut nilai: <b><?= esc($ketentuan['dokumen']) ?></b>.</li>
    <li>Metode penetapan penyedia: <b><?= esc($ketentuan['metode']) ?></b> dengan calon penyedia minimal <b><?= (int) $ketentuan['min_penyedia'] ?></b>.</li>
    <li>Toko pembanding tercatat di Survei Harga untuk bahan paket ini: <b><?= (int) $pembanding ?> toko</b><?php if ($pembanding < (int) $ketentuan['min_penyedia']): ?> — <b style="color:#b91c1c">masih kurang dari minimum menurut Juknis, lengkapi di <a href="<?= base_url('survei') ?>">Survei Harga</a></b><?php endif; ?>.</li>
    <?php if ($nilai_paket <= 50000000): ?><li>Menurut Juknis, nilai sampai dengan 50 juta cukup dengan nota/kuitansi — SPK yang lebih lengkap seperti ini tetap boleh dipakai.</li><?php endif; ?>
    <?php if ($ketentuan['materai']): ?><li>Kuitansi pembayaran 5 juta ke atas wajib dibubuhi materai 10.000.</li><?php endif; ?>
  </ul>
</details>
<?= modal_info('modal-info-ketentuan-juknis', 'Informasi Ketentuan Juknis', '<p style="margin-top:0;text-align:left">Panel ini merangkum ketentuan Juknis (Petunjuk Teknis) Revitalisasi yang berlaku untuk nilai paket SPK ini: bentuk surat pemesanan, metode penetapan penyedia beserta jumlah calon penyedia minimum, dan kecukupan toko pembanding yang tercatat di Survei Harga. Ketentuan lengkapnya ada di dokumen Juknis program.</p>') ?>
