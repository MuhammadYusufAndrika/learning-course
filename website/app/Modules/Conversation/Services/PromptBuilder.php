<?php

namespace App\Modules\Conversation\Services;

use App\Models\User;
use App\Modules\Ai\Contracts\PromptLibrary;
use App\Modules\Conversation\Enums\ConversationMode;
use App\Modules\Conversation\Models\AiScenario;
use App\Modules\Conversation\Models\AiTutor;

/** Menyusun instruksi tutor dari komponen yang diatur admin. Tulisan siswa tidak pernah ikut ke sini. */
class PromptBuilder
{
    public function __construct(private readonly PromptLibrary $prompts) {}

    /** @return array{instructions: string, opening: string, prompts: list<string>} */
    public function build(User $user, AiTutor $tutor, string $level, ConversationMode $mode, ?AiScenario $scenario): array
    {
        $values = ['tutor' => $tutor->name, 'level' => $level, 'language' => self::language($user)];
        $used = [];
        $text = function (string $key) use ($values, &$used): string {
            $prompt = $this->prompts->active($key);
            $used[] = "$key@{$prompt->version}";

            return $prompt->fill($values);
        };

        $sections = [
            $text('base'),
            "# Your character\n{$tutor->persona}",
            "# Learner level: $level\n".$text("level.$level"),
            "# This conversation\n".$text("mode.{$mode->value}").($scenario === null ? '' : "\n\n".$this->scenario($scenario)),
            "# Corrections\n".$text('correction'),
        ];

        $opening = 'Start the conversation now. Greet the learner in German with one short sentence that fits the level'
            .($scenario?->opening_line === null ? ' and say your name' : ", then say: \"{$scenario->opening_line}\"")
            .'. Then stop and listen.';

        return ['instructions' => implode("\n\n", $sections), 'opening' => $opening, 'prompts' => $used];
    }

    /** Bahasa penjelasan mengikuti bahasa tampilan siswa. */
    public static function language(User $user): string
    {
        return $user->locale === 'id' ? 'Indonesian' : 'English';
    }

    private function scenario(AiScenario $scenario): string
    {
        $lines = ["Topic: {$scenario->title}"];

        if ($scenario->tutor_role !== null) {
            $lines[] = "Your role: {$scenario->tutor_role}";
        }

        if ($scenario->user_role !== null) {
            $lines[] = "The learner's role: {$scenario->user_role}";
        }

        foreach ($scenario->goals ?? [] as $i => $goal) {
            $lines[] = ($i === 0 ? "Goals for the learner:\n" : '')."- $goal";
        }

        return implode("\n", $lines);
    }
}
