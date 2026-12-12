# CampusEvent — Ringkasan Portofolio dan Audit Engineering

**Tanggal snapshot:** 2026-12-02<br>
**Branch:** `docs/architecture-amendment`<br>
**Commit saat audit:** `de07f6e2edcb9eff7b9df68d40ed8c6844479f82`<br>
**Tindak lanjut:** 2026-12-05 pada working tree (belum di-commit); lihat §12 dan §13.<br>
**Tujuan:** Ringkasan berbasis bukti repository untuk orientasi developer dan evaluasi kesiapan; bukan spesifikasi requirement baru.

> Materi kuliah terpisah tidak tersedia sebagai file pada workspace saat audit. Evaluasi proses di bawah mengikuti prinsip yang dicantumkan dalam permintaan audit.

## 1. Tujuan dan cakupan aplikasi

CampusEvent adalah platform web kampus untuk menemukan dan mengelola event, pendaftaran, reservasi kuota, tiket QR, check-in, dan laporan. Empat konteks aktor final adalah User/Mahasiswa, Admin platform, CIO, dan Staff event. Context CIO/Staff tidak menggantikan identitas User.

Sumber kebutuhan aplikasi adalah [REQUIREMENTS.md](./REQUIREMENTS.md): tujuan, aktor, functional/non-functional requirements, aturan bisnis, acceptance criteria, dan batas scope v1. Pembatalan mandiri mahasiswa dan payment gateway sungguhan secara eksplisit di luar scope saat ini.

## 2. Arsitektur dan modularitas

- **Tiga tier:** Vue client, Laravel REST API/business logic, MySQL InnoDB. Frontend tidak menjadi sumber kebenaran kuota atau permission.
- **Backend:** routes, controllers, Form Requests, resources, models, services, policies, middleware, enums, migrations, dan tests terpisah. Fitur memiliki kelompok request/controller/service yang dapat ditelusuri.
- **Frontend:** Vue 3/Vite dengan views berkelompok per domain, reusable components, layouts, router, services, stores, dan utils.
- **Keputusan inti:** Sanctum cookie-based SPA auth dengan CSRF; MySQL transactions dan row locking untuk kuota; reservasi 10 menit; status dan retry pembayaran idempotent; tiket QR token; role multi-assignable.
- Bukti rancangan dan alur data ada di [ARCHITECTURE.md](./ARCHITECTURE.md); coding rules dan batas AI ada di [RULES.md](./RULES.md).

Struktur aktual konsisten dengan pemisahan modul yang didokumentasikan. Struktur ini memberi dasar maintenance, tetapi repository tidak dapat membuktikan bahwa setiap developer memahami keputusan tersebut.

## 3. Alur engineering dan pemakaian AI

[TASKS.md](./TASKS.md) mengatur source of truth, siklus context → implementasi → test → review error → sinkronisasi dokumentasi → laporan → approval. Rules menyatakan AI adalah alat bantu, bukan pemilik keputusan, dan perubahan kode harus dapat diuji serta dijelaskan.

**Yang terbukti:** requirement dan arsitektur menjadi rujukan eksplisit; keputusan penting dan test evidence tercatat; ada pembatasan AI untuk tidak mengubah bisnis/arsitektur sepihak. Catatan pengerjaan juga tersedia di [ui-ux-checkpoint.md](./ui-ux-checkpoint.md).

**Yang tidak terbukti dari repo:** pemahaman individual developer, code-review manusia untuk setiap perubahan, waktu yang dihemat, biaya AI, atau metrik produktivitas. Prompt, test pass, dan kode hasil AI bukan bukti pengganti review atau kemampuan menjelaskan desain.

Prinsip proses dosen (cara memakai AI, approval, review, dan pengukuran trade-off) adalah tata kelola pengembangan, bukan requirement fitur aplikasi. Saat ini `REQUIREMENTS.md` mencampur metadata “AI-Assisted Software Engineering” dan batasan penggunaan VS Code/AI ke bagian constraint; sebaiknya dipisahkan ke dokumentasi proses pada amendemen terencana, bukan ditafsirkan sebagai perilaku runtime.

## 4. Pengujian dan kualitas

### Dijalankan pada snapshot audit

| Pemeriksaan | Hasil |
|---|---|
| `php artisan test` di `backend/` | **Snapshot audit:** 140 tests, 737 assertions lulus. **Tindak lanjut 2026-12-04:** 180 tests, 994 assertions lulus |
| `npm test` di `frontend/` | **Tindak lanjut 2026-12-04:** 36 tests lulus di 9 file (Vitest + Vue Test Utils) |
| `npm run build` di `frontend/` | Lulus; Vite mentransformasi 416 modul |
| `composer audit --no-interaction` | Snapshot: 5 advisory pada 3 dependency terkunci. Tindak lanjut 2026-12-02: **0 advisory** setelah patch Symfony 7.4.24+ |
| `npm audit` | 0 vulnerability pada dependency production (`--omit=dev`); 5 moderate pada dependency development |

Suite backend mencakup feature/integration test untuk auth, OTP, role, privacy response, kepemilikan data, registration, payment, check-in, laporan, dan rollback. Tindak lanjut 2026-12-04 menambahkan test invariant inventori, edge case pembatalan/registrasi ulang, serta Vitest + Vue Test Utils untuk utility, store, router guard, dan view utama frontend (36 test).

[HARD_PROBLEM.md](./HARD_PROBLEM.md) dan `backend/tests/Concurrency/` mencatat pengujian proses konkuren MySQL/InnoDB, termasuk 100 permintaan untuk 5 tiket dan test idempotency. Tes proses konkuren **tidak dijalankan ulang pada audit ini**; hasil tersebut dikutip sebagai evidence terdokumentasi, bukan hasil baru.

**Rekomendasi snapshot:** tambahkan CI yang menjalankan backend suite, build frontend, dependency audit, dan—pada job terkontrol dengan MySQL—uji konkurensi. **Tindak lanjut 2026-12-02:** workflow dasar (backend test + audit, frontend build) sudah ditambahkan di `.github/workflows/ci.yml`. **Tindak lanjut 2026-12-04:** workflow juga menjalankan `npm test`; uji konkurensi tetap tidak dimasukkan ke CI. **Per 2026-12-05:** workflow sudah dijalankan di GitHub Actions untuk `b4e0736` dan sukses; lihat §12–§13.

## 5. Keamanan, privasi, dependency, dan lisensi

### Bukti kontrol yang ada

- Sanctum stateful SPA, CSRF, cookie/session config, role middleware, dan throttling untuk auth/OTP/registrasi.
- OTP dan password memakai hash; test memeriksa OTP hanya disimpan sebagai hash, respons tidak mengekspos password/hash token tiket, serta mahasiswa tidak dapat membaca data registrasi/tiket pengguna lain.
- Event publik tidak mengekspos data petugas. `.env.example` memakai placeholder untuk kredensial.
- Test security yang ada adalah validasi fungsional; tidak ditemukan bukti penetration test atau security review independen.

### Temuan dan risiko yang memerlukan tindakan

1. **Composer dependency advisory — ditangani pada tindak lanjut 2026-12-02.** Snapshot audit menemukan 5 advisory: satu untuk `symfony/http-kernel`, dua untuk `symfony/mailer`, dan dua untuk `symfony/routing`. Versi patch minimum berbeda per komponen. Paket diperbarui pada patch-level yang kompatibel dengan Laravel 12: `symfony/http-kernel` 7.4.23 → 7.4.25, `symfony/http-foundation` 7.4.23 → 7.4.25, `symfony/mailer` 7.4.22 → 7.4.24, dan `symfony/routing` 7.4.23 → 7.4.24. Tidak ada upgrade major. `composer audit` kini bersih dan seluruh backend test dijalankan ulang. Ini bukan bukti bahwa aplikasi pernah dieksploitasi.
2. **Versi PHP — diselaraskan pada tindak lanjut 2026-12-02.** `backend/composer.json` memakai `^8.2`, sesuai requirement Laravel 12, Sanctum 4, PHPUnit 11, dan Symfony 7.4. Dokumentasi aktif (README, ARCHITECTURE, TASKS) kini menyebut PHP 8.2+ dan runtime yang diverifikasi adalah PHP 8.5.5. Kompatibilitas versi lain tidak diklaim sampai diuji pada runtime tersebut.
3. **Privasi operasional belum lengkap.** `docs/PRIVACY_POLICY.md` tersedia sebagai draf yang merangkum implementasi, tetapi belum disahkan sebagai kebijakan resmi atau untuk production. Identitas operator, dasar hukum, masa retensi, kontak resmi, dan prosedur operasional masih perlu dikonfirmasi.
4. **Lisensi proyek ditetapkan MIT.** `composer.json` dan `LICENSE` menyatakan MIT; pemegang hak cipta pada `LICENSE` adalah `2026 Elfend11`. Package frontend bersifat private dan tidak menyatakan license. Metadata `package-lock.json` mencakup MIT, MPL-2.0, ISC, Apache-2.0, BSD, dan 0BSD. `composer.lock` juga memuat `phpoption/phpoption` Apache-2.0 serta `nette/schema` dan `nette/utils` dengan metadata pilihan BSD-3-Clause/GPL-2.0/GPL-3.0. Ini bukan penilaian hukum; kewajiban dependency tetap perlu ditinjau sebelum publikasi/distribusi.

## 6. Sinkronisasi navigasi dan workspace terbaru

Versi frontend setelah audit UI/UX menggunakan satu navbar global berbasis konteks:

- Mahasiswa biasa: Beranda, Jelajahi Event, Dashboard, Tiket.
- Staff aktif: Beranda, Organisasi, Lihat Situs, profil akun.
- CIO: Dashboard, Organisasi, Transfer CIO, Lihat Situs.
- Admin: Dashboard, Manajemen Organisasi, Profil Admin, Lihat Situs.

Perubahan ini adalah frontend-navigation behavior dan tidak mengubah role global,
authorization backend, lifecycle Staff, atau mekanisme check-in.

## 7. Dokumentasi, onboarding, dan status dinamis

Dokumen inti cukup kuat untuk memahami intent, data flow, role, aturan transaksi, dan urutan kerja. Root [README.md](../README.md) berisi setup lokal, email OTP, test, dan reproduksi concurrency; [TASKS.md](./TASKS.md) mencatat roadmap dan evidence.

Ada beberapa gap pemeliharaan dokumentasi:

- `backend/README.md` dan `frontend/README.md` masih README scaffold/template pada snapshot. Tindak lanjut 2026-12-02: keduanya sudah diganti dengan panduan setup, environment, database, test, dan build yang sesuai repository.
- `TASKS.md` menyimpan angka test historis berbeda. Tindak lanjut 2026-12-02: angka Phase 11 diberi label snapshot historis dan angka saat itu (140 tests, 737 assertions) dicatat bertanggal; Tahap 2 kini merujuk `docs/ui-ux-checkpoint.md` untuk verifikasi UI berotorisasi. Status “awaiting review” tetap valid karena persetujuan manusia belum diberikan. Angka terbaru ada di §12–§13.
- `docs/prompt.md` adalah arsip prompt panjang, bukan sumber status engineering yang ideal; hindari menyalin status terkini ke banyak dokumen.
- README dan arsitektur cukup untuk development lokal. Tindak lanjut 2026-12-02 menambahkan [`DEPLOYMENT.md`](./DEPLOYMENT.md) sebagai checklist operasional; dokumen itu belum dibuktikan melalui deployment nyata.

**Rekomendasi snapshot:** jadikan satu lokasi sebagai status terkini dengan tanggal dan command evidence; tandai catatan lama sebagai historis; perbarui README backend/frontend khusus project; hindari mengulang tabel dan angka test di banyak Markdown. **Tindak lanjut 2026-12-02:** README sudah diganti, angka historis diberi label snapshot, dan status terbaru dirujuk ke `docs/ui-ux-checkpoint.md` serta §10 dokumen ini.

## 8. Kesiapan deployment dan technical debt

**Belum siap untuk production release berdasarkan bukti saat ini.** Advisory Composer sudah ditangani dan `.github/workflows/ci.yml` sudah ditambahkan serta sudah dijalankan sukses di GitHub Actions untuk `b4e0736` (lihat §12). Namun tidak ada konfigurasi Docker/compose atau deployment pipeline yang tercatat, dan tidak ada deployment production yang pernah dilakukan atau diverifikasi. `.env.example` masih berorientasi `local` (debug/insecure cookie); production membutuhkan konfigurasi secret, `APP_DEBUG=false`, HTTPS, secure cookie/CORS origin yang dibatasi, trusted proxy, migrasi terencana, scheduler/queue worker, backup/restore, logging/monitoring, dan uji health/rollback. Checklist-nya ada di [`DEPLOYMENT.md`](./DEPLOYMENT.md), tetapi dokumen tersebut bukan bukti deployment berhasil.

Technical debt yang terlihat dan proporsional untuk ditangani:

1. **Selesai 2026-12-02.** Triage dan patch Composer advisories, lalu validasi regression dengan `composer audit` dan seluruh backend test.
2. **Selesai 2026-12-02.** Samakan PHP support claim (`^8.2`), Composer constraint, dokumentasi, dan versi runtime yang diverifikasi (PHP 8.5.5).
3. **Dibuat 2026-12-02, sudah dijalankan 2026-12-05.** CI minimum untuk backend test/audit dan frontend build ada di `.github/workflows/ci.yml`; run untuk `b4e0736` sukses (§12), sedangkan perubahan checkpoint baru masih menunggu push (§13).
4. **Selesai 2026-12-04.** Test frontend terpilih ditambahkan dengan Vitest + Vue Test Utils untuk utility, auth store, router guard, dan alur event/payment/ticket/check-in. Test e2e browser penuh tetap rekomendasi.
5. **Status lisensi dan privasi.** Lisensi MIT telah disetujui dan dicantumkan pada `LICENSE`. Kebijakan privasi/retensi tersedia sebagai draf; konfirmasi informasi operator, hukum, retensi, kontak resmi, dan operasional sebelum disahkan atau digunakan untuk production.
6. **Selesai 2026-12-02.** Ganti README scaffold dengan panduan project-specific dan selaraskan status TASKS/checkpoint/PORTFOLIO.

## 9. Trade-off waktu, kualitas, biaya, dan ketergantungan AI

Desain saat ini mengutamakan integritas kuota dan keamanan dibanding implementasi sederhana: row lock/transaksi menambah kompleksitas dan kontensi, tetapi melindungi invariant tiket; cookie auth memerlukan konfigurasi CSRF/CORS/session yang benar, tetapi menghindari penyimpanan bearer token di browser. AI dapat mempercepat scaffolding dan dokumentasi, sementara review, testing real DB, audit dependency, dan pemahaman manusia tetap memerlukan waktu.

Repository tidak mencatat jam kerja, biaya token/tooling, atau baseline produktivitas. Karena itu tidak ada klaim penghematan atau cost-benefit numerik. Risiko ketergantungan utama adalah menerima kode/keputusan tanpa bisa menjelaskan konsekuensinya, status dokumen usang, dan false confidence dari test terbatas. Mitigasi yang proporsional: human review untuk perubahan security/transaksi, developer walkthrough alur reservasi/payment/check-in, serta metrik waktu/biaya hanya bila evaluasi akademik memang memerlukannya.

## 10. Kesimpulan

CampusEvent memiliki spesifikasi dan pemisahan modul yang memberi dasar engineering cukup baik, test backend yang substantif, serta bukti concurrency terdokumentasi. Penggunaan AI dibatasi secara tertulis, tetapi tanggung jawab dan pemahaman manusia tidak dapat disimpulkan dari artefak AI saja. Setelah tindak lanjut 2026-12-02 dan audit 2026-12-04, dependency security, konsistensi PHP, README onboarding, CI dasar, invariant inventori database, dan test frontend sudah ditangani. Lisensi MIT telah ditetapkan; kebijakan privasi/retensi masih berupa draf dan memerlukan konfirmasi sebelum penggunaan resmi. Verifikasi CI untuk perubahan lokal, screenshot acuan UI, dan deployment production yang benar-benar dijalankan juga masih terbuka. Temuan ini adalah rekomendasi proses dan kesiapan; bukan perubahan requirement aplikasi.

## 11. Tindak lanjut setelah snapshot (2026-12-02)

Perubahan berikut berada pada working tree setelah snapshot `de07f6e` dan belum di-commit. Status dibedakan antara selesai, belum diuji, dan masih rekomendasi.

| Temuan snapshot | Status | Bukti |
|---|---|---|
| 5 advisory Composer pada Symfony | **Selesai** | `symfony/http-kernel` 7.4.25, `symfony/http-foundation` 7.4.25, `symfony/mailer` 7.4.24, `symfony/routing` 7.4.24; `composer audit` bersih |
| PHP 8.3.x vs `^8.2` | **Selesai** | `composer.json` `^8.2`; README/ARCHITECTURE/TASKS menyebut PHP 8.2+ dan runtime terverifikasi 8.5.5 |
| README scaffold | **Selesai** | `backend/README.md` dan `frontend/README.md` ditulis ulang sesuai repository |
| CI minimum | **Dibuat dan dijalankan (2026-12-05)** | `.github/workflows/ci.yml` (backend test + audit, MySQL 8; frontend `npm test` + build); run `b4e0736` sukses (§12) |
| Runbook deployment | **Dokumen dibuat, belum diverifikasi** | `docs/DEPLOYMENT.md`; tidak ada deployment production |
| Verifikasi UI berotorisasi | **Selesai untuk implementasi** | `docs/ui-ux-checkpoint.md`; screenshot acuan asli tidak tersedia |
| Frontend unit/e2e test | **Selesai 2026-12-04 (unit/component)** | Vitest + Vue Test Utils; 36 test lulus; script `test` dan `test:watch` |
| License dan privacy/retention | **Lisensi ditetapkan; kebijakan privasi masih draf** | `LICENSE` MIT (Copyright (c) 2026 Elfend11) tersedia; `docs/PRIVACY_POLICY.md` tersedia sebagai draf dan memerlukan konfirmasi sebelum disahkan atau digunakan untuk production |
| Deployment production | **Belum dilakukan** | Tidak ada bukti deployment, health/rollback production |

Verifikasi tindak lanjut 2026-12-02: `composer audit` 0 advisory; snapshot backend saat itu 140 tests/737 assertions; `npm run build` lulus. Angka terbaru ada di §12–§13. Workflow CI kemudian dieksekusi untuk `b4e0736` dan sukses; lihat §12.

## 12. Tindak lanjut audit (2026-12-04)

Audit menyeluruh menemukan race pada update kapasitas, urutan locking yang tidak seragam, invariant inventori yang hanya dijaga aplikasi, runner concurrency yang berisiko, cakupan edge case yang tipis, tidak adanya test frontend, dan dokumentasi yang tidak sinkron. Perubahan berikut sudah diimplementasikan dan diverifikasi lokal:

| Temuan | Status | Bukti |
|---|---|---|
| Race update kapasitas vs. registrasi | **Selesai** | `EventService` memakai transaksi + `lockForUpdate()` dan menolak kapasitas di bawah `reserved_count + sold_count`; `run_capacity.php` PASS |
| Urutan locking tidak seragam | **Selesai** | Urutan global `events` → `registrations` → `payments` → `tickets` → `attendances`; check-in hanya `tickets`/`attendances` |
| Invariant hanya di aplikasi | **Selesai** | CHECK constraint MySQL: `capacity >= 1`, counter non-negatif, `reserved_count + sold_count <= capacity` |
| Runner berisiko pada DB dev/prod | **Selesai** | Nama unik `campusevent_test_<Ymd_His>_<hex>`, allowlist, loopback-only, guard `APP_ENV`, barrier, drop hanya DB yang dibuat |
| Edge case pembatalan/registrasi ulang | **Selesai** | `EdgeCaseFlowTest.php` (5 test, 46 assertion), termasuk reaktivasi tiket `VOID` dengan rotasi token |
| Tidak ada test frontend | **Selesai** | 9 file, 36 test Vitest/Vue Test Utils |
| CI belum menjalankan frontend test | **Selesai (konfigurasi)** | `ci.yml` menjalankan `npm ci --legacy-peer-deps`, `npm test`, `npm run build` |
| Dokumentasi tidak sinkron | **Selesai** | ARCHITECTURE, RULES, HARD_PROBLEM, TASKS, README, ui-ux-checkpoint diperbarui |

Verifikasi aktual 2026-12-04: `php artisan test --compact` **180 tests, 994 assertions lulus**; `npm test` **36 tests lulus**; `npm run build` lulus; `composer audit` 0 advisory; `npm audit --omit=dev` 0 vulnerability (audit penuh masih 5 moderate pada dependency development). Runner `run.php`, `run_payment.php`, `run_expiry.php`, `run_checkin.php`, dan `run_capacity.php` PASS pada MySQL 8.0.30 InnoDB, tanpa menyentuh database development. Workflow CI kemudian dijalankan untuk `b4e0736` dan sukses; lihat §12.

## 13. Verifikasi lanjutan laporan CIO dan regresi penuh (2026-12-05)

Perubahan `b4e0736` (`fix: secure CIO report access and privacy`) mengubah `EventPolicy`, `ReportService`, dan `ReportTest`. Checkpoint 001 mencatat bahwa `ReportTest` belum dijalankan setelah perubahan tersebut. Verifikasi dilanjutkan tanpa mengubah kode aplikasi:

- Isolasi database: `backend/phpunit.xml` memaksa `APP_ENV=testing` dan `DB_DATABASE=campusevent_test`. Database `campusevent_test` terpisah dari `campusevent`, kosong (0 baris pada tabel utama), dan memiliki 17 migrasi.
- `php artisan test --filter=ReportTest` — **11 tests, 99 assertions lulus** (56,68 detik).
- Full backend suite melalui `php vendor/phpunit/phpunit/phpunit --colors=never` — **181 tests, 1014 assertions lulus**. `php artisan test` juga selesai dengan exit code 0, tetapi output ringkasnya tidak tampil di shell lokal ini.
- `npm test` — **38 tests lulus di 10 file**.
- `npm run build` — **416 modul berhasil ditransformasi** tanpa error.
- `php -l` untuk `EventPolicy.php`, `ReportService.php`, `ReportController.php`, dan `ReportTest.php` — tanpa syntax error.
- Database development `campusevent` tidak berubah: 6 user, 22 event, 1 registrasi, 1 payment, dan 1 ticket sebelum dan sesudah test. `campusevent_test` kembali kosong setelah suite.
- GitHub Actions untuk `b4e0736` sudah berjalan dan **sukses**: run `47331516237` (push) dan `47331749968` (pull request). Job Backend tests (Composer audit + `php artisan test`) dan Frontend tests and build (`npm test` + build) sama-sama sukses.
- Tidak ada perubahan kode; tidak ada commit/push dari sesi ini.

Catatan: runner konkuren proses-level (`tests/Concurrency/run*.php`) tidak dijalankan ulang pada sesi ini karena berada di luar `php artisan test` dan melibatkan database sementara. Bukti PASS 2026-12-04 di §11 menjadi rujukan saat itu; verifikasi ulang proses-level dicatat di §13.

## 14. Checkpoint 003 — Verifikasi concurrency proses-level dan status CI (2026-12-05)

Checkpoint ini menjalankan ulang seluruh runner konkuren proses-level terhadap database sementara yang terisolasi, bukan database development `campusevent`.

**Perbaikan yang ditemukan dan diterapkan (minimal, di harness bersama):**

- `backend/tests/Concurrency/support/concurrency.php` sebelumnya hanya menunggu file barrier sampai 180 detik. Jika satu worker keluar lebih awal, runner melaporkan `Workers did not reach the start barrier in time` tanpa sebab dan meninggalkan direktori gate serta proses worker yatim.
- Harness kini mendeteksi worker yang berhenti sebelum barrier melalui `proc_get_status()`, melaporkan exit code beserta stdout/stderr anak, lalu membersihkan seluruh worker dan direktori gate — baik pada kegagalan maupun keberhasilan. Ekspektasi/assertion runner tidak diubah.

**Bukti lokal (bukan bukti CI):**

| Runner | Hasil aktual |
|---|---|
| `php tests/Concurrency/run.php` | PASS — paid: 100 attempt, 5 sukses, 95 ditolak (409), `reserved=5`/`sold=0`, 5 payment, 0 tiket; free: 5 sukses, 95 ditolak, `sold=5`, 5 tiket |
| `php tests/Concurrency/run_payment.php` | PASS — 10 konfirmasi bersamaan, semuanya idempotent OK, tepat 1 tiket, `sold=1`, `reserved=0`, payment `PAID`; diulang 6+ kali tanpa kegagalan barrier |
| `php tests/Concurrency/run_expiry.php` | PASS — 10 proses expiry bersamaan, 5 reservasi kedaluwarsa, 5 pelepasan kuota, `reserved=0`, `sold=0`, 0 tiket; diulang 6+ kali tanpa kegagalan barrier |
| `php tests/Concurrency/run_checkin.php` | PASS — 20 check-in bersamaan, 1 sukses, 19 ditolak (409), 1 attendance, tiket `USED` |
| `php tests/Concurrency/run_capacity.php` | PASS — 40 registrasi + 4 update kapasitas bersamaan; run terakhir 8 registrasi OK, 1 update kapasitas OK, 35 ditolak; final `capacity=8`, `sold=8`, `reserved=0`, 8 tiket. Jumlah sukses per pihak bervariasi antar-run, tetapi invariant `sold <= capacity` dan `sold == registrasi sukses` selalu dipertahankan |

- Kelima runner juga lulus dalam satu urutan bersih (`run.php` → `run_payment.php` → `run_expiry.php` → `run_checkin.php` → `run_capacity.php`), semuanya exit code 0.
- `php -l tests/Concurrency/support/concurrency.php` tanpa syntax error; `vendor/bin/pint --test tests/Concurrency/support/concurrency.php` lulus.
- Database development `campusevent` tidak berubah sebelum/sesudah: 6 user, 22 event, 1 registrasi, 1 payment, 1 ticket, 0 attendance.
- Tidak ada database `campusevent_test_*`, direktori gate, atau proses worker concurrency yang tersisa setelah run.
- Tidak ada perubahan pada `EventService`, `RegistrationService`, `PaymentService`, `CheckInService`, atau skema database pada checkpoint ini.

**Status CI:** perubahan checkpoint ini masih berada di working tree dan **belum di-commit/di-push**, sehingga belum ada run GitHub Actions yang dapat diverifikasi untuknya. CI yang sudah terverifikasi tetap milik commit `b4e0736`: run push `47331516237` dan run pull request `47331749968`, keduanya sukses pada job backend dan frontend. Bukti lokal di atas tidak boleh disamakan dengan hasil CI sampai perubahan ini di-push dan workflow berjalan.
