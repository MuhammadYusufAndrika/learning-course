# Tahapan Implementasi

Urutan mengikuti PRD 20 dan 26.4.

## Posisi saat ini

| Pekerjaan | Status |
|---|---|
| Analisis PRD dan environment | Selesai |
| Kerangka `website/` dan `mobile/` | Selesai |
| 15 dokumen teknis | Selesai, arsitektur dan database disetujui |
| Fase 1 | Selesai |
| Fase 2 | Selesai; isi course A1 menunggu tinjauan pengajar |
| Fase 3 | Selesai dibangun; suara asli menunggu API key, prompt dan skenario menunggu tinjauan pengajar |
| Fase 4 | Selesai dibangun; pembayaran asli menunggu akun dan Server Key Midtrans |
| Fase 5 | Selesai dibangun untuk Android; pembelian dan push asli menunggu akun Play Console dan Firebase |
| Fase 6 | Selesai |

Keputusan yang masih terbuka ada di [architecture.md bagian 7](architecture.md#7-keputusan).

Yang tersisa hanya D-04 (harga dan kuota) dan D-07 (retensi transcript). Keduanya dibutuhkan sebelum peluncuran.

## Fase 1: Foundation

1. Git, CI di root, Docker Compose untuk MySQL 8.4 dan Redis.
2. Struktur `app/Modules` dan aturan ketergantungannya.
3. Migration Identity dan System, seed role dan permission.
4. API auth mobile dengan refresh token.
5. RBAC, audit log, dan 2FA untuk admin (opsional; wajib jika `ADMIN_REQUIRE_2FA=true`).
6. Kerangka admin: ringkasan, pengguna, role.
7. Dokumen OpenAPI otomatis dan format error.
8. Bahasa Indonesia dan Inggris, serta identitas visual.

**Selesai jika** kriteria PRD 21.1 lolos.

Belum termasuk: endpoint API untuk profil, penghapusan akun, dan bantuan (di web, profil dan hapus akun sudah ada); teks Terms dan Privacy Policy. Persetujuan saat daftar muncul setelah `terms_version` atau `privacy_version` diisi di `config/identity.php`.

## Fase 2: Learning Management System

1. Migration Learning dan Assessment.
2. Admin: CEFR, course, module, lesson, konten, media.
3. Vocabulary dan grammar.
4. Exercise dan penilaiannya.
5. Assessment dan Placement Test.
6. Halaman siswa: dashboard, katalog, lesson, latihan, progress.
7. Halaman publik.
8. Satu course A1 lengkap.

**Selesai jika** kriteria PRD 21.2 dan 21.3 lolos.

Course "Jerman A1: Langkah Pertama" berisi 6 modul dan 24 lesson, dengan 6 tes modul, 1 tes akhir, dan 1 Placement Test. Isinya ditulis AI dan **belum ditinjau pengajar bahasa Jerman**, jadi jangan diterbitkan di produksi sebelum ditinjau.

Belum termasuk:

- Audio rekaman. Kata dan kalimat dibacakan suara Jerman dari perangkat bila tersedia, dan tombolnya disembunyikan bila tidak ada. Jenis latihan menyimak sudah didukung, tetapi course A1 belum memakainya karena belum ada audionya.
- Penilaian jawaban terbuka oleh AI, yang menyusul di Fase 3.
- Terms dan Privacy Policy (sebelum peluncuran).
- Halaman error 404 dan 500 yang mengikuti desain aplikasi (Fase 7).

## Fase 3: AI Tutor

1. Uji coba teknis: menutup session dari PHP, biaya nyata per menit, kualitas suara dan level.
2. Ledger kuota dan paket Free.
3. Adapter suara, session, dan job pengaman.
4. Layar percakapan web.
5. Transcript, evaluasi, riwayat.
6. Admin: tutor, prompt, skenario, pemantauan biaya.

**Selesai jika** kriteria PRD 21.4 lolos.

Semua kriteria itu lolos dengan **penyedia tiruan lokal**, lewat test otomatis dan percobaan di browser dengan koneksi WebRTC sungguhan. Yang belum terbukti karena memerlukan API key asli:

- Mutu suara, kesesuaian level, dan kepatuhan pada tempo A1.
- Biaya nyata per menit.
- Penutupan session dan sapaan pembuka pada Gemini Live.

Langkah mencobanya ada di [ai-integration.md](ai-integration.md#9-mencoba-dengan-key-asli).

Belum termasuk:

- Skor pelafalan. Selalu tampil "belum tersedia" karena audio tidak dianalisis.
- Tinjauan pengajar untuk 13 prompt dan 12 skenario awal. Isinya ditulis AI.

## Fase 4: Subscription dan Payment

1. Paket, fitur, entitlement.
2. Siklus hidup dan pemberian kuota.
3. Midtrans sandbox, webhook, rekonsiliasi.
4. Halaman harga, pembayaran, riwayat.
5. Admin transaksi, refund, ekspor.
6. Notifikasi pembayaran dan masa berlaku.

**Selesai jika** kriteria PRD 21.5 lolos.

Semua kriteria itu lolos dengan **Midtrans tiruan lokal**, lewat test otomatis dan percobaan di browser. Yang belum terbukti karena memerlukan Server Key asli: kunci signature webhook, halaman bayar Midtrans, dan refund tiap metode. Langkahnya ada di [payment-integration.md](payment-integration.md#9-mencoba-dengan-midtrans-sandbox).

Course A1 contoh belum punya lesson Premium. Tandai course atau lesson sebagai Premium di admin setelah materinya siap, supaya paket berbayar membuka materi tambahan.

Belum termasuk:

- Faktur dan PPN, yang menunggu tinjauan hukum.

## Fase 5: Mobile

1. Fondasi aplikasi, auth, navigasi.
2. Pembelajaran, latihan, vocabulary, progress.
3. Percakapan AI.
4. Push notification.
5. Google Play Billing.
6. Pengujian internal di Play Console.

**Selesai jika** kriteria PRD 21.6 lolos di Android. StoreKit menyusul pada tahap iOS.

Diuji di emulator Android dengan backend lokal dan penyedia AI tiruan. Yang belum bisa dipastikan ada di [mobile-application.md bagian 9](mobile-application.md#9-pengujian).

Belum termasuk:

- Butir 6, pengujian internal, karena memerlukan akun Play Console Anda.
- iOS dan StoreKit.

## Fase 6: Analytics dan Gamification

1. XP, tingkat XP, streak terlama, dan achievement yang bisa diatur admin.
2. Analitik siswa di web dan aplikasi: 7 hari untuk semua, sampai 90 hari beserta rinciannya untuk paket Pro dan Premium.
3. Laporan usaha di **Admin > Laporan**, dengan ekspor CSV.
4. Pemberitahuan selamat datang, hasil tes, course baru, dan achievement.

**Selesai jika** hasil PRD Fase 6 tersedia: gamification, dashboard analitik, dan laporan bisnis.

Aturan XP, achievement, analitik, dan arti tiap angka laporan ada di [analytics-and-gamification.md](analytics-and-gamification.md).

Kegiatan sebelum Fase 6 ikut dihitung setelah perintah ini dijalankan sekali. Perintahnya aman diulang:

```powershell
php artisan rewards:sync
```

Belum termasuk:

- Leaderboard (PRD 9.4), yang ditandai untuk nanti.
- Kurs dolar untuk margin. Isi di **Admin > Laporan**; sebelum diisi, margin tidak ditampilkan.

## Fase 7: Production Hardening

Uji keamanan dan beban, UAT, image produksi dan Nginx, backup beserta latihan pemulihan, pemantauan, dokumentasi deployment, dan tinjauan hukum.

## Yang harus Anda siapkan

| Kebutuhan | Paling lambat |
|---|---|
| Docker Desktop menyala | Awal Fase 1 |
| Repository GitHub, jika CI dipakai | Fase 1 |
| Berkas logo BPI asli (SVG atau AI) dan domain untuk situs belajar ini | Sebelum peluncuran |
| Pengajar bahasa Jerman untuk meninjau course A1 dan Placement Test | Sebelum course terbit di produksi |
| Rekaman audio A1, jika suara perangkat tidak cukup | Sebelum peluncuran |
| API key OpenAI, Gemini, atau Claude dengan batas belanja ([mana yang dibutuhkan](ai-integration.md#2-penyedia)) | Sekarang, untuk mencoba suara asli |
| Pengajar bahasa Jerman untuk meninjau prompt dan skenario tutor | Sebelum AI Tutor dibuka untuk siswa |
| Akun Midtrans Sandbox dan Server Key-nya | Sekarang, untuk mencoba pembayaran |
| Verifikasi merchant Midtrans (KTP, NPWP, situs yang bisa dibuka publik) | Ajukan jauh sebelum peluncuran |
| Google Play Console, Firebase, dan Google Cloud ([langkahnya](mobile-application.md#8-menyiapkan-play-console-dan-firebase)) | Sekarang, untuk mencoba pembelian dan push |
| Application ID final dan kunci rilis Android | Sebelum unggahan pertama ke Play Console |
| Terms, Privacy Policy, batas usia | Sebelum peluncuran |
