# Kebijakan Privasi dan Retensi Data CampusEvent

**Dokumen:** Kebijakan Privasi dan Retensi Data  
**Proyek:** CampusEvent — Integrated Campus Event & Ticketing Management System  
**Versi:** 1.0  
**Tanggal dokumen:** 8 Desember 2026  
**Status:** **DRAF** — berdasarkan implementasi yang ada di repository; belum disahkan sebagai kebijakan resmi dan belum boleh digunakan untuk production.

## 1. Tujuan dan Ruang Lingkup

CampusEvent adalah sistem manajemen event kampus yang membantu organisasi kampus mempublikasikan kegiatan, mengelola kuota, menerima pendaftaran mahasiswa, menerbitkan tiket digital, memverifikasi kehadiran melalui QR Code, dan menyajikan laporan. Proyek ini dikembangkan untuk keperluan akademik dan portofolio.

Kebijakan ini menjelaskan data pribadi yang benar-benar diproses oleh implementasi CampusEvent saat ini, tujuan pemrosesan, cara akses dan pengelolaan, langkah keamanan, masa simpan, penghapusan, hak pengguna, serta mekanisme pengajuan permintaan privasi.

Kebijakan ini disusun berdasarkan struktur database, route API, model, service, dan konfigurasi yang tersedia di repository. Kebijakan ini bukan nasihat hukum. Jika CampusEvent dioperasikan secara resmi oleh institusi atau badan hukum, operator wajib meninjau kebijakan ini dan melengkapinya sesuai yurisdiksi yang berlaku.

## 2. Data yang Dikumpulkan

CampusEvent hanya menyediakan field dan alur yang tercantum di bawah ini. Sistem tidak meminta data di luar field tersebut, kecuali pengguna secara sukarela menuliskannya di kolom teks bebas seperti deskripsi event atau catatan peninjauan.

| Kategori | Data yang diproses | Sumber | Tujuan |
|---|---|---|---|
| Akun dan autentikasi | Nama, alamat email, hash password, status verifikasi email, waktu pembuatan dan pembaruan akun | Registrasi mandiri mahasiswa, pembuatan akun oleh administrator, atau seeder Super Admin | Membuat akun, login, verifikasi email, dan otorisasi |
| Role dan keanggotaan | Role pengguna, keanggotaan organisasi, penugasan petugas pada event | Administrator atau pengelola organisasi | Menentukan hak akses dan cakupan data |
| Verifikasi email | Hash kode OTP enam digit, jumlah percobaan, waktu kedaluwarsa, waktu pengiriman | Sistem saat registrasi atau kirim ulang OTP | Memverifikasi kepemilikan alamat email |
| Sesi dan cookie | ID sesi, ID pengguna, alamat IP, user agent, payload sesi, waktu aktivitas terakhir; cookie sesi dan CSRF | Sistem saat pengguna membuka aplikasi dan login | Menjaga sesi autentikasi dan mencegah penyalahgunaan |
| Organisasi | Nama organisasi, jenis, status, dan data keanggotaan | Pengajuan User yang disetujui Admin; pengelola sesuai kewenangan | Mengelola penyelenggara event dan membatasi akses |
| Pengajuan organisasi | Nama/jenis, deskripsi, kategori, nama dan jabatan perwakilan, email atau telepon/kontak, institusi asal, tautan media sosial opsional, status, alasan, aktor, dan waktu keputusan | User yang mengajukan; Super Admin yang meninjau dan memutuskan | Menilai pengajuan, memberi keputusan, serta mempertahankan histori |
| Legacy pengajuan petugas lama | Organisasi tujuan, pengguna, status, peninjau, waktu, dan catatan | Data compatibility historis; bukan onboarding Staff target | Mempertahankan histori tanpa auto-mapping |
| Event | Judul, deskripsi, lokasi, kategori, jadwal pendaftaran dan pelaksanaan, kapasitas, jumlah kuota, harga tiket, status | CIO organisasi atau Super Admin sesuai kewenangan | Mempublikasikan dan mengelola event |
| Pendaftaran | Pengguna, event, status pendaftaran, waktu kedaluwarsa reservasi | Mahasiswa saat mendaftar | Mencatat pendaftaran dan mengalokasikan kuota |
| Pembayaran simulasi | Nominal, status pembayaran, waktu pembayaran | Sistem saat simulasi pembayaran | Mencatat status pembayaran tiruan untuk penerbitan tiket berbayar |
| Tiket | Kode tiket, hash token QR, status tiket | Sistem setelah pendaftaran atau pembayaran simulasi berhasil | Menerbitkan dan memvalidasi tiket digital |
| Kehadiran | Tiket, petugas yang memvalidasi, waktu check-in | Petugas check-in saat memindai QR Code | Mencatat kehadiran dan mencegah check-in ganda |

Data teknis tambahan dapat tercatat pada log aplikasi atau server, seperti waktu permintaan, alamat IP, user agent, kode kesalahan, dan informasi diagnostik. Isi log bergantung pada konfigurasi deployment dan tidak dirancang untuk memuat password, kode OTP mentah, atau token tiket mentah.

### 2.1 Data yang Tidak Dikumpulkan

Berdasarkan implementasi saat ini, CampusEvent tidak:

- menyediakan field untuk NIK, NIM, alamat rumah, tanggal lahir, atau dokumen identitas; nomor telepon/kontak hanya diminta untuk pengajuan organisasi;
- meminta atau menyimpan nomor kartu, CVV, PIN, nomor rekening, atau kredensial dompet digital;
- memproses pembayaran melalui payment gateway atau menangani uang sungguhan;
- menyediakan unggahan foto profil, dokumen, atau lampiran;
- mengakses lokasi perangkat, kontak, kamera selain pemindaian QR Code melalui browser, atau sensor perangkat lain;
- memuat integrasi analitik, periklanan, atau pelacakan pihak ketiga di dalam kode aplikasi.

Jika pengguna memasukkan data pribadi tambahan ke kolom teks bebas, data tersebut dapat tersimpan dan tampil sesuai cakupan akses fitur tersebut. Pengguna diminta tidak memasukkan data sensitif yang tidak diperlukan.

## 3. Tujuan Pemrosesan

Data digunakan untuk:

1. membuat dan mengelola akun, memverifikasi email, serta mengautentikasi pengguna;
2. menentukan role dan membatasi akses sesuai organisasi atau event yang menjadi kewenangan pengguna;
3. mempublikasikan event dan menampilkan informasi event yang telah berstatus `PUBLISHED` kepada publik;
4. memproses pendaftaran, memeriksa kuota, dan mencegah pendaftaran ganda atau overselling;
5. menjalankan simulasi pembayaran dan menerbitkan tiket digital;
6. menghasilkan QR Code, memvalidasi tiket, dan mencatat kehadiran;
7. menyajikan dashboard dan laporan kepada pengguna yang berwenang;
8. menilai pengajuan organisasi, mencatat keputusan Admin, dan mempertahankan histori pengajuan;
9. menjaga keamanan sistem, mencegah penyalahgunaan, dan mendiagnosis kesalahan;
10. memenuhi kebutuhan operasional dan dokumentasi proyek akademik.

Secara operasional, pemrosesan berkaitan dengan persetujuan pengguna saat mendaftar dan kebutuhan layanan. Pernyataan ini bukan penetapan dasar hukum. Kajian formal mengenai dasar hukum, yurisdiksi, dan kewajiban institusional belum dilakukan dan perlu dikonfirmasi sebelum kebijakan ini disahkan atau digunakan untuk production.

## 4. Pembayaran Simulasi

Modul pembayaran CampusEvent adalah simulasi untuk demonstrasi. Sistem hanya menyimpan nominal, status (`PENDING`, `PAID`, atau `FAILED`), dan waktu pembayaran. Sistem tidak terhubung ke payment gateway, tidak memproses uang sungguhan, tidak menyimpan data kartu atau rekening, dan tidak dapat dianggap sebagai bukti transaksi keuangan.

Status `PAID` pada simulasi hanya menentukan apakah tiket berbayar boleh diterbitkan. Jika kelak diintegrasikan dengan penyedia pembayaran nyata, kebijakan ini, alur persetujuan, dan kontrol keamanan harus diperbarui sebelum integrasi diaktifkan.

## 5. Akses dan Pengelolaan Data

Akses data dibatasi berdasarkan role dan kepemilikan data:

| Peran | Cakupan akses |
|---|---|
| Pengunjung publik | Informasi event yang berstatus `PUBLISHED` dan informasi organisasi penyelenggara. Identitas petugas event tidak ditampilkan kepada publik. |
| Mahasiswa | Profil sendiri, riwayat pendaftaran sendiri, pembayaran sendiri, dan tiket sendiri. |
| CIO | Data organisasi dan event yang menjadi kewenangannya, termasuk data peserta dan laporan event tersebut. |
| Staff | Data event yang ditugaskan, validasi tiket, riwayat check-in, dan laporan terbatas pada event dengan assignment/undangan terkini berstatus ACCEPTED. |
| Super Admin | Fungsi platform-level yang diotorisasi. Untuk pengajuan organisasi, hanya metadata pengajuan dan kontak yang disampaikan pemohon untuk kebutuhan review; akses ini tidak memberikan akses ke data peserta, tiket, transaksi, atau check-in. |

Ketentuan akses utama:

- Endpoint yang memerlukan autentikasi dilindungi dengan sesi Sanctum dan middleware role.
- Pengguna hanya dapat membaca pengajuan organisasinya sendiri. Super Admin dapat membaca metadata pengajuan untuk review dan keputusan; keputusan disimpan dengan aktor, waktu, dan alasan.
- CIO tidak dapat mengakses organisasi atau event milik organisasi lain tanpa kewenangan.
- Staff tidak dapat mengubah kuota atau data transaksi pendaftaran.
- Respons API publik tidak memuat identitas atau email petugas event.
- Email peserta pada laporan hanya ditampilkan kepada pengguna yang memiliki kewenangan melihat email peserta untuk event tersebut.
- Pengguna dapat memperbarui nama dan password melalui profil. Perubahan password memerlukan password saat ini. Perubahan email langsung ditolak sampai alur OTP D-10 tersedia; email tidak diganti sebelum verifikasi alamat baru.
- Pembatalan pendaftaran mandiri oleh mahasiswa belum tersedia pada versi ini. Pembatalan dilakukan oleh pengguna berwenang melalui alur administratif.
- Penghapusan akun tidak tersedia sebagai layanan mandiri. Penghapusan dapat dilakukan Super Admin melalui pengelolaan pengguna, dengan batasan integritas data yang dijelaskan pada Bagian 8.

## 6. Keamanan

CampusEvent menerapkan kontrol berikut pada implementasi saat ini:

- password disimpan sebagai hash menggunakan mekanisme hashing bawaan Laravel, bukan teks biasa;
- kode OTP disimpan sebagai hash, memiliki masa berlaku, batas percobaan, dan cooldown pengiriman ulang;
- token QR tiket tidak disimpan sebagai teks biasa; database hanya menyimpan hash token;
- autentikasi SPA menggunakan cookie sesi Sanctum, perlindungan CSRF, regenerasi sesi setelah login, dan invalidasi sesi saat logout;
- otorisasi berbasis role dan policy diterapkan pada endpoint serta data yang diakses;
- endpoint autentikasi, verifikasi OTP, dan pendaftaran memiliki pembatasan laju permintaan;
- alokasi kuota dan penerbitan tiket dijalankan dalam transaksi database dengan penguncian baris untuk menjaga konsistensi.

Keterbatasan yang perlu diketahui:

- belum ada deployment production yang diverifikasi, sehingga konfigurasi HTTPS, cookie aman, trusted proxy, dan manajemen secret harus dipastikan oleh operator;
- belum ada jaminan enkripsi at-rest pada database atau backup di luar konfigurasi infrastruktur yang akan dipakai;
- belum ada autentikasi multifaktor selain verifikasi email melalui OTP;
- belum ada sertifikasi atau audit keamanan independen;
- log, backup, dan akses administratif memerlukan kontrol tambahan yang belum ditetapkan dalam repository.

## 7. Penyimpanan dan Retensi Data

Masa simpan berikut merupakan perilaku yang dapat ditelusuri dari implementasi. Masa simpan yang belum ditetapkan ditandai sebagai hal yang perlu dikonfirmasi.

| Data | Perilaku retensi saat ini | Status |
|---|---|---|
| Kode OTP | Kedaluwarsa setelah 10 menit secara default. Record dihapus setelah verifikasi berhasil atau saat kode kedaluwarsa diperiksa. | Ditetapkan dalam konfigurasi |
| Reservasi pendaftaran | Reservasi berbayar berstatus `PENDING` kedaluwarsa setelah 10 menit. Record pendaftaran tetap disimpan dengan status `EXPIRED`. | Ditetapkan dalam kode |
| Sesi | Sesi kedaluwarsa setelah 120 menit tidak aktif secara default dan diinvalidasi saat logout. Pembersihan record sesi mengikuti mekanisme Laravel. | Ditetapkan dalam konfigurasi |
| Akun, organisasi, pengajuan organisasi, event, pendaftaran, pembayaran, tiket, dan kehadiran | Tidak ada penghapusan otomatis. Histori pengajuan, termasuk keputusan ditolak, tetap disimpan untuk operasional dan integritas sistem. | Masa simpan rinci perlu dikonfirmasi |
| Log aplikasi dan server | Tidak ada masa simpan yang dikonfigurasi di repository. | Perlu dikonfirmasi |
| Backup database | Belum ada prosedur atau masa simpan backup yang ditetapkan di repository. | Perlu dikonfirmasi |
| Data event publik | Ditampilkan selama event tersimpan dan berstatus `PUBLISHED`. | Mengikuti status event |

Sistem tidak memiliki scheduler khusus untuk membersihkan seluruh data pribadi secara berkala. Perintah `ExpireReservations` hanya melepaskan kuota dari reservasi yang kedaluwarsa dan tidak menghapus data pendaftaran.

## 8. Penghapusan Data

Mekanisme penghapusan yang tersedia:

- record OTP dihapus otomatis setelah verifikasi berhasil atau ketika kode kedaluwarsa;
- Super Admin dapat menonaktifkan akun pengguna melalui soft delete, tetapi tidak dapat menonaktifkan akunnya sendiri;
- penonaktifan akun mempertahankan data transaksi dan aktivitas terkait; foreign key membatasi hard-delete ketika akun masih dirujuk oleh histori atau relasi penting;
- event yang sudah memiliki pendaftaran tidak dapat dihapus;
- CIO dapat mengelola anggota organisasi yang menjadi kewenangannya;
- pembatalan pendaftaran dilakukan melalui alur administratif dan tidak menghapus riwayat secara otomatis.

Penghapusan akun atas permintaan pengguna belum tersedia sebagai layanan mandiri. Permintaan dapat diajukan melalui kontak pada Bagian 10. Sebelum menghapus, pengelola akan memverifikasi identitas dan menilai apakah data tertentu perlu dipertahankan untuk integritas transaksi, keamanan, atau kewajiban lain. Jangka waktu pemrosesan dan kebijakan retensi setelah penghapusan belum ditetapkan dan perlu dikonfirmasi. Salinan pada backup, jika kelak dibuat, dapat bertahan sampai siklus rotasi backup yang akan ditetapkan.

## 9. Hak Pengguna

Sejauh berlaku dan tidak dibatasi oleh kewajiban lain, pengguna dapat:

1. meminta informasi tentang data pribadi yang disimpan;
2. meminta pembaruan atau koreksi data yang tidak akurat;
3. meminta penghapusan data;
4. meminta pembatasan atau keberatan terhadap pemrosesan tertentu;
5. meminta salinan data dalam format yang wajar;
6. menarik persetujuan untuk pemrosesan yang didasarkan pada persetujuan;
7. menyampaikan keluhan mengenai penanganan data pribadi.

Permintaan dapat dibatasi oleh kebutuhan keamanan, integritas transaksi, hak pihak lain, atau ketentuan yang berlaku. Mekanisme verifikasi identitas, jangka waktu respons, dan prosedur banding belum ditetapkan dan perlu dikonfirmasi.

## 10. Kontak dan Permintaan Privasi

Permintaan terkait privasi dapat dikirim ke:

**Email:** elsafutri7@gmail.com  
**Subjek:** `[PRIVASI CAMPUSEVENT] <ringkasan permintaan>`

Alamat ini dicantumkan sebagai kanal proyek dalam draf. Persetujuan penggunaannya sebagai kontak resmi masih perlu dikonfirmasi sebelum kebijakan disahkan.

Sertakan nama, alamat email yang terdaftar, dan uraian permintaan. Pengelola dapat meminta informasi tambahan untuk memverifikasi identitas sebelum memproses permintaan.

Saat ini belum ada pejabat pelindungan data (DPO) atau kanal resmi institusi yang ditetapkan. Kontak di atas adalah kanal proyek yang tersedia. Jika CampusEvent dioperasikan oleh institusi, operator wajib menyediakan kontak resmi dan jangka waktu respons yang berlaku.

**Jangka waktu respons:** belum ditetapkan dan perlu dikonfirmasi.

## 11. Perubahan Kebijakan

Kebijakan ini dapat diperbarui ketika fitur, struktur data, atau kebutuhan operasional berubah. Perubahan akan dicatat melalui riwayat Git repository dan pembaruan nomor versi pada dokumen ini. Belum ada kanal notifikasi production yang ditetapkan; mekanisme pemberitahuan kepada pengguna perlu dikonfirmasi sebelum deployment production.

## 12. Hal yang Perlu Dikonfirmasi

Hal-hal berikut belum dapat dipastikan dari repository dan tidak dianggap telah ditetapkan:

1. identitas badan hukum atau operator resmi yang menjadi pengendali data;
2. yurisdiksi dan dasar hukum pemrosesan yang berlaku;
3. masa retensi rinci untuk akun, pendaftaran, pembayaran, tiket, kehadiran, dan data event;
4. masa retensi log aplikasi, log server, dan backup;
5. prosedur serta jangka waktu verifikasi dan respons permintaan privasi;
6. keberadaan dan identitas pejabat pelindungan data (DPO);
7. penyedia hosting, lokasi penyimpanan data, dan penyedia SMTP yang akan dipakai pada production;
8. kebijakan pemberitahuan insiden dan kewajiban pelaporan;
9. mekanisme persetujuan dan pemberitahuan perubahan kebijakan kepada pengguna production.

## 13. Rujukan Implementasi

Dokumen ini mengacu pada komponen berikut:

- migrasi database: `backend/database/migrations/0001_01_01_000000_create_users_table.php`, `2026_11_19_070001` sampai `2026_11_19_070009`, `2026_11_22_000002_create_email_verification_codes_table.php`, `2026_11_22_000003_create_check_in_officer_tables.php`, dan `2026_12_12_150000_create_organization_application_tables.php`;
- model: `backend/app/Models/User.php`, `Registration.php`, `Payment.php`, `Ticket.php`, `Attendance.php`, `Organization.php`, `OrganizationApplication.php`, `OrganizationIdentityKey.php`, `Event.php`, dan `EmailVerificationCode.php`;
- route dan controller: `backend/routes/api.php`, `backend/app/Http/Controllers/Api/V1/`;
- service: `backend/app/Services/EmailVerificationService.php`, `OrganizationApplicationService.php`, `OrganizationIdentityNormalizer.php`, `RegistrationService.php`, `PaymentService.php`, `TicketService.php`, `CheckInService.php`, dan `ReportService.php`;
- konfigurasi: `backend/config/email_verification.php`, `backend/config/session.php`, dan `backend/.env.example`;
- dokumentasi terkait: `docs/REQUIREMENTS.md` (Out of Scope dan Payment Simulation), `docs/ARCHITECTURE.md` (keamanan dan status pembayaran), `docs/RULES.md` (keamanan dan logging), serta `docs/DEPLOYMENT.md` (checklist production).
