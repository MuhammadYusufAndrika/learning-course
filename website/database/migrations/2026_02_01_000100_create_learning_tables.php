<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Membedakan `schon` dan `schön`, tetapi tidak membedakan huruf kapital.
    private const string GERMAN = 'utf8mb4_0900_as_ci';

    public function up(): void
    {
        Schema::create('cefr_levels', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 100);
            $table->string('focus');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Level adalah syarat semua materi, jadi dibuat bersama skema.
        DB::table('cefr_levels')->insert(array_map(
            fn (array $level, int $index): array => [
                'code' => $level[0], 'name' => $level[1], 'focus' => $level[2],
                'sort_order' => $index + 1, 'created_at' => now(), 'updated_at' => now(),
            ],
            $levels = [
                ['A1', 'Beginner', 'Dasar bahasa Jerman'],
                ['A2', 'Elementary', 'Komunikasi sederhana'],
                ['B1', 'Intermediate', 'Komunikasi dalam situasi sehari-hari'],
                ['B2', 'Upper Intermediate', 'Komunikasi lebih kompleks'],
                ['C1', 'Advanced', 'Penggunaan bahasa secara fleksibel'],
                ['C2', 'Proficient', 'Penguasaan bahasa tingkat lanjut'],
            ],
            array_keys($levels),
        ));

        Schema::table('user_profiles', function (Blueprint $table) {
            $table->foreignId('current_cefr_level_id')->nullable()->after('avatar_media_id')
                ->constrained('cefr_levels')->nullOnDelete();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('cefr_level_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('thumbnail_media_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->json('objectives')->nullable();
            $table->unsignedSmallInteger('estimated_minutes')->nullable();
            $table->string('status', 20)->default('draft');
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('access_tier', 20)->default('free');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['cefr_level_id', 'status', 'sort_order']);
        });

        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->json('objectives')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedSmallInteger('estimated_minutes')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['course_id', 'sort_order']);
        });

        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('module_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->json('objectives')->nullable();
            $table->unsignedSmallInteger('estimated_minutes')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('content_type', 30)->default('mixed');
            $table->string('access_tier', 20)->default('free');
            $table->json('completion_rule');
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['module_id', 'sort_order']);
        });

        Schema::create('lesson_contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('title')->nullable();
            $table->json('body');
            $table->foreignId('media_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status', 20)->default('published');
            $table->timestamps();
            $table->index(['lesson_id', 'sort_order']);
        });

        Schema::create('course_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestamp('enrolled_at');
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('last_lesson_id')->nullable()->constrained('lessons')->nullOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'course_id']);
        });

        Schema::create('lesson_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('in_progress');
            $table->timestamp('first_completed_at')->nullable();
            $table->timestamp('last_viewed_at')->nullable();
            $table->unsignedInteger('seconds_spent')->default(0);
            $table->unsignedInteger('times_completed')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'lesson_id']);
        });

        Schema::create('vocabulary_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('vocabularies', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('category_id')->nullable()->constrained('vocabulary_categories')->nullOnDelete();
            $table->foreignId('cefr_level_id')->constrained()->restrictOnDelete();
            $table->string('german', 150)->collation(self::GERMAN);
            $table->string('article', 10)->nullable();
            $table->string('plural', 150)->nullable();
            $table->string('part_of_speech', 30);
            $table->string('translation_id', 150);
            $table->string('translation_en', 150)->nullable();
            $table->string('example_de', 500)->nullable();
            $table->string('example_id', 500)->nullable();
            $table->foreignId('audio_media_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['german', 'part_of_speech', 'translation_id']);
        });

        Schema::create('user_vocabularies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vocabulary_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_favorite')->default(false);
            $table->timestamp('saved_at')->nullable();
            $table->unsignedTinyInteger('box')->default(1);
            $table->timestamp('next_review_at')->nullable();
            $table->unsignedInteger('correct_count')->default(0);
            $table->unsignedInteger('wrong_count')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'vocabulary_id']);
            $table->index(['user_id', 'next_review_at']);
        });

        Schema::create('grammar_topics', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('cefr_level_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->json('explanation');
            $table->text('formula')->nullable();
            $table->text('notes')->nullable();
            // Foreign key ditambahkan setelah tabel exercises ada.
            $table->unsignedBigInteger('exercise_id')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['cefr_level_id', 'sort_order']);
        });

        Schema::create('grammar_examples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grammar_topic_id')->constrained()->cascadeOnDelete();
            $table->string('german', 500);
            $table->string('translation_id', 500);
            $table->string('translation_en', 500)->nullable();
            $table->string('note', 500)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('lesson_vocabulary', function (Blueprint $table) {
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vocabulary_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->primary(['lesson_id', 'vocabulary_id']);
        });

        Schema::create('lesson_grammar', function (Blueprint $table) {
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->foreignId('grammar_topic_id')->constrained()->cascadeOnDelete();
            $table->primary(['lesson_id', 'grammar_topic_id']);
        });

        Schema::create('learning_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('subject_type', 50)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->unsignedInteger('seconds')->default(0);
            $table->timestamp('occurred_at');
            $table->date('local_date');
            $table->timestamps();
            $table->index(['user_id', 'local_date']);
            $table->index(['user_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::table('user_profiles', fn (Blueprint $table) => $table->dropConstrainedForeignId('current_cefr_level_id'));

        foreach ([
            'learning_activities', 'lesson_grammar', 'lesson_vocabulary', 'grammar_examples', 'grammar_topics',
            'user_vocabularies', 'vocabularies', 'vocabulary_categories', 'lesson_progress', 'course_enrollments',
            'lesson_contents', 'lessons', 'modules', 'courses', 'cefr_levels',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
