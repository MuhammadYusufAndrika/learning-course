# Autentikasi dan Otorisasi

Status: **menunggu tinjauan**.

## 1. Dua jalur masuk, satu tabel pengguna

| Klien | Mekanisme | Alasan |
|---|---|---|
| Web dan admin | Cookie session Laravel (Fortify) | Token tidak tersentuh JavaScript; CSRF ditangani framework |
| Mobile | Access token Sanctum + refresh token | Session dapat dicabut per perangkat |

Starter kit di `website/` sudah membawa registrasi, login, reset password, verifikasi email, 2FA, dan passkey untuk web. Yang belum ada adalah jalur mobile, role, dan permission.

## 2. Token mobile

| Token | Umur | Penyimpanan server | Penyimpanan perangkat |
|---|---|---|---|
| Access | 30 menit | Hash di `personal_access_tokens` | Memori |
| Refresh | 60 hari, diperpanjang saat dipakai | Hash SHA-256 di `user_sessions` | Keystore atau Keychain |

Sanctum tidak menyediakan refresh token, jadi modul Identity membuatnya sendiri:

1. Setiap refresh menghasilkan token baru dan token lama tidak berlaku.
2. Jika token **lama** dipakai lagi, seluruh session perangkat itu dicabut karena kemungkinan token dicuri. Ada toleransi 30 detik untuk respons yang hilang di jaringan.
3. Logout, ganti password, reset password, dan penangguhan akun mencabut session terkait.

## 3. Verifikasi email

Pengguna yang belum terverifikasi boleh membuka materi gratis, tetapi tidak dapat memakai AI atau membeli paket. Ini mencegah kuota gratis diambil dengan email palsu.

## 4. Role dan permission

Seorang pengguna dapat memiliki lebih dari satu role. Kode memeriksa **permission**, bukan nama role.

| Permission | Student | Content | Support | Finance | Super |
|---|:-:|:-:|:-:|:-:|:-:|
| `learning.use` | ✓ | | | | ✓ |
| `admin.access` | | ✓ | ✓ | ✓ | ✓ |
| `content.view`, `content.manage`, `content.publish` | | ✓ | | | ✓ |
| `cefr.manage` | | ✓ | | | ✓ |
| `users.view` | | | ✓ | | ✓ |
| `users.suspend` | | | | | ✓ |
| `tickets.manage` | | | ✓ | | ✓ |
| `subscriptions.view` | | | ✓ | ✓ | ✓ |
| `plans.manage` | | | | | ✓ |
| `transactions.view`, `transactions.export` | | | | ✓ | ✓ |
| `refunds.request` | | | | ✓ | ✓ |
| `refunds.approve` | | | | | ✓ |
| `ai.view_usage` | | | | ✓ | ✓ |
| `ai.manage` | | | | | ✓ |
| `quota.adjust` | | | | | ✓ |
| `reports.view` | | | | ✓ | ✓ |
| `roles.manage`, `settings.manage`, `audit.view` | | | | | ✓ |

Support melihat status subscription tanpa nilai transaksi. Guest bukan role di database; Guest adalah permintaan tanpa login.

## 5. Penerapan

1. **Middleware route** memeriksa `admin.access` untuk seluruh `/admin`.
2. **Policy** memeriksa permission dan kepemilikan data. Data milik orang lain dijawab 404, bukan 403.
3. **Form Request** memanggil policy sebelum validasi.
4. **Entitlement** diperiksa terpisah lewat `EntitlementGate`: permission menjawab "bolehkah peran ini", entitlement menjawab "apakah paketnya mencakup ini".
5. Menu yang disembunyikan di UI hanya untuk kenyamanan.

## 6. Perlindungan tambahan akun admin

- 2FA opsional untuk role admin, sesuai keputusan pemilik produk (31 Desember 2026). `ADMIN_REQUIRE_2FA=true` mewajibkannya lagi.
- Aksi sensitif (refund, harga, role) meminta konfirmasi password ulang.
- Super Admin tidak dapat mencabut role Super Admin terakhir.
- Pengaju refund tidak dapat menyetujui refund yang sama.
- Login admin dan semua perubahan dicatat di `audit_logs`.
