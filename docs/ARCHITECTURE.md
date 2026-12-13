# ARCHITECTURE.md

# CampusEvent
## System Architecture & Technical Design

**Document Type:** Software Architecture Specification  
**Version:** 1.12<br>
**Project:** CampusEvent  
**Status:** Approved Product Scope Baseline; D-09/D-10 implemented and D-10 applied locally; D-08 owner approval and production readiness remain open<br>
**Architecture Pattern:** 3-Tier Architecture + MVC REST API

---

# 1. ARCHITECTURE OVERVIEW

## 1.1 Architecture Description

CampusEvent menggunakan arsitektur 3-Tier yang memisahkan aplikasi menjadi tiga lapisan utama:

1. Client Application (Presentation Layer).
2. Business Logic (Application Layer).
3. Relational Database (Data Layer).

Pemisahan ini bertujuan untuk menjaga struktur aplikasi tetap modular, mempermudah pemeliharaan, serta memastikan proses bisnis dan pengelolaan data berjalan secara terorganisasi.

Frontend dan backend berkomunikasi menggunakan REST API dengan format pertukaran data JSON.

## 1.2 Architecture Objectives

- Memisahkan tanggung jawab frontend, backend, dan database.
- Menerapkan struktur MVC pada backend.
- Menjaga integritas data menggunakan transaksi ACID.
- Mencegah ticket overselling dalam kondisi permintaan bersamaan.
- Menyediakan mekanisme reservasi tiket sementara.
- Menjamin validitas tiket digital dan proses check-in.
- Mempermudah pengembangan dan pengujian setiap modul.

---

# 2. TECHNOLOGY STACK

| Layer | Technology | Responsibility |
|---|---|---|
| Frontend | Vue.js 3 | User Interface |
| Build Tool | Vite | Frontend Development |
| HTTP Client | Axios | REST API Communication |
| Backend | Laravel | Application Backend |
| Architecture | MVC | Business Logic Organization |
| API | REST API | Client-Server Communication |
| Authentication | Laravel Sanctum | Cookie-Based SPA Authentication |
| Database | MySQL InnoDB | Relational Data Storage |
| QR Code | QR Code Library | Digital Ticket Generation |
| Scheduler | Laravel Scheduler | Reservation Expiration |
| Runtime | PHP 8.2+ (verified on 8.5.5), Node.js | Application Execution |
| Version Control | Git | Source Code Management |

Frontend dan backend dikembangkan sebagai aplikasi terpisah dalam satu repository atau struktur proyek yang terorganisasi.

---

# 3. THREE-TIER ARCHITECTURE

## 3.1 Tier 1 — Client Application

**Technology:** Vue.js 3 + Vite

Client Application merupakan lapisan yang berinteraksi langsung dengan pengguna.

Responsibilities:

- Menampilkan halaman aplikasi.
- Mengelola komponen antarmuka.
- Menangani navigasi halaman.
- Melakukan validasi input awal.
- Mengelola state aplikasi.
- Mengirim request ke REST API menggunakan Axios.
- Menampilkan respons dari backend.
- Menampilkan informasi status pendaftaran dan tiket.

Frontend tidak memiliki kewenangan untuk menentukan ketersediaan kuota secara final.

Seluruh validasi kritis harus dilakukan kembali oleh backend dan database.

## 3.2 Tier 2 — Business Logic

**Technology:** Laravel MVC + REST API

Lapisan ini bertanggung jawab terhadap seluruh proses bisnis CampusEvent.

Components:

| Component | Responsibility |
|---|---|
| Routes | Mendefinisikan endpoint API |
| Controllers | Menerima dan mengatur request |
| Models | Merepresentasikan data database |
| Services | Menangani logika bisnis |
| Middleware | Mengatur autentikasi dan otorisasi |
| Sanctum | Autentikasi SPA berbasis cookie dan proteksi CSRF |
| Form Requests | Memvalidasi input |
| Jobs / Scheduler | Menangani proses terjadwal |

Business logic utama:

- Authentication dan authorization.
- Organization management.
- Event management.
- Registration management.
- Temporary reservation.
- Payment simulation.
- Ticket generation.
- QR validation.
- Check-in.
- Reporting.

Proses kritis seperti alokasi kuota dan konfirmasi reservasi harus dikelola melalui service khusus dan transaksi database.

## 3.3 Tier 3 — Relational Database

**Technology:** MySQL InnoDB

Database merupakan lapisan penyimpanan seluruh data aplikasi.

Responsibilities:

- Menyimpan data pengguna.
- Menyimpan data organisasi.
- Menyimpan data event.
- Menyimpan pendaftaran.
- Menyimpan reservasi tiket.
- Menyimpan pembayaran.
- Menyimpan tiket digital.
- Menyimpan kehadiran.
- Menjamin konsistensi relasi dan integritas data.

Database menggunakan MySQL InnoDB karena mendukung transaksi ACID, foreign key, dan row-level locking.

---

# 4. SYSTEM ARCHITECTURE DIAGRAM

```mermaid
flowchart TB
    U[Users]

    subgraph CLIENT["TIER 1 - CLIENT APPLICATION"]
        V[Vue.js 3 + Vite]
        AX[Axios HTTP Client]
    end

    subgraph APP["TIER 2 - BUSINESS LOGIC"]
        API[Laravel REST API]
        MW[Middleware and Validation]
        CTRL[Controllers]
        SVC[Business Services]
        AUTH[Authentication Service]
        RS[Reservation Service]
        PAY[Payment Service]
        TKT[Ticket Service]
        CI[Check-in Service]
    end

    subgraph DATA["TIER 3 - RELATIONAL DATABASE"]
        DB[(MySQL InnoDB)]
        TX[ACID Transactions]
        LK[Row-Level Locking]
    end

    SCH[Laravel Scheduler]

    U --> V
    V --> AX
    AX <--> API
    API --> MW
    MW --> CTRL
    CTRL --> SVC

    SVC --> AUTH
    SVC --> RS
    SVC --> PAY
    SVC --> TKT
    SVC --> CI

    RS --> TX
    PAY --> TX
    TKT --> TX
    CI --> TX

    TX --> LK
    LK <--> DB
    SCH --> RS
```

---

# 5. DATABASE ARCHITECTURE

## 5.1 Database Design Principles

Database CampusEvent dirancang menggunakan relational database dengan prinsip:

1. Setiap tabel memiliki primary key.
2. Relasi antartabel menggunakan foreign key.
3. Data penting memiliki constraint yang sesuai.
4. Data transaksi harus konsisten.
5. Proses alokasi kuota harus menggunakan mekanisme concurrency control.
6. Informasi waktu reservasi menggunakan timestamp yang konsisten.
7. Indeks digunakan pada kolom yang sering digunakan untuk pencarian dan relasi.

## 5.2 Entity Overview

| Entity | Description |
|---|---|
| users | Data pengguna |
| email_verification_codes | Kode OTP verifikasi email (hash, masa berlaku, jumlah percobaan, cooldown pengiriman) |
| user_roles | Role yang dimiliki pengguna (satu pengguna dapat memiliki beberapa role) |
| organizations | Data organisasi |
| organization_members | Relasi pengguna dan organisasi |
| organization_identity_keys | Kunci identitas organisasi dan slot pengajuan aktif |
| organization_applications | Pengajuan organisasi oleh User dan keputusan Admin |
| cio_transfer_requests | Permintaan dan keputusan transfer CIO |
| cio_transfer_history | Histori append-only setiap transisi transfer CIO |
| event_officers | Assignment Staff pada event dengan status lifecycle |
| staff_invitations | Histori setiap siklus undangan Staff |
| staff_assignment_history | Histori perubahan undangan dan assignment Staff |
| notifications | Notifikasi aplikasi, termasuk undangan Staff |
| email_change_codes | OTP perubahan email (hash, expiry, attempts, cooldown) |
| events | Data kegiatan |
| registrations | Data pendaftaran |
| payments | Data pembayaran simulasi |
| tickets | Data tiket digital |
| attendances | Data kehadiran |

## 5.3 Entity Relationship Diagram

```mermaid
erDiagram
    USERS ||--o{ ORGANIZATION_MEMBERS : joins
    USERS ||--o{ USER_ROLES : has
    USERS ||--o| EMAIL_VERIFICATION_CODES : verifies
    USERS ||--o{ EVENT_OFFICERS : assigned
    USERS ||--o{ ORGANIZATION_APPLICATIONS : submits
    USERS ||--o{ STAFF_INVITATIONS : invited_by
    USERS ||--o{ CIO_TRANSFER_REQUESTS : participates
    USERS ||--o{ CIO_TRANSFER_HISTORY : audits
    USERS ||--o| EMAIL_CHANGE_CODES : changes_email
    USERS ||--o{ NOTIFICATIONS : receives
    USERS ||--o{ ORGANIZATIONS : cio_for
    ORGANIZATIONS ||--o{ ORGANIZATION_MEMBERS : has
    ORGANIZATIONS ||--o{ EVENTS : organizes
    ORGANIZATIONS ||--o{ ORGANIZATION_APPLICATIONS : approved_from
    ORGANIZATION_IDENTITY_KEYS ||--o{ ORGANIZATION_APPLICATIONS : identifies
    ORGANIZATION_IDENTITY_KEYS ||--o| ORGANIZATIONS : approved_as
    ORGANIZATIONS ||--o{ CIO_TRANSFER_REQUESTS : transfers
    EVENTS ||--o{ EVENT_OFFICERS : assigns
    EVENT_OFFICERS ||--o{ STAFF_INVITATIONS : invitation_cycles
    EVENT_OFFICERS ||--o{ STAFF_ASSIGNMENT_HISTORY : records
    STAFF_INVITATIONS ||--o{ STAFF_ASSIGNMENT_HISTORY : transitions
    USERS ||--o{ REGISTRATIONS : creates
    EVENTS ||--o{ REGISTRATIONS : receives
    REGISTRATIONS ||--o| PAYMENTS : has
    REGISTRATIONS ||--o| TICKETS : generates
    TICKETS ||--o| ATTENDANCES : records

    USERS {
        bigint id PK
        string name
        string email UK
        string pending_email "nullable"
        string email_reservation_key UK "generated from pending_email or email"
        string password
        datetime email_verified_at
    }

    EMAIL_VERIFICATION_CODES {
        bigint id PK
        bigint user_id FK, UK
        string code_hash
        tinyint attempts
        datetime expires_at
        datetime sent_at
    }

    USER_ROLES {
        bigint id PK
        bigint user_id FK
        string role "platform: SUPER_ADMIN or STUDENT (legacy signup role for User)"
    }

    ORGANIZATIONS {
        bigint id PK
        string name
        string type "FORMAL or COMMUNITY"
        string status "ACTIVE, INACTIVE, SUSPENDED"
        bigint cio_user_id FK
    }

    ORGANIZATION_APPLICATIONS {
        bigint id PK
        bigint applicant_user_id FK
        bigint reviewed_by FK "nullable until decision"
        bigint approved_organization_id FK "nullable until approval"
        string name
        string type
        string status "PENDING, APPROVED, REJECTED"
        text description
        string category
        string representative_name
        string representative_position
        string representative_email "nullable; email or phone required"
        string representative_phone "nullable; email or phone required"
        string institution "required for FORMAL"
        string social_link "optional"
        string normalized_name
        string normalized_institution "required for FORMAL"
        string identity_key FK
        string pending_identity_key "nullable; required and equal to identity_key only while PENDING"
        text decision_reason "required for terminal decision"
        timestamp decided_at
    }

    ORGANIZATION_IDENTITY_KEYS {
        string identity_key PK
        string type
        string normalized_name
        string normalized_institution
        bigint approved_organization_id FK
    }

    CIO_TRANSFER_REQUESTS {
        bigint id PK
        bigint organization_id FK
        bigint initiated_by FK
        bigint proposed_cio_user_id FK
        bigint reviewed_by FK
        string status
        string decision_reason
    }

    ORGANIZATION_MEMBERS {
        bigint id PK
        bigint user_id FK
        bigint organization_id FK
        string role
    }

    EVENT_OFFICERS {
        bigint id PK
        bigint event_id FK
        bigint user_id FK
        bigint invited_by FK
        string status "PENDING, ACCEPTED, REJECTED, REVOKED, EXPIRED"
        datetime expires_at
    }

    STAFF_INVITATIONS {
        bigint id PK
        bigint event_officer_id FK
        bigint invited_by FK
        int invitation_number
        string status "PENDING, ACCEPTED, REJECTED, REVOKED, EXPIRED"
        datetime expires_at
        datetime responded_at
    }

    STAFF_ASSIGNMENT_HISTORY {
        bigint id PK
        bigint event_officer_id FK
        bigint staff_invitation_id FK
        bigint actor_user_id FK
        string action
        string reason
        datetime occurred_at
    }

    EMAIL_CHANGE_CODES {
        bigint id PK
        bigint user_id FK, UK
        string code_hash
        tinyint attempts
        datetime expires_at
        datetime sent_at
    }

    EVENTS {
        bigint id PK
        bigint organization_id FK
        string title
        text description
        string location
        string category
        datetime registration_start
        datetime registration_end
        datetime event_start
        datetime event_end
        int capacity
        int reserved_count
        int sold_count
        decimal ticket_price
        string status
    }

    REGISTRATIONS {
        bigint id PK
        bigint user_id FK
        bigint event_id FK
        bigint active_user_id "generated target column; user_id while PENDING/CONFIRMED, NULL while CANCELLED/EXPIRED"
        string status
        datetime expires_at
        datetime created_at
    }

    PAYMENTS {
        bigint id PK
        bigint registration_id FK
        decimal amount
        string status
        datetime paid_at
    }

    TICKETS {
        bigint id PK
        bigint registration_id FK
        string ticket_code UK
        string token_hash UK
        string status
    }

    ATTENDANCES {
        bigint id PK
        bigint ticket_id FK
        bigint officer_id FK
        datetime checked_in_at
    }
```

Catatan: Diagram ini adalah **target konseptual**, bukan pernyataan bahwa tabel/kolom tersebut sudah diterapkan. Implementasi final harus menentukan constraint, tipe data, indeks, dan cara mempertahankan histori. Tidak ada kewajiban upload dokumen pada pengajuan organisasi tahap awal.

## 5.4 Data Integrity Rules

### User Account History

- Akun dinonaktifkan dengan soft delete (`users.deleted_at`); operasi ini tidak menghapus role, relasi organisasi, assignment, aplikasi petugas, atau histori transaksi dan aktivitas.
- Foreign key dari `user_roles`, `organization_members`, `event_officers`, `registrations`, serta identitas pemohon/peninjau aplikasi petugas ke `users` menggunakan `RESTRICT` agar hard-delete tidak menghapus atau memutus histori.
- Anonymization, jika diperlukan, merupakan proses terpisah yang harus disetujui dan tidak boleh menghapus integritas relasi atau histori yang wajib dipertahankan.

### Events

- `capacity` harus bernilai lebih besar dari nol.
- `reserved_count` tidak boleh negatif.
- `sold_count` tidak boleh negatif.
- `reserved_count + sold_count` tidak boleh melebihi `capacity`.
- Rekonsiliasi counter manual mencatat nilai lama/baru, jumlah registrasi aktif, alasan, operator, waktu, operation ID, dan referensi backup pada `event_inventory_audits`; record audit tidak dapat diubah atau dihapus.
- `location` dan `category` wajib terisi untuk setiap event.
- Perubahan `capacity` tidak boleh membuat `reserved_count + sold_count` melebihi kapasitas baru.
- Sejak 2026-12-04, aturan `capacity >= 1`, counter non-negatif, dan `reserved_count + sold_count <= capacity` ditegakkan juga sebagai CHECK constraint MySQL (migration `2026_12_04_000001_add_inventory_check_constraints_to_events.php`). Perubahan kapasitas dilakukan di `EventService` dengan transaksi dan lock baris event.
- Event publik hanya dapat ditampilkan dan menerima registrasi baru jika organisasinya `ACTIVE`. Organisasi `INACTIVE` atau `SUSPENDED` tidak menerima registrasi baru.
- Perubahan status organisasi tidak menghapus registrasi terkonfirmasi, histori payment, tiket, atau attendance. Check-in tiket terkonfirmasi tetap diperbolehkan kecuali event dibatalkan terpisah.
- Implementasi Phase 2 menambahkan `cio_user_id` nullable tanpa backfill, CHECK status organisasi, dan `organization_status_history` append-only. Status hanya diubah melalui `PATCH /api/v1/organizations/{id}/status` oleh Admin dengan alasan; update dilakukan dalam transaksi dan row lock.
- Implementasi Phase 3 menambahkan `organization_identity_keys` dan `organization_applications` secara additive. Tidak ada record organisasi atau role legacy yang di-backfill; FK baru menggunakan `RESTRICT`.
- Migration `2026_12_12_150000_create_organization_application_tables.php` menerapkan CHECK status/key, jenis, institusi Formal, dan state keputusan. CHECK serta unique pending key diverifikasi enforced di MySQL 8.0.30.
- Approval/rejection menyimpan aktor, waktu, alasan, status terminal, dan pelepasan pending key atomik. Approval membuat organisasi `ACTIVE` dan menetapkan `cio_user_id` dalam transaksi tanpa mengubah role pemohon.
- Endpoint Admin untuk organisasi hanya mengembalikan metadata dan agregat anggota. Akses anggota, event internal, laporan peserta, transaksi, dan tiket tidak diberikan oleh role Admin.
- Rute review/penonaktifan Staff legacy oleh Admin dinonaktifkan sampai workflow Staff yang dikelola CIO tersedia; aplikasi legacy yang masih pending tidak diubah atau dipetakan otomatis.
- Perubahan status organisasi tidak mengubah status event. Event lama tetap menjadi histori; event yang sedang berlangsung tetap dapat menerima check-in untuk assignment petugas yang berlaku.

### Registrations

- Satu pengguna hanya boleh memiliki satu pendaftaran aktif untuk event yang sama.
- Setiap pendaftaran harus terhubung dengan pengguna dan event.
- Status pendaftaran harus mengikuti siklus bisnis yang ditetapkan.
- `expires_at` wajib terisi selama status pendaftaran bernilai `PENDING`.
- `expires_at` tidak boleh digunakan kembali sebagai bukti reservasi aktif setelah status berubah menjadi `CONFIRMED`, `EXPIRED`, atau `CANCELLED`.

### Payments

- Setiap pembayaran harus terhubung dengan pendaftaran.
- Nominal pembayaran harus sesuai harga tiket.
- Status pembayaran harus tercatat secara konsisten.
- Setiap pendaftaran memiliki maksimal satu record pembayaran.
- Event gratis tidak membuat record pembayaran.

### Tickets

- Setiap tiket memiliki kode unik.
- Token tiket tidak boleh dapat ditebak.
- Tiket harus terhubung dengan pendaftaran yang valid.
- Satu tiket hanya dapat digunakan satu kali.
- Status tiket hanya boleh bernilai `ACTIVE`, `USED`, atau `VOID`.

### Attendances

- Satu tiket hanya boleh memiliki satu catatan check-in.
- Check-in harus dilakukan oleh petugas yang memiliki otorisasi.
- Petugas hanya boleh melakukan check-in untuk event yang ditugaskan kepadanya.

### Email Verification Codes

- Setiap pengguna hanya memiliki maksimal satu record kode verifikasi aktif (`UNIQUE(user_id)`).
- Hanya hash kode OTP yang disimpan; kode plaintext tidak pernah dipersistensi.
- `expires_at` wajib berada di masa depan saat kode diterbitkan.
- `attempts` tidak boleh melebihi batas percobaan yang dikonfigurasi.
- `sent_at` mencatat waktu penerbitan OTP, termasuk saat pengiriman gagal, untuk mempertahankan cooldown.
- Kode dihapus setelah verifikasi berhasil atau kedaluwarsa.
- Setelah batas percobaan terlampaui, kode ditolak sampai pengguna meminta kode baru.
- Pengiriman ulang ditolak selama cooldown belum berlalu.

### User Roles

- Satu pengguna dapat memiliki lebih dari satu role.
- Kombinasi `user_id` dan `role` harus unik.
- `SUPER_ADMIN` adalah role teknis untuk konteks Admin platform; hak ini tidak memberi akses otomatis ke data internal organisasi.
- `STUDENT` adalah role teknis yang saat ini diberikan saat signup umum dan mewakili konteks dasar User; bukan prasyarat atau pengganti konteks CIO/Staff.
- CIO ditentukan dari relasi organisasi; Staff ditentukan dari assignment event berstatus `ACCEPTED`.
- `ORGANIZATION_ADMIN` dan `CHECK_IN_OFFICER` adalah role legacy untuk migrasi/kompatibilitas, bukan sumber privilege target.

### Organization Members

- Kombinasi `organization_id` dan `user_id` harus unik.
- `organization_members.role` hanya berlaku di dalam organisasi terkait dan tidak menaikkan hak akses global pengguna.

### Event Officers

- Kombinasi `event_id` dan `user_id` harus unik.
- Assignment hanya dapat dibuat oleh CIO organisasi pemilik event.
- Status lifecycle: `PENDING`, `ACCEPTED`, `REJECTED`, `REVOKED`, `EXPIRED`; hanya `ACCEPTED` memberi akses.
- `staff_invitations.status` memakai nilai lifecycle yang sama. Pada setiap siklus aktif, status invitation terkini dan assignment `event_officers` wajib sama.
- Undangan berlaku tujuh hari; notifikasi dikirim di aplikasi.
- Baris `event_officers` adalah satu assignment saat ini per pasangan event/User dan dipertahankan agar constraint unik tetap berlaku.
- Undangan baru setelah status `REJECTED`, `EXPIRED`, atau `REVOKED` membuat baris `staff_invitations` baru dengan nomor siklus baru; tidak menghapus atau menimpa histori undangan sebelumnya.
- Undangan ulang ditolak jika assignment masih `PENDING` atau `ACCEPTED`. Assignment kembali berstatus `PENDING`; akses baru diberikan setelah siklus undangan baru berstatus `ACCEPTED`.
- Pembuatan, penerimaan, penolakan, expiry, dan revokasi memperbarui assignment serta invitation siklus terkini dalam satu transaksi. Setiap transisi dicatat pada `staff_assignment_history`.
- Saat CIO mencabut assignment `ACCEPTED`, assignment dan invitation siklus terkait menjadi `REVOKED`; invitation row tetap tersimpan dan riwayat transisi mencatat revokasi.
- Akses memerlukan assignment `ACCEPTED` dan invitation siklus terkini `ACCEPTED`. Invitation terminal atau assignment non-`ACCEPTED` tidak memberi akses.
- `staff_assignment_history` mencatat transisi assignment. Satu User dapat memiliki assignment independen pada banyak event.
- Staff hanya dapat membaca peserta minimum yang diperlukan, memvalidasi tiket, dan check-in untuk event assignment yang diterima.

### Organization Applications and CIO

- Pengajuan dibuat oleh User yang menyatakan dirinya perwakilan berwenang; pengajuan awal tidak mewajibkan upload dokumen.
- Nama dan institusi dinormalisasi dengan Unicode NFKC, case-folding, trim, dan whitespace berulang digabung; tanda baca dan kata bermakna tidak dihapus.
- Kunci Formal adalah gabungan `FORMAL`, nama ternormalisasi, dan institusi asal ternormalisasi. Kunci Komunitas adalah `COMMUNITY` dan nama ternormalisasi; email dan nomor kontak hanya bukti pendukung.
- Setiap aplikasi wajib memiliki `identity_key`. Aplikasi `PENDING` wajib memiliki `pending_identity_key = identity_key`; aplikasi terminal `APPROVED` atau `REJECTED` wajib memiliki `pending_identity_key = NULL`.
- MySQL 8.0.16+ memakai enforced `CHECK` untuk memastikan pasangan status/key tersebut, ditambah `UNIQUE(pending_identity_key)`. Unique index membatasi satu pending per key; primary key registry mencegah duplicate identity registry. Implementasi dan enforcement diverifikasi pada MySQL 8.0.30.
- Bentuk target CHECK: `CHECK (identity_key IS NOT NULL AND ((status = 'PENDING' AND pending_identity_key IS NOT NULL AND pending_identity_key = identity_key) OR (status IN ('APPROVED', 'REJECTED') AND pending_identity_key IS NULL)))`. Kolom `identity_key` juga ditetapkan `NOT NULL`.
- Transaksi membuat atau mengunci row registry sebelum menyimpan aplikasi. Jika dua request bersamaan pertama kali membuat key sama, unique primary key menentukan satu pemenang; request lain membaca dan mengunci row yang sama lalu ditolak bila slot pending sudah terisi. Uji paralel pada dua proses menggunakan database test menghasilkan tepat satu pending application.
- Approval atau rejection mengubah `status` dan mengosongkan `pending_identity_key` dalam satu `UPDATE` atomik pada transaksi yang mengunci registry row. Constraint CHECK menolak state yang tidak sinkron. Pengajuan ulang setelah rejection membuat application row baru; row rejected dan auditnya tetap tersimpan.
- **OPEN PRODUCT DECISION:** komunitas berbeda mungkin memiliki nama yang sama. Pengajuan Community dengan key yang sudah disetujui tetap dapat masuk antrean sebagai kandidat duplikat setelah slot pending tersedia; Admin melihat peringatan dan memutuskan manual. Nama saja tidak dianggap bukti bahwa komunitasnya sama atau berbeda. Aplikasi approval menyimpan organisasi hasilnya; registry mempertahankan referensi organisasi pertama yang disetujui. Atribut pembeda atau alur resolusi permanen belum diputuskan.
- Satu User boleh mengajukan organisasi berbeda. Pengajuan ditolak tetap disimpan dan pengajuan ulang membuat record baru setelah slot pending tersedia.
- Identitas Formal yang telah disetujui tidak dapat diajukan ulang. Untuk Community, kandidat dengan nama sama tidak ditolak otomatis karena dapat merupakan komunitas berbeda; keputusan manual tetap diperlukan sampai open product decision diselesaikan.
- Persetujuan Admin mengaktifkan organisasi dan menetapkan pengaju sebagai CIO.
- Satu organisasi memiliki satu CIO efektif; satu User boleh menjadi CIO di beberapa organisasi.
- Transfer CIO memerlukan permintaan, penerimaan calon, review Admin, serta histori keputusan. Penggantian khusus oleh Admin wajib beralasan dan dicatat.
- Perubahan status `ACTIVE`, `INACTIVE`, `SUSPENDED` dilakukan Admin; CIO hanya dapat mengajukan permintaan.

### Email Change Requests

- Email lama tetap menjadi alamat akun sampai OTP untuk email baru berhasil diverifikasi.
- Request terikat pada `user_id`; OTP hanya disimpan sebagai hash, memiliki expiry dan batas percobaan.
- Perubahan berhasil mengganti email secara atomik, memberi notifikasi ke email lama, dan mencabut sesi login lain atau meminta login ulang.
- Akun lama yang telah dinyatakan terverifikasi melalui kebijakan/migrasi yang disetujui tetap dapat login tanpa OTP ulang. Status setiap record aktual tidak boleh diklaim sebelum audit database; akun baru tetap wajib menjalani verifikasi.

## 5.5 Recommended Indexes and Constraints

| Table | Index / Constraint | Purpose |
|---|---|---|
| users | UNIQUE(email) | Mencegah email ganda |
| users | UNIQUE(email_reservation_key) | Mencegah benturan email aktif dan pending |
| email_verification_codes | UNIQUE(user_id) | Satu kode verifikasi aktif per pengguna |
| email_verification_codes | INDEX(expires_at) | Pembersihan kode kedaluwarsa |
| email_change_codes | UNIQUE(user_id), INDEX(expires_at) | Satu OTP perubahan aktif per pengguna dan pencarian expiry |
| user_roles | UNIQUE(user_id, role) | Mencegah role ganda pada pengguna yang sama |
| organization_members | UNIQUE(organization_id, user_id) | Mencegah keanggotaan ganda |
| event_officers | UNIQUE(event_id, user_id) | Mencegah penugasan petugas ganda |
| event_officers | CHECK(status) | Membatasi status assignment pada lifecycle yang disetujui |
| event_officers | INDEX(user_id) | Menampilkan event yang ditugaskan kepada petugas |
| event_officers | INDEX(status, expires_at) | Menemukan undangan pending yang kedaluwarsa |
| organization_applications | INDEX(status, created_at) | Antrean review Admin |
| organization_identity_keys | PRIMARY KEY(identity_key) | Serialisasi identitas dan satu slot pengajuan pending |
| organization_applications | INDEX(identity_key, created_at) | Histori pengajuan untuk identitas yang sama |
| organization_applications | UNIQUE(pending_identity_key) | Paling banyak satu pengajuan pending per identity key; terminal rows set field to NULL |
| organization_applications | CHECK(status, identity_key, pending_identity_key) | PENDING wajib menyimpan key yang sama dengan identity_key; APPROVED/REJECTED wajib NULL |
| cio_transfer_requests | INDEX(organization_id, status) | Membatasi satu transfer aktif dan mengambil keputusan |
| staff_invitations | UNIQUE(event_officer_id, invitation_number) | Menyimpan siklus undangan tanpa menggandakan assignment |
| staff_invitations | CHECK(status) | Membatasi status invitation pada lifecycle yang disetujui |
| staff_assignment_history | INDEX(event_officer_id, occurred_at) | Membaca histori assignment |
| events | INDEX(organization_id, status) | Pencarian event |
| events | INDEX(status, category) | Filter kategori pada event terpublikasi |
| registrations | UNIQUE(event_id, active_user_id) | Mencegah lebih dari satu registrasi aktif; `active_user_id` target generated column bernilai `user_id` untuk status `PENDING`/`CONFIRMED`, selain itu `NULL` |
| registrations | INDEX(event_id, status) | Monitoring peserta |
| registrations | INDEX(status, expires_at) | Pemeriksaan reservasi kedaluwarsa |
| payments | UNIQUE(registration_id) | Satu catatan pembayaran |
| tickets | UNIQUE(registration_id) | Satu tiket per siklus registrasi |
| tickets | UNIQUE(ticket_code) | Kode tiket unik |
| tickets | UNIQUE(token_hash) | Token unik |
| attendances | UNIQUE(ticket_id) | Mencegah check-in ganda |

Constraint `UNIQUE(event_id, user_id)` yang berlaku saat ini harus diganti melalui target migration. Ilustrasi sintaks MySQL berikut hanya rancangan; tipe dan signedness kolom harus dicocokkan dengan skema aktual sebelum migration dibuat:

```sql
active_user_id BIGINT
    GENERATED ALWAYS AS (
        CASE
            WHEN status IN ('PENDING', 'CONFIRMED') THEN user_id
            WHEN status IN ('CANCELLED', 'EXPIRED') THEN NULL
            ELSE NULL
        END
    ) STORED,
UNIQUE KEY uq_registrations_event_active_user (event_id, active_user_id)
```

`PENDING` dan `CONFIRMED` menghasilkan `active_user_id = user_id`; `CANCELLED` dan `EXPIRED` menghasilkan `NULL`. MySQL unique index mengizinkan beberapa nilai `NULL`, sehingga histori terminal dapat berulang sementara hanya satu registrasi aktif per event/User yang diperbolehkan. Setelah validasi data, migration target melepas constraint lama dan memasang generated column serta unique index ini. Ini bukan migration yang sudah diterapkan.

Setelah `CANCELLED` atau `EXPIRED`, percobaan pendaftaran baru membuat baris `registrations` baru dengan ID baru; row terminal tidak pernah diaktifkan kembali. Baris registrasi, payment, dan ticket lama dipertahankan; payment/ticket baru terhubung hanya ke registrasi baru. Tiket lama `VOID` tetap `VOID`, tokennya tidak dapat dipakai check-in, dan registrasi baru yang berhasil menerbitkan ticket baru dengan identitas/token baru. Unique index aktif menjadi perlindungan database terhadap registrasi aktif ganda.

## 5.6 Status Enumeration and Transition Rules

Seluruh status disimpan sebagai string dan hanya boleh bernilai sesuai daftar berikut. Validasi transisi status wajib dilakukan di backend sebelum perubahan data disimpan.

### Events

| Status | Deskripsi |
|---|---|
| `DRAFT` | Event dibuat tetapi belum dipublikasikan |
| `PUBLISHED` | Event dipublikasikan dan dapat ditemukan mahasiswa |
| `CLOSED` | Event tidak lagi menerima pendaftaran |
| `CANCELLED` | Event dibatalkan |

Transisi yang diizinkan:

- `DRAFT` → `PUBLISHED`
- `DRAFT` → `CANCELLED`
- `PUBLISHED` → `CLOSED`
- `PUBLISHED` → `CANCELLED`

`CLOSED` dan `CANCELLED` bersifat terminal.

### Registrations

| Status | Deskripsi |
|---|---|
| `PENDING` | Reservasi aktif dan menunggu konfirmasi |
| `CONFIRMED` | Pendaftaran terkonfirmasi dan tiket diterbitkan |
| `EXPIRED` | Reservasi melewati batas waktu |
| `CANCELLED` | Pendaftaran dibatalkan secara administratif |

Transisi yang diizinkan:

- `PENDING` → `CONFIRMED`
- `PENDING` → `EXPIRED`
- `PENDING` → `CANCELLED`
- `CONFIRMED` → `CANCELLED`

`EXPIRED` dan `CANCELLED` bersifat terminal.

Tidak ada transisi dari `EXPIRED` atau `CANCELLED` kembali ke `PENDING` atau `CONFIRMED`. Backend harus menolak perubahan tersebut; percobaan pendaftaran baru setelah salah satu status terminal membuat row registrasi baru.

### Payments

| Status | Deskripsi |
|---|---|
| `PENDING` | Pembayaran simulasi belum diproses |
| `PAID` | Pembayaran simulasi berhasil (setara "berhasil" pada FR-38) |
| `FAILED` | Pembayaran simulasi gagal |

Transisi yang diizinkan:

- `PENDING` → `PAID`
- `PENDING` → `FAILED`
- `FAILED` → `PENDING`

`PAID` bersifat terminal.

### Tickets

| Status | Deskripsi |
|---|---|
| `ACTIVE` | Tiket valid dan belum digunakan |
| `USED` | Tiket telah digunakan untuk check-in |
| `VOID` | Tiket dibatalkan dan tidak berlaku |

Transisi yang diizinkan:

- `ACTIVE` → `USED`
- `ACTIVE` → `VOID`

`USED` dan `VOID` bersifat terminal.

### Organizations

| Status | Makna |
|---|---|
| `ACTIVE` | Organisasi disetujui dan beroperasi normal |
| `INACTIVE` | Organisasi tidak lagi beroperasi normal atau sudah ditutup |
| `SUSPENDED` | Organisasi dibatasi sementara oleh Admin |

Hanya Admin yang mengubah status; CIO dapat meminta perubahan. Makna data legacy `INACTIVE` tidak boleh diasumsikan sebelum database aktual diperiksa. Reaktivasi dilakukan Admin dan tidak mengaktifkan kembali event terminal secara otomatis.

### Organization Applications

- Status awal `PENDING`; Admin memutuskan `APPROVED` atau `REJECTED` dengan alasan.
- Pengaju tetap User sampai approval. Approval menetapkan pengaju sebagai CIO.
- Pengajuan ulang setelah penolakan menggunakan record baru dan mempertahankan histori.
- Pengajuan awal tidak mensyaratkan dokumen upload.

### CIO Transfers

- Satu organisasi hanya memiliki satu CIO efektif dan paling banyak satu transfer pending.
- CIO lama tetap berwenang selama transfer belum efektif.
- Transfer efektif setelah calon menerima dan Admin menyetujui; keputusan, alasan, dan aktor tersimpan.
- `organizations.cio_user_id` menjadi sumber utama otorisasi; role legacy atau `organization_members` tidak menetapkan CIO.
- Request memakai status `PENDING_CANDIDATE`, `PENDING_ADMIN`, `DECLINED`, `APPROVED`, atau `REJECTED`. Unique nullable `active_organization_id` mencegah lebih dari satu request aktif per organisasi.
- Setiap permintaan, penerimaan/penolakan calon, dan keputusan Admin dicatat pada `cio_transfer_history`; tabel audit dilindungi dari UPDATE/DELETE.
- Recovery dimulai Admin dengan alasan dan catatan verifikasi wajib. Calon tetap harus menerima dan Admin harus menyetujui sebelum CIO berubah.
- Recovery hanya tersedia jika organisasi sudah memiliki CIO yang ditetapkan secara sah. Tidak ada auto-mapping organisasi legacy tanpa CIO.

### Staff Assignments

- Assignment dibuat melalui undangan aplikasi dari CIO untuk event organisasinya.
- Status: `PENDING`, `ACCEPTED`, `REJECTED`, `REVOKED`, `EXPIRED`.
- Undangan pending berlaku tujuh hari; `EXPIRED` berbeda dari pencabutan manual.
- Hanya `ACCEPTED` yang memberi akses; revokasi satu assignment tidak mengubah assignment lain.
- Event yang dibatalkan mengakhiri assignment terkait dan mencatat histori.

Transisi status di luar daftar di atas harus ditolak oleh backend.

---

# 6. DATA FLOW ARCHITECTURE

## 6.1 Event Creation Flow

1. CIO login dan memilih organisasi yang menjadi kewenangannya.
2. CIO membuka halaman pembuatan event.
3. Frontend mengirim data melalui Axios.
4. Laravel memvalidasi request.
5. Backend memastikan CIO berwenang atas organisasi event.
6. Event Service memproses data.
7. Data disimpan ke MySQL.
8. Backend mengembalikan respons.
9. Frontend menampilkan event yang berhasil dibuat.

## 6.2 Event Registration Flow

1. Mahasiswa login.
2. Mahasiswa memilih event.
3. Frontend mengirim request pendaftaran.
4. Backend memeriksa identitas dan kelayakan pengguna.
5. Backend memeriksa periode pendaftaran.
6. Registration Service memproses reservasi kuota.
7. Database menjalankan transaksi dan locking.
8. Jika kuota tersedia, sistem mencatat reservasi sementara.
9. Transaksi di-commit.
10. Backend mengembalikan status reservasi.

Jika kuota tidak tersedia, backend mengembalikan respons penolakan.

Untuk event gratis, reservasi dan konfirmasi dilakukan dalam satu transaksi atomik sesuai §6.3.1.

## 6.3 Payment Flow

1. Mahasiswa memiliki reservasi sementara.
2. Sistem menampilkan informasi pembayaran simulasi.
3. Mahasiswa memilih tindakan pembayaran.
4. Backend memvalidasi status dan masa berlaku reservasi.
5. Payment Service memproses simulasi pembayaran.
6. Jika berhasil, reservasi dikonfirmasi.
7. Sistem mengubah status pendaftaran.
8. Sistem mengubah alokasi kuota dari reserved menjadi sold.
9. Sistem menerbitkan tiket digital.
10. Backend mengembalikan informasi tiket.

Jika pembayaran gagal atau reservasi telah kedaluwarsa, sistem tidak menerbitkan tiket.

### 6.3.1 Free Event Flow

Event dengan `ticket_price` bernilai nol tidak membuat record pembayaran.

```text
BEGIN TRANSACTION

1. Lock event inventory row using SELECT FOR UPDATE.

2. Verify event is published and the registration period is active.

3. Read current capacity, reserved_count, and sold_count.

4. Calculate available quota.

5. If available <= 0:
      ROLLBACK
      Return SOLD_OUT.

6. Create a new `CONFIRMED` registration row if no active row exists, or transition only the matching active `PENDING` row to `CONFIRMED`. Never update or reuse an `EXPIRED`/`CANCELLED` row.

7. Increment sold_count by 1.
   reserved_count is not modified.

8. Generate digital ticket with status ACTIVE.

9. COMMIT TRANSACTION.
```

Reservasi dan konfirmasi event gratis berada dalam transaksi yang sama sehingga tidak ada status `PENDING` yang bertahan dan tidak ada kuota yang tertahan.

### 6.3.2 Payment Retry and Idempotency

1. Satu pendaftaran hanya memiliki satu record pembayaran.
2. Retry pembayaran menggunakan record pembayaran yang sama selama reservasi masih aktif dan belum `PAID`.
3. Setiap percobaan pembayaran dijalankan secara transaksional.
4. Pembayaran dengan status `PAID` tidak boleh diproses ulang dan tidak boleh menghasilkan tiket duplikat.
5. Pembayaran yang dilakukan setelah `expires_at` terlewati atau setelah status pendaftaran bukan `PENDING` harus ditolak.
6. Request pembayaran berulang harus mengembalikan status terakhir dan tiket yang sudah ada.

## 6.4 Check-in Flow

1. Staff login dan memiliki assignment `ACCEPTED` untuk event.
2. Staff membuka event yang ditugaskan.
3. Staff memindai QR Code.
4. Frontend mengirim token tiket ke backend.
5. Backend memverifikasi token.
6. Backend memeriksa status tiket dan event.
7. Backend memastikan assignment Staff pada `event_officers` berstatus `ACCEPTED`.
8. Backend memeriksa apakah tiket telah digunakan.
9. Jika valid, sistem mencatat kehadiran.
10. Sistem menampilkan status check-in.

Staff hanya dapat melihat peserta, mencari tiket, dan melakukan check-in pada event dengan assignment `ACCEPTED`. Assignment Staff tidak memberikan kewenangan mengubah event, peserta, atau assignment Staff lain.

## 6.5 Organization Application and Approval Flow

1. User mengisi pengajuan Formal atau Komunitas dengan informasi organisasi dan perwakilan yang berwenang.
2. Backend membentuk kandidat identity key dari jenis, nama ternormalisasi, dan institusi (untuk Formal); kontak perwakilan hanya data pendukung.
3. Dalam transaksi, backend memperoleh/membuat lalu mengunci baris `organization_identity_keys`. Unique `identity_key` menyelesaikan race saat dua request pertama kali membuat kunci yang sama; unique `pending_identity_key` memastikan hanya satu aplikasi pending.
4. Jika identitas Formal sudah disetujui, pengajuan baru ditolak. Identitas Community yang sudah disetujui ditandai sebagai kandidat duplikat untuk pemeriksaan manual; nama saja tidak memblokir pengajuan permanen. Jika ada pengajuan pending untuk kunci tersebut, request kedua ditolak. User tetap tidak memiliki kewenangan CIO.
5. Admin meninjau informasi, lalu menyetujui atau menolak dengan alasan yang tercatat.
6. Saat ditolak, `pending_identity_key` dikosongkan tetapi baris pengajuan dan identity key tetap dipertahankan. Pengajuan ulang membuat record baru dan mengklaim slot pending melalui lock yang sama.
7. Jika disetujui, proses atomik membuat organisasi `ACTIVE`, menetapkan pengaju sebagai CIO utama, mengosongkan `pending_identity_key`, dan menyimpan organisasi hasil keputusan pada aplikasi. Registry menyimpan referensi organisasi pertama yang disetujui untuk identitas tersebut.
8. Aktor, waktu, status, dan alasan keputusan disimpan pada record aplikasi terminal yang tetap dipertahankan; tidak ada mutasi ke organisasi legacy atau role pengguna.

## 6.6 CIO Transfer Flow

1. CIO lama membuat permintaan transfer dan memilih calon CIO.
2. Calon CIO menerima penunjukan.
3. Admin memverifikasi dan menyetujui atau menolak.
4. Sebelum approval, CIO lama tetap berwenang.
5. Saat disetujui, perubahan CIO dilakukan atomik; hak CIO lama dicabut dan calon mendapat hak.
6. Penggantian khusus oleh Admin saat CIO lama tidak aktif wajib mencatat verifikasi dan alasan.

## 6.7 Staff Invitation Flow

1. CIO mengundang User yang sudah memiliki akun melalui notifikasi aplikasi.
2. Dalam satu transaksi, backend membuat atau menggunakan satu baris assignment `event_officers` per pasangan event/User dan membuat baris `staff_invitations` baru untuk siklus tersebut. Keduanya mulai `PENDING`; expiry tujuh hari disimpan pada keduanya.
3. Current invitation adalah row dengan `MAX(invitation_number)` untuk assignment tersebut. Perubahan lifecycle mengunci `event_officers` lebih dahulu, lalu current invitation dalam satu transaksi. `invitation_number` meningkat untuk setiap siklus; baris histori lama tidak dihapus.
4. Status invitation dan assignment wajib selalu sama:

   | Aksi | `staff_invitations` siklus terkini | `event_officers` |
   |---|---|---|
   | Undangan dibuat | `PENDING` | `PENDING` |
   | User menerima | `ACCEPTED` | `ACCEPTED` |
   | User menolak | `REJECTED` | `REJECTED` |
   | Undangan kedaluwarsa | `EXPIRED` | `EXPIRED` |
   | CIO mencabut assignment yang diterima | `REVOKED` | `REVOKED` |

5. Untuk accept/reject, expiry, atau revoke, backend mengubah kedua row dan menambah `staff_assignment_history` dalam transaksi yang sama; kegagalan salah satu perubahan me-rollback seluruh transaksi. Transisi revoke memperbarui status invitation siklus terkait menjadi `REVOKED`, tetapi tidak menghapus row; riwayat transisi tetap tersimpan.
6. Akses hanya diberikan bila assignment dan invitation siklus terkini sama-sama `ACCEPTED`. Invitation terminal tidak memberi akses. Tidak boleh ada state invitation `ACCEPTED` sementara assignment `PENDING`, atau sebaliknya.
7. Setelah `REJECTED`, `EXPIRED`, atau `REVOKED`, CIO dapat mengirim undangan baru. Baris assignment unik yang sama kembali `PENDING`, tetapi siklus baru mendapat row `staff_invitations` baru dengan nomor undangan baru. Tolak undangan ulang bila assignment masih `PENDING` atau `ACCEPTED`.
8. Satu User dapat memiliki assignment terpisah pada event lain; perubahan atau revokasi satu assignment tidak memengaruhi event lainnya. Pembatalan event mengakhiri assignment terkait dan mencatat perubahan.

## 6.8 Email Change Flow

Workflow D-10 tersedia melalui `/profile/email-change`, `/profile/email-change/resend`, dan
`/profile/email-change/verify`. Update profil dan admin user-management tidak dapat mengganti
email secara langsung. `pending_email` serta generated unique `email_reservation_key` menjaga
alamat tujuan tidak diperebutkan selama verifikasi.

1. User memasukkan email baru setelah mengonfirmasi password.
2. Email lama tetap menjadi alamat akun; OTP dikirim ke email baru dan disimpan sebagai hash.
3. OTP salah atau kedaluwarsa tidak mengubah alamat akun.
4. Setelah OTP benar, email diganti secara atomik dan email lama menerima notifikasi.
5. Personal access token dan seluruh database session pengguna dicabut dalam transaksi; request aktif diminta login ulang.
6. Start/resend/verify gagal tertutup jika session driver bukan `database`, tabel sesi tidak tersedia, atau koneksi sesi berbeda dari koneksi utama aplikasi.

---

# 7. REST API ARCHITECTURE

## 7.1 API Convention

Base URL:

`/api/v1`

Communication format:

- Request: JSON.
- Response: JSON.
- Authentication: Laravel Sanctum dengan Cookie-Based SPA Authentication.
- Sesi autentikasi menggunakan cookie; frontend tidak menyimpan token autentikasi di localStorage.
- Setiap request yang mengubah data wajib melalui proteksi CSRF.
- HTTP methods: GET, POST, PUT/PATCH, DELETE.

Seluruh endpoint yang membutuhkan autentikasi harus dilindungi middleware yang sesuai.

## 7.2 API Endpoint Design

### Authentication

| Method | Endpoint | Function |
|---|---|---|
| POST | /auth/register | Signup publik sebagai User; role teknis saat ini `STUDENT`; OTP tetap diwajibkan |
| POST | /auth/verify-otp | Verifikasi email dengan kode OTP |
| POST | /auth/resend-otp | Kirim ulang kode OTP |
| POST | /auth/login | Login |
| POST | /auth/logout | Logout |
| GET | /auth/user | Profil pengguna |
| POST | /profile/email-change | Meminta perubahan email setelah konfirmasi password |
| POST | /profile/email-change/resend | Mengirim ulang OTP setelah cooldown |
| POST | /profile/email-change/verify | Memverifikasi OTP pada email baru |

### Organization Applications and Organizations

| Method | Endpoint | Function |
|---|---|---|
| POST | /organization-applications | User mengajukan organisasi Formal atau Komunitas |
| GET | /organization-applications/mine | User membaca pengajuannya sendiri |
| GET | /admin/organization-applications | Admin membaca antrean review |
| GET | /admin/organization-applications/{id} | Admin membaca data minimum untuk review |
| POST | /admin/organization-applications/{id}/approve | Admin menyetujui; membuat/mengaktifkan organisasi dan menetapkan CIO |
| POST | /admin/organization-applications/{id}/reject | Admin menolak dengan alasan |
| GET | /organizations | Direktori metadata sesuai batas akses Admin/User/CIO |
| GET | /organizations/{id} | Detail organisasi sesuai policy |
| PUT | /organizations/{id} | CIO mengubah organisasinya; policy memeriksa relasi CIO |
| PATCH | /organizations/{id}/status | Admin mengubah status dengan alasan dan audit; target |

Pembuatan organisasi baru hanya melalui approval aplikasi. `POST /organizations` langsung dan operasi hard-delete yang mungkin masih tersedia pada implementasi saat ini adalah **legacy**, bukan jalur target; jangan menganggap keduanya sebagai target API.

### CIO Transfer

| Method | Endpoint | Function |
|---|---|---|
| POST | /organizations/{id}/cio-transfers | CIO lama memulai transfer |
| GET | /cio-transfers/mine | CIO/calon membaca request yang melibatkan dirinya |
| POST | /cio-transfers/{id}/accept | Calon CIO menerima |
| POST | /cio-transfers/{id}/decline | Calon CIO menolak dengan alasan |
| GET | /admin/cio-transfers | Admin membaca permintaan |
| POST | /admin/cio-transfers/{id}/approve | Admin memverifikasi dan mengesahkan transfer |
| POST | /admin/cio-transfers/{id}/reject | Admin menolak dengan alasan |
| GET | /admin/cio-transfers/recovery-organizations | Admin membaca metadata minimum untuk recovery |
| POST | /admin/cio-transfers/recovery/{organization} | Admin memulai recovery dengan alasan dan catatan verifikasi |

### Staff Invitations

| Method | Endpoint | Function |
|---|---|---|
| POST | /organizations/{id}/staff-invitations | CIO mengundang User terdaftar melalui notifikasi aplikasi |
| GET | /staff-invitations/mine | User membaca undangan sendiri |
| POST | /staff-invitations/{id}/accept | User menerima assignment |
| POST | /staff-invitations/{id}/reject | User menolak assignment |
| DELETE | /organizations/{id}/staff-assignments/{assignment} | CIO mencabut satu assignment event |
| GET | /staff/events | Staff melihat event dengan assignment `ACCEPTED` |

Endpoint di atas adalah rancangan target, bukan klaim bahwa route tersebut sudah tersedia.

### Events

| Method | Endpoint | Function |
|---|---|---|
| GET | /events | Daftar event |
| POST | /events | Membuat event |
| GET | /events/{id} | Detail event |
| PUT | /events/{id} | Mengubah event |
| DELETE | /events/{id} | Menghapus event |

### Registrations and Reservations

| Method | Endpoint | Function |
|---|---|---|
| POST | /events/{id}/reservations | Membuat reservasi |
| GET | /registrations | Riwayat pendaftaran |
| GET | /registrations/{id} | Detail pendaftaran |
| POST | /registrations/{id}/cancel | Pembatalan administratif oleh pihak berwenang |

Pembatalan mandiri oleh User tidak termasuk cakupan versi awal. Pembatalan rutin dilakukan CIO untuk event organisasinya dengan alasan. Admin hanya dapat melakukan pengecualian khusus yang diaudit. Detail transaksi berada pada §9.7.

### Payments

| Method | Endpoint | Function |
|---|---|---|
| POST | /payments/{id}/simulate | Simulasi pembayaran |
| GET | /payments/{id} | Status pembayaran |

### Tickets and Check-in

| Method | Endpoint | Function |
|---|---|---|
| GET | /tickets | Daftar tiket |
| GET | /tickets/{id} | Detail tiket |
| POST | /check-in/validate | Validasi dan check-in |

### Reports

| Method | Endpoint | Function |
|---|---|---|
| GET | /reports/dashboard | Statistik dashboard |
| GET | /reports/events/{id} | Laporan event |
| GET | /reports/attendance/{id} | Laporan kehadiran |

Endpoint dapat disesuaikan selama implementasi dengan tetap mempertahankan fungsi dan batas aksesnya.

Admin hanya menerima agregat platform dan metadata yang diizinkan. CIO menerima laporan organisasi sendiri. Staff menerima data minimum peserta dan check-in untuk event dengan assignment `ACCEPTED`. User hanya menerima data miliknya sendiri. Akses audit khusus harus memiliki alasan, ruang lingkup, aktor, waktu, dan catatan akses.

## 7.3 Email Verification Flow

Registrasi mandiri melalui `POST /auth/register` tidak membuat sesi autentikasi.

1. Sistem membuat akun dengan `email_verified_at = null`, menetapkan role `STUDENT`, dan menerbitkan kode OTP enam digit.
2. Kode disimpan sebagai hash beserta `expires_at`, `attempts = 0`, dan `sent_at = null`.
3. Email OTP dikirim melalui Laravel Mail. Jika pengiriman gagal, akun dan record OTP tetap tersimpan, `sent_at` merekam waktu penerbitan untuk menjaga cooldown, dan registrasi mengembalikan `201` dengan `email_sent: false`.
4. `POST /auth/verify-otp` memeriksa kode terhadap hash. Kode yang salah menambah `attempts`; kode kedaluwarsa atau yang melewati batas percobaan ditolak. Verifikasi berhasil menandai email terverifikasi dan menghapus record OTP tanpa melakukan login otomatis.
5. `POST /auth/resend-otp` menerbitkan kode baru hanya setelah cooldown berlalu dan endpoint dilindungi rate limit.
6. `POST /auth/login` menolak akun yang belum terverifikasi dengan status `403` dan kode `EMAIL_UNVERIFIED`.
7. Akun lama yang dinyatakan terverifikasi oleh kebijakan/backfill yang disetujui dapat login tanpa OTP ulang. Jangan mengklaim semua record aktual telah ter-backfill sebelum audit database. Signup publik membuat User baru yang wajib verifikasi dan tidak membuat sesi.

## 7.4 Email Change Verification

Perubahan email menggunakan pending address yang terikat pada `user_id`; generated unique reservation key mencegah duplikasi dengan email aktif maupun pending. Email lama tetap menjadi alamat akun sampai OTP baru berhasil diverifikasi. OTP disimpan sebagai hash, memiliki expiry, batas percobaan, dan resend cooldown; alamat pending kedaluwarsa dilepas saat diminta ulang. Setelah verifikasi, email diperbarui secara atomik dan alamat lama menerima notifikasi. Token dan database sessions dicabut; jika driver, tabel, atau koneksi sesi tidak mendukung revokasi menyeluruh, operasi ditolak dengan 503 sebelum perubahan identitas. Undangan dan relasi organisasi tetap berdasarkan `user_id`.

---

# 8. TRANSACTION AND ACID ARCHITECTURE

## 8.1 Transaction Strategy

Seluruh proses yang melibatkan perubahan data kritis harus menggunakan transaksi database.

Proses tersebut meliputi:

- Alokasi kuota.
- Pembuatan reservasi.
- Konfirmasi pembayaran.
- Penerbitan tiket.
- Pengembalian kuota.
- Pencatatan check-in.

## 8.2 ACID Implementation

### Atomicity

Operasi yang saling bergantung harus berhasil bersama atau dibatalkan bersama.

Contoh:

Pengurangan kuota dan pembuatan reservasi harus berada dalam transaksi yang sama.

### Consistency

Setiap transaksi harus menjaga aturan integritas data.

Contoh:

Jumlah tiket terjual dan reservasi aktif tidak boleh melebihi kapasitas event.

### Isolation

Transaksi bersamaan harus diproses tanpa menyebabkan konflik alokasi kuota.

Implementasi menggunakan row-level locking melalui `SELECT FOR UPDATE`.

### Durability

Transaksi yang berhasil di-commit harus tetap tersimpan dalam database.

---

# 9. HIGH-CONCURRENCY TICKET RESERVATION

## 9.1 Problem

Sistem harus mampu menangani 100 permintaan pendaftaran bersamaan ketika hanya tersedia lima tiket.

Tanpa concurrency control, beberapa permintaan dapat membaca kuota yang sama dan menyebabkan overselling.

## 9.2 Inventory Model

Kapasitas event menggunakan tiga nilai:

- `capacity`: total kapasitas.
- `reserved_count`: jumlah kuota yang sedang direservasi.
- `sold_count`: jumlah kuota yang telah dikonfirmasi.

Rumus:

`available = capacity - reserved_count - sold_count`

Aturan:

`reserved_count + sold_count <= capacity`

## 9.3 Reservation Algorithm

```text
BEGIN TRANSACTION

1. Lock event inventory row using SELECT FOR UPDATE.

2. Read current capacity, reserved_count,
   and sold_count.

3. Calculate available quota.

4. If available <= 0:
      ROLLBACK
      Return SOLD_OUT.

5. Create a new registration row as PENDING; an idempotent retry may return the same active PENDING row, but must never update a terminal row.

6. Increment reserved_count by 1 exactly once for the newly created reservation.

7. Set reservation expiration time.

8. COMMIT TRANSACTION.

9. Return reservation details.
```

Pemeriksaan pendaftaran ganda harus dilakukan secara aman dan didukung unique constraint database.

## 9.4 Temporary Reservation Policy

Setiap reservasi memiliki masa berlaku:

**10 minutes**

Status reservasi:

- PENDING: reservasi masih aktif.
- CONFIRMED: pembayaran berhasil.
- EXPIRED: waktu reservasi habis.
- CANCELLED: reservasi dibatalkan.

Reservasi yang telah kedaluwarsa tidak boleh dikonfirmasi.

Waktu kedaluwarsa disimpan pada kolom `registrations.expires_at`. Event gratis tidak menggunakan reservasi sementara; konfirmasi dilakukan langsung dalam transaksi reservasi sesuai §6.3.1.

## 9.5 Payment Confirmation

Seluruh alur yang mengubah inventori memakai satu urutan locking global:
**`events` → `registrations` → `payments` → `tickets` → `attendances`**. Foreign key
`event_id` dibaca sebelum lock agar baris event dapat dikunci lebih dulu.

```text
BEGIN TRANSACTION

1. Read the registration's event_id and lock the event inventory row.

2. Lock the registration row.

3. Verify registration status is PENDING.

4. Verify current time is before expires_at.

5. Lock the payment row and verify it belongs to the registration.

6. If the payment is already PAID, lock the existing ticket and return it
   without issuing a new one (idempotent).

7. Validate payment simulation result.

8. Update payment status to PAID.

9. Change registration status to CONFIRMED.

10. Decrease reserved_count by 1.

11. Increase sold_count by 1.

12. Generate a new ticket with a new identity and token for this registration. Never reactivate or reuse a ticket whose status is VOID.

13. COMMIT TRANSACTION.
```

Jika salah satu operasi gagal, seluruh perubahan harus di-rollback.

Jika pembayaran sudah berstatus `PAID`, transaksi tidak diulang dan sistem mengembalikan tiket yang sudah ada tanpa menerbitkan tiket baru. Respons dibangun dari baris yang sudah dikunci di transaksi tersebut, bukan dari `fresh()`, agar snapshot `REPEATABLE READ` tidak menghasilkan data tiket yang basi pada request idempoten yang bersamaan.

## 9.6 Reservation Expiration

Laravel Scheduler menjalankan proses pemeriksaan reservasi yang telah kedaluwarsa.

```text
BEGIN TRANSACTION

1. Find expired PENDING registrations and read their event_id.

2. Lock the event inventory row.

3. Lock the selected registration.

4. Recheck registration status and expiration time.

5. Update registration status to EXPIRED.

6. Decrease reserved_count by 1.

7. COMMIT TRANSACTION.
```

Proses ini harus idempotent agar satu reservasi tidak mengembalikan kuota lebih dari satu kali.

Jika proses pembayaran dan expiration berjalan bersamaan, keduanya memakai urutan locking global yang sama (`events` lebih dulu, lalu `registrations`) dan memeriksa ulang status reservasi sebelum melakukan perubahan.

## 9.7 Registration Cancellation

User dan Staff tidak dapat membatalkan registrasi. CIO dapat membatalkan registrasi pada event milik organisasinya dengan alasan yang tercatat. Admin hanya dapat melakukan pembatalan sebagai pengecualian yang beralasan dan ter-audit; role Admin platform tidak memberikan akses umum ke data internal organisasi.

```text
BEGIN TRANSACTION

1. Read the registration's event_id and lock the event inventory row.

2. Lock the registration row.

3. Recheck registration status is PENDING or CONFIRMED.

4. If status is PENDING:
      Set registration status to CANCELLED.
      Decrease reserved_count by 1.

5. If status is CONFIRMED:
      Set registration status to CANCELLED.
      Decrease sold_count by 1.
      Lock the ticket row and set ticket status to VOID.

6. COMMIT TRANSACTION.
```

Aturan pembatalan:

1. Kuota hanya boleh dilepas satu kali.
2. Registrasi yang sudah `EXPIRED` atau `CANCELLED` tidak boleh dilepas kembali.
3. Urutan locking konsisten: event inventory terlebih dahulu, kemudian registration, payment, dan ticket.
4. Proses harus transactional dan idempotent.
5. Pembatalan tidak boleh menghasilkan kuota negatif.
6. Histori pembayaran dipertahankan. Tiket untuk registrasi berstatus `CONFIRMED` menjadi `VOID`; token lama tidak berlaku.
7. Kuota `reserved_count` dilepas untuk registrasi `PENDING`, sedangkan `sold_count` dilepas untuk registrasi `CONFIRMED`.
8. Registrasi ulang setelah pembatalan adalah alur registrasi baru sesuai aturan deduplikasi; tiket baru harus menggunakan token baru.

---

# 10. CONCURRENCY CONTROL STRATEGY

## 10.1 SELECT FOR UPDATE

Mekanisme ini digunakan untuk mengunci baris inventory event selama transaksi berlangsung.

Tujuannya:

- Mencegah transaksi lain mengubah alokasi kuota pada baris yang sama secara bersamaan.
- Memastikan pembacaan kuota dilakukan terhadap data yang terkunci.
- Menjaga konsistensi proses alokasi.

Lock hanya dipertahankan selama transaksi database berlangsung, bukan selama pengguna melakukan pembayaran.

## 10.2 Idempotency

Sistem harus menangani permintaan berulang agar satu permintaan tidak menghasilkan reservasi atau pembayaran ganda.

Implementasi dapat menggunakan:

- Unique constraints.
- Idempotency key pada request yang memerlukan perlindungan retry.
- Pemeriksaan status transaksi.
- Operasi update yang bersyarat.

Perilaku idempotent yang wajib:

- Konfirmasi pembayaran pada record berstatus `PAID` mengembalikan tiket yang sudah ada tanpa menerbitkan tiket baru.
- Retry pembayaran menggunakan record pembayaran yang sama.
- Pembatalan administratif tidak melepaskan kuota lebih dari satu kali.
- Check-in kedua pada tiket yang sama ditolak.

## 10.3 Deadlock Handling

Sistem harus:

- Menggunakan satu urutan locking global: `events` → `registrations` → `payments` → `tickets` → `attendances` (check-in hanya `tickets`/`attendances`).
- Menjaga transaksi tetap singkat.
- Menghindari operasi eksternal di dalam transaksi.
- Menangani deadlock dengan retry terbatas.
- Mengembalikan respons yang sesuai jika transaksi tetap gagal.

---

# 11. QR CODE AND TICKET SECURITY

## 11.1 Token Generation

Setiap tiket memiliki token acak yang tidak mudah ditebak.

Token tidak menggunakan ID database secara langsung sebagai identitas keamanan tiket.

Sistem menyimpan hash token untuk kebutuhan validasi.

## 11.2 Validation Process

1. QR Code dipindai.
2. Token dikirim ke backend.
3. Backend mencocokkan hash token.
4. Sistem memeriksa status tiket bernilai `ACTIVE`.
5. Sistem memeriksa kesesuaian event.
6. Sistem memeriksa bahwa petugas ditugaskan pada event tersebut.
7. Sistem memeriksa status check-in.
8. Jika valid, sistem mencatat kehadiran secara transaksional.

## 11.3 Duplicate Check-in Prevention

Tabel attendances harus memiliki unique constraint pada `ticket_id`.

Proses check-in juga harus menggunakan transaksi dan validasi ulang status tiket agar dua petugas tidak dapat menggunakan tiket yang sama secara bersamaan.

---

# 12. ERROR HANDLING ARCHITECTURE

Sistem harus menyediakan penanganan kesalahan yang konsisten.

| Condition | Expected Response |
|---|---|
| Kuota habis | Registration rejected |
| Reservasi kedaluwarsa | Reservation expired |
| Pendaftaran duplikat | Duplicate registration rejected |
| Pembayaran gagal | Payment failed |
| Token tidak valid | Invalid ticket |
| Tiket telah digunakan | Ticket already checked in |
| Akses tidak sah | Unauthorized / Forbidden |
| Database transaction gagal | Rollback |
| Terjadi deadlock | Retry terbatas atau transaksi gagal secara aman |

Backend harus menggunakan HTTP status code yang sesuai dan tidak membocorkan informasi internal database kepada pengguna.

---

# 13. SECURITY ARCHITECTURE

Security diterapkan pada seluruh lapisan aplikasi.

## 13.1 Frontend Security

- Validasi input awal.
- Proteksi akses berdasarkan role pada sisi antarmuka.
- Route guard memeriksa autentikasi dan konteks CIO/Staff, tetapi bukan pengganti otorisasi backend.
- Staff pada laporan event diverifikasi ulang terhadap daftar `/staff/events` yang berisi assignment aktif.
- Jalur UI legacy `/register/officer`, `/officer`, `/officer/reports/events/:id`, dan `/admin/check-in-officers` dialihkan dan tidak membuka workflow legacy.
- Navigasi hanya menampilkan fungsi yang relevan dengan CIO, Staff, User, atau Admin.
- Implementasi frontend aktif menggunakan satu `AppLayout` dan `AppNavbar`.
- Mahasiswa biasa melihat Beranda, Jelajahi Event, Dashboard, dan Tiket.
- Staff aktif melihat Beranda, Organisasi, Lihat Situs, dan profil akun; `/dashboard`
  diarahkan ke workspace Staff berdasarkan assignment aktif.
- Seluruh halaman memakai satu `AppLayout` dan satu `AppNavbar`; Admin tidak lagi berpindah ke layout navigasi berbeda saat membuka halaman publik.
- Navigasi Admin hanya menampilkan Dashboard, Manajemen Organisasi, Lihat Situs, dan Profil Admin; review organisasi/transfer berada di Manajemen Organisasi dan detail organisasi.
- Profil menyediakan perubahan nama/password serta workflow perubahan email ber-OTP.
- Penggunaan HTTPS pada deployment.
- Tidak menyimpan kredensial sensitif secara sembarangan.

## 13.2 Backend Security

- Authentication middleware.
- Authorization ditegakkan backend berdasarkan konteks dan relasi resource, bukan hanya satu nilai role pada akun.
- Admin hanya memperoleh fungsi platform-level dan metadata/agregat organisasi minimum; akses data peserta, transaksi, tiket, dan check-in internal memerlukan kewenangan khusus yang tercatat.
- CIO dibatasi pada organisasi yang relasinya aktif; pengelolaan event, peserta, dan Staff harus memverifikasi kepemilikan organisasi.
- Staff hanya dapat mengakses event dengan assignment `ACCEPTED`; assignment yang pending, ditolak, dicabut, atau kedaluwarsa tidak memberi akses.
- User hanya dapat mengakses registrasi dan tiket miliknya sendiri.
- Satu akun dapat memegang beberapa konteks peran; hak pada satu konteks tidak memperluas akses di konteks lain.
- Input validation.
- Password hashing.
- Perubahan password mewajibkan password saat ini, mencabut seluruh personal access token, menghapus sesi database lain, dan meregenerasi sesi yang sedang digunakan.
- Endpoint update profil membatasi perubahan ke nama/password; perubahan email hanya melalui workflow OTP D-10.
- Autentikasi SPA menggunakan Laravel Sanctum dengan cookie-based session.
- Proteksi CSRF pada seluruh request yang mengubah data.
- Session regeneration setelah login dan invalidasi session saat logout.
- Konfigurasi cookie `HttpOnly`, `Secure` pada deployment HTTPS, dan `SameSite` yang sesuai.
- Frontend tidak menyimpan token autentikasi di localStorage.
- Rate limiting pada endpoint sensitif.
- Seluruh endpoint terautentikasi dibatasi 120 request/menit; update profil memiliki batas 10 request/menit, selain throttle khusus pada endpoint sensitif lain.
- Validasi kepemilikan data.
- Pengelolaan token secara aman.
- Kode OTP verifikasi email disimpan sebagai hash, memiliki masa berlaku, batas percobaan, dan cooldown pengiriman ulang.
- Registrasi mandiri tidak membuat sesi login; akun belum terverifikasi ditolak saat login.
- Respons event publik tidak memuat data petugas; data petugas hanya dikirim kepada pengelola event yang berwenang.
- Perubahan email tidak berlaku sebelum OTP email baru diverifikasi; setelah verifikasi, perubahan dilakukan atomik, email lama diberi notifikasi, dan sesi lain dicabut atau login ulang diwajibkan.
- Workflow email-change menolak operasi bila pencabutan seluruh sesi tidak dapat dijamin dengan database session store pada koneksi utama.
- Organisasi yang `INACTIVE` atau `SUSPENDED` tidak menerima registrasi baru; histori transaksi dan tiket dipertahankan.
- Migrasi role legacy bersifat additive. `ORGANIZATION_ADMIN` dan `CHECK_IN_OFFICER` tidak otomatis dipetakan menjadi CIO atau Staff tanpa verifikasi data dan proses otorisasi.
- Catatan `recovery_reason` dan `verification_notes` hanya diserialisasi untuk Admin platform; alasan event audit `RECOVERY_INITIATED` disamarkan pada riwayat yang dibaca CIO/calon.
- Deployment production belum siap: konfigurasi lokal saat ini memakai `APP_ENV=local`, `APP_DEBUG=true`, origin localhost, dan SMTP; production wajib mengonfigurasi APP_ENV/APP_DEBUG, HTTPS cookie, CORS/Sanctum, mail, queue, scheduler, logging, backup, dan secret secara terpisah.

## 13.3 Database Security

- Penggunaan parameterized query melalui mekanisme ORM.
- Foreign key constraints.
- Unique constraints.
- Pembatasan hak akses database.
- Pengamanan kredensial database.
- Backup data secara berkala.

---

# 14. TESTING ARCHITECTURE

Pengujian dilakukan pada beberapa tingkatan.

## 14.1 Unit Testing

Menguji fungsi individual:

- Reservation calculation.
- Quota validation.
- Payment simulation.
- Ticket generation.
- Token validation.
- Reservation expiration.

## 14.2 Integration Testing

Menguji interaksi antarmodul:

- Registration dengan inventory.
- Payment dengan reservation.
- Ticket generation dengan registration.
- Check-in dengan ticket.
- API dengan database.

## 14.3 Concurrency Testing

Pengujian utama proyek:

**Test ID:** CON-001

| Parameter | Value |
|---|---:|
| Initial capacity | 5 |
| Reserved count | 0 |
| Sold count | 0 |
| Concurrent requests | 100 |
| Expected successful reservations | 5 |
| Expected rejected requests | 95 |
| Final available quota | 0 |
| Overselling | 0 |

Hasil pengujian harus memverifikasi:

1. Hanya lima reservasi yang berhasil dibuat.
2. Sembilan puluh lima permintaan ditolak.
3. Kuota tidak pernah menjadi negatif.
4. Jumlah reservasi dan tiket tidak melebihi kapasitas.
5. Tidak ada data pendaftaran ganda.
6. Tidak ada transaksi parsial yang merusak integritas data.

Pengujian menggunakan database MySQL InnoDB yang sebenarnya, bukan hanya SQLite atau mock database, karena perilaku locking harus diuji pada engine database target.

## 14.4 Reservation Expiration Testing

Skenario:

- Reservasi berhasil dibuat.
- Waktu reservasi mencapai batas kedaluwarsa.
- Scheduler atau proses expiration dijalankan.
- Status reservasi berubah menjadi EXPIRED.
- Kuota dikembalikan satu kali.
- Reservasi yang sudah kedaluwarsa tidak dapat dikonfirmasi.

## 14.5 Duplicate Check-in Testing

Skenario:

- Tiket valid dipindai pertama kali.
- Sistem mencatat kehadiran.
- Tiket yang sama dipindai kembali.
- Sistem menolak check-in kedua.

---

# 15. DEPLOYMENT AND DEVELOPMENT ARCHITECTURE

## 15.1 Development Environment

Komponen pengembangan:

- Visual Studio Code.
- PHP 8.2+ (dependency floor for Laravel 12 and Symfony 7.4; verified on PHP
  8.5.5) dan Composer.
- Laravel.
- Node.js dan npm.
- Vue.js dan Vite.
- MySQL 8.x dengan storage engine InnoDB.
- Git dan GitHub.

Lokasi folder kerja utama proyek: `C:\laragon\www\campusevent`.

Sebelum instalasi dependency, versi Composer yang digunakan harus diverifikasi terhadap advisory keamanan yang berlaku. Folder kerja lama di luar lokasi utama tidak boleh dihapus sebelum isinya diverifikasi.

Persyaratan deployment production (HTTPS dan trusted proxy, konfigurasi cookie/Sanctum, environment secret, migrasi, scheduler/queue, backup/restore, monitoring, dan rollback) dirangkum di [`DEPLOYMENT.md`](./DEPLOYMENT.md). Dokumen tersebut adalah checklist dan rekomendasi; deployment production belum pernah dilakukan atau diverifikasi dari repository ini.

## 15.2 Recommended Project Structure

```text
campus-event/
│
├── backend/
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   ├── Middleware/
│   │   │   └── Requests/
│   │   ├── Models/
│   │   └── Services/
│   ├── database/
│   │   ├── migrations/
│   │   ├── seeders/
│   │   └── factories/
│   ├── routes/
│   │   └── api.php
│   ├── tests/
│   └── .env.example
│
├── frontend/
│   ├── src/
│   │   ├── assets/
│   │   ├── components/
│   │   ├── views/
│   │   ├── layouts/
│   │   ├── router/
│   │   ├── stores/
│   │   ├── services/
│   │   └── composables/
│   └── package.json
│
├── docs/
│   ├── REQUIREMENTS.md
│   ├── ARCHITECTURE.md
│   ├── RULES.md
│   └── TASKS.md
│
└── README.md
```

Struktur tersebut merupakan rancangan awal dan dapat disesuaikan ketika implementasi dimulai.

---

# 16. ARCHITECTURE DECISIONS

| ID | Decision | Rationale |
|---|---|---|
| ADR-01 | Vue.js 3 + Vite | Frontend modern dan modular |
| ADR-02 | Laravel MVC + REST API | Struktur backend terorganisasi |
| ADR-03 | MySQL InnoDB | Mendukung ACID dan row locking |
| ADR-04 | Axios + JSON | Komunikasi frontend dan backend |
| ADR-05 | SELECT FOR UPDATE | Mengendalikan alokasi kuota bersamaan |
| ADR-06 | Temporary Reservation | Menghindari overselling dan lock berkepanjangan |
| ADR-07 | 10-minute expiration | Memberikan batas waktu reservasi |
| ADR-08 | Random QR Token | Meningkatkan keamanan tiket |
| ADR-09 | Laravel Scheduler | Mengelola reservasi kedaluwarsa |
| ADR-10 | Laravel Sanctum (Cookie-Based SPA) | Autentikasi SPA yang aman tanpa menyimpan token di localStorage |
| ADR-11 | Contextual Multi-role Account | Satu akun dapat memiliki beberapa konteks akses yang dibatasi relasi resource |
| ADR-12 | PHP 8.2+ (verified on 8.5.5) | Runtime minimum required by Laravel 12/Symfony 7.4; the verified audit runtime is PHP 8.5.5 |
| ADR-13 | Authorized Registration Cancellation | CIO dapat membatalkan registrasi pada organisasinya; pengecualian Admin wajib beralasan dan ter-audit |

---

# 17. ARCHITECTURE APPROVAL

Dokumen ARCHITECTURE.md menjadi acuan teknis pengembangan CampusEvent.

Seluruh implementasi harus mengikuti prinsip pemisahan 3-Tier, MVC REST API, integritas database, transaksi ACID, dan concurrency control.

Perubahan arsitektur harus dievaluasi terlebih dahulu agar tidak bertentangan dengan kebutuhan sistem yang telah ditetapkan dalam REQUIREMENTS.md.

## 17.1 Documentation Change Log

| Versi | Bagian | Perubahan | Dasar |
|---|---|---|---|
| 1.1 | §2, §3.2 | Sanctum dan PHP 8.3.x | F-09, F-10 |
| 1.1 | §5.2, §5.3 | Entitas `user_roles` dan `event_officers`; atribut `events.location`, `events.category`, `registrations.expires_at`; role tidak lagi disimpan pada `users` | F-01, F-02, F-03, F-07 |
| 1.1 | §5.4, §5.5 | Aturan integritas dan indeks baru | F-01, F-02, F-03, F-07 |
| 1.1 | §5.6 | Enumerasi dan validasi transisi status | F-05 |
| 1.1 | §6.2, §6.3, §9.4, §9.5 | Alur event gratis, retry pembayaran, dan idempotency | F-04, F-08 |
| 1.1 | §6.4, §11.2 | Pemeriksaan penugasan petugas dan status tiket | F-03, F-05 |
| 1.1 | §7.1, §7.2, §13.2 | Autentikasi Sanctum, CSRF, dan pembatalan administratif | F-06, F-09 |
| 1.1 | §9.7, §10.2 | Aturan pembatalan administratif dan idempotency | F-06, F-08 |
| 1.1 | §15.1 | Lokasi proyek, runtime PHP, dan verifikasi Composer | F-10, F-11, F-13 |
| 1.2 | §5.2, §5.3 | Entitas `email_verification_codes` dan atribut `users.email_verified_at` | F-14 |
| 1.2 | §5.4, §5.5 | Aturan integritas dan indeks kode verifikasi email | F-14 |
| 1.2 | §7.2, §7.3 | Endpoint verifikasi/kirim ulang OTP dan alur verifikasi email | F-14 |
| 1.2 | §13.2 | Hash OTP, rate limit, backfill akun lama, dan proteksi data petugas | F-14, F-15 |
| 1.3 | §2, §15.1, ADR-12 | Amend baseline F-10 dari PHP 8.3.x ke 8.2+ agar sesuai `composer.json` (`^8.2`) dan minimum dependency; backend suite lulus pada PHP 8.5.5, PHP 8.2/8.3 belum diuji terpisah, CI memakai PHP 8.5 dan belum dijalankan | Tindak lanjut audit 2026-12-02 |
| 1.4 | §5–§7, §9.7, §13.2, ADR-11, ADR-13 | Baseline target D-01–D-10: role kontekstual, pengajuan organisasi dan transfer CIO, Staff berbasis undangan, batas data Admin, pembatalan registrasi, serta perubahan email terverifikasi. Semua model dan endpoint yang baru dinyatakan sebagai target konseptual sampai diimplementasikan dan diverifikasi | Keputusan produk D-01–D-10 |
| 1.5 | §5.2–§5.5, §6.5–§6.7, §7.3, §9.7 | Target identity registry, histori siklus undangan, constraint pendaftaran aktif untuk re-registration, dan kebijakan verifikasi akun legacy | Revisi terbatas Stage 8 |
| 1.6 | §5.2–§5.3, §6.6, §7, §17 | Implementasi CIO berbasis `cio_user_id`, transfer/recovery dengan unique active scope, keputusan atomik, dan audit append-only | Phase 4 |
| 1.7 | §5.2–§5.3, §6.4, §6.7, §7, §17 | Implementasi lifecycle undangan Staff event-level, assignment/undangan sinkron, expiry tujuh hari, audit append-only, dan pembatasan akses Staff | Phase 5 |
| 1.8 | §6.8, §13.2 | Hardening ganti password dan sesi/token, penolakan perubahan email tanpa OTP D-10, pembatasan catatan recovery, serta rate limit API terautentikasi | Phase 6 |
| 1.9 | §13.1 | Konsolidasi konteks frontend User/CIO/Staff/Admin, penghapusan workflow Check-in Officer legacy, verifikasi assignment Staff pada route langsung, dan pengelolaan profil nama/password | Phase 7 |
| 1.11 | §6.8, §7.2, §7.4, §13.2 | Implementasi email-change OTP, pending-address reservation, session revocation gate, dan regresi D-09 user-management denial | Finalization 2026-12-13 |
| 1.12 | §17, finalization status | Catatan migration D-10 setelah backup/restore lokal dan audit agregat legacy D-08; mapping tetap memerlukan persetujuan pemilik | Final blocker resolution 2026-12-13 |
| 1.13 | §17, finalization status | Mencatat clean migration replay, backup/restore lokal terbaru, dan hasil D-08 per-record tanpa perubahan role/ownership | Final acceptance audit 2026-12-13 |

Baris versi 1.1–1.5 adalah riwayat perubahan dan baseline target produk. Pengajuan organisasi, CIO, transfer, lifecycle Staff, dan hardening keamanan yang tercatat pada versi 1.6–1.8 telah diimplementasikan. D-09/D-10 memiliki test terarah; migration D-10 telah diterapkan pada database lokal setelah backup/restore tervalidasi. Audit agregat D-08 selesai tanpa perubahan data; pemetaan per record tetap menunggu bukti dan persetujuan pemilik. Staging dan production belum diverifikasi.

**Project:** CampusEvent  
**Document:** ARCHITECTURE.md  
**Version:** 1.13<br>
**Status:** Approved Product Scope Baseline; D-09/D-10 implemented and D-10 applied locally; D-08 owner approval and production readiness remain open

---

*End of Document*