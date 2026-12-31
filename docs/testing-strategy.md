# Strategi Pengujian

## 1. Lapisan

| Lapisan | Alat | Cakupan |
|---|---|---|
| Unit PHP | PHPUnit | Penilaian soal, kuota, batas antar modul |
| Feature PHP | PHPUnit | Setiap endpoint: berhasil, input salah, tanpa hak |
| Analisis statis | Larastan, Pint | Seluruh `app/` |
| Frontend web | `tsc`, linter bawaan starter kit | Seluruh `resources/js` |
| End-to-end web | Playwright | Alur kritis |
| Mobile | `flutter analyze`, `flutter test` | Klien API, antrean offline, pembelian, layar utama |
| Kontrak penyedia | Test terpisah dengan sandbox atau key uji | Midtrans, penyedia AI, Google Play |
| Beban | k6 | Target API di bawah 500 ms |

Semua test Laravel berjalan di MySQL 8.4, database `german_course_test`, karena SQLite tidak meniru `SELECT ... FOR UPDATE` dan perilaku penguncian yang sama.

## 2. Skenario wajib

**Kuota**
- Dua inisialisasi bersamaan menghasilkan satu session.
- Penyedia gagal: saldo kembali penuh.
- Penyelesaian dipanggil dua kali: dipotong sekali.
- Jumlah ledger selalu sama dengan ringkasan periode.
- Durasi kiriman klien diabaikan.
- Laporan gagal yang berlebihan tetap dipotong.

**Pembayaran**
- Signature salah ditolak dan tidak mengubah data.
- Webhook yang sama lima kali, termasuk bersamaan: satu aktivasi dan satu `grant`.
- Webhook `pending` setelah `settlement` tidak menurunkan status.
- Nominal berbeda ditolak.
- Pembayaran gagal tidak mengaktifkan subscription.
- Upgrade menghanguskan sisa paket lama; perpanjangan dan downgrade tidak.
- Refund penuh mencabut akses; refund sebagian tidak.
- Google Play: token milik akun lain ditolak, notifikasi palsu ditolak, dan perpanjangan yang sama hanya memberi kuota sekali.
- Pembelian di aplikasi baru dikonfirmasi ke Google setelah server menerimanya.
- Finance tidak bisa menyetujui refund.

**Otorisasi**
- Matriks role terhadap setiap route admin dijalankan sebagai test berparameter.
- Siswa tidak dapat membuka attempt, session, atau pembayaran milik orang lain.
- Lesson premium ditolak setelah subscription berakhir.

**Pembelajaran**
- Kunci jawaban tidak ada di respons sebelum penyerahan.
- Mengulang lesson, latihan, atau tes tidak menambah XP, dan `rewards:sync` aman diulang.
- Perubahan soal tidak mengubah nilai lama.
- Assessment ditolak setelah tenggat.
- Setiap kunci jawaban di course contoh dinilai benar oleh sistem, dan course-nya memenuhi syarat terbit.

**Laporan**
- Pembelian uji dan yang dikembalikan tidak dihitung sebagai pendapatan.
- Margin kosong sebelum kurs diisi.
- Hanya Finance dan Super Admin yang bisa membuka laporan, dan setiap ekspor tercatat.

**Autentikasi**
- Refresh token lama mencabut session perangkat.
- Reset password mencabut semua perangkat.

## 3. Menjalankan

Dari folder `website/`:

```powershell
php artisan test
```

```powershell
php vendor/bin/phpstan analyse
```

```powershell
npm run check
```

Dari folder `mobile/`:

```powershell
flutter test
```

Test Laravel memerlukan container MySQL: jalankan `docker compose up -d --wait` di folder utama. `php artisan test --parallel` lebih cepat.

Percakapan suara diuji dengan penyedia tiruan (`tests/Support/FakeVoice.php` dan `FakeText.php`). Pembayaran diuji dengan `FakeMidtrans.php`, yang meniru jawaban Midtrans sesuai dokumentasinya. Google Play, Pub/Sub, dan push diuji dengan `FakeGoogle.php`. Semua tiruan itu hanya ada di folder test dan tidak bisa dipilih di aplikasi.

Cache di pengujian memakai memori, sedangkan aplikasi memakai Redis. Redis mengembalikan angka sebagai string, jadi angka yang dibaca dari cache harus diubah tipenya dulu.

## 4. CI

Setiap pull request menjalankan pemeriksaan PHP, web, dan mobile sebagai job paralel, dengan MySQL sebagai service. Definisinya ada di `.github/workflows/ci.yml`. CI juga gagal jika `docs/openapi.json` tidak sesuai kode. Test kontrak penyedia berjalan terjadwal, tidak menghalangi merge.

## 5. Penerimaan

Kriteria PRD bagian 21 menjadi daftar UAT tiap fase. Kualitas AI dinilai manusia: minimal 10 percakapan per level diperiksa pengajar bahasa Jerman untuk ketepatan koreksi dan kesesuaian level.
