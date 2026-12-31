# Spesifikasi API

Status: **sudah dibangun**, kecuali yang ditandai fasenya. Base path `/api/v1`. API ini dipakai aplikasi mobile; web memakai Inertia dengan Action yang sama.

## 1. Aturan umum

- **Format:** JSON UTF-8. Nama field `snake_case`. Waktu ISO 8601 UTC. `{id}` selalu ULID `public_id`.
- **Autentikasi:** `Authorization: Bearer <access_token>`.
- **Bahasa pesan:** mengikuti `Accept-Language` (`id` atau `en`).
- **Pagination:** cursor, parameter `cursor` dan `per_page` (default 20, maksimum 100).
- **Idempotency:** endpoint bertanda **IK** wajib menerima header `Idempotency-Key` (UUID). Pengulangan dengan key yang sama mengembalikan hasil pertama.

Respons berhasil:

```json
{ "data": { }, "meta": { "next_cursor": null } }
```

Respons gagal:

```json
{
  "error": {
    "code": "quota_insufficient",
    "message": "Sisa kuota AI tidak mencukupi.",
    "details": { "remaining_seconds": 12, "required_seconds": 60 },
    "request_id": "01JGB2..."
  }
}
```

| HTTP | `code` | Arti |
|---|---|---|
| 401 | `unauthenticated`, `token_expired`, `invalid_refresh_token`, `invalid_challenge` | Token tidak ada, salah, atau kedaluwarsa |
| 403 | `forbidden`, `account_suspended`, `entitlement_required`, `daily_limit_reached`, `email_unverified` | Tidak punya hak |
| 404 | `not_found`, `plan_unavailable` | Tidak ada, tidak dijual, atau milik pengguna lain |
| 409 | `conflict`, `exercise_not_passed`, `attempts_exhausted`, `attempt_closed`, `not_ready`, `session_already_active`, `session_not_startable`, `session_closed`, `session_running`, `consent_required`, `evaluation_not_retryable`, `already_subscribed`, `no_subscription`, `idempotency_key_reused` | Bertentangan dengan kondisi saat ini |
| 422 | `validation_failed`, `invalid_credentials`, `invalid_two_factor_code`, `invalid_reset_token` | Input salah; untuk `validation_failed`, `details` berisi pesan per field |
| 402 | `quota_insufficient` | Kuota AI kurang |
| 429 | `rate_limited` | Terlalu banyak permintaan; lihat `Retry-After` |
| 503 | `provider_unavailable`, `not_configured`, `ai_paused` | Layanan pihak ketiga terganggu, belum disetel, atau dihentikan admin |

Rate limit awal: umum 120/menit per pengguna; login dan lupa password 5/menit per email dan IP; membuat, menyambungkan, dan mengulang evaluasi session AI masing-masing 6/menit per pengguna; webhook tidak dibatasi per pengguna tetapi ukuran payload dibatasi.

Kolom Akses: **P** publik, **S** login, **W** autentikasi webhook.

## 2. Authentication

| Method | Path | Akses | Keterangan |
|---|---|---|---|
| POST | `/api/v1/auth/register` | P | name, email, password, consent versi dokumen, device_name |
| POST | `/api/v1/auth/login` | P | Mengembalikan pasangan token, atau tantangan 2FA jika aktif |
| POST | `/api/v1/auth/two-factor-challenge` | P | Tambahan: menyelesaikan login 2FA |
| POST | `/api/v1/auth/refresh` | P | Refresh token diganti pada setiap pemakaian |
| POST | `/api/v1/auth/logout` | S | Mencabut perangkat saat ini |
| POST | `/api/v1/auth/forgot-password` | P | Respons sama untuk email terdaftar maupun tidak |
| POST | `/api/v1/auth/reset-password` | P | Mencabut semua perangkat |
| POST | `/api/v1/auth/email/resend` | S | Tambahan: kirim ulang verifikasi |
| GET | `/api/v1/auth/me` | S | Profil, level, ringkasan paket |
| GET | `/api/v1/auth/sessions` | S | Tambahan: daftar perangkat |
| DELETE | `/api/v1/auth/sessions/{id}` | S | Tambahan: cabut satu perangkat |

```json
{
  "data": {
    "access_token": "...", "access_expires_at": "2026-12-30T09:30:00Z",
    "refresh_token": "...", "refresh_expires_at": "2027-02-28T09:00:00Z",
    "session_id": "01JGB2..."
  }
}
```

## 3. Profil dan akun (tambahan)

| Method | Path | Akses | Keterangan |
|---|---|---|---|
| PATCH | `/api/v1/profile` | S | Nama, bahasa, zona waktu, target belajar |
| POST | `/api/v1/account/export` | S | Meminta ekspor data |
| DELETE | `/api/v1/account` | S | Menghapus akun; perlu password |
| POST | `/api/v1/support/tickets` | S | Melaporkan kendala |

## 4. Learning

| Method | Path | Akses | Keterangan |
|---|---|---|---|
| GET | `/api/v1/cefr-levels` | P | Enam level, masing-masing dengan course terbitnya |
| GET | `/api/v1/courses` | P | Filter `level`; hanya yang terbit |
| GET | `/api/v1/courses/{id}` | P | Detail dan daftar module |
| POST | `/api/v1/courses/{id}/enroll` | S | Tambahan |
| GET | `/api/v1/modules/{id}` | S | Daftar lesson dengan `is_locked` |
| GET | `/api/v1/lessons/{id}` | S | Konten; 403 `entitlement_required` bila terkunci |
| POST | `/api/v1/lessons/{id}/complete` | S | Aman diulang; 409 `exercise_not_passed` jika lesson mensyaratkan lulus latihan |
| GET | `/api/v1/learning/progress` | S | Ringkasan dan progress per course |
| GET | `/api/v1/learning/dashboard` | S | Tambahan: isi beranda mobile |
| PUT | `/api/v1/learning/level` | S | Tambahan: memilih level belajar |
| GET | `/api/v1/learning/analytics` | S | Tambahan: `days` 7, 30, atau 90; tanpa fitur `analytics` selalu 7 hari dan `details` kosong |
| POST | `/api/v1/learning/activities` | S | Tambahan: durasi belajar; server membatasi nilai wajar |
| GET | `/api/v1/vocabularies` | S | Tambahan: filter level, kategori, `saved`, `favorite` |
| PUT | `/api/v1/vocabularies/{id}/saved` | S | Tambahan: `is_saved`, `is_favorite` |
| GET | `/api/v1/vocabularies/review` | S | Tambahan: kartu yang jatuh tempo |
| GET | `/api/v1/vocabularies/practice` | S | Tambahan: kartu acak dari lesson yang selesai |
| POST | `/api/v1/vocabularies/{id}/review` | S | Tambahan: hasil benar atau salah |
| GET | `/api/v1/grammar-topics` | S | Tambahan |
| GET | `/api/v1/grammar-topics/{id}` | S | Tambahan |
| GET | `/api/v1/achievements` | S | Tambahan: ringkasan XP dan semua achievement beserta kemajuannya |

Menyelesaikan lesson, latihan, dan tes juga mengembalikan `xp_earned`: di `data` untuk lesson, di `meta` untuk latihan dan tes. Nilainya 0 jika materi itu sudah pernah memberi XP.

## 5. Exercise dan Assessment

| Method | Path | Akses | Keterangan |
|---|---|---|---|
| GET | `/api/v1/exercises/{id}` | S | Soal tanpa kunci jawaban |
| POST | `/api/v1/exercises/{id}/start` | S | Tambahan: membuat attempt dan urutan acak, atau melanjutkan yang masih terbuka |
| POST | `/api/v1/exercise-attempts/{id}/submit` | S | Menilai; mengembalikan feedback per soal |
| GET | `/api/v1/exercises/{id}/attempts` | S | Riwayat milik sendiri |
| GET | `/api/v1/exercise-attempts/{id}` | S | Pembahasan |
| GET | `/api/v1/assessments` | S | Tambahan: filter `type` |
| POST | `/api/v1/assessments/{id}/attempts` | S | Tambahan: mulai, atau melanjutkan yang masih terbuka; mengembalikan `deadline_at` |
| PUT | `/api/v1/assessment-attempts/{id}/answers` | S | Tambahan: simpan otomatis; 409 `attempt_closed` jika sudah ditutup |
| POST | `/api/v1/assessment-attempts/{id}/submit` | S | Tambahan |
| GET | `/api/v1/assessment-attempts/{id}` | S | Tambahan: hasil dan pembahasan |

PRD menulis `POST /exercises/{id}/submit`. Di sini penyerahan ditujukan ke attempt, supaya jawaban selalu dinilai terhadap soal yang benar-benar ditampilkan. Karena satu attempt hanya bisa dinilai sekali dan pengulangan mengembalikan hasil pertama, `Idempotency-Key` tidak diperlukan.

Bentuk `answers`, dengan id soal sebagai kunci:

| Jenis soal | Jawaban |
|---|---|
| `multiple_choice` | `{ "option": "<id pilihan>" }` |
| `true_false` | `{ "value": true }` |
| `fill_blank`, `translation`, `short_answer` | `{ "text": "..." }` |
| `matching` | `{ "pairs": { "<id kiri>": "<id kanan>" } }` |
| `sentence_arrangement` | `{ "tokens": ["<id kata>", ...] }` |

Kunci jawaban dan `is_correct` tidak pernah dikirim sebelum attempt diserahkan. Id pilihan berlaku untuk satu attempt saja.

## 6. AI Conversation

| Method | Path | Akses | Keterangan |
|---|---|---|---|
| GET | `/api/v1/ai/tutors` | S | Tutor aktif |
| GET | `/api/v1/ai/scenarios` | S | Filter `mode`, `level` |
| GET | `/api/v1/ai/consent` | S | Tambahan: persetujuan yang berlaku, `voice` dan `transcript` |
| PUT | `/api/v1/ai/consent` | S | Tambahan: `voice`, `transcript` |
| POST | `/api/v1/ai/sessions` | S | Membuat session `created`; belum memotong kuota |
| POST | `/api/v1/ai/sessions/{id}/initialize` | S | Mereservasi kuota, menukar SDP |
| PUT | `/api/v1/ai/sessions/{id}/transcript` | S | Tambahan: transcript sejauh ini dan tanda hidup, tiap 10 detik |
| POST | `/api/v1/ai/sessions/{id}/complete` | S | Menutup percakapan; durasi dari klien tidak ada |
| GET | `/api/v1/ai/sessions` | S | Riwayat |
| GET | `/api/v1/ai/sessions/{id}` | S | Metadata dan transcript |
| DELETE | `/api/v1/ai/sessions/{id}` | S | Tambahan: hapus transcript dan evaluasi |
| GET | `/api/v1/ai/sessions/{id}/evaluation` | S | 202 selama masih diproses |
| POST | `/api/v1/ai/sessions/{id}/evaluation` | S | Tambahan: mengulang evaluasi yang gagal |
| GET | `/api/v1/ai/quota` | S | Sisa, terpakai, tereservasi, akhir periode, dan `running_session_id` jika ada percakapan yang masih berjalan |

`POST /ai/sessions`:

```json
{ "tutor_id": "01J...", "level": "A1", "mode": "roleplay", "scenario_id": "01J..." }
```

`POST /ai/sessions/{id}/initialize`:

```json
{ "sdp_offer": "v=0..." }
```

```json
{
  "data": {
    "sdp_answer": "v=0...",
    "max_seconds": 900,
    "deadline_at": "2026-12-30T09:15:00Z"
  }
}
```

`POST /ai/sessions/{id}/complete`, semuanya opsional:

```json
{ "messages": [], "connection_failed": false }
```

`connection_failed` dikirim jika koneksi suara tidak pernah berhasil, supaya kuota dikembalikan. Aturannya di [ai-quota-management.md](ai-quota-management.md#5-kegagalan).

Klien yang tidak mengirim `transcript` selama 45 detik dianggap terputus. Membuat session tidak memerlukan `Idempotency-Key` karena belum ada kuota yang terpakai, dan session yang tidak dilanjutkan dibatalkan setelah satu jam.

Klien tidak menerima API key maupun token penyedia, hanya jawaban SDP untuk satu koneksi. Ini memenuhi syarat PRD 14.4 tentang konfigurasi koneksi yang aman dan terbatas waktu.

## 7. Subscription

| Method | Path | Akses | Keterangan |
|---|---|---|---|
| GET | `/api/v1/subscription/plans` | P | Paket Free dan paket yang dijual di web |
| GET | `/api/v1/subscription/current` | S | Paket, status, akhir periode, tempat membeli (`source`), dan periode berikutnya |
| POST | `/api/v1/subscription/checkout` | S, **IK** | Membuat tagihan untuk satu paket; buka `checkout_url` untuk membayar |
| POST | `/api/v1/subscription/cancel` | S | Berhenti diingatkan; akses tetap sampai akhir periode |
| GET | `/api/v1/subscription/history` | S | Semua periode yang pernah dibayar |
| GET | `/api/v1/subscription/entitlements` | S | Hak akses yang berlaku |

## 8. Payment

| Method | Path | Akses | Keterangan |
|---|---|---|---|
| POST | `/api/v1/payments/checkout` | S, **IK** | Membayar ulang transaksi yang gagal atau kedaluwarsa |
| GET | `/api/v1/payments` | S | Riwayat |
| GET | `/api/v1/payments/{id}` | S | Detail |
| POST | `/api/v1/payments/{id}/verify` | S | Meminta backend mengecek status ke gateway |
| GET | `/api/v1/store-purchases/google` | S | Tambahan: produk yang dijual, tindakannya, dan `account_id` untuk dititipkan saat membeli |
| POST | `/api/v1/store-purchases/google` | S | Mengirim `purchase_token`. Aman diulang karena dikenali dari token-nya |
| POST | `/api/v1/store-purchases/apple` | S, **IK** | Tahap iOS: mengirim signed transaction |
| POST | `/api/v1/webhooks/midtrans` | W | Signature SHA-512 |
| POST | `/api/v1/webhooks/google-play` | W | Token OIDC Pub/Sub |
| POST | `/api/v1/webhooks/apple` | W | Tahap iOS: JWS App Store Server Notifications V2 |

Webhook `/api/v1/webhooks/xendit` dari PRD belum dibuat karena gateway yang dipakai Midtrans (D-02).

PRD mencantumkan dua endpoint checkout. Pembagiannya: `subscription/checkout` membuat pembelian baru, `payments/checkout` membayar ulang tagihan yang sudah ada.

`GET /store-purchases/google`:

```json
{
  "data": {
    "is_configured": true, "account_id": "01J...", "blocked_by": null,
    "products": [{ "plan_code": "basic", "product_id": "plan_basic", "base_plan_id": "monthly", "action": "buy" }]
  }
}
```

`action` berisi `buy`, `current`, `upgrade`, atau `downgrade`. `blocked_by` berisi `web`, `apple`, atau `suspended` jika paketnya tidak bisa dibeli atau diubah di Google Play. Kesalahan yang mungkin saat mengirim token: 409 `already_subscribed` dan 409 `purchase_of_another_account`.

## 9. Notification (tambahan)

| Method | Path | Akses | Keterangan |
|---|---|---|---|
| GET | `/api/v1/notifications` | S | Dengan jumlah belum dibaca |
| POST | `/api/v1/notifications/read` | S | Tandai semua atau daftar ID |
| GET | `/api/v1/notification-preferences` | S | |
| PUT | `/api/v1/notification-preferences` | S | Jenis wajib, seperti pembayaran, tidak bisa dimatikan |
| PUT | `/api/v1/devices/push-token` | S | Mendaftarkan perangkat untuk push. `token` berisi Firebase Installation ID |

## 10. OpenAPI

[openapi.json](openapi.json) dihasilkan `dedoc/scramble` dari route, Form Request, dan API Resource, lalu dicek di CI agar tidak tertinggal dari kode. Untuk endpoint yang sudah dibangun, file itu yang menjadi kontrak. Setelah mengubah API, jalankan `php artisan migrate` lalu `php artisan scramble:export --path=../docs/openapi.json` dari folder `website/`. Urutannya penting karena tipe kolom dibaca dari database.
