# REQUIREMENTS.md

# CampusEvent
## Integrated Campus Event & Ticketing Management System

**Document Type:** Software Requirements Specification (SRS)  
**Version:** 1.5
**Project Type:** Vibe Coding Final Project  
**Development Approach:** AI-Assisted Software Engineering  
**Status:** Approved Product Scope Baseline; implementation audit synchronized through final Phase 1–8 and subsequent navigation refinements

---

# 1. PROJECT OVERVIEW

## 1.1 Project Description

CampusEvent merupakan sistem informasi manajemen event kampus berbasis web yang dirancang untuk mengintegrasikan proses publikasi kegiatan, pengelolaan event, pendaftaran peserta, distribusi tiket digital, serta verifikasi kehadiran.

Platform ini ditujukan bagi berbagai organisasi dan penyelenggara kegiatan di lingkungan kampus, seperti BEM, fakultas, Himpunan Mahasiswa Program Studi (HMPS), Unit Kegiatan Mahasiswa (UKM), dan kepanitiaan kegiatan lainnya.

Mahasiswa dapat menggunakan platform untuk menemukan informasi kegiatan, melakukan pendaftaran, memperoleh tiket digital, serta melakukan check-in ketika menghadiri kegiatan.

Sistem juga menyediakan pengelolaan event secara terpusat sehingga setiap organisasi dapat mengelola kegiatan masing-masing tanpa mengganggu pengelolaan organisasi lain.

## 1.2 Background

Penyelenggaraan kegiatan kampus membutuhkan pengelolaan informasi, pendaftaran peserta, pembatasan kuota, dan verifikasi kehadiran yang terorganisasi.

Pengelolaan secara manual dapat menyebabkan beberapa permasalahan, antara lain:

1. Informasi kegiatan tersebar di berbagai media.
2. Proses pendaftaran dan pendataan peserta kurang terorganisasi.
3. Kesulitan memantau ketersediaan kuota secara real-time.
4. Risiko pendaftaran melebihi kapasitas kegiatan.
5. Proses distribusi dan verifikasi tiket kurang efisien.
6. Kesulitan melakukan rekapitulasi data peserta dan kehadiran.

CampusEvent dikembangkan untuk mengatasi permasalahan tersebut melalui sistem pengelolaan event dan tiket yang terintegrasi.

## 1.3 Project Objectives

Tujuan pengembangan CampusEvent adalah:

1. Menyediakan platform terpusat untuk publikasi dan pengelolaan event kampus.
2. Mempermudah mahasiswa dalam menemukan dan mendaftar kegiatan.
3. Memfasilitasi organisasi kampus dalam mengelola event secara mandiri.
4. Mengimplementasikan distribusi tiket digital dengan QR Code.
5. Menjamin konsistensi kuota tiket dalam kondisi permintaan bersamaan.
6. Mencegah terjadinya ticket overselling.
7. Mempermudah proses check-in dan pencatatan kehadiran.
8. Menyediakan laporan pendaftaran dan kehadiran peserta.

## 1.4 Project Scope

### In Scope

- Sistem autentikasi dan otorisasi pengguna.
- Pengajuan organisasi formal dan komunitas, review Admin, dan siklus status organisasi.
- Penetapan dan transfer CIO melalui proses formal.
- Undangan dan assignment Staff pada tingkat event.
- Manajemen event.
- Publikasi dan pencarian event.
- Pendaftaran peserta.
- Pengelolaan kuota tiket.
- Simulasi pembayaran tiket.
- Penerbitan tiket digital.
- Pembuatan dan validasi QR Code.
- Sistem check-in peserta.
- Dashboard dan laporan.
- Pengujian transaksi bersamaan.

### Out of Scope

- Integrasi payment gateway dengan transaksi keuangan sungguhan.
- Aplikasi native Android dan iOS.
- Integrasi otomatis dengan sistem akademik kampus.
- Sistem pengelolaan keuangan organisasi.
- Sistem penjualan tiket untuk kebutuhan komersial eksternal di luar cakupan kampus.
- Pembatalan pendaftaran mandiri oleh mahasiswa pada versi 1.

---

# 2. BUSINESS REQUIREMENTS

## 2.1 Business Domain

CampusEvent bergerak dalam domain Event Management System yang berfokus pada pengelolaan kegiatan kampus dan distribusi tiket digital.

Penyelenggara dapat membuat dan mengelola kegiatan, menentukan kapasitas peserta, serta memantau pendaftaran.

Mahasiswa dapat melihat kegiatan yang tersedia dan melakukan pendaftaran berdasarkan kuota yang ditetapkan.

Sistem menggunakan mekanisme First Come, First Served (FCFS), yaitu peserta yang berhasil memperoleh alokasi kuota melalui transaksi database terlebih dahulu akan mendapatkan tiket.

## 2.2 Stakeholders

| Stakeholder | Kepentingan |
|---|---|
| User | Mendapatkan informasi, mendaftar event, atau mengajukan organisasi |
| Organisasi Formal | Mengelola kegiatan setelah pengajuan disetujui |
| Komunitas | Mengelola kegiatan setelah pengajuan disetujui |
| CIO | Mengelola organisasi yang menjadi kewenangannya |
| Staff | Membantu peserta dan check-in pada event yang ditugaskan |
| Admin | Mengelola fungsi platform dan keputusan yang ditetapkan |

## 2.3 Business Problems

| ID | Permasalahan | Solusi Sistem |
|---|---|---|
| BP-01 | Informasi event tersebar | Publikasi terpusat |
| BP-02 | Pendaftaran manual | Registrasi online |
| BP-03 | Kuota sulit dipantau | Pengelolaan kuota otomatis |
| BP-04 | Risiko overselling | Transaksi ACID dan locking |
| BP-05 | Tiket tidak terorganisasi | E-ticket dengan QR Code |
| BP-06 | Verifikasi kehadiran manual | QR check-in |
| BP-07 | Rekapitulasi membutuhkan waktu | Laporan otomatis |

## 2.4 Business Goals

- BG-01: Meningkatkan efisiensi pengelolaan kegiatan kampus.
- BG-02: Menyediakan proses pendaftaran yang terintegrasi.
- BG-03: Menjamin distribusi tiket sesuai kapasitas event.
- BG-04: Meningkatkan akurasi data pendaftaran dan kehadiran.
- BG-05: Menyediakan sistem yang aman dan konsisten.

---

# 3. SYSTEM USERS AND AUTHORIZATION CONTEXTS

CampusEvent memiliki empat konteks aktor: Admin platform, User, CIO, dan Staff. Konteks CIO dan Staff berasal dari relasi organisasi atau assignment event, bukan role global yang diberikan melalui signup.

Satu akun dapat sekaligus menjadi User/peserta, CIO pada satu atau beberapa organisasi, dan Staff pada beberapa event. Hak User tetap tersedia pada akun yang memiliki konteks pengelolaan lain. Role frontend hanya membantu navigasi; backend wajib memeriksa kepemilikan dan konteks setiap resource.

**Status implementasi:** bagian ini adalah target kebutuhan yang disetujui. Role `ORGANIZATION_ADMIN` dan `CHECK_IN_OFFICER` serta alur aplikasi officer yang masih ada pada implementasi merupakan legacy sampai pemetaan data dan migrasi disetujui; keberadaannya bukan bukti bahwa lifecycle target sudah tersedia.

Pemetaan konteks ke istilah teknis: Admin platform menggunakan role teknis `SUPER_ADMIN`; User adalah konteks dasar akun umum dan signup saat ini menggunakan role teknis `STUDENT`. `STUDENT` tidak memberi kewenangan CIO atau Staff. CIO berasal dari relasi organisasi, bukan pemetaan otomatis `ORGANIZATION_ADMIN`; Staff berasal dari assignment event `ACCEPTED`, bukan pemetaan otomatis `CHECK_IN_OFFICER`. Pemetaan record akun lama tetap menunggu audit database.

## 3.1 Admin

Admin merupakan pengelola platform. Akun Admin disediakan oleh pemilik platform dan tidak dapat dibuat melalui signup publik.

Hak akses:
- Login dan logout.
- Melihat statistik agregat platform.
- Meninjau dan menyetujui atau menolak pengajuan organisasi dengan alasan.
- Mengubah status organisasi dan mengesahkan transfer CIO sesuai proses formal.
- Melihat metadata organisasi minimum yang diperlukan untuk administrasi.

Admin tidak otomatis dapat membaca daftar peserta, data pribadi peserta, transaksi/tiket peserta, data check-in, atau operasi internal organisasi.

## 3.2 User

User adalah akun umum yang dapat mendaftar melalui email dan menjalani verifikasi OTP. User dapat:
- Melihat, mencari, dan memfilter event publik.
- Membuat pengajuan organisasi sebagai perwakilan yang berwenang.
- Mendaftar event yang memenuhi syarat dan memakai pembayaran simulasi jika berbayar.
- Melihat registrasi, pembayaran, dan tiket miliknya sendiri.
- Menjadi CIO atau Staff melalui proses dan assignment yang disetujui tanpa membuat akun kedua.

## 3.3 CIO

CIO adalah pengelola utama satu organisasi. CIO ditetapkan kepada pengaju setelah Admin menyetujui organisasi.

Hak akses:
- Mengelola profil dan event organisasi yang menjadi kewenangannya.
- Melihat peserta dan statistik internal organisasi tersebut.
- Mengundang Staff pada event organisasinya dan mencabut assignment tersebut.
- Mengajukan transfer CIO melalui proses formal.

CIO tidak dapat mengakses organisasi lain hanya dengan mengganti ID resource.

## 3.4 Staff

Staff adalah User yang ditugaskan pada event tertentu oleh CIO organisasi penyelenggara.

Hak akses hanya muncul setelah undangan diterima (`ACCEPTED`):
- Melihat dan mencari peserta pada event yang ditugaskan.
- Memvalidasi tiket dan melakukan check-in pada event tersebut.
- Melihat informasi dan riwayat tugas sesuai cakupan event.

Staff tidak dapat mengubah event atau data peserta, mengelola Staff, atau mengakses event yang tidak ditugaskan kepadanya.

---

# 4. FUNCTIONAL REQUIREMENTS

## 4.1 Authentication and Authorization

| ID | Requirement |
|---|---|
| FR-01 | Sistem menyediakan registrasi akun mahasiswa yang wajib diverifikasi melalui kode OTP enam digit yang dikirim ke email. |
| FR-02 | Sistem menyediakan login dan logout; akun yang belum terverifikasi tidak dapat login. |
| FR-03 | Sistem membedakan role platform dari kewenangan kontekstual CIO dan assignment Staff; satu akun dapat memiliki beberapa konteks. |
| FR-04 | Backend menegakkan otorisasi berbasis policy/gate/middleware dan kepemilikan resource; route guard frontend hanya untuk navigasi. |
| FR-05 | Sistem melakukan validasi data autentikasi. |
| FR-06 | Sistem menyimpan password dalam bentuk hash. |
| FR-06A | Sistem mendukung kirim ulang OTP dengan cooldown, batas percobaan, dan masa berlaku kode. |
| FR-06B | Akun lama yang sudah dinyatakan terverifikasi melalui kebijakan/migrasi yang disetujui tetap dapat login tanpa OTP ulang. Status aktual seluruh akun lama harus diverifikasi terhadap database; dokumen ini tidak menyatakan seluruh record telah ter-backfill. |
| FR-06C | Perubahan email meminta konfirmasi password dan OTP pada email baru; email lama tetap berlaku sampai verifikasi berhasil. Setelah berhasil, sistem mengganti email secara atomik, memberi notifikasi ke email lama, dan mencabut sesi login lain atau meminta login ulang jika pencabutan sesi tidak tersedia. |

## 4.2 Organization Management

| ID | Requirement |
|---|---|
| FR-07 | User dapat mengajukan organisasi Formal atau Komunitas dengan informasi perwakilan yang berwenang; pengaju tetap User selama review. |
| FR-08 | Admin dapat menyetujui atau menolak pengajuan dengan alasan; persetujuan menetapkan pengaju sebagai CIO. |
| FR-09 | Setiap organisasi memiliki tepat satu CIO utama yang efektif; CIO mengelola organisasi dan event dalam kewenangannya. |
| FR-10 | Organisasi memiliki status `ACTIVE`, `INACTIVE`, atau `SUSPENDED`; perubahan ditetapkan Admin dan dicatat. |
| FR-11 | Semua organisasi baru melalui pengajuan User dan persetujuan Admin; organisasi legacy tidak dihapus sebelum pemetaan data selesai. |
| FR-11A | CIO dapat mengajukan transfer; calon CIO menerima dan Admin memverifikasi. Jalur penggantian khusus untuk CIO yang tidak aktif harus beralasan dan diaudit. |
| FR-11B | Pengajuan pending untuk organisasi yang sama tidak boleh digandakan. Pengajuan ditolak dapat diajukan ulang dengan histori lama tetap tersimpan; organisasi approved tidak diajukan ulang. |

## 4.3 Event Management

| ID | Requirement |
|---|---|
| FR-12 | CIO dapat membuat event untuk organisasi yang dikelolanya. |
| FR-13 | CIO dapat mengubah informasi event dalam batas status dan aturan sistem. |
| FR-14 | CIO dapat menghapus event hanya jika penghapusan tidak merusak histori transaksi; penghapusan organisasi legacy tidak dilakukan sebagai bagian dari lifecycle. |
| FR-15 | CIO dapat mengatur nama dan deskripsi event. |
| FR-16 | CIO dapat menentukan tanggal, waktu, dan lokasi event. |
| FR-17 | CIO dapat menentukan kategori event. |
| FR-18 | CIO dapat menentukan kuota peserta tanpa melanggar inventory invariant. |
| FR-19 | CIO dapat menentukan harga tiket. |
| FR-20 | CIO dapat mengatur periode pendaftaran. |
| FR-21 | CIO dapat mengatur status publikasi event. |
| FR-22 | User dapat melihat event published hanya dari organisasi `ACTIVE`. |
| FR-23 | User dapat mencari dan memfilter event publik yang memenuhi status organisasi. |

## 4.4 Registration Management

| ID | Requirement |
|---|---|
| FR-24 | User terverifikasi dapat mendaftar pada event yang tersedia dan berasal dari organisasi `ACTIVE`. |
| FR-25 | Sistem memeriksa periode pendaftaran. |
| FR-26 | Sistem memeriksa ketersediaan kuota sebelum menerima pendaftaran. |
| FR-27 | Sistem mencegah mahasiswa mendaftar event yang sama lebih dari satu kali secara aktif. |
| FR-28 | Sistem memproses alokasi kuota secara transaksional. |
| FR-29 | Sistem menolak pendaftaran ketika kuota habis. |
| FR-30 | Sistem menampilkan hasil pendaftaran kepada mahasiswa. |
| FR-31 | CIO dapat melihat daftar peserta event organisasinya; Staff hanya untuk event dengan assignment `ACCEPTED`. Admin tidak memiliki akses daftar peserta secara default. |
| FR-32 | User hanya dapat melihat riwayat pendaftaran miliknya sendiri. |

## 4.5 Payment Simulation

| ID | Requirement |
|---|---|
| FR-33 | Sistem mendukung event gratis dan berbayar. |
| FR-34 | Sistem menyediakan simulasi pembayaran untuk event berbayar. |
| FR-35 | Sistem menampilkan informasi harga tiket. |
| FR-36 | Sistem mencatat status pembayaran. |
| FR-37 | Sistem hanya menerbitkan tiket berbayar setelah pembayaran simulasi berhasil. |
| FR-38 | Sistem menyediakan status pembayaran berhasil, pending, atau gagal. |
| FR-38A | Pembayaran simulasi baru atas reservasi pending ditolak bila organisasi tidak `ACTIVE`; reservasi tetap mengikuti expiry yang ada. Histori pembayaran tidak dihapus. |

Catatan: Modul pembayaran merupakan simulasi untuk kebutuhan demonstrasi. Sistem tidak memproses uang sungguhan dan tidak terhubung dengan payment gateway eksternal.

Status pembayaran yang didefinisikan pada `ARCHITECTURE.md` adalah `PENDING`, `PAID`, dan `FAILED`, dengan `PAID` sebagai representasi status berhasil.

Metode e-wallet, transfer bank, dan pembayaran tunai belum dicatat atau diproses sebagai metode pembayaran tersendiri pada implementasi saat ini. Simulasi hanya menyimpan jumlah, status, dan waktu pembayaran; jangan menganggap metode tersebut telah terintegrasi atau pembayaran tunai dapat dikonfirmasi melalui alur khusus.

## 4.6 Digital Ticket Management

| ID | Requirement |
|---|---|
| FR-39 | Sistem membuat tiket digital untuk pendaftaran yang memenuhi ketentuan. |
| FR-40 | Sistem menghasilkan kode tiket yang unik. |
| FR-41 | Sistem menghasilkan QR Code berdasarkan identitas tiket. |
| FR-42 | Mahasiswa dapat melihat tiket yang dimiliki. |
| FR-43 | Sistem menampilkan informasi event pada tiket. |
| FR-44 | Sistem menampilkan status validitas tiket. |

## 4.7 Check-in and Attendance

| ID | Requirement |
|---|---|
| FR-45 | Staff dengan assignment `ACCEPTED` dapat melakukan pemindaian QR Code untuk event tugasnya. |
| FR-46 | Sistem memvalidasi identitas tiket. |
| FR-47 | Sistem memeriksa apakah tiket berasal dari event yang benar. |
| FR-48 | Sistem memeriksa apakah tiket telah digunakan. |
| FR-49 | Sistem mencatat waktu check-in. |
| FR-50 | Sistem menolak penggunaan tiket yang sudah digunakan. |
| FR-51 | Sistem menampilkan hasil validasi kepada petugas. |

## 4.8 Dashboard and Reporting

| ID | Requirement |
|---|---|
| FR-52 | Admin dapat melihat statistik agregat platform tanpa daftar peserta atau data check-in per individu. |
| FR-53 | CIO dapat melihat statistik organisasi yang dikelolanya. |
| FR-54 | CIO dapat melihat jumlah pendaftar event organisasinya; Staff hanya melihat informasi peserta event tugas yang diperlukan. |
| FR-55 | CIO dapat melihat agregat tiket organisasinya; Admin hanya agregat platform. |
| FR-56 | CIO dapat melihat agregat kehadiran organisasi; Staff melihat hasil check-in event tugas. |
| FR-57 | Sistem menyediakan rekap pendaftaran dan kehadiran sesuai batas akses tiap konteks. |

---

# 5. BUSINESS RULES

Bagian ini merupakan aturan bisnis yang wajib dipatuhi oleh seluruh komponen sistem.

## 5.1 Event Rules

- BR-01: Setiap event harus memiliki penyelenggara.
- BR-02: Setiap event harus memiliki kapasitas peserta yang ditentukan.
- BR-03: Kuota event tidak boleh bernilai negatif.
- BR-04: Event hanya dapat didaftarkan ketika status dan periode pendaftarannya memenuhi ketentuan.
- BR-05: Event yang sudah memiliki transaksi pendaftaran tidak boleh dihapus secara sembarangan sehingga merusak integritas data.
- BR-06: CIO hanya dapat mengelola event organisasinya; Admin tidak otomatis mengelola event internal.
- BR-23: Jenis organisasi adalah `FORMAL` atau `COMMUNITY`; hak pengelolaan setelah approval setara.
- BR-24: Organisasi `INACTIVE` atau `SUSPENDED` tidak menerima registrasi baru dan event publiknya tidak ditampilkan.
- BR-25: Status organisasi tidak otomatis menghapus atau membatalkan registrasi terkonfirmasi, payment history, tiket, atau attendance.
- BR-26: Perubahan status organisasi hanya dilakukan Admin dan dicatat; CIO hanya dapat mengajukan perubahan.
- BR-27: Organisasi baru wajib berasal dari pengajuan User yang disetujui Admin; tidak ada pembuatan operasional manual oleh Admin.
- BR-28: Persetujuan menetapkan pengaju sebagai CIO; satu organisasi hanya memiliki satu CIO utama efektif.
- BR-29: Transfer CIO memerlukan proses formal, penerimaan calon CIO, dan verifikasi Admin; jalur penggantian khusus wajib memiliki alasan dan audit.
- BR-30: Tidak boleh ada lebih dari satu pengajuan `PENDING` untuk organisasi yang sama. Pengajuan ulang setelah penolakan disimpan sebagai histori baru.
- BR-31: Pengajuan awal tidak mewajibkan upload SK atau dokumen; persyaratan organisasi komunitas tidak boleh mensyaratkan badan hukum.

Identitas untuk pemeriksaan duplikasi pengajuan:

- Normalisasi nama dan institusi menggunakan Unicode NFKC, case-folding, trim, dan penggabungan whitespace berulang. Tanda baca dan kata bermakna tidak dihapus.
- Kandidat identitas organisasi Formal adalah gabungan jenis `FORMAL`, nama ternormalisasi, dan institusi asal ternormalisasi.
- Kandidat identitas Komunitas adalah jenis `COMMUNITY` dan nama ternormalisasi. Email/nomor kontak perwakilan hanya menjadi bukti pendukung, bukan identitas tunggal.
- Dua pengajuan dengan kandidat identitas sama tidak boleh sama-sama `PENDING`. Email/nomor kontak dinormalisasi untuk perbandingan pendukung, tetapi perubahan atau penggunaan bersama tidak mengubah identitas utama.
- **OPEN PRODUCT DECISION:** komunitas berbeda dapat memiliki nama yang sama. Pemilik proyek perlu memutuskan apakah perlu atribut pembeda tambahan atau review manual. Sampai diputuskan, nama Komunitas yang sama diperlakukan sebagai kandidat duplikat dan pengajuan kedua menunggu resolusi Admin; jangan mengarang bahwa keduanya pasti organisasi yang sama atau berbeda.
- Pengajuan ditolak tetap disimpan. Pengajuan ulang membuat record baru dan memakai kembali slot identitas pending setelah tidak ada pengajuan pending lain. Organisasi yang telah disetujui tidak dapat diajukan ulang.
- Pada target database, setiap aplikasi `PENDING` wajib memiliki `pending_identity_key` non-NULL yang sama dengan `identity_key`; setiap aplikasi terminal `APPROVED` atau `REJECTED` wajib memiliki `pending_identity_key = NULL`.
- Enforcement target memakai `CHECK` yang memvalidasi status/key tersebut dan `UNIQUE(pending_identity_key)` untuk mencegah pending ganda. Transisi keputusan mengubah status dan mengosongkan key secara atomik. Pencegahan request paralel wajib memakai transaksi, registry row lock, dan constraint database; ini rancangan target, bukan klaim migration sudah diterapkan.

## 5.2 Registration Rules

- BR-07: Satu User hanya dapat memiliki satu pendaftaran aktif untuk event yang sama.
- BR-08: Pendaftaran menggunakan mekanisme First Come, First Served.
- BR-09: Pendaftaran harus melewati validasi kuota pada sisi server dan database.
- BR-10: Pendaftaran tidak boleh berhasil apabila kuota telah habis.
- BR-11: Proses pengurangan kuota dan pembuatan data pendaftaran harus dilakukan secara konsisten dalam transaksi database.
- BR-12: Kegagalan transaksi harus menyebabkan rollback terhadap perubahan yang belum berhasil di-commit.
- BR-32: User tidak dapat membatalkan registrasi sendiri pada versi awal.
- BR-33: CIO dapat membatalkan registrasi peserta hanya untuk event organisasinya dan wajib memberi alasan; Staff tidak dapat membatalkan.
- BR-34: Admin tidak memiliki hak pembatalan rutin; pengecualian wajib memiliki alasan dan audit trail.
- BR-35: Pembatalan `PENDING` melepaskan `reserved_count` satu kali. Pembatalan `CONFIRMED` mengurangi `sold_count` satu kali dan mengubah tiket lama menjadi `VOID`.
- BR-36: Histori payment tetap disimpan dan tidak ada refund uang sungguhan karena pembayaran hanya simulasi.
- BR-37: `EXPIRED` atau `CANCELLED` tidak boleh melepaskan kuota kembali; pembatalan harus idempotent.
- BR-50: Setelah registrasi berstatus `CANCELLED` atau `EXPIRED`, User dapat mencoba mendaftar kembali melalui row registrasi baru. Row terminal tidak boleh diaktifkan kembali. Histori registrasi, payment, dan tiket lama dipertahankan; tiket lama yang `VOID` tetap `VOID` dan tokennya tidak berlaku untuk check-in.
- BR-51: Untuk satu pasangan event/User hanya boleh ada satu registrasi aktif (`PENDING` atau `CONFIRMED`) pada satu waktu. Registrasi terminal tetap menjadi histori dan tidak menghalangi registrasi baru.
- BR-52: Constraint `UNIQUE(event_id, user_id)` yang berlaku saat ini harus diganti melalui target migration dengan generated `active_user_id` dan unique `(event_id, active_user_id)`. Constraint baru wajib mengizinkan beberapa baris terminal namun menolak dua baris aktif, termasuk pada request paralel. Migration tidak boleh menghapus atau menulis ulang histori lama.
- BR-54: Registrasi baru yang berhasil menerbitkan tiket baru dengan ID/kode/token baru; tiket lama berstatus `VOID` tidak boleh diaktifkan kembali atau digunakan untuk registrasi baru.

## 5.3 Ticket Rules

- BR-13: Setiap tiket harus memiliki kode unik.
- BR-14: Tiket harus terhubung dengan pendaftaran yang valid.
- BR-15: Tiket berbayar hanya diterbitkan setelah simulasi pembayaran berhasil.
- BR-16: Tiket hanya berlaku untuk event yang tercantum di dalamnya.
- BR-17: Satu tiket hanya dapat digunakan untuk satu kali check-in.
- BR-18: Tiket yang telah digunakan tidak dapat digunakan kembali.

## 5.4 Payment Rules

- BR-19: Event dapat memiliki harga tiket gratis maupun berbayar.
- BR-20: Pembayaran dalam proyek ini hanya berupa simulasi.
- BR-21: Status pembayaran harus disimpan dan dapat ditelusuri.
- BR-22: Tiket tidak boleh diterbitkan untuk pembayaran yang belum berhasil.
- BR-38: Pembayaran simulasi baru atas reservasi pending ditolak jika organisasi tidak `ACTIVE`; reservasi tetap mengikuti expiry sepuluh menit.

## 5.5 Staff Assignment Rules

- BR-39: CIO hanya dapat mengundang User yang sudah memiliki akun CampusEvent; undangan dikirim melalui notifikasi aplikasi dan berlaku tujuh hari.
- BR-40: Assignment memiliki status `PENDING`, `ACCEPTED`, `REJECTED`, `REVOKED`, atau `EXPIRED`; hanya `ACCEPTED` memberi akses.
- BR-41: Undangan ditolak, kedaluwarsa, atau dicabut dapat dikirim ulang tanpa menghapus histori undangan.
- BR-42: Satu User boleh menjadi Staff pada banyak event; pencabutan satu assignment tidak memengaruhi assignment lain.
- BR-43: Hanya CIO organisasi terkait dapat mencabut assignment event; assignment event cancelled berakhir dan dicatat.
- BR-44: Staff tidak dapat mengubah event, data peserta, atau assignment Staff.
- BR-53: Satu baris assignment saat ini per pasangan event/User dipertahankan untuk konsistensi dengan `UNIQUE(event_id, user_id)`. Setiap undangan baru setelah status terminal membuat record histori undangan baru; assignment `PENDING` atau `ACCEPTED` tidak boleh mendapat undangan/assignment aktif duplikat. Hanya assignment dan invitation siklus terkini yang sama-sama `ACCEPTED` memberi akses.
- BR-55: `staff_invitations` dan `event_officers` memakai status `PENDING`, `ACCEPTED`, `REJECTED`, `REVOKED`, atau `EXPIRED`. Perubahan status keduanya dilakukan dalam satu transaksi; invitation terminal dan assignment non-`ACCEPTED` tidak memberi akses. Revokasi mencatat status `REVOKED` pada assignment dan invitation siklus terkait, serta menyimpan transisinya dalam histori.

| Aksi | Invitation siklus terkini | Assignment `event_officers` |
|---|---|---|
| Undangan dibuat | `PENDING` | `PENDING` |
| User menerima | `ACCEPTED` | `ACCEPTED` |
| User menolak | `REJECTED` | `REJECTED` |
| Undangan kedaluwarsa | `EXPIRED` | `EXPIRED` |
| CIO mencabut assignment yang diterima | `REVOKED` | `REVOKED` |

## 5.6 Email Change Rules

- BR-45: Perubahan email meminta konfirmasi password dan OTP yang dikirim ke alamat baru.
- BR-46: Email lama tetap menjadi alamat akun sampai OTP benar; OTP salah atau kedaluwarsa tidak mengubah alamat.
- BR-47: Setelah verifikasi, email baru diganti secara atomik dan email lama menerima notifikasi perubahan.
- BR-48: Sesi login lain dicabut setelah perubahan berhasil; jika pencabutan tidak didukung, User harus login kembali.
- BR-49: Relasi undangan dan organisasi menggunakan `user_id`, bukan alamat email.

---

# 6. THE 30% HARD PROBLEM: HIGH-CONCURRENCY TICKET OVERSELLING

Bagian ini merupakan tantangan rekayasa utama proyek berdasarkan Tema 2 dalam materi Vibe Coding Final Project.

## 6.1 Problem Description

High-Concurrency Ticket Overselling merupakan kondisi ketika banyak pengguna mencoba memperoleh tiket dengan kuota terbatas pada waktu yang hampir bersamaan.

Jika sistem hanya melakukan pemeriksaan kuota tanpa mekanisme transaksi dan locking yang benar, beberapa permintaan dapat membaca sisa kuota yang sama dan semuanya menganggap tiket masih tersedia.

Hal ini dapat menyebabkan jumlah tiket yang diterbitkan melebihi kapasitas event.

## 6.2 Required Extreme Scenario

Skenario wajib:

| Parameter | Nilai |
|---|---:|
| Sisa kuota awal | 5 tiket |
| Jumlah permintaan | 100 mahasiswa |
| Waktu permintaan | Bersamaan |
| Target transaksi berhasil | 5 |
| Target transaksi gagal | 95 |
| Kuota akhir | 0 |
| Overselling | 0 |

## 6.3 Expected System Behavior

1. Seratus permintaan diterima oleh sistem dalam waktu bersamaan.
2. Sistem memproses alokasi kuota menggunakan mekanisme transaksi database yang aman.
3. Sistem memastikan bahwa setiap alokasi tiket dilakukan berdasarkan ketersediaan kuota terbaru.
4. Hanya lima transaksi yang boleh berhasil.
5. Sembilan puluh lima transaksi lainnya harus ditolak dengan respons yang sesuai.
6. Kuota akhir harus bernilai nol.
7. Tidak boleh terdapat tiket tambahan di luar kapasitas event.
8. Tidak boleh terdapat perubahan kuota yang tidak konsisten akibat transaksi gagal.

## 6.4 Required Engineering Solutions

Sistem harus menerapkan:

- Database transaction.
- ACID properties.
- Database locking atau mekanisme concurrency control yang sesuai.
- Validasi kuota secara atomik.
- Rollback untuk transaksi gagal.
- Penanganan race condition.
- Pengujian permintaan secara bersamaan.

Pemilihan teknik locking dan implementasi teknis akan dijelaskan lebih lanjut dalam `ARCHITECTURE.md`.

## 6.5 ACID Requirements

| Property | Requirement |
|---|---|
| Atomicity | Pengurangan kuota dan pencatatan pendaftaran harus berhasil bersama atau dibatalkan bersama. |
| Consistency | Kuota dan jumlah tiket harus selalu memenuhi aturan kapasitas. |
| Isolation | Transaksi bersamaan tidak boleh menyebabkan alokasi kuota melebihi kapasitas. |
| Durability | Data transaksi yang berhasil di-commit harus tersimpan secara permanen. |

## 6.6 Edge Cases

Sistem wajib menangani kondisi berikut:

1. Dua atau lebih mahasiswa melakukan klaim ketika hanya tersisa satu tiket.
2. Seratus mahasiswa melakukan klaim ketika tersisa lima tiket.
3. Pengguna mengirim permintaan pendaftaran berulang kali.
4. Koneksi terputus saat transaksi berlangsung.
5. Transaksi gagal ketika kuota sedang diproses.
6. Pengguna mencoba mendaftar ketika kuota habis.
7. Pengguna mencoba mengakses event yang sudah ditutup.
8. Pembayaran simulasi gagal setelah proses pendaftaran dimulai.
9. Dua petugas melakukan check-in terhadap tiket yang sama secara bersamaan.
10. Pengguna mencoba menggunakan tiket milik event lain.

---

# 7. NON-FUNCTIONAL REQUIREMENTS

## 7.1 Security

- NFR-01: Password harus disimpan menggunakan mekanisme hashing.
- NFR-02: Sistem harus menerapkan otorisasi backend berdasarkan role platform dan relasi konteks organisasi/event; satu role eksklusif tidak cukup sebagai sumber izin.
- NFR-03: Endpoint REST API harus dilindungi sesuai kebutuhan akses.
- NFR-04: Input pengguna harus divalidasi dan disanitasi sesuai konteks.
- NFR-05: Sistem harus melindungi proses perubahan data dari akses yang tidak berwenang.
- NFR-06: Data sensitif tidak boleh ditampilkan kepada pengguna yang tidak memiliki izin.
- NFR-06A: Kode OTP harus disimpan dalam bentuk hash, memiliki masa berlaku, batas percobaan, dan cooldown pengiriman ulang.
- NFR-06B: Respons API publik tidak boleh memuat data pribadi pengguna yang tidak berwenang, termasuk email petugas event.
- NFR-06C: Admin hanya mendapat metadata organisasi minimum dan statistik agregat; akses khusus audit wajib memiliki alasan, ruang lingkup, aktor, waktu, dan catatan akses.
- NFR-06D: Perubahan email tidak boleh mengaktifkan alamat baru sebelum OTP berhasil diverifikasi; OTP dan secret tidak boleh dicatat sebagai plaintext.

## 7.2 Reliability and Data Integrity

- NFR-07: Sistem harus menjaga konsistensi data pada proses pendaftaran.
- NFR-08: Sistem tidak boleh menghasilkan kuota negatif.
- NFR-09: Sistem harus mencegah penerbitan tiket melebihi kapasitas.
- NFR-10: Sistem harus mencegah penggunaan tiket berulang.
- NFR-11: Kegagalan transaksi harus ditangani dengan mekanisme rollback.

## 7.3 Performance

- NFR-12: Sistem harus dapat menangani skenario 100 permintaan pendaftaran secara bersamaan untuk pengujian kuota lima tiket.
- NFR-13: Pengujian concurrency harus membuktikan tidak terjadi overselling.
- NFR-14: Proses validasi kuota harus dilakukan pada sisi backend dan database.

## 7.4 Usability

- NFR-15: Antarmuka harus mudah dipahami oleh mahasiswa dan pengelola event.
- NFR-16: Website harus responsif pada perangkat desktop dan mobile.
- NFR-17: Sistem harus menampilkan pesan keberhasilan dan kegagalan secara jelas.

## 7.5 Maintainability

- NFR-18: Source code harus memiliki struktur yang terorganisasi.
- NFR-19: Penamaan variabel, fungsi, dan komponen harus konsisten.
- NFR-20: Setiap modul harus memiliki tanggung jawab yang jelas.
- NFR-21: Dokumentasi teknis harus tersedia untuk mendukung pengembangan.

---

# 8. USE CASE SPECIFICATION

## 8.1 Main Use Cases

| Actor | Use Case |
|---|---|
| Admin | Login, statistik agregat, review organisasi, keputusan status dan transfer CIO |
| CIO | Mengelola organisasi/event sendiri, peserta, laporan, dan assignment Staff |
| Staff | Menerima undangan, melihat event tugas, mencari peserta, validasi tiket, check-in |
| User | Signup dan verifikasi email, melihat event publik, mengajukan organisasi, mendaftar, melihat data sendiri |

## 8.2 Use Case: Register Event

**Actor:** User

**Preconditions:**
- User telah login dan email terverifikasi.
- Event tersedia.
- Organisasi event berstatus `ACTIVE`.
- Periode pendaftaran masih berlangsung.

**Main Flow:**
1. User memilih event.
2. Sistem menampilkan detail event.
3. User menekan tombol pendaftaran.
4. Sistem memeriksa kelayakan pendaftaran.
5. Sistem memeriksa ketersediaan kuota secara transaksional.
6. Sistem mengalokasikan tiket apabila kuota tersedia.
7. Sistem menyimpan data pendaftaran.
8. Sistem melanjutkan ke proses pembayaran simulasi jika event berbayar.
9. Sistem menerbitkan tiket setelah seluruh persyaratan terpenuhi.
10. Sistem menampilkan hasil pendaftaran.

**Alternative Flow:**
- Jika kuota habis, sistem menolak pendaftaran.
- Jika pengguna telah terdaftar, sistem menolak pendaftaran ganda.
- Jika periode pendaftaran berakhir, sistem menolak pendaftaran.
- Jika transaksi gagal, sistem melakukan rollback.

## 8.3 Use Case: Ticket Check-in

**Actor:** Staff dengan assignment `ACCEPTED`

**Preconditions:**
- Staff telah login dan menerima assignment event.
- Event tersedia.
- Tiket telah diterbitkan.

**Main Flow:**
1. Staff membuka event yang ditugaskan.
2. Staff memindai QR Code.
3. Sistem memeriksa identitas tiket.
4. Sistem memeriksa event yang sesuai.
5. Sistem memeriksa status penggunaan tiket.
6. Sistem mencatat kehadiran.
7. Sistem menampilkan status check-in berhasil.

**Alternative Flow:**
- QR Code tidak valid: sistem menolak tiket.
- Tiket berasal dari event berbeda: sistem menolak tiket.
- Tiket sudah digunakan: sistem menampilkan bahwa tiket telah digunakan.
- Tiket belum memenuhi ketentuan pembayaran: sistem menolak check-in.

---

# 9. DATA REQUIREMENTS

Entitas utama yang dibutuhkan:

| Entity | Description |
|---|---|
| Users | Identitas User dan status verifikasi email |
| User Roles | Role platform; bukan satu-satunya sumber kewenangan |
| Organizations | Organisasi Formal/Komunitas, status, dan CIO utama |
| Organization Applications | Pengajuan User, status keputusan, reviewer, alasan, dan histori |
| CIO Transfer Requests | Permintaan, persetujuan calon CIO, verifikasi, dan histori transfer |
| Event Officers | Assignment Staff per event dan status lifecycle |
| Staff Assignment History | Riwayat perubahan undangan/assignment Staff |
| Notifications | Notifikasi aplikasi untuk undangan Staff |
| Email Change Requests | Verifikasi email baru dan status perubahan |
| Events | Informasi kegiatan |
| Registrations | Data pendaftaran peserta |
| Tickets | Data tiket digital |
| Payments | Data simulasi pembayaran |
| Attendances | Data kehadiran peserta |

Relasi konseptual:

- Satu organisasi dapat memiliki banyak event.
- Satu organisasi memiliki tepat satu CIO utama yang efektif; satu User dapat menjadi CIO pada beberapa organisasi.
- User mengirim pengajuan organisasi; hanya persetujuan Admin yang membuat/menetapkan organisasi kepada CIO.
- Transfer CIO menghubungkan organisasi, CIO lama, calon CIO, dan keputusan Admin.
- Satu event dapat memiliki banyak Staff dengan assignment berstatus; hanya `ACCEPTED` yang memberi akses.
- Satu User dapat memiliki banyak assignment Staff pada event berbeda.
- Satu akun dapat memegang konteks User, CIO, dan Staff secara bersamaan.
- Satu pengguna dapat memiliki banyak pendaftaran.
- Satu event dapat memiliki banyak pendaftaran.
- Satu pendaftaran dapat menghasilkan maksimal satu tiket.
- Satu pendaftaran berbayar dapat memiliki catatan pembayaran.
- Satu tiket dapat memiliki maksimal satu catatan check-in.

Detail atribut, tipe data, foreign key, unique constraints, dan rancangan ERD akan dijelaskan dalam `ARCHITECTURE.md`.

---

# 10. ACCEPTANCE CRITERIA

Sistem dinyatakan memenuhi kebutuhan apabila:

| ID | Acceptance Criteria | Expected Result |
|---|---|---|
| AC-01 | Mahasiswa melakukan registrasi | Akun berhasil dibuat, kode OTP dikirim, dan pengguna belum login |
| AC-01A | Mahasiswa memasukkan OTP valid | Email terverifikasi dan pengguna dapat login |
| AC-01B | OTP salah, kedaluwarsa, atau melebihi batas percobaan | Verifikasi ditolak dan akun tetap belum terverifikasi |
| AC-01C | Akun lama yang dinyatakan terverifikasi login setelah perubahan sistem | Login berhasil tanpa OTP ulang; status record lain tidak diasumsikan tanpa audit database |
| AC-02 | Pengguna login | Sistem memberikan akses berdasarkan role platform dan konteks resource yang diverifikasi backend |
| AC-03 | User mengajukan organisasi | Pengajuan pending; User belum mendapat hak CIO |
| AC-04 | Admin menyetujui organisasi | Organisasi dibuat/diaktifkan dan pengaju menjadi CIO |
| AC-05 | CIO membuat event | Event tersimpan untuk organisasi yang dikelolanya |
| AC-06 | User melihat event | Hanya event publik dari organisasi ACTIVE yang tampil |
| AC-07 | Kuota event habis | Pendaftaran ditolak |
| AC-08 | Pendaftaran berhasil | Tiket diterbitkan sesuai ketentuan |
| AC-09 | Pembayaran simulasi gagal | Tiket berbayar tidak diterbitkan |
| AC-10 | QR Code valid | Tiket dapat diverifikasi |
| AC-11 | QR Code digunakan kembali | Check-in ditolak |
| AC-12 | Admin melihat dashboard | Statistik agregat tampil tanpa daftar peserta atau data check-in individu |
| AC-13 | CIO mengakses organisasi lain | Backend menolak akses |
| AC-14 | Staff membuka event belum diterima/tidak ditugaskan | Backend menolak akses |
| AC-15 | CIO mengundang Staff | Status pending tidak memberi akses; acceptance memberi akses hanya pada event itu |
| AC-16 | CIO mencabut satu assignment | Assignment event lain milik User tetap aktif |
| AC-17 | Registrasi dibatalkan oleh CIO | Kuota dilepas tepat satu kali dan histori payment/tiket dipertahankan |
| AC-18 | Organisasi menjadi INACTIVE/SUSPENDED | Registrasi baru dan publikasi event dibatasi; tiket terkonfirmasi tidak otomatis dihapus |
| AC-19 | User mengubah email | Email lama tetap berlaku sampai OTP email baru diverifikasi |

## 10.1 Critical Acceptance Test: Concurrency

**Test Case:** TC-CON-001

**Scenario:** 100 mahasiswa melakukan klaim tiket secara bersamaan ketika tersisa lima tiket.

**Initial Condition:**
- Kuota awal: 5.
- Data pendaftaran aktif: 0.
- Jumlah pengguna yang mengirim permintaan: 100.

**Execution:**
- Kirim 100 permintaan pendaftaran secara bersamaan menggunakan alat pengujian beban.
- Tunggu hingga seluruh transaksi selesai.
- Periksa hasil respons dan kondisi database.

**Expected Result:**

| Parameter | Expected |
|---|---:|
| Successful registration | 5 |
| Rejected registration | 95 |
| Final remaining quota | 0 |
| Total issued tickets | 5 |
| Overselling | 0 |

Pengujian harus membuktikan bahwa hanya lima transaksi yang berhasil di-commit, tanpa memperhatikan urutan kedatangan permintaan yang bersamaan.

---

# 11. SYSTEM CONSTRAINTS

1. Sistem dikembangkan sebagai aplikasi berbasis web.
2. Backend menggunakan Laravel.
3. Frontend menggunakan Vue.js atau React, dengan pilihan final ditetapkan dalam dokumen arsitektur.
4. Database menggunakan MySQL.
5. Komunikasi frontend dan backend menggunakan REST API.
6. Sistem mengikuti arsitektur 3-Tier.
7. Database harus mendukung transaksi ACID.
8. Sistem harus menggunakan relational database.
9. Pengembangan dilakukan melalui VS Code dengan bantuan AI coding assistant.
10. Source code harus disimpan dalam repository Git.

---

# 12. PROJECT DELIVERABLES

Hasil akhir proyek meliputi:

## 12.1 Application
Aplikasi CampusEvent yang dapat digunakan untuk:
- Mengelola organisasi dan event.
- Mendaftar kegiatan.
- Mengelola kuota tiket.
- Menerbitkan tiket digital.
- Melakukan check-in.
- Melihat laporan.

## 12.2 Source Code
- Source code frontend.
- Source code backend.
- Database migrations dan konfigurasi.
- Dokumentasi instalasi dan penggunaan.

## 12.3 Documentation
Dokumentasi Markdown yang terdiri dari:

- REQUIREMENTS.md
- ARCHITECTURE.md
- RULES.md
- TASKS.md

## 12.4 Final Presentation
Presentasi akhir harus menunjukkan:
- Gambaran sistem.
- Arsitektur aplikasi.
- Fitur utama.
- Implementasi transaksi ACID.
- Demonstrasi pengujian 100 permintaan dengan lima tiket.
- Hasil pengujian dan evaluasi sistem.

---

# 13. REQUIREMENTS PRIORITY

| Priority | Description |
|---|---|
| P0 - Critical | Fitur utama dan Hard Problem wajib berhasil |
| P1 - High | Fitur pendukung utama |
| P2 - Medium | Penyempurnaan dan peningkatan pengalaman pengguna |

Prioritas P0:
- Authentication dan role management.
- Organization dan event management.
- Registration dan quota management.
- ACID transaction dan concurrency control.
- Digital ticket dan QR Code.
- Check-in validation.

Prioritas P1:
- Dashboard.
- Reporting.
- Payment simulation.
- Event filtering dan pencarian.

Prioritas P2:
- Notifikasi.
- Penyempurnaan UI/UX.
- Fitur tambahan yang tidak mengganggu penyelesaian kebutuhan utama.

---

# 14. REQUIREMENTS APPROVAL

Dokumen ini menjadi dasar kebutuhan bisnis dan fungsional CampusEvent.

Setiap implementasi harus mengacu pada requirement yang telah ditetapkan. Jika ditemukan kebutuhan yang belum terpenuhi atau konflik teknis, perubahan harus dievaluasi dan didokumentasikan sebelum diterapkan.

## 14.1 Change Log

| Versi | Bagian | Perubahan | Dasar |
|---|---|---|---|
| 1.1 | §1.4 | Pembatalan mandiri mahasiswa dinyatakan di luar cakupan versi 1 | F-06 |
| 1.1 | §3 | Satu akun dapat memiliki beberapa role dan cakupan akses per penugasan | F-07 |
| 1.1 | §4.5 | Pemetaan status pembayaran `PENDING`, `PAID`, `FAILED` | F-05 |
| 1.1 | §9 | Entitas User Roles dan Event Officers | F-03, F-07 |
| 1.2 | §4.1 | Registrasi wajib verifikasi email OTP dan login hanya untuk akun terverifikasi | F-14 |
| 1.2 | §4.1 | Endpoint verifikasi dan kirim ulang OTP, kebijakan kedaluwarsa/percobaan/cooldown | F-14 |
| 1.2 | §7.1 | OTP disimpan sebagai hash dan data petugas tidak diekspos ke publik | F-14, F-15 |
| 1.3 | §3–§10 | Baseline aktor Admin/User/CIO/Staff, pengajuan organisasi, lifecycle CIO/Staff, status organisasi, batas akses Admin, pembatalan registrasi oleh CIO dengan pengecualian Admin ter-audit, migrasi legacy, dan verifikasi perubahan email | Keputusan produk D-01–D-10 yang disetujui |
| 1.4 | §3–§5 | Klarifikasi identitas pengajuan, histori undangan Staff, registrasi ulang dengan constraint aktif, dan status verifikasi akun legacy | Review dokumentasi Stage 8 |
| 1.5 | §3–§5 | Memperjelas constraint pending identity, re-invite Staff, re-registration dengan histori, dan kebijakan akun lama; keputusan komunitas dengan nama sama dicatat terbuka | Revisi terbatas Stage 8 |
| 1.6 | §3, §9 | Menambahkan hasil audit legacy agregat D-08 tanpa mengubah role/ownership; D-10 migration diterapkan pada database lokal setelah backup dan restore tervalidasi | Final blocker resolution 2026-12-13 |
| 1.7 | §3, §9 | Memperbarui bukti D-08 menjadi inventaris per-record berbasis ID internal; mencatat clean migration replay dan backup/restore terbaru tanpa mengubah data atau keputusan mapping | Final acceptance audit 2026-12-13 |

**Project:** CampusEvent  
**Document:** REQUIREMENTS.md  
**Version:** 1.7
**Status:** Approved Product Scope Baseline; D-10 applied locally; D-08 per-record audit complete but owner approval and production/staging prerequisites remain open

---

*End of Document*
