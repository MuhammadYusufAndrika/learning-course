<?php

namespace App\Modules\Conversation\Services;

use App\Models\User;

/** Dua persetujuan terpisah: suara diproses penyedia AI (wajib), dan transcript disimpan (pilihan). */
class VoiceConsent
{
    private const string VOICE = 'ai_voice';

    private const string TRANSCRIPT = 'ai_transcript';

    /** @return array{voice: bool, transcript: bool} */
    public function of(User $user): array
    {
        $types = $user->consents()->whereIn('type', [self::VOICE, self::TRANSCRIPT])->whereNull('withdrawn_at')
            ->where('document_version', $this->version())->pluck('type');

        return ['voice' => $types->contains(self::VOICE), 'transcript' => $types->contains(self::TRANSCRIPT)];
    }

    public function save(User $user, bool $voice, bool $transcript): void
    {
        $current = $this->of($user);

        foreach ([[self::VOICE, $current['voice'], $voice], [self::TRANSCRIPT, $current['transcript'], $transcript]] as [$type, $was, $is]) {
            if ($is && ! $was) {
                $user->consents()->create(['type' => $type, 'document_version' => $this->version(), 'granted_at' => now()]);
            } elseif (! $is) {
                $user->consents()->where('type', $type)->whereNull('withdrawn_at')->update(['withdrawn_at' => now()]);
            }
        }
    }

    private function version(): string
    {
        return config()->string('ai.conversation.consent_version');
    }
}
