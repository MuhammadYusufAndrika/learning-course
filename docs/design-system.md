# Tampilan dan Teks

Website dan aplikasi mobile memakai warna, huruf, dan bentuk yang sama. Nilainya ditulis di dua tempat dan harus diubah bersama:

| | Website | Mobile |
|---|---|---|
| Warna dan huruf | `website/resources/css/app.css` | `mobile/lib/app/theme.dart` |
| Warna untuk artikel, level, dan tutor | `website/resources/js/lib/tones.ts` | `Tone` di `mobile/lib/app/theme.dart` |

## 1. Warna

Latar selalu putih, tulisan `#1f1b3d`, dan tombol utama biru `#2f4df0`. Di atasnya ada enam warna cerah. Tiap warna punya tiga nada: cerah untuk bidang besar, lembut untuk kotak isi, dan kuat untuk tulisan di atas putih atau nada lembut. Tulisan di atas nada cerah selalu gelap.

| Warna | Cerah | Bagian aplikasi | Level | Artikel |
|---|---|---|---|---|
| `sun` | `#ffd43b` | Beranda, paket, pengaturan | B1 | |
| `sky` | `#7ccbff` | Belajar | A2 | der |
| `coral` | `#ff9d8f` | Tutor AI | C1 | die |
| `mint` | `#74e0a4` | Kosakata | A1 | das |
| `lilac` | `#c5b0ff` | Tes; Profil di mobile | C2 | |
| `peach` | `#ffb45e` | Progress | B2 | |

Artikel selalu ditulis, tidak hanya diwarnai, supaya tetap terbaca oleh siswa yang sulit membedakan warna.

Tampilan gelap hanya aktif jika siswa memilihnya di pengaturan. Pengaturan gelap di ponsel atau komputer tidak diikuti.

## 2. Huruf dan bentuk

- **Gabarito** untuk judul, tombol, dan kata Jerman. **Figtree** untuk teks lain. Keduanya berlisensi terbuka. Berkasnya ada di `mobile/assets/fonts`; untuk website, berkasnya diunduh saat build lalu disajikan dari server sendiri.
- Tombol dan kartu yang bisa ditekan punya tepi bawah tebal dan turun saat ditekan. Kotak yang tidak bisa ditekan tidak memakai tepi itu.
- Setiap halaman dibuka dengan satu bidang warna bagiannya. Isinya berada di atas putih.

## 3. Bagian yang interaktif

| Bagian | Yang terjadi |
|---|---|
| Maskot | Mata mengikuti kursor atau berkedip, senang saat jawaban benar, menutup mata saat kata sandi diketik |
| Tebak artikel | Pilih der, die, atau das di Beranda |
| Tangga level | Maskot naik ke level yang dipilih |
| Latihan | Pilihan bernomor, kata yang disusun, pasangan yang berwarna sama, dan tombol ä ö ü ß |
| Kartu kosakata | Kartu dibalik, lalu dijawab dengan tombol, papan ketik, atau geseran |
| Dialog lesson | Terjemahan bisa disembunyikan untuk menguji diri |
| Hujan huruf | Umlaut berjatuhan saat nilainya baik |

Animasi berhenti jika perangkat diatur untuk mengurangi gerakan.

## 4. Teks

- Sapa siswa dengan "Anda", kalimat pendek, huruf kapital hanya di awal.
- Tombol dimulai dengan kata kerja dan menyebut hasilnya: "Periksa jawaban", bukan "Kirim".
- Pesan gagal menyebut apa yang gagal dan apa yang bisa dilakukan. Jawaban salah tidak menyalahkan: "Belum benar".
- Halaman kosong menjelaskan cara mengisinya.
- Kunci terjemahan ditulis dalam bahasa Inggris. Tes mobile menolak teks tanpa terjemahan.

## 5. Logo

Logo lengkap BPI (`website/public/brand/bpi-logo.svg` dan `mobile/assets/brand/bpi-logo.png`) dipakai di halaman yang dilihat sebelum login. Di atas bidang berwarna, logo diberi alas putih. Tempat sempit dan ikon aplikasi memakai tiga segitiganya saja. Maskot balon biru tetap menjadi tokoh pelajaran, bukan logo.

Berkas logo dibuat ulang dari tangkapan layar karena berkas aslinya belum ada. Setelah berkas asli tersedia, ganti di web, Android, dan iOS sekaligus.
