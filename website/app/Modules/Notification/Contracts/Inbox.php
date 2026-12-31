<?php

namespace App\Modules\Notification\Contracts;

use App\Models\User;

interface Inbox
{
    public function unread(User $user): int;
}
