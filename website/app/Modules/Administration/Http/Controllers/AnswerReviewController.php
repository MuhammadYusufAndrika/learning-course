<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Services\AuditLogger;
use App\Modules\Assessment\Actions\ReviewAnswer;
use App\Modules\Assessment\Models\ExerciseAnswer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Jawaban terbuka yang tidak ada di daftar jawaban dan menunggu penilaian. */
class AnswerReviewController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/answers', [
            'answers' => ExerciseAnswer::query()->whereNull('graded_by')->with(['question', 'attempt.exercise'])
                ->oldest('id')->paginate(20)
                ->through(fn (ExerciseAnswer $answer) => [
                    'id' => $answer->id,
                    'exercise' => $answer->attempt?->exercise?->title,
                    'prompt' => $answer->question?->prompt,
                    'accepted' => $answer->question->answer_key['accepted'] ?? [],
                    'answer' => $answer->answer['text'] ?? '',
                    'submitted_at' => $answer->attempt?->submitted_at?->toIso8601String(),
                ]),
        ]);
    }

    public function update(Request $request, ExerciseAnswer $answer, ReviewAnswer $review, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['is_correct' => ['required', 'boolean'], 'remember' => ['sometimes', 'boolean']]);
        $isCorrect = (bool) $data['is_correct'];

        DB::transaction(function () use ($answer, $review, $audit, $isCorrect, $data): void {
            if (! $review->handle($answer, $isCorrect)) {
                return;
            }

            $audit->record('answer.graded', $answer, [], ['is_correct' => $isCorrect]);
            $question = $answer->question;
            $text = $answer->answer['text'] ?? '';

            // Jawaban yang diterima bisa langsung dikenali untuk siswa berikutnya.
            if ($isCorrect && ($data['remember'] ?? false) && $question !== null && $text !== '') {
                $question->update(['answer_key' => [
                    ...$question->answer_key,
                    'accepted' => array_values(array_unique([...$question->answer_key['accepted'], $text])),
                ]]);
            }
        });

        return back();
    }
}
