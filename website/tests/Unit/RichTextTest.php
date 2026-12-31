<?php

namespace Tests\Unit;

use App\Support\RichText;
use PHPUnit\Framework\TestCase;

class RichTextTest extends TestCase
{
    public function test_it_becomes_structured_blocks_and_back(): void
    {
        $source = "# Salam\n\nPakai **Guten Tag** untuk *siang*.\n\n- satu\n- dua\n\n1. eins\n2. zwei\n\n| ich | bin |\n| du | bist |\n\n> Penting";
        $blocks = RichText::parse($source);

        $this->assertSame(['heading', 'paragraph', 'list', 'list', 'table', 'note'], array_column($blocks, 'type'));
        $this->assertSame(['text' => 'Guten Tag', 'bold' => true], $blocks[1]['spans'][1] ?? null);
        $this->assertSame($source, RichText::toSource($blocks));
    }

    public function test_italic_text_may_contain_bold_text(): void
    {
        $source = '*Ich **bin** müde* dan ***Kommst** du?* serta 2 * 3 * 4';
        $blocks = RichText::parse($source);

        $this->assertSame([
            ['text' => 'Ich ', 'italic' => true],
            ['text' => 'bin', 'bold' => true, 'italic' => true],
            ['text' => ' müde', 'italic' => true],
            ['text' => ' dan '],
            ['text' => 'Kommst', 'bold' => true, 'italic' => true],
            ['text' => ' du?', 'italic' => true],
            ['text' => ' serta 2 * 3 * 4'],
        ], $blocks[0]['spans'] ?? []);
        $this->assertSame($source, RichText::toSource($blocks));
    }

    public function test_html_stays_plain_text(): void
    {
        $this->assertSame([['type' => 'paragraph', 'spans' => [['text' => '<script>x</script>']]]], RichText::parse('<script>x</script>'));
    }
}
