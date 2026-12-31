<?php

namespace App\Modules\Ai\Actions;

use App\Modules\Ai\Enums\PromptStatus;
use App\Modules\Ai\Models\AiPromptVersion;
use Illuminate\Support\Facades\DB;

class ActivatePrompt
{
    /** Tiap prompt selalu punya tepat satu versi aktif. */
    public function handle(AiPromptVersion $version): void
    {
        DB::transaction(function () use ($version): void {
            $all = AiPromptVersion::where('key', $version->key)->lockForUpdate()->get();

            foreach ($all as $row) {
                if ($row->is($version)) {
                    $row->update(['status' => PromptStatus::Active, 'activated_at' => now()]);
                } elseif ($row->status === PromptStatus::Active) {
                    $row->update(['status' => PromptStatus::Retired]);
                }
            }
        });

        $version->refresh();
    }
}
