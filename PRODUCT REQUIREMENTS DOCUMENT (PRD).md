

# PRODUCT REQUIREMENTS DOCUMENT (PRD)
## German Learning & AI Speaking Platform

**Versi:** 1.0  
**Status:** Draft – Development Reference  
**Jenis Produk:** Web Application & Mobile Application  
**Target Pasar:** Indonesia dan pengguna internasional  
**Bahasa Antarmuka:** Bahasa Indonesia dan Bahasa Inggris (dapat dikembangkan)  
**Bahasa Pembelajaran:** Bahasa Jerman  
**Standar Pembelajaran:** Common European Framework of Reference for Languages (CEFR)

---

# 1. EXECUTIVE SUMMARY

## 1.1. Latar Belakang

Pembelajaran bahasa Jerman membutuhkan kombinasi antara pemahaman teori, penguasaan kosakata, tata bahasa, kemampuan mendengarkan, membaca, menulis, dan berbicara.

Salah satu tantangan terbesar dalam pembelajaran bahasa asing adalah terbatasnya kesempatan untuk melakukan praktik percakapan secara langsung. Pengguna sering kali memahami materi secara teori, tetapi belum memiliki kepercayaan diri untuk berkomunikasi menggunakan bahasa Jerman.

Platform ini dikembangkan untuk menyediakan pengalaman pembelajaran bahasa Jerman secara terstruktur melalui web dan aplikasi mobile.

Sistem menggabungkan metode pembelajaran berbasis CEFR dengan teknologi Artificial Intelligence (AI), khususnya AI Voice Conversation, sehingga pengguna dapat belajar materi secara bertahap sekaligus berlatih berbicara dengan AI Tutor.

Platform juga menerapkan sistem subscription untuk mengatur akses fitur premium dan kuota penggunaan AI.

## 1.2. Product Vision

Menjadi platform pembelajaran bahasa Jerman yang menyediakan pengalaman belajar terstruktur, interaktif, dan personal melalui kombinasi materi pembelajaran, latihan, evaluasi, serta percakapan langsung dengan AI Tutor.

## 1.3. Product Objectives

1. Menyediakan pembelajaran bahasa Jerman dari tingkat A1 hingga C2.
2. Membantu pengguna memahami tata bahasa dan kosakata berdasarkan level CEFR.
3. Menyediakan latihan interaktif untuk mengukur pemahaman pengguna.
4. Menghadirkan AI Voice Conversation sebagai sarana praktik berbicara.
5. Memberikan evaluasi dan rekomendasi pembelajaran berdasarkan performa pengguna.
6. Mengimplementasikan sistem subscription dan pengelolaan kuota AI.
7. Menyediakan akses melalui web dan aplikasi mobile.
8. Menyediakan dashboard administrasi untuk pengelolaan materi, pengguna, transaksi, dan sistem.

## 1.4. Target Pengguna

- Pemula yang ingin mempelajari bahasa Jerman dari dasar.
- Pelajar atau mahasiswa yang mempersiapkan studi di Jerman.
- Pekerja yang membutuhkan kemampuan bahasa Jerman.
- Peserta persiapan ujian bahasa Jerman.
- Pengguna yang ingin meningkatkan kemampuan percakapan.
- Pengguna yang ingin belajar secara mandiri dengan bantuan AI.

---

# 2. PRODUCT SCOPE

## 2.1. Platform yang Dikembangkan

Produk terdiri dari dua platform utama yang terhubung dengan satu backend terpusat.

### A. Web Application

Web application menjadi platform utama untuk pembelajaran dan administrasi.

Fitur:
- Registrasi dan login.
- Dashboard pembelajaran.
- Course dan lesson.
- Materi teks, gambar, audio, dan video.
- Interactive exercises.
- Assessment dan progress tracking.
- AI Voice Conversation.
- Subscription dan pembayaran.
- User profile.
- Achievement dan gamification.

### B. Mobile Application

Aplikasi mobile menyediakan pengalaman pembelajaran yang optimal untuk smartphone.

Fitur:
- Registrasi dan login.
- Dashboard pengguna.
- Akses course dan lesson.
- Materi pembelajaran.
- Interactive exercises.
- Listening practice.
- AI Voice Conversation.
- Progress tracking.
- Notifikasi.
- Subscription management.
- User profile.

Mobile application menggunakan backend dan database yang sama dengan web application.

### C. Admin Dashboard

Admin dashboard dapat diakses melalui web dan digunakan untuk mengelola seluruh operasional platform.

Fitur:
- User management.
- Course management.
- Lesson management.
- Exercise management.
- AI configuration.
- Subscription management.
- Payment monitoring.
- Transaction management.
- Analytics dan reporting.
- System configuration.

## 2.2. Di Luar Ruang Lingkup Versi Awal

Fitur berikut tidak menjadi prioritas MVP:

- Kelas live dengan pengajar manusia.
- Marketplace tutor.
- Sertifikasi resmi yang diakui lembaga pengujian bahasa.
- Social learning dan komunitas publik.
- Video conference antarpengguna.
- Sistem ujian resmi Goethe, telc, atau TestDaF.
- AI pronunciation scoring tingkat fonetik yang kompleks.

---

# 3. USER ROLES & ACCESS CONTROL

Sistem memiliki beberapa jenis pengguna.

| Role | Deskripsi |
|---|---|
| Guest | Pengunjung yang belum melakukan registrasi |
| Student | Pengguna yang telah memiliki akun |
| Content Admin | Pengelola materi pembelajaran |
| Support Admin | Pengelola bantuan dan kendala pengguna |
| Finance Admin | Pengelola transaksi dan subscription |
| Super Admin | Pengelola keseluruhan sistem |

## 3.1. Guest

Guest dapat:
- Melihat landing page.
- Melihat informasi fitur.
- Melihat daftar level pembelajaran.
- Melihat informasi paket subscription.
- Melakukan registrasi dan login.

Guest tidak dapat mengakses materi premium maupun AI Conversation.

## 3.2. Student

Student dapat:
- Mengakses materi berdasarkan hak akses.
- Mengikuti lesson.
- Mengerjakan latihan.
- Mengikuti assessment.
- Melihat progress.
- Menggunakan AI Tutor sesuai kuota.
- Membeli subscription.
- Melihat riwayat pembayaran.
- Mengelola profil.

## 3.3. Content Admin

Content Admin dapat:
- Membuat dan mengubah course.
- Membuat module dan lesson.
- Mengelola materi.
- Mengelola exercise.
- Mengelola assessment.
- Mengatur level CEFR.
- Mengatur publikasi materi.

## 3.4. Support Admin

Support Admin dapat:
- Melihat data pengguna yang diperlukan untuk penanganan.
- Melihat kendala penggunaan.
- Menangani laporan pengguna.
- Memantau status subscription tanpa mengubah transaksi keuangan.

## 3.5. Finance Admin

Finance Admin dapat:
- Melihat transaksi.
- Memeriksa status pembayaran.
- Melihat riwayat subscription.
- Mengelola refund sesuai kewenangan.
- Membuat laporan transaksi.

## 3.6. Super Admin

Super Admin memiliki akses konfigurasi menyeluruh dengan pembatasan berdasarkan audit dan keamanan sistem.

---

# 4. LEARNING MANAGEMENT SYSTEM (LMS)

## 4.1. CEFR Learning Structure

Sistem pembelajaran harus mengikuti standar CEFR.

| Level | Nama | Fokus Pembelajaran |
|---|---|---|
| A1 | Beginner | Dasar bahasa Jerman |
| A2 | Elementary | Komunikasi sederhana |
| B1 | Intermediate | Komunikasi dalam situasi sehari-hari |
| B2 | Upper Intermediate | Komunikasi lebih kompleks |
| C1 | Advanced | Penggunaan bahasa secara fleksibel |
| C2 | Proficient | Penguasaan bahasa tingkat lanjut |

Setiap level memiliki struktur pembelajaran yang terdiri dari:

CEFR Level → Course → Module → Lesson → Content → Exercise → Assessment.

Contoh struktur:

**A1 – Beginner**
- Course 1: Introduction to German.
- Module 1: German Alphabet.
- Lesson 1: Introduction to German Letters.
- Lesson 2: German Pronunciation.
- Lesson 3: Basic Greetings.
- Module 2: Introducing Yourself.
- Lesson 1: Name and Personal Information.
- Lesson 2: Asking Questions.
- Lesson 3: Introducing Other People.

Struktur tersebut hanya contoh dan dapat dikembangkan oleh Content Admin.

## 4.2. Course Management

Setiap course memiliki informasi:

- Course title.
- Course description.
- CEFR level.
- Thumbnail.
- Learning objectives.
- Estimated duration.
- Course status.
- Course order.
- Subscription requirement.
- Published date.

Status course:
- Draft.
- Published.
- Archived.

## 4.3. Module Management

Setiap course memiliki beberapa module.

Informasi module:
- Module title.
- Description.
- Learning objectives.
- Sequence number.
- Estimated duration.
- Module status.

## 4.4. Lesson Management

Setiap module terdiri dari beberapa lesson.

Informasi lesson:
- Lesson title.
- Lesson description.
- Learning objectives.
- Estimated duration.
- Lesson order.
- Content type.
- Access requirement.
- Completion criteria.

Lesson dapat berisi beberapa jenis konten.

## 4.5. Learning Content Types

Sistem harus mendukung:

1. Rich Text Content.
2. Image Content.
3. Audio Content.
4. Video Content.
5. Vocabulary List.
6. Grammar Explanation.
7. Example Sentences.
8. Dialogue.
9. Downloadable Material.

Konten harus dapat disusun secara fleksibel oleh Content Admin.

## 4.6. Vocabulary Learning

Fitur vocabulary digunakan untuk mempelajari kosakata bahasa Jerman.

Setiap vocabulary memiliki:
- German word.
- Indonesian translation.
- English translation (opsional).
- Article (der, die, das).
- Plural form.
- Part of speech.
- Example sentence.
- Audio pronunciation.
- CEFR level.
- Topic/category.

Fitur tambahan:
- Save vocabulary.
- Favorite vocabulary.
- Vocabulary review.
- Flashcard.
- Random vocabulary practice.

Pengguna dapat mengakses daftar kosakata yang telah dipelajari.

## 4.7. Grammar Learning

Materi grammar disusun berdasarkan level CEFR.

Contoh materi:
- Personal Pronouns.
- Definite and Indefinite Articles.
- Nominativ.
- Akkusativ.
- Dativ.
- Verb Conjugation.
- Modal Verbs.
- Separable Verbs.
- Sentence Structure.
- Tenses.
- Konjunktiv.
- Passive Voice.

Setiap materi memiliki:
- Penjelasan.
- Formula atau struktur.
- Contoh kalimat.
- Terjemahan.
- Catatan penting.
- Latihan terkait.

## 4.8. Exercise System

Sistem menyediakan beberapa jenis latihan.

| Exercise Type | Deskripsi |
|---|---|
| Multiple Choice | Memilih jawaban yang benar |
| Fill in the Blank | Melengkapi kalimat |
| Matching | Mencocokkan kosakata |
| Sentence Arrangement | Menyusun kata menjadi kalimat |
| Listening | Menjawab berdasarkan audio |
| Translation | Menerjemahkan kalimat |
| True or False | Menentukan benar atau salah |
| Short Answer | Memberikan jawaban singkat |
| Vocabulary Quiz | Menguji penguasaan kosakata |
| Grammar Quiz | Menguji pemahaman grammar |

Setiap exercise memiliki:
- Question.
- Instruction.
- Answer options jika diperlukan.
- Correct answer.
- Explanation.
- Score weight.
- Difficulty.
- Sequence.

Sistem harus mendukung:
- Randomized questions.
- Automatic scoring.
- Answer review.
- Exercise history.
- Retry mechanism.
- Per-question feedback.

Untuk soal yang membutuhkan penilaian subjektif, sistem dapat menggunakan AI evaluation dengan batasan yang jelas dan hasil yang dapat ditinjau.

## 4.9. Assessment

Assessment digunakan untuk mengukur kemampuan pengguna pada setiap level atau course.

Jenis assessment:
- Placement Test.
- Module Assessment.
- Course Assessment.
- Level Assessment.

Placement Test digunakan untuk memberikan rekomendasi level awal. Hasilnya merupakan estimasi kemampuan, bukan sertifikasi CEFR resmi.

Assessment memiliki:
- Question bank.
- Time limit.
- Passing score.
- Maximum attempts.
- Randomization.
- Result summary.
- Review answers.

## 4.10. Learning Progress

Sistem harus menyimpan progress pengguna.

Data yang dicatat:
- Course enrollment.
- Completed lesson.
- Completed exercise.
- Assessment score.
- Total learning time.
- Current CEFR level.
- Learning streak.
- Last learning activity.

Progress ditampilkan melalui dashboard pengguna.

---

# 5. AI TUTOR & VOICE CONVERSATION

## 5.1. Objective

AI Tutor merupakan fitur utama yang membedakan platform ini dari LMS konvensional.

Pengguna dapat melakukan percakapan menggunakan suara secara langsung dengan AI Tutor untuk melatih kemampuan berbicara bahasa Jerman.

AI Tutor harus berperan sebagai pengajar bahasa Jerman, bukan sekadar chatbot umum.

## 5.2. AI Technology

Rekomendasi teknologi:
- OpenAI Realtime API.
- WebRTC untuk komunikasi audio real-time.
- Laravel sebagai backend orchestration.
- Provider abstraction untuk memungkinkan pergantian model atau AI provider.

Arsitektur komunikasi:

User Microphone → WebRTC → AI Realtime Service → Audio Response → User.

Laravel bertanggung jawab untuk:
- Authentication.
- Session authorization.
- Quota validation.
- Session initialization.
- Conversation metadata.
- Usage tracking.
- Transcript storage.
- Evaluation.
- Billing dan quota ledger.

Kredensial rahasia AI tidak boleh disimpan di frontend atau aplikasi mobile.

Untuk koneksi real-time, backend harus membuat session atau ephemeral credential sesuai mekanisme resmi provider.

## 5.3. AI Tutor Personas

Sistem menyediakan beberapa karakter AI Tutor.

### Anna
- Perempuan.
- Friendly.
- Patient.
- Cocok untuk pemula.
- Menggunakan kalimat sederhana.

### Markus
- Laki-laki.
- Professional.
- Tegas tetapi komunikatif.
- Cocok untuk latihan percakapan formal.

### Sophie
- Perempuan.
- Casual.
- Natural.
- Cocok untuk percakapan sehari-hari.

Karakter dapat ditambah melalui konfigurasi admin.

## 5.4. Conversation Modes

Sistem menyediakan tiga mode utama.

### A. Guided Conversation

Pengguna mengikuti percakapan berdasarkan topik dan skenario.

Contoh:
- Introducing Yourself.
- Ordering Food.
- Shopping.
- Asking for Directions.
- At the Airport.
- Job Interview.
- University Registration.
- Doctor Appointment.

AI Tutor memberikan arahan dan pertanyaan sesuai skenario.

### B. Free Conversation

Pengguna dapat melakukan percakapan bebas menggunakan bahasa Jerman.

AI harus tetap berperan sebagai tutor dan memberikan koreksi secara proporsional.

### C. Roleplay Conversation

AI dan pengguna memainkan peran tertentu.

Contoh:

Scenario: Ordering Coffee.

AI Tutor: Guten Morgen! Was möchten Sie bestellen?

User: Ich möchte ein Kaffee.

AI Tutor: Sehr gut! Eine kleine Korrektur: "Ich möchte einen Kaffee." Kaffee menggunakan Akkusativ maskulin. Möchten Sie noch etwas?

AI harus dapat melanjutkan percakapan secara natural.

## 5.5. CEFR-Based AI Behavior

AI Tutor wajib menyesuaikan tingkat bahasa berdasarkan level pengguna.

| Level | AI Behavior |
|---|---|
| A1 | Kalimat pendek, kosakata dasar, tempo lambat |
| A2 | Kalimat sederhana dan percakapan sehari-hari |
| B1 | Percakapan lebih panjang dengan variasi topik |
| B2 | Diskusi dan argumentasi |
| C1 | Percakapan kompleks dan bahasa formal |
| C2 | Bahasa natural, idiom, nuansa, dan ekspresi tingkat lanjut |

AI tidak boleh memberikan percakapan yang terlalu kompleks kepada pengguna A1 tanpa alasan pedagogis.

## 5.6. AI Conversation Workflow

1. Pengguna membuka menu AI Conversation.
2. Sistem menampilkan pilihan tutor.
3. Pengguna memilih CEFR level.
4. Pengguna memilih conversation mode.
5. Pengguna memilih scenario jika diperlukan.
6. Sistem memeriksa subscription dan kuota.
7. Pengguna memberikan izin akses microphone.
8. Backend menginisialisasi session.
9. WebRTC menghubungkan pengguna dengan AI.
10. Percakapan berlangsung secara real-time.
11. Sistem menyimpan metadata dan transcript.
12. Session berakhir.
13. Sistem melakukan evaluasi.
14. Pengguna melihat hasil percakapan.

## 5.7. AI Evaluation

Setelah percakapan selesai, AI memberikan evaluasi berdasarkan:

| Parameter | Penjelasan |
|---|---|
| Grammar | Ketepatan tata bahasa |
| Vocabulary | Penggunaan kosakata |
| Fluency | Kelancaran percakapan |
| Comprehension | Kemampuan memahami pertanyaan |
| Response Quality | Kesesuaian jawaban |
| Pronunciation | Pelafalan, jika tersedia analisis audio yang memadai |

Setiap parameter dapat memiliki skor 0–100 dengan penjelasan.

AI juga memberikan:
- Kesalahan yang ditemukan.
- Kalimat yang seharusnya digunakan.
- Saran perbaikan.
- Vocabulary baru.
- Grammar yang perlu dipelajari.
- Rekomendasi latihan selanjutnya.

Catatan: Pronunciation tidak boleh dinilai hanya berdasarkan transcript. Jika sistem belum memiliki kemampuan analisis audio fonetik yang memadai, parameter ini harus ditampilkan sebagai belum tersedia.

## 5.8. Conversation History

Pengguna dapat melihat:
- Tanggal percakapan.
- Durasi.
- AI Tutor yang digunakan.
- Conversation mode.
- Scenario.
- Transcript.
- Evaluation result.
- Learning recommendations.

Pengguna juga dapat menghapus riwayat sesuai kebijakan retensi data.

## 5.9. AI Quota Management

Setiap pengguna memiliki kuota AI.

Contoh:
- Free: 5 menit.
- Basic: 30 menit per bulan.
- Pro: 75 menit per bulan.
- Premium: 150 menit per bulan.

Kuota dihitung berdasarkan durasi penggunaan yang ditentukan oleh sistem.

Ketentuan:
- Kuota tidak boleh dapat dimanipulasi dari frontend.
- Pengurangan kuota harus dicatat di backend.
- Sistem menggunakan ledger untuk setiap penggunaan.
- Session yang gagal harus memiliki mekanisme pembatalan atau penyesuaian kuota.
- Pengguna dapat melihat sisa kuota.
- Kuota harus mengikuti periode subscription.
- Kebijakan pembulatan durasi harus konsisten dan dijelaskan kepada pengguna.

## 5.10. AI Prompt Management

Prompt AI harus dapat dikelola melalui admin dashboard.

Konfigurasi:
- System instruction.
- Tutor persona.
- CEFR level.
- Conversation mode.
- Scenario.
- Correction style.
- Response language.
- Voice configuration.
- Evaluation instruction.

Prompt harus memiliki versioning agar perubahan konfigurasi dapat dilacak.

---

# 6. SUBSCRIPTION & MONETIZATION

## 6.1. Business Model

Platform menggunakan model freemium dan subscription.

Pengguna dapat menggunakan fitur dasar secara gratis, sedangkan fitur premium memerlukan subscription aktif.

## 6.2. Subscription Plans

Harga berikut merupakan asumsi awal untuk validasi bisnis, bukan harga final.

| Paket | Harga/Bulan | Kuota AI |
|---|---:|---:|
| Free | Rp0 | 5 menit |
| Basic | Rp49.000 | 30 menit |
| Pro | Rp99.000 | 75 menit |
| Premium | Rp199.000 | 150 menit |

Setiap paket dapat memiliki:
- Nama.
- Harga.
- Billing interval.
- AI quota.
- Learning access.
- Feature access.
- Maximum usage.
- Status aktif.

## 6.3. Feature Access Matrix

| Fitur | Free | Basic | Pro | Premium |
|---|---|---|---|---|
| Basic Lessons | Ya | Ya | Ya | Ya |
| Premium Lessons | Terbatas | Ya | Ya | Ya |
| Exercise | Terbatas | Ya | Ya | Ya |
| Assessment | Terbatas | Ya | Ya | Ya |
| AI Conversation | 5 menit | 30 menit | 75 menit | 150 menit |
| Conversation History | Terbatas | Ya | Ya | Ya |
| Advanced Evaluation | Tidak | Terbatas | Ya | Ya |
| Learning Analytics | Dasar | Dasar | Lengkap | Lengkap |

Matriks fitur harus dapat diubah melalui admin dashboard.

## 6.4. Subscription Lifecycle

Status subscription:
- Pending.
- Active.
- Expired.
- Canceled.
- Past Due.
- Suspended.
- Refunded.

Sistem harus mendukung:
- New subscription.
- Upgrade.
- Downgrade.
- Renewal.
- Cancellation.
- Expiration.
- Payment failure.
- Refund.
- Grace period jika diaktifkan.

Setiap perubahan subscription harus tercatat dalam subscription event.

## 6.5. Subscription Rules

1. Pengguna hanya memperoleh akses premium jika entitlement aktif.
2. Pembayaran yang belum terkonfirmasi tidak boleh mengaktifkan subscription.
3. Status subscription harus ditentukan backend.
4. Perubahan paket harus memiliki aturan prorata atau berlaku pada periode berikutnya.
5. Pembatalan auto-renew tidak otomatis mengakhiri akses yang sudah dibayar.
6. Refund harus memperbarui entitlement sesuai kebijakan.
7. Kuota AI harus mengikuti periode dan aturan paket.
8. Riwayat subscription harus tetap tersimpan meskipun pengguna berganti paket.

---

# 7. PAYMENT GATEWAY & BILLING

## 7.1. Payment Architecture

Sistem pembayaran menggunakan backend terpusat melalui Laravel.

Payment provider yang direkomendasikan:

| Platform | Payment Provider |
|---|---|
| Web | Midtrans atau Xendit |
| Android | Google Play Billing |
| iOS | Apple In-App Purchase / StoreKit |

Untuk MVP, disarankan memulai dari web payment menggunakan Midtrans atau Xendit, kemudian mengintegrasikan mobile billing sesuai kebutuhan distribusi aplikasi.

## 7.2. Web Payment

Payment gateway yang direkomendasikan:

**Midtrans**
- Virtual Account.
- QRIS.
- E-wallet.
- Kartu kredit/debit yang didukung.
- Metode pembayaran lain sesuai ketersediaan akun.

**Xendit**
- Payment API.
- Invoice.
- E-wallet.
- Virtual Account.
- QRIS.
- Subscription dan recurring payment pada metode yang memenuhi persyaratan.

Pemilihan final harus mempertimbangkan biaya transaksi, metode pembayaran, recurring support, settlement, refund, dan kebutuhan operasional.

## 7.3. Mobile Payment

Untuk pembelian subscription digital di aplikasi mobile:

- Android menggunakan Google Play Billing sesuai kebijakan Google Play.
- iOS menggunakan Apple In-App Purchase sesuai kebijakan App Store.

Akses subscription yang dibeli di platform lain harus mengikuti ketentuan distribusi masing-masing store dan storefront yang berlaku.

Sistem tidak boleh mengasumsikan seluruh metode pembelian web dapat selalu ditawarkan langsung di aplikasi mobile.

## 7.4. Payment Flow

### Web

1. Pengguna memilih paket.
2. Sistem membuat payment transaction.
3. Backend mengirim permintaan ke payment gateway.
4. Gateway mengembalikan informasi pembayaran.
5. Pengguna melakukan pembayaran.
6. Gateway mengirim webhook.
7. Backend memvalidasi webhook.
8. Backend memperbarui status transaksi.
9. Subscription diaktifkan setelah pembayaran valid.
10. Entitlement dan kuota diperbarui.

### Android

1. Pengguna memilih paket.
2. Aplikasi memulai Google Play Billing.
3. Google Play memproses transaksi.
4. Aplikasi mengirim purchase token ke backend.
5. Backend memverifikasi transaksi ke Google Play Developer API.
6. Backend memperbarui subscription.
7. Sistem memberikan entitlement.

### iOS

1. Pengguna memilih paket.
2. Aplikasi memulai StoreKit purchase.
3. Apple memproses transaksi.
4. Aplikasi mengirim data transaksi ke backend.
5. Backend memverifikasi transaksi menggunakan mekanisme resmi Apple.
6. Backend memperbarui subscription.
7. Sistem memberikan entitlement.

## 7.5. Recurring Payment

Sistem harus mendukung dua jenis pembayaran:

**Manual Renewal**
- Pengguna membayar kembali setiap periode.
- Sistem mengirim notifikasi sebelum masa subscription berakhir.
- Akses berakhir sesuai tanggal expiration jika tidak diperpanjang.

**Automatic Renewal**
- Subscription diperpanjang secara otomatis melalui metode yang mendukung recurring.
- Memerlukan persetujuan pengguna.
- Mendukung payment retry sesuai kemampuan provider.
- Mendukung cancellation.
- Mendukung status past due.

Tidak semua metode pembayaran mendukung automatic renewal. QRIS dan Virtual Account, misalnya, tidak boleh diasumsikan otomatis memperpanjang subscription.

## 7.6. Payment Security

Ketentuan:
- Jangan mempercayai status pembayaran dari frontend.
- Validasi signature atau autentikasi webhook.
- Implementasikan idempotency.
- Simpan payload webhook.
- Cegah aktivasi subscription ganda.
- Verifikasi purchase token mobile melalui server.
- Jangan menyimpan data kartu pembayaran secara langsung.
- Catat seluruh perubahan transaksi.

## 7.7. Payment Notifications

Sistem mengirim notifikasi:
- Pembayaran berhasil.
- Pembayaran gagal.
- Subscription aktif.
- Subscription akan berakhir.
- Subscription diperpanjang.
- Subscription dibatalkan.
- Kuota AI habis.
- Subscription expired.

Notifikasi dapat dikembangkan melalui email, push notification, dan in-app notification.

---

# 8. USER DASHBOARD

## 8.1. Student Dashboard

Dashboard pengguna menampilkan:

- Welcome message.
- Current CEFR level.
- Current learning streak.
- Learning progress.
- Continue Learning.
- Recommended Lessons.
- AI Quota.
- Subscription status.
- Recent activities.
- Latest assessment result.
- Vocabulary review.

## 8.2. Learning Analytics

Pengguna dapat melihat:
- Total lesson completed.
- Total learning time.
- Average exercise score.
- Assessment performance.
- AI conversation usage.
- Grammar performance.
- Vocabulary progress.
- Learning activity history.

Analitik harus memberikan informasi yang mudah dipahami dan relevan untuk meningkatkan proses belajar.

---

# 9. GAMIFICATION

Fitur gamification bertujuan meningkatkan konsistensi belajar.

## 9.1. Learning Streak

Menghitung jumlah hari pengguna melakukan aktivitas pembelajaran yang memenuhi kriteria.

## 9.2. XP Points

Pengguna mendapatkan XP dari:
- Menyelesaikan lesson.
- Menyelesaikan exercise.
- Menyelesaikan assessment.
- Melakukan AI conversation.
- Mencapai target belajar.

## 9.3. Achievement

Contoh achievement:
- First Lesson.
- First Conversation.
- 7-Day Streak.
- Vocabulary Master.
- Grammar Beginner.
- A1 Completed.

## 9.4. Leaderboard

Leaderboard dapat dikembangkan pada tahap lanjutan dengan memperhatikan privasi dan pengaturan visibilitas profil.

---

# 10. ADMIN DASHBOARD

## 10.1. Admin Overview

Dashboard admin menampilkan:
- Total users.
- Active users.
- New registrations.
- Active subscriptions.
- Subscription revenue.
- Payment success rate.
- AI usage.
- AI operational cost.
- Course completion.
- Recent transactions.

## 10.2. User Management

Admin dapat:
- Melihat pengguna.
- Mencari pengguna.
- Melihat profil.
- Melihat subscription.
- Melihat progress.
- Melihat penggunaan AI.
- Mengubah status akun sesuai kewenangan.
- Melihat audit log.

## 10.3. Course Management

Admin dapat mengelola:
- CEFR levels.
- Courses.
- Modules.
- Lessons.
- Learning contents.
- Vocabulary.
- Grammar.
- Exercises.
- Assessments.

## 10.4. AI Management

Admin dapat:
- Mengelola AI personas.
- Mengelola prompt.
- Mengelola conversation scenarios.
- Mengatur model provider.
- Mengatur konfigurasi suara.
- Mengatur batas kuota.
- Memantau penggunaan.
- Memantau estimasi biaya.
- Melihat error log.

## 10.5. Subscription Management

Admin dapat:
- Mengelola paket.
- Mengubah harga untuk pembelian baru.
- Mengatur benefit.
- Mengatur kuota.
- Melihat subscriber.
- Melihat status subscription.
- Melihat riwayat perubahan.

Perubahan paket tidak boleh secara otomatis mengubah kontrak subscription lama tanpa aturan migrasi yang jelas.

## 10.6. Transaction Management

Admin dapat:
- Melihat transaksi.
- Memfilter transaksi.
- Melihat detail pembayaran.
- Melihat payment provider.
- Melihat status webhook.
- Melihat refund.
- Mengekspor laporan.

## 10.7. Audit Log

Aktivitas penting harus dicatat, termasuk:
- Login admin.
- Perubahan materi.
- Perubahan subscription plan.
- Perubahan harga.
- Perubahan kuota.
- Perubahan prompt.
- Perubahan transaksi.
- Perubahan konfigurasi sistem.

---

# 11. USER INTERFACE & USER EXPERIENCE

## 11.1. Design Direction

Desain aplikasi harus memiliki karakter:
- Modern.
- Minimalist.
- Educational.
- Friendly.
- Clean.
- Responsive.
- Consistent.

Gunakan visual identity yang menggabungkan nuansa pendidikan bahasa Jerman dan teknologi modern.

Hindari tampilan yang terlalu ramai atau terlalu menyerupai dashboard administrasi pada halaman pembelajaran.

## 11.2. Web Pages

Halaman publik:
1. Landing Page.
2. About.
3. Learning Levels.
4. Pricing.
5. Login.
6. Register.
7. Forgot Password.
8. Terms and Conditions.
9. Privacy Policy.

Halaman Student:
1. Dashboard.
2. My Learning.
3. Course Detail.
4. Module Detail.
5. Lesson Detail.
6. Exercise.
7. Assessment.
8. Vocabulary.
9. AI Conversation.
10. Conversation History.
11. Learning Progress.
12. Subscription.
13. Payment History.
14. Profile.
15. Notification.

Halaman Admin:
1. Admin Dashboard.
2. User Management.
3. Role & Permission.
4. CEFR Management.
5. Course Management.
6. Module Management.
7. Lesson Management.
8. Content Management.
9. Exercise Management.
10. Assessment Management.
11. AI Tutor Management.
12. AI Prompt Management.
13. AI Usage Monitoring.
14. Subscription Management.
15. Transaction Management.
16. Reports.
17. Audit Logs.
18. System Settings.

## 11.3. Mobile Screens

Mobile application memiliki:
1. Splash Screen.
2. Onboarding.
3. Login.
4. Register.
5. Home Dashboard.
6. Learning Levels.
7. Course Detail.
8. Lesson Detail.
9. Exercise.
10. Assessment.
11. AI Tutor.
12. Conversation History.
13. Vocabulary.
14. Progress.
15. Subscription.
16. Profile.
17. Notification.

## 11.4. Responsive Design

Web harus mendukung:
- Desktop.
- Laptop.
- Tablet.
- Mobile browser.

Mobile application harus mendukung ukuran layar smartphone yang umum digunakan.

---

# 12. SYSTEM ARCHITECTURE

## 12.1. Recommended Technology Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 13* |
| Programming Language | PHP 8.4* |
| Web Frontend | React + TypeScript |
| Web Integration | Inertia.js |
| Styling | Tailwind CSS |
| Mobile | Flutter |
| Database | MySQL 8 |
| Cache | Redis |
| Queue | Laravel Queue + Redis |
| Real-time Audio | OpenAI Realtime API |
| Audio Transport | WebRTC |
| Payment Web | Midtrans / Xendit |
| Android Billing | Google Play Billing |
| iOS Billing | Apple StoreKit |
| Storage | S3-compatible object storage |
| Web Server | Nginx |
| Deployment | Docker |
| Monitoring | Application logging and monitoring |

*Versi framework dan runtime harus diverifikasi kompatibilitasnya pada saat implementasi.*

## 12.2. High-Level Architecture

```text
                 WEB APPLICATION
                React + Inertia.js
                       |
                       |
                 MOBILE APPLICATION
                      Flutter
                       |
                       |
                 HTTPS REST API
                       |
                LARAVEL BACKEND
                       |
       +---------------+----------------+
       |               |                |
   MySQL 8           Redis          AI Service
       |               |                |
   Main Data        Cache/Queue    OpenAI Realtime
       |                                |
       |                              WebRTC
       |
   Subscription Engine
       |
   Payment Integration
       |
   Midtrans / Xendit
   Google Play Billing
   Apple StoreKit
```

## 12.3. Backend Responsibilities

Laravel bertanggung jawab atas:
- Authentication.
- Authorization.
- API management.
- Course management.
- Learning progress.
- Exercise scoring.
- Assessment.
- Subscription.
- Entitlement.
- Payment verification.
- AI session management.
- AI quota management.
- Analytics.
- Notifications.
- Audit logging.

## 12.4. Mobile and Web Integration

Web dan mobile menggunakan backend yang sama.

Ketentuan:
- Tidak membuat business logic subscription terpisah.
- Tidak membuat kuota AI terpisah.
- Tidak membuat data learning progress terpisah.
- Seluruh entitlement diperiksa oleh backend.
- API harus memiliki versioning.
- Authentication harus aman untuk web dan mobile.
- Mobile harus mendukung refresh token dan session revocation.

## 12.5. Backend Architecture Style

Gunakan modular monolith sebagai pendekatan awal.

Pisahkan domain berdasarkan module:
- Identity.
- Learning.
- Assessment.
- AI Conversation.
- Subscription.
- Payment.
- Notification.
- Analytics.
- Administration.

Microservices tidak diperlukan pada tahap awal kecuali ada kebutuhan skalabilitas yang terbukti.

---

# 13. DATABASE DESIGN REQUIREMENTS

Database harus dirancang secara relational dengan foreign key, indexing, unique constraints, dan transaction management.

Berikut kelompok tabel yang harus disiapkan.

## 13.1. Identity & Access

| Table | Fungsi |
|---|---|
| users | Data pengguna |
| user_profiles | Profil pengguna |
| roles | Daftar role |
| permissions | Daftar permission |
| role_user | Relasi user dan role |
| permission_role | Relasi role dan permission |
| user_sessions | Informasi session jika diperlukan |

## 13.2. Learning Management

| Table | Fungsi |
|---|---|
| cefr_levels | Level A1–C2 |
| courses | Data course |
| course_enrollments | Enrollment pengguna |
| modules | Data module |
| lessons | Data lesson |
| lesson_contents | Konten lesson |
| lesson_progress | Progress lesson |
| vocabularies | Data kosakata |
| vocabulary_categories | Kategori kosakata |
| user_vocabularies | Kosakata yang disimpan pengguna |
| grammar_topics | Materi grammar |
| grammar_examples | Contoh grammar |

## 13.3. Exercise & Assessment

| Table | Fungsi |
|---|---|
| exercises | Data exercise |
| exercise_questions | Pertanyaan |
| exercise_options | Pilihan jawaban |
| exercise_attempts | Riwayat pengerjaan |
| exercise_answers | Jawaban pengguna |
| assessments | Data assessment |
| assessment_questions | Pertanyaan assessment |
| assessment_attempts | Riwayat assessment |
| assessment_answers | Jawaban assessment |

## 13.4. AI Conversation

| Table | Fungsi |
|---|---|
| ai_providers | Konfigurasi AI provider |
| ai_tutors | Karakter AI Tutor |
| ai_prompt_versions | Versi prompt |
| ai_scenarios | Skenario percakapan |
| ai_sessions | Session percakapan |
| ai_messages | Transcript percakapan |
| ai_evaluations | Hasil evaluasi |
| ai_usage_records | Penggunaan AI |

## 13.5. Subscription & Payment

| Table | Fungsi |
|---|---|
| subscription_plans | Paket subscription |
| subscription_features | Benefit paket |
| subscriptions | Subscription pengguna |
| subscription_events | Riwayat perubahan subscription |
| payment_providers | Provider pembayaran |
| payment_transactions | Transaksi pembayaran |
| payment_webhook_events | Log webhook |
| store_products | Product ID Google/Apple |
| store_transactions | Transaksi mobile store |
| refunds | Data refund |
| user_entitlements | Hak akses pengguna |
| ai_quota_ledgers | Mutasi kuota AI |

## 13.6. Gamification

| Table | Fungsi |
|---|---|
| user_xp | Total XP |
| xp_transactions | Riwayat XP |
| achievements | Daftar achievement |
| user_achievements | Achievement pengguna |
| learning_streaks | Riwayat streak |

## 13.7. System & Administration

| Table | Fungsi |
|---|---|
| notifications | Notifikasi |
| user_notifications | Status notifikasi pengguna |
| audit_logs | Aktivitas sistem |
| system_settings | Konfigurasi sistem |
| support_tickets | Laporan kendala |
| media_files | Metadata file |

## 13.8. Database Rules

1. Gunakan UUID atau ULID untuk entitas yang perlu identifier publik.
2. Gunakan foreign key untuk relasi penting.
3. Gunakan index untuk kolom pencarian dan relasi.
4. Gunakan unique constraint untuk identifier transaksi.
5. Gunakan soft delete pada data yang sesuai.
6. Jangan menghapus riwayat transaksi.
7. Simpan waktu menggunakan standar UTC di backend.
8. Konversikan waktu ke timezone pengguna ketika ditampilkan.
9. Gunakan database transaction untuk proses pembayaran dan kuota.
10. Gunakan ledger sebagai sumber audit perubahan saldo kuota.

---

# 14. API REQUIREMENTS

Backend harus menyediakan REST API yang konsisten dan terdokumentasi.

## 14.1. Authentication

Contoh endpoint:

```text
POST   /api/v1/auth/register
POST   /api/v1/auth/login
POST   /api/v1/auth/logout
POST   /api/v1/auth/refresh
POST   /api/v1/auth/forgot-password
POST   /api/v1/auth/reset-password
GET    /api/v1/auth/me
```

## 14.2. Learning

```text
GET    /api/v1/cefr-levels
GET    /api/v1/courses
GET    /api/v1/courses/{id}
GET    /api/v1/modules/{id}
GET    /api/v1/lessons/{id}
POST   /api/v1/lessons/{id}/complete
GET    /api/v1/learning/progress
```

## 14.3. Exercise

```text
GET    /api/v1/exercises/{id}
POST   /api/v1/exercises/{id}/submit
GET    /api/v1/exercises/{id}/attempts
GET    /api/v1/exercise-attempts/{id}
```

## 14.4. AI Conversation

```text
GET    /api/v1/ai/tutors
GET    /api/v1/ai/scenarios
POST   /api/v1/ai/sessions
POST   /api/v1/ai/sessions/{id}/initialize
POST   /api/v1/ai/sessions/{id}/complete
GET    /api/v1/ai/sessions
GET    /api/v1/ai/sessions/{id}
GET    /api/v1/ai/sessions/{id}/evaluation
GET    /api/v1/ai/quota
```

Endpoint initialization harus mengembalikan credential atau konfigurasi koneksi yang aman dan memiliki masa berlaku terbatas.

## 14.5. Subscription

```text
GET    /api/v1/subscription/plans
GET    /api/v1/subscription/current
POST   /api/v1/subscription/checkout
POST   /api/v1/subscription/cancel
GET    /api/v1/subscription/history
GET    /api/v1/subscription/entitlements
```

## 14.6. Payment

```text
POST   /api/v1/payments/checkout
GET    /api/v1/payments
GET    /api/v1/payments/{id}
POST   /api/v1/payments/{id}/verify

POST   /api/v1/webhooks/midtrans
POST   /api/v1/webhooks/xendit
POST   /api/v1/webhooks/google-play
POST   /api/v1/webhooks/apple
```

Webhook endpoint harus mengikuti mekanisme autentikasi dan verifikasi masing-masing provider.

## 14.7. API Standards

Setiap API harus:
- Menggunakan HTTP status code yang sesuai.
- Memiliki response format konsisten.
- Memiliki validasi input.
- Memiliki authorization.
- Memiliki rate limiting.
- Memiliki error handling.
- Memiliki pagination untuk data list.
- Memiliki API versioning.
- Memiliki dokumentasi OpenAPI.

---

# 15. SECURITY REQUIREMENTS

Keamanan menjadi kebutuhan utama karena sistem mengelola akun pengguna, transaksi, dan data percakapan.

## 15.1. Authentication Security

- Password hashing menggunakan mekanisme Laravel yang aman.
- Token harus memiliki expiration.
- Mendukung logout dan token revocation.
- Mendukung email verification.
- Mendukung password reset.
- Mendukung multi-device session management.

## 15.2. Authorization

- Implementasikan Role-Based Access Control.
- Validasi hak akses pada backend.
- Jangan hanya menyembunyikan menu pada frontend.
- Pisahkan permission admin dan student.
- Gunakan prinsip least privilege.

## 15.3. Payment Security

- Verifikasi webhook.
- Idempotency.
- Server-side transaction verification.
- Audit transaksi.
- Pencegahan replay.
- Pencegahan double activation.
- Verifikasi mobile store purchase.

## 15.4. AI Security

- API key disimpan di backend.
- Gunakan ephemeral credentials.
- Terapkan rate limit.
- Terapkan quota validation.
- Batasi durasi session.
- Cegah manipulasi usage.
- Simpan data percakapan sesuai consent dan kebijakan privasi.

## 15.5. Data Privacy

Sistem harus memiliki:
- Privacy Policy.
- Terms and Conditions.
- User consent.
- Data retention policy.
- Account deletion process.
- Data export jika diperlukan.
- Kebijakan penggunaan data untuk AI.
- Pengaturan penyimpanan transcript dan audio.

Audio pengguna tidak boleh disimpan secara permanen tanpa tujuan, dasar pemrosesan, dan persetujuan yang sesuai.

---

# 16. NON-FUNCTIONAL REQUIREMENTS

## 16.1. Performance

Target awal:
- Halaman utama dapat dimuat dengan cepat pada jaringan normal.
- API response untuk operasi umum ditargetkan di bawah 500 ms pada kondisi normal, tidak termasuk operasi eksternal.
- Pagination digunakan untuk dataset besar.
- Query database harus dioptimalkan.
- Media menggunakan object storage dan CDN jika diperlukan.

Target performa harus divalidasi melalui load testing.

## 16.2. Scalability

Sistem harus dapat dikembangkan untuk:
- Pertumbuhan jumlah pengguna.
- Penambahan course.
- Penambahan AI Tutor.
- Penambahan AI provider.
- Peningkatan transaksi.
- Penambahan platform mobile.

## 16.3. Availability

Target availability awal ditetapkan sebesar 99,5% per bulan, dengan pengecualian maintenance terjadwal dan gangguan layanan pihak ketiga sesuai kebijakan SLA.

## 16.4. Maintainability

- Menggunakan modular architecture.
- Mengikuti coding standard.
- Memiliki automated tests.
- Memiliki dokumentasi.
- Menggunakan version control.
- Menggunakan environment terpisah.
- Menggunakan database migration.
- Menggunakan CI/CD.

## 16.5. Compatibility

Web:
- Chrome.
- Edge.
- Firefox.
- Safari.

Mobile:
- Android.
- iOS.

Versi minimum OS ditetapkan berdasarkan kebutuhan Flutter dan kebijakan distribusi aplikasi pada saat rilis.

---

# 17. NOTIFICATION SYSTEM

Sistem menyediakan notifikasi melalui:

- In-app notification.
- Email.
- Push notification.

Jenis notifikasi:
- Welcome notification.
- Lesson reminder.
- Learning streak reminder.
- Assessment result.
- AI quota warning.
- Subscription reminder.
- Payment confirmation.
- Payment failure.
- Subscription expiration.
- New learning content.

Pengguna harus dapat mengatur preferensi notifikasi yang tidak wajib.

---

# 18. ANALYTICS & REPORTING

## 18.1. Student Analytics

- Learning activity.
- Learning duration.
- Course completion.
- Exercise score.
- Assessment result.
- AI conversation history.
- AI quota usage.
- Vocabulary progress.

## 18.2. Business Analytics

Admin dapat memantau:
- Total registered users.
- Monthly active users.
- Daily active users.
- Conversion rate.
- Subscription revenue.
- Monthly recurring revenue jika model recurring digunakan.
- Churn rate.
- Payment success rate.
- AI cost per user.
- AI cost per minute.
- Gross margin.
- Subscription distribution.

## 18.3. AI Cost Monitoring

Sistem harus menyimpan penggunaan AI berdasarkan:
- User.
- Session.
- Model.
- Provider.
- Durasi.
- Token atau unit penggunaan jika tersedia.
- Estimasi biaya.
- Actual cost jika provider menyediakannya.

Tujuannya untuk memastikan harga subscription tetap memiliki margin yang sehat.

---

# 19. BUSINESS RULES

Aturan bisnis berikut wajib diterapkan:

1. Setiap pengguna harus memiliki akun sebelum menggunakan fitur pembelajaran personal.
2. Guest hanya dapat mengakses konten publik.
3. Setiap lesson memiliki status dan urutan.
4. Pengguna dapat mengulang lesson.
5. Progress lesson harus tersimpan.
6. Assessment memiliki aturan penilaian.
7. AI Conversation membutuhkan kuota yang mencukupi.
8. AI quota dikelola backend.
9. Subscription aktif menjadi dasar entitlement.
10. Pembayaran harus terverifikasi sebelum subscription aktif.
11. Transaksi tidak boleh diproses dua kali.
12. Perubahan paket harus memiliki histori.
13. Penggunaan AI harus tercatat.
14. Admin memiliki batasan permission.
15. Seluruh perubahan penting harus masuk audit log.
16. Data pengguna tidak boleh digunakan di luar kebijakan privasi.
17. Akses lintas platform harus mematuhi ketentuan Apple dan Google Play.

---

# 20. IMPLEMENTATION ROADMAP

Pengembangan dilakukan secara bertahap agar fondasi sistem dapat diuji sebelum fitur kompleks dibangun.

## Phase 1 – Foundation

Fokus:
- Project initialization.
- Backend architecture.
- Web frontend setup.
- Database setup.
- Authentication.
- RBAC.
- Admin dashboard foundation.
- API documentation.

Deliverables:
- Project berjalan.
- Authentication berfungsi.
- Role dan permission berfungsi.
- Database migration tersedia.
- Struktur modul terbentuk.

## Phase 2 – Learning Management System

Fokus:
- CEFR management.
- Course management.
- Module management.
- Lesson management.
- Content management.
- Vocabulary.
- Grammar.
- Exercise.
- Assessment.
- Learning progress.

Deliverables:
- Admin dapat mengelola materi.
- Student dapat mengikuti pembelajaran.
- Progress tersimpan.
- Exercise dapat dinilai.

## Phase 3 – AI Tutor

Fokus:
- AI provider abstraction.
- Realtime API integration.
- WebRTC.
- Tutor personas.
- Conversation scenarios.
- AI session management.
- Quota management.
- Transcript.
- AI evaluation.

Deliverables:
- Pengguna dapat berbicara dengan AI.
- Session tercatat.
- Quota terkelola.
- Evaluasi tersedia.

## Phase 4 – Subscription & Payment

Fokus:
- Subscription plan.
- Entitlement engine.
- Midtrans atau Xendit.
- Payment webhook.
- Transaction history.
- Subscription lifecycle.
- AI quota allocation.

Deliverables:
- Pengguna dapat membeli paket.
- Pembayaran terverifikasi.
- Subscription aktif otomatis setelah valid.
- Kuota diperbarui sesuai paket.

## Phase 5 – Mobile Application

Fokus:
- Flutter project.
- Authentication.
- Learning dashboard.
- Course dan lesson.
- Exercise.
- AI conversation.
- Push notification.
- Mobile billing integration.

Deliverables:
- Aplikasi Android.
- Integrasi backend.
- Sinkronisasi progress.
- AI conversation pada mobile.
- Integrasi Google Play Billing.

Integrasi iOS StoreKit dilakukan pada tahap distribusi iOS sesuai kebutuhan dan kesiapan akun developer.

## Phase 6 – Analytics & Gamification

Fokus:
- XP.
- Achievement.
- Streak.
- Analytics.
- Business dashboard.
- AI cost monitoring.

Deliverables:
- Gamification berfungsi.
- Dashboard analytics tersedia.
- Laporan bisnis tersedia.

## Phase 7 – Testing & Production

Fokus:
- Unit testing.
- Feature testing.
- Integration testing.
- Security testing.
- Performance testing.
- UAT.
- Production deployment.
- Monitoring.

Deliverables:
- Sistem siap produksi.
- Dokumentasi deployment.
- Backup dan recovery procedure.
- Operational monitoring.

---

# 21. TESTING & ACCEPTANCE CRITERIA

## 21.1. Authentication

- User dapat melakukan registrasi.
- User dapat login dan logout.
- User dapat reset password.
- Role dan permission bekerja sesuai aturan.
- API menolak akses yang tidak berwenang.

## 21.2. Learning Management

- Admin dapat membuat CEFR level.
- Admin dapat membuat course.
- Admin dapat membuat module.
- Admin dapat membuat lesson.
- Admin dapat mengelola materi.
- Student dapat mengakses materi sesuai entitlement.
- Progress dapat tersimpan.

## 21.3. Exercise & Assessment

- Student dapat mengerjakan latihan.
- Sistem dapat melakukan penilaian otomatis.
- Hasil tersimpan.
- Student dapat melihat pembahasan.
- Assessment mengikuti aturan yang telah ditetapkan.

## 21.4. AI Conversation

- User dapat memilih AI Tutor.
- User dapat memilih level CEFR.
- User dapat memulai percakapan.
- Audio dapat dikirim dan diterima secara real-time.
- AI menyesuaikan respons dengan level pengguna.
- Transcript tersimpan sesuai kebijakan.
- Evaluasi tersedia setelah session.
- Quota terpotong sesuai aturan.
- Session gagal tidak menyebabkan pengurangan kuota yang tidak semestinya.

## 21.5. Subscription & Payment

- User dapat melihat paket.
- User dapat memulai checkout.
- Sistem dapat menerima webhook.
- Sistem memvalidasi pembayaran.
- Subscription aktif setelah pembayaran valid.
- Subscription tidak aktif jika pembayaran gagal.
- Duplicate webhook tidak menghasilkan aktivasi ganda.
- Kuota berubah sesuai paket.
- Riwayat transaksi tersimpan.

## 21.6. Mobile Application

- User dapat login.
- User dapat mengakses course.
- User dapat mengerjakan latihan.
- Progress sinkron dengan web.
- AI conversation berjalan.
- Subscription dapat diverifikasi.
- Akses sesuai entitlement backend.

## 21.7. Admin Dashboard

- Admin dapat mengelola materi.
- Admin dapat mengelola pengguna sesuai permission.
- Admin dapat memantau transaksi.
- Admin dapat memantau AI usage.
- Admin dapat melihat audit log.

---

# 22. RISKS & MITIGATION

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Biaya AI terlalu tinggi | Margin bisnis menurun | Quota, monitoring, usage limit |
| AI response tidak konsisten | Kualitas pembelajaran menurun | Prompt versioning dan evaluasi |
| Koneksi audio tidak stabil | Pengalaman pengguna buruk | WebRTC monitoring dan reconnect |
| Webhook gagal | Status transaksi tidak sinkron | Retry dan reconciliation |
| Double transaction | Subscription ganda | Idempotency |
| Penyalahgunaan akun | Biaya dan keamanan | Rate limit dan session management |
| Materi tidak terstruktur | Pengalaman belajar buruk | CEFR content governance |
| Store policy berubah | Distribusi aplikasi terganggu | Compliance review berkala |
| AI memberikan koreksi salah | Pembelajaran keliru | Evaluation validation dan content review |

---

# 23. INITIAL BUSINESS ASSUMPTIONS

Asumsi berikut digunakan untuk perencanaan awal dan harus divalidasi melalui pengujian pasar.

## 23.1. Subscription Pricing

| Paket | Harga | Kuota AI |
|---|---:|---:|
| Free | Rp0 | 5 menit |
| Basic | Rp49.000/bulan | 30 menit |
| Pro | Rp99.000/bulan | 75 menit |
| Premium | Rp199.000/bulan | 150 menit |

## 23.2. AI Cost

Biaya AI belum dapat ditetapkan sebagai angka tetap karena bergantung pada:
- Model yang digunakan.
- Audio input.
- Audio output.
- Token usage.
- Durasi percakapan.
- Model pricing.
- Infrastruktur tambahan.

Perkiraan biaya Rp300–700 per menit hanya boleh digunakan sebagai simulasi awal, bukan jaminan biaya produksi.

## 23.3. Initial Market

Target awal adalah pengguna Indonesia yang ingin:
- Belajar bahasa Jerman dari nol.
- Mempersiapkan studi atau pekerjaan di Jerman.
- Meningkatkan kemampuan percakapan.
- Mempersiapkan ujian bahasa Jerman.

---

# 24. DEFINITION OF DONE

Sebuah fitur dinyatakan selesai apabila:

1. Fitur berjalan sesuai requirement.
2. Backend validation tersedia.
3. Authorization diterapkan.
4. Error handling tersedia.
5. Unit atau feature test tersedia sesuai kebutuhan.
6. UI responsif.
7. Tidak ada critical bug.
8. Dokumentasi teknis diperbarui.
9. Database migration tersedia.
10. Fitur telah melewati pengujian.
11. Tidak terdapat secret atau API key pada frontend.
12. Perubahan telah masuk version control.

---

# 25. FINAL TECHNICAL DECISIONS

Rekomendasi teknologi untuk implementasi awal:

| Komponen | Keputusan |
|---|---|
| Web | Laravel + React + Inertia.js |
| Mobile | Flutter |
| Backend | Laravel REST API |
| Database | MySQL 8 |
| Cache & Queue | Redis |
| AI Voice | OpenAI Realtime API |
| Audio Transport | WebRTC |
| Web Payment | Midtrans atau Xendit |
| Android Payment | Google Play Billing |
| iOS Payment | Apple StoreKit |
| Storage | S3-compatible storage |
| Deployment | Docker + Nginx |
| Architecture | Modular Monolith |

**Prinsip arsitektur utama:** Web dan mobile harus menggunakan satu backend, satu sumber data, satu subscription engine, satu entitlement engine, dan satu sistem pengelolaan kuota AI.

Dengan demikian, pengguna tidak memiliki progress pembelajaran atau kuota AI yang berbeda ketika berpindah dari web ke aplikasi mobile.

---

# 26. INSTRUCTIONS FOR AI CODING AGENT

Dokumen PRD ini merupakan sumber requirement utama selama pengembangan.

Coding agent wajib mengikuti ketentuan berikut:

## 26.1. General Instructions

1. Baca dan pahami keseluruhan PRD sebelum menulis kode.
2. Analisis repository dan teknologi yang sudah tersedia.
3. Jangan langsung membangun seluruh fitur dalam satu tahap.
4. Gunakan arsitektur modular.
5. Terapkan clean code dan separation of concerns.
6. Jangan membuat business logic utama di frontend.
7. Semua proses pembayaran harus diverifikasi backend.
8. Semua kuota AI harus dikelola backend.
9. Gunakan database migration.
10. Jangan membuat dummy implementation yang seolah-olah sudah terintegrasi dengan layanan produksi.

## 26.2. Initial Documentation

Sebelum implementasi, buat dokumen berikut:

```text
docs/
├── architecture.md
├── database-design.md
├── erd.md
├── api-specification.md
├── authentication-and-authorization.md
├── learning-management-system.md
├── ai-integration.md
├── ai-quota-management.md
├── subscription-and-billing.md
├── payment-integration.md
├── mobile-application.md
├── security.md
├── testing-strategy.md
└── implementation-roadmap.md
```

## 26.3. Development Rules

- Gunakan Laravel conventions.
- Gunakan Form Request untuk validasi.
- Gunakan Service atau Action class untuk business logic.
- Gunakan Policy atau Gate untuk authorization.
- Gunakan API Resource untuk response.
- Gunakan queue untuk proses asynchronous.
- Gunakan database transaction untuk proses kritis.
- Gunakan idempotency untuk payment processing.
- Gunakan interface atau adapter untuk integrasi eksternal.
- Gunakan automated testing.
- Hindari duplikasi logic antara web dan mobile.

## 26.4. Implementation Priority

Urutan pengembangan:

1. Foundation & Authentication.
2. User Management & RBAC.
3. Learning Management System.
4. Exercise & Assessment.
5. AI Tutor & Voice Conversation.
6. AI Quota Management.
7. Subscription & Entitlement.
8. Web Payment Gateway.
9. Flutter Mobile Application.
10. Mobile Billing.
11. Analytics & Gamification.
12. Production Hardening.

## 26.5. First Task

Pada tahap pertama, coding agent hanya boleh:

1. Menganalisis repository.
2. Memeriksa environment dan versi dependency.
3. Menentukan arsitektur final.
4. Menyusun dokumen teknis.
5. Membuat ERD.
6. Menyusun database design.
7. Menyusun API specification.
8. Mengidentifikasi risiko dan dependency eksternal.
9. Menyusun tahapan implementasi.

**Jangan mulai membangun seluruh fitur sebelum dokumen arsitektur dan database selesai ditinjau.**

---

# END OF DOCUMENT

**Dokumen ini menjadi acuan utama pengembangan German Learning & AI Speaking Platform.**

