# Aplikasi Mobile

Status: **sudah dibangun** untuk Android. iOS menyusul karena memerlukan macOS dan akun Apple Developer.

## 1. Dasar

| Hal | Nilai |
|---|---|
| Flutter / Dart | 3.47 / 3.13 |
| Android | Minimal Android 7 (API 24), target API 36 |
| Application ID | `com.germancourse.german_course` (sementara; tidak bisa diubah setelah terbit di Play Store) |
| Bahasa | Indonesia dan Inggris |

Cara menjalankan dan membuat versi rilis ada di [mobile/README.md](../mobile/README.md).

## 2. Struktur

```text
mobile/lib/
├── main.dart
├── app/              router, tema, bahasa, navigasi bawah
├── core/             klien API, token, cache, widget bersama
└── features/
    ├── auth/
    ├── home/
    ├── learning/
    ├── exercise/
    ├── assessment/
    ├── conversation/  termasuk voice/ untuk sambungan suara
    ├── vocabulary/
    ├── progress/
    ├── subscription/
    ├── notification/
    └── profile/
        ├── data/          model dan repository
        ├── application/   state
        └── presentation/  layar dan widget
```

Teks ada di `assets/lang/id.json` dengan kalimat Inggris sebagai kuncinya, sama seperti di web. Test menolak teks yang belum diterjemahkan.

## 3. Paket utama

| Kebutuhan | Paket |
|---|---|
| State | `flutter_riverpod` |
| Navigasi | `go_router` |
| HTTP | `dio` |
| Token | `flutter_secure_storage` |
| Suara | `flutter_webrtc` |
| Pembelian | `in_app_purchase` (Google Play Billing Library 9) |
| Push | `firebase_messaging` |
| Audio materi | `just_audio`; `flutter_tts` untuk membacakan kata Jerman |

`flutter_webrtc` dan `flutter_tts` masih memakai plugin Gradle Kotlin cara lama. Build memberi peringatan bahwa versi Flutter mendatang akan menolaknya, jadi perbarui kedua paket itu sebelum menaikkan versi Flutter.

## 4. Layar

| Layar PRD | Isi utama |
|---|---|
| Splash, Onboarding | Pemeriksaan token; pilih tujuan dan level atau Placement Test |
| Login, Register | Termasuk 2FA, lupa password, dan persetujuan kebijakan |
| Home Dashboard | Lanjutkan belajar, target harian, hari berturut-turut, XP, menit AI, kartu ulangan |
| Learning Levels, Course Detail, Lesson Detail | Katalog, module, konten, tata bahasa |
| Exercise, Assessment | Tujuh jenis soal; tes satu soal per layar dengan waktu dari server |
| AI Tutor | Pilih tutor, level, mode, skenario; percakapan suara; evaluasi |
| Conversation History | Transcript dan evaluasi |
| Vocabulary | Daftar, cari, simpan, favorit, kartu ulangan |
| Progress | Tingkat XP, achievement, statistik, dan progress course |
| Analytics | Waktu belajar per hari dan nilai; rinciannya mengikuti paket |
| Subscription | Paket, menit AI, pembelian lewat Google Play |
| Profile, Notification | Akun, bahasa, tampilan, perangkat, pemberitahuan, hapus akun |

Navigasi bawah: Beranda, Belajar, Tutor AI, Kosakata, Profil.

Warna, huruf, dan bagian yang interaktif sama dengan website. Aturannya ada di [design-system.md](design-system.md).

## 5. Perilaku penting

- **Token:** saat menerima 401, satu permintaan refresh berjalan dan permintaan lain menunggu hasilnya. Refresh token disimpan terenkripsi di perangkat.
- **Offline:** halaman yang pernah dibuka dibaca dari cache. Lesson yang ditandai selesai saat offline masuk antrean. Selama offline aplikasi mencoba menghubungi server tiap 10 detik; begitu berhasil, antrean dikirim dan halaman dimuat ulang. Exercise, assessment, dan AI memerlukan koneksi.
- **Sinkron dengan web:** progress tidak pernah dihitung di aplikasi. Data dimuat ulang setiap kali aplikasi dibuka kembali.
- **Percakapan AI:** izin mikrofon diminta saat akan memulai. Percakapan berakhir jika aplikasi ditinggalkan atau ada panggilan masuk, supaya kuota tidak terpakai tanpa disadari. Sisa waktu dihitung dari `max_seconds` sejak tersambung, jadi jam perangkat yang salah tidak berpengaruh. Server tetap yang menutup percakapan dan menghitung durasinya.
- **Aturan bisnis:** tidak ada perhitungan kuota, skor, atau hak akses di aplikasi.

## 6. Pembelian di Google Play

1. Aplikasi mengambil daftar produk dan tindakannya (`buy`, `upgrade`, `downgrade`, `current`) dari `GET /store-purchases/google`. Harganya dari Google Play.
2. Setelah dibayar, aplikasi mengirim purchase token ke server.
3. Pembelian baru dikonfirmasi ke Google setelah server menerimanya. Jika server menolak, misalnya karena masih ada paket dari web, pembelian tidak dikonfirmasi dan Google mengembalikan uangnya dalam 3 hari.
4. Pembelian yang tertunda karena koneksi putus diperiksa lagi saat aplikasi dibuka.

Rincian di sisi server ada di [payment-integration.md](payment-integration.md#6-google-play).

Kebijakan store yang diikuti:

- Aplikasi tidak menampilkan harga web atau tautan ke pembayaran web.
- Paket yang dibeli di web tetap berlaku di aplikasi setelah login.
- Tersedia tombol pulihkan pembelian dan penghapusan akun. Menghapus akun tidak membatalkan langganan Google Play, jadi aplikasi mengingatkan dan memberi tautan ke halaman langganannya.

## 7. Push notification

- Memakai Firebase Cloud Messaging. Izin diminta sekali setelah onboarding selesai.
- Perangkat dikenali dengan **Firebase Installation ID**, bukan registration token, karena Google sudah menandai registration token sebagai usang ([panduan migrasi](https://firebase.google.com/docs/cloud-messaging/migrate/tokens-to-fids)). Nama endpoint dan kolom database tetap memakai kata `token`.
- Ada dua saluran di pengaturan Android: belajar dan akun. Menekan pemberitahuan membuka halaman yang bersangkutan.
- Hasil tes hanya dikirim sebagai push jika datang belakangan, misalnya saat tes ditutup server karena waktunya habis.
- Pengingat belajar dikirim pukul 19.00 waktu pengguna, hanya jika hari itu belum belajar dan ia aktif dalam 14 hari terakhir.
- Keluar dari akun menghapus pendaftaran perangkatnya.

Tanpa `google-services.json`, aplikasi tetap berjalan dan halaman Notifikasi menampilkan "belum dikonfigurasi". Jika Google menolak pendaftaran perangkat, halaman itu juga mengatakannya dan menyediakan tombol coba lagi.

## 8. Menyiapkan Play Console dan Firebase

Langkah ini memerlukan akun Anda:

1. Tentukan Application ID final di `mobile/android/app/build.gradle.kts`, lalu samakan `GOOGLE_PLAY_PACKAGE` di server.
2. Buat kunci rilis dan isi `mobile/android/key.properties` mengikuti `key.properties.example`. Simpan cadangannya.
3. Buat aplikasi di Play Console dan unggah App Bundle ke **Internal testing**.
4. Buat satu produk langganan per paket dengan satu base plan bulanan yang diperpanjang otomatis. Salin ID produk dan ID base plan ke **Admin > Paket**.
5. Di Google Cloud, buat akun layanan, aktifkan Google Play Android Developer API, lalu beri akun itu izin melihat data keuangan dan mengelola pesanan di Play Console. Simpan file JSON-nya di `website/storage/app/private/` dan isi `GOOGLE_PLAY_SERVICE_ACCOUNT`.
6. Buat topik Pub/Sub dan langganan push ke `https://<domain>/api/v1/webhooks/google-play` dengan autentikasi OIDC. Isi `GOOGLE_PLAY_PUBSUB_AUDIENCE` dan `GOOGLE_PLAY_PUBSUB_ACCOUNT`, lalu daftarkan topiknya di Play Console.
7. Tambahkan akun penguji sebagai *license tester* supaya pembeliannya tidak menarik uang.
8. Buat proyek Firebase, simpan `google-services.json` di `mobile/android/app/`, dan file akun layanannya di server lewat `FIREBASE_SERVICE_ACCOUNT`.

Kedua file JSON dan `key.properties` sudah diabaikan Git.

## 9. Pengujian

`flutter test` menjalankan aplikasi dengan server dan toko tiruan yang hanya ada di folder `test/`: token, antrean offline, pembelian, login, onboarding, latihan, kartu kosakata, halaman paket, progress, dan analitik. Semua halaman juga dibuka dengan huruf 2 kali lebih besar, di tampilan terang dan gelap, untuk memeriksa kontras dan ukuran tombol.

Yang hanya bisa dipastikan dengan akun dan perangkat asli:

- pembelian, perpanjangan, dan pembatalan lewat Google Play;
- push notification;
- mutu suara dan mikrofon di ponsel, termasuk headset Bluetooth.
