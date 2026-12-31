# Learning Management System

Status: **sudah dibangun**. XP dan achievement dijelaskan di [analytics-and-gamification.md](analytics-and-gamification.md).

## 1. Hierarki dan publikasi

CEFR Level → Course → Module → Lesson → Content → Exercise → Assessment.

- Status materi: `draft`, `published`, `archived`.
- Lesson terlihat siswa hanya jika lesson, module, dan course semuanya `published`.
- Course baru bisa terbit jika punya minimal satu module berisi satu lesson terbit.
- Materi yang diarsipkan hilang dari katalog, tetapi progress dan nilai lama tetap ada.
- Course yang terbit untuk pertama kali diumumkan 10 menit kemudian kepada siswa di level itu. Jika dalam 10 menit itu ditarik lagi, tidak ada yang diberi tahu.
- Admin dapat melihat pratinjau draft sebagai siswa.

## 2. Jenis konten

`lesson_contents.body` divalidasi sesuai jenisnya sebelum disimpan.

| Jenis | Isi `body` |
|---|---|
| `rich_text` | `{ blocks }`, lihat di bawah |
| `image` | `{ caption }`; file di `media_id` |
| `audio` | `{ transcript, language }`; file di `media_id` |
| `video` | `{ transcript, youtube_id }`; `youtube_id` kosong jika memakai file |
| `vocabulary_list` | `{ ids }`; API mengirim `{ items }` berisi kata lengkap |
| `grammar` | `{ id }`; API mengirim `{ topic }` lengkap |
| `example_sentences` | `{ items: [{ german, translation, note }] }` |
| `dialogue` | `{ lines: [{ speaker, german, translation }] }` |
| `download` | `{ name }`; file di `media_id` |

Admin menulis dengan tanda sederhana (`# judul`, `- butir`, `1. nomor`, `> catatan`, `| sel | sel |`, `**tebal**`, `*miring*`). `App\Support\RichText` mengubahnya menjadi daftar blok:

| `type` | Isi |
|---|---|
| `paragraph`, `heading`, `note` | `spans` |
| `list` | `ordered`, `items` (tiap item berisi spans) |
| `table` | `rows` (tiap sel berisi spans); baris pertama adalah judul |

Satu span berbentuk `{ text, bold?, italic? }`. Rich text disimpan sebagai JSON supaya React dan Flutter bisa merendernya dengan komponen masing-masing dan tidak ada HTML dari admin yang dieksekusi.

## 3. Penyelesaian lesson

`lessons.completion_rule` menentukan syaratnya:

| Aturan | Selesai ketika |
|---|---|
| `viewed` | Siswa menekan tombol selesai |
| `exercise_passed` | Nilai exercise lesson mencapai batas |

Lesson dapat diulang kapan saja. Tanggal selesai pertama tidak berubah, dan XP hanya diberikan sekali. Progress course adalah jumlah lesson terbit yang selesai dibagi jumlah lesson terbit.

Lesson terbuka bebas dalam satu course, dengan urutan sebagai rekomendasi. Yang mengunci lesson hanya paket: lesson premium, atau lesson di course premium, membutuhkan entitlement. Lesson pertama course premium tetap terbuka sebagai contoh.

## 4. Penilaian exercise

Penilaian terjadi di server dengan satu kelas per jenis.

| Jenis | Cara menilai |
|---|---|
| Multiple choice, True or false, Vocabulary quiz | Pilihan harus sama |
| Fill in the blank | Teks dinormalisasi, lalu dicocokkan ke daftar jawaban |
| Matching | Nilai sebagian per pasangan benar |
| Sentence arrangement | Urutan kata sama dengan salah satu urutan sah |
| Listening | Mengikuti jenis soal di dalamnya, dengan audio |
| Grammar quiz | Mengikuti jenis soal di dalamnya |
| Translation, Short answer | Cocokkan daftar jawaban; jika tidak cocok, evaluasi AI bila tersedia |

Normalisasi jawaban teks:

- Spasi berlebih dan tanda baca akhir diabaikan.
- `ae`, `oe`, `ue`, `ss` diterima untuk `ä`, `ö`, `ü`, `ß`, dengan catatan pada feedback.
- Huruf kapital pada nomina Jerman dinilai sebagai catatan, bukan kesalahan, kecuali soal memang menguji kapitalisasi.

Id pilihan jawaban dibuat acak untuk setiap attempt, supaya urutan penyimpanannya tidak membocorkan pilihan yang benar.

Jawaban terbuka yang tidak cocok dengan daftar ditandai menunggu dan tidak ikut dihitung dalam nilai. Admin memeriksanya di menu "Jawaban untuk diperiksa", dan jawaban yang dinyatakan benar bisa langsung ditambahkan ke daftar jawaban.

Mulai Fase 3, hasil evaluasi AI ditandai `graded_by = ai`, ditampilkan sebagai penilaian AI, dan bisa ditinjau admin.

## 5. Assessment

- Tenggat dihitung server. Jawaban yang masuk lebih dari 10 detik setelah `deadline_at` ditolak, dan attempt ditutup dengan jawaban tersimpan.
- Batas attempt, nilai lulus, dan jumlah soal diatur per assessment.
- Pembahasan baru terbuka setelah diserahkan.
- Jawaban tersimpan otomatis selama tes. Saat waktu habis, halaman menyerahkan tes sendiri. Jika halamannya sudah ditutup, jadwal server menutup tes dan menilai jawaban yang tersimpan.

**Placement Test** mengambil soal dari A1 naik ke C2. Rekomendasinya adalah level tertinggi yang nilainya mencapai 60% dengan semua level di bawahnya juga tercapai. Siswa boleh memilih level lain. Hasil selalu disertai keterangan bahwa ini estimasi, bukan sertifikasi CEFR.

## 6. Vocabulary

Review memakai sistem Leitner lima kotak: jawaban benar menaikkan kartu, jawaban salah mengembalikannya ke kotak 1. Jaraknya 1, 2, 4, 8, dan 16 hari. Latihan acak mengambil kata dari lesson yang sudah selesai.

## 7. Waktu belajar dan streak

- Klien mengirim durasi berkala. Server membatasi setiap laporan sesuai waktu nyata sejak laporan sebelumnya.
- Lama percakapan dengan tutor AI ikut dihitung, memakai durasi yang ditagih server.
- Hari streak dihitung menurut zona waktu pengguna saat aktivitas terjadi dan disimpan di `local_date`, sehingga pindah zona waktu tidak mengubah riwayat.
- Aktivitas yang memenuhi syarat streak: menyelesaikan lesson, exercise, assessment, atau percakapan AI minimal 1 menit.

## 8. Tata kelola materi

Setiap lesson perlu penulis dan peninjau yang berbeda sebelum terbit. Untuk peluncuran, targetnya satu course A1 lengkap; struktur untuk A2 sampai C2 tersedia, tetapi level tanpa materi ditampilkan sebagai sedang disiapkan. Sistem mencatat perubahan materi di audit log, tetapi belum memaksa penulis dan peninjau berbeda orang.
