# BUG-009 — Nota pelanggan lama tidak muncul di dropdown alokasi pengeluaran

Status: `DONE` · Prioritas: Medium · Commit/PR: [b8bd66e](https://github.com/sawal123/era_digital/commit/b8bd66e)

## Gejala dan reproduksi

Saat mencatat pengeluaran kategori "HPP/Bahan pesanan" pada halaman
`/expenses`, dropdown "Nota / Pelanggan" hanya menampilkan nota dari periode
terbaru (bulan berjalan). Nota dari bulan/tahun sebelumnya tidak dapat dicari
maupun dipilih.

Reproduksi pada database test: buat satu transaksi bertanggal tahun lalu
plus 201 transaksi baru, lalu buka `/expenses`. Pada kode lama, nota tahun
lalu tidak ada di props `transactions` halaman.

## Root cause berdasarkan source

- `ExpenseController::index()` memuat daftar nota untuk dropdown dengan
  `Transaction::...->latest()->limit(200)->get()`.
- Pencarian dropdown bersifat client-side (`SearchableSelect.vue` memfilter
  `props.options`), sehingga nota yang tidak terkirim ke halaman tidak akan
  pernah bisa dipilih.
- Batas 200 baris membuat nota terlama terpotong begitu riwayat transaksi
  melebihi 200, tanpa memperhatikan bulan/tahun.

## Perubahan

- Hapus `->limit(200)` pada query `transactions` di `ExpenseController::index()`
  agar seluruh nota tersedia pada dropdown, konsisten dengan `ReportController`
  yang juga memuat semua transaksi.

## Validasi

- Regression test baru `tests/Feature/ExpenseTransactionOptionsTest.php`:
  202 transaksi (1 dari tahun lalu, 201 terbaru) dan assert nota tahun lalu
  ada pada props `transactions`. Test gagal sebelum perbaikan dan lulus
  sesudahnya.
- `tests/Feature/ExpenseAllocationTest.php` 23 test lulus.
- Pint `--test` pada controller dan test lulus.

## Keterbatasan

- Perubahan hanya pada backend; dropdown tetap memfilter client-side sehingga
  daftar seluruh nota dimuat sekaligus ke halaman. Jika riwayat transaksi
  menjadi sangat besar, pencarian nota sebaiknya dipindah ke endpoint
  server-side (pagination/search API) sebagai tindak lanjut.
- Database operasional tidak diperiksa; pratinjau browser tidak diuji.
