<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** Menjaga aturan ketergantungan di docs/architecture.md bagian 5. */
class ModuleBoundariesTest extends TestCase
{
    private const ALLOWED = [
        'Identity' => [],
        'Learning' => ['Identity', 'Subscription'],
        'Ai' => ['Identity'],
        'Assessment' => ['Ai', 'Learning', 'Subscription', 'Identity'],
        'Conversation' => ['Ai', 'Learning', 'Subscription', 'Identity'],
        'Subscription' => ['Identity'],
        'Payment' => ['Subscription', 'Identity'],
        'Notification' => ['Identity', 'Learning', 'Assessment', 'Analytics', 'Subscription', 'Payment'],
        'Analytics' => ['Identity', 'Learning', 'Assessment', 'Conversation', 'Subscription'],
    ];

    public function test_modules_only_use_what_they_may(): void
    {
        $violations = [];
        $root = dirname(__DIR__, 2).'/app/Modules';

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $path = str_replace('\\', '/', substr((string) $file, strlen($root) + 1));
            $module = explode('/', $path)[0];

            if (! str_ends_with($path, '.php') || $module === 'Administration') {
                continue;
            }

            preg_match_all('/App\\\\Modules\\\\(\w+)\\\\(\w+)/', (string) file_get_contents((string) $file), $matches, PREG_SET_ORDER);

            foreach ($matches as [, $target, $layer]) {
                if ($target === $module) {
                    continue;
                }

                if (! in_array($target, self::ALLOWED[$module] ?? [], true) || ! in_array($layer, ['Contracts', 'Events', 'Enums'], true)) {
                    $violations[] = "$path -> $target\\$layer";
                }
            }
        }

        $this->assertSame([], $violations);
    }
}
