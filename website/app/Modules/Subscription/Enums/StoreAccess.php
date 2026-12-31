<?php

namespace App\Modules\Subscription\Enums;

/** Arti status di store bagi akses pengguna. */
enum StoreAccess
{
    case Active;
    /** Perpanjangan gagal ditagih, tetapi store masih memberi waktu. */
    case PastDue;
    case None;
}
