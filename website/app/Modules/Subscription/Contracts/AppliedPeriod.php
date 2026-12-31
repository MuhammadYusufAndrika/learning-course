<?php

namespace App\Modules\Subscription\Contracts;

final readonly class AppliedPeriod
{
    /**
     * @param  int<0, max>|null  $subscriptionId
     * @param  bool  $isSettled  false jika pembayarannya belum dipakai, misalnya karena langganannya ditangguhkan
     */
    public function __construct(public ?int $subscriptionId, public bool $isSettled = true) {}
}
