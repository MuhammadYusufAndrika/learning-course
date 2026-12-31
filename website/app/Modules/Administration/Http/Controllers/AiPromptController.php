<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Services\AuditLogger;
use App\Modules\Ai\Actions\ActivatePrompt;
use App\Modules\Ai\Enums\PromptStatus;
use App\Modules\Ai\Models\AiPromptVersion;
use App\Modules\Ai\Services\PromptStore;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Tiap simpan membuat versi baru. Versi lama tetap ada dan bisa diaktifkan lagi. */
class AiPromptController extends Controller
{
    public function index(): Response
    {
        $active = AiPromptVersion::where('status', PromptStatus::Active)->get()->keyBy('key');

        return Inertia::render('admin/ai/prompts', [
            'prompts' => array_map(fn (string $key) => [
                'key' => $key,
                'version' => $active->get($key)?->version,
                'activated_at' => $active->get($key)?->activated_at?->toIso8601String(),
            ], PromptStore::KEYS),
        ]);
    }

    public function edit(string $key): Response
    {
        abort_unless(in_array($key, PromptStore::KEYS, true), 404);

        return Inertia::render('admin/ai/prompt', [
            'promptKey' => $key,
            'placeholders' => $this->placeholders($key),
            'versions' => AiPromptVersion::where('key', $key)->latest('version')->limit(20)->get()->map(fn (AiPromptVersion $version) => [
                'version' => $version->version,
                'content' => $version->content,
                'status' => $version->status->value,
                'created_at' => $version->created_at?->toIso8601String(),
            ]),
        ]);
    }

    public function store(Request $request, string $key, ActivatePrompt $activate, AuditLogger $audit): RedirectResponse
    {
        abort_unless(in_array($key, PromptStore::KEYS, true), 404);
        $allowed = $this->placeholders($key);
        $data = $request->validate([
            'content' => ['required', 'string', 'max:20000', function (string $attribute, mixed $value, Closure $fail) use ($allowed): void {
                preg_match_all('/\{(\w+)\}/', (string) $value, $found);

                // Salah ketik di sini akan terbaca oleh AI apa adanya.
                if (($unknown = array_diff($found[1], $allowed)) !== []) {
                    $fail(__('Unknown placeholder: :names', ['names' => implode(', ', $unknown)]));
                }
            }],
            'activate' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($key, $data, $request, $activate, $audit): void {
            $latest = AiPromptVersion::where('key', $key)->lockForUpdate()->max('version');
            $version = AiPromptVersion::create([
                'key' => $key,
                'version' => (int) $latest + 1,
                'content' => trim($data['content']),
                'status' => PromptStatus::Draft,
                'created_by' => $request->user()?->getAuthIdentifier(),
            ]);

            if ($data['activate']) {
                $activate->handle($version);
            }

            $audit->record('prompt.saved', $version, [], ['prompt' => $key, 'version' => $version->version, 'active' => (bool) $data['activate']]);
        });
        $this->toast();

        return back();
    }

    public function activate(string $key, int $version, ActivatePrompt $activate, AuditLogger $audit): RedirectResponse
    {
        $prompt = AiPromptVersion::where('key', $key)->where('version', $version)->firstOrFail();

        DB::transaction(function () use ($prompt, $key, $activate, $audit): void {
            $before = AiPromptVersion::where('key', $key)->where('status', PromptStatus::Active)->value('version');
            $activate->handle($prompt);
            $audit->record('prompt.activated', $prompt, ['prompt' => $key, 'version' => $before], ['prompt' => $key, 'version' => $prompt->version]);
        });
        $this->toast();

        return back();
    }

    /** @return list<string> tanda yang diisi server, menurut versi bawaan */
    private function placeholders(string $key): array
    {
        preg_match_all('/\{(\w+)\}/', (string) AiPromptVersion::where('key', $key)->where('version', 1)->value('content'), $found);

        return array_values(array_unique($found[1]));
    }

    private function toast(): void
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved.')]);
    }
}
