# TASKS.md
# CAMPUS EVENT — DEVELOPMENT ROADMAP & AI EXECUTION PLAN

**Project:** CampusEvent  
**Project Name:** Integrated Campus Event & Ticketing Management System  
**Document:** Development Roadmap & AI Execution Plan  
**Version:** 1.7<br>
**Status:** Approved Product Scope Baseline; D-08 per-record audit complete but owner disposition blocked; D-09/D-10 implemented and tested; production readiness remains open<br>
**Development Strategy:** Sequential Task Execution  
**Primary Objective:** Membangun sistem manajemen event dan tiket kampus secara bertahap, terstruktur, teruji, dan sesuai dengan seluruh dokumentasi proyek.

---

# 1. DEVELOPMENT PRINCIPLES

Pengembangan CampusEvent wajib mengikuti prinsip berikut:

1. Pengerjaan dilakukan secara bertahap dan berurutan.
2. Setiap tugas harus diselesaikan dan diuji sebelum melanjutkan ke tugas berikutnya.
3. AI wajib membaca dokumentasi proyek sebelum melakukan implementasi.
4. AI tidak boleh mengubah arsitektur atau aturan bisnis tanpa persetujuan pengembang.
5. Setiap fitur harus memiliki hasil implementasi dan pengujian yang dapat diverifikasi.
6. AI wajib mencoba memperbaiki error yang ditemukan.
7. Setiap perubahan kode harus menggunakan Git dengan branch yang sesuai.
8. Dokumentasi wajib disinkronkan dengan implementasi.
9. Setiap tugas harus disertai laporan progres lengkap.
10. AI harus berhenti dan menunggu persetujuan setelah menyelesaikan satu tugas.
11. Penyelesaian proyek ditentukan berdasarkan seluruh kriteria penerimaan, bukan sekadar fitur yang sudah tampil atau dapat digunakan.

## 1.1 Source of Truth

Sebelum memulai pekerjaan, AI wajib membaca:

- `REQUIREMENTS.md`
- `ARCHITECTURE.md`
- `RULES.md`
- `TASKS.md`

Fungsi masing-masing dokumen:

| Dokumen | Fungsi |
|---|---|
| REQUIREMENTS.md | Menentukan kebutuhan dan perilaku sistem |
| ARCHITECTURE.md | Menentukan arsitektur dan teknologi |
| RULES.md | Menentukan standar engineering |
| TASKS.md | Menentukan urutan pengerjaan dan target penyelesaian |

Jika ditemukan konflik, kekurangan, atau ketidaksesuaian, AI wajib melaporkannya dan meminta persetujuan sebelum mengubah keputusan yang telah ditetapkan.

---

# 2. AI EXECUTION WORKFLOW

AI harus menggunakan pola pengerjaan berikut untuk setiap tugas.

## 2.1 Task Execution Cycle

**Step 1 — Context Review**

- Membaca dokumentasi yang relevan.
- Memeriksa struktur repository.
- Memeriksa kode dan fitur yang sudah tersedia.
- Memastikan tidak ada perubahan sebelumnya yang terabaikan.

**Step 2 — Task Implementation**

- Mengerjakan hanya tugas yang sedang ditetapkan.
- Mengikuti arsitektur dan coding rules.
- Tidak menambahkan fitur di luar ruang lingkup.
- Tidak mengubah keputusan teknis tanpa persetujuan.

**Step 3 — Testing**

- Menjalankan pengujian yang relevan.
- Memeriksa hasil implementasi.
- Menguji kondisi normal dan kondisi error.
- Memastikan fitur sebelumnya tidak rusak.

**Step 4 — Error Resolution**

Jika ditemukan error:

1. Analisis penyebab masalah.
2. Tentukan bagian kode yang bermasalah.
3. Perbaiki sesuai dokumentasi.
4. Jalankan pengujian ulang.
5. Catat error yang belum terselesaikan.

Jika perbaikan membutuhkan perubahan arsitektur, skema database yang disepakati, atau aturan bisnis, AI harus meminta persetujuan terlebih dahulu.

**Step 5 — Git Management**

- Gunakan branch sesuai fitur atau tahap.
- Periksa perubahan sebelum commit.
- Buat commit setelah tugas selesai dan pengujian relevan dijalankan.
- Jangan mengubah branch `main` secara langsung.
- Penggabungan ke `main` menunggu persetujuan pengguna.

**Step 6 — Documentation Synchronization**

- Periksa apakah implementasi memengaruhi dokumentasi.
- Perbarui dokumen terkait apabila perubahan telah disetujui.
- Catat perubahan dan alasannya.
- Jangan mengubah keputusan proyek secara sepihak.

**Step 7 — Progress Report**

AI wajib menyampaikan laporan lengkap setelah tugas selesai.

**Step 8 — Approval Gate**

AI wajib berhenti dan menunggu persetujuan pengguna sebelum memulai tugas berikutnya.

## 2.2 Progress Report Format

Setiap laporan progres harus menggunakan format berikut:

### Task Report

**Task:** Nama tugas yang diselesaikan.

**Status:** Completed / Failed / Blocked.

**Implementation Summary:**
- Ringkasan pekerjaan.
- Fitur atau komponen yang dibuat.
- Penjelasan implementasi.

**Files Created:**
- Daftar file baru beserta lokasinya.

**Files Modified:**
- Daftar file yang diubah beserta alasannya.

**Testing Results:**
- Pengujian yang dijalankan.
- Hasil berhasil.
- Hasil gagal.
- Pengujian yang belum dilakukan.

**Error & Resolution:**
- Error yang ditemukan.
- Penyebab.
- Solusi yang diterapkan.
- Kendala yang masih tersisa.

**Git Information:**
- Branch.
- Commit.
- Ringkasan perubahan.

**Documentation Updates:**
- Dokumen yang diperbarui.
- Alasan pembaruan.

**Next Task:**
- Tugas berikutnya yang direncanakan.

**Approval Required:**
AI harus meminta persetujuan pengguna sebelum melanjutkan.

---

# 3. DEVELOPMENT ROADMAP

Pengembangan CampusEvent dibagi menjadi 11 tahap utama.

## PHASE 01 — PROJECT PREPARATION & ENVIRONMENT SETUP

**Objective:** Menyiapkan lingkungan pengembangan dan fondasi repository CampusEvent.

### Tasks

**Task 1.1 — Documentation Review**
- Membaca seluruh dokumen proyek.
- Memahami kebutuhan, arsitektur, dan aturan pengembangan.
- Mengidentifikasi ketergantungan antarfitur.
- Memeriksa konsistensi dokumentasi.

**Task 1.2 — Repository Inspection**
- Memeriksa struktur repository.
- Mengidentifikasi file dan folder yang sudah tersedia.
- Memeriksa branch dan riwayat Git.
- Menghindari penghapusan file yang masih digunakan.

**Task 1.3 — Environment Setup**
- Memastikan PHP 8.2+ (terverifikasi pada PHP 8.5.5) dan Composer tersedia sesuai kebutuhan Laravel.
- Memverifikasi advisory keamanan Composer dan menentukan versi stabil yang digunakan sebelum instalasi dependency.
- Memastikan Node.js dan npm tersedia.
- Menyiapkan Laravel dan Vue.js 3 dengan Vite.
- Menyiapkan konfigurasi lingkungan pengembangan.
- Menyiapkan Axios, Pinia, dan Laravel Sanctum untuk Cookie-Based SPA Authentication.
- Memastikan proyek berada pada folder kerja `C:\laragon\www\campusevent`.

**Task 1.4 — Database Connection**
- Menyiapkan database MySQL.
- Mengatur konfigurasi koneksi melalui environment.
- Memastikan Laravel dapat terhubung ke database.
- Memastikan storage engine menggunakan InnoDB.

**Task 1.5 — Initial Application Setup**
- Menyiapkan struktur frontend dan backend.
- Memastikan aplikasi dapat dijalankan.
- Memastikan frontend dapat berkomunikasi dengan backend.

### Expected Deliverables

- Environment pengembangan siap digunakan.
- Repository terstruktur.
- Laravel berjalan.
- Vue.js dan Vite berjalan.
- Koneksi MySQL berhasil.
- Dokumentasi konfigurasi dasar tersedia.

### Acceptance Criteria

- [x] Aplikasi dapat dijalankan.
- [x] Backend berhasil dijalankan.
- [x] Frontend berhasil dijalankan.
- [x] Koneksi database berhasil.
- [x] Tidak ada konfigurasi rahasia yang dimasukkan ke repository.
- [x] Struktur proyek sesuai ARCHITECTURE.md.

Bukti Phase 01:

- Struktur `backend/` (Laravel) dan `frontend/` (Vue 3 + Vite) sesuai `docs/ARCHITECTURE.md`; entry point ada di `backend/routes/api.php` dan `frontend/src/main.js`.
- `backend/tests/Feature/Api/HealthTest.php`; backend suite MySQL InnoDB **181 tests, 1014 assertions** (Tahap 5); frontend **41 tests** dan `npm run build` berhasil (verifikasi terbaru).
- `backend/.env.example` tersedia dan `.gitignore` mengecualikan `.env`, `*.key`, serta `*.pem`.

---

## PHASE 02 — DATABASE DESIGN, MIGRATION & SEEDER

**Objective:** Membangun struktur database yang sesuai dengan ERD dan kebutuhan CampusEvent.

### Tasks

**Task 2.1 — Database Structure Review**
- Memeriksa seluruh entitas pada ARCHITECTURE.md.
- Memeriksa atribut dan relasi setiap entitas.
- Mengidentifikasi primary key dan foreign key.
- Memastikan aturan unik dan integritas data.

**Task 2.2 — Migration Development**

Membuat migration secara bertahap untuk:

1. `users`
2. `user_roles`
3. `organizations`
4. `organization_members`
5. `events`
6. `event_officers`
7. `registrations`
8. `payments`
9. `tickets`
10. `attendances`

Migration harus mengikuti urutan ketergantungan relasi.

**Task 2.3 — Model Development**

Membuat model Eloquent untuk setiap entitas.

Setiap model harus memiliki:

- Relasi yang sesuai.
- Fillable atau guarded attributes.
- Cast untuk tipe data yang diperlukan.
- Pengaturan sesuai kebutuhan bisnis.

**Task 2.4 — Database Constraints**

Menerapkan:

- Primary Key.
- Foreign Key.
- Unique Constraint.
- Index.
- Nullable dan default value sesuai kebutuhan.

Constraint wajib:

- `user_roles`: UNIQUE(user_id, role).
- `event_officers`: UNIQUE(event_id, user_id) dan INDEX(user_id).
- `events`: `location` dan `category` wajib terisi; INDEX(status, category).
- `registrations`: `expires_at` nullable; INDEX(status, expires_at).
- `payments`: UNIQUE(registration_id).
- `tickets`: UNIQUE(registration_id), UNIQUE(ticket_code), UNIQUE(token_hash).
- `attendances`: UNIQUE(ticket_id).

**Task 2.5 — Factory and Seeder**

Membuat Factory untuk kebutuhan data pengujian.

Membuat Seeder untuk:

- Role pengguna pada `user_roles` (satu akun dapat memiliki beberapa role).
- Akun pengujian.
- Organisasi contoh.
- Penugasan petugas check-in contoh pada `event_officers`.
- Data event contoh apabila diperlukan.

Data seeder harus bersifat aman dan tidak menggunakan kredensial produksi.

**Task 2.6 — Database Validation**

- Menjalankan migration.
- Menjalankan seeder.
- Memeriksa relasi.
- Memeriksa constraint.
- Memastikan migration dapat dijalankan kembali melalui proses pengujian yang sesuai.

### Expected Deliverables

- Migration lengkap.
- Model dan relasi Eloquent.
- Factory.
- Seeder.
- Database MySQL siap digunakan.

### Acceptance Criteria

- [x] Semua tabel sesuai rancangan.
- [x] Foreign Key berfungsi.
- [x] Unique Constraint berfungsi.
- [x] Index tersedia sesuai kebutuhan.
- [x] Relasi Eloquent berjalan.
- [x] Seeder berhasil dijalankan.
- [x] Tidak ada struktur database yang bertentangan dengan ARCHITECTURE.md.

Bukti Phase 02:

- Migration `2026_11_19_070001` sampai `2026_11_19_070009` mencakup `user_roles` hingga `attendances`; `2026_12_04_000001_add_inventory_check_constraints_to_events.php` menambahkan CHECK constraint inventori.
- `backend/tests/Feature/Database/SchemaTest.php` dan `backend/tests/Feature/Event/EventInventoryIntegrityTest.php` lulus dalam full backend suite **181 tests, 1014 assertions**.
- Model tersedia di `backend/app/Models/`; factory di `backend/database/factories/`; seeder di `backend/database/seeders/DatabaseSeeder.php` dan `DemoEventsSeeder.php`.

---

## PHASE 03 — AUTHENTICATION & ROLE-BASED ACCESS CONTROL

**Objective:** Membangun autentikasi dan pembatasan hak akses pengguna.

**Status desain saat ini:** Task di bawah mencatat pekerjaan historis. Pemetaan target adalah Admin platform → `SUPER_ADMIN`; User → akun umum (signup teknis saat ini menggunakan `STUDENT`); CIO → relasi pengelolaan organisasi; Staff → assignment event `ACCEPTED`. `ORGANIZATION_ADMIN` tidak otomatis menjadi CIO dan `CHECK_IN_OFFICER` tidak otomatis menjadi Staff. Audit per-record database aktual selesai tanpa perubahan data; perubahan role/ownership tetap **BLOCKED** sampai pemilik mengonfirmasi bukti dan disposisi. Lihat [`FINAL-ACCEPTANCE-REPORT.md`](./FINAL-ACCEPTANCE-REPORT.md).

### Tasks

**Task 3.1 — Authentication**

Mengimplementasikan:

- Login.
- Logout.
- Pengelolaan autentikasi.
- Pengelolaan identitas pengguna.
- Validasi kredensial.

**Task 3.2 — User Management**

- Pengelolaan data pengguna.
- Pengelolaan profil.
- Pengaturan role. **LEGACY — NEEDS MIGRATION REVIEW** untuk akun/role yang sudah ada; jangan menambah role organisasi atau Staff secara otomatis.
- Validasi data pengguna.

**Task 3.3 — RBAC Implementation — LEGACY / SUPERSEDED FOR TARGET ACCESS MODEL**

Menerapkan empat aktor utama:

1. Super Admin (`SUPER_ADMIN`; istilah teknis untuk Admin platform).
2. Admin Organisasi (`ORGANIZATION_ADMIN`; **LEGACY — NEEDS MIGRATION REVIEW**, bukan pemetaan otomatis CIO).
3. Petugas Check-in (`CHECK_IN_OFFICER`; **LEGACY — NEEDS MIGRATION REVIEW**, bukan pemetaan otomatis Staff).
4. Mahasiswa (`STUDENT`; role teknis signup historis untuk konteks dasar User, bukan satu-satunya sumber izin).

Satu akun dapat memiliki lebih dari satu role. Hak akses mahasiswa tetap tersedia meskipun akun memiliki role pengelola.

**Task 3.4 — Authorization — LEGACY / NEEDS MIGRATION REVIEW**

- Membuat middleware atau mekanisme authorization.
- Membatasi akses endpoint berdasarkan role.
- Memastikan role `ORGANIZATION_ADMIN` hanya mengakses organisasi yang tercatat pada `organization_members` (**legacy; verifikasi/migrasikan relasi sebelum diperlakukan sebagai CIO**).
- Membatasi role `CHECK_IN_OFFICER` pada event yang tercatat pada `event_officers` (**legacy; verifikasi/migrasikan assignment sebelum diperlakukan sebagai Staff**).
- Memastikan mahasiswa tidak dapat mengakses fungsi administrasi.
- Memastikan penentuan role tidak bergantung pada data yang dikirim frontend.

**Task 3.5 — Frontend Authentication**

- Membuat halaman login.
- Mengelola authentication state menggunakan Pinia.
- Mengatur proteksi halaman.
- Mengatur komunikasi autentikasi melalui Axios menggunakan cookie-based session dan CSRF token.
- Tidak menyimpan token autentikasi di localStorage.
- Menangani kondisi session atau token tidak valid.

### Expected Deliverables

- Authentication API.
- User management.
- RBAC.
- Login interface.
- Proteksi endpoint dan halaman.

### Acceptance Criteria

- [x] Login berfungsi.
- [x] Logout berfungsi.
- [x] Password menggunakan hashing.
- [x] Setiap role memiliki hak akses yang sesuai.
- [x] Endpoint terlindungi.
- [x] Pengguna tidak dapat mengakses resource tanpa izin.
- [x] Pengujian autentikasi dan authorization berhasil.

Catatan: checkbox Phase 03 merekam penyelesaian historis untuk model saat itu, bukan bukti bahwa `ORGANIZATION_ADMIN`/`CHECK_IN_OFFICER` memenuhi model target. Pemetaan aktual tetap **BLOCKED** hingga audit database.

Bukti Phase 03:

- `backend/app/Http/Controllers/Api/V1/AuthController.php`; `AuthenticationTest.php` (20 tests), `UserManagementTest.php` (8 tests), dan `EmailVerificationTest.php` (14 tests).
- `backend/app/Models/User.php` memakai cast `password => hashed`; `backend/routes/api.php` memakai `auth:sanctum` dan middleware `role`.
- `backend/tests/Feature/Integration/SecurityValidationTest.php` (6 tests) membuktikan endpoint terlindungi dan akses lintas pengguna ditolak.
- Frontend: `LoginView.vue`, `RegisterView.vue`, `stores/auth.js`, `services/api.js`, dan `router/guards.test.js`; autentikasi memakai cookie-based Sanctum, bukan token di localStorage.

---

## PHASE 04 — ORGANIZATION MANAGEMENT

**Objective:** Membangun pengelolaan organisasi kampus.

### Tasks

**Task 4.1 — Organization API**

- Membuat organisasi secara langsung oleh Admin. **LEGACY — SUPERSEDED:** target organisasi baru hanya dibuat/diaktifkan melalui approval pengajuan User.
- Melihat daftar organisasi.
- Melihat detail organisasi.
- Memperbarui organisasi.
- Mengelola status organisasi.

**Task 4.2 — Organization Membership**

- Menghubungkan pengguna dengan organisasi.
- Mengelola anggota organisasi.
- Mengatur role anggota sesuai kebutuhan. **NEEDS MIGRATION REVIEW** untuk memastikan role organisasi legacy tidak dipakai sebagai pengganti relasi CIO.
- Memeriksa hak akses pengelolaan organisasi.

**Task 4.3 — Frontend Organization Management**

Membuat halaman:

- Daftar organisasi.
- Detail organisasi.
- Form tambah organisasi langsung. **LEGACY — SUPERSEDED:** alur target menggunakan formulir pengajuan User dan review Admin.
- Form edit organisasi.
- Pengelolaan anggota.

**Task 4.4 — Organization Authorization Testing**

- Menguji akses Super Admin. **LEGACY — NEEDS MIGRATION REVIEW** terhadap batas Admin platform.
- Menguji akses Admin Organisasi. **LEGACY — NEEDS MIGRATION REVIEW**, bukan pengujian pengganti otorisasi CIO.
- Menguji akses pengguna dari organisasi lain.
- Memastikan data organisasi tidak dapat dimodifikasi tanpa izin.

### Expected Deliverables

- Organization API.
- Organization management interface.
- Organization membership management.
- Authorization organisasi.

### Acceptance Criteria

- [x] Organisasi dapat dibuat.
- [x] Data organisasi dapat diperbarui.
- [x] Anggota dapat dikelola.
- [x] Pembatasan akses organisasi berjalan.
- [x] Pengujian CRUD dan authorization berhasil.

Catatan: checkbox dan bukti Phase 04 merekam penyelesaian historis. Direct-create Admin dan form tambah organisasi ditandai **SUPERSEDED**; alur target adalah pengajuan User dan approval Admin pada Phase 13–15.

Bukti Phase 04:

- `backend/app/Http/Controllers/Api/V1/OrganizationController.php` dan `backend/app/Policies/OrganizationPolicy.php`.
- `backend/tests/Feature/Organization/OrganizationManagementTest.php` (10 tests) mencakup CRUD, keanggotaan, dan penolakan akses lintas organisasi.
- `frontend/src/views/organizations/OrganizationsView.vue` dan `OrganizationDetailView.vue` menyediakan daftar, detail, form, dan pengelolaan anggota.

---

## PHASE 05 — EVENT MANAGEMENT

**Objective:** Membangun fitur pembuatan dan pengelolaan event kampus.

### Tasks

**Task 5.1 — Event API**

- Membuat event.
- Melihat daftar event.
- Melihat detail event.
- Memperbarui event.
- Mengubah status event.
- Mengelola informasi event.

**Task 5.2 — Event Attributes**

Mengelola informasi:

- Nama event.
- Deskripsi.
- Penyelenggara.
- Lokasi.
- Tanggal dan waktu.
- Kategori event.
- Kapasitas.
- Harga tiket.
- Status publikasi.

**Task 5.3 — Event Business Rules**

- Memvalidasi data event.
- Memvalidasi kapasitas.
- Mengatur status publikasi.
- Memastikan hanya pihak berwenang yang mengelola event.
- Mencegah perubahan yang melanggar aturan transaksi dan tiket yang sudah berjalan.

**Task 5.4 — Frontend Event Management**

Membuat:

- Halaman daftar event.
- Halaman detail event.
- Form tambah event.
- Form edit event.
- Halaman pengelolaan event.
- Fitur pencarian dan filter.

**Task 5.5 — Event Testing**

Menguji CRUD, validasi, status event, dan authorization.

### Expected Deliverables

- Event API.
- Event management interface.
- Event listing.
- Event detail.
- Validasi aturan bisnis event.

### Acceptance Criteria

- [x] Event dapat dibuat.
- [x] Event dapat diperbarui.
- [x] Event dapat ditampilkan.
- [x] Data event tervalidasi.
- [x] Hak akses penyelenggara berfungsi.
- [x] Pengujian event berhasil.

Bukti Phase 05:

- `backend/app/Http/Controllers/Api/V1/EventController.php`, `backend/app/Services/EventService.php`, dan `backend/app/Policies/EventPolicy.php`.
- `backend/tests/Feature/Event/EventManagementTest.php` (20 tests) dan `EventInventoryIntegrityTest.php` (5 tests) mencakup CRUD, validasi jadwal, status, kapasitas, dan akses penyelenggara.
- Frontend: `EventsView.vue`, `EventDetailView.vue`, `EventFormView.vue`, dan `ManageEventsView.vue`; `EventDetailView.test.js` (7 tests).

---

## PHASE 06 — REGISTRATION & TICKET RESERVATION

**Objective:** Membangun sistem registrasi mahasiswa dan reservasi tiket dengan pengendalian kuota.

Tahap ini merupakan fondasi awal untuk menyelesaikan The 30% Hard Problem.

### Tasks

**Task 6.1 — Registration API**

- Membuat endpoint registrasi.
- Mengelola data registrasi.
- Memeriksa identitas mahasiswa.
- Memeriksa status event.
- Memeriksa aturan satu registrasi aktif per mahasiswa untuk event yang sama.
- Menyediakan pembatalan administratif sesuai aturan RULES §11.6.

**Task 6.2 — Ticket Inventory**

Mengimplementasikan tiga atribut inventori:

- `capacity`
- `reserved_count`
- `sold_count`

Menggunakan rumus:

`available = capacity - reserved_count - sold_count`

Menjaga invariant:

`reserved_count + sold_count <= capacity`

**Task 6.3 — Reservation Service**

Mengimplementasikan reservasi menggunakan:

- Database transaction.
- Row-level locking.
- `SELECT FOR UPDATE`.
- Pemeriksaan kuota terbaru setelah lock diperoleh.
- Pembuatan atau pembaruan registrasi PENDING.
- Penambahan `reserved_count`.
- Batas waktu reservasi 10 menit yang disimpan pada `registrations.expires_at`.
- Alur event gratis dalam transaksi yang sama: status `CONFIRMED`, `sold_count` bertambah, `reserved_count` tidak berubah, tiket `ACTIVE` langsung dibuat, dan tidak ada record pembayaran.

**Task 6.4 — Reservation Expiration Foundation**

Menyiapkan mekanisme kedaluwarsa reservasi.

- Menyimpan waktu kedaluwarsa pada `registrations.expires_at`.
- Memeriksa status registrasi.
- Menyiapkan mekanisme pelepasan kuota.
- Mencegah pelepasan kuota berulang.
- Menggunakan index `(status, expires_at)` untuk pemeriksaan reservasi kedaluwarsa.

**Task 6.5 — Frontend Registration**

Membuat:

- Form registrasi.
- Informasi ketersediaan tiket.
- Status registrasi.
- Informasi waktu kedaluwarsa.
- Riwayat registrasi.

**Task 6.6 — Registration Testing**

Menguji:

- Registrasi berhasil.
- Kuota habis.
- Registrasi ganda.
- Event tidak tersedia.
- Reservasi kedaluwarsa.
- Kegagalan transaksi.
- Permintaan bersamaan pada kuota terbatas.
- Pembatalan administratif tidak melepaskan kuota lebih dari sekali.

### Expected Deliverables

- Registration API.
- Registration Service.
- Ticket inventory management.
- Reservation mechanism.
- Reservation expiration foundation.
- Registration interface.

### Acceptance Criteria

- [x] Mahasiswa dapat melakukan registrasi.
- [x] Kuota diperiksa di backend.
- [x] Reservasi menggunakan transaction dan locking.
- [x] Kuota tidak melebihi kapasitas.
- [x] Kuota tidak bernilai negatif.
- [x] Reservasi memiliki batas waktu 10 menit.
- [x] Registrasi ganda ditangani sesuai aturan.
- [x] Pengujian fitur berhasil.

Bukti Phase 06:

- `backend/app/Http/Controllers/Api/V1/RegistrationController.php`, `backend/app/Services/RegistrationService.php`, dan `backend/app/Console/Commands/ExpireReservations.php`.
- `backend/tests/Feature/Registration/RegistrationTest.php` (19 tests), `EventInventoryIntegrityTest.php` (5 tests), dan `TransactionIntegrityTest.php` (4 tests); termasuk `test_student_can_reserve_paid_event_for_ten_minutes` dan penanganan registrasi ganda.
- Concurrency `backend/tests/Concurrency/run.php`: paid dan free, 100 request / 5 tiket -> 5 sukses, 95 ditolak HTTP 409, tanpa overselling (Tahap 6; `docs/HARD_PROBLEM.md`; `docs/PORTFOLIO.md` §13).
- Frontend `frontend/src/views/events/EventDetailView.vue` dan `MyRegistrationsView.vue`; `EventDetailView.test.js` mencakup kuota habis, penolakan 409 dari backend, pencegahan submit ganda, dan error server; total `npm test` 41 tests.

---

## PHASE 07 — SIMULATED PAYMENT

**Objective:** Membangun mekanisme pembayaran simulasi untuk tiket event.

Pembayaran pada CampusEvent tidak menggunakan payment gateway nyata.

### Tasks

**Task 7.1 — Payment API**

- Membuat endpoint pembayaran.
- Mengelola data pembayaran.
- Menghubungkan pembayaran dengan registrasi.
- Mengelola status pembayaran.

**Task 7.2 — Payment Simulation**

Mengimplementasikan simulasi proses pembayaran.

- Menampilkan informasi pembayaran.
- Menyediakan tindakan konfirmasi pembayaran simulasi.
- Memproses status pembayaran.
- Menangani pembayaran yang gagal atau kedaluwarsa.

**Task 7.3 — Payment Confirmation Service**

Menggunakan database transaction untuk:

1. Mengunci data yang diperlukan.
2. Memeriksa status registrasi.
3. Memeriksa waktu kedaluwarsa.
4. Memastikan pembayaran belum diproses.
5. Memperbarui status registrasi.
6. Mengurangi `reserved_count`.
7. Menambah `sold_count`.
8. Membuat tiket.
9. Melakukan commit jika seluruh proses berhasil.

**Task 7.4 — Idempotency**

- Mencegah pembayaran diproses berulang.
- Mencegah penerbitan tiket ganda.
- Memeriksa status transaksi sebelum perubahan.
- Menangani request berulang dengan aman.
- Menggunakan record pembayaran yang sama untuk retry selama reservasi aktif dan belum `PAID`.
- Menolak pembayaran setelah reservasi kedaluwarsa.
- Mengembalikan tiket yang sudah ada tanpa membuat tiket baru ketika pembayaran sudah `PAID`.

**Task 7.5 — Frontend Payment**

Membuat:

- Halaman pembayaran simulasi.
- Informasi biaya.
- Status pembayaran.
- Riwayat pembayaran.
- Informasi pembayaran berhasil atau gagal.

**Task 7.6 — Payment Testing**

Menguji:

- Pembayaran berhasil.
- Pembayaran gagal.
- Pembayaran berulang.
- Pembayaran setelah reservasi kedaluwarsa.
- Kegagalan transaksi.
- Penerbitan tiket setelah pembayaran berhasil.

### Expected Deliverables

- Payment API.
- Payment Service.
- Payment simulation interface.
- Payment status management.
- Transactional payment confirmation.

### Acceptance Criteria

- [x] Pembayaran simulasi berjalan.
- [x] Status pembayaran tersimpan.
- [x] Pembayaran menggunakan transaction.
- [x] Pembayaran kedaluwarsa ditolak.
- [x] Tidak ada pembayaran yang menghasilkan tiket ganda.
- [x] Kuota diperbarui secara konsisten.
- [x] Pengujian pembayaran berhasil.

Bukti Phase 07:

- `backend/app/Http/Controllers/Api/V1/PaymentController.php` dan `backend/app/Services/PaymentService.php`; `PaymentTest.php` (11 tests) dan `TransactionIntegrityTest.php` (4 tests).
- Idempotency: `test_repeated_simulation_after_paid_does_not_issue_duplicate_ticket` dan `test_payment_after_reservation_expiry_is_rejected_and_quota_released_once`.
- `backend/tests/Concurrency/run_payment.php`: 10 konfirmasi bersamaan -> tepat 1 tiket, `sold=1`, `reserved=0`.
- Frontend `frontend/src/views/payments/PaymentView.vue`; `PaymentView.test.js`.

---

## PHASE 08 — E-TICKET & QR CODE

**Objective:** Membangun tiket digital dengan QR Code untuk setiap registrasi yang berhasil dibayar.

### Tasks

**Task 8.1 — Ticket Generation**

- Membuat tiket setelah pembayaran berhasil.
- Menghubungkan tiket dengan registrasi.
- Membuat identitas tiket unik.
- Memastikan satu registrasi tidak menghasilkan tiket ganda.

**Task 8.2 — QR Code Generation**

- Menghasilkan token QR yang unik dan acak.
- Menggunakan token sebagai identitas validasi tiket.
- Menyimpan hash token pada database sesuai ARCHITECTURE.md.
- Tidak menampilkan informasi sensitif pada QR Code.

**Task 8.3 — Ticket Validation API**

- Memeriksa token QR.
- Memeriksa keberadaan tiket.
- Memeriksa status tiket.
- Memeriksa kesesuaian event.
- Menolak token yang tidak valid.

**Task 8.4 — Frontend E-Ticket**

Membuat:

- Halaman tiket digital.
- Tampilan QR Code.
- Informasi event.
- Informasi pemilik tiket.
- Status tiket.
- Riwayat tiket.

**Task 8.5 — Ticket Testing**

Menguji:

- Penerbitan tiket.
- Token valid.
- Token tidak valid.
- Token yang tidak ditemukan.
- Tiket yang sudah digunakan.
- Penerbitan tiket berulang.

### Expected Deliverables

- Ticket API.
- Ticket generation service.
- QR Code generation.
- E-ticket interface.
- Ticket validation.

### Acceptance Criteria

- [x] Tiket dibuat setelah pembayaran berhasil.
- [x] QR Code unik.
- [x] Token tidak disimpan sebagai plaintext.
- [x] Tiket dapat ditampilkan.
- [x] Validasi QR dilakukan melalui backend.
- [x] Tidak ada tiket ganda.
- [x] Pengujian tiket berhasil.

Bukti Phase 08:

- `backend/app/Services/TicketService.php`, `backend/app/Http/Controllers/Api/V1/TicketController.php`, dan `TicketTest.php` (11 tests).
- `test_ticket_show_returns_qr_token_for_owner_and_stores_only_hash`, `test_ticket_token_is_unique_per_ticket`, dan `test_ticket_service_does_not_issue_duplicate_ticket_for_same_registration`.
- Frontend `frontend/src/views/tickets/TicketView.vue` dan `MyTicketsView.vue`; `TicketView.test.js`.

---

## PHASE 09 — CHECK-IN MANAGEMENT

**Objective:** Membangun proses validasi tiket dan pencatatan kehadiran peserta.

### Tasks

**Task 9.1 — Check-in API**

- Membuat endpoint check-in.
- Menerima token QR.
- Memeriksa validitas tiket.
- Memeriksa event terkait.
- Memeriksa bahwa petugas ditugaskan pada event melalui `event_officers`.
- Memeriksa status check-in.

**Task 9.2 — Check-in Service**

Mengimplementasikan:

- Validasi token QR.
- Pemeriksaan status pembayaran atau tiket.
- Pemeriksaan kesesuaian event.
- Pemeriksaan penugasan petugas pada event.
- Pencatatan kehadiran.
- Pencegahan check-in ganda.

**Task 9.3 — Transactional Check-in**

- Menggunakan transaction.
- Mengunci data tiket yang diperlukan.
- Memeriksa kembali status tiket.
- Mencatat attendance.
- Menjamin satu tiket hanya memiliki satu check-in berhasil.

**Task 9.4 — Frontend Check-in**

Membuat:

- Halaman petugas check-in.
- Input atau pemindaian QR Code.
- Informasi valid atau tidak valid.
- Informasi peserta.
- Status kehadiran.

**Task 9.5 — Check-in Testing**

Menguji:

- Tiket valid.
- Tiket tidak valid.
- Tiket dari event lain.
- Tiket yang sudah check-in.
- Dua permintaan check-in bersamaan.

### Expected Deliverables

- Check-in API.
- Check-in Service.
- Attendance management.
- Check-in interface.

### Acceptance Criteria

- [x] QR Code dapat divalidasi.
- [x] Tiket yang tidak valid ditolak.
- [x] Tiket hanya dapat digunakan untuk event yang sesuai.
- [x] Check-in tercatat.
- [x] Check-in ganda dicegah.
- [x] Pengujian check-in berhasil.

Bukti Phase 09:

- `backend/app/Http/Controllers/Api/V1/CheckInController.php` dan `backend/app/Services/CheckInService.php`.
- `backend/tests/Feature/CheckIn/CheckInTest.php` (14 tests) dan `CheckInOfficerManagementTest.php` (14 tests), termasuk penolakan token tidak valid, event berbeda, tiket `VOID`/`USED`, dan check-in ganda.
- `backend/tests/Concurrency/run_checkin.php`: 20 scan bersamaan -> 1 sukses, 19 ditolak HTTP 409, 1 attendance (Tahap 6).
- Frontend `frontend/src/views/checkin/CheckInView.vue` dan `CheckInOfficersView.vue`; `CheckInView.test.js`.

---

## PHASE 10 — DASHBOARD & REPORTING

**Objective:** Menyediakan dashboard dan laporan sesuai hak akses pengguna.

### Tasks

**Task 10.1 — Dashboard API**

Menyediakan data ringkasan yang relevan:

- Jumlah event.
- Jumlah organisasi.
- Jumlah registrasi.
- Jumlah tiket terjual.
- Jumlah peserta check-in.
- Statistik event.

Data yang ditampilkan harus sesuai dengan kebutuhan dan hak akses aktor.

**Task 10.2 — Super Admin Dashboard**

Menampilkan:

- Statistik keseluruhan platform.
- Data organisasi.
- Data event.
- Data pengguna.
- Laporan keseluruhan.

**Task 10.3 — Organization Dashboard**

Menampilkan:

- Statistik event milik organisasi.
- Jumlah registrasi.
- Jumlah tiket terjual.
- Jumlah peserta hadir.
- Informasi laporan event.

**Task 10.4 — Student Dashboard**

Menampilkan:

- Event yang tersedia.
- Registrasi mahasiswa.
- Tiket yang dimiliki.
- Riwayat pembayaran.
- Riwayat keikutsertaan.

**Task 10.5 — Reporting**

- Menyediakan laporan event.
- Menyediakan laporan registrasi.
- Menyediakan laporan kehadiran.
- Memastikan hasil laporan sesuai data database.
- Membatasi data laporan berdasarkan hak akses.

**Task 10.6 — Dashboard Testing**

- Menguji setiap dashboard berdasarkan role.
- Menguji kesesuaian angka statistik.
- Menguji filter dan pencarian.
- Menguji pembatasan akses laporan.

### Expected Deliverables

- Dashboard API.
- Dashboard interface.
- Reporting functionality.
- Statistik event dan peserta.

### Acceptance Criteria

- [x] Dashboard sesuai role.
- [x] Data statistik sesuai database.
- [x] Laporan dapat ditampilkan.
- [x] Data antarorganisasi tidak bocor.
- [x] Pengujian dashboard dan laporan berhasil.

Bukti Phase 10:

- `backend/app/Http/Controllers/Api/V1/ReportController.php` dan `backend/app/Services/ReportService.php`; `ReportTest.php` (11 tests).
- `test_super_admin_dashboard_contains_platform_and_personal_sections`, `test_organization_admin_dashboard_is_scoped_to_owned_organizations`, `test_student_dashboard_returns_only_personal_statistics`, dan `test_organization_admin_cannot_view_reports_of_another_organization`.
- Frontend `DashboardView.vue`, `OfficerDashboardView.vue`, `ReportView.vue`, `MyTicketsView.vue`, dan `MyRegistrationsView.vue`.

---

## PHASE 11 — INTEGRATION, THE 30% HARD PROBLEM & FINAL VALIDATION

**Objective:** Mengintegrasikan seluruh modul, menguji kondisi ekstrem, dan membuktikan bahwa CampusEvent memenuhi kriteria penerimaan.

Tahap ini menjadi tahap validasi akhir proyek.

### 11.1 End-to-End Integration

Mengintegrasikan seluruh alur:

1. Pengguna melakukan login.
2. Admin Organisasi mengelola organisasi.
3. Admin Organisasi membuat event.
4. Mahasiswa melihat event.
5. Mahasiswa melakukan registrasi.
6. Sistem melakukan reservasi tiket.
7. Mahasiswa melakukan pembayaran simulasi.
8. Sistem menerbitkan e-ticket.
9. Petugas melakukan pemindaian QR.
10. Sistem mencatat kehadiran.
11. Admin melihat laporan event.

### 11.2 The 30% Hard Problem Diagnostic

Fokus pengujian:

**A. High Concurrency Race Condition**

Sistem harus mampu menangani banyak mahasiswa yang melakukan reservasi secara bersamaan.

**B. ACID Transaction and Rollback**

Sistem harus mampu menjaga konsistensi database ketika terjadi kegagalan proses reservasi atau pembayaran.

**C. Ticket Overselling Prevention**

Sistem tidak boleh menerbitkan atau mereservasi tiket melebihi kapasitas event.

### 11.3 Critical Concurrency Test

**Test Scenario:**

| Parameter | Nilai |
|---|---:|
| Kapasitas tersisa | 5 tiket |
| Jumlah request bersamaan | 100 |
| Reservasi berhasil | 5 |
| Request ditolak | 95 |
| Overselling | 0 |

**Expected Result:**

- Tepat 5 reservasi berhasil.
- 95 request lainnya ditolak karena kuota habis.
- `reserved_count` dan `sold_count` tidak melebihi kapasitas.
- Tidak ada nilai kuota negatif.
- Tidak ada registrasi ganda yang melanggar aturan.
- Tidak ada transaksi parsial yang merusak konsistensi database.

**Testing Requirements:**

1. Gunakan MySQL InnoDB.
2. Jalankan request secara bersamaan, bukan berurutan biasa.
3. Pastikan pengujian benar-benar mencapai database.
4. Catat jumlah request berhasil dan gagal.
5. Periksa kondisi database setelah pengujian.
6. Simpan bukti pengujian.
7. Ulangi pengujian apabila ditemukan masalah setelah perbaikan.

Pengujian menggunakan SQLite atau mock database tidak dapat menggantikan bukti akhir pengujian locking MySQL InnoDB.

### 11.4 ACID and Rollback Testing

Menguji kondisi:

- Reservasi gagal di tengah proses.
- Pembayaran gagal di tengah proses.
- Penerbitan tiket gagal.
- Dua transaksi mengakses inventori yang sama.
- Pembayaran dan kedaluwarsa terjadi hampir bersamaan.
- Check-in dilakukan bersamaan untuk tiket yang sama.

Pastikan:

- Rollback berjalan.
- Tidak ada data parsial yang tidak valid.
- Kuota kembali konsisten.
- Tidak ada tiket ganda.
- Tidak ada check-in ganda.

### 11.5 Deadlock and Idempotency Testing

- Memeriksa kemungkinan deadlock.
- Memastikan urutan locking konsisten.
- Menguji request berulang.
- Memastikan proses kedaluwarsa tidak melepaskan kuota dua kali.
- Memastikan konfirmasi pembayaran tidak menghasilkan tiket ganda.
- Memastikan check-in tidak tercatat berulang.

### 11.6 Security Validation

- Menguji authentication.
- Menguji RBAC.
- Menguji proteksi endpoint.
- Menguji validasi backend.
- Menguji akses resource antarorganisasi.
- Memastikan data sensitif tidak terekspos.

### 11.7 Final Functional Testing

Memeriksa seluruh kebutuhan dalam REQUIREMENTS.md.

Melakukan pengujian:

- Unit testing.
- Integration testing.
- Feature testing.
- End-to-end testing.
- Concurrency testing.

### 11.8 UI and Application Validation

- Memeriksa seluruh halaman.
- Memeriksa navigasi.
- Memeriksa respons frontend.
- Memeriksa komunikasi API.
- Memeriksa tampilan berdasarkan role.
- Memeriksa loading, error, dan empty state.

### 11.9 Documentation and Repository Validation

Memastikan:

- REQUIREMENTS.md tersedia.
- ARCHITECTURE.md tersedia.
- RULES.md tersedia.
- TASKS.md tersedia.
- Dokumentasi API relevan tersedia.
- Repository bersih dari secret.
- Struktur kode terdokumentasi.
- Riwayat Git dapat ditelusuri.

### Expected Deliverables

- Seluruh modul terintegrasi.
- Hasil pengujian end-to-end.
- Bukti concurrency testing.
- Bukti ACID dan rollback testing.
- Hasil security testing.
- Dokumentasi final.
- Repository yang siap diperiksa dan dipresentasikan.

### Acceptance Criteria

- [x] Seluruh fitur utama berjalan.
- [x] Seluruh modul terintegrasi.
- [x] Tidak ada bug kritis yang belum diselesaikan.
- [x] Pengujian unit berhasil sesuai kriteria.
- [x] Pengujian integrasi berhasil sesuai kriteria.
- [x] Pengujian fitur berhasil sesuai kriteria.
- [x] Pengujian end-to-end berhasil.
- [x] Pengujian concurrency berhasil.
- [x] Skenario 100 request dan 5 tiket tersisa menghasilkan tepat 5 reservasi berhasil dan 95 ditolak.
- [x] Tidak terjadi overselling.
- [x] Tidak terjadi kuota negatif.
- [x] Transaction dan rollback berjalan sesuai kebutuhan.
- [x] Tidak terjadi penerbitan tiket ganda.
- [x] Check-in ganda dicegah.
- [x] Dokumentasi lengkap dan sinkron. — Bukti: `LICENSE` (MIT License, Copyright (c) 2026 Elfend11) dan `docs/PRIVACY_POLICY.md` (draf, Bagian 1–13; belum disahkan sebagai kebijakan resmi atau untuk production).
- [x] Repository siap diperiksa. — Kode, test, dan build siap direview; CI commit `b4e0736` sukses, sedangkan CI untuk perubahan lokal terbaru belum dijalankan.

Bukti Phase 11:

- `backend/tests/Feature/Integration/EndToEndFlowTest.php`, `TransactionIntegrityTest.php`, `SecurityValidationTest.php`, dan `EdgeCaseFlowTest.php` lulus dalam full backend suite **181 tests, 1014 assertions** (Tahap 5).
- `backend/tests/Concurrency/run.php`: paid dan free, 100 request / 5 tiket -> 5 sukses, 95 ditolak HTTP 409, tanpa overselling; `run_payment.php`, `run_expiry.php`, `run_checkin.php`, dan `run_capacity.php` PASS (Tahap 6; `docs/HARD_PROBLEM.md`; `docs/PORTFOLIO.md` §13).
- Frontend: `npm test` **41 tests di 10 file**, `npm run build` berhasil, dan `git diff --check` bersih (verifikasi terbaru); `EventDetailView.test.js` mencakup penolakan HTTP 409 akibat kuota habis.
- Dokumentasi yang tersedia: `README.md`, `docs/REQUIREMENTS.md`, `docs/ARCHITECTURE.md`, `docs/RULES.md`, `docs/TASKS.md`, `docs/DEPLOYMENT.md`, `docs/HARD_PROBLEM.md`, `docs/DEMO.md`, `docs/PORTFOLIO.md`, `docs/PRIVACY_POLICY.md`, `docs/ui-ux-checkpoint.md`, dan `LICENSE`. Catatan terbuka lain (audit dependency development dan CI perubahan lokal) tercatat pada Tahap 4–6.

---

# 3.1 APPROVED PRODUCT SCOPE — IMPLEMENTATION ROADMAP

Phase 01–11 and their evidence record the earlier implementation baseline. They do not prove implementation of the subsequently approved D-01–D-10 scope below. Role names used in those historical phases (including Super Admin, Admin Organisasi, Petugas Check-in, and Mahasiswa) are legacy implementation terminology, not automatic equivalents for target contexts Admin, CIO, Staff, and User. Existing transaction, locking, inventory, expiry, idempotency, and overselling protections remain required and must be preserved while implementing these phases.

Status phase berikut diperbarui berdasarkan implementasi dan bukti pengujian. Phase 19 tetap diblokir oleh kebutuhan verifikasi database; tidak ada pemetaan data legacy yang boleh dilakukan tanpa persetujuan per record.

## PHASE 12 — ORGANIZATION STATUS LIFECYCLE (D-01)

**Status:** COMPLETED
**Dependency:** Tidak ada.

### Task 12.1 — Enforce Organization Status Rules

- Implementasikan transisi `ACTIVE`, `INACTIVE`, dan `SUSPENDED` beserta pencatatan aktor, alasan, dan waktu.
- Blokir publikasi event dan registrasi baru untuk organisasi nonaktif.
- Pertahankan histori transaksi/tiket; jangan otomatis membatalkan tiket terkonfirmasi karena status organisasi berubah.
- Izinkan check-in tiket terkonfirmasi kecuali event dibatalkan.

**Acceptance Criteria:**
- [ ] Transisi status hanya dapat dilakukan oleh Admin dan seluruh perubahan tercatat.
- [ ] Organisasi `INACTIVE`/`SUSPENDED` tidak menerima registrasi baru dan event publiknya tidak ditampilkan.
- [ ] Data histori tidak dihapus; tiket terkonfirmasi tetap dapat check-in selama event tidak dibatalkan.
- [ ] Test mencakup transisi status, akses, registrasi, publikasi, dan check-in.

## PHASE 13 — ORGANIZATION APPLICATION (D-02)

**Status:** COMPLETED
**Dependency:** Tidak ada.

### Task 13.1 — Submit Formal or Community Application

- Sediakan pengajuan untuk organisasi formal maupun komunitas umum.
- Minta informasi organisasi dan representasi pemohon yang berwenang.
- Jangan mewajibkan upload dokumen pada proses dasar.
- Pemohon tetap menjadi User biasa selama belum disetujui.

**Acceptance Criteria:**
- [x] Kedua jenis organisasi dapat mengajukan dengan validasi backend.
- [x] Upload dokumen bukan prasyarat pengajuan.
- [x] Pengajuan tidak memberikan hak CIO sebelum approval.
- [x] Test mencakup input valid, invalid, dan otorisasi.

## PHASE 14 — APPLICATION UNIQUENESS AND HISTORY (D-03)

**Status:** COMPLETED
**Dependency:** Phase 13.

### Task 14.1 — Enforce Application Lifecycle Constraints

- Batasi maksimal satu pengajuan `PENDING` untuk organisasi yang sama.
- Gunakan kandidat kunci Formal `type + normalized_name + normalized_institution`; untuk Komunitas gunakan `type + normalized_name`, dengan kontak sebagai bukti pendukung saja.
- Normalisasi memakai Unicode NFKC, case-folding, trim, dan whitespace berulang digabung; tanda baca/kata bermakna tidak dihapus.
- **OPEN PRODUCT DECISION:** komunitas berbeda dapat memiliki nama sama. Pengajuan dengan key Community yang masih pending ditolak untuk menjaga satu slot pending; nama yang sudah pernah disetujui tetap dapat diajukan sebagai kandidat duplikat baru untuk resolusi manual Admin. Nama saja tidak menentukan apakah organisasi sama atau berbeda.
- Target migration menambahkan registry `identity_key`, `UNIQUE(pending_identity_key)`, dan enforced MySQL CHECK (MySQL 8.0.16+) yang mewajibkan row `PENDING` memiliki pending key sama dengan identity key serta row `APPROVED`/`REJECTED` memiliki pending key `NULL`; transaksi mengunci registry key untuk menangani request paralel.
- Approval/rejection mengubah status dan mengosongkan pending key secara atomik. Pengajuan ditolak tetap tersimpan; pengajuan ulang membuat application row baru.
- Izinkan User mengajukan organisasi berbeda.
- Pertahankan histori pengajuan yang ditolak dan dukung pengajuan ulang sesuai status organisasi.

**Acceptance Criteria:**
- [x] Pengajuan pending duplikat untuk organisasi yang sama ditolak secara konsisten.
- [x] Pengajuan untuk organisasi berbeda oleh User yang sama dapat diproses.
- [x] Penolakan tidak menghapus histori; pengajuan ulang tidak menimpa keputusan sebelumnya.
- [x] Slot pending dilepas pada keputusan terminal; pengajuan ulang membuat record baru dan mengklaim slot yang sama setelah tersedia.
- [x] CHECK dan unique index menolak pending key yang kosong/tidak cocok serta dua aplikasi pending dengan identity key sama.
- [x] Test mencakup request paralel pertama dan transisi status pengajuan.

## PHASE 15 — ADMIN REVIEW AND CIO APPOINTMENT (D-04)

**Status:** COMPLETED
**Dependency:** Phase 13 dan Phase 14.

### Task 15.1 — Approve or Reject Organization Application

- Sediakan review Admin dengan alasan keputusan.
- Approval membuat atau mengaktifkan organisasi melalui alur pengajuan dan menetapkan pemohon sebagai CIO utama.
- Hilangkan pembuatan organisasi operasional langsung oleh Admin; organisasi legacy ditangani melalui Phase 19.

**Acceptance Criteria:**
- [x] Approval menetapkan tepat satu CIO utama dan mencatat keputusan Admin.
- [x] Rejection memerlukan alasan dan mempertahankan histori.
- [x] Pengaju tetap User biasa sebelum approval.
- [x] Pembuatan organisasi manual oleh Admin ditolak backend dan form create langsung dihapus.
- [x] Test mencakup approval, rejection, akses lintas aktor, dan duplikasi.

## PHASE 16 — FORMAL CIO TRANSFER (D-05)

**Status:** COMPLETED (2026-12-12)
**Dependency:** Phase 15.

### Task 16.1 — Request, Accept, and Verify CIO Transfer

- [x] `organizations.cio_user_id` menjadi sumber otorisasi CIO; role `ORGANIZATION_ADMIN` dan keanggotaan legacy tidak memberi hak CIO otomatis.
- [x] CIO dapat mengubah profil serta mengelola event, peserta, dan laporan hanya pada organisasi yang ditetapkan.
- [x] Admin hanya membaca metadata organisasi minimum dan agregat platform; Admin tidak dapat mengakses operasi internal atau laporan event.
- [x] CIO lama mengajukan transfer ke akun calon melalui email akun; permintaan tetap pending sampai calon menerima.
- [x] Calon CIO dapat menerima atau menolak; penolakan calon mempertahankan CIO saat ini.
- [x] Admin hanya dapat menyetujui atau menolak setelah calon menerima; keputusan menyimpan aktor, waktu, alasan, dan histori append-only.
- [x] Pergantian `cio_user_id` dan status request dilakukan atomik di dalam transaksi dengan row lock.
- [x] Constraint unique pada `active_organization_id` membatasi satu transfer aktif per organisasi; CHECK menjaga state lifecycle.
- [x] Admin dapat memulai jalur recovery hanya untuk organisasi yang sudah memiliki CIO terverifikasi. Alasan dan catatan verifikasi diwajibkan; calon tetap harus menerima dan Admin harus menyetujui.
- [x] Tidak ada backfill CIO, pemetaan role legacy, perubahan role global, atau akses otomatis bagi Admin.
- [x] Feature tests mencakup IDOR, cross-organization, urutan acceptance/approval, rejection, recovery, audit append-only, batas Admin, dan unique scope key dalam request bersamaan.
- [x] Frontend menyediakan dashboard/konteks CIO, profil organisasi, inbox transfer untuk calon/CIO, dan antrean review serta recovery Admin.

**Acceptance Criteria:**
- [x] Transfer tidak berlaku sebelum calon menerima dan Admin menyetujui.
- [x] Hanya ada satu CIO utama efektif per organisasi; hanya satu transfer dapat aktif.
- [x] Hak CIO lama dicabut bersamaan dengan pemberian hak CIO baru.
- [x] Jalur CIO tidak aktif mewajibkan alasan dan catatan verifikasi Admin yang tersimpan di audit.
- [x] Penolakan, approval, konkurensi, dan akses sebelum/sesudah transfer diuji.

**Migration:** `2026_12_12_160000_create_cio_transfer_tables.php` membuat `cio_transfer_requests` dan `cio_transfer_history` secara additive. FK menggunakan `RESTRICT`; histori memiliki trigger append-only. Migration diuji pada database test; database operasional tidak diubah pada Phase 4.

**Catatan terbuka:** D-05 belum menetapkan masa berlaku atau mekanisme penarikan request. Request yang menunggu calon tetap aktif sampai calon menerima/menolak. Recovery hanya dapat digunakan untuk organisasi dengan CIO yang sudah ditetapkan secara sah; organisasi legacy tanpa CIO tetap menunggu review D-08. Notifikasi otomatis kepada calon belum dibuat; calon mengakses inbox transfer setelah menerima informasi dari pemohon/Admin.

**Pembaruan Stage 2.1 (2026-12-13):** route `/admin/cio-transfers` yang sebelumnya hanya redirect kini memuat `AdminCioTransfersView` dengan guard `SUPER_ADMIN`, dan menu Admin `Review Transfer CIO` ditambahkan. Fitur review serta recovery Admin tidak dihapus. Route guard dan view diuji.

## PHASE 17 — EVENT STAFF INVITATION LIFECYCLE (D-06)

**Status:** COMPLETED (2026-12-12)
**Dependency:** Phase 15.

### Task 17.1 — Invite and Manage Event Staff

- CIO mengundang akun User yang sudah ada melalui notifikasi aplikasi; expiry tujuh hari.
- Implementasikan status `PENDING`, `ACCEPTED`, `REJECTED`, `REVOKED`, dan `EXPIRED`.
- Pertahankan satu row assignment `event_officers` per event/User sesuai constraint unik; **setiap siklus undangan membuat row histori baru** pada target tabel `staff_invitations`.
- Setelah status terminal, undangan baru memakai row assignment yang ada kembali sebagai `PENDING`, tetapi membuat row undangan baru dengan `invitation_number` baru dan tidak memperbarui/menghapus histori undangan lama. Tolak undangan ulang saat `PENDING` atau `ACCEPTED`.
- Sinkronkan status `(invitation, assignment)` dalam transaksi yang sama: dibuat `(PENDING, PENDING)`, diterima `(ACCEPTED, ACCEPTED)`, ditolak `(REJECTED, REJECTED)`, expired `(EXPIRED, EXPIRED)`, dan revoke `(REVOKED, REVOKED)`.
- Saat assignment `ACCEPTED` dicabut, perbarui invitation siklus terkait menjadi `REVOKED` dan append transisi pada `staff_assignment_history`; jangan hapus histori.
- Hanya assignment dan invitation siklus terkini yang sama-sama `ACCEPTED` memberikan akses ke satu event; invitation terminal tidak memberi akses.
- Pencabutan harus mencabut satu assignment tanpa mengganggu penugasan pada event lain.

**Acceptance Criteria:**
- [x] Invite hanya dapat dilakukan CIO yang berwenang untuk event organisasinya.
- [x] Staff harus menerima undangan sebelum memperoleh akses.
- [x] Status dan expiry tujuh hari ditegakkan backend.
- [x] Tidak ada state invitation/assignment yang tidak sinkron; kegagalan update salah satu row me-rollback transaksi.
- [x] Invitation terminal tidak memberi akses dan tidak ada dua assignment untuk event/User yang sama.
- [x] Satu User dapat ditugaskan pada beberapa event.
- [x] Revoke satu assignment tidak mengubah assignment lain.
- [x] Migration diterapkan pada `campusevent` (MySQL 8.0.30); `event_officers` kosong sebelum migrasi, tanpa backfill legacy; FK menggunakan `RESTRICT`.
- [x] Test membuktikan pembatasan event untuk seluruh status assignment.

**Verification:** Backend suite 232 tests / 1,332 assertions lulus; frontend 56 tests lulus; production build lulus; Pint untuk file Phase 5 yang disentuh dan `git diff --check` lulus. Pemeriksaan Pint seluruh backend masih menandai sepuluh file yang tidak terkait.

**Pembaruan Stage 2.1 (2026-12-13):** kandidat undangan kini menemukan inbox melalui link `Undangan Staff` pada account menu (User/CIO) atau primary navigation (Staff). `/staff/invitations` hanya membutuhkan autentikasi, sedangkan route operasional Staff tetap memerlukan assignment `ACCEPTED` dan guard fail-closed. `AppNavbar.test.js` dan `guards.test.js` mencakup discoverability serta pembatasan akses.

## PHASE 6 — SECURITY HARDENING & REGRESSION

**Status:** COMPLETED WITH DOCUMENTED RESIDUAL RISK (2026-12-12)

### Findings and remediation

| Severity | Finding | Remediation / status |
|---|---|---|
| MEDIUM | Perubahan password tidak mencabut token API atau sesi lain. | Profile update kini mewajibkan password saat ini, mencabut seluruh personal access token, menghapus sesi database lain, dan meregenerasi sesi aktif. |
| MEDIUM | Resource transfer CIO menampilkan catatan recovery kepada CIO lama/calon, termasuk melalui histori. | `recovery_reason` dan `verification_notes` hanya dikirim kepada Admin platform; reason aksi `RECOVERY_INITIATED` disamarkan bagi peserta transfer. |
| MEDIUM | Update profil dapat mengganti email terverifikasi tanpa OTP. | Perubahan email langsung sekarang ditolak. Workflow pending-email + OTP D-10 tetap harus diimplementasikan; email lama tidak diganti melalui jalur ini. |
| LOW / MEDIUM | Composer audit menemukan 7 advisory pada Laravel 12.75.0 dan Guzzle 7.17.2. | Memperbarui dependency terkunci ke Laravel 12.77.0 dan Guzzle 7.18.0 beserta dependency patch terkait; `composer audit` kini bersih. |
| MEDIUM (dev-only) | `npm audit` menemukan advisory pada dependency test `@vue/test-utils` → `js-beautify` → `editorconfig`/`glob`/`minimatch`. | `npm audit --omit=dev` bersih. Perbaikan otomatis memerlukan downgrade `@vue/test-utils` ke 2.4.11, di luar rentang manifest `^2.6.0`; tidak diterapkan agar tidak melakukan perubahan kompatibilitas tanpa evaluasi. |

### Residual risks

- D-10 workflow code is implemented and tested on the dedicated test database. Applying its additive migration to the operational local database remains pending a current backup and schema-impact approval.
- Advisory npm moderat tetap ada hanya pada dependency pengujian/dev. npm tidak menyediakan perbaikan dalam rentang versi sekarang; evaluasi upgrade/downgrade `@vue/test-utils` dan kompatibilitasnya sebelum mengubah lockfile.
- Halaman legacy pengelolaan petugas masih mengarah ke endpoint yang tidak tersedia. Tidak ada bypass otorisasi yang ditemukan; halaman tersebut belum diselaraskan karena role legacy tidak boleh otomatis menjadi Staff.
- Email change fails closed unless all sessions can be revoked using the database session table on the application's default database connection.
- Pemeriksaan Pint seluruh backend masih melaporkan sepuluh file yang tidak terkait dengan perubahan Phase 6.

**Verifikasi akhir:** Backend **235 tests / 1.362 assertions lulus** pada `campusevent_test`; frontend **56 tests lulus**; production build lulus; Pint pada file Phase 6 lulus; `composer audit` tidak menemukan advisory; `npm audit --omit=dev` tidak menemukan vulnerability; `git diff --check` lulus. Full `npm audit` tetap melaporkan 5 advisory moderat dev-only seperti dicatat di atas.

**Database:** Tidak ada migration atau perubahan data yang dilakukan pada Phase 6; backup tidak dibuat karena tidak ada perubahan skema/data.

## PHASE 7 — FRONTEND CONTEXT & WORKFLOW

**Status:** COMPLETED (2026-12-12)

### Implementasi

- Router legacy Check-in Officer dialihkan: `/register/officer`, `/officer`, `/officer/reports/events/:id`, dan `/admin/check-in-officers` tidak membuka workflow legacy.
- Komponen `OfficerLayout`, dashboard Officer legacy, halaman pengelolaan petugas legacy, pendaftaran Officer legacy, dan halaman pengajuan Officer legacy dihapus dari frontend.
- Navigasi kontekstual sekarang memisahkan User, CIO, Staff, dan Admin berdasarkan `cio_organizations`, `staff_events`, dan role platform.
- Route laporan event Staff memverifikasi event assignment aktif melalui `/staff/events` sebelum membuka URL langsung.
- Profil mendukung pembaruan nama/password dan verified email change; email tetap tidak berubah sampai OTP diterima.
- Workflow Staff, transfer CIO, pengajuan organisasi, dan review Admin tetap menggunakan halaman/backend yang sudah ada.

### Validasi

- Frontend: **54 tests lulus** di 11 file.
- Backend: **235 tests / 1.362 assertions lulus**.
- Production build: lulus, 418 modul berhasil ditransformasi.
- Pint: tidak ada file PHP Phase 7 yang disentuh.
- `git diff --check`: lulus.

## GLOBAL NAVIGATION CONSISTENCY REFACTOR

**Status:** COMPLETED (2026-12-12)

- Satu `AppLayout` dan satu `AppNavbar` sekarang membungkus seluruh route aplikasi.
- Layout `DefaultLayout` dan `StudentLayout` dihapus agar tidak ada dua sistem header.
- Navbar menu disusun dari satu konfigurasi berdasarkan auth role/context.
- Admin menggunakan Dashboard, Manajemen Organisasi, Lihat Situs, dan Profil Admin; tidak ada duplikasi.
- Admin yang membuka halaman publik mempertahankan sesi dan akses kembali ke Dashboard.
- Navbar mobile dan desktop memakai komponen serta identitas visual yang sama.
- Frontend: 56 tests lulus di 12 file; production build lulus; `git diff --check` lulus.

## STAFF NAVIGATION & ORGANIZATION WORKSPACE

**Status:** COMPLETED (2026-12-12)

- Staff memakai navbar global dengan Beranda, Organisasi, Lihat Situs, dan profil akun.
- Dashboard Staff dialihkan ke halaman Organisasi Staff.
- Halaman Organisasi Staff hanya menggunakan `/staff/dashboard`, `/staff/events`, undangan Staff, dan `/check-in/*`.
- Staff dapat menerima/menolak undangan, melihat penugasan aktif, membuka check-in, dan memindai QR pada event yang ditugaskan.
- Route `/staff/invitations` tetap tersedia sebagai kompatibilitas dan dialihkan ke workspace Organisasi Staff.
- Route transfer CIO dialihkan keluar untuk Staff; backend tetap membatasi transfer dan check-in terhadap kepemilikan assignment.

## PHASE 8 — INTEGRATION, ROLLOUT & FINAL VERIFICATION

**Status:** COMPLETED WITH PRODUCTION PREREQUISITES (2026-12-12)

### Integration status

- Migration aktif: tidak ada migration pending pada database `campusevent`.
- Database aktif terverifikasi sebagai `campusevent` (31 tabel) dan tidak sama dengan database test.
- Inventory seluruh 22 event konsisten; tidak ada mismatch `reserved_count/sold_count`.
- Orphan inti untuk event, registrasi, pembayaran, tiket, kehadiran, transfer, dan Staff adalah nol.
- CHECK, foreign key, unique constraint, dan trigger append-only terverifikasi aktif pada MySQL 8.0.30.
- Backup `campusevent-pre-phase13-20261212.sql` ditemukan, checksum SHA-256 dicatat, dan restore terisolasi berhasil ke database temporer; 22 tabel dan record penting terverifikasi, lalu database temporer dihapus.
- SHA-256 backup: `D31C5F6D6BCBAA28400FFEF5D9548E2FAF5DEDB01A00F2254FC9F560CE65B0E3`.
- Backend lifecycle dan security suite lulus; targeted end-to-end/lifecycle suite lulus 54 tests / 392 assertions.
- Full backend suite lulus 235 tests / 1.362 assertions.
- Frontend suite lulus 54 tests / 11 file.
- Production build lulus.
- Pint awal melaporkan sepuluh file formatting; seluruh file tersebut diformat lalu final Pint harus dijalankan ulang.
- `composer audit` bersih.
- `npm audit --omit=dev` bersih; full `npm audit` tetap melaporkan 5 advisory moderat dev-only pada rantai test dependency.
- `git diff --check` lulus.

### Production prerequisites

- `APP_ENV=local` dan `APP_DEBUG=true` pada environment saat ini; production wajib `APP_ENV=production`, `APP_DEBUG=false`.
- CORS/Sanctum harus dibatasi ke origin frontend production dan HTTPS; cookie session production harus secure.
- Secret SMTP yang ada pada environment lokal perlu diputar; kredensial tidak boleh dipertahankan untuk deployment.
- Mail, queue worker, scheduler, storage permission, monitoring, logging, backup retention, dan prosedur rollback masih memerlukan konfigurasi environment produksi.
- `docs/PRIVACY_POLICY.md` tetap DRAF sampai operator, retensi, dasar hukum, dan kontak resmi dikonfirmasi.

### Residual decision

- Implementasi fitur dianggap siap untuk evaluasi, tetapi repository belum dinyatakan siap produksi sebelum prasyarat environment dan konfirmasi privasi/secret diselesaikan.

## PRODUCTION READINESS — FINAL STAGE AUDIT

**Status:** NOT READY FOR PRODUCTION (2026-12-12)

### Verified

- Full database backup and isolated restore validation: PASS.
- Full backend suite: 240 tests / 1400 assertions lulus.
- Frontend suite: 61 tests / 13 file lulus.
- Frontend production build: lulus.
- Composer audit: 0 advisory.
- NPM production audit: 0 vulnerability.
- Pint: pass for changed security and concurrency files.
- Concurrent registration, payment, expiry, and capacity runners: PASS.
- Concurrent check-in runner: PASS after fixture was corrected to use
  accepted Staff invitation assignment.
- API smoke UAT: demo Admin, Student, and CIO login contexts verified.

### Security (historical snapshot: 2026-12-12)

- CIO email removed from organization metadata resource.
- Admin user-management endpoint prohibits individual user listing, creation,
  update, role changes, and deletion.
- At this snapshot, D-10 was not implemented; see the 2026-12-13 finalization
  status below for subsequent implementation and verification.
- NPM full audit retains 5 moderate dev/test advisories.

### Blocked requirements

- SMTP/OTP D-10 credential and migration approval.
- Production APP_ENV/APP_DEBUG/CORS/Sanctum/HTTPS/cookie configuration.
- Production SMTP, queue, scheduler, storage, logging, and monitoring.
- Privacy policy operator/legal/retention approval.
- Staging database/domain/deployment rehearsal.
- Manual browser/UAT and physical-camera QR verification.

### Go/No-Go

- **NOT READY** for production.
- **READY FOR STAGING / NOT READY FOR PRODUCTION** only after staging
  environment and D-10 migration/SMTP decisions are available.

## FINAL DOCUMENTATION SYNCHRONIZATION

**Status:** COMPLETED (2026-12-12)

Dokumentasi utama dan pendukung diselaraskan dengan implementasi aktual Phase 1–8,
termasuk:

- Navbar global role-aware untuk Admin, CIO, Staff, dan User/Mahasiswa.
- Mahasiswa biasa memakai Beranda, Jelajahi Event, Dashboard, dan Tiket.
- Staff memakai Beranda, Organisasi, Lihat Situs, dan profil akun; `/dashboard`
  dialihkan ke workspace Staff berdasarkan assignment aktif.
- Workspace Staff menampilkan event assignment ACCEPTED, ringkasan check-in, dan
  pemindai QR embedded.
- CIO mempertahankan navbar Dashboard/Organisasi/Transfer CIO/Lihat Situs.
- Admin mempertahankan menu administratif terpisah dari organisasi dan transfer.
- Email change D-10 belum diimplementasikan sebagai alur OTP; perubahan email
  langsung tetap ditolak.
- Production readiness masih BELUM SIAP; hasil test lama tetap historis.

Dokumen `docs/prompt.md` memiliki bagian instruksi aktif di bagian awal dan arsip
prompt historis yang diberi label eksplisit.

## PRODUCTION READINESS — STAGE 1

**Status:** BACKUP VALIDATED, PRODUCTION NOT READY (2026-12-12)

### Backup and restore

- Full backup:
  `D:\laragon\backups\campusevent\campusevent-full-20261212-224307.sql`
- SHA-256:
  `4C18C37EEF5506B99ECC3C064FD549B37DC6BD2851FA80CF770D4FBFAE5B76F0`
- Restore test: 31 tables, 44 foreign keys, 26 CHECK constraints, 10 triggers,
  23 migration records, and zero table-content mismatches.
- Database active remains `campusevent` and no restore-test database remains.

### Security and deployment status

- Composer audit: 0 advisory.
- NPM production audit: 0 vulnerabilities.
- NPM full audit: 5 moderate advisories in dev/test dependency chain.
- Security fix: organization resource no longer serializes CIO email and direct
  email changes through user-management are prohibited.
- D-10: NOT IMPLEMENTED; migration, pending-email state, OTP delivery/verification,
  session revocation, and email notification still require implementation and
  owner-approved migration/deployment workflow.
- Staging: NOT EXECUTED; no verified staging database/domain/deployment rehearsal.
- Production: NOT READY.

## PHASE 18 — AUTHORIZED REGISTRATION CANCELLATION (D-07)

**Status:** COMPLETED (2026-12-13)
**Dependency:** Phase 12 dan Phase 15.

### Task 18.1 — Implement Scoped Cancellation

- CIO dapat membatalkan registrasi dalam organisasinya dengan alasan.
- Admin hanya dapat membatalkan sebagai pengecualian beralasan dan ter-audit.
- User dan Staff tidak dapat membatalkan.
- Pertahankan mekanisme transaksi, locking, idempotency, expiry, inventory counter, dan pencegahan overselling yang sudah ada.
- Pembatalan atau expiry mempertahankan row registrasi/payment/ticket lama; tiket lama `VOID` tetap `VOID`. Percobaan ulang setelah `CANCELLED` maupun `EXPIRED` membuat row registrasi baru, dengan payment/ticket baru yang terhubung kepadanya.
- Status terminal tidak boleh diubah kembali menjadi `PENDING`/`CONFIRMED`; tidak ada reaktivasi row registrasi atau tiket lama. Registrasi baru berhasil menerbitkan ticket dengan ID/kode/token baru; token lama ditolak saat check-in.
- Target migration mengganti `UNIQUE(event_id, user_id)` dengan generated `active_user_id` dan unique `(event_id, active_user_id)`: nilainya `user_id` untuk `PENDING`/`CONFIRMED`, `NULL` untuk `CANCELLED`/`EXPIRED`. Definisi sintaks target MySQL ada di ARCHITECTURE.md.
- Pertahankan transaksi, `SELECT FOR UPDATE`, expiry 10 menit, idempotency, inventory counter, dan perlindungan overselling.

**Acceptance Criteria:**
- [x] Otorisasi memeriksa kepemilikan organisasi atau hak pengecualian Admin.
- [x] Alasan pembatalan tercatat; akses Admin menghasilkan audit trail lengkap.
- [x] Pembatalan `PENDING` melepaskan reserved counter tepat satu kali.
- [x] Pembatalan `CONFIRMED` melepas sold counter, mempertahankan payment history, dan men-void tiket.
- [x] Re-registration setelah `CANCELLED`/`EXPIRED` menghasilkan row baru tanpa mengaktifkan row terminal atau ticket `VOID` lama.
- [x] Migration mempertahankan semua histori dan memungkinkan beberapa row terminal tetapi hanya satu row aktif per event/User.
- [x] Test mengonfirmasi tidak ada kuota negatif, pelepasan ganda, atau akses lintas organisasi.

**Implementasi Stage 2.1:**

- `RegistrationPolicy::cancel()` memakai `organizations.cio_user_id` atau `SUPER_ADMIN`; role sintetis `ORGANIZATION_ADMIN` dihapus dari syarat pembatalan.
- `CancelRegistrationRequest` mewajibkan alasan 10-1000 karakter.
- `RegistrationService::cancel()` mengunci event, registrasi, payment, dan ticket; status terminal early-return tanpa mutasi; audit ditulis hanya saat pembatalan nyata.
- `RegistrationCancellationAudit` dan migration `2026_12_13_100000_support_registration_history_and_cancellation_audits.php` menyediakan audit append-only serta generated `active_user_id` dengan unique `(event_id, active_user_id)`.
- `ReportView.vue` menyediakan konfirmasi, alasan, loading, dan feedback sukses/gagal untuk CIO.

**Verification:** `RegistrationTest` 30 passed (159 assertions); `EdgeCaseFlowTest` 5 passed (51 assertions); historical full backend 250 passed (1472 assertions); historical frontend 20 files / 127 tests; build 421 modules; Pint passed. Finalization `run_cancel.php` passed with 20 workers, counters `0/0`, ticket `VOID`, and one audit; see the current finalization report for the latest full-suite results.

## PHASE 19 — VERIFIED LEGACY DATA MAPPING (D-08)

**Status:** AUDIT COMPLETE; PER-RECORD MAPPING BLOCKED PENDING OWNER APPROVAL
**Dependency:** Phase 15 dan verifikasi database aktual.

**Read-only audit evidence (2026-12-13):** 9 active users and 9 valid role
assignments (`SUPER_ADMIN` 3, `STUDENT` 5, `CHECK_IN_OFFICER` 1); 0 invalid
role references, duplicate role pairs, duplicate case-insensitive emails, or
users without roles. There are 3 organizations: 1 valid CIO FK with a matching
membership and 2 organizations without a CIO. One valid organization membership,
one valid `ACCEPTED` event-officer assignment, one accepted Staff invitation with
two valid assignment-history rows, and one approved legacy check-in application
with one valid organization-officer link were found. There are 0 duplicate
assignment pairs, 0 core relationship orphans, 0 organization applications, and
0 CIO transfer requests/history. `ORGANIZATION_ADMIN` has 0 assignments. The
accepted event assignment belongs to a `STUDENT` and grants Staff context
through that assignment only;
the role was not changed. The `CHECK_IN_OFFICER` account was not mapped to Staff.
Two organizations need owner evidence; the legacy check-in identity needs owner
disposition. `email_verified_at` is set for all 9 users; 0 users have a pending
email change, and both OTP tables have 0 rows and 0 orphan references. This is a
database snapshot only, not a blanket legacy-verification policy. No role,
account, or ownership data was changed.

### Task 19.1 — Inventory and Map Legacy Accounts Additively

- Sebelum implementasi, verifikasi database aktual, struktur/isi data legacy, dan sumber bukti pemilik data.
- Rencanakan migrasi additive dengan rollback dan preservasi data/histori.
- Jangan otomatis memetakan `ORGANIZATION_ADMIN` menjadi CIO atau `CHECK_IN_OFFICER` menjadi Staff.
- Terapkan mapping per record hanya setelah relasi dan kewenangan terverifikasi serta disetujui.

**Acceptance Criteria:**
- [ ] Verifikasi database dan inventarisasi record legacy tersedia dan disetujui.
- [ ] Mapping per record memiliki bukti organisasi/assignment dan persetujuan yang dapat diaudit.
- [ ] Tidak ada auto-mapping berbasis nama role saja.
- [ ] Audit email verification legacy membedakan akun yang sudah dinyatakan terverifikasi dari status yang belum diperiksa; tidak ada klaim blanket atas kondisi database aktual.
- [ ] Data dan histori lama dipertahankan; rencana rollback diverifikasi sebelum eksekusi.
- [ ] Status BLOCKED tetap sampai prasyarat database dan persetujuan terpenuhi.

## PHASE 20 — ADMIN PLATFORM DATA BOUNDARIES (D-09)

**Status:** IMPLEMENTED; targeted feature tests pass
**Dependency:** Phase 12 dan Phase 15.

### Task 20.1 — Enforce Admin Aggregate-Only Access

- Batasi dashboard Admin pada statistik agregat dan metadata organisasi minimum.
- Tolak akses default ke daftar peserta, data pribadi, transaksi/tiket individu, check-in individu, dan operasi internal organisasi.
- Jika akses audit khusus diperlukan, wajibkan alasan, ruang lingkup, aktor, waktu, dan catatan akses.

**Acceptance Criteria:**
- [x] Endpoint Admin yang dahulu mengekspos pengelolaan akun individual mengembalikan 403; data profil sendiri tetap tersedia.
- [x] Endpoint keputusan platform yang sudah tersedia tetap terikat ke middleware `SUPER_ADMIN` dan konteks objek terkait.
- [x] Akses audit individual tidak ditambahkan; tidak ada jalur pengecualian yang membuka data personal secara default.
- [x] Feature tests mencakup endpoint baca dan operasi tulis terkait, termasuk payload valid dan tidak valid.

## PHASE 21 — VERIFIED EMAIL CHANGE (D-10)

**Status:** IMPLEMENTED; OPERATIONAL LOCAL MIGRATION APPLIED; STAGING SMTP BLOCKED
**Dependency:** Tidak ada.

### Task 21.1 — Verify New Email Before Atomic Change

- Minta konfirmasi password dan kirim OTP ke email baru.
- Pertahankan email lama hingga OTP baru terverifikasi.
- Setelah validasi, ganti email secara atomik, beri notifikasi ke email lama, dan cabut sesi lain atau wajibkan login ulang.
- Akun lama yang telah dinyatakan terverifikasi berdasarkan backfill/kebijakan disetujui tetap dapat login tanpa OTP ulang; status record aktual menunggu audit database. Akun baru tetap wajib OTP.

**Acceptance Criteria:**
- [x] OTP salah, expired, atau terlalu sering dicoba tidak mengubah email akun.
- [x] Email lama tetap aktif sampai OTP email baru terverifikasi.
- [x] Perubahan email terjadi dalam transaksi dan alamat lama menerima notifikasi best-effort dengan status eksplisit.
- [x] Token API dan seluruh sesi database dicabut; request aktif diminta login ulang. Workflow menolak start/verify jika driver atau tabel sesi tidak mendukung pencabutan menyeluruh.
- [x] Test mencakup OTP, expiry, cooldown, batas percobaan, reservasi email, notifikasi, token/session revocation, dan konfigurasi sesi yang tidak didukung.

**Operational evidence (2026-12-13):** Migration
`2026_12_13_110000_add_verified_email_change_support.php` is `Ran` on local
`campusevent` after a verified pre-migration backup/restore and schema-impact
review. A post-migration backup/restore also passed. Focused
`EmailChangeTest`: 9 passed (82 assertions); backend suite: 261 passed
(1,551 assertions). This is not a staging or production run. SMTP delivery and
the real account flow remain unverified externally.

## FINALIZATION STATUS — 2026-12-13

Current evidence and release blockers are recorded in
[`final-project-status.md`](./final-project-status.md),
[`SECURITY-REVIEW.md`](./SECURITY-REVIEW.md), and
[`PRODUCTION-READINESS.md`](./PRODUCTION-READINESS.md).

- D-08 aggregate inventory is complete and **PASS**; per-record mapping remains
  **BLOCKED** pending owner evidence and approval.
- D-09 is implemented for individual user-management routes; they deny all operations with 403.
- D-10 migration is applied locally after verified backup/restore; focused and full backend tests pass. Staging SMTP and production configuration are not verified.
- Latest post-D-10 backup/restore passed. Full backend: 261 tests / 1,551 assertions; full frontend: 21 files / 129 tests; build: 421 modules. Composer and production npm audits are clean; full npm audit retains five moderate dev/test advisories.
- Process-level cancellation concurrency passed previously (20 workers) and was not repeated because D-07 code was unchanged.
- Production remains **NOT READY**: no staging/deployment rehearsal, legal/privacy approval, or production secrets/configuration was available.

---

# 4. GIT & VERSION CONTROL EXECUTION

Pengelolaan Git dilakukan sepanjang proses pengembangan.

## 4.1 Branch Strategy

Gunakan branch `main` sebagai branch utama.

Setiap fitur atau pekerjaan menggunakan branch tersendiri.

Contoh:

| Task | Branch |
|---|---|
| Authentication | `feature/authentication` |
| Database | `feature/database-setup` |
| Organization | `feature/organization-management` |
| Event | `feature/event-management` |
| Registration | `feature/ticket-registration` |
| Payment | `feature/payment-simulation` |
| E-Ticket | `feature/qr-ticket` |
| Check-in | `feature/check-in` |
| Dashboard | `feature/dashboard-reporting` |
| Bug Fix | `fix/issue-description` |

## 4.2 Commit Strategy

Gunakan format pesan commit yang konsisten.

Contoh:

- `feat: add authentication`
- `feat: implement event management`
- `fix: prevent ticket overselling`
- `test: add concurrency testing`
- `refactor: improve registration service`
- `docs: update development roadmap`

## 4.3 Git Restrictions

1. AI tidak boleh mengerjakan fitur langsung pada `main`.
2. AI tidak boleh melakukan force push tanpa persetujuan.
3. AI tidak boleh menghapus branch bersama tanpa persetujuan.
4. AI wajib memeriksa perubahan sebelum commit.
5. AI wajib melaporkan branch dan commit.
6. Merge ke `main` membutuhkan persetujuan pengguna.
7. Jangan memasukkan `.env`, password, atau secret ke repository.

---

# 5. DOCUMENTATION SYNCHRONIZATION

Dokumentasi harus selalu sesuai dengan kondisi implementasi.

## 5.1 Documentation Update Rules

Apabila terjadi perubahan yang telah disetujui:

- Perubahan kebutuhan harus tercermin pada REQUIREMENTS.md.
- Perubahan arsitektur harus tercermin pada ARCHITECTURE.md.
- Perubahan standar engineering harus tercermin pada RULES.md.
- Perubahan urutan atau status tugas harus tercermin pada TASKS.md.

## 5.2 Documentation Change Log

Setiap perubahan dokumentasi harus mencatat:

- Dokumen yang diubah.
- Bagian yang diubah.
- Alasan perubahan.
- Persetujuan yang menjadi dasar perubahan.

AI tidak boleh mengubah kebutuhan atau arsitektur secara sepihak.

## 5.3 Amendment Log

| Versi | Bagian | Perubahan | Dasar |
|---|---|---|---|
| 1.1 | Task 1.3 | PHP 8.3.x, Sanctum, verifikasi advisory Composer, lokasi proyek | F-09, F-10, F-11, F-13 |
| 1.1 | Task 2.2, 2.4, 2.5 | Migration dan constraint `user_roles`, `event_officers`, `location`, `category`, `expires_at` | F-01, F-02, F-03, F-07 |
| 1.1 | Task 3.3, 3.4 | Multi-role dan cakupan akses berdasarkan penugasan | F-07 |
| 1.1 | Task 6.3, 6.4 | Event gratis dan `expires_at` | F-02, F-04 |
| 1.1 | Task 7.4 | Retry pembayaran dan idempotency | F-08 |
| 1.1 | Task 9.1, 9.2 | Pemeriksaan penugasan petugas | F-03 |
| 1.2 | Tahap 1 | Security hardening, verifikasi email OTP, backfill akun lama, dan proteksi data petugas | F-14, F-15 |
| 1.3 | Task 1.3 / PHP runtime | Amend baseline F-10 PHP 8.3.x menjadi 8.2+ agar sesuai constraint `composer.json` (`^8.2`) dan minimum dependency; backend suite lulus pada PHP 8.5.5, PHP 8.2/8.3 belum diuji terpisah, workflow CI memakai PHP 8.5; kemudian dijalankan untuk `b4e0736` (2026-12-05) dan sukses | Tindak lanjut audit 2026-12-02; validasi test lokal |
| 1.4 | Phase 12–21 | Menambahkan roadmap implementasi terpisah bagi D-01–D-10; database legacy mapping ditandai BLOCKED sampai database aktual diverifikasi | Keputusan produk D-01–D-10 yang disetujui |
| 1.5 | Phase 03–04, 14, 17–19, 21 | Menandai tugas role/pembuatan organisasi legacy; menambahkan target identity key, histori undangan, constraint registrasi aktif, dan kebijakan akun lama | Review dokumentasi Stage 8 |
| 1.6 | Phase 03–04, 14, 17–19, 21 | Memperjelas label historis tanpa mengubah status selesai dan menyelaraskan acceptance criteria dengan desain target migration | Revisi terbatas Stage 8 |

---

# 6. TASK STATUS MANAGEMENT

Gunakan status berikut untuk memantau perkembangan:

| Status | Arti |
|---|---|
| NOT STARTED | Belum dikerjakan |
| IN PROGRESS | Sedang dikerjakan |
| TESTING | Sedang diuji |
| BLOCKED | Terhambat |
| COMPLETED | Selesai dan memenuhi kriteria tugas |
| NEEDS REVIEW | Menunggu pemeriksaan atau persetujuan |

## 6.1 Master Progress Checklist

### Phase 01 — Project Preparation

- [x] Task 1.1 Documentation Review — `docs/REQUIREMENTS.md`, `docs/ARCHITECTURE.md`, `docs/RULES.md`, `docs/TASKS.md`, `README.md`.
- [x] Task 1.2 Repository Inspection — struktur `backend/` dan `frontend/`; riwayat Git commit `14fc315`.
- [x] Task 1.3 Environment Setup — `backend/composer.json` (PHP `^8.2`), `frontend/package.json`, `frontend/vite.config.js`, `backend/config/sanctum.php`; CI memakai PHP 8.5.
- [x] Task 1.4 Database Connection — `backend/database/migrations/*`, `backend/phpunit.xml`, `SchemaTest::test_tables_use_innodb`; suite berjalan pada MySQL InnoDB.
- [x] Task 1.5 Initial Application Setup — `backend/routes/api.php`, `frontend/src/main.js`, `frontend/src/App.vue`, `HealthTest.php`; `npm run build` berhasil.

### Phase 02 — Database

- [x] Task 2.1 Database Structure Review — `docs/ARCHITECTURE.md` dan `backend/database/migrations/`.
- [x] Task 2.2 Migration Development — migration `2026_11_19_070001` sampai `2026_11_19_070009`.
- [x] Task 2.3 Model Development — `backend/app/Models/*`; relasi diuji melalui `SchemaTest.php` dan feature tests.
- [x] Task 2.4 Database Constraints — `SchemaTest.php`, `EventInventoryIntegrityTest.php`, dan migration CHECK constraint `2026_12_04_000001`.
- [x] Task 2.5 Factory and Seeder — `backend/database/factories/*`, `DatabaseSeeder.php`, `DemoEventsSeeder.php`.
- [x] Task 2.6 Database Validation — `SchemaTest.php`; full backend suite **181 tests, 1014 assertions**.

### Phase 03 — Authentication & RBAC

- [x] Task 3.1 Authentication — `AuthController.php`; `AuthenticationTest.php` (20 tests).
- [x] Task 3.2 User Management — `UserController.php`, `UserManagementTest.php`, `ProfileView.vue`.
- [x] Task 3.3 RBAC Implementation — `UserRole.php`, `UserRoleAssignment.php`, `EnsureUserHasRole.php`; `SecurityValidationTest.php`.
- [x] Task 3.4 Authorization — `routes/api.php` (`auth:sanctum`, middleware `role`), policies; `SecurityValidationTest.php` (6 tests).
- [x] Task 3.5 Frontend Authentication — `LoginView.vue`, `RegisterView.vue`, `stores/auth.js`, `services/api.js`, `router/guards.test.js`.

### Phase 04 — Organization Management

- [x] Task 4.1 Organization API — `OrganizationController.php`; `OrganizationManagementTest.php`.
- [x] Task 4.2 Organization Membership — migration `organization_members`, `OrganizationPolicy.php`, `OrganizationDetailView.vue`.
- [x] Task 4.3 Frontend Organization Management — `OrganizationsView.vue` dan `OrganizationDetailView.vue`.
- [x] Task 4.4 Organization Authorization Testing — `OrganizationManagementTest.php` (10 tests), termasuk akses lintas organisasi.

### Phase 05 — Event Management

- [x] Task 5.1 Event API — `EventController.php`, `EventService.php`, `EventManagementTest.php`.
- [x] Task 5.2 Event Attributes — migration `events`, `Event.php`, `EventFormView.vue`.
- [x] Task 5.3 Event Business Rules — `EventService.php`, `EventInventoryIntegrityTest.php`.
- [x] Task 5.4 Frontend Event Management — `EventsView.vue`, `EventDetailView.vue`, `EventFormView.vue`, `ManageEventsView.vue`.
- [x] Task 5.5 Event Testing — `EventManagementTest.php` (20 tests) dan `EventInventoryIntegrityTest.php` (5 tests).

### Phase 06 — Registration & Reservation

- [x] Task 6.1 Registration API — `RegistrationController.php`, `StoreRegistrationRequest.php`, `RegistrationTest.php`.
- [x] Task 6.2 Ticket Inventory — `Event::availableQuota()`, CHECK constraint inventori, `EventInventoryIntegrityTest.php`.
- [x] Task 6.3 Reservation Service — `RegistrationService.php` (transaction + `lockForUpdate`); `test_student_can_reserve_paid_event_for_ten_minutes`.
- [x] Task 6.4 Reservation Expiration Foundation — `RegistrationService::expire()`, `ExpireReservations.php`, `test_expiration_command_releases_quota_only_once`.
- [x] Task 6.5 Frontend Registration — `EventDetailView.vue`, `MyRegistrationsView.vue`, `EventDetailView.test.js`.
- [x] Task 6.6 Registration Testing — `RegistrationTest.php` (19 tests), `TransactionIntegrityTest.php`, `run.php` (5/95, HTTP 409), dan `EventDetailView.test.js` (7 tests).

### Phase 07 — Simulated Payment

- [x] Task 7.1 Payment API — `PaymentController.php`, `PaymentService.php`, `PaymentTest.php`.
- [x] Task 7.2 Payment Simulation — `PaymentService::simulate`, `PaymentView.vue`.
- [x] Task 7.3 Payment Confirmation Service — `PaymentService.php` (transaction/lock), `PaymentTest.php`, `TransactionIntegrityTest.php`.
- [x] Task 7.4 Idempotency — `test_repeated_simulation_after_paid_does_not_issue_duplicate_ticket`; `run_payment.php`.
- [x] Task 7.5 Frontend Payment — `PaymentView.vue`, `PaymentView.test.js`.
- [x] Task 7.6 Payment Testing — `PaymentTest.php` (11 tests), `run_payment.php`.

### Phase 08 — E-Ticket & QR Code

- [x] Task 8.1 Ticket Generation — `TicketService.php`, `TicketTest.php`.
- [x] Task 8.2 QR Code Generation — `TicketService.php`; `test_ticket_show_returns_qr_token_for_owner_and_stores_only_hash`.
- [x] Task 8.3 Ticket Validation API — `TicketController.php`, `TicketTest.php`.
- [x] Task 8.4 Frontend E-Ticket — `TicketView.vue`, `MyTicketsView.vue`, `TicketView.test.js`.
- [x] Task 8.5 Ticket Testing — `TicketTest.php` (11 tests).

### Phase 09 — Check-in Management

- [x] Task 9.1 Check-in API — `CheckInController.php`, `CheckInTest.php`.
- [x] Task 9.2 Check-in Service — `CheckInService.php`, `CheckInTest.php`.
- [x] Task 9.3 Transactional Check-in — `CheckInService.php` (transaction/lock); `run_checkin.php` (1 sukses, 19 ditolak HTTP 409).
- [x] Task 9.4 Frontend Check-in — `CheckInView.vue`, `CheckInOfficersView.vue`, `CheckInView.test.js`.
- [x] Task 9.5 Check-in Testing — `CheckInTest.php` (14 tests), `CheckInOfficerManagementTest.php` (14 tests), `run_checkin.php`.

### Phase 10 — Dashboard & Reporting

- [x] Task 10.1 Dashboard API — `ReportController.php`, `ReportService.php`, `ReportTest.php`.
- [x] Task 10.2 Super Admin Dashboard — `DashboardView.vue`; `test_super_admin_dashboard_contains_platform_and_personal_sections`.
- [x] Task 10.3 Organization Dashboard — `DashboardView.vue`; `test_organization_admin_dashboard_is_scoped_to_owned_organizations`.
- [x] Task 10.4 Student Dashboard — `DashboardView.vue`, `MyTicketsView.vue`, `MyRegistrationsView.vue`; `test_student_dashboard_returns_only_personal_statistics`.
- [x] Task 10.5 Reporting — `ReportView.vue`, `ReportController.php`, `ReportTest.php`.
- [x] Task 10.6 Dashboard Testing — `ReportTest.php` (11 tests).

### Phase 11 — Integration & Final Validation

- [x] Task 11.1 End-to-End Integration — `EndToEndFlowTest.php`.
- [x] Task 11.2 The 30% Hard Problem Diagnostic — `docs/HARD_PROBLEM.md`; runner `backend/tests/Concurrency/run*.php`.
- [x] Task 11.3 Critical Concurrency Test — `run.php`: paid/free 100 request, 5 tiket -> 5 sukses, 95 ditolak HTTP 409, tanpa overselling (Tahap 6).
- [x] Task 11.4 ACID and Rollback Testing — `TransactionIntegrityTest.php` (4 tests), `PaymentTest.php`.
- [x] Task 11.5 Deadlock and Idempotency Testing — `run_payment.php`, `run_expiry.php`, `run_checkin.php`; test idempotency di `PaymentTest.php` dan `RegistrationTest.php`.
- [x] Task 11.6 Security Validation — `SecurityValidationTest.php` (6 tests); `docs/PORTFOLIO.md`.
- [x] Task 11.7 Final Functional Testing — backend **181 tests, 1014 assertions**; frontend **41 tests**; `npm run build` berhasil.
- [x] Task 11.8 UI and Application Validation — `docs/ui-ux-checkpoint.md`; `EventDetailView.test.js`; `npm test` dan `npm run build`.
- [x] Task 11.9 Documentation and Repository Validation — dokumen utama tersedia; `.gitignore` mengecualikan secret; catatan terbuka: lisensi/privasi dan CI perubahan lokal (Tahap 3-6).

### Phase 11 Execution Evidence

- End-to-end flow: `backend/tests/Feature/Integration/EndToEndFlowTest.php` (login, organization, event, registration, reservation, payment, e-ticket, check-in, reports).
- ACID/rollback: `backend/tests/Feature/Integration/TransactionIntegrityTest.php` and `backend/tests/Feature/Payment/PaymentTest.php`.
- Security: `backend/tests/Feature/Integration/SecurityValidationTest.php`.
- Concurrency evidence and reproduction commands: `docs/HARD_PROBLEM.md`.
  - `php tests/Concurrency/run.php` (paid and free, 100 requests / 5 tickets: 5 sukses, 95 ditolak HTTP 409, tanpa overselling)
  - `php tests/Concurrency/run_payment.php` (10 concurrent confirmations, 1 ticket)
  - `php tests/Concurrency/run_checkin.php` (20 concurrent scans, 1 attendance, 19 ditolak HTTP 409)
  - `php tests/Concurrency/run_expiry.php` (10 concurrent expiration processes, 1 release each)
  - `php tests/Concurrency/run_capacity.php` (concurrent registrations vs. capacity updates)
- Full backend suite: 122 tests, 628 assertions (snapshot historis Tahap 11). Verifikasi 2026-12-05: **181 tests, 1014 assertions** pada MySQL InnoDB.
- Frontend tests: **41 tests** di 10 file melalui `npm test` (Vitest + Vue Test Utils); termasuk penolakan HTTP 409 kuota habis, pencegahan submit ganda, dan sanitasi error server di `frontend/src/views/events/EventDetailView.test.js`.
- Frontend production build: `npm run build` successful; `git diff --check` bersih pada file yang diubah untuk penanganan penolakan kuota.
- Panduan demo final dan skenario presentasi: `docs/DEMO.md`.

### Final Review Fixes

Final review against REQUIREMENTS.md and ARCHITECTURE.md found and fixed two missing
documented capabilities:

- Student self-registration: `POST /api/v1/auth/register` (FR-01, AC-01) with the
  `STUDENT` role assigned server-side, plus the frontend `/register` page.
- Event deletion: `DELETE /api/v1/events/{id}` (FR-14) for the owning organization
  admin or super admin. Events that already have registrations are rejected with
  `422` to preserve BR-05 registration/ticket history.

### Tahap 1 — Security Hardening & Email OTP

Status: **AWAITING USER REVIEW**. Pekerjaan UI/UX dicatat terpisah pada bagian Tahap 2.

- [x] Menutup kebocoran email petugas pada endpoint event publik; data petugas hanya dikirim kepada pengelola event yang berwenang.
- [x] Memindahkan kredensial database hardcoded dari `backend/phpunit.xml` ke environment lokal/CI.
- [x] Menambahkan migration backfill `email_verified_at` untuk akun lama.
- [x] Menambahkan tabel `email_verification_codes` dengan `UNIQUE(user_id)`.
- [x] Implementasi OTP enam digit melalui Laravel Mail/Gmail SMTP dan penyimpanan hash.
- [x] Menerapkan masa berlaku 10 menit, batas 5 percobaan, cooldown 60 detik, dan rate limit endpoint.
- [x] Registrasi baru tidak auto-login; akun belum terverifikasi ditolak saat login dengan `403 EMAIL_UNVERIFIED`.
- [x] Endpoint `POST /api/v1/auth/verify-otp` dan `POST /api/v1/auth/resend-otp`.
- [x] Halaman frontend `/verify-email` dan alur registrasi tanpa auto-login.
- [x] Akun yang dibuat administrator dianggap terverifikasi agar tidak terkunci.
- [x] Pengujian OTP valid/salah/kedaluwarsa, resend, rate limit, login belum terverifikasi, akun lama, kegagalan pengiriman email, dan kebocoran data petugas.

Bukti pengujian:

- `php artisan test --filter=EmailVerificationTest` — 14 tests, 99 assertions.
- `php artisan test --filter=AuthenticationTest` — 10 tests, 42 assertions.
- `php artisan test --filter=EventManagementTest` — 19 tests, 55 assertions.
- Full backend suite — 137 tests, 727 assertions (snapshot saat Tahap 1). Verifikasi lanjutan 2026-12-05: 181 tests, 1014 assertions (lihat Tahap 5–6).
- Frontend production build — `npm run build` berhasil.

Migration baru:

- `2026_11_22_000001_backfill_email_verified_at.php`
- `2026_11_22_000002_create_email_verification_codes_table.php`

Catatan:
- Backfill akun lama bersifat no-op dan tidak memverifikasi mahasiswa yang belum menyelesaikan OTP.
- `DatabaseSeeder` hanya membuat satu akun `SUPER_ADMIN` dari variabel environment lokal dan bersifat idempotent.
- Perubahan lokal `docs/prompt.md` tidak diubah.

### Tahap 2 — Penyempurnaan UI/UX

Status: **FUNCTIONAL ACCEPTED; MANUAL UAT PARTIAL**. Implementasi frontend telah disinkronkan; verifikasi visual/e2e pada route berotorisasi dilakukan pada 2026-12-02 dan dicatat di [`ui-ux-checkpoint.md`](./ui-ux-checkpoint.md). Validasi Stage 2 dan remediasi Stage 2.1 pada 2026-12-13 dicatat di [`stage-2-validation.md`](./stage-2-validation.md) dan [`stage-2-acceptance.md`](./stage-2-acceptance.md). Browser UAT Stage 2.2 parsial pada 2026-12-13 menguji Admin, User, CIO, alur baca, batas akses, responsive viewport sampel, dan validasi UI pembatalan. Staff login, lifecycle registrasi/pembatalan sukses, kamera/QR, dan full visual/network masih BLOCKED atau NOT TESTED; lihat [`stage-2-manual-uat.md`](./stage-2-manual-uat.md). Stage 2.2 belum diterima.

**Design Read:** CampusEvent adalah platform penemuan event kampus. Pertahankan teal utama `#0F766E`, teal gelap `#115E59`, aksen `#14B8A6`, latar `#F8FAFC`, surface `#FFFFFF`, teks `#0F172A`, teks sekunder `#64748B`, dan border `#E2E8F0`. Gunakan Inter yang sudah ada, navigasi mahasiswa yang ringkas, dashboard admin bergaya SaaS, ritme halaman yang bervariasi, serta kepadatan sesuai konteks. Antislop diterapkan selama implementasi: hindari statistik/klaim rekaan, pola template berulang, ikon dekoratif berlebihan, em dash pada UI, dan target sentuh di bawah 44 px.

- [x] Menyelaraskan fondasi visual, homepage, navigasi responsif, discovery event, detail dan pengelolaan event dengan arah teal.
- [x] Melanjutkan penyelarasan dashboard, registrasi, pembayaran, tiket, check-in/QR, organisasi, dan laporan tanpa mengubah kontrak API atau aturan bisnis.
- [x] Menyediakan loading, empty, dan error state yang relevan pada halaman organisasi dan laporan.
- [x] Memetakan variasi kategori event demo ke empat kategori filter frontend.
- [x] Mengganti susunan “How it works” bernomor tiga langkah dengan alur editorial yang lebih sesuai konten.
- [x] Menyamakan target kontrol kecil yang disentuh dalam scope dengan minimum 44 px.
- [x] Verifikasi visual/e2e untuk dashboard, check-in, tiket, organisasi, dan laporan dengan sesi berotorisasi (bukti: `docs/ui-ux-checkpoint.md`, 2026-12-02).

**Hasil verifikasi yang dijalankan:**

- `npm run build` berhasil; `git diff --check` bersih.
- Homepage dan discovery event tidak overflow pada viewport 360, 390, 768, 1366, dan 1440 px.
- Drawer mobile dapat dibuka dan ditutup dengan Escape; fokus kembali ke tombol menu.
- Filter Seminar, Workshop, Kompetisi, dan Konser, pencarian, serta pagination diuji pada data API lokal.
- Status API tampil terhubung; validasi form registrasi dan enablement input OTP diuji tanpa mengirim form, OTP, atau kredensial.
- API health mengembalikan 200, event list 200, dan CSRF cookie 204 pada target proxy lokal.

**Batas dan sinkronisasi:**

- Gambar referensi yang disebut pada prompt tidak tersedia di workspace; arah warna dan gaya mengikuti kesepakatan tertulis pada `docs/prompt.md`.
- Tidak ada kebutuhan atau endpoint yang ditemukan untuk pengeditan profil mahasiswa; halaman profil/edit tidak ditambahkan.
- Pembatalan mandiri mahasiswa tetap di luar cakupan versi 1 sesuai REQUIREMENTS.md, ARCHITECTURE.md, dan RULES.md.
- Route berotorisasi telah diuji di browser dengan akun uji pada 2026-12-02; data sementara dibersihkan setelah verifikasi. Screenshot referensi asli tetap tidak tersedia, sehingga perbandingan pixel belum dapat dilakukan.

---

### Tahap 3 — Dependency Security & Deployment Readiness

Status: **AWAITING USER REVIEW**. Tidak ada perubahan requirement bisnis, alur reservasi, transaksi, pembayaran, tiket, check-in, atau permission.

- [x] Membaca 5 advisory Composer: `CVE-2026-133743` (`symfony/http-kernel`), `CVE-2026-133751` dan `CVE-2026-133755` (`symfony/mailer`), `CVE-2026-133746` dan `CVE-2026-133754` (`symfony/routing`). Semua diperbaiki pada cabang Symfony 7.4.24.
- [x] Memperbarui patch-level: `symfony/http-kernel` 7.4.23 → 7.4.25, `symfony/http-foundation` 7.4.23 → 7.4.25 (dibutuhkan http-kernel), `symfony/mailer` 7.4.22 → 7.4.24, `symfony/routing` 7.4.23 → 7.4.24. Tidak ada upgrade major.
- [x] `composer audit` bersih setelah pembaruan.
- [x] Menyelaraskan requirement PHP: `composer.json` memakai `^8.2` sesuai Laravel 12/Sanctum/PHPUnit/Symfony 7.4; dokumentasi menyebut PHP 8.2+ dan runtime yang diverifikasi adalah PHP 8.5.5.
- [x] Mengganti README scaffold backend/frontend dengan panduan setup, environment, database, migrasi, seeding, test, dan build yang sesuai repository.
- [x] Menambahkan `.github/workflows/ci.yml` untuk backend test + Composer audit (MySQL 8) dan frontend build. Per 2026-12-05 workflow sudah dijalankan untuk `b4e0736` dan sukses (lihat Tahap 6).
- [x] Menambahkan `docs/DEPLOYMENT.md` berisi checklist HTTPS/trusted proxy, cookie/Sanctum, secret, migrasi, scheduler/queue, backup/restore, monitoring, dan rollback. Deployment production belum dilakukan.
- [x] Menjalankan workflow CI pertama kali dan mencatat hasilnya — selesai untuk `b4e0736` pada 2026-12-05; run push `47331516237` dan pull request `47331749968` sukses (lihat Tahap 6).
- [x] Menetapkan lisensi proyek — MIT, Copyright (c) 2026 Elfend11, disetujui pemilik proyek dan dicantumkan pada `LICENSE`.
- [ ] Menetapkan kebijakan privasi/retensi untuk penggunaan resmi — `docs/PRIVACY_POLICY.md` tersedia sebagai draf; identitas operator, dasar hukum, masa retensi, kontak resmi, dan informasi operasional lain masih perlu dikonfirmasi.

Bukti pengujian tindak lanjut: `composer audit` tanpa advisory, seluruh backend test lulus, dan `npm run build` lulus (angka aktual dicatat pada laporan sesi/`docs/PORTFOLIO.md`).

---

### Tahap 4 — Audit Revisi 4 Desember 2026

Status: **SELESAI DENGAN CATATAN**. Tidak ada perubahan requirement atau aturan bisnis; perubahan berfokus pada penutupan temuan P0/P1 audit.

- [x] Capacity update memakai transaksi dan lock baris event; kapasitas baru ditolak jika di bawah `reserved_count + sold_count`.
- [x] Urutan locking global disatukan: `events` → `registrations` → `payments` → `tickets` → `attendances`; check-in hanya mengunci `tickets`/`attendances`.
- [x] Invariant `reserved_count + sold_count <= capacity` ditegakkan di database melalui CHECK constraint MySQL (plus `capacity >= 1` dan counter non-negatif).
- [x] Runner concurrency memakai database unik `campusevent_test_<Ymd_His>_<hex>`, allowlist nama, loopback-only, guard `APP_ENV`, barrier file, dan hanya menghapus database yang dibuatnya.
- [x] Menambahkan `run_capacity.php` untuk membuktikan race capacity vs. registrasi.
- [x] Menambahkan edge-case test integrasi pembatalan, registrasi ulang, tiket `VOID`, dan status event terminal.
- [x] Menambahkan Vitest + Vue Test Utils (9 file, 36 test) dan script `test`/`test:watch`.
- [x] CI menjalankan backend test + Composer audit dan frontend `npm test` + `npm run build`.
- [x] Menyinkronkan `ARCHITECTURE.md`, `RULES.md`, `HARD_PROBLEM.md`, `TASKS.md`, `README.md`, dan `ui-ux-checkpoint.md`.
- [x] Workflow CI pertama kali di GitHub Actions sudah dijalankan dan sukses untuk `b4e0736`: run push `47331516237` dan pull request `47331749968` (diverifikasi pada Tahap 5/6).
- [ ] `npm audit` penuh masih melaporkan 5 kerentanan moderate pada dependency development; `npm audit --omit=dev` bersih. — Verifikasi audit terbaru: `npm audit --omit=dev` 0 vulnerability; `npm audit` penuh 5 moderate melalui `@vue/test-utils`/`js-beautify`/`glob`/`minimatch`.

Bukti verifikasi 2026-12-04:

- `php artisan test --compact` — **180 tests, 994 assertions lulus**.
- `npm test` — **36 tests lulus** di 9 file.
- `npm run build` — berhasil.
- `composer audit` — 0 advisory.
- Runner concurrency: `run.php`, `run_payment.php`, `run_expiry.php`, `run_checkin.php`, dan `run_capacity.php` semuanya PASS pada MySQL 8.0.30 InnoDB; tidak ada database `campusevent_test_*` yang tersisa dan database development tidak disentuh.

---

### Tahap 5 — Verifikasi Laporan CIO dan Regresi Penuh (2026-12-05)

Status: **SELESAI UNTUK FULL PHPUNIT DAN VERIFIKASI CI**. Tidak ada perubahan kode, fitur, role, atau alur bisnis; pekerjaan hanya berupa verifikasi.

- [x] Memastikan test backend memakai database terisolasi `campusevent_test`, bukan database development `campusevent`.
- [x] Menjalankan `php artisan test --filter=ReportTest` — **11 tests, 99 assertions lulus**.
- [x] Menjalankan full backend suite melalui PHPUnit — **181 tests, 1014 assertions lulus**.
- [x] Menjalankan `npm test` di `frontend/` — **38 tests lulus di 10 file**.
- [x] Menjalankan `npm run build` di `frontend/` — **416 modul** berhasil ditransformasi tanpa error.
- [x] Menjalankan PHP lint pada `EventPolicy.php`, `ReportService.php`, `ReportController.php`, dan `ReportTest.php` — lulus.
- [x] Memastikan database development tidak berubah (6 user, 22 event, 1 registrasi, 1 payment, 1 ticket sebelum dan sesudah test) dan `campusevent_test` kembali kosong.
- [x] Memverifikasi workflow CI untuk `b4e0736`: run push `47331516237` dan run pull request `47331749968` sukses; job backend dan frontend sama-sama lulus.
- [ ] Workflow CI untuk commit dokumentasi baru ini belum berjalan karena perubahan belum di-commit/di-push oleh pemilik proyek.

Catatan: runner konkuren proses-level (`tests/Concurrency/run*.php`) tidak dijalankan ulang pada sesi ini karena berada di luar `php artisan test` dan melibatkan database sementara. Bukti PASS 2026-12-04 di Tahap 4 menjadi rujukan saat itu; verifikasi ulang dicatat di Tahap 6.

---

### Tahap 6 — Checkpoint 003: Verifikasi Concurrency Proses-Level (2026-12-05)

Status: **SELESAI UNTUK BUKTI LOKAL; CI MENUNGGU PUSH**. Tidak ada perubahan fitur, role, alur bisnis, atau skema database; perubahan hanya pada harness verifikasi concurrency.

- [x] Meninjau kelima runner (`run.php`, `run_payment.php`, `run_expiry.php`, `run_checkin.php`, `run_capacity.php`) dan worker-nya: nama database unik, allowlist, guard nama terlindungi, loopback-only, guard `APP_ENV`, dan drop hanya database yang dibuat.
- [x] Mereproduksi kegagalan barrier intermiten (`Workers did not reach the start barrier in time`, exit 2) yang meninggalkan gate dan worker yatim.
- [x] Memperbaiki `tests/Concurrency/support/concurrency.php`: deteksi worker keluar sebelum barrier via `proc_get_status()`, laporkan exit code/stdout/stderr anak, dan selalu bersihkan worker serta gate pada sukses maupun gagal. Assertion runner tidak diubah.
- [x] Menjalankan `run.php` — paid 5 sukses/95 ditolak HTTP 409 (`reserved=5`, `sold=0`, 5 payment, 0 tiket), free 5 sukses/95 ditolak HTTP 409 (`sold=5`, `reserved=0`, 5 tiket), tanpa overselling.
- [x] Menjalankan `run_payment.php` — 10 konfirmasi, tepat 1 tiket, `sold=1`, `reserved=0`; PASS berulang (6+ run) setelah perbaikan.
- [x] Menjalankan `run_expiry.php` — 10 proses, 5 kedaluwarsa, 5 pelepasan kuota, `reserved=0`; PASS berulang (6+ run).
- [x] Menjalankan `run_checkin.php` — 20 percobaan, 1 sukses, 19 ditolak (409), 1 attendance, tiket `USED`.
- [x] Menjalankan `run_capacity.php` — 40 registrasi + 4 update kapasitas; final run `capacity=8`, `sold=8`, `reserved=0`; invariant terjaga.
- [x] Menjalankan kelima runner dalam satu urutan bersih; semuanya exit code 0.
- [x] `php -l` dan `vendor/bin/pint --test` pada harness — lulus.
- [x] Memastikan database development `campusevent` tidak berubah (6 user, 22 event, 1 registrasi, 1 payment, 1 ticket, 0 attendance) dan tidak ada `campusevent_test_*`, gate, atau worker yang tersisa.
- [ ] GitHub Actions untuk perubahan checkpoint ini belum berjalan karena belum di-commit/di-push oleh pemilik proyek.
- [x] CI commit `b4e0736` tetap terverifikasi: run push `47331516237` dan run pull request `47331749968` sukses (backend dan frontend).

Bukti lokal lengkap ada di `docs/PORTFOLIO.md` §13. Bukti lokal ini bukan bukti CI sampai perubahan di-push dan workflow berjalan.

---

# 7. DEFINITION OF DONE

Sebuah task hanya boleh dinyatakan COMPLETED apabila:

1. Implementasi sesuai kebutuhan tugas.
2. Tidak bertentangan dengan REQUIREMENTS.md.
3. Tidak bertentangan dengan ARCHITECTURE.md.
4. Mematuhi RULES.md.
5. Pengujian yang relevan telah dijalankan.
6. Error yang ditemukan telah ditangani atau dilaporkan secara jelas.
7. Tidak merusak fitur yang sudah selesai.
8. Dokumentasi terkait telah diperbarui jika diperlukan.
9. Perubahan telah dicatat dalam Git sesuai aturan.
10. Laporan progres lengkap telah diberikan.
11. Persetujuan pengguna telah diperoleh sebelum melanjutkan ke task berikutnya.

Status COMPLETED untuk suatu task tidak otomatis berarti seluruh proyek telah selesai.

---

# 8. FINAL PROJECT ACCEPTANCE CRITERIA

CampusEvent dapat direkomendasikan sebagai proyek selesai apabila seluruh kriteria berikut terpenuhi.

## 8.1 Functional Requirements

- Seluruh kebutuhan fungsional dalam REQUIREMENTS.md terpenuhi.
- Empat aktor utama dapat menggunakan sistem sesuai kewenangannya.
- Pengelolaan organisasi berjalan.
- Pengajuan organisasi dan lifecycle CIO/Staff Phase 1–8 telah dilaporkan selesai.
- D-10 (perubahan email ber-OTP) belum diimplementasikan; jangan menandai seluruh D-01–D-10 sebagai selesai sampai workflow tersebut diverifikasi.
- Status roadmap Phase 12–21 tidak boleh diperlakukan sebagai bukti implementasi D-10.
- Pengelolaan event berjalan.
- Registrasi dan reservasi tiket berjalan.
- Pembayaran simulasi berjalan.
- E-ticket dan QR Code berfungsi.
- Check-in berfungsi.
- Dashboard dan laporan berfungsi.

## 8.2 Technical Requirements

- Arsitektur sesuai ARCHITECTURE.md.
- Coding standards sesuai RULES.md.
- Database menggunakan MySQL InnoDB.
- Operasi kritis menggunakan transaction.
- Sistem menerapkan locking untuk pengendalian kuota.
- RBAC diterapkan pada backend.
- Error handling dan logging tersedia.
- Struktur kode modular dan mudah dipelihara.

## 8.3 Testing Requirements

- Unit testing.
- Integration testing.
- Feature testing.
- End-to-end testing.
- Security testing.
- Concurrency testing.

Semua hasil harus memiliki bukti pengujian yang dapat diperiksa.

## 8.4 Hard Problem Requirements

- Tepat 5 reservasi berhasil dari 100 request bersamaan dengan 5 tiket tersisa.
- Sebanyak 95 request ditolak karena kuota habis.
- Tidak terjadi overselling.
- Tidak ada kuota negatif.
- Tidak ada transaksi parsial yang merusak konsistensi data.
- Tidak ada penerbitan tiket ganda.
- Tidak ada check-in ganda.
- Pengujian dilakukan pada MySQL InnoDB.

## 8.5 Documentation and Repository

- REQUIREMENTS.md lengkap.
- ARCHITECTURE.md lengkap.
- RULES.md lengkap.
- TASKS.md lengkap dan diperbarui.
- Dokumentasi tambahan yang relevan tersedia.
- Repository dapat dijalankan berdasarkan petunjuk.
- Tidak terdapat secret atau kredensial sensitif.

## 8.6 Final Approval

AI wajib memberikan laporan akhir yang mencakup:

1. Ringkasan seluruh fitur.
2. Ringkasan arsitektur yang diimplementasikan.
3. Daftar pengujian dan hasilnya.
4. Bukti pengujian The 30% Hard Problem.
5. Daftar kendala yang masih tersisa.
6. Kondisi repository.
7. Status seluruh dokumentasi.
8. Rekomendasi penyelesaian proyek.

Keputusan akhir bahwa CampusEvent telah diterima dan selesai berada di tangan pengguna.

---

# 9. FINAL AI EXECUTION INSTRUCTION

AI harus memperlakukan TASKS.md sebagai roadmap utama selama proses pengembangan CampusEvent.

**Aturan yang tidak boleh dilanggar:**

1. Jangan melewati urutan tahap tanpa persetujuan.
2. Jangan mengerjakan beberapa task sekaligus jika task sebelumnya belum diselesaikan dan diperiksa.
3. Jangan mengklaim task selesai tanpa pengujian.
4. Jangan mengubah arsitektur tanpa persetujuan.
5. Jangan mengabaikan error.
6. Jangan mengubah branch `main` secara langsung.
7. Jangan melanjutkan pekerjaan setelah laporan sebelum pengguna memberikan persetujuan.
8. Jangan mengabaikan pengujian The 30% Hard Problem.
9. Jangan menyatakan proyek selesai tanpa seluruh kriteria penerimaan.
10. Selalu menjaga keselarasan kode, database, dokumentasi, dan kebutuhan sistem.

**Execution Principle:**

Build step by step. Test every feature. Fix every identified issue within the approved scope. Preserve architectural decisions. Validate the hard problem with real evidence. Report every completed task. Wait for approval before proceeding.

**CampusEvent must be built based on documented context, not assumptions.**