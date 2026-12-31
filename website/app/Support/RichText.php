<?php

namespace App\Support;

/**
 * Mengubah tulisan admin menjadi JSON terstruktur yang dirender web dan mobile dengan komponen masing-masing.
 *
 * Tulisan: `# judul`, `- butir`, `1. butir`, `> catatan`, `| sel | sel |`, `**tebal**`, `*miring*`.
 *
 * @phpstan-type Span array{text: string, bold?: true, italic?: true}
 * @phpstan-type Block array{type: string, spans?: list<Span>, ordered?: bool, items?: list<list<Span>>, rows?: list<list<list<Span>>>}
 */
class RichText
{
    /** @return list<Block> */
    public static function parse(string $source): array
    {
        $blocks = [];

        foreach (preg_split('/\R/u', $source) ?: [] as $line) {
            $line = trim($line);

            if ($line === '') {
                // Baris kosong memisahkan dua paragraf, daftar, atau tabel.
                $blocks[] = ['type' => 'break'];

                continue;
            }

            [$type, $text] = match (true) {
                str_starts_with($line, '# ') => ['heading', substr($line, 2)],
                str_starts_with($line, '> ') => ['note', substr($line, 2)],
                str_starts_with($line, '- ') => ['bullet', substr($line, 2)],
                preg_match('/^\d+\.\s+(.*)$/u', $line, $m) === 1 => ['number', $m[1]],
                str_starts_with($line, '|') => ['row', trim($line, '| ')],
                default => ['paragraph', $line],
            };

            $last = array_key_last($blocks);

            if ($type === 'paragraph' && $last !== null && $blocks[$last]['type'] === 'paragraph') {
                $blocks[$last]['spans'] = self::spans(self::inline($blocks[$last]['spans']).' '.$text);
            } elseif ($type === 'paragraph' || $type === 'heading' || $type === 'note') {
                $blocks[] = ['type' => $type, 'spans' => self::spans($text)];
            } elseif ($type === 'row') {
                $cells = array_map(fn (string $cell) => self::spans(trim($cell)), explode('|', $text));

                if ($last !== null && $blocks[$last]['type'] === 'table') {
                    $blocks[$last]['rows'][] = $cells;
                } else {
                    $blocks[] = ['type' => 'table', 'rows' => [$cells]];
                }
            } else {
                $ordered = $type === 'number';

                if ($last !== null && $blocks[$last]['type'] === 'list' && $blocks[$last]['ordered'] === $ordered) {
                    $blocks[$last]['items'][] = self::spans($text);
                } else {
                    $blocks[] = ['type' => 'list', 'ordered' => $ordered, 'items' => [self::spans($text)]];
                }
            }
        }

        return array_values(array_filter($blocks, fn (array $block) => $block['type'] !== 'break'));
    }

    /** @param list<Block> $blocks */
    public static function toSource(array $blocks): string
    {
        return implode("\n\n", array_map(fn (array $block): string => match ($block['type']) {
            'heading' => '# '.self::inline($block['spans'] ?? []),
            'note' => '> '.self::inline($block['spans'] ?? []),
            'list' => implode("\n", array_map(
                fn (array $item, int $i) => (($block['ordered'] ?? false) ? ($i + 1).'. ' : '- ').self::inline($item),
                $block['items'] ?? [],
                array_keys($block['items'] ?? []),
            )),
            'table' => implode("\n", array_map(
                fn (array $row) => '| '.implode(' | ', array_map(self::inline(...), $row)).' |',
                $block['rows'] ?? [],
            )),
            default => self::inline($block['spans'] ?? []),
        }, $blocks));
    }

    /** @return list<Span> */
    private static function spans(string $text): array
    {
        // Miring boleh memuat tebal, misalnya *Ich **bin** müde*.
        $parts = preg_split('/((?<!\*)\*(?=\S)(?:\*\*[^*]+\*\*|[^*])+\*(?!\*)|\*\*[^*]+\*\*)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];
        $spans = [];

        foreach ($parts as $part) {
            $isBold = preg_match('/^\*\*[^*]+\*\*$/', $part) === 1;

            if ($isBold || strlen($part) < 3 || ! str_starts_with($part, '*') || ! str_ends_with($part, '*')) {
                $spans[] = $isBold ? ['text' => substr($part, 2, -2), 'bold' => true] : ['text' => $part];

                continue;
            }

            foreach (self::spans(substr($part, 1, -1)) as $span) {
                $spans[] = [...$span, 'italic' => true];
            }
        }

        return $spans;
    }

    /** @param list<Span> $spans */
    private static function inline(array $spans): string
    {
        $source = '';
        $isItalic = false;

        foreach ($spans as $span) {
            if (isset($span['italic']) !== $isItalic) {
                $source .= '*';
                $isItalic = ! $isItalic;
            }

            $source .= isset($span['bold']) ? "**{$span['text']}**" : $span['text'];
        }

        return $isItalic ? "$source*" : $source;
    }
}
