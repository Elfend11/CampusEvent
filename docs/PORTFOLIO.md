# CampusEvent — Ringkasan Portofolio dan Audit Engineering

**Tanggal snapshot:** 2026-12-02<br>
**Branch:** `docs/architecture-amendment`<br>
**Commit saat audit:** `de07f6e2edcb9eff7b9df68d40ed8c6844479f82`<br>
**Tindak lanjut:** 2026-12-02 pada working tree (belum di-commit); lihat §10.<br>
**Tujuan:** Ringkasan berbasis bukti repository untuk orientasi developer dan evaluasi kesiapan; bukan spesifikasi requirement baru.

> Materi kuliah terpisah tidak tersedia sebagai file pada workspace saat audit. Evaluasi proses di bawah mengikuti prinsip yang dicantumkan dalam permintaan audit.

## 1. Tujuan dan cakupan aplikasi

CampusEvent adalah platform web kampus untuk menemukan dan mengelola event, pendaftaran, reservasi kuota, tiket QR, check-in, dan laporan. Mahasiswa, admin organisasi, petugas check-in, dan super admin memiliki cakupan akses berbeda.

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

**Rekomendasi snapshot:** tambahkan CI yang menjalankan backend suite, build frontend, dependency audit, dan—pada job terkontrol dengan MySQL—uji konkurensi. **Tindak lanjut 2026-12-02:** workflow dasar (backend test + audit, frontend build) sudah ditambahkan di `.github/workflows/ci.yml`. **Tindak lanjut 2026-12-04:** workflow juga menjalankan `npm test`; uji konkurensi tetap tidak dimasukkan ke CI dan workflow belum dijalankan di GitHub Actions.

## 5. Keamanan, privasi, dependency, dan lisensi

### Bukti kontrol yang ada

- Sanctum stateful SPA, CSRF, cookie/session config, role middleware, dan throttling untuk auth/OTP/registrasi.
- OTP dan password memakai hash; test memeriksa OTP hanya disimpan sebagai hash, respons tidak mengekspos password/hash token tiket, serta mahasiswa tidak dapat membaca data registrasi/tiket pengguna lain.
- Event publik tidak mengekspos data petugas. `.env.example` memakai placeholder untuk kredensial.
- Test security yang ada adalah validasi fungsional; tidak ditemukan bukti penetration test atau security review independen.

### Temuan dan risiko yang memerlukan tindakan

1. **Composer dependency advisory — ditangani pada tindak lanjut 2026-12-02.** Snapshot audit menemukan 5 advisory: satu untuk `symfony/http-kernel`, dua untuk `symfony/mailer`, dan dua untuk `symfony/routing`. Versi patch minimum berbeda per komponen. Paket diperbarui pada patch-level yang kompatibel dengan Laravel 12: `symfony/http-kernel` 7.4.23 → 7.4.25, `symfony/http-foundation` 7.4.23 → 7.4.25, `symfony/mailer` 7.4.22 → 7.4.24, dan `symfony/routing` 7.4.23 → 7.4.24. Tidak ada upgrade major. `composer audit` kini bersih dan seluruh backend test dijalankan ulang. Ini bukan bukti bahwa aplikasi pernah dieksploitasi.
2. **Versi PHP — diselaraskan pada tindak lanjut 2026-12-02.** `backend/composer.json` memakai `^8.2`, sesuai requirement Laravel 12, Sanctum 4, PHPUnit 11, dan Symfony 7.4. Dokumentasi aktif (README, ARCHITECTURE, TASKS) kini menyebut PHP 8.2+ dan runtime yang diverifikasi adalah PHP 8.5.5. Kompatibilitas versi lain tidak diklaim sampai diuji pada runtime tersebut.
3. **Privasi operasional belum lengkap.** Kontrol akses dan minimisasi respons diuji, tetapi audit dokumentasi tidak menemukan kebijakan privasi, retensi/penghapusan data, atau prosedur permintaan subjek data. Tetapkan kebutuhan dan yurisdiksi sebelum menambah aturan atau menghapus data.
4. **Lisensi proyek belum jelas untuk distribusi.** `composer.json` menyatakan MIT, tetapi tidak ada file `LICENSE`/`NOTICE` di root; package frontend bersifat private dan tidak menyatakan license. Metadata `package-lock.json` mencakup MIT, MPL-2.0, ISC, Apache-2.0, BSD, dan 0BSD. `composer.lock` juga memuat `phpoption/phpoption` Apache-2.0 serta `nette/schema` dan `nette/utils` dengan metadata pilihan BSD-3-Clause/GPL-2.0/GPL-3.0. Ini bukan penilaian hukum. Konfirmasi lisensi yang dimaksud untuk kode CampusEvent, tambahkan pemberitahuan yang tepat, dan tinjau kewajiban dependency sebelum publikasi/distribusi.

## 6. Dokumentasi, onboarding, dan status dinamis

Dokumen inti cukup kuat untuk memahami intent, data flow, role, aturan transaksi, dan urutan kerja. Root [README.md](../README.md) berisi setup lokal, email OTP, test, dan reproduksi concurrency; [TASKS.md](./TASKS.md) mencatat roadmap dan evidence.

Ada beberapa gap pemeliharaan dokumentasi:

- `backend/README.md` dan `frontend/README.md` masih README scaffold/template pada snapshot. Tindak lanjut 2026-12-02: keduanya sudah diganti dengan panduan setup, environment, database, test, dan build yang sesuai repository.
- `TASKS.md` menyimpan angka test historis berbeda. Tindak lanjut 2026-12-02: angka Phase 11 diberi label snapshot historis dan angka saat itu (140 tests, 737 assertions) dicatat bertanggal; Tahap 2 kini merujuk `docs/ui-ux-checkpoint.md` untuk verifikasi UI berotorisasi. Status “awaiting review” tetap valid karena persetujuan manusia belum diberikan. Angka terbaru 2026-12-04 ada di §11.
- `docs/prompt.md` adalah arsip prompt panjang, bukan sumber status engineering yang ideal; hindari menyalin status terkini ke banyak dokumen.
- README dan arsitektur cukup untuk development lokal. Tindak lanjut 2026-12-02 menambahkan [`DEPLOYMENT.md`](./DEPLOYMENT.md) sebagai checklist operasional; dokumen itu belum dibuktikan melalui deployment nyata.

**Rekomendasi snapshot:** jadikan satu lokasi sebagai status terkini dengan tanggal dan command evidence; tandai catatan lama sebagai historis; perbarui README backend/frontend khusus project; hindari mengulang tabel dan angka test di banyak Markdown. **Tindak lanjut 2026-12-02:** README sudah diganti, angka historis diberi label snapshot, dan status terbaru dirujuk ke `docs/ui-ux-checkpoint.md` serta §10 dokumen ini.

## 7. Kesiapan deployment dan technical debt

**Belum siap untuk production release berdasarkan bukti saat ini.** Advisory Composer sudah ditangani dan `.github/workflows/ci.yml` sudah ditambahkan pada tindak lanjut 2026-12-02, tetapi workflow belum pernah dijalankan di GitHub Actions. Tidak ada konfigurasi Docker/compose atau deployment pipeline yang tercatat, dan tidak ada deployment production yang pernah dilakukan atau diverifikasi. `.env.example` masih berorientasi `local` (debug/insecure cookie); production membutuhkan konfigurasi secret, `APP_DEBUG=false`, HTTPS, secure cookie/CORS origin yang dibatasi, trusted proxy, migrasi terencana, scheduler/queue worker, backup/restore, logging/monitoring, dan uji health/rollback. Checklist-nya ada di [`DEPLOYMENT.md`](./DEPLOYMENT.md), tetapi dokumen tersebut bukan bukti deployment berhasil.

Technical debt yang terlihat dan proporsional untuk ditangani:

1. **Selesai 2026-12-02.** Triage dan patch Composer advisories, lalu validasi regression dengan `composer audit` dan seluruh backend test.
2. **Selesai 2026-12-02.** Samakan PHP support claim (`^8.2`), Composer constraint, dokumentasi, dan versi runtime yang diverifikasi (PHP 8.5.5).
3. **Dibuat 2026-12-02, belum dijalankan.** CI minimum untuk backend test/audit dan frontend build ada di `.github/workflows/ci.yml`; hasil pertama di GitHub Actions belum tersedia.
4. **Selesai 2026-12-04.** Test frontend terpilih ditambahkan dengan Vitest + Vue Test Utils untuk utility, auth store, router guard, dan alur event/payment/ticket/check-in. Test e2e browser penuh tetap rekomendasi.
5. **Rekomendasi, keputusan pemilik data.** Tetapkan license dan privacy/retention policy.
6. **Selesai 2026-12-02.** Ganti README scaffold dengan panduan project-specific dan selaraskan status TASKS/checkpoint/PORTFOLIO.

## 8. Trade-off waktu, kualitas, biaya, dan ketergantungan AI

Desain saat ini mengutamakan integritas kuota dan keamanan dibanding implementasi sederhana: row lock/transaksi menambah kompleksitas dan kontensi, tetapi melindungi invariant tiket; cookie auth memerlukan konfigurasi CSRF/CORS/session yang benar, tetapi menghindari penyimpanan bearer token di browser. AI dapat mempercepat scaffolding dan dokumentasi, sementara review, testing real DB, audit dependency, dan pemahaman manusia tetap memerlukan waktu.

Repository tidak mencatat jam kerja, biaya token/tooling, atau baseline produktivitas. Karena itu tidak ada klaim penghematan atau cost-benefit numerik. Risiko ketergantungan utama adalah menerima kode/keputusan tanpa bisa menjelaskan konsekuensinya, status dokumen usang, dan false confidence dari test terbatas. Mitigasi yang proporsional: human review untuk perubahan security/transaksi, developer walkthrough alur reservasi/payment/check-in, serta metrik waktu/biaya hanya bila evaluasi akademik memang memerlukannya.

## 9. Kesimpulan

CampusEvent memiliki spesifikasi dan pemisahan modul yang memberi dasar engineering cukup baik, test backend yang substantif, serta bukti concurrency terdokumentasi. Penggunaan AI dibatasi secara tertulis, tetapi tanggung jawab dan pemahaman manusia tidak dapat disimpulkan dari artefak AI saja. Setelah tindak lanjut 2026-12-02 dan audit 2026-12-04, dependency security, konsistensi PHP, README onboarding, CI dasar, invariant inventori database, dan test frontend sudah ditangani; yang masih terbuka adalah verifikasi CI pertama di GitHub Actions, license/privacy, screenshot acuan UI, dan deployment production yang benar-benar dijalankan. Temuan ini adalah rekomendasi proses dan kesiapan; bukan perubahan requirement aplikasi.

## 10. Tindak lanjut setelah snapshot (2026-12-02)

Perubahan berikut berada pada working tree setelah snapshot `de07f6e` dan belum di-commit. Status dibedakan antara selesai, belum diuji, dan masih rekomendasi.

| Temuan snapshot | Status | Bukti |
|---|---|---|
| 5 advisory Composer pada Symfony | **Selesai** | `symfony/http-kernel` 7.4.25, `symfony/http-foundation` 7.4.25, `symfony/mailer` 7.4.24, `symfony/routing` 7.4.24; `composer audit` bersih |
| PHP 8.3.x vs `^8.2` | **Selesai** | `composer.json` `^8.2`; README/ARCHITECTURE/TASKS menyebut PHP 8.2+ dan runtime terverifikasi 8.5.5 |
| README scaffold | **Selesai** | `backend/README.md` dan `frontend/README.md` ditulis ulang sesuai repository |
| CI minimum | **Dibuat, belum dijalankan** | `.github/workflows/ci.yml` (backend test + audit, MySQL 8; frontend `npm test` + build) |
| Runbook deployment | **Dokumen dibuat, belum diverifikasi** | `docs/DEPLOYMENT.md`; tidak ada deployment production |
| Verifikasi UI berotorisasi | **Selesai untuk implementasi** | `docs/ui-ux-checkpoint.md`; screenshot acuan asli tidak tersedia |
| Frontend unit/e2e test | **Selesai 2026-12-04 (unit/component)** | Vitest + Vue Test Utils; 36 test lulus; script `test` dan `test:watch` |
| License dan privacy/retention | **Rekomendasi** | Tidak ada `LICENSE`; kebijakan privasi/retensi belum ditetapkan |
| Deployment production | **Belum dilakukan** | Tidak ada bukti deployment, health/rollback production |

Verifikasi tindak lanjut 2026-12-02: `composer audit` 0 advisory; snapshot backend saat itu 140 tests/737 assertions; `npm run build` lulus. Angka terbaru 2026-12-04 ada di §11. Workflow CI belum dieksekusi sehingga belum menjadi bukti.

## 11. Tindak lanjut audit (2026-12-04)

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

Verifikasi aktual 2026-12-04: `php artisan test --compact` **180 tests, 994 assertions lulus**; `npm test` **36 tests lulus**; `npm run build` lulus; `composer audit` 0 advisory; `npm audit --omit=dev` 0 vulnerability (audit penuh masih 5 moderate pada dependency development). Runner `run.php`, `run_payment.php`, `run_expiry.php`, `run_checkin.php`, dan `run_capacity.php` PASS pada MySQL 8.0.30 InnoDB, tanpa menyentuh database development. Workflow CI belum dijalankan di GitHub Actions sehingga belum menjadi bukti remote.
