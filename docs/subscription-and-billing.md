# Subscription dan Billing

Status: **sudah dibangun** untuk web dan Google Play. Harga masih asumsi PRD dan diputuskan sebelum peluncuran ([D-04](#7-d-04-simulasi-margin)).

## 1. Paket

| Kode | Harga per bulan | Kuota AI |
|---|---:|---:|
| `free` | Rp0 | 300 detik, sekali (D-03) |
| `basic` | Rp49.000 | 1.800 detik |
| `pro` | Rp99.000 | 4.500 detik |
| `premium` | Rp199.000 | 9.000 detik |

Pengguna Free tidak memiliki baris di `subscriptions`. Hak dasarnya berasal dari paket `free`.

Paket diubah di **Admin > Paket**. Harga, menit, atau fitur yang berubah menjadi versi baru dan hanya berlaku untuk pembelian berikutnya. Periode yang sudah dibeli tetap memakai versi lamanya.

## 2. Matriks fitur

Keputusan **D-08**. Semua angka bisa diubah admin:

| `feature_code` | Free | Basic | Pro | Premium |
|---|---|---|---|---|
| `lessons.premium` | Lesson pertama tiap course | Ya | Ya | Ya |
| `exercises.daily_limit` | 10 attempt per hari | Tanpa batas | Tanpa batas | Tanpa batas |
| `assessments` | Placement Test saja | Semua | Semua | Semua |
| `conversation.history` | 3 terakhir | Semua | Semua | Semua |
| `conversation.advanced_evaluation` | Tidak | 2 per bulan | Ya | Ya |
| `analytics` | Dasar | Dasar | Lengkap | Lengkap |

- Lesson dan course yang tidak ditandai Premium terbuka untuk semua.
- Evaluasi dasar berisi ringkasan, skor, dan tiga koreksi. Evaluasi lengkap menambah catatan tiap skor, koreksi lainnya, kosakata, tata bahasa, dan saran.
- Percakapan di luar batas riwayat dikunci, bukan dihapus. Isinya terbuka lagi setelah paket naik, dan pengguna tetap bisa menghapusnya.
- Menghapus percakapan tidak mengembalikan jatah evaluasi lengkap bulan itu.
- Analitik dasar berisi waktu belajar dan jumlah kegiatan 7 hari terakhir. Analitik lengkap sampai 90 hari, ditambah nilai per topik, jenis latihan, kemampuan berbicara, dan kosakata.

## 3. Status

Satu baris `subscriptions` adalah **satu periode yang dibayar**, bukan satu pengguna. Perpanjangan membuat baris baru.

```mermaid
stateDiagram-v2
  [*] --> Active: dibayar, langsung berlaku
  [*] --> Pending: dibayar, menunggu periode sekarang berakhir
  Pending --> Active: tanggal mulai tiba
  Active --> Expired: periode berakhir atau diganti upgrade
  Active --> Canceled: periode berakhir setelah pengguna berhenti
  Active --> PastDue: Google gagal menagih, masa tenggang
  PastDue --> Active: tagihan berhasil
  PastDue --> Expired: masa tenggang habis
  Active --> Suspended: tindakan admin
  Suspended --> Active: dipulihkan
  Active --> Refunded: refund penuh
  Pending --> Refunded: refund penuh
```

- Tagihan yang belum dibayar hanya ada di `payment_transactions`. Tidak ada langganan sebelum pembayarannya sah.
- Berhenti (`canceled_at`) berarti pengguna tidak diingatkan lagi. Akses tetap sampai akhir periode, dan pilihan itu bisa dibatalkan.
- Selama ditangguhkan, fitur berbayar dan kuota tertutup, tetapi waktu berjalan terus.
- `past_due` hanya terjadi pada langganan store. Akses tetap terbuka selama masa tenggang dari Google.
- Perpanjangan di store juga membuat baris baru dengan kuota baru. Kuota tidak pernah diisi ulang tanpa pembayaran baru.
- Status hanya diubah oleh `SubscriptionLifecycle`. Setiap perubahan menulis `subscription_events`.

## 4. Perubahan paket

Keputusan **D-05**, untuk pembelian lewat web:

| Pembelian | Mulai berlaku | Yang terjadi pada paket lama |
|---|---|---|
| Upgrade | Begitu pembayaran sah, untuk 1 bulan penuh | Berakhir saat itu juga. Sisa hari dan menit AI hangus |
| Downgrade | Setelah periode sekarang berakhir | Tetap utuh sampai tanggal akhirnya |
| Perpanjangan | Setelah periode sekarang berakhir | Tetap utuh sampai tanggal akhirnya |

- Harga upgrade selalu **harga penuh**, tanpa potongan. Halaman checkout menampilkan tanggal dan menit yang hangus sebelum pengguna membayar.
- Naik atau turun ditentukan oleh harga.
- Hanya satu periode bisa dibayar di muka. Jika ada periode menunggu saat upgrade, periode itu tidak hilang: mulainya digeser ke akhir paket baru.
- Yang berlaku adalah keadaan saat uang diterima, bukan saat checkout. Contoh: tagihan perpanjangan yang dibayar setelah paketnya berakhir menjadi pembelian baru yang langsung aktif.

Di Google Play:

| Pembelian | Mulai berlaku | Bedanya dengan web |
|---|---|---|
| Upgrade | Saat itu juga, dengan harga penuh | Google mengubah sisa nilai paket lama menjadi tambahan hari, jadi tidak hangus |
| Downgrade | Saat perpanjangan berikutnya | - |

Paket hanya bisa diubah di tempat paket itu dibeli. Pengguna yang paketnya masih berjalan dari web tidak bisa membeli di Google Play, dan sebaliknya, supaya tidak membayar dua kali.

## 5. Perpanjangan

| Jenis | Berlaku untuk | Perilaku |
|---|---|---|
| Manual | Semua pembayaran web | Pengingat 7, 3, dan 1 hari sebelumnya; berakhir jika tidak dibayar |
| Otomatis | Google Play; App Store pada tahap iOS | Ditagih Google sampai pengguna membatalkannya di Google Play |

## 6. Entitlement

`EntitlementGate` adalah satu-satunya tempat pengecekan hak. Ia membaca `user_entitlements` yang berlaku saat ini, lalu kembali ke fitur paket `free`. Entitlement dan kuota ditulis dalam transaksi yang sama dengan aktivasi. Tanggal akhir selalu diperiksa saat dibaca, sehingga akses tetap berakhir tepat waktu walaupun scheduler terlambat.

## 7. D-04: simulasi margin

Asumsi: GPT-Live $0,05 per menit, kurs **Rp16.500 per USD** (asumsi, bukan kurs hari ini), seluruh kuota terpakai. Biaya suara menjadi **Rp825 per menit**, di atas simulasi PRD sebesar Rp300-700.

| Paket | Harga | Biaya AI suara | Sisa via web | Sisa via store, potongan 15% | Sisa via store, potongan 30% |
|---|---:|---:|---:|---:|---:|
| Basic | 49.000 | 24.750 | 24.250 | 16.900 | 9.550 |
| Pro | 99.000 | 61.875 | 37.125 | 22.275 | 7.425 |
| Premium | 199.000 | 123.750 | 75.250 | 45.400 | 15.550 |

Belum termasuk PPN, evaluasi AI, server, dan akun Free. Biaya Midtrans per transaksi antara lain QRIS 0,7%, GoPay 2%, dan Virtual Account Rp4.000 ([daftar harga](https://midtrans.com/pricing), dibaca Desember 2026). Untuk Basic, itu sekitar Rp343 lewat QRIS tetapi 8% dari harga lewat Virtual Account. Midtrans menulis bahwa produk digital bisa mendapat tarif lain. Potongan store harus dicek sesuai program yang diikuti.

Kebanyakan pengguna tidak menghabiskan kuota, jadi margin nyata akan lebih baik. Namun pengguna Pro yang aktif di mobile hampir tidak menyisakan margin. Pilihannya:

1. Memakai Gemini Live, yang perkiraan tertingginya $0,023 per menit atau kurang dari separuh GPT-Live, jika mutunya cukup. Bisa diganti dari halaman admin.
2. Menurunkan kuota Pro dan Premium.
3. Menaikkan harga, atau membedakan harga di store.

Paket dapat diubah lewat admin, jadi keputusan ini tidak menghambat pembangunan, tetapi harus selesai sebelum peluncuran.
