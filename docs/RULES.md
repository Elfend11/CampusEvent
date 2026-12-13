# RULES.md
# CAMPUS EVENT — CODING RULES & ENGINEERING STANDARDS

**Project:** CampusEvent  
**Project Name:** Integrated Campus Event & Ticketing Management System  
**Document:** Coding Rules & Engineering Standards  
**Version:** 1.6
**Status:** Approved Product Scope Baseline; Phase 1–8 implemented with documented residual risks
**Purpose:** Menjadi pedoman teknis dan standar pengembangan yang wajib dipatuhi selama proses implementasi CampusEvent.

---

## 1. GENERAL ENGINEERING PRINCIPLES

Seluruh proses pengembangan CampusEvent wajib mengikuti prinsip berikut:

1. Mengutamakan Clean Code, modularitas, konsistensi, dan kemudahan pemeliharaan.
2. Mengikuti kebutuhan sistem dalam `REQUIREMENTS.md`.
3. Mengikuti rancangan teknis dan struktur sistem dalam `ARCHITECTURE.md`.
4. Mengikuti seluruh standar pengkodean dalam dokumen ini.
5. Menghindari implementasi yang tidak diperlukan atau berada di luar ruang lingkup proyek.
6. Mengutamakan keamanan, integritas data, dan konsistensi proses bisnis.
7. Setiap perubahan kode harus dapat diuji dan dijelaskan.
8. Tidak boleh mengorbankan integritas transaksi hanya demi menyederhanakan implementasi.

### 1.1 Source of Truth

Urutan acuan pengembangan:

- `REQUIREMENTS.md`: menentukan kebutuhan dan perilaku sistem.
- `ARCHITECTURE.md`: menentukan arsitektur, teknologi, komponen, dan aliran data.
- `RULES.md`: menentukan standar dan batasan implementasi.
- `TASKS.md`: menentukan tahapan serta urutan pengerjaan.

Apabila ditemukan ketidaksesuaian antardokumen, AI wajib melaporkannya dan meminta persetujuan sebelum mengubah keputusan yang telah disepakati.

---

## 2. CLEAN CODE STANDARDS

Kode harus ditulis agar mudah dibaca, dipahami, diuji, dan dikembangkan kembali.

### 2.1 General Rules

1. Gunakan nama variabel, fungsi, class, dan file yang menjelaskan tujuan penggunaannya.
2. Hindari kode duplikat.
3. Hindari fungsi atau method yang memiliki terlalu banyak tanggung jawab.
4. Pisahkan logika berdasarkan fungsi dan tanggung jawabnya.
5. Hindari penggunaan angka atau string konstan secara berulang tanpa penjelasan.
6. Gunakan komentar hanya untuk menjelaskan logika yang tidak langsung terlihat.
7. Hindari nested condition yang terlalu dalam.
8. Hapus kode tidak terpakai, debugging sementara, dan komentar yang sudah tidak relevan.
9. Hindari penggunaan global state yang tidak diperlukan.
10. Jangan membuat abstraksi berlebihan untuk kebutuhan yang sederhana.

### 2.2 Modularity

Setiap modul harus memiliki tanggung jawab yang jelas.

Contoh pemisahan modul:

- Authentication Module
- User Management Module
- Organization Module
- Event Management Module
- Registration Module
- Payment Module
- Ticket Module
- Check-in Module
- Reporting Module

Setiap modul harus berinteraksi melalui mekanisme yang terstruktur dan tidak memiliki ketergantungan yang tidak diperlukan terhadap modul lain.

### 2.3 Maintainability

- Gunakan struktur folder yang konsisten.
- Hindari menempatkan seluruh logika dalam satu file.
- Gunakan komponen yang dapat digunakan kembali.
- Perubahan pada satu modul tidak boleh merusak modul lain.
- Setiap fitur harus memiliki tanggung jawab dan batasan yang jelas.

---

## 3. NAMING CONVENTIONS

Penamaan harus konsisten sesuai bahasa dan teknologi yang digunakan.

### 3.1 PHP — Laravel

Gunakan standar PSR-12 dan konvensi Laravel.

| Elemen | Convention | Contoh |
|---|---|---|
| Class | PascalCase | `EventService` |
| Method | camelCase | `createEvent()` |
| Variable | camelCase | `$eventData` |
| Constant | UPPER_SNAKE_CASE | `MAX_TICKET_LIMIT` |
| Controller | PascalCase + Controller | `EventController` |
| Model | Singular PascalCase | `Registration` |
| Migration | Laravel convention | `create_events_table` |

### 3.2 JavaScript — Vue.js

Gunakan camelCase untuk variabel dan fungsi, serta PascalCase untuk nama komponen.

| Elemen | Convention | Contoh |
|---|---|---|
| Variable | camelCase | `eventData` |
| Function | camelCase | `fetchEvents()` |
| Component | PascalCase | `EventCard.vue` |
| Constant | UPPER_SNAKE_CASE | `API_BASE_URL` |
| Composable | camelCase dengan use | `useAuth.js` |
| Store | camelCase | `authStore.js` |

### 3.3 Database — MySQL

Gunakan snake_case.

| Elemen | Convention | Contoh |
|---|---|---|
| Table | snake_case, plural | `events` |
| Column | snake_case | `event_date` |
| Foreign Key | nama entitas + `_id` | `organization_id` |
| Pivot Table | nama tabel terkait | `organization_members` |
| Index | nama deskriptif | `idx_events_status` |

Hindari nama tabel atau kolom yang tidak menjelaskan makna datanya.

---

## 4. BACKEND DEVELOPMENT RULES

Backend menggunakan Laravel dengan pola MVC dan REST API.

### 4.1 Controller Rules

Controller harus dibuat tipis (*thin controller*).

Controller bertanggung jawab untuk:

1. Menerima HTTP request.
2. Memanggil validasi request.
3. Memanggil Service Layer yang sesuai.
4. Mengembalikan response API.

Controller tidak boleh menjadi tempat utama untuk:

- Logika bisnis kompleks.
- Perhitungan kuota tiket.
- Pengelolaan transaksi yang kompleks.
- Proses pembayaran.
- Logika concurrency.
- Validasi hak akses yang seharusnya ditangani middleware atau policy.

### 4.2 Service Layer

Business logic harus ditempatkan pada Service Layer.

Contoh:

- `EventService`
- `RegistrationService`
- `PaymentService`
- `TicketService`
- `CheckInService`
- `OrganizationService`

Setiap service harus memiliki tanggung jawab yang spesifik.

Contoh pembagian:

- `RegistrationService`: menangani proses reservasi tiket.
- `PaymentService`: menangani simulasi dan konfirmasi pembayaran.
- `TicketService`: menangani penerbitan dan pengelolaan tiket.
- `CheckInService`: menangani validasi QR Code dan check-in.

### 4.3 Request Validation

1. Validasi input wajib dilakukan di backend.
2. Gunakan Laravel Form Request apabila sesuai.
3. Jangan menganggap validasi frontend sebagai pengganti validasi backend.
4. Validasi format, tipe data, panjang input, dan batas nilai.
5. Validasi relasi data dan kepemilikan resource.
6. Tolak input yang tidak sesuai dengan aturan bisnis.

### 4.4 API Rules

1. Gunakan REST API dengan format JSON.
2. Gunakan HTTP method sesuai tujuan operasi.
3. Gunakan HTTP status code secara konsisten.
4. Gunakan struktur response yang seragam.
5. Endpoint yang membutuhkan autentikasi wajib dilindungi.
6. Jangan mengirimkan informasi sensitif melalui response API.
7. Jangan mengandalkan identitas atau role yang dikirim langsung oleh frontend.

---

## 5. FRONTEND DEVELOPMENT RULES

Frontend menggunakan Vue.js 3 dan Vite.

### 5.1 Vue Development Standards

1. Gunakan Composition API.
2. Gunakan `<script setup>` untuk komponen Vue.
3. Pisahkan komponen berdasarkan tanggung jawab.
4. Gunakan reusable components untuk elemen UI yang digunakan berulang.
5. Hindari menempatkan seluruh logika aplikasi dalam satu komponen.
6. Gunakan props dan emits untuk komunikasi antarkomponen.
7. Hindari manipulasi DOM secara langsung jika dapat ditangani melalui mekanisme Vue.

### 5.2 State Management

Gunakan Pinia untuk pengelolaan state global.

State yang dapat dikelola melalui Pinia meliputi:

- Authentication state.
- User information.
- Role dan permission yang ditampilkan pada UI.
- Data global yang digunakan lintas halaman.

Data penting seperti kuota tiket, status pembayaran, dan validitas tiket tetap harus diverifikasi melalui backend.

### 5.3 Axios Service

1. Gunakan Axios sebagai HTTP client.
2. Buat konfigurasi Axios terpusat.
3. Gunakan service API terpisah untuk setiap domain atau modul.
4. Hindari pemanggilan endpoint secara berulang dengan konfigurasi berbeda-beda.
5. Tangani loading state, error response, dan timeout secara konsisten.
6. Jangan menyimpan secret key atau kredensial sensitif pada frontend.

### 5.4 UI Components

Gunakan komponen yang konsisten untuk:

- Button
- Input
- Form
- Modal
- Table
- Card
- Alert
- Loading indicator
- Pagination

Tampilan harus menyesuaikan role pengguna tanpa menjadikan pembatasan UI sebagai satu-satunya mekanisme keamanan.

---

## 6. DATABASE RULES

Database menggunakan MySQL dengan InnoDB sebagai storage engine.

### 6.1 Migration

1. Seluruh perubahan struktur database wajib menggunakan Laravel Migration.
2. Hindari perubahan skema secara manual tanpa migration.
3. Migration harus memiliki fungsi `up()` dan `down()` yang sesuai.
4. Migration harus dapat dijalankan secara berurutan.
5. Jangan menghapus atau mengubah data produksi secara tidak sengaja melalui migration.

### 6.2 Relationships and Constraints

Gunakan Foreign Key untuk menjaga integritas relasi data.

Gunakan Unique Constraint untuk data yang tidak boleh memiliki duplikasi.

Contoh:

- Email pengguna harus unik.
- Kombinasi pengguna dan role pada `user_roles` harus unik.
- Untuk menyimpan histori registrasi berulang, target migration mengganti full unique `(event_id, user_id)` dengan generated nullable `active_user_id` (bernilai `user_id` pada status `PENDING`/`CONFIRMED`, `NULL` pada status terminal) dan unique `(event_id, active_user_id)`.
- Constraint registrasi aktif harus menolak dua row `PENDING`/`CONFIRMED` untuk pasangan event/User yang sama dan mengizinkan row histori terminal; migration tidak boleh menghapus atau menulis ulang histori lama.
- Kombinasi event dan petugas pada `event_officers` harus unik.
- Assignment `event_officers` hanya memberi akses selama statusnya `ACCEPTED`; satu row assignment saat ini dipertahankan per event/User dan setiap siklus undangan memiliki row history baru.
- `staff_invitations` dan `event_officers` hanya boleh memakai status `PENDING`, `ACCEPTED`, `REJECTED`, `REVOKED`, atau `EXPIRED`; status siklus invitation terkini harus sama dengan status assignment.
- Setiap registrasi hanya boleh memiliki satu record pembayaran.
- Token tiket harus unik.
- Satu tiket hanya boleh memiliki satu catatan check-in yang berhasil.

### 6.3 Indexing

Gunakan index pada kolom yang sering digunakan untuk:

- Pencarian.
- Filtering.
- Sorting.
- Relasi tabel.
- Pemeriksaan status.
- Pengambilan data berdasarkan foreign key.

Index harus dibuat berdasarkan kebutuhan query, bukan ditambahkan secara berlebihan.

### 6.4 Database Integrity

1. Gunakan tipe data yang sesuai.
2. Tentukan nullable atau non-nullable berdasarkan kebutuhan.
3. Gunakan default value apabila diperlukan.
4. Gunakan Foreign Key dan Unique Constraint sebagai perlindungan integritas.
5. Hindari menyimpan data yang sama secara tidak perlu.
6. Gunakan database sebagai sumber kebenaran (*source of truth*).

### 6.5 Event Inventory

Pengelolaan kuota event menggunakan tiga nilai:

- `capacity`: kapasitas total event.
- `reserved_count`: jumlah tiket yang sedang direservasi.
- `sold_count`: jumlah tiket yang telah berhasil dibayar.

Rumus ketersediaan:

`available = capacity - reserved_count - sold_count`

Invariant wajib:

`reserved_count + sold_count <= capacity`

AI tidak boleh membuat implementasi yang memungkinkan nilai kuota menjadi negatif atau melebihi kapasitas. Invariant ini juga ditegakkan di database melalui CHECK constraint MySQL (sejak 2026-12-04), sehingga pelanggaran ditolak oleh database, bukan hanya oleh lapisan aplikasi. Perubahan kapasitas wajib memakai transaksi dan lock baris event.

Untuk event gratis, konfirmasi dilakukan dalam transaksi reservasi yang sama: `sold_count` bertambah satu, `reserved_count` tidak berubah, tiket berstatus `ACTIVE` langsung dibuat, dan tidak ada record pembayaran.

Masa berlaku reservasi disimpan pada `registrations.expires_at` dengan batas waktu 10 menit.

---

## 7. ACID & TRANSACTION RULES

Semua operasi kritis yang memengaruhi integritas data wajib menggunakan database transaction.

### 7.1 ACID Principles

**Atomicity**

Seluruh operasi dalam satu transaksi harus berhasil bersama-sama atau dibatalkan seluruhnya.

**Consistency**

Setiap transaksi harus menjaga aturan dan integritas database.

**Isolation**

Transaksi yang berjalan bersamaan tidak boleh menghasilkan kondisi data yang tidak valid.

**Durability**

Data yang sudah berhasil di-commit harus tersimpan secara permanen sesuai jaminan database.

### 7.2 Critical Operations

Operasi berikut wajib menggunakan transaksi:

1. Reservasi tiket.
2. Konfirmasi pembayaran.
3. Pelepasan kuota reservasi yang kedaluwarsa.
4. Penerbitan tiket.
5. Proses check-in.
6. Operasi lain yang mengubah beberapa data terkait dan harus konsisten.

### 7.3 Rollback

1. Jika operasi kritis gagal, transaksi harus di-rollback.
2. Jangan membiarkan sebagian perubahan tersimpan ketika operasi seharusnya bersifat atomik.
3. Error harus ditangani dan dicatat.
4. Jangan mengembalikan status sukses apabila transaksi gagal.
5. Jangan melakukan commit sebelum seluruh perubahan dalam transaksi selesai.

### 7.4 Transaction Boundaries

1. Batasi transaksi pada proses database yang benar-benar membutuhkan konsistensi bersama.
2. Jangan menahan database lock selama pengguna melakukan pembayaran.
3. Jangan menjalankan proses eksternal yang lambat di dalam transaksi kritis.
4. Pastikan urutan penguncian data konsisten untuk mengurangi risiko deadlock.
5. Gunakan mekanisme retry secara terbatas hanya untuk kondisi yang memang aman diulang.

---

## 8. SECURITY STANDARDS

Keamanan harus diterapkan pada seluruh lapisan sistem.

### 8.1 Authentication

1. Password wajib disimpan menggunakan hashing yang aman melalui mekanisme Laravel.
2. Password tidak boleh disimpan dalam bentuk plaintext.
3. Endpoint yang membutuhkan autentikasi harus dilindungi.
4. Proses login harus memiliki validasi dan penanganan kegagalan yang sesuai.
5. Session atau token autentikasi harus dikelola dengan aman.
6. Autentikasi API menggunakan Laravel Sanctum dengan Cookie-Based SPA Authentication.
7. Frontend tidak boleh menyimpan token autentikasi di localStorage.
8. Setiap request yang mengubah data wajib dilindungi CSRF.
9. Session harus diregenerasi setelah login dan diinvalidasi saat logout.
10. Cookie autentikasi menggunakan `HttpOnly`, `Secure` pada deployment HTTPS, dan `SameSite` yang sesuai.
11. Registrasi mandiri tidak boleh membuat sesi login; pengguna wajib memverifikasi email terlebih dahulu.
12. Kode OTP disimpan sebagai hash dan tidak boleh dicatat di log, respons API, atau repository.
13. OTP wajib memiliki masa berlaku, batas percobaan, dan cooldown pengiriman ulang.
14. Akun lama yang dinyatakan terverifikasi berdasarkan kebijakan/backfill yang disetujui tetap dapat login tanpa OTP ulang. Status record aktual tidak boleh dianggap sudah ter-backfill sebelum audit database; akun baru wajib mengikuti OTP.
15. Respons API publik tidak boleh memuat email atau data pribadi petugas event.
16. Perubahan password wajib memverifikasi password saat ini, mencabut personal access token yang ada, menghapus sesi database lain, dan meregenerasi sesi aktif.
17. Perubahan email tidak boleh dilakukan melalui update profil langsung. Workflow D-10 mewajibkan password saat ini, pending email unik, OTP ber-hash, expiry, batas percobaan, cooldown, notifikasi ke email lama, dan pencabutan token/sesi.
18. Perubahan email harus gagal tertutup kecuali sesi disimpan pada driver database, tabel sesi tersedia, dan koneksi sesi sama dengan koneksi database aplikasi; jangan mengklaim sesi lain telah dicabut pada driver yang tidak didukung.

### 8.2 Authorization and Access Context

Produk memiliki empat konteks akses: Admin platform, User, CIO, dan Staff. CIO berasal dari penetapan aktif pada satu organisasi; Staff berasal dari assignment event yang diterima. Konteks tersebut tidak boleh disimpulkan hanya dari satu kolom role global.

Pemetaan teknis target: `SUPER_ADMIN` menjalankan konteks Admin platform tanpa hak otomatis ke data internal organisasi; `STUDENT` adalah role teknis signup saat ini untuk konteks dasar User. CIO berasal dari relasi organisasi, bukan auto-mapping `ORGANIZATION_ADMIN`; Staff berasal dari assignment `ACCEPTED`, bukan auto-mapping `CHECK_IN_OFFICER`. Data akun legacy tetap memerlukan audit sebelum mapping.

Role legacy seperti `ORGANIZATION_ADMIN` dan `CHECK_IN_OFFICER` tidak otomatis setara dengan konteks produk baru. Perubahan akses harus melalui migrasi additive dan pemetaan data yang terverifikasi.

**Status audit (2026-12-13):** Inventaris lokal D-08 selesai per-record menggunakan ID internal. Delapan role records merupakan kandidat yang selaras dengan kebijakan; satu identitas `CHECK_IN_OFFICER` dan dua organisasi tanpa CIO tetap memerlukan konfirmasi pemilik. Audit ini tidak mengubah aturan atau mengizinkan perubahan role/ownership otomatis. Lihat [`FINAL-ACCEPTANCE-REPORT.md`](./FINAL-ACCEPTANCE-REPORT.md).

Aturan:

1. Tegakkan otorisasi pada backend melalui policy, gate, middleware, dan pemeriksaan kepemilikan/assignment yang sesuai.
2. Admin hanya memiliki kewenangan platform-level: statistik agregat, review pengajuan organisasi, dan keputusan platform yang ditetapkan. Admin tidak otomatis mengelola event internal atau melihat data peserta, transaksi, tiket, dan check-in.
3. Admin tidak membuat organisasi baru secara operasional. Organisasi baru harus berasal dari pengajuan User yang disetujui.
4. CIO hanya mengelola organisasi yang relasinya aktif, termasuk profil, event, data peserta, statistik internal, dan pengelolaan Staff pada kewenangannya.
5. CIO utama ditetapkan setelah persetujuan Admin. Transfer CIO harus dimulai CIO lama, diterima calon CIO, lalu diverifikasi Admin. Penggantian khusus ketika CIO tidak aktif harus beralasan dan diaudit.
6. Staff hanya mengakses event dengan assignment `ACCEPTED`; status `PENDING`, `REJECTED`, `REVOKED`, atau `EXPIRED` tidak memberi akses.
7. Staff dapat melihat peserta event tugasnya serta mencari dan memvalidasi tiket/check-in. Staff tidak dapat mengubah data peserta/event, mengelola Staff, atau membuka event lain.
8. User hanya dapat mengakses registrasi dan tiket miliknya sendiri. User tetap dapat memakai konteks User ketika juga memiliki konteks CIO atau Staff.
9. Satu akun dapat memiliki beberapa konteks secara bersamaan. Hak pada satu organisasi atau event tidak memperluas kewenangan pada resource lain.
10. Jangan mempercayai role, user ID, organization ID, event ID, atau ownership yang dikirim frontend. Ambil identitas dari sesi terautentikasi dan validasi relasi resource pada backend.
11. Semua operasi baca maupun tulis harus menerapkan cakupan akses. Menyembunyikan navigasi frontend bukan kontrol keamanan.
12. Admin hanya menerima metadata organisasi minimum dan agregat. Akses khusus untuk audit harus memiliki alasan, ruang lingkup, aktor, waktu, dan catatan akses.
13. Laporan Staff tidak mengekspos email peserta atau mengizinkan pencarian berdasarkan email.

### 8.3 Input and Endpoint Protection

1. Validasi seluruh input pada backend.
2. Lindungi endpoint dari akses tanpa izin.
3. Terapkan rate limiting pada endpoint yang rentan terhadap penyalahgunaan.
4. Gunakan proteksi terhadap SQL Injection melalui mekanisme query Laravel.
5. Terapkan perlindungan XSS dan CSRF sesuai mekanisme autentikasi dan penggunaan aplikasi.
6. Jangan mengekspos kredensial, secret, atau informasi internal.
7. Jangan mempercayai ID resource yang dikirim frontend tanpa memeriksa hak akses pengguna.
8. Beri batas 120 request/menit pada API terautentikasi dan throttle lebih ketat pada tindakan sensitif sesuai risiko.
9. Batasi serialisasi catatan recovery dan verifikasi internal hanya kepada Admin yang berwenang; samarkan catatan tersebut dari histori yang diakses pihak transfer.

### 8.4 Sensitive Data

1. Jangan menyimpan password dalam bentuk asli.
2. Jangan mencatat password, token autentikasi, atau data rahasia ke log.
3. Batasi informasi sensitif pada response API.
4. Simpan token QR tiket dalam bentuk hash pada database apabila mengikuti rancangan arsitektur.
5. Gunakan HTTPS pada lingkungan deployment.

---

## 9. ERROR HANDLING & LOGGING

Penanganan error harus terpusat, konsisten, dan aman.

### 9.1 Error Handling

1. Gunakan mekanisme exception handling Laravel.
2. Hindari penanganan error yang berbeda-beda tanpa alasan pada setiap fungsi.
3. Gunakan HTTP status code sesuai jenis kesalahan.
4. Berikan pesan error yang dapat dipahami pengguna.
5. Jangan menampilkan stack trace atau detail internal sistem kepada pengguna.
6. Pastikan kegagalan operasi kritis tidak menghasilkan response sukses.

### 9.2 HTTP Status Code

Gunakan status code secara konsisten.

| Status | Penggunaan |
|---|---|
| 200 | Request berhasil |
| 201 | Resource berhasil dibuat |
| 204 | Berhasil tanpa response body |
| 400 | Request tidak valid |
| 401 | Belum terautentikasi |
| 403 | Tidak memiliki izin |
| 404 | Resource tidak ditemukan |
| 409 | Konflik data atau status |
| 422 | Validasi input gagal |
| 429 | Terlalu banyak request |
| 500 | Kesalahan internal server |

### 9.3 Logging

1. Catat error penting menggunakan Laravel Logging.
2. Catat kegagalan transaksi dan proses kritis.
3. Catat kejadian yang diperlukan untuk audit.
4. Jangan mencatat password, secret, dan token sensitif.
5. Gunakan informasi log yang membantu proses debugging.
6. Hindari mencatat informasi pribadi secara berlebihan.

---

## 10. TESTING STANDARDS

Setiap fitur wajib melalui pengujian sebelum dianggap selesai.

### 10.1 Unit Testing

Menguji fungsi atau komponen secara terpisah.

Contoh:

- Validasi input event.
- Perhitungan kuota.
- Pemeriksaan status registrasi.
- Validasi role.
- Pemeriksaan status tiket.

### 10.2 Integration Testing

Menguji interaksi beberapa komponen.

Contoh:

- Event Service dengan database.
- Registration Service dengan Event Inventory.
- Payment Service dengan Registration.
- Ticket Service dengan Payment.
- Check-in Service dengan Ticket.

### 10.3 Feature Testing

Menguji alur fitur dari sudut pandang pengguna melalui endpoint atau proses aplikasi.

Contoh:

- Mahasiswa melakukan registrasi.
- Mahasiswa melakukan simulasi pembayaran.
- Sistem menerbitkan tiket.
- Petugas melakukan check-in.
- Admin melihat laporan event.

### 10.4 Concurrency Testing

Pengujian concurrency wajib dilakukan untuk membuktikan sistem mampu menangani permintaan bersamaan.

Pengujian utama:

- Kapasitas tersisa: 5 tiket.
- Jumlah permintaan bersamaan: 100 mahasiswa.
- Hasil yang diharapkan: tepat 5 reservasi berhasil dan 95 permintaan ditolak karena kuota habis.

Kriteria keberhasilan:

1. Tidak terjadi overselling.
2. Tidak ada kuota bernilai negatif.
3. Jumlah reservasi dan tiket terjual tidak melebihi kapasitas.
4. Tidak ada registrasi ganda yang melanggar aturan.
5. Seluruh transaksi menjaga konsistensi data.
6. Kegagalan transaksi tidak meninggalkan perubahan parsial.

Pengujian wajib menggunakan MySQL InnoDB yang sesungguhnya, bukan hanya SQLite atau mock database, untuk membuktikan perilaku locking dan transaksi.

### 10.5 Testing Evidence

Setiap pengujian penting harus memiliki bukti, seperti:

- Test result.
- Log pengujian.
- Jumlah request berhasil dan gagal.
- Kondisi database sebelum dan sesudah pengujian.
- Dokumentasi error yang ditemukan dan diperbaiki.

AI tidak boleh menyatakan pengujian berhasil apabila pengujian belum benar-benar dijalankan.

---

## 11. CONCURRENCY CONTROL RULES

Bagian ini merupakan aturan khusus untuk menangani tantangan utama CampusEvent, yaitu perebutan kuota tiket oleh banyak mahasiswa secara bersamaan.

### 11.1 Reservation Rules

1. Reservasi tiket harus diproses melalui backend.
2. Gunakan database transaction.
3. Gunakan mekanisme row-level locking, seperti `SELECT ... FOR UPDATE`, pada data inventori event.
4. Periksa kembali ketersediaan tiket setelah lock diperoleh.
5. Jika kuota tidak tersedia, batalkan proses reservasi.
6. Jika kuota tersedia:
   - Jika belum ada registrasi aktif untuk pasangan event dan user, buat row registrasi `PENDING` baru. `reserved_count` hanya bertambah satu kali setelah reservasi baru berhasil dibuat.
   - Jika sudah ada row aktif `PENDING` untuk pasangan tersebut, retry idempoten harus menggunakan row yang sama dan tidak membuat row baru atau menambah `reserved_count` kembali.
   - Pembaruan status hanya diperbolehkan pada row aktif melalui transisi status yang sah. `CANCELLED` dan `EXPIRED` bersifat terminal dan tidak boleh diaktifkan kembali; percobaan registrasi baru setelah salah satu status tersebut wajib membuat row baru.
7. Setiap reservasi memiliki batas waktu 10 menit yang disimpan pada `registrations.expires_at`.
8. Jangan mengurangi kuota berdasarkan data frontend.
9. Event gratis tidak membuat reservasi sementara; konfirmasi dilakukan dalam transaksi yang sama sesuai RULES §11.2 butir 10.

### 11.2 Payment Confirmation Rules

1. Pembayaran dilakukan melalui simulasi, tanpa integrasi payment gateway nyata.
2. Proses konfirmasi harus memeriksa status registrasi.
3. Registrasi yang sudah kedaluwarsa tidak boleh dikonfirmasi sebagai pembayaran berhasil.
4. Konfirmasi pembayaran wajib transactional.
5. Ketika berhasil, sistem memperbarui status registrasi, mengurangi `reserved_count`, menambah `sold_count`, dan menerbitkan tiket dalam transaksi yang konsisten.
6. Proses yang sama tidak boleh menghasilkan penerbitan tiket ganda.
7. Satu registrasi hanya memiliki satu record pembayaran.
8. Retry pembayaran menggunakan record pembayaran yang sama selama reservasi masih aktif dan belum berstatus `PAID`.
9. Pembayaran berstatus `PAID` tidak boleh diproses ulang dan tidak boleh menghasilkan tiket tambahan.
10. Event gratis tidak membuat record pembayaran; status registrasi langsung `CONFIRMED`, `sold_count` bertambah, `reserved_count` tidak berubah, dan tiket `ACTIVE` diterbitkan dalam transaksi yang sama.

### 11.3 Reservation Expiration Rules

1. Reservasi yang melewati batas waktu 10 menit harus dapat kedaluwarsa.
2. Laravel Scheduler digunakan untuk menjalankan proses pemeriksaan dan pelepasan reservasi.
3. Proses kedaluwarsa harus memeriksa ulang status registrasi di dalam transaksi.
4. Kuota hanya boleh dilepaskan satu kali.
5. Jangan melepaskan kuota untuk registrasi yang sudah berhasil dibayar.
6. Proses pembayaran dan kedaluwarsa harus menangani kemungkinan berjalan bersamaan.
7. Status `EXPIRED` bersifat terminal. Percobaan baru setelah expiry membuat row registrasi baru dan tidak mengaktifkan kembali atau menimpa histori expiry sebelumnya. Aturan ini juga berlaku bagi `CANCELLED`.

### 11.4 Locking Rules

1. Gunakan satu urutan penguncian global pada seluruh alur yang mengubah inventori: `events` → `registrations` → `payments` → `tickets` → `attendances`.
2. Reservasi, pembayaran, kedaluwarsa, dan pembatalan administratif semuanya mengunci baris event terlebih dahulu, kemudian baris lain sesuai urutan di atas. `event_id` boleh dibaca sebelum lock karena foreign key tidak berubah.
3. Check-in adalah pengecualian yang didokumentasikan: hanya mengunci `tickets` lalu `attendances` dan tidak pernah mengubah inventori event.
4. Periksa kembali status data setelah memperoleh lock.
5. Hindari proses database yang tidak perlu selama lock masih aktif.
6. Tangani deadlock secara aman apabila terjadi (Laravel retry hingga tiga kali).
7. Jangan menganggap urutan request masuk selalu sama dengan urutan commit database.

### 11.5 Idempotency

Operasi kritis harus aman ketika request yang sama dikirim ulang.

Contoh:

- Konfirmasi pembayaran tidak boleh menerbitkan dua tiket.
- Pelepasan reservasi tidak boleh mengurangi kuota dua kali.
- Check-in tidak boleh tercatat dua kali untuk tiket yang sama.
- Request berulang harus menghasilkan respons yang sesuai dengan status terakhir data.

### 11.6 Authorized Registration Cancellation Rules

1. User dan Staff tidak dapat membatalkan registrasi.
2. CIO dapat membatalkan registrasi pada event milik organisasinya dengan alasan yang tercatat.
3. Admin hanya dapat membatalkan sebagai pengecualian beralasan dengan audit trail; Admin tidak mendapat kewenangan pembatalan rutin atau akses internal organisasi.
4. Pembatalan wajib menggunakan transaksi database dan idempotency.
5. Pertahankan urutan locking yang sudah ditetapkan pada §11.4: event inventory → registration → payment → ticket.
6. Pembatalan registrasi `PENDING` melepaskan `reserved_count` sebanyak satu.
7. Pembatalan registrasi `CONFIRMED` melepaskan `sold_count` sebanyak satu, mempertahankan histori pembayaran, dan mengubah tiket menjadi `VOID` agar token lama tidak berlaku.
8. Registrasi `EXPIRED` atau `CANCELLED` tidak boleh melepaskan kuota kembali; kuota tidak boleh negatif.
9. Registrasi ulang setelah `CANCELLED` maupun `EXPIRED` membuat record `registrations` baru; record lama, payment history, dan ticket lama tetap dipertahankan. Tiket lama `VOID` tetap `VOID`; tiket baru memiliki ID/kode/token baru.
10. Target migration mengganti `UNIQUE(event_id, user_id)` dengan generated `active_user_id` dan `UNIQUE(event_id, active_user_id)`. Nilai generated adalah `user_id` untuk status `PENDING`/`CONFIRMED` dan `NULL` untuk `CANCELLED`/`EXPIRED`; bentuk SQL target ada di ARCHITECTURE.md. Ini mengizinkan histori terminal berulang namun hanya satu registrasi aktif; jangan mengabaikan constraint lama sebelum migration disetujui.
11. Status terminal tidak boleh diubah kembali menjadi aktif. Backend menolak transisi `CANCELLED`/`EXPIRED` ke `PENDING`/`CONFIRMED`; percobaan baru selalu membuat row baru.
12. Pembuatan registrasi baru tetap menggunakan transaksi dan lock inventory event `SELECT FOR UPDATE`; unique index aktif menjadi perlindungan tambahan. Pembatalan tetap idempotent dan melepaskan counter hanya saat transisi pertama dari status aktif. Expiry reservasi tetap 10 menit.

### 11.7 Organization and Staff Lifecycle Rules

1. Organisasi formal dan komunitas umum dapat mengajukan pendaftaran. Dokumen pendukung tidak wajib untuk pengajuan dasar.
2. Satu organisasi hanya boleh memiliki satu pengajuan `PENDING`; penolakan tidak menghapus histori dan pengajuan dapat diajukan ulang.
3. Kandidat kunci Formal adalah jenis + nama ternormalisasi + institusi asal ternormalisasi. Normalisasi menggunakan Unicode NFKC, case-folding, trim, dan whitespace berulang digabung, tanpa menghapus tanda baca/kata bermakna. Email/nomor kontak hanya bukti pendukung.
4. Kandidat kunci Komunitas adalah jenis + nama ternormalisasi. **OPEN PRODUCT DECISION:** komunitas berbeda mungkin memiliki nama sama; hingga pemilik proyek menyetujui atribut pembeda atau review, perlakukan sebagai kandidat duplikat dan tahan pengajuan kedua untuk resolusi Admin.
5. Pencegahan pengajuan pending paralel menggunakan tabel registry identity dengan primary key `identity_key`, row lock dalam transaksi, dan `UNIQUE(pending_identity_key)`. Target MySQL 8.0.16+ wajib memiliki enforced CHECK:

   ```sql
   CHECK (
       identity_key IS NOT NULL
       AND (
           (status = 'PENDING'
            AND pending_identity_key IS NOT NULL
            AND pending_identity_key = identity_key)
           OR
           (status IN ('APPROVED', 'REJECTED')
            AND pending_identity_key IS NULL)
       )
   )
   ```

   `identity_key` wajib `NOT NULL`. Saat pembuatan key paralel berbenturan, request yang kalah membaca dan mengunci row pemenang sebelum memutuskan hasil. Approval/rejection mengubah status dan mengosongkan pending key secara atomik. Ini target migration, bukan constraint yang diklaim sudah diterapkan.
6. Pengajuan ulang setelah penolakan membuat record baru dan mengklaim slot yang sudah kosong; histori lama tetap.
7. Pengaju tetap User biasa sebelum approval. Approval Admin menetapkan CIO utama.
8. Status organisasi adalah `ACTIVE`, `INACTIVE`, atau `SUSPENDED`. `INACTIVE` dan `SUSPENDED` memblokir registrasi baru dan publikasi event; histori transaksi/tiket tidak dihapus atau otomatis dibatalkan. Check-in tiket terkonfirmasi tetap diperbolehkan kecuali event dibatalkan.
9. `event_officers` mempertahankan satu assignment saat ini per pasangan event/User. Setiap siklus memakai row `staff_invitations` baru dengan nomor undangan yang meningkat. Tolak undangan ulang saat assignment `PENDING` atau `ACCEPTED`.
10. Perubahan lifecycle mengunci assignment lalu invitation siklus terkini (nomor `invitation_number` tertinggi) dan memperbarui keduanya dalam satu transaksi. Urutan nilai adalah `(invitation, assignment)`: create=`(PENDING, PENDING)`, accept=`(ACCEPTED, ACCEPTED)`, reject=`(REJECTED, REJECTED)`, expiry=`(EXPIRED, EXPIRED)`, revoke=`(REVOKED, REVOKED)`. Kegagalan update salah satu row harus me-rollback keduanya. Saat revoke, perbarui invitation siklus terkait dan catat transisi pada `staff_assignment_history`; jangan hapus histori.
11. Hanya assignment dan invitation siklus terkini yang sama-sama `ACCEPTED` memberi akses. Invitation terminal tidak memberi akses. Satu assignment unik membatasi satu assignment per event/User; assignment pada event berbeda tetap independen.
12. Setelah `REJECTED`, `EXPIRED`, atau `REVOKED`, undangan ulang memakai assignment saat ini kembali sebagai `PENDING` dan membuat invitation history row baru.
13. Email akun hanya berubah setelah User re-authenticate dengan password dan OTP pada email baru berhasil diverifikasi. Email lama tetap aktif sampai perubahan atomik berhasil; email lama diberi notifikasi dan sesi lain dicabut atau login ulang diwajibkan.

---

## 12. GIT & REPOSITORY RULES

Pengembangan harus menggunakan Git untuk menjaga riwayat perubahan kode.

### 12.1 Branching

1. Gunakan branch `main` sebagai branch utama.
2. Pengembangan fitur dilakukan pada branch terpisah.
3. Hindari mengerjakan seluruh fitur langsung pada `main`.
4. Gunakan nama branch yang menjelaskan tujuan perubahan.

Contoh:

- `feature/authentication`
- `feature/event-management`
- `feature/ticket-registration`
- `fix/concurrency-issue`
- `docs/project-documentation`

### 12.2 Commit Rules

Gunakan pesan commit yang jelas dan menjelaskan perubahan.

Contoh:

- `feat: add event registration`
- `fix: prevent ticket overselling`
- `refactor: move registration logic to service`
- `test: add concurrency test`
- `docs: update API documentation`

### 12.3 Repository Integrity

1. Jangan memasukkan file `.env` ke repository.
2. Jangan memasukkan secret atau kredensial.
3. Gunakan `.gitignore` dengan benar.
4. Jangan menghapus perubahan milik anggota tim tanpa persetujuan.
5. Periksa perubahan sebelum melakukan commit.
6. Jangan melakukan force push pada branch bersama tanpa persetujuan.
7. Pastikan kode dapat dijalankan berdasarkan dokumentasi proyek.
8. Jangan menuliskan kredensial database atau SMTP secara hardcoded pada source code, termasuk `phpunit.xml`. Gunakan environment lokal atau secret CI.
9. File `.env.example` hanya boleh memuat placeholder, bukan nilai secret nyata.

---

## 13. AI CODING RESTRICTIONS

AI merupakan alat bantu pengembangan, bukan pengambil keputusan arsitektur secara mandiri.

### 13.1 Mandatory Documentation Reading

Sebelum menghasilkan atau mengubah kode, AI wajib membaca:

1. `REQUIREMENTS.md`
2. `ARCHITECTURE.md`
3. `RULES.md`
4. `TASKS.md`

AI juga harus memeriksa struktur repository dan kode yang sudah tersedia.

### 13.2 Architecture Restrictions

AI dilarang mengubah hal berikut tanpa persetujuan:

- Framework dan teknologi utama.
- Arsitektur frontend dan backend.
- Struktur database yang telah disepakati.
- Pola komunikasi API.
- Mekanisme transaksi dan concurrency.
- Aturan bisnis utama.
- Pembagian role dan hak akses.

Jika perubahan diperlukan, AI harus menjelaskan:

1. Masalah yang ditemukan.
2. Alasan perubahan diperlukan.
3. Dampak terhadap sistem.
4. Alternatif solusi.
5. Bagian dokumentasi yang perlu diperbarui.

### 13.3 Code Generation Restrictions

1. Jangan menghasilkan kode yang bertentangan dengan dokumentasi.
2. Jangan membuat fitur di luar ruang lingkup tanpa persetujuan.
3. Jangan mengganti implementasi yang sudah berfungsi tanpa alasan teknis.
4. Jangan menghapus file atau fungsi yang masih digunakan.
5. Jangan membuat data dummy sebagai pengganti proses backend yang seharusnya nyata.
6. Jangan menggunakan SQLite atau mock database sebagai bukti akhir pengujian concurrency.
7. Jangan menyatakan fitur selesai hanya karena kode sudah dihasilkan.

### 13.4 Testing Responsibilities

Setelah menghasilkan atau mengubah kode, AI wajib:

1. Menjalankan pemeriksaan kode yang relevan.
2. Menjalankan test yang tersedia.
3. Memeriksa error dan warning.
4. Memperbaiki error yang ditemukan sesuai ruang lingkup.
5. Melaporkan test yang berhasil dan gagal.
6. Menjelaskan bagian yang belum dapat diuji.
7. Tidak membuat klaim keberhasilan tanpa bukti.

### 13.5 Communication Rules

Jika menemukan informasi yang belum jelas atau bertentangan, AI harus bertanya terlebih dahulu.

AI tidak boleh:

- Mengarang kebutuhan sistem.
- Mengasumsikan keputusan teknis yang belum disepakati.
- Mengubah aturan bisnis secara diam-diam.
- Menyembunyikan keterbatasan implementasi.
- Melaporkan pekerjaan yang belum dilakukan sebagai pekerjaan selesai.

---

## 14. CODE REVIEW & VALIDATION

Setiap fitur harus melalui pemeriksaan sebelum dinyatakan selesai.

### 14.1 Code Review Checklist

- [ ] Kode mengikuti Clean Code.
- [ ] Penamaan sesuai konvensi.
- [ ] Struktur kode modular.
- [ ] Controller tetap tipis.
- [ ] Business logic berada di Service Layer.
- [ ] Validasi backend tersedia.
- [ ] Hak akses telah diperiksa.
- [ ] Database menggunakan migration dan constraint yang sesuai.
- [ ] Operasi kritis menggunakan transaction.
- [ ] Error handling dan logging tersedia.
- [ ] Tidak ada data sensitif yang terekspos, termasuk email petugas pada endpoint publik.
- [ ] Kode OTP disimpan sebagai hash dan tidak muncul pada log atau respons.
- [ ] Rate limit, masa berlaku, batas percobaan, dan cooldown OTP diuji.
- [ ] Tidak ada kode debugging yang tertinggal.
- [ ] Tidak merusak fitur yang sudah ada.

### 14.2 Functional Validation

- [ ] Fitur sesuai REQUIREMENTS.md.
- [ ] Implementasi sesuai ARCHITECTURE.md.
- [ ] Tidak melanggar RULES.md.
- [ ] Alur pengguna berjalan sesuai kebutuhan.
- [ ] Integrasi frontend dan backend berhasil.
- [ ] Data tersimpan dengan benar.
- [ ] Error dan kondisi tidak normal ditangani.

### 14.3 Critical System Validation

- [ ] Reservasi tiket menggunakan transaction dan locking.
- [ ] Kuota tidak dapat melebihi kapasitas.
- [ ] Konfirmasi pembayaran tidak menghasilkan tiket ganda.
- [ ] Reservasi kedaluwarsa melepaskan kuota tepat satu kali.
- [ ] QR Code divalidasi melalui backend.
- [ ] Check-in tidak dapat dilakukan berulang untuk tiket yang sama.
- [ ] Concurrency test 100 request dengan 5 tiket tersisa berhasil memenuhi kriteria.

### 14.4 Definition of Done

Sebuah fitur hanya dapat dinyatakan selesai apabila:

1. Implementasi sesuai kebutuhan yang disepakati.
2. Kode mengikuti standar dalam dokumen ini.
3. Pengujian yang relevan telah dijalankan.
4. Tidak terdapat error kritis yang belum diselesaikan.
5. Integrasi dengan modul terkait berfungsi.
6. Dokumentasi diperbarui jika terdapat perubahan yang relevan.
7. Hasil pekerjaan dapat dijelaskan dan diverifikasi.

---

## 15. DOCUMENT CHANGE LOG

| Versi | Bagian | Perubahan | Dasar |
|---|---|---|---|
| 1.1 | §6.2 | Unique constraint `user_roles` dan `event_officers` | F-03, F-07 |
| 1.1 | §6.5 | Perilaku event gratis dan `registrations.expires_at` | F-02, F-04 |
| 1.1 | §8.1 | Autentikasi Sanctum, CSRF, session, dan cookie | F-09 |
| 1.1 | §8.2 | Multi-role dan cakupan akses berdasarkan penugasan | F-07 |
| 1.1 | §11.1, §11.2 | `expires_at`, retry pembayaran, dan event gratis | F-02, F-04, F-08 |
| 1.1 | §11.6 | Aturan pembatalan administratif | F-06 |
| 1.2 | §8.1 | Verifikasi email OTP, hash kode, masa berlaku, batas percobaan, cooldown, dan backfill akun lama | F-14 |
| 1.2 | §12.3, §14.1 | Larangan kredensial hardcoded dan checklist keamanan OTP/data petugas | F-14, F-15 |
| 1.3 | §6.2, §8.2, §11.6–§11.7 | Baseline D-01–D-10: akses kontekstual Admin/User/CIO/Staff, lifecycle organisasi dan Staff, transfer CIO, batas data Admin, pembatalan berwenang, perubahan email terverifikasi, dan larangan auto-mapping role legacy | Keputusan produk D-01–D-10 yang disetujui |
| 1.4 | §6.2, §8.1–§8.2, §11.6–§11.7 | Constraint pendaftaran aktif, histori undangan, kunci identitas pengajuan, kebijakan akun lama, dan pemetaan istilah teknis yang eksplisit | Review dokumentasi Stage 8 |
| 1.5 | §6.2, §8.1–§8.2, §11.6–§11.7 | Rincian target unique active registration, slot identity pengajuan, histori re-invite, dan verifikasi akun legacy | Revisi terbatas Stage 8 |
| 1.6 | §8.1, §8.2, §8.3 | Pencabutan token/sesi setelah perubahan password, penolakan perubahan email langsung tanpa OTP D-10, filtering data recovery, dan throttle API | Phase 6 security hardening |

---

## FINAL RULE

Seluruh aturan dalam dokumen ini berlaku untuk semua proses pengembangan CampusEvent.

Apabila AI menemukan konflik antara kebutuhan, arsitektur, dan standar implementasi, AI wajib menghentikan perubahan yang berpotensi mengubah keputusan proyek, menjelaskan konflik tersebut, dan meminta persetujuan pengembang.

**Prinsip utama: Generate code berdasarkan konteks yang benar, jaga integritas data, uji setiap proses kritis, dan jangan mengubah keputusan proyek tanpa persetujuan.**