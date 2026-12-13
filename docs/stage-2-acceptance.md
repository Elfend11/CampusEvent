# CampusEvent Stage 2 acceptance

Tanggal: 2026-12-13
Branch: `checkpoint/pre-stage2-2026-12-12` (HEAD `0f696c7`)
Status worktree: perubahan Stage 2 dan Stage 2.1 belum di-commit dan belum di-push.

## Keputusan acceptance

**Stage 2.1: COMPLETE.**

**Stage 2: ACCEPTED untuk seluruh scope fungsional yang dapat diverifikasi otomatis pada sesi ini.**

**Manual UAT Stage 2.2: PARTIAL, not accepted.** Browser testing was performed for Admin, User,
and CIO on 2026-12-13. Staff login, successful cancellation lifecycle, physical QR/camera, and full
console/network and visual coverage remain blocked or not tested. See
[`stage-2-manual-uat.md`](./stage-2-manual-uat.md) for scenario evidence and blockers.

**Final blocker resolution (2026-12-13):** D-10 migration is applied to local
`campusevent` after a verified pre-migration backup/restore. The post-migration
backup/restore passed. This does not constitute staging or production acceptance.

**Final acceptance follow-up (2026-12-13):** All 25 migration files are applied
locally with 0 pending; clean replay and fresh backup/restore passed in isolated
databases. D-08 is now audited per record without changing data, but owner
disposition remains blocked. Existing automated test and browser PASS evidence
was not repeated; manual UAT and the global UI Delivery Gate remain incomplete.
See [`FINAL-ACCEPTANCE-REPORT.md`](./FINAL-ACCEPTANCE-REPORT.md).

## Defect dan status akhir

| Defect Stage 2 | Status | Bukti implementasi dan test |
|---|---|---|
| Pembatalan registrasi CIO tidak dapat dicapai karena middleware/policy mensyaratkan role sintetis `ORGANIZATION_ADMIN`. | FIXED | Policy berbasis `cio_user_id`; route tidak lagi memakai middleware role sintetis; `RegistrationTest` CIO sendiri, CIO asing, Staff, User, Admin. |
| Admin tidak dapat melakukan pembatalan pengecualian yang ter-audit. | FIXED | `SUPER_ADMIN` diizinkan policy, alasan wajib, audit `ADMIN_EXCEPTION`; test Admin dan validasi alasan. |
| Endpoint pembatalan tidak menerima alasan dan tidak menulis audit trail. | FIXED | `CancelRegistrationRequest` 10-1000 karakter; `RegistrationCancellationAudit`; trigger append-only; test update/delete ditolak. |
| Counter/tiket berisiko dilepas ganda atau tiket tetap aktif. | FIXED | Lock event, registrasi, payment, ticket; `PENDING` mengurangi `reserved_count`; `CONFIRMED` mengurangi `sold_count` dan tiket `VOID`; test counter/tiket/payment. |
| Registrasi ulang menabrak unique lama atau mengaktifkan kembali row terminal. | FIXED | Generated `active_user_id`, unique `(event_id, active_user_id)`, row baru dan tiket/token baru; test re-registration. |
| Frontend CIO tidak memiliki kontrol pembatalan. | FIXED | Panel konfirmasi dan alasan pada `ReportView`, feedback sukses/gagal, kontrol hanya untuk CIO dan status aktif; 7 test `ReportView`. |
| Undangan Staff tidak dapat ditemukan tanpa URL langsung. | FIXED | Link account menu untuk User/CIO dan primary nav untuk Staff; test navbar User, CIO, Staff, Admin. |
| Akses operasional Staff berisiko terbuka sebelum acceptance. | PRESERVED SAFE | `/staff/invitations` hanya butuh auth; route operasional tetap `requiresStaff` dan guard memverifikasi assignment `ACCEPTED` melalui `/staff/events`. |
| Tidak ada global Axios 401 handling. | FIXED | Interceptor 401, handler sesi, intended redirect, notice login, opt-out logout; test 403/419/422/500 tidak memicu sesi berakhir. |
| `/admin/cio-transfers` adalah dead route. | FIXED | Route memuat `AdminCioTransfersView`, guard `SUPER_ADMIN`, menu `Review Transfer CIO`; test guard dan view transfer. |
| Error status registrasi di `EventDetailView` senyap. | FIXED | Alert error dan regression test. |
| Baris email CIO kosong di detail organisasi. | FIXED | Baris menyesatkan dihapus. |
| Tombol kembali laporan salah untuk Staff. | FIXED | `backTarget` sadar role; test CIO dan Staff. |
| Daftar organisasi menampilkan nama CIO kosong. | FIXED | Eager load `cio:id,name`; test nama tanpa email. |
| Event organisasi nonaktif tampil di dashboard mahasiswa. | FIXED | Filter organisasi `ACTIVE`; test dashboard. |

## Kesesuaian aturan D-05, D-06, dan D-07

### D-05 dan route transfer CIO

- Sumber kewenangan CIO tetap `organizations.cio_user_id`.
- Transfer tetap memerlukan penerimaan kandidat dan keputusan Admin.
- Recovery Admin tetap tersedia dan tidak dihapus.
- Route review/recovery Admin sekarang aktif dan hanya dapat diakses `SUPER_ADMIN`.
- `CioManagementTest` dan `CioTransfers.test.js` tetap lulus.

### D-06 undangan Staff

- Kandidat dapat menemukan inbox melalui navigasi tanpa mengetahui URL.
- Undangan tetap hanya untuk akun terdaftar dan tetap melalui accept/reject.
- Status `PENDING`, `ACCEPTED`, `REJECTED`, `REVOKED`, dan `EXPIRED` tidak diubah.
- Akses operasional tetap mensyaratkan assignment `ACCEPTED` yang valid.
- `StaffInvitationTest` lulus untuk accept, reject, expired, revoked, re-invite, cross-event, dan
  larangan akses sebelum acceptance.

### D-07 pembatalan registrasi

- CIO hanya dapat membatalkan registrasi pada event organisasinya sendiri.
- Admin hanya dapat membatalkan sebagai pengecualian beralasan dan ter-audit.
- Staff dan User biasa tidak dapat membatalkan.
- Alasan wajib, tervalidasi, dan tercatat bersama aktor, waktu, registrasi, event, organisasi, dan
  konteks tindakan.
- Pembatalan idempotent. `PENDING` melepas `reserved_count` satu kali. `CONFIRMED` melepas
  `sold_count` satu kali dan membuat tiket `VOID`.
- Payment history dipertahankan. Tidak ada klaim refund karena pembayaran masih simulasi.
- Status terminal tidak diaktifkan kembali.
- Registrasi ulang membuat record baru dan tiket baru dengan token baru.

## Bukti test final

| Pemeriksaan | Hasil |
|---|---|
| `php artisan test` | **261 passed (1,551 assertions)** |
| `php artisan test --filter=RegistrationTest` | **30 passed (159 assertions)** |
| `php artisan test --filter=EdgeCaseFlowTest` | **5 passed (51 assertions)** |
| `npm test` | **21 files / 129 tests passed** |
| `npm run build` | **421 modules transformed**, sukses |
| `vendor/bin/pint --test` | **passed** |
| `git diff --check` | bersih; hanya peringatan LF ke CRLF |

Test frontend khusus:

- `ReportView.test.js`: pembatalan sukses, alasan minimum, error validasi server, Staff tanpa
  kontrol, status terminal tanpa kontrol, dan back link role-aware.
- `AppNavbar.test.js`: menu Admin, CIO, Staff, User, link undangan, dan route transfer Admin.
- `api.test.js`: hanya 401 yang memanggil handler; 403/419/422/500 tidak; opt-out dihormati.
- `sessionExpiry.test.js`: clear session, intended redirect, guest tidak diarahkan, halaman publik
  dan login tidak diarahkan, tidak ada redirect ganda, navigation failure ditangani.
- `auth.test.js`: session expiry satu kali, guest tidak ditandai expired, login mereset marker,
  logout membersihkan state dan memakai `skipAuthRedirect`.
- `LoginView.test.js`: notice sesi berakhir.
- `guards.test.js`: inbox Staff dapat dibuka kandidat, route operasional Staff tetap dibatasi, dan
  Admin mencapai `admin-cio-transfers`.

## UAT

| Area | Automated | Manual |
|---|---|---|
| Login Admin, User, CIO, Staff | PASS | Admin/User/CIO PASS; Staff BLOCKED |
| Registrasi gratis/berbayar sampai tiket | PASS | BLOCKED to protect existing records |
| Pembatalan CIO dan feedback | PASS | PARTIAL: form and invalid-reason validation only |
| Registrasi ulang setelah pembatalan | PASS | BLOCKED: no isolated fixture |
| Undangan Staff accept/reject/expired/revoked | PASS | PARTIAL: entry point and accepted assignment observed; actions NOT TESTED |
| Transfer CIO dan recovery Admin | PASS | PARTIAL: pages opened, no decision submitted |
| Session expired dan redirect | PASS | PARTIAL: guest 401 and intended redirect PASS; expiry/419 NOT TESTED |
| Email change D-10 | Backend focused tests PASS; post-change login notice PASS in browser | Real-account OTP flow and external SMTP delivery BLOCKED |
| Kamera QR dan izin browser | Backend PASS | NOT TESTED |
| Console dan network | Tidak diotomasi | PARTIAL: expected 401/403; no app exception on sampled pages |
| Responsive 360/390/768/1366/1440 px | Tidak diotomasi | PASS on sampled pages only |

Manual UAT is not claimed complete. The VS Code integrated Chromium browser was used, but the
accepted Staff account and physical camera were unavailable. Existing registration data was not
mutated. The separate Stage 2.2 report distinguishes tested, blocked, and not-tested scenarios.

## Concurrency

Pembatalan memakai transaksi dan row lock yang sudah ada. Idempotency pembatalan berulang,
konsistensi counter, tiket, payment, dan audit diuji pada test suite. Runner process-level
`tests/Concurrency/run_cancel.php` kemudian lulus dengan 20 worker serentak: satu transisi
efektif, hasil akhir `CANCELLED`, counter `0/0`, tiket `VOID`, dan tepat satu audit. Runner
membuat serta menghapus database test unik; data operasional tidak disentuh. Pengujian ini juga
menemukan dan memperbaiki respons status lama dari query non-locking sesudah row lock.

## Blocker eksternal

1. D-08 per-record role/ownership mapping requires owner evidence and approval; no roles or ownership were changed.
2. Login dan workspace Staff memerlukan akses pemilik ke akun accepted assignment tanpa membagikan password.
3. Registrasi/pembatalan/re-registrasi sukses perlu event dan akun uji terisolasi yang aman untuk dibersihkan.
4. Admin exceptional cancellation belum dapat dicapai melalui UI yang ditemukan; pemilik perlu mengonfirmasi alur yang dimaksud.
5. Kamera fisik, izin browser, serta pemindaian QR valid/invalid/duplikat/VOID belum diuji.
6. Console/network, error status, keyboard-only navigation, seluruh kontrol, dan halaman responsif yang tidak termasuk sampel masih perlu diverifikasi.
7. Validasi SMTP nyata dan konfigurasi staging belum tersedia.
8. Persetujuan visual manusia atas hasil akhir tetap diperlukan.

## Pekerjaan tersisa

Tidak ada pekerjaan fungsional Stage 2.1 yang tersisa. Pekerjaan yang tersisa hanya verifikasi
manual eksternal di atas dan keputusan pemilik proyek mengenai commit/push.
