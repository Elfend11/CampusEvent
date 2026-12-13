# Panduan Demo Final — CampusEvent

Dokumen ini adalah skenario presentasi, bukan spesifikasi baru. Semua angka di bagian
akhir berasal dari eksekusi nyata pada 2026-12-05; tidak ada benchmark yang dikarang.

Acuan kebutuhan: `REQUIREMENTS.md` §12.4 (Final Presentation) dan `HARD_PROBLEM.md`.

## 1. Persiapan

Pastikan backend dan frontend berjalan:

```sh
cd backend
php artisan serve --host=127.0.0.1 --port=8001
```

```sh
cd frontend
npm run dev
```

Periksa kesehatan API:

```sh
curl http://127.0.0.1:8001/api/v1/health
```

Akun dan data:

- Super Admin dibuat oleh `DatabaseSeeder` dari variabel `SEED_SUPER_ADMIN_*` di
  `backend/.env`.
- `DemoAccountsSeeder` adalah seeder idempoten khusus development untuk akun Admin,
  User, dan CIO demo. Seeder tidak boleh dipakai sebagai mekanisme provisioning
  production.
- Mahasiswa mendaftar sendiri di `/register` lalu memverifikasi OTP di `/verify-email`.
- Staff adalah User yang menerima undangan CIO untuk event tertentu. `event_officers`
  dan invitation terkini harus berstatus `ACCEPTED` sebelum Staff dapat membuka
  halaman check-in. `/register/officer` adalah jalur legacy dan tidak boleh
  digunakan sebagai onboarding Staff baru.
- Event demo dapat ditambahkan secara aditif dan idempoten bila database sudah memiliki
  organisasi aktif: `php artisan db:seed --class=DemoEventsSeeder`.

Jangan menjalankan `migrate:fresh`, reset database, atau DROP pada database development
`campusevent`. Semua runner concurrency membuat database sementara sendiri.

## 2. Checklist presentasi

| Yang harus ditunjukkan (REQUIREMENTS §12.4) | Cara menunjukkan |
|---|---|
| Gambaran sistem dan arsitektur | `docs/ARCHITECTURE.md`; jelaskan 3-tier, transaksi, dan row lock |
| Fitur utama | Skenario A–E di bawah |
| Implementasi transaksi ACID | `docs/HARD_PROBLEM.md` §1, `TransactionIntegrityTest`, `PaymentTest` |
| Demonstrasi 100 permintaan / 5 tiket | Skenario F (`php tests/Concurrency/run.php`) |
| Hasil pengujian dan evaluasi | Bagian 10 dan `docs/HARD_PROBLEM.md` §2 |

## 3. Skenario A — Registrasi mahasiswa dan distribusi kuota

1. Masuk sebagai mahasiswa, buka `/events`, pilih event gratis.
2. Klik daftar. Sistem membuat registrasi `CONFIRMED` dan tiket `ACTIVE` dalam satu transaksi.
3. Buka `/tickets`; tiket dan QR/token tampil.
4. Buka detail event; `sold_count` bertambah satu dan sisa kuota berkurang satu.

Yang ditekankan: kuota diperiksa ulang setelah baris event dikunci, bukan dari nilai yang
dibaca form.

## 4. Skenario B — Kuota hampir habis dan penolakan

1. Gunakan event dengan kapasitas kecil.
2. Daftarkan mahasiswa sampai kuota tersisa satu, lalu satu mahasiswa terakhir.
3. Coba daftar lagi sebagai mahasiswa lain.

Hasil yang diharapkan: pendaftaran terakhir ditolak `409 Kuota tiket sudah habis.` Tidak ada
baris registrasi atau tiket tambahan, dan counter tidak melewati kapasitas.

## 5. Skenario C — Pembayaran simulasi dan penerbitan tiket

1. Daftar pada event berbayar. Registrasi menjadi `PENDING`, `reserved_count` bertambah,
   dan pembayaran `PENDING` dibuat.
2. Buka `/payments/{id}`, konfirmasi pembayaran simulasi.
3. Sistem memindahkan satu unit dari `reserved_count` ke `sold_count`, menandai pembayaran
   `PAID`, dan menerbitkan tepat satu tiket.
4. Konfirmasi ulang pembayaran yang sama: sistem mengembalikan tiket yang sudah ada, bukan
   membuat tiket baru.

## 6. Skenario D — Reservasi kedaluwarsa

Reservasi berbayar memiliki batas 10 menit. Untuk demo tanpa menunggu, tunjukkan bukti
proses-level yang aman dan terisolasi:

```sh
cd backend
php tests/Concurrency/run_expiry.php
```

Hasil aktual: 10 proses expiry bersamaan, 5 reservasi kedaluwarsa, tepat 5 pelepasan kuota,
`reserved_count=0`, `sold_count=0`, dan 0 tiket. Ini membuktikan kuota tidak dilepas dua kali.

## 7. Skenario E — QR check-in sah dan tidak sah

1. Masuk sebagai Staff yang memiliki assignment dan undangan terkini berstatus
   `ACCEPTED`, buka `/staff/organizations`, pilih event, lalu buka pemindai QR.
2. Masukkan token tiket yang valid. Attendance tercatat satu kali dan tiket menjadi `USED`.
3. Pindai token yang sama lagi: ditolak `409 Tiket sudah digunakan untuk check-in.`
4. Coba token tidak valid: `404 Tiket tidak ditemukan.`
5. Coba sebagai petugas yang tidak ditugaskan: `403 Anda tidak ditugaskan pada event ini.`

Varian bersamaan dibuktikan oleh:

```sh
php tests/Concurrency/run_checkin.php
```

Hasil aktual: 20 percobaan bersamaan, 1 sukses, 19 ditolak `409`, 1 attendance.

## 8. Skenario F — Hard Problem: 100 permintaan, 5 tiket

Ini adalah demonstrasi utama. Jalankan dari `backend/`:

```sh
php tests/Concurrency/run.php
```

Runner membuat database sementara, menyiapkan 100 pengguna dan satu event berkapasitas 5,
melepas 100 proses worker melalui satu barrier, lalu memeriksa database.

Hasil aktual 2026-12-05:

| Mode | Berhasil | Ditolak 409 | Keadaan akhir |
|---|---:|---:|---|
| Berbayar (reservasi) | 5 | 95 | `reserved_count=5`, `sold_count=0`, 5 registrasi, 5 pembayaran, 0 tiket |
| Gratis (tiket langsung) | 5 | 95 | `sold_count=5`, `reserved_count=0`, 5 registrasi, 5 tiket, 0 pembayaran |

Runner gagal dengan exit non-zero jika jumlah sukses bukan 5, jumlah ditolak bukan 95,
`reserved_count + sold_count > capacity`, atau ada counter negatif. Skenario gratis juga
menunjukkan total tiket terbit = 5 sesuai `REQUIREMENTS.md` §10.1.

## 9. Skenario G — Concurrency pendukung

```sh
php tests/Concurrency/run_payment.php  # 10 konfirmasi bersamaan -> tepat 1 tiket
php tests/Concurrency/run_checkin.php  # 20 scan token sama -> tepat 1 attendance
php tests/Concurrency/run_expiry.php   # 10 proses expiry -> tepat 5 pelepasan kuota
php tests/Concurrency/run_capacity.php # registrasi vs. update kapasitas -> invariant tetap
```

`run_capacity.php` tidak mematok jumlah pemenang karena hasilnya bergantung pada urutan lock.
Yang dipatok adalah invariant: `sold_count <= capacity`, `sold_count` sama dengan jumlah
registrasi sukses, dan `reserved_count=0`. Contoh hasil aktual: 8 registrasi sukses, 1 update
kapasitas sukses, `capacity=8`, `sold=8`.

## 10. Pemeriksaan konsistensi database

Setelah demo, tunjukkan bahwa database development tidak berubah karena runner concurrency
(hanya database sementara yang dibuat dan dihapus):

```sql
SELECT COUNT(*) FROM campusevent.registrations;
SELECT COUNT(*) FROM campusevent.tickets;
SELECT COUNT(*) FROM campusevent.attendances;
SELECT id, capacity, reserved_count, sold_count
FROM campusevent.events
WHERE reserved_count + sold_count > capacity; -- harus kosong
```

Runner juga menolak nama database yang tidak cocok dengan allowlist
`campusevent_test_*`, menolak host non-loopback (kecuali alias CI `mysql`), dan tidak pernah
menjalankan `DROP DATABASE IF EXISTS`.

## 11. Demo alternatif tanpa UI

Jika frontend tidak tersedia saat presentasi, bukti tetap dapat ditunjukkan dari terminal:

```sh
cd backend
php artisan test --filter=EndToEndFlowTest
php artisan test --filter=TransactionIntegrityTest
php tests/Concurrency/run.php
```

Ini mencakup alur end-to-end, rollback ACID, dan skenario 100/5.

## 12. Bukti aktual terakhir (2026-12-05)

- Backend: **181 tests, 1014 assertions lulus** pada MySQL InnoDB.
- Frontend: **38 tests lulus di 10 file**; `npm run build` berhasil.
- Hard problem `run.php`: 5 sukses / 95 ditolak pada mode berbayar dan gratis; tanpa
  overselling, tiket ganda, check-in ganda, atau kuota negatif.
- `run_payment.php`, `run_checkin.php`, `run_expiry.php`, dan `run_capacity.php`: PASS.
- Database development `campusevent` tidak berubah dan tidak ada database/gate/proses
  sementara yang tersisa setelah run.

Bukti lokal ini bukan bukti CI. Status CI terverifikasi terakhir ada di
`docs/PORTFOLIO.md` §12–§13 dan `docs/HARD_PROBLEM.md`.

## 13. Paket UAS lokal (2026-12-13)

Gunakan [`demo/DEMO-GUIDE.md`](demo/DEMO-GUIDE.md) untuk menyiapkan database
lokal terisolasi, akun fiktif, dan server; [`demo/DEMO-SCRIPT.md`](demo/DEMO-SCRIPT.md)
untuk alur presentasi; dan [`demo/DEMO-RESULTS.md`](demo/DEMO-RESULTS.md) untuk
bukti yang benar-benar dijalankan pada 2026-12-13. Data lama di Bagian 12 tetap
merupakan hasil historis pada 2026-12-05 dan bukan hasil terbaru.

`DemoPresentationSeeder` membuat skenario event berjalan, hampir habis, dan
terjual habis dengan service aplikasi. Target dibatasi ke MySQL loopback
`campusevent_demo*` atau database test `campusevent_test*`; jangan gunakan
database operasional `campusevent`, dan jangan menjalankan `migrate:fresh`,
`db:wipe`, atau reset untuk menyiapkan demo.

Pengujian konkurensi baru menjalankan kasus lebih ketat: kapasitas 100, 95
terjual sebelum worker dilepas, lalu 100 permintaan serentak untuk lima tiket.
Laporan dan 100 hasil permintaan tersimpan ada di
[`demo/OVERSelling-TEST-REPORT.md`](demo/OVERSelling-TEST-REPORT.md).
Acceptance lokal dan blocker eksternal dicatat di
[`FINAL-DEMO-ACCEPTANCE.md`](FINAL-DEMO-ACCEPTANCE.md); ini tidak menyatakan
staging atau production siap.
