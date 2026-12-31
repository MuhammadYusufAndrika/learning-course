<?php

namespace App\Modules\Ai\Actions;

use App\Modules\Ai\Enums\PromptStatus;
use App\Modules\Ai\Enums\ProviderKind;
use App\Modules\Ai\Models\AiPromptVersion;
use App\Modules\Ai\Models\AiProvider;
use App\Modules\Ai\Services\PromptStore;
use Illuminate\Support\Facades\DB;

/** Pilihan penyedia dan prompt awal. Aman dijalankan ulang: yang sudah ada tidak ditimpa. */
class SyncAiDefaults
{
    /** Harga resmi pada 30 Desember 2026, dalam sepersejuta USD. Harga token per satu juta token. */
    private const array PROVIDERS = [
        ['openai-voice', ProviderKind::Voice, 'OpenAI GPT-Live', 'openai', 'gpt-live-1.2', 'minute' => 50_000, 'settings' => ['minimum_seconds' => 15], 'active' => true],
        // Harga masuk dan keluar dijumlahkan, jadi ini perkiraan tertinggi.
        ['gemini-voice', ProviderKind::Voice, 'Google Gemini Live', 'gemini', 'gemini-live-1', 'minute' => 23_000],
        ['claude-text', ProviderKind::Text, 'Anthropic Claude', 'anthropic', 'claude-opus-5-6', 'input' => 4_000_000, 'output' => 20_000_000, 'active' => true],
        ['openai-text', ProviderKind::Text, 'OpenAI', 'openai', 'gpt-6.2-sol', 'input' => 2_000_000, 'output' => 10_000_000],
        ['gemini-text', ProviderKind::Text, 'Google Gemini', 'gemini', 'gemini-helium', 'input' => 1_500_000, 'output' => 7_500_000],
    ];

    public function handle(): void
    {
        DB::transaction(function (): void {
            foreach (self::PROVIDERS as $provider) {
                [$code, $kind, $name, $driver, $model] = $provider;

                AiProvider::firstOrCreate(['code' => $code], [
                    'kind' => $kind,
                    'name' => $name,
                    'driver' => $driver,
                    'model' => $model,
                    'settings' => $provider['settings'] ?? [],
                    'cost_per_minute_micros' => $provider['minute'] ?? null,
                    'input_cost_micros' => $provider['input'] ?? null,
                    'output_cost_micros' => $provider['output'] ?? null,
                    'is_active' => $provider['active'] ?? false,
                ]);
            }

            foreach (PromptStore::KEYS as $key) {
                if (! AiPromptVersion::where('key', $key)->exists()) {
                    AiPromptVersion::create([
                        'key' => $key,
                        'version' => 1,
                        'content' => trim((string) file_get_contents(__DIR__."/../prompts/$key.md")),
                        'status' => PromptStatus::Active,
                        'activated_at' => now(),
                    ]);
                }
            }
        });
    }
}
