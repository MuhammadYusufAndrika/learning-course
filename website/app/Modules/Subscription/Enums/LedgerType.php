<?php

namespace App\Modules\Subscription\Enums;

enum LedgerType: string
{
    case Grant = 'grant';
    case Reserve = 'reserve';
    case Release = 'release';
    case Consume = 'consume';
    case Adjust = 'adjust';
    case Expire = 'expire';
}
