// Tes fungsi murni pemilih tanggal dd/mm/yyyy (public/assets/tanggal.js).
// Jalankan: node tests/js/tanggal.test.js
'use strict';
const assert = require('assert');
const T = require('../../public/assets/tanggal.js');

// ISO -> tampilan dd/mm/yyyy
assert.strictEqual(T.isoKeDmy('2026-05-06'), '06/05/2026');
assert.strictEqual(T.isoKeDmy('2026-12-31'), '31/12/2026');
assert.strictEqual(T.isoKeDmy(''), '');
assert.strictEqual(T.isoKeDmy('06/05/2026'), '');
assert.strictEqual(T.isoKeDmy('2026-02-31'), '');

// Ketikan -> ISO (garis miring, strip, tanpa nol, tempelan ISO)
assert.strictEqual(T.dmyKeIso('06/05/2026'), '2026-05-06');
assert.strictEqual(T.dmyKeIso('06-05-2026'), '2026-05-06');
assert.strictEqual(T.dmyKeIso('6/5/2026'), '2026-05-06');
assert.strictEqual(T.dmyKeIso('2026-05-06'), '2026-05-06');
assert.strictEqual(T.dmyKeIso(' 06/05/2026 '), '2026-05-06');
// Tanggal mustahil ditolak, termasuk kabisat.
assert.strictEqual(T.dmyKeIso('31/02/2026'), '');
assert.strictEqual(T.dmyKeIso('29/02/2026'), '');
assert.strictEqual(T.dmyKeIso('29/02/2028'), '2028-02-29');
assert.strictEqual(T.dmyKeIso('29/02/2100'), '');
assert.strictEqual(T.dmyKeIso('06/13/2026'), '');
assert.strictEqual(T.dmyKeIso('00/05/2026'), '');
assert.strictEqual(T.dmyKeIso('06/05/26'), '');
assert.strictEqual(T.dmyKeIso(''), '');

// Masker bertahap
assert.strictEqual(T.maskerTanggal(''), '');
assert.strictEqual(T.maskerTanggal('0'), '0');
assert.strictEqual(T.maskerTanggal('05'), '05');
assert.strictEqual(T.maskerTanggal('050'), '05/0');
assert.strictEqual(T.maskerTanggal('0505'), '05/05');
assert.strictEqual(T.maskerTanggal('05052'), '05/05/2');
assert.strictEqual(T.maskerTanggal('05052026'), '05/05/2026');
assert.strictEqual(T.maskerTanggal('05/05/2026'), '05/05/2026');
assert.strictEqual(T.maskerTanggal('05052026999'), '05/05/2026');

// Rentang min/max inklusif
assert.strictEqual(T.dalamRentang('2026-05-01', '2026-05-01', '2026-05-31'), true);
assert.strictEqual(T.dalamRentang('2026-05-31', '2026-05-01', '2026-05-31'), true);
assert.strictEqual(T.dalamRentang('2026-04-30', '2026-05-01', '2026-05-31'), false);
assert.strictEqual(T.dalamRentang('2026-06-01', '2026-05-01', '2026-05-31'), false);
assert.strictEqual(T.dalamRentang('2026-05-06', '', ''), true);
assert.strictEqual(T.dalamRentang('bukan', '', ''), false);

// Geser bulan/tahun melintasi batas tahun
assert.deepStrictEqual(T.geserBulan(2026, 12, 1), { tahun: 2027, bulan: 1 });
assert.deepStrictEqual(T.geserBulan(2026, 1, -1), { tahun: 2025, bulan: 12 });
assert.deepStrictEqual(T.geserBulan(2026, 5, 12), { tahun: 2027, bulan: 5 });
assert.deepStrictEqual(T.geserBulan(2026, 5, -12), { tahun: 2025, bulan: 5 });

// Geser hari melintasi batas bulan/tahun/kabisat
assert.strictEqual(T.isoGeserHari('2026-05-06', 1), '2026-05-07');
assert.strictEqual(T.isoGeserHari('2026-05-01', -1), '2026-04-30');
assert.strictEqual(T.isoGeserHari('2026-12-31', 1), '2027-01-01');
assert.strictEqual(T.isoGeserHari('2028-02-28', 1), '2028-02-29');

// Kisi bulan: 6x7, Senin pertama, bulan tetangga di tepi.
// Mei 2026: 1 Mei 2026 = Jumat, jadi baris pertama mulai Senin 27 Apr.
const kisi = T.kisiBulan(2026, 5);
assert.strictEqual(kisi.length, 6);
kisi.forEach((minggu) => assert.strictEqual(minggu.length, 7));
assert.strictEqual(kisi[0][0].iso, '2026-04-27');
assert.strictEqual(kisi[0][0].bulanIni, false);
assert.strictEqual(kisi[0][4].iso, '2026-05-01');
assert.strictEqual(kisi[0][4].bulanIni, true);
assert.strictEqual(kisi[5][6].iso, '2026-06-07');
assert.strictEqual(kisi.flat().filter((s) => s.bulanIni).length, 31);
// Februari 2028 (kabisat): 29 hari bulan ini.
assert.strictEqual(T.kisiBulan(2028, 2).flat().filter((s) => s.bulanIni).length, 29);

console.log('tanggal.test.js: semua asersi lulus');
