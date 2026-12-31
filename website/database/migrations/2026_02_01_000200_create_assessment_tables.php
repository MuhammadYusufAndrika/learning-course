<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('lesson_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('instruction')->nullable();
            $table->string('type', 30);
            $table->boolean('shuffle_questions')->default(true);
            $table->unsignedSmallInteger('max_attempts')->nullable();
            $table->string('access_tier', 20)->default('free');
            $table->string('status', 20)->default('draft');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['lesson_id', 'sort_order']);
        });

        Schema::table('grammar_topics', function (Blueprint $table) {
            $table->foreign('exercise_id')->references('id')->on('exercises')->nullOnDelete();
        });

        Schema::create('exercise_questions', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->text('prompt');
            $table->foreignId('media_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->json('answer_key');
            $table->text('explanation')->nullable();
            $table->unsignedSmallInteger('weight')->default(1);
            $table->unsignedTinyInteger('difficulty')->default(1);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['exercise_id', 'sort_order']);
        });

        Schema::create('exercise_options', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('exercise_question_id')->constrained()->cascadeOnDelete();
            $table->string('label', 500);
            $table->foreignId('media_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->boolean('is_correct')->default(false);
            $table->string('match_key', 500)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('exercise_attempts', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('attempt_no');
            $table->string('status', 20)->default('in_progress');
            $table->json('question_snapshot');
            $table->decimal('score', 8, 2)->nullable();
            $table->decimal('max_score', 8, 2)->nullable();
            $table->timestamp('started_at');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->unique(['exercise_id', 'user_id', 'attempt_no']);
            $table->index(['user_id', 'submitted_at']);
        });

        Schema::create('exercise_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exercise_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_question_id')->constrained()->cascadeOnDelete();
            $table->json('answer')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->decimal('score', 8, 2)->nullable();
            $table->json('feedback')->nullable();
            // NULL berarti menunggu penilaian.
            $table->string('graded_by', 10)->nullable()->index();
            $table->timestamps();
            $table->unique(['exercise_attempt_id', 'exercise_question_id']);
        });

        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('type', 20);
            $table->foreignId('cefr_level_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('module_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('time_limit_seconds');
            $table->unsignedTinyInteger('passing_score')->default(60);
            $table->unsignedSmallInteger('max_attempts')->nullable();
            $table->unsignedSmallInteger('questions_per_attempt');
            $table->string('access_tier', 20)->default('free');
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['type', 'status']);
        });

        Schema::create('assessment_questions', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cefr_level_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 30);
            $table->text('prompt');
            $table->foreignId('media_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->json('options');
            $table->json('answer_key');
            $table->text('explanation')->nullable();
            $table->unsignedSmallInteger('weight')->default(1);
            $table->unsignedTinyInteger('difficulty')->default(1);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['assessment_id', 'cefr_level_id']);
        });

        Schema::create('assessment_attempts', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('attempt_no');
            $table->string('status', 20)->default('in_progress');
            $table->json('question_snapshot');
            $table->timestamp('deadline_at');
            $table->unsignedTinyInteger('score_percent')->nullable();
            $table->boolean('passed')->nullable();
            $table->json('level_scores')->nullable();
            $table->foreignId('recommended_level_id')->nullable()->constrained('cefr_levels')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->unique(['assessment_id', 'user_id', 'attempt_no']);
            $table->index(['status', 'deadline_at']);
            $table->index(['user_id', 'submitted_at']);
        });

        Schema::create('assessment_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_question_id')->constrained()->cascadeOnDelete();
            $table->json('answer')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->decimal('score', 8, 2)->nullable();
            $table->json('feedback')->nullable();
            $table->timestamps();
            $table->unique(['assessment_attempt_id', 'assessment_question_id'], 'assessment_answers_attempt_question_unique');
        });
    }

    public function down(): void
    {
        Schema::table('grammar_topics', fn (Blueprint $table) => $table->dropForeign(['exercise_id']));

        foreach ([
            'assessment_answers', 'assessment_attempts', 'assessment_questions', 'assessments',
            'exercise_answers', 'exercise_attempts', 'exercise_options', 'exercise_questions', 'exercises',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
