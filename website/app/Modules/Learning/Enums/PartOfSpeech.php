<?php

namespace App\Modules\Learning\Enums;

enum PartOfSpeech: string
{
    case Noun = 'noun';
    case Verb = 'verb';
    case Adjective = 'adjective';
    case Adverb = 'adverb';
    case Pronoun = 'pronoun';
    case Preposition = 'preposition';
    case Conjunction = 'conjunction';
    case Number = 'number';
    case Phrase = 'phrase';
    case Other = 'other';
}
