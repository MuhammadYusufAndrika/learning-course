<?php

namespace App\Modules\Notification\Contracts;

final readonly class PushMessage
{
    /** @param array<string, string> $data dibaca aplikasi saat pemberitahuannya dibuka */
    public function __construct(public string $title, public string $body, public string $channel, public array $data) {}
}
