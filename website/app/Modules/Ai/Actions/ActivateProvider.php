<?php

namespace App\Modules\Ai\Actions;

use App\Modules\Ai\Models\AiProvider;
use Illuminate\Support\Facades\DB;

class ActivateProvider
{
    /** Satu penyedia aktif untuk tiap kegunaan. Percakapan yang sedang berjalan tetap di penyedia lamanya. */
    public function handle(AiProvider $provider): void
    {
        DB::transaction(function () use ($provider): void {
            foreach (AiProvider::where('kind', $provider->kind)->lockForUpdate()->get() as $row) {
                $row->update(['is_active' => $row->is($provider)]);
            }
        });

        $provider->refresh();
    }
}
