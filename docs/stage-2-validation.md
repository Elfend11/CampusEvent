# CampusEvent Stage 2 validation

Tanggal pembaruan: 2026-12-13
Branch aktual: `checkpoint/pre-stage2-2026-12-12` (HEAD `0f696c7`)
Branch yang disebut pengguna: `docs/architecture-amendment` - tidak dilakukan switch.
Worktree tetap belum di-commit dan belum di-push.

## Status

- **Stage 2.1 functional remediation: COMPLETE.**
- **Stage 2 acceptance: ACCEPTED untuk scope fungsional yang dapat diuji otomatis.**
- **Manual browser, kamera/QR fisik, console, dan responsive viewport: NOT TESTED pada sesi ini.**
- **Blocker eksternal manual dicatat terpisah dan tidak dipakai untuk menyamarkan defect fungsional.**

**Catatan kronologi:** Baris migration D-10 di bawah adalah snapshot saat validasi Stage 2.1
dilakukan. D-10 kemudian diterapkan secara lokal setelah backup/restore terverifikasi. Status
terkini, clean migration replay, dan backup/restore terbaru dicatat di
[`FINAL-ACCEPTANCE-REPORT.md`](./FINAL-ACCEPTANCE-REPORT.md).

Seluruh defect fungsional Stage 2 yang ditemukan pada validasi sebelumnya sudah diperbaiki dan
diregresi. Tidak ada commit, push, merge, reset, restore, `migrate:fresh`, `db:wipe`, atau
perubahan data event/registrasi operasional pada sesi validasi ini. `php artisan migrate:status`
read-only pada 2026-12-13 mengonfirmasi migration `2026_12_13_100000_support_registration_history_and_cancellation_audits`
sudah berstatus Ran pada `campusevent`; `2026_12_13_110000_add_verified_email_change_support`
masih Pending. Status D-10 bukan bukti bahwa skemanya sudah diterapkan.

## Ruang lingkup Stage 2.1

1. P0: pembatalan registrasi oleh CIO berdasarkan `organizations.cio_user_id`, pengecualian Admin
   ter-audit, alasan wajib, idempotency, counter, tiket `VOID`, dan registrasi ulang baru.
2. P1: discoverability undangan Staff dari navigasi tanpa membuka akses operasional sebelum
   undangan diterima dan assignment valid.
3. P1: penanganan global HTTP 401 tanpa loop redirect, tanpa menghapus sesi pada 403/419/422/500,
   dan tetap mempertahankan intended redirect.
4. P1: mengaktifkan kembali `AdminCioTransfersView` sebagai route Admin yang nyata.
5. Verifikasi regresi Stage 2, build, Pint, diff check, dokumentasi, dan checklist.

## Defect Stage 2 dan status akhir

| # | Defect Stage 2 | Status akhir | Bukti |
|---|---|---|---|
| 1 | Dashboard mahasiswa menampilkan event organisasi nonaktif. | FIXED | `ReportService` memfilter organisasi `ACTIVE`; `ReportTest::test_student_dashboard_hides_events_from_inactive_organizations`. |
| 2 | `EventDetailView` menelan error status registrasi. | FIXED | State error dan alert baru; test `EventDetailView.test.js`. |
| 3 | `OrganizationDetailView` menampilkan baris email CIO kosong. | FIXED | Baris menyesatkan dihapus; resource tidak mengekspos email CIO. |
| 4 | Tombol kembali laporan mengarah ke route CIO-only untuk Staff. | FIXED | `ReportView` memilih `staff-organizations` untuk Staff dan `manage-events` untuk CIO; test role-aware. |
| 5 | Nama CIO tidak tampil pada daftar organisasi. | FIXED | Eager load `cio:id,name`; test nama CIO tanpa email. |
| 6 | Pembatalan registrasi CIO/Admin tidak dapat dicapai, tidak menerima alasan, dan tidak ber-audit. | FIXED | Policy berbasis `cio_user_id`, request alasan, audit append-only, migration histori, UI CIO, dan 30 test registrasi. |
| 7 | Undangan Staff hanya dapat dibuka jika kandidat mengetahui URL. | FIXED | Link `Undangan Staff` pada account menu untuk User/CIO dan primary nav untuk Staff; test navigasi. |
| 8 | Tidak ada penanganan global 401. | FIXED | Interceptor Axios, session-expiry handler, notice login, opt-out logout; test interceptor/session/auth. |
| 9 | Route `/admin/cio-transfers` hanya redirect sehingga view dan fitur recovery Admin mati. | FIXED | Route diaktifkan dengan guard `SUPER_ADMIN`; menu `Review Transfer CIO`; route/guard/nav test. |

## P0: pembatalan registrasi (D-07)

### Perilaku yang diimplementasikan

- Otorisasi `RegistrationPolicy::cancel()` memakai `organizations.cio_user_id` atau role
  `SUPER_ADMIN`. Role sintetis `ORGANIZATION_ADMIN` tidak lagi menjadi syarat pembatalan.
- `CancelRegistrationRequest` mewajibkan `reason` string 10 sampai 1000 karakter.
- `RegistrationService::cancel()` mengunci event, registrasi, payment, dan ticket dalam urutan yang
  konsisten. Status `EXPIRED` dan `CANCELLED` dikembalikan tanpa mutasi dan tanpa audit baru.
- `PENDING`: status menjadi `CANCELLED`, `reserved_count` berkurang tepat satu kali.
- `CONFIRMED`: status menjadi `CANCELLED`, `sold_count` berkurang tepat satu kali, tiket lama
  menjadi `VOID`, dan payment tetap tersimpan tanpa klaim refund.
- Audit `registration_cancellation_audits` mencatat registrasi, event, aktor, konteks aktor
  (`CIO` atau `ADMIN_EXCEPTION`), alasan, waktu, organization id, dan judul event. Tabel dilindungi
  trigger append-only untuk UPDATE dan DELETE.
- Migration mengganti unique `(event_id, user_id)` dengan generated `active_user_id` dan unique
  `(event_id, active_user_id)`. Nilainya `user_id` untuk `PENDING`/`CONFIRMED` dan `NULL` untuk
  status terminal. Ini memungkinkan histori terminal berulang tanpa mengaktifkan kembali row lama.
- Registrasi ulang setelah pembatalan membuat row registrasi baru dan tiket baru dengan ID, kode,
  dan token baru. Row lama tetap `CANCELLED`/`VOID`.

### Test pembatalan

`php artisan test --filter=RegistrationTest` - **30 passed (159 assertions)**.

Mencakup:

- CIO organisasi sendiri untuk `PENDING` dan `CONFIRMED`.
- CIO organisasi lain ditolak.
- Admin sebagai pengecualian beralasan dan ter-audit.
- Staff dan User biasa ditolak.
- Alasan kosong atau terlalu pendek ditolak tanpa mutasi.
- Pembatalan berulang idempoten dan tidak melepas kuota dua kali.
- Counter `reserved_count`/`sold_count`, tiket `VOID`, payment yang dipertahankan.
- `EXPIRED` tidak diaktifkan kembali; `CANCELLED` tetap terminal dan tiket tetap `VOID`.
- Audit tidak dapat di-update atau dihapus.
- Registrasi ulang membuat row dan tiket baru.

`php artisan test --filter=EdgeCaseFlowTest` - **5 passed (51 assertions)**. Alur pembatalan gratis,
reservasi berbayar, void ticket yang tidak dapat check-in, dan transisi event terminal tetap lulus.

### Catatan concurrency

Pembatalan memakai transaksi dan row lock yang sudah ada. Idempotency berurutan diuji, tetapi
process-level concurrency was later verified with
`php tests/Concurrency/run_cancel.php`: 20 simultaneous cancellation workers returned
`CANCELLED`; the final registration was terminal, counters were `0/0`, the ticket was `VOID`,
and exactly one cancellation audit existed. The first run exposed a stale response from a
non-locking `fresh()` query after a locking read; the service now returns the locked row with its
relations loaded. The final run passed on an isolated, uniquely named test database that was
dropped after verification. No operational event or registration records were changed.

## P1: discoverability undangan Staff

- `AppNavbar` menampilkan `Undangan Staff` pada account menu untuk akun terautentikasi non-Admin
  yang belum Staff, termasuk CIO. Kandidat yang juga CIO tetap mendapat link meskipun konteks CIO
  lebih diutamakan daripada Staff.
- Staff aktif tetap melihat `Undangan Staff` pada primary navigation.
- `/staff/invitations` hanya membutuhkan autentikasi karena kandidat belum tentu Staff. Route
  operasional Staff tetap memakai `requiresStaff` dan guard memverifikasi assignment `ACCEPTED`
  melalui `/staff/events`; guard fail-closed.
- Test `AppNavbar.test.js` mencakup User, CIO, Staff, dan Admin. Test `guards.test.js` mencakup
  akses inbox dan pembatasan route operasional.

Backend `StaffInvitationTest` tetap lulus untuk accept, reject, expired, revoked, invite ulang,
cross-event, dan larangan akses operasional sebelum acceptance.

## P1: global HTTP 401

- `services/api.js` memasang response interceptor terpusat. Hanya status 401 yang memanggil handler
  sesi. 403, 419, 422, dan 500 tetap menjadi error permintaan biasa.
- `services/sessionExpiry.js` menghapus state autentikasi satu kali, lalu mengarahkan route
  terproteksi ke login dengan `expired=1` dan `redirect` tujuan semula.
- Guest `401` dari probe `/auth/user` tidak dianggap sesi kedaluwarsa karena belum ada user.
- Login tidak memicu redirect 401 lagi. Flag `redirecting` mencegah redirect ganda.
- Logout memakai `skipAuthRedirect` agar kegagalan logout tidak memicu redirect sesi kedaluwarsa;
  navbar tetap mengarahkan ke beranda.
- `LoginView` menampilkan notice sesi berakhir tanpa notifikasi duplikat.

Test: `api.test.js`, `sessionExpiry.test.js`, `auth.test.js`, `LoginView.test.js`, dan
`guards.test.js`. Seluruh frontend suite lulus.

## P1: AdminCioTransfersView

`/admin/cio-transfers` sekarang memuat `AdminCioTransfersView` dengan meta
`requiresAuth` dan `roles: ['SUPER_ADMIN']`. Menu Admin mendapat item `Review Transfer CIO`.
API yang dipanggil view (`/admin/cio-transfers`, recovery, approve, reject) sudah tersedia di
backend dan tetap dilindungi middleware `role:SUPER_ADMIN`. Fitur recovery Admin tidak dihapus.

Test: `guards.test.js` memastikan Student ditolak dan `SUPER_ADMIN` mencapai route
`admin-cio-transfers`; `CioTransfers.test.js` tetap lulus.

## Verifikasi otomatis final

Dijalankan pada 2026-12-13 setelah seluruh perubahan Stage 2.1:

| Pemeriksaan | Hasil |
|---|---|
| Backend full suite (`php artisan test`) | **250 passed (1472 assertions)** |
| Frontend full suite (`npm test`) | **20 files / 127 tests passed** |
| Production build (`npm run build`) | **421 modules transformed**, sukses |
| Laravel Pint (`vendor/bin/pint --test`) | **passed** |
| `git diff --check` | bersih; hanya peringatan normalisasi LF ke CRLF pada file frontend/dokumentasi |

Test terarah tambahan:

- `RegistrationTest`: 30 passed, 159 assertions.
- `EdgeCaseFlowTest`: 5 passed, 51 assertions.
- `ReportView.test.js`: 7 tests.
- `AppNavbar.test.js`: 11 tests.
- `guards.test.js`, `api.test.js`, `sessionExpiry.test.js`, `auth.test.js`, `LoginView.test.js`:
  seluruhnya lulus.

## UAT

| Area | Status automated | Status manual |
|---|---|---|
| Login semua role | PASS otomatis | NOT TESTED sesi ini |
| Registrasi gratis dan berbayar sampai tiket | PASS otomatis | NOT TESTED sesi ini |
| Pembatalan CIO dan feedback UI | PASS otomatis | NOT TESTED sesi ini |
| Registrasi ulang setelah pembatalan | PASS otomatis | NOT TESTED sesi ini |
| Undangan Staff accept/reject/expired/revoked | PASS otomatis | NOT TESTED sesi ini |
| Transfer CIO dan recovery Admin | PASS otomatis | NOT TESTED sesi ini |
| Session expired dan intended redirect | PASS otomatis | NOT TESTED sesi ini |
| Kamera QR dan izin browser | Backend QR/check-in PASS otomatis | NOT TESTED |
| Console dan network browser | Tidak dapat diotomasi di sesi ini | NOT TESTED |
| Responsive 360/390/768/1366/1440 px | Tidak dapat diotomasi di sesi ini | NOT TESTED |

Status manual di atas tidak boleh dibaca sebagai PASS. Bukti visual historis 2026-12-02 tetap
historis dan tidak menggantikan pengujian ulang Stage 2.1.

## Blocker eksternal manual

1. Perangkat berkamera dan izin browser diperlukan untuk memverifikasi pemindaian QR nyata.
2. Browser terinstrumentasi diperlukan untuk memeriksa console, network, dan seluruh click-through.
3. Viewport 360, 390, 768, 1366, dan 1440 px perlu diperiksa ulang pada UI yang berubah.
4. Persetujuan manusia atas hasil visual akhir tetap diperlukan.

Blocker ini tidak menutupi defect fungsional. Seluruh defect fungsional yang ditemukan sudah
diperbaiki dan diuji.

## Antislop

`antislop.md` diperiksa dalam mode DURING. Checklist tidak dicentang secara blanket. Item yang
memerlukan browser, pengukuran kontras, atau click-through seluruh aplikasi tetap belum dapat
dinyatakan PASS. Item yang memiliki bukti langsung dicentang: R-24 (semua tujuan navigasi ada dan
route transfer CIO diaktifkan), R-33 (tidak ada external script/CSS patch), dan R-37 (arah desain
tertulis, bukan draft tanpa arah). Audit log ditambahkan di akhir `antislop.md`. Untuk perubahan
Stage 2.1:

- Tidak ada em dash pada teks UI baru.
- Tidak ada statistik, testimoni, atau klaim keamanan rekaan pada permukaan yang diubah.
- Kontrol pembatalan memiliki perilaku nyata, label, validasi, konfirmasi, dan feedback sukses/gagal.
- Tidak ada link navigasi baru ke route yang tidak ada; route transfer CIO diaktifkan dan diuji.
- Loading, empty, error, dan success state pada `ReportView` tetap tersedia.
- Tidak ada aset visual atau redesign template baru.

## File yang berubah (belum di-commit)

Backend:

- `backend/app/Http/Controllers/Api/V1/OrganizationController.php`
- `backend/app/Http/Controllers/Api/V1/RegistrationController.php`
- `backend/app/Http/Requests/Registration/CancelRegistrationRequest.php`
- `backend/app/Models/RegistrationCancellationAudit.php`
- `backend/app/Policies/RegistrationPolicy.php`
- `backend/app/Services/RegistrationService.php`
- `backend/app/Services/ReportService.php`
- `backend/database/migrations/2026_12_13_100000_support_registration_history_and_cancellation_audits.php`
- `backend/routes/api.php`
- `backend/tests/Feature/Integration/EdgeCaseFlowTest.php`
- `backend/tests/Feature/Organization/OrganizationManagementTest.php`
- `backend/tests/Feature/Registration/RegistrationTest.php`
- `backend/tests/Feature/Report/ReportTest.php`

Frontend:

- `frontend/src/__tests__/helpers.js`
- `frontend/src/components/navigation/AppNavbar.vue`
- `frontend/src/components/navigation/AppNavbar.test.js`
- `frontend/src/main.js`
- `frontend/src/router/index.js`
- `frontend/src/router/guards.test.js`
- `frontend/src/services/api.js`
- `frontend/src/services/api.test.js`
- `frontend/src/services/sessionExpiry.js`
- `frontend/src/services/sessionExpiry.test.js`
- `frontend/src/stores/auth.js`
- `frontend/src/stores/auth.test.js`
- `frontend/src/views/LoginView.vue`
- `frontend/src/views/LoginView.test.js`
- `frontend/src/views/events/EventDetailView.vue`
- `frontend/src/views/events/EventDetailView.test.js`
- `frontend/src/views/organizations/OrganizationDetailView.vue`
- `frontend/src/views/reports/ReportView.vue`
- `frontend/src/views/reports/ReportView.test.js`

Dokumentasi:

- `docs/stage-2-validation.md`
- `docs/stage-2-acceptance.md`
- `docs/ui-ux-checkpoint.md`
- `docs/TASKS.md`
- `antislop.md`

## Pekerjaan tersisa

Hanya pekerjaan manual eksternal: UAT browser, kamera/QR fisik, console/network, responsive
viewport, dan persetujuan visual manusia. Tidak ada pekerjaan fungsional Stage 2.1 yang tersisa.
