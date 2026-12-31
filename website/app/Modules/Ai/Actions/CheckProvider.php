<?php

namespace App\Modules\Ai\Actions;

use App\Modules\Ai\Contracts\AiFailure;
use App\Modules\Ai\Drivers\Text\ClaudeText;
use App\Modules\Ai\Models\AiProvider;
use App\Modules\Ai\Services\ProviderHttp;

class CheckProvider
{
    public function __construct(private readonly ProviderHttp $http, private readonly ClaudeText $claude) {}

    /** @throws AiFailure jika API key ditolak atau modelnya tidak bisa dipakai */
    public function handle(AiProvider $provider): void
    {
        if (! $provider->isConfigured()) {
            throw AiFailure::notConfigured($provider->name);
        }

        $provider->driver === 'anthropic'
            ? $this->claude->hasModel($provider->model)
            : $this->http->hasModel($provider->driver, $provider->model);
    }
}
