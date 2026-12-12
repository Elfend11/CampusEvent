1. Baca REQUIREMENTS.md, ARCHITECTURE.md, RULES.md, dan TASKS.md, lalu inspeksi repository CampusEvent (struktur folder, framework, dependency, konfigurasi, kondisi Git, branch aktif, perubahan belum di-commit, file/konfigurasi yang belum ada) tanpa membuat, mengubah, menghapus, atau menginstal apa pun; laporkan hasil, temuan, dan rekomendasi langkah berikutnya, lalu berhenti dan tunggu persetujuan.
2. Repository: https://github.com/Elfend11/CampusEvent.git
3. Sebelum Task 1.3, evaluasi temuan F-01 sampai F-13: untuk tiap temuan jelaskan masalah, dokumen/bagian terkait, apakah benar kekurangan dokumentasi atau hanya detail implementasi, dampak ke sistem, dan rekomendasi minimal tanpa mengubah keputusan utama; beri perhatian khusus pada skema database, event gratis, status registrasi/pembayaran, pembatalan, retry pembayaran, Laravel Sanctum, dan penamaan file dokumentasi; periksa juga kesiapan repository lokal untuk membuat branch; jangan mengubah file, membuat migration, menginstal dependency, atau implementasi apa pun; berikan laporan lengkap lalu berhenti dan tunggu persetujuan.
4. Buat branch `docs/architecture-amendment` (jangan ubah main) dan amendemen REQUIREMENTS.md, ARCHITECTURE.md, RULES.md, TASKS.md agar konsisten satu sama lain dengan mempertahankan ketentuan lama yang tidak bertentangan; keputusan: F-01 Event punya location dan category; F-02 Registration punya expires_at dan index gabungan status+expires_at; F-03 tabel event_officers (event_id, user_id, unique gabungan); F-04 event gratis tanpa record pembayaran, reservasi+konfirmasi atomik, sold_count bertambah, reserved_count tidak, tiket langsung dibuat; F-05 status Event DRAFT/PUBLISHED/CLOSED/CANCELLED, Registration PENDING/CONFIRMED/EXPIRED/CANCELLED, Payment PENDING/PAID/FAILED, Ticket ACTIVE/USED/VOID, validasi transisi di backend; F-06 pembatalan mandiri mahasiswa di luar cakupan v1, pembatalan administratif mengikuti aturan transaksi dan pelepasan kuota tanpa double release; F-07 satu akun boleh banyak role, admin organisasi hanya organisasinya, petugas check-in hanya event yang ditugaskan, hak mahasiswa tetap, Super Admin cakupan platform; F-08 satu registration satu payment record, retry memakai record yang sama selama reservasi aktif (transactional, idempotent), PAID tidak diproses ulang/tidak menghasilkan tiket duplikat, pembayaran setelah kedaluwarsa ditolak; F-09 Sanctum Cookie-Based SPA dengan CSRF, session security, cookie sesuai, tanpa token di localStorage; F-10 PHP 8.3.x; F-11 verifikasi advisory Composer 2.9.7 dan versi stabil sebelum upgrade; F-12 pertahankan nama keempat dokumen; F-13 folder kerja utama C:\laragon\www\campusevent, jangan hapus folder lama di OneDrive sebelum diverifikasi; pertahankan reservasi 10 menit, MySQL InnoDB, transaksi, SELECT FOR UPDATE, batas overselling, dan target uji 100 request bersamaan dengan 5 tiket (tepat 5 berhasil, 95 ditolak); jangan mengarang detail teknis, laporkan konflik antar dokumen tanpa memutuskan sepihak; jangan ubah kode implementasi/migration/konfigurasi, jangan instal/upgrade; laporan akhir: branch, dokumen berubah, ringkasan per dokumen, pemeriksaan konsistensi, konflik/keputusan tersisa, status Git; jangan commit/merge/push, lalu berhenti dan tunggu persetujuan.
5. Ubah pola kerja menjadi IMPLEMENTATION-FIRST: baca keempat dokumen utama; branch aktif docs/architecture-amendment, amendemen dokumentasi sudah di-stage (belum commit), belum ada implementasi; gunakan keputusan F-01 sampai F-13; poin terbuka K-1 sampai K-8 jangan menunda implementasi, putuskan saat fitur terkait dicapai; jangan ulang analisis, jangan buat laporan panjang per task, kerjakan TASKS.md berurutan dengan pola buat kode, jalankan tes, perbaiki error; jangan berhenti meminta persetujuan tiap task kecil; hanya untuk keputusan penting yang memengaruhi arsitektur/keamanan/struktur database dan belum ditentukan, ajukan satu pertanyaan singkat; jangan ubah teknologi/arsitektur, jaga keamanan, transaksi, idempotency, concurrency; perbarui TASKS.md sesuai progres; commit bertahap dengan pesan jelas tanpa merge/push; mulai dari Task 1.3 Environment Setup, lanjut ke task berikutnya yang tidak butuh keputusan pengguna; laporan singkat: selesai, tes, hasil, task berikutnya.
6. Lanjutkan implementasi CampusEvent dari progres repository saat ini: baca TASKS.md, kerjakan task berikutnya yang belum selesai dengan Build agent, jangan ulang analisis, jangan buat ulang proyek Laravel/frontend/backend, jangan ubah arsitektur, implementasikan fitur, jalankan tes, perbaiki error, perbarui TASKS.md; jangan commit/push/merge/PR karena Git saya kelola manual; tanyakan satu pertanyaan singkat hanya jika ada keputusan penting yang menghalangi; laporkan singkat: fitur, file berubah, hasil tes, task berikutnya.
7. Lanjutkan pengembangan dari kondisi repository terakhir: baca TASKS.md, implementasikan task berikutnya sesuai REQUIREMENTS.md, ARCHITECTURE.md, RULES.md, TASKS.md; jangan ulang analisis atau buat dokumentasi tak perlu, jangan buat ulang proyek, jangan ubah teknologi/arsitektur, jangan kerjakan task yang sudah selesai atau duplikat; implementasikan sampai berfungsi, uji, perbaiki, perbarui TASKS.md sesuai pekerjaan yang benar-benar selesai; jangan commit/push/merge/PR; ajukan satu pertanyaan singkat hanya jika ada keputusan penting yang menghalangi; hemat token; laporan singkat: fitur, file berubah, hasil tes, task berikutnya.
8. Lakukan FINAL REVIEW implementasi setelah Phase 01–11: periksa kesesuaian dengan keempat dokumen utama; verifikasi hasil tes (jangan klaim berhasil tanpa dijalankan ulang/bukti); periksa keamanan, RBAC, transaksi, concurrency, idempotency, bug kritis; periksa konfigurasi environment dan pastikan tidak ada file rahasia masuk Git; periksa frontend dan backend dapat berjalan; periksa README/dokumentasi sesuai kondisi aktual; jangan tambah fitur, ubah arsitektur, atau refactor besar; jangan commit/push/merge/PR; perbaiki hanya masalah yang jelas tanpa keputusan arsitektur baru; laporan singkat: temuan kritis dan risiko, masalah perlu perbaikan, hasil validasi, status kesiapan (jika tidak ada masalah kritis, nyatakan siap untuk approval); lalu berhenti dan tunggu instruksi.
9. Lanjutkan pengembangan dari kondisi repository terbaru (Integrated Campus Event & Ticketing Management System; branch docs/architecture-amendment; D:\laragon\www\campusevent; Phase 01–11 selesai, Final Review selesai, PR ke main sudah dibuat; Laravel REST API, Vue.js 3 + Vite, MySQL InnoDB): baca REQUIREMENTS.md, ARCHITECTURE.md, RULES.md, docs/TASKS.md; identifikasi pekerjaan belum selesai/kelemahan teknis, prioritaskan keamanan, integritas transaksi, stabilitas backend, konsistensi API, kualitas frontend; pilih satu pekerjaan prioritas tertinggi yang bisa langsung dikerjakan tanpa keputusan tambahan, implementasikan lengkap dengan validasi dan penanganan error, tambah/perbarui automated tests, jalankan test backend/frontend relevan, perbaiki kegagalan, perbarui docs/TASKS.md; jangan ulang fitur selesai, ubah arsitektur utama tanpa alasan kuat, hapus fitur, jalankan migrate:fresh/db:wipe, ubah/hapus data database, atau commit/push/merge/PR; hindari laporan analisis panjang; laporkan singkat: pekerjaan dipilih, file berubah, hasil testing, pekerjaan berikutnya.
10. AUDIT TAHAP 0 (read-only) sebelum pengembangan UI/UX dan email OTP: periksa git status, branch aktif, 5 commit terakhir, perubahan lokal belum di-commit; versi Laravel, PHP, Composer, Node.js, npm, Vue, dependency frontend; bandingkan implementasi dengan keempat dokumen utama; periksa autentikasi, registrasi, login, Sanctum, routing, layout, navigasi, CSS responsif; periksa konfigurasi email tanpa menampilkan isi `.env`; identifikasi selisih kode vs dokumentasi dan apakah source lokal sudah mencakup UI refinement terakhir; keputusan yang sudah disetujui: redesign teal, tampilan mahasiswa bergaya aplikasi modern, dashboard admin bergaya SaaS, mobile dan desktop, Gmail SMTP untuk verifikasi email, OTP hanya untuk registrasi akun baru, pengunjung boleh melihat event tanpa login, pemesanan tiket wajib login, akun lama login tanpa OTP ulang, registrasi baru wajib verifikasi OTP sebelum login; jangan ubah file, jalankan migration, ubah database, instal/hapus dependency, lakukan Git yang mengubah repository (commit, push, merge, checkout, reset), atau tampilkan password/API key/token; output: A Kondisi Git, B Versi environment, C Kondisi frontend/backend, D Kesesuaian dokumentasi-implementasi, E Temuan perbaikan, F Bagian yang sudah benar, G Rekomendasi urutan pengerjaan, plus kesimpulan kesiapan masuk Tahap 1; jangan mulai implementasi sebelum disetujui.
11. TAHAP 1 — SECURITY HARDENING & EMAIL OTP berdasarkan audit read-only, urutan: perbaiki kebocoran email petugas di endpoint event publik (data sensitif hanya untuk role berwenang); pindahkan kredensial database hardcoded dari backend/phpunit.xml ke konfigurasi environment lokal/CI tanpa menampilkan/mengubah kredensial produksi; implementasikan OTP email enam digit dengan Laravel Mail dan Gmail SMTP (simpan hash OTP, masa berlaku, batas percobaan, resend cooldown); registrasi akun baru tidak langsung login dan harus verifikasi email sebelum login; akun lama tetap login tanpa OTP ulang dengan strategi backfill email_verified_at yang aman; buat endpoint register, verify OTP, resend OTP sesuai pola API; tangani kegagalan pengiriman email tanpa meninggalkan akun inkonsisten; tambah pengujian registrasi, OTP valid/salah/kedaluwarsa, resend, rate limit, login akun belum terverifikasi, dan akun lama; aturan: pertahankan Sanctum cookie-based SPA, jangan ubah transaksi tiket/pembayaran/kuota/QR/check-in, jangan migrate:fresh/db:wipe/hapus data, jangan ubah `.env` atau tampilkan secret, jangan commit/push/merge/reset, pertahankan perubahan lokal docs/prompt.md, perbarui dokumentasi terdampak; laporkan file berubah, migration baru, hasil pengujian, risiko tersisa; jangan mulai redesign UI sebelum Tahap 1 diperiksa.
12. Lanjutkan pekerjaan Tahap 1 yang sebelumnya dikerjakan di OpenCode (terminal VS Code) tanpa mengulang dari awal: periksa git status dan semua perubahan lokal, identifikasi bagian Tahap 1 yang selesai/belum, periksa file berubah, migration, konfigurasi, dan test, jangan timpa pekerjaan yang ada, lanjutkan hanya yang belum selesai; lalu review: audit resend OTP saat Gmail SMTP gagal (cooldown dan rate limit tetap berlaku), konsistensi penyimpanan OTP/expiry/attempt limit/idempotency, strategi backfill email_verified_at agar akun lama tetap bisa login, status migration baru (jangan jalankan tanpa memeriksa dampak dan meminta persetujuan); jalankan test relevan (auth, registrasi, OTP, resend, event publik, keamanan) hanya pada database test yang benar tanpa menyentuh development/production; jalankan frontend build; periksa acceptance criteria Tahap 1; larangan: migrate:fresh/db:wipe, hapus data, ubah `.env`/tampilkan secret, commit/push/merge/reset, buang perubahan lokal, redesign UI; perbaiki masalah hanya jika aman dan tanpa perubahan database yang belum disetujui; laporkan kondisi aktual sebelum melanjutkan, lalu hasil tiap pengujian, temuan dan perbaikan, status migration, status Gmail SMTP, acceptance criteria terpenuhi/belum, dan kesimpulan kesiapan Tahap 1.
13. Lakukan FINAL PRE-DEPLOYMENT REVIEW Tahap 1 tanpa fitur baru: review mendalam kedua migration OTP (keamanan backfill email_verified_at untuk akun lama); periksa keamanan penerapan pada database berisi pengguna, organisasi, event, transaksi; periksa dampak ke akun demo, multi-role, administrator; periksa konfigurasi Gmail SMTP dan dokumentasi setup tanpa menampilkan secret; buat panduan konfigurasi Gmail App Password lewat `.env`; pastikan pengiriman OTP memakai konfigurasi yang sesuai dan tidak mencatat OTP plaintext; periksa ulang seluruh perubahan Git agar tidak ada pekerjaan pengguna hilang; batasan: jangan jalankan migration, ubah database, ubah `.env`, commit/push/merge/reset/hapus perubahan, atau mulai redesign UI; laporan: A Risiko migration, B Strategi penerapan aman, C Panduan Gmail SMTP, D File perlu diperbaiki, E Kesiapan penerapan ke development; jangan menyatakan siap jika masih ada risiko belum selesai.
14. Uji Gmail SMTP CampusEvent (Gmail pengirim sudah dikonfigurasi di backend/.env; EmailVerificationService dan EmailVerificationCode sudah ada; jangan ulang implementasi OTP): periksa konfigurasi mail yang dibaca Laravel tanpa menampilkan MAIL_PASSWORD; pastikan MAIL_MAILER=smtp, host smtp.gmail.com, port 587, dan alamat pengirim sesuai; buat pengujian pengiriman nyata memakai Mailable yang ada; kirim satu email tes ke alamat Gmail developer yang sudah dikonfirmasi secara lokal (jangan menebak penerima; jika belum tersedia, tanyakan sebelum mengirim); jangan tampilkan App Password atau OTP di terminal/log/laporan, buat akun, ubah database, jalankan migration, atau commit/push; laporkan apakah koneksi dan pengiriman SMTP berhasil.
15. Investigasi (jangan ubah kode/konfigurasi/data, jangan jalankan migration, jangan tampilkan MAIL_PASSWORD/OTP/rahasia, jangan commit/push): email OTP via Gmail SMTP sudah berhasil diuji manual dengan Mailable App\Mail\EmailVerificationCode, tetapi saat formulir registrasi dikirim frontend menampilkan "Tidak dapat membuat akun. Periksa koneksi ke server."; padahal seharusnya membuat akun pending/unverified, mengirim OTP, lalu mengarahkan ke halaman verifikasi OTP; periksa alur frontend hingga backend, endpoint/route, respons HTTP dan Network/Console jika tersedia, backend/storage/logs/laravel.log, validasi request, database, konfigurasi autentikasi, pemanggilan EmailVerificationService; tentukan penyebab berdasarkan bukti dan apakah gagal sebelum atau sesudah pengiriman OTP; laporkan penyebab utama, file dan baris terkait, bukti error, rekomendasi perbaikan.
16. Tinjau (read-only, jangan jalankan migration, ubah database/data/kode, hapus akun, commit/push) kedua migration OTP yang masih Pending pada database `campusevent`: dampak migration backfill email_verified_at terhadap seluruh akun, khususnya yang belum terverifikasi; keamanan dijalankan pada database development berisi data; kemungkinan akun pending justru ditandai verified; susun urutan penerapan aman; jika perlu perubahan migration, tampilkan usulan dulu; berikan rekomendasi dan tunggu persetujuan.
17. KOREKSI KEPUTUSAN PRODUK: hanya dua jenis akun. (1) Mahasiswa: registrasi mandiri, role STUDENT, wajib verifikasi email OTP sebelum login. (2) Admin Pengelola CampusEvent: dibuat lewat seeder idempotent, role SUPER_ADMIN, email langsung verified, tidak lewat registrasi publik. Ketentuan: satu halaman login untuk keduanya (mahasiswa ke dashboard mahasiswa, admin ke dashboard pengelola); tanpa akun demo dua role; tanpa registrasi publik untuk administrator; hapus seluruh 5 akun lama di database development setelah backup dan pemeriksaan foreign key; pertahankan organisasi, event, dan data non-akun; jangan migrate:fresh/db:wipe; perbaiki migration backfill agar tidak otomatis memverifikasi mahasiswa yang belum OTP; pastikan tabel OTP tersedia sebelum registrasi publik diaktifkan; jangan commit/push; laporkan rencana dan perubahan, dan hentikan penghapusan jika berisiko menghapus data penting.
18. Tahap persiapan (jangan hapus akun, jalankan migration, ubah database/kode; tunggu persetujuan eksplisit sebelum menerapkan): buat backup database `campusevent` yang dapat diverifikasi; klasifikasikan 5 akun lama berdasarkan ID dan role; rencanakan penghapusan akun beserta data terkait setelah memeriksa foreign key dan dampaknya, mempertahankan organisasi, event, dan data non-akun; rencanakan satu akun SUPER_ADMIN lewat seeder idempotent dengan kredensial dari environment lokal (bukan plaintext di repository); mahasiswa tetap mendaftar sendiri dengan OTP; laporkan rencana backup, klasifikasi akun, strategi penghapusan, dan pembuatan akun admin.
19. Saya menyetujui penghapusan seluruh 5 akun lama di database development `campusevent`, termasuk registrasi CONFIRMED dan tiket milik akun ID 8. Urutan: salin backup ke lokasi permanen (mis. `D:\Backup-CampusEvent`) lalu verifikasi ukuran, hash, kelengkapan SQL, dan HENTIKAN jika tidak terverifikasi; hapus kelima akun beserta relasi/data turunannya; pertahankan organisasi, event, dan data non-akun; ubah DatabaseSeeder agar membuat satu SUPER_ADMIN idempotent dan terverifikasi dengan kredensial dari environment lokal; pastikan registrasi publik hanya membuat STUDENT; ubah migration backfill agar tidak otomatis memverifikasi mahasiswa; pastikan migration tabel OTP tersedia dengan urutan aman; satu halaman login mengarahkan SUPER_ADMIN ke dashboard pengelola dan STUDENT ke dashboard mahasiswa; jalankan pengujian backend dan frontend relevan; batasan: jangan migrate:fresh/db:wipe/hapus database, jangan hapus organisasi/event, jangan ubah logika transaksi dan concurrency di luar kebutuhan, jangan tampilkan password/OTP/secret, jangan commit/push, jangan jalankan migration sebelum backup terverifikasi dan dampak diperiksa, hentikan dan laporkan jika ada risiko di luar cakupan; laporkan jumlah akun tersisa, role admin baru, organisasi/event yang dipertahankan, status migration, hasil pengujian, file berubah.
20. UI/UX Refinement Phase 1 — Frontend Audit (AUDIT SAJA, jangan ubah/buat/hapus/pindahkan file, jangan ubah backend/API/database/migration/auth/reservation/payment/ticket/QR/concurrency, jangan commit/push/merge/checkout, jangan mengarang temuan, pertahankan perubahan existing): stack Vue 3, Vite, Composition API, Pinia, Axios, Laravel REST API, MySQL; arah desain: modern, clean, premium, ramah mahasiswa, antarmuka mahasiswa sebagai platform event discovery, admin sebagai dashboard SaaS; warna primary teal #0F766E, dark #115E59, background #F8FAFC, surface #FFFFFF, text #0F172A, muted #64748B, border #E2E8F0, accent #14B8A6; target responsif 360, 390, 768, 1366, 1440px; audit berdasarkan source code: struktur frontend dan routing, layout dan halaman, homepage mahasiswa, event discovery dan detail, My Tickets dan profile, dashboard Super Admin, navigasi admin dan student, responsive design, komponen reusable, konsistensi design system dan warna, loading/error/empty state/feedback, aksesibilitas dasar, halaman/fitur belum tersedia, masalah UI/UX; output laporan: A Current UI Inventory, B UI/UX Issues, C Responsive Issues, D Missing UI Features, E Recommended Refinement Order, F Proposed Phase Breakdown; lalu berhenti dan tunggu persetujuan (fase berikutnya dari Student Homepage dan Event Discovery).
21. Phase 2: UI/UX Transformation (Design Foundation & Student Homepage) — frontend hanya; audit sudah selesai dan frontend dinilai fungsional tetapi belum matang secara visual. Gunakan gambar referensi UI/UX sebagai tolok ukur kualitas, komposisi, hierarki, dan kehalusan, bukan template untuk disalin; CampusEvent harus punya identitas sendiri sebagai platform discovery dan ticketing kampus yang modern, bersih, premium, dengan hierarki visual kuat, spacing dan tipografi tepat, section bervariasi (bukan kartu repetitif), interaksi halus, responsif, aksesibel, konsisten; jangan kembali ke desain biru. Pakai palet teal yang disepakati (boleh warna pelengkap untuk kategori event, ilustrasi, status, dekorasi). Bangun design system: color tokens, typography scale, spacing, radius, shadow, varian tombol, input/form, status badge, aturan responsif, state interaksi, focus state; muat font yang sesuai (Inter boleh). Cakupan: (A) fondasi desain dan primitif (button, card, badge, input, skeleton, empty state, error state, alert, page heading) secukupnya tanpa over-engineering; (B) Student Layout khusus dengan navigasi desktop dan mobile yang dirancang tersendiri (bukan sekadar desktop yang dikecilkan); (C) ganti homepage health-check dengan homepage event discovery untuk mahasiswa (hero, nilai jual jelas, pencarian, kategori, event unggulan/mendatang/gratis, CTA, alur ke detail event) memakai data event backend yang ada, tanpa data/statistik palsu dan dengan fallback yang rapi, health-check dipindah ke lokasi diagnostik/development tanpa merusak fungsinya; (D) komponen homepage sesuai kebutuhan nyata; (E) verifikasi responsif di 360, 390, 768, 1366, 1440px tanpa overflow horizontal, elemen tumpang tindih, navigasi rusak, dengan touch target nyaman. Batasan: jangan ubah backend (logika bisnis, skema, migration, auth, OTP, Sanctum, kontrak API, transaksi registrasi, kuota, pembayaran, expiry, QR, tiket, check-in, concurrency); gunakan endpoint yang ada, jika fitur tak bisa dengan API yang ada tangani dengan baik dan dokumentasikan; jangan ganti arsitektur atau tambah framework UI/dependency besar tanpa justifikasi; inspeksi kode dulu, pertahankan fitur dan perubahan existing, jangan ubah file tak terkait; jangan reset/commit/push/merge/ganti branch/operasi database destruktif/buat migration; hindari duplikasi CSS, komponen monolitik, animasi berlebihan, interaksi tidak aksesibel. Definition of done: fondasi desain koheren, identitas teal konsisten, layout mahasiswa responsif, homepage menjadi discovery nyata dengan data backend, health-check bukan konten utama, responsif terverifikasi di semua breakpoint, auth/route/bisnis/API tetap utuh, state loading/error/empty tertangani, tanpa dependency tak perlu. Laporan akhir: A file diubah/dibuat, B design system, C layout mahasiswa, D desain dan section homepage, E komponen reusable, F perilaku responsif dan breakpoint teruji, G fitur yang dipertahankan, H hasil build/test/verifikasi, I keterbatasan, J rekomendasi Phase 3; jangan lanjut ke Phase 3, berhenti dan tunggu persetujuan.
22. Handover dari OpenCode (kehabisan limit setelah audit frontend) ke Phase 2: jangan asumsikan audit sudah diimplementasikan; verifikasi dulu branch, git status, git diff, perubahan belum commit, commit relevan, struktur frontend, laporan audit jika tersimpan, docs/prompt.md, HomeView.vue, DefaultLayout.vue, App.vue, router, CSS global, komponen reusable, API service dan struktur data event, dependency frontend; verifikasi temuan audit terhadap source (homepage masih health-check, warna masih biru, tak ada design system, student dan admin satu layout, navigasi responsif kurang, komponen reusable minim, event discovery basic, state loading/error/empty kurang, tak ada homepage discovery mahasiswa); laporkan singkat A branch dan status Git, B pekerjaan OpenCode terverifikasi, C perubahan yang harus dipertahankan, D apakah Phase 2 aman dilanjutkan, lalu lanjut implementasi kecuali ada konflik serius/risiko yang perlu persetujuan; jangan reset/discard/revert/overwrite/clean. Lalu kerjakan Phase 2 persis sesuai nomor 21 (arah desain, palet, design system, student layout, homepage discovery dengan data nyata, responsif 360/390/768/1366/1440px, guardrail frontend-only, tanpa dependency tak perlu); verifikasi dengan frontend build, route dan fungsi relevan, verifikasi responsif di browser jika tersedia (bedakan jelas verifikasi source-level vs pengujian browser nyata), identifikasi potensi regresi, pastikan backend dan logika bisnis tidak berubah serta perubahan user terjaga; laporan akhir A handover, B file, C design system, D layout dan navigasi, E homepage, F komponen, G responsif, H build/test, I perilaku terjaga, J keterbatasan, K fase berikutnya; berhenti setelah Phase 2.
23. Diagnosis regresi autentikasi (DIAGNOSIS SAJA, jangan ubah file apa pun termasuk logika auth/OTP/Sanctum/kontrak API/skema, jangan migration/reset database/hapus akun/reset perubahan/commit/push, jangan tampilkan atau minta kredensial): setelah implementasi UI/UX Phase 2, registrasi gagal dengan pesan "Tidak dapat membuat akun. Periksa koneksi ke server." dan login akun lama gagal; dugaan konektivitas frontend/backend, konfigurasi API, atau regresi, tanpa berasumsi. Periksa frontend/src/services/api.js, konfigurasi Axios (baseURL, cookies, credentials, Sanctum), proxy Vite, ketersediaan backend Laravel, route registrasi/login/OTP/user/logout, LoginView, RegisterView, store Pinia auth, router guard dan inisialisasi auth, error console dan perilaku network jika ada, log Laravel, serta apakah perubahan UI Phase 2 menyentuh file auth. Tentukan: apakah frontend bisa menjangkau Laravel, endpoint benar, request gagal sebelum sampai Laravel, status HTTP, log backend, request malformed, keterlibatan cookie/CSRF; laporan: A root cause, B bukti, C endpoint dan status code gagal, D temuan log backend, E file berpotensi bertanggung jawab, F rekomendasi perbaikan minimal, G apakah terkait UI/UX terbaru; berhenti dan tunggu persetujuan.
24. Perbaiki ketidaksesuaian proxy lokal frontend/backend (root cause terkonfirmasi: proxy Vite menargetkan port 8000 yang ditempati mock server Node/OpenCode, padahal Laravel di port 8001; /sanctum/csrf-cookie via proxy 404 sedangkan langsung ke 8001 mengembalikan 204 dengan cookie CSRF/session; POST login/registrasi tak pernah tercapai; frontend diakses lewat 127.0.0.1 sedangkan konfigurasi cookie Laravel memakai localhost). Perbaikan minimal: ubah proxy `/api` dan `/sanctum` di frontend/vite.config.js ke port 8001 dengan mempertahankan penanganan path dan header yang ada tanpa menulis ulang seluruh konfigurasi; gunakan localhost secara konsisten sesuai konfigurasi cookie, tanpa perubahan session/Sanctum/CORS atau cookie-domain kecuali perlu dan didukung temuan; jangan ubah logika login/registrasi/OTP, store auth, controller auth, validasi, kontrak API, skema/isi database, migration, session, Sanctum. Verifikasi: /api/v1/health lewat proxy mencapai Laravel 8001, /sanctum/csrf-cookie lewat proxy menghasilkan respons dan nama cookie yang benar, frontend tidak menjangkau mock server 8000, konsistensi hostname; jangan kirim kredensial nyata, buat akun, atau ubah database; jangan reset/discard/commit/push/merge/ganti branch. Laporan: A file diubah, B perubahan proxy persis, C hasil verifikasi, D apakah mismatch cookie-host teratasi, E cara menjalankan frontend dan backend lokal; berhenti, tanpa perubahan UI lain.
25. Isi 20 event demo realistis (10 gratis, 10 berbayar) untuk pengujian frontend dan demonstrasi (data dummy lokal). Gratis (harga 0): TechTalk: AI di Dunia Pendidikan (Seminar/Technology; AI dalam pembelajaran, riset, akademik); Web Development Starter Workshop (Workshop/IT; dasar HTML, CSS, JavaScript); Speak Up! Public Speaking Class (Workshop/Personal Development; menyampaikan ide, mengatasi gugup, percaya diri); Cyber Security Awareness (Seminar/Technology; phishing, keamanan akun, privasi digital, cyber hygiene); Campuspreneur Talk (Seminar/Entrepreneurship; pengalaman membangun usaha di kampus); Career Preparation Day (Seminar/Career; CV, LinkedIn, portofolio, interview); Student Research Forum (Forum/Academic; presentasi ide penelitian lintas jurusan); Lens of Campus Photography Exhibition (Exhibition/Art; fotografi tema kehidupan kampus); Green Campus Action (Volunteer/Environment; kebersihan dan lingkungan kampus); Acoustic Night: Student Edition (Entertainment/Music; musik akustik dan penampilan kreatif). Berbayar: UI/UX Design Bootcamp (Workshop/Design; 50000; wireframe dan prototype Figma); CodeFest: Coding Challenge (Competition/IT; 35000; logika dan problem-solving); Digital Marketing Masterclass (Workshop/Marketing; 75000; social media, branding, content planning); Photography Fundamentals (Workshop/Photography; 40000; komposisi, pencahayaan, teknik dasar); Startup Idea Competition (Competition/Business; 25000; business model dan pitching); Creative Writing Workshop (Workshop/Literature; 30000; cerita, karakter, dialog, narasi); Data Analytics with Excel (Workshop/Data; 60000; pengolahan data, visualisasi, analisis); Student Leadership Camp (Training/Leadership; 100000; kepemimpinan, teamwork, komunikasi, manajemen organisasi); Robotics & IoT Workshop (Workshop/Technology; 85000; IoT, sensor, prototipe); Campus Music Fest (Festival/Music; 125000; band, musisi lokal, komunitas kampus). Langkah: inspeksi dulu model Event, migration events, skema kategori, logika pembuatan event dan service, logika kuota/reserved_count/sold_count/registrasi/tiket, status dan syarat publikasi, field wajib dan validasi, kepemilikan organisasi, konvensi seeder/factory; jangan asumsikan skema dan jangan ubah skema database. Buat seeder khusus demo sesuai konvensi Laravel yang menghasilkan tepat 20 event (10 gratis, 10 berbayar) dengan judul/deskripsi/kategori/lokasi/kapasitas realistis, tanggal event di masa depan (tersebar beberapa minggu) dengan batas pendaftaran sebelum tanggal event, status dan field valid agar muncul di API event, memakai organisasi valid yang ada jika skema mewajibkan (jangan buat akun/organisasi tak terkait tanpa alasan), gambar placeholder aman jika perlu, lokasi fiktif plausibel di Samarinda; seeder harus idempoten, tidak menghapus/menimpa event nyata, dan memakai penanda stabil untuk membedakan data demo (jika skema tak memungkinkan, laporkan dan usulkan pendekatan aman sebelum mengubah data existing); jangan DB wipe, migrate:fresh, truncate, hapus massal, atau seed registrasi/pembayaran/tiket/QR/check-in; jangan ubah logika transaksi/reservasi. Verifikasi dengan menjalankan seeder yang ditargetkan (bukan seluruh pipeline seeding): tepat 20 event demo, 10 harga 0, 10 harga positif sesuai daftar, semua tanggal di masa depan, event terambil lewat API, tampil di homepage/discovery. Jangan commit/push/merge/ganti branch. Laporan: A file dibuat/diubah, B detail seeder, C jumlah event, D gratis vs berbayar, E distribusi tanggal, F hasil verifikasi, G verifikasi API, H keterbatasan, I perintah persis untuk seed ulang; berhenti, tanpa perubahan UI lain.
26. Audit sinkronisasi menyeluruh dan penyempurnaan frontend/UI/UX CampusEvent (D:\laragon\www\campusevent, branch docs/architecture-amendment): audit, perbaiki dokumentasi yang tidak sinkron, dan implementasikan perbaikan frontend langsung (bukan hanya laporan). Baca dokumentasi relevan (REQUIREMENTS, ARCHITECTURE, RULES, TASKS, docs/, file instruksi agent), tugas asli dan kesepakatan dengan dosen, referensi desain/screenshot, dan perubahan terbaru; jangan menganggap laporan AI sebelumnya sebagai bukti, verifikasi lewat file dan kode. Gunakan antislop.md dari https://github.com/miqdadbadjuber/anti-slop/blob/main/antislop.md (jika belum ada, ambil file raw resminya ke root project, baca seluruhnya) dengan mode DURING dan terapkan prinsip anti-AI-slop secara nyata. Pertahankan arah desain teal yang disepakati (#0F766E, dark #115E59, background #F8FAFC, surface #FFFFFF, text #0F172A, muted #64748B, border #E2E8F0, accent #14B8A6) tanpa terpaku pada warna: UI harus terasa dirancang manusia, berkarakter, dengan komposisi, hierarki, variasi layout, tipografi, spacing, interaksi, dan detail yang purposeful; hindari template dashboard AI, kartu berlebihan, gradient tanpa tujuan, ikon dekoratif berlebihan, heading generik, layout seragam, statistik palsu, copy generik; gunakan referensi desain sebagai acuan bukan template, jangan hilangkan identitas desain yang disukai. Audit dan sinkronkan: homepage, event discovery/search/filter/sort/pagination, event detail, alur registrasi dan pembayaran, akun/profil mahasiswa, layout dan dashboard admin, manajemen event admin, manajemen registrasi/pembayaran, check-in/QR, navigasi, responsif, state loading/error/empty, aksesibilitas, konsistensi komponen; periksa juga ketidaksesuaian kategori event demo dengan filter frontend dan perbaiki konsisten tanpa merusak data. Urutan: audit kondisi aktual dan dokumentasi, identifikasi konflik/fitur belum selesai/UI tidak sinkron/bug, perbaiki dokumentasi yang perlu, lanjutkan implementasi frontend dari bagian yang selesai tanpa mengulang yang benar, tuntaskan bertahap hingga seluruh area relevan konsisten (jangan berhenti di homepage); jangan ubah scope tugas dosen atau tambah fitur tak relevan. Batasan: jangan ubah logika bisnis backend, kontrak API, skema database, auth, OTP, reservation expiry, counter, transaksi InnoDB, SELECT FOR UPDATE, idempotency, QR token, atau alur pembayaran tanpa kebutuhan terbukti, alasan jelas, dan persetujuan; jangan hapus data, migrate:fresh, reset, restore, force push, commit, push; pertahankan semua perubahan; jangan ganti teknologi atau refactor besar tak perlu. Jika ada konflik antara tugas dosen, kesepakatan, dokumentasi, dan kode, utamakan tugas dan kesepakatan yang dapat dibuktikan, catat konflik tanpa keputusan sepihak yang mengubah logika bisnis. Verifikasi dengan build, test relevan, pemeriksaan route dan interaksi, responsif 360/390/768/1366/1440px (overflow, navigasi, form, filter, modal, state, error, aksesibilitas, konsistensi visual), tanpa mengklaim pengujian yang belum dijalankan. Kerjakan mandiri tanpa konfirmasi untuk perbaikan dalam scope. Laporan ringkas: status sinkronisasi, konflik dan penyelesaiannya, file diubah, area UI/UX selesai, area belum selesai beserta alasan, hasil build/test/responsif, status dokumentasi; perubahan tetap di working tree.
27. Lanjutkan sinkronisasi dan penyempurnaan UI/UX CampusEvent yang dimulai OpenCode tetapi terhenti karena limit (D:\laragon\www\campusevent, branch docs/architecture-amendment); jangan mulai dari awal atau ulangi yang selesai: periksa working tree (modified/untracked), dokumentasi, dan kode terkini, identifikasi pekerjaan OpenCode yang selesai dan belum (verifikasi lewat file, bukan laporannya); baca keempat dokumen utama, dokumentasi relevan, instruksi agent, referensi desain, dan antislop.md (ambil dari repository anti-slop yang ditentukan jika belum ada, lalu terapkan); sinkronkan tugas dosen, kesepakatan, dokumentasi, implementasi, dan referensi UI, catat konflik tanpa mengarang keputusan; lanjutkan UI/UX dari titik terakhir, prioritaskan penyelesaian seluruh frontend dalam scope (bukan mengulang homepage/komponen yang selesai), terapkan anti-AI-slop dan pertahankan referensi visual serta identitas teal; jangan ubah backend business logic, database, kontrak API, auth, OTP, payment, reservation, counter, transaksi, idempotency, QR tanpa alasan yang benar-benar perlu; jangan hapus data, reset, restore, commit, push; verifikasi build, test relevan, interaksi, responsif 360/390/768/1366/1440px tanpa mengklaim yang belum dilakukan; bekerja langsung, mandiri, hemat token, tanpa audit panjang ulang; laporan singkat: yang dikerjakan, file diubah, sisa pekerjaan, konflik sinkronisasi, hasil verifikasi; pertahankan semua perubahan.
28. Audit checkpoint terakhir UI/UX CampusEvent (D:\laragon\www\campusevent, branch docs/architecture-amendment) untuk mengetahui pekerjaan AI VS Code kemarin sudah sampai mana, apakah UI/UX benar-benar selesai, dan menyiapkan lanjutan untuk OpenCode: periksa git status, diff, file modified/untracked, dokumentasi, referensi desain, antislop.md, dan implementasi frontend terkini (jangan mengandalkan laporan chat); petakan fase UI/UX selesai/sebagian/belum/perlu revisi tanpa mengulang yang baik. Periksa dan revisi: login/register tambah ikon mata show/hide password yang aksesibel tanpa mengubah autentikasi; gunakan satu homepage publik konsisten untuk mahasiswa dan admin termasuk eksplorasi event tanpa duplikat; bedakan dashboard per role (admin: ringkasan platform dan operasional; mahasiswa: tiket, registrasi, aktivitas pribadi); evaluasi perbedaan Beranda vs Dashboard, pastikan label, route, active state, tujuan jelas dan hilangkan duplikasi membingungkan; audit apakah admin bisa memesan tiket tanpa menambah hak booking SUPER_ADMIN otomatis (ikuti requirement dan role existing; admin yang ingin jadi peserta memakai mekanisme role/akun peserta yang didukung); check-in hanya tampil dan diizinkan untuk role berwenang, menu dan route sesuai permission backend; audit screenshot halaman validasi tiket dan dashboard admin (konsistensi header, menu role, konten dashboard, statistik, responsif) tanpa mengarang statistik atau mengubah logika bisnis. Pertahankan desain referensi, identitas teal, dan anti-AI-slop, tanpa redesign generik atau perubahan besar tak perlu. Jangan ubah backend business logic, kontrak API, database, auth, payment, reservation, counter, transaksi, QR, permission tanpa kebutuhan terbukti; jangan hapus data, reset, restore, commit, push; pertahankan semua perubahan. Setelah audit, perbaiki poin yang jelas dan aman, jalankan build dan test relevan, lalu buat docs/ui-ux-checkpoint.md ringkas berisi: status fase UI/UX (selesai/sebagian/belum/perlu revisi), pekerjaan AI VS Code beserta bukti file, perbaikan sesi ini, sisa pekerjaan untuk OpenCode berurut prioritas, file penting dan instruksi agar OpenCode melanjutkan tanpa mengulang, build/test yang benar-benar dijalankan dan hasilnya; fokus audit, perbaikan poin di atas, dan checkpoint akurat.
29. Lanjutkan penyempurnaan UI/UX CampusEvent dari checkpoint terbaru VS Code (D:\laragon\www\campusevent, branch docs/architecture-amendment): baca docs/ui-ux-checkpoint.md lebih dulu, verifikasi git status, diff, file berubah, jangan ulang audit/implementasi yang selesai; lanjutkan sisa pekerjaan checkpoint dengan fokus final visual review dan penyelesaian UI/UX seluruh area frontend, cocokkan dengan referensi desain asli, antislop.md, tugas dosen, kesepakatan, dokumentasi, dan pastikan desain natural, berkarakter, tidak generik; periksa homepage publik, dashboard admin/mahasiswa, event discovery, detail event, registrasi, akun mahasiswa, admin operations, check-in, navigasi, responsif; perbaiki hanya masalah terbukti tanpa redesign bagian yang sudah baik; periksa keputusan role booking: SUPER_ADMIN tanpa role STUDENT tidak boleh otomatis mendaftar, pastikan sesuai requirement dan dokumentasi (bukan asumsi), jangan ubah permission atau backend business logic lebih jauh tanpa dasar; pertahankan semua perubahan VS Code yang belum commit, jangan reset, restore, hapus file, commit, push; jangan klaim UI/UX selesai sebelum seluruh area dalam scope diperiksa dan hasil verifikasi dicatat; perbarui docs/ui-ux-checkpoint.md berisi status final tiap fase, perubahan baru, sisa pekerjaan, dan hasil test yang benar-benar dijalankan; hemat token dan berhenti setelah checkpoint akurat.
30. Acuan wajib tambahan: materi dosen tentang AI-assisted development / AI engineering yang saya lampirkan; dalam final audit CampusEvent evaluasi project berdasarkan prinsip: requirement menjelaskan intent dan menjadi dasar task, arsitektur, rules; developer memahami kode dan konteks arsitektur untuk maintenance, review, dan menjelaskan keputusan teknis; periksa modularitas fitur, struktur folder, konsistensi coding rules, dan dokumentasi Markdown yang dinamis; AI sebagai alat bantu engineering, bukan pengganti pemahaman, judgment, review, dan tanggung jawab developer; evaluasi testing, keamanan, privasi, technical debt, dependency, lisensi open source, kesiapan deployment; identifikasi trade-off waktu, kualitas, biaya dan risiko ketergantungan AI; periksa kecukupan dokumentasi untuk membantu developer memahami dan melanjutkan pekerjaan; siapkan ringkasan portofolio CampusEvent (tujuan, arsitektur, proses pengembangan, keputusan teknis, pengujian, keamanan, evaluasi); jangan membuat fitur atau dokumen hanya agar terlihat sesuai materi, evaluasi bukti aktual, tandai gap, rekomendasikan perbaikan proporsional, dan bedakan requirement aplikasi dari prinsip proses pengembangan dosen.
31. Tindak lanjuti temuan nyata final audit dan docs/PORTFOLIO.md (jangan ulang audit atau tambah fitur): (1) Dependency security: periksa 5 advisory Composer pada dependency Symfony, baca detail, tentukan versi perbaikan yang kompatibel dengan Laravel dan dependency lain, update terukur tanpa upgrade major, lalu jalankan composer audit dan seluruh backend test; (2) Konsistensi runtime: selaraskan persyaratan PHP di dokumentasi dan composer.json sesuai versi Laravel, dependency, dan lingkungan proyek tanpa mengklaim kompatibilitas yang belum diuji; (3) Dokumentasi setup: perbaiki README backend dan frontend yang masih template dengan langkah lokal yang benar (instalasi dependency, konfigurasi environment, database, migrasi, seeding, menjalankan backend/frontend, testing) tanpa secret/kredensial asli; (4) CI dan deployment: evaluasi CI sederhana untuk backend test dan frontend build sesuai struktur repository dan versi runtime, dokumentasikan kebutuhan deployment (HTTPS, cookie/Sanctum, environment secret, migrasi, backup/restore, monitoring) secara realistis tanpa mengklaim deployment berhasil; (5) Konsistensi dokumentasi: periksa kesesuaian docs/TASKS.md, docs/ui-ux-checkpoint.md, docs/PORTFOLIO.md, README, dan dokumentasi arsitektur, perbarui hanya yang terbukti tidak sinkron, bedakan selesai, belum diuji, dan rekomendasi. Batasan: jangan tambah fitur atau ubah requirement bisnis; jangan ubah alur reservasi, expiry 10 menit, counter, transaksi database, payment confirmation, QR, check-in, role permission kecuali ada bug nyata dengan bukti; jangan hapus/reset/timpa perubahan; jangan buat dokumen kepatuhan kosong atau klaim tanpa bukti; jangan commit/push. Laporan: ringkasan per file, alasan teknis, hasil composer audit, backend test, frontend build, risiko tersisa, langkah manual untuk saya; jika suatu temuan tidak aman diperbaiki otomatis, jelaskan alasan dan rekomendasinya.
32. Final pre-commit review perubahan tindak lanjut audit (hanya daftar temuan: jangan ubah file, perbaiki otomatis, commit, atau push): periksa git diff, file baru, workflow CI, composer.lock, README, docs/DEPLOYMENT.md, docs/PORTFOLIO.md, dan dokumentasi diperbarui; pastikan tidak ada perubahan bisnis/permission tak disetujui, tidak ada secret/password/token/data pribadi ikut tercommit, tidak ada file generated/cache/vendor/node_modules/dist yang seharusnya diabaikan, update dependency konsisten dengan composer.json dan composer.lock, dokumentasi membedakan sudah diuji/belum diuji/rekomendasi, CI tanpa asumsi environment keliru, tidak ada perubahan tidak sengaja atau whitespace error; jika tidak ada temuan, nyatakan siap direview dan di-commit oleh pemilik repository.
33. Tindak lanjuti hanya temuan pre-commit review: bersihkan trailing whitespace dan blank line yang dilaporkan termasuk file untracked; pertahankan riwayat keputusan PHP secara kronologis (jika baseline PHP 8.3 diamendemen menjadi 8.2+, tambahkan amendment baru dengan alasan dan status pengujian tanpa menulis ulang catatan historis); perjelas kalimat versi patch Symfony di docs/PORTFOLIO.md agar sesuai versi paket yang benar-benar terkunci; tinjau password literal pada workflow CI dan pilih pendekatan aman serta valid untuk GitHub Actions tanpa mengganti kredensial service CI dengan secret yang tak tersedia atau membuat workflow gagal; jangan ubah fitur, requirement, permission, alur reservasi/payment/QR/check-in, atau dependency lebih lanjut; jangan commit/push; setelah perubahan jalankan git diff --check, composer validate, composer audit, backend test, frontend build, validasi YAML, dan laporkan hasil aktual serta file berubah.
34. Perbaikan konsistensi navbar admin CampusEvent: masalahnya navbar admin berubah-ubah (halaman Jelajahi Event dalam konteks admin menampilkan 5 menu, Dashboard admin hanya 3 menu utama ditambah menu lain yang muncul terpisah). Buat satu sistem navbar admin konsisten: logo CampusEvent dan badge Pengelola di kiri, menu admin di tengah (Dashboard, Event, Organisasi, Check-in), aksi Lihat situs dan profil admin di kanan; jumlah dan susunan menu tetap di semua halaman admin (jangan menambah menu kondisional per halaman; jika ada menu tambahan yang memang perlu, integrasikan terencana); Jelajahi Event dalam konteks admin memakai navbar admin, bukan navbar publik; Kelola Event dan halaman terkait mengaktifkan menu Event; active state mengikuti halaman tanpa mengubah struktur; pertahankan tinggi, alignment, spacing, tipografi, warna, active state, dan dropdown profil yang konsisten; navbar publik tetap terpisah (menu admin tidak muncul di navbar publik dan sebaliknya); pembatasan akses tetap mengikuti autentikasi dan role (jangan hanya menyembunyikan menu di frontend). Batasan: jangan ubah business logic, API, database, permission, autentikasi; jangan redesign halaman, dashboard, kartu statistik, halaman event, atau komponen lain di luar kebutuhan navbar; gunakan/refactor komponen navbar admin yang ada tanpa duplikasi; jangan hapus fitur navigasi yang masih dibutuhkan; jangan commit/push. Verifikasi: buka seluruh halaman admin dengan akun admin, pastikan susunan menu sama, active state sesuai, Jelajahi Event tidak kembali ke navbar publik, menu publik dan admin terpisah, jalankan frontend build; laporkan file diubah, hasil verifikasi, temuan tersisa. Kerjakan langsung tanpa meminta konfirmasi ulang.
35. Audit dan implementasi fitur Check-in Officer (CIO): audit dulu (jangan anggap sudah ada hanya karena role/route/menu ada) role dan permission termasuk CHECK_IN_OFFICER, model user/organisasi/event/registrasi/tiket/check-in, route frontend dan backend check-in, apakah /check-in benar-benar punya scanner QR atau validasi token, mekanisme pengajuan dan verifikasi admin, hubungan petugas dengan organisasi dan event, status akun/penugasan/riwayat check-in, dan test yang ada; bedakan sudah diimplementasikan, sebagian, belum ada, ada tetapi belum aman/sesuai alur; implementasikan yang belum ada atau belum sesuai. Aturan bisnis: CIO adalah perwakilan resmi organisasi yang memvalidasi tiket event organisasinya; maksimal 1 CIO aktif/terverifikasi per organisasi (validasi di backend dan database/transaksi, bukan hanya frontend); petugas tidak langsung dapat hak scan setelah mengajukan, admin platform harus approve dulu; status minimal pending, approved, rejected; admin dapat melihat daftar petugas, organisasi asal, status, approve/reject, dan menonaktifkan; setelah diverifikasi petugas login dengan akun sendiri, hanya mengakses portal check-in sesuai role, hanya scan untuk event organisasinya, tidak boleh mengakses dashboard super admin, manajemen pengguna, organisasi lain, atau data pembayaran yang tak perlu, tidak boleh mengubah status pembayaran, membuat tiket, atau mengonfirmasi registrasi manual; petugas belum diverifikasi, ditolak, atau dinonaktifkan tidak boleh scan. Portal per role: Admin punya menu pengelolaan petugas (verifikasi, status, penonaktifan) yang tidak muncul di portal mahasiswa/petugas; CIO punya halaman check-in dan riwayat tanpa menu platform, scanner hanya jika terverifikasi dan ada event yang masih memungkinkan check-in (jika tidak ada event aktif tampilkan info jelas, riwayat tetap tersedia); mahasiswa hanya melihat tiket digital dan QR miliknya tanpa akses scanner; pertahankan pemisahan navbar dan route per role tanpa merusak konsistensi navbar sebelumnya. Alur scan: tiket aktif dan memenuhi syarat pembayaran/konfirmasi, mahasiswa menunjukkan QR, petugas login, membuka Check-in, memilih event kewenangannya, memindai dengan kamera; backend memvalidasi token QR, status tiket, event, organisasi, status check-in; valid dan belum dipakai dicatat, sudah check-in ditolak, tidak valid/belum aktif/event tak sesuai/petugas tak berwenang ditolak dengan pesan sesuai; sediakan fallback input token manual dengan validasi backend yang sama; QR tidak berisi data pribadi sensitif dan memakai mekanisme token tiket yang ada. Lifecycle: petugas belum diverifikasi tidak bisa scan; terverifikasi bisa scan selama event kewenangannya memenuhi aturan check-in; event selesai menutup scan otomatis; petugas tetap bisa login dan melihat riwayat read-only (tidak bisa ubah/hapus catatan); petugas sama dapat menangani event organisasi berikutnya sesuai verifikasi dan penugasan; jangan menonaktifkan akun permanen hanya karena satu event selesai; admin dapat menonaktifkan manual dan semua hak scan dicabut; gunakan waktu mulai/selesai event dan aturan check-in yang ada. Keamanan: validasi role dan ownership di backend, tak bisa memanipulasi URL/request untuk scan event organisasi lain, tiket check-in sekali, aman terhadap request bersamaan/duplikat, catatan check-in menyimpan tiket, event, petugas, waktu, response tanpa token rahasia/data pribadi berlebihan, gunakan transaksi dan concurrency sesuai pola backend. Batasan: jangan buat role CHECK_IN_OFFICER duplikat, jangan ubah role Admin dan Mahasiswa sembarangan, jangan ubah logika pembayaran/reservasi/expiry/kapasitas/tiket di luar kebutuhan check-in, jangan reset/restore/hapus data, pertahankan perubahan lokal, jangan commit/push, jangan buat data dummy atau klaim verifikasi yang tak dilakukan. Verifikasi: jalankan backend test dan frontend build, tambah test untuk verifikasi petugas, batas satu petugas per organisasi, ownership event, tiket tidak valid, duplicate scan, event selesai, riwayat read-only; uji role Admin, CIO, Mahasiswa; uji route langsung dan request backend; laporkan file diubah, fitur yang sudah ada, fitur ditambahkan, hasil test, temuan tersisa. Kerjakan sesuai pola repository tanpa konfirmasi ulang.
36. FINAL VERIFICATION Check-in Officer: lanjutkan dari implementasi sebelumnya tanpa mengulang, fokus pemeriksaan, perbaikan bug, penerapan migrasi aman, dan verifikasi end-to-end. (1) Audit perubahan lokal terkait CIO (migration baru, model/relasi, controller/service/middleware/policy/route, frontend portal petugas/verifikasi admin/scanner/riwayat, test), pastikan tidak merusak autentikasi, permission, registrasi, pembayaran, reservasi, expiry, kapasitas, tiket digital, dan jangan hapus/timpa perubahan lokal. (2) Migrasi: migration baru belum diterapkan di development; tinjau isinya, pastikan aman, tak menghapus data, sesuai struktur saat ini, jalankan `php artisan migrate` (jangan migrate:fresh/db:wipe/reset/perintah destruktif), jika gagal analisis dan perbaiki tanpa menghapus data, verifikasi tabel/kolom/index/foreign key/constraint, pastikan batas satu petugas aktif per organisasi dijaga database atau transaksi yang aman, laporkan migration diterapkan. (3) Uji end-to-end dengan akun dan data development yang ada (jangan buat data palsu tanpa kebutuhan atau klaim pengujian yang tak dilakukan): pengajuan petugas (perwakilan organisasi login, mengajukan, status pending, belum bisa scan, admin SUPER_ADMIN melihat pengajuan); verifikasi admin (approve jadi approved/verified, reject dengan alasan jika ada, satu petugas aktif per organisasi, penggantian/penonaktifan mencabut hak scan sebelumnya); portal CIO (login terverifikasi, navbar dan halaman sesuai role, hanya event organisasinya, tanpa akses super admin/organisasi lain, scanner QR dan input manual, izin kamera dan pesan jelas jika tak tersedia); validasi tiket (valid dan aktif, belum dibayar pada event berbayar, tidak valid, event lain, organisasi lain, sudah check-in, petugas belum diverifikasi, dinonaktifkan, event selesai atau check-in ditutup) dengan validasi di backend; event selesai dan riwayat (tak bisa scan, tetap bisa login dan lihat riwayat read-only, event berikutnya bisa ditangani sesuai verifikasi, penonaktifan tak menghapus catatan). (4) Keamanan dan concurrency: request langsung tak lolos permission, event ID tak bisa dimanipulasi, QR/token tanpa data pribadi, duplicate scan ditolak, dua scan bersamaan tak menghasilkan dua check-in, catatan menyimpan petugas dan waktu benar, petugas tak bisa ubah status pembayaran; tambah/jalankan concurrency test jika belum ada. (5) Frontend: portal Admin, CIO, Mahasiswa punya navigasi sesuai role, navbar admin konsisten, navbar publik tanpa menu admin, mahasiswa hanya QR miliknya, petugas punya halaman scan dan riwayat, admin punya halaman verifikasi petugas, state loading/empty/error/success ada, tak ada link ke route tak tersedia. (6) Regression: jalankan seluruh backend test suite (termasuk test lama), frontend build, pemeriksaan format dan diff, test auth/role/tiket/pembayaran/check-in/event lifecycle. Batasan: jangan tambah fitur tak perlu, jangan ubah logika inti tanpa bukti bug, jangan ubah API/schema di luar yang ditetapkan, jangan hapus data development, jangan commit/push, jangan klaim scanner kamera, concurrency, atau end-to-end berhasil jika belum diuji. Laporan: migration diperiksa dan diterapkan, alur berhasil diuji, test dan build beserta hasil aktual, bug ditemukan dan diperbaiki, pengujian belum bisa dilakukan, file berubah, status repository (perubahan lokal, belum commit/push).
37. IMPLEMENTASI FINAL pemisahan registrasi Mahasiswa dan CIO (repo https://github.com/Elfend11/CampusEvent, lokal D:\laragon\www\campusevent). Rancangan final: pengguna memilih jalur registrasi Mahasiswa atau CIO di halaman login/registrasi (entry point, bukan pemberian role bebas); registrasi mahasiswa tetap memakai mekanisme autentikasi final tanpa perubahan; registrasi CIO memakai form dan alur khusus dan wajib diverifikasi SUPER_ADMIN; CIO Pending/Rejected tidak boleh login ke portal petugas, baru bisa login setelah approved; CIO punya dashboard, navigasi, dan portal sendiri berbeda dari mahasiswa dan admin; hapus menu/dropdown "Ajukan Petugas Check-in" dari portal mahasiswa, admin, dan CIO (navbar, dropdown, mobile drawer, layout lain) tanpa sisa atau duplikat, tetapi jangan hapus halaman dan endpoint verifikasi admin yang dibutuhkan; implementasikan menyeluruh di frontend dan backend. Audit dulu (lalu laporkan singkat dan lanjut): Sanctum dan mekanisme token/cookie SPA, registrasi dan login mahasiswa, role STUDENT/CHECK_IN_OFFICER/SUPER_ADMIN, model/migration/controller/service/request/policy/middleware/route terkait CIO, mekanisme pengajuan dan approval CIO yang sudah ada, assignment CIO ke organisasi, dashboard/layout/navbar/dropdown/route frontend, test CIO; jangan buat sistem verifikasi baru terpisah jika approval sudah ada, refactor dan gunakan ulang agar tak ada data/status/role/endpoint ganda. Registrasi CIO: form terpisah dengan field yang memang dibutuhkan menurut struktur data dan aturan bisnis yang ada (jangan mengarang atau menggandakan field), validasi di backend, simpan pengajuan berstatus Pending, hubungkan dengan organisasi yang diajukan, tanpa role aktif CHECK_IN_OFFICER dan tanpa akses portal CIO sebelum approval, tampilkan info menunggu verifikasi admin. Login CIO: Pending ditolak backend dengan respons sesuai, frontend menampilkan pesan menunggu verifikasi, tanpa session/token yang memberi akses CIO; Approved: admin menyetujui, backend menetapkan role CHECK_IN_OFFICER dan mengaktifkan assignment organisasi sesuai aturan, CIO login dan diarahkan ke dashboard CIO; Rejected: tidak boleh login ke portal petugas, tampilkan status penolakan dan info sesuai data, riwayat pengajuan tidak dihapus, status tidak bisa diubah ke Approved lewat frontend/request pengguna; backend tetap sumber otoritas. Verifikasi admin: SUPER_ADMIN melihat daftar dan detail pendaftaran CIO beserta organisasi, status Pending/Approved/Rejected, menyetujui, menolak, dan riwayat verifikasi; approval memakai transaksi database, role CIO hanya diberikan setelah approval berhasil, assignment organisasi valid, maksimal satu petugas aktif per organisasi, cegah race condition approval bersamaan dan assignment ganda; penolakan tidak memberi role dan tidak menghapus data; admin tidak punya menu "Ajukan Petugas". Dashboard dan portal CIO: layout khusus CIO sesuai struktur frontend, menampilkan data aktual (identitas petugas, organisasi diwakili, event tanggung jawabnya, ringkasan check-in, akses ke scanning, riwayat check-in), tanpa dashboard admin/mahasiswa dan tanpa akses manajemen seluruh organisasi, pengguna, pengaturan sistem, pembayaran, laporan global, atau event organisasi lain. Routing dan guard: route mahasiswa hanya untuk mahasiswa, route CIO hanya CIO approved dan aktif, route admin hanya admin berwenang, CIO Pending/Rejected tak bisa membuka route CIO langsung, tak ada akses lintas portal lewat URL, backend memvalidasi role dan status approval di setiap endpoint sensitif, logout dan session/token tetap sesuai autentikasi final (jangan hanya andalkan redirect frontend). Database: periksa apakah perlu migration; jika perlu buat migration baru yang aman dan kompatibel, tak mengubah/menghapus data lama, tak membuat tabel approval/assignment duplikat, tanpa migrate:fresh/reset/perintah destruktif, hanya jalankan migration aman dengan `php artisan migrate`. UI/UX: pilihan registrasi mahasiswa dan CIO jelas dibedakan, form CIO menjelaskan perlu verifikasi admin, status Pending/Approved/Rejected jelas, pesan login Pending/Rejected mudah dipahami, dashboard CIO konsisten dengan identitas CampusEvent, tak ada dropdown kosong/menu duplikat/link ke route tak valid, responsif desktop dan mobile, state loading/empty/error/success, jangan ubah desain mahasiswa tak perlu. Test: mahasiswa tetap bisa daftar dan login seperti sebelumnya; CIO bisa mendaftar lewat form khusus dengan status Pending tanpa role aktif; CIO Pending/Rejected tak bisa login ke portal CIO, Approved bisa dan diarahkan ke dashboard CIO; admin bisa approve/reject, role diberikan setelah approval, satu organisasi tak punya lebih dari satu CIO aktif, approval bersamaan tak menghasilkan assignment ganda; CIO tak bisa akses dashboard mahasiswa/admin atau event organisasi lain, mahasiswa tak bisa akses portal CIO, backend menolak akses ilegal via URL langsung; dropdown mahasiswa/admin/CIO tanpa menu pengajuan CIO, registrasi CIO ditemukan dari halaman registrasi/login, dashboard CIO berbeda dari admin dan mahasiswa. Jalankan backend test suite, test auth/registrasi/approval/CIO, frontend production build, PHP Pint pada file berubah, git diff --check; jangan klaim test atau verifikasi browser yang tak dijalankan. Batasan: jangan ubah fitur mahasiswa final atau token autentikasinya, jangan hapus scanning QR, jangan ubah validasi tiket/pembayaran/reservation expiry/concurrency/idempotency check-in, jangan buat role admin bisa didaftarkan publik, jangan beri role CIO otomatis tanpa approval, jangan buat approval ganda, jangan hapus data/riwayat CIO, jangan commit/push. Laporan akhir: perubahan alur registrasi mahasiswa dan CIO, cara calon CIO mendaftar, cara admin memverifikasi, perilaku login Pending/Approved/Rejected, route dan dashboard CIO, dropdown/menu lama dihapus, perubahan backend/frontend/migration, test yang benar-benar dijalankan dan hasilnya, temuan belum selesai atau perlu uji manual, status Git dan file berubah.
38. Perbaiki dua bug di project CampusEvent yang terbuka (periksa implementasi aktual dulu, kerjakan langsung, bukan hanya rekomendasi). BUG 1 — pergeseran timezone jadwal event: jadwal diinput dalam WITA (UTC+8) tetapi setelah rilis waktu di detail event bergeser sekitar 3 jam (input 05.00 WITA tampil sekitar 02.00); investigasi seluruh alur tanggal/waktu (form tambah/edit event dengan input datetime-local, transformasi tanggal sebelum dikirim Axios, validasi dan pemrosesan tanggal Laravel, penyimpanan database, pengambilan API, formatting di detail event, daftar event, dashboard terkait, konfigurasi timezone Laravel, format payload API, cara JavaScript mem-parsing datetime); tentukan sumber pergeseran dari kode aktual (bukan menambah/mengurangi jam hardcoded); pastikan waktu WITA input admin tetap tampil WITA, waktu mulai/selesai/pendaftaran dibuka/ditutup konsisten, tak ada konversi timezone ganda, format tanggal-waktu konsisten di frontend, event tersimpan tidak berubah waktunya secara tak sengaja, aturan reservasi/batas pendaftaran/validasi waktu event tetap berfungsi, dengan pendekatan timezone konsisten sesuai arsitektur saat ini. BUG 2 — menu Akun Saya belum tersedia: periksa dropdown navigasi semua role (STUDENT, SUPER_ADMIN/ADMIN sesuai implementasi, CHECK_IN_OFFICER) dan tambahkan menu Akun Saya/Profil untuk pengguna login; tiap role membuka profil miliknya sendiri memakai identitas dari autentikasi yang ada; jangan buat sistem autentikasi atau tabel pengguna baru, jangan tampilkan menu khusus role lain, pertahankan dropdown/layout/navigasi existing, implementasikan halaman profil sesuai struktur frontend jika belum ada, dan jangan menambahkan menu pengajuan CIO ke dropdown (pendaftaran CIO tetap lewat registrasi publik). Batasan: jangan migrate:fresh/reset/truncate/hapus data, jangan ubah alur autentikasi mahasiswa final, jangan rusak approval CIO, reservasi, pembayaran, QR ticket, check-in, jangan commit/push. Setelah perbaikan jalankan test backend relevan, frontend build, pemeriksaan diff; laporkan file diubah, akar masalah timezone, solusi, hasil test, dan bagian yang perlu diuji manual di browser.
39. Pisahkan kewenangan Admin/Pengelola dan CIO berdasarkan dua screenshot (validasi tiket dan dashboard admin): masalah saat ini portal Admin/Pengelola memiliki menu Check-in dan halaman validasi tiket (pemilihan event, scan QR, input token, tombol Validasi dan check-in) yang seharusnya hanya untuk CIO. Admin/Pengelola: hilangkan menu Check-in dari navigasi, tak boleh membuka halaman validasi lewat URL langsung, tak boleh scan QR/input token/check-in, tetap punya fitur pengelolaan yang ada, fokus pada pengelolaan dan pemantauan laporan, jangan hapus fitur laporan. CIO: menu Check-in tetap ada, halaman validasi hanya untuk role CHECK_IN_OFFICER yang aktif dan disetujui, hanya memilih event yang ditugaskan lewat assignment aktif, bisa scan QR atau token manual, melihat info tiket dan validasi/check-in sesuai aturan, tak bisa akses event organisasi lain atau yang tak ditugaskan, dashboard CIO tetap menampilkan organisasi aktif, event ditugaskan, riwayat check-in. Pembatasan backend wajib (jangan hanya sembunyikan menu): periksa dan perbaiki route frontend dan navigation guard, middleware/otorisasi backend, policy/service akses check-in, endpoint daftar event untuk check-in, endpoint scan QR dan validasi token; pastikan Admin/Pengelola tak bisa check-in lewat API langsung dan akses check-in operasional hanya untuk CIO aktif, disetujui, dengan assignment event valid. Pertahankan validasi tiket berbayar dan status tiket, pencegahan check-in ganda, validasi event berlangsung, keamanan token QR, riwayat kehadiran, mekanisme assignment CIO, alur autentikasi mahasiswa/admin/CIO, dan kewenangan pengelolaan event/organisasi yang tak terkait. Test: CIO aktif dan ditugaskan bisa check-in; CIO tanpa assignment tidak; CIO organisasi lain tidak; Admin/Pengelola tak bisa akses halaman dan endpoint check-in; Admin tetap bisa akses laporan; Student tak bisa check-in. Jalankan backend test, frontend build, Pint, git diff --check; jangan migrate:fresh/reset/operasi destruktif, jangan commit/push; kerjakan langsung dan laporkan file diubah dan hasil pengujian.
40. MASTER PROMPT revisi menyeluruh final project CampusEvent berdasarkan hasil audit repository 4 Desember 2026 dan ketentuan Vibe Coding Final Project Tema 2 (Pendaftaran Event & Tiket Kampus); deadline masih lama sehingga seluruh ketentuan wajib dipenuhi, temuan audit diselesaikan, rekayasa diperkuat, dokumentasi disinkronkan, pengujian dapat dibuktikan; ini IMPLEMENTASI REVISI (bukan sekadar laporan) berdasarkan pemeriksaan kode aktual dan stabilitas project. Konteks: repo lokal D:\laragon\www\campusevent, monorepo; Vue.js 3 + Vite, Laravel REST API, MySQL InnoDB, Sanctum; fitur: manajemen event, registrasi mahasiswa, distribusi e-ticket berdasarkan kuota, reservasi sementara event berbayar, simulasi pembayaran, e-ticket QR, check-in oleh petugas disetujui dan ditugaskan, dashboard dan laporan; verifikasi dulu informasi ini. Sumber kebenaran: dokumen tugas asli jika tersedia di workspace (sumber utama ketentuan akademis; jika tidak ada atau ambigu catat sebagai perlu konfirmasi, jangan mengarang atau ubah ketentuan agar implementasi salah terlihat benar), docs/REQUIREMENTS.md, ARCHITECTURE.md, RULES.md, TASKS.md, HARD_PROBLEM.md, README.md, backend/README.md, frontend/README.md, docs/DEPLOYMENT.md, docs/PORTFOLIO.md, serta seluruh backend, frontend, migration, test, dan CI relevan. P0 integritas kuota: (A) perubahan kapasitas event belum memakai transaksi dan locking yang sama dengan registrasi; telusuri EventController, UpdateEventRequest, EventService jika ada, RegistrationService, semua jalur perubahan kapasitas; gunakan transaksi dan locking, baca ulang kapasitas dan counter setelah event dikunci, tolak penurunan kapasitas di bawah tiket terjual plus reservasi aktif, pastikan reserved_count + sold_count <= capacity, jangan andalkan data sebelum transaksi atau frontend, tambah test race update kapasitas vs registrasi; (B) urutan locking: dokumentasi mengklaim konsisten tetapi registrasi, pembayaran, expiration, pembatalan memakai urutan berbeda; petakan semua transaksi yang menyentuh event/registration/payment/ticket/attendance, tentukan strategi urutan locking global yang aman, refactor semua alur yang berinteraksi (bukan satu service saja), jaga idempotency dan aturan bisnis, tambah test transaksi berlomba, dokumentasikan alasan teknis jika ada lock berbeda dan buktikan tak ada deadlock/inkonsistensi, jangan klaim deadlock mustahil hanya karena ada retry; (C) constraint database: belum ada constraint agregat reserved_count + sold_count <= capacity; evaluasi constraint yang kompatibel dengan versi MySQL, jika mungkin tambahkan lewat migration baru yang aman (jangan edit migration lama secara destruktif), jika tak praktis jaga invariant lewat transaksi dan locking, tambah test invariant di registrasi, pembayaran, expiration, pembatalan, perubahan kapasitas, dan jangan klaim database menjaga invariant jika hanya aplikasi. P0 amankan skrip concurrency: audit backend/tests/Concurrency/, identifikasi perintah destruktif (DROP DATABASE IF EXISTS pada database bernama tetap), koneksi, dan konfigurasi environment; hilangkan database tetap yang bisa menunjuk ke development/production, jangan jalankan skrip lama berisiko atau reset database lokal, jangan pakai database development; mekanisme baru: database concurrency terisolasi dan eksplisit, runner memeriksa environment sebelum operasi apa pun, menolak koneksi ke production/development, nama database lolos allowlist jelas (mis. suffix _test), berhenti jika konfigurasi tak aman, tak ada DROP DATABASE terhadap database yang bukan dibuat/dimiliki proses test, jika membuat database sementara pakai nama unik dengan cleanup hanya untuk database tersebut, jika keamanan otomatis tak terjamin pakai database test yang disiapkan eksplisit tanpa cleanup destruktif, dokumentasikan cara menjalankan test concurrency dengan aman. P0 buktikan Hard Problem 30%: event kuota 5 tiket dengan 100 mahasiswa klaim konkuren; wajib tepat 5 berhasil memperoleh alokasi, 95 ditolak/tak dapat reservasi, tanpa overselling, counter negatif, duplikasi registrasi/tiket, counter sesuai data, transaksi gagal tak meninggalkan data parsial, tak ada hitung ganda, tetap konsisten saat pembayaran/expiration/pembatalan bersamaan; bukan test yang memanggil service berurutan; buat/perbaiki runner dengan proses atau koneksi database terpisah, barrier/rendezvous agar worker dilepas bersamaan, pencatatan waktu mulai dan hasil tiap worker, pemeriksaan hasil HTTP/service, jumlah registrasi/reservasi/payment/tiket/counter, invariant setelah selesai, output ringkasan sebagai bukti presentasi; event gratis: lima klaim sukses menghasilkan lima tiket valid; event berbayar: lima klaim sukses menghasilkan lima reservasi aktif, tiket terbit setelah pembayaran simulasi berhasil (reservasi bukan tiket); jangan menjanjikan FIFO jika tak dijamin, yang dibuktikan adalah batas kuota, integritas transaksi, hasil akhir konsisten. P1 edge case test (uji perilaku nyata, bukan hanya status HTTP): registrasi (kuota tersedia/habis, event ditutup/belum dibuka, registrasi ganda mahasiswa sama, event dinonaktifkan saat registrasi, perubahan kapasitas saat registrasi, berebut kuota terakhir); pembayaran (berhasil, gagal, dua kali, bersamaan dengan expiration, bersamaan dengan pembatalan, reservasi sudah expired, reservasi tak valid saat diproses, counter tak berubah dua kali); expiration (kuota kembali tepat sekali, job bersamaan dengan payment, job berulang, reservasi sudah dibayar tak ikut expired); pembatalan (berhasil, dua kali, bersamaan dengan pembayaran, kuota kembali tepat sekali, tiket dibatalkan tak bisa check-in); check-in (QR valid/tidak valid, tiket belum aktif/dibatalkan/sudah check-in, dua petugas bersamaan pada tiket sama, petugas tak ditugaskan, admin tak bisa check-in sesuai aturan). P1 dokumentasi tak sinkron: ARCHITECTURE.md, RULES.md, HARD_PROBLEM.md mengklaim urutan locking tak sesuai kode; HARD_PROBLEM.md mengklaim invariant database lebih kuat dari kenyataan; README.md dan dokumentasi runner tak konsisten soal database; ui-ux-checkpoint.md menyatakan super admin bisa melewati assignment check-in padahal implementasi dan test melarang admin check-in; status TASKS.md perlu dibandingkan dengan implementasi; perbarui dokumentasi setelah implementasi diperbaiki (jangan mengubah dokumentasi untuk menutupi bug), dokumentasikan strategi locking yang benar-benar diterapkan, batasan FIFO jujur, perbedaan event gratis dan berbayar, pembayaran sebagai simulasi (bukan gateway nyata), aturan check-in sesuai kode dan test, cara menjalankan concurrency test sesuai runner aktual, checklist tugas berdasarkan status terbukti (jangan tandai selesai tanpa bukti). P1 frontend testing: belum ada test runner; evaluasi dan gunakan solusi kompatibel Vue 3/Vite (mis. Vitest dan Vue Test Utils) tanpa dependency tak perlu, test alur penting (registrasi dan validasi form, tampilan status kuota, state reservasi dan pembayaran, tampilan tiket, validasi role dan akses halaman, check-in dan penanganan error) yang menguji perilaku dan state (bukan hanya presentasional), tambah script test di package.json, dokumentasikan, pastikan build tetap berhasil, dan jangan jadikan test frontend pengganti test otorisasi backend. P1 CI: periksa .github/workflows/ci.yml, pastikan database test aman dan terisolasi, mencakup backend test, Composer audit, frontend test, frontend build, concurrency test tak memakai database development, tak butuh secret lokal yang tak tersedia, perbaiki jika bermasalah, jalankan pemeriksaan lokal aman, jangan klaim GitHub Actions berhasil sebelum benar-benar dijalankan (jika akses GitHub tak ada, laporkan verifikasi remote menunggu push manual saya). P1 keamanan dan otorisasi: audit role dan permission, ownership event, penugasan CIO, akses laporan, akses tiket, validasi status tiket dan event, rate limiting, idempotency, perlindungan data sensitif, validasi input/output API; pastikan mahasiswa tak bisa akses data mahasiswa lain, admin organisasi hanya event organisasinya, CIO hanya event yang ditugaskan dan disetujui, role terlarang tak bisa check-in meski memanipulasi request, otorisasi selalu di backend (guard frontend hanya UX), jangan ubah aturan bisnis role tanpa membandingkan dengan dokumentasi dan ketentuan tugas. P2 deliverables dan presentasi: repository final punya dokumentasi setup, arsitektur, aturan bisnis, database, concurrency test, instruksi pengujian, checklist fitur dan acceptance criteria, bukti hasil pengujian aktual, catatan fitur tambahan, catatan perbedaan dari brief, panduan demo final (registrasi mahasiswa, distribusi tiket berdasarkan kuota, skenario kuota hampir habis, simulasi pembayaran dan expiration, QR check-in petugas berwenang, penolakan check-in tak sah, bukti concurrency 100 request/kuota 5, hasil akhir database konsisten); buat/perbarui dokumen presentasi/demo jika perlu; jangan membuat bukti test atau benchmark palsu. Aturan implementasi: periksa git status dan perubahan lokal, jangan hapus/timpa perubahan, jangan reset Git, git clean, ubah branch, commit, push, deployment, atau ubah konfigurasi database lokal tanpa persetujuan; pertahankan arsitektur, struktur folder, fitur berfungsi, UI/UX disetujui, kontrak API valid, aturan bisnis; tanpa redesign besar; setiap perubahan punya alasan teknis dan test relevan. Fase: Phase 0 baseline dan rencana (verifikasi branch dan git status, daftar file dan temuan valid, dependensi antarperbaikan, tanpa ubah file); Phase 1 integritas kuota dan transaksi (kapasitas, locking global, registrasi/payment/expiration/cancellation, test integritas dan race, jalankan test aman); Phase 2 concurrency test aman (amankan database runner, hilangkan risiko DROP DATABASE, barrier, validasi 100 request/5 kuota, dokumentasi, jangan jalankan pada database lokal yang belum aman); Phase 3 coverage dan keamanan (edge case backend, otorisasi, frontend test runner dan test penting, jalankan suite aman); Phase 4 CI dan dokumentasi (perbaiki CI, sinkronkan dokumentasi, perbarui TASKS dan checklist, klaim sesuai bukti); Phase 5 final verification (validasi aman, periksa git diff tanpa perubahan tak relevan, laporan akhir, tanpa commit/push); jangan lompat fase jika sebelumnya belum stabil. Acceptance criteria (semua terpenuhi): ketentuan wajib berstatus Sesuai dengan bukti, tak ada P0 terbuka, update kapasitas dan registrasi tak menyebabkan overselling, strategi locking terdokumentasi dan konsisten dengan kode, runner concurrency aman (tak bisa menghapus database development/production), test 100 request/5 kuota bisa dijalankan di database test terisolasi dan membuktikan kuota tak terlampaui, test pembayaran/expiration/pembatalan/check-in konkuren tersedia, test backend relevan dan frontend test lulus, frontend build lulus, CI valid (hasil remote diverifikasi jika akses tersedia), dokumentasi tak bertentangan dengan kode, tak ada fitur wajib belum terpenuhi, penambahan dan perbedaan dari brief terdokumentasi, tak ada database/file saya rusak, tak ada perubahan tak dilaporkan, tak ada commit/push/deployment; jika kriteria tak bisa diselesaikan karena akses atau butuh keputusan saya, jangan tutup secara palsu, jelaskan hambatan dan opsi paling aman. Laporan akhir: A ringkasan perubahan dan alasan, B file berubah dan fungsinya, C temuan audit ditutup beserta bukti, D hasil pengujian (command, jumlah test, assertion, build, hasil aktual; bedakan dijalankan, tersedia, belum dijalankan, CI lokal vs remote), E bukti Hard Problem 100 request/5 kuota dan kondisi database akhir, F dokumen disinkronkan, G checklist ketentuan tugas, H penambahan dan perbedaan dari brief, I risiko tersisa jujur, J status final (Belum selesai / Selesai dengan catatan / Seluruh acceptance criteria terverifikasi; jangan pakai "sempurna" atau "100% aman" tanpa bukti). Mulai dari Phase 0 lalu lanjut berurutan hingga implementasi dan test selesai; jika ada operasi database berisiko, hentikan dan siapkan prosedur test aman dulu; tujuan: final project memenuhi ketentuan, kuat pada aspek rekayasa 30%, bukti pengujian valid, dokumentasi sinkron, siap dipresentasikan dan dapat dipertanggungjawabkan.
41. Penegasan konsep aktor, organisasi, CIO, dan pembayaran CampusEvent berdasarkan keputusan final kelompok (bukan membangun ulang, merombak, atau refactor besar; periksa kesesuaian konsep dengan implementasi lalu lakukan penyesuaian terbatas dan aman). Aktor: (A) Admin CampusEvent mengelola sistem secara keseluruhan, menambah dan mengelola data organisasi, menetapkan akun CIO sebagai perwakilan organisasi dan menghubungkannya dengan organisasi, serta administrasi dan pengawasan sesuai kewenangan yang ada; Organization Admin tak perlu role terpisah jika fungsinya sudah ditangani Admin CampusEvent dan tak ada kebutuhan fungsional. (B) CIO adalah perwakilan organisasi yang ditetapkan Admin (bukan akun organisasi; organisasi adalah entitas data) yang mengakses organisasi dan event tanggung jawabnya, melihat peserta mendaftar, peserta membatalkan, status pembayaran, rekap dan laporan event, scan QR e-ticket, memvalidasi tiket dan mencatat kehadiran, melihat rekap peserta check-in; hak akses dibatasi organisasi dan event yang ditugaskan (tidak otomatis ke semua). (C) Mahasiswa/User tetap memakai alur dan fitur yang sudah disepakati dan diimplementasikan (melihat event, registrasi, pengelolaan pendaftaran, e-ticket, pembayaran, dll.) tanpa perubahan akibat penegasan ini. Organisasi: tanpa akun login sendiri; alur: Admin menambahkan organisasi, menetapkan akun CIO sebagai perwakilan, sistem menghubungkan CIO dengan organisasi, CIO menjalankan operasional event dan melihat laporan sesuai kewenangan; jika mekanisme organisasi dan penugasan CIO sudah sesuai, pertahankan; jangan hapus data, role, tabel, atau relasi existing, dan jika ada perbedaan, analisis dan laporkan dampak sebelum mengubah kode atau database. Pembayaran: event dapat berbiaya; konsep metode: e-wallet, transfer bank, tunai (cash) sebagai bagian alur registrasi dan tiket yang ada; pertahankan reservasi, batas waktu, kuota, transaksi database, dan pengamanan concurrency; jangan ubah alur registrasi mahasiswa, jangan ubah simulasi menjadi payment gateway sungguhan, jangan klaim e-wallet/bank terintegrasi real-time jika kode tak mendukung; untuk cash periksa dulu rancangan status pembayaran dan pencatatan transaksi saat ini; CIO melihat rekap status pembayaran sesuai hak akses; jangan tambah atau ubah mekanisme pembayaran secara luas tanpa kebutuhan jelas dan pelaporan dulu; jika metode belum didukung penuh, dokumentasikan perbedaannya dan beri rekomendasi perubahan minimal. Perlindungan implementasi: jangan bangun ulang proyek, ganti framework/teknologi/arsitektur/database/autentikasi, ubah UI/UX/layout/warna/navigasi yang disepakati, hapus fitur existing, ubah alur mahasiswa fixed, ubah concurrency/reservasi/kuota/pembayaran/e-ticket yang benar, refactor besar hanya untuk penamaan role, hapus atau ganti Organization Admin sebelum memeriksa penggunaannya di seluruh sistem, ubah migration yang sudah dijalankan sembarangan, jalankan migration destruktif/migrate:fresh/reset database, atau commit/push/deployment. Tahap: (1) Pemeriksaan tanpa ubah file (role dan permission, relasi organisasi-CIO, pengelolaan event, laporan peserta dan pembayaran, QR check-in, metode pembayaran, dokumentasi aktor dan use case); (2) Analisis perbedaan (yang sudah sesuai, belum sesuai, file/modul terdampak, apakah perubahan benar-benar perlu, risiko ke fitur existing); (3) Penyesuaian terbatas dan minimal, prioritaskan penyelarasan dokumentasi, deskripsi role, use case, dan permission yang perlu, dan jika perubahan kode berpotensi memengaruhi fitur utama atau database berhenti dan minta persetujuan; (4) Verifikasi (jalankan pengujian relevan, mahasiswa tetap alur sama, CIO hanya akses organisasi dan event yang ditugaskan, rekap pendaftaran/pembatalan/pembayaran/check-in tetap berfungsi, kuota dan concurrency tak terganggu, periksa git diff tanpa perubahan tak relevan). Laporan akhir: konsep final yang dipahami, bagian sudah sesuai, bagian perlu disesuaikan, file diubah beserta alasan, fitur existing yang dipastikan dipertahankan, hasil pengujian, temuan belum selesai. Prinsip: CampusEvent yang sudah dibangun tetap fondasi; penegasan ini hanya untuk menyelaraskan implementasi dan dokumentasi dengan keputusan kelompok.
42. Periksa dan lengkapi penanganan tampilan penolakan pendaftaran tiket pada frontend CampusEvent berdasarkan implementasi backend yang sudah ada. Fokus hanya pada fitur ini, jangan mengubah alur, fitur, atau bagian lain yang sudah selesai.

Periksa integrasi frontend dengan endpoint pendaftaran dan pastikan respons HTTP 409 Conflict akibat kapasitas tiket habis ditangani dengan benar.

Jika tampilan penolakan belum tersedia, buat UI yang jelas, informatif, dan konsisten dengan design system CampusEvent. Tampilkan pesan bahwa tiket/event sudah habis dan pendaftaran tidak berhasil, serta sediakan tindakan yang relevan seperti kembali ke halaman event.

Jika tampilan sudah tersedia, cukup perbaiki bagian yang belum sesuai; jangan membuat tampilan duplikat.

Pastikan pesan penolakan berasal dari respons backend, bukan hanya validasi stok di frontend. Jangan menampilkan error teknis mentah kepada pengguna.

Pastikan state loading, tombol submit, dan pesan error ditangani dengan baik agar pengguna tidak mengirim request berulang secara tidak sengaja.

Jangan mengubah backend, database, mekanisme concurrency, transaksi, locking, atau aturan kapasitas yang sudah terbukti benar.

Jangan menjalankan ulang pengujian concurrency atau mengubah data database. Pengujian 100 request dengan kapasitas 5 tiket sudah berhasil, menghasilkan 5 request sukses, 95 request ditolak dengan status 409, dan tidak terjadi overselling.

Setelah selesai, lakukan pemeriksaan frontend yang relevan dan laporkan file yang diubah serta hasil verifikasi. Jangan commit, push, atau deploy.

Kerjakan langsung pada kode yang ada. Jangan hanya memberikan rekomendasi atau menuliskan contoh kode terpisah.
43. # TAHAP 1 — REPOSITORY SAFETY & BASELINE CHECKPOINT
## Project: CampusEvent

Kamu bertugas melakukan pengamanan kondisi awal repository CampusEvent sebelum pekerjaan pengembangan lanjutan dilakukan.

**Lokasi proyek yang diharapkan:**
`D:\laragon\www\campusevent`

Fokus pekerjaan HANYA pada pengamanan repository dan pembuatan laporan kondisi awal. Jangan melakukan audit arsitektur, audit fitur, perubahan dokumentasi, atau implementasi fitur baru pada tahap ini.

## A. TUJUAN

Pastikan kondisi repository saat ini diketahui dan aman sebelum pekerjaan berikutnya dimulai.

Kita harus mengetahui:
1. Branch Git yang sedang aktif.
2. Status seluruh perubahan Git.
3. File yang sudah berubah, baru dibuat, atau dihapus.
4. Apakah ada pekerjaan yang belum di-commit.
5. Apakah repository memiliki kondisi yang layak dijadikan checkpoint.
6. Apakah database lokal dapat diamankan melalui backup.
7. Apakah konfigurasi penting proyek terlindungi.

## B. LANGKAH PENGERJAAN

### 1. Verifikasi lokasi proyek
- Pastikan direktori kerja benar-benar merupakan repository CampusEvent.
- Periksa keberadaan `.git`.
- Jangan berpindah ke repository lain.
- Jika lokasi tidak ditemukan, hentikan pekerjaan dan laporkan.

### 2. Periksa kondisi Git
Jalankan pemeriksaan berikut:
- `git status`
- `git status --short`
- `git branch --show-current`
- `git branch`
- `git log -5 --oneline`
- `git diff --stat`
- `git diff --name-status`
- `git diff --cached --stat`
- `git diff --cached --name-status`

Periksa juga apakah ada file untracked.

Identifikasi perubahan yang:
- Sudah dimodifikasi.
- Baru dibuat.
- Dihapus.
- Sudah masuk staging area.
- Belum masuk staging area.

Jangan hanya menampilkan status. Jelaskan apa arti kondisi tersebut terhadap keamanan pekerjaan selanjutnya.

### 3. Periksa perubahan yang belum diamankan
- Identifikasi apakah ada perubahan yang belum di-commit.
- Jangan menganggap perubahan tersebut tidak penting.
- Jangan menghapus, menimpa, mengembalikan, atau membersihkan perubahan.
- Jangan menjalankan `git reset --hard`, `git clean`, `git checkout --`, atau perintah lain yang berpotensi menghilangkan pekerjaan.
- Jangan melakukan stash secara otomatis.
- Jangan mengubah isi file untuk merapikan repository.

Jika ditemukan perubahan yang belum di-commit, tampilkan daftar file dan jelaskan bahwa perubahan tersebut harus dipertahankan.

### 4. Tentukan strategi checkpoint Git
Periksa apakah kondisi repository memungkinkan dibuatkan checkpoint.

Ketentuan:
- Jangan membuat commit secara otomatis.
- Jangan melakukan push.
- Jangan mengubah branch aktif tanpa persetujuan.
- Jangan menggabungkan branch.
- Jangan menghapus branch.
- Jika working tree bersih, rekomendasikan pembuatan branch checkpoint khusus sebelum implementasi.
- Jika working tree memiliki perubahan, jangan membuat checkpoint yang berpotensi mencampurkan pekerjaan lama dengan pekerjaan baru.
- Jelaskan tindakan yang paling aman berdasarkan kondisi aktual.

Pengguna akan menentukan dan melakukan commit/push sendiri kecuali memberikan instruksi berbeda secara eksplisit.

### 5. Periksa konfigurasi penting
Identifikasi keberadaan konfigurasi seperti:
- `.env`
- `.env.example`
- Konfigurasi database.
- Konfigurasi backend.
- Konfigurasi frontend.
- `.gitignore`.

Ketentuan:
- Jangan menampilkan nilai password, token, API key, credential database, atau informasi rahasia lainnya.
- Jangan menyalin isi `.env` ke laporan.
- Pastikan file rahasia tidak berisiko ikut masuk ke Git.
- Jangan mengubah konfigurasi apa pun.

### 6. Backup database lokal
Periksa konfigurasi database secara aman tanpa mengungkap credential.

Jika database lokal CampusEvent dapat diidentifikasi dan diakses:
- Identifikasi nama database yang digunakan.
- Periksa konektivitas database.
- Buat backup database lengkap menggunakan metode yang sesuai dengan lingkungan yang tersedia.
- Simpan backup di luar direktori repository, bukan di dalam folder proyek.
- Gunakan nama file yang jelas dan mencantumkan identitas proyek serta waktu backup.
- Pastikan hasil backup tidak kosong dan dapat dibaca.
- Laporkan lokasi file backup dan ukuran file.

Jika database tidak dapat diakses:
- Jangan membuat database baru.
- Jangan mengubah konfigurasi koneksi.
- Jangan menjalankan migration.
- Jangan menghapus atau mengubah data.
- Laporkan kendala dan langkah manual yang diperlukan.

Jangan melakukan restore database pada tahap ini.

### 7. Amankan konfigurasi dan file penting
- Pastikan `.env` tetap berada di luar version control.
- Pastikan backup tidak tersimpan di dalam repository.
- Jangan mengunggah file backup atau konfigurasi rahasia ke Git.
- Jangan mengubah `.gitignore` tanpa persetujuan.
- Jangan menyalin file rahasia ke lokasi yang tidak aman.

## C. LARANGAN MUTLAK

Pada tahap ini, DILARANG:
1. Mengubah source code.
2. Membuat atau menghapus file aplikasi.
3. Mengubah migration.
4. Mengubah struktur database.
5. Menjalankan migration atau seeder.
6. Menghapus data.
7. Mengubah sistem autentikasi.
8. Mengubah konfigurasi proyek.
9. Melakukan commit atau push.
10. Melakukan deployment.
11. Memulai audit tahap berikutnya.
12. Mengimplementasikan desain Admin, CIO, Staff, atau User.

Tahap ini hanya bertujuan mengamankan kondisi proyek.

## D. FORMAT LAPORAN WAJIB

Setelah pemeriksaan selesai, berikan laporan dengan struktur berikut:

### 1. Identitas Repository
- Lokasi proyek:
- Status repository:
- Branch aktif:
- Commit terakhir:

### 2. Kondisi Git
- Working tree:
- Jumlah file modified:
- Jumlah file untracked:
- Jumlah file deleted:
- Perubahan staged:
- Perubahan unstaged:
- Daftar file yang memiliki perubahan:

### 3. Status Keamanan Pekerjaan
- Apakah terdapat pekerjaan yang belum di-commit?
- Apakah ada risiko kehilangan perubahan?
- Apakah aman membuat checkpoint?
- Rekomendasi tindakan:

### 4. Status Konfigurasi
- `.env` tersedia atau tidak:
- `.env` terlindungi Git atau tidak:
- `.env.example` tersedia atau tidak:
- Konfigurasi penting lainnya:
- Catatan keamanan tanpa menampilkan credential:

### 5. Status Backup Database
- Nama database:
- Status koneksi:
- Status backup:
- Lokasi backup:
- Ukuran file:
- Hasil verifikasi backup:

Jika tidak berhasil, jelaskan alasan dan tindakan yang dibutuhkan.

### 6. Status Akhir Tahap 1
Pilih salah satu:
- AMAN — seluruh pengamanan berhasil.
- AMAN DENGAN CATATAN — ada hal yang perlu diselesaikan sebelum melanjutkan.
- BELUM AMAN — ada kondisi yang mengharuskan pekerjaan dihentikan sementara.

### 7. Rekomendasi Langkah Berikutnya
Berikan hanya tindakan yang diperlukan untuk menyelesaikan Tahap 1.

Jangan mulai Tahap 2.

## E. KRITERIA SELESAI

Tahap 1 baru dinyatakan selesai apabila:
- Kondisi repository sudah diketahui.
- Semua perubahan yang belum di-commit sudah teridentifikasi dan dipertahankan.
- Tidak ada tindakan destruktif yang dilakukan.
- Strategi checkpoint sudah jelas.
- Konfigurasi rahasia terlindungi.
- Backup database berhasil diverifikasi atau kendala backup sudah diketahui dan ditangani.

**PENTING:**
Jangan mengarang hasil pemeriksaan. Semua laporan harus berdasarkan kondisi repository yang benar-benar diperiksa.

Jika ada langkah yang tidak dapat dilakukan, nyatakan secara transparan. Jangan mengklaim berhasil hanya karena perintah sudah dijalankan.

Setelah laporan selesai, BERHENTI. Tunggu instruksi pengguna sebelum melanjutkan ke tahap berikutnya.
:::

44. TAHAP 1 — FINALISASI REPOSITORY SAFETY

Project: CampusEvent

Lanjutkan pekerjaan dari hasil audit read-only Tahap 1 sebelumnya.

Lokasi repository:
D:\laragon\www\campusevent

A. KEPUTUSAN PENGGUNA YANG SUDAH FINAL

Gunakan keputusan berikut sebagai acuan:

CampusEvent menggunakan lisensi MIT.

Pemegang hak cipta pada LICENSE adalah 2026 Elfend11.

File LICENSE disetujui untuk dipertahankan dan dipersiapkan sebagai bagian repository.

docs/PRIVACY_POLICY.md dipertahankan sebagai DRAF kebijakan privasi.

Kebijakan privasi belum boleh dinyatakan sebagai kebijakan final atau resmi berlaku untuk production karena informasi operator, dasar hukum, masa retensi, kontak resmi, dan beberapa informasi operasional masih membutuhkan konfirmasi.

Jangan mengubah keputusan tersebut.

B. KONDISI REPOSITORY YANG SUDAH DIAUDIT

Enam file berikut telah diidentifikasi dan harus dipertahankan:

File

Kondisi

docs/TASKS.md

Modified

docs/prompt.md

Modified

frontend/src/views/events/EventDetailView.test.js

Modified

frontend/src/views/events/EventDetailView.vue

Modified

LICENSE

Untracked

docs/PRIVACY_POLICY.md

Untracked

Perubahan pada empat file modified merupakan pekerjaan sebelumnya yang belum di-commit.

Jangan menimpa atau mengembalikan perubahan tersebut.

Backup database telah berhasil dibuat dan diverifikasi pada pemeriksaan sebelumnya. Tidak perlu membuat backup ulang jika tidak ada alasan teknis yang mengharuskannya.

C. RUANG LINGKUP PEKERJAAN

Kerjakan hanya finalisasi dokumentasi dan validasi perubahan yang sudah ada.

1. Finalisasi LICENSE

Pertahankan isi lisensi MIT yang sudah ada.

Pastikan pemegang hak cipta tetap 2026 Elfend11.

Jangan mengganti lisensi.

Jangan membuat salinan LICENSE lain.

Jangan mengubah metadata package yang tidak berkaitan.

2. Finalisasi status PRIVACY POLICY

Periksa docs/PRIVACY_POLICY.md.

Pertahankan isinya sebagai draf.

Berikan penanda yang jelas bahwa dokumen merupakan draft dan masih membutuhkan konfirmasi sebelum digunakan sebagai kebijakan resmi.

Jangan mengarang nama operator, badan hukum, alamat, kontak, dasar hukum, masa retensi, atau informasi yang belum tersedia.

Pertahankan bagian yang sudah sesuai dengan implementasi aktual.

Jangan menghapus informasi yang masih berguna.

Jangan mengklaim bahwa seluruh kewajiban hukum atau operasional sudah terpenuhi.

3. Sinkronisasi dokumentasi

Periksa dan selaraskan:

docs/TASKS.md

docs/PORTFOLIO.md, jika relevan dan memang masih memuat informasi yang bertentangan.

docs/PRIVACY_POLICY.md

LICENSE

Fokus pada inkonsistensi yang telah ditemukan:

docs/TASKS.md memiliki pernyataan berbeda mengenai ketersediaan LICENSE dan kebijakan privasi.

docs/PORTFOLIO.md masih menyatakan LICENSE tidak tersedia.

Status penetapan lisensi sekarang sudah disetujui.

Kebijakan privasi tersedia sebagai dokumen draf, bukan kebijakan final.

Ketentuan:

Jangan menulis ulang seluruh dokumen.

Ubah hanya bagian yang diperlukan.

Pertahankan struktur, terminologi, checklist, dan riwayat dokumentasi.

Jangan mengubah status tugas lain tanpa bukti.

Jangan mengubah docs/prompt.md karena isinya sudah diputuskan untuk dipertahankan.

4. Validasi perubahan frontend yang sudah ada

Periksa implementasi yang sudah ada pada:

frontend/src/views/events/EventDetailView.vue

frontend/src/views/events/EventDetailView.test.js

Jangan membuat ulang implementasi.

Validasi hal berikut:

Penanganan HTTP 409 ketika kuota acara habis.

Pesan dari backend ditampilkan dengan benar.

Tombol kembali ke halaman event berfungsi sesuai implementasi.

Data event dan registrasi diperbarui setelah penolakan kuota.

Pencegahan pengiriman registrasi ganda.

Penanganan error 5xx tanpa menampilkan pesan teknis mentah.

Perilaku error lain tetap dipertahankan.

Jalankan pengujian frontend yang relevan berdasarkan script yang tersedia pada frontend/package.json.

Setelah itu jalankan build frontend.

Jika pengujian gagal:

Identifikasi penyebab sebenarnya.

Jangan langsung mengubah kode tanpa analisis.

Jangan memperbaiki dengan menghapus atau melemahkan test.

Laporkan kegagalan dan rekomendasi perbaikannya.

5. Pemeriksaan akhir repository

Jalankan pemeriksaan:

git status --short

git diff --check

git diff --stat

git diff --name-status

Pastikan:

Enam file pekerjaan sebelumnya tetap ada.

Tidak ada file yang tidak sengaja terhapus.

Tidak ada perubahan konfigurasi rahasia.

Tidak ada file backup database yang masuk repository.

Tidak ada perubahan yang tidak berkaitan dengan ruang lingkup Tahap 1.

D. LARANGAN

Pada tahap ini dilarang:

Membuat fitur organisasi, CIO, atau Staff.

Mengubah autentikasi dan otorisasi.

Mengubah migration atau struktur database.

Mengubah mekanisme transaksi dan concurrency.

Mengubah kapasitas registrasi.

Mengubah pembayaran, tiket, atau check-in.

Menghapus atau mengganti implementasi yang sudah ada.

Melakukan restore database.

Menjalankan migration atau seeder.

Melakukan commit atau push.

Mengubah branch.

Memulai audit Tahap 2.

Jangan melakukan tindakan Git yang berpotensi menghilangkan pekerjaan yang belum di-commit.

E. FORMAT LAPORAN

Setelah selesai, berikan laporan:

1. Hasil Finalisasi LICENSE

Status dan perubahan yang dilakukan.

2. Hasil Finalisasi PRIVACY POLICY

Status draf dan informasi yang masih membutuhkan konfirmasi.

3. Sinkronisasi Dokumentasi

Daftar file yang diubah, bagian yang diselaraskan, dan alasan perubahan.

4. Validasi Frontend

Test yang dijalankan.

Jumlah test berhasil/gagal.

Hasil build.

Jika gagal, jelaskan penyebabnya.

5. Kondisi Git Terakhir

Branch aktif.

Daftar file modified.

Daftar file untracked.

File yang terhapus jika ada.

Hasil git diff --check.

6. Status Akhir Tahap 1

Pilih:

SIAP CHECKPOINT.

BELUM SIAP CHECKPOINT.

Berikan alasan berdasarkan hasil pemeriksaan aktual.

7. Instruksi Tindakan Pengguna

Jika siap checkpoint, berikan daftar file yang direkomendasikan untuk di-commit dan langkah Git yang perlu dilakukan pengguna.

Jangan melakukan commit atau push sendiri.

F. INSTRUKSI PENUTUP

Kerjakan hanya ruang lingkup Tahap 1.

Jangan mengulang audit enam file dari awal karena hasil audit sebelumnya sudah tersedia.

Jangan memulai Tahap 2.

Setelah seluruh pekerjaan dan laporan selesai, berhenti dan tunggu persetujuan pengguna.

45. PROMPT 07 — DECISION CLOSURE & FINAL SCOPE BASELINE CAMPUS EVENT

Bertindaklah sebagai Senior Software Architect, Product Analyst, dan Application Security Architect untuk proyek CampusEvent.

1. Konteks

Repository:
D:\laragon\www\campusevent

Branch kerja yang diharapkan:
checkpoint/pre-stage2-2026-12-12

Tahap sebelumnya sudah selesai:

Stage 1: Repository Safety & Checkpoint.

Stage 2: Repository Structure Audit.

Stage 3: Database Schema & Migration Audit.

Stage 4: Backend API, Business Logic & Authorization Audit.

Stage 5: Frontend, Role Navigation & API Integration Audit.

Stage 6: Target-State Architecture & Implementation Roadmap.

Gunakan hasil audit tersebut dan keputusan produk yang sudah disepakati sebagai sumber utama. Jangan mengulang audit Stage 1–6.

2. Tujuan

Susun keputusan final untuk seluruh 10 Open Decisions pada laporan Stage 6.

Hasil tahap ini harus menjadi Final Scope Baseline yang akan digunakan sebagai acuan implementasi backend, database, frontend, testing, dan dokumentasi.

Jangan langsung mengimplementasikan keputusan. Tugasmu adalah menganalisis, merekomendasikan, memeriksa konsistensi, dan menyusun baseline.

3. Aturan Produk yang Tidak Boleh Diubah Sepihak

Pertahankan keputusan berikut:

Identitas dan aktor

Pengguna publik mendaftar menggunakan email.

Signup publik hanya menghasilkan akun User biasa.

Admin tidak dapat dibuat melalui signup publik.

CIO adalah pengelola utama organisasi.

Staff merupakan petugas yang ditugaskan pada event tertentu.

Satu akun dapat menjadi User, CIO, dan Staff dalam konteks berbeda.

Jangan menggunakan satu kolom role eksklusif sebagai satu-satunya sumber otorisasi.

Organisasi

Organisasi terdiri atas organisasi formal dan komunitas umum.

Keduanya memiliki hak pengelolaan setara setelah disetujui.

Pengajuan hanya dapat dilakukan oleh perwakilan yang berwenang.

Pengaju tetap menjadi User biasa selama pengajuan belum disetujui.

Admin menyetujui atau menolak pengajuan.

CIO diberikan kepada pengaju setelah organisasi disetujui.

Satu organisasi memiliki satu CIO utama.

Transfer CIO harus melalui proses formal dan verifikasi Admin.

Admin

Admin mengelola platform, statistik agregat, pengajuan organisasi, dan keputusan administratif yang memang menjadi kewenangannya.

Admin tidak otomatis memperoleh akses ke daftar peserta, data check-in, dan operasi internal organisasi.

Staff

CIO mengundang Staff untuk event dalam organisasinya.

Undangan harus diterima secara eksplisit.

Status assignment mencakup pending, accepted, rejected, dan revoked.

Hanya assignment accepted yang memberikan akses.

Hanya CIO organisasi terkait yang dapat mencabut assignment.

Pencabutan satu assignment tidak memengaruhi assignment lain.

Staff hanya dapat melihat dan mencari peserta event tugasnya, memvalidasi tiket, serta melakukan check-in.

Staff tidak dapat mengubah event, data peserta, atau mengelola Staff.

Registrasi dan pembayaran

Pertahankan:

Pembayaran tetap simulasi.

Transaksi dan SELECT FOR UPDATE.

Proteksi overselling dan inventory counter.

Reservasi berbayar dengan expiry 10 menit.

Idempotency pembayaran dan penerbitan tiket.

Aturan registrasi event gratis dan berbayar.

Mekanisme concurrency yang telah diuji.

Jangan mengubah aturan ini dalam baseline.

4. Analisis 10 Open Decisions

Bahas setiap keputusan berikut secara terpisah.

Untuk masing-masing keputusan, tampilkan:

Kondisi saat ini.

Pilihan yang memungkinkan.

Rekomendasi final.

Alasan bisnis dan teknis.

Dampak pada database.

Dampak pada backend API dan authorization.

Dampak pada frontend.

Dampak terhadap data lama dan kompatibilitas.

Acceptance criteria yang dapat diuji.

Status: RECOMMENDED, NEEDS OWNER APPROVAL, atau BLOCKED.

D-01 — Status organisasi

Tentukan makna status ACTIVE, INACTIVE, dan SUSPENDED.

Tentukan:

Perbedaan INACTIVE dan SUSPENDED.

Siapa yang dapat mengubah status.

Dampaknya terhadap event terbit.

Dampaknya terhadap registrasi baru.

Nasib registrasi, pembayaran, tiket, dan check-in yang sudah ada.

Prosedur aktivasi kembali.

Jangan menganggap status lama INACTIVE memiliki arti tertentu tanpa bukti.

D-02 — Bukti pengajuan organisasi

Tentukan:

Jenis bukti untuk organisasi formal.

Jenis bukti untuk komunitas umum.

Apakah dokumen wajib atau dapat digantikan bukti aktivitas.

Batas ukuran dan format file yang direkomendasikan.

Penyimpanan privat.

Siapa yang boleh melihat dokumen.

Retensi dan penghapusan dokumen.

Jangan mengharuskan komunitas umum memiliki badan hukum atau SK formal.

D-03 — Pengajuan ganda dan pengajuan ulang

Tentukan:

Apakah satu User boleh memiliki beberapa pengajuan pending.

Bagaimana mendeteksi pengajuan organisasi yang sama.

Aturan pengajuan ulang setelah ditolak.

Apakah pengajuan lama disimpan.

Apakah pengajuan yang disetujui dapat diajukan kembali.

D-04 — Pembuatan organisasi oleh Admin

Tentukan apakah Admin boleh membuat organisasi secara manual untuk kebutuhan bootstrap atau seluruh organisasi harus melalui pengajuan User.

Jika manual creation diperbolehkan, jelaskan:

Batas penggunaannya.

Kewajiban pencatatan alasan.

Penetapan CIO.

Audit trail.

Cara mencegah jalur ini menjadi bypass approval.

D-05 — Transfer CIO

Tentukan:

Siapa yang dapat memulai transfer.

Apakah CIO lama harus menyetujui.

Apakah calon CIO wajib menerima.

Peran Admin dalam verifikasi.

Kapan hak CIO lama dicabut.

Bagaimana jika CIO lama tidak aktif atau tidak dapat dihubungi.

Bagaimana histori transfer dicatat.

D-06 — Undangan Staff

Tentukan:

Apakah undangan hanya untuk akun yang sudah terdaftar.

Apakah undangan melalui email dapat diberikan kepada calon pengguna yang belum memiliki akun.

Masa berlaku undangan.

Aturan undangan ulang setelah rejected, expired, atau revoked.

Apakah histori assignment harus dipertahankan.

Bagaimana jika event dibatalkan atau organisasi disuspensi.

Pastikan satu User tetap dapat menjadi Staff di banyak event.

D-07 — Pembatalan administratif

Tinjau perbedaan aturan lama pada RULES.md dengan target kewenangan baru.

Tentukan:

Apakah Admin dapat membatalkan registrasi sebagai pengecualian.

Apakah CIO dapat membatalkan registrasi event organisasinya.

Apakah User dapat membatalkan registrasi sendiri.

Dampak pembatalan pada reserved_count dan sold_count.

Dampak terhadap payment dan ticket.

Pencatatan alasan dan audit trail.

Jangan membuat perubahan yang menyebabkan kuota dilepas dua kali atau merusak histori pembayaran.

D-08 — Pemetaan data legacy

Analisis pemetaan:

SUPER_ADMIN

STUDENT

ORGANIZATION_ADMIN

CHECK_IN_OFFICER

organization_members

check_in_officer_applications

organization_check_in_officers

event_officers

Jangan memetakan semua ORGANIZATION_ADMIN menjadi CIO secara otomatis.
Jangan memetakan semua CHECK_IN_OFFICER menjadi Staff secara otomatis.

Tentukan:

Data yang perlu diverifikasi.

Pemetaan yang aman.

Data ambigu yang memerlukan review manual.

Strategi kompatibilitas.

Strategi migrasi additive.

Kriteria sebelum tabel legacy boleh dihentikan penggunaannya.

Ingat bahwa database aktual sebelumnya belum berhasil diverifikasi karena MySQL tidak berjalan. Jangan mengklaim mengetahui data aktual.

D-09 — Akses metadata organisasi oleh Admin

Tentukan informasi organisasi yang boleh dilihat Admin di luar data pengajuan dan status organisasi.

Pisahkan:

Metadata platform yang diperlukan.

Informasi internal organisasi.

Data peserta dan transaksi.

Informasi yang dibutuhkan khusus untuk audit keamanan.

Jangan memberikan akses internal secara berlebihan.

D-10 — Perubahan email

Tentukan:

Apakah email baru harus diverifikasi ulang.

Kapan email lama diganti.

Bagaimana OTP dikirim dan divalidasi.

Bagaimana sesi aktif ditangani.

Bagaimana mencegah pengambilalihan akun.

Dampaknya terhadap undangan Staff dan notifikasi.

5. Pemeriksaan Konsistensi Lintas Keputusan

Setelah menganalisis seluruh keputusan, lakukan pemeriksaan konflik.

Pastikan:

Tidak ada dua sumber kebenaran untuk CIO.

Tidak ada role global Staff yang memberi akses lintas event.

Tidak ada jalur pembuatan organisasi yang melewati approval tanpa kontrol.

Tidak ada akses Admin yang bertentangan dengan batas privasi.

Status organisasi konsisten pada listing, detail, registrasi, pembayaran, dan check-in.

Suspensi tidak menghapus histori transaksi.

Transfer CIO tidak meninggalkan hak akses lama.

Undangan Staff tidak memberikan akses sebelum accepted.

Pembatalan registrasi tidak merusak inventori.

Migrasi legacy tidak memberikan privilege secara keliru.

6. Final Scope Baseline

Susun hasil keputusan menjadi baseline yang memuat:

Tujuan dan batas sistem.

Definisi aktor dan kewenangannya.

Identity dan authorization model.

Organization lifecycle.

CIO lifecycle.

Staff lifecycle.

Organization status lifecycle.

Registration, cancellation, payment, ticket, dan check-in rules.

Privacy dan data access boundaries.

Legacy compatibility dan migration principles.

Daftar fitur yang termasuk scope.

Daftar fitur yang tidak termasuk scope.

Acceptance criteria final.

Daftar keputusan yang masih memerlukan persetujuan pemilik produk.

Beri setiap keputusan ID yang konsisten agar dapat dirujuk pada tahap implementasi.

7. Prioritas dan Keterbatasan

Jangan mengarang kondisi database aktual.

Jangan menganggap rekomendasi sebagai keputusan yang sudah disetujui pemilik produk.

Jika ada keputusan yang tidak dapat diselesaikan berdasarkan informasi tersedia, tandai NEEDS OWNER APPROVAL.

Jangan menghapus atau mengganti aturan lama tanpa menjelaskan konflik dan dampaknya.

Jangan membuat migration atau kode contoh yang seolah-olah sudah menjadi implementasi.

Jangan mengubah dokumen sumber.

8. Output yang Wajib Diberikan

Susun laporan dengan urutan:

A. Executive Summary
B. Decision Register D-01 sampai D-10
C. Final Actor & Permission Matrix
D. Final Organization Lifecycle
E. Final CIO Lifecycle
F. Final Staff Lifecycle
G. Final Organization Status Rules
H. Final Registration & Cancellation Rules
I. Privacy & Data Access Baseline
J. Legacy Mapping & Migration Principles
K. Final Feature Scope
L. Final Acceptance Criteria
M. Cross-Decision Consistency Check
N. Remaining Owner Approvals
O. Recommended Next Implementation Stage

Gunakan tabel jika membantu, tetapi sertakan penjelasan untuk keputusan yang memiliki konsekuensi teknis penting.

9. Batasan Eksekusi

Tahap ini READ-ONLY.

DILARANG:

Mengubah source code.

Mengubah file dokumentasi.

Membuat atau menjalankan migration.

Mengubah database atau data.

Mengubah konfigurasi.

Menjalankan test/build.

Melakukan commit, checkout, merge, atau push.

Menghapus atau membuat file di repository.

Verifikasi branch dan working tree sebelum dan sesudah analisis. Jika branch bukan checkpoint/pre-stage2-2026-12-12 atau working tree tidak bersih, berhenti dan laporkan.

10. Penutup

Berikan laporan lengkap berdasarkan bukti repository dan keputusan produk yang tersedia.

Jangan melanjutkan ke implementasi.

Berhenti setelah Final Scope Baseline selesai dan tunggu evaluasi serta persetujuan pengguna.

46.
# ACTIVE INSTRUCTIONS — CAMPUSEVENT DOCUMENTATION/IMPLEMENTATION SOURCE OF TRUTH

Dokumen ini dipakai untuk pekerjaan aktif selanjutnya. Prompt bernomor yang mengikuti
bagian ini adalah arsip historis tugas yang pernah diberikan dan **bukan instruksi aktif**
kecuali dinyatakan ulang pada bagian ini.

## A. Implementasi aktual

- Stack aktif: Laravel 12, PHP 8.2+, Sanctum cookie-based SPA, Vue 3, Vite, Pinia,
  Axios, dan MySQL 8.0 InnoDB.
- Empat konteks aktor: Admin, User, CIO, dan Staff. Mereka tidak saling eksklusif.
- User biasa menjaga role platform `STUDENT`.
- CIO ditentukan oleh `organizations.cio_user_id`, bukan role global legacy.
- Staff ditentukan oleh `event_officers.status = ACCEPTED` dan invitation terbaru
  `ACCEPTED`, bukan role global `CHECK_IN_OFFICER`.
- Admin platform menggunakan `SUPER_ADMIN` dan tidak mendapat akses internal organisasi
  secara normal.
- Fase 1–8 telah dilaporkan selesai. Status production readiness adalah belum siap
  produksi sampai prasyarat deployment, backup 31 tabel, secret, SMTP, HTTPS,
  scheduler, queue, monitoring, dan kebijakan privasi dipenuhi.

## B. Keputusan aktif D-01 sampai D-10

Pertahankan D-01 sampai D-10 yang tercatat pada `REQUIREMENTS.md`, `ARCHITECTURE.md`,
`RULES.md`, dan `TASKS.md`. Perubahan email D-10 belum diimplementasikan sebagai
alur OTP; perubahan email langsung tetap ditolak sampai implementasi lengkap dibuat.
Pemetaan role legacy tidak boleh dilakukan otomatis.

## C. Aturan repository aktif

1. Gunakan implementasi dan data aktual sebagai sumber perilaku; jangan mengarang
   hasil yang belum diuji.
2. Untuk audit dokumentasi, hanya ubah file dokumentasi yang diizinkan.
3. Untuk pekerjaan implementasi, jangan mengubah database atau menjalankan
   `migrate:fresh`/`db:wipe` tanpa persetujuan yang sesuai.
4. Jangan commit, push, merge, pull, checkout, reset, atau mengubah
   `docs/prompt.md` melalui instruksi lama yang bertentangan dengan task aktif.
5. Jangan menambah fitur baru di luar scope yang disetujui.
6. Backend adalah otoritas authorization, inventory, pembayaran, tiket, dan
   check-in. Frontend tidak boleh menjadi satu-satunya pembatas.
7. Perintah pengujian baru hanya boleh dilaporkan sebagai hasil jika benar-benar
   dijalankan dalam sesi aktif.
8. Angka test lama adalah bukti historis dan harus diberi tanggal/snapshot.

## D. Instruksi aktif untuk pekerjaan berikutnya

- Audit/ubah dokumentasi sesuai source of truth.
- Sinkronkan REQUIREMENTS, ARCHITECTURE, RULES, TASKS, README, dan dokumen pendukung.
- Tandai instruksi lama sebagai `LEGACY / HISTORICAL`.
- Jangan menyatakan production-ready.
- Catat setiap konflik yang memerlukan keputusan pemilik produk sebagai residual
  issue, bukan keputusan sepihak.

---

# LEGACY / HISTORICAL PROMPTS

Bagian berikut adalah riwayat instruksi pembelajaran dan implementasi. Baca sebagai
konteks historis, bukan perintah untuk mengulang pekerjaan yang sudah diselesaikan.
