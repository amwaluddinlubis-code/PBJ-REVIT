<?php $tautanJurnal = 'invoice/jurnal' . (! empty($invoice_terpilih) ? '?invoice=' . (int) $invoice_terpilih : ''); ?>
<div class="dashboard-hero">
  <div>
    <span class="dashboard-kicker">Pusat kerja</span>
    <h1>Keuangan</h1>
    <p>Ringkasan uang masuk, tagihan, pembayaran, pajak, dan upah. Pencatatan tetap dilakukan di modul pemiliknya.</p>
  </div>
  <div class="dashboard-aksi">
    <?php if (($aksesMenu['invoice'] ?? true) !== false): ?><a class="tombol" href="<?= base_url($tautanJurnal) ?>">Catat Pembayaran</a><?php endif; ?>
    <?php if (($aksesMenu['buku-kas'] ?? true) !== false): ?><a class="tombol abu" href="<?= base_url('buku-kas') ?>">Buka Buku Kas</a><?php endif; ?>
  </div>
</div>
<div class="kartu-kpi">
  <div class="kpi"><div class="label">Invoice belum dibayar</div><div class="nilai"><?= rp($invoice['sisa']) ?></div><?php if (($aksesMenu['invoice'] ?? true) !== false): ?><a class="kecil-teks" href="<?= base_url($tautanJurnal) ?>"><?= (int) $invoice['belum'] ?> dari <?= (int) $invoice['jumlah'] ?> invoice · buka jurnal</a><?php endif; ?></div>
  <div class="kpi"><div class="label">Invoice sudah dibayar</div><div class="nilai"><?= rp($invoice['terbayar']) ?></div><?php if (($aksesMenu['invoice'] ?? true) !== false): ?><a class="kecil-teks" href="<?= base_url('invoice/jurnal') ?>">Lihat jurnal pembayaran</a><?php endif; ?></div>
  <div class="kpi"><div class="label">Dana diterima</div><div class="nilai"><?= rp($penerimaan) ?></div><?php if (($aksesMenu['penerimaan-dana'] ?? true) !== false): ?><a class="kecil-teks" href="<?= base_url('penerimaan-dana') ?>">Kelola penerimaan</a><?php endif; ?></div>
  <div class="kpi"><div class="label">Pajak belum disetor</div><div class="nilai"><?= rp($pajak_belum_setor) ?></div><?php if (($aksesMenu['bukti-setor'] ?? true) !== false): ?><a class="kecil-teks" href="<?= base_url('bukti-setor') ?>">Kelola bukti setor</a><?php endif; ?></div>
</div>
<div class="panel" aria-label="Jalur pencatatan keuangan">
  <h2 style="margin-top:0">Pilih pekerjaan</h2>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:8px">
    <?php if (($aksesMenu['invoice'] ?? true) !== false): ?><a class="panel" style="margin:0;text-decoration:none" href="<?= base_url('invoice') ?>"><strong>Invoice &amp; Pembayaran</strong><span class="kecil-teks" style="display:block;margin-top:4px">Catat tagihan, lalu bayar melalui satu Jurnal Pembayaran.</span></a><?php endif; ?>
    <?php if (($aksesMenu['penerimaan-dana'] ?? true) !== false): ?><a class="panel" style="margin:0;text-decoration:none" href="<?= base_url('penerimaan-dana') ?>"><strong>Penerimaan Dana</strong><span class="kecil-teks" style="display:block;margin-top:4px">Catat pencairan tahap 1 atau tahap 2.</span></a><?php endif; ?>
    <?php if (($aksesMenu['upah'] ?? true) !== false): ?><a class="panel" style="margin:0;text-decoration:none" href="<?= base_url('upah') ?>"><strong>Pembayaran Upah</strong><span class="kecil-teks" style="display:block;margin-top:4px">Catat Pekerja dan Tukang dalam satu transaksi.</span></a><?php endif; ?>
    <?php if (($aksesMenu['bukti-setor'] ?? true) !== false): ?><a class="panel" style="margin:0;text-decoration:none" href="<?= base_url('bukti-setor') ?>"><strong>Bukti Setor &amp; Pajak</strong><span class="kecil-teks" style="display:block;margin-top:4px">Setor pajak dan sisa dana dengan jejak audit.</span></a><?php endif; ?>
  </div>
</div>
<div class="panel">
  <h2 style="margin-top:0">Buku yang sedang berjalan</h2>
  <?php if (! empty($bulan_terbuka)): ?>
    <p style="margin:0">Bulan terbuka: <strong><?= esc($bulan_terbuka['label'] ?? $bulan_terbuka['ym'] ?? '') ?></strong>. Semua pencatatan uang mengikuti bulan ini dan urutan pencatatan terakhir.</p>
  <?php else: ?>
    <p style="margin:0">Belum ada bulan terbuka. Buka Buku Kas untuk menyiapkan pembukuan.</p>
  <?php endif; ?>
  <p class="kecil-teks" style="margin-bottom:0">Total pembayaran upah tercatat: <strong><?= rp($upah) ?></strong>. Nilai ini sudah masuk Buku Kas sesuai sumbernya.</p>
  <?php if (($aksesMenu['buku-kas'] ?? true) !== false): ?><p style="margin-bottom:0"><a class="tombol kecil abu" href="<?= base_url('buku-kas#panel-tutup-buku') ?>">Tutup Buku Bulanan</a></p><?php endif; ?>
</div>
