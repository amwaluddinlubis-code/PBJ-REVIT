<?php $tautanJurnal = 'invoice/jurnal' . (! empty($invoice_terpilih) ? '?invoice=' . (int) $invoice_terpilih : ''); ?>
<div class="dashboard-hero">
  <div>
    <span class="dashboard-kicker">Pusat kerja</span>
    <h1>Keuangan</h1>
    <p>Ringkasan uang masuk, tagihan, pembayaran, pajak, dan upah. Pencatatan tetap dilakukan di modul pemiliknya.</p>
  </div>
  <div class="dashboard-aksi">
    <?php if (($aksesMenu['invoice'] ?? true) !== false): ?><a class="tombol" href="<?= base_url($tautanJurnal) ?>"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('uang') ?></span> Catat Pembayaran</a><?php endif; ?>
    <?php if (($aksesMenu['buku-kas'] ?? true) !== false): ?><a class="tombol abu" href="<?= base_url('buku-kas') ?>" title="Buka Buku Kas"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('buku') ?></span> Buku Kas</a><?php endif; ?>
  </div>
</div>
<?php /* Ikon KPI keuangan sesuai labelnya: invoice belum dibayar =
   kuitansi, sudah dibayar = centang, dana diterima = panah masuk,
   pajak belum disetor = persen. Menimpa ikon generik .kpi::before. */ ?>
<style>
body:not(.login) .keuangan-kpi .kpi:nth-child(1)::before{background-color:#fdf3e0;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23b96f00' stroke-width='1.8'%3E%3Cpath d='M6 3h12v18l-2-1.5L14 21l-2-1.5L10 21l-2-1.5L6 21V3z'/%3E%3Cpath d='M9 8h6M9 12h6'/%3E%3C/svg%3E")}
body:not(.login) .keuangan-kpi .kpi:nth-child(2)::before{background-color:var(--ina-green-50,#eefbf0);background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23288034' stroke-width='1.8'%3E%3Ccircle cx='12' cy='12' r='9'/%3E%3Cpath d='m8.5 12.5 2.5 2.5 4.5-5'/%3E%3C/svg%3E")}
body:not(.login) .keuangan-kpi .kpi:nth-child(3)::before{background-color:var(--ta-biru-50,#e8f1fe);background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%230049b8' stroke-width='1.8'%3E%3Cpath d='M12 4v10m0 0 4-4m-4 4-4-4'/%3E%3Cpath d='M4 17v2a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-2'/%3E%3C/svg%3E")}
body:not(.login) .keuangan-kpi .kpi:nth-child(4)::before{background-color:#f1efff;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%235b3df0' stroke-width='1.8'%3E%3Cpath d='M19 5 5 19'/%3E%3Ccircle cx='7' cy='7' r='2.6'/%3E%3Ccircle cx='17' cy='17' r='2.6'/%3E%3C/svg%3E")}
html.gelap body:not(.login) .keuangan-kpi .kpi:nth-child(1)::before{background-color:rgba(238,160,4,.18);background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23f2c14e' stroke-width='1.8'%3E%3Cpath d='M6 3h12v18l-2-1.5L14 21l-2-1.5L10 21l-2-1.5L6 21V3z'/%3E%3Cpath d='M9 8h6M9 12h6'/%3E%3C/svg%3E")}
html.gelap body:not(.login) .keuangan-kpi .kpi:nth-child(2)::before{background-color:rgba(18,183,106,.18);background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%237ee2a0' stroke-width='1.8'%3E%3Ccircle cx='12' cy='12' r='9'/%3E%3Cpath d='m8.5 12.5 2.5 2.5 4.5-5'/%3E%3C/svg%3E")}
html.gelap body:not(.login) .keuangan-kpi .kpi:nth-child(3)::before{background-color:rgba(9,104,246,.20);background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%238fc1ff' stroke-width='1.8'%3E%3Cpath d='M12 4v10m0 0 4-4m-4 4-4-4'/%3E%3Cpath d='M4 17v2a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-2'/%3E%3C/svg%3E")}
html.gelap body:not(.login) .keuangan-kpi .kpi:nth-child(4)::before{background-color:rgba(91,61,240,.22);background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23b7a6ff' stroke-width='1.8'%3E%3Cpath d='M19 5 5 19'/%3E%3Ccircle cx='7' cy='7' r='2.6'/%3E%3Ccircle cx='17' cy='17' r='2.6'/%3E%3C/svg%3E")}
</style>
<div class="kartu-kpi keuangan-kpi">
  <div class="kpi"><div class="label">Invoice belum dibayar</div><div class="nilai">Rp <?= rp($invoice['sisa']) ?></div><?php if (($aksesMenu['invoice'] ?? true) !== false): ?><a class="kecil-teks" href="<?= base_url($tautanJurnal) ?>"><?= (int) $invoice['belum'] ?> dari <?= (int) $invoice['jumlah'] ?> invoice · buka jurnal</a><?php endif; ?></div>
  <div class="kpi"><div class="label">Invoice sudah dibayar</div><div class="nilai">Rp <?= rp($invoice['terbayar']) ?></div><?php if (($aksesMenu['invoice'] ?? true) !== false): ?><a class="kecil-teks" href="<?= base_url('invoice/jurnal') ?>">Lihat jurnal pembayaran</a><?php endif; ?></div>
  <div class="kpi"><div class="label">Dana diterima</div><div class="nilai">Rp <?= rp($penerimaan) ?></div><?php if (($aksesMenu['penerimaan-dana'] ?? true) !== false): ?><a class="kecil-teks" href="<?= base_url('penerimaan-dana') ?>">Kelola penerimaan</a><?php endif; ?></div>
  <div class="kpi"><div class="label">Pajak belum disetor</div><div class="nilai">Rp <?= rp($pajak_belum_setor) ?></div><?php if (($aksesMenu['bukti-setor'] ?? true) !== false): ?><a class="kecil-teks" href="<?= base_url('bukti-setor') ?>">Kelola bukti setor</a><?php endif; ?></div>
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
  <?php if (($aksesMenu['buku-kas'] ?? true) !== false): ?><p style="margin-bottom:0"><a class="tombol kecil abu" href="<?= base_url('buku-kas#panel-tutup-buku') ?>" title="Tutup Buku Bulanan"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('kunci') ?></span> Tutup Buku</a></p><?php endif; ?>
</div>
