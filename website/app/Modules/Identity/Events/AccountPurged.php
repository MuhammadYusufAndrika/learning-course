<?php

namespace App\Modules\Identity\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Masa tunggu penghapusan akun habis. Modul lain menghapus data pribadinya sendiri. */
final readonly class AccountPurged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public int $userId) {}
}
