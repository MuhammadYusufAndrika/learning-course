# Integrasi Pembayaran

Status: bagian 1-5 dan 8 **sudah dibangun** dan lolos test dengan gateway tiruan. Midtrans Sandbox yang asli belum dicoba karena memerlukan Server Key ([cara mencobanya](#9-mencoba-dengan-midtrans-sandbox)). Bagian 6 dan 7 masih rancangan.

## 1. Gateway

Keputusan **D-02**: Midtrans Snap. Pengguna memilih QRIS, Virtual Account, e-wallet, atau kartu di halaman Midtrans, jadi data kartu tidak pernah melewati server kita.

Semua kode lain memakai interface `PaymentGateway`, sehingga Xendit bisa ditambah tanpa mengubah alurnya. Tanpa Server Key, halaman checkout menampilkan "Pembayaran belum tersedia" dan tidak ada tagihan yang dibuat.

## 2. Alur web

1. Checkout membuat transaksi `pending` dengan harga dari database, bukan dari klien. Tagihan yang masih terbuka untuk paket yang sama dipakai lagi.
2. Backend meminta halaman pembayaran ke Midtrans, di luar transaksi database. Tagihan berlaku 24 jam.
3. Pengguna membayar, lalu kembali ke halaman status. Parameter status di alamat kembali diabaikan.
4. Status diambil langsung dari Midtrans. Pemicunya salah satu dari: webhook, halaman status yang sedang terbuka, atau rekonsiliasi.
5. Jika jumlah dan mata uangnya cocok, transaksi menjadi `paid` dan periode langganan dibuat dalam satu transaksi database.

## 3. Webhook Midtrans

Alamatnya `POST /api/v1/webhooks/midtrans`. Webhook hanya **pemicu**: isinya disimpan, tetapi status selalu ditanyakan lagi lewat GET Status API.

**Signature:** `SHA512(order_id + status_code + gross_amount + Server Key)`, dibandingkan dengan `hash_equals`. Dokumentasi Midtrans menyebut kuncinya "SignatureSecretKey". Bahwa itu sama dengan Server Key masih harus dipastikan di sandbox. Jika ternyata berbeda, webhook akan ditolak 403, tetapi pembayaran tetap terdeteksi lewat halaman status dan rekonsiliasi.

| `transaction_status` | Tindakan |
|---|---|
| `settlement` | Berhasil |
| `capture` dengan `fraud_status` `accept` | Berhasil |
| `capture` dengan `fraud_status` `challenge` | Tetap `pending`, finance diberi tahu |
| `pending`, `authorize` | Tetap `pending` |
| `deny`, `failure` | `failed` |
| `cancel` | `canceled` |
| `expire` | `expired` |
| `refund`, `partial_refund` | Refund dicatat |
| `chargeback`, `partial_chargeback` | Ditandai perlu diperiksa; akses tidak dicabut otomatis |

| Kondisi | Jawaban | Percobaan ulang Midtrans |
|---|---|---|
| Diterima atau duplikat | 200 | Tidak ada |
| Signature salah | 403, dicatat di log | Tidak diandalkan |
| Database atau queue bermasalah | 503 | Empat kali |

## 4. Mencegah pemrosesan ganda

1. `payment_webhook_events` unik per peristiwa, sehingga webhook yang sama hanya tercatat sekali.
2. Pengguna dan transaksinya dikunci selama status diterapkan.
3. Status hanya bergerak maju. `paid` tidak bisa kembali menjadi `pending` karena webhook yang terlambat. Sebaliknya, tagihan `expired` yang ternyata dibayar tetap menjadi `paid`.
4. `payment_transactions.subscription_id` unik: satu pembayaran hanya untuk satu periode.
5. `subscriptions.running_user_id` unik: database sendiri menolak dua langganan yang berjalan bersamaan.

## 5. Rekonsiliasi

- Setiap 15 menit: tagihan `pending` yang berumur lebih dari 15 menit, dan webhook yang tertinggal lebih dari 30 menit.
- Setiap hari pukul 03.00 UTC: transaksi 48 jam terakhir dibandingkan dengan Midtrans.
- Admin bisa menanyakan status satu transaksi atau memproses ulang webhook yang gagal di **Admin > Transaksi**.

Semua ini memerlukan scheduler dan queue worker yang menyala.

## 6. Google Play

Status: sudah dibangun dan diuji dengan Google tiruan; belum pernah dicoba dengan akun Play Console asli. Langkah menyiapkannya ada di [mobile-application.md](mobile-application.md#8-menyiapkan-play-console-dan-firebase).

1. Saat membeli, aplikasi menitipkan ID akun ke Google. Setelah dibayar, aplikasi mengirim purchase token ke backend.
2. Backend memanggil `purchases.subscriptionsv2.get`. Isi dari aplikasi atau webhook tidak pernah dipercaya; keduanya hanya pemicu.
3. Token milik akun lain ditolak.
4. Setelah akses diberikan, backend mengonfirmasi (*acknowledge*) pembelian itu. Pembelian yang tidak dikonfirmasi dalam 3 hari dikembalikan uangnya oleh Google. Ini dimanfaatkan saat pembelian harus ditolak, misalnya karena paket dari web masih berjalan.
5. Perpanjangan, pembatalan, dan refund datang lewat Real-time Developer Notifications di Pub/Sub. Pengirimnya diperiksa dari token OIDC.

| Status di Google | Akses di aplikasi |
|---|---|
| Aktif, atau dibatalkan tetapi periodenya belum habis | Terbuka |
| Masa tenggang karena penagihan gagal | Terbuka, status `past_due`, pengguna diberi tahu |
| Ditahan, dijeda, kedaluwarsa, belum dibayar | Tertutup |
| Uang dikembalikan atau dicabut | Tertutup saat itu juga |

Rekonsiliasi berjalan tanpa bergantung pada webhook: langganan yang tanggal akhirnya tiba diperiksa tiap menit, yang belum selesai diproses tiap 15 menit, dan semua yang masih berjalan tiap hari pukul 03.30 UTC.

Refund untuk pembelian Google dilakukan di Play Console, bukan di halaman refund admin. Hasilnya masuk lewat notifikasi.

## 7. Apple

Dikerjakan pada tahap distribusi iOS. Backend memverifikasi signed transaction (JWS) beserta rantai sertifikatnya dan memakai App Store Server API serta Server Notifications V2.

## 8. Refund

1. Finance mengajukan jumlah dan alasan.
2. Super Admin menyetujui atau menolak, dengan konfirmasi password.
3. Untuk kartu, QRIS, dan e-wallet yang didukung, backend meminta Midtrans mengirim uangnya. `refund_key` yang sama mencegah pengiriman ganda.
4. **Virtual Account tidak bisa direfund lewat API Midtrans.** Uangnya ditransfer sendiri, lalu Super Admin menandai refund itu sudah dikirim.

Refund penuh mengakhiri periode langganannya, mencabut entitlement, dan menghanguskan sisa kuota. Refund sebagian tidak mengubah akses. Refund yang dibuat langsung di dashboard Midtrans ikut tercatat. Transaksi asli tidak pernah dihapus. Pembelian di store direfund lewat store.

## 9. Mencoba dengan Midtrans Sandbox

1. Daftar di [dashboard Midtrans](https://dashboard.midtrans.com/), pilih lingkungan **Sandbox**, lalu salin Server Key dari Settings > Access Keys.
2. Isi `MIDTRANS_SERVER_KEY` di `website/.env` dan biarkan `MIDTRANS_IS_PRODUCTION=false`. Jalankan ulang `composer dev`.
3. Beli paket dari halaman Paket. Bayar dengan kartu uji 4811 1111 1111 1114 (CVV 123, OTP 112233) atau lewat [simulator](https://simulator.sandbox.midtrans.com/).
4. Di komputer lokal webhook tidak sampai karena Midtrans membutuhkan alamat HTTPS publik. Halaman status tetap menemukan pembayarannya sendiri. Untuk menguji webhook, pakai server uji atau tunnel HTTPS, lalu isi alamat notifikasinya di dashboard.

Yang perlu dipastikan di sandbox: kunci signature (bagian 3) dan refund tiap metode.

Untuk produksi, pendaftaran perorangan memerlukan KTP dan NPWP, dan situsnya harus bisa dibuka publik dengan produk dan harga yang terlihat.

## 10. Sumber

- [Midtrans Snap: membuat transaksi](https://docs.midtrans.com/reference/backend-integration)
- [Midtrans: status transaksi](https://docs.midtrans.com/reference/transaction-status) dan [refund](https://docs.midtrans.com/reference/refund-transaction)
- [Midtrans: mencoba pembayaran di sandbox](https://docs.midtrans.com/docs/testing-payment-on-sandbox)
- [Midtrans: syarat pendaftaran](https://docs.midtrans.com/docs/what-are-the-legal-documents-required-for-midtrans-account-registration)
- [Midtrans: menangani notifikasi](https://docs.midtrans.com/reference/handle-notifications)
- [Midtrans: praktik terbaik notifikasi](https://docs.midtrans.com/reference/best-practices-to-handle-notification)
- [Google Play: siklus hidup subscription](https://developer.android.com/google/play/billing/lifecycle/subscriptions) dan [mengganti paket](https://developer.android.com/google/play/billing/subscriptions)
- [Google Play: memeriksa pembelian di server](https://developer.android.com/google/play/billing/security) dan [subscriptionsv2](https://developers.google.com/android-publisher/api-ref/rest/v3/purchases.subscriptionsv2)
- [Google Play: Real-time Developer Notifications](https://developer.android.com/google/play/billing/rtdn-reference) dan [autentikasi push Pub/Sub](https://docs.cloud.google.com/pubsub/docs/authenticate-push-subscriptions)
