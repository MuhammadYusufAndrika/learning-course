<?php

namespace Database\Seeders;

use App\Modules\Administration\Content\ContentRegistry;
use App\Modules\Administration\Content\ContentWriter;
use App\Modules\Administration\Content\Field;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Learning\Enums\PublishStatus;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\GrammarTopic;
use App\Modules\Learning\Models\Vocabulary;
use App\Modules\Learning\Models\VocabularyCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Course A1 dan Placement Test, dari berkas di `content/`.
 *
 * Isinya melewati validasi yang sama dengan form admin. Course dan tes yang sudah ada tidak disentuh,
 * jadi perubahan admin aman. Di production hasilnya draf, supaya pengajar memeriksanya dulu. Kosakata
 * tidak punya status, jadi langsung terlihat di bank kosakata.
 */
class LearningContentSeeder extends Seeder
{
    private const string COURSE = 'Jerman A1: Langkah Pertama';

    private const string PLACEMENT = 'Placement Test Bahasa Jerman';

    private const array PARTS_OF_SPEECH = [
        'n' => 'noun', 'v' => 'verb', 'adj' => 'adjective', 'adv' => 'adverb', 'pron' => 'pronoun',
        'prep' => 'preposition', 'conj' => 'conjunction', 'num' => 'number', 'ph' => 'phrase', 'o' => 'other',
    ];

    /** @var array<string, string> kunci topik => public_id */
    private array $topics = [];

    public function __construct(private readonly ContentWriter $writer) {}

    public function run(): void
    {
        DB::transaction(function (): void {
            if (! Course::withTrashed()->where('title', self::COURSE)->exists()) {
                $this->course();
            }

            if (! Assessment::withTrashed()->where('title', self::PLACEMENT)->exists()) {
                $this->placement();
            }
        });
    }

    private function course(): void
    {
        $this->topics = $this->grammar();
        $modules = array_map(
            fn (string $file): array => require $file,
            glob(__DIR__.'/content/a1/[0-9]*.php') ?: [],
        );

        $course = $this->create('courses', [
            'level' => 'A1',
            'title' => self::COURSE,
            'description' => 'Dari sapaan pertama sampai bercerita tentang akhir pekan. Cocok untuk Anda yang belum pernah belajar bahasa Jerman.',
            'objectives' => [
                'Memperkenalkan diri dan keluarga',
                'Bercerita tentang kegiatan sehari-hari',
                'Memesan makanan, berbelanja, dan menanyakan jalan',
                'Membuat janji dan menulis pesan singkat',
            ],
            'estimated_minutes' => array_sum(array_map(fn (array $module) => array_sum(array_column($module['lessons'], 'minutes')), $modules)),
        ]);
        $bank = $records = [];

        foreach ($modules as $i => $module) {
            $records[] = $record = $this->create('modules', [
                'title' => $module['title'],
                'description' => $module['description'],
                'objectives' => $module['objectives'],
                'estimated_minutes' => array_sum(array_column($module['lessons'], 'minutes')),
            ], ['course_id' => $course->getKey(), 'sort_order' => $i]);

            foreach ($module['lessons'] as $j => $lesson) {
                $this->lesson($record, $lesson, $j);
            }
        }

        $this->publish('courses', $course);

        foreach ($modules as $i => $module) {
            $bank = [...$bank, ...$module['test']];

            $this->publish('assessments', $this->create('assessments', [
                'type' => 'module',
                'module' => $records[$i]->getRouteKey(),
                'title' => "Tes modul: {$module['title']}",
                'description' => 'Sepuluh soal dari materi modul ini.',
                'time_limit_minutes' => 10,
                'questions_per_attempt' => 10,
                'questions' => array_map($this->question(...), $module['test']),
            ]));
        }

        $this->publish('assessments', $this->create('assessments', [
            'type' => 'course',
            'course' => $course->getRouteKey(),
            'title' => 'Tes akhir Jerman A1',
            'description' => 'Tiga puluh soal acak dari semua modul.',
            'time_limit_minutes' => 30,
            'questions_per_attempt' => 30,
            'passing_score' => 70,
            'questions' => array_map($this->question(...), $bank),
        ]));
    }

    private function placement(): void
    {
        /** @var array<string, list<array<int, mixed>>> $levels */
        $levels = require __DIR__.'/content/placement-test.php';
        $questions = [];

        foreach ($levels as $level => $rows) {
            foreach ($rows as $row) {
                $questions[] = ['level' => $level, ...$this->question($row)];
            }
        }

        $this->publish('assessments', $this->create('assessments', [
            'type' => 'placement',
            'title' => self::PLACEMENT,
            'description' => 'Tes ini menyarankan level awal dari pengetahuan tata bahasa dan kosakata Anda.',
            'time_limit_minutes' => 25,
            'questions_per_attempt' => 5 * count($levels),
            'questions' => $questions,
        ]));
    }

    /** @return array<string, string> */
    private function grammar(): array
    {
        $ids = [];

        foreach (require __DIR__.'/content/a1/tata-bahasa.php' as $key => [$title, $explanation, $formula, $examples]) {
            $topic = GrammarTopic::where('title', $title)->first() ?? $this->create('grammar-topics', [
                'level' => 'A1',
                'title' => $title,
                'explanation' => $explanation,
                'formula' => $formula,
                'examples' => array_map(
                    fn (array $row) => ['german' => $row[0], 'translation_id' => $row[1], 'note' => $row[2] ?? null],
                    $this->rows($examples),
                ),
                'sort_order' => count($ids),
            ]);
            $this->publish('grammar-topics', $topic);
            $ids[$key] = (string) $topic->getRouteKey();
        }

        return $ids;
    }

    /** @param array<string, mixed> $data */
    private function lesson(Model $module, array $data, int $order): void
    {
        $lesson = $this->create('lessons', [
            'title' => $data['title'],
            'description' => $data['description'],
            'objectives' => $data['objectives'],
            'estimated_minutes' => $data['minutes'],
            'content_type' => $data['kind'],
            'completion_type' => 'exercise_passed',
            'min_percent' => 60,
            'contents' => array_map($this->content(...), $data['contents']),
        ], ['module_id' => $module->getKey(), 'sort_order' => $order]);

        foreach ($data['exercises'] as $i => $exercise) {
            $this->create('exercises', [
                'title' => $exercise[0],
                'type' => $exercise[1],
                'questions' => array_map($this->question(...), $exercise[2]),
                'instruction' => $exercise[3] ?? null,
            ], ['lesson_id' => $lesson->getKey(), 'sort_order' => $i]);
        }
    }

    /**
     * @param  array<int, string>  $content
     * @return array<string, mixed>
     */
    private function content(array $content): array
    {
        return match ($content[0]) {
            'text' => ['type' => 'rich_text', 'title' => $content[1], 'source' => $content[2]],
            'grammar' => ['type' => 'grammar', 'grammar' => $this->topics[$content[1]]],
            'words' => ['type' => 'vocabulary_list', 'title' => $content[1], 'words' => $this->words($content[2], $content[3])],
            'sentences' => ['type' => 'example_sentences', 'title' => $content[1], 'sentences' => array_map(
                fn (array $row) => ['german' => $row[0], 'translation' => $row[1], 'note' => $row[2] ?? null],
                $this->rows($content[2]),
            )],
            'dialogue' => ['type' => 'dialogue', 'title' => $content[1], 'lines' => array_map(
                fn (array $row) => ['speaker' => $row[0], 'german' => $row[1], 'translation' => $row[2]],
                $this->rows($content[2]),
            )],
            default => throw new LogicException("Jenis isi tidak dikenal: {$content[0]}"),
        };
    }

    /** @return list<string> public_id */
    private function words(string $category, string $text): array
    {
        $slug = Str::slug($category);
        VocabularyCategory::firstOrCreate(['slug' => $slug], ['name' => $category]);
        $ids = [];

        foreach ($this->rows($text) as $row) {
            [$kind, $german, $plural, $translation, $english] = $row;
            [$article, $word] = $kind === 'n' ? explode(' ', $german, 2) : [null, $german];
            $data = ['german' => $word, 'part_of_speech' => self::PARTS_OF_SPEECH[$kind], 'translation_id' => $translation];
            $record = Vocabulary::where($data)->first() ?? $this->create('vocabularies', [
                ...$data, 'article' => $article, 'plural' => $plural ?: null, 'translation_en' => $english, 'level' => 'A1',
                'category' => $slug, 'example_de' => $row[5] ?? null, 'example_id' => $row[6] ?? null,
            ]);
            $ids[] = (string) $record->getRouteKey();
        }

        return $ids;
    }

    /**
     * Pilihan pertama pada soal pilihan ganda adalah jawaban benar. Urutannya diacak saat dikerjakan.
     *
     * @param  array<int, mixed>  $row  jenis, soal, jawaban, pembahasan
     * @return array<string, mixed>
     */
    private function question(array $row): array
    {
        [$type, $prompt, $answer] = $row;

        return ['prompt' => $prompt, 'explanation' => $row[3] ?? null, ...match ($type) {
            'mc' => ['type' => 'multiple_choice', 'options' => array_map(
                fn (string $label) => ['label' => $label, 'is_correct' => $label === $answer[0]], $answer,
            )],
            'tf' => ['type' => 'true_false', 'is_true' => $answer],
            'match' => ['type' => 'matching', 'pairs' => array_map(
                fn (string|int $left, string $right) => ['label' => (string) $left, 'match_key' => $right], array_keys($answer), $answer,
            )],
            'fill' => ['type' => 'fill_blank', 'accepted' => $answer],
            'order' => ['type' => 'sentence_arrangement', 'accepted' => $answer],
            'translate' => ['type' => 'translation', 'accepted' => $answer],
            'short' => ['type' => 'short_answer', 'accepted' => $answer],
            default => throw new LogicException("Jenis soal tidak dikenal: $type"),
        }];
    }

    /**
     * Menyimpan lewat definisi admin. Nilai yang tidak diisi memakai nilai awal form.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $attributes
     */
    private function create(string $type, array $data, array $attributes = []): Model
    {
        $definition = ContentRegistry::get($type);
        $record = $definition->model()::query()->newModelInstance($attributes);
        $fields = $definition->fields($record);
        $data = Field::withDefaults($fields, $data);

        try {
            $clean = Field::clean($fields, Validator::validate($data, Field::rules($fields, $data)['rules']));
            $errors = $definition->errors($record, $clean);

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }
        } catch (ValidationException $e) {
            throw new LogicException("$type \"".($data['title'] ?? $data['german'] ?? '').'": '.json_encode($e->errors(), JSON_UNESCAPED_UNICODE), previous: $e);
        }

        $definition->save($record, $clean);

        return $record;
    }

    private function publish(string $type, Model $record): void
    {
        if (! app()->isProduction()) {
            $this->writer->changeStatus(ContentRegistry::get($type), $record, PublishStatus::Published, true);
        }
    }

    /** @return list<list<string>> */
    private function rows(string $text): array
    {
        return array_map(
            fn (string $line) => array_map(trim(...), explode('|', $line)),
            array_values(array_filter(array_map(trim(...), explode("\n", $text)))),
        );
    }
}
