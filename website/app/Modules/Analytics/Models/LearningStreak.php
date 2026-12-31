<?php

namespace App\Modules\Analytics\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu rangkaian hari belajar tanpa jeda.
 *
 * @property string $started_on tanggal menurut siswa, sengaja tetap teks
 * @property string $last_active_on
 * @property int $length
 */
#[Unguarded]
class LearningStreak extends Model {}
