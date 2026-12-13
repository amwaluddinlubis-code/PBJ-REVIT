<?php /* Partial bahan/index: panel Master Upah (tabel tarif, bulk, kosongkan, rapikan) + sub-partial duplikat & gabung manual.
   Tabel tarif dirender helper tabel_bantu() (data-cari tetap; saringan Alpine per baris via atribut tr). */ ?>
<details class="panel panel-lipat" data-lipat-id="master-upah" x-data="{
  kataUpah: '',
  terpilihUpah: [],
  pilihSemuaUpah(ev) {
    const ids = [...document.querySelectorAll('[data-pilih-upah]')].map((el) => el.value);
    if (ev.target.checked) this.terpilihUpah = [...new Set([...this.terpilihUpah, ...ids])];
    else this.terpilihUpah = this.terpilihUpah.filter((id) => !ids.includes(id));
  },
  kirimBulkUpah() {
    const form = document.getElementById('form-bulk-upah');
    const wadahIds = document.getElementById('ids-upah');
    wadahIds.innerHTML = '';
    this.terpilihUpah.forEach((id) => {
      const inp = document.createElement('input');
      inp.type = 'hidden'; inp.name = 'ids[]'; inp.value = id;
      wadahIds.appendChild(inp);
    });
    form.dataset.konfirmasi = 'Hapus ' + this.terpilihUpah.length + ' jenis tenaga terpilih dari Master Upah? Pembayaran lama tidak berubah.';
    form.requestSubmit();
  }
}">
  <summary>Master Upah — Referensi Tarif Tenaga Kerja <span class="kecil-teks">(<?= (int) $totalUpah ?> jenis)</span><?= tombol_info('modal-info-master-upah', 'Informasi master upah') ?></summary>
  <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 10px">
    <input type="search" placeholder="Saring jenis tenaga…" x-model="kataUpah" style="flex:1;min-width:200px">
    <form id="form-bulk-upah" method="post" action="<?= base_url('bahan/upah-hapus-massal') ?>" data-konfirmasi-judul="Hapus Jenis Tenaga Terpilih" data-konfirmasi-tombol="Ya, Hapus" style="display:inline">
      <?= csrf_field() ?>
      <span id="ids-upah"></span>
      <button type="button" class="bahaya-garis" :disabled="terpilihUpah.length === 0" @click="kirimBulkUpah()"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Hapus Terpilih (<span x-text="terpilihUpah.length">0</span>)</button>
    </form>
    <form method="post" action="<?= base_url('bahan/upah-rapikan') ?>" data-konfirmasi="Rapikan Master Upah menjadi 2 jenis saja? Semua varian Tukang (Batu, Kayu, Cat, Las, Listrik, Besi, dst.) digabung menjadi 'Tukang'; komponen Mandor & Kepala Tukang dihilangkan dari analisa dan semua Pekerja menjadi 'Pekerja' — nama & tautan komponen upah di semua analisa ikut diseragamkan, master lainnya dihapus lunak. Komponen bernama lain (mis. Peralatan) tidak diubah." data-konfirmasi-judul="Rapikan Master Upah — 2 Jenis" data-konfirmasi-tombol="Ya, Rapikan" style="display:inline">
      <?= csrf_field() ?>
      <button type="submit" title="Rapikan ke 2 Jenis (Pekerja &amp; Tukang)"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('gabung') ?></span> Rapikan 2 Jenis</button>
    </form>
  </div>
  <?php
  $barisUpah = [];
  foreach ($upah as $u) {
      $barisUpah[] = [
          'atribut' => 'data-jenis="' . esc(mb_strtolower($u['jenis']), 'attr') . '" x-show="kataUpah === \'\' || $el.dataset.jenis.includes(kataUpah.toLowerCase())"',
          'sel' => [
              ['html' => '<input type="checkbox" data-pilih-upah value="' . (int) $u['id'] . '" x-model="terpilihUpah" aria-label="Pilih jenis tenaga ' . esc($u['jenis'], 'attr') . '">'],
              (string) $u['jenis'],
              (string) ($u['satuan'] ?? 'OH'),
              ['teks' => rp($u['tarif']), 'angka' => true],
              ['html' => '<form class="inline" method="post" action="' . base_url('bahan/upah-perbarui/' . $u['id']) . '">' . csrf_field() . '<input type="text" inputmode="numeric" data-uang name="tarif" value="' . (int) $u['tarif'] . '" size="10"> <button class="kecil" type="submit">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('simpan') . '</span> Simpan</button></form>'],
              ['html' => '<form class="inline" method="post" action="' . base_url('bahan/upah-hapus/' . $u['id']) . '" data-konfirmasi="Hapus jenis tenaga ini dari Master Upah? Pembayaran lama tidak berubah.">' . csrf_field() . '<button class="kecil bahaya-garis" type="submit">' . '<span class="ikon-tombol" aria-hidden="true">' . ikonSvg('hapus') . '</span> Hapus</button></form>'],
          ],
      ];
  }
  if ($upah === []) {
      $barisUpah[] = ['sel' => [['teks' => 'Master upah masih kosong.', 'colspan' => 6]]];
  }
  echo tabel_bantu([
      'cari' => 'Cari jenis tenaga…',
      'kolom' => [
          ['judul_html' => '<input type="checkbox" title="Pilih semua jenis tenaga" @change="pilihSemuaUpah($event)">', 'lebar' => '34px'],
          ['judul' => 'Jenis Tenaga'],
          ['judul' => 'Satuan'],
          ['judul' => 'Tarif', 'angka' => true],
          ['judul' => 'Ubah Tarif', 'lebar' => '300px'],
          ['judul' => ''],
      ],
      'baris' => $barisUpah,
  ]);
  ?>
  <form method="post" action="<?= base_url('bahan/upah-simpan') ?>" style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;align-items:end">
    <?= csrf_field() ?>
    <label>Jenis tenaga baru <input type="text" name="jenis" required placeholder="mis. Tukang Batu"></label>
    <label>Satuan <input type="text" name="satuan" value="OH" size="5"></label>
    <label>Tarif (Rp) <input type="text" inputmode="numeric" data-uang name="tarif" required placeholder="mis. 93578"></label>
    <button type="submit" class="kecil" title="Tambah ke Master Upah"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('tambah') ?></span> Tambah Upah</button>
  </form>

<?= $this->include('bahan/_upah_duplikat') ?>

<?= $this->include('bahan/_upah_gabung') ?>
  <div class="zona-bahaya"><strong>Zona bahaya</strong>
    <form method="post" action="<?= base_url('bahan/upah-kosongkan') ?>" data-konfirmasi="Kosongkan Master Upah sekolah ini? Semua <?= (int) $totalUpah ?> jenis tenaga aktif akan dihapus (hapus lunak). Pembayaran upah yang sudah tercatat tidak berubah." data-konfirmasi-judul="Kosongkan Master Upah" data-konfirmasi-tombol="Ya, Kosongkan" style="display:inline">
      <?= csrf_field() ?>
      <button type="submit" class="bahaya-garis"><span class="ikon-tombol" aria-hidden="true"><?= ikonSvg('hapus') ?></span> Kosongkan Master Upah</button>
    </form>
  </div>
</details>
<?= modal_info('modal-info-master-upah', 'Informasi Master Upah', '<p style="margin-top:0;text-align:left">Satu jenis tenaga = satu tarif acuan. Master ini dipakai modul Upah saat mencatat pembayaran dan menjadi acuan komponen upah pada analisa. Menambah jenis dengan nama yang sama akan ditolak.</p>') ?>
<?= modal_info('modal-info-gabung-jenis-upah', 'Informasi Gabung Jenis Upah', '<p style="margin-top:0;text-align:left">Untuk jenis yang namanya berbeda tetapi pekerjaannya sama (mis. "Kepala Tukang batu" dan "Kepala Tukang cat" dilebur ke "Kepala Tukang"): pilih jenis tujuan, centang jenis yang dilebur, lalu gabungkan. Komponen analisa dan riwayat pembayaran berjenis sumber ikut berubah menjadi jenis tujuan, dan baris sumber dihapus dari master.</p>') ?>
