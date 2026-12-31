# Keamanan dan Privasi

Status: **menunggu tinjauan**.

## 1. Ancaman utama

| Ancaman | Pencegahan |
|---|---|
| Mengubah status pembayaran dari klien | Status hanya dari webhook tervalidasi dan API gateway |
| Webhook palsu atau diputar ulang | Signature, ambil ulang status, peristiwa unik |
| Rumus berbahaya di ekspor CSV | Sel yang diawali tanda rumus dinetralkan; tiap ekspor tercatat di audit log |
| Memakai AI tanpa memotong kuota | Reservasi di awal, durasi dari penyedia, server menutup session |
| Banyak akun demi kuota gratis | Verifikasi email, rate limit pendaftaran, kuota sekali per akun |
| Pencurian token mobile | Token pendek, refresh berganti, deteksi pemakaian ulang, disimpan terenkripsi dan tidak ikut dicadangkan |
| Pembelian palsu atau milik akun lain di Google Play | Purchase token diperiksa ke Google; terikat pada satu akun |
| Membuka data pengguna lain | Policy kepemilikan, ULID, jawaban 404 |
| Admin menyalahgunakan akses | Permission minimum, 2FA (opsional, wajib jika `ADMIN_REQUIRE_2FA=true`), audit log. Finance hanya bisa mengajukan refund; Super Admin yang memutuskan, dengan konfirmasi password. Super Admin bisa mengajukan sekaligus menyetujui, dan keduanya tercatat |
| Prompt injection lewat ucapan | Instruksi disusun server; tutor tidak punya tool atau akses data; klien tidak bisa mengubah instruksi setelah tersambung |
| Melapor "gagal tersambung" demi percakapan gratis | Hanya 40 detik pertama, sebelum tutor berbicara, maksimal lima kali sehari |
| File unggahan berbahaya | Cek MIME asli, batas ukuran, domain penyimpanan terpisah |

## 2. Rahasia

- API key hanya ada di environment server. Tidak ada di database, repository, bundle web, atau aplikasi mobile. Halaman admin hanya menampilkan apakah key sudah diisi.
- File akun layanan Google Play dan Firebase disimpan di `website/storage/app/private/`, di luar folder publik dan Git.
- Variabel berawalan `VITE_` ikut terkirim ke browser, jadi tidak boleh berisi rahasia.
- CI memindai commit untuk mencari rahasia.
- Sandbox dan produksi memakai kunci berbeda.

## 3. Aplikasi

- HTTPS wajib, HSTS, Content Security Policy, dan cookie `Secure`, `HttpOnly`, `SameSite=Lax`.
- `Permissions-Policy` hanya mengizinkan mikrofon untuk domain sendiri.
- Password di-hash dengan mekanisme Laravel.
- Respons login dan lupa password tidak membocorkan apakah email terdaftar.
- Log tidak memuat token, password, isi transcript, atau purchase token.

## 4. Audit log

Dicatat bersama perubahan datanya dalam satu transaksi: login admin serta perubahan materi, paket, harga, kuota, prompt, transaksi, role, dan pengaturan. Nilai rahasia disamarkan. Aplikasi tidak menyediakan cara mengubah atau menghapus audit log.

## 5. Data pembayaran

Data kartu tidak pernah melewati server kita karena pembayaran memakai halaman gateway. Payload webhook disimpan untuk audit. Purchase token dienkripsi.

## 6. Privasi dan retensi

Usulan **D-07**. Angka-angkanya perlu ditinjau secara hukum, termasuk terhadap UU Pelindungan Data Pribadi.

| Data | Disimpan |
|---|---|
| Audio percakapan | Tidak disimpan; penyimpanan di sisi penyedia dimatikan |
| Transcript dan evaluasi | 12 bulan, atau sampai dihapus pengguna |
| Metadata session dan ledger | Selama diperlukan untuk audit, tanpa isi percakapan |
| Transaksi | Sesuai kewajiban pembukuan dan pajak |
| Payload webhook | 12 bulan |
| Audit log | 24 bulan |

- **Persetujuan:** pemrosesan suara oleh penyedia AI dan penyimpanan transcript diminta terpisah. Tanpa persetujuan kedua, transcript dihapus setelah evaluasi selesai, atau paling lama sehari jika evaluasinya gagal.
- **Penghapusan akun:** masa tunggu 14 hari, lalu data pribadi dan transcript dihapus. Transaksi disimpan dengan identitas yang disamarkan.
- **Ekspor data:** file JSON lewat tautan sementara.
- **Penyedia AI:** aplikasi meminta penyedia tidak menyimpan percakapan (`store: false`) pada OpenAI dan Gemini. Claude Opus 5.6 mewajibkan retensi 30 hari di sisi Anthropic. Tier gratis Gemini tidak boleh dipakai untuk siswa karena datanya dipakai Google. Pengaturan data di akun penyedia yang dipakai diperiksa sebelum produksi dan dijelaskan di Privacy Policy.
- **Anak di bawah umur:** batas usia minimum belum ditentukan PRD dan harus diputuskan sebelum pendaftaran dibuka.

## 7. Pemeriksaan sebelum rilis

- `composer audit` dan `npm audit` tanpa temuan tinggi.
- Test otorisasi untuk setiap endpoint dan role.
- Uji webhook palsu, webhook ganda, dan session AI bersamaan.
- Tinjauan OWASP ASVS level 1.
- Latihan pemulihan backup.
