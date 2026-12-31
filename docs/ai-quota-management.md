# Manajemen Kuota AI

Status: ledger dan kuota Free **sudah dibangun**. Bagian 6 dibangun bersama subscription di Fase 4.

## 1. Aturan

| Aturan | Nilai |
|---|---|
| Satuan | Detik; ditampilkan sebagai menit dan detik |
| Pembulatan (D-06) | Naik ke detik penuh, tanpa pembulatan ke menit |
| Batas satu session (D-06) | 15 menit, atau sisa kuota jika lebih kecil |
| Minimum untuk memulai | 60 detik |
| Session bersamaan | Satu per pengguna |
| Sisa kuota di akhir periode | Hangus |
| Kuota Free (D-03) | 5 menit, sekali per akun terverifikasi |

**D-03 dan D-06 sudah disetujui.** PRD menulis "per bulan" pada paket berbayar tetapi tidak pada paket Free. Kuota gratis diberikan sekali per akun karena pengguna gratis yang aktif berbulan-bulan akan terus menimbulkan biaya tanpa pendapatan. Dengan GPT-Live seharga $0,05 per menit, biaya suaranya paling banyak $0,25 per akun, di luar evaluasi.

Jumlah menit gratis bisa diubah di **Admin > Pengaturan AI**. Perubahan membuat versi paket Free yang baru dan hanya berlaku untuk akun yang belum menerimanya. Admin juga bisa menambah atau mengurangi menit satu pengguna di halaman pengguna itu, dengan alasan yang tercatat di audit log.

Sisa menit dan lama maksimal ditampilkan sebelum percakapan dimulai.

## 2. Buku besar

Saldo tidak pernah diubah tanpa baris baru di `ai_quota_ledgers`.

| Jenis | Tanda | Kapan |
|---|:-:|---|
| `grant` | + | Periode dimulai atau diperbarui |
| `reserve` | - | Session diinisialisasi |
| `release` | + | Reservasi dikembalikan setelah session selesai atau gagal |
| `consume` | - | Pemakaian nyata |
| `adjust` | + atau - | Koreksi admin dengan alasan |
| `expire` | - | Periode berakhir |

`ai_quota_periods` menyimpan ringkasan untuk pembacaan cepat dan sebagai baris yang dikunci. Saldo tersedia = `granted - used - reserved`. Pemeriksaan harian membandingkannya dengan jumlah ledger dan menulis error di log jika berbeda.

## 3. Contoh

Paket Basic, 1.800 detik, percakapan 4 menit 12 detik:

| Langkah | Ledger | Saldo |
|---|---:|---:|
| Periode dimulai | grant +1.800 | 1.800 |
| Session diinisialisasi | reserve -900 | 900 |
| Session selesai: reservasi dikembalikan | release +900 | 1.800 |
| Session selesai: pemakaian | consume -252 | 1.548 |

`release` dan `consume` ditulis dalam satu transaksi, sehingga saldo antara tidak pernah terlihat.

## 4. Alur

**Inisialisasi**

1. Mulai transaksi, kunci periode kuota aktif.
2. Tolak jika sudah ada session berjalan atau saldo kurang dari 60 detik.
3. Tulis `reserve`, simpan `reserved_seconds`, commit.
4. Panggil penyedia di luar transaksi.
5. Jika gagal, tulis `release` penuh dan tandai `failed`.

**Penyelesaian**

1. Kunci session dan ubah `active` menjadi `ending`. Hanya pemanggil pertama yang lolos.
2. Tutup session di penyedia, di luar transaksi.
3. Dalam satu transaksi, tulis `release` sebesar reservasi, lalu `consume` sebesar `min(durasi, reservasi)`.
4. Commit, lalu antre evaluasi.

**Durasi** adalah angka resmi dari penyedia jika ada, tetapi tidak pernah lebih besar dari jam server. Tanpa angka resmi, dipakai jam server dari tersambung sampai ditutup.

## 5. Kegagalan

| Kejadian | Pemotongan |
|---|---|
| Penyedia menolak atau SDP gagal | 0 |
| Klien melapor gagal dalam 40 detik pertama dan tutor belum berkata apa pun | 0 |
| Koneksi pengguna putus di tengah | Durasi resmi, atau sampai tanda hidup terakhir |
| Klien tidak memanggil `complete` | Ditutup server setelah 45 detik tanpa tanda hidup, atau pada tenggat |
| Permintaan penyelesaian datang dua kali | Sekali, dijamin `idempotency_key` |
| Session berjalan saat periode berakhir | Dibebankan ke periode saat session dimulai |

Durasi dari klien tidak pernah dipakai. Laporan gagal memang datang dari klien, jadi keringanannya dibatasi lima kali dalam 24 jam per pengguna. Setelah itu percakapan dihitung biasa.

## 6. Perubahan paket

Setiap periode langganan punya periode kuotanya sendiri.

- **Perpanjangan dan downgrade:** kuota baru terbuka saat periodenya mulai; sisa kuota lama `expire`.
- **Upgrade:** periode lama ditutup, sisanya `expire`, dan kuota paket baru terbuka penuh.
- **Ditangguhkan admin:** kuotanya tertutup, lalu terbuka lagi dengan sisa yang sama jika dipulihkan.
- **Refund penuh:** sisa kuota periode itu `expire`.
- **Berakhir:** kembali ke paket Free tanpa kuota gratis baru. Sisa kuota gratis yang belum terpakai tetap ada.

Kuota paket dipakai lebih dulu daripada sisa kuota gratis.

Pengguna diberi tahu saat sisa kuotanya 20%, dan sekali lagi saat sisanya tidak cukup untuk satu percakapan.
