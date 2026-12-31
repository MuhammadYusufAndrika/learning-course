# Desain Database

Status: bagian 2 sampai 8 **sudah dibangun**. Relasi visual ada di [erd.md](erd.md).

## 1. Konvensi

- **Engine:** MySQL 8.4, InnoDB, `utf8mb4`. Kolom kata Jerman memakai collation `utf8mb4_0900_as_ci` supaya `schon` dan `schön` dianggap berbeda.
- **Primary key:** `id` BIGINT. Entitas yang muncul di URL atau API juga punya `public_id` CHAR(26) ULID dengan unique index. API tidak pernah mengirim `id`.
- **Waktu:** UTC, konversi zona waktu saat ditampilkan. Semua tabel punya `created_at` dan `updated_at`, kecuali tabel yang hanya boleh ditambah.
- **Uang:** BIGINT dalam satuan terkecil mata uang, ditambah kolom `currency` CHAR(3). Untuk IDR nilainya rupiah utuh.
- **Durasi AI:** INT dalam detik.
- **Status:** VARCHAR yang dipetakan ke enum PHP, bukan ENUM MySQL, agar penambahan nilai tidak mengubah tabel.
- **Penghapusan:** kolom ditandai *SD* memakai soft delete. Tabel transaksi, ledger, dan audit tidak pernah dihapus.
- **Tanda `P`** berarti punya `public_id`. **Tanda `+`** berarti tabel tambahan di luar daftar PRD 13.

## 2. Identity & Access

| Tabel | Kolom penting | Constraint dan index |
|---|---|---|
| users `P` *SD* | name, email, password, email_verified_at, status (active, suspended, deleted), locale, timezone, last_active_at | unique email; index status, last_active_at |
| user_profiles | user_id, avatar_media_id, current_cefr_level_id (ditambahkan pada Fase 2 bersama tabel CEFR), learning_goal, daily_goal_minutes, leaderboard_visible | unique user_id |
| roles | code, name | unique code |
| permissions | code, name, module | unique code |
| role_user | role_id, user_id, assigned_by | PK (role_id, user_id) |
| permission_role | permission_id, role_id | PK (permission_id, role_id) |
| user_sessions `P` | user_id, device_name, platform, refresh_token_hash, previous_token_hash, rotated_at, access_token_id, expires_at, last_used_at, revoked_at, revoke_reason | unique refresh_token_hash; index (user_id, revoked_at) |
| user_consents `+` | user_id, type (terms, privacy, ai_processing, transcript_storage), document_version, granted_at, withdrawn_at | index (user_id, type) |
| device_tokens `+` | user_id, user_session_id, platform, token (Firebase Installation ID), last_seen_at | unique token |

Tabel bawaan Laravel tetap dipakai: `sessions` (web), `personal_access_tokens`, `password_reset_tokens`, `passkeys`, `jobs`, dan `cache`. `user_sessions` khusus untuk perangkat mobile.

## 3. Learning Management

| Tabel | Kolom penting | Constraint dan index |
|---|---|---|
| cefr_levels | code (A1-C2), name, focus, sort_order, is_active | unique code |
| courses `P` *SD* | cefr_level_id, title, description, thumbnail_media_id, objectives JSON, estimated_minutes, status, sort_order, access_tier (free, premium), published_at | index (cefr_level_id, status, sort_order) |
| course_enrollments | user_id, course_id, status, enrolled_at, completed_at, last_lesson_id | unique (user_id, course_id) |
| modules `P` *SD* | course_id, title, description, objectives JSON, sort_order, estimated_minutes, status | index (course_id, sort_order) |
| lessons `P` *SD* | module_id, title, description, objectives JSON, estimated_minutes, sort_order, content_type, access_tier, completion_rule JSON, status | index (module_id, sort_order) |
| lesson_contents | lesson_id, type, title, body JSON, media_id, sort_order, status | index (lesson_id, sort_order) |
| lesson_progress | user_id, lesson_id, status, first_completed_at, last_viewed_at, seconds_spent, times_completed | unique (user_id, lesson_id) |
| vocabulary_categories | name, slug, sort_order | unique slug |
| vocabularies `P` *SD* | category_id, cefr_level_id, german, article, plural, part_of_speech, translation_id, translation_en, example_de, example_id, audio_media_id | unique (german, part_of_speech, translation_id); index cefr_level_id, category_id |
| user_vocabularies | user_id, vocabulary_id, is_favorite, saved_at, box, next_review_at, correct_count, wrong_count | unique (user_id, vocabulary_id); index (user_id, next_review_at) |
| grammar_topics `P` *SD* | cefr_level_id, title, explanation JSON, formula, notes, exercise_id, sort_order, status | index (cefr_level_id, sort_order) |
| grammar_examples | grammar_topic_id, german, translation_id, translation_en, note, sort_order | index grammar_topic_id |
| lesson_vocabulary `+` | lesson_id, vocabulary_id, sort_order | PK (lesson_id, vocabulary_id) |
| lesson_grammar `+` | lesson_id, grammar_topic_id | PK (lesson_id, grammar_topic_id) |
| learning_activities `+` | user_id, type, subject_type, subject_id, seconds, occurred_at, local_date | index (user_id, local_date), (user_id, occurred_at), (occurred_at, user_id) |

`translation_id` dan `example_id` adalah teks bahasa Indonesia, bukan foreign key. `sort_order` tidak dibuat unik supaya pengurutan ulang tidak bertabrakan; urutan ditulis ulang dalam satu transaksi.

Persentase progress course tidak disimpan. Nilainya dihitung dari `lesson_progress`, sehingga selalu benar saat lesson ditambah atau diarsipkan.

Bentuk `body` untuk tiap jenis konten ada di [learning-management-system.md](learning-management-system.md).

## 4. Exercise & Assessment

| Tabel | Kolom penting | Constraint dan index |
|---|---|---|
| exercises `P` *SD* | lesson_id nullable, title, instruction, type, shuffle_questions, max_attempts nullable, access_tier, status, sort_order | index (lesson_id, sort_order) |
| exercise_questions `P` *SD* | exercise_id, type, prompt, media_id, answer_key JSON, explanation, weight, difficulty, sort_order | index (exercise_id, sort_order) |
| exercise_options `P` | exercise_question_id, label, media_id, is_correct, match_key, sort_order | index exercise_question_id |
| exercise_attempts `P` | exercise_id, user_id, attempt_no, status, question_snapshot JSON, score, max_score, started_at, submitted_at | unique (exercise_id, user_id, attempt_no) |
| exercise_answers | exercise_attempt_id, exercise_question_id, answer JSON, is_correct, score, feedback JSON, graded_by (auto, ai, admin) | unique (exercise_attempt_id, exercise_question_id) |
| assessments `P` *SD* | type (placement, module, course, level), cefr_level_id, course_id, module_id, title, description, time_limit_seconds, passing_score, max_attempts, questions_per_attempt, access_tier, status | index (type, status) |
| assessment_questions `P` *SD* | assessment_id, cefr_level_id, type, prompt, media_id, options JSON, answer_key JSON, explanation, weight, difficulty | index (assessment_id, cefr_level_id) |
| assessment_attempts `P` | assessment_id, user_id, attempt_no, status, question_snapshot JSON, deadline_at, score_percent, passed, level_scores JSON, recommended_level_id, submitted_at | unique (assessment_id, user_id, attempt_no); index (status, deadline_at) |
| assessment_answers | assessment_attempt_id, assessment_question_id, answer JSON, is_correct, score, feedback JSON | unique (assessment_attempt_id, assessment_question_id) |

`question_snapshot` menyimpan urutan dan isi soal saat attempt dimulai. Perubahan materi oleh admin tidak mengubah riwayat nilai. `assessment_questions` berperan sebagai bank soal; tiap attempt mengambil `questions_per_attempt` soal secara acak.

## 5. AI Conversation

| Tabel | Kolom penting | Constraint dan index |
|---|---|---|
| ai_providers | code, kind (voice, text), name, driver, model, settings JSON, cost_per_minute_micros, input_cost_micros, output_cost_micros (per 1 juta token), cost_currency, is_active | unique code; index (kind, is_active) |
| ai_tutors `P` *SD* | name, gender, persona, description, voices JSON (nama suara per driver), avatar_media_id, recommended_levels JSON, sort_order, is_active | index is_active |
| ai_prompt_versions | key, version, content, status (draft, active, retired), created_by, activated_at | unique (key, version); index (key, status) |
| ai_scenarios `P` *SD* | title, description, mode (guided, roleplay), cefr_min_id, cefr_max_id, user_role, tutor_role, goals JSON, opening_line, sort_order, is_active | index (mode, is_active) |
| ai_sessions `P` *SD* | user_id, ai_tutor_id, ai_scenario_id nullable, ai_provider_id, cefr_level_id, mode, status, provider_session_id, prompt_snapshot JSON, reserved_seconds, provider_seconds, billed_seconds, started_at, last_seen_at, deadline_at, ended_at, end_reason, error, needs_review, keep_transcript, is_evaluation_detailed, transcript_deleted_at, running_user_id | unique provider_session_id; unique running_user_id; index (user_id, created_at), (status, deadline_at) |
| ai_messages | ai_session_id, sequence, speaker (user, tutor), content, start_ms, end_ms | unique (ai_session_id, sequence) |
| ai_evaluations | ai_session_id, status, grammar, vocabulary, fluency, comprehension, response_quality, pronunciation nullable, pronunciation_available, details JSON, prompt_version_id, model, error | unique ai_session_id |
| ai_usage_records | user_id, ai_session_id nullable, ai_provider_id, purpose (voice, evaluation, grading), model, seconds, input_tokens, output_tokens, estimated_cost_micros, actual_cost_micros nullable, currency, occurred_at | index (user_id, occurred_at), (occurred_at, purpose) |

`ai_sessions.running_user_id` adalah generated column yang berisi `user_id` selama session berjalan, selain itu NULL. Karena unik, database sendiri menolak dua percakapan bersamaan.

Biaya disimpan dalam sepersejuta mata uang (`micros`) supaya biaya per detik tidak hilang karena pembulatan.

## 6. Subscription & Payment

| Tabel | Kolom penting | Constraint dan index |
|---|---|---|
| subscription_plans `P` | code, version, name, price, currency, billing_interval nullable, ai_quota_seconds, is_active | unique (code, version) |
| subscription_features | subscription_plan_id, feature_code, value JSON nullable (kosong berarti tanpa batas) | unique (subscription_plan_id, feature_code) |
| subscriptions `P` | user_id, subscription_plan_id, status, source (web, google, apple, admin), next_plan_code nullable, starts_at, ends_at, canceled_at, running_user_id | unique running_user_id; index (user_id, ends_at), (status, ends_at) |
| subscription_events | subscription_id, type, from_status, to_status, actor_id nullable, data JSON, created_at | index (subscription_id, type) |
| payment_transactions `P` | user_id, subscription_plan_id, subscription_id nullable, kind (new, renewal, upgrade, downgrade), plan_code, plan_name, provider, order_id, provider_transaction_id, amount, refunded_amount, currency, status, method, problem, idempotency_key, checkout_url, expires_at, paid_at | unique order_id; unique subscription_id; unique (provider, provider_transaction_id); unique (user_id, idempotency_key); index (status, created_at), paid_at, problem |
| payment_webhook_events | provider, event_key, order_id, event, payload JSON, status, attempts, error, received_at, processed_at | unique (provider, event_key); index order_id, (status, received_at) |
| store_products | plan_code, store, product_id, base_plan_id, is_active | unique (store, product_id, base_plan_id); index plan_code |
| store_transactions | user_id, subscription_id nullable, store_product_id, store, purchase_token_hash, purchase_token (terenkripsi), last_order_id, state, expires_at, is_renewing, is_test, problem, acknowledged_at, checked_at, raw JSON | unique (store, purchase_token_hash); index (state, expires_at) |
| refunds `P` | payment_transaction_id, amount, reason, status, refund_key, is_manual, error, requested_by, decided_by, processed_at | unique (payment_transaction_id, refund_key); index (status, created_at) |
| user_entitlements | user_id, feature_code, value JSON nullable, source_type, source_id, starts_at, ends_at, revoked_at | unique (user_id, feature_code, source_type, source_id, starts_at); index (user_id, ends_at), (source_type, source_id) |
| ai_quota_periods `+` | user_id, subscription_plan_id nullable, subscription_id nullable, starts_at, ends_at nullable, granted_seconds, reserved_seconds, used_seconds, status | unique subscription_id; index (user_id, status) |
| ai_quota_ledgers | ai_quota_period_id, user_id, ai_session_id nullable, type, seconds (bertanda), balance_after, idempotency_key, reason, actor_id, created_at | unique idempotency_key; index (user_id, created_at) |

Satu baris `store_transactions` adalah satu langganan di store. Perpanjangannya memperbarui baris itu dan membuat baris `subscriptions` baru. `store_products` merujuk `plan_code`, bukan id paket, karena tiap perubahan harga membuat versi paket yang baru.

Satu baris `subscriptions` adalah satu periode yang dibayar. Rancangan awal memakai tabel `payment_providers`; itu diganti kolom `provider` karena pengaturan gateway berasal dari environment server, bukan database.

Constraint yang mencegah aktivasi dan pemotongan ganda:

- `subscriptions.running_user_id` adalah generated column: berisi `user_id` saat status `active`, `past_due`, atau `suspended`, selain itu NULL. Karena unik, database sendiri menolak dua langganan berjalan untuk satu pengguna.
- `payment_transactions.subscription_id` unik, jadi satu pembayaran hanya membuka satu periode.
- `ai_quota_periods.subscription_id` unik, jadi satu periode hanya mendapat kuota sekali.
- `ai_quota_ledgers.idempotency_key`, misalnya `session:{id}:consume`, membuat satu session hanya bisa dipotong sekali.

Paket yang harganya berubah mendapat baris `version` baru. Langganan lama tetap merujuk versi yang dibelinya (PRD 10.5), dan transaksi menyimpan nama serta harga saat dibeli.

## 7. Gamification

| Tabel | Kolom penting | Constraint dan index |
|---|---|---|
| user_xp | user_id, total_xp | unique user_id |
| xp_transactions | user_id, amount, reason, source_type, source_id, created_at | unique (user_id, reason, source_type, source_id); index (user_id, created_at) |
| achievements `P` | code nullable, name, description, icon, metric, target nullable, level nullable, xp_reward, is_active, sort_order | unique code |
| user_achievements | user_id, achievement_id, earned_at | unique (user_id, achievement_id) |
| learning_streaks | user_id, started_on, last_active_on, length | unique (user_id, started_on) |

Unique pada `xp_transactions` mencegah XP ganda saat lesson yang sama diulang.

- Tingkat XP tidak disimpan karena dihitung dari `total_xp`.
- `metric`, `target`, dan `level` menggantikan `rule` JSON dari rancangan awal, supaya admin bisa mengisinya lewat formulir biasa. `code` hanya terisi untuk achievement bawaan.
- Streak yang sedang berjalan tidak ditandai di tabel. Statusnya bergantung pada tanggal hari ini, jadi dihitung saat dibaca.

## 8. System & Administration

| Tabel | Kolom penting | Constraint dan index |
|---|---|---|
| notifications `P` | type, title, body, data JSON, created_at | index type |
| user_notifications `P` | notification_id, user_id, channel, status, sent_at, read_at | unique (notification_id, user_id, channel); index (user_id, read_at) |
| notification_preferences `+` | user_id, type, email, push, in_app | unique (user_id, type) |
| audit_logs | actor_id, action, subject_type, subject_id, before JSON, after JSON, ip, user_agent, created_at | index (subject_type, subject_id), (actor_id, created_at) |
| system_settings | key, value JSON, updated_by | unique key |
| support_tickets `P` | user_id, assigned_to, category, subject, message, status, priority, resolved_at | index (status, priority) |
| media_files `P` *SD* | disk, path, mime, size_bytes, duration_ms, checksum, alt_text, uploaded_by | unique (disk, path) |

Tabel `notifications` ini mengikuti PRD dan berbeda dari tabel notifikasi bawaan Laravel. Channel `database` bawaan tidak dipakai; modul Notification punya channel sendiri.

## 9. Transaksi dan penguncian

| Operasi | Yang dikunci | Alasan |
|---|---|---|
| Reservasi kuota | `ai_quota_periods` (`FOR UPDATE`) | Dua perangkat memulai session bersamaan |
| Penyelesaian session | `ai_sessions`, lalu `ai_quota_periods` | Klien, job tenggat, dan scheduler bisa menutup bersamaan |
| Penerapan pembayaran | `users`, `payment_transactions`, lalu `subscriptions` | Webhook ganda, atau webhook bersamaan dengan rekonsiliasi |
| Perubahan paket | `users`, lalu `subscriptions` | Upgrade bersamaan dengan perpanjangan |

Urutan penguncian selalu sama untuk menghindari deadlock. Panggilan HTTP ke pihak ketiga tidak pernah dilakukan di dalam transaksi database.

## 10. Seed awal

Role dan permission, enam level CEFR, empat paket, tiga tutor, skenario contoh, versi prompt pertama, achievement, dan satu course A1 sebagai contoh. Akun super admin dibuat lewat perintah artisan interaktif, bukan seed dengan password tetap.
