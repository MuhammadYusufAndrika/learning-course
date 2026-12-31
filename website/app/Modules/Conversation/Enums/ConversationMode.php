<?php

namespace App\Modules\Conversation\Enums;

enum ConversationMode: string
{
    case Guided = 'guided';
    case Free = 'free';
    case Roleplay = 'roleplay';

    public function needsScenario(): bool
    {
        return $this !== self::Free;
    }
}
