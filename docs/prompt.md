# 1 - Baca REQUIREMENTS.md, ARCHITECTURE.md, RULES.md, dan TASKS.md.

Lakukan inspeksi awal terhadap repository CampusEvent yang sedang terbuka.

Periksa:
1. Struktur folder dan file.
2. Framework dan teknologi yang sudah digunakan.
3. Konfigurasi proyek dan dependency.
4. Kondisi Git, branch aktif, dan perubahan yang belum di-commit.
5. File atau konfigurasi yang belum tersedia.

Jangan membuat, mengubah, menghapus, atau menginstal apa pun terlebih dahulu.

Berikan laporan hasil inspeksi, temuan, dan rekomendasi langkah berikutnya. Setelah itu berhenti dan tunggu persetujuan saya.

# 2 - https://github.com/Elfend11/CampusEvent.git

# 3 - Sebelum memulai Task 1.3, lakukan evaluasi seluruh temuan F-01 sampai F-13.

Untuk setiap temuan, jelaskan:
1. Masalah yang ditemukan.
2. Dokumen dan bagian yang berkaitan.
3. Apakah benar merupakan kekurangan dokumentasi atau hanya detail implementasi.
4. Dampaknya terhadap sistem CampusEvent.
5. Rekomendasi solusi paling minimal tanpa mengubah keputusan utama proyek.

Berikan perhatian khusus pada skema database, event gratis, status registrasi dan pembayaran, pembatalan, retry pembayaran, Laravel Sanctum, serta penamaan file dokumentasi.

Jangan mengubah file, membuat migration, menginstal dependency, atau menjalankan implementasi apa pun.

Periksa juga status repository lokal dan jelaskan apakah sudah siap membuat branch.

Berikan laporan lengkap, kemudian berhenti dan tunggu persetujuan saya.

# 4 - Baca kembali seluruh dokumen utama CampusEvent:
- REQUIREMENTS.md
- ARCHITECTURE.md
- RULES.md
- TASKS.md

Gunakan seluruh keputusan F-01 sampai F-13 yang telah disepakati sebagai dasar amendemen dokumentasi.

TUGAS:
1. Buat branch baru bernama `docs/architecture-amendment`. Jangan mengubah branch main secara langsung.
2. Perbarui dokumen yang relevan berdasarkan keputusan F-01 sampai F-13.
3. Pastikan REQUIREMENTS.md, ARCHITECTURE.md, RULES.md, dan TASKS.md konsisten satu sama lain.
4. Pertahankan ketentuan lama yang tidak bertentangan dengan keputusan baru.
5. Jangan mengubah arsitektur atau menambahkan keputusan baru di luar persetujuan pengguna.
6. Jangan membuat atau mengubah file implementasi, migration, model, controller, service, maupun konfigurasi aplikasi.
7. Jangan melakukan instalasi dependency atau upgrade versi perangkat lunak.

KEPUTUSAN YANG HARUS DITERAPKAN:
- F-01: Event memiliki atribut location dan category.
- F-02: Registration memiliki expires_at dan index gabungan status serta expires_at.
- F-03: Tambahkan event_officers dengan relasi event_id dan user_id serta unique constraint pada kombinasi keduanya.
- F-04: Event gratis tidak membuat record pembayaran. Reservasi dan konfirmasi dilakukan secara atomik, sold_count bertambah, reserved_count tidak bertambah, dan tiket langsung dibuat.
- F-05: Event: DRAFT, PUBLISHED, CLOSED, CANCELLED. Registration: PENDING, CONFIRMED, EXPIRED, CANCELLED. Payment: PENDING, PAID, FAILED. Ticket: ACTIVE, USED, VOID. Validasi transisi status wajib dilakukan di backend.
- F-06: Pembatalan mandiri mahasiswa di luar cakupan v1. Pembatalan administratif mengikuti aturan transaksi dan pelepasan kuota, tanpa double release.
- F-07: Satu akun dapat memiliki beberapa role. Admin organisasi hanya mengakses organisasi yang ditugaskan. Petugas check-in hanya mengakses event yang ditugaskan. Hak mahasiswa tetap tersedia. Super Admin memiliki cakupan platform.
- F-08: Satu registration memiliki satu payment record. Retry menggunakan record yang sama selama reservasi aktif, bersifat transactional dan idempotent. Pembayaran yang sudah PAID tidak boleh diproses ulang atau menghasilkan tiket duplikat. Pembayaran setelah reservasi kedaluwarsa harus ditolak.
- F-09: Gunakan Laravel Sanctum dengan Cookie-Based SPA Authentication. Terapkan CSRF protection, session security, dan konfigurasi cookie yang sesuai. Jangan menyimpan token autentikasi di localStorage.
- F-10: PHP 8.3.x sebagai standar lingkungan pengembangan.
- F-11: Verifikasi advisory keamanan Composer 2.9.7 dan versi stabil yang direkomendasikan sebelum memutuskan upgrade.
- F-12: Pertahankan nama REQUIREMENTS.md, ARCHITECTURE.md, RULES.md, dan TASKS.md.
- F-13: Folder kerja utama adalah C:\laragon\www\campusevent. Jangan menghapus folder lama di OneDrive sebelum diverifikasi.

ATURAN KERJA:
- Jangan mengarang detail teknis yang belum disepakati.
- Jika ada konflik antar dokumen, identifikasi dan laporkan. Jangan menyelesaikan konflik dengan membuat keputusan sepihak.
- Pastikan aturan reservasi 10 menit, concurrency control menggunakan MySQL InnoDB, transaksi database, SELECT FOR UPDATE, dan batas overselling tetap dipertahankan.
- Pertahankan target pengujian 100 request bersamaan dengan 5 tiket tersisa: tepat 5 berhasil dan 95 ditolak.
- Jangan melakukan implementasi kode pada tahap ini.

LAPORAN AKHIR:
Tampilkan:
1. Branch yang digunakan.
2. Daftar dokumen yang diubah.
3. Ringkasan perubahan setiap dokumen.
4. Pemeriksaan konsistensi antar dokumen.
5. Konflik atau hal yang masih membutuhkan keputusan pengguna.
6. Status Git dan daftar perubahan.

Jangan commit, merge, atau push ke main. Setelah laporan selesai, BERHENTI dan tunggu persetujuan pengguna.

# 5 - Kita akan mengubah pola kerja menjadi IMPLEMENTATION-FIRST.

Baca dokumen proyek yang sudah tersedia, terutama TASKS.md, RULES.md, ARCHITECTURE.md, dan REQUIREMENTS.md.

KONDISI:
- Branch aktif: docs/architecture-amendment.
- Perubahan amendemen dokumentasi sudah dibuat dan di-stage, belum di-commit.
- Belum ada implementasi aplikasi.
- Gunakan keputusan F-01 sampai F-13 yang sudah disepakati.
- Delapan poin terbuka K-1 sampai K-8 dalam laporan inspeksi tidak boleh membuat seluruh implementasi tertunda. Selesaikan keputusan yang benar-benar diperlukan ketika mencapai fitur terkait.

ATURAN KERJA BARU:
1. Jangan mengulang analisis atau inspeksi yang sudah selesai.
2. Jangan membuat laporan panjang untuk setiap task.
3. Kerjakan TASKS.md secara berurutan.
4. Gunakan pendekatan implementasi langsung: buat kode, jalankan tes, perbaiki error.
5. Jangan berhenti hanya untuk meminta persetujuan setelah setiap task kecil.
6. Jika ada keputusan penting yang benar-benar memengaruhi arsitektur, keamanan, atau struktur database dan belum ditentukan, tanyakan satu pertanyaan singkat sebelum melanjutkan bagian terkait.
7. Untuk keputusan teknis kecil yang sudah tercakup dalam dokumen, gunakan keputusan yang ada tanpa bertanya lagi.
8. Jangan mengubah teknologi atau arsitektur yang sudah disepakati.
9. Jaga seluruh aturan keamanan, transaksi, idempotency, dan concurrency.
10. Perbarui TASKS.md seperlunya sesuai progres aktual.
11. Lakukan commit secara bertahap dengan pesan yang jelas. Jangan merge ke main atau push tanpa persetujuan.
12. Berikan laporan singkat: apa yang selesai, tes yang dijalankan, hasilnya, dan task berikutnya.

MULAI SEKARANG:
Lanjutkan dari kondisi repository saat ini. Selesaikan Task 1.3 — Environment Setup sesuai TASKS.md.

Setelah environment berhasil diverifikasi, langsung lanjut ke task berikutnya yang tidak membutuhkan keputusan pengguna.

Jangan membuat analisis ulang. Fokus menghasilkan aplikasi yang benar-benar berjalan.

Jika seluruh Phase 1 selesai, laporkan hasilnya secara singkat dan lanjutkan sesuai roadmap.

# 6 - Lanjutkan implementasi CampusEvent dari progres repository saat ini.

Baca TASKS.md, periksa progres aktual, lalu langsung kerjakan task berikutnya yang belum selesai.

Gunakan Build agent. Jangan mengulang analisis, jangan membuat laporan panjang, jangan membuat ulang proyek Laravel/frontend/backend, dan jangan mengubah arsitektur yang telah disepakati.

Implementasikan fitur, jalankan pengujian, perbaiki error, dan perbarui TASKS.md sesuai progres.

Jangan commit, push, merge, atau membuat PR. Git saya kelola manual.

Jika tidak ada keputusan penting yang menghalangi, langsung coding sampai task selesai. Laporkan hasil secara singkat dan lanjutkan ke task berikutnya.

# 7 - Lanjutkan pengembangan CampusEvent dari kondisi repository terakhir.

Baca TASKS.md untuk mengetahui task terakhir yang selesai dan task berikutnya yang belum dikerjakan. Periksa kode terkait seperlunya, lalu langsung implementasikan task berikutnya.

ATURAN:
1. Gunakan arsitektur dan ketentuan dalam REQUIREMENTS.md, ARCHITECTURE.md, RULES.md, dan TASKS.md.
2. Jangan mengulang analisis, inspeksi, atau membuat dokumentasi baru yang tidak diperlukan.
3. Jangan membuat ulang proyek Laravel, backend, maupun frontend yang sudah tersedia.
4. Jangan mengubah teknologi atau arsitektur yang telah disepakati.
5. Implementasikan fitur sampai berfungsi, jalankan pengujian, dan perbaiki error.
6. Perbarui TASKS.md berdasarkan pekerjaan yang benar-benar selesai.
7. Jangan mengerjakan task yang sudah selesai atau membuat implementasi duplikat.
8. Jangan commit, push, merge, atau membuat Pull Request. Semua Git dikelola manual oleh saya.
9. Jika ada keputusan penting yang belum ditentukan dan benar-benar menghalangi implementasi, ajukan satu pertanyaan singkat. Selain itu, lanjutkan tanpa meminta persetujuan untuk setiap task kecil.

FOKUS:
- Prioritaskan implementasi kode dan fungsionalitas aplikasi.
- Kerjakan roadmap secara berurutan.
- Jangan berhenti hanya untuk memberikan rekomendasi atau rencana.
- Jangan menghabiskan token untuk laporan panjang.

MULAI SEKARANG:
Identifikasi task berikutnya yang belum selesai, langsung coding, uji hasilnya, perbaiki jika gagal, kemudian lanjutkan pekerjaan sesuai roadmap.

Berikan laporan singkat setelah satu bagian pekerjaan selesai: fitur, file yang berubah, hasil tes, dan task berikutnya.

# 8 - Lakukan FINAL REVIEW terhadap seluruh implementasi CampusEvent setelah Phase 01–11 selesai.

Fokus pada:
1. Periksa apakah seluruh hasil implementasi sesuai REQUIREMENTS.md, ARCHITECTURE.md, RULES.md, dan TASKS.md.
2. Verifikasi hasil pengujian yang sudah dilaporkan. Jangan mengklaim tes berhasil jika tidak dijalankan ulang atau tidak ada bukti hasilnya.
3. Periksa keamanan, RBAC, transaksi, concurrency, idempotency, dan kemungkinan bug kritis.
4. Periksa konfigurasi environment dan pastikan tidak ada file rahasia yang akan masuk Git.
5. Periksa frontend dan backend dapat dijalankan.
6. Periksa dokumentasi dan README sesuai kondisi aplikasi aktual.

Jangan menambahkan fitur baru, mengubah arsitektur, atau melakukan refactoring besar.

Jangan commit, push, merge, atau membuat Pull Request. Git dikelola manual oleh pengguna.

Berikan laporan singkat berisi:
- Temuan kritis dan tingkat risikonya.
- Masalah yang perlu diperbaiki.
- Hasil validasi.
- Status kesiapan aplikasi.

Jika ditemukan masalah, perbaiki hanya masalah yang jelas dan tidak membutuhkan keputusan arsitektur baru. Jika tidak ada masalah kritis, nyatakan siap untuk approval pengguna.

Setelah selesai, berhenti dan tunggu instruksi.

# 9 - Lanjutkan pengembangan CampusEvent dari kondisi repository terbaru.

Konteks:
- Project: Integrated Campus Event & Ticketing Management System.
- Repository: CampusEvent.
- Branch: docs/architecture-amendment.
- Lokasi project: D:\laragon\www\campusevent.
- Phase 01–11 sudah selesai.
- Final Review sudah dilakukan.
- Pull Request menuju main sudah dibuat.
- Backend: Laravel REST API.
- Frontend: Vue.js 3 + Vite.
- Database: MySQL InnoDB.

INSTRUKSI:

1. Baca REQUIREMENTS.md, ARCHITECTURE.md, RULES.md, dan docs/TASKS.md.
2. Periksa implementasi terbaru dan identifikasi pekerjaan yang masih belum selesai, kelemahan teknis, atau peningkatan yang memang diperlukan.
3. Jangan mengulang fitur yang sudah selesai.
4. Prioritaskan peningkatan berdasarkan keamanan, integritas transaksi, stabilitas backend, konsistensi API, dan kualitas frontend.
5. Pilih satu pekerjaan dengan prioritas tertinggi yang dapat langsung diimplementasikan tanpa keputusan tambahan dari user.
6. Implementasikan sampai selesai, termasuk validasi dan penanganan error.
7. Tambahkan atau perbarui automated tests.
8. Jalankan test backend dan frontend yang relevan.
9. Perbaiki seluruh kegagalan yang disebabkan perubahan.
10. Perbarui docs/TASKS.md sesuai hasil implementasi.

BATASAN:
- Jangan mengubah arsitektur utama tanpa alasan kuat.
- Jangan menghapus fitur yang sudah berjalan.
- Jangan menjalankan migrate:fresh atau db:wipe.
- Jangan mengubah atau menghapus data database.
- Jangan melakukan commit, push, merge, atau membuat Pull Request.
- Jangan menghabiskan waktu membuat laporan analisis panjang.

Fokus utama: IMPLEMENTASI, TESTING, DAN PERBAIKAN.

Di akhir, laporkan secara singkat:
- Pekerjaan yang dipilih.
- File yang dibuat/diubah.
- Hasil testing.
- Pekerjaan berikutnya yang masih tersedia.

# 9 - Lakukan AUDIT TAHAP 0 untuk proyek CampusEvent sebelum pengembangan UI/UX dan email OTP dimulai.

Tujuan:
Memastikan kondisi repository, source code, dokumentasi, dan environment saat ini.

Tugas:
1. Periksa `git status`, branch aktif, dan 5 commit terakhir. Jangan melakukan commit, push, merge, checkout, reset, atau menghapus perubahan.
2. Identifikasi apakah ada perubahan lokal yang belum di-commit.
3. Periksa versi Laravel, PHP, Composer, Node.js, npm, Vue, dan dependency frontend.
4. Bandingkan implementasi aktual dengan:
   - REQUIREMENTS.md
   - ARCHITECTURE.md
   - RULES.md
   - TASKS.md
5. Periksa struktur autentikasi, registrasi, login, Sanctum, routing, layout, navigasi, dan CSS responsif.
6. Periksa konfigurasi email tanpa membuka atau menampilkan isi rahasia `.env`.
7. Identifikasi perbedaan antara source code aktual dan dokumentasi.
8. Pastikan apakah source lokal sudah mencakup UI refinement terakhir.

Keputusan pengembangan yang sudah disetujui:
- Redesign menggunakan warna teal.
- Tampilan mahasiswa bergaya aplikasi modern.
- Dashboard admin bergaya SaaS.
- Mendukung mobile dan desktop.
- Gmail SMTP untuk verifikasi email.
- OTP hanya untuk registrasi akun baru.
- Pengunjung boleh melihat event tanpa login.
- Pemesanan tiket wajib login.
- Akun lama tetap bisa login tanpa OTP ulang.
- Registrasi baru harus verifikasi OTP sebelum bisa login.

BATASAN:
- JANGAN mengubah file apa pun.
- JANGAN menjalankan migration.
- JANGAN mengubah database.
- JANGAN menginstal atau menghapus dependency.
- JANGAN melakukan Git operations yang mengubah repository.
- Jangan menampilkan password, API key, token, atau kredensial.

OUTPUT:
Buat laporan ringkas dengan:
A. Kondisi Git.
B. Versi environment.
C. Kondisi frontend dan backend.
D. Kesesuaian dokumentasi dan implementasi.
E. Temuan yang perlu diperbaiki.
F. Bagian yang sudah benar dan tidak perlu diubah.
G. Rekomendasi urutan pengerjaan.

Berikan kesimpulan apakah proyek siap masuk Tahap 1. Jangan mulai implementasi sebelum mendapat persetujuan.

# 10 - TAHAP 1 — SECURITY HARDENING & EMAIL OTP

Kerjakan berdasarkan hasil audit read-only sebelumnya.

Urutan:

1. Perbaiki kebocoran email petugas pada endpoint event publik. Pastikan data sensitif hanya tersedia untuk role yang berwenang.
2. Pindahkan kredensial database hardcoded dari backend/phpunit.xml ke konfigurasi environment lokal/CI. Jangan menampilkan atau mengubah kredensial produksi.
3. Implementasikan email OTP enam digit menggunakan Laravel Mail dan Gmail SMTP.
4. Simpan hash OTP, masa berlaku, batas percobaan, dan resend cooldown.
5. Registrasi akun baru tidak boleh langsung login.
6. Akun baru harus memverifikasi email sebelum bisa login.
7. Akun lama tetap bisa login tanpa OTP ulang. Siapkan strategi backfill email_verified_at yang aman.
8. Buat endpoint register, verify OTP, dan resend OTP sesuai pola API yang sudah ada.
9. Tangani kegagalan pengiriman email tanpa meninggalkan akun dalam kondisi tidak konsisten.
10. Tambahkan pengujian untuk registrasi, OTP valid/salah/kedaluwarsa, resend, rate limit, login akun belum terverifikasi, dan akun lama.

ATURAN:
- Pertahankan Sanctum cookie-based SPA.
- Jangan mengubah sistem transaksi tiket, pembayaran, kuota, QR, dan check-in.
- Jangan menjalankan migrate:fresh atau db:wipe.
- Jangan menghapus data database.
- Jangan mengubah file .env atau menampilkan secret tanpa izin.
- Jangan melakukan commit, push, merge, atau reset.
- Pertahankan perubahan lokal docs/prompt.md.
- Perbarui dokumentasi yang memang terdampak.

Setelah selesai, laporkan file yang berubah, migration baru, hasil pengujian, dan risiko yang masih tersisa. Jangan mulai redesign UI sebelum Tahap 1 diperiksa.

# 11 - Saya ingin melanjutkan pengerjaan CampusEvent yang sebelumnya dikerjakan menggunakan OpenCode di terminal VS Code.

Silakan periksa kondisi source code terbaru secara langsung. Jangan mengulang pekerjaan dari awal.

Lakukan audit progres:
1. Periksa git status dan seluruh perubahan lokal.
2. Identifikasi implementasi Tahap 1 yang sudah selesai dan belum selesai.
3. Periksa file yang telah diubah, migration, konfigurasi, dan test.
4. Jangan menimpa pekerjaan yang sudah ada.
5. Lanjutkan hanya pekerjaan yang belum selesai sesuai rencana Tahap 1 Security Hardening & Email OTP.

Jangan commit, push, reset, menghapus perubahan, atau menjalankan migrate:fresh/db:wipe.

Laporkan kondisi aktual sebelum melanjutkan implementasi.

# 11 - Lanjutkan review Tahap 1 CampusEvent berdasarkan implementasi yang sudah ada.

JANGAN mengulang implementasi OTP dari awal.

Prioritas:
1. Audit mekanisme resend OTP ketika Gmail SMTP gagal. Pastikan cooldown dan rate limit tetap berlaku meskipun pengiriman gagal.
2. Audit konsistensi penyimpanan OTP, expiry, attempt limit, dan idempotency.
3. Audit strategi backfill email_verified_at agar seluruh akun lama tetap dapat login.
4. Periksa migration baru dan statusnya. Jangan menjalankan migration tanpa memastikan dampaknya dan meminta persetujuan.
5. Jalankan test yang relevan menggunakan database test yang benar. Jangan menyentuh database development atau production.
6. Jalankan test autentikasi, registrasi, OTP, resend, event publik, dan keamanan.
7. Jalankan frontend build.
8. Periksa apakah seluruh acceptance criteria Tahap 1 terpenuhi.

PERATURAN:
- Jangan mengulang atau menimpa implementasi yang sudah ada.
- Jangan menjalankan migrate:fresh atau db:wipe.
- Jangan menghapus data.
- Jangan mengubah .env atau menampilkan secret.
- Jangan commit, push, merge, reset, atau membuang perubahan lokal.
- Pertahankan seluruh perubahan yang sudah dibuat.
- Jangan mulai redesign UI.

Jika menemukan masalah, jelaskan dan perbaiki hanya jika aman serta tidak membutuhkan perubahan database yang belum disetujui.

LAPORAN AKHIR:
- Hasil setiap pengujian.
- Temuan dan perbaikan.
- Status migration.
- Status Gmail SMTP.
- Acceptance criteria yang terpenuhi dan belum terpenuhi.
- Kesimpulan apakah Tahap 1 benar-benar siap dinyatakan selesai.

# 12 - Lakukan FINAL PRE-DEPLOYMENT REVIEW Tahap 1 CampusEvent.

Jangan implementasikan fitur baru.

1. Review kedua migration OTP secara mendalam, terutama keamanan backfill email_verified_at untuk akun lama.
2. Periksa apakah migration aman diterapkan pada database yang sudah berisi pengguna, organisasi, event, dan transaksi.
3. Periksa kemungkinan dampak terhadap akun demo, multi-role, dan administrator.
4. Periksa konfigurasi Gmail SMTP dan dokumentasi setup tanpa membuka atau menampilkan secret.
5. Buat panduan konfigurasi Gmail App Password melalui .env.
6. Pastikan pengiriman OTP menggunakan konfigurasi yang sesuai dan tidak mencatat OTP plaintext.
7. Periksa ulang seluruh perubahan Git dan pastikan tidak ada pekerjaan pengguna yang hilang.

BATASAN:
- Jangan jalankan migration.
- Jangan mengubah database.
- Jangan mengubah .env.
- Jangan commit, push, merge, reset, atau menghapus perubahan.
- Jangan mulai redesign UI.

Berikan laporan akhir berisi:
A. Risiko migration.
B. Strategi penerapan aman.
C. Panduan Gmail SMTP.
D. File yang perlu diperbaiki jika ada.
E. Apakah Tahap 1 siap diterapkan ke development.

Jangan menyatakan deployment siap jika masih ada risiko yang belum diselesaikan.

# 13 - Lakukan FINAL PRE-DEPLOYMENT REVIEW Tahap 1 CampusEvent.

Jangan implementasikan fitur baru.

1. Review kedua migration OTP secara mendalam, terutama keamanan backfill email_verified_at untuk akun lama.
2. Periksa apakah migration aman diterapkan pada database yang sudah berisi pengguna, organisasi, event, dan transaksi.
3. Periksa kemungkinan dampak terhadap akun demo, multi-role, dan administrator.
4. Periksa konfigurasi Gmail SMTP dan dokumentasi setup tanpa membuka atau menampilkan secret.
5. Buat panduan konfigurasi Gmail App Password melalui .env.
6. Pastikan pengiriman OTP menggunakan konfigurasi yang sesuai dan tidak mencatat OTP plaintext.
7. Periksa ulang seluruh perubahan Git dan pastikan tidak ada pekerjaan pengguna yang hilang.

BATASAN:
- Jangan jalankan migration.
- Jangan mengubah database.
- Jangan mengubah .env.
- Jangan commit, push, merge, reset, atau menghapus perubahan.
- Jangan mulai redesign UI.

Berikan laporan akhir berisi:
A. Risiko migration.
B. Strategi penerapan aman.
C. Panduan Gmail SMTP.
D. File yang perlu diperbaiki jika ada.
E. Apakah Tahap 1 siap diterapkan ke development.

Jangan menyatakan deployment siap jika masih ada risiko yang belum diselesaikan.

# 14 - Lakukan pengujian Gmail SMTP CampusEvent.

Kondisi:
- Gmail pengirim sudah dikonfigurasi di backend/.env.
- Implementasi EmailVerificationService dan EmailVerificationCode sudah tersedia.
- Jangan mengulang implementasi OTP.

Tugas:
1. Periksa konfigurasi mail yang dibaca Laravel tanpa menampilkan MAIL_PASSWORD.
2. Pastikan MAIL_MAILER=smtp, host smtp.gmail.com, port 587, dan alamat pengirim sesuai konfigurasi.
3. Buat pengujian pengiriman email nyata menggunakan Mailable yang sudah tersedia.
4. Kirim satu email tes ke alamat Gmail milik developer yang sudah dikonfirmasi secara lokal. Jangan menebak alamat penerima.
5. Jangan menampilkan App Password atau OTP dalam terminal, log, maupun laporan.
6. Jangan membuat akun pengguna atau mengubah database.
7. Jangan menjalankan migration.
8. Jangan commit atau push.

Jika alamat penerima belum tersedia, tanyakan sebelum mengirim.

Laporkan apakah koneksi dan pengiriman SMTP berhasil.

# 15 - Lakukan investigasi masalah registrasi akun baru CampusEvent.

Masalah:

Pengiriman email OTP melalui Gmail SMTP sudah berhasil diuji secara manual menggunakan Mailable App\Mail\EmailVerificationCode.

Namun, saat pengguna mengisi formulir registrasi dan menekan tombol Daftar, frontend menampilkan pesan: "Tidak dapat membuat akun. Periksa koneksi ke server."

Registrasi seharusnya membuat akun pending/unverified, mengirim OTP, lalu mengarahkan pengguna ke halaman verifikasi OTP.

Tugas investigasi:

Periksa alur registrasi frontend hingga backend.

Periksa endpoint dan route registrasi yang dipanggil.

Periksa respons HTTP dari request registrasi dan error di browser Network/Console jika tersedia.

Periksa backend/storage/logs/laravel.log untuk error terbaru.

Periksa validasi request, database, konfigurasi autentikasi, dan pemanggilan EmailVerificationService.

Tentukan penyebab utama kegagalan berdasarkan bukti, bukan asumsi.

Jelaskan apakah kegagalan terjadi sebelum atau sesudah proses pengiriman OTP.

Batasan:

Jangan mengubah kode atau konfigurasi.

Jangan menjalankan migration.

Jangan mengubah atau menghapus data database.

Jangan menampilkan MAIL_PASSWORD, OTP, atau informasi rahasia.

Jangan commit atau push.

Laporkan: penyebab utama, file dan baris terkait, bukti error, serta rekomendasi perbaikan.

# 16 - Tinjau kedua migration OTP yang masih Pending pada database `campusevent`.

Fokus:
1. Periksa dampak migration backfill `email_verified_at` terhadap seluruh akun yang sudah ada, khususnya akun yang belum terverifikasi.
2. Periksa apakah migration aman dijalankan pada database development yang sudah berisi data.
3. Periksa kemungkinan akun pending yang seharusnya belum terverifikasi justru ditandai verified.
4. Susun urutan penerapan migration yang aman.
5. Jika diperlukan perubahan migration, tampilkan usulan perubahan terlebih dahulu.

Batasan:
- Jangan menjalankan migration.
- Jangan mengubah database atau data.
- Jangan mengubah kode.
- Jangan menghapus akun.
- Jangan commit atau push.

Berikan rekomendasi dan tunggu persetujuan sebelum melakukan tindakan.

# 17 - KOREKSI KEPUTUSAN PRODUK CAMPUS EVENT:

Kita hanya membutuhkan DUA jenis akun:

1. **Mahasiswa**
   - Registrasi mandiri melalui halaman registrasi.
   - Role STUDENT.
   - Wajib verifikasi email OTP sebelum dapat login.

2. **Admin Pengelola CampusEvent**
   - Dibuat khusus melalui seeder yang idempotent.
   - Role SUPER_ADMIN.
   - Email langsung verified.
   - Tidak dibuat melalui registrasi publik.

Ketentuan:
- Gunakan satu halaman login untuk kedua jenis akun.
- Setelah login, arahkan mahasiswa ke dashboard mahasiswa dan admin ke dashboard pengelola.
- Tidak ada akun demo dengan dua role.
- Tidak ada registrasi publik untuk role administrator.
- Hapus seluruh 5 akun lama pada database development setelah backup dan pemeriksaan foreign key.
- Pertahankan organisasi, event, dan data non-akun yang tidak perlu dihapus.
- Jangan gunakan migrate:fresh atau db:wipe.
- Perbaiki strategi migration backfill agar tidak otomatis memverifikasi mahasiswa yang belum melakukan OTP.
- Pastikan tabel OTP tersedia sebelum registrasi publik diaktifkan.

Jangan commit atau push. Laporkan rencana dan perubahan, serta hentikan penghapusan jika berisiko menghapus data penting.

# 18 - Sebelum melakukan perubahan, buat backup database `campusevent` dan pastikan backup dapat diverifikasi.

Klasifikasikan seluruh 5 akun lama berdasarkan ID dan role. Hapus akun beserta data yang memang terkait setelah memastikan foreign key dan dampaknya. Pertahankan organisasi, event, serta data non-akun yang tidak perlu dihapus.

Buat satu akun SUPER_ADMIN khusus melalui seeder yang idempotent. Kredensial harus dikonfigurasi secara aman melalui environment lokal, bukan ditulis sebagai password plaintext di repository.

Mahasiswa tetap mendaftar sendiri dan wajib verifikasi OTP.

PENTING:
- Tahap ini hanya untuk pemeriksaan dan persiapan rencana.
- Jangan menghapus akun.
- Jangan menjalankan migration.
- Jangan mengubah database atau kode.
- Laporkan rencana backup, klasifikasi akun, strategi penghapusan, dan pembuatan akun admin.
- Tunggu persetujuan eksplisit sebelum menerapkan perubahan.

# 19 - Saya menyetujui penghapusan seluruh 5 akun lama pada database development `campusevent`, termasuk registrasi CONFIRMED dan tiket milik akun ID 8.

Silakan lanjutkan implementasi dengan urutan berikut:

1. Pastikan backup yang sudah dibuat disalin ke lokasi permanen, misalnya `D:\Backup-CampusEvent`, lalu verifikasi ukuran, hash, dan kelengkapan SQL. Jika backup tidak dapat diverifikasi, HENTIKAN proses.
2. Hapus kelima akun lama beserta relasi dan data turunannya yang memang terkait akun tersebut.
3. Pertahankan organisasi, event, dan data non-akun lainnya.
4. Ubah `DatabaseSeeder` agar membuat satu akun SUPER_ADMIN yang idempotent dan langsung terverifikasi. Kredensial wajib berasal dari environment lokal, bukan plaintext di repository.
5. Pastikan registrasi publik hanya membuat role STUDENT.
6. Ubah migration backfill agar tidak otomatis memverifikasi mahasiswa.
7. Pastikan migration tabel OTP tersedia dan urutan penerapannya aman.
8. Pastikan satu halaman login mengarahkan SUPER_ADMIN ke dashboard pengelola dan STUDENT ke dashboard mahasiswa.
9. Jalankan pengujian backend dan frontend yang relevan.

BATASAN:
- Jangan gunakan migrate:fresh, db:wipe, atau menghapus database.
- Jangan menghapus organisasi maupun event.
- Jangan mengubah business logic transaksi dan concurrency di luar kebutuhan.
- Jangan menampilkan password, OTP, atau secret.
- Jangan commit atau push.
- Jangan menjalankan migration sebelum backup terverifikasi dan dampaknya diperiksa.
- Jika ada kegagalan atau risiko penghapusan data di luar cakupan, hentikan proses dan laporkan.

Setelah selesai, laporkan jumlah akun tersisa, role akun admin baru, data organisasi/event yang dipertahankan, status migration, hasil pengujian, serta file yang berubah.

# 20 - # CampusEvent — UI/UX Refinement Phase 1: Frontend Audit

Kita akan memulai tahap UI/UX Refinement CampusEvent.

## Project Context
CampusEvent adalah Integrated Campus Event & Ticketing Management System.

Stack:
- Frontend: Vue 3, Vite, Composition API, Pinia, Axios
- Backend: Laravel REST API
- Database: MySQL

Design direction yang telah disepakati:
- Modern, clean, premium, student-friendly
- Student interface: modern event discovery platform
- Admin interface: SaaS dashboard
- Primary teal: #0F766E
- Primary dark: #115E59
- Background: #F8FAFC
- Surface: #FFFFFF
- Text: #0F172A
- Muted: #64748B
- Border: #E2E8F0
- Accent: #14B8A6

Responsive targets:
- 360px
- 390px
- 768px
- 1366px
- 1440px

## Tugas Fase Ini: AUDIT SAJA

Jangan mengubah, membuat, menghapus, atau memindahkan file.

Audit frontend CampusEvent saat ini dan laporkan:

1. Struktur frontend dan routing.
2. Layout dan halaman yang sudah tersedia.
3. Kondisi homepage mahasiswa.
4. Kondisi halaman event discovery dan event detail.
5. Kondisi My Tickets dan profile.
6. Kondisi dashboard Super Admin.
7. Kondisi navigasi admin dan student.
8. Kondisi responsive design.
9. Kondisi UI components yang reusable.
10. Konsistensi design system dan warna.
11. Loading, error, empty state, dan feedback UI.
12. Accessibility dasar.
13. Halaman atau fitur yang belum tersedia.
14. Masalah UI/UX yang ditemukan berdasarkan source code.

## Aturan Penting

- Jangan mengubah business logic.
- Jangan mengubah backend, API, database, migration, auth, reservation, payment, ticket, QR, atau concurrency.
- Jangan mengubah file apa pun pada tahap audit.
- Jangan commit, push, merge, atau checkout branch.
- Jangan mengarang hasil audit. Semua temuan harus berdasarkan source code yang diperiksa.
- Pertahankan perubahan existing dan jangan menghapus pekerjaan sebelumnya.

## Output

Buat laporan audit terstruktur:

A. Current UI Inventory
B. UI/UX Issues
C. Responsive Issues
D. Missing UI Features
E. Recommended Refinement Order
F. Proposed Phase Breakdown

Setelah laporan selesai, berhenti dan tunggu persetujuan sebelum implementasi.

Fase berikutnya akan dimulai dari Student Homepage dan Event Discovery.

# 21 - # CampusEvent — Phase 2: UI/UX Transformation (Design Foundation & Student Homepage)

## Context

CampusEvent is an Integrated Campus Event & Ticketing Management System built with Vue 3, Vite, Pinia, Axios, Laravel REST API, and MySQL.

The application already has its core business functionality, including authentication, email OTP verification, event discovery, event registration, payment simulation, digital tickets, QR validation, check-in, organization management, and reporting.

A frontend audit has already been completed. The current frontend is functional but visually immature. It lacks a cohesive design system, a dedicated student experience, a proper responsive navigation system, reusable UI components, and a polished visual identity.

This phase is a serious UI/UX transformation, not a minor styling update.

---

## 1. Design Direction

Use the attached UI/UX reference image as a benchmark for visual quality, composition, refinement, spacing, hierarchy, usability, and overall design feel.

The reference is NOT a template to copy literally.

Do not blindly reproduce its layout, structure, or individual components. Understand the design principles behind it and apply them creatively to CampusEvent.

CampusEvent must have its own identity as a modern campus event discovery and ticketing platform.

The desired result should feel like a polished, contemporary, premium digital product rather than a typical student project website.

### Design qualities:

- Modern, clean, sophisticated, and visually engaging.
- Strong visual hierarchy and deliberate composition.
- Thoughtful spacing and typography.
- Visually distinctive sections rather than repetitive generic cards.
- Balanced use of color, whitespace, imagery, typography, and shapes.
- Subtle and meaningful interactions.
- Responsive layouts designed for mobile, tablet, and desktop.
- Intuitive and accessible user experience.
- Consistent visual language across all components.
- Professional UI without unnecessary complexity.
- Creative design decisions appropriate to the product.

Do not use generic dashboard templates or blindly generate repetitive card-grid layouts.

Do not make every section look identical.

The design should feel intentionally designed.

---

## 2. CampusEvent Visual Identity

Use the previously agreed color direction as the foundation.

- Primary: #0F766E
- Primary Dark: #115E59
- Accent: #14B8A6
- Background: #F8FAFC
- Surface: #FFFFFF
- Text: #0F172A
- Muted: #64748B
- Border: #E2E8F0

You may introduce carefully selected complementary colors for event categories, illustrations, status indicators, and decorative elements, provided they remain harmonious with the core brand.

Do not let the interface revert to the previous blue-based design.

Create a cohesive design system with:

- Color tokens.
- Typography scale.
- Spacing scale.
- Border radius scale.
- Shadow system.
- Button variants.
- Input and form styling.
- Status badges.
- Responsive rules.
- Interaction states.
- Focus states.

Load and use a suitable font properly. Inter is acceptable, but you may choose an equally appropriate font if it improves the design.

---

## 3. Scope of This Phase

Implement Phase 2 only.

### A. Design Foundation

Create the foundational design system and establish consistent visual styling across the components and pages involved in this phase.

Implement:

- Design tokens.
- Typography system.
- Spacing and layout rules.
- Button system.
- Card primitives where appropriate.
- Badge primitives.
- Input primitives.
- Loading skeletons.
- Empty states.
- Error states.
- Reusable UI components.
- Accessible focus states.
- Consistent interaction feedback.

Avoid creating unnecessary components just for abstraction. Components should be reusable, maintainable, and practical.

### B. Student Layout

Create a dedicated Student Layout and a proper student-facing navigation experience.

The student interface must be distinct from administrative interfaces.

Design the navigation based on usability and visual quality. You are free to determine the appropriate arrangement of navigation elements, including desktop navigation and mobile navigation.

The navigation must be responsive and usable on small screens.

Do not simply shrink desktop navigation to fit mobile.

### C. Student Homepage

Replace the current health-check homepage with an actual student-oriented event discovery homepage.

The homepage must serve as the primary entry point for students discovering campus events.

Design the page creatively and thoughtfully.

Consider appropriate elements such as:

- A compelling hero section.
- Clear value proposition.
- Search and discovery.
- Event categories.
- Featured events.
- Upcoming events.
- Free events.
- Relevant event highlights.
- Meaningful calls to action.
- Appropriate contextual content.
- A coherent flow from discovery to event detail.

These are design possibilities, not a rigid mandatory layout.

You are encouraged to make design decisions based on the available data, the product context, and visual composition.

Use existing event data from the backend where appropriate.

Do not fabricate event data and present it as real data.

If a visual section requires data that is unavailable, design a graceful fallback.

The current health-check functionality must not remain the centerpiece of the student homepage. Relocate it to an appropriate development or diagnostic location if necessary, without disrupting its existing functionality.

### D. Homepage Components

Build reusable components required for the homepage and its design foundation.

Components should be implemented according to actual needs rather than creating an unnecessarily large component library.

### E. Responsive Design

The implementation must be designed and verified against the following viewport widths:

- 360px
- 390px
- 768px
- 1366px
- 1440px

Ensure:

- No unintended horizontal overflow.
- No overlapping elements.
- No broken navigation.
- Proper typography scaling.
- Appropriate spacing.
- Appropriate component resizing.
- Proper mobile interaction.
- Comfortable touch targets.
- Responsive event presentation.
- Responsive navigation.

Mobile must feel like a deliberately designed experience, not an afterthought.

---

## 4. Technical Constraints

The existing application architecture and business logic must remain intact.

Do not modify:

- Backend business logic.
- Database schema.
- Migrations.
- Authentication logic.
- Email OTP logic.
- Sanctum authentication flow.
- API contracts.
- Registration transaction logic.
- Reservation quota logic.
- Payment confirmation logic.
- Reservation expiration logic.
- QR token generation.
- Ticket validation logic.
- Check-in logic.
- Concurrency controls.
- Existing backend services.

Do not introduce backend changes to support visual improvements in this phase.

Use existing API endpoints and data structures.

If a feature cannot be implemented with the existing API contract, do not invent a backend solution. Gracefully handle the limitation and document it.

Do not replace the application architecture.

Do not introduce a new UI framework or major dependency without a clear justification.

Prefer lightweight, maintainable implementations.

---

## 5. Implementation Rules

- Inspect the existing code before modifying it.
- Respect the existing Vue 3 Composition API and project conventions.
- Preserve existing functionality.
- Do not unnecessarily rewrite unrelated pages.
- Do not remove existing features.
- Do not alter unrelated files.
- Preserve pre-existing working tree changes.
- Do not reset, discard, overwrite, or revert existing user changes.
- Do not perform database destructive operations.
- Do not create migrations.
- Do not commit or push.
- Do not merge branches.
- Do not change branches.
- Do not modify backend files.

The implementation should be clean, maintainable, and production-minded.

Avoid:

- Excessive CSS duplication.
- Giant monolithic components.
- Unnecessary abstractions.
- Generic placeholder UI.
- Hardcoded fake statistics.
- Fake event content presented as real data.
- Excessive animation.
- Inaccessible interactions.
- Default browser styling.
- Arbitrary inconsistent spacing.
- Repetitive card layouts.
- Unnecessary dependencies.

---

## 6. Quality Expectations

This is a UI/UX redesign. Do not treat it as a color replacement task.

The result must demonstrate a meaningful improvement in:

- Visual identity.
- Design hierarchy.
- Layout composition.
- Navigation.
- Usability.
- Responsive behavior.
- Consistency.
- Accessibility.
- Interaction feedback.
- Component quality.

The homepage should feel like a real campus event platform that students would genuinely want to use.

Use creative judgment. Do not constrain yourself to a predetermined wireframe if a better design solution is possible.

The reference image should influence the overall level of polish, not limit your creativity.

---

## 7. Definition of Done

Phase 2 is complete when:

1. A cohesive CampusEvent design foundation has been implemented.
2. The agreed teal brand identity is applied consistently in the areas touched by this phase.
3. The student interface has a dedicated responsive layout.
4. The homepage has been transformed into an actual event discovery experience.
5. The homepage uses existing backend data appropriately.
6. Reusable components have been implemented where useful.
7. The health-check functionality is no longer the primary homepage content.
8. Responsive behavior has been verified at 360, 390, 768, 1366, and 1440px.
9. No unintended horizontal overflow exists at the tested breakpoints.
10. Existing authentication and route behavior remain intact.
11. Existing business logic and API contracts remain unchanged.
12. Loading, error, and empty states are handled appropriately.
13. The implementation does not introduce unnecessary dependencies or unrelated modifications.
14. Existing user changes remain untouched.

---

## 8. Final Report

After implementation, provide a concise but detailed report containing:

A. Files modified and created.

B. Design system implemented.

C. Student layout changes.

D. Homepage design and implemented sections.

E. Reusable components created.

F. Responsive behavior and tested breakpoints.

G. Functional features preserved.

H. Tests, build, or verification results.

I. Any limitations or incomplete items.

J. Any recommendations for Phase 3.

Do not proceed to Phase 3.

Stop after Phase 2 is complete and wait for approval.

# 22 - # CampusEvent — Handover Verification & Phase 2 UI/UX Implementation

We are continuing the CampusEvent project after OpenCode completed a frontend audit but ran out of usage limits.

You are taking over the work from OpenCode. Do NOT assume that its audit was fully implemented. First, inspect and verify what OpenCode actually did, then continue the approved work.

## 1. Project Context

Project: CampusEvent — Integrated Campus Event & Ticketing Management System.

Stack:
- Vue 3 Composition API
- Vite
- Pinia
- Vue Router
- Axios
- Laravel REST API
- MySQL
- Sanctum authentication

The frontend audit completed by OpenCode identified the application as functional but lacking a mature UI/UX design.

The audit covered:
- Frontend architecture and file structure.
- Routes and navigation.
- Student experience.
- Admin experience.
- Design system.
- Responsive behavior.
- Accessibility.
- UI feedback.
- Missing frontend features.
- Recommended refinement phases.

The audit proposed Phase 2 as:

1. Design foundation.
2. Teal design tokens and typography.
3. Student layout and responsive navigation.
4. Student homepage redesign.
5. Event discovery-oriented homepage using existing GET /events data.
6. Reusable homepage components.
7. Move health-check functionality away from the homepage.
8. Responsive verification.

The audit explicitly stopped before implementation.

## 2. First: Verify the Previous OpenCode Work

Before modifying anything, inspect the current project state.

Inspect:

- Current Git branch.
- git status.
- git diff.
- Existing uncommitted changes.
- Existing commits relevant to the previous work.
- The frontend source structure.
- The audit report, if saved inside the project.
- docs/prompt.md and relevant project documentation, if applicable.
- The current HomeView.vue.
- DefaultLayout.vue.
- App.vue.
- Router configuration.
- Global CSS.
- Existing reusable components.
- Relevant API service and event data structure.
- Existing frontend package dependencies.

The previous OpenCode audit reported the following findings. Verify these against the actual source rather than blindly trusting them:

- Homepage is primarily a health-check page.
- Primary colors still use blue.
- No cohesive design system exists.
- Student and admin use the same layout.
- Responsive navigation is insufficient.
- Reusable components are minimal.
- Event discovery is visually basic.
- Loading, error, and empty states need improvement.
- There is no proper student event discovery homepage.

Do not repeat the entire audit unnecessarily. Use the audit as a starting point and verify only what is necessary for the handover.

### Handover report

Before implementation, briefly report:

A. Current branch and Git status.

B. Previous OpenCode work verified.

C. Existing changes that must be preserved.

D. Whether Phase 2 can safely proceed.

Do not reset, discard, revert, overwrite, or clean existing changes.

Once verification is complete, proceed to Phase 2 implementation unless a serious conflict, missing prerequisite, or risk requires my approval first.

## 3. Design Direction

CampusEvent needs a serious UI/UX transformation.

Use the previously provided UI/UX reference image as a benchmark for the quality, polish, composition, hierarchy, spacing, usability, and overall feel.

The reference is NOT a template to copy.

Do not blindly replicate its layout or components.

Instead, use its visual quality as inspiration and create a distinctive design identity appropriate for CampusEvent.

Desired qualities:

- Modern.
- Clean.
- Premium.
- Creative.
- Professional.
- Intuitive.
- Visually engaging.
- Responsive.
- Accessible.
- Carefully composed.
- Consistent.

Avoid generic template designs and repetitive card layouts.

The interface should look intentionally designed rather than assembled from default components.

Use your own design judgment.

## 4. CampusEvent Design Foundation

Use this previously agreed color palette:

- Primary: #0F766E
- Primary Dark: #115E59
- Accent: #14B8A6
- Background: #F8FAFC
- Surface: #FFFFFF
- Text: #0F172A
- Muted: #64748B
- Border: #E2E8F0

Create a cohesive design foundation including:

- Color tokens.
- Typography.
- Spacing.
- Radius.
- Shadows.
- Responsive rules.
- Button styles.
- Input styles.
- Status badge styles.
- Focus states.
- Interaction feedback.

You may introduce complementary colors where appropriate, especially for event categories, visual accents, and status indicators, without compromising the core brand.

Do not revert to the previous blue-based identity.

## 5. Phase 2 Implementation

### A. Design Foundation

Implement a practical, maintainable design system.

Create reusable UI components where they genuinely improve consistency and maintainability.

Examples may include:

- Buttons.
- Form fields.
- Cards.
- Badges.
- Skeletons.
- Empty states.
- Alerts.
- Page headings.

Do not overengineer the component library.

### B. Student Layout

Create a dedicated student-facing layout.

Design a navigation system that is appropriate for the product, including desktop and mobile experiences.

You have creative freedom to determine the best navigation arrangement.

Mobile navigation must be deliberately designed for mobile usability.

Do not merely shrink desktop navigation.

### C. Student Homepage

Transform the existing homepage into a real event discovery experience.

The homepage should make students immediately understand CampusEvent and discover events easily.

You may creatively design sections such as:

- Hero.
- Event search.
- Event categories.
- Featured events.
- Upcoming events.
- Free events.
- Event highlights.
- Discovery sections.
- Calls to action.

These are suggestions, not a rigid layout.

Use real data from the existing API wherever possible.

Do not fabricate statistics, event data, or real platform information.

Gracefully handle missing data.

The current health-check functionality must not remain the primary homepage experience. Move it to an appropriate diagnostic or development area if necessary without breaking it.

### D. Responsive Implementation

Design and verify the implementation at:

- 360px.
- 390px.
- 768px.
- 1366px.
- 1440px.

Ensure:

- No unintended horizontal overflow.
- No overlapping content.
- No broken navigation.
- Appropriate typography scaling.
- Appropriate spacing.
- Responsive layout composition.
- Comfortable touch targets.
- Proper mobile navigation.

Mobile must feel like a dedicated experience.

## 6. Technical Guardrails

This is a frontend UI/UX task.

DO NOT modify:

- Backend business logic.
- Database schema.
- Migrations.
- Authentication logic.
- OTP verification logic.
- Sanctum authentication flow.
- API contracts.
- Reservation transaction logic.
- Quota logic.
- Payment confirmation.
- Expiration logic.
- QR generation.
- Ticket validation.
- Check-in logic.
- Concurrency control.
- Backend services.

Use the existing API and data contracts.

Do not introduce backend changes to solve frontend design problems.

Do not replace the project architecture.

Do not introduce unnecessary dependencies.

Preserve existing user changes and work.

Do not:

- Reset the repository.
- Discard existing changes.
- Overwrite unrelated files.
- Commit.
- Push.
- Merge.
- Change branches.
- Perform destructive database operations.
- Create migrations.

## 7. Implementation Quality

Do not treat this as a simple color replacement.

The result should represent a substantial visual improvement.

Prioritize:

- Visual hierarchy.
- Layout composition.
- Design consistency.
- User experience.
- Navigation.
- Responsive design.
- Accessibility.
- Interaction feedback.
- Maintainability.

Use appropriate loading, empty, and error states.

Avoid unnecessary animations and excessive decorative elements.

Avoid giant monolithic Vue components.

Avoid duplicated CSS patterns.

Avoid fake content presented as real information.

## 8. Verification

After implementation:

- Run the frontend build.
- Verify routes and existing functionality relevant to the changes.
- Verify responsive layouts at the requested viewport widths if browser tools are available.
- Identify any potential regressions.
- Verify that backend files were not modified.
- Verify that business logic was not altered.
- Verify that existing user changes were preserved.

If browser verification is unavailable, clearly distinguish source-level verification from actual browser testing.

## 9. Final Report

Report:

A. Handover verification.

B. Files modified and created.

C. Design system implemented.

D. Student layout and navigation changes.

E. Homepage sections and design.

F. Reusable components.

G. Responsive verification.

H. Build and test results.

I. Functional behavior preserved.

J. Remaining limitations.

K. Recommended next phase.

Stop after Phase 2. Do not begin Phase 3 without approval.

Work carefully and prioritize a polished, cohesive, maintainable implementation.

# 23 - CampusEvent — Authentication Regression Diagnosis

After the recent Phase 2 UI/UX implementation, I am experiencing authentication problems.

Symptoms:

Registration fails and displays: "Tidak dapat membuat akun. Periksa koneksi ke server."

I also cannot log in using an existing account.

These issues appeared while continuing frontend work.

I suspect a possible frontend/backend connectivity issue, API configuration issue, or regression, but do not assume the cause.

Task: Diagnose First, Do Not Fix Yet

Investigate the registration and login failures.

Inspect:

Frontend API configuration in frontend/src/services/api.js.

Axios configuration, baseURL, cookies, credentials, and Sanctum-related configuration.

Vite proxy configuration.

Laravel backend availability.

Laravel routes related to:

Registration.

Login.

OTP verification.

User authentication.

Logout.

Frontend LoginView and RegisterView.

Authentication store (Pinia).

Router guards and authentication initialization.

Console errors and network request behavior if browser tools are available.

Laravel logs for relevant errors.

Whether the recent Phase 2 changes accidentally modified any authentication-related files.

Whether authentication failures are caused by frontend connectivity, backend server state, API configuration, session/cookie configuration, or actual authentication logic.

Diagnostic Requirements

Determine:

Whether the frontend can reach Laravel.

Whether the API requests are being sent to the correct endpoint.

Whether requests are failing before reaching Laravel.

HTTP status codes for failed requests.

Whether the backend logs show corresponding requests.

Whether login and registration requests are malformed.

Whether session cookies or CSRF handling are involved.

Whether any authentication-related files were modified during recent UI work.

Do not expose, print, or request secret credentials.

Strict Guardrails

DO NOT modify any files yet.

DO NOT modify authentication logic.

DO NOT modify OTP logic.

DO NOT modify Sanctum configuration.

DO NOT modify API contracts.

DO NOT modify database schema.

DO NOT run migrations.

DO NOT reset the database.

DO NOT delete accounts.

DO NOT reset, discard, or overwrite existing changes.

DO NOT commit or push.

Final Report

Report:

A. Root cause, if established.

B. Evidence supporting the diagnosis.

C. Failed request endpoint and status code, if available.

D. Relevant backend log findings.

E. Files potentially responsible.

F. Recommended minimal fix.

G. Whether the issue appears related to the recent UI/UX implementation.

Stop after diagnosis and wait for approval before implementing any fix.

# 24 - CampusEvent — Fix Local Frontend/Backend Proxy Mismatch

The authentication failure diagnosis is complete. The root cause has been established.

Confirmed Root Cause

Frontend Vite proxy currently targets port 8000.

Port 8000 is occupied by a Node/OpenCode mock server, not Laravel.

The actual Laravel backend is running on port 8001.

Requests to /sanctum/csrf-cookie through the current frontend proxy return 404.

Laravel on port 8001 correctly returns 204 for /sanctum/csrf-cookie and sets the expected CSRF/session cookies.

Login and registration POST requests were never reached because the CSRF prerequisite failed.

The frontend is currently accessed through 127.0.0.1, while the Laravel cookie configuration references localhost, creating a potential cookie-host mismatch.

Approved Fix

Implement the minimal local development configuration fix.

1. Vite Proxy

Inspect frontend/vite.config.js.

Update the existing proxy configuration for both:

/api

/sanctum

so that both proxy to the actual Laravel backend on port 8001.

Preserve existing proxy behavior, including path handling and headers, where applicable.

Do not unnecessarily rewrite the entire Vite configuration.

2. Consistent Local Hostname

Use localhost consistently for the local frontend and backend workflow where applicable, to align with the existing cookie configuration.

Inspect the relevant configuration and identify whether any minimal adjustment is needed.

Do not make unnecessary Laravel session, Sanctum, or CORS configuration changes.

Do not introduce a cookie-domain change unless it is necessary and supported by the configuration findings.

3. Preserve Existing Authentication

Do not modify:

Login logic.

Registration logic.

OTP logic.

Authentication store.

Auth controllers.

Request validation.

API contracts.

Database schema.

Database contents.

Migrations.

Session logic.

Sanctum authentication logic.

The goal is to correct the local server/proxy mismatch, not rewrite authentication.

4. Verification

After the minimal fix:

Verify /api/v1/health through the frontend proxy reaches Laravel on port 8001.

Verify /sanctum/csrf-cookie through the frontend proxy returns the expected response and cookie names.

Verify that the frontend is not accidentally reaching the Node/OpenCode mock server on port 8000.

Check whether hostname consistency is maintained.

Do not submit real login or registration credentials during automated verification.

Do not create accounts.

Do not modify the database.

5. Git Safety

Preserve all existing working tree changes.

Do not reset or discard files.

Do not commit.

Do not push.

Do not merge.

Do not switch branches.

6. Final Report

Report:

A. Files changed.

B. Exact proxy changes.

C. Verification results.

D. Whether the cookie-host mismatch was addressed or remains a potential issue.

E. Instructions for starting the frontend and backend locally.

Stop after the fix and verification.

Do not make additional UI/UX changes.

# 25 - # CampusEvent — Populate 20 Demo Events (10 Free, 10 Paid)

I want to populate CampusEvent with 20 realistic demo events for frontend testing, UI/UX demonstration, and event discovery.

## Objective

Add exactly 20 realistic demo events:

- 10 free events.
- 10 paid events.

These events are dummy content intended for local development and demonstration only.

## Event Data

### FREE EVENTS (10)

1. TechTalk: AI di Dunia Pendidikan
   Category: Seminar / Technology
   Price: 0
   Description: Diskusi pemanfaatan AI dalam pembelajaran, riset, dan dunia akademik.

2. Web Development Starter Workshop
   Category: Workshop / IT
   Price: 0
   Description: Pengenalan dasar HTML, CSS, dan JavaScript untuk mahasiswa pemula.

3. Speak Up! Public Speaking Class
   Category: Workshop / Personal Development
   Price: 0
   Description: Belajar menyampaikan ide, mengatasi gugup, dan membangun kepercayaan diri.

4. Cyber Security Awareness
   Category: Seminar / Technology
   Price: 0
   Description: Mengenal phishing, keamanan akun, privasi digital, dan cyber hygiene.

5. Campuspreneur Talk
   Category: Seminar / Entrepreneurship
   Price: 0
   Description: Sharing pengalaman membangun usaha dari ide sederhana di lingkungan kampus.

6. Career Preparation Day
   Category: Seminar / Career
   Price: 0
   Description: Persiapan CV, LinkedIn, portofolio, dan menghadapi interview kerja.

7. Student Research Forum
   Category: Forum / Academic
   Price: 0
   Description: Forum presentasi dan diskusi ide penelitian mahasiswa lintas jurusan.

8. Lens of Campus Photography Exhibition
   Category: Exhibition / Art
   Price: 0
   Description: Pameran karya fotografi mahasiswa dengan tema kehidupan kampus.

9. Green Campus Action
   Category: Volunteer / Environment
   Price: 0
   Description: Aksi kolaboratif untuk menjaga kebersihan dan lingkungan kampus.

10. Acoustic Night: Student Edition
    Category: Entertainment / Music
    Price: 0
    Description: Malam musik akustik dan penampilan kreatif mahasiswa.

### PAID EVENTS (10)

11. UI/UX Design Bootcamp
    Category: Workshop / Design
    Price: 50000
    Description: Workshop praktis membuat wireframe dan prototype aplikasi menggunakan Figma.

12. CodeFest: Coding Challenge
    Category: Competition / IT
    Price: 35000
    Description: Kompetisi pemrograman untuk menguji logika dan problem-solving peserta.

13. Digital Marketing Masterclass
    Category: Workshop / Marketing
    Price: 75000
    Description: Strategi social media, branding, content planning, dan pemasaran digital.

14. Photography Fundamentals
    Category: Workshop / Photography
    Price: 40000
    Description: Belajar komposisi, pencahayaan, dan teknik fotografi dasar.

15. Startup Idea Competition
    Category: Competition / Business
    Price: 25000
    Description: Kompetisi ide startup dengan presentasi business model dan pitching.

16. Creative Writing Workshop
    Category: Workshop / Literature
    Price: 30000
    Description: Eksplorasi teknik menulis cerita, karakter, dialog, dan narasi.

17. Data Analytics with Excel
    Category: Workshop / Data
    Price: 60000
    Description: Praktik pengolahan data, visualisasi, dan analisis menggunakan Excel.

18. Student Leadership Camp
    Category: Training / Leadership
    Price: 100000
    Description: Pelatihan kepemimpinan, teamwork, komunikasi, dan manajemen organisasi.

19. Robotics & IoT Workshop
    Category: Workshop / Technology
    Price: 85000
    Description: Pengenalan konsep IoT, sensor, dan prototipe perangkat sederhana.

20. Campus Music Fest
    Category: Festival / Music
    Price: 125000
    Description: Festival musik dengan penampilan band, musisi lokal, dan komunitas kampus.

---

## 1. Inspect the Existing Database Structure First

Before implementation:

- Inspect the existing Event model.
- Inspect the events migration.
- Inspect any related category model or category schema.
- Inspect the existing event creation logic and service layer.
- Inspect quota, reserved_count, sold_count, registration, and ticket logic.
- Inspect event status and publishing requirements.
- Inspect required fields and validation rules.
- Inspect any organization ownership requirements.
- Inspect existing seeders and factory conventions.

Do not assume the schema.

Adapt the demo data to the actual database structure.

Do not modify the database schema.

## 2. Seeder Implementation

Create an appropriate dedicated seeder for demo events, following existing Laravel conventions.

The seeder must:

- Create exactly the 20 intended demo events when executed in a clean demo-data context.
- Include exactly 10 free events and 10 paid events.
- Use realistic event titles, descriptions, categories, locations, capacities, and event dates.
- Use future event dates relative to the execution date.
- Use realistic registration deadlines before the event dates.
- Ensure event dates, deadlines, and statuses satisfy existing application constraints.
- Populate any required organization ownership fields using a valid existing organization, if required by the schema.
- Populate any required image fields using safe placeholders or existing supported image conventions, if necessary.
- Use valid values for all required fields.
- Ensure all events are discoverable through the existing API.
- Preserve existing business logic and schema.

If the system requires an organization, inspect the existing organization records and use an appropriate valid organization only if safe to do so. Do not create unrelated accounts or organizations unless required and explicitly justified.

## 3. Seeder Safety and Idempotency

This is a development/demo-data task.

The seeder must not delete or overwrite existing real events.

Use a reliable way to distinguish these demo records from existing records, such as a stable identifier or carefully designed seeder convention, using the existing schema.

If the schema does not provide a safe way to distinguish demo events, report the limitation and propose a safe approach before modifying existing records.

Do not use:

- DB wipe.
- migrate:fresh.
- Truncate.
- Bulk deletion of events.
- Destructive operations.
- Database resets.

Do not seed payment transactions, registrations, tickets, QR codes, or check-in records.

## 4. Data Quality

Ensure:

- Titles are distinct.
- Descriptions are meaningful.
- Prices are exactly 0 for free events.
- Paid event prices match the supplied list.
- All 20 events are future events.
- Dates are distributed realistically across upcoming weeks.
- Capacity values are realistic.
- Free events and paid events are both discoverable.
- Demo content is clearly distinguishable from real event content where feasible.
- Do not fabricate real organizations, speakers, or sponsors.

Locations may use plausible campus venues in Samarinda, Indonesia, such as campus auditoriums, seminar rooms, laboratories, or outdoor campus areas, but these are fictional event listings for demo purposes.

## 5. Verification

After implementation:

- Run the seeder using a safe, targeted command.
- Do not run the entire database seeding pipeline if it may modify unrelated data.
- Verify that exactly 20 demo events exist.
- Verify that exactly 10 have price 0.
- Verify that exactly 10 have a positive price.
- Verify that all demo events have future dates.
- Verify the existing event API can retrieve them.
- Verify the homepage/discovery can display them.
- Do not modify backend transaction or reservation logic.
- Do not create registrations or payments.

## 6. Git Safety

- Preserve existing changes.
- Do not reset or discard working tree changes.
- Do not commit.
- Do not push.
- Do not merge.
- Do not switch branches.
- Do not perform destructive database operations.

## 7. Final Report

Report:

A. Files created or modified.

B. Seeder implementation details.

C. Event count.

D. Free versus paid count.

E. Date distribution.

F. Verification results.

G. API verification.

H. Any limitations.

I. Exact command I should run if I need to seed the demo events again.

Stop after the demo events are populated and verified.

Do not proceed with other UI changes.

# 26 - Tugas: lakukan audit sinkronisasi menyeluruh dan lanjutkan penyempurnaan frontend/UI/UX CampusEvent. Jangan hanya membuat laporan atau rekomendasi, tetapi audit, perbaiki dokumentasi yang tidak sinkron, dan implementasikan perbaikan frontend langsung pada project.

Project: D:\laragon\www\campusevent | Branch: docs/architecture-amendment

Sebelum bekerja, baca seluruh dokumentasi project yang relevan (REQUIREMENTS.md, ARCHITECTURE.md, RULES.md, TASKS.md, dokumentasi docs/, serta file instruksi agent). Periksa tugas asli, kesepakatan dengan dosen, referensi desain/screenshot yang tersedia, dan perubahan implementasi terbaru. Jangan menganggap ringkasan atau laporan AI sebelumnya sebagai bukti; verifikasi langsung melalui file dan kode.

Gunakan antislop.md dari https://github.com/miqdadbadjuber/anti-slop/blob/main/antislop.md. Jika belum ada, ambil file raw resminya ke root project, baca seluruh isinya dan terapkan selama pengerjaan. Gunakan mode DURING (aturan diterapkan saat proses desain dan coding). Terapkan prinsip anti-AI-slop secara nyata, bukan sekadar checklist.

Prioritas: sinkronisasi tugas dosen, kesepakatan, dokumentasi, implementasi dan referensi visual; pertahankan arah desain yang telah disepakati (teal #0F766E, dark #115E59, background #F8FAFC, surface #FFFFFF, text #0F172A, muted #64748B, border #E2E8F0, accent #14B8A6), tetapi jangan terpaku pada warna saja. UI harus terasa dirancang manusia, berkarakter, natural, memiliki komposisi, hierarki visual, variasi layout, typography, spacing, interaksi dan detail yang purposeful. Hindari template dashboard AI, card berlebihan, gradient tanpa tujuan, ikon dekoratif berlebihan, heading generik, layout seragam, fake statistics, copy generik dan komponen yang hanya cantik di screenshot. Gunakan screenshot/referensi desain yang telah diberikan sebagai acuan, bukan template untuk disalin mentah. Jangan menghilangkan identitas desain yang sudah disukai.

Audit dan sinkronkan seluruh area: homepage, event discovery/search/filter/sort/pagination, event detail, registration dan payment flow, student account/profile, admin layout/dashboard, admin event management, registration/payment management, check-in/QR, navigation, responsive layout, loading/error/empty states, accessibility, serta konsistensi komponen. Periksa juga ketidaksesuaian kategori event demo dengan filter frontend dan perbaiki secara konsisten tanpa merusak data.

Lakukan secara berurutan: audit kondisi aktual dan dokumentasi; identifikasi konflik, fitur belum selesai, UI yang belum sinkron dan bug; perbaiki dokumentasi yang memang perlu; lanjutkan implementasi frontend dari bagian yang sudah selesai tanpa mengulang pekerjaan yang benar; tuntaskan setiap bagian secara bertahap hingga seluruh area frontend relevan konsisten. Jangan hanya berhenti di homepage. Jangan mengubah scope tugas dosen atau menambahkan fitur tidak relevan.

Batasan: jangan mengubah business logic backend, API contract, database schema, sistem autentikasi, OTP, reservation expiry, counter, transaksi InnoDB, SELECT FOR UPDATE, idempotency, QR token atau payment flow tanpa kebutuhan yang terbukti, alasan jelas dan persetujuan. Jangan menghapus data, menjalankan migrate:fresh, reset, restore, force push, commit atau push. Pertahankan seluruh perubahan yang sudah ada. Jangan mengganti teknologi atau melakukan refactor besar yang tidak diperlukan.

Verifikasi implementasi melalui build, test yang relevan, pemeriksaan route dan interaksi, serta responsive testing minimal 360, 390, 768, 1366 dan 1440 px. Periksa overflow, navigasi, form, filter, modal, state, error, accessibility dan konsistensi visual. Jangan mengklaim pengujian berhasil jika belum dijalankan.

Kerjakan langsung dan mandiri tanpa meminta konfirmasi untuk setiap perbaikan yang masih dalam scope. Jika ditemukan konflik antara tugas dosen, kesepakatan, dokumentasi dan kode, utamakan tugas serta kesepakatan yang dapat dibuktikan; catat konflik dan jangan membuat keputusan yang mengubah business logic secara sepihak.

Di akhir, buat laporan ringkas berisi: status sinkronisasi; konflik yang ditemukan dan penyelesaiannya; file yang diubah; area UI/UX yang selesai diperbaiki; area yang belum selesai beserta alasannya; hasil build/test/responsive; dan status dokumentasi. Lanjutkan implementasi sampai pekerjaan dalam scope benar-benar selesai, bukan sekadar memberikan audit.

Jangan commit atau push. Semua perubahan tetap di working tree agar saya yang memeriksa dan mengirimnya.

# 27 - Lanjutkan pekerjaan sinkronisasi dan penyempurnaan UI/UX CampusEvent yang sebelumnya dimulai oleh AI agent lain (OpenCode), tetapi terhenti karena limit. Jangan mulai dari awal dan jangan mengulang pekerjaan yang sudah selesai.

Project: D:\laragon\www\campusevent
Branch: docs/architecture-amendment

Langkah:

Periksa working tree, seluruh perubahan modified/untracked, dokumentasi dan kode terkini. Identifikasi pekerjaan yang sudah dilakukan OpenCode dan bagian yang belum selesai. Jangan mengasumsikan laporannya benar; verifikasi melalui file.

Baca REQUIREMENTS.md, ARCHITECTURE.md, RULES.md, TASKS.md, dokumentasi relevan, instruksi agent, referensi desain dan antislop.md jika tersedia. Jika antislop.md belum tersedia, ambil dari repository anti-slop yang sebelumnya ditentukan dan terapkan.

Sinkronkan tugas dosen, kesepakatan, dokumentasi, implementasi dan referensi UI. Catat konflik, jangan mengarang keputusan.

Teruskan pekerjaan UI/UX dari titik terakhir. Prioritaskan penyelesaian seluruh frontend dalam scope, bukan mengulang homepage atau komponen yang sudah selesai. Terapkan anti-AI-slop secara nyata dan pertahankan referensi visual serta identitas teal CampusEvent.

Jangan mengubah backend business logic, database, API contract, auth, OTP, payment, reservation, counter, transaksi, idempotency atau QR tanpa alasan yang benar-benar diperlukan. Jangan menghapus data, reset, restore, commit atau push.

Verifikasi build, test relevan, interaksi, responsivitas 360/390/768/1366/1440px dan hasil aktual. Jangan mengklaim pengujian yang belum dilakukan.

Bekerja langsung, mandiri dan hemat token. Jangan mengulang audit panjang yang sudah dilakukan. Fokus menemukan checkpoint terakhir, melanjutkan dan menyelesaikan pekerjaan yang tersisa. Pada akhir pekerjaan, berikan laporan singkat: yang sudah dikerjakan, file yang diubah, sisa pekerjaan, konflik sinkronisasi dan hasil verifikasi. Pertahankan semua perubahan yang ada.

# 28 - Lakukan audit checkpoint terakhir CampusEvent UI/UX berdasarkan kondisi project saat ini. Saya ingin mengetahui pekerjaan AI VS Code kemarin sudah sampai mana, apakah UI/UX benar-benar selesai, dan menyiapkan pekerjaan lanjutan untuk OpenCode.

Project: D:\laragon\www\campusevent | Branch: docs/architecture-amendment

Pertama, periksa git status, diff, file modified/untracked, dokumentasi, referensi desain, antislop.md, serta implementasi frontend terkini. Jangan mengandalkan laporan chat sebelumnya. Petakan fase UI/UX yang sudah selesai, sebagian selesai, belum dikerjakan, dan perlu revisi. Jangan mengulang pekerjaan yang sudah baik.

Periksa dan revisi masalah berikut:

Login/register: tambahkan ikon mata pada input password untuk show/hide password, tetap accessible dan tidak mengubah autentikasi.

Beranda: gunakan homepage publik yang konsisten untuk mahasiswa dan admin, termasuk eksplorasi event. Jangan membuat homepage duplikat tanpa alasan.

Dashboard: bedakan dashboard berdasarkan role. Admin fokus pada ringkasan platform dan operasional; mahasiswa fokus pada tiket, registrasi dan aktivitas pribadi.

Navigasi: evaluasi perbedaan Beranda dan Dashboard. Pastikan label, route, active state dan tujuan halaman jelas; hilangkan duplikasi yang membingungkan.

Admin: audit apakah akun admin dapat memesan tiket. Jangan menambahkan hak booking SUPER_ADMIN secara otomatis. Ikuti requirement dan role existing; bila admin ingin menjadi peserta, gunakan mekanisme role/akun peserta yang sudah didukung.

Check-in: tampilkan dan izinkan hanya untuk role yang berwenang. Pastikan menu dan route sesuai permission backend.

Audit screenshot yang diberikan: halaman validasi tiket dan dashboard admin. Periksa konsistensi header, menu role, konten dashboard, statistik dan responsivitas. Jangan mengarang statistik atau mengubah business logic.

Pertahankan desain referensi yang sudah diberikan, identitas teal CampusEvent dan aturan anti-AI-slop. Hindari redesign generik atau perubahan besar yang tidak diperlukan.

Jangan mengubah backend business logic, API contract, database, auth, payment, reservation, counter, transaksi, QR atau permission tanpa kebutuhan yang terbukti. Jangan menghapus data, reset, restore, commit atau push. Pertahankan semua perubahan.

Setelah audit, lakukan perbaikan frontend yang jelas dan aman dari poin di atas. Jalankan build dan test relevan, lalu laporkan hasil aktual.

Buat checkpoint Markdown singkat di docs/ui-ux-checkpoint.md yang berisi:

Fase UI/UX: selesai / sebagian / belum / perlu revisi.

Pekerjaan yang sudah dilakukan AI VS Code dan bukti file terkait.

Perbaikan yang dilakukan pada sesi ini.

Sisa pekerjaan yang perlu dilanjutkan OpenCode, urut prioritas.

File penting dan instruksi agar OpenCode melanjutkan dari checkpoint tanpa mengulang.

Build/test yang benar-benar dijalankan dan hasilnya.

Jangan melakukan redesign seluruh aplikasi dalam sesi audit ini. Fokus audit, perbaikan poin di atas, dan checkpoint yang akurat.

# 29 - Lanjutkan penyempurnaan UI/UX CampusEvent berdasarkan checkpoint terbaru dari VS Code.

Project: D:\laragon\www\campusevent
Branch: docs/architecture-amendment

Baca docs/ui-ux-checkpoint.md terlebih dahulu, lalu verifikasi kondisi aktual git status, diff, dan file yang berubah. Jangan mengulang audit atau implementasi yang sudah selesai.

Lanjutkan dari sisa pekerjaan checkpoint, fokus pada final visual review dan penyelesaian UI/UX seluruh area frontend. Cocokkan dengan referensi desain asli yang tersedia, antislop.md, tugas dosen, kesepakatan, dan dokumentasi. Pastikan desain tetap natural, berkarakter, tidak generik seperti template AI.

Periksa homepage publik, dashboard admin/mahasiswa, event discovery, detail event, registrasi, akun mahasiswa, admin operations, check-in, navigasi dan responsive. Perbaiki hanya masalah yang terbukti; jangan redesign bagian yang sudah baik.

Periksa juga keputusan role booking: SUPER_ADMIN tanpa role STUDENT tidak boleh otomatis mendaftar. Pastikan aturan ini benar-benar sesuai requirement dan dokumentasi, bukan asumsi. Jangan mengubah permission atau backend business logic lebih jauh tanpa dasar.

Pertahankan semua perubahan VS Code yang belum di-commit. Jangan reset, restore, menghapus file, commit atau push. Jangan mengklaim UI/UX selesai sebelum seluruh area dalam scope diperiksa dan hasil verifikasi dicatat.

Update docs/ui-ux-checkpoint.md setelah pekerjaan, berisi status final tiap fase, perubahan baru, sisa pekerjaan, dan hasil test yang benar-benar dijalankan. Hemat token, fokus pada pekerjaan tersisa, dan berhenti setelah menghasilkan checkpoint yang akurat.

# 30 - Tambahan acuan wajib: materi dosen tentang AI-assisted development / AI engineering yang saya lampirkan.

Dalam final audit CampusEvent, evaluasi project berdasarkan prinsip materi tersebut:

Requirement harus menjelaskan intent dan menjadi dasar task, arsitektur, serta rules.

Developer harus memahami kode dan konteks arsitektur agar mampu melakukan maintenance, review, dan menjelaskan keputusan teknis.

Periksa modularitas fitur, struktur folder, konsistensi coding rules, dan dokumentasi Markdown yang dinamis.

Pastikan AI digunakan sebagai alat bantu engineering, bukan pengganti pemahaman, judgment, review, dan tanggung jawab developer.

Evaluasi testing, keamanan, privasi, technical debt, dependency, lisensi open source, dan kesiapan deployment.

Identifikasi trade-off waktu, kualitas, dan biaya serta risiko ketergantungan AI.

Periksa apakah dokumentasi project cukup untuk membantu developer memahami dan melanjutkan pekerjaan.

Siapkan ringkasan portofolio CampusEvent yang mencatat tujuan, arsitektur, proses pengembangan, keputusan teknis, pengujian, keamanan, dan evaluasi.

Jangan membuat fitur atau dokumen hanya agar terlihat sesuai materi. Evaluasi bukti aktual dalam project, tandai gap, dan rekomendasikan perbaikan yang proporsional. Bedakan requirement aplikasi dari prinsip proses pengembangan dosen.

# 31 - Lanjutkan pekerjaan CampusEvent berdasarkan hasil final audit terakhir dan file docs/PORTFOLIO.md.

Tujuan sesi ini adalah menindaklanjuti temuan audit yang nyata, bukan mengulang audit atau menambah fitur baru.

Prioritaskan:

Dependency security
Periksa 5 advisory Composer yang ditemukan pada dependency Symfony. Baca detail advisory, tentukan versi perbaikan yang kompatibel dengan Laravel dan dependency lain, lalu lakukan pembaruan secara terukur. Jangan melakukan upgrade major atau mengubah dependency secara sembarangan. Jalankan composer audit dan seluruh backend test setelah perubahan.

Konsistensi runtime
Selaraskan persyaratan PHP pada dokumentasi dan composer.json. Pastikan versi yang ditetapkan benar-benar sesuai dengan versi Laravel, dependency, dan lingkungan proyek. Jangan mengklaim kompatibilitas versi yang belum diuji.

Dokumentasi setup
Perbaiki README backend dan frontend yang masih berupa template. Isi dengan langkah setup lokal yang benar-benar sesuai repository: instalasi dependency, konfigurasi environment, database, migrasi, seeding, menjalankan backend/frontend, serta testing. Jangan mencantumkan secret atau kredensial asli.

CI dan kesiapan deployment
Evaluasi kebutuhan CI sederhana untuk menjalankan backend test dan frontend build. Jika dibuat, gunakan workflow yang sesuai dengan struktur repository dan versi runtime yang didukung. Dokumentasikan kebutuhan deployment, HTTPS, cookie/Sanctum, environment secret, migrasi, backup/restore, dan monitoring secara realistis. Jangan mengklaim deployment sudah berhasil jika belum pernah dilakukan.

Konsistensi dokumentasi
Periksa kesesuaian docs/TASKS.md, docs/ui-ux-checkpoint.md, docs/PORTFOLIO.md, README, dan dokumentasi arsitektur. Perbarui hanya bagian yang terbukti tidak sinkron. Bedakan status selesai, belum diuji, dan masih menjadi rekomendasi.

Batasan wajib:

Jangan menambah fitur baru atau mengubah requirement bisnis.

Jangan mengubah alur reservasi, expiry 10 menit, counter, transaksi database, payment confirmation, QR, check-in, maupun role permission kecuali ditemukan bug nyata dan dijelaskan dengan bukti.

Jangan menghapus, mereset, atau menimpa perubahan yang sudah ada.

Jangan membuat dokumen kepatuhan kosong atau klaim yang tidak didukung bukti.

Jangan commit atau push. Saya akan melakukannya sendiri.

Setelah selesai, berikan ringkasan perubahan per file, alasan teknis, hasil composer audit, backend test, frontend build, risiko yang masih tersisa, serta langkah manual yang perlu saya lakukan. Jika suatu temuan tidak aman diperbaiki otomatis, jelaskan alasannya dan berikan rekomendasi.

# 31 - Lakukan final pre-commit review terhadap seluruh perubahan tindak lanjut audit CampusEvent.

Periksa git diff, file baru, workflow CI, composer.lock, README, docs/DEPLOYMENT.md, docs/PORTFOLIO.md, dan dokumentasi yang diperbarui.

Pastikan:

Tidak ada perubahan bisnis atau permission yang tidak disetujui.

Tidak ada secret, password, token, atau data pribadi yang ikut tercommit.

Tidak ada file generated, cache, vendor, node_modules, atau dist yang seharusnya diabaikan.

Dependency update konsisten dengan composer.json dan composer.lock.

Dokumentasi membedakan hasil yang sudah diuji, belum diuji, dan rekomendasi.

CI tidak mengandung asumsi environment yang keliru.

Tidak ada perubahan tidak sengaja atau whitespace error.

Jangan mengubah file, jangan memperbaiki otomatis, jangan commit, dan jangan push. Berikan daftar temuan saja. Jika tidak ada temuan, nyatakan bahwa perubahan siap direview dan di-commit oleh pemilik repository.

#32 - Tindak lanjuti hanya temuan pre-commit review berikut di CampusEvent:

Bersihkan trailing whitespace dan blank line yang dilaporkan, termasuk file untracked.

Pertahankan riwayat keputusan PHP secara kronologis. Jika baseline PHP 8.3 diamendemen menjadi 8.2+, tambahkan amendment baru dengan alasan dan status pengujian; jangan menulis ulang catatan historis.

Perjelas kalimat versi patch Symfony di docs/PORTFOLIO.md agar sesuai dengan versi paket yang benar-benar terkunci.

Tinjau password literal pada workflow CI. Jangan mengganti kredensial service CI dengan secret yang tidak tersedia atau membuat workflow gagal; pilih pendekatan aman dan valid untuk GitHub Actions.

Jangan mengubah fitur, requirement, permission, alur reservasi/payment/QR/check-in, atau dependency lebih lanjut. Jangan commit/push. Setelah perubahan, jalankan git diff --check, composer validate, composer audit, backend test, frontend build, dan validasi YAML. Laporkan hasil aktual serta file yang berubah.

# 32 - PROMPT — CONSISTENCY REFINEMENT NAVBAR ADMIN CAMPUS EVENT

Lakukan perbaikan UI/UX pada navbar seluruh halaman admin CampusEvent berdasarkan masalah berikut:

Masalah

Saat seluruh halaman dibuka menggunakan akun admin, navbar terlihat tidak konsisten. Pada halaman Jelajahi Event yang diakses dalam konteks admin, navbar menampilkan 5 menu, sedangkan saat membuka Dashboard admin, susunan menu berubah dan hanya menampilkan 3 menu utama ditambah menu lain yang terasa muncul secara terpisah.

Hal ini membuat navigasi admin terasa berubah-ubah dan tidak memiliki struktur yang tetap.

Tujuan

Buat satu sistem navbar khusus admin yang konsisten di seluruh halaman admin CampusEvent.

Ketentuan implementasi

Audit seluruh halaman admin dan komponen navbar yang digunakan saat ini.

Tetapkan satu struktur navigasi admin yang konsisten:

Logo CampusEvent dan badge Pengelola di sebelah kiri.

Menu navigasi admin di bagian tengah.

Aksi Lihat situs dan profil admin di sebelah kanan.

Menu admin harus tetap tersedia dan tidak berubah jumlah maupun susunannya ketika admin berpindah halaman.

Gunakan menu admin berikut sebagai struktur utama:

Dashboard

Event

Organisasi

Check-in

Halaman Jelajahi Event dalam konteks admin harus menggunakan navbar admin yang sama, bukan navbar publik.

Halaman Kelola Event dan halaman terkait pengelolaan event harus tetap mengaktifkan menu Event.

Active state harus mengikuti halaman yang sedang dibuka, tanpa mengubah struktur navbar.

Pertahankan konsistensi tinggi navbar, alignment, spacing, typography, warna, active state, dan dropdown profil.

Jika terdapat menu admin tambahan yang memang diperlukan, integrasikan secara terencana ke struktur navbar yang sama. Jangan menambahkan menu secara kondisional hanya karena halaman tertentu sedang dibuka.

Navbar publik tetap terpisah dan hanya digunakan oleh pengguna publik. Menu admin tidak boleh muncul pada navbar publik, begitu pula menu publik tidak perlu ditampilkan pada navbar admin.

Pastikan pembatasan akses tetap mengikuti autentikasi dan role yang sudah diterapkan. Jangan hanya mengandalkan penyembunyian menu di frontend.

Batasan

Jangan mengubah business logic, API, database, permission, atau alur autentikasi.

Jangan melakukan redesign seluruh halaman.

Jangan mengubah dashboard, kartu statistik, halaman event, atau komponen lain di luar kebutuhan navbar.

Jangan membuat navbar baru yang duplikatif jika komponen navbar admin sudah tersedia. Refactor atau gunakan kembali komponen yang ada.

Jangan menghapus fitur navigasi yang masih dibutuhkan.

Jangan commit atau push perubahan.

Verifikasi

Setelah implementasi:

Buka seluruh halaman admin menggunakan akun admin.

Pastikan navbar memiliki susunan menu yang sama di setiap halaman.

Pastikan active state berubah sesuai halaman.

Pastikan halaman Jelajahi Event dalam konteks admin tidak kembali menggunakan navbar publik.

Pastikan menu publik dan admin tetap terpisah sesuai role.

Jalankan frontend build dan pemeriksaan yang relevan.

Laporkan file yang diubah, hasil verifikasi, serta temuan yang masih tersisa.

Kerjakan langsung berdasarkan struktur repository dan komponen yang sudah ada. Jangan meminta konfirmasi ulang untuk keputusan yang telah ditetapkan dalam prompt ini.

# 33 - AUDIT & IMPLEMENTASI CHECK-IN OFFICER — CAMPUS EVENT

Lakukan audit menyeluruh terhadap fitur Check-in Officer pada repository CampusEvent. Jika fitur atau alurnya belum tersedia, implementasikan sesuai ketentuan bisnis di bawah. Jangan langsung menganggap fitur sudah ada hanya karena role, route, atau menu Check-in ditemukan.

1. Audit kondisi saat ini

Periksa:

Role dan permission yang tersedia, termasuk CHECK_IN_OFFICER.

Model user, organisasi, event, registrasi, tiket, dan check-in.

Route frontend dan backend terkait check-in.

Halaman /check-in, apakah benar memiliki scanner QR atau validasi token.

Mekanisme pendaftaran/pengajuan petugas.

Mekanisme verifikasi admin.

Hubungan petugas dengan organisasi dan event.

Status akun, status penugasan, dan riwayat check-in.

Pengujian yang sudah tersedia.

Bedakan dengan jelas:

Sudah benar-benar diimplementasikan.

Baru tersedia sebagian.

Belum tersedia.

Ada tetapi belum aman atau belum sesuai alur.

Jangan menyimpulkan fitur lengkap hanya berdasarkan keberadaan menu atau route.

2. Ketentuan bisnis Check-in Officer

Check-in Officer adalah perwakilan resmi dari suatu organisasi yang bertugas melakukan validasi tiket peserta pada event organisasi tersebut.

Pengajuan dan verifikasi petugas

Setiap organisasi maksimal memiliki 1 Check-in Officer aktif/terverifikasi.

Perwakilan organisasi mengajukan diri atau diajukan oleh pengelola organisasi sesuai mekanisme yang sudah ada.

Petugas tidak langsung memperoleh hak scan setelah mengajukan.

Admin platform harus memverifikasi dan menyetujui petugas terlebih dahulu.

Status pengajuan minimal mencakup pending, approved, dan rejected.

Admin dapat melihat daftar petugas, organisasi asal, status verifikasi, serta melakukan approve/reject.

Pastikan tidak ada dua petugas aktif yang terverifikasi untuk organisasi yang sama.

Validasi batas satu petugas harus dilakukan di backend dan database/transaksi bila diperlukan, bukan hanya di frontend.

Hak akses petugas

Setelah diverifikasi:

Petugas dapat login menggunakan akun sendiri.

Petugas hanya dapat mengakses portal dan fitur check-in yang sesuai dengan role-nya.

Petugas hanya boleh melakukan scan untuk event milik organisasi yang menjadi tanggung jawabnya.

Petugas tidak boleh mengakses dashboard super admin, pengelolaan pengguna, organisasi lain, atau data pembayaran yang tidak diperlukan.

Petugas tidak boleh mengubah status pembayaran, membuat tiket, atau mengonfirmasi registrasi secara manual.

Petugas yang belum diverifikasi, ditolak, atau dinonaktifkan tidak boleh melakukan scan.

3. Portal dan navigasi berdasarkan role

Pastikan pengalaman pengguna dibedakan berdasarkan role:

Portal Admin

Menampilkan menu pengelolaan petugas/check-in officer.

Admin dapat memverifikasi pengajuan, melihat status petugas, dan menonaktifkan petugas sesuai kewenangan.

Menu admin tidak muncul di portal mahasiswa maupun petugas.

Portal Check-in Officer

Menampilkan halaman check-in dan riwayat check-in.

Tidak menampilkan menu pengelolaan platform.

Scanner hanya tersedia jika petugas sudah diverifikasi dan terdapat event yang masih memungkinkan check-in.

Jika tidak ada event aktif, tampilkan informasi yang jelas dan akses riwayat tetap tersedia.

Portal Mahasiswa

Mahasiswa hanya dapat melihat tiket digital miliknya sendiri.

Mahasiswa menampilkan QR kepada petugas.

Mahasiswa tidak memiliki akses scanner atau validasi check-in.

Menu dan halaman khusus petugas tidak boleh muncul di portal mahasiswa.

Pertahankan pemisahan navbar dan route berdasarkan role yang sudah diterapkan. Jangan merusak konsistensi navbar hasil refinement sebelumnya.

4. Alur scan QR

Implementasikan atau verifikasi alur berikut:

Mahasiswa memiliki tiket yang sudah aktif dan memenuhi syarat pembayaran/konfirmasi.

Mahasiswa membuka tiket digital dan menunjukkan QR.

Petugas login dan membuka halaman Check-in.

Petugas memilih atau membuka event yang menjadi kewenangannya.

Petugas memindai QR menggunakan kamera perangkat.

Backend memvalidasi token QR, status tiket, event, organisasi, dan status check-in.

Jika valid dan belum digunakan, sistem mencatat check-in.

Jika tiket sudah pernah check-in, sistem menolak scan ulang.

Jika tiket tidak valid, belum aktif, event tidak sesuai, atau petugas tidak berwenang, sistem menolak dengan pesan yang sesuai.

Sediakan fallback input kode/token tiket jika scanner kamera tidak dapat digunakan, tetapi tetap lakukan validasi backend yang sama.

QR tidak boleh mengandung data pribadi sensitif secara langsung. Gunakan token aman yang sesuai dengan mekanisme token tiket CampusEvent yang sudah ada.

5. Lifecycle petugas dan event

Perhatikan perbedaan antara status akun petugas dan hak scan untuk event tertentu.

Petugas yang belum diverifikasi tidak dapat scan.

Petugas yang sudah diverifikasi dapat scan selama event yang menjadi kewenangannya memenuhi aturan check-in.

Ketika event selesai, scan untuk event tersebut otomatis tidak tersedia lagi.

Petugas tetap dapat login dan melihat riwayat event serta hasil check-in sebelumnya.

Riwayat bersifat read-only; petugas tidak dapat mengubah atau menghapus catatan check-in.

Jika organisasi memiliki event berikutnya, petugas yang sama dapat memperoleh akses scan untuk event tersebut sesuai status verifikasi dan penugasan.

Jangan menonaktifkan akun secara permanen hanya karena satu event selesai jika hal itu akan menghalangi tugas pada event organisasi berikutnya.

Admin tetap dapat menonaktifkan petugas secara manual. Jika dinonaktifkan, seluruh hak scan harus dicabut.

Gunakan waktu mulai dan selesai event serta aturan check-in yang sudah ada. Jangan mengubah aturan reservasi, pembayaran, expiry, atau token tiket yang menjadi business logic inti CampusEvent.

6. Keamanan dan integritas data

Pastikan:

Validasi role dan ownership dilakukan di backend.

Petugas tidak dapat memanipulasi URL atau request untuk scan event organisasi lain.

Tiket hanya dapat check-in satu kali.

Operasi check-in aman terhadap request bersamaan/duplicate scan.

Catatan check-in menyimpan informasi yang diperlukan, seperti tiket, event, petugas, dan waktu check-in.

Jangan mengembalikan token rahasia atau data pribadi berlebihan dalam response.

Gunakan transaksi dan mekanisme concurrency yang sesuai dengan pola backend yang sudah ada.

7. Batasan pengerjaan

Audit terlebih dahulu, lalu implementasikan bagian yang memang belum ada atau belum sesuai.

Jangan membuat role CHECK_IN_OFFICER duplikat jika sudah tersedia.

Jangan mengubah role Admin dan Mahasiswa yang sudah ada secara sembarangan.

Jangan mengubah business logic pembayaran, reservasi, expiry, kapasitas, atau tiket di luar kebutuhan check-in.

Jangan melakukan reset, restore, atau menghapus data.

Pertahankan semua perubahan lokal yang sudah ada.

Jangan commit atau push.

Jangan membuat data dummy atau mengklaim verifikasi yang tidak benar-benar dilakukan.

8. Verifikasi dan laporan akhir

Setelah implementasi:

Jalankan backend test dan frontend build.

Tambahkan test untuk verifikasi petugas, batas satu petugas per organisasi, ownership event, tiket tidak valid, duplicate scan, event selesai, dan riwayat read-only.

Uji variasi role Admin, Check-in Officer, dan Mahasiswa.

Uji route langsung dan request backend, bukan hanya tampilan navbar.

Laporkan file yang berubah, fitur yang sudah ada sebelumnya, fitur yang ditambahkan, hasil test, dan temuan yang masih tersisa.

Kerjakan berdasarkan struktur dan pola arsitektur repository CampusEvent yang sebenarnya. Jangan meminta konfirmasi ulang untuk ketentuan bisnis yang sudah ditetapkan dalam prompt ini.

# 34 - FINAL VERIFICATION — CHECK-IN OFFICER CAMPUS EVENT

Lanjutkan dari implementasi Check-in Officer yang sudah selesai pada tahap sebelumnya. Jangan mengulang implementasi dari awal. Fokus pada pemeriksaan, perbaikan bug yang ditemukan, penerapan migrasi secara aman, dan verifikasi alur end-to-end.

1. Audit perubahan terbaru

Periksa seluruh perubahan lokal terkait Check-in Officer, termasuk:

Migration baru.

Model dan relasi petugas, organisasi, event, tiket, dan check-in.

Controller, service, middleware, policy, dan route.

Frontend portal petugas, halaman verifikasi admin, scanner QR, dan riwayat.

Test yang sudah ditambahkan.

Pastikan tidak ada perubahan yang merusak fitur CampusEvent sebelumnya, khususnya autentikasi, permission, registrasi, pembayaran, reservasi, expiry, kapasitas event, dan tiket digital.

Jangan menghapus atau menimpa perubahan lokal yang sudah ada.

2. Verifikasi migrasi database

Migration baru dilaporkan belum diterapkan pada database development.

Tinjau isi migration sebelum menjalankannya.

Pastikan migration aman, tidak menghapus data, dan sesuai struktur database saat ini.

Jalankan migration development menggunakan php artisan migrate.

Jangan menggunakan migrate:fresh, db:wipe, reset database, atau perintah destruktif lainnya.

Jika migration gagal, analisis dan perbaiki penyebabnya tanpa menghapus data.

Verifikasi tabel, kolom, index, foreign key, dan constraint yang diperlukan.

Pastikan batas maksimal satu petugas aktif/terverifikasi per organisasi benar-benar dijaga oleh database atau mekanisme transaksi yang aman.

Laporkan migration yang diterapkan dan hasilnya.

3. Verifikasi alur end-to-end

Uji alur berikut menggunakan akun dan data development yang tersedia. Jangan membuat data palsu tanpa kebutuhan dan jangan mengklaim pengujian yang tidak dilakukan.

Pengajuan petugas

Perwakilan organisasi login.

Mengajukan diri sebagai Check-in Officer.

Status pengajuan menjadi pending.

Petugas belum dapat melakukan scan sebelum disetujui.

Admin SUPER_ADMIN melihat pengajuan di portal admin.

Verifikasi admin

Admin menyetujui pengajuan.

Status petugas menjadi approved/verified.

Admin dapat menolak pengajuan dengan alasan jika fitur tersebut tersedia.

Organisasi tidak dapat memiliki lebih dari satu petugas aktif/terverifikasi.

Jika petugas diganti atau dinonaktifkan, hak scan petugas sebelumnya harus dicabut.

Portal Check-in Officer

Petugas terverifikasi login.

Navbar dan halaman mengikuti role Check-in Officer.

Petugas hanya melihat event organisasi yang menjadi kewenangannya.

Petugas tidak dapat mengakses fitur Super Admin atau organisasi lain.

Scanner QR dan input kode manual tersedia jika memang diimplementasikan.

Kamera meminta izin secara benar dan menampilkan pesan yang jelas jika tidak tersedia.

Validasi tiket

Uji:

Tiket valid dan aktif.

Tiket belum dibayar pada event berbayar.

Tiket tidak valid.

Tiket milik event lain.

Tiket milik organisasi lain.

Tiket yang sudah pernah check-in.

Petugas belum diverifikasi.

Petugas sudah dinonaktifkan.

Event sudah selesai atau check-in sudah ditutup.

Pastikan semua validasi dilakukan di backend, bukan hanya frontend.

Event selesai dan riwayat

Setelah event selesai, petugas tidak dapat melakukan scan untuk event tersebut.

Petugas tetap dapat login dan melihat riwayat check-in.

Riwayat bersifat read-only.

Event berikutnya dapat ditangani petugas yang sama sesuai status verifikasi dan penugasan.

Penonaktifan petugas tidak menghapus catatan check-in sebelumnya.

4. Verifikasi keamanan dan concurrency

Pastikan:

Request langsung ke endpoint tidak dapat melewati permission.

Petugas tidak dapat memanipulasi event ID untuk mengakses event organisasi lain.

QR/token tidak membocorkan data pribadi.

Duplicate scan ditolak.

Dua request scan bersamaan tidak menghasilkan dua check-in.

Catatan check-in menyimpan petugas dan waktu yang benar.

Status pembayaran tidak dapat diubah oleh petugas check-in.

Jika concurrency test belum tersedia, tambahkan atau jalankan pengujian yang sesuai dengan arsitektur backend saat ini.

5. Pemeriksaan frontend

Pastikan:

Portal Admin, Check-in Officer, dan Mahasiswa memiliki navigasi sesuai role.

Navbar admin hasil refinement sebelumnya tetap konsisten.

Navbar publik tidak menampilkan menu admin.

Mahasiswa hanya menampilkan QR tiket miliknya.

Petugas memiliki halaman scan dan riwayat.

Admin memiliki halaman verifikasi petugas.

Loading, empty state, error state, dan success state tersedia.

Tidak ada link atau tombol yang mengarah ke route yang tidak tersedia.

6. Regression test

Jalankan:

Backend test suite.

Frontend build.

Pemeriksaan format dan diff.

Test terkait autentikasi, role, tiket, pembayaran, check-in, dan event lifecycle.

Jangan hanya menjalankan test baru; pastikan test lama tetap lulus.

7. Batasan

Jangan menambah fitur baru yang tidak diperlukan untuk menyelesaikan verifikasi.

Jangan mengubah business logic inti CampusEvent tanpa bukti bug dan alasan teknis.

Jangan mengubah API atau schema di luar kebutuhan yang sudah ditetapkan.

Jangan menghapus data development.

Jangan commit atau push.

Jangan menyatakan scanner kamera, concurrency, atau alur end-to-end berhasil jika belum benar-benar diuji.

8. Laporan akhir

Berikan laporan ringkas berisi:

Migration yang diperiksa dan diterapkan.

Alur yang berhasil diuji.

Test dan build beserta hasil aktual.

Bug yang ditemukan dan diperbaiki.

Pengujian yang belum dapat dilakukan.

File yang berubah.

Status repository: perubahan lokal, belum commit/push.

Kerjakan langsung berdasarkan kondisi repository saat ini. Jangan meminta konfirmasi ulang untuk ketentuan yang sudah ditetapkan.

# 35 - IMPLEMENTASI FINAL — PEMISAHAN REGISTRASI MAHASISWA DAN CHECK-IN OFFICER (CIO)

Project: CampusEvent
Repository: https://github.com/Elfend11/CampusEvent
Local project: D:\laragon\www\campusevent

1. Konteks dan Keputusan Final

Saya ingin memperbaiki alur registrasi, login, verifikasi, dan dashboard Check-in Officer (CIO) pada CampusEvent.

Saat ini registrasi publik hanya menyediakan mahasiswa. Fitur pengajuan petugas sebelumnya ditempatkan di dropdown/menu mahasiswa, tetapi alur tersebut tidak lagi sesuai dengan rancangan final.

Rancangan final yang harus diterapkan:

Pengguna dapat memilih jalur registrasi sebagai Mahasiswa atau Check-in Officer (CIO).

Registrasi mahasiswa tetap menggunakan mekanisme autentikasi yang sudah final dan tidak boleh berubah.

Registrasi CIO menggunakan form dan alur khusus.

CIO wajib diverifikasi oleh SUPER_ADMIN.

CIO yang masih Pending atau Rejected tidak boleh login ke portal petugas.

CIO baru dapat login setelah pengajuan disetujui admin.

CIO memiliki dashboard, navigasi, dan portal tersendiri, berbeda dari mahasiswa dan admin.

Menu/dropdown “Ajukan Petugas Check-in” di portal mahasiswa harus dihapus.

Jangan menempatkan menu pengajuan CIO di dropdown mahasiswa, dropdown admin, maupun dropdown CIO.

Pendaftaran CIO menjadi entry point resmi melalui halaman registrasi/login, bukan melalui menu setelah login.

Implementasikan keputusan ini secara menyeluruh pada frontend dan backend.

2. Audit Implementasi Sebelum Mengubah Kode

Periksa terlebih dahulu kondisi aktual repository, termasuk:

Sistem autentikasi Laravel Sanctum dan mekanisme token/cookie SPA yang sudah digunakan.

Registrasi dan login mahasiswa.

Role STUDENT, CHECK_IN_OFFICER, dan SUPER_ADMIN.

Model, migration, controller, service, request validation, policy, middleware, dan route terkait CIO.

Mekanisme pengajuan dan approval CIO yang sudah pernah dibuat.

Assignment CIO ke organisasi.

Dashboard, layout, navbar, dropdown, dan route frontend.

Test yang sudah ada untuk Check-in Officer.

Penting: Jangan membuat sistem verifikasi baru yang terpisah apabila mekanisme approval CIO sebelumnya sudah tersedia. Refactor dan gunakan kembali implementasi yang ada agar tidak terjadi data, status, role, atau endpoint ganda.

Laporkan temuan awal secara singkat, lalu lanjutkan implementasi.

3. Halaman Login dan Registrasi

Perbaiki halaman login/registrasi agar pengguna dapat memilih jalur yang sesuai.

Pilihan registrasi

Tampilkan dua pilihan yang jelas:

Daftar sebagai Mahasiswa

Daftar sebagai Check-in Officer

Pilihan ini merupakan entry point registrasi, bukan pilihan role bebas yang langsung memberikan akses.

Registrasi mahasiswa

Pertahankan form, validasi, endpoint, autentikasi, dan mekanisme token mahasiswa yang sudah final.

Jangan mengubah:

Struktur autentikasi mahasiswa yang telah disepakati.

Cara mahasiswa login.

Cara mahasiswa memperoleh dan menggunakan token.

Role default mahasiswa.

Alur dashboard mahasiswa yang sudah berjalan.

Pastikan perubahan registrasi CIO tidak menyebabkan regresi pada mahasiswa.

Registrasi CIO

Buat form registrasi khusus CIO yang terpisah dari form mahasiswa.

Form harus menggunakan field yang memang dibutuhkan berdasarkan struktur data dan aturan bisnis yang sudah ada. Audit terlebih dahulu field yang tersedia; jangan mengarang atau menggandakan field tanpa kebutuhan.

Registrasi CIO harus:

Memvalidasi data secara backend.

Menyimpan permohonan dengan status Pending.

Menghubungkan calon petugas dengan organisasi yang diajukan.

Tidak memberikan role aktif CHECK_IN_OFFICER sebelum approval.

Tidak memberikan akses ke portal CIO sebelum approval.

Menampilkan informasi bahwa akun sedang menunggu verifikasi admin.

Jangan memberikan role CIO hanya berdasarkan pilihan pengguna pada form.

4. Aturan Login CIO dan Status Verifikasi

Implementasikan aturan berikut secara konsisten di backend dan frontend.

Pending

CIO belum boleh login ke portal petugas.

Backend menolak autentikasi atau akses portal dengan respons yang sesuai.

Frontend menampilkan pesan bahwa pendaftaran sedang menunggu verifikasi admin.

Jangan membuat session/token aktif yang memberikan akses CIO sebelum approval.

Approved

Admin menyetujui pendaftaran.

Sistem menetapkan role CHECK_IN_OFFICER secara aman di backend.

Assignment organisasi diaktifkan sesuai aturan yang sudah ada.

CIO dapat login menggunakan akun yang didaftarkan.

Setelah login, CIO diarahkan ke dashboard CIO.

Rejected

CIO tidak boleh login ke portal petugas.

Tampilkan status penolakan dan informasi yang sesuai dengan data yang tersedia.

Jangan menghapus riwayat pengajuan.

Jangan mengubah status Rejected menjadi Approved melalui frontend atau request pengguna.

Pastikan validasi status tidak hanya dilakukan di UI. Backend tetap menjadi sumber otoritas.

5. Verifikasi Admin

Pertahankan atau refactor halaman pengelolaan verifikasi CIO yang sudah tersedia.

Admin SUPER_ADMIN harus dapat:

Melihat daftar pendaftaran CIO.

Melihat detail calon petugas dan organisasi yang diajukan.

Memeriksa status Pending, Approved, atau Rejected.

Menyetujui pendaftaran.

Menolak pendaftaran.

Melihat status dan riwayat verifikasi yang relevan.

Ketika admin menyetujui:

Gunakan transaksi database.

Pastikan role CIO hanya diberikan setelah approval berhasil.

Pastikan assignment organisasi valid.

Pertahankan aturan maksimal satu petugas aktif per organisasi.

Cegah race condition jika dua pengajuan untuk organisasi yang sama disetujui bersamaan.

Jangan membuat assignment ganda.

Ketika admin menolak:

Jangan memberikan role aktif CIO.

Jangan menghapus data pengajuan.

Jangan menambahkan menu “Ajukan Petugas” di portal admin. Admin hanya mengelola dan memverifikasi pendaftaran CIO.

6. Hapus Menu Pengajuan CIO dari Dropdown

Hapus seluruh entry point lama berupa “Ajukan Petugas Check-in” atau nama sejenis dari:

Dropdown akun mahasiswa.

Navbar mahasiswa.

Mobile drawer mahasiswa.

Dropdown admin.

Navbar admin.

Dropdown CIO.

Mobile drawer CIO.

Layout atau menu lain yang menampilkan pengajuan CIO setelah login.

Pastikan tidak ada menu pengajuan lama yang tersisa atau duplikat.

Namun, jangan menghapus halaman dan endpoint verifikasi admin yang memang dibutuhkan. Yang dihapus adalah entry point pengajuan lama dari menu setelah login, bukan fungsi backend approval.

Jika route pengajuan lama sudah tidak digunakan, evaluasi dan rapikan dengan aman. Jangan menghapus route atau data yang masih digunakan oleh proses registrasi baru.

7. Dashboard dan Portal CIO yang Terpisah

CIO harus memiliki beranda yang berbeda dari admin dan mahasiswa.

Buat atau refactor layout khusus CIO sesuai struktur frontend yang sudah ada.

Dashboard CIO dapat menampilkan informasi yang relevan berdasarkan data aktual, seperti:

Identitas petugas.

Organisasi yang diwakili.

Event organisasi yang menjadi tanggung jawabnya.

Status atau ringkasan check-in.

Akses menuju halaman scanning tiket.

Riwayat check-in yang menjadi kewenangannya.

Jangan menampilkan dashboard admin kepada CIO.

Jangan menampilkan dashboard mahasiswa kepada CIO.

Jangan memberikan akses ke:

Manajemen seluruh organisasi.

Manajemen pengguna.

Pengaturan sistem.

Pengelolaan pembayaran.

Laporan global admin.

Event milik organisasi lain.

CIO hanya boleh mengakses event dan data check-in organisasi yang telah ditugaskan kepadanya.

8. Routing dan Role Guard

Periksa dan rapikan routing frontend serta backend.

Pastikan:

Route mahasiswa hanya dapat diakses role mahasiswa.

Route CIO hanya dapat diakses CIO yang sudah Approved dan aktif.

Route admin hanya dapat diakses role admin yang berwenang.

CIO Pending atau Rejected tidak dapat membuka route CIO secara langsung.

Pengguna tidak dapat mengakses portal lain dengan mengganti URL.

Backend memvalidasi role dan status approval pada setiap endpoint sensitif.

Logout dan session/token handling tetap berjalan sesuai autentikasi yang sudah final.

Jangan hanya mengandalkan redirect frontend sebagai keamanan.

9. Database dan Migration

Periksa apakah perubahan membutuhkan migration.

Jika diperlukan:

Buat migration baru yang aman dan kompatibel.

Jangan mengubah atau menghapus data lama tanpa alasan.

Jangan menggunakan migrate:fresh, reset database, atau perintah destruktif.

Jangan menghapus tabel atau riwayat pengajuan CIO.

Jangan membuat tabel approval/assignment duplikat jika struktur sebelumnya sudah memadai.

Jika migration diperlukan untuk development, periksa dan terapkan hanya migration yang aman menggunakan php artisan migrate.

Jangan menjalankan migration destruktif.

10. UI/UX

Pastikan pengalaman pengguna jelas:

Pilihan registrasi mahasiswa dan CIO mudah dibedakan.

Form CIO memiliki penjelasan bahwa pendaftaran harus diverifikasi admin.

Status Pending, Approved, dan Rejected ditampilkan dengan jelas.

Pesan login Pending/Rejected mudah dipahami.

Dashboard CIO memiliki identitas visual dan navigasi yang konsisten dengan CampusEvent.

Tidak ada dropdown kosong, menu duplikat, atau link yang mengarah ke route tidak valid.

Responsive untuk desktop dan mobile.

Loading, empty state, error, dan success state ditangani.

Jangan mengubah desain halaman mahasiswa secara tidak perlu.

11. Testing dan Verifikasi

Tambahkan atau perbarui test untuk memastikan:

Registrasi

Mahasiswa tetap dapat mendaftar seperti sebelumnya.

CIO dapat mendaftar melalui form khusus.

Registrasi CIO menghasilkan status Pending.

Registrasi CIO tidak langsung memberikan role aktif.

Login

Mahasiswa tetap login dengan mekanisme token yang sudah final.

CIO Pending tidak dapat login ke portal CIO.

CIO Rejected tidak dapat login ke portal CIO.

CIO Approved dapat login dan diarahkan ke dashboard CIO.

Approval

Admin dapat menyetujui dan menolak CIO.

Role CIO diberikan setelah approval.

Satu organisasi tidak memiliki lebih dari satu CIO aktif.

Approval bersamaan tidak menghasilkan assignment ganda.

Akses

CIO tidak dapat mengakses dashboard mahasiswa atau admin.

Mahasiswa tidak dapat mengakses portal CIO.

CIO tidak dapat mengakses event organisasi lain.

Backend tetap menolak akses ilegal meskipun URL dimasukkan secara langsung.

UI

Dropdown mahasiswa tidak lagi memiliki menu pengajuan CIO.

Dropdown admin tidak memiliki menu pengajuan CIO.

Dropdown CIO tidak memiliki menu pengajuan CIO.

Registrasi CIO dapat ditemukan dari halaman registrasi/login.

Dashboard CIO berbeda dari dashboard admin dan mahasiswa.

Jalankan:

Backend test suite.

Test terkait autentikasi, registrasi, approval, dan CIO.

Frontend production build.

PHP Pint pada file yang berubah.

git diff --check.

Jangan mengklaim test atau browser verification berhasil jika belum benar-benar dijalankan.

12. Batasan Pekerjaan

Jangan mengubah fitur mahasiswa yang sudah final.

Jangan merusak autentikasi token mahasiswa.

Jangan menghapus fitur scanning QR yang sudah berjalan.

Jangan mengubah aturan validasi tiket, pembayaran, reservation expiry, concurrency, atau check-in idempotency.

Jangan membuat role admin dapat didaftarkan secara publik.

Jangan memberikan role CIO secara otomatis tanpa approval.

Jangan membuat sistem approval ganda.

Jangan menghapus data atau riwayat CIO.

Jangan melakukan commit atau push Git.

13. Laporan Akhir

Setelah implementasi, laporkan:

Perubahan alur registrasi mahasiswa dan CIO.

Cara calon CIO mendaftar.

Cara admin memverifikasi.

Perilaku login untuk Pending, Approved, dan Rejected.

Route dan dashboard CIO yang dibuat atau diperbaiki.

Dropdown/menu lama yang dihapus.

Perubahan backend, frontend, dan migration.

Test yang benar-benar dijalankan beserta hasilnya.

Temuan yang belum selesai atau perlu uji manual.

Status Git dan file yang berubah.

Pastikan hasil akhir benar-benar mengikuti rancangan final ini, bukan sekadar menambahkan tombol atau mengubah tampilan tanpa memperbaiki alur backend.

# 36 - Lakukan perbaikan pada project CampusEvent yang sedang terbuka. Periksa implementasi aktual terlebih dahulu, kemudian perbaiki dua masalah berikut secara menyeluruh.

BUG 1 — Ketidaksesuaian timezone jadwal event

Saya mengisi jadwal event menggunakan waktu WITA (UTC+8), tetapi setelah event dirilis, waktu yang tampil di halaman detail event bergeser.

Contoh:

Waktu yang saya input: 05.00 WITA

Waktu yang tampil setelah dirilis: sekitar 02.00

Selisihnya sekitar 3 jam.

Investigasi seluruh alur tanggal dan waktu:

Form tambah/edit event, khususnya input datetime-local.

Transformasi tanggal sebelum dikirim melalui Axios.

Validasi dan pemrosesan tanggal pada Laravel.

Penyimpanan tanggal di database.

Pengambilan data event dari API.

Formatting tanggal pada halaman detail event, daftar event, dan dashboard terkait.

Tentukan sumber pergeseran timezone berdasarkan kode aktual. Jangan sekadar menambahkan atau mengurangi jam secara hardcoded.

Pastikan:

Waktu yang dimasukkan admin dalam WITA tetap ditampilkan sebagai waktu WITA.

Waktu mulai, selesai, pendaftaran dibuka, dan pendaftaran ditutup konsisten.

Tidak terjadi konversi timezone ganda.

Format tanggal dan waktu konsisten di seluruh frontend.

Event yang sudah tersimpan tidak mengalami perubahan waktu yang tidak disengaja.

Aturan reservasi, batas pendaftaran, dan validasi waktu event tetap berfungsi.

Gunakan pendekatan timezone yang konsisten dan sesuai dengan arsitektur project saat ini. Jika perlu, periksa konfigurasi timezone Laravel, format payload API, serta cara JavaScript mem-parsing datetime.

BUG 2 — Menu Akun Saya belum tersedia

Periksa dropdown navigasi untuk seluruh role:

STUDENT

SUPER_ADMIN / ADMIN sesuai implementasi role project

CHECK_IN_OFFICER (CIO)

Tambahkan menu Akun Saya atau Profil pada dropdown masing-masing role.

Ketentuan:

Menu tampil untuk pengguna yang sudah login.

Setiap role dapat membuka halaman profil miliknya sendiri.

Gunakan identitas pengguna yang sedang login dari mekanisme autentikasi yang sudah ada.

Jangan membuat sistem autentikasi atau tabel pengguna baru.

Jangan menampilkan menu khusus role lain.

Pertahankan dropdown, layout, dan navigasi yang sudah ada.

Jika halaman profil belum tersedia, implementasikan halaman profil yang sesuai dengan struktur frontend saat ini.

Jangan menambahkan menu pengajuan CIO ke dropdown. Pendaftaran/pengajuan CIO tetap melalui alur registrasi publik yang sudah disepakati.

Batasan penting

Jangan menjalankan migrate:fresh, reset database, truncate, atau menghapus data.

Jangan mengubah alur autentikasi mahasiswa yang sudah final.

Jangan merusak proses approval CIO, reservasi, pembayaran, QR ticket, dan check-in.

Jangan commit atau push.

Setelah perbaikan, jalankan test backend yang relevan, frontend build, dan pemeriksaan diff.

Laporkan file yang diubah, akar masalah timezone, solusi yang diterapkan, hasil test, serta bagian yang masih perlu diuji manual di browser.

Kerjakan langsung pada project yang sedang terbuka. Jangan hanya memberikan rekomendasi atau menulis rencana perbaikan.

# 37 - Lanjutkan perbaikan project CampusEvent yang sedang terbuka. Saya ingin memisahkan kewenangan Admin/Pengelola dan CIO (Check-in Officer) berdasarkan dua screenshot yang saya berikan.

Masalah saat ini

Pada portal Admin/Pengelola terdapat menu Check-in dan halaman validasi tiket yang berisi:

Pemilihan event

Pemindaian QR

Input token tiket

Tombol Validasi dan check-in

Fitur tersebut seharusnya hanya tersedia untuk CIO/Petugas Check-in, bukan Admin/Pengelola.

Perubahan yang harus dilakukan

1. Portal Admin/Pengelola

Hilangkan menu Check-in dari navigasi Admin/Pengelola.

Admin tidak boleh membuka halaman validasi tiket melalui URL langsung.

Admin tidak boleh melakukan scan QR, memasukkan token, atau menjalankan proses check-in.

Admin tetap memiliki akses ke fitur pengelolaan sesuai kewenangannya yang sudah ada.

Admin berfokus pada pengelolaan dan penerimaan/pemantauan laporan.

Jangan menghapus fitur laporan yang sudah tersedia.

2. Portal CIO/Petugas Check-in

Menu Check-in tetap tersedia pada navigasi CIO.

Halaman validasi tiket hanya dapat diakses oleh pengguna dengan role CHECK_IN_OFFICER yang sudah aktif dan disetujui.

CIO hanya dapat memilih event yang benar-benar ditugaskan kepadanya melalui assignment aktif.

CIO dapat melakukan scan QR atau memasukkan token tiket secara manual.

CIO dapat melihat informasi tiket dan melakukan validasi/check-in sesuai aturan yang sudah ada.

CIO tidak boleh mengakses event organisasi lain atau event yang tidak ditugaskan.

Dashboard CIO tetap menampilkan organisasi aktif, event yang ditugaskan, dan riwayat check-in.

3. Pembatasan backend wajib

Jangan hanya menyembunyikan menu di frontend.

Periksa dan perbaiki:

Route frontend dan navigation guard.

Middleware/authorization backend.

Policy atau service yang memvalidasi akses check-in.

Endpoint daftar event untuk check-in.

Endpoint scan QR dan validasi token.

Pastikan Admin/Pengelola tidak dapat melakukan check-in melalui API, meskipun mencoba mengakses endpoint secara langsung.

Akses check-in operasional harus dibatasi kepada CIO yang aktif, disetujui, dan memiliki assignment event yang valid.

4. Pertahankan aturan bisnis

Jangan merusak:

Validasi tiket berbayar dan status tiket.

Pencegahan check-in ganda.

Validasi event yang sedang berlangsung.

Keamanan token QR.

Riwayat kehadiran.

Mekanisme assignment CIO.

Alur autentikasi mahasiswa, admin, dan CIO.

Jangan mengubah kewenangan pengelolaan event/organisasi yang tidak terkait dengan permintaan ini.

5. Pengujian

Tambahkan atau sesuaikan test untuk memastikan:

CIO aktif dan ditugaskan dapat melakukan check-in.

CIO tanpa assignment tidak dapat melakukan check-in.

CIO dari organisasi lain tidak dapat melakukan check-in pada event tersebut.

Admin/Pengelola tidak dapat mengakses halaman dan endpoint check-in.

Admin tetap dapat mengakses laporan.

Student tetap tidak dapat melakukan check-in.

Jalankan backend test, frontend build, Pint, dan git diff --check.

Jangan menjalankan migrate:fresh, reset database, atau operasi destruktif. Jangan commit atau push.

Kerjakan langsung pada project yang sedang terbuka dan laporkan file yang diubah serta hasil pengujian.

# 38 - MASTER PROMPT — REVISI MENYELURUH FINAL PROJECT CAMPUSEVENT

Saya ingin melakukan revisi menyeluruh terhadap final project CampusEvent berdasarkan hasil audit repository tanggal 4 Desember 2026 dan ketentuan Vibe Coding Final Project Tema 2.

Deadline masih cukup lama. Karena itu, jangan hanya melakukan perbaikan minimal agar project terlihat berhasil. Saya ingin seluruh ketentuan wajib dipenuhi, temuan audit diselesaikan, mekanisme rekayasa diperkuat, dokumentasi disinkronkan, dan pengujian dapat dibuktikan.

Tugasmu adalah IMPLEMENTASI REVISI, bukan sekadar memberikan rekomendasi atau laporan audit.

Namun, setiap perubahan harus didasarkan pada pemeriksaan kode aktual, tidak boleh dilakukan secara asal, dan harus tetap menjaga stabilitas project.

1. IDENTITAS DAN KONTEKS PROJECT

Nama: CampusEvent
Tema: Tema 2 — Pendaftaran Event & Tiket Kampus (Campus Event System)

Repository lokal:
D:\laragon\www\campusevent

Arsitektur:

Frontend: Vue.js 3 + Vite

Backend: Laravel REST API

Database: MySQL dengan InnoDB

Autentikasi: Laravel Sanctum

Frontend dan backend berada dalam repository monorepo

Fitur utama:

Manajemen event kampus.

Registrasi mahasiswa.

Distribusi e-ticket berdasarkan kuota.

Reservasi sementara untuk event berbayar.

Simulasi pembayaran.

E-ticket QR Code.

Check-in oleh petugas yang telah disetujui dan ditugaskan.

Dashboard dan laporan.

Gunakan implementasi dan dokumentasi yang ada sebagai dasar. Jangan mengasumsikan seluruh informasi di atas sudah benar tanpa memeriksanya.

2. SUMBER KEBENARAN

Sebelum melakukan revisi, baca dan bandingkan:

Ketentuan tugas Vibe Coding Final Project.

docs/REQUIREMENTS.md

docs/ARCHITECTURE.md

docs/RULES.md

docs/TASKS.md

docs/HARD_PROBLEM.md

README.md

backend/README.md

frontend/README.md

docs/DEPLOYMENT.md

docs/PORTFOLIO.md

Seluruh implementasi backend, frontend, migration, test, dan konfigurasi CI yang relevan.

Jika dokumen tugas asli tersedia di workspace, gunakan dokumen tersebut sebagai sumber utama ketentuan akademis.

Jika ketentuan asli tidak tersedia atau ada bagian yang ambigu, jangan mengarang. Catat bagian tersebut sebagai perlu konfirmasi.

Jangan mengubah ketentuan tugas agar seolah-olah implementasi yang salah menjadi benar.

3. TEMUAN AUDIT YANG WAJIB DITUTUP

Hasil audit sebelumnya menemukan beberapa masalah. Semua harus diperiksa kembali dan diselesaikan apabila masih terbukti ada.

P0 — Integritas kuota dan race condition

A. Perubahan kapasitas event

Temuan:
Perubahan kapasitas event belum menggunakan transaksi dan locking inventory yang sama dengan proses registrasi.

Revisi:

Telusuri EventController, UpdateEventRequest, EventService jika ada, RegistrationService, dan seluruh jalur perubahan kapasitas.

Pastikan perubahan kapasitas dan registrasi tidak dapat saling mendahului dengan hasil yang merusak kuota.

Gunakan transaksi dan locking yang tepat.

Setelah event dikunci, baca ulang nilai kapasitas dan counter dari database.

Tolak penurunan kapasitas jika kapasitas baru lebih kecil dari jumlah tiket terjual dan reservasi aktif.

Pastikan perubahan kapasitas tidak menyebabkan:
reserved_count + sold_count > capacity

Pastikan validasi tidak hanya mengandalkan data yang dibaca sebelum transaksi.

Tambahkan test untuk race antara update kapasitas dan registrasi.

Jangan mengandalkan frontend untuk menjaga integritas kuota.

B. Konsistensi urutan locking

Temuan:
Dokumentasi menyatakan urutan locking konsisten, tetapi implementasi registrasi, pembayaran, expiration, dan pembatalan menggunakan urutan berbeda.

Revisi:

Petakan seluruh transaksi yang menyentuh event, registration, payment, ticket, dan attendance.

Tentukan strategi urutan locking global yang aman.

Refactor seluruh alur yang saling berinteraksi agar mengikuti strategi tersebut.

Jangan hanya mengubah satu service lalu membiarkan service lain menggunakan urutan berbeda.

Pastikan perubahan tetap menjaga idempotency dan aturan bisnis.

Tambahkan pengujian untuk skenario transaksi yang saling berlomba.

Jika terdapat lock yang memang harus berbeda, dokumentasikan alasan teknisnya dan buktikan bahwa tidak menimbulkan deadlock atau inkonsistensi.

Jangan mengklaim deadlock sudah mustahil hanya karena terdapat retry transaksi.

C. Database constraint dan invariant

Temuan:
Database belum memiliki constraint agregat yang secara langsung menjaga:
reserved_count + sold_count <= capacity

Revisi:

Evaluasi apakah invariant dapat dipaksakan dengan constraint database yang kompatibel dengan versi MySQL yang digunakan.

Jika memungkinkan, tambahkan constraint melalui migration baru yang aman.

Jangan mengedit migration lama yang sudah pernah digunakan secara destruktif.

Jika constraint agregat tidak dapat diterapkan secara praktis, pastikan invariant dijaga melalui transaksi dan locking yang benar.

Tambahkan test yang membuktikan invariant tetap berlaku pada seluruh jalur registrasi, pembayaran, expiration, pembatalan, dan perubahan kapasitas.

Jangan mengklaim database menjaga invariant jika sebenarnya hanya aplikasi yang menjaganya.

4. P0 — AMANKAN SKRIP CONCURRENCY

Temuan:
Beberapa runner concurrency menggunakan database bernama tetap dan menjalankan:

DROP DATABASE IF EXISTS

Ini berisiko menghapus database yang salah.

Revisi wajib:

Audit seluruh file dalam backend/tests/Concurrency/.

Identifikasi semua perintah destruktif, koneksi database, dan konfigurasi environment.

Hilangkan penggunaan database tetap yang dapat menunjuk ke database development atau production.

Jangan menjalankan skrip lama yang berpotensi menghapus database.

Jangan melakukan reset database lokal saya.

Jangan menggunakan database development sebagai database concurrency test.

Buat mekanisme pengujian yang aman dengan ketentuan:

Database concurrency harus terisolasi dan eksplisit.

Runner harus memeriksa environment sebelum menjalankan operasi apa pun.

Runner harus menolak koneksi ke database production atau development.

Nama database harus memenuhi aturan allowlist yang jelas, misalnya database khusus test dengan suffix _test.

Jika konfigurasi database tidak aman, runner harus berhenti sebelum melakukan perubahan.

Tidak boleh ada DROP DATABASE terhadap database yang tidak dibuat atau dimiliki oleh proses test.

Jika perlu membuat database sementara, gunakan nama unik dan mekanisme cleanup yang hanya menyentuh database sementara tersebut.

Jika tidak dapat menjamin keamanan otomatis, gunakan database test yang harus disiapkan secara eksplisit dan jangan melakukan cleanup destruktif.

Buat dokumentasi cara menjalankan test concurrency secara aman.

5. P0 — BUKTIKAN THE 30% HARD PROBLEM

Ketentuan:
Sebuah event memiliki kuota 5 tiket. Sebanyak 100 mahasiswa mencoba melakukan klaim secara konkuren.

Target wajib:

Tepat 5 klaim berhasil memperoleh alokasi kuota.

95 klaim lainnya ditolak atau tidak memperoleh reservasi.

Tidak terjadi overselling.

Tidak ada counter negatif.

Tidak ada duplikasi registrasi atau tiket.

Counter database sesuai dengan data registrasi, reservasi, dan tiket.

Transaksi yang gagal tidak meninggalkan data parsial.

Tidak ada reservasi atau tiket yang terhitung dua kali.

Sistem tetap konsisten ketika operasi pembayaran, expiration, atau pembatalan terjadi bersamaan.

Jangan hanya membuat test yang memanggil service secara berurutan.

Buat atau perbaiki runner concurrency yang:

Menggunakan proses atau koneksi database yang benar-benar terpisah.

Memiliki mekanisme barrier/rendezvous agar worker siap sebelum dilepas bersama.

Mencatat waktu mulai dan hasil setiap worker.

Memeriksa hasil HTTP atau hasil service.

Memeriksa jumlah registrasi, reservasi, payment, tiket, dan counter.

Memeriksa invariant database setelah seluruh worker selesai.

Memiliki output ringkasan yang dapat digunakan sebagai bukti presentasi.

Untuk event gratis:

Lima klaim sukses harus menghasilkan lima tiket yang valid.

Untuk event berbayar:

Lima klaim sukses harus menghasilkan lima reservasi aktif.

Tiket baru diterbitkan setelah pembayaran simulasi berhasil.

Jangan menyamakan reservasi dengan tiket yang sudah terbit.

Jangan menjanjikan FIFO atau “lima request pertama pasti menang” jika implementasi tidak menjamin urutan tersebut.

Jaminan yang harus dibuktikan adalah batas kuota, integritas transaksi, dan hasil akhir yang konsisten.

6. P1 — PERLUAS PENGUJIAN EDGE CASE

Tambahkan atau perbaiki test untuk skenario berikut.

Registrasi

Kuota tersedia.

Kuota habis.

Event ditutup.

Event belum dibuka.

Registrasi ganda oleh mahasiswa yang sama.

Event dinonaktifkan saat registrasi.

Perubahan kapasitas saat registrasi berlangsung.

Dua atau lebih mahasiswa berebut kuota terakhir.

Pembayaran

Pembayaran berhasil.

Pembayaran gagal.

Pembayaran dilakukan dua kali.

Pembayaran bersamaan dengan expiration.

Pembayaran bersamaan dengan pembatalan.

Reservasi sudah expired.

Reservasi tidak lagi valid ketika pembayaran diproses.

Counter tidak berubah dua kali.

Expiration

Reservasi expired mengembalikan kuota tepat satu kali.

Job expiration berjalan bersamaan dengan payment.

Job expiration dijalankan berulang.

Reservasi yang sudah dibayar tidak ikut expired.

Pembatalan

Pembatalan berhasil.

Pembatalan dilakukan dua kali.

Pembatalan bersamaan dengan pembayaran.

Kuota dikembalikan tepat satu kali.

Tiket yang dibatalkan tidak dapat digunakan untuk check-in.

Check-in

QR valid.

QR tidak valid.

Tiket belum aktif.

Tiket sudah dibatalkan.

Tiket sudah check-in.

Dua petugas mencoba check-in tiket yang sama secara bersamaan.

Petugas tidak ditugaskan ke event.

Admin tidak dapat menggunakan check-in jika aturan sistem memang melarangnya.

Setiap test harus menguji perilaku nyata, bukan hanya status HTTP.

7. P1 — PERBAIKI DOKUMENTASI YANG TIDAK SINKRON

Temuan audit sebelumnya:

ARCHITECTURE.md, RULES.md, dan HARD_PROBLEM.md memiliki klaim urutan locking yang tidak sesuai dengan kode.

HARD_PROBLEM.md mengklaim invariant database lebih kuat daripada yang benar-benar tersedia.

README.md dan dokumentasi runner tidak konsisten mengenai database yang digunakan.

ui-ux-checkpoint.md menyatakan super admin dapat melewati assignment check-in, sedangkan implementasi dan test menyatakan admin tidak dapat melakukan check-in.

TASKS.md memiliki status tugas yang perlu dibandingkan dengan hasil implementasi aktual.

Revisi:

Perbarui dokumentasi setelah implementasi diperbaiki.

Jangan mengubah dokumentasi untuk menutupi bug.

Dokumentasikan strategi locking yang benar-benar diterapkan.

Dokumentasikan batasan FIFO secara jujur.

Dokumentasikan perbedaan event gratis dan event berbayar.

Nyatakan pembayaran sebagai simulasi, bukan gateway nyata.

Sinkronkan aturan check-in dengan kode dan test.

Sinkronkan cara menjalankan concurrency test dengan runner aktual.

Perbarui checklist tugas berdasarkan status yang benar-benar terbukti.

Jangan menandai tugas selesai jika belum memiliki bukti.

Semua dokumentasi harus menggambarkan implementasi final, bukan versi sebelumnya.

8. P1 — FRONTEND TESTING

Temuan:
Frontend belum memiliki test runner otomatis.

Revisi:

Evaluasi kebutuhan test runner yang sesuai dengan Vue 3 dan Vite.

Gunakan solusi yang kompatibel dengan stack saat ini, misalnya Vitest dan Vue Test Utils jika sesuai.

Jangan menambahkan dependency yang tidak diperlukan.

Tambahkan test untuk alur penting:

registrasi dan validasi form;

tampilan status kuota;

state reservasi dan pembayaran;

tampilan tiket;

validasi role dan akses halaman;

check-in dan penanganan error.

Pastikan test tidak hanya menguji komponen presentasional, tetapi juga perilaku dan state penting.

Tambahkan script test ke package.json.

Dokumentasikan cara menjalankan test.

Pastikan frontend build tetap berhasil.

Jika test frontend tidak dapat membuktikan keamanan backend, jangan menggunakannya sebagai pengganti backend authorization test.

9. P1 — CI DAN VALIDASI OTOMATIS

Temuan:
Konfigurasi CI tersedia, tetapi belum ada bukti run terbaru yang terverifikasi.

Revisi:

Periksa .github/workflows/ci.yml.

Pastikan workflow menggunakan database test yang aman dan terisolasi.

Pastikan backend test, Composer audit, frontend test, dan frontend build tercakup.

Pastikan concurrency test tidak menggunakan database development.

Pastikan konfigurasi CI tidak membutuhkan secret lokal yang tidak tersedia.

Perbaiki workflow jika ditemukan masalah.

Jalankan pemeriksaan lokal yang aman.

Jangan mengklaim GitHub Actions berhasil jika workflow belum benar-benar dijalankan di GitHub.

Jika akses GitHub tidak tersedia, siapkan konfigurasi dan laporkan bahwa verifikasi remote masih menunggu push manual saya.

10. P1 — KEAMANAN DAN OTORISASI

Audit ulang:

Role dan permission.

Ownership event.

Penugasan check-in officer.

Pembatasan akses laporan.

Pembatasan akses tiket.

Validasi status tiket.

Validasi status event.

Rate limiting.

Idempotency.

Perlindungan data sensitif.

Validasi input dan output API.

Pastikan:

Mahasiswa tidak dapat mengakses data mahasiswa lain tanpa izin.

Admin organisasi hanya mengelola event organisasinya.

Check-in officer hanya dapat memindai event yang ditugaskan dan telah disetujui.

Role yang dilarang tidak dapat mengakses check-in meskipun memanipulasi request.

Otorisasi selalu dilakukan di backend.

Frontend guard hanya untuk UX, bukan lapisan keamanan utama.

Jangan mengubah aturan bisnis role tanpa membandingkannya dengan dokumentasi dan ketentuan tugas.

11. P2 — DELIVERABLES DAN KESIAPAN PRESENTASI

Pastikan repository final memiliki:

Dokumentasi setup yang benar.

Dokumentasi arsitektur.

Dokumentasi aturan bisnis.

Dokumentasi database.

Dokumentasi concurrency test.

Instruksi pengujian.

Checklist fitur dan acceptance criteria.

Bukti hasil pengujian yang aktual.

Catatan fitur tambahan.

Catatan perbedaan dari brief.

Panduan demo final.

Buat atau perbarui dokumen khusus presentasi/demo jika memang diperlukan.

Demo harus menunjukkan:

Registrasi mahasiswa.

Distribusi tiket berdasarkan kuota.

Skenario kuota hampir habis.

Simulasi pembayaran dan expiration.

QR check-in oleh petugas yang berwenang.

Penolakan check-in yang tidak sah.

Bukti concurrency 100 request dengan kuota 5.

Hasil akhir database yang konsisten.

Jangan membuat bukti test palsu atau mengarang hasil benchmark.

12. ATURAN IMPLEMENTASI

Sebelum mengubah kode:

Periksa git status.

Periksa perubahan lokal yang belum di-commit.

Jangan menghapus atau menimpa perubahan saya.

Jangan melakukan reset Git.

Jangan melakukan git clean.

Jangan mengubah branch.

Jangan melakukan commit.

Jangan melakukan push.

Jangan melakukan deployment.

Jangan mengubah konfigurasi database lokal tanpa persetujuan.

Pertahankan:

Arsitektur yang sudah dipilih.

Struktur folder.

Fitur yang sudah berfungsi.

UI/UX yang telah disetujui.

Kontrak API yang masih valid.

Aturan bisnis yang telah ditetapkan.

Jangan melakukan redesign besar hanya karena ingin membuat kode terlihat berbeda.

Setiap perubahan harus memiliki alasan teknis dan test yang relevan.

13. STRATEGI PELAKSANAAN

Lakukan revisi dalam fase berikut.

Phase 0 — Baseline dan rencana

Verifikasi branch dan git status.

Identifikasi file yang akan diubah.

Buat daftar temuan yang masih valid.

Susun dependency antarperbaikan.

Jangan mengubah file pada fase ini.

Phase 1 — Integritas kuota dan transaksi

Perbaiki update kapasitas.

Tentukan strategi locking global.

Perbaiki alur registrasi, payment, expiration, dan cancellation jika diperlukan.

Tambahkan test integritas dan race condition.

Jalankan test yang aman.

Phase 2 — Concurrency test yang aman

Amankan database runner.

Hilangkan risiko DROP DATABASE pada database tetap.

Tambahkan barrier/rendezvous.

Perbaiki validasi hasil 100 request/5 kuota.

Dokumentasikan cara menjalankan test secara aman.

Jangan menjalankan test pada database lokal yang belum dipastikan aman.

Phase 3 — Test coverage dan keamanan

Lengkapi edge case backend.

Periksa authorization.

Tambahkan frontend test runner dan test penting.

Jalankan test suite yang aman.

Phase 4 — CI dan dokumentasi

Perbaiki CI.

Sinkronkan seluruh dokumentasi.

Perbarui TASKS dan checklist.

Pastikan klaim sesuai bukti.

Phase 5 — Final verification

Jalankan seluruh validasi yang aman.

Periksa git diff.

Periksa tidak ada perubahan yang tidak relevan.

Buat laporan final.

Jangan commit atau push.

Jangan melompati fase jika fase sebelumnya belum stabil.

14. ACCEPTANCE CRITERIA — SEMUA HARUS TERPENUHI

Revisi dianggap selesai hanya jika:

Semua ketentuan wajib tugas memiliki status Sesuai dan bukti.

Tidak ada temuan P0 yang terbuka.

Update kapasitas dan registrasi tidak menyebabkan overselling.

Strategi locking terdokumentasi dan konsisten dengan implementasi.

Concurrency runner aman dan tidak dapat menghapus database development/production.

Test 100 request/5 kuota dapat dijalankan pada database test terisolasi.

Hasil test membuktikan kuota tidak terlampaui.

Test pembayaran, expiration, pembatalan, dan check-in konkuren tersedia.

Test backend relevan lulus.

Frontend test yang ditambahkan lulus.

Frontend build lulus.

CI memiliki konfigurasi valid dan hasil remote diverifikasi jika akses tersedia.

Dokumentasi tidak memiliki klaim teknis yang bertentangan dengan kode.

Tidak ada fitur wajib yang belum terpenuhi.

Semua penambahan dan perbedaan dari brief terdokumentasi.

Tidak ada database atau file saya yang rusak.

Tidak ada perubahan yang belum dilaporkan.

Tidak ada commit, push, atau deployment yang dilakukan.

Jika suatu kriteria tidak dapat diselesaikan karena keterbatasan akses atau membutuhkan keputusan saya, jangan menutupnya secara palsu. Jelaskan hambatan dan berikan opsi yang paling aman.

15. LAPORAN SETELAH REVISI

Setelah seluruh fase selesai, berikan laporan:

A. Ringkasan perubahan

Apa yang diperbaiki dan mengapa.

B. Daftar file yang berubah

Path file dan fungsi perubahan.

C. Temuan audit yang ditutup

Sebutkan setiap temuan dan bukti penyelesaiannya.

D. Hasil pengujian

Tuliskan command, jumlah test, assertion, build, dan hasil aktual.

Bedakan:

test yang benar-benar dijalankan;

test yang hanya tersedia;

test yang belum dijalankan;

CI lokal dan CI remote.

E. Bukti Hard Problem

Jelaskan hasil concurrency 100 request/5 kuota dan kondisi database akhir.

F. Dokumentasi

Daftar dokumen yang disinkronkan.

G. Ketentuan tugas

Berikan checklist final berdasarkan brief.

H. Penambahan dan perbedaan

Daftar fitur tambahan dan keputusan teknis yang berbeda dari ketentuan dasar.

I. Risiko tersisa

Jika masih ada, jelaskan secara jujur dan objektif.

J. Status final

Gunakan salah satu:

Belum selesai.

Selesai dengan catatan.

Seluruh acceptance criteria terverifikasi.

Jangan menggunakan status “sempurna” atau “100% aman” tanpa bukti yang memadai.

INSTRUKSI MULAI

Mulai dari Phase 0 — Baseline dan Rencana.

Setelah baseline selesai, lanjutkan fase implementasi secara berurutan. Jangan berhenti hanya pada rekomendasi; lakukan revisi kode dan test yang memang diperlukan.

Jika menemukan perubahan lokal yang belum di-commit, pertahankan dan jangan menimpanya.

Jika ada operasi database yang berisiko, hentikan operasi tersebut dan siapkan prosedur test yang aman terlebih dahulu.

Tujuan akhir: CampusEvent menjadi final project yang memenuhi ketentuan tugas, kuat pada aspek rekayasa 30%, memiliki bukti pengujian yang valid, dokumentasi yang sinkron, serta siap dipresentasikan dengan percaya diri dan dapat dipertanggungjawabkan secara teknis.

# 37 PROMPT — PENEGASAN KONSEP AKTOR, ORGANISASI, CIO, DAN PEMBAYARAN CAMPUSEVENT

Saya ingin melakukan penegasan dan penyelarasan konsep sistem CampusEvent berdasarkan keputusan final kelompok.

PENTING: Ini bukan instruksi untuk membangun ulang, merombak, atau melakukan refactoring besar terhadap project. CampusEvent telah dikembangkan melalui beberapa tahap dan memiliki banyak implementasi yang sudah disepakati serta diuji.

Tugas Anda adalah memeriksa apakah konsep berikut sudah sesuai dengan implementasi saat ini, kemudian melakukan penyesuaian yang benar-benar diperlukan secara terbatas dan aman.

1. Konsep Pengguna Final

CampusEvent memiliki tiga jenis pengguna utama:

A. Admin CampusEvent

Admin merupakan pengelola sistem CampusEvent secara keseluruhan.

Tanggung jawab:

Mengelola sistem CampusEvent.

Menambahkan dan mengelola data organisasi.

Menetapkan akun CIO sebagai perwakilan organisasi.

Menghubungkan CIO dengan organisasi yang menjadi tanggung jawabnya.

Mengelola administrasi dan pengawasan sistem sesuai kewenangan Admin yang sudah tersedia.

Tidak perlu membuat Organization Admin sebagai role terpisah apabila fungsi pengelolaan organisasi sudah ditangani oleh Admin CampusEvent dan tidak ada kebutuhan fungsional yang mengharuskannya.

B. CIO (Check-in Officer)

CIO merupakan perwakilan organisasi yang ditetapkan oleh Admin CampusEvent.

CIO bukan akun organisasi. Organisasi merupakan data atau entitas dalam sistem, sedangkan CIO adalah pengguna yang mewakili organisasi tersebut.

Tanggung jawab CIO:

Mengakses organisasi dan event yang menjadi tanggung jawabnya.

Melihat daftar peserta yang mendaftar.

Melihat peserta yang membatalkan pendaftaran.

Melihat status pembayaran peserta.

Melihat rekap dan laporan event.

Melakukan scan QR e-ticket ketika peserta hadir.

Memvalidasi tiket dan mencatat kehadiran peserta.

Melihat rekap peserta yang telah check-in.

Hak akses CIO harus dibatasi berdasarkan organisasi dan event yang ditugaskan. CIO tidak boleh otomatis memiliki akses ke seluruh organisasi atau event.

C. Mahasiswa / User

Mahasiswa tetap menggunakan alur dan fitur yang telah disepakati serta diimplementasikan sebelumnya.

Tidak boleh ada perubahan terhadap alur mahasiswa hanya karena penegasan konsep aktor ini.

Pertahankan fitur existing seperti melihat event, registrasi, pengelolaan pendaftaran, e-ticket, pembayaran, dan fitur lain yang sudah menjadi bagian dari implementasi CampusEvent.

2. Konsep Organisasi

Organisasi tidak perlu memiliki akun login tersendiri.

Alur pengelolaan organisasi:

Admin CampusEvent menambahkan organisasi.

Admin menetapkan akun CIO sebagai perwakilan organisasi.

Sistem menghubungkan CIO dengan organisasi yang ditugaskan.

CIO menjalankan operasional event dan melihat laporan sesuai kewenangannya.

Jika implementasi saat ini sudah memiliki mekanisme organisasi dan penugasan CIO yang sesuai, pertahankan implementasi tersebut.

Jangan menghapus data, role, tabel, atau relasi existing secara langsung. Jika terdapat perbedaan antara konsep ini dan implementasi sebelumnya, lakukan analisis terlebih dahulu dan laporkan dampaknya sebelum mengubah kode atau database.

3. Konsep Pembayaran Event

Event CampusEvent dapat memiliki biaya pendaftaran.

Metode pembayaran yang menjadi konsep sistem:

E-wallet.

Transfer bank.

Pembayaran tunai (cash).

Pembayaran merupakan bagian dari alur registrasi dan pengelolaan tiket yang sudah ada.

Ketentuan:

Pertahankan mekanisme reservasi, batas waktu reservasi, kuota, transaksi database, dan pengamanan concurrency yang sudah diimplementasikan.

Jangan mengubah alur registrasi mahasiswa yang telah disepakati.

Jangan mengubah sistem pembayaran menjadi payment gateway sungguhan apabila implementasi saat ini masih berupa simulasi.

Jangan mengklaim bahwa pembayaran e-wallet atau bank sudah terintegrasi secara real-time jika kode belum mendukungnya.

Untuk pembayaran cash, periksa terlebih dahulu bagaimana status pembayaran dan pencatatan transaksi saat ini dirancang.

CIO dapat melihat rekap status pembayaran peserta sesuai hak aksesnya.

Jangan menambahkan fitur pembayaran baru atau mengubah mekanisme pembayaran secara luas tanpa menemukan kebutuhan yang jelas dan melaporkannya terlebih dahulu.

Jika metode pembayaran yang disebutkan belum sepenuhnya didukung implementasi, dokumentasikan perbedaannya dan berikan rekomendasi perubahan minimal. Jangan langsung melakukan perubahan besar.

4. Aturan Perlindungan Implementasi Existing

WAJIB mematuhi aturan berikut:

Jangan membangun ulang CampusEvent dari awal.

Jangan mengganti framework, teknologi, arsitektur, database, atau sistem autentikasi.

Jangan mengubah UI/UX, layout, warna, navigasi, atau desain yang sudah disepakati.

Jangan menghapus fitur existing.

Jangan mengubah alur mahasiswa yang sudah fixed.

Jangan mengubah mekanisme concurrency, reservasi, kuota, pembayaran, dan e-ticket yang sudah benar.

Jangan melakukan refactoring besar hanya untuk menyesuaikan penamaan role.

Jangan menghapus atau mengganti Organization Admin secara langsung sebelum memeriksa penggunaan role tersebut di seluruh sistem.

Jangan mengubah migration yang sudah pernah dijalankan secara sembarangan.

Jangan menjalankan migration destruktif, migrate:fresh, database reset, atau perintah yang berpotensi menghapus data.

Jangan melakukan commit, push, atau deployment.

5. Tahapan Pengerjaan

Tahap 1 — Pemeriksaan

Periksa implementasi existing, termasuk:

Role dan permission.

Relasi organisasi dengan CIO.

Pengelolaan event.

Laporan peserta dan pembayaran.

QR check-in.

Metode pembayaran.

Dokumentasi aktor dan use case.

Jangan mengubah file pada tahap pemeriksaan.

Tahap 2 — Analisis Perbedaan

Buat laporan yang menjelaskan:

Bagian yang sudah sesuai dengan konsep final.

Bagian yang belum sesuai.

File atau modul yang terdampak.

Apakah perubahan benar-benar diperlukan.

Risiko terhadap fitur existing.

Tahap 3 — Penyesuaian Terbatas

Jika terdapat ketidaksesuaian yang jelas, lakukan perubahan minimal dan terarah.

Prioritaskan penyelarasan dokumentasi, role description, use case, dan permission yang memang diperlukan.

Jika perubahan kode berpotensi memengaruhi fitur utama atau database, berhenti terlebih dahulu dan minta persetujuan sebelum melanjutkan.

Tahap 4 — Verifikasi

Setelah perubahan:

Jalankan pengujian yang relevan.

Pastikan mahasiswa tetap menggunakan alur yang sama.

Pastikan CIO hanya dapat mengakses organisasi dan event yang ditugaskan.

Pastikan rekap pendaftaran, pembatalan, pembayaran, dan check-in tetap berfungsi.

Pastikan mekanisme kuota dan concurrency tidak terganggu.

Periksa git diff untuk memastikan tidak ada perubahan yang tidak relevan.

6. Format Laporan Akhir

Laporkan hasil dengan format:

Konsep final yang telah dipahami.

Bagian implementasi yang sudah sesuai.

Bagian yang perlu disesuaikan.

File yang diubah beserta alasannya.

Fitur existing yang dipastikan tetap dipertahankan.

Hasil pengujian.

Temuan yang belum dapat diselesaikan.

Prinsip utama: CampusEvent yang sudah dibangun tetap menjadi fondasi. Penegasan konsep ini hanya untuk memastikan implementasi dan dokumentasi konsisten dengan keputusan kelompok, bukan untuk mengubah seluruh sistem.

# 38 - 