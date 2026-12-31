<?php

namespace App\Modules\Learning\Enums;

/** Fokus utama lesson, disimpan di `lessons.content_type`. */
enum LessonKind: string
{
    case Mixed = 'mixed';
    case Vocabulary = 'vocabulary';
    case Grammar = 'grammar';
    case Dialogue = 'dialogue';
    case Pronunciation = 'pronunciation';
    case Review = 'review';
}
