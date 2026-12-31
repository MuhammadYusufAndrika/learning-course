# Analitik dan Gamification

Status: **sudah dibangun** pada Fase 6. Leaderboard (PRD 9.4) menyusul.

## 1. XP

| Kegiatan | XP |
|---|---|
| Lesson selesai | 20 |
| Latihan diserahkan | 10 |
| Tes diserahkan | 30 |
| Percakapan AI minimal 1 menit | 20 |
| Target harian tercapai | 10 |
| Achievement | Diatur di tiap achievement |

- Materi yang sama hanya memberi XP sekali. Mengulang lesson, latihan, atau tes tidak menambah XP.
- Tingkat 2 dicapai pada 100 XP. Setiap tingkat berikutnya butuh 100 XP lebih banyak: 300, 600, 1.000, dan seterusnya.
- XP dan tingkatnya tidak membuka materi apa pun. Hak akses hanya mengikuti paket.

## 2. Streak

Hari dihitung menurut zona waktu siswa ([aturannya](learning-management-system.md#7-waktu-belajar-dan-streak)). Streak yang sedang berjalan tetap tampil sampai akhir hari berikutnya, supaya siswa masih bisa melanjutkannya. Streak terlama disimpan di `learning_streaks`.

## 3. Achievement

Delapan achievement bawaan: Lesson Pertama, Percakapan Pertama, Tujuh Hari Beruntun, Tiga Puluh Hari Beruntun, Pemula Tata Bahasa, Ahli Kosakata, Lulus Tes, dan Tamat A1. Admin bisa mengubah atau menambahnya di **Admin > Achievement**.

Yang bisa dihitung: lesson, lesson tata bahasa, latihan, tes yang lulus, percakapan, kata yang dikuasai, hari beruntun, dan semua lesson di satu level.

- Achievement yang sudah didapat tidak dicabut walau targetnya dinaikkan.
- Achievement yang dihentikan tidak bisa didapat lagi, tetapi tetap tampil bagi yang sudah memilikinya.

### Menghitung ulang

XP, streak, dan achievement dihitung dari riwayat belajar setiap ada kegiatan baru. Untuk seluruh riwayat, misalnya setelah memasang Fase 6 atau menambah achievement:

```powershell
php artisan rewards:sync
```

Perintah ini aman diulang dan tidak mengirim pemberitahuan. Hari yang sudah lewat dinilai dengan target harian yang berlaku sekarang karena target lama tidak disimpan.

## 4. Analitik siswa

| Isi | Free, Basic | Pro, Premium |
|---|---|---|
| Rentang | 7 hari | 7, 30, atau 90 hari |
| Waktu belajar per hari dan jumlah kegiatan | Ya | Ya |
| Nilai per latihan tata bahasa, dari yang terendah | - | Ya |
| Nilai per jenis latihan | - | Ya |
| Rata-rata skor percakapan AI | - | Ya |
| Kosakata per kotak review | - | Ya |
| Hasil tes | - | Ya |

Pembagiannya mengikuti fitur `analytics`, yang bisa diubah di **Admin > Paket**. Server yang membatasi rentang dan rinciannya, bukan tampilannya.

## 5. Laporan usaha

Ada di **Admin > Laporan** untuk role Finance dan Super Admin (`reports.view`). Rentangnya 7, 30, atau 90 hari, dibandingkan dengan jumlah hari yang sama tepat sebelumnya sampai jam yang sama. Hari mengikuti `AI_REPORT_TIMEZONE`.

| Angka | Artinya |
|---|---|
| Siswa aktif | Akun dengan kegiatan belajar, bukan sekadar masuk |
| Pelanggan berbayar | Akun dengan paket berbayar yang berlaku sekarang |
| Nilai paket berjalan per bulan | Jumlah harga paket yang berlaku. Yang diperpanjang otomatis hanya langganan Google Play yang tidak dibatalkan, karena paket web dibayar per bulan |
| Pengguna yang pernah membayar | Akun yang pernah berlangganan dibagi semua akun; pembelian yang dikembalikan tidak dihitung |
| Pelanggan yang berhenti | Pelanggan di awal periode yang sekarang tidak lagi punya paket berbayar |
| Dibayar di web | Uang masuk dikurangi pengembalian dana, dicatat pada hari pembayarannya |
| Google Play, perkiraan | Harga paket untuk tiap periode yang dimulai. Google tidak mengirim jumlah uangnya, dan pembelian uji tidak dihitung |
| Tagihan terbayar | Tagihan yang dibayar dibagi yang dibayar, gagal, dibatalkan, atau kedaluwarsa |
| Biaya AI | Perkiraan dari tarif di Pengaturan AI |
| Margin kotor | Pendapatan dikurangi biaya AI dengan kurs yang diisi admin. Biaya pembayaran, potongan store, pajak, dan server **tidak** dihitung |

- Margin kosong sampai kurs diisi. Mengisinya memerlukan `settings.manage`.
- Ekspor CSV berisi angka per hari. Setiap ekspor dan perubahan kurs masuk audit log.
- Angka resmi Google Play tetap ada di Play Console.

## 6. Pemberitahuan belajar

| Jenis | Kapan | Di aplikasi | Push | Bisa dimatikan |
|---|---|---|---|---|
| Selamat datang | Setelah mendaftar | Ya | - | - |
| Achievement | Saat didapat | Ya | - | - |
| Hasil tes | Setelah tes dinilai | Ya | Hanya jika hasilnya datang belakangan | Ya |
| Course baru | 10 menit setelah course terbit pertama kali | Ya | Ya | Ya |
| Pengingat belajar | Pukul 19.00, jika hari itu belum belajar | - | Ya | Ya |

Course baru hanya diumumkan kepada siswa di level itu yang aktif dalam 60 hari terakhir. Jeda 10 menit memberi waktu untuk menarik course yang terbit karena salah tekan. Tidak ada email untuk jenis di atas.
