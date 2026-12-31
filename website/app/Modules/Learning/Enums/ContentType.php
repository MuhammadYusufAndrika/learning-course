<?php

namespace App\Modules\Learning\Enums;

enum ContentType: string
{
    case RichText = 'rich_text';
    case Image = 'image';
    case Audio = 'audio';
    case Video = 'video';
    case VocabularyList = 'vocabulary_list';
    case Grammar = 'grammar';
    case ExampleSentences = 'example_sentences';
    case Dialogue = 'dialogue';
    case Download = 'download';

    /** Awalan MIME file yang boleh dipasang; null berarti jenis ini tidak memakai file. */
    public function mimePrefix(): ?string
    {
        return match ($this) {
            self::Image => 'image/',
            self::Audio => 'audio/',
            self::Video => 'video/',
            self::Download => '',
            default => null,
        };
    }
}
