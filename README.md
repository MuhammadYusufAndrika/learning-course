# E-Learning BPI

Platform belajar bahasa Jerman A1-C2 dengan AI Tutor suara, milik [Blickpunkt Institute (BPI)](https://bpi-kurs.com), lembaga kursus bahasa Jerman di Makassar.

Kontak BPI, harga kelas, dan angka program kerja di Jerman yang tampil sebelum login ada di [website/config/institute.php](website/config/institute.php). Isinya tidak tersambung otomatis ke bpi-kurs.com, jadi ubah di sana juga saat harga berubah.

| Folder | Isi |
|---|---|
| [website/](website/) | Laravel 13, React, Inertia: backend, REST API, web siswa, admin |
| [mobile/](mobile/) | Aplikasi Flutter untuk Android; iOS menyusul |
| [docs/](docs/) | Dokumen teknis |

**Status:** Fase 1 (akun, role, admin dasar, API auth), Fase 2 (materi, latihan, tes, course A1), Fase 3 (AI Tutor), Fase 4 (paket dan pembayaran), Fase 5 (aplikasi Android), dan Fase 6 (XP, achievement, analitik, laporan) selesai dibangun. AI Tutor, pembayaran, pembelian Google Play, dan push notification belum pernah dicoba dengan penyedia asli. Mulai dari [arsitektur](docs/architecture.md), [desain database](docs/database-design.md), dan [tahapan](docs/implementation-roadmap.md).

## Menjalankan website

Kebutuhan: PHP 8.4, Composer, Node.js 22+, dan Docker Desktop.

Dari folder utama, nyalakan MySQL 8.4 (port 3307) dan Redis (port 6379):

```powershell
docker compose up -d --wait
```

Lalu dari folder `website/`:

```powershell
composer setup
```

```powershell
composer dev
```

Buka <http://localhost:8000>. Untuk membuat Super Admin pertama:

```powershell
php artisan admin:create
```

Untuk mengisi course A1 dan Placement Test:

```powershell
php artisan db:seed --class=LearningContentSeeder
```

Perintah ini aman diulang: course dan tes yang judulnya sudah ada dilewati. Di produksi semuanya masuk sebagai draf supaya ditinjau dulu, kecuali kosakata, yang tidak punya status draf dan langsung terlihat.

### AI Tutor

Isi tutor dan skenario contoh:

```powershell
php artisan db:seed --class=ConversationSeeder
```

Lalu isi API key di `website/.env`, cukup yang akan dipakai: `OPENAI_API_KEY`, `GEMINI_API_KEY`, atau `ANTHROPIC_API_KEY`. Jalankan ulang `composer dev`, lalu uji dan pilih penyedianya di **Admin > Pengaturan AI**. Langganan ChatGPT, Claude, atau Gemini umumnya tidak termasuk pemakaian API; rinciannya di [integrasi AI](docs/ai-integration.md#2-penyedia).

Tanpa key, percakapan ditandai belum tersedia dan bagian lain aplikasi tetap berjalan. Queue worker dan scheduler wajib berjalan supaya percakapan ditutup dan dievaluasi; `composer dev` sudah menjalankan keduanya.

### Pembayaran

Isi `MIDTRANS_SERVER_KEY` di `website/.env` dengan Server Key **Sandbox**, lalu jalankan ulang `composer dev`. Langkah lengkap dan kartu uji ada di [integrasi pembayaran](docs/payment-integration.md#9-mencoba-dengan-midtrans-sandbox). Tanpa key, halaman harga tetap tampil tetapi paket belum bisa dibeli.

Scheduler dan queue worker wajib berjalan supaya paket berakhir pada waktunya, pengingat terkirim, dan pembayaran yang webhook-nya hilang tetap ditemukan.

### XP dan laporan

XP dan achievement dihitung otomatis. Jika sudah ada riwayat belajar sebelum Fase 6 dipasang, jalankan sekali dari folder `website/`:

```powershell
php artisan rewards:sync
```

Laporan usaha ada di **Admin > Laporan**. Isi kurs dolar di halaman itu supaya margin tampil. Arti tiap angka ada di [analitik dan gamification](docs/analytics-and-gamification.md#5-laporan-usaha).

### Akun contoh

Untuk mencoba tiap peran dan paket di komputer sendiri:

```powershell
php artisan db:seed --class=DemoUsersSeeder
```

| Email | Peran atau paket | Yang bisa dibuka |
|---|---|---|
| `superadmin@example.com` | Super Admin | Semua halaman admin |
| `konten@example.com` | Admin Konten | Course, lesson, latihan, dan tes |
| `support@example.com` | Admin Support | Data siswa dan langganan |
| `finance@example.com` | Admin Finance | Transaksi, langganan, laporan, dan biaya AI |
| `free@example.com` | Siswa Free, level A1 | 5 menit bicara, sekali saja |
| `basic@example.com` | Siswa Basic, level A1 | 30 menit bicara |
| `pro@example.com` | Siswa Pro, level A2 | 75 menit bicara, analitik lengkap |
| `premium@example.com` | Siswa Premium, level B1 | 150 menit bicara, analitik lengkap |
| `belum-verifikasi@example.com` | Siswa, email belum diverifikasi | Belajar, tetapi belum mendapat menit bicara |
| `ditangguhkan@example.com` | Siswa yang ditangguhkan | Tidak bisa masuk |

Kata sandi semua akun sama, tertulis di `PASSWORD` dalam [DemoUsersSeeder.php](website/database/seeders/DemoUsersSeeder.php). Karena itu seeder ini menolak berjalan di luar lingkungan lokal; jangan buka website lokal ke internet selama akun ini ada. Paket berbayarnya berlaku satu bulan tanpa transaksi, dan menjalankan perintahnya lagi memulai paket yang sudah berakhir.

### Admin dan API

Admin langsung masuk ke area admin (`/admin`) setelah login. Autentikasi dua langkah opsional, diatur di Pengaturan > Keamanan. Isi `ADMIN_REQUIRE_2FA=true` di `website/.env` untuk mewajibkannya bagi semua admin; ini disarankan sebelum situs dibuka untuk umum. Dokumen API ada di `/docs/api`, dan salinannya di [docs/openapi.json](docs/openapi.json).

Jika Docker Desktop gagal menyala dengan pesan tentang `dockerInference`, jalankan Docker Desktop dari menu Start.

## Menjalankan mobile

Nyalakan backend, lalu dari folder `mobile/` dengan emulator Android menyala:

```powershell
flutter run
```

Ponsel lewat kabel USB dan versi rilis dijelaskan di [mobile/README.md](mobile/README.md).
