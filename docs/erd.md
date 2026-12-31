# Entity Relationship Diagram

Diagram dibagi per domain dan hanya memuat kolom kunci. Daftar kolom lengkap ada di [database-design.md](database-design.md).

## 1. Identity & Access

```mermaid
erDiagram
  users ||--|| user_profiles : "punya"
  users ||--o{ role_user : ""
  roles ||--o{ role_user : ""
  roles ||--o{ permission_role : ""
  permissions ||--o{ permission_role : ""
  users ||--o{ user_sessions : "login mobile"
  users ||--o{ user_consents : "menyetujui"
  user_sessions ||--o{ device_tokens : "push"
  users {
    bigint id PK
    char public_id UK
    varchar email UK
    varchar status
  }
  user_sessions {
    bigint id PK
    bigint user_id FK
    varchar refresh_token_hash UK
    datetime revoked_at
  }
```

## 2. Learning Management

```mermaid
erDiagram
  cefr_levels ||--o{ courses : ""
  courses ||--o{ modules : ""
  modules ||--o{ lessons : ""
  lessons ||--o{ lesson_contents : ""
  users ||--o{ course_enrollments : ""
  courses ||--o{ course_enrollments : ""
  users ||--o{ lesson_progress : ""
  lessons ||--o{ lesson_progress : ""
  vocabulary_categories ||--o{ vocabularies : ""
  cefr_levels ||--o{ vocabularies : ""
  users ||--o{ user_vocabularies : ""
  vocabularies ||--o{ user_vocabularies : ""
  lessons ||--o{ lesson_vocabulary : ""
  vocabularies ||--o{ lesson_vocabulary : ""
  cefr_levels ||--o{ grammar_topics : ""
  grammar_topics ||--o{ grammar_examples : ""
  lessons ||--o{ lesson_grammar : ""
  grammar_topics ||--o{ lesson_grammar : ""
  users ||--o{ learning_activities : ""
  courses {
    bigint id PK
    char public_id UK
    bigint cefr_level_id FK
    varchar status
    varchar access_tier
  }
  lesson_progress {
    bigint user_id FK
    bigint lesson_id FK
    varchar status
    int seconds_spent
  }
```

## 3. Exercise & Assessment

```mermaid
erDiagram
  lessons |o--o{ exercises : ""
  exercises ||--o{ exercise_questions : ""
  exercise_questions ||--o{ exercise_options : ""
  exercises ||--o{ exercise_attempts : ""
  users ||--o{ exercise_attempts : ""
  exercise_attempts ||--o{ exercise_answers : ""
  exercise_questions ||--o{ exercise_answers : ""
  cefr_levels |o--o{ assessments : ""
  courses |o--o{ assessments : ""
  modules |o--o{ assessments : ""
  assessments ||--o{ assessment_questions : "bank soal"
  assessments ||--o{ assessment_attempts : ""
  users ||--o{ assessment_attempts : ""
  assessment_attempts ||--o{ assessment_answers : ""
  assessment_questions ||--o{ assessment_answers : ""
  exercise_attempts {
    bigint id PK
    bigint user_id FK
    int attempt_no
    json question_snapshot
    int score
  }
```

## 4. AI Conversation

```mermaid
erDiagram
  users ||--o{ ai_sessions : ""
  ai_tutors ||--o{ ai_sessions : ""
  ai_scenarios |o--o{ ai_sessions : ""
  ai_providers ||--o{ ai_sessions : ""
  cefr_levels ||--o{ ai_sessions : ""
  ai_sessions ||--o{ ai_messages : "transcript"
  ai_sessions ||--o| ai_evaluations : ""
  ai_prompt_versions ||--o{ ai_evaluations : ""
  ai_sessions |o--o{ ai_usage_records : ""
  ai_providers ||--o{ ai_usage_records : ""
  ai_sessions ||--o{ ai_quota_ledgers : "reserve, consume, release"
  ai_sessions {
    bigint id PK
    char public_id UK
    varchar status
    varchar provider_session_id UK
    json prompt_snapshot
    int reserved_seconds
    int billed_seconds
    datetime deadline_at
  }
```

`ai_sessions` menyimpan `prompt_snapshot`, yaitu daftar versi prompt yang dipakai, karena satu session menggabungkan beberapa komponen prompt.

## 5. Subscription & Payment

```mermaid
erDiagram
  subscription_plans ||--o{ subscription_features : ""
  subscription_plans ||--o{ subscriptions : ""
  users ||--o{ subscriptions : ""
  subscriptions ||--o{ subscription_events : ""
  subscriptions |o--o| payment_transactions : "dibayar oleh"
  subscription_plans ||--o{ payment_transactions : ""
  users ||--o{ payment_transactions : ""
  payment_transactions |o--o{ payment_webhook_events : "lewat order_id"
  payment_transactions ||--o{ refunds : ""
  subscription_plans }o..o{ store_products : "lewat plan_code"
  store_products ||--o{ store_transactions : ""
  subscriptions |o--o{ store_transactions : ""
  users ||--o{ store_transactions : ""
  users ||--o{ user_entitlements : ""
  users ||--o{ ai_quota_periods : ""
  subscription_plans |o--o{ ai_quota_periods : ""
  subscriptions |o--o| ai_quota_periods : ""
  ai_quota_periods ||--o{ ai_quota_ledgers : ""
  subscriptions {
    bigint id PK
    bigint user_id FK
    varchar status
    datetime starts_at
    datetime ends_at
    bigint running_user_id UK
  }
  payment_transactions {
    bigint id PK
    varchar order_id UK
    bigint subscription_id UK
    int amount
    varchar status
    datetime paid_at
  }
  ai_quota_ledgers {
    bigint id PK
    varchar type
    int seconds
    int balance_after
    varchar idempotency_key UK
  }
```

## 6. Gamification, System & Administration

```mermaid
erDiagram
  users ||--o| user_xp : ""
  users ||--o{ xp_transactions : ""
  users ||--o{ user_achievements : ""
  achievements ||--o{ user_achievements : ""
  users ||--o{ learning_streaks : ""
  user_xp {
    bigint user_id UK
    int total_xp
  }
  xp_transactions {
    bigint user_id FK
    int amount
    varchar reason
    varchar source_type
    bigint source_id
  }
  achievements {
    bigint id PK
    varchar metric
    int target
    int xp_reward
  }
  notifications ||--o{ user_notifications : ""
  users ||--o{ user_notifications : ""
  users ||--o{ notification_preferences : ""
  users |o--o{ audit_logs : "pelaku"
  users |o--o{ system_settings : "diubah oleh"
  users ||--o{ support_tickets : ""
  users |o--o{ media_files : "diunggah oleh"
```

`audit_logs` memakai `subject_type` dan `subject_id` polymorphic sehingga objeknya tidak digambar sebagai foreign key.
