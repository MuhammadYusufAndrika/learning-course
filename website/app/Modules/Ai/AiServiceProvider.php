<?php

namespace App\Modules\Ai;

use App\Modules\Ai\Contracts\PromptLibrary;
use App\Modules\Ai\Contracts\TextGenerator;
use App\Modules\Ai\Contracts\VoiceGateway;
use App\Modules\Ai\Services\AiRouter;
use App\Modules\Ai\Services\PromptStore;
use Illuminate\Support\ServiceProvider;

class AiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TextGenerator::class, AiRouter::class);
        $this->app->bind(VoiceGateway::class, AiRouter::class);
        $this->app->bind(PromptLibrary::class, PromptStore::class);
    }
}
