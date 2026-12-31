<?php

namespace App\Modules\Learning\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

#[Unguarded]
class VocabularyCategory extends Model
{
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
