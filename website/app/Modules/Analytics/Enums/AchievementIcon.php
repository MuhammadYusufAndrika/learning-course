<?php

namespace App\Modules\Analytics\Enums;

/** Gambar yang dikenal web dan aplikasi. */
enum AchievementIcon: string
{
    case Book = 'book';
    case Speech = 'speech';
    case Flame = 'flame';
    case Words = 'words';
    case Grammar = 'grammar';
    case Pencil = 'pencil';
    case Check = 'check';
    case Graduation = 'graduation';
    case Trophy = 'trophy';

    public function label(): string
    {
        return match ($this) {
            self::Book => 'Book',
            self::Speech => 'Conversation',
            self::Flame => 'Flame',
            self::Words => 'Vocabulary',
            self::Grammar => 'Grammar',
            self::Pencil => 'Pencil',
            self::Check => 'Check mark',
            self::Graduation => 'Graduation cap',
            self::Trophy => 'Trophy',
        };
    }
}
