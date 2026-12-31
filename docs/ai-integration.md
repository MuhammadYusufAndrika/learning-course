# Integrasi AI Tutor

Status: **sudah dibangun**. Suara dari penyedia asli **belum pernah dicoba** karena belum ada API key; alurnya baru diuji dengan penyedia tiruan lokal. Fakta tentang penyedia diperiksa di dokumentasi resmi pada 30 Desember 2026.

## 1. Prinsip

1. Audio mengalir langsung antara klien dan penyedia lewat WebRTC.
2. Klien tidak pernah menerima API key. Ia hanya menerima jawaban SDP untuk satu koneksi.
3. Server menentukan kapan session dimulai, berapa lama, dan kapan ditutup.
4. Penyedia bisa diganti dari halaman admin tanpa mengubah kode.

## 2. Penyedia

Kebutuhannya dua, dan penyedianya dipilih terpisah:

| Kebutuhan | Pilihan | Awal |
|---|---|---|
| **Suara**: berbicara dengan siswa | OpenAI GPT-Live, Google Gemini Live | GPT-Live |
| **Teks**: evaluasi dan memeriksa jawaban terbuka | Anthropic Claude, OpenAI, Google Gemini | Claude |

Claude tidak ada di pilihan suara karena API-nya tidak menyediakan percakapan suara.

### API key

Isi key yang akan dipakai di `website/.env`. Boleh satu, dua, atau ketiganya:

```dotenv
OPENAI_API_KEY=
ANTHROPIC_API_KEY=
GEMINI_API_KEY=
```

Setelah itu buka **Admin > Pengaturan AI**: tekan "Uji key" untuk memeriksa key dan nama model tanpa biaya, lalu "Pakai ini". Nama model dan harganya bisa diubah di halaman yang sama. Percakapan yang sedang berjalan tetap memakai penyedia lama sampai selesai.

OpenAI saja atau Gemini saja sudah cukup untuk semuanya, asalkan suara dan teks sama-sama dipindahkan ke penyedia itu. Dengan key Claude saja, evaluasi dan pemeriksaan jawaban berjalan, tetapi percakapan suara tidak.

### Langganan bukan API key

Langganan ChatGPT, Claude, atau Gemini dan pemakaian API adalah dua tagihan yang berbeda:

- **ChatGPT:** pemakaian API ditagih terpisah dari langganan [[1]](https://help.openai.com/en/articles/8156019-is-api-usage-included-in-chatgpt-subscriptions).
- **Claude:** langganan berbayar juga terpisah dari API [[2]](https://support.claude.com/en/articles/9876003). Pengecualiannya paket Max, Ultra, dan Team, yang mendapat kredit API bulanan dan boleh dipakai di aplikasi sendiri. Kredit itu harus diklaim dan hangus tiap siklus [[3]](https://support.claude.com/en/articles/17154008-monthly-api-credits-for-max-ultra-and-team-plans). Kredit ini hanya menutup bagian teks.
- **Gemini:** API punya tier gratis dan tier berbayar sendiri. Data di tier gratis dipakai Google untuk mengembangkan produknya, jadi jangan dipakai untuk siswa sungguhan.

### D-01: perbandingan suara

| Hal | GPT-Live (`gpt-live-1.2`) | Gemini Live (`gemini-live-1`) |
|---|---|---|
| Harga | $0,05 per menit aktif | $0,005 masuk + $0,018 keluar per menit |
| Durasi resmi dari penyedia | Ya | Tidak; dipakai jam server |
| Biaya minimum | 15 detik saat koneksi WebRTC dibuat | Tidak disebutkan |
| Suara awal Anna, Markus, Sophie | `nuri`, `flitz`, `juni` | Sulafat, Charon, Aoede |
| Tier gratis | Tidak | Ya, dengan catatan data di atas |

**Keputusan:** GPT-Live menjadi pilihan awal karena durasinya resmi dan harganya tetap per menit, sama seperti kuota yang dijual. Gemini Live kurang dari separuh harganya, jadi layak dibandingkan mutunya. Harga di halaman admin untuk Gemini menjumlahkan masuk dan keluar, sehingga angkanya perkiraan tertinggi.

Yang harus dipastikan dengan key asli sebelum dibuka untuk siswa:

- Mutu suara dan kesesuaian level, terutama tempo untuk A1.
- Pada Gemini: penutupan session WebRTC dari server dan sapaan pembuka. Dokumentasinya tidak membahas kasus ini secara khusus.
- Biaya nyata dibanding perkiraan di halaman admin.

### Model teks

- Claude memakai `claude-opus-5-6`. Model ini mewajibkan retensi data 30 hari di sisi Anthropic.
- Permintaan yang ditolak pengaman Claude otomatis diulang di model lain (`fallbacks: default`). Model yang benar-benar menjawab dicatat di evaluasi.
- Jawaban selalu berupa JSON dengan skema tetap, lalu diperiksa lagi oleh server.

## 3. Alur percakapan

```mermaid
sequenceDiagram
  participant K as Klien
  participant L as Laravel
  participant P as Penyedia suara
  participant T as Penyedia teks
  K->>L: POST /ai/sessions
  L-->>K: session dibuat
  K->>K: izin mikrofon, buat SDP offer
  K->>L: POST /initialize (sdp_offer)
  L->>L: reservasi kuota
  L->>P: buat session (instruksi, suara, SDP)
  P-->>L: ID session, SDP answer
  L-->>K: SDP answer, tenggat
  K->>P: audio WebRTC
  P-->>K: audio dan transcript
  loop tiap 10 detik
    K->>L: PUT /transcript
  end
  K->>L: POST /complete
  L->>P: tutup session
  P-->>L: durasi resmi, jika ada
  L->>L: potong kuota, kembalikan sisa
  L->>T: evaluasi lewat queue
```

Transcript dikirim klien, sehingga siswa secara teknis bisa memalsukan transcript miliknya sendiri. Dampaknya hanya pada evaluasinya sendiri: kuota dan biaya tidak dihitung dari transcript.

## 4. Status session

| Status | Arti | Berikutnya |
|---|---|---|
| `created` | Pilihan tersimpan | `initializing`, `canceled` |
| `initializing` | Kuota tereservasi, menunggu penyedia | `active`, `failed` |
| `active` | Percakapan berjalan | `ending` |
| `ending` | Penutupan diminta | `completed`, `failed` |
| `completed` | Durasi final tercatat | - |
| `failed` | Tidak pernah tersambung | Reservasi dikembalikan |
| `canceled` | Dibatalkan sebelum mulai | - |

Setiap pengguna hanya boleh memiliki satu session `initializing`, `active`, atau `ending`. Database sendiri menolaknya lewat kolom unik `running_user_id`.

## 5. Penutupan dan pengaman

Rancangan awal memakai proses yang terus menyambung ke OpenAI lewat WebSocket sideband. Bagian itu **tidak dibangun**: Gemini tidak menyediakannya, dan server tetap bisa menutup session dengan satu permintaan singkat.

Session ditutup oleh yang pertama terjadi:

1. Siswa menekan selesai atau meninggalkan halaman.
2. Job tertunda berjalan tepat pada `deadline_at`.
3. Scheduler, tiap 15 detik, menemukan session yang lewat tenggat atau tidak memberi tanda hidup selama 45 detik.

Scheduler yang sama melanjutkan session yang macet di `ending` atau `initializing` lebih dari dua menit. Jadi **queue worker dan scheduler harus selalu berjalan**, juga saat pengembangan. `composer dev` menjalankan keduanya.

Klien menutup sendiri percakapan jika tutor tidak bersuara selama 20 detik pertama. Jika server tidak bisa memastikan session sudah tertutup di penyedia, session ditandai `needs_review` dan tampil di halaman pemakaian.

## 6. Prompt

Instruksi disusun server dari komponen yang masing-masing punya versi: aturan dasar, level CEFR, mode percakapan, dan gaya koreksi. Persona tutor dan isi skenario ikut dari datanya. Teks dari pengguna tidak pernah digabung ke instruksi.

Hanya satu versi per komponen yang aktif. Versi lama tidak diubah dan bisa dipakai lagi. Session menyimpan daftar versi yang dipakai sehingga hasil buruk dapat ditelusuri. Isi awalnya ada di `website/app/Modules/Ai/prompts/` dan **perlu ditinjau pengajar bahasa Jerman**.

| Tutor | Level | Karakter |
|---|---|---|
| Anna | A1, A2 | Ramah, sabar, kalimat sederhana |
| Markus | B1-C1 | Profesional, tegas, formal |
| Sophie | A2-B2 | Santai, sehari-hari |

## 7. Evaluasi

- Berjalan di queue setelah session selesai.
- Skor 0-100 untuk Grammar, Vocabulary, Fluency, Comprehension, dan Response Quality, ditambah kesalahan, perbaikan, kosakata baru, grammar, dan rekomendasi latihan.
- Fluency adalah perkiraan dari transcript beserta waktunya, dan ditampilkan demikian.
- **Pronunciation selalu "belum tersedia"** karena audio tidak dianalisis: `pronunciation` NULL dan `pronunciation_available` false.
- Jika ucapan siswa kurang dari 30 detik, tampil "belum cukup data" tanpa skor.
- Kutipan kesalahan harus ada di transcript; jika tidak, butir itu dibuang.
- Jika tetap gagal setelah diulang, statusnya `failed` dengan tombol coba lagi.

### Jawaban terbuka

Terjemahan dan jawaban singkat di luar daftar jawaban diperiksa AI setelah latihan diserahkan, dengan keterangan "Diperiksa AI, yang bisa keliru". Jika AI tidak yakin, atau penyedianya belum disetel, jawaban tetap masuk antrean pemeriksaan admin.

## 8. Pencatatan biaya

`ai_usage_records` mencatat setiap pemakaian suara, evaluasi, dan pemeriksaan jawaban. **Admin > Pemakaian dan biaya** menampilkan biaya per hari, per model, dan per pengguna. Angkanya dihitung dari harga di pengaturan AI, jadi tagihan penyedia tetap yang menentukan.

Admin bisa mengatur batas biaya harian. Jika tercapai, email dikirim ke admin; percakapan **tidak** dihentikan otomatis. Untuk menghentikannya, matikan "Siswa bisa memulai percakapan". Pasang juga batas belanja di akun penyedia sebagai pengaman terakhir.

## 9. Mencoba dengan key asli

1. Isi key di `website/.env`, lalu jalankan ulang `composer dev`.
2. Uji key di **Admin > Pengaturan AI**.
3. Lakukan satu percakapan pendek per tutor, lalu periksa transcript, evaluasi, dan biayanya.

## 10. Sumber

- OpenAI: [WebRTC](https://developers.openai.com/api/docs/guides/voice-webrtc.md), [kontrol server](https://developers.openai.com/api/docs/guides/voice-server-controls.md), [mengelola session GPT-Live](https://developers.openai.com/api/docs/guides/live-conversations.md), [harga](https://developers.openai.com/api/docs/pricing.md)
- Google: [Gemini Live](https://ai.google.dev/gemini-api/docs/live-api/live-interactions), [model `gemini-live-1`](https://ai.google.dev/gemini-api/docs/models/gemini-live-1.md.txt)
