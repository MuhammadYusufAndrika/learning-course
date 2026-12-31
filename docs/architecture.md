# Arsitektur

Status: disetujui; Fase 1 sampai 6 sudah dibangun menurut dokumen ini. Sumber requirement: [PRD](../PRODUCT%20REQUIREMENTS%20DOCUMENT%20%28PRD%29.md) bagian 12, 25, dan 26.

## 1. Struktur repository

```text
german-course/
├── website/     Laravel 13: backend, REST API, web student, dan admin (React + Inertia)
├── mobile/      Flutter: aplikasi Android dan iOS
└── docs/        Dokumen teknis
```

Backend berada di `website/`, bukan folder ketiga, karena Inertia merender halaman React langsung dari Laravel. Mobile memakai REST API `/api/v1` dari aplikasi yang sama. Dengan begitu hanya ada satu database, satu mesin subscription, dan satu sistem kuota.

## 2. Hasil pemeriksaan environment (30 Desember 2026)

| Komponen | Kondisi di mesin ini | Tindak lanjut |
|---|---|---|
| PHP | 8.4.27 (XAMPP) | Memenuhi syarat Laravel 13 (PHP ≥ 8.3) |
| Laravel | 13.x dari React starter kit resmi | Terpasang di `website/` |
| Node / npm | 24.14 / 11.19 | Cukup |
| Flutter / Dart | 3.47.8 / 3.13.7, Android SDK 36 | Cukup untuk Android; build iOS memerlukan macOS |
| MySQL | 8.4 LTS di container, port 3307 | Terpisah dari MariaDB XAMPP |
| Docker | Docker Desktop 4.64 | Menjalankan MySQL dan Redis lokal |
| Redis | 7.4 di container | Diakses lewat `predis` |
| Git | Repository lokal, cabang `main` | Belum terhubung ke GitHub |

Starter kit dipasang dari cabang `dev-main`. Rilis bertag terakhir (v1.0.1) masih meminta Laravel 12. Versi dependency terkunci di `composer.lock`.

## 3. Gambaran sistem

```mermaid
flowchart LR
  Web[Web student dan admin<br/>React + Inertia] -->|cookie session| App
  Mobile[Mobile<br/>Flutter] -->|REST /api/v1, bearer token| App
  App[Laravel<br/>modular monolith] --> DB[(MySQL 8.4)]
  App --> Redis[(Redis<br/>cache, queue, lock)]
  App --> S3[(Object storage S3)]
  Redis --> Worker[Queue worker]
  App -->|buat dan tutup session| AI[Penyedia AI suara]
  Worker -->|evaluasi, periksa jawaban| Text[Penyedia AI teks]
  Web <-.->|audio WebRTC| AI
  Mobile <-.->|audio WebRTC| AI
  Pay[Midtrans / Google / Apple] -->|webhook| App
```

Audio mengalir langsung antara klien dan penyedia AI. Laravel mengatur izin, kuota, dan pencatatan, tetapi tidak pernah meneruskan audio.

## 4. Proses yang berjalan

| Proses | Tugas |
|---|---|
| PHP-FPM + Nginx | Halaman web, REST API, webhook |
| Queue worker | Webhook, email, push, evaluasi AI, laporan |
| Scheduler | Menutup percakapan AI yang terputus (tiap 15 detik), kedaluwarsa subscription, pengingat, rekonsiliasi, retensi data |

Tidak ada proses khusus untuk memantau percakapan AI. Alasannya di [ai-integration.md](ai-integration.md#5-penutupan-dan-pengaman).

## 5. Modul backend

Setiap domain PRD 12.5 menjadi satu folder di `website/app/Modules/`. Modul `Ai` ditambahkan karena Assessment dan Conversation sama-sama memakai penyedia AI.

| Modul | Tanggung jawab | Boleh memanggil |
|---|---|---|
| Identity | Akun, profil, role, token, perangkat, consent | - |
| Learning | CEFR, course, module, lesson, vocabulary, grammar, progress | Identity, Subscription |
| Ai | Penyedia suara dan teks, prompt, pencatatan biaya | Identity |
| Assessment | Exercise, assessment, penilaian | Ai, Identity, Learning, Subscription |
| Conversation | Tutor, skenario, session, transcript, evaluasi | Ai, Identity, Learning, Subscription |
| Subscription | Paket, siklus hidup, entitlement, ledger kuota | Identity |
| Payment | Transaksi, webhook, verifikasi store, refund | Identity, Subscription |
| Notification | In-app, email, push, preferensi | Identity, Learning, Assessment, Analytics, Subscription, Payment |
| Analytics | XP, streak terlama, achievement, analitik siswa | Identity, Learning, Assessment, Conversation, Subscription |
| Administration | Halaman admin, audit log, pengaturan, laporan usaha | Semua modul |

Learning menampilkan XP tanpa bergantung pada Analytics: Learning menyediakan interface `Rewards`, dan Analytics mengisinya.

```text
app/Modules/Subscription/
├── Actions/          satu kelas per use case, misalnya ActivateSubscription
├── Contracts/        interface yang boleh dipakai modul lain
├── Events/
├── Http/
│   ├── Controllers/  Api/ dan Web/
│   ├── Requests/     validasi (Form Request)
│   └── Resources/    bentuk respons API
├── Models/
├── Policies/
└── routes.php
```

Aturan antar modul:

1. Modul lain hanya diakses lewat `Contracts/`, `Events/`, atau `Enums/`, bukan query langsung ke tabelnya. Pengecualian: Administration boleh memakai model dan action modul lain. Aturan ini dijaga `tests/Unit/ModuleBoundariesTest.php`.
2. Controller web dan API memanggil Action yang sama. Tidak ada logika bisnis di controller.
3. Event yang memicu efek samping dikirim setelah commit (`ShouldDispatchAfterCommit`).
4. Halaman admin memakai controller Inertia. Tidak ada REST API admin pada versi awal karena mobile tidak membutuhkannya.

Migration tetap di `database/migrations` agar urutannya terlihat di satu tempat.

## 6. Adapter layanan eksternal

| Interface | Implementasi awal | Berikutnya |
|---|---|---|
| `VoiceDriver` (dipanggil lewat `VoiceGateway`) | OpenAI GPT-Live, Gemini Live | Penyedia lain |
| `TextDriver` (dipanggil lewat `TextGenerator`) | Claude, OpenAI, Gemini | Penyedia lain |
| `PaymentGateway` | Midtrans | Xendit |
| `StoreVerifier` | Google Play | Apple |
| `PushSender` | Firebase Cloud Messaging | - |

Setiap interface punya implementasi palsu yang **hanya** dipakai di test. Tanpa kredensial, fitur harus menampilkan "belum dikonfigurasi", bukan hasil tiruan (PRD 26.1 butir 10).

## 7. Keputusan

Sudah diputuskan:

| ID | Keputusan | Hasil | Rincian |
|---|---|---|---|
| D-01 | Penyedia AI | Bisa diganti dari admin; awalnya GPT-Live untuk suara dan Claude untuk teks | [ai-integration.md](ai-integration.md#2-penyedia) |
| D-03 | Kuota Free 5 menit | Sekali per akun, bukan per bulan | [ai-quota-management.md](ai-quota-management.md) |
| D-02 | Payment gateway web pertama | Midtrans | [payment-integration.md](payment-integration.md) |
| D-05 | Upgrade dan downgrade | Upgrade langsung aktif dengan harga penuh, sisa paket lama hangus; downgrade dan perpanjangan mulai setelah periode sekarang | [subscription-and-billing.md](subscription-and-billing.md#4-perubahan-paket) |
| D-06 | Pembulatan dan batas session | Per detik; maksimum 15 menit per session | [ai-quota-management.md](ai-quota-management.md) |
| D-08 | Arti "Terbatas" pada matriks fitur | Batas angka sesuai usulan, bisa diubah admin | [subscription-and-billing.md](subscription-and-billing.md#2-matriks-fitur) |

Perlu disetujui:

| ID | Keputusan | Rekomendasi | Rincian |
|---|---|---|---|
| D-04 | Harga dan kuota paket | Hitung ulang sebelum peluncuran karena margin tipis | [subscription-and-billing.md](subscription-and-billing.md#7-d-04-simulasi-margin) |
| D-07 | Retensi transcript | 12 bulan, audio tidak disimpan (sudah dipakai sebagai nilai awal) | [security.md](security.md#6-privasi-dan-retensi) |

## 8. Risiko dan dependency eksternal

| Dependency | Risiko | Penanganan |
|---|---|---|
| Penyedia AI | Biaya, perubahan API, gangguan | Penyedia bisa diganti dari admin, pemantauan biaya, pesan yang jelas di layar percakapan |
| Midtrans | Verifikasi merchant memakan waktu | Ajukan akun jauh sebelum peluncuran; sandbox dipakai sambil menunggu |
| Google Play Console | Pemeriksaan akun dan produk subscription | Siapkan sekarang; pembelian asli belum bisa dicoba tanpanya |
| Apple Developer | Perlu macOS dan akun berbayar | Ditunda sesuai PRD Fase 5 |
| Firebase | Kredensial push | Buat proyek sebelum pengujian internal |
| Materi A1-C2 | Penulisan konten adalah pekerjaan terbesar di luar kode | Mulai dari A1; tentukan penulis dan peninjau |
| Hukum | Terms, privasi, PPN | Ditinjau ahli sebelum menerima pembayaran |
