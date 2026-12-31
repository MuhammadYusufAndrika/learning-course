<?php

namespace App\Modules\Ai\Contracts;

final readonly class Prompt
{
    public function __construct(public int $id, public string $key, public int $version, public string $content) {}

    /** @param array<string, string> $values pengganti `{nama}` */
    public function fill(array $values): string
    {
        $pairs = [];

        foreach ($values as $name => $value) {
            $pairs['{'.$name.'}'] = $value;
        }

        return strtr($this->content, $pairs);
    }
}
